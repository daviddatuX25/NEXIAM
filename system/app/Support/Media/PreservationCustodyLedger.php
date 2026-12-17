<?php

declare(strict_types=1);

namespace App\Support\Media;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

final class PreservationCustodyLedger
{
    public function __construct(private readonly ManagedAssetLocalFilesystem $filesystem) {}

    /** @return array{state:string,manifest_sha256:string,entry_count:int,observed_bytes:int,receipt_id:?string,current_state:string,receipt_is_historical:bool} */
    public function preview(
        string $manifestContents,
        string $operationId,
        string $operatorIdentity,
        string $approverIdentity,
        string $approvalReference,
        string $quiescenceReference,
    ): array {
        $this->refuseProductionNonRegistration('preview');
        $this->assertCustodySchemaAvailable();
        $manifest = $this->parseAndValidateManifest($manifestContents);
        $this->assertOperatorAuthorization('register', $manifest['sha256'], null, $operationId, $operatorIdentity, $approverIdentity, $approvalReference, $quiescenceReference);

        $operationHash = hash('sha256', $operationId);
        $requestHash = $this->requestHash('register', $manifest['sha256'], null);
        $existing = DB::table('storage_preservation_custody_operations')
            ->where('runtime_identity', $manifest['runtime_identity'])
            ->where('operation_hash', $operationHash)
            ->first();
        if ($existing !== null
            && ($existing->operation_kind !== 'register'
                || ! hash_equals((string) $existing->manifest_sha256, $manifest['sha256'])
                || ! hash_equals((string) $existing->request_sha256, $requestHash))) {
            $this->conflict('custody_operation_payload_changed', 'The custody operation was already used with a different action or manifest.');
        }
        if ($existing === null && DB::table('storage_preservation_custody_operations')
            ->where('runtime_identity', $manifest['runtime_identity'])
            ->exists()) {
            $this->conflict('custody_manifest_set_already_registered', 'A custody manifest is already registered for this runtime.');
        }

        foreach ($manifest['entries'] as $entry) {
            $this->assertEntryMetadata($entry);
            if ($existing === null) {
                $this->assertNoConflictingRegistration($entry['locator']);
            } elseif ($this->hasManagedCollision($entry['locator'])) {
                $this->conflict('custody_object_conflict', 'The custody object has a conflicting managed lifecycle record.');
            }
        }

        if ($existing !== null && ($existing->operation_state !== 'registered' || $existing->audit_receipt_id === null)) {
            $this->conflict('custody_operation_unavailable', 'The custody operation requires reconciliation.');
        }
        $currentState = $existing === null ? 'not_registered' : $this->operationEntryState((string) $existing->id);

        return [
            'state' => $existing === null ? 'ready' : 'replay',
            'manifest_sha256' => $manifest['sha256'],
            'entry_count' => count($manifest['entries']),
            'observed_bytes' => $manifest['observed_bytes'],
            'receipt_id' => $existing?->audit_receipt_id,
            'current_state' => $currentState,
            'receipt_is_historical' => $existing !== null,
        ];

    }

    /** @return array{state:string,manifest_sha256:string,entry_count:int,observed_bytes:int,receipt_id:string,current_state:string,receipt_is_historical:bool} */
    public function register(
        string $manifestContents,
        string $operationId,
        string $operatorIdentity,
        string $approverIdentity,
        string $approvalReference,
        string $quiescenceReference,
    ): array {
        if (! app()->environment('production')) {
            return $this->registerWithCurrentConnection(
                $manifestContents,
                $operationId,
                $operatorIdentity,
                $approverIdentity,
                $approvalReference,
                $quiescenceReference,
            );
        }

        $manifest = $this->parseAndValidateManifest($manifestContents);
        $this->assertOperatorAuthorization('register', $manifest['sha256'], null, $operationId, $operatorIdentity, $approverIdentity, $approvalReference, $quiescenceReference);

        return DB::usingConnection('pgsql', function () use (
            $manifestContents,
            $operationId,
            $operatorIdentity,
            $approverIdentity,
            $approvalReference,
            $quiescenceReference,
        ): array {
            try {
                $connection = DB::connection('pgsql');
            } catch (Throwable $exception) {
                throw new ManagedAssetUnavailableException(
                    'custody_production_database_unavailable',
                    'The dedicated production PostgreSQL database could not be resolved.',
                    $exception,
                );
            }
            $this->assertDedicatedProductionDatabase($connection);
            if (DB::connection() !== $connection) {
                $this->conflict('custody_database_connection_changed', 'The approved production database connection changed during custody registration.');
            }

            return $this->registerWithCurrentConnection(
                $manifestContents,
                $operationId,
                $operatorIdentity,
                $approverIdentity,
                $approvalReference,
                $quiescenceReference,
            );
        });
    }

