# Files & Storage foundation handoff

Status 2026-10-26: focused applicant-evidence/reference-sample lifecycle is publicly activated for the founder-authorized **synthetic-only** demo. This is not institutional approval for real-data use. Broader family adoption/workspace and production operations remain unapproved/unimplemented; historical planning sections below are superseded only where this current bounded checkpoint explicitly updates them.

### Focused document/sample sequence — 2026-10-24

For the founder's focused Document Requirements delivery, use the bounded slice table at the start of `tasks.md`: gates scoped to applicant evidence/reference samples; tasks2.1–2.8; adapters3.1–3.3; backend lifecycle protection5.3–5.4; scoped paired recovery6.1–6.2 and relevant proof/handoff. Broad charts/institution-office records dashboards, cycle archives/export, backup-expiry UI, all-family adoption and printing/OMR integration are parked, not prerequisites to this slice. Their full safety contracts remain preserved.

`fixed-applicant-status-declarations` supersedes the former form-builder owner for the four native statuses. Document Requirements still owns applicability, online toggle, optional Apply upload and samples. Old full-builder/publication references below are historical context, not current dependencies. No dynamic form publication or generic answer store is required. This sequencing refinement completes no implementation task and grants no runtime/installation/migration/seed/release authority.

## Scope and ownership

This change plans the internal Files & Storage foundation: private immutable asset lifecycle, measured capacity and atomic reservations, owner-scoped inventory/streaming/export/hold-aware cleanup, paired storage recovery, and finite owner-preserving adoption of the existing asset families. It does not take over Document Requirements, form-js authoring/application composition, OMR, Guidance printing/result lifecycle, catalog policy or sample publication.

- **Document Requirements:** `admission-clearance-boundary-and-workflow-cohesion` owns applicant evidence policy, submission/review/satisfaction and Documents & Attachments integration. This module provides private bytes and internal lifecycle only through that owner’s formal adapter.
- **Application Form:** `applicant-form-builder-and-published-questions` owns question authoring/publication and shared Apply composition. It must not gain upload questions or hidden storage writes; serialize shared pages/routes/controllers with the document owner.
- **Catalog reference/example samples:** originating catalog/domain owns the descriptive record (approved title, description and sample purpose), visibility, audience and publish decision. Storage defines distinct `catalog_reference_sample` classification, private bytes, bounded safe thumbnail/view and owner-authorized delivery. Keep approved detail associated with and shown alongside its sample; do not infer claims from filenames or previews. It is not applicant evidence, generated results or template previews.
- **OMR:** current specialized encrypted lifecycle, key ring, revision/supersession, expiry, evidence references and cleanup remain OMR-owned. No registration, migration or encryption change before exact historical-key recovery and OMR owner approval.
- **Guidance and printing:** current PrintJob status/actions/history, prepared result authority, queue, materialization and retention remain owner-controlled. Print artifacts MUST stay outside managed inventory until the printing owner formally amends and integrates `PruneResultSheetPrintJobs` and its scheduled `routes/console.php` invocation with shared reference/hold/destruction claims and accounting, including `ResultDocument.artifact_manifest` references consumed by `ResultDocumentPdf`. After cutover, inventory only links/pins materialized bytes; no duplicate queue, PrintJob status/action/history or print operation. Active jobs and pinned objects remain protected.
- Other media/content/template/knowledge owners retain their authorization, publication, preview and cleanup decisions; see `TRACEABILITY.md` for all identified families and finite disposition.

## Internal contract

Transport-neutral Laravel modular-monolith commands/queries are planned for staging/finalizing an immutable revision, owner-scoped usage/reservation, fresh authorized streaming, and owner lifecycle/hold/reference checks. Inputs are server-resolved owner/resource/scope, registered policy, operation identity and expected opaque revision. Reservation producers, finalizers, cancellation/expiry transitions and sweepers share a durable generation-fenced state; release cannot occur until late producers are fenced and present/uncertain bytes are reconciled. Reference/hold writers, read/export leases and cleanup workers share a durable owner/object destruction claim; dependent previews/temporary/export copies are tracked by reverse provenance, and export bundles are invalidated when the owner's current authorization/lifecycle policy makes a source ineligible. A preservation-only hold blocks destruction but does not by itself prohibit separately authorized reads/exports; only an owner-defined access/export restriction does. Accounting waits for open readers and confirmed physical reclamation. No user-supplied paths/disk/authority, public API, microservice, multitenancy or generalized provider framework is authorized now. Future APIs need independent scope/authentication/isolation/audit approval.

