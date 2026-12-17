<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Staffing\Actions\BootstrapFirstHrAccount;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('staffing:bootstrap-first-hr {manifest : Owner-only reviewed private manifest} {--apply : Apply the reviewed plan} {--confirm-digest= : Exact plan digest from a separate preview} {--recover : Reissue activation for the original unactivated HR only} {--recovery-reference= : Unique operator-approved recovery reference}')]
#[Description('Preview or execute the one-time first-HR bootstrap or its audited activation recovery on an exact PostgreSQL target')]
final class BootstrapFirstHrAccountCommand extends Command
{
    public function handle(BootstrapFirstHrAccount $bootstrap): int
    {
        $apply = (bool) $this->option('apply');
        $recover = (bool) $this->option('recover');
        $confirmation = (string) $this->option('confirm-digest');
        $recoveryReference = (string) $this->option('recovery-reference');
        if ((! $apply && $confirmation !== '')
            || ($apply && preg_match('/^[a-f0-9]{64}$/D', $confirmation) !== 1)
            || (! $recover && $recoveryReference !== '')
            || ($recover && preg_match('/^[A-Z0-9][A-Z0-9._-]{2,63}$/D', $recoveryReference) !== 1)) {
            $this->error('Supply a valid preview/apply confirmation and, for recovery, a separate opaque recovery reference.');

            return self::FAILURE;
        }

        $manifestPath = (string) $this->argument('manifest');
        try {
            $plan = $recover
                ? $bootstrap->previewReissue($manifestPath, $recoveryReference)
                : $bootstrap->preview($manifestPath);
        } catch (Throwable) {
            $this->error('Bootstrap preflight refused. No recipient identity or activation secret was emitted.');

            return self::FAILURE;
        }

        if (! hash_equals($plan['plan_digest'], $confirmation) && $apply) {
            $this->error('The confirmation digest does not match the current reviewed plan. No bootstrap changes were made.');

            return self::FAILURE;
        }

        $this->info($apply ? 'Confirmed first-HR plan verified.' : 'Read-only first-HR plan verified.');
        $this->line('Target: exact PostgreSQL connection and server address pinned by the private manifest.');
        if ($recover) {
            $this->line('Scope: reissue activation for the original unactivated HR account only; no user, institution, role, grant, or unrelated account is created or changed.');
            $this->line('Old pending activation attempts and vouchers are revoked atomically. Any confirmed MFA factor and chosen password are preserved.');
        } else {
            $this->line('Scope: one institution, code-defined capability and role-helper definitions/grants, one pending HR account assigned only the HR role, one operator-issued activation voucher, and one audit receipt.');
            $this->line('Identity and contact details are withheld. No applicant or operational records are in scope.');
        }
        $this->line('Verified migration count: '.$plan['migration_count']);
        $this->line('Plan digest: '.$plan['plan_digest']);

        if (! $apply) {
            $this->line('No changes were made. Review this digest, then confirm it in a separate invocation with --apply --confirm-digest=<digest>.');

            return self::SUCCESS;
        }

        try {
            $result = $recover
                ? $bootstrap->reissue($manifestPath, $recoveryReference, $confirmation)
                : $bootstrap->handle($manifestPath, $confirmation);
        } catch (Throwable) {
            $this->error('Bootstrap/recovery outcome is not confirmed. Do not retry or remove artifacts; reconcile operation '.$confirmation.' and its database audit state read-only.');

            return self::FAILURE;
        }

        $this->info($recover ? 'First-HR activation reissued.' : 'First-HR bootstrap committed.');
        $this->line('Operation ID: '.$result['operation_id']);
        $this->line('Owner-only activation artifact: '.$result['artifact_path']);
        $this->line('Activation expires at: '.$result['expires_at']);
        $this->line('The recipient must choose their own password and enroll or challenge MFA through normal account setup.');

        return self::SUCCESS;
    }
}
