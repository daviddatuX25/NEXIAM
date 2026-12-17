<?php

declare(strict_types=1);

namespace App\Staffing\Support;

use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Authorization\CatalogDelegationResolver;
use App\Models\Staffing\InstitutionalSetupDelegation;
use App\Models\User;

final class EligibleSetupRecipients
{
    public const ELIGIBLE_ROLE_HELPERS = SetupDelegationEligibility::ROLE_HELPERS;

    public const SCOPE_CAPABILITIES = [
        'cycles' => CapabilityCatalog::SETUP_CYCLES_MANAGE,
        'rooms' => CapabilityCatalog::SETUP_ROOMS_MANAGE,
        'programs' => CapabilityCatalog::SETUP_PROGRAMS_MANAGE,
        'education_catalogs' => CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE,
    ];

    public function __construct(private readonly CapabilityAuthorizer $authorizer) {}

    /**
     * @return array<string, string>
     */
    public function scopeOptions(): array
    {
        return [
            'cycles' => 'Academic Calendar & Application Windows',
            'rooms' => 'Campus Venues & Exam Rooms',
            'programs' => 'Colleges, Departments & Degree Offerings',
            'education_catalogs' => 'Education Catalogs',
        ];
    }

    /**
     * @param  array<int, mixed>  $scopes
     * @return list<string>
     */
    public function normalizeScopes(array $scopes): array
    {
        $selected = [];
        foreach ($scopes as $scope) {
            if (! is_string($scope) || ! array_key_exists($scope, self::SCOPE_CAPABILITIES)) {
                throw new \RuntimeException('setup_delegate_scopes_invalid');
            }

            $selected[$scope] = true;
        }

        $normalized = array_values(array_filter(
            array_keys(self::SCOPE_CAPABILITIES),
            static fn (string $scope): bool => isset($selected[$scope]),
        ));

        if ($normalized === []) {
            throw new \RuntimeException('setup_delegate_scopes_required');
        }

        return $normalized;
    }

    /**
     * @param  array<int, mixed>  $scopes
     * @return list<string>
     */
    public function capabilitiesForScopes(array $scopes): array
    {
        return array_map(
            static fn (string $scope): string => self::SCOPE_CAPABILITIES[$scope],
            $this->normalizeScopes($scopes),
        );
    }

    /**
     * @return list<string>
     */
    public function delegatedScopes(User $user): array
    {
        $delegation = InstitutionalSetupDelegation::query()
            ->active()
            ->where('recipient_id', $user->id)
            ->first();

        if (! $delegation instanceof InstitutionalSetupDelegation || ! is_array($delegation->scopes)) {
            return [];
        }

        try {
            $scopes = $this->normalizeScopes($delegation->scopes);
            if (in_array('education_catalogs', $scopes, true)) {
                $principal = User::query()->with(['roles', 'permissions', 'staffProfile'])->find($user->getKey());
                $institutionId = (int) ($principal?->staffProfile?->institution_id ?? 0);
                if ($principal === null || ! app(CatalogDelegationResolver::class)->hasActiveDelegation($principal, $institutionId)) {
                    $scopes = array_values(array_diff($scopes, ['education_catalogs']));
                }
            }

            return $scopes;
        } catch (\RuntimeException) {
            return [];
        }
    }

    public function isEligible(User $candidate, ?int $institutionId = null): bool
    {
        $freshCandidate = User::query()
            ->with(['roles', 'staffProfile'])
            ->find($candidate->getKey());

        return $freshCandidate !== null
            && SetupDelegationEligibility::allows($freshCandidate, $institutionId);
    }

    public function canDelegate(User $actor, User $target): bool
    {
        $actorScope = $actor->actorScope();

        return $this->authorizer->allows($actor, CapabilityCatalog::SETUP_INSTITUTION_DELEGATE, ['institution_id' => $actorScope->institutionId])
            && $actor->id !== $target->id
            && $this->isEligible($target, $actorScope->institutionId);
    }

    public function hasDelegatedSetup(User $user): bool
    {
        return $this->delegatedScopes($user) !== [];
    }

    public function setupStatus(User $user): string
    {
        if ($user->hasRole('institutional_admin')) {
            return 'inherent';
        }

        if ($this->hasDelegatedSetup($user)) {
            return 'delegated';
        }

        return 'none';
    }
}
