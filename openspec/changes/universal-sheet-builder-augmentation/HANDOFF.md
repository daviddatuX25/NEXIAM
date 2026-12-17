# Handoff: Universal Sheet/Document Builder, 7-Branch Master Data Tree & Async Print Pipeline

**Change Directory:** `openspec/changes/universal-sheet-builder-augmentation/`  
**Status:** Partial implementation; R0–R7 and A1–A14 acceptance remain open.
**Authority:** Founder 2026-10-24 simplification supersedes the earlier crowded Setup and repetition-control proposals. Existing domain and frozen-worker boundaries remain.

---

## Current planning handoff — guided builder and branding/body

Read current `proposal.md`, `design.md`, `specs/guided-office-document-authoring/spec.md` and tasks R0–R7 together. Historical sections below are evidence, not commands to execute or current runtime acceptance.

- Five focused steps; information selection is separate from explicit insertion.
- One branding toggle: ON repeats supported image/text/groups in Header/Footer/Left sidebar/Right sidebar on every page of each document; OFF is once-in-flow body content. No first-page/page-range controls. Body tables can continue; no repeated data rows.
- Contextual supported-component menu must agree with persistence, validation and actual rendering. Reserve branding space, preserve proportions, reject overflow.
- Word name remains visible and valid; DOCX upload stays operational. No mandatory ODT or unsupported parity claim.
- Exact default-template border cause remains unverified. Compare original/filled/preview/final artifacts; missing converter must not produce text-only layout-success.
- Preserve legacy sources/layouts/selection semantics until explicit versioned editing; no blanket active-template replacements or seed/reset.
- R0 owns exact affected specimen, schema/caller/FR/BR mapping, current authority and renderer feasibility. R1 naming does not wait for border diagnosis once caller scope is established.

### Observed limits and runtime safety

- The R3/R6 evidence uses the networkless `document-recovery` Compose profile: SQLite and application storage are container tmpfs, with a bounded loopback-only host relay. The shared PostgreSQL database, active templates and public application were not used or changed.
- The R6 registrar and custom builder are synthetic. The manifest contains a random login password; first login requires one-time authenticator enrollment and saving the recovery codes locally. Retrieve credentials only on the private host using the instructions below; do not paste them into chat/issues.
- The exact founder-reported default template is still unidentified. No default source, active template, margin or border was changed. DOCX remains supported; ODT is not mandated.
- The seed accounts and `db:seed` commands in historical sections below are not current demo credentials or reset steps. Do not run them to obtain this cut's proof.

### Acceptance handoff

R6 proves the builder stages, field source/example descriptions, actual sample table insertion, and a two-page production PDF with repeating text header/footer/left/right sidebar, continuing body content, and each authorized sample row once. R3 additionally proves five-page repetition and save/reopen. Evidence and fresh isolated recreation steps are recorded below.

**Open blockers:** the exact affected default-template source/checksum and original/filled/preview/final artifacts are missing; A1–A14 integrated acceptance is incomplete. Keep R0/R5/R7 open and do not update the master checkpoint or claim border repair.

Strict validation `openspec validate universal-sheet-builder-augmentation --strict` passed on 2026-10-25 after this handoff update. Private evidence does not authorize publication or shared seeding.

## Implementation and acceptance evidence (2026-10-25)

### R1 — Word identity and focused stages

The office-document editor keeps the required name editable on Basics and across HTML/Word switches. The R6 private browser confirmed the name remained visible and unchanged after switching Word → HTML; R3 exercised real DOCX upload/analyze. Office documents use Basics → Information → Build → Check output → Save & availability; the legacy Result Sheet ODT flow is unchanged.

### R2 — Field meaning, source and selection

The Information step separates Available / Selected / Used and explains source, value/repeater shape and supported columns. R6 showed the `Custom Office Document report data` source, an illustrative `SAMPLE-001` qualifier row, and all eight authorized dataset columns. The generated table used only Row No, Reference Code, Applicant Name, and GWA. Selection alone does not insert layout content.

### R3 — Explicit insertion and output

R3 browser proof inserted an applicant scalar field and a single qualifiers table, then saved and reopened an inactive custom document. R6 opened a fresh inactive demo in the five-stage editor and produced a two-page A4 PDF through Check output. The table's three synthetic rows appear once; body text continues to page two.

### R4 — Repeating branding and body flow

R3's five-page and R6's two-page PDFs show static header, footer, left sidebar and right sidebar repeating on each page while body text flows. The hash-bound R8 snapshot uploaded a private synthetic PNG in a working draft: **Part of the template branding** ON + Header repeated it on both pages; OFF moved the same single image into body flow, where it appeared once on page two. R8 artifacts are in `/tmp/nexiam-document-builder-r8-20261025/evidence/`, including both PDFs, page rasters and editor screenshots. R8 preflight, initialization, preview drain and post-preview inspection passed with source digest `7fbe7cabc51c8f79a229a5dfeeafc88f3f1a6023dc35bf0925654a6c608139bf`. Composed groups and batch-document boundaries remain open, so R4 is not complete.

### R5 — DOCX truth and default border

