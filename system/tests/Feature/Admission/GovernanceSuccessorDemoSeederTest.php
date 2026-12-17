<?php

use Symfony\Component\Process\Process;

function governanceSuccessorDemoChild(string $mode, string $database, string $environment = 'testing', ?string $connectionPath = null, string $databaseUrl = '', ?string $configuredPath = null): array
{
    $code = <<<'PHP'
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$mode = getenv('NEXIAM_TEST_MODE');
$database = getenv('DB_DATABASE');
$assert = static function (bool $condition, string $message): void { if (! $condition) { throw new RuntimeException($message); } };
if (str_starts_with($mode, 'guard')) {
    if ($mode === 'guard-effective') {
        Illuminate\Support\Facades\DB::connection();
        config(['database.connections.sqlite.database' => getenv('NEXIAM_TEST_CONFIGURED_DATABASE')]);
    }
    config(['admission_engine.successor_authoring_enabled' => $mode !== 'guard-authoring', 'admission_engine.synthetic_generation_enabled' => $mode !== 'guard-flags']);
    try { (new Database\Seeders\GovernanceSuccessorDemoSeeder)->run(); throw new RuntimeException('Expected refusal.'); }
    catch (RuntimeException $e) {
        $prefix = in_array($mode, ['guard-flags', 'guard-authoring'], true) ? 'Successor demo requires both' : 'Successor demo refused:';
        $assert(str_starts_with($e->getMessage(), $prefix), 'Unexpected refusal instead of the requested guard: '.$e->getMessage());
    }
    echo json_encode(['refused' => true]);
    exit(0);
}
$connection = Illuminate\Support\Facades\DB::connection();
$assert($app->environment('testing') && $connection->getDriverName() === 'sqlite'
    && $connection->getDatabaseName() === $database && realpath($database) === $database
    && dirname($database) === '/tmp' && str_starts_with($database, '/tmp/nexiam-governance-'),
    'Refusing fixture migration outside the exact owned SQLite target.');
$assert((int) $connection->scalar("SELECT count(*) FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'") === 0,
    'Fixture migration requires the newly created empty target.');
Illuminate\Support\Facades\Artisan::call('migrate:fresh', ['--database' => 'sqlite', '--force' => true]);
putenv('NEXIAM_GOVERNANCE_DEMO_DATABASE='.$database);
putenv('NEXIAM_GOVERNANCE_DEMO_RANGE_AUTHORING=0');
(new Database\Seeders\GovernanceDemoSeeder)->run();
(new Database\Seeders\DepartmentSeeder)->run();
config(['admission_engine.successor_authoring_enabled' => true, 'admission_engine.synthetic_generation_enabled' => true]);
$program = App\Models\Foundation\Program::query()->where('code', 'BSIT')->firstOrFail();
$cycle = App\Models\Foundation\AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
$actor = App\Models\User::query()->where('email', 'guidance.governance@nexiam.test')->firstOrFail();
if ($mode === 'partial') {
    app(App\AdmissionEngine\Actions\StartBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle,
        'Synthetic successor software fixture only; not an institutional benchmark.', 'gov-successor-demo-start-v1');
    $metrics = ['gwa', 'LOGIC', 'PROFILE_VERBAL', 'PROFILE_QUANT', 'SPATIAL', 'MEMORY', 'LANGUAGE'];
    $content = ['categories' => [], 'weights' => array_fill_keys([...$metrics, 'education_fit'], 0.125)];
    foreach (['not', 'less', 'good', 'highly'] as $i => $category) { foreach ($metrics as $metric) { $content['categories'][$category][$metric] = ['from' => $i * 10, 'to' => ($i + 1) * 10]; } }
    app(App\AdmissionEngine\Actions\SaveBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, $content, 1,
        'Synthetic successor software fixture source; toy ranges and weights only.', 'gov-successor-demo-source-v1');
    (new Database\Seeders\GovernanceSuccessorDemoSeeder)->run();
    $draft = App\Models\Admission\AdmissionBenchmarkDraft::query()->where('program_id', $program->id)->where('academic_cycle_id', $cycle->id)->where('draft_protocol', 'incomplete_successor')->firstOrFail();
    $assert((int) $draft->current_version === 3, 'Source-stage retry did not finish at version 3.');
    echo json_encode(['status' => 'partial-stage-resumed']); exit(0);
}
if ($mode === 'unrelated') {
    app(App\AdmissionEngine\Actions\StartBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle,
        'Unrelated user draft.', 'unrelated-start-key');
    $snapshot = static fn (): string => json_encode([
        Illuminate\Support\Facades\DB::table('admission_benchmark_drafts')->orderBy('id')->get(),
        Illuminate\Support\Facades\DB::table('admission_benchmark_revisions')->orderBy('id')->get(),
        Illuminate\Support\Facades\DB::table('operations')->orderBy('id')->get(),
    ], JSON_THROW_ON_ERROR);
    $before = $snapshot();
    try { (new Database\Seeders\GovernanceSuccessorDemoSeeder)->run(); throw new RuntimeException('Expected unrelated draft refusal.'); }
    catch (RuntimeException $e) {
        $assert($e->getMessage() === 'Successor draft is not owned by the exact fixture start receipt; skipping it.', 'Wrong unrelated-draft refusal: '.$e->getMessage());
    }
    $assert($snapshot() === $before, 'Rejected unrelated draft, revisions or receipts were modified.');
    echo json_encode(['status' => 'unrelated-draft-preserved']); exit(0);
}
$cycleActivation = App\Models\Admission\AdmissionBenchmarkActivation::currentForCycle((int) $cycle->id);
$digests = Illuminate\Support\Facades\DB::table('admission_benchmark_sets')->orderBy('id')->pluck('content_sha256', 'id')->all();
(new Database\Seeders\GovernanceSuccessorDemoSeeder)->run();
$draft = App\Models\Admission\AdmissionBenchmarkDraft::query()->where('program_id', $program->id)->where('academic_cycle_id', $cycle->id)->where('draft_protocol', 'incomplete_successor')->firstOrFail();
$revisionCount = App\Models\Admission\AdmissionBenchmarkRevision::query()->count();
$current = App\Models\Admission\AdmissionBenchmarkRevision::query()->where('draft_id', $draft->id)->where('version', $draft->current_version)->firstOrFail();
$assert($current->authoring_version === 'successor-json-v4' && count($current->content['profiles']) === 13, 'Successor fixture content is incomplete.');
(new Database\Seeders\GovernanceSuccessorDemoSeeder)->run();
$assert(App\Models\Admission\AdmissionBenchmarkRevision::query()->count() === $revisionCount, 'Rerun created another revision.');
$assert(App\Models\Admission\AdmissionBenchmarkActivation::currentForCycle((int) $cycle->id)->id === $cycleActivation->id, 'Predecessor activation changed.');
$assert(Illuminate\Support\Facades\DB::table('admission_benchmark_sets')->orderBy('id')->pluck('content_sha256', 'id')->all() === $digests, 'Predecessor digests changed.');
$current = App\Models\Admission\AdmissionBenchmarkRevision::query()->where('draft_id', $draft->id)->where('version', $draft->current_version)->firstOrFail();
$changed = $current->content;
$changed['profiles']['d4f2047e-4103-5a6f-a001-000000000000']['name'] = 'User-edited proposal';
$saved = app(App\AdmissionEngine\Actions\SaveBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, $changed, (int) $current->version,
    'Preserve user edit.', 'gov-successor-demo-user-edit-v1');
$afterEdit = App\Models\Admission\AdmissionBenchmarkRevision::query()->count();
try { (new Database\Seeders\GovernanceSuccessorDemoSeeder)->run(); throw new RuntimeException('Expected edited draft refusal.'); }
catch (RuntimeException $e) { if ($e->getMessage() === 'Expected edited draft refusal.') { throw $e; } }
$assert(App\Models\Admission\AdmissionBenchmarkRevision::query()->count() === $afterEdit, 'Edited draft gained a revision.');
$assert($saved->fresh()->content['profiles']['d4f2047e-4103-5a6f-a001-000000000000']['name'] === 'User-edited proposal', 'User edit was lost.');
echo json_encode(['status' => 'rerun-and-edit-preserved', 'revisions' => $afterEdit]);
PHP;

    $process = new Process([PHP_BINARY, '-r', $code], dirname(__DIR__, 3), [
        'APP_ENV' => $environment,
        'APP_KEY' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
        'APP_CONFIG_CACHE' => $database.'.no-config.php',
        'CACHE_STORE' => 'array',
        'QUEUE_CONNECTION' => 'sync',
        'MAIL_MAILER' => 'array',
        'XIAM_ENABLED' => 'false',
        'ADMISSION_ENGINE_TABFM_DRIVER' => 'disabled',
        'BCRYPT_ROUNDS' => '4',
        'DB_CONNECTION' => $mode === 'guard-connection' ? 'pgsql' : 'sqlite',
        'DB_DATABASE' => $connectionPath ?? $database,
        'DB_URL' => $databaseUrl,
        'NEXIAM_GOVERNANCE_DEMO_DATABASE' => $configuredPath ?? ($mode === 'guard-optin-path' ? $database.'.different.sqlite' : ($connectionPath ?? $database)),
        'NEXIAM_GOVERNANCE_SUCCESSOR_DEMO' => $mode === 'guard-missing' ? '' : '1',
        'NEXIAM_TEST_MODE' => $mode,
        'NEXIAM_TEST_CONFIGURED_DATABASE' => $configuredPath ?? '',
    ]);
    $process->run();
    if (! $process->isSuccessful()) {
        throw new RuntimeException('Isolated successor fixture process failed: '.$process->getErrorOutput().' '.$process->getOutput());
    }

    return json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
}