## Decisions still required before implementation or activation

1. Per-family owner approval for registration/reference/hold/deletion handlers and exactly what metadata can appear to which GF-21 capability/scope. Aggregate summary, metadata browsing, confidential bytes, sample view/publication, quota changes, exports, hold management and cleanup execution are separate decisions.
2. Physical measurement source/freshness, mount identity, safety reserve/headroom and resource-use assumptions; application ceiling, office budgets, warning threshold, reservation expiry/fencing and allocated shared/system pools. No example numbers in this plan are approved values.
3. Byte/file/page/pixel/time/concurrency/parser/output limits and actual scanner policy, product/dependency/license, signature freshness, outages, isolation, skipped/oversize behavior and operational owner. Applicant starting allowlist is PDF/JPEG/PNG; document owner may narrow per requirement. Existing family policy remains its owner's.
4. Retention/holds, applicant replacement/removal, sample visibility, export purpose/content/expiry, reverse-provenance copy disposition, tombstone/audit scope, unknown policy precedence and restoration of post-backup holds/deletions.
5. Backup cadence/expiry, DB+file manifest pairing, off-volume media, historical encryption keys/key recovery custodian and procedure, restore RTO/RPO and verified paired restore acceptance. No universal encryption-at-rest claim.
6. Formal OpenSpec owner amendments and serial shared-page integration agreement; printing owner amendment and integration of the existing pruner/ResultDocument references before any print adoption; third-party dependency compatibility/license/resource proof if any package is proposed.

These are gates, not alternate approaches that this storage change can resolve by assumption.

## Implementation sequence

Use `tasks.md` in order: close authority/numeric/policy gates; implement private metadata/reservation/streaming and typed owner seam; integrate the document owner's submissions and owner-managed reference samples; register existing asset families through the explicit owner-preserving routes in `TRACEABILITY.md`; deliver separately authorized inventory/export/cleanup with shared destruction claims and reverse-copy closure; implement paired backup/recovery and prove in disposable isolated storage; test actual resource/concurrency/security behavior and browser workflows; obtain separate release approval. OMR remains gated on its owner/key/reference decisions. Guidance print artifacts remain outside managed inventory until the printing owner integrates the scheduled pruner and ResultDocument artifact-reference checks with the common destruction/accounting contract. Implementation tasks remain unchecked in full.

## Developer demo data / current state

The private document runtime now has guarded `AdmissionDocumentDemoSeeder` staff/catalog/intake/privacy fixtures plus browser-created fictional applicant/sample data. Staff login: `registrar.admin@nexiam.test` / `password`; actual fictional applicant keys are in private artifact `local://document-submission-demo-credentials.json`. Exact recreated state, feature URLs, ephemeral-data limits and commands are in `../admission-clearance-boundary-and-workflow-cohesion/DOCUMENT-SUBMISSION-HANDOFF.md`. No shared/public reset/reseed is permitted.

## Evidence and non-claims

Primary planning evidence: `docs/research/document-submission-foundation-plan-2026-10-24.md` §§0, 9 and Appendix A; `docs/research/document-upload-storage-library-options-2026-10-24.md`; `system/app/Support/Media/MediaStorageLifecycle.php`; `system/app/Support/SensitiveAssetStore.php`; `system/config/filesystems.php`; `system/compose.yaml`; and source paths in `TRACEABILITY.md`. Cross-domain print correction from parent: prepared/printed counts and job cards/history are existing release/print authorities; only materialized physical objects count in byte inventory.

The original2026-10-24 planning assignment exercised no code/runtime and claimed none. The later private continuation evidence is recorded below; it does not establish production/off-volume recovery, institutional operating approval or all-family acceptance.

## Parent planning verification and integration review

Parent ran `openspec validate files-and-storage-foundation --strict` successfully after final corrections; strict validation also passed for the existing clearance and current parallel form change. All implementation task checkboxes remain unchecked. No application test/build/runtime evidence is claimed.

