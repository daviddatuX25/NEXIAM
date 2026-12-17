<?php

declare(strict_types=1);

use App\Support\Media\ManagedAssetCapacityException;
use App\Support\Media\ManagedAssetConflictException;
use App\Support\Media\ManagedAssetLocalFilesystem;
use App\Support\Media\ManagedAssetProcessingException;
use App\Support\Media\ManagedAssetStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function (): void {
    Storage::fake('local');

    config([
        'document_storage.enabled' => true,
        'document_storage.synthetic_development_enabled' => true,
        'document_storage.disk' => 'local',
        'document_storage.root' => 'document-submission-tests',
        'document_storage.max_file_bytes' => 5 * 1024 * 1024,
        'document_storage.max_pdf_pages' => 10,
        'document_storage.max_derivative_page_bytes' => 8 * 1024 * 1024,
        'document_storage.max_derivative_total_bytes' => 8 * 1024 * 1024,
        'document_storage.physical_safety_reserve_bytes' => 0,
        'document_storage.application_ceiling_bytes' => 64 * 1024 * 1024,
        'document_storage.registrar_office_ceiling_bytes' => 64 * 1024 * 1024,
        'document_storage.capacity_measurement_max_age_seconds' => 3600,
    ]);
});

function managedStoragePng(string $name = 'document.png'): UploadedFile
{
    return UploadedFile::fake()->image($name, 200, 200);
}

