<?php

declare(strict_types=1);

namespace App\Console\Commands\Examination;

use App\Scheduling\Actions\RecoverPendingPostSubmitAutoAssigns;
use Illuminate\Console\Command;

final class RecoverPostSubmitAutoAssignsCommand extends Command
{
    protected $signature = 'exams:recover-post-submit-auto-assign {--limit=100 : Maximum stranded operations to enqueue per run}';

    protected $description = 'Recover persisted post-submission exam auto-assignment intents whose queue enqueue was interrupted.';

    public function handle(RecoverPendingPostSubmitAutoAssigns $recover): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $count = $recover->handle($limit);
        $this->info("Dispatched {$count} pending post-submission exam auto-assignment operation(s).");

        return self::SUCCESS;
    }
}
