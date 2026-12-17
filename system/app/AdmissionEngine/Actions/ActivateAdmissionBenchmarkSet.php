<?php

namespace App\AdmissionEngine\Actions;

use App\Admission\Support\CommandIdempotency;
use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftContent;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftProtocol;
use App\AdmissionEngine\Support\BenchmarkSuccessorSourceFingerprint;
use App\AdmissionEngine\Support\ProductionDemoSuccessorPackage;
use App\Authorization\CapabilityCatalog;
use App\Authorization\GovernanceAuthorizer;
use App\Foundation\Actions\RecordAuditEvent;
use App\Foundation\Support\TagudinUndergraduateCatalog;
use App\Models\Admission\AdmissionBenchmarkActivation;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Admission\AdmissionBenchmarkSet;
use App\Models\Admission\ProductionDemoBenchmarkOrigin;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Program;
use App\Models\User;
use App\Staffing\Support\StaffAuthorityFence;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

final readonly class ActivateAdmissionBenchmarkSet
{
    private const SUCCESSOR_PROGRAM_CODES = ['BSEd', 'BSEd-Eng', 'BSEd-Math', 'BEEd', 'BPEd', 'BSBA', 'BSEntrep', 'BPA', 'BSIT', 'BSMath', 'BA-EL', 'BA-Psych', 'BASS'];

    public function __construct(
        private RecordAuditEvent $recordAuditEvent,
        private GovernanceAuthorizer $authorization,
        private CommandIdempotency $idempotency,
        private TagudinUndergraduateCatalog $catalog,
        private StaffAuthorityFence $authorityFence,
        private BenchmarkSuccessorDraftProtocol $successorDraftProtocol,
        private BenchmarkSuccessorSourceFingerprint $sourceFingerprint,
        private ProductionDemoSuccessorPackage $packageContract,
    ) {}

    public function handle(
        AcademicCycle $cycle,
        AdmissionBenchmarkSet $benchmarkSet,
        BenchmarkExecutionContext $context,
        ?int $expectedCurrentActivationId,
        string $expectedContentSha256,
        string $idempotencyKey,
    ): AdmissionBenchmarkActivation {
        $set = AdmissionBenchmarkSet::query()->with('exemplars.program')->findOrFail($benchmarkSet->id);
        $institution = $set->institution_id;
        if (($set->publication_manifest_json['protocol'] ?? null) === 'successor-cmi-v1' && $context->trusted) {
            throw new InvalidArgumentException('Successor benchmark activation requires current human capability authorization.');
        }
        if ($context->trusted) {
            if ($context->institutionId !== (int) $institution) {
                throw new InvalidArgumentException('Trusted benchmark context scope does not match the set institution.');
            }
        } else {
            $this->authorizeGuidance($context->actor, $cycle, $set);
        }

        if ($idempotencyKey === '' || mb_strlen($idempotencyKey) > 128 || ! preg_match('/^[a-f0-9]{64}$/', $expectedContentSha256)) {
            throw new InvalidArgumentException('Activation requires an exact content digest and idempotency key.');
        }
        $request = ['cycle_id' => $cycle->id, 'set_id' => $set->id, 'content_sha256' => $expectedContentSha256, 'expected_activation_id' => $expectedCurrentActivationId];
        $namespacedKey = ($context->actor?->id ?? 'trusted-'.$context->purpose).':benchmark.activate:'.$institution.':'.$idempotencyKey;
        $requestHash = hash('sha256', json_encode($request, JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($cycle, $benchmarkSet, $context, $expectedCurrentActivationId, $expectedContentSha256, $idempotencyKey, $namespacedKey, $requestHash, $request, $institution): AdmissionBenchmarkActivation {
            $institutionId = (int) $institution;
            $freshActor = $context->actor;
            if ($context->trusted) {
                if ($context->institutionId !== $institutionId || (int) $cycle->institution_id !== $institutionId) {
                    throw new InvalidArgumentException('Trusted benchmark context scope does not match the cycle and set.');
                }
                Institution::query()->whereKey($institutionId)->lockForUpdate()->firstOrFail();
            } else {
                Institution::query()->whereKey($institutionId)->lockForUpdate()->firstOrFail();
                $requestedActor = $context->actor ?? throw new InvalidArgumentException('Human benchmark activation requires an authenticated actor context.');
                $fenced = $this->authorityFence->lock($requestedActor);
                $freshActor = $fenced['actor'];
                if ($fenced['institution_id'] !== $institutionId || (int) $cycle->institution_id !== $institutionId) {
                    throw new AuthorizationException('Benchmark set or cycle is outside the actor institution.');
                }
            }
            $lockedCycle = AcademicCycle::query()->whereKey($cycle->id)->lockForUpdate()->firstOrFail();
            $set = AdmissionBenchmarkSet::query()->whereKey($benchmarkSet->id)->lockForUpdate()->firstOrFail();
            if ((int) $set->institution_id !== $institutionId
                || (int) $set->institution_id !== (int) $lockedCycle->institution_id
                || $set->status !== 'published') {
                throw new InvalidArgumentException('Only a published benchmark set for the cycle institution can be activated.');
            }
            if ($context->trusted) {
                if ($context->institutionId !== (int) $set->institution_id) {
                    throw new InvalidArgumentException('Trusted benchmark context scope does not match the set institution.');
                }
            } else {
                $this->authorizeGuidance($freshActor, $lockedCycle, $set);
            }

            if (! hash_equals((string) $set->content_sha256, $expectedContentSha256)
                || ! hash_equals((string) $set->schema_sha256, $set->computedSchemaDigest())
                || ! $this->contentIsIntact($set)) {
                throw new RuntimeException('Published benchmark content or schema digest does not match its immutable stored content.');
            }

            $existing = AdmissionBenchmarkActivation::query()->where('idempotency_key', $namespacedKey)->first();
            if ($existing !== null) {
                if (! hash_equals((string) $existing->idempotency_payload_sha256, $requestHash)) {
                    throw new RuntimeException('Activation idempotency key was reused with a different request payload.');
                }

                return $existing;
            }

            $active = AdmissionBenchmarkActivation::query()
                ->where('academic_cycle_id', $lockedCycle->id)
                ->whereNull('superseded_at')
                ->lockForUpdate()
                ->get();
            $currentId = $active->sortByDesc('sequence')->first()?->id;
            if ($currentId !== $expectedCurrentActivationId) {
                throw new RuntimeException('Current benchmark activation changed; refresh before activating.');
            }
            $currentBaseId = $active->sortByDesc('sequence')->first()?->benchmark_set_id;
            $isSuccessor = ($set->publication_manifest_json['protocol'] ?? null) === 'successor-cmi-v1';
            if ($isSuccessor) {
                if ($currentBaseId === null) {
                    if ($set->predecessor_id !== null || AdmissionBenchmarkActivation::query()->where('academic_cycle_id', $lockedCycle->id)->exists()) {
                        throw new RuntimeException('Initial successor activation requires a null predecessor and empty activation history.');
                    }
                    $this->authorizeProgramIds($freshActor, $lockedCycle, $this->programIds($set));
                } else {
                    if ((int) $currentBaseId === (int) $set->id) {
                        throw new RuntimeException('The reviewed successor is already active.');
                    }
                    if ((int) $set->predecessor_id !== (int) $currentBaseId) {
                        throw new RuntimeException('Published successor was reviewed against a different active base.');
                    }
                    $latestBase = AdmissionBenchmarkSet::query()->whereKey($currentBaseId)->lockForUpdate()->firstOrFail();
                    $legacyBridge = $set->publication_manifest_json['legacy_bridge'] ?? null;
                    if ($legacyBridge !== null) {
                        $this->assertLegacyBridgeActivation($latestBase, $set, $lockedCycle, (int) $currentId, $legacyBridge);
                        $this->authorizeProgramIds($freshActor, $lockedCycle, $this->programIds($set));
                    } else {
                        $this->authorizeProgramIds($freshActor, $lockedCycle, $this->deltaEligibleProgramIds($latestBase, $set));
                    }
                }
            } else {
                if ($currentBaseId !== null
                    && (int) $currentBaseId !== (int) $set->id
                    && $set->publication_manifest_json === null
                    && ! $context->trusted) {
                    throw new RuntimeException('A benchmark successor must carry a reviewed publication manifest.');
                }
                if ($set->publication_manifest_json !== null && $currentBaseId === null) {
                    throw new RuntimeException('A reviewed successor cannot activate without its current predecessor activation.');
                }
                if ($set->publication_manifest_json !== null
                    && $currentBaseId !== null
                    && (int) $currentBaseId !== (int) $set->id
                    && (int) $set->predecessor_id !== (int) $currentBaseId) {
                    throw new RuntimeException('Published benchmark was reviewed against a different active base; create a successor from the latest activation.');
                }
                if ($set->publication_manifest_json !== null && (int) $currentBaseId === (int) $set->id) {
                    throw new RuntimeException('The reviewed benchmark is already active; there is no changed program delta to activate.');
                }
                if ($set->publication_manifest_json !== null) {
                    $latestBase = AdmissionBenchmarkSet::query()->findOrFail($currentBaseId);
                    $this->authorizeProgramIds($freshActor, $lockedCycle, $this->deltaEligibleProgramIds($latestBase, $set));
                }
                if ($currentBaseId === null && $set->publication_manifest_json === null && ! $context->trusted) {
                    $this->authorizeProgramIds($freshActor, $lockedCycle, $this->programIds($set));
                }
            }
            foreach ($active as $previous) {
                $previous->forceFill(['superseded_at' => now()])->save();
            }
            $sequence = (int) AdmissionBenchmarkActivation::query()->where('academic_cycle_id', $lockedCycle->id)->max('sequence') + 1;
            $activation = AdmissionBenchmarkActivation::query()->create([
                'institution_id' => $lockedCycle->institution_id,
                'academic_cycle_id' => $lockedCycle->id,
                'benchmark_set_id' => $set->id,
                'sequence' => $sequence,
                'activated_by_user_id' => $freshActor?->id,
                'idempotency_key' => $namespacedKey,
                'idempotency_payload_sha256' => $requestHash,
                'expected_current_activation_id' => $expectedCurrentActivationId,
                'activated_at' => now(),
            ]);
            if ($freshActor !== null) {
                $operation = $this->idempotency->claim($freshActor, 'benchmark.activate', (string) $lockedCycle->id, $request, $idempotencyKey);
                $operation->forceFill(['payload' => [...$operation->payload, 'activation_id' => $activation->id]])->save();
            }
            $this->recordAuditEvent->handle('admission_benchmark.activated', [
                'activation_id' => $activation->id,
                'benchmark_set_id' => $set->id,
                'academic_cycle_id' => $lockedCycle->id,
                'expected_current_activation_id' => $expectedCurrentActivationId,
                'sequence' => $sequence,
                'idempotency_key' => $namespacedKey,
                ...(isset($set->publication_manifest_json['legacy_bridge']) ? ['legacy_bridge' => $set->publication_manifest_json['legacy_bridge']] : []),
            ], (string) ($freshActor?->id ?? 'trusted:'.$context->purpose));

            return $activation;
        });
    }

    private function authorizeGuidance(?User $actor, AcademicCycle $cycle, AdmissionBenchmarkSet $set): void
    {
        if ($actor === null) {
            throw new InvalidArgumentException('Human benchmark activation requires an authenticated actor context.');
        }

        if (($set->publication_manifest_json['protocol'] ?? null) === 'successor-cmi-v1') {
            $pins = $this->successorPins($set, (int) $cycle->id);
            if (array_key_exists('legacy_bridge', $set->publication_manifest_json)) {
                $this->authorizeProgramIds($actor, $cycle, array_map('intval', array_keys($pins)));

                return;
            }
            if ($set->predecessor_id === null) {
                $this->authorizeProgramIds($actor, $cycle, array_map('intval', array_keys($pins)));

                return;
            }
            $base = AdmissionBenchmarkSet::query()->whereKey($set->predecessor_id)
                ->where('institution_id', $set->institution_id)->firstOrFail();
            $this->authorizeProgramIds($actor, $cycle, $this->successorDeltaProgramIds($base, $set));

            return;
        }
        if (is_array($set->publication_manifest_json)) {
            if ($set->predecessor_id === null) {
                throw new InvalidArgumentException('Reviewed benchmark publication has no pinned predecessor.');
            }
            $base = AdmissionBenchmarkSet::query()
                ->whereKey($set->predecessor_id)
                ->where('institution_id', $set->institution_id)
                ->firstOrFail();
            $actualDelta = $this->actualDeltaProgramIds($base, $set);
            $this->assertManifestMatchesDelta($base, $set, $actualDelta);
            $this->authorizeProgramIds($actor, $cycle, $actualDelta);

            return;
        }

        $this->authorizeProgramIds($actor, $cycle, $this->programIds($set));
    }

    /**
     * Recomputes program-level content changes from stored exemplar values, independent of manifest claims.
     *
     * @return list<int>
     */
    public function actualDeltaProgramIds(AdmissionBenchmarkSet $base, AdmissionBenchmarkSet $candidate): array
    {
        if (($base->publication_manifest_json['protocol'] ?? null) === 'successor-cmi-v1'
            && ($candidate->publication_manifest_json['protocol'] ?? null) === 'successor-cmi-v1') {
            return $this->successorDeltaProgramIds($base, $candidate);
        }

        $before = $this->programContentDigests($base);
        $after = $this->programContentDigests($candidate);
        $programIds = array_values(array_unique([...array_keys($before), ...array_keys($after)]));
        sort($programIds);

        return array_values(array_filter(
            $programIds,
            static fn (int $programId): bool => ! isset($before[$programId])
                || ! isset($after[$programId])
                || ! hash_equals($before[$programId], $after[$programId]),
        ));
    }

    /**
     * Returns the exact current delta's program IDs only when the immutable publication manifest matches it.
     *
     * @return list<int>
     */
    public function deltaEligibleProgramIds(AdmissionBenchmarkSet $currentBase, AdmissionBenchmarkSet $candidate): array
    {
        if (($candidate->publication_manifest_json['protocol'] ?? null) === 'successor-cmi-v1') {
            if ((int) $candidate->predecessor_id !== (int) $currentBase->id) {
                throw new RuntimeException('Successor set is not pinned to the current active base.');
            }

            return $this->successorDeltaProgramIds($currentBase, $candidate);
        }
        if ((int) $candidate->predecessor_id !== (int) $currentBase->id
            || ! is_array($candidate->publication_manifest_json)) {
            throw new RuntimeException('Published benchmark is not a reviewed successor of the supplied active base.');
        }

        $actualDelta = $this->actualDeltaProgramIds($currentBase, $candidate);
        $this->assertManifestMatchesDelta($currentBase, $candidate, $actualDelta);

        return $actualDelta;
    }

    /** @param list<int> $programIds */
    private function authorizeProgramIds(?User $actor, AcademicCycle $cycle, array $programIds): void
    {
        if ($actor === null) {
            throw new InvalidArgumentException('Human benchmark activation requires an authenticated actor context.');
        }
        if ($programIds === []) {
            throw new InvalidArgumentException('Benchmark activation has no changed program scope.');
        }
        foreach ($programIds as $programId) {
            $program = Program::query()->find($programId);
            if ($program === null) {
                throw new InvalidArgumentException('A changed benchmark program no longer exists for authorization.');
            }
            $this->authorization->authorize($actor, CapabilityCatalog::ADMISSION_BENCHMARK_ACTIVATE, $program, $cycle, true);
        }
    }

    /**
     * @param  list<int>  $actualDelta
     */
    private function assertManifestMatchesDelta(AdmissionBenchmarkSet $base, AdmissionBenchmarkSet $candidate, array $actualDelta): void
    {
        $manifest = $candidate->publication_manifest_json;
        if (! is_array($manifest)) {
            throw new RuntimeException('Reviewed benchmark successor has no immutable publication manifest.');
        }
        $retiredPrograms = $manifest['retired_programs'] ?? [];
        unset($manifest['retired_programs']);
        if (! is_array($retiredPrograms) || ! array_is_list($retiredPrograms)) {
            throw new RuntimeException('Retired-program manifest must be an explicit provenance list.');
        }

        $actualCandidateIds = $this->programIds($candidate);
        $manifestProgramIds = array_map('intval', array_keys($manifest));
        sort($manifestProgramIds);
        if ($manifestProgramIds !== $actualCandidateIds) {
            throw new RuntimeException('Publication manifest coverage does not exactly match the published program set.');
        }

        $declaredChangedIds = [];
        foreach ($manifest as $programId => $entry) {
            $programId = (int) $programId;
            if (! is_array($entry)
                || (int) ($entry['source_set_id'] ?? 0) !== (int) $base->id
                || ! hash_equals((string) $base->content_sha256, (string) ($entry['source_content_sha256'] ?? ''))) {
                throw new RuntimeException('Publication manifest source identity does not match the latest active base.');
            }
            if (array_key_exists('revision_id', $entry)) {
                if (! isset($entry['revision_version']) || (int) $entry['revision_id'] < 1 || (int) $entry['revision_version'] < 1) {
                    throw new RuntimeException('Changed-program manifest entry has no exact revision identity.');
                }
                $declaredChangedIds[] = $programId;
            }
        }

        $baseIds = $this->programIds($base);
        $removedIds = array_values(array_diff($baseIds, $actualCandidateIds));
        $retirementIds = [];
        $retiredCodes = $this->catalog->retiredCodes();
        $provenance = $this->catalog->retirementProvenance();
        foreach ($retiredPrograms as $retirement) {
            if (! is_array($retirement)
                || array_diff(array_keys($retirement), ['program_id', 'code', 'source_set_id', 'source_content_sha256', 'provenance']) !== []
                || array_diff(['program_id', 'code', 'source_set_id', 'source_content_sha256', 'provenance'], array_keys($retirement)) !== []) {
                throw new RuntimeException('Retired-program manifest entry has an unsupported shape.');
            }
            $programId = (int) $retirement['program_id'];
            $program = Program::query()->whereKey($programId)->where('institution_id', $base->institution_id)->first();
            if (! in_array($programId, $removedIds, true)
                || $program === null
                || ! in_array($program->code, $retiredCodes, true)
                || $program->is_admission_offered
                || $retirement['code'] !== $program->code
                || (int) $retirement['source_set_id'] !== (int) $base->id
                || ! hash_equals((string) $base->content_sha256, (string) $retirement['source_content_sha256'])
                || $retirement['provenance'] !== $provenance) {
                throw new RuntimeException('Retirement provenance does not authorize this exact source-program removal.');
            }
            $retirementIds[] = $programId;
        }

        sort($removedIds);
        sort($retirementIds);
        if ($removedIds !== $retirementIds) {
            throw new RuntimeException('Publication manifest silently removes a program or retires an unremoved program.');
        }
        $declaredChangedIds = [...$declaredChangedIds, ...$retirementIds];
        sort($declaredChangedIds);
        $actualDelta = array_values(array_unique($actualDelta));
        sort($actualDelta);
        if ($declaredChangedIds !== $actualDelta) {
            throw new RuntimeException('Published program-content delta does not exactly match its reviewed manifest.');
        }

        foreach ($actualDelta as $programId) {
            if (in_array($programId, $removedIds, true)) {
                continue;
            }
            $program = Program::query()->whereKey($programId)->first();
            if ($program === null || ! $program->is_admission_offered) {
                throw new RuntimeException('A changed program is no longer eligible for the current offering.');
            }
        }
    }

    /** @return list<int> */
    private function programIds(AdmissionBenchmarkSet $set): array
    {
        if (($set->publication_manifest_json['protocol'] ?? null) === 'successor-cmi-v1') {
            return array_map('intval', array_keys($this->successorPins($set, (int) ($set->publication_manifest_json['academic_cycle_id'] ?? 0))));
        }

        return $set->exemplars()
            ->select('program_id')
            ->distinct()
            ->orderBy('program_id')
            ->pluck('program_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();
    }

    /** @return array<string, array<string, mixed>> */
    private function successorPins(AdmissionBenchmarkSet $set, int $cycleId): array
    {
        $manifest = $set->publication_manifest_json;
        if (! is_array($manifest) || array_diff(array_keys($manifest), ['protocol', 'institution_id', 'academic_cycle_id', 'predecessor_id', 'programs', 'legacy_bridge']) !== []
            || array_diff(['protocol', 'institution_id', 'academic_cycle_id', 'predecessor_id', 'programs'], array_keys($manifest)) !== []
            || ($manifest['protocol'] ?? null) !== 'successor-cmi-v1'
            || (int) ($manifest['institution_id'] ?? 0) !== (int) $set->institution_id
            || (int) ($manifest['academic_cycle_id'] ?? 0) !== $cycleId
            || (($set->predecessor_id === null) !== (($manifest['predecessor_id'] ?? null) === null))
            || ($set->predecessor_id !== null && (int) ($manifest['predecessor_id'] ?? 0) !== (int) $set->predecessor_id)
            || ! is_array($manifest['programs'] ?? null)
            || ! hash_equals((string) $set->content_sha256, $set->computedContentDigest())
            || ! hash_equals((string) $set->schema_sha256, $set->computedSchemaDigest())) {
            throw new RuntimeException('Successor manifest, cycle, content, or schema digest is invalid.');
        }
        if (array_key_exists('legacy_bridge', $manifest)) {
            $bridge = $manifest['legacy_bridge'];
            if (! $this->validLegacyBridgeMetadata($bridge)
                || $set->predecessor_id === null
                || $bridge['set_id'] !== (int) $set->predecessor_id) {
                throw new RuntimeException('Successor legacy bridge metadata has an invalid exact shape or predecessor pin.');
            }
        }
        $pins = $manifest['programs'];
        $programIds = array_map('intval', array_keys($pins));
        sort($programIds);
        $programs = Program::query()->where('institution_id', $set->institution_id)->whereIn('id', $programIds)->get()->keyBy('id');
        $codes = $programs->pluck('code')->sort()->values()->all();
        $expectedCodes = self::SUCCESSOR_PROGRAM_CODES;
        sort($expectedCodes);
        if (count($pins) !== 13 || count(array_unique($programIds)) !== 13 || $codes !== $expectedCodes
            || $programs->contains(static fn (Program $program): bool => ! $program->is_active || ! $program->is_admission_offered)) {
            throw new RuntimeException('Successor activation must cover the exact approved 13-program catalog.');
        }
        ksort($pins, SORT_STRING);
        foreach ($pins as $programId => $pin) {
            $program = $programs->get((int) $programId);
            if (! is_array($pin) || array_diff(array_keys($pin), ['draft_identity', 'revision_identity', 'version', 'content_sha256', 'source_sha256', 'excluded_relationships']) !== []
                || array_diff(['draft_identity', 'revision_identity', 'version', 'content_sha256', 'source_sha256', 'excluded_relationships'], array_keys($pin)) !== []
                || ! is_string($pin['draft_identity']) || ! is_string($pin['revision_identity'])
                || ! preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/D', $pin['draft_identity'])
                || ! preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/D', $pin['revision_identity'])
                || ! is_int($pin['version']) || $pin['version'] < 1
                || ! is_string($pin['content_sha256']) || ! preg_match('/\A[a-f0-9]{64}\z/D', $pin['content_sha256'])
                || ! is_string($pin['source_sha256']) || ! preg_match('/\A[a-f0-9]{64}\z/D', $pin['source_sha256'])
                || ! is_array($pin['excluded_relationships']) || ! array_is_list($pin['excluded_relationships'])) {
                throw new RuntimeException('Successor program pin has an invalid exact identity shape.');
            }
            $allowedExcluded = $program->code === 'BSIT'
                ? ['current-sshs-academic', 'current-sshs-techpro', 'legacy-tvl-ict-css-nc2']
                : ['current-sshs-academic', 'current-sshs-techpro'];
            $actualExcluded = $pin['excluded_relationships'];
            sort($actualExcluded, SORT_STRING);
            if (array_diff($actualExcluded, $allowedExcluded) !== []
                || count(array_unique($actualExcluded)) !== count($actualExcluded)) {
                throw new RuntimeException('Successor pin has an unsupported excluded relationship identity set.');
            }
            $revision = AdmissionBenchmarkRevision::query()->with('draft')
                ->where('revision_identity', $pin['revision_identity'])->first();
            $draft = $revision?->draft;
            if ($draft === null || $revision === null || $draft->draft_identity !== $pin['draft_identity']
                || (int) $draft->institution_id !== (int) $set->institution_id
                || (int) $draft->program_id !== (int) $programId
                || (int) $draft->academic_cycle_id !== $cycleId
                || $draft->draft_protocol !== 'incomplete_successor'
                || (int) $revision->version !== $pin['version']
                || $revision->digest_version !== 'canonical-json-sha256-v1'
                || $revision->target_definition_identity !== BenchmarkSuccessorDraftProtocol::TARGET_DEFINITION_IDENTITY
                || ! in_array($revision->authoring_version, BenchmarkSuccessorDraftContent::AUTHORING_VERSIONS, true)
                || ! hash_equals((string) $revision->content_sha256, $this->successorDraftProtocol->contentDigest($revision->content ?? []))
                || ! hash_equals((string) $revision->feature_schema_digest, $this->successorDraftProtocol->contentDigest($revision->feature_schema_json ?? []))
                || ! hash_equals((string) $draft->feature_schema_digest, (string) $revision->feature_schema_digest)) {
                throw new RuntimeException('The pinned immutable draft revision failed identity or content verification.');
            }
            BenchmarkSuccessorDraftContent::validate($revision->content ?? [], $revision->authoring_version);
            $sourceDigest = $this->sourceFingerprint->digest(
                (int) $set->institution_id,
                $revision->content[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS],
                DB::transactionLevel() > 0,
            );
            if (! hash_equals((string) $pin['source_sha256'], $sourceDigest)) {
                throw new BenchmarkDraftConflict('source_fingerprint_changed', 'A published source catalog identity changed after publication.');
            }
            $this->assertSuccessorEducationProjection($revision->content ?? [], $actualExcluded, (string) $program->code, $set->predecessor_id === null);
            $pins[$programId] = [...$pin, 'excluded_relationships' => $actualExcluded];
        }

        return $pins;
    }

    private function validLegacyBridgeMetadata(mixed $bridge): bool
    {
        if (! is_array($bridge)) {
            return false;
        }
        $expectedKeys = [
            'activation_id',
            'set_id',
            'set_content_sha256',
            'source_package_sha256',
            'source_database_identity_sha256',
            'target_database_identity_sha256',
            'catalog_mapping_sha256',
            'reviewed_plan_sha256',
            'target_connection',
            'target_database',
        ];
        $keys = array_keys($bridge);
        sort($keys, SORT_STRING);
        sort($expectedKeys, SORT_STRING);
        if ($keys !== $expectedKeys
            || ! is_int($bridge['activation_id']) || $bridge['activation_id'] < 1
            || ! is_int($bridge['set_id']) || $bridge['set_id'] < 1) {
            return false;
        }
        foreach ([
            'set_content_sha256',
            'source_package_sha256',
            'source_database_identity_sha256',
            'target_database_identity_sha256',
            'catalog_mapping_sha256',
            'reviewed_plan_sha256',
        ] as $key) {
            if (! is_string($bridge[$key]) || ! preg_match('/\\A[a-f0-9]{64}\\z/D', $bridge[$key])) {
                return false;
            }
        }

        return is_string($bridge['target_connection']) && trim($bridge['target_connection']) !== ''
            && is_string($bridge['target_database']) && trim($bridge['target_database']) !== '';
    }

    private function assertLegacyBridgeActivation(
        AdmissionBenchmarkSet $legacySet,
        AdmissionBenchmarkSet $successor,
        AcademicCycle $cycle,
        int $currentActivationId,
        mixed $bridge,
    ): void {
        if (! $this->validLegacyBridgeMetadata($bridge)
            || (int) $successor->predecessor_id !== (int) $legacySet->id
            || $bridge['activation_id'] !== $currentActivationId
            || $bridge['set_id'] !== (int) $legacySet->id
            || ! hash_equals($bridge['set_content_sha256'], (string) $legacySet->content_sha256)
            || $legacySet->status !== 'published'
            || ! hash_equals((string) $legacySet->content_sha256, $legacySet->computedContentDigest())
            || ! hash_equals((string) $legacySet->schema_sha256, $legacySet->computedSchemaDigest())
            || ($legacySet->publication_manifest_json['protocol'] ?? null) === 'successor-cmi-v1') {
            throw new RuntimeException('The published successor is not pinned to the exact current legacy activation and set digest.');
        }

        $targetIdentity = $this->packageContract->currentDatabaseServerIdentityDigest();
        $targetConnection = (string) config('database.default');
        $targetDatabase = (string) DB::connection()->getDatabaseName();
        if ($bridge['target_connection'] !== $targetConnection
            || $bridge['target_database'] !== $targetDatabase
            || ! hash_equals($bridge['target_database_identity_sha256'], $targetIdentity)
            || hash_equals($bridge['source_database_identity_sha256'], $this->packageContract->currentDatabaseIdentityDigest())
            || (int) $cycle->institution_id !== (int) $successor->institution_id) {
            throw new RuntimeException('The legacy bridge target connection, database server, source separation, or institution changed.');
        }

        $origins = ProductionDemoBenchmarkOrigin::query()
            ->where('target_institution_id', $successor->institution_id)
            ->where('target_academic_cycle_id', $cycle->id)
            ->where('target_benchmark_set_id', $successor->id)
            ->where('source_package_sha256', $bridge['source_package_sha256'])
            ->where('stage', 'published')
            ->orderBy('program_code')
            ->lockForUpdate()
            ->get();
        $expectedCodes = ProductionDemoSuccessorPackage::PROGRAM_CODES;
        sort($expectedCodes, SORT_STRING);
        if ($origins->count() !== 13 || $origins->pluck('program_code')->all() !== $expectedCodes) {
            throw new RuntimeException('The exact 13-program source-origin publication receipt is missing or incomplete.');
        }

        $pins = $successor->publication_manifest_json['programs'] ?? [];
        $programs = Program::query()->where('institution_id', $successor->institution_id)
            ->whereIn('id', array_map('intval', array_keys($pins)))->get()->keyBy('id');
        foreach ($origins as $origin) {
            $pin = $pins[(string) $origin->target_program_id] ?? null;
            $program = $programs->get((int) $origin->target_program_id);
            if (! is_array($pin) || $program === null
                || $origin->program_code !== $program->code
                || (int) $origin->target_academic_cycle_id !== (int) $cycle->id
                || (int) $origin->target_institution_id !== (int) $successor->institution_id
                || (int) $origin->target_benchmark_set_id !== (int) $successor->id
                || $origin->target_activation_id !== null
                || $origin->target_database !== $targetDatabase
                || ! hash_equals((string) $origin->target_database_identity_sha256, $targetIdentity)
                || ! hash_equals((string) $origin->source_database_identity_sha256, $bridge['source_database_identity_sha256'])
                || ! hash_equals((string) $origin->target_revision_identity, (string) $pin['revision_identity'])
                || ! hash_equals((string) $origin->target_content_sha256, (string) $pin['content_sha256'])
                || ! hash_equals((string) $origin->target_source_fingerprint_sha256, (string) $pin['source_sha256'])
                || ! hash_equals((string) $origin->target_schema_sha256, (string) $successor->schema_sha256)
                || ! hash_equals((string) $origin->catalog_mapping_sha256, $bridge['catalog_mapping_sha256'])) {
                throw new RuntimeException('A published source-origin row does not match the immutable successor manifest.');
            }
        }
    }

    /** @param array<string,mixed> $content @param list<string> $excluded */
    private function assertSuccessorEducationProjection(array $content, array $excluded, string $programCode, bool $initial): void
    {
        $allowed = $programCode === 'BSIT'
            ? ['current-sshs-academic', 'current-sshs-techpro', 'legacy-tvl-ict-css-nc2']
            : ['current-sshs-academic', 'current-sshs-techpro'];
        $held = [];
        $included = 0;
        $seen = [];
        foreach ($content[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] ?? [] as $proposal) {
            $pathway = $proposal['pathway'] ?? null;
            $namespace = $proposal['source_namespace'] ?? null;
            $sourceKey = $proposal['source_key'] ?? null;
            $identity = $pathway."\0".$namespace."\0".$sourceKey;
            if (! is_string($sourceKey) || isset($seen[$identity])) {
                throw new RuntimeException('Pinned revision contains a duplicate or missing relationship identity.');
            }
            $seen[$identity] = true;
            $approvedIdentity = $pathway === 'new' && $namespace === 'application-suggestions.json#shs'
                && in_array($sourceKey, $allowed, true);
            if ($approvedIdentity && in_array($sourceKey, $excluded, true)) {
                if (($proposal['status'] ?? null) !== 'unreviewed') {
                    throw new RuntimeException('Excluded source relationships must remain unreviewed.');
                }
                $held[] = $sourceKey;

                continue;
            }
            if (($proposal['status'] ?? null) !== 'unreviewed'
                || ! in_array($proposal['category'] ?? null, ['highly', 'good', 'less', 'not'], true)) {
                throw new RuntimeException('A published relationship is missing an explicit category decision.');
            }
            $included++;
        }
        sort($held, SORT_STRING);
        if ($held !== $excluded || ($initial && $included !== 564)) {
            throw new RuntimeException('Pinned education projection does not match its exact excluded identity manifest.');
        }
        if ($initial) {
            $expected = $programCode === 'BSIT'
                ? ['current-sshs-academic', 'current-sshs-techpro', 'legacy-tvl-ict-css-nc2']
                : ['current-sshs-academic', 'current-sshs-techpro'];
            sort($expected, SORT_STRING);
            if ($held !== $expected) {
                throw new RuntimeException('Initial successor must preserve the exact founder-approved excluded identities.');
            }
        }
    }

    private function assertPinnedRevisionDescendant(
        AdmissionBenchmarkRevision $source,
        AdmissionBenchmarkRevision $candidate,
    ): void {
        if ((int) $source->draft_id !== (int) $candidate->draft_id) {
            throw new RuntimeException('A changed successor revision must descend from the exact active program draft.');
        }
        $cursor = $candidate;
        for ($depth = 0; $depth < 100; $depth++) {
            if ((int) $cursor->id === (int) $source->id) {
                return;
            }
            if ($cursor->predecessor_revision_id === null) {
                break;
            }
            $predecessor = AdmissionBenchmarkRevision::query()->whereKey($cursor->predecessor_revision_id)->first();
            if ($predecessor === null
                || (int) $predecessor->draft_id !== (int) $cursor->draft_id
                || (int) $predecessor->version + 1 !== (int) $cursor->version
                || ! hash_equals((string) $cursor->predecessor_sha256, (string) $predecessor->content_sha256)
                || ! hash_equals((string) $predecessor->content_sha256, $this->successorDraftProtocol->contentDigest($predecessor->content ?? []))) {
                throw new RuntimeException('A changed successor revision has an invalid immutable predecessor chain.');
            }
            $cursor = $predecessor;
        }
        throw new RuntimeException('A changed successor revision is not descended from its active program pin.');
    }

    /** @return list<int> */
    private function successorDeltaProgramIds(AdmissionBenchmarkSet $base, AdmissionBenchmarkSet $candidate): array
    {
        if ((int) $candidate->predecessor_id !== (int) $base->id) {
            throw new RuntimeException('Successor publication does not pin the supplied predecessor.');
        }
        $before = $this->successorPins($base, (int) ($base->publication_manifest_json['academic_cycle_id'] ?? 0));
        $after = $this->successorPins($candidate, (int) ($candidate->publication_manifest_json['academic_cycle_id'] ?? 0));
        if (array_keys($before) !== array_keys($after)) {
            throw new RuntimeException('A successor cannot omit or add programs relative to its predecessor.');
        }
        $changed = [];
        foreach ($before as $programId => $pin) {
            if ($pin['draft_identity'] !== $after[$programId]['draft_identity']
                || $pin['revision_identity'] !== $after[$programId]['revision_identity']
                || (int) $pin['version'] !== (int) $after[$programId]['version']
                || ! hash_equals((string) $pin['content_sha256'], (string) $after[$programId]['content_sha256'])
                || ! hash_equals((string) $pin['source_sha256'], (string) $after[$programId]['source_sha256'])
                || $pin['excluded_relationships'] !== $after[$programId]['excluded_relationships']) {
                $changed[] = (int) $programId;
            }
        }
        if ($changed === []) {
            throw new RuntimeException('Successor activation requires at least one changed program pin.');
        }
        foreach ($changed as $programId) {
            $beforeRevision = AdmissionBenchmarkRevision::query()
                ->where('revision_identity', $before[$programId]['revision_identity'])->firstOrFail();
            $afterRevision = AdmissionBenchmarkRevision::query()
                ->where('revision_identity', $after[$programId]['revision_identity'])->firstOrFail();
            if ($before[$programId]['excluded_relationships'] !== $after[$programId]['excluded_relationships']) {
                throw new RuntimeException('Future successors cannot release or change an initially excluded relationship.');
            }
            $this->assertPinnedRevisionDescendant($beforeRevision, $afterRevision);
        }

        return $changed;
    }

    /** @return array<int, string> */
    private function programContentDigests(AdmissionBenchmarkSet $set): array
    {
        $set->loadMissing(['features', 'exemplars.program', 'exemplars.values.feature']);
        $schema = $set->features
            ->map(static fn ($feature): array => [
                $feature->feature_key,
                $feature->label,
                $feature->logical_type,
                $feature->aptitude_area_id,
                (bool) $feature->is_required,
            ])
            ->values()
            ->all();
        $authoring = $this->publishedAuthoring($set);
        $digests = [];
        foreach ($set->exemplars->sortBy([['program_id', 'asc'], ['tier_level', 'asc']])->groupBy('program_id') as $programId => $exemplars) {
            $tiers = [];
            foreach ($exemplars as $exemplar) {
                $values = [];
                foreach ($exemplar->values->sortBy('feature.feature_key') as $value) {
                    $values[$value->feature->feature_key] = $value->is_missing
                        ? null
                        : ($value->feature->logical_type === 'categorical' ? $value->categorical_value : (float) $value->numeric_value);
                }
                ksort($values, SORT_STRING);
                $tiers[] = [
                    'tier_level' => (int) $exemplar->tier_level,
                    'tier_label' => $exemplar->tier_label,
                    'target_class' => (int) $exemplar->target_class,
                    'values' => $values,
                ];
            }
            $digests[(int) $programId] = hash('sha256', json_encode([
                'program_code' => $exemplars->first()->program->code,
                'schema' => $schema,
                'tiers' => $tiers,
                'authoring' => $authoring[(int) $programId] ?? null,
            ], JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));
        }
        ksort($digests, SORT_NUMERIC);

        return $digests;
    }

    /** @return array<int, array<string, mixed>|null> */
    private function publishedAuthoring(AdmissionBenchmarkSet $set): array
    {
        $remaining = array_fill_keys($set->exemplars->pluck('program_id')->unique()->all(), true);
        $authoring = [];
        $visited = [];
        for ($depth = 0; $set !== null && $remaining !== [] && $depth < 100; $depth++) {
            if (isset($visited[$set->id])) {
                throw new RuntimeException('Published benchmark advisory lineage contains a cycle.');
            }
            $visited[$set->id] = true;
            $entries = [];
            foreach (array_keys($remaining) as $programId) {
                $entry = $set->publication_manifest_json[(string) $programId] ?? null;
                if (isset($entry['revision_id'])) {
                    $entries[$programId] = $entry;
                }
            }
            if ($entries !== []) {
                $revisions = AdmissionBenchmarkRevision::query()->with('draft:id,program_id,institution_id')
                    ->whereIn('id', array_column($entries, 'revision_id'))->get()->keyBy('id');
                foreach ($entries as $programId => $entry) {
                    $revision = $revisions->get($entry['revision_id']);
                    if ($revision === null || (int) $revision->draft->program_id !== (int) $programId
                        || (int) $revision->draft->institution_id !== (int) $set->institution_id) {
                        throw new RuntimeException('Published advisory metadata lost its exact program revision.');
                    }
                    $authoring[(int) $programId] = $this->normalizePublishedAuthoring($revision->content['authoring'] ?? null);
                    unset($remaining[$programId]);
                }
            }
            $set = $set->predecessor_id === null ? null : AdmissionBenchmarkSet::query()->findOrFail($set->predecessor_id);
        }
        if ($set !== null && $remaining !== []) {
            throw new RuntimeException('Published benchmark advisory lineage exceeds the supported depth.');
        }

        return $authoring;
    }

    /**
     * Advisory schema versions and empty defaults are not program-content changes.
     *
     * @return array<string, mixed>|null
     */
    private function normalizePublishedAuthoring(mixed $authoring): ?array
    {
        if (! is_array($authoring)) {
            return null;
        }

        unset($authoring['version']);
        $normalize = static function (mixed $value) use (&$normalize): mixed {
            if (! is_array($value)) {
                return $value;
            }
            $normalized = [];
            foreach ($value as $key => $item) {
                $item = $normalize($item);
                if ($item === null || $item === false || $item === '' || $item === []) {
                    continue;
                }
                $normalized[$key] = $item;
            }
            if (! array_is_list($normalized)) {
                ksort($normalized, SORT_STRING);
            }

            return $normalized;
        };
        $authoring = $normalize($authoring);

        return $authoring === [] ? null : $authoring;
    }

    private function contentIsIntact(AdmissionBenchmarkSet $set): bool
    {
        return hash_equals((string) $set->content_sha256, $set->computedContentDigest());
    }
}
