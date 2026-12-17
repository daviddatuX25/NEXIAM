<?php

use App\Admission\Actions\SubmitAdmissionAttempt;
use App\Admission\Data\AdmissionIntakeData;
use App\Admission\Mail\ApplicantAccessCredentialMail;
use App\Admission\Support\ApplicantAccessKey;
use App\Models\Admission\ApplicantAccessChallenge;
use App\Models\Communications\PublicPolicy;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\ApplicationWindow;
use App\Models\Foundation\Institution;
use Database\Seeders\PublicIntakeConsentDemoSeeder;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

beforeEach(fn () => seedE2Foundation());

test('access credential mailable is encrypted and refuses revoked challenge delivery', function (): void {
    (new PublicIntakeConsentDemoSeeder)->run();
    $institution = Institution::current();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $window = ApplicationWindow::query()->where('code', 'SYN-WINDOW-2026-A')->firstOrFail();
    $policy = PublicPolicy::designatedIntake((int) $institution->getKey())
        ?? throw new RuntimeException('A designated published public intake policy is required.');
    $revision = $policy->publishedRevision
        ?? throw new RuntimeException('The designated intake policy must have a published immutable revision.');

    $result = app(SubmitAdmissionAttempt::class)->handle(
        $institution,
        $cycle,
        $window,
        new AdmissionIntakeData(
            firstName: 'Test',
            lastName: 'Encrypted Mail',
            birthdate: '2001-01-01',
            sex: 'female',
            contactEmail: 'encrypted-access@example.test',
            applicantType: 'new',
            programPreferenceCodes: ['BSIT', 'BA-Psych'],
            contactPhone: '09171234567',
            lastSchoolEnrolled: 'Sample Senior High School',
            strand: 'STEM',
            addressLine: '123 Sample St',
            city: 'Tagudin',
            province: 'Ilocos Sur',
            zipCode: '2714',
            termsAccepted: true,
            publicPolicyId: (int) $policy->getKey(),
            publicPolicyRevisionId: (int) $revision->getKey(),
            publicPolicyRevisionDigest: $revision->contentDigest(),
            citizenship: 'Filipino',
            placeOfBirth: 'Tagudin, Ilocos Sur',
            shsCompletionStatus: 'graduated',
            shsSchoolAddress: 'Tagudin, Ilocos Sur',
            shsCompletionMonth: 5,
            shsCompletionYear: 2020,
            indigenousPeoplesStatus: 'no',
            pwdStatus: 'no',
            soloParentStatus: 'no',
            fourPsStatus: 'no',
        ),
        'test',
    );

    $attempt = $result['attempt'];
    $identity = $attempt->identity;
    $accessKey = $result['access_token'];
    $handoff = $result['credential_handoff'];
    $accessChallenge = ApplicantAccessChallenge::query()
        ->where('applicant_identity_id', $identity->id)
        ->where('admission_attempt_id', $attempt->id)
        ->where('purpose', 'access_key')
        ->where('token_hash', ApplicantAccessKey::hash($accessKey))
        ->firstOrFail();
    $voucherChallenge = ApplicantAccessChallenge::query()
        ->where('applicant_identity_id', $identity->id)
        ->where('admission_attempt_id', $attempt->id)
        ->where('purpose', 'login_voucher')
        ->where('token_hash', hash('sha256', $handoff['voucher_token']))
        ->firstOrFail();

    expect($handoff['email_status'])->toBe('queued');

    $mailable = (new ApplicantAccessCredentialMail(
        applicantName: $handoff['applicant_name'],
        referenceCode: $handoff['reference_code'],
        accessKey: $accessKey,
        qrLoginUrl: $handoff['qr_url'],
        expiresAtIso: $handoff['voucher_expires_at'],
        applicantIdentityId: (int) $identity->id,
        admissionAttemptId: (int) $attempt->id,
        accessChallengeId: (int) $accessChallenge->id,
        loginVoucherChallengeId: (int) $voucherChallenge->id,
        loginVoucherTokenHash: hash('sha256', $handoff['voucher_token']),
    ))->to((string) $attempt->contact_email);

    $queued = new SendQueuedMailable($mailable);
    $queued->beforeCommit();
    Queue::connection('database')->push($queued);

    $persisted = (string) DB::table('jobs')->orderByDesc('id')->firstOrFail()->payload;
    $payload = json_decode($persisted, true, flags: JSON_THROW_ON_ERROR);
    $restored = unserialize(app(Encrypter::class)->decrypt($payload['data']['command']));
    $rendered = html_entity_decode($restored->mailable->render(), ENT_QUOTES | ENT_HTML5, 'UTF-8');

    expect($persisted)->not->toContain($accessKey)
        ->not->toContain($handoff['voucher_token'])
        ->not->toContain((string) $attempt->contact_email)
        ->and($restored)->toBeInstanceOf(SendQueuedMailable::class)
        ->and($rendered)->toContain($accessKey)
        ->toContain($handoff['voucher_token']);

    $voucherChallenge->update(['consumed_at' => now()]);

    expect(fn (): string => $restored->mailable->render())
        ->toThrow(RuntimeException::class, 'applicant_access_credential_not_current');
});
