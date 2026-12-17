<?php

namespace App\Communications\OfficeCoordination\Support;

use App\Models\Foundation\AcademicCycle;
use App\Models\StaffProfile;
use App\Models\User;

final readonly class OfficeCoordinationActor
{
    public function __construct(
        public User $user,
        public StaffProfile $profile,
        public AcademicCycle $currentCycle,
        public ?string $practiceFixtureSetId,
    ) {}
}
