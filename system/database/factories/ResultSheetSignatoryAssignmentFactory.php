<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Foundation\Institution;
use App\Models\ResultSheetSignatoryAssignment;
use App\Models\User;
use App\ResultSheet\Enums\ResultSheetSignatoryPosition;
use Illuminate\Database\Eloquent\Factories\Factory;
use RuntimeException;

/** @extends Factory<ResultSheetSignatoryAssignment> */
class ResultSheetSignatoryAssignmentFactory extends Factory
{
    protected $model = ResultSheetSignatoryAssignment::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $institutionId = Institution::query()->value('id');

        if ($institutionId === null) {
            throw new RuntimeException('Seed at least one institution before creating signatory assignment factories.');
        }

        return [
            'institution_id' => $institutionId,
            'user_id' => User::factory(),
            'role_key' => ResultSheetSignatoryPosition::GuidanceCounselor,
        ];
    }

    public function forStaff(User $user): static
    {
        $institutionId = $user->staffProfile?->institution_id;

        if ($institutionId === null) {
            throw new RuntimeException('The signatory staff user must have a staff profile.');
        }

        return $this->state(fn (): array => [
            'institution_id' => $institutionId,
            'user_id' => $user->id,
        ]);
    }
}
