<?php

use App\Foundation\Support\HandoffSeedTarget;
use Database\Seeders\CmiBenchmarkDefaultsSeeder;
use Illuminate\Support\Facades\DB;

test('handoff target rejects PostgreSQL read and write split overrides', function (string $split): void {
    $oldDefault = config('database.default');
    $oldAppEnv = config('app.env');
    $oldPgsql = config('database.connections.pgsql');
    $names = [
        'NEXIAM_HANDOFF_SEED_ENABLED', 'NEXIAM_HANDOFF_SEED_DATABASE', 'NEXIAM_HANDOFF_SEED_HOST',
        'NEXIAM_HANDOFF_SEED_PORT', 'NEXIAM_HANDOFF_SEED_USER', 'NEXIAM_HANDOFF_SEED_CONFIRM',
        'NEXIAM_HANDOFF_SEED_INSTITUTION_CODE', 'DB_DATABASE', 'DB_URL',
    ];
    $environment = [];
    foreach ($names as $name) {
        $environment[$name] = getenv($name);
    }

    try {
        $database = 'nexiam_handoff_split_guard';
        $host = (string) ($oldPgsql['host'] ?? 'localhost');
        $port = (string) ($oldPgsql['port'] ?? '5432');
        $user = (string) ($oldPgsql['username'] ?? 'handoff_test');
        $config = [...$oldPgsql, 'database' => $database, 'host' => $host, 'port' => $port, 'username' => $user, 'url' => null,
            'read' => [], 'write' => [], $split => ['host' => 'different-host']];
        DB::purge('pgsql');
        config(['app.env' => 'production', 'database.default' => 'pgsql', 'database.connections.pgsql' => $config]);
        foreach ([
            'NEXIAM_HANDOFF_SEED_ENABLED' => '1', 'NEXIAM_HANDOFF_SEED_DATABASE' => $database,
            'NEXIAM_HANDOFF_SEED_HOST' => $host, 'NEXIAM_HANDOFF_SEED_PORT' => $port,
            'NEXIAM_HANDOFF_SEED_USER' => $user, 'NEXIAM_HANDOFF_SEED_CONFIRM' => 'preserve-edits-inactive-unpublished',
            'NEXIAM_HANDOFF_SEED_INSTITUTION_CODE' => 'SYN-INST-001', 'DB_DATABASE' => $database, 'DB_URL' => '',
        ] as $name => $value) {
            putenv($name.'='.$value);
        }

        expect(fn () => HandoffSeedTarget::assertVerified())->toThrow(RuntimeException::class, 'Handoff seed target refused');
    } finally {
        DB::purge('pgsql');
        config(['app.env' => $oldAppEnv, 'database.default' => $oldDefault, 'database.connections.pgsql' => $oldPgsql]);
        foreach ($environment as $name => $value) {
            $value === false ? putenv($name) : putenv($name.'='.$value);
        }
    }
})->with(['read', 'write']);

test('handoff target rejects stale resolved PostgreSQL connection pins before connecting', function (): void {
    $oldDefault = config('database.default');
    $oldAppEnv = config('app.env');
    $oldPgsql = config('database.connections.pgsql');
    $names = [
        'NEXIAM_HANDOFF_SEED_ENABLED', 'NEXIAM_HANDOFF_SEED_DATABASE', 'NEXIAM_HANDOFF_SEED_HOST',
        'NEXIAM_HANDOFF_SEED_PORT', 'NEXIAM_HANDOFF_SEED_USER', 'NEXIAM_HANDOFF_SEED_CONFIRM',
        'NEXIAM_HANDOFF_SEED_INSTITUTION_CODE', 'DB_DATABASE', 'DB_URL',
    ];
    $environment = [];
    foreach ($names as $name) {
        $environment[$name] = getenv($name);
    }

    try {
        $database = 'nexiam_handoff_stale_guard';
        $port = (string) ($oldPgsql['port'] ?? '5432');
        $user = (string) ($oldPgsql['username'] ?? 'handoff_test');
        $initial = [...$oldPgsql, 'database' => $database, 'host' => 'old-host', 'port' => $port, 'username' => $user, 'url' => null,
            'read' => [], 'write' => []];
        DB::purge('pgsql');
        config(['app.env' => 'production', 'database.default' => 'pgsql', 'database.connections.pgsql' => $initial]);
        DB::connection('pgsql');
        config(['database.connections.pgsql.host' => 'pinned-host']);
        foreach ([
            'NEXIAM_HANDOFF_SEED_ENABLED' => '1', 'NEXIAM_HANDOFF_SEED_DATABASE' => $database,
            'NEXIAM_HANDOFF_SEED_HOST' => 'pinned-host', 'NEXIAM_HANDOFF_SEED_PORT' => $port,
            'NEXIAM_HANDOFF_SEED_USER' => $user, 'NEXIAM_HANDOFF_SEED_CONFIRM' => 'preserve-edits-inactive-unpublished',
            'NEXIAM_HANDOFF_SEED_INSTITUTION_CODE' => 'SYN-INST-001', 'DB_DATABASE' => $database, 'DB_URL' => '',
        ] as $name => $value) {
            putenv($name.'='.$value);
        }

        expect(fn () => HandoffSeedTarget::assertVerified())->toThrow(RuntimeException::class, 'Handoff seed target refused');
    } finally {
        DB::purge('pgsql');
        config(['app.env' => $oldAppEnv, 'database.default' => $oldDefault, 'database.connections.pgsql' => $oldPgsql]);
        foreach ($environment as $name => $value) {
            $value === false ? putenv($name) : putenv($name.'='.$value);
        }
    }
});

