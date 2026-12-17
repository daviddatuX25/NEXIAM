<?php

use App\AdmissionEngine\Support\SyntheticBenchmarkProfileGenerator;
use InvalidArgumentException;

function syntheticGeneratorFixture(): array
{
    $metrics = ['gwa', 'LOGIC', 'PROFILE_VERBAL', 'PROFILE_QUANT', 'SPATIAL', 'MEMORY', 'LANGUAGE'];
    $content = ['categories' => [], 'weights' => array_fill_keys([...$metrics, 'education_fit'], 0.125), 'profiles' => []];
    foreach (['not', 'less', 'good', 'highly'] as $index => $category) {
        foreach ($metrics as $metric) {
            $content['categories'][$category][$metric] = ['from' => $index * 10, 'to' => ($index + 1) * 10];
        }
    }
    $settings = ['pathway' => 'new', 'include_synthetic_education' => true, 'mixed_patterns' => []];

    return [$content, $settings];
}

test('synthetic generator uses exact coordinated anchors and six-decimal weighted targets', function (): void {
    [$content, $settings] = syntheticGeneratorFixture();
    $result = app(SyntheticBenchmarkProfileGenerator::class)->generate(
        $content,
        $settings,
        '123e4567-e89b-42d3-a456-426614174000',
        str_repeat('a', 64),
    );

    expect($result['generator_identity'])->toBe('synthetic-quarter-v1')
        ->and($result['candidate_count'])->toBe(12)
        ->and($result['candidates'][0]['values']['gwa'])->toEqual(0)
        ->and($result['candidates'][0]['target_y'])->toBe(0.015625)
        ->and($result['candidates'][1]['values']['gwa'])->toEqual(5)
        ->and($result['candidates'][1]['target_y'])->toBe(0.125)
        ->and($result['candidates'][2]['values']['gwa'])->toEqual(10)
        ->and($result['candidates'][3]['target_y'])->toBe(0.265625)
        ->and($result['candidates'][0]['generation']['anchor'])->toBe('lower');
});

test('synthetic generator preserves all requested mixed candidates up to the 108 row limit', function (): void {
    [$content, $settings] = syntheticGeneratorFixture();
    $metrics = ['gwa', 'LOGIC', 'PROFILE_VERBAL', 'PROFILE_QUANT', 'SPATIAL', 'MEMORY', 'LANGUAGE'];
    foreach (range(1, 32) as $index) {
        $digits = [];
        $remaining = $index;
        foreach ($metrics as $metric) {
            $digits[$metric] = ['not', 'less', 'good', 'highly'][$remaining % 4];
            $remaining = intdiv($remaining, 4);
        }
        $settings['mixed_patterns'][] = [
            'name' => 'Mixed '.$index,
            'categories' => $digits,
            'education_category' => 'good',
        ];
    }
    $result = app(SyntheticBenchmarkProfileGenerator::class)->generate(
        $content,
        $settings,
        '123e4567-e89b-42d3-a456-426614174000',
        str_repeat('b', 64),
    );

    expect($result['candidate_count'])->toBe(108)
        ->and(count($result['candidates']))->toBe(108);
});

test('diagnostics hold invalid targets but preserve a valid target across a reported band gap', function (): void {
    [$content, $settings] = syntheticGeneratorFixture();
    foreach (['gwa', 'LOGIC', 'PROFILE_VERBAL', 'PROFILE_QUANT', 'SPATIAL', 'MEMORY', 'LANGUAGE'] as $metric) {
        $content['categories']['less'][$metric]['from'] = 12;
    }
    $content['categories']['highly']['LANGUAGE']['from'] = 30;
    $content['categories']['highly']['LANGUAGE']['to'] = 30;
    $result = app(SyntheticBenchmarkProfileGenerator::class)->generate(
        $content,
        $settings,
        '123e4567-e89b-42d3-a456-426614174000',
        str_repeat('c', 64),
    );

    expect($result['candidates'][0]['target_y'])->toBe(0.015625)
        ->and($result['candidates'][0]['generation']['issues'])->toContain('gap_between_bands:gwa:less')
        ->and($result['candidates'][0]['can_add'])->toBeTrue()
        ->and($result['candidates'][9]['target_y'])->toBeNull()
        ->and($result['candidates'][9]['generation']['issues'])->toContain('zero_width_band:LANGUAGE:highly');
});

