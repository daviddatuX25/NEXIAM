<?php

use App\AdmissionEngine\Support\CmiDefinition;
use App\AdmissionEngine\Support\SyntheticBenchmarkProfileGenerator;
use App\AdmissionEngine\Support\UnreviewedCmiDefaults;
use App\Foundation\Support\EducationCatalogSourcePackage;
use App\Foundation\Support\TagudinUndergraduateCatalog;
use InvalidArgumentException;

test('every offered program receives a complete deterministic unreviewed proposal', function (): void {
    $catalog = new TagudinUndergraduateCatalog;
    $defaults = app(UnreviewedCmiDefaults::class);
    $sourcePackage = app(EducationCatalogSourcePackage::class)->loadAndValidate();
    $shsNamespace = $sourcePackage['shs_manifest']['source_namespace'];
    $shsKeys = array_values($sourcePackage['shs_manifest']['values']);
    $metrics = ['gwa', 'LOGIC', 'PROFILE_VERBAL', 'PROFILE_QUANT', 'SPATIAL', 'MEMORY', 'LANGUAGE'];
    $relationshipCounts = array_fill_keys(CmiDefinition::CATEGORIES, 0);
    $pathwayCounts = ['new' => 0, 'transferee' => 0];
    $relationshipCount = 0;

    foreach ($catalog->programs() as $program) {
        $first = $defaults->forProgram($program['code']);
        $second = $defaults->forProgram($program['code']);

        expect($first)->toEqual($second)
            ->and($first['draft_proposal']['identity'])->toBe('cmi-unreviewed-default-v1:'.$program['code'])
            ->and($first['draft_proposal']['status'])->toBe('unreviewed')
            ->and($first['draft_proposal']['sources'])->not->toBeEmpty()
            ->and(count($first['draft_proposal']['sources']))->toBeGreaterThan(1)
            ->and($first['draft_proposal']['rationale'])->not->toBeEmpty()
            ->and(array_keys($first['categories']))->toBe(['not', 'less', 'good', 'highly'])
            ->and(array_keys($first['categories']['good']))->toBe($metrics)
            ->and(array_keys($first['weights']))->toBe([...$metrics, 'education_fit'])
            ->and(abs(array_sum($first['weights']) - 1.0))->toBeLessThan(0.000000001)
            ->and($first['education_relationship_proposals'])->not->toBeEmpty();

        foreach ($metrics as $metric) {
            expect($first['categories']['not'][$metric]['from'])->toBe($metric === 'gwa' ? 50 : 0)
                ->and($first['categories']['highly'][$metric]['to'])->toBe(100);
        }

        foreach ($first['education_relationship_proposals'] as $relationship) {
            $isSourceInventoryPair = (
                ($relationship['pathway'] === 'new'
                    && $relationship['source_namespace'] === $shsNamespace
                    && in_array($relationship['source_key'], $shsKeys, true))
                || ($relationship['pathway'] === 'transferee'
                    && str_starts_with($relationship['source_namespace'], 'heida.ched.gov.ph/hei-directory/'))
            );
            if ($isSourceInventoryPair) {
                continue;
            }
            $expectedNamespace = $relationship['pathway'] === 'new'
                ? 'application-suggestions.json#shs'
                : 'application-suggestions.json#programs';
            expect($relationship['source_namespace'])->toBe($expectedNamespace)
                ->and($relationship['source_key'])->not->toBeEmpty()
                ->and($relationship['category'])->toBeIn(CmiDefinition::CATEGORIES)
                ->and($relationship['status'])->toBe('unreviewed')
                ->and($relationship['rationale'])->not->toBeEmpty()
                ->and($relationship['sources'])->not->toBeEmpty()
                ->and($relationship['assumptions'])->not->toBeEmpty();
            $relationshipCounts[$relationship['category']]++;
            $pathwayCounts[$relationship['pathway']]++;
            $relationshipCount++;
        }
    }

    expect($relationshipCount)->toBe(27)
        ->and($pathwayCounts)->toBe(['new' => 14, 'transferee' => 13])
        ->and($relationshipCounts)->toBe(['not' => 0, 'less' => 5, 'good' => 8, 'highly' => 14]);

    $reviewedLegacyTransfereePairs = [
        'BSEntrep' => ['program-entrepreneurship' => 'good'],
        'BPA' => ['program-business-administration' => 'less'],
        'BA-EL' => ['program-secondary-education' => 'less'],
        'BA-Psych' => ['program-business-administration' => 'less'],
        'BASS' => ['program-secondary-education' => 'less'],
    ];
    foreach ($reviewedLegacyTransfereePairs as $programCode => $proposals) {
        foreach ($proposals as $sourceKey => $category) {
            $proposal = collect($defaults->forProgram($programCode)['education_relationship_proposals'])
                ->first(static fn (array $row): bool => $row['pathway'] === 'transferee'
                    && $row['source_namespace'] === 'application-suggestions.json#programs'
                    && $row['source_key'] === $sourceKey);
            expect($proposal)->not->toBeNull()
                ->and($proposal['category'])->toBe($category)
                ->and($proposal['status'])->toBe('unreviewed')
                ->and($proposal['rationale'])->toMatch('/\ABasis: provisional inference\./')
                ->and($proposal['rationale'])->toContain('Missing evidence:')
                ->and($proposal['sources'])->not->toBeEmpty();
        }
    }

    $bpedPriorIdentity = collect($defaults->forProgram('BPEd')['education_relationship_proposals'])
        ->first(static fn (array $proposal): bool => $proposal['pathway'] === 'transferee');
    expect($bpedPriorIdentity)->toMatchArray([
        'source_namespace' => 'application-suggestions.json#programs',
        'source_key' => 'program-elementary-education',
        'category' => 'less',
        'status' => 'unreviewed',
    ]);
    expect($bpedPriorIdentity['rationale'])->toContain('Moderate contextual overlap')
        ->and($bpedPriorIdentity['rationale'])->toContain('Basis: provisional inference.');
    expect($bpedPriorIdentity['sources'])->toContain('https://ro11.ched.gov.ph/programs-inventory/');
    expect($bpedPriorIdentity['sources'])->toContain('https://legacy.ched.gov.ph/wp-content/uploads/2017/11/CMO-No.-74-s.-2017.pdf');
    expect($bpedPriorIdentity['sources'])->toContain('https://legacy.ched.gov.ph/wp-content/uploads/2017/11/CMO-No.-80-s.-2017.pdf');
});

