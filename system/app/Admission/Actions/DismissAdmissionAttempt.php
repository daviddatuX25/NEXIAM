<?php

namespace App\Admission\Actions;

use App\Admission\Support\DismissAdmissionAttemptEvaluator;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Examination\ExamAssignment;
use App\Models\Examination\ExamSession;
use App\Models\User;
use App\Notifications\NotificationDelivery;
use App\Notifications\NotificationIntent;
use App\Notifications\NotificationIntentDispatcher;
use App\Notifications\NotificationRecipients;
use App\Notifications\Policies\AdmissionNotificationPolicy;
use App\Notifications\Templates\AdmissionExaminationNoticeContext;
use App\Scheduling\Actions\ReconcileTerminalAttemptExamAssignments;
use App\Scheduling\AssignmentInvariant;
use App\Scheduling\AssignmentPlanningMutex;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DismissAdmissionAttempt
{
    public function __construct(
        private readonly RecordAuditEvent $recordAuditEvent,
        private readonly NotificationIntentDispatcher $dispatcher,
        private readonly DismissAdmissionAttemptEvaluator $evaluator,
        private readonly AssignmentPlanningMutex $planningMutex,
        private readonly ReconcileTerminalAttemptExamAssignments $reconcileTerminalExams,
    ) {}

    public function handle(AdmissionAttempt $attempt, User $actor, string $reason, int $expectedVersion): AdmissionAttempt
    {
        $reason = trim($reason);

        $created = collect();
        $dismissed = $this->planningMutex->run(
            AssignmentInvariant::DOMAIN_EXAM,
            (int) $attempt->academic_cycle_id,
            fn (): AdmissionAttempt => DB::transaction(function () use ($attempt, $actor, $reason, $expectedVersion, &$created): AdmissionAttempt {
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

                $attempt = AdmissionAttempt::query()->lockForUpdate()->findOrFail($attempt->id);

                if ((int) $attempt->version !== $expectedVersion) {
                    throw new RuntimeException('Stale admission attempt version.');
                }
                $preflight = $this->evaluator->evaluate($attempt, $reason);
                if ($preflight->outcome === 'fail') {
                    foreach ($preflight->checks as $check) {
                        if ($check['status'] === 'fail') {
                            throw new RuntimeException(match ($check['key']) {
                                'attempt_status_eligible' => 'Only pending attempts can be dismissed.',
                                'justification_provided' => 'Dismissal justification is required.',
                                default => 'Admission attempt cannot be dismissed.',
                            });
                        }
                    }
                }

                $attempt->update([
                    'status' => AdmissionAttempt::STATUS_DISMISSED,
                    'dismissal_reason' => $reason,
                    'dismissed_at' => now(),
                    'version' => $attempt->version + 1,
                ]);

                $this->recordAuditEvent->handle('admission.attempt_dismissed', [
                    'attempt_id' => $attempt->id,
                    'reason' => $reason,
                ], (string) $actor->id);

                $cancelledSeatCount = $this->reconcileTerminalExams->reconcileLocked(
                    $attempt,
                    $actor,
                    $reason,
                    $sessions,
                );

                $recipient = NotificationRecipients::applicantFor($attempt);

                if ($recipient !== null) {
                    $policy = AdmissionNotificationPolicy::fromStorage($attempt->academicCycle?->admission_notification_policy);
                    $channels = [NotificationDelivery::CHANNEL_IN_APP];

                    if ($policy->applicantStatusEmailEnabled) {
                        $channels[] = NotificationDelivery::CHANNEL_MAIL;
                    }

                    $body = $cancelledSeatCount > 0
                        ? 'A decision has been recorded for your application and any pending exam reservation has been cancelled. Sign in to the portal to review the available details.'
                        : 'A decision has been recorded for your application. Sign in to the portal to review the available details.';

                    $intent = NotificationIntent::v1(
                        eventType: 'admission.dismissed.v1',
                        templateKey: 'admission.dismissed',
                        payload: [
                            ...AdmissionExaminationNoticeContext::admissionPayload($attempt, 'dismissed'),
                            'subject' => 'Your application status changed',
                            'body' => $body,
                            'action_label' => 'View application',
                            'action_url' => AdmissionExaminationNoticeContext::url('applicant.application', $attempt),
                            'attempt_id' => $attempt->id,
                            'reference_code' => $attempt->reference_code,
                            'cancelled_exam_assignments_count' => $cancelledSeatCount,
                        ],
                        channels: $channels,
                    );

                    $created = $this->dispatcher->dispatch(
                        $intent,
                        hash('sha256', "admission.dismissed:{$attempt->id}:v{$attempt->version}"),
                        [$recipient],
                        $channels,
                    );
                }

                return $attempt->fresh();
            }),
        );

        NotificationIntentDispatcher::enqueueAfterCommit($created);

        return $dismissed;
    }
}
