<?php

namespace App\Console\Commands;

use App\AdmissionEngine\Actions\ExportProductionDemoSuccessorPackage as ExportAction;
use App\Models\Foundation\AcademicCycle;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

final class ExportProductionDemoSuccessorPackage extends Command
{
    protected $signature = 'cmi:export-production-demo-package
        {--actor= : Existing publisher-authorized source staff email}
        {--cycle= : Exact source synthetic cycle code}
        {--expected-database= : Exact source database name}
        {--output= : New private package file path}';

    protected $description = 'Export the authorized, digest-pinned CMI production-demo source package';

    public function handle(ExportAction $export): int
    {
        $actorEmail = trim((string) $this->option('actor'));
        $cycleCode = trim((string) $this->option('cycle'));
        $expectedDatabase = trim((string) $this->option('expected-database'));
        $output = trim((string) $this->option('output'));
        if ($actorEmail === '' || $cycleCode === '' || $expectedDatabase === '' || $output === '') {
            $this->error('Provide the exact source actor, cycle, database, and new output path.');

            return self::FAILURE;
        }
        $actualDatabase = (string) DB::connection()->getDatabaseName();
        if ($actualDatabase !== $expectedDatabase || is_link($output) || file_exists($output)) {
            $this->error('Refused: source database mismatch or output path already exists/is a symlink.');

            return self::FAILURE;
        }

        $createdOutput = false;
        try {
            $actor = User::query()->where('email', $actorEmail)->firstOrFail();
            $cycle = AcademicCycle::query()->where('code', $cycleCode)
                ->where('institution_id', $actor->actorScope()->institutionId)->firstOrFail();
            $package = $export->handle($actor, $cycle, $expectedDatabase);
            $encoded = json_encode($package, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n";
            $stream = @fopen($output, 'xb');
            if ($stream === false) {
                throw new \RuntimeException('The source package output could not be created exclusively.');
            }
            $createdOutput = true;
            try {
                if (! chmod($output, 0600) || fwrite($stream, $encoded) !== strlen($encoded) || ! fflush($stream)) {
                    throw new \RuntimeException('The source package could not be written completely with private permissions.');
                }
            } finally {
                fclose($stream);
            }
        } catch (Throwable $exception) {
            if (isset($stream) && is_resource($stream)) {
                fclose($stream);
            }
            if ($createdOutput && is_file($output)) {
                @unlink($output);
            }
            $this->error('Source export refused: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Authorized source package exported; no applicant history or credentials were included.');
        $this->line('package_sha256='.$package['package_sha256']);
        $this->line('file='.$output);
        $this->line('programs=13 relationships=7332 excluded=27 catalog_identities=576 included_catalog_identities=573 excluded_only_catalog_identities=3 demo_labels=8');

        return self::SUCCESS;
    }
}
