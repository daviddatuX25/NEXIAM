<?php

declare(strict_types=1);

namespace App\Support\Media;

use App\Models\Foundation\ManagedAsset;
use DateTimeImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

final class ManagedAssetStore
{
    private const ACTIVE_RESERVATION_STATES = ['writing', 'fenced', 'uncertain'];

    private const CHARGED_ALLOCATION_STATES = ['present', 'uncertain'];

    private const OFFICE_KEY = 'registrar';

    public function __construct(
        private readonly ManagedAssetLocalFilesystem $filesystem,
        private readonly DocumentFileProcessor $processor,
        private readonly PreservationCustodyLedger $custody,
    ) {}

    public function stage(string $family, string $ownerKey, string $operationId, UploadedFile $file, ?float $deadline = null): ManagedAsset
    {
        $deadline ??= hrtime(true) / 1_000_000_000 + max(1, (int) config('document_storage.process_timeout_seconds', 30));
        $assetFamily = $this->family($family);
        $this->assertEnabled();
        $this->assertOwnerKey($ownerKey);
        $this->assertOperationId($operationId);

        if (! $file->isValid()) {
            throw new ManagedAssetPolicyException('upload_invalid', 'The uploaded file is not valid.');
        }

        $maximumBytes = (int) config('document_storage.max_file_bytes', 0);
        if ($maximumBytes < 1) {
            throw new ManagedAssetCapacityException('file_limit_unavailable', 'Managed upload limits are unavailable.');
        }

        $sourcePath = $file->getRealPath();
        if (! is_string($sourcePath) || ! is_file($sourcePath) || is_link($sourcePath)) {
            throw new ManagedAssetUnavailableException('upload_unreadable', 'The uploaded file could not be read.');
        }

        $source = @fopen($sourcePath, 'rb');
        if (! is_resource($source)) {
            throw new ManagedAssetUnavailableException('upload_unreadable', 'The uploaded file could not be read.');
        }

        try {
            $payload = $this->filesystem->digestStream($source, $maximumBytes);
            $reservation = $this->beginStage($assetFamily, $ownerKey, $operationId, $payload);
            if (isset($reservation['failure_code'])) {
                $this->throwForFailure((string) $reservation['failure_code']);
            }

            if (isset($reservation['replay_revision_id'])) {
                return $this->assetByRevision((string) $reservation['replay_revision_id']);
            }

            $lock = $this->filesystem->acquireLock((string) $reservation['reservation_id'], true);
            if (! is_resource($lock)) {
                throw new ManagedAssetOperationInProgressException('operation_in_progress', 'The managed upload operation is already in progress.');
            }

            $verified = false;
            try {
                $assertCurrent = function () use ($reservation): void {
                    $this->assertReservationCurrent((string) $reservation['reservation_id'], (int) $reservation['generation']);
                };
                $recordObserved = function (int $bytes) use ($reservation): void {
                    $this->recordObservedBytes((string) $reservation['reservation_id'], (int) $reservation['generation'], $bytes);
                };

                $assertCurrent();
                $written = $this->filesystem->writeStream(
                    $source,
                    (string) $reservation['object_path'],
                    (int) $payload['byte_size'],
                    $assertCurrent,
                    $recordObserved,
                );

                if ($written !== $payload) {
                    throw new ManagedAssetUnavailableException('write_identity_mismatch', 'The uploaded bytes changed while they were being staged.');
                }

                $readback = $this->filesystem->digestFile((string) $reservation['object_path'], $maximumBytes);
                if ($readback !== $payload) {
                    throw new ManagedAssetUnavailableException('readback_mismatch', 'The staged asset failed private readback verification.');
                }
                $verified = true;
                $assertCurrent();

                try {
                    $inspection = $this->processor->inspect($this->filesystem->absolutePath((string) $reservation['object_path']), $deadline);
                    $this->assertInspection($inspection, $payload);
                } catch (Throwable $exception) {
                    $failureCode = $this->processorFailureCode($exception);
                    $this->recordQuarantinedStage($reservation, $payload, $failureCode, isset($inspection) && is_array($inspection) ? $inspection : null);

                    throw new ManagedAssetProcessingException($failureCode, 'The file could not pass required document processing.', $exception);
                }

                $this->finalizeStage($reservation, $assetFamily, $ownerKey, $payload, $inspection);

                return $this->assetByRevision((string) $reservation['revision_id']);
            } catch (Throwable $exception) {
                if (! $verified && ! $this->isProcessingFailure($exception)) {
                    $this->recordStageWriteFailure($reservation, $exception);
                }

                throw $exception;
            } finally {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
        } finally {
            fclose($source);
        }
    }

    public function findOperation(string $family, string $ownerKey, string $operationId): ?ManagedAsset
    {
        $family = $this->family($family);
        $this->assertEnabled();
        $this->assertOwnerKey($ownerKey);
        $this->assertOperationId($operationId);
        $receipt = DB::table('managed_asset_operation_receipts')
            ->where('family', $family->value)
            ->where('owner_key', $ownerKey)
            ->where('operation_hash', hash('sha256', $operationId))
            ->first();
        if ($receipt?->revision_id === null) {
            return null;
        }
        $revision = DB::table('managed_asset_revisions')
            ->where('revision_id', $receipt->revision_id)
            ->where('family', $family->value)
            ->where('owner_key', $ownerKey)
            ->first();
        if ($revision === null) {
            throw new ManagedAssetUnavailableException('operation_revision_unavailable', 'The operation revision is unavailable.');
        }

        return $this->toAsset($revision, (string) $receipt->id);
    }

    /** @return list<ManagedAsset> */
    public function childrenOf(string $assetId, string $revisionId, string $expectedOwnerKey): array
    {
        $this->assertEnabled();
        $this->assertOwnerKey($expectedOwnerKey);
        $source = $this->revision($assetId, $revisionId);
        $this->assertExpectedOwner($source, $expectedOwnerKey);
        $children = DB::table('managed_asset_revisions')
            ->where('parent_revision_id', $revisionId)
            ->orderBy('source_page')->limit(11)->get();
        if ($children->count() > 10) {
            throw new ManagedAssetConflictException('unexpected_derivative_count', 'The asset has an unexpected derivative closure.');
        }
        $result = [];
        foreach ($children as $child) {
            $this->assertExpectedOwner($child, $expectedOwnerKey);
            $receiptId = DB::table('managed_asset_operation_receipts')
                ->where('family', $child->family)
                ->where('owner_key', $expectedOwnerKey)
                ->where('source_revision_id', $revisionId)
                ->where('operation_hash', $child->derivation_key)
                ->value('id');
            if (! is_string($receiptId)) {
                throw new ManagedAssetUnavailableException('derivative_receipt_unavailable', 'The derivative receipt is unavailable.');
            }
            $result[] = $this->toAsset($child, $receiptId);
        }

        return $result;
    }

    /** Add an owner-controlled domain reference without moving or reclassifying the bytes. */
    public function addReference(
        string $assetId,
        string $revisionId,
        string $expectedSourceOwnerKey,
        string $targetOwnerKey,
        string $referenceType,
        string $referenceKey,
    ): void {
        $this->assertOwnerKey($expectedSourceOwnerKey);
        $this->assertOwnerKey($targetOwnerKey);
        $this->assertReferencePart($referenceType, 48);
        $this->assertReferencePart($referenceKey, 191);

        DB::transaction(function () use ($assetId, $revisionId, $expectedSourceOwnerKey, $targetOwnerKey, $referenceType, $referenceKey): void {
            $revision = $this->lockedRevision($assetId, $revisionId);
            $this->assertExpectedOwner($revision, $expectedSourceOwnerKey);
            $this->custody->assertManagedLifecycleAllowed($revision);
            $this->assertLifecycleMayGainReference($revision);

            $identity = [
                'revision_id' => $revisionId,
                'owner_key' => $targetOwnerKey,
                'reference_type' => $referenceType,
                'reference_key' => $referenceKey,
            ];
            $now = now();
            DB::table('managed_asset_references')->insertOrIgnore($identity + [
                'id' => (string) Str::uuid(),
                'reference_state' => 'active',
                'released_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('managed_asset_references')->where($identity)->update([
                'reference_state' => 'active',
                'released_at' => null,
                'updated_at' => $now,
            ]);
        });
    }

    public function releaseReference(
        string $assetId,
        string $revisionId,
        string $expectedSourceOwnerKey,
        string $targetOwnerKey,
        string $referenceType,
        string $referenceKey,
    ): void {
        $this->assertOwnerKey($expectedSourceOwnerKey);
        $this->assertOwnerKey($targetOwnerKey);
        $this->assertReferencePart($referenceType, 48);
        $this->assertReferencePart($referenceKey, 191);

        DB::transaction(function () use ($assetId, $revisionId, $expectedSourceOwnerKey, $targetOwnerKey, $referenceType, $referenceKey): void {
            $revision = $this->lockedRevision($assetId, $revisionId);
            $this->assertExpectedOwner($revision, $expectedSourceOwnerKey);
            $this->assertNotDestroying($revision);

            DB::table('managed_asset_references')
                ->where('revision_id', $revisionId)
                ->where('owner_key', $targetOwnerKey)
                ->where('reference_type', $referenceType)
                ->where('reference_key', $referenceKey)
                ->where('reference_state', 'active')
                ->update([
                    'reference_state' => 'released',
                    'released_at' => now(),
                    'updated_at' => now(),
                ]);
        });
    }

    /** Preservation-bearing holds block destruction; only restrictive holds block otherwise-authorized reads. */
    public function placeHold(
        string $assetId,
        string $revisionId,
        string $expectedSourceOwnerKey,
        string $holdKey,
        string $mode = 'preservation',
    ): void {
        $this->assertOwnerKey($expectedSourceOwnerKey);
        $this->assertReferencePart($holdKey, 191);

        if (! in_array($mode, ['preservation', 'restrict_read'], true)) {
            throw new ManagedAssetPolicyException('invalid_hold_mode', 'The managed asset hold mode is invalid.');
        }

        $lifecycleLock = $this->filesystem->acquireLock($revisionId, true);
        if (! is_resource($lifecycleLock)) {
            throw new ManagedAssetConflictException('asset_lifecycle_busy', 'The asset lifecycle is temporarily busy.');
        }
        try {
            DB::transaction(function () use ($assetId, $revisionId, $expectedSourceOwnerKey, $holdKey, $mode): void {
                $revision = $this->lockedRevision($assetId, $revisionId);
                $this->assertExpectedOwner($revision, $expectedSourceOwnerKey);
                $this->assertNotDestroying($revision);

                $identity = [
                    'revision_id' => $revisionId,
                    'hold_key' => hash('sha256', $holdKey),
                ];
                $now = now();
                DB::table('managed_asset_holds')->insertOrIgnore($identity + [
                    'id' => (string) Str::uuid(),
                    'owner_key' => $expectedSourceOwnerKey,
                    'hold_mode' => $mode,
                    'hold_state' => 'active',
                    'released_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                DB::table('managed_asset_holds')->where($identity)->update([
                    'owner_key' => $expectedSourceOwnerKey,
                    'hold_mode' => $mode,
                    'hold_state' => 'active',
                    'released_at' => null,
                    'updated_at' => $now,
                ]);
            });
        } finally {
            flock($lifecycleLock, LOCK_UN);
            fclose($lifecycleLock);
        }
    }

    public function releaseHold(string $assetId, string $revisionId, string $expectedSourceOwnerKey, string $holdKey): void
    {
        $this->assertOwnerKey($expectedSourceOwnerKey);
        $this->assertReferencePart($holdKey, 191);

        DB::transaction(function () use ($assetId, $revisionId, $expectedSourceOwnerKey, $holdKey): void {
            $revision = $this->lockedRevision($assetId, $revisionId);
            $this->assertExpectedOwner($revision, $expectedSourceOwnerKey);
            $this->assertNotDestroying($revision);

            DB::table('managed_asset_holds')
                ->where('revision_id', $revisionId)
                ->where('owner_key', $expectedSourceOwnerKey)
                ->where('hold_key', hash('sha256', $holdKey))
                ->where('hold_state', 'active')
                ->update([
                    'hold_state' => 'released',
                    'released_at' => now(),
                    'updated_at' => now(),
                ]);
        });
    }

    public function openReadLease(string $assetId, string $revisionId): ManagedAssetReadLease
    {
        $revision = $this->revision($assetId, $revisionId);
        $this->custody->assertManagedLifecycleAllowed($revision);
        $parentLock = null;
        if (is_string($revision->parent_revision_id)) {
            $parentLock = $this->filesystem->acquireLock((string) $revision->parent_revision_id, false);
            if (! is_resource($parentLock)) {
                throw new ManagedAssetUnavailableException('asset_lifecycle_busy', 'The managed asset is temporarily unavailable.');
            }
        }
        $lock = $this->filesystem->acquireLock($revisionId, false);
        if (! is_resource($lock)) {
            if (is_resource($parentLock)) {
                flock($parentLock, LOCK_UN);
                fclose($parentLock);
            }
            throw new ManagedAssetUnavailableException('asset_lifecycle_busy', 'The managed asset is temporarily unavailable.');
        }

        $claimId = (string) Str::uuid();
        try {
            $metadata = DB::transaction(function () use ($assetId, $revisionId, $claimId): object {
                $revision = $this->lockedRevision($assetId, $revisionId);
                $this->assertReadable($revision);
                $now = now();
                DB::table('managed_asset_read_claims')->insert([
                    'id' => $claimId,
                    'revision_id' => $revisionId,
                    'claim_state' => 'open',
                    'opened_at' => $now,
                    'expires_at' => $now->copy()->addMinutes(30),
                    'closed_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                return $revision;
            });

            $maximumBytes = max(
                (int) config('document_storage.max_file_bytes', 0),
                (int) config('document_storage.max_derivative_page_bytes', 0),
            );
            $actual = $this->filesystem->digestFile((string) $metadata->object_path, $maximumBytes);
            if ($actual['byte_size'] !== (int) $metadata->byte_size
                || ! is_string($metadata->sha256)
                || ! hash_equals((string) $metadata->sha256, $actual['sha256'])) {
                $this->markRevisionUnavailable($revisionId, 'read_checksum_mismatch', $actual['byte_size']);
                throw new ManagedAssetUnavailableException('asset_integrity_failed', 'The managed asset failed integrity verification.');
            }

            $stream = $this->filesystem->openFile((string) $metadata->object_path);

            return new ManagedAssetReadLease(
                assetId: (string) $metadata->asset_id,
                revisionId: (string) $metadata->revision_id,
                mime: (string) $metadata->mime_type,
                byteSize: (int) $metadata->byte_size,
                sha256: (string) $metadata->sha256,
                stream: $stream,
                lockHandle: array_values(array_filter([$parentLock, $lock], 'is_resource')),
                releaseClaim: fn (): int => DB::table('managed_asset_read_claims')
                    ->where('id', $claimId)
                    ->where('claim_state', 'open')
                    ->update(['claim_state' => 'closed', 'closed_at' => now(), 'updated_at' => now()]),
            );
        } catch (Throwable $exception) {
            try {
                DB::table('managed_asset_read_claims')
                    ->where('id', $claimId)
                    ->where('claim_state', 'open')
                    ->update(['claim_state' => 'closed', 'closed_at' => now(), 'updated_at' => now()]);
            } catch (Throwable) {
                // A later reconciliation closes the durable claim after acquiring the object lock.
            }

            foreach ([$lock, $parentLock] as $lockHandle) {
                if (is_resource($lockHandle)) {
                    flock($lockHandle, LOCK_UN);
                    fclose($lockHandle);
                }
            }

            throw $exception;
        }
    }

    /**
     * @return list<ManagedAsset>
     */
    public function createSafeDerivatives(string $assetId, string $revisionId, string $expectedSourceOwnerKey, ?float $deadline = null): array
    {
        $deadline ??= hrtime(true) / 1_000_000_000 + max(1, (int) config('document_storage.process_timeout_seconds', 30));
        $this->assertEnabled();
        $this->assertOwnerKey($expectedSourceOwnerKey);
        $source = $this->revision($assetId, $revisionId);
        $this->custody->assertManagedLifecycleAllowed($source);
        $this->assertExpectedOwner($source, $expectedSourceOwnerKey);
        if (is_string($source->parent_revision_id)) {
            throw new ManagedAssetPolicyException('derivative_source_not_original', 'Safe previews can only be generated from an original managed asset.');
        }

        $this->assertReadable($source);

        if (! is_string($source->sha256) || ! is_string($source->processor) || $source->processor === '') {
            throw new ManagedAssetUnavailableException('asset_processing_provenance_missing', 'The managed asset is unavailable for preview processing.');
        }

        $operationHash = hash('sha256', 'safe-derivatives:v1:'.$revisionId.':'.$source->sha256.':'.$source->processor);
        $payloadHash = hash('sha256', $source->sha256."\0".$source->processor);
        $run = $this->beginDerivativeRun($source, $expectedSourceOwnerKey, $operationHash, $payloadHash);
        if (isset($run['failure_code'])) {
            $this->throwForFailure((string) $run['failure_code']);
        }
        if (isset($run['replay_receipt_id'])) {
            return $this->derivativesForReceipt($revisionId, $operationHash, (string) $run['replay_receipt_id']);
        }

        $lock = $this->filesystem->acquireLock((string) $run['reservation_id'], true);
        if (! is_resource($lock)) {
            throw new ManagedAssetOperationInProgressException('operation_in_progress', 'Preview processing is already in progress.');
        }

        $sourceLease = null;
        $workDirectory = null;
        $outputs = [];
        try {
            $this->assertReservationCurrent((string) $run['reservation_id'], (int) $run['generation']);
            $sourceLease = $this->openReadLease($assetId, $revisionId);
            $workDirectory = $this->filesystem->ensureWorkDirectory((string) $run['reservation_id']);
            $absoluteSource = $this->filesystem->absolutePath((string) $source->object_path);

            try {
                $outputs = $this->processor->createSafeDerivatives($absoluteSource, $workDirectory, $deadline);
            } catch (Throwable $exception) {
                $failureCode = $this->processorFailureCode($exception);
                $this->recordDerivativeFailure($run, $failureCode);

                throw new ManagedAssetProcessingException($failureCode, 'A safe document preview could not be generated.', $exception);
            }

            if (! array_is_list($outputs) || $outputs === []) {
                $this->recordDerivativeFailure($run, 'derivative_output_missing');
                throw new ManagedAssetProcessingException('derivative_output_missing', 'A safe document preview could not be generated.');
            }

            $maximumPages = max(1, (int) config('document_storage.max_pdf_pages', 10));
            $maximumPageBytes = (int) config('document_storage.max_derivative_page_bytes', 0);
            $maximumTotalBytes = (int) config('document_storage.max_derivative_total_bytes', 0);
            if ($maximumPageBytes < 1 || $maximumTotalBytes < 1 || count($outputs) > $maximumPages) {
                $this->recordDerivativeFailure($run, 'derivative_policy_unavailable');
                throw new ManagedAssetProcessingException('derivative_policy_unavailable', 'Safe preview limits are unavailable.');
            }

            $normalizedOutputs = [];
            $seenPages = [];
            $temporaryBytes = 0;
            foreach ($outputs as $output) {
                if (! is_array($output)
                    || ! isset($output['path'], $output['mime'], $output['byte_size'], $output['sha256'], $output['processor'], $output['source_page'])
                    || ! is_string($output['path'])
                    || $output['mime'] !== 'image/png'
                    || ! is_int($output['byte_size'])
                    || $output['byte_size'] < 1
                    || $output['byte_size'] > $maximumPageBytes
                    || ! is_string($output['sha256'])
                    || preg_match('/^[a-f0-9]{64}$/D', $output['sha256']) !== 1
                    || ! is_string($output['processor'])
                    || $output['processor'] === ''
                    || ! is_int($output['source_page'])
                    || $output['source_page'] < 1
                    || $output['source_page'] > $maximumPages
                    || isset($seenPages[$output['source_page']])) {
                    $this->recordDerivativeFailure($run, 'derivative_output_invalid');
                    throw new ManagedAssetProcessingException('derivative_output_invalid', 'The document processor returned an invalid preview.');
                }

                $safePath = $this->filesystem->absoluteWorkFile($workDirectory, $output['path']);
                $stream = @fopen($safePath, 'rb');
                if (! is_resource($stream)) {
                    $this->recordDerivativeFailure($run, 'derivative_output_unavailable');
                    throw new ManagedAssetProcessingException('derivative_output_unavailable', 'The document processor returned an unavailable preview.');
                }
                try {
                    $actual = $this->filesystem->digestStream($stream, $maximumPageBytes);
                } finally {
                    fclose($stream);
                }

                if ($actual['byte_size'] !== $output['byte_size'] || ! hash_equals($output['sha256'], $actual['sha256'])) {
                    $this->recordDerivativeFailure($run, 'derivative_checksum_mismatch');
                    throw new ManagedAssetProcessingException('derivative_checksum_mismatch', 'The document processor preview failed integrity verification.');
                }

                $seenPages[$output['source_page']] = true;
                $temporaryBytes += $actual['byte_size'];
                if ($temporaryBytes > $maximumTotalBytes) {
                    $this->recordDerivativeFailure($run, 'derivative_total_limit_exceeded');
                    throw new ManagedAssetProcessingException('derivative_total_limit_exceeded', 'The document preview exceeds its configured output limit.');
                }

                $normalizedOutputs[] = $output + ['absolute_path' => $safePath];
            }

            usort($normalizedOutputs, static fn (array $left, array $right): int => $left['source_page'] <=> $right['source_page']);
            $this->recordObservedBytes((string) $run['reservation_id'], (int) $run['generation'], $temporaryBytes);
            $children = $this->createDerivativeRevisionRows($source, $run, $normalizedOutputs);
            $writtenBytes = 0;

            foreach ($normalizedOutputs as $index => $output) {
                $this->assertReservationCurrent((string) $run['reservation_id'], (int) $run['generation']);
                $sourceStream = @fopen($output['absolute_path'], 'rb');
                if (! is_resource($sourceStream)) {
                    throw new ManagedAssetProcessingException('derivative_output_unavailable', 'The document processor returned an unavailable preview.');
                }

                try {
                    $write = $this->filesystem->writeStream(
                        $sourceStream,
                        (string) $children[$index]['object_path'],
                        (int) $output['byte_size'],
                        function () use ($run): void {
                            $this->assertReservationCurrent((string) $run['reservation_id'], (int) $run['generation']);
                        },
                        function (int $bytes) use ($run, $temporaryBytes, $writtenBytes): void {
                            $this->recordObservedBytes(
                                (string) $run['reservation_id'],
                                (int) $run['generation'],
                                $temporaryBytes + $writtenBytes + $bytes,
                            );
                        },
                    );
                } finally {
                    fclose($sourceStream);
                }

                $readback = $this->filesystem->digestFile((string) $children[$index]['object_path'], $maximumPageBytes);
                if ($write !== ['byte_size' => (int) $output['byte_size'], 'sha256' => $output['sha256']]
                    || $readback !== $write) {
                    throw new ManagedAssetProcessingException('derivative_readback_mismatch', 'The private preview failed readback verification.');
                }
                $writtenBytes += (int) $output['byte_size'];
            }

            $removedWork = $this->filesystem->removeWorkDirectory((string) $run['reservation_id']);
            $remainingTemporaryBytes = $removedWork ? 0 : $this->filesystem->workDirectoryBytes((string) $run['reservation_id']);
            $this->finishDerivativeRun($source, $run, $children, $normalizedOutputs, $writtenBytes, $remainingTemporaryBytes);

            return $this->derivativesForReceipt($revisionId, $operationHash, (string) $run['receipt_id']);
        } catch (Throwable $exception) {
            if (! $exception instanceof ManagedAssetProcessingException
                && ! $exception instanceof ManagedAssetConflictException) {
                $this->recordDerivativeFailure($run, 'derivative_storage_failed');
            }

            throw $exception;
        } finally {
            if ($sourceLease instanceof ManagedAssetReadLease) {
                $sourceLease->close();
            }
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * Claim destruction only after the owner has independently approved retention eligibility.
     * The claim refuses active references/holds and serializes against open readers.
     */
    public function claimDestruction(
        string $assetId,
        string $revisionId,
        string $expectedSourceOwnerKey,
        string $operationId,
    ): string {
        $this->assertOperationId($operationId);
        $this->assertOwnerKey($expectedSourceOwnerKey);
        $revision = $this->revision($assetId, $revisionId);
        $this->custody->assertManagedLifecycleAllowed($revision);
        $this->assertExpectedOwner($revision, $expectedSourceOwnerKey);
        $parentLock = is_string($revision->parent_revision_id)
            ? $this->filesystem->acquireLock((string) $revision->parent_revision_id, true)
            : null;
        if (is_string($revision->parent_revision_id) && ! is_resource($parentLock)) {
            throw new ManagedAssetConflictException('asset_lifecycle_busy', 'The source lifecycle is temporarily busy.');
        }
        $lock = $this->filesystem->acquireLock($revisionId, true);
        if (! is_resource($lock)) {
            if (is_resource($parentLock)) {
                flock($parentLock, LOCK_UN);
                fclose($parentLock);
            }
            throw new ManagedAssetConflictException('active_read_lease', 'The asset cannot be destroyed while a read is active.');
        }

        try {
            return DB::transaction(function () use ($assetId, $revisionId, $expectedSourceOwnerKey, $operationId): string {
                $revision = $this->lockedRevision($assetId, $revisionId);
                $this->assertExpectedOwner($revision, $expectedSourceOwnerKey);

                $operationHash = hash('sha256', $operationId);
                $existing = DB::table('managed_asset_destruction_claims')
                    ->where('revision_id', $revisionId)
                    ->where('operation_hash', $operationHash)
                    ->lockForUpdate()
                    ->first();
                if ($existing !== null) {
                    if (in_array($existing->claim_state, ['claimed', 'unlinking', 'destroyed'], true)) {
                        return (string) $existing->id;
                    }

                    throw new ManagedAssetConflictException('destruction_claim_failed', 'The destruction operation requires reconciliation.');
                }

                $this->assertNotDestroying($revision);
                if (DB::table('managed_asset_references')->where('revision_id', $revisionId)->where('reference_state', 'active')->exists()) {
                    throw new ManagedAssetConflictException('asset_referenced', 'The asset still has active owner references.');
                }
                if ($this->hasEffectiveDestructionHold($revision)) {
                    throw new ManagedAssetConflictException('asset_held', 'The asset is protected by an active hold.');
                }

                $hasDependentBytes = DB::table('managed_asset_revisions as child')
                    ->join('managed_asset_allocations as allocation', 'allocation.revision_id', '=', 'child.revision_id')
                    ->where('child.parent_revision_id', $revisionId)
                    ->whereIn('allocation.allocation_state', self::CHARGED_ALLOCATION_STATES)
                    ->exists();
                $hasActiveDerivation = DB::table('managed_asset_capacity_reservations')
                    ->where('source_revision_id', $revisionId)
                    ->whereIn('reservation_state', self::ACTIVE_RESERVATION_STATES)
                    ->exists();
                if ($hasDependentBytes || $hasActiveDerivation) {
                    throw new ManagedAssetConflictException('dependent_asset_present', 'The asset has a retained or unresolved derived object.');
                }

                $allocation = DB::table('managed_asset_allocations')->where('revision_id', $revisionId)->lockForUpdate()->first();
                if ($allocation === null || ! in_array($allocation->allocation_state, self::CHARGED_ALLOCATION_STATES, true)) {
                    throw new ManagedAssetUnavailableException('asset_unavailable', 'The managed asset is unavailable for destruction.');
                }

                $claimId = (string) Str::uuid();
                $now = now();
                DB::table('managed_asset_read_claims')
                    ->where('revision_id', $revisionId)
                    ->where('claim_state', 'open')
                    ->update(['claim_state' => 'closed', 'closed_at' => $now, 'updated_at' => $now]);
                DB::table('managed_asset_destruction_claims')->insert([
                    'id' => $claimId,
                    'revision_id' => $revisionId,
                    'operation_hash' => $operationHash,
                    'generation' => 1,
                    'claim_state' => 'claimed',
                    'expected_bytes' => (int) $allocation->charged_bytes,
                    'failure_code' => null,
                    'completed_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                DB::table('managed_asset_revisions')->where('revision_id', $revisionId)->update([
                    'lifecycle_state' => 'destruction_claimed',
                    'updated_at' => $now,
                ]);

                return $claimId;
            });
        } finally {
            foreach ([$lock, $parentLock] as $lockHandle) {
                if (is_resource($lockHandle)) {
                    flock($lockHandle, LOCK_UN);
                    fclose($lockHandle);
                }
            }
        }
    }

    public function completeDestruction(string $claimId): ManagedAssetDestructionReceipt
    {
        $claim = DB::table('managed_asset_destruction_claims')->where('id', $claimId)->first();
        if ($claim === null) {
            throw new ManagedAssetUnavailableException('destruction_claim_unavailable', 'The destruction claim is unavailable.');
        }

        $revision = DB::table('managed_asset_revisions')->where('revision_id', $claim->revision_id)->first();
        if ($revision === null) {
            throw new ManagedAssetUnavailableException('asset_unavailable', 'The managed asset is unavailable.');
        }
        $this->custody->assertManagedLifecycleAllowed($revision);

        if ($claim->claim_state === 'destroyed') {
            return new ManagedAssetDestructionReceipt(
                (string) $claim->id,
                (string) $revision->asset_id,
                (string) $revision->revision_id,
                'destroyed',
                $claim->reclaimed_bytes === null ? null : (int) $claim->reclaimed_bytes,
            );
        }

        $parentLock = is_string($revision->parent_revision_id)
            ? $this->filesystem->acquireLock((string) $revision->parent_revision_id, true)
            : null;
        if (is_string($revision->parent_revision_id) && ! is_resource($parentLock)) {
            throw new ManagedAssetConflictException('asset_lifecycle_busy', 'The source lifecycle is temporarily busy.');
        }
        $lock = $this->filesystem->acquireLock((string) $revision->revision_id, true);
        if (! is_resource($lock)) {
            if (is_resource($parentLock)) {
                flock($parentLock, LOCK_UN);
                fclose($parentLock);
            }
            throw new ManagedAssetConflictException('active_read_lease', 'The asset cannot be destroyed while a read is active.');
        }

        try {
            $preUnlink = DB::transaction(function () use ($claimId, $revision): object {
                $lockedRevision = $this->lockedRevision((string) $revision->asset_id, (string) $revision->revision_id);
                $lockedClaim = DB::table('managed_asset_destruction_claims')->where('id', $claimId)->lockForUpdate()->first();
                if ($lockedRevision->lifecycle_state !== 'destruction_claimed'
                    || $lockedClaim === null
                    || ! in_array($lockedClaim->claim_state, ['claimed', 'unlinking'], true)) {
                    throw new ManagedAssetConflictException('destruction_claim_changed', 'The destruction claim changed before completion.');
                }
                if ($this->hasEffectiveDestructionHold($lockedRevision)) {
                    throw new ManagedAssetConflictException('asset_held', 'The asset is protected by an active hold.');
                }

                if ($lockedClaim->claim_state === 'unlinking') {
                    return $lockedClaim;
                }
                $path = $this->filesystem->absolutePath((string) $lockedRevision->object_path);
                $present = (file_exists($path) || is_link($path)) && is_file($path) && ! is_link($path);
                $bytes = $present ? (int) filesize($path) : null;
                DB::table('managed_asset_destruction_claims')->where('id', $claimId)->update([
                    'claim_state' => 'unlinking',
                    'pre_unlink_present' => $present,
                    'pre_unlink_bytes' => $bytes,
                    'unlink_started_at' => now(),
                    'updated_at' => now(),
                ]);

                return DB::table('managed_asset_destruction_claims')->where('id', $claimId)->first();
            });
            $locator = (string) $revision->object_path;
            $path = $this->filesystem->absolutePath($locator);
            $present = file_exists($path) || is_link($path);
            $reclaimedBytes = $present && is_file($path) && ! is_link($path) ? (int) filesize($path) : null;
            $deleted = ! $present || $this->filesystem->unlinkObject($locator);
            $absent = ! file_exists($path) && ! is_link($path);
            $recoveredUnlink = ! $present && (bool) $preUnlink->pre_unlink_present;
            $destroyed = $absent && ($present || $recoveredUnlink);
            if (! $deleted || ! $absent) {
                DB::transaction(function () use ($claimId): void {
                    DB::table('managed_asset_destruction_claims')->where('id', $claimId)->update([
                        'claim_state' => 'unlinking',
                        'failure_code' => 'object_delete_unconfirmed',
                        'updated_at' => now(),
                    ]);
                    DB::table('managed_asset_allocations')->where('revision_id', function ($query) use ($claimId): void {
                        $query->select('revision_id')->from('managed_asset_destruction_claims')->where('id', $claimId);
                    })->update(['allocation_state' => 'uncertain', 'updated_at' => now()]);
                });

                return new ManagedAssetDestructionReceipt(
                    (string) $claim->id,
                    (string) $revision->asset_id,
                    (string) $revision->revision_id,
                    'uncertain',
                    0,
                    'object_delete_unconfirmed',
                );
            }

            DB::transaction(function () use ($claimId, $revision, $reclaimedBytes, $destroyed, $recoveredUnlink): void {
                $lockedRevision = $this->lockedRevision((string) $revision->asset_id, (string) $revision->revision_id);
                $lockedClaim = DB::table('managed_asset_destruction_claims')->where('id', $claimId)->lockForUpdate()->first();
                if ($lockedRevision->lifecycle_state !== 'destruction_claimed'
                    || $lockedClaim === null
                    || $lockedClaim->claim_state !== 'unlinking') {
                    throw new ManagedAssetConflictException('destruction_claim_changed', 'The destruction claim changed before completion.');
                }

                $now = now();
                DB::table('managed_asset_allocations')->where('revision_id', $revision->revision_id)->update([
                    'allocation_state' => $destroyed ? 'reclaimed' : 'uncertain',
                    'charged_bytes' => $destroyed ? 0 : max(1, (int) $revision->byte_size),
                    'reclaimed_at' => $destroyed ? $now : null,
                    'updated_at' => $now,
                ]);
                DB::table('managed_asset_revisions')->where('revision_id', $revision->revision_id)->update([
                    'lifecycle_state' => $destroyed ? 'destroyed' : 'unavailable',
                    'failure_code' => $destroyed ? null : 'object_missing_before_destruction',
                    'updated_at' => $now,
                ]);
                DB::table('managed_asset_destruction_claims')->where('id', $claimId)->update([
                    'claim_state' => $destroyed ? 'destroyed' : 'failed',
                    'reclaimed_bytes' => $destroyed ? ($recoveredUnlink ? null : $reclaimedBytes) : null,
                    'failure_code' => $destroyed ? null : 'object_missing_before_destruction',
                    'completed_at' => $now,
                    'updated_at' => $now,
                ]);
            });

            return new ManagedAssetDestructionReceipt(
                (string) $claim->id,
                (string) $revision->asset_id,
                (string) $revision->revision_id,
                $destroyed ? 'destroyed' : 'missing',
                $recoveredUnlink ? null : ($reclaimedBytes === null ? null : (int) $reclaimedBytes),
                $destroyed ? null : 'object_missing_before_destruction',
            );
        } finally {
            foreach ([$lock, $parentLock] as $lockHandle) {
                if (is_resource($lockHandle)) {
                    flock($lockHandle, LOCK_UN);
                    fclose($lockHandle);
                }
            }
        }
    }

    /** @return array{measurement_state:string,total_bytes:?int,free_bytes:?int,physical_safety_reserve_bytes:?int,application_ceiling_bytes:?int,committed_bytes:int,preservation_custody_bytes:int,reserved_bytes:int,physical_headroom_bytes:?int,application_headroom_bytes:?int,registrar_office_ceiling_bytes:?int,registrar_office_committed_bytes:int,registrar_office_reserved_bytes:int,registrar_office_headroom_bytes:?int,growth_allowed:bool,inventory_state:string,unknown_file_count:int,unknown_byte_size:int,inventory_measured_at:?string,measured_at:?string,measurement_source:?string} */
    public function capacitySummary(): array
    {
        $this->ensureCapacityRow();
        $measurement = DB::table('managed_storage_capacity_measurements')->where('id', 1)->first();
        if (! $this->custody->currentCustodyIsValid()) {
            DB::table('managed_storage_capacity_measurements')->where('id', 1)->update([
                'inventory_state' => 'partial',
                'inventory_measured_at' => now(),
                'updated_at' => now(),
            ]);
            $measurement = DB::table('managed_storage_capacity_measurements')->where('id', 1)->first();
        }
        if ($measurement === null) {
            return $this->unknownCapacitySummary();
        }

        $maximumAge = (int) config('document_storage.capacity_measurement_max_age_seconds', 0);
        $measuredAt = $measurement->measured_at === null ? null : new DateTimeImmutable((string) $measurement->measured_at);
        $fresh = $maximumAge > 0 && $measuredAt !== null && $measuredAt->getTimestamp() >= now()->subSeconds($maximumAge)->getTimestamp();
        $inventoryMeasuredAt = $measurement->inventory_measured_at === null ? null : new DateTimeImmutable((string) $measurement->inventory_measured_at);
        $inventoryFresh = $this->inventoryIsFresh($measurement);
        $inventoryState = $measurement->inventory_state === 'complete' && ! $inventoryFresh
            ? 'stale'
            : (string) $measurement->inventory_state;
        $custodyCommitted = $this->custody->chargedBytes();
        $committed = (int) DB::table('managed_asset_allocations')
            ->whereIn('allocation_state', self::CHARGED_ALLOCATION_STATES)
            ->sum('charged_bytes')
            - $this->custody->conflictingManagedAllocationBytes()
            + $custodyCommitted;
        $reservationRows = DB::table('managed_asset_capacity_reservations')
            ->whereIn('reservation_state', self::ACTIVE_RESERVATION_STATES)
            ->get(['reserved_bytes', 'observed_bytes']);
        $reserved = 0;
        $physicalPending = 0;
        foreach ($reservationRows as $reservation) {
            $reserved += (int) $reservation->reserved_bytes;
            $physicalPending += max(0, (int) $reservation->reserved_bytes - (int) $reservation->observed_bytes);
        }
        $reserved = max(0, $reserved - $this->custody->conflictingManagedReservationBytes());

        $applicationCeiling = $measurement->application_ceiling_bytes === null ? null : (int) $measurement->application_ceiling_bytes;
        $physicalReserve = $measurement->physical_safety_reserve_bytes === null ? null : (int) $measurement->physical_safety_reserve_bytes;
        $freeBytes = $measurement->free_bytes === null ? null : (int) $measurement->free_bytes;
        $measurementState = $measurement->measurement_state === 'failed'
            ? 'failed'
            : ($measuredAt === null ? 'unknown' : ($fresh && $measurement->measurement_state === 'measured' ? 'measured' : 'stale'));
        $physicalHeadroom = $measurementState === 'measured' && $freeBytes !== null && $physicalReserve !== null
            ? max(0, $freeBytes - $physicalReserve - $physicalPending)
            : null;
        $applicationHeadroom = $applicationCeiling === null
            ? null
            : max(0, $applicationCeiling - $committed - $reserved);
        $registrarOfficeCeiling = $measurement->registrar_office_ceiling_bytes === null ? null : (int) $measurement->registrar_office_ceiling_bytes;
        $registrarOfficeCommitted = (int) DB::table('managed_asset_allocations')
            ->where('office_key', self::OFFICE_KEY)
            ->whereIn('allocation_state', self::CHARGED_ALLOCATION_STATES)
            ->sum('charged_bytes')
            - $this->custody->conflictingManagedAllocationBytes(self::OFFICE_KEY);
        $registrarOfficeReserved = (int) DB::table('managed_asset_capacity_reservations')
            ->where('office_key', self::OFFICE_KEY)
            ->whereIn('reservation_state', self::ACTIVE_RESERVATION_STATES)
            ->sum('reserved_bytes');
        $registrarOfficeReserved = max(
            0,
            $registrarOfficeReserved - $this->custody->conflictingManagedReservationBytes(self::OFFICE_KEY),
        );
        $registrarOfficeHeadroom = $registrarOfficeCeiling === null
            ? null
            : max(0, $registrarOfficeCeiling - $registrarOfficeCommitted - $registrarOfficeReserved);

        return [
            'measurement_state' => $measurementState,
            'total_bytes' => $measurement->total_bytes === null ? null : (int) $measurement->total_bytes,
            'free_bytes' => $freeBytes,
            'physical_safety_reserve_bytes' => $physicalReserve,
            'application_ceiling_bytes' => $applicationCeiling,
            'registrar_office_ceiling_bytes' => $registrarOfficeCeiling,
            'registrar_office_committed_bytes' => $registrarOfficeCommitted,
            'registrar_office_reserved_bytes' => $registrarOfficeReserved,
            'registrar_office_headroom_bytes' => $registrarOfficeHeadroom,
            'preservation_custody_bytes' => $custodyCommitted,
            'committed_bytes' => $committed,
            'reserved_bytes' => $reserved,
            'physical_headroom_bytes' => $physicalHeadroom,
            'application_headroom_bytes' => $applicationHeadroom,
            'growth_allowed' => $inventoryFresh
                && $physicalHeadroom !== null
                && $physicalHeadroom > 0
                && $applicationHeadroom !== null
                && $applicationHeadroom > 0
                && $registrarOfficeHeadroom !== null
                && $registrarOfficeHeadroom > 0,
            'inventory_state' => $inventoryState,
            'unknown_file_count' => (int) $measurement->unknown_file_count,
            'unknown_byte_size' => (int) $measurement->unknown_byte_size,
            'inventory_measured_at' => $inventoryMeasuredAt?->format(DATE_ATOM),
            'measured_at' => $measuredAt?->format(DATE_ATOM),
            'measurement_source' => $measurement->measurement_source,
        ];

    }

    /** Fence expired producers before releasing only reservations proven absent. */
    public function expireReservations(int $limit = 100): array
    {
        $limit = max(1, min($limit, 500));
        $this->ensureCapacityRow();
        $expired = DB::table('managed_asset_capacity_reservations')
            ->whereIn('reservation_state', ['writing', 'uncertain'])
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->orderBy('created_at')
            ->limit($limit)
            ->get();
        $result = ['fenced' => 0, 'released' => 0, 'uncertain' => 0, 'active' => 0];

        foreach ($expired as $candidate) {
            $fenced = DB::transaction(function () use ($candidate): ?object {
                DB::table('managed_storage_capacity_measurements')->where('id', 1)->lockForUpdate()->first();
                $reservation = DB::table('managed_asset_capacity_reservations')->where('id', $candidate->id)->lockForUpdate()->first();
                if ($reservation === null
                    || ! in_array($reservation->reservation_state, ['writing', 'uncertain'], true)
                    || $reservation->expires_at === null
                    || $reservation->expires_at > now()) {
                    return null;
                }
                try {
                    $this->assertReservationCustodySafe($reservation);
                } catch (ManagedAssetConflictException) {
                    return null;
                }

                DB::table('managed_asset_capacity_reservations')->where('id', $reservation->id)->update([
                    'reservation_state' => 'fenced',
                    'generation' => (int) $reservation->generation + 1,
                    'updated_at' => now(),
                ]);

                return DB::table('managed_asset_capacity_reservations')->where('id', $reservation->id)->first();
            });
            if ($fenced === null) {
                continue;
            }
            $result['fenced']++;

            $lock = $this->filesystem->acquireLock((string) $fenced->id, true);
            if (! is_resource($lock)) {
                $result['active']++;

                continue;
            }

            try {
                $actualBytes = 0;
                $unknownBytes = false;
                $operation = $fenced->operation_id === null
                    ? null
                    : DB::table('managed_asset_operation_receipts')->where('id', $fenced->operation_id)->first();
                $isCompleted = $operation?->receipt_state === 'available';

                if ($fenced->reservation_kind === 'original') {
                    try {
                        $path = $this->filesystem->absolutePath((string) $fenced->object_path);
                        if (is_link($path)) {
                            $unknownBytes = true;
                        } elseif (is_file($path)) {
                            $actualBytes = (int) filesize($path);
                        } elseif (file_exists($path)) {
                            $unknownBytes = true;
                        }
                    } catch (Throwable) {
                        $unknownBytes = true;
                    }
                } else {
                    try {
                        $actualBytes = $this->filesystem->workDirectoryBytes((string) $fenced->id);
                    } catch (Throwable) {
                        $unknownBytes = true;
                    }

                    if (! $isCompleted && $operation !== null && $fenced->source_revision_id !== null) {
                        $children = DB::table('managed_asset_revisions')
                            ->where('parent_revision_id', $fenced->source_revision_id)
                            ->where('derivation_key', $operation->operation_hash)
                            ->get(['object_path']);
                        foreach ($children as $child) {
                            try {
                                $childPath = $this->filesystem->absolutePath((string) $child->object_path);
                                if (is_link($childPath)) {
                                    $unknownBytes = true;
                                } elseif (is_file($childPath)) {
                                    $actualBytes += (int) filesize($childPath);
                                } elseif (file_exists($childPath)) {
                                    $unknownBytes = true;
                                }
                            } catch (Throwable) {
                                $unknownBytes = true;
                            }
                        }
                    }
                }

                $present = $actualBytes > 0 || $unknownBytes;
                if (! $present && $fenced->reservation_kind === 'derivative') {
                    $this->filesystem->removeWorkDirectory((string) $fenced->id);
                }
                DB::transaction(function () use ($fenced, $present, $actualBytes, $unknownBytes, $isCompleted): void {
                    DB::table('managed_storage_capacity_measurements')->where('id', 1)->lockForUpdate()->first();
                    $reservation = DB::table('managed_asset_capacity_reservations')->where('id', $fenced->id)->lockForUpdate()->first();
                    if ($reservation === null || $reservation->reservation_state !== 'fenced') {
                        return;
                    }

                    $now = now();
                    if (! $present) {
                        DB::table('managed_asset_capacity_reservations')->where('id', $fenced->id)->update([
                            'reservation_state' => 'released',
                            'reserved_bytes' => 0,
                            'observed_bytes' => 0,
                            'updated_at' => $now,
                        ]);
                        if (! $isCompleted) {
                            DB::table('managed_asset_operation_receipts')->where('id', $fenced->operation_id)->update([
                                'receipt_state' => 'failed',
                                'failure_code' => 'reservation_expired',
                                'updated_at' => $now,
                            ]);
                            if ($fenced->revision_id !== null) {
                                DB::table('managed_asset_revisions')->where('revision_id', $fenced->revision_id)->update([
                                    'lifecycle_state' => 'unavailable',
                                    'failure_code' => 'reservation_expired',
                                    'updated_at' => $now,
                                ]);
                            }
                        }
                    } else {
                        DB::table('managed_asset_capacity_reservations')->where('id', $fenced->id)->update([
                            'reservation_state' => 'uncertain',
                            'reserved_bytes' => $unknownBytes ? max((int) $reservation->reserved_bytes, $actualBytes) : $actualBytes,
                            'observed_bytes' => $actualBytes,
                            'updated_at' => $now,
                        ]);
                        if (! $isCompleted) {
                            DB::table('managed_asset_operation_receipts')->where('id', $fenced->operation_id)->update([
                                'receipt_state' => 'failed',
                                'failure_code' => 'reservation_expired',
                                'updated_at' => $now,
                            ]);
                        }
                    }
                });
                $result[$present ? 'uncertain' : 'released']++;
            } finally {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
        }

        return $result;
    }

    /** Reconcile managed database rows against privately stored bytes without exposing locators. */
    public function reconcile(int $limit = 100): array
    {
        $limit = max(1, min($limit, 500));
        $this->ensureCapacityRow();
        $runId = (string) Str::uuid();
        $startedAt = now();
        DB::table('managed_storage_reconciliation_runs')->insert([
            'id' => $runId,
            'run_state' => 'running',
            'result_counts' => json_encode([], JSON_THROW_ON_ERROR),
            'failure_code' => null,
            'started_at' => $startedAt,
            'completed_at' => null,
            'created_at' => $startedAt,
            'updated_at' => $startedAt,
        ]);

        $counts = [
            'expired_reservations' => ['fenced' => 0, 'released' => 0, 'uncertain' => 0, 'active' => 0],
            'released_reservations' => 0,
            'finalized_originals' => 0,
            'finalized_derivatives' => 0,
            'missing_objects' => 0,
            'corrupt_objects' => 0,
            'unavailable_objects' => 0,
            'active_producers' => 0,
            'unknown_files' => 0,
            'unknown_bytes' => 0,
            'stale_read_claims_closed' => 0,
            'failed_items' => 0,
            'custody_entries_valid' => 0,
            'custody_missing' => 0,
            'custody_invalid' => 0,
        ];

        try {
            $custodyByLocator = [];
            $custodySeen = [];
            foreach ($this->custody->entriesForReconciliation() as $custodyEntry) {
                $custodyByLocator[(string) $custodyEntry->object_locator] = $custodyEntry;
            }
            if (! $this->custody->currentCustodyIsValid()) {
                $counts['custody_invalid']++;
            }
            $counts['expired_reservations'] = $this->expireReservations($limit);
            $reservations = DB::table('managed_asset_capacity_reservations')
                ->whereIn('reservation_state', ['fenced', 'uncertain'])
                ->orderBy('updated_at')
                ->limit($limit)
                ->get();

            foreach ($reservations as $candidate) {
                $lock = $this->filesystem->acquireLock((string) $candidate->id, true);
                if (! is_resource($lock)) {
                    DB::table('managed_asset_capacity_reservations')->where('id', $candidate->id)->update(['updated_at' => now()]);
                    $counts['active_producers']++;

                    continue;
                }

                try {
                    $reservation = DB::table('managed_asset_capacity_reservations')->where('id', $candidate->id)->first();
                    if ($reservation === null || ! in_array($reservation->reservation_state, ['fenced', 'uncertain'], true)) {
                        continue;
                    }
                    try {
                        $this->assertReservationCustodySafe($reservation);
                    } catch (ManagedAssetConflictException) {
                        $counts['custody_invalid']++;

                        continue;
                    }

                    if ($reservation->reservation_kind === 'original') {
                        $outcome = $this->reconcileOriginalReservation($reservation);
                    } else {
                        $outcome = $this->reconcileDerivativeReservation($reservation);
                    }

                    $counts[$outcome]++;
                } catch (Throwable) {
                    $counts['failed_items']++;
                } finally {
                    flock($lock, LOCK_UN);
                    fclose($lock);
                }
            }

            $assetOutcomes = $this->reconcileAllocations($limit);
            $allocationSweepComplete = $assetOutcomes['sweep_complete'];
            unset($assetOutcomes['sweep_complete']);
            foreach ($assetOutcomes as $key => $value) {
                $counts[$key] += $value;
            }
            $counts['stale_read_claims_closed'] = $this->reconcileReadClaims($limit);

            foreach (array_chunk($this->filesystem->listObjectFiles(10_000), 200) as $batch) {
                $batchLocators = array_column($batch, 'locator');
                $registered = array_fill_keys(
                    DB::table('managed_asset_allocations')
                        ->whereIn('object_path', $batchLocators)
                        ->whereIn('allocation_state', self::CHARGED_ALLOCATION_STATES)
                        ->pluck('object_path')
                        ->all(),
                    true,
                );
                $reservedLocators = DB::table('managed_asset_capacity_reservations')
                    ->whereIn('object_path', $batchLocators)
                    ->whereIn('reservation_state', self::ACTIVE_RESERVATION_STATES)
                    ->pluck('object_path')
                    ->all();
                foreach ($reservedLocators as $locator) {
                    $registered[$locator] = true;
                }
                foreach ($batch as $file) {
                    $custodyEntry = $custodyByLocator[$file['locator']] ?? null;
                    if ($custodyEntry !== null) {
                        $custodySeen[$file['locator']] = true;
                        if (! $this->custody->entryMatchesInventory($custodyEntry, $file)) {
                            $counts['custody_invalid']++;
                            $counts['unknown_files']++;
                            $counts['unknown_bytes'] += $file['byte_size'];

                            continue;
                        }
                        $registered[$file['locator']] = true;
                        $counts['custody_entries_valid']++;
                    }
                    if (! isset($registered[$file['locator']])) {
                        $counts['unknown_files']++;
                        $counts['unknown_bytes'] += $file['byte_size'];
                    }
                }
            }
            foreach (array_chunk($this->filesystem->listWorkDirectories(10_000), 200) as $batch) {
                $reservationIds = array_column($batch, 'reservation_id');
                $registered = array_fill_keys(
                    DB::table('managed_asset_capacity_reservations')->whereIn('id', $reservationIds)->pluck('id')->all(),
                    true,
                );
                foreach ($batch as $directory) {
                    if (! isset($registered[$directory['reservation_id']])) {
                        $counts['unknown_files']++;
                        $counts['unknown_bytes'] += $directory['byte_size'];
                    }
                }
            }
            foreach ($custodyByLocator as $locator => $custodyEntry) {
                if (! isset($custodySeen[$locator])) {
                    $counts['custody_missing']++;
                    $counts['unknown_files']++;
                    $counts['unknown_bytes'] += (int) $custodyEntry->observed_byte_size;
                }
            }

            $hasGaps = ! $allocationSweepComplete
                || $counts['failed_items'] > 0
                || $counts['active_producers'] > 0
                || $counts['unknown_files'] > 0
                || $counts['unknown_bytes'] > 0
                || $counts['missing_objects'] > 0
                || $counts['corrupt_objects'] > 0
                || $counts['custody_invalid'] > 0
                || $counts['unavailable_objects'] > 0;
            $finishedAt = now();
            $inventoryComplete = $allocationSweepComplete
                && $counts['unknown_files'] === 0
                && $counts['unknown_bytes'] === 0
                && $counts['failed_items'] === 0
                && $counts['custody_invalid'] === 0;
            DB::table('managed_storage_capacity_measurements')->where('id', 1)->update([
                'inventory_state' => $inventoryComplete ? 'complete' : 'partial',
                'unknown_file_count' => $counts['unknown_files'],
                'unknown_byte_size' => $counts['unknown_bytes'],
                'inventory_measured_at' => $finishedAt,
                'updated_at' => $finishedAt,
            ]);
            DB::table('managed_storage_reconciliation_runs')->where('id', $runId)->update([
                'run_state' => $hasGaps ? 'partial' : 'complete',
                'result_counts' => json_encode($counts, JSON_THROW_ON_ERROR),
                'completed_at' => $finishedAt,
                'updated_at' => $finishedAt,
            ]);

            return ['run_id' => $runId, 'state' => $hasGaps ? 'partial' : 'complete'] + $counts;
        } catch (Throwable $exception) {
            $finishedAt = now();
            DB::table('managed_storage_capacity_measurements')->where('id', 1)->update([
                'inventory_state' => 'failed',
                'inventory_measured_at' => $finishedAt,
                'updated_at' => $finishedAt,
            ]);
            DB::table('managed_storage_reconciliation_runs')->where('id', $runId)->update([
                'run_state' => 'failed',
                'result_counts' => json_encode($counts, JSON_THROW_ON_ERROR),
                'failure_code' => $exception instanceof ManagedAssetException ? $exception->failureCode : 'reconciliation_failed',
                'completed_at' => $finishedAt,
                'updated_at' => $finishedAt,
            ]);

            throw $exception;
        }
    }

    private function beginStage(ManagedAssetFamily $family, string $ownerKey, string $operationId, array $payload): array
    {
        $this->ensureCapacityRow();

        return DB::transaction(function () use ($family, $ownerKey, $operationId, $payload): array {
            DB::table('managed_storage_capacity_measurements')->where('id', 1)->lockForUpdate()->first();
            $operationHash = hash('sha256', $operationId);
            $existing = DB::table('managed_asset_operation_receipts')
                ->where('family', $family->value)
                ->where('owner_key', $ownerKey)
                ->where('operation_hash', $operationHash)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                if (! hash_equals((string) $existing->payload_sha256, $payload['sha256'])) {
                    return ['failure_code' => 'operation_payload_changed'];
                }

                if ($existing->receipt_state === 'available' && $existing->revision_id !== null) {
                    return ['replay_revision_id' => (string) $existing->revision_id];
                }
                if ($existing->receipt_state === 'writing') {
                    return ['failure_code' => 'operation_in_progress'];
                }

                return ['failure_code' => (string) ($existing->failure_code ?? 'operation_unavailable')];
            }
            $this->assertCapacityPolicyConfigured();
            $this->ensureInventoryCoverage();

            $pendingBeforeMeasurement = $this->physicalPendingReservations();
            $measurement = $this->measureAndPersist();
            $capacityFailure = $this->capacityFailure($measurement, (int) $payload['byte_size'], $pendingBeforeMeasurement);
            $assetId = (string) Str::uuid();
            $revisionId = (string) Str::uuid();
            $receiptId = (string) Str::uuid();
            $reservationId = (string) Str::uuid();
            $locator = $this->filesystem->objectLocator($assetId, $revisionId);
            $this->custody->assertManagedWriteAllowed($locator, $assetId, $revisionId);
            $now = now();

            DB::table('managed_asset_revisions')->insert([
                'asset_id' => $assetId,
                'revision_id' => $revisionId,
                'family' => $family->value,
                'office_key' => self::OFFICE_KEY,
                'owner_key' => $ownerKey,
                'revision_number' => 1,
                'parent_revision_id' => null,
                'source_page' => null,
                'derivation_key' => null,
                'object_path' => $locator,
                'lifecycle_state' => $capacityFailure === null ? 'writing' : 'unavailable',
                'mime_type' => null,
                'byte_size' => (int) $payload['byte_size'],
                'payload_sha256' => $payload['sha256'],
                'sha256' => null,
                'processor' => null,
                'scan_signature' => null,
                'failure_code' => $capacityFailure,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('managed_asset_operation_receipts')->insert([
                'id' => $receiptId,
                'operation_kind' => 'stage',
                'family' => $family->value,
                'owner_key' => $ownerKey,
                'operation_hash' => $operationHash,
                'payload_sha256' => $payload['sha256'],
                'receipt_state' => $capacityFailure === null ? 'writing' : 'failed',
                'revision_id' => $revisionId,
                'source_revision_id' => null,
                'failure_code' => $capacityFailure,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($capacityFailure !== null) {
                return ['failure_code' => $capacityFailure];
            }

            DB::table('managed_asset_capacity_reservations')->insert([
                'id' => $reservationId,
                'operation_id' => $receiptId,
                'revision_id' => $revisionId,
                'source_revision_id' => null,
                'family' => $family->value,
                'office_key' => self::OFFICE_KEY,
                'owner_key' => $ownerKey,
                'reservation_kind' => 'original',
                'generation' => 1,
                'reservation_state' => 'writing',
                'reserved_bytes' => (int) $payload['byte_size'],
                'observed_bytes' => 0,
                'object_path' => $locator,
                'work_path' => null,
                'expires_at' => $now->copy()->addSeconds(max(60, (int) config('document_storage.process_timeout_seconds', 30))),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return [
                'asset_id' => $assetId,
                'revision_id' => $revisionId,
                'receipt_id' => $receiptId,
                'reservation_id' => $reservationId,
                'object_path' => $locator,
                'generation' => 1,
            ];
        });
    }

    private function beginDerivativeRun(object $source, string $ownerKey, string $operationHash, string $payloadHash): array
    {
        $this->ensureCapacityRow();
        $maximumOutputBytes = (int) config('document_storage.max_derivative_total_bytes', 0);
        $reservedBytes = $maximumOutputBytes * 2;

        return DB::transaction(function () use ($source, $ownerKey, $operationHash, $payloadHash, $maximumOutputBytes, $reservedBytes): array {
            DB::table('managed_storage_capacity_measurements')->where('id', 1)->lockForUpdate()->first();
            $lockedSource = $this->lockedRevision((string) $source->asset_id, (string) $source->revision_id);
            $this->assertExpectedOwner($lockedSource, $ownerKey);
            $this->assertReadable($lockedSource);

            $existing = DB::table('managed_asset_operation_receipts')
                ->where('family', $source->family)
                ->where('owner_key', $ownerKey)
                ->where('operation_hash', $operationHash)
                ->lockForUpdate()
                ->first();
            if ($existing !== null) {
                if (! hash_equals((string) $existing->payload_sha256, $payloadHash)) {
                    return ['failure_code' => 'operation_payload_changed'];
                }
                if ($existing->receipt_state === 'available') {
                    return ['replay_receipt_id' => (string) $existing->id];
                }
                if ($existing->receipt_state === 'writing') {
                    return ['failure_code' => 'operation_in_progress'];
                }

                $oldReservation = DB::table('managed_asset_capacity_reservations')
                    ->where('operation_id', $existing->id)
                    ->lockForUpdate()
                    ->first();
                if ($oldReservation !== null
                    && ! in_array($oldReservation->reservation_state, ['released'], true)) {
                    return ['failure_code' => 'derivative_reconciliation_required'];
                }
                $this->assertCapacityPolicyConfigured();
                $this->ensureInventoryCoverage();
                if ($maximumOutputBytes < 1 || $reservedBytes < 1) {
                    return ['failure_code' => 'derivative_capacity_policy_unavailable'];
                }
                $pendingBeforeMeasurement = $this->physicalPendingReservations();
                $measurement = $this->measureAndPersist();
                $capacityFailure = $this->capacityFailure($measurement, $reservedBytes, $pendingBeforeMeasurement);
                $now = now();
                if ($capacityFailure !== null) {
                    DB::table('managed_asset_operation_receipts')->where('id', $existing->id)->update([
                        'receipt_state' => 'failed',
                        'failure_code' => $capacityFailure,
                        'updated_at' => $now,
                    ]);

                    return ['failure_code' => $capacityFailure];
                }

                $reservationId = $oldReservation?->id ?? (string) Str::uuid();
                if ($oldReservation === null) {
                    DB::table('managed_asset_capacity_reservations')->insert([
                        'id' => $reservationId,
                        'operation_id' => $existing->id,
                        'revision_id' => null,
                        'source_revision_id' => $source->revision_id,
                        'family' => $source->family,
                        'office_key' => self::OFFICE_KEY,
                        'owner_key' => $ownerKey,
                        'reservation_kind' => 'derivative',
                        'generation' => 1,
                        'reservation_state' => 'writing',
                        'reserved_bytes' => $reservedBytes,
                        'observed_bytes' => 0,
                        'object_path' => null,
                        'work_path' => "work/{$reservationId}",
                        'expires_at' => $now->copy()->addSeconds(max(60, (int) config('document_storage.process_timeout_seconds', 30))),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                    $generation = 1;
                } else {
                    $generation = (int) $oldReservation->generation + 1;
                    DB::table('managed_asset_capacity_reservations')->where('id', $reservationId)->update([
                        'generation' => $generation,
                        'reservation_state' => 'writing',
                        'reserved_bytes' => $reservedBytes,
                        'observed_bytes' => 0,
                        'work_path' => "work/{$reservationId}",
                        'expires_at' => $now->copy()->addSeconds(max(60, (int) config('document_storage.process_timeout_seconds', 30))),
                        'updated_at' => $now,
                    ]);
                }
                DB::table('managed_asset_operation_receipts')->where('id', $existing->id)->update([
                    'receipt_state' => 'writing',
                    'failure_code' => null,
                    'updated_at' => $now,
                ]);

                return [
                    'receipt_id' => (string) $existing->id,
                    'reservation_id' => (string) $reservationId,
                    'generation' => $generation,
                    'operation_hash' => $operationHash,
                    'source_revision_id' => (string) $source->revision_id,
                ];
            }
            $this->assertCapacityPolicyConfigured();
            $this->ensureInventoryCoverage();

            if ($maximumOutputBytes < 1 || $reservedBytes < 1) {
                throw new ManagedAssetCapacityException('derivative_capacity_policy_unavailable', 'Preview storage limits are unavailable.');
            }
            $pendingBeforeMeasurement = $this->physicalPendingReservations();
            $measurement = $this->measureAndPersist();
            $capacityFailure = $this->capacityFailure($measurement, $reservedBytes, $pendingBeforeMeasurement);
            $receiptId = (string) Str::uuid();
            $reservationId = (string) Str::uuid();
            $now = now();
            DB::table('managed_asset_operation_receipts')->insert([
                'id' => $receiptId,
                'operation_kind' => 'derivative',
                'family' => $source->family,
                'owner_key' => $ownerKey,
                'operation_hash' => $operationHash,
                'payload_sha256' => $payloadHash,
                'receipt_state' => $capacityFailure === null ? 'writing' : 'failed',
                'revision_id' => null,
                'source_revision_id' => $source->revision_id,
                'failure_code' => $capacityFailure,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($capacityFailure !== null) {
                return ['failure_code' => $capacityFailure];
            }

            DB::table('managed_asset_capacity_reservations')->insert([
                'id' => $reservationId,
                'operation_id' => $receiptId,
                'revision_id' => null,
                'source_revision_id' => $source->revision_id,
                'family' => $source->family,
                'office_key' => self::OFFICE_KEY,
                'owner_key' => $ownerKey,
                'reservation_kind' => 'derivative',
                'generation' => 1,
                'reservation_state' => 'writing',
                'reserved_bytes' => $reservedBytes,
                'observed_bytes' => 0,
                'object_path' => null,
                'work_path' => "work/{$reservationId}",
                'expires_at' => $now->copy()->addSeconds(max(60, (int) config('document_storage.process_timeout_seconds', 30))),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return [
                'receipt_id' => $receiptId,
                'reservation_id' => $reservationId,
                'generation' => 1,
                'operation_hash' => $operationHash,
                'source_revision_id' => (string) $source->revision_id,
            ];
        });
    }

    /** @param list<array{path:string,mime:string,byte_size:int,sha256:string,processor:string,source_page:int,absolute_path?:string}> $outputs
     * @return list<array{asset_id:string,revision_id:string,object_path:string}>
     */
    private function createDerivativeRevisionRows(object $source, array $run, array $outputs): array
    {
        $this->assertReservationCurrent((string) $run['reservation_id'], (int) $run['generation']);

        return DB::transaction(function () use ($source, $run, $outputs): array {
            DB::table('managed_storage_capacity_measurements')->where('id', 1)->lockForUpdate()->first();
            $reservation = DB::table('managed_asset_capacity_reservations')->where('id', $run['reservation_id'])->lockForUpdate()->first();
            if ($reservation === null
                || (int) $reservation->generation !== (int) $run['generation']
                || $reservation->reservation_state !== 'writing') {
                throw new ManagedAssetConflictException('reservation_fenced', 'Preview processing reservation expired.');
            }

            $children = [];
            $now = now();
            $existingChildren = DB::table('managed_asset_revisions')
                ->where('parent_revision_id', $source->revision_id)
                ->where('derivation_key', $run['operation_hash'])
                ->orderBy('source_page')
                ->lockForUpdate()
                ->get()
                ->keyBy('source_page');
            $existingPages = $existingChildren->keys()->map(static fn (mixed $page): int => (int) $page)->all();
            $outputPages = array_column($outputs, 'source_page');
            if ($existingChildren->isNotEmpty() && $existingPages !== $outputPages) {
                throw new ManagedAssetConflictException('derivative_manifest_changed', 'The preview output manifest changed during retry.');
            }

            foreach ($outputs as $output) {
                $existing = $existingChildren->get($output['source_page']);
                if ($existing !== null) {
                    $path = $this->filesystem->absolutePath((string) $existing->object_path);
                    if (in_array($existing->lifecycle_state, ['destroyed', 'destruction_claimed'], true)
                        || file_exists($path)
                        || is_link($path)
                        || ! hash_equals((string) $existing->payload_sha256, $output['sha256'])) {
                        throw new ManagedAssetConflictException('derivative_identity_unavailable', 'The prior preview output identity cannot be safely retried.');
                    }

                    DB::table('managed_asset_revisions')->where('revision_id', $existing->revision_id)->update([
                        'lifecycle_state' => 'writing',
                        'mime_type' => $output['mime'],
                        'byte_size' => $output['byte_size'],
                        'payload_sha256' => $output['sha256'],
                        'processor' => $output['processor'],
                        'failure_code' => null,
                        'updated_at' => $now,
                    ]);
                    $children[] = ['asset_id' => $existing->asset_id, 'revision_id' => $existing->revision_id, 'object_path' => $existing->object_path];

                    continue;
                }

                $assetId = (string) Str::uuid();
                $revisionId = (string) Str::uuid();
                $locator = $this->filesystem->objectLocator($assetId, $revisionId);
                $this->custody->assertManagedWriteAllowed($locator, $assetId, $revisionId);
                DB::table('managed_asset_revisions')->insert([
                    'asset_id' => $assetId,
                    'revision_id' => $revisionId,
                    'family' => $source->family,
                    'office_key' => self::OFFICE_KEY,
                    'owner_key' => $source->owner_key,
                    'revision_number' => 1,
                    'parent_revision_id' => $source->revision_id,
                    'source_page' => $output['source_page'],
                    'derivation_key' => $run['operation_hash'],
                    'object_path' => $locator,
                    'lifecycle_state' => 'writing',
                    'mime_type' => $output['mime'],
                    'byte_size' => $output['byte_size'],
                    'payload_sha256' => $output['sha256'],
                    'sha256' => null,
                    'processor' => $output['processor'],
                    'scan_signature' => null,
                    'failure_code' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $children[] = ['asset_id' => $assetId, 'revision_id' => $revisionId, 'object_path' => $locator];
            }

            return $children;
        });
    }

    /** @param list<array{asset_id:string,revision_id:string,object_path:string}> $children
     * @param  list<array{path:string,mime:string,byte_size:int,sha256:string,processor:string,source_page:int,absolute_path?:string}>  $outputs
     */
    private function finishDerivativeRun(
        object $source,
        array $run,
        array $children,
        array $outputs,
        int $writtenBytes,
        int $remainingTemporaryBytes,
    ): void {
        $this->ensureCapacityRow();
        $completed = DB::transaction(function () use ($source, $run, $children, $outputs, $writtenBytes, $remainingTemporaryBytes): bool {
            DB::table('managed_storage_capacity_measurements')->where('id', 1)->lockForUpdate()->first();
            $reservation = DB::table('managed_asset_capacity_reservations')->where('id', $run['reservation_id'])->lockForUpdate()->first();
            if ($reservation === null
                || (int) $reservation->generation !== (int) $run['generation']
                || $reservation->reservation_state !== 'writing') {
                $now = now();
                $retainedBytes = $writtenBytes + $remainingTemporaryBytes;
                DB::table('managed_asset_capacity_reservations')->where('id', $run['reservation_id'])->update([
                    'reservation_state' => 'uncertain',
                    'reserved_bytes' => max(1, $retainedBytes),
                    'observed_bytes' => $retainedBytes,
                    'updated_at' => $now,
                ]);
                DB::table('managed_asset_operation_receipts')->where('id', $run['receipt_id'])->update([
                    'receipt_state' => 'failed',
                    'failure_code' => 'reservation_fenced',
                    'updated_at' => $now,
                ]);
                DB::table('managed_asset_revisions')->whereIn('revision_id', array_column($children, 'revision_id'))->update([
                    'lifecycle_state' => 'quarantined',
                    'failure_code' => 'reservation_fenced',
                    'updated_at' => $now,
                ]);

                return false;
            }

            $now = now();
            foreach ($children as $index => $child) {
                $output = $outputs[$index];
                DB::table('managed_asset_allocations')->insert([
                    'id' => (string) Str::uuid(),
                    'revision_id' => $child['revision_id'],
                    'sweep_ordinal' => $this->nextAllocationSweepOrdinal(),
                    'family' => $source->family,
                    'office_key' => self::OFFICE_KEY,
                    'owner_key' => $source->owner_key,
                    'allocation_kind' => 'derivative',
                    'object_path' => $child['object_path'],
                    'charged_bytes' => (int) $output['byte_size'],
                    'allocation_state' => 'present',
                    'reclaimed_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                DB::table('managed_asset_revisions')->where('revision_id', $child['revision_id'])->update([
                    'lifecycle_state' => 'available',
                    'mime_type' => $output['mime'],
                    'byte_size' => (int) $output['byte_size'],
                    'sha256' => $output['sha256'],
                    'processor' => $output['processor'],
                    'failure_code' => null,
                    'updated_at' => $now,
                ]);
            }
            DB::table('managed_asset_operation_receipts')->where('id', $run['receipt_id'])->update([
                'receipt_state' => 'available',
                'failure_code' => null,
                'updated_at' => $now,
            ]);
            DB::table('managed_asset_capacity_reservations')->where('id', $run['reservation_id'])->update([
                'reservation_state' => $remainingTemporaryBytes > 0 ? 'uncertain' : 'bound',
                'reserved_bytes' => $remainingTemporaryBytes > 0 ? $remainingTemporaryBytes : $writtenBytes,
                'observed_bytes' => $remainingTemporaryBytes,
                'expires_at' => $remainingTemporaryBytes > 0 ? $now : null,
                'updated_at' => $now,
            ]);

            return true;
        });

        if (! $completed) {
            throw new ManagedAssetConflictException('reservation_fenced', 'The preview reservation expired before it could be finalized.');
        }
    }

    private function recordDerivativeFailure(array $run, string $failureCode): void
    {
        $reservationId = (string) $run['reservation_id'];
        $temporaryBytes = 0;
        $uncertain = false;
        try {
            if (! $this->filesystem->removeWorkDirectory($reservationId)) {
                $temporaryBytes = $this->filesystem->workDirectoryBytes($reservationId);
            }
        } catch (Throwable) {
            $temporaryBytes = (int) config('document_storage.max_derivative_total_bytes', 0);
            $uncertain = true;
        }

        $childRows = DB::table('managed_asset_revisions')
            ->where('parent_revision_id', $run['source_revision_id'])
            ->where('derivation_key', $run['operation_hash'])
            ->get(['revision_id', 'object_path']);
        $objectBytes = 0;
        foreach ($childRows as $child) {
            try {
                $path = $this->filesystem->absolutePath((string) $child->object_path);
                if (is_file($path) && ! is_link($path)) {
                    $objectBytes += (int) filesize($path);
                }
            } catch (Throwable) {
                $uncertain = true;
            }
        }
        $retainedBytes = $temporaryBytes + $objectBytes;

        try {
            DB::transaction(function () use ($run, $failureCode, $retainedBytes, $childRows, $uncertain): void {
                DB::table('managed_storage_capacity_measurements')->where('id', 1)->lockForUpdate()->first();
                $now = now();
                DB::table('managed_asset_operation_receipts')->where('id', $run['receipt_id'])->update([
                    'receipt_state' => 'failed',
                    'failure_code' => $failureCode,
                    'updated_at' => $now,
                ]);
                DB::table('managed_asset_capacity_reservations')->where('id', $run['reservation_id'])->update([
                    'reservation_state' => ($retainedBytes > 0 || $uncertain) ? 'uncertain' : 'released',
                    'reserved_bytes' => ($retainedBytes > 0 || $uncertain)
                        ? max(1, $uncertain ? (int) config('document_storage.max_derivative_total_bytes', 0) + $retainedBytes : $retainedBytes)
                        : 0,
                    'observed_bytes' => $retainedBytes,
                    'expires_at' => ($retainedBytes > 0 || $uncertain) ? $now : null,
                    'updated_at' => $now,
                ]);
                DB::table('managed_asset_revisions')
                    ->whereIn('revision_id', $childRows->pluck('revision_id')->all())
                    ->update([
                        'lifecycle_state' => 'quarantined',
                        'failure_code' => $failureCode,
                        'updated_at' => $now,
                    ]);
            });
        } catch (Throwable) {
            // The original reservation remains durable and charged for later reconciliation.
        }
    }

    /** @return list<ManagedAsset> */
    private function derivativesForReceipt(string $sourceRevisionId, string $operationHash, string $receiptId): array
    {
        $rows = DB::table('managed_asset_revisions')
            ->where('parent_revision_id', $sourceRevisionId)
            ->where('derivation_key', $operationHash)
            ->orderBy('source_page')
            ->get();
        if ($rows->isEmpty()) {
            throw new ManagedAssetUnavailableException('derivative_receipt_unavailable', 'The safe document preview is unavailable.');
        }
        $expectedPage = 1;
        foreach ($rows as $row) {
            if ((int) $row->source_page !== $expectedPage || $row->lifecycle_state !== 'available') {
                throw new ManagedAssetUnavailableException('derivative_receipt_incomplete', 'The complete safe document preview is unavailable.');
            }
            $expectedPage++;
        }

        return $rows->map(fn (object $row): ManagedAsset => $this->toAsset($row, $receiptId))->all();
    }

    private function reconcileOriginalReservation(object $reservation): string
    {
        $revision = DB::table('managed_asset_revisions')->where('revision_id', $reservation->revision_id)->first();
        if ($revision === null) {
            $this->markReservationUncertain($reservation, max(1, (int) $reservation->reserved_bytes), 'revision_metadata_missing');

            return 'unavailable_objects';
        }

        try {
            $path = $this->filesystem->absolutePath((string) $reservation->object_path);
        } catch (Throwable) {
            $this->markReservationUncertain($reservation, max(1, (int) $reservation->reserved_bytes), 'storage_locator_invalid');

            return 'corrupt_objects';
        }

        if (is_link($path) || ! is_file($path)) {
            if (file_exists($path) || is_link($path)) {
                $this->markReservationUncertain($reservation, max(1, (int) $reservation->reserved_bytes), 'storage_object_type_invalid');

                return 'corrupt_objects';
            }

            $this->releaseReconciledReservation($reservation, 'object_missing_after_interruption');

            return 'missing_objects';
        }

        $actualBytes = (int) filesize($path);
        $payload = [
            'byte_size' => (int) $revision->byte_size,
            'sha256' => (string) $revision->payload_sha256,
        ];
        try {
            $actual = $this->filesystem->digestFile(
                (string) $reservation->object_path,
                (int) config('document_storage.max_file_bytes', 0),
            );
        } catch (Throwable) {
            $this->markReservationUncertain($reservation, max(0, $actualBytes), 'object_readback_uncertain');

            return 'corrupt_objects';
        }

        if ($actual !== $payload) {
            $this->markReservationUncertain($reservation, max(1, $actualBytes), 'object_checksum_mismatch');

            return 'corrupt_objects';
        }

        $context = $this->reservationContext($reservation);
        try {
            $inspection = $this->processor->inspect($path);
            $this->assertInspection($inspection, $payload);
        } catch (Throwable $exception) {
            $this->recordQuarantinedStage($context, $payload, $this->processorFailureCode($exception), null);

            return 'unavailable_objects';
        }

        $this->finalizeReconciledStage($context, $revision, $inspection, $payload);

        return 'finalized_originals';
    }

    private function assertReservationCustodySafe(object $reservation): void
    {
        if (is_string($reservation->object_path)) {
            $this->custody->assertLocatorNotCustody((string) $reservation->object_path);
        }

        if ($reservation->source_revision_id === null) {
            return;
        }

        $source = DB::table('managed_asset_revisions')
            ->where('revision_id', $reservation->source_revision_id)
            ->first();
        if ($source !== null) {
            $this->custody->assertManagedLifecycleAllowed($source);
        }

        if ($reservation->reservation_kind !== 'derivative') {
            return;
        }

        foreach (DB::table('managed_asset_revisions')
            ->where('parent_revision_id', $reservation->source_revision_id)
            ->get() as $child) {
            $this->custody->assertManagedLifecycleAllowed($child);
        }
    }

    private function reconcileDerivativeReservation(object $reservation): string
    {
        $this->assertReservationCustodySafe($reservation);
        $receipt = DB::table('managed_asset_operation_receipts')->where('id', $reservation->operation_id)->first();
        if ($receipt === null || $reservation->source_revision_id === null) {
            $this->markReservationUncertain($reservation, max(1, (int) $reservation->reserved_bytes), 'derivative_receipt_missing');

            return 'unavailable_objects';
        }

        $temporaryBytes = 0;
        $unknownBytes = false;
        try {
            $temporaryBytes = $this->filesystem->workDirectoryBytes((string) $reservation->id);
        } catch (Throwable) {
            $unknownBytes = true;
        }

        if ($receipt->receipt_state === 'available') {
            $removed = false;
            try {
                $removed = $this->filesystem->removeWorkDirectory((string) $reservation->id);
                if (! $removed) {
                    $temporaryBytes = $this->filesystem->workDirectoryBytes((string) $reservation->id);
                } else {
                    $temporaryBytes = 0;
                }
            } catch (Throwable) {
                $unknownBytes = true;
            }

            $this->settleCompletedDerivativeReservation($reservation, $temporaryBytes, $unknownBytes);

            return $temporaryBytes > 0 || $unknownBytes ? 'unavailable_objects' : 'released_reservations';
        }

        $children = DB::table('managed_asset_revisions')
            ->where('parent_revision_id', $reservation->source_revision_id)
            ->where('derivation_key', $receipt->operation_hash)
            ->orderBy('source_page')
            ->get();

        if ($children->isEmpty()) {
            try {
                $removed = $this->filesystem->removeWorkDirectory((string) $reservation->id);
                if ($removed) {
                    $this->releaseReconciledReservation($reservation, 'incomplete_derivative_discarded');

                    return 'released_reservations';
                }
                $temporaryBytes = $this->filesystem->workDirectoryBytes((string) $reservation->id);
            } catch (Throwable) {
                $unknownBytes = true;
            }

            $this->markReservationUncertain(
                $reservation,
                $unknownBytes ? max(1, (int) $reservation->reserved_bytes) : max(1, $temporaryBytes),
                'incomplete_derivative_output',
            );

            return 'unavailable_objects';
        }

        $verifiedChildren = [];
        $objectBytes = 0;
        $complete = true;
        $corrupt = false;
        foreach ($children as $child) {
            try {
                $path = $this->filesystem->absolutePath((string) $child->object_path);
                if (is_link($path)) {
                    $unknownBytes = true;
                    $complete = false;
                    $corrupt = true;

                    continue;
                }
                if (! is_file($path)) {
                    if (file_exists($path)) {
                        $unknownBytes = true;
                        $corrupt = true;
                    }
                    $complete = false;

                    continue;
                }

                $size = (int) filesize($path);
                $objectBytes += $size;
                $actual = $this->filesystem->digestFile(
                    (string) $child->object_path,
                    (int) config('document_storage.max_derivative_page_bytes', 0),
                );
                if ($actual['byte_size'] !== (int) $child->byte_size
                    || ! is_string($child->payload_sha256)
                    || ! hash_equals((string) $child->payload_sha256, $actual['sha256'])
                    || $child->mime_type !== 'image/png') {
                    $complete = false;
                    $corrupt = true;

                    continue;
                }
                $verifiedChildren[] = ['row' => $child, 'byte_size' => $size];
            } catch (Throwable) {
                $complete = false;
                $corrupt = true;
                $unknownBytes = true;
            }
        }

        if (! $complete || count($verifiedChildren) !== $children->count()) {
            $this->markDerivativeChildrenUncertain(
                $reservation,
                $children,
                $objectBytes + $temporaryBytes,
                $unknownBytes,
                $corrupt ? 'derivative_checksum_mismatch' : 'derivative_object_missing',
            );

            return $corrupt ? 'corrupt_objects' : 'unavailable_objects';
        }

        try {
            $removed = $this->filesystem->removeWorkDirectory((string) $reservation->id);
            if ($removed) {
                $temporaryBytes = 0;
            } else {
                $temporaryBytes = $this->filesystem->workDirectoryBytes((string) $reservation->id);
            }
        } catch (Throwable) {
            $unknownBytes = true;
        }

        $this->finalizeReconciledDerivative($reservation, $receipt, $verifiedChildren, $temporaryBytes, $unknownBytes);

        return 'finalized_derivatives';
    }

    private function finalizeReconciledStage(array $reservation, object $revision, array $inspection, array $payload): void
    {
        DB::transaction(function () use ($reservation, $revision, $inspection, $payload): void {
            DB::table('managed_storage_capacity_measurements')->where('id', 1)->lockForUpdate()->first();
            $locked = DB::table('managed_asset_capacity_reservations')->where('id', $reservation['reservation_id'])->lockForUpdate()->first();
            if ($locked === null || ! in_array($locked->reservation_state, ['fenced', 'uncertain'], true)) {
                throw new ManagedAssetConflictException('reservation_reconciliation_race', 'The upload reservation changed during reconciliation.');
            }

            $now = now();
            DB::table('managed_asset_allocations')->insertOrIgnore([
                'id' => (string) Str::uuid(),
                'revision_id' => $revision->revision_id,
                'sweep_ordinal' => $this->nextAllocationSweepOrdinal(),
                'family' => $revision->family,
                'office_key' => self::OFFICE_KEY,
                'owner_key' => $revision->owner_key,
                'allocation_kind' => 'original',
                'object_path' => $revision->object_path,
                'charged_bytes' => (int) $payload['byte_size'],
                'allocation_state' => 'present',
                'reclaimed_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('managed_asset_revisions')->where('revision_id', $revision->revision_id)->update([
                'lifecycle_state' => 'available',
                'mime_type' => $inspection['mime'],
                'byte_size' => (int) $inspection['byte_size'],
                'sha256' => $inspection['sha256'],
                'processor' => $inspection['processor'],
                'scan_signature' => $inspection['scan_signature'],
                'failure_code' => null,
                'updated_at' => $now,
            ]);
            DB::table('managed_asset_operation_receipts')->where('id', $reservation['receipt_id'])->update([
                'receipt_state' => 'available',
                'failure_code' => null,
                'updated_at' => $now,
            ]);
            DB::table('managed_asset_capacity_reservations')->where('id', $reservation['reservation_id'])->update([
                'reservation_state' => 'bound',
                'reserved_bytes' => (int) $payload['byte_size'],
                'observed_bytes' => (int) $payload['byte_size'],
                'updated_at' => $now,
            ]);
        });
    }

    /** @param list<array{row:object,byte_size:int}> $children */
    private function finalizeReconciledDerivative(
        object $reservation,
        object $receipt,
        array $children,
        int $temporaryBytes,
        bool $unknownBytes,
    ): void {
        DB::transaction(function () use ($reservation, $receipt, $children, $temporaryBytes, $unknownBytes): void {
            DB::table('managed_storage_capacity_measurements')->where('id', 1)->lockForUpdate()->first();
            $locked = DB::table('managed_asset_capacity_reservations')->where('id', $reservation->id)->lockForUpdate()->first();
            if ($locked === null || ! in_array($locked->reservation_state, ['fenced', 'uncertain'], true)) {
                throw new ManagedAssetConflictException('reservation_reconciliation_race', 'The preview reservation changed during reconciliation.');
            }

            $now = now();
            foreach ($children as $child) {
                $revision = $child['row'];
                DB::table('managed_asset_allocations')->insertOrIgnore([
                    'id' => (string) Str::uuid(),
                    'revision_id' => $revision->revision_id,
                    'sweep_ordinal' => $this->nextAllocationSweepOrdinal(),
                    'family' => $revision->family,
                    'office_key' => self::OFFICE_KEY,
                    'owner_key' => $revision->owner_key,
                    'allocation_kind' => 'derivative',
                    'object_path' => $revision->object_path,
                    'charged_bytes' => $child['byte_size'],
                    'allocation_state' => 'present',
                    'reclaimed_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                DB::table('managed_asset_revisions')->where('revision_id', $revision->revision_id)->update([
                    'lifecycle_state' => 'available',
                    'sha256' => $revision->payload_sha256,
                    'failure_code' => null,
                    'updated_at' => $now,
                ]);
            }
            DB::table('managed_asset_operation_receipts')->where('id', $receipt->id)->update([
                'receipt_state' => 'available',
                'failure_code' => null,
                'updated_at' => $now,
            ]);
            DB::table('managed_asset_capacity_reservations')->where('id', $reservation->id)->update([
                'reservation_state' => ($temporaryBytes > 0 || $unknownBytes) ? 'uncertain' : 'bound',
                'reserved_bytes' => $unknownBytes ? max((int) $reservation->reserved_bytes, $temporaryBytes) : $temporaryBytes,
                'observed_bytes' => $temporaryBytes,
                'expires_at' => ($temporaryBytes > 0 || $unknownBytes) ? $now : null,
                'updated_at' => $now,
            ]);
        });
    }

    private function reconcileReadClaims(int $limit): int
    {
        $claims = DB::table('managed_asset_read_claims')
            ->where('claim_state', 'open')
            ->orderBy('opened_at')
            ->limit($limit)
            ->get(['id', 'revision_id']);
        $closed = 0;

        foreach ($claims as $claim) {
            $lock = $this->filesystem->acquireLock((string) $claim->revision_id, true);
            if (! is_resource($lock)) {
                continue;
            }

            try {
                $closed += DB::table('managed_asset_read_claims')
                    ->where('id', $claim->id)
                    ->where('claim_state', 'open')
                    ->update([
                        'claim_state' => 'closed',
                        'closed_at' => now(),
                        'updated_at' => now(),
                    ]);
            } finally {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
        }

        return $closed;
    }

    private function nextAllocationSweepOrdinal(): int
    {
        $capacity = DB::table('managed_storage_capacity_measurements')->where('id', 1)->lockForUpdate()->first();
        if ($capacity === null) {
            throw new ManagedAssetUnavailableException('capacity_state_missing', 'Managed storage capacity state is unavailable.');
        }
        $ordinal = (int) $capacity->allocation_sweep_ordinal + 1;
        DB::table('managed_storage_capacity_measurements')->where('id', 1)->update([
            'allocation_sweep_ordinal' => $ordinal,
            'updated_at' => now(),
        ]);

        return $ordinal;
    }

    private function allocationSweepAdvanced(int $highwater): bool
    {
        return DB::transaction(function () use ($highwater): bool {
            $capacity = DB::table('managed_storage_capacity_measurements')->where('id', 1)->lockForUpdate()->first();
            if ($capacity === null) {
                throw new ManagedAssetUnavailableException('capacity_state_missing', 'Managed storage capacity state is unavailable.');
            }

            return (int) $capacity->allocation_sweep_ordinal > $highwater;
        });
    }

    private function reconcileAllocations(int $limit): array
    {
        $outcomes = ['missing_objects' => 0, 'corrupt_objects' => 0, 'unavailable_objects' => 0, 'failed_items' => 0];
        $sweep = DB::table('managed_asset_allocation_sweeps')->where('id', 1)->first();
        if ($sweep === null) {
            throw new ManagedAssetUnavailableException('allocation_sweep_state_missing', 'Managed allocation sweep state is unavailable.');
        }
        if ($sweep->highwater_ordinal === null) {
            $highwater = DB::transaction(function (): int {
                $capacity = DB::table('managed_storage_capacity_measurements')->where('id', 1)->lockForUpdate()->first();
                if ($capacity === null) {
                    throw new ManagedAssetUnavailableException('capacity_state_missing', 'Managed storage capacity state is unavailable.');
                }

                return (int) $capacity->allocation_sweep_ordinal;
            });
            if ($highwater === 0) {
                return $outcomes + ['sweep_complete' => true];
            }
            DB::table('managed_asset_allocation_sweeps')->where('id', 1)->update([
                'cursor_ordinal' => null,
                'highwater_ordinal' => $highwater,
                'updated_at' => now(),
            ]);
            $sweep = DB::table('managed_asset_allocation_sweeps')->where('id', 1)->first();
        }

        $query = DB::table('managed_asset_allocations as allocation')
            ->join('managed_asset_revisions as revision', 'revision.revision_id', '=', 'allocation.revision_id')
            ->whereIn('allocation.allocation_state', ['present', 'uncertain', 'missing', 'reclaimed'])
            ->where('allocation.sweep_ordinal', '<=', $sweep->highwater_ordinal);
        if ($sweep->cursor_ordinal !== null) {
            $query->where('allocation.sweep_ordinal', '>', $sweep->cursor_ordinal);
        }

        $allocations = $query->orderBy('allocation.sweep_ordinal')
            ->limit($limit)
            ->get([
                'allocation.revision_id',
                'allocation.object_path',
                'allocation.allocation_kind',
                'allocation.allocation_state',
                'allocation.charged_bytes',
                'allocation.sweep_ordinal',
                'revision.asset_id',
                'revision.lifecycle_state',
                'revision.byte_size',
                'revision.sha256',
                'revision.payload_sha256',
                'revision.mime_type',
                'revision.processor',
                'revision.scan_signature',
            ]);

        if ($allocations->isEmpty()) {
            $newerAllocationsExist = $this->allocationSweepAdvanced((int) $sweep->highwater_ordinal);
            DB::table('managed_asset_allocation_sweeps')->where('id', 1)->update([
                'cursor_ordinal' => null,
                'highwater_ordinal' => null,
                'updated_at' => now(),
            ]);

            return $outcomes + ['sweep_complete' => ! $newerAllocationsExist];
        }

        foreach ($allocations as $allocation) {
            $lock = $this->filesystem->acquireLock((string) $allocation->revision_id, true);
            if (! is_resource($lock)) {
                $outcomes['unavailable_objects']++;

                continue;
            }
            try {
                try {
                    $this->custody->assertManagedLifecycleAllowed($allocation);
                } catch (ManagedAssetConflictException) {
                    $outcomes['unavailable_objects']++;

                    continue;
                }
                try {
                    $path = $this->filesystem->absolutePath((string) $allocation->object_path);
                } catch (Throwable) {
                    $this->markAllocatedObjectUncertain($allocation, max(1, (int) $allocation->charged_bytes), 'storage_locator_invalid');
                    $outcomes['corrupt_objects']++;

                    continue;
                }
                if (is_link($path) || ! is_file($path)) {
                    if (file_exists($path) || is_link($path)) {
                        $this->markAllocatedObjectUncertain($allocation, max(1, (int) $allocation->charged_bytes), 'storage_object_type_invalid');
                        $outcomes['corrupt_objects']++;
                    } elseif ($allocation->allocation_state !== 'reclaimed') {
                        $this->markAllocatedObjectMissing($allocation);
                        $outcomes['missing_objects']++;
                    }

                    continue;
                }
                $actualBytes = (int) filesize($path);
                $maximumBytes = $allocation->allocation_kind === 'derivative'
                    ? (int) config('document_storage.max_derivative_page_bytes', 0)
                    : (int) config('document_storage.max_file_bytes', 0);
                try {
                    $actual = $this->filesystem->digestFile((string) $allocation->object_path, $maximumBytes);
                } catch (Throwable) {
                    $this->markAllocatedObjectUncertain($allocation, max(0, $actualBytes), 'storage_readback_failed');
                    $outcomes['corrupt_objects']++;

                    continue;
                }
                $expectedSha = is_string($allocation->sha256) ? $allocation->sha256 : (string) $allocation->payload_sha256;
                if ($actual['byte_size'] !== (int) $allocation->byte_size
                    || $expectedSha === ''
                    || ! hash_equals($expectedSha, $actual['sha256'])) {
                    $this->markAllocatedObjectUncertain($allocation, max(0, $actualBytes), 'object_checksum_mismatch');
                    $outcomes['corrupt_objects']++;

                    continue;
                }
                $this->markAllocatedObjectPresent($allocation, $actual['byte_size']);
            } catch (Throwable) {
                $outcomes['failed_items']++;
            } finally {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
        }

        $lastAllocation = $allocations->last();
        DB::table('managed_asset_allocation_sweeps')->where('id', 1)->update([
            'cursor_ordinal' => $lastAllocation->sweep_ordinal,
            'updated_at' => now(),
        ]);

        $sweepComplete = $allocations->count() < $limit;
        if ($sweepComplete) {
            $newerAllocationsExist = $this->allocationSweepAdvanced((int) $sweep->highwater_ordinal);
            DB::table('managed_asset_allocation_sweeps')->where('id', 1)->update([
                'cursor_ordinal' => null,
                'highwater_ordinal' => null,
                'updated_at' => now(),
            ]);
            $sweepComplete = ! $newerAllocationsExist;
        }

        return $outcomes + ['sweep_complete' => $sweepComplete];
    }

    private function markReservationUncertain(object $reservation, int $bytes, string $failureCode): void
    {
        DB::transaction(function () use ($reservation, $bytes, $failureCode): void {
            DB::table('managed_storage_capacity_measurements')->where('id', 1)->lockForUpdate()->first();
            $now = now();
            DB::table('managed_asset_capacity_reservations')->where('id', $reservation->id)->update([
                'reservation_state' => 'uncertain',
                'reserved_bytes' => max(0, $bytes),
                'observed_bytes' => max(0, $bytes),
                'updated_at' => $now,
            ]);
            if ($reservation->operation_id !== null) {
                DB::table('managed_asset_operation_receipts')->where('id', $reservation->operation_id)->update([
                    'receipt_state' => 'failed',
                    'failure_code' => $failureCode,
                    'updated_at' => $now,
                ]);
            }
            if ($reservation->revision_id !== null) {
                DB::table('managed_asset_revisions')->where('revision_id', $reservation->revision_id)->update([
                    'lifecycle_state' => 'quarantined',
                    'failure_code' => $failureCode,
                    'updated_at' => $now,
                ]);
            }
        });
    }

    private function releaseReconciledReservation(object $reservation, string $failureCode): void
    {
        DB::transaction(function () use ($reservation, $failureCode): void {
            DB::table('managed_storage_capacity_measurements')->where('id', 1)->lockForUpdate()->first();
            $now = now();
            DB::table('managed_asset_capacity_reservations')->where('id', $reservation->id)->update([
                'reservation_state' => 'released',
                'reserved_bytes' => 0,
                'observed_bytes' => 0,
                'updated_at' => $now,
            ]);
            $receipt = DB::table('managed_asset_operation_receipts')->where('id', $reservation->operation_id)->first();
            if ($receipt !== null && $receipt->receipt_state !== 'available') {
                DB::table('managed_asset_operation_receipts')->where('id', $receipt->id)->update([
                    'receipt_state' => 'failed',
                    'failure_code' => $failureCode,
                    'updated_at' => $now,
                ]);
            }
            if ($reservation->revision_id !== null) {
                DB::table('managed_asset_revisions')->where('revision_id', $reservation->revision_id)->update([
                    'lifecycle_state' => 'unavailable',
                    'failure_code' => $failureCode,
                    'updated_at' => $now,
                ]);
            }
        });
    }

    private function markDerivativeChildrenUncertain(
        object $reservation,
        object $children,
        int $retainedBytes,
        bool $unknownBytes,
        string $failureCode,
    ): void {
        DB::transaction(function () use ($reservation, $children, $retainedBytes, $unknownBytes, $failureCode): void {
            DB::table('managed_storage_capacity_measurements')->where('id', 1)->lockForUpdate()->first();
            $now = now();
            $hasRetainedBytes = $retainedBytes > 0 || $unknownBytes;
            DB::table('managed_asset_capacity_reservations')->where('id', $reservation->id)->update([
                'reservation_state' => $hasRetainedBytes ? 'uncertain' : 'released',
                'reserved_bytes' => $unknownBytes ? max((int) $reservation->reserved_bytes, $retainedBytes) : max(0, $retainedBytes),
                'observed_bytes' => max(0, $retainedBytes),
                'expires_at' => $hasRetainedBytes ? $now : null,
                'updated_at' => $now,
            ]);
            DB::table('managed_asset_operation_receipts')->where('id', $reservation->operation_id)->update([
                'receipt_state' => 'failed',
                'failure_code' => $failureCode,
                'updated_at' => $now,
            ]);
            DB::table('managed_asset_revisions')->whereIn('revision_id', $children->pluck('revision_id')->all())->update([
                'lifecycle_state' => 'quarantined',
                'failure_code' => $failureCode,
                'updated_at' => $now,
            ]);
        });
    }

    private function settleCompletedDerivativeReservation(object $reservation, int $temporaryBytes, bool $unknownBytes): void
    {
        DB::transaction(function () use ($reservation, $temporaryBytes, $unknownBytes): void {
            DB::table('managed_storage_capacity_measurements')->where('id', 1)->lockForUpdate()->first();
            DB::table('managed_asset_capacity_reservations')->where('id', $reservation->id)->update([
                'reservation_state' => ($temporaryBytes > 0 || $unknownBytes) ? 'uncertain' : 'bound',
                'reserved_bytes' => $unknownBytes ? max((int) $reservation->reserved_bytes, $temporaryBytes) : $temporaryBytes,
                'observed_bytes' => $temporaryBytes,
                'expires_at' => ($temporaryBytes > 0 || $unknownBytes) ? now() : null,
                'updated_at' => now(),
            ]);
        });
    }

    private function markAllocatedObjectUncertain(object $allocation, int $actualBytes, string $failureCode): void
    {
        DB::transaction(function () use ($allocation, $actualBytes, $failureCode): void {
            DB::table('managed_storage_capacity_measurements')->where('id', 1)->lockForUpdate()->first();
            $revision = DB::table('managed_asset_revisions')->where('revision_id', $allocation->revision_id)->lockForUpdate()->first();
            if ($revision === null) {
                return;
            }

            $now = now();
            if (in_array($revision->lifecycle_state, ['destruction_claimed', 'destroyed'], true)) {
                DB::table('managed_asset_allocations')->where('revision_id', $allocation->revision_id)->update([
                    'allocation_state' => 'uncertain',
                    'charged_bytes' => max(0, $actualBytes),
                    'updated_at' => $now,
                ]);

                return;
            }
            DB::table('managed_asset_allocations')->where('revision_id', $allocation->revision_id)->update([
                'allocation_state' => 'uncertain',
                'charged_bytes' => max(0, $actualBytes),
                'updated_at' => $now,
            ]);
            DB::table('managed_asset_revisions')->where('revision_id', $allocation->revision_id)->update([
                'lifecycle_state' => 'unavailable',
                'failure_code' => $failureCode,
                'updated_at' => $now,
            ]);
        });
    }

    private function markAllocatedObjectMissing(object $allocation): void
    {
        DB::transaction(function () use ($allocation): void {
            DB::table('managed_storage_capacity_measurements')->where('id', 1)->lockForUpdate()->first();
            $revision = DB::table('managed_asset_revisions')->where('revision_id', $allocation->revision_id)->lockForUpdate()->first();
            if ($revision === null || in_array($revision->lifecycle_state, ['destruction_claimed', 'destroyed'], true)) {
                return;
            }
            $now = now();
            DB::table('managed_asset_allocations')->where('revision_id', $allocation->revision_id)->update([
                'allocation_state' => 'missing',
                'charged_bytes' => 0,
                'updated_at' => $now,
            ]);
            DB::table('managed_asset_revisions')->where('revision_id', $allocation->revision_id)->update([
                'lifecycle_state' => 'unavailable',
                'failure_code' => 'object_missing',
                'updated_at' => $now,
            ]);
        });
    }

    private function markAllocatedObjectPresent(object $allocation, int $actualBytes): void
    {
        DB::transaction(function () use ($allocation, $actualBytes): void {
            DB::table('managed_storage_capacity_measurements')->where('id', 1)->lockForUpdate()->first();
            $revision = DB::table('managed_asset_revisions')->where('revision_id', $allocation->revision_id)->lockForUpdate()->first();
            if ($revision === null) {
                return;
            }
            $now = now();
            if (in_array($revision->lifecycle_state, ['destruction_claimed', 'destroyed'], true)) {
                DB::table('managed_asset_allocations')->where('revision_id', $allocation->revision_id)->update([
                    'allocation_state' => 'uncertain',
                    'charged_bytes' => $actualBytes,
                    'updated_at' => $now,
                ]);

                return;
            }

            DB::table('managed_asset_allocations')->where('revision_id', $allocation->revision_id)->update([
                'allocation_state' => 'present',
                'charged_bytes' => $actualBytes,
                'updated_at' => $now,
            ]);

            $validProvenance = is_string($revision->processor) && $revision->processor !== '';
            if ($allocation->allocation_kind === 'original') {
                $validProvenance = $validProvenance && is_string($revision->scan_signature) && $revision->scan_signature !== '';
            } else {
                $receipt = DB::table('managed_asset_operation_receipts')
                    ->where('source_revision_id', $revision->parent_revision_id)
                    ->where('operation_hash', $revision->derivation_key)
                    ->where('receipt_state', 'available')
                    ->exists();
                $parent = DB::table('managed_asset_revisions')->where('revision_id', $revision->parent_revision_id)->value('lifecycle_state');
                $validProvenance = $validProvenance
                    && is_string($revision->parent_revision_id)
                    && $receipt
                    && $parent === 'available'
                    && is_string($revision->payload_sha256)
                    && hash_equals($revision->payload_sha256, (string) $revision->sha256);
            }
            if ($revision->lifecycle_state === 'unavailable' && $validProvenance) {
                DB::table('managed_asset_revisions')->where('revision_id', $allocation->revision_id)->update([
                    'lifecycle_state' => 'available',
                    'failure_code' => null,
                    'updated_at' => $now,
                ]);
            }
        });
    }

    private function reservationContext(object $reservation): array
    {
        return [
            'reservation_id' => (string) $reservation->id,
            'receipt_id' => (string) $reservation->operation_id,
            'revision_id' => (string) $reservation->revision_id,
            'object_path' => (string) $reservation->object_path,
            'generation' => (int) $reservation->generation,
        ];
    }

    private function finalizeStage(array $reservation, ManagedAssetFamily $family, string $ownerKey, array $payload, array $inspection): void
    {
        $this->ensureCapacityRow();
        $finalized = DB::transaction(function () use ($reservation, $family, $ownerKey, $payload, $inspection): bool {
            DB::table('managed_storage_capacity_measurements')->where('id', 1)->lockForUpdate()->first();
            $lockedReservation = DB::table('managed_asset_capacity_reservations')->where('id', $reservation['reservation_id'])->lockForUpdate()->first();
            if ($lockedReservation === null
                || (int) $lockedReservation->generation !== (int) $reservation['generation']
                || $lockedReservation->reservation_state !== 'writing') {
                if ($lockedReservation !== null) {
                    DB::table('managed_asset_capacity_reservations')->where('id', $reservation['reservation_id'])->update([
                        'reservation_state' => 'uncertain',
                        'reserved_bytes' => (int) $payload['byte_size'],
                        'observed_bytes' => (int) $payload['byte_size'],
                        'updated_at' => now(),
                    ]);
                    DB::table('managed_asset_revisions')->where('revision_id', $reservation['revision_id'])->update([
                        'lifecycle_state' => 'quarantined',
                        'failure_code' => 'reservation_fenced',
                        'updated_at' => now(),
                    ]);
                    DB::table('managed_asset_operation_receipts')->where('id', $reservation['receipt_id'])->update([
                        'receipt_state' => 'failed',
                        'failure_code' => 'reservation_fenced',
                        'updated_at' => now(),
                    ]);
                }

                return false;
            }

            $now = now();
            DB::table('managed_asset_allocations')->insert([
                'id' => (string) Str::uuid(),
                'revision_id' => $reservation['revision_id'],
                'sweep_ordinal' => $this->nextAllocationSweepOrdinal(),
                'family' => $family->value,
                'office_key' => self::OFFICE_KEY,
                'owner_key' => $ownerKey,
                'allocation_kind' => 'original',
                'object_path' => $reservation['object_path'],
                'charged_bytes' => (int) $payload['byte_size'],
                'allocation_state' => 'present',
                'reclaimed_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('managed_asset_revisions')->where('revision_id', $reservation['revision_id'])->update([
                'lifecycle_state' => 'available',
                'mime_type' => $inspection['mime'],
                'byte_size' => (int) $inspection['byte_size'],
                'sha256' => $inspection['sha256'],
                'processor' => $inspection['processor'],
                'scan_signature' => $inspection['scan_signature'],
                'failure_code' => null,
                'updated_at' => $now,
            ]);
            DB::table('managed_asset_operation_receipts')->where('id', $reservation['receipt_id'])->update([
                'receipt_state' => 'available',
                'failure_code' => null,
                'updated_at' => $now,
            ]);
            DB::table('managed_asset_capacity_reservations')->where('id', $reservation['reservation_id'])->update([
                'reservation_state' => 'bound',
                'reserved_bytes' => (int) $payload['byte_size'],
                'observed_bytes' => (int) $payload['byte_size'],
                'updated_at' => $now,
            ]);

            return true;
        });

        if (! $finalized) {
            throw new ManagedAssetConflictException('reservation_fenced', 'The upload reservation expired before it could be finalized.');
        }
    }

    private function recordQuarantinedStage(array $reservation, array $payload, string $failureCode, ?array $inspection): void
    {
        DB::transaction(function () use ($reservation, $payload, $failureCode, $inspection): void {
            DB::table('managed_storage_capacity_measurements')->where('id', 1)->lockForUpdate()->first();
            $lockedReservation = DB::table('managed_asset_capacity_reservations')->where('id', $reservation['reservation_id'])->lockForUpdate()->first();
            if ($lockedReservation === null) {
                return;
            }

            $now = now();
            DB::table('managed_asset_allocations')->insertOrIgnore([
                'id' => (string) Str::uuid(),
                'revision_id' => $reservation['revision_id'],
                'sweep_ordinal' => $this->nextAllocationSweepOrdinal(),
                'family' => DB::table('managed_asset_revisions')->where('revision_id', $reservation['revision_id'])->value('family'),
                'office_key' => self::OFFICE_KEY,
                'owner_key' => DB::table('managed_asset_revisions')->where('revision_id', $reservation['revision_id'])->value('owner_key'),
                'allocation_kind' => 'original',
                'object_path' => $reservation['object_path'],
                'charged_bytes' => (int) $payload['byte_size'],
                'allocation_state' => 'present',
                'reclaimed_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('managed_asset_revisions')->where('revision_id', $reservation['revision_id'])->update([
                'lifecycle_state' => 'quarantined',
                'mime_type' => $inspection['mime'] ?? null,
                'byte_size' => (int) $payload['byte_size'],
                'sha256' => $inspection['sha256'] ?? $payload['sha256'],
                'processor' => $inspection['processor'] ?? null,
                'scan_signature' => $inspection['scan_signature'] ?? null,
                'failure_code' => $failureCode,
                'updated_at' => $now,
            ]);
            DB::table('managed_asset_operation_receipts')->where('id', $reservation['receipt_id'])->update([
                'receipt_state' => 'quarantined',
                'failure_code' => $failureCode,
                'updated_at' => $now,
            ]);
            DB::table('managed_asset_capacity_reservations')->where('id', $reservation['reservation_id'])->update([
                'reservation_state' => 'bound',
                'reserved_bytes' => (int) $payload['byte_size'],
                'observed_bytes' => (int) $payload['byte_size'],
                'updated_at' => $now,
            ]);
        });
    }

    private function recordStageWriteFailure(array $reservation, Throwable $exception): void
    {
        try {
            $locator = (string) $reservation['object_path'];
            $path = $this->filesystem->absolutePath($locator);
            $present = file_exists($path) || is_link($path);
            $actualBytes = $present && is_file($path) && ! is_link($path) ? (int) filesize($path) : 0;
            $failureCode = $exception instanceof ManagedAssetException ? $exception->failureCode : 'write_failed';

            DB::transaction(function () use ($reservation, $present, $actualBytes, $failureCode): void {
                DB::table('managed_storage_capacity_measurements')->where('id', 1)->lockForUpdate()->first();
                $lockedReservation = DB::table('managed_asset_capacity_reservations')->where('id', $reservation['reservation_id'])->lockForUpdate()->first();
                if ($lockedReservation === null || in_array($lockedReservation->reservation_state, ['bound', 'released'], true)) {
                    return;
                }

                $now = now();
                DB::table('managed_asset_capacity_reservations')->where('id', $reservation['reservation_id'])->update([
                    'reservation_state' => $present ? 'uncertain' : 'released',
                    'reserved_bytes' => $present ? max(0, $actualBytes) : 0,
                    'observed_bytes' => $actualBytes,
                    'updated_at' => $now,
                ]);
                DB::table('managed_asset_revisions')->where('revision_id', $reservation['revision_id'])->update([
                    'lifecycle_state' => $present ? 'quarantined' : 'unavailable',
                    'failure_code' => $failureCode,
                    'updated_at' => $now,
                ]);
                DB::table('managed_asset_operation_receipts')->where('id', $reservation['receipt_id'])->update([
                    'receipt_state' => 'failed',
                    'failure_code' => $failureCode,
                    'updated_at' => $now,
                ]);
            });
        } catch (Throwable) {
            // The durable writing reservation remains charged for later reconciliation.
        }
    }

    private function assertInspection(array $inspection, array $payload): void
    {
        $required = ['mime', 'byte_size', 'sha256', 'processor', 'scan_signature'];
        foreach ($required as $key) {
            if (! array_key_exists($key, $inspection)) {
                throw new ManagedAssetProcessingException('processor_result_invalid', 'The document processor returned incomplete provenance.');
            }
        }

        if (! in_array($inspection['mime'], ['application/pdf', 'image/jpeg', 'image/png'], true)
            || (int) $inspection['byte_size'] !== (int) $payload['byte_size']
            || ! is_string($inspection['sha256'])
            || ! hash_equals((string) $payload['sha256'], $inspection['sha256'])
            || ! is_string($inspection['processor'])
            || $inspection['processor'] === ''
            || ! is_string($inspection['scan_signature'])
            || $inspection['scan_signature'] === '') {
            throw new ManagedAssetProcessingException('processor_integrity_mismatch', 'The document processor could not verify the staged asset.');
        }
    }

    private function assertEnabled(): void
    {
        if (! DocumentStorageMode::enabled()) {
            throw new ManagedAssetUnavailableException('managed_storage_disabled', 'Managed document storage is disabled.');
        }
    }

    private function ensureInventoryCoverage(): void
    {
        $this->ensureCapacityRow();
        $measurement = DB::table('managed_storage_capacity_measurements')->where('id', 1)->first();
        if ($measurement !== null && $this->inventoryIsFresh($measurement)) {
            return;
        }

        $this->reconcile();
        $measurement = DB::table('managed_storage_capacity_measurements')->where('id', 1)->first();
        if ($measurement === null || ! $this->inventoryIsFresh($measurement)) {
            throw new ManagedAssetCapacityException('inventory_coverage_unavailable', 'Managed storage inventory must reconcile before accepting more bytes.');
        }
    }

    private function inventoryIsFresh(object $measurement): bool
    {
        $maximumAge = (int) config('document_storage.capacity_measurement_max_age_seconds', 0);
        $measuredAt = $measurement->inventory_measured_at === null
            ? null
            : new DateTimeImmutable((string) $measurement->inventory_measured_at);

        return $measurement->inventory_state === 'complete'
            && $maximumAge > 0
            && $measuredAt !== null
            && $measuredAt->getTimestamp() >= now()->subSeconds($maximumAge)->getTimestamp();
    }

    private function assertCapacityPolicyConfigured(): void
    {
        $this->assertEnabled();
        if ((int) config('document_storage.capacity_measurement_max_age_seconds', 0) < 1
            || (int) config('document_storage.application_ceiling_bytes', 0) < 1
            || (int) config('document_storage.registrar_office_ceiling_bytes', 0) < 1
            || (int) config('document_storage.physical_safety_reserve_bytes', -1) < 0) {
            throw new ManagedAssetCapacityException('capacity_policy_unavailable', 'Managed storage capacity policy is not configured.');
        }
    }

    private function ensureCapacityRow(): void
    {
        $now = now();
        DB::table('managed_storage_capacity_measurements')->insertOrIgnore([
            'id' => 1,
            'measurement_state' => 'unknown',
            'total_bytes' => null,
            'free_bytes' => null,
            'physical_safety_reserve_bytes' => null,
            'application_ceiling_bytes' => null,
            'measurement_source' => null,
            'measured_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /** @return array{total_bytes:int,free_bytes:int,source:string,measured_at:object} */
    private function measureAndPersist(): array
    {
        try {
            $measure = $this->filesystem->measure();
        } catch (Throwable $exception) {
            DB::table('managed_storage_capacity_measurements')->where('id', 1)->update([
                'measurement_state' => 'failed',
                'measured_at' => now(),
                'updated_at' => now(),
            ]);
            if ($exception instanceof ManagedAssetException) {
                throw $exception;
            }

            throw new ManagedAssetCapacityException('capacity_measurement_failed', 'Physical storage capacity could not be measured.', $exception);
        }

        $safetyReserve = (int) config('document_storage.physical_safety_reserve_bytes', -1);
        $applicationCeiling = (int) config('document_storage.application_ceiling_bytes', 0);
        $registrarOfficeCeiling = (int) config('document_storage.registrar_office_ceiling_bytes', 0);
        $now = now();
        $source = 'private-local:'.(string) config('document_storage.disk').'/'.(string) config('document_storage.root');
        DB::table('managed_storage_capacity_measurements')->where('id', 1)->update([
            'measurement_state' => 'measured',
            'total_bytes' => $measure['total_bytes'],
            'free_bytes' => $measure['free_bytes'],
            'physical_safety_reserve_bytes' => $safetyReserve,
            'application_ceiling_bytes' => $applicationCeiling,
            'registrar_office_ceiling_bytes' => $registrarOfficeCeiling,
            'measurement_source' => $source,
            'measured_at' => $now,
            'updated_at' => $now,
        ]);

        return $measure + ['measured_at' => $now];
    }

    private function physicalPendingReservations(): int
    {
        $reservations = DB::table('managed_asset_capacity_reservations')
            ->whereIn('reservation_state', self::ACTIVE_RESERVATION_STATES)
            ->get(['reserved_bytes', 'observed_bytes']);
        $pending = 0;
        foreach ($reservations as $reservation) {
            $pending += max(0, (int) $reservation->reserved_bytes - (int) $reservation->observed_bytes);
        }

        return $pending;
    }

    private function capacityFailure(array $measurement, int $requestedBytes, ?int $physicalPending = null): ?string
    {
        $safetyReserve = (int) config('document_storage.physical_safety_reserve_bytes', -1);
        $applicationCeiling = (int) config('document_storage.application_ceiling_bytes', 0);
        $registrarOfficeCeiling = (int) config('document_storage.registrar_office_ceiling_bytes', 0);
        $maximumAge = (int) config('document_storage.capacity_measurement_max_age_seconds', 0);
        if ($requestedBytes < 1
            || $safetyReserve < 0
            || $applicationCeiling < 1
            || $registrarOfficeCeiling < 1
            || $maximumAge < 1) {
            return 'capacity_policy_unavailable';
        }

        if (! $this->custody->currentCustodyIsValid()) {
            DB::table('managed_storage_capacity_measurements')->where('id', 1)->update([
                'inventory_state' => 'partial',
                'inventory_measured_at' => now(),
                'updated_at' => now(),
            ]);

            return 'inventory_coverage_unavailable';
        }

        $inventory = DB::table('managed_storage_capacity_measurements')->where('id', 1)->first(['inventory_state', 'inventory_measured_at']);
        if ($inventory === null || ! $this->inventoryIsFresh($inventory)) {
            return 'inventory_coverage_unavailable';
        }

        $committed = (int) DB::table('managed_asset_allocations')
            ->whereIn('allocation_state', self::CHARGED_ALLOCATION_STATES)
            ->sum('charged_bytes')
            - $this->custody->conflictingManagedAllocationBytes()
            + $this->custody->chargedBytes();
        $reservations = DB::table('managed_asset_capacity_reservations')
            ->whereIn('reservation_state', self::ACTIVE_RESERVATION_STATES)
            ->get(['reserved_bytes']);
        $reserved = 0;
        foreach ($reservations as $reservation) {
            $reserved += (int) $reservation->reserved_bytes;
        }
        $reserved = max(0, $reserved - $this->custody->conflictingManagedReservationBytes());
        $physicalPending ??= $this->physicalPendingReservations();

        $registrarCommitted = (int) DB::table('managed_asset_allocations')
            ->where('office_key', self::OFFICE_KEY)
            ->whereIn('allocation_state', self::CHARGED_ALLOCATION_STATES)
            ->sum('charged_bytes')
            - $this->custody->conflictingManagedAllocationBytes(self::OFFICE_KEY);
        $registrarReserved = (int) DB::table('managed_asset_capacity_reservations')
            ->where('office_key', self::OFFICE_KEY)
            ->whereIn('reservation_state', self::ACTIVE_RESERVATION_STATES)
            ->sum('reserved_bytes');
        $registrarReserved = max(
            0,
            $registrarReserved - $this->custody->conflictingManagedReservationBytes(self::OFFICE_KEY),
        );

        if ($committed + $reserved + $requestedBytes > $applicationCeiling) {
            return 'application_capacity_exceeded';
        }
        if ($registrarCommitted + $registrarReserved + $requestedBytes > $registrarOfficeCeiling) {
            return 'registrar_office_capacity_exceeded';
        }
        if ((int) $measurement['free_bytes'] - $safetyReserve - $physicalPending < $requestedBytes) {
            return 'physical_capacity_exceeded';
        }

        return null;
    }

    private function recordObservedBytes(string $reservationId, int $generation, int $observedBytes): void
    {
        $updated = DB::table('managed_asset_capacity_reservations')
            ->where('id', $reservationId)
            ->where('generation', $generation)
            ->where('reservation_state', 'writing')
            ->update(['observed_bytes' => max(0, $observedBytes), 'updated_at' => now()]);

        if ($updated !== 1) {
            throw new ManagedAssetConflictException('reservation_fenced', 'The managed upload reservation expired.');
        }
    }

    private function assertReservationCurrent(string $reservationId, int $generation): void
    {
        $reservation = DB::table('managed_asset_capacity_reservations')->where('id', $reservationId)->first();
        if ($reservation === null
            || (int) $reservation->generation !== $generation
            || $reservation->reservation_state !== 'writing') {
            throw new ManagedAssetConflictException('reservation_fenced', 'The managed upload reservation expired.');
        }
    }

    private function markRevisionUnavailable(string $revisionId, string $failureCode, int $actualBytes): void
    {
        DB::transaction(function () use ($revisionId, $failureCode, $actualBytes): void {
            DB::table('managed_storage_capacity_measurements')->where('id', 1)->lockForUpdate()->first();
            DB::table('managed_asset_revisions')->where('revision_id', $revisionId)->update([
                'lifecycle_state' => 'unavailable',
                'failure_code' => $failureCode,
                'updated_at' => now(),
            ]);
            DB::table('managed_asset_allocations')->where('revision_id', $revisionId)->update([
                'allocation_state' => 'uncertain',
                'charged_bytes' => max(0, $actualBytes),
                'updated_at' => now(),
            ]);
        });
    }

    private function measureRevision(string $assetId, string $revisionId): object
    {
        return DB::table('managed_asset_revisions')
            ->where('asset_id', $assetId)
            ->where('revision_id', $revisionId)
            ->first() ?? throw new ManagedAssetUnavailableException('asset_not_found_or_unavailable', 'The managed asset is unavailable.');
    }

    private function revision(string $assetId, string $revisionId): object
    {
        return $this->measureRevision($assetId, $revisionId);
    }

    private function lockedRevision(string $assetId, string $revisionId): object
    {
        return DB::table('managed_asset_revisions')
            ->where('asset_id', $assetId)
            ->where('revision_id', $revisionId)
            ->lockForUpdate()
            ->first() ?? throw new ManagedAssetUnavailableException('asset_not_found_or_unavailable', 'The managed asset is unavailable.');
    }

    private function assertExpectedOwner(object $revision, string $ownerKey): void
    {
        if (! hash_equals((string) $revision->owner_key, $ownerKey)) {
            throw new ManagedAssetConflictException('asset_owner_mismatch', 'The managed asset owner scope does not match.');
        }
    }

    private function assertReadable(object $revision): void
    {
        if ($revision->lifecycle_state !== 'available') {
            throw new ManagedAssetUnavailableException('asset_not_found_or_unavailable', 'The managed asset is unavailable.');
        }
        if ($this->hasEffectiveHold($revision, 'restrict_read')) {
            throw new ManagedAssetUnavailableException('asset_not_found_or_unavailable', 'The managed asset is unavailable.');
        }
    }

    private function hasEffectiveDestructionHold(object $revision): bool
    {
        return $this->hasEffectiveHold($revision, 'preservation')
            || $this->hasEffectiveHold($revision, 'restrict_read');
    }

    private function hasEffectiveHold(object $revision, string $holdMode): bool
    {
        $revisionId = (string) $revision->revision_id;
        $visited = [];
        while ($revisionId !== '' && ! isset($visited[$revisionId])) {
            $visited[$revisionId] = true;
            if (DB::table('managed_asset_holds')
                ->where('revision_id', $revisionId)
                ->where('hold_state', 'active')
                ->where('hold_mode', $holdMode)
                ->exists()) {
                return true;
            }
            $revisionId = (string) (DB::table('managed_asset_revisions')->where('revision_id', $revisionId)->value('parent_revision_id') ?? '');
        }

        return false;
    }

    private function assertLifecycleMayGainReference(object $revision): void
    {
        $this->assertNotDestroying($revision);
        if (! in_array($revision->lifecycle_state, ['available', 'quarantined'], true)) {
            throw new ManagedAssetUnavailableException('asset_not_found_or_unavailable', 'The managed asset is unavailable.');
        }
    }

    private function assertNotDestroying(object $revision): void
    {
        if (in_array($revision->lifecycle_state, ['destruction_claimed', 'destroyed'], true)) {
            throw new ManagedAssetConflictException('asset_destruction_claimed', 'The asset lifecycle no longer accepts new claims.');
        }
    }

    private function family(string $family): ManagedAssetFamily
    {
        return ManagedAssetFamily::tryFrom($family)
            ?? throw new ManagedAssetPolicyException('asset_family_not_allowed', 'The managed asset family is not supported.');
    }

    private function assertOwnerKey(string $ownerKey): void
    {
        if (strlen($ownerKey) > 191 || preg_match('/^[A-Za-z0-9._:-]{1,191}$/D', $ownerKey) !== 1) {
            throw new ManagedAssetPolicyException('owner_scope_invalid', 'The server-resolved owner scope is invalid.');
        }
    }

    private function assertOperationId(string $operationId): void
    {
        if (strlen($operationId) > 191 || preg_match('/^[A-Za-z0-9._:-]{1,191}$/D', $operationId) !== 1) {
            throw new ManagedAssetPolicyException('operation_id_invalid', 'The managed operation identity is invalid.');
        }
    }

    private function assertReferencePart(string $value, int $maximumLength): void
    {
        if (strlen($value) > $maximumLength || preg_match('/^[A-Za-z0-9._:-]{1,'.$maximumLength.'}$/D', $value) !== 1) {
            throw new ManagedAssetPolicyException('reference_identity_invalid', 'The managed asset reference identity is invalid.');
        }
    }

    private function assetByRevision(string $revisionId): ManagedAsset
    {
        $revision = DB::table('managed_asset_revisions')->where('revision_id', $revisionId)->first();
        $receiptId = DB::table('managed_asset_operation_receipts')->where('revision_id', $revisionId)->value('id');
        if ($revision === null || ! is_string($receiptId)) {
            throw new ManagedAssetUnavailableException('asset_not_found_or_unavailable', 'The managed asset is unavailable.');
        }

        return $this->toAsset($revision, $receiptId);
    }

    private function toAsset(object $revision, string $receiptId): ManagedAsset
    {
        $this->custody->assertManagedLifecycleAllowed($revision);

        return new ManagedAsset(
            assetId: (string) $revision->asset_id,
            revisionId: (string) $revision->revision_id,
            receiptId: $receiptId,
            family: (string) $revision->family,
            state: (string) $revision->lifecycle_state,
            mime: $revision->mime_type === null ? null : (string) $revision->mime_type,
            byteSize: (int) $revision->byte_size,
            sha256: $revision->sha256 === null ? null : (string) $revision->sha256,
            processor: $revision->processor === null ? null : (string) $revision->processor,
            scanSignature: $revision->scan_signature === null ? null : (string) $revision->scan_signature,
            parentRevisionId: $revision->parent_revision_id === null ? null : (string) $revision->parent_revision_id,
            sourcePage: $revision->source_page === null ? null : (int) $revision->source_page,
            createdAt: new DateTimeImmutable((string) $revision->created_at),
        );
    }

    private function processorFailureCode(Throwable $exception): string
    {
        if ($exception instanceof ManagedAssetException) {
            return $exception->failureCode;
        }

        $message = $exception->getMessage();

        return preg_match('/^[a-z0-9_]{1,64}$/D', $message) === 1 ? $message : 'processor_failed';
    }

    private function isProcessingFailure(Throwable $exception): bool
    {
        return $exception instanceof ManagedAssetProcessingException;
    }

    private function throwForFailure(string $failureCode): never
    {
        if ($failureCode === 'operation_payload_changed' || str_contains($failureCode, 'conflict') || str_contains($failureCode, 'fenced')) {
            throw new ManagedAssetConflictException($failureCode, 'The managed asset operation conflicts with its recorded state.');
        }
        if ($failureCode === 'operation_in_progress') {
            throw new ManagedAssetOperationInProgressException($failureCode, 'The managed asset operation is already in progress.');
        }
        if (str_contains($failureCode, 'capacity')
            || str_contains($failureCode, 'limit_unavailable')
            || str_contains($failureCode, 'inventory_coverage')) {
            throw new ManagedAssetCapacityException($failureCode, 'Managed storage capacity is unavailable for this operation.');
        }
        if (str_contains($failureCode, 'processor') || str_contains($failureCode, 'derivative') || str_starts_with($failureCode, 'document_')) {
            throw new ManagedAssetProcessingException($failureCode, 'The file could not pass required document processing.');
        }

        throw new ManagedAssetUnavailableException($failureCode, 'The managed asset operation is unavailable.');
    }

    private function unknownCapacitySummary(): array
    {
        return [
            'measurement_state' => 'unknown',
            'total_bytes' => null,
            'free_bytes' => null,
            'physical_safety_reserve_bytes' => null,
            'application_ceiling_bytes' => null,
            'registrar_office_ceiling_bytes' => null,
            'registrar_office_committed_bytes' => 0,
            'registrar_office_reserved_bytes' => 0,
            'registrar_office_headroom_bytes' => null,
            'committed_bytes' => 0,
            'reserved_bytes' => 0,
            'physical_headroom_bytes' => null,
            'application_headroom_bytes' => null,
            'growth_allowed' => false,
            'inventory_state' => 'unknown',
            'unknown_file_count' => 0,
            'unknown_byte_size' => 0,
            'inventory_measured_at' => null,
            'measured_at' => null,
            'measurement_source' => null,
        ];
    }
}
