<?php

namespace App\Console\Commands;

use App\AdmissionEngine\Actions\ReconcileOnPremCmiCatalog;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Institution;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

final class ReconcileOnPremCmiCatalogCommand extends Command
{
    protected $signature = 'cmi:reconcile-on-prem-catalog
        {--actor= : Existing authorized catalog manager email; never grants authority}
        {--institution= : Exact target institution code}
        {--cycle= : Exact target academic cycle code}
        {--expected-database= : Exact on-prem target database name}
        {--package= : Verified source package JSON file}
        {--source-sha256= : Operator-reviewed source package digest}
        {--key= : Stable reconciliation idempotency key}
        {--plan-sha256= : Exact plan digest from a prior preview}
        {--preview : Read-only reconciliation preview}
        {--apply : Apply only the exact reviewed reconciliation plan}';

    protected $description = 'Preview or exactly reconcile the reviewed on-prem CMI catalog identities';

    public function handle(ReconcileOnPremCmiCatalog $reconcile): int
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
        $sourceDigest = strtolower(trim((string) $this->option('source-sha256')));
        $key = trim((string) $this->option('key'));
        $planDigest = strtolower(trim((string) $this->option('plan-sha256')));
        if ($actorEmail === '' || $institutionCode === '' || $cycleCode === '' || $expectedDatabase === ''
            || $packagePath === '' || ! preg_match('/\A[a-f0-9]{64}\z/D', $sourceDigest)
            || $key === '' || mb_strlen($key) > 128
            || ($this->option('apply') && ! preg_match('/\A[a-f0-9]{64}\z/D', $planDigest))) {
            $this->error('Provide the exact actor, institution, cycle, target database, package, source digest, key, and (for apply) reviewed plan digest.');

            return self::FAILURE;
        }
        if (($expectedDatabase !== 'document_submission_demo' && ! app()->environment('testing'))
            || DB::connection()->getDatabaseName() !== $expectedDatabase) {
            $this->error('The connected database does not match the fixed on-prem target.');

            return self::FAILURE;
        }
        if (is_link($packagePath) || ! is_file($packagePath) || ! is_readable($packagePath) || filesize($packagePath) > 20_000_000) {
            $this->error('The source package must be a readable, regular file no larger than 20 MB.');

            return self::FAILURE;
        }

        try {
            $package = json_decode((string) file_get_contents($packagePath), true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($package)) {
                throw new \RuntimeException('The source package root must be a JSON object.');
            }
            $actor = User::query()->where('email', $actorEmail)->firstOrFail();
            $institution = Institution::query()->where('code', $institutionCode)->firstOrFail();
            $cycle = AcademicCycle::query()->where('institution_id', $institution->id)->where('code', $cycleCode)->firstOrFail();
            $result = $this->option('preview')
                ? $reconcile->preview($package, $sourceDigest, $expectedDatabase, $actor, $institution, $cycle, $key)
                : $reconcile->apply($package, $sourceDigest, $expectedDatabase, $actor, $institution, $cycle, $key, $planDigest);
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->line(json_encode($result, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return self::SUCCESS;
    }
}
