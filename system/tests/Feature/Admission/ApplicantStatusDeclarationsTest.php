<?php

use App\Admission\Actions\CorrectAdmissionAttempt;
use App\Admission\Actions\PunchInAdmissionAttempt;
use App\Admission\Actions\SubmitAdmissionAttempt;
use App\Admission\Data\AdmissionIntakeData;
use App\Admission\Enums\ApplicantStatusDeclarationResponse;
use App\Admission\Queries\ShowAdmissionAttemptQuery;
use App\Authorization\CapabilityCatalog;
use App\Models\Admission\AdmissionAttempt;
use App\Ingestion\Actions\StageImportBatch;
use App\Ingestion\Services\ErrorReportGenerator;
use App\Ingestion\Services\ResolvedImportContract;
use App\Models\Communications\PublicPolicy;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\ApplicationWindow;
use App\Models\Foundation\Institution;
use App\Models\Admission\ApplicantIdentity;
use App\Models\Ingestion\ImportBatch;
use App\Models\Ingestion\ImportBatchRow;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\PublicIntakeConsentDemoSeeder;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    $this->travelTo(Carbon::parse('2026-09-25 12:00:00'));
    seedE2Foundation();
    (new PublicIntakeConsentDemoSeeder)->run();
});

afterEach(function (): void {
    $this->travelBack();
});

function createValidDeclarationIntake(array $declarations = []): AdmissionIntakeData
{
    $policy = PublicPolicy::designatedIntake((int) Institution::current()->getKey());
    $revision = $policy->publishedRevision;

    return new AdmissionIntakeData(
        firstName: 'Test',
        lastName: 'Applicant',
        birthdate: '2001-05-15',
        sex: 'female',
        contactEmail: 'declaration-test@example.test',
        applicantType: 'new',
        programPreferenceCodes: ['BSIT', 'BA-Psych'],
        termsAccepted: true,
        publicPolicyId: (int) $policy->getKey(),
        publicPolicyRevisionId: (int) $revision->getKey(),
        publicPolicyRevisionDigest: $revision->contentDigest(),
        strand: 'STEM',
        citizenship: 'Filipino',
        placeOfBirth: 'Tagudin, Ilocos Sur',
        lastSchoolEnrolled: 'Ilocos Sur National High School',
        shsCompletionStatus: 'graduated',
        shsSchoolAddress: 'Tagudin, Ilocos Sur',
        shsCompletionMonth: 5,
        shsCompletionYear: 2020,
        indigenousPeoplesStatus: array_key_exists('indigenous_peoples_status', $declarations)
            ? $declarations['indigenous_peoples_status']
            : 'no',
        culturalMinorityGroup: array_key_exists('cultural_minority_group', $declarations)
            ? $declarations['cultural_minority_group']
            : null,
        pwdStatus: array_key_exists('pwd_status', $declarations)
            ? $declarations['pwd_status']
            : 'no',
        soloParentStatus: array_key_exists('solo_parent_status', $declarations)
            ? $declarations['solo_parent_status']
            : 'no',
        fourPsStatus: array_key_exists('four_ps_status', $declarations)
            ? $declarations['four_ps_status']
            : 'prefer_not_to_disclose',
    );
}

test('public submit accepts optional declarations and persists them in dedicated columns without payload duplicates', function (): void {
    $institution = Institution::current();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $window = ApplicationWindow::query()->where('code', 'SYN-WINDOW-2026-A')->firstOrFail();

    $intake = createValidDeclarationIntake([
        'indigenous_peoples_status' => 'yes',
        'cultural_minority_group' => 'Kankanaey',
        'pwd_status' => 'no',
        'solo_parent_status' => 'prefer_not_to_disclose',
        'four_ps_status' => 'yes',
    ]);

    $result = app(SubmitAdmissionAttempt::class)->handle($institution, $cycle, $window, $intake);
    $attempt = $result['attempt']->fresh();

    expect($attempt->indigenous_peoples_status)->toBe(ApplicantStatusDeclarationResponse::Yes)
        ->and($attempt->cultural_minority_group)->toBe('Kankanaey')
        ->and($attempt->pwd_status)->toBe(ApplicantStatusDeclarationResponse::No)
        ->and($attempt->solo_parent_status)->toBe(ApplicantStatusDeclarationResponse::PreferNotToDisclose)
        ->and($attempt->four_ps_status)->toBe(ApplicantStatusDeclarationResponse::Yes);

    // Verify sensitive declarations are NOT duplicated in generic JSON payload
    $payload = $attempt->payload ?? [];
    expect($payload)->not->toHaveKey('indigenous_peoples_status')
        ->and($payload)->not->toHaveKey('cultural_minority_group')
        ->and($payload)->not->toHaveKey('pwd_status')
        ->and($payload)->not->toHaveKey('solo_parent_status')
        ->and($payload)->not->toHaveKey('four_ps_status');
});

