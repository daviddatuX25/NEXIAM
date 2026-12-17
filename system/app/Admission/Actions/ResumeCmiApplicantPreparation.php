<?php

namespace App\Admission\Actions;

use App\AdmissionEngine\Actions\ReadCmiApplicantPreparation;
use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Support\CmiPreparationBudget;
use App\Consultation\Jobs\CmiApplicantPreparationJob;
use App\Models\Foundation\AcademicCycle;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\CmiApplicantPreparation;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

final readonly class ResumeCmiApplicantPreparation
{
    public function __construct(
        private ReadCmiApplicantPreparation $read,
        private CmiPreparationBudget $budget,
    ) {}

    public function handle(User $actor, CmiApplicantPreparation $request): CmiApplicantPreparation
    {
        if ((int) $request->actor_id !== (int) $actor->getKey()) {
            throw new AuthorizationException('Only the original requester may resume this CMI preparation.');
        }
        $attempt = AdmissionAttempt::query()->findOrFail($request->admission_attempt_id);

        return $this->read->withCurrentCourses(
            $actor,
            $attempt,
            is_array($request->program_ids) ? $request->program_ids : [],
            function (bool $scopeChanged, AdmissionAttempt $lockedAttempt, AcademicCycle $lockedCycle) use ($actor, $request): CmiApplicantPreparation {
                if ($scopeChanged) {
                    throw new AuthorizationException('The CMI course scope changed. Start a new Load after the current request finishes.');
                }
                $locked = CmiApplicantPreparation::query()->lockForUpdate()->findOrFail($request->getKey());
                if ((int) $locked->actor_id !== (int) $actor->getKey()) {
                    throw new AuthorizationException('Only the original requester may resume this CMI preparation.');
                }
                if ($locked->state === CmiApplicantPreparation::STATE_QUEUED) {
                    return $locked;
                }
                if ($locked->state !== CmiApplicantPreparation::STATE_FAILED
                    || ! in_array($locked->reason, [
                        'coordinator_failed',
                        'authority_or_case_scope_revoked',
                        'preparation_budget_incompatible',
                    ], true)) {
                    throw new BenchmarkDraftConflict('cmi_preparation_not_resumable', 'This CMI preparation request cannot safely resume.');
                }

                $active = CmiApplicantPreparation::query()
                    ->where('active_admission_attempt_id', $lockedAttempt->getKey())
                    ->whereIn('state', [CmiApplicantPreparation::STATE_QUEUED, CmiApplicantPreparation::STATE_PROCESSING])
                    ->lockForUpdate()
                    ->first();
                if ($active !== null && (int) $active->getKey() !== (int) $locked->getKey()) {
                    throw new BenchmarkDraftConflict('cmi_preparation_changed', 'Another CMI preparation request is active. Refresh its authorized status instead of resuming this request.');
                }
                $this->budget->assertAtomicDispatchContext();
                $locked->forceFill([
                    'active_admission_attempt_id' => (int) $lockedAttempt->getKey(),
                    'state' => CmiApplicantPreparation::STATE_QUEUED,
                    'reason' => null,
                    'finished_at' => null,
                ])->save();
                CmiApplicantPreparationJob::dispatch((int) $locked->getKey(), (string) $locked->request_uuid)
                    ->onConnection('cmi-preparation')
                    ->onQueue('cmi-preparation')
                    ->beforeCommit();

                return $locked->fresh();
            },
            exclusive: true,
        );
    }
}
