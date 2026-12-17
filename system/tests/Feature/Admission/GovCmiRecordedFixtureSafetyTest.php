<?php

use Symfony\Component\Process\Process;

require_once dirname(__DIR__, 2).'/Support/SyntheticCmiFixture.php';

function govCmiRecordedFixtureRun(string $path, string $storage, string $mode = 'acceptance', array $env = []): array
{
    $code = <<<'PHP'
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$path = getenv('NEXIAM_TEST_DATABASE');
$mode = getenv('NEXIAM_CMI_TEST_MODE');
$storage = (string) getenv('NEXIAM_TEST_STORAGE_ROOT');
$assert = static function (bool $condition, string $message): void { if (! $condition) { throw new RuntimeException($message); } };
if (str_starts_with($mode, 'guard-')) {
    putenv('NEXIAM_GOVERNANCE_CMI_DEMO=1');
    putenv('NEXIAM_GOVERNANCE_CMI_DATABASE='.$path);
    config(['database.connections.sqlite.database' => $path]);
    if ($mode === 'guard-optin') { putenv('NEXIAM_GOVERNANCE_CMI_DEMO='); }
    if ($mode === 'guard-path') { putenv('NEXIAM_GOVERNANCE_CMI_DATABASE='.$path.'.foreign'); }
    if ($mode === 'guard-production') { app()->instance('env', 'production'); }
    if ($mode === 'guard-connection') { config(['database.default' => 'pgsql', 'database.connections.pgsql.database' => $path]); }
    if ($mode === 'guard-effective') {
        Illuminate\Support\Facades\DB::connection('sqlite');
        $effective = getenv('NEXIAM_CMI_EFFECTIVE_DATABASE');
        config(['database.connections.sqlite.database' => $effective]);
        putenv('NEXIAM_GOVERNANCE_CMI_DATABASE='.$effective);
    }
    if ($mode === 'guard-symlink') {
        $symlink = getenv('NEXIAM_CMI_SYMLINK');
        config(['database.connections.sqlite.database' => $symlink]);
        putenv('NEXIAM_GOVERNANCE_CMI_DATABASE='.$symlink);
    }
    try { (new Database\Seeders\GovCmiSoftwareDemoSeeder)->run(); throw new RuntimeException('Expected safety refusal.'); }
    catch (RuntimeException $exception) {
        if ($exception->getMessage() === 'Expected safety refusal.') { throw $exception; }
        if (! str_contains(strtolower($exception->getMessage()), 'refus')) { throw $exception; }
    }
    echo json_encode(['refused' => true]);
    exit(0);
}
require_once 'tests/Support/SyntheticCmiFixture.php';
$meta = syntheticCmiBootstrap($path, getenv('NEXIAM_TEST_STORAGE_ROOT'));
$assert = static function (bool $condition, string $message): void { if (! $condition) { throw new RuntimeException($message); } };
$state = static fn (): array => json_decode(json_encode([
    'users' => Illuminate\Support\Facades\DB::table('users')->orderBy('id')->get()->toArray(),
    'profile_scopes' => Illuminate\Support\Facades\DB::table('staff_profiles')->orderBy('id')->get()->toArray(),
    'role_grants' => Illuminate\Support\Facades\DB::table('model_has_roles')->orderBy('model_type')->orderBy('model_id')->orderBy('role_id')->get()->toArray(),
    'permission_grants' => Illuminate\Support\Facades\DB::table('model_has_permissions')->orderBy('model_type')->orderBy('model_id')->orderBy('permission_id')->get()->toArray(),
    'auth_states' => Illuminate\Support\Facades\DB::table('staff_authentication_states')->orderBy('user_id')->get()->toArray(),
    'documents' => Illuminate\Support\Facades\DB::table('result_documents')->orderBy('id')->get()->toArray(),
    'activations' => Illuminate\Support\Facades\DB::table('admission_benchmark_activations')->orderBy('id')->get()->toArray(),
    'operations' => Illuminate\Support\Facades\DB::table('operations')->orderBy('id')->get()->toArray(),
    'drafts' => Illuminate\Support\Facades\DB::table('admission_benchmark_drafts')->orderBy('id')->get()->toArray(),
    'revisions' => Illuminate\Support\Facades\DB::table('admission_benchmark_revisions')->orderBy('id')->get()->toArray(),
    'attempts' => Illuminate\Support\Facades\DB::table('admission_attempts')->orderBy('id')->get()->toArray(),
    'administrations' => Illuminate\Support\Facades\DB::table('assessment_administrations')->orderBy('id')->get()->toArray(),
    'results' => Illuminate\Support\Facades\DB::table('assessment_result_sets')->orderBy('id')->get()->toArray(),
    'releases' => Illuminate\Support\Facades\DB::table('result_releases')->orderBy('id')->get()->toArray(),
    'kits' => Illuminate\Support\Facades\DB::table('test_kit_versions')->orderBy('id')->get()->toArray(),
    'sessions' => Illuminate\Support\Facades\DB::table('exam_sessions')->orderBy('id')->get()->toArray(),
    'assignments' => Illuminate\Support\Facades\DB::table('exam_assignments')->orderBy('id')->get()->toArray(),
], JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION), true, flags: JSON_THROW_ON_ERROR);
config([
    'database.default' => 'sqlite',
    'database.connections.sqlite.database' => $path,
    'database.connections.sqlite.url' => null,
    'filesystems.disks.local.root' => $storage,
    'filesystems.disks.public.root' => $storage.'/public',
    'admission_engine.successor_authoring_enabled' => true,
    'admission_engine.synthetic_generation_enabled' => true,
    'admission_engine.synthetic_cmi_enabled' => true,
]);
Illuminate\Support\Facades\Storage::purge('local');
Illuminate\Support\Facades\DB::purge('sqlite');
\Carbon\Carbon::setTestNow('2026-11-01 12:00:00');
putenv('NEXIAM_GOVERNANCE_CMI_DEMO=1');
putenv('NEXIAM_GOVERNANCE_CMI_DATABASE='.$path);
if (str_starts_with($mode, 'edit-')) {
    $receiptId = 'd4f2047e-4103-5a6f-a001-0000000000c1';
    $operation = Illuminate\Support\Facades\DB::table('operations')->where('idempotency_key', $receiptId)->first();
    $assert($operation !== null, 'Expected the original fixture manifest receipt.');
    if ($mode === 'edit-edited') {
        $payload = json_decode((string) $operation->payload, true);
        $payload['program_ids'][0] = 99999999;
        Illuminate\Support\Facades\DB::table('operations')->where('id', $operation->id)->update(['payload' => json_encode($payload, JSON_THROW_ON_ERROR)]);
    } else {
        Illuminate\Support\Facades\DB::table('operations')->where('id', $operation->id)->update(['type' => 'foreign.synthetic.cmi.dataset']);
    }
    $before = $state();
    try { (new Database\Seeders\GovCmiSoftwareDemoSeeder)->run(); throw new RuntimeException('Expected ownership refusal.'); }
    catch (RuntimeException $e) { if ($e->getMessage() === 'Expected ownership refusal.') { throw $e; } }
    $assert($state() === $before, 'Changed manifest receipt or related rows were repaired.');
    echo json_encode(['refused' => true]); exit(0);
}
if (in_array($mode, ['scope-foreign', 'scope-edited'], true)) {
    $draft = App\Models\Admission\AdmissionBenchmarkDraft::query()->where('program_id', $meta['program_ids'][0])->firstOrFail();
    if ($mode === 'scope-foreign') {
        $draft->update(['draft_protocol' => 'foreign_scope']);
    } else {
        $current = app(App\AdmissionEngine\Support\BenchmarkSuccessorDraftProtocol::class)->verifiedCurrentChain($draft)['current'];
        $content = $current->content;
        $content['profiles'][array_key_first($content['profiles'])]['target_y'] = 0.77;
        app(App\AdmissionEngine\Actions\SaveBenchmarkSuccessorDraft::class)->handle(
            App\Models\User::query()->where('email', 'guidance.governance@nexiam.test')->firstOrFail(),
            App\Models\Foundation\Program::query()->findOrFail($draft->program_id),
            App\Models\Foundation\AcademicCycle::query()->findOrFail($draft->academic_cycle_id),
            $content, (int) $current->version, 'Synthetic staff-edit preservation proof.', 'cmi-recorded-fixture-edit-proof',
        );
    }
    $before = $state();
    try { (new Database\Seeders\GovCmiSoftwareDemoSeeder)->run(); throw new RuntimeException('Expected scope refusal.'); }
    catch (RuntimeException $exception) { if ($exception->getMessage() === 'Expected scope refusal.') { throw $exception; } }
    $assert($state() === $before, 'Foreign-scope source root was changed or a later receipt was written.');
    echo json_encode(['refused' => true]); exit(0);
}
$before = $state();
$seeder = new Database\Seeders\GovCmiSoftwareDemoSeeder;
$seeder->run();
$first = $state();
$seeder->run();
$assert($state() === $first, 'Fixture replay duplicated or rewrote attempts, revisions, receipts, or protected rows.');
$assert($first['users'] === $before['users']
    && $first['profile_scopes'] === $before['profile_scopes']
    && $first['role_grants'] === $before['role_grants']
    && $first['permission_grants'] === $before['permission_grants']
    && $first['auth_states'] === $before['auth_states'], 'Fixture changed existing staff credentials, scope, or grants.');
$assert($first['documents'] === $before['documents'] && $first['activations'] === $before['activations'], 'Fixture changed document snapshots or predecessor activation.');
$assert(count($meta['program_ids']) === 13 && count($meta['attempt_ids']) === 4, 'Expected 13 source-backed programs and four software cases.');
$manifestOperation = Illuminate\Support\Facades\DB::table('operations')->where('type', 'benchmark.synthetic.cmi.dataset')->where('idempotency_key', 'd4f2047e-4103-5a6f-a001-0000000000c1')->first();
$assert($manifestOperation !== null, 'Replay did not preserve the fixture manifest receipt.');
$manifest = json_decode((string) $manifestOperation->payload, true, flags: JSON_THROW_ON_ERROR);
$assert(count($manifest['baseline_sources'] ?? []) === 13, 'Fixture manifest must pin all 13 current course-source revisions.');
$kit = App\Models\Assessment\TestKitVersion::query()->where('institution_id', $meta['institution_id'])->latest('id')->first();
$assert($kit !== null && $kit->status === App\Models\Assessment\TestKitVersion::STATUS_CANDIDATE && $kit->is_synthetic, 'Recorded scores must remain on the synthetic candidate kit.');
$assert(! App\Models\Assessment\TestKitVersion::query()->where('test_kit_id', $kit->test_kit_id)->where('status', App\Models\Assessment\TestKitVersion::STATUS_ACTIVE)->exists(), 'Recorded fixture activated the candidate kit.');
$assert(Illuminate\Support\Facades\DB::table('admission_benchmark_activations')->count() === count($first['activations']), 'Fixture activated a benchmark.');
$attempts = Illuminate\Support\Facades\DB::table('admission_attempts')->whereIn('id', $meta['attempt_ids'])->get();
foreach ($attempts as $attempt) {
    $payload = json_decode((string) $attempt->payload, true);
    $assert(is_string($payload['synthetic_cmi_fixture'] ?? null) && isset($payload['synthetic_cmi_dataset_identity']), 'Case must retain explicit synthetic identity and dataset provenance.');
}
$documents = Illuminate\Support\Facades\DB::table('result_documents')->whereIn('admission_attempt_id', $meta['attempt_ids'])->get();
$assert($documents->count() === 4, 'Each recorded case must retain its synthetic document snapshot.');
foreach ($documents as $document) {
    $snapshot = json_decode((string) $document->snapshot_payload_json, true);
    $assert(($snapshot['synthetic_recorded_fixture'] ?? null) === 'SYN-CMI-RECORDED-FINALS-V1', 'Document snapshot must identify the synthetic recorded-input fixture.');
}
$administrations = Illuminate\Support\Facades\DB::table('assessment_administrations')->whereIn('admission_attempt_id', $meta['attempt_ids'])->get();
$assert($administrations->count() === 4 && $administrations->every(static fn ($row): bool => $row->bound_by_user_id === null), 'Recorded inputs must not claim staff-bound administration.');
$results = Illuminate\Support\Facades\DB::table('assessment_result_sets')->whereIn('administration_id', $administrations->pluck('id'))->get();
$assert($results->count() === 4 && $results->every(static fn ($row): bool => $row->finalized_by_user_id === null), 'Recorded inputs must not claim a user-finalized institutional result.');
foreach ($results as $result) {
    $vector = json_decode((string) $result->conversion_revision_vector_json, true);
    $raw = json_decode((string) $result->raw_revision_vector_json, true);
    $assert(($vector['provenance']['synthetic_recorded_fixture'] ?? null) === 'SYN-CMI-RECORDED-FINALS-V1'
        && ($vector['norm_package_version_id'] ?? null) === null
        && $raw === [], 'Recorded results must identify typed synthetic inputs without claiming norms or raw-score provenance.');
}
foreach ($manifest['baseline_sources'] ?? [] as $source) {
    $revision = Illuminate\Support\Facades\DB::table('admission_benchmark_revisions')->where('revision_identity', $source['revision_identity'])->first();
    $content = json_decode((string) $revision->content, true);
    $assert(count($content['synthetic_context']['profiles'] ?? []) === 12, 'Approved software source coverage must remain the existing 12-per-program synthetic set.');
}
echo json_encode(['status' => 'stable', 'sources' => count($meta['program_ids']), 'cases' => count($meta['attempt_ids'])]);
PHP;
    $environment = array_merge([
        'APP_ENV' => 'testing', 'APP_KEY' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
        'APP_CONFIG_CACHE' => $path.'.no-config.php', 'CACHE_STORE' => 'array', 'QUEUE_CONNECTION' => 'sync',
        'MAIL_MAILER' => 'array', 'XIAM_ENABLED' => 'false', 'ADMISSION_ENGINE_TABFM_DRIVER' => 'disabled',
        'BCRYPT_ROUNDS' => '4', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $path, 'DB_URL' => '',
        'NEXIAM_TEST_DATABASE' => $path, 'NEXIAM_TEST_STORAGE_ROOT' => $storage,
        'NEXIAM_GOVERNANCE_DEMO_DATABASE' => $path, 'NEXIAM_GOVERNANCE_DEMO_RANGE_AUTHORING' => '0',
        'NEXIAM_CMI_TEST_MODE' => $mode,
    ], $env);
    $targetHash = hash_file('sha256', $path);
    $foreignPaths = array_values(array_filter([
        $env['NEXIAM_CMI_FOREIGN_DATABASE'] ?? null,
        $env['NEXIAM_CMI_EFFECTIVE_DATABASE'] ?? null,
    ], 'is_string'));
    $foreignHashes = array_map(static fn (string $foreignPath): string|false => hash_file('sha256', $foreignPath), $foreignPaths);
    $process = new Process([PHP_BINARY, '-r', $code], dirname(__DIR__, 3), $environment);
    $process->setTimeout(240);
    $process->run();
    if (! $process->isSuccessful()) {
        throw new RuntimeException('Isolated CMI fixture process failed: '.$process->getErrorOutput().' '.$process->getOutput());
    }
    if (str_starts_with($mode, 'guard-')) {
        if (hash_file('sha256', $path) !== $targetHash) {
            throw new RuntimeException('Guard refusal changed the exclusively owned target file.');
        }
        foreach ($foreignPaths as $index => $foreignPath) {
            if (hash_file('sha256', $foreignPath) !== $foreignHashes[$index]) {
                throw new RuntimeException('Guard refusal changed an exclusively owned alternate database target.');
            }
        }
    }

    return json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
}

