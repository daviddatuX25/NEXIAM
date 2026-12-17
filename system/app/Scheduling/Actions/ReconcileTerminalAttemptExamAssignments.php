<?php

namespace App\Scheduling\Actions;

use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Examination\ExamAssignment;
use App\Models\Examination\ExamAssignmentLogisticsSeatAllocation;
use App\Models\Examination\ExamAssignmentSeatAllocation;
use App\Models\Examination\ExamAttendanceRecord;
use App\Models\Examination\ExamSession;
use App\Models\User;
use App\Scheduling\AssignmentInvariant;
use App\Scheduling\AssignmentPlanningMutex;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

final class ReconcileTerminalAttemptExamAssignments
{
    public function __construct(
        private readonly AssignmentPlanningMutex $planningMutex,
        private readonly RecordAuditEvent $recordAuditEvent,
    ) {}

    /**
     * Cancel future pre-conduct exam reservations when an attempt is dismissed/rejected.
     * Preserves attended, submitted, and completed records immutably.
     *
     * @return array{closed_exam_assignments_count: int}
     */
    public function handle(AdmissionAttempt $attempt, User $actor, string $reason): array
    {
        $closed = $this->planningMutex->run(
            AssignmentInvariant::DOMAIN_EXAM,
            (int) $attempt->academic_cycle_id,
            function () use ($attempt, $actor, $reason): int {
                $sessionIds = ExamAssignment::query()
                    ->active()
                    ->where('admission_attempt_id', $attempt->id)
                    ->pluck('exam_session_id')
                    ->unique()
                    ->sort()
                    ->values()
                    ->all();

                $sessions = $sessionIds === []
                    ? collect()
                    : ExamSession::query()
                        ->whereIn('id', $sessionIds)
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('id');

                $lockedAttempt = AdmissionAttempt::query()->lockForUpdate()->findOrFail($attempt->id);

                return $this->reconcileLocked($lockedAttempt, $actor, $reason, $sessions);
            },
        );

        return ['closed_exam_assignments_count' => $closed];
    }

    /**
     * Perform cancellation inside an already-acquired planning mutex + DB transaction
     * where ExamSessions (if any) and AdmissionAttempt are already locked in canonical order.
     *
     * @param  Collection<int, ExamSession>|null  $prelockedSessions
     */
    public function reconcileLocked(
        AdmissionAttempt $lockedAttempt,
        User $actor,
        string $reason,
        ?Collection $prelockedSessions = null,
    ): int {
        $activeAssignments = ExamAssignment::query()
            ->active()
            ->with(['attendanceRecord', 'submissionRecord'])
            ->where('admission_attempt_id', $lockedAttempt->id)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($activeAssignments->isEmpty()) {
            return 0;
        }

        $sessions = $prelockedSessions ?? collect();
        $missingSessionIds = $activeAssignments
            ->pluck('exam_session_id')
            ->unique()
            ->reject(fn (int|string $id): bool => $sessions->has((int) $id))
            ->sort()
            ->values()
            ->all();

        if ($missingSessionIds !== []) {
            $fetched = ExamSession::query()
                ->whereIn('id', $missingSessionIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $sessions = $sessions->union($fetched);
        }

        $now = now();
        $closedCount = 0;

        foreach ($activeAssignments as $assignment) {
            $session = $sessions->get($assignment->exam_session_id);
            $hasAttendancePresent = $assignment->attendanceRecord?->outcome === ExamAttendanceRecord::OUTCOME_PRESENT;
            $hasSubmission = $assignment->submissionRecord !== null;
            $isFuturePreConduct = $session !== null
                && in_array($session->status, [ExamSession::STATUS_DRAFT, ExamSession::STATUS_PUBLISHED], true)
                && $session->closed_at === null
                && ! $hasAttendancePresent
                && ! $hasSubmission;

            if (! $isFuturePreConduct) {
                Log::notice('Preserving historical or active-conduct exam assignment after terminal attempt decision.', [
                    'assignment_id' => $assignment->id,
                    'exam_session_id' => $assignment->exam_session_id,
                    'session_status' => $session?->status,
                    'attempt_id' => $lockedAttempt->id,
                    'has_present_attendance' => $hasAttendancePresent,
                    'has_submission' => $hasSubmission,
                ]);

                continue;
            }

            $assignment->update([
                'status' => ExamAssignment::STATUS_CANCELLED,
                'ended_at' => $now,
                'end_reason' => 'Dismissed: '.$reason,
                'version' => (int) $assignment->version + 1,
            ]);

            $logisticsAllocations = ExamAssignmentLogisticsSeatAllocation::query()
                ->where('exam_assignment_id', $assignment->id)
                ->whereNull('effective_to')
                ->lockForUpdate()
                ->get();
            foreach ($logisticsAllocations as $allocation) {
                $from = $allocation->effective_from?->copy()->floorSecond();
                $closedAt = $from !== null && $from->gte($now)
                    ? $from->copy()->addSecond()
                    : $now;
                $allocation->update(['effective_to' => $closedAt]);
            }
            ExamAssignmentSeatAllocation::query()
                ->where('exam_assignment_id', $assignment->id)
                ->whereNull('effective_to')
                ->update(['effective_to' => $now]);

            $session->increment('version');

            $this->recordAuditEvent->handle('exam.terminal_assignment_reconciled', [
                'assignment_id' => $assignment->id,
                'exam_session_id' => $assignment->exam_session_id,
                'attempt_id' => $lockedAttempt->id,
                'origin' => $assignment->origin,
                'source' => $assignment->source,
                'reason' => $reason,
            ], (string) $actor->id);

            $closedCount++;
        }

        return $closedCount;
    }
}
