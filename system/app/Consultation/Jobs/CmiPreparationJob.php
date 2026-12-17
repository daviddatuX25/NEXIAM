<?php

namespace App\Consultation\Jobs;

use App\AdmissionEngine\Actions\ClaimCmiPairWork;
use App\AdmissionEngine\Actions\EvaluateCmiCommand;
use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Exceptions\CmiPreparationUnavailable;
use App\AdmissionEngine\Support\CmiDefinition;
use App\AdmissionEngine\Support\CmiPreparationBudget;
use App\Consultation\Support\CmiPreparationSessionAccess;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\CmiPairWork;
use App\Models\Consultation\ConsultationAssignment;
use App\Models\Consultation\ConsultationSession;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

final class CmiPreparationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 210;

    public bool $failOnTimeout = true;

    public function __construct(public int $workId, public string $claimToken) {}

    public function handle(
        ClaimCmiPairWork $claims,
        CmiPreparationBudget $budget,
        CmiPreparationSessionAccess $sessionAccess,
        EvaluateCmiCommand $commands,
    ): void {
        $work = CmiPairWork::query()->find($this->workId);
        if ($work === null || ! hash_equals((string) $work->claim_token, $this->claimToken)) {
            return;
        }
        if (in_array($work->state, [CmiPairWork::STATE_SUCCEEDED, CmiPairWork::STATE_FAILED, CmiPairWork::STATE_UNCERTAIN], true)) {
            return;
        }

        $expiredProcessing = $work->state === CmiPairWork::STATE_PROCESSING
            && ($work->claim_expires_at === null || $work->claim_expires_at->isPast());
        if ($work->state === CmiPairWork::STATE_QUEUED) {
            if (! $claims->begin($this->workId, $this->claimToken)) {
                return;
            }
            $work->refresh();
        } elseif ($work->state !== CmiPairWork::STATE_PROCESSING) {
            return;
        } elseif (! $expiredProcessing) {
            return;
        }

        $evaluationStarted = false;
        try {
            $receiptScope = $this->receiptScope($work);
            $pinnedContext = $receiptScope['pinned_context'];
            $draftRevisionIdentity = (string) $pinnedContext['source_revision_identity'];
            $contextDigest = (string) $pinnedContext['context_digest'];
            $commandKey = (string) $work->command_key;
            $receipt = $commands->receiptForReconciliation(
                $receiptScope['actor'],
                $receiptScope['attempt'],
                $receiptScope['program'],
                $draftRevisionIdentity,
                $commandKey,
            );
            if ($receipt !== null) {
                if ($this->captureMatchesPinnedContext($receipt['capture'], $pinnedContext)) {
                    $this->finishFromReceipt($claims, $receipt['result']);
                } else {
                    $claims->finish($this->workId, $this->claimToken, CmiPairWork::STATE_FAILED, 'receipt_context_mismatch');
                }

                return;
            }
            if ($expiredProcessing) {
                $claims->markUncertain($this->workId, $this->claimToken);

                return;
            }

            $scope = $this->executionScope($work, $sessionAccess);
            $actor = $scope['actor'];
            $attempt = $scope['attempt'];
            $program = $scope['program'];
            $session = $scope['session'];
            $assignment = $scope['assignment'];
            $pinnedContext = $scope['pinned_context'];
            try {
                $budget->assertEnabledAndCompatible();
            } catch (CmiPreparationUnavailable) {
                $claims->finish($this->workId, $this->claimToken, CmiPairWork::STATE_FAILED, 'preparation_budget_incompatible');

                return;
            }

            $freshExecutionGuard = function (array $freshCapture) use (
                $actor,
                $attempt,
                $program,
                $session,
                $assignment,
                $pinnedContext,
                $sessionAccess,
            ): void {
                if ($session !== null && $assignment !== null) {
                    $this->assertFreshMembership($actor, $attempt, $program, $session, $assignment, $pinnedContext, $sessionAccess);
                }
                if (! $this->captureMatchesPinnedContext($freshCapture, $pinnedContext)) {
                    throw new BenchmarkDraftConflict('cmi_pair_context_stale', 'The pinned student-course context changed before execution or commit.');
                }
            };

            $evaluationStarted = true;
            $result = $commands->handle(
                $actor,
                $attempt,
                $program,
                $draftRevisionIdentity,
                $commandKey,
                $contextDigest,
                ($pinnedContext['reviewed_new_attempt'] ?? false) === true,
                ['work_id' => (int) $work->getKey(), 'claim_token' => $this->claimToken],
                $freshExecutionGuard,
            );
            $this->finishFromReceipt($claims, $result);
        } catch (BenchmarkDraftConflict|ModelNotFoundException|ValidationException $exception) {
            $claims->finish($this->workId, $this->claimToken, CmiPairWork::STATE_FAILED, 'preparation_context_changed');
        } catch (AuthorizationException $exception) {
            if ($evaluationStarted || $expiredProcessing) {
                $claims->markUncertain($this->workId, $this->claimToken);
            } else {
                $claims->finish($this->workId, $this->claimToken, CmiPairWork::STATE_FAILED, 'authority_or_assignment_revoked');
            }
        } catch (Throwable $exception) {
            $claims->markUncertain($this->workId, $this->claimToken);
            throw $exception;
        }
    }

    public function failed(Throwable $exception): void
    {
        $claims = app(ClaimCmiPairWork::class);
        try {
            $work = CmiPairWork::query()->find($this->workId);
            if ($work === null || ! hash_equals((string) $work->claim_token, $this->claimToken)
                || in_array($work->state, [CmiPairWork::STATE_SUCCEEDED, CmiPairWork::STATE_FAILED, CmiPairWork::STATE_UNCERTAIN], true)) {
                return;
            }
            $scope = $this->receiptScope($work);
            $pinnedContext = $scope['pinned_context'];
            $receipt = app(EvaluateCmiCommand::class)->receiptForReconciliation(
                $scope['actor'],
                $scope['attempt'],
                $scope['program'],
                (string) $pinnedContext['source_revision_identity'],
                (string) $work->command_key,
            );
            if ($receipt !== null) {
                if ($this->captureMatchesPinnedContext($receipt['capture'], $pinnedContext)) {
                    $this->finishFromReceipt($claims, $receipt['result']);
                } else {
                    $claims->finish($this->workId, $this->claimToken, CmiPairWork::STATE_FAILED, 'receipt_context_mismatch');
                }

                return;
            }
        } catch (Throwable) {
            // The fallback below preserves an explicit uncertain state if reconciliation is unavailable.
        }

        $claims->markUncertain($this->workId, $this->claimToken);
    }

    /** @return array{actor:User,attempt:AdmissionAttempt,program:Program,pinned_context:array<string,mixed>} */
    private function receiptScope(CmiPairWork $work): array
    {
        $pinnedContext = is_array($work->pinned_context) ? $work->pinned_context : [];
        $contextDigest = $pinnedContext['context_digest'] ?? null;
        $sourceRevisionIdentity = $pinnedContext['source_revision_identity'] ?? null;
        $sessionId = $pinnedContext['session_id'] ?? null;
        $assignmentId = $pinnedContext['assignment_id'] ?? null;
        $hasSession = $sessionId !== null || $assignmentId !== null;
        $trigger = $pinnedContext['preparation_trigger'] ?? null;
        $publishedVersion = $pinnedContext['published_version'] ?? null;
        if (! is_string($contextDigest) || preg_match('/^[a-f0-9]{64}$/D', $contextDigest) !== 1
            || ! is_string($sourceRevisionIdentity) || ! Str::isUuid($sourceRevisionIdentity)
            || ! is_string($pinnedContext['context_sha256'] ?? null)
            || preg_match('/^[a-f0-9]{64}$/D', $pinnedContext['context_sha256']) !== 1
            || ! is_string($pinnedContext['evidence_sha256'] ?? null)
            || preg_match('/^[a-f0-9]{64}$/D', $pinnedContext['evidence_sha256']) !== 1
            || ! is_bool($pinnedContext['reviewed_new_attempt'] ?? null)
            || ($hasSession && (! is_int($sessionId) || $sessionId < 1 || ! is_int($assignmentId) || $assignmentId < 1))
            || ($trigger !== null && $trigger !== 'release_day_publish')
            || ($trigger === 'release_day_publish' && (! is_int($publishedVersion) || $publishedVersion < 1))
            || (int) $work->institution_id < 1
            || ! Str::isUuid((string) $work->command_key)
            || ! hash_equals((string) $work->context_identity, $contextDigest)
            || (int) ($work->consultation_session_id ?? 0) !== (int) ($sessionId ?? 0)
            || (int) ($work->consultation_assignment_id ?? 0) !== (int) ($assignmentId ?? 0)) {
            throw new BenchmarkDraftConflict('cmi_pair_claim_invalid', 'The durable CMI pair claim is incomplete or inconsistent.');
        }

        $actor = User::query()->findOrFail($work->actor_id);
        $attempt = AdmissionAttempt::query()->whereKey($work->admission_attempt_id)
            ->where('institution_id', $work->institution_id)->firstOrFail();
        $program = Program::query()->whereKey($work->program_id)
            ->where('institution_id', $work->institution_id)->firstOrFail();

        return ['actor' => $actor, 'attempt' => $attempt, 'program' => $program, 'pinned_context' => $pinnedContext];
    }

    /** @return array{actor:User,attempt:AdmissionAttempt,program:Program,session:?ConsultationSession,assignment:?ConsultationAssignment,pinned_context:array<string,mixed>} */
    private function executionScope(CmiPairWork $work, CmiPreparationSessionAccess $sessionAccess): array
    {
        $scope = $this->receiptScope($work);
        $pinnedContext = $scope['pinned_context'];
        $sessionId = $pinnedContext['session_id'] ?? null;
        $assignmentId = $pinnedContext['assignment_id'] ?? null;
        if ($sessionId === null && $assignmentId === null) {
            return [...$scope, 'session' => null, 'assignment' => null];
        }
        if (! is_int($sessionId) || ! is_int($assignmentId)
            || (int) ($work->consultation_session_id ?? 0) !== $sessionId
            || (int) ($work->consultation_assignment_id ?? 0) !== $assignmentId) {
            throw new BenchmarkDraftConflict('cmi_assignment_stale', 'The pinned Release Day session assignment was removed.');
        }
        $session = ConsultationSession::query()->findOrFail($sessionId);
        $sessionScope = $sessionAccess->authorize($scope['actor'], $session);
        $this->assertPublishedVersion($sessionScope['session'], $pinnedContext);
        if ((int) $sessionScope['cycle']->getKey() !== (int) $scope['attempt']->academic_cycle_id) {
            throw new BenchmarkDraftConflict('cmi_session_cycle_stale', 'The selected student and Release Day session no longer share the pinned active cycle.');
        }
        $assignment = $this->activeAssignment($assignmentId, $session, $scope['attempt']);
        if ($assignment === null) {
            throw new BenchmarkDraftConflict('cmi_assignment_stale', 'The selected student is no longer actively assigned to this Release Day session.');
        }

        return [...$scope, 'session' => $sessionScope['session'], 'assignment' => $assignment];
    }

    private function assertFreshMembership(
        User $actor,
        AdmissionAttempt $attempt,
        Program $program,
        ConsultationSession $session,
        ConsultationAssignment $assignment,
        array $pinnedContext,
        CmiPreparationSessionAccess $sessionAccess,
    ): void {
        $driver = DB::connection()->getDriverName();
        if (! in_array($driver, ['pgsql', 'sqlite'], true)) {
            throw new BenchmarkDraftConflict('cmi_pair_lock_protocol_unsupported', 'The current database cannot safely fence Release Day membership changes.');
        }
        try {
            $sessionQuery = ConsultationSession::query()->whereKey($session->getKey());
            $sessionQuery->lock($driver === 'pgsql' ? 'FOR SHARE NOWAIT' : true);
            $freshSession = $sessionQuery->first();
            if ($freshSession === null) {
                throw new BenchmarkDraftConflict('cmi_assignment_stale', 'The pinned Release Day session no longer exists.');
            }

            $sessionScope = $sessionAccess->authorize($actor, $freshSession);
            $freshSession = $sessionScope['session'];
            $this->assertPublishedVersion($freshSession, $pinnedContext);
            $assignmentQuery = ConsultationAssignment::query()
                ->active()
                ->whereKey($assignment->getKey())
                ->where('consultation_session_id', $freshSession->getKey())
                ->where('admission_attempt_id', $attempt->getKey());
            $assignmentQuery->lock($driver === 'pgsql' ? 'FOR SHARE NOWAIT' : true);
            $freshAssignment = $assignmentQuery->first();
        } catch (QueryException $exception) {
            if ((string) $exception->getCode() === '55P03') {
                throw new BenchmarkDraftConflict('cmi_membership_busy', 'Release Day membership is changing; the CMI result was not committed.');
            }
            throw $exception;
        }

        if ($freshAssignment === null
            || (int) $sessionScope['institution_id'] !== (int) $attempt->institution_id
            || (int) $sessionScope['cycle']->getKey() !== (int) $attempt->academic_cycle_id
            || (int) $program->institution_id !== (int) $attempt->institution_id) {
            throw new BenchmarkDraftConflict('cmi_assignment_stale', 'Current session membership or institutional scope changed before CMI execution or commit.');
        }
    }

    /** @param array<string,mixed> $pinnedContext */
    private function assertPublishedVersion(ConsultationSession $session, array $pinnedContext): void
    {
        if (($pinnedContext['preparation_trigger'] ?? null) === 'release_day_publish'
            && ($session->status !== ConsultationSession::STATUS_PUBLISHED
                || (int) $session->version !== (int) ($pinnedContext['published_version'] ?? 0))) {
            throw new BenchmarkDraftConflict('cmi_published_session_changed', 'The published Release Day session changed before CMI execution or commit.');
        }
    }

    private function activeAssignment(int $assignmentId, ConsultationSession $session, AdmissionAttempt $attempt): ?ConsultationAssignment
    {
        return ConsultationAssignment::query()->active()
            ->whereKey($assignmentId)
            ->where('consultation_session_id', $session->getKey())
            ->where('admission_attempt_id', $attempt->getKey())
            ->first();
    }

    /** @param array<string,mixed> $capture @param array<string,mixed> $pinnedContext */
    private function captureMatchesPinnedContext(array $capture, array $pinnedContext): bool
    {
        $statusDigest = $capture['status_digest'] ?? null;
        $source = $capture['source'] ?? null;
        $basis = $capture['basis'] ?? null;

        return is_string($statusDigest)
            && is_array($source)
            && is_array($basis)
            && hash_equals((string) ($pinnedContext['context_digest'] ?? ''), $statusDigest)
            && ($source['revision_identity'] ?? null) === ($pinnedContext['source_revision_identity'] ?? null)
            && ($basis['context_sha256'] ?? null) === ($pinnedContext['context_sha256'] ?? null)
            && ($basis['evidence_sha256'] ?? null) === ($pinnedContext['evidence_sha256'] ?? null)
            && ($basis['schema_identity'] ?? null) === ($pinnedContext['schema_identity'] ?? null)
            && CmiDefinition::IDENTITY === ($pinnedContext['schema_identity'] ?? null)
            && CmiDefinition::TARGET === ($pinnedContext['target_definition_identity'] ?? null)
            && CmiDefinition::PURPOSE === ($pinnedContext['processing_purpose'] ?? null);
    }

    /** @param array<string,mixed> $result */
    private function finishFromReceipt(ClaimCmiPairWork $claims, array $result): void
    {
        $command = is_array($result['command'] ?? null) ? $result['command'] : [];
        $state = match (true) {
            ($command['reason'] ?? null) === 'execution_outcome_unknown' => CmiPairWork::STATE_UNCERTAIN,
            ($command['status'] ?? null) === 'succeeded' => CmiPairWork::STATE_SUCCEEDED,
            ($command['status'] ?? null) === 'pending' => CmiPairWork::STATE_UNCERTAIN,
            default => CmiPairWork::STATE_FAILED,
        };
        $claims->finish($this->workId, $this->claimToken, $state, is_string($command['reason'] ?? null) ? $command['reason'] : null);
    }
}
