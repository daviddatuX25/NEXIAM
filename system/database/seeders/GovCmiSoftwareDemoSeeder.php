<?php

namespace Database\Seeders;

use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Institution;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class GovCmiSoftwareDemoSeeder extends Seeder
{
    private const DATABASE_PREFIX = '/tmp/nexiam-governance-cmi-';

    private const DATASET_IDENTITY = 'd4f2047e-4103-5a6f-a001-0000000000c1';

    public function run(): void
    {
        $this->assertSafeEnvironment();
        $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
        $cycle = AcademicCycle::query()->where('institution_id', $institution->getKey())
            ->where('is_active', true)->firstOrFail();
        $guidance = User::query()->where('email', 'guidance.governance@nexiam.test')->firstOrFail();
        $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
        $scope = $guidance->actorScope();
        if ($scope->office !== 'guidance' || $scope->institutionId !== (int) $institution->getKey()
            || $scope->activeCycleCode !== $cycle->code) {
            throw new RuntimeException('CMI software fixture requires its existing current-cycle Guidance account; no staff access is changed.');
        }

        $preparer = app(GovCmiSoftwareFixturePreparer::class);
        $fixture = $preparer->prepare($institution, $cycle, $guidance, $registrar, self::DATASET_IDENTITY);
        $preparer->writeManifest(
            $institution,
            $cycle,
            $guidance,
            $fixture['programs'],
            $fixture['sources'],
            $fixture['attempts'],
            self::DATASET_IDENTITY,
        );
    }

    private function assertSafeEnvironment(): void
    {
        $connection = (string) config('database.default');
        $path = (string) config('database.connections.'.$connection.'.database');
        $real = realpath($path);
        if (getenv('NEXIAM_GOVERNANCE_CMI_DEMO') !== '1'
            || getenv('NEXIAM_GOVERNANCE_CMI_DATABASE') !== $path
            || ! app()->environment(['local', 'testing']) || ! app()->runningInConsole()
            || $connection !== 'sqlite' || DB::connection()->getDriverName() !== 'sqlite'
            || DB::connection()->getDatabaseName() !== $path
            || ! in_array(config('database.connections.'.$connection.'.url'), [null, ''], true)
            || ! str_starts_with($path, self::DATABASE_PREFIX) || ! str_ends_with($path, '.sqlite')
            || dirname($path) !== '/tmp' || is_link($path) || ! is_file($path) || $real === false || $real !== $path) {
            throw new RuntimeException('CMI demo refused: explicit opt-in, local/testing console, SQLite, and an existing exact /tmp/nexiam-governance-cmi-*.sqlite path are required.');
        }
    }
}
