<?php

use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\RecordAuditEvent;
use App\Foundation\Actions\SetEducationCatalogLifecycle;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use App\Models\User;
use App\Staffing\Actions\GrantInstitutionalSetupDelegation;
use App\Staffing\Actions\RevokeInstitutionalSetupDelegation;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;

function educationCatalogLifecycleDelegatedRegistrar(): array
{
    $admin = educationCatalogLifecycleAdmin();
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    app(GrantInstitutionalSetupDelegation::class)->handle(
        $admin,
        $registrar,
        'Delegate education catalog lifecycle maintenance.',
        scopes: ['education_catalogs'],
    );

    return [$admin, $registrar];
}

function educationCatalogLifecycleAdmin(): User
{
    seedE2Foundation();
    $admin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $admin->givePermissionTo(Permission::findOrCreate(CapabilityCatalog::SETUP_INSTITUTION_MANAGE, 'web'));

    return $admin;
}

function educationCatalogLifecycleEntry(
    Institution $institution,
    string $name,
    bool $active = false,
    int $version = 1,
    string $category = 'schools',
    ?string $acronym = null,
): EducationCatalogEntry {
    return EducationCatalogEntry::query()->create([
        'institution_id' => $institution->getKey(),
        'category' => $category,
        'name' => $name,
        'acronym' => $acronym,
        'aliases' => [],
        'address' => null,
        'is_active' => $active,
        'version' => $version,
    ]);
}

it('rejects activating a seeded-style strand with no recorded acronym', function (): void {
    $admin = educationCatalogLifecycleAdmin();
    $institution = Institution::current();
    $strand = educationCatalogLifecycleEntry($institution, 'STEM', category: 'strands');

    expect(fn () => app(SetEducationCatalogLifecycle::class)->handle(
        $admin,
        $institution,
        'strands',
        [$strand->getKey()],
        [$strand->getKey() => 1],
        true,
        'lifecycle-strand-missing-acronym',
    ))->toThrow(ValidationException::class);

    expect(EducationCatalogEntry::query()->findOrFail($strand->getKey())->is_active)->toBeFalse()
        ->and(EducationCatalogEntry::query()->findOrFail($strand->getKey())->version)->toBe(1)
        ->and(DB::table('education_catalog_lifecycle_receipts')->count())->toBe(0)
        ->and(DB::table('audit_events')->where('event_type', 'setup.education_catalog_lifecycle_set')->count())->toBe(0);
});

it('rejects a mixed strand activation without changing any selected entry', function (): void {
    $admin = educationCatalogLifecycleAdmin();
    $institution = Institution::current();
    $complete = educationCatalogLifecycleEntry($institution, 'Science, Technology, Engineering and Mathematics', category: 'strands', acronym: 'STEM');
    $incomplete = educationCatalogLifecycleEntry($institution, 'Technical-Vocational-Livelihood', category: 'strands');

    expect(fn () => app(SetEducationCatalogLifecycle::class)->handle(
        $admin,
        $institution,
        'strands',
        [$complete->getKey(), $incomplete->getKey()],
        [$complete->getKey() => 1, $incomplete->getKey() => 1],
        true,
        'lifecycle-mixed-strand-acronyms',
    ))->toThrow(ValidationException::class);

    expect(EducationCatalogEntry::query()->findOrFail($complete->getKey())->is_active)->toBeFalse()
        ->and(EducationCatalogEntry::query()->findOrFail($complete->getKey())->version)->toBe(1)
        ->and(EducationCatalogEntry::query()->findOrFail($incomplete->getKey())->is_active)->toBeFalse()
        ->and(EducationCatalogEntry::query()->findOrFail($incomplete->getKey())->version)->toBe(1)
        ->and(DB::table('education_catalog_lifecycle_receipts')->count())->toBe(0)
        ->and(DB::table('audit_events')->where('event_type', 'setup.education_catalog_lifecycle_set')->count())->toBe(0);
});

