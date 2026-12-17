<?php

use App\AdmissionEngine\Actions\SaveBenchmarkSuccessorDraft;
use App\AdmissionEngine\Support\BenchmarkEducationCoverage;
use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\SaveEducationCatalogEntry;
use App\Foundation\Actions\SetEducationCatalogLifecycle;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Program;
use App\Models\User;
use Database\Seeders\EducationCatalogCmiDefaultsSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    $connection = DB::connection();
    if ($connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:' || $connection->transactionLevel() !== 1) {
        throw new RuntimeException('Combined seed regression requires the isolated in-memory test transaction.');
    }
    $connection->rollBack();
    $this->workflowDatabase = '/tmp/nexiam-education-catalog-cmi-workflow-'.bin2hex(random_bytes(12)).'.sqlite';
    $handle = fopen($this->workflowDatabase, 'x');
    if ($handle === false) {
        throw new RuntimeException('Cannot exclusively create the owned workflow database.');
    }
    fclose($handle);
    config(['database.connections.sqlite.database' => $this->workflowDatabase, 'database.connections.sqlite.url' => null,
        'admission_engine.successor_authoring_enabled' => true, 'admission_engine.profile_generation_enabled' => true, 'admission_engine.cmi_enabled' => true]);
    DB::purge('sqlite');
    Artisan::call('migrate', ['--force' => true, '--no-interaction' => true]);
    seedE2Foundation();
    User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail()
        ->givePermissionTo(Permission::findOrCreate(CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE, 'web'));
    $this->workflowEnvironment = [];
    foreach ([
        'DB_URL' => '', 'EDUCATION_CATALOG_REFERENCE_SEED_ENABLED' => 'true',
        'EDUCATION_CATALOG_REFERENCE_SEED_DATABASE' => $this->workflowDatabase,
        'EDUCATION_CATALOG_SOURCE_PACKAGE_ENABLED' => 'true', 'EDUCATION_CATALOG_SOURCE_PACKAGE_DATABASE' => $this->workflowDatabase,
        'EDUCATION_CATALOG_SOURCE_PACKAGE_ACTOR_EMAIL' => 'admin.lead@nexiam.test',
        'EDUCATION_CATALOG_SOURCE_PACKAGE_CONFIRM' => '2719b6bbe3c7f6c5c0df0e24069800169615574c206e7ee14cf10ab912d8f62d',
        'NEXIAM_CMI_BENCHMARK_DEFAULTS' => '1', 'NEXIAM_CMI_BENCHMARK_DATABASE' => $this->workflowDatabase,
        'NEXIAM_CMI_BENCHMARK_ACTOR_EMAIL' => 'guidance.counselor@nexiam.test',
    ] as $name => $value) {
        $this->workflowEnvironment[$name] = getenv($name);
        putenv($name.'='.$value);
    }
});

afterEach(function (): void {
    foreach ($this->workflowEnvironment ?? [] as $name => $value) {
        putenv($value === false ? $name : $name.'='.$value);
    }
    DB::disconnect('sqlite');
    if (isset($this->workflowDatabase) && is_file($this->workflowDatabase) && ! is_link($this->workflowDatabase)) {
        unlink($this->workflowDatabase);
    }
});

