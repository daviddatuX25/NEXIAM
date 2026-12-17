<?php

use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

function syntheticCmiOwnedTarget(): string
{
    $path = '/tmp/nexiam-governance-cmi-'.bin2hex(random_bytes(12)).'.sqlite';
    $handle = fopen($path, 'x');
    if ($handle === false) {
        throw new RuntimeException('Could not exclusively create the owned synthetic CMI SQLite target.');
    }
    fclose($handle);

    return $path;
}

/** @return array{program_ids:list<int>,attempt_ids:list<int>,institution_id:int,cycle_id:int,guidance_id:int,storage_root:string} */
function syntheticCmiBootstrap(string $path, string $storageRoot): array
{
    $code = <<<'PHP'
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
\Carbon\Carbon::setTestNow('2026-11-01 12:00:00');
$path = getenv('NEXIAM_TEST_DATABASE');
$storageRoot = getenv('NEXIAM_TEST_STORAGE_ROOT');
$started = hrtime(true);
$stage = static function (string $name) use ($started): void {
    if (getenv('NEXIAM_CMI_PROOF_TIMING') === '1') {
        fwrite(STDERR, sprintf("[CMI-PROOF-STAGE] %s %.2fs\n", $name, (hrtime(true) - $started) / 1e9));
    }
};
$assert = static function (bool $condition, string $message): void {
    if (! $condition) {
        throw new RuntimeException($message);
    }
};
config([
    'database.default' => 'sqlite',
    'database.connections.sqlite.database' => $path,
    'database.connections.sqlite.url' => null,
    'filesystems.disks.local.root' => $storageRoot,
    'filesystems.disks.public.root' => $storageRoot.'/public',
    'admission_engine.successor_authoring_enabled' => true,
    'admission_engine.synthetic_generation_enabled' => true,
    'admission_engine.synthetic_cmi_enabled' => true,
]);
DB::purge('sqlite');
DB::setDefaultConnection('sqlite');
$connection = DB::connection();
$assert(app()->environment('testing') && app()->runningInConsole()
    && $connection->getDriverName() === 'sqlite'
    && $connection->getDatabaseName() === $path
    && realpath($path) === $path && dirname($path) === '/tmp'
    && str_starts_with(basename($path), 'nexiam-governance-cmi-')
    && ! is_link($path), 'Refusing any target except the exact newly created owned SQLite file.');
$tableCount = (int) $connection->scalar("SELECT count(*) FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
$assert($tableCount === 0, 'Fresh CMI fixture target must have zero non-system tables before migrations.');
Illuminate\Support\Facades\Artisan::call('migrate', ['--database' => 'sqlite', '--force' => true]);
$stage('empty-target-migrated');

(new Database\Seeders\GovernanceDemoSeeder)->run();
$stage('owned-governance-foundation');
(new Database\Seeders\StaffIdentitySeeder)->run();
$stage('canonical-staff');
(new Database\Seeders\PublicIntakeConsentDemoSeeder)->run();
$stage('published-intake-policy');
$institution = App\Models\Foundation\Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
$cycle = App\Models\Foundation\AcademicCycle::query()->where('institution_id', $institution->id)->where('code', 'SYN-CYCLE-2026')->firstOrFail();

putenv('NEXIAM_GOVERNANCE_CMI_DEMO=1');
putenv('NEXIAM_GOVERNANCE_CMI_DATABASE='.$path);
(new Database\Seeders\DepartmentSeeder)->run();
$stage('existing-course-catalog');
$window = App\Models\Foundation\ApplicationWindow::query()->where('academic_cycle_id', $cycle->id)
    ->where('code', 'SYN-WINDOW-2026-A')->firstOrFail();
$assert($window->status === 'published'
    && $window->opens_at->lessThanOrEqualTo(now()) && $window->closes_at->greaterThanOrEqualTo(now()),
    'The synthetic CMI fixture requires its published open window before writing CMI sources.');
(new Database\Seeders\GovCmiSoftwareDemoSeeder)->run();
$stage('recorded-context-fixture');

$manifestOperation = App\Models\Foundation\Operation::query()
    ->where('type', 'benchmark.synthetic.cmi.dataset')
    ->where('idempotency_key', 'd4f2047e-4103-5a6f-a001-0000000000c1')
    ->where('status', App\Models\Foundation\Operation::STATUS_SUCCEEDED)
    ->firstOrFail();
$manifest = $manifestOperation->payload;
$fixturePrograms = App\Models\Foundation\Program::query()->whereIn('id', $manifest['program_ids'])->orderBy('id')->get();
$fixtureAttempts = App\Models\Admission\AdmissionAttempt::query()->whereIn('id', $manifest['attempt_ids'])->orderBy('id')->get();
$assert(count($fixturePrograms) === 13 && count($manifest['baseline_sources']) === 13
    && count($fixtureAttempts) === 4, 'Full CMI software fixture scope was not created.');
$assert(array_column($manifest['baseline_sources'], 'program_id') === $manifest['program_ids'],
    'Manifest source pins do not follow the complete stable program vocabulary.');
foreach ($manifest['baseline_sources'] as $source) {
    $revision = App\Models\Admission\AdmissionBenchmarkRevision::query()
        ->where('revision_identity', $source['revision_identity'])->firstOrFail();
    $contexts = $revision->content['synthetic_context']['profiles'] ?? [];
    $assert($revision->authoring_version === 'successor-json-v5' && count($contexts) === 12,
        'Each program fixture source must retain its exact 12 selected v5 profiles.');
}
$expectedRows = array_sum(array_map(static function (array $source): int {
    $revision = App\Models\Admission\AdmissionBenchmarkRevision::query()
        ->where('revision_identity', $source['revision_identity'])->firstOrFail();

    return count($revision->content['synthetic_context']['profiles'] ?? []);
}, $manifest['baseline_sources']));
$assert($expectedRows === 156, 'Expected 156 captured synthetic context rows (12 per each of 13 programs).');
$educationPathways = [];
foreach ($fixtureAttempts as $attempt) {
    $educationPathways[] = $attempt->payload['synthetic_cmi_education_by_program'][(string) $manifest['program_ids'][0]]['pathway'] ?? null;
}
$assert($educationPathways === ['new', 'transferee', 'unknown', 'als'],
    'Fixture must retain separate new, transferee, unknown and ALS education scenarios.');
echo json_encode([
    'program_ids' => $manifest['program_ids'],
    'attempt_ids' => $manifest['attempt_ids'],
    'institution_id' => (int) $manifest['institution_id'],
    'cycle_id' => (int) $manifest['academic_cycle_id'],
    'guidance_id' => (int) App\Models\User::query()->where('email', 'guidance.counselor@nexiam.test')->value('id'),
    'storage_root' => $storageRoot,
], JSON_THROW_ON_ERROR);
PHP;

    $process = new Process([PHP_BINARY, '-r', $code], dirname(__DIR__, 2), [
        'APP_ENV' => 'testing',
        'DB_CONNECTION' => 'sqlite',
        'DB_DATABASE' => $path,
        'DB_URL' => '',
        'NEXIAM_TEST_DATABASE' => $path,
        'NEXIAM_TEST_STORAGE_ROOT' => $storageRoot,
        'NEXIAM_GOVERNANCE_DEMO_DATABASE' => $path,
        'NEXIAM_GOVERNANCE_DEMO_RANGE_AUTHORING' => '0',
    ]);
    try {
        $process->run();
    } catch (ProcessTimedOutException $exception) {
        throw new RuntimeException('Isolated CMI setup exceeded its test deadline. '.$process->getErrorOutput(), previous: $exception);
    }
    if (! $process->isSuccessful()) {
        throw new RuntimeException('Isolated synthetic CMI bootstrap failed: '.$process->getErrorOutput().' '.$process->getOutput());
    }

    return json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
}