it('activates an explicitly recorded legacy strand acronym and still deactivates without one', function (): void {
    $admin = educationCatalogLifecycleAdmin();
    $institution = Institution::current();
    $legacy = educationCatalogLifecycleEntry($institution, 'Science, Technology, Engineering and Mathematics', category: 'strands', acronym: 'STEM');
    $unacronymed = educationCatalogLifecycleEntry($institution, 'Legacy strand without acronym', active: true, category: 'strands');
    $action = app(SetEducationCatalogLifecycle::class);

    $activated = $action->handle(
        $admin,
        $institution,
        'strands',
        [$legacy->getKey()],
        [$legacy->getKey() => 1],
        true,
        'lifecycle-explicit-legacy-strand',
    );
    $deactivated = $action->handle(
        $admin,
        $institution,
        'strands',
        [$unacronymed->getKey()],
        [$unacronymed->getKey() => 1],
        false,
        'lifecycle-deactivate-without-acronym',
    );

    expect($activated[0]->is_active)->toBeTrue()
        ->and($activated[0]->acronym)->toBe('STEM')
        ->and($activated[0]->version)->toBe(2)
        ->and($deactivated[0]->is_active)->toBeFalse()
        ->and($deactivated[0]->version)->toBe(2);
});

it('rejects mixed valid, stale, and foreign selections atomically', function (): void {
    $admin = educationCatalogLifecycleAdmin();
    $institution = Institution::current();
    $foreignInstitution = Institution::query()->create([
        'code' => 'EDUCATION-CATALOG-FOREIGN',
        'name' => 'Foreign Catalog Institution',
    ]);
    $valid = educationCatalogLifecycleEntry($institution, 'Valid School');
    $stale = educationCatalogLifecycleEntry($institution, 'Stale School', version: 2);
    $foreign = educationCatalogLifecycleEntry($foreignInstitution, 'Foreign School');
    $action = app(SetEducationCatalogLifecycle::class);

    expect(fn () => $action->handle(
        $admin,
        $institution,
        'schools',
        [$valid->getKey(), $stale->getKey()],
        [$valid->getKey() => 1, $stale->getKey() => 1],
        true,
        'lifecycle-stale-selection',
    ))->toThrow(ValidationException::class);

    expect(fn () => $action->handle(
        $admin,
        $institution,
        'schools',
        [$valid->getKey(), $foreign->getKey()],
        [$valid->getKey() => 1, $foreign->getKey() => 1],
        true,
        'lifecycle-foreign-selection',
    ))->toThrow(ValidationException::class);

    expect(EducationCatalogEntry::query()->findOrFail($valid->getKey())->is_active)->toBeFalse()
        ->and(EducationCatalogEntry::query()->findOrFail($valid->getKey())->version)->toBe(1)
        ->and(EducationCatalogEntry::query()->findOrFail($stale->getKey())->is_active)->toBeFalse()
        ->and(EducationCatalogEntry::query()->findOrFail($stale->getKey())->version)->toBe(2)
        ->and(EducationCatalogEntry::query()->findOrFail($foreign->getKey())->is_active)->toBeFalse()
        ->and(DB::table('education_catalog_lifecycle_receipts')->count())->toBe(0)
        ->and(DB::table('audit_events')->where('event_type', 'setup.education_catalog_lifecycle_set')->count())->toBe(0);
});

