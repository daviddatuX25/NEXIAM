<?php

namespace App\Http\Controllers\Admission;

use App\Admission\Actions\SubmitAdmissionAttempt;
use App\Admission\Exceptions\DuplicateAdmissionAttemptException;
use App\Admission\Queries\AttemptRequirementChecklistQuery;
use App\Admission\Queries\CurrentIntakeQuery;
use App\Admission\Queries\EducationCatalogIntake;
use App\Admission\Queries\IntakeCatalogQuery;
use App\Admission\Queries\IntakeRequirementsForApplicantQuery;
use App\Admission\Queries\RegistrarHandInReminderQuery;
use App\Admission\Support\AdmissionEducationFields;
use App\Admission\Support\ApplicantScope;
use App\Foundation\Queries\ApplicationSuggestionListsQuery;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admission\SubmitAdmissionRequest;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\AdmissionDocumentDraft;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\ApplicationWindow;
use App\Models\Foundation\Institution;
use App\Models\Foundation\IntakeRequirement;
use App\Reports\Services\AdmissionSlipPrintService;
use App\Support\Media\DocumentStorageMode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Public applicant apply flow: render the intake form, submit a new admission
 * attempt, and show the one-time confirmation with reference + access key.
 * No staff capability gates — this is the applicant-facing surface.
 */
class ApplicantApplyController extends Controller
{
    public function applyForm(Request $request, IntakeCatalogQuery $catalog, CurrentIntakeQuery $currentIntake, ApplicationSuggestionListsQuery $suggestionLists, EducationCatalogIntake $educationCatalogIntake): Response
    {
        $request->session()->forget(['submission_guidance', 'confirmation_voucher_token', 'confirmation_attempt_id']);
        $institution = Institution::current();
        $period = $currentIntake->forInstitution($institution);
        $cycle = $period['cycle'] ?? null;
        $window = $period['window'] ?? null;
        $policy = $period['policy'] ?? null;
        $publishedPolicyRevision = $policy?->publishedRevision;
        $educationCatalogs = $educationCatalogIntake->forApplicantIntake((int) $institution->id);
        $intakeSuggestions = $suggestionLists->forPublic((int) $institution->id);
        $catalogData = $catalog->forInstitution((int) $institution->id);
        $prefill = $request->session()->pull('application_opening_prefill');
        $prefilledEmail = '';
        if (
            is_array($prefill)
            && is_string($prefill['email'] ?? null)
            && filter_var($prefill['email'], FILTER_VALIDATE_EMAIL) !== false
            && is_numeric($prefill['expires_at'] ?? null)
            && (int) $prefill['expires_at'] > time()
        ) {
            $prefilledEmail = $prefill['email'];
        }

        return Inertia::render('Admission/Apply', [
            'opening_alerts_available' => (bool) config('application-opening-alerts.enabled', false),
            'document_uploads_enabled' => DocumentStorageMode::enabled(),
            'prefilled_email' => $prefilledEmail,
            'page_state' => $window === null ? 'empty' : 'ready',
            'institution' => [
                'id' => $institution->id,
                ...$institution->toPublicArray(),
            ],
            'cycle' => $cycle === null ? null : [
                'id' => $cycle->id,
                'name' => $cycle->name,
            ],
            'window' => $window === null ? null : [
                'id' => $window->id,
                'name' => $window->name,
                'opens_at' => $window->opens_at?->toIso8601String(),
                'closes_at' => $window->closes_at?->toIso8601String(),
            ],
            'intake_suggestions' => $intakeSuggestions,
            'programs' => $catalogData['programs'],
            'education_catalogs' => $educationCatalogs,
            'education_catalog_options_url' => route('apply.education-options'),
            'school_suggestions_url' => route('apply.school-suggestions'),
            'school_suggestions_next_cursor' => $intakeSuggestions['schools_next_cursor'],
            'shs_options' => $educationCatalogs['enabled'] ? [] : AdmissionEducationFields::NEW_APPLICANT_SHS_OPTIONS,
            'grade_fields' => [],
            'privacy_policy' => $policy === null || $publishedPolicyRevision === null ? null : [
                'id' => (int) $policy->getKey(),
                'revision_id' => (int) $publishedPolicyRevision->getKey(),
                'revision_number' => (int) $publishedPolicyRevision->revision,
                'title' => $publishedPolicyRevision->title,
                'content' => $publishedPolicyRevision->content,
                'digest' => $publishedPolicyRevision->contentDigest(),
            ],
            'application_conflict' => $request->session()->get('application_conflict'),
        ]);
    }

