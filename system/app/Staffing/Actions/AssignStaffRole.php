<?php

namespace App\Staffing\Actions;

use App\Foundation\Actions\RecordAuditEvent;
use App\Models\User;
use App\Staffing\Support\EligibleSetupRecipients;
use App\Staffing\Support\StaffAuthorityFence;
use App\Staffing\Support\StaffRoleCeiling;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AssignStaffRole
{
    public function __construct(
        private readonly StaffRoleCeiling $ceiling,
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

        $this->ceiling->assertRolesAllowed($actor, [$role]);

        if ($target->staffProfile === null) {
            throw new RuntimeException('Target is not a staff account.');
        }

        if (! $this->ceiling->canManageUser($actor, $target)) {
            throw new RuntimeException('Cannot assign roles to staff of equal/higher rank or outside actor office.');
        }

        return DB::transaction(function () use ($actor, $target, $role): User {
            $fence = $this->authorityFence->lock($actor, [$target]);
            $freshActor = $fence['actor'];
            $freshTarget = $fence['targets'][0];
            $institutionId = $fence['institution_id'];

            if (! $this->ceiling->canManagePersonnel($freshActor)) {
                throw new RuntimeException('Actor cannot manage personnel.');
            }

            $this->ceiling->assertRolesAllowed($freshActor, [$role]);

            if (! $this->ceiling->canManageUser($freshActor, $freshTarget)) {
                throw new RuntimeException('Cannot assign roles to staff of equal/higher rank or outside actor office.');
            }

            $alreadyAssigned = $freshTarget->hasRole($role);
            $freshTarget->assignRole($role);

            if (! $alreadyAssigned) {
                $freshTarget = $freshTarget->fresh(['roles', 'permissions', 'staffProfile']) ?? $freshTarget;
                if (! $this->eligibleRecipients->isEligible($freshTarget, $institutionId)) {
                    $this->revokeSetupDelegation->revokeForLifecycleChange(
                        $freshTarget,
                        $freshActor,
                        'Staff role or office assignment changed.',
                    );
                }
            }

            $this->recordAuditEvent->handle('hr.staff.role_assigned', [
                'user_id' => $freshTarget->id,
                'role' => $role,
            ], (string) $freshActor->id);

            return $freshTarget->fresh(['roles']);
        });
    }
}
