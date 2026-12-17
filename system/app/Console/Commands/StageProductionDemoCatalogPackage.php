<?php

namespace App\Console\Commands;

use App\AdmissionEngine\Actions\StageProductionDemoCatalogPackage as StageAction;
use App\AdmissionEngine\Support\ProductionDemoSuccessorPackage;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Institution;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

final class StageProductionDemoCatalogPackage extends Command
{
    protected $signature = 'cmi:stage-production-demo-catalog
        {--actor= : Existing institution-scoped catalog manager email; never grants authority}
        {--institution= : Exact target institution code}
        {--cycle= : Exact target academic cycle code}
        {--expected-database= : Exact production-demo target database}
        {--package= : Path to the reviewed source package file}
        {--source-sha256= : Operator-reviewed package SHA-256}
        {--key= : Stable catalog staging idempotency key}
        {--plan-sha256= : Exact plan digest from a prior read-only preview}
        {--preview : Preview only; performs no writes}
        {--apply : Stage all target-local source identities and lifecycle with explicit plan confirmation}';

    protected $description = 'Preview or separately stage the exact source-qualified catalog identities for production-demo promotion';

    public function handle(StageAction $stage): int
    {
        if ((int) $this->option('preview') + (int) $this->option('apply') !== 1) {
            $this->error('Choose exactly one of --preview or --apply.');

            return self::FAILURE;
        }
        $actorEmail = trim((string) $this->option('actor'));
        $institutionCode = trim((string) $this->option('institution'));
        $cycleCode = trim((string) $this->option('cycle'));
        $expectedDatabase = trim((string) $this->option('expected-database'));
        $packagePath = trim((string) $this->option('package'));
        $reviewedDigest = strtolower(trim((string) $this->option('source-sha256')));
        $idempotencyKey = trim((string) $this->option('key'));
        $confirmedPlanDigest = strtolower(trim((string) $this->option('plan-sha256')));
        if ($actorEmail === '' || $institutionCode === '' || $cycleCode === '' || $expectedDatabase === ''
            || $packagePath === '' || ! preg_match('/\A[a-f0-9]{64}\z/D', $reviewedDigest)
            || $idempotencyKey === '' || mb_strlen($idempotencyKey) > 128) {
            $this->error('Provide exact target identities, package path, reviewed source digest, and catalog staging key.');

            return self::FAILURE;
        }
        if (($expectedDatabase !== ProductionDemoSuccessorPackage::TARGET_DATABASE && ! app()->environment('testing'))
            || DB::connection()->getDatabaseName() !== $expectedDatabase) {
            $this->error('Refused: the active database does not match the exact production-demo target database.');

            return self::FAILURE;
        }
        if (is_link($packagePath) || ! is_file($packagePath) || ! is_readable($packagePath) || filesize($packagePath) > 20_000_000) {
            $this->error('Refused: the package must be a readable regular file under the size limit, not a symlink.');

            return self::FAILURE;
        }

        try {
            $encoded = file_get_contents($packagePath);
            if (! is_string($encoded)) {
                throw new RuntimeException('The source package could not be read.');
            }
            $package = json_decode($encoded, true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($package)) {
                throw new RuntimeException('The source package root must be a JSON object.');
            }
            $actor = User::query()->where('email', $actorEmail)->firstOrFail();
            $institution = Institution::query()->where('code', $institutionCode)->firstOrFail();
            $cycle = AcademicCycle::query()->where('institution_id', $institution->id)->where('code', $cycleCode)->firstOrFail();
            $review = $stage->preview($package, $reviewedDigest, $expectedDatabase, $actor, $institution, $cycle, $idempotencyKey);
            if (! in_array($review['status'], ['ready', 'already_staged'], true)) {
                $this->error('Refused: the target catalog contains a collision or incomplete source identity mapping.');
                $this->line(json_encode($review, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

                return self::FAILURE;
            }
            if ($this->option('preview')) {
                $this->line(json_encode($review, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

                return self::SUCCESS;
            }
            if (! preg_match('/\A[a-f0-9]{64}\z/D', $confirmedPlanDigest)) {
                throw new RuntimeException('Provide the SHA-256 plan digest from the original read-only preview.');
            }
            $result = $stage->apply(
                $package,
                $reviewedDigest,
                $expectedDatabase,
                $actor,
                $institution,
                $cycle,
                $idempotencyKey,
                $confirmedPlanDigest,
            );
        } catch (Throwable $exception) {
            $this->error('Production-demo catalog staging refused: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->line(json_encode($result, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return self::SUCCESS;
    }
}
