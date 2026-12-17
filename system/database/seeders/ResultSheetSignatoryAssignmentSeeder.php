<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Foundation\Institution;
use App\Models\ResultSheetSignatoryAssignment;
use App\Models\User;
use App\ResultSheet\Enums\ResultSheetSignatoryPosition;
use Illuminate\Database\Seeder;
use RuntimeException;

final class ResultSheetSignatoryAssignmentSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Synthetic result-sheet signatories may only be seeded in local/testing environments.');
        }

        $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
        $guidanceCounselor = User::query()
            ->where('email', 'guidance.counselor@nexiam.test')
            ->whereHas('staffProfile', fn ($query) => $query
                ->where('institution_id', $institution->id)
                ->where('status', 'active')
                ->where('first_name', 'Raveena')
                ->where('last_name', 'Galope'))
            ->firstOrFail();

        ResultSheetSignatoryAssignment::query()->updateOrCreate(
            [
                'institution_id' => $institution->id,
                'role_key' => ResultSheetSignatoryPosition::GuidanceCounselor->value,
            ],
            ['user_id' => $guidanceCounselor->id],
        );
    }
}
