<?php

declare(strict_types=1);

use App\Admission\Actions\AcceptAdmissionAttempt;
use App\Admission\Actions\AuthenticateApplicantWithAccessKey;
use App\Admission\Actions\DismissAdmissionAttempt;
use App\Admission\Actions\ReconsiderAdmissionAttempt;
use App\Assessment\Actions\AcceptAssessmentRawResults;
use App\Assessment\Support\IndividualScoringReadiness;
use App\Authorization\CapabilityCatalog;
use App\Examination\Actions\AccommodateApplicantExamSession;
use App\Examination\Actions\AssignApplicantToExamSession;
use App\Examination\Actions\BindAssessmentAdministration;
use App\Examination\Actions\BulkAssignApplicantsToExamSession;
use App\Examination\Actions\ChangeApplicantExamSlot;
use App\Examination\Actions\CloseExamSession;
use App\Examination\Actions\CreateDirectAssessmentCohort;
use App\Examination\Actions\OpenExamSessionReservation;
use App\Examination\Actions\PublishExamSession;
use App\Examination\Actions\RecordExamAttendance;
use App\Examination\Actions\RecordExamSubmission;
use App\Examination\Actions\RecordExamSubmissionBulk;
use App\Examination\Actions\ReserveExamSlot;
use App\Examination\Actions\SessionQrCheckinAction;
use App\Examination\Actions\SyncOfflineAttendance;
use App\Examination\Queries\MonitoringRosterQuery;
use App\Jobs\Printing\PrepareDocumentPrintJob;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Assessment\AssessmentRawResultRevision;
use App\Models\Assessment\AssessmentScoringRun;
use App\Models\Examination\ExamAssignment;
use App\Models\Examination\ExamAttendanceRecord;
use App\Models\Examination\ExamSession;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\AuditEvent;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Operation;
use App\Models\Foundation\Room;
use App\Models\Printing\PrintJob;
use App\Models\Reports\ReportTemplate;
use App\Models\User;
use App\Notifications\NotificationDelivery;
use App\Reports\Services\IcatApplicationFormContext;
use App\Scheduling\Actions\AutoAssignEligibleAttempt;
use App\Scheduling\Actions\CommitCohortDistribution;
use App\Scheduling\Actions\RecoverPendingPostSubmitAutoAssigns;
use App\Scheduling\AssignmentInvariant;
use App\Scheduling\CandidatePoolQuery;
use App\Scheduling\CohortPlanner;
use App\Scheduling\Exceptions\StalePlanConflictException;
use App\Scheduling\Jobs\AutoAssignSubmittedAttemptJob;
use App\Scheduling\Queries\SchedulingWaitlistQuery;
use App\Setup\Actions\StoreApplicationWindow;
use App\Setup\Actions\UpdateApplicationWindow;
use Database\Seeders\ReportTemplateSeeder;
use Illuminate\Queue\Connectors\ConnectorInterface;
use Illuminate\Queue\SyncQueue;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;

require_once __DIR__.'/../../Support/NormConversionFixtures.php';

test('application windows fail closed by default and require exact window_id and revision on updates', function (): void {
    seedE2Foundation();

    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $window = $cycle->primaryWindow();
    expect($window)->not->toBeNull()
        ->and($window->requiresAcceptanceForExamScheduling())->toBeTrue();

    // Missing or mismatched window provenance fails closed
    $pending = submitSyntheticApplicant('pending-default@example.test', 'DefaultGate')['attempt'];
    expect($pending->isExamEligible())->toBeFalse()
        ->and($pending->canContinueExistingExamSitting())->toBeFalse();

    $pending->update(['application_window_id' => null]);
    expect($pending->fresh()->isExamEligible())->toBeFalse();

    // Unauthorized staff (non-setup actor) is denied 403
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $this->actingAs($guidance)
        ->put(route('setup.cycles.update', $cycle), [
            'school_year' => $cycle->school_year,
            'semester' => (string) $cycle->semester,
            'exam_scheduling_requires_acceptance' => false,
            'window_id' => $window->id,
            'expected_window_version' => $window->version,
        ])
        ->assertForbidden();

    $admin = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    if (! $admin->can('setup.cycles.manage')) {
        $admin = User::query()->whereHas('staffProfile', fn ($q) => $q->where('office', 'admin'))->first() ?? $admin;
    }

    // Missing window_id is rejected
    $this->actingAs($admin)
        ->from(route('setup.cycles.edit', $cycle))
        ->put(route('setup.cycles.update', $cycle), [
            'school_year' => $cycle->school_year,
            'semester' => (string) $cycle->semester,
            'exam_scheduling_requires_acceptance' => false,
            'expected_window_version' => $window->version,
        ])
        ->assertSessionHasErrors('exam_scheduling_requires_acceptance');

    // Wrong window_id or stale expected_window_version is rejected
    $this->actingAs($admin)
        ->from(route('setup.cycles.edit', $cycle))
        ->put(route('setup.cycles.update', $cycle), [
            'school_year' => $cycle->school_year,
            'semester' => (string) $cycle->semester,
            'exam_scheduling_requires_acceptance' => false,
            'window_id' => $window->id + 999,
            'expected_window_version' => $window->version,
        ])
        ->assertSessionHasErrors('window_id');

    $this->actingAs($admin)
        ->from(route('setup.cycles.edit', $cycle))
        ->put(route('setup.cycles.update', $cycle), [
            'school_year' => $cycle->school_year,
            'semester' => (string) $cycle->semester,
            'exam_scheduling_requires_acceptance' => false,
            'window_id' => $window->id,
            'expected_window_version' => 999,
        ])
        ->assertSessionHasErrors('exam_scheduling_requires_acceptance');

    expect($window->fresh()->requiresAcceptanceForExamScheduling())->toBeTrue();

    // UpdateApplicationWindow and StoreApplicationWindow also enforce window_id + expected_version
    expect(fn () => app(UpdateApplicationWindow::class)->handle(
        $window,
        ['exam_scheduling_requires_acceptance' => false, 'expected_version' => 999, 'window_id' => $window->id],
        $admin,
    ))->toThrow(ValidationException::class);

    expect(fn () => app(StoreApplicationWindow::class)->handle([
        'academic_cycle_id' => $cycle->id,
        'code' => $window->code,
        'name' => $window->name,
        'opens_at' => $window->opens_at->toDateTimeString(),
        'closes_at' => $window->closes_at->toDateTimeString(),
        'status' => $window->status,
        'exam_scheduling_requires_acceptance' => false,
        'window_id' => $window->id,
        'expected_version' => 999,
    ], $admin))->toThrow(ValidationException::class);

    // Valid toggle ON -> OFF with exact window_id & expected_window_version
    $this->actingAs($admin)
        ->put(route('setup.cycles.update', $cycle), [
            'school_year' => $cycle->school_year,
            'semester' => (string) $cycle->semester,
            'exam_scheduling_requires_acceptance' => false,
            'window_id' => $window->id,
            'expected_window_version' => 1,
        ])
        ->assertRedirect(route('setup.cycles'));

    $window->refresh();
    expect($window->requiresAcceptanceForExamScheduling())->toBeFalse()
        ->and($window->version)->toBe(2);

    $audit = AuditEvent::query()
        ->where('event_type', 'setup.window_exam_scheduling_policy_updated')
        ->latest('id')
        ->first();
    expect($audit)->not->toBeNull()
        ->and($audit->payload['old_requires_acceptance'])->toBeTrue()
        ->and($audit->payload['new_requires_acceptance'])->toBeFalse()
        ->and($audit->payload['version'])->toBe(2);
});

