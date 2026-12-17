<?php

declare(strict_types=1);

namespace App\Admission\Support;

use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\AdmissionAttemptRequirementItem;
use App\Models\Admission\AdmissionAttemptRequirementProvenance;
use App\Models\Admission\AdmissionAttemptRequirementSet;
use App\Models\Admission\AdmissionAttemptRequirementSetTransition;
use App\Models\Admission\AdmissionDocumentApplicationReceipt;
use App\Models\Admission\AdmissionDocumentCopyReview;
use App\Models\Admission\AdmissionDocumentDraft;
use App\Models\Admission\AdmissionDocumentPhotoPreviewReceipt;
use App\Models\Admission\AdmissionDocumentPhotoSelectionReceipt;
use App\Models\Admission\AdmissionDocumentPortalStageReceipt;
use App\Models\Admission\AdmissionDocumentStageReceipt;
use App\Models\Admission\AdmissionDocumentSubmissionHead;
use App\Models\Admission\AdmissionDocumentSubmissionPreviewDerivative;
use App\Models\Admission\AdmissionDocumentSubmissionRevision;
use App\Models\Admission\AdmissionPhotoPurposeAcceptanceReceipt;
use App\Models\Communications\PublicPolicy;
use App\Models\Communications\PublicPolicyRevision;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Institution;
use App\Models\Foundation\IntakeRequirement;
use App\Models\Foundation\IntakeRequirementPolicy;
use App\Models\Foundation\IntakeRequirementPolicyCondition;
use App\Models\Foundation\IntakeRequirementSampleCommandReceipt;
use App\Models\Foundation\IntakeRequirementSamplePreviewDerivative;
use App\Models\Foundation\IntakeRequirementSampleRevision;
use App\Models\Foundation\ManagedAsset;
use App\Models\User;
use App\Reports\Services\IcatPhotoFormProcessor;
use App\Support\Media\DocumentStorageMode;
use App\Support\Media\ManagedAssetCapacityException;
use App\Support\Media\ManagedAssetConflictException;
use App\Support\Media\ManagedAssetException;
use App\Support\Media\ManagedAssetOperationInProgressException;
use App\Support\Media\ManagedAssetProcessingException;
use App\Support\Media\ManagedAssetReadLease;
use App\Support\Media\ManagedAssetStore;
use App\Support\Media\ManagedAssetUnavailableException;
use App\Testing\PracticeFixtureSet;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

/**
 * The document domain owns policy meaning and lineage; ManagedAssetStore owns bytes.
 */
final class AdmissionDocumentWorkflow
{
    private const MAX_FILES_PER_DRAFT = 10;

    private const MAX_DRAFT_BYTES = 26_214_400;

    private const DEFAULT_FILE_BYTES = 5_242_880;

    private const DRAFT_TTL_HOURS = 24;

    private const DRAFT_IDLE_TTL_HOURS = 2;

    private const MAX_ACTIVE_STREAMS_PER_SESSION = 2;

    private const STAGE_RESERVATION_LEASE_SECONDS = 120;

    private const REVIEW_CAPABILITY = 'registrar.documents.copy.review';

    private const REFERENCE_TYPE_SUBMISSION = 'admission_document_submission';

    private const REFERENCE_TYPE_SUBMISSION_PREVIEW = 'admission_document_preview';

    private const REFERENCE_TYPE_SAMPLE = 'requirement_sample';

    private const REFERENCE_TYPE_SAMPLE_PREVIEW = 'requirement_sample_preview';

    private const FIXED_FACT_KEYS = [
        'indigenous_peoples_status',
        'pwd_status',
        'solo_parent_status',
        'four_ps_status',
    ];

    /** @var array<string,AdmissionDocumentStreamReservation> */
    private array $heldStreamReservations = [];

    public function __construct(
        private readonly ManagedAssetStore $assets,
        private readonly CapabilityAuthorizer $authorizer,
        private readonly AttemptRequirementChecklistBoundary $boundary,
        private readonly AdmissionRequirementApplicabilityEvaluator $applicability,
        private readonly RecordAuditEvent $audit,
        private readonly IcatPhotoFormProcessor $photoProcessor,
    ) {}

    /**
     * Create a session-owned Apply draft after assent to the exact designated privacy revision.
     *
     * @return array{draft_id:string,app_operation_id:string}
     */
    public function createApplyDraft(
        Request $request,
        Institution $institution,
        AcademicCycle $cycle,
        int $privacyPolicyId,
        int $privacyPolicyRevisionId,
        string $privacyPolicyDigest,
    ): array {
        $this->assertStorageEnabled();
        $sessionHash = $this->sessionBindingHash($request);

        return DB::transaction(function () use ($institution, $cycle, $privacyPolicyId, $privacyPolicyRevisionId, $privacyPolicyDigest, $sessionHash): array {
            $this->assertCurrentPrivacyAssent(
                $institution,
                $cycle,
                $privacyPolicyId,
                $privacyPolicyRevisionId,
                $privacyPolicyDigest,
            );
            $draft = $this->createDraftRecord(
                $sessionHash,
                $institution,
                $cycle,
                $privacyPolicyId,
                $privacyPolicyRevisionId,
                $privacyPolicyDigest,
            );

            return [
                'draft_id' => (string) $draft->getKey(),
                'app_operation_id' => (string) Str::uuid(),
            ];
        });
    }

    public function acceptApplyPhotoPurpose(Request $request, array $attributes): AdmissionPhotoPurposeAcceptanceReceipt
    {
        $this->assertStorageEnabled();
        $this->assertPhotoSchemaReady();
        $sessionHash = $this->sessionBindingHash($request);

        return DB::transaction(function () use ($request, $attributes, $sessionHash): AdmissionPhotoPurposeAcceptanceReceipt {
            $draft = AdmissionDocumentDraft::query()
                ->whereKey(strtolower((string) $attributes['document_draft_id']))
                ->where('session_binding_hash', $sessionHash)
                ->lockForUpdate()
                ->firstOrFail();
            $this->assertDraftSession($request, $draft);
            abort_unless($draft->status === 'open'
                && $draft->expires_at !== null && $draft->expires_at->isFuture()
                && $draft->idle_expires_at !== null && $draft->idle_expires_at->isFuture(), 409);
            $this->assertCurrentPrivacyAssent(
                Institution::query()->findOrFail($draft->institution_id),
                AcademicCycle::query()->findOrFail($draft->academic_cycle_id),
                (int) $draft->privacy_policy_id,
                (int) $draft->privacy_policy_revision_id,
                (string) $draft->privacy_policy_digest,
            );
            $this->assertPhotoPrintUseEnabled((int) $draft->institution_id);
            $notice = $this->assertCurrentPhotoPurposeVersion((int) $draft->institution_id, $attributes);

            return $this->recordPhotoPurposeAcceptance(
                'draft',
                $draft->getKey(),
                null,
                null,
                $sessionHash,
                $notice,
                (string) $attributes['operation_id'],
            );
        });
    }

    public function acceptOwnPhotoPurpose(User $actor, AdmissionAttempt $attempt, array $attributes): AdmissionPhotoPurposeAcceptanceReceipt
    {
        $this->assertStorageEnabled();
        $this->assertPhotoSchemaReady();

        return DB::transaction(function () use ($actor, $attempt, $attributes): AdmissionPhotoPurposeAcceptanceReceipt {
            $freshAttempt = AdmissionAttempt::query()->whereKey($attempt->getKey())->lockForUpdate()->firstOrFail();
            $this->authorizeApplicant($actor, $freshAttempt, CapabilityCatalog::APPLICANT_DOCUMENTS_VIEW);
            $this->assertPhotoPrintUseEnabled((int) $freshAttempt->institution_id);
            $notice = $this->assertCurrentPhotoPurposeVersion((int) $freshAttempt->institution_id, $attributes);

            return $this->recordPhotoPurposeAcceptance(
                'attempt',
                null,
                $freshAttempt->getKey(),
                (int) $actor->getKey(),
                null,
                $notice,
                (string) $attributes['operation_id'],
            );
        });
    }

    public function bindApplyPhotoPurposeInTransaction(AdmissionDocumentDraft $draft, AdmissionAttempt $attempt): void
    {
        if (! Schema::hasTable('admission_photo_purpose_acceptance_receipts')) {
            return;
        }
        try {
            $acceptance = $this->currentDraftPhotoPurposeAcceptance($draft);
            $notice = app(AdmissionPhotoPurposeNotice::class)->current((int) $attempt->institution_id);
        } catch (ConflictHttpException|ModelNotFoundException) {
            return;
        }

        $this->recordPhotoPurposeAcceptance(
            'attempt',
            null,
            (int) $attempt->getKey(),
            null,
            null,
            $notice,
            (string) $acceptance->operation_id,
        );
    }

    /** @return array{preview_receipt_id:int,preview_data_url:string,preview_checksum:string,selected:bool} */
    public function previewApplyDraftPhoto(Request $request, string $draftId, string $handle, int $expectedPolicyRevision): array
    {
        $this->assertStorageEnabled();
        $this->assertPhotoSchemaReady();
        $draft = AdmissionDocumentDraft::query()->whereKey(strtolower($draftId))->firstOrFail();
        $this->assertDraftSession($request, $draft);
        $stage = AdmissionDocumentStageReceipt::query()
            ->where('draft_id', $draft->getKey())
            ->where('handle', $handle)
            ->where('status', 'staged')
            ->firstOrFail();
        $requirement = IntakeRequirement::query()
            ->whereKey($stage->intake_requirement_id)
            ->where('institution_id', $draft->institution_id)
            ->where('code', 'passport_photos')
            ->where('is_active', true)
            ->with('currentPolicy')
            ->firstOrFail();
        $policy = $requirement->currentPolicy;
        abort_unless($draft->status === 'open'
            && $draft->expires_at !== null && $draft->expires_at->isFuture()
            && $draft->idle_expires_at !== null && $draft->idle_expires_at->isFuture()
            && $stage->expires_at !== null && $stage->expires_at->isFuture()
            && $policy !== null
            && $policy->is_active
            && $policy->include_photo_on_official_form
            && (int) $requirement->current_policy_id === (int) $policy->getKey()
            && (int) $stage->policy_id === (int) $policy->getKey()
            && (int) $policy->revision === $expectedPolicyRevision
            && (int) $stage->policy_revision === $expectedPolicyRevision
            && $stage->asset_state === 'available'
            && in_array($stage->mime, ['image/jpeg', 'image/png'], true)
            && $stage->managed_asset_id !== null
            && $stage->managed_asset_revision_id !== null
            && is_string($stage->checksum), 409);
        $purposeAcceptance = $this->currentDraftPhotoPurposeAcceptance($draft);
        $lease = $this->assets->openReadLease((string) $stage->managed_asset_id, (string) $stage->managed_asset_revision_id);
        try {
            $image = $this->photoProcessor->sanitizedPreview($lease);
        } finally {
            $lease->close();
        }
        $freshDraft = AdmissionDocumentDraft::query()->whereKey($draft->getKey())->firstOrFail();
        $freshStage = AdmissionDocumentStageReceipt::query()->whereKey($stage->getKey())
            ->where('draft_id', $freshDraft->getKey())->where('handle', $handle)->where('status', 'staged')->firstOrFail();
        $this->assertDraftSession($request, $freshDraft);
        $freshRequirement = IntakeRequirement::query()->whereKey($freshStage->intake_requirement_id)
            ->where('institution_id', $freshDraft->institution_id)->where('code', 'passport_photos')
            ->with('currentPolicy')->firstOrFail();
        abort_unless($freshDraft->status === 'open'
            && $freshDraft->expires_at !== null && $freshDraft->expires_at->isFuture()
            && $freshDraft->idle_expires_at !== null && $freshDraft->idle_expires_at->isFuture()
            && $freshStage->expires_at !== null && $freshStage->expires_at->isFuture()
            && $freshRequirement->is_active
            && $freshRequirement->currentPolicy !== null
            && $freshRequirement->currentPolicy->is_active
            && $freshRequirement->currentPolicy->include_photo_on_official_form
            && (int) $freshRequirement->current_policy_id === (int) $policy->getKey()
            && (int) $freshRequirement->currentPolicy->getKey() === (int) $policy->getKey()
            && (int) $freshRequirement->currentPolicy->revision === $expectedPolicyRevision
            && $freshStage->asset_state === 'available'
            && in_array($freshStage->mime, ['image/jpeg', 'image/png'], true)
            && (string) $freshStage->managed_asset_id === (string) $stage->managed_asset_id
            && (string) $freshStage->managed_asset_revision_id === (string) $stage->managed_asset_revision_id
            && (int) $freshStage->policy_id === (int) $policy->getKey()
            && (int) $freshStage->policy_revision === $expectedPolicyRevision
            && hash_equals((string) $freshStage->checksum, (string) $stage->checksum), 409);
        $freshPurposeAcceptance = $this->currentDraftPhotoPurposeAcceptance($freshDraft);
        if ((int) $freshPurposeAcceptance->getKey() !== (int) $purposeAcceptance->getKey()
            || ! hash_equals((string) $freshPurposeAcceptance->acceptance_fingerprint, (string) $purposeAcceptance->acceptance_fingerprint)) {
            throw new ConflictHttpException('The photo-use acceptance changed while the preview was prepared. Review the current notice and preview again.');
        }
        $previewChecksum = hash('sha256', $image->bytes);
        $sessionHash = $this->sessionBindingHash($request);
        $receipt = AdmissionDocumentPhotoPreviewReceipt::query()->firstOrCreate(
            [
                'stage_receipt_id' => $stage->getKey(),
                'preview_checksum' => $previewChecksum,
                'policy_id' => $policy->getKey(),
                'policy_revision' => $policy->revision,
                'purpose_acceptance_receipt_id' => $purposeAcceptance->getKey(),
            ],
            [
                'draft_id' => $draft->getKey(),
                'admission_attempt_id' => null,
                'submission_revision_id' => null,
                'session_binding_hash' => $sessionHash,
                'managed_asset_id' => $stage->managed_asset_id,
                'managed_asset_revision_id' => $stage->managed_asset_revision_id,
                'source_checksum' => $stage->checksum,
                'purpose_acceptance_fingerprint' => $purposeAcceptance->acceptance_fingerprint,
                'created_at' => now(),
            ],
        );
        abort_unless((string) $receipt->session_binding_hash === $sessionHash
            && (string) $receipt->managed_asset_revision_id === (string) $stage->managed_asset_revision_id
            && (int) $receipt->purpose_acceptance_receipt_id === (int) $purposeAcceptance->getKey()
            && hash_equals((string) $receipt->purpose_acceptance_fingerprint, (string) $purposeAcceptance->acceptance_fingerprint)
            && hash_equals((string) $receipt->source_checksum, (string) $stage->checksum), 409);
        $selection = AdmissionDocumentPhotoSelectionReceipt::query()
            ->where('source_kind', 'draft')
            ->where('draft_id', $draft->getKey())
            ->latest('id')
            ->first();
        $selected = $selection !== null && $selection->selected
            && (int) $selection->stage_receipt_id === (int) $stage->getKey()
            && (int) $selection->purpose_acceptance_receipt_id === (int) $purposeAcceptance->getKey()
            && hash_equals((string) $selection->purpose_acceptance_fingerprint, (string) $purposeAcceptance->acceptance_fingerprint);

        return [
            'preview_receipt_id' => (int) $receipt->getKey(),
            'preview_data_url' => 'data:image/png;base64,'.base64_encode($image->bytes),
            'preview_checksum' => $previewChecksum,
            'selected' => (bool) $selected,
        ];
    }

    public function selectApplyDraftPhoto(Request $request, string $draftId, ?int $previewReceiptId, string $operationId, bool $selected): AdmissionDocumentPhotoSelectionReceipt
    {
        $this->assertStorageEnabled();
        $this->assertPhotoSchemaReady();
        $sessionHash = $this->sessionBindingHash($request);

        return DB::transaction(function () use ($request, $draftId, $previewReceiptId, $operationId, $selected, $sessionHash): AdmissionDocumentPhotoSelectionReceipt {
            $draft = AdmissionDocumentDraft::query()->whereKey(strtolower($draftId))
                ->where('session_binding_hash', $sessionHash)->lockForUpdate()->firstOrFail();
            $this->assertDraftSession($request, $draft);
            $requirement = IntakeRequirement::query()->where('institution_id', $draft->institution_id)
                ->where('code', 'passport_photos')->with('currentPolicy')->firstOrFail();
            $policy = $requirement->currentPolicy;
            abort_unless($draft->status === 'open'
                && $draft->expires_at !== null && $draft->expires_at->isFuture()
                && $draft->idle_expires_at !== null && $draft->idle_expires_at->isFuture()
                && $policy !== null, 409);
            $purposeAcceptance = null;
            $stage = null;
            $preview = null;
            if ($selected) {
                abort_unless($requirement->is_active && $policy->is_active && $policy->include_photo_on_official_form
                    && (int) $requirement->current_policy_id === (int) $policy->getKey(), 409);
                $purposeAcceptance = $this->currentDraftPhotoPurposeAcceptance($draft);
                abort_unless($previewReceiptId !== null, 422, 'Preview this exact photo before selecting it for the official form.');
                $preview = AdmissionDocumentPhotoPreviewReceipt::query()
                    ->whereKey($previewReceiptId)
                    ->where('draft_id', $draft->getKey())
                    ->where('session_binding_hash', $sessionHash)
                    ->firstOrFail();
                $stage = AdmissionDocumentStageReceipt::query()
                    ->whereKey($preview->stage_receipt_id)
                    ->where('draft_id', $draft->getKey())
                    ->where('intake_requirement_id', $requirement->getKey())
                    ->where('status', 'staged')
                    ->where('status', 'staged')
                    ->where('expires_at', '>', now())
                    ->firstOrFail();
                abort_unless((int) $preview->policy_id === (int) $policy->getKey()
                    && (int) $preview->policy_revision === (int) $policy->revision
                    && (int) $preview->purpose_acceptance_receipt_id === (int) $purposeAcceptance->getKey()
                    && hash_equals((string) $preview->purpose_acceptance_fingerprint, (string) $purposeAcceptance->acceptance_fingerprint)
                    && (string) $preview->managed_asset_id === (string) $stage->managed_asset_id
                    && (string) $preview->managed_asset_revision_id === (string) $stage->managed_asset_revision_id
                    && hash_equals((string) $preview->source_checksum, (string) $stage->checksum), 409);
            }

            return $this->recordPhotoSelection(
                'draft',
                strtolower($draftId),
                null,
                $stage?->getKey(),
                null,
                $preview?->getKey(),
                $sessionHash,
                $policy,
                $stage,
                $selected,
                $operationId,
                $purposeAcceptance,
            );
        });
    }

    /** @return array{preview_receipt_id:int,preview_data_url:string,preview_checksum:string,selected:bool} */
    public function previewOwnPhoto(User $actor, AdmissionAttempt $attempt): array
    {
        $this->assertStorageEnabled();
        $this->assertPhotoSchemaReady();
        $freshAttempt = AdmissionAttempt::query()->findOrFail($attempt->getKey());
        $this->authorizeApplicant($actor, $freshAttempt, CapabilityCatalog::APPLICANT_DOCUMENTS_VIEW);
        $purposeAcceptance = $this->currentPhotoPurposeAcceptance($freshAttempt);
        [$submission, $policy, $item] = $this->currentPhotoSubmission($freshAttempt, requirePurposeAcceptance: false);
        $lease = $this->assets->openReadLease((string) $submission->managed_asset_id, (string) $submission->managed_asset_revision_id);
        try {
            $image = $this->photoProcessor->sanitizedPreview($lease);
        } finally {
            $lease->close();
        }
        $freshAttempt = AdmissionAttempt::query()->findOrFail($attempt->getKey());
        $this->authorizeApplicant($actor, $freshAttempt, CapabilityCatalog::APPLICANT_DOCUMENTS_VIEW);
        $freshPurposeAcceptance = $this->currentPhotoPurposeAcceptance($freshAttempt);
        [$currentSubmission, $currentPolicy] = $this->currentPhotoSubmission($freshAttempt, requirePurposeAcceptance: false);
        if ((int) $freshPurposeAcceptance->getKey() !== (int) $purposeAcceptance->getKey()
            || ! hash_equals((string) $freshPurposeAcceptance->acceptance_fingerprint, (string) $purposeAcceptance->acceptance_fingerprint)
            || (int) $currentSubmission->getKey() !== (int) $submission->getKey()
            || $currentSubmission->state !== 'available'
            || ! in_array($currentSubmission->mime, ['image/jpeg', 'image/png'], true)
            || (string) $currentSubmission->managed_asset_id !== (string) $submission->managed_asset_id
            || (string) $currentSubmission->managed_asset_revision_id !== (string) $submission->managed_asset_revision_id
            || ! hash_equals((string) $currentSubmission->checksum, (string) $submission->checksum)
            || (int) $currentPolicy->getKey() !== (int) $policy->getKey()
            || (int) $currentPolicy->revision !== (int) $policy->revision) {
            throw new ConflictHttpException('The photo, purpose acceptance, or print-use policy changed while the preview was being prepared. Preview the current photo again.');
        }
        $this->assertActiveAssetReference($currentSubmission, self::REFERENCE_TYPE_SUBMISSION);
        $previewChecksum = hash('sha256', $image->bytes);
        $receipt = AdmissionDocumentPhotoPreviewReceipt::query()->firstOrCreate(
            [
                'submission_revision_id' => $submission->getKey(),
                'preview_checksum' => $previewChecksum,
                'policy_id' => $policy->getKey(),
                'policy_revision' => $policy->revision,
                'purpose_acceptance_receipt_id' => $purposeAcceptance->getKey(),
            ],
            [
                'stage_receipt_id' => null,
                'draft_id' => null,
                'admission_attempt_id' => $freshAttempt->getKey(),
                'session_binding_hash' => null,
                'managed_asset_id' => $submission->managed_asset_id,
                'managed_asset_revision_id' => $submission->managed_asset_revision_id,
                'source_checksum' => $submission->checksum,
                'purpose_acceptance_fingerprint' => $purposeAcceptance->acceptance_fingerprint,
                'created_at' => now(),
            ],
        );
        abort_unless((int) $receipt->admission_attempt_id === (int) $freshAttempt->getKey()
            && (int) $receipt->policy_id === (int) $policy->getKey()
            && (int) $receipt->submission_revision_id === (int) $submission->getKey()
            && (int) $receipt->purpose_acceptance_receipt_id === (int) $purposeAcceptance->getKey()
            && hash_equals((string) $receipt->purpose_acceptance_fingerprint, (string) $purposeAcceptance->acceptance_fingerprint)
            && hash_equals((string) $receipt->source_checksum, (string) $submission->checksum), 409);

        return [
            'preview_receipt_id' => (int) $receipt->getKey(),
            'preview_data_url' => 'data:image/png;base64,'.base64_encode($image->bytes),
            'preview_checksum' => $previewChecksum,
            'selected' => $this->isPhotoSelectedForAttempt($freshAttempt, $submission, $policy),
        ];
    }

