<?php

declare(strict_types=1);

namespace App\Console\Commands\Admission;

use App\Admission\Actions\PurgeTestApplicant;
use Illuminate\Console\Command;

final class PurgeApplicantCommand extends Command
{
    protected $signature = 'admissions:purge-applicant
        {target? : Applicant reference code (e.g. APP-...), AdmissionAttempt ID, or email address}
        {--cycle= : Optional academic cycle code filter when matching by email}
        {--apply : Permanently purge the matched applicant attempt(s), history trails, and private files}
        {--force : Skip interactive confirmation when running with --apply}';

    protected $description = 'Dry-run or permanently purge a test/fake applicant submission and its dependent records and audit trails.';

    public function handle(PurgeTestApplicant $purge): int
    {
        $target = trim((string) ($this->argument('target') ?? ''));
        if ($target === '') {
            $this->info('NEXIAM Applicant Purge (Dry-Run First)');
            $this->line('Usage:');
            $this->line('  php artisan admissions:purge-applicant <reference_code|attempt_id|email> [--cycle=CODE]');
            $this->line('  php artisan admissions:purge-applicant <reference_code|attempt_id|email> --apply --force');

            return self::SUCCESS;
        }

        $cycle = $this->option('cycle');
        $cycleCode = is_string($cycle) && trim($cycle) !== '' ? trim($cycle) : null;
        $preview = $purge->preview($target, $cycleCode);

        if (! $preview['matched']) {
            $this->warn("No matching applicant record found for [{$target}]".($cycleCode !== null ? " in cycle [{$cycleCode}]" : '').'.');

            return self::FAILURE;
        }

        $this->table(
            ['ID', 'Reference', 'Cycle', 'Status', 'Name', 'Email'],
            array_map(static fn (array $row): array => [
                $row['id'],
                $row['reference_code'],
                $row['cycle'],
                $row['status'],
                $row['name'],
                $row['email'],
            ], $preview['attempts']),
        );

        $this->line('Related records & files matched:');
        foreach ($preview['counts'] as $bucket => $count) {
            $this->line("  - {$bucket}: {$count}");
        }

        if (! $this->option('apply')) {
            $this->info('Dry-run complete (no records modified). Re-run with --apply --force to permanently purge.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm('Permanently delete the matched applicant record(s), history trails, and files?')) {
            $this->warn('Aborted. No records were modified.');

            return self::FAILURE;
        }

        $result = $purge->purge($target, $cycleCode);

        $this->info('Applicant record(s) permanently purged:');
        foreach ($result['deleted'] as $table => $count) {
            $this->line("  - {$table}: {$count} deleted");
        }
        $this->line("  - private storage files removed: {$result['files_removed']}");

        return self::SUCCESS;
    }
}
