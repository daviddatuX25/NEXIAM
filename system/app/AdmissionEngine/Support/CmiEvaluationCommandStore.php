<?php

namespace App\AdmissionEngine\Support;

use App\Models\Admission\AdmissionAttempt;
use App\Models\Foundation\Operation;
use App\Models\Foundation\Program;
use App\Models\User;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use LogicException;

final readonly class CmiEvaluationCommandStore
{
    public const TYPE = 'cmi.evaluation';

    public function requestDigest(
        User $actor,
        AdmissionAttempt $attempt,
        Program $program,
        string $draftRevisionIdentity,
        string $idempotencyKey,
    ): string {
        return hash('sha256', json_encode([
            'actor_id' => (int) $actor->getKey(),
            'institution_id' => (int) $attempt->institution_id,
            'attempt_id' => (int) $attempt->getKey(),
            'program_id' => (int) $program->getKey(),
            'draft_revision_identity' => $draftRevisionIdentity,
            'idempotency_key' => strtolower($idempotencyKey),
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
    }

    public function operationKey(string $idempotencyKey): string
    {
        return self::TYPE.':'.hash('sha256', strtolower($idempotencyKey));
    }

    /**
     * Resolve a prior command without loading mutable evidence or draft sources.
     * The caller must already hold the fresh case/program/fixture authorization fence.
     *
     * @return array{kind:'replay',capture:array<string,mixed>,result:array<string,mixed>}|array{kind:'conflict'}|null
     */
    public function resolveExisting(
        User $actor,
        AdmissionAttempt $attempt,
        Program $program,
        string $draftRevisionIdentity,
        string $idempotencyKey,
        string $requestDigest,
    ): ?array {
        $operation = Operation::query()
            ->where('idempotency_key', $this->operationKey($idempotencyKey))
            ->lockForUpdate()
            ->first();

        if ($operation === null) {
            return null;
        }

        $payload = is_array($operation->payload) ? $operation->payload : [];
        $scope = $this->scope($actor, $attempt, $program, $draftRevisionIdentity, $idempotencyKey);
        if ($operation->type !== self::TYPE
            || ! hash_equals((string) ($payload['request_digest'] ?? ''), $requestDigest)
            || ($payload['scope'] ?? null) !== $scope) {
            $this->recordKeyConflict($operation, $requestDigest);

            return ['kind' => 'conflict'];
        }

        if ($this->isPending($operation) && $this->isExpired($payload)) {
            $this->expire($operation, $payload);
            $payload = is_array($operation->payload) ? $operation->payload : [];
        }

        $capture = $payload['capture'] ?? null;
        $result = $payload['result'] ?? null;
        if (! is_array($capture) || ! is_array($result)) {
            $this->expire($operation, $payload);
            $payload = is_array($operation->payload) ? $operation->payload : [];
            $capture = $payload['capture'] ?? null;
            $result = $payload['result'] ?? null;
        }

        if (! is_array($capture) || ! is_array($result)) {
            throw new LogicException('A CMI evaluation receipt has no recoverable captured result.');
        }

        return ['kind' => 'replay', 'capture' => $capture, 'result' => $result];
    }

    /** @param array<string,mixed> $capture @param array<string,mixed> $pendingResult */
    public function recordCapture(
        User $actor,
        AdmissionAttempt $attempt,
        Program $program,
        string $draftRevisionIdentity,
        string $idempotencyKey,
        string $requestDigest,
        array $capture,
        array $pendingResult,
        int $deadlineSeconds,
    ): void {
        $scope = $this->scope($actor, $attempt, $program, $draftRevisionIdentity, $idempotencyKey);
        $now = now();
        $sequence = (int) $this->caseCommands($actor, $attempt, $program)
            ->max(DB::raw($this->sequenceExpression())) + 1;
        Operation::query()->create([
            'idempotency_key' => $this->operationKey($idempotencyKey),
            'type' => self::TYPE,
            'status' => Operation::STATUS_PENDING,
            'attempts' => 1,
            'payload' => [
                'request_digest' => $requestDigest,
                'command_sequence' => $sequence,
                'scope' => $scope,
                'capture' => $capture,
                'result' => $pendingResult,
                'deadline_at' => $now->copy()->addSeconds(max(1, $deadlineSeconds))->toIso8601String(),
            ],
            'last_error' => null,
            'finished_at' => null,
        ]);
    }

    /** @param array<string,mixed> $result @return array<string,mixed> */
    public function complete(string $idempotencyKey, string $requestDigest, array $result): array
    {
        return $this->withinTransaction(function () use ($idempotencyKey, $requestDigest, $result): array {
            $operation = $this->lockOperation($idempotencyKey);
            $payload = is_array($operation->payload) ? $operation->payload : [];
            $this->assertReceiptMatches($operation, $payload, $requestDigest);

            if (! $this->isPending($operation)) {
                return $this->storedResult($operation, $payload);
            }
            if ($this->isExpired($payload)) {
                $this->expire($operation, $payload);

                return $this->storedResult($operation, (array) $operation->payload);
            }

            return $this->finish($operation, $payload, $result);
        });
    }

    /** @param array<string,mixed> $result @return array<string,mixed> */
    public function completeConflict(
        string $idempotencyKey,
        string $requestDigest,
        array $result,
        string $reason,
    ): array {
        return $this->withinTransaction(function () use ($idempotencyKey, $requestDigest, $result, $reason): array {
            $operation = $this->lockOperation($idempotencyKey);
            $payload = is_array($operation->payload) ? $operation->payload : [];
            $this->assertReceiptMatches($operation, $payload, $requestDigest);

            if (! $this->isPending($operation)) {
                return $this->storedResult($operation, $payload);
            }
            if ($this->isExpired($payload)) {
                $this->expire($operation, $payload);

                return $this->storedResult($operation, (array) $operation->payload);
            }

            $payload['conflict'] = ['reason' => $reason, 'recorded_at' => now()->toIso8601String()];

            return $this->finish($operation, $payload, $result, $reason);
        });
    }

    /** @return array<string,mixed> */
    public function read(
        User $actor,
        AdmissionAttempt $attempt,
        Program $program,
        string $idempotencyKey,
    ): array {
        return $this->withinTransaction(function () use ($actor, $attempt, $program, $idempotencyKey): array {
            $operation = Operation::query()
                ->where('idempotency_key', $this->operationKey($idempotencyKey))
                ->lockForUpdate()
                ->first();
            if ($operation === null) {
                throw (new ModelNotFoundException)->setModel(Operation::class);
            }

            $payload = is_array($operation->payload) ? $operation->payload : [];
            if ($operation->type !== self::TYPE || ! $this->scopeMatchesRecordedCase($payload, $actor, $attempt, $program)) {
                return $this->conflictResult($idempotencyKey, 'idempotency_key_conflict');
            }

            if ($this->isPending($operation) && $this->isExpired($payload)) {
                $this->expire($operation, $payload);
                $payload = is_array($operation->payload) ? $operation->payload : [];
            }

            return $this->storedResult($operation, $payload);
        });
    }

    /**
     * Read a command receipt for queue reconciliation without returning ownership metadata.
     *
     * @return array{capture:array<string,mixed>,result:array<string,mixed>}|null
     */
    public function receiptForCommand(
        User $actor,
        AdmissionAttempt $attempt,
        Program $program,
        string $draftRevisionIdentity,
        string $idempotencyKey,
        string $requestDigest,
    ): ?array {
        return $this->withinTransaction(function () use (
            $actor,
            $attempt,
            $program,
            $draftRevisionIdentity,
            $idempotencyKey,
            $requestDigest,
        ): ?array {
            $operation = Operation::query()
                ->where('idempotency_key', $this->operationKey($idempotencyKey))
                ->lockForUpdate()
                ->first();
            if ($operation === null) {
                return null;
            }

            $payload = is_array($operation->payload) ? $operation->payload : [];
            if ($operation->type !== self::TYPE
                || ! hash_equals((string) ($payload['request_digest'] ?? ''), $requestDigest)
                || ($payload['scope'] ?? null) !== $this->scope(
                    $actor,
                    $attempt,
                    $program,
                    $draftRevisionIdentity,
                    $idempotencyKey,
                )) {
                return null;
            }
            if ($this->isPending($operation) && $this->isExpired($payload)) {
                $this->expire($operation, $payload);
                $payload = is_array($operation->payload) ? $operation->payload : [];
            }

            $capture = $payload['capture'] ?? null;
            $result = $payload['result'] ?? null;
            if (! is_array($capture) || ! is_array($result)) {
                $this->expire($operation, $payload);
                $payload = is_array($operation->payload) ? $operation->payload : [];
                $capture = $payload['capture'] ?? null;
                $result = $payload['result'] ?? null;
            }
            if (! is_array($capture) || ! is_array($result)) {
                return null;
            }

            return ['capture' => $capture, 'result' => $result];
        });
    }

    /** @return array<string,mixed>|null */
    public function latest(User $actor, AdmissionAttempt $attempt, Program $program): ?array
    {
        return $this->withinTransaction(function () use ($actor, $attempt, $program): ?array {
            $operation = $this->caseCommands($actor, $attempt, $program)
                ->orderByRaw($this->sequenceExpression().' DESC')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();
            if ($operation === null) {
                return null;
            }

            $payload = is_array($operation->payload) ? $operation->payload : [];
            if ($this->isPending($operation) && $this->isExpired($payload)) {
                $this->expire($operation, $payload);
                $payload = is_array($operation->payload) ? $operation->payload : [];
            }

            return $this->storedResult($operation, $payload);
        });
    }

    /**
     * Read receipt evidence after the caller has freshly authorized the case and course.
     * The original actor ID is retained internally for integrity checks; receipt keys are never projected.
     *
     * @return list<array{status:string,actor_id:int,capture:array<string,mixed>,result:array<string,mixed>,created_at:?string,finished_at:?string}>
     */
    public function currentStatusCandidates(
        AdmissionAttempt $attempt,
        Program $program,
        ?string $contextDigest,
        ?string $manifestDigest = null,
    ): array {
        if ($contextDigest === null) {
            return [];
        }

        return $this->statusCommands($attempt, $program)
            ->where('status', Operation::STATUS_SUCCEEDED)
            ->where(function (Builder $query) use ($contextDigest, $manifestDigest): void {
                $query->where('payload->capture->status_digest', $contextDigest);
                if ($manifestDigest !== null) {
                    $query->orWhere('payload->capture->private->manifest_sha256', $manifestDigest);
                }
            })
            ->where('payload->result->command->status', 'succeeded')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get(['status', 'payload', 'created_at', 'finished_at'])
            ->map(fn (Operation $operation): ?array => $this->statusCandidate($operation))
            ->filter(static fn (?array $candidate): bool => $candidate !== null)
            ->values()
            ->all();
    }

    /** @return array{status:string,actor_id:int,capture:array<string,mixed>,result:array<string,mixed>,created_at:?string,finished_at:?string}|null */
    public function latestStatusCandidate(AdmissionAttempt $attempt, Program $program): ?array
    {
        return $this->withinTransaction(function () use ($attempt, $program): ?array {
            $operation = $this->statusCommands($attempt, $program)
                ->orderByRaw($this->sequenceExpression().' DESC')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first(['status', 'payload', 'created_at', 'finished_at']);
            if ($operation === null) {
                return null;
            }

            $payload = is_array($operation->payload) ? $operation->payload : [];
            if ($this->isPending($operation) && $this->isExpired($payload)) {
                $this->expire($operation, $payload);
            }

            return $this->statusCandidate($operation);
        });
    }

    public function successfulStatusCount(AdmissionAttempt $attempt, Program $program): int
    {
        return $this->statusCommands($attempt, $program)
            ->where('status', Operation::STATUS_SUCCEEDED)
            ->where('payload->result->command->status', 'succeeded')
            ->count();
    }

    /** @return Builder<Operation> */
    private function statusCommands(AdmissionAttempt $attempt, Program $program): Builder
    {
        return Operation::query()
            ->where('type', self::TYPE)
            ->where('payload->scope->institution_id', (int) $attempt->institution_id)
            ->where('payload->scope->attempt_id', (int) $attempt->getKey())
            ->where('payload->scope->program_id', (int) $program->getKey());
    }

    /** @return array{status:string,actor_id:int,capture:array<string,mixed>,result:array<string,mixed>,created_at:?string,finished_at:?string}|null */
    private function statusCandidate(Operation $operation): ?array
    {
        $payload = is_array($operation->payload) ? $operation->payload : [];
        $capture = $payload['capture'] ?? null;
        $recordedResult = $payload['result'] ?? null;
        if (! is_array($capture) || ! is_array($recordedResult)) {
            return null;
        }
        $command = is_array($recordedResult['command'] ?? null) ? $recordedResult['command'] : [];

        return [
            'status' => (string) $operation->status,
            'actor_id' => (int) ($payload['scope']['actor_id'] ?? 0),
            'capture' => $capture,
            'result' => [
                'model' => is_array($recordedResult['model'] ?? null) ? $recordedResult['model'] : [],
                'basis' => is_array($recordedResult['basis'] ?? null) ? $recordedResult['basis'] : null,
                'source' => is_array($recordedResult['source'] ?? null) ? $recordedResult['source'] : null,
                'command' => [
                    'status' => is_string($command['status'] ?? null) ? $command['status'] : null,
                    'reason' => is_string($command['reason'] ?? null) ? $command['reason'] : null,
                ],
            ],
            'created_at' => $operation->created_at?->toIso8601String(),
            'finished_at' => $operation->finished_at?->toIso8601String(),
        ];
    }

    /** @return Builder<Operation> */
    private function caseCommands(User $actor, AdmissionAttempt $attempt, Program $program): Builder
    {
        return Operation::query()->where('type', self::TYPE)
            ->where('payload->scope->actor_id', (int) $actor->getKey())
            ->where('payload->scope->institution_id', (int) $attempt->institution_id)
            ->where('payload->scope->attempt_id', (int) $attempt->getKey())
            ->where('payload->scope->program_id', (int) $program->getKey());
    }

    private function sequenceExpression(): string
    {
        return 'COALESCE(CAST('.DB::connection()->getQueryGrammar()->wrap('payload->command_sequence').' AS BIGINT), 0)';
    }

    /** @return array{actor_id:int,institution_id:int,attempt_id:int,program_id:int,requested_source_identity:string,idempotency_key_sha256:string} */
    private function scope(
        User $actor,
        AdmissionAttempt $attempt,
        Program $program,
        string $draftRevisionIdentity,
        string $idempotencyKey,
    ): array {
        return [
            'actor_id' => (int) $actor->getKey(),
            'institution_id' => (int) $attempt->institution_id,
            'attempt_id' => (int) $attempt->getKey(),
            'program_id' => (int) $program->getKey(),
            'requested_source_identity' => $draftRevisionIdentity,
            'idempotency_key_sha256' => hash('sha256', strtolower($idempotencyKey)),
        ];
    }

    /** @param array<string,mixed> $payload */
    private function scopeMatchesRecordedCase(array $payload, User $actor, AdmissionAttempt $attempt, Program $program): bool
    {
        $scope = $payload['scope'] ?? null;

        return is_array($scope)
            && (int) ($scope['actor_id'] ?? 0) === (int) $actor->getKey()
            && (int) ($scope['institution_id'] ?? 0) === (int) $attempt->institution_id
            && (int) ($scope['attempt_id'] ?? 0) === (int) $attempt->getKey()
            && (int) ($scope['program_id'] ?? 0) === (int) $program->getKey();
    }

    /** @param array<string,mixed> $payload */
    private function recordKeyConflict(Operation $operation, string $requestDigest): void
    {
        if ($operation->type !== self::TYPE) {
            return;
        }

        $payload = is_array($operation->payload) ? $operation->payload : [];
        $payload['last_conflict'] = [
            'reason' => 'idempotency_key_conflict',
            'request_digest_sha256' => hash('sha256', $requestDigest),
            'recorded_at' => now()->toIso8601String(),
        ];
        $operation->forceFill(['payload' => $payload])->save();
    }

    private function lockOperation(string $idempotencyKey): Operation
    {
        $operation = Operation::query()
            ->where('idempotency_key', $this->operationKey($idempotencyKey))
            ->lockForUpdate()
            ->first();
        if ($operation === null) {
            throw (new ModelNotFoundException)->setModel(Operation::class);
        }

        return $operation;
    }

    /** @param array<string,mixed> $payload */
    private function assertReceiptMatches(Operation $operation, array $payload, string $requestDigest): void
    {
        if ($operation->type !== self::TYPE
            || ! hash_equals((string) ($payload['request_digest'] ?? ''), $requestDigest)) {
            throw new LogicException('The CMI evaluation operation receipt does not match its captured command.');
        }
    }

    /** @param array<string,mixed> $payload */
    private function isExpired(array $payload): bool
    {
        $deadline = $payload['deadline_at'] ?? null;
        if (! is_string($deadline) || $deadline === '') {
            return true;
        }

        try {
            return CarbonImmutable::parse($deadline)->lessThanOrEqualTo(now());
        } catch (\Throwable) {
            return true;
        }
    }

    private function isPending(Operation $operation): bool
    {
        return in_array($operation->status, [Operation::STATUS_PENDING, Operation::STATUS_PROCESSING], true);
    }

    /** @param array<string,mixed> $payload */
    private function expire(Operation $operation, array $payload): void
    {
        $result = $payload['result'] ?? null;
        if (! is_array($result)) {
            $result = $payload['pending_result'] ?? null;
        }
        if (! is_array($result)) {
            $result = [];
        }
        $result['command'] = array_merge(is_array($result['command'] ?? null) ? $result['command'] : [], [
            'status' => 'unavailable',
            'reason' => 'execution_outcome_unknown',
        ]);
        $result['model'] = array_merge(is_array($result['model'] ?? null) ? $result['model'] : [], [
            'status' => 'unavailable',
            'index' => null,
            'reason' => 'execution_outcome_unknown',
            'provenance' => null,
            'prediction_origin' => 'not_executed',
        ]);
        unset($payload['pending_result']);
        $payload['result'] = $result;
        $operation->forceFill([
            'status' => Operation::STATUS_FAILED,
            'payload' => $payload,
            'last_error' => 'execution_outcome_unknown',
            'finished_at' => now(),
        ])->save();
    }

    /** @param array<string,mixed> $payload @param array<string,mixed> $result @return array<string,mixed> */
    private function finish(Operation $operation, array $payload, array $result, ?string $lastError = null): array
    {
        $status = $result['command']['status'] ?? null;
        $operationStatus = $status === 'succeeded' ? Operation::STATUS_SUCCEEDED : Operation::STATUS_FAILED;
        unset($payload['pending_result']);
        $payload['result'] = $result;
        $operation->forceFill([
            'status' => $operationStatus,
            'payload' => $payload,
            'last_error' => $lastError,
            'finished_at' => now(),
        ])->save();

        return $this->storedResult($operation, (array) $operation->payload);
    }

    /** @param array<string,mixed> $payload @return array<string,mixed> */
    private function storedResult(Operation $operation, array $payload): array
    {
        $result = $payload['result'] ?? $payload['pending_result'] ?? null;
        if (is_array($result)) {
            return $result;
        }

        $this->expire($operation, $payload);

        return (array) (((array) $operation->payload)['result'] ?? []);
    }

    /** @return array<string,mixed> */
    private function conflictResult(string $idempotencyKey, string $reason): array
    {
        return [
            'version' => 'cmi-support-v1',
            'practice_data' => false,
            'program' => null,
            'source' => null,
            'comparisons' => [],
            'model' => [
                'status' => 'unavailable',
                'index' => null,
                'reason' => $reason,
                'provenance' => null,
                'context_digest' => null,
                'prediction_origin' => 'not_executed',
            ],
            'command' => ['idempotency_key' => strtolower($idempotencyKey), 'status' => 'conflicted', 'reason' => $reason],
        ];
    }

    /** @template T @param Closure():T $callback @return T */
    private function withinTransaction(Closure $callback): mixed
    {
        return DB::transactionLevel() > 0 ? $callback() : DB::transaction($callback, attempts: 3);
    }
}