Independent storage review identified reservation-expiry fencing, shared destruction/read/reference serialization, existing print-pruner integration before adoption, and reverse-provenance copy/export lifecycle gaps. These were corrected across design/specs/tasks/trace/handoff. Follow-up clarified that preservation-only holds prohibit destruction, not separately authorized reads/export; export ineligibility is owner-policy-driven.

Document planning is `../admission-clearance-boundary-and-workflow-cohesion/DOCUMENT-SUBMISSION-PLAN.md`, with companion tasks and `DOCUMENT-SUBMISSION-HANDOFF.md`. Parent refreshed current form design/HANDOFF after concurrent changes: full unified core/custom/source canvas and bottom Documents & Attachments placement are already aligned. No form-side files were edited here.

Final independent reviewer bounded recheck: **PASS with gates**, no remaining blockers from the four original findings or the hold-policy follow-up. This is planning acceptance only; implementation approval, owner amendments, institutional policy/resource choices and runtime acceptance remain open.

## Focused private lifecycle verification — 2026-10-25

Implemented only `applicant_evidence` and `catalog_reference_sample`: checked streamed originals, real ClamAV/freshness, bounded Poppler/GD all-page derivatives, exact immutable page closure, private authorized read adapters, multi-ceiling reservations, durable generations/references/holds/read claims/destruction, resumable unlink, charged uncertain/tombstone bytes and bounded full allocation sweeps. Allocation ordinals are assigned under the capacity-row mutex; partial batches cannot report a complete inventory or starve behind old tombstones. Both hold modes preserve associated originals/previews, and only original revisions can generate safe pages.

Additive migrations080000–130000 on2026-10-25 were applied only to the isolated database. Storage/processor20tests/116assertions passed; a real2560-byte short-write smoke forced366partial writes and retained the exact hash. The throwaway script was removed. Private maintenance expunged one unbound stage/two assets and returned complete inventory with zero missing/corrupt/unknown objects, without deleting bound or held data.

Inspected paired recovery evidence: `/tmp/nexiam-document-recovery-proof-20261025-fFNh9h/post130-current-source-index.json`. The frozen source dump predates130000; both isolated clones received that migration before current-source rechecks. Four original/preview streams matched SHA/size, owners/references/holds survived; wrong/missing keys and deliberately missing/corrupt objects failed as expected. Cross-process active-reader destruction was refused. These are bounded disposable restore proofs, not a production backup schedule, key-escrow approval, off-volume durability or RTO/RPO.

The current resource/source/URL/grant/recreate details are owned by the focused document handoff. Keep global tasks for unadopted families, broad office dashboards, export/materializer/pruner integration, institutional retention and release unchecked. The general registered-source conditions builder remains deferred under its document owner; storage does not collect intake fields.