    public function submit(
        SubmitAdmissionRequest $request,
        SubmitAdmissionAttempt $submit,
        IntakeRequirementsForApplicantQuery $requirements,
    ): RedirectResponse {
        $institution = Institution::current();
        $applicantType = (string) $request->validated('applicant_type');
        $intakeRequirements = $requirements->forApplicantType((int) $institution->id, $applicantType);
        $cycle = AcademicCycle::query()->findOrFail($request->integer('academic_cycle_id'));
        $window = ApplicationWindow::query()->findOrFail($request->integer('application_window_id'));

        try {
            $result = $submit->handle(
                $institution,
                $cycle,
                $window,
                $request->toIntakeData(),
                documentRequest: DocumentStorageMode::enabled() ? $request : null,
                documentDraft: DocumentStorageMode::enabled() && $request->filled('document_draft_id')
                    ? AdmissionDocumentDraft::query()->find($request->validated('document_draft_id'))
                    : null,
            );
        } catch (DuplicateAdmissionAttemptException $e) {
            $conflictData = null;
            if ($e->existingAttempt !== null) {
                $conflictData = [
                    'reference_code' => $e->existingAttempt->reference_code,
                    'cycle_name' => $e->existingAttempt->academicCycle?->name ?? $cycle->name,
                    'status' => $e->existingAttempt->status,
                    'applicant_name' => $e->existingAttempt->identity?->fullName() ?? trim("{$request->validated('first_name')} {$request->validated('last_name')}"),
                    'created_at' => $e->existingAttempt->created_at?->format('F d, Y'),
                ];
            }

            return back()
                ->withInput()
                ->with('application_conflict', $conflictData)
                ->withErrors(['identity' => 'An application for this person already exists for the current admission period.']);
        }

        $request->session()->put('confirmation_attempt_id', (int) $result['attempt']->getKey());
        $request->session()->put('confirmation_reference_code', (string) $result['attempt']->reference_code);
        $request->session()->put('submission_guidance', [
            'intake_requirements' => $intakeRequirements,
            'document_file_outcomes' => $result['file_outcomes'] ?? [],
        ]);

        if ($result['replayed'] ?? false) {
            $request->session()->forget(['access_key', 'credential_handoff', 'confirmation_voucher_token']);

            return redirect()->route('apply.confirmation')->withCookie($this->applicantSubmittedCookie($request));
        }

        $request->session()->put(
            'confirmation_voucher_token',
            (string) $result['credential_handoff']['voucher_token'],
        );

        return redirect()->route('apply.confirmation')->with([
            'reference_code' => $result['attempt']->reference_code,
            'access_key' => $result['access_token'],
            'credential_handoff' => $result['credential_handoff'] ?? null,
        ])->withCookie($this->applicantSubmittedCookie($request));
    }

