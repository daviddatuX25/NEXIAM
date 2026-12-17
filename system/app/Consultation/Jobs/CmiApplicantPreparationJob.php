<?php

namespace App\Consultation\Jobs;

use App\AdmissionEngine\Actions\ClaimCmiPairWork;
use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Queries\CmiCourseStatusProjection;
use App\AdmissionEngine\Support\CmiContextBuilder;
use App\AdmissionEngine\Support\CmiDefinition;
use App\AdmissionEngine\Support\CmiPreparationBudget;
use App\Authorization\CapabilityCatalog;
use App\Authorization\GovernanceAuthorizer;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\CmiApplicantPreparation;
use App\Models\Admission\CmiPairWork;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

final class CmiApplicantPreparationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 120;

    public bool $failOnTimeout = true;

    /** @var array<int> */
    public array $backoff = [1, 5, 10];

    public function __construct(public int $requestId, public string $requestUuid) {}

    public function handle(
        CmiPreparationBudget $budget,
        CmiContextBuilder $context,
        CmiCourseStatusProjection $statuses,
        ClaimCmiPairWork $claims,
        GovernanceAuthorizer $governance,
    ): void {
        try {
            $budget->assertEnabledAndCompatible();
            $request = CmiApplicantPreparation::query()->find($this->requestId);
            if ($request === null || ! hash_equals((string) $request->request_uuid, $this->requestUuid)
                || in_array($request->state, [CmiApplicantPreparation::STATE_COMPLETED, CmiApplicantPreparation::STATE_FAILED], true)) {
                return;
            }

            DB::transaction(function () use ($budget, $request, $context, $statuses, $claims, $governance): void {
                $budget->assertAtomicDispatchContext();
                $request = CmiApplicantPreparation::query()->lockForUpdate()->findOrFail($request->getKey());
                if ($request->request_uuid !== $this->requestUuid
                    || in_array($request->state, [CmiApplicantPreparation::STATE_COMPLETED, CmiApplicantPreparation::STATE_FAILED], true)
                    || $request->state === CmiApplicantPreparation::STATE_PROCESSING) {
                    return;
                }

                $actor = User::query()->findOrFail($request->actor_id);
                $attempt = AdmissionAttempt::query()
                    ->whereKey($request->admission_attempt_id)
                    ->where('institution_id', $request->institution_id)
                    ->forWorkspace()
                    ->lockForUpdate()
                    ->firstOrFail();
                $programIds = is_array($request->program_ids) ? $request->program_ids : [];
                $index = (int) $request->next_program_index;
                if (! isset($programIds[$index])) {
                    $this->finish($request, CmiApplicantPreparation::STATE_COMPLETED, null);

                    return;
                }

                $program = Program::query()
                    ->whereKey((int) $programIds[$index])
                    ->where('institution_id', $request->institution_id)
                    ->where('is_active', true)
                    ->where('is_admission_offered', true)
                    ->first();
                if ($program === null) {
                    $request->held_pair_count++;
                    $this->advance($request, $index, count($programIds));

                    return;
                }
                $cycle = AcademicCycle::query()
                    ->whereKey($attempt->academic_cycle_id)
                    ->where('institution_id', $request->institution_id)
                    ->where('is_active', true)
                    ->firstOrFail();
                try {
                    $governance->authorize($actor, CapabilityCatalog::ADMISSION_BENCHMARK_PREVIEW, $program, $cycle);
                    $projected = $context->captureComparison(
                        $actor,
                        $attempt,
                        $program,
                        onFresh: fn (array $capture): array => [
                            'capture' => $capture,
                            'course' => $statuses->projectCapture($actor, $attempt, $program, $capture),
                        ],
                    );
                } catch (BenchmarkDraftConflict|AuthorizationException) {
                    $request->held_pair_count++;
                    $this->advance($request, $index, count($programIds));

                    return;
                }
                $capture = $projected['capture'];
                $course = $projected['course'];
                if (($course['eligibility']['status'] ?? null) !== 'eligible'
                    || ! is_string($course['context_digest'] ?? null)) {
                    $request->held_pair_count++;
                    $this->advance($request, $index, count($programIds));

                    return;
                }
                if (($course['current_result'] ?? null) !== null) {
                    $request->skipped_current_count++;
                    $this->advance($request, $index, count($programIds));

                    return;
                }
                $request->eligible_pair_count++;
                if (($course['latest_attempt']['state'] ?? null) === 'uncertain'
                    || ($course['execution']['allowed'] ?? false) !== true) {
                    $request->held_pair_count++;
                    $this->advance($request, $index, count($programIds));

                    return;
                }

                $existing = CmiPairWork::query()->forContext(
                    (int) $attempt->institution_id,
                    (int) $attempt->getKey(),
                    (int) $program->getKey(),
                    $course['context_digest'],
                )->lockForUpdate()->first();
                if ($existing !== null) {
                    $liveWork = $existing->state === CmiPairWork::STATE_QUEUED
                        || ($existing->state === CmiPairWork::STATE_PROCESSING
                            && $existing->claim_expires_at !== null
                            && $existing->claim_expires_at->isFuture());
                    if ($liveWork) {
                        $request->queued_pair_count++;
                    } else {
                        $request->held_pair_count++;
                    }
                    $this->advance($request, $index, count($programIds));

                    return;
                }

                $pinnedContext = [
                    'context_digest' => $course['context_digest'],
                    'source_revision_identity' => $capture['source']['revision_identity'] ?? null,
                    'context_sha256' => $capture['basis']['context_sha256'] ?? null,
                    'evidence_sha256' => $capture['basis']['evidence_sha256'] ?? null,
                    'schema_identity' => CmiDefinition::IDENTITY,
                    'target_definition_identity' => CmiDefinition::TARGET,
                    'processing_purpose' => CmiDefinition::PURPOSE,
                    'reviewed_new_attempt' => false,
                    'session_id' => null,
                    'assignment_id' => null,
                ];
                $claim = $claims->claim(
                    $actor,
                    $attempt,
                    $program,
                    $course['context_digest'],
                    $pinnedContext,
                    (string) Str::uuid(),
                );
                if ($claim['state'] === CmiPairWork::STATE_QUEUED && $claim['dispatch'] && $claim['owner']) {
                    CmiPreparationJob::dispatch((int) $claim['work_id'], (string) $claim['claim_token'])
                        ->onConnection('cmi-preparation')
                        ->onQueue('cmi-preparation')
                        ->beforeCommit();
                    $request->queued_pair_count++;
                } elseif (in_array($claim['state'], [CmiPairWork::STATE_QUEUED, CmiPairWork::STATE_PROCESSING], true)) {
                    $request->queued_pair_count++;
                } else {
                    $request->held_pair_count++;
                }
                $this->advance($request, $index, count($programIds));
            });
        } catch (Throwable $exception) {
            throw $exception;
        }
    }

    public function failed(Throwable $exception): void
    {
        $this->failRequest('coordinator_failed');
    }

    private function advance(CmiApplicantPreparation $request, int $index, int $programCount): void
    {
        $request->next_program_index = $index + 1;
        $request->state = CmiApplicantPreparation::STATE_QUEUED;
        $request->started_at ??= now();
        if ($request->next_program_index >= $programCount) {
            $this->finish($request, CmiApplicantPreparation::STATE_COMPLETED, null);

            return;
        }
        $request->save();
        self::dispatch((int) $request->getKey(), (string) $request->request_uuid)
            ->onConnection('cmi-preparation')
            ->onQueue('cmi-preparation')
            ->beforeCommit();
    }

    private function finish(CmiApplicantPreparation $request, string $state, ?string $reason): void
    {
        $request->forceFill([
            'active_admission_attempt_id' => null,
            'state' => $state,
            'reason' => $reason,
            'finished_at' => now(),
            'started_at' => $request->started_at ?? now(),
        ])->save();
    }

    private function failRequest(string $reason): void
    {
        CmiApplicantPreparation::query()
            ->whereKey($this->requestId)
            ->where('request_uuid', $this->requestUuid)
            ->whereNotIn('state', [CmiApplicantPreparation::STATE_COMPLETED, CmiApplicantPreparation::STATE_FAILED])
            ->update([
                'active_admission_attempt_id' => null,
                'state' => CmiApplicantPreparation::STATE_FAILED,
                'reason' => $reason,
                'finished_at' => now(),
                'updated_at' => now(),
            ]);
    }
}