test('a cultural group is discarded unless the declaration is yes', function (): void {
    $institution = Institution::current();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $window = ApplicationWindow::query()->where('code', 'SYN-WINDOW-2026-A')->firstOrFail();
    $intake = createValidDeclarationIntake([
        'indigenous_peoples_status' => 'no',
        'cultural_minority_group' => 'Kankanaey',
    ]);

    $attempt = app(SubmitAdmissionAttempt::class)
        ->handle($institution, $cycle, $window, $intake)['attempt']->fresh();

    expect($attempt->cultural_minority_group)->toBeNull();
});

test('public submit rejects missing or omitted declarations requiring an explicit response', function (): void {
    $institution = Institution::current();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $window = ApplicationWindow::query()->where('code', 'SYN-WINDOW-2026-A')->firstOrFail();

    $intake = createValidDeclarationIntake([
        'indigenous_peoples_status' => null,
    ]);

    expect(fn () => app(SubmitAdmissionAttempt::class)->handle($institution, $cycle, $window, $intake))
        ->toThrow(ValidationException::class);
});

test('public post route rejects missing declaration fields', function (): void {
    $policy = PublicPolicy::designatedIntake((int) Institution::current()->getKey());
    $revision = $policy->publishedRevision;
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $window = ApplicationWindow::query()->where('code', 'SYN-WINDOW-2026-A')->firstOrFail();

    $response = $this->post(route('apply.submit'), [
        'academic_cycle_id' => $cycle->id,
        'application_window_id' => $window->id,
        'public_policy_id' => $policy->id,
        'public_policy_revision_id' => $revision->id,
        'public_policy_revision_digest' => $revision->contentDigest(),
        'first_name' => 'Missing',
        'last_name' => 'Declarations',
        'birthdate' => '2001-01-01',
        'sex' => 'male',
        'applicant_type' => 'new',
        'email' => 'missing-declarations@example.test',
        'program_preference_1' => 'BSIT',
        'terms_accepted' => true,
    ]);

    $response->assertSessionHasErrors([
        'indigenous_peoples_status',
        'pwd_status',
        'solo_parent_status',
        'four_ps_status',
    ]);
});

test('public post route validates and rejects invalid declaration tokens', function (): void {
    $policy = PublicPolicy::designatedIntake((int) Institution::current()->getKey());
    $revision = $policy->publishedRevision;
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $window = ApplicationWindow::query()->where('code', 'SYN-WINDOW-2026-A')->firstOrFail();

    $response = $this->post(route('apply.submit'), [
        'academic_cycle_id' => $cycle->id,
        'application_window_id' => $window->id,
        'public_policy_id' => $policy->id,
        'public_policy_revision_id' => $revision->id,
        'public_policy_revision_digest' => $revision->contentDigest(),
        'first_name' => 'Invalid',
        'last_name' => 'Tokens',
        'birthdate' => '2001-01-01',
        'sex' => 'male',
        'applicant_type' => 'new',
        'email' => 'invalid-tokens@example.test',
        'program_preference_1' => 'BSIT',
        'terms_accepted' => true,
        'indigenous_peoples_status' => 'maybe',
        'pwd_status' => 'true',
        'solo_parent_status' => '1',
        'four_ps_status' => 'invalid_choice',
    ]);

    $response->assertSessionHasErrors([
        'indigenous_peoples_status',
        'pwd_status',
        'solo_parent_status',
        'four_ps_status',
    ]);
});
test('direct walk-in action requires the acceptance capability for accepted status', function (): void {
    $institution = Institution::current();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $window = ApplicationWindow::query()->where('code', 'SYN-WINDOW-2026-A')->firstOrFail();
    $staff = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $staff->syncRoles([]);
    $staff->givePermissionTo(CapabilityCatalog::REGISTRAR_APPLICATIONS_CORRECT);

    expect(fn () => app(PunchInAdmissionAttempt::class)->handle($institution, $cycle, $window, [
        'first_name' => 'Unauthorized',
        'last_name' => 'Action Acceptance',
        'birthdate' => '2002-03-20',
        'sex' => 'female',
        'applicant_type' => 'new',
        'program_preference_1_code' => 'BSIT',
        'program_preference_2_code' => 'BA-Psych',
        'strand' => 'STEM',
        'citizenship' => 'Filipino',
        'place_of_birth' => 'Tagudin, Ilocos Sur',
        'last_school_enrolled' => 'Ilocos Sur National High School',
        'shs_completion_status' => 'graduated',
        'shs_school_address' => 'Tagudin, Ilocos Sur',
        'shs_completion_month' => 5,
        'shs_completion_year' => 2020,
        'status' => 'accepted',
        'indigenous_peoples_status' => 'no',
        'pwd_status' => 'no',
        'solo_parent_status' => 'no',
        'four_ps_status' => 'no',
    ], $staff))->toThrow(\Illuminate\Auth\Access\AuthorizationException::class);

    expect(ApplicantIdentity::query()->count())->toBe(0)
        ->and(AdmissionAttempt::query()->count())->toBe(0);
});

