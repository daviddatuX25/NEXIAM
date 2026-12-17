<?php

namespace App\Consultation\Actions;

use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Support\CmiPreparationBudget;
use App\Consultation\Jobs\CmiSessionPreparationJob;
use App\Consultation\Support\CmiPreparationSessionAccess;
use App\Models\Admission\CmiSessionPreparation;
use App\Models\Consultation\ConsultationSession;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

final readonly class ResumeCmiSessionPreparation
{
    public function __construct(
        private CmiPreparationSessionAccess $sessionAccess,
        private CmiPreparationBudget $budget,
    ) {}

    public function handle(User $actor, CmiSessionPreparation $request): CmiSessionPreparation
    {
        if ((int) $request->actor_id !== (int) $actor->getKey()) {
            throw new AuthorizationException('Only the original publisher may resume this CMI preparation request.');
        }

        return DB::transaction(function () use ($actor, $request): CmiSessionPreparation {
            $locked = CmiSessionPreparation::query()->lockForUpdate()->findOrFail($request->getKey());
            if ((int) $locked->actor_id !== (int) $actor->getKey()) {
                throw new AuthorizationException('Only the original publisher may resume this CMI preparation request.');
            }
            $session = ConsultationSession::query()->findOrFail($locked->consultation_session_id);
            $scope = $this->sessionAccess->authorize($actor, $session);
            if ($scope['session']->status !== ConsultationSession::STATUS_PUBLISHED
                || (int) $scope['session']->version !== (int) $locked->published_version) {
                throw new BenchmarkDraftConflict('cmi_published_session_changed', 'The published session changed; this preparation request cannot resume.');
            }
            if ($locked->state === CmiSessionPreparation::STATE_QUEUED) {
                return $locked;
            }
            if ($locked->state !== CmiSessionPreparation::STATE_FAILED
                || ! in_array($locked->reason, [
                    'coordinator_failed',
                    'authority_or_assignment_revoked',
                    'preparation_budget_incompatible',
                    'preparation_queue_unavailable',
                    'actor_scope_unavailable',
                ], true)) {
                throw new BenchmarkDraftConflict('cmi_preparation_not_resumable', 'This CMI preparation request cannot safely resume.');
            }

            $this->budget->assertAtomicDispatchContext();
            $locked->forceFill([
                'state' => CmiSessionPreparation::STATE_QUEUED,
                'reason' => null,
                'finished_at' => null,
            ])->save();
            CmiSessionPreparationJob::dispatch((int) $locked->getKey(), (string) $locked->request_uuid)
                ->onConnection('cmi-preparation')
                ->onQueue('cmi-preparation')
                ->beforeCommit();

            return $locked->fresh();
        });
    }
}
