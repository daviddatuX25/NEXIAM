<?php

declare(strict_types=1);

namespace Tests\Support;

use App\AdmissionEngine\Contracts\RegressionPredictor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use LogicException;

final class FictionalCmiEvaluationTestServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $path = (string) env('NEXIAM_CMI_FICTIONAL_DATABASE', '');
        $connectionName = (string) config('database.default');
        $connection = config('database.connections.'.$connectionName, []);
        if (! $this->app->environment('testing') || (string) env('APP_ENV') !== 'testing'
            || $connectionName !== 'sqlite' || ! is_array($connection)
            || ($connection['driver'] ?? null) !== 'sqlite'
            || ($connection['url'] ?? null) !== null
            || ! in_array(getenv('DB_URL'), [false, ''], true)
            || $path === '' || ($connection['database'] ?? null) !== $path
            || ! str_starts_with($path, '/tmp/nexiam-cmi-fictional-') || dirname($path) !== '/tmp'
            || ! str_ends_with($path, '.sqlite')
            || ! is_file($path) || is_link($path) || realpath($path) !== $path
            || DB::connection()->getDriverName() !== 'sqlite'
            || DB::connection()->getDatabaseName() !== $path) {
            throw new LogicException('The fictional CMI predictor requires the exact owned SQLite test database.');
        }

        $this->app->singleton(RegressionPredictor::class, ConstantDecimalRegressionPredictor::class);
    }
}
