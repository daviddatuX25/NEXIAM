<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Consultation\Actions\ReconcileDisabledOnlineConsultations;
use App\Models\Consultation\ConsultationEncounter;
use App\Models\Foundation\AcademicCycle;
use Illuminate\Console\Command;
use Throwable;

final class ReconcileDisabledOnlineConsultationsCommand extends Command
{
    protected $signature = 'consultation:reconcile-disabled-online';

    protected $description = 'Fence disabled online consultations and retry pending authenticated room closes.';

    public function handle(ReconcileDisabledOnlineConsultations $reconciliation): int
    {
        if (config('jitsi.online_consultation_enabled') !== false) {
            $this->error('Online consultation is enabled; no reconciliation was performed.');

            return self::FAILURE;
        }

        foreach (AcademicCycle::query()->orderBy('id')->get() as $cycle) {
            try {
                $reconciliation->handle($cycle);
            } catch (Throwable $exception) {
                report($exception);
                $this->error("Reconciliation failed for academic cycle {$cycle->getKey()}; no disconnected state is claimed.");

                return self::FAILURE;
            }
        }

        $remainingOnlineEncounters = ConsultationEncounter::query()
            ->where('medium', ConsultationEncounter::MEDIUM_ONLINE)
            ->where(function ($query): void {
                $query->whereIn('status', [
                    ConsultationEncounter::STATUS_INVITED,
                    ConsultationEncounter::STATUS_WAITING,
                    ConsultationEncounter::STATUS_IN_PROGRESS,
                    ConsultationEncounter::STATUS_OUTCOME_RECORDED,
                ])->orWhere('media_close_status', ConsultationEncounter::MEDIA_CLOSE_STATUS_PENDING);
            })
            ->count();

        if ($remainingOnlineEncounters > 0) {
            $this->error("{$remainingOnlineEncounters} online consultation encounter(s) remain active or pending; reconciliation is incomplete.");

            return self::FAILURE;
        }

        $this->info("{$remainingOnlineEncounters} online consultation encounter(s) remain active or pending.");

        return self::SUCCESS;
    }
}
