<?php

namespace App\AdmissionEngine\Support;

use InvalidArgumentException;

final class SyntheticBenchmarkProfileGenerator
{
    private const IDENTITY = 'synthetic-quarter-v1';

    private const METRICS = ['gwa', 'LOGIC', 'PROFILE_VERBAL', 'PROFILE_QUANT', 'SPATIAL', 'MEMORY', 'LANGUAGE'];

    private const CATEGORIES = ['not', 'less', 'good', 'highly'];

    private const CATEGORY_LABELS = [
        'not' => 'Low alignment',
        'less' => 'Moderate alignment',
        'good' => 'Strong alignment',
        'highly' => 'Very strong alignment',
    ];

    private const ORDINALS = ['not' => 0, 'less' => 1, 'good' => 2, 'highly' => 3];

    private const EDUCATION = ['not' => 0.125, 'less' => 0.375, 'good' => 0.625, 'highly' => 0.875];

    private const WEIGHTS = ['gwa', 'LOGIC', 'PROFILE_VERBAL', 'PROFILE_QUANT', 'SPATIAL', 'MEMORY', 'LANGUAGE', 'education_fit'];

    private const MAX_SHARED_NUMBER_MAGNITUDE = 9007199254740991;

    /**
     * @param  array<string,mixed>  $content
     * @param  array<string,mixed>  $settings
     * @return array{generator_identity:string,settings:array<string,mixed>,candidate_count:int,candidates:list<array<string,mixed>>}
     */
    public function generate(array $content, array $settings, string $sourceRevisionIdentity, string $sourceContentSha256): array
    {
        $settings = $this->canonicalSettings($settings);
        if (! preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/D', $sourceRevisionIdentity)
            || ! preg_match('/\A[0-9a-f]{64}\z/D', $sourceContentSha256)) {
            throw new InvalidArgumentException('A canonical source revision identity and SHA-256 digest are required.');
        }

        $weightIssues = $this->weightIssues($content['weights'] ?? null);
        $bands = $this->bands($content['categories'] ?? []);
        $patterns = [];
        foreach (self::CATEGORIES as $category) {
            $patterns[] = ['name' => self::CATEGORY_LABELS[$category], 'categories' => array_fill_keys(self::METRICS, $category), 'education_category' => null, 'starting' => true];
        }
        foreach ($settings['mixed_patterns'] as $pattern) {
            $patterns[] = [...$pattern, 'starting' => false];
        }
        $sourceVectors = $this->sourceVectorHashes($content['profiles'] ?? []);
        $vectorGroups = [];
        $candidates = [];
        foreach ($patterns as $pattern) {
            $scenario = $this->educationScenario($settings, $pattern);
            foreach (['lower', 'midpoint', 'upper'] as $anchor) {
                $candidate = $this->candidate($content, $bands, $weightIssues, $pattern, $scenario, $anchor, $sourceRevisionIdentity, $sourceContentSha256);
                if (! in_array(null, $candidate['values'], true)) {
                    $vectorHash = $this->vectorHash($candidate['values']);
                    $vectorGroups[$vectorHash][] = count($candidates);
                }
                $candidates[] = $candidate;
            }
        }
        foreach ($vectorGroups as $vectorHash => $indices) {
            if (isset($sourceVectors[$vectorHash]) || count($indices) > 1) {
                foreach ($indices as $index) {
                    $candidates[$index]['generation']['issues'][] = 'duplicate_numeric_values';
                }
            }
        }

        return ['generator_identity' => self::IDENTITY, 'settings' => $settings, 'candidate_count' => count($candidates), 'candidates' => $candidates];
    }

