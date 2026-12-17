<?php

namespace App\AdmissionEngine\Actions;

use App\Admission\Support\CommandIdempotency;
use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftContent;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftProtocol;
use App\AdmissionEngine\Support\BenchmarkSuccessorSourceFingerprint;
use App\Authorization\CapabilityCatalog;
use App\Authorization\GovernanceAuthorizer;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Admission\AdmissionBenchmarkActivation;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Admission\AdmissionBenchmarkSet;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Program;
use App\Models\User;
use App\Staffing\Support\StaffAuthorityFence;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

final readonly class PublishInitialSuccessorBenchmarkSet
{
    private const PROGRAM_CODES = ['BSEd', 'BSEd-Eng', 'BSEd-Math', 'BEEd', 'BPEd', 'BSBA', 'BSEntrep', 'BPA', 'BSIT', 'BSMath', 'BA-EL', 'BA-Psych', 'BASS'];

    private const EXCLUDED_KEYS = ['current-sshs-academic', 'current-sshs-techpro'];

    private const BSIT_EXCLUDED_KEYS = ['current-sshs-academic', 'current-sshs-techpro', 'legacy-tvl-ict-css-nc2'];

    public function __construct(
        private GovernanceAuthorizer $authorization,
        private CommandIdempotency $idempotency,
        private RecordAuditEvent $audit,
        private BenchmarkSuccessorDraftProtocol $draftProtocol,
        private BenchmarkSuccessorSourceFingerprint $sourceFingerprint,
        private StaffAuthorityFence $authorityFence,
    ) {}

    /** @param array<int|string, array{revision_identity:string,content_sha256:string,source_sha256:string}> $revisionPinsByProgram */
    public function handle(
        User $actor,
        AcademicCycle $cycle,
        array $revisionPinsByProgram,
        ?int $expectedActivationId,
        string $reason,
        string $idempotencyKey,
    ): AdmissionBenchmarkSet {
        return $this->publish($actor, $cycle, $revisionPinsByProgram, $expectedActivationId, $reason, $idempotencyKey, null);
    }

    /** @param array<int|string, array{revision_identity:string,content_sha256:string,source_sha256:string}> $revisionPinsByProgram
     * @param  array<string,mixed>  $legacyBridge
     */
    public function handlePinnedLegacyBridge(
        User $actor,
        AcademicCycle $cycle,
        array $revisionPinsByProgram,
        int $expectedActivationId,
        string $reason,
        string $idempotencyKey,
        array $legacyBridge,
    ): AdmissionBenchmarkSet {
        return $this->publish($actor, $cycle, $revisionPinsByProgram, $expectedActivationId, $reason, $idempotencyKey, $legacyBridge);
    }

    /** @param array<int|string, array{revision_identity:string,content_sha256:string,source_sha256:string}> $revisionPinsByProgram
     * @param  array<string,mixed>|null  $legacyBridge
     */
    private function publish(
        User $actor,
        AcademicCycle $cycle,
        array $revisionPinsByProgram,
        ?int $expectedActivationId,
        string $reason,
        string $idempotencyKey,
        ?array $legacyBridge,
    ): AdmissionBenchmarkSet {
        $reason = trim($reason);
        if ($revisionPinsByProgram === [] || $reason === '' || mb_strlen($reason) > 500
            || $idempotencyKey === '' || mb_strlen($idempotencyKey) > 128) {
            throw new InvalidArgumentException('Successor publication requires exact revision pins, reason, and idempotency key.');
        }
        $pins = $this->normalizePins($revisionPinsByProgram);
        $legacyBridge = $legacyBridge === null ? null : $this->normalizeLegacyBridge($legacyBridge);
        $request = [
            'cycle_id' => (int) $cycle->id,
            'revision_pins' => $pins,
            'expected_activation_id' => $expectedActivationId,
            'reason' => $reason,
            ...($legacyBridge === null ? [] : ['legacy_bridge' => $legacyBridge]),
        ];

        return DB::transaction(function () use ($actor, $cycle, $pins, $reason, $idempotencyKey, $expectedActivationId, $request, $legacyBridge): AdmissionBenchmarkSet {
            $initialInstitutionId = (int) $cycle->institution_id;
            Institution::query()->whereKey($initialInstitutionId)->lockForUpdate()->firstOrFail();
            $fenced = $this->authorityFence->lock($actor);
            $freshActor = $fenced['actor'];
            $institutionId = (int) $fenced['institution_id'];
            if ($institutionId !== $initialInstitutionId) {
                throw new AuthorizationException('Benchmark cycle is outside the publisher institution.');
            }
            $lockedCycle = AcademicCycle::query()->whereKey($cycle->id)->lockForUpdate()->firstOrFail();
            if ((int) $lockedCycle->institution_id !== $institutionId) {
                throw new AuthorizationException('Benchmark cycle institution changed.');
            }

            $programs = Program::query()->where('institution_id', $institutionId)
                ->whereIn('code', self::PROGRAM_CODES)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $programIds = $programs->keys()->map(static fn ($id): int => (int) $id)->sort()->values()->all();
            $programCodes = $programs->pluck('code')->sort()->values()->all();
            $expectedCodes = self::PROGRAM_CODES;
            sort($expectedCodes);
            if ($programs->count() !== 13 || $programCodes !== $expectedCodes
                || $programs->contains(static fn (Program $program): bool => ! $program->is_active || ! $program->is_admission_offered)) {
                throw new RuntimeException('The full approved 13-program successor catalog is not present in this institution.');
            }

            $authorizationIds = array_map('intval', array_keys($pins));
            foreach ($authorizationIds as $programId) {
                $program = $programs->get($programId);
                if ($program === null) {
                    throw new InvalidArgumentException('A successor pin references a program outside the approved institution catalog.');
                }
                $this->authorization->authorize($freshActor, CapabilityCatalog::ADMISSION_BENCHMARK_PUBLISH, $program, $lockedCycle, true);
            }
            $namespacedKey = $freshActor->id.':benchmark.successor.publish:'.$institutionId.':'.$idempotencyKey;
            $payloadHash = hash('sha256', json_encode($this->canonicalize($request), JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));
            $existing = AdmissionBenchmarkSet::query()->where('idempotency_key', $namespacedKey)->first();
            if ($existing !== null) {
                if (! hash_equals((string) $existing->import_payload_sha256, $payloadHash)) {
                    throw new RuntimeException('Successor publication idempotency key was reused with a different request.');
                }

                return $existing;
            }
            $active = AdmissionBenchmarkActivation::query()->where('academic_cycle_id', $lockedCycle->id)
                ->whereNull('superseded_at')->orderByDesc('sequence')->lockForUpdate()->first();
            $base = null;
            $isLegacyBridge = $legacyBridge !== null;
            if ($active === null) {
                if ($isLegacyBridge || $expectedActivationId !== null
                    || array_map('intval', array_keys($pins)) !== $programIds
                    || AdmissionBenchmarkActivation::query()->where('academic_cycle_id', $lockedCycle->id)->exists()) {
                    throw new RuntimeException('Initial successor publication requires the empty set and activation scope and all 13 reviewed program heads.');
                }
            } else {
                if ($expectedActivationId !== (int) $active->id) {
                    throw new RuntimeException('Future publication requires the exact current activation.');
                }
                $base = AdmissionBenchmarkSet::query()->whereKey($active->benchmark_set_id)->lockForUpdate()->firstOrFail();
                if ($isLegacyBridge) {
                    if ($legacyBridge['activation_id'] !== (int) $active->id
                        || $legacyBridge['set_id'] !== (int) $base->id
                        || ! hash_equals($legacyBridge['set_content_sha256'], (string) $base->content_sha256)
                        || $base->status !== 'published'
                        || ! hash_equals((string) $base->content_sha256, $base->computedContentDigest())
                        || ! hash_equals((string) $base->schema_sha256, $base->computedSchemaDigest())
                        || ($base->publication_manifest_json['protocol'] ?? null) === 'successor-cmi-v1'
                        || array_map('intval', array_keys($pins)) !== $programIds) {
                        throw new RuntimeException('The explicit legacy bridge does not match the exact current active legacy set and all 13 reviewed program heads.');
                    }
                } elseif ($base->status !== 'published' || ! hash_equals((string) $base->content_sha256, $base->computedContentDigest())
                    || ! $this->isSuccessorManifest($base, (int) $lockedCycle->id, $programIds)) {
                    throw new RuntimeException('The active successor predecessor changed or failed its manifest integrity check.');
                }
                if (! $isLegacyBridge && array_diff(array_keys($pins), $programIds) !== []) {
                    throw new InvalidArgumentException('A future publication pin references a program outside the complete current 13-program set.');
                }
                if (! $isLegacyBridge && $pins === []) {
                    throw new InvalidArgumentException('A future successor must include at least one changed program pin.');
                }
            }

            if ($base === null && AdmissionBenchmarkSet::query()
                ->where('institution_id', $institutionId)->where('status', 'published')->exists()) {
                throw new RuntimeException('Initial successor publication requires an empty published-set scope.');
            }
            $operation = $this->idempotency->claim($freshActor, 'benchmark.successor.publish', (string) $lockedCycle->id, $request, $idempotencyKey);
            if (isset($operation->payload['benchmark_set_id'])) {
                return AdmissionBenchmarkSet::query()->whereKey($operation->payload['benchmark_set_id'])->firstOrFail();
            }

            $allPins = $base === null || $isLegacyBridge ? [] : $base->publication_manifest_json['programs'];
            $revisionContents = [];
            $expectedSchemaSha256 = null;
            foreach ($pins as $programId => $submittedPin) {
                $program = $programs->get($programId);
                $draft = AdmissionBenchmarkDraft::query()->where('institution_id', $institutionId)
                    ->where('academic_cycle_id', $lockedCycle->id)->where('program_id', $programId)
                    ->lockForUpdate()->first();
                if ($draft === null || $draft->draft_protocol !== 'incomplete_successor'
                    || ($base === null && $draft->base_benchmark_set_id !== null)
                    || ($base !== null && $draft->base_benchmark_set_id !== null
                        && (int) $draft->base_benchmark_set_id !== (int) $base->id)) {
                    throw new RuntimeException('A submitted successor draft head changed after review.');
                }
                $history = $this->draftProtocol->verifiedCurrentChain($draft);
                $revision = $history['current'];
                if ($revision === null || $revision->revision_identity !== $submittedPin['revision_identity']
                    || ! hash_equals((string) $revision->content_sha256, $submittedPin['content_sha256'])
                    || ($base === null && $revision->base_benchmark_set_id !== null)
                    || ($base !== null && $revision->base_benchmark_set_id !== null
                        && (int) $revision->base_benchmark_set_id !== (int) $base->id)) {
                    throw new RuntimeException('A submitted successor revision is not the exact verified current head.');
                }
                $revisionSchema = $this->draftProtocol->contentDigest($revision->feature_schema_json ?? []);
                if (($expectedSchemaSha256 !== null && ! hash_equals($expectedSchemaSha256, $revisionSchema))
                    || ! hash_equals((string) $draft->feature_schema_digest, $revisionSchema)
                    || ! hash_equals((string) $revision->feature_schema_digest, $revisionSchema)
                    || ($base !== null && ! $isLegacyBridge && ! hash_equals((string) $base->schema_sha256, $revisionSchema))) {
                    throw new RuntimeException('A successor revision uses a changed feature schema.');
                }
                $expectedSchemaSha256 ??= $revisionSchema;
                if ($base !== null && ! $isLegacyBridge) {
                    $this->assertActiveRevisionIsAncestor($base, $programId, $revision, $history['revisions']);
                }
                $this->assertCompleteProgramContent($revision->content ?? []);
                $excluded = $base === null || $isLegacyBridge
                    ? $this->approvedExclusions($revision->content ?? [], (string) $program->code)
                    : ($base->publication_manifest_json['programs'][(string) $programId]['excluded_relationships'] ?? []);
                $this->assertApprovedProjection($revision->content ?? [], $excluded, (string) $program->code, $base === null || $isLegacyBridge);
                $revisionContents[(string) $programId] = $revision->content ?? [];
                $allPins[(string) $programId] = [
                    'draft_identity' => (string) $draft->draft_identity,
                    'revision_identity' => (string) $revision->revision_identity,
                    'version' => (int) $revision->version,
                    'content_sha256' => (string) $revision->content_sha256,
                    'source_sha256' => $submittedPin['source_sha256'],
                    'excluded_relationships' => $excluded,
                ];
            }

            if ($expectedSchemaSha256 === null) {
                throw new RuntimeException('No exact revision schema was available for publication.');
            }
            foreach ($allPins as $programId => $pin) {
                if (! isset($revisionContents[$programId])) {
                    $program = $programs->get((int) $programId);
                    $revision = AdmissionBenchmarkRevision::query()->with('draft')
                        ->where('revision_identity', $pin['revision_identity'])->first();
                    $draft = $revision?->draft;
                    if ($program === null || $revision === null || $draft === null
                        || $draft->draft_identity !== $pin['draft_identity']
                        || (int) $draft->institution_id !== $institutionId
                        || (int) $draft->academic_cycle_id !== (int) $lockedCycle->id
                        || (int) $draft->program_id !== (int) $programId
                        || (int) $revision->version !== (int) $pin['version']
                        || ! hash_equals((string) $pin['content_sha256'], (string) $revision->content_sha256)
                        || ! hash_equals((string) $revision->content_sha256, $this->draftProtocol->contentDigest($revision->content ?? []))
                        || ! hash_equals((string) $revision->feature_schema_digest, (string) $expectedSchemaSha256)) {
                        throw new RuntimeException('An unchanged predecessor revision failed its immutable program pin check.');
                    }
                    BenchmarkSuccessorDraftContent::validate($revision->content ?? [], $revision->authoring_version);
                    $this->assertCompleteProgramContent($revision->content ?? []);
                    $this->assertApprovedProjection($revision->content ?? [], $pin['excluded_relationships'], (string) $program->code, false);
                    $revisionContents[(string) $programId] = $revision->content ?? [];
                }
            }
            foreach ($allPins as $programId => $pin) {
                $proposals = $revisionContents[$programId][BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS];
                $sourceDigest = $this->sourceFingerprint->digest($institutionId, $proposals, true);
                if (! hash_equals((string) $pin['source_sha256'], $sourceDigest)) {
                    throw new BenchmarkDraftConflict('source_fingerprint_changed', 'The exact catalog source fingerprint changed after review. Refresh source identities before publishing.');
                }
            }
            if ($base !== null && ! $isLegacyBridge) {
                $changedProgramIds = [];
                foreach ($pins as $programId => $_pin) {
                    $previousPin = $base->publication_manifest_json['programs'][(string) $programId] ?? null;
                    $candidatePin = $allPins[(string) $programId];
                    if (! is_array($previousPin)
                        || $previousPin['draft_identity'] !== $candidatePin['draft_identity']
                        || $previousPin['revision_identity'] !== $candidatePin['revision_identity']
                        || (int) $previousPin['version'] !== (int) $candidatePin['version']
                        || ! hash_equals((string) $previousPin['content_sha256'], (string) $candidatePin['content_sha256'])
                        || ! hash_equals((string) $previousPin['source_sha256'], (string) $candidatePin['source_sha256'])
                        || $previousPin['excluded_relationships'] !== $candidatePin['excluded_relationships']) {
                        $changedProgramIds[] = (int) $programId;
                    }
                }
                if ($changedProgramIds === []) {
                    throw new RuntimeException('A future publication must pin a real changed program revision.');
                }
            }
            if ($base === null || $isLegacyBridge) {
                ksort($allPins, SORT_STRING);
                $manifestProgramIds = array_map('intval', array_keys($allPins));
                sort($manifestProgramIds);
                if ($manifestProgramIds !== $programIds) {
                    throw new RuntimeException('Initial publication or the legacy bridge must pin the exact complete 13-program package.');
                }
            } else {
                foreach (array_keys($allPins) as $programId) {
                    if (! array_key_exists((string) $programId, $allPins)) {
                        throw new RuntimeException('Successor manifest lost an unchanged predecessor program.');
                    }
                }
            }
            ksort($allPins, SORT_STRING);
            $manifest = [
                'protocol' => 'successor-cmi-v1',
                'institution_id' => $institutionId,
                'academic_cycle_id' => (int) $lockedCycle->id,
                'predecessor_id' => $base?->id,
                'programs' => $allPins,
                ...($legacyBridge === null ? [] : ['legacy_bridge' => $legacyBridge]),
            ];
            $manifestDigest = $this->manifestDigest($manifest);
            $manifest['programs'] = (object) $manifest['programs'];
            $latestVersion = (int) AdmissionBenchmarkSet::query()->where('institution_id', $institutionId)->max('version');
            $set = AdmissionBenchmarkSet::query()->create([
                'institution_id' => $institutionId,
                'version' => $latestVersion + 1,
                'status' => 'published',
                'name' => 'CMI successor benchmark set',
                'change_reason' => $reason,
                'schema_sha256' => $expectedSchemaSha256,
                'content_sha256' => $manifestDigest,
                'predecessor_id' => $base?->id,
                'publication_manifest_json' => $manifest,
                'raw_ranges_json' => null,
                'created_by_user_id' => $freshActor->id,
                'published_by_user_id' => $freshActor->id,
                'published_at' => now(),
                'idempotency_key' => $namespacedKey,
                'import_payload_sha256' => $payloadHash,
            ]);
            $operation->forceFill(['payload' => [...$operation->payload, 'benchmark_set_id' => $set->id]])->save();
            $this->audit->handle('admission_benchmark.successor.published', [
                'benchmark_set_id' => $set->id,
                'institution_id' => $institutionId,
                'academic_cycle_id' => $lockedCycle->id,
                'version' => $set->version,
                'predecessor_id' => $base?->id,
                'content_sha256' => $manifestDigest,
                'schema_sha256' => $expectedSchemaSha256,
                'program_ids' => $programIds,
                'changed_program_ids' => array_map('intval', array_keys($pins)),
                'change_reason' => $reason,
                'idempotency_key' => $namespacedKey,
                ...($legacyBridge === null ? [] : ['legacy_bridge' => $legacyBridge]),
            ], (string) $freshActor->id);

            return $set;
        });
    }

    /** @param array<string,mixed> $bridge @return array<string,int|string> */
    private function normalizeLegacyBridge(array $bridge): array
    {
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
        if ($keys !== $expectedKeys) {
            throw new InvalidArgumentException('A legacy successor bridge must carry its exact reviewed target, source, set, activation, and mapping pins.');
        }
        foreach (['activation_id', 'set_id'] as $key) {
            if (! is_int($bridge[$key]) || $bridge[$key] < 1) {
                throw new InvalidArgumentException('A legacy successor bridge requires positive legacy set and activation identities.');
            }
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
                throw new InvalidArgumentException('A legacy successor bridge digest pin is invalid.');
            }
        }
        foreach (['target_connection', 'target_database'] as $key) {
            if (! is_string($bridge[$key]) || trim($bridge[$key]) === '' || mb_strlen($bridge[$key]) > 128) {
                throw new InvalidArgumentException('A legacy successor bridge requires exact connection and database identities.');
            }
        }

        return $bridge;
    }

    /** @param array<int|string, mixed> $pins @return array<int, array{revision_identity:string,content_sha256:string,source_sha256:string}> */
    private function normalizePins(array $pins): array
    {
        $normalized = [];
        foreach ($pins as $programId => $pin) {
            $id = filter_var((string) $programId, FILTER_VALIDATE_INT);
            if ($id === false || $id < 1 || ! is_array($pin)
                || array_diff(array_keys($pin), ['revision_identity', 'content_sha256', 'source_sha256']) !== []
                || array_diff(['revision_identity', 'content_sha256', 'source_sha256'], array_keys($pin)) !== []) {
                throw new InvalidArgumentException('A reviewed program pin has an unsupported shape.');
            }
            if (! is_string($pin['revision_identity']) || ! preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/D', $pin['revision_identity'])
                || ! is_string($pin['content_sha256']) || ! preg_match('/\A[a-f0-9]{64}\z/D', $pin['content_sha256'])
                || ! is_string($pin['source_sha256']) || ! preg_match('/\A[a-f0-9]{64}\z/D', $pin['source_sha256'])) {
                throw new InvalidArgumentException('A reviewed successor revision pin is malformed.');
            }
            $normalized[(int) $id] = [
                'revision_identity' => $pin['revision_identity'],
                'content_sha256' => $pin['content_sha256'],
                'source_sha256' => $pin['source_sha256'],
            ];
        }
        ksort($normalized, SORT_NUMERIC);

        return $normalized;
    }

    /** @param array<string,mixed> $content */
    private function assertCompleteProgramContent(array $content): void
    {
        $metrics = ['LANGUAGE', 'LOGIC', 'MEMORY', 'PROFILE_QUANT', 'PROFILE_VERBAL', 'SPATIAL', 'gwa'];
        $weights = [...$metrics, 'education_fit'];
        sort($weights, SORT_STRING);
        $categories = ['good', 'highly', 'less', 'not'];
        $weightKeys = array_keys($content['weights'] ?? []);
        $categoryKeys = array_keys($content['categories'] ?? []);
        sort($weightKeys, SORT_STRING);
        sort($categoryKeys, SORT_STRING);
        if ($weightKeys !== $weights || $categoryKeys !== $categories
            || ! is_array($content['profiles'] ?? null) || $content['profiles'] === []) {
            throw new RuntimeException('Reviewed revisions require complete categories, weights, and profile data.');
        }
        foreach ($categories as $category) {
            $metricKeys = array_keys($content['categories'][$category] ?? []);
            sort($metricKeys, SORT_STRING);
            if ($metricKeys !== $metrics) {
                throw new RuntimeException('Every reviewed category must contain all canonical score bands.');
            }
            foreach ($metrics as $metric) {
                $band = $content['categories'][$category][$metric] ?? null;
                if (! is_array($band) || array_keys($band) !== ['from', 'to']) {
                    throw new RuntimeException('Every score band must contain exact from/to boundaries.');
                }
            }
        }
        foreach ($weights as $weight) {
            if (! is_numeric($content['weights'][$weight] ?? null) || ! is_finite((float) $content['weights'][$weight])) {
                throw new RuntimeException('Every canonical model weight must be finite and present.');
            }
        }
    }

    /** @param Collection<int, AdmissionBenchmarkRevision> $history */
    private function assertActiveRevisionIsAncestor(
        AdmissionBenchmarkSet $base,
        int $programId,
        AdmissionBenchmarkRevision $candidate,
        Collection $history,
    ): void {
        $basePin = $base->publication_manifest_json['programs'][(string) $programId] ?? null;
        if (! is_array($basePin)) {
            throw new RuntimeException('A changed program has no exact pin in the current active base.');
        }
        $sourceRevision = $history->firstWhere('revision_identity', $basePin['revision_identity'] ?? null);
        if ($sourceRevision === null
            || ! hash_equals((string) ($basePin['content_sha256'] ?? ''), (string) $sourceRevision->content_sha256)
            || ! hash_equals((string) $sourceRevision->content_sha256, $this->draftProtocol->contentDigest($sourceRevision->content ?? []))) {
            throw new RuntimeException('The active predecessor revision is not an intact ancestor of this draft head.');
        }
        if ((int) $candidate->version <= (int) $sourceRevision->version) {
            throw new RuntimeException('A future publication must use a newer versioned draft revision.');
        }
    }

    /** @param array<string,mixed> $content @return list<string> */
    private function approvedExclusions(array $content, string $programCode): array
    {
        $expected = $programCode === 'BSIT' ? self::BSIT_EXCLUDED_KEYS : self::EXCLUDED_KEYS;
        sort($expected, SORT_STRING);
        $found = [];
        foreach ($content[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] as $proposal) {
            if (($proposal['pathway'] ?? null) === 'new'
                && ($proposal['source_namespace'] ?? null) === 'application-suggestions.json#shs'
                && in_array($proposal['source_key'] ?? null, $expected, true)) {
                $found[] = $proposal['source_key'];
            }
        }
        sort($found, SORT_STRING);
        if ($found !== $expected) {
            throw new RuntimeException('Initial publication must pin every exact founder-excluded relationship identity.');
        }

        return $expected;
    }

    /** @param array<string,mixed> $content @param list<string> $excluded @param string $programCode */
    private function assertApprovedProjection(array $content, array $excluded, string $programCode, bool $initial): void
    {
        $proposals = $content[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] ?? null;
        if (! is_array($proposals) || ! array_is_list($proposals)) {
            throw new RuntimeException('A successor revision is missing its validated education relationship proposals.');
        }
        $allowed = $programCode === 'BSIT' ? self::BSIT_EXCLUDED_KEYS : self::EXCLUDED_KEYS;
        $seen = [];
        $excludedSeen = [];
        $includedCount = 0;
        foreach ($proposals as $proposal) {
            $sourceKey = $proposal['source_key'] ?? null;
            $pathway = $proposal['pathway'] ?? null;
            $namespace = $proposal['source_namespace'] ?? null;
            $identity = $pathway."\0".$namespace."\0".$sourceKey;
            if (! is_string($sourceKey) || isset($seen[$identity])) {
                throw new RuntimeException('A successor revision contains a missing or duplicate exact education identity.');
            }
            $seen[$identity] = true;
            $isApprovedSource = $pathway === 'new' && $namespace === 'application-suggestions.json#shs' && in_array($sourceKey, $allowed, true);
            if ($isApprovedSource && in_array($sourceKey, $excluded, true)) {
                if (($proposal['status'] ?? null) !== 'unreviewed') {
                    throw new RuntimeException('An excluded source relationship must retain its unreviewed status.');
                }
                $excludedSeen[$sourceKey] = ($excludedSeen[$sourceKey] ?? 0) + 1;

                continue;
            }
            if (($proposal['status'] ?? null) !== 'unreviewed'
                || ! in_array($proposal['category'] ?? null, ['highly', 'good', 'less', 'not'], true)) {
                throw new RuntimeException('Every included relationship must have a reviewed category; unsupported identities remain excluded.');
            }
            $includedCount++;
        }
        if (array_diff($excluded, array_keys($excludedSeen)) !== []
            || array_diff(array_keys($excludedSeen), $excluded) !== []
            || count(array_filter($excludedSeen, static fn (int $count): bool => $count !== 1)) !== 0
            || ($initial && $includedCount !== 564)) {
            throw new RuntimeException('Relationship projection does not match the exact approved initial or successor identity set.');
        }
    }

    /** @param list<int> $programIds */
    private function isSuccessorManifest(AdmissionBenchmarkSet $set, int $cycleId, array $programIds): bool
    {
        $manifest = $set->publication_manifest_json;
        if (! is_array($manifest)
            || array_diff(array_keys($manifest), ['protocol', 'institution_id', 'academic_cycle_id', 'predecessor_id', 'programs', 'legacy_bridge']) !== []
            || array_diff(['protocol', 'institution_id', 'academic_cycle_id', 'predecessor_id', 'programs'], array_keys($manifest)) !== []
            || ($manifest['protocol'] ?? null) !== 'successor-cmi-v1'
            || (int) ($manifest['institution_id'] ?? 0) !== (int) $set->institution_id
            || (int) ($manifest['academic_cycle_id'] ?? 0) !== $cycleId
            || (($set->predecessor_id === null) !== (($manifest['predecessor_id'] ?? null) === null))
            || ($set->predecessor_id !== null && (int) ($manifest['predecessor_id'] ?? 0) !== (int) $set->predecessor_id)
            || ! is_array($manifest['programs'] ?? null)) {
            return false;
        }
        if (array_key_exists('legacy_bridge', $manifest)) {
            if (! is_array($manifest['legacy_bridge'])) {
                return false;
            }
            try {
                $bridge = $this->normalizeLegacyBridge($manifest['legacy_bridge']);
            } catch (InvalidArgumentException) {
                return false;
            }
            if ($set->predecessor_id === null || $bridge['set_id'] !== (int) $set->predecessor_id) {
                return false;
            }
        }
        $ids = array_map('intval', array_keys($manifest['programs']));
        sort($ids);
        if ($ids !== $programIds) {
            return false;
        }
        foreach ($manifest['programs'] as $pin) {
            if (! is_array($pin) || count($pin) !== 6 || ! isset($pin['draft_identity'], $pin['revision_identity'], $pin['version'], $pin['content_sha256'], $pin['source_sha256'], $pin['excluded_relationships'])) {
                return false;
            }
        }

        return true;
    }

    /** @param array<string,mixed> $manifest */
    private function manifestDigest(array $manifest): string
    {
        $canonical = $this->canonicalize($manifest);
        $canonical['programs'] = (object) $canonical['programs'];

        return hash('sha256', json_encode($canonical, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));
    }

    /** @param array<string|int,mixed> $value @return array<string|int,mixed> */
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
