# Handoff — Shared Document Preview and Consumer Recovery

**Dedicated PostgreSQL full-refresh prerequisite (2026-10-08):** The feature-gate run recorded **24 failed / 0 assertions** (`artifact://649`). Every failure is the guard exception in `system/tests/Pest.php:18` (“Refusing per-test full migration refresh outside the dedicated PostgreSQL messaging acceptance database.”); the run did not reach test assertions. This is runtime-engine incompatibility, not evidence that the source/consumer regressed or that feature acceptance cases failed. The full-schema refresh is opt-in via `NEXIAM_TEST_FULL_REFRESH_EACH_TEST=1` and guarded to the dedicated `nexiam_messaging_acceptance` PostgreSQL database. With the opt-in unset, the default SQLite test configuration and normal refresh behavior remain unchanged. Do not remove or bypass the PostgreSQL guard, change the default SQLite configuration or private Compose setup, or add shared database reset/migration, clone, or connection behavior. The acceptance run remains conditional on parent confirmation of the guard contract and provision of the dedicated PostgreSQL runtime prerequisite; no feature-gate pass is claimed.

**Report-query compatibility fixture correction and latest report gate (2026-10-08):** The latest recorded report export test run is **3 failed / 21 passed / 291 assertions** (`artifact://665`), not all-green. This run supersedes earlier report gate runs (`artifact://593` at 4 failed / 20 passed / 208 assertions). Reviewer-approved scope permits test-local, persisted historical report data solely to exercise legacy-compatible report query filters and cycle selection. It does not authorize changing providers, eligibility semantics, or using those rows as evidence of current domain transitions, a finalized result, or canonical `READY` proof. The report tests must retain real providers and current capability/Kit eligibility gates, while isolating unrelated OMR material dependencies to query tests only. Current observations do **not** establish the required four operational report outputs or close the 1C gate; the full 4-pair gate remains **OPEN** and canonical 1B remains **BLOCKED**.

Review of the three failures in `artifact://665` (`tests/Feature/Reports/ReportControllerExportTest.php`) grounded the exact test-fixture defects without production changes:
1. **Passing-report Word export PDF reference check (line 422):** In the passing-report test, the DOCX export assertions succeeded on actual applicant reference codes and names (`RPT-CURRENT-001`, `RPT-CURRENT-002`, `Mara CurrentOne`, `Noel CurrentTwo`, `91`), confirming provider and repeating row data. However, the subsequent PDF export assertion failed: the heading marker `PASSING_DOCX_PDF_MARKER` was present in the PDF text, but the applicant reference codes and names were absent. The test fixture `reportWordTemplateBytes()` defined an A4 portrait section (~9,026 twips printable width with 1-inch margins) but assigned 2,000 twips per column across 10 repeating columns, producing an oversized 20,000-twip table in ~9,000 twips printable area (and the course-quota fixture similarly requested 16,000 twips). While this fixture table geometry is objectively oversized, the exact clipping/wrapping mechanism is not proven as root cause because `artifact://665` truncated the extracted text as “29 more lines” and retained no PDF artifact. Test-only geometry table fake staff readability must be fixed by fitting the repeating table within page printable margins; do not drop PDF reference assertions or weaken checks to a header marker.
2. **Operational report audit cycle assertion (line 472):** The assertion failed expecting `academic_cycle_id = 1` in the audit payload, but got `2`. The test performed a foreign-cycle export (cycle 2) immediately before the current-cycle export (cycle 1), then retrieved the audit receipt using `AuditEvent::query()->where('event_type', 'reports.export_downloaded')->latest('created_at')->firstOrFail()`. Because `audit_events` uses second-resolution timestamps and `RecordAuditEvent` assigns random `Str::uuid()` identifiers, timestamp/UUID ordering is non-deterministic and retrieved the foreign-cycle receipt. The correction is per-PDF identity correlation: query and correlate each export audit receipt by actual actor, known template ID, format `'pdf'`, and exact response digest (`rendered_pdf_sha256 = hash('sha256', $pdf)`), asserting one matching receipt with exact cycle/filter metadata with zero timestamp or UUID order assumptions.
3. **Course quota Word template reopened analysis checksum assertion (line 680):** In the course quota Word save/reopen test, `documentAnalysis.source_checksum` did not match `$template->sourceChecksum()` (`a8c55366...` vs `f8b69a45...`). Byte document SHA and composite template source checksum are distinct contracts: `ReportTemplateController::edit` supplies `documentAnalysis.source_checksum` from `document_checksum` (the SHA-256 of uploaded raw DOCX bytes, matching `hash('sha256', $bytes)`), whereas `ReportTemplate::sourceChecksum()` computes a composite hash of the template definition (surface, mode, source kind, document checksum, rendered/builder content, page settings). The test must assert reopened analysis matches the byte hash and persisted `document_checksum`, while separately asserting composite `sourceChecksum()` stability and correlated export audit assertions. Production analysis metadata must not be changed to the composite digest.

