<?php

use App\Authorization\CapabilityCatalog;
use App\Models\Admission\AdmissionAttempt;
use App\Models\User;

test('registrar correction round trip preserves the ICAT typed intake fields', function (): void {
    seedE2Foundation();
    $submission = submitSyntheticApplicant('icat-roundtrip@example.test');
    $attempt = $submission['attempt'];
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();

    $attempt->forceFill([
        'lrn' => '012345678901',
        'place_of_birth' => 'Tagudin',
        'citizenship' => 'Filipino',
        'religion' => 'Catholic',
        'campus_preference_1' => 'Tagudin',
        'campus_preference_2' => 'Candon',
    ])->save();
    $attempt->identity->forceFill(['lrn' => '012345678901'])->save();

    actingAsAdmissionSupportStaff($this, $registrar)
        ->post(route('admissions.correct', $attempt), [
            'expected_version' => (int) $attempt->version,
            'correction_notes' => 'Corrected contact information.',
            'contact_email' => 'icat-fixed@example.test',
            'program_preference_1_code' => $attempt->program_preference_1_code,
            'program_preference_2_code' => $attempt->program_preference_2_code,
            'strand' => $attempt->strand,
            'applicant_type' => $attempt->applicant_type,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $corrected = $attempt->fresh(['identity']);
    expect($corrected->contact_email)->toBe('icat-fixed@example.test')
        ->and($corrected->lrn)->toBe('012345678901')
        ->and($corrected->place_of_birth)->toBe('Tagudin')
        ->and($corrected->citizenship)->toBe('Filipino')
        ->and($corrected->religion)->toBe('Catholic')
        ->and($corrected->campus_preference_1)->toBe('Tagudin')
        ->and($corrected->campus_preference_2)->toBe('Candon')
        ->and($corrected->identity->lrn)->toBe('012345678901');
});

test('Registrar creates an ALS attempt without inventing SHS strand or school facts', function (): void {
    seedE2Foundation();
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();

    actingAsAdmissionSupportStaff($this, $registrar)
        ->post(route('admissions.store'), [
            'first_name' => 'ALS',
            'last_name' => 'ALS Branch Applicant',
            'birthdate' => '2005-08-20',
            'sex' => 'female',
            'applicant_type' => 'als',
            'citizenship' => 'Filipino',
            'place_of_birth' => 'Tagudin, Ilocos Sur',
            'als_provider_name' => 'Tagudin ALS Learning Center',
            'als_provider_address' => 'Tagudin, Ilocos Sur',
            'als_completion_month' => '5',
            'als_completion_year' => '2025',
            'program_preference_1_code' => 'BSIT',
            'program_preference_2_code' => 'BA-Psych',
            'status' => 'pending',
            'indigenous_peoples_status' => 'no',
            'pwd_status' => 'no',
            'solo_parent_status' => 'no',
            'four_ps_status' => 'no',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $attempt = AdmissionAttempt::query()
        ->whereHas('identity', fn ($identity) => $identity->where('last_name', 'ALS Branch Applicant'))
        ->firstOrFail();

    expect($attempt->applicant_type)->toBe('als')
        ->and($attempt->strand)->toBeNull()
        ->and($attempt->last_school_enrolled)->toBeNull()
        ->and($attempt->als_provider_name)->toBe('Tagudin ALS Learning Center')
        ->and($attempt->als_provider_address)->toBe('Tagudin, Ilocos Sur')
        ->and($attempt->als_completion_month)->toBe(5)
        ->and($attempt->als_completion_year)->toBe(2025)
        ->and($attempt->shs_completion_status)->toBeNull()
        ->and($attempt->shs_school_address)->toBeNull();
    $registrar->givePermissionTo(CapabilityCatalog::REGISTRAR_APPLICATIONS_ACCEPT);
    actingAsAdmissionSupportStaff($this, $registrar)
        ->post(route('admissions.accept', $attempt), ['expected_version' => (int) $attempt->version])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($attempt->fresh()->status)->toBe(AdmissionAttempt::STATUS_ACCEPTED);
});

test('partial correction preserves unknown historical education fields when they are unchanged', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('icat-historical-partial@example.test')['attempt'];
    $attempt->forceFill([
        'shs_completion_status' => null,
        'shs_school_address' => null,
        'shs_completion_month' => null,
        'shs_completion_year' => null,
        'prior_school_address' => 'Historical prior-school address',
        'prior_attended_month' => 6,
        'prior_attended_year' => 1999,
        'als_provider_name' => 'Historical ALS provider',
        'als_provider_address' => 'Historical ALS provider address',
        'als_completion_month' => 8,
        'als_completion_year' => 2000,
    ])->save();
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();

    actingAsAdmissionSupportStaff($this, $registrar)
        ->post(route('admissions.correct', $attempt), [
            'expected_version' => (int) $attempt->version,
            'contact_email' => 'icat-historical-corrected@example.test',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $corrected = $attempt->fresh();

    expect($corrected->contact_email)->toBe('icat-historical-corrected@example.test')
        ->and($corrected->shs_completion_status)->toBeNull()
        ->and($corrected->shs_school_address)->toBeNull()
        ->and($corrected->shs_completion_month)->toBeNull()
        ->and($corrected->shs_completion_year)->toBeNull()
        ->and($corrected->prior_school_address)->toBe('Historical prior-school address')
        ->and($corrected->prior_attended_month)->toBe(6)
        ->and($corrected->prior_attended_year)->toBe(1999)
        ->and($corrected->als_provider_name)->toBe('Historical ALS provider')
        ->and($corrected->als_provider_address)->toBe('Historical ALS provider address')
        ->and($corrected->als_completion_month)->toBe(8)
        ->and($corrected->als_completion_year)->toBe(2000);
});

test('incomplete accepted amendment is rejected without changing accepted intake state', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('icat-amendment@example.test')['attempt'];
    $attempt->forceFill([
        'strand' => 'STEM',
        'program_preference_2_code' => 'BA-Psych',
    ])->save();
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();

    $registrar->givePermissionTo(CapabilityCatalog::REGISTRAR_APPLICATIONS_ACCEPT);
    actingAsAdmissionSupportStaff($this, $registrar)
        ->post(route('admissions.accept', $attempt), ['expected_version' => 1])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $accepted = $attempt->fresh();
    expect($accepted->status)->toBe(AdmissionAttempt::STATUS_ACCEPTED);

    $before = $accepted->getAttributes();
    actingAsAdmissionSupportStaff($this, $registrar)
        ->post(route('admissions.authorize-amendment', $accepted), [
            'expected_version' => (int) $accepted->version,
            'reason' => 'Attempt to clear required strand.',
            'identity_first_name' => $accepted->identity->first_name,
            'identity_last_name' => $accepted->identity->last_name,
            'identity_middle_name' => $accepted->identity->middle_name,
            'identity_suffix' => $accepted->identity->suffix,
            'identity_birthdate' => $accepted->identity->birthdate?->format('Y-m-d'),
            'identity_sex' => $accepted->identity->sex,
            'identity_email' => $accepted->identity->email,
            'strand' => '',
        ])
        ->assertSessionHasErrors();

    $unchanged = $attempt->fresh();
    expect($unchanged->status)->toBe(AdmissionAttempt::STATUS_ACCEPTED)
        ->and($unchanged->version)->toBe($accepted->version)
        ->and($unchanged->strand)->toBe($before['strand'])
        ->and($unchanged->program_preference_2_code)->toBe($before['program_preference_2_code']);
});

test('an unchanged unknown historical snapshot does not erase later supplied identity facts', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('snapshot@x.test', 'Snapshot')['attempt'];
    $attempt->forceFill(['lrn' => null, 'citizenship' => null])->save();
    $attempt->identity->update(['lrn' => '012345678901', 'citizenship' => 'Canadian']);
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();

    actingAsAdmissionSupportStaff($this, $registrar)
        ->post(route('admissions.correct', $attempt), [
            'expected_version' => (int) $attempt->version,
            'contact_phone' => '09170000000',
            'lrn' => null,
            'citizenship' => null,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $fresh = $attempt->fresh(['identity']);
    expect($fresh->lrn)->toBeNull()
        ->and($fresh->citizenship)->toBeNull()
        ->and($fresh->identity->lrn)->toBe('012345678901')
        ->and($fresh->identity->citizenship)->toBe('Canadian')
        ->and($fresh->contact_phone)->toBe('09170000000');
});
