<?php

use App\Admission\Actions\AcceptAdmissionAttempt;
use App\Admission\Actions\AuthenticateApplicantWithAccessKey;
use App\Examination\Actions\AssignApplicantToExamSession;
use App\Examination\Actions\CreateExamSession;
use App\Examination\Actions\ExtendExamSession;
use App\Examination\Actions\PublishExamSession;
use App\Examination\Actions\RevertStartedExamSession;
use App\Examination\Actions\StartExamSession;
use App\Examination\Actions\UnpublishExamSession;
use App\Examination\Actions\UpdateDraftExamSession;
use App\Examination\Support\PublishedExamInterval;
use App\Models\Examination\ExamSession;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Room;
use App\Models\Printing\PrintJob;
use App\Models\Reports\ReportTemplate;
use App\Models\User;
use App\Notifications\Policies\ExamNotificationPolicy;
use App\Reports\Services\IcatApplicationFormContext;
use Database\Seeders\ReportTemplateSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

beforeEach(function (): void {
    seedE2Foundation();
    $this->freezeSecond();
    Queue::fake();
    (new ReportTemplateSeeder)->run();
    $this->guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $this->registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $fixture = submitSyntheticApplicant('published.interval@example.test', 'Interval');
    $this->attempt = app(AcceptAdmissionAttempt::class)->handle($fixture['attempt'], $this->registrar, 1);
    $this->applicant = app(AuthenticateApplicantWithAccessKey::class)->handle($fixture['access_token'], '2001-01-01');
    $this->cycle = AcademicCycle::query()->findOrFail($this->attempt->academic_cycle_id);
    $this->room = Room::query()->where('code', 'RM-101')->firstOrFail();
    $this->startsAt = now()->addDays(4)->setTime(0, 0);
    $this->session = app(CreateExamSession::class)->handle(
        $this->cycle, $this->room, 'PUBLISHED-INTERVAL',
        $this->startsAt->toDateTimeString(), $this->startsAt->copy()->addHours(3)->toDateTimeString(),
        $this->guidance, ExamSession::SEATING_MODE_SIMPLE_CAPACITY,
    );
    app(AssignApplicantToExamSession::class)->handle($this->session, $this->attempt, $this->guidance);
    $this->combined = ReportTemplate::query()->where('document_checksum', IcatApplicationFormContext::COMBINED_TEMPLATE_CHECKSUM)->firstOrFail();
    $this->permit = ReportTemplate::query()->where('document_checksum', IcatApplicationFormContext::PERMIT_TEMPLATE_CHECKSUM)->firstOrFail();
});

it('atomically captures actual publication times without inventing notification policy', function (): void {
    expect($this->session->published_schedule_snapshot)->toBeNull()
        ->and(DB::table('exam_sessions')->where('id', $this->session->id)->value('published_schedule_snapshot'))->toBeNull();
    $policy = ExamNotificationPolicy::fromStorage($this->cycle->exam_notification_policy)
        ->withSessionOverride($this->session->notification_policy);
    try {
        DB::transaction(function (): void {
            app(PublishExamSession::class)->handle($this->session, $this->guidance, $this->session->version);
            throw new RuntimeException('rollback publication');
        });
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toBe('rollback publication');
    }
    expect($this->session->fresh()->status)->toBe(ExamSession::STATUS_DRAFT)
        ->and($this->session->fresh()->notification_policy_snapshot)->toBeNull()
        ->and($this->session->fresh()->published_schedule_snapshot)->toBeNull();
    $published = app(PublishExamSession::class)->handle($this->session, $this->guidance, $this->session->version);
    $snapshot = $published->notification_policy_snapshot;
    $schedule = $published->published_schedule_snapshot;
    expect($snapshot)->toBe($policy->snapshot($published->version))
        ->and(ExamNotificationPolicy::fromSnapshot($published->notification_policy_snapshot)->toArray())->toBe($policy->toArray())
        ->and($schedule['publication_version'])->toBe($published->version)
        ->and($schedule['published_at'])->toBe($published->published_at->toIso8601String())
        ->and($schedule['starts_at'])->toBe($published->starts_at->toIso8601String())
        ->and($schedule['ends_at'])->toBe($published->effective_end_at->toIso8601String());
});