    public function selectOwnPhoto(User $actor, AdmissionAttempt $attempt, ?int $previewReceiptId, string $operationId, bool $selected): AdmissionDocumentPhotoSelectionReceipt
    {
        $this->assertStorageEnabled();
        $this->assertPhotoSchemaReady();

        return DB::transaction(function () use ($actor, $attempt, $previewReceiptId, $operationId, $selected): AdmissionDocumentPhotoSelectionReceipt {
            $freshAttempt = AdmissionAttempt::query()->whereKey($attempt->getKey())->lockForUpdate()->firstOrFail();
            $this->authorizeApplicant($actor, $freshAttempt, CapabilityCatalog::APPLICANT_DOCUMENTS_VIEW);
            $requirement = IntakeRequirement::query()->where('institution_id', $freshAttempt->institution_id)
                ->where('code', 'passport_photos')->with('currentPolicy')->firstOrFail();
            $policy = $requirement->currentPolicy;
            abort_unless($policy !== null, 409);
            $submission = null;
            $preview = null;
            $item = null;
            $purposeAcceptance = null;
            if ($selected) {
                abort_unless($requirement->is_active && $policy->is_active && $policy->include_photo_on_official_form
                    && (int) $requirement->current_policy_id === (int) $policy->getKey(), 409);
                $purposeAcceptance = $this->currentPhotoPurposeAcceptance($freshAttempt);
                [$submission, $policy, $item] = $this->currentPhotoSubmission($freshAttempt, requirePurposeAcceptance: false);
                abort_unless($previewReceiptId !== null, 422, 'Preview this exact photo before selecting it for the official form.');
                $preview = AdmissionDocumentPhotoPreviewReceipt::query()
                    ->whereKey($previewReceiptId)
                    ->where('admission_attempt_id', $freshAttempt->getKey())
                    ->where('submission_revision_id', $submission->getKey())
                    ->firstOrFail();
                abort_unless((int) $preview->policy_id === (int) $policy->getKey()
                    && (int) $preview->policy_revision === (int) $policy->revision
                    && (int) $preview->purpose_acceptance_receipt_id === (int) $purposeAcceptance->getKey()
                    && hash_equals((string) $preview->purpose_acceptance_fingerprint, (string) $purposeAcceptance->acceptance_fingerprint)
                    && (string) $preview->managed_asset_id === (string) $submission->managed_asset_id
                    && (string) $preview->managed_asset_revision_id === (string) $submission->managed_asset_revision_id
                    && hash_equals((string) $preview->source_checksum, (string) $submission->checksum), 409);
            }

            return $this->recordPhotoSelection(
                'attempt',
                null,
                $freshAttempt->getKey(),
                null,
                $submission?->getKey(),
                $preview?->getKey(),
                null,
                $policy,
                $submission,
                $selected,
                $operationId,
                $purposeAcceptance,
            );
        });
    }

    public function isPhotoSelectedForAttempt(AdmissionAttempt $attempt, AdmissionDocumentSubmissionRevision $submission, IntakeRequirementPolicy $policy): bool
    {
        $selection = AdmissionDocumentPhotoSelectionReceipt::query()
            ->where('source_kind', 'attempt')
            ->where('admission_attempt_id', $attempt->getKey())
            ->latest('id')
            ->first();

        try {
            $purposeAcceptance = $this->currentPhotoPurposeAcceptance($attempt);
        } catch (ConflictHttpException) {
            return false;
        }

        return $selection !== null && $selection->selected
            && (int) $selection->submission_revision_id === (int) $submission->getKey()
            && (int) $selection->policy_id === (int) $policy->getKey()
            && (int) $selection->policy_revision === (int) $policy->revision
            && (int) $selection->purpose_acceptance_receipt_id === (int) $purposeAcceptance->getKey()
            && hash_equals((string) $selection->purpose_acceptance_fingerprint, (string) $purposeAcceptance->acceptance_fingerprint);
    }

    /**
     * Fence expired session-owned drafts and expunge only unbound managed objects.
     *
     * @return array{drafts_fenced:int,stage_receipts_expunged:int,assets_destroyed:int,deferred:int}
     */
    public function expireAbandonedDrafts(int $limit = 50): array
    {
        $this->assertStorageEnabled();
        $limit = max(1, min(100, $limit));
        $stageBudget = $limit * 10;
        $result = [
            'drafts_fenced' => 0,
            'stage_receipts_expunged' => 0,
            'assets_destroyed' => 0,
            'deferred' => 0,
        ];
        $now = now();
        $draftIds = AdmissionDocumentDraft::query()
            ->whereIn('status', ['open', 'finalized', 'expired'])
            ->where(function ($query) use ($now): void {
                $query->where('expires_at', '<=', $now)
                    ->orWhere('idle_expires_at', '<=', $now);
            })
            ->orderBy('expires_at')
            ->limit($limit)
            ->pluck('id');

        foreach ($draftIds as $draftId) {
            $context = DB::transaction(function () use ($draftId): ?array {
                $draft = AdmissionDocumentDraft::query()
                    ->whereKey($draftId)
                    ->lockForUpdate()
                    ->first();
                if ($draft === null
                    || ! in_array($draft->status, ['open', 'finalized', 'expired'], true)
                    || (! $draft->expires_at?->isPast() && ! $draft->idle_expires_at?->isPast())) {
                    return null;
                }
                $fenced = $draft->status === 'open';
                if ($fenced) {
                    $draft->forceFill([
                        'status' => 'expired',
                        'generation' => (int) $draft->generation + 1,
                        'selected_file_count' => 0,
                        'selected_byte_size' => 0,
                    ])->save();
                }

                return [
                    'session_binding_hash' => (string) $draft->session_binding_hash,
                    'fenced' => $fenced,
                ];
            });
            if ($context === null) {
                continue;
            }
            if ($context['fenced']) {
                $result['drafts_fenced']++;
            }
            if ($stageBudget <= 0) {
                continue;
            }

            $streamLocks = $this->acquireSessionStreamLocks((string) $context['session_binding_hash']);
            if ($streamLocks === null) {
                $result['deferred']++;

                continue;
            }

            try {
                DB::table('admission_document_session_upload_locks')
                    ->where('session_binding_hash', $context['session_binding_hash'])
                    ->update([
                        'slot_one_generation' => null,
                        'slot_one_lease_until' => null,
                        'slot_two_generation' => null,
                        'slot_two_lease_until' => null,
                        'updated_at' => now(),
                    ]);
                AdmissionDocumentStageReceipt::query()
                    ->where('draft_id', $draftId)
                    ->whereNotIn('status', ['bound', 'expunged'])
                    ->whereNotIn('id', AdmissionDocumentSubmissionRevision::query()
                        ->select('stage_receipt_id')
                        ->whereNotNull('stage_receipt_id'))
                    ->update([
                        'status' => 'expired',
                        'is_selected' => false,
                        'stream_active' => false,
                        'stream_lease_until' => null,
                        'updated_at' => now(),
                    ]);
                $stages = AdmissionDocumentStageReceipt::query()
                    ->where('draft_id', $draftId)
                    ->whereNotIn('status', ['bound', 'expunged'])
                    ->whereNotIn('id', AdmissionDocumentSubmissionRevision::query()
                        ->select('stage_receipt_id')
                        ->whereNotNull('stage_receipt_id'))
                    ->orderBy('id')
                    ->limit(min(100, $stageBudget))
                    ->get();

                foreach ($stages as $stage) {
                    $stageBudget--;
                    $destroyed = $this->expungeStageReceipt((string) $draftId, $stage);
                    if ($destroyed === null) {
                        $result['deferred']++;

                        continue;
                    }
                    $result['assets_destroyed'] += $destroyed;
                    $stage->forceFill([
                        'status' => 'expunged',
                        'is_selected' => false,
                        'stream_active' => false,
                        'stream_lease_until' => null,
                    ])->save();
                    $result['stage_receipts_expunged']++;
                }
            } finally {
                $this->releaseSessionStreamLocks($streamLocks);
            }
        }

        return $result;
    }

    /**
     * Claim or replay an application receipt inside SubmitAdmissionAttempt's existing transaction.
     * The stored request is a digest plus encrypted opaque handles; intake and declaration values are not retained here.
     *
     * @param  array<string,mixed>  $normalizedPayload  Must contain normalized `intake` and optional `documents`.
     * @return array{receipt:AdmissionDocumentApplicationReceipt,replayed:bool}
     */
    public function claimApplicationReceiptInTransaction(
        Request $request,
        ?AdmissionDocumentDraft $draft,
        ?string $appOperationId,
        array $normalizedPayload,
        Institution $institution,
        AcademicCycle $cycle,
    ): array {
        if ($appOperationId === null) {
            throw ValidationException::withMessages(['app_operation_id' => 'A valid application operation identity is required.']);
        }
        $this->assertUuid($appOperationId, 'app_operation_id');
        $appOperationId = strtolower($appOperationId);
        $sessionHash = $this->sessionBindingHash($request);
        $boundDraft = $draft === null ? null : AdmissionDocumentDraft::query()
            ->whereKey($draft->getKey())
            ->where('session_binding_hash', $sessionHash)
            ->where('institution_id', $institution->getKey())
            ->where('academic_cycle_id', $cycle->getKey())
            ->lockForUpdate()
            ->first();
        $photoChoiceSnapshot = $this->currentDraftPhotoChoiceSnapshot($boundDraft, $sessionHash);
        $photoSelectionReceiptId = $request->filled('photo_selection_receipt_id')
            ? (int) $request->input('photo_selection_receipt_id')
            : null;
        if ($photoSelectionReceiptId !== null
            && (int) ($photoChoiceSnapshot['selection_receipt_id'] ?? 0) !== $photoSelectionReceiptId) {
            throw new ConflictHttpException('The selected ICAT photo choice changed. Preview and choose the current photo again before submitting.');
        }
        $selectedHandles = $this->normalizeSelectedHandles($normalizedPayload['documents'] ?? []);
        $payload = $normalizedPayload;
        $payload['documents'] = $selectedHandles;
        if ($photoSelectionReceiptId !== null) {
            $payload['photo_choice_snapshot'] = $photoChoiceSnapshot;
            $payload['photo_selection_receipt_id'] = $photoSelectionReceiptId;
        } else {
            unset($payload['photo_selection_receipt_id']);
        }
        $requestHash = $this->payloadHash($payload);

        DB::table('admission_document_application_operation_claims')->insertOrIgnore([
            'session_binding_hash' => $sessionHash,
            'app_operation_id' => $appOperationId,
            'request_hash' => $requestHash,
            'draft_id' => null,
            'created_at' => now(),
        ]);
        $operationClaim = DB::table('admission_document_application_operation_claims')
            ->where('session_binding_hash', $sessionHash)
            ->where('app_operation_id', $appOperationId)
            ->lockForUpdate()
            ->first();
        if ($operationClaim === null || ! hash_equals((string) $operationClaim->request_hash, $requestHash)) {
            throw new ConflictHttpException('This application operation was already used with different information.');
        }

        $existing = AdmissionDocumentApplicationReceipt::query()
            ->where('session_binding_hash', $sessionHash)
            ->where('app_operation_id', $appOperationId)
            ->lockForUpdate()
            ->first();

        if ($existing !== null) {
            if (! hash_equals((string) $existing->request_hash, $requestHash)) {
                throw new ConflictHttpException('This application operation was already used with different information.');
            }
            if ($existing->status !== 'committed' || $existing->admission_attempt_id === null) {
                throw new ServiceUnavailableHttpException(null, 'The prior application operation is still being resolved. Do not submit it again.');
            }

            return ['receipt' => $existing, 'replayed' => true];
        }
        if ($operationClaim->draft_id !== null) {
            throw new ServiceUnavailableHttpException(null, 'The prior application operation is still being resolved. Do not submit it again.');
        }

        if ($boundDraft === null) {
            $assent = $this->privacyAssentFromPayload($normalizedPayload);
            $this->assertCurrentPrivacyAssent($institution, $cycle, ...$assent);
            $boundDraft = $this->createDraftRecord(
                $sessionHash,
                $institution,
                $cycle,
                $assent['privacyPolicyId'],
                $assent['privacyPolicyRevisionId'],
                $assent['privacyPolicyDigest'],
            );
        }

        $this->assertDraftSession($request, $boundDraft);
        $receipt = AdmissionDocumentApplicationReceipt::query()->create([
            'draft_id' => $boundDraft->getKey(),
            'app_operation_id' => $appOperationId,
            'request_hash' => $requestHash,
            'session_binding_hash' => $sessionHash,
            'selected_handles_encrypted' => $selectedHandles,
            'status' => 'claimed',
            'created_at' => now(),
        ]);
        DB::table('admission_document_application_operation_claims')
            ->where('session_binding_hash', $sessionHash)
            ->where('app_operation_id', $appOperationId)
            ->update(['draft_id' => $boundDraft->getKey()]);

        return ['receipt' => $receipt, 'replayed' => false];
    }

    /**
     * Bind only selected staged assets to already-created server-owned attempt/set/items.
     * Must run inside the same Submit transaction as attempt and checklist creation.
     *
     * @param  array<int,AdmissionAttemptRequirementItem>|EloquentCollection<int,AdmissionAttemptRequirementItem>  $itemsByRequirementId
     * @param  array<string,mixed>  $typedFacts
     * @return list<array{requirement_id:int,status:string}>
     */
    public function bindApplicationDocumentsInTransaction(
        Request $request,
        AdmissionDocumentApplicationReceipt $receipt,
        AdmissionAttempt $attempt,
        ?AdmissionAttemptRequirementSet $set,
        array $itemsByRequirementId,
        array $typedFacts,
    ): array {
        if ($receipt->status === 'committed') {
            return $receipt->file_outcomes ?? [];
        }
        $sessionHash = $this->sessionBindingHash($request);
        if (! hash_equals((string) $receipt->session_binding_hash, $sessionHash)) {
            throw new AuthorizationException('The document application receipt is unavailable.');
        }
        $draft = AdmissionDocumentDraft::query()
            ->whereKey($receipt->draft_id)
            ->where('session_binding_hash', $sessionHash)
            ->lockForUpdate()
            ->first();
        if ($draft === null) {
            throw new AuthorizationException('The document application receipt is unavailable.');
        }

        $selectedPhotoSelectionReceiptId = $request->filled('photo_selection_receipt_id')
            ? (int) $request->input('photo_selection_receipt_id')
            : null;
        $facts = $this->normalizeTypedFacts($typedFacts);
        $items = $this->itemsByRequirementId($itemsByRequirementId, $set);
        $selected = $receipt->selected_handles_encrypted ?? [];
        $selectionHandles = array_values(array_unique(array_column($selected, 'handle')));
        $selectedOriginalBytes = $selectionHandles === []
            ? 0
            : (int) AdmissionDocumentStageReceipt::query()
                ->where('draft_id', $draft->getKey())
                ->whereIn('handle', $selectionHandles)
                ->where('is_selected', true)
                ->where('status', 'staged')
                ->sum('byte_size');
        $selectionLimitExceeded = count($selected) > self::MAX_FILES_PER_DRAFT
            || $selectedOriginalBytes > self::MAX_DRAFT_BYTES;
        $outcomes = [];
        $seenRequirements = [];
        $draftExpired = $draft->status !== 'open'
            || $draft->expires_at?->isPast()
            || $draft->idle_expires_at?->isPast();

        foreach ($selected as $selection) {
            $requirementId = (int) $selection['requirement_id'];
            if (isset($seenRequirements[$requirementId])) {
                $outcomes[] = ['requirement_id' => $requirementId, 'status' => 'failed'];

                continue;
            }
            $seenRequirements[$requirementId] = true;

            if ($draftExpired) {
                $outcomes[] = ['requirement_id' => $requirementId, 'status' => 'expired'];

                continue;
            }
            if ($selectionLimitExceeded) {
                $outcomes[] = ['requirement_id' => $requirementId, 'status' => 'failed'];

                continue;
            }

            $stage = AdmissionDocumentStageReceipt::query()
                ->where('draft_id', $draft->getKey())
                ->where('handle', $selection['handle'])
                ->first();
            if ($stage === null || (int) $stage->intake_requirement_id !== $requirementId) {
                $outcomes[] = ['requirement_id' => $requirementId, 'status' => 'failed'];

                continue;
            }
            if ((int) $stage->policy_revision !== (int) $selection['expected_policy_revision']) {
                $outcomes[] = ['requirement_id' => $requirementId, 'status' => 'skipped_policy_changed'];

                continue;
            }
            if ($stage->status === 'expired' || $stage->expires_at?->isPast()) {
                $outcomes[] = ['requirement_id' => $requirementId, 'status' => 'expired'];

                continue;
            }
            if ($stage->status !== 'staged'
                || $stage->asset_state !== 'available'
                || $stage->managed_asset_id === null
                || $stage->managed_asset_revision_id === null
                || $stage->checksum === null
                || $stage->mime === null) {
                $outcomes[] = ['requirement_id' => $requirementId, 'status' => 'failed'];

                continue;
            }
            $currentRequirement = IntakeRequirement::query()
                ->whereKey($requirementId)
                ->where('institution_id', $attempt->institution_id)
                ->with('currentPolicy.conditions')->lockForUpdate()->first();
            $currentPolicy = $currentRequirement?->currentPolicy;
            if ($currentRequirement === null || ! $currentRequirement->is_active || $currentPolicy === null
                || ! $currentPolicy->is_active || ! $currentPolicy->online_submission_enabled
                || ! $currentPolicy->show_optional_upload_on_apply
                || (int) $currentPolicy->getKey() !== (int) $stage->policy_id
                || (int) $currentPolicy->revision !== (int) $stage->policy_revision) {
                $outcomes[] = ['requirement_id' => $requirementId, 'status' => 'skipped_policy_changed'];

                continue;
            }
            $applicability = $this->applicability->evaluatePolicy($currentPolicy, $attempt);
            if ($applicability->isUnknown()) {
                $outcomes[] = ['requirement_id' => $requirementId, 'status' => 'failed'];

                continue;
            }
            if (! $applicability->isApplicable()) {
                $outcomes[] = ['requirement_id' => $requirementId, 'status' => 'skipped_inapplicable'];

                continue;
            }
            if (! $this->stagedFactsMatch($stage, $facts)) {
                $outcomes[] = ['requirement_id' => $requirementId, 'status' => 'failed'];

                continue;
            }
            if ($set === null || (int) $set->admission_attempt_id !== (int) $attempt->getKey()) {
                $outcomes[] = ['requirement_id' => $requirementId, 'status' => 'failed'];

                continue;
            }
            $item = $items[$requirementId] ?? null;
            if ($item === null
                || (int) $item->requirement_set_id !== (int) $set->getKey()
                || (int) $item->intake_requirement_id !== $requirementId) {
                $outcomes[] = ['requirement_id' => $requirementId, 'status' => 'failed'];

                continue;
            }

            $outcome = $this->bindEligibleStage(
                $draft,
                $stage,
                $attempt,
                $set,
                $item,
                $facts,
                $currentRequirement,
                $currentPolicy,
                $selectedPhotoSelectionReceiptId,
            );
            $outcomes[] = ['requirement_id' => $requirementId, 'status' => $outcome];
        }

        $receipt->forceFill([
            'admission_attempt_id' => $attempt->getKey(),
            'file_outcomes' => $outcomes,
            'status' => 'committed',
            'committed_at' => now(),
        ])->save();
        $draft->forceFill([
            'status' => 'finalized',
            'generation' => (int) $draft->generation + 1,
            'finalized_at' => now(),
        ])->save();

        return $outcomes;
    }

    /**
     * Freeze applicability only for item rows the caller has already created.
     * Zero-condition policies store no declaration values.
     *
     * @param  iterable<AdmissionAttemptRequirementItem>  $items
     * @param  array<string,array<string,mixed>>  $correctionProvenanceByField
     */
    public function freezeAttemptRequirementItems(
        AdmissionAttempt $attempt,
        AdmissionAttemptRequirementSet $set,
        iterable $items,
        array $correctionProvenanceByField = [],
    ): void {
        if ((int) $set->admission_attempt_id !== (int) $attempt->getKey()) {
            throw new ConflictHttpException('The requirement set does not belong to this admission attempt.');
        }

        foreach ($items as $item) {
            if (! $item instanceof AdmissionAttemptRequirementItem
                || (int) $item->requirement_set_id !== (int) $set->getKey()
                || $item->intake_requirement_id === null) {
                continue;
            }

            $existing = AdmissionAttemptRequirementProvenance::query()
                ->where('requirement_item_id', $item->getKey())
                ->first();
            if ($existing !== null) {
                continue;
            }

            $requirement = IntakeRequirement::query()
                ->whereKey($item->intake_requirement_id)
                ->where('institution_id', $attempt->institution_id)
                ->first();
            $policy = $requirement?->currentPolicy;
            if ($requirement === null || $policy === null || (int) $policy->intake_requirement_id !== (int) $requirement->getKey()) {
                continue;
            }

            $conditions = $policy->conditions()
                ->orderBy('field_key')
                ->get(['field_key', 'equals_value'])
                ->map(fn (IntakeRequirementPolicyCondition $condition): array => [
                    'field_key' => (string) $condition->field_key,
                    'equals_value' => (string) $condition->equals_value,
                ])
                ->all();
            $track = $this->boundary->currentTrack($attempt);
            $result = $this->applicability->evaluate(
                (string) $policy->applicant_track,
                (string) $policy->condition_mode,
                $conditions,
                $track,
                $attempt,
            );

            if (! $this->itemMatchesPolicy($item, $policy)) {
                continue;
            }

            $referencedFacts = [];
            $correctionFacts = [];
            if ($conditions !== []) {
                foreach ($result->referencedFacts as $key => $value) {
                    $referencedFacts[$key] = $value;
                    if (array_key_exists($key, $correctionProvenanceByField)) {
                        $correctionFacts[$key] = $correctionProvenanceByField[$key];
                    }
                }
            }

            AdmissionAttemptRequirementProvenance::query()->create([
                'admission_attempt_id' => $attempt->getKey(),
                'requirement_set_id' => $set->getKey(),
                'requirement_item_id' => $item->getKey(),
                'intake_requirement_id' => $requirement->getKey(),
                'policy_id' => $policy->getKey(),
                'policy_revision' => $policy->revision,
                'applicability' => $result->outcome,
                'applicant_track' => $track ?? 'unknown',
                'source_attempt_version' => (int) $attempt->version,
                'conditions_encrypted' => [
                    'applicant_track' => (string) $policy->applicant_track,
                    'condition_mode' => (string) $policy->condition_mode,
                    'conditions' => $conditions,
                    'label' => (string) $policy->label,
                    'details_plain_text' => $policy->details_plain_text,
                    'item_kind' => (string) $policy->item_kind,
                    'is_mandatory' => (bool) $policy->is_mandatory,
                    'is_active' => (bool) $policy->is_active,
                    'sort_order' => (int) $policy->sort_order,
                ],
                'referenced_facts_encrypted' => $referencedFacts,
                'correction_provenance_encrypted' => $correctionFacts === [] ? null : $correctionFacts,
                'created_at' => now(),
            ]);
        }
    }

