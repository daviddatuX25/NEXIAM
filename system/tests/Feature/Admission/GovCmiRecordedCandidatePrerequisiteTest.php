<?php

use App\Models\Assessment\TestKitVersion;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

function govCmiPrerequisiteOwnedDatabase(): array
{
    $path = '/tmp/nexiam-governance-cmi-'.bin2hex(random_bytes(12)).'.sqlite';
    $handle = fopen($path, 'x');
    if ($handle === false) {
        throw new RuntimeException('Could not exclusively create owned synthetic CMI SQLite target.');
    }
    fclose($handle);
    $storage = sys_get_temp_dir().'/nexiam-cmi-candidate-prerequisite-'.bin2hex(random_bytes(8));
    if (file_exists($storage) || ! mkdir($storage, 0700)) {
        unlink($path);
        throw new RuntimeException('Could not exclusively create owned synthetic CMI storage root.');
    }

    return [$path, $storage];
}

function govCmiPrerequisiteChild(string $path, string $storage): array
{
    $code = <<<'PHP'
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$path = getenv('NEXIAM_TEST_DATABASE');
$storage = getenv('NEXIAM_TEST_STORAGE_ROOT');
config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => $path,
    'database.connections.sqlite.url' => null, 'filesystems.disks.local.root' => $storage,
    'filesystems.disks.public.root' => $storage.'/public']);
Illuminate\Support\Facades\DB::purge('sqlite');
$conn = Illuminate\Support\Facades\DB::connection('sqlite');
if (! app()->environment('testing') || ! app()->runningInConsole() || $conn->getDriverName() !== 'sqlite'
    || $conn->getDatabaseName() !== $path || realpath($path) !== $path || dirname($path) !== '/tmp'
    || ! str_starts_with(basename($path), 'nexiam-governance-cmi-') || is_link($path)
    || (int) $conn->scalar("SELECT count(*) FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'") !== 0) {
    throw new RuntimeException('Target is not the newly created zero-table owned SQLite file.');
}
Illuminate\Support\Facades\Artisan::call('migrate', ['--database' => 'sqlite', '--force' => true]);
(new Database\Seeders\GovernanceDemoSeeder)->run();
$institution = App\Models\Foundation\Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
$actor = App\Models\User::query()->where('email', 'guidance.governance@nexiam.test')->firstOrFail();
$area = App\Models\Foundation\AptitudeArea::query()->where('code', 'LOGIC')->where('is_active', true)->firstOrFail();
$area->update(['is_active' => false]);
$fixture = new Database\Seeders\GovCmiRecordedScoreFixture;
try {
    $fixture->candidate($institution, $actor);
    throw new RuntimeException('Expected missing active construct refusal.');
} catch (Illuminate\Database\Eloquent\ModelNotFoundException $exception) {
    // Expected missing active construct.
}
$code = 'SYN-CMI-RECORDED-FINALS-V1';
if (App\Models\Assessment\TestInstrument::query()->where('institution_id', $institution->id)->where('code', $code)->exists()
    || App\Models\Assessment\TestKit::query()->where('institution_id', $institution->id)->where('code', $code)->exists()) {
    throw new RuntimeException('Missing prerequisite left a partial owned instrument or kit.');
}
$area->update(['is_active' => true]);
$version = $fixture->candidate($institution, $actor);
$instrument = $version->testInstrumentVersion()->with('instrument')->firstOrFail()->instrument;
if ($version->status !== App\Models\Assessment\TestKitVersion::STATUS_CANDIDATE || ! $version->is_synthetic
    || ! $instrument->is_synthetic || $instrument->code !== $code
    || App\Models\Assessment\TestKitVersion::query()->where('test_kit_id', $version->test_kit_id)->where('status', App\Models\Assessment\TestKitVersion::STATUS_ACTIVE)->exists()) {
    throw new RuntimeException('Prerequisite retry did not yield the same synthetic non-active Candidate identity.');
}
$replayed = $fixture->candidate($institution, $actor);
echo json_encode(['status' => $version->status, 'same_version' => $replayed->getKey() === $version->getKey()]);
PHP;
    $process = new Process([PHP_BINARY, '-r', $code], dirname(__DIR__, 3), [
        'APP_ENV' => 'testing', 'APP_KEY' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
        'APP_CONFIG_CACHE' => $path.'.no-config.php', 'CACHE_STORE' => 'array', 'QUEUE_CONNECTION' => 'sync',
        'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $path, 'DB_URL' => '',
        'NEXIAM_TEST_DATABASE' => $path, 'NEXIAM_TEST_STORAGE_ROOT' => $storage,
        'NEXIAM_GOVERNANCE_DEMO_DATABASE' => $path, 'NEXIAM_GOVERNANCE_DEMO_RANGE_AUTHORING' => '0',
        'NEXIAM_GOVERNANCE_CMI_DEMO' => '1', 'NEXIAM_GOVERNANCE_CMI_DATABASE' => $path,
    ]);
    $process->setTimeout(180);
    $process->run();
    if (! $process->isSuccessful()) {
        throw new RuntimeException('Isolated candidate prerequisite test failed: '.$process->getErrorOutput().' '.$process->getOutput());
    }

    return json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
}

test('recorded candidate validates all constructs before writing and can resume after prerequisite repair', function (): void {
    [$path, $storage] = govCmiPrerequisiteOwnedDatabase();
    try {
        $result = govCmiPrerequisiteChild($path, $storage);
        expect($result['status'])->toBe(TestKitVersion::STATUS_CANDIDATE)
            ->and($result['same_version'])->toBeTrue();
    } finally {
        File::deleteDirectory($storage);
        foreach ([$path, $path.'-journal', $path.'-wal', $path.'-shm'] as $file) {
            if (is_file($file) && ! is_link($file)) {
                unlink($file);
            }
        }
    }
});