## Final public synthetic-demo activation — 2026-10-26
This supersedes earlier pending-activation/private-only status for this synthetic demo, not the open institutional gates. Public `https://nexiam.dxtechph.online/apply` returned 200; production secure-cookie public-demo mode is enabled. Evidence: `system/storage/app/private/document-demo-release-xa2i_tna/live-activation-evidence.json`; manifest SHA-256 `704629453074d65d140faea8da678c42bc09be234d5ccd9cb4c571f975038c56`, app image SHA-256 `84707c1d3d1afa8e6d35eb2de2d3a50dfff2da277d514f18cbb3e462e7329579`. Founder approval covers synthetic demonstration only. Real-data/institutional privacy, retention, off-host recovery and service-level approvals remain open.
Persistent dedicated Compose resources include the demo PostgreSQL database/storage, scanner, document-maintenance process and incumbent queue. The original source database/storage were not reset or reseeded: exact source parity remains268 tables / 15,271 rows and191 private entries / 588,244,382 bytes, evidenced by `source-preservation-vector.json`, `restored-preservation-vector.json`, and `restored-file-preservation.json`. Only six whitelisted migrations `2026_10_25_080000`–`130000` were applied to the isolated target (`170000` was already present). Added five document permissions with additive role-helper grants, synthetic notice id7 revision2 / published revision28 with prior notice1 retained, and optional synthetic requirement/policy id16. Fresh GF-21 authorization decisions passed; source guard remains denied.
New separate same-host recovery proof: `system/storage/app/private/document-demo-release-xa2i_tna/new-evidence-recovery-proof.json` records exact parity of294 tables / 15,417 rows and209 file/symlink entries / 588,254,342 bytes; wrong-key restore was refused. It is not off-host recovery/RTO/RPO or key-escrow approval. Public document reconciliation completed with zero missing/corrupt/unknown objects; queue pending count0 and two historical failed jobs were unchanged from source.
Public E2E verified synthetic attempt119 (AY26-00029): first copy3 replaced by copy4, Registrar exact-copy decision `acceptable_copy`, owner originals200 with hashes matching stage, foreign attempt118 original403, HTTPS portal handoff. Attempt120 (AY26-00030) submitted without a file and remained pending with zero submissions. Both attempts remain pending and zero physical-verification rows; stage attempt118 remains correction-needed. Anonymous safe sample returned200 and mobile preview was visually checked. Public desktop-light/mobile-dark browser inspection after Skip Tour showed390px mobile viewport and scroll width. No physical clearance or real applicant is represented.
The current-run focused backend result is42 tests /406 assertions (34 mode/catalog/workflow and8 evaluator); frontend is22 unique tests/5 files (new8 catalog suite replaced earlier7). There is no full-suite claim. Synthetic Registrar `registrar.admin@nexiam.test` / `password` was genuinely used. Protected `system/storage/app/private/document-demo-release-xa2i_tna/demo-credentials.json` contains synthetic staff/applicant references and credentials; consult that protected artifact and do not copy secrets, APP_KEY or DB credentials here.
Origin-only bridge: because the Docker app port was not listening in the tunnel host namespace, guarded `bin/document-demo-ops.sh serve-origin` created persistent `nexiam-document-demo-origin-18002` bound on127.0.0.1:18002 to the verified private app. Existing tunnel `nexiam-office-form-tunnel-20261025` was untouched; QR guard unchanged. Original HTTP container and original queue/scheduler remain stopped/archive; alternate old app remains maintenance. Full scheduler/pruner were not started. During paired backup/restore public HTTP must return503; stop queue and document-maintenance first. Recovery project starts without HTTP/queue/scanner, has volume-empty signature identity, and received no egress network allocation because pools were exhausted; do not prune other projects' networks. After app recreation, restart only the owned origin bridge to resolve the fresh container IP, never the tunnel. Never run the private demo seeder against public data. After public writes, never roll back to the old source DB; use maintenance/repair or restore the dedicated demo dataset.
The registered-source applicability builder remains **DEFERRED**; “previous institution type” / “Foreign institution” is illustrative, not an approved intake field. Keep global storage/all-family, broad office dashboards, export/materializer/pruner, institutional retention and off-host recovery tasks unchecked. These facts do not close global acceptance or real-data approval. See `../admission-clearance-boundary-and-workflow-cohesion/DOCUMENT-SUBMISSION-HANDOFF.md` for the owning detailed evidence and boundaries.

## Historical preservation-custody amendment — scoped production registration conditionally authorized; live held

**Independent review and bounded authority:** `OrphanRecoveryReviewer` approved the exact 11-object, 17,548-byte, in-place storage-only custody operation. The founder separately authorized one live registration after restored capacity, exact metadata-only recheck, scoped quiescence, fresh paired backup, and review. That registration was executed under the approved scope on 2026-10-29; see the live-release evidence below. No object was linked to an applicant/sample or represented as content-integrity verified.

**Historical pre-release hold:** At this checkpoint, capacity was below the release guard and no live action had occurred. That hold was later cleared by approved cleanup, fresh preflight, paired backup, and independent review; the remaining restore/concurrency gates are still open.

**Approved implementation contract:** A storage-specific custody ledger, not an asset family or revision, records runtime/root, exact locator, observed size/mtime, historical manifest/provenance references, named system custodian/allocation, unresolved ownership/preservation-only status, approver/operator, idempotent operation identity and audit receipt. Count valid custody bytes once in application/system-pool usage, never Registrar quota. Missing/changed/conflicting custody or any additional unknown object blocks growth. Custody is nonservable, nonattachable, nonexportable, nonprocessable, nondeletable and never expires automatically. Any future release/adoption/destruction or rollback is a separately approved, audited transition preserving history and bytes. Pair ledger/manifest/file recovery; metadata-only work does not establish byte integrity.

**Proof status at this checkpoint:** The initial HTTP proof covered requirements/draft/stage and real scanning, but not bound applicant delivery or foreign-owner denial. The later exact-candidate private PostgreSQL/browser proof covered those paths and is recorded below. It remains isolated evidence, not a live applicant upload claim.

