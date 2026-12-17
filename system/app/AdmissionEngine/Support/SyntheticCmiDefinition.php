<?php

namespace App\AdmissionEngine\Support;

final class SyntheticCmiDefinition
{
    public const IDENTITY = 'synthetic-cmi-onehot-v1';

    public const TARGET = 'synthetic-quarter-target-v1';

    public const PURPOSE = 'synthetic_cmi_software_proof_v1';

    public const METRICS = ['gwa', 'LOGIC', 'PROFILE_VERBAL', 'PROFILE_QUANT', 'SPATIAL', 'MEMORY', 'LANGUAGE'];

    public const CATEGORIES = ['not', 'less', 'good', 'highly'];

    public const CATEGORY_LABELS = [
        'not' => 'Low alignment',
        'less' => 'Moderate alignment',
        'good' => 'Strong alignment',
        'highly' => 'Very strong alignment',
    ];

    /** @return array{status: string, index: ?float, reason: ?string} */
    public static function modelResult(float $prediction): array
    {
        if (! is_finite($prediction) || $prediction < 0.0 || $prediction > 1.0) {
            return ['status' => 'unavailable', 'index' => null, 'reason' => 'prediction_out_of_range'];
        }

        return ['status' => 'available', 'index' => $prediction * 100.0, 'reason' => null];
    }
}
