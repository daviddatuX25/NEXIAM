<?php

use App\Foundation\Support\EducationCatalogSourcePackage;
use Illuminate\Support\Facades\File;
use RuntimeException;

function copyEducationCatalogSourceFixture(): string
{
    $directory = sys_get_temp_dir().'/nexiam-cmi-source-validator-'.bin2hex(random_bytes(8));
    File::ensureDirectoryExists($directory);
    $files = [
        'ched-bachelor-programs.json',
        'education-intake-choices.json',
        'application-suggestions.json',
        'heida-regional-directory-capture.html',
        ...array_map(static fn (int $region): string => "heida-capture-region-{$region}.html", [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 16, 17, 18, 19]),
    ];
    foreach ($files as $file) {
        File::copy(database_path('data/'.$file), $directory.'/'.$file);
    }

    return $directory;
}

it('validates exact source observations and preserves ambiguous degree exclusions for callers', function (): void {
    $validated = app(EducationCatalogSourcePackage::class)->loadAndValidate();
    $excludedNursing = collect($validated['exclusions'])->firstWhere('title', 'Nursing');
    $duplicateTitle = $validated['title_collisions'][0];

    expect($validated['record_count'])->toBe(550)
        ->and($validated['exclusion_count'])->toBe(443)
        ->and($validated['region_count'])->toBe(18)
        ->and($validated['shs_count'])->toBe(14)
        ->and($validated['scope_status'])->toBe('observed_reference_not_nationally_complete')
        ->and($excludedNursing)->not->toBeNull()
        ->and($excludedNursing['exclusion_reason'])->toContain('rather than inferring degree level')
        ->and($duplicateTitle['disposition'])->toContain('not an identity merge')
        ->and(array_unique(array_column($duplicateTitle['observations'], 'source_key')))->toHaveCount(count($duplicateTitle['observations']));
});
it('exposes fixed SHS identities from the shared manifest reader', function (): void {
    $manifest = app(App\Foundation\Support\EducationIntakeChoiceManifest::class)->shs();

    expect($manifest['source_namespace'])->toBe('application-suggestions.json#shs')
        ->and($manifest['values'])->toHaveCount(14)
        ->and($manifest['values']['STEM'])->toBe('legacy-strand-stem')
        ->and($manifest['values']['MARITIME'])->toBe('legacy-pathway-maritime');
});


it('rejects a source selector capture whose retained fragment no longer matches its hash', function (): void {
    $directory = copyEducationCatalogSourceFixture();

    try {
        file_put_contents($directory.'/heida-capture-region-1.html', file_get_contents($directory.'/heida-capture-region-1.html').' ');

        expect(fn () => (new EducationCatalogSourcePackage($directory))->loadAndValidate())
            ->toThrow(RuntimeException::class);
    } finally {
        File::deleteDirectory($directory);
    }
});

it('rejects repeated exact source identities even when duplicate titles remain legitimate observations', function (): void {
    $directory = copyEducationCatalogSourceFixture();

    try {
        $path = $directory.'/ched-bachelor-programs.json';
        $package = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $package['records'][1]['source_key'] = $package['records'][0]['source_key'];
        $package['records'][1]['source_namespace'] = $package['records'][0]['source_namespace'];
        file_put_contents($path, json_encode($package, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)."\n");

        expect(fn () => (new EducationCatalogSourcePackage($directory))->loadAndValidate())
            ->toThrow(RuntimeException::class);
    } finally {
        File::deleteDirectory($directory);
    }
});

it('rejects a changed exact fixed-choice crosswalk instead of resolving by label', function (): void {
    $directory = copyEducationCatalogSourceFixture();

    try {
        $path = $directory.'/education-intake-choices.json';
        $choices = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $choices['shs'][0]['sourceKey'] = 'lookalike-label-with-different-source-identity';
        file_put_contents($path, json_encode($choices, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)."\n");

        expect(fn () => (new EducationCatalogSourcePackage($directory))->loadAndValidate())
            ->toThrow(RuntimeException::class);
    } finally {
        File::deleteDirectory($directory);
    }
});

it('rejects an authoritative completeness claim even when prose says otherwise', function (): void {
    $directory = copyEducationCatalogSourceFixture();

    try {
        $path = $directory.'/ched-bachelor-programs.json';
        $package = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $package['metadata']['scopeClaims']['national_complete'] = true;
        file_put_contents($path, json_encode($package, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)."\n");

        expect(fn () => (new EducationCatalogSourcePackage($directory))->loadAndValidate())
            ->toThrow(RuntimeException::class);
    } finally {
        File::deleteDirectory($directory);
    }
});

it('accepts truthful summary rephrasing while preserving typed scope and exact source evidence', function (): void {
    $directory = copyEducationCatalogSourceFixture();

    try {
        $path = $directory.'/ched-bachelor-programs.json';
        $package = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $package['metadata']['scope'] = 'An observed set of public titles, not a verified offer register.';
        file_put_contents($path, json_encode($package, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)."\n");

        expect((new EducationCatalogSourcePackage($directory))->loadAndValidate()['record_count'])->toBe(550);
    } finally {
        File::deleteDirectory($directory);
    }
});

it('rejects primary-source records without valid HTTPS URLs and retrieval dates', function (): void {
    $directory = copyEducationCatalogSourceFixture();

    try {
        $path = $directory.'/ched-bachelor-programs.json';
        $package = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $package['metadata']['primarySources'][0]['url'] = 'http://heida.ched.gov.ph/';
        $package['metadata']['primarySources'][0]['retrievedAt'] = 'not-a-date';
        file_put_contents($path, json_encode($package, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)."\n");

        expect(fn () => (new EducationCatalogSourcePackage($directory))->loadAndValidate())
            ->toThrow(RuntimeException::class);
    } finally {
        File::deleteDirectory($directory);
    }
});

it('rejects promotion of an ambiguous non-bachelor title into the bachelor record set', function (): void {
    $directory = copyEducationCatalogSourceFixture();

    try {
        $path = $directory.'/ched-bachelor-programs.json';
        $package = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $ambiguous = collect($package['exclusions'])->firstWhere('title', 'Nursing');
        $ambiguous['qualification_level'] = 'bachelor';
        $package['records'][] = $ambiguous;
        file_put_contents($path, json_encode($package, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)."\n");

        expect(fn () => (new EducationCatalogSourcePackage($directory))->loadAndValidate())
            ->toThrow(RuntimeException::class);
    } finally {
        File::deleteDirectory($directory);
    }
});