DOCX converter-unavailable/failed states are actionable; no text-only PDF is reported as layout success. DOCX remains supported and the legacy Result Sheet ODT path remains unchanged. No ODT conversion was forced. Exact default-template border repair remains blocked by the missing source specimen; no unrelated default was modified.

### Verification

- `tests/Feature/Setup/ReportTemplateFieldMetadataTest.php`: 14 passed, 118 assertions.
- `tests/Unit/DocumentTemplate/DocumentBlueprintCompilerTest.php`: 8 passed, 168 assertions.
- `tests/Unit/DocumentTemplate/ReportHtmlContextFillerTest.php`: 6 passed, 17 assertions.
- `tests/Feature/Setup/ReportTemplateDocxActivationTest.php`: 4 passed, 18 assertions.
- `tests/Feature/Setup/ReportTemplateImageAssetTest.php`: 21 passed, 167 assertions.
- `npm run test -- tests/frontend/result-sheet-template-editor-interaction.test.ts`: 31 passed.
- Frozen consumers in `tests/Feature/Reports` plus `tests/Feature/Setup/AdminOfficeTemplateQrTest.php`: 33 passed, 567 assertions, in an isolated in-memory SQLite container. The run logged thumbnail-render warnings from DOCX upload test cases; assertions passed, but those logs are not evidence of successful DOCX rendering. User-owned `ReportTemplateSetupTest.php` was not run.
- `npm run build` succeeded; `ResultSheetTemplateEditor-iVizXpwz.js` is present in the isolated R6 build. Pint passed on the changed PHP files.
- Browser proof: R6 Studio 1280×900; R3 mobile 390px had no horizontal overflow on Information, Build, and Check output. R6 pre/post-preview inspection confirms template id 3 stayed inactive.

### Live ingress deployment (`https://nexiam.dxtechph.online`)

- Migrations executed on live PostgreSQL database:
  - `2026_10_24_071815_add_field_selection_explicit_to_report_templates_table.php` (batch 31)
  - `2026_10_24_160000_create_report_template_image_assets_table.php` (batch 31)
- Production Vite client build synced to live mount (`system/storage/app/nexiam-public-build`).
- Live container caches cleared (`config:clear`, `cache:clear`, `route:clear`).
- Ingress verified: HTTP/2 200 on `https://nexiam.dxtechph.online/` and HTTP/2 302 on protected `https://nexiam.dxtechph.online/setup/document-templates`.

### R6 isolated fixture identity

Observed run `sheet-builder-r6-20261025`; source SHA-256 `45dadcc68e1513eac3c4818c7660c964d70e482255c897ce5eb9a0cc40e15f51`; build SHA-256 `f15697614545e0de61d54c35aa75cd75bf597893606450a7f99883ea0bfb0d97`. The fixture is in `/tmp/nexiam-document-builder-r6-20261025/evidence/`. Its `custom-document-builder` case created **Recovery Custom Document Builder 64A7AD1E4E**, id 3, inactive, registrar-scoped, HTML/A4/portrait, policy v2. The route is `/setup/document-templates/custom_document/3/edit`; the hub is `/setup/document-templates`.
R8 image verification used immutable source snapshot `/tmp/nexiam-document-builder-r8-20261025/snapshot/system` with build digest `f15697614545e0de61d54c35aa75cd75bf597893606450a7f99883ea0bfb0d97`; preview and post-preview inspection passed, and the committed template stayed inactive. The earlier R7 live-tree attempt was discarded after its source-digest guard detected drift.

## Private demo fixture — credentials, recreate and reset

The R8 run seeded an inactive, registrar-scoped HTML/A4 custom builder with an applicant field, one four-column qualifiers table, and repeating text stationery. Its working-draft image test used the synthetic `branding-seal.png`: the OFF-default brand toggle selected Header and repeated the image across two pages; switching it OFF moved that same one image into body flow once on page two. The working draft and fixtures are private to the volatile recovery database; no committed template was activated.

Observed template: `Recovery Custom Document Builder 57ACDD0BF6`, id 3. Hub: `/setup/document-templates`. Studio route: `/setup/document-templates/custom_document/3/edit`. Evidence: `/tmp/nexiam-document-builder-r8-20261025/evidence/` (`image-branding-preview.pdf`, `body-image-once-preview.pdf`, both page-1/page-2 rasters, `image-branding-editor.webp`, `image-body-editor.webp`, `image-body-check-output.webp`, and sanitized `inspection.json`). R8 source SHA-256 is `7fbe7cabc51c8f79a229a5dfeeafc88f3f1a6023dc35bf0925654a6c608139bf`; build SHA-256 is `f15697614545e0de61d54c35aa75cd75bf597893606450a7f99883ea0bfb0d97`.

The generated registrar email/password are only in the local `fixture.json`; print them in the isolated terminal and do not paste the output into chat/issues. First login requires one-time authenticator enrollment and saving the recovery codes. No applicant login is needed; preview data is illustrative.

```bash
docker run --rm --network none --user 1001:1001 -v /tmp/nexiam-document-builder-r8-20261025/evidence:/evidence:ro nexiam-system-app php -r '$manifest = json_decode(file_get_contents("/evidence/fixture.json"), true, flags: JSON_THROW_ON_ERROR); foreach ($manifest["cases"] as $case) { if ($case["id"] === "custom-document-builder") { printf("%s\t%s\n", $case["actor"]["email"], $case["actor"]["password"]); } }'
```