    /**
     * Append a stale transition when a declaration actually referenced by the current frozen set changes.
     * No replacement items are fabricated; a reviewed successor must be created by the owning checklist action.
     *
     * @param  array<string,mixed>  $beforeFacts
     * @param  array<string,mixed>  $afterFacts
     * @return array{stale_set_id:?int,changed_keys:list<string>}
     */
    public function invalidateReferencedFacts(
        AdmissionAttempt $lockedAttempt,
        array $beforeFacts,
        array $afterFacts,
        ?User $actor = null,
    ): array {
        $currentSet = AdmissionAttemptRequirementSet::query()
            ->where('admission_attempt_id', $lockedAttempt->getKey())
            ->where('is_current', true)
            ->lockForUpdate()
            ->first();
        if ($currentSet === null) {
            return ['stale_set_id' => null, 'changed_keys' => []];
        }

        $before = $this->normalizeFactMap($beforeFacts);
        $after = $this->normalizeFactMap($afterFacts);
        $referencedKeys = AdmissionAttemptRequirementProvenance::query()
            ->where('admission_attempt_id', $lockedAttempt->getKey())
            ->where('requirement_set_id', $currentSet->getKey())
            ->get(['referenced_facts_encrypted'])
            ->flatMap(fn (AdmissionAttemptRequirementProvenance $row): array => array_keys($row->referenced_facts_encrypted ?? []))
            ->unique()
            ->values()
            ->all();
        $changedKeys = [];
        foreach ($referencedKeys as $key) {
            if (($before[$key] ?? null) !== ($after[$key] ?? null)) {
                $changedKeys[] = $key;
            }
        }
        if ($this->boundary->currentTrack($lockedAttempt) !== $currentSet->applicant_track) {
            $changedKeys[] = 'applicant_track';
        }
        sort($changedKeys);
        if ($changedKeys === []) {
            return ['stale_set_id' => null, 'changed_keys' => []];
        }

        $prior = AdmissionAttemptRequirementSetTransition::query()
            ->where('predecessor_set_id', $currentSet->getKey())
            ->where('status', 'stale')
            ->first();
        if ($prior !== null) {
            return [
                'stale_set_id' => (int) $currentSet->getKey(),
                'changed_keys' => $prior->changed_fact_keys_encrypted ?? $changedKeys,
            ];
        }

        AdmissionAttemptRequirementSetTransition::query()->create([
            'admission_attempt_id' => $lockedAttempt->getKey(),
            'predecessor_set_id' => $currentSet->getKey(),
            'successor_set_id' => null,
            'status' => 'stale',
            'changed_fact_keys_encrypted' => $changedKeys,
            'source_attempt_version' => (int) $lockedAttempt->version,
            'created_by_user_id' => $actor?->getKey(),
            'created_at' => now(),
        ]);
        $currentSet->forceFill(['is_current' => false])->save();

        return ['stale_set_id' => (int) $currentSet->getKey(), 'changed_keys' => $changedKeys];
    }

    /**
     * Stage a file from public Apply. The request session and exact designated privacy policy are authority.
     *
     * @param  array<string,mixed>  $typedFacts
     * @return array{handle:string,requirement_id:int,expected_policy_revision:int,status:string,reason?:'storage_unavailable'}
     */
    public function stageApplyDocument(
        Request $request,
        string $draftId,
        string $operationId,
        int $requirementId,
        int $expectedPolicyRevision,
        UploadedFile $file,
        array $typedFacts,
        int $privacyPolicyId,
        int $privacyPolicyRevisionId,
        string $privacyPolicyDigest,
    ): array {
        $this->assertStorageEnabled();
        $this->assertUuid($draftId, 'document_draft_id');
        $this->assertUuid($operationId, 'operation_id');
        $this->assertFileSize($file);
        $facts = $this->normalizeTypedFacts($typedFacts);
        $sessionHash = $this->sessionBindingHash($request);
        $ownerKey = 'apply-draft:'.strtolower($draftId);
        $requestedBytes = (int) ($file->getSize() ?? 0);
        $sourceChecksum = $this->uploadedFileChecksum($file);
        $metadataHash = $this->payloadHash([
            'requirement_id' => $requirementId,
            'expected_policy_revision' => $expectedPolicyRevision,
            'applicant_type' => $facts['applicant_type'],
            'privacy_policy_id' => $privacyPolicyId,
            'privacy_policy_revision_id' => $privacyPolicyRevisionId,
            'privacy_policy_digest' => $privacyPolicyDigest,
            'file_size' => $requestedBytes,
            'file_sha256' => $sourceChecksum,
        ]);
        $terminalReplay = false;
        $terminalStatus = null;
        $activeReplay = false;
        $reservationGeneration = 0;
        try {
            $stage = DB::transaction(function () use (
                $request,
                $draftId,
                $operationId,
                $requirementId,
                $expectedPolicyRevision,
                $facts,
                $privacyPolicyId,
                $privacyPolicyRevisionId,
                $privacyPolicyDigest,
                $sessionHash,
                $metadataHash,
                $requestedBytes,
                $file,
                &$terminalReplay,
                &$terminalStatus,
                &$activeReplay,
                &$reservationGeneration,
            ): AdmissionDocumentStageReceipt {
                $draft = AdmissionDocumentDraft::query()
                    ->whereKey(strtolower($draftId))
                    ->where('session_binding_hash', $sessionHash)
                    ->lockForUpdate()
                    ->first();
                if ($draft === null) {
                    throw new AuthorizationException('The document draft is unavailable.');
                }
                $this->assertDraftSession($request, $draft);
                $existing = AdmissionDocumentStageReceipt::query()
                    ->where('draft_id', $draft->getKey())
                    ->where('operation_id', strtolower($operationId))
                    ->lockForUpdate()
                    ->first();
                if ($existing !== null) {
                    if (! hash_equals((string) $existing->metadata_hash, $metadataHash) || ! $this->stagedFactsMatch($existing, $facts)) {
                        throw new ConflictHttpException('This document operation was already used with different information.');
                    }
                    if ($existing->status !== 'staging') {
                        $terminalReplay = true;
                        if ($existing->status === 'staged'
                            && ($draft->status !== 'open' || $draft->expires_at?->isPast() || $draft->idle_expires_at?->isPast()
                                || (int) $existing->draft_generation !== (int) $draft->generation)) {
                            $terminalStatus = 'expired';
                        }

                        return $existing;
                    }
                    if ($draft->status !== 'open' || $draft->expires_at?->isPast() || $draft->idle_expires_at?->isPast()
                        || (int) $existing->draft_generation !== (int) $draft->generation) {
                        $terminalReplay = true;
                        $terminalStatus = 'expired';

                        return $existing;
                    }
                    if ($existing->stream_active && $existing->stream_lease_until?->isFuture()) {
                        $activeReplay = true;
                        $reservationGeneration = (int) $existing->reservation_generation;

                        return $existing;
                    }
                    $this->currentApplyStagePolicy(
                        $draft, $requirementId, $expectedPolicyRevision, $facts,
                        $privacyPolicyId, $privacyPolicyRevisionId, $privacyPolicyDigest,
                    );
                    $reservationGeneration = $this->reserveSessionUploadGeneration($sessionHash);
                    $existing->forceFill([
                        'reservation_generation' => $reservationGeneration,
                        'stream_active' => true,
                        'stream_lease_until' => now()->addSeconds(self::STAGE_RESERVATION_LEASE_SECONDS),
                        'updated_at' => now(),
                    ])->save();

                    return $existing;
                }

                if ($draft->status !== 'open' || $draft->expires_at?->isPast() || $draft->idle_expires_at?->isPast()) {
                    throw new ConflictHttpException('The document draft has expired. Continue without this optional file.');
                }
                [$requirement, $policy, $referencedFacts] = $this->currentApplyStagePolicy(
                    $draft, $requirementId, $expectedPolicyRevision, $facts,
                    $privacyPolicyId, $privacyPolicyRevisionId, $privacyPolicyDigest,
                );
                if ($requirement->code === 'passport_photos' && ! in_array($file->getMimeType(), ['image/jpeg', 'image/png'], true)) {
                    throw ValidationException::withMessages([
                        'file' => 'Passport photos accept JPEG or PNG only. HEIC and other formats are not accepted.',
                    ]);
                }

                $reservationGeneration = $this->reserveSessionUploadGeneration($sessionHash);
                $staleInProgress = AdmissionDocumentStageReceipt::query()
                    ->where('draft_id', $draft->getKey())
                    ->where('status', 'staging')
                    ->where(function ($query): void {
                        $query->where('stream_active', false)
                            ->orWhereNull('stream_lease_until')
                            ->orWhere('stream_lease_until', '<=', now());
                    })
                    ->get();
                foreach ($staleInProgress as $staleReceipt) {
                    $staleReceipt->forceFill([
                        'status' => 'failed',
                        'is_selected' => false,
                        'stream_active' => false,
                        'stream_lease_until' => null,
                    ])->save();
                }

                $projectedSizes = [];
                $selectedRows = AdmissionDocumentStageReceipt::query()
                    ->where('draft_id', $draft->getKey())
                    ->where('is_selected', true)
                    ->whereIn('status', ['staged', 'bound'])
                    ->get(['intake_requirement_id', 'byte_size']);
                foreach ($selectedRows as $selectedRow) {
                    $projectedSizes[(string) $selectedRow->intake_requirement_id] = (int) $selectedRow->byte_size;
                }
                $inProgressRows = AdmissionDocumentStageReceipt::query()
                    ->where('draft_id', $draft->getKey())
                    ->where('stream_active', true)
                    ->where('stream_lease_until', '>', now())
                    ->get(['intake_requirement_id', 'requested_size']);
                foreach ($inProgressRows as $inProgressRow) {
                    $inProgressRequirementId = (int) $inProgressRow->intake_requirement_id;
                    if ($inProgressRequirementId === $requirementId) {
                        throw new ConflictHttpException('An upload for this requirement is already processing. Retry with the same operation identity.');
                    }
                    $projectedSizes[(string) $inProgressRequirementId] = (int) $inProgressRow->requested_size;
                }
                $projectedSizes[(string) $requirementId] = $requestedBytes;
                if (count($projectedSizes) > self::MAX_FILES_PER_DRAFT
                    || array_sum($projectedSizes) > self::MAX_DRAFT_BYTES) {
                    $checksum = $this->uploadedFileChecksum($file);
                    $failedHash = $this->payloadHash(['metadata_hash' => $metadataHash, 'sha256' => $checksum]);
                    $failedStage = AdmissionDocumentStageReceipt::query()->create([
                        'handle' => (string) Str::uuid(),
                        'draft_id' => $draft->getKey(),
                        'operation_id' => strtolower($operationId),
                        'request_hash' => $failedHash,
                        'metadata_hash' => $metadataHash,
                        'draft_generation' => (int) $draft->generation,
                        'reservation_generation' => $reservationGeneration,
                        'intake_requirement_id' => $requirement->getKey(),
                        'policy_id' => $policy->getKey(),
                        'policy_revision' => (int) $policy->revision,
                        'sample_revision_id' => $policy->sample_revision_id,
                        'requested_size' => $requestedBytes,
                        'checksum' => $checksum,
                        'applicant_type' => $facts['applicant_type'],
                        'typed_facts_encrypted' => $referencedFacts,
                        'status' => 'failed',
                        'stream_active' => false,
                        'stream_lease_until' => null,
                        'is_selected' => false,
                        'expires_at' => $draft->expires_at,
                    ]);
                    $this->releaseSessionUploadGeneration($sessionHash, $reservationGeneration);

                    return $failedStage;
                }

                return AdmissionDocumentStageReceipt::query()->create([
                    'handle' => (string) Str::uuid(),
                    'draft_id' => $draft->getKey(),
                    'operation_id' => strtolower($operationId),
                    'request_hash' => $metadataHash,
                    'metadata_hash' => $metadataHash,
                    'draft_generation' => (int) $draft->generation,
                    'reservation_generation' => $reservationGeneration,
                    'intake_requirement_id' => $requirement->getKey(),
                    'policy_id' => $policy->getKey(),
                    'policy_revision' => (int) $policy->revision,
                    'sample_revision_id' => $policy->sample_revision_id,
                    'requested_size' => $requestedBytes,
                    'applicant_type' => $facts['applicant_type'],
                    'typed_facts_encrypted' => $referencedFacts,
                    'status' => 'staging',
                    'stream_active' => true,
                    'stream_lease_until' => now()->addSeconds(self::STAGE_RESERVATION_LEASE_SECONDS),
                    'is_selected' => false,
                    'expires_at' => $draft->expires_at,
                ]);
            });
        } catch (\Throwable $exception) {
            if ($reservationGeneration > 0) {
                $this->releaseSessionUploadGeneration($sessionHash, $reservationGeneration);
            }
            throw $exception;
        }
        if ($terminalReplay) {
            return $this->stageReceiptResponse($stage, $terminalStatus);
        }
        if ($stage->status === 'failed' && $stage->managed_asset_id === null && $stage->checksum !== null) {
            if (! hash_equals((string) $stage->checksum, $this->uploadedFileChecksum($file))) {
                $this->releaseSessionUploadGeneration($sessionHash, $reservationGeneration);
                throw new ConflictHttpException('This document operation was already used with different file bytes.');
            }
            $this->releaseSessionUploadGeneration($sessionHash, $reservationGeneration);

            return $this->stageReceiptResponse($stage, 'failed');
        }

        if ($activeReplay) {
            throw new ConflictHttpException('This upload is still processing. Retry the same operation after it completes.');
        }

        try {
            $deadline = hrtime(true) / 1e9 + (int) config('document_storage.process_timeout_seconds', 30);
            $asset = $this->assets->stage('applicant_evidence', $ownerKey, strtolower($operationId), $file, $deadline);
            if ($asset->state !== 'available') {
                return $this->markStageFailure($stage, 'failed', $reservationGeneration);
            }
            if (! hash_equals($sourceChecksum, (string) $asset->sha256)) {
                return $this->markStageFailure($stage, 'failed', $reservationGeneration);
            }
            $derivativeMetadata = $stage->preview_derivatives;
            if (! is_array($derivativeMetadata) || $derivativeMetadata === []) {
                $derivativeMetadata = $this->derivativeMetadata($this->safeDerivatives($asset, $ownerKey, $deadline));
            }
            $finalHash = $this->payloadHash([
                'metadata_hash' => $metadataHash,
                'sha256' => $asset->sha256,
                'asset_revision_id' => $asset->revisionId,
            ]);
            $updated = DB::transaction(function () use ($request, $stage, $asset, $derivativeMetadata, $metadataHash, $finalHash, $sessionHash, $reservationGeneration): AdmissionDocumentStageReceipt {
                $draft = AdmissionDocumentDraft::query()->whereKey($stage->draft_id)->lockForUpdate()->firstOrFail();
                $lockedStage = AdmissionDocumentStageReceipt::query()->whereKey($stage->getKey())->lockForUpdate()->firstOrFail();
                if (! hash_equals((string) $draft->session_binding_hash, $sessionHash)
                    || ! hash_equals((string) $lockedStage->metadata_hash, $metadataHash)) {
                    throw new AuthorizationException('The document draft is unavailable.');
                }
                $this->assertDraftSession($request, $draft);
                if ((int) $lockedStage->reservation_generation !== $reservationGeneration) {
                    return $lockedStage;
                }
                if ($draft->status !== 'open' || $draft->expires_at?->isPast() || $draft->idle_expires_at?->isPast()
                    || (int) $draft->generation !== (int) $lockedStage->draft_generation) {
                    $lockedStage->forceFill([
                        'managed_asset_id' => $asset->assetId,
                        'managed_asset_revision_id' => $asset->revisionId,
                        'asset_state' => $asset->state,
                        'processor' => $asset->processor,
                        'mime' => $asset->mime,
                        'byte_size' => $asset->byteSize,
                        'checksum' => $asset->sha256,
                        'processor_signature' => $asset->scanSignature,
                        'preview_derivatives' => $derivativeMetadata,
                        'status' => 'expired',
                        'stream_active' => false,
                        'stream_lease_until' => null,
                        'is_selected' => false,
                        'request_hash' => $finalHash,
                    ])->save();
                    $this->releaseSessionUploadGeneration($sessionHash, $reservationGeneration);

                    return $lockedStage;
                }
                if ($lockedStage->status !== 'staging') {
                    if (in_array($lockedStage->status, ['staged', 'bound', 'expired', 'superseded'], true)
                        && ! hash_equals((string) $lockedStage->request_hash, $finalHash)) {
                        throw new ConflictHttpException('This document operation was already used with different file bytes.');
                    }
                    $lockedStage->forceFill([
                        'stream_active' => false,
                        'stream_lease_until' => null,
                    ])->save();
                    $this->releaseSessionUploadGeneration($sessionHash, $reservationGeneration);

                    return $lockedStage;
                }

                $requirement = IntakeRequirement::query()
                    ->whereKey($lockedStage->intake_requirement_id)
                    ->where('institution_id', $draft->institution_id)
                    ->first();
                $policy = $requirement?->currentPolicy;
                if ($policy === null || (int) $policy->getKey() !== (int) $lockedStage->policy_id
                    || (int) $policy->revision !== (int) $lockedStage->policy_revision
                    || ! (bool) $policy->online_submission_enabled
                    || ! (bool) $policy->show_optional_upload_on_apply) {
                    $lockedStage->forceFill([
                        'managed_asset_id' => $asset->assetId,
                        'managed_asset_revision_id' => $asset->revisionId,
                        'processor' => $asset->processor,
                        'asset_state' => $asset->state,
                        'mime' => $asset->mime,
                        'byte_size' => $asset->byteSize,
                        'checksum' => $asset->sha256,
                        'processor_signature' => $asset->scanSignature,
                        'preview_derivatives' => $derivativeMetadata,
                        'status' => 'failed',
                        'stream_active' => false,
                        'stream_lease_until' => null,
                        'is_selected' => false,
                        'request_hash' => $finalHash,
                    ])->save();
                    $this->releaseSessionUploadGeneration($sessionHash, $reservationGeneration);

                    return $lockedStage;
                }

                AdmissionDocumentStageReceipt::query()
                    ->where('draft_id', $draft->getKey())
                    ->where('intake_requirement_id', $lockedStage->intake_requirement_id)
                    ->where('is_selected', true)
                    ->whereIn('status', ['staged', 'bound'])
                    ->where('id', '<>', $lockedStage->getKey())
                    ->update(['is_selected' => false, 'status' => 'superseded', 'updated_at' => now()]);
                $lockedStage->forceFill([
                    'managed_asset_id' => $asset->assetId,
                    'managed_asset_revision_id' => $asset->revisionId,
                    'processor' => $asset->processor,
                    'asset_state' => $asset->state,
                    'mime' => $asset->mime,
                    'byte_size' => $asset->byteSize,
                    'checksum' => $asset->sha256,
                    'processor_signature' => $asset->scanSignature,
                    'preview_derivatives' => $derivativeMetadata,
                    'request_hash' => $finalHash,
                    'status' => 'staged',
                    'is_selected' => true,
                    'stream_active' => false,
                    'stream_lease_until' => null,
                ])->save();
                $this->releaseSessionUploadGeneration($sessionHash, $reservationGeneration);
                $selectedRows = AdmissionDocumentStageReceipt::query()
                    ->where('draft_id', $draft->getKey())
                    ->where('is_selected', true)
                    ->whereIn('status', ['staged', 'bound']);
                $draft->forceFill([
                    'selected_file_count' => (clone $selectedRows)->count(),
                    'selected_byte_size' => (int) (clone $selectedRows)->sum('byte_size'),
                    'idle_expires_at' => now()->addHours(self::DRAFT_IDLE_TTL_HOURS),
                ])->save();

                return $lockedStage;
            });

            $this->audit->handle('admission.document.stage_recorded', [
                'draft_id' => (string) $updated->draft_id,
                'stage_receipt_id' => (int) $updated->getKey(),
                'requirement_id' => (int) $updated->intake_requirement_id,
                'status' => (string) $updated->status,
            ], 'public');

            return $this->stageReceiptResponse($updated);
        } catch (ManagedAssetOperationInProgressException) {
            $this->releaseStageStreamReservation((int) $stage->getKey(), $reservationGeneration);

            return $this->stageReceiptResponse($stage, 'processing');
        } catch (ManagedAssetConflictException $exception) {
            $this->releaseStageStreamReservation((int) $stage->getKey(), $reservationGeneration);
            throw new ConflictHttpException('This document operation was already used with different file bytes.', $exception);
        } catch (ManagedAssetCapacityException $exception) {
            $reason = $exception->failureCode === 'inventory_coverage_unavailable'
                ? 'storage_unavailable'
                : null;

            return $this->markStageFailure($stage, 'failed', $reservationGeneration, $reason);
        } catch (ManagedAssetException) {
            return $this->markStageFailure($stage, 'failed', $reservationGeneration);
        } finally {
            $this->releaseStageStreamReservation((int) $stage->getKey(), $reservationGeneration);
        }
    }

