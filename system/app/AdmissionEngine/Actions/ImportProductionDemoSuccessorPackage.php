<?php

namespace App\AdmissionEngine\Actions;

use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftContent;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftProtocol;
use App\AdmissionEngine\Support\BenchmarkSuccessorSourceFingerprint;
use App\AdmissionEngine\Support\CmiDefinition;
use App\AdmissionEngine\Support\ProductionDemoProfileEquivalence;
use App\AdmissionEngine\Support\ProductionDemoSuccessorPackage;
use App\AdmissionEngine\Support\UnreviewedCmiDefaults;
use App\Authorization\CapabilityCatalog;
use App\Authorization\GovernanceAuthorizer;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Admission\AdmissionBenchmarkActivation;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Admission\AdmissionBenchmarkSet;
use App\Models\Admission\ProductionDemoBenchmarkOrigin;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final readonly class ImportProductionDemoSuccessorPackage
{
    public function __construct(
        private ProductionDemoSuccessorPackage $packageContract,
        private GovernanceAuthorizer $authorization,
        private BenchmarkSuccessorDraftProtocol $draftProtocol,
        private BenchmarkSuccessorSourceFingerprint $sourceFingerprint,
        private UnreviewedCmiDefaults $defaults,
        private StartBenchmarkSuccessorDraft $start,
        private SaveBenchmarkSuccessorDraft $save,
        private PreviewSyntheticBenchmarkProfiles $profilePreview,
        private PublishInitialSuccessorBenchmarkSet $publish,
        private ActivateAdmissionBenchmarkSet $activate,
        private RecordAuditEvent $audit,
    ) {}

    /** @param array<string,mixed> $untrustedPackage @return array<string,mixed> */
    public function preview(
        array $untrustedPackage,
        string $reviewedSourceDigest,
        string $targetDatabase,
        User $actor,
        Institution $institution,
        AcademicCycle $cycle,
        string $reason,
        string $idempotencyKey,
    ): array {
        $package = $this->packageContract->verify($untrustedPackage, $reviewedSourceDigest);
        foreach (ProductionDemoSuccessorPackage::PROGRAM_CODES as $code) {
            $sourceProgram = $package['programs'][$code];
            $this->assertOriginContentDigest($sourceProgram);
            $baseContent = $sourceProgram['content'];
            foreach ([BenchmarkSuccessorDraftContent::PROFILES, BenchmarkSuccessorDraftContent::SYNTHETIC_GENERATION,
                BenchmarkSuccessorDraftContent::SYNTHETIC_CONTEXT, BenchmarkSuccessorDraftContent::UNREVIEWED_IDENTITIES] as $field) {
                unset($baseContent[$field]);
            }
            $defaults = $this->defaults->forProgram($code);
            $expectedBase = [
                'categories' => $defaults['categories'],
                'weights' => $defaults['weights'],
                BenchmarkSuccessorDraftContent::DRAFT_PROPOSAL => $defaults['draft_proposal'],
                BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS => $defaults['education_relationship_proposals'],
            ];
            if (! hash_equals($this->packageContract->digest($baseContent), $this->packageContract->digest($expectedBase))) {
                throw new BenchmarkDraftConflict('production_demo_source_defaults_changed', "The {$code} source content does not match the maintained exact default package.");
            }
        }
        $reason = $this->validateRequest($targetDatabase, $reason, $idempotencyKey);
        $context = $this->targetContext($package, $targetDatabase, $actor, $institution, $cycle);
        $targetDatabaseIdentity = $this->packageContract->currentDatabaseIdentityDigest();
        $mappings = $this->resolveCatalogMappings($package, $institution);
        $state = $this->targetState($package, $actor, $institution, $cycle, $mappings, $idempotencyKey);
        $targetFingerprints = [];
        foreach (ProductionDemoSuccessorPackage::PROGRAM_CODES as $code) {
            $targetFingerprints[$code] = $this->sourceFingerprint->digest(
                (int) $institution->id,
                $package['programs'][$code]['content'][BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS],
            );
        }
        $plan = [
            'contract' => 'production-demo-cmi-mapped-import-v1',
            'source_package_sha256' => $package['package_sha256'],
            'target_database' => $targetDatabase,
            'target_database_identity_sha256' => $targetDatabaseIdentity,
            'target_institution_id' => (int) $institution->id,
            'target_institution_code' => (string) $institution->code,
            'target_cycle_id' => (int) $cycle->id,
            'target_cycle_code' => (string) $cycle->code,
            'actor_id' => (int) $actor->id,
            'reason' => $reason,
            'idempotency_key' => $idempotencyKey,
            'target_catalog_mapping' => $this->mappingProjection($mappings),
            'target_source_fingerprints' => $targetFingerprints,
            'target_state' => $state['projection'],
        ];
        $planDigest = $this->packageContract->digest($plan);

        return [
            'status' => $state['collision'] ? 'collision' : 'ready',
            'plan_sha256' => $planDigest,
            'source_package_sha256' => $package['package_sha256'],
            'target_database' => $targetDatabase,
            'target_database_identity_sha256' => $targetDatabaseIdentity,
            'target_institution_code' => (string) $institution->code,
            'target_cycle_code' => (string) $cycle->code,
            'actor_id' => (int) $actor->id,
            'target_catalog_mapping' => $this->mappingProjection($mappings),
            'target_source_fingerprints' => $targetFingerprints,
            'target_state' => $state['projection'],
            'programs' => $this->programSummary($package, $context['programs'], $targetFingerprints),
            'catalog_identity_count' => count($mappings),
            'included_catalog_identity_count' => count(array_filter($mappings, static fn (array $mapping): bool => $mapping['identity']['included'])),
            'excluded_only_identity_count' => count(array_filter($mappings, static fn (array $mapping): bool => ! $mapping['identity']['included'])),
            'demo_label_count' => count(array_filter($mappings, static fn (array $mapping): bool => $mapping['demo_label'] !== null)),
            'relationships' => 7332,
            'excluded_relationships' => 27,
            'scientific_validation' => false,
            'database_writes' => 0,
        ];
    }

    /** @param array<string,mixed> $untrustedPackage @return array<string,mixed> */
    public function import(
        array $untrustedPackage,
        string $reviewedSourceDigest,
        string $targetDatabase,
        User $actor,
        Institution $institution,
        AcademicCycle $cycle,
        string $reason,
        string $idempotencyKey,
        string $confirmedPlanDigest,
        bool $activateSeparately,
    ): array {
        $package = $this->packageContract->verify($untrustedPackage, $reviewedSourceDigest);
        $preview = $this->preview($package, $reviewedSourceDigest, $targetDatabase, $actor, $institution, $cycle, $reason, $idempotencyKey);
        if (($preview['status'] ?? null) !== 'ready'
            || ! hash_equals((string) $preview['plan_sha256'], $confirmedPlanDigest)) {
            throw new BenchmarkDraftConflict('production_demo_plan_stale', 'The exact reviewed source, target, catalog mapping, authorization, or target state changed. Preview again before retrying.');
        }
        $context = $this->targetContext($package, $targetDatabase, $actor, $institution, $cycle);
        $mappings = $this->resolveCatalogMappings($package, $institution);
        if (! hash_equals($this->packageContract->digest($preview['target_catalog_mapping']), $this->packageContract->digest($this->mappingProjection($mappings)))) {
            throw new BenchmarkDraftConflict('production_demo_catalog_mapping_stale', 'The target catalog mapping changed after the reviewed preview.');
        }

        $publishedTarget = $this->publishedTargetMap($package, $actor, $institution, $cycle, $mappings, $idempotencyKey);
        $targetRevisionMap = $publishedTarget['revisions'] ?? [];
        $pins = [];
        $publishKey = $this->actionKey('publish', $idempotencyKey, $package['package_sha256'], (int) $institution->id, (int) $cycle->id);
        if ($publishedTarget !== null) {
            $set = $publishedTarget['set'];
            foreach ($targetRevisionMap as $target) {
                $programId = (string) $target['program']->id;
                $pins[$programId] = [
                    'revision_identity' => (string) $target['revision']->revision_identity,
                    'content_sha256' => (string) $target['revision']->content_sha256,
                    'source_sha256' => $target['source_fingerprint_sha256'],
                ];
            }
            $set = $this->publish->handle($actor, $cycle, $pins, null, $reason, $publishKey);
            $this->recordOrigins($package, $actor, $institution, $cycle, $set, null, $targetRevisionMap, $mappings, $idempotencyKey, 'published');
        } else {
            foreach (ProductionDemoSuccessorPackage::PROGRAM_CODES as $code) {
                $program = $context['programs']->get($code);
                $sourceProgram = $package['programs'][$code];
                $this->assertOriginContentDigest($sourceProgram);
                $baseRevision = $this->ensureTargetSourceRevision($package, $sourceProgram, $actor, $program, $cycle, $mappings, $idempotencyKey);
                $targetRevision = $this->ensureTargetMappedRevision($package, $sourceProgram, $baseRevision, $actor, $program, $cycle, $mappings, $idempotencyKey);
                $draft = AdmissionBenchmarkDraft::query()->where('institution_id', $institution->id)
                    ->where('academic_cycle_id', $cycle->id)->where('program_id', $program->id)->firstOrFail();
                $current = $this->draftProtocol->verifiedCurrentChain($draft)['current'];
                if ($current === null || $current->id !== $targetRevision->id || (int) $draft->current_version !== 3) {
                    throw new BenchmarkDraftConflict('production_demo_target_draft_changed', "The {$code} target draft changed during package import.");
                }
                $sourceFingerprint = DB::transaction(fn (): string => $this->sourceFingerprint->digest(
                    (int) $institution->id,
                    $current->content[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] ?? [],
                    true,
                ));
                if (! hash_equals((string) $preview['target_source_fingerprints'][$code], $sourceFingerprint)) {
                    throw new BenchmarkDraftConflict('production_demo_catalog_fingerprint_stale', "The {$code} target catalog fingerprint changed after the reviewed preview.");
                }
                $pins[(string) $program->id] = [
                    'revision_identity' => (string) $current->revision_identity,
                    'content_sha256' => (string) $current->content_sha256,
                    'source_sha256' => $sourceFingerprint,
                ];
                $targetRevisionMap[$code] = [
                    'program' => $program,
                    'revision' => $current,
                    'source_fingerprint_sha256' => $sourceFingerprint,
                ];
            }
            $set = DB::transaction(function () use ($package, $actor, $institution, $cycle, $preview, $targetRevisionMap, $pins, $publishKey, $reason, $idempotencyKey): AdmissionBenchmarkSet {
                Institution::query()->whereKey($institution->id)->lockForUpdate()->firstOrFail();
                $lockedMappings = $this->resolveCatalogMappings($package, $institution, true);
                if (! hash_equals($this->packageContract->digest($preview['target_catalog_mapping']), $this->packageContract->digest($this->mappingProjection($lockedMappings)))) {
                    throw new BenchmarkDraftConflict('production_demo_catalog_mapping_stale', 'A target catalog identity changed while the publication transaction acquired its locks.');
                }
                foreach ($targetRevisionMap as $code => $target) {
                    $fingerprint = $this->sourceFingerprint->digest(
                        (int) $institution->id,
                        $target['revision']->content[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] ?? [],
                        true,
                    );
                    if (! hash_equals((string) $preview['target_source_fingerprints'][$code], $fingerprint)
                        || ! hash_equals((string) $target['source_fingerprint_sha256'], $fingerprint)) {
                        throw new BenchmarkDraftConflict('production_demo_catalog_fingerprint_stale', "The {$code} target catalog fingerprint changed before publication.");
                    }
                }
                $set = $this->publish->handle($actor, $cycle, $pins, null, $reason, $publishKey);
                $this->recordOrigins($package, $actor, $institution, $cycle, $set, null, $targetRevisionMap, $lockedMappings, $idempotencyKey, 'published');

                return $set;
            });
        }
        if (! $activateSeparately) {
            $currentActivation = AdmissionBenchmarkActivation::currentForCycle((int) $cycle->id);
            $activatedCount = ProductionDemoBenchmarkOrigin::query()->where('target_institution_id', $institution->id)
                ->where('target_academic_cycle_id', $cycle->id)->where('source_package_sha256', $package['package_sha256'])
                ->where('stage', 'activated')->count();

            return [
                'status' => $activatedCount === 13 ? 'already_activated' : 'published_not_activated',
                'source_package_sha256' => $package['package_sha256'],
                'benchmark_set_id' => (int) $set->id,
                'content_sha256' => (string) $set->content_sha256,
                'activation_id' => $currentActivation !== null && (int) $currentActivation->benchmark_set_id === (int) $set->id
                    ? (int) $currentActivation->id : null,
                'origin_ledger_rows' => ProductionDemoBenchmarkOrigin::query()->where('target_institution_id', $institution->id)
                    ->where('target_academic_cycle_id', $cycle->id)->where('source_package_sha256', $package['package_sha256'])
                    ->where('stage', 'published')->count(),
            ];
        }

        $activationKey = $this->actionKey('activate', $idempotencyKey, $package['package_sha256'], (int) $institution->id, (int) $cycle->id);
        $activationResult = DB::transaction(function () use ($package, $actor, $institution, $cycle, $set, $activationKey, $targetRevisionMap, $preview, $idempotencyKey): array {
            Institution::query()->whereKey($institution->id)->lockForUpdate()->firstOrFail();
            $lockedMappings = $this->resolveCatalogMappings($package, $institution, true);
            if (! hash_equals($this->packageContract->digest($preview['target_catalog_mapping']), $this->packageContract->digest($this->mappingProjection($lockedMappings)))) {
                throw new BenchmarkDraftConflict('production_demo_catalog_mapping_stale', 'A target catalog identity changed while the activation transaction acquired its locks.');
            }
            $this->recordOrigins($package, $actor, $institution, $cycle, $set, null, $targetRevisionMap, $lockedMappings, $idempotencyKey, 'published');
            $activation = $this->activate->handle(
                $cycle,
                $set,
                BenchmarkExecutionContext::human($actor),
                null,
                (string) $set->content_sha256,
                $activationKey,
            );
            $ledgerRows = $this->recordOrigins($package, $actor, $institution, $cycle, $set, $activation, $targetRevisionMap, $lockedMappings, $idempotencyKey, 'activated');

            return ['activation' => $activation, 'ledger_rows' => $ledgerRows];
        });
        $activation = $activationResult['activation'];
        $ledgerRows = $activationResult['ledger_rows'];

        return [
            'status' => 'activated',
            'source_package_sha256' => $package['package_sha256'],
            'benchmark_set_id' => (int) $set->id,
            'content_sha256' => (string) $set->content_sha256,
            'activation_id' => (int) $activation->id,
            'origin_ledger_rows' => $ledgerRows,
        ];
    }

    /** @return array{institution:Institution,cycle:AcademicCycle,programs:EloquentCollection<int,Program>} */
    private function targetContext(array $package, string $targetDatabase, User $actor, Institution $institution, AcademicCycle $cycle): array
    {
        if (($targetDatabase !== ProductionDemoSuccessorPackage::TARGET_DATABASE && ! app()->environment('testing'))
            || DB::connection()->getDatabaseName() !== $targetDatabase
            || $package['source']['database'] === $targetDatabase
            || hash_equals((string) $package['source']['database_identity_sha256'], $this->packageContract->currentDatabaseIdentityDigest())
            || (int) $cycle->institution_id !== (int) $institution->id
            || (int) $actor->actorScope()->institutionId !== (int) $institution->id) {
            throw new AuthorizationException('The exact source database, target database, institution, cycle, and current actor scope must be distinct and match.');
        }
        if (! config('admission_engine.successor_authoring_enabled', false)
            || ! config('admission_engine.profile_generation_enabled', false)
            || ! config('admission_engine.cmi_enabled', false)) {
            throw new RuntimeException('Target successor authoring, synthetic profile generation, and CMI configuration must already be enabled; this command changes no flags.');
        }
        $programs = Program::query()->where('institution_id', $institution->id)
            ->whereIn('code', ProductionDemoSuccessorPackage::PROGRAM_CODES)
            ->where('is_active', true)->where('is_admission_offered', true)->orderBy('id')->get()->keyBy('code');
        if ($programs->count() !== 13 || array_diff(ProductionDemoSuccessorPackage::PROGRAM_CODES, $programs->keys()->all()) !== []) {
            throw new BenchmarkDraftConflict('production_demo_target_program_scope', 'The target does not contain the exact 13 active offered program identities.');
        }
        foreach ($programs as $program) {
            $this->authorization->authorize($actor, CapabilityCatalog::ADMISSION_BENCHMARK_PUBLISH, $program, $cycle, true);
            $this->authorization->authorize($actor, CapabilityCatalog::ADMISSION_BENCHMARK_DRAFT_EDIT, $program, $cycle, true);
            $this->authorization->authorize($actor, CapabilityCatalog::ADMISSION_BENCHMARK_ACTIVATE, $program, $cycle, true);
        }

        return ['institution' => $institution, 'cycle' => $cycle, 'programs' => $programs];
    }

    /** @return array<string,array<string,mixed>> keyed by pathway/namespace/key */
    private function resolveCatalogMappings(array $package, Institution $institution, bool $lockForUpdate = false): array
    {
        $identities = $package['catalog_identities'];
        $namespaceList = array_values(array_unique(array_column($identities, 'source_namespace')));
        $sourceKeys = array_values(array_unique(array_column($identities, 'source_key')));
        $crosswalkRows = DB::table('education_catalog_source_crosswalks')
            ->where('institution_id', $institution->id)
            ->whereIn('source_namespace', $namespaceList)->whereIn('source_key', $sourceKeys)
            ->orderBy('source_namespace')->orderBy('source_key')->orderBy('education_catalog_entry_id')->orderBy('id')
            ->get(['education_catalog_entry_id', 'source_namespace', 'source_key', 'source_category', 'source_version', 'source_status']);
        $crosswalks = [];
        $entryIds = [];
        foreach ($crosswalkRows as $row) {
            $tuple = (string) $row->source_namespace."\0".(string) $row->source_key;
            $crosswalks[$tuple][] = $row;
            $entryIds[(int) $row->education_catalog_entry_id] = true;
        }
        $entriesQuery = EducationCatalogEntry::query()->where('institution_id', $institution->id)
            ->whereIn('id', array_keys($entryIds))->orderBy('id');
        if ($lockForUpdate) {
            $entriesQuery->lockForUpdate();
        }
        $entries = $entriesQuery->get([
            'id', 'institution_id', 'category', 'name', 'acronym', 'demo_label', 'classification', 'aliases',
            'qualification_level', 'is_active', 'version',
        ])->keyBy(static fn (EducationCatalogEntry $entry): int => (int) $entry->id);
        if ($lockForUpdate) {
            $lockedCrosswalkRows = DB::table('education_catalog_source_crosswalks')
                ->where('institution_id', $institution->id)
                ->whereIn('source_namespace', $namespaceList)->whereIn('source_key', $sourceKeys)
                ->orderBy('source_namespace')->orderBy('source_key')->orderBy('education_catalog_entry_id')->orderBy('id')
                ->lockForUpdate()
                ->get(['education_catalog_entry_id', 'source_namespace', 'source_key', 'source_category', 'source_version', 'source_status']);
            $crosswalkProjection = static fn (object $row): array => [
                'entry_id' => (int) $row->education_catalog_entry_id,
                'source_namespace' => (string) $row->source_namespace,
                'source_key' => (string) $row->source_key,
                'source_category' => $row->source_category,
                'source_version' => $row->source_version,
                'source_status' => $row->source_status,
            ];
            $beforeCrosswalks = array_map($crosswalkProjection, $crosswalkRows->all());
            $afterCrosswalks = array_map($crosswalkProjection, $lockedCrosswalkRows->all());
            if (! hash_equals($this->packageContract->digest($beforeCrosswalks), $this->packageContract->digest($afterCrosswalks))) {
                throw new BenchmarkDraftConflict('production_demo_target_crosswalk_changed', 'A source-qualified identity changed while the target catalog locks were acquired.');
            }
            $crosswalkRows = $lockedCrosswalkRows;
            $crosswalks = [];
            foreach ($crosswalkRows as $row) {
                $crosswalks[(string) $row->source_namespace."\0".(string) $row->source_key][] = $row;
            }
        }
        $targetEntryIdentities = [];
        $mappings = [];
        foreach ($identities as $identity) {
            $tuple = $identity['source_namespace']."\0".$identity['source_key'];
            $matches = $crosswalks[$tuple] ?? [];
            if (count($matches) !== 1) {
                throw new BenchmarkDraftConflict('production_demo_target_identity_collision', 'A source-qualified catalog identity is missing or ambiguous in the target institution.');
            }
            $crosswalk = $matches[0];
            $entry = $entries->get((int) $crosswalk->education_catalog_entry_id);
            if ($entry === null) {
                throw new BenchmarkDraftConflict('production_demo_target_identity_stale', 'A source-qualified target catalog entry disappeared during mapping.');
            }
            $sourceSnapshot = $identity['snapshot'];
            $targetCategory = $identity['pathway'];
            $sourceCrosswalk = $sourceSnapshot['crosswalk'] ?? null;
            if (! is_array($sourceCrosswalk)
                || $crosswalk->source_category !== ($sourceCrosswalk['source_category'] ?? null)
                || $crosswalk->source_version !== ($sourceCrosswalk['source_version'] ?? null)
                || $crosswalk->source_status !== ($sourceCrosswalk['source_status'] ?? null)) {
                throw new BenchmarkDraftConflict('production_demo_target_crosswalk_lifecycle_changed', 'A target source crosswalk has a different captured category, version, or lifecycle status.');
            }
            $entryIdentity = (int) $entry->id;
            if (isset($targetEntryIdentities[$entryIdentity])) {
                throw new BenchmarkDraftConflict('production_demo_target_identity_collision', 'Two source identities resolve to the same target catalog entry.');
            }
            $targetEntryIdentities[$entryIdentity] = true;
            $expectedDemoLabel = $identity['demo_label'];
            if ((bool) $entry->is_active !== $identity['source_is_active']
                || ($identity['included'] && ! $entry->is_active)
                || $entry->category !== $targetCategory
                || ($targetCategory === 'previous_courses' && $entry->qualification_level !== 'bachelor')
                || ($entry->demo_label ?? null) !== $expectedDemoLabel) {
                throw new BenchmarkDraftConflict('production_demo_target_identity_stale', 'A mapped target catalog identity is inactive, changed category/pathway, or has mismatched demo provenance.');
            }
            if ($targetCategory === 'strands') {
                $sourceAcronymSnapshot = $sourceSnapshot['acronym'] ?? null;
                $sourceAcronym = trim((string) ($sourceAcronymSnapshot ?? ''));
                $isExcludedOnly = ! $identity['included']
                    && $identity['source_namespace'] === 'application-suggestions.json#shs'
                    && in_array($identity['source_key'], ProductionDemoSuccessorPackage::EXCLUDED_ONLY_IDENTITIES, true);
                if ($expectedDemoLabel !== null) {
                    if ($expectedDemoLabel !== ProductionDemoSuccessorPackage::APPROVED_DEMO_LABELS[$identity['source_key']]
                        || ($sourceAcronym !== '' && $sourceAcronym !== $expectedDemoLabel)
                        || $entry->acronym !== null
                        || trim((string) $entry->demo_label) !== trim((string) $expectedDemoLabel)) {
                        throw new BenchmarkDraftConflict('production_demo_target_demo_label_collision', 'The reviewed local alias must be stored only as its exact target demo_label, never as an official acronym.');
                    }
                } elseif ($isExcludedOnly) {
                    if ($sourceAcronymSnapshot !== null || $entry->acronym !== null || $entry->demo_label !== null) {
                        throw new BenchmarkDraftConflict('production_demo_target_excluded_acronym_collision', 'The exact excluded-only SHS identity must preserve its null acronym and remain without a demo label.');
                    }
                } elseif ($sourceAcronym === '' || $entry->acronym !== $sourceSnapshot['acronym'] || $entry->demo_label !== null) {
                    throw new BenchmarkDraftConflict('production_demo_target_acronym_collision', 'A source strand requires the exact existing official acronym or the separately approved demo label; no catalog field is overwritten.');
                }
            }
            $mapKey = $identity['pathway']."\0".$identity['source_namespace']."\0".$identity['source_key'];
            $mappings[$mapKey] = [
                'identity' => $identity,
                'entry' => $entry,
                'crosswalk' => $crosswalk,
                'demo_label' => $entry->demo_label === null ? null : (string) $entry->demo_label,
                'included' => $identity['included'],
            ];
        }
        $includedCount = count(array_filter($mappings, static fn (array $mapping): bool => $mapping['identity']['included']));
        $includedStrands = count(array_filter($mappings, static fn (array $mapping): bool => $mapping['identity']['included'] && $mapping['entry']->category === 'strands'));
        $includedCourses = count(array_filter($mappings, static fn (array $mapping): bool => $mapping['identity']['included'] && $mapping['entry']->category === 'previous_courses'));
        $excludedOnlyCount = count(array_filter($mappings, static fn (array $mapping): bool => ! $mapping['identity']['included']));
        if (count($mappings) !== 576 || $includedCount !== 573 || $includedStrands !== 17 || $includedCourses !== 556
            || $excludedOnlyCount !== 3
            || count(array_filter($mappings, static fn (array $mapping): bool => $mapping['demo_label'] !== null)) !== 8) {
            throw new BenchmarkDraftConflict('production_demo_target_catalog_incomplete', 'The target must resolve exactly 17 strands, 556 previous courses, and eight approved demo labels.');
        }

        return $mappings;
    }

    /** @return array{collision:bool,projection:array<string,mixed>} */
    private function targetState(array $package, User $actor, Institution $institution, AcademicCycle $cycle, array $mappings, string $idempotencyKey): array
    {
        $sets = AdmissionBenchmarkSet::query()->where('institution_id', $institution->id)
            ->orderBy('id')->get(['id', 'version', 'status', 'content_sha256', 'idempotency_key']);
        $activations = AdmissionBenchmarkActivation::query()->where('academic_cycle_id', $cycle->id)
            ->orderBy('sequence')->get(['id', 'benchmark_set_id', 'sequence', 'idempotency_key']);
        $drafts = AdmissionBenchmarkDraft::query()->where('institution_id', $institution->id)
            ->where('academic_cycle_id', $cycle->id)
            ->whereIn('program_id', Program::query()->where('institution_id', $institution->id)
                ->whereIn('code', ProductionDemoSuccessorPackage::PROGRAM_CODES)->select('id'))
            ->orderBy('program_id')->get(['id', 'program_id', 'draft_identity', 'current_version', 'draft_protocol']);
        $publishKey = $this->actionKey('publish', $idempotencyKey, $package['package_sha256'], (int) $institution->id, (int) $cycle->id);
        $expectedPublishNamespaced = $actor->id.':benchmark.successor.publish:'.$institution->id.':'.$publishKey;
        $activationKey = $this->actionKey('activate', $idempotencyKey, $package['package_sha256'], (int) $institution->id, (int) $cycle->id);
        $expectedActivationNamespaced = $actor->id.':benchmark.activate:'.$institution->id.':'.$activationKey;
        $publishedOrigins = ProductionDemoBenchmarkOrigin::query()->where('target_institution_id', $institution->id)
            ->where('target_academic_cycle_id', $cycle->id)->where('source_package_sha256', $package['package_sha256'])
            ->where('stage', 'published')->orderBy('program_code')->get();
        $activatedOrigins = ProductionDemoBenchmarkOrigin::query()->where('target_institution_id', $institution->id)
            ->where('target_academic_cycle_id', $cycle->id)->where('source_package_sha256', $package['package_sha256'])
            ->where('stage', 'activated')->orderBy('program_code')->get();
        $publishedTarget = null;
        if ($sets->count() === 1 && $sets->first()->idempotency_key === $expectedPublishNamespaced
            && $publishedOrigins->count() === 13) {
            $publishedTarget = $this->publishedTargetMap($package, $actor, $institution, $cycle, $mappings, $idempotencyKey);
        }
        $setsOwned = $sets->isEmpty() || $publishedTarget !== null;
        $activationsOwned = $activations->isEmpty()
            || ($activations->count() === 1 && $publishedTarget !== null
                && $activations->first()->idempotency_key === $expectedActivationNamespaced
                && (int) $activations->first()->benchmark_set_id === (int) $publishedTarget['set']->id);
        $collision = ! $setsOwned || ! $activationsOwned
            || ($publishedOrigins->isNotEmpty() && ($publishedOrigins->count() !== 13 || $publishedTarget === null))
            || ($activatedOrigins->isNotEmpty() && ($activatedOrigins->count() !== 13 || $publishedTarget === null || ! $activationsOwned))
            || ($publishedTarget === null && $activations->isNotEmpty());
        $draftsOwned = $publishedTarget !== null || $drafts->every(fn (AdmissionBenchmarkDraft $draft): bool => $this->draftIsOwnedImport(
            $draft,
            $actor,
            $package,
            $idempotencyKey,
        ));
        $collision = $collision || ! $draftsOwned;
        $draftState = [];
        foreach ($drafts as $draft) {
            $head = AdmissionBenchmarkRevision::query()->where('draft_id', $draft->id)
                ->where('version', $draft->current_version)->first(['revision_identity', 'content_sha256']);
            $draftState[] = [
                'program_id' => (int) $draft->program_id,
                'draft_id' => (int) $draft->id,
                'draft_identity' => (string) $draft->draft_identity,
                'version' => (int) $draft->current_version,
                'protocol' => (string) $draft->draft_protocol,
                'head_revision_identity' => $head?->revision_identity,
                'head_content_sha256' => $head?->content_sha256,
            ];
        }
        $publishedLedgerMatches = $publishedOrigins->count() === 13 && $publishedTarget !== null
            && $publishedOrigins->every(static fn (ProductionDemoBenchmarkOrigin $row): bool => (int) $row->imported_by_user_id === (int) $actor->id
                && (int) $row->target_benchmark_set_id === (int) $publishedTarget['set']->id
                && $row->target_activation_id === null);
        $activatedLedgerMatches = $activatedOrigins->isEmpty()
            || ($publishedTarget !== null && $activatedOrigins->count() === 13 && $activations->count() === 1
                && $activatedOrigins->every(static fn (ProductionDemoBenchmarkOrigin $row): bool => (int) $row->imported_by_user_id === (int) $actor->id
                    && (int) $row->target_benchmark_set_id === (int) $publishedTarget['set']->id
                    && (int) $row->target_activation_id === (int) $activations->first()->id));
        if (($publishedOrigins->isNotEmpty() && ! $publishedLedgerMatches)
            || ! $activatedLedgerMatches
            || ($activatedOrigins->isNotEmpty() && ! $publishedLedgerMatches)) {
            $collision = true;
        }
        $state = [
            'published_sets' => $sets->map(static fn (AdmissionBenchmarkSet $set): array => [
                'id' => (int) $set->id,
                'version' => (int) $set->version,
                'status' => (string) $set->status,
                'content_sha256' => (string) $set->content_sha256,
                'idempotency_key' => (string) $set->idempotency_key,
            ])->all(),
            'activations' => $activations->map(static fn (AdmissionBenchmarkActivation $activation): array => [
                'id' => (int) $activation->id,
                'set_id' => (int) $activation->benchmark_set_id,
                'sequence' => (int) $activation->sequence,
                'idempotency_key' => (string) $activation->idempotency_key,
            ])->all(),
            'drafts' => $draftState,
            'published_origin_ledger_rows' => $publishedOrigins->count(),
            'activated_origin_ledger_rows' => $activatedOrigins->count(),
        ];

        return ['collision' => $collision, 'projection' => $state];
    }

    private function draftIsOwnedImport(AdmissionBenchmarkDraft $draft, User $actor, array $package, string $idempotencyKey): bool
    {
        if ($draft->draft_protocol !== 'incomplete_successor' || $draft->current_version < 1 || $draft->current_version > 3) {
            return false;
        }
        $programCode = Program::query()->whereKey($draft->program_id)->value('code');
        if (! is_string($programCode) || ! in_array($programCode, ProductionDemoSuccessorPackage::PROGRAM_CODES, true)) {
            return false;
        }
        $expectedKeys = [
            1 => 'start-'.hash('sha256', $this->draftKey('start', $idempotencyKey, $package['package_sha256'], $programCode)),
            2 => $this->draftKey('base', $idempotencyKey, $package['package_sha256'], $programCode),
            3 => $this->draftKey('mapped', $idempotencyKey, $package['package_sha256'], $programCode),
        ];
        $revisions = AdmissionBenchmarkRevision::query()->where('draft_id', $draft->id)->orderBy('version')
            ->get(['version', 'command_receipt']);
        if ($revisions->count() !== (int) $draft->current_version) {
            return false;
        }
        foreach ($revisions as $index => $revision) {
            $version = $index + 1;
            if ((int) $revision->version !== $version || ! isset($expectedKeys[$version])) {
                return false;
            }
            $storedKey = DB::table('operations')->where('id', $revision->command_receipt)
                ->where('type', 'benchmark.successor.draft.save')->value('idempotency_key');
            $expectedNamespaced = $actor->id.':benchmark.successor.draft.save:'.$draft->draft_identity.':'.$expectedKeys[$version];
            if (! is_string($storedKey) || ! hash_equals($expectedNamespaced, $storedKey)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Resolve the exact immutable published pins for safe activation recovery.
     *
     * @param  array<string,mixed>  $package
     * @param  array<string,array<string,mixed>>  $mappings
     * @return array{set:AdmissionBenchmarkSet,revisions:array<string,array{program:Program,revision:AdmissionBenchmarkRevision,source_fingerprint_sha256:string}>}|null
     */
    private function publishedTargetMap(
        array $package,
        User $actor,
        Institution $institution,
        AcademicCycle $cycle,
        array $mappings,
        string $idempotencyKey,
    ): ?array {
        $publishKey = $this->actionKey('publish', $idempotencyKey, $package['package_sha256'], (int) $institution->id, (int) $cycle->id);
        $expectedKey = $actor->id.':benchmark.successor.publish:'.$institution->id.':'.$publishKey;
        $set = AdmissionBenchmarkSet::query()->where('institution_id', $institution->id)
            ->where('idempotency_key', $expectedKey)->first();
        if ($set === null) {
            return null;
        }
        $manifest = $set->publication_manifest_json;
        if ($set->status !== 'published' || $set->predecessor_id !== null
            || ! is_array($manifest) || ($manifest['protocol'] ?? null) !== 'successor-cmi-v1'
            || (int) ($manifest['institution_id'] ?? 0) !== (int) $institution->id
            || (int) ($manifest['academic_cycle_id'] ?? 0) !== (int) $cycle->id
            || ! array_key_exists('predecessor_id', $manifest) || $manifest['predecessor_id'] !== null
            || ! hash_equals((string) $set->content_sha256, $set->computedContentDigest())
            || ! hash_equals((string) $set->schema_sha256, $set->computedSchemaDigest())
            || ! is_array($manifest['programs'] ?? null)) {
            throw new BenchmarkDraftConflict('production_demo_published_set_changed', 'The package-owned published set no longer matches its immutable source scope.');
        }
        $programs = Program::query()->where('institution_id', $institution->id)
            ->whereIn('code', ProductionDemoSuccessorPackage::PROGRAM_CODES)->get()->keyBy('code');
        if ($programs->count() !== 13 || count($manifest['programs']) !== 13) {
            throw new BenchmarkDraftConflict('production_demo_published_set_incomplete', 'The package-owned published set no longer has the complete 13-program scope.');
        }
        $programPins = $manifest['programs'];
        $expectedIds = $programs->pluck('id')->map(static fn ($id): int => (int) $id)->sort()->values()->all();
        $actualIds = array_map('intval', array_keys($programPins));
        sort($actualIds, SORT_NUMERIC);
        if ($actualIds !== $expectedIds) {
            throw new BenchmarkDraftConflict('production_demo_published_set_incomplete', 'The immutable publication manifest does not pin the exact target program identities.');
        }
        $targetRevisions = [];
        foreach (ProductionDemoSuccessorPackage::PROGRAM_CODES as $code) {
            $program = $programs->get($code);
            $sourceProgram = $package['programs'][$code];
            $pin = $programPins[(string) $program->id] ?? null;
            if (! is_array($pin) || ($pin['excluded_relationships'] ?? null) !== $sourceProgram['excluded_relationships']) {
                throw new BenchmarkDraftConflict('production_demo_published_pin_changed', "The immutable {$code} published pin does not match the source package exclusions.");
            }
            $draft = AdmissionBenchmarkDraft::query()->where('institution_id', $institution->id)
                ->where('academic_cycle_id', $cycle->id)->where('program_id', $program->id)->firstOrFail();
            if (($pin['draft_identity'] ?? null) !== $draft->draft_identity) {
                throw new BenchmarkDraftConflict('production_demo_published_pin_changed', "The immutable {$code} draft identity no longer matches its published pin.");
            }
            $revision = $this->draftProtocol->verifiedPublishedRevision($draft, $pin);
            if (! hash_equals((string) $revision->content_sha256, $this->draftProtocol->contentDigest($revision->content ?? []))
                || ! hash_equals((string) $revision->feature_schema_digest, (string) $set->schema_sha256)
                || ! hash_equals($this->packageContract->digest($this->withoutMappedIdentityAndProfiles($revision->content ?? [])),
                    $this->packageContract->digest($this->withoutMappedIdentityAndProfiles($sourceProgram['content'])))) {
                throw new BenchmarkDraftConflict('production_demo_published_revision_changed', "The immutable {$code} revision no longer matches the reviewed source package.");
            }
            $this->assertPublishedProfileValues($sourceProgram['content'][BenchmarkSuccessorDraftContent::PROFILES], $revision->content[BenchmarkSuccessorDraftContent::PROFILES] ?? []);
            $this->assertTargetIdentitySnapshots($revision->content[BenchmarkSuccessorDraftContent::UNREVIEWED_IDENTITIES] ?? [], $mappings, $code);
            $fingerprint = $this->sourceFingerprint->digest(
                (int) $institution->id,
                $revision->content[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] ?? [],
            );
            if (! hash_equals((string) $pin['source_sha256'], $fingerprint)) {
                throw new BenchmarkDraftConflict('production_demo_published_fingerprint_changed', "The {$code} target catalog fingerprint changed after publication.");
            }
            $targetRevisions[$code] = [
                'program' => $program,
                'revision' => $revision,
                'source_fingerprint_sha256' => $fingerprint,
            ];
        }

        return ['set' => $set, 'revisions' => $targetRevisions];
    }

    /** @param array<string,mixed> $content @return array<string,mixed> */
    private function withoutMappedIdentityAndProfiles(array $content): array
    {
        foreach ([BenchmarkSuccessorDraftContent::PROFILES, BenchmarkSuccessorDraftContent::SYNTHETIC_GENERATION,
            BenchmarkSuccessorDraftContent::SYNTHETIC_CONTEXT, BenchmarkSuccessorDraftContent::UNREVIEWED_IDENTITIES] as $field) {
            unset($content[$field]);
        }

        return $content;
    }

    /** @param array<string,mixed> $sourceProfiles @param array<string,mixed> $targetProfiles */
    private function assertPublishedProfileValues(array $sourceProfiles, array $targetProfiles): void
    {
        $sourceByPattern = [];
        foreach ($sourceProfiles as $profile) {
            $sourceByPattern[$this->profileNaturalKey($profile['generation'] ?? [])] = $profile;
        }
        if (count($sourceByPattern) !== 12 || count($targetProfiles) !== 12) {
            throw new BenchmarkDraftConflict('production_demo_published_profiles_changed', 'Published profile coverage differs from the exact 12-profile source package.');
        }
        foreach ($targetProfiles as $profile) {
            $source = $sourceByPattern[$this->profileNaturalKey($profile['generation'] ?? [])] ?? null;
            if ($source === null || ($source['name'] ?? null) !== ($profile['name'] ?? null)
                || ! ProductionDemoProfileEquivalence::same($source['values'] ?? null, $profile['values'] ?? null)
                || ! ProductionDemoProfileEquivalence::same($source['target_y'] ?? null, $profile['target_y'] ?? null)) {
                throw new BenchmarkDraftConflict('production_demo_published_profiles_changed', 'A published target profile no longer matches its exact source values.');
            }
        }
    }

    /** @param list<array<string,mixed>> $snapshots @param array<string,array<string,mixed>> $mappings */
    private function assertTargetIdentitySnapshots(array $snapshots, array $mappings, string $programCode): void
    {
        $includedMappings = array_filter($mappings, static fn (array $mapping): bool => $mapping['identity']['included']);
        if (count($snapshots) !== count($includedMappings)) {
            throw new BenchmarkDraftConflict('production_demo_published_identity_count_changed', "The {$programCode} published revision has an incomplete selected catalog identity snapshot.");
        }
        foreach ($snapshots as $snapshot) {
            $crosswalk = $snapshot['snapshot']['crosswalk'] ?? null;
            if (! is_array($crosswalk)) {
                throw new BenchmarkDraftConflict('production_demo_published_identity_changed', "The {$programCode} published revision has a non-portable catalog identity.");
            }
            $key = $snapshot['pathway']."\0".$crosswalk['source_namespace']."\0".$crosswalk['source_key'];
            $mapping = $mappings[$key] ?? null;
            if ($mapping === null
                || ! $mapping['identity']['included']
                || (int) $snapshot['source_entry_id'] !== (int) $mapping['entry']->id
                || (int) $snapshot['source_entry_version'] !== (int) $mapping['entry']->version
                || (int) ($snapshot['snapshot']['entry_id'] ?? 0) !== (int) $mapping['entry']->id
                || ($snapshot['snapshot']['category'] ?? null) !== $mapping['entry']->category
                || ($snapshot['snapshot']['acronym'] ?? null) !== $mapping['entry']->acronym
                || ($snapshot['snapshot']['demo_label'] ?? null) !== $mapping['entry']->demo_label) {
                throw new BenchmarkDraftConflict('production_demo_published_identity_changed', "The {$programCode} published catalog snapshot no longer matches its current target mapping.");
            }
        }
    }

    /** @return array<string,mixed> */
    private function ensureTargetSourceRevision(array $package, array $sourceProgram, User $actor, Program $program, AcademicCycle $cycle, array $mappings, string $idempotencyKey): AdmissionBenchmarkRevision
    {
        $this->assertOriginContentDigest($sourceProgram);
        $sourceContent = $sourceProgram['content'];
        $baseContent = $sourceContent;
        foreach ([BenchmarkSuccessorDraftContent::PROFILES, BenchmarkSuccessorDraftContent::SYNTHETIC_GENERATION,
            BenchmarkSuccessorDraftContent::SYNTHETIC_CONTEXT, BenchmarkSuccessorDraftContent::UNREVIEWED_IDENTITIES] as $field) {
            unset($baseContent[$field]);
        }
        $defaults = $this->defaults->forProgram((string) $program->code);
        $expectedBase = [
            'categories' => $defaults['categories'],
            'weights' => $defaults['weights'],
            BenchmarkSuccessorDraftContent::DRAFT_PROPOSAL => $defaults['draft_proposal'],
            BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS => $defaults['education_relationship_proposals'],
        ];
        if (! hash_equals($this->packageContract->digest($baseContent), $this->packageContract->digest($expectedBase))) {
            throw new BenchmarkDraftConflict('production_demo_source_defaults_changed', "The {$program->code} source content does not match this candidate's maintained default package.");
        }
        $stageKey = $this->draftKey('base', $idempotencyKey, $package['package_sha256'], (string) $program->code);
        $startKey = $this->draftKey('start', $idempotencyKey, $package['package_sha256'], (string) $program->code);
        $started = $this->start->handle($actor, $program, $cycle, 'Production demo package import '.$package['package_sha256'], $startKey);
        $draft = AdmissionBenchmarkDraft::query()->whereKey($started->draft_id)->firstOrFail();
        $history = $this->draftProtocol->verifiedCurrentChain($draft);
        $startRevision = $history['revisions']->firstWhere('version', 1);
        if ($startRevision === null || $startRevision->content !== []) {
            throw new BenchmarkDraftConflict('production_demo_target_draft_collision', "The {$program->code} target draft root is not the exact empty import root.");
        }

        return $this->save->handleResearchDefaults(
            $actor,
            $program,
            $cycle,
            $expectedBase,
            1,
            'Production demo package import '.$package['package_sha256'],
            $stageKey,
        );
    }

    private function ensureTargetMappedRevision(array $package, array $sourceProgram, AdmissionBenchmarkRevision $baseRevision, User $actor, Program $program, AcademicCycle $cycle, array $mappings, string $idempotencyKey): AdmissionBenchmarkRevision
    {
        $draft = AdmissionBenchmarkDraft::query()->where('institution_id', $program->institution_id)
            ->where('academic_cycle_id', $cycle->id)->where('program_id', $program->id)->firstOrFail();
        $history = $this->draftProtocol->verifiedCurrentChain($draft);
        $existing = $history['revisions']->firstWhere('version', 3);
        if ($existing === null && ((int) $draft->current_version !== 2 || $history['current']?->id !== $baseRevision->id)) {
            throw new BenchmarkDraftConflict('production_demo_target_revision_stale', "The {$program->code} source base changed before mapped import.");
        }
        $preview = $this->profilePreview->handle(
            $actor,
            $program,
            $cycle,
            (string) $baseRevision->revision_identity,
            ProductionDemoSuccessorPackage::PROFILE_SETTINGS,
        );
        if (($preview['candidate_count'] ?? null) !== 12 || count($preview['candidates'] ?? []) !== 12) {
            throw new BenchmarkDraftConflict('production_demo_profile_generation_unavailable', "The {$program->code} target cannot reproduce the exact 12 synthetic demo profiles.");
        }
        $sourceProfiles = $sourceProgram['content'][BenchmarkSuccessorDraftContent::PROFILES] ?? [];
        $sourceByPattern = [];
        foreach ($sourceProfiles as $sourceProfile) {
            $generation = $sourceProfile['generation'] ?? [];
            $sourceByPattern[$this->profileNaturalKey($generation)] = $sourceProfile;
        }
        $content = [
            'categories' => $baseRevision->content['categories'],
            'weights' => $baseRevision->content['weights'],
            BenchmarkSuccessorDraftContent::DRAFT_PROPOSAL => $baseRevision->content[BenchmarkSuccessorDraftContent::DRAFT_PROPOSAL],
            BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS => $baseRevision->content[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS],
        ];
        $profiles = [];
        $syntheticContext = [];
        $selections = [];
        foreach ($preview['candidates'] as $index => $candidate) {
            $key = $this->profileNaturalKey($candidate['generation'] ?? []);
            $sourceProfile = $sourceByPattern[$key] ?? null;
            if ($sourceProfile === null || ($candidate['can_add'] ?? false) !== true
                || ($sourceProfile['name'] ?? null) !== ($candidate['name'] ?? null)
                || ! ProductionDemoProfileEquivalence::same($sourceProfile['values'] ?? null, $candidate['values'] ?? null)
                || ! ProductionDemoProfileEquivalence::same($sourceProfile['target_y'] ?? null, $candidate['target_y'] ?? null)) {
                throw new BenchmarkDraftConflict('production_demo_profile_mismatch', "The {$program->code} target did not reproduce the exact source profile values.");
            }
            $profileId = $this->profileIdentity($package['package_sha256'], $program, $cycle, $index);
            $profiles[$profileId] = [
                'name' => $candidate['name'],
                'values' => $candidate['values'],
                'target_y' => $candidate['target_y'],
                'generation' => $candidate['generation'],
            ];
            $scenario = $candidate['generation']['education_scenario'];
            $syntheticContext[$profileId] = ['pathway' => $scenario['pathway'], 'category' => $scenario['category']];
            $selections[$profileId] = $candidate['candidate_id'];
        }
        $content[BenchmarkSuccessorDraftContent::PROFILES] = $profiles;
        $content[BenchmarkSuccessorDraftContent::SYNTHETIC_GENERATION] = BenchmarkSuccessorDraftContent::GENERATOR_IDENTITY;
        $content[BenchmarkSuccessorDraftContent::SYNTHETIC_CONTEXT] = [
            'definition' => CmiDefinition::IDENTITY,
            'profiles' => $syntheticContext,
        ];
        $pendingIdentities = [];
        foreach ($mappings as $mapping) {
            if (! $mapping['identity']['included']) {
                continue;
            }
            $entry = $mapping['entry'];
            $pendingIdentities[] = [
                'pathway' => (string) $entry->category,
                'source_entry_id' => (int) $entry->id,
                'expected_entry_version' => (int) $entry->version,
            ];
        }
        if (count($pendingIdentities) !== 573) {
            throw new BenchmarkDraftConflict('production_demo_target_active_catalog_incomplete', 'The mapped import requires exactly the 573 approved active catalog identities.');
        }
        usort($pendingIdentities, static fn (array $a, array $b): int => $a['source_entry_id'] <=> $b['source_entry_id']);
        $selection = [[
            'source_revision_identity' => (string) $baseRevision->revision_identity,
            'settings' => ProductionDemoSuccessorPackage::PROFILE_SETTINGS,
            'selections' => $selections,
        ]];

        return $this->save->handle(
            $actor,
            $program,
            $cycle,
            $content,
            2,
            'Production demo package import '.$package['package_sha256'],
            $this->draftKey('mapped', $idempotencyKey, $package['package_sha256'], (string) $program->code),
            $pendingIdentities,
            $selection,
        );
    }

    private function assertOriginContentDigest(array $sourceProgram): void
    {
        if (! hash_equals((string) $sourceProgram['source_content_sha256'], $this->draftProtocol->contentDigest($sourceProgram['content']))) {
            throw new BenchmarkDraftConflict('production_demo_source_content_changed', 'The reviewed source revision content digest does not match its exported content.');
        }
    }

    /** @param array<string,mixed> $package @param array<string,array<string,mixed>> $targetRevisionMap @param array<string,array<string,mixed>> $mappings */
    private function recordOrigins(
        array $package,
        User $actor,
        Institution $institution,
        AcademicCycle $cycle,
        AdmissionBenchmarkSet $set,
        ?AdmissionBenchmarkActivation $activation,
        array $targetRevisionMap,
        array $mappings,
        string $idempotencyKey,
        string $stage,
    ): int {
        if (! in_array($stage, ['published', 'activated'], true)
            || ($stage === 'published' && $activation !== null)
            || ($stage === 'activated' && $activation === null)) {
            throw new BenchmarkDraftConflict('production_demo_origin_stage_invalid', 'The origin ledger stage must match the separately authorized publication or activation.');
        }
        $mappingDigest = $this->packageContract->digest($this->mappingProjection($mappings));
        $targetDatabase = (string) DB::connection()->getDatabaseName();
        $targetDatabaseIdentity = $this->packageContract->currentDatabaseIdentityDigest();

        return DB::transaction(function () use ($package, $actor, $institution, $cycle, $set, $activation, $targetRevisionMap, $mappingDigest, $idempotencyKey, $stage, $targetDatabase, $targetDatabaseIdentity): int {
            $rows = ProductionDemoBenchmarkOrigin::query()->where('target_institution_id', $institution->id)
                ->where('target_academic_cycle_id', $cycle->id)->where('source_package_sha256', $package['package_sha256'])
                ->where('stage', $stage)->orderBy('program_code')->lockForUpdate()->get();
            if ($rows->count() === 13) {
                foreach ($rows as $row) {
                    $target = $targetRevisionMap[$row->program_code] ?? null;
                    $source = $package['programs'][$row->program_code] ?? null;
                    $activationMatches = $activation === null
                        ? $row->target_activation_id === null
                        : (int) $row->target_activation_id === (int) $activation->id;
                    if ($target === null || $source === null || $row->stage !== $stage
                        || (int) $row->source_program_id !== (int) $source['source_program_id']
                        || $row->source_revision_identity !== $source['source_revision_identity']
                        || ! hash_equals((string) $row->source_database_identity_sha256, (string) $package['source']['database_identity_sha256'])
                        || (int) $row->source_set_version !== (int) $package['source']['set_version']
                        || (int) $row->source_revision_id !== (int) $source['source_revision_id']
                        || (int) $row->source_revision_version !== (int) $source['source_revision_version']
                        || ! hash_equals((string) $row->source_schema_sha256, (string) $source['schema_sha256'])
                        || $row->target_database !== $targetDatabase
                        || ! hash_equals((string) $row->target_database_identity_sha256, $targetDatabaseIdentity)
                        || ! hash_equals((string) $row->source_content_sha256, (string) $source['source_content_sha256'])
                        || ! hash_equals((string) $row->source_fingerprint_sha256, (string) $source['source_fingerprint_sha256'])
                        || ! hash_equals((string) $row->source_set_content_sha256, (string) $package['source']['set_content_sha256'])
                        || $row->source_database !== $package['source']['database']
                        || (int) $row->source_institution_id !== (int) $package['source']['institution_id']
                        || $row->source_institution_code !== $package['source']['institution_code']
                        || (int) $row->source_cycle_id !== (int) $package['source']['cycle_id']
                        || $row->source_cycle_code !== $package['source']['cycle_code']
                        || (int) $row->source_set_id !== (int) $package['source']['set_id']
                        || (int) $row->source_activation_id !== (int) $package['source']['activation_id']
                        || (int) $row->source_export_actor_id !== (int) $package['source']['export_actor_id']
                        || (int) $row->target_benchmark_set_id !== (int) $set->id
                        || ! $activationMatches
                        || (int) $row->target_program_id !== (int) $target['program']->id
                        || (int) $row->target_revision_id !== (int) $target['revision']->id
                        || ! hash_equals((string) $row->target_revision_identity, (string) $target['revision']->revision_identity)
                        || ! hash_equals((string) $row->target_content_sha256, (string) $target['revision']->content_sha256)
                        || ! hash_equals((string) $row->target_schema_sha256, (string) $set->schema_sha256)
                        || ! hash_equals((string) $row->target_source_fingerprint_sha256, (string) $target['source_fingerprint_sha256'])
                        || ! hash_equals((string) $row->catalog_mapping_sha256, $mappingDigest)
                        || $row->excluded_relationships !== $source['excluded_relationships']
                        || $row->idempotency_key !== $idempotencyKey) {
                        throw new BenchmarkDraftConflict('production_demo_origin_ledger_conflict', 'Existing origin ledger rows do not match this exact source-to-target replay.');
                    }
                }

                return 13;
            }
            if ($rows->isNotEmpty()) {
                throw new BenchmarkDraftConflict('production_demo_origin_ledger_partial', 'A partial origin ledger is immutable and blocks automatic reconstruction.');
            }

            foreach (ProductionDemoSuccessorPackage::PROGRAM_CODES as $code) {
                $source = $package['programs'][$code];
                $target = $targetRevisionMap[$code];
                ProductionDemoBenchmarkOrigin::query()->create([
                    'stage' => $stage,
                    'source_package_sha256' => $package['package_sha256'],
                    'source_database' => $package['source']['database'],
                    'source_database_identity_sha256' => $package['source']['database_identity_sha256'],
                    'source_institution_id' => $package['source']['institution_id'],
                    'source_institution_code' => $package['source']['institution_code'],
                    'source_cycle_id' => $package['source']['cycle_id'],
                    'source_cycle_code' => $package['source']['cycle_code'],
                    'source_set_id' => $package['source']['set_id'],
                    'source_set_version' => $package['source']['set_version'],
                    'source_activation_id' => $package['source']['activation_id'],
                    'source_program_id' => $source['source_program_id'],
                    'program_code' => $code,
                    'source_revision_identity' => $source['source_revision_identity'],
                    'source_revision_id' => $source['source_revision_id'],
                    'source_revision_version' => $source['source_revision_version'],
                    'source_content_sha256' => $source['source_content_sha256'],
                    'source_fingerprint_sha256' => $source['source_fingerprint_sha256'],
                    'source_set_content_sha256' => $package['source']['set_content_sha256'],
                    'source_schema_sha256' => $source['schema_sha256'],
                    'target_institution_id' => $institution->id,
                    'target_database' => $targetDatabase,
                    'target_database_identity_sha256' => $targetDatabaseIdentity,
                    'target_academic_cycle_id' => $cycle->id,
                    'target_program_id' => $target['program']->id,
                    'target_revision_id' => $target['revision']->id,
                    'target_revision_identity' => $target['revision']->revision_identity,
                    'target_content_sha256' => $target['revision']->content_sha256,
                    'target_schema_sha256' => $set->schema_sha256,
                    'target_source_fingerprint_sha256' => $target['source_fingerprint_sha256'],
                    'target_benchmark_set_id' => $set->id,
                    'target_activation_id' => $activation?->id,
                    'source_export_actor_id' => $package['source']['export_actor_id'],
                    'imported_by_user_id' => $actor->id,
                    'catalog_mapping_sha256' => $mappingDigest,
                    'excluded_relationships' => $source['excluded_relationships'],
                    'idempotency_key' => $idempotencyKey,
                    'created_at' => now(),
                ]);
            }

            $this->audit->handle('admission_benchmark.production_demo.origin_recorded', [
                'stage' => $stage,
                'source_package_sha256' => $package['package_sha256'],
                'source_set_content_sha256' => $package['source']['set_content_sha256'],
                'target_institution_id' => $institution->id,
                'target_cycle_id' => $cycle->id,
                'target_set_id' => $set->id,
                'target_activation_id' => $activation?->id,
                'catalog_mapping_sha256' => $mappingDigest,
                'program_count' => 13,
            ], (string) $actor->id);

            return 13;
        });
    }

    /** @param array<string,array<string,mixed>> $mappings @return list<array<string,mixed>> */
    private function mappingProjection(array $mappings): array
    {
        $rows = [];
        foreach ($mappings as $mapping) {
            $identity = $mapping['identity'];
            $entry = $mapping['entry'];
            $rows[] = [
                'pathway' => $identity['pathway'],
                'source_namespace' => $identity['source_namespace'],
                'source_key' => $identity['source_key'],
                'source_demo_label' => $identity['demo_label'],
                'source_demo_label_provenance' => $identity['demo_label_provenance'],
                'target_entry_id' => (int) $entry->id,
                'target_category' => (string) $entry->category,
                'target_name' => (string) $entry->name,
                'target_version' => (int) $entry->version,
                'target_acronym' => $entry->acronym,
                'target_demo_label' => $entry->demo_label,
                'target_classification' => $entry->classification,
                'target_aliases' => $entry->aliases ?? [],
                'target_active' => (bool) $entry->is_active,
                'target_qualification_level' => $entry->qualification_level,
                'crosswalk_source_version' => $mapping['crosswalk']->source_version,
                'crosswalk_source_category' => $mapping['crosswalk']->source_category,
                'crosswalk_source_status' => $mapping['crosswalk']->source_status,
            ];
        }
        usort($rows, static fn (array $a, array $b): int => [$a['pathway'], $a['source_namespace'], $a['source_key']] <=> [$b['pathway'], $b['source_namespace'], $b['source_key']]);

        return $rows;
    }

    /** @param array<string,mixed> $package @param array<string,array<string,mixed>> $programs @param array<string,string> $targetFingerprints @return list<array<string,mixed>> */
    private function programSummary(array $package, EloquentCollection $programs, array $targetFingerprints): array
    {
        return array_map(static fn (string $code): array => [
            'code' => $code,
            'source_revision_identity' => $package['programs'][$code]['source_revision_identity'],
            'source_content_sha256' => $package['programs'][$code]['source_content_sha256'],
            'source_fingerprint_sha256' => $package['programs'][$code]['source_fingerprint_sha256'],
            'target_fingerprint_sha256' => $targetFingerprints[$code],
            'included_relationships' => 564,
            'excluded_relationships' => count($package['programs'][$code]['excluded_relationships']),
            'target_program_id' => (int) $programs->get($code)->id,
        ], ProductionDemoSuccessorPackage::PROGRAM_CODES);
    }

    private function validateRequest(string $targetDatabase, string $reason, string $idempotencyKey): string
    {
        $reason = trim($reason);
        if ($targetDatabase === '' || $reason === '' || mb_strlen($reason) > 500
            || $idempotencyKey === '' || mb_strlen($idempotencyKey) > 128) {
            throw new RuntimeException('A target database, publication reason, and stable idempotency key are required.');
        }

        return $reason;
    }

    /** @param array<string,mixed> $generation */
    private function profileNaturalKey(array $generation): string
    {
        return $this->packageContract->digest([
            'pattern' => $generation['pattern'] ?? null,
            'anchor' => $generation['anchor'] ?? null,
            'education_scenario' => $generation['education_scenario'] ?? null,
        ]);
    }

    private function profileIdentity(string $packageDigest, Program $program, AcademicCycle $cycle, int $index): string
    {
        $hex = substr(hash('sha256', implode(':', ['production-demo-cmi-profile-v1', $packageDigest, $program->id, $cycle->id, $index])), 0, 32);
        $hex[12] = '5';
        $hex[16] = dechex((hexdec($hex[16]) & 0x3) | 0x8);

        return substr($hex, 0, 8).'-'.substr($hex, 8, 4).'-'.substr($hex, 12, 4).'-'.substr($hex, 16, 4).'-'.substr($hex, 20);
    }

    private function draftKey(string $stage, string $idempotencyKey, string $packageDigest, string $programCode): string
    {
        return 'prod-demo-'.$stage.'-'.substr(hash('sha256', implode(':', [$idempotencyKey, $packageDigest, $programCode])), 0, 56);
    }

    private function actionKey(string $stage, string $idempotencyKey, string $packageDigest, int $institutionId, int $cycleId): string
    {
        return 'prod-demo-'.$stage.'-'.substr(hash('sha256', implode(':', [$idempotencyKey, $packageDigest, $institutionId, $cycleId])), 0, 48);
    }
}
