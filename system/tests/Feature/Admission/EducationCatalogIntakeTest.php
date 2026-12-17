<?php

use App\Admission\Queries\EducationCatalogIntake;
use App\Admission\Queries\IntakeRequirementsForApplicantQuery;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\ApplicantIdentity;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use App\Models\Foundation\IntakeRequirement;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    seedE2Foundation();
    config(['education_catalogs.intake_enabled' => true]);
});

test('active catalog identity is scoped by institution, category and exact version and snapshots provenance', function (): void {
    $institution = Institution::current();
    $entry = EducationCatalogEntry::query()->create([
        'institution_id' => $institution->getKey(),
        'category' => 'strands',
        'name' => 'Science, Technology, Engineering and Mathematics',
        'acronym' => 'STEM',
        'classification' => 'legacy',
        'aliases' => ['Science track'],
        'is_active' => true,
        'version' => 3,
    ]);
    \Illuminate\Support\Facades\DB::table('education_catalog_source_crosswalks')->insert([
        'institution_id' => $institution->getKey(),
        'education_catalog_entry_id' => $entry->getKey(),
        'source_namespace' => 'application-suggestions.json#shs',
        'source_key' => 'legacy-strand-stem',
        'source_category' => 'strand',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $result = app(EducationCatalogIntake::class)->resolve(
        (int) $institution->getKey(), 'new', (int) $entry->getKey(), 3, 'listed', $entry->name,
    );

    expect($result['education_catalog_entry_id'])->toBe((int) $entry->getKey())
        ->and($result['education_catalog_entry_version'])->toBe(3)
        ->and($result['education_catalog_choice'])->toBe('listed')
        ->and($result['education_catalog_snapshot'])->toMatchArray([
            'id' => (int) $entry->getKey(),
            'version' => 3,
            'label' => $entry->name,
            'acronym' => 'STEM',
            'category' => 'strands',
            'classification' => 'legacy',
        ]);
});
test('listed catalog identity rejects a forged label that does not belong to the selected entry', function (): void {
    $institution = Institution::current();
    $entry = EducationCatalogEntry::query()->create([
        'institution_id' => $institution->getKey(),
        'category' => 'strands',
        'name' => 'Science, Technology, Engineering and Mathematics',
        'acronym' => 'STEM',
        'classification' => 'current',
        'aliases' => [],
        'is_active' => true,
        'version' => 1,
    ]);

    expect(fn () => app(EducationCatalogIntake::class)->resolve(
        (int) $institution->getKey(),
        'new',
        (int) $entry->getKey(),
        1,
        'listed',
        'Forged label',
    ))->toThrow(ValidationException::class);
});


test('catalog identity rejects stale versions, inactive entries, wrong categories and cross-institution collisions', function (): void {
    $institution = Institution::current();
    $entry = EducationCatalogEntry::query()->create([
        'institution_id' => $institution->getKey(),
        'category' => 'strands',
        'name' => 'STEM',
        'acronym' => 'STEM',
        'classification' => 'legacy',
        'aliases' => [],
        'is_active' => true,
        'version' => 2,
    ]);
    $resolver = app(EducationCatalogIntake::class);
    $otherInstitution = Institution::query()->create(['code' => 'OTHER-CATALOG-TEST', 'name' => 'Other catalog institution']);
    $foreignEntry = EducationCatalogEntry::query()->create([
        'institution_id' => $otherInstitution->getKey(),
        'category' => 'strands',
        'name' => 'STEM',
        'acronym' => 'STEM',
        'classification' => 'legacy',
        'aliases' => [],
        'is_active' => true,
        'version' => 2,
    ]);
    expect(fn () => $resolver->resolve((int) $institution->getKey(), 'new', (int) $foreignEntry->getKey(), 2, 'listed', 'STEM'))
        ->toThrow(ValidationException::class);

    foreach ([
        [(int) $entry->getKey(), 1, 'new'],
        [(int) $entry->getKey(), 2, 'transferee'],
    ] as [$id, $version, $type]) {
        expect(fn () => $resolver->resolve((int) $institution->getKey(), $type, $id, $version, 'listed', 'STEM'))
            ->toThrow(ValidationException::class);
    }

    $entry->update(['is_active' => false, 'version' => 3]);
    expect(fn () => $resolver->resolve((int) $institution->getKey(), 'new', (int) $entry->getKey(), 3, 'listed', 'STEM'))
        ->toThrow(ValidationException::class);
});

test('Other retains free text without an identity and ALS discards residual catalog metadata', function (): void {
    $institution = Institution::current();
    $resolver = app(EducationCatalogIntake::class);

    expect($resolver->resolve((int) $institution->getKey(), 'transferee', null, null, 'other', 'My college course'))
        ->toMatchArray([
            'education_catalog_entry_id' => null,
            'education_catalog_entry_version' => null,
            'education_catalog_choice' => 'other',
            'education_catalog_snapshot' => null,
        ])
        ->and($resolver->resolve((int) $institution->getKey(), 'als', 999, 44, 'listed', 'stale'))
        ->toMatchArray([
            'education_catalog_entry_id' => null,
            'education_catalog_entry_version' => null,
            'education_catalog_choice' => null,
            'education_catalog_snapshot' => null,
        ]);
});

test('an oversized historical school address is not silently copied into applicant intake', function (): void {
    $institution = Institution::current();
    $entry = EducationCatalogEntry::query()->create([
        'institution_id' => $institution->id, 'category' => 'schools', 'name' => 'Historical long address school',
        'aliases' => [], 'address' => str_repeat('A', 501), 'is_active' => true, 'version' => 1,
    ]);
    $schools = collect(app(EducationCatalogIntake::class)->forInstitution((int) $institution->id)['schools']);
    $suggestion = $schools->firstWhere('id', $entry->id);
    expect($suggestion['address'])->toBeNull()
        ->and($suggestion['address_requires_manual_entry'])->toBeTrue()
        ->and($entry->fresh()->address)->toBe(str_repeat('A', 501));
});

test('ALS intake resolves its own requirements rather than freshman or transferee requirements', function (): void {
    $institution = Institution::current();
    foreach (['all', 'freshman', 'transferee', 'als'] as $track) {
        IntakeRequirement::query()->create([
            'institution_id' => $institution->id, 'code' => 'SYN-ALS-'.$track,
            'label' => 'Synthetic requirement '.$track, 'applicant_track' => $track,
            'item_kind' => 'document', 'is_mandatory' => true, 'is_active' => true, 'sort_order' => 1,
        ]);
    }
    $labels = collect(app(IntakeRequirementsForApplicantQuery::class)
        ->forApplicantType((int) $institution->id, 'als'))->pluck('label')->all();
    expect($labels)->toContain('Synthetic requirement all', 'Synthetic requirement als')
        ->not->toContain('Synthetic requirement freshman', 'Synthetic requirement transferee');
});
