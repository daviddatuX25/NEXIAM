<?php

use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use Database\Seeders\EducationCatalogReferenceSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    putenv('EDUCATION_CATALOG_REFERENCE_SEED_ENABLED=true');
    putenv('EDUCATION_CATALOG_REFERENCE_SEED_DATABASE');
});

afterEach(function (): void {
    putenv('EDUCATION_CATALOG_REFERENCE_SEED_ENABLED');
    putenv('EDUCATION_CATALOG_REFERENCE_SEED_DATABASE');
});

it('refuses reference writes without explicit opt-in', function (): void {
    seedE2Foundation();
    putenv('EDUCATION_CATALOG_REFERENCE_SEED_ENABLED');
    $entryCount = EducationCatalogEntry::query()->count();
    $crosswalkCount = DB::table('education_catalog_source_crosswalks')->count();

    expect(fn () => (new EducationCatalogReferenceSeeder)->run())
        ->toThrow(RuntimeException::class);

    expect(EducationCatalogEntry::query()->count())->toBe($entryCount)
        ->and(DB::table('education_catalog_source_crosswalks')->count())->toBe($crosswalkCount);
});

it('refuses an unverified database even when explicitly opted in', function (): void {
    seedE2Foundation();
    $connection = (string) config('database.default');
    $database = config('database.connections.'.$connection.'.database');
    config(['database.connections.'.$connection.'.database' => '/tmp/shared.sqlite']);
    $entryCount = EducationCatalogEntry::query()->count();
    $crosswalkCount = DB::table('education_catalog_source_crosswalks')->count();

    try {
        expect(fn () => (new EducationCatalogReferenceSeeder)->run())
            ->toThrow(RuntimeException::class);
    } finally {
        config(['database.connections.'.$connection.'.database' => $database]);
    }

    expect(EducationCatalogEntry::query()->count())->toBe($entryCount)
        ->and(DB::table('education_catalog_source_crosswalks')->count())->toBe($crosswalkCount);
});

it('refuses a stale resolved SQLite connection before writing reference records', function (): void {
    seedE2Foundation();
    $connection = (string) config('database.default');
    $database = config('database.connections.'.$connection.'.database');
    $entryCount = EducationCatalogEntry::query()->count();
    $crosswalkCount = DB::table('education_catalog_source_crosswalks')->count();
    $path = '/tmp/nexiam-education-catalog-guard-'.bin2hex(random_bytes(12)).'.sqlite';
    $handle = fopen($path, 'x');
    if ($handle === false) {
        throw new RuntimeException('Could not exclusively create the owned catalog guard target.');
    }
    fclose($handle);
    config(['database.connections.'.$connection.'.database' => $path]);
    putenv('EDUCATION_CATALOG_REFERENCE_SEED_DATABASE='.$path);
    $failure = null;

    try {
        (new EducationCatalogReferenceSeeder)->run();
    } catch (RuntimeException $exception) {
        $failure = $exception;
    } finally {
        config(['database.connections.'.$connection.'.database' => $database]);
        unlink($path);
    }

    expect(EducationCatalogEntry::query()->count())->toBe($entryCount)
        ->and(DB::table('education_catalog_source_crosswalks')->count())->toBe($crosswalkCount)
        ->and($failure)->toBeInstanceOf(RuntimeException::class);
});

