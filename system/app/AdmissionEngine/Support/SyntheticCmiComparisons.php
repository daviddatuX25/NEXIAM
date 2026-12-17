<?php

namespace App\AdmissionEngine\Support;

final class SyntheticCmiComparisons
{
    private const APTITUDES = ['PROFILE_VERBAL', 'PROFILE_QUANT', 'LOGIC', 'SPATIAL', 'MEMORY', 'LANGUAGE'];

    private const SCALES = ['percentile_rank', 'percentile'];

    /** @param array<string, mixed> $values @param array<string, mixed> $scales @param array<string, mixed> $bands @param array<string, mixed> $education @return array<string, mixed> */
    public static function for(array $values, array $scales, array $bands, array $education, bool $halfOpen = false): array
    {
        $axes = [];
        $radarInputs = [];
        foreach (self::APTITUDES as $key) {
            $value = $values[$key] ?? null;
            $scale = $scales[$key] ?? null;
            $metricBands = $bands[$key] ?? null;
            $axis = self::comparison($key, $value, $scale, $metricBands, true, $halfOpen);
            $axes[] = $axis;
            $radarInputs[$key] = ['value' => $value, 'scale' => $scale, 'bands' => $metricBands];
        }

        $gwaValue = $values['gwa'] ?? null;
        $gwaScale = $scales['gwa'] ?? null;
        $gwa = self::comparison('gwa', $gwaValue, $gwaScale, $bands['gwa'] ?? null, false, $halfOpen);
        $educationResult = self::education($education);
        $availableAxes = count(array_filter($axes, static fn (array $axis): bool => $axis['status'] === 'available'));
        $radar = self::radar($radarInputs);

        return [
            'version' => 'cmi-comparisons-v1',
            'aptitude' => [
                'status' => $availableAxes === count(self::APTITUDES) ? 'available' : ($availableAxes === 0 ? 'unavailable' : 'partial'),
                'axes' => $axes,
                'radar' => $radar,
            ],
            'gwa' => $gwa,
            'education' => $educationResult,
        ];
    }

    /** @return array<string, mixed> */
    private static function comparison(string $key, mixed $value, mixed $scale, mixed $bands, bool $aptitude, bool $halfOpen): array
    {
        $label = [
            'gwa' => 'GWA', 'LOGIC' => 'General', 'PROFILE_VERBAL' => 'Verbal',
            'PROFILE_QUANT' => 'Numerical', 'SPATIAL' => 'Spatial',
            'MEMORY' => 'Perceptual', 'LANGUAGE' => 'Manual',
        ][$key];
        $displayBands = [];
        $bandsReason = 'malformed_bands';
        $previousTo = null;
        if (is_array($bands) && count($bands) === 4) {
            foreach (SyntheticCmiDefinition::CATEGORIES as $category) {
                $range = $bands[$category] ?? null;
                if (! is_array($range) || ! isset($range['from'], $range['to'])
                    || ! self::finiteNumber($range['from']) || ! self::finiteNumber($range['to'])
                    || (float) $range['from'] >= (float) $range['to']) {
                    $displayBands = [];
                    break;
                }
                if ((float) $range['from'] < 0.0 || (float) $range['to'] > 100.0
                    || ($previousTo !== null && (float) $range['from'] !== $previousTo)) {
                    $displayBands = [];
                    $bandsReason = 'noncontiguous_or_out_of_range_bands';
                    break;
                }
                $previousTo = (float) $range['to'];
                $displayBands[] = [
                    'category' => $category,
                    'label' => SyntheticCmiDefinition::CATEGORY_LABELS[$category],
                    'from' => (float) $range['from'],
                    'to' => (float) $range['to'],
                    'includes_to' => ! $halfOpen || $category === 'highly',
                ];
            }
        }
        $base = [
            'key' => $key, 'label' => $label,
            'value' => self::finiteNumber($value) ? (float) $value : null,
            'scale' => is_string($scale) ? $scale : null,
            'bands' => $displayBands,
            'bands_reason' => count($displayBands) === 4 ? null : $bandsReason,
        ];
        if (! self::finiteNumber($value)) {
            return $base + ['status' => 'unavailable', 'category' => null, 'category_label' => null, 'reason' => 'missing_or_invalid_value'];
        }
        $validScale = $aptitude ? in_array($scale, self::SCALES, true) : $scale === 'percentage_100';
        if (! $validScale) {
            return $base + ['status' => 'unavailable', 'category' => null, 'category_label' => null, 'reason' => 'missing_or_unknown_unit'];
        }
        if (count($displayBands) !== 4) {
            return $base + ['status' => 'unavailable', 'category' => null, 'category_label' => null, 'reason' => $bandsReason];
        }

        $matches = [];
        foreach ($displayBands as $range) {
            $category = $range['category'];
            if ((float) $value >= $range['from']
                && ($range['includes_to'] ? (float) $value <= $range['to'] : (float) $value < $range['to'])) {
                $matches[] = $category;
            }
        }
        if (count($matches) !== 1) {
            return $base + ['status' => count($matches) > 1 ? 'ambiguous' : 'unavailable', 'category' => null, 'category_label' => null, 'reason' => count($matches) > 1 ? 'overlapping_bands' : 'outside_bands'];
        }
        $category = $matches[0];

        return $base + ['status' => 'available', 'category' => $category, 'category_label' => SyntheticCmiDefinition::CATEGORY_LABELS[$category], 'reason' => null];
    }

