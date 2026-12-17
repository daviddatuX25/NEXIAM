<?php

namespace App\Communications\OfficeCoordination\Actions;

use App\Authorization\CapabilityCatalog;
use App\Communications\OfficeCoordination\Access\OfficeCoordinationAccess;
use App\Communications\OfficeCoordination\Support\OfficeCoordinationCommandSupport;
use App\Communications\OfficeCoordination\Support\OfficeCoordinationNotice;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Communications\OfficeCoordinationConversation;
use App\Models\Communications\OfficeCoordinationMessage;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class StartOfficeCoordination
{
    public function __construct(
        private readonly OfficeCoordinationAccess $access,
        private readonly OfficeCoordinationCommandSupport $commands,
        private readonly RecordAuditEvent $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     * @return array{conversation: OfficeCoordinationConversation, message: OfficeCoordinationMessage, replayed: bool}
     */
    public function handle(User $actor, array $input): array
    {
        $normalized = $this->normalize($input);
        $idempotencyKey = $this->commands->assertIdempotencyKey($normalized['idempotency_key']);

        return DB::transaction(function () use ($actor, $normalized, $idempotencyKey): array {
            User::query()->whereKey($actor->getKey())->lockForUpdate()->firstOrFail();
            $scope = $this->access->requireActor($actor, [
                CapabilityCatalog::OFFICE_COORDINATION_VIEW,
                CapabilityCatalog::OFFICE_COORDINATION_START,
            ]);
            $this->access->assertContextVisible(
                $scope,
                (int) $scope->currentCycle->id,
                $normalized['context_type'],
                $normalized['context_id'],
            );

            $recipientOffice = $scope->profile->office === 'registrar' ? 'guidance' : 'registrar';
            $requestPayload = [
                'institution_id' => (int) $scope->profile->institution_id,
                'academic_cycle_id' => (int) $scope->currentCycle->id,
                'practice_fixture_set_id' => $scope->practiceFixtureSetId,
                'origin_office' => (string) $scope->profile->office,
                'recipient_office' => $recipientOffice,
                'subject' => $normalized['subject'],
                'body' => $normalized['body'],
                'context_type' => $normalized['context_type'],
                'context_id' => $normalized['context_id'],
            ];
            $command = 'office-coordination.start.v1';
            $requestHash = $this->commands->requestHash($command, $requestPayload);
            $prior = $this->commands->replay(
                $scope->user,
                $command,
                'start',
                $idempotencyKey,
                $requestHash,
            );

            if ($prior !== null) {
                $conversation = $this->access->requireConversation($scope, (string) $prior->conversation_id);

                return [
                    'conversation' => $conversation,
                    'message' => $this->commands->message($prior),
                    'replayed' => true,
                ];
            }

            $conversation = OfficeCoordinationConversation::query()->create([
                'academic_cycle_id' => $scope->currentCycle->id,
                'practice_fixture_set_id' => $scope->practiceFixtureSetId,
                'origin_office' => $scope->profile->office,
                'recipient_office' => $recipientOffice,
                'subject' => $normalized['subject'],
                'created_by_user_id' => $scope->user->getKey(),
                'admission_attempt_id' => $normalized['context_type'] === 'admission_attempt' ? $normalized['context_id'] : null,
                'consultation_session_id' => $normalized['context_type'] === 'consultation_session' ? $normalized['context_id'] : null,
                'applicant_office_inquiry_id' => $normalized['context_type'] === 'office_inquiry' ? $normalized['context_id'] : null,
                'status' => OfficeCoordinationConversation::STATUS_OPEN,
                'version' => 1,
                'latest_sequence' => 1,
            ]);

            $receipt = $this->commands->record(
                $scope->user,
                $conversation,
                $command,
                'start',
                $idempotencyKey,
                $requestHash,
                OfficeCoordinationConversation::STATUS_OPEN,
                1,
            );
            $message = OfficeCoordinationMessage::query()->create([
                'conversation_id' => $conversation->getKey(),
                'academic_cycle_id' => $conversation->academic_cycle_id,
                'practice_fixture_set_id' => $conversation->practice_fixture_set_id,
                'command_receipt_id' => $receipt->getKey(),
                'sender_user_id' => $scope->user->getKey(),
                'sender_name' => trim((string) $scope->user->name),
                'sender_office' => $scope->profile->office,
                'sequence' => 1,
                'body' => $normalized['body'],
                'created_at' => now(),
            ]);
            $this->commands->completeMessage($receipt, $message);
            $this->audit->handle('office_coordination.started', [
                'conversation_id' => $conversation->getKey(),
                'message_id' => $message->getKey(),
                'academic_cycle_id' => (int) $conversation->academic_cycle_id,
                'origin_office' => $conversation->origin_office,
                'sequence' => 1,
            ], (string) $scope->user->getKey());
            app(OfficeCoordinationNotice::class)->dispatchMessage($conversation, $message, $scope->user);

            return ['conversation' => $conversation, 'message' => $message, 'replayed' => false];
        }, attempts: 3);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{subject: string, body: string, idempotency_key: mixed, context_type: ?string, context_id: ?int}
     */
    private function normalize(array $input): array
    {
        $allowedKeys = ['subject', 'body', 'idempotency_key', 'context_type', 'context_id'];

        if (array_diff(array_keys($input), $allowedKeys) !== []) {
            throw ValidationException::withMessages(['conversation' => 'Office coordination accepts only the topic, first message, typed context reference, and operation identity.']);
        }

        $validated = Validator::make($input, [
            'subject' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:4000'],
            'idempotency_key' => ['required', 'string'],
            'context_type' => ['sometimes', 'nullable', 'string', 'in:admission_attempt,consultation_session,office_inquiry'],
            'context_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ])->validate();
        $subject = trim($validated['subject']);
        $body = trim($validated['body']);
        $contextType = $validated['context_type'] ?? null;
        $contextId = isset($validated['context_id']) ? (int) $validated['context_id'] : null;

        if (($contextType === null) !== ($contextId === null)) {
            throw ValidationException::withMessages(['context_id' => 'A context type and its numeric identity must be supplied together.']);
        }

        if ($subject === '' || mb_strlen($subject) > 120 || $body === '' || mb_strlen($body) > 4000) {
            throw ValidationException::withMessages([
                'subject' => 'A non-empty topic of at most 120 characters and a message of at most 4,000 characters are required.',
            ]);
        }

        return [
            'subject' => $subject,
            'body' => $body,
            'idempotency_key' => $validated['idempotency_key'],
            'context_type' => $contextType,
            'context_id' => $contextId,
        ];
    }
}