    public function confirmation(Request $request, AttemptRequirementChecklistQuery $checklist, RegistrarHandInReminderQuery $handInReminder): Response
    {
        $submissionGuidance = $request->session()->get('submission_guidance', []);
        $referenceCode = $request->session()->get('reference_code') ?? $request->session()->get('confirmation_reference_code');
        $rawDocumentOutcomes = $submissionGuidance['document_file_outcomes'] ?? [];
        $validDocumentOutcomes = [];
        $requirementIds = [];
        if (is_array($rawDocumentOutcomes)) {
            foreach ($rawDocumentOutcomes as $outcome) {
                if (! is_array($outcome)) {
                    continue;
                }

                $requirementId = filter_var($outcome['requirement_id'] ?? null, FILTER_VALIDATE_INT);
                if ($requirementId === false || $requirementId < 1 || ! is_string($outcome['status'] ?? null)) {
                    continue;
                }

                $validDocumentOutcomes[] = ['requirement_id' => $requirementId, 'status' => $outcome['status']];
                $requirementIds[] = $requirementId;
            }
        }
        $requirementLabels = $requirementIds === []
            ? []
            : IntakeRequirement::query()
                ->where('institution_id', Institution::current()->getKey())
                ->whereIn('id', array_values(array_unique($requirementIds)))
                ->pluck('label', 'id')
                ->all();
        $outcomeMessages = [
            'attached' => ['status' => 'Attached', 'tone' => 'success', 'message' => 'This optional copy was attached to your application. Physical verification remains separate.'],
            'pending_processing' => ['status' => 'Still processing', 'tone' => 'pending', 'message' => 'This copy was received but is not ready for review yet. It does not count as physical verification.'],
            'failed' => ['status' => 'Not attached', 'tone' => 'warning', 'message' => 'This copy could not be attached. Your application was still submitted; you can upload it later in My Application.'],
            'skipped_policy_changed' => ['status' => 'Requirements changed', 'tone' => 'warning', 'message' => 'The document requirements changed before this copy could be attached. Your application was still submitted.'],
            'expired' => ['status' => 'Upload expired', 'tone' => 'warning', 'message' => 'This optional upload expired before it could be attached. Your application was still submitted.'],
            'skipped_inapplicable' => ['status' => 'Not applicable', 'tone' => 'neutral', 'message' => 'This copy did not apply to the submitted application and was not attached.'],
        ];
        $documentFileOutcomes = [];
        foreach ($validDocumentOutcomes as $outcome) {
            $presentation = $outcomeMessages[$outcome['status']] ?? [
                'status' => 'Not attached',
                'tone' => 'warning',
                'message' => 'This optional copy was not attached. Your application was still submitted.',
            ];
            $documentFileOutcomes[] = [
                'label' => (string) ($requirementLabels[$outcome['requirement_id']] ?? 'Optional document copy'),
                ...$presentation,
            ];
        }

        $documentChecklist = null;
        $registrarHandInReminder = null;
        $confirmationAttemptId = filter_var(
            $request->session()->get('confirmation_attempt_id'),
            FILTER_VALIDATE_INT,
        );
        if ($referenceCode !== null && $confirmationAttemptId !== false && $confirmationAttemptId !== null) {
            $attempt = AdmissionAttempt::query()
                ->whereKey($confirmationAttemptId)
                ->where('institution_id', Institution::current()->getKey())
                ->where('reference_code', $referenceCode)
                ->first();
            if ($attempt !== null) {
                $projection = $checklist->get($attempt);
                if (($projection['status'] ?? null) === 'current'
                    && ($projection['source'] ?? null) === 'snapshot'
                    && ($projection['set']['is_current'] ?? false)
                    && is_array($projection['items'] ?? null)) {
                    $documentChecklist = [
                        'status' => 'current',
                        'source' => 'snapshot',
                        'set' => [
                            'is_current' => true,
                            'applicant_track' => $projection['set']['applicant_track'],
                            'catalog_version' => $projection['set']['catalog_version'],
                        ],
                        'items' => array_map(static fn (array $item): array => [
                            'id' => $item['id'],
                            'code' => $item['code'],
                            'label' => $item['label'],
                            'item_kind' => $item['item_kind'],
                            'is_mandatory' => $item['is_mandatory'],
                            'latest_status' => $item['latest_status'],
                            'latest_verified_at' => $item['latest_verified_at'],
                            'applicant_instruction' => $item['applicant_instruction'],
                        ], $projection['items']),
                    ];
                    $registrarHandInReminder = $handInReminder->handle(
                        $documentChecklist,
                        (int) $attempt->institution_id,
                    );
                }
            }
        }
        $printUrl = null;
        if ($referenceCode !== null) {
            $printUrl = route('apply.confirmation.print', [
                'reference' => $referenceCode,
                'hash' => hash_hmac('sha256', (string) $referenceCode, (string) config('app.key')),
            ]);
        }

        cookie()->queue($this->applicantSubmittedCookie($request));

        return Inertia::render('Admission/Confirmation', [
            'page_state' => 'ready',
            // Pull once — plaintext key must not remain in session after render.
            'access_key' => $request->session()->pull('access_key'),
            'credential_handoff' => $request->session()->pull('credential_handoff'),
            'reference_code' => $referenceCode,
            'intake_requirements' => $submissionGuidance['intake_requirements'] ?? null,
            'document_file_outcomes' => $documentFileOutcomes,
            'print_url' => $printUrl,
            'document_checklist' => $documentChecklist,
            'registrar_hand_in_reminder' => $registrarHandInReminder,
            'portal_entry_error' => $request->session()->pull('portal_entry_error'),
        ]);
    }

    public function printConfirmationSlip(
        Request $request,
        AdmissionSlipPrintService $service
    ): \Symfony\Component\HttpFoundation\Response {
        $reference = (string) $request->query('reference');
        $hash = (string) $request->query('hash');

        $sessionRef = (string) ($request->session()->get('confirmation_reference_code') ?? $request->session()->get('reference_code') ?? '');
        $validHash = $reference !== '' && hash_equals(hash_hmac('sha256', $reference, (string) config('app.key')), $hash);
        $validSession = $reference !== '' && hash_equals($sessionRef, $reference);

        $attempt = null;
        if ($validHash || $validSession) {
            $attempt = AdmissionAttempt::query()
                ->where('reference_code', $reference)
                ->first();
        } elseif ($request->user()?->applicantAccount()->exists()) {
            $identityId = ApplicantScope::identityIdForUser($request->user());
            if ($identityId !== null) {
                $attempt = AdmissionAttempt::query()
                    ->where('applicant_identity_id', $identityId)
                    ->where('reference_code', $reference)
                    ->first();
            }
        }

        abort_if($attempt === null, 404);

        $pdfDownloadUrl = route('apply.confirmation.print', [
            'reference' => $reference,
            'hash' => $hash,
            'format' => 'pdf',
        ]);

        return $service->renderResponse($attempt, $request, $pdfDownloadUrl);
    }

    private function applicantSubmittedCookie(Request $request): Cookie
    {
        return cookie(
            name: 'nexiam_applicant_submitted',
            value: '1',
            minutes: 60 * 24 * 365,
            path: '/',
            domain: null,
            secure: $request->isSecure(),
            httpOnly: false,
            raw: false,
            sameSite: 'lax',
        );
    }
}