    /**
     * Same-attempt applicant replacement. Bytes stage outside the attempt transaction; the current attempt root is rechecked before binding.
     *
     * @return array{status:string,submission_id:?int,attempt_version:int,reason?:string}
     */
    public function stageExistingAttemptDocument(
        AdmissionAttempt $attempt,
        User $actor,
        int $expectedAttemptVersion,
        int $setId,
        int $itemId,
        string $operationId,
        UploadedFile $file,
        int $expectedPolicyRevision,
        Request $request,
    ): array {
        $this->assertStorageEnabled();
        $this->assertUuid($operationId, 'operation_id');
        $this->assertFileSize($file);
        $freshAttempt = AdmissionAttempt::query()->with('academicCycle')->findOrFail($attempt->getKey());
        $this->assertApplicantOwner($actor, $freshAttempt);
        $ownerKey = 'attempt-stage:'.(int) $freshAttempt->getKey();
        $existingStage = AdmissionDocumentPortalStageReceipt::query()
            ->where('admission_attempt_id', $freshAttempt->getKey())
            ->where('operation_id', strtolower($operationId))
            ->first();
        $this->authorizeApplicantDocumentWrite($actor, $freshAttempt, $setId, $itemId, $existingStage);
        $sourceChecksum = $this->uploadedFileChecksum($file);
        $requestHash = $this->payloadHash([
            'attempt_id' => (int) $freshAttempt->getKey(),
            'set_id' => $setId,
            'item_id' => $itemId,
            'expected_attempt_version' => $expectedAttemptVersion,
            'expected_policy_revision' => $expectedPolicyRevision,
            'asset_sha256' => $sourceChecksum,
        ]);
        if ($existingStage !== null) {
            if (! hash_equals((string) $existingStage->request_hash, $requestHash)) {
                throw new ConflictHttpException('This document operation was already used with different information.');
            }
            if ($existingStage->status === 'bound') {
                $submission = AdmissionDocumentSubmissionRevision::query()
                    ->where('portal_stage_receipt_id', $existingStage->getKey())
                    ->where('admission_attempt_id', $freshAttempt->getKey())
                    ->firstOrFail();

                return [
                    'status' => 'attached',
                    'submission_id' => (int) $submission->getKey(),
                    'attempt_version' => (int) ($existingStage->result_attempt_version ?? $freshAttempt->version),
                ];
            }
            if (in_array($existingStage->status, ['stale', 'failed'], true)) {
                return [
                    'status' => $existingStage->status === 'stale' ? 'conflict' : 'failed',
                    'submission_id' => null,
                    'attempt_version' => (int) $freshAttempt->version,
                ];
            }
            if ((int) $existingStage->requirement_set_id !== $setId
                || (int) $existingStage->requirement_item_id !== $itemId) {
                throw new ConflictHttpException('This document operation was already used for another item.');
            }
        }

        $this->boundary->assertMutable($freshAttempt);
        if ((int) $freshAttempt->version !== $expectedAttemptVersion) {
            throw new ConflictHttpException('The admission application changed. Refresh before replacing a document.');
        }
        $set = $this->boundary->currentSet($freshAttempt, $setId);
        $item = $this->boundary->ownedItem($freshAttempt, $setId, $itemId);
        if (! $this->canUploadToItem($freshAttempt, $item)) {
            throw new ConflictHttpException('The current document policy does not allow upload for this application item.');
        }
        $requirement = IntakeRequirement::query()->whereKey($item->intake_requirement_id)->firstOrFail();
        $policy = $requirement->currentPolicy;
        if ($policy === null || (int) $policy->revision !== $expectedPolicyRevision) {
            throw new ConflictHttpException('The current document policy changed. Refresh before uploading.');
        }

        try {
            $staged = $this->stageManagedAssetWithDerivatives(
                $request,
                'applicant_evidence',
                $ownerKey,
                strtolower($operationId),
                $file,
            );
            $asset = $staged['asset'];
            $derivatives = $staged['derivatives'];
        } catch (ManagedAssetOperationInProgressException) {
            return ['status' => 'processing', 'submission_id' => null, 'attempt_version' => $expectedAttemptVersion];
        } catch (ManagedAssetConflictException $exception) {
            throw new ConflictHttpException('This document operation was already used with different file bytes.', $exception);
        } catch (ManagedAssetCapacityException $exception) {
            $failure = [
                'status' => 'failed',
                'submission_id' => null,
                'attempt_version' => $expectedAttemptVersion,
            ];
            if ($exception->failureCode === 'inventory_coverage_unavailable') {
                $failure['reason'] = 'storage_unavailable';
            }

            return $failure;
        } catch (ManagedAssetException) {
            return ['status' => 'failed', 'submission_id' => null, 'attempt_version' => $expectedAttemptVersion];
        }
        if (! hash_equals($sourceChecksum, (string) $asset->sha256)) {
            throw new ConflictHttpException('The file changed during upload. Choose the document again.');
        }

        try {
            $derivatives = $existingStage?->preview_derivatives
                ?? $this->derivativeMetadata($derivatives);
        } catch (ManagedAssetException) {
            return ['status' => 'failed', 'submission_id' => null, 'attempt_version' => $expectedAttemptVersion];
        }
        if ($derivatives === []) {
            return ['status' => 'failed', 'submission_id' => null, 'attempt_version' => $expectedAttemptVersion];
        }

        return DB::transaction(function () use ($freshAttempt, $actor, $expectedAttemptVersion, $expectedPolicyRevision, $setId, $itemId, $operationId, $ownerKey, $asset, $derivatives, $requestHash): array {
            $lockedAttempt = $this->boundary->lockAttempt((int) $freshAttempt->getKey());
            $this->assertApplicantOwner($actor, $lockedAttempt);
            $existingStage = AdmissionDocumentPortalStageReceipt::query()
                ->where('admission_attempt_id', $lockedAttempt->getKey())
                ->where('operation_id', strtolower($operationId))
                ->lockForUpdate()
                ->first();
            $this->authorizeApplicantDocumentWrite($actor, $lockedAttempt, $setId, $itemId, $existingStage);
            if ($existingStage !== null) {
                if (! hash_equals((string) $existingStage->request_hash, $requestHash)) {
                    throw new ConflictHttpException('This document operation was already used with different information.');
                }
                if ($existingStage->status === 'bound') {
                    $submission = AdmissionDocumentSubmissionRevision::query()
                        ->where('portal_stage_receipt_id', $existingStage->getKey())
                        ->where('admission_attempt_id', $lockedAttempt->getKey())
                        ->firstOrFail();

                    return [
                        'status' => 'attached',
                        'submission_id' => (int) $submission->getKey(),
                        'attempt_version' => (int) ($existingStage->result_attempt_version ?? $lockedAttempt->version),
                    ];
                }
            } else {
                $initialSet = AdmissionAttemptRequirementSet::query()
                    ->whereKey($setId)
                    ->where('admission_attempt_id', $lockedAttempt->getKey())
                    ->firstOrFail();
                $initialItem = AdmissionAttemptRequirementItem::query()
                    ->whereKey($itemId)
                    ->where('requirement_set_id', $initialSet->getKey())
                    ->firstOrFail();
                $initialRequirement = IntakeRequirement::query()
                    ->whereKey($initialItem->intake_requirement_id)
                    ->where('institution_id', $lockedAttempt->institution_id)
                    ->firstOrFail();
                $initialPolicy = $initialRequirement->currentPolicy;
                if ($initialPolicy === null || (int) $initialPolicy->revision !== $expectedPolicyRevision) {
                    return ['status' => 'conflict', 'submission_id' => null, 'attempt_version' => (int) $lockedAttempt->version];
                }

                $existingStage = AdmissionDocumentPortalStageReceipt::query()->create([
                    'admission_attempt_id' => $lockedAttempt->getKey(),
                    'requirement_set_id' => $setId,
                    'requirement_item_id' => $itemId,
                    'intake_requirement_id' => $initialRequirement->getKey(),
                    'policy_id' => $initialPolicy->getKey(),
                    'policy_revision' => (int) $initialPolicy->revision,
                    'sample_revision_id' => $initialPolicy->sample_revision_id,
                    'operation_id' => strtolower($operationId),
                    'request_hash' => $requestHash,
                    'managed_asset_id' => $asset->assetId,
                    'managed_asset_revision_id' => $asset->revisionId,
                    'processor' => $asset->processor,
                    'processor_signature' => $asset->scanSignature,
                    'asset_state' => $asset->state,
                    'mime' => (string) $asset->mime,
                    'byte_size' => $asset->byteSize,
                    'checksum' => (string) $asset->sha256,
                    'preview_derivatives' => $derivatives,
                    'uploaded_by_user_id' => $actor->getKey(),
                    'status' => 'staged',
                    'created_at' => now(),
                ]);
            }

            if ((int) $lockedAttempt->version !== $expectedAttemptVersion) {
                $existingStage->forceFill(['status' => 'stale'])->save();

                return ['status' => 'conflict', 'submission_id' => null, 'attempt_version' => (int) $lockedAttempt->version];
            }
            $this->boundary->assertMutable($lockedAttempt);
            $currentSet = $this->boundary->currentSet($lockedAttempt, $setId);
            $currentItem = $this->boundary->ownedItem($lockedAttempt, $setId, $itemId);
            if ((int) $currentItem->intake_requirement_id !== (int) $existingStage->intake_requirement_id
                || ! $this->canUploadToItem($lockedAttempt, $currentItem)) {
                $existingStage->forceFill(['status' => 'stale'])->save();

                return ['status' => 'conflict', 'submission_id' => null, 'attempt_version' => (int) $lockedAttempt->version];
            }

            $requirement = IntakeRequirement::query()
                ->whereKey($currentItem->intake_requirement_id)
                ->where('institution_id', $lockedAttempt->institution_id)
                ->lockForUpdate()
                ->firstOrFail();
            $policy = $requirement->currentPolicy;
            if ($policy === null
                || (int) $policy->getKey() !== (int) $existingStage->policy_id
                || (int) $policy->revision !== $expectedPolicyRevision
                || (int) $policy->revision !== (int) $existingStage->policy_revision
                || (int) ($policy->sample_revision_id ?? 0) !== (int) ($existingStage->sample_revision_id ?? 0)) {
                $existingStage->forceFill(['status' => 'stale'])->save();

                return ['status' => 'conflict', 'submission_id' => null, 'attempt_version' => (int) $lockedAttempt->version];
            }

            $head = AdmissionDocumentSubmissionHead::query()
                ->where('admission_attempt_id', $lockedAttempt->getKey())
                ->where('requirement_set_id', $currentSet->getKey())
                ->where('requirement_item_id', $currentItem->getKey())
                ->lockForUpdate()
                ->first();
            $predecessor = $head === null
                ? null
                : AdmissionDocumentSubmissionRevision::query()->whereKey($head->current_revision_id)->firstOrFail();
            $existingStage->forceFill([
                'preview_derivatives' => $derivatives,
                'status' => 'staged',
            ])->save();

            try {
                $submission = DB::transaction(fn (): AdmissionDocumentSubmissionRevision => $this->createSubmissionRevision(
                    $lockedAttempt,
                    $currentSet,
                    $currentItem,
                    $requirement,
                    $policy,
                    $existingStage->sample_revision_id === null ? null : (int) $existingStage->sample_revision_id,
                    (string) $existingStage->managed_asset_id,
                    (string) $existingStage->managed_asset_revision_id,
                    (string) $existingStage->asset_state,
                    (string) $existingStage->mime,
                    (int) $existingStage->byte_size,
                    (string) $existingStage->checksum,
                    (string) $existingStage->processor,
                    $existingStage->processor_signature,
                    null,
                    (int) $existingStage->getKey(),
                    $actor->getKey(),
                    $derivatives,
                    $ownerKey,
                    $predecessor,
                ));
            } catch (ManagedAssetException) {
                $existingStage->forceFill(['status' => 'failed'])->save();

                return ['status' => 'failed', 'submission_id' => null, 'attempt_version' => (int) $lockedAttempt->version];
            }
            $nextVersion = (int) $lockedAttempt->version + 1;
            $lockedAttempt->forceFill(['version' => $nextVersion])->save();
            $existingStage->forceFill([
                'status' => 'bound',
                'result_attempt_version' => $nextVersion,
            ])->save();
            $this->audit->handle('admission.document.submission_replaced', [
                'attempt_id' => (int) $lockedAttempt->getKey(),
                'requirement_item_id' => (int) $currentItem->getKey(),
                'submission_id' => (int) $submission->getKey(),
                'predecessor_submission_id' => $submission->predecessor_revision_id,
            ], (string) $actor->getKey());

            return [
                'status' => 'attached',
                'submission_id' => (int) $submission->getKey(),
                'attempt_version' => $nextVersion,
            ];
        });
    }

    /**
     * Review the exact current digital submission. This action never touches physical inspection/verification.
     *
     * @param  array<string,mixed>  $input
     */
    public function reviewSubmission(AdmissionAttempt $attempt, User $actor, array $input): AdmissionDocumentCopyReview
    {
        $this->assertStorageEnabled();
        $expectedAttemptVersion = (int) ($input['expected_attempt_version'] ?? 0);
        $setId = (int) ($input['set_id'] ?? 0);
        $itemId = (int) ($input['item_id'] ?? 0);
        $submissionId = (int) ($input['submission_revision_id'] ?? 0);
        $expectedReviewId = array_key_exists('expected_review_id', $input) && $input['expected_review_id'] !== null
            ? (int) $input['expected_review_id']
            : null;
        $outcome = (string) ($input['outcome'] ?? '');
        $instruction = $this->normalizePlainText($input['applicant_instruction'] ?? null);
        $idempotencyKey = trim((string) ($input['idempotency_key'] ?? ''));
        if (! in_array($outcome, [AdmissionDocumentCopyReview::OUTCOME_ACCEPTABLE_COPY, AdmissionDocumentCopyReview::OUTCOME_CORRECTION_NEEDED], true)) {
            throw ValidationException::withMessages(['outcome' => 'Choose an allowed digital-copy review outcome.']);
        }
        if ($outcome === AdmissionDocumentCopyReview::OUTCOME_CORRECTION_NEEDED && $instruction === null) {
            throw ValidationException::withMessages(['applicant_instruction' => 'Provide an actionable correction instruction.']);
        }
        if ($outcome === AdmissionDocumentCopyReview::OUTCOME_ACCEPTABLE_COPY) {
            $instruction = null;
        }
        if (mb_strlen((string) $instruction) > 2000) {
            throw ValidationException::withMessages(['applicant_instruction' => 'The applicant instruction may not exceed 2,000 characters.']);
        }
        if ($idempotencyKey === '' || mb_strlen($idempotencyKey) > 128) {
            throw ValidationException::withMessages(['idempotency_key' => 'A valid review operation identity is required.']);
        }

        return DB::transaction(function () use ($attempt, $actor, $expectedAttemptVersion, $setId, $itemId, $submissionId, $expectedReviewId, $outcome, $instruction, $idempotencyKey): AdmissionDocumentCopyReview {
            $lockedAttempt = $this->boundary->lockAttempt((int) $attempt->getKey());
            $freshActor = $this->boundary->authorizeFresh($actor, $lockedAttempt, self::REVIEW_CAPABILITY);
            $requestHash = $this->payloadHash([
                'attempt_id' => (int) $lockedAttempt->getKey(),
                'expected_attempt_version' => $expectedAttemptVersion,
                'set_id' => $setId,
                'item_id' => $itemId,
                'submission_revision_id' => $submissionId,
                'expected_review_id' => $expectedReviewId,
                'outcome' => $outcome,
                'applicant_instruction' => $instruction,
            ]);
            $prior = AdmissionDocumentCopyReview::query()
                ->where('admission_attempt_id', $lockedAttempt->getKey())
                ->where('reviewed_by_user_id', $freshActor->getKey())
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()
                ->first();
            if ($prior !== null) {
                if (! hash_equals((string) $prior->request_hash, $requestHash)) {
                    throw new ConflictHttpException('This review operation was already used with different information.');
                }

                return $prior;
            }

            if ((int) $lockedAttempt->version !== $expectedAttemptVersion) {
                throw new ConflictHttpException('The admission attempt changed. Refresh before reviewing this copy.');
            }
            $this->boundary->assertMutable($lockedAttempt);
            $set = $this->boundary->currentSet($lockedAttempt, $setId);
            $item = $this->boundary->ownedItem($lockedAttempt, $setId, $itemId);
            $head = AdmissionDocumentSubmissionHead::query()
                ->where('admission_attempt_id', $lockedAttempt->getKey())
                ->where('requirement_set_id', $set->getKey())
                ->where('requirement_item_id', $item->getKey())
                ->lockForUpdate()
                ->first();
            if ($head === null || (int) $head->current_revision_id !== $submissionId) {
                throw new ConflictHttpException('The document copy changed. Refresh and review the current revision.');
            }
            $submission = AdmissionDocumentSubmissionRevision::query()
                ->whereKey($submissionId)
                ->where('admission_attempt_id', $lockedAttempt->getKey())
                ->where('requirement_set_id', $set->getKey())
                ->where('requirement_item_id', $item->getKey())
                ->where('state', 'available')
                ->first();
            if ($submission === null) {
                throw new ConflictHttpException('The requested document revision is unavailable.');
            }
            $lastReview = AdmissionDocumentCopyReview::query()
                ->where('admission_attempt_id', $lockedAttempt->getKey())
                ->where('requirement_set_id', $set->getKey())
                ->where('requirement_item_id', $item->getKey())
                ->where('submission_revision_id', $submission->getKey())
                ->latest('id')
                ->first();
            if (($lastReview?->getKey() === null ? null : (int) $lastReview->getKey()) !== $expectedReviewId) {
                throw new ConflictHttpException('The document review changed. Refresh before recording another review.');
            }

            $review = AdmissionDocumentCopyReview::query()->create([
                'admission_attempt_id' => $lockedAttempt->getKey(),
                'requirement_set_id' => $set->getKey(),
                'requirement_item_id' => $item->getKey(),
                'submission_revision_id' => $submission->getKey(),
                'predecessor_review_id' => $lastReview?->getKey(),
                'reviewed_by_user_id' => $freshActor->getKey(),
                'outcome' => $outcome,
                'applicant_instruction' => $instruction,
                'idempotency_key' => $idempotencyKey,
                'request_hash' => $requestHash,
                'created_at' => now(),
            ]);
            $lockedAttempt->forceFill(['version' => (int) $lockedAttempt->version + 1])->save();
            $this->audit->handle('admission.document.copy_reviewed', [
                'attempt_id' => (int) $lockedAttempt->getKey(),
                'requirement_item_id' => (int) $item->getKey(),
                'submission_revision_id' => (int) $submission->getKey(),
                'review_id' => (int) $review->getKey(),
                'outcome' => $outcome,
            ], (string) $freshActor->getKey());

            return $review;
        });
    }

