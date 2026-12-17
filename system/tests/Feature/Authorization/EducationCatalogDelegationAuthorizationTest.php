<?php

declare(strict_types=1);

use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Institution;
use App\Models\Staffing\InstitutionalSetupDelegation;
use App\Models\User;
use App\Staffing\Actions\GrantInstitutionalSetupDelegation;
use App\Staffing\Actions\RevokeInstitutionalSetupDelegation;
use App\Staffing\Support\EligibleSetupRecipients;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

test('catalog delegation is an exact fresh scoped source without materializing its capability', function (): void {
    seedE2Foundation();
    $admin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $institutionId = (int) $registrar->staffProfile->institution_id;
    $capability = CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE;

    app(GrantInstitutionalSetupDelegation::class)->handle(
        $admin,
        $registrar,
        'Catalog authorization proof.',
        scopes: ['education_catalogs'],
    );

    $authorizer = app(CapabilityAuthorizer::class);
    $stalePrincipal = $registrar->load(['roles', 'permissions', 'staffProfile']);
    expect($registrar->fresh()->hasDirectPermission($capability))->toBeFalse()
        ->and($authorizer->decideFresh($registrar, $capability, ['institution_id' => $institutionId])->allowed)->toBeTrue()
        ->and($authorizer->decide($stalePrincipal, $capability)->allowed)->toBeTrue()
        ->and($authorizer->decide($stalePrincipal, $capability, ['office' => 'guidance'])->allowed)->toBeFalse()
        ->and($authorizer->decideFresh($registrar, $capability, ['institution_id' => $institutionId + 1])->allowed)->toBeFalse()
        ->and($authorizer->decideFresh($registrar, $capability, ['institution_id' => null])->allowed)->toBeFalse()
        ->and($authorizer->decideFresh($registrar, CapabilityCatalog::SETUP_CYCLES_MANAGE, ['institution_id' => $institutionId])->allowed)->toBeFalse();
    $resolver = app(\App\Authorization\CatalogDelegationResolver::class);
    expect($resolver->allows($stalePrincipal, CapabilityCatalog::SETUP_CYCLES_MANAGE, ['institution_id' => $institutionId]))->toBeFalse()
        ->and($resolver->allows($stalePrincipal, CapabilityCatalog::ADMISSION_BENCHMARK_PREVIEW, ['institution_id' => $institutionId]))->toBeFalse()
        ->and($resolver->allows($stalePrincipal, CapabilityCatalog::GUIDANCE_TA_DELEGATE, ['institution_id' => $institutionId]))->toBeFalse();

    app(RevokeInstitutionalSetupDelegation::class)->handle($admin, $registrar, 'Catalog authorization proof complete.');

    expect($authorizer->decide($stalePrincipal, $capability, ['institution_id' => $institutionId])->allowed)->toBeFalse()
        ->and($authorizer->decide($stalePrincipal, $capability)->allowed)->toBeFalse()
        ->and(InstitutionalSetupDelegation::query()->where('recipient_id', $registrar->id)->whereNull('revoked_at')->exists())->toBeFalse();
});

test('catalog-only delegation never revokes unrelated Setup grants', function (): void {
    seedE2Foundation();
    $admin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $institutionId = (int) $registrar->staffProfile->institution_id;
    $registrar->givePermissionTo(CapabilityCatalog::SETUP_PROGRAMS_MANAGE);

    app(GrantInstitutionalSetupDelegation::class)->handle(
        $admin,
        $registrar,
        'Catalog-only source must leave other Setup grants independent.',
        scopes: ['education_catalogs'],
    );

    $authorizer = app(CapabilityAuthorizer::class);
    expect($registrar->fresh()->hasDirectPermission(CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE))->toBeFalse()
        ->and($registrar->fresh()->hasDirectPermission(CapabilityCatalog::SETUP_PROGRAMS_MANAGE))->toBeTrue()
        ->and($authorizer->decideFresh($registrar, CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE, ['institution_id' => $institutionId])->allowed)->toBeTrue()
        ->and($authorizer->decideFresh($registrar, CapabilityCatalog::SETUP_CYCLES_MANAGE, ['institution_id' => $institutionId])->allowed)->toBeFalse();

    app(RevokeInstitutionalSetupDelegation::class)->handle($admin, $registrar, 'Catalog-only delegation ended.');

    expect($registrar->fresh()->hasDirectPermission(CapabilityCatalog::SETUP_PROGRAMS_MANAGE))->toBeTrue()
        ->and($authorizer->decideFresh($registrar, CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE, ['institution_id' => $institutionId])->allowed)->toBeFalse();
});

test('catalog delegation revocation preserves independent direct and inherited catalog grants', function (): void {
    seedE2Foundation();
    $admin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $institutionId = (int) $registrar->staffProfile->institution_id;
    $capability = CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE;
    $authorizer = app(CapabilityAuthorizer::class);

    app(GrantInstitutionalSetupDelegation::class)->handle(
        $admin,
        $registrar,
        'Independent source preservation.',
        scopes: ['education_catalogs'],
    );
    $registrar->givePermissionTo($capability);
    app(RevokeInstitutionalSetupDelegation::class)->handle($admin, $registrar, 'Preserve direct catalog authority.');

    expect($registrar->fresh()->hasDirectPermission($capability))->toBeTrue()
        ->and($authorizer->decideFresh($registrar, $capability, ['institution_id' => $institutionId])->allowed)->toBeTrue();

    $staleDirectPrincipal = $registrar->fresh()->load(['roles', 'permissions', 'staffProfile']);
    $registrar->revokePermissionTo($capability);
    expect($authorizer->decide($staleDirectPrincipal, $capability, ['institution_id' => $institutionId])->allowed)->toBeFalse();
    $role = Role::findByName('registrar_admin', 'web');
    $permission = Permission::findByName($capability, 'web');
    $role->givePermissionTo($permission);
    app(RevokeInstitutionalSetupDelegation::class)->handle($admin, $registrar, 'No delegation remains.');

    expect($registrar->fresh()->hasDirectPermission($capability))->toBeFalse()
        ->and($authorizer->decideFresh($registrar, $capability, ['institution_id' => $institutionId])->allowed)->toBeTrue();
});

