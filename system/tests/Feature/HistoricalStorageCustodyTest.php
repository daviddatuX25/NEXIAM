<?php

declare(strict_types=1);

use App\Support\Media\ManagedAssetCapacityException;
use App\Support\Media\ManagedAssetConflictException;
use App\Support\Media\ManagedAssetLocalFilesystem;
use App\Support\Media\ManagedAssetStore;
use App\Support\Media\ManagedAssetUnavailableException;
use App\Support\Media\PreservationCustodyLedger;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\FakeClamAvServer;

beforeEach(function (): void {
    Storage::fake('local');
    $this->clamAv = FakeClamAvServer::start();
    config([
        'document_storage.enabled' => true,
        'document_storage.synthetic_development_enabled' => true,
        'document_storage.disk' => 'local',
        'document_storage.root' => 'custody-test-root',
        'document_storage.max_file_bytes' => 5 * 1024 * 1024,
        'document_storage.capacity_measurement_max_age_seconds' => 3600,
        'document_storage.physical_safety_reserve_bytes' => 0,
        'document_storage.application_ceiling_bytes' => 64 * 1024 * 1024,
        'document_storage.registrar_office_ceiling_bytes' => 64 * 1024 * 1024,
        'document_storage.clamav.host' => '127.0.0.1',
        'document_storage.clamav.port' => $this->clamAv->port,
        'document_storage.custody.enabled' => true,
        'document_storage.custody.runtime_identity' => 'nexiam-custody-synthetic-test',
        'document_storage.custody.expected_entry_count' => 2,
        'document_storage.custody.expected_byte_size' => 29,
        'document_storage.custody.operator_identity' => 'operator:test',
        'document_storage.custody.approver_identity' => 'approver:test',
        'document_storage.custody.approval_reference' => 'approval:test:one-time',
        'document_storage.custody.quiescence_reference' => 'quiescence:test:one-time',
        'document_storage.custody.rollback_operator_identity' => 'rollback-operator:test',
        'document_storage.custody.rollback_approver_identity' => 'rollback-approver:test',
        'document_storage.custody.rollback_approval_reference' => 'rollback-approval:test:one-time',
        'document_storage.custody.rollback_quiescence_reference' => 'rollback-quiescence:test:one-time',
        'document_storage.custody.rollback_authorization_expires_at' => now()->addHour()->toIso8601String(),
        'document_storage.custody.rollback_expected_state_version' => 1,
        'document_storage.custody.authorization_expires_at' => now()->addHour()->toIso8601String(),
    ]);
});

afterEach(function (): void {
    $this->clamAv?->stop();
});

