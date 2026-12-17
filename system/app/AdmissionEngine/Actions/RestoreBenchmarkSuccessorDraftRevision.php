<?php

namespace App\AdmissionEngine\Actions;

use App\Admission\Support\CommandIdempotency;
use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftContent;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftProtocol;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final readonly class RestoreBenchmarkSuccessorDraftRevision
{
    public function __construct(
        private BenchmarkSuccessorDraftProtocol $protocol,
        private CommandIdempotency $idempotency,
        private RecordAuditEvent $audit,
    ) {}

    public function handle(User $actor, Program $program, AcademicCycle $cycle, string $draftIdentity, string $sourceRevisionIdentity, int $expectedVersion, string $reason, string $idempotencyKey): AdmissionBenchmarkRevision
    {
        $reason = trim($reason);
        if (! Str::isUuid($draftIdentity) || ! Str::isUuid($sourceRevisionIdentity) || $expectedVersion < 1 || $reason === '' || mb_strlen($reason) > 500 || $idempotencyKey === '' || mb_strlen($idempotencyKey) > 128) {
            throw new InvalidArgumentException('Restore requires draft and revision identities, current version, reason, and idempotency key.');
        }
        $this->protocol->requireOutermostTransaction();

        try {
            return DB::transaction(function () use ($actor, $program, $cycle, $draftIdentity, $sourceRevisionIdentity, $expectedVersion, $reason, $idempotencyKey): AdmissionBenchmarkRevision {
                $this->protocol->lockTimeout();
                [$freshActor, $lockedProgram, $lockedCycle] = $this->protocol->freshScope($actor, $program, $cycle);
                $draft = AdmissionBenchmarkDraft::query()->where('draft_identity', $draftIdentity)
                    ->where('institution_id', $lockedProgram->institution_id)->where('program_id', $lockedProgram->id)
                    ->where('academic_cycle_id', $lockedCycle->id)->lockForUpdate()->firstOrFail();
                if ($draft->draft_protocol !== 'incomplete_successor') {
                    throw new BenchmarkDraftConflict('draft_protocol_changed', 'This draft uses a different version protocol.');
                }
                $history = $this->protocol->verifiedCurrentChain($draft);
                $source = $history['revisions']->firstWhere('revision_identity', $sourceRevisionIdentity);
                if ($source === null) {
                    throw (new ModelNotFoundException)->setModel(AdmissionBenchmarkRevision::class);
                }
                $draftIdentity = (string) $draft->draft_identity;
                $sourceRevisionIdentity = (string) $source->revision_identity;
                if (! in_array($source->authoring_version, BenchmarkSuccessorDraftContent::AUTHORING_VERSIONS, true)
                    || $source->target_definition_identity !== BenchmarkSuccessorDraftProtocol::TARGET_DEFINITION_IDENTITY
                    || ! hash_equals((string) $draft->feature_schema_digest, (string) $source->feature_schema_digest)
                    || ! hash_equals((string) $source->feature_schema_digest, $this->protocol->contentDigest($source->feature_schema_json ?? []))
                    || $source->content_sha256 === null
                    || ! hash_equals((string) $source->content_sha256, $this->protocol->contentDigest($source->content ?? []))) {
                    throw new BenchmarkDraftConflict('source_integrity_failure', 'The selected historical revision uses an unsupported contract or failed its integrity check.');
                }
                BenchmarkSuccessorDraftContent::validate($source->content ?? [], $source->authoring_version);
                $current = $history['current'];
                $payload = [
                    'draft_identity' => $draftIdentity,
                    'source_revision_identity' => $sourceRevisionIdentity,
                    'expected_version' => $expectedVersion,
                    'reason' => $reason,
                    'feature_schema_digest' => $draft->feature_schema_digest,
                    'target_definition_identity' => $draft->target_definition_identity,
                    'authoring_version' => $source->authoring_version,
                    'digest_version' => $source->digest_version,
                    'source_content_sha256' => $source->content_sha256,
                ];
                $operation = $this->idempotency->claim($freshActor, 'benchmark.successor.draft.restore', $draftIdentity, $payload, $idempotencyKey);
                if (isset($operation->payload['revision_identity'])) {
                    return AdmissionBenchmarkRevision::query()->where('draft_id', $draft->id)->where('revision_identity', $operation->payload['revision_identity'])->firstOrFail();
                }
                if ((int) $draft->current_version !== $expectedVersion) {
                    throw new BenchmarkDraftConflict('draft_version_changed', 'A newer draft revision exists; review history before restoring.');
                }
                if (($current?->authoring_version ?? 'successor-json-v1') !== $source->authoring_version) {
                    throw new BenchmarkDraftConflict('draft_authoring_version_conflict', 'Restore cannot change the draft authoring version.');
                }
                $version = $expectedVersion + 1;
                $revision = AdmissionBenchmarkRevision::query()->create([
                    'revision_identity' => (string) Str::uuid(),
                    'draft_id' => $draft->id,
                    'version' => $version,
                    'actor_id' => $freshActor->id,
                    'old_content' => $current?->content,
                    'content' => $this->protocol->persistedContent($source->content ?? []),
                    'feature_schema_json' => $source->feature_schema_json,
                    'base_benchmark_set_id' => $source->base_benchmark_set_id,
                    'feature_schema_digest' => $source->feature_schema_digest,
                    'target_definition_identity' => $source->target_definition_identity,
                    'authoring_version' => $source->authoring_version,
                    'digest_version' => $source->digest_version,
                    'content_sha256' => $source->content_sha256,
                    'predecessor_sha256' => $current?->content_sha256,
                    'reason' => $reason,
                    'predecessor_revision_id' => $current?->id,
                    'restored_from_revision_id' => $source->id,
                    'command_receipt' => (string) $operation->id,
                ]);
                $draft->forceFill(['current_version' => $version])->save();
                $operation->forceFill(['payload' => [...$operation->payload, 'revision_identity' => $revision->revision_identity]])->save();
                $this->audit->handle('admission_benchmark.successor.draft.restored', ['draft_identity' => $draftIdentity, 'revision_identity' => $revision->revision_identity, 'source_revision_identity' => $sourceRevisionIdentity, 'version' => $version, 'reason' => $reason], (string) $freshActor->id);

                return $revision;
            });
        } catch (QueryException $exception) {
            $conflict = $this->protocol->databaseWriteConflict($exception);
            if ($conflict !== null) {
                throw $conflict;
            }

            throw $exception;
        }
    }
}