test('staff walk-in creation persists declarations and strips them from JSON payload', function (): void {
    $institution = Institution::current();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $window = ApplicationWindow::query()->where('code', 'SYN-WINDOW-2026-A')->firstOrFail();
    $staff = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();

    $data = [
        'first_name' => 'Walkin',
        'last_name' => 'Applicant',
        'birthdate' => '2002-03-20',
        'sex' => 'female',
        'applicant_type' => 'new',
        'email' => 'walkin@example.test',
        'program_preference_1_code' => 'BSIT',
        'strand' => 'STEM',
        'last_school_enrolled' => 'Ilocos Sur National High School',
        'shs_completion_status' => 'graduated',
        'shs_school_address' => 'Tagudin, Ilocos Sur',
        'shs_completion_month' => 5,
        'shs_completion_year' => 2020,
        'program_preference_2_code' => 'BA-Psych',
        'status' => 'accepted',
        'indigenous_peoples_status' => 'no',
        'cultural_minority_group' => 'Kankanaey',
        'pwd_status' => 'yes',
        'solo_parent_status' => 'no',
        'four_ps_status' => 'prefer_not_to_disclose',
        'lrn' => '012345678901',
        'place_of_birth' => 'Tagudin',
        'citizenship' => 'Filipino',
        'religion' => 'Catholic',
        'campus_preference_2' => 'Candon',
    ];

    $result = app(PunchInAdmissionAttempt::class)->handle($institution, $cycle, $window, $data, $staff);
    $attempt = $result['attempt']->fresh();

    expect($attempt->indigenous_peoples_status)->toBe(ApplicantStatusDeclarationResponse::No)
        ->and($attempt->cultural_minority_group)->toBeNull()
        ->and($attempt->pwd_status)->toBe(ApplicantStatusDeclarationResponse::Yes)
        ->and($attempt->solo_parent_status)->toBe(ApplicantStatusDeclarationResponse::No)
        ->and($attempt->four_ps_status)->toBe(ApplicantStatusDeclarationResponse::PreferNotToDisclose)
        ->and($attempt->lrn)->toBe('012345678901')
        ->and($attempt->identity->lrn)->toBe('012345678901')
        ->and($attempt->campus_preference_1)->toBe('Tagudin')
        ->and($attempt->identity->campus_preference_1)->toBe('Tagudin')
        ->and($attempt->campus_preference_2)->toBe('Candon')
        ->and($attempt->identity->campus_preference_2)->toBe('Candon');
    $payload = $attempt->payload ?? [];
    expect($payload)->not->toHaveKey('lrn')
        ->and($payload)->not->toHaveKey('place_of_birth')
        ->and($payload)->not->toHaveKey('citizenship')
        ->and($payload)->not->toHaveKey('religion')
        ->and($payload)->not->toHaveKey('campus_preference_1')
        ->and($payload)->not->toHaveKey('campus_preference_2');

    expect($payload)->not->toHaveKey('indigenous_peoples_status')
        ->and($payload)->not->toHaveKey('cultural_minority_group')
        ->and($payload)->not->toHaveKey('pwd_status')
        ->and($payload)->not->toHaveKey('solo_parent_status')
        ->and($payload)->not->toHaveKey('four_ps_status');
});
test('a later-cycle walk-in preserves identity facts and keeps unknown attempt snapshots null', function (): void {
    $institution = Institution::current();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $staff = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $base = [
        'applicant_type' => 'new',
        'first_name' => 'Repeat Walkin',
        'last_name' => 'Applicant',
        'birthdate' => '2002-03-20',
        'sex' => 'female',
        'program_preference_1_code' => 'BSIT',
        'program_preference_2_code' => 'BA-Psych',
        'strand' => 'STEM',
        'last_school_enrolled' => 'Ilocos Sur National High School',
        'shs_completion_status' => 'graduated',
        'shs_school_address' => 'Tagudin, Ilocos Sur',
        'shs_completion_month' => 5,
        'shs_completion_year' => 2020,
        'indigenous_peoples_status' => 'no',
        'pwd_status' => 'no',
        'solo_parent_status' => 'no',
        'four_ps_status' => 'no',
        'email' => 'known@example.test',
        'contact_phone' => '09170000000',
        'lrn' => '012345678901',
        'place_of_birth' => 'Tagudin',
        'citizenship' => 'Filipino',
        'religion' => 'Catholic',
        'campus_preference_2' => 'Candon',
    ];
    app(PunchInAdmissionAttempt::class)->handle(
        $institution,
        $cycle,
        null,
        $base,
        $staff,
    );
    $nextCycle = AcademicCycle::query()->create([
        'institution_id' => $institution->id,
        'name' => '2027-2028 1st Semester',
        'code' => 'SYN-CYCLE-2027-1',
        'opens_on' => now()->subDay()->toDateString(),
        'closes_on' => now()->addYear()->toDateString(),
        'is_active' => true,
    ]);

    $attempt = app(PunchInAdmissionAttempt::class)->handle(
        $institution,
        $nextCycle,
        null,
        [
            ...$base,
            'email' => ' ',
            'contact_phone' => null,
            'lrn' => null,
            'place_of_birth' => 'Tagudin',
            'citizenship' => 'Filipino',
            'religion' => ' ',
            'campus_preference_2' => null,
        ],
        $staff,
    )['attempt']->fresh(['identity']);

    expect($attempt->identity->email)->toBe('known@example.test')
        ->and($attempt->identity->phone)->toBe('09170000000')
        ->and($attempt->identity->lrn)->toBe('012345678901')
        ->and($attempt->identity->place_of_birth)->toBe('Tagudin')
        ->and($attempt->identity->citizenship)->toBe('Filipino')
        ->and($attempt->identity->religion)->toBe('Catholic')
        ->and($attempt->identity->campus_preference_2)->toBe('Candon')
        ->and($attempt->lrn)->toBeNull()
        ->and($attempt->place_of_birth)->toBe('Tagudin')
        ->and($attempt->citizenship)->toBe('Filipino')
        ->and($attempt->religion)->toBeNull()
        ->and($attempt->campus_preference_2)->toBeNull();
    $replacementCycle = AcademicCycle::query()->create([
        'institution_id' => $institution->id,
        'name' => '2028-2029 1st Semester',
        'code' => 'SYN-CYCLE-2028-1',
        'opens_on' => now()->subDay()->toDateString(),
        'closes_on' => now()->addYear()->toDateString(),
        'is_active' => true,
    ]);
    $replacement = app(PunchInAdmissionAttempt::class)->handle(
        $institution,
        $replacementCycle,
        null,
        [
            ...$base,
            'email' => 'replacement@example.test',
            'contact_phone' => '09179999999',
            'lrn' => '123456789012',
            'place_of_birth' => 'Candon',
            'citizenship' => 'Canadian',
            'religion' => 'None',
            'campus_preference_2' => 'San Fernando',
        ],
        $staff,
    )['attempt']->fresh(['identity']);

    expect($replacement->identity->email)->toBe('replacement@example.test')
        ->and($replacement->identity->phone)->toBe('09179999999')
        ->and($replacement->identity->lrn)->toBe('123456789012')
        ->and($replacement->identity->place_of_birth)->toBe('Candon')
        ->and($replacement->identity->citizenship)->toBe('Canadian')
        ->and($replacement->identity->religion)->toBe('None')
        ->and($replacement->identity->campus_preference_2)->toBe('San Fernando');
});

