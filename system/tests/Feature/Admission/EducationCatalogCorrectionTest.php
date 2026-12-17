<?php

use App\Admission\Actions\AuthorizeAcceptedAdmissionAmendment;
use App\Admission\Actions\CorrectAdmissionAttempt;
use App\Admission\Actions\PunchInAdmissionAttempt;
use App\Admission\Actions\ResubmitApplicationCorrection;
use App\Admission\Queries\EducationCatalogIntake;
use App\Authorization\CapabilityCatalog;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\ApplicantAccount;
use App\Models\Admission\ApplicantIdentity;
use App\Models\Communications\PublicPolicy;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\ApplicationWindow;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use App\Models\StaffProfile;
use App\Models\User;
use App\Staffing\Actions\GrantInstitutionalSetupDelegation;
use Database\Seeders\PublicIntakeConsentDemoSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    seedE2Foundation();
    config(['education_catalogs.intake_enabled' => true]);
});

function createStrandProjectionAttempt(string $strand): AdmissionAttempt
{
    $institution = Institution::current();
    $cycle = AcademicCycle::query()->where('institution_id', $institution->id)->firstOrFail();
    $identity = ApplicantIdentity::query()->create([
        'institution_id' => $institution->id,
        'normalized_key' => hash('sha256', (string) Str::uuid()),
        'first_name' => 'Synthetic',
        'last_name' => 'Catalog Applicant',
        'birthdate' => '2001-01-01',
        'sex' => 'female',
        'citizenship' => 'Filipino',
        'place_of_birth' => 'Tagudin',
    ]);

    return AdmissionAttempt::query()->create([
        'applicant_identity_id' => $identity->id,
        'institution_id' => $institution->id,
        'academic_cycle_id' => $cycle->id,
        'reference_code' => 'CATALOG-'.Str::uuid(),
        'status' => AdmissionAttempt::STATUS_PENDING,
        'applicant_type' => 'new',
        'preferred_program_code' => 'BSIT',
        'program_preference_1_code' => 'BSIT',
        'program_preference_2_code' => 'BA-Psych',
        'last_school_enrolled' => 'Synthetic Senior High',
        'strand' => $strand,
        'citizenship' => 'Filipino',
        'place_of_birth' => 'Tagudin',
        'shs_completion_status' => 'graduated',
        'shs_school_address' => 'Tagudin',
        'shs_completion_month' => 5,
        'shs_completion_year' => 2020,
        'version' => 1,
    ]);
}

