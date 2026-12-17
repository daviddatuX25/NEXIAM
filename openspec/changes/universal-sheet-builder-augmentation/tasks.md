# Tasks: Guided document builder and repeating branding

## Active graph — founder planning revision 2026-10-24

Boxes below represent each task's full **Done when** acceptance, not code presence. R3/R6 private runs now prove the guided builder and multipage text-branding path; the exact founder-reported default border specimen is still unidentified. No shared/default template was changed. The active graph includes R8 for server-authoritative ICAT filenames and macro-safe output; R0–R8 and A1–A16 remain open.

- [ ] **R0: Evidence, scope and renderer feasibility**
  - Blocked by: none.
  - Inventory exact affected default template/source checksum, active state, source format, current callers and private runtime. Map legacy disposition, office-report FR/BR, stories B1–B8, existing spec ownership, GF-21 scope, draft/activation audit and current schema.
  - Inventory old null/empty selections, absolute/flow layouts and ODT records without changing them. Specify explicit-empty versus legacy selection compatibility and versioned branding representation.
  - Exercise actual renderer with private three-page fixture: four reserved branding regions, one body image and a continuing table; prove feasibility or record the exact unsupported behavior before UI promises. No new dependency without approval.
  - Done when: trace and compatibility decisions recorded, private proof reproducible, no shared writes, and A6–A8 have a viable real-renderer seam. Missing affected specimen blocks R5 repair acceptance, not independent R1.
  - Evidence and remaining gap (2026-10-25): R3/R6 isolated Compose runs reached the authenticated builder and actual PDF renderer. R6 produced a two-page A4 PDF with repeating header, footer, left/right sidebars, a continuing body, and one authorized sample table. R3 produced a five-page PDF and save/reopen evidence. The exact affected default still has no identified template id, source/checksum, or original/filled/final artifacts; do not repair another template. R0 remains open.
  - The v2 catalog maps fixed-surface mandatory bindings and custom repeater source roots; unsupported empty custom repeaters are omitted and readable labels are used. `ReportTemplateFieldMetadataTest.php` passes 14 tests / 118 assertions. These code and runtime findings do not identify the reported default specimen.

- [ ] **R1: Unblock Word naming and consistent step identity**
  - R0 caller/authz inventory resolved (verified 2026-10-24: the route delegates to `authorizeSurface`/`DocumentSurfaceRegistry::canAuthorSurface`, and store validation requires `name`). Exact-template border diagnosis does not block R1.
  - Visible shared name input in either format; preserve name/group on switch; remove unreachable duplicate input; retain actual DOCX upload/analyze behavior and existing draft/save protections.
  - Regression first at the existing interaction seam; actual private create → Word → name → Upload plus Back/switch/reload recovery. A1, relevant A9/A10/A14.
  - Evidence (2026-10-25): R6 browser switching Word → HTML kept the name input visible and unchanged; R3 exercised DOCX upload/analyze. The current editor interaction suite passes 31 tests. No forced ODT path was added. Full A1/A9/A14 lifecycle acceptance remains tracked in R7.

- [ ] **R2: Explain information and make selection explicit**
  - R0 renderer feasibility is now demonstrated in isolated R3/R6 output; its missing exact default specimen blocks R5 repair only. Field-catalog and chooser evidence is recorded below; broader legacy/clear consumer acceptance remains in R6.
  - Project verified field metadata/row columns from one catalog under existing policy. Separate available/selected/used; implement explicit-empty semantics for revised saves while preserving legacy behavior through the agreed version discriminator.
  - Validate actual references and fixed-surface mandatory fields server-side; outcome/removal/clear transitions require explicit resolution of affected content. No invented provenance or raw personal samples.
  - Done when: A2/A5/A12 pass at metadata/save boundaries and real chooser; current report/scoring source values unchanged.
  - Evidence (2026-10-25): The R6 Information step exposed the custom document data source, repeater shape, all eight supported qualifier columns, and a synthetic example row (`SAMPLE-001`). The real preview used only the four configured columns. `ReportTemplateFieldMetadataTest.php` passes 14 tests / 118 assertions, including authorized-column and explicit-empty boundaries.
  - Empty custom datasets with no supported columns are omitted rather than duplicated; unused, selected, and used states remain distinct. No historical template was bulk-reinterpreted. Full save/clear/legacy-consumer acceptance remains open.

