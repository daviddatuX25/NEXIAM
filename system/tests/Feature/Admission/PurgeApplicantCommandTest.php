<?php

use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\ApplicantAccessChallenge;
use App\Models\Admission\ApplicantIdentity;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\AuditEvent;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Program;
use App\Models\User;
use App\Notifications\NotificationDelivery;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

test('admissions:purge-applicant defaults to non-destructive dry-run and requires --apply', function (): void {
    seedE2Foundation();

    $created = submitSyntheticApplicant('fake.dryrun@example.test', 'DryRunTest');
    $attempt = $created['attempt'];
    $identity = $attempt->identity;

    app(RecordAuditEvent::class)->handle('admission.submitted', [
        'admission_attempt_id' => $attempt->id,
        'reference_code' => $attempt->reference_code,
    ], 'fake.dryrun@example.test');

    $exit = Artisan::call('admissions:purge-applicant', [
        'target' => $attempt->reference_code,
    ]);

    expect($exit)->toBe(0)
        ->and(AdmissionAttempt::query()->whereKey($attempt->id)->exists())->toBeTrue()
        ->and(ApplicantIdentity::query()->whereKey($identity->id)->exists())->toBeTrue()
        ->and(AuditEvent::query()->where('actor', 'fake.dryrun@example.test')->exists())->toBeTrue();
});

test('admissions:purge-applicant --apply --force removes attempt, child records, notifications, audit logs, and orphaned applicant identity', function (): void {
    seedE2Foundation();

    $created = submitSyntheticApplicant('fake.applicant@example.test', 'FakeTester');
    $attempt = $created['attempt'];
    $identity = $attempt->identity;
    $user = $identity->applicantAccount?->user;

    ApplicantAccessChallenge::query()->create([
        'applicant_identity_id' => $identity->id,
        'admission_attempt_id' => $attempt->id,
        'purpose' => 'portal_access',
        'token_hash' => hash('sha256', 'secret-token'),
        'request_key' => 'purge-test-challenge-'.$attempt->id,
        'expires_at' => now()->addHour(),
    ]);

    NotificationDelivery::query()->create([
        'id' => (string) str()->uuid(),
        'event_id' => 'admission.submitted:attempt:'.$attempt->id,
        'event_type' => 'admission.submitted',
        'recipient_type' => 'applicant',
        'recipient_id' => $user?->id ?? $identity->id,
        'channel' => 'mail',
        'template_key' => 'admission.submitted',
        'template_version' => 1,
        'payload' => [
            'admission_attempt_id' => $attempt->id,
            'reference_code' => $attempt->reference_code,
            'email' => 'fake.applicant@example.test',
        ],
        'status' => 'sent',
    ]);

    app(RecordAuditEvent::class)->handle('admission.submitted', [
        'admission_attempt_id' => $attempt->id,
        'reference_code' => $attempt->reference_code,
    ], 'fake.applicant@example.test');

    Storage::disk('local')->put("private/test-purge-{$attempt->id}.pdf", 'pdf');
    DB::table('result_documents')->insert([
        'admission_attempt_id' => $attempt->id,
        'template_version' => 'v1',
        'checksum' => hash('sha256', 'pdf'),
        'status' => 'ready',
        'storage_path' => "private/test-purge-{$attempt->id}.pdf",
        'version' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $exit = Artisan::call('admissions:purge-applicant', [
        'target' => 'fake.applicant@example.test',
        '--apply' => true,
        '--force' => true,
    ]);

    expect($exit)->toBe(0)
        ->and(AdmissionAttempt::query()->whereKey($attempt->id)->exists())->toBeFalse()
        ->and(ApplicantIdentity::query()->whereKey($identity->id)->exists())->toBeFalse()
        ->and(ApplicantAccessChallenge::query()->where('admission_attempt_id', $attempt->id)->exists())->toBeFalse()
        ->and(NotificationDelivery::query()->where('event_id', 'admission.submitted:attempt:'.$attempt->id)->exists())->toBeFalse()
        ->and(AuditEvent::query()->where('actor', 'fake.applicant@example.test')->exists())->toBeFalse()
        ->and(Storage::disk('local')->exists("private/test-purge-{$attempt->id}.pdf"))->toBeFalse();

    if ($user !== null) {
        expect(User::query()->whereKey($user->id)->exists())->toBeFalse();
    }
});

test('admissions:purge-applicant preserves identity when matching attempt exists in another cycle and never deletes staff users', function (): void {
    seedE2Foundation();

    $created = submitSyntheticApplicant('multi.cycle@example.test', 'MultiCycle');
    $attemptOne = $created['attempt'];
    $identity = $attemptOne->identity;
    $institution = Institution::current();
    $secondCycle = AcademicCycle::query()->create([
        'institution_id' => $institution->id,
        'code' => 'SYN-CYCLE-2027',
        'name' => 'SY 2027-2028',
        'starts_on' => now()->addYear(),
        'ends_on' => now()->addYears(2),
        'opens_on' => now()->addYear(),
        'closes_on' => now()->addYear()->addMonths(3),
        'is_active' => false,
    ]);
    $program = Program::query()->where('institution_id', $institution->id)->firstOrFail();

    $attemptTwo = AdmissionAttempt::query()->create([
        'applicant_identity_id' => $identity->id,
        'institution_id' => $institution->id,
        'academic_cycle_id' => $secondCycle->id,
        'reference_code' => 'APP-2027-PURGE-KEEP',
        'status' => AdmissionAttempt::STATUS_PENDING,
        'preferred_program_code' => $program->code,
        'program_preference_1_code' => $program->code,
        'contact_email' => 'multi.cycle@example.test',
    ]);

    $exit = Artisan::call('admissions:purge-applicant', [
        'target' => $attemptOne->reference_code,
        '--apply' => true,
        '--force' => true,
    ]);

    expect($exit)->toBe(0)
        ->and(AdmissionAttempt::query()->whereKey($attemptOne->id)->exists())->toBeFalse()
        ->and(AdmissionAttempt::query()->whereKey($attemptTwo->id)->exists())->toBeTrue()
        ->and(ApplicantIdentity::query()->whereKey($identity->id)->exists())->toBeTrue();

    // Staff account safety: staff member remains untouched even if their email was entered on a fake application
    $staff = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $staffFakeIdentity = ApplicantIdentity::query()->create([
        'institution_id' => $institution->id,
        'normalized_key' => hash('sha256', 'staff-self-test-identity'),
        'first_name' => 'Staff',
        'last_name' => 'Tester',
        'birthdate' => '2000-01-01',
        'sex' => 'male',
        'email' => $staff->email,
    ]);
    $staffAttempt = AdmissionAttempt::query()->create([
        'applicant_identity_id' => $staffFakeIdentity->id,
        'institution_id' => $institution->id,
        'academic_cycle_id' => AcademicCycle::active()->id,
        'reference_code' => 'APP-STAFF-TEST-1',
        'status' => AdmissionAttempt::STATUS_PENDING,
        'preferred_program_code' => $program->code,
        'program_preference_1_code' => $program->code,
        'contact_email' => $staff->email,
    ]);

    Artisan::call('admissions:purge-applicant', [
        'target' => $staffAttempt->reference_code,
        '--apply' => true,
        '--force' => true,
    ]);

    expect(AdmissionAttempt::query()->whereKey($staffAttempt->id)->exists())->toBeFalse()
        ->and(User::query()->whereKey($staff->id)->exists())->toBeTrue();
});