For a fresh run, use the preserved immutable R8 source snapshot and tested build. Use a new unique run id, port, and empty evidence directory for every initialization. Run commands from `/tmp/nexiam-document-builder-r8-20261025/snapshot/system`:

```bash
cd /tmp/nexiam-document-builder-r8-20261025/snapshot/system
export APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=
export COMPOSE_PROJECT_NAME=nexiam-document-recovery-builder-demo
export DOCUMENT_RECOVERY_RUN_ID=sheet-builder-demo-20261025c
export DOCUMENT_RECOVERY_PUBLIC_PORT=18479
export DOCUMENT_RECOVERY_EVIDENCE_DIR=/tmp/nexiam-document-builder-demo-20261025c/evidence
export DOCUMENT_RECOVERY_BUILD_DIR=/tmp/nexiam-document-builder-final-r3-maBXQa/build
export DOCUMENT_RECOVERY_BUILD_DIGEST=f15697614545e0de61d54c35aa75cd75bf597893606450a7f99883ea0bfb0d97
export DOCUMENT_RECOVERY_UID=1001
export DOCUMENT_RECOVERY_GID=1001
mkdir -p "$DOCUMENT_RECOVERY_EVIDENCE_DIR"

docker compose -p "$COMPOSE_PROJECT_NAME" -f compose.yaml -f compose.document-recovery.yaml --profile document-recovery up -d document-recovery
docker compose -p "$COMPOSE_PROJECT_NAME" -f compose.yaml -f compose.document-recovery.yaml --profile document-recovery exec -T document-recovery php bin/document-recovery.php preflight
docker compose -p "$COMPOSE_PROJECT_NAME" -f compose.yaml -f compose.document-recovery.yaml --profile document-recovery exec -T document-recovery php bin/document-recovery.php initialize --fixture-set=documents-with-custom-builder
docker compose -p "$COMPOSE_PROJECT_NAME" -f compose.yaml -f compose.document-recovery.yaml --profile document-recovery exec -T document-recovery php bin/document-recovery.php inspect --evidence=/evidence
```

In terminal 1, from the snapshot directory, start the app server:

```bash
docker compose -p "$COMPOSE_PROJECT_NAME" -f compose.yaml -f compose.document-recovery.yaml --profile document-recovery exec -T document-recovery php bin/document-recovery.php serve
```

In terminal 2, from the same snapshot directory, start the bounded relay:

```bash
python3 bin/document-recovery-proxy.py --port "$DOCUMENT_RECOVERY_PUBLIC_PORT" --run-id "$DOCUMENT_RECOVERY_RUN_ID" --compose-project "$COMPOSE_PROJECT_NAME" --manifest "$DOCUMENT_RECOVERY_EVIDENCE_DIR/fixture.json"
```

Browse to `http://127.0.0.1:18479/setup/document-templates`; open the inactive custom builder and choose **Edit in Studio**. To repeat the image proof, use the synthetic source `/tmp/nexiam-document-builder-r8-20261025/evidence/branding-seal.png` in Build → Image, toggle **Part of the template branding** ON and choose Header, then preview. Toggle OFF on the same image to confirm it appears once in body flow. The existing `capture-document-preview.mjs` transport harness remains pinned to four historical cases; do not run it against this five-case fixture set.

Reset only this private project:

```bash
docker compose -p "$COMPOSE_PROJECT_NAME" -f compose.yaml -f compose.document-recovery.yaml --profile document-recovery down
```

The application database and storage are tmpfs; the evidence directory persists. Use a new run id and empty evidence directory for the next initialization. The historical shared `db:seed` commands below are not part of this demo and must not be run for this cut.

## Historical shared seed logins — not verified for this cut

The table below is retained as legacy history only. These credentials were not used for R3/R6/R8 and must not be treated as current access for this feature.

| Role / Desk | Email | Password | Scope & Authority |
|---|---|---|---|
| **Institutional Admin** | `admin.lead@nexiam.test` | `password` | Admin Office, Institutional Setup, Baseline Downloads |
| **Registrar Admin** | `registrar.admin@nexiam.test` | `password` | Registrar Office, Applications, Clearance, Student/Cycle Slips |
| **Registrar Clerk** | `registrar.clerk@nexiam.test` | `password` | Registrar Office, Applications View/Process |
| **Guidance Counselor** | `guidance.counselor@nexiam.test` | `password` | Guidance Office, Results (0–100 scores), Consultation, Session Rosters |
| **Program Head (CS)** | `program.head.cs@nexiam.test` | `password` | Academic Programs (`BSCS`), Tier A/B Quotas & Pipelines |

---

## Historical shared seed and verification commands — do not run for this cut

```bash
# Run migrations & seeders (when implementing T1–T15)
docker compose exec -T app php artisan migrate --no-interaction
docker compose exec -T app php artisan db:seed --class="Database\\Seeders\\ReportTemplateSeeder" --no-interaction

# Execute verification suites
docker compose exec -T app php artisan test --compact tests/Feature/Setup/ReportTemplateSetupTest.php tests/Feature/Reports/ReportsHubTest.php tests/Unit/DocumentTemplate/DocxTemplateFillerTest.php
docker compose exec -T app vendor/bin/pint --dirty --format agent
npm run build -- --emptyOutDir=false
```

