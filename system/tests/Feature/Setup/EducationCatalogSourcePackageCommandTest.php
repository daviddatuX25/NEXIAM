<?php
use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\SaveEducationCatalogEntry;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use App\Models\User;
use Database\Seeders\EducationCatalogReferenceSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    putenv('EDUCATION_CATALOG_SOURCE_PACKAGE_ENABLED');
    putenv('EDUCATION_CATALOG_SOURCE_PACKAGE_DATABASE');
    putenv('EDUCATION_CATALOG_SOURCE_PACKAGE_HOST');
    putenv('EDUCATION_CATALOG_SOURCE_PACKAGE_PORT');
    putenv('EDUCATION_CATALOG_SOURCE_PACKAGE_USER');
});

afterEach(function (): void {
    putenv('EDUCATION_CATALOG_SOURCE_PACKAGE_ENABLED');
    putenv('EDUCATION_CATALOG_SOURCE_PACKAGE_DATABASE');
    putenv('EDUCATION_CATALOG_SOURCE_PACKAGE_HOST');
    putenv('EDUCATION_CATALOG_SOURCE_PACKAGE_PORT');
    putenv('EDUCATION_CATALOG_SOURCE_PACKAGE_USER');
    putenv('EDUCATION_CATALOG_REFERENCE_SEED_ENABLED');
    putenv('EDUCATION_CATALOG_REFERENCE_SEED_DATABASE');
});

function runEducationCatalogSourceCommand(array $options): array
{
    $status = Artisan::call('education-catalog:source-package', $options);
    $payload = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);

    return [$status, $payload];
}

function seedEducationCatalogSourceCommandFixture(): void
{
    seedE2Foundation();
    $admin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $admin->givePermissionTo(Permission::findOrCreate(CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE, 'web'));
    putenv('EDUCATION_CATALOG_REFERENCE_SEED_ENABLED=true');
    putenv('EDUCATION_CATALOG_REFERENCE_SEED_DATABASE=:memory:');
    (new EducationCatalogReferenceSeeder)->run();
}

it('validates exact package source scope and rejects national completeness claims through its public command', function (): void {
    [$status, $report] = runEducationCatalogSourceCommand(['--validate' => true, '--json' => true]);

    $firstRegion = $report['regions'][0];
    expect($status)->toBe(0)
        ->and($report['status'])->toBe('validated')
        ->and($report['scope_status'])->toBe('observed_reference_not_nationally_complete')
        ->and($report['national_completeness_claimed'])->toBeFalse()
        ->and($report['scope_claims']['national_complete'])->toBeFalse()
        ->and($report['scope_claims']['current_offerings'])->toBeFalse()
        ->and($report['scope_claims']['recognized_programs'])->toBeFalse()
        ->and($report['scope_claims']['institution_offering_map'])->toBeFalse()
        ->and($report['record_count'])->toBe(550)
        ->and($report['exclusion_count'])->toBe(443)
        ->and($report['regions'])->toHaveCount(18)
        ->and($report['repeated_title_groups'])->toBe(117)
        ->and($firstRegion['capture_type'])->toBe('sanitized_public_program_filter_fragment_html')
        ->and($firstRegion['http_response_entity_sha256'])->not->toBe($firstRegion['filter_fragment_sha256']);
});

it('previews without writes and resolves every fixed SHS key to a distinct current-institution ID', function (): void {
    seedEducationCatalogSourceCommandFixture();
    $entryCount = EducationCatalogEntry::query()->count();
    $crosswalkCount = DB::table('education_catalog_source_crosswalks')->count();

    [$status, $report] = runEducationCatalogSourceCommand(['--preview' => true, '--json' => true]);

    expect($status)->toBe(0)
        ->and($report['status'])->toBe('preview')
        ->and($report['fixed_shs_choice_count'])->toBe(14)
        ->and($report['resolved_shs_entry_ids'])->toHaveCount(14)
        ->and(count(array_unique($report['resolved_shs_entry_ids'])))->toBe(14)
        ->and($report['database_writes'])->toBe(0)
        ->and(EducationCatalogEntry::query()->count())->toBe($entryCount)
        ->and(DB::table('education_catalog_source_crosswalks')->count())->toBe($crosswalkCount);
});