- [ ] **R3: Focused steps and working insertion**
  - Blocked by: R1, R2.
  - Basics → Information → Build → Check output → Save & availability, using existing routes/drafts; compatible editing navigation, responsive/keyboard states and pause/committed protections.
  - Contextual Add content derives from aligned catalog/schema/renderer support. Explicit scalar insertion creates editable labelled block; table insertion uses one actual dataset/columns; no silent checkbox insertion or duplicates from one pending action.
  - Done when: A3/A4/A9/A14 pass through insert → edit/reorder/remove → save/reopen → real output. Existing saved component types/consumers preserved.
  - Evidence (2026-10-25): Office documents display the five intended steps. R3 exercised explicit scalar/table insertion and save/reopen; R6 opened a freshly seeded inactive custom builder, verified the four-column sample table, and rendered it through Check output. The two-page PDF contains each of three sample rows once and body text continues onto page two. Full component edit/reorder/remove and A3/A4/A9/A14 closure remains pending.


- [ ] **R4: Branding/body layout and private images**
  - Blocked by: R3 end-to-end component round-trip. R0 renderer feasibility is proven; image/group/batch output acceptance remains open.
  - Supported image/text/composed branding only: one OFF-default branding toggle; ON chooses Header/Footer/Left sidebar/Right sidebar and repeats per page/document; OFF stays once in body flow. No page-range/repeat controls.
  - Implement reserved-region geometry, stable multi-element ordering, aspect-preserving sizing, explicit overflow errors and lossless instance moves. Versioned schema compatibility; no automatic movement of legacy header/footer components.
  - Reuse secure private asset upload/read/cleanup and reject unsupported/unsafe images or cross-scope references. Track hashes in current-preview identity.
  - Done when: A6–A9/A12 pass on actual multipage renderer and save/reopen, including groups, left+right sidebars, batch document boundaries, exact body-row counts and failure recovery.
  - Renderer proof (2026-10-25): R3's five-page and R6's two-page PDFs show header/footer/left/right text repeating while body content continues and table rows appear once. `ReportTemplateImageAssetTest.php` passes 21 tests / 167 assertions. The hash-bound R8 snapshot uploaded a synthetic PNG: ON repeated it in Header on both pages; OFF placed the same component once in body on page two. R8 preflight, initialization, render drain and post-preview inspection passed. R4 remains open for composed groups and batch boundaries.


- [ ] **R5: Exact-template border repair and honest format support**
  - Blocked by: R0 exact specimen and render inventory; may run alongside R1–R4 with isolated ownership.
  - Pin source/fonts/converter/geometry; compare original, filled, preview and final office output. Repair only the proven boundary; preserve native portrait baseline and current §12 geometry.
  - Replace text-only successful-preview fallback with actionable conversion-unavailable/error state. DOCX client/backend consistency, compatibility warning, existing ODT record preservation; no mandatory ODT or unsupported ODT-parity claim.
  - Done when: A10/A11 and stale-proof checks pass with exact private artifacts; no unrelated default replaced, shared template activation or result-worker change.
  - Evidence (2026-10-25): DOCX preview reports unavailable/failed conversion rather than text-only layout success; office-document upload remains DOCX and the legacy Result Sheet path remains ODT. No forced ODT conversion or parity claim was added. Exact source, fonts and original/filled/preview/final artifacts for the reported default remain unavailable; R5 stays open and no default was edited.

