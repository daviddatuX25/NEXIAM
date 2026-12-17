<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Media\ManagedAssetException;
use App\Support\Media\ManagedAssetLocalFilesystem;
use App\Support\Media\PreservationCustodyLedger;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('storage:custody-register {manifest : Path to the exact approved custody manifest} {--operation= : Stable operation identity} {--operator= : Configured operator identity} {--approver= : Configured distinct approver identity} {--approval= : Configured fresh approval reference} {--quiescence= : Configured runtime-owner quiescence attestation} {--execute : Persist registration; default is dry-run} {--rollback : Audited rollback that retains entries and charges} {--recover : Bind an authorized restored source custody manifest to this exact target root} {--expected-state-version=1 : Expected custody state version for rollback or recovery binding}')]
#[Description('Preview or register local custody, or perform an explicitly authorized target-bound recovery binding')]
final class RegisterHistoricalStorageCustody extends Command
{
    public function handle(PreservationCustodyLedger $custody): int
    {
        $productionRegistrationRequested = app()->environment('production')
            && $this->option('execute')
            && ! $this->option('rollback')
            && ! $this->option('recover')
            && config('document_storage.custody.production_registration.enabled', false);
        if (! app()->environment(['local', 'testing']) && ! $productionRegistrationRequested) {
            $this->error('Historical custody operations are restricted to isolated local/testing runtimes unless the dedicated registration execution approval is configured.');

            return self::FAILURE;
        }

        $manifestPath = (string) $this->argument('manifest');
        if (is_link($manifestPath) || ! is_file($manifestPath)) {
            $this->error('The approved manifest is unavailable as a regular local file.');

            return self::INVALID;
        }
        $manifestSize = filesize($manifestPath);
        if ($manifestSize === false || $manifestSize > 65_536) {
            $this->error('The approved manifest exceeds the bounded manifest size.');

            return self::INVALID;
        }
        $manifestContents = file_get_contents($manifestPath);
        if (! is_string($manifestContents)) {
            $this->error('The approved manifest could not be read.');

            return self::FAILURE;
        }

        $operationId = (string) $this->option('operation');
        $operator = (string) $this->option('operator');
        $approver = (string) $this->option('approver');
        $approval = (string) $this->option('approval');
        $quiescence = (string) $this->option('quiescence');

        try {
            if ($this->option('recover') && $this->option('rollback')) {
                $this->error('Recovery binding and rollback are separate operations.');

                return self::INVALID;
            }
            if ($this->option('recover')) {
                if (! $this->option('execute')) {
                    $this->error('An audited recovery binding requires --execute; no state was changed.');

                    return self::INVALID;
                }
                $expectedVersion = filter_var($this->option('expected-state-version'), FILTER_VALIDATE_INT, [
                    'options' => ['min_range' => 1],
                ]);
                if ($expectedVersion === false) {
                    $this->error('The expected custody state version must be a positive integer.');

                    return self::INVALID;
                }
                $receiptId = $custody->bindRecovery(
                    $manifestContents,
                    $expectedVersion,
                    $operationId,
                    $operator,
                    $approver,
                    $approval,
                    $quiescence,
                );
                $this->line(json_encode([
                    'state' => 'recovery_bound',
                    'receipt_id' => $receiptId,
                    'source_manifest_sha256' => hash('sha256', $manifestContents),
                    'target_runtime_identity' => config('document_storage.custody.runtime_identity'),
                    'target_root_identity' => app(ManagedAssetLocalFilesystem::class)->rootIdentity(),
                    'file_bytes_copied_or_read' => false,
                    'content_integrity_verified' => false,
                ], JSON_THROW_ON_ERROR));

                return self::SUCCESS;
            }
            if ($this->option('rollback')) {
                if (! $this->option('execute')) {
                    $this->error('An audited rollback requires --execute; no state was changed.');

                    return self::INVALID;
                }
                $expectedVersion = filter_var($this->option('expected-state-version'), FILTER_VALIDATE_INT, [
                    'options' => ['min_range' => 1],
                ]);
                if ($expectedVersion === false) {
                    $this->error('The expected custody state version must be a positive integer.');

                    return self::INVALID;
                }
                $receiptId = $custody->rollbackRegistration(
                    hash('sha256', $manifestContents),
                    $expectedVersion,
                    $operationId,
                    $operator,
                    $approver,
                    $approval,
                    $quiescence,
                );
                $this->line(json_encode([
                    'state' => 'rolled_back_blocked',
                    'receipt_id' => $receiptId,
                    'bytes_removed' => false,
                    'charge_released' => false,
                ], JSON_THROW_ON_ERROR));

                return self::SUCCESS;
            }

            $result = $this->option('execute')
                ? $custody->register($manifestContents, $operationId, $operator, $approver, $approval, $quiescence)
                : $custody->preview($manifestContents, $operationId, $operator, $approver, $approval, $quiescence);
            $this->line(json_encode($result, JSON_THROW_ON_ERROR));

            return self::SUCCESS;
        } catch (ManagedAssetException $exception) {
            $this->error(json_encode([
                'state' => 'refused',
                'reason' => $exception->failureCode,
            ], JSON_THROW_ON_ERROR));

            return self::FAILURE;
        }
    }
}
