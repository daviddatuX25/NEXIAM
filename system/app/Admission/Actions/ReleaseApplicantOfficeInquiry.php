<?php

namespace App\Admission\Actions;

use App\Admission\Support\ApplicantOfficeInquiryAccess;
use App\Admission\Support\ApplicantOfficeInquiryHandlingSupport;
use App\Admission\Support\CommandIdempotency;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Admission\ApplicantOfficeInquiry;
use App\Models\Foundation\Operation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

final class ReleaseApplicantOfficeInquiry
{
    /**
     * @return array{inquiry_id: string, status: string, handler_user_id: null, handler_version: string, handler_released_at: string, receipt_id: string, replayed: bool}
     */
    public static function handle(
        User $actor,
        int $inquiryId,
        ?string $expectedHandlerId,
        string $expectedHandlerVersion,
        string $idempotencyKey,
    ): array {
        try {
            Validator::make([
                'inquiry_id' => $inquiryId,
                'expected_handler_id' => $expectedHandlerId,
                'expected_handler_version' => $expectedHandlerVersion,
            ], [
                'inquiry_id' => ['required', 'integer', 'min:1'],
                'expected_handler_id' => ['nullable', 'string', 'regex:/^[1-9][0-9]*$/'],
                'expected_handler_version' => ['required', 'string', 'regex:/^(0|[1-9][0-9]*)$/'],
            ])->validate();

            $access = app(ApplicantOfficeInquiryAccess::class);
            $access->validateOperationKey($idempotencyKey);
            $idempotencyKey = strtolower($idempotencyKey);

            return DB::transaction(function () use ($actor, $inquiryId, $expectedHandlerId, $expectedHandlerVersion, $idempotencyKey): array {
                ['actor' => $freshActor, 'attempt' => $attempt, 'inquiry' => $inquiry] = app(ApplicantOfficeInquiryHandlingSupport::class)
                    ->lockForStaff($actor, $inquiryId);
                $operation = self::releaseOperation($freshActor, $inquiry, $expectedHandlerId, $expectedHandlerVersion, $idempotencyKey);

                if (isset($operation->payload['receipt_inquiry_id'])) {
                    return self::replay($operation, $inquiryId);
                }
                if (! $operation->wasRecentlyCreated) {
                    throw new RuntimeException('office_inquiry_conflict');
                }
                if ($inquiry->status !== ApplicantOfficeInquiry::STATUS_OPEN) {
                    throw new RuntimeException('office_inquiry_closed');
                }

                $currentHandlerId = $inquiry->handler_user_id === null ? null : (string) $inquiry->handler_user_id;
                if ($currentHandlerId !== $expectedHandlerId
                    || (string) $inquiry->handler_version !== $expectedHandlerVersion
                    || $currentHandlerId !== (string) $freshActor->getKey()) {
                    throw new RuntimeException('office_inquiry_conflict');
                }

                $releasedAt = now();
                $inquiry->forceFill([
                    'handler_user_id' => null,
                    'handler_released_by_user_id' => $freshActor->getKey(),
                    'handler_released_at' => $releasedAt,
                    'handler_version' => (int) $inquiry->handler_version + 1,
                ])->save();

                app(RecordAuditEvent::class)->handle('admission.office_inquiry.handler_released', [
                    'inquiry_id' => (string) $inquiry->getKey(),
                    'attempt_id' => $attempt === null ? null : (string) $attempt->getKey(),
                    'office' => (string) $inquiry->office,
                    'handler_user_id' => $currentHandlerId,
                    'released_by_user_id' => (string) $freshActor->getKey(),
                    'handler_version' => (string) $inquiry->handler_version,
                ], (string) $freshActor->getKey());

                $receipt = [
                    'receipt_inquiry_id' => (string) $inquiry->getKey(),
                    'receipt_handler_user_id' => null,
                    'receipt_handler_version' => (string) $inquiry->handler_version,
                    'receipt_handler_released_at' => $inquiry->handler_released_at?->toISOString(),
                ];
                $operation->forceFill(['payload' => [...$operation->payload, ...$receipt]])->save();

                return self::receipt($operation, false);
            });
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            if ($exception instanceof RuntimeException && str_starts_with($exception->getMessage(), 'office_inquiry_')) {
                throw $exception;
            }

            throw new RuntimeException('office_inquiry_unavailable', 0, $exception);
        }
    }

    private static function releaseOperation(
        User $actor,
        ApplicantOfficeInquiry $inquiry,
        ?string $expectedHandlerId,
        string $expectedHandlerVersion,
        string $idempotencyKey,
    ): Operation {
        try {
            return app(CommandIdempotency::class)->claim(
                $actor,
                'admission.office-inquiry.handler.release',
                'inquiry:'.$inquiry->getKey(),
                [
                    'inquiry_id' => (string) $inquiry->getKey(),
                    'expected_handler_id' => $expectedHandlerId,
                    'expected_handler_version' => $expectedHandlerVersion,
                ],
                $idempotencyKey,
            );
        } catch (RuntimeException $exception) {
            if ($exception->getMessage() === 'Idempotency key was already used with a different request payload.') {
                throw new RuntimeException('office_inquiry_conflict');
            }

            throw $exception;
        }
    }

    /** @return array{inquiry_id: string, status: string, handler_user_id: null, handler_version: string, handler_released_at: string, receipt_id: string, replayed: bool} */
    private static function replay(Operation $operation, int $inquiryId): array
    {
        $payload = $operation->payload;
        if (($payload['receipt_inquiry_id'] ?? null) !== (string) $inquiryId
            || ! is_string($payload['receipt_handler_version'] ?? null)
            || ! is_string($payload['receipt_handler_released_at'] ?? null)) {
            throw new RuntimeException('office_inquiry_conflict');
        }

        return self::receipt($operation, true);
    }

    /** @return array{inquiry_id: string, status: string, handler_user_id: null, handler_version: string, handler_released_at: string, receipt_id: string, replayed: bool} */
    private static function receipt(Operation $operation, bool $replayed): array
    {
        $payload = $operation->payload;

        return [
            'inquiry_id' => (string) $payload['receipt_inquiry_id'],
            'status' => ApplicantOfficeInquiry::STATUS_OPEN,
            'handler_user_id' => null,
            'handler_version' => (string) $payload['receipt_handler_version'],
            'handler_released_at' => (string) $payload['receipt_handler_released_at'],
            'receipt_id' => (string) $operation->getKey(),
            'replayed' => $replayed,
        ];
    }
}
