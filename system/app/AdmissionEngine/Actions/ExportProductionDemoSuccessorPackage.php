<?php

namespace App\AdmissionEngine\Actions;

use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Queries\PreviewSuccessorBenchmarkPackage;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftContent;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftProtocol;
use App\AdmissionEngine\Support\BenchmarkSuccessorSourceFingerprint;
use App\AdmissionEngine\Support\ProductionDemoProfileEquivalence;
use App\AdmissionEngine\Support\ProductionDemoSuccessorPackage;
use App\AdmissionEngine\Support\SyntheticBenchmarkProfileGenerator;
use App\AdmissionEngine\Support\UnreviewedCmiDefaults;
use App\Authorization\CapabilityCatalog;
use App\Authorization\GovernanceAuthorizer;
use App\Foundation\Actions\RecordAuditEvent;
use App\Foundation\Support\HandoffSeedTarget;
use App\Models\Admission\AdmissionBenchmarkActivation;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkSet;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

final readonly class ExportProductionDemoSuccessorPackage
{
    public function __construct(
        private PreviewSuccessorBenchmarkPackage $preview,
        private GovernanceAuthorizer $authorization,
        private BenchmarkSuccessorDraftProtocol $protocol,
        private BenchmarkSuccessorSourceFingerprint $fingerprints,
        private SyntheticBenchmarkProfileGenerator $profiles,
        private ProductionDemoSuccessorPackage $package,
        private UnreviewedCmiDefaults $defaults,
        private RecordAuditEvent $audit,
    ) {}

    /** @return array<string,mixed> */
    public function handle(User $actor, AcademicCycle $cycle, string $expectedDatabase): array
    {
        return DB::transaction(function () use ($actor, $cycle, $expectedDatabase): array {
            $database = (string) DB::connection()->getDatabaseName();
            if (! app()->runningInConsole() || ! app()->environment(['local', 'testing', 'production'])
                || $database !== $expectedDatabase || $expectedDatabase === ''
                || ! HandoffSeedTarget::isRequested()) {
                throw new AuthorizationException('Source export is restricted to the explicitly pinned private synthetic source database.');
            }
            HandoffSeedTarget::assertVerified();
            if (HandoffSeedTarget::institutionCode() !== 'SYN-INST-001') {
                throw new AuthorizationException('The source export target is not the verified synthetic institution.');
            }

            $institution = Institution::query()->whereKey($cycle->institution_id)->lockForUpdate()->firstOrFail();
            if ($institution->code !== HandoffSeedTarget::institutionCode()) {
                throw new AuthorizationException('The source cycle is outside the verified synthetic institution.');
            }
            $review = $this->preview->handle($actor, $cycle);
            if (($review['status'] ?? null) !== 'success' || count($review['programs'] ?? []) !== 13
                || ! collect($review['programs'])->every(static fn (array $program): bool => ($program['ready'] ?? false) === true && ($program['changed'] ?? true) === false)
                || ($review['active_summary']['relationships'] ?? null) !== 7332) {
                throw new BenchmarkDraftConflict('source_package_not_ready', 'The source cycle is not the unchanged exact complete published 7,332-relationship package.');
            }
            $activation = AdmissionBenchmarkActivation::currentForCycle((int) $cycle->id);
            if ($activation === null) {
                throw new BenchmarkDraftConflict('source_activation_missing', 'The exact source package must already be separately active.');
            }
            $set = AdmissionBenchmarkSet::query()->whereKey($activation->benchmark_set_id)->firstOrFail();
            if ((int) $set->institution_id !== (int) $institution->id || $set->status !== 'published'
                || ! is_array($set->publication_manifest_json)
                || ($set->publication_manifest_json['protocol'] ?? null) !== 'successor-cmi-v1'
                || (int) ($set->publication_manifest_json['academic_cycle_id'] ?? 0) !== (int) $cycle->id
                || ! hash_equals((string) $set->content_sha256, $set->computedContentDigest())
                || ! hash_equals((string) $set->schema_sha256, $set->computedSchemaDigest())) {
                throw new BenchmarkDraftConflict('source_set_integrity_failure', 'The active source publication failed its exact scope or integrity check.');
            }

            $codes = ProductionDemoSuccessorPackage::PROGRAM_CODES;
            $programs = Program::query()->where('institution_id', $institution->id)
                ->whereIn('code', $codes)->where('is_active', true)->where('is_admission_offered', true)->get()->keyBy('code');
            if ($programs->count() !== 13 || array_diff($codes, $programs->keys()->all()) !== []) {
                throw new BenchmarkDraftConflict('source_program_scope_changed', 'The source institution no longer has the exact 13 active offered programs.');
            }

            $manifest = $set->publication_manifest_json;
            $sourceProgramPayloads = [];
            foreach ($codes as $code) {
                $program = $programs->get($code);
                $pin = $manifest['programs'][(string) $program->id] ?? null;
                if (! is_array($pin) || ! isset($pin['revision_identity'], $pin['content_sha256'], $pin['source_sha256'], $pin['excluded_relationships'])
                    || count($manifest['programs'] ?? []) !== 13) {
                    throw new BenchmarkDraftConflict('source_manifest_incomplete', "The active source manifest is missing its {$code} pin or exact 13-program scope.");
                }
                $this->authorization->authorize($actor, CapabilityCatalog::ADMISSION_BENCHMARK_PUBLISH, $program, $cycle, true);
                $draft = AdmissionBenchmarkDraft::query()->where('institution_id', $institution->id)
                    ->where('academic_cycle_id', $cycle->id)->where('program_id', $program->id)
                    ->where('draft_protocol', 'incomplete_successor')->firstOrFail();
                $history = $this->protocol->verifiedCurrentChain($draft);
                $revision = $history['current'];
                if ($revision === null || $revision->revision_identity !== $pin['revision_identity']
                    || ! hash_equals((string) $revision->content_sha256, (string) $pin['content_sha256'])
                    || ! hash_equals((string) $revision->content_sha256, $this->protocol->contentDigest($revision->content ?? []))
                    || ! hash_equals((string) $set->schema_sha256, (string) $revision->feature_schema_digest)
                    || ! hash_equals((string) $pin['source_sha256'], $this->fingerprints->digest((int) $institution->id, $revision->content[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] ?? []))) {
                    throw new BenchmarkDraftConflict('source_revision_stale', "The active {$code} source revision or catalog fingerprint changed after publication.");
                }
                if ($revision->authoring_version !== 'successor-json-v6' || $revision->version !== 3 || $revision->version !== (int) $pin['version']) {
                    throw new BenchmarkDraftConflict('source_revision_invalid', "The active {$code} source revision is not a complete current successor head.");
                }
                BenchmarkSuccessorDraftContent::validate($revision->content ?? [], 'successor-json-v6');

                $baseRevision = $history['revisions']->firstWhere('version', (int) $revision->version - 1);
                if ($baseRevision === null || $baseRevision->authoring_version !== 'successor-json-v6'
                    || ! hash_equals((string) $baseRevision->content_sha256, $this->protocol->contentDigest($baseRevision->content ?? []))) {
                    throw new BenchmarkDraftConflict('source_profile_base_missing', "The {$code} generator source revision is unavailable or invalid.");
                }
                $sourceBaseContent = $baseRevision->content ?? [];
                $finalBase = $revision->content ?? [];
                foreach ([BenchmarkSuccessorDraftContent::PROFILES, BenchmarkSuccessorDraftContent::SYNTHETIC_GENERATION,
                    BenchmarkSuccessorDraftContent::SYNTHETIC_CONTEXT, BenchmarkSuccessorDraftContent::UNREVIEWED_IDENTITIES] as $field) {
                    unset($finalBase[$field]);
                }
                $defaults = $this->defaults->forProgram($code);
                $expectedBase = [
                    'categories' => $defaults['categories'],
                    'weights' => $defaults['weights'],
                    BenchmarkSuccessorDraftContent::DRAFT_PROPOSAL => $defaults['draft_proposal'],
                    BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS => $defaults['education_relationship_proposals'],
                ];
                if (! hash_equals($this->protocol->contentDigest($sourceBaseContent), $this->protocol->contentDigest($expectedBase))) {
                    throw new BenchmarkDraftConflict('source_defaults_not_canonical', "The {$code} source revision is not the exact maintained exportable default package.");
                }
                if (! hash_equals($this->protocol->contentDigest($sourceBaseContent), $this->protocol->contentDigest($finalBase))) {
                    throw new BenchmarkDraftConflict('source_profile_base_changed', "The {$code} profiles are not generated from the pinned canonical base revision.");
                }
                $generated = $this->profiles->generate($sourceBaseContent, ProductionDemoSuccessorPackage::PROFILE_SETTINGS,
                    (string) $baseRevision->revision_identity, (string) $baseRevision->content_sha256);
                $this->assertGeneratedProfiles($revision->content[BenchmarkSuccessorDraftContent::PROFILES] ?? [], $generated['candidates']);

                $sourceProgramPayloads[$code] = [
                    'source_program_id' => (int) $program->id,
                    'source_revision_id' => (int) $revision->id,
                    'source_revision_identity' => (string) $revision->revision_identity,
                    'source_revision_version' => (int) $revision->version,
                    'source_content_sha256' => (string) $revision->content_sha256,
                    'source_fingerprint_sha256' => (string) $pin['source_sha256'],
                    'schema_sha256' => (string) $revision->feature_schema_digest,
                    'excluded_relationships' => $pin['excluded_relationships'],
                    'content' => $revision->content,
                ];
            }
            $catalogIdentities = $this->catalogIdentities($sourceProgramPayloads, $institution);

            $payload = [
                'format' => ProductionDemoSuccessorPackage::FORMAT,
                'source' => [
                    'database' => $database,
                    'database_identity_sha256' => $this->package->currentDatabaseIdentityDigest(),
                    'institution_id' => (int) $institution->id,
                    'institution_code' => (string) $institution->code,
                    'cycle_id' => (int) $cycle->id,
                    'cycle_code' => (string) $cycle->code,
                    'export_actor_id' => (int) $actor->id,
                    'set_id' => (int) $set->id,
                    'set_version' => (int) $set->version,
                    'set_content_sha256' => (string) $set->content_sha256,
                    'schema_sha256' => (string) $set->schema_sha256,
                    'activation_id' => (int) $activation->id,
                ],
                'catalog_identities' => $catalogIdentities ?? [],
                'programs' => $sourceProgramPayloads,
            ];
            $package = $this->package->seal($payload);
            $this->package->verify($package, (string) $package['package_sha256']);
            $this->audit->handle('admission_benchmark.production_demo.source_exported', [
                'source_package_sha256' => $package['package_sha256'],
                'source_institution_id' => $institution->id,
                'source_cycle_id' => $cycle->id,
                'source_set_id' => $set->id,
                'source_activation_id' => $activation->id,
                'program_codes' => $codes,
                'relationship_count' => 7332,
            ], (string) $actor->id);

            return $package;
        });
    }

    /** @param array<string,array<string,mixed>> $programs @return list<array<string,mixed>> */
    private function catalogIdentities(array $programs, Institution $institution): array
    {
        $identities = [];
        foreach ($programs as $programCode => $program) {
            $excludedKeys = $this->package->expectedExclusions((string) $programCode);
            foreach ($program['content'][BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] as $proposal) {
                $pathway = $proposal['pathway'] === 'new' ? 'strands' : 'previous_courses';
                $namespace = (string) $proposal['source_namespace'];
                $sourceKey = (string) $proposal['source_key'];
                $tuple = $pathway."\0".$namespace."\0".$sourceKey;
                $isExcluded = $pathway === 'strands'
                    && $namespace === 'application-suggestions.json#shs'
                    && in_array($sourceKey, $excludedKeys, true);
                $identities[$tuple] ??= [
                    'pathway' => $pathway,
                    'source_namespace' => $namespace,
                    'source_key' => $sourceKey,
                    'included' => false,
                ];
                if (! $isExcluded) {
                    $identities[$tuple]['included'] = true;
                }
            }
        }

        $identityList = array_values($identities);
        $namespaces = array_values(array_unique(array_column($identityList, 'source_namespace')));
        $sourceKeys = array_values(array_unique(array_column($identityList, 'source_key')));
        $crosswalksByTuple = [];
        foreach (DB::table('education_catalog_source_crosswalks')->where('institution_id', $institution->id)
            ->whereIn('source_namespace', $namespaces)->whereIn('source_key', $sourceKeys)
            ->orderBy('source_namespace')->orderBy('source_key')->orderBy('education_catalog_entry_id')->get([
                'education_catalog_entry_id', 'source_namespace', 'source_key', 'source_url', 'source_as_of',
                'source_version', 'source_category', 'source_classification', 'source_status',
            ]) as $crosswalk) {
            $tuple = (string) $crosswalk->source_namespace."\0".(string) $crosswalk->source_key;
            $crosswalksByTuple[$tuple][] = $crosswalk;
        }
        $entryIds = [];
        foreach ($crosswalksByTuple as $crosswalks) {
            foreach ($crosswalks as $crosswalk) {
                $entryIds[(int) $crosswalk->education_catalog_entry_id] = true;
            }
        }
        $entries = EducationCatalogEntry::query()->where('institution_id', $institution->id)
            ->whereIn('id', array_keys($entryIds))->orderBy('id')->get([
                'id', 'institution_id', 'category', 'name', 'acronym', 'demo_label', 'classification',
                'aliases', 'qualification_level', 'is_active', 'version',
            ])->keyBy(static fn (EducationCatalogEntry $entry): int => (int) $entry->id);

        $rows = [];
        foreach ($identityList as $identity) {
            $tuple = $identity['source_namespace']."\0".$identity['source_key'];
            $matches = $crosswalksByTuple[$tuple] ?? [];
            if (count($matches) !== 1) {
                throw new BenchmarkDraftConflict('source_identity_not_portable', 'Every relationship identity must resolve through exactly one source crosswalk.');
            }
            $crosswalk = $matches[0];
            $entry = $entries->get((int) $crosswalk->education_catalog_entry_id);
            if ($entry === null || $entry->category !== $identity['pathway']
                || (bool) $entry->is_active !== $identity['included']
                || ($identity['pathway'] === 'previous_courses' && $entry->qualification_level !== 'bachelor')) {
                throw new BenchmarkDraftConflict('source_catalog_lifecycle_changed', 'The source catalog lifecycle does not match the selected 573 active choices and three preserved excluded-only identities.');
            }
            $approvedLabel = ProductionDemoSuccessorPackage::APPROVED_DEMO_LABELS[$identity['source_key']] ?? null;
            $sourceAcronym = trim((string) ($entry->acronym ?? ''));
            $sourceDemoLabel = trim((string) ($entry->demo_label ?? ''));
            if ($approvedLabel !== null) {
                if ($identity['pathway'] !== 'strands'
                    || ! (($sourceAcronym === $approvedLabel && $sourceDemoLabel === '')
                        || ($sourceAcronym === '' && $sourceDemoLabel === $approvedLabel))) {
                    throw new BenchmarkDraftConflict('source_demo_label_mismatch', 'An approved local alias no longer matches its exact source-key label mapping.');
                }
            } elseif ($sourceDemoLabel !== '') {
                throw new BenchmarkDraftConflict('source_demo_label_unapproved', 'A source demo label exists outside the eight approved source identities.');
            }
            $snapshot = [
                'institution_id' => (int) $entry->institution_id,
                'entry_id' => (int) $entry->id,
                'category' => (string) $entry->category,
                'version' => (int) $entry->version,
                'label' => (string) $entry->name,
                'acronym' => $entry->acronym,
                ...($entry->demo_label === null ? [] : ['demo_label' => (string) $entry->demo_label]),
                'classification' => $entry->classification,
                'aliases' => $entry->aliases ?? [],
                'crosswalk' => [
                    'source_namespace' => (string) $crosswalk->source_namespace,
                    'source_key' => (string) $crosswalk->source_key,
                    'source_url' => $crosswalk->source_url,
                    'source_as_of' => $crosswalk->source_as_of,
                    'source_version' => $crosswalk->source_version,
                    'source_category' => $crosswalk->source_category,
                    'source_classification' => $crosswalk->source_classification,
                    'source_status' => $crosswalk->source_status,
                ],
            ];
            $rows[] = [
                ...$identity,
                'source_entry_id' => (int) $entry->id,
                'source_entry_version' => (int) $entry->version,
                'source_is_active' => (bool) $entry->is_active,
                'snapshot' => $snapshot,
                'demo_label' => $approvedLabel,
                'demo_label_provenance' => $approvedLabel === null ? null : ProductionDemoSuccessorPackage::DEMO_LABEL_PROVENANCE,
            ];
        }
        usort($rows, static fn (array $a, array $b): int => [$a['pathway'], $a['source_namespace'], $a['source_key']] <=> [$b['pathway'], $b['source_namespace'], $b['source_key']]);

        return $rows;
    }

    /** @param array<string,mixed> $sourceProfiles @param list<array<string,mixed>> $candidates */
    private function assertGeneratedProfiles(array $sourceProfiles, array $candidates): void
    {
        if (count($sourceProfiles) !== 12 || count($candidates) !== 12) {
            throw new BenchmarkDraftConflict('source_profiles_incomplete', 'Each source program must contain exactly twelve generated demo profiles.');
        }
        $byGeneration = [];
        foreach ($candidates as $candidate) {
            $generation = $candidate['generation'];
            $key = $this->package->digest([
                'pattern' => $generation['pattern'],
                'anchor' => $generation['anchor'],
                'education_scenario' => $generation['education_scenario'],
            ]);
            $byGeneration[$key] = $candidate;
        }
        foreach ($sourceProfiles as $profile) {
            $generation = $profile['generation'] ?? null;
            if (! is_array($generation)) {
                throw new BenchmarkDraftConflict('source_profile_provenance_missing', 'Every exported profile must retain its generator provenance.');
            }
            $key = $this->package->digest([
                'pattern' => $generation['pattern'] ?? null,
                'anchor' => $generation['anchor'] ?? null,
                'education_scenario' => $generation['education_scenario'] ?? null,
            ]);
            $candidate = $byGeneration[$key] ?? null;
            if ($candidate === null || ! ($candidate['can_add'] ?? false)
                || $profile['name'] !== $candidate['name']
                || ! ProductionDemoProfileEquivalence::same($profile['values'] ?? null, $candidate['values'])
                || ! ProductionDemoProfileEquivalence::same($profile['target_y'] ?? null, $candidate['target_y'])
                || ! ProductionDemoProfileEquivalence::same($generation, $candidate['generation'])) {
                throw new BenchmarkDraftConflict('source_profile_not_generated', 'An exported profile does not exactly match its pinned synthetic generator source.');
            }
        }
    }
}
