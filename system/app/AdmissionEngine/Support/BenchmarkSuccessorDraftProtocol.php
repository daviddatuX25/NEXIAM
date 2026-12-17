<?php

namespace App\AdmissionEngine\Support;

use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\Authorization\CapabilityCatalog;
use App\Authorization\GovernanceAuthorizer;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Department;
use App\Models\Foundation\Program;
use App\Models\User;
use App\Staffing\Support\StaffAuthorityFence;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

final readonly class BenchmarkSuccessorDraftProtocol
{
    public const TARGET_DEFINITION_IDENTITY = 'decimal-target-definition-unresolved-v1';

    public function __construct(
        private StaffAuthorityFence $staffFence,
        private GovernanceAuthorizer $authorization,
    ) {}

    public function databaseWriteConflict(QueryException $exception): ?BenchmarkDraftConflict
    {
        $sqlState = $exception->errorInfo[0] ?? $exception->getCode();
        if (! in_array($sqlState, ['55P03', '40P01'], true)) {
            return null;
        }

        return new BenchmarkDraftConflict(
            'draft_write_conflict',
            'The draft changed while this operation was in progress. Refresh and try again.',
        );
    }

    public function requireOutermostTransaction(): void
    {
        if (DB::transactionLevel() !== 0) {
            throw new RuntimeException('Successor draft commands require an outermost transaction boundary.');
        }
    }

    public function lockTimeout(): void
    {
        $connection = DB::connection();
        if ($connection->getDriverName() === 'pgsql') {
            $connection->statement("SET LOCAL lock_timeout = '250ms'");
        }
    }

    /** @return array{0:User,1:Program,2:AcademicCycle} */
    public function freshScope(
        User $actor,
        Program $program,
        AcademicCycle $cycle,
        string $capability = CapabilityCatalog::ADMISSION_BENCHMARK_DRAFT_EDIT,
        bool $write = true,
    ): array {
        $fenced = $this->staffFence->lock($actor);
        $freshActor = $fenced['actor'];
        $institutionId = $fenced['institution_id'];

        $candidateProgram = Program::query()->find($program->getKey());
        $candidateCycle = AcademicCycle::query()->find($cycle->getKey());
        if ($candidateProgram === null || $candidateCycle === null
            || (int) $candidateProgram->institution_id !== $institutionId
            || (int) $candidateCycle->institution_id !== $institutionId) {
            throw new AuthorizationException('This program or academic cycle is outside your scope.');
        }
        $candidateDepartment = Department::query()->whereKey($candidateProgram->department_id)
            ->where('institution_id', $institutionId)->first();
        if ($candidateDepartment === null || ! $candidateDepartment->is_active) {
            throw new AuthorizationException('This program department is outside your current active scope.');
        }

        $this->authorization->authorize($freshActor, $capability, $candidateProgram, $candidateCycle, $write);

        $lockedCycle = AcademicCycle::query()->whereKey($candidateCycle->getKey())
            ->where('institution_id', $institutionId)->lockForUpdate()->firstOrFail();
        $lockedProgram = Program::query()->whereKey($candidateProgram->getKey())
            ->where('institution_id', $institutionId)->lockForUpdate()->firstOrFail();
        $department = Department::query()->whereKey($lockedProgram->department_id)
            ->where('institution_id', $institutionId)->lockForUpdate()->firstOrFail();
        if (! $department->is_active) {
            throw new AuthorizationException('This program department is outside your current active scope.');
        }
        $this->authorization->authorize($freshActor, $capability, $lockedProgram, $lockedCycle, $write);

        return [$freshActor, $lockedProgram, $lockedCycle];
    }

    public function assertCurrentChain(AdmissionBenchmarkDraft $draft): ?AdmissionBenchmarkRevision
    {
        return $this->verifiedCurrentChain($draft)['current'];
    }

    /**
     * @return array{revisions:Collection<int,AdmissionBenchmarkRevision>,current:?AdmissionBenchmarkRevision}
     */
    public function verifiedCurrentChain(AdmissionBenchmarkDraft $draft): array
    {
        if ($draft->draft_protocol !== 'incomplete_successor'
            || $draft->target_definition_identity !== self::TARGET_DEFINITION_IDENTITY
            || ! hash_equals($this->contentDigest([]), (string) $draft->feature_schema_digest)) {
            throw new BenchmarkDraftConflict(
                'draft_contract_unsupported',
                'The successor draft root uses an unsupported schema or target-definition contract.',
            );
        }
        $revisions = $draft->revisions()->orderBy('version')->get();
        $expectedVersion = 0;
        $previous = null;
        foreach ($revisions as $revision) {
            $expectedVersion++;
            if (! in_array($revision->authoring_version, BenchmarkSuccessorDraftContent::AUTHORING_VERSIONS, true)
                || $revision->digest_version !== 'canonical-json-sha256-v1'
                || $revision->target_definition_identity !== self::TARGET_DEFINITION_IDENTITY
                || ! hash_equals((string) $draft->feature_schema_digest, (string) $revision->feature_schema_digest)
                || ! hash_equals((string) $revision->feature_schema_digest, $this->contentDigest($revision->feature_schema_json ?? []))
                || $revision->content_sha256 === null
                || ! hash_equals((string) $revision->content_sha256, $this->contentDigest($revision->content ?? []))
                || (int) $revision->version !== $expectedVersion
                || (int) ($revision->predecessor_revision_id ?? 0) !== (int) ($previous?->id ?? 0)
                || ($revision->predecessor_sha256 !== $previous?->content_sha256)) {
                throw new BenchmarkDraftConflict(
                    'draft_integrity_failure',
                    'The current draft history failed its revision-chain integrity check.',
                );
            }
            BenchmarkSuccessorDraftContent::validate($revision->content ?? [], $revision->authoring_version);
            $previous = $revision;
        }
        if ((int) $draft->current_version !== $expectedVersion) {
            throw new BenchmarkDraftConflict(
                'draft_integrity_failure',
                'The current draft version does not match its revision history.',
            );
        }

        return ['revisions' => $revisions, 'current' => $previous];
    }

    /**
     * Verify an immutable revision already accepted by a digest-verified published manifest.
     * Publication validates the content; active reads recheck every historical digest and link.
     *
     * @param  array{revision_identity:string,content_sha256:string,version:int}  $pin
     */
    public function verifiedPublishedRevision(
        AdmissionBenchmarkDraft $draft,
        array $pin,
        ?\Illuminate\Support\Collection $freshRevisions = null,
        ?string $freshSnapshotFingerprint = null,
    ): AdmissionBenchmarkRevision {
        $version = (int) ($pin['version'] ?? 0);
        if ($draft->draft_protocol !== 'incomplete_successor'
            || $draft->target_definition_identity !== self::TARGET_DEFINITION_IDENTITY
            || ! hash_equals($this->contentDigest([]), (string) $draft->feature_schema_digest)
            || $version < 1 || (int) $draft->current_version < $version) {
            throw new BenchmarkDraftConflict('published_source_changed', 'The published source draft contract changed.');
        }

        $revisions = $freshRevisions
            ?? $draft->revisions()->where('version', '<=', $version)->orderBy('version')->get();
        $pinnedRevision = $revisions->firstWhere('version', $version);
        if ($pinnedRevision === null) {
            throw new BenchmarkDraftConflict('published_source_changed', 'The published revision history failed its revision-chain integrity check.');
        }

        $cacheKey = $freshSnapshotFingerprint === null
            ? hash('sha256', json_encode([
                'draft' => $draft->getRawOriginal(),
                'revisions' => $revisions->map(static fn (AdmissionBenchmarkRevision $revision): array => $revision->getRawOriginal())->all(),
                'pin' => $pin,
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES))
            : hash('sha256', $freshSnapshotFingerprint."\0".(string) $draft->getKey()."\0".json_encode($pin, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
        $requestCache = once(static fn (): \stdClass => new \stdClass);
        $requestCache->verifiedPublishedChains ??= [];
        if (! isset($requestCache->verifiedPublishedChains[$cacheKey])) {
            $previous = null;
            $expectedVersion = 0;
            foreach ($revisions as $revision) {
                $expectedVersion++;
                if (! in_array($revision->authoring_version, BenchmarkSuccessorDraftContent::AUTHORING_VERSIONS, true)
                    || (int) $revision->draft_id !== (int) $draft->getKey()
                    || $revision->digest_version !== 'canonical-json-sha256-v1'
                    || $revision->target_definition_identity !== self::TARGET_DEFINITION_IDENTITY
                    || ! hash_equals((string) $draft->feature_schema_digest, (string) $revision->feature_schema_digest)
                    || ! hash_equals((string) $revision->feature_schema_digest, $this->contentDigest($revision->feature_schema_json ?? []))
                    || ! hash_equals((string) $revision->content_sha256, $this->contentDigest($revision->content ?? []))
                    || (int) $revision->version !== $expectedVersion
                    || (int) ($revision->predecessor_revision_id ?? 0) !== (int) ($previous?->id ?? 0)
                    || $revision->predecessor_sha256 !== $previous?->content_sha256) {
                    throw new BenchmarkDraftConflict('published_source_changed', 'The published revision history failed its integrity check.');
                }
                $previous = $revision;
            }
            if ($expectedVersion !== $version
                || (string) $pinnedRevision->revision_identity !== ($pin['revision_identity'] ?? null)
                || ! hash_equals((string) $pinnedRevision->content_sha256, (string) ($pin['content_sha256'] ?? ''))
                || ! in_array($pinnedRevision->authoring_version, ['successor-json-v5', 'successor-json-v6'], true)) {
                throw new BenchmarkDraftConflict('published_source_changed', 'The published revision no longer matches its manifest pin.');
            }

            if (count($requestCache->verifiedPublishedChains) >= 128) {
                array_shift($requestCache->verifiedPublishedChains);
            }
            $requestCache->verifiedPublishedChains[$cacheKey] = true;
        }

        return $pinnedRevision;
    }

    /** @param array<string,mixed> $content
     * @return array<string,mixed>
     */
    public function persistedContent(array $content): array
    {
        $encoded = json_encode($content, JSON_THROW_ON_ERROR);
        $decoded = json_decode($encoded, true, 512, JSON_THROW_ON_ERROR);

        return $this->canonicalize($decoded);
    }

    /** @param array<string,mixed> $content */
    public function contentDigest(array $content): string
    {
        $input = json_encode($content, JSON_THROW_ON_ERROR);
        $cacheKey = hash('sha256', $input);
        $requestCache = once(static fn (): \stdClass => new \stdClass);
        $requestCache->contentDigests ??= [];

        if (isset($requestCache->contentDigests[$cacheKey])) {
            return $requestCache->contentDigests[$cacheKey];
        }

        $digest = hash('sha256', json_encode($this->persistedContent($content), JSON_THROW_ON_ERROR));
        if (count($requestCache->contentDigests) >= 64) {
            array_shift($requestCache->contentDigests);
        }
        $requestCache->contentDigests[$cacheKey] = $digest;

        return $digest;
    }

    public function existingDraft(Program $program, AcademicCycle $cycle): AdmissionBenchmarkDraft
    {
        $draft = AdmissionBenchmarkDraft::query()->where('institution_id', $program->institution_id)
            ->where('program_id', $program->id)->where('academic_cycle_id', $cycle->id)->lockForUpdate()->first();
        if ($draft === null) {
            throw new BenchmarkDraftConflict('draft_not_started', 'Start a successor draft before saving changes.');
        }
        if ($draft->draft_protocol !== 'incomplete_successor') {
            throw new RuntimeException('A legacy benchmark draft already occupies this program scope; successor edit is unavailable.');
        }

        return $draft;
    }

    public function obtainDraft(Program $program, AcademicCycle $cycle): AdmissionBenchmarkDraft
    {
        $draft = AdmissionBenchmarkDraft::query()->where('institution_id', $program->institution_id)
            ->where('program_id', $program->id)->where('academic_cycle_id', $cycle->id)->lockForUpdate()->first();
        if ($draft !== null) {
            if ($draft->draft_protocol !== 'incomplete_successor') {
                throw new RuntimeException('A legacy benchmark draft already occupies this program scope; successor edit is unavailable.');
            }

            return $draft;
        }
        if (! $program->is_admission_offered) {
            throw new RuntimeException('A program excluded from the current offering cannot start a new benchmark draft.');
        }
        $emptySchema = [];

        return AdmissionBenchmarkDraft::query()->create([
            'institution_id' => $program->institution_id,
            'program_id' => $program->id,
            'academic_cycle_id' => $cycle->id,
            'base_benchmark_set_id' => null,
            'feature_schema_json' => $emptySchema,
            'feature_schema_digest' => $this->contentDigest($emptySchema),
            'target_definition_identity' => self::TARGET_DEFINITION_IDENTITY,
            'current_version' => 0,
            'draft_protocol' => 'incomplete_successor',
            'draft_identity' => (string) Str::uuid(),
        ]);
    }

    /** @param array<string|int, mixed> $value @return array<string|int, mixed> */
    private function canonicalize(array $value): array
    {
        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $value[$key] = $this->canonicalize($item);
            }
        }
        if (! array_is_list($value)) {
            ksort($value, SORT_STRING);
        }

        return $value;
    }
}