Production source `ReportController`, queries (`PassingReportDataQuery`), providers, and scoring policy remain unchanged. These are source-faithful QA fixture corrections, not production data or provider changes. No all-green status or export acceptance is claimed until parent proves an actual run. The full 4-pair gate remains **OPEN**, old-row compatibility is preserved, and canonical 1B remains **BLOCKED**. No runtime commands, gate formatters, or master-reference closure are authorized.
Separate bounded evidence: parent producer A/G36 recorded **378 passed**; four frontend suites recorded **68 passed**. These results do not establish all-feature UI acceptance. Canonical 1B remains **BLOCKED** pending the genuine institutional package; the user authorized independent continuation, not a fabricated canonical result. No new credentials, migrations, runtime proof, or master-reference closure is asserted.

## Current status: IN PROGRESS — independent 1C work authorized; overall acceptance OPEN

### Provenance withdrawal of prior runs
Prior runs had snapshot edits and fixed-project re-use which compromised clean-run provenance; their observations (3 transport passes, paint BLOCKED, builder operational compiler mismatch, result-word queue wait) are **diagnostic observations only**. All prior runtime evidence is retained solely for diagnostics and does not constitute acceptance or proof of a clean run.

### Reviewer diagnosis
1. **Builder operational export 422:** caused by a compiler identity mismatch (`result-sheet-builder-2` vs `document-blueprint-1`). Report operational builder templates were incorrectly compiled or verified against the result-sheet compiler identity rather than the operational report blueprint compiler identity (`DocumentBlueprintCompiler::COMPILER_VERSION = 'document-blueprint-1'`). Fix has been implemented in fixtures/compiler binding.
2. **Result-word queued preview:** caused by missing worker consumption during capture because queue drain ran before the rendering jobs were enqueued. Bounded worker drain must be sequenced after job dispatch.
3. **Native browser paint:** remained **BLOCKED** across all cases in the headless Chromium capture harness (no PDF viewer plugin / canvas rasterization in the isolated headless environment).

### Authority and current gate status
No master checkpoint is closed and full acceptance is NOT claimed. All acceptance tasks remain open or blocked:

1. **Gate 1A — result Word current PDF + painted Stage 3: OPEN**
   - Transport queue fix and native paint pending. Word-reopen case and worker drain sequence must be verified; native paint remains unpainted/blocked in headless browser.
2. **Gate 1A — result Builder, passing report, course quota transport: PASS observed diagnostically; paint BLOCKED**
   - Three transport passes observed diagnostically; browser iframe paint remained BLOCKED across all cases. Clean-run verification required.
3. **Gate 1B — canonical result PDF: BLOCKED**
   - Blocked on missing approved institutional norm, instrument, or Test Kit authority. Manual QA, fabricated data, or release shortcuts are strictly forbidden. Tasks 1B.2–1B.5 remain explicitly blocked.
4. **Gate 1C — report operational exports: OPERATIONAL MATRIX PASS / FULL GATE 1C PARTIAL & OPEN**
   - Reviewer-certified clean operational runs (`recovery-clean-docx-20261008` and `recovery-clean-builder-20261008`) verified all 4 operational pairs as PASS (real PDF downloads, layout markers, non-zero rasters, DOCX and CSV downloads, BSIT program filters, matching export audit receipts, and opposite-office HTTP 403 denials).
   - Builder audit receipts explicitly pin `document-blueprint-1`.
   - While the operational export matrix is certified PASS, full gate 1C remains PARTIAL/OPEN: tasks 1C.2 and 1C.4 require preview/save/reopen integration across all four report paths and broader foreign-resource authorization coverage not established by these export-only runs.

Ordinary recovery 1A/1B/1C does not close notice authority 2A/2B (`notice-template-studio-document-bridge` retains its own lifecycle and acceptance). Master reference checkpoints remain open until clean end-to-end verification.
## Execution and closure boundary