function governanceSuccessorDemoOwnedFile(string $prefix = 'nexiam-governance-test-'): string
{
    $database = '/tmp/'.$prefix.bin2hex(random_bytes(8)).'.sqlite';
    $handle = fopen($database, 'x');
    if ($handle === false) {
        throw new RuntimeException('Could not exclusively create the owned fixture target.');
    }
    fclose($handle);

    return $database;
}

function governanceSuccessorDemoInChild(string $mode, string $environment = 'testing', bool $symlink = false): array
{
    $database = governanceSuccessorDemoOwnedFile($mode === 'guard-path' ? 'unapproved-cmi-fixture-' : 'nexiam-governance-test-');
    $beforeHash = hash_file('sha256', $database);
    $connectionPath = $database;
    if ($symlink) {
        $connectionPath = $database.'-link.sqlite';
        symlink($database, $connectionPath);
    }
    try {
        $result = governanceSuccessorDemoChild($mode, $database, $environment, $connectionPath);
        if (str_starts_with($mode, 'guard')) {
            expect(hash_file('sha256', $database))->toBe($beforeHash);
        }

        return $result;
    } finally {
        @unlink($connectionPath);
        @unlink($database);
        @unlink($database.'-wal');
        @unlink($database.'-shm');
    }
}

test('successor fixture reruns, preserves predecessor and user edits, and resumes exact source receipt', function (): void {
    expect(governanceSuccessorDemoInChild('acceptance')['status'])->toBe('rerun-and-edit-preserved');
    expect(governanceSuccessorDemoInChild('partial')['status'])->toBe('partial-stage-resumed');
    expect(governanceSuccessorDemoInChild('unrelated')['status'])->toBe('unrelated-draft-preserved');
});