it('keeps the published 08–11 permit and applicant interval after actual 07–10 conduct', function (): void {
    $published = app(PublishExamSession::class)->handle($this->session, $this->guidance, $this->session->version);
    $frozen = $published->notification_policy_snapshot;
    $frozenSchedule = $published->published_schedule_snapshot;
    $this->travelTo($this->startsAt->copy()->subHour());
    $started = app(StartExamSession::class)->handle($published, $this->guidance, $published->version, 180);
    expect($started->started_at->toImmutable()->setTimezone('Asia/Manila')->format('H:i'))->toBe('07:00')
        ->and($started->effective_end_at->toImmutable()->setTimezone('Asia/Manila')->format('H:i'))->toBe('10:00')
        ->and($started->notification_policy_snapshot)->toBe($frozen)
        ->and($started->published_schedule_snapshot)->toBe($frozenSchedule)
        ->and(PublishedExamInterval::resolve($started)['ends_at']->setTimezone('Asia/Manila')->format('H:i'))->toBe('11:00')
        ->and(IcatApplicationFormContext::hasCurrentPublishedAssignment($this->attempt->fresh()))->toBeTrue();
    $fields = app(IcatApplicationFormContext::class)->forAttempt($this->attempt->fresh(), $this->permit)['fields'];
    expect($fields['exam_interval'])->toContain('8:00 AM – 11:00 AM')
        ->and($fields['exam_am'])->toBe('X');
    $this->actingAs($this->applicant)->get(route('applicant.schedule'))->assertOk()
        ->assertInertia(fn ($page) => $page->where('assignment.session.start_time', '08:00')
            ->where('assignment.session.end_time', '11:00')
            ->where('assignment.session.published_interval_available', true)
            ->where('assignment.session.effective_end_at', $started->effective_end_at->toIso8601String())
            ->where('icat_form.permit_template_id', $this->permit->id));
});

it('restores the exact published end after an early start with a different conduct duration', function (): void {
    $published = app(PublishExamSession::class)->handle($this->session, $this->guidance, $this->session->version);
    $snapshot = $published->notification_policy_snapshot;
    $schedule = $published->published_schedule_snapshot;
    $identity = PublishedExamInterval::resolve($published)['identity'];
    $this->travelTo($this->startsAt->copy()->subHour());
    $started = app(StartExamSession::class)->handle($published, $this->guidance, $published->version, 90);
    expect($started->effective_end_at->toImmutable()->setTimezone('Asia/Manila')->format('H:i'))->toBe('08:30');
    $reverted = app(RevertStartedExamSession::class)->handle($started, $this->guidance, $started->version);
    expect($reverted->status)->toBe(ExamSession::STATUS_PUBLISHED)
        ->and($reverted->started_at)->toBeNull()
        ->and($reverted->closed_at)->toBeNull()
        ->and($reverted->version)->toBe($started->version + 1)
        ->and($reverted->effective_end_at->toImmutable()->setTimezone('Asia/Manila')->format('H:i'))->toBe('11:00')
        ->and($reverted->notification_policy_snapshot)->toBe($snapshot)
        ->and($reverted->published_schedule_snapshot)->toBe($schedule)
        ->and(PublishedExamInterval::resolve($reverted)['identity'])->toBe($identity)
        ->and(IcatApplicationFormContext::hasCurrentPublishedAssignment($this->attempt->fresh()))->toBeTrue();
    $fields = app(IcatApplicationFormContext::class)->forAttempt($this->attempt->fresh(), $this->permit)['fields'];
    expect($fields['exam_interval'])->toContain('8:00 AM – 11:00 AM')->and($fields['exam_am'])->toBe('X');
    $this->actingAs($this->applicant)->get(route('applicant.schedule'))->assertOk()
        ->assertInertia(fn ($page) => $page->where('assignment.session.start_time', '08:00')
            ->where('assignment.session.end_time', '11:00')->where('assignment.session.published_interval_available', true)
            ->where('icat_form.permit_template_id', $this->permit->id));
});