it('refuses PostgreSQL reference seed targets whose explicit custody bindings do not match', function (string $mismatch): void {
    seedE2Foundation();
    $originalDefault = config('database.default');
    $originalPostgres = config('database.connections.pgsql');
    $variables = ['DB_DATABASE', 'DB_URL', 'EDUCATION_CATALOG_REFERENCE_SEED_DATABASE', 'EDUCATION_CATALOG_REFERENCE_SEED_HOST', 'EDUCATION_CATALOG_REFERENCE_SEED_PORT', 'EDUCATION_CATALOG_REFERENCE_SEED_USER'];
    $originalEnvironment = array_combine($variables, array_map(getenv(...), $variables));
    $count = EducationCatalogEntry::query()->count();
    $database = $mismatch === 'name' ? 'nexiam' : 'nexiam_education_catalog_guard_test';
    config([
        'database.default' => 'pgsql',
        'database.connections.pgsql.database' => $database,
        'database.connections.pgsql.host' => '127.0.0.1',
        'database.connections.pgsql.port' => '5432',
        'database.connections.pgsql.username' => 'catalog_guard',
        'database.connections.pgsql.url' => null,
    ]);
    putenv('DB_DATABASE='.$database);
    putenv('DB_URL');
    putenv('EDUCATION_CATALOG_REFERENCE_SEED_DATABASE='.$database);
    putenv('EDUCATION_CATALOG_REFERENCE_SEED_HOST=127.0.0.1');
    putenv('EDUCATION_CATALOG_REFERENCE_SEED_PORT=5432');
    putenv('EDUCATION_CATALOG_REFERENCE_SEED_USER=catalog_guard');
    if ($mismatch !== 'name') {
        putenv(match ($mismatch) {
            'database' => 'EDUCATION_CATALOG_REFERENCE_SEED_DATABASE=another_database',
            'host' => 'EDUCATION_CATALOG_REFERENCE_SEED_HOST=other_host',
            'port' => 'EDUCATION_CATALOG_REFERENCE_SEED_PORT=5433',
            'user' => 'EDUCATION_CATALOG_REFERENCE_SEED_USER=another_user',
            'url' => 'DB_URL=pgsql://other_host/another_database',
        });
    }

    try {
        expect(fn () => (new EducationCatalogReferenceSeeder)->run())
            ->toThrow(RuntimeException::class, 'PostgreSQL reference seeding requires');
    } finally {
        config(['database.default' => $originalDefault, 'database.connections.pgsql' => $originalPostgres]);
        foreach ($originalEnvironment as $variable => $value) {
            putenv($value === false ? $variable : $variable.'='.$value);
        }
    }

    expect(EducationCatalogEntry::query()->count())->toBe($count);
})->with(['name', 'database', 'host', 'port', 'user', 'url']);

it('rejects a source crosswalk associating an entry with a foreign institution', function (): void {
    seedE2Foundation();

    $institution = Institution::current();
    $foreignInstitution = Institution::query()->create([
        'code' => 'EDU-CROSSWALK-FOREIGN',
        'name' => 'Foreign Education Institution',
    ]);
    $entry = EducationCatalogEntry::query()->create([
        'institution_id' => $institution->getKey(),
        'category' => 'schools',
        'name' => 'Institution-scoped school',
        'aliases' => [],
        'is_active' => true,
        'version' => 1,
    ]);

    expect(fn () => DB::table('education_catalog_source_crosswalks')->insert([
        'institution_id' => $foreignInstitution->getKey(),
        'education_catalog_entry_id' => $entry->getKey(),
        'source_namespace' => 'test-source',
        'source_key' => 'foreign-entry-association',
    ]))->toThrow(QueryException::class);
});

it('imports source-qualified education references without merging or changing managed entries', function (): void {
    seedE2Foundation();
    $institution = Institution::current();
    $staffManaged = EducationCatalogEntry::query()->create([
        'institution_id' => $institution->getKey(),
        'category' => 'schools',
        'name' => 'ABE International College of Business and Accountancy (Dagupan)',
        'aliases' => ['Locally managed alias'],
        'is_active' => true,
        'version' => 7,
    ]);

    (new EducationCatalogReferenceSeeder)->run();

    $sourceRows = DB::table('education_catalog_source_crosswalks')
        ->join('education_catalog_entries', 'education_catalog_entries.id', '=', 'education_catalog_source_crosswalks.education_catalog_entry_id')
        ->where('education_catalog_source_crosswalks.institution_id', $institution->getKey())
        ->where('education_catalog_entries.name', 'ABE International College of Business and Accountancy (Dagupan)')
        ->get([
            'education_catalog_entries.id',
            'education_catalog_entries.is_active',
            'education_catalog_entries.version',
            'education_catalog_entries.aliases',
            'education_catalog_source_crosswalks.source_namespace',
            'education_catalog_source_crosswalks.source_key',
            'education_catalog_source_crosswalks.source_status',
        ]);

    $applicationSource = $sourceRows->firstWhere('source_namespace', 'application-suggestions.json#schools');
    $heiSource = $sourceRows->firstWhere('source_namespace', 'region-i-hei-suggestions.json');
    expect($sourceRows)->toHaveCount(2)
        ->and($applicationSource)->not->toBeNull()
        ->and($heiSource)->not->toBeNull()
        ->and($applicationSource->id)->not->toBe($heiSource->id)
        ->and($applicationSource->source_key)->not->toBe($heiSource->source_key)
        ->and($applicationSource->source_status)->toBeNull()
        ->and($heiSource->source_status)->toBeNull()
        ->and($staffManaged->fresh()->is_active)->toBeTrue()
        ->and($staffManaged->fresh()->version)->toBe(7)
        ->and($staffManaged->fresh()->aliases)->toBe(['Locally managed alias']);

    $seeded = EducationCatalogEntry::query()->findOrFail($applicationSource->id);
    $seeded->forceFill([
        'name' => 'Staff-renamed source reference',
        'aliases' => ['Staff-managed alias'],
        'is_active' => true,
        'version' => 4,
    ])->save();
    $crosswalkCount = DB::table('education_catalog_source_crosswalks')->count();
    $entryCount = EducationCatalogEntry::query()->count();

    (new EducationCatalogReferenceSeeder)->run();

    expect(EducationCatalogEntry::query()->count())->toBe($entryCount)
        ->and(DB::table('education_catalog_source_crosswalks')->count())->toBe($crosswalkCount)
        ->and($seeded->fresh()->name)->toBe('Staff-renamed source reference')
        ->and($seeded->fresh()->aliases)->toBe(['Staff-managed alias'])
        ->and($seeded->fresh()->is_active)->toBeTrue()
        ->and($seeded->fresh()->version)->toBe(4)
        ->and(EducationCatalogEntry::query()->where('category', 'cultural_groups')->exists())->toBeFalse();
});

