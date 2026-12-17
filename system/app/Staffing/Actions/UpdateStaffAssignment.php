<?php

declare(strict_types=1);

namespace App\Staffing\Actions;

use App\Auth\Actions\InvalidateStaffAuthentication;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Auth\StaffAuthenticationState;
use App\Models\Auth\StaffProviderIdentity;
use App\Models\Foundation\Institution;
use App\Models\ResultSheetSignatoryAssignment;
use App\Models\User;
use App\ResultSheet\Enums\ResultSheetSignatoryPosition;
use App\Staffing\Data\StaffIdentityData;
use App\Staffing\Support\EligibleSetupRecipients;
use App\Staffing\Support\StaffAuthorityFence;
use App\Staffing\Support\StaffRoleCeiling;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class UpdateStaffAssignment
{
    public function __construct(
        private readonly StaffRoleCeiling $ceiling,
        private readonly StaffAuthorityFence $authorityFence,
        private readonly EligibleSetupRecipients $eligibleRecipients,
        private readonly RevokeInstitutionalSetupDelegation $revokeSetupDelegation,
        private readonly RecordAuditEvent $recordAuditEvent,
        private readonly InvalidateStaffAuthentication $invalidateStaffAuthentication,
    ) {}

    /**
     * @param  list<string>|null  $programCodes
     */
    public function handle(
        User $actor,
        User $target,
        ?StaffIdentityData $identity = null,
        ?string $email = null,
        string $office = '',
        ?array $programCodes = null,
        ?string $activeCycleCode = null,
        ?array $signatoryRoles = null,
        ?string $expectedSignatoryAssignments = null,
        ?string $credentials = null,
        bool $credentialsProvided = false,
    ): User {
        if (! $this->ceiling->canManagePersonnel($actor)) {
            throw new RuntimeException('Actor cannot manage personnel.');
        }

        if (! $this->ceiling->canManageUser($actor, $target)) {
            throw new RuntimeException('Cannot update staff of equal/higher rank or outside actor office.');
        }

        $result = DB::transaction(function () use ($actor, $target, $identity, $email, $office, $programCodes, $activeCycleCode, $signatoryRoles, $expectedSignatoryAssignments, $credentials, $credentialsProvided): array {
            $fence = $this->authorityFence->lock($actor, [$target]);
            $lockedActor = $fence['actor'];
            $lockedTarget = $fence['targets'][0];
            $institutionId = $fence['institution_id'];
            $profile = $lockedTarget->staffProfile;
            $wasSetupEligible = $this->eligibleRecipients->isEligible($lockedTarget, $institutionId);
            $state = StaffAuthenticationState::query()->where('user_id', $lockedTarget->id)->lockForUpdate()->first();

            if ($state === null || $profile === null) {
                throw new RuntimeException('Target staff authentication state is missing.');
            }
            if (! $lockedActor->staffProfile?->isActive()
                || (int) $lockedActor->staffProfile->institution_id !== $institutionId
                || ! $this->ceiling->canManagePersonnel($lockedActor)
                || ! $this->ceiling->canManageUser($lockedActor, $lockedTarget)) {
                throw new RuntimeException('Current same-institution personnel authority is required.');
            }

            $emailChanged = $email !== null && $lockedTarget->email !== $email;
            $sessionVersion = session('auth.session_version');
            $isCurrentTargetSession = (string) Auth::id() === (string) $lockedTarget->id
                && session('auth.surface') === 'staff'
                && $sessionVersion !== null
                && (int) $sessionVersion === (int) $state->session_version;

            if (
                (string) $actor->id === (string) $lockedTarget->id
                && (string) Auth::id() === (string) $lockedTarget->id
                && ! $isCurrentTargetSession
            ) {
                throw new RuntimeException('The current staff session is stale.');
            }

            if ($credentialsProvided && ! $this->ceiling->isFullHr($lockedActor)) {
                throw new RuntimeException('Only HR may set or clear professional credentials.');
            }
            if ($identity !== null) {
                $profile->forceFill($identity->nameAttributes())->save();
                $lockedTarget->name = $identity->fullName();
            }
            if ($credentialsProvided) {
                $profile->forceFill([
                    'credentials' => $credentials === null || trim($credentials) === '' ? null : trim($credentials),
                ])->save();
            }
            if ($email !== null) {
                $lockedTarget->email = $email;
            }
            $lockedTarget->save();

            $effectiveOffice = $this->ceiling->isFullHr($lockedActor) ? $office : $profile->office;
            $effectiveProgramCodes = $effectiveOffice === 'program'
                ? ($programCodes ?? $profile->program_codes ?? [])
                : [];
            $departmentId = $effectiveOffice === 'program' ? $profile->department_id : null;

            $profile->update([
                'office' => $effectiveOffice,
                'department_id' => $departmentId,
                'program_codes' => $effectiveProgramCodes,
                'active_cycle_code' => $activeCycleCode ?? $profile->active_cycle_code,
            ]);
            $signatoryChanges = null;
            if ($signatoryRoles !== null) {
                if (! $this->ceiling->isFullHr($lockedActor)) {
                    throw new RuntimeException('Only HR may manage result-sheet signatories.');
                }
                $institutionId = (int) $profile->institution_id;
                if ($institutionId !== (int) $lockedActor->staffProfile->institution_id) {
                    throw new RuntimeException('Signatory positions are scoped to the actor institution.');
                }
                $assignments = ResultSheetSignatoryAssignment::query()->where('institution_id', $institutionId)
                    ->orderBy('role_key')
                    ->lockForUpdate()
                    ->get();
                $owners = array_fill_keys(ResultSheetSignatoryPosition::values(), null);
                foreach ($assignments as $assignment) {
                    $owners[$assignment->role_key->value] = (int) $assignment->user_id;
                }
                $currentVersion = hash('sha256', json_encode($owners, JSON_THROW_ON_ERROR));
                if ($expectedSignatoryAssignments === null || ! hash_equals($currentVersion, $expectedSignatoryAssignments)) {
                    throw ValidationException::withMessages([
                        'signatory_assignment_version' => 'Signatory ownership changed. Review the current assignments and try again.',
                    ]);
                }
                $selectedRoles = array_values(array_unique($signatoryRoles));
                if (array_diff($selectedRoles, ResultSheetSignatoryPosition::values()) !== []) {
                    throw ValidationException::withMessages(['signatory_positions' => 'Choose supported signatory positions.']);
                }
                if ($selectedRoles !== []
                    && (! $profile->isActive() || trim((string) $profile->first_name) === '' || trim((string) $profile->last_name) === '')) {
                    throw ValidationException::withMessages(['signatory_positions' => 'Only active staff with a structured first and last name may be signatories.']);
                }
                $beforeOwners = $owners;
                foreach ($owners as $roleKey => $ownerId) {
                    if ($ownerId === (int) $lockedTarget->id && ! in_array($roleKey, $selectedRoles, true)) {
                        ResultSheetSignatoryAssignment::query()
                            ->where('institution_id', $institutionId)
                            ->where('role_key', $roleKey)
                            ->where('user_id', $lockedTarget->id)
                            ->delete();
                        $owners[$roleKey] = null;
                    }
                }
                foreach ($selectedRoles as $roleKey) {
                    ResultSheetSignatoryAssignment::query()->updateOrCreate(
                        ['institution_id' => $institutionId, 'role_key' => $roleKey],
                        ['user_id' => $lockedTarget->id],
                    );
                    $owners[$roleKey] = (int) $lockedTarget->id;
                }
                $signatoryChanges = ['before' => $beforeOwners, 'after' => $owners];
            }
            $freshTarget = $lockedTarget->fresh(['roles', 'permissions', 'staffProfile']) ?? $lockedTarget;
            if ($wasSetupEligible && ! $this->eligibleRecipients->isEligible($freshTarget, $institutionId)) {
                $this->revokeSetupDelegation->revokeForLifecycleChange(
                    $freshTarget,
                    $lockedActor,
                    'Staff role or office assignment changed.',
                );
            }

            if ($emailChanged) {
                StaffProviderIdentity::query()
                    ->where('user_id', $lockedTarget->id)
                    ->whereNull('revoked_at')
                    ->update(['revoked_at' => now()]);
                $state = $this->invalidateStaffAuthentication->handle($lockedTarget, $state);
            }

            $this->recordAuditEvent->handle('hr.staff.updated', [
                'user_id' => $lockedTarget->id,
                'email' => $lockedTarget->email,
                'office' => $profile->fresh()->office,
                'signatory_assignments' => $signatoryChanges,
            ], (string) $lockedActor->id);

            return [
                'user' => $freshTarget->fresh(['staffProfile', 'roles', 'permissions']) ?? $freshTarget,
                'session_version' => $isCurrentTargetSession && $emailChanged
                    ? (int) $state->session_version
                    : null,
            ];
        });

        if ($result['session_version'] !== null) {
            session(['auth.session_version' => $result['session_version']]);
        }

        return $result['user'];
    }
}