it('retains a legacy reversal provenance hold through extensions until a fresh explicit publication', function (bool $hadPolicySnapshot): void {
    $published = app(PublishExamSession::class)->handle($this->session, $this->guidance, $this->session->version);
    $snapshot = $hadPolicySnapshot ? $published->notification_policy_snapshot : null;
    $published->update(['notification_policy_snapshot' => $snapshot, 'published_schedule_snapshot' => null]);
    $policyBefore = ExamNotificationPolicy::fromSnapshot($snapshot)?->toArray();
    $this->travelTo($this->startsAt->copy()->subHour());
    $published->update([
        'status' => ExamSession::STATUS_IN_PROGRESS,
        'started_at' => now(),
        'effective_end_at' => now()->addMinutes(90),
        'version' => $published->version + 1,
    ]);
    $started = $published->fresh();
    $reverted = app(RevertStartedExamSession::class)->handle($started, $this->guidance, $started->version);
    $heldSnapshot = $reverted->published_schedule_snapshot;
    $hold = $heldSnapshot;
    $policyAfter = $reverted->notification_policy_snapshot;
    expect($hold['state'])->toBe('provenance_unavailable')
        ->and($hold['session_id'])->toBe($reverted->id)
        ->and($hold['academic_cycle_id'])->toBe($this->attempt->academic_cycle_id)
        ->and($hold['institution_id'])->toBe($this->attempt->institution_id)
        ->and($hold['published_at'])->toBe($reverted->published_at->toIso8601String())
        ->and($hold)->not->toHaveKeys(['starts_at', 'ends_at'])
        ->and($policyAfter)->toBe($snapshot)
        ->and(ExamNotificationPolicy::fromSnapshot($reverted->notification_policy_snapshot)?->toArray())->toBe($policyBefore)
        ->and(PublishedExamInterval::resolve($reverted))->toBeNull()
        ->and(IcatApplicationFormContext::hasCurrentPublishedAssignment($this->attempt->fresh()))->toBeFalse();
    $extended = app(ExtendExamSession::class)->handle($reverted, $this->guidance, $reverted->version, $reverted->effective_end_at->copy()->addMinutes(30));
    expect($extended->published_schedule_snapshot)->toBe($heldSnapshot)
        ->and($extended->notification_policy_snapshot)->toBe($snapshot)
        ->and(PublishedExamInterval::resolve($extended))->toBeNull();
    $fields = app(IcatApplicationFormContext::class)->forAttempt($this->attempt->fresh(), $this->combined)['fields'];
    expect($fields['exam_interval'])->toBe('')
        ->and($fields['permit_statement'])->toBe(IcatApplicationFormContext::INTERVAL_UNAVAILABLE_STATEMENT);
    $draft = app(UnpublishExamSession::class)->handle($extended, $this->guidance, $extended->version, 'Explicitly establish the current appointment');
    expect($draft->notification_policy_snapshot)->toBeNull()
        ->and($draft->published_schedule_snapshot)->toBeNull()
        ->and(PublishedExamInterval::resolve($draft))->toBeNull();
    $updated = app(UpdateDraftExamSession::class)->handle(
        $draft, $this->cycle, $this->room, $draft->code,
        $this->startsAt->toDateTimeString(), $this->startsAt->copy()->addHours(3)->toDateTimeString(),
        $this->guidance, $draft->version, ExamSession::SEATING_MODE_SIMPLE_CAPACITY,
    );
    $republished = app(PublishExamSession::class)->handle($updated, $this->guidance, $updated->version);
    expect(PublishedExamInterval::resolve($republished)['ends_at']->setTimezone('Asia/Manila')->format('H:i'))->toBe('11:00')
        ->and($republished->published_schedule_snapshot)->not->toHaveKey('state')
        ->and(IcatApplicationFormContext::hasCurrentPublishedAssignment($this->attempt->fresh()))->toBeTrue();
})->with(['retained policy snapshot' => true, 'no policy snapshot' => false]);

