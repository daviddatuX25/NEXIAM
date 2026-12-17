<?php

declare(strict_types=1);

namespace App\Scheduling\Actions;

use App\Models\Foundation\Operation;
use App\Scheduling\Jobs\AutoAssignSubmittedAttemptJob;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Recovers post-submission exam auto-assignment outbox intents that committed
 * cleanly with the submission but were not yet delivered to the queue worker.
 */
final class RecoverPendingPostSubmitAutoAssigns
{
    public function handle(int $limit = 100, int $staleProcessingMinutes = 2): int
    {
        $staleCutoff = now()->subMinutes(max(1, $staleProcessingMinutes));

        $operations = Operation::query()
            ->where('type', AutoAssignSubmittedAttemptJob::OPERATION_TYPE)
            ->where(function ($query) use ($staleCutoff): void {
                $query->whereIn('status', [Operation::STATUS_PENDING, Operation::STATUS_FAILED])
                    ->orWhere(function ($processing) use ($staleCutoff): void {
                        $processing->where('status', Operation::STATUS_PROCESSING)
                            ->where('updated_at', '<=', $staleCutoff);
                    });
            })
            ->orderBy('created_at')
            ->orderBy('id')
            ->limit(max(1, $limit))
            ->get();

        $recovered = 0;
        foreach ($operations as $operation) {
            try {
                AutoAssignSubmittedAttemptJob::enqueuePendingForOperation($operation, releaseStaleUniqueLock: true);
                $recovered++;
            } catch (Throwable $exception) {
                Log::warning('Failed to re-enqueue post-submit exam auto-assignment operation.', [
                    'operation_id' => $operation->id,
                    'attempt_id' => $operation->payload['admission_attempt_id'] ?? null,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return $recovered;
    }
}