test('opted-in pending applicant withholds draft details, downloads real Form 1b PDF, binds kit, records score, and keeps review intact', function (): void {
    seedE2Foundation();
    Storage::fake('sensitive');
    (new ReportTemplateSeeder)->run();

    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $institution = Institution::query()->findOrFail($cycle->institution_id);
    $window = $cycle->primaryWindow();
    $window->update(['exam_scheduling_requires_acceptance' => false]);

    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    foreach ([
        CapabilityCatalog::GUIDANCE_ASSESSMENT_CATALOG,
        CapabilityCatalog::GUIDANCE_BOOKLET_MANAGE,
        CapabilityCatalog::GUIDANCE_BOOKLET_CONTENT,
        CapabilityCatalog::GUIDANCE_EXAM_SCHEDULE,
        CapabilityCatalog::GUIDANCE_SCORING_MANUAL,
    ] as $perm) {
        Permission::findOrCreate($perm, 'web');
    }
    $guidance->givePermissionTo([
        CapabilityCatalog::GUIDANCE_ASSESSMENT_CATALOG,
        CapabilityCatalog::GUIDANCE_BOOKLET_MANAGE,
        CapabilityCatalog::GUIDANCE_BOOKLET_CONTENT,
        CapabilityCatalog::GUIDANCE_EXAM_SCHEDULE,
        CapabilityCatalog::GUIDANCE_SCORING_MANUAL,
    ]);

    $room = Room::query()->where('code', 'RM-101')->firstOrFail();
    $kitVersion = createTestActiveKitVersionFor($this, $guidance, $institution, $cycle, 'OPTIN-KIT');

    $session = ExamSession::factory()->create([
        'academic_cycle_id' => $cycle->id,
        'room_id' => $room->id,
        'test_kit_version_id' => $kitVersion->id,
        'test_instrument_version_id' => $kitVersion->test_instrument_version_id,
        'status' => ExamSession::STATUS_DRAFT,
        'auto_assign_enabled' => false,
        'starts_at' => now()->addDays(5)->setTime(8, 0),
        'effective_end_at' => now()->addDays(5)->setTime(11, 0),
    ]);
    app(OpenExamSessionReservation::class)->handle($session, $guidance, (int) $session->version);

    $submitted = submitSyntheticApplicant('optedin-pending@example.test', 'OptedIn');
    $attempt = $submitted['attempt']->fresh();
    expect($attempt->status)->toBe(AdmissionAttempt::STATUS_PENDING)
        ->and($attempt->accepted_at)->toBeNull()
        ->and($attempt->isExamEligible())->toBeTrue();

    $pool = app(CandidatePoolQuery::class)->forCandidateListSafe($cycle->id, $attempt->institution_id, 50);
    expect(collect($pool['candidates'])->pluck('candidate_ref'))->toContain($attempt->reference_code);

    $waitlist = app(SchedulingWaitlistQuery::class)->forDomain('exam', $attempt->institution_id, $cycle->id, ['readiness' => 'ready']);
    $row = collect($waitlist['applicants']['data'])->firstWhere('attempt_id', $attempt->id);
    expect($row)->not->toBeNull()
        ->and($row['stage_code'])->toBe('ready_pending_review');

    $applicant = app(AuthenticateApplicantWithAccessKey::class)->handle($submitted['access_token'], '2001-01-01');
    $this->actingAs($applicant)
        ->post(route('applicant.schedule.reserve'), [
            'exam_session_id' => $session->id,
            'admission_attempt_id' => $attempt->id,
            'idempotency_key' => 'reserve-opted-in-'.$attempt->id,
        ])
        ->assertRedirect();

    $assignment = ExamAssignment::query()->active()->where('admission_attempt_id', $attempt->id)->firstOrFail();
    expect((bool) $assignment->authorized_without_acceptance)->toBeTrue()
        ->and($assignment->authorized_window_id)->toBe($window->id);

    // Unpublished draft schedule withholds tentative date/time/room/venue props
    $this->actingAs($applicant)
        ->get(route('applicant.schedule'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('page_state', 'assigned_tentative')
            ->where('assignment.session.published', false)
            ->where('assignment.session.date', null)
            ->where('assignment.session.start_time', null)
            ->where('assignment.session.scheduled_at', null)
            ->where('assignment.session.room', null)
            ->where('assignment.session.venue', null));

    $permit = ReportTemplate::query()
        ->where('surface_key', 'icat_application_form')
        ->where('document_checksum', IcatApplicationFormContext::PERMIT_TEMPLATE_CHECKSUM)
        ->firstOrFail();

    // Form 1b permit is rejected while draft
    $this->actingAs($applicant)
        ->postJson(route('document-printing.render'), [
            'template_id' => $permit->id,
            'surface_key' => 'icat_application_form',
            'grain' => 'student',
            'attempt_ids' => [$attempt->id],
        ])
        ->assertUnprocessable();

    // Publish session -> Form 1b PDF renders and downloads real bytes
    $session->refresh();
    app(PublishExamSession::class)->handle($session, $guidance, (int) $session->version);

    $this->actingAs($applicant)
        ->get(route('applicant.schedule'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('page_state', 'assigned_published')
            ->where('attempt.status', AdmissionAttempt::STATUS_PENDING)
            ->where('assignment.session.room', fn (?string $r) => is_string($r) && $r !== ''));

    $renderRes = $this->actingAs($applicant)
        ->postJson(route('document-printing.render'), [
            'template_id' => $permit->id,
            'surface_key' => 'icat_application_form',
            'grain' => 'student',
            'attempt_ids' => [$attempt->id],
        ])
        ->assertAccepted()
        ->assertJsonPath('status', 'queued');

    $printJob = PrintJob::query()->findOrFail($renderRes->json('job_id'));
    (new PrepareDocumentPrintJob($printJob))->handle();
    $printJob->refresh();
    expect($printJob->status)->toBe(PrintJob::STATUS_READY);

    $downloadRes = $this->actingAs($applicant)
        ->get(route('document-printing.jobs.download', $printJob))
        ->assertOk();
    $pdfBytes = $downloadRes->getContent();
    expect($pdfBytes)->toStartWith('%PDF-');

    $tmpPdf = tempnam(sys_get_temp_dir(), 'form1b-optin-');
    expect($tmpPdf)->not->toBeFalse();
    try {
        file_put_contents($tmpPdf, $pdfBytes);
        $pdfText = shell_exec('pdftotext -layout '.escapeshellarg($tmpPdf).' - 2>/dev/null') ?? '';
        expect($pdfText)->toContain($room->name)
            ->and($pdfText)->toContain('ICAT-TC');
    } finally {
        @unlink((string) $tmpPdf);
    }

    // Start conduct -> Attendance + Submission -> Close -> Unconditional Assessment Binding + Raw Score + Readiness
    $session->refresh();
    $session->update(['status' => ExamSession::STATUS_IN_PROGRESS, 'started_at' => now()->subHour()]);
    app(RecordExamAttendance::class)->handle(
        $assignment->fresh(),
        $guidance,
        ExamAttendanceRecord::OUTCOME_PRESENT,
        'att-pending-'.$assignment->id,
    );
    app(RecordExamSubmission::class)->handle(
        $assignment->fresh(),
        $guidance,
        'sub-pending-'.$assignment->id,
    );
    app(CloseExamSession::class)->handle($session->fresh(), $guidance, (int) $session->fresh()->version);

    $admin = app(BindAssessmentAdministration::class)->handle(
        $assignment->fresh(),
        $kitVersion,
        $guidance,
        'manual',
    );
    expect($admin->admission_attempt_id)->toBe($attempt->id);

    $rawRes = app(AcceptAssessmentRawResults::class)->handle(
        $admin->fresh(),
        ['RAW_A' => 2],
        AssessmentScoringRun::SOURCE_MANUAL,
        $guidance,
        'raw-optin-'.$admin->id,
    );
    expect($rawRes['accepted_metrics'])->toContain('RAW_A')
        ->and(AssessmentRawResultRevision::query()->where('administration_id', $admin->id)->exists())->toBeTrue();

    $readiness = app(IndividualScoringReadiness::class)->forAttempt($attempt->fresh());
    expect($readiness['code'] ?? null)->not->toBe('ineligible_sitting');

    // Acceptance preserves existing assignment
    app(AcceptAdmissionAttempt::class)->handle($attempt->fresh(), $registrar, (int) $attempt->fresh()->version);
    expect(ExamAssignment::query()->active()->where('admission_attempt_id', $attempt->id)->count())->toBe(1);
});

test('submission persists recoverable auto-assign Operation intent, recovers when initial enqueue fails with no duplicate seat, and isolates no-capacity failure', function (): void {
    seedE2Foundation();

    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $window = $cycle->primaryWindow();
    $window->update(['exam_scheduling_requires_acceptance' => false]);

    $room = Room::query()->where('code', 'RM-101')->firstOrFail();
    $room->update(['capacity' => 2]);
    $draftSession = ExamSession::factory()->create([
        'academic_cycle_id' => $cycle->id,
        'room_id' => $room->id,
        'status' => ExamSession::STATUS_DRAFT,
        'auto_assign_enabled' => true,
        'starts_at' => now()->addDays(6)->setTime(8, 0),
        'effective_end_at' => now()->addDays(6)->setTime(11, 0),
    ]);

    // 1. Simulate queue outage between submission commit and job enqueue
    $shouldFailEnqueue = true;
    app('queue')->extend('fail_auto_assign', function () use (&$shouldFailEnqueue) {
        return new class($shouldFailEnqueue) implements ConnectorInterface
        {
            public function __construct(private bool &$shouldFail) {}

            public function connect(array $config)
            {
                return new class($this->shouldFail) extends SyncQueue
                {
                    public function __construct(private bool &$shouldFail) {}

                    public function push($job, $data = '', $queue = null)
                    {
                        if ($this->shouldFail && $job instanceof AutoAssignSubmittedAttemptJob) {
                            throw new RuntimeException('Simulated queue outage before enqueue');
                        }

                        return parent::push($job, $data, $queue);
                    }
                };
            }
        };
    });
    config(['queue.connections.fail_auto_assign' => ['driver' => 'fail_auto_assign'], 'queue.default' => 'fail_auto_assign']);

    $stranded = submitSyntheticApplicant('recover-enqueue@example.test', 'RecoverEnqueue');
    $strandedAttempt = $stranded['attempt']->fresh();
    $op = Operation::query()
        ->where('idempotency_key', AutoAssignSubmittedAttemptJob::idempotencyKey($strandedAttempt->id))
        ->first();

    expect($strandedAttempt->status)->toBe(AdmissionAttempt::STATUS_PENDING)
        ->and($op)->not->toBeNull()
        ->and($op->type)->toBe(AutoAssignSubmittedAttemptJob::OPERATION_TYPE)
        ->and($op->status)->toBe(Operation::STATUS_PENDING)
        ->and($op->attempts)->toBe(0)
        ->and(ExamAssignment::query()->active()->where('admission_attempt_id', $strandedAttempt->id)->exists())->toBeFalse();

    // 2. Restore queue and recover stranded outbox operation via RecoverPendingPostSubmitAutoAssigns
    $shouldFailEnqueue = false;
    config(['queue.default' => 'sync']);
    $recoveredCount = app(RecoverPendingPostSubmitAutoAssigns::class)->handle();
    $recoveredAssignment = ExamAssignment::query()->active()->where('admission_attempt_id', $strandedAttempt->id)->first();
    expect($recoveredCount)->toBe(1)
        ->and($recoveredAssignment)->not->toBeNull()
        ->and($recoveredAssignment->exam_session_id)->toBe($draftSession->id)
        ->and($recoveredAssignment->origin)->toBe(ExamAssignment::ORIGIN_CONTINUOUS)
        ->and((bool) $recoveredAssignment->authorized_without_acceptance)->toBeTrue()
        ->and($op->fresh()->status)->toBe(Operation::STATUS_SUCCEEDED)
        ->and($op->fresh()->attempts)->toBe(1);

    // Re-running recovery or job execution must NOT create a duplicate seat
    expect(app(RecoverPendingPostSubmitAutoAssigns::class)->handle())->toBe(0);
    AutoAssignSubmittedAttemptJob::enqueuePendingForOperation($op->fresh());
    (new AutoAssignSubmittedAttemptJob($strandedAttempt->id, $op->id))
        ->handle(app(AutoAssignEligibleAttempt::class));
    expect(ExamAssignment::query()->where('admission_attempt_id', $strandedAttempt->id)->count())->toBe(1)
        ->and($op->fresh()->attempts)->toBe(1);

    // 3. Normal sync execution fills second remaining seat and second attempt isolates no-capacity
    $first = submitSyntheticApplicant('auto-one@example.test', 'AutoOne');
    $firstAssignment = ExamAssignment::query()->active()->where('admission_attempt_id', $first['attempt']->id)->first();
    expect($firstAssignment)->not->toBeNull()
        ->and($firstAssignment->exam_session_id)->toBe($draftSession->id)
        ->and($firstAssignment->origin)->toBe(ExamAssignment::ORIGIN_CONTINUOUS)
        ->and((bool) $firstAssignment->authorized_without_acceptance)->toBeTrue()
        ->and($firstAssignment->authorized_window_id)->toBe($window->id);

    $second = submitSyntheticApplicant('auto-two@example.test', 'AutoTwo');
    expect($second['attempt']->fresh()->status)->toBe(AdmissionAttempt::STATUS_PENDING)
        ->and(ExamAssignment::query()->active()->where('admission_attempt_id', $second['attempt']->id)->exists())->toBeFalse();

    // 4. Durable job dispatch verification via Queue::fake()
    Queue::fake();
    $queued = submitSyntheticApplicant('queued-auto@example.test', 'QueuedAuto');
    Queue::assertPushed(AutoAssignSubmittedAttemptJob::class, function (AutoAssignSubmittedAttemptJob $job) use ($queued): bool {
        return $job->attemptId === (int) $queued['attempt']->id
            && $job->operationId !== null
            && $job->tries === 3
            && $job->backoff === [5, 30, 60];
    });

    // Gate ON -> does not persist operation or dispatch auto-assign job
    Queue::fake();
    $window->update(['exam_scheduling_requires_acceptance' => true, 'version' => 2]);
    $gated = submitSyntheticApplicant('queued-gate-on@example.test', 'QueuedOff');
    Queue::assertNotPushed(AutoAssignSubmittedAttemptJob::class);
    expect(Operation::query()->where('idempotency_key', AutoAssignSubmittedAttemptJob::idempotencyKey($gated['attempt']->id))->exists())->toBeFalse();
});

test('opt-in authorization binds to the exact booking, blocks accepted-then-reconsidered attempts, and blocks replacements or direct assessment on reversal', function (): void {
    seedE2Foundation();

    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $window = $cycle->primaryWindow();

    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    foreach ([
        CapabilityCatalog::GUIDANCE_ASSESSMENT_CATALOG,
        CapabilityCatalog::GUIDANCE_BOOKLET_MANAGE,
        CapabilityCatalog::GUIDANCE_BOOKLET_CONTENT,
        CapabilityCatalog::GUIDANCE_EXAM_SCHEDULE,
        CapabilityCatalog::GUIDANCE_SCORING_MANUAL,
    ] as $perm) {
        Permission::findOrCreate($perm, 'web');
    }
    $guidance->givePermissionTo([
        CapabilityCatalog::GUIDANCE_ASSESSMENT_CATALOG,
        CapabilityCatalog::GUIDANCE_BOOKLET_MANAGE,
        CapabilityCatalog::GUIDANCE_BOOKLET_CONTENT,
        CapabilityCatalog::GUIDANCE_EXAM_SCHEDULE,
        CapabilityCatalog::GUIDANCE_SCORING_MANUAL,
    ]);
    $room = Room::query()->where('code', 'RM-101')->firstOrFail();
    $room->update(['capacity' => 10]);

    // 1. Accepted applicant books under default gate -> reconsidered back to pending -> MUST NOT keep permit/scoring access
    $acceptedSub = submitSyntheticApplicant('reconsider-case@example.test', 'Reconsider');
    $acceptedAttempt = app(AcceptAdmissionAttempt::class)->handle($acceptedSub['attempt'], $registrar, (int) $acceptedSub['attempt']->version);
    $acceptedUser = app(AuthenticateApplicantWithAccessKey::class)->handle($acceptedSub['access_token'], '2001-01-01');

    $pubSession = ExamSession::factory()->create([
        'academic_cycle_id' => $cycle->id,
        'room_id' => $room->id,
        'status' => ExamSession::STATUS_DRAFT,
        'auto_assign_enabled' => false,
        'starts_at' => now()->addDays(4)->setTime(8, 0),
        'effective_end_at' => now()->addDays(4)->setTime(11, 0),
    ]);
    app(OpenExamSessionReservation::class)->handle($pubSession, $guidance, (int) $pubSession->version);
    $acceptedAssignment = app(ReserveExamSlot::class)->handle($pubSession, $acceptedAttempt, $acceptedUser, 'acc-book-1');
    expect((bool) $acceptedAssignment->authorized_without_acceptance)->toBeFalse()
        ->and($acceptedAssignment->authorized_window_id)->toBeNull();

    app(PublishExamSession::class)->handle($pubSession->fresh(), $guidance, (int) $pubSession->fresh()->version);
    $pubSession->refresh();
    $pubSession->update(['status' => ExamSession::STATUS_IN_PROGRESS, 'started_at' => now()->subMinutes(15)]);

    // Move accepted attempt back to pending via ReconsiderAdmissionAttempt while window requires acceptance
    $reconsidered = app(ReconsiderAdmissionAttempt::class)->handle(
        $acceptedAttempt->fresh(),
        $registrar,
        (int) $acceptedAttempt->fresh()->version,
        'Reconsider acceptance after document audit',
    );
    expect($reconsidered->status)->toBe(AdmissionAttempt::STATUS_PENDING)
        ->and($reconsidered->canContinueExistingExamSitting($acceptedAssignment->fresh()))->toBeFalse()
        ->and(IcatApplicationFormContext::hasCurrentPublishedAssignment($reconsidered))->toBeFalse();

    // Schedule denies seat, attendance/QR/sync/binding throw
    $this->actingAs($acceptedUser)
        ->get(route('applicant.schedule'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('page_state', 'pending_acceptance'));

    expect(fn () => app(RecordExamAttendance::class)->handle(
        $acceptedAssignment->fresh(),
        $guidance,
        ExamAttendanceRecord::OUTCOME_PRESENT,
        'att-reconsidered',
    ))->toThrow(RuntimeException::class);

    $kitVersion = createTestActiveKitVersionFor($this, $guidance, Institution::query()->findOrFail($cycle->institution_id), $cycle, 'RECON-KIT');
    expect(fn () => app(BindAssessmentAdministration::class)->handle(
        $acceptedAssignment->fresh(),
        $kitVersion,
        $guidance,
        'manual',
    ))->toThrow(ValidationException::class);

    // 2. Opted-in pending booking -> Policy toggled back ON -> continues own sitting, but blocks replacements & direct assessment & staff assignments
    $window->update(['exam_scheduling_requires_acceptance' => false, 'version' => 2]);

    $sessionA = ExamSession::factory()->create([
        'academic_cycle_id' => $cycle->id,
        'room_id' => $room->id,
        'status' => ExamSession::STATUS_DRAFT,
        'auto_assign_enabled' => false,
        'starts_at' => now()->addDays(7)->setTime(8, 0),
        'effective_end_at' => now()->addDays(7)->setTime(11, 0),
    ]);
    $sessionB = ExamSession::factory()->create([
        'academic_cycle_id' => $cycle->id,
        'room_id' => $room->id,
        'status' => ExamSession::STATUS_DRAFT,
        'auto_assign_enabled' => false,
        'starts_at' => now()->addDays(8)->setTime(8, 0),
        'effective_end_at' => now()->addDays(8)->setTime(11, 0),
    ]);
    $sessionPubOpen = ExamSession::factory()->create([
        'academic_cycle_id' => $cycle->id,
        'room_id' => $room->id,
        'status' => ExamSession::STATUS_DRAFT,
        'auto_assign_enabled' => false,
        'starts_at' => now()->addDays(9)->setTime(8, 0),
        'effective_end_at' => now()->addDays(9)->setTime(11, 0),
    ]);
    $seedAcceptedForPub = submitSyntheticApplicant('seed-pub-open@example.test', 'SeedPubOpen')['attempt'];
    $seedAcceptedForPub = app(AcceptAdmissionAttempt::class)->handle($seedAcceptedForPub, $registrar, (int) $seedAcceptedForPub->version);
    app(AssignApplicantToExamSession::class)->handle($sessionPubOpen, $seedAcceptedForPub, $guidance);
    app(PublishExamSession::class)->handle($sessionPubOpen->fresh(), $guidance, (int) $sessionPubOpen->fresh()->version);
    $sessionPubOpen->refresh();
    app(OpenExamSessionReservation::class)->handle($sessionA, $guidance, (int) $sessionA->version);
    app(OpenExamSessionReservation::class)->handle($sessionB, $guidance, (int) $sessionB->version);

    $booked = submitSyntheticApplicant('reversal-booked@example.test', 'Booked');
    $bookedAttempt = $booked['attempt'];
    $bookedUser = app(AuthenticateApplicantWithAccessKey::class)->handle($booked['access_token'], '2001-01-01');
    $optInAssignment = app(ReserveExamSlot::class)->handle($sessionA, $bookedAttempt, $bookedUser, 'rev-1');

    expect((bool) $optInAssignment->authorized_without_acceptance)->toBeTrue()
        ->and($optInAssignment->authorized_window_id)->toBe($window->id);

    // Flip policy back ON
    $window->update(['exam_scheduling_requires_acceptance' => true, 'version' => 3]);

    expect($bookedAttempt->fresh()->isExamEligible())->toBeFalse()
        ->and($bookedAttempt->fresh()->canContinueExistingExamSitting($optInAssignment))->toBeTrue();

    // Slot switch, accommodation replacement, new direct-assessment cohort, and monitoring walk-in list ALL block continuing sitting
    expect(fn () => app(ChangeApplicantExamSlot::class)->handle(
        $sessionB,
        $bookedAttempt->fresh(),
        $bookedUser,
        $optInAssignment->id,
        (int) $optInAssignment->version,
        'switch-after-reversal',
    ))->toThrow(RuntimeException::class);

    expect(fn () => app(AccommodateApplicantExamSession::class)->handle(
        $sessionPubOpen,
        $bookedAttempt->fresh(),
        $guidance,
        'administrative_override',
        'Attempt replacement after gate reversal',
    ))->toThrow(RuntimeException::class);

    expect(fn () => app(CreateDirectAssessmentCohort::class)->handle(
        $cycle,
        [$bookedAttempt->id],
        $guidance,
        'Direct after reversal',
        now()->subHours(2),
        now()->subHour(),
        $room,
        $kitVersion,
    ))->toThrow(DomainException::class);

    $walkIn = app(MonitoringRosterQuery::class)->accommodationContextFor($sessionPubOpen->fresh(), true);
    expect(collect($walkIn['accommodate_candidates'])->pluck('reference_code'))
        ->not->toContain($bookedAttempt->reference_code);

    // Preview cohort distribution while gate is still OFF, then flip ON before commit -> CommitCohortDistribution rejects cleanly
    $window->update(['exam_scheduling_requires_acceptance' => false, 'version' => 4]);
    $newPending = submitSyntheticApplicant('reversal-new@example.test', 'NewPending')['attempt'];
    $planner = app(CohortPlanner::class);
    $preReversalPlan = $planner->plan(
        AssignmentInvariant::DOMAIN_EXAM,
        $cycle->id,
        app(CandidatePoolQuery::class)->forExam($cycle->id, $cycle->institution_id),
        collect([$sessionB->fresh()]),
        CohortPlanner::STRATEGY_FCFS,
        CohortPlanner::PACKING_SEQUENTIAL,
        app(AssignmentInvariant::class),
    );
    $window->update(['exam_scheduling_requires_acceptance' => true, 'version' => 5]);

    // New pending applicant is blocked across self-booking, staff single, bulk, and cohort commit
    expect(fn () => app(ReserveExamSlot::class)->handle($sessionB, $newPending, $bookedUser, 'rev-new'))
        ->toThrow(RuntimeException::class);
    expect(fn () => app(AssignApplicantToExamSession::class)->handle($sessionB, $newPending, $guidance))
        ->toThrow(RuntimeException::class);
    expect(fn () => app(BulkAssignApplicantsToExamSession::class)->handle($sessionB, [$newPending->id], $guidance->id))
        ->toThrow(ValidationException::class);
    expect(fn () => app(CommitCohortDistribution::class)->handle(
        AssignmentInvariant::DOMAIN_EXAM,
        $cycle->id,
        [$sessionB->id],
        CohortPlanner::STRATEGY_FCFS,
        CohortPlanner::PACKING_SEQUENTIAL,
        $preReversalPlan['plan_hash'],
        [$sessionB->id => (int) $sessionB->fresh()->version],
        $guidance,
    ))->toThrow(StalePlanConflictException::class);
    expect(ExamAssignment::query()->active()->where('admission_attempt_id', $newPending->id)->exists())->toBeFalse();
});

test('dismissal atomically cancels future reservations with single notice, rolls back on cleanup error, and blocks attendance/offline sync/submission writes', function (): void {
    seedE2Foundation();

    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $window = $cycle->primaryWindow();
    $window->update(['exam_scheduling_requires_acceptance' => false]);

    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $room = Room::query()->where('code', 'RM-101')->firstOrFail();

    $session = ExamSession::factory()->create([
        'academic_cycle_id' => $cycle->id,
        'room_id' => $room->id,
        'status' => ExamSession::STATUS_DRAFT,
        'auto_assign_enabled' => false,
        'starts_at' => now()->addDays(7)->setTime(8, 0),
        'effective_end_at' => now()->addDays(7)->setTime(11, 0),
    ]);
    app(OpenExamSessionReservation::class)->handle($session, $guidance, (int) $session->version);

    $sub1 = submitSyntheticApplicant('dismiss-atomic@example.test', 'DismissAtomic');
    $attempt1 = $sub1['attempt'];
    $user1 = app(AuthenticateApplicantWithAccessKey::class)->handle($sub1['access_token'], '2001-01-01');
    $assignment1 = app(ReserveExamSlot::class)->handle($session, $attempt1, $user1, 'dismiss-res-1');

    // If reconciliation fails inside dismissal, the whole dismissal transaction must roll back
    $shouldFailReconcile = true;
    AuditEvent::creating(function (AuditEvent $event) use (&$shouldFailReconcile): void {
        if ($shouldFailReconcile && $event->event_type === 'exam.terminal_assignment_reconciled') {
            throw new RuntimeException('Simulated cleanup failure');
        }
    });

    try {
        expect(fn () => app(DismissAdmissionAttempt::class)->handle(
            $attempt1->fresh(),
            $registrar,
            'Should roll back cleanly',
            (int) $attempt1->fresh()->version,
        ))->toThrow(RuntimeException::class, 'Simulated cleanup failure');
    } finally {
        $shouldFailReconcile = false;
    }

    expect($attempt1->fresh()->status)->toBe(AdmissionAttempt::STATUS_PENDING)
        ->and($assignment1->fresh()->status)->toBe(ExamAssignment::STATUS_ASSIGNED)
        ->and(NotificationDelivery::query()->where('event_type', 'admission.dismissed.v1')->count())->toBe(0);

    app(DismissAdmissionAttempt::class)->handle(
        $attempt1->fresh(),
        $registrar,
        'Missing prerequisites',
        (int) $attempt1->fresh()->version,
    );

    expect($assignment1->fresh()->status)->toBe(ExamAssignment::STATUS_CANCELLED)
        ->and($assignment1->fresh()->ended_at)->not->toBeNull()
        ->and(NotificationDelivery::query()->where('event_type', 'admission.dismissed.v1')->where('channel', NotificationDelivery::CHANNEL_IN_APP)->count())->toBe(1)
        ->and(AuditEvent::query()->where('event_type', 'exam.terminal_assignment_reconciled')->count())->toBe(1);

    // Now test in-progress retained assignment whose attempt is dismissed: attendance, QR check-in, offline sync, and submission MUST reject
    $sub2 = submitSyntheticApplicant('dismiss-inprogress@example.test', 'DismissConduct');
    $attempt2 = $sub2['attempt'];
    $user2 = app(AuthenticateApplicantWithAccessKey::class)->handle($sub2['access_token'], '2001-01-01');
    $liveSession = ExamSession::factory()->create([
        'academic_cycle_id' => $cycle->id,
        'room_id' => $room->id,
        'status' => ExamSession::STATUS_DRAFT,
        'auto_assign_enabled' => false,
        'starts_at' => now()->addHours(1),
        'effective_end_at' => now()->addHours(4),
    ]);
    app(OpenExamSessionReservation::class)->handle($liveSession, $guidance, (int) $liveSession->version);
    $assignment2 = app(ReserveExamSlot::class)->handle($liveSession, $attempt2, $user2, 'dismiss-live-2');
    app(PublishExamSession::class)->handle($liveSession->fresh(), $guidance, (int) $liveSession->fresh()->version);
    $startedAt = now()->subMinutes(10);
    $liveSession->refresh();
    $liveSession->update(['status' => ExamSession::STATUS_IN_PROGRESS, 'started_at' => $startedAt]);

    // Dismiss preserves in-progress active assignment row, so check-in write boundaries MUST enforce current eligibility
    app(DismissAdmissionAttempt::class)->handle(
        $attempt2->fresh(),
        $registrar,
        'Late disqualification',
        (int) $attempt2->fresh()->version,
    );

    expect(fn () => app(RecordExamAttendance::class)->handle(
        $assignment2->fresh(),
        $guidance,
        ExamAttendanceRecord::OUTCOME_PRESENT,
        'att-blocked-dismissed',
    ))->toThrow(RuntimeException::class);

    expect(fn () => app(SessionQrCheckinAction::class)->handle(
        $liveSession->fresh(),
        $guidance,
        $attempt2->reference_code,
        'qr-blocked-dismissed',
    ))->toThrow(RuntimeException::class);

    expect(fn () => app(SyncOfflineAttendance::class)->handle(
        $liveSession->fresh(),
        $guidance,
        [
            'expected_actor_id' => $guidance->id,
            'assignment_id' => $assignment2->id,
            'idempotency_key' => 'offline-blocked-dismissed',
            'outcome' => ExamAttendanceRecord::OUTCOME_PRESENT,
            'expected_outcome' => null,
            'expected_attendance_id' => null,
            'expected_recorded_at' => null,
            'expected_started_at' => $startedAt->toIso8601String(),
        ],
    ))->toThrow(DomainException::class);

    expect(fn () => app(RecordExamSubmission::class)->handle(
        $assignment2->fresh(),
        $guidance,
        'sub-blocked-dismissed',
    ))->toThrow(RuntimeException::class);

    // Even if an earlier present attendance row existed before dismissal, RecordExamSubmissionBulk skips dismissed attempts
    ExamAttendanceRecord::query()->create([
        'exam_assignment_id' => $assignment2->id,
        'recorded_by_user_id' => $guidance->id,
        'outcome' => ExamAttendanceRecord::OUTCOME_PRESENT,
        'idempotency_key' => 'pre-dismissal-present',
        'recorded_at' => now()->subMinutes(5),
    ]);
    $bulkRecords = app(RecordExamSubmissionBulk::class)->handle(
        $liveSession->fresh(),
        $guidance,
        'bulk-skips-dismissed',
    );
    expect($bulkRecords)->toHaveCount(0);
});

test('existing pending applicants require explicit auto-distribute after opt-in toggle and receive dynamic scheduling policy props', function (): void {
    seedE2Foundation();

    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $institution = Institution::query()->findOrFail($cycle->institution_id);
    $window = $cycle->primaryWindow();
    $admin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();

    foreach ([CapabilityCatalog::SETUP_CYCLES_MANAGE, CapabilityCatalog::GUIDANCE_EXAM_SCHEDULE] as $perm) {
        Permission::findOrCreate($perm, 'web');
    }
    $admin->givePermissionTo(CapabilityCatalog::SETUP_CYCLES_MANAGE);
    $guidance->givePermissionTo(CapabilityCatalog::GUIDANCE_EXAM_SCHEDULE);

    $submitted = submitSyntheticApplicant('backlog-pending@example.test', 'BacklogPending');
    $attempt = $submitted['attempt'];
    $applicantUser = app(AuthenticateApplicantWithAccessKey::class)->handle($submitted['access_token'], '2001-01-01');

    $room = Room::query()->where('code', 'RM-101')->firstOrFail();
    $draftSession = ExamSession::factory()->create([
        'academic_cycle_id' => $cycle->id,
        'room_id' => $room->id,
        'status' => ExamSession::STATUS_DRAFT,
        'auto_assign_enabled' => true,
    ]);

    expect($attempt->isExamEligible())->toBeFalse()
        ->and(app(CandidatePoolQuery::class)->forExam($cycle->id, $institution->id)->pluck('id'))->not->toContain($attempt->id);

    $this->actingAs($applicantUser)
        ->get(route('applicant.schedule'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('page_state', 'pending_acceptance')
            ->where('scheduling_policy.requires_acceptance', true)
            ->where('scheduling_policy.can_schedule_while_pending', false)
        );

    $this->actingAs($admin)
        ->put(route('setup.cycles.update', $cycle), [
            'school_year' => $cycle->school_year,
            'semester' => (string) $cycle->semester,
            'exam_scheduling_requires_acceptance' => false,
            'window_id' => $window->id,
            'expected_window_version' => (int) $window->version,
        ])
        ->assertRedirect(route('setup.cycles'));

    // Toggling the policy on does not silently assign existing pending backlog
    expect(ExamAssignment::query()->active()->where('admission_attempt_id', $attempt->id)->exists())->toBeFalse()
        ->and(app(CandidatePoolQuery::class)->forExam($cycle->id, $institution->id)->pluck('id'))->toContain($attempt->id);

    // Explicit Guidance Auto Distribute (CohortPlanner -> CommitCohortDistribution) assigns the pending backlog cleanly
    $planner = app(CohortPlanner::class);
    $candidates = app(CandidatePoolQuery::class)->forExam($cycle->id, $institution->id);
    $preview = $planner->plan(
        AssignmentInvariant::DOMAIN_EXAM,
        $cycle->id,
        $candidates,
        collect([$draftSession->fresh()]),
        CohortPlanner::STRATEGY_FCFS,
        CohortPlanner::PACKING_SEQUENTIAL,
        app(AssignmentInvariant::class),
    );
    app(CommitCohortDistribution::class)->handle(
        AssignmentInvariant::DOMAIN_EXAM,
        $cycle->id,
        [$draftSession->id],
        CohortPlanner::STRATEGY_FCFS,
        CohortPlanner::PACKING_SEQUENTIAL,
        $preview['plan_hash'],
        [$draftSession->id => (int) $draftSession->fresh()->version],
        $guidance,
    );

    $assignment = ExamAssignment::query()->active()->where('admission_attempt_id', $attempt->id)->first();
    $attempt->refresh();
    expect($assignment)->not->toBeNull()
        ->and((bool) $assignment->authorized_without_acceptance)->toBeTrue()
        ->and((int) $assignment->authorized_window_id)->toBe((int) $window->id)
        ->and($attempt->status)->toBe(AdmissionAttempt::STATUS_PENDING)
        ->and($attempt->accepted_at)->toBeNull();

    $this->actingAs($applicantUser)
        ->get(route('applicant.schedule'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('page_state', 'assigned_tentative')
            ->where('scheduling_policy.requires_acceptance', false)
            ->where('scheduling_policy.can_schedule_while_pending', true)
            ->where('scheduling_policy.continuing_opt_in_sitting', true)
        );
});