it('captures known unstarted legacy times before new conduct without inventing publication policy or revision', function (bool $hadPolicySnapshot): void {
    $published = app(PublishExamSession::class)->handle($this->session, $this->guidance, $this->session->version);
    $snapshot = $hadPolicySnapshot ? $published->notification_policy_snapshot : null;
    $published->update(['notification_policy_snapshot' => $snapshot, 'published_schedule_snapshot' => null]);
    $policyBefore = ExamNotificationPolicy::fromSnapshot($snapshot)?->toArray();
    $this->travelTo($this->startsAt->copy()->subHour());
    $started = app(StartExamSession::class)->handle($published, $this->guidance, $published->version, 90);
    $captured = $started->published_schedule_snapshot;
    $policyAfter = $started->notification_policy_snapshot;
    expect($captured['source'])->toBe('pre_conduct_current_interval')
        ->and($captured['publication_version'])->toBe($snapshot['session_version'] ?? null)
        ->and($captured['capture_version'])->toBe($started->version)
        ->and($captured['captured_at'])->toBe($started->started_at->toIso8601String())
        ->and($captured['published_at'])->toBe($published->published_at->toIso8601String())
        ->and($policyAfter)->toBe($snapshot)
        ->and(ExamNotificationPolicy::fromSnapshot($started->notification_policy_snapshot)?->toArray())->toBe($policyBefore)
        ->and($started->effective_end_at->toImmutable()->setTimezone('Asia/Manila')->format('H:i'))->toBe('08:30')
        ->and(PublishedExamInterval::resolve($started)['ends_at']->setTimezone('Asia/Manila')->format('H:i'))->toBe('11:00')
        ->and(IcatApplicationFormContext::hasCurrentPublishedAssignment($this->attempt->fresh()))->toBeTrue();
    $fields = app(IcatApplicationFormContext::class)->forAttempt($this->attempt->fresh(), $this->permit)['fields'];
    expect($fields['exam_interval'])->toContain('8:00 AM – 11:00 AM');
    $reverted = app(RevertStartedExamSession::class)->handle($started, $this->guidance, $started->version);
    expect($reverted->notification_policy_snapshot)->toBe($started->notification_policy_snapshot)
        ->and($reverted->published_schedule_snapshot)->toBe($captured)
        ->and($reverted->effective_end_at->toImmutable()->setTimezone('Asia/Manila')->format('H:i'))->toBe('11:00');
    $extended = app(ExtendExamSession::class)->handle($reverted, $this->guidance, $reverted->version, $reverted->effective_end_at->copy()->addHour());
    expect(PublishedExamInterval::resolve($extended)['ends_at']->setTimezone('Asia/Manila')->format('H:i'))->toBe('12:00')
        ->and($extended->published_schedule_snapshot['source'])->toBe('pre_conduct_current_interval')
        ->and($extended->published_schedule_snapshot['publication_version'])->toBe($snapshot['session_version'] ?? null);
})->with(['existing policy' => true, 'no original policy snapshot' => false]);

it('never overwrites unavailable or malformed legacy metadata when conduct starts', function (mixed $entry): void {
    $published = app(PublishExamSession::class)->handle($this->session, $this->guidance, $this->session->version);
    $snapshot = $published->notification_policy_snapshot;
    $published->update(['published_schedule_snapshot' => $entry]);
    $this->travelTo($this->startsAt->copy()->subHour());
    $started = app(StartExamSession::class)->handle($published, $this->guidance, $published->version, 90);
    expect($started->notification_policy_snapshot)->toBe($snapshot)
        ->and($started->published_schedule_snapshot)->toBe($entry)
        ->and(PublishedExamInterval::resolve($started))->toBeNull()
        ->and(IcatApplicationFormContext::hasCurrentPublishedAssignment($this->attempt->fresh()))->toBeFalse();
})->with([
    'explicit unavailable provenance' => [['schema_version' => 1, 'state' => 'provenance_unavailable']],
    'invalid empty marker' => [[]],
    'malformed marker' => ['invalid'],
]);