This records the planning-only checkpoint when the amendment was first prepared. Implementation, isolated verification and the scoped live release are recorded below.

### Independent re-review clarifications — acceptance conditions, not expanded authority

The reviewer’s later contract re-review (full result in `agent://OrphanRecoveryReviewer`) approved the local implementation and did not grant live authority. The founder subsequently conditionally authorized exactly one scoped production registration after restored capacity, runtime-owner quiescence, exact metadata-only recheck, fresh paired backup, and independent release review. Trusted configuration alone pins the exact manifest/approval/runtime/private-root/filesystem identities; caller strings do not authorize. Validate the entire canonical set and symlinked ancestors before any row commit. Every new reservation must stat-validate active custody even inside inventory freshness TTL. Exact replay after rollback may return only the old receipt and cannot reactivate/currently validate custody. Cross-runtime recovery requires explicit authorized source→target binding while retaining source provenance; without it, remain blocked.

Capacity enforcement and projection both include custody once in application usage; the system-pool amount is a breakdown, not an extra charge, and Registrar remains unchanged. Revalidate for cached missing/changed objects, managed conflicts, rollback or runtime/root mismatch; preserve the charge while coverage blocks growth. Protect collisions bidirectionally across locators and embedded identities before all read/process/cleanup paths. Missing custody schema requires ordinary reads to remain available, registration refusal and typed growth refusal, never unknown-object exemption. Do not advertise downgrade safe after active custody unless prior code retains accounting/protection. SQLite HTTP/scanner proof is not PostgreSQL row-lock evidence; obtain PostgreSQL concurrency evidence before any live acceptance. Tasks 7.11–7.17 remain unchecked; no implementation/proof/live status is asserted here.

## Historical custody — local implementation and exercised ingress proof (2026-10-29)

This section records the isolated local proof before the live release documented below. No historical object was individually opened, hashed, moved, restored, adopted as applicant evidence, or deleted. The later paired backup streamed the storage archive and verified its archive hash; it did not inspect individual historical object contents.

### Implementation and independent review

The bounded implementation is in `PreservationCustodyLedger`, `ManagedAssetLocalFilesystem`, `ManagedAssetStore`, `config/document_storage.php`, `RegisterHistoricalStorageCustody`, migration `2026_10_28_224316_create_storage_preservation_custody_tables`, `HistoricalStorageCustodyTest`, and `Admission/DocumentUploadCustodyAcceptanceTest`.

The separate ledger persists the exact approved manifest and immutable operation/audit records. Custody keeps unresolved ownership, no ordinary asset revision or applicant/sample relationship, no byte serving or normal destruction, and once-only application/system accounting. Registration is dry-run by default and uses a trusted isolated local/testing boundary or the dedicated conditionally authorized production registration boundary described below; both bind manifest digest, runtime/root, identities, approval/quiescence references and fresh expiry. Rollback has separate action/manifest/version-bound approval and retains files, history and charges. Root/runtime rebinding remains unsupported and fail-closed.

`OrphanRecoveryReviewer` approved the final bounded source after corrections for derivative-recovery byte access, ordinary reference attachment, rollback authorization/replay, physical-locator accounting, exact-manifest persistence and the missing operation-schema column. The review was read-only and does not approve recovery or live activation.

### Exercised checks

The initial focused custody suite passed **46 tests / 270 assertions**. The exact final candidate later passed **59 tests / 434 assertions** across custody, applicant upload acceptance, and existing storage/workflow paths. No suite was rerun during the live release.
- Scoped Pint fixed only the seven custody-owned PHP paths, with its cache in private tmpfs. It was not run against all dirty files because other sessions own unrelated changes.
The initial custody runs exposed and corrected the missing `UploadedFile` import, an incorrect DTO assertion, and a missing migration column. The migration had not been applied to shared/live data at that checkpoint; its one scoped live application is recorded below.

### Actual loopback HTTP and real-scanner proof

Private project `nexiam-custody-proof-vkveyh` used the existing PHP image `84707c1d…`, pinned PostgreSQL image `57c72fd2…` with a **tmpfs-only** `document_submission` database, and pinned ClamAV image `41f0d067…`. The app source was read-only; application storage, bootstrap/Pest caches and processing files were private tmpfs. The scanner mounted only its signature volume read-only, never applicant storage. No host HTTP port or external network was exposed. Docker address pools were exhausted, so scanner used `network_mode: none`; app and disposable PostgreSQL shared only that new scanner's network namespace and loopback.

