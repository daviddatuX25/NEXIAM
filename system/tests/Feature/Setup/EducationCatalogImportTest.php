<?php

use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\ApplyEducationCatalogImport;
use App\Foundation\Actions\SaveEducationCatalogEntry;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;

function educationCatalogImportAdmin(): User
{
    seedE2Foundation();
    $admin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $admin->givePermissionTo(Permission::findOrCreate(CapabilityCatalog::SETUP_INSTITUTION_MANAGE, 'web'));

    return $admin;
}

function educationCatalogImportRow(array $overrides = []): array
{
    $row = array_replace([
        'category' => 'strands',
        'name' => 'Science, Technology, Engineering and Mathematics',
        'acronym' => 'STEM',
        'classification' => 'current',
        'aliases' => ['Science Technology Engineering Mathematics'],
        'expected_version' => 0,
    ], $overrides);
    if ($row['category'] !== 'strands') {
        unset($row['acronym'], $row['classification']);
    }

    return $row;
}

function educationCatalogImportPayload(array $rows, string $key = 'catalog-import-apply'): array
{
    return ['idempotency_key' => $key, 'rows' => $rows];
}

it('applies only selected rows atomically and preserves existing lifecycle state', function (): void {
    $admin = educationCatalogImportAdmin();
    $institution = Institution::current();
    $save = app(SaveEducationCatalogEntry::class);
    $existing = $save->handle(educationCatalogImportRow([
        'category' => 'previous_courses',
        'name' => 'Computer Science',
        'expected_version' => 0,
        'idempotency_key' => 'catalog-import-fixture-existing',
    ]), $admin, $institution);
    $existing->forceFill(['is_active' => true])->save();
    $unrelated = $save->handle(educationCatalogImportRow([
        'category' => 'previous_courses',
        'name' => 'Unrelated Nursing Course',
        'expected_version' => 0,
        'idempotency_key' => 'catalog-import-fixture-unrelated',
    ]), $admin, $institution);

    $result = app(ApplyEducationCatalogImport::class)->handle(educationCatalogImportPayload([
        educationCatalogImportRow([
            'id' => $existing->getKey(),
            'category' => 'previous_courses',
            'name' => 'Computer Science Updated',
            'acronym' => null,
            'classification' => null,
            'expected_version' => 1,
        ]),
        educationCatalogImportRow([
            'category' => 'strands',
            'name' => 'Arts and Design',
            'acronym' => 'A&D',
            'classification' => 'legacy',
            'aliases' => [],
            'expected_version' => 0,
        ]),
    ]), $admin, $institution);

    $updated = $existing->fresh();
    $unrelated->refresh();
    $created = EducationCatalogEntry::query()->where('name', 'Arts and Design')->firstOrFail();
    expect($result)->toHaveCount(2)
        ->and($updated->name)->toBe('Computer Science Updated')
        ->and($updated->version)->toBe(2)
        ->and($updated->is_active)->toBeTrue()
        ->and($created->is_active)->toBeFalse()
        ->and($created->classification)->toBe('legacy')
        ->and($unrelated->name)->toBe('Unrelated Nursing Course')
        ->and($unrelated->version)->toBe(1)
        ->and(DB::table('education_catalog_command_receipts')->count())->toBe(4)
        ->and(DB::table('education_catalog_import_receipts')->count())->toBe(1);
});

it('rolls back every selected row when a later selected row is stale', function (): void {
    $admin = educationCatalogImportAdmin();
    $institution = Institution::current();
    $entry = app(SaveEducationCatalogEntry::class)->handle(educationCatalogImportRow([
        'idempotency_key' => 'catalog-import-stale-fixture',
    ]), $admin, $institution);

    expect(fn () => app(ApplyEducationCatalogImport::class)->handle(educationCatalogImportPayload([
        educationCatalogImportRow([
            'name' => 'A row that must roll back',
        ]),
        educationCatalogImportRow([
            'id' => $entry->getKey(),
            'name' => 'Stale selected change',
            'expected_version' => 99,
        ]),
    ], 'catalog-import-stale'), $admin, $institution))->toThrow(ValidationException::class);

    expect(EducationCatalogEntry::query()->where('name', 'A row that must roll back')->exists())->toBeFalse()
        ->and($entry->fresh()->name)->toBe('Science, Technology, Engineering and Mathematics')
        ->and(DB::table('education_catalog_command_receipts')->count())->toBe(1)
        ->and(DB::table('education_catalog_import_receipts')->count())->toBe(0);
});

