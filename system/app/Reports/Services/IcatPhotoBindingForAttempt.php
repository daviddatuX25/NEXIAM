<?php

declare(strict_types=1);

namespace App\Reports\Services;

use App\Admission\Support\AdmissionPhotoPurposeNotice;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\AdmissionAttemptRequirementItem;
use App\Models\Admission\AdmissionAttemptRequirementSet;
use App\Models\Admission\AdmissionDocumentPhotoPreviewReceipt;
use App\Models\Admission\AdmissionDocumentPhotoSelectionReceipt;
use App\Models\Admission\AdmissionDocumentSubmissionHead;
use App\Models\Admission\AdmissionDocumentSubmissionRevision;
use App\Models\Admission\AdmissionPhotoPurposeAcceptanceReceipt;
use App\Models\Foundation\IntakeRequirement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class IcatPhotoBindingForAttempt
{
    /**
     * @return array{submission_revision_id:?int,asset_id:?string,asset_revision_id:?string,checksum:?string,submission_policy_id:?int,submission_policy_revision:?int,print_policy_id:?int,print_policy_revision:?int,selected:bool,eligible:bool,eligibility_fingerprint:string,state:string,mime:?string}
     */
    public function resolve(AdmissionAttempt $attempt): array
    {
        if (! $this->schemaReady()) {
            return $this->blankBinding($attempt, 'photo_schema_unavailable');
        }

        $requirement = IntakeRequirement::query()
            ->where('institution_id', $attempt->institution_id)
            ->where('code', 'passport_photos')
            ->with('currentPolicy')
            ->first();
        $policy = $requirement?->currentPolicy;
        $selection = AdmissionDocumentPhotoSelectionReceipt::query()
            ->where('source_kind', 'attempt')
            ->where('admission_attempt_id', $attempt->getKey())
            ->latest('id')
            ->first();
        $selected = $selection !== null && $selection->selected;
        $policyEnabled = $requirement !== null
            && $requirement->is_active
            && $policy !== null
            && $policy->is_active
            && $policy->include_photo_on_official_form
            && (int) $requirement->current_policy_id === (int) $policy->getKey();
        if (! $policyEnabled) {
            return $selected
                ? $this->staleSelectedBinding($attempt, $selection, $requirement, $policy)
                : $this->blankBinding($attempt, 'policy_disabled', $requirement, $policy);
        }

        $currentSet = AdmissionAttemptRequirementSet::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->where('is_current', true)
            ->first();
        $currentItem = $currentSet === null || $requirement === null
            ? null
            : AdmissionAttemptRequirementItem::query()
                ->where('requirement_set_id', $currentSet->getKey())
                ->where('intake_requirement_id', $requirement->getKey())
                ->first();
        $head = $currentItem === null ? null : AdmissionDocumentSubmissionHead::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->where('requirement_set_id', $currentSet->getKey())
            ->where('requirement_item_id', $currentItem->getKey())
            ->first();
        $currentSubmission = $head?->current_revision_id === null
            ? null
            : AdmissionDocumentSubmissionRevision::query()
                ->whereKey($head->current_revision_id)
                ->where('admission_attempt_id', $attempt->getKey())
                ->where('requirement_set_id', $currentSet?->getKey())
                ->where('requirement_item_id', $currentItem?->getKey())
                ->first();
        $sourceSubmission = $selection?->submission_revision_id === null
            ? null
            : AdmissionDocumentSubmissionRevision::query()
                ->whereKey($selection->submission_revision_id)
                ->where('admission_attempt_id', $attempt->getKey())
                ->first();
        $preview = $selection?->preview_receipt_id === null
            ? null
            : AdmissionDocumentPhotoPreviewReceipt::query()
                ->whereKey($selection->preview_receipt_id)
                ->first();
        $sourceIsCurrent = $selected
            && $sourceSubmission !== null
            && $currentSubmission !== null
            && (int) $sourceSubmission->getKey() === (int) $currentSubmission->getKey()
            && $sourceSubmission->state === 'available'
            && in_array($sourceSubmission->mime, ['image/jpeg', 'image/png'], true)
            && $sourceSubmission->managed_asset_id !== null
            && $sourceSubmission->managed_asset_revision_id !== null
            && is_string($sourceSubmission->checksum)
            && (string) $selection->managed_asset_id === (string) $sourceSubmission->managed_asset_id
            && (string) $selection->managed_asset_revision_id === (string) $sourceSubmission->managed_asset_revision_id
            && hash_equals((string) $selection->source_checksum, (string) $sourceSubmission->checksum);
        $policyMatchesSelection = $selected
            && (int) $selection->policy_id === (int) $policy->getKey()
            && (int) $selection->policy_revision === (int) $policy->revision;
        $previewMatchesSource = $selected
            && $preview !== null
            && (int) $preview->admission_attempt_id === (int) $attempt->getKey()
            && (int) $preview->submission_revision_id === (int) $selection->submission_revision_id
            && (int) $preview->policy_id === (int) $selection->policy_id
            && (int) $preview->policy_revision === (int) $selection->policy_revision
            && (string) $preview->managed_asset_id === (string) $selection->managed_asset_id
            && (string) $preview->managed_asset_revision_id === (string) $selection->managed_asset_revision_id
            && (int) $preview->purpose_acceptance_receipt_id === (int) $selection->purpose_acceptance_receipt_id
            && hash_equals((string) $preview->purpose_acceptance_fingerprint, (string) $selection->purpose_acceptance_fingerprint)
            && hash_equals((string) $preview->source_checksum, (string) $selection->source_checksum);
        $purpose = $this->currentPurposeAcceptance($attempt);
        $purposeMatchesSelection = $selected
            && $purpose['eligible']
            && (int) $selection->purpose_acceptance_receipt_id === (int) ($purpose['receipt_id'] ?? 0)
            && is_string($purpose['fingerprint'])
            && hash_equals((string) $selection->purpose_acceptance_fingerprint, $purpose['fingerprint']);
        $readState = $selected
            ? $this->managedPhotoReadState($attempt, $selection, $sourceSubmission, $currentSubmission, $currentSet, $currentItem)
            : ['eligible' => false, 'facts' => []];
        $eligible = $selected && $sourceIsCurrent && $policyMatchesSelection && $previewMatchesSource
            && $purposeMatchesSelection && $readState['eligible'];
        $state = ! $selected ? 'no_selection' : ($eligible ? 'eligible' : 'selected_context_stale');
        $binding = [
            'submission_revision_id' => $selection?->submission_revision_id === null ? null : (int) $selection->submission_revision_id,
            'asset_id' => $selection?->managed_asset_id,
            'asset_revision_id' => $selection?->managed_asset_revision_id,
            'checksum' => $selection?->source_checksum,
            'submission_policy_id' => $sourceSubmission?->policy_id === null ? null : (int) $sourceSubmission->policy_id,
            'submission_policy_revision' => $sourceSubmission?->policy_revision === null ? null : (int) $sourceSubmission->policy_revision,
            'print_policy_id' => (int) $policy->getKey(),
            'print_policy_revision' => (int) $policy->revision,
            'selected' => $selected,
            'eligible' => $eligible,
            'state' => $state,
            'mime' => $sourceSubmission?->mime,
        ];
        $binding['eligibility_fingerprint'] = hash('sha256', json_encode([
            'attempt_id' => (int) $attempt->getKey(),
            'attempt_version' => (int) $attempt->version,
            'requirement_id' => $requirement?->getKey(),
            'print_policy_id' => (int) $policy->getKey(),
            'print_policy_revision' => (int) $policy->revision,
            'current_submission_revision_id' => $currentSubmission?->getKey(),
            'current_submission_checksum' => $currentSubmission?->checksum,
            'selected_source_submission_id' => $sourceSubmission?->getKey(),
            'selection_receipt_id' => $selection?->getKey(),
            'selection_fingerprint' => $selection?->selection_fingerprint,
            'preview_receipt_id' => $preview?->getKey(),
            'preview_checksum' => $preview?->preview_checksum,
            'purpose_acceptance_receipt_id' => $purpose['receipt_id'],
            'purpose_acceptance_fingerprint' => $purpose['fingerprint'],
            'managed_read_state' => $readState['facts'],
            'selected' => $selected,
            'eligible' => $eligible,
            'state' => $state,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        return $binding;
    }

    /** @return array{eligible:bool,facts:array<string,mixed>} */
    private function managedPhotoReadState(
        AdmissionAttempt $attempt,
        AdmissionDocumentPhotoSelectionReceipt $selection,
        ?AdmissionDocumentSubmissionRevision $sourceSubmission,
        ?AdmissionDocumentSubmissionRevision $currentSubmission,
        ?AdmissionAttemptRequirementSet $currentSet,
        ?AdmissionAttemptRequirementItem $currentItem,
    ): array {
        $facts = [];
        $readable = $sourceSubmission !== null
            && $currentSubmission !== null
            && $currentSet !== null
            && $currentItem !== null
            && (int) $sourceSubmission->getKey() === (int) $currentSubmission->getKey();
        $revisionId = (string) ($selection->managed_asset_revision_id ?? '');
        $depth = 0;
        while ($revisionId !== '' && $depth < 32) {
            $revision = DB::table('managed_asset_revisions')->where('revision_id', $revisionId)
                ->first(['revision_id', 'parent_revision_id', 'lifecycle_state']);
            if ($revision === null) {
                $facts[] = ['revision_id' => $revisionId, 'missing' => true];
                $readable = false;
                break;
            }
            $allocationState = DB::table('managed_asset_allocations')->where('revision_id', $revisionId)->value('allocation_state');
            $restrictReadHolds = DB::table('managed_asset_holds')->where('revision_id', $revisionId)
                ->where('hold_state', 'active')->where('hold_mode', 'restrict_read')->count();
            $facts[] = [
                'revision_id' => $revisionId,
                'lifecycle_state' => (string) $revision->lifecycle_state,
                'allocation_state' => is_string($allocationState) ? $allocationState : null,
                'restrict_read_holds' => (int) $restrictReadHolds,
            ];
            if (($depth === 0 && ($revision->lifecycle_state !== 'available' || $allocationState !== 'present')) || $restrictReadHolds > 0) {
                $readable = false;
            }
            $revisionId = (string) ($revision->parent_revision_id ?? '');
            $depth++;
        }
        if ($revisionId !== '') {
            $readable = false;
            $facts[] = ['lineage_depth_limit_reached' => true];
        }
        $hasActiveReference = $sourceSubmission !== null && $currentSet !== null && $currentItem !== null
            && DB::table('managed_asset_references')
                ->where('revision_id', $selection->managed_asset_revision_id)
                ->where('owner_key', 'admission-attempt:'.(int) $attempt->getKey().':item:'.(int) $currentItem->getKey())
                ->where('reference_type', 'admission_document_submission')
                ->where('reference_key', 'submission:'.(int) $sourceSubmission->getKey())
                ->where('reference_state', 'active')->exists();
        $facts['active_submission_reference'] = $hasActiveReference;

        return ['eligible' => $readable && $hasActiveReference, 'facts' => $facts];
    }

    /** @return array{eligible:bool,receipt_id:?int,fingerprint:?string} */
    private function currentPurposeAcceptance(AdmissionAttempt $attempt): array
    {
        try {
            $notice = app(AdmissionPhotoPurposeNotice::class)->current((int) $attempt->institution_id);
            $acceptance = AdmissionPhotoPurposeAcceptanceReceipt::query()
                ->where('source_kind', 'attempt')
                ->where('admission_attempt_id', $attempt->getKey())
                ->where('public_policy_id', $notice['policy']->getKey())
                ->where('public_policy_revision_id', $notice['revision']->getKey())
                ->where('public_policy_revision', $notice['revision']->revision)
                ->where('public_policy_digest', $notice['digest'])
                ->where('photo_purpose_version', $notice['purpose_version'])
                ->latest('id')->first();

            return [
                'eligible' => $acceptance !== null,
                'receipt_id' => $acceptance === null ? null : (int) $acceptance->getKey(),
                'fingerprint' => $acceptance?->acceptance_fingerprint,
            ];
        } catch (ConflictHttpException) {
            return ['eligible' => false, 'receipt_id' => null, 'fingerprint' => null];
        }
    }

    private function schemaReady(): bool
    {
        return Schema::hasColumn('intake_requirement_policies', 'include_photo_on_official_form')
            && Schema::hasTable('admission_document_photo_preview_receipts')
            && Schema::hasTable('admission_document_photo_selection_receipts')
            && Schema::hasTable('admission_photo_purpose_acceptance_receipts')
            && Schema::hasColumn('admission_document_photo_preview_receipts', 'purpose_acceptance_receipt_id')
            && Schema::hasColumn('admission_document_photo_preview_receipts', 'purpose_acceptance_fingerprint')
            && Schema::hasColumn('admission_document_photo_selection_receipts', 'purpose_acceptance_receipt_id')
            && Schema::hasColumn('admission_document_photo_selection_receipts', 'purpose_acceptance_fingerprint')
            && Schema::hasTable('managed_asset_revisions')
            && Schema::hasTable('managed_asset_allocations')
            && Schema::hasTable('managed_asset_references')
            && Schema::hasTable('managed_asset_holds');
    }

    /**
     * Keep an explicit stale selection visible to print preflight instead of disguising it as a blank form.
     *
     * @return array{submission_revision_id:?int,asset_id:?string,asset_revision_id:?string,checksum:?string,submission_policy_id:?int,submission_policy_revision:?int,print_policy_id:?int,print_policy_revision:?int,selected:bool,eligible:bool,eligibility_fingerprint:string,state:string,mime:?string}
     */
    private function staleSelectedBinding(
        AdmissionAttempt $attempt,
        AdmissionDocumentPhotoSelectionReceipt $selection,
        ?IntakeRequirement $requirement,
        mixed $policy,
    ): array {
        $source = $selection->submission_revision_id === null
            ? null
            : AdmissionDocumentSubmissionRevision::query()->whereKey($selection->submission_revision_id)->first();
        $binding = $this->blankBinding($attempt, 'selected_context_stale', $requirement, $policy);
        $binding['submission_revision_id'] = $selection->submission_revision_id === null ? null : (int) $selection->submission_revision_id;
        $binding['asset_id'] = $selection->managed_asset_id;
        $binding['asset_revision_id'] = $selection->managed_asset_revision_id;
        $binding['checksum'] = $selection->source_checksum;
        $binding['submission_policy_id'] = $source?->policy_id === null ? null : (int) $source->policy_id;
        $binding['submission_policy_revision'] = $source?->policy_revision === null ? null : (int) $source->policy_revision;
        $binding['selected'] = true;
        $binding['eligibility_fingerprint'] = hash('sha256', json_encode([
            'attempt_id' => (int) $attempt->getKey(),
            'attempt_version' => (int) $attempt->version,
            'selection_receipt_id' => (int) $selection->getKey(),
            'selection_fingerprint' => $selection->selection_fingerprint,
            'state' => 'selected_context_stale',
        ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $binding['state'] = 'selected_context_stale';
        $binding['mime'] = $source?->mime;

        return $binding;
    }

    /** @return array{submission_revision_id:?int,asset_id:?string,asset_revision_id:?string,checksum:?string,submission_policy_id:?int,submission_policy_revision:?int,print_policy_id:?int,print_policy_revision:?int,selected:bool,eligible:bool,eligibility_fingerprint:string,state:string,mime:?string} */
    private function blankBinding(AdmissionAttempt $attempt, string $state, ?IntakeRequirement $requirement = null, mixed $policy = null): array
    {
        $fingerprint = hash('sha256', json_encode([
            'attempt_id' => (int) $attempt->getKey(),
            'attempt_version' => (int) $attempt->version,
            'requirement_id' => $requirement?->getKey(),
            'print_policy_id' => $policy?->getKey(),
            'print_policy_revision' => $policy?->revision,
            'state' => $state,
        ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        return [
            'submission_revision_id' => null,
            'asset_id' => null,
            'asset_revision_id' => null,
            'checksum' => null,
            'submission_policy_id' => null,
            'submission_policy_revision' => null,
            'print_policy_id' => $policy?->getKey() === null ? null : (int) $policy->getKey(),
            'print_policy_revision' => $policy?->revision === null ? null : (int) $policy->revision,
            'selected' => false,
            'eligible' => false,
            'eligibility_fingerprint' => $fingerprint,
            'state' => $state,
            'mime' => null,
        ];
    }
}
