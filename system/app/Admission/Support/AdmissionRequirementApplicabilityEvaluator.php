<?php

namespace App\Admission\Support;

use App\Admission\Enums\ApplicantStatusDeclarationResponse;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Foundation\IntakeRequirement;
use App\Models\Foundation\IntakeRequirementPolicy;

class AdmissionRequirementApplicabilityEvaluator
{
    /**
     * Evaluate applicability from raw arguments or model objects.
     *
     * @param  iterable<int, array{field_key: string, equals_value: string}>  $conditions
     * @param  array<string, mixed>|AdmissionAttempt  $declarations
     */
    public function evaluate(
        string $policyTrack,
        string $conditionMode,
        iterable $conditions,
        ?string $applicantTrack,
        array|AdmissionAttempt $declarations,
    ): RequirementApplicabilityResult {
        $normalizedApplicantTrack = $this->normalizeTrack($applicantTrack);

        // 1. Evaluate Track
        // Policy track 'all' matches any valid applicant track, but an unknown applicant track is unknown
        $trackResult = match ($policyTrack) {
            IntakeRequirement::TRACK_ALL => $normalizedApplicantTrack === null ? null : true,
            default => $normalizedApplicantTrack === null ? null : ($policyTrack === $normalizedApplicantTrack),
        };

        // If track is explicitly false, it dominates the conjunction
        if ($trackResult === false) {
            return new RequirementApplicabilityResult(RequirementApplicabilityResult::OUTCOME_NOT_APPLICABLE);
        }

        // 2. Evaluate Conditions
        $conditionsList = is_array($conditions) ? $conditions : iterator_to_array($conditions);
        $referencedFacts = [];

        if (count($conditionsList) === 0) {
            $conditionResult = true;
        } else {
            $conditionOutcomes = [];

            foreach ($conditionsList as $cond) {
                $fieldKey = $cond['field_key'] ?? $cond->field_key ?? null;
                $expectedEquals = strtolower(trim((string) ($cond['equals_value'] ?? $cond->equals_value ?? '')));

                if (! is_string($fieldKey) || $fieldKey === '') {
                    continue;
                }

                $rawVal = $this->resolveDeclarationValue($declarations, $fieldKey);
                $referencedFacts[$fieldKey] = $rawVal;

                if ($rawVal === null || $rawVal === ApplicantStatusDeclarationResponse::PreferNotToDisclose->value) {
                    $conditionOutcomes[] = null; // unknown
                } elseif ($rawVal === $expectedEquals) {
                    $conditionOutcomes[] = true;
                } else {
                    $conditionOutcomes[] = false;
                }
            }

            $mode = strtoupper(trim($conditionMode)) === 'ANY' ? 'ANY' : 'ALL';

            if ($mode === 'ALL') {
                if (in_array(false, $conditionOutcomes, true)) {
                    $conditionResult = false;
                } elseif (in_array(null, $conditionOutcomes, true)) {
                    $conditionResult = null;
                } else {
                    $conditionResult = true;
                }
            } else { // ANY
                if (in_array(true, $conditionOutcomes, true)) {
                    $conditionResult = true;
                } elseif (in_array(null, $conditionOutcomes, true)) {
                    $conditionResult = null;
                } else {
                    $conditionResult = false;
                }
            }
        }

        // 3. Combine Track and Condition Group (Outer AND)
        if ($conditionResult === false) {
            return new RequirementApplicabilityResult(RequirementApplicabilityResult::OUTCOME_NOT_APPLICABLE, $referencedFacts);
        }

        if ($trackResult === true && $conditionResult === true) {
            return new RequirementApplicabilityResult(RequirementApplicabilityResult::OUTCOME_APPLICABLE, $referencedFacts);
        }

        return new RequirementApplicabilityResult(RequirementApplicabilityResult::OUTCOME_UNKNOWN, $referencedFacts);
    }

    /**
     * Evaluate applicability for a policy against an attempt.
     */
    public function evaluatePolicy(
        IntakeRequirementPolicy $policy,
        AdmissionAttempt $attempt,
        ?string $resolvedTrack = null,
    ): RequirementApplicabilityResult {
        $track = $resolvedTrack ?? app(AttemptRequirementChecklistBoundary::class)->currentTrack($attempt);

        return $this->evaluate(
            policyTrack: $policy->applicant_track,
            conditionMode: $policy->condition_mode,
            conditions: $policy->conditions,
            applicantTrack: $track,
            declarations: $attempt,
        );
    }

    public function normalizeTrack(?string $track): ?string
    {
        if ($track === null) {
            return null;
        }

        return match (strtolower(trim($track))) {
            'new', 'freshman', IntakeRequirement::TRACK_FRESHMAN => IntakeRequirement::TRACK_FRESHMAN,
            'transferee', IntakeRequirement::TRACK_TRANSFEREE => IntakeRequirement::TRACK_TRANSFEREE,
            'als', IntakeRequirement::TRACK_ALS => IntakeRequirement::TRACK_ALS,
            default => null,
        };
    }

    private function resolveDeclarationValue(array|AdmissionAttempt $declarations, string $key): ?string
    {
        if ($declarations instanceof AdmissionAttempt) {
            $val = $declarations->getAttribute($key);
        } else {
            $val = $declarations[$key] ?? null;
        }

        if ($val instanceof ApplicantStatusDeclarationResponse) {
            return $val->value;
        }

        if ($val === null || $val === '') {
            return null;
        }

        return strtolower(trim((string) $val));
    }
}
