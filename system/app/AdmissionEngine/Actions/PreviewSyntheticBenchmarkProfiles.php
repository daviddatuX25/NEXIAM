<?php

namespace App\AdmissionEngine\Actions;

use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftContent;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftProtocol;
use App\AdmissionEngine\Support\SyntheticBenchmarkProfileGenerator;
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

final readonly class PreviewSyntheticBenchmarkProfiles
{
    public function __construct(
        private BenchmarkSuccessorDraftProtocol $protocol,
        private SyntheticBenchmarkProfileGenerator $generator,
    ) {}

    /** @param array<string,mixed> $settings @return array<string,mixed> */
    public function handle(User $actor, Program $program, AcademicCycle $cycle, string $sourceRevisionIdentity, array $settings): array
    {
        if (! config('admission_engine.profile_generation_enabled', false)) {
            throw (new ModelNotFoundException)->setModel(AdmissionBenchmarkRevision::class);
        }
        if (! Str::isUuid($sourceRevisionIdentity) || strtolower($sourceRevisionIdentity) !== $sourceRevisionIdentity) {
            throw new InvalidArgumentException('A canonical source revision identity is required.');
        }
        try {
            return DB::transaction(function () use ($actor, $program, $cycle, $sourceRevisionIdentity, $settings): array {
                $this->protocol->lockTimeout();
                [, $lockedProgram, $lockedCycle] = $this->protocol->freshScope($actor, $program, $cycle);
                $draft = AdmissionBenchmarkDraft::query()
                    ->where('institution_id', $lockedProgram->institution_id)
                    ->where('program_id', $lockedProgram->id)
                    ->where('academic_cycle_id', $lockedCycle->id)
                    ->where('draft_protocol', 'incomplete_successor')
                    ->firstOrFail();
                $history = $this->protocol->verifiedCurrentChain($draft)['revisions'];
                $source = $history->firstWhere('revision_identity', $sourceRevisionIdentity);
                if ($source === null) {
                    throw (new ModelNotFoundException)->setModel(AdmissionBenchmarkRevision::class);
                }
                if (! in_array($source->authoring_version, BenchmarkSuccessorDraftContent::AUTHORING_VERSIONS, true)
                    || $source->digest_version !== 'canonical-json-sha256-v1'
                    || $source->target_definition_identity !== $draft->target_definition_identity
                    || $source->target_definition_identity !== BenchmarkSuccessorDraftProtocol::TARGET_DEFINITION_IDENTITY
                    || ! hash_equals((string) $draft->feature_schema_digest, (string) $source->feature_schema_digest)
                    || ! hash_equals((string) $source->feature_schema_digest, $this->protocol->contentDigest($source->feature_schema_json ?? []))
                    || $source->content_sha256 === null
                    || ! hash_equals((string) $source->content_sha256, $this->protocol->contentDigest($source->content ?? []))) {
                    throw new BenchmarkDraftConflict('source_integrity_failure', 'The selected source revision failed its integrity check.');
                }
                BenchmarkSuccessorDraftContent::validate($source->content ?? [], $source->authoring_version);
                $result = $this->generator->generate($source->content ?? [], $settings, $source->revision_identity, $source->content_sha256);

                return [
                    'status' => 'success',
                    'source' => [
                        'draft_identity' => (string) $draft->draft_identity,
                        'revision_identity' => (string) $source->revision_identity,
                        'version' => (int) $source->version,
                        'content_sha256' => (string) $source->content_sha256,
                        'authoring_version' => (string) $source->authoring_version,
                    ],
                    ...$result,
                ];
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
