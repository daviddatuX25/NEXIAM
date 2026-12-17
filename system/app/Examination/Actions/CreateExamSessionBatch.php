<?php

namespace App\Examination\Actions;

use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Examination\ExamSession;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Room;
use App\Models\Foundation\SeatingArrangement;
use App\Models\Foundation\Institution;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
class CreateExamSessionBatch
{
    public function __construct(
        private readonly CreateExamSession $createSessionAction,
        private readonly RecordAuditEvent $recordAuditEvent,
    ) {}

    /**
     * @param  array<string, mixed>  $commonTemplate
     * @param  list<array<string, mixed>>  $sessionsData
     * @return Collection<int, ExamSession>
     */
    public function handle(
        array $commonTemplate,
        array $sessionsData,
        User $actor,
    ): Collection {
        if (empty($sessionsData)) {
            throw new RuntimeException('No sessions provided for batch creation.');
        }

        return DB::transaction(function () use ($commonTemplate, $sessionsData, $actor): Collection {
            $institutionId = (int) ($actor->actorScope()->institutionId ?? 0);
            if ($institutionId <= 0) {
                throw new RuntimeException('An institution scope is required to create exam sessions.');
            }

            Institution::query()->lockForUpdate()->findOrFail($institutionId);
            $cycle = AcademicCycle::query()
                ->where('institution_id', $institutionId)
                ->lockForUpdate()
                ->findOrFail((int) $commonTemplate['academic_cycle_id']);

            // Lock all involved rooms in ascending ID order to avoid deadlocks.
            $roomIds = collect($sessionsData)
                ->pluck('room_id')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->sort()
                ->values()
                ->all();

            $rooms = Room::query()
                ->where('institution_id', $institutionId)
                ->whereIn('id', $roomIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $created = collect();
            $seatingMode = (string) ($commonTemplate['seating_mode'] ?? ExamSession::SEATING_MODE_SIMPLE_CAPACITY);
            $testKitVersionId = isset($commonTemplate['test_kit_version_id']) ? (int) $commonTemplate['test_kit_version_id'] : null;
            $autoAssignEnabled = (bool) ($commonTemplate['auto_assign_enabled'] ?? true);
            $notificationPolicy = $commonTemplate['notification_policy'] ?? null;

            foreach ($sessionsData as $index => $data) {
                $roomId = (int) ($data['room_id'] ?? 0);
                $room = $rooms->get($roomId);
                if ($room === null) {
                    throw ValidationException::withMessages([
                        "sessions.{$index}.room_id" => "Select an available room in your institution.",
                    ]);
                }

                $arrangement = ! empty($data['seating_arrangement_id'])
                    ? SeatingArrangement::query()->find((int) $data['seating_arrangement_id'])
                    : null;

                try {
                    $session = $this->createSessionAction->handle(
                        $cycle,
                        $room,
                        (string) $data['code'],
                        (string) $data['starts_at'],
                        (string) $data['effective_end_at'],
                        $actor,
                        $seatingMode,
                        null,
                        $arrangement,
                        $notificationPolicy,
                        testKitVersionId: $testKitVersionId,
                        autoAssignEnabled: $autoAssignEnabled,
                    );
                } catch (ValidationException $exception) {
                    $mapped = [];
                    foreach ($exception->errors() as $field => $messages) {
                        $mapped["sessions.{$index}.{$field}"] = $messages;
                    }
                    throw ValidationException::withMessages($mapped);
                } catch (RuntimeException $exception) {
                    throw ValidationException::withMessages([
                        "sessions.{$index}.schedule" => $exception->getMessage(),
                    ]);
                }

                $created->push($session);
            }
            $this->recordAuditEvent->handle('exam.sessions_batch_created', [
                'academic_cycle_id' => $cycle->id,
                'count' => $created->count(),
                'session_ids' => $created->pluck('id')->all(),
            ], (string) $actor->id);

            return $created;
        });
    }
}
