<?php

declare(strict_types=1);

namespace App\Staffing\Actions;

use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Foundation\AcademicCycle;
use App\Models\Staffing\InstitutionalSetupDelegation;
use App\Models\User;
use App\Staffing\Support\EligibleSetupRecipients;
use App\Staffing\Support\StaffAuthorityFence;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;

class GrantInstitutionalSetupDelegation
{
    public function __construct(
        private readonly CapabilityAuthorizer $authorizer,
        private readonly EligibleSetupRecipients $eligible,
        private readonly RecordAuditEvent $recordAuditEvent,
        private readonly StaffAuthorityFence $authorityFence,
    ) {}

    public function handle(
        User $actor,
        User $target,
        string $reason = 'Institutional setup delegation granted.',
        ?int $academicCycleId = null,
        array $scopes = ['cycles', 'rooms', 'programs'],
    ): InstitutionalSetupDelegation {
        $reason = trim($reason);
        if ($reason === '') {
            throw new RuntimeException('setup_delegate_reason_required');
        }

        $normalizedScopes = $this->eligible->normalizeScopes($scopes);
        $capabilities = $this->eligible->capabilitiesForScopes($normalizedScopes);
        if (array_diff(['cycles', 'rooms', 'programs'], $normalizedScopes) === []) {
            $capabilities[] = CapabilityCatalog::SETUP_INSTITUTION_MANAGE;
        }

        if ($actor->id === $target->id) {
            throw new RuntimeException('setup_delegate_self_denied');
        }

        return DB::transaction(function () use ($actor, $target, $reason, $academicCycleId, $normalizedScopes, $capabilities): InstitutionalSetupDelegation {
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
            if (! $this->eligible->isEligible($freshTarget, $institutionId)) {
                throw new RuntimeException('setup_recipient_ineligible');
            }
            if ($academicCycleId !== null && ! AcademicCycle::query()
                ->whereKey($academicCycleId)
                ->where('institution_id', $institutionId)
                ->exists()) {
                throw new RuntimeException('setup_delegate_cycle_invalid');
            }
            if (InstitutionalSetupDelegation::query()
                ->where('recipient_id', $freshTarget->id)
                ->whereNull('revoked_at')
                ->where('institution_id', '!=', $institutionId)
                ->exists()) {
                throw new RuntimeException('setup_delegation_institution_conflict');
            }

            $existing = InstitutionalSetupDelegation::query()
                ->where('recipient_id', $freshTarget->id)
                ->where('institution_id', $institutionId)
                ->whereNull('revoked_at')
                ->lockForUpdate()
                ->first();
            if ($existing?->academic_cycle_id !== null && ! AcademicCycle::query()
                ->whereKey($existing->academic_cycle_id)
                ->where('institution_id', $institutionId)
                ->exists()) {
                throw new RuntimeException('setup_delegate_cycle_invalid');
            }

            $existingScopes = $existing === null
                ? []
                : (is_array($existing->scopes)
                    ? $this->eligible->normalizeScopes($existing->scopes)
                    : ['cycles', 'rooms', 'programs']);
            $previousCapabilities = $existing === null
                ? []
                : $this->eligible->capabilitiesForScopes($existingScopes);
            if (array_diff(['cycles', 'rooms', 'programs'], $existingScopes) === []) {
                $previousCapabilities[] = CapabilityCatalog::SETUP_INSTITUTION_MANAGE;
            }
            $materializedCapabilities = array_values(array_diff(
                $capabilities,
                [CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE],
            ));
            $deselectedCapabilities = array_values(array_diff(
                $previousCapabilities,
                $capabilities,
                [CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE],
            ));

            if ($existing !== null && $existingScopes === $normalizedScopes) {
                if ($existing->getRawOriginal('scopes') === null) {
                    $existing->forceFill(['scopes' => $existingScopes])->save();
                }
                if ($deselectedCapabilities !== []) {
                    $freshTarget->revokePermissionTo($deselectedCapabilities);
                }
                if ($materializedCapabilities !== []) {
                    $freshTarget->givePermissionTo($materializedCapabilities);
                }
                app(PermissionRegistrar::class)->forgetCachedPermissions();
                return $existing;
            }

            if ($existing !== null) {
                $existing->forceFill([
                    'revoked_at' => now(),
                    'revoked_by_id' => $freshActor->id,
                    'revocation_reason' => 'Setup delegation replaced with a different scope set.',
                ])->save();
            }
            if ($deselectedCapabilities !== []) {
                $freshTarget->revokePermissionTo($deselectedCapabilities);
            }
            if ($materializedCapabilities !== []) {
                $freshTarget->givePermissionTo($materializedCapabilities);
            }
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $delegation = InstitutionalSetupDelegation::query()->create([
                'institution_id' => $institutionId,
                'actor_id' => $freshActor->id,
                'recipient_id' => $freshTarget->id,
                'academic_cycle_id' => $academicCycleId,
                'scopes' => $normalizedScopes,
                'reason' => $reason,
                'granted_at' => now(),
            ]);

            $this->recordAuditEvent->handle('staff.setup_delegation_granted', [
                'user_id' => $freshTarget->id,
                'institution_id' => $institutionId,
                'delegation_id' => $delegation->id,
                'previous_scopes' => $existingScopes,
                'replaced_delegation_id' => $existing?->id,
                'scopes' => $normalizedScopes,
                'effective_capabilities' => $capabilities,
                'materialized_capabilities' => $materializedCapabilities,
                'reason' => $reason,
            ], (string) $freshActor->id);

            return $delegation;
        });
    }
}