function govCmiRecordedFixtureOwnedPaths(): array
{
    $path = syntheticCmiOwnedTarget();
    $storage = sys_get_temp_dir().'/nexiam-cmi-fixture-storage-'.bin2hex(random_bytes(8));
    if (file_exists($storage) || ! mkdir($storage, 0700)) {
        throw new RuntimeException('Could not exclusively create fixture storage root.');
    }

    return [$path, $storage];
}

function govCmiRecordedFixtureCleanup(string $path, string $storage, ?string $link = null): void
{
    if ($link !== null) {
        @unlink($link);
    }
    foreach ([$path, $path.'-wal', $path.'-shm'] as $file) {
        @unlink($file);
    }
    if (is_dir($storage)) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($storage, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $entry) {
            $entry->isDir() ? @rmdir($entry->getPathname()) : @unlink($entry->getPathname());
        }
        @rmdir($storage);
    }
}

test('recorded CMI fixture replay preserves all source-backed rows and remains non-normative', function (): void {
    [$path, $storage] = govCmiRecordedFixtureOwnedPaths();
    try {
        expect(govCmiRecordedFixtureRun($path, $storage))->toMatchArray(['status' => 'stable', 'sources' => 13, 'cases' => 4]);
    } finally {
        govCmiRecordedFixtureCleanup($path, $storage);
    }
});