The 1A/1B/1C evidence obligations remain intact. The selected independent 1C report-PDF consumer repair may execute before 1A or 1B closure only after corrected isolation prerequisites are verified; it is not 1C acceptance until its complete required source/surface matrix and authorization/filter/audit evidence pass. 1A paint and canonical 1B.2–1B.5 remain open or blocked as stated above. No execution ordering exception closes a gate or the overall feature.

## Proposed fixture and identity contract — not yet generated

The only fixture IDs, routes, URLs, source/template digests, actor names, passwords, MFA material, and applicant/reference values that may be used are those from the exact new isolated run's private `fixture.json` manifest. Read the manifest; do not assume, copy, or attempt shared database credentials such as known `.test` accounts. Use real staff authentication/session/CSRF/MFA behavior where required; no guard/session/authentication bypass.

The 1A fixture plan has four distinct inactive source templates and visible markers: result Word/DOCX, result builder, `passing_report` Word/DOCX, and `course_quota_qualifiers` builder. Use the existing result DOCX fixture helper for result Word and construct report Word from the exact surface placeholder catalogs. Build each builder from that surface's current default blueprint and compiler, not a partial hand-authored geometry. The fixture manifest must identify real source bytes, saved blueprint digest, markers, assigned synthetic actors, login credentials, and feature routes.

The 1B canonical attempt is a separate fixture state and is **not yet established**. It must be created using existing authoritative domain prerequisites and Actions/factories. Do not create a ready result directly, invent profiles/norms/scores, skip actual grading finalization, use release as a shortcut, or call `release.store`. If current instrument/scoring prerequisites cannot be satisfied, record the precise missing prerequisite and leave the canonical gate blocked. Historical unbound examples can support only an explicitly labelled compatibility case.

For 1C, if current operational selection requires an active source, a test-only active row may be the isolated starting state in the fresh private database; it is not an activation feature and must not be produced by calling an activation route. Record the starting selection and its source checksum in the manifest. No existing shared active template may be changed.

**Do not run** `DatabaseSeeder::testSeeders()`, broad result/report template seeders, `db:seed`, `foundation:reset`, `migrate:fresh`, shared DB/storage clone/reset, any activation route, release/delivery action, email send/resend, provider/model call, or unrelated service cleanup. Initialize only the new empty fixture database with additive migrations after safety preflight.

## Proposed isolation design — parent must verify before launch

The current proposal uses a standalone service with the existing `nexiam-system-app` image and no build, image pull, dependency install, dependency on app/queue/DB, or inherited shared app volume. It must be `network_mode: none`, source read-only, and use private writable tmpfs for storage, bootstrap/cache, and temporary/converter files plus a unique evidence-only writable host bind. Do not use an `internal: true` network as a substitute: the reviewer rejected that option because Docker internal networks may still reach gateway/host services. The proposed raw relay is the only browser bridge: host stdlib proxy bound to a new `127.0.0.1` port forwards bounded raw HTTP bytes over `docker compose exec -T` to a PHP relay whose only destination is container loopback `127.0.0.1:8000`. It must preserve binary PDFs, multipart bodies, cookies/CSRF/session behavior and correct framing, reject foreign Host/Origin/CONNECT targets, bound size/time/concurrency, and never silently truncate a download.

The proposed private environment must hide the shared source `.env` and explicitly provide synthetic application secrets, testing mode, empty external DB credentials, private file session/cache, a private SQLite **file** shared only by the owned app and bounded worker, array mail, fake Xiam gateway, and disabled OMR worker. Set supported `LARAVEL_STORAGE_PATH`, not an invented storage variable. Preflight must fail closed before migration/fixture writes if any effective DB/storage/cache/session/queue/mail/gateway/mount/network/evidence path is shared or unexpected, or LibreOffice/Poppler is unavailable. No shared `public/hot`; if a changed frontend needs a current build, use a unique run-owned build directory mounted read-only.

The ordinary Playwright configuration points to the shared `:18000` origin and parallel execution. It is not acceptable here. Parent Chromium must use only the exact temporary loopback scheme/host/port, block external requests and service workers, reject out-of-origin redirects, and run cases serially. If the actual browser cannot paint native PDFs, record paint as **BLOCKED**; do not install a viewer or substitute a standalone raster for a painted iframe.

Proposed supporting paths (not part of this five-file documentation assignment and not verified by this handoff):

