<?php

namespace App\Admission\Queries;

use App\Admission\Support\AdmissionDocumentWorkflow;
use App\Admission\Support\AdmissionPhotoPurposeNotice;
use App\Admission\Support\ApplicantScope;
use App\Admission\Support\AttemptProgramFacts;
use App\Admission\Support\AttemptRequirementChecklistBoundary;
use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\AdmissionAttemptRequirementSet;
use App\Models\Admission\AdmissionDocumentPhotoPreviewReceipt;
use App\Models\Admission\AdmissionDocumentPhotoSelectionReceipt;
use App\Models\Admission\AdmissionPhotoPurposeAcceptanceReceipt;
use App\Models\Foundation\Institution;
use App\Models\Foundation\IntakeRequirement;
use App\Models\Foundation\IntakeRequirementSamplePreviewDerivative;
use App\Models\Foundation\IntakeRequirementSampleRevision;
use App\Models\User;
use App\Support\Media\DocumentStorageMode;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class AdmissionDocumentSurfaceQuery
{
    public function __construct(private readonly AdmissionDocumentWorkflow $workflow) {}

    /** @return list<array<string, mixed>> */
    public function forAttempt(User $actor, AdmissionAttempt $attempt, bool $staff = false): array
    {
        if (! DocumentStorageMode::enabled()) {
            return [];
        }
        if ($staff) {
            if (! app(AttemptRequirementChecklistBoundary::class)->allows($actor, $attempt, CapabilityCatalog::REGISTRAR_DOCUMENTS_COPY_REVIEW)) {
                return [];
            }
        } else {
            abort_unless(ApplicantScope::attemptBelongsToUser($attempt, $actor), 403);
            if (! app(CapabilityAuthorizer::class)->decideFresh($actor, CapabilityCatalog::APPLICANT_DOCUMENTS_VIEW)->allowed) {
                return [];
            }
        }
        $sets = AdmissionAttemptRequirementSet::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->with('items.intakeRequirement.currentPolicy')
            ->orderByDesc('catalog_version')->orderByDesc('id')->get();
        $mutable = ! AttemptProgramFacts::isClearanceConfirmed($attempt)
            && AttemptProgramFacts::activeStamp($attempt) === null;

        return $sets->flatMap(function ($set) use ($actor, $attempt, $staff, $mutable) {
            return $set->items->map(function ($item) use ($actor, $attempt, $set, $staff, $mutable): array {
                $history = $staff
                    ? $this->workflow->staffHistory($actor, $attempt, (int) $set->getKey(), (int) $item->getKey())
                    : $this->workflow->applicantHistory($actor, $attempt, (int) $set->getKey(), (int) $item->getKey());
                $prefix = $staff ? 'admissions.document-submissions' : 'applicant.document-submissions';
                $revisions = array_map(function (array $revision) use ($attempt, $prefix): array {
                    $parameters = ['attempt' => $attempt->getKey(), 'submission' => $revision['id']];

                    return [
                        ...$revision,
                        'download_url' => route($prefix.'.download', $parameters),
                        'preview_urls' => array_map(fn (int $page): array => [
                            'page' => $page,
                            'url' => route($prefix.'.preview', [...$parameters, 'page' => $page]),
                        ], $revision['previews'] ?? []),
                    ];
                }, $history['history']);
                $currentId = $history['current_submission']['id'] ?? null;
                $current = collect($revisions)->firstWhere('id', $currentId);
                $photoPrefill = ! $staff && $set->is_current
                    ? $this->photoPrefill($attempt, $item, is_array($current) ? $current : null)
                    : null;

                return [
                    'requirement_id' => (int) $item->intake_requirement_id,
                    'requirement_code' => $item->intakeRequirement?->code,
                    'item_id' => (int) $item->getKey(),
                    'set_id' => (int) $set->getKey(),
                    'is_current_set' => (bool) $set->is_current,
                    'set_revision' => (int) $set->catalog_version,
                    'label' => (string) $item->label,
                    'details_plain_text' => $item->intakeRequirement?->details_plain_text,
                    'expected_policy_revision' => $item->intakeRequirement?->currentPolicy?->revision,
                    'expected_attempt_version' => (int) $attempt->version,
                    'can_upload' => ! $staff && $set->is_current
                        && $this->workflow->canUploadToItem($attempt, $item)
                        && app(CapabilityAuthorizer::class)->decideFresh($actor, $current === null
                            ? CapabilityCatalog::APPLICANT_DOCUMENTS_UPLOAD
                            : CapabilityCatalog::APPLICANT_DOCUMENTS_REPLACE)->allowed,
                    'upload_url' => $staff ? null : route('applicant.document-submissions.store', ['attempt' => $attempt->getKey()]),
                    'review_url' => $staff && $set->is_current && $mutable && $current !== null
                        ? route('admissions.document-submissions.review', ['attempt' => $attempt->getKey(), 'submission' => $current['id']])
                        : null,
                    'current_submission' => $current,
                    'photo_prefill' => $photoPrefill,
                    'history' => array_values(array_filter($revisions, fn (array $row): bool => $row['id'] !== $currentId)),
                ];
            });
        })->values()->all();
    }

    /** @param array<string,mixed>|null $current */
    private function photoPrefill(AdmissionAttempt $attempt, object $item, ?array $current): array
    {
        $requirement = $item->intakeRequirement;
        if ($requirement === null || $requirement->code !== 'passport_photos') {
            return [];
        }
        $schemaReady = Schema::hasColumn('intake_requirement_policies', 'include_photo_on_official_form')
            && Schema::hasTable('admission_document_photo_preview_receipts')
            && Schema::hasTable('admission_document_photo_selection_receipts')
            && Schema::hasTable('admission_photo_purpose_acceptance_receipts')
            && Schema::hasColumn('admission_document_photo_preview_receipts', 'purpose_acceptance_receipt_id')
            && Schema::hasColumn('admission_document_photo_preview_receipts', 'purpose_acceptance_fingerprint')
            && Schema::hasColumn('admission_document_photo_selection_receipts', 'purpose_acceptance_receipt_id')
            && Schema::hasColumn('admission_document_photo_selection_receipts', 'purpose_acceptance_fingerprint');
        $policy = $requirement->currentPolicy;
        $policyEnabled = $schemaReady && $requirement->is_active && $policy !== null
            && $policy->is_active && $policy->include_photo_on_official_form
            && (int) $requirement->current_policy_id === (int) $policy->getKey();
        $notice = null;
        if ($policyEnabled) {
            try {
                $currentNotice = app(AdmissionPhotoPurposeNotice::class)->current((int) $attempt->institution_id);
                $notice = [
                    'notice' => $currentNotice['notice'],
                    'purpose_version' => $currentNotice['purpose_version'],
                    'public_policy_id' => (int) $currentNotice['policy']->getKey(),
                    'public_policy_revision_id' => (int) $currentNotice['revision']->getKey(),
                    'public_policy_revision' => (int) $currentNotice['revision']->revision,
                    'public_policy_digest' => $currentNotice['digest'],
                ];
            } catch (ConflictHttpException) {
                $notice = null;
            }
        }
        $currentAcceptance = null;
        if ($notice !== null) {
            $currentAcceptance = AdmissionPhotoPurposeAcceptanceReceipt::query()
                ->where('source_kind', 'attempt')
                ->where('admission_attempt_id', $attempt->getKey())
                ->where('public_policy_id', $notice['public_policy_id'])
                ->where('public_policy_revision_id', $notice['public_policy_revision_id'])
                ->where('public_policy_revision', $notice['public_policy_revision'])
                ->where('public_policy_digest', $notice['public_policy_digest'])
                ->where('photo_purpose_version', $notice['purpose_version'])
                ->latest('id')
                ->first();
        }
        $accepted = $currentAcceptance !== null;
        $selection = $schemaReady ? AdmissionDocumentPhotoSelectionReceipt::query()
            ->where('source_kind', 'attempt')
            ->where('admission_attempt_id', $attempt->getKey())
            ->latest('id')
            ->first() : null;
        $preview = $schemaReady && $selection?->preview_receipt_id !== null
            ? AdmissionDocumentPhotoPreviewReceipt::query()->whereKey($selection->preview_receipt_id)->first()
            : null;
        $hasCurrentPhoto = is_array($current)
            && ($current['status'] ?? null) === 'available'
            && in_array($current['mime'] ?? null, ['image/jpeg', 'image/png'], true);
        $selectionMatches = $selection !== null && $selection->selected
            && $hasCurrentPhoto
            && (int) $selection->submission_revision_id === (int) ($current['id'] ?? 0)
            && (int) $selection->policy_id === (int) ($policy?->getKey() ?? 0)
            && (int) $selection->policy_revision === (int) ($policy?->revision ?? 0)
            && $preview !== null
            && (int) $preview->policy_revision === (int) $selection->policy_revision
            && (int) $preview->purpose_acceptance_receipt_id === (int) $selection->purpose_acceptance_receipt_id
            && hash_equals((string) $preview->purpose_acceptance_fingerprint, (string) $selection->purpose_acceptance_fingerprint)
            && $currentAcceptance !== null
            && (int) $selection->purpose_acceptance_receipt_id === (int) $currentAcceptance->getKey()
            && hash_equals((string) $selection->purpose_acceptance_fingerprint, (string) $currentAcceptance->acceptance_fingerprint)
            && (string) $preview->managed_asset_revision_id === (string) $selection->managed_asset_revision_id
            && hash_equals((string) $preview->source_checksum, (string) $selection->source_checksum);

        return [
            'schema_ready' => $schemaReady,
            'policy_enabled' => $policyEnabled,
            'enabled' => $policyEnabled && $notice !== null,
            'has_current_photo' => $hasCurrentPhoto,
            'accepted' => $accepted,
            'purpose_acceptance_receipt_id' => $currentAcceptance === null ? null : (int) $currentAcceptance->getKey(),
            'selected' => $selectionMatches && $accepted,
            'selection_stale' => (bool) ($selection?->selected) && ! ($selectionMatches && $accepted),
            'notice' => $notice,
            'acceptance_url' => $policyEnabled && $notice !== null ? route('applicant.document-photos.purpose', ['attempt' => $attempt->getKey()]) : null,
            'preview_url' => $policyEnabled && $notice !== null ? route('applicant.document-photos.preview', ['attempt' => $attempt->getKey()]) : null,
            'selection_url' => $schemaReady && $policy !== null ? route('applicant.document-photos.selection', ['attempt' => $attempt->getKey()]) : null,
        ];
    }

    /** @return array<string, mixed>|null */
    public function sample(IntakeRequirement $requirement): ?array
    {
        $policy = $requirement->currentPolicy;
        if ($policy?->sample_revision_id === null) {
            return null;
        }
        $sample = IntakeRequirementSampleRevision::query()
            ->where('intake_requirement_id', $requirement->getKey())
            ->whereKey($policy->sample_revision_id)
            ->first();
        if ($sample === null) {
            return null;
        }
        $parameters = ['requirement' => $requirement->getKey(), 'sample' => $sample->getKey()];
        $pages = IntakeRequirementSamplePreviewDerivative::query()
            ->where('sample_revision_id', $sample->getKey())
            ->orderBy('page')->pluck('page')
            ->map(fn ($page): array => [
                'page' => (int) $page,
                'url' => route('document-requirements.samples.preview', [...$parameters, 'page' => (int) $page]),
            ])->all();

        return [
            'id' => (int) $sample->getKey(),
            'caption' => (string) $sample->caption,
            'preview_url' => $pages[0]['url'] ?? null,
            'preview_urls' => $pages,
            'view_url' => route('document-requirements.samples.show', $parameters),
        ];
    }

    /** @return array<string, mixed> */
    public function currentPublicSample(int $requirementId, int $sampleId): array
    {
        $requirement = IntakeRequirement::query()
            ->where('institution_id', Institution::current()->getKey())
            ->where('is_active', true)
            ->whereKey($requirementId)
            ->with('currentPolicy')
            ->firstOrFail();
        $sample = $this->sample($requirement);
        abort_unless($sample !== null && $sample['id'] === $sampleId, 404);

        return ['label' => $requirement->label, 'sample' => $sample];
    }
}
