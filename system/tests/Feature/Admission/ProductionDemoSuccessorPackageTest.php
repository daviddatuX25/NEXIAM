<?php

use App\AdmissionEngine\Actions\ImportProductionDemoSuccessorPackage;
use App\AdmissionEngine\Actions\SaveBenchmarkSuccessorDraft;
use App\AdmissionEngine\Actions\StageProductionDemoCatalogPackage;
use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftContent;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftProtocol;
use App\AdmissionEngine\Support\CmiDefinition;
use App\AdmissionEngine\Support\ProductionDemoProfileEquivalence;
use App\AdmissionEngine\Support\ProductionDemoSuccessorPackage;
use App\AdmissionEngine\Support\SyntheticBenchmarkProfileGenerator;
use App\AdmissionEngine\Support\UnreviewedCmiDefaults;
use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\SaveEducationCatalogEntry;
use App\Models\Admission\AdmissionBenchmarkActivation;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkSet;
use App\Models\Admission\ProductionDemoBenchmarkOrigin;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Program;
use App\Models\User;
use Database\Seeders\AdmissionBenchmarkSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Spatie\Permission\Models\Permission;

function productionDemoSourcePackageFixture(): array
{
    $protocol = app(BenchmarkSuccessorDraftProtocol::class);
    $packageContract = app(ProductionDemoSuccessorPackage::class);
    $defaults = app(UnreviewedCmiDefaults::class);
    $generator = app(SyntheticBenchmarkProfileGenerator::class);
    $catalog = [];

    foreach (ProductionDemoSuccessorPackage::PROGRAM_CODES as $programCode) {
        foreach ($defaults->forProgram($programCode)['education_relationship_proposals'] as $proposal) {
            $pathway = $proposal['pathway'] === 'new' ? 'strands' : 'previous_courses';
            $namespace = $proposal['source_namespace'];
            $sourceKey = $proposal['source_key'];
            $key = $pathway."\0".$namespace."\0".$sourceKey;
            $excluded = $pathway === 'strands'
                && $namespace === 'application-suggestions.json#shs'
                && in_array($sourceKey, $packageContract->expectedExclusions($programCode), true);
            $catalog[$key] ??= ['pathway' => $pathway, 'source_namespace' => $namespace, 'source_key' => $sourceKey, 'included' => false];
            if (! $excluded) {
                $catalog[$key]['included'] = true;
            }
        }
    }
    $catalog = array_values($catalog);
    usort($catalog, static fn (array $a, array $b): int => [$a['pathway'], $a['source_namespace'], $a['source_key']] <=> [$b['pathway'], $b['source_namespace'], $b['source_key']]);
    $catalogIdentities = [];
    foreach ($catalog as $index => $identity) {
        $entryId = 10_000 + $index;
        $approvedDemoLabel = ProductionDemoSuccessorPackage::APPROVED_DEMO_LABELS[$identity['source_key']] ?? null;
        $isExcludedOnly = ! $identity['included'];
        $acronym = $identity['pathway'] === 'strands'
            ? ($isExcludedOnly ? null : ($approvedDemoLabel ?? 'ACR'.$index))
            : ($identity['pathway'] === 'previous_courses' && $index === 0 ? 'SRC-COURSE' : null);
        $snapshot = [
            'institution_id' => 1,
            'entry_id' => $entryId,
            'category' => $identity['pathway'],
            'version' => 1,
            'label' => 'Fixture '.$identity['source_key'],
            'acronym' => $acronym,
            'classification' => null,
            'aliases' => [],
            'crosswalk' => [
                'source_namespace' => $identity['source_namespace'],
                'source_key' => $identity['source_key'],
                'source_url' => 'https://example.test/reference',
                'source_as_of' => 'fixture-v1',
                'source_version' => 'fixture-v1',
                'source_category' => $identity['pathway'] === 'strands' ? 'strand' : 'course',
                'source_classification' => null,
                'source_status' => 'current',
            ],
        ];
        $catalogIdentities[] = [
            ...$identity,
            'source_entry_id' => $entryId,
            'source_entry_version' => 1,
            'source_is_active' => $identity['included'],
            'snapshot' => $snapshot,
            'demo_label' => $approvedDemoLabel,
            'demo_label_provenance' => $approvedDemoLabel === null ? null : ProductionDemoSuccessorPackage::DEMO_LABEL_PROVENANCE,
        ];
    }

    $programPayloads = [];
    $schemaDigest = $protocol->contentDigest([]);
    foreach (ProductionDemoSuccessorPackage::PROGRAM_CODES as $programIndex => $programCode) {
        $source = $defaults->forProgram($programCode);
        $base = [
            'categories' => $source['categories'],
            'weights' => $source['weights'],
            BenchmarkSuccessorDraftContent::DRAFT_PROPOSAL => $source['draft_proposal'],
            BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS => $source['education_relationship_proposals'],
        ];
        $sourceBaseRevisionIdentity = sprintf('d4f2047e-4103-5a6f-a001-%012d', $programIndex + 1);
        $generated = $generator->generate($base, ProductionDemoSuccessorPackage::PROFILE_SETTINGS, $sourceBaseRevisionIdentity, $protocol->contentDigest($base));
        $profiles = [];
        $syntheticContext = [];
        foreach ($generated['candidates'] as $index => $candidate) {
            $profileIdentity = sprintf('e4f2047e-4103-5a6f-a001-%012d', ($programIndex * 12) + $index + 1);
            $profiles[$profileIdentity] = [
                'name' => $candidate['name'],
                'values' => $candidate['values'],
                'target_y' => $candidate['target_y'],
                'generation' => $candidate['generation'],
            ];
            $scenario = $candidate['generation']['education_scenario'];
            $syntheticContext[$profileIdentity] = ['pathway' => $scenario['pathway'], 'category' => $scenario['category']];
        }
        $content = [
            ...$base,
            BenchmarkSuccessorDraftContent::PROFILES => $profiles,
            BenchmarkSuccessorDraftContent::SYNTHETIC_GENERATION => BenchmarkSuccessorDraftContent::GENERATOR_IDENTITY,
            BenchmarkSuccessorDraftContent::SYNTHETIC_CONTEXT => ['definition' => CmiDefinition::IDENTITY, 'profiles' => $syntheticContext],
        ];
        $excluded = $packageContract->expectedExclusions($programCode);
        $programPayloads[$programCode] = [
            'source_program_id' => $programIndex + 1,
            'source_revision_id' => $programIndex + 1,
            'source_revision_identity' => sprintf('f4f2047e-4103-5a6f-a001-%012d', $programIndex + 1),
            'source_revision_version' => 3,
            'source_content_sha256' => $protocol->contentDigest($content),
            'source_fingerprint_sha256' => str_repeat(dechex(($programIndex % 15) + 1), 64),
            'schema_sha256' => $schemaDigest,
            'excluded_relationships' => $excluded,
            'content' => $content,
        ];
    }

    return $packageContract->seal([
        'format' => ProductionDemoSuccessorPackage::FORMAT,
        'source' => [
            'database' => 'nexiam_cmi_handoff_test_ready_20261113',
            'database_identity_sha256' => str_repeat('b', 64),
            'institution_id' => 1,
            'institution_code' => 'SYN-INST-001',
            'cycle_id' => 1,
            'cycle_code' => 'SYN-CYCLE-2026',
            'export_actor_id' => 1,
            'set_id' => 1,
            'set_version' => 1,
            'set_content_sha256' => str_repeat('a', 64),
            'schema_sha256' => $schemaDigest,
            'activation_id' => 1,
        ],
        'catalog_identities' => $catalogIdentities,
        'programs' => $programPayloads,
    ]);
}

