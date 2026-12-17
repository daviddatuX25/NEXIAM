<?php

declare(strict_types=1);

namespace App\Staffing\Actions;

use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Staffing\InstitutionalSetupDelegation;
use App\Models\User;
use App\Staffing\Support\EligibleSetupRecipients;
use App\Staffing\Support\StaffAuthorityFence;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;

class RevokeInstitutionalSetupDelegation
{
    public function __construct(
        private readonly CapabilityAuthorizer $authorizer,
        private readonly RecordAuditEvent $recordAuditEvent,
        private readonly StaffAuthorityFence $authorityFence,
    ) {}

    public function handle(User $actor, User $target, string $reason = 'Institutional setup delegation revoked.'): User
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new RuntimeException('setup_revoke_reason_required');
        }

        if ($actor->id === $target->id) {
            throw new RuntimeException('setup_delegate_self_denied');
        }

        return DB::transaction(function () use ($actor, $target, $reason): User {
            $fence = $this->authorityFence->lock($actor, [$target]);
            $freshActor = $fence['actor'];
            $freshTarget = $fence['targets'][0];
            $institutionId = $fence['institution_id'];
            if ($freshActor->id === $freshTarget->id) {
                throw new RuntimeException('setup_delegate_self_denied');
            }
            if (! $this->authorizer->decideFresh(
                $freshActor,
                CapabilityCatalog::SETUP_INSTITUTION_DELEGATE,
                ['institution_id' => $institutionId],
            )->allowed) {
                throw new RuntimeException('setup_delegate_denied');
            }
            $this->revokeLocked($freshTarget, $freshActor, $reason, 'staff.setup_delegation_revoked');
            return $freshTarget->fresh(['roles', 'permissions', 'staffProfile']) ?? $freshTarget;
        });
    }

    public function revokeForLifecycleChange(User $target, User $actor, string $systemReason): void
    {
        DB::transaction(function () use ($target, $actor, $systemReason): void {
            $fence = $this->authorityFence->lock($actor, [$target]);
            $this->revokeLocked(
                $fence['targets'][0],
                $fence['actor'],
                $systemReason,
                'staff.setup_delegation_revoked_lifecycle',
            );
        });
    }

    private function revokeLocked(User $freshTarget, User $actor, string $reason, string $auditEvent): void
    {
        $institutionId = (int) $freshTarget->staffProfile->institution_id;
        if (InstitutionalSetupDelegation::query()
            ->where('recipient_id', $freshTarget->id)
            ->whereNull('revoked_at')
            ->where('institution_id', '!=', $institutionId)
            ->exists()) {
            throw new RuntimeException('setup_delegation_institution_conflict');
        }
        $activeDelegations = InstitutionalSetupDelegation::query()
            ->where('recipient_id', $freshTarget->id)
            ->where('institution_id', $institutionId)
            ->whereNull('revoked_at')
            ->lockForUpdate()
            ->get();
        if ($activeDelegations->isEmpty()) {
            return;
        }

        $delegatedScopes = $activeDelegations
            ->flatMap(fn (InstitutionalSetupDelegation $delegation): array => $delegation->scopes ?? ['cycles', 'rooms', 'programs'])
            ->unique()
            ->values()
            ->all();
        $delegatedCapabilities = [];
        foreach (EligibleSetupRecipients::SCOPE_CAPABILITIES as $scope => $capability) {
            if (in_array($scope, $delegatedScopes, true)) {
                $delegatedCapabilities[] = $capability;
            }
        }
        if (in_array('cycles', $delegatedScopes, true)
            && in_array('rooms', $delegatedScopes, true)
            && in_array('programs', $delegatedScopes, true)) {
            $delegatedCapabilities[] = CapabilityCatalog::SETUP_INSTITUTION_MANAGE;
        }
        $materializedCapabilities = array_values(array_diff(
            $delegatedCapabilities,
            [CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE],
        ));
        foreach ($activeDelegations as $delegation) {
            $delegation->forceFill([
                'revoked_at' => now(),
                'revoked_by_id' => $actor->id,
                'revocation_reason' => $reason,
            ])->save();
        }
        if (! $freshTarget->hasRole('institutional_admin') && $materializedCapabilities !== []) {
            $freshTarget->revokePermissionTo($materializedCapabilities);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->recordAuditEvent->handle($auditEvent, [
            'user_id' => $freshTarget->id,
            'institution_id' => $freshTarget->staffProfile?->institution_id,
            'delegation_ids' => $activeDelegations->modelKeys(),
            'scopes' => $activeDelegations->flatMap(fn (InstitutionalSetupDelegation $delegation): array => $delegation->scopes ?? [])
                ->unique()
                ->values()
                ->all(),
            'effective_capabilities' => $delegatedCapabilities,
            'materialized_capabilities' => $materializedCapabilities,
        ], (string) $actor->id);
    }
}