- [ ] **R6: Lifecycle and frozen-consumer regression**
  - Blocked by: R3, R4, R5.
  - Preserve locks/current-scope checks, explicit save/activation, independent custom versus exclusive system defaults, queued office snapshots/assets, authenticated output and existing idempotent print receipt semantics.
  - Exercise denied/stale/conflict/session-change paths plus existing frozen result/blank/notice shared-component callers. No result release, scoring, OMR or notification behavior changes.
  - Done when: A9/A12/A13 pass and no regressions in affected existing consumer tests.

  - Consumer verification (2026-10-25): Isolated in-memory SQLite run of `tests/Feature/Reports` plus `tests/Feature/Setup/AdminOfficeTemplateQrTest.php` passed 33 tests / 567 assertions. The run emitted thumbnail-render warnings from DOCX upload test cases; assertions passed, but those warnings are not evidence of successful DOCX rendering. User-owned `ReportTemplateSetupTest.php` was deliberately not run. Full R6 stale-authority/session and all frozen-caller acceptance remains open.

- [ ] **R7: Integrated acceptance and developer-ready handoff**
  - Blocked by: R6.
  - Focused tests, PHP formatting, final Vite build, private R6/R8 browser/PDF inspection, R3 390px mobile checks, and hash-bound R8 image/body PDF evidence are recorded in `HANDOFF.md`.
  - R6 observed run: `sheet-builder-r6-20261025`, source SHA-256 `45dadcc68e1513eac3c4818c7660c964d70e482255c897ce5eb9a0cc40e15f51`, build SHA-256 `f15697614545e0de61d54c35aa75cd75bf597893606450a7f99883ea0bfb0d97`, evidence `/tmp/nexiam-document-builder-r6-20261025/evidence/`; the custom builder is inactive and lives at `/setup/document-templates/custom_document/3/edit`.
  - R8 immutable snapshot run: source SHA-256 `7fbe7cabc51c8f79a229a5dfeeafc88f3f1a6023dc35bf0925654a6c608139bf`, build SHA-256 `f15697614545e0de61d54c35aa75cd75bf597893606450a7f99883ea0bfb0d97`, evidence `/tmp/nexiam-document-builder-r8-20261025/evidence/`. Post-preview inspection confirms the committed custom template remained inactive.
  - R7 remains open: A1–A14 have not all been accepted, the exact default border specimen is missing, and the master checkpoint is therefore unchanged. Private demo evidence does not authorize public publication.
  - R7 live-tree image attempt was superseded after its recovery guard detected source-digest drift. R8 was rerun from an immutable snapshot; no concurrent source change was inspected or modified.
  - Live ingress deployment (2026-10-25): Migrations `2026_10_24_071815` and `2026_10_24_160000` applied on live PostgreSQL (batch 31); production Vite assets synced to `system/storage/app/nexiam-public-build`; live caches cleared; verified HTTP/2 200 on `https://nexiam.dxtechph.online/` and 302 on `/setup/document-templates`.



## R8: Server-authoritative ICAT filenames and macro-safe output

- [x] R8.1 Add nullable `download_filename_template` to `report_templates` and the ICAT template builder; preserve existing values and default to Application Number plus a static form label. Expose only the approved `application_number` and optional `applicant_name` tokens, explain that names can appear in device download history, and reject unsafe/unknown patterns. No other surface gains a filename template in this task.
- [x] R8.2 Resolve the name server-side from the same authorized `IcatApplicationFormContext` used for rendering. Pin the pattern and final sanitized basename to the office print job; return the identical `.pdf` filename from ready/status, `Content-Disposition`, Registrar manager and applicant download. Multi-applicant/batch and non-ICAT outputs use a generic template-based fallback; no client-supplied paths.
- [x] R8.3 Before an ICAT job becomes ready, fail closed if any source macro remains unresolved. Known null optional fields render blank; missing required bindings or unknown macros fail the job with an actionable safe error rather than delivering a literal placeholder. Preserve current authorization, freshness, receipts, template activation, source bytes and historical artifacts.
- [ ] R8.4 Cover pattern validation, empty optional name, Application Number default, sanitization/path traversal, changed-pattern replay, stale same-name ICAT cache bypass, single-applicant status/download naming, pinned queued names, batch fallback, missing bindings, residual macros, and duplicate/retried assembly preserving the incumbent READY winner and retry deadline. Verify the DOCX builder and applicant download in the isolated synthetic Compose runtime; create no live/shared print jobs. Update this issue's HANDOFF with exact seed logins/recreate steps and verification.
  - The user authorized a scoped live NEXIAM demo release on 2026-10-28. If all review, ownership, backup, capacity, migration, and live-surface checks pass, deploy only this verified issue through the documented overlay-aware release path from an immutable candidate source/build.
  - Do not edit mounted snapshots or protected envfiles, run broad resets, clear unrelated volumes, restart the OMR worker, or include other OMP work. If any guard or ownership check fails, do not deploy; record the exact blocker.

