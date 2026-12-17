<?php

use App\Assessment\Support\GradingRoster;
use App\Admission\Actions\AcceptAdmissionAttempt;
use App\Examination\Actions\AssignApplicantToExamSession;
use App\Examination\Actions\CloseExamSession;
use App\Examination\Actions\CreateExamSession;
use App\Examination\Actions\PublishExamSession;
use App\Examination\Actions\RecordExamAttendance;
use App\Examination\Actions\StartExamSession;
use App\Models\Assessment\GradingSession;
use App\Models\Examination\ExamAssignment;
use App\Models\Examination\ExamAttendanceRecord;
use App\Models\Examination\ExamSession;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Room;
use App\Models\User;

beforeEach(function (): void {
    seedE2Foundation();
});

test('can reinstate absent examinee to present in open grading session', function (): void {
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $room = Room::query()->where('code', 'RM-101')->firstOrFail();

    $session = app(CreateExamSession::class)->handle(
        $cycle,
        $room,
        'EX-REINSTATE-PEST',
        now()->addDay()->format('Y-m-d 08:00:00'),
        now()->addDay()->format('Y-m-d 09:30:00'),
        $guidance,
        ExamSession::SEATING_MODE_SIMPLE_CAPACITY,
    );

    $applicantA = submitSyntheticApplicant('examinee.reinst_a@example.test', 'ReinstA');
    $applicantB = submitSyntheticApplicant('examinee.reinst_b@example.test', 'ReinstB');

    $acceptedA = app(AcceptAdmissionAttempt::class)->handle($applicantA['attempt'], $guidance, 1);
    $acceptedB = app(AcceptAdmissionAttempt::class)->handle($applicantB['attempt'], $guidance, 1);

    app(AssignApplicantToExamSession::class)->handle($session, $acceptedA, $guidance);
    app(AssignApplicantToExamSession::class)->handle($session, $acceptedB, $guidance);

    $session = app(PublishExamSession::class)->handle($session->fresh(), $guidance, (int) $session->version);
    $session = app(StartExamSession::class)->handle($session->fresh(), $guidance, (int) $session->version);

    $assignmentA = ExamAssignment::query()->where('exam_session_id', $session->id)->where('admission_attempt_id', $acceptedA->id)->firstOrFail();
    $assignmentB = ExamAssignment::query()->where('exam_session_id', $session->id)->where('admission_attempt_id', $acceptedB->id)->firstOrFail();

    // Mark A present, Mark B absent
    app(RecordExamAttendance::class)->handle($assignmentA, $guidance, ExamAttendanceRecord::OUTCOME_PRESENT, 'att-reinst-pest-a');
    app(RecordExamAttendance::class)->handle($assignmentB, $guidance, ExamAttendanceRecord::OUTCOME_ABSENT, 'att-reinst-pest-b');

    // Close session
    $session = app(CloseExamSession::class)->handle($session->fresh(), $guidance, (int) $session->version);
    expect($session->status)->toBe(ExamSession::STATUS_COMPLETED);

    $gradingSession = GradingSession::query()->where('exam_session_id', $session->id)->firstOrFail();
    expect($gradingSession->status)->toBe(GradingSession::STATUS_OPEN);

    // Verify B is absent and removed, therefore excluded from GradingRoster
    $assignmentB->refresh();
    expect($assignmentB->status)->toBe(ExamAssignment::STATUS_REMOVED)
        ->and(GradingRoster::includesAttempt($gradingSession, $acceptedB->id))->toBeFalse();

    // Now, reinstate B to Present via HTTP endpoint
    $response = test()->actingAs($guidance)->withSession([
        'auth.surface' => 'staff',
        'auth.session_version' => (int) $guidance->authenticationState->session_version,
    ])->post("/scoring/sessions/{$session->id}/assignments/{$assignmentB->id}/reinstate-present", [
        'reason' => 'Found physical exam paper in collection box.',
    ]);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect();

    // Verify B is now reinstated to active, attendance is PRESENT, and is eligible in GradingRoster
    $assignmentB->refresh();
    expect($assignmentB->status)->toBe(ExamAssignment::STATUS_ASSIGNED)
        ->and($assignmentB->attendanceRecord?->outcome)->toBe(ExamAttendanceRecord::OUTCOME_PRESENT)
        ->and($assignmentB->submissionRecord)->not->toBeNull()
        ->and(GradingRoster::includesAttempt($gradingSession, $acceptedB->id))->toBeTrue();
});
