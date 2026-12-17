<?php

namespace App\Console\Commands\Foundation;

use Database\Seeders\IcatRealMaterialsSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Filesystem\Path;

class ResetCommand extends Command
{
    protected $signature = 'foundation:reset {--force : Required safety latch for destructive reset}';

    protected $description = 'Reset the greenfield database and private runtime storage, then restore the recovered-sheet baseline';

    public function handle(): int
    {
        if (! $this->option('force')) {
            $this->error('Refusing to reset without --force.');

            return self::FAILURE;
        }

        if (config('database.default') !== 'pgsql' && ! app()->environment('testing')) {
            $this->error('foundation:reset only targets the greenfield pgsql connection outside testing.');

            return self::FAILURE;
        }

        $legacyHints = [
            config('database.connections.pgsql.database'),
            config('database.connections.pgsql.host'),
        ];

        foreach ($legacyHints as $hint) {
            if (is_string($hint) && str_contains(strtolower($hint), 'legacy')) {
                $this->error('Refusing to reset a connection that looks legacy-scoped.');

                return self::FAILURE;
            }
        }

        try {
            IcatRealMaterialsSeeder::validateSources();
        } catch (\RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $privateRoot = storage_path('app/private');
        $resolvedRoot = rtrim(realpath($privateRoot) ?: $privateRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        foreach (['archive_path', 'ledger_path'] as $sourceKey) {
            $sourcePath = Path::makeAbsolute((string) config('seed.icat_answer_sheet.'.$sourceKey), getcwd());
            $resolvedSource = realpath($sourcePath) ?: $sourcePath;
            $parentResolvedSource = (realpath(dirname($sourcePath)) ?: dirname($sourcePath)).DIRECTORY_SEPARATOR.basename($sourcePath);
            if (str_starts_with($sourcePath, rtrim($privateRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)
                || str_starts_with($resolvedSource, $resolvedRoot)
                || str_starts_with($parentResolvedSource, $resolvedRoot)) {
                $this->error('Move the reviewed ICAT seed sources outside app/private before resetting; that directory is cleared by this command.');

                return self::FAILURE;
            }
        }

        File::ensureDirectoryExists($privateRoot);
        File::cleanDirectory($privateRoot);
        Storage::disk('local')->makeDirectory('foundation');

        $this->info('Refreshing greenfield schema...');
        Artisan::call('migrate:fresh', ['--force' => true, '--seed' => true]);
        $this->line(Artisan::output());


        $this->info('Greenfield database and private storage reset complete.');

        return self::SUCCESS;
    }
}
