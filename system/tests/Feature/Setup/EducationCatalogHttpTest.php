<?php

use App\Authorization\CapabilityCatalog;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use App\Models\User;
use App\Staffing\Actions\GrantInstitutionalSetupDelegation;
use App\Staffing\Actions\RevokeInstitutionalSetupDelegation;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    config(['education_catalogs.management_enabled' => true]);
});

function educationCatalogHttpAdmin(): User
{
    seedE2Foundation();
    $admin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $admin->givePermissionTo(Permission::findOrCreate(CapabilityCatalog::SETUP_INSTITUTION_MANAGE, 'web'));

    return $admin;
}

function educationCatalogHttpEntry(
    Institution $institution,
    string $name,
    string $category = 'schools',
    bool $active = false,
    int $version = 1,
): EducationCatalogEntry {
    return EducationCatalogEntry::query()->create([
        'institution_id' => $institution->getKey(),
        'category' => $category,
        'name' => $name,
        'acronym' => $category === 'strands' ? 'STEM' : null,
        'classification' => $category === 'strands' ? 'current' : null,
        'aliases' => [],
        'address' => null,
        'is_active' => $active,
        'version' => $version,
    ]);
}

it('authorizes catalog pages and scopes index and direct edit to the current institution and category', function (): void {
    $admin = educationCatalogHttpAdmin();
    $institution = Institution::current();
    $foreignInstitution = Institution::query()->create([
        'code' => 'EDU-CATALOG-HTTP-FOREIGN',
        'name' => 'Foreign Catalog Institution',
    ]);
    $school = educationCatalogHttpEntry($institution, 'Current School');
    $otherCategory = educationCatalogHttpEntry($institution, 'Current Strand', 'strands');
    $foreign = educationCatalogHttpEntry($foreignInstitution, 'Foreign School');

    $this->actingAs($admin)
        ->get('/setup/education-catalogs/schools')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Setup/EducationCatalog/Index')
            ->where('category', 'schools')
            ->has('entries', 1)
            ->where('entries.0.id', $school->getKey())
            ->where('entries.0.name', 'Current School'));

    $this->get('/setup/education-catalogs/schools/create')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Setup/EducationCatalog/Form')
            ->where('category', 'schools')
            ->where('entry', null));

    $this->get("/setup/education-catalogs/schools/{$school->getKey()}/edit")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Setup/EducationCatalog/Form')
            ->where('entry.id', $school->getKey()));

    $this->get("/setup/education-catalogs/schools/{$otherCategory->getKey()}/edit")->assertNotFound();
    $this->get("/setup/education-catalogs/schools/{$foreign->getKey()}/edit")->assertNotFound();

    $ungranted = User::factory()->create();
    $this->actingAs($ungranted)->get('/setup/education-catalogs/schools')->assertForbidden();
});