- Harness: `system/compose.document-recovery.yaml`; `system/bin/document-recovery.php`; `system/bin/document-recovery-relay.php`; `system/bin/document-recovery-proxy.py`; `system/tests/Support/DocumentRecoveryFixtures.php`.
- Browser capture: `system/bin/capture-document-preview.mjs`; `system/tests/browser/document-preview-transport.spec.ts`; `system/tests/Support/DocumentPreviewTransportFixture.php`.

## Superseded command proposal — do not execute

The command sequence retained in the original proposal is obsolete: in particular, its `serve` auto-initialization and missing run arguments do not match the corrected harness contract above. No current executable command line is recorded here because exact current arguments and paths have not been supplied as verified evidence. Do not reconstruct them from this historical proposal. The current reported sequence is only: idle preflight twice → initialize once → supervised `serve` → capture using manifest v2 and run-owned exact-source-hash build → explicit bounded drain. Do not infer credentials, identifiers, ports, or paths.

## Evidence ledger and current gate status

Evidence paths reported: `/tmp/nexiam-evidence-diag` (older mixed-run diagnostic material; non-acceptance) and the current immutable capture (source/build identity stable; 173.29 seconds; exit 2). The current capture recorded three transport passes and one blocked Word-reopen case; paint is blocked for all cases. Earlier pre-403/post-200 result Word evidence remains historical scoped evidence, not 1A closure.

Any continuing private run must record its manifest/run identity and source/served-asset hashes, request/response and job timelines, current PDF response bytes and iframe paint for each case, save/reopen/PNG evidence, report-provider/filter/audit evidence, and zero release/send/handover assertions. Do not publish credentials.

| Gate | Status | Evidence / remaining condition |
|---|---|---|
| Corrected harness contract | PARTIAL | Reviewer-corrected contract: network-none, owned compose project propagation, source-identity exclusions reconciled (`vendor/pestphp/pest/.temp`), idle parent preflight, supervised serve, bounded worker drain. Clean run pending. |
| 1A result Word current PDF + painted Stage 3 | OPEN | Queued preview caused by premature drain before job enqueue; transport queue fix and native paint pending. |
| 1A result Builder, passing report, course quota transport | DIAGNOSTIC PASS / PAINT BLOCKED | Three transport passes observed diagnostically in prior runs; native browser paint BLOCKED across all cases. |
| 1A complete four-case matrix / causality | OPEN | Prior runs compromised by snapshot edits / fixed project re-use; clean-run provenance pending. |
| 1B result Word/builder save-reopen + current PNG | PARTIAL / NOT ACCEPTED | Word save/reopen observed diagnostically; both source modes and current versioned PNG evidence not established. |
| 1B domain-valid canonical frozen result PDF; zero physical handover/release/send | BLOCKED | BLOCKED on missing approved institutional norm, instrument, and Test Kit authority. Direct binder lacks instrument-version FK. No fabricated canonical proof. |
| 1C report operational exports (DOCX + Builder PDF matrix) | CERTIFIED PASS | Reviewer-certified clean runs (`recovery-clean-docx-20261008` & `recovery-clean-builder-20261008`): 4 operational pairs PASS for PDF/DOCX/CSV with matching audit receipts (`reports.export_downloaded`), BSIT filtering, opposite-office 403, and builder receipts pinning `document-blueprint-1`. |
| 1C full gate (preview / save-reopen / foreign authz) | PARTIAL / OPEN | Operational export matrix certified PASS; tasks 1C.2/1C.4 preview/save/reopen and broader revoked/insufficient/foreign-resource authz coverage remain OPEN. |
| Existing Word DOCX, CSV/Excel/provider compatibility | OPERATIONAL MATRIX PASS / REGRESSION OPEN | Real DOCX, CSV, and PDF export values verified in clean runs; overall full compatibility regression remains OPEN. |
| Latest domain gate evidence | FAIL / NOT ACCEPTANCE | `artifact://326`: 2 failed, 13 passed, 124 assertions; not all-green. Native-bundle private version path consumer mismatch belongs to OMR owner. |
No staff/applicant credentials, run IDs, template IDs, result IDs, or new runtime verification are asserted. Obtain them only from an actual run's manifest/evidence.
## Build evidence — source changed during build; diagnostic only