test('handoff target rejects noncanonical enable values and incomplete production pins before database writes', function (string $enabled): void {
    $oldEnvironment = config('app.env');
    $names = [
        'NEXIAM_HANDOFF_SEED_ENABLED', 'NEXIAM_HANDOFF_SEED_DATABASE', 'NEXIAM_HANDOFF_SEED_HOST',
        'NEXIAM_HANDOFF_SEED_PORT', 'NEXIAM_HANDOFF_SEED_USER', 'NEXIAM_HANDOFF_SEED_CONFIRM',
        'NEXIAM_HANDOFF_SEED_INSTITUTION_CODE', 'DB_DATABASE', 'DB_URL',
    ];
    $environment = [];
    foreach ($names as $name) {
        $environment[$name] = getenv($name);
    }

    try {
        config(['app.env' => 'production', 'database.default' => 'sqlite']);
        putenv('NEXIAM_HANDOFF_SEED_ENABLED='.$enabled);
        putenv('DB_URL');
        expect(HandoffSeedTarget::isRequested())->toBeTrue();
        expect(fn () => HandoffSeedTarget::assertVerified())->toThrow(RuntimeException::class, 'Handoff seed target refused');
    } finally {
        config(['app.env' => $oldEnvironment]);
        foreach ($environment as $name => $value) {
            $value === false ? putenv($name) : putenv($name.'='.$value);
        }
    }
})->with(['true', '0']);

test('CMI defaults rejects a PostgreSQL target with an unbound host before connecting', function (): void {
    $oldDefault = config('database.default');
    $oldPgsql = config('database.connections.pgsql');
    $environmentNames = [
        'NEXIAM_CMI_BENCHMARK_DEFAULTS',
        'NEXIAM_CMI_BENCHMARK_DATABASE',
        'NEXIAM_CMI_BENCHMARK_HOST',
        'NEXIAM_CMI_BENCHMARK_PORT',
        'NEXIAM_CMI_BENCHMARK_USER',
        'DB_URL',
    ];
    $environment = [];
    foreach ($environmentNames as $name) {
        $environment[$name] = getenv($name);
    }

    try {
        $database = 'nexiam_cmi_unbound_guard_test';
        $host = (string) ($oldPgsql['host'] ?? 'localhost');
        $port = (string) ($oldPgsql['port'] ?? '5432');
        $user = (string) ($oldPgsql['username'] ?? 'cmi_test');
        config([
            'database.default' => 'pgsql',
            'database.connections.pgsql.database' => $database,
            'database.connections.pgsql.url' => null,
        ]);
        putenv('NEXIAM_CMI_BENCHMARK_DEFAULTS=1');
        putenv('NEXIAM_CMI_BENCHMARK_DATABASE='.$database);
        putenv('NEXIAM_CMI_BENCHMARK_HOST=unbound.invalid');
        putenv('NEXIAM_CMI_BENCHMARK_PORT='.$port);
        putenv('NEXIAM_CMI_BENCHMARK_USER='.$user);
        putenv('DB_URL');

        try {
            (new CmiBenchmarkDefaultsSeeder)->run();
            throw new RuntimeException('Expected mismatched PostgreSQL host binding to be refused.');
        } catch (RuntimeException $exception) {
            expect($exception->getMessage())->toContain('CMI defaults refused:');
        }
    } finally {
        DB::purge('pgsql');
        config(['database.default' => $oldDefault, 'database.connections.pgsql' => $oldPgsql]);
        foreach ($environment as $name => $value) {
            $value === false ? putenv($name) : putenv($name.'='.$value);
        }
    }
});