---

## Historical broader feature URLs

- **Document & Template Hub**: `/setup/document-templates`
- **Template Studio**: `/setup/document-templates/custom_document/{id}/edit`
- **Registrar Clearance**: `http://localhost:18000/registrar/enrollment-eligibility`
- **Applications Registry**: `http://localhost:18000/admissions`
- **Analytics & Reports Hub**: `http://localhost:18000/reports`
- **Exam Session Workspace**: `http://localhost:18000/exams/sessions/{id}`
- **Program Workspace**: `http://localhost:18000/staff/programs/{code}`

---

## 4. Follow-On Studio Protection, Header Typography & Lean Selection Plan

**Portable Handoff Artifact:** `/tmp/handoff-document-studio-autosave-and-tree-selection.md`  
**Reviewer Diagnosis:** `agent://DiagnoseAutosaveAndSelectionBugReviewer`

1. **Committed Template Protection & Autosave Switch**:
   - Introduce `editorMode = 'viewing_committed' | 'working_draft'` in `ResultSheetTemplateEditor.svelte`.
   - Opening an existing saved template starts in `Viewing Committed Template` mode, keeping Stage 1/2 edits in-memory until the user clicks **`[ Save as Working Draft ]`** (or **`[ Discard Changes ]`** to reset).
   - Provide an accessible **`Autosave: Enabled / Paused`** switch. When Paused, suppress all background timers, stage-navigation flushes, and unmount flushes.
2. **Universal Studio Header Typography**:
   - Set invariant `h1` to **`Document Templating Studio`**.
   - Render the document surface and variant name in the subtitle: e.g. `Passing Report · Standard Passing Report (System Default)` alongside truthful status badges.
3. **Lean Default Selection Catalog (Fixing the All-Checked Bug)**:
   - Replace whole-branch seeding in `ReportTemplateSeeder.php` with lean surface defaults:
     - `passing_report` (7 leaves): `institution_name`, `academic_cycle_name`, `generated_at`, `prepared_by_name`, `qualified_count`, `remaining_quota_slots`, `passing_or_score_roster`.
     - `course_quota_qualifiers` (8 leaves): `institution_name`, `academic_cycle_name`, `generated_at`, `prepared_by_name`, `quota_capacity`, `qualified_count`, `remaining_quota_slots`, `qualifiers_or_clearance_roster`.
     - `clearance_slip` (11 leaves): `institution_name`, `academic_cycle_name`, `page_i`, `page_all`, `generated_at`, `reference_code`, `applicant_name`, `eligibility_status`, `clearance_reference_no`, `cleared_at`, `cleared_by_staff_name`.
     - `admission_slip` (11 leaves): `institution_name`, `academic_cycle_name`, `page_i`, `page_all`, `generated_at`, `reference_code`, `applicant_name`, `exam_date`, `exam_time_window`, `room_name`, `application_status`.
     - `Custom / Blank Document` (0 leaves): Starts with `selected_leaves = []`.

---

## 5. Standalone Custom Office Documents vs. System Document Surface Variants

**Portable Handoff Artifact:** `/tmp/handoff-custom-document-vs-surface-variant-architecture.md`  
**Reviewer Diagnosis:** `agent://BrainstormCustomDocumentArchitectureReviewer`

1. **System Document Surfaces (`passing_report`, `course_quota_qualifiers`, `admission_slip`, `clearance_slip`, `institutional_executive_summary`)**:
   - Fixed institutional workflow contracts with **mutually exclusive active defaults** per `(institution_id, surface_key)`.
   - Creating another version/variant happens **exclusively** inside that surface's section via **`+ New Variant`** (`/setup/report-templates/{surface}/create`) or `/setup/report-templates/{surface}` (**no more, no less**).
2. **Standalone Custom Office Documents (`custom_document`)**:
   - Top-right Hub CTA is a direct **`+ Create Custom Document`** button routing to `/setup/document-templates/custom_document/create` (never hijacking `passing_report` with `?blank=1`).
   - Scoped to the creator's office (`report_templates.office`), starting from a genuinely neutral blank canvas (`0` selected leaves, clean document header/body/footer without Passing Report headings or tables).
   - **Independent per-document activation**: multiple custom documents (e.g., Referral Slip, Parent Conference Letter, Walk-in Tally Sheet) can be active simultaneously at their mounted slots without deactivating one another or any System Surface default.
   - Displayed in a dedicated **Custom Office Documents** section on the Hub, separate from System Document Surfaces.

---

## 6. Mount Slot Callers, Stage 1 Save UX & Compact Print Action Design

**Reviewer Diagnosis:** `agent://AuditAllMountSlotConsumersAndHubLayoutReviewer` & `agent://AuditPrintButtonLabelingAndAllSlotPagesReviewer`