    /** @param array<string,mixed> $settings @return array<string,mixed> */
    private function canonicalSettings(array $settings): array
    {
        if (array_diff(array_keys($settings), ['pathway', 'include_synthetic_education', 'mixed_patterns']) !== []
            || ! in_array($settings['pathway'] ?? null, ['new', 'transferee', 'als', 'unknown'], true)
            || ! is_bool($settings['include_synthetic_education'] ?? null)
            || ! is_array($settings['mixed_patterns'] ?? null)
            || ! array_is_list($settings['mixed_patterns'])
            || count($settings['mixed_patterns']) > 32) {
            throw new InvalidArgumentException('Synthetic generation settings do not match the supported contract.');
        }
        $applicable = in_array($settings['pathway'], ['new', 'transferee'], true) && $settings['include_synthetic_education'];
        $patterns = [];
        $seen = [];
        foreach ($settings['mixed_patterns'] as $index => $item) {
            if (! is_array($item) || array_diff(array_keys($item), ['name', 'categories', 'education_category']) !== [] || ! is_array($item['categories'] ?? null)) {
                throw new InvalidArgumentException("Mixed pattern {$index} is malformed.");
            }
            $actual = array_keys($item['categories']);
            $expected = self::METRICS;
            sort($actual);
            sort($expected);
            if ($actual !== $expected) {
                throw new InvalidArgumentException("Mixed pattern {$index} must assign all seven metric categories.");
            }
            $categories = [];
            foreach (self::METRICS as $metric) {
                $category = $item['categories'][$metric];
                if (! in_array($category, self::CATEGORIES, true)) {
                    throw new InvalidArgumentException("Mixed pattern {$index} has an unsupported category.");
                }
                $categories[$metric] = $category;
            }
            if (count(array_unique($categories)) < 2) {
                throw new InvalidArgumentException("Mixed pattern {$index} must use at least two numeric categories.");
            }
            $education = $item['education_category'] ?? null;
            if ($education !== null && ! in_array($education, self::CATEGORIES, true)) {
                throw new InvalidArgumentException("Mixed pattern {$index} has an unsupported education category.");
            }
            if (! $applicable) {
                $education = null;
            }
            $key = json_encode([$categories, $education], JSON_THROW_ON_ERROR);
            if (isset($seen[$key])) {
                throw new InvalidArgumentException('Exact duplicate mixed patterns and education scenarios are not allowed.');
            }
            $seen[$key] = true;
            $name = $item['name'] ?? 'Mixed pattern '.($index + 1);
            if (! is_string($name) || trim($name) !== $name || mb_strlen($name) > 255) {
                throw new InvalidArgumentException("Mixed pattern {$index} has an invalid name.");
            }
            $patterns[] = ['name' => $name, 'categories' => $categories, 'education_category' => $education];
        }

        return [
            'pathway' => $settings['pathway'],
            'include_synthetic_education' => $applicable,
            'mixed_patterns' => $patterns,
        ];
    }

    /** @param mixed $weights @return list<string> */
    private function weightIssues(mixed $weights): array
    {
        if (! is_array($weights) || array_diff(self::WEIGHTS, array_keys($weights)) !== []) {
            return ['missing_weights'];
        }
        $issues = [];
        $total = 0.0;
        foreach (self::WEIGHTS as $key) {
            $value = $weights[$key];
            if ($value === null) {
                $issues[] = 'missing_weights';

                continue;
            }
            if ((! is_int($value) && ! is_float($value)) || ! is_finite((float) $value) || $value < 0) {
                $issues[] = 'invalid_weights';

                continue;
            }
            $total += (float) $value;
        }
        if ($issues !== []) {
            return array_values(array_unique($issues));
        }

        return abs($total - 1.0) > 1.0e-9 ? ['weight_total_not_one'] : [];
    }