The generated fixture contained exactly 11 synthetic opaque objects totaling 17,548 bytes, with new UUIDs unrelated to historical files. A separate generated PNG traversed the normal CSRF-protected HTTP endpoints `/apply/documents/requirements`, `/apply/documents/draft`, and `/apply/documents/stage`. The throwaway client obtained a real session/XSRF cookie and expressly assented only for the synthetic draft.

Observed output:

| Observation | Result |
|---|---|
| Before custody | HTTP stage `failed`, not selected, zero managed assets |
| CLI default dry run | `ready`, no registration receipt |
| Explicit registration | `registered`, 11 entries / 17,548 bytes |
| Same-operation replay | `replay`, identical receipt, no second charge |
| After custody | HTTP stage `available`, selected, one preview |
| Materialized managed output | Two revisions and two allocations: new original plus derivative |
| Processing | Real ClamAV 1.4.6, signature 28167 dated `2026-10-28T06:24:17+00:00`; bounded GD processing |
| Synthetic original read lease | SHA-256 matched the generated input |
| Accounting | Custody 17,548 + ordinary Registrar 1,536 = application committed 19,084 bytes |
| Physical verification | Zero rows; uploading did not verify documents |

Successful registration receipt `161100d2-c1e1-4e0b-a4bb-ed728ae5a788` and synthetic manifest digest `0f0ee451bef0cbba445e004076e32ce2ec56a169679cc696e82c25fe604f8fd4` are proof identities, **not authorization for live historical objects**. Raw output was recorded by Main as `artifact://545` / `artifact://546`; these are session artifacts, not guaranteed durable backup media.

The earlier file-backed SQLite HTTP attempt correctly remained unavailable because `DocumentStorageMode` permits synthetic SQLite only in-memory. The proof switched to its own tmpfs PostgreSQL database instead of weakening that gate. An initial HTTP attempt lacked CSRF state; the final proof retained normal CSRF middleware and used real cookies. During setup Compose unexpectedly fetched an unpinned ClamAV tag; that unused proof-only image (`e7399106…`) was removed, and the successful proof used the existing pinned image. No shared images, volumes or networks were pruned.

### Safe recreation and command boundary

For focused regression recreation, use a unique Compose project with the existing PHP image, source read-only, `network_mode: none`, private writable tmpfs, and no shared DB/storage mounts. The single authorized live execution is recorded below; do not reuse its approval pins or repeat it.

Inside that disposable service:

```sh
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs
php artisan test --compact tests/Feature/HistoricalStorageCustodyTest.php
```

For real ingress, use a separately created tmpfs PostgreSQL database named `document_submission` (not the live `document_submission_demo`), real isolated scanner, file sessions, no outbound mail, loopback HTTP and generated-only fixtures. Start from the existing `DatabaseSeeder::testSeeders()` / synthetic intake-policy fixture; create a synthetic optional upload requirement, 11 generated orphan files, and a new exact manifest from `ManagedAssetLocalFilesystem::rootIdentity()` and stat metadata. Configure only that generated manifest's digest and short-lived local authorization. Never reuse the historical object IDs or the proof manifest digest as live approval.

The implemented operator command is:

```sh
php artisan storage:custody-register /private/approved-manifest.json \
  --operation=APPROVED_OPERATION_ID --operator=CONFIGURED_OPERATOR \
  --approver=CONFIGURED_APPROVER --approval=CONFIGURED_APPROVAL \
  --quiescence=CONFIGURED_QUIESCENCE
```

The original isolated smoke did not exercise applicant login or portal delivery. A later private PostgreSQL/real-ClamAV 390px browser proof submitted only synthetic data, then verified owner original/preview delivery, replacement/history, unsupported replacement preserving the prior copy, and foreign-owner denial. It did not use live applicant data or files.

The original isolated proof containers and generated fixtures were removed. After the later candidate proof, its five exact containers were stopped and its `/tmp/nexiam-upload-final-20261029-ux1J6d` workspace was removed; the shared ClamAV signature volume was not changed.

### Remaining gates

