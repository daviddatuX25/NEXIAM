<?php

declare(strict_types=1);

use App\Admission\Queries\ApplicantActionMenuQuery;
use App\Authorization\CapabilityAuthorizer;
use App\Consultation\Actions\StartOnlineConsultation;
use App\Consultation\Queries\OnlineConsultationDetailQuery;
use App\Consultation\Support\ConsultationMediaReadiness;
use App\Consultation\Support\ConsultationPolicyResolver;
use App\Foundation\Actions\RecordAuditEvent;
use App\Jobs\Notifications\ProcessNotificationDelivery;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\ApplicantAccount;
use App\Models\Assessment\GradingSession;
use App\Models\Consultation\ConsultationEncounter;
use App\Models\Consultation\ConsultationPolicy;
use App\Models\Examination\ExamAssignment;
use App\Models\Examination\ExamSession;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Room;
use App\Models\Release\ResultDocument;
use App\Models\User;
use App\Notifications\NotificationDelivery;
use App\Notifications\NotificationIntentDispatcher;
use App\Notifications\NotificationProjection;
use App\Notifications\Queries\NotificationOccurrenceQuery;
use App\Scheduling\AssignmentPlanningMutex;
use App\Setup\Registry\SetupReadinessRegistry;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

beforeEach(function (): void {
    seedE2Foundation();
    $this->guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $this->cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    Http::preventStrayRequests();
    Http::fake(['*' => Http::response(['unavailable' => true], 503)]);
});

function createOnlineDeferralApplicant(string $email): AdmissionAttempt
{
    $lastName = 'Deferral'.substr(hash('sha256', $email), 0, 10);
    $submission = submitSyntheticApplicant($email, $lastName);
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    test()->actingAs($registrar)
        ->post(route('admissions.accept', $submission['attempt']), ['expected_version' => 1])
        ->assertRedirect();

    return $submission['attempt']->fresh();
}

function prepareOnlineDeferralResult(AdmissionAttempt $attempt): ResultDocument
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
    ExamAssignment::query()->create([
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

function onlineDeferralStarter(): StartOnlineConsultation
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

test('deployment disable hides online detail, setup route, and hub definition', function (): void {
    config(['jitsi.online_consultation_enabled' => false]);
    $attempt = createOnlineDeferralApplicant('online-deferral-hidden.'.uniqid().'@example.test');

    expect(app(OnlineConsultationDetailQuery::class)->forGuidance($attempt, $this->guidance))->toBe([
        'visible' => false,
        'can_start' => false,
        'reason' => null,
        'exception_mode' => false,
        'encounter_url' => null,
    ]);
    $this->actingAs($this->guidance)
        ->get(route('setup.consultation-policy.index'))
        ->assertNotFound();
    $this->actingAs($this->guidance)
        ->post(route('setup.consultation-policy.update'), [
            'academic_cycle_id' => $this->cycle->id,
            'normal_method' => ConsultationPolicy::METHOD_F2F,
            'allow_online_exceptions' => false,
            'expected_version' => 0,
        ])
        ->assertNotFound();
    expect(ConsultationPolicy::query()->where('academic_cycle_id', $this->cycle->id)->exists())->toBeFalse();

    $institution = Institution::query()->findOrFail($attempt->institution_id);
    $registry = app(SetupReadinessRegistry::class);
    expect(collect($registry->forInstitution($institution))->pluck('key')->all())
        ->not->toContain('consultation_policy')
        ->and($registry->get('consultation_policy')->checks($institution)[0]['action_href'])
        ->toBeNull();
});

test('deployment disable suppresses existing online invitations from applicant and staff projections only', function (): void {
    config(['jitsi.online_consultation_enabled' => true]);
    $attempt = createOnlineDeferralApplicant('online-deferral-notice.'.uniqid().'@example.test');
    prepareOnlineDeferralResult($attempt);
    onlineDeferralStarter()->handle($attempt, $this->guidance, (string) Str::uuid());

    $delivery = NotificationDelivery::query()
        ->where('event_type', 'consultation.online_invited.v1')
        ->where('recipient_id', $attempt->applicant_identity_id)
        ->firstOrFail();
    app()->call([new ProcessNotificationDelivery((string) $delivery->id), 'handle']);
    $applicant = User::factory()->create();
    ApplicantAccount::query()->updateOrCreate(
        ['applicant_identity_id' => $attempt->applicant_identity_id],
        ['user_id' => $applicant->id],
    );

    $occurrences = app(NotificationOccurrenceQuery::class);
    $domains = $occurrences->accessibleDomains($this->guidance);
    $visibleActivity = $occurrences->activity($this->guidance, $domains, [
        'domain' => 'results',
        'search' => 'consultation.online_invited.v1',
    ]);
    expect(collect(app(NotificationProjection::class)->list($applicant))->pluck('id'))
        ->toContain($delivery->id)
        ->and(collect($visibleActivity->items())->pluck('safe_summary'))
        ->toContain('Online consultation invitation sent');

    config(['jitsi.online_consultation_enabled' => false]);
    $onlineMenuKeys = collect(app(ApplicantActionMenuQuery::class)->for($attempt, $this->guidance))->pluck('key');
    expect($onlineMenuKeys->filter(fn (string $key): bool => str_starts_with($key, 'online_encounter_')))
        ->toBeEmpty();
    $hiddenActivity = $occurrences->activity($this->guidance, $domains, [
        'domain' => 'results',
        'search' => 'consultation.online_invited.v1',
    ]);
    expect(collect(app(NotificationProjection::class)->list($applicant))->pluck('id'))
        ->not->toContain($delivery->id)
        ->and(collect($hiddenActivity->items())->pluck('safe_summary'))
        ->not->toContain('Online consultation invitation sent')
        ->and($delivery->fresh()->status)->toBe(NotificationDelivery::STATUS_DELIVERED)
        ->and($delivery->fresh()->event_type)->toBe('consultation.online_invited.v1')
        ->and(ConsultationEncounter::query()->where('admission_attempt_id', $attempt->id)->exists())->toBeTrue();
});