test('managed upload replays exact receipts and serializes read reference hold and destruction claims', function (): void {
    $store = app(ManagedAssetStore::class);
    $file = managedStoragePng();
    $ownerKey = 'apply-draft:'.Str::uuid();
    $operationId = (string) Str::uuid();

    $asset = $store->stage('applicant_evidence', $ownerKey, $operationId, $file);
    $replay = $store->stage('applicant_evidence', $ownerKey, $operationId, $file);

    expect($asset->state)->toBe('available')
        ->and($replay->assetId)->toBe($asset->assetId)
        ->and($replay->revisionId)->toBe($asset->revisionId)
        ->and($asset->sha256)->toHaveLength(64)
        ->and(json_encode($asset))->not->toContain('object_path')
        ->and(json_encode($asset))->not->toContain($ownerKey);

    expect(fn () => $store->stage('applicant_evidence', $ownerKey, $operationId, UploadedFile::fake()->image('changed.png', 240, 200)))
        ->toThrow(ManagedAssetConflictException::class);

    $store->addReference($asset->assetId, $asset->revisionId, $ownerKey, 'admission-attempt:117', 'document_submission', 'item:4');
    $store->placeHold($asset->assetId, $asset->revisionId, $ownerKey, 'preserve-through-clearance', 'preservation');

    $lease = $store->openReadLease($asset->assetId, $asset->revisionId);
    $stream = $lease->stream();
    $hash = hash_init('sha256');
    $byteSize = 0;
    while (! feof($stream)) {
        $chunk = fread($stream, 65536);
        expect($chunk)->not->toBeFalse();
        if ($chunk === '') {
            break;
        }
        $byteSize += strlen($chunk);
        hash_update($hash, $chunk);
    }
    expect($byteSize)->toBe($asset->byteSize)
        ->and(hash_final($hash))->toBe($asset->sha256);

    expect(fn () => $store->claimDestruction($asset->assetId, $asset->revisionId, $ownerKey, (string) Str::uuid()))
        ->toThrow(ManagedAssetConflictException::class);
    $lease->close();

    expect(fn () => $store->claimDestruction($asset->assetId, $asset->revisionId, $ownerKey, (string) Str::uuid()))
        ->toThrow(ManagedAssetConflictException::class);

    $store->releaseHold($asset->assetId, $asset->revisionId, $ownerKey, 'preserve-through-clearance');
    expect(fn () => $store->claimDestruction($asset->assetId, $asset->revisionId, $ownerKey, (string) Str::uuid()))
        ->toThrow(ManagedAssetConflictException::class);

    $store->releaseReference($asset->assetId, $asset->revisionId, $ownerKey, 'admission-attempt:117', 'document_submission', 'item:4');
    $claimId = $store->claimDestruction($asset->assetId, $asset->revisionId, $ownerKey, (string) Str::uuid());
    expect(fn () => $store->openReadLease($asset->assetId, $asset->revisionId))
        ->toThrow(\App\Support\Media\ManagedAssetUnavailableException::class);

    $receipt = $store->completeDestruction($claimId);
    expect($receipt->state)->toBe('destroyed')
        ->and($receipt->reclaimedBytes)->toBe($asset->byteSize)
        ->and($store->capacitySummary()['committed_bytes'])->toBe(0);
});
test('safe page derivatives have separate allocations and block source destruction until reclaimed', function (): void {
    $store = app(ManagedAssetStore::class);
    $ownerKey = 'requirement-sample:'.Str::uuid();
    $source = $store->stage('catalog_reference_sample', $ownerKey, (string) Str::uuid(), managedStoragePng('sample.png'));
    $store->addReference($source->assetId, $source->revisionId, $ownerKey, 'requirement:9', 'sample_revision', 'sample:1');

    $previews = $store->createSafeDerivatives($source->assetId, $source->revisionId, $ownerKey);
    expect($previews)->toHaveCount(1)
        ->and($previews[0]->state)->toBe('available')
        ->and($previews[0]->mime)->toBe('image/png')
        ->and($previews[0]->sourcePage)->toBe(1)
        ->and($previews[0]->parentRevisionId)->toBe($source->revisionId)
        ->and(DB::table('managed_asset_allocations')->count())->toBe(2);

    $allocationCount = DB::table('managed_asset_allocations')->count();
    expect(fn () => $store->createSafeDerivatives($previews[0]->assetId, $previews[0]->revisionId, $ownerKey))
        ->toThrow(\App\Support\Media\ManagedAssetPolicyException::class);
    expect(DB::table('managed_asset_allocations')->count())->toBe($allocationCount);

    $store->releaseReference($source->assetId, $source->revisionId, $ownerKey, 'requirement:9', 'sample_revision', 'sample:1');
    expect(fn () => $store->claimDestruction($source->assetId, $source->revisionId, $ownerKey, (string) Str::uuid()))
        ->toThrow(ManagedAssetConflictException::class);

    $previewClaim = $store->claimDestruction($previews[0]->assetId, $previews[0]->revisionId, $ownerKey, (string) Str::uuid());
    expect($store->completeDestruction($previewClaim)->state)->toBe('destroyed');

    $sourceClaim = $store->claimDestruction($source->assetId, $source->revisionId, $ownerKey, (string) Str::uuid());
    expect($store->completeDestruction($sourceClaim)->state)->toBe('destroyed')
        ->and($store->capacitySummary()['committed_bytes'])->toBe(0);
});


test('unsupported content remains quarantined and exactly charged after required processing rejects it', function (): void {
    $store = app(ManagedAssetStore::class);
    $file = UploadedFile::fake()->createWithContent('not-a-document.html', '<script>unsafe</script>');
    $ownerKey = 'apply-draft:'.Str::uuid();
    $operationId = (string) Str::uuid();
    $expectedBytes = (int) filesize($file->getRealPath());

    expect(fn () => $store->stage('applicant_evidence', $ownerKey, $operationId, $file))
        ->toThrow(ManagedAssetProcessingException::class);

    $receipt = DB::table('managed_asset_operation_receipts')
        ->where('family', 'applicant_evidence')
        ->where('owner_key', $ownerKey)
        ->first();
    $revision = DB::table('managed_asset_revisions')->where('revision_id', $receipt->revision_id)->first();
    $allocation = DB::table('managed_asset_allocations')->where('revision_id', $revision->revision_id)->first();

    expect($receipt->receipt_state)->toBe('quarantined')
        ->and($revision->lifecycle_state)->toBe('quarantined')
        ->and((int) $allocation->charged_bytes)->toBe($expectedBytes)
        ->and($store->capacitySummary()['committed_bytes'])->toBe($expectedBytes);
});