test('successor fixture refuses missing opt-in, production environment and symlink paths without touching the database', function (): void {
    expect(governanceSuccessorDemoInChild('guard-missing')['refused'])->toBeTrue();
    expect(governanceSuccessorDemoInChild('guard-production', 'production')['refused'])->toBeTrue();
    expect(governanceSuccessorDemoInChild('guard-symlink', 'testing', true)['refused'])->toBeTrue();
    expect(governanceSuccessorDemoInChild('guard-flags')['refused'])->toBeTrue();
    expect(governanceSuccessorDemoInChild('guard-authoring')['refused'])->toBeTrue();
    expect(governanceSuccessorDemoInChild('guard-path')['refused'])->toBeTrue();
    expect(governanceSuccessorDemoInChild('guard-optin-path')['refused'])->toBeTrue();
});
test('wrong connection refuses without modifying the owned target', function (): void {
    expect(governanceSuccessorDemoInChild('guard-connection')['refused'])->toBeTrue();
});

test('effective target override refuses without modifying either database', function (string $mode): void {
    $target = governanceSuccessorDemoOwnedFile('nexiam-governance-target-');
    $unrelated = governanceSuccessorDemoOwnedFile('nexiam-governance-unrelated-');
    $pdo = new PDO('sqlite:'.$unrelated);
    $pdo->exec('CREATE TABLE sentinel (value TEXT)');
    $pdo = null;
    $targetHash = hash_file('sha256', $target);
    $unrelatedHash = hash_file('sha256', $unrelated);
    try {
        $result = $mode === 'guard-url'
            ? governanceSuccessorDemoChild($mode, $target, 'testing', null, 'sqlite://'.$unrelated)
            : governanceSuccessorDemoChild($mode, $unrelated, 'testing', null, '', $target);
        expect($result['refused'])->toBeTrue()
            ->and(hash_file('sha256', $target))->toBe($targetHash)
            ->and(hash_file('sha256', $unrelated))->toBe($unrelatedHash);
    } finally {
        @unlink($target);
        @unlink($unrelated);
        @unlink($target.'-wal');
        @unlink($target.'-shm');
        @unlink($unrelated.'-wal');
        @unlink($unrelated.'-shm');
    }
})->with(['URL override' => 'guard-url', 'cached connection mismatch' => 'guard-effective']);