it('rolls back selected writes when an ID belongs to another institution', function (): void {
    $admin = educationCatalogImportAdmin();
    $institution = Institution::current();
    $foreignInstitution = Institution::query()->create(['code' => 'FOREIGN-IMPORT', 'name' => 'Foreign Institution']);
    $foreignEntry = EducationCatalogEntry::query()->create([
        'institution_id' => $foreignInstitution->getKey(),
        'category' => 'strands',
        'name' => 'Foreign Strand',
        'acronym' => 'FS',
        'classification' => 'current',
        'aliases' => [],
        'is_active' => true,
        'version' => 1,
    ]);

    expect(fn () => app(ApplyEducationCatalogImport::class)->handle(educationCatalogImportPayload([
        educationCatalogImportRow(['name' => 'Must roll back before foreign ID']),
        educationCatalogImportRow([
            'id' => $foreignEntry->getKey(),
            'name' => 'Foreign row mutation',
            'expected_version' => 1,
        ]),
    ], 'catalog-import-foreign'), $admin, $institution))->toThrow(ValidationException::class);

    expect(EducationCatalogEntry::query()->where('institution_id', $institution->getKey())->count())->toBe(0)
        ->and($foreignEntry->fresh()->name)->toBe('Foreign Strand')
        ->and(DB::table('education_catalog_command_receipts')->count())->toBe(0)
        ->and(DB::table('education_catalog_import_receipts')->count())->toBe(0);
});

it('rejects invalid and duplicate selected rows without applying any row', function (): void {
    $admin = educationCatalogImportAdmin();
    $institution = Institution::current();
    $entry = app(SaveEducationCatalogEntry::class)->handle(educationCatalogImportRow([
        'idempotency_key' => 'catalog-import-duplicate-fixture',
    ]), $admin, $institution);
    $action = app(ApplyEducationCatalogImport::class);

    expect(fn () => $action->handle(educationCatalogImportPayload([
        educationCatalogImportRow(['name' => 'Duplicate must not write']),
        educationCatalogImportRow(['id' => $entry->getKey(), 'expected_version' => 1]),
        educationCatalogImportRow(['id' => $entry->getKey(), 'expected_version' => 1]),
    ], 'catalog-import-duplicate'), $admin, $institution))->toThrow(ValidationException::class);
    expect(fn () => $action->handle(educationCatalogImportPayload([
        educationCatalogImportRow(['name' => 'Invalid must not write']),
        educationCatalogImportRow(['name' => 'Invalid classification', 'classification' => 'invented']),
    ], 'catalog-import-invalid'), $admin, $institution))->toThrow(ValidationException::class);

    expect(EducationCatalogEntry::query()->count())->toBe(1)
        ->and($entry->fresh()->version)->toBe(1)
        ->and(DB::table('education_catalog_import_receipts')->count())->toBe(0);
});

it('rejects imports over 1000 rows before writing any selected row', function (): void {
    $admin = educationCatalogImportAdmin();
    $institution = Institution::current();
    $rows = array_fill(0, 1001, educationCatalogImportRow());

    expect(fn () => app(ApplyEducationCatalogImport::class)->handle(
        educationCatalogImportPayload($rows, 'catalog-import-over-limit'),
        $admin,
        $institution,
    ))->toThrow(ValidationException::class);

    expect(EducationCatalogEntry::query()->count())->toBe(0)
        ->and(DB::table('education_catalog_command_receipts')->count())->toBe(0)
        ->and(DB::table('education_catalog_import_receipts')->count())->toBe(0);
});

it('rejects fractional IDs and versions without changing catalog rows', function (): void {
    $admin = educationCatalogImportAdmin();
    $institution = Institution::current();
    $entry = app(SaveEducationCatalogEntry::class)->handle(educationCatalogImportRow([
        'name' => 'Unchanged catalog entry',
        'idempotency_key' => 'catalog-import-fraction-fixture',
    ]), $admin, $institution);
    $action = app(ApplyEducationCatalogImport::class);

    expect(fn () => $action->handle(educationCatalogImportPayload([
        educationCatalogImportRow(['name' => 'Must not write before fractional ID', 'id' => '1.5']),
    ], 'catalog-import-fractional-id'), $admin, $institution))->toThrow(ValidationException::class);
    expect(fn () => $action->handle(educationCatalogImportPayload([
        educationCatalogImportRow([
            'id' => $entry->getKey(),
            'name' => 'Fractional version must not write',
            'expected_version' => 1.5,
        ]),
    ], 'catalog-import-fractional-version'), $admin, $institution))->toThrow(ValidationException::class);

    expect(EducationCatalogEntry::query()->count())->toBe(1)
        ->and($entry->fresh()->name)->toBe('Unchanged catalog entry')
        ->and($entry->fresh()->version)->toBe(1)
        ->and(DB::table('education_catalog_command_receipts')->count())->toBe(1)
        ->and(DB::table('education_catalog_import_receipts')->count())->toBe(0);
});
it('rejects integer strings outside the platform range without applying any selected row', function (): void {
    $admin = educationCatalogImportAdmin();
    $institution = Institution::current();

    expect(fn () => app(ApplyEducationCatalogImport::class)->handle(educationCatalogImportPayload([
        educationCatalogImportRow(['name' => 'Must not write', 'id' => '999999999999999999999999999999']),
    ], 'catalog-import-overlong-id'), $admin, $institution))->toThrow(ValidationException::class);

    expect(EducationCatalogEntry::query()->count())->toBe(0)
        ->and(DB::table('education_catalog_command_receipts')->count())->toBe(0)
        ->and(DB::table('education_catalog_import_receipts')->count())->toBe(0);
});