    /** @return array{state:string,manifest_sha256:string,entry_count:int,observed_bytes:int,receipt_id:string,current_state:string,receipt_is_historical:bool} */
    private function registerWithCurrentConnection(
        string $manifestContents,
        string $operationId,
        string $operatorIdentity,
        string $approverIdentity,
        string $approvalReference,
        string $quiescenceReference,
    ): array {
        $this->assertCustodySchemaAvailable();
        $manifest = $this->parseAndValidateManifest($manifestContents);
        $this->assertOperatorAuthorization('register', $manifest['sha256'], null, $operationId, $operatorIdentity, $approverIdentity, $approvalReference, $quiescenceReference);
        $operationHash = hash('sha256', $operationId);
        $requestHash = $this->requestHash('register', $manifest['sha256'], null);

        return DB::transaction(function () use (
            $manifest,
            $manifestContents,
            $operationHash,
            $requestHash,
            $operatorIdentity,
            $approverIdentity,
            $approvalReference,
            $quiescenceReference,
        ): array {
            $this->ensureCapacityMutex();
            DB::table('managed_storage_capacity_measurements')->where('id', 1)->lockForUpdate()->first();

            $existing = DB::table('storage_preservation_custody_operations')
                ->where('runtime_identity', $manifest['runtime_identity'])
                ->where('operation_hash', $operationHash)
                ->lockForUpdate()
                ->first();
            if ($existing !== null) {
                if ($existing->operation_kind !== 'register'
                    || ! hash_equals((string) $existing->manifest_sha256, $manifest['sha256'])
                    || ! hash_equals((string) $existing->request_sha256, $requestHash)) {
                    $this->conflict('custody_operation_payload_changed', 'The custody operation was already used with a different action or manifest.');
                }
                foreach ($manifest['entries'] as $entry) {
                    $this->assertEntryMetadata($entry);
                    if ($this->hasManagedCollision($entry['locator'])) {
                        $this->conflict('custody_object_conflict', 'The custody object has a conflicting managed lifecycle record.');
                    }
                }
                if ($existing->operation_state !== 'registered' || $existing->audit_receipt_id === null) {
                    $this->conflict('custody_operation_unavailable', 'The custody operation requires reconciliation.');
                }

                return [
                    'state' => 'replay',
                    'manifest_sha256' => $manifest['sha256'],
                    'entry_count' => (int) $existing->entry_count,
                    'observed_bytes' => (int) $existing->observed_bytes,
                    'receipt_id' => (string) $existing->audit_receipt_id,
                    'current_state' => $this->operationEntryState((string) $existing->id),
                    'receipt_is_historical' => true,
                ];
            }
            if (DB::table('storage_preservation_custody_operations')
                ->where('runtime_identity', $manifest['runtime_identity'])
                ->exists()) {
                $this->conflict('custody_manifest_set_already_registered', 'A custody manifest is already registered for this runtime.');
            }

            foreach ($manifest['entries'] as $entry) {
                $this->assertEntryMetadata($entry);
                $this->assertNoConflictingRegistration($entry['locator']);
            }

            $now = now();
            $operationRecordId = (string) Str::uuid();
            DB::table('storage_preservation_custody_operations')->insert([
                'id' => $operationRecordId,
                'runtime_identity' => $manifest['runtime_identity'],
                'operation_hash' => $operationHash,
                'manifest_sha256' => $manifest['sha256'],
                'operation_kind' => 'register',
                'request_sha256' => $requestHash,
                'manifest_contents' => $manifestContents,
                'operation_state' => 'registered',
                'entry_count' => count($manifest['entries']),
                'observed_bytes' => $manifest['observed_bytes'],
                'expected_state_version' => null,
                'audit_receipt_id' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($manifest['entries'] as $entry) {
                DB::table('storage_preservation_custody_entries')->insert([
                    'id' => (string) Str::uuid(),
                    'runtime_identity' => $manifest['runtime_identity'],
                    'root_identity' => $manifest['root_identity'],
                    'object_locator' => $entry['locator'],
                    'observed_byte_size' => $entry['byte_size'],
                    'observed_mtime' => $entry['mtime'],
                    'manifest_sha256' => $manifest['sha256'],
                    'manifest_identity' => $manifest['manifest_identity'],
                    'manifest_entry_key' => $entry['entry_key'],
                    'provenance_references' => json_encode($entry['provenance_references'], JSON_THROW_ON_ERROR),
                    'system_custodian' => $manifest['system_custodian'],
                    'allocation_key' => $manifest['allocation_key'],
                    'ownership_state' => 'ownership_unresolved',
                    'preservation_state' => 'preservation_only',
                    'entry_state' => 'registered',
                    'state_version' => 1,
                    'operation_id' => $operationRecordId,
                    'registration_receipt_id' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $receiptId = (string) Str::uuid();
            $receipt = [
                'receipt_id' => $receiptId,
                'manifest_sha256' => $manifest['sha256'],
                'entry_count' => count($manifest['entries']),
                'observed_bytes' => $manifest['observed_bytes'],
                'ownership_state' => 'ownership_unresolved',
                'preservation_state' => 'preservation_only',
                'content_integrity_verified' => false,
            ];
            DB::table('storage_preservation_custody_audits')->insert([
                'id' => $receiptId,
                'operation_id' => $operationRecordId,
                'custody_entry_id' => null,
                'event_kind' => 'registered',
                'operation_hash' => $operationHash,
                'manifest_sha256' => $manifest['sha256'],
                'operator_identity' => $operatorIdentity,
                'approver_identity' => $approverIdentity,
                'approval_reference' => $approvalReference,
                'quiescence_reference' => $quiescenceReference,
                'expected_state_version' => null,
                'receipt_data' => json_encode($receipt, JSON_THROW_ON_ERROR),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('storage_preservation_custody_operations')->where('id', $operationRecordId)->update([
                'audit_receipt_id' => $receiptId,
                'updated_at' => $now,
            ]);
            DB::table('storage_preservation_custody_entries')->where('operation_id', $operationRecordId)->update([
                'registration_receipt_id' => $receiptId,
                'updated_at' => $now,
            ]);

            return [
                'state' => 'registered',
                'manifest_sha256' => $manifest['sha256'],
                'entry_count' => count($manifest['entries']),
                'observed_bytes' => $manifest['observed_bytes'],
                'receipt_id' => $receiptId,
                'current_state' => 'registered',
                'receipt_is_historical' => false,
            ];
        }, 3);
    }

    /** Audited rollback only blocks future coverage; it never removes the entry or releases its charge. */
    public function rollbackRegistration(
        string $manifestSha256,
        int $expectedStateVersion,
        string $operationId,
        string $operatorIdentity,
        string $approverIdentity,
        string $approvalReference,
        string $quiescenceReference,
    ): string {
        $this->refuseProductionNonRegistration('rollback');
        $this->assertCustodySchemaAvailable();
        $this->assertOperatorAuthorization('rollback', $manifestSha256, $expectedStateVersion, $operationId, $operatorIdentity, $approverIdentity, $approvalReference, $quiescenceReference);
        if (preg_match('/^[a-f0-9]{64}$/D', $manifestSha256) !== 1 || $expectedStateVersion < 1) {
            $this->conflict('custody_expected_state_invalid', 'The custody rollback expected state is invalid.');
        }
        $runtimeIdentity = (string) config('document_storage.custody.runtime_identity', '');
        $operationHash = hash('sha256', $operationId);
        $requestHash = $this->requestHash('rollback', $manifestSha256, $expectedStateVersion);

        return DB::transaction(function () use (
            $manifestSha256,
            $expectedStateVersion,
            $runtimeIdentity,
            $requestHash,
            $operationHash,
            $operatorIdentity,
            $approverIdentity,
            $approvalReference,
            $quiescenceReference,
        ): string {
            $this->ensureCapacityMutex();
            DB::table('managed_storage_capacity_measurements')->where('id', 1)->lockForUpdate()->first();
            $existingOperation = DB::table('storage_preservation_custody_operations')
                ->where('runtime_identity', $runtimeIdentity)
                ->where('operation_hash', $operationHash)
                ->lockForUpdate()
                ->first();
            if ($existingOperation !== null) {
                if ($existingOperation->operation_kind !== 'rollback'
                    || ! hash_equals((string) $existingOperation->manifest_sha256, $manifestSha256)
                    || ! hash_equals((string) $existingOperation->request_sha256, $requestHash)
                    || $existingOperation->expected_state_version !== $expectedStateVersion
                    || $existingOperation->audit_receipt_id === null) {
                    $this->conflict('custody_operation_payload_changed', 'The rollback operation was already used with different action, target, or expected state.');
                }

                return (string) $existingOperation->audit_receipt_id;
            }
            $sourceOperation = DB::table('storage_preservation_custody_operations')
                ->where('runtime_identity', $runtimeIdentity)
                ->where('manifest_sha256', $manifestSha256)
                ->where('operation_kind', 'register')
                ->first();
            if ($sourceOperation === null
                || ! hash_equals($manifestSha256, hash('sha256', (string) $sourceOperation->manifest_contents))) {
                $this->conflict('custody_manifest_unavailable', 'The exact registered manifest is unavailable for rollback.');
            }
            $entries = DB::table('storage_preservation_custody_entries')
                ->where('runtime_identity', $runtimeIdentity)
                ->where('manifest_sha256', $manifestSha256)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            if ($entries->isEmpty() || $entries->contains(fn (object $entry): bool => (int) $entry->state_version !== $expectedStateVersion
                || $entry->entry_state !== 'registered')) {
                $this->conflict('custody_expected_state_changed', 'The custody entries no longer match the expected registered state.');
            }
            $operationIdRecord = (string) Str::uuid();
            $now = now();
            $size = (int) $entries->sum('observed_byte_size');
            DB::table('storage_preservation_custody_operations')->insert([
                'id' => $operationIdRecord,
                'runtime_identity' => $runtimeIdentity,
                'operation_hash' => $operationHash,
                'manifest_sha256' => $manifestSha256,
                'operation_kind' => 'rollback',
                'request_sha256' => $requestHash,
                'manifest_contents' => (string) $sourceOperation->manifest_contents,
                'operation_state' => 'rolled_back',
                'entry_count' => $entries->count(),
                'observed_bytes' => $size,
                'expected_state_version' => $expectedStateVersion,
                'audit_receipt_id' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $receiptId = (string) Str::uuid();
            DB::table('storage_preservation_custody_audits')->insert([
                'id' => $receiptId,
                'operation_id' => $operationIdRecord,
                'custody_entry_id' => null,
                'event_kind' => 'registration_rollback',
                'operation_hash' => $operationHash,
                'manifest_sha256' => $manifestSha256,
                'operator_identity' => $operatorIdentity,
                'approver_identity' => $approverIdentity,
                'approval_reference' => $approvalReference,
                'quiescence_reference' => $quiescenceReference,
                'expected_state_version' => $expectedStateVersion,
                'receipt_data' => json_encode([
                    'receipt_id' => $receiptId,
                    'manifest_sha256' => $manifestSha256,
                    'entry_count' => $entries->count(),
                    'observed_bytes' => $size,
                    'bytes_removed' => false,
                    'charge_released' => false,
                ], JSON_THROW_ON_ERROR),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('storage_preservation_custody_operations')->where('id', $operationIdRecord)->update([
                'audit_receipt_id' => $receiptId,
                'updated_at' => $now,
            ]);
            DB::table('storage_preservation_custody_entries')
                ->whereIn('id', $entries->pluck('id'))
                ->update(['entry_state' => 'blocked', 'state_version' => $expectedStateVersion + 1, 'updated_at' => $now]);

            return $receiptId;
        }, 3);
    }

    /** Bind a restored, stat-verified target root to the immutable source custody manifest. */
    public function bindRecovery(
        string $manifestContents,
        int $expectedStateVersion,
        string $operationId,
        string $operatorIdentity,
        string $approverIdentity,
        string $approvalReference,
        string $quiescenceReference,
    ): string {
        $this->refuseProductionNonRegistration('recovery');
        $this->assertCustodySchemaAvailable();
        if (! Schema::hasTable('storage_preservation_custody_recovery_bindings')) {
            throw new ManagedAssetUnavailableException('custody_recovery_schema_unavailable', 'Custody recovery binding schema is unavailable.');
        }

        $manifest = $this->parseAndValidateManifest($manifestContents, true);
        $this->assertRecoveryAuthorization(
            $manifest['sha256'],
            $expectedStateVersion,
            $operationId,
            $operatorIdentity,
            $approverIdentity,
            $approvalReference,
            $quiescenceReference,
        );
        foreach ($manifest['entries'] as $entry) {
            $this->assertEntryMetadata($entry);
            if ($this->hasManagedCollision($entry['locator'])) {
                $this->conflict('custody_object_conflict', 'A restored custody object conflicts with managed lifecycle metadata.');
            }
        }

        $recovery = config('document_storage.custody.recovery');
        $targetRuntime = (string) $recovery['target_runtime_identity'];
        $targetRoot = (string) $recovery['target_root_identity'];
        $operationHash = hash('sha256', $operationId);
        $requestHash = hash('sha256', implode("\0", [
            'recover',
            $manifest['sha256'],
            (string) $expectedStateVersion,
            $manifest['runtime_identity'],
            $manifest['root_identity'],
            $targetRuntime,
            $targetRoot,
        ]));

        return DB::transaction(function () use (
            $manifest,
            $manifestContents,
            $expectedStateVersion,
            $operatorIdentity,
            $approverIdentity,
            $approvalReference,
            $quiescenceReference,
            $targetRuntime,
            $targetRoot,
            $operationHash,
            $requestHash,
        ): string {
            $this->ensureCapacityMutex();
            DB::table('managed_storage_capacity_measurements')->where('id', 1)->lockForUpdate()->first();

            if (! hash_equals($targetRoot, $this->filesystem->rootIdentity())) {
                $this->conflict('custody_recovery_target_drifted', 'The target storage root changed before the recovery binding committed.');
            }
            foreach ($manifest['entries'] as $entry) {
                $this->assertEntryMetadata($entry);
                if ($this->hasManagedCollision($entry['locator'])) {
                    $this->conflict('custody_object_conflict', 'A restored custody object conflicts with managed lifecycle metadata.');
                }
            }
            $existing = DB::table('storage_preservation_custody_operations')
                ->where('runtime_identity', $targetRuntime)
                ->where('operation_hash', $operationHash)
                ->lockForUpdate()
                ->first();

            $sourceOperation = DB::table('storage_preservation_custody_operations')
                ->where('runtime_identity', $manifest['runtime_identity'])
                ->where('manifest_sha256', $manifest['sha256'])
                ->where('operation_kind', 'register')
                ->first();
            if ($sourceOperation === null
                || $sourceOperation->operation_state !== 'registered'
                || ! hash_equals((string) $sourceOperation->manifest_sha256, hash('sha256', (string) $sourceOperation->manifest_contents))
                || ! hash_equals((string) $sourceOperation->manifest_contents, $manifestContents)) {
                $this->conflict('custody_manifest_unavailable', 'The immutable source registration and exact manifest are unavailable for recovery.');
            }

            $entries = DB::table('storage_preservation_custody_entries')
                ->where('runtime_identity', $manifest['runtime_identity'])
                ->where('root_identity', $manifest['root_identity'])
                ->where('manifest_sha256', $manifest['sha256'])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            if ($entries->count() !== count($manifest['entries'])
                || $entries->contains(fn (object $entry): bool => (int) $entry->state_version !== $expectedStateVersion
                    || $entry->entry_state !== 'registered'
                    || $entry->ownership_state !== 'ownership_unresolved'
                    || $entry->preservation_state !== 'preservation_only'
                    || $entry->system_custodian !== $manifest['system_custodian']
                    || $entry->allocation_key !== 'system'
                    || ! $this->manifestEntryMatches($manifest['entries'], $entry))) {
                $this->conflict('custody_expected_state_changed', 'Source custody entries do not match the expected registered state.');
            }
            if ($existing !== null) {
                if ($existing->operation_kind !== 'recover'
                    || ! hash_equals((string) $existing->manifest_sha256, $manifest['sha256'])
                    || ! hash_equals((string) $existing->request_sha256, $requestHash)
                    || (int) $existing->expected_state_version !== $expectedStateVersion
                    || $existing->audit_receipt_id === null) {
                    $this->conflict('custody_operation_payload_changed', 'The recovery operation was already used with a different source, target, manifest, or expected state.');
                }

                return (string) $existing->audit_receipt_id;
            }
            if (DB::table('storage_preservation_custody_recovery_bindings')
                ->where('source_runtime_identity', $manifest['runtime_identity'])
                ->where('source_root_identity', $manifest['root_identity'])
                ->where('manifest_sha256', $manifest['sha256'])
                ->where('target_runtime_identity', $targetRuntime)
                ->where('target_root_identity', $targetRoot)
                ->exists()) {
                $this->conflict('custody_recovery_binding_exists', 'This exact source-to-target custody binding already exists.');
            }

            $now = now();
            $operationRecordId = (string) Str::uuid();
            DB::table('storage_preservation_custody_operations')->insert([
                'id' => $operationRecordId,
                'runtime_identity' => $targetRuntime,
                'operation_hash' => $operationHash,
                'manifest_sha256' => $manifest['sha256'],
                'operation_kind' => 'recover',
                'request_sha256' => $requestHash,
                'manifest_contents' => $manifestContents,
                'operation_state' => 'bound',
                'entry_count' => $entries->count(),
                'observed_bytes' => (int) $entries->sum('observed_byte_size'),
                'expected_state_version' => $expectedStateVersion,
                'audit_receipt_id' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $receiptId = (string) Str::uuid();
            DB::table('storage_preservation_custody_audits')->insert([
                'id' => $receiptId,
                'operation_id' => $operationRecordId,
                'custody_entry_id' => null,
                'event_kind' => 'recovery_bound',
                'operation_hash' => $operationHash,
                'manifest_sha256' => $manifest['sha256'],
                'operator_identity' => $operatorIdentity,
                'approver_identity' => $approverIdentity,
                'approval_reference' => $approvalReference,
                'quiescence_reference' => $quiescenceReference,
                'expected_state_version' => $expectedStateVersion,
                'receipt_data' => json_encode([
                    'receipt_id' => $receiptId,
                    'source_runtime_identity' => $manifest['runtime_identity'],
                    'source_root_identity' => $manifest['root_identity'],
                    'target_runtime_identity' => $targetRuntime,
                    'target_root_identity' => $targetRoot,
                    'manifest_sha256' => $manifest['sha256'],
                    'entry_count' => $entries->count(),
                    'observed_bytes' => (int) $entries->sum('observed_byte_size'),
                    'file_bytes_copied_or_read' => false,
                    'content_integrity_verified' => false,
                ], JSON_THROW_ON_ERROR),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('storage_preservation_custody_recovery_bindings')->insert([
                'id' => (string) Str::uuid(),
                'source_runtime_identity' => $manifest['runtime_identity'],
                'source_root_identity' => $manifest['root_identity'],
                'target_runtime_identity' => $targetRuntime,
                'target_root_identity' => $targetRoot,
                'manifest_sha256' => $manifest['sha256'],
                'binding_identity_sha256' => hash('sha256', implode("\0", [
                    $manifest['runtime_identity'],
                    $manifest['root_identity'],
                    $targetRuntime,
                    $targetRoot,
                    $manifest['sha256'],
                ])),
                'expected_state_version' => $expectedStateVersion,
                'operation_id' => $operationRecordId,
                'audit_receipt_id' => $receiptId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('storage_preservation_custody_operations')->where('id', $operationRecordId)->update([
                'audit_receipt_id' => $receiptId,
                'updated_at' => $now,
            ]);

            return $receiptId;
        }, 3);
    }

    /** @param list<array{entry_key:string,locator:string,byte_size:int,mtime:int,provenance_references:list<string}> $manifestEntries */
    private function manifestEntryMatches(array $manifestEntries, object $storedEntry): bool
    {
        foreach ($manifestEntries as $entry) {
            if ($entry['locator'] === $storedEntry->object_locator) {
                try {
                    $provenance = json_decode((string) $storedEntry->provenance_references, true, 8, JSON_THROW_ON_ERROR);
                } catch (Throwable) {
                    return false;
                }

                return $entry['entry_key'] === $storedEntry->manifest_entry_key
                    && $entry['byte_size'] === (int) $storedEntry->observed_byte_size
                    && $entry['mtime'] === (int) $storedEntry->observed_mtime
                    && $entry['provenance_references'] === $provenance;
            }
        }

        return false;
    }

    /** @return list<object> */
    public function entriesForReconciliation(): array
    {
        if (! $this->hasEntriesTable()) {
            return [];
        }

        return DB::table('storage_preservation_custody_entries')->orderBy('id')->get()->all();
    }

    /** @param array{locator:string,byte_size:int,mtime:int} $file */
    public function entryMatchesInventory(object $entry, array $file): bool
    {
        $isOriginalRoot = $entry->runtime_identity === config('document_storage.custody.runtime_identity')
            && $entry->root_identity === $this->filesystem->rootIdentity();
        $hasRecoveryBinding = ! $isOriginalRoot && $this->hasRecoveryBindingForCurrentTarget($entry);
        $trustedManifest = strtolower((string) config('document_storage.custody.approved_manifest_sha256', ''));
        if ($trustedManifest === '') {
            $trustedManifest = strtolower((string) config('document_storage.custody.recovery.source_manifest_sha256', ''));
        }
        if (! $this->hasSchema()
            || $entry->entry_state !== 'registered'
            || $entry->ownership_state !== 'ownership_unresolved'
            || $entry->preservation_state !== 'preservation_only'
            || (! $isOriginalRoot && ! $hasRecoveryBinding)
            || $entry->manifest_sha256 !== $trustedManifest
            || $entry->object_locator !== $file['locator']
            || (int) $entry->observed_byte_size !== $file['byte_size']
            || (int) $entry->observed_mtime !== $file['mtime']) {
            return false;
        }

        $operation = DB::table('storage_preservation_custody_operations')
            ->where('id', $entry->operation_id)
            ->first();
        if ($operation === null
            || $operation->operation_kind !== 'register'
            || $operation->operation_state !== 'registered'
            || $operation->manifest_sha256 !== $entry->manifest_sha256
            || ! hash_equals((string) $operation->manifest_sha256, hash('sha256', (string) $operation->manifest_contents))
            || ! hash_equals((string) $operation->request_sha256, $this->requestHash('register', (string) $entry->manifest_sha256, null))
            || $operation->audit_receipt_id !== $entry->registration_receipt_id) {
            return false;
        }

        return DB::table('storage_preservation_custody_audits')
            ->where('id', $entry->registration_receipt_id)
            ->where('operation_id', $entry->operation_id)
            ->where('event_kind', 'registered')
            ->where('manifest_sha256', $entry->manifest_sha256)
            ->exists()
            && ! $this->hasManagedCollision((string) $entry->object_locator);
    }

    public function currentCustodyIsValid(): bool
    {
        if (! $this->hasAnySchema()) {
            return ! config('document_storage.custody.enabled', false);
        }
        if (! $this->hasSchema()) {
            return false;
        }

        $entries = $this->entriesForReconciliation();
        if ($entries === []) {
            return ! DB::table('storage_preservation_custody_operations')->exists();
        }
        $expectedCount = (int) config('document_storage.custody.expected_entry_count', 11);
        $expectedBytes = (int) config('document_storage.custody.expected_byte_size', 17_548);
        if (count($entries) !== $expectedCount
            || (int) array_sum(array_map(static fn (object $entry): int => (int) $entry->observed_byte_size, $entries)) !== $expectedBytes) {
            return false;
        }
        foreach ($entries as $entry) {
            try {
                $metadata = $this->filesystem->objectMetadata((string) $entry->object_locator);
                if (! $this->entryMatchesInventory($entry, [
                    'locator' => (string) $entry->object_locator,
                    'byte_size' => $metadata['byte_size'],
                    'mtime' => $metadata['mtime'],
                ])) {
                    return false;
                }
            } catch (Throwable) {
                return false;
            }
        }

        return true;
    }

    public function assertLocatorNotCustody(string $locator): void
    {
        if ($this->hasEntriesTable() && $this->hasCustodyIdentity($locator, '', '')) {
            $this->conflict('custody_lifecycle_forbidden', 'A preservation-custody object cannot enter managed lifecycle reconciliation.');
        }
    }

    public function assertManagedLifecycleAllowed(object $revision): void
    {
        if ($this->hasEntriesTable() && $this->hasCustodyIdentity(
            (string) $revision->object_path,
            (string) $revision->asset_id,
            (string) $revision->revision_id,
        )) {
            $this->conflict('custody_lifecycle_forbidden', 'Preservation-custody objects cannot enter managed asset operations.');
        }
    }

    public function assertManagedWriteAllowed(string $locator, string $assetId, string $revisionId): void
    {
        if ($this->hasEntriesTable() && $this->hasCustodyIdentity($locator, $assetId, $revisionId)) {
            $this->conflict('custody_lifecycle_forbidden', 'A managed write cannot reuse a preservation-custody identity.');
        }
    }

    public function chargedBytes(): int
    {
        if (! $this->hasEntriesTable()) {
            return 0;
        }

        return (int) DB::table('storage_preservation_custody_entries')
            ->select('root_identity', 'object_locator')
            ->selectRaw('MAX(observed_byte_size) AS charged_bytes')
            ->groupBy('root_identity', 'object_locator')
            ->get()
            ->sum('charged_bytes');
    }

    public function conflictingManagedAllocationBytes(?string $officeKey = null): int
    {
        if (! $this->hasEntriesTable()) {
            return 0;
        }
        $runtimeIdentity = (string) config('document_storage.custody.runtime_identity', '');
        try {
            $rootIdentity = $this->filesystem->rootIdentity();
        } catch (Throwable) {
            return 0;
        }
        $custodyBytesByLocator = [];
        foreach ($this->entriesForReconciliation() as $entry) {
            if (($entry->runtime_identity === $runtimeIdentity && $entry->root_identity === $rootIdentity)
                || $this->hasRecoveryBindingForCurrentTarget($entry)) {
                $locator = (string) $entry->object_locator;
                $custodyBytesByLocator[$locator] = max(
                    $custodyBytesByLocator[$locator] ?? 0,
                    (int) $entry->observed_byte_size,
                );
            }
        }
        if ($custodyBytesByLocator === []) {
            return 0;
        }

        $query = DB::table('managed_asset_allocations')
            ->whereIn('allocation_state', ['present', 'uncertain'])
            ->whereIn('object_path', array_keys($custodyBytesByLocator));
        if ($officeKey !== null) {
            $query->where('office_key', $officeKey);
        }

        $duplicateBytes = 0;
        foreach ($query->get(['object_path', 'charged_bytes']) as $allocation) {
            $duplicateBytes += min(
                (int) $allocation->charged_bytes,
                $custodyBytesByLocator[(string) $allocation->object_path],
            );
        }

        return $duplicateBytes;
    }

    public function conflictingManagedReservationBytes(?string $officeKey = null): int
    {
        if (! $this->hasEntriesTable()) {
            return 0;
        }
        $runtimeIdentity = (string) config('document_storage.custody.runtime_identity', '');
        try {
            $rootIdentity = $this->filesystem->rootIdentity();
        } catch (Throwable) {
            return 0;
        }
        $locators = [];
        foreach ($this->entriesForReconciliation() as $entry) {
            if (($entry->runtime_identity === $runtimeIdentity && $entry->root_identity === $rootIdentity)
                || $this->hasRecoveryBindingForCurrentTarget($entry)) {
                $locators[] = (string) $entry->object_locator;
            }
        }
        if ($locators === []) {
            return 0;
        }
        $query = DB::table('managed_asset_capacity_reservations')
            ->whereIn('reservation_state', ['writing', 'fenced', 'uncertain'])
            ->whereIn('object_path', $locators);
        if ($officeKey !== null) {
            $query->where('office_key', $officeKey);
        }

        return (int) $query->sum('reserved_bytes');
    }

    private function hasSchema(): bool
    {
        return $this->hasEntriesTable()
            && Schema::hasTable('storage_preservation_custody_operations')
            && Schema::hasTable('storage_preservation_custody_audits');
    }

    private function hasEntriesTable(): bool
    {
        return Schema::hasTable('storage_preservation_custody_entries');
    }

    private function hasAnySchema(): bool
    {
        return $this->hasEntriesTable()
            || Schema::hasTable('storage_preservation_custody_operations')
            || Schema::hasTable('storage_preservation_custody_audits');
    }

    private function hasCustodyIdentity(string $locator, string $assetId, string $revisionId): bool
    {
        $candidateIds = array_values(array_filter([$assetId, $revisionId]));
        foreach (DB::table('storage_preservation_custody_entries')->get(['object_locator']) as $entry) {
            if ((string) $entry->object_locator === $locator) {
                return true;
            }
            [$custodyAssetId, $custodyRevisionId] = $this->locatorIdentities((string) $entry->object_locator);
            if (array_intersect($candidateIds, [$custodyAssetId, $custodyRevisionId]) !== []) {
                return true;
            }
        }

        return false;
    }

    /** @return array{string,string} */
    private function locatorIdentities(string $locator): array
    {
        if (preg_match('/^objects\/([0-9a-f-]{36})\/([0-9a-f-]{36})\.bin$/D', $locator, $matches) !== 1) {
            return ['', ''];
        }

        return [$matches[1], $matches[2]];
    }

    /** @return array{entries:list<array{entry_key:string,locator:string,byte_size:int,mtime:int,provenance_references:list<string>}>,runtime_identity:string,root_identity:string,manifest_identity:string,system_custodian:string,allocation_key:string,sha256:string,observed_bytes:int} */
    private function parseAndValidateManifest(string $contents, bool $recovery = false): array
    {
        if (strlen($contents) > 65_536) {
            $this->conflict('custody_manifest_too_large', 'The custody manifest exceeds its byte limit.');
        }
        try {
            $manifest = json_decode($contents, true, 32, JSON_THROW_ON_ERROR);
        } catch (Throwable $exception) {
            throw new ManagedAssetConflictException('custody_manifest_invalid', 'The custody manifest is invalid.', $exception);
        }
        if (! is_array($manifest)
            || ($manifest['version'] ?? null) !== 1
            || ! is_string($manifest['runtime_identity'] ?? null)
            || ! is_string($manifest['root_identity'] ?? null)
            || ! is_string($manifest['manifest_id'] ?? null)
            || ! is_string($manifest['system_custodian'] ?? null)
            || ($manifest['allocation_key'] ?? null) !== 'system'
            || ! is_array($manifest['entries'] ?? null)
            || $manifest['entries'] === []) {
            $this->conflict('custody_manifest_invalid', 'The custody manifest does not match the approved schema.');
        }

        $manifestRuntime = (string) $manifest['runtime_identity'];
        $manifestRoot = (string) $manifest['root_identity'];
        $sha256 = hash('sha256', $contents);
        if ($recovery) {
            $sourceRuntime = (string) config('document_storage.custody.recovery.source_runtime_identity', '');
            $sourceRoot = (string) config('document_storage.custody.recovery.source_root_identity', '');
            $sourceSha256 = strtolower((string) config('document_storage.custody.recovery.source_manifest_sha256', ''));
            if ($sourceRuntime === ''
                || $sourceRoot === ''
                || preg_match('/^[a-f0-9]{64}$/D', $sourceSha256) !== 1
                || ! hash_equals($sourceRuntime, $manifestRuntime)
                || ! hash_equals($sourceRoot, $manifestRoot)
                || ! hash_equals($sourceSha256, $sha256)) {
                $this->conflict('custody_recovery_source_not_approved', 'The source runtime, root, or exact manifest is not trusted for recovery.');
            }
        } else {
            $runtimeIdentity = (string) config('document_storage.custody.runtime_identity', '');
            $rootIdentity = $this->filesystem->rootIdentity();
            $approvedSha256 = strtolower((string) config('document_storage.custody.approved_manifest_sha256', ''));
            if ($runtimeIdentity === ''
                || ! hash_equals($runtimeIdentity, $manifestRuntime)
                || ! hash_equals($rootIdentity, $manifestRoot)
                || preg_match('/^[a-f0-9]{64}$/D', $approvedSha256) !== 1
                || ! hash_equals($approvedSha256, $sha256)) {
                $this->conflict('custody_manifest_not_approved', 'The manifest runtime, root, or approval digest is not configured for custody.');
            }
        }
        foreach (['manifest_id', 'system_custodian'] as $field) {
            if ($manifest[$field] === '' || mb_strlen($manifest[$field]) > 191) {
                $this->conflict('custody_manifest_invalid', 'The custody manifest contains an invalid identity.');
            }
        }

        $expectedCount = (int) config('document_storage.custody.expected_entry_count', 11);
        $expectedBytes = (int) config('document_storage.custody.expected_byte_size', 17_548);
        if ($expectedCount < 1 || $expectedCount > 100 || count($manifest['entries']) !== $expectedCount) {
            $this->conflict('custody_manifest_count_mismatch', 'The custody manifest does not contain the exact approved number of entries.');
        }

        $seenLocators = [];
        $seenEntryKeys = [];
        $observedBytes = 0;
        foreach ($manifest['entries'] as $entry) {
            if (! is_array($entry)
                || ! is_string($entry['entry_key'] ?? null)
                || ! is_string($entry['locator'] ?? null)
                || ! is_int($entry['byte_size'] ?? null)
                || ! is_int($entry['mtime'] ?? null)
                || ! is_array($entry['provenance_references'] ?? null)
                || preg_match('/^[A-Za-z0-9._:-]{1,191}$/D', $entry['entry_key']) !== 1
                || preg_match('/^objects\/[0-9a-f-]{36}\/[0-9a-f-]{36}\.bin$/D', $entry['locator']) !== 1
                || $entry['byte_size'] < 1
                || $entry['mtime'] < 0
                || isset($seenLocators[$entry['locator']])
                || isset($seenEntryKeys[$entry['entry_key']])) {
                $this->conflict('custody_manifest_entry_invalid', 'The custody manifest contains an invalid or duplicate object entry.');
            }
            foreach ($entry['provenance_references'] as $reference) {
                if (! is_string($reference) || $reference === '' || mb_strlen($reference) > 191) {
                    $this->conflict('custody_manifest_provenance_invalid', 'The custody manifest contains an invalid historical provenance reference.');
                }
            }
            $seenLocators[$entry['locator']] = true;
            $seenEntryKeys[$entry['entry_key']] = true;
            $observedBytes += $entry['byte_size'];
        }

        if ($observedBytes !== $expectedBytes) {
            $this->conflict('custody_manifest_size_mismatch', 'The custody manifest byte total does not match the approved total.');
        }

        return [
            'entries' => $manifest['entries'],
            'runtime_identity' => $manifestRuntime,
            'root_identity' => $manifestRoot,
            'manifest_identity' => (string) $manifest['manifest_id'],
            'system_custodian' => (string) $manifest['system_custodian'],
            'allocation_key' => 'system',
            'sha256' => $sha256,
            'observed_bytes' => $observedBytes,
        ];
    }

    private function assertRecoveryAuthorization(
        string $manifestSha256,
        int $expectedStateVersion,
        string $operationId,
        string $operatorIdentity,
        string $approverIdentity,
        string $approvalReference,
        string $quiescenceReference,
    ): void {
        $prefix = 'document_storage.custody.recovery.';
        $expiresAt = (string) config($prefix.'authorization_expires_at', '');
        try {
            $isFresh = $expiresAt !== '' && new \DateTimeImmutable($expiresAt) > new \DateTimeImmutable('now');
        } catch (Throwable) {
            $isFresh = false;
        }

        $sourceRuntime = (string) config($prefix.'source_runtime_identity', '');
        $sourceRoot = (string) config($prefix.'source_root_identity', '');
        $targetRuntime = (string) config($prefix.'target_runtime_identity', '');
        $targetRoot = (string) config($prefix.'target_root_identity', '');
        $configuredManifest = strtolower((string) config($prefix.'source_manifest_sha256', ''));
        if (! app()->environment(['local', 'testing'])
            || ! config('document_storage.custody.enabled', false)
            || ! config($prefix.'enabled', false)
            || ! $isFresh
            || $operationId === ''
            || mb_strlen($operationId) > 191
            || $operatorIdentity === ''
            || $approverIdentity === ''
            || hash_equals($operatorIdentity, $approverIdentity)
            || $operatorIdentity !== config($prefix.'operator_identity')
            || $approverIdentity !== config($prefix.'approver_identity')
            || $approvalReference === ''
            || $approvalReference !== config($prefix.'approval_reference')
            || $quiescenceReference === ''
            || $quiescenceReference !== config($prefix.'quiescence_reference')
            || preg_match('/^[a-f0-9]{64}$/D', $configuredManifest) !== 1
            || ! hash_equals($configuredManifest, $manifestSha256)
            || $expectedStateVersion < 1
            || $expectedStateVersion !== (int) config($prefix.'expected_state_version', 1)
            || $targetRuntime === ''
            || $targetRoot === ''
            || $targetRuntime !== config('document_storage.custody.runtime_identity')
            || ! hash_equals($targetRoot, $this->filesystem->rootIdentity())
            || ($sourceRuntime === $targetRuntime && $sourceRoot === $targetRoot)) {
            $this->conflict('custody_recovery_authorization_unavailable', 'Recovery requires fresh source-to-current-target binding authorization and exact target root identity.');
        }
    }

    private function hasRecoveryBindingForCurrentTarget(object $entry): bool
    {
        if (! Schema::hasTable('storage_preservation_custody_recovery_bindings')) {
            return false;
        }

        $targetRuntime = (string) config('document_storage.custody.runtime_identity', '');
        try {
            $targetRoot = $this->filesystem->rootIdentity();
        } catch (Throwable) {
            return false;
        }
        $binding = DB::table('storage_preservation_custody_recovery_bindings')
            ->where('source_runtime_identity', $entry->runtime_identity)
            ->where('source_root_identity', $entry->root_identity)
            ->where('target_runtime_identity', $targetRuntime)
            ->where('target_root_identity', $targetRoot)
            ->where('manifest_sha256', $entry->manifest_sha256)
            ->first();
        if ($binding === null) {
            return false;
        }

        $operation = DB::table('storage_preservation_custody_operations')
            ->where('id', $binding->operation_id)
            ->where('runtime_identity', $targetRuntime)
            ->where('operation_kind', 'recover')
            ->where('operation_state', 'bound')
            ->where('manifest_sha256', $entry->manifest_sha256)
            ->where('audit_receipt_id', $binding->audit_receipt_id)
            ->first();

        $bindingIdentityHash = hash('sha256', implode("\0", [
            (string) $binding->source_runtime_identity,
            (string) $binding->source_root_identity,
            (string) $binding->target_runtime_identity,
            (string) $binding->target_root_identity,
            (string) $binding->manifest_sha256,
        ]));
        $requestHash = hash('sha256', implode("\0", [
            'recover',
            (string) $binding->manifest_sha256,
            (string) $binding->expected_state_version,
            (string) $binding->source_runtime_identity,
            (string) $binding->source_root_identity,
            (string) $binding->target_runtime_identity,
            (string) $binding->target_root_identity,
        ]));

        return $operation !== null
            && (int) $binding->expected_state_version === (int) $entry->state_version
            && hash_equals((string) $binding->binding_identity_sha256, $bindingIdentityHash)
            && hash_equals((string) $operation->request_sha256, $requestHash)
            && (int) $operation->expected_state_version === (int) $binding->expected_state_version
            && hash_equals((string) $operation->manifest_sha256, hash('sha256', (string) $operation->manifest_contents))
            && DB::table('storage_preservation_custody_audits')
                ->where('id', $binding->audit_receipt_id)
                ->where('operation_id', $binding->operation_id)
                ->where('event_kind', 'recovery_bound')
                ->where('manifest_sha256', $entry->manifest_sha256)
                ->exists();
    }

    private function refuseProductionNonRegistration(string $action): void
    {
        if (app()->environment('production')) {
            $this->conflict('custody_production_action_refused', 'Production custody '.$action.' is not authorized.');
        }
    }

    private function assertDedicatedProductionDatabase(Connection $connection): void
    {
        if ($connection->getDriverName() !== 'pgsql'
            || $connection->getDatabaseName() !== 'document_submission_demo') {
            $this->conflict('custody_production_database_mismatch', 'Production custody registration requires the dedicated PostgreSQL database.');
        }

        try {
            $pdoDriver = (string) $connection->getPdo()->getAttribute(\PDO::ATTR_DRIVER_NAME);
            $currentDatabase = (string) $connection->scalar('SELECT current_database()', [], false);
        } catch (Throwable $exception) {
            throw new ManagedAssetUnavailableException(
                'custody_production_database_unavailable',
                'The dedicated production PostgreSQL database could not be verified.',
                $exception,
            );
        }

        if ($pdoDriver !== 'pgsql' || $currentDatabase !== 'document_submission_demo') {
            $this->conflict('custody_production_database_mismatch', 'The resolved PostgreSQL connection is not the dedicated production database.');
        }
    }

    private function assertOperatorAuthorization(
        string $action,
        string $targetManifestSha256,
        ?int $expectedStateVersion,
        string $operationId,
        string $operatorIdentity,
        string $approverIdentity,
        string $approvalReference,
        string $quiescenceReference,
    ): void {
        $prefix = $action === 'rollback' ? 'rollback_' : '';
        $authorizationExpiresAt = (string) config('document_storage.custody.'.$prefix.'authorization_expires_at', '');
        try {
            $authorizationIsFresh = $authorizationExpiresAt !== ''
                && new \DateTimeImmutable($authorizationExpiresAt) > new \DateTimeImmutable('now');
        } catch (Throwable) {
            $authorizationIsFresh = false;
        }

        $configuredOperator = (string) config('document_storage.custody.'.$prefix.'operator_identity', '');
        $configuredApprover = (string) config('document_storage.custody.'.$prefix.'approver_identity', '');
        $configuredApproval = (string) config('document_storage.custody.'.$prefix.'approval_reference', '');
        $configuredQuiescence = (string) config('document_storage.custody.'.$prefix.'quiescence_reference', '');
        $configuredTarget = $action === 'rollback'
            ? strtolower((string) config('document_storage.custody.rollback_manifest_sha256', ''))
            : strtolower((string) config('document_storage.custody.approved_manifest_sha256', ''));
        $configuredVersion = (int) config('document_storage.custody.rollback_expected_state_version', 1);
        $localRuntime = app()->environment(['local', 'testing']);
        $production = app()->environment('production');
        $productionPins = config('document_storage.custody.production_registration', []);
        $productionPins = is_array($productionPins) ? $productionPins : [];
        $productionFresh = false;
        try {
            $productionExpiry = (string) ($productionPins['authorization_expires_at'] ?? '');
            $productionFresh = $productionExpiry !== ''
                && new \DateTimeImmutable($productionExpiry) > new \DateTimeImmutable('now');
        } catch (Throwable) {
            $productionFresh = false;
        }
        $productionAllowed = $production
            && $action === 'register'
            && $expectedStateVersion === null
            && config('document_storage.custody.enabled', false)
            && ($productionPins['enabled'] ?? false) === true
            && $productionFresh
            && (string) ($productionPins['connection'] ?? '') === 'pgsql'
            && (string) config('database.default') === 'pgsql'
            && (string) config('database.connections.pgsql.driver') === 'pgsql'
            && (string) config('database.connections.pgsql.database') === 'document_submission_demo'
            && (string) ($productionPins['database'] ?? '') === 'document_submission_demo'
            && (string) config('document_storage.custody.runtime_identity') === (string) ($productionPins['runtime_identity'] ?? '')
            && hash_equals((string) ($productionPins['root_identity'] ?? ''), $this->filesystem->rootIdentity())
            && hash_equals((string) ($productionPins['manifest_sha256'] ?? ''), $targetManifestSha256)
            && hash_equals((string) ($productionPins['operation_id'] ?? ''), $operationId)
            && hash_equals((string) ($productionPins['operator_identity'] ?? ''), $operatorIdentity)
            && hash_equals((string) ($productionPins['approver_identity'] ?? ''), $approverIdentity)
            && hash_equals((string) ($productionPins['approval_reference'] ?? ''), $approvalReference)
            && hash_equals((string) ($productionPins['quiescence_reference'] ?? ''), $quiescenceReference);
        $localAllowed = $localRuntime
            && config('document_storage.custody.enabled', false)
            && $authorizationIsFresh
            && hash_equals($configuredOperator, $operatorIdentity)
            && hash_equals($configuredApprover, $approverIdentity)
            && hash_equals($configuredApproval, $approvalReference)
            && hash_equals($configuredQuiescence, $quiescenceReference)
            && hash_equals($configuredTarget, $targetManifestSha256)
            && ($action !== 'rollback' || ($expectedStateVersion !== null && $expectedStateVersion === $configuredVersion))
            && ($action !== 'register' || $expectedStateVersion === null);
        if (! in_array($action, ['register', 'rollback'], true)
            || (! $localAllowed && ! $productionAllowed)
            || $operationId === ''
            || mb_strlen($operationId) > 191
            || ($production && (string) ($productionPins['operation_id'] ?? '') === '')
            || $operatorIdentity === ''
            || $approverIdentity === ''
            || hash_equals($operatorIdentity, $approverIdentity)
            || mb_strlen($operatorIdentity) > 191
            || mb_strlen($approverIdentity) > 191
            || $approvalReference === ''
            || mb_strlen($approvalReference) > 191
            || $quiescenceReference === ''
            || mb_strlen($quiescenceReference) > 191
            || preg_match('/^[a-f0-9]{64}$/D', $configuredTarget) !== 1
            || ! hash_equals($configuredTarget, $targetManifestSha256)) {
            $this->conflict('custody_authorization_unavailable', 'Custody requires fresh configured action, target, operator, approver, and quiescence authorization.');
        }
    }

    private function requestHash(string $action, string $manifestSha256, ?int $expectedStateVersion): string
    {
        return hash('sha256', $action."\0".$manifestSha256."\0".($expectedStateVersion === null ? '' : (string) $expectedStateVersion));
    }

    /** @param array{entry_key:string,locator:string,byte_size:int,mtime:int,provenance_references:list<string>} $entry */
    private function assertEntryMetadata(array $entry): void
    {
        $metadata = $this->filesystem->objectMetadata($entry['locator']);
        if ($metadata['byte_size'] !== $entry['byte_size'] || $metadata['mtime'] !== $entry['mtime']) {
            $this->conflict('custody_metadata_changed', 'The custody object metadata no longer matches its approved manifest.');
        }
    }

    private function assertNoConflictingRegistration(string $locator): void
    {
        if ($this->hasManagedCollision($locator)
            || DB::table('storage_preservation_custody_entries')
                ->where('object_locator', $locator)
                ->exists()) {
            $this->conflict('custody_object_conflict', 'The custody object has a conflicting managed or custody registration.');
        }
    }

    private function hasManagedCollision(string $locator): bool
    {
        [$assetId, $revisionId] = $this->locatorIdentities($locator);
        $identityIds = array_values(array_filter([$assetId, $revisionId]));

        return DB::table('managed_asset_revisions')
            ->where('object_path', $locator)
            ->orWhereIn('asset_id', $identityIds)
            ->orWhereIn('revision_id', $identityIds)
            ->exists()
            || DB::table('managed_asset_allocations')
                ->where('object_path', $locator)
                ->orWhereIn('revision_id', $identityIds)
                ->exists()
            || DB::table('managed_asset_capacity_reservations')
                ->where('object_path', $locator)
                ->orWhereIn('revision_id', $identityIds)
                ->orWhereIn('source_revision_id', $identityIds)
                ->exists()
            || DB::table('managed_asset_references')->whereIn('revision_id', $identityIds)->exists()
            || DB::table('managed_asset_holds')->whereIn('revision_id', $identityIds)->exists()
            || DB::table('managed_asset_read_claims')->whereIn('revision_id', $identityIds)->exists()
            || DB::table('managed_asset_destruction_claims')->whereIn('revision_id', $identityIds)->exists();
    }

    private function operationEntryState(string $operationId): string
    {
        $states = DB::table('storage_preservation_custody_entries')
            ->where('operation_id', $operationId)
            ->distinct()
            ->pluck('entry_state')
            ->all();
        if (count($states) !== 1) {
            return $states === [] ? 'missing' : 'conflicted';
        }

        return (string) $states[0];
    }

    private function assertCustodySchemaAvailable(): void
    {
        if (! $this->hasSchema()
            || ! Schema::hasTable('storage_preservation_custody_audits')
            || ! Schema::hasTable('managed_storage_capacity_measurements')) {
            throw new ManagedAssetUnavailableException('custody_schema_unavailable', 'Preservation custody schema is unavailable; no custody operation can proceed.');
        }
    }

    private function ensureCapacityMutex(): void
    {
        DB::table('managed_storage_capacity_measurements')->insertOrIgnore([
            'id' => 1,
            'measurement_state' => 'unknown',
            'inventory_state' => 'unknown',
            'unknown_file_count' => 0,
            'unknown_byte_size' => 0,
            'total_bytes' => null,
            'free_bytes' => null,
            'physical_safety_reserve_bytes' => null,
            'application_ceiling_bytes' => null,
            'registrar_office_ceiling_bytes' => null,
            'measurement_source' => null,
            'measured_at' => null,
            'inventory_measured_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function conflict(string $code, string $message): never
    {
        throw new ManagedAssetConflictException($code, $message);
    }
}