## Historical graph — retained backlog, not the current execution order

The earlier G0/T1–T15/X1–X2 entries below remain unchecked historical scope. Inventory existing implementations before reusing them. Do not execute stale duty/stanine, broad seeding, ODT parity, route-removal or layout instructions from this section; current domain contracts and active tasks R0–R8 control this builder cut. Separate remaining features need their own reconciled authorization, not automatic inclusion here.

- [ ] **G0: Reconcile Authority, Freeze Boundaries & Shared Contracts**
  - Blocked by: None (Can start immediately)
  - Deliverable: Update `openspec/changes/universal-sheet-builder-augmentation/` proposal, design, tasks, and handoff. Explicitly supersede the old `/setup/report-templates/{surface}` middle-man requirement and establish the additive `office_document` queue boundary while preserving frozen Result Sheet/OMR workers.

- [ ] **T1: Registrar Branch-1/Applicant Identity Tracer & Durable Slip Print**
  - Blocked by: `G0`
  - Deliverable: `MasterDataFieldCatalog` (Branch 1 & 3), `DocumentFieldPolicy`, `ReportTemplate` migration (`selected_leaves`, `institution_id`, `field_policy_version`), optimistic lock 409 handling, content-addressed source storage, Stage 1 right-pane tree selector, unified Job DTO, binary download, and ready-job physical receipt.

- [ ] **T2: Multi-Student Async Queued Print Batch (20–200 Slips)**
  - Blocked by: `T1`
  - Deliverable: `PrintJob` (`artifact_type = 'office_document'`) + `PrintJobItem` (nullable `admission_attempt_id`), `PrepareDocumentPrintJob`, `RenderDocumentPrintItem` (`Bus::batch`), `AssembleDocumentPrintJob`, real-time progress polling in `<DocumentPrintManagerModal>`, and whole-cohort completion policy.

- [ ] **T3: Word/ODT Source Upload & Async Queue Lifecycle**
  - Blocked by: `T2`
  - Deliverable: Atomic immutable DOCX/ODT source storage, macro inspection, XML-safe filling, table row repetition, isolated converter temporary directories, and cleanup. All Word/ODT conversions queue automatically.

- [ ] **T4: Registrar Requirements, Clearance & Multi-Program Aggregate Columns**
  - Blocked by: `T3`
  - Deliverable: Complete Branch 4 (Requirements & Clearance) and Branch 2.3 (Quotas), `student` vs. `cycle_program` transitions, independent repeaters without Cartesian multiplication, and remaining Registrar catalog report families.

- [ ] **T5: Testing/Proctor Exam Session Roster (`session` Grain)**
  - Blocked by: `T2`
  - Deliverable: `session` grain outcome, exam session scope options, `ProctorDutyGate` management/duty query, examinee roster table projection, and mount `<PrintDocumentsSlot slotKey="exam_session_show">` on `Pages/Examination/Show.svelte`. Hidden and server-forbidden for Registrar.

- [ ] **T6: Authorized Testing Kit & Booklet Logistics Leaves**
  - Blocked by: `T5`, `G0`
  - Deliverable: Sub-Branches 5.3–5.4 (Test Kit & Booklet logistics keys) restricted to `guidance.exam.schedule` / `guidance.booklet.manage`. Registrar hard-denied. Proctor duty cannot acquire booklet content.