test('combined seed preserves exact source identities activation and authored CMI on rerun', function (): void {
    $accounts = User::query()->orderBy('id')->get()->toArray();
    $flags = config('admission_engine');
    (new EducationCatalogCmiDefaultsSeeder)->run();
    $sources = DB::table('education_catalog_source_crosswalks')->where('source_namespace', 'like', 'heida.ched.gov.ph/%')->orderBy('id')->get();
    $ids = $sources->pluck('education_catalog_entry_id')->all();
    expect($sources)->toHaveCount(550)->and(count(array_unique($ids)))->toBe(550)
        ->and(EducationCatalogEntry::query()->whereIn('id', $ids)->where('is_active', true)->count())->toBe(0)
        ->and(EducationCatalogEntry::query()->count())->toBe(4161)
        ->and(AdmissionBenchmarkDraft::query()->count())->toBe(13)->and(AdmissionBenchmarkRevision::query()->count())->toBe(39);
    $institution = Institution::current();
    $admin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $entry = EducationCatalogEntry::query()->findOrFail($ids[0]);
    $edited = app(SaveEducationCatalogEntry::class)->handle([
        'id' => $entry->id, 'category' => 'previous_courses', 'name' => 'Staff corrected degree', 'aliases' => ['Staff alias'],
        'qualification_level' => 'bachelor', 'discipline_code' => 'STAFF-ICT', 'discipline_name' => 'Staff grouping',
        'expected_version' => $entry->version, 'idempotency_key' => 'combined-catalog-edit',
    ], $admin, $institution);
    app(SetEducationCatalogLifecycle::class)->handle($admin, $institution, 'previous_courses', [$edited->id], [$edited->id => $edited->version], true, 'combined-explicit-activation');
    $entrySnapshot = $edited->fresh()->toArray();
    $program = Program::query()->where('code', 'BSIT')->firstOrFail();
    $cycle = AcademicCycle::query()->where('is_active', true)->firstOrFail();
    $draft = AdmissionBenchmarkDraft::query()->where('program_id', $program->id)->firstOrFail();
    $revision = AdmissionBenchmarkRevision::query()->where('draft_id', $draft->id)->orderByDesc('version')->firstOrFail();
    $content = $revision->content;
    $profileId = array_key_first($content['profiles']);
    $content['profiles'][$profileId]['name'] = 'Staff authored profile';
    $content['profiles'][$profileId]['target_y'] = 0;
    $keys = array_keys($content['weights']);
    [$content['weights'][$keys[0]], $content['weights'][$keys[1]]] = [$content['weights'][$keys[1]], $content['weights'][$keys[0]]];
    $content['education_relationship_proposals'][0]['rationale'] = 'Retain this staff-authored explanation.';
    $saved = app(SaveBenchmarkSuccessorDraft::class)->handle($guidance, $program, $cycle, $content, (int) $revision->version,
        'Explicit staff authored revision before repeatable seed.', 'combined-cmi-edit', [], []);
    $savedSnapshot = $saved->fresh()->toArray();
    $entryCount = EducationCatalogEntry::query()->count();
    $sourceSnapshot = DB::table('education_catalog_source_crosswalks')->orderBy('id')->get()->toJson();
    $revisionCount = AdmissionBenchmarkRevision::query()->count();
    (new EducationCatalogCmiDefaultsSeeder)->run();
    expect(EducationCatalogEntry::query()->count())->toBe($entryCount)
        ->and(DB::table('education_catalog_source_crosswalks')->orderBy('id')->get()->toJson())->toBe($sourceSnapshot)
        ->and($edited->fresh()->toArray())->toBe($entrySnapshot)->and($edited->fresh()->is_active)->toBeTrue()
        ->and(AdmissionBenchmarkRevision::query()->count())->toBe($revisionCount)->and($saved->fresh()->toArray())->toBe($savedSnapshot)
        ->and(User::query()->orderBy('id')->get()->toArray())->toBe($accounts)->and(config('admission_engine'))->toBe($flags)
        ->and(DB::table('test_kit_versions')->where('status', 'active')->count())->toBe(0);
    $entries = EducationCatalogEntry::query()->whereIn('id', $ids)->get()->keyBy('id');
    $choices = $sources->map(function (object $source) use ($entries): array {
        $entry = $entries->get($source->education_catalog_entry_id);
        return ['id' => $entry->id, 'version' => $entry->version, 'label' => $entry->name, 'category' => 'previous_courses',
            'source' => $source->source_namespace, 'source_key' => $source->source_key];
    })->all();
    foreach (AdmissionBenchmarkDraft::query()->get() as $currentDraft) {
        $current = AdmissionBenchmarkRevision::query()->where('draft_id', $currentDraft->id)->orderByDesc('version')->firstOrFail();
        $coverage = app(BenchmarkEducationCoverage::class)->forChoices($current->content, $choices);
        expect($coverage)->toHaveCount(550)->and(array_unique(array_column($coverage, 'state')))->toBe(['unassigned'])
            ->and(array_unique(array_column($coverage, 'category')))->toBe([null]);
    }
});

test('combined seed refuses missing guards and invalid actor scope before writes', function (string $failure): void {
    $counts = [EducationCatalogEntry::query()->count(), DB::table('education_catalog_source_crosswalks')->count(), AdmissionBenchmarkRevision::query()->count()];
    match ($failure) {
        'source-hash' => putenv('EDUCATION_CATALOG_SOURCE_PACKAGE_CONFIRM=wrong'),
        'source-opt-in' => putenv('EDUCATION_CATALOG_SOURCE_PACKAGE_ENABLED'),
        'reference-opt-in' => putenv('EDUCATION_CATALOG_REFERENCE_SEED_ENABLED'),
        'cmi-opt-in' => putenv('NEXIAM_CMI_BENCHMARK_DEFAULTS'),
        'actors' => putenv('NEXIAM_CMI_BENCHMARK_ACTOR_EMAIL=admin.lead@nexiam.test'),
        'catalog-authority' => putenv('EDUCATION_CATALOG_SOURCE_PACKAGE_ACTOR_EMAIL=registrar.clerk@nexiam.test'),
        'authoring-disabled' => config(['admission_engine.successor_authoring_enabled' => false]),
    };
    expect(fn () => (new EducationCatalogCmiDefaultsSeeder)->run())
        ->toThrow($failure === 'catalog-authority' ? \Illuminate\Auth\Access\AuthorizationException::class : RuntimeException::class);
    expect([EducationCatalogEntry::query()->count(), DB::table('education_catalog_source_crosswalks')->count(), AdmissionBenchmarkRevision::query()->count()])->toBe($counts);
})->with(['source-hash', 'source-opt-in', 'reference-opt-in', 'cmi-opt-in', 'actors', 'catalog-authority', 'authoring-disabled']);