test('diagnostics hold invalid, reversed, overlapping and rounded-outside bands', function (): void {
    [$content, $settings] = syntheticGeneratorFixture();
    $content['categories']['not']['gwa'] = ['from' => 10, 'to' => 0];
    $content['categories']['less']['LOGIC'] = ['from' => 5, 'to' => 15];
    $content['categories']['highly']['SPATIAL'] = ['from' => 1.001, 'to' => 1.004];
    $content['categories']['good']['MEMORY'] = ['from' => null, 'to' => 25];
    $content['categories']['good']['LANGUAGE'] = ['from' => INF, 'to' => 35];
    $result = app(SyntheticBenchmarkProfileGenerator::class)->generate(
        $content,
        $settings,
        '123e4567-e89b-42d3-a456-426614174000',
        str_repeat('d', 64),
    );

    expect($result['candidates'][0]['generation']['issues'])->toContain('reversed_band:gwa:not')
        ->and($result['candidates'][0]['generation']['issues'])->toContain('overlapping_band:LOGIC:less')
        ->and($result['candidates'][10]['generation']['issues'])->toContain('rounded_midpoint_outside_band:SPATIAL:highly')
        ->and($result['candidates'][7]['generation']['issues'])->toContain('missing_band:MEMORY:good')
        ->and($result['candidates'][7]['generation']['issues'])->toContain('invalid_band:LANGUAGE:good')
        ->and($result['candidates'][10]['target_y'])->toBeNull();
});

test('invalid weights and non-applicable education hold targets with explicit diagnostics', function (): void {
    [$content, $settings] = syntheticGeneratorFixture();
    $content['weights']['gwa'] = -0.125;
    $settings['pathway'] = 'als';
    $result = app(SyntheticBenchmarkProfileGenerator::class)->generate(
        $content,
        $settings,
        '123e4567-e89b-42d3-a456-426614174000',
        str_repeat('e', 64),
    );

    expect($result['settings']['include_synthetic_education'])->toBeFalse()
        ->and($result['candidates'][0]['target_y'])->toBeNull()
        ->and($result['candidates'][0]['generation']['issues'])->toContain('invalid_weights')
        ->and($result['candidates'][0]['generation']['issues'])->toContain('als_not_applicable');
});

test('synthetic generator rejects incomplete or duplicate mixed patterns and excess rows', function (): void {
    [$content, $settings] = syntheticGeneratorFixture();
    $settings['mixed_patterns'] = [[
        'categories' => array_fill_keys(['gwa', 'LOGIC', 'PROFILE_VERBAL', 'PROFILE_QUANT', 'SPATIAL', 'MEMORY', 'LANGUAGE'], 'not'),
    ]];

    expect(fn () => app(SyntheticBenchmarkProfileGenerator::class)->generate(
        $content, $settings, '123e4567-e89b-42d3-a456-426614174000', str_repeat('d', 64),
    ))->toThrow(InvalidArgumentException::class);
});

test('duplicate vectors are marked across the complete preview universe including the first occurrence', function (): void {
    [$content, $settings] = syntheticGeneratorFixture();
    $result = app(SyntheticBenchmarkProfileGenerator::class)->generate(
        $content, $settings, '123e4567-e89b-42d3-a456-426614174000', str_repeat('a', 64),
    );

    expect($result['candidates'][2]['values'])->toBe($result['candidates'][3]['values'])
        ->and($result['candidates'][2]['generation']['issues'])->toContain('duplicate_numeric_values')
        ->and($result['candidates'][3]['generation']['issues'])->toContain('duplicate_numeric_values')
        ->and($result['candidates'][0]['generation']['issues'])->toBe([]);
});

test('synthetic category order rejects disjoint intervals assigned in reversed ordinal order', function (): void {
    [$content, $settings] = syntheticGeneratorFixture();
    foreach (array_keys($content['categories']['not']) as $metric) {
        $content['categories']['not'][$metric] = ['from' => 30, 'to' => 40];
        $content['categories']['highly'][$metric] = ['from' => 0, 'to' => 10];
    }
    $result = app(SyntheticBenchmarkProfileGenerator::class)->generate(
        $content, $settings, '123e4567-e89b-42d3-a456-426614174000', str_repeat('a', 64),
    );

    expect($result['candidates'][0]['target_y'])->toBeNull()
        ->and($result['candidates'][9]['target_y'])->toBeNull();
});