1. **Full-Width Hub Row Redesign (`Setup/ReportTemplates/Index.svelte`)**:
   - Replaced multi-column cards with clean full-width horizontal rows across both System Document Surfaces and Custom Office Documents.
   - Left side: Thumbnail preview (`w-11 h-14`) + Document Title & Metadata badges (`min-w-0 flex-1`).
   - Right side: Single-line, non-wrapping action rail: **`[ 🖨️ Run / Print ]` · `[ Edit in Studio ]` · `[ Deactivate ]`**.
2. **Stage 1 Direct `Save changes` (`ResultSheetTemplateEditor.svelte`)**:
   - Enabled a direct primary **`[ Save changes ✓ ]`** button in the header bar on `/edit` across Stage 1 (`Setup`) and Stage 2 (`Design`), allowing staff to persist ticked placement checkboxes (and title/group changes) immediately without having to step through to Stage 3.
3. **Complete Mount Slot Consumers (16 Callsites Across 12 Pages)**:
   - `/consultation` (`Pages/Consultation/Dashboard.svelte`): Header action and applicant rows mount `guidance_applicant_support`.
   - `/consultation/applicants/{id}` (`Pages/Admission/ApplicantAdmissionSupport.svelte`): Header action mounts `guidance_applicant_support`.
   - `/consultation/sessions/{id}` (`Pages/Consultation/ConsultationSessionShow.svelte`): Header mounts `consultation_session_show` (`label="Session roster"`) and `guidance_applicant_support` (`label="Applicant documents"`).
   - `/exams/sessions/{id}` (`Pages/Examination/Show.svelte`): Header mounts `exam_session_show` with `sessionId={session.id}`.
   - `/staff/programs/{code}` (`Pages/ProgramHead/ProgramShow.svelte`): Mounts `program_workspace_show` with `programCode={dashboard.program.code}`.
   - `/admissions` (`Pages/Admission/Index.svelte`): Table row actions, card actions, and bulk bar mount `admissions_registry_bulk`.
   - `/registrar/enrollment-eligibility` (`Pages/Registrar/EnrollmentEligibility.svelte`): Mounts `registrar_enrollment_clearance`.
   - `/reports` (`Pages/Reports/Index.svelte`): Mounts `analytics_reports_hub`.
4. **Compact Print Button Labeling (`PrintDocumentsSlot.svelte`)**:
   - Compact mode (`compact={true}`): Renders `<Printer class="size-3.5 shrink-0" /> <span>Print</span>` (e.g. ghost buttons in table and card rows).
   - Single template (header actions): Renders `<Printer class="size-3.5 shrink-0" /> <span class="max-w-[150px] sm:max-w-[200px] truncate" title={tpl.name}>{label ?? shortName(tpl.name)}</span>` (e.g. `[ 🖨️ Career Advising & Referral Slip ]` instead of an oversized 380px button).
   - Multiple templates: Renders `<Printer class="size-3.5 shrink-0" /> <span>{label ?? 'Print'}</span> <ChevronDown class="size-3.5 opacity-70 shrink-0" />` with a max-width bounded dropdown popup (`w-72 max-w-[calc(100vw-2rem)]`).

---

## 7. Stored Word (.docx) Template Export / Download Action

1. **Backend Route & Controller (`ReportTemplateController::downloadSource`)**:
   - Route: `GET /setup/report-templates/{surface}/{reportTemplate}/download-source` (named `setup.report-templates.download-source` and `setup.document-templates.download-source`).
   - Authorizes surface access and asserts template office boundary.
   - Verifies `mode === 'docx'` and streams stored binary directly from `Storage::disk('local')` with MIME `application/vnd.openxmlformats-officedocument.wordprocessingml.document`.
   - Sanitized attachment filename: `{slug}_{id}.docx`.
2. **UI Affordances**:
   - **Hub Rows (`Setup/ReportTemplates/Index.svelte`)**: Automatically renders **`[ 📥 Export .docx ]`** in the row action rail for any DOCX template (both System Surfaces and Custom Office Documents).
   - **Studio Desktop Header (`ResultSheetTemplateEditor.svelte`)**: Renders **`[ 📥 Export .docx ]`** when editing a DOCX template so staff can download the active source, refine it in Microsoft Word / LibreOffice, and re-upload.

---

## 8. Dedicated ISPSC Tagudin Office Document Packs (HTML & DOCX)

Created production-grade templates under `system/resources/templates/` strictly using verified **Ilocos Sur Polytechnic State College (ISPSC), Tagudin Campus** ground truth and letterhead standard **`ISPSC-QAD-F032a` Rev. 5 (07-07-2025)**:

```text
system/resources/templates/
├── 01_registrar/
│   ├── applications-census.{html,docx}
│   ├── course-quota-qualifiers.{html,docx}
│   ├── enrollment-clearance-roster.{html,docx}
│   ├── feeder-school-and-origin-census.{html,docx}
│   ├── discrepancy-and-ingestion-audit.{html,docx}
│   └── generate-docx.php
├── 02_guidance_and_testing/
│   ├── career-advising-and-referral-slip.{html,docx}
│   ├── passing-candidates-census.{html,docx}
│   ├── score-and-stanine-distribution.{html,docx}
│   ├── day-of-release-throughput-tally.{html,docx}
│   ├── exam-absenteeism-report.{html,docx}
│   └── generate-docx.php
├── 03_academic_leadership/
│   ├── college-admission-executive-brief.{html,docx}
│   ├── program-quota-variance-matrix.{html,docx}
│   ├── department-interview-scoring-form.{html,docx}
│   ├── student-preference-demand-share.{html,docx}
│   └── generate-docx.php
├── 04_exam_operations/
│   ├── room-seating-and-attendance-sheet.{html,docx}
│   ├── proctor-assignment-and-custody-log.{html,docx}
│   ├── exam-material-distribution-manifest.{html,docx}
│   ├── examination-incident-report.{html,docx}
│   └── generate-docx.php
└── 05_institutional_admin_and_hr/
    ├── universal-staff-accomplishment-report.{html,docx}
    ├── institutional-admissions-funnel.{html,docx}
    ├── campus-venue-capacity-audit.{html,docx}
    ├── board-of-regents-admissions-packet.{html,docx}
    └── generate-docx.php
```

All 22 templates feature zero fictional characters, official campus venues (`ITBR 106`, `RM-101`, `Covered Court`, `Window 1`), official academic cycle (`AY 2026-2027, 1st Semester`), and verified university signatory titles.

## 9. Master Baseline-Preserving DOCX Architecture & Table Geometry Constraints

The 22 operational DOCX files are made by **copying `system/database/seeders/fixtures/baselines/institutional-baseline-reference.docx` directly** and then updating the cloned package’s document body. This is intentional: the baseline is the approved ISPSC-QAD-F032a Rev. 5 stationery, so cloning preserves its letterhead, logos, header/footer assets, and document-package relationships. Rebuilding a visually similar shell from scratch risks losing institutional branding or pagination behavior. Landscape files change the cloned page dimensions and the header sidebar height; the baseline package remains the source of the rest of the branded shell.

Keep every data table within these fixed OOXML width budgets:

| Page orientation | Maximum table width |
|---|---:|
| Portrait | 8,300 twips |
| Landscape | 13,500 twips |

The generated tables use a 1,200-twip table indent. The width budget is not permission to widen tables to the page edge: retain the baseline’s printable-area inset and verify that rendered table borders and text remain within the page margins. The supplied pack was rendered and checked with LibreOffice (`soffice`) and `pdftoppm`; the accepted result has **zero margin overflow**. Do not “fix” clipping by changing the baseline margins or increasing the table budgets.

## 10. Dedicated Office Document Pack Catalog

The DOCX catalog contains 22 operational templates across five office packs. Orientations below match the seeder configuration.

### Registrar Office — Admissions & Records

| Template | Orientation | Purpose |
|---|---|---|
| ISPSC Enrollment Clearance Master Roster | Landscape | Review applicant enrollment-clearance status and supporting receipt/Form 138 status. |
| ISPSC Applications Summary Census | Landscape | Summarize registered applicants, strand, program choices, GWA, and admission status. |
| ISPSC Course Quota Qualifiers and Status | Landscape | Compare program quota with qualifiers and their admission status. |
| ISPSC Feeder High School & Origin Census | Portrait | Summarize applicant feeder-school and origin distribution. |
| ISPSC Ingestion & Discrepancy Audit Log | Landscape | Record ingestion discrepancies and audit follow-up. |

### Guidance and Testing Office — Guidance & Career Advising

| Template | Orientation | Purpose |
|---|---|---|
| ISPSC Career Advising & Course Referral Slip | Portrait | Record an individual student's career advising and course referral. |
| ISPSC ICAT Passing Candidates Census | Landscape | Summarize ICAT passing candidates. |
| ISPSC Final Aptitude Score Distribution | Portrait | Report final aptitude scores and their distribution. |
| ISPSC Day of Release Hourly Throughput Tally | Portrait | Tally hourly release-day throughput. |
| ISPSC Exam Attendance & No-Show Register | Portrait | Record examination attendance and absences. |

### Academic Leadership — Program/College

| Template | Orientation | Purpose |
|---|---|---|
| ISPSC College Admission Executive Brief | Portrait | Provide a college-level admissions brief. |
| ISPSC Program Quota & Advisory Variance Matrix | Landscape | Compare program quotas with advisory/qualifier variance. |
| ISPSC Department Interview Scoring Rubric | Portrait | Record department interview assessment scores against a rubric. |
| ISPSC Student Preference & Demand Share | Portrait | Summarize student program preferences and demand share. |

### Exam Operations — Testing

| Template | Orientation | Purpose |
|---|---|---|
| ISPSC Room Seating Arrangement & Attendance Sheet | Landscape | Arrange examinees by room and record attendance. |
| ISPSC Proctor Assignment & Test Kit Custody Log | Landscape | Record proctor assignments and test-kit custody. |
| ISPSC Exam Material Distribution Manifest | Landscape | Track exam material distribution for a session. |
| ISPSC Examination Incident & Irregularity Report | Portrait | Document an examination incident or irregularity. |

### Institutional Admin & HR

