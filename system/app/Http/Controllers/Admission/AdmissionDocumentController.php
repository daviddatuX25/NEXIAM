<?php

namespace App\Http\Controllers\Admission;

use App\Admission\Actions\ReconcileAttemptRequirementSet;
use App\Admission\Queries\AdmissionDocumentSurfaceQuery;
use App\Admission\Queries\CurrentIntakeQuery;
use App\Admission\Support\AdmissionDocumentWorkflow;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admission\AcceptIcatPhotoPurposeRequest;
use App\Http\Requests\Admission\AcceptOwnIcatPhotoPurposeRequest;
use App\Http\Requests\Admission\CreateDocumentDraftRequest;
use App\Http\Requests\Admission\DocumentApplicabilityRequest;
use App\Http\Requests\Admission\PreviewIcatPhotoRequest;
use App\Http\Requests\Admission\ReviewAdmissionDocumentSubmissionRequest;
use App\Http\Requests\Admission\SelectApplyIcatPhotoRequest;
use App\Http\Requests\Admission\SelectIcatPhotoRequest;
use App\Http\Requests\Admission\StageAdmissionDocumentRequest;
use App\Http\Requests\Registrar\ReconcileAdmissionRequirementsRequest;
use App\Http\Requests\Setup\DocumentReferenceSampleRequest;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Foundation\Institution;
use App\Support\Media\DocumentStorageMode;
use App\Support\Media\ManagedAssetReadLease;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdmissionDocumentController extends Controller
{
    public function __construct(
        private readonly AdmissionDocumentWorkflow $workflow,
        private readonly AdmissionDocumentSurfaceQuery $surfaces,
    ) {
        abort_unless(
            DocumentStorageMode::enabled(),
            404,
        );
    }

    public function requirements(DocumentApplicabilityRequest $request, CurrentIntakeQuery $intake): JsonResponse
    {
        $institution = Institution::current();
        $period = $intake->forInstitution($institution);
        abort_unless(
            (int) ($period['cycle']?->id ?? 0) === $request->integer('academic_cycle_id')
                && (int) ($period['window']?->id ?? 0) === $request->integer('application_window_id'),
            409,
        );
        $items = $this->workflow->applicableApplyRequirements(
            (int) $institution->getKey(),
            $request->validated('applicant_type'),
            $request->validated(),
        );
        $items = array_values(array_filter($items, fn (array $item): bool => $item['can_upload']));
        foreach ($items as &$item) {
            $item['expected_policy_revision'] = $item['policy_revision'];
            $item['upload_url'] = route('apply.documents.stage');
            if ($item['requirement_code'] === 'passport_photos'
                && $item['include_photo_on_official_form']
                && is_array($item['photo_purpose'])) {
                $item['photo_purpose_acceptance_url'] = route('apply.documents.photo-purpose');
                $item['photo_preview_url'] = route('apply.documents.photo-preview');
                $item['photo_selection_url'] = route('apply.documents.photo-selection');
            }
            if ($item['sample'] !== null) {
                $parameters = ['requirement' => $item['requirement_id'], 'sample' => $item['sample']['id']];
                $item['sample']['view_url'] = route('document-requirements.samples.show', $parameters);
                $item['sample']['preview_url'] = route('document-requirements.samples.preview', [...$parameters, 'page' => 1]);
            }
        }
        unset($item);

        return response()->json(['items' => $items])->header('Cache-Control', 'private, no-store');
    }

    public function draft(CreateDocumentDraftRequest $request, CurrentIntakeQuery $intake): JsonResponse
    {
        $institution = Institution::current();
        $period = $intake->forInstitution($institution);
        abort_unless(
            $period['cycle'] !== null && $period['window'] !== null
                && (int) $period['cycle']->id === $request->integer('academic_cycle_id')
                && (int) $period['window']->id === $request->integer('application_window_id'),
            409,
        );

        return response()->json($this->workflow->createApplyDraft(
            $request,
            $institution,
            $period['cycle'],
            $request->integer('public_policy_id'),
            $request->integer('public_policy_revision_id'),
            $request->validated('public_policy_revision_digest'),
        ))->header('Cache-Control', 'private, no-store');
    }

    public function stage(StageAdmissionDocumentRequest $request): JsonResponse
    {
        return response()->json($this->workflow->stageApplyDocument(
            $request,
            $request->validated('document_draft_id'),
            $request->validated('operation_id'),
            $request->integer('requirement_id'),
            $request->integer('expected_policy_revision'),
            $request->file('file'),
            $request->safe()->only(['applicant_type', 'indigenous_peoples_status', 'pwd_status', 'solo_parent_status', 'four_ps_status']),
            $request->integer('public_policy_id'),
            $request->integer('public_policy_revision_id'),
            $request->validated('public_policy_revision_digest'),
        ))->header('Cache-Control', 'private, no-store');
    }

    public function acceptApplyPhotoPurpose(AcceptIcatPhotoPurposeRequest $request): JsonResponse
    {
        $receipt = $this->workflow->acceptApplyPhotoPurpose($request, $request->validated());

        return response()->json([
            'accepted' => true,
            'purpose_version' => (int) $receipt->photo_purpose_version,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function applyPhotoPreview(PreviewIcatPhotoRequest $request): JsonResponse
    {
        $data = $request->validated();

        return response()->json($this->workflow->previewApplyDraftPhoto(
            $request,
            $data['document_draft_id'],
            $data['handle'],
            (int) $data['expected_policy_revision'],
        ))->header('Cache-Control', 'private, no-store');
    }

    public function applyPhotoSelection(SelectApplyIcatPhotoRequest $request): JsonResponse
    {
        $data = $request->validated();
        $receipt = $this->workflow->selectApplyDraftPhoto(
            $request,
            (string) $data['document_draft_id'],
            isset($data['preview_receipt_id']) ? (int) $data['preview_receipt_id'] : null,
            $data['operation_id'],
            $request->boolean('selected'),
        );

        return response()->json([
            'selected' => (bool) $receipt->selected,
            'selection_receipt_id' => (int) $receipt->getKey(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function acceptOwnPhotoPurpose(AcceptOwnIcatPhotoPurposeRequest $request, AdmissionAttempt $attempt): JsonResponse
    {
        $receipt = $this->workflow->acceptOwnPhotoPurpose($request->user(), $attempt, $request->validated());

        return response()->json([
            'accepted' => true,
            'purpose_version' => (int) $receipt->photo_purpose_version,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function ownPhotoPreview(Request $request, AdmissionAttempt $attempt): JsonResponse
    {
        return response()->json($this->workflow->previewOwnPhoto($request->user(), $attempt))
            ->header('Cache-Control', 'private, no-store');
    }

    public function ownPhotoSelection(SelectIcatPhotoRequest $request, AdmissionAttempt $attempt): JsonResponse
    {
        $data = $request->validated();
        $receipt = $this->workflow->selectOwnPhoto(
            $request->user(),
            $attempt,
            isset($data['preview_receipt_id']) ? (int) $data['preview_receipt_id'] : null,
            $data['operation_id'],
            $request->boolean('selected'),
        );

        return response()->json([
            'selected' => (bool) $receipt->selected,
            'selection_receipt_id' => (int) $receipt->getKey(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(StageAdmissionDocumentRequest $request, AdmissionAttempt $attempt): JsonResponse
    {
        return response()->json($this->workflow->stageExistingAttemptDocument(
            $attempt,
            $request->user(),
            $request->integer('expected_attempt_version'),
            $request->integer('set_id'),
            $request->integer('item_id'),
            $request->validated('operation_id'),
            $request->file('file'),
            $request->integer('expected_policy_revision'),
            $request,
        ))->header('Cache-Control', 'private, no-store');
    }

    public function review(ReviewAdmissionDocumentSubmissionRequest $request, AdmissionAttempt $attempt, int $submission): JsonResponse
    {
        abort_unless($submission === $request->integer('submission_revision_id'), 409);
        $review = $this->workflow->reviewSubmission($attempt, $request->user(), $request->validated());

        return response()->json(['review_id' => (int) $review->getKey(), 'outcome' => $review->outcome])
            ->header('Cache-Control', 'private, no-store');
    }

    public function reconcile(ReconcileAdmissionRequirementsRequest $request, AdmissionAttempt $attempt, ReconcileAttemptRequirementSet $action): RedirectResponse
    {
        $action->handle(
            $attempt,
            $request->user(),
            $request->integer('expected_version'),
            $request->integer('previous_set_id'),
            $request->validated('reason'),
            $request->validated('idempotency_key'),
        );

        return back()->with('status', 'Requirement changes reviewed. Previous evidence remains historical; verify the new checklist separately.');
    }

    public function attachSample(DocumentReferenceSampleRequest $request, int $requirement): JsonResponse
    {
        return response()->json($this->workflow->attachReferenceSample(
            $request->user(),
            $requirement,
            $request->integer('expected_version'),
            $request->integer('expected_policy_revision'),
            $request->validated('predecessor_sample_revision_id'),
            $request->validated('idempotency_key'),
            $request->validated('caption'),
            $request->validated('content_attestation'),
            $request->file('file'),
            $request,
        ))->header('Cache-Control', 'private, no-store');
    }

    public function withdrawSample(DocumentReferenceSampleRequest $request, int $requirement): JsonResponse
    {
        return response()->json($this->workflow->withdrawReferenceSample(
            $request->user(),
            $requirement,
            $request->integer('expected_version'),
            $request->integer('expected_policy_revision'),
            $request->integer('predecessor_sample_revision_id'),
            $request->validated('idempotency_key'),
        ))->header('Cache-Control', 'private, no-store');
    }

    public function sample(int $requirement, int $sample): Response
    {
        return Inertia::render('Admission/DocumentReferenceSample', [
            ...$this->surfaces->currentPublicSample($requirement, $sample),
            'institution' => Institution::current()->toPublicArray(),
        ]);
    }

    public function samplePreview(int $requirement, int $sample, int $page): StreamedResponse
    {
        return $this->stream($this->workflow->openCurrentSamplePreviewLease($requirement, $sample, $page), true);
    }

    public function ownDownload(Request $request, AdmissionAttempt $attempt, int $submission): StreamedResponse
    {
        return $this->stream($this->workflow->openOwnSubmissionReadLease($request->user(), $attempt, $submission), false);
    }

    public function staffDownload(Request $request, AdmissionAttempt $attempt, int $submission): StreamedResponse
    {
        return $this->stream($this->workflow->openStaffSubmissionReadLease($request->user(), $attempt, $submission), false);
    }

    public function ownPreview(Request $request, AdmissionAttempt $attempt, int $submission, int $page): StreamedResponse
    {
        return $this->stream($this->workflow->openOwnSubmissionPreviewLease($request->user(), $attempt, $submission, $page), true);
    }

    public function staffPreview(Request $request, AdmissionAttempt $attempt, int $submission, int $page): StreamedResponse
    {
        return $this->stream($this->workflow->openStaffSubmissionPreviewLease($request->user(), $attempt, $submission, $page), true);
    }

    private function stream(ManagedAssetReadLease $lease, bool $preview): StreamedResponse
    {
        $extension = match ($lease->mime) {
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
        };

        return response()->stream(static function () use ($lease): void {
            try {
                fpassthru($lease->stream());
            } finally {
                $lease->close();
            }
        }, 200, [
            'Content-Type' => $lease->mime,
            'Content-Length' => (string) $lease->byteSize,
            'Content-Disposition' => ($preview ? 'inline' : 'attachment').'; filename="document.'.$extension.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
