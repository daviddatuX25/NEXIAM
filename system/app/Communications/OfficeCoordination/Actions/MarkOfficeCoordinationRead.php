<?php

namespace App\Communications\OfficeCoordination\Actions;

use App\Admission\Support\CaseConversationToken;
use App\Authorization\CapabilityCatalog;
use App\Communications\OfficeCoordination\Access\OfficeCoordinationAccess;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Communications\OfficeCoordinationConversation;
use App\Models\Communications\OfficeCoordinationMessage;
use App\Models\Communications\OfficeCoordinationRead;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class MarkOfficeCoordinationRead
{
    public function __construct(
        private readonly OfficeCoordinationAccess $access,
        private readonly RecordAuditEvent $audit,
    ) {}

    /**
     * @return array{own_read_sequence: string, unread_count: int}
     */
    public function handle(
        User $actor,
        string $conversationId,
        string $observedSequence,
        string $observationToken,
    ): array {
        $observed = $this->sequence($observedSequence);

        if ($observationToken === '' || strlen($observationToken) > 1024) {
            throw ValidationException::withMessages(['observation_token' => 'Reload the conversation before marking messages read.']);
        }

        return DB::transaction(function () use ($actor, $conversationId, $observedSequence, $observed, $observationToken): array {
            $scope = $this->access->requireActor($actor, [
                CapabilityCatalog::OFFICE_COORDINATION_VIEW,
                CapabilityCatalog::OFFICE_COORDINATION_READ,
            ]);
            OfficeCoordinationConversation::query()
                ->whereKey($conversationId)
                ->lockForUpdate()
                ->first()
                ?? throw (new ModelNotFoundException)->setModel(OfficeCoordinationConversation::class, [$conversationId]);
            $scope = $this->access->requireActor($scope->user, [
                CapabilityCatalog::OFFICE_COORDINATION_VIEW,
                CapabilityCatalog::OFFICE_COORDINATION_READ,
            ]);
            $conversation = $this->access->requireConversation($scope, $conversationId);

            if ((int) $observed > (int) $conversation->latest_sequence
                || ! CaseConversationToken::verify(
                    $scope->user,
                    $conversation->getKey(),
                    $observedSequence,
                    $observationToken,
                )) {
                throw ValidationException::withMessages(['observation_token' => 'Reload the conversation before marking messages read.']);
            }

            $read = OfficeCoordinationRead::query()
                ->where('conversation_id', $conversation->getKey())
                ->where('user_id', $scope->user->getKey())
                ->lockForUpdate()
                ->first();
            $lastRead = (int) ($read?->last_read_sequence ?? 0);

            if ($observed > $lastRead) {
                if ($read === null) {
                    $read = OfficeCoordinationRead::query()->create([
                        'conversation_id' => $conversation->getKey(),
                        'academic_cycle_id' => $conversation->academic_cycle_id,
                        'practice_fixture_set_id' => $conversation->practice_fixture_set_id,
                        'user_id' => $scope->user->getKey(),
                        'last_read_sequence' => $observed,
                        'last_read_at' => now(),
                    ]);
                } else {
                    $read->forceFill([
                        'last_read_sequence' => $observed,
                        'last_read_at' => now(),
                    ])->save();
                }

                $lastRead = $observed;
                $this->audit->handle('office_coordination.read_advanced', [
                    'conversation_id' => $conversation->getKey(),
                    'last_read_sequence' => (string) $lastRead,
                ], (string) $scope->user->getKey());
            }

            $unreadCount = OfficeCoordinationMessage::query()
                ->where('conversation_id', $conversation->getKey())
                ->where('sender_user_id', '!=', $scope->user->getKey())
                ->where('sequence', '>', $lastRead)
                ->count();

            return [
                'own_read_sequence' => (string) $lastRead,
                'unread_count' => $unreadCount,
            ];
        }, attempts: 3);
    }

    private function sequence(string $value): int
    {
        if (strlen($value) > 19 || preg_match('/^(0|[1-9][0-9]*)$/D', $value) !== 1) {
            throw ValidationException::withMessages(['observed_sequence' => 'A canonical observed sequence is required.']);
        }

        $sequence = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0, 'max_range' => PHP_INT_MAX],
        ]);

        if ($sequence === false) {
            throw ValidationException::withMessages(['observed_sequence' => 'A supported observed sequence is required.']);
        }

        return $sequence;
    }
}
