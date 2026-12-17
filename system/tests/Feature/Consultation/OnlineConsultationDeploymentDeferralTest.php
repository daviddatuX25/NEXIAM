<?php

declare(strict_types=1);

use App\Authorization\CapabilityAuthorizer;
use App\Consultation\Actions\ManageConsultationPolicyAction;
use App\Consultation\Actions\StartOnlineConsultation;
use App\Consultation\Services\JitsiTokenService;
use App\Consultation\Support\ConsultationMediaReadiness;
use App\Consultation\Support\ConsultationPolicyResolver;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Assessment\GradingSession;
use App\Models\Consultation\ConsultationEncounter;
use App\Models\Consultation\ConsultationPolicy;
use App\Models\Examination\ExamAssignment;
use App\Models\Examination\ExamSession;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Room;
use App\Models\Release\ResultDocument;
use App\Models\User;
use App\Notifications\NotificationBusinessValidity;
use App\Notifications\NotificationDelivery;
use App\Notifications\NotificationIntentDispatcher;
use App\Scheduling\AssignmentPlanningMutex;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

function deferralAcceptedApplicant(string $email): AdmissionAttempt
{
    $submission = submitSyntheticApplicant($email, 'Deferral'.substr(hash('sha256', $email), 0, 10));
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    test()->actingAs($registrar)
        ->post(route('admissions.accept', $submission['attempt']), ['expected_version' => 1])
        ->assertRedirect();

    return $submission['attempt']->fresh();
}

function deferralPrepareResult(AdmissionAttempt $attempt): ResultDocument
{
    $cycle = AcademicCycle::query()->findOrFail($attempt->academic_cycle_id);
    $room = Room::query()->where('code', 'RM-101')->firstOrFail();
    $examSession = ExamSession::query()->create([
        'academic_cycle_id' => $cycle->id,
        'room_id' => $room->id,
        'code' => 'EX-DEFERRAL-'.Str::uuid(),
        'status' => ExamSession::STATUS_COMPLETED,
        'starts_at' => now()->subDays(5),
        'effective_end_at' => now()->subDays(5)->addHours(2),
        'closed_at' => now()->subDays(5),
    ]);
    $assignment = ExamAssignment::query()->create([
        'exam_session_id' => $examSession->id,
        'admission_attempt_id' => $attempt->id,
        'status' => ExamAssignment::STATUS_ASSIGNED,
        'source' => ExamAssignment::SOURCE_STAFF_ASSIGNED,
    ]);
    GradingSession::query()->create([
        'exam_session_id' => $examSession->id,
        'status' => GradingSession::STATUS_FINALIZED,
        'opened_at' => now()->subDays(4),
        'finalized_at' => now()->subDays(3),
    ]);
    $document = ResultDocument::query()->create([
        'admission_attempt_id' => $attempt->id,
        'template_version' => 'online-deferral-v1',
        'checksum' => hash('sha256', 'online-deferral-'.$attempt->id),
        'status' => ResultDocument::STATUS_READY,
        'storage_path' => 'results/online-deferral-'.$attempt->id.'.html',
        'preview_path' => 'results/online-deferral-'.$attempt->id.'.html',
        'version' => 1,
    ]);
    $attempt->forceFill(['current_result_document_id' => $document->id])->save();

    return $document;
}

function deferralStarter(): StartOnlineConsultation
{
    return new StartOnlineConsultation(
        app(CapabilityAuthorizer::class),
        app(AssignmentPlanningMutex::class),
        app(ConsultationPolicyResolver::class),
        app(ConsultationMediaReadiness::class),
        app(RecordAuditEvent::class),
        app(NotificationIntentDispatcher::class),
        static fn (): array => ['ready' => true, 'reason' => null],
    );
}

function deferralSavePolicy(AcademicCycle $cycle, User $guidance): ConsultationPolicy
{
    return app(ManageConsultationPolicyAction::class)->handle($cycle, $guidance, [
        'normal_method' => ConsultationPolicy::METHOD_ONLINE,
        'allow_online_exceptions' => false,
        'expected_version' => 0,
    ]);
}

beforeEach(function (): void {
    seedE2Foundation();
    $this->guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $this->cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    Http::preventStrayRequests();
    Http::fake(['*' => Http::response(['unavailable' => true], 503)]);
    config()->set('jitsi.online_consultation_enabled', false);
});

test('deployment deferral denies cycle policy and encounter permissions without changing saved policy state', function (): void {
    $resolver = app(ConsultationPolicyResolver::class);

    expect($resolver->isOnlineEnabled(900001, 900001))->toBeFalse()
        ->and($resolver->permitsEncounter(900001, 900001, 0))->toBeFalse()
        ->and($resolver->permitsEncounter(900001, 900001, 1))->toBeFalse()
        ->and($resolver->permitsEncounter(900001, 900001, null))->toBeFalse();
});