it('refuses unguarded apply before changing any catalog or crosswalk row', function (): void {
    seedEducationCatalogSourceCommandFixture();
    $entryCount = EducationCatalogEntry::query()->count();
    $crosswalkCount = DB::table('education_catalog_source_crosswalks')->count();
    $hash = hash_file('sha256', database_path('data/ched-bachelor-programs.json'));

    [$status, $report] = runEducationCatalogSourceCommand([
        '--apply' => true,
        '--json' => true,
        '--actor' => 'admin.lead@nexiam.test',
        '--confirm' => $hash,
    ]);

    expect($status)->toBe(1)
        ->and($report['status'])->toBe('refused')
        ->and($report['reason'])->toBe('apply_refused')
        ->and(EducationCatalogEntry::query()->count())->toBe($entryCount)
        ->and(DB::table('education_catalog_source_crosswalks')->count())->toBe($crosswalkCount);
});

it('imports inactive exact identities once and preserves a staff-edited entry on package rerun', function (): void {
    seedEducationCatalogSourceCommandFixture();
    putenv('EDUCATION_CATALOG_SOURCE_PACKAGE_ENABLED=true');
    putenv('EDUCATION_CATALOG_SOURCE_PACKAGE_DATABASE=:memory:');
    $institution = Institution::current();
    $actor = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $hash = hash_file('sha256', database_path('data/ched-bachelor-programs.json'));

    [$firstStatus, $first] = runEducationCatalogSourceCommand([
        '--apply' => true,
        '--json' => true,
        '--actor' => $actor->email,
        '--confirm' => $hash,
    ]);
    $crosswalks = DB::table('education_catalog_source_crosswalks')
        ->where('institution_id', $institution->getKey())
        ->where('source_namespace', 'like', 'heida.ched.gov.ph/%')
        ->orderBy('source_namespace')->orderBy('source_key')->get();
    $entries = EducationCatalogEntry::query()->whereIn('id', $crosswalks->pluck('education_catalog_entry_id'))->get();
    $entryCount = EducationCatalogEntry::query()->count();
    $crosswalkCount = DB::table('education_catalog_source_crosswalks')->count();
    $target = $entries->firstOrFail();
    $source = $crosswalks->firstWhere('education_catalog_entry_id', $target->getKey());
    $edited = app(SaveEducationCatalogEntry::class)->handle([
        'id' => (int) $target->getKey(),
        'expected_version' => (int) $target->version,
        'idempotency_key' => 'source-package-edit:'.bin2hex(random_bytes(8)),
        'category' => 'previous_courses',
        'name' => 'Locally corrected degree title',
        'aliases' => ['Local correction alias'],
        'qualification_level' => 'bachelor',
        'discipline_code' => 'LOCAL-ICT',
        'discipline_name' => 'Staff-authored computing grouping',
    ], $actor, $institution);

    [$secondStatus, $second] = runEducationCatalogSourceCommand([
        '--apply' => true,
        '--json' => true,
        '--actor' => $actor->email,
        '--confirm' => $hash,
    ]);
    [$deniedStatus, $denied] = runEducationCatalogSourceCommand([
        '--apply' => true,
        '--json' => true,
        '--actor' => 'guidance.counselor@nexiam.test',
        '--confirm' => $hash,
    ]);

    expect($firstStatus)->toBe(0)
        ->and($first['status'])->toBe('applied')
        ->and($first['created_count'])->toBe(550)
        ->and($secondStatus)->toBe(0)
        ->and($second['created_count'])->toBe(0)
        ->and($second['preserved_identity_count'])->toBe(550)
        ->and($deniedStatus)->toBe(1)
        ->and($denied['status'])->toBe('refused')
        ->and($edited->fresh()->name)->toBe('Locally corrected degree title')
        ->and($edited->fresh()->aliases)->toBe(['Local correction alias'])
        ->and($edited->fresh()->version)->toBe((int) $edited->version)
        ->and($edited->fresh()->discipline_code)->toBe('LOCAL-ICT')
        ->and($edited->fresh()->discipline_name)->toBe('Staff-authored computing grouping')
        ->and($edited->fresh()->is_active)->toBeFalse()
        ->and(DB::table('education_catalog_source_crosswalks')->where('id', $source->id)->value('source_key'))->toBe($source->source_key)
        ->and(DB::table('education_catalog_source_crosswalks')->where('id', $source->id)->value('source_namespace'))->toBe($source->source_namespace)
        ->and($entries)->toHaveCount(550)
        ->and($entries->every(fn (EducationCatalogEntry $entry): bool => ! $entry->is_active))->toBeTrue()
        ->and(EducationCatalogEntry::query()->count())->toBe($entryCount)
        ->and(DB::table('education_catalog_source_crosswalks')->count())->toBe($crosswalkCount);
});