test('registrar correction updates declarations, preserves omitted fields, and clears on null', function (): void {
    $institution = Institution::current();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $window = ApplicationWindow::query()->where('code', 'SYN-WINDOW-2026-A')->firstOrFail();
    $staff = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();

    $intake = createValidDeclarationIntake([
        'indigenous_peoples_status' => 'yes',
        'cultural_minority_group' => 'Kankanaey',
        'pwd_status' => 'no',
        'solo_parent_status' => 'no',
        'four_ps_status' => 'no',
    ]);

    $attempt = app(SubmitAdmissionAttempt::class)->handle($institution, $cycle, $window, $intake)['attempt']->fresh();

    $partial = app(CorrectAdmissionAttempt::class)->handle($attempt, $staff, $attempt->version, [
        'four_ps_status' => 'yes',
    ]);
    expect($partial->cultural_minority_group)->toBe('Kankanaey');

    // 1. Changing the declaration away from Yes clears the dependent group.
    $updated = app(CorrectAdmissionAttempt::class)->handle($partial, $staff, $partial->version, [
        'indigenous_peoples_status' => 'prefer_not_to_disclose',
        'four_ps_status' => 'yes',
    ]);

    expect($updated->indigenous_peoples_status)->toBe(ApplicantStatusDeclarationResponse::PreferNotToDisclose)
        ->and($updated->cultural_minority_group)->toBeNull()
        ->and($updated->pwd_status)->toBe(ApplicantStatusDeclarationResponse::No) // Preserved
        ->and($updated->solo_parent_status)->toBe(ApplicantStatusDeclarationResponse::No) // Preserved
        ->and($updated->four_ps_status)->toBe(ApplicantStatusDeclarationResponse::Yes);

    // 2. Explicit clear with empty string
    $cleared = app(CorrectAdmissionAttempt::class)->handle($updated, $staff, $updated->version, [
        'four_ps_status' => '',
    ]);

    expect($cleared->four_ps_status)->toBeNull();

    // 3. Explicit clear with PHP null
    $clearedWithNull = app(CorrectAdmissionAttempt::class)->handle($cleared, $staff, $cleared->version, [
        'indigenous_peoples_status' => null,
    ]);

    expect($clearedWithNull->indigenous_peoples_status)->toBeNull();
});