function syntheticCustodyManifest(): array
{
    $disk = Storage::disk('local');
    $filesystem = app(ManagedAssetLocalFilesystem::class);
    $entries = [];
    foreach ([11, 18] as $index => $byteSize) {
        $assetId = (string) Str::uuid();
        $revisionId = (string) Str::uuid();
        $locator = "objects/{$assetId}/{$revisionId}.bin";
        $disk->put('custody-test-root/'.$locator, str_repeat(chr(65 + $index), $byteSize));
        $metadata = $filesystem->objectMetadata($locator);
        $entries[] = [
            'entry_key' => 'synthetic-'.$index,
            'locator' => $locator,
            'byte_size' => $metadata['byte_size'],
            'mtime' => $metadata['mtime'],
            'provenance_references' => ['synthetic-snapshot:'.$index],
        ];
    }

    $manifest = [
        'version' => 1,
        'runtime_identity' => 'nexiam-custody-synthetic-test',
        'root_identity' => $filesystem->rootIdentity(),
        'manifest_id' => 'synthetic-custody-fixture-v1',
        'system_custodian' => 'synthetic-system-custodian',
        'allocation_key' => 'system',
        'entries' => $entries,
    ];
    $contents = json_encode($manifest, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    $manifestSha256 = hash('sha256', $contents);
    config([
        'document_storage.custody.approved_manifest_sha256' => $manifestSha256,
        'document_storage.custody.rollback_manifest_sha256' => $manifestSha256,
    ]);

    return ['contents' => $contents, 'entries' => $entries];
}

function registerSyntheticCustody(array $manifest, string $operationId = 'custody-registration-test-1'): array
{
    return app(PreservationCustodyLedger::class)->register(
        $manifest['contents'],
        $operationId,
        'operator:test',
        'approver:test',
        'approval:test:one-time',
        'quiescence:test:one-time',
    );
}

function prepareSyntheticCustodyRecovery(array $manifest): void
{
    registerSyntheticCustody($manifest);
    foreach ($manifest['entries'] as $index => $entry) {
        Storage::disk('local')->put(
            'custody-recovery-target/'.$entry['locator'],
            str_repeat(chr(65 + $index), $entry['byte_size']),
        );
        touch(
            Storage::disk('local')->path('custody-recovery-target/'.$entry['locator']),
            $entry['mtime'],
        );
    }
    config(['document_storage.root' => 'custody-recovery-target']);
    $targetRootIdentity = app(ManagedAssetLocalFilesystem::class)->rootIdentity();
    config([
        'document_storage.custody.runtime_identity' => 'nexiam-custody-recovery-target',
        'document_storage.custody.recovery' => [
            'enabled' => true,
            'source_runtime_identity' => 'nexiam-custody-synthetic-test',
            'source_root_identity' => json_decode($manifest['contents'], true, 32, JSON_THROW_ON_ERROR)['root_identity'],
            'source_manifest_sha256' => hash('sha256', $manifest['contents']),
            'target_runtime_identity' => 'nexiam-custody-recovery-target',
            'target_root_identity' => $targetRootIdentity,
            'operator_identity' => 'recovery-operator:test',
            'approver_identity' => 'recovery-approver:test',
            'approval_reference' => 'recovery-approval:test:one-time',
            'quiescence_reference' => 'recovery-quiescence:test:one-time',
            'authorization_expires_at' => now()->addHour()->toIso8601String(),
            'expected_state_version' => 1,
        ],
    ]);
}

function bindSyntheticCustodyRecovery(array $manifest, int $expectedVersion = 1, string $operationId = 'custody-recovery-test-1'): string
{
    return app(PreservationCustodyLedger::class)->bindRecovery(
        $manifest['contents'],
        $expectedVersion,
        $operationId,
        'recovery-operator:test',
        'recovery-approver:test',
        'recovery-approval:test:one-time',
        'recovery-quiescence:test:one-time',
    );
}

function stageSyntheticManagedAsset(): mixed
{
    return app(ManagedAssetStore::class)->stage(
        'applicant_evidence',
        'synthetic-owner:test',
        (string) Str::uuid(),
        UploadedFile::fake()->image('synthetic.png', 240, 200),
    );
}

test('exact synthetic custody changes the orphan blocker into successful managed staging and charges once', function (): void {
    $manifest = syntheticCustodyManifest();
    expect(app(ManagedAssetStore::class)->reconcile()['state'])->toBe('partial');
    expect(fn () => stageSyntheticManagedAsset())->toThrow(ManagedAssetCapacityException::class);

    $registered = registerSyntheticCustody($manifest);
    expect($registered['state'])->toBe('registered')
        ->and($registered['entry_count'])->toBe(2)
        ->and($registered['observed_bytes'])->toBe(29)
        ->and($registered['receipt_is_historical'])->toBeFalse();

    $replayed = registerSyntheticCustody($manifest);
    expect($replayed['state'])->toBe('replay')
        ->and($replayed['receipt_id'])->toBe($registered['receipt_id'])
        ->and(DB::table('storage_preservation_custody_entries')->count())->toBe(2)
        ->and(DB::table('storage_preservation_custody_audits')->count())->toBe(1)
        ->and(DB::table('storage_preservation_custody_operations')
            ->where('operation_hash', hash('sha256', 'custody-registration-test-1'))
            ->value('manifest_contents'))->toBe($manifest['contents'])
        ->and(DB::table('managed_asset_revisions')->whereIn('object_path', array_column($manifest['entries'], 'locator'))->count())->toBe(0);

    expect(app(ManagedAssetStore::class)->reconcile()['state'])->toBe('complete');
    $beforeStage = app(ManagedAssetStore::class)->capacitySummary();
    expect($beforeStage['committed_bytes'])->toBe(29)
        ->and($beforeStage['preservation_custody_bytes'])->toBe(29)
        ->and($beforeStage['registrar_office_committed_bytes'])->toBe(0);

    $asset = stageSyntheticManagedAsset();
    expect(DB::table('managed_asset_revisions')->where('revision_id', $asset->revisionId)->value('lifecycle_state'))->toBe('available')
        ->and(DB::table('managed_asset_allocations')->whereIn('object_path', array_column($manifest['entries'], 'locator'))->count())->toBe(0)
        ->and(DB::table('managed_asset_revisions')->whereIn('object_path', array_column($manifest['entries'], 'locator'))->count())->toBe(0);
});

test('changed custody mtime blocks fresh growth without releasing its charge', function (): void {
    $manifest = syntheticCustodyManifest();
    registerSyntheticCustody($manifest);
    expect(app(ManagedAssetStore::class)->reconcile()['state'])->toBe('complete');

    $path = Storage::disk('local')->path('custody-test-root/'.$manifest['entries'][0]['locator']);
    touch($path, $manifest['entries'][0]['mtime'] + 10);
    expect(fn () => stageSyntheticManagedAsset())->toThrow(ManagedAssetCapacityException::class)
        ->and(DB::table('managed_storage_capacity_measurements')->value('inventory_state'))->toBe('partial')
        ->and(app(PreservationCustodyLedger::class)->chargedBytes())->toBe(29);
});

test('missing custody bytes block fresh growth without releasing their charge', function (): void {
    $manifest = syntheticCustodyManifest();
    registerSyntheticCustody($manifest);
    expect(app(ManagedAssetStore::class)->reconcile()['state'])->toBe('complete');

    Storage::disk('local')->delete('custody-test-root/'.$manifest['entries'][0]['locator']);
    expect(fn () => stageSyntheticManagedAsset())->toThrow(ManagedAssetCapacityException::class)
        ->and(DB::table('managed_storage_capacity_measurements')->value('inventory_state'))->toBe('partial')
        ->and(app(PreservationCustodyLedger::class)->chargedBytes())->toBe(29);
});

test('audited rollback blocks custody, retains its charge, and historical replay cannot reactivate it', function (): void {
    $manifest = syntheticCustodyManifest();
    $registered = registerSyntheticCustody($manifest);
    expect(app(ManagedAssetStore::class)->reconcile()['state'])->toBe('complete');
    expect(fn () => app(PreservationCustodyLedger::class)->rollbackRegistration(
        $registered['manifest_sha256'],
        1,
        'custody-rollback-with-registration-approval',
        'operator:test',
        'approver:test',
        'approval:test:one-time',
        'quiescence:test:one-time',
    ))->toThrow(ManagedAssetConflictException::class);

    $rollbackReceipt = app(PreservationCustodyLedger::class)->rollbackRegistration(
        $registered['manifest_sha256'],
        1,
        'custody-rollback-test-1',
        'rollback-operator:test',
        'rollback-approver:test',
        'rollback-approval:test:one-time',
        'rollback-quiescence:test:one-time',
    );
    config(['document_storage.custody.rollback_expected_state_version' => 2]);
    expect(fn () => app(PreservationCustodyLedger::class)->rollbackRegistration(
        $registered['manifest_sha256'],
        2,
        'custody-rollback-test-1',
        'rollback-operator:test',
        'rollback-approver:test',
        'rollback-approval:test:one-time',
        'rollback-quiescence:test:one-time',
    ))->toThrow(ManagedAssetConflictException::class);
    $historicalReplay = registerSyntheticCustody($manifest);
    expect($historicalReplay['state'])->toBe('replay')
        ->and($historicalReplay['current_state'])->toBe('blocked')
        ->and($historicalReplay['receipt_is_historical'])->toBeTrue()
        ->and(DB::table('storage_preservation_custody_audits')->where('id', $rollbackReceipt)->exists())->toBeTrue()
        ->and(app(PreservationCustodyLedger::class)->chargedBytes())->toBe(29)
        ->and(fn () => stageSyntheticManagedAsset())->toThrow(ManagedAssetCapacityException::class);
});

test('new unexplained objects remain unknown after custody reconciliation', function (): void {
    $manifest = syntheticCustodyManifest();
    registerSyntheticCustody($manifest);
    expect(app(ManagedAssetStore::class)->reconcile()['state'])->toBe('complete');

    $unknown = 'objects/'.Str::uuid().'/'.Str::uuid().'.bin';
    Storage::disk('local')->put('custody-test-root/'.$unknown, 'new synthetic unknown');
    $reconciliation = app(ManagedAssetStore::class)->reconcile();

    expect($reconciliation['state'])->toBe('partial')
        ->and($reconciliation['unknown_files'])->toBe(1)
        ->and(fn () => stageSyntheticManagedAsset())->toThrow(ManagedAssetCapacityException::class)
        ->and(app(PreservationCustodyLedger::class)->chargedBytes())->toBe(29);
});

test('registration refuses a competing managed reservation on a manifest locator', function (): void {
    $manifest = syntheticCustodyManifest();
    $entry = $manifest['entries'][0];
    $now = now();
    DB::table('managed_asset_capacity_reservations')->insert([
        'id' => (string) Str::uuid(),
        'operation_id' => null,
        'revision_id' => null,
        'source_revision_id' => null,
        'family' => 'applicant_evidence',
        'office_key' => 'registrar',
        'owner_key' => 'synthetic-owner:conflict',
        'reservation_kind' => 'original',
        'generation' => 1,
        'reservation_state' => 'writing',
        'reserved_bytes' => $entry['byte_size'],
        'observed_bytes' => 0,
        'object_path' => $entry['locator'],
        'work_path' => null,
        'expires_at' => $now->copy()->addMinute(),
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    expect(fn () => registerSyntheticCustody($manifest))->toThrow(ManagedAssetConflictException::class)
        ->and(DB::table('storage_preservation_custody_entries')->count())->toBe(0)
        ->and(DB::table('storage_preservation_custody_audits')->count())->toBe(0)
        ->and(app(ManagedAssetStore::class)->reconcile()['state'])->toBe('partial');
});

test('manifest root mismatches and stale approval metadata are refused', function (): void {
    $manifest = syntheticCustodyManifest();
    $document = json_decode($manifest['contents'], true, 32, JSON_THROW_ON_ERROR);
    $document['root_identity'] = 'private-local:foreign/root:1:2';
    $foreign = json_encode($document, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    config(['document_storage.custody.approved_manifest_sha256' => hash('sha256', $foreign)]);

    expect(fn () => app(PreservationCustodyLedger::class)->register(
        $foreign,
        'foreign-root-operation',
        'operator:test',
        'approver:test',
        'approval:test:one-time',
        'quiescence:test:one-time',
    ))->toThrow(ManagedAssetConflictException::class);
});

test('custody bytes deny ordinary reads, processing and destruction even with a conflicting managed row', function (): void {
    $manifest = syntheticCustodyManifest();
    registerSyntheticCustody($manifest);
    $entry = $manifest['entries'][0];
    [$assetId, $revisionFile] = explode('/', substr($entry['locator'], strlen('objects/')));
    $revisionId = substr($revisionFile, 0, -4);
    $now = now();
    DB::table('managed_asset_revisions')->insert([
        'asset_id' => $assetId,
        'revision_id' => $revisionId,
        'family' => 'applicant_evidence',
        'office_key' => 'registrar',
        'owner_key' => 'synthetic-owner:conflict',
        'revision_number' => 1,
        'parent_revision_id' => null,
        'source_page' => null,
        'derivation_key' => null,
        'object_path' => $entry['locator'],
        'lifecycle_state' => 'available',
        'mime_type' => 'image/png',
        'byte_size' => $entry['byte_size'],
        'payload_sha256' => str_repeat('a', 64),
        'sha256' => str_repeat('a', 64),
        'processor' => 'synthetic-test',
        'scan_signature' => 'synthetic-test',
        'failure_code' => null,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $store = app(ManagedAssetStore::class);
    expect(fn () => $store->openReadLease($assetId, $revisionId))->toThrow(ManagedAssetConflictException::class)
        ->and(fn () => $store->createSafeDerivatives($assetId, $revisionId, 'synthetic-owner:conflict'))->toThrow(ManagedAssetConflictException::class)
        ->and(fn () => $store->claimDestruction($assetId, $revisionId, 'synthetic-owner:conflict', (string) Str::uuid()))->toThrow(ManagedAssetConflictException::class)
        ->and(fn () => $store->addReference($assetId, $revisionId, 'synthetic-owner:conflict', 'applicant:synthetic', 'evidence', 'attempt:1'))
        ->toThrow(ManagedAssetConflictException::class)
        ->and(app(PreservationCustodyLedger::class)->chargedBytes())->toBe(29)
        ->and(DB::table('storage_preservation_custody_entries')->where('object_locator', $entry['locator'])->exists())->toBeTrue()
        ->and(DB::table('managed_asset_references')->where('revision_id', $revisionId)->count())->toBe(0);
});

test('application quota includes custody while registrar quota and normal reservation accounting do not', function (): void {
    $manifest = syntheticCustodyManifest();
    registerSyntheticCustody($manifest);
    expect(app(ManagedAssetStore::class)->reconcile()['state'])->toBe('complete');
    config(['document_storage.application_ceiling_bytes' => 29]);

    expect(fn () => stageSyntheticManagedAsset())->toThrow(ManagedAssetCapacityException::class)
        ->and(app(ManagedAssetStore::class)->capacitySummary()['committed_bytes'])->toBe(29)
        ->and(app(ManagedAssetStore::class)->capacitySummary()['registrar_office_committed_bytes'])->toBe(0);
});
test('changed manifest replay and expired registration approval are refused without writes', function (): void {
    $manifest = syntheticCustodyManifest();
    registerSyntheticCustody($manifest);
    $changed = json_decode($manifest['contents'], true, 32, JSON_THROW_ON_ERROR);
    $changed['manifest_id'] = 'changed-synthetic-manifest';
    $changedContents = json_encode($changed, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    config(['document_storage.custody.approved_manifest_sha256' => hash('sha256', $changedContents)]);

    expect(fn () => app(PreservationCustodyLedger::class)->register(
        $changedContents,
        'custody-registration-test-1',
        'operator:test',
        'approver:test',
        'approval:test:one-time',
        'quiescence:test:one-time',
    ))->toThrow(ManagedAssetConflictException::class);

    $fresh = syntheticCustodyManifest();
    config(['document_storage.custody.authorization_expires_at' => now()->subMinute()->toIso8601String()]);
    expect(fn () => registerSyntheticCustody($fresh, 'expired-registration'))->toThrow(ManagedAssetConflictException::class)
        ->and(DB::table('storage_preservation_custody_entries')->count())->toBe(2);
});

test('symlinked custody locators are refused without partial registration', function (): void {
    $manifest = syntheticCustodyManifest();
    $entry = $manifest['entries'][0];
    Storage::disk('local')->delete('custody-test-root/'.$entry['locator']);
    Storage::disk('local')->put('custody-test-root/synthetic-symlink-target', 'target remains synthetic');
    $target = Storage::disk('local')->path('custody-test-root/synthetic-symlink-target');
    $link = Storage::disk('local')->path('custody-test-root/'.$entry['locator']);
    expect(symlink($target, $link))->toBeTrue();

    expect(fn () => registerSyntheticCustody($manifest))->toThrow(ManagedAssetUnavailableException::class)
        ->and(DB::table('storage_preservation_custody_entries')->count())->toBe(0)
        ->and(DB::table('storage_preservation_custody_operations')->count())->toBe(0)
        ->and(DB::table('storage_preservation_custody_audits')->count())->toBe(0);
});

test('audit failure rolls back the entire custody registration', function (): void {
    $manifest = syntheticCustodyManifest();
    DB::unprepared("CREATE TRIGGER fail_custody_audit BEFORE INSERT ON storage_preservation_custody_audits BEGIN SELECT RAISE(ABORT, 'forced custody audit failure'); END");

    expect(fn () => registerSyntheticCustody($manifest))->toThrow(QueryException::class)
        ->and(DB::table('storage_preservation_custody_operations')->count())->toBe(0)
        ->and(DB::table('storage_preservation_custody_entries')->count())->toBe(0)
        ->and(DB::table('storage_preservation_custody_audits')->count())->toBe(0);
});

test('custody schema absence blocks growth with a typed storage refusal', function (): void {
    Schema::dropIfExists('storage_preservation_custody_audits');
    Schema::dropIfExists('storage_preservation_custody_entries');
    Schema::dropIfExists('storage_preservation_custody_operations');

    expect(fn () => stageSyntheticManagedAsset())->toThrow(ManagedAssetCapacityException::class);
});

test('a UUID collision on a different locator remains a distinct application charge', function (): void {
    $manifest = syntheticCustodyManifest();
    registerSyntheticCustody($manifest);
    $firstEntry = $manifest['entries'][0];
    [$assetId] = explode('/', substr($firstEntry['locator'], strlen('objects/')));
    $revisionId = (string) Str::uuid();
    $locator = "objects/{$assetId}/{$revisionId}.bin";
    Storage::disk('local')->put('custody-test-root/'.$locator, str_repeat('Z', 7));
    $now = now();
    DB::table('managed_asset_revisions')->insert([
        'asset_id' => $assetId,
        'revision_id' => $revisionId,
        'family' => 'applicant_evidence',
        'office_key' => 'registrar',
        'owner_key' => 'synthetic-owner:distinct-object',
        'revision_number' => 1,
        'parent_revision_id' => null,
        'source_page' => null,
        'derivation_key' => null,
        'object_path' => $locator,
        'lifecycle_state' => 'available',
        'mime_type' => 'application/octet-stream',
        'byte_size' => 7,
        'payload_sha256' => str_repeat('b', 64),
        'sha256' => str_repeat('b', 64),
        'processor' => 'synthetic-test',
        'scan_signature' => 'synthetic-test',
        'failure_code' => null,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    DB::table('managed_asset_allocations')->insert([
        'id' => (string) Str::uuid(),
        'revision_id' => $revisionId,
        'sweep_ordinal' => 100,
        'family' => 'applicant_evidence',
        'office_key' => 'registrar',
        'owner_key' => 'synthetic-owner:distinct-object',
        'allocation_kind' => 'original',
        'object_path' => $locator,
        'charged_bytes' => 7,
        'allocation_state' => 'present',
        'reclaimed_at' => null,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $summary = app(ManagedAssetStore::class)->capacitySummary();
    expect($summary['inventory_state'])->toBe('partial')
        ->and($summary['committed_bytes'])->toBe(36)
        ->and($summary['preservation_custody_bytes'])->toBe(29);
});
test('derivative reservation reconciliation blocks custody children before recovery', function (): void {
    $manifest = syntheticCustodyManifest();
    registerSyntheticCustody($manifest);
    $entry = $manifest['entries'][0];
    [$custodyAssetId, $custodyFile] = explode('/', substr($entry['locator'], strlen('objects/')));
    $custodyRevisionId = substr($custodyFile, 0, -4);
    $sourceAssetId = (string) Str::uuid();
    $sourceRevisionId = (string) Str::uuid();
    $operationId = (string) Str::uuid();
    $operationHash = hash('sha256', 'synthetic-derivative-operation');
    $reservationId = (string) Str::uuid();
    $now = now();
    $revisionRows = [
        [
            'asset_id' => $sourceAssetId,
            'revision_id' => $sourceRevisionId,
            'parent_revision_id' => null,
            'object_path' => 'objects/'.$sourceAssetId.'/'.$sourceRevisionId.'.bin',
            'source_page' => null,
            'derivation_key' => null,
        ],
        [
            'asset_id' => $custodyAssetId,
            'revision_id' => $custodyRevisionId,
            'parent_revision_id' => $sourceRevisionId,
            'object_path' => $entry['locator'],
            'source_page' => 1,
            'derivation_key' => $operationHash,
        ],
    ];
    foreach ($revisionRows as $row) {
        DB::table('managed_asset_revisions')->insert($row + [
            'family' => 'applicant_evidence',
            'office_key' => 'registrar',
            'owner_key' => 'synthetic-owner:derivative-conflict',
            'revision_number' => 1,
            'lifecycle_state' => 'writing',
            'mime_type' => null,
            'byte_size' => 29,
            'payload_sha256' => str_repeat('c', 64),
            'sha256' => null,
            'processor' => null,
            'scan_signature' => null,
            'failure_code' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
    DB::table('managed_asset_operation_receipts')->insert([
        'id' => $operationId,
        'operation_kind' => 'derivative',
        'family' => 'applicant_evidence',
        'owner_key' => 'synthetic-owner:derivative-conflict',
        'operation_hash' => $operationHash,
        'payload_sha256' => str_repeat('d', 64),
        'receipt_state' => 'failed',
        'revision_id' => $custodyRevisionId,
        'source_revision_id' => $sourceRevisionId,
        'failure_code' => 'synthetic_failure',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    DB::table('managed_asset_capacity_reservations')->insert([
        'id' => $reservationId,
        'operation_id' => $operationId,
        'revision_id' => $custodyRevisionId,
        'source_revision_id' => $sourceRevisionId,
        'family' => 'applicant_evidence',
        'office_key' => 'registrar',
        'owner_key' => 'synthetic-owner:derivative-conflict',
        'reservation_kind' => 'derivative',
        'generation' => 1,
        'reservation_state' => 'uncertain',
        'reserved_bytes' => 100,
        'observed_bytes' => 0,
        'object_path' => null,
        'work_path' => 'work/'.$reservationId,
        'expires_at' => $now->copy()->subMinute(),
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $result = app(ManagedAssetStore::class)->reconcile();
    expect($result['state'])->toBe('partial')
        ->and(DB::table('managed_asset_capacity_reservations')->where('id', $reservationId)->value('reservation_state'))->toBe('uncertain')
        ->and(DB::table('managed_asset_allocations')->count())->toBe(0)
        ->and(DB::table('storage_preservation_custody_entries')->where('object_locator', $entry['locator'])->exists())->toBeTrue();
});

test('explicit recovery binds restored metadata to one authorized target and preserves source provenance', function (): void {
    $manifest = syntheticCustodyManifest();
    prepareSyntheticCustodyRecovery($manifest);
    $receipt = bindSyntheticCustodyRecovery($manifest);

    $binding = DB::table('storage_preservation_custody_recovery_bindings')->sole();
    $operation = DB::table('storage_preservation_custody_operations')->where('operation_kind', 'recover')->sole();
    $audit = DB::table('storage_preservation_custody_audits')->where('event_kind', 'recovery_bound')->sole();
    expect($binding->source_runtime_identity)->toBe('nexiam-custody-synthetic-test')
        ->and($binding->source_root_identity)->toBe(json_decode($manifest['contents'], true, 32, JSON_THROW_ON_ERROR)['root_identity'])
        ->and($binding->target_runtime_identity)->toBe('nexiam-custody-recovery-target')
        ->and($binding->target_root_identity)->toBe(app(ManagedAssetLocalFilesystem::class)->rootIdentity())
        ->and($operation->manifest_contents)->toBe($manifest['contents'])
        ->and($audit->id)->toBe($receipt)
        ->and(json_decode($audit->receipt_data, true, 32, JSON_THROW_ON_ERROR)['content_integrity_verified'])->toBeFalse()
        ->and(app(PreservationCustodyLedger::class)->currentCustodyIsValid())->toBeTrue()
        ->and(app(ManagedAssetStore::class)->capacitySummary()['preservation_custody_bytes'])->toBe(29);
});

test('custody CLI exposes the target-bound recovery operation', function (): void {
    $manifest = syntheticCustodyManifest();
    prepareSyntheticCustodyRecovery($manifest);
    Storage::disk('local')->put('custody-recovery-target/custody-manifest.json', $manifest['contents']);

    $exitCode = Artisan::call('storage:custody-register', [
        'manifest' => Storage::disk('local')->path('custody-recovery-target/custody-manifest.json'),
        '--recover' => true,
        '--execute' => true,
        '--operation' => 'custody-cli-recovery-test-1',
        '--operator' => 'recovery-operator:test',
        '--approver' => 'recovery-approver:test',
        '--approval' => 'recovery-approval:test:one-time',
        '--quiescence' => 'recovery-quiescence:test:one-time',
        '--expected-state-version' => '1',
    ]);
    $result = json_decode(Artisan::output(), true, 8, JSON_THROW_ON_ERROR);

    expect($exitCode)->toBe(0)
        ->and($result['state'])->toBe('recovery_bound')
        ->and($result['file_bytes_copied_or_read'])->toBeFalse()
        ->and($result['content_integrity_verified'])->toBeFalse();
});

test('recovery refuses wrong source or target identities without writing a binding', function (): void {
    $manifest = syntheticCustodyManifest();
    prepareSyntheticCustodyRecovery($manifest);
    config(['document_storage.custody.recovery.source_runtime_identity' => 'foreign-source']);
    expect(fn () => bindSyntheticCustodyRecovery($manifest))->toThrow(ManagedAssetConflictException::class);

    config([
        'document_storage.custody.recovery.source_runtime_identity' => 'nexiam-custody-synthetic-test',
        'document_storage.custody.recovery.source_root_identity' => 'foreign-source-root',
    ]);
    expect(fn () => bindSyntheticCustodyRecovery($manifest))->toThrow(ManagedAssetConflictException::class);
    config([
        'document_storage.custody.recovery.source_root_identity' => json_decode($manifest['contents'], true, 32, JSON_THROW_ON_ERROR)['root_identity'],
        'document_storage.custody.recovery.target_runtime_identity' => 'foreign-target',
    ]);
    expect(fn () => bindSyntheticCustodyRecovery($manifest))->toThrow(ManagedAssetConflictException::class);
    config([
        'document_storage.custody.recovery.target_runtime_identity' => 'nexiam-custody-recovery-target',
        'document_storage.custody.recovery.target_root_identity' => 'wrong-target-root',
    ]);
    expect(fn () => bindSyntheticCustodyRecovery($manifest))->toThrow(ManagedAssetConflictException::class)
        ->and(DB::table('storage_preservation_custody_recovery_bindings')->count())->toBe(0)
        ->and(DB::table('storage_preservation_custody_audits')->where('event_kind', 'recovery_bound')->count())->toBe(0);
});

test('recovery exact replay returns its immutable receipt while changed or stale request payloads conflict', function (): void {
    $manifest = syntheticCustodyManifest();
    prepareSyntheticCustodyRecovery($manifest);
    $receipt = bindSyntheticCustodyRecovery($manifest);
    expect(bindSyntheticCustodyRecovery($manifest))->toBe($receipt)
        ->and(DB::table('storage_preservation_custody_recovery_bindings')->count())->toBe(1)
        ->and(DB::table('storage_preservation_custody_audits')->where('event_kind', 'recovery_bound')->count())->toBe(1);

    config(['document_storage.custody.recovery.expected_state_version' => 2]);
    expect(fn () => bindSyntheticCustodyRecovery($manifest, 2))->toThrow(ManagedAssetConflictException::class)
        ->and(DB::table('storage_preservation_custody_recovery_bindings')->count())->toBe(1);
});

test('recovery replay refuses a source custody rollback without reporting current success', function (): void {
    $manifest = syntheticCustodyManifest();
    prepareSyntheticCustodyRecovery($manifest);
    bindSyntheticCustodyRecovery($manifest);
    $targetRoot = config('document_storage.root');
    $targetRuntime = config('document_storage.custody.runtime_identity');

    config([
        'document_storage.root' => 'custody-test-root',
        'document_storage.custody.runtime_identity' => 'nexiam-custody-synthetic-test',
    ]);
    app(PreservationCustodyLedger::class)->rollbackRegistration(
        hash('sha256', $manifest['contents']),
        1,
        'source-rollback-after-recovery',
        'rollback-operator:test',
        'rollback-approver:test',
        'rollback-approval:test:one-time',
        'rollback-quiescence:test:one-time',
    );
    config([
        'document_storage.root' => $targetRoot,
        'document_storage.custody.runtime_identity' => $targetRuntime,
    ]);

    expect(fn () => bindSyntheticCustodyRecovery($manifest))->toThrow(ManagedAssetConflictException::class)
        ->and(app(PreservationCustodyLedger::class)->currentCustodyIsValid())->toBeFalse()
        ->and(app(PreservationCustodyLedger::class)->chargedBytes())->toBe(29)
        ->and(DB::table('storage_preservation_custody_audits')->where('event_kind', 'recovery_bound')->count())->toBe(1);
});

test('recovery replay refuses changed target files without reporting current success', function (): void {
    $manifest = syntheticCustodyManifest();
    prepareSyntheticCustodyRecovery($manifest);
    bindSyntheticCustodyRecovery($manifest);
    $entry = $manifest['entries'][0];
    touch(Storage::disk('local')->path('custody-recovery-target/'.$entry['locator']), $entry['mtime'] + 10);

    expect(fn () => bindSyntheticCustodyRecovery($manifest))->toThrow(ManagedAssetConflictException::class)
        ->and(app(PreservationCustodyLedger::class)->currentCustodyIsValid())->toBeFalse()
        ->and(app(PreservationCustodyLedger::class)->chargedBytes())->toBe(29)
        ->and(DB::table('storage_preservation_custody_recovery_bindings')->count())->toBe(1)
        ->and(DB::table('storage_preservation_custody_audits')->where('event_kind', 'recovery_bound')->count())->toBe(1);
});

test('recovery refuses a changed source manifest and missing or drifted restored files', function (): void {
    $manifest = syntheticCustodyManifest();
    prepareSyntheticCustodyRecovery($manifest);
    $changedManifest = $manifest;
    $changedManifest['contents'] .= ' ';
    expect(fn () => bindSyntheticCustodyRecovery($changedManifest))->toThrow(ManagedAssetConflictException::class);

    $firstEntry = $manifest['entries'][0];
    Storage::disk('local')->delete('custody-recovery-target/'.$firstEntry['locator']);
    expect(fn () => bindSyntheticCustodyRecovery($manifest))->toThrow(ManagedAssetUnavailableException::class);

    Storage::disk('local')->put('custody-recovery-target/'.$firstEntry['locator'], str_repeat('X', $firstEntry['byte_size']));
    touch(
        Storage::disk('local')->path('custody-recovery-target/'.$firstEntry['locator']),
        $firstEntry['mtime'] + 5,
    );
    expect(fn () => bindSyntheticCustodyRecovery($manifest))->toThrow(ManagedAssetConflictException::class)
        ->and(DB::table('storage_preservation_custody_recovery_bindings')->count())->toBe(0);
});

test('recovery audit failure rolls back operation and binding rows', function (): void {
    $manifest = syntheticCustodyManifest();
    prepareSyntheticCustodyRecovery($manifest);
    DB::unprepared("CREATE TRIGGER fail_custody_recovery_audit BEFORE INSERT ON storage_preservation_custody_audits WHEN NEW.event_kind = 'recovery_bound' BEGIN SELECT RAISE(ABORT, 'forced recovery audit failure'); END");

    expect(fn () => bindSyntheticCustodyRecovery($manifest))->toThrow(QueryException::class)
        ->and(DB::table('storage_preservation_custody_operations')->where('operation_kind', 'recover')->count())->toBe(0)
        ->and(DB::table('storage_preservation_custody_recovery_bindings')->count())->toBe(0);
});

test('recovery schema absence refuses binding and drifted target roots block fresh growth', function (): void {
    $manifest = syntheticCustodyManifest();
    prepareSyntheticCustodyRecovery($manifest);
    Schema::dropIfExists('storage_preservation_custody_recovery_bindings');
    expect(fn () => bindSyntheticCustodyRecovery($manifest))->toThrow(ManagedAssetUnavailableException::class);

    Schema::create('storage_preservation_custody_recovery_bindings', function (Blueprint $table): void {
        $table->uuid('id')->primary();
        $table->string('source_runtime_identity', 120);
        $table->string('source_root_identity', 500);
        $table->string('target_runtime_identity', 120);
        $table->string('target_root_identity', 500);
        $table->char('manifest_sha256', 64);
        $table->char('binding_identity_sha256', 64)->unique('custody_recovery_binding_identity_unique');
        $table->unsignedInteger('expected_state_version');
        $table->uuid('operation_id');
        $table->uuid('audit_receipt_id');
        $table->timestamps();
        $table->foreign('operation_id')->references('id')->on('storage_preservation_custody_operations')->restrictOnDelete();
        $table->foreign('audit_receipt_id')->references('id')->on('storage_preservation_custody_audits')->restrictOnDelete();
    });
    bindSyntheticCustodyRecovery($manifest);
    config(['document_storage.root' => 'custody-recovery-drifted-target']);
    expect(app(PreservationCustodyLedger::class)->currentCustodyIsValid())->toBeFalse()
        ->and(fn () => stageSyntheticManagedAsset())->toThrow(ManagedAssetCapacityException::class);
});

test('recovery refuses a managed reservation collision at a restored locator', function (): void {
    $manifest = syntheticCustodyManifest();
    prepareSyntheticCustodyRecovery($manifest);
    $entry = $manifest['entries'][0];
    $now = now();
    DB::table('managed_asset_capacity_reservations')->insert([
        'id' => (string) Str::uuid(),
        'operation_id' => null,
        'revision_id' => null,
        'source_revision_id' => null,
        'family' => 'applicant_evidence',
        'office_key' => 'registrar',
        'owner_key' => 'synthetic-owner:recovery-conflict',
        'reservation_kind' => 'original',
        'generation' => 1,
        'reservation_state' => 'uncertain',
        'reserved_bytes' => $entry['byte_size'],
        'observed_bytes' => 0,
        'object_path' => $entry['locator'],
        'work_path' => null,
        'expires_at' => $now->copy()->addMinute(),
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    expect(fn () => bindSyntheticCustodyRecovery($manifest))->toThrow(ManagedAssetConflictException::class)
        ->and(DB::table('storage_preservation_custody_recovery_bindings')->count())->toBe(0);
});
test('production custody registration refuses without dedicated live approval and on the wrong database', function (): void {
    $manifest = syntheticCustodyManifest();
    $manifestSha256 = hash('sha256', $manifest['contents']);
    $filesystem = app(ManagedAssetLocalFilesystem::class);
    app()->detectEnvironment(fn (): string => 'production');
    config([
        'document_storage.custody.production_registration.enabled' => false,
        'document_storage.custody.production_registration.connection' => 'pgsql',
        'document_storage.custody.production_registration.database' => 'document_submission_demo',
        'document_storage.custody.production_registration.runtime_identity' => 'nexiam-custody-synthetic-test',
        'document_storage.custody.production_registration.root_identity' => $filesystem->rootIdentity(),
        'document_storage.custody.production_registration.manifest_sha256' => $manifestSha256,
        'document_storage.custody.production_registration.operation_id' => 'production-custody-one-time',
        'document_storage.custody.production_registration.operator_identity' => 'live-operator',
        'document_storage.custody.production_registration.approver_identity' => 'live-approver',
        'document_storage.custody.production_registration.approval_reference' => 'live-approval',
        'document_storage.custody.production_registration.quiescence_reference' => 'live-quiescence',
        'document_storage.custody.production_registration.authorization_expires_at' => now()->addHour()->toIso8601String(),
    ]);

    $register = fn () => app(PreservationCustodyLedger::class)->register(
        $manifest['contents'],
        'production-custody-one-time',
        'live-operator',
        'live-approver',
        'live-approval',
        'live-quiescence',
    );
    expect($register)->toThrow(ManagedAssetConflictException::class);

    config([
        'document_storage.custody.production_registration.enabled' => true,
        'document_storage.custody.runtime_identity' => 'nexiam-custody-synthetic-test',
        'document_storage.custody.approved_manifest_sha256' => $manifestSha256,
    ]);
    $trustedPins = config('document_storage.custody.production_registration');
    foreach ([
        'enabled' => false,
        'connection' => 'sqlite',
        'database' => 'wrong_database',
        'runtime_identity' => 'wrong_runtime',
        'root_identity' => 'wrong_root',
        'manifest_sha256' => hash('sha256', 'wrong_manifest'),
        'operation_id' => 'wrong_operation',
        'operator_identity' => 'wrong_operator',
        'approver_identity' => 'wrong_approver',
        'approval_reference' => 'wrong_approval',
        'quiescence_reference' => 'wrong_quiescence',
        'authorization_expires_at' => now()->subMinute()->toIso8601String(),
    ] as $pin => $value) {
        config(['document_storage.custody.production_registration' => $trustedPins]);
        config(["document_storage.custody.production_registration.{$pin}" => $value]);
        expect($register)->toThrow(ManagedAssetConflictException::class)
            ->and(DB::connection('sqlite')->table('storage_preservation_custody_operations')->count())->toBe(0);
    }

    config(['document_storage.custody.production_registration' => $trustedPins]);
    expect($register)->toThrow(ManagedAssetConflictException::class)
        ->and(DB::connection('sqlite')->table('storage_preservation_custody_operations')->count())->toBe(0);
});
test('production custody preview rollback and recovery remain refused in the service and CLI', function (): void {
    app()->detectEnvironment(fn (): string => 'production');
    $ledger = app(PreservationCustodyLedger::class);

    expect(fn () => $ledger->preview('', '', '', '', '', ''))->toThrow(ManagedAssetConflictException::class)
        ->and(fn () => $ledger->rollbackRegistration('', 1, '', '', '', '', ''))->toThrow(ManagedAssetConflictException::class)
        ->and(fn () => $ledger->bindRecovery('', 1, '', '', '', '', ''))->toThrow(ManagedAssetConflictException::class);

    foreach ([
        ['--execute' => false],
        ['--execute' => true, '--rollback' => true],
        ['--execute' => true, '--recover' => true],
    ] as $options) {
        expect(Artisan::call('storage:custody-register', [
            'manifest' => '/missing-custody-manifest.json',
            ...$options,
        ]))->toBe(1);
    }

    expect(DB::connection('sqlite')->table('storage_preservation_custody_operations')->count())->toBe(0);
});