it('invalidates prior permit pins when an unchanged interval is republished', function (): void {
    $published = app(PublishExamSession::class)->handle($this->session, $this->guidance, $this->session->version);
    $firstIdentity = PublishedExamInterval::resolve($published)['identity'];
    $response = $this->actingAs($this->applicant)->postJson(route('document-printing.render'), [
        'template_id' => $this->permit->id, 'surface_key' => IcatApplicationFormContext::SURFACE_KEY,
        'grain' => 'student', 'attempt_ids' => [$this->attempt->id],
    ])->assertAccepted();
    $job = PrintJob::query()->findOrFail($response->json('job_id'));
    $pins = $job->pinned_input_json;
    $job->update(['status' => PrintJob::STATUS_READY]);
    $draft = app(UnpublishExamSession::class)->handle($published, $this->guidance, $published->version, 'Reconfirm publication');
    expect(PublishedExamInterval::resolve($draft))->toBeNull();
    $republished = app(PublishExamSession::class)->handle($draft, $this->guidance, $draft->version);
    expect(PublishedExamInterval::resolve($republished)['identity'])->not->toBe($firstIdentity);
    $this->actingAs($this->applicant)->getJson(route('document-printing.jobs.status', $job->id))->assertConflict();
    expect($job->fresh()->pinned_input_json)->toBe($pins);
    $next = $this->postJson(route('document-printing.render'), [
        'template_id' => $this->permit->id, 'surface_key' => IcatApplicationFormContext::SURFACE_KEY,
        'grain' => 'student', 'attempt_ids' => [$this->attempt->id],
    ])->assertAccepted();
    expect($next->json('job_id'))->not->toBe($job->id);
});

it('uses unstarted legacy times without backfill but holds unknown historical conduct', function (string $status): void {
    $published = app(PublishExamSession::class)->handle($this->session, $this->guidance, $this->session->version);
    $snapshot = $published->notification_policy_snapshot;
    $published->update(['published_schedule_snapshot' => null]);
    expect(PublishedExamInterval::resolve($published))->not->toBeNull()
        ->and($published->fresh()->notification_policy_snapshot)->toBe($snapshot);
    $published->update([
        'status' => $status, 'started_at' => $this->startsAt->copy()->subDay(),
        'effective_end_at' => $this->startsAt->copy()->subDay()->addHours(2),
        'closed_at' => $status === ExamSession::STATUS_COMPLETED ? $this->startsAt->copy()->subDay()->addHours(2) : null,
        'version' => $published->version + 1,
    ]);
    expect(PublishedExamInterval::resolve($published))->toBeNull()
        ->and(IcatApplicationFormContext::hasCurrentPublishedAssignment($this->attempt->fresh()))->toBeFalse();
    $fields = app(IcatApplicationFormContext::class)->forAttempt($this->attempt->fresh(), $this->combined)['fields'];
    expect($fields['exam_interval'])->toBe('')->and($fields['exam_date'])->toBe('')
        ->and($fields['permit_statement'])->toBe(IcatApplicationFormContext::INTERVAL_UNAVAILABLE_STATEMENT)
        ->and($fields['permit_statement'])->not->toContain('awaiting schedule publication');
    $this->actingAs($this->applicant)->get(route('applicant.schedule'))->assertOk()
        ->assertInertia(fn ($page) => $page->where('icat_form', null)
            ->where('assignment.session.scheduled_at', null)->where('assignment.session.end_time', null)
            ->where('assignment.session.published_interval_available', false)
            ->where('assignment.session.published_interval_guidance', PublishedExamInterval::UNAVAILABLE_GUIDANCE));
    $this->postJson(route('document-printing.render'), [
        'template_id' => $this->permit->id, 'surface_key' => IcatApplicationFormContext::SURFACE_KEY,
        'grain' => 'student', 'attempt_ids' => [$this->attempt->id],
    ])->assertUnprocessable();
    actingAsAdmissionSupportStaff($this, $this->registrar)->postJson(route('document-printing.render'), [
        'template_id' => $this->combined->id, 'surface_key' => IcatApplicationFormContext::SURFACE_KEY,
        'grain' => 'student', 'attempt_ids' => [$this->attempt->id],
    ])->assertAccepted();
    expect($published->fresh()->notification_policy_snapshot)->toBe($snapshot);
})->with([ExamSession::STATUS_IN_PROGRESS, ExamSession::STATUS_COMPLETED]);

