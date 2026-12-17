<?php

namespace App\Consultation\Actions;

use App\AdmissionEngine\Exceptions\CmiPreparationUnavailable;
use App\AdmissionEngine\Support\CmiPreparationBudget;
use App\Consultation\Jobs\CmiSessionPreparationJob;
use App\Consultation\Support\CmiPreparationSessionAccess;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Admission\CmiSessionPreparation;
use App\Models\Consultation\ConsultationAssignment;
use App\Models\Consultation\ConsultationSession;
use App\Models\User;
use App\Notifications\NotificationDelivery;
use App\Notifications\NotificationIntent;
use App\Notifications\NotificationIntentDispatcher;
use App\Notifications\NotificationRecipients;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class PublishConsultationSession
{
    public function __construct(
        private readonly RecordAuditEvent $recordAuditEvent,
        private readonly NotificationIntentDispatcher $dispatcher,
        private readonly CmiPreparationSessionAccess $cmiSessionAccess,
        private readonly CmiPreparationBudget $cmiPreparationBudget,
    ) {}

    public function handle(ConsultationSession $session, User $actor, int $expectedVersion): ConsultationSession
    {
        $created = collect();

        $published = DB::transaction(function () use ($session, $actor, $expectedVersion, &$created): ConsultationSession {
            $session = ConsultationSession::query()->lockForUpdate()->findOrFail($session->id);
            if ((int) $session->version !== $expectedVersion) {
                throw new RuntimeException('Stale Release Day session version.');
            }
            if ($session->status !== ConsultationSession::STATUS_DRAFT) {
                throw new RuntimeException('Only draft Release Day sessions may be published.');
            }

            $assignments = ConsultationAssignment::query()
                ->active()
                ->where('consultation_session_id', $session->id)
                ->lockForUpdate()
                ->get();
            if ($assignments->isEmpty()) {
                throw new RuntimeException('Assign at least one applicant before publishing.');
            }

            $assignmentCeilingId = (int) $assignments->max('id');
            $session->update([
                'status' => ConsultationSession::STATUS_PUBLISHED,
                'published_by_user_id' => $actor->id,
                'published_at' => now(),
                'version' => $session->version + 1,
            ]);

            $preparationState = CmiSessionPreparation::STATE_QUEUED;
            $preparationReason = null;
            try {
                $this->cmiSessionAccess->authorize($actor, $session);
                $this->cmiPreparationBudget->assertAtomicDispatchContext();
            } catch (AuthorizationException) {
                $preparationState = CmiSessionPreparation::STATE_FAILED;
                $preparationReason = 'actor_scope_unavailable';
            } catch (CmiPreparationUnavailable) {
                $preparationState = CmiSessionPreparation::STATE_FAILED;
                $preparationReason = 'preparation_queue_unavailable';
            }

            $preparation = CmiSessionPreparation::query()->create([
                'request_uuid' => (string) Str::uuid(),
                'consultation_session_id' => (int) $session->getKey(),
                'actor_id' => (int) $actor->getKey(),
                'published_version' => (int) $session->version,
                'assignment_ceiling_id' => $assignmentCeilingId,
                'state' => $preparationState,
                'last_assignment_id' => null,
                'assignments_processed' => 0,
                'eligible_pair_count' => 0,
                'queued_pair_count' => 0,
                'skipped_current_count' => 0,
                'failed_pair_count' => 0,
                'reason' => $preparationReason,
                'finished_at' => $preparationState === CmiSessionPreparation::STATE_FAILED ? now() : null,
            ]);
            if ($preparationState === CmiSessionPreparation::STATE_QUEUED) {
                CmiSessionPreparationJob::dispatch((int) $preparation->getKey(), (string) $preparation->request_uuid)
                    ->onConnection('cmi-preparation')
                    ->onQueue('cmi-preparation')
                    ->beforeCommit();
            }

            $intent = NotificationIntent::v1(
                eventType: 'consultation.session_published.v1',
                templateKey: 'consultation.session_published',
                payload: [
                    'institution_id' => $session->academicCycle?->institution_id,
                    'domain' => 'results',
                    'canonical_slug' => 'consultation-published',
                    'subject' => 'Your Release Day session is scheduled',
                    'body' => "Your Release Day session {$session->code} is scheduled. See the NEXIAM portal for the schedule.",
                    'action_label' => 'View Release Day session',
                    'action_url' => route('applicant.consultation'),
                    'consultation_session_id' => $session->id,
                    'session_version' => $session->version,
                    'code' => $session->code,
                    'scheduled_at' => $session->scheduled_at?->toIso8601String(),
                ],
                channels: [NotificationDelivery::CHANNEL_IN_APP, NotificationDelivery::CHANNEL_MAIL],
            );

            $eventId = hash('sha256', "consultation.session_published:{$session->id}:v{$session->version}");
            $created = $this->dispatcher->dispatch(
                $intent,
                $eventId,
                NotificationRecipients::assignedConsultationApplicantsFor($session),
                $intent->channels,
            );
            $this->recordAuditEvent->handle('consultation.session_published', [
                'consultation_session_id' => $session->id,
                'assignment_count' => $assignments->count(),
                'delivery_count' => $created->count(),
                'cmi_preparation_request_id' => $preparation->getKey(),
                'cmi_preparation_state' => $preparationState,
                'cmi_preparation_reason' => $preparationReason,
            ], (string) $actor->id);

            return $session->fresh();
        });

        NotificationIntentDispatcher::enqueueAfterCommit($created);

        return $published;
    }
}
