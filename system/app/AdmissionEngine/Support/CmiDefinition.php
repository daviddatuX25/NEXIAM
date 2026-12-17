<?php

namespace App\AdmissionEngine\Support;

final class CmiDefinition
{
    public const IDENTITY = 'cmi-course-education-onehot-v1';

    public const TARGET = 'unreviewed-authored-alignment-v1';

    public const PURPOSE = 'cmi_advisory_v1';

    public const METRICS = ['gwa', 'LOGIC', 'PROFILE_VERBAL', 'PROFILE_QUANT', 'SPATIAL', 'MEMORY', 'LANGUAGE'];

    public const CATEGORIES = ['not', 'less', 'good', 'highly'];

    public const CATEGORY_LABELS = [
        'not' => 'Low alignment',
        'less' => 'Moderate alignment',
        'good' => 'Strong alignment',
        'highly' => 'Very strong alignment',
    ];

    /** @return array{status:string,index:?float,reason:?string} */
    public static function modelResult(float $prediction): array
    {
        if (! is_finite($prediction) || $prediction < 0.0 || $prediction > 1.0) {
            return ['status' => 'unavailable', 'index' => null, 'reason' => 'prediction_out_of_range'];
        }

        return ['status' => 'available', 'index' => $prediction * 100.0, 'reason' => null];
    }
}