test('registrar correction validates and replaces a listed catalog identity snapshot', function (): void {
    $attempt = createStrandProjectionAttempt('Legacy strand text');
    $attempt->update([
        'last_school_enrolled' => 'A Senior High School',
        'shs_completion_status' => 'graduated',
        'shs_school_address' => 'Tagudin',
        'shs_completion_month' => 5,
        'shs_completion_year' => 2020,
        'education_catalog_entry_id' => 30,
        'education_catalog_entry_version' => 1,
        'education_catalog_choice' => 'listed',
        'education_catalog_snapshot' => ['id' => 30, 'version' => 1, 'category' => 'strands', 'label' => 'Legacy strand text'],
    ]);
    $institution = Institution::current();
    $entry = EducationCatalogEntry::query()->create([
        'institution_id' => $institution->getKey(),
        'category' => 'strands',
        'name' => 'Reviewed strand label',
        'acronym' => 'RSL',
        'classification' => 'legacy',
        'aliases' => [],
        'is_active' => true,
        'version' => 2,
    ]);
    DB::table('education_catalog_source_crosswalks')->insert([
        'institution_id' => $institution->getKey(),
        'education_catalog_entry_id' => $entry->getKey(),
        'source_namespace' => 'application-suggestions.json#shs',
        'source_key' => 'legacy-strand-stem',
        'source_category' => 'strand',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $corrected = app(CorrectAdmissionAttempt::class)->handle(
        $attempt,
        User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail(),
        (int) $attempt->fresh()->version,
        [
            'strand' => $entry->name,
            'education_catalog_entry_id' => (int) $entry->getKey(),
            'education_catalog_entry_version' => 2,
            'education_catalog_choice' => 'listed',
        ],
    );

    expect($corrected->education_catalog_entry_id)->toBe((int) $entry->getKey())
        ->and($corrected->education_catalog_entry_version)->toBe(2)
        ->and($corrected->education_catalog_choice)->toBe('listed')
        ->and($corrected->education_catalog_snapshot)->toMatchArray([
            'label' => 'Reviewed strand label',
            'acronym' => 'RSL',
            'category' => 'strands',
        ]);
});

test('applicant correction requires an explicit Other choice when the pathway changes', function (): void {
    $attempt = createStrandProjectionAttempt('Old recorded strand');
    $attempt->update([
        'last_school_enrolled' => 'Previous college',
        'prior_school_address' => 'Tagudin',
        'prior_attended_month' => 5,
        'prior_attended_year' => 2022,
        'education_catalog_entry_id' => 31,
        'education_catalog_entry_version' => 1,
        'education_catalog_choice' => 'listed',
        'education_catalog_snapshot' => ['id' => 31, 'version' => 1, 'category' => 'strands', 'label' => 'Old recorded strand', 'acronym' => 'OLD'],
        'status' => AdmissionAttempt::STATUS_NEEDS_CORRECTION,
    ]);
    $applicant = User::factory()->create();
    ApplicantAccount::query()->create([
        'user_id' => $applicant->id,
        'applicant_identity_id' => $attempt->applicant_identity_id,
        'setup_completed_at' => now(),
    ]);

    expect(fn () => app(ResubmitApplicationCorrection::class)->handle(
        $attempt,
        $applicant,
        (int) $attempt->fresh()->version,
        [
            'applicant_type' => 'transferee',
            'strand' => 'Unlisted previous college course',
            'last_school_enrolled' => 'Previous college',
            'prior_school_address' => 'Tagudin',
            'prior_attended_month' => 5,
            'prior_attended_year' => 2022,
        ],
    ))->toThrow(ValidationException::class);

    expect($attempt->fresh()->applicant_type)->toBe('new')
        ->and($attempt->fresh()->strand)->toBe('Old recorded strand')
        ->and($attempt->fresh()->education_catalog_entry_id)->toBe(31)
        ->and($attempt->fresh()->education_catalog_choice)->toBe('listed')
        ->and($attempt->fresh()->status)->toBe(AdmissionAttempt::STATUS_NEEDS_CORRECTION);

    $resubmitted = app(ResubmitApplicationCorrection::class)->handle(
        $attempt,
        $applicant,
        (int) $attempt->fresh()->version,
        [
            'applicant_type' => 'transferee',
            'strand' => 'Unlisted previous college course',
            'education_catalog_entry_id' => null,
            'education_catalog_entry_version' => null,
            'education_catalog_choice' => 'other',
            'last_school_enrolled' => 'Previous college',
            'prior_school_address' => 'Tagudin',
            'prior_attended_month' => 5,
            'prior_attended_year' => 2022,
        ],
    );

    expect($resubmitted->applicant_type)->toBe('transferee')
        ->and($resubmitted->strand)->toBe('Unlisted previous college course')
        ->and($resubmitted->education_catalog_entry_id)->toBeNull()
        ->and($resubmitted->education_catalog_entry_version)->toBeNull()
        ->and($resubmitted->education_catalog_choice)->toBe('other')
        ->and($resubmitted->education_catalog_snapshot)->toBeNull();
});
test('correction rejects changed listed text without its current identity and preserves untouched history', function (): void {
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
    DB::table('education_catalog_source_crosswalks')->insert([
        'institution_id' => $institution->getKey(),
        'education_catalog_entry_id' => $entry->getKey(),
        'source_namespace' => 'application-suggestions.json#shs',
        'source_key' => 'legacy-strand-stem',
        'source_category' => 'strand',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $catalogIdentity = app(EducationCatalogIntake::class)->resolve(
        (int) $institution->getKey(),
        'new',
        (int) $entry->getKey(),
        1,
        'listed',
        'STEM',
    );
    $historicalSnapshot = $catalogIdentity['education_catalog_snapshot'];
    $attempt = createStrandProjectionAttempt('STEM');
    $attempt->update($catalogIdentity);
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();

    expect(fn () => app(CorrectAdmissionAttempt::class)->handle(
        $attempt,
        $registrar,
        (int) $attempt->fresh()->version,
        ['strand' => 'ABM'],
    ))->toThrow(ValidationException::class);
    expect(fn () => app(CorrectAdmissionAttempt::class)->handle(
        $attempt,
        $registrar,
        (int) $attempt->fresh()->version,
        [
            'strand' => 'Forged label',
            'education_catalog_entry_id' => (int) $entry->getKey(),
            'education_catalog_entry_version' => 1,
            'education_catalog_choice' => 'listed',
        ],
    ))->toThrow(ValidationException::class);

    $entry->update(['name' => 'Renamed strand', 'version' => 2]);
    expect(fn () => app(CorrectAdmissionAttempt::class)->handle(
        $attempt,
        $registrar,
        (int) $attempt->fresh()->version,
        [
            'strand' => 'Renamed strand',
            'education_catalog_entry_id' => (int) $entry->getKey(),
            'education_catalog_entry_version' => 1,
            'education_catalog_choice' => 'listed',
        ],
    ))->toThrow(ValidationException::class);

    $corrected = app(CorrectAdmissionAttempt::class)->handle(
        $attempt,
        $registrar,
        (int) $attempt->fresh()->version,
        ['citizenship' => 'Filipino'],
    );

    expect($corrected->citizenship)->toBe('Filipino')
        ->and($corrected->strand)->toBe('STEM')
        ->and($corrected->education_catalog_entry_id)->toBe((int) $entry->getKey())
        ->and($corrected->education_catalog_entry_version)->toBe(1)
        ->and($corrected->education_catalog_snapshot)->toBe($historicalSnapshot);
});

test('public HTTP Apply requires and persists explicit catalog identity for new SHS submissions', function (): void {
    config(['education_catalogs.intake_enabled' => true]);
    $this->travelTo(now()->setDate(2026, 9, 25)->setTime(12, 0));
    $institution = Institution::current();
    $entry = EducationCatalogEntry::query()->create([
        'institution_id' => $institution->getKey(),
        'category' => 'strands',
        'name' => 'Reviewed public strand',
        'acronym' => 'STEM',
        'classification' => 'legacy',
        'aliases' => [],
        'is_active' => true,
        'version' => 3,
    ]);
    DB::table('education_catalog_source_crosswalks')->insert([
        'institution_id' => $institution->getKey(),
        'education_catalog_entry_id' => $entry->getKey(),
        'source_namespace' => 'application-suggestions.json#shs',
        'source_key' => 'legacy-strand-stem',
        'source_category' => 'strand',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    EducationCatalogEntry::query()->create([
        'institution_id' => $institution->getKey(),
        'category' => 'schools',
        'name' => 'Private school catalog entry',
        'aliases' => [],
        'address' => 'Private catalog address',
        'is_active' => true,
        'version' => 1,
    ]);
    foreach (range(1, 30) as $index) {
        EducationCatalogEntry::query()->create([
            'institution_id' => $institution->getKey(),
            'category' => 'previous_courses',
            'name' => 'Synthetic Bachelor Course '.$index,
            'aliases' => [],
            'qualification_level' => 'bachelor',
            'discipline_code' => 'general',
            'discipline_name' => 'General',
            'classification_provenance' => ['source_namespace' => 'synthetic-test', 'source_key' => 'course-'.$index],
            'is_active' => true,
            'version' => 1,
        ]);
    }
    EducationCatalogEntry::query()->create([
        'institution_id' => $institution->getKey(),
        'category' => 'previous_courses',
        'name' => 'Synthetic Associate Course',
        'aliases' => [],
        'qualification_level' => 'associate',
        'discipline_code' => 'general',
        'discipline_name' => 'General',
        'classification_provenance' => ['source_namespace' => 'synthetic-test', 'source_key' => 'associate-course'],
        'is_active' => true,
        'version' => 1,
    ]);
    (new PublicIntakeConsentDemoSeeder)->run();
    $policy = PublicPolicy::designatedIntake((int) $institution->getKey());
    $revision = $policy?->publishedRevision;
    expect($policy)->not->toBeNull()->and($revision)->not->toBeNull();

    $this->get(route('apply.form'))->assertOk()->assertInertia(fn ($page) => $page
        ->where('education_catalogs.enabled', true)
        ->where('education_catalogs.schools', [])
        ->has('education_catalogs.strands', 1)
        ->has('education_catalogs.previous_courses', 25));

    $payload = [
        'academic_cycle_id' => AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->value('id'),
        'application_window_id' => ApplicationWindow::query()->where('code', 'SYN-WINDOW-2026-A')->value('id'),
        'public_policy_id' => $policy->getKey(),
        'public_policy_revision_id' => $revision->getKey(),
        'public_policy_revision_digest' => $revision->contentDigest(),
        'first_name' => 'Catalog',
        'last_name' => 'Applicant',
        'birthdate' => '2001-01-01',
        'sex' => 'female',
        'applicant_type' => 'new',
        'email' => 'catalog-http-'.Str::uuid().'@example.test',
        'program_preference_1' => 'BSIT',
        'program_preference_2' => 'BA-Psych',
        'strand' => $entry->name,
        'education_catalog_entry_id' => $entry->getKey(),
        'education_catalog_entry_version' => 3,
        'education_catalog_choice' => 'listed',
        'last_school_enrolled' => 'Sample Senior High School',
        'shs_completion_status' => 'graduated',
        'shs_school_address' => null,
        'shs_completion_month' => 5,
        'shs_completion_year' => 2020,
        'citizenship' => 'Filipino',
        'place_of_birth' => 'Tagudin',
        'indigenous_peoples_status' => 'no',
        'pwd_status' => 'no',
        'solo_parent_status' => 'no',
        'four_ps_status' => 'no',
        'terms_accepted' => true,
    ];

    $missingIdentity = $payload;
    unset(
        $missingIdentity['education_catalog_entry_id'],
        $missingIdentity['education_catalog_entry_version'],
        $missingIdentity['education_catalog_choice'],
    );
    $this->post(route('apply.submit'), $missingIdentity)->assertSessionHasErrors('education_catalog_entry_id');
    $forgedLabel = $payload;
    $forgedLabel['strand'] = 'Forged public label';
    $this->post(route('apply.submit'), $forgedLabel)->assertSessionHasErrors('strand');
    expect(AdmissionAttempt::query()->where('contact_email', $payload['email'])->exists())->toBeFalse();

    $this->post(route('apply.submit'), $payload)->assertRedirect(route('apply.confirmation'))->assertSessionHasNoErrors();

    $attempt = AdmissionAttempt::query()->where('contact_email', $payload['email'])->firstOrFail();
    expect($attempt->education_catalog_entry_id)->toBe((int) $entry->getKey())
        ->and($attempt->education_catalog_entry_version)->toBe(3)
        ->and($attempt->education_catalog_choice)->toBe('listed')
        ->and($attempt->education_catalog_snapshot['acronym'])->toBe('STEM')
        ->and($attempt->shs_school_address)->toBeNull()
        ->and($attempt->shs_completion_status)->toBe('graduated')
        ->and($attempt->shs_completion_month)->toBe(5)
        ->and($attempt->shs_completion_year)->toBe(2020)
        ->and($attempt->strand)->toBe($entry->name);
});

test('legacy public STEM intake remains unlinked while managed catalog intake is disabled', function (): void {
    config(['education_catalogs.intake_enabled' => false]);
    $this->travelTo(now()->setDate(2026, 9, 25)->setTime(12, 0));
    $institution = Institution::current();
    (new PublicIntakeConsentDemoSeeder)->run();
    $policy = PublicPolicy::designatedIntake((int) $institution->getKey());
    $revision = $policy?->publishedRevision;

    $email = 'legacy-stem-'.Str::uuid().'@example.test';
    $payload = [
        'academic_cycle_id' => AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->value('id'),
        'application_window_id' => ApplicationWindow::query()->where('code', 'SYN-WINDOW-2026-A')->value('id'),
        'public_policy_id' => $policy->getKey(),
        'public_policy_revision_id' => $revision->getKey(),
        'public_policy_revision_digest' => $revision->contentDigest(),
        'first_name' => 'Legacy',
        'last_name' => 'STEM',
        'birthdate' => '2001-01-01',
        'sex' => 'female',
        'applicant_type' => 'new',
        'email' => $email,
        'program_preference_1' => 'BSIT',
        'program_preference_2' => 'BA-Psych',
        'strand' => 'STEM',
        'last_school_enrolled' => 'Sample Senior High School',
        'shs_completion_status' => 'graduated',
        'shs_completion_month' => 5,
        'shs_completion_year' => 2020,
        'citizenship' => 'Filipino',
        'place_of_birth' => 'Tagudin',
        'indigenous_peoples_status' => 'no',
        'pwd_status' => 'no',
        'solo_parent_status' => 'no',
        'four_ps_status' => 'no',
        'terms_accepted' => true,
    ];

    $this->get(route('apply.form'))->assertOk()->assertInertia(fn ($page) => $page
        ->component('Admission/Apply')
        ->where('education_catalogs.enabled', false)
        ->where('education_catalogs.strands', []));

    $this->post(route('apply.submit'), $payload)
        ->assertRedirect(route('apply.confirmation'))
        ->assertSessionHasNoErrors();

    $attempt = AdmissionAttempt::query()->where('contact_email', $email)->firstOrFail();
    expect($attempt->strand)->toBe('STEM')
        ->and($attempt->education_catalog_entry_id)->toBeNull()
        ->and($attempt->education_catalog_entry_version)->toBeNull()
        ->and($attempt->education_catalog_choice)->toBeNull()
        ->and($attempt->education_catalog_snapshot)->toBeNull();
});

test('catalog delegation alone cannot authorize application correction', function (): void {
    $attempt = createStrandProjectionAttempt('Recorded SHS text');
    $admin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $delegate = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    app(GrantInstitutionalSetupDelegation::class)->handle($admin, $delegate, scopes: ['education_catalogs']);

    expect(fn () => app(CorrectAdmissionAttempt::class)->handle($attempt, $delegate, (int) $attempt->fresh()->version, [
        'strand' => 'Unauthorized replacement',
        'education_catalog_choice' => 'listed',
        'education_catalog_entry_id' => 99,
        'education_catalog_entry_version' => 1,
    ]))->toThrow(AuthorizationException::class);
    expect($attempt->fresh()->strand)->toBe('Recorded SHS text')
        ->and($attempt->fresh()->education_catalog_entry_id)->toBeNull()
        ->and((int) $attempt->fresh()->version)->toBe(1);
});

test('an unrelated account cannot change education through applicant correction', function (): void {
    $attempt = createStrandProjectionAttempt('Recorded SHS text');
    $attempt->update(['status' => AdmissionAttempt::STATUS_NEEDS_CORRECTION]);
    $stranger = User::factory()->create();

    expect(fn () => app(ResubmitApplicationCorrection::class)->handle($attempt, $stranger, (int) $attempt->version, [
        'applicant_type' => 'als',
        'strand' => null,
    ]))->toThrow(AuthorizationException::class);
    expect($attempt->fresh()->applicant_type)->toBe('new')
        ->and($attempt->fresh()->strand)->toBe('Recorded SHS text')
        ->and($attempt->fresh()->status)->toBe(AdmissionAttempt::STATUS_NEEDS_CORRECTION);
});

test('staff walk-in rejects a stale deactivated actor before creating applicant records', function (): void {
    $actor = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $staleActor = $actor->fresh(['roles', 'permissions', 'staffProfile']);
    $actor->staffProfile()->update(['deactivated_at' => now()]);
    $institution = Institution::current();
    $cycle = AcademicCycle::query()->where('institution_id', $institution->id)->firstOrFail();
    $data = [
        'first_name' => 'Synthetic', 'last_name' => 'Denied', 'birthdate' => '2001-01-01', 'sex' => 'female',
        'applicant_type' => 'new', 'citizenship' => 'Filipino', 'place_of_birth' => 'Tagudin',
        'last_school_enrolled' => 'Synthetic School', 'strand' => 'STEM',
        'shs_completion_status' => 'graduated', 'shs_school_address' => 'Tagudin',
        'shs_completion_month' => 5, 'shs_completion_year' => 2020,
        'program_preference_1_code' => 'BSIT', 'program_preference_2_code' => 'BA-Psych',
    ];
    $before = AdmissionAttempt::query()->count();
    expect(fn () => app(PunchInAdmissionAttempt::class)->handle($institution, $cycle, null, $data, $staleActor))
        ->toThrow(AuthorizationException::class);
    expect(AdmissionAttempt::query()->count())->toBe($before);
});

test('accepted amendment requires current acceptance authority as well as correction authority', function (): void {
    $attempt = createStrandProjectionAttempt('Original recorded strand')->fresh();
    $attempt->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $actor = User::factory()->create();
    StaffProfile::query()->create([
        'user_id' => $actor->id, 'institution_id' => $attempt->institution_id,
        'office' => 'registrar', 'status' => StaffProfile::STATUS_ACTIVE,
    ]);
    $actor->givePermissionTo(CapabilityCatalog::REGISTRAR_APPLICATIONS_CORRECT);
    expect(fn () => app(AuthorizeAcceptedAdmissionAmendment::class)->handle(
        $attempt, $actor, (int) $attempt->fresh()->version, 'Synthetic review', ['strand' => 'Replacement'],
    ))->toThrow(AuthorizationException::class);

    $actor->givePermissionTo(CapabilityCatalog::REGISTRAR_APPLICATIONS_ACCEPT);
    $version = (int) $attempt->fresh()->version;
    expect(fn () => app(AuthorizeAcceptedAdmissionAmendment::class)->handle(
        $attempt,
        $actor,
        $version,
        'Synthetic review',
        ['strand' => 'Unresolved replacement'],
    ))->toThrow(ValidationException::class);
    expect($attempt->fresh()->strand)->toBe('Original recorded strand')
        ->and((int) $attempt->fresh()->version)->toBe($version);
});
