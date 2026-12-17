<?php

namespace App\Communications\OfficeCoordination\Actions;

use App\Authorization\CapabilityCatalog;
use App\Communications\OfficeCoordination\Access\OfficeCoordinationAccess;
use App\Communications\OfficeCoordination\Exceptions\OfficeCoordinationConflict;
use App\Communications\OfficeCoordination\Support\OfficeCoordinationCommandSupport;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Communications\OfficeCoordinationConversation;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class ResolveOfficeCoordination
{
    public function __construct(
        private readonly OfficeCoordinationAccess $access,
        private readonly OfficeCoordinationCommandSupport $commands,
        private readonly RecordAuditEvent $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     * @return array{conversation_id: string, status: string, version: int, replayed: bool}
     */
    public function handle(User $actor, string $conversationId, array $input): array
    {
        $normalized = $this->normalize($input);
        $idempotencyKey = $this->commands->assertIdempotencyKey($normalized['idempotency_key']);

        return DB::transaction(function () use ($actor, $conversationId, $normalized, $idempotencyKey): array {
            $scope = $this->access->requireActor($actor, [
                CapabilityCatalog::OFFICE_COORDINATION_VIEW,
                CapabilityCatalog::OFFICE_COORDINATION_RESOLVE,
            ]);
            OfficeCoordinationConversation::query()
                ->whereKey($conversationId)
                ->lockForUpdate()
                ->first()
                ?? throw (new ModelNotFoundException)->setModel(OfficeCoordinationConversation::class, [$conversationId]);
            $scope = $this->access->requireActor($scope->user, [
                CapabilityCatalog::OFFICE_COORDINATION_VIEW,
                CapabilityCatalog::OFFICE_COORDINATION_RESOLVE,
            ]);
            $conversation = $this->access->requireConversation($scope, $conversationId);
            $command = 'office-coordination.resolve.v1';
            $requestHash = $this->commands->requestHash($command, [
                'conversation_id' => (string) $conversation->getKey(),
                'academic_cycle_id' => (int) $conversation->academic_cycle_id,
                'practice_fixture_set_id' => $conversation->practice_fixture_set_id,
                'actor_office' => (string) $scope->profile->office,
                'expected_version' => $normalized['expected_version'],
            ]);
            $prior = $this->commands->replay(
                $scope->user,
                $command,
                (string) $conversation->getKey(),
                $idempotencyKey,
                $requestHash,
            );

            if ($prior !== null) {
                return [
                    'conversation_id' => (string) $prior->conversation_id,
                    'status' => (string) $prior->result_status,
                    'version' => (int) $prior->result_version,
                    'replayed' => true,
                ];
            }

            $conversation = $this->access->requireConversation($scope, $conversationId, write: true);

            if ((int) $conversation->version !== $normalized['expected_version']) {
                throw new OfficeCoordinationConflict('The conversation changed after it was observed; reload before resolving.');
            }

            if ($conversation->status !== OfficeCoordinationConversation::STATUS_OPEN) {
                throw new OfficeCoordinationConflict('Only an open office coordination topic can be resolved.');
            }

            if ((int) $conversation->version >= PHP_INT_MAX) {
                throw new OfficeCoordinationConflict('Office coordination version has reached its supported limit.');
            }

            $nextVersion = (int) $conversation->version + 1;
            $conversation->forceFill([
                'status' => OfficeCoordinationConversation::STATUS_RESOLVED,
                'version' => $nextVersion,
                'resolved_by_user_id' => $scope->user->getKey(),
                'resolved_at' => now(),
            ])->save();
            $this->commands->record(
                $scope->user,
                $conversation,
                $command,
                (string) $conversation->getKey(),
                $idempotencyKey,
                $requestHash,
                OfficeCoordinationConversation::STATUS_RESOLVED,
                $nextVersion,
            );
            $this->audit->handle('office_coordination.resolved', [
                'conversation_id' => $conversation->getKey(),
                'version' => $nextVersion,
                'office' => $scope->profile->office,
            ], (string) $scope->user->getKey());

            return [
                'conversation_id' => (string) $conversation->getKey(),
                'status' => OfficeCoordinationConversation::STATUS_RESOLVED,
                'version' => $nextVersion,
                'replayed' => false,
            ];
        }, attempts: 3);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{expected_version: int, idempotency_key: mixed}
     */
    private function normalize(array $input): array
    {
        if (array_diff(array_keys($input), ['expected_version', 'idempotency_key']) !== []) {
            throw ValidationException::withMessages(['conversation' => 'Resolve accepts only the observed version and operation identity.']);
        }

        $validated = Validator::make($input, [
            'expected_version' => ['required', 'integer', 'min:1'],
            'idempotency_key' => ['required', 'string'],
        ])->validate();

        return [
            'expected_version' => (int) $validated['expected_version'],
            'idempotency_key' => $validated['idempotency_key'],
        ];
    }
}
