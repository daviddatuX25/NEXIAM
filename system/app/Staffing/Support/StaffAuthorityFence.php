<?php

declare(strict_types=1);

namespace App\Staffing\Support;

use App\Models\Foundation\Institution;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use LogicException;

final class StaffAuthorityFence
{
    /**
     * @param  array<int, User>  $targets
     * @return array{actor: User, targets: array<int, User>, institution_id: int}
     */
    public function lock(User $actor, array $targets = []): array
    {
        return $this->fence($actor, $targets, false);
    }

    /** @return array{actor: User, targets: array<int, User>, institution_id: int} */
    public function lockForRead(User $actor): array
    {
        return $this->fence($actor, [], true);
    }

    /**
     * Shared read fences retain the same ordering and block authority mutations
     * without serializing independent protected projections.
     *
     * @param  array<int, User>  $targets
     * @return array{actor: User, targets: array<int, User>, institution_id: int}
     */
    private function fence(User $actor, array $targets, bool $shared): array
    {
        if (DB::transactionLevel() < 1) {
            throw new LogicException('Staff authority fencing requires an open database transaction.');
        }

        $actorId = (int) $actor->getKey();
        $targetIds = [];
        foreach ($targets as $target) {
            if (! $target instanceof User) {
                throw new LogicException('Staff authority fence targets must be user models.');
            }

            $targetIds[] = (int) $target->getKey();
        }
        $targetIds = array_values(array_unique($targetIds));

        $actorProfile = StaffProfile::query()->where('user_id', $actorId)->first();
        if (! $this->isActive($actorProfile)) {
            throw new AuthorizationException('Actor is no longer active in this institution.');
        }

        $institutionId = (int) $actorProfile->institution_id;
        $this->assertInstitutionScope($institutionId);
        $this->assertTargetsInInstitution($targetIds, $institutionId);

        $institution = Institution::query()->whereKey($institutionId)->lock(! $shared)->first();
        if ($institution === null) {
            throw new AuthorizationException('Actor institution scope is invalid.');
        }

        $actorProfile = StaffProfile::query()->where('user_id', $actorId)->first();
        if (! $this->isActive($actorProfile) || (int) $actorProfile->institution_id !== $institutionId) {
            throw new AuthorizationException('Actor is no longer active in this institution.');
        }
        $this->assertTargetsInInstitution($targetIds, $institutionId);

        $userIds = array_values(array_unique([$actorId, ...$targetIds]));
        sort($userIds, SORT_NUMERIC);

        $users = User::query()
            ->with(['roles', 'permissions'])
            ->whereIn('id', $userIds)
            ->orderBy('id')
            ->lock(! $shared)
            ->get()
            ->keyBy('id');
        if ($users->count() !== count($userIds)) {
            throw new AuthorizationException('A staff account is no longer available in this institution.');
        }

        $profiles = StaffProfile::query()
            ->whereIn('user_id', $userIds)
            ->orderBy('user_id')
            ->lock(! $shared)
            ->get()
            ->keyBy('user_id');
        if ($profiles->count() !== count($userIds)) {
            throw new AuthorizationException('A staff account is no longer available in this institution.');
        }

        foreach ($userIds as $userId) {
            $profile = $profiles->get($userId);
            if ($profile === null) {
                throw new AuthorizationException('A staff account is no longer available in this institution.');
            }

            if ($userId === $actorId && (! $this->isActive($profile) || (int) $profile->institution_id !== $institutionId)) {
                throw new AuthorizationException('Actor is no longer active in this institution.');
            }
            if ($userId !== $actorId && (int) $profile->institution_id !== $institutionId) {
                throw new AuthorizationException('Target is outside actor institution scope.');
            }

            $users->get($userId)->setRelation('staffProfile', $profile);
        }

        return [
            'actor' => $users->get($actorId),
            'targets' => array_map(fn (User $target): User => $users->get((int) $target->getKey()), $targets),
            'institution_id' => $institutionId,
        ];
    }

    /** @param list<int> $targetIds */
    private function assertTargetsInInstitution(array $targetIds, int $institutionId): void
    {
        if ($targetIds === []) {
            return;
        }

        $profiles = StaffProfile::query()
            ->whereIn('user_id', $targetIds)
            ->get(['user_id', 'institution_id'])
            ->keyBy('user_id');

        foreach ($targetIds as $targetId) {
            $profile = $profiles->get($targetId);
            if ($profile === null || (int) $profile->institution_id !== $institutionId) {
                throw new AuthorizationException('Target is outside actor institution scope.');
            }
        }
    }

    private function assertInstitutionScope(int $institutionId): void
    {
        if ($institutionId < 1) {
            throw new AuthorizationException('Actor institution scope is invalid.');
        }
    }

    private function isActive(?StaffProfile $profile): bool
    {
        return $profile !== null
            && $profile->isActive()
            && $profile->deactivated_at === null
            && (int) $profile->institution_id > 0;
    }
}