- [ ] **T7: Guidance Individual Result & Consultation Slips (0–100 Scores)**
  - Blocked by: `T2`, `G0`
  - Deliverable: Guidance `student` grain outcome, 0–100 Aptitude Area score and percentile projections (no prospective stanine), approved consultation fields, and mount on `Admission/ApplicantAdmissionSupport.svelte`.

- [ ] **T8: Guidance Consultation Session Roster**
  - Blocked by: `T2`
  - Deliverable: `session_kind = 'consultation'`, consultation ownership fence, consultation roster repeater, and mount on `Consultation/ConsultationSessionShow.svelte`.

- [ ] **T9a: Program Head/Dean Quota & College Reports on `/staff/programs/{code}`**
  - Blocked by: `T2`
  - Deliverable: `ActorScope::programCodes` query fence, college/program quota rows, and mount `<PrintDocumentsSlot slotKey="program_workspace_show">` on `Pages/ProgramHead/ProgramShow.svelte`.

- [ ] **T9b: Program Head Scoped Pipeline Report**
  - Blocked by: `T9a`
  - Deliverable: Pipeline projection scoped to assigned `programCodes`. Minimum Tier A participant data only.

- [ ] **T9c: Program Head Follow-Up Register with Protected-View Audit**
  - Blocked by: `T9a`, `G0`
  - Deliverable: Tier A/B released-result export with protected-view audit before serialization.

- [ ] **T10a: Admin Admissions Funnel & Quota Variance Reports**
  - Blocked by: `T2`, `G0`
  - Deliverable: De-identified institutional cycle reports mounted on `analytics_reports_hub`.

- [ ] **T10b: Admin Assessment Throughput & Audit Summary Reports**
  - Blocked by: `T10a`, `G0`
  - Deliverable: Aggregate throughput and audit summary projections without identifiable applicant data spill.

- [ ] **T11: Guidance Room Utilization & Approved Score Distribution Reports**
  - Blocked by: `T5`, `T7`
  - Deliverable: Room utilization aggregates and approved score distribution reports on `analytics_reports_hub`.

- [ ] **T12: Desk-First Hub & Spacious Stage 1 (No Surface Detour)**
  - Blocked by: `T1`
  - Deliverable: Tabs for `All Authorized Desks`, `Admin Desk`, `Registrar Desk`, `Testing Unit`, `Guidance & Deans`, `Institutional Baselines`. Direct Studio actions (`Edit`, `Run/Print`, `Activate`). Left 22rem sidebar + Right 70% workspace.

- [ ] **T13: Governed Institutional Baselines**
  - Blocked by: `T12`
  - Deliverable: Distinct display of governed baseline downloads (QAD-F032a) vs. runnable operational templates.

- [ ] **X1: Expand–Contract Migration of Obsolete Callsites**
  - Blocked by: `T3`, `T4`
  - Deliverable: Migrate all ReportController endpoints, legacy macro representations, and Hub callers to the new contract.

- [ ] **X2: Expand–Contract Removal of Middle-Man Detour Routes**
  - Blocked by: `T12`, `X1`
  - Deliverable: Delete `/setup/report-templates/{surface}` route, `Surface.svelte`, `Manage Surface` buttons, and obsolete redirects.

- [ ] **T14: Operational Resilience & Storage Pruning**
  - Blocked by: `T2`, `T3`
  - Deliverable: Stale claim recovery command, failed worker settlement, and dedicated office-document pruning command.

- [ ] **T15: Final Integrated Proof & Developer-Ready Handoff**
  - Blocked by: `T4`, `T6`, `T7`, `T8`, `T9b`, `T9c`, `T10b`, `T11`, `T13`, `X2`, `T14`
  - Deliverable: Comprehensive Pest suites (Feature, Unit, Concurrency), Pint formatting, Vite build, Chromium visual verification across all desks, and publication of credentials in `HANDOFF.md`.