    /**
     * Attach or replace a catalog-owned reference sample and atomically advance the policy pointer.
     *
     * @return array{sample_revision_id:int,policy_id:int,policy_revision:int,root_version:int,replayed:bool}
     */
    public function attachReferenceSample(
        User $actor,
        int $requirementId,
        int $expectedRootVersion,
        int $expectedPolicyRevision,
        ?int $expectedSampleRevisionId,
        string $idempotencyKey,
        string $caption,
        string $contentAttestation,
        UploadedFile $file,
        Request $request,
    ): array {
        $this->assertStorageEnabled();
        $this->assertUuid($idempotencyKey, 'idempotency_key');
        $caption = trim($caption);
        if ($caption === '' || mb_strlen($caption) > 160) {
            throw ValidationException::withMessages(['caption' => 'Provide a sample caption of 1 to 160 characters.']);
        }
        if (! in_array(
            $contentAttestation,
            DocumentStorageMode::allowsSyntheticSampleContent()
                ? ['blank', 'synthetic', 'approved_redacted']
                : ['blank', 'approved_redacted'],
            true,
        )) {
            throw ValidationException::withMessages(['content_attestation' => 'Choose an allowed sample-content attestation.']);
        }
        $requirement = IntakeRequirement::query()->findOrFail($requirementId);
        $this->authorizeSampleActor($actor, (int) $requirement->institution_id);
        $this->assertFileSize($file);
        $ownerKey = 'requirement-sample-stage:'.$requirementId;
        try {
            $staged = $this->stageManagedAssetWithDerivatives(
                $request,
                'catalog_reference_sample',
                $ownerKey,
                strtolower($idempotencyKey),
                $file,
            );
            $asset = $staged['asset'];
            $derivatives = $staged['derivatives'];
        } catch (ManagedAssetConflictException $exception) {
            throw new ConflictHttpException('This sample operation was already used with different file bytes.', $exception);
        } catch (ManagedAssetOperationInProgressException) {
            throw new ConflictHttpException('This sample operation is still processing. Retry with the same operation identity.');
        } catch (ManagedAssetException) {
            throw new ConflictHttpException('The sample could not be safely processed.');
        }

        $requestHash = $this->payloadHash([
            'requirement_id' => $requirementId,
            'expected_root_version' => $expectedRootVersion,
            'expected_policy_revision' => $expectedPolicyRevision,
            'expected_sample_revision_id' => $expectedSampleRevisionId,
            'caption' => $caption,
            'content_attestation' => $contentAttestation,
            'asset_sha256' => $asset->sha256,
        ]);

        return DB::transaction(function () use ($actor, $requirementId, $expectedRootVersion, $expectedPolicyRevision, $expectedSampleRevisionId, $idempotencyKey, $caption, $contentAttestation, $ownerKey, $asset, $derivatives, $requestHash): array {
            $requirement = IntakeRequirement::query()->whereKey($requirementId)->lockForUpdate()->firstOrFail();
            $this->authorizeSampleActor($actor, (int) $requirement->institution_id);
            $freshActor = User::query()->findOrFail($actor->getKey());
            $prior = IntakeRequirementSampleCommandReceipt::query()
                ->where('intake_requirement_id', $requirementId)
                ->where('actor_user_id', $freshActor->getKey())
                ->where('idempotency_key', strtolower($idempotencyKey))
                ->lockForUpdate()
                ->first();
            if ($prior !== null) {
                if (! hash_equals((string) $prior->request_hash, $requestHash)) {
                    throw new ConflictHttpException('This sample operation was already used with different information.');
                }
                $priorPolicy = IntakeRequirementPolicy::query()
                    ->whereKey($prior->policy_revision_id)
                    ->where('intake_requirement_id', $requirementId)
                    ->firstOrFail();

                return [
                    'sample_revision_id' => (int) $prior->sample_revision_id,
                    'policy_id' => (int) $priorPolicy->getKey(),
                    'policy_revision' => (int) $priorPolicy->revision,
                    'root_version' => (int) $requirement->version,
                    'replayed' => true,
                ];
            }
            if ((int) $requirement->version !== $expectedRootVersion || $requirement->current_policy_id === null) {
                throw new ConflictHttpException('The requirement changed. Refresh before changing its sample.');
            }
            $policy = IntakeRequirementPolicy::query()
                ->whereKey($requirement->current_policy_id)
                ->where('intake_requirement_id', $requirementId)
                ->with('conditions')
                ->lockForUpdate()
                ->first();
            if ($policy === null || (int) $policy->revision !== $expectedPolicyRevision
                || (int) $policy->root_version !== $expectedRootVersion
                || (int) ($policy->sample_revision_id ?? 0) !== (int) ($expectedSampleRevisionId ?? 0)) {
                throw new ConflictHttpException('The current policy or sample revision changed. Refresh before replacing it.');
            }

            $predecessor = $expectedSampleRevisionId === null
                ? null
                : IntakeRequirementSampleRevision::query()
                    ->where('intake_requirement_id', $requirementId)
                    ->whereKey($expectedSampleRevisionId)
                    ->firstOrFail();
            $revisionNumber = (int) IntakeRequirementSampleRevision::query()
                ->where('intake_requirement_id', $requirementId)
                ->max('revision') + 1;
            $sample = IntakeRequirementSampleRevision::query()->create([
                'intake_requirement_id' => $requirementId,
                'revision' => $revisionNumber,
                'predecessor_revision_id' => $predecessor?->getKey(),
                'managed_asset_id' => $asset->assetId,
                'managed_asset_revision_id' => $asset->revisionId,
                'processor' => $asset->processor,
                'processor_signature' => $asset->scanSignature,
                'caption' => $caption,
                'content_attestation' => $contentAttestation,
                'created_by_user_id' => $freshActor->getKey(),
                'created_at' => now(),
            ]);
            $nextPolicy = $this->createPolicySuccessor($requirement, $policy, $freshActor, (int) $sample->getKey(), $expectedRootVersion + 1);
            $this->addReferencesAndPersistSamplePreviews($asset, $derivatives, $ownerKey, $requirementId, $sample);
            $requirement->forceFill([
                'current_policy_id' => $nextPolicy->getKey(),
                'version' => $expectedRootVersion + 1,
            ])->save();
            IntakeRequirementSampleCommandReceipt::query()->create([
                'intake_requirement_id' => $requirementId,
                'actor_user_id' => $freshActor->getKey(),
                'idempotency_key' => strtolower($idempotencyKey),
                'request_hash' => $requestHash,
                'action' => $predecessor === null ? 'attach' : 'replace',
                'policy_revision_id' => $nextPolicy->getKey(),
                'sample_revision_id' => $sample->getKey(),
                'created_at' => now(),
            ]);
            $this->audit->handle('admission.requirement.sample_changed', [
                'requirement_id' => $requirementId,
                'sample_revision_id' => (int) $sample->getKey(),
                'policy_id' => (int) $nextPolicy->getKey(),
                'policy_revision' => (int) $nextPolicy->revision,
                'content_attestation' => $contentAttestation,
                'action' => $predecessor === null ? 'attach' : 'replace',
            ], (string) $freshActor->getKey());

            return [
                'sample_revision_id' => (int) $sample->getKey(),
                'policy_id' => (int) $nextPolicy->getKey(),
                'policy_revision' => (int) $nextPolicy->revision,
                'root_version' => (int) $requirement->version,
                'replayed' => false,
            ];
        });
    }

    /**
     * Withdraw the current sample through a prospective immutable policy successor.
     *
     * @return array{policy_id:int,policy_revision:int,root_version:int,replayed:bool}
     */
    public function withdrawReferenceSample(
        User $actor,
        int $requirementId,
        int $expectedRootVersion,
        int $expectedPolicyRevision,
        int $expectedSampleRevisionId,
        string $idempotencyKey,
    ): array {
        $this->assertStorageEnabled();
        $this->assertUuid($idempotencyKey, 'idempotency_key');
        $requirement = IntakeRequirement::query()->findOrFail($requirementId);
        $this->authorizeSampleActor($actor, (int) $requirement->institution_id);
        $requestHash = $this->payloadHash([
            'requirement_id' => $requirementId,
            'expected_root_version' => $expectedRootVersion,
            'expected_policy_revision' => $expectedPolicyRevision,
            'expected_sample_revision_id' => $expectedSampleRevisionId,
            'action' => 'withdraw',
        ]);

        return DB::transaction(function () use ($actor, $requirementId, $expectedRootVersion, $expectedPolicyRevision, $expectedSampleRevisionId, $idempotencyKey, $requestHash): array {
            $requirement = IntakeRequirement::query()->whereKey($requirementId)->lockForUpdate()->firstOrFail();
            $this->authorizeSampleActor($actor, (int) $requirement->institution_id);
            $freshActor = User::query()->findOrFail($actor->getKey());
            $prior = IntakeRequirementSampleCommandReceipt::query()
                ->where('intake_requirement_id', $requirementId)
                ->where('actor_user_id', $freshActor->getKey())
                ->where('idempotency_key', strtolower($idempotencyKey))
                ->lockForUpdate()
                ->first();
            if ($prior !== null) {
                if (! hash_equals((string) $prior->request_hash, $requestHash)) {
                    throw new ConflictHttpException('This sample operation was already used with different information.');
                }
                $priorPolicy = IntakeRequirementPolicy::query()
                    ->whereKey($prior->policy_revision_id)
                    ->where('intake_requirement_id', $requirementId)
                    ->firstOrFail();

                return [
                    'policy_id' => (int) $priorPolicy->getKey(),
                    'policy_revision' => (int) $priorPolicy->revision,
                    'root_version' => (int) $requirement->version,
                    'replayed' => true,
                ];
            }
            if ((int) $requirement->version !== $expectedRootVersion || $requirement->current_policy_id === null) {
                throw new ConflictHttpException('The requirement changed. Refresh before withdrawing its sample.');
            }
            $policy = IntakeRequirementPolicy::query()
                ->whereKey($requirement->current_policy_id)
                ->where('intake_requirement_id', $requirementId)
                ->with('conditions')
                ->lockForUpdate()
                ->first();
            if ($policy === null || (int) $policy->revision !== $expectedPolicyRevision
                || (int) $policy->root_version !== $expectedRootVersion
                || (int) $policy->sample_revision_id !== $expectedSampleRevisionId) {
                throw new ConflictHttpException('The current policy or sample revision changed. Refresh before withdrawing it.');
            }

            $nextPolicy = $this->createPolicySuccessor($requirement, $policy, $freshActor, null, $expectedRootVersion + 1);
            $requirement->forceFill([
                'current_policy_id' => $nextPolicy->getKey(),
                'version' => $expectedRootVersion + 1,
            ])->save();
            IntakeRequirementSampleCommandReceipt::query()->create([
                'intake_requirement_id' => $requirementId,
                'actor_user_id' => $freshActor->getKey(),
                'idempotency_key' => strtolower($idempotencyKey),
                'request_hash' => $requestHash,
                'action' => 'withdraw',
                'policy_revision_id' => $nextPolicy->getKey(),
                'sample_revision_id' => $expectedSampleRevisionId,
                'created_at' => now(),
            ]);
            $this->audit->handle('admission.requirement.sample_withdrawn', [
                'requirement_id' => $requirementId,
                'sample_revision_id' => $expectedSampleRevisionId,
                'policy_id' => (int) $nextPolicy->getKey(),
                'policy_revision' => (int) $nextPolicy->revision,
            ], (string) $freshActor->getKey());

            return [
                'policy_id' => (int) $nextPolicy->getKey(),
                'policy_revision' => (int) $nextPolicy->revision,
                'root_version' => (int) $requirement->version,
                'replayed' => false,
            ];
        });
    }

    /**
     * Applicant-owned current/history projection. No asset IDs, checksums, fact snapshots, or private paths leave this method.
     *
     * @return array{current_submission:?array<string,mixed>,history:list<array<string,mixed>>}
     */
    public function applicantHistory(User $actor, AdmissionAttempt $attempt, int $setId, int $itemId): array
    {
        $freshAttempt = AdmissionAttempt::query()->findOrFail($attempt->getKey());
        $this->authorizeApplicant($actor, $freshAttempt, CapabilityCatalog::APPLICANT_DOCUMENTS_VIEW);
        $set = AdmissionAttemptRequirementSet::query()
            ->whereKey($setId)
            ->where('admission_attempt_id', $freshAttempt->getKey())
            ->firstOrFail();
        $item = AdmissionAttemptRequirementItem::query()
            ->whereKey($itemId)
            ->where('requirement_set_id', $set->getKey())
            ->firstOrFail();

        return $this->projectSubmissionHistory($freshAttempt, $set, $item, false);
    }

    /**
     * Later recovery is limited to the authenticated owner of the exact committed attempt.
     *
     * @return array{receipt_id:int,attempt_id:int,status:string,file_outcomes:list<array{requirement_id:int,status:string}>,committed_at:?string}
     */
    public function safeApplicantApplicationReceipt(
        User $actor,
        AdmissionAttempt $attempt,
        string $appOperationId,
    ): array {
        $this->assertUuid($appOperationId, 'app_operation_id');
        $freshAttempt = AdmissionAttempt::query()->findOrFail($attempt->getKey());
        $this->authorizeApplicant($actor, $freshAttempt, CapabilityCatalog::APPLICANT_DOCUMENTS_VIEW);
        $receipt = AdmissionDocumentApplicationReceipt::query()
            ->where('admission_attempt_id', $freshAttempt->getKey())
            ->where('app_operation_id', strtolower($appOperationId))
            ->where('status', 'committed')
            ->first();
        if ($receipt === null) {
            throw new AuthorizationException('The application receipt is unavailable.');
        }

        return [
            'receipt_id' => (int) $receipt->getKey(),
            'attempt_id' => (int) $freshAttempt->getKey(),
            'status' => (string) $receipt->status,
            'file_outcomes' => $receipt->file_outcomes ?? [],
            'committed_at' => $receipt->committed_at?->toIso8601String(),
        ];
    }

    /**
     * Registrar projection requires fresh copy-review authority on the exact attempt.
     *
     * @return array{current_submission:?array<string,mixed>,history:list<array<string,mixed>>}
     */
    public function staffHistory(User $actor, AdmissionAttempt $attempt, int $setId, int $itemId): array
    {
        $freshAttempt = AdmissionAttempt::query()->with('academicCycle')->findOrFail($attempt->getKey());
        $this->boundary->authorizeFresh($actor, $freshAttempt, self::REVIEW_CAPABILITY);
        $set = AdmissionAttemptRequirementSet::query()
            ->whereKey($setId)
            ->where('admission_attempt_id', $freshAttempt->getKey())
            ->firstOrFail();
        $item = AdmissionAttemptRequirementItem::query()
            ->whereKey($itemId)
            ->where('requirement_set_id', $set->getKey())
            ->firstOrFail();

        return $this->projectSubmissionHistory($freshAttempt, $set, $item, true);
    }

    /** Fresh authorization and exact lineage are resolved before a caller streams original bytes as an attachment. */
    public function openOwnSubmissionReadLease(User $actor, AdmissionAttempt $attempt, int $submissionId): ManagedAssetReadLease
    {
        $freshAttempt = AdmissionAttempt::query()->findOrFail($attempt->getKey());
        $this->authorizeApplicant($actor, $freshAttempt, CapabilityCatalog::APPLICANT_DOCUMENTS_VIEW);
        $submission = $this->ownedSubmission($freshAttempt, $submissionId);
        $this->assertActiveAssetReference($submission, self::REFERENCE_TYPE_SUBMISSION);

        return $this->assets->openReadLease((string) $submission->managed_asset_id, (string) $submission->managed_asset_revision_id);
    }

    /** Fresh scoped Registrar authority is required for every original-copy stream. */
    public function openStaffSubmissionReadLease(User $actor, AdmissionAttempt $attempt, int $submissionId): ManagedAssetReadLease
    {
        $freshAttempt = AdmissionAttempt::query()->with('academicCycle')->findOrFail($attempt->getKey());
        $this->boundary->authorizeFresh($actor, $freshAttempt, self::REVIEW_CAPABILITY);
        $submission = $this->ownedSubmission($freshAttempt, $submissionId);
        $this->assertActiveAssetReference($submission, self::REFERENCE_TYPE_SUBMISSION);

        return $this->assets->openReadLease((string) $submission->managed_asset_id, (string) $submission->managed_asset_revision_id);
    }

    public function openOwnSubmissionPreviewLease(User $actor, AdmissionAttempt $attempt, int $submissionId, int $page): ManagedAssetReadLease
    {
        $freshAttempt = AdmissionAttempt::query()->findOrFail($attempt->getKey());
        $this->authorizeApplicant($actor, $freshAttempt, CapabilityCatalog::APPLICANT_DOCUMENTS_VIEW);
        $submission = $this->ownedSubmission($freshAttempt, $submissionId);
        $preview = AdmissionDocumentSubmissionPreviewDerivative::query()
            ->where('submission_revision_id', $submission->getKey())
            ->where('page', $page)
            ->firstOrFail();
        $this->assertActiveAssetReference($submission, self::REFERENCE_TYPE_SUBMISSION_PREVIEW, $page);

        return $this->assets->openReadLease((string) $preview->managed_asset_id, (string) $preview->managed_asset_revision_id);
    }

    public function openStaffSubmissionPreviewLease(User $actor, AdmissionAttempt $attempt, int $submissionId, int $page): ManagedAssetReadLease
    {
        $freshAttempt = AdmissionAttempt::query()->with('academicCycle')->findOrFail($attempt->getKey());
        $this->boundary->authorizeFresh($actor, $freshAttempt, self::REVIEW_CAPABILITY);
        $submission = $this->ownedSubmission($freshAttempt, $submissionId);
        $preview = AdmissionDocumentSubmissionPreviewDerivative::query()
            ->where('submission_revision_id', $submission->getKey())
            ->where('page', $page)
            ->firstOrFail();
        $this->assertActiveAssetReference($submission, self::REFERENCE_TYPE_SUBMISSION_PREVIEW, $page);

        return $this->assets->openReadLease((string) $preview->managed_asset_id, (string) $preview->managed_asset_revision_id);
    }

    /** Only the currently published sample revision is eligible for applicant preview. */
    public function openCurrentSamplePreviewLease(int $requirementId, int $sampleRevisionId, int $page): ManagedAssetReadLease
    {
        $requirement = IntakeRequirement::query()
            ->whereKey($requirementId)
            ->where('is_active', true)
            ->with('currentPolicy')
            ->firstOrFail();
        $policy = $requirement->currentPolicy;
        if ($policy === null || (int) $policy->sample_revision_id !== $sampleRevisionId) {
            throw new AuthorizationException('The sample is no longer available.');
        }
        $preview = IntakeRequirementSamplePreviewDerivative::query()
            ->where('sample_revision_id', $sampleRevisionId)
            ->where('page', $page)
            ->firstOrFail();
        $ownerKey = 'requirement-sample:'.$requirementId;
        $referenceExists = DB::table('managed_asset_references')
            ->where('revision_id', $preview->managed_asset_revision_id)
            ->where('owner_key', $ownerKey)
            ->where('reference_type', self::REFERENCE_TYPE_SAMPLE_PREVIEW)
            ->where('reference_key', 'sample:'.$sampleRevisionId.':page:'.$page)
            ->where('reference_state', 'active')
            ->exists();
        if (! $referenceExists) {
            throw new ManagedAssetUnavailableException('asset_not_found_or_unavailable', 'The sample is temporarily unavailable.');
        }

        return $this->assets->openReadLease((string) $preview->managed_asset_id, (string) $preview->managed_asset_revision_id);
    }

