<?php

declare(strict_types=1);

namespace App\Consultation\Actions;

use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Consultation\ConsultationEncounter;
use App\Models\Foundation\AcademicCycle;
use App\Scheduling\AssignmentPlanningMutex;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class ReconcileDisabledOnlineConsultations
{
    private const FENCED_STATUSES = [
        ConsultationEncounter::STATUS_INVITED,
        ConsultationEncounter::STATUS_WAITING,
        ConsultationEncounter::STATUS_IN_PROGRESS,
        ConsultationEncounter::STATUS_OUTCOME_RECORDED,
    ];

    public function __construct(
        private readonly AssignmentPlanningMutex $planningMutex,
        private readonly DispatchPendingConsultationMediaCloses $mediaCloses,
        private readonly RecordAuditEvent $audit,
    ) {}

    /**
     * Fence online encounters in one cycle, retry pending room termination, and return the
     * number of encounters still pending. Pending generations are stable across retries.
     */
    public function handle(AcademicCycle $cycle): int
    {
        if (config('jitsi.online_consultation_enabled') !== false) {
            throw new RuntimeException('Online consultation must be disabled before reconciliation.');
        }

        $pendingEncounterIds = $this->planningMutex->run(
            AssignmentPlanningMutex::DOMAIN_CONSULTATION,
            (int) $cycle->getKey(),
            function () use ($cycle): array {
                return DB::transaction(function () use ($cycle): array {
                    AcademicCycle::query()->lockForUpdate()->findOrFail($cycle->getKey());

                    $encounters = ConsultationEncounter::query()
                        ->where('institution_id', $cycle->institution_id)
                        ->where('medium', ConsultationEncounter::MEDIUM_ONLINE)
                        ->whereHas('admissionAttempt', fn ($query) => $query->where('academic_cycle_id', $cycle->getKey()))
                        ->where(function ($query): void {
                            $query->whereIn('status', self::FENCED_STATUSES)
                                ->orWhere('media_close_status', ConsultationEncounter::MEDIA_CLOSE_STATUS_PENDING);
                        })
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get();

                    $pendingIds = [];
                    foreach ($encounters as $encounter) {
                        if (in_array($encounter->status, self::FENCED_STATUSES, true)
                            && $encounter->media_close_status !== ConsultationEncounter::MEDIA_CLOSE_STATUS_PENDING) {
                            $changes = [
                                'schedule_generation' => (int) $encounter->schedule_generation + 1,
                                'media_close_status' => ConsultationEncounter::MEDIA_CLOSE_STATUS_PENDING,
                            ];
                            if ($encounter->status !== ConsultationEncounter::STATUS_OUTCOME_RECORDED) {
                                $changes['status'] = ConsultationEncounter::STATUS_CLOSED_WITHOUT_OUTCOME;
                                $changes['closed_at'] = now();
                                $changes['close_reason'] = 'Online consultation disabled by deployment configuration';
                            }
                            $encounter->update($changes);
                            $this->audit->handle('consultation.online_encounter_fenced', [
                                'academic_cycle_id' => (int) $cycle->getKey(),
                                'encounter_id' => (int) $encounter->getKey(),
                                'schedule_generation' => (int) $encounter->schedule_generation,
                                'reason' => 'Online consultation disabled by deployment configuration',
                            ], 'system:consultation-disable-reconciliation');
                        }

                        if ($encounter->media_close_status === ConsultationEncounter::MEDIA_CLOSE_STATUS_PENDING) {
                            $pendingIds[] = (int) $encounter->getKey();
                        }
                    }

                    return $pendingIds;
                });
            },
        );

        $this->mediaCloses->handle($pendingEncounterIds);

        return ConsultationEncounter::query()
            ->whereIn('id', $pendingEncounterIds)
            ->where('media_close_status', ConsultationEncounter::MEDIA_CLOSE_STATUS_PENDING)
            ->count();
    }
}
