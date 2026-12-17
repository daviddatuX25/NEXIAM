<?php

namespace App\Staffing\Actions;

use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\User;
use App\Staffing\Support\EligibleTaRecipients;
use App\Staffing\Support\StaffAuthorityFence;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;

class GrantTestAdministratorCapabilities
{
    public function __construct(
        private readonly CapabilityAuthorizer $authorizer,
        private readonly EligibleTaRecipients $eligible,
        private readonly RecordAuditEvent $recordAuditEvent,
        private readonly StaffAuthorityFence $authorityFence,
    ) {}

    public function handle(User $actor, User $target): User
    {
        if (! $this->authorizer->allows($actor, CapabilityCatalog::GUIDANCE_TA_DELEGATE)) {
            throw new RuntimeException('ta_delegate_denied');
        }

        if ($actor->id === $target->id) {
            throw new RuntimeException('ta_delegate_self_denied');
        }

        if (! $this->eligible->isEligible($target) || ! $this->eligible->canDelegate($actor, $target)) {
            throw new RuntimeException('ta_recipient_ineligible');
        }

        return DB::transaction(function () use ($actor, $target): User {
            $fenced = $this->authorityFence->lock($actor, [$target]);
            $freshActor = $fenced['actor'];
            $freshTarget = $fenced['targets'][0];
            $institutionId = $fenced['institution_id'];

            if ($freshActor->id === $freshTarget->id) {
                throw new RuntimeException('ta_delegate_self_denied');
            }
            if (! $this->authorizer->decideFresh(
                $freshActor,
                CapabilityCatalog::GUIDANCE_TA_DELEGATE,
                ['institution_id' => $institutionId],
            )->allowed) {
                throw new RuntimeException('ta_delegate_denied');
            }
            if (! $this->eligible->isEligible($freshTarget) || ! $this->eligible->canDelegate($freshActor, $freshTarget)) {
                throw new RuntimeException('ta_recipient_ineligible');
            }
            if ($this->eligible->hasDelegatedTa($freshTarget)) {
                return $freshTarget;
            }

            $isExistingFullDesignation = $this->eligible->hasLegacyDelegatedTa($freshTarget);
            $allCaps = CapabilityCatalog::delegatedTestAdministratorCapabilities();
            $existingDirect = $freshTarget->getDirectPermissions()->pluck('name')->all();
            $caps = $isExistingFullDesignation
                ? array_values(array_diff($allCaps, $existingDirect))
                : $allCaps;
            $freshTarget->givePermissionTo($allCaps);
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $this->recordAuditEvent->handle($isExistingFullDesignation ? 'staff.ta_governance_capabilities_backfilled' : 'staff.ta_capabilities_granted', [
                'user_id' => $freshTarget->id,
                'capabilities' => $caps,
                'existing_full_ta_designation' => $isExistingFullDesignation,
            ], (string) $freshActor->id);

            return $freshTarget->fresh(['roles', 'permissions', 'staffProfile']) ?? $freshTarget;
        });
    }
}
