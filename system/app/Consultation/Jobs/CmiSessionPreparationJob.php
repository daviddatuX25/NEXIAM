<?php

namespace App\Consultation\Jobs;

use App\Admission\Support\AttemptProgramFacts;
use App\AdmissionEngine\Actions\ClaimCmiPairWork;
use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Queries\CmiCourseStatusProjection;
use App\AdmissionEngine\Support\CmiBenchmarkContext;
use App\AdmissionEngine\Support\CmiContextBuilder;
use App\AdmissionEngine\Support\CmiDefinition;
use App\AdmissionEngine\Support\CmiPreparationBudget;
use App\Authorization\CapabilityCatalog;
use App\Authorization\GovernanceAuthorizer;
use App\Consultation\Support\CmiPreparationSessionAccess;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\CmiPairWork;
use App\Models\Admission\CmiSessionPreparation;
use App\Models\Consultation\ConsultationAssignment;
use App\Models\Consultation\ConsultationSession;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

final class CmiSessionPreparationJob implements ShouldQueue
{
    use Queueable;

    private const ASSIGNMENTS_PER_JOB = 1;

    private const MAX_COURSES_PER_APPLICANT = 25;

    public int $tries = 3;

    public int $timeout = 120;

    public bool $failOnTimeout = true;

    /** @var array<int> */
    public array $backoff = [1, 5, 10];

    public function __construct(public int $requestId, public string $requestUuid) {}