it('preserves selected identities, unrelated rows, and exact authorized replay snapshots', function (): void {
    $admin = educationCatalogLifecycleAdmin();
    $institution = Institution::current();
    $first = educationCatalogLifecycleEntry($institution, 'First School');
    $second = educationCatalogLifecycleEntry($institution, 'Second School');
    $unselected = educationCatalogLifecycleEntry($institution, 'Unselected School');
    $action = app(SetEducationCatalogLifecycle::class);
    $ids = [$first->getKey(), $second->getKey()];
    $versions = [$first->getKey() => 1, $second->getKey() => 1];

    $result = $action->handle($admin, $institution, 'schools', $ids, $versions, true, 'lifecycle-activate-two');

    expect(array_map(static fn (EducationCatalogEntry $entry): int => (int) $entry->getKey(), $result))->toBe($ids)
        ->and($result[0]->version)->toBe(2)
        ->and($result[0]->is_active)->toBeTrue()
        ->and($result[1]->is_active)->toBeTrue()
        ->and($result[1]->version)->toBe(2)
        ->and(EducationCatalogEntry::query()->where('institution_id', $institution->getKey())->count())->toBe(3)
        ->and(EducationCatalogEntry::query()->findOrFail($unselected->getKey())->is_active)->toBeFalse()
        ->and(EducationCatalogEntry::query()->findOrFail($unselected->getKey())->version)->toBe(1)
        ->and(DB::table('education_catalog_lifecycle_receipts')->count())->toBe(1)
        ->and(DB::table('audit_events')->where('event_type', 'setup.education_catalog_lifecycle_set')->count())->toBe(1);

    EducationCatalogEntry::query()->whereKey($first->getKey())->update([
        'name' => 'Current School Name',
        'is_active' => false,
        'version' => 3,
    ]);

    $replay = $action->handle($admin, $institution, 'schools', $ids, $versions, true, 'lifecycle-activate-two');

    expect($replay[0]->getKey())->toBe($first->getKey())
        ->and($replay[0]->name)->toBe('First School')
        ->and($replay[0]->is_active)->toBeTrue()
        ->and($replay[0]->version)->toBe(2)
        ->and(EducationCatalogEntry::query()->findOrFail($first->getKey())->name)->toBe('Current School Name')
        ->and(DB::table('audit_events')->where('event_type', 'setup.education_catalog_lifecycle_set')->count())->toBe(1);

    expect(fn () => $action->handle($admin, $institution, 'schools', $ids, $versions, false, 'lifecycle-activate-two'))
        ->toThrow(ValidationException::class);

    $admin->syncRoles([]);
    $admin->syncPermissions([]);
    expect(fn () => $action->handle($admin, $institution, 'schools', $ids, $versions, true, 'lifecycle-activate-two'))
        ->toThrow(AuthorizationException::class);
});

it('rolls back all selected status changes, receipt, and audit when audit recording fails', function (): void {
    $admin = educationCatalogLifecycleAdmin();
    $institution = Institution::current();
    $first = educationCatalogLifecycleEntry($institution, 'Rollback First');
    $second = educationCatalogLifecycleEntry($institution, 'Rollback Second');
    $this->mock(RecordAuditEvent::class)
        ->shouldReceive('handle')
        ->once()
        ->andThrow(new RuntimeException('audit unavailable'));

    expect(fn () => app(SetEducationCatalogLifecycle::class)->handle(
        $admin,
        $institution,
        'schools',
        [$first->getKey(), $second->getKey()],
        [$first->getKey() => 1, $second->getKey() => 1],
        true,
        'lifecycle-audit-failure',
    ))->toThrow(RuntimeException::class, 'audit unavailable');

    expect(EducationCatalogEntry::query()->findOrFail($first->getKey())->is_active)->toBeFalse()
        ->and(EducationCatalogEntry::query()->findOrFail($first->getKey())->version)->toBe(1)
        ->and(EducationCatalogEntry::query()->findOrFail($second->getKey())->is_active)->toBeFalse()
        ->and(EducationCatalogEntry::query()->findOrFail($second->getKey())->version)->toBe(1)
        ->and(DB::table('education_catalog_lifecycle_receipts')->count())->toBe(0)
        ->and(DB::table('audit_events')->where('event_type', 'setup.education_catalog_lifecycle_set')->count())->toBe(0);
});