test('catalog authorization rejects deactivated principals despite an active delegation', function (): void {
    seedE2Foundation();
    $admin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $institutionId = (int) $registrar->staffProfile->institution_id;

    app(GrantInstitutionalSetupDelegation::class)->handle(
        $admin,
        $registrar,
        'Inactive principal denial.',
        scopes: ['education_catalogs'],
    );
    $registrar->staffProfile()->update(['deactivated_at' => now()]);

    expect(InstitutionalSetupDelegation::query()->where('recipient_id', $registrar->id)->whereNull('revoked_at')->exists())->toBeTrue()
        ->and(app(CapabilityAuthorizer::class)->decideFresh(
            $registrar,
            CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE,
            ['institution_id' => $institutionId],
        )->allowed)->toBeFalse();
});

test('catalog delegation rejects an academic cycle owned by another institution', function (): void {
    seedE2Foundation();
    $admin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $foreignInstitution = Institution::query()->create([
        'name' => 'Foreign Cycle Institution',
        'code' => 'FOREIGN-CYCLE',
    ]);
    $cycle = AcademicCycle::query()->where('institution_id', $registrar->staffProfile->institution_id)->firstOrFail();
    $cycle->forceFill(['institution_id' => $foreignInstitution->getKey()])->save();

    expect(fn () => app(GrantInstitutionalSetupDelegation::class)->handle(
        $admin,
        $registrar,
        'Cross-institution cycle denial.',
        academicCycleId: (int) $cycle->getKey(),
        scopes: ['education_catalogs'],
    ))->toThrow(RuntimeException::class, 'setup_delegate_cycle_invalid')
        ->and(InstitutionalSetupDelegation::query()->where('recipient_id', $registrar->id)->whereNull('revoked_at')->exists())->toBeFalse();
});

test('catalog delegation commands reject a foreign provenance row without mutating it', function (): void {
    seedE2Foundation();
    $admin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $foreign = Institution::query()->create(['code' => 'FOREIGN-DELEGATION', 'name' => 'Foreign Provenance Institution']);
    $delegation = InstitutionalSetupDelegation::query()->create([
        'institution_id' => $foreign->id,
        'actor_id' => $admin->id,
        'recipient_id' => $registrar->id,
        'scopes' => ['education_catalogs'],
        'reason' => 'Synthetic malformed provenance fixture.',
        'granted_at' => now(),
    ]);

    expect(fn () => app(GrantInstitutionalSetupDelegation::class)->handle($admin, $registrar, scopes: ['education_catalogs']))
        ->toThrow(RuntimeException::class, 'setup_delegation_institution_conflict');
    expect(fn () => app(RevokeInstitutionalSetupDelegation::class)->handle($admin, $registrar))
        ->toThrow(RuntimeException::class, 'setup_delegation_institution_conflict');
    expect($delegation->fresh()->revoked_at)->toBeNull()
        ->and(app(CapabilityAuthorizer::class)->decideFresh($registrar, CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE)->allowed)->toBeFalse();
});

test('stored catalog cycle attribution must be same-institution but need not be active', function (): void {
    seedE2Foundation();
    $admin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $institutionId = (int) $registrar->staffProfile->institution_id;
    $foreign = Institution::query()->create(['code' => 'FOREIGN-CATALOG-CYCLE', 'name' => 'Foreign Catalog Cycle']);
    $cycle = AcademicCycle::query()->where('institution_id', $institutionId)->firstOrFail();
    $cycle->forceFill(['institution_id' => $foreign->id])->save();
    $delegation = InstitutionalSetupDelegation::query()->create([
        'institution_id' => $institutionId,
        'actor_id' => $admin->id,
        'recipient_id' => $registrar->id,
        'academic_cycle_id' => $cycle->id,
        'scopes' => ['education_catalogs'],
        'reason' => 'Synthetic cycle provenance fixture.',
        'granted_at' => now(),
    ]);
    $authorizer = app(CapabilityAuthorizer::class);
    $eligibility = app(EligibleSetupRecipients::class);
    expect($authorizer->decide($registrar, CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE)->allowed)->toBeFalse()
        ->and($eligibility->delegatedScopes($registrar))->toBe([]);
    expect(fn () => app(GrantInstitutionalSetupDelegation::class)->handle($admin, $registrar, scopes: ['education_catalogs']))
        ->toThrow(RuntimeException::class, 'setup_delegate_cycle_invalid');
    $registrar->givePermissionTo(CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE);
    expect($authorizer->decide($registrar, CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE)->allowed)->toBeTrue()
        ->and($eligibility->delegatedScopes($registrar))->toBe([]);
    $registrar->revokePermissionTo(CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE);
    $cycle->forceFill(['institution_id' => $institutionId, 'is_active' => false])->save();
    expect($authorizer->decide($registrar, CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE)->allowed)->toBeTrue()
        ->and($eligibility->delegatedScopes($registrar))->toBe(['education_catalogs'])
        ->and($delegation->fresh()->revoked_at)->toBeNull();
});
