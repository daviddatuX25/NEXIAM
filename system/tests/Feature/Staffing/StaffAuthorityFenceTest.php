<?php

declare(strict_types=1);

use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\StaffProfile;
use App\Models\User;
use App\Staffing\Actions\ActivateStaffAccount;
use App\Staffing\Actions\AssignStaffRole;
use App\Staffing\Actions\CreateStaffAccount;
use App\Staffing\Actions\DeactivateStaffAccount;
use App\Staffing\Actions\GrantInstitutionalSetupDelegation;
use App\Staffing\Actions\RevokeStaffRole;
use App\Staffing\Actions\SyncStaffRoles;
use App\Staffing\Actions\UpdateStaffAssignment;
use App\Staffing\Data\StaffIdentityData;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;

test('role promotion revokes catalog delegation, preserves independent grants, and never resurrects it', function (): void {
    seedE2Foundation();

    $delegate = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $hr = User::query()->where('email', 'hr.admin@nexiam.test')->firstOrFail();
    $recipient = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $institutionId = (int) $recipient->staffProfile->institution_id;

    $recipient->givePermissionTo(CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE);
    $delegation = app(GrantInstitutionalSetupDelegation::class)->handle(
        $delegate,
        $recipient,
        reason: 'Temporary education catalog coverage.',
        scopes: ['education_catalogs'],
    );

    expect(app(CapabilityAuthorizer::class)->decideFresh(
        $recipient,
        CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE,
        ['institution_id' => $institutionId],
    )->allowed)->toBeTrue();

    app(AssignStaffRole::class)->handle($hr, $recipient, 'institutional_admin');

    expect($delegation->fresh()->revoked_at)->not->toBeNull()
        ->and($recipient->fresh(['roles', 'permissions'])->hasDirectPermission(CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE))->toBeTrue();

    $recipient->revokePermissionTo(CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE);
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    app(SyncStaffRoles::class)->handle($hr, $recipient, ['guidance_counselor']);

    expect($recipient->fresh(['roles'])->hasRole('guidance_counselor'))->toBeTrue()
        ->and($delegation->fresh()->revoked_at)->not->toBeNull()
        ->and(app(CapabilityAuthorizer::class)->decideFresh(
            $recipient,
            CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE,
            ['institution_id' => $institutionId],
        )->allowed)->toBeFalse();
});

test('ordinary role revocation removes delegation when it removes the final eligible role', function (): void {
    seedE2Foundation();

    $delegate = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $hr = User::query()->where('email', 'hr.admin@nexiam.test')->firstOrFail();
    $recipient = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $recipient = app(SyncStaffRoles::class)->handle($hr, $recipient, [
        'guidance_counselor',
        'guidance_support_staff',
    ]);
    $delegation = app(GrantInstitutionalSetupDelegation::class)->handle(
        $delegate,
        $recipient,
        reason: 'Temporary education catalog coverage.',
        scopes: ['education_catalogs'],
    );

    app(RevokeStaffRole::class)->handle($hr, $recipient, 'guidance_counselor');

    expect($recipient->fresh(['roles'])->hasRole('guidance_support_staff'))->toBeTrue()
        ->and($delegation->fresh()->revoked_at)->not->toBeNull()
        ->and(app(CapabilityAuthorizer::class)->decideFresh(
            $recipient,
            CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE,
            ['institution_id' => (int) $recipient->staffProfile->institution_id],
        )->allowed)->toBeFalse();
});

test('office reassignment revokes an explicit catalog delegation', function (): void {
    seedE2Foundation();

    $delegate = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $hr = User::query()->where('email', 'hr.admin@nexiam.test')->firstOrFail();
    $recipient = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $delegation = app(GrantInstitutionalSetupDelegation::class)->handle(
        $delegate,
        $recipient,
        reason: 'Temporary education catalog coverage.',
        scopes: ['education_catalogs'],
    );

    app(UpdateStaffAssignment::class)->handle($hr, $recipient, office: 'admin');

    expect($recipient->fresh(['staffProfile'])->staffProfile->office)->toBe('admin')
        ->and($delegation->fresh()->revoked_at)->not->toBeNull()
        ->and(app(CapabilityAuthorizer::class)->decideFresh(
            $recipient,
            CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE,
            ['institution_id' => (int) $recipient->staffProfile->institution_id],
        )->allowed)->toBeFalse();
});

test('office transition and delegation revocation roll back together when audit fails', function (): void {
    seedE2Foundation();

    $delegate = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $hr = User::query()->where('email', 'hr.admin@nexiam.test')->firstOrFail();
    $recipient = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $delegation = app(GrantInstitutionalSetupDelegation::class)->handle(
        $delegate,
        $recipient,
        reason: 'Temporary education catalog coverage.',
        scopes: ['education_catalogs'],
    );

    $this->mock(RecordAuditEvent::class)
        ->shouldReceive('handle')
        ->once()
        ->andThrow(new RuntimeException('audit unavailable'));

    expect(fn () => app(UpdateStaffAssignment::class)->handle($hr, $recipient, office: 'admin'))
        ->toThrow(RuntimeException::class, 'audit unavailable');
    expect($recipient->fresh(['staffProfile'])->staffProfile->office)->toBe('guidance')
        ->and($delegation->fresh()->revoked_at)->toBeNull();
});

