<?php

use App\AdmissionEngine\Support\BenchmarkEducationCoverage;
use App\AdmissionEngine\Support\UnreviewedCmiDefaults;

it('does not transfer a relationship between same-name choices with distinct source identities', function (): void {
    $content = app(UnreviewedCmiDefaults::class)->forProgram('BSIT');
    $choices = [
        ['id' => 11, 'version' => 3, 'label' => 'STEM', 'category' => 'strands', 'source' => 'application-suggestions.json#shs', 'source_key' => 'legacy-strand-stem'],
        ['id' => 12, 'version' => 1, 'label' => 'STEM', 'category' => 'strands', 'source' => 'different-observation', 'source_key' => 'legacy-strand-stem'],
    ];

    $coverage = app(BenchmarkEducationCoverage::class)->forChoices($content, $choices);

    expect($coverage[0]['state'])->toBe('assigned')
        ->and($coverage[0]['category'])->toBeIn(['not', 'less', 'good', 'highly'])
        ->and($coverage[1]['state'])->toBe('unassigned')
        ->and($coverage[1]['category'])->toBeNull();
});

it('keeps explicit Unknown separate from an unassigned pair and does not rate classification metadata', function (): void {
    $content = app(UnreviewedCmiDefaults::class)->forProgram('BPEd');
    foreach ($content['education_relationship_proposals'] as &$relationship) {
        if ($relationship['source_key'] === 'legacy-strand-stem') {
            $relationship['category'] = null;
            $relationship['rationale'] = 'Staff explicitly retained Unknown pending evidence.';
        }
    }
    unset($relationship);
    $choices = [
        ['id' => 11, 'version' => 3, 'label' => 'STEM', 'category' => 'strands', 'source' => 'application-suggestions.json#shs', 'source_key' => 'legacy-strand-stem'],
        ['id' => 13, 'version' => 1, 'label' => 'Bachelor of Physical Education', 'category' => 'previous_courses', 'source' => 'observed-source', 'source_key' => 'bped', 'discipline_code' => 'education', 'qualification_level' => 'bachelor'],
    ];

    $coverage = app(BenchmarkEducationCoverage::class)->forChoices($content, $choices);

    expect($coverage[0]['state'])->toBe('unknown')
        ->and($coverage[0]['category'])->toBeNull()
        ->and($coverage[0]['rationale'])->toBe('Staff explicitly retained Unknown pending evidence.')
        ->and($coverage[1]['state'])->toBe('unassigned')
        ->and($coverage[1]['category'])->toBeNull();
});
