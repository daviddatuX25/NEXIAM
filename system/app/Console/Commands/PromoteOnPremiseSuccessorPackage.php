<?php

namespace App\Console\Commands;

use App\AdmissionEngine\Actions\ImportOnPremiseSuccessorPackage as ImportAction;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Institution;
use App\Models\User;
use Illuminate\Console\Command;
use RuntimeException;
use Throwable;

final class PromoteOnPremiseSuccessorPackage extends Command
{
    protected $signature = 'cmi:promote-onprem-successor-package
        {--actor= : Existing authorized Guidance publisher email}
        {--institution= : Exact target institution code}
        {--cycle= : Exact target academic cycle code}
        {--expected-connection= : Exact configured Laravel connection name}
        {--expected-database= : Exact current target database name}
        {--expected-host= : Exact configured database host}
        {--expected-server-address= : Exact inet_server_addr() host address}
        {--expected-server-port= : Exact PostgreSQL server/configured port}
        {--expected-database-user= : Exact PostgreSQL current_user and configured user}
        {--package= : Path to the privately held reviewed source package}
        {--source-sha256= : Founder-reviewed canonical source package digest}
        {--reason= : Required publication reason}
        {--key= : Stable import idempotency key}
        {--plan-sha256= : Exact reviewed-plan digest from preview}
        {--preview : Read-only exact target plan}
        {--apply : Append one target-local revision per program and publish, without activation}
        {--activate : Separately activate the exact published successor}';

    protected $description = 'Preview, import, publish, and separately activate the reviewed CMI package on the pinned on-premise database';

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
        $targetPins = [
            'connection' => trim((string) $this->option('expected-connection')),
            'database' => trim((string) $this->option('expected-database')),
            'configured_host' => trim((string) $this->option('expected-host')),
            'server_address' => trim((string) $this->option('expected-server-address')),
            'server_port' => trim((string) $this->option('expected-server-port')),
            'database_user' => trim((string) $this->option('expected-database-user')),
        ];
        $packagePath = trim((string) $this->option('package'));
        $reviewedDigest = strtolower(trim((string) $this->option('source-sha256')));
        $reason = trim((string) $this->option('reason'));
        $idempotencyKey = trim((string) $this->option('key'));
        $confirmedPlanDigest = strtolower(trim((string) $this->option('plan-sha256')));
        if ($actorEmail === '' || $institutionCode === '' || $cycleCode === '' || $packagePath === ''
            || in_array('', $targetPins, true)
            || ! preg_match('/\A[a-f0-9]{64}\z/D', $reviewedDigest)
            || $reason === '' || $idempotencyKey === '' || mb_strlen($idempotencyKey) > 128) {
            $this->error('Provide the exact actor and target identities, package path/digest, reason, and stable idempotency key.');

            return self::FAILURE;
        }
        if (is_link($packagePath) || ! is_file($packagePath) || ! is_readable($packagePath) || filesize($packagePath) > 20_000_000) {
            $this->error('Refused: the source package must be a readable regular file under the size limit, not a symlink.');

            return self::FAILURE;
        }

        try {
            $encoded = file_get_contents($packagePath);
            if (! is_string($encoded)) {
                throw new RuntimeException('The reviewed source package could not be read.');
            }
            $package = json_decode($encoded, true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($package)) {
                throw new RuntimeException('The source package root must be a JSON object.');
            }
            $actor = User::query()->where('email', $actorEmail)->firstOrFail();
            $institution = Institution::query()->where('code', $institutionCode)->firstOrFail();
            $cycle = AcademicCycle::query()->where('institution_id', $institution->id)->where('code', $cycleCode)->firstOrFail();
            if ($this->option('preview')) {
                $review = $import->preview($package, $reviewedDigest, $targetPins, $actor, $institution, $cycle, $reason, $idempotencyKey);
                $this->line(json_encode($review, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

                return self::SUCCESS;
            }
            if (! preg_match('/\A[a-f0-9]{64}\z/D', $confirmedPlanDigest)) {
                throw new RuntimeException('A previously reviewed exact plan digest is required for apply or activation.');
            }
            $result = $this->option('apply')
                ? $import->import($package, $reviewedDigest, $targetPins, $actor, $institution, $cycle, $reason, $idempotencyKey, $confirmedPlanDigest)
                : $import->activate($package, $reviewedDigest, $targetPins, $actor, $institution, $cycle, $reason, $idempotencyKey, $confirmedPlanDigest);
        } catch (Throwable $exception) {
            $this->error('On-premise CMI promotion refused: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->line(json_encode($result, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return self::SUCCESS;
    }
}