test('application and Registrar office ceilings plus physical and stale measurement gates refuse growth', function (): void {
    config(['document_storage.application_ceiling_bytes' => 1]);

    $store = app(ManagedAssetStore::class);
    $ownerKey = 'apply-draft:'.Str::uuid();
    $operationId = (string) Str::uuid();
    $file = managedStoragePng();

    expect(fn () => $store->stage('applicant_evidence', $ownerKey, $operationId, $file))
        ->toThrow(ManagedAssetCapacityException::class);

    $receipt = DB::table('managed_asset_operation_receipts')
        ->where('family', 'applicant_evidence')
        ->where('owner_key', $ownerKey)
        ->first();

    expect($receipt->receipt_state)->toBe('failed')
        ->and($receipt->failure_code)->toBe('application_capacity_exceeded')
        ->and(DB::table('managed_asset_allocations')->count())->toBe(0)
        ->and(DB::table('managed_asset_capacity_reservations')->count())->toBe(0);
    config([
        'document_storage.application_ceiling_bytes' => 64 * 1024 * 1024,
        'document_storage.registrar_office_ceiling_bytes' => 1,
    ]);
    $officeOwnerKey = 'apply-draft:'.Str::uuid();
    expect(fn () => $store->stage('applicant_evidence', $officeOwnerKey, (string) Str::uuid(), managedStoragePng('office-limit.png')))
        ->toThrow(ManagedAssetCapacityException::class);
    $officeReceipt = DB::table('managed_asset_operation_receipts')
        ->where('family', 'applicant_evidence')
        ->where('owner_key', $officeOwnerKey)
        ->first();
    expect($officeReceipt->failure_code)->toBe('registrar_office_capacity_exceeded');


    config([
        'document_storage.application_ceiling_bytes' => 64 * 1024 * 1024,
        'document_storage.registrar_office_ceiling_bytes' => 64 * 1024 * 1024,
        'document_storage.physical_safety_reserve_bytes' => PHP_INT_MAX,
    ]);
    $physicalOwnerKey = 'apply-draft:'.Str::uuid();
    $physicalOperationId = (string) Str::uuid();
    expect(fn () => $store->stage('applicant_evidence', $physicalOwnerKey, $physicalOperationId, managedStoragePng('physical-limit.png')))
        ->toThrow(ManagedAssetCapacityException::class);
    $physicalReceipt = DB::table('managed_asset_operation_receipts')
        ->where('family', 'applicant_evidence')
        ->where('owner_key', $physicalOwnerKey)
        ->first();
    expect($physicalReceipt->failure_code)->toBe('physical_capacity_exceeded');

    config([
        'document_storage.physical_safety_reserve_bytes' => 0,
        'document_storage.capacity_measurement_max_age_seconds' => 0,
    ]);
    expect(fn () => $store->stage('applicant_evidence', 'apply-draft:stale', (string) Str::uuid(), managedStoragePng('stale-capacity.png')))
        ->toThrow(ManagedAssetCapacityException::class);
});