The isolated run reported a successful build taking **65.73 seconds** and producing **7,447 modules** at `/tmp/nexiam-build-preview-review-20261008-1348`. Its build digest is `c0c43036092699f3661a376be4a420358323713d479ffe8dd515f63bd2064d5c`. The included-source digest before the build was `c3b914e58b99a97c4fea5c77325207b9c113c43690a303fa1240c1b27e55759c`; after was `a1ce0a447e92b155fddbc0f4695eb4f7ca170c926a4838fb4b696509a3b3b905`.

Because those source digests differ, the run is **SOURCE_CHANGED**, not an acceptance result. The before-map is unavailable, so this evidence does not identify or attribute which included files changed. Do not claim the build proves an exact-source snapshot or that its output corresponds to a known complete source map. Retain it as diagnostic evidence; do not retroactively attribute changes.

For the next diagnostic build, capture and retain the complete included-source map at both boundaries and associate the build output with that immutable input snapshot. Do not repeat a build when its included source is unchanged merely to refresh evidence. This build does not change any feature gate: diagnostic testing remains in progress, and it does not establish acceptance or feature closure. No master-reference update, credentials, or runtime changes are authorized by this evidence.
## Immutable diagnostic preparation and build — runtime blocked; acceptance not run

Exact run identity: `immutable-preview-20261008-1405`. Parent immutable snapshot preparation is **READY**, completed in **35.92 seconds**: the complete included-source map was captured before and after and remained stable; its exact source/snapshot SHA-256 is `25744d5cd19bfc8c6712c5a485db5b44151ee68cff47e0a3351746d2b549a8aa`. Snapshot root: `/home/user/nexiam-input-immutable-preview-20261008-1405`; evidence root: `/home/user/nexiam-evidence-immutable-preview-20261008-1405`; build root: `/home/user/nexiam-build-immutable-preview-20261008-1405`; relay port: `18102`.

The single immutable-snapshot build completed successfully in **59.35 seconds** (61.4 seconds wall time), with warnings, and produced digest `a2f3ff250e513b92290b99c9961a4668eed148c27bf61740a7c8dc406ef7f7c1`. This build is tied to the stable exact source hash above; it is diagnostic preparation evidence, not feature acceptance.
Compose was pointed at the correct read-only immutable snapshot/build with the synthetic environment and `network_mode: none`. Runtime startup is **BLOCKED** because the actual OCI storage mountpoint is absent in the snapshot; this is a mountpoint/setup blocker, not a feature failure. Reviewer `agent://FinalImmutableSnapshotGate` authorized only a bounded repair: create empty excluded `storage`, `bootstrap/cache`, and `public/build` mountpoint directories in the existing owned snapshot, after validating provenance and exact source-map/hash equality. That repair is pending; no new build is needed. Do not create `system/tmp` (`/tmp` is a container-image tmpfs mount). No runtime acceptance, fixture initialization, listener, or browser capture is claimed.

The snapshot is an immutable copy of included source only, never a database or storage clone. Exclude exactly generated/runtime paths `storage`, `bootstrap/cache`, `node_modules`, `public/build`, `.git`, and `docker/jitsi/config`; retain vendor and all other included source/configuration/fixtures, and skip symlinks. Replace only `.env` with the synthetic environment; never read or copy the original private environment. Do not copy database contents, storage state, shared private environment, or generated conferencing state. Preserve complete per-file included-source maps and digests before and after snapshot capture and before and after the single build. Keep the snapshot source read-only to the run; use already installed dependencies only, with any build scratch confined to the run-owned excluded dependency area. Keep evidence and build outputs outside the snapshot root. The prior `/tmp/nexiam-build-preview-review-20261008-1348` result remains `SOURCE_CHANGED` diagnostic evidence and is not rebound to this snapshot.

The parent-reviewed setup used the owned snapshot—not the mutable workspace—as Compose working/source root and the served `/var/www/html` tree; owned capture/relay copies ran from that snapshot's `system` directory. Compose was network-none with read-only snapshot/build mounts and synthetic environment. Startup is blocked only by the absent actual OCI storage mountpoint; no feature behavior was exercised. Reviewer-approved bounded mountpoint repair remains pending. Do not copy the modified live preparer into the frozen snapshot.

### Source identity sensitive-input boundary

The source copier and PHP/JavaScript source-digest producers use the same pre-read exclusions: retain the six generated/runtime directory exclusions above; omit direct `database/*.sqlite*` files; omit private `.env` and `.env.*` basenames except the synthetic root `.env` and exact `.env.example` / `.env.example.write` templates; omit `auth.json` and exact `docker/jitsi/.env-provision.lock`. The known omitted paths, when present, are `database/database.sqlite`, `database/docs.sqlite`, `.env.pgsql`, `.env.sqlite.orig`, `auth.json`, and `docker/jitsi/.env-provision.lock`. Omission records contain path and reason only, never private-file hashes or sizes.