it('keeps source classification and lifecycle unknown when the source does not state them', function (): void {
    seedE2Foundation();
    (new EducationCatalogReferenceSeeder)->run();

    $institution = Institution::current();
    $entry = EducationCatalogEntry::query()
        ->where('institution_id', $institution->getKey())
        ->where('category', 'previous_courses')
        ->where('name', 'Bachelor of Elementary Education')
        ->firstOrFail();
    $crosswalk = DB::table('education_catalog_source_crosswalks')
        ->where('education_catalog_entry_id', $entry->getKey())
        ->firstOrFail();

    expect($entry->classification)->toBeNull()
        ->and($entry->is_active)->toBeFalse()
        ->and($crosswalk->source_category)->toBe('transferee-program')
        ->and($crosswalk->source_classification)->toBeNull()
        ->and($crosswalk->source_status)->toBeNull();
});
it('imports founder-approved legacy acronyms and classifications without classifying current clusters', function (): void {
    seedE2Foundation();
    (new EducationCatalogReferenceSeeder)->run();

    $institution = Institution::current();
    $expectedLegacy = [
        'legacy-strand-stem' => 'STEM',
        'legacy-strand-abm' => 'ABM',
        'legacy-strand-humss' => 'HUMSS',
        'legacy-strand-gas' => 'GAS',
        'legacy-track-tvl' => 'TVL',
        'legacy-tvl-sector-ict' => 'ICT',
        'legacy-tvl-sector-he' => 'HE',
        'legacy-tvl-sector-ia' => 'IA',
        'legacy-tvl-sector-afa' => 'AFA',
    ];

    foreach ($expectedLegacy as $sourceKey => $acronym) {
        $entry = EducationCatalogEntry::query()
            ->where('institution_id', $institution->getKey())
            ->whereIn('id', DB::table('education_catalog_source_crosswalks')
                ->select('education_catalog_entry_id')
                ->where('institution_id', $institution->getKey())
                ->where('source_namespace', 'application-suggestions.json#shs')
                ->where('source_key', $sourceKey))
            ->firstOrFail();

        expect($entry->acronym)->toBe($acronym)
            ->and($entry->classification)->toBe('legacy')
            ->and($entry->is_active)->toBeFalse();
    }

    $currentClusters = DB::table('education_catalog_source_crosswalks')
        ->join('education_catalog_entries', 'education_catalog_entries.id', '=', 'education_catalog_source_crosswalks.education_catalog_entry_id')
        ->where('education_catalog_source_crosswalks.institution_id', $institution->getKey())
        ->where('education_catalog_source_crosswalks.source_namespace', 'application-suggestions.json#shs')
        ->where('education_catalog_source_crosswalks.source_key', 'like', 'current-cluster-%')
        ->get(['education_catalog_source_crosswalks.source_key', 'education_catalog_entries.acronym', 'education_catalog_entries.classification']);

    expect($currentClusters)->not->toBeEmpty();
    foreach ($currentClusters as $cluster) {
        expect($cluster->acronym)->toBeNull()
            ->and($cluster->classification)->toBeNull()
            ->and($cluster->source_key)->not->toBe('legacy-strand-stem');
    }
});