- **7.7 complete in isolation:** the exact candidate passed the synthetic requirements/draft/stage path with real PostgreSQL and ClamAV, available/selected status, original/derivative allocations, provenance, exact-byte owner delivery, replacement, and foreign-owner denial. This is not a live upload smoke.
- **7.5 / 7.15 remain open:** the retained live backup is a pre-change recovery point and does not contain the registered custody ledger. No post-registration paired custody backup/restore or production cross-runtime recovery was performed; synthetic recovery binding remains isolated evidence.
- **7.12 / 7.13 / 7.16 retain explicit exhaustive-evidence gaps:** cached drift, every collision/claim type, and older-schema behavior are not fully proven.
- **7.17 remains partial:** private PostgreSQL registration and quota races passed, but exhaustive reservation/collision serialization is not claimed.
- **7.9 / 7.10 executed once:** fresh capacity, metadata, quiescence, backup and independent conditional GO gates passed; the scoped migration, registration and reconciliation ran as recorded below. Production rollback/recovery remains prohibited.

### Scoped production registration authorization boundary — implemented, not activated (2026-10-29)

The dedicated registration-only production path was used once for the approved manifest after all live gates passed. It validates the resolved PostgreSQL connection and actual `current_database()` on the same connection. Production preview, rollback and recovery remain refused. One-time registration pins were supplied only to the short-lived CLI process and were not persisted in app, queue, or maintenance environments.

Dedicated environment pins (all required; `DOCUMENT_STORAGE_CUSTODY_LIVE_REGISTRATION_ENABLED` defaults false):

- `DOCUMENT_STORAGE_CUSTODY_LIVE_DB_CONNECTION=pgsql`
- `DOCUMENT_STORAGE_CUSTODY_LIVE_DB_NAME=document_submission_demo`
- `DOCUMENT_STORAGE_CUSTODY_LIVE_RUNTIME_ID`
- `DOCUMENT_STORAGE_CUSTODY_LIVE_ROOT_IDENTITY`
- `DOCUMENT_STORAGE_CUSTODY_LIVE_MANIFEST_SHA256`
- `DOCUMENT_STORAGE_CUSTODY_LIVE_OPERATION_ID`
- `DOCUMENT_STORAGE_CUSTODY_LIVE_OPERATOR`
- `DOCUMENT_STORAGE_CUSTODY_LIVE_APPROVER`
- `DOCUMENT_STORAGE_CUSTODY_LIVE_APPROVAL_REFERENCE`
- `DOCUMENT_STORAGE_CUSTODY_LIVE_QUIESCENCE_REFERENCE`
- `DOCUMENT_STORAGE_CUSTODY_LIVE_AUTHORIZATION_EXPIRES_AT`

The private production-guard proof refused wrong databases, stale connections, mismatched/expired pins, preview, rollback and recovery, then accepted the exact dedicated registration. The later live execution used the same guarded boundary against `document_submission_demo`; see the release receipt and paired-backup manifest below. One-time pins were not retained.

Historical pre-cleanup measurement: 2,755,899,392 bytes free, below the 4,722,836,330-byte combined release guard. Approved cache/Jitsi/capture cleanup restored headroom; the fresh passing preflight and post-backup capacity are recorded below.

Final implementation source SHA-256:

| File | SHA-256 |
|---|---|
| `PreservationCustodyLedger.php` | `39cd2c95c11204174c3392cc34c4d6a67617321534720fe8afcea2bdbec1797b` |
| `ManagedAssetLocalFilesystem.php` | `dd2b521994427ab7df95797eb490eee126e919366132d0cb731dd4ca74859dff` |
| `ManagedAssetStore.php` | `dbf6929291b5a7cc161cd31a2b563d87de5cc84a6e8296da91c8d5d0fa63bcdd` |
| `document_storage.php` | `a3e9355b3d51ff2fa94d2ad4ef0c1655d5acb997de0c44921349898630e49eae` |
| custody migration | `638c1ab357cf71cbc670607d0cb32e0f70e89b4068a4358211f7dbd68fc5534b` |
| `RegisterHistoricalStorageCustody.php` | `798cb0116612e216509c2ca91377c9d52d2272df3d24c99c8523813b2e378042` |
| `HistoricalStorageCustodyTest.php` | `e385840290eb19349551f774ad270d98299069520982deeeaf4bff58ce55847d` |

