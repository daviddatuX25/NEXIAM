<?php

use App\AdmissionEngine\Support\BenchmarkEducationProposalCompletion;
use App\AdmissionEngine\Support\UnreviewedCmiDefaults;

test('legacy STEM has a distinct nonnull unreviewed proposal for BPEd and BSIT', function (string $programCode): void {
    $proposal = app(UnreviewedCmiDefaults::class)->forProgram($programCode);
    $stem = collect($proposal['education_relationship_proposals'])->filter(
        fn (array $row): bool => $row['pathway'] === 'new'
            && $row['source_namespace'] === 'application-suggestions.json#shs'
            && $row['source_key'] === 'legacy-strand-stem',
    )->sole();

    expect($stem['category'])->toBeIn(['not', 'less', 'good', 'highly'])
        ->and($stem['status'])->toBe('unreviewed');
})->with(['BPEd', 'BSIT']);

test('education completion preserves custom judgments and all unrelated draft content', function (): void {
    $current = app(UnreviewedCmiDefaults::class)->forProgram('BSIT');
    $current['education_relationship_proposals'] = array_values(array_filter(
        $current['education_relationship_proposals'],
        fn (array $row): bool => $row['source_key'] !== 'legacy-strand-stem',
    ));
    $current['education_relationship_proposals'][0]['category'] = 'less';
    $current['education_relationship_proposals'][0]['rationale'] = 'Staff custom judgment that must survive proposal completion.';
    $current['draft_proposal']['rationale'] = 'Staff-owned proposal rationale.';
    $before = $current;

    $preview = app(BenchmarkEducationProposalCompletion::class)->preview('BSIT', $current);
    $retained = collect($preview['content']['education_relationship_proposals'])->firstWhere(
        'source_key',
        $before['education_relationship_proposals'][0]['source_key'],
    );

    expect($retained)->toBe($before['education_relationship_proposals'][0])
        ->and(array_diff_key($preview['content'], ['education_relationship_proposals' => true]))->toBe(
            array_diff_key($before, ['education_relationship_proposals' => true]),
        )
        ->and($preview['added'])->toBe([[
            'pathway' => 'new',
            'source_namespace' => 'application-suggestions.json#shs',
            'source_key' => 'legacy-strand-stem',
        ]])
        ->and(app(BenchmarkEducationProposalCompletion::class)->preview('BSIT', $preview['content'])['added'])->toBe([]);
});

test('completion never overwrites an explicit Unknown relationship', function (): void {
    $current = app(UnreviewedCmiDefaults::class)->forProgram('BPEd');
    foreach ($current['education_relationship_proposals'] as &$relationship) {
        if ($relationship['source_key'] === 'legacy-strand-stem') {
            $relationship['category'] = null;
            $relationship['rationale'] = 'Unknown retained after explicit staff review.';
        }
    }
    unset($relationship);

    $preview = app(BenchmarkEducationProposalCompletion::class)->preview('BPEd', $current);

    expect($preview['content'])->toBe($current)
        ->and($preview['added'])->toBe([]);
});