    /** @param array<string, mixed> $education @return array<string, mixed> */
    private static function education(array $education): array
    {
        $pathway = $education['pathway'] ?? null;
        $category = $education['category'] ?? null;
        $result = ['pathway' => $pathway, 'category' => null, 'category_label' => null, 'source' => 'explicit_synthetic_scenario'];
        if ($pathway === 'als') {
            return $result + ['status' => 'not_applicable', 'reason' => null];
        }
        if ($pathway === 'unknown' || ! in_array($pathway, ['new', 'transferee'], true) || ! in_array($category, SyntheticCmiDefinition::CATEGORIES, true)) {
            return $result + ['status' => 'unknown', 'reason' => 'scenario_unknown_or_incomplete'];
        }

        return array_replace($result, ['status' => 'available', 'category' => $category, 'category_label' => SyntheticCmiDefinition::CATEGORY_LABELS[$category], 'reason' => null]);
    }

    /** @param array<string, array{value:mixed,scale:mixed,bands:mixed}> $inputs @return array<string, mixed> */
    private static function radar(array $inputs): array
    {
        $keys = self::APTITUDES;
        $normalized = [];
        $categoryValues = array_fill_keys(SyntheticCmiDefinition::CATEGORIES, []);
        foreach ($keys as $key) {
            $input = $inputs[$key];
            $bands = $input['bands'];
            if (! self::finiteNumber($input['value']) || ! in_array($input['scale'], self::SCALES, true) || ! is_array($bands) || count($bands) !== 4) {
                return ['available' => false, 'reason' => 'incomplete_or_invalid_axis', 'axes' => $keys, 'applicant' => [], 'boundaries' => []];
            }
            $ranges = [];
            foreach (SyntheticCmiDefinition::CATEGORIES as $category) {
                $range = $bands[$category] ?? null;
                if (! is_array($range) || ! isset($range['from'], $range['to']) || ! self::finiteNumber($range['from']) || ! self::finiteNumber($range['to'])
                    || (float) $range['from'] < 0.0 || (float) $range['to'] > 100.0
                    || (float) $range['from'] >= (float) $range['to']) {
                    return ['available' => false, 'reason' => 'invalid_axis_bands', 'axes' => $keys, 'applicant' => [], 'boundaries' => []];
                }
                $ranges[$category] = [(float) $range['from'], (float) $range['to']];
            }
            $ordered = array_values($ranges);
            for ($i = 1; $i < count($ordered); $i++) {
                if ($ordered[$i][0] !== $ordered[$i - 1][1]) {
                    return ['available' => false, 'reason' => 'noncontiguous_or_overlapping_bands', 'axes' => $keys, 'applicant' => [], 'boundaries' => []];
                }
            }
            $min = $ordered[0][0];
            $max = $ordered[3][1];
            $span = $max - $min;
            if (! is_finite($span) || $span <= 0.0) {
                return ['available' => false, 'reason' => 'invalid_axis_range', 'axes' => $keys, 'applicant' => [], 'boundaries' => []];
            }
            $raw = (float) $input['value'];
            if ($raw < $min || $raw > $max) {
                return ['available' => false, 'reason' => 'applicant_outside_axis_range', 'axes' => $keys, 'applicant' => [], 'boundaries' => []];
            }
            $radius = ($raw - $min) / $span;
            if (! is_finite($radius) || $radius < 0.0 || $radius > 1.0) {
                return ['available' => false, 'reason' => 'invalid_axis_normalization', 'axes' => $keys, 'applicant' => [], 'boundaries' => []];
            }
            $normalized[] = $radius;
            foreach (SyntheticCmiDefinition::CATEGORIES as $category) {
                $boundary = ($ranges[$category][1] - $min) / $span;
                if (! is_finite($boundary) || $boundary < 0.0 || $boundary > 1.0) {
                    return ['available' => false, 'reason' => 'invalid_axis_normalization', 'axes' => $keys, 'applicant' => [], 'boundaries' => []];
                }
                $categoryValues[$category][] = $boundary;
            }
        }
        $boundaries = [];
        foreach (SyntheticCmiDefinition::CATEGORIES as $category) {
            $boundaries[] = ['category' => $category, 'label' => SyntheticCmiDefinition::CATEGORY_LABELS[$category], 'values' => $categoryValues[$category]];
        }

        return ['available' => true, 'reason' => null, 'axes' => $keys, 'applicant' => $normalized, 'boundaries' => $boundaries];
    }

    private static function finiteNumber(mixed $value): bool
    {
        return (is_int($value) || is_float($value)) && is_finite((float) $value);
    }
}
