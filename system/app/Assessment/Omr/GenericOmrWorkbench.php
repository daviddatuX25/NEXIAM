<?php

namespace App\Assessment\Omr;

use App\Admission\Support\CommandIdempotency;
use App\Assessment\Actions\Omr\CaptureGenericOmrImage;
use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Models\Assessment\OmrPendingCapture;
use App\Models\Foundation\Operation;
use App\Models\User;
use App\Support\SensitiveAssetStore;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class GenericOmrWorkbench
{
    public function __construct(
        private readonly OmrPendingCaptureAccess $access,
        private readonly CapabilityAuthorizer $authorizer,
        private readonly OmrRecoveryCatalog $recoveryCatalog,
        private readonly CommandIdempotency $idempotency,
        private readonly CaptureGenericOmrImage $capture,
        private readonly SensitiveAssetStore $assets,
    ) {}

    /** @return array{institution_id:int,academic_cycle_id:int,cycle:string} */
    public function authorize(User $actor): array
    {
        $scope = $this->access->actorScope($actor);
        $this->assertCapability($actor, $scope['institution_id']);
        return $scope;
    }

    /** @return array<string, mixed> */
    public function projection(User $actor, string $captureContext, ?OmrPendingCapture $pending = null, ?string $operationId = null, ?string $idempotencyKey = null, ?OmrScannerContext $discovery = null): array
    {
        $scope = $this->access->actorScope($actor);
        $this->assertCapability($actor, $scope['institution_id']);
        if (! Str::isUuid($captureContext)) {
            throw new AuthorizationException('OMR intake context is unavailable.');
        }
        $pending ??= OmrPendingCapture::query()->where('client_capture_id', $captureContext)->first();
        if ($pending !== null) {
            $this->access->assertPending($actor, $pending, $pending->gradingSession);
            if (! hash_equals((string) $pending->client_capture_id, $captureContext)) {
                throw new AuthorizationException('OMR intake context is unavailable.');
            }
        }

        $intakeToken = Crypt::encryptString(json_encode([
            'actor_id' => (int) $actor->id,
            'institution_id' => $scope['institution_id'],
            'academic_cycle_id' => $scope['academic_cycle_id'],
            'capture_context' => $captureContext,
            'target' => [$this->workbenchId($actor, $captureContext), $captureContext, 1, 1, null, null],
            'expires_at' => now()->addHours(2)->timestamp,
        ], JSON_THROW_ON_ERROR));

        $contextOperation = $this->findContextOperation($actor, $captureContext);
        $storedOperation = null;
        if ($operationId !== null && $idempotencyKey !== null) {
            $candidate = $this->findOperation($actor, $captureContext, $idempotencyKey, $operationId);
            if ($candidate !== null && $this->operationMatchesScope($candidate, $scope)) {
                $storedOperation = $candidate;
            }
        } elseif ($pending !== null) {
            if ($contextOperation !== null
                && $this->operationMatchesScope($contextOperation, $scope)
                && (int) data_get($contextOperation->payload, 'result.pending_capture_id', 0) === (int) $pending->id) {
                $storedOperation = $contextOperation;
                $operationId = is_string($storedOperation->payload['operation_id'] ?? null)
                    ? $storedOperation->payload['operation_id']
                    : null;
            }
        } elseif ($contextOperation?->status === Operation::STATUS_FAILED
            && $this->operationMatchesScope($contextOperation, $scope)) {
            $operationId = $contextOperation->payload['operation_id'] ?? null;
            $idempotencyKey = $contextOperation->payload['idempotency_key'] ?? null;
        }
        $receipt = null;
        if ($pending !== null && $storedOperation !== null && $operationId !== null) {
            $this->assertStoredOriginal($actor, $pending, (string) ($storedOperation->payload['input_hash'] ?? ''), (string) ($storedOperation->payload['mime'] ?? ''));
            $completed = $storedOperation->status === Operation::STATUS_SUCCEEDED
                && (int) data_get($storedOperation->payload, 'result.pending_capture_id', 0) === (int) $pending->id;
            $receipt = [
                'operation_id' => $operationId,
                'target_key' => $this->targetKey($actor, $captureContext),
                'page_no' => 1,
                'capture_id' => (int) $pending->id,
                'status' => $completed && $pending->status !== OmrPendingCapture::STATUS_ANALYZING ? 'accepted' : 'pending',
                'target' => [
                    'workbenchId' => $this->workbenchId($actor, $captureContext),
                    'clientCaptureId' => $captureContext,
                    'pageNo' => 1,
                    'captureRevision' => 1,
                    'instanceId' => null,
                    'sheetId' => null,
                    'targetKey' => $this->targetKey($actor, $captureContext),
                ],
            ];
        } elseif ($operationId !== null && $idempotencyKey !== null) {
            $operation = $this->findOperation($actor, $captureContext, $idempotencyKey, $operationId);
            $receipt = ($operation !== null && $this->operationMatchesScope($operation, $scope) && $operation->status === Operation::STATUS_FAILED)
                ? [
                    'operation_id' => $operationId,
                    'target_key' => $this->targetKey($actor, $captureContext),
                    'page_no' => 1,
                    'capture_id' => null,
                    'status' => 'rejected',
                ]
                : [
                    'operation_id' => $operationId,
                    'target_key' => '',
                    'page_no' => null,
                    'capture_id' => null,
                    'status' => 'pending',
                ];
        }

        if ($pending === null) {
            if ($contextOperation === null) {
                $revision = 1;
            } elseif ($contextOperation->status === Operation::STATUS_FAILED) {
                $revision = 3;
            } else {
                $revision = 2;
            }
        } else {
            $receiptBit = $contextOperation?->status === Operation::STATUS_SUCCEEDED
                && $this->operationMatchesScope($contextOperation, $scope)
                && (int) data_get($contextOperation->payload, 'result.pending_capture_id', 0) === (int) $pending->id
                && $pending->status !== OmrPendingCapture::STATUS_ANALYZING ? 1 : 0;
            $revision = ((int) $pending->version * 2) + 4 + $receiptBit;
        }
        return [
            'workbench_id' => $this->workbenchId($actor, $captureContext),
            'execution_kind' => 'production',
            'revision' => $revision,
            'phase' => $pending?->status === OmrPendingCapture::STATUS_ANALYZING ? 'processing' : ($pending === null ? 'capture' : 'recovery'),
            'context' => [
                'execution_kind' => 'production',
                'actor_id' => (int) $actor->id,
                'institution_id' => $scope['institution_id'],
                'academic_cycle_id' => $scope['academic_cycle_id'],
                'revision' => $revision,
                'workbench_id' => $this->workbenchId($actor, $captureContext),
                'intake' => true,
                'intake_reserved' => $contextOperation !== null,
                'intake_pending' => $pending === null ? null : $this->pendingPayload($pending),
                'intake_recovery' => $pending !== null
                    ? $this->recoveryPayload($pending)
                    : $this->recoveryForCode($discovery?->resolutionCode),
                'intake_candidates' => $pending !== null
                    ? $this->candidates($pending)
                    : ($discovery?->candidates ?? []),
                'capture_receipt' => $receipt,
                'capture_target' => [
                    'client_capture_id' => $captureContext,
                    'page_no' => 1,
                    'target_revision' => 1,
                    'instance_id' => null,
                    'sheet_id' => null,
                    'pending_capture_id' => null,
                    'pending_capture_revision' => null,
                    'target_key' => $this->targetKey($actor, $captureContext),
                ],
                'intake_token' => $intakeToken,
                'completion' => null,
                'phone_pairing' => null,
                'document_crop' => null,
            ],
            'sheets' => $pending === null ? [] : [[
                'id' => (int) $pending->id,
                'record_kind' => 'pending_intake',
                'client_capture_id' => (string) $pending->client_capture_id,
                'status' => 'needs_review',
                'version' => (int) $pending->version,
                'stage' => 'context',
                'recovery' => [
                    'code' => $this->recoveryCode($pending) ?? 'intake_context',
                    'owner' => 'guidance',
                    'message' => 'Resolve this original intake before opening the session review workbench.',
                    'scope' => 'sheet',
                    'blocked' => true,
                ],
            ]],
            'evidence' => ['references' => [], 'items' => [], 'captures' => [], 'count' => 0, 'redacted' => true],
            'recovery' => ['items' => [], 'needs_attention' => [], 'count' => 0, 'outcome' => null],
            'completion' => null,
            'commands' => $pending === null && $contextOperation === null && $operationId === null ? ['capture_start'] : [],
        ];
    }

    public function capture(User $actor, array $data, string $bytes, string $mime): OmrPendingCapture
    {
        $scope = $this->authorize($actor);
        $captureContext = (string) $data['client_capture_id'];
        $operationId = (string) $data['operation_id'];
        $idempotencyKey = (string) $data['idempotency_key'];
        $targetKey = $this->targetKey($actor, $captureContext);
        abort_unless(hash_equals($targetKey, (string) $data['target_key'])
            && (int) $data['expected_revision'] === 1
            && (int) $data['page_no'] === 1
            && (int) $data['target_revision'] === 1, 409);
        $this->assertToken((string) $data['intake_token'], $actor, $scope, $captureContext);

        $payload = [
            'operation_id' => $operationId,
            'idempotency_key' => $idempotencyKey,
            'institution_id' => $scope['institution_id'],
            'academic_cycle_id' => $scope['academic_cycle_id'],
            'capture_context' => $captureContext,
            'target_key' => $targetKey,
            'page_no' => 1,
            'target_revision' => 1,
            'input_hash' => hash('sha256', $bytes),
            'mime' => strtolower($mime),
        ];

        $existingOperation = $this->findContextOperation($actor, $captureContext);
        if ($existingOperation !== null) {
            $existingPayload = is_array($existingOperation->payload) ? $existingOperation->payload : [];
            $owningIdempotencyKey = $existingPayload['idempotency_key'] ?? null;
            if ($owningIdempotencyKey !== null && $owningIdempotencyKey !== $idempotencyKey) {
                throw ValidationException::withMessages([
                    'client_capture_id' => 'The capture context is already reserved by another operation.',
                ]);
            }
        }

        try {
            $operation = $this->idempotency->claim($actor, 'grading.omr.generic_intake_capture', $captureContext, $payload, $captureContext);
        } catch (\Throwable $exception) {
            $owner = $this->findContextOperation($actor, $captureContext);
            if ($owner !== null) {
                $ownerPayload = is_array($owner->payload) ? $owner->payload : [];
                $ownerKey = $ownerPayload['idempotency_key'] ?? null;
                if ($ownerKey !== null && $ownerKey !== $idempotencyKey) {
                    throw ValidationException::withMessages([
                        'client_capture_id' => 'The capture context is already reserved by another operation.',
                    ]);
                }
            }
            throw $exception;
        }
        $prior = $operation->payload['result']['pending_capture_id'] ?? null;
        if (is_numeric($prior) && (int) $prior > 0) {
            $pending = OmrPendingCapture::query()->findOrFail((int) $prior);
            $this->assertStoredOriginal($actor, $pending, $payload['input_hash'], $payload['mime']);
            return $pending;
        }
        $existing = OmrPendingCapture::query()->where('client_capture_id', $captureContext)->first();
        if ($existing !== null) {
            $this->assertStoredOriginal($actor, $existing, $payload['input_hash'], $payload['mime']);
            $operation->forceFill([
                'status' => Operation::STATUS_SUCCEEDED,
                'payload' => [...$operation->payload, 'result' => ['pending_capture_id' => (int) $existing->id]],
                'finished_at' => now(),
            ])->save();
            return $existing;
        }
        if (! $operation->wasRecentlyCreated) {
            if ($operation->status === Operation::STATUS_FAILED) {
                throw new RuntimeException('omr_intake_capture_rejected');
            }
            throw new RuntimeException('omr_intake_capture_pending_reconciliation');
        }
        $operation->forceFill([
            'status' => Operation::STATUS_PROCESSING,
            'attempts' => (int) $operation->attempts + 1,
            'finished_at' => null,
        ])->save();

        try {
            $pending = $this->capture->handle($actor, $bytes, $mime, $captureContext, $idempotencyKey);
        } catch (\Throwable $exception) {
            $stored = OmrPendingCapture::query()->where('client_capture_id', $captureContext)->first();
            if ($stored !== null) {
                $this->assertStoredOriginal($actor, $stored, $payload['input_hash'], $payload['mime']);
                $pending = $stored;
            } else {
                $operation->forceFill([
                    'status' => Operation::STATUS_FAILED,
                    'last_error' => mb_substr($exception->getMessage(), 0, 500),
                    'finished_at' => now(),
                ])->save();
                throw new RuntimeException('omr_intake_capture_rejected', 0, $exception);
            }
        }
        $this->assertStoredOriginal($actor, $pending, $payload['input_hash'], $payload['mime']);
        $operation->forceFill([
            'status' => Operation::STATUS_SUCCEEDED,
            'payload' => [...$operation->payload, 'result' => ['pending_capture_id' => (int) $pending->id]],
            'finished_at' => now(),
        ])->save();
        return $pending;
    }

    public function reconcile(User $actor, string $captureContext, ?string $operationId, ?string $idempotencyKey): ?OmrPendingCapture
    {
        $scope = $this->access->actorScope($actor);
        $this->assertCapability($actor, $scope['institution_id']);
        if (! Str::isUuid($captureContext)) {
            throw new AuthorizationException('OMR intake context is unavailable.');
        }
        $pending = OmrPendingCapture::query()->where('client_capture_id', $captureContext)->first();
        if ($operationId !== null && $idempotencyKey !== null) {
            $operation = $this->findOperation($actor, $captureContext, $idempotencyKey, $operationId);
            $operationPayload = is_array($operation?->payload) ? $operation->payload : [];
            if ($operation === null
                || ($operationPayload['operation_id'] ?? null) !== $operationId
                || ! $this->operationMatchesScope($operation, $scope)
                || ($operationPayload['capture_context'] ?? null) !== $captureContext
                || ($operationPayload['target_key'] ?? null) !== $this->targetKey($actor, $captureContext)) {
                return null;
            }
            if ($pending !== null) {
                $this->assertStoredOriginal($actor, $pending, (string) ($operationPayload['input_hash'] ?? ''), (string) ($operationPayload['mime'] ?? ''));
            }
        }
        if ($pending !== null) {
            $this->access->assertPending($actor, $pending, $pending->gradingSession);
        }
        return $pending;
    }

    public function workbenchId(User $actor, string $captureContext): string
    {
        return 'production-intake:'.(int) $actor->id.':'.$captureContext;
    }

    public function targetKey(User $actor, string $captureContext): string
    {
        return json_encode([$this->workbenchId($actor, $captureContext), $captureContext, 1, 1, null, null], JSON_THROW_ON_ERROR);
    }

    private function assertToken(string $token, User $actor, array $scope, string $captureContext): void
    {
        try {
            $data = json_decode(Crypt::decryptString($token), true, flags: JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            throw new AuthorizationException('OMR intake token is invalid.');
        }
        if (! is_array($data)
            || (int) ($data['actor_id'] ?? 0) !== (int) $actor->id
            || (int) ($data['institution_id'] ?? 0) !== $scope['institution_id']
            || (int) ($data['academic_cycle_id'] ?? 0) !== $scope['academic_cycle_id']
            || ($data['capture_context'] ?? null) !== $captureContext
            || ($data['target'] ?? null) !== [$this->workbenchId($actor, $captureContext), $captureContext, 1, 1, null, null]) {
            throw new AuthorizationException('OMR intake token is invalid.');
        }

        if ((int) ($data['expires_at'] ?? 0) < now()->timestamp) {
            throw ValidationException::withMessages([
                'intake_token' => 'The intake authorization expired. Refresh the intake before capturing again.',
            ]);
        }
    }

    private function assertCapability(User $actor, int $institutionId): void
    {
        abort_unless($this->authorizer->decideFresh($actor, CapabilityCatalog::GUIDANCE_SCORING_OMR, [
            'institution_id' => $institutionId,
            'office' => 'guidance',
        ])->allowed, 403);
    }

    /** @return array<string, mixed> */
    private function pendingPayload(OmrPendingCapture $pending): array
    {
        $resolution = is_array($pending->resolution_json) ? $pending->resolution_json : [];
        $session = $pending->gradingSession;
        return [
            'id' => (int) $pending->id,
            'status' => $pending->status,
            'version' => (int) $pending->version,
            'page_no' => (int) $pending->page_no,
            'qr_state' => $pending->qr_state,
            'analysis_code' => $pending->analysis_code,
            'analysis_detail' => $pending->analysis_detail,
            'detected_applicant_number' => $pending->detected_applicant_number,
            'detected_applicant_confidence' => $pending->detected_applicant_confidence,
            'resolution_code' => $this->recoveryCode($pending),
            'candidates' => $resolution['candidates'] ?? [],
            'original_image_url' => is_string($pending->asset_path) && $pending->asset_path !== ''
                ? route('scoring.omr.scanner.capture.image', $pending)
                : null,
            'session' => $session === null ? null : ['id' => (int) $session->id, 'exam_code' => (string) ($session->examSession?->code ?? '—'), 'room_name' => (string) ($session->examSession?->room?->name ?? '—')],
            'actions' => [
                'retry' => route('scoring.omr.scanner.capture.retry', $pending),
                'resolve_applicant' => route('scoring.omr.scanner.capture.resolve-applicant', $pending),
                'select_session' => route('scoring.omr.scanner.capture.select-session', $pending),
                'resolve_display_code' => route('scoring.omr.scanner.capture.resolve-display-code', $pending),
                'adopt' => route('scoring.omr.scanner.capture.adopt', $pending),
            ],
        ];
    }

    private function recoveryCode(OmrPendingCapture $pending): ?string
    {
        if (in_array($pending->status, [OmrPendingCapture::STATUS_READY, OmrPendingCapture::STATUS_ADOPTED], true)) {
            return null;
        }
        $resolution = is_array($pending->resolution_json) ? $pending->resolution_json : [];
        return is_string($resolution['resolution_code'] ?? null) ? $resolution['resolution_code'] : ($pending->analysis_code ?? 'applicant_unresolved');
    }

    /** @return list<array<string, mixed>> */
    private function candidates(OmrPendingCapture $pending): array
    {
        $resolution = is_array($pending->resolution_json) ? $pending->resolution_json : [];
        return is_array($resolution['candidates'] ?? null) ? array_values($resolution['candidates']) : [];
    }
    /** @return array<string, mixed>|null */
    private function recoveryForCode(?string $code): ?array
    {
        return $code === null ? null : $this->recoveryCatalog->for($code);
    }

    /** @return array<string, mixed>|null */
    private function recoveryPayload(OmrPendingCapture $pending): ?array
    {
        $code = $this->recoveryCode($pending);
        if ($code === null) {
            return null;
        }
        $recovery = $this->recoveryCatalog->for($code);
        $recovery['technical_detail'] = ['analysis_code' => $pending->analysis_code, 'pending_capture_id' => (int) $pending->id];
        $recovery['destination_url'] = $this->pendingRecoveryDestination($pending, $recovery);
        return $recovery;
    }

    /** @param array<string, mixed> $recovery */
    private function pendingRecoveryDestination(OmrPendingCapture $pending, array $recovery): ?string
    {
        if (($recovery['primary_action'] ?? null) !== 'open_monitoring') {
            return null;
        }
        $candidate = $this->candidates($pending)[0] ?? null;
        $monitoringUrl = is_array($candidate) && is_string($candidate['monitoring_url'] ?? null)
            ? $candidate['monitoring_url']
            : null;
        if ($monitoringUrl === null) {
            return null;
        }
        $separator = str_contains($monitoringUrl, '?') ? '&' : '?';
        $returnTo = route('scoring.omr.scanner', ['pending_capture' => (int) $pending->id]);
        return $monitoringUrl.$separator.'return_to='.rawurlencode($returnTo);
    }
    private function assertStoredOriginal(User $actor, OmrPendingCapture $pending, string $inputHash, string $mime): void
    {
        $this->access->assertPending($actor, $pending, $pending->gradingSession);
        if ($inputHash === ''
            || ! hash_equals((string) $pending->input_hash, $inputHash)
            || strtolower((string) $pending->original_mime) !== strtolower($mime)
            || $pending->asset_state !== OmrPendingCapture::ASSET_LIVE
            || ! is_string($pending->asset_path)
            || $pending->asset_path === ''
            || ! is_string($pending->asset_hmac)
            || $pending->asset_hmac === '') {
            throw new AuthorizationException('OMR capture receipt is unavailable.');
        }
        try {
            $original = $this->assets->read($pending->asset_path, $pending->asset_hmac);
        } catch (\Throwable) {
            throw new AuthorizationException('OMR capture receipt is unavailable.');
        }
        if (! hash_equals($inputHash, hash('sha256', $original))) {
            throw new AuthorizationException('OMR capture receipt is unavailable.');
        }
    }

    private function contextOperationKey(User $actor, string $captureContext): string
    {
        return sprintf(
            '%s:grading.omr.generic_intake_capture:%s:%s',
            (string) $actor->id,
            $captureContext,
            $captureContext,
        );
    }

    private function findContextOperation(User $actor, string $captureContext): ?Operation
    {
        return Operation::query()
            ->where('type', 'grading.omr.generic_intake_capture')
            ->where('idempotency_key', $this->contextOperationKey($actor, $captureContext))
            ->first();
    }

    private function findOperation(User $actor, string $captureContext, string $idempotencyKey, ?string $operationId = null): ?Operation
    {
        $operation = $this->findContextOperation($actor, $captureContext);
        if ($operation === null) {
            return null;
        }

        $payload = is_array($operation->payload) ? $operation->payload : [];
        if (($payload['idempotency_key'] ?? null) !== $idempotencyKey) {
            return null;
        }

        if ($operationId !== null && ($payload['operation_id'] ?? null) !== $operationId) {
            return null;
        }

        return $operation;
    }

    /** @param array{institution_id:int,academic_cycle_id:int,cycle:string} $scope */
    private function operationMatchesScope(Operation $operation, array $scope): bool
    {
        return (int) ($operation->payload['institution_id'] ?? 0) === $scope['institution_id']
            && (int) ($operation->payload['academic_cycle_id'] ?? 0) === $scope['academic_cycle_id'];
    }
}
