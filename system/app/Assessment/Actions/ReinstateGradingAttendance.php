<?php

namespace App\Assessment\Actions;
use App\Examination\Actions\RecordExamSubmission;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Assessment\GradingSession;
use App\Models\Examination\ExamAssignment;
use App\Models\Examination\ExamAttendanceRecord;
use App\Models\Examination\ExamAssignmentLogisticsSeatAllocation;
use App\Models\Examination\ExamSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ReinstateGradingAttendance
{
    public function __construct(
        private readonly RecordExamSubmission $recordSubmissionAction,
        private readonly RecordAuditEvent $recordAuditEvent,
    ) {}

    public function handle(
        ExamSession $session,
        ExamAssignment $assignment,
        User $actor,
        string $reason,
    ): ExamAssignment {
        $reason = trim($reason);
        if (mb_strlen($reason) < 4) {
            throw new RuntimeException('A specific reason is required to reinstate attendance.');
        }

        return DB::transaction(function () use ($session, $assignment, $actor, $reason): ExamAssignment {
            $institutionId = (int) ($actor->actorScope()->institutionId ?? 0);
            if ($institutionId <= 0) {
                throw new RuntimeException('An institution scope is required to reinstate attendance.');
            }

            $lockedSession = ExamSession::query()
                ->forWorkspace()
                ->with('academicCycle', 'currentLogisticsPlan')
                ->lockForUpdate()
                ->findOrFail($session->id);
            if ((int) $lockedSession->academicCycle?->institution_id !== $institutionId) {
                throw new RuntimeException('Exam session is outside the actor institution scope.');
            }
            if ($lockedSession->status !== ExamSession::STATUS_COMPLETED) {
                throw new RuntimeException('Attendance reinstatement is only allowed on completed exam sessions.');
            }

            $gradingSession = GradingSession::query()
                ->where('exam_session_id', $lockedSession->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($gradingSession->status === GradingSession::STATUS_FINALIZED) {
                throw new RuntimeException('Cannot reinstate attendance on a finalized grading session.');
            }

            $lockedAssignment = ExamAssignment::query()
                ->where('exam_session_id', $lockedSession->id)
                ->lockForUpdate()
                ->findOrFail($assignment->id);
            $attempt = AdmissionAttempt::query()
                ->forWorkspace()
                ->lockForUpdate()
                ->findOrFail($lockedAssignment->admission_attempt_id);
            if ((int) $attempt->institution_id !== $institutionId
                || (int) $attempt->academic_cycle_id !== (int) $lockedSession->academic_cycle_id) {
                throw new RuntimeException('Assignment attempt is outside the exam session institution or cycle.');
            }

            $otherActiveAssignment = ExamAssignment::query()
                ->active()
                ->where('admission_attempt_id', $attempt->id)
                ->where('id', '!=', $lockedAssignment->id)
                ->lockForUpdate()
                ->exists();
            if ($otherActiveAssignment) {
                throw new RuntimeException('This examinee already has an active assignment in another exam session.');
            }

            // 1. Restore assignment to active status
            $lockedAssignment->update([
                'status' => ExamAssignment::STATUS_ASSIGNED,
                'ended_at' => null,
                'end_reason' => null,
                'version' => (int) $lockedAssignment->version + 1,
            ]);

            // 2. Correct attendance record to PRESENT
            $attendance = $lockedAssignment->attendanceRecord()->lockForUpdate()->first();
            if ($attendance !== null) {
                $attendance->update([
                    'outcome' => ExamAttendanceRecord::OUTCOME_PRESENT,
                    'recorded_by_user_id' => $actor->id,
                    'recorded_at' => now(),
                ]);
            } else {
                ExamAttendanceRecord::query()->create([
                    'exam_assignment_id' => $lockedAssignment->id,
                    'recorded_by_user_id' => $actor->id,
                    'outcome' => ExamAttendanceRecord::OUTCOME_PRESENT,
                    'idempotency_key' => 'reinstate-attendance-'.$lockedAssignment->id,
                    'recorded_at' => now(),
                ]);
            }

            if ($lockedSession->currentLogisticsPlan?->seating_mode === ExamSession::SEATING_MODE_ASSIGNED_SEATING) {
                $seatAllocationQuery = ExamAssignmentLogisticsSeatAllocation::query()
                    ->where('exam_assignment_id', $lockedAssignment->id)
                    ->where('exam_session_id', $lockedSession->id)
                    ->where('logistics_plan_id', $lockedSession->currentLogisticsPlan->id)
                    ->lockForUpdate();
                $activeSeatAllocation = (clone $seatAllocationQuery)->whereNull('effective_to')->first();
                if ($activeSeatAllocation === null) {
                    $historicalSeatAllocation = $seatAllocationQuery
                        ->whereNotNull('effective_to')
                        ->orderByDesc('effective_to')
                        ->orderByDesc('id')
                        ->first();
                    if ($historicalSeatAllocation === null) {
                        throw new RuntimeException('Cannot reinstate attendance without its historical physical seat allocation.');
                    }

                    $historicalSeatAllocation->update(['effective_to' => null]);
                }
            }

            // 3. Ensure submission record exists to satisfy GRE-1
            if (! $lockedAssignment->submissionRecord()->exists()) {
                $this->recordSubmissionAction->handle(
                    $lockedAssignment,
                    $actor,
                    hash('sha256', "reinstate-submission:{$lockedSession->id}:{$lockedAssignment->id}"),
                    $reason,
                );
            }

            // 4. Record audit event
            $this->recordAuditEvent->handle('exam.examinee_reinstated_present', [
                'exam_session_id' => $lockedSession->id,
                'assignment_id' => $lockedAssignment->id,
                'reason' => $reason,
            ], (string) $actor->id);

            return $lockedAssignment->fresh(['attendanceRecord', 'submissionRecord']);
        });
    }
}
