<?php

namespace App\AdmissionEngine\Support;

use App\AdmissionEngine\Exceptions\CmiPreparationUnavailable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final readonly class CmiPreparationBudget
{
    public function assertEnabledAndCompatible(): void
    {
        $queue = config('queue.connections.cmi-preparation');
        $queueDatabaseConnection = is_array($queue) ? ($queue['connection'] ?? config('database.default')) : null;
        $queueTable = is_array($queue) ? ($queue['table'] ?? 'jobs') : null;
        $providerTimeout = (float) config('admission_engine.tabfm_regression.timeout_seconds', 0);
        $connectTimeout = (float) config('admission_engine.tabfm_regression.connect_timeout_seconds', 0);
        $commandDeadline = (int) config('admission_engine.tabfm_regression.command_deadline_seconds', 0);

        if (config('admission_engine.cmi_preparation.enabled') !== true
            || config('admission_engine.cmi_enabled') !== true
            || config('admission_engine.tabfm_regression.execution_enabled') !== true
            || (int) config('admission_engine.cmi_preparation.consumers') !== 1
            || (int) config('admission_engine.cmi_preparation.job_timeout_seconds') !== 210
            || (int) config('admission_engine.cmi_preparation.worker_timeout_seconds') !== 240
            || (float) config('admission_engine.cmi_preparation.provider_timeout_seconds') !== 120.0
            || (int) config('admission_engine.cmi_preparation.command_deadline_seconds') !== 180
            || $providerTimeout !== 120.0
            || $connectTimeout <= 0.0
            || $connectTimeout > $providerTimeout
            || $commandDeadline !== 180
            || ! is_array($queue)
            || ($queue['driver'] ?? null) !== 'database'
            || (int) ($queue['retry_after'] ?? 0) <= 240
            || ($queue['after_commit'] ?? null) !== true
            || ! is_string($queueDatabaseConnection)
            || $queueDatabaseConnection !== DB::connection()->getName()
            || ! is_string($queueTable)
            || ! Schema::connection($queueDatabaseConnection)->hasTable($queueTable)) {
            throw new CmiPreparationUnavailable('CMI preparation is disabled or its execution budgets and transactional queue connection are incompatible.');
        }
    }

    public function assertAtomicDispatchContext(): void
    {
        $this->assertEnabledAndCompatible();
        if (DB::transactionLevel() < 1) {
            throw new CmiPreparationUnavailable('CMI preparation work and its queue job must be inserted in one database transaction.');
        }
    }
}
