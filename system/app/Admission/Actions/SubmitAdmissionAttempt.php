<?php

namespace App\Admission\Actions;

use App\Admission\Data\AdmissionIntakeData;
use App\Admission\Enums\ApplicantStatusDeclarationResponse;
use App\Admission\Exceptions\DuplicateAdmissionAttemptException;
use App\Admission\Queries\EducationCatalogIntake;
use App\Admission\Support\AdmissionDocumentWorkflow;
use App\Admission\Support\AdmissionEducationFields;
use App\Admission\Support\ApplicantAccessKey;
use App\Admission\Support\GwaScaleNormalizer;
use App\Admission\Support\NormalizedIdentityKey;
use App\Admission\Support\ReferenceCodeGenerator;
use App\Authorization\CapabilityAuthorizer;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\AdmissionDocumentDraft;
use App\Models\Admission\ApplicantIdentity;
use App\Models\Communications\PublicPolicy;
use App\Models\Communications\PublicPolicyRevision;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\ApplicationWindow;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Operation;
use App\Models\Foundation\Program;
use App\Notifications\NotificationDelivery;
use App\Notifications\NotificationIntent;
use App\Notifications\NotificationIntentDispatcher;
use App\Notifications\NotificationRecipients;
use App\Notifications\Policies\AdmissionNotificationPolicy;
use App\Notifications\Templates\AdmissionExaminationNoticeContext;
use App\Scheduling\Jobs\AutoAssignSubmittedAttemptJob;
use App\Support\Media\DocumentStorageMode;
use App\Testing\PracticeWorkspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class SubmitAdmissionAttempt
{
    public function __construct(
        private readonly ReferenceCodeGenerator $referenceCodeGenerator,
        private readonly RecordAuditEvent $recordAuditEvent,
        private readonly IssueApplicantAccessChallenge $issueChallenge,
        private readonly CapabilityAuthorizer $authorizer,
        private readonly NotificationIntentDispatcher $notificationDispatcher,
        private readonly EducationCatalogIntake $educationCatalogIntake,
    ) {}

    /**
     * @return array{attempt: AdmissionAttempt, access_token: ?string, credential_handoff: ?array<string, mixed>, replayed?: bool, file_outcomes?: list<array{requirement_id:int,status:string}>}
     */
    public function handle(
        Institution $institution,
        AcademicCycle $cycle,
        ApplicationWindow $window,
        AdmissionIntakeData $intake,
        string $actor = 'public',
        ?Request $documentRequest = null,
        ?AdmissionDocumentDraft $documentDraft = null,
    ): array {
        $education = AdmissionEducationFields::fromIntake($intake);
        AdmissionEducationFields::validateNew($education);
        if ($intake->gwa !== null) {
            $gwaScale = $intake->gwaScale ?? GwaScaleNormalizer::inferScale($intake->gwa);
            if (! in_array($gwaScale, GwaScaleNormalizer::allowedScales(), true)
                || ! GwaScaleNormalizer::isValidValueForScale($intake->gwa, $gwaScale)) {
                throw ValidationException::withMessages(['gwa' => 'Enter a valid GWA for the selected grading scale.']);
            }
            GwaScaleNormalizer::normalize($intake->gwa, $gwaScale);
        }
        if ($actor === 'public' && $intake->applicantType === 'new'
            && ! $this->educationCatalogIntake->enabled()
            && ! in_array($intake->strand, AdmissionEducationFields::newApplicantShsValues(), true)) {
            throw ValidationException::withMessages([
                'strand' => 'Select a listed SHS track or strand.',
            ]);
        }
        if (! $intake->termsAccepted) {
            throw new \InvalidArgumentException('Terms must be accepted before submission.');
        }

        if (
            $intake->indigenousPeoplesStatus === null
            || $intake->pwdStatus === null
            || $intake->soloParentStatus === null
            || $intake->fourPsStatus === null
        ) {
            throw ValidationException::withMessages([
                'declarations' => 'An explicit response (Yes, No, or Prefer not to disclose) is required for each status question.',
            ]);
        }
        $programPreferences = $intake->programPreferenceCodes;
        if (count($programPreferences) !== 2
            || count(array_unique($programPreferences)) !== 2
            || ($intake->applicantType !== 'als' && ! filled($intake->strand))
            || in_array('', array_map('trim', $programPreferences), true)) {
            throw ValidationException::withMessages([
                'program_preference_2' => 'Two distinct program preferences are required, and a strand is required except for ALS applicants.',
            ]);
        }
        if ($intake->lrn !== null && (! is_string($intake->lrn) || ! preg_match('/\A[0-9]{12}\z/', $intake->lrn))) {
            throw ValidationException::withMessages([
                'lrn' => 'LRN must be supplied as a 12-digit string.',
            ]);
        }

        $normalizedKey = NormalizedIdentityKey::make(
            $intake->firstName,
            $intake->lastName,
            $intake->birthdate,
            $intake->sex,
            $intake->middleName,
        );
        $workspace = app(PracticeWorkspace::class);
        $workspace->assertWritable();
        $normalizedKey = $workspace->normalizedKey($normalizedKey);

        $createdDeliveries = collect();
        $result = DB::transaction(function () use (
            $institution,
            $cycle,
            $window,
            $intake,
            $education,
            $normalizedKey,
            $actor,
            &$createdDeliveries,
            $documentRequest,
            $documentDraft,
        ): array {
            $documentReceipt = null;
            $documentWorkflow = null;
            if ($documentRequest !== null && DocumentStorageMode::enabled()) {
                $documentWorkflow = app(AdmissionDocumentWorkflow::class);
                $claim = $documentWorkflow->claimApplicationReceiptInTransaction(
                    $documentRequest,
                    $documentDraft,
                    $documentRequest->input('app_operation_id'),
                    [
                        'institution_id' => (int) $institution->getKey(),
                        'academic_cycle_id' => (int) $cycle->getKey(),
                        'application_window_id' => (int) $window->getKey(),
                        'intake' => get_object_vars($intake),
                        'documents' => $documentRequest->input('documents', []),
                    ],
                    $institution,
                    $cycle,
                );
                $documentReceipt = $claim['receipt'];
                if ($claim['replayed']) {
                    $replayedAttempt = AdmissionAttempt::query()
                        ->where('institution_id', $institution->getKey())
                        ->findOrFail($documentReceipt->admission_attempt_id);
                    $pendingAutoAssign = Operation::query()
                        ->where('idempotency_key', AutoAssignSubmittedAttemptJob::idempotencyKey((int) $replayedAttempt->id))
                        ->whereIn('status', [Operation::STATUS_PENDING, Operation::STATUS_FAILED])
                        ->first();

                    return [
                        'attempt' => $replayedAttempt,
                        'access_token' => null,
                        'credential_handoff' => null,
                        'replayed' => true,
                        'file_outcomes' => $documentReceipt->file_outcomes ?? [],
                        'auto_assign_operation' => $pendingAutoAssign,
                    ];
                }
            }
            $currentInstitution = Institution::query()
                ->where('code', 'SYN-INST-001')
                ->lockForUpdate()
                ->firstOrFail();

            if ($institution->id !== $currentInstitution->id) {
                throw ValidationException::withMessages(['academic_cycle_id' => 'This admission period is not available.']);
            }
            $catalogIdentity = $this->educationCatalogIntake->resolve(
                (int) $currentInstitution->getKey(),
                $intake->applicantType,
                $intake->educationCatalogEntryId,
                $intake->educationCatalogEntryVersion,
                $intake->educationCatalogChoice,
                $intake->strand,
            );

            $cycle = AcademicCycle::query()->lockForUpdate()->find($cycle->id);
            $today = now()->toDateString();
            if ($cycle === null || $cycle->institution_id !== $currentInstitution->id
                || ! $cycle->is_active || $cycle->opens_on?->toDateString() === null
                || $cycle->closes_on?->toDateString() === null
                || $cycle->opens_on->toDateString() > $today
                || $cycle->closes_on->toDateString() < $today) {
                throw ValidationException::withMessages(['academic_cycle_id' => 'This admission period is no longer open.']);
            }

            $window = ApplicationWindow::query()->lockForUpdate()->find($window->id);
            $now = now();
            if ($window === null || $window->academic_cycle_id !== $cycle->id
                || $window->status !== 'published'
                || $window->opens_at === null || $window->closes_at === null
                || $window->opens_at->gt($now) || $window->closes_at->lt($now)) {
                throw ValidationException::withMessages(['application_window_id' => 'This application window is no longer open.']);
            }

            $offeredProgramCount = Program::query()
                ->where('institution_id', $currentInstitution->id)
                ->where('is_active', true)
                ->where('is_admission_offered', true)
                ->whereIn('code', $intake->programPreferenceCodes)
                ->count();
            if ($offeredProgramCount !== count(array_unique($intake->programPreferenceCodes))) {
                throw ValidationException::withMessages([
                    'program_preference_1' => 'Choose programs currently offered for admission.',
                ]);
            }

            $policy = PublicPolicy::designatedIntake((int) $currentInstitution->getKey(), lockForUpdate: true);
            if ($policy === null || (int) $policy->getKey() !== $intake->publicPolicyId) {
                throw ValidationException::withMessages(['public_policy_id' => 'The designated privacy policy changed. Reload the form and review it again.']);
            }

            $publishedRevision = PublicPolicyRevision::query()
                ->whereKey($policy->published_revision_id)
                ->where('public_policy_id', $policy->getKey())
                ->where('institution_id', $currentInstitution->getKey())
                ->where('state', 'published')
                ->lockForUpdate()
                ->first();
            if ($publishedRevision === null || (int) $publishedRevision->getKey() !== $intake->publicPolicyRevisionId) {
                throw ValidationException::withMessages(['public_policy_revision_id' => 'The published privacy policy revision changed. Reload the form and review it again.']);
            }

            $policyDigest = $publishedRevision->contentDigest();
            if ($intake->publicPolicyRevisionDigest === null
                || ! hash_equals($policyDigest, $intake->publicPolicyRevisionDigest)) {
                throw ValidationException::withMessages(['public_policy_revision_digest' => 'The published privacy policy text changed. Reload the form and review it again.']);
            }

            $policyId = (int) $policy->getKey();
            $policyRevisionId = (int) $publishedRevision->getKey();
            $policyRevisionNumber = (int) $publishedRevision->revision;

            $identity = ApplicantIdentity::query()->firstOrCreate(
                [
                    'institution_id' => $institution->id,
                    'normalized_key' => $normalizedKey,
                ],
                [
                    'first_name' => $intake->firstName,
                    'middle_name' => $intake->middleName,
                    'last_name' => $intake->lastName,
                    'suffix' => $intake->suffix,
                    'birthdate' => $intake->birthdate,
                    'sex' => $intake->sex,
                    'email' => $intake->contactEmail !== '' ? $intake->contactEmail : null,
                    'phone' => $intake->contactPhone,
                    'lrn' => $intake->lrn,
                    'place_of_birth' => $intake->placeOfBirth,
                    'citizenship' => $intake->citizenship,
                    'religion' => $intake->religion,
                    'campus_preference_1' => 'Tagudin',
                    'campus_preference_2' => $intake->campusPreference2,
                ],
            );

            $identity = ApplicantIdentity::query()->whereKey($identity->id)->lockForUpdate()->firstOrFail();
            $identityUpdates = array_filter([
                'suffix' => $intake->suffix,
                'email' => $intake->contactEmail,
                'phone' => $intake->contactPhone,
                'lrn' => $intake->lrn,
                'place_of_birth' => $intake->placeOfBirth,
                'citizenship' => $intake->citizenship,
                'religion' => $intake->religion,
                'campus_preference_2' => $intake->campusPreference2,
            ], fn (mixed $value): bool => filled($value));
            $identity->fill([
                ...$identityUpdates,
                'campus_preference_1' => 'Tagudin',
            ])->save();

            $existing = AdmissionAttempt::query()
                ->where('applicant_identity_id', $identity->id)
                ->where('academic_cycle_id', $cycle->id)
                ->with(['academicCycle', 'identity'])
                ->first();

            if ($existing !== null) {
                throw new DuplicateAdmissionAttemptException('An admission attempt already exists for this cycle.', $existing);
            }

            $reference = $this->referenceCodeGenerator->next($cycle);
            $prefs = $intake->programPreferenceCodes;

            $gwaMeta = $intake->gwa !== null
                ? GwaScaleNormalizer::normalize($intake->gwa, $intake->gwaScale)
                : null;
            $attempt = AdmissionAttempt::query()->create([
                'applicant_identity_id' => $identity->id,
                'institution_id' => $institution->id,
                'academic_cycle_id' => $cycle->id,
                'application_window_id' => $window->id,
                'reference_code' => $reference,
                'status' => AdmissionAttempt::STATUS_PENDING,
                'preferred_program_code' => $intake->primaryProgramCode(),
                'program_preference_1_code' => $prefs[0] ?? null,
                'program_preference_2_code' => $prefs[1] ?? null,
                'applicant_type' => $intake->applicantType,
                'last_school_enrolled' => $intake->lastSchoolEnrolled,
                'strand' => $intake->strand,
                ...AdmissionEducationFields::snapshot($education),
                ...($this->educationCatalogIntake->enabled() ? $catalogIdentity : []),
                'lrn' => filled($intake->lrn) ? $intake->lrn : null,
                'place_of_birth' => filled($intake->placeOfBirth) ? $intake->placeOfBirth : null,
                'citizenship' => filled($intake->citizenship) ? $intake->citizenship : null,
                'religion' => filled($intake->religion) ? $intake->religion : null,
                'campus_preference_1' => 'Tagudin',
                'campus_preference_2' => filled($intake->campusPreference2) ? $intake->campusPreference2 : null,
                'gwa' => $gwaMeta['normalized'] ?? null,
                'privacy_policy_id' => null,
                'public_policy_id' => $policyId,
                'contact_email' => filled($intake->contactEmail) ? $intake->contactEmail : null,
                'contact_phone' => filled($intake->contactPhone) ? $intake->contactPhone : null,
                'city' => $intake->city,
                'province' => $intake->province,
                'zip_code' => $intake->zipCode,
                'indigenous_peoples_status' => $intake->indigenousPeoplesStatus,
                'cultural_minority_group' => ApplicantStatusDeclarationResponse::normalizeCulturalMinorityGroup(
                    $intake->indigenousPeoplesStatus,
                    $intake->culturalMinorityGroup,
                ),
                'pwd_status' => $intake->pwdStatus,
                'solo_parent_status' => $intake->soloParentStatus,
                'four_ps_status' => $intake->fourPsStatus,
                'payload' => array_filter([
                    'terms_accepted' => true,
                    'intake_version' => 'e2-apply-v3',
                    'gwa_meta' => $gwaMeta,
                    'consent' => [
                        'source' => 'public_policy',
                        'policy_id' => $policyId,
                        'revision_id' => $policyRevisionId,
                        'revision' => $policyRevisionNumber,
                        'digest' => $policyDigest,
                    ],
                ], static fn ($value): bool => $value !== null),
            ]);
            $requirementSet = app(EnsureAttemptRequirementChecklist::class)->handle($attempt);
            if ($documentWorkflow !== null && $documentDraft !== null) {
                $documentWorkflow->bindApplyPhotoPurposeInTransaction($documentDraft, $attempt);
            }
            $fileOutcomes = [];
            if ($documentWorkflow !== null && $documentReceipt !== null) {
                $fileOutcomes = $documentWorkflow->bindApplicationDocumentsInTransaction(
                    $documentRequest,
                    $documentReceipt,
                    $attempt,
                    $requirementSet,
                    $requirementSet?->items->keyBy('intake_requirement_id')->all() ?? [],
                    [
                        'applicant_type' => $intake->applicantType,
                        'indigenous_peoples_status' => $intake->indigenousPeoplesStatus,
                        'pwd_status' => $intake->pwdStatus,
                        'solo_parent_status' => $intake->soloParentStatus,
                        'four_ps_status' => $intake->fourPsStatus,
                    ],
                );
            }
            app(ClaimPreApplicationInquiries::class)->claimForAttempt($attempt);

            $this->recordAuditEvent->handle('admission.attempt_submitted', [
                'attempt_id' => $attempt->id,
                'reference_code' => $attempt->reference_code,
                'identity_id' => $identity->id,
                'program_preference_1' => $attempt->program_preference_1_code,
            ], $actor);

            // D-085: paper-friendly access key (hash only here; plaintext returned once + emailed).
            $token = ApplicantAccessKey::mint();
            $this->issueChallenge->handle(
                $identity,
                $attempt,
                ApplicantAccessKey::hash($token),
                'access_key',
                'submit-'.$attempt->id,
            );
            $handoff = $this->issueChallenge->issueHandoffBundle(
                $identity,
                $attempt,
                $token,
                'submitted',
                'submit',
            );

            $admissionPolicy = AdmissionNotificationPolicy::fromStorage($cycle->admission_notification_policy);

            $applicantIntent = NotificationIntent::v1(
                eventType: 'admission.submitted.v1',
                templateKey: 'admission.submitted',
                payload: [
                    ...AdmissionExaminationNoticeContext::admissionPayload($attempt, 'submitted'),
                    'action_label' => 'Open applicant portal',
                    'action_url' => AdmissionExaminationNoticeContext::url('applicant.portal'),
                    'attempt_id' => $attempt->id,
                    'reference_code' => $attempt->reference_code,
                ],
                channels: [NotificationDelivery::CHANNEL_IN_APP],
            );
            $createdDeliveries = $createdDeliveries->concat($this->notificationDispatcher->dispatch(
                $applicantIntent,
                hash('sha256', "admission.submitted:{$attempt->id}:v{$attempt->version}"),
                [$identity],
                $applicantIntent->channels,
            ));

            if ($admissionPolicy->registrarNewSubmissionAlertEnabled) {
                $registrarRecipients = NotificationRecipients::registrarApplicationViewersFor($identity, $this->authorizer);

                if ($registrarRecipients->isNotEmpty()) {
                    $staffIntent = NotificationIntent::v1(
                        eventType: 'admission.new_submission.v1',
                        templateKey: 'admission.new_submission',
                        payload: [
                            ...AdmissionExaminationNoticeContext::admissionPayload($attempt, 'new-submission'),
                            'action_label' => 'Open admissions queue',
                            'action_url' => AdmissionExaminationNoticeContext::url('admissions.index'),
                            'attempt_id' => $attempt->id,
                            'reference_code' => $attempt->reference_code,
                        ],
                        channels: [NotificationDelivery::CHANNEL_IN_APP],
                    );
                    $createdDeliveries = $createdDeliveries->concat($this->notificationDispatcher->dispatch(
                        $staffIntent,
                        hash('sha256', "admission.new_submission:{$attempt->id}:v1"),
                        $registrarRecipients,
                        $staffIntent->channels,
                    ));
                }
            }

            $autoAssignOperation = null;
            if ($attempt->status === AdmissionAttempt::STATUS_PENDING && ! $window->requiresAcceptanceForExamScheduling()) {
                $autoAssignOperation = Operation::query()->firstOrCreate(
                    ['idempotency_key' => AutoAssignSubmittedAttemptJob::idempotencyKey((int) $attempt->id)],
                    [
                        'type' => AutoAssignSubmittedAttemptJob::OPERATION_TYPE,
                        'status' => Operation::STATUS_PENDING,
                        'attempts' => 0,
                        'payload' => [
                            'admission_attempt_id' => (int) $attempt->id,
                            'academic_cycle_id' => (int) $cycle->id,
                            'application_window_id' => (int) $window->id,
                        ],
                    ],
                );
            }

            return [
                'attempt' => $attempt->fresh(),
                'access_token' => $token,
                'credential_handoff' => $handoff,
                'replayed' => false,
                'file_outcomes' => $fileOutcomes,
                'auto_assign_operation' => $autoAssignOperation,
            ];
        });
        NotificationIntentDispatcher::enqueueAfterCommit($createdDeliveries);

        $autoAssignOperation = $result['auto_assign_operation'] ?? null;
        unset($result['auto_assign_operation']);

        if ($autoAssignOperation instanceof Operation) {
            try {
                AutoAssignSubmittedAttemptJob::enqueuePendingForOperation($autoAssignOperation);
            } catch (\Throwable $exception) {
                Log::warning('Post-commit exam auto-assignment enqueue failed; recovery sweep will retry.', [
                    'operation_id' => $autoAssignOperation->id,
                    'attempt_id' => $autoAssignOperation->payload['admission_attempt_id'] ?? null,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return $result;
    }
}
