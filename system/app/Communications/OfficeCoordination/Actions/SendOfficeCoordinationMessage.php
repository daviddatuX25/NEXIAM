<?php

namespace App\Communications\OfficeCoordination\Actions;

use App\Authorization\CapabilityCatalog;
use App\Communications\OfficeCoordination\Access\OfficeCoordinationAccess;
use App\Communications\OfficeCoordination\Exceptions\OfficeCoordinationConflict;
use App\Communications\OfficeCoordination\Support\OfficeCoordinationCommandSupport;
use App\Communications\OfficeCoordination\Support\OfficeCoordinationNotice;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Communications\OfficeCoordinationConversation;
use App\Models\Communications\OfficeCoordinationMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class SendOfficeCoordinationMessage
{
    public function __construct(
        private readonly OfficeCoordinationAccess $access,
        private readonly OfficeCoordinationCommandSupport $commands,
        private readonly RecordAuditEvent $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     * @return array{message: OfficeCoordinationMessage, replayed: bool}
     */
    public function handle(User $actor, string $conversationId, array $input): array
    {
        $normalized = $this->normalize($input);
        $idempotencyKey = $this->commands->assertIdempotencyKey($normalized['idempotency_key']);

        return DB::transaction(function () use ($actor, $conversationId, $normalized, $idempotencyKey): array {
            $scope = $this->access->requireActor($actor, [
                CapabilityCatalog::OFFICE_COORDINATION_VIEW,
                CapabilityCatalog::OFFICE_COORDINATION_SEND,
            ]);
            OfficeCoordinationConversation::query()
                ->whereKey($conversationId)
                ->lockForUpdate()
                ->first()
                ?? throw (new ModelNotFoundException)->setModel(OfficeCoordinationConversation::class, [$conversationId]);
            $scope = $this->access->requireActor($scope->user, [
                CapabilityCatalog::OFFICE_COORDINATION_VIEW,
                CapabilityCatalog::OFFICE_COORDINATION_SEND,
            ]);
            $conversation = $this->access->requireConversation($scope, $conversationId);
            $command = 'office-coordination.send.v1';
            $requestHash = $this->commands->requestHash($command, [
                'conversation_id' => (string) $conversation->getKey(),
                'academic_cycle_id' => (int) $conversation->academic_cycle_id,
                'practice_fixture_set_id' => $conversation->practice_fixture_set_id,
                'sender_office' => (string) $scope->profile->office,
                'body' => $normalized['body'],
            ]);
            $prior = $this->commands->replay(
                $scope->user,
                $command,
                (string) $conversation->getKey(),
                $idempotencyKey,
                $requestHash,
            );

            if ($prior !== null) {
                return ['message' => $this->commands->message($prior), 'replayed' => true];
            }

            $conversation = $this->access->requireConversation($scope, $conversationId, write: true);

            if ($conversation->status !== OfficeCoordinationConversation::STATUS_OPEN) {
                throw new OfficeCoordinationConflict('Resolved office coordination conversations require an explicit reopen before sending.');
            }

            if ((int) $conversation->latest_sequence >= PHP_INT_MAX
                || (int) $conversation->version >= PHP_INT_MAX) {
                throw new OfficeCoordinationConflict('Office coordination sequence or version has reached its supported limit.');
            }

            $nextSequence = (int) $conversation->latest_sequence + 1;
            $nextVersion = (int) $conversation->version + 1;
            $receipt = $this->commands->record(
                $scope->user,
                $conversation,
                $command,
                (string) $conversation->getKey(),
                $idempotencyKey,
                $requestHash,
                $conversation->status,
                $nextVersion,
            );
            $message = OfficeCoordinationMessage::query()->create([
                'conversation_id' => $conversation->getKey(),
                'academic_cycle_id' => $conversation->academic_cycle_id,
                'practice_fixture_set_id' => $conversation->practice_fixture_set_id,
                'command_receipt_id' => $receipt->getKey(),
                'sender_user_id' => $scope->user->getKey(),
                'sender_name' => trim((string) $scope->user->name),
                'sender_office' => $scope->profile->office,
                'sequence' => $nextSequence,
                'body' => $normalized['body'],
                'created_at' => now(),
            ]);
            $conversation->forceFill([
                'latest_sequence' => $nextSequence,
                'version' => $nextVersion,
                'updated_at' => now(),
            ])->save();
            $this->commands->completeMessage($receipt, $message);
            $this->audit->handle('office_coordination.message_sent', [
                'conversation_id' => $conversation->getKey(),
                'message_id' => $message->getKey(),
                'sequence' => $nextSequence,
                'sender_office' => $scope->profile->office,
            ], (string) $scope->user->getKey());
            app(OfficeCoordinationNotice::class)->dispatchMessage($conversation, $message, $scope->user);

            return ['message' => $message, 'replayed' => false];
        }, attempts: 3);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{body: string, idempotency_key: mixed}
     */
    private function normalize(array $input): array
    {
        if (array_diff(array_keys($input), ['body', 'idempotency_key']) !== []) {
            throw ValidationException::withMessages(['message' => 'Office coordination messages accept only a body and operation identity.']);
        }

        $validated = Validator::make($input, [
            'body' => ['required', 'string', 'max:4000'],
            'idempotency_key' => ['required', 'string'],
        ])->validate();
        $body = trim($validated['body']);

        if ($body === '' || mb_strlen($body) > 4000) {
            throw ValidationException::withMessages(['body' => 'A non-empty message of at most 4,000 characters is required.']);
        }

        return ['body' => $body, 'idempotency_key' => $validated['idempotency_key']];
    }
}