test('activation after deactivation cannot resurrect a revoked catalog delegation', function (): void {
    seedE2Foundation();

    $delegate = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $hr = User::query()->where('email', 'hr.admin@nexiam.test')->firstOrFail();
    $recipient = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $institutionId = (int) $recipient->staffProfile->institution_id;
    $delegation = app(GrantInstitutionalSetupDelegation::class)->handle(
        $delegate,
        $recipient,
        reason: 'Temporary education catalog coverage.',
        scopes: ['education_catalogs'],
    );

    app(DeactivateStaffAccount::class)->handle($hr, $recipient);
    app(ActivateStaffAccount::class)->handle($hr, $recipient);

    expect($recipient->fresh(['staffProfile'])->staffProfile->isActive())->toBeTrue()
        ->and($delegation->fresh()->revoked_at)->not->toBeNull()
        ->and(app(CapabilityAuthorizer::class)->decideFresh(
            $recipient,
            CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE,
            ['institution_id' => $institutionId],
        )->allowed)->toBeFalse();
});

test('role action denies a stale actor even when the supplied roles are preloaded', function (): void {
    seedE2Foundation();

    $hr = User::query()->where('email', 'hr.admin@nexiam.test')->firstOrFail();
    $recipient = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $staleActor = $hr->fresh(['roles', 'permissions', 'staffProfile']);
    $hr->removeRole('hr_administrator');
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    expect($staleActor->hasRole('hr_administrator'))->toBeTrue();
    expect(fn () => app(SyncStaffRoles::class)->handle($staleActor, $recipient, ['guidance_support_staff']))
        ->toThrow(RuntimeException::class, 'Actor cannot manage personnel.');
    expect($recipient->fresh(['roles'])->hasRole('guidance_counselor'))->toBeTrue();
});

test('role action denies a stale active profile after the actor is deactivated', function (): void {
    seedE2Foundation();

    $hr = User::query()->where('email', 'hr.admin@nexiam.test')->firstOrFail();
    $recipient = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $staleActor = $hr->fresh(['roles', 'permissions', 'staffProfile']);
    $hr->staffProfile()->update([
        'status' => StaffProfile::STATUS_INACTIVE,
        'deactivated_at' => now(),
    ]);

    expect($staleActor->staffProfile->isActive())->toBeTrue();
    expect(fn () => app(SyncStaffRoles::class)->handle($staleActor, $recipient, ['guidance_support_staff']))
        ->toThrow(AuthorizationException::class, 'Actor is no longer active in this institution.');
    expect($recipient->fresh(['roles'])->hasRole('guidance_counselor'))->toBeTrue();
});

test('role action rejects a foreign target before changing its role helpers', function (): void {
    seedE2Foundation();

    $hr = User::query()->where('email', 'hr.admin@nexiam.test')->firstOrFail();
    $institution = $hr->staffProfile->institution->replicate();
    $institution->code = 'STAFF-FENCE-'.Str::upper(Str::random(8));
    $institution->name = 'Foreign staff fence institution';
    $institution->save();
    $target = User::factory()->create();
    $target->assignRole('guidance_clerk');
    StaffProfile::query()->create([
        'user_id' => $target->id,
        'institution_id' => $institution->id,
        'office' => 'guidance',
        'status' => StaffProfile::STATUS_ACTIVE,
        'deactivated_at' => null,
    ]);

    expect(fn () => app(AssignStaffRole::class)->handle($hr, $target, 'guidance_counselor'))
        ->toThrow(AuthorizationException::class, 'Target is outside actor institution scope.');
    expect($target->fresh(['roles'])->hasRole('guidance_clerk'))->toBeTrue()
        ->and($target->fresh(['roles'])->hasRole('guidance_counselor'))->toBeFalse();
});

test('role assignment cannot bypass the personnel self-management boundary', function (): void {
    seedE2Foundation();

    $hr = User::query()->where('email', 'hr.admin@nexiam.test')->firstOrFail();

    expect(fn () => app(AssignStaffRole::class)->handle($hr, $hr, 'institutional_admin'))
        ->toThrow(RuntimeException::class, 'Cannot assign roles to staff of equal/higher rank or outside actor office.');
});

test('staff account creation rechecks preloaded actor authority after taking the institution fence', function (): void {
    seedE2Foundation();

    $staleActor = User::query()
        ->with(['roles', 'permissions', 'staffProfile'])
        ->where('email', 'hr.admin@nexiam.test')
        ->firstOrFail();
    $institutionId = (int) $staleActor->staffProfile->institution_id;
    $changedActor = User::query()->findOrFail($staleActor->getKey());
    $changedActor->removeRole('hr_administrator');
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    expect(app(CapabilityAuthorizer::class)->allows($staleActor, CapabilityCatalog::HR_STAFF_MANAGE))->toBeTrue()
        ->and(fn () => app(CreateStaffAccount::class)->handle(
            $staleActor,
            StaffIdentityData::fromArray(['first_name' => 'Fenced', 'last_name' => 'Recipient']),
            'fenced-recipient@example.test',
            ['registrar_clerk'],
            'registrar',
            $institutionId,
        ))->toThrow(RuntimeException::class, 'Current same-institution personnel authority is required.')
        ->and(User::query()->where('email', 'fenced-recipient@example.test')->exists())->toBeFalse();
});
