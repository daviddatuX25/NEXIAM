# NEXIAM managed document storage: local now, external later?

**Research date:** 2026-10-29  
**Status:** Read-only architecture assessment. No upload, storage write, inventory reconciliation, restore, migration, build, test, or deployment was performed. This note is a recommendation, not an OpenSpec amendment or release authorization.

## Decision

**Keep the current private Docker-backed local volume for now. Do not switch to Supabase Storage to fix the present photo-upload failure.** The observed failure is the managed-storage inventory gate, not a demonstrated Docker mount or permission failure. Supabase could be evaluated later for a measured capacity, resilience, or operational need, but the current managed-asset implementation cannot use it by changing one environment variable.

The existing founder-approved storage research already recommends Laravel/Flysystem private-local storage as the baseline, considering object storage only when needed and avoiding a speculative provider framework or bulk migration. This assessment confirms that direction against the current source and runtime.

## What is failing today

The dedicated demo database returned this read-only measurement:

```text
inventory_state = partial
inventory_measured_at = 2026-10-28 21:49:25
```

`ManagedAssetStore::ensureInventoryCoverage()` accepts new bytes only when the inventory is complete and fresh. Otherwise it attempts reconciliation and fails with `inventory_coverage_unavailable`. The active upload workflow catches the failure as a generic `ManagedAssetException`, marks the stage failed and does not attach a managed asset. The active applicant UI then reports the generic “not ready to attach” message.

The prior ICAT handoff records 11 unknown objects totaling 17,548 bytes. Metadata matched those objects to an older paired snapshot, but the current database lacks the managed revision/allocation/receipt and current owner links needed to re-establish their identity. It also records two earlier failed `passport_photos` stage attempts without managed asset metadata or operation receipts. These are handoff observations; this investigation did not enumerate objects, inspect bytes, or re-query those stage rows.
The handoff classifies them only as nine historical applicant-evidence objects and two reference-sample objects. The older paired snapshot had ten active references, but two historical attempt contexts do not match current attempts; this does not establish any current applicant identity. Managed object locators use opaque asset/revision UUIDs, so filenames alone do not identify the originating feature.

Deleting all 11 would reclaim only 17,548 bytes (about 17.1 KiB), far below the current host-capacity shortfall of about 744 MB. The two failed photo-stage records requested 145,325 bytes and have no managed asset or operation receipt; the handoff does not link them to these 11 objects. A blanket “clear” could destroy historical evidence and would not meaningfully fix disk capacity. Disposition requires a per-object, owner-approved manifest with paired-snapshot, reference, hold, and recovery checks.

The failure is therefore a **file/database lineage and inventory-coverage problem**. Switching the backend would not create the missing owner references or safely decide whether those historical objects should be restored, quarantined, or destroyed.

## What Docker is—and is not—proving

The current app and queue both mount `nexiam-document-demo_document_demo_app_storage` read/write at `/var/www/html/storage`. Both run as UID/GID `1001`; `storage/app/private` is owned by that account, passes the OS read/write permission check, and both services resolve the Laravel local disk to `storage/app/private`. The mounted services use the same managed local-filesystem adapter and managed-storage inventory gate.

This rules out a basic “app and worker have different Docker storage volumes or Unix users” explanation for the observed failure. It does **not** prove every object is correctly linked or that every arbitrary write succeeds; the inventory guard is intentionally preventing new asset finalization while coverage is partial.

The active app and queue source roots are sibling paths under `result-sheet-template-live-20261028-16400b05`. Their `AdmissionDocumentWorkflow.php` files differ, although the `ManagedAssetStore` and local filesystem adapter match. Both active workflows still map the inventory exception to a generic failed stage. Neither active source contains `IcatPhotoFormProcessor`; the current `IcatApplicationFormContext` is scalar-only. Thus, even a successful optional upload would not populate Form 1a/1b. Existing policy requires a separate versioned print-use policy and applicant selection, and the two physical photos remain required.

The repository worktree contains a specific `storage_unavailable` failure reason, but that branch is absent from the inspected active source snapshot. It clarifies the user message; it does not repair inventory or make uploads succeed.

## Why Supabase is not a drop-in fix

The current `ManagedAssetLocalFilesystem` explicitly requires a private disk whose driver is `local`. It resolves a local absolute path, writes with local file streams, verifies by reading the file back, uses POSIX `flock()` lock files, measures physical capacity with `disk_free_space()`, and enumerates `objects/` and `work/` using recursive local directory iterators. Managed document processing also relies on local paths.

Laravel’s `filesystems.php` has a generic S3 disk configuration, but the managed-asset adapter rejects a non-local driver. Pointing `DOCUMENT_STORAGE_DISK` at an S3-compatible endpoint would fail the adapter’s local-driver checks; it would not migrate the lifecycle.

Supabase’s official documentation confirms S3-compatible access for common operations, but also documents limitations relevant to this design: S3 object versioning is unsupported, Object Lock-related operations are unsupported, and some checksum/lifecycle features are unavailable. Private buckets use RLS-protected access or time-limited signed URLs. Supabase warns that project S3 access keys have full access across buckets and bypass RLS; they are server-only. Individual signed URLs cannot be revoked before their expiry.