test('enabling the deployment gate preserves online policy defaults and pinned zero encounters', function (): void {
    config()->set('jitsi.online_consultation_enabled', true);
    $resolver = app(ConsultationPolicyResolver::class);

    expect($resolver->isOnlineEnabled(900001, 900001))->toBeTrue()
        ->and($resolver->permitsEncounter(900001, 900001, 0))->toBeTrue()
        ->and($resolver->permitsEncounter(900001, 900001, null))->toBeFalse();
});

test('deployment deferral blocks new and replayed starts and invalidates invitation deliveries', function (): void {
    config(['jitsi.online_consultation_enabled' => true]);
    $policy = deferralSavePolicy($this->cycle, $this->guidance);
    $attempt = deferralAcceptedApplicant('online-deferral-start.'.uniqid().'@example.test');
    deferralPrepareResult($attempt);
    $starter = deferralStarter();
    $key = (string) Str::uuid();

    config(['jitsi.online_consultation_enabled' => false]);
    expect(fn () => $starter->handle($attempt, $this->guidance, $key))
        ->toThrow(ValidationException::class);
    expect(ConsultationEncounter::query()->where('admission_attempt_id', $attempt->id)->exists())->toBeFalse()
        ->and(NotificationDelivery::query()->where('event_type', 'consultation.online_invited.v1')->exists())->toBeFalse();

    config(['jitsi.online_consultation_enabled' => true]);
    $receipt = $starter->handle($attempt, $this->guidance, $key);
    $delivery = NotificationDelivery::query()
        ->where('event_type', 'consultation.online_invited.v1')
        ->where('recipient_id', $attempt->applicant_identity_id)
        ->firstOrFail();
    expect(app(NotificationBusinessValidity::class)->isCurrent($delivery))->toBeTrue();

    config(['jitsi.online_consultation_enabled' => false]);
    expect(fn () => $starter->handle($attempt, $this->guidance, $key))
        ->toThrow(ValidationException::class)
        ->and(app(NotificationBusinessValidity::class)->isCurrent($delivery->fresh()))->toBeFalse()
        ->and(ConsultationPolicy::query()->findOrFail($policy->id)->version)->toBe($policy->version)
        ->and($receipt['encounter_id'])->toBeGreaterThan(0);
});

test('deployment deferral denies encounter entry token issuance and Jitsi admission', function (): void {
    config([
        'jitsi.online_consultation_enabled' => true,
        'jitsi.app_secret' => 'online-deferral-test-secret-32-characters',
        'jitsi.domain' => 'meet.nexiam.test',
        'jitsi.app_id' => 'nexiam-test',
        'jitsi.audience' => 'nexiam',
        'jitsi.admission_secret' => 'online-deferral-admission-secret-32',
    ]);
    deferralSavePolicy($this->cycle, $this->guidance);
    $attempt = deferralAcceptedApplicant('online-deferral-media.'.uniqid().'@example.test');
    deferralPrepareResult($attempt);
    $receipt = deferralStarter()->handle($attempt, $this->guidance, (string) Str::uuid());
    $encounter = ConsultationEncounter::query()->findOrFail($receipt['encounter_id']);
    $token = app(JitsiTokenService::class)->issue($encounter, $this->guidance, 'moderator');

    config(['jitsi.online_consultation_enabled' => false]);
    $this->actingAs($this->guidance)
        ->get(route('consultation.encounter.show', $encounter))
        ->assertForbidden();
    $this->postJson(route('consultation.encounter.token', $encounter))
        ->assertForbidden();
    $this->postJson(route('consultation.jitsi.admission'), [
        'room_name' => $encounter->room_name,
        'participant_id' => app(JitsiTokenService::class)->participantId($this->guidance),
        'token' => $token,
    ], ['X-Jitsi-Admission-Secret' => config('jitsi.admission_secret')])
        ->assertOk()
        ->assertJson(['allowed' => false]);
});

test('deployment deferral blocks direct policy writes without changing saved policy state', function (): void {
    config(['jitsi.online_consultation_enabled' => true]);
    $policy = deferralSavePolicy($this->cycle, $this->guidance);
    config(['jitsi.online_consultation_enabled' => false]);

    expect(fn () => app(ManageConsultationPolicyAction::class)->handle($this->cycle, $this->guidance, [
        'normal_method' => ConsultationPolicy::METHOD_F2F,
        'allow_online_exceptions' => true,
        'expected_version' => $policy->version,
    ]))->toThrow(ValidationException::class);

    $unchanged = ConsultationPolicy::query()->findOrFail($policy->id);
    expect($unchanged->normal_method)->toBe(ConsultationPolicy::METHOD_ONLINE)
        ->and($unchanged->allow_online_exceptions)->toBeFalse()
        ->and($unchanged->version)->toBe($policy->version);
});
