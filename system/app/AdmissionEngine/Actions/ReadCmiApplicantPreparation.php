<?php

namespace App\AdmissionEngine\Actions;

use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Support\CmiContextBuilder;
use App\Authorization\CapabilityCatalog;
use App\Authorization\GovernanceAuthorizer;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\CmiApplicantPreparation;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Program;
use App\Models\User;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

final readonly class ReadCmiApplicantPreparation
{
    public function __construct(
        private CmiContextBuilder $context,
        private GovernanceAuthorizer $governance,
    ) {}

    /** @return array{request:?array<string,mixed>} */
    public function latest(User $actor, AdmissionAttempt $attempt): array
    {
        $command = DB::table('cmi_applicant_preparation_commands')
            ->where('actor_id', $actor->getKey())
            ->where('admission_attempt_id', $attempt->getKey())
            ->orderByDesc('id')
            ->first();
        if ($command === null) {
            $this->authorizeViewableCase($actor, $attempt);

            return ['request' => null];
        }
        $request = CmiApplicantPreparation::query()
            ->whereKey($command->cmi_applicant_preparation_id)
            ->where('admission_attempt_id', $attempt->getKey())
            ->firstOrFail();

        return $this->withCurrentCourses(
            $actor,
            $attempt,
            is_array($request->program_ids) ? $request->program_ids : [],
            function (bool $scopeChanged, AdmissionAttempt $lockedAttempt, AcademicCycle $cycle) use ($actor, $command): array {
                $latestCommandId = DB::table('cmi_applicant_preparation_commands')
                    ->where('actor_id', $actor->getKey())
                    ->where('admission_attempt_id', $lockedAttempt->getKey())
                    ->orderByDesc('id')
                    ->value('id');
                if ((int) $latestCommandId !== (int) $command->id) {
                    throw new BenchmarkDraftConflict('cmi_preparation_changed', 'The latest CMI request changed. Refresh its status.');
                }
                $currentRequest = CmiApplicantPreparation::query()
                    ->whereKey($command->cmi_applicant_preparation_id)
                    ->where('admission_attempt_id', $lockedAttempt->getKey())
                    ->firstOrFail();
                if ($scopeChanged) {
                    return ['request' => [
                        'state' => (string) $currentRequest->state,
                        'scope_changed' => true,
                    ]];
                }

                return ['request' => [
                    'request_id' => (int) $currentRequest->getKey(),
                    'state' => (string) $currentRequest->state,
                    'reason' => $currentRequest->reason,
                    'eligible_pair_count' => (int) $currentRequest->eligible_pair_count,
                    'queued_pair_count' => (int) $currentRequest->queued_pair_count,
                    'skipped_current_count' => (int) $currentRequest->skipped_current_count,
                    'held_pair_count' => (int) $currentRequest->held_pair_count,
                    'started_at' => $currentRequest->started_at?->toIso8601String(),
                    'finished_at' => $currentRequest->finished_at?->toIso8601String(),
                    'scope_changed' => false,
                    'can_resume' => (int) $currentRequest->actor_id === (int) $actor->getKey()
                        && $currentRequest->state === CmiApplicantPreparation::STATE_FAILED
                        && in_array($currentRequest->reason, [
                            'coordinator_failed',
                            'authority_or_case_scope_revoked',
                            'preparation_budget_incompatible',
                        ], true),
                ]];
            },
        );
    }

    public function authorizeViewableCase(User $actor, AdmissionAttempt $attempt): void
    {
        $cycle = $this->activeCycle($attempt);
        foreach (Program::query()
            ->where('institution_id', $attempt->institution_id)
            ->where('is_active', true)
            ->where('is_admission_offered', true)
            ->orderBy('id')
            ->cursor() as $program) {
            try {
                $this->context->authorizeRecordedRead($actor, $attempt, $program);
                $this->governance->authorize($actor, CapabilityCatalog::ADMISSION_BENCHMARK_PREVIEW, $program, $cycle);

                return;
            } catch (AuthorizationException) {
                continue;
            }
        }
        throw new AuthorizationException('Current access to this case and at least one offered course could not be confirmed.');
    }

    /**
     * @param list<int|string> $programIds
     * @param Closure(bool, AdmissionAttempt, AcademicCycle): mixed $callback
     */
    public function withCurrentCourses(
        User $actor,
        AdmissionAttempt $attempt,
        array $programIds,
        Closure $callback,
        bool $exclusive = false,
    ): mixed {
        if ($programIds === []) {
            throw new AuthorizationException('Current CMI case and course access could not be confirmed.');
        }

        return $this->context->authorizeRecordedCourses($actor, $attempt, $programIds, $callback, $exclusive);
    }

    private function activeCycle(AdmissionAttempt $attempt): AcademicCycle
    {
        $cycle = AcademicCycle::query()
            ->whereKey($attempt->academic_cycle_id)
            ->where('institution_id', $attempt->institution_id)
            ->where('is_active', true)
            ->first();
        if ($cycle === null) {
            throw new AuthorizationException('Current CMI case and course access could not be confirmed.');
        }

        return $cycle;
    }

}
