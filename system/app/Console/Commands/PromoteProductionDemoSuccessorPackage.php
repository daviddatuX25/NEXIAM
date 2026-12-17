<?php

namespace App\Console\Commands;

use App\AdmissionEngine\Actions\ImportProductionDemoSuccessorPackage as ImportAction;
use App\AdmissionEngine\Support\ProductionDemoSuccessorPackage;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Institution;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

final class PromoteProductionDemoSuccessorPackage extends Command
{
    protected $signature = 'cmi:promote-production-demo-package
        {--actor= : Existing authorized target publisher email}
        {--institution= : Exact target institution code}
        {--cycle= : Exact target academic cycle code}
        {--expected-database= : Exact target database name}
        {--package= : Path to the reviewed source package file}
        {--source-sha256= : Operator-reviewed digest received over the pinned private channel}
        {--reason= : Required publication reason}
        {--key= : Stable idempotency key for this target import}
        {--plan-sha256= : Exact plan digest from a prior read-only preview}
        {--preview : Preview only; performs no writes}
        {--apply : Import mapped drafts and publish; does not activate}
        {--activate : Separately activate an already published exact target set and append origin ledger}';

    protected $description = 'Preview, import, publish, and separately activate the authorized mapped CMI production-demo package';

    public function handle(ImportAction $import): int
    {
        $modes = (int) $this->option('preview') + (int) $this->option('apply') + (int) $this->option('activate');
        if ($modes !== 1) {
            $this->error('Choose exactly one of --preview, --apply, or --activate.');

            return self::FAILURE;
        }
        $actorEmail = trim((string) $this->option('actor'));
        $institutionCode = trim((string) $this->option('institution'));
        $cycleCode = trim((string) $this->option('cycle'));
        $expectedDatabase = trim((string) $this->option('expected-database'));
        $packagePath = trim((string) $this->option('package'));
        $reviewedDigest = strtolower(trim((string) $this->option('source-sha256')));
        $reason = trim((string) $this->option('reason'));
        $idempotencyKey = trim((string) $this->option('key'));
        $confirmedPlanDigest = strtolower(trim((string) $this->option('plan-sha256')));
        if ($actorEmail === '' || $institutionCode === '' || $cycleCode === '' || $expectedDatabase === ''
            || $packagePath === '' || ! preg_match('/\A[a-f0-9]{64}\z/D', $reviewedDigest)
            || $reason === '' || $idempotencyKey === '' || mb_strlen($idempotencyKey) > 128) {
            $this->error('Provide exact target identities, package path, reviewed source digest, reason, and idempotency key.');

            return self::FAILURE;
        }
        if (($expectedDatabase !== ProductionDemoSuccessorPackage::TARGET_DATABASE && ! app()->environment('testing'))
            || DB::connection()->getDatabaseName() !== $expectedDatabase) {
            $this->error('Refused: the active connection database does not match the exact expected target database.');

            return self::FAILURE;
        }
        if (is_link($packagePath) || ! is_file($packagePath) || ! is_readable($packagePath)
            || filesize($packagePath) > 20_000_000) {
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
            $review = $import->preview($package, $reviewedDigest, $expectedDatabase, $actor, $institution, $cycle, $reason, $idempotencyKey);
            if (($review['status'] ?? null) !== 'ready') {
                $this->error('Refused: the target has a collision or no longer matches the reviewed production-demo contract.');
                $this->line(json_encode($review, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

                return self::FAILURE;
            }

            if ($this->option('preview')) {
                $this->line(json_encode($review, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

                return self::SUCCESS;
            }
            if (! preg_match('/\A[a-f0-9]{64}\z/D', $confirmedPlanDigest)
                || ! hash_equals((string) $review['plan_sha256'], $confirmedPlanDigest)) {
                throw new RuntimeException('The plan digest does not match the exact current read-only preview.');
            }
            $activate = (bool) $this->option('activate');
            if ($activate && count($review['target_state']['published_sets'] ?? []) !== 1) {
                throw new RuntimeException('Activation requires the exact package set to have been separately published first.');
            }
            if ($activate && count($review['target_state']['activations'] ?? []) > 1) {
                throw new RuntimeException('Activation is refused because the target has unexpected activation history.');
            }
            $result = $import->import(
                $package,
                $reviewedDigest,
                $expectedDatabase,
                $actor,
                $institution,
                $cycle,
                $reason,
                $idempotencyKey,
                $confirmedPlanDigest,
                $activate,
            );
        } catch (Throwable $exception) {
            $this->error('Production-demo promotion refused: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->line(json_encode($result, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return self::SUCCESS;
    }
}
