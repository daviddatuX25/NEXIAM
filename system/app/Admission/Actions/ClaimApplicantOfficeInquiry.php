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

final class ClaimApplicantOfficeInquiry
{
    /**
     * @return array{inquiry_id: string, status: string, handler_user_id: ?string, handler_version: string, handler_claimed_at: ?string, reclaimed: bool, receipt_id: string, replayed: bool}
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
                $support = app(ApplicantOfficeInquiryHandlingSupport::class);
                ['actor' => $freshActor, 'attempt' => $attempt, 'inquiry' => $inquiry] = $support->lockForStaff($actor, $inquiryId);
                $operation = self::claimOperation($freshActor, $inquiry, $expectedHandlerId, $expectedHandlerVersion, $idempotencyKey);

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
                    || (string) $inquiry->handler_version !== $expectedHandlerVersion) {
                    throw new RuntimeException('office_inquiry_conflict');
                }

                $previousHandlerId = $currentHandlerId;
                $handlerId = (string) $freshActor->getKey();
                $reclaimed = false;
                $changed = $previousHandlerId !== $handlerId;
                if ($previousHandlerId !== null && $changed) {
                    if ($support->eligibleHandlers($inquiry)->contains('id', $inquiry->handler_user_id)) {
                        throw new RuntimeException('office_inquiry_conflict');
                    }

                    $reclaimed = true;
                }

                if ($changed) {
                    $claimedAt = now();
                    $inquiry->forceFill([
                        'handler_user_id' => $freshActor->getKey(),
                        'handler_claimed_by_user_id' => $freshActor->getKey(),
                        'handler_claimed_at' => $claimedAt,
                        'handler_version' => (int) $inquiry->handler_version + 1,
                    ])->save();

                    app(RecordAuditEvent::class)->handle(
                        $reclaimed ? 'admission.office_inquiry.handler_reclaimed' : 'admission.office_inquiry.handler_claimed',
                        [
                            'inquiry_id' => (string) $inquiry->getKey(),
                            'attempt_id' => $attempt === null ? null : (string) $attempt->getKey(),
                            'office' => (string) $inquiry->office,
                            'previous_handler_user_id' => $previousHandlerId,
                            'handler_user_id' => $handlerId,
                            'handler_version' => (string) $inquiry->handler_version,
                        ],
                        $handlerId,
                    );
                }

                $receipt = [
                    'receipt_inquiry_id' => (string) $inquiry->getKey(),
                    'receipt_handler_user_id' => $handlerId,
                    'receipt_handler_version' => (string) $inquiry->handler_version,
                    'receipt_handler_claimed_at' => $inquiry->handler_claimed_at?->toISOString(),
                    'receipt_reclaimed' => $reclaimed,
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

    private static function claimOperation(
        User $actor,
        ApplicantOfficeInquiry $inquiry,
        ?string $expectedHandlerId,
        string $expectedHandlerVersion,
        string $idempotencyKey,
    ): Operation {
        try {
            return app(CommandIdempotency::class)->claim(
                $actor,
                'admission.office-inquiry.handler.claim',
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

    /** @return array{inquiry_id: string, status: string, handler_user_id: ?string, handler_version: string, handler_claimed_at: ?string, reclaimed: bool, receipt_id: string, replayed: bool} */
    private static function replay(Operation $operation, int $inquiryId): array
    {
        $payload = $operation->payload;
        if (($payload['receipt_inquiry_id'] ?? null) !== (string) $inquiryId
            || ! is_string($payload['receipt_handler_version'] ?? null)) {
            throw new RuntimeException('office_inquiry_conflict');
        }

        return self::receipt($operation, true);
    }

    /** @return array{inquiry_id: string, status: string, handler_user_id: ?string, handler_version: string, handler_claimed_at: ?string, reclaimed: bool, receipt_id: string, replayed: bool} */
    private static function receipt(Operation $operation, bool $replayed): array
    {
        $payload = $operation->payload;

        return [
            'inquiry_id' => (string) $payload['receipt_inquiry_id'],
            'status' => ApplicantOfficeInquiry::STATUS_OPEN,
            'handler_user_id' => isset($payload['receipt_handler_user_id']) ? (string) $payload['receipt_handler_user_id'] : null,
            'handler_version' => (string) $payload['receipt_handler_version'],
            'handler_claimed_at' => is_string($payload['receipt_handler_claimed_at'] ?? null) ? $payload['receipt_handler_claimed_at'] : null,
            'reclaimed' => (bool) ($payload['receipt_reclaimed'] ?? false),
            'receipt_id' => (string) $operation->getKey(),
            'replayed' => $replayed,
        ];
    }
}
