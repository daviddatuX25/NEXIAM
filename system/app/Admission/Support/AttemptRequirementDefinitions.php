<?php

namespace App\Admission\Support;

use App\Models\Admission\AdmissionAttempt;
use App\Models\Foundation\IntakeRequirement;
use Illuminate\Database\Eloquent\Collection;

final class AttemptRequirementDefinitions
{
    public function __construct(
        private readonly AttemptRequirementChecklistBoundary $boundary,
        private readonly AdmissionRequirementApplicabilityEvaluator $applicability,
    ) {}

    /** @return Collection<int, IntakeRequirement> */
    public function forAttempt(AdmissionAttempt $attempt): Collection
    {
        $track = $this->boundary->currentTrack($attempt);
        if ($track === null) {
            return new Collection;
        }
        $requirements = IntakeRequirement::query()
            ->where('institution_id', $attempt->institution_id)
            ->active()->forTrack($track)
            ->with('currentPolicy.conditions')
            ->orderBy('sort_order')->orderBy('id')
            ->sharedLock()->get();
        if (! \App\Support\Media\DocumentStorageMode::enabled()) {
            return $requirements;
        }

        return $requirements->filter(function (IntakeRequirement $requirement) use ($attempt, $track): bool {
            if ($requirement->currentPolicy === null) {
                return true;
            }
            $result = $this->applicability->evaluatePolicy($requirement->currentPolicy, $attempt, $track);

            return $result->isApplicable() || ($requirement->is_mandatory && $result->isUnknown());
        })->values();
    }
}