    /** @param mixed $categories @return array<string,array<string,array{from:int|float|null,to:int|float|null,issues:list<string>,valid_geometry:bool}>> */
    private function bands(mixed $categories): array
    {
        $result = [];
        foreach (self::CATEGORIES as $category) {
            foreach (self::METRICS as $metric) {
                $range = is_array($categories) ? ($categories[$category][$metric] ?? null) : null;
                $from = is_array($range) ? ($range['from'] ?? null) : null;
                $to = is_array($range) ? ($range['to'] ?? null) : null;
                $issues = [];
                $a = $b = null;
                if (! is_array($range) || ! array_key_exists('from', $range) || ! array_key_exists('to', $range) || $from === null || $to === null) {
                    $issues[] = 'missing_band';
                } elseif ((! is_int($from) && ! is_float($from)) || (! is_int($to) && ! is_float($to)) || ! is_finite((float) $from) || ! is_finite((float) $to)) {
                    $issues[] = 'invalid_band';
                } else {
                    $a = $from;
                    $b = $to;
                    if ($b < $a) {
                        $issues[] = 'reversed_band';
                    } elseif ($b == $a) {
                        $issues[] = 'zero_width_band';
                    }
                    if (! is_finite($b - $a)
                        || $a < -self::MAX_SHARED_NUMBER_MAGNITUDE || $a > self::MAX_SHARED_NUMBER_MAGNITUDE
                        || $b < -self::MAX_SHARED_NUMBER_MAGNITUDE || $b > self::MAX_SHARED_NUMBER_MAGNITUDE) {
                        $issues[] = 'non_representable_span';
                    }
                }
                $result[$category][$metric] = ['from' => $a, 'to' => $b, 'issues' => $issues, 'valid_geometry' => $issues === []];
            }
        }
        $categoryCount = count(self::CATEGORIES);
        foreach (self::METRICS as $metric) {
            for ($i = 0; $i < $categoryCount; $i++) {
                for ($j = $i + 1; $j < $categoryCount; $j++) {
                    $left = self::CATEGORIES[$i];
                    $right = self::CATEGORIES[$j];
                    $a = $result[$left][$metric];
                    $b = $result[$right][$metric];
                    if (! $a['valid_geometry'] || ! $b['valid_geometry']) {
                        continue;
                    }
                    if ($a['from'] < $b['to'] && $b['from'] < $a['to']) {
                        $result[$left][$metric]['issues'][] = "overlapping_band:{$metric}:{$right}";
                        $result[$right][$metric]['issues'][] = "overlapping_band:{$metric}:{$left}";
                    }
                    if ($a['from'] > $b['from']) {
                        $result[$left][$metric]['issues'][] = "category_order_invalid:{$metric}:{$right}";
                        $result[$right][$metric]['issues'][] = "category_order_invalid:{$metric}:{$left}";
                    } elseif ($j === $i + 1 && $a['to'] < $b['from']) {
                        $result[$left][$metric]['issues'][] = "gap_between_bands:{$metric}:{$right}";
                        $result[$right][$metric]['issues'][] = "gap_between_bands:{$metric}:{$left}";
                    }
                }
            }
        }

        return $result;
    }

    /** @param array<string,mixed> $settings @param array<string,mixed> $pattern @return array{kind:string,pathway:string,category:?string} */
    private function educationScenario(array $settings, array $pattern): array
    {
        if ($settings['pathway'] === 'als') {
            return ['kind' => 'als', 'pathway' => 'als', 'category' => null];
        }
        if ($settings['pathway'] === 'unknown') {
            return ['kind' => 'unknown', 'pathway' => 'unknown', 'category' => null];
        }
        $category = $pattern['starting'] ? $pattern['categories']['gwa'] : $pattern['education_category'];
        if (! $settings['include_synthetic_education'] || $category === null) {
            return ['kind' => 'unknown', 'pathway' => $settings['pathway'], 'category' => null];
        }

        return ['kind' => 'synthetic', 'pathway' => $settings['pathway'], 'category' => $category];
    }

