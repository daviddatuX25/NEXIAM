<?php

namespace App\Admission\Actions;

use App\Admission\Support\AdmissionDocumentWorkflow;
use App\Admission\Support\AttemptProgramFacts;
use App\Admission\Support\EducationCatalogCorrectionIdentity;
use App\Admission\Support\SyncApplicantIdentity;
use App\Admission\Support\AdmissionEducationFields;
use App\Admission\Enums\ApplicantStatusDeclarationResponse;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Foundation\IntakeRequirementPolicyCondition;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Post-accept authorized demographic/field amendment (scalable C6 path).
 *
 * - Status stays accepted → isExamEligible() remains true → no retake / reassignment required
 * - Attempt id + reference_code stay stable (ExamAssignment FK unchanged)
 * - Identity core may be corrected with duplicate-key guard + full audit
 * - Requires explicit authority reason (never quiet CorrectAdmissionAttempt)
 */
class AuthorizeAcceptedAdmissionAmendment
{
    public function __construct(
        private readonly RecordAuditEvent $recordAuditEvent,
        private readonly SyncApplicantIdentity $syncIdentity,
    ) {}

    /**
     * @param  array<string, mixed>  $changes
     */
    public function handle(
        AdmissionAttempt $attempt,
        User $actor,
        int $expectedVersion,
        string $reason,
        array $changes,
    ): AdmissionAttempt {
        $reason = trim($reason);
        if ($reason === '') {
            throw new RuntimeException('Authority reason is required for post-accept amendment.');
        }

        return DB::transaction(function () use ($attempt, $actor, $expectedVersion, $reason, $changes): AdmissionAttempt {
            app(EducationCatalogCorrectionIdentity::class)->lockInstitutionFence($attempt, $changes, $actor, requireAcceptance: true);
            $attempt = AdmissionAttempt::query()->lockForUpdate()->findOrFail($attempt->id);
            $beforeDocumentFacts = $attempt->only(['applicant_type', ...IntakeRequirementPolicyCondition::ALLOWED_FIELDS]);

            if ((int) $attempt->version !== $expectedVersion) {
                throw new RuntimeException('Stale admission attempt version.');
            }

            if ($attempt->status !== AdmissionAttempt::STATUS_ACCEPTED) {
                throw new RuntimeException('Only accepted applications use authorized amendment. Use Update for applicant while pending.');
            }

            if (AttemptProgramFacts::isClearanceConfirmed($attempt)) {
                throw new RuntimeException('Admission clearance is confirmed. Reopen clearance with a reason before amending this application.');
            }

            if (AttemptProgramFacts::activeStamp($attempt) !== null) {
                throw new RuntimeException('This admission has effective legacy enrollment history and is read-only pending reviewed disposition.');
            }

            $beforeAttempt = $attempt->only([
                'contact_email', 'contact_phone', 'applicant_type', 'last_school_enrolled', 'strand',
                'program_preference_1_code', 'program_preference_2_code', 'program_preference_3_code',
                'preferred_program_code', 'address_line', 'city', 'province', 'zip_code', 'gwa',
                ...AdmissionEducationFields::NEW_FIELDS,
                'education_catalog_entry_id',
                'education_catalog_entry_version',
                'education_catalog_choice',
                'education_catalog_snapshot',
            ]);
            AdmissionEducationFields::validateChanges($attempt, $changes);

            $identityResult = $this->syncIdentity->handle($attempt, $changes, allowBirthdate: true);
            $identityChanged = $identityResult['changed'];
            $attemptFields = array_replace(
                $this->attemptFieldPayload($changes),
                app(EducationCatalogCorrectionIdentity::class)->resolve($attempt, $changes),
            );
            foreach (['lrn', 'place_of_birth', 'citizenship', 'religion'] as $snapshotField) {
                if (array_key_exists($snapshotField, $identityChanged)) {
                    $attemptFields[$snapshotField] = $identityResult['after'][$snapshotField];
                }
            }

            foreach ($identityResult['synced_attempt_contact'] as $contactField => $contactValue) {
                if (! array_key_exists($contactField, $attemptFields) || (string) ($attemptFields[$contactField] ?? '') === (string) ($attempt->{$contactField} ?? '')) {
                    $attemptFields[$contactField] = $contactValue;
                }
            }
            $effectiveDeclaration = array_key_exists('indigenous_peoples_status', $attemptFields)
                ? $attemptFields['indigenous_peoples_status']
                : $attempt->indigenous_peoples_status;
            $requestedGroup = array_key_exists('cultural_minority_group', $attemptFields)
                ? $attemptFields['cultural_minority_group']
                : $attempt->cultural_minority_group;
            $normalizedGroup = ApplicantStatusDeclarationResponse::normalizeCulturalMinorityGroup($effectiveDeclaration, $requestedGroup);
            if (array_key_exists('cultural_minority_group', $attemptFields) || $normalizedGroup !== $attempt->cultural_minority_group) {
                $attemptFields['cultural_minority_group'] = $normalizedGroup;
            }

            if ($identityChanged === [] && $attemptFields === []) {
                throw new RuntimeException('No fields to amend.');
            }

            $attempt->fill(array_merge($attemptFields, [
                'version' => $attempt->version + 1,
            ]));
            $programCodes = array_values(array_filter([
                $attempt->program_preference_1_code,
                $attempt->program_preference_2_code,
            ], static fn (?string $code): bool => filled($code)));
            if (($attempt->applicant_type !== 'als' && ! filled($attempt->strand))
                || count($programCodes) !== 2
                || count(array_unique($programCodes)) !== 2
                || Program::query()
                    ->where('institution_id', $attempt->institution_id)
                    ->where('is_active', true)
                    ->where('is_admission_offered', true)
                    ->whereIn('code', $programCodes)
                    ->count() !== 2) {
                throw ValidationException::withMessages([
                    'program_preference_2_code' => 'An accepted application must retain two distinct programs currently offered at this institution, and non-ALS applicants must retain a strand.',
                ]);
            }
            $attempt->save();
            if (\App\Support\Media\DocumentStorageMode::enabled()) {
                app(AdmissionDocumentWorkflow::class)->invalidateReferencedFacts(
                    $attempt,
                    $beforeDocumentFacts,
                    $attempt->only(['applicant_type', ...IntakeRequirementPolicyCondition::ALLOWED_FIELDS]),
                    $actor,
                );
            }

            $this->recordAuditEvent->handle('admission.accepted_amendment_authorized', [
                'attempt_id' => $attempt->id,
                'reference_code' => $attempt->reference_code,
                'reason' => $reason,
                'status_unchanged' => AdmissionAttempt::STATUS_ACCEPTED,
                'exam_eligible' => true,
                'retake_required' => false,
                'identity_fields' => array_keys($identityChanged),
                'attempt_fields' => array_keys($attemptFields),
                'before_identity' => $identityResult['before'],
                'after_identity' => $identityResult['after'],
                'before_attempt' => $beforeAttempt,
                'assignment_count' => $attempt->examAssignments()->count(),
            ], (string) $actor->id);

            return $attempt->fresh(['identity', 'gradeValues']);
        });
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function attemptFieldPayload(array $changes): array
    {
        $fillable = [
            'preferred_program_code',
            'program_preference_1_code',
            'program_preference_2_code',
            'contact_email',
            'contact_phone',
            'applicant_type',
            'last_school_enrolled',
            'strand',
            'lrn',
            'place_of_birth',
            'citizenship',
            'religion',
            'address_line',
            'city',
            'province',
            'zip_code',
            'campus_preference_2',
            'indigenous_peoples_status',
            'cultural_minority_group',
            'pwd_status',
            'solo_parent_status',
            'four_ps_status',
            ...AdmissionEducationFields::NEW_FIELDS,
        ];

        $payload = [];
        foreach ($fillable as $field) {
            if (array_key_exists($field, $changes)) {
                $val = $changes[$field];
                $payload[$field] = ($val === '' ? null : $val);
            }
        }

        if (isset($payload['program_preference_1_code']) && ! isset($payload['preferred_program_code'])) {
            $payload['preferred_program_code'] = $payload['program_preference_1_code'];
        }

        return $payload;
    }
}
