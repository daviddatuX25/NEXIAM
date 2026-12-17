<?php

namespace App\AdmissionEngine\Actions;

use App\AdmissionEngine\Contracts\RegressionPredictor;
use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Exceptions\TabFmRegressionOutcomeUnknown;
use App\AdmissionEngine\Exceptions\TabFmRegressionUnavailable;
use App\AdmissionEngine\Queries\CmiCourseStatusProjection;
use App\AdmissionEngine\Support\CmiContextBuilder;
use App\AdmissionEngine\Support\CmiDefinition;
use App\AdmissionEngine\Support\CmiEvaluationCommandStore;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\CmiPairWork;
use App\Models\Foundation\Program;
use App\Models\User;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;
use Throwable;

final readonly class EvaluateCmiCommand
{
    public function __construct(
        private CmiContextBuilder $context,
        private RegressionPredictor $regression,
        private CmiEvaluationCommandStore $commands,
        private CmiCourseStatusProjection $courseStatuses,
        private ClaimCmiPairWork $pairClaims,
    ) {}

    /**
     * @param  array{work_id:int,claim_token:string}|null  $pairWorkClaim
     * @param  Closure(array<string,mixed>):void|null  $freshExecutionGuard
     * @return array<string,mixed>
     */
    public function handle(
        User $actor,
        AdmissionAttempt $attempt,
        Program $program,
        string $draftRevisionIdentity,
        string $idempotencyKey,
        ?string $expectedContextDigest = null,
        bool $reviewedNewAttempt = false,
        ?array $pairWorkClaim = null,
        ?Closure $freshExecutionGuard = null,
    ): array {
        $this->validateRequest($draftRevisionIdentity, $idempotencyKey);
        if ($expectedContextDigest !== null && preg_match('/^[a-f0-9]{64}$/D', $expectedContextDigest) !== 1) {
            throw ValidationException::withMessages(['context_digest' => 'A current CMI context digest is required.']);
        }
        if ($pairWorkClaim !== null
            && (! is_int($pairWorkClaim['work_id'] ?? null)
                || ! is_string($pairWorkClaim['claim_token'] ?? null)
                || ! Str::isUuid($pairWorkClaim['claim_token']))) {
            throw ValidationException::withMessages(['pair_work_claim' => 'The CMI pair claim is malformed.']);
        }
        $idempotencyKey = strtolower($idempotencyKey);
        $requestDigest = $this->commands->requestDigest($actor, $attempt, $program, $draftRevisionIdentity, $idempotencyKey);
        $ownsExecution = false;
        $ownedPairWork = null;

        try {
            $capture = $this->context->capture(
                $actor,
                $attempt,
                $program,
                null,
                function () use ($actor, $attempt, $program, $draftRevisionIdentity, $idempotencyKey, $requestDigest, $expectedContextDigest): ?array {
                    $resolved = $this->commands->resolveExisting(
                        $actor,
                        $attempt,
                        $program,
                        $draftRevisionIdentity,
                        $idempotencyKey,
                        $requestDigest,
                    );
                    if ($resolved === null) {
                        return null;
                    }
                    if (($resolved['kind'] ?? null) === 'replay' && $expectedContextDigest !== null) {
                        $resolvedCapture = is_array($resolved['capture'] ?? null) ? $resolved['capture'] : [];
                        $resolvedPrivate = is_array($resolvedCapture['private'] ?? null) ? $resolvedCapture['private'] : [];
                        if (! is_string($resolvedCapture['status_digest'] ?? null)
                            || ! is_string($resolvedPrivate['status_context_digest'] ?? null)
                            || ! hash_equals($expectedContextDigest, $resolvedCapture['status_digest'])
                            || ! hash_equals($expectedContextDigest, $resolvedPrivate['status_context_digest'])) {
                            throw new BenchmarkDraftConflict('synthetic_context_changed', 'The saved command belongs to a different CMI context. Refresh the comparison and review it again.');
                        }
                    }

                    return [
                        '_cmi_command_replay' => true,
                        'result' => $resolved['result'] ?? $this->requestConflict($program, $draftRevisionIdentity, $idempotencyKey),
                    ];
                },
                function (array $freshCapture) use (
                    $actor,
                    $attempt,
                    $program,
                    $draftRevisionIdentity,
                    $idempotencyKey,
                    $requestDigest,
                    $expectedContextDigest,
                    $reviewedNewAttempt,
                    $pairWorkClaim,
                    $freshExecutionGuard,
                    &$ownsExecution,
                    &$ownedPairWork,
                ): array {
                    if (($freshCapture['source']['revision_identity'] ?? null) !== $draftRevisionIdentity) {
                        throw new BenchmarkDraftConflict('synthetic_source_changed', 'The active published course revision changed. Refresh the comparison before evaluating.');
                    }
                    $statusDigest = (string) ($freshCapture['status_digest'] ?? '');
                    if ($statusDigest === ''
                        || ($expectedContextDigest !== null && ! hash_equals($expectedContextDigest, $statusDigest))) {
                        throw new BenchmarkDraftConflict('synthetic_context_changed', 'The selected CMI context changed. Refresh the comparison and review it again.');
                    }

                    if ($pairWorkClaim !== null) {
                        $this->pairClaims->assertStarted(
                            $actor,
                            $attempt,
                            $program,
                            $statusDigest,
                            $idempotencyKey,
                            $pairWorkClaim['work_id'],
                            $pairWorkClaim['claim_token'],
                        );
                        $ownedPairWork = $pairWorkClaim;
                    }
                    $freshExecutionGuard?->__invoke($freshCapture);

                    $course = $this->courseStatuses->projectCapture($actor, $attempt, $program, $freshCapture);
                    if (! is_string($course['context_digest'] ?? null)
                        || ! hash_equals($statusDigest, $course['context_digest'])) {
                        throw new BenchmarkDraftConflict('synthetic_context_changed', 'The selected CMI context changed during capture.');
                    }
                    if (($course['current_result'] ?? null) !== null) {
                        return [
                            '_cmi_current_result' => true,
                            'result' => $this->currentResult($freshCapture, $course, $idempotencyKey),
                        ];
                    }

                    if ($pairWorkClaim === null) {
                        $isUncertain = ($course['latest_attempt']['state'] ?? null) === 'uncertain';
                        if ($isUncertain && ! $reviewedNewAttempt) {
                            throw new BenchmarkDraftConflict('cmi_review_required', 'This pair has an uncertain execution. Its original actor must explicitly review a new attempt.');
                        }
                        if ($reviewedNewAttempt && ! $isUncertain) {
                            throw new BenchmarkDraftConflict('cmi_reviewed_attempt_stale', 'The selected pair is no longer uncertain. Review its current state before preparing again.');
                        }
                        if ($reviewedNewAttempt && ($course['review_retry_allowed'] ?? false) !== true) {
                            throw new AuthorizationException('Only the original execution actor may start this reviewed new attempt.');
                        }

                        $claim = $this->pairClaims->claim(
                            $actor,
                            $attempt,
                            $program,
                            $statusDigest,
                            $this->pinnedContext($freshCapture, $statusDigest),
                            $idempotencyKey,
                            reviewedNewAttempt: $reviewedNewAttempt,
                        );
                        if (in_array($claim['reason'], ['original_actor_required', 'reviewed_attempt_required'], true)) {
                            throw new AuthorizationException('Only the original execution actor may start this reviewed new attempt.');
                        }
                        if (in_array($claim['reason'], [
                            'reviewed_attempt_not_uncertain',
                            'new_command_key_required',
                            'new_review_required',
                        ], true)) {
                            throw new BenchmarkDraftConflict('cmi_review_required', 'Review this uncertain pair again to start a distinct attempt.');
                        }
                        if (! $claim['owner']) {
                            return [
                                '_cmi_pair_joined' => true,
                                'result' => $this->joinedResult($freshCapture, $course, $claim['state'], $claim['reason'], $idempotencyKey),
                            ];
                        }
                        if (! $this->pairClaims->begin($claim['work_id'], $claim['claim_token'])) {
                            return [
                                '_cmi_pair_joined' => true,
                                'result' => $this->joinedResult($freshCapture, $course, $claim['state'], 'pair_claim_active', $idempotencyKey),
                            ];
                        }
                        $ownedPairWork = ['work_id' => $claim['work_id'], 'claim_token' => $claim['claim_token']];
                    }

                    $this->commands->recordCapture(
                        $actor,
                        $attempt,
                        $program,
                        $draftRevisionIdentity,
                        $idempotencyKey,
                        $requestDigest,
                        $freshCapture,
                        $this->pendingResult($freshCapture, $idempotencyKey),
                        $this->commandDeadlineSeconds(),
                    );
                    $ownsExecution = true;

                    return $freshCapture;
                },
            );
        } catch (QueryException $exception) {
            $resolved = $this->context->authorizeRecordedAccess(
                $actor,
                $attempt,
                $program,
                fn (): ?array => $this->commands->resolveExisting(
                    $actor,
                    $attempt,
                    $program,
                    $draftRevisionIdentity,
                    $idempotencyKey,
                    $requestDigest,
                ),
            );
            if (! is_array($resolved)) {
                throw $exception;
            }

            return $resolved['result'] ?? $this->requestConflict($program, $draftRevisionIdentity, $idempotencyKey);
        }

        if (($capture['_cmi_command_replay'] ?? false) === true) {
            $result = $capture['result'] ?? null;

            return is_array($result) ? $result : $this->requestConflict($program, $draftRevisionIdentity, $idempotencyKey);
        }
        if (($capture['_cmi_current_result'] ?? false) === true) {
            $result = $capture['result'] ?? [];
            if (is_array($ownedPairWork)) {
                $this->pairClaims->finish(
                    $ownedPairWork['work_id'],
                    $ownedPairWork['claim_token'],
                    CmiPairWork::STATE_SUCCEEDED,
                );
            }

            return is_array($result) ? $result : $this->requestConflict($program, $draftRevisionIdentity, $idempotencyKey);
        }
        if (($capture['_cmi_pair_joined'] ?? false) === true) {
            $result = $capture['result'] ?? [];

            return is_array($result) ? $result : $this->requestConflict($program, $draftRevisionIdentity, $idempotencyKey);
        }
        if (! $ownsExecution) {
            throw new LogicException('The CMI capture did not resolve or claim its durable command.');
        }

        $result = $this->evaluateCapturedContext($capture, $idempotencyKey);
        $committed = null;

        try {
            $this->context->recheck(
                $actor,
                $attempt,
                $program,
                $capture,
                function () use ($idempotencyKey, $requestDigest, $result, $freshExecutionGuard, $capture, &$committed): void {
                    $freshExecutionGuard?->__invoke($capture);
                    $committed = $this->commands->complete($idempotencyKey, $requestDigest, $result);
                },
            );
        } catch (BenchmarkDraftConflict $conflict) {
            $reason = $this->safeReason($conflict->conflictCode, 'evaluation_context_changed');
            $conflicted = ($result['command']['reason'] ?? null) === 'execution_outcome_unknown'
                ? array_replace($result, ['comparisons' => []])
                : $this->conflictFromCapture($capture, $idempotencyKey, $reason);
            $committed = $this->context->authorizeRecordedAccess(
                $actor,
                $attempt,
                $program,
                fn (): array => $this->commands->completeConflict($idempotencyKey, $requestDigest, $conflicted, $reason),
            );
        }

        if (! is_array($committed)) {
            throw new LogicException('The CMI command result was not committed by the fresh authorization fence.');
        }
        if (is_array($ownedPairWork)) {
            $commandReason = $committed['command']['reason'] ?? null;
            $workState = $commandReason === 'execution_outcome_unknown'
                ? CmiPairWork::STATE_UNCERTAIN
                : (($committed['command']['status'] ?? null) === 'succeeded'
                    ? CmiPairWork::STATE_SUCCEEDED
                    : CmiPairWork::STATE_FAILED);
            $this->pairClaims->finish(
                $ownedPairWork['work_id'],
                $ownedPairWork['claim_token'],
                $workState,
                is_string($commandReason) ? $commandReason : null,
            );
        }

        return $committed;
    }

    /** @return array<string,mixed> */
    public function read(User $actor, AdmissionAttempt $attempt, Program $program, string $idempotencyKey): array
    {
        $this->validateKey($idempotencyKey);

        return $this->context->authorizeRecordedRead(
            $actor,
            $attempt,
            $program,
            fn (): array => $this->commands->read($actor, $attempt, $program, strtolower($idempotencyKey)),
        );
    }

    /**
     * Read an exact actor-owned command receipt for post-commit queue reconciliation.
     *
     * @return array{capture:array<string,mixed>,result:array<string,mixed>}|null
     */
    public function receiptForReconciliation(
        User $actor,
        AdmissionAttempt $attempt,
        Program $program,
        string $draftRevisionIdentity,
        string $idempotencyKey,
    ): ?array {
        $this->validateRequest($draftRevisionIdentity, $idempotencyKey);
        $idempotencyKey = strtolower($idempotencyKey);
        $requestDigest = $this->commands->requestDigest($actor, $attempt, $program, $draftRevisionIdentity, $idempotencyKey);

        return $this->context->authorizeRecordedRead(
            $actor,
            $attempt,
            $program,
            fn (): ?array => $this->commands->receiptForCommand(
                $actor,
                $attempt,
                $program,
                $draftRevisionIdentity,
                $idempotencyKey,
                $requestDigest,
            ),
        );
    }

    /** @return array<string,mixed>|null */
    public function latest(User $actor, AdmissionAttempt $attempt, Program $program): ?array
    {
        return $this->context->authorizeRecordedRead(
            $actor,
            $attempt,
            $program,
            fn (): ?array => $this->commands->latest($actor, $attempt, $program),
        );
    }

    /** @param array<string,mixed> $capture @return array<string,mixed> */
    private function evaluateCapturedContext(array $capture, string $idempotencyKey): array
    {
        if (($capture['model_ready'] ?? false) !== true || ! is_array($capture['envelope'] ?? null)) {
            $reason = $this->safeReason((string) ($capture['model_unavailable_reason'] ?? ''), 'synthetic_context_incomplete');

            return $this->resultFromCapture($capture, $idempotencyKey, 'unavailable', 'unavailable', null, $reason, null, 'not_executed');
        }

        try {
            $prediction = $this->regression->predict($capture['envelope']);
        } catch (TabFmRegressionOutcomeUnknown) {
            return $this->unknownOutcomeResult($capture, $idempotencyKey);
        } catch (TabFmRegressionUnavailable $unavailable) {
            $reason = $this->safeReason($unavailable->reason, 'model_unavailable');

            return $this->resultFromCapture($capture, $idempotencyKey, 'unavailable', 'unavailable', null, $reason, null, 'not_executed');
        } catch (Throwable) {
            return $this->unknownOutcomeResult($capture, $idempotencyKey);
        }

        $origin = match ($prediction->inferenceBackend) {
            'tabpfn_pytorch_regression' => 'genuine_tabpfn',
            'test_adapter_not_tabpfn' => 'test_adapter',
            default => null,
        };
        if ($origin === null) {
            return $this->resultFromCapture(
                $capture,
                $idempotencyKey,
                'unavailable',
                'unavailable',
                null,
                'prediction_backend_unrecognized',
                null,
                'not_executed',
            );
        }

        $raw = $prediction->rawPredictions[0] ?? null;
        if ((! is_int($raw) && ! is_float($raw)) || ! is_finite((float) $raw)) {
            return $this->resultFromCapture(
                $capture,
                $idempotencyKey,
                'unavailable',
                'unavailable',
                null,
                'model_prediction_not_numeric',
                null,
                $origin,
            );
        }

        $raw = (float) $raw;
        if ($raw < 0.0 || $raw > 1.0) {
            return $this->resultFromCapture(
                $capture,
                $idempotencyKey,
                'unavailable',
                'unavailable',
                null,
                'prediction_out_of_range',
                null,
                $origin,
            );
        }

        $index = $raw * 100.0;

        return $this->resultFromCapture(
            $capture,
            $idempotencyKey,
            'succeeded',
            'available',
            $index,
            null,
            $prediction->modelProvenance,
            $origin,
        );

    }

    /** @param array<string,mixed> $capture @return array<string,mixed> */
    private function unknownOutcomeResult(array $capture, string $idempotencyKey): array
    {
        return $this->resultFromCapture(
            $capture,
            $idempotencyKey,
            'unavailable',
            'unavailable',
            null,
            'execution_outcome_unknown',
            null,
            'unknown',
        );
    }

    /** @param array<string,mixed> $capture @return array<string,mixed> */
    private function pendingResult(array $capture, string $idempotencyKey): array
    {
        return $this->resultFromCapture($capture, $idempotencyKey, 'pending', 'pending', null, null, null, 'not_executed');
    }

    /** @param array<string,mixed> $capture @return array<string,mixed> */
    private function conflictFromCapture(array $capture, string $idempotencyKey, string $reason): array
    {
        return $this->resultFromCapture(
            $capture,
            $idempotencyKey,
            'conflicted',
            'unavailable',
            null,
            $reason,
            null,
            'not_executed',
            includeComparisons: false,
        );
    }

    /** @param array<string,mixed> $capture @return array<string,mixed> */
    private function pinnedContext(array $capture, string $statusDigest): array
    {
        return [
            'context_digest' => $statusDigest,
            'source_revision_identity' => $capture['source']['revision_identity'] ?? null,
            'context_sha256' => $capture['basis']['context_sha256'] ?? null,
            'evidence_sha256' => $capture['basis']['evidence_sha256'] ?? null,
            'schema_identity' => CmiDefinition::IDENTITY,
            'target_definition_identity' => CmiDefinition::TARGET,
            'processing_purpose' => CmiDefinition::PURPOSE,
        ];
    }

    /** @param array<string,mixed> $capture @param array<string,mixed> $course @return array<string,mixed> */
    private function currentResult(array $capture, array $course, string $idempotencyKey): array
    {
        $practiceData = ($capture['practice_data'] ?? false) === true;
        $result = [
            'version' => 'cmi-support-v1',
            'practice_data' => $practiceData,
            'program' => $capture['program'] ?? null,
            'source' => $capture['source'] ?? null,
            'basis' => $capture['basis'] ?? null,
            'comparisons' => $capture['comparisons'] ?? [],
            'model' => $course['_current_model'] ?? [
                'status' => 'available',
                'index' => $course['current_result']['index'] ?? null,
                'reason' => null,
                'provenance' => null,
                'prediction_origin' => 'genuine_tabpfn',
                'context_digest' => $course['context_digest'] ?? null,
            ],
            'command' => [
                'idempotency_key' => $idempotencyKey,
                'status' => 'succeeded',
                'applicability' => 'current',
                'historical' => false,
            ],
            'current_result' => $course['current_result'] ?? null,
            'result_state' => 'current',
            'latest_attempt' => $course['latest_attempt'] ?? null,
            'execution' => $course['execution'] ?? $capture['execution'] ?? ['allowed' => false, 'reason' => null],
        ];
        if ($practiceData) {
            $result['practice_data_label'] = 'Fictional student data';
        }

        return $result;
    }

    /** @param array<string,mixed> $capture @param array<string,mixed> $course @return array<string,mixed> */
    private function joinedResult(array $capture, array $course, string $claimState, ?string $reason, string $idempotencyKey): array
    {
        $uncertain = $claimState === CmiPairWork::STATE_UNCERTAIN
            || ($course['result_state'] ?? null) === 'uncertain';
        $practiceData = ($capture['practice_data'] ?? false) === true;
        $result = [
            'version' => 'cmi-support-v1',
            'practice_data' => $practiceData,
            'program' => $capture['program'] ?? null,
            'source' => $capture['source'] ?? null,
            'basis' => $capture['basis'] ?? null,
            'comparisons' => $capture['comparisons'] ?? [],
            'model' => [
                'status' => $uncertain ? 'unavailable' : 'pending',
                'index' => null,
                'reason' => $reason,
                'provenance' => null,
                'prediction_origin' => 'not_executed',
                'context_digest' => null,
            ],
            'command' => [
                'status' => $uncertain ? 'unavailable' : 'pending',
                'reason' => $reason,
                ...($uncertain ? [] : ['idempotency_key' => $idempotencyKey, 'shared_claim' => true]),
            ],
            'current_result' => null,
            'result_state' => $uncertain ? 'uncertain' : 'pending',
            'latest_attempt' => $course['latest_attempt'] ?? null,
            'execution' => $capture['execution'] ?? ['allowed' => false, 'reason' => $reason],
        ];
        if ($practiceData) {
            $result['practice_data_label'] = 'Fictional student data';
        }

        return $result;
    }

    private function resultFromCapture(
        array $capture,
        string $idempotencyKey,
        string $commandStatus,
        string $modelStatus,
        ?float $index,
        ?string $reason,
        ?array $provenance,
        string $predictionOrigin,
        bool $includeComparisons = true,
    ): array {
        $command = ['idempotency_key' => $idempotencyKey, 'status' => $commandStatus];
        if ($reason !== null) {
            $command['reason'] = $reason;
        }
        $practiceData = ($capture['practice_data'] ?? false) === true;
        $result = [
            'version' => 'cmi-support-v1',
            'practice_data' => $practiceData,
            'program' => is_array($capture['program'] ?? null) ? $capture['program'] : null,
            'source' => is_array($capture['source'] ?? null) ? $capture['source'] : null,
            'basis' => is_array($capture['basis'] ?? null) ? $capture['basis'] : null,
            'comparisons' => $includeComparisons && is_array($capture['comparisons'] ?? null) ? $capture['comparisons'] : [],
            'model' => [
                'status' => $modelStatus,
                'index' => $index,
                'reason' => $reason,
                'provenance' => $provenance,
                'context_digest' => is_string($capture['digest'] ?? null) ? $capture['digest'] : null,
                'prediction_origin' => $predictionOrigin,
            ],
            'command' => $command,
        ];
        if ($practiceData) {
            $result['practice_data_label'] = 'Fictional student data';
        }

        return $result;
    }

    /** @return array<string,mixed> */
    private function requestConflict(Program $program, string $draftRevisionIdentity, string $idempotencyKey): array
    {
        return [
            'version' => 'cmi-support-v1',
            'practice_data' => false,
            'program' => ['id' => (int) $program->getKey(), 'code' => (string) $program->code, 'name' => (string) $program->name],
            'source' => ['revision_identity' => $draftRevisionIdentity],
            'comparisons' => [],
            'model' => [
                'status' => 'unavailable', 'index' => null, 'reason' => 'idempotency_key_conflict',
                'provenance' => null, 'context_digest' => null, 'prediction_origin' => 'not_executed',
            ],
            'command' => ['idempotency_key' => $idempotencyKey, 'status' => 'conflicted', 'reason' => 'idempotency_key_conflict'],
        ];
    }

    private function validateRequest(string $draftRevisionIdentity, string $idempotencyKey): void
    {
        if (trim($draftRevisionIdentity) === '') {
            throw ValidationException::withMessages(['draft_revision_identity' => 'A saved course draft revision is required.']);
        }
        $this->validateKey($idempotencyKey);
    }

    private function validateKey(string $idempotencyKey): void
    {
        if (! Str::isUuid($idempotencyKey)) {
            throw ValidationException::withMessages(['idempotency_key' => 'A UUID idempotency key is required.']);
        }
    }

    private function commandDeadlineSeconds(): int
    {
        return max(1, (int) config('admission_engine.tabfm_regression.command_deadline_seconds', 60));
    }

    private function safeReason(string $reason, string $fallback): string
    {
        return preg_match('/^[a-z0-9][a-z0-9_.-]{0,95}$/D', $reason) === 1 ? $reason : $fallback;
    }
}