| Template | Orientation | Purpose |
|---|---|---|
| ISPSC Universal Staff Accomplishment Audit Report | Portrait | Review staff accomplishments by major final-output category. |
| ISPSC Institutional Admissions Funnel Velocity | Portrait | Summarize admissions progression and funnel throughput. |
| ISPSC Campus Venue Capacity & Utilization Audit | Landscape | Audit campus venue capacity and utilization. |
| ISPSC Executive Admissions Summary to the Board | Portrait | Present an institutional admissions summary for the Board of Regents. |

## 11. Seeder Usage & Document Hub Verification

`system/database/seeders/DedicatedOfficeDocumentPackSeeder.php` imports the 22 generated DOCX source files from `system/resources/templates/`, stores each source under `report-templates/custom_document/` using a SHA-256-addressed filename, and creates or updates the corresponding active `custom_document` template records. It carries each template's office, orientation, record grain, group, and mounted slots into the Hub configuration.

From the `system/` application directory, run:

```bash
php artisan db:seed --class=DedicatedOfficeDocumentPackSeeder
```

The Document Hub is available at **`/setup/document-templates`**. After seeding, verify the 22 DOCX templates appear in their office groups and can be opened/tested there. Visual rendering of the pack was checked with `soffice` and `pdftoppm`; the 22 DOCX templates are seeded and testable on the Hub.

---

## 12. Verified 900-Twip Cursor Alignment & Native Portrait Standardization

**Subagent Verification:** `agent://BaselineCursorAndAlignmentEngineer` & `agent://ApplyVerifiedBaselineFormulaAgent`

1. **The Original Cursor Alignment Discovery**:
   - In the master baseline (`system/database/seeders/fixtures/baselines/institutional-baseline-reference.docx`), the body's first paragraph specifies:
     `<w:pPr><w:adjustRightInd w:val="0"/><w:spacing w:after="0" w:line="240" w:lineRule="auto"/><w:ind w:left="900" w:right="450"/>...</w:pPr>`
   - Setting table indent to **`900 twips`** (`<w:tblInd w:w="900" w:type="dxa"/>`) aligns the left edge of every table directly with the baseline's original paragraph text cursor.
   - Table width is budgeted at **`8,300 twips`** (`<w:tblW w:w="8300" w:type="dxa"/>`), leaving over `1,200 twips` of margin on the right and clearing the Vision/Mission sidebar completely on the left.
2. **Native Portrait Standardization Across All 22 Templates**:
   - The official ISPSC Letterhead (`ISPSC-QAD-F032a Rev. 5`) is natively an **A4 Portrait** design ($11,907 \times 16,839\text{ twips}$).
   - All 22 templates across all 5 offices are standardized to native portrait orientation.
   - `header2.xml` and `w:sectPr` are left 100% untouched, ensuring that the official header, university seals, Bagong Pilipinas, and ISO 9001 footer do not shift by even a single pixel.
3. **Synchronized Google Drive Repository**:
   - All 22 portrait templates are synced to Google Drive:
     `My Drive / A.Y. 2026-2027 / Capstone / document-templates-seeders/`

## 13. R8 ICAT filename and macro-safe output — local proof (2026-10-28)

### Behavior and exercised evidence

- The official ICAT student-grain builder supports the server-owned `application_number` token by default and optional `applicant_name`, with a filename-history privacy note. Applicant and Registrar downloads resolve the same sanitized basename server-side. Batches and other surfaces retain generic names.
- A DOCX edit through the actual Registrar hub exposed the filename pattern in **Basics**, showed both approved token actions, and saved/reopened a synthetic working draft containing `{{applicant_name}}`. The active combined template was not edited or activated.
- The actual applicant route downloaded `ICAT-TC2026-00003 - ICAT Application Form.pdf`. The actual Registrar Print Manager showed Ready (100%), the Download PDF anchor used that same filename, and its authorized response carried the matching `Content-Disposition`.
- Two actual synthetic DOCX→LibreOffice outputs were one Letter page (`612 × 792 pt`): published applicant `ICAT-TC2026-00003` and no-schedule pending applicant `ICAT-TC2026-00001`. Extracted PDF text from both contained no unresolved `{{...}}`, `document.pdf`, or `null` tokens. The ICAT manager skips local cache reads/writes so same-name stale/actorless blobs cannot bypass the current server job; other surfaces retain cache behavior. No physical-print receipt was marked.
- Focused PHP: 15 tests / 141 assertions passed after targeted Pint. Focused Vitest: 41 tests passed across `document-print-empty-roster.test.ts` and `result-sheet-template-editor-interaction.test.ts`. The duplicate-assembly regression preserves READY status, artifact path, checksum and output manifest. Isolated Vite manifest SHA-256: `27a14e761620cf92febdb38635a871a77c05a4474f6f181a6ba1f46837ac109c`.

### Synthetic runtime and recreation

