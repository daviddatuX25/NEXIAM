<?php

namespace App\Communications\OfficeCoordination\Support;

use App\Communications\OfficeCoordination\Exceptions\OfficeCoordinationConflict;
use App\Models\Communications\OfficeCoordinationCommandReceipt;
use App\Models\Communications\OfficeCoordinationConversation;
use App\Models\Communications\OfficeCoordinationMessage;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class OfficeCoordinationCommandSupport
{
    public function assertIdempotencyKey(mixed $value): string
    {
        if (! is_string($value) || ! Str::isUuid($value)) {
            throw ValidationException::withMessages(['idempotency_key' => 'A valid operation identity is required.']);
        }

        return Str::lower($value);
    }

    /**
     * @param  array<string, int|string|null>  $payload
     */
    public function requestHash(string $command, array $payload): string
    {
        return hash('sha256', json_encode([
            'command' => $command,
            'version' => 1,
            'payload' => $payload,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    public function replay(
        User $actor,
        string $command,
        string $aggregateKey,
        string $idempotencyKey,
        string $requestHash,
    ): ?OfficeCoordinationCommandReceipt {
        $receipt = OfficeCoordinationCommandReceipt::query()
            ->where('actor_user_id', $actor->getKey())
            ->where('command', $command)
            ->where('aggregate_key', $aggregateKey)
            ->where('idempotency_key', $idempotencyKey)
            ->lockForUpdate()
            ->first();

        if ($receipt === null) {
            return null;
        }

        if (! hash_equals((string) $receipt->request_hash, $requestHash)) {
            throw new OfficeCoordinationConflict('Idempotency key was already used with a different request payload.');
        }

        return $receipt;
    }

    public function record(
        User $actor,
        OfficeCoordinationConversation $conversation,
        string $command,
        string $aggregateKey,
        string $idempotencyKey,
        string $requestHash,
        string $resultStatus,
        int $resultVersion,
    ): OfficeCoordinationCommandReceipt {
        return OfficeCoordinationCommandReceipt::query()->create([
            'academic_cycle_id' => $conversation->academic_cycle_id,
            'practice_fixture_set_id' => $conversation->practice_fixture_set_id,
            'conversation_id' => $conversation->getKey(),
            'actor_user_id' => $actor->getKey(),
            'command' => $command,
            'aggregate_key' => $aggregateKey,
            'idempotency_key' => $idempotencyKey,
            'request_hash' => $requestHash,
            'result_status' => $resultStatus,
            'result_version' => $resultVersion,
            'created_at' => now(),
        ]);
    }

    public function completeMessage(
        OfficeCoordinationCommandReceipt $receipt,
        OfficeCoordinationMessage $message,
    ): OfficeCoordinationCommandReceipt {
        $receipt->forceFill(['result_message_id' => $message->getKey()])->save();

        return $receipt;
    }

    public function message(OfficeCoordinationCommandReceipt $receipt): OfficeCoordinationMessage
    {
        $message = OfficeCoordinationMessage::query()
            ->whereKey($receipt->result_message_id)
            ->where('conversation_id', $receipt->conversation_id)
            ->first();

        if ($message === null) {
            throw new RuntimeException('The committed coordination message receipt is incomplete.');
        }

        return $message;
    }
}