it('accepts a complete exact production-demo source package with separate demo labels', function (): void {
    $package = productionDemoSourcePackageFixture();
    $verified = app(ProductionDemoSuccessorPackage::class)->verify($package, $package['package_sha256']);

    expect($verified['programs'])->toHaveCount(13)
        ->and($verified['catalog_identities'])->toHaveCount(576)
        ->and(count(array_filter($verified['catalog_identities'], static fn (array $identity): bool => $identity['included'])))->toBe(573)
        ->and(count(array_filter($verified['catalog_identities'], static fn (array $identity): bool => ! $identity['included'])))->toBe(3)
        ->and(array_sum(array_map(static fn (array $program): int => count($program['excluded_relationships']), $verified['programs'])))->toBe(27)
        ->and(count(array_filter($verified['catalog_identities'], static fn (array $identity): bool => $identity['demo_label'] !== null && $identity['demo_label_provenance'] === ProductionDemoSuccessorPackage::DEMO_LABEL_PROVENANCE)))->toBe(8);
    $excludedOnly = collect($verified['catalog_identities'])->where('included', false)->values();
    expect($excludedOnly->pluck('snapshot.acronym')->all())->toBe([null, null, null])
        ->and($excludedOnly->pluck('demo_label')->all())->toBe([null, null, null]);
    $approvedAlias = collect($verified['catalog_identities'])->firstWhere('source_key', 'current-cluster-academic-arts-humanities');
    expect($approvedAlias['demo_label'])->toBe('Arts Social Sciences Humanities')
        ->and($approvedAlias['demo_label_provenance'])->toBe(ProductionDemoSuccessorPackage::DEMO_LABEL_PROVENANCE)
        ->and($approvedAlias['snapshot']['acronym'])->toBe('Arts Social Sciences Humanities');
});
it('normalizes JSON integer and float representations without tolerating numeric drift', function (): void {
    expect(ProductionDemoProfileEquivalence::same(
        ['values' => ['gwa' => 87.0, 'LOGIC' => 12.5], 'target_y' => 0.0],
        ['values' => ['gwa' => 87, 'LOGIC' => 12.5], 'target_y' => 0],
    ))->toBeTrue()
        ->and(ProductionDemoProfileEquivalence::same(['values' => ['gwa' => 87.000001]], ['values' => ['gwa' => 87]]))->toBeFalse();
});
it('stages the exact source-qualified catalog set under scoped catalog authority and replays without writes', function (): void {
    seedE2Foundation();
    $package = productionDemoSourcePackageFixture();
    $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
    $cycle = AcademicCycle::query()->where('institution_id', $institution->id)->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $actor->syncRoles([]);
    $actor->syncPermissions([]);
    $actor->givePermissionTo(Permission::findOrCreate(CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE, 'web'));
    $action = app(StageProductionDemoCatalogPackage::class);
    $database = DB::connection()->getDatabaseName();
    $key = 'production-demo-catalog-stage-test';
    $review = $action->preview($package, $package['package_sha256'], $database, $actor, $institution, $cycle, $key);

    expect($review['status'])->toBe('ready')
        ->and($review['database_writes'])->toBe(0)
        ->and($review['catalog_identity_count'])->toBe(576)
        ->and($review['included_active_identity_count'])->toBe(573)
        ->and($review['excluded_only_inactive_identity_count'])->toBe(3);

    $staged = $action->apply(
        $package,
        $package['package_sha256'],
        $database,
        $actor,
        $institution,
        $cycle,
        $key,
        $review['plan_sha256'],
    );
    $entries = EducationCatalogEntry::query()->where('institution_id', $institution->id);
    expect($staged['status'])->toBe('staged')
        ->and(DB::table('education_catalog_source_crosswalks')->where('institution_id', $institution->id)->count())->toBe(576)
        ->and((clone $entries)->where('is_active', true)->count())->toBe(573)
        ->and((clone $entries)->where('is_active', false)->count())->toBe(3)
        ->and((clone $entries)->whereNotNull('demo_label')->count())->toBe(8);

    foreach ($package['catalog_identities'] as $identity) {
        $targetEntryId = DB::table('education_catalog_source_crosswalks')
            ->where('institution_id', $institution->id)
            ->where('source_namespace', $identity['source_namespace'])
            ->where('source_key', $identity['source_key'])
            ->value('education_catalog_entry_id');
        expect((int) $targetEntryId)->not->toBe($identity['source_entry_id']);
    }
    foreach (array_filter($package['catalog_identities'], static fn (array $identity): bool => ! $identity['included']) as $identity) {
        $targetEntryId = DB::table('education_catalog_source_crosswalks')
            ->where('institution_id', $institution->id)
            ->where('source_namespace', $identity['source_namespace'])
            ->where('source_key', $identity['source_key'])
            ->value('education_catalog_entry_id');
        $entry = EducationCatalogEntry::query()->findOrFail($targetEntryId);
        expect($entry->acronym)->toBeNull()
            ->and($entry->demo_label)->toBeNull()
            ->and($entry->is_active)->toBeFalse();
    }

    $acronymIdentity = collect($package['catalog_identities'])->first(
        static fn (array $identity): bool => $identity['pathway'] === 'previous_courses' && $identity['snapshot']['acronym'] === 'SRC-COURSE',
    );
    $acronymTargetEntryId = DB::table('education_catalog_source_crosswalks')
        ->where('institution_id', $institution->id)
        ->where('source_namespace', $acronymIdentity['source_namespace'])
        ->where('source_key', $acronymIdentity['source_key'])
        ->value('education_catalog_entry_id');
    expect(EducationCatalogEntry::query()->findOrFail($acronymTargetEntryId)->acronym)->toBe('SRC-COURSE');

    $replayReview = $action->preview($package, $package['package_sha256'], $database, $actor, $institution, $cycle, $key);
    expect($replayReview['status'])->toBe('already_staged');
    $replay = $action->apply(
        $package,
        $package['package_sha256'],
        $database,
        $actor,
        $institution,
        $cycle,
        $key,
        $review['plan_sha256'],
    );
    expect($replay['status'])->toBe('already_staged')
        ->and($replay['database_writes'])->toBe(0)
        ->and((clone $entries)->count())->toBe(576);
});

