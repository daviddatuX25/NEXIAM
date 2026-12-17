<?php

namespace App\Staffing\Actions;

use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\User;
use App\Staffing\Support\EligibleSetupRecipients;
use App\Staffing\Support\StaffAuthorityFence;
use App\Staffing\Support\StaffRoleCeiling;
use App\Staffing\Support\StaffTargetManagementScope;
use App\Staffing\Support\UsableHrAdministratorPool;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RevokeStaffRole
{
    public function __construct(
        private readonly StaffRoleCeiling $ceiling,
        private readonly CapabilityAuthorizer $authorizer,
        private readonly StaffTargetManagementScope $targetScope,
        private readonly UsableHrAdministratorPool $hrAdministratorPool,
        private readonly StaffAuthorityFence $authorityFence,
        private readonly EligibleSetupRecipients $eligibleRecipients,
        private readonly RevokeInstitutionalSetupDelegation $revokeSetupDelegation,
        private readonly RecordAuditEvent $recordAuditEvent,
    ) {}

    public function handle(User $actor, User $target, string $role): User
    {
        if (! $this->ceiling->canManagePersonnel($actor)) {
            throw new RuntimeException('Actor cannot manage personnel.');
        }

        if ($target->id === $actor->id && $role === 'hr_administrator') {
            throw new RuntimeException('Cannot revoke your own HR role helper.');
        }

        if ($target->staffProfile === null) {
            throw new RuntimeException('Target is not a staff account.');
        }

        if (! $this->ceiling->canManageUser($actor, $target)) {
            throw new RuntimeException('Cannot revoke roles from staff of equal/higher rank or outside actor office.');
        }

        return DB::transaction(function () use ($actor, $target, $role): User {
            $fence = $this->authorityFence->lock($actor, [$target]);
            $freshActor = $fence['actor'];
            $roleTarget = $fence['targets'][0];
            $institutionId = $fence['institution_id'];

            if (! $this->ceiling->canManagePersonnel($freshActor)) {
                throw new RuntimeException('Actor cannot manage personnel.');
            }
            if ($roleTarget->id === $freshActor->id && $role === 'hr_administrator') {
                throw new RuntimeException('Cannot revoke your own HR role helper.');
            }
            if (! $this->ceiling->canManageUser($freshActor, $roleTarget)) {
                throw new RuntimeException('Cannot revoke roles from staff of equal/higher rank or outside actor office.');
            }
            $this->ceiling->assertRolesAllowed($freshActor, [$role]);

            if ($role === 'hr_administrator') {
                if (! $this->authorizer->decideFresh($freshActor, CapabilityCatalog::HR_STAFF_MANAGE, [
                    'institution_id' => $institutionId,
                ])->allowed) {
                    throw new RuntimeException('Actor HR authority has been revoked.');
                }
                if (! $this->targetScope->allows($freshActor, $roleTarget)) {
                    throw new RuntimeException('Cannot revoke roles from staff of equal/higher rank or outside actor office.');
                }
                $profile = $roleTarget->staffProfile;
                if ($profile->isActive()
                    && $roleTarget->hasRole('hr_administrator')
                    && ! $this->hrAdministratorPool->hasUsableAdministratorRemaining($institutionId, [(int) $roleTarget->id])) {
                    throw new RuntimeException('Cannot revoke the last usable HR administrator from the institution.');
                }
            }

            $wasAssigned = $roleTarget->hasRole($role);
            $roleTarget->removeRole($role);
            if ($roleTarget->roles()->count() < 1) {
                throw new RuntimeException('Staff must retain at least one role helper.');
            }
            $roleTarget = $roleTarget->fresh(['roles', 'permissions', 'staffProfile']) ?? $roleTarget;
            if ($wasAssigned && ! $this->eligibleRecipients->isEligible($roleTarget, $institutionId)) {
                $this->revokeSetupDelegation->revokeForLifecycleChange(
                    $roleTarget,
                    $freshActor,
                    'Staff role or office assignment changed.',
                );
            }
            $this->recordAuditEvent->handle('hr.staff.role_revoked', [
                'user_id' => $roleTarget->id,
                'role' => $role,
                'capability_ref' => CapabilityCatalog::HR_STAFF_MANAGE,
            ], (string) $freshActor->id);
            return $roleTarget->fresh(['roles']);
        });

    }
}
