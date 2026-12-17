<?php

use App\AdmissionEngine\Support\SyntheticCmiComparisons;
use App\AdmissionEngine\Support\SyntheticCmiDefinition;

function syntheticCmiInputs(): array
{
    $values = array_fill_keys(SyntheticCmiDefinition::METRICS, 0.0);
    $scales = array_fill_keys(['LOGIC', 'PROFILE_VERBAL', 'PROFILE_QUANT', 'SPATIAL', 'MEMORY', 'LANGUAGE'], 'percentile_rank');
    $scales['gwa'] = 'percentage_100';
    $bands = [];
    foreach (SyntheticCmiDefinition::METRICS as $key) {
        $bands[$key] = [
            'not' => ['from' => 0, 'to' => 25],
            'less' => ['from' => 25, 'to' => 50],
            'good' => ['from' => 50, 'to' => 75],
            'highly' => ['from' => 75, 'to' => 100],
        ];
    }

    return [$values, $scales, $bands];
}

test('zero is a finite value and shared inclusive boundaries are ambiguous', function (): void {
    [$values, $scales, $bands] = syntheticCmiInputs();
    $values['PROFILE_VERBAL'] = 25;
    $result = SyntheticCmiComparisons::for($values, $scales, $bands, ['pathway' => 'new', 'category' => 'good']);

    $axes = array_column($result['aptitude']['axes'], null, 'key');
    expect($axes['LOGIC']['value'])->toBe(0.0)
        ->and($axes['LOGIC']['category'])->toBe('not')
        ->and($result['gwa']['category'])->toBe('not')
        ->and($axes['PROFILE_VERBAL']['status'])->toBe('ambiguous')
        ->and($axes['PROFILE_VERBAL']['reason'])->toBe('overlapping_bands');
});

test('malformed bands and missing units hold only their own comparisons', function (): void {
    [$values, $scales, $bands] = syntheticCmiInputs();
    $bands['LOGIC']['good']['from'] = INF;
    $scales['PROFILE_VERBAL'] = null;
    $result = SyntheticCmiComparisons::for($values, $scales, $bands, ['pathway' => 'new', 'category' => 'good']);
    $axes = array_column($result['aptitude']['axes'], null, 'key');

    expect($axes['LOGIC']['reason'])->toBe('malformed_bands')
        ->and($axes['PROFILE_VERBAL']['reason'])->toBe('missing_or_unknown_unit')
        ->and($result['gwa']['status'])->toBe('available')
        ->and($result['education']['status'])->toBe('available')
        ->and($result['education']['category_label'])->toBe('Strong alignment');
});

test('missing values and values outside bands remain unavailable without affecting other domains', function (): void {
    [$values, $scales, $bands] = syntheticCmiInputs();
    $values['LOGIC'] = null;
    $values['gwa'] = 101;
    $result = SyntheticCmiComparisons::for($values, $scales, $bands, ['pathway' => 'new', 'category' => 'not']);

    $axes = array_column($result['aptitude']['axes'], null, 'key');
    expect($axes['LOGIC']['status'])->toBe('unavailable')
        ->and($result['gwa']['reason'])->toBe('outside_bands')
        ->and($result['education']['status'])->toBe('available')
        ->and($result['aptitude']['radar']['available'])->toBeFalse();
});

test('unknown and ALS education are explicit and no weighted fallback is emitted', function (): void {
    [$values, $scales, $bands] = syntheticCmiInputs();
    $unknown = SyntheticCmiComparisons::for($values, $scales, $bands, ['pathway' => 'unknown', 'category' => null]);
    $als = SyntheticCmiComparisons::for($values, $scales, $bands, ['pathway' => 'als', 'category' => null]);

    expect($unknown['education']['status'])->toBe('unknown')
        ->and($als['education']['status'])->toBe('not_applicable')
        ->and(array_key_exists('score', $unknown))->toBeFalse()
        ->and(array_key_exists('weighted_score', $unknown))->toBeFalse();
});

test('radar requires complete contiguous bands and normalizes without clipping', function (): void {
    [$values, $scales, $bands] = syntheticCmiInputs();
    foreach (['LOGIC', 'PROFILE_VERBAL', 'PROFILE_QUANT', 'SPATIAL', 'MEMORY', 'LANGUAGE'] as $key) {
        $values[$key] = 50;
    }
    $complete = SyntheticCmiComparisons::for($values, $scales, $bands, []);
    $bands['LOGIC']['less']['from'] = 26;
    $discontinuous = SyntheticCmiComparisons::for($values, $scales, $bands, []);

    expect($complete['aptitude']['radar']['available'])->toBeTrue()
        ->and($complete['aptitude']['radar']['applicant'])->toBe(array_fill(0, 6, 0.5))
        ->and($discontinuous['aptitude']['radar']['available'])->toBeFalse();
});