    /**
     * Return safe current-policy metadata for an Apply requirement; unknown applicability is excluded.
     *
     * @param  array<string,mixed>  $facts
     * @return list<array<string,mixed>>
     */
    public function applicableApplyRequirements(int $institutionId, string $applicantType, array $facts): array
    {
        $typed = $this->normalizeTypedFacts(['applicant_type' => $applicantType, ...$facts]);
        $track = $this->applicability->normalizeTrack($typed['applicant_type']);
        if ($track === null) {
            return [];
        }

        $requirements = IntakeRequirement::query()
            ->where('institution_id', $institutionId)
            ->where('is_active', true)
            ->whereNotNull('current_policy_id')
            ->with(['currentPolicy.conditions', 'currentPolicy'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
        $items = [];
        foreach ($requirements as $requirement) {
            $policy = $requirement->currentPolicy;
            if ($policy === null || ! $policy->is_active) {
                continue;
            }
            $result = $this->applicability->evaluate(
                (string) $policy->applicant_track,
                (string) $policy->condition_mode,
                $policy->conditions,
                $track,
                $typed['declarations'],
            );
            if (! $result->isApplicable()) {
                continue;
            }
            $sample = null;
            if ($policy->sample_revision_id !== null) {
                $sampleRevision = IntakeRequirementSampleRevision::query()
                    ->where('intake_requirement_id', $requirement->getKey())
                    ->whereKey($policy->sample_revision_id)
                    ->first();
                if ($sampleRevision !== null) {
                    $pages = IntakeRequirementSamplePreviewDerivative::query()
                        ->where('sample_revision_id', $sampleRevision->getKey())
                        ->orderBy('page')
                        ->get(['page']);
                    $sample = [
                        'id' => (int) $sampleRevision->getKey(),
                        'caption' => (string) $sampleRevision->caption,
                        'preview_pages' => $pages->pluck('page')->map(fn ($page): int => (int) $page)->all(),
                    ];
                }
            }
            $photoPurpose = null;
            if ($requirement->code === 'passport_photos' && $policy->include_photo_on_official_form) {
                try {
                    $notice = app(AdmissionPhotoPurposeNotice::class)->current($institutionId);
                    $photoPurpose = [
                        'notice' => $notice['notice'],
                        'purpose_version' => $notice['purpose_version'],
                        'public_policy_id' => (int) $notice['policy']->getKey(),
                        'public_policy_revision_id' => (int) $notice['revision']->getKey(),
                        'public_policy_revision' => (int) $notice['revision']->revision,
                        'public_policy_digest' => $notice['digest'],
                    ];
                } catch (ConflictHttpException) {
                    $photoPurpose = null;
                }
            }
            $items[] = [
                'requirement_id' => (int) $requirement->getKey(),
                'requirement_code' => (string) $requirement->code,
                'policy_revision' => (int) $policy->revision,
                'expected_policy_revision' => (int) $policy->revision,
                'label' => (string) $policy->label,
                'details_plain_text' => $policy->details_plain_text,
                'item_kind' => $policy->item_kind === IntakeRequirement::KIND_CONTAINER ? IntakeRequirement::KIND_OTHER : $policy->item_kind,
                'is_mandatory' => (bool) $policy->is_mandatory,
                'sample' => $sample,
                'include_photo_on_official_form' => (bool) $policy->include_photo_on_official_form,
                'photo_purpose' => $photoPurpose,
                'can_upload' => (bool) $policy->online_submission_enabled && (bool) $policy->show_optional_upload_on_apply,
            ];
        }

        return $items;
    }

    /**
     * Shared own-portal upload eligibility projection. The caller still performs fresh applicant authorization.
     */
    public function canUploadToItem(AdmissionAttempt $attempt, AdmissionAttemptRequirementItem $item): bool
    {
        if ($item->intake_requirement_id === null) {
            return false;
        }

        $freshAttempt = AdmissionAttempt::query()->find($attempt->getKey());
        if ($freshAttempt === null
            || AttemptProgramFacts::isClearanceConfirmed($freshAttempt)
            || AttemptProgramFacts::activeStamp($freshAttempt) !== null
            || ($freshAttempt->practice_fixture_set_id !== null
                && ! PracticeFixtureSet::query()
                    ->whereKey($freshAttempt->practice_fixture_set_id)
                    ->where('status', 'active')
                    ->exists())) {
            return false;
        }

        $set = AdmissionAttemptRequirementSet::query()
            ->whereKey($item->requirement_set_id)
            ->where('admission_attempt_id', $freshAttempt->getKey())
            ->where('is_current', true)
            ->first();
        if ($set === null) {
            return false;
        }
        $currentTrack = $this->boundary->currentTrack($freshAttempt);
        if ($currentTrack === null || $set->applicant_track !== $currentTrack) {
            return false;
        }
        $freshItem = AdmissionAttemptRequirementItem::query()
            ->whereKey($item->getKey())
            ->where('requirement_set_id', $set->getKey())
            ->where('intake_requirement_id', $item->intake_requirement_id)
            ->first();
        if ($freshItem === null) {
            return false;
        }

        $requirement = IntakeRequirement::query()
            ->whereKey($freshItem->intake_requirement_id)
            ->where('institution_id', $freshAttempt->institution_id)
            ->where('is_active', true)
            ->first();
        $policy = $requirement?->currentPolicy;
        $provenance = AdmissionAttemptRequirementProvenance::query()
            ->where('admission_attempt_id', $freshAttempt->getKey())
            ->where('requirement_set_id', $set->getKey())
            ->where('requirement_item_id', $freshItem->getKey())
            ->first();
        if ($policy === null || ! (bool) $policy->online_submission_enabled
            || ! $this->policyCompatibleWithFrozenItem($policy, $freshItem, $provenance)) {
            return false;
        }
        $result = $this->applicability->evaluatePolicy(
            $policy,
            $freshAttempt,
            $this->boundary->currentTrack($freshAttempt),
        );
        if (! $result->isApplicable()) {
            return false;
        }
        $frozenFacts = $provenance?->referenced_facts_encrypted ?? [];
        foreach ($frozenFacts as $key => $value) {
            if (($result->referencedFacts[$key] ?? null) !== $value) {
                return false;
            }
        }

        return true;
    }

    private function bindEligibleStage(
        AdmissionDocumentDraft $draft,
        AdmissionDocumentStageReceipt $stage,
        AdmissionAttempt $attempt,
        AdmissionAttemptRequirementSet $set,
        AdmissionAttemptRequirementItem $item,
        array $typedFacts,
        IntakeRequirement $requirement,
        IntakeRequirementPolicy $policy,
        ?int $selectedPhotoSelectionReceiptId,
    ): string {
        $currentTrack = $this->boundary->currentTrack($attempt);
        if (! $set->is_current || $set->applicant_track !== $currentTrack) {
            return 'skipped_policy_changed';
        }

        $provenance = AdmissionAttemptRequirementProvenance::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->where('requirement_set_id', $set->getKey())
            ->where('requirement_item_id', $item->getKey())
            ->first();
        if (! $this->policyCompatibleWithFrozenItem($policy, $item, $provenance)) {
            return 'skipped_policy_changed';
        }
        $snapshotFacts = $provenance?->referenced_facts_encrypted ?? [];
        foreach ($snapshotFacts as $key => $value) {
            if (($typedFacts['declarations'][$key] ?? null) !== $value) {
                return 'skipped_policy_changed';
            }
        }

        $assetOwnerKey = 'apply-draft:'.(string) $draft->getKey();
        $previews = $stage->preview_derivatives ?? [];
        if ($previews === []) {
            return 'failed';
        }
        try {
            $submission = DB::transaction(function () use ($stage, $attempt, $set, $item, $requirement, $policy, $assetOwnerKey, $previews): AdmissionDocumentSubmissionRevision {
                if (AdmissionDocumentSubmissionHead::query()
                    ->where('admission_attempt_id', $attempt->getKey())
                    ->where('requirement_set_id', $set->getKey())
                    ->where('requirement_item_id', $item->getKey())
                    ->exists()) {
                    throw new ConflictHttpException('A document revision already exists for this new application item.');
                }

                $submission = $this->createSubmissionRevision(
                    $attempt,
                    $set,
                    $item,
                    $requirement,
                    $policy,
                    $stage->sample_revision_id === null ? null : (int) $stage->sample_revision_id,
                    (string) $stage->managed_asset_id,
                    (string) $stage->managed_asset_revision_id,
                    (string) $stage->asset_state,
                    (string) $stage->mime,
                    (int) $stage->byte_size,
                    (string) $stage->checksum,
                    $stage->processor,
                    $stage->processor_signature,
                    (int) $stage->getKey(),
                    null,
                    null,
                    $previews,
                    $assetOwnerKey,
                    null,
                );

                return $submission;
            });
        } catch (ManagedAssetException) {
            return 'failed';
        }

        if ($requirement->code === 'passport_photos') {
            $this->promoteApplyPhotoPurposeAndChoice(
                $draft,
                $stage,
                $attempt,
                $submission,
                $policy,
                $selectedPhotoSelectionReceiptId,
            );
        }
        $stage->forceFill(['status' => 'bound'])->save();

        return $submission->state === 'pending_processing' ? 'pending_processing' : 'attached';
    }

    /**
     * Create one immutable revision and its head. Caller already holds the attempt root lock or is in new-attempt Submit.
     *
     * @param  list<array<string,mixed>>  $previews
     */
    private function createSubmissionRevision(
        AdmissionAttempt $attempt,
        AdmissionAttemptRequirementSet $set,
        AdmissionAttemptRequirementItem $item,
        IntakeRequirement $requirement,
        IntakeRequirementPolicy $policy,
        ?int $sampleRevisionId,
        string $assetId,
        string $assetRevisionId,
        string $state,
        string $mime,
        int $byteSize,
        string $checksum,
        ?string $processor,
        ?string $processorSignature,
        ?int $stageReceiptId,
        ?int $portalStageReceiptId,
        ?int $uploadedByUserId,
        array $previews,
        string $sourceOwnerKey,
        ?AdmissionDocumentSubmissionRevision $predecessor,
    ): AdmissionDocumentSubmissionRevision {
        $head = AdmissionDocumentSubmissionHead::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->where('requirement_set_id', $set->getKey())
            ->where('requirement_item_id', $item->getKey())
            ->lockForUpdate()
            ->first();
        if ($predecessor === null && $head !== null) {
            throw new ConflictHttpException('A document revision already exists for this requirement item.');
        }
        if ($predecessor !== null && ($head === null || (int) $head->current_revision_id !== (int) $predecessor->getKey())) {
            throw new ConflictHttpException('The current document revision changed. Refresh and replace it again.');
        }

        $revisionNumber = (int) AdmissionDocumentSubmissionRevision::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->where('requirement_set_id', $set->getKey())
            ->where('requirement_item_id', $item->getKey())
            ->max('revision') + 1;
        $submission = AdmissionDocumentSubmissionRevision::query()->create([
            'admission_attempt_id' => $attempt->getKey(),
            'requirement_set_id' => $set->getKey(),
            'requirement_item_id' => $item->getKey(),
            'intake_requirement_id' => $requirement->getKey(),
            'policy_id' => $policy->getKey(),
            'policy_revision' => (int) $policy->revision,
            'sample_revision_id' => $sampleRevisionId,
            'stage_receipt_id' => $stageReceiptId,
            'portal_stage_receipt_id' => $portalStageReceiptId,
            'managed_asset_id' => $assetId,
            'managed_asset_revision_id' => $assetRevisionId,
            'revision' => $revisionNumber,
            'predecessor_revision_id' => $predecessor?->getKey(),
            'state' => $state,
            'mime' => $mime,
            'byte_size' => $byteSize,
            'checksum' => $checksum,
            'processor' => $processor,
            'processor_signature' => $processorSignature,
            'uploaded_by_user_id' => $uploadedByUserId,
            'created_at' => now(),
        ]);

        $targetOwnerKey = 'admission-attempt:'.(int) $attempt->getKey().':item:'.(int) $item->getKey();
        DB::transaction(function () use ($assetId, $assetRevisionId, $sourceOwnerKey, $targetOwnerKey, $submission, $previews): void {
            $this->assets->addReference(
                $assetId,
                (string) $assetRevisionId,
                $sourceOwnerKey,
                $targetOwnerKey,
                self::REFERENCE_TYPE_SUBMISSION,
                'submission:'.(int) $submission->getKey(),
            );
            foreach ($previews as $index => $preview) {
                $page = (int) ($preview['page'] ?? ($index + 1));
                $this->assets->addReference(
                    (string) $preview['asset_id'],
                    (string) $preview['revision_id'],
                    $sourceOwnerKey,
                    $targetOwnerKey,
                    self::REFERENCE_TYPE_SUBMISSION_PREVIEW,
                    'submission:'.(int) $submission->getKey().':page:'.$page,
                );
                AdmissionDocumentSubmissionPreviewDerivative::query()->create([
                    'submission_revision_id' => $submission->getKey(),
                    'page' => $page,
                    'source_page' => (int) ($preview['source_page'] ?? $page),
                    'managed_asset_id' => (string) $preview['asset_id'],
                    'managed_asset_revision_id' => (string) $preview['revision_id'],
                    'processor' => $preview['processor'] ?? null,
                    'processor_signature' => $preview['processor_signature'] ?? null,
                    'mime' => (string) $preview['mime'],
                    'byte_size' => (int) $preview['byte_size'],
                    'checksum' => (string) $preview['sha256'],
                    'created_at' => now(),
                ]);
            }
        });

        if ($head === null) {
            AdmissionDocumentSubmissionHead::query()->create([
                'admission_attempt_id' => $attempt->getKey(),
                'requirement_set_id' => $set->getKey(),
                'requirement_item_id' => $item->getKey(),
                'current_revision_id' => $submission->getKey(),
                'version' => 1,
            ]);
        } else {
            $head->forceFill([
                'current_revision_id' => $submission->getKey(),
                'version' => (int) $head->version + 1,
            ])->save();
        }

        return $submission;
    }

    private function createPolicySuccessor(
        IntakeRequirement $requirement,
        IntakeRequirementPolicy $predecessor,
        User $actor,
        ?int $sampleRevisionId,
        int $newRootVersion,
    ): IntakeRequirementPolicy {
        $successor = IntakeRequirementPolicy::query()->create([
            'intake_requirement_id' => $requirement->getKey(),
            'revision' => (int) $predecessor->revision + 1,
            'predecessor_policy_id' => $predecessor->getKey(),
            'root_version' => $newRootVersion,
            'label' => $predecessor->label,
            'details_plain_text' => $predecessor->details_plain_text,
            'applicant_track' => $predecessor->applicant_track,
            'item_kind' => $predecessor->item_kind,
            'is_mandatory' => $predecessor->is_mandatory,
            'is_active' => $predecessor->is_active,
            'sort_order' => $predecessor->sort_order,
            'online_submission_enabled' => $predecessor->online_submission_enabled,
            'show_optional_upload_on_apply' => $predecessor->show_optional_upload_on_apply,
            'include_photo_on_official_form' => $predecessor->include_photo_on_official_form,
            'condition_mode' => $predecessor->condition_mode,
            'sample_revision_id' => $sampleRevisionId,
            'created_by_user_id' => $actor->getKey(),
            'created_at' => now(),
        ]);
        foreach ($predecessor->conditions as $condition) {
            IntakeRequirementPolicyCondition::query()->create([
                'policy_id' => $successor->getKey(),
                'field_key' => $condition->field_key,
                'equals_value' => $condition->equals_value,
            ]);
        }

        return $successor;
    }

    /** @param list<ManagedAsset> $derivatives */
    private function addReferencesAndPersistSamplePreviews(
        ManagedAsset $asset,
        array $derivatives,
        string $sourceOwnerKey,
        int $requirementId,
        IntakeRequirementSampleRevision $sample,
    ): void {
        $targetOwnerKey = 'requirement-sample:'.$requirementId;
        DB::transaction(function () use ($asset, $derivatives, $sourceOwnerKey, $targetOwnerKey, $sample): void {
            $this->assets->addReference(
                $asset->assetId,
                $asset->revisionId,
                $sourceOwnerKey,
                $targetOwnerKey,
                self::REFERENCE_TYPE_SAMPLE,
                'sample:'.(int) $sample->getKey(),
            );
            foreach ($derivatives as $index => $derivative) {
                $page = $index + 1;
                $this->assets->addReference(
                    $derivative->assetId,
                    $derivative->revisionId,
                    $sourceOwnerKey,
                    $targetOwnerKey,
                    self::REFERENCE_TYPE_SAMPLE_PREVIEW,
                    'sample:'.(int) $sample->getKey().':page:'.$page,
                );
                IntakeRequirementSamplePreviewDerivative::query()->create([
                    'sample_revision_id' => $sample->getKey(),
                    'page' => $page,
                    'source_page' => (int) $derivative->sourcePage,
                    'managed_asset_id' => $derivative->assetId,
                    'managed_asset_revision_id' => $derivative->revisionId,
                    'processor' => $derivative->processor,
                    'processor_signature' => $derivative->scanSignature,
                    'mime' => (string) $derivative->mime,
                    'byte_size' => $derivative->byteSize,
                    'checksum' => (string) $derivative->sha256,
                    'created_at' => now(),
                ]);
            }
        });
    }

    /** @param array<string,mixed> $input */
    private function projectSubmissionHistory(
        AdmissionAttempt $attempt,
        AdmissionAttemptRequirementSet $set,
        AdmissionAttemptRequirementItem $item,
        bool $includeStaffContext,
    ): array {
        $head = AdmissionDocumentSubmissionHead::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->where('requirement_set_id', $set->getKey())
            ->where('requirement_item_id', $item->getKey())
            ->first();
        $revisions = AdmissionDocumentSubmissionRevision::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->where('requirement_set_id', $set->getKey())
            ->where('requirement_item_id', $item->getKey())
            ->orderByDesc('revision')
            ->get();
        $rows = $revisions->map(function (AdmissionDocumentSubmissionRevision $revision) use ($includeStaffContext): array {
            $latestReview = AdmissionDocumentCopyReview::query()
                ->where('submission_revision_id', $revision->getKey())
                ->latest('id')
                ->first();
            $previews = AdmissionDocumentSubmissionPreviewDerivative::query()
                ->where('submission_revision_id', $revision->getKey())
                ->orderBy('page')
                ->get(['page']);

            return [
                'id' => (int) $revision->getKey(),
                'revision' => (int) $revision->revision,
                'status' => (string) $revision->state,
                'file_name' => $this->displayNameForMime((string) $revision->mime),
                'mime' => (string) $revision->mime,
                'byte_size' => (int) $revision->byte_size,
                'previews' => $previews->pluck('page')->map(fn ($page): int => (int) $page)->all(),
                'created_at' => $revision->created_at?->toIso8601String(),
                'review' => $latestReview === null ? null : [
                    'id' => (int) $latestReview->getKey(),
                    'outcome' => (string) $latestReview->outcome,
                    'applicant_instruction' => $latestReview->applicant_instruction,
                ],
                ...($includeStaffContext ? [
                    'uploaded_by_user_id' => $revision->uploaded_by_user_id === null ? null : (int) $revision->uploaded_by_user_id,
                    'policy_revision' => (int) $revision->policy_revision,
                ] : []),
            ];
        })->values()->all();
        $currentId = $head?->current_revision_id === null ? null : (int) $head->current_revision_id;

        return [
            'current_submission' => $currentId === null ? null : collect($rows)->firstWhere('id', $currentId),
            'history' => $rows,
        ];
    }

    private function ownedSubmission(AdmissionAttempt $attempt, int $submissionId): AdmissionDocumentSubmissionRevision
    {
        return AdmissionDocumentSubmissionRevision::query()
            ->whereKey($submissionId)
            ->where('admission_attempt_id', $attempt->getKey())
            ->firstOrFail();
    }

    private function assertActiveAssetReference(
        AdmissionDocumentSubmissionRevision $submission,
        string $referenceType,
        ?int $page = null,
    ): void {
        $isOriginal = $referenceType === self::REFERENCE_TYPE_SUBMISSION;
        if (! $isOriginal && $page === null) {
            throw new ManagedAssetUnavailableException('asset_not_found_or_unavailable', 'The document is temporarily unavailable.');
        }
        $preview = $isOriginal
            ? null
            : AdmissionDocumentSubmissionPreviewDerivative::query()
                ->where('submission_revision_id', $submission->getKey())
                ->where('page', $page)
                ->first();
        if (! $isOriginal && $preview === null) {
            throw new ManagedAssetUnavailableException('asset_not_found_or_unavailable', 'The document is temporarily unavailable.');
        }
        $revisionId = $isOriginal
            ? (string) $submission->managed_asset_revision_id
            : (string) $preview->managed_asset_revision_id;
        $key = $isOriginal
            ? 'submission:'.(int) $submission->getKey()
            : 'submission:'.(int) $submission->getKey().':page:'.$page;
        $ownerKey = 'admission-attempt:'.(int) $submission->admission_attempt_id.':item:'.(int) $submission->requirement_item_id;
        $exists = DB::table('managed_asset_references')
            ->where('revision_id', $revisionId)
            ->where('owner_key', $ownerKey)
            ->where('reference_type', $referenceType)
            ->where('reference_key', $key)
            ->where('reference_state', 'active')
            ->exists();
        if (! $exists) {
            throw new ManagedAssetUnavailableException('asset_not_found_or_unavailable', 'The document is temporarily unavailable.');
        }
    }

    private function assertApplicantOwner(User $actor, AdmissionAttempt $attempt): User
    {
        $freshActor = User::query()->find($actor->getKey());
        $freshAttempt = AdmissionAttempt::query()->find($attempt->getKey());
        if ($freshActor === null || $freshAttempt === null
            || ! ApplicantScope::attemptBelongsToUser($freshAttempt, $freshActor)) {
            throw new AuthorizationException('The document is not available for this applicant.');
        }

        return $freshActor;
    }

    private function authorizeApplicant(User $actor, AdmissionAttempt $attempt, string $capability): void
    {
        $freshActor = $this->assertApplicantOwner($actor, $attempt);
        if (! $this->authorizer->decideFresh($freshActor, $capability)->allowed) {
            throw new AuthorizationException('The document is not available for this applicant.');
        }
    }

    private function authorizeApplicantDocumentWrite(
        User $actor,
        AdmissionAttempt $attempt,
        int $setId,
        int $itemId,
        ?AdmissionDocumentPortalStageReceipt $receipt,
    ): void {
        $committedSubmission = $receipt === null ? null : AdmissionDocumentSubmissionRevision::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->where('portal_stage_receipt_id', $receipt->getKey())
            ->first();
        $isReplacement = $committedSubmission !== null
            ? $committedSubmission->predecessor_revision_id !== null
            : AdmissionDocumentSubmissionRevision::query()
                ->where('admission_attempt_id', $attempt->getKey())
                ->where('requirement_set_id', $setId)
                ->where('requirement_item_id', $itemId)
                ->exists();
        $this->authorizeApplicant($actor, $attempt, $isReplacement
            ? CapabilityCatalog::APPLICANT_DOCUMENTS_REPLACE
            : CapabilityCatalog::APPLICANT_DOCUMENTS_UPLOAD);
    }

    private function authorizeCatalogActor(User $actor, int $institutionId): User
    {
        $freshActor = User::query()->find($actor->getKey());
        if ($freshActor === null || ! $this->authorizer->decideFresh(
            $freshActor,
            CapabilityCatalog::REGISTRAR_REQUIREMENTS_MANAGE,
            ['office' => 'registrar', 'institution_id' => $institutionId],
        )->allowed) {
            throw new AuthorizationException('The actor is not authorized to manage this requirement.');
        }

        return $freshActor;
    }

    private function authorizeSampleActor(User $actor, int $institutionId): User
    {
        $freshActor = $this->authorizeCatalogActor($actor, $institutionId);
        if (! $this->authorizer->decideFresh(
            $freshActor,
            CapabilityCatalog::REGISTRAR_REQUIREMENTS_SAMPLE_MANAGE,
            ['office' => 'registrar', 'institution_id' => $institutionId],
        )->allowed) {
            throw new AuthorizationException('The actor is not authorized to manage reference samples.');
        }

        return $freshActor;
    }

    private function policyCompatibleWithFrozenItem(
        IntakeRequirementPolicy $current,
        AdmissionAttemptRequirementItem $item,
        ?AdmissionAttemptRequirementProvenance $provenance,
    ): bool {
        if ($provenance === null) {
            $legacySet = $item->requirementSet;

            return $legacySet !== null && $legacySet->is_current
                && (int) $current->intake_requirement_id === (int) $item->intake_requirement_id
                && $current->conditions->isEmpty()
                && in_array($current->applicant_track, [IntakeRequirement::TRACK_ALL, $legacySet->applicant_track], true)
                && $this->itemMatchesPolicy($item, $current);
        }
        if ((int) $provenance->requirement_set_id !== (int) $item->requirement_set_id
            || (int) $provenance->requirement_item_id !== (int) $item->getKey()) {
            return false;
        }
        $frozen = IntakeRequirementPolicy::query()
            ->whereKey($provenance->policy_id)
            ->where('intake_requirement_id', $provenance->intake_requirement_id)
            ->with('conditions')
            ->first();
        if ($frozen === null || ! $this->itemMatchesPolicy($item, $frozen)) {
            return false;
        }

        $frozenConditions = $frozen->conditions
            ->map(fn (IntakeRequirementPolicyCondition $condition): array => [
                'field_key' => (string) $condition->field_key,
                'equals_value' => (string) $condition->equals_value,
            ])
            ->sortBy('field_key')
            ->values()
            ->all();
        $currentConditions = $current->conditions()
            ->orderBy('field_key')
            ->get(['field_key', 'equals_value'])
            ->map(fn (IntakeRequirementPolicyCondition $condition): array => [
                'field_key' => (string) $condition->field_key,
                'equals_value' => (string) $condition->equals_value,
            ])
            ->all();
        foreach (['label', 'details_plain_text', 'applicant_track', 'item_kind', 'is_mandatory', 'is_active', 'sort_order', 'condition_mode'] as $field) {
            if ($frozen->getAttribute($field) !== $current->getAttribute($field)) {
                return false;
            }
        }

        return $this->payloadHash($frozenConditions) === $this->payloadHash($currentConditions);
    }

    private function itemMatchesPolicy(AdmissionAttemptRequirementItem $item, IntakeRequirementPolicy $policy): bool
    {
        $itemKind = $item->item_kind === IntakeRequirement::KIND_CONTAINER ? IntakeRequirement::KIND_OTHER : $item->item_kind;
        $policyKind = $policy->item_kind === IntakeRequirement::KIND_CONTAINER ? IntakeRequirement::KIND_OTHER : $policy->item_kind;

        return (string) $item->label === (string) $policy->label
            && $itemKind === $policyKind
            && (bool) $item->is_mandatory === (bool) $policy->is_mandatory;
    }

    private function stagedFactsMatch(AdmissionDocumentStageReceipt $stage, array $typedFacts): bool
    {
        if ((string) $stage->applicant_type !== (string) $typedFacts['applicant_type']) {
            return false;
        }
        foreach (($stage->typed_facts_encrypted ?? []) as $field => $value) {
            if (! in_array($field, self::FIXED_FACT_KEYS, true) || ($typedFacts['declarations'][$field] ?? null) !== $value) {
                return false;
            }
        }

        return true;
    }

    /** @param array<int,AdmissionAttemptRequirementItem>|EloquentCollection<int,AdmissionAttemptRequirementItem> $items */
    private function itemsByRequirementId(array|EloquentCollection $items, ?AdmissionAttemptRequirementSet $set): array
    {
        $result = [];
        foreach ($items as $key => $item) {
            if (! $item instanceof AdmissionAttemptRequirementItem) {
                continue;
            }
            $requirementId = (int) ($item->intake_requirement_id ?? (is_numeric($key) ? $key : 0));
            if ($requirementId > 0 && ($set === null || (int) $item->requirement_set_id === (int) $set->getKey())) {
                $result[$requirementId] = $item;
            }
        }

        return $result;
    }

    private function normalizeSelectedHandles(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }
        $selected = [];
        foreach ($raw as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $handle = $entry['handle'] ?? null;
            $requirementId = filter_var($entry['requirement_id'] ?? null, FILTER_VALIDATE_INT);
            $policyId = filter_var($entry['expected_policy_revision'] ?? null, FILTER_VALIDATE_INT);
            if (! is_string($handle) || ! Str::isUuid($handle) || $requirementId === false || $policyId === false) {
                continue;
            }
            $selected[] = [
                'requirement_id' => (int) $requirementId,
                'handle' => strtolower($handle),
                'expected_policy_revision' => (int) $policyId,
            ];
        }
        usort($selected, static fn (array $left, array $right): int => [$left['requirement_id'], $left['handle']] <=> [$right['requirement_id'], $right['handle']]);

        return $selected;
    }

    /** @param array<string,mixed> $facts */
    private function normalizeTypedFacts(array $facts): array
    {
        $applicantType = strtolower(trim((string) ($facts['applicant_type'] ?? '')));
        if ($applicantType === '') {
            throw ValidationException::withMessages(['applicant_type' => 'An applicant type is required to stage a document.']);
        }
        $declarations = $facts['declarations'] ?? $facts;
        if (! is_array($declarations)) {
            throw ValidationException::withMessages(['declarations' => 'Applicant declaration facts are invalid.']);
        }
        $normalized = [];
        foreach (self::FIXED_FACT_KEYS as $key) {
            $value = $declarations[$key] ?? null;
            if ($value instanceof \BackedEnum) {
                $value = $value->value;
            }
            if ($value !== null && ! in_array((string) $value, ['yes', 'no', 'prefer_not_to_disclose'], true)) {
                throw ValidationException::withMessages(['declarations' => 'Applicant declaration facts are invalid.']);
            }
            $normalized[$key] = $value === null ? null : (string) $value;
        }

        return ['applicant_type' => $applicantType, 'declarations' => $normalized];
    }

    /** @param array<string,mixed> $facts
     * @return array<string,string|null>
     */
    private function normalizeFactMap(array $facts): array
    {
        $normalized = [];
        foreach (self::FIXED_FACT_KEYS as $key) {
            if (! array_key_exists($key, $facts)) {
                continue;
            }
            $value = $facts[$key];
            if ($value instanceof \BackedEnum) {
                $value = $value->value;
            }
            $normalized[$key] = $value === null ? null : strtolower(trim((string) $value));
        }
        ksort($normalized);

        return $normalized;
    }

    /** @param array<string,mixed> $payload */
    private function payloadHash(array $payload): string
    {
        return hash('sha256', json_encode($this->canonicalize($payload), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    private function canonicalize(mixed $value): mixed
    {
        if (! is_array($value)) {
            if ($value instanceof \BackedEnum) {
                return $value->value;
            }
            if ($value instanceof Model) {
                return $value->getKey();
            }

            return $value;
        }
        if (! array_is_list($value)) {
            ksort($value);
        }
        foreach ($value as $key => $entry) {
            $value[$key] = $this->canonicalize($entry);
        }

        return $value;
    }

    /** @return array{privacyPolicyId:int,privacyPolicyRevisionId:int,privacyPolicyDigest:string} */
    private function privacyAssentFromPayload(array $payload): array
    {
        $intake = $payload['intake'] ?? [];
        if (! is_array($intake)) {
            throw ValidationException::withMessages(['public_policy_id' => 'Review the current privacy policy before submitting.']);
        }
        $policyId = $intake['publicPolicyId'] ?? $intake['public_policy_id'] ?? null;
        $revisionId = $intake['publicPolicyRevisionId'] ?? $intake['public_policy_revision_id'] ?? null;
        $digest = $intake['publicPolicyRevisionDigest'] ?? $intake['public_policy_revision_digest'] ?? null;
        if (! is_numeric($policyId) || ! is_numeric($revisionId) || ! is_string($digest) || $digest === '') {
            throw ValidationException::withMessages(['public_policy_id' => 'Review the current privacy policy before submitting.']);
        }

        return [
            'privacyPolicyId' => (int) $policyId,
            'privacyPolicyRevisionId' => (int) $revisionId,
            'privacyPolicyDigest' => $digest,
        ];
    }

    private function assertCurrentPrivacyAssent(
        Institution $institution,
        AcademicCycle $cycle,
        int $privacyPolicyId,
        int $privacyPolicyRevisionId,
        string $privacyPolicyDigest,
    ): void {
        if ((int) $cycle->institution_id !== (int) $institution->getKey()) {
            throw ValidationException::withMessages(['academic_cycle_id' => 'The application period is unavailable.']);
        }
        $policy = PublicPolicy::designatedIntake((int) $institution->getKey());
        $revision = $policy?->publishedRevision;
        if ($policy === null || $revision === null
            || (int) $policy->getKey() !== $privacyPolicyId
            || (int) $revision->getKey() !== $privacyPolicyRevisionId
            || ! hash_equals($revision->contentDigest(), $privacyPolicyDigest)) {
            throw ValidationException::withMessages(['public_policy_revision_id' => 'The designated privacy policy changed. Review it again before submitting.']);
        }
    }

    private function currentPhotoPurposeAcceptance(AdmissionAttempt $attempt): AdmissionPhotoPurposeAcceptanceReceipt
    {
        $notice = app(AdmissionPhotoPurposeNotice::class)->current((int) $attempt->institution_id);
        $acceptance = AdmissionPhotoPurposeAcceptanceReceipt::query()
            ->where('source_kind', 'attempt')
            ->where('admission_attempt_id', $attempt->getKey())
            ->where('public_policy_id', $notice['policy']->getKey())
            ->where('public_policy_revision_id', $notice['revision']->getKey())
            ->where('public_policy_revision', $notice['revision']->revision)
            ->where('public_policy_digest', $notice['digest'])
            ->where('photo_purpose_version', $notice['purpose_version'])
            ->latest('id')
            ->first();
        if ($acceptance === null) {
            throw new ConflictHttpException('Accept the current published photo-use purpose before previewing or selecting a photo.');
        }

        return $acceptance;
    }

    private function currentDraftPhotoPurposeAcceptance(AdmissionDocumentDraft $draft): AdmissionPhotoPurposeAcceptanceReceipt
    {
        $notice = app(AdmissionPhotoPurposeNotice::class)->current((int) $draft->institution_id);
        $acceptance = AdmissionPhotoPurposeAcceptanceReceipt::query()
            ->where('source_kind', 'draft')
            ->where('draft_id', $draft->getKey())
            ->where('session_binding_hash', $draft->session_binding_hash)
            ->where('public_policy_id', $notice['policy']->getKey())
            ->where('public_policy_revision_id', $notice['revision']->getKey())
            ->where('public_policy_revision', $notice['revision']->revision)
            ->where('public_policy_digest', $notice['digest'])
            ->where('photo_purpose_version', $notice['purpose_version'])
            ->latest('id')
            ->first();
        if ($acceptance === null) {
            throw new ConflictHttpException('Accept the current published photo-use purpose before previewing or selecting a photo.');
        }

        return $acceptance;
    }

    /** @return array{selection_receipt_id:?int,selected:bool,selection_fingerprint:?string} */
    private function currentDraftPhotoChoiceSnapshot(?AdmissionDocumentDraft $draft, string $sessionHash): array
    {
        if ($draft === null || ! Schema::hasTable('admission_document_photo_selection_receipts')) {
            return ['selection_receipt_id' => null, 'selected' => false, 'selection_fingerprint' => null];
        }

        $selection = AdmissionDocumentPhotoSelectionReceipt::query()
            ->where('source_kind', 'draft')
            ->where('draft_id', $draft->getKey())
            ->where('session_binding_hash', $sessionHash)
            ->latest('id')
            ->first();

        return [
            'selection_receipt_id' => $selection === null ? null : (int) $selection->getKey(),
            'selected' => (bool) $selection?->selected,
            'selection_fingerprint' => $selection?->selection_fingerprint,
        ];
    }

    /** @return array{AdmissionDocumentSubmissionRevision,IntakeRequirementPolicy,AdmissionAttemptRequirementItem} */
    private function currentPhotoSubmission(AdmissionAttempt $attempt, bool $requirePurposeAcceptance = true): array
    {
        $requirement = IntakeRequirement::query()
            ->where('institution_id', $attempt->institution_id)
            ->where('code', 'passport_photos')
            ->where('is_active', true)
            ->with('currentPolicy')
            ->first();
        $policy = $requirement?->currentPolicy;
        if ($requirement === null || $policy === null || ! $policy->is_active
            || ! $policy->include_photo_on_official_form
            || (int) $requirement->current_policy_id !== (int) $policy->getKey()) {
            throw new ConflictHttpException('Photo print-use is not currently enabled. Continue with both form frames blank.');
        }
        if ($requirePurposeAcceptance) {
            $this->currentPhotoPurposeAcceptance($attempt);
        }
        $set = AdmissionAttemptRequirementSet::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->where('is_current', true)
            ->first();
        $item = $set === null ? null : AdmissionAttemptRequirementItem::query()
            ->where('requirement_set_id', $set->getKey())
            ->where('intake_requirement_id', $requirement->getKey())
            ->first();
        $head = $item === null ? null : AdmissionDocumentSubmissionHead::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->where('requirement_set_id', $set->getKey())
            ->where('requirement_item_id', $item->getKey())
            ->first();
        $submission = $head?->current_revision_id === null ? null : AdmissionDocumentSubmissionRevision::query()
            ->whereKey($head->current_revision_id)
            ->where('admission_attempt_id', $attempt->getKey())
            ->where('requirement_set_id', $set->getKey())
            ->where('requirement_item_id', $item?->getKey())
            ->first();
        if ($submission === null || $item === null
            || $submission->state !== 'available'
            || ! in_array($submission->mime, ['image/jpeg', 'image/png'], true)
            || $submission->managed_asset_id === null
            || $submission->managed_asset_revision_id === null
            || $submission->checksum === null) {
            throw new ConflictHttpException('No current clean JPEG or PNG passport photo is available. You may continue with both frames blank.');
        }
        $this->assertActiveAssetReference($submission, self::REFERENCE_TYPE_SUBMISSION);

        return [$submission, $policy, $item];
    }

    private function promoteApplyPhotoPurposeAndChoice(
        AdmissionDocumentDraft $draft,
        AdmissionDocumentStageReceipt $stage,
        AdmissionAttempt $attempt,
        AdmissionDocumentSubmissionRevision $submission,
        IntakeRequirementPolicy $policy,
        ?int $selectedPhotoSelectionReceiptId,
    ): void {
        if (! $policy->include_photo_on_official_form || $submission->intake_requirement_id === null) {
            return;
        }
        try {
            $acceptance = $this->currentDraftPhotoPurposeAcceptance($draft);
            $notice = app(AdmissionPhotoPurposeNotice::class)->current((int) $attempt->institution_id);
        } catch (ConflictHttpException|ModelNotFoundException) {
            return;
        }
        if ((int) $acceptance->public_policy_id !== (int) $notice['policy']->getKey()
            || (int) $acceptance->public_policy_revision_id !== (int) $notice['revision']->getKey()
            || ! hash_equals((string) $acceptance->public_policy_digest, (string) $notice['digest'])
            || (int) $acceptance->photo_purpose_version !== (int) $notice['purpose_version']) {
            return;
        }
        $attemptAcceptance = $this->recordPhotoPurposeAcceptance(
            'attempt',
            null,
            (int) $attempt->getKey(),
            null,
            null,
            $notice,
            (string) $acceptance->operation_id,
        );
        $selection = AdmissionDocumentPhotoSelectionReceipt::query()
            ->where('source_kind', 'draft')
            ->where('draft_id', $draft->getKey())
            ->where('session_binding_hash', $draft->session_binding_hash)
            ->latest('id')
            ->first();
        if ($selection === null) {
            return;
        }
        if (! $selection->selected || $selectedPhotoSelectionReceiptId === null
            || (int) $selection->getKey() !== $selectedPhotoSelectionReceiptId
            || (int) $selection->purpose_acceptance_receipt_id !== (int) $acceptance->getKey()
            || ! hash_equals((string) $selection->purpose_acceptance_fingerprint, (string) $acceptance->acceptance_fingerprint)) {
            return;
        }
        if ((int) $selection->stage_receipt_id !== (int) $stage->getKey()
            || $submission->state !== 'available'
            || ! hash_equals((string) $selection->source_checksum, (string) $submission->checksum)
            || (string) $selection->managed_asset_revision_id !== (string) $submission->managed_asset_revision_id) {
            return;
        }
        $preview = AdmissionDocumentPhotoPreviewReceipt::query()
            ->whereKey($selection->preview_receipt_id)
            ->where('draft_id', $draft->getKey())
            ->where('stage_receipt_id', $stage->getKey())
            ->where('session_binding_hash', $draft->session_binding_hash)
            ->first();
        if ($preview === null
            || (int) $preview->policy_id !== (int) $policy->getKey()
            || (int) $preview->policy_revision !== (int) $policy->revision
            || (int) $preview->purpose_acceptance_receipt_id !== (int) $acceptance->getKey()
            || ! hash_equals((string) $preview->purpose_acceptance_fingerprint, (string) $acceptance->acceptance_fingerprint)
            || ! hash_equals((string) $preview->source_checksum, (string) $submission->checksum)) {
            return;
        }
        $attemptPreview = AdmissionDocumentPhotoPreviewReceipt::query()->firstOrCreate(
            [
                'submission_revision_id' => $submission->getKey(),
                'preview_checksum' => $preview->preview_checksum,
                'policy_id' => $policy->getKey(),
                'policy_revision' => $policy->revision,
                'purpose_acceptance_receipt_id' => $attemptAcceptance->getKey(),
            ],
            [
                'stage_receipt_id' => null,
                'draft_id' => null,
                'admission_attempt_id' => $attempt->getKey(),
                'session_binding_hash' => null,
                'managed_asset_id' => $submission->managed_asset_id,
                'managed_asset_revision_id' => $submission->managed_asset_revision_id,
                'source_checksum' => $submission->checksum,
                'purpose_acceptance_fingerprint' => $attemptAcceptance->acceptance_fingerprint,
                'created_at' => now(),
            ],
        );
        if ((int) $attemptPreview->admission_attempt_id !== (int) $attempt->getKey()
            || (int) $attemptPreview->purpose_acceptance_receipt_id !== (int) $attemptAcceptance->getKey()
            || ! hash_equals((string) $attemptPreview->purpose_acceptance_fingerprint, (string) $attemptAcceptance->acceptance_fingerprint)
            || ! hash_equals((string) $attemptPreview->source_checksum, (string) $submission->checksum)) {
            return;
        }
        $this->recordPhotoSelection(
            'attempt',
            null,
            (int) $attempt->getKey(),
            null,
            (int) $submission->getKey(),
            (int) $attemptPreview->getKey(),
            null,
            $policy,
            $submission,
            true,
            (string) $selection->operation_id,
            $attemptAcceptance,
        );
    }

    private function recordPhotoSelection(
        string $sourceKind,
        ?string $draftId,
        ?int $attemptId,
        ?int $stageId,
        ?int $submissionId,
        ?int $previewId,
        ?string $sessionHash,
        IntakeRequirementPolicy $policy,
        AdmissionDocumentStageReceipt|AdmissionDocumentSubmissionRevision|null $source,
        bool $selected,
        string $operationId,
        ?AdmissionPhotoPurposeAcceptanceReceipt $purposeAcceptance = null,
    ): AdmissionDocumentPhotoSelectionReceipt {
        if ($selected && $purposeAcceptance === null) {
            throw new ConflictHttpException('Accept the current published photo-use purpose before selecting a photo.');
        }
        $assetId = $selected ? $source?->managed_asset_id : null;
        $assetRevisionId = $selected ? $source?->managed_asset_revision_id : null;
        $checksum = $selected ? $source?->checksum : null;
        $fingerprint = hash('sha256', json_encode([
            'source_kind' => $sourceKind,
            'draft_id' => $draftId,
            'attempt_id' => $attemptId,
            'stage_id' => $stageId,
            'submission_id' => $submissionId,
            'preview_id' => $previewId,
            'session_hash' => $sessionHash,
            'policy_id' => (int) $policy->getKey(),
            'policy_revision' => (int) $policy->revision,
            'purpose_acceptance_receipt_id' => $purposeAcceptance?->getKey(),
            'purpose_acceptance_fingerprint' => $purposeAcceptance?->acceptance_fingerprint,
            'asset_id' => $assetId,
            'asset_revision_id' => $assetRevisionId,
            'checksum' => $checksum,
            'selected' => $selected,
        ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $existing = AdmissionDocumentPhotoSelectionReceipt::query()
            ->where('source_kind', $sourceKind)
            ->where('operation_id', strtolower($operationId))
            ->lockForUpdate()
            ->first();
        if ($existing !== null) {
            if (! hash_equals((string) $existing->selection_fingerprint, $fingerprint)) {
                throw new ConflictHttpException('This photo-choice operation was already used for a different photo or selection.');
            }

            return $existing;
        }

        return AdmissionDocumentPhotoSelectionReceipt::query()->create([
            'operation_id' => strtolower($operationId),
            'source_kind' => $sourceKind,
            'draft_id' => $draftId,
            'admission_attempt_id' => $attemptId,
            'stage_receipt_id' => $stageId,
            'submission_revision_id' => $submissionId,
            'preview_receipt_id' => $previewId,
            'session_binding_hash' => $sessionHash,
            'policy_id' => $policy->getKey(),
            'policy_revision' => $policy->revision,
            'purpose_acceptance_receipt_id' => $purposeAcceptance?->getKey(),
            'purpose_acceptance_fingerprint' => $purposeAcceptance?->acceptance_fingerprint,
            'managed_asset_id' => $assetId,
            'managed_asset_revision_id' => $assetRevisionId,
            'source_checksum' => $checksum,
            'selected' => $selected,
            'selection_fingerprint' => $fingerprint,
            'created_at' => now(),
        ]);
    }

    private function assertPhotoSchemaReady(): void
    {
        if (! Schema::hasColumn('intake_requirement_policies', 'include_photo_on_official_form')
            || ! Schema::hasTable('admission_document_photo_preview_receipts')
            || ! Schema::hasTable('admission_document_photo_selection_receipts')
            || ! Schema::hasTable('admission_photo_purpose_acceptance_receipts')
            || ! Schema::hasColumn('admission_document_photo_preview_receipts', 'purpose_acceptance_receipt_id')
            || ! Schema::hasColumn('admission_document_photo_preview_receipts', 'purpose_acceptance_fingerprint')
            || ! Schema::hasColumn('admission_document_photo_selection_receipts', 'purpose_acceptance_receipt_id')
            || ! Schema::hasColumn('admission_document_photo_selection_receipts', 'purpose_acceptance_fingerprint')) {
            throw new ServiceUnavailableHttpException(null, 'Photo purpose acceptance is unavailable until the photo policy schema is installed.');
        }
    }

    private function assertPhotoPrintUseEnabled(int $institutionId): void
    {
        $requirement = IntakeRequirement::query()
            ->where('institution_id', $institutionId)
            ->where('code', 'passport_photos')
            ->where('is_active', true)
            ->with('currentPolicy')
            ->first();
        $policy = $requirement?->currentPolicy;
        if ($requirement === null || $policy === null
            || ! $policy->is_active
            || ! $policy->include_photo_on_official_form
            || (int) $requirement->current_policy_id !== (int) $policy->getKey()) {
            throw new ConflictHttpException('Photo print-use is not currently enabled. The application can continue with both frames blank.');
        }
    }

    /**
     * @param  array<string,mixed>  $attributes
     * @return array{policy:PublicPolicy,revision:PublicPolicyRevision,digest:string,purpose_version:int,notice:string}
     */
    private function assertCurrentPhotoPurposeVersion(int $institutionId, array $attributes): array
    {
        if (! in_array($attributes['accepted'] ?? null, [true, 1, '1'], true)) {
            throw ValidationException::withMessages(['accepted' => 'Explicit acceptance is required before using a digital photo on the official form.']);
        }
        $notice = app(AdmissionPhotoPurposeNotice::class)->current($institutionId);
        if ((int) ($attributes['public_policy_id'] ?? 0) !== (int) $notice['policy']->getKey()
            || (int) ($attributes['public_policy_revision_id'] ?? 0) !== (int) $notice['revision']->getKey()
            || (int) ($attributes['public_policy_revision'] ?? 0) !== (int) $notice['revision']->revision
            || (int) ($attributes['photo_purpose_version'] ?? 0) !== $notice['purpose_version']
            || ! is_string($attributes['public_policy_digest'] ?? null)
            || ! hash_equals($notice['digest'], $attributes['public_policy_digest'])) {
            throw new ConflictHttpException('The published photo-use notice changed. Review and accept the current notice before previewing a photo.');
        }

        return $notice;
    }

    /**
     * @param  'draft'|'attempt'  $sourceKind
     * @param  array{policy:PublicPolicy,revision:PublicPolicyRevision,digest:string,purpose_version:int,notice:string}  $notice
     */
    private function recordPhotoPurposeAcceptance(
        string $sourceKind,
        string|int|null $draftId,
        ?int $attemptId,
        ?int $actorId,
        ?string $sessionHash,
        array $notice,
        string $operationId,
    ): AdmissionPhotoPurposeAcceptanceReceipt {
        $fingerprint = hash('sha256', json_encode([
            'source_kind' => $sourceKind,
            'draft_id' => $draftId,
            'attempt_id' => $attemptId,
            'actor_id' => $actorId,
            'session_binding_hash' => $sessionHash,
            'policy_id' => (int) $notice['policy']->getKey(),
            'revision_id' => (int) $notice['revision']->getKey(),
            'revision' => (int) $notice['revision']->revision,
            'digest' => $notice['digest'],
            'purpose_version' => $notice['purpose_version'],
        ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $existing = AdmissionPhotoPurposeAcceptanceReceipt::query()
            ->where('source_kind', $sourceKind)
            ->where('operation_id', strtolower($operationId))
            ->lockForUpdate()
            ->first();
        if ($existing !== null) {
            if (! hash_equals((string) $existing->acceptance_fingerprint, $fingerprint)) {
                throw new ConflictHttpException('This photo-purpose acceptance operation was already used for a different notice or applicant.');
            }

            return $existing;
        }

        return AdmissionPhotoPurposeAcceptanceReceipt::query()->create([
            'operation_id' => strtolower($operationId),
            'source_kind' => $sourceKind,
            'draft_id' => $sourceKind === 'draft' ? $draftId : null,
            'admission_attempt_id' => $attemptId,
            'accepted_by_user_id' => $actorId,
            'session_binding_hash' => $sessionHash,
            'public_policy_id' => $notice['policy']->getKey(),
            'public_policy_revision_id' => $notice['revision']->getKey(),
            'public_policy_revision' => $notice['revision']->revision,
            'public_policy_digest' => $notice['digest'],
            'photo_purpose_version' => $notice['purpose_version'],
            'acceptance_fingerprint' => $fingerprint,
            'created_at' => now(),
        ]);
    }

    private function createDraftRecord(
        string $sessionHash,
        Institution $institution,
        AcademicCycle $cycle,
        int $privacyPolicyId,
        int $privacyPolicyRevisionId,
        string $privacyPolicyDigest,
    ): AdmissionDocumentDraft {
        return AdmissionDocumentDraft::query()->create([
            'id' => (string) Str::uuid(),
            'institution_id' => $institution->getKey(),
            'academic_cycle_id' => $cycle->getKey(),
            'session_binding_hash' => $sessionHash,
            'generation' => 1,
            'privacy_policy_id' => $privacyPolicyId,
            'privacy_policy_revision_id' => $privacyPolicyRevisionId,
            'privacy_policy_digest' => $privacyPolicyDigest,
            'requirement_policy_snapshot' => $this->currentPolicySnapshot((int) $institution->getKey()),
            'status' => 'open',
            'selected_file_count' => 0,
            'selected_byte_size' => 0,
            'expires_at' => now()->addHours(self::DRAFT_TTL_HOURS),
            'idle_expires_at' => now()->addHours(self::DRAFT_IDLE_TTL_HOURS),
        ]);
    }

    /** @return array<string,array{policy_id:int,revision:int}> */
    private function currentPolicySnapshot(int $institutionId): array
    {
        $policies = IntakeRequirement::query()
            ->where('institution_id', $institutionId)
            ->whereNotNull('current_policy_id')
            ->with('currentPolicy')
            ->get(['id', 'current_policy_id']);
        $snapshot = [];
        foreach ($policies as $requirement) {
            $policy = $requirement->currentPolicy;
            if ($policy !== null) {
                $snapshot[(string) $requirement->getKey()] = [
                    'policy_id' => (int) $policy->getKey(),
                    'revision' => (int) $policy->revision,
                ];
            }
        }

        return $snapshot;
    }

    private function sessionBindingHash(Request $request): string
    {
        if (! $request->hasSession()) {
            throw new AuthorizationException('The Apply session is unavailable.');
        }
        $sessionId = $request->session()->getId();
        $applicationKey = (string) config('app.key');
        if ($sessionId === '' || $applicationKey === '') {
            throw new AuthorizationException('The Apply session is unavailable.');
        }
        $sessionSecret = $request->session()->get('admission_documents.binding_secret');
        if (! is_string($sessionSecret) || strlen($sessionSecret) !== 64) {
            $sessionSecret = bin2hex(random_bytes(32));
            $request->session()->put('admission_documents.binding_secret', $sessionSecret);
        }

        return hash_hmac('sha256', $sessionId."\0".$sessionSecret, $applicationKey);
    }

    /** @return array{IntakeRequirement,IntakeRequirementPolicy,array<string,mixed>} */
    private function currentApplyStagePolicy(
        AdmissionDocumentDraft $draft,
        int $requirementId,
        int $expectedPolicyRevision,
        array $facts,
        int $privacyPolicyId,
        int $privacyPolicyRevisionId,
        string $privacyPolicyDigest,
    ): array {
        if ((int) $draft->privacy_policy_id !== $privacyPolicyId
            || (int) $draft->privacy_policy_revision_id !== $privacyPolicyRevisionId
            || ! hash_equals((string) $draft->privacy_policy_digest, $privacyPolicyDigest)) {
            throw new ConflictHttpException('Review the current privacy policy before staging an optional document.');
        }
        $institution = Institution::query()->findOrFail($draft->institution_id);
        $cycle = AcademicCycle::query()->findOrFail($draft->academic_cycle_id);
        $this->assertCurrentPrivacyAssent($institution, $cycle, $privacyPolicyId, $privacyPolicyRevisionId, $privacyPolicyDigest);
        $requirement = IntakeRequirement::query()
            ->whereKey($requirementId)
            ->where('institution_id', $draft->institution_id)
            ->where('is_active', true)
            ->sharedLock()
            ->first();
        $policy = $requirement?->currentPolicy;
        $snapshotPolicy = ($draft->requirement_policy_snapshot ?? [])[(string) $requirementId] ?? null;
        if ($requirement === null || $policy === null
            || (int) $requirement->current_policy_id !== (int) $policy->getKey()
            || (int) $policy->revision !== $expectedPolicyRevision
            || (int) ($snapshotPolicy['policy_id'] ?? 0) !== (int) $policy->getKey()
            || (int) ($snapshotPolicy['revision'] ?? 0) !== $expectedPolicyRevision
            || ! (bool) $policy->online_submission_enabled
            || ! (bool) $policy->show_optional_upload_on_apply) {
            throw new ConflictHttpException('This document upload policy changed. Continue without this optional file.');
        }
        $applicability = $this->applicability->evaluate(
            (string) $policy->applicant_track,
            (string) $policy->condition_mode,
            $policy->conditions,
            $this->applicability->normalizeTrack($facts['applicant_type']),
            $facts['declarations'],
        );
        if (! $applicability->isApplicable()) {
            throw ValidationException::withMessages([
                'file' => $applicability->isUnknown()
                    ? 'Applicability is unresolved. You may continue without this optional copy.'
                    : 'This requirement does not apply to the current application details.',
            ]);
        }

        return [$requirement, $policy, $applicability->referencedFacts];
    }

    private function assertDraftSession(Request $request, AdmissionDocumentDraft $draft): void
    {
        $sessionHash = $this->sessionBindingHash($request);
        if (! hash_equals((string) $draft->session_binding_hash, $sessionHash)) {
            throw new AuthorizationException('The document draft is unavailable.');
        }
    }

    private function assertStorageEnabled(): void
    {
        if (! DocumentStorageMode::enabled()) {
            throw new ServiceUnavailableHttpException(null, 'Document uploads are not available in this runtime.');
        }
    }

    private function assertUuid(string $value, string $field): void
    {
        if (! Str::isUuid($value)) {
            throw ValidationException::withMessages([$field => 'A valid operation identity is required.']);
        }
    }

    private function assertFileSize(UploadedFile $file): void
    {
        $size = $file->getSize();
        $maximum = (int) config('document_storage.max_file_bytes', self::DEFAULT_FILE_BYTES);
        if (! $file->isValid() || ! is_int($size) || $size < 1 || $size > min($maximum, self::DEFAULT_FILE_BYTES)) {
            throw ValidationException::withMessages(['file' => 'Choose a supported document no larger than 5 MB.']);
        }
    }

    /**
     * @return list<ManagedAsset>
     */
    private function safeDerivatives(ManagedAsset $asset, string $ownerKey, ?float $deadline = null): array
    {
        $derivatives = $this->assets->createSafeDerivatives($asset->assetId, $asset->revisionId, $ownerKey, $deadline);
        if (! is_array($derivatives) || count($derivatives) < 1 || count($derivatives) > 10) {
            throw new ManagedAssetProcessingException('safe_preview_unavailable', 'A safe document preview could not be prepared.');
        }
        $totalBytes = 0;
        foreach ($derivatives as $index => $derivative) {
            if (! $derivative instanceof ManagedAsset
                || $derivative->state !== 'available'
                || $derivative->mime !== 'image/png'
                || $derivative->byteSize < 1
                || $derivative->byteSize > (int) config('document_storage.max_derivative_page_bytes', 8_388_608)
                || $derivative->sha256 === null
                || $derivative->sourcePage !== $index + 1) {
                throw new ManagedAssetProcessingException('safe_preview_unavailable', 'A safe document preview could not be prepared.');
            }
            $totalBytes += $derivative->byteSize;
        }
        if ($totalBytes > (int) config('document_storage.max_derivative_total_bytes', 8_388_608)) {
            throw new ManagedAssetProcessingException('safe_preview_limit_exceeded', 'The safe document preview exceeds its approved limit.');
        }

        return $derivatives;
    }

    /** @param list<ManagedAsset> $derivatives
     * @return list<array{page:int,source_page:int,asset_id:string,revision_id:string,mime:string,byte_size:int,sha256:string}>
     */
    private function derivativeMetadata(array $derivatives): array
    {
        $metadata = [];
        foreach ($derivatives as $index => $derivative) {
            $metadata[] = [
                'page' => $index + 1,
                'source_page' => (int) $derivative->sourcePage,
                'asset_id' => $derivative->assetId,
                'revision_id' => $derivative->revisionId,
                'processor' => $derivative->processor,
                'processor_signature' => $derivative->scanSignature,
                'mime' => (string) $derivative->mime,
                'byte_size' => $derivative->byteSize,
                'sha256' => (string) $derivative->sha256,
            ];
        }

        return $metadata;
    }

    /**
     * @return list<resource>|null
     */
    private function acquireSessionStreamLocks(string $sessionHash): ?array
    {
        $applicationKey = (string) config('app.key');
        $frameworkDirectory = storage_path('framework');
        $lockDirectory = $frameworkDirectory.DIRECTORY_SEPARATOR.'locks'.DIRECTORY_SEPARATOR.'admission-document-streams';
        $lockParentDirectory = dirname($lockDirectory);
        if ($applicationKey === ''
            || (! is_dir($frameworkDirectory) && ! @mkdir($frameworkDirectory, 0700, true) && ! is_dir($frameworkDirectory))
            || is_link($lockParentDirectory)
            || (! is_dir($lockParentDirectory) && ! @mkdir($lockParentDirectory, 0700, true) && ! is_dir($lockParentDirectory))
            || is_link($lockDirectory)
            || (! is_dir($lockDirectory) && ! @mkdir($lockDirectory, 0700, true) && ! is_dir($lockDirectory))) {
            return null;
        }

        $realFrameworkDirectory = realpath($frameworkDirectory);
        $realLockDirectory = realpath($lockDirectory);
        if (! is_string($realFrameworkDirectory) || ! is_string($realLockDirectory)
            || ! str_starts_with($realLockDirectory, $realFrameworkDirectory.DIRECTORY_SEPARATOR)) {
            return null;
        }

        $locks = [];
        foreach (range(1, self::MAX_ACTIVE_STREAMS_PER_SESSION) as $slot) {
            $lockPath = $realLockDirectory.DIRECTORY_SEPARATOR.hash_hmac('sha256', $sessionHash.':'.$slot, $applicationKey).'.lock';
            $lockHandle = @fopen($lockPath, 'c+b');
            if (! is_resource($lockHandle)) {
                $this->releaseSessionStreamLocks($locks);

                return null;
            }
            @chmod($lockPath, 0600);
            if (! flock($lockHandle, LOCK_EX | LOCK_NB)) {
                fclose($lockHandle);
                $this->releaseSessionStreamLocks($locks);

                return null;
            }
            $locks[] = $lockHandle;
        }

        return $locks;
    }

    /** @param list<resource> $locks */
    private function releaseSessionStreamLocks(array $locks): void
    {
        foreach ($locks as $lock) {
            if (is_resource($lock)) {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
        }
    }

    private function expungeStageReceipt(string $draftId, AdmissionDocumentStageReceipt $stage): ?int
    {
        $ownerKey = 'apply-draft:'.strtolower($draftId);
        try {
            $asset = $this->assets->findOperation('applicant_evidence', $ownerKey, (string) $stage->operation_id);
        } catch (ManagedAssetException) {
            return null;
        }

        $assetId = $asset?->assetId ?? $stage->managed_asset_id;
        $revisionId = $asset?->revisionId ?? $stage->managed_asset_revision_id;
        if (! is_string($assetId) || ! Str::isUuid($assetId)
            || ! is_string($revisionId) || ! Str::isUuid($revisionId)) {
            return $asset === null && $stage->managed_asset_id === null ? 0 : null;
        }

        try {
            $children = $this->assets->childrenOf($assetId, $revisionId, $ownerKey);
        } catch (ManagedAssetException) {
            return null;
        }

        $destroyed = 0;
        foreach ($children as $child) {
            if (! $this->destroyDraftAssetRevision($draftId, $ownerKey, $child->assetId, $child->revisionId)) {
                return null;
            }
            $destroyed++;
        }
        if (! $this->destroyDraftAssetRevision($draftId, $ownerKey, $assetId, $revisionId)) {
            return null;
        }

        return $destroyed + 1;
    }

    private function destroyDraftAssetRevision(
        string $draftId,
        string $ownerKey,
        string $assetId,
        string $revisionId,
    ): bool {
        try {
            $claimId = $this->assets->claimDestruction(
                $assetId,
                $revisionId,
                $ownerKey,
                $this->expiryDestructionOperationId($draftId, $revisionId),
            );
            $receipt = $this->assets->completeDestruction($claimId);

            return $receipt->state === 'destroyed';
        } catch (ManagedAssetException) {
            return false;
        }
    }

    private function expiryDestructionOperationId(string $draftId, string $revisionId): string
    {
        $hex = substr(hash('sha256', 'nexiam:document-draft-expiry:'.$draftId.':'.$revisionId), 0, 32);
        $hex[12] = '5';
        $hex[16] = dechex((hexdec($hex[16]) & 0x3) | 0x8);

        return substr($hex, 0, 8).'-'.substr($hex, 8, 4).'-'.substr($hex, 12, 4).'-'.substr($hex, 16, 4).'-'.substr($hex, 20, 12);
    }

    /**
     * @return array{asset:ManagedAsset,derivatives:list<ManagedAsset>}
     */
    private function stageManagedAssetWithDerivatives(
        Request $request,
        string $family,
        string $ownerKey,
        string $operationId,
        UploadedFile $file,
    ): array {
        $sessionHash = $this->sessionBindingHash($request);
        $reservationGeneration = DB::transaction(
            fn (): int => $this->reserveSessionUploadGeneration($sessionHash),
        );

        try {
            $deadline = hrtime(true) / 1e9 + (int) config('document_storage.process_timeout_seconds', 30);
            $asset = $this->assets->stage($family, $ownerKey, $operationId, $file, $deadline);
            if ($asset->state !== 'available') {
                throw new ManagedAssetProcessingException('asset_unavailable', 'The document could not pass required processing.');
            }

            return [
                'asset' => $asset,
                'derivatives' => $this->safeDerivatives($asset, $ownerKey, $deadline),
            ];
        } finally {
            $this->releaseSessionUploadGeneration($sessionHash, $reservationGeneration);
        }
    }

    private function reserveSessionUploadGeneration(string $sessionHash): int
    {
        $now = now();
        $applicationKey = (string) config('app.key');
        if ($applicationKey === '') {
            throw new ServiceUnavailableHttpException(null, 'Document upload session protection is unavailable.');
        }
        DB::table('admission_document_session_upload_locks')->insertOrIgnore([
            'session_binding_hash' => $sessionHash,
            'generation' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $lock = DB::table('admission_document_session_upload_locks')
            ->where('session_binding_hash', $sessionHash)
            ->lockForUpdate()
            ->first();
        if ($lock === null) {
            throw new ServiceUnavailableHttpException(null, 'The document session reservation could not be established.');
        }

        $frameworkDirectory = storage_path('framework');
        $lockDirectory = $frameworkDirectory.DIRECTORY_SEPARATOR.'locks'.DIRECTORY_SEPARATOR.'admission-document-streams';
        $lockParentDirectory = dirname($lockDirectory);
        if ((! is_dir($frameworkDirectory) && ! @mkdir($frameworkDirectory, 0700, true) && ! is_dir($frameworkDirectory))
            || is_link($lockParentDirectory)
            || (! is_dir($lockParentDirectory) && ! @mkdir($lockParentDirectory, 0700, true) && ! is_dir($lockParentDirectory))
            || is_link($lockDirectory)
            || (! is_dir($lockDirectory) && ! @mkdir($lockDirectory, 0700, true) && ! is_dir($lockDirectory))) {
            throw new ServiceUnavailableHttpException(null, 'Document upload session protection is unavailable.');
        }
        $realFrameworkDirectory = realpath($frameworkDirectory);
        $realLockDirectory = realpath($lockDirectory);
        if (! is_string($realFrameworkDirectory) || ! is_string($realLockDirectory)
            || ! str_starts_with($realLockDirectory, $realFrameworkDirectory.DIRECTORY_SEPARATOR)) {
            throw new ServiceUnavailableHttpException(null, 'Document upload session protection is unavailable.');
        }

        foreach (range(1, self::MAX_ACTIVE_STREAMS_PER_SESSION) as $slot) {
            $generationField = $slot === 1 ? 'slot_one_generation' : 'slot_two_generation';
            $leaseField = $slot === 1 ? 'slot_one_lease_until' : 'slot_two_lease_until';
            $lease = $lock->{$leaseField};
            if ($lock->{$generationField} !== null && $lease !== null && Carbon::parse((string) $lease)->isFuture()) {
                continue;
            }

            $lockPath = $realLockDirectory.DIRECTORY_SEPARATOR.hash_hmac('sha256', $sessionHash.':'.$slot, $applicationKey).'.lock';
            $lockHandle = @fopen($lockPath, 'c+b');
            if (! is_resource($lockHandle)) {
                throw new ServiceUnavailableHttpException(null, 'Document upload session protection is unavailable.');
            }
            @chmod($lockPath, 0600);
            if (! flock($lockHandle, LOCK_EX | LOCK_NB)) {
                fclose($lockHandle);

                continue;
            }

            $generation = (int) $lock->generation + 1;
            $attributes = [
                'generation' => $generation,
                $generationField => $generation,
                $leaseField => $now->copy()->addSeconds(self::STAGE_RESERVATION_LEASE_SECONDS),
                'updated_at' => $now,
            ];
            try {
                DB::table('admission_document_session_upload_locks')
                    ->where('session_binding_hash', $sessionHash)
                    ->update($attributes);
                $this->heldStreamReservations[$sessionHash.':'.$generation] = new AdmissionDocumentStreamReservation(
                    $sessionHash,
                    $generation,
                    $slot,
                    $lockHandle,
                );
            } catch (\Throwable $exception) {
                flock($lockHandle, LOCK_UN);
                fclose($lockHandle);
                throw $exception;
            }

            return $generation;
        }

        throw new ConflictHttpException('Two document uploads are already processing in this session.');
    }

    private function releaseSessionUploadGeneration(string $sessionHash, int $generation): void
    {
        $reservationKey = $sessionHash.':'.$generation;
        $reservation = $this->heldStreamReservations[$reservationKey] ?? null;
        unset($this->heldStreamReservations[$reservationKey]);
        try {
            foreach (range(1, self::MAX_ACTIVE_STREAMS_PER_SESSION) as $slot) {
                $generationField = $slot === 1 ? 'slot_one_generation' : 'slot_two_generation';
                $leaseField = $slot === 1 ? 'slot_one_lease_until' : 'slot_two_lease_until';
                DB::table('admission_document_session_upload_locks')
                    ->where('session_binding_hash', $sessionHash)
                    ->where($generationField, $generation)
                    ->update([
                        $generationField => null,
                        $leaseField => null,
                        'updated_at' => now(),
                    ]);
            }
        } finally {
            $reservation?->release();
        }
    }

    private function releaseStageStreamReservation(int $stageId, int $generation): void
    {
        $stage = AdmissionDocumentStageReceipt::query()->find($stageId);
        if ($stage === null) {
            return;
        }
        if ((int) $stage->reservation_generation === $generation) {
            $stage->forceFill([
                'stream_active' => false,
                'stream_lease_until' => null,
            ])->save();
        }
        $sessionHash = AdmissionDocumentDraft::query()
            ->whereKey($stage->draft_id)
            ->value('session_binding_hash');
        if (is_string($sessionHash)) {
            $this->releaseSessionUploadGeneration($sessionHash, $generation);
        }

    }

    /**
     * @param  'storage_unavailable'|null  $reason
     * @return array{handle:string,requirement_id:int,expected_policy_revision:int,status:string,reason?:'storage_unavailable'}
     */
    private function stageReceiptResponse(
        AdmissionDocumentStageReceipt $stage,
        ?string $status = null,
        ?string $reason = null,
    ): array {
        $status ??= match ($stage->status) {
            'staged' => 'available',
            'bound' => 'used',
            'staging' => 'processing',
            'expunged' => 'expired',
            default => (string) $stage->status,
        };

        $response = [
            'handle' => (string) $stage->handle,
            'requirement_id' => (int) $stage->intake_requirement_id,
            'expected_policy_revision' => (int) $stage->policy_revision,
            'status' => $status,
        ];

        if ($reason !== null) {
            $response['reason'] = $reason;
        }

        return $response;
    }

    /**
     * @param  'storage_unavailable'|null  $reason
     * @return array{handle:string,requirement_id:int,expected_policy_revision:int,status:string,reason?:'storage_unavailable'}
     */
    private function markStageFailure(
        AdmissionDocumentStageReceipt $stage,
        string $status,
        int $reservationGeneration,
        ?string $reason = null,
    ): array {
        DB::transaction(function () use ($stage, $status, $reservationGeneration): void {
            $locked = AdmissionDocumentStageReceipt::query()
                ->whereKey($stage->getKey())
                ->lockForUpdate()
                ->first();
            if ($locked === null || (int) $locked->reservation_generation !== $reservationGeneration) {
                return;
            }
            $attributes = [
                'stream_active' => false,
                'stream_lease_until' => null,
            ];
            if ($locked->status === 'staging') {
                $attributes['status'] = $status;
                $attributes['is_selected'] = false;
            }
            $locked->forceFill($attributes)->save();
        });
        $this->releaseStageStreamReservation((int) $stage->getKey(), $reservationGeneration);
        $stage->refresh();

        return $this->stageReceiptResponse($stage, reason: $reason);
    }

    private function displayNameForMime(string $mime): string
    {
        return match ($mime) {
            'application/pdf' => 'PDF document',
            'image/jpeg' => 'JPEG image',
            'image/png' => 'PNG image',
            default => 'Document file',
        };
    }

    private function uploadedFileChecksum(UploadedFile $file): string
    {
        $path = $file->getRealPath();
        if (! $file->isValid() || ! is_string($path) || ! is_file($path) || is_link($path)) {
            throw new ManagedAssetUnavailableException('upload_unreadable', 'The uploaded file could not be read.');
        }
        $checksum = hash_file('sha256', $path);
        if (! is_string($checksum)) {
            throw new ManagedAssetUnavailableException('upload_unreadable', 'The uploaded file could not be read.');
        }

        return $checksum;
    }

    private function normalizePlainText(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $normalized = trim(str_replace(["\r\n", "\r"], "\n", $value));

        return $normalized === '' ? null : $normalized;
    }
}