test('show admission attempt query exposes declarations to registrar and hides from non-registrar', function (): void {
    $institution = Institution::current();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $window = ApplicationWindow::query()->where('code', 'SYN-WINDOW-2026-A')->firstOrFail();
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();

    $intake = createValidDeclarationIntake([
        'indigenous_peoples_status' => 'yes',
        'cultural_minority_group' => 'Kankanaey',
        'pwd_status' => 'prefer_not_to_disclose',
    ]);

    $attempt = app(SubmitAdmissionAttempt::class)->handle($institution, $cycle, $window, $intake)['attempt']->fresh();

    $query = app(ShowAdmissionAttemptQuery::class);

    // Registrar staff sees declarations
    $registrarView = $query->handle($attempt, $registrar);
    expect($registrarView['declarations'])->not->toBeNull()
        ->and($registrarView['declarations']['indigenous_peoples_status'])->toBe('yes')
        ->and($registrarView['declarations']['cultural_minority_group'])->toBe('Kankanaey')
        ->and($registrarView['declarations']['pwd_status'])->toBe('prefer_not_to_disclose')
        ->and($registrarView['declarations']['solo_parent_status'])->toBe('no');

    // Guidance staff (or non-registrar) has declarations omitted (null)
    $guidanceView = $query->handle($attempt, $guidance);
    expect($guidanceView['declarations'])->toBeNull()
        ->and($guidanceView['indigenous_peoples_status'])->toBeNull()
        ->and($guidanceView['cultural_minority_group'])->toBeNull()
        ->and($guidanceView['pwd_status'])->toBeNull();
});

