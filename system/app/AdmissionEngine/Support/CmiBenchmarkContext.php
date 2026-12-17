<?php

namespace App\AdmissionEngine\Support;

use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\AdmissionBenchmarkActivation;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Admission\AdmissionBenchmarkSet;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Operation;
use App\Models\Foundation\Program;
use Illuminate\Support\Facades\DB;

final readonly class CmiBenchmarkContext
{
    public function __construct(
        private BenchmarkSuccessorDraftProtocol $protocol,
        private BenchmarkSuccessorSourceFingerprint $sourceFingerprint,
    ) {}

    /** @return array<string, mixed>|null */
    public function forAttempt(AdmissionAttempt $attempt): ?array
    {
        $institutionId = (int) $attempt->institution_id;
        $cycleId = (int) $attempt->academic_cycle_id;
        if ($institutionId < 1 || $cycleId < 1) {
            return null;
        }

        $cycle = AcademicCycle::query()->whereKey($cycleId)
            ->where('institution_id', $institutionId)->first();
        if ($cycle === null) {
            return null;
        }

        return $this->forScope($institutionId, $cycle);
    }

    /** @return array<string, mixed>|null */
    public function forProgram(Program $program, AcademicCycle $cycle): ?array
    {
        $institutionId = (int) $program->institution_id;
        if ($institutionId < 1 || (int) $cycle->institution_id !== $institutionId
            || ! $program->is_active || ! $program->is_admission_offered) {
            return null;
        }

        $currentProgram = Program::query()->whereKey($program->getKey())
            ->where('institution_id', $institutionId)
            ->where('is_active', true)->where('is_admission_offered', true)->first();
        $currentCycle = AcademicCycle::query()->whereKey($cycle->getKey())
            ->where('institution_id', $institutionId)->first();
        if ($currentProgram === null || $currentCycle === null) {
            return null;
        }

        return $this->forScope($institutionId, $currentCycle);
    }

    /** @param list<string> $excludedRelationshipKeys */
    public function projectPublishedRevision(
        AdmissionBenchmarkRevision $revision,
        array $excludedRelationshipKeys,
    ): AdmissionBenchmarkRevision {
        $projected = clone $revision;
        $content = is_array($revision->content) ? $revision->content : [];
        $proposals = $content[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] ?? [];
        $proposals = is_array($proposals) ? $proposals : [];
        $content[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] = array_values(array_filter(
            $proposals,
            static fn (mixed $proposal): bool => ! is_array($proposal)
                || ! in_array($proposal['source_key'] ?? null, $excludedRelationshipKeys, true)
                || ($proposal['pathway'] ?? null) !== 'new'
                || ($proposal['source_namespace'] ?? null) !== 'application-suggestions.json#shs',
        ));
        $projected->setAttribute('content', $content);

        return $projected;
    }

    public function isFictional(AdmissionAttempt $attempt): bool
    {
        if ($attempt->practice_fixture_set_id !== null) {
            return true;
        }

        $payload = is_array($attempt->payload) ? $attempt->payload : [];
        if (($payload['cmi_data_kind'] ?? null) === 'fictional') {
            return true;
        }

        return ($payload['synthetic_cmi_fixture'] ?? null) === SyntheticCmiDataset::ATTEMPT_FIXTURE_MARKER;
    }

    /** @return array<string, mixed>|null */
    public function forDraftPreview(AdmissionAttempt $attempt): ?array
    {
        $institutionId = (int) $attempt->institution_id;
        $cycleId = (int) $attempt->academic_cycle_id;
        if ($institutionId < 1 || $cycleId < 1) {
            return null;
        }
        $cycle = AcademicCycle::query()->whereKey($cycleId)->where('institution_id', $institutionId)->first();

        return $cycle === null ? null : $this->draftScope($institutionId, $cycle);
    }
    /** Current published pin for an independent selected-course comparison only. @return array<string, mixed>|null */
    public function forActiveSelectedProgram(AdmissionAttempt $attempt, Program $program): ?array
    {
        $institutionId = (int) $attempt->institution_id;
        $cycleId = (int) $attempt->academic_cycle_id;
        if ($institutionId < 1 || $cycleId < 1 || (int) $program->institution_id !== $institutionId
            || ! $program->is_active || ! $program->is_admission_offered) {
            return null;
        }

        $cycle = AcademicCycle::query()->whereKey($cycleId)
            ->where('institution_id', $institutionId)->where('is_active', true)->first();
        $currentProgram = Program::query()->whereKey($program->getKey())
            ->where('institution_id', $institutionId)
            ->where('is_active', true)->where('is_admission_offered', true)->first();
        $activation = $cycle === null ? null : AdmissionBenchmarkActivation::currentForCycle($cycleId);
        $set = $activation?->benchmarkSet;
        if ($cycle === null || $currentProgram === null || $activation === null || $set === null
            || ! is_array($set->publication_manifest_json)
            || ($set->publication_manifest_json['protocol'] ?? null) !== 'successor-cmi-v1') {
            return null;
        }

        return $this->publishedScope($institutionId, $cycle, $activation, $set, (int) $currentProgram->getKey());
    }

    /** Explicit saved-draft preview source; ordinary active reads use the published activation. @return array<string, mixed>|null */
    public function forSelectedProgram(AdmissionAttempt $attempt, Program $program): ?array
    {
        $institutionId = (int) $attempt->institution_id;
        $cycleId = (int) $attempt->academic_cycle_id;
        if ($institutionId < 1 || $cycleId < 1 || (int) $program->institution_id !== $institutionId
            || ! $program->is_active || ! $program->is_admission_offered) {
            return null;
        }

        $cycle = AcademicCycle::query()->whereKey($cycleId)
            ->where('institution_id', $institutionId)->where('is_active', true)->first();
        $draft = AdmissionBenchmarkDraft::query()
            ->where('institution_id', $institutionId)
            ->where('academic_cycle_id', $cycleId)
            ->where('program_id', $program->getKey())
            ->where('draft_protocol', 'incomplete_successor')
            ->first();
        if ($cycle === null || $draft === null) {
            return null;
        }
        $revision = $this->protocol->assertCurrentChain($draft);
        if ($revision === null) {
            return null;
        }

        $pin = [
            'program_id' => (int) $program->getKey(),
            'draft_identity' => (string) $draft->draft_identity,
            'revision_identity' => (string) $revision->revision_identity,
            'content_sha256' => (string) $revision->content_sha256,
            'version' => (int) $revision->version,
        ];

        return [
            'institution_id' => $institutionId,
            'academic_cycle_id' => $cycleId,
            'program_ids' => [(int) $program->getKey()],
            'baseline_sources' => [$pin],
            'education_by_attempt' => [],
            'manifest_sha256' => null,
            'is_published_successor' => false,
        ];
    }

    public function recordedOnly(AdmissionAttempt $attempt): bool
    {
        $payload = is_array($attempt->payload) ? $attempt->payload : [];
        if (config('admission_engine.cmi_enabled', false) === true
            || ($payload['cmi_contract'] ?? null) === CmiDefinition::IDENTITY
            || $this->isFictional($attempt)) {
            return true;
        }

        return Operation::query()->where('type', CmiEvaluationCommandStore::TYPE)
            ->where('payload->scope->attempt_id', (int) $attempt->getKey())->exists();
    }

    /** @return array<string, mixed>|null */
    private function forScope(int $institutionId, AcademicCycle $cycle): ?array
    {
        $activation = AdmissionBenchmarkActivation::currentForCycle((int) $cycle->getKey());
        if ($activation === null) {
            $hasUnactivatedSuccessor = AdmissionBenchmarkSet::query()
                ->where('institution_id', $institutionId)
                ->get(['publication_manifest_json'])
                ->contains(static fn (AdmissionBenchmarkSet $candidate): bool => is_array($candidate->publication_manifest_json)
                    && ($candidate->publication_manifest_json['protocol'] ?? null) === 'successor-cmi-v1'
                    && (int) ($candidate->publication_manifest_json['academic_cycle_id'] ?? 0) === (int) $cycle->getKey());

            $hasSuccessorDrafts = AdmissionBenchmarkDraft::query()
                ->where('institution_id', $institutionId)
                ->where('academic_cycle_id', $cycle->getKey())
                ->where('draft_protocol', 'incomplete_successor')
                ->exists();

            return $hasUnactivatedSuccessor || $hasSuccessorDrafts
                ? null
                : $this->draftScope($institutionId, $cycle);
        }
        $set = $activation->benchmarkSet;
        if ($set !== null && is_array($set->publication_manifest_json)
            && ($set->publication_manifest_json['protocol'] ?? null) === 'successor-cmi-v1') {
            return $this->publishedScope($institutionId, $cycle, $activation, $set);
        }

        return null;
    }

    /** @return array<string, mixed>|null */
    private function publishedScope(
        int $institutionId,
        AcademicCycle $cycle,
        AdmissionBenchmarkActivation $activation,
        AdmissionBenchmarkSet $set,
        ?int $selectedProgramId = null,
    ): ?array {
        $cycleId = (int) $cycle->getKey();
        $manifest = $set->publication_manifest_json;
        $manifestKeys = array_keys($manifest);
        sort($manifestKeys, SORT_STRING);
        $expectedManifestKeys = ['academic_cycle_id', 'institution_id', 'predecessor_id', 'programs', 'protocol'];
        if (array_key_exists('legacy_bridge', $manifest)) {
            $expectedManifestKeys[] = 'legacy_bridge';
        }
        sort($expectedManifestKeys, SORT_STRING);
        if ($manifestKeys !== $expectedManifestKeys
            || (array_key_exists('legacy_bridge', $manifest) && ! $this->validLegacyBridgeMetadata($manifest['legacy_bridge'], $set))
            || (int) $set->institution_id !== $institutionId
            || (int) ($manifest['academic_cycle_id'] ?? 0) !== $cycleId
            || ! array_key_exists('institution_id', $manifest)
            || (int) $manifest['institution_id'] !== $institutionId
            || ! array_key_exists('predecessor_id', $manifest)
            || ($manifest['predecessor_id'] ?? null) !== ($set->predecessor_id === null ? null : (int) $set->predecessor_id)
            || ((int) $set->version === 1 && $set->predecessor_id !== null)
            || ((int) $set->version > 1 && $set->predecessor_id === null)
            || (int) $activation->institution_id !== $institutionId
            || (int) $activation->academic_cycle_id !== $cycleId
            || (int) $activation->benchmark_set_id !== (int) $set->getKey()
            || $set->status !== 'published'
            || ! is_array($manifest['programs'] ?? null)) {
            return null;
        }

        $programs = Program::query()->where('institution_id', $institutionId)
            ->where('is_active', true)->where('is_admission_offered', true)->orderBy('id')->get();
        if ($programs->count() !== 13) {
            return null;
        }
        $programById = $programs->keyBy(static fn (Program $program): string => (string) $program->getKey());
        $pins = $manifest['programs'];
        $programKeys = array_keys($pins);
        sort($programKeys, SORT_STRING);
        $expectedKeys = $programById->keys()->all();
        sort($expectedKeys, SORT_STRING);
        if ($programKeys !== $expectedKeys || ! hash_equals(
            (string) $set->content_sha256,
            $this->canonicalManifestDigest($manifest),
        )) {
            return null;
        }
        if ($selectedProgramId !== null && ! $programById->has((string) $selectedProgramId)) {
            return null;
        }
        $verifiedPrograms = $selectedProgramId === null
            ? $programs
            : $programs->filter(static fn (Program $program): bool => (int) $program->getKey() === $selectedProgramId);

        $draftRows = DB::table((new AdmissionBenchmarkDraft)->getTable())
            ->where('institution_id', $institutionId)
            ->where('academic_cycle_id', $cycleId)
            ->where('draft_protocol', 'incomplete_successor')
            ->whereIn('draft_identity', array_values(array_filter(array_map(
                static fn (mixed $pin): mixed => is_array($pin) ? ($pin['draft_identity'] ?? null) : null,
                $pins,
            ), 'is_string')))
            ->orderBy('id')->get([
                'id', 'institution_id', 'academic_cycle_id', 'program_id', 'draft_identity',
                'draft_protocol', 'target_definition_identity', 'feature_schema_digest', 'current_version',
            ]);
        $draftIds = $draftRows->pluck('id')->all();
        $revisionColumns = [
            'id', 'draft_id', 'version', 'revision_identity', 'authoring_version', 'digest_version',
            'target_definition_identity', 'feature_schema_digest', 'feature_schema_json', 'content_sha256',
            'predecessor_revision_id', 'predecessor_sha256',
        ];
        $usesDatabaseContentHash = DB::connection()->getDriverName() === 'pgsql';
        $revisionQuery = DB::table((new AdmissionBenchmarkRevision)->getTable())
            ->whereIn('draft_id', $draftIds)->orderBy('draft_id')->orderBy('version');
        $revisionRows = $draftIds === []
            ? collect()
            : (clone $revisionQuery)->get([
                ...$revisionColumns,
                $usesDatabaseContentHash
                    ? DB::raw("encode(sha256(convert_to(content::text, 'UTF8')), 'hex') as raw_content_sha256")
                    : 'content',
            ]);
        $snapshotHasher = hash_init('sha256');
        hash_update($snapshotHasher, json_encode([
            'institution_id' => $institutionId,
            'academic_cycle_id' => $cycleId,
            'draft_count' => $draftRows->count(),
            'revision_count' => $revisionRows->count(),
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
        foreach ($draftRows as $row) {
            $serializedRow = json_encode(['draft', (array) $row], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
            hash_update($snapshotHasher, pack('N', strlen($serializedRow)).$serializedRow);
        }
        foreach ($revisionRows as $row) {
            $serializedRow = json_encode(['revision', (array) $row], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
            hash_update($snapshotHasher, pack('N', strlen($serializedRow)).$serializedRow);
        }
        $snapshotKey = hash_final($snapshotHasher);
        $requestCache = once(static fn (): \stdClass => new \stdClass);
        $requestCache->publishedRowSnapshots ??= [];
        if (! isset($requestCache->publishedRowSnapshots[$snapshotKey])) {
            if ($usesDatabaseContentHash && $revisionRows->isNotEmpty()) {
                $fullRows = (clone $revisionQuery)->get([...$revisionColumns, 'content'])->keyBy('id');
                if ($fullRows->count() !== $revisionRows->count()) {
                    return null;
                }
                foreach ($revisionRows as $row) {
                    $full = $fullRows->get($row->id);
                    if ($full === null || ! hash_equals((string) $row->raw_content_sha256, hash('sha256', (string) $full->content))) {
                        return null;
                    }
                    foreach ($revisionColumns as $column) {
                        if ($row->{$column} !== $full->{$column}) {
                            return null;
                        }
                    }
                }
                $revisionRows = $fullRows->values();
            }
            $draftsByIdentity = [];
            foreach ($draftRows as $row) {
                $draft = new AdmissionBenchmarkDraft;
                $draft->setRawAttributes((array) $row, true);
                $draftsByIdentity[(string) $draft->draft_identity] = $draft;
            }
            $revisionsByDraftId = [];
            foreach ($revisionRows as $row) {
                $revision = new AdmissionBenchmarkRevision;
                $revision->setRawAttributes((array) $row, true);
                $revisionsByDraftId[(int) $revision->draft_id][] = $revision;
            }
            if (count($requestCache->publishedRowSnapshots) >= 2) {
                array_shift($requestCache->publishedRowSnapshots);
            }
            $requestCache->publishedRowSnapshots[$snapshotKey] = [
                'drafts' => $draftsByIdentity,
                'revisions' => $revisionsByDraftId,
            ];
        }
        $snapshot = $requestCache->publishedRowSnapshots[$snapshotKey];

        $verifiedSources = [];
        foreach ($verifiedPrograms as $program) {
            $programId = (int) $program->getKey();
            $pin = $pins[(string) $programId] ?? null;
            if (! is_array($pin) || ! $this->validPin($pin)) {
                return null;
            }
            $draft = $snapshot['drafts'][(string) $pin['draft_identity']] ?? null;
            if ($draft === null || (int) $draft->program_id !== $programId) {
                return null;
            }
            $revisions = collect($snapshot['revisions'][(int) $draft->getKey()] ?? [])
                ->filter(static fn (AdmissionBenchmarkRevision $revision): bool => (int) $revision->version <= (int) $pin['version'])
                ->values();
            try {
                $revision = $this->protocol->verifiedPublishedRevision($draft, $pin, $revisions, $snapshotKey);
            } catch (BenchmarkDraftConflict) {
                return null;
            }
            $revisionId = (int) $revision->getKey();
            if (! array_key_exists($revisionId, $snapshot['contents'] ?? [])) {
                $snapshot['contents'][$revisionId] = $revision->content ?? [];
                $requestCache->publishedRowSnapshots[$snapshotKey] = $snapshot;
            }
            $revisionContent = $snapshot['contents'][$revisionId];
            $sourceProposals = $revisionContent[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] ?? null;
            if (! is_array($sourceProposals)) {
                return null;
            }
            $verifiedSources[$programId] = [
                'draft' => $draft,
                'revision' => $revision,
                'revision_content' => $revisionContent,
                'source_proposals' => $sourceProposals,
                'pin' => $pin,
                'program' => $program,
            ];
        }

        try {
            $proposalLists = [];
            foreach ($verifiedSources as $programId => $source) {
                $proposalLists['program-'.$programId] = $source['source_proposals'];
            }
            $sourceDigests = $this->sourceFingerprint->digests($institutionId, $proposalLists);
        } catch (\InvalidArgumentException|\RuntimeException) {
            return null;
        }

        $baselineSources = [];
        foreach ($verifiedSources as $programId => $source) {
            /** @var AdmissionBenchmarkDraft $draft */
            $draft = $source['draft'];
            /** @var AdmissionBenchmarkRevision $revision */
            $revision = $source['revision'];
            /** @var Program $program */
            $program = $source['program'];
            $pin = $source['pin'];
            if (! hash_equals((string) $pin['source_sha256'], (string) ($sourceDigests['program-'.$programId] ?? ''))
                || (int) $revision->version !== (int) $pin['version']
                || ! hash_equals((string) $revision->content_sha256, (string) $pin['content_sha256'])
                || ! $this->validPublishedRelationships($source['revision_content'], $pin['excluded_relationships'], (string) $program->code, (int) $set->version === 1)) {
                return null;
            }
            $baselineSources[] = [
                'program_id' => (int) $programId,
                'draft_identity' => (string) $draft->draft_identity,
                'revision_identity' => (string) $revision->revision_identity,
                'content_sha256' => (string) $revision->content_sha256,
                'version' => (int) $revision->version,
                'excluded_relationships' => $pin['excluded_relationships'],
            ];
        }

        $publishedDigest = hash('sha256', json_encode([
            'set_id' => (int) $set->getKey(),
            'set_version' => (int) $set->version,
            'set_content_sha256' => (string) $set->content_sha256,
            'activation_id' => (int) $activation->getKey(),
            'activation_sequence' => (int) $activation->sequence,
            'manifest' => $manifest,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
        $programIds = $verifiedPrograms->map(static fn (Program $program): int => (int) $program->getKey())->all();
        $scopeIdentity = "institution-{$institutionId}-cycle-{$cycleId}";

        return [
            'institution_id' => $institutionId,
            'academic_cycle_id' => $cycleId,
            'program_ids' => $programIds,
            'baseline_sources' => $baselineSources,
            'missing_program_ids' => [],
            'dataset_identity' => "successor-cmi-v1:{$scopeIdentity}:{$set->getKey()}:{$activation->getKey()}",
            'manifest_sha256' => $publishedDigest,
            'operation_id' => "successor-cmi-context:{$scopeIdentity}:{$publishedDigest}",
            'complete' => $selectedProgramId === null,
            'publication_manifest' => $manifest,
            'publication_manifest_sha256' => (string) $set->content_sha256,
            'benchmark_set_id' => (int) $set->getKey(),
            'benchmark_set_version' => (int) $set->version,
            'activation_id' => (int) $activation->getKey(),
            'is_published_successor' => true,
        ];
    }

    private function validLegacyBridgeMetadata(mixed $bridge, AdmissionBenchmarkSet $set): bool
    {
        if (! is_array($bridge)) {
            return false;
        }
        $expectedKeys = [
            'activation_id', 'set_id', 'set_content_sha256', 'source_package_sha256',
            'source_database_identity_sha256', 'target_database_identity_sha256',
            'catalog_mapping_sha256', 'reviewed_plan_sha256', 'target_connection', 'target_database',
        ];
        $keys = array_keys($bridge);
        sort($keys, SORT_STRING);
        sort($expectedKeys, SORT_STRING);
        if ($keys !== $expectedKeys
            || ! is_int($bridge['activation_id']) || $bridge['activation_id'] < 1
            || ! is_int($bridge['set_id']) || $bridge['set_id'] < 1
            || $set->predecessor_id === null
            || $bridge['set_id'] !== (int) $set->predecessor_id) {
            return false;
        }
        foreach ([
            'set_content_sha256', 'source_package_sha256', 'source_database_identity_sha256',
            'target_database_identity_sha256', 'catalog_mapping_sha256', 'reviewed_plan_sha256',
        ] as $key) {
            if (! is_string($bridge[$key]) || preg_match('/\\A[a-f0-9]{64}\\z/D', $bridge[$key]) !== 1) {
                return false;
            }
        }

        return is_string($bridge['target_connection']) && $bridge['target_connection'] !== ''
            && is_string($bridge['target_database']) && $bridge['target_database'] !== '';
    }

    /** @param array<string,mixed> $pin */
    private function validPin(array $pin): bool
    {
        $pinKeys = array_keys($pin);
        sort($pinKeys, SORT_STRING);
        $expectedPinKeys = ['content_sha256', 'draft_identity', 'excluded_relationships', 'revision_identity', 'source_sha256', 'version'];
        sort($expectedPinKeys, SORT_STRING);

        return $pinKeys === $expectedPinKeys
            && is_string($pin['draft_identity'] ?? null) && $pin['draft_identity'] !== ''
            && is_string($pin['revision_identity'] ?? null) && $pin['revision_identity'] !== ''
            && is_int($pin['version'] ?? null) && $pin['version'] > 0
            && is_string($pin['content_sha256'] ?? null) && preg_match('/^[a-f0-9]{64}$/', $pin['content_sha256']) === 1
            && is_string($pin['source_sha256'] ?? null) && preg_match('/^[a-f0-9]{64}$/', $pin['source_sha256']) === 1
            && is_array($pin['excluded_relationships'] ?? null)
            && array_is_list($pin['excluded_relationships']);
    }

    /** @param array<string,mixed> $content @param list<string> $excluded */
    private function validPublishedRelationships(array $content, array $excluded, string $programCode, bool $initial): bool
    {
        $expectedKeys = $programCode === 'BSIT'
            ? ['current-sshs-academic', 'current-sshs-techpro', 'legacy-tvl-ict-css-nc2']
            : ['current-sshs-academic', 'current-sshs-techpro'];
        if (! array_is_list($excluded) || count(array_filter($excluded, 'is_string')) !== count($excluded)) {
            return false;
        }
        $actualKeys = $excluded;
        sort($actualKeys, SORT_STRING);
        sort($expectedKeys, SORT_STRING);
        if ($actualKeys !== $expectedKeys) {
            return false;
        }
        $expectedExcluded = array_map(static fn (string $key): array => [
            'pathway' => 'new',
            'source_namespace' => 'application-suggestions.json#shs',
            'source_key' => $key,
        ], $expectedKeys);
        $proposals = $content[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] ?? null;
        if (! is_array($proposals)) {
            return false;
        }
        $identities = [];
        $excludedFound = [];
        foreach ($proposals as $proposal) {
            if (! is_array($proposal) || ! is_string($proposal['pathway'] ?? null)
                || ! is_string($proposal['source_namespace'] ?? null) || ! is_string($proposal['source_key'] ?? null)) {
                return false;
            }
            $identity = [$proposal['pathway'], $proposal['source_namespace'], $proposal['source_key']];
            $identityKey = implode("\0", $identity);
            if (isset($identities[$identityKey])) {
                return false;
            }
            $identities[$identityKey] = true;
            foreach ($expectedExcluded as $excludedIdentity) {
                if ($identity === array_values($excludedIdentity)) {
                    $excludedFound[] = $identity;
                }
            }
        }
        if (! $initial) {
            return true;
        }
        $expectedCount = $programCode === 'BSIT' ? 567 : 566;

        return count($proposals) === $expectedCount && count($excludedFound) === count($expectedExcluded);
    }

    /** @param array<string,mixed> $manifest */
    private function canonicalManifestDigest(array $manifest): string
    {
        $canonical = $this->canonicalize($manifest);
        $programs = $canonical['programs'];
        ksort($programs, SORT_STRING);
        $canonical['programs'] = (object) $programs;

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

    /** @return array<string, mixed>|null */
    private function draftScope(int $institutionId, AcademicCycle $cycle): ?array
    {
        $cycleId = (int) $cycle->getKey();
        $programs = Program::query()->where('institution_id', $institutionId)
            ->where('is_active', true)->where('is_admission_offered', true)
            ->orderBy('id')->get(['id']);
        if ($programs->isEmpty()) {
            return null;
        }

        $programIds = $programs->map(static fn (Program $program): int => (int) $program->getKey())->all();
        $drafts = AdmissionBenchmarkDraft::query()->where('institution_id', $institutionId)
            ->where('academic_cycle_id', $cycleId)->whereIn('program_id', $programIds)
            ->where('draft_protocol', 'incomplete_successor')->orderBy('program_id')->get()->keyBy('program_id');

        $baselineSources = [];
        $missingProgramIds = [];
        foreach ($programIds as $programId) {
            /** @var AdmissionBenchmarkDraft|null $draft */
            $draft = $drafts->get($programId);
            if ($draft === null) {
                $missingProgramIds[] = $programId;

                continue;
            }

            $revision = $this->protocol->assertCurrentChain($draft);
            if ($revision === null) {
                $missingProgramIds[] = $programId;

                continue;
            }

            $baselineSources[] = [
                'program_id' => $programId,
                'draft_identity' => (string) $draft->draft_identity,
                'revision_identity' => (string) $revision->revision_identity,
                'content_sha256' => (string) $revision->content_sha256,
                'version' => (int) $revision->version,
            ];
        }

        $manifest = [
            'institution_id' => $institutionId,
            'academic_cycle_id' => $cycleId,
            'program_ids' => $programIds,
            'baseline_sources' => $baselineSources,
            'missing_program_ids' => $missingProgramIds,
        ];
        $manifestJson = json_encode($manifest, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $manifestSha256 = hash('sha256', $manifestJson);
        $scopeIdentity = "institution-{$institutionId}-cycle-{$cycleId}";

        return [
            ...$manifest,
            'dataset_identity' => "cmi-current-offering:{$scopeIdentity}:{$manifestSha256}",
            'manifest_sha256' => $manifestSha256,
            'operation_id' => "cmi-context:{$scopeIdentity}:{$manifestSha256}",
            'complete' => $missingProgramIds === [],
            'is_published_successor' => false,
        ];
    }
}