test('expired producer is fenced while its writer claim is active and releases only after reconciliation proves absence', function (): void {
    $filesystem = app(ManagedAssetLocalFilesystem::class);
    $store = app(ManagedAssetStore::class);
    $assetId = (string) Str::uuid();
    $revisionId = (string) Str::uuid();
    $receiptId = (string) Str::uuid();
    $reservationId = (string) Str::uuid();
    $ownerKey = 'apply-draft:expired';
    $payload = 'pending bytes';
    $objectPath = $filesystem->objectLocator($assetId, $revisionId);
    $now = now();

    DB::table('managed_asset_revisions')->insert([
        'asset_id' => $assetId,
        'revision_id' => $revisionId,
        'family' => 'applicant_evidence',
        'office_key' => 'registrar',
        'owner_key' => $ownerKey,
        'revision_number' => 1,
        'parent_revision_id' => null,
        'source_page' => null,
        'derivation_key' => null,
        'object_path' => $objectPath,
        'lifecycle_state' => 'writing',
        'mime_type' => null,
        'byte_size' => strlen($payload),
        'payload_sha256' => hash('sha256', $payload),
        'sha256' => null,
        'processor' => null,
        'scan_signature' => null,
        'failure_code' => null,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    DB::table('managed_asset_operation_receipts')->insert([
        'id' => $receiptId,
        'operation_kind' => 'stage',
        'family' => 'applicant_evidence',
        'owner_key' => $ownerKey,
        'operation_hash' => hash('sha256', 'expired-operation'),
        'payload_sha256' => hash('sha256', $payload),
        'receipt_state' => 'writing',
        'revision_id' => $revisionId,
        'source_revision_id' => null,
        'failure_code' => null,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    DB::table('managed_asset_capacity_reservations')->insert([
        'id' => $reservationId,
        'operation_id' => $receiptId,
        'revision_id' => $revisionId,
        'source_revision_id' => null,
        'family' => 'applicant_evidence',
        'office_key' => 'registrar',
        'owner_key' => $ownerKey,
        'reservation_kind' => 'original',
        'generation' => 1,
        'reservation_state' => 'writing',
        'reserved_bytes' => strlen($payload),
        'observed_bytes' => 0,
        'object_path' => $objectPath,
        'work_path' => null,
        'expires_at' => $now->copy()->subMinute(),
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $lock = $filesystem->acquireLock($reservationId, true);
    expect(is_resource($lock))->toBeTrue();
    $expired = $store->expireReservations();
    $fenced = DB::table('managed_asset_capacity_reservations')->where('id', $reservationId)->first();

    expect($expired['active'])->toBe(1)
        ->and($fenced->reservation_state)->toBe('fenced')
        ->and((int) $fenced->generation)->toBe(2)
        ->and((int) $fenced->reserved_bytes)->toBe(strlen($payload));

    flock($lock, LOCK_UN);
    fclose($lock);

    $report = $store->reconcile();
    $released = DB::table('managed_asset_capacity_reservations')->where('id', $reservationId)->first();
    expect($released->reservation_state)->toBe('released')
        ->and((int) $released->reserved_bytes)->toBe(0)
        ->and($report['missing_objects'])->toBe(1);
});

test('exact upload replay bypasses unrelated inventory and growth-only gates', function (): void {
    $store = app(ManagedAssetStore::class);
    $ownerKey = 'apply-draft:'.Str::uuid();
    $operationId = (string) Str::uuid();
    $file = managedStoragePng('replay.png');
    $asset = $store->stage('applicant_evidence', $ownerKey, $operationId, $file);

    config([
        'document_storage.application_ceiling_bytes' => 0,
        'document_storage.capacity_measurement_max_age_seconds' => 0,
    ]);
    DB::table('managed_storage_capacity_measurements')->where('id', 1)->update([
        'inventory_state' => 'partial',
        'inventory_measured_at' => now()->subYears(2),
    ]);

    $replay = $store->stage('applicant_evidence', $ownerKey, $operationId, $file);

    expect($replay->revisionId)->toBe($asset->revisionId)
        ->and(DB::table('managed_asset_revisions')->count())->toBe(1);
});

test('restored missing original bytes return to charged accounted storage during reconciliation', function (): void {
    $filesystem = app(ManagedAssetLocalFilesystem::class);
    $store = app(ManagedAssetStore::class);
    $file = managedStoragePng('restored.png');
    $asset = $store->stage('applicant_evidence', 'apply-draft:restore', (string) Str::uuid(), $file);
    $revision = DB::table('managed_asset_revisions')->where('revision_id', $asset->revisionId)->first();
    $allocation = DB::table('managed_asset_allocations')->where('revision_id', $asset->revisionId)->first();
    $path = $filesystem->absolutePath((string) $revision->object_path);
    $contents = file_get_contents($file->getRealPath());
    unlink($path);

    $store->reconcile();
    expect(DB::table('managed_asset_allocations')->where('revision_id', $asset->revisionId)->value('allocation_state'))->toBe('missing');

    file_put_contents($path, $contents);
    $store->reconcile();
    $reconciled = DB::table('managed_asset_allocations')->where('revision_id', $asset->revisionId)->first();

    expect($reconciled->allocation_state)->toBe('present')
        ->and((int) $reconciled->charged_bytes)->toBe($asset->byteSize)
        ->and(DB::table('managed_asset_revisions')->where('revision_id', $asset->revisionId)->value('lifecycle_state'))->toBe('available')
        ->and($store->capacitySummary()['committed_bytes'])->toBe($asset->byteSize)
        ->and($allocation->allocation_state)->toBe('present');
});

test('derivative receipt replay refuses a partial page closure', function (): void {
    $store = app(ManagedAssetStore::class);
    $ownerKey = 'requirement-sample:'.Str::uuid();
    $pdf = new FPDF;
    foreach (['First synthetic page', 'Second synthetic page'] as $text) {
        $pdf->AddPage();
        $pdf->SetFont('Helvetica', '', 12);
        $pdf->Text(20, 20, $text);
    }
    $source = $store->stage('catalog_reference_sample', $ownerKey, (string) Str::uuid(), UploadedFile::fake()->createWithContent('receipt-pages.pdf', $pdf->Output('S')));
    $pages = $store->createSafeDerivatives($source->assetId, $source->revisionId, $ownerKey);
    expect(array_column($pages, 'sourcePage'))->toBe([1, 2]);
    DB::table('managed_asset_revisions')->where('revision_id', $pages[1]->revisionId)->update(['lifecycle_state' => 'unavailable']);

    expect(fn () => $store->createSafeDerivatives($source->assetId, $source->revisionId, $ownerKey))
        ->toThrow(\App\Support\Media\ManagedAssetUnavailableException::class)
        ->and(DB::table('managed_asset_operation_receipts')->where('id', $pages[0]->receiptId)->value('receipt_state'))->toBe('available');
});

test('source holds apply to derivative reads and destruction claims', function (): void {
    $store = app(ManagedAssetStore::class);
    $ownerKey = 'requirement-sample:'.Str::uuid();
    $source = $store->stage('catalog_reference_sample', $ownerKey, (string) Str::uuid(), managedStoragePng('held-source.png'));
    $preview = $store->createSafeDerivatives($source->assetId, $source->revisionId, $ownerKey)[0];

    $store->placeHold($source->assetId, $source->revisionId, $ownerKey, 'source-read-restriction', 'restrict_read');
    expect(fn () => $store->openReadLease($preview->assetId, $preview->revisionId))
        ->toThrow(\App\Support\Media\ManagedAssetUnavailableException::class);
    $store->releaseHold($source->assetId, $source->revisionId, $ownerKey, 'source-read-restriction');

    $store->placeHold($source->assetId, $source->revisionId, $ownerKey, 'source-preservation');
    expect(fn () => $store->claimDestruction($preview->assetId, $preview->revisionId, $ownerKey, (string) Str::uuid()))
        ->toThrow(ManagedAssetConflictException::class);
});

test('restrictive holds block destruction and preservation-only holds preserve authorized reads', function (): void {
    $store = app(ManagedAssetStore::class);
    $ownerKey = 'apply-draft:restrictive-hold-destruction';
    $asset = $store->stage('applicant_evidence', $ownerKey, (string) Str::uuid(), managedStoragePng('restrictive-hold.png'));
    $store->placeHold($asset->assetId, $asset->revisionId, $ownerKey, 'restrictive-preservation', 'restrict_read');

    expect(fn () => $store->claimDestruction($asset->assetId, $asset->revisionId, $ownerKey, (string) Str::uuid()))
        ->toThrow(ManagedAssetConflictException::class)
        ->and(fn () => $store->openReadLease($asset->assetId, $asset->revisionId))
        ->toThrow(\App\Support\Media\ManagedAssetUnavailableException::class);

    $preserved = $store->stage('applicant_evidence', 'apply-draft:preservation-read', (string) Str::uuid(), managedStoragePng('preservation-read.png'));
    $store->placeHold($preserved->assetId, $preserved->revisionId, 'apply-draft:preservation-read', 'preserve-but-read');
    $lease = $store->openReadLease($preserved->assetId, $preserved->revisionId);
    expect($lease->stream())->toBeResource();
    $lease->close();
});

test('a source hold accepted after a child destruction claim prevents child unlink', function (): void {
    $store = app(ManagedAssetStore::class);
    $ownerKey = 'requirement-sample:late-source-hold';
    $source = $store->stage('catalog_reference_sample', $ownerKey, (string) Str::uuid(), managedStoragePng('late-hold-source.png'));
    $derivative = $store->createSafeDerivatives($source->assetId, $source->revisionId, $ownerKey)[0];
    $childClaim = $store->claimDestruction($derivative->assetId, $derivative->revisionId, $ownerKey, (string) Str::uuid());

    $store->placeHold($source->assetId, $source->revisionId, $ownerKey, 'late-source-preservation');
    expect(fn () => $store->completeDestruction($childClaim))
        ->toThrow(ManagedAssetConflictException::class);

    $store->releaseHold($source->assetId, $source->revisionId, $ownerKey, 'late-source-preservation');
    expect($store->completeDestruction($childClaim)->state)->toBe('destroyed');
});

test('destruction reconciliation completes a durable pre-unlink intent without inventing reclaimed bytes', function (): void {
    $filesystem = app(ManagedAssetLocalFilesystem::class);
    $store = app(ManagedAssetStore::class);
    $ownerKey = 'apply-draft:unlink-recovery';
    $asset = $store->stage('applicant_evidence', $ownerKey, (string) Str::uuid(), managedStoragePng('unlink-recovery.png'));
    $claimId = $store->claimDestruction($asset->assetId, $asset->revisionId, $ownerKey, (string) Str::uuid());
    $revision = DB::table('managed_asset_revisions')->where('revision_id', $asset->revisionId)->first();
    $path = $filesystem->absolutePath((string) $revision->object_path);
    DB::table('managed_asset_destruction_claims')->where('id', $claimId)->update([
        'claim_state' => 'unlinking',
        'pre_unlink_present' => true,
        'pre_unlink_bytes' => $asset->byteSize,
        'unlink_started_at' => now(),
    ]);
    unlink($path);

    $receipt = $store->completeDestruction($claimId);

    expect($receipt->state)->toBe('destroyed')
        ->and($receipt->reclaimedBytes)->toBeNull()
        ->and(DB::table('managed_asset_destruction_claims')->where('id', $claimId)->value('reclaimed_bytes'))->toBeNull()
        ->and(DB::table('managed_asset_revisions')->where('revision_id', $asset->revisionId)->value('lifecycle_state'))->toBe('destroyed');
});

test('allocation reconciliation cannot undo an active destruction fence', function (): void {
    $store = app(ManagedAssetStore::class);
    $ownerKey = 'apply-draft:destruction-fence';
    $asset = $store->stage('applicant_evidence', $ownerKey, (string) Str::uuid(), managedStoragePng('fenced.png'));
    $claimId = $store->claimDestruction($asset->assetId, $asset->revisionId, $ownerKey, (string) Str::uuid());

    $store->reconcile();

    expect(DB::table('managed_asset_revisions')->where('revision_id', $asset->revisionId)->value('lifecycle_state'))->toBe('destruction_claimed')
        ->and((int) DB::table('managed_asset_allocations')->where('revision_id', $asset->revisionId)->value('charged_bytes'))->toBe($asset->byteSize);
    expect(fn () => $store->openReadLease($asset->assetId, $asset->revisionId))
        ->toThrow(\App\Support\Media\ManagedAssetUnavailableException::class);
    expect($store->completeDestruction($claimId)->state)->toBe('destroyed')
        ->and($store->capacitySummary()['committed_bytes'])->toBe(0);
});

test('derivative retry reuses proven-absent child identities after a failed write', function (): void {
    $filesystem = app(ManagedAssetLocalFilesystem::class);
    $store = app(ManagedAssetStore::class);
    $ownerKey = 'requirement-sample:'.Str::uuid();
    $source = $store->stage('catalog_reference_sample', $ownerKey, (string) Str::uuid(), managedStoragePng('retry-source.png'));
    $first = $store->createSafeDerivatives($source->assetId, $source->revisionId, $ownerKey)[0];
    $revision = DB::table('managed_asset_revisions')->where('revision_id', $first->revisionId)->first();
    unlink($filesystem->absolutePath((string) $revision->object_path));
    DB::table('managed_asset_allocations')->where('revision_id', $first->revisionId)->delete();
    DB::table('managed_asset_revisions')->where('revision_id', $first->revisionId)->update(['lifecycle_state' => 'quarantined']);
    DB::table('managed_asset_operation_receipts')->where('id', $first->receiptId)->update([
        'receipt_state' => 'failed',
        'failure_code' => 'derivative_storage_failed',
    ]);
    DB::table('managed_asset_capacity_reservations')->where('operation_id', $first->receiptId)->update([
        'reservation_state' => 'released',
        'reserved_bytes' => 0,
        'observed_bytes' => 0,
    ]);

    $retry = $store->createSafeDerivatives($source->assetId, $source->revisionId, $ownerKey);

    expect($retry)->toHaveCount(1)
        ->and($retry[0]->revisionId)->toBe($first->revisionId)
        ->and(DB::table('managed_asset_revisions')->where('parent_revision_id', $source->revisionId)->count())->toBe(1);
});

test('bytes restored behind a destruction tombstone are charged without reviving the revision', function (): void {
    $filesystem = app(ManagedAssetLocalFilesystem::class);
    $store = app(ManagedAssetStore::class);
    $file = managedStoragePng('tombstone.png');
    $asset = $store->stage('applicant_evidence', 'apply-draft:tombstone', (string) Str::uuid(), $file);
    $revision = DB::table('managed_asset_revisions')->where('revision_id', $asset->revisionId)->first();
    $allocation = DB::table('managed_asset_allocations')->where('revision_id', $asset->revisionId)->first();
    $contents = file_get_contents($file->getRealPath());
    $claim = $store->claimDestruction($asset->assetId, $asset->revisionId, 'apply-draft:tombstone', (string) Str::uuid());
    expect($store->completeDestruction($claim)->state)->toBe('destroyed');

    $path = $filesystem->absolutePath((string) $revision->object_path);
    file_put_contents($path, $contents);
    $store->reconcile();
    $reconciledAllocation = DB::table('managed_asset_allocations')->where('revision_id', $asset->revisionId)->first();

    expect($reconciledAllocation->allocation_state)->toBe('uncertain')
        ->and((int) $reconciledAllocation->charged_bytes)->toBe($asset->byteSize)
        ->and(DB::table('managed_asset_revisions')->where('revision_id', $asset->revisionId)->value('lifecycle_state'))->toBe('destroyed')
        ->and($store->capacitySummary()['committed_bytes'])->toBe($asset->byteSize);
});

test('corrupt and oversized bytes restored at destruction tombstones remain charged', function (): void {
    $filesystem = app(ManagedAssetLocalFilesystem::class);
    $store = app(ManagedAssetStore::class);

    $ownerKey = 'apply-draft:tombstone-corrupt';
    $corrupt = $store->stage('applicant_evidence', $ownerKey, (string) Str::uuid(), managedStoragePng('tombstone-corrupt.png'));
    $revision = DB::table('managed_asset_revisions')->where('revision_id', $corrupt->revisionId)->first();
    $claim = $store->claimDestruction($corrupt->assetId, $corrupt->revisionId, $ownerKey, (string) Str::uuid());
    $store->completeDestruction($claim);
    $corruptBytes = 'restored-but-corrupt';
    file_put_contents($filesystem->absolutePath((string) $revision->object_path), $corruptBytes);
    $store->reconcile();
    $allocation = DB::table('managed_asset_allocations')->where('revision_id', $corrupt->revisionId)->first();
    expect($allocation->allocation_state)->toBe('uncertain')
        ->and((int) $allocation->charged_bytes)->toBe(strlen($corruptBytes))
        ->and(DB::table('managed_asset_revisions')->where('revision_id', $corrupt->revisionId)->value('lifecycle_state'))->toBe('destroyed');

    $ownerKey = 'apply-draft:tombstone-oversized';
    $oversized = $store->stage('applicant_evidence', $ownerKey, (string) Str::uuid(), managedStoragePng('tombstone-oversized.png'));
    $revision = DB::table('managed_asset_revisions')->where('revision_id', $oversized->revisionId)->first();
    $claim = $store->claimDestruction($oversized->assetId, $oversized->revisionId, $ownerKey, (string) Str::uuid());
    $store->completeDestruction($claim);
    $oversizedBytes = str_repeat('x', (int) config('document_storage.max_file_bytes') + 1);
    file_put_contents($filesystem->absolutePath((string) $revision->object_path), $oversizedBytes);
    $store->reconcile();
    $allocation = DB::table('managed_asset_allocations')->where('revision_id', $oversized->revisionId)->first();
    expect($allocation->allocation_state)->toBe('uncertain')
        ->and((int) $allocation->charged_bytes)->toBe(strlen($oversizedBytes))
        ->and(DB::table('managed_asset_revisions')->where('revision_id', $oversized->revisionId)->value('lifecycle_state'))->toBe('destroyed');
});

test('bounded allocation reconciliation advances beyond early rows and completes only after the sweep boundary', function (): void {
    $store = app(ManagedAssetStore::class);
    $filesystem = app(ManagedAssetLocalFilesystem::class);
    $ownerKey = 'apply-draft:bounded-allocation-sweep';
    $assets = [];
    foreach (range(1, 2) as $number) {
        $assets[] = $store->stage('applicant_evidence', $ownerKey, (string) Str::uuid(), managedStoragePng("sweep-{$number}.png"));
    }
    $reports = [$store->reconcile(1)];
    $lateAllocation = $store->stage('applicant_evidence', $ownerKey, (string) Str::uuid(), managedStoragePng('sweep-late.png'));
    $last = DB::table('managed_asset_allocations')->where('revision_id', $lateAllocation->revisionId)->first();
    unlink($filesystem->absolutePath((string) $last->object_path));
    for ($attempt = 0; $attempt < 10; $attempt++) {
        if ($reports[array_key_last($reports)]['state'] === 'complete') {
            break;
        }
        $reports[] = $store->reconcile(1);
    }

    expect(collect($reports)->contains(fn (array $report): bool => $report['state'] === 'partial'))->toBeTrue()
        ->and(DB::table('managed_asset_allocations')->where('revision_id', $last->revision_id)->value('allocation_state'))->toBe('missing')
        ->and(collect($reports)->last()['state'])->toBe('complete');
});