test('error report generator strips sensitive declarations from exported error CSV raw data', function (): void {
    $institution = Institution::current();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();

    $batch = ImportBatch::query()->create([
        'institution_id' => $institution->id,
        'academic_cycle_id' => $cycle->id,
        'import_type' => ImportBatch::TYPE_APPLICANTS_ONLY,
        'status' => ImportBatch::STATUS_STAGED,
        'file_name' => 'test_import.csv',
        'file_hash' => hash('sha256', 'test'),
        'batch_fingerprint' => hash('sha256', 'fingerprint'),
        'total_rows' => 1,
        'valid_rows' => 0,
        'invalid_rows' => 1,
        'imported_rows' => 0,
        'skipped_rows' => 0,
        'failed_rows' => 1,
        'created_by_user_id' => 1,
        'policy_version' => 1,
    ]);

    $row = ImportBatchRow::query()->create([
        'import_batch_id' => $batch->id,
        'sheet_name' => 'Sheet1',
        'row_index' => 2,
        'status' => ImportBatchRow::STATUS_INVALID,
        'idempotency_key' => hash('sha256', 'row-1'),
        'errors' => ['Missing first name'],
        'raw_payload' => [
            'first_name' => '',
            'last_name' => 'Doe',
            'indigenous_peoples_status' => 'yes',
            'pwd_status' => 'prefer_not_to_disclose',
            'solo_parent_status' => 'no',
            'four_ps_status' => 'yes',
        ],
    ]);

    $response = app(ErrorReportGenerator::class)->generate($batch);

    ob_start();
    $response->sendContent();
    $content = ob_get_clean();

    expect($content)->toContain('Sheet1')
        ->and($content)->toContain('Missing first name')
        ->and($content)->toContain('Doe')
        // Must NOT contain sensitive declaration fields or their values
        ->and($content)->not->toContain('indigenous_peoples_status')
        ->and($content)->not->toContain('pwd_status')
        ->and($content)->not->toContain('solo_parent_status')
        ->and($content)->not->toContain('four_ps_status');
});

test('stage import batch rejects invalid declaration tokens with row errors', function (): void {
    $institution = Institution::current();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $contract = ResolvedImportContract::compile($institution, $cycle);
    $seenReferences = [];

    $reflection = new ReflectionClass(StageImportBatch::class);
    $method = $reflection->getMethod('validateRow');
    $method->setAccessible(true);
    $stageAction = app(StageImportBatch::class);

    $record = [
        'applicant_number' => 'APP-1001',
        'first_name' => 'John',
        'last_name' => 'Doe',
        'birthdate' => '2001-01-01',
        'sex' => 'male',
        'course_preference_1' => 'BSIT',
        'indigenous_peoples_status' => 'unrecognized_token',
        'pwd_status' => 'no',
        'solo_parent_status' => 'no',
        'four_ps_status' => 'prefer_not_to_disclose',
    ];

    $result = $method->invokeArgs($stageAction, [
        $record,
        $contract,
        &$seenReferences,
        ImportBatch::TYPE_APPLICANTS_ONLY,
        $cycle,
        $institution->id,
    ]);

    expect($result['isValid'])->toBeFalse()
        ->and($result['errors'])->toContain('Invalid value for indigenous_peoples_status: must be yes, no, or prefer_not_to_disclose.');

    $recordMissing = [
        'applicant_number' => 'APP-1002',
        'first_name' => 'Jane',
        'last_name' => 'Doe',
        'birthdate' => '2001-01-01',
        'sex' => 'female',
        'course_preference_1' => 'BSIT',
        'indigenous_peoples_status' => '',
        'pwd_status' => 'no',
        'solo_parent_status' => 'no',
        'four_ps_status' => 'prefer_not_to_disclose',
    ];

    $resultMissing = $method->invokeArgs($stageAction, [
        $recordMissing,
        $contract,
        &$seenReferences,
        ImportBatch::TYPE_APPLICANTS_ONLY,
        $cycle,
        $institution->id,
    ]);

    expect($resultMissing['isValid'])->toBeFalse()
        ->and($resultMissing['errors'])->toContain('Missing required response for indigenous_peoples_status: choose yes, no, or prefer_not_to_disclose.');
});