The synthetic root `.env` is always included from the approved synthetic overlay, including when the original is absent or a symlink; the original is never read. Source identity remains the globally sorted compact ASCII JSON `{path: sha256}` digest, with the rich per-file map retained separately. Build hashing is unfiltered and unchanged. This policy edit does not create a snapshot or run, alter the four capture cases or their bytes/paint criteria, close any feature gate, or claim acceptance.

Before claiming outputs, the preparer must resolve physical canonical paths and reject repository aliases, existing output aliases, and nested/overlapping snapshot, evidence, and build roots; retain claim/failure provenance if a claim partially succeeds. Build dependencies must be copied from the existing installed `system/node_modules` into the run-owned snapshot without installation or manifest-based dependency reconstruction. Exclude `.vite` and `.vite-temp` scratch, preserve executable modes, and materialize relative `.bin` symlinks only when their resolved targets remain inside the original dependency root. These are pre-launch requirements, not evidence that preparation or a run occurred.

This earlier immutable preparation/build record is distinct from the newer capture summarized at the top. The current capture had three transport passes and one blocked Word-reopen case, but no case painted; this is partial diagnostic evidence, not feature acceptance. The domain gate remains 2 failed, 13 passed, 124 assertions (`artifact://326`). No credentials, feature completion, master-reference closure, or task completion are asserted; OpenSpec acceptance tasks remain open.

## Reviewer-certified operational report clean runs (2026-10-08)

Independent reviewer audit (`agent://EvaluateCleanOperationalRuns`) certified clean execution across two isolated, dedicated-port operational runs:

### 1. DOCX operational suite: `recovery-clean-docx-20261008`
- **Project & network:** `nexiam-recovery-clean-docx`, port `18107`, isolated evidence root `/tmp/nexiam-clean-docx-ev`.
- **Passing report DOCX pair:** PASS. Layout marker verified, raster 119,533 bytes. Real downloads succeeded (PDF, DOCX, CSV).
- **Course quota DOCX pair:** PASS. Raster 116,269 bytes. Real downloads succeeded (PDF, DOCX, CSV).
- **Filtering & security:** BSIT program filtering confirmed on applicant rows; expected CSV headers verified; opposite-office cross-tenant requests denied with HTTP 403.
- **Audit receipts:** Matching `reports.export_downloaded` audit event receipts recorded with actor, cycle/program filters, source checksum, and filtered PDF digest.

### 2. Builder operational suite: `recovery-clean-builder-20261008`
- **Project & network:** `nexiam-recovery-clean-builder`, port `18108`, isolated evidence root `/tmp/nexiam-clean-builder-ev`.
- **Passing report builder pair:** PASS. Raster 61,801 bytes. Real downloads succeeded (PDF, DOCX, CSV).
- **Course quota builder pair:** PASS. Raster 64,152 bytes. Real downloads succeeded (PDF, DOCX, CSV).
- **Filtering & security:** BSIT program filtering confirmed; opposite-office cross-tenant requests denied with HTTP 403.
- **Blueprint compiler identity:** Audit receipts explicitly pin `document-blueprint-1` compiler version (resolving earlier compiler mismatch).
- **Audit receipts:** Matching `reports.export_downloaded` audit event receipts recorded with actor, cycle/program filters, source checksum, and filtered PDF digest.

### Strict scope and gate boundaries
- **Gate 1C Operational Export Matrix:** Certified **PASS** for all 4 operational pairs.
- **Full Gate 1C Status:** Remains **PARTIAL / OPEN**. Tasks 1C.2 and 1C.4 require preview/save/reopen integration across all four report paths and broader foreign-resource authorization coverage not established in these export runs.
- **Gate 1A Status:** Remains **OPEN**. Result Word transport jobs queued, downloads returned 409, and native browser iframe paint remained BLOCKED across all four transport cases.
- **Gate 1B Status:** Save/reopen/PNG remains **PARTIAL / NOT ACCEPTED**, and canonical 1B.2–1B.5 remain strictly **BLOCKED** on institutional norm/instrument/Test Kit authority.
- **Overall Recovery & Acceptance:** Both run summaries retain `feature_acceptance: false` and overall recovery remains diagnostic / feature acceptance **OPEN**. Notice gates 2A/2B and master reference checkpoints remain open.