test('an earlier gap does not hide a later overlap between adjacent categories', function (): void {
    [$content, $settings] = syntheticGeneratorFixture();
    $content['categories']['less']['LOGIC'] = ['from' => 12, 'to' => 18];
    $content['categories']['good']['LOGIC'] = ['from' => 15, 'to' => 25];
    $result = app(SyntheticBenchmarkProfileGenerator::class)->generate(
        $content, $settings, '123e4567-e89b-42d3-a456-426614174000', str_repeat('a', 64),
    );

    expect($result['candidates'][3]['generation']['issues'])->toContain('overlapping_band:LOGIC:good')
        ->and($result['candidates'][6]['generation']['issues'])->toContain('overlapping_band:LOGIC:less')
        ->and($result['candidates'][3]['target_y'])->toBeNull()
        ->and($result['candidates'][0]['target_y'])->toBe(0.015625);
});

test('large integer endpoints remain exact and unsafe interpolation is held without merging nearby vectors', function (): void {
    [$content, $settings] = syntheticGeneratorFixture();
    $content['categories']['not']['gwa'] = ['from' => 9007199254740993, 'to' => 9007199254740995];
    $sourceValues = array_fill_keys(array_keys($content['categories']['not']), 0);
    $sourceValues['gwa'] = 9007199254740992;
    $content['profiles'] = ['source' => ['values' => $sourceValues]];
    $result = app(SyntheticBenchmarkProfileGenerator::class)->generate(
        $content, $settings, '123e4567-e89b-42d3-a456-426614174000', str_repeat('a', 64),
    );

    expect($result['candidates'][0]['values']['gwa'])->toBe(9007199254740993)
        ->and($result['candidates'][0]['display_values']['gwa'])->toBe('9007199254740993')
        ->and($result['candidates'][2]['generation']['original_values']['gwa'])->toBe(9007199254740995)
        ->and($result['candidates'][0]['target_y'])->toBeNull()
        ->and($result['candidates'][0]['generation']['issues'])->toContain('non_representable_span:gwa:not')
        ->and($result['candidates'][0]['generation']['issues'])->not->toContain('duplicate_numeric_values')
        ->and($result['candidates'][0]['can_add'])->toBeFalse()
        ->and($result['candidates'][1]['values']['gwa'])->toBeNull();
});

test('unsafe endpoints cannot be added even when their interval is reversed or zero width', function (int $from, int $to, string $geometryIssue): void {
    [$content, $settings] = syntheticGeneratorFixture();
    $content['categories']['not']['gwa'] = ['from' => $from, 'to' => $to];
    $result = app(SyntheticBenchmarkProfileGenerator::class)->generate(
        $content, $settings, '123e4567-e89b-42d3-a456-426614174000', str_repeat('a', 64),
    );
    foreach ([0, 2] as $index) {
        expect($result['candidates'][$index]['can_add'])->toBeFalse()
            ->and($result['candidates'][$index]['target_y'])->toBeNull()
            ->and($result['candidates'][$index]['generation']['issues'])->toContain($geometryIssue.':gwa:not', 'non_representable_span:gwa:not');
    }
})->with([
    'zero width' => [9007199254740993, 9007199254740993, 'zero_width_band'],
    'reversed' => [9007199254740995, 9007199254740993, 'reversed_band'],
]);

test('numerically equal integer and decimal endpoints report zero width and hold the target', function (): void {
    [$content, $settings] = syntheticGeneratorFixture();
    $content['categories']['not']['gwa'] = ['from' => 1, 'to' => 1.0];
    $result = app(SyntheticBenchmarkProfileGenerator::class)->generate(
        $content, $settings, '123e4567-e89b-42d3-a456-426614174000', str_repeat('a', 64),
    );

    expect($result['candidates'][0]['target_y'])->toBeNull()
        ->and($result['candidates'][0]['generation']['issues'])->toContain('zero_width_band:gwa:not');
});