it('refuses a protected exact source key mapped to the wrong catalog category without partial import', function (): void {
    seedEducationCatalogSourceCommandFixture();
    putenv('EDUCATION_CATALOG_SOURCE_PACKAGE_ENABLED=true');
    putenv('EDUCATION_CATALOG_SOURCE_PACKAGE_DATABASE=:memory:');
    $institution = Institution::current();
    $actor = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $package = json_decode(file_get_contents(database_path('data/ched-bachelor-programs.json')), true, flags: JSON_THROW_ON_ERROR);
    $protectedRecord = $package['records'][0];
    $manifest = app(App\Foundation\Support\EducationIntakeChoiceManifest::class)->shs();
    $source = DB::table('education_catalog_source_crosswalks')
        ->where('institution_id', $institution->getKey())
        ->where('source_namespace', $manifest['source_namespace'])
        ->whereNotIn('source_key', array_values($manifest['values']))
        ->firstOrFail();
    DB::table('education_catalog_source_crosswalks')->where('id', $source->id)->update([
        'source_namespace' => $protectedRecord['source_namespace'],
        'source_key' => $protectedRecord['source_key'],
    ]);
    $entryCount = EducationCatalogEntry::query()->count();
    $crosswalkCount = DB::table('education_catalog_source_crosswalks')->count();

    [$status, $report] = runEducationCatalogSourceCommand([
        '--apply' => true,
        '--json' => true,
        '--actor' => $actor->email,
        '--confirm' => hash_file('sha256', database_path('data/ched-bachelor-programs.json')),
    ]);

    expect($status)->toBe(1)
        ->and($report['status'])->toBe('refused')
        ->and($report['reason'])->toBe('apply_refused')
        ->and(EducationCatalogEntry::query()->count())->toBe($entryCount)
        ->and(DB::table('education_catalog_source_crosswalks')->count())->toBe($crosswalkCount);
});

it('rolls back all package writes when the exact actor lacks catalog authority', function (): void {
    seedEducationCatalogSourceCommandFixture();
    putenv('EDUCATION_CATALOG_SOURCE_PACKAGE_ENABLED=true');
    putenv('EDUCATION_CATALOG_SOURCE_PACKAGE_DATABASE=:memory:');
    $institution = Institution::current();
    $actor = User::factory()->create(['email' => 'unauthorized-source-import@example.test']);
    $entryCount = EducationCatalogEntry::query()->count();
    $crosswalkCount = DB::table('education_catalog_source_crosswalks')->count();

    [$status, $report] = runEducationCatalogSourceCommand([
        '--apply' => true,
        '--json' => true,
        '--actor' => $actor->email,
        '--confirm' => hash_file('sha256', database_path('data/ched-bachelor-programs.json')),
    ]);

    expect($status)->toBe(1)
        ->and($report['status'])->toBe('refused')
        ->and($report['reason'])->toBe('apply_refused')
        ->and(EducationCatalogEntry::query()->count())->toBe($entryCount)
        ->and(DB::table('education_catalog_source_crosswalks')->count())->toBe($crosswalkCount)
        ->and((int) $institution->getKey())->toBeGreaterThan(0);
});