it('denies catalog staging without authority and rejects stale plans after a target collision', function (): void {
    seedE2Foundation();
    $package = productionDemoSourcePackageFixture();
    $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
    $cycle = AcademicCycle::query()->where('institution_id', $institution->id)->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $actor->syncRoles([]);
    $actor->syncPermissions([]);
    $action = app(StageProductionDemoCatalogPackage::class);
    $database = DB::connection()->getDatabaseName();
    $key = 'production-demo-catalog-collision-test';

    expect(fn () => $action->preview($package, $package['package_sha256'], $database, $actor, $institution, $cycle, $key))
        ->toThrow(AuthorizationException::class);

    $actor->givePermissionTo(Permission::findOrCreate(CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE, 'web'));
    $review = $action->preview($package, $package['package_sha256'], $database, $actor, $institution, $cycle, $key);
    $identity = $package['catalog_identities'][0];
    $entry = EducationCatalogEntry::query()->create([
        'institution_id' => $institution->id,
        'category' => $identity['pathway'],
        'name' => 'Conflicting target label',
        'acronym' => 'COL',
        'classification' => 'current',
        'aliases' => [],
        'is_active' => false,
        'version' => 1,
    ]);
    $crosswalk = $identity['snapshot']['crosswalk'];
    DB::table('education_catalog_source_crosswalks')->insert([
        'institution_id' => $institution->id,
        'education_catalog_entry_id' => $entry->id,
        'source_namespace' => $identity['source_namespace'],
        'source_key' => $identity['source_key'],
        'source_url' => $crosswalk['source_url'],
        'source_as_of' => $crosswalk['source_as_of'],
        'source_version' => $crosswalk['source_version'],
        'source_category' => $crosswalk['source_category'],
        'source_classification' => $crosswalk['source_classification'],
        'source_status' => $crosswalk['source_status'],
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect($action->preview($package, $package['package_sha256'], $database, $actor, $institution, $cycle, $key)['status'])->toBe('collision');
    try {
        $action->apply(
            $package,
            $package['package_sha256'],
            $database,
            $actor,
            $institution,
            $cycle,
            $key,
            $review['plan_sha256'],
        );
        test()->fail('A stale target mapping must refuse the reviewed catalog staging plan.');
    } catch (BenchmarkDraftConflict $exception) {
        expect($exception->conflictCode)->toBe('production_demo_catalog_stage_plan_stale');
    }
});

it('rejects source package bytes that drift from the reviewed canonical digest', function (): void {
    $package = productionDemoSourcePackageFixture();
    $package['programs']['BSIT']['content']['categories']['highly']['gwa']['from'] += 1;

    expect(fn () => app(ProductionDemoSuccessorPackage::class)->verify($package, $package['package_sha256']))
        ->toThrow(RuntimeException::class, 'canonical digest');
});

it('rejects a source digest different from the operator-reviewed digest', function (): void {
    $package = productionDemoSourcePackageFixture();

    expect(fn () => app(ProductionDemoSuccessorPackage::class)->verify($package, str_repeat('f', 64)))
        ->toThrow(RuntimeException::class, 'operator-reviewed digest');
});

it('rejects duplicate and altered excluded relationship rows', function (): void {
    $package = productionDemoSourcePackageFixture();
    $duplicate = $package['programs']['BSIT']['content']['education_relationship_proposals'][0];
    $package['programs']['BSIT']['content']['education_relationship_proposals'][] = $duplicate;
    $package = app(ProductionDemoSuccessorPackage::class)->seal($package);

    expect(fn () => app(ProductionDemoSuccessorPackage::class)->verify($package, $package['package_sha256']))
        ->toThrow(ValidationException::class);

    $package = productionDemoSourcePackageFixture();
    foreach ($package['programs']['BSEd']['content']['education_relationship_proposals'] as &$proposal) {
        if (($proposal['source_key'] ?? null) === 'current-sshs-academic') {
            $proposal['status'] = 'reviewed';
            break;
        }
    }
    unset($proposal);
    $package = app(ProductionDemoSuccessorPackage::class)->seal($package);

    expect(fn () => app(ProductionDemoSuccessorPackage::class)->verify($package, $package['package_sha256']))
        ->toThrow(ValidationException::class);
});

it('rejects nonportable and duplicate source catalog identities', function (): void {
    $package = productionDemoSourcePackageFixture();
    $package['catalog_identities'][0]['source_namespace'] = 'education-catalog-entry';
    $package = app(ProductionDemoSuccessorPackage::class)->seal($package);

    expect(fn () => app(ProductionDemoSuccessorPackage::class)->verify($package, $package['package_sha256']))
        ->toThrow(InvalidArgumentException::class, 'non-portable');

    $package = productionDemoSourcePackageFixture();
    $package['catalog_identities'][1] = $package['catalog_identities'][0];
    $package = app(ProductionDemoSuccessorPackage::class)->seal($package);

    expect(fn () => app(ProductionDemoSuccessorPackage::class)->verify($package, $package['package_sha256']))
        ->toThrow(InvalidArgumentException::class);
});

it('refuses the promotion outside the exact pinned target database before writes', function (): void {
    seedE2Foundation();
    $package = productionDemoSourcePackageFixture();
    $actor = User::factory()->create();
    $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
    $cycle = AcademicCycle::query()->where('institution_id', $institution->id)->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $setsBefore = AdmissionBenchmarkSet::query()->count();
    $originsBefore = ProductionDemoBenchmarkOrigin::query()->count();

    expect(fn () => app(ImportProductionDemoSuccessorPackage::class)->preview(
        $package,
        $package['package_sha256'],
        DB::connection()->getDatabaseName(),
        $actor,
        $institution,
        $cycle,
        'Authorized production demo promotion',
        'denied-production-demo-test',
    ))->toThrow(AuthorizationException::class);

    expect(AdmissionBenchmarkSet::query()->count())->toBe($setsBefore)
        ->and(ProductionDemoBenchmarkOrigin::query()->count())->toBe($originsBefore);
});
it('refuses a public preview when the exact target already contains a benchmark set', function (): void {
    seedE2Foundation();
    (new AdmissionBenchmarkSeeder)->run();
    Config::set('admission_engine.successor_authoring_enabled', true);
    Config::set('admission_engine.profile_generation_enabled', true);
    Config::set('admission_engine.cmi_enabled', true);
    $package = productionDemoSourcePackageFixture();
    $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
    $cycle = AcademicCycle::query()->where('institution_id', $institution->id)->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $actor->syncRoles([]);
    $actor->syncPermissions([]);
    foreach ([
        CapabilityCatalog::ADMISSION_BENCHMARK_PUBLISH,
        CapabilityCatalog::ADMISSION_BENCHMARK_DRAFT_EDIT,
        CapabilityCatalog::ADMISSION_BENCHMARK_ACTIVATE,
        ...CapabilityCatalog::legacyTestAdministratorCapabilities(),
    ] as $permission) {
        $actor->givePermissionTo(Permission::findOrCreate($permission, 'web'));
    }
    foreach ($package['catalog_identities'] as $identity) {
        $snapshot = $identity['snapshot'];
        $entry = EducationCatalogEntry::query()->create([
            'institution_id' => $institution->id,
            'category' => $identity['pathway'],
            'name' => $snapshot['label'],
            'acronym' => $identity['demo_label'] === null ? $snapshot['acronym'] : null,
            'demo_label' => $identity['demo_label'],
            'classification' => $snapshot['classification'],
            'aliases' => $snapshot['aliases'],
            'qualification_level' => $identity['pathway'] === 'previous_courses' ? 'bachelor' : null,
            'is_active' => $identity['source_is_active'],
            'version' => 1,
        ]);
        expect($entry->id)->not->toBe($identity['source_entry_id']);
        $crosswalk = $snapshot['crosswalk'];
        DB::table('education_catalog_source_crosswalks')->insert([
            'institution_id' => $institution->id,
            'education_catalog_entry_id' => $entry->id,
            'source_namespace' => $identity['source_namespace'],
            'source_key' => $identity['source_key'],
            'source_url' => $crosswalk['source_url'],
            'source_as_of' => $crosswalk['source_as_of'],
            'source_version' => $crosswalk['source_version'],
            'source_category' => $crosswalk['source_category'],
            'source_classification' => $crosswalk['source_classification'],
            'source_status' => $crosswalk['source_status'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
    $setsBefore = AdmissionBenchmarkSet::query()->count();
    $originsBefore = ProductionDemoBenchmarkOrigin::query()->count();

    $review = app(ImportProductionDemoSuccessorPackage::class)->preview(
        $package,
        $package['package_sha256'],
        DB::connection()->getDatabaseName(),
        $actor,
        $institution,
        $cycle,
        'Authorized production demo promotion',
        'target-collision-integration',
    );

    expect($review['status'])->toBe('collision')
        ->and($review['database_writes'])->toBe(0)
        ->and(AdmissionBenchmarkSet::query()->count())->toBe($setsBefore)
        ->and(ProductionDemoBenchmarkOrigin::query()->count())->toBe($originsBefore);
});
it('publishes then separately activates the mapped package, records origin atomically, and replays from immutable pins after draft advancement', function (): void {
    $connection = DB::connection();
    if ($connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:' || $connection->transactionLevel() !== 1) {
        throw new RuntimeException('Production-demo promotion test requires its isolated SQLite test transaction.');
    }
    $connection->rollBack();
    DB::purge('sqlite');
    $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
    DB::transaction(static fn () => seedE2Foundation());
    Config::set('admission_engine.successor_authoring_enabled', true);
    Config::set('admission_engine.profile_generation_enabled', true);
    Config::set('admission_engine.cmi_enabled', true);

    $package = productionDemoSourcePackageFixture();
    $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
    $cycle = AcademicCycle::query()->where('institution_id', $institution->id)->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $actor->syncRoles([]);
    $actor->syncPermissions([]);
    foreach ([
        CapabilityCatalog::ADMISSION_BENCHMARK_PUBLISH,
        CapabilityCatalog::ADMISSION_BENCHMARK_DRAFT_EDIT,
        CapabilityCatalog::ADMISSION_BENCHMARK_ACTIVATE,
        CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE,
        ...CapabilityCatalog::legacyTestAdministratorCapabilities(),
    ] as $permission) {
        $actor->givePermissionTo(Permission::findOrCreate($permission, 'web'));
    }
    foreach ($package['catalog_identities'] as $identity) {
        $snapshot = $identity['snapshot'];
        $entry = EducationCatalogEntry::query()->create([
            'institution_id' => $institution->id,
            'category' => $identity['pathway'],
            'name' => $snapshot['label'],
            'acronym' => $identity['demo_label'] === null ? $snapshot['acronym'] : null,
            'demo_label' => $identity['demo_label'],
            'classification' => $snapshot['classification'],
            'aliases' => $snapshot['aliases'],
            'qualification_level' => $identity['pathway'] === 'previous_courses' ? 'bachelor' : null,
            'is_active' => $identity['source_is_active'],
            'version' => 1,
        ]);
        expect($entry->id)->not->toBe($identity['source_entry_id']);
        $crosswalk = $snapshot['crosswalk'];
        DB::table('education_catalog_source_crosswalks')->insert([
            'institution_id' => $institution->id,
            'education_catalog_entry_id' => $entry->id,
            'source_namespace' => $identity['source_namespace'],
            'source_key' => $identity['source_key'],
            'source_url' => $crosswalk['source_url'],
            'source_as_of' => $crosswalk['source_as_of'],
            'source_version' => $crosswalk['source_version'],
            'source_category' => $crosswalk['source_category'],
            'source_classification' => $crosswalk['source_classification'],
            'source_status' => $crosswalk['source_status'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    $import = app(ImportProductionDemoSuccessorPackage::class);
    $targetDatabase = DB::connection()->getDatabaseName();
    $reason = 'Founder-selected production demo package';
    $idempotencyKey = 'production-demo-e2e-replay';
    $mismatchedPackage = $package;
    $profileId = array_key_first($mismatchedPackage['programs']['BSEd']['content']['profiles']);
    $mismatchedPackage['programs']['BSEd']['content']['profiles'][$profileId]['values']['gwa'] += 0.25;
    $protocol = app(BenchmarkSuccessorDraftProtocol::class);
    $mismatchedPackage['programs']['BSEd']['source_content_sha256'] = $protocol->contentDigest(
        $mismatchedPackage['programs']['BSEd']['content'],
    );
    $mismatchedPackage = app(ProductionDemoSuccessorPackage::class)->seal($mismatchedPackage);
    app(ProductionDemoSuccessorPackage::class)->verify($mismatchedPackage, $mismatchedPackage['package_sha256']);
    $mismatchKey = 'production-demo-numeric-profile-mismatch';
    $mismatchReview = $import->preview(
        $mismatchedPackage,
        $mismatchedPackage['package_sha256'],
        $targetDatabase,
        $actor,
        $institution,
        $cycle,
        $reason,
        $mismatchKey,
    );
    expect($mismatchReview['status'])->toBe('ready');
    $setsBeforeMismatch = AdmissionBenchmarkSet::query()->count();
    $draftsBeforeMismatch = AdmissionBenchmarkDraft::query()->where('institution_id', $institution->id)
        ->where('academic_cycle_id', $cycle->id)->count();
    $originsBeforeMismatch = ProductionDemoBenchmarkOrigin::query()->count();
    $outerTransactionLevel = $connection->transactionLevel();
    $connection->beginTransaction();
    try {
        $import->import(
            $mismatchedPackage,
            $mismatchedPackage['package_sha256'],
            $targetDatabase,
            $actor,
            $institution,
            $cycle,
            $reason,
            $mismatchKey,
            $mismatchReview['plan_sha256'],
            false,
        );
        test()->fail('A correctly sealed source package with changed numeric profile values must not publish.');
    } catch (BenchmarkDraftConflict $exception) {
        expect($exception->conflictCode)->toBe('production_demo_profile_mismatch');
    } finally {
        while ($connection->transactionLevel() > $outerTransactionLevel) {
            $connection->rollBack();
        }
    }
    expect(AdmissionBenchmarkSet::query()->count())->toBe($setsBeforeMismatch)
        ->and(AdmissionBenchmarkDraft::query()->where('institution_id', $institution->id)->where('academic_cycle_id', $cycle->id)->count())->toBe($draftsBeforeMismatch)
        ->and(ProductionDemoBenchmarkOrigin::query()->count())->toBe($originsBeforeMismatch);

    $initialReview = $import->preview($package, $package['package_sha256'], $targetDatabase, $actor, $institution, $cycle, $reason, $idempotencyKey);
    expect($initialReview['status'])->toBe('ready');

    $demoIdentity = collect($package['catalog_identities'])->firstWhere('demo_label', 'Arts Social Sciences Humanities');
    $demoEntryId = DB::table('education_catalog_source_crosswalks')
        ->where('institution_id', $institution->id)
        ->where('source_namespace', $demoIdentity['source_namespace'])
        ->where('source_key', $demoIdentity['source_key'])
        ->value('education_catalog_entry_id');
    $demoEntry = EducationCatalogEntry::query()->findOrFail($demoEntryId);
    app(SaveEducationCatalogEntry::class)->handle([
        'id' => $demoEntry->id,
        'expected_version' => $demoEntry->version,
        'idempotency_key' => 'production-demo-stale-plan-catalog-version',
        'category' => 'strands',
        'name' => $demoEntry->name.' reviewed',
        'acronym' => null,
        'demo_label' => $demoEntry->demo_label,
        'classification' => $demoEntry->classification,
        'aliases' => $demoEntry->aliases,
    ], $actor, $institution);

    try {
        $import->import(
            $package, $package['package_sha256'], $targetDatabase, $actor, $institution, $cycle, $reason,
            $idempotencyKey, $initialReview['plan_sha256'], false,
        );
        test()->fail('A stale catalog mapping must reject the reviewed plan.');
    } catch (BenchmarkDraftConflict $exception) {
        expect($exception->conflictCode)->toBe('production_demo_plan_stale');
    }
    expect(AdmissionBenchmarkSet::query()->count())->toBe(0)
        ->and(AdmissionBenchmarkDraft::query()->count())->toBe(0)
        ->and(ProductionDemoBenchmarkOrigin::query()->count())->toBe(0);

    $review = $import->preview($package, $package['package_sha256'], $targetDatabase, $actor, $institution, $cycle, $reason, $idempotencyKey);
    $published = $import->import(
        $package, $package['package_sha256'], $targetDatabase, $actor, $institution, $cycle, $reason,
        $idempotencyKey, $review['plan_sha256'], false,
    );
    expect($published['status'])->toBe('published_not_activated')
        ->and(AdmissionBenchmarkActivation::query()->count())->toBe(0)
        ->and(ProductionDemoBenchmarkOrigin::query()->where('stage', 'published')->count())->toBe(13)
        ->and(ProductionDemoBenchmarkOrigin::query()->where('stage', 'activated')->count())->toBe(0);

    $program = Program::query()->where('institution_id', $institution->id)->where('code', 'BSIT')->firstOrFail();
    $draft = AdmissionBenchmarkDraft::query()->where('institution_id', $institution->id)
        ->where('academic_cycle_id', $cycle->id)->where('program_id', $program->id)->firstOrFail();
    $current = $draft->currentRevision();
    $content = $current->content;
    $content['weights']['gwa'] = (float) $content['weights']['gwa'] + 0.0001;
    app(SaveBenchmarkSuccessorDraft::class)->handle(
        $actor, $program, $cycle, $content, 3, 'Demonstrate ordinary draft editing after publication', 'production-demo-edit-after-publish',
    );
    $activationReview = $import->preview($package, $package['package_sha256'], $targetDatabase, $actor, $institution, $cycle, $reason, $idempotencyKey);
    $activated = $import->import(
        $package, $package['package_sha256'], $targetDatabase, $actor, $institution, $cycle, $reason,
        $idempotencyKey, $activationReview['plan_sha256'], true,
    );
    expect($activated['status'])->toBe('activated')
        ->and(AdmissionBenchmarkActivation::query()->count())->toBe(1)
        ->and(ProductionDemoBenchmarkOrigin::query()->where('stage', 'activated')->count())->toBe(13);
    $origin = ProductionDemoBenchmarkOrigin::query()->where('stage', 'published')->firstOrFail();
    expect(fn () => DB::table('production_demo_benchmark_origins')->where('id', $origin->id)->update([
        'source_content_sha256' => str_repeat('0', 64),
    ]))->toThrow(QueryException::class);
    expect(fn () => DB::table('production_demo_benchmark_origins')->where('id', $origin->id)->delete())
        ->toThrow(QueryException::class);

    $replayReview = $import->preview($package, $package['package_sha256'], $targetDatabase, $actor, $institution, $cycle, $reason, $idempotencyKey);
    $setCount = AdmissionBenchmarkSet::query()->count();
    $activationCount = AdmissionBenchmarkActivation::query()->count();
    $ledgerCount = ProductionDemoBenchmarkOrigin::query()->count();
    $replay = $import->import(
        $package, $package['package_sha256'], $targetDatabase, $actor, $institution, $cycle, $reason,
        $idempotencyKey, $replayReview['plan_sha256'], true,
    );

    expect($replay['status'])->toBe('activated')
        ->and(AdmissionBenchmarkSet::query()->count())->toBe($setCount)
        ->and(AdmissionBenchmarkActivation::query()->count())->toBe($activationCount)
        ->and(ProductionDemoBenchmarkOrigin::query()->count())->toBe($ledgerCount)
        ->and((int) $draft->fresh()->current_version)->toBe(4);
});

it('exposes an immutable append-only origin ledger model', function (): void {
    $origin = new ProductionDemoBenchmarkOrigin;
    $origin->setRawAttributes(['id' => 1], true);
    $origin->exists = true;

    expect(fn () => $origin->forceFill(['source_content_sha256' => str_repeat('a', 64)])->save())
        ->toThrow(LogicException::class, 'append-only');
    expect(fn () => $origin->delete())->toThrow(LogicException::class, 'append-only');
});

it('rejects extra credential or applicant-history fields in source export packages', function (): void {
    $package = productionDemoSourcePackageFixture();
    $package['credentials'] = ['password' => 'must-not-export'];
    $package = app(ProductionDemoSuccessorPackage::class)->seal($package);

    expect(fn () => app(ProductionDemoSuccessorPackage::class)->verify($package, $package['package_sha256']))
        ->toThrow(InvalidArgumentException::class, 'unsupported shape');
});
