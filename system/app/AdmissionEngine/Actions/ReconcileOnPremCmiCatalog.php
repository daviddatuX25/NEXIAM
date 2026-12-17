<?php

namespace App\AdmissionEngine\Actions;

use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Support\ProductionDemoSuccessorPackage;
use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\RecordAuditEvent;
use App\Foundation\Actions\SaveEducationCatalogEntry;
use App\Foundation\Actions\SetEducationCatalogLifecycle;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final readonly class ReconcileOnPremCmiCatalog
{
    private const string TARGET_DATABASE = 'document_submission_demo';

    private const string TARGET_DATABASE_HOST = 'postgres';

    private const int TARGET_DATABASE_PORT = 5432;

    private const string TARGET_DATABASE_USER = 'document_submission_demo';

    private const string TARGET_DATABASE_SERVER_ADDRESS = '192.168.224.2';

    private const string BACHELOR_SOURCE_CLASSIFICATION = 'bachelor-by-explicit-title; discipline-unclassified';

    public function __construct(
        private ProductionDemoSuccessorPackage $packageContract,
        private CapabilityAuthorizer $authorizer,
        private SaveEducationCatalogEntry $saveEntry,
        private SetEducationCatalogLifecycle $setLifecycle,
        private RecordAuditEvent $audit,
    ) {}

    /** @param array<string,mixed> $sourcePackage @return array<string,mixed> */
    public function preview(
        array $sourcePackage,
        string $reviewedSourceDigest,
        string $targetDatabase,
        User $actor,
        Institution $institution,
        AcademicCycle $cycle,
        string $idempotencyKey,
    ): array {
        $package = $this->packageContract->verify($sourcePackage, $reviewedSourceDigest);
        $this->assertTarget($package, $targetDatabase, $actor, $institution, $cycle, $idempotencyKey);
        $this->authorize($actor, (int) $institution->id);
        $resolved = $this->resolve($package, $institution);
        $state = $this->inspect($resolved, $cycle, $institution);
        $plan = $this->plan($package, $targetDatabase, $actor, $institution, $cycle, $idempotencyKey, $state);

        return [
            'status' => $state['status'],
            'plan_sha256' => $this->packageContract->digest($plan),
            'source_package_sha256' => $package['package_sha256'],
            'target_database' => $targetDatabase,
            'target_database_identity_sha256' => $this->packageContract->currentDatabaseIdentityDigest(),
            'target_server_identity_sha256' => $this->targetServerIdentityDigest(),
            'target_institution_code' => (string) $institution->code,
            'target_cycle_code' => (string) $cycle->code,
            'catalog_actor_id' => (int) $actor->id,
            'source_identity_count' => 576,
            'included_identity_count' => 573,
            'excluded_only_identity_count' => 3,
            'bachelor_metadata_updates' => $state['bachelor_updates'],
            'demo_label_updates' => $state['demo_label_updates'],
            'lifecycle_updates' => $state['lifecycle_updates'],
            'target_state' => $state['projection'],
            'database_writes' => 0,
        ];
    }

    /** @param array<string,mixed> $sourcePackage @return array<string,mixed> */
    public function apply(
        array $sourcePackage,
        string $reviewedSourceDigest,
        string $targetDatabase,
        User $actor,
        Institution $institution,
        AcademicCycle $cycle,
        string $idempotencyKey,
        string $confirmedPlanDigest,
    ): array {
        $package = $this->packageContract->verify($sourcePackage, $reviewedSourceDigest);
        $this->assertTarget($package, $targetDatabase, $actor, $institution, $cycle, $idempotencyKey);
        if (! preg_match('/\A[a-f0-9]{64}\z/D', $confirmedPlanDigest)) {
            throw new RuntimeException('A reviewed reconciliation plan SHA-256 is required.');
        }

        return DB::transaction(function () use ($package, $reviewedSourceDigest, $targetDatabase, $actor, $institution, $cycle, $idempotencyKey, $confirmedPlanDigest): array {
            $lockedInstitution = Institution::query()->whereKey($institution->id)->lockForUpdate()->firstOrFail();
            $this->authorize($actor, (int) $lockedInstitution->id);
            $receipt = $this->hasReceipt($package, $actor, $lockedInstitution, $cycle, $idempotencyKey, $confirmedPlanDigest);
            if ($receipt !== null) {
                return [
                    'status' => 'already_reconciled',
                    'source_package_sha256' => $package['package_sha256'],
                    'target_database' => $targetDatabase,
                    'target_institution_code' => (string) $lockedInstitution->code,
                    'target_cycle_code' => (string) $cycle->code,
                    'bachelor_metadata_updates' => count($receipt['bachelor_entry_ids'] ?? []),
                    'demo_label_updates' => count($receipt['demo_label_entry_ids'] ?? []),
                    'lifecycle_updates' => count($receipt['activated_entry_ids'] ?? []),
                    'database_writes' => 0,
                ];
            }

            $review = $this->preview($package, $reviewedSourceDigest, $targetDatabase, $actor, $lockedInstitution, $cycle, $idempotencyKey);
            if ($review['status'] !== 'ready' || ! hash_equals((string) $review['plan_sha256'], $confirmedPlanDigest)) {
                throw new BenchmarkDraftConflict('on_prem_cmi_reconciliation_stale', 'The reviewed source, target mapping, entry versions, lifecycle, or plan confirmation changed. Preview again.');
            }

            $resolved = $this->resolve($package, $lockedInstitution, true);
            $state = $this->inspect($resolved, $cycle, $lockedInstitution);
            $lockedPlan = $this->plan($package, $targetDatabase, $actor, $lockedInstitution, $cycle, $idempotencyKey, $state);
            if (! hash_equals($confirmedPlanDigest, $this->packageContract->digest($lockedPlan)) || $state['status'] !== 'ready') {
                throw new BenchmarkDraftConflict('on_prem_cmi_reconciliation_stale', 'Target state changed while locks were acquired; no reconciliation was applied.');
            }

            $saveKeys = [];
            foreach ($state['bachelor_updates'] as $update) {
                $entry = $update['entry'];
                $saveKey = $this->actionKey('bachelor', $package['package_sha256'], (int) $lockedInstitution->id, $idempotencyKey, $update['source_namespace'], $update['source_key']);
                $this->saveEntry->handle([
                    'id' => (int) $entry->id,
                    'expected_version' => (int) $entry->version,
                    'idempotency_key' => $saveKey,
                    'category' => 'previous_courses',
                    'name' => (string) $entry->name,
                    'aliases' => $entry->aliases ?? [],
                    'acronym' => $entry->acronym,
                    'qualification_level' => 'bachelor',
                    'discipline_code' => $entry->discipline_code,
                    'discipline_name' => $entry->discipline_name,
                ], $actor, $lockedInstitution);
                $saveKeys[] = $saveKey;
            }
            foreach ($state['demo_label_updates'] as $update) {
                $entry = $update['entry'];
                $saveKey = $this->actionKey('demo-label', $package['package_sha256'], (int) $lockedInstitution->id, $idempotencyKey, $update['source_namespace'], $update['source_key']);
                $this->saveEntry->handle([
                    'id' => (int) $entry->id,
                    'expected_version' => (int) $entry->version,
                    'idempotency_key' => $saveKey,
                    'category' => 'strands',
                    'name' => (string) $entry->name,
                    'aliases' => $entry->aliases ?? [],
                    'acronym' => null,
                    'demo_label' => $update['demo_label'],
                    'classification' => $entry->classification,
                ], $actor, $lockedInstitution);
                $saveKeys[] = $saveKey;
            }

            foreach (['strands', 'previous_courses'] as $category) {
                $entries = array_values(array_filter(
                    $state['lifecycle_updates'],
                    static fn (array $update): bool => $update['entry']->category === $category,
                ));
                if ($entries === []) {
                    continue;
                }
                $selectedIds = array_map(static fn (array $update): int => (int) $update['entry']->id, $entries);
                $versions = [];
                foreach ($entries as $update) {
                    $version = (int) $update['entry']->version;
                    foreach ($state['bachelor_updates'] as $saved) {
                        if ((int) $saved['entry']->id === (int) $update['entry']->id) {
                            $version++;
                        }
                    }
                    foreach ($state['demo_label_updates'] as $saved) {
                        if ((int) $saved['entry']->id === (int) $update['entry']->id) {
                            $version++;
                        }
                    }
                    $versions[(int) $update['entry']->id] = $version;
                }
                $this->setLifecycle->handle(
                    $actor,
                    $lockedInstitution,
                    $category,
                    $selectedIds,
                    $versions,
                    true,
                    $this->actionKey('activate-'.$category, $package['package_sha256'], (int) $lockedInstitution->id, $idempotencyKey),
                );
            }
            $catalogResultDigest = $this->reconciledCatalogResultDigest($package, $this->resolve($package, $lockedInstitution));

            $this->audit->handle('admission_benchmark.on_prem_cmi_catalog_reconciled', [
                'source_package_sha256' => $package['package_sha256'],
                'plan_sha256' => $confirmedPlanDigest,
                'idempotency_key' => $idempotencyKey,
                'target_server_identity_sha256' => $this->targetServerIdentityDigest(),
                'target_database' => $targetDatabase,
                'target_database_identity_sha256' => $this->packageContract->currentDatabaseIdentityDigest(),
                'target_institution_id' => (int) $lockedInstitution->id,
                'target_cycle_id' => (int) $cycle->id,
                'catalog_result_sha256' => $catalogResultDigest,
                'bachelor_entry_ids' => array_map(static fn (array $update): int => (int) $update['entry']->id, $state['bachelor_updates']),
                'demo_label_entry_ids' => array_map(static fn (array $update): int => (int) $update['entry']->id, $state['demo_label_updates']),
                'activated_entry_ids' => array_map(static fn (array $update): int => (int) $update['entry']->id, $state['lifecycle_updates']),
                'save_receipt_keys' => $saveKeys,
            ], (string) $actor->id);

            return [
                'status' => 'reconciled',
                'source_package_sha256' => $package['package_sha256'],
                'target_database' => $targetDatabase,
                'target_institution_code' => (string) $lockedInstitution->code,
                'target_cycle_code' => (string) $cycle->code,
                'bachelor_metadata_updates' => count($state['bachelor_updates']),
                'demo_label_updates' => count($state['demo_label_updates']),
                'lifecycle_updates' => count($state['lifecycle_updates']),
                'database_writes' => count($state['bachelor_updates']) + count($state['demo_label_updates']) + count($state['lifecycle_updates']),
            ];
        });
    }

    /** @param array<string,mixed> $package @return array<string,mixed> */
    private function resolve(array $package, Institution $institution, bool $lock = false): array
    {
        $identities = $package['catalog_identities'];
        $namespaces = array_values(array_unique(array_column($identities, 'source_namespace')));
        $keys = array_values(array_unique(array_column($identities, 'source_key')));
        $query = DB::table('education_catalog_source_crosswalks')->where('institution_id', $institution->id)
            ->whereIn('source_namespace', $namespaces)->whereIn('source_key', $keys)
            ->orderBy('source_namespace')->orderBy('source_key')->orderBy('education_catalog_entry_id');
        if ($lock) {
            $query->lockForUpdate();
        }
        $crosswalks = $query->get()->groupBy(static fn (object $row): string => $row->source_namespace."\0".$row->source_key);
        $entryIds = $crosswalks->flatten(1)->pluck('education_catalog_entry_id')->map(static fn ($id): int => (int) $id)->unique()->all();
        $entriesQuery = EducationCatalogEntry::query()->where('institution_id', $institution->id)->whereIn('id', $entryIds);
        if ($lock) {
            $entriesQuery->lockForUpdate();
        }
        $entries = $entriesQuery->get()->keyBy(static fn (EducationCatalogEntry $entry): int => (int) $entry->id);
        if (count($identities) !== 576 || $crosswalks->count() !== 576 || count($entryIds) !== 576) {
            throw new BenchmarkDraftConflict('on_prem_cmi_identity_coverage', 'The target must resolve the exact 576 distinct source identities without missing, shared, or ambiguous crosswalks.');
        }
        $resolved = [];
        foreach ($identities as $identity) {
            $tuple = $identity['source_namespace']."\0".$identity['source_key'];
            $matches = $crosswalks->get($tuple, collect());
            if ($matches->count() !== 1) {
                throw new BenchmarkDraftConflict('on_prem_cmi_identity_ambiguous', 'A source identity is missing or has multiple target crosswalks.');
            }
            $crosswalk = $matches->first();
            $entry = $entries->get((int) $crosswalk->education_catalog_entry_id);
            $sourceCrosswalk = $identity['snapshot']['crosswalk'];
            if ($entry === null || $entry->category !== $identity['pathway']
                || (int) $crosswalk->education_catalog_entry_id !== (int) $entry->id
                || $crosswalk->source_url !== ($sourceCrosswalk['source_url'] ?? null)
                || $crosswalk->source_as_of !== ($sourceCrosswalk['source_as_of'] ?? null)
                || $crosswalk->source_version !== ($sourceCrosswalk['source_version'] ?? null)
                || $crosswalk->source_category !== ($sourceCrosswalk['source_category'] ?? null)
                || $crosswalk->source_classification !== ($sourceCrosswalk['source_classification'] ?? null)
                || $crosswalk->source_status !== ($sourceCrosswalk['source_status'] ?? null)) {
                throw new BenchmarkDraftConflict('on_prem_cmi_identity_conflict', 'A target source mapping or source provenance changed from the verified package.');
            }
            $resolved[$tuple] = ['identity' => $identity, 'entry' => $entry, 'crosswalk' => $crosswalk];
        }

        return $resolved;
    }

    /** @param array<string,mixed> $package @param array<string,array{identity:array<string,mixed>,entry:EducationCatalogEntry,crosswalk:object}> $resolved */
    private function reconciledCatalogResultDigest(array $package, array $resolved): string
    {
        $projection = [];
        foreach ($package['catalog_identities'] as $identity) {
            $tuple = $identity['source_namespace']."\0".$identity['source_key'];
            $mapping = $resolved[$tuple] ?? null;
            if ($mapping === null) {
                throw new BenchmarkDraftConflict('on_prem_cmi_identity_missing', 'The reconciled catalog result no longer resolves every pinned source identity.');
            }
            $entry = $mapping['entry'];
            if ($entry->name !== $identity['snapshot']['label']
                || ($identity['included'] && ! $entry->is_active)) {
                throw new BenchmarkDraftConflict('on_prem_cmi_result_changed', 'The reconciled catalog result no longer matches the approved target state.');
            }
            if ($identity['pathway'] === 'previous_courses'
                && $identity['source_namespace'] === 'application-suggestions.json#programs'
                && ($identity['snapshot']['crosswalk']['source_classification'] ?? null) === null
                && preg_match('/\\ABachelor\\b/u', (string) $identity['snapshot']['label']) === 1
                && $entry->qualification_level !== 'bachelor') {
                throw new BenchmarkDraftConflict('on_prem_cmi_result_changed', 'An explicitly Bachelor-titled target no longer has its reviewed qualification classification.');
            }
            if ($identity['pathway'] === 'strands' && $identity['included'] && $identity['demo_label'] !== null) {
                $hasDemoLabel = $entry->demo_label === $identity['demo_label'] && $entry->acronym === null;
                $preservesLocalAcronym = $entry->demo_label === null && is_string($entry->acronym) && trim($entry->acronym) !== '';
                if (! $hasDemoLabel && ! $preservesLocalAcronym) {
                    throw new BenchmarkDraftConflict('on_prem_cmi_result_changed', 'An approved demo strand has neither its exact demo label nor a preserved local acronym.');
                }
            }
            $projection[] = [
                'pathway' => $identity['pathway'],
                'source_namespace' => $identity['source_namespace'],
                'source_key' => $identity['source_key'],
                'included' => (bool) $identity['included'],
                'entry_attributes' => $entry->getAttributes(),
                'crosswalk_attributes' => (array) $mapping['crosswalk'],
            ];
        }

        if (count($projection) !== 576) {
            throw new BenchmarkDraftConflict('on_prem_cmi_result_changed', 'The reconciled catalog result no longer has the exact 576 pinned source identities.');
        }

        return $this->packageContract->digest($projection);
    }

    /** @param array<string,array{identity:array<string,mixed>,entry:EducationCatalogEntry}> $resolved @return array<string,mixed> */
    private function inspect(array $resolved, AcademicCycle $cycle, Institution $institution): array
    {
        $bachelor = [];
        $labels = [];
        $lifecycle = [];
        $projection = [];
        $included = 0;
        $excluded = 0;
        foreach ($resolved as $tuple => $mapping) {
            $identity = $mapping['identity'];
            $entry = $mapping['entry'];
            if ($identity['included']) {
                $included++;
            } else {
                $excluded++;
            }
            if ($entry->name !== $identity['snapshot']['label']) {
                throw new BenchmarkDraftConflict('on_prem_cmi_target_name_conflict', 'A mapped target entry name differs from the pinned source identity.');
            }
            if ($entry->category === 'previous_courses'
                && $identity['source_namespace'] === 'application-suggestions.json#programs'
                && ($identity['snapshot']['crosswalk']['source_classification'] ?? null) === null
                && preg_match('/\ABachelor\b/u', (string) $identity['snapshot']['label']) === 1) {
                if ($entry->qualification_level === null) {
                    $bachelor[] = [...$mapping, 'source_namespace' => $identity['source_namespace'], 'source_key' => $identity['source_key']];
                } elseif ($entry->qualification_level !== 'bachelor') {
                    throw new BenchmarkDraftConflict('on_prem_cmi_bachelor_conflict', 'An explicitly Bachelor-titled source identity has a conflicting target qualification.');
                }
            }
            if ($entry->category === 'strands' && $identity['included'] && $identity['demo_label'] !== null) {
                if ($entry->demo_label !== null && $entry->demo_label !== $identity['demo_label']) {
                    throw new BenchmarkDraftConflict('on_prem_cmi_demo_label_conflict', 'A mapped strand already has a different demo label.');
                }
                if ($entry->demo_label === null && ($entry->acronym === null || trim((string) $entry->acronym) === '')) {
                    $labels[] = [...$mapping, 'source_namespace' => $identity['source_namespace'], 'source_key' => $identity['source_key'], 'demo_label' => $identity['demo_label']];
                }
                if ($entry->demo_label !== null && $entry->acronym !== null) {
                    throw new BenchmarkDraftConflict('on_prem_cmi_acronym_label_conflict', 'A strand cannot carry both an official acronym and demo label.');
                }
            }
            if ($identity['included'] && ! $entry->is_active) {
                $lifecycle[] = $mapping;
            }
            $projection[] = [
                'source_namespace' => $identity['source_namespace'],
                'source_key' => $identity['source_key'],
                'included' => (bool) $identity['included'],
                'entry_id' => (int) $entry->id,
                'version' => (int) $entry->version,
                'is_active' => (bool) $entry->is_active,
                'name' => (string) $entry->name,
                'acronym' => $entry->acronym,
                'demo_label' => $entry->demo_label,
                'qualification_level' => $entry->qualification_level,
                'discipline_code' => $entry->discipline_code,
                'discipline_name' => $entry->discipline_name,
            ];
        }
        $expectedLifecycleIds = array_values(array_unique([
            ...array_map(static fn (array $item): int => (int) $item['entry']->id, $bachelor),
            ...array_map(static fn (array $item): int => (int) $item['entry']->id, $labels),
        ]));
        $actualLifecycleIds = array_map(static fn (array $item): int => (int) $item['entry']->id, $lifecycle);
        sort($expectedLifecycleIds, SORT_NUMERIC);
        sort($actualLifecycleIds, SORT_NUMERIC);
        if ($included !== 573 || $excluded !== 3
            || ! in_array(count($bachelor), [0, 6], true)
            || ! in_array(count($labels), [0, 5], true)
            || ! in_array(count($lifecycle), [0, 11], true)
            || $actualLifecycleIds !== $expectedLifecycleIds) {
            throw new BenchmarkDraftConflict('on_prem_cmi_reconciliation_scope', 'The target does not match the exact reviewed six bachelor, five demo-label, eleven lifecycle, and included/excluded scope.');
        }
        $sets = $this->publishedSetInventory($institution);
        $activations = DB::table('admission_benchmark_activations')->where('institution_id', $institution->id)
            ->where('academic_cycle_id', $cycle->id)->orderBy('sequence')->get(['id', 'benchmark_set_id', 'sequence', 'activated_at', 'superseded_at']);
        $draftHeads = DB::table('admission_benchmark_drafts as drafts')
            ->leftJoin('admission_benchmark_revisions as revisions', function ($join): void {
                $join->on('revisions.draft_id', '=', 'drafts.id')->on('revisions.version', '=', 'drafts.current_version');
            })
            ->join('programs', 'programs.id', '=', 'drafts.program_id')
            ->where('drafts.institution_id', $institution->id)->where('drafts.academic_cycle_id', $cycle->id)
            ->orderBy('programs.code')
            ->get(['programs.code', 'drafts.program_id', 'drafts.id', 'drafts.current_version', 'revisions.revision_identity', 'revisions.content_sha256']);
        $programCount = $draftHeads->count();
        $draftProgramCodes = $draftHeads->pluck('code')->all();
        $expectedProgramCodes = ProductionDemoSuccessorPackage::PROGRAM_CODES;
        sort($draftProgramCodes, SORT_STRING);
        sort($expectedProgramCodes, SORT_STRING);
        $setCount = $sets->count();
        $activationCount = $activations->count();
        $setIds = $sets->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        $currentActivationCount = $activations->whereNull('superseded_at')->count();
        $activationReferencesMissingSet = $activations->contains(
            static fn (object $activation): bool => ! in_array((int) $activation->benchmark_set_id, $setIds, true),
        );
        if ($programCount !== 13 || $draftProgramCodes !== $expectedProgramCodes || $setCount !== 2 || $activationCount < 1
            || $currentActivationCount !== 1 || $activationReferencesMissingSet
            || $draftHeads->contains(static fn (object $draft): bool => $draft->revision_identity === null || $draft->content_sha256 === null)) {
            throw new BenchmarkDraftConflict('on_prem_cmi_benchmark_state', 'The target benchmark set, activation, or 13 exact draft heads differ from the observed on-prem baseline.');
        }

        return [
            'status' => $bachelor === [] && $labels === [] && $lifecycle === [] ? 'already_reconciled' : 'ready',
            'bachelor_updates' => $bachelor,
            'demo_label_updates' => $labels,
            'lifecycle_updates' => $lifecycle,
            'projection' => [
                'identities' => $projection,
                'draft_heads' => $draftHeads->map(static fn (object $row): array => (array) $row)->all(),
                'published_sets' => $sets->map(static fn (object $row): array => (array) $row)->all(),
                'activations' => $activations->map(static fn (object $row): array => (array) $row)->all(),
            ],
        ];
    }

    /** @param array<string,mixed> $package @param array<string,mixed> $state @return array<string,mixed> */
    private function plan(array $package, string $targetDatabase, User $actor, Institution $institution, AcademicCycle $cycle, string $key, array $state): array
    {
        return [
            'contract' => 'on-prem-cmi-catalog-reconciliation-v1',
            'source_package_sha256' => $package['package_sha256'],
            'target_database' => $targetDatabase,
            'target_database_identity_sha256' => $this->packageContract->currentDatabaseIdentityDigest(),
            'target_server_identity_sha256' => $this->targetServerIdentityDigest(),
            'target_institution_id' => (int) $institution->id,
            'target_institution_code' => (string) $institution->code,
            'target_cycle_id' => (int) $cycle->id,
            'target_cycle_code' => (string) $cycle->code,
            'catalog_actor_id' => (int) $actor->id,
            'idempotency_key' => $key,
            'target_state' => $state['projection'],
            'changes' => [
                'bachelor' => array_map(static fn (array $item): int => (int) $item['entry']->id, $state['bachelor_updates']),
                'demo_labels' => array_map(static fn (array $item): int => (int) $item['entry']->id, $state['demo_label_updates']),
                'lifecycle' => array_map(static fn (array $item): int => (int) $item['entry']->id, $state['lifecycle_updates']),
            ],
        ];
    }

    private function assertTarget(array $package, string $database, User $actor, Institution $institution, AcademicCycle $cycle, string $key): void
    {
        if (($database !== self::TARGET_DATABASE && ! app()->environment('testing'))
            || DB::connection()->getDatabaseName() !== $database
            || $database === $package['source']['database']
            || hash_equals((string) $package['source']['database_identity_sha256'], $this->packageContract->currentDatabaseIdentityDigest())
            || (int) $actor->actorScope()->institutionId !== (int) $institution->id
            || (int) $cycle->institution_id !== (int) $institution->id
            || trim($key) === '' || mb_strlen(trim($key)) > 128) {
            throw new AuthorizationException('The exact distinct on-prem target database, institution, cycle, actor scope, and reconciliation key are required.');
        }
        $this->targetServerIdentityDigest();
    }

    private function targetServerIdentityDigest(): string
    {
        $connection = DB::connection();
        $connectionConfig = config('database.connections.'.$connection->getName(), []);
        $identity = [
            'connection' => $connection->getName(),
            'database' => $connection->getDatabaseName(),
            'driver' => $connection->getDriverName(),
        ];

        if (app()->environment('testing')) {
            $testPin = config('admission_engine.on_prem_catalog_test_target_pin');
            if (! is_array($testPin)
                || ($testPin['connection'] ?? null) !== $identity['connection']
                || ($testPin['database'] ?? null) !== $identity['database']
                || ($testPin['driver'] ?? null) !== $identity['driver']) {
                throw new AuthorizationException('An exact test-clone connection pin is required.');
            }

            return hash('sha256', json_encode(['environment' => 'testing', ...$identity], JSON_THROW_ON_ERROR));
        }

        if (($connectionConfig['host'] ?? null) !== self::TARGET_DATABASE_HOST
            || (int) ($connectionConfig['port'] ?? 0) !== self::TARGET_DATABASE_PORT
            || ($connectionConfig['username'] ?? null) !== self::TARGET_DATABASE_USER
            || $connection->getDriverName() !== 'pgsql') {
            throw new AuthorizationException('The configured database server does not match the protected on-prem target pin.');
        }
        $server = $connection->selectOne('select host(inet_server_addr()) as server_address, inet_server_port() as server_port, current_user as database_user, current_database() as database_name');
        if (($server->server_address ?? null) !== self::TARGET_DATABASE_SERVER_ADDRESS
            || (int) ($server->server_port ?? 0) !== self::TARGET_DATABASE_PORT
            || ($server->database_user ?? null) !== self::TARGET_DATABASE_USER
            || ($server->database_name ?? null) !== self::TARGET_DATABASE) {
            throw new AuthorizationException('The connected PostgreSQL server does not match the protected on-prem target pin.');
        }

        return hash('sha256', json_encode([
            ...$identity,
            'configured_host' => self::TARGET_DATABASE_HOST,
            'configured_port' => self::TARGET_DATABASE_PORT,
            'database_user' => self::TARGET_DATABASE_USER,
            'server_address' => self::TARGET_DATABASE_SERVER_ADDRESS,
        ], JSON_THROW_ON_ERROR));
    }

    private function authorize(User $actor, int $institutionId): void
    {
        if (! $this->authorizer->decideFresh($actor, CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE, ['institution_id' => $institutionId])->allowed) {
            throw new AuthorizationException('Current institution-scoped education catalog authority is required.');
        }
    }

    /** @return Collection<int, object> */
    private function publishedSetInventory(Institution $institution): Collection
    {
        return DB::table('admission_benchmark_sets')->where('institution_id', $institution->id)
            ->orderBy('id')->get(['id', 'version', 'content_sha256', 'created_at']);
    }

    /** @return array<string,mixed>|null */
    private function hasReceipt(array $package, User $actor, Institution $institution, AcademicCycle $cycle, string $key, string $planDigest): ?array
    {
        $receipt = DB::table('audit_events')->where('event_type', 'admission_benchmark.on_prem_cmi_catalog_reconciled')
            ->where('actor', (string) $actor->id)->where('payload->source_package_sha256', $package['package_sha256'])
            ->where('payload->plan_sha256', $planDigest)->where('payload->idempotency_key', $key)
            ->where('payload->target_database', DB::connection()->getDatabaseName())
            ->where('payload->target_database_identity_sha256', $this->packageContract->currentDatabaseIdentityDigest())
            ->where('payload->target_server_identity_sha256', $this->targetServerIdentityDigest())
            ->where('payload->target_institution_id', (int) $institution->id)
            ->where('payload->target_cycle_id', (int) $cycle->id)->get();
        if ($receipt->count() !== 1) {
            return null;
        }
        $receiptEvent = $receipt->first();
        $payload = is_array($receiptEvent->payload) ? $receiptEvent->payload : json_decode((string) $receiptEvent->payload, true);
        if (! is_array($payload)) {
            return null;
        }
        $saveKeys = $payload['save_receipt_keys'] ?? null;
        if (! is_array($saveKeys) || count($saveKeys) !== 11) {
            return null;
        }
        foreach ($saveKeys as $saveKey) {
            if (! is_string($saveKey) || ! DB::table('education_catalog_command_receipts')
                ->where('institution_id', $institution->id)->where('actor_user_id', $actor->id)
                ->where('idempotency_key', $saveKey)->exists()) {
                return null;
            }
        }
        foreach (['strands', 'previous_courses'] as $category) {
            if (! DB::table('education_catalog_lifecycle_receipts')
                ->where('institution_id', $institution->id)->where('actor_user_id', $actor->id)
                ->where('idempotency_key', $this->actionKey('activate-'.$category, $package['package_sha256'], (int) $institution->id, $key))
                ->exists()) {
                return null;
            }
        }
        $expectedCatalogDigest = $payload['catalog_result_sha256'] ?? null;
        if (! is_string($expectedCatalogDigest) || ! preg_match('/\\A[a-f0-9]{64}\\z/D', $expectedCatalogDigest)) {
            return null;
        }
        $currentCatalogDigest = $this->reconciledCatalogResultDigest($package, $this->resolve($package, $institution));
        if (! hash_equals($expectedCatalogDigest, $currentCatalogDigest)) {
            return null;
        }

        return $payload;
    }

    private function actionKey(string $operation, string $digest, int $institutionId, string $key, string $namespace = '', string $sourceKey = ''): string
    {
        return 'on-prem-cmi-'.$operation.':'.hash('sha256', implode("\0", [$digest, (string) $institutionId, $key, $namespace, $sourceKey]));
    }
}
