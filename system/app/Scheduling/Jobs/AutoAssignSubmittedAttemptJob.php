<?php

declare(strict_types=1);

namespace App\Scheduling\Jobs;

use App\Models\Admission\AdmissionAttempt;
use App\Models\Foundation\Operation;
use App\Scheduling\Actions\AutoAssignEligibleAttempt;
use App\Scheduling\AssignmentInvariant;
use Illuminate\Bus\UniqueLock;
use Illuminate\Container\Container;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Durable post-submission exam auto-assignment backed by a persisted Operation outbox row.
 */
final class AutoAssignSubmittedAttemptJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public const OPERATION_TYPE = 'scheduling.exam.post_submission_auto_assign';

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [5, 30, 60];

    public int $uniqueFor = 300;

    public function __construct(
        public readonly int $attemptId,
        public readonly ?string $operationId = null,
    ) {}

    public static function idempotencyKey(int $attemptId): string
    {
        return "exam.post_submit_auto_assign:{$attemptId}";
    }

    public static function enqueuePendingForOperation(Operation $operation, bool $releaseStaleUniqueLock = false): void
    {
        $attemptId = (int) ($operation->payload['admission_attempt_id'] ?? 0);
        if ($attemptId < 1 || $operation->status === Operation::STATUS_SUCCEEDED) {
            return;
        }

        $job = new self($attemptId, (string) $operation->id);
        $uniqueLock = new UniqueLock(Container::getInstance()->make(Cache::class));

        if ($releaseStaleUniqueLock) {
            $uniqueLock->release($job);
        }

        try {
            dispatch($job);
        } catch (Throwable $exception) {
            $uniqueLock->release($job);
            throw $exception;
        }
    }

    public function uniqueId(): string
    {
        return 'auto-assign-exam-attempt:'.$this->attemptId;
    }

    public function handle(AutoAssignEligibleAttempt $autoAssign): void
    {
        $operation = $this->resolveOperation();
        if ($operation !== null && $operation->status === Operation::STATUS_SUCCEEDED) {
            return;
        }

        if ($operation !== null) {
            $operation->forceFill([
                'status' => Operation::STATUS_PROCESSING,
                'attempts' => (int) $operation->attempts + 1,
                'last_error' => null,
            ])->save();
        }

        try {
            $attempt = AdmissionAttempt::query()
                ->with('applicationWindow')
                ->find($this->attemptId);

            if ($attempt === null
                || $attempt->status !== AdmissionAttempt::STATUS_PENDING
                || $attempt->requiresAcceptanceForExamScheduling()) {
                if ($operation !== null) {
                    $operation->forceFill([
                        'status' => Operation::STATUS_SUCCEEDED,
                        'finished_at' => now(),
                        'last_error' => null,
                        'payload' => [
                            ...($operation->payload ?? []),
                            'outcome' => 'ineligible',
                        ],
                    ])->save();
                }

                return;
            }

            $outcome = $autoAssign->handle(
                AssignmentInvariant::DOMAIN_EXAM,
                $attempt,
                'automation:post-submission-exam-auto-assign',
            );

            if ($operation !== null) {
                $operation->forceFill([
                    'status' => Operation::STATUS_SUCCEEDED,
                    'finished_at' => now(),
                    'last_error' => null,
                    'payload' => [
                        ...($operation->payload ?? []),
                        'outcome' => ($outcome['assigned'] ?? false) ? 'assigned' : ($outcome['reason'] ?? 'skipped'),
                        'assignment_id' => $outcome['assignment']?->id,
                        'exam_session_id' => $outcome['session']?->id,
                    ],
                ])->save();
            }
        } catch (Throwable $exception) {
            if ($operation !== null) {
                $operation->forceFill([
                    'status' => Operation::STATUS_PENDING,
                    'last_error' => mb_substr($exception->getMessage(), 0, 1000),
                ])->save();
            }

            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        $operation = $this->resolveOperation();
        if ($operation !== null && $operation->status !== Operation::STATUS_SUCCEEDED) {
            $operation->forceFill([
                'status' => Operation::STATUS_FAILED,
                'last_error' => $exception !== null ? mb_substr($exception->getMessage(), 0, 1000) : $operation->last_error,
            ])->save();
        }

        Log::error('Post-submission automatic exam assignment failed after retries.', [
            'attempt_id' => $this->attemptId,
            'operation_id' => $operation?->id ?? $this->operationId,
            'error' => $exception?->getMessage(),
        ]);
    }

    private function resolveOperation(): ?Operation
    {
        if ($this->operationId !== null) {
            return Operation::query()->find($this->operationId);
        }

        return Operation::query()
            ->where('idempotency_key', self::idempotencyKey($this->attemptId))
            ->first();
    }
}