test('recorded CMI fixture refuses edited receipts and foreign scope roots without repairing them', function (string $mode): void {
    [$path, $storage] = govCmiRecordedFixtureOwnedPaths();
    try {
        expect(govCmiRecordedFixtureRun($path, $storage, $mode)['refused'])->toBeTrue();
    } finally {
        govCmiRecordedFixtureCleanup($path, $storage);
    }
})->with([
    'edited manifest' => 'edit-edited',
    'foreign receipt' => 'edit-foreign',
    'foreign source scope' => 'scope-foreign',
    'staff-edited source' => 'scope-edited',
]);

test('recorded CMI fixture rejects unsafe runtime configurations before fixture bootstrap or database writes', function (string $guard, array $overrides): void {
    [$path, $storage] = govCmiRecordedFixtureOwnedPaths();
    $link = null;
    $foreign = null;
    if ($guard === 'symlink') {
        $link = $path.'.link.sqlite';
        symlink($path, $link);
        $overrides['NEXIAM_CMI_SYMLINK'] = $link;
    }
    if ($guard === 'url') {
        $foreign = syntheticCmiOwnedTarget();
        $overrides['DB_URL'] = 'sqlite://'.$foreign;
        $overrides['NEXIAM_CMI_FOREIGN_DATABASE'] = $foreign;
    }
    if ($guard === 'effective') {
        $foreign = syntheticCmiOwnedTarget();
        $overrides['NEXIAM_CMI_EFFECTIVE_DATABASE'] = $foreign;
    }
    try {
        expect(govCmiRecordedFixtureRun($path, $storage, 'guard-'.$guard, $overrides)['refused'])->toBeTrue();
    } finally {
        govCmiRecordedFixtureCleanup($path, $storage, $link);
        if ($foreign !== null) {
            foreach ([$foreign, $foreign.'-wal', $foreign.'-shm'] as $file) {
                @unlink($file);
            }
        }
    }
})->with([
    'missing opt-in' => ['optin', []],
    'production' => ['production', ['APP_ENV' => 'production']],
    'wrong connection' => ['connection', []],
    'path opt-in mismatch' => ['path', []],
    'effective database mismatch' => ['effective', []],
    'database URL' => ['url', []],
    'symlink path' => ['symlink', []],
]);