A future Supabase adapter would therefore need to preserve NEXIAM’s own authorization and lifecycle rules: immutable revision identities, checksums/readback, reservations and quotas, complete remote inventory, safe app/queue reads, bounded local processing workspace, distributed locking, hold-aware deletion, and paired database/object recovery. Provider-level versioning/object-lock guarantees cannot be assumed. Supabase would move object bytes off the host volume; it would not automatically change NEXIAM’s domain ownership or inventory model.

## Current capacity is a separate blocker

At the latest read-only host check, root free space was **3,978,686,464 bytes**. The guarded release requirement is **4,722,836,330 bytes**, leaving a shortfall of **744,149,866 bytes**. This host-capacity gate is separate from the applicant upload’s inventory-coverage refusal. The earlier passing preflight is historical; remeasure before any candidate build or release.

## Safe next steps

1. Have the storage owner produce an approved, dependency-complete disposition for the 11 historical objects using paired database/byte evidence. Do not restore, adopt, delete, retry, or bypass inventory for them based only on matching metadata.
2. Once authorized, reconcile the inventory and require a fresh `complete` state before claiming upload recovery. Verify with a synthetic image through the normal Apply staging path; confirm the expected managed receipt/revision/allocation and safe read from the worker. Do not use real applicant bytes.
3. Integrate the photo-to-form path only under the existing separate print-use policy, explicit previewed applicant selection, managed read lease, measured frame geometry, and physical-photo fallback.
4. Keep the current Docker volume while its operational capacity and paired backup/recovery obligations can be met. Do not expand quotas to imply physical capacity or weaken the safety reserve.
5. Reconsider Supabase only after NEXIAM has a measured reason—such as persistent host-capacity pressure after safe expansion/cleanup, or an approved availability/recovery requirement—and a separate OpenSpec migration plan. The migration must include remote inventory, locking, capacity accounting, secret handling, queue access, temp processing space, backup/restore proof, and owner/hold preservation.

## Evidence and sources

### NEXIAM source and contracts

- `system/app/Support/Media/ManagedAssetStore.php`: inventory freshness gate, local asset write/readback and reservation flow.
- `system/app/Support/Media/ManagedAssetLocalFilesystem.php`: local-only disk validation, path containment, `flock()` locks, `disk_free_space()`, recursive object inventory.
- `system/app/Admission/Support/AdmissionDocumentWorkflow.php`: stage failure handling; the active mounted source currently returns generic failure for this exception.
- `system/resources/js/Components/Admission/AdmissionDocumentUploads.svelte`: generic active-snapshot “not ready to attach” message.
- `system/config/filesystems.php` and `system/config/document_storage.php`: local default, private root, local/S3 disk samples, inventory age and physical capacity settings.
- `openspec/changes/files-and-storage-foundation/specs/private-asset-lifecycle/spec.md`, `storage-capacity-accounting/spec.md`, and `paired-storage-recovery/spec.md`: immutable ownership, complete inventory, physical safety reserve, and paired restore requirements.
- `docs/research/document-submission-foundation-plan-2026-10-24.md` and `docs/research/document-upload-storage-library-options-2026-10-24.md`: existing founder-approved local-first planning direction and future object-storage boundary.
- `openspec/changes/icat-official-application-form-and-intake-alignment/HANDOFF.md`: historical partial inventory, orphan lineage and failed-photo-stage observations. This file is concurrently modified by other work and was read only.

### Supabase first-party documentation

- [S3 compatibility](https://supabase.com/docs/guides/storage/s3/compatibility)
- [S3 authentication](https://supabase.com/docs/guides/storage/s3/authentication)
- [Bucket fundamentals and private access](https://supabase.com/docs/guides/storage/buckets/fundamentals)
- [Serving private downloads and signed URLs](https://supabase.com/docs/guides/storage/serving/downloads)

## Later founder-approved cleanup — historical demo captures

After the read-only footprint audit, the founder explicitly retired the old video-demo/walkthrough capture collection to prioritize production readiness. The exact directory `system/storage/app/private/walkthrough-captures/` was removed, including its three October 19 task-capture, role-pilot and editor-pilot collections (videos, screenshots, capture ZIPs and associated recording manifests). Its pre-removal allocation was 974,721,024 bytes.

The canonical path was verified as a real directory, with no Git-tracked files or explicit mounts among 65 inspected containers. No accessible open handles were reported by `lsof`; Docker-overlay/network-namespace permission warnings limit that process check, so it is not claimed as exhaustive. Deletion was restricted to this exact path with `--one-file-system`, and path absence was verified afterward.

Root free space changed from 2,194,862,080 to 3,169,312,768 bytes: an observed increase of 974,450,688 bytes. This is a shared-host before/after measurement, not a guarantee that unrelated writes were absent. The directory no longer exists; historical links to its local recordings are retired rather than current evidence.

No production assets, applicant evidence, the 11 preserved historical storage objects, databases, backups, source/build release trees, OMR qualification artifacts, Jitsi containers/images/configuration, package caches or other projects were removed. No service was stopped/restarted and no deployment, staging or commit was performed. This cleanup does not establish a passing release-capacity preflight.