- Runtime project: `nexiam-issue5-browser-20261028`; loopback only at `http://127.0.0.1:18371`; private SQLite/storage volume `nexiam-issue5-browser-20261028_icat_proof_storage`; unique build `/tmp/nexiam-issue5-browser-20261028/build`. No shared PostgreSQL database or storage was used. This browser proof used the mutable `system/` checkout, which contained unrelated uncommitted OMP work; it is not an immutable release candidate.
- Fresh `IcatFormDemoSeeder` state: eight synthetic applicant cases; active combined ICAT template ID 1; inactive permit-cut template ID 2. Published applicant is `ICAT-PUBL`, birthdate `02-29-2008`, Application Number `ICAT-TC2026-00003`.
- Synthetic Registrar login: `registrar.admin@nexiam.test` / `password`. Synthetic applicant login: access key `ICAT-PUBL`, birthdate `02-29-2008`. Never use these credentials on the public demo.
- URLs: `/setup/report-templates` (Run / Print), `/setup/report-templates/icat_application_form`, `/setup/report-templates/icat_application_form/1/edit`, `/applicant/login`, `/applicant/applications/3`.
- Recreate from `system/` with a fresh unique Compose project, build path, and private volume. Build with `npx vite build --outDir /tmp/nexiam-issue5-browser-20261028/build --emptyOutDir --logLevel error`; use `compose.yaml` + `compose.icat-proof.yaml` and an isolated loopback host-network override (no shared default network) with `APP_URL`/`ASSET_URL=http://127.0.0.1:18371`, `VITE_HOT_FILE=/tmp/nexiam-issue5-browser-20261028/no-public-hot`, source mounted read-only, the unique build mounted at `/var/www/html/public/build`, and a unique `icat_proof_storage` volume. Then run only `migrate --force --no-interaction`, `IcatFormDemoSeeder`, `ReportTemplateSeeder`, and `ResultSheetTemplateSeeder` in that project. Do not run shared `foundation:reset`.
- Three observed local PDF jobs were synthetic and remained in the isolated SQLite volume; none was marked physically printed and no receipt was created.

### Release boundary

- No live deployment, migration, restart, template activation, applicant mutation, or shared print job has been performed by this R8 cut. The user authorized a scoped live demo release on 2026-10-28. First read-only preflight stopped at the protected build-manifest checksum mismatch. A second read-only preflight using the currently mounted app source/build and its matching manifest passed source/key/volume identity checks, then stopped at the shared Docker/backup filesystem capacity guard: under 4.5 GB was free, insufficient for the clone, paired backup, signature budget, and 2-GB safety floor. No backup, clone, migration, release asset write, database/data change, or container lifecycle action occurred. Do not delete unrelated volumes or bypass the guard; activation requires authorized space recovery, a reviewed immutable candidate, and fresh passing preflight.
- Read-only live inspection confirms the app and queue use different snapshots/builds: `nexiam-document-demo-app-1` mounts `icat-canonical-seed-20261028-zMKPMe/{source,build}`, while `nexiam-document-demo-queue-1` mounts `document-demo-release-xa2i_tna/{source,build-final}`. The app snapshot has no R8 filename/output-guard helpers or migration; the queue renderer lacks 40 of 43 ICAT context keys. The screenshot’s exact stored job/revision remains unconfirmed. A read-only `Schema::hasColumn('report_templates', 'download_filename_template')` check in the live app returned `absent`. No mounted snapshot or protected release envfile was edited.
- `ReleaseSafetyReview` re-review: **conditional go for scoped Issues 2/4/5, not authorization to activate yet**. Required before activation: immutable candidate roots from the exact app/queue incumbents, hunk-level reconciliation preserving queue `field_selection_explicit` and assembler concurrency/retry protections, candidate-specific build/tests, confirmed migration allowlist/state, fresh capacity and verified paired backup, and reviewed service-specific overlay activation. Issues 3/6 remain excluded and blocked.
- Safety note: before detecting the active `nexiam-system-icat-proof-app-1`, an initial build targeted `/tmp/nexiam-icat-proof/build`, which the existing Compose file binds into that active proof app. That may have changed the shared proof runtime’s served assets. No container, database, or storage was reset/restarted; no owner was reachable to confirm or restore the prior bundle. Do not claim zero impact or use that path again. All subsequent Issue 5 browser work used the unique build/project above.
- The broader document-builder change remains partial: R0–R7 and integrated A1–A16 acceptance are still open. Local R8 evidence is not public activation.

## 14. Explicit field selection and filename controls — local continuation (2026-10-30)

`ReportTemplate` now preserves `field_selection_explicit` through mass assignment, boolean casting and the execution-contract checksum. This retains the distinction between an explicitly empty selection and a legacy unrestricted selection when template authoring and the filename feature are used together. The existing ICAT filename input and token buttons have explicit 44px minimum hit targets.

Focused synthetic verification: **2 PHP tests / 7 assertions** passed for explicit-empty selection persistence; **3 filename editor tests** passed for approved tokens, draft save/restore and Word Basics editing. Scoped Pint passed for `ReportTemplate.php`. The existing editor compiler emitted unrelated Svelte accessibility/reactivity warnings; no broad reformat or suppression was applied.

This is a local source checkpoint, not R8.4 or a live cutover. The current public frontend is newer than the prior R8 candidate. The current app/queue have different snapshots and preservation overlays. Before release, reconcile the exact current frontend closure, schema/allowlist, available capacity and fresh paired backup; preserve the urgent applicant-authorization/output guard, custody, thumbnail, signatory and READY/retry protections. No migration, template activation, applicant mutation or public asset change occurred for this continuation. Existing synthetic demo credentials and recreate instructions above are unchanged.


