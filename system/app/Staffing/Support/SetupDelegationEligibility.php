<?php

declare(strict_types=1);

namespace App\Staffing\Support;

use App\Models\StaffProfile;
use App\Models\User;

/** Eligibility rules shared without injecting CapabilityAuthorizer back into itself. */
final class SetupDelegationEligibility
{
    public const ROLE_HELPERS = ['registrar_admin', 'registrar_clerk', 'guidance_counselor', 'guidance_clerk'];

    public const SCOPES = ['cycles', 'rooms', 'programs', 'education_catalogs'];

    public static function allows(User $user, ?int $institutionId, bool $requireEligibleRole = true): bool
    {
        $profile = $user->staffProfile;
        if ($profile === null
            || $profile->status !== StaffProfile::STATUS_ACTIVE
            || $profile->deactivated_at !== null
            || $profile->institution_id === null
            || (int) $profile->institution_id < 1
            || ($institutionId !== null && (int) $profile->institution_id !== $institutionId)) {
            return false;
        }

        if ($requireEligibleRole) {
            return in_array($profile->office, ['registrar', 'guidance'], true)
                && ! $user->hasAnyRole(['institutional_admin', 'hr_administrator'])
                && $user->hasAnyRole(self::ROLE_HELPERS);
        }

        return true;
    }
}