it('searches course titles acronyms and aliases case insensitively within the authorized institution', function (): void {
    $admin = educationCatalogHttpAdmin();
    $institution = Institution::current();
    $title = educationCatalogHttpEntry($institution, 'Bachelor of Science in Computing', 'previous_courses', true);
    $reference = educationCatalogHttpEntry($institution, 'Technology Reference', 'previous_courses', true);
    $reference->forceFill(['acronym' => 'ICT', 'aliases' => ['LocalComputing']])->save();
    $foreignInstitution = Institution::query()->create(['code' => 'CATALOG-SEARCH-FOREIGN', 'name' => 'Foreign search institution']);
    educationCatalogHttpEntry($foreignInstitution, $title->name, 'previous_courses', true);
    educationCatalogHttpEntry($foreignInstitution, $reference->name, 'previous_courses', true)
        ->forceFill(['acronym' => 'ICT', 'aliases' => ['LocalComputing']])->save();

    foreach (['science' => $title->id, 'ict' => $reference->id, 'localcomputing' => $reference->id] as $term => $expectedId) {
        $this->actingAs($admin)->get('/setup/education-catalogs/previous_courses?search='.urlencode($term))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('entries', fn ($entries): bool => collect($entries)->pluck('id')->all() === [$expectedId]));
    }
});
it('projects same-label source entries with distinct provenance in the authorized institution index', function (): void {
    $admin = educationCatalogHttpAdmin();
    $institution = Institution::current();
    $foreignInstitution = Institution::query()->create([
        'code' => 'EDU-CATALOG-SOURCE-FOREIGN',
        'name' => 'Foreign Source Catalog Institution',
    ]);
    $applicationEntry = educationCatalogHttpEntry($institution, 'Shared School');
    $heiEntry = educationCatalogHttpEntry($institution, 'Shared School');
    $foreignEntry = educationCatalogHttpEntry($foreignInstitution, 'Shared School');

    foreach ([
        [$applicationEntry, 'application-suggestions.json#schools', 'school-row-17', 'school'],
        [$heiEntry, 'region-i-hei-suggestions.json', 'hei-row-42', 'higher-education-institution'],
        [$foreignEntry, 'foreign-suggestions.json', 'foreign-row-1', 'school'],
    ] as [$entry, $namespace, $key, $sourceCategory]) {
        DB::table('education_catalog_source_crosswalks')->insert([
            'institution_id' => $entry->institution_id,
            'education_catalog_entry_id' => $entry->getKey(),
            'source_namespace' => $namespace,
            'source_key' => $key,
            'source_category' => $sourceCategory,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    $this->actingAs($admin)
        ->get('/setup/education-catalogs/schools')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Setup/EducationCatalog/Index')
            ->where('category', 'schools')
            ->has('entries', 2)
            ->where('entries.0.id', $applicationEntry->getKey())
            ->where('entries.0.name', 'Shared School')
            ->where('entries.0.source.namespace', 'application-suggestions.json#schools')
            ->where('entries.0.source.key', 'school-row-17')
            ->where('entries.0.source.category', 'school')
            ->where('entries.1.id', $heiEntry->getKey())
            ->where('entries.1.name', 'Shared School')
            ->where('entries.1.source.namespace', 'region-i-hei-suggestions.json')
            ->where('entries.1.source.key', 'hei-row-42')
            ->where('entries.1.source.category', 'higher-education-institution'));
});

it('saves selected entries and applies only explicit lifecycle selections and imported content', function (): void {
    $admin = educationCatalogHttpAdmin();
    $institution = Institution::current();
    $existing = educationCatalogHttpEntry($institution, 'Existing School', active: true);
    $unselected = educationCatalogHttpEntry($institution, 'Unselected School');

    $this->actingAs($admin)
        ->post('/setup/education-catalogs/schools/save', [
            'name' => 'Saved School',
            'aliases' => ['Saved Academy'],
            'address' => 'Campus Road',
            'expected_version' => 0,
            'idempotency_key' => 'http-school-create',
        ])
        ->assertRedirect();
    $saved = EducationCatalogEntry::query()->where('name', 'Saved School')->firstOrFail();
    expect($saved->institution_id)->toBe($institution->getKey())
        ->and($saved->category)->toBe('schools')
        ->and($saved->is_active)->toBeFalse();

    $this->post('/setup/education-catalogs/schools/lifecycle', [
        'selected_ids' => [$existing->getKey()],
        'expected_versions' => [$existing->getKey() => 1],
        'active' => false,
        'idempotency_key' => 'http-school-deactivate',
    ])->assertRedirect();
    expect($existing->fresh()->is_active)->toBeFalse()
        ->and($existing->fresh()->version)->toBe(2)
        ->and($unselected->fresh()->is_active)->toBeFalse()
        ->and($unselected->fresh()->version)->toBe(1);

    $this->post('/setup/education-catalogs/schools/import', [
        'idempotency_key' => 'http-school-import',
        'rows' => [[
            'category' => 'schools',
            'name' => 'Imported School',
            'aliases' => ['Imported Academy'],
            'expected_version' => 0,
            'status' => 'active',
        ]],
    ])->assertRedirect();
    $imported = EducationCatalogEntry::query()->where('name', 'Imported School')->firstOrFail();
    expect($imported->institution_id)->toBe($institution->getKey())
        ->and($imported->category)->toBe('schools')
        ->and($imported->is_active)->toBeFalse();

    $this->post('/setup/education-catalogs/schools/save', [
        'name' => 'Invalid School',
        'aliases' => [],
        'expected_version' => 0,
        'idempotency_key' => 'http-invalid-school',
        'institution_id' => $institution->getKey() + 1,
    ])->assertSessionHasErrors('entry');

    $this->post('/setup/education-catalogs/schools/lifecycle', [
        'selected_ids' => [$existing->getKey()],
        'expected_versions' => [$existing->getKey() => 1],
        'active' => true,
        'idempotency_key' => 'http-stale-lifecycle',
    ])->assertSessionHasErrors('expected_versions');
    expect($existing->fresh()->is_active)->toBeFalse()
        ->and($existing->fresh()->version)->toBe(2);
});
it('accepts empty alias lists and an unknown strand classification', function (): void {
    $admin = educationCatalogHttpAdmin();
    $institution = Institution::current();

    $this->actingAs($admin)
        ->post('/setup/education-catalogs/schools/save', [
            'name' => 'School Without Aliases',
            'aliases' => [],
            'expected_version' => 0,
            'idempotency_key' => 'http-school-no-aliases',
        ])
        ->assertRedirect();

    $school = EducationCatalogEntry::query()->where('name', 'School Without Aliases')->firstOrFail();
    expect($school->institution_id)->toBe($institution->getKey())
        ->and($school->aliases)->toBe([]);

    $this->post('/setup/education-catalogs/strands/save', [
        'name' => 'Unclassified Legacy Strand',
        'acronym' => 'ULS',
        'classification' => null,
        'aliases' => [],
        'expected_version' => 0,
        'idempotency_key' => 'http-strand-unknown-classification',
    ])->assertRedirect();

    $strand = EducationCatalogEntry::query()->where('name', 'Unclassified Legacy Strand')->firstOrFail();
    expect($strand->classification)->toBeNull()
        ->and($strand->aliases)->toBe([]);

    $this->post('/setup/education-catalogs/schools/import', [
        'idempotency_key' => 'http-school-import-no-aliases',
        'rows' => [[
            'category' => 'schools',
            'name' => 'Imported School Without Aliases',
            'aliases' => [],
            'expected_version' => 0,
        ]],
    ])->assertRedirect();

    $imported = EducationCatalogEntry::query()->where('name', 'Imported School Without Aliases')->firstOrFail();
    expect($imported->aliases)->toBe([]);
});

it('rejects education catalog import requests containing more than one thousand rows', function (): void {
    $admin = educationCatalogHttpAdmin();
    $rows = array_fill(0, 1001, [
        'category' => 'schools',
        'name' => 'Bounded Import School',
        'aliases' => [],
        'expected_version' => 0,
    ]);

    $this->actingAs($admin)
        ->post('/setup/education-catalogs/schools/import', [
            'idempotency_key' => 'http-school-import-over-limit',
            'rows' => $rows,
        ])
        ->assertSessionHasErrors('rows');

    expect(EducationCatalogEntry::query()->where('name', 'Bounded Import School')->exists())->toBeFalse();
});

it('keeps catalog management inaccessible while its rollout switch is disabled', function (): void {
    $admin = educationCatalogHttpAdmin();
    config(['education_catalogs.management_enabled' => false]);
    $this->actingAs($admin)->get('/setup/education-catalogs/schools')->assertNotFound();
    $this->post('/setup/education-catalogs/schools/save', [])->assertNotFound();
    expect(EducationCatalogEntry::query()->exists())->toBeFalse();
});

it('authorizes delegated catalog HTTP reads independently of Spatie direct catalog permission', function (): void {
    $admin = educationCatalogHttpAdmin();
    $recipient = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    app(GrantInstitutionalSetupDelegation::class)->handle($admin, $recipient, scopes: ['education_catalogs']);
    expect($recipient->fresh()->hasDirectPermission(CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE))->toBeFalse();
    $this->actingAs($recipient)->get('/setup/education-catalogs/schools')->assertOk();
    app(RevokeInstitutionalSetupDelegation::class)->handle($admin, $recipient);
    $this->get('/setup/education-catalogs/schools')->assertForbidden();
    $recipient->givePermissionTo(CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE);
    $this->get('/setup/education-catalogs/schools')->assertOk();
});
