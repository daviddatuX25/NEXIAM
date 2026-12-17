<?php

use App\Models\Foundation\Institution;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Filesystem\Path;

it('rejects unsafe recovery sources before clearing private files or refreshing the database', function (string $scenario): void {
    $archive = (string) config('seed.icat_answer_sheet.archive_path');
    $ledger = (string) config('seed.icat_answer_sheet.ledger_path');
    if ($scenario !== 'missing' && (! is_file($archive) || ! is_file($ledger))) {
        $this->markTestSkipped('Mount the private reviewed archive and ledger to exercise the reset path guard.');
    }
    $originalStorage = $this->app->storagePath();
    $sandbox = base_path('storage/framework/testing/reset-seed-'.Str::uuid());
    File::makeDirectory($sandbox.'/app/private', 0700, true);
    $marker = $sandbox.'/app/private/retained-material.txt';
    File::put($marker, 'Retain this private material on rejected reset.');
    $institution = Institution::query()->create(['code' => 'RESET-SOURCE-GUARD', 'name' => 'Retained institution']);

    try {
        $this->app->useStoragePath($sandbox);
        if ($scenario === 'missing') {
            config(['seed.icat_answer_sheet.archive_path' => $sandbox.'/missing.zip']);
        } else {
            symlink(dirname($archive), $sandbox.'/app/private/archive-vault');
            symlink(dirname($ledger), $sandbox.'/app/private/ledger-vault');
            config([
                'seed.icat_answer_sheet.archive_path' => Path::makeRelative($sandbox.'/app/private/archive-vault/'.basename($archive), getcwd()),
                'seed.icat_answer_sheet.ledger_path' => Path::makeRelative($sandbox.'/app/private/ledger-vault/'.basename($ledger), getcwd()),
            ]);
        }

        $this->artisan('foundation:reset', ['--force' => true])->assertExitCode(1);

        expect(File::get($marker))->toBe('Retain this private material on rejected reset.')
            ->and(Institution::query()->whereKey($institution->id)->exists())->toBeTrue();
        if ($scenario !== 'missing') {
            expect(hash_file('sha256', (string) config('seed.icat_answer_sheet.archive_path')))->toBe(hash_file('sha256', $archive))
                ->and(hash_file('sha256', (string) config('seed.icat_answer_sheet.ledger_path')))->toBe(hash_file('sha256', $ledger));
        }
    } finally {
        $this->app->useStoragePath($originalStorage);
        File::deleteDirectory($sandbox);
    }
})->with(['missing', 'relative-in-private-vault']);