## Clean final preview recovery run — `recovery-clean-final-20261008` (2026-10-08)

The clean final run used Compose project `nexiam-recovery-clean-final`, port `18110`, and evidence root `/tmp/nexiam-clean-final-ev`. It supersedes the earlier diagnostic/blocked capture summaries above for the four-case 1A transport and native-paint observations; it does not close the overall feature or master checkpoint.

### 1A four-case transport, document, and paint matrix

| Case | Transport | Native iframe paint | Save/reopen | PNG | PDF |
|---|---|---|---|---|---|
| `result-builder` | PASS | PASS | PASS | PASS | PASS |
| `passing-report-word` | PASS | PASS | PASS | PASS | PASS |
| `course-quota-builder` | PASS | PASS | PASS | PASS | PASS |
| `result-word` | PASS | BLOCKED | PASS | PASS | PASS |

All four transport paths passed. For `result-word`, on-demand queue draining processed jobs 1 and 2, both settled to `ready`, and the PDF download returned HTTP 200 with valid PDF signature and bytes matching `file_checksum`. Its iframe navigated successfully to the PDF endpoint (`iframe_http=PASS`). Save/reopen passed after an inactive save, and the reopened template persisted with the expected checksum. The index thumbnail was generated and verified; LibreOffice Word conversion succeeded (`word_converter=PASS`). `pdf_bytes_hash_marker` and native paint remain BLOCKED for this case because Chromium wraps the top-level iframe navigation in its internal PDF embedder document.

Native painted iframe rendering is therefore proven for three cases, not blocked across the matrix: `result-builder`, `passing-report-word`, and `course-quota-builder` each painted visible PDF content with contrast edges. Headless Chromium's inability to paint PDFs is disproven for these cases when `chrome://resources` is unblocked. Do not generalize this paint result to `result-word`, whose internal embedder wrapper remains the specific blocker.

### Operational DOCX exports and gate boundaries

The operational report DOCX suite passed across both pairs (passing-report and course quota), with matching audit events, BSIT filtering, and the expected opposite-office HTTP 403 denial.

- **Gate 1A transport:** PASS, 4/4 cases.
- **Gate 1A native paint:** PASS, 3/4 cases; `result-word` paint and `pdf_bytes_hash_marker` remain BLOCKED as described above.
- **Gate 1B canonical result PDF:** BLOCKED pending approved institutional norm, instrument, or Test Kit authority. The preview matrix is not canonical-result evidence and does not authorize fabrication or release shortcuts.
- **Overall recovery / master checkpoint:** OPEN. This clean run does not close the master checkpoint or full feature acceptance; unrelated and remaining OpenSpec acceptance tasks remain governed by their existing scope.

## Final clean recovery run — `recovery-clean-final-20261008` (2026-10-08)

This final clean run used Compose project `nexiam-recovery-clean-final`, port `18110`. It supersedes earlier recovery-run outcomes for the cases and checks listed here; it does not close the overall feature or master checkpoints.

### 1A transport and native painted iframe results

- **Transport: 4/4 PASS.** All four paths completed, including `result-word`'s on-demand single-flight queue drain: the queued work settled and the HTTP 200 PDF download matched its recorded checksum.
- **Native painted iframe: 3/4 PASS.** `result-builder`, `passing-report-word`, and `course-quota-builder` each showed valid rendered content with visible contrast edges. `result-word` transport/download succeeded, but its native iframe paint remains blocked by Chromium's internal PDF embedder wrapper.

### ResultSheet template tests

`ResultSheetTemplateTest` and `ResultSheetTemplateDraftTest`: **29 passed / 179 assertions**.

### Report template and export tests

`ReportTemplateSetupTest` and `ReportControllerExportTest`: **24 passed / 500 assertions**.

### Operational report exports

The certified 4-pair operational report matrix is **PASS** across DOCX and Builder runs: passing-report and course-quota pairs both passed. The runs retained matching immutable audit events. This operational export result does not claim broader report preview/save-reopen or authorization coverage beyond the tested matrix.

### Explicit gate status

- **1B canonical results remain BLOCKED** pending approved institutional norm/instrument/Test Kit authority. No canonical result may be fabricated or substituted.
- Master checkpoints remain **OPEN**; this clean run does not claim overall feature acceptance.