test('default education mappings cover every exact SHS and HEIDA pair with honest unreviewed proposals', function (): void {
    $programs = (new TagudinUndergraduateCatalog)->programs();
    $sourcePackage = app(EducationCatalogSourcePackage::class)->loadAndValidate();
    $defaults = app(UnreviewedCmiDefaults::class);
    $shsNamespace = $sourcePackage['shs_manifest']['source_namespace'];
    $shsKeys = array_values($sourcePackage['shs_manifest']['values']);
    $expectedTiers = [
        'BSEd' => ['not' => 100, 'less' => 388, 'good' => 45, 'highly' => 31],
        'BSEd-Eng' => ['not' => 449, 'less' => 110, 'good' => 5, 'highly' => 0],
        'BSEd-Math' => ['not' => 478, 'less' => 83, 'good' => 3, 'highly' => 0],
        'BEEd' => ['not' => 72, 'less' => 416, 'good' => 58, 'highly' => 18],
        'BPEd' => ['not' => 460, 'less' => 94, 'good' => 5, 'highly' => 5],
        'BSBA' => ['not' => 386, 'less' => 58, 'good' => 87, 'highly' => 33],
        'BSEntrep' => ['not' => 367, 'less' => 73, 'good' => 112, 'highly' => 12],
        'BPA' => ['not' => 489, 'less' => 48, 'good' => 19, 'highly' => 8],
        'BSIT' => ['not' => 429, 'less' => 97, 'good' => 31, 'highly' => 7],
        'BSMath' => ['not' => 386, 'less' => 169, 'good' => 3, 'highly' => 6],
        'BA-EL' => ['not' => 519, 'less' => 31, 'good' => 1, 'highly' => 13],
        'BA-Psych' => ['not' => 111, 'less' => 441, 'good' => 0, 'highly' => 12],
        'BASS' => ['not' => 259, 'less' => 259, 'good' => 46, 'highly' => 0],
    ];
    $reviewedExistingShsPairs = [
        'BSEd' => ['legacy-strand-gas' => 'less'],
        'BSEd-Eng' => ['legacy-strand-humss' => 'less'],
        'BSEd-Math' => ['legacy-strand-stem' => 'good'],
        'BEEd' => ['legacy-strand-gas' => 'less'],
        'BPEd' => ['legacy-track-sports' => 'good', 'legacy-strand-stem' => 'less'],
        'BSBA' => ['legacy-strand-abm' => 'good'],
        'BSEntrep' => ['legacy-strand-abm' => 'good'],
        'BPA' => ['legacy-strand-humss' => 'good'],
        'BSIT' => ['legacy-strand-stem' => 'less'],
        'BSMath' => ['legacy-strand-stem' => 'highly'],
        'BA-EL' => ['legacy-strand-humss' => 'good'],
        'BA-Psych' => ['legacy-strand-humss' => 'less'],
        'BASS' => ['legacy-strand-humss' => 'good'],
    ];
    $relationshipsByProgram = [];
    $sourcePairTotal = 0;

    foreach ($programs as $program) {
        $relationships = $defaults->forProgram($program['code'])['education_relationship_proposals'];
        $relationshipsByProgram[$program['code']] = $relationships;
        $sourcePairs = array_values(array_filter($relationships, static fn (array $proposal): bool => (
            ($proposal['pathway'] === 'new'
                && $proposal['source_namespace'] === $shsNamespace
                && in_array($proposal['source_key'], $shsKeys, true))
            || ($proposal['pathway'] === 'transferee'
                && str_starts_with($proposal['source_namespace'], 'heida.ched.gov.ph/hei-directory/'))
        )));
        $expectedIdentities = [];
        foreach ($shsKeys as $sourceKey) {
            $expectedIdentities[] = "new\0{$shsNamespace}\0{$sourceKey}";
        }
        foreach ($sourcePackage['records'] as $record) {
            $expectedIdentities[] = "transferee\0{$record['source_namespace']}\0{$record['source_key']}";
        }
        $actualIdentities = array_map(
            static fn (array $proposal): string => $proposal['pathway']."\0".$proposal['source_namespace']."\0".$proposal['source_key'],
            $sourcePairs,
        );
        sort($expectedIdentities);
        sort($actualIdentities);
        expect($actualIdentities)->toBe($expectedIdentities)
            ->and(count($sourcePairs))->toBe(564);

        $tierCounts = array_fill_keys(CmiDefinition::CATEGORIES, 0);
        foreach ($sourcePairs as $proposal) {
            expect($proposal['category'])->toBeIn(CmiDefinition::CATEGORIES)
                ->and($proposal['status'])->toBe('unreviewed')
                ->and($proposal['rationale'])->toMatch('/\ABasis: (cited curriculum|general domain knowledge|provisional inference)\./')
                ->and($proposal['rationale'])->toContain('Missing evidence:')
                ->and($proposal['sources'])->not->toBeEmpty()
                ->and($proposal['assumptions'])->toContain('Low means limited alignment, not missing evidence, an unknown state, or a penalty.');
            $tierCounts[$proposal['category']]++;
        }
        expect($tierCounts)->toBe($expectedTiers[$program['code']]);

        foreach ($reviewedExistingShsPairs[$program['code']] as $sourceKey => $category) {
            $proposal = collect($sourcePairs)->first(static fn (array $row): bool => $row['pathway'] === 'new'
                && $row['source_namespace'] === $shsNamespace
                && $row['source_key'] === $sourceKey);
            expect($proposal['category'])->toBe($category);
        }

        $sourcePairTotal += count($sourcePairs);
    }

    expect(count($programs))->toBe(13)
        ->and($sourcePackage['shs_count'])->toBe(14)
        ->and($sourcePackage['record_count'])->toBe(550)
        ->and($sourcePairTotal)->toBe(7332);

    $duplicateTitle = collect($sourcePackage['records'])
        ->groupBy('title')
        ->first(static fn ($records): bool => $records->count() > 1);
    $duplicateKeys = $duplicateTitle->pluck('source_key')->all();
    $duplicateProposals = collect($relationshipsByProgram['BSIT'])
        ->filter(static fn (array $proposal): bool => $proposal['pathway'] === 'transferee'
            && in_array($proposal['source_key'], $duplicateKeys, true))
        ->map(static fn (array $proposal): string => $proposal['source_namespace']."\0".$proposal['source_key'])
        ->sort()
        ->values()
        ->all();
    $expectedDuplicateIdentities = $duplicateTitle
        ->map(static fn (array $record): string => $record['source_namespace']."\0".$record['source_key'])
        ->sort()
        ->values()
        ->all();
    expect(count($duplicateKeys))->toBeGreaterThan(1)
        ->and($duplicateProposals)->toBe($expectedDuplicateIdentities);

    $reviewedLegacyTransfereePairs = [
        'BSEntrep' => ['program-entrepreneurship' => 'good'],
        'BPA' => ['program-business-administration' => 'less'],
        'BA-EL' => ['program-secondary-education' => 'less'],
        'BA-Psych' => ['program-business-administration' => 'less'],
        'BASS' => ['program-secondary-education' => 'less'],
    ];
    foreach ($reviewedLegacyTransfereePairs as $programCode => $proposals) {
        foreach ($proposals as $sourceKey => $category) {
            $proposal = collect($relationshipsByProgram[$programCode])
                ->first(static fn (array $row): bool => $row['pathway'] === 'transferee'
                    && $row['source_namespace'] === 'application-suggestions.json#programs'
                    && $row['source_key'] === $sourceKey);
            expect($proposal)->not->toBeNull()
                ->and($proposal['category'])->toBe($category)
                ->and($proposal['status'])->toBe('unreviewed')
                ->and($proposal['rationale'])->toMatch('/\ABasis: provisional inference\./')
                ->and($proposal['rationale'])->toContain('Missing evidence:');
        }
    }

    $bpedPriorIdentity = collect($relationshipsByProgram['BPEd'])
        ->first(static fn (array $proposal): bool => $proposal['pathway'] === 'transferee'
            && $proposal['source_namespace'] === 'application-suggestions.json#programs');
    expect($bpedPriorIdentity)->toMatchArray([
        'source_key' => 'program-elementary-education',
        'category' => 'less',
        'status' => 'unreviewed',
    ]);
    expect($bpedPriorIdentity['rationale'])->toContain('Moderate contextual overlap')
        ->and($bpedPriorIdentity['sources'])->toContain('https://ro11.ched.gov.ph/programs-inventory/')
        ->and($bpedPriorIdentity['sources'])->toContain('https://legacy.ched.gov.ph/wp-content/uploads/2017/11/CMO-No.-74-s.-2017.pdf')
        ->and($bpedPriorIdentity['sources'])->toContain('https://legacy.ched.gov.ph/wp-content/uploads/2017/11/CMO-No.-80-s.-2017.pdf');
});

test('default proposal categories are consumable by the existing bounded synthetic generator', function (): void {
    $proposal = app(UnreviewedCmiDefaults::class)->forProgram('BSEd-Math');
    $result = app(SyntheticBenchmarkProfileGenerator::class)->generate(
        ['categories' => $proposal['categories'], 'weights' => $proposal['weights'], 'profiles' => []],
        ['pathway' => 'new', 'include_synthetic_education' => false, 'mixed_patterns' => []],
        '123e4567-e89b-42d3-a456-426614174000',
        str_repeat('a', 64),
    );

    expect($result['candidate_count'])->toBe(12)
        ->and($result['generator_identity'])->toBe('synthetic-quarter-v1');
});

test('unknown or missing offered program codes are refused', function (): void {
    $defaults = app(UnreviewedCmiDefaults::class);

    expect(fn () => $defaults->forProgram('NOT-A-CATALOG-CODE'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $defaults->forProgram(''))->toThrow(InvalidArgumentException::class);
});
