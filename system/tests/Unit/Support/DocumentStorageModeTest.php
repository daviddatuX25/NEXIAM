<?php

declare(strict_types=1);

use App\Support\Media\DocumentStorageMode;
use Illuminate\Support\Facades\DB;

function configureDocumentStorageConnection(string $driver, string $database): void
{
    DB::purge();
    config([
        'database.default' => 'document-mode-test',
        'database.connections.document-mode-test' => [
            'driver' => $driver,
            'database' => $database,
            'host' => '127.0.0.1',
            'port' => 5432,
            'username' => 'document-mode-test',
            'password' => '',
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'prefer',
        ],
    ]);
}

function configureDocumentStorageFlags(bool $enabled, bool $syntheticDevelopment, bool $production): void
{
    config([
        'document_storage.enabled' => $enabled,
        'document_storage.synthetic_development_enabled' => $syntheticDevelopment,
        'document_storage.production_enabled' => $production,
    ]);
}

beforeEach(function (): void {
    app()->detectEnvironment(fn (): string => 'testing');
    configureDocumentStorageFlags(false, false, false);
});

afterEach(function (): void {
    DB::purge();
});

test('document mode is disabled by default', function (): void {
    configureDocumentStorageConnection('pgsql', 'document_submission_demo');

    expect(DocumentStorageMode::isDedicatedProduction())->toBeFalse()
        ->and(DocumentStorageMode::enabled())->toBeFalse();
});

test('production mode is enabled only for its exact dedicated postgres database', function (): void {
    app()->detectEnvironment(fn (): string => 'production');
    configureDocumentStorageConnection('pgsql', 'document_submission_demo');
    configureDocumentStorageFlags(true, false, true);

    expect(DocumentStorageMode::isDedicatedProduction())->toBeTrue()
        ->and(DocumentStorageMode::enabled())->toBeTrue()
        ->and(DocumentStorageMode::allowsSyntheticSampleContent())->toBeFalse();
});

test('the shared public database remains denied in production', function (): void {
    app()->detectEnvironment(fn (): string => 'production');
    configureDocumentStorageConnection('pgsql', 'nexiam_public_ispsc_20261016');
    configureDocumentStorageFlags(true, false, true);

    expect(DocumentStorageMode::isDedicatedProduction())->toBeFalse()
        ->and(DocumentStorageMode::enabled())->toBeFalse();
});

test('production mode requires the production flag and storage enablement', function (bool $enabled, bool $production): void {
    app()->detectEnvironment(fn (): string => 'production');
    configureDocumentStorageConnection('pgsql', 'document_submission_demo');
    configureDocumentStorageFlags($enabled, true, $production);

    expect(DocumentStorageMode::isDedicatedProduction())->toBeFalse()
        ->and(DocumentStorageMode::enabled())->toBeFalse();
})->with([
    'storage disabled' => [false, true],
    'production disabled' => [true, false],
]);

test('production mode is not enabled in testing', function (): void {
    configureDocumentStorageConnection('pgsql', 'document_submission_demo');
    configureDocumentStorageFlags(true, false, true);

    expect(DocumentStorageMode::isDedicatedProduction())->toBeFalse()
        ->and(DocumentStorageMode::enabled())->toBeFalse();
});

test('the isolated private development database remains available in testing', function (): void {
    configureDocumentStorageConnection('pgsql', 'document_submission');
    configureDocumentStorageFlags(true, true, false);
    expect(DocumentStorageMode::isDedicatedProduction())->toBeFalse()
        ->and(DocumentStorageMode::enabled())->toBeTrue()
        ->and(DocumentStorageMode::allowsSyntheticSampleContent())->toBeTrue();
});

test('an unapproved environment is denied', function (): void {
    app()->detectEnvironment(fn (): string => 'staging');
    configureDocumentStorageConnection('pgsql', 'document_submission_demo');
    configureDocumentStorageFlags(true, true, true);

    expect(DocumentStorageMode::isDedicatedProduction())->toBeFalse()
        ->and(DocumentStorageMode::enabled())->toBeFalse();
});

test('private sqlite in-memory test mode remains available', function (): void {
    configureDocumentStorageConnection('sqlite', ':memory:');
    configureDocumentStorageFlags(true, true, false);

    expect(DB::connection()->getDriverName())->toBe('sqlite')
        ->and(DB::connection()->getDatabaseName())->toBe(':memory:')
        ->and(DocumentStorageMode::isDedicatedProduction())->toBeFalse()
        ->and(DocumentStorageMode::enabled())->toBeTrue();
});