it('rejects aggregate payloads over 1 MiB before applying any selected row', function (): void {
    $admin = educationCatalogImportAdmin();
    $institution = Institution::current();
    $row = educationCatalogImportRow();
    $row['aliases'] = [str_repeat('x', 1_048_000)];

    expect(fn () => app(ApplyEducationCatalogImport::class)->handle(
        educationCatalogImportPayload([$row], 'catalog-import-payload-over-limit'),
        $admin,
        $institution,
    ))->toThrow(ValidationException::class);

    expect(EducationCatalogEntry::query()->count())->toBe(0)
        ->and(DB::table('education_catalog_command_receipts')->count())->toBe(0)
        ->and(DB::table('education_catalog_import_receipts')->count())->toBe(0);
});

it('prevents ordinary commands from colliding with import child receipts', function (): void {
    $admin = educationCatalogImportAdmin();
    $institution = Institution::current();
    $action = app(ApplyEducationCatalogImport::class);
    $importKey = 'catalog-import-child-collision';
    $imported = $action->handle(educationCatalogImportPayload([
        educationCatalogImportRow(['name' => 'Imported entry remains unchanged']),
    ], $importKey), $admin, $institution)[0];
    $childKey = '__education_import_child__:'.hash('sha256', $importKey."\0".'0');

    expect(fn () => app(SaveEducationCatalogEntry::class)->handle(educationCatalogImportRow([
        'name' => 'Colliding command must not overwrite import receipt',
        'idempotency_key' => $childKey,
    ]), $admin, $institution))->toThrow(ValidationException::class);

    expect($imported->fresh()->name)->toBe('Imported entry remains unchanged')
        ->and($imported->fresh()->version)->toBe(1)
        ->and(DB::table('education_catalog_entries')->count())->toBe(1)
        ->and(DB::table('education_catalog_command_receipts')->count())->toBe(1)
        ->and(DB::table('education_catalog_import_receipts')->count())->toBe(1);
});

it('replays the exact import without another mutation or audit and rejects changed content', function (): void {
    $admin = educationCatalogImportAdmin();
    $institution = Institution::current();
    $action = app(ApplyEducationCatalogImport::class);
    $payload = educationCatalogImportPayload([
        educationCatalogImportRow(['name' => 'Imported Strand']),
    ], 'catalog-import-replay');
    $first = $action->handle($payload, $admin, $institution);
    $auditCount = DB::table('audit_events')->where('event_type', 'setup.education_catalog_entry_saved')->count();
    $replay = $action->handle($payload, $admin, $institution);

    expect($replay)->toHaveCount(1)
        ->and($replay[0]->getKey())->toBe($first[0]->getKey())
        ->and($replay[0]->version)->toBe(1)
        ->and(DB::table('education_catalog_entries')->count())->toBe(1)
        ->and(DB::table('education_catalog_command_receipts')->count())->toBe(1)
        ->and(DB::table('education_catalog_import_receipts')->count())->toBe(1)
        ->and(DB::table('audit_events')->where('event_type', 'setup.education_catalog_entry_saved')->count())->toBe($auditCount);

    expect(fn () => $action->handle(educationCatalogImportPayload([
        educationCatalogImportRow(['name' => 'Changed content']),
    ], 'catalog-import-replay'), $admin, $institution))->toThrow(ValidationException::class);
    expect(EducationCatalogEntry::query()->firstOrFail()->name)->toBe('Imported Strand')
        ->and(DB::table('audit_events')->where('event_type', 'setup.education_catalog_entry_saved')->count())->toBe($auditCount);
});