it('allows a same-institution delegated Registrar to change lifecycle and denies replay and writes after revocation', function (): void {
    $admin = educationCatalogLifecycleAdmin();
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $institution = Institution::current();
    $entry = educationCatalogLifecycleEntry($institution, 'Delegated School');
    $action = app(SetEducationCatalogLifecycle::class);

    expect(fn () => $action->handle(
        $registrar,
        $institution,
        'schools',
        [$entry->getKey()],
        [$entry->getKey() => 1],
        true,
        'delegated-school-activation',
    ))->toThrow(AuthorizationException::class);

    app(GrantInstitutionalSetupDelegation::class)->handle(
        $admin,
        $registrar,
        'Delegate education catalog lifecycle maintenance.',
        scopes: ['education_catalogs'],
    );

    $activated = $action->handle(
        $registrar,
        $institution,
        'schools',
        [$entry->getKey()],
        [$entry->getKey() => 1],
        true,
        'delegated-school-activation',
    );
    expect($activated[0]->is_active)->toBeTrue()
        ->and($activated[0]->version)->toBe(2)
        ->and($registrar->fresh()->hasPermissionTo(CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE))->toBeFalse()
        ->and(app(CapabilityAuthorizer::class)->decideFresh(
            $registrar,
            CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE,
            ['institution_id' => (int) $institution->getKey()],
        )->allowed)->toBeTrue()
        ->and($registrar->fresh()->hasPermissionTo(CapabilityCatalog::ADMISSION_BENCHMARK_DRAFT_EDIT))->toBeFalse();

    app(RevokeInstitutionalSetupDelegation::class)->handle(
        $admin,
        $registrar,
        'Catalog coverage ended.',
    );

    expect(fn () => $action->handle(
        $registrar,
        $institution,
        'schools',
        [$entry->getKey()],
        [$entry->getKey() => 1],
        true,
        'delegated-school-activation',
    ))->toThrow(AuthorizationException::class);
    expect(fn () => $action->handle(
        $registrar,
        $institution,
        'schools',
        [$entry->getKey()],
        [$entry->getKey() => 2],
        false,
        'delegated-school-deactivation',
    ))->toThrow(AuthorizationException::class);

    expect(EducationCatalogEntry::query()->findOrFail($entry->getKey())->is_active)->toBeTrue()
        ->and(EducationCatalogEntry::query()->findOrFail($entry->getKey())->version)->toBe(2)
        ->and(DB::table('education_catalog_lifecycle_receipts')->count())->toBe(1)
        ->and(DB::table('audit_events')->where('event_type', 'setup.education_catalog_lifecycle_set')->count())->toBe(1);
});

it('denies lifecycle changes to a delegated Registrar outside the granted institution', function (): void {
    [, $registrar] = educationCatalogLifecycleDelegatedRegistrar();
    $institution = Institution::current();
    $foreignInstitution = Institution::query()->create([
        'code' => 'EDUCATION-CATALOG-DELEGATION-FOREIGN',
        'name' => 'Foreign Catalog Institution',
    ]);
    $foreignEntry = educationCatalogLifecycleEntry($foreignInstitution, 'Foreign School');

    expect(fn () => app(SetEducationCatalogLifecycle::class)->handle(
        $registrar,
        $foreignInstitution,
        'schools',
        [$foreignEntry->getKey()],
        [$foreignEntry->getKey() => 1],
        true,
        'foreign-delegated-school-activation',
    ))->toThrow(AuthorizationException::class);
    expect(EducationCatalogEntry::query()->findOrFail($foreignEntry->getKey())->is_active)->toBeFalse()
        ->and(EducationCatalogEntry::query()->findOrFail($foreignEntry->getKey())->version)->toBe(1)
        ->and(DB::table('education_catalog_lifecycle_receipts')->count())->toBe(0)
        ->and(DB::table('audit_events')->where('event_type', 'setup.education_catalog_lifecycle_set')->count())->toBe(0);
});