    /** @param array<string,mixed> $content @param array<string,array<string,array{from:int|float|null,to:int|float|null,issues:list<string>,valid_geometry:bool}>> $bands @param list<string> $weightIssues @param array<string,mixed> $pattern @param array{kind:string,pathway:string,category:?string} $scenario @return array<string,mixed> */
    private function candidate(array $content, array $bands, array $weightIssues, array $pattern, array $scenario, string $anchor, string $sourceRevisionIdentity, string $sourceContentSha256): array
    {
        $values = [];
        $contributions = [];
        $issues = $weightIssues;
        $blockingIssues = $weightIssues;
        $hasUnsafeNumber = false;
        foreach (self::METRICS as $metric) {
            $category = $pattern['categories'][$metric];
            $band = $bands[$category][$metric];
            foreach ($band['issues'] as $issue) {
                $issue = str_contains($issue, ':') ? $issue : "{$issue}:{$metric}:{$category}";
                $issues[] = $issue;
                if (str_starts_with($issue, 'non_representable_span:')) {
                    $hasUnsafeNumber = true;
                }
                if (! str_starts_with($issue, 'gap_between_bands:')) {
                    $blockingIssues[] = $issue;
                }
            }
            if ($band['from'] === null || $band['to'] === null) {
                $values[$metric] = null;

                continue;
            }
            if ($anchor === 'midpoint' && in_array('non_representable_span', $band['issues'], true)) {
                $values[$metric] = null;

                continue;
            }
            $value = match ($anchor) {
                'lower' => $band['from'],
                'upper' => $band['to'],
                default => round($band['from'] / 2 + $band['to'] / 2, 2, PHP_ROUND_HALF_UP),
            };
            if (isset($content[BenchmarkSuccessorDraftContent::DRAFT_PROPOSAL]) && $category !== 'highly' && $value >= $band['to']) {
                $value = max($band['from'], floor(((float) $band['to'] - 0.01) * 100) / 100);
            }
            if (! is_finite($value)) {
                $issues[] = "invalid_band:{$metric}:{$category}";
                $values[$metric] = null;

                continue;
            }
            if ($anchor === 'midpoint' && ($value < $band['from'] || $value > $band['to'])) {
                $issue = "rounded_midpoint_outside_band:{$metric}:{$category}";
                $issues[] = $issue;
                $blockingIssues[] = $issue;
            }
            $values[$metric] = $value;
            $span = $band['to'] - $band['from'];
            $contributions[$metric] = $span > 0 && is_finite($span) && $value >= $band['from'] && $value <= $band['to']
                ? (self::ORDINALS[$category] + (($value - $band['from']) / $span)) / 4
                : null;
        }
        if ($scenario['kind'] === 'als') {
            $issues[] = 'als_not_applicable';
            $blockingIssues[] = 'als_not_applicable';
        } elseif ($scenario['kind'] === 'unknown') {
            $issues[] = 'unknown_education';
            $blockingIssues[] = 'unknown_education';
        }
        $weights = $content['weights'] ?? [];
        $target = null;
        if ($blockingIssues === [] && count($contributions) === count(self::METRICS) && ! in_array(null, $contributions, true)
            && $scenario['kind'] === 'synthetic' && is_array($weights) && isset(self::EDUCATION[$scenario['category']])) {
            $sum = 0.0;
            foreach (self::METRICS as $metric) {
                $sum += (float) $weights[$metric] * (float) $contributions[$metric];
            }
            $sum += (float) $weights['education_fit'] * self::EDUCATION[$scenario['category']];
            $target = round($sum, 6, PHP_ROUND_HALF_UP);
            if (! is_finite($target) || $target < 0 || $target > 1) {
                $target = null;
                $issues[] = 'invalid_weights';
            }
        }
        $candidateId = hash('sha256', json_encode([self::IDENTITY, $sourceRevisionIdentity, $sourceContentSha256, $pattern['categories'], $anchor, $scenario], JSON_THROW_ON_ERROR));
        $name = mb_substr('Synthetic '.$pattern['name'].' '.ucfirst($anchor), 0, 255);
        $generation = [
            'generator_identity' => self::IDENTITY,
            'candidate_id' => $candidateId,
            'source_revision_identity' => $sourceRevisionIdentity,
            'source_content_sha256' => $sourceContentSha256,
            'pattern' => $pattern['categories'],
            'anchor' => $anchor,
            'education_scenario' => $scenario,
            'original_name' => $name,
            'original_values' => $values,
            'proposed_y' => $target,
            'issues' => array_values(array_unique($issues)),
        ];

        $displayValues = [];
        foreach ($values as $metric => $value) {
            $displayValues[$metric] = $value === null ? null : (is_int($value) ? (string) $value : json_encode($value, JSON_THROW_ON_ERROR));
        }

        return ['candidate_id' => $candidateId, 'name' => $name, 'values' => $values, 'display_values' => $displayValues, 'target_y' => $target,
            'can_add' => count($values) === count(self::METRICS) && ! in_array(null, $values, true) && ! $hasUnsafeNumber, 'generation' => $generation];
    }

    /** @param mixed $profiles @return array<string,true> */
    private function sourceVectorHashes(mixed $profiles): array
    {
        $hashes = [];
        if (! is_array($profiles)) {
            return $hashes;
        }
        foreach ($profiles as $profile) {
            if (! is_array($profile) || ! is_array($profile['values'] ?? null)) {
                continue;
            }
            $values = $profile['values'];
            if (array_diff(self::METRICS, array_keys($values)) !== []) {
                continue;
            }
            $valid = true;
            foreach (self::METRICS as $metric) {
                if ((! is_int($values[$metric]) && ! is_float($values[$metric])) || ! is_finite((float) $values[$metric])) {
                    $valid = false;
                    break;
                }
            }
            if ($valid) {
                $hashes[$this->vectorHash($values)] = true;
            }
        }

        return $hashes;
    }

    /** @param array<string,mixed> $values */
    private function vectorHash(array $values): string
    {
        $ordered = [];
        foreach (self::METRICS as $metric) {
            $value = $values[$metric];
            $ordered[$metric] = is_int($value)
                ? (string) $value
                : ($value >= (float) PHP_INT_MIN && $value < (float) PHP_INT_MAX && floor($value) === $value
                    ? (string) (int) $value
                    : json_encode($value, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));
        }

        return hash('sha256', json_encode($ordered, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));
    }
}
