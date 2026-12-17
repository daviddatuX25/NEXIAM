<?php

namespace App\Admission\Actions;

use App\Admission\Support\AdmissionDocumentWorkflow;
use App\Admission\Support\AttemptRequirementChecklistBoundary;
use App\Admission\Support\AttemptRequirementDefinitions;
use App\Admission\Support\CommandIdempotency;
use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\AdmissionAttemptRequirementItem;
use App\Models\Admission\AdmissionAttemptRequirementSet;
use App\Models\Admission\AdmissionAttemptRequirementSetTransition;
use App\Models\User;
use App\Support\Media\DocumentStorageMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
class ReconcileAttemptRequirementSet
{
    public function __construct(
        private readonly AttemptRequirementChecklistBoundary $boundary,
        private readonly AttemptRequirementDefinitions $definitions,
        private readonly AdmissionDocumentWorkflow $documents,
        private readonly CommandIdempotency $idempotency,
        private readonly RecordAuditEvent $audit,
    ) {}

    public function handle(AdmissionAttempt $attempt, User $actor, int $expectedVersion, int $previousSetId, string $reason, string $operationId): AdmissionAttemptRequirementSet
    {
        abort_unless(DocumentStorageMode::enabled(), 404);
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > 2000 || ! Str::isUuid($operationId)) {
            throw ValidationException::withMessages(['reason' => 'Provide a review reason and a valid operation identity.']);
        }

        return DB::transaction(function () use ($attempt, $actor, $expectedVersion, $previousSetId, $reason, $operationId): AdmissionAttemptRequirementSet {
            $locked = $this->boundary->lockAttempt((int) $attempt->getKey());
            $actor = $this->boundary->authorizeFresh($actor, $locked, CapabilityCatalog::REGISTRAR_DOCUMENTS_VERIFY);
            $operation = $this->idempotency->claim($actor, 'admission.documents.reconcile', 'attempt:'.$locked->getKey(), [
                'expected_version' => $expectedVersion,
                'previous_set_id' => $previousSetId,
                'reason' => $reason,
            ], $operationId);
            if (isset($operation->payload['receipt_set_id'])) {
                return AdmissionAttemptRequirementSet::query()
                    ->where('admission_attempt_id', $locked->getKey())
                    ->whereKey($operation->payload['receipt_set_id'])->with('items')->firstOrFail();
            }
            if ((int) $locked->version !== $expectedVersion) {
                throw new ConflictHttpException('The application changed. Review its current requirements before reconciling.');
            }
            $this->boundary->assertMutable($locked);
            $previous = AdmissionAttemptRequirementSet::query()
                ->where('admission_attempt_id', $locked->getKey())
                ->orderByDesc('catalog_version')->orderByDesc('id')->lockForUpdate()->firstOrFail();
            if ((int) $previous->getKey() !== $previousSetId) {
                throw new ConflictHttpException('A successor checklist already exists. Reload before reviewing requirements.');
            }
            $track = $this->boundary->currentTrack($locked);
            $requirements = $this->definitions->forAttempt($locked);
            if ($track === null) {
                throw ValidationException::withMessages(['requirements' => 'Resolve the applicant classification before reconciling requirements.']);
            }
            $previous->forceFill(['is_current' => false])->save();
            $set = AdmissionAttemptRequirementSet::query()->create([
                'admission_attempt_id' => $locked->getKey(),
                'applicant_track' => $track,
                'catalog_version' => (int) $previous->catalog_version + 1,
                'is_current' => true,
                'initialized_by_user_id' => $actor->getKey(),
                'initialized_at' => now(),
            ]);
            foreach ($requirements as $requirement) {
                AdmissionAttemptRequirementItem::query()->create([
                    'requirement_set_id' => $set->getKey(),
                    'intake_requirement_id' => $requirement->getKey(),
                    'code' => $requirement->code,
                    'label' => $requirement->label,
                    'item_kind' => $requirement->item_kind,
                    'is_mandatory' => $requirement->is_mandatory,
                    'sort_order' => $requirement->sort_order,
                ]);
            }
            $this->documents->freezeAttemptRequirementItems($locked, $set, $set->items()->get());
            $prior = AdmissionAttemptRequirementSetTransition::query()
                ->where('predecessor_set_id', $previousSetId)->where('status', 'stale')->first();
            AdmissionAttemptRequirementSetTransition::query()->create([
                'admission_attempt_id' => $locked->getKey(),
                'predecessor_set_id' => $previousSetId,
                'successor_set_id' => $set->getKey(),
                'status' => 'reconciled',
                'changed_fact_keys_encrypted' => $prior?->changed_fact_keys_encrypted ?? [],
                'source_attempt_version' => (int) $locked->version,
                'created_by_user_id' => $actor->getKey(),
                'created_at' => now(),
            ]);
            $locked->forceFill(['version' => (int) $locked->version + 1])->save();
            $operation->forceFill(['payload' => [...$operation->payload, 'receipt_set_id' => (int) $set->getKey()]])->save();
            $this->audit->handle('admission.requirement_set_reconciled', [
                'attempt_id' => (int) $locked->getKey(),
                'predecessor_set_id' => $previousSetId,
                'successor_set_id' => (int) $set->getKey(),
                'reason' => $reason,
            ], (string) $actor->getKey());

            return $set->load('items');
        });
    }
}
