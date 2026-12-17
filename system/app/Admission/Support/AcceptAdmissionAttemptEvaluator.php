<?php

namespace App\Admission\Support;

use App\Examination\Support\PreflightResult;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Program;

final class AcceptAdmissionAttemptEvaluator
{
    public function evaluate(AdmissionAttempt $attempt, ?int $expectedVersion = null): PreflightResult
    {
        $statusEligible = in_array($attempt->status, [
            AdmissionAttempt::STATUS_PENDING,
            AdmissionAttempt::STATUS_NEEDS_CORRECTION,
        ], true);
        $versionMatches = $expectedVersion === null || (int) $attempt->version === $expectedVersion;
        $cycle = AcademicCycle::query()
            ->lockForUpdate()
            ->whereKey($attempt->academic_cycle_id)
            ->first();
        $cycleActive = (bool) ($cycle?->is_active ?? false);
        $preferences = array_values(array_filter([
            $attempt->program_preference_1_code,
            $attempt->program_preference_2_code,
        ], static fn (?string $code): bool => filled($code)));
        $complete = ($attempt->applicant_type === 'als' || filled($attempt->strand))
            && count($preferences) === 2
            && count(array_unique($preferences)) === 2
            && Program::query()
                ->where('institution_id', $attempt->institution_id)
                ->whereIn('code', $preferences)
                ->where('is_active', true)
                ->where('is_admission_offered', true)
                ->count() === 2;

        $checks = [
            [
                'key' => 'attempt_status_eligible',
                'label' => 'Attempt status',
                'status' => $statusEligible ? 'pass' : 'fail',
                'detail' => $statusEligible ? 'Attempt can be accepted' : 'Attempt must be pending or need correction',
            ],
            [
                'key' => 'version_matches',
                'label' => 'Attempt version',
                'status' => $versionMatches ? 'pass' : 'fail',
                'detail' => $versionMatches ? 'Attempt version is current' : 'Attempt version is stale',
            ],
            [
                'key' => 'cycle_active',
                'label' => 'Academic cycle',
                'status' => $cycleActive ? 'pass' : 'fail',
                'detail' => $cycleActive ? 'Academic cycle is active' : 'Academic cycle is not active',
            ],
            [
                'key' => 'intake_complete',
                'label' => 'Intake completeness',
                'status' => $complete ? 'pass' : 'fail',
                'detail' => $complete ? 'Two distinct offered programs are recorded, with a strand when required for the applicant type' : 'Two distinct offered programs are required, and a strand is required except for ALS applicants',
            ],
        ];

        return new PreflightResult(
            outcome: $statusEligible && $versionMatches && $cycleActive && $complete ? 'pass' : 'fail',
            checks: $checks,
            diff: [[
                'key' => 'status',
                'label' => 'Status',
                'before' => AdmissionAttempt::STATUS_PENDING,
                'after' => AdmissionAttempt::STATUS_ACCEPTED,
            ]],
        );
    }
}