it('preserves explicit pre-start schedule extensions without treating live extensions as scheduled', function (): void {
    $published = app(PublishExamSession::class)->handle($this->session, $this->guidance, $this->session->version);
    $extended = app(ExtendExamSession::class)->handle($published, $this->guidance, $published->version, $published->effective_end_at->copy()->addHour());
    $identity = PublishedExamInterval::resolve($extended)['identity'];
    expect(PublishedExamInterval::resolve($extended)['ends_at']->setTimezone('Asia/Manila')->format('H:i'))->toBe('12:00');
    $this->travelTo($this->startsAt->copy()->subHour());
    $started = app(StartExamSession::class)->handle($extended, $this->guidance, $extended->version, 180);
    $liveExtended = app(ExtendExamSession::class)->handle($started, $this->guidance, $started->version, $started->effective_end_at->copy()->addHour());
    expect(PublishedExamInterval::resolve($liveExtended)['identity'])->toBe($identity)
        ->and(PublishedExamInterval::resolve($liveExtended)['ends_at']->setTimezone('Asia/Manila')->format('H:i'))->toBe('12:00');
});

it('uses semantic identity independent of JSONB key ordering and irrelevant extra fields', function (bool $preConductCapture): void {
    $published = app(PublishExamSession::class)->handle($this->session, $this->guidance, $this->session->version);
    if ($preConductCapture) {
        $published->update(['published_schedule_snapshot' => null, 'notification_policy_snapshot' => null]);
        $this->travelTo($this->startsAt->copy()->subHour());
        $session = app(StartExamSession::class)->handle($published, $this->guidance, $published->version, 90);
    } else {
        $session = $published;
    }
    $original = $session->published_schedule_snapshot;
    $identity = PublishedExamInterval::resolve($session)['identity'];
    $reordered = array_reverse($original, true);
    $reordered['irrelevant_future_metadata'] = ['second' => 2, 'first' => 1];
    $session->update(['published_schedule_snapshot' => $reordered]);
    expect(PublishedExamInterval::resolve($session)['identity'])->toBe($identity)
        ->and(PublishedExamInterval::resolve($session->fresh())['identity'])->toBe($identity);

    $changed = $original;
    $newEnd = $this->startsAt->copy()->addHours(4);
    $changed['ends_at'] = $newEnd->toIso8601String();
    $session->update([
        'published_schedule_snapshot' => $changed,
        ...($preConductCapture ? [] : ['effective_end_at' => $newEnd]),
    ]);
    expect(PublishedExamInterval::resolve($session)['identity'])->not->toBe($identity);

    $changedRevision = $original;
    $changedRevision['schedule_version'] = $session->version + 1;
    $session->update([
        'published_schedule_snapshot' => $changedRevision,
        'version' => $session->version + 1,
        ...($preConductCapture ? [] : ['effective_end_at' => $this->startsAt->copy()->addHours(3)]),
    ]);
    expect(PublishedExamInterval::resolve($session)['identity'])->not->toBe($identity);
})->with(['publication capture' => false, 'honest legacy pre-conduct capture' => true]);

it('fails closed on mismatched publication scope, chronology or snapshot revisions', function (string $field, mixed $value): void {
    $published = app(PublishExamSession::class)->handle($this->session, $this->guidance, $this->session->version);
    $snapshot = $published->published_schedule_snapshot;
    $snapshot[$field] = $value;
    $published->update(['published_schedule_snapshot' => $snapshot]);
    expect(PublishedExamInterval::resolve($published))->toBeNull()
        ->and(IcatApplicationFormContext::hasCurrentPublishedAssignment($this->attempt->fresh()))->toBeFalse();
})->with([
    'foreign session' => ['session_id', -1],
    'foreign cycle' => ['academic_cycle_id', -1],
    'foreign institution' => ['institution_id', -1],
    'future schedule revision' => ['schedule_version', PHP_INT_MAX],
    'publication revision mismatch' => ['publication_version', -1],
    'old publication timestamp' => ['published_at', '2020-01-01T00:00:00+00:00'],
    'reversed interval' => ['ends_at', '2020-01-01T00:00:00+00:00'],
    'invalid date' => ['ends_at', '2026-02-31T00:00:00+00:00'],
]);
