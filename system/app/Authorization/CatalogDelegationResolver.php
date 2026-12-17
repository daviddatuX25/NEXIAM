<?php

declare(strict_types=1);

namespace App\Authorization;

use App\Models\Staffing\InstitutionalSetupDelegation;
use App\Models\User;
use App\Staffing\Support\SetupDelegationEligibility;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

final class CatalogDelegationResolver
{
    /**
     * The authorizer supplies a freshly loaded principal and applies the full
     * requested scope constraints after this source resolution.
     *
     * @param  array<string, mixed>  $scope
     */
    public function allows(User $principal, string $capability, array $scope): bool
    {
        if ($capability !== CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE) {
            return false;
        }

        if (! SetupDelegationEligibility::allows($principal, null, false)) {
            return false;
        }
        $institutionId = (int) $principal->staffProfile->institution_id;
        if (! array_key_exists('institution_id', $scope)
            || $scope['institution_id'] === null
            || (int) $scope['institution_id'] !== $institutionId) {
            return false;
        }

        try {
            if ($principal->hasPermissionTo($capability)) {
                return true;
            }
        } catch (PermissionDoesNotExist) {
            // A non-existent grant row does not confer an effective capability.
        }

        return $this->hasActiveDelegation($principal, $institutionId);
    }

    public function hasActiveDelegation(User $principal, int $institutionId): bool
    {
        if (! SetupDelegationEligibility::allows($principal, $institutionId)) {
            return false;
        }

        return InstitutionalSetupDelegation::query()
            ->active()
            ->where('recipient_id', $principal->getKey())
            ->where('institution_id', $institutionId)
            ->where(static function (Builder $query) use ($institutionId): void {
                $query->whereNull('academic_cycle_id')
                    ->orWhereHas('academicCycle', static fn (Builder $cycle): Builder => $cycle->where('institution_id', $institutionId));
            })
            ->get()
            ->contains(static function (InstitutionalSetupDelegation $delegation): bool {
                $scopes = $delegation->scopes;

                if (! is_array($scopes) || ! in_array('education_catalogs', $scopes, true)) {
                    return false;
                }

                foreach ($scopes as $delegatedScope) {
                    if (! is_string($delegatedScope)
                        || ! in_array($delegatedScope, SetupDelegationEligibility::SCOPES, true)) {
                        return false;
                    }
                }

                return true;
            });
    }
}