test('model range mapping multiplies valid predictions once and holds invalid inputs', function (): void {
    expect(SyntheticCmiDefinition::modelResult(0.0))->toBe(['status' => 'available', 'index' => 0.0, 'reason' => null])
        ->and(SyntheticCmiDefinition::modelResult(0.5)['index'])->toBe(50.0)
        ->and(SyntheticCmiDefinition::modelResult(1.0)['index'])->toBe(100.0)
        ->and(SyntheticCmiDefinition::modelResult(1.01)['index'])->toBeNull()
        ->and(SyntheticCmiDefinition::modelResult(INF)['index'])->toBeNull();
});

test('numeric strings and zero width bands do not become valid comparisons', function (): void {
    [$values, $scales, $bands] = syntheticCmiInputs();
    $values['LOGIC'] = '0';
    $bands['PROFILE_VERBAL']['not'] = ['from' => 0, 'to' => 0];
    $result = SyntheticCmiComparisons::for($values, $scales, $bands, ['pathway' => 'unknown', 'category' => 'highly']);

    $axes = array_column($result['aptitude']['axes'], null, 'key');
    expect($axes['LOGIC']['reason'])->toBe('missing_or_invalid_value')
        ->and($axes['PROFILE_VERBAL']['reason'])->toBe('malformed_bands')
        ->and($result['aptitude']['radar']['available'])->toBeFalse()
        ->and($result['education']['category'])->toBeNull();
});

test('finite endpoint overflow holds only radar geometry and remains JSON safe', function (): void {
    [$values, $scales, $bands] = syntheticCmiInputs();
    foreach (array_diff(SyntheticCmiDefinition::METRICS, ['gwa']) as $key) {
        $bands[$key] = [
            'not' => ['from' => -1.0e308, 'to' => -5.0e307],
            'less' => ['from' => -5.0e307, 'to' => 0],
            'good' => ['from' => 0, 'to' => 5.0e307],
            'highly' => ['from' => 5.0e307, 'to' => 1.0e308],
        ];
    }
    $result = SyntheticCmiComparisons::for($values, $scales, $bands, ['pathway' => 'new', 'category' => 'good']);
    expect($result['aptitude']['radar']['available'])->toBeFalse()
        ->and($result['aptitude']['radar']['applicant'])->toBe([])
        ->and($result['gwa']['category'])->toBe('not')
        ->and($result['education']['category_label'])->toBe('Strong alignment');
    $roundTrip = json_decode(json_encode($result, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
    expect($roundTrip['education']['category'])->toBe('good');
});

test('saved benchmark bands remain inspectable without inventing a missing applicant grade', function (): void {
    [$values, $scales, $bands] = syntheticCmiInputs();
    $values['gwa'] = null;
    $result = SyntheticCmiComparisons::for($values, $scales, $bands, ['pathway' => 'als'], true);
    expect($result['gwa']['value'])->toBeNull()
        ->and($result['gwa']['category'])->toBeNull()
        ->and($result['gwa']['bands'])->toBe([
            ['category' => 'not', 'label' => 'Low alignment', 'from' => 0.0, 'to' => 25.0, 'includes_to' => false],
            ['category' => 'less', 'label' => 'Moderate alignment', 'from' => 25.0, 'to' => 50.0, 'includes_to' => false],
            ['category' => 'good', 'label' => 'Strong alignment', 'from' => 50.0, 'to' => 75.0, 'includes_to' => false],
            ['category' => 'highly', 'label' => 'Very strong alignment', 'from' => 75.0, 'to' => 100.0, 'includes_to' => true],
        ])
        ->and(array_column($result['aptitude']['axes'], 'label'))->toBe(['Verbal', 'Numerical', 'General', 'Spatial', 'Perceptual', 'Manual'])
        ->and($result['education']['status'])->toBe('not_applicable');
    $bands['gwa']['less']['from'] = INF;
    $malformed = SyntheticCmiComparisons::for($values, $scales, $bands, []);
    expect($malformed['gwa']['bands'])->toBe([]);
});

test('out-of-range, overlapping or gapped saved bands are not presented as a valid normalized benchmark', function (string $defect): void {
    [$values, $scales, $bands] = syntheticCmiInputs();
    $values['gwa'] = null;
    if ($defect === 'outside') {
        $bands['gwa']['not']['from'] = -20;
        $bands['LOGIC']['not']['from'] = -20;
    } elseif ($defect === 'overlap') {
        $bands['gwa']['less']['from'] = 20;
    } else {
        $bands['gwa']['less']['from'] = 30;
    }
    $result = SyntheticCmiComparisons::for($values, $scales, $bands, [], true);
    expect($result['gwa']['value'])->toBeNull()
        ->and($result['gwa']['category'])->toBeNull()
        ->and($result['gwa']['bands'])->toBe([])
        ->and($result['gwa']['bands_reason'])->toBe('noncontiguous_or_out_of_range_bands');
    if ($defect === 'outside') {
        expect($result['aptitude']['radar']['available'])->toBeFalse();
    }
})->with(['outside', 'overlap', 'gap']);