## Scoped live custody release — 2026-10-29

**Result:** the reviewed storage-only release was activated once under the founder’s scoped authorization and `OrphanRecoveryReviewer`’s conditional GO. The public root and `/apply` returned HTTP 200 after activation. This is not a claim that a live applicant upload was exercised.

**Pre-release gates:** the saved app/queue/maintenance container IDs, mounts, environment fingerprints, Compose-file lists and live source/build mounts matched the frozen candidate. Only the document-demo app, queue and maintenance processes mounted the writable managed-storage volume; the unrelated kit-repair mount was read-only. Pending/reserved queue jobs were zero; two historical failed jobs were left untouched. The exact approved manifest was rechecked by metadata only: 11 regular files, 17,548 bytes, no symlinks, unchanged size/mtime and matching root identity `private-local:local/document-submission:64512:2272122`. No managed revisions, allocations, references, reservations, read claims, destruction claims or holds conflicted.

**Fresh paired pre-change backup:** `/home/user/Projects/NEXIAM/system/storage/app/private/document-demo-release-xa2i_tna/backups/upload-storage-before-20261029-Ui1TQC`. Its protected manifest records a 2,582,543-byte PostgreSQL dump, SHA-256 `538cb63e0e6e4380b93bad8fc832bfa90eeab1951dc40ffdb9476f97b28751e7`, and a 774,563,840-byte `storage/app` tar, SHA-256 `837c5a81ac0f9a1d4906e73664cfdb7a331ba9bb44c6b8d69933723bd1d2b881`. The archive hashes/sizes were reverified; files are mode 0600, directory 0700. Root free space after backup was 6,693,875,712 bytes, above the 2-GiB floor. This backup predates migration/registration; task 7.5 remains open.

**Database operation:** only migration `2026_10_28_224316_create_storage_preservation_custody_tables.php` was applied to `document_submission_demo`. One guarded registration used operation `abf8eb4f-6f2f-40b1-8acf-eccc8024d687`, manifest SHA-256 `f80f95d7d13a360d0b9372bfa6eb2537810a8710e8efd14eb26769fb9e9ee388`, and receipt `2e990c39-4255-4777-8cc6-d1cac4b5696c`. Exactly 11 entries / 17,548 bytes are `registered`, `ownership_unresolved`, and `preservation_only`; content integrity remains unverified. No managed revision/allocation or applicant/sample link was created. The 133-table / 3,160-row domain-count vector remained unchanged (SHA-256 `626647433f1ab70948a02043d5013014f140e73685b0bc9fe2ea8ea4da664f9d`).

**Reconciliation and service state:** an ordinary production `documents:maintain --limit=50` run, without one-time registration pins, returned `complete`: unknown files/bytes 0, custody entries valid 11, missing/invalid 0, failed items 0, and no draft/reservation expiry or asset destruction. The capacity row is `measurement_state=unknown`, `inventory_state=complete`, unknown count/bytes 0, with total/free measurement fields still null; no live file stage ran to refresh those fields.

Only the reviewed app/queue/maintenance overlays were activated. All incumbent mounts were preserved. The app’s private IP changed from `192.168.224.6` to `192.168.224.5`, so only the guarded loopback `socat` origin on `127.0.0.1:18002` was refreshed; the tunnel, DNS, OMR, PostgreSQL and ClamAV services were not restarted. The three runtime services have the permanent custody enable/runtime/manifest keys; no live registration pins persist. The exact private synthetic proof project was stopped and its generated `/tmp` workspace removed.

**Live upload limit:** no live file was selected and no application was submitted; DB counts stayed at three drafts, two applicant accounts, 13 identities, and zero managed revisions. The deployed `staff-credentials-release-20261029-r1` Apply snapshot still places the uploader before policy assent and disables its chooser until assent. The working-tree `system/resources/js/Pages/Admission/Apply.svelte` and related frontend tests are modified by other OMP work and were not staged or deployed here. Therefore live storage inventory is repaired, but the user’s no-disabled chooser preference and an end-to-end live synthetic draft upload remain unverified. Do not claim full live upload acceptance until that owner’s handoff and a single authorized draft-stage smoke.

Permanent seed credentials and recreation commands were not changed. No live applicant/test account, synthetic photo, template, or permanent application was created.

