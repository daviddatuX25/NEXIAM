## 1. Capability Authorizations & Database Schema

- [x] 1.1 Register `REGISTRAR_APPLICATIONS_IMPORT` and `GUIDANCE_SCORING_IMPORT` in `CapabilityCatalog::all()` and grant them to designated roles in `roleHelperGrants`.
- [x] 1.2 Create migration for `intake_field_policies` table with unique constraint on `(institution_id, academic_cycle_id, version, field_key)`.
- [x] 1.3 Create migration for `import_batches` and `import_batch_rows` durable staging tables with explicit status enums (`staged`, `valid`, `invalid`, `imported`, `failed`, `skipped`).
- [x] 1.4 Create `IntakeFieldKey` enum defining code-owned fields and `IntakeRequirementLevel` enum (`SYSTEM_MANDATORY`, `INSTITUTION_REQUIRED`, `OPTIONAL`, `DISABLED`).
- [x] 1.5 Create Eloquent models `IntakeFieldPolicy`, `ImportBatch`, and `ImportBatchRow` with appropriate relations, scopes, and casts.

## 2. Setup Hub: Intake Field Policy Management & Shared Public Resolver

- [x] 2.1 Implement `IntakeFieldPolicyRegistry` providing the non-negotiable floor (`first_name`, `last_name`, `birthdate`, `sex`, `course_preference_1`).
- [x] 2.2 Create `IntakeFieldPolicyController` (`/setup/intake-fields`) supporting list, update, and revision increment actions.
- [x] 2.3 Add form requests `UpdateIntakeFieldPolicyRequest` enforcing capability checks (`registrar.setup.manage`) and immutable floor protection.
- [x] 2.4 Update `ComputeSetupReadinessQuery` to evaluate the active academic cycle's field policy readiness under Institutional Setup.
- [x] 2.5 Build Inertia Svelte page `resources/js/Pages/Setup/IntakeFields.svelte` with categorized field groups, requirement toggles, and locked floor badges.
- [x] 2.6 Connect `SubmitAdmissionRequest` to the cycle-pinned field policy resolver so public intake and spreadsheet ingestion enforce identical rules.

## 3. Spreadsheet Parser & Multi-Sheet Detection Engine

- [x] 3.1 Implement `SpreadsheetInspector` using `PhpSpreadsheet` to enumerate worksheet names, examinee row counts, and structural metadata.
- [x] 3.2 Enhance header normalization and fuzzy aliasing in `SpreadsheetParser` supporting both demographic and aptitude area headers.
- [x] 3.3 Build `ResolvedImportContract` compiler that evaluates active cycle field policies and merges `IntakeGradeField` definitions without duplicate GWA settings.
- [x] 3.4 Implement pre-upload `/imports/analyze` endpoint returning multi-sheet topology, checklist statuses, and column mappings.

## 4. Single-Pass Dynamic Ingestion Actions & Row-Atomic Execution

- [x] 4.1 Implement `StageImportBatch` action parsing spreadsheet files into durable `import_batches` and `import_batch_rows` records.
- [x] 4.2 Implement row validation engine validating required fields, duplicate reference codes, email formats, and aptitude score values.
- [x] 4.3 Implement `CommitAllInOneIngestionBatch` action executing row-isolated database transactions that invoke canonical aggregate domain actions (`CreateAdmissionAttempt`, `AssignDirectAssessmentSession`, `RecordScore`).
- [x] 4.4 Implement `CommitMultiSessionIngestionBatch` mapping distinct worksheet tabs to designated `ExamSession` targets.
- [x] 4.5 Add collision-safe batch fingerprint (`sha256(inst + cycle + policy + file)`) and row idempotency key (`sha256(batch + sheet + row + payload)`) calculations with CSV error report generation.

## 5. UI Surfaces & Dual-Entry Navigation

- [x] 5.1 Register `/imports` route in `routes/web.php` guarded by `CapabilityAuthorizer` gates (`registrar.applications.import` or `guidance.scoring.import`), with mode-specific enforcement on commits.
- [x] 5.2 Update `StaffNavigationBuilder` adding `Imports` under the `System`/`Operations` section.
- [x] 5.3 Build `resources/js/Pages/Import/Index.svelte` (Global Import Hub) featuring multi-sheet inspector, pre-upload checklist, column mapping, and staged preview table.
- [x] 5.4 Update `/admissions` page header adding `[ Import Applicants ]` deep-link button pre-scoping the import engine to demographics.
- [x] 5.5 Update `/grading` page header adding `[ Import Scores ]` deep-link button pre-scoping the import engine to scoring.

## 6. Testing, Seeders & Handoff Evidence

- [x] 6.1 Write Pest tests for `IntakeFieldPolicyController` verifying non-negotiable floor enforcement and cycle versioning.
- [x] 6.2 Write Pest feature tests for `CommitAllInOneIngestionBatch` proving row-atomic commit, fault-isolation (failed row 42 rolls back while sibling rows commit), and dual-capability enforcement.
- [x] 6.3 Write Pest feature tests verifying multi-sheet workbook parsing, collision-safe idempotency replay, and selective row confirmation.
- [x] 6.4 Create seeder / demo fixtures with sample multi-sheet and All-in-One test spreadsheets.
- [x] 6.5 Update OpenSpec checkpoint and generate `HANDOFF.md` with staff demo credentials, seed commands, and verification paths.

## 7. Import Format Stress Qualification

- [x] 7.1 Generate and stage CSV dialects (comma, semicolon, UTF-8 BOM), tab-delimited TXT, XLSX, and legacy XLS fixtures.
- [x] 7.2 Exercise empty, corrupt, mismatched-extension, unsupported, oversized, duplicate, malformed-row, and missing-sheet failures.
- [x] 7.3 Prove 1,000-row staging, unique row keys, exact replay deduplication, and rejected-row CSV formula neutralization.
- [x] 7.4 Harden score-only staging requirements, aptitude-specific score limits, file-content detection, and zero-row rejection.
- [x] 7.5 Detect and skip leading empty rows and single-cell banner/title lines while preserving exact 1-based physical spreadsheet row indices.
- [x] 7.6 Handle unicode whitespace (non-breaking space \u{00A0}, zero-width), accented names, multiline quoted cells, and formula calculations (=UPPER, =SUM).
- [x] 7.7 Automatically parse Excel native numeric date serials (e.g. 38454 -> 2005-04-12) to standard Y-m-d strings.
- [x] 7.8 Validate header completeness and uniqueness with actionable 422 error messages for empty column headers and duplicate column mappings.
- [x] 7.9 Prove single-step contextual modal auto-commit for both applicants and cognitive aptitude scores with per-area max score constraints.

## 8. Contextual modal initial-state repair — 2026-10-20

- [x] 8.1 Trace the scoring import click's null `analysis.total_rows` exception to the shared footer; preserve upload-before-analysis and existing staging authority.
- [x] 8.2 Render a disabled Review rows action before analysis in both modes; prove the regression and compiled desktop/mobile opening. Both modes fail-before/pass-after (2 tests); score import opened at 1440px and through 390px More actions.
- [x] 8.3 Record focused verification and unchanged-data/runtime boundaries in HANDOFF. No spreadsheet uploaded or staged; final requested-surface smoke build is not a whole-workspace build pass.