    public function handle(
        CmiPreparationBudget $budget,
        CmiPreparationSessionAccess $sessionAccess,
        CmiBenchmarkContext $benchmarkContext,
        CmiContextBuilder $context,
        CmiCourseStatusProjection $statuses,
        ClaimCmiPairWork $claims,
        GovernanceAuthorizer $governance,
    ): void {
        try {
            $budget->assertEnabledAndCompatible();
            $request = CmiSessionPreparation::query()->find($this->requestId);
            if ($request === null || ! hash_equals((string) $request->request_uuid, $this->requestUuid)
                || in_array($request->state, [CmiSessionPreparation::STATE_COMPLETED, CmiSessionPreparation::STATE_FAILED], true)) {
                return;
            }

            DB::transaction(function () use ($budget, $request, $sessionAccess, $benchmarkContext, $context, $statuses, $claims, $governance): void {
                $budget->assertAtomicDispatchContext();
                $lockedRequest = CmiSessionPreparation::query()->lockForUpdate()->findOrFail($request->getKey());
                if ($lockedRequest->request_uuid !== $this->requestUuid
                    || in_array($lockedRequest->state, [CmiSessionPreparation::STATE_COMPLETED, CmiSessionPreparation::STATE_FAILED], true)
                    || $lockedRequest->state === CmiSessionPreparation::STATE_PROCESSING) {
                    return;
                }

                $actor = User::query()->findOrFail($lockedRequest->actor_id);
                $session = ConsultationSession::query()->lockForUpdate()->findOrFail($lockedRequest->consultation_session_id);
                $scope = $sessionAccess->authorize($actor, $session);
                $session = $scope['session'];
                if ($session->status !== ConsultationSession::STATUS_PUBLISHED
                    || (int) $session->version !== (int) $lockedRequest->published_version) {
                    $this->finish($lockedRequest, CmiSessionPreparation::STATE_FAILED, 'published_session_changed');

                    return;
                }
                $lockedRequest->forceFill([
                    'state' => CmiSessionPreparation::STATE_PROCESSING,
                    'started_at' => $lockedRequest->started_at ?? now(),
                    'reason' => null,
                ])->save();

                $assignments = ConsultationAssignment::query()
                    ->active()
                    ->where('consultation_session_id', $session->getKey())
                    ->where('id', '<=', (int) $lockedRequest->assignment_ceiling_id)
                    ->where('id', '>', (int) ($lockedRequest->last_assignment_id ?? 0))
                    ->whereHas('admissionAttempt', fn ($query) => $query
                        ->where('institution_id', $scope['institution_id'])
                        ->where('academic_cycle_id', $scope['cycle']->getKey())
                        ->forWorkspace())
                    ->orderBy('id')
                    ->limit(self::ASSIGNMENTS_PER_JOB)
                    ->lockForUpdate()
                    ->get();

                foreach ($assignments as $assignment) {
                    $attempt = AdmissionAttempt::query()
                        ->whereKey($assignment->admission_attempt_id)
                        ->where('institution_id', $scope['institution_id'])
                        ->where('academic_cycle_id', $scope['cycle']->getKey())
                        ->forWorkspace()
                        ->lockForUpdate()
                        ->first();
                    $freshAssignment = ConsultationAssignment::query()
                        ->active()
                        ->whereKey($assignment->getKey())
                        ->where('consultation_session_id', $session->getKey())
                        ->where('admission_attempt_id', $assignment->admission_attempt_id)
                        ->first();
                    if ($attempt === null || $freshAssignment === null) {
                        $lockedRequest->last_assignment_id = (int) $assignment->getKey();
                        $lockedRequest->assignments_processed++;
                        $lockedRequest->save();

                        continue;
                    }
                    if ($attempt->status !== AdmissionAttempt::STATUS_ACCEPTED
                        || (! AttemptProgramFacts::isResultReady($attempt) && ! AttemptProgramFacts::isResultReleased($attempt))) {
                        $lockedRequest->last_assignment_id = (int) $assignment->getKey();
                        $lockedRequest->assignments_processed++;
                        $lockedRequest->save();

                        continue;
                    }

                    $manifest = $benchmarkContext->forAttempt($attempt);
                    $programIds = $manifest['program_ids'] ?? [];
                    if (! is_array($programIds) || count($programIds) > self::MAX_COURSES_PER_APPLICANT) {
                        $this->finish($lockedRequest, CmiSessionPreparation::STATE_FAILED, 'benchmark_context_unavailable');

                        return;
                    }
                    $programs = Program::query()
                        ->where('institution_id', $scope['institution_id'])
                        ->where('is_active', true)
                        ->where('is_admission_offered', true)
                        ->whereIn('id', $programIds)
                        ->orderBy('id')
                        ->get();

                    foreach ($programs as $program) {
                        $freshScope = $sessionAccess->authorize($actor, $session);
                        if ($freshScope['session']->status !== ConsultationSession::STATUS_PUBLISHED
                            || (int) $freshScope['session']->version !== (int) $lockedRequest->published_version) {
                            $this->finish($lockedRequest, CmiSessionPreparation::STATE_FAILED, 'published_session_changed');

                            return;
                        }
                        $stillAssigned = ConsultationAssignment::query()
                            ->active()
                            ->whereKey($freshAssignment->getKey())
                            ->where('consultation_session_id', $freshScope['session']->getKey())
                            ->where('admission_attempt_id', $attempt->getKey())
                            ->exists();
                        if (! $stillAssigned) {
                            $this->finish($lockedRequest, CmiSessionPreparation::STATE_FAILED, 'assignment_changed');

                            return;
                        }
                        $governance->authorize($actor, CapabilityCatalog::ADMISSION_BENCHMARK_PREVIEW, $program, $freshScope['cycle']);
                        try {
                            $projected = $context->captureComparison(
                                $actor,
                                $attempt,
                                $program,
                                onFresh: fn (array $capture): array => [
                                    'capture' => $capture,
                                    'course' => $statuses->projectCapture($actor, $attempt, $program, $capture),
                                ],
                            );
                        } catch (BenchmarkDraftConflict) {
                            $lockedRequest->held_pair_count++;

                            continue;
                        }
                        $capture = $projected['capture'];
                        $course = $projected['course'];
                        if (($course['eligibility']['status'] ?? null) !== 'eligible'
                            || ! is_string($course['context_digest'] ?? null)) {
                            $lockedRequest->held_pair_count++;

                            continue;
                        }
                        if (($course['current_result'] ?? null) !== null) {
                            $lockedRequest->skipped_current_count++;

                            continue;
                        }
                        $lockedRequest->eligible_pair_count++;
                        if (($course['latest_attempt']['state'] ?? null) === 'uncertain'
                            || ($course['execution']['allowed'] ?? false) !== true) {
                            $lockedRequest->held_pair_count++;

                            continue;
                        }
                        $existing = CmiPairWork::query()->forContext(
                            (int) $attempt->institution_id,
                            (int) $attempt->getKey(),
                            (int) $program->getKey(),
                            $course['context_digest'],
                        )->lockForUpdate()->first();
                        if ($existing !== null) {
                            if (in_array($existing->state, [CmiPairWork::STATE_QUEUED, CmiPairWork::STATE_PROCESSING], true)) {
                                $lockedRequest->queued_pair_count++;
                            } else {
                                $lockedRequest->held_pair_count++;
                            }

                            continue;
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
                            'session_id' => (int) $session->getKey(),
                            'assignment_id' => (int) $freshAssignment->getKey(),
                            'preparation_trigger' => 'release_day_publish',
                            'published_version' => (int) $lockedRequest->published_version,
                        ];
                        $claim = $claims->claim(
                            $actor,
                            $attempt,
                            $program,
                            $course['context_digest'],
                            $pinnedContext,
                            (string) Str::uuid(),
                            $session,
                            $freshAssignment,
                            hash('sha256', $lockedRequest->request_uuid),
                        );
                        if ($claim['state'] === CmiPairWork::STATE_UNCERTAIN) {
                            $lockedRequest->held_pair_count++;

                            continue;
                        }
                        if ($claim['owner'] && $claim['dispatch']) {
                            CmiPreparationJob::dispatch((int) $claim['work_id'], (string) $claim['claim_token'])
                                ->onConnection('cmi-preparation')
                                ->onQueue('cmi-preparation')
                                ->beforeCommit();
                            $lockedRequest->queued_pair_count++;
                        } elseif (in_array($claim['state'], [CmiPairWork::STATE_QUEUED, CmiPairWork::STATE_PROCESSING], true)) {
                            $lockedRequest->queued_pair_count++;
                        } else {
                            $lockedRequest->held_pair_count++;
                        }
                    }

                    $lockedRequest->last_assignment_id = (int) $assignment->getKey();
                    $lockedRequest->assignments_processed++;
                    $lockedRequest->save();
                }

                if ($assignments->count() < self::ASSIGNMENTS_PER_JOB) {
                    $this->finish($lockedRequest, CmiSessionPreparation::STATE_COMPLETED, null);

                    return;
                }
                $lockedRequest->state = CmiSessionPreparation::STATE_QUEUED;
                $lockedRequest->save();
                self::dispatch((int) $lockedRequest->getKey(), (string) $lockedRequest->request_uuid)
                    ->onConnection('cmi-preparation')
                    ->onQueue('cmi-preparation')
                    ->beforeCommit();
            });
        } catch (AuthorizationException) {
            $this->failRequest('authority_or_assignment_revoked');
        } catch (Throwable $exception) {
            throw $exception;
        }
    }

    public function failed(Throwable $exception): void
    {
        $this->failRequest('coordinator_failed');
    }

    private function failRequest(string $reason): void
    {
        CmiSessionPreparation::query()
            ->whereKey($this->requestId)
            ->where('request_uuid', $this->requestUuid)
            ->whereNotIn('state', [CmiSessionPreparation::STATE_COMPLETED, CmiSessionPreparation::STATE_FAILED])
            ->update([
                'state' => CmiSessionPreparation::STATE_FAILED,
                'reason' => $reason,
                'finished_at' => now(),
                'updated_at' => now(),
            ]);
    }

    private function finish(CmiSessionPreparation $request, string $state, ?string $reason): void
    {
        $request->forceFill([
            'state' => $state,
            'reason' => $reason,
            'finished_at' => now(),
        ])->save();
    }
}
