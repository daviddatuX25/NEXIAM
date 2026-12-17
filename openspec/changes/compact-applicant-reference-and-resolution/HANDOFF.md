# HANDOFF — Compact Applicant Reference & Resolution (`compact-applicant-reference-and-resolution`)

## Status

All tasks (1.1–4.1) complete and verified (2026-10-17).

## Delivered Capabilities (Non-OMR Scope)

1. **Compact Academic-Year Reference Minting (`AY<YY>-<05d>`)**:
   - `ReferenceCodeGenerator` (`system/app/Admission/Support/ReferenceCodeGenerator.php`) mints `AY<YY>-<05d>` codes (e.g. `AY26-00001`) derived from the cycle's opening year (`school_year`, `opens_on`, or code/name).
   - Multi-semester collision safety: advances `admission_reference_counters.next_value` past any existing `AY<YY>-%` sequence in `admission_attempts` and verifies uniqueness inside its retry loop so a 2nd Semester cycle in `AY 2026–2027` or pre-seeded/imported records never collide on `admission_attempts.reference_code`.
2. **Deep Formatting & Resolution Seam (`ApplicantReference` & `ApplicantReferenceResolver`)**:
   - `ApplicantReference` (`system/app/Admission/Support/ApplicantReference.php`): pure value helper providing `format()`, `formatLegacy()`, `extractSequence()`, `paddedDigits()` (`00001`), `compactNumber()` (`1`), and `candidateCodes()` (`['AY26-00001', 'APP-2026-00001', '00001', '1', ...]`).
   - `ApplicantReferenceResolver` (`system/app/Admission/Support/ApplicantReferenceResolver.php`): cycle- and session-scoped Eloquent resolver (`applyMatch()`, `resolveInCycle()`, `resolveInSession()`, `normalizeForCycle()`) that resolves `AY26-00001`, `00001`, `1`, `2600001`, or legacy `APP-2026-00001` deterministically without substring wildcard false positives (`1` never matches `AY26-00011`) and fails closed on ambiguity.
3. **Result Sheets, Admission Slips & Document Templates**:
   - `ResultSheetPlaceholderService`, `ResultSheetDataProvider`, `TemplateFieldAliasCatalog`, `ResultSheetBuilderSchema`, `AdmissionSlipPrintService`, `DocumentPrintController`, `RenderDocumentPrintItem`, `MasterDataFieldCatalog`, `OfficeDocumentPackCatalog`, `DocumentFieldPolicy`, `ResultSheetTemplateEditor.svelte`, `ResultSheetComponentPreview.svelte`, and Report Surfaces (`AdmissionSlipSurface`, `ApplicationsCensusSurface`, `ClearanceSlipSurface`, `CourseQuotaQualifiersSurface`, `CustomDocumentSurface`, `DailyAdmissionsLogbookSurface`, `ExamSessionAttendanceSurface`, `PassingReportSurface`).
   - Exposes `{{reference_code}}` / `{{applicant_no}}` / `{{applicant_reference}}` (`AY26-00001`), `{{examinee_number}}` (`00001` for 5-digit OMR bubble alignment), and `{{sequence_number}}` (`1` for compact institutional permits).
4. **Spreadsheet Ingestion & Staff Desk Lookups**:
   - `CreateAdmissionAttempt`, `StageImportBatch`, `CommitScoreIngestionBatch` normalize and resolve `1` (Excel leading-zero stripped), `00001`, `2600001`, and `AY26-00001` within the batch's `AcademicCycle`, catching intra-batch duplicates across equivalent shorthand forms.
   - `ProctorDutyController` (`lookupApplicant`, `accommodateApplicant`), `SessionQrCheckinAction`, `ApplicantQrController`, `ConsultationApplicantLookupQuery`, and `SessionSearchSuggestionQuery` accept `1`, `00001`, and `AY26-00001` interchangeably within the active/session cycle.

## Handoff Contract for Test Kit / OMR Workstream

The OMR / Test Kit session owns `system/app/Assessment/Omr/*`, `system/app/Assessment/Actions/Omr/*`, `system/resources/js/Pages/Setup/OmrConfiguration/*`, and `system/resources/js/lib/omrComponents.ts` and can now consume:
- `ApplicantReferenceResolver::applyMatch($query, $applicantNumber, $session->academicCycle)` in `OmrCaptureResolver::eligibleAssignments()` and `OmrScannerSessionResolver::discover()`.
- `ApplicantReference::paddedDigits($attempt->reference_code, $cycle)` (`00001`) for 5-digit `Examinee Number` (`digitsCount = 5`) bubble grids.

## Seed & Recreation

- Existing shared database and demo personas are preserved without destructive reset:
  - Staff Registrar: `registrar.clerk@nexiam.test` / `password`
  - Staff Guidance / TA: `guidance.counselor@nexiam.test` / `password`
  - Applicant Portal Demo: `FCKS-VPJ6` / `2005-02-14` (`/applicant/login`)
- Feature URLs:
  - `/apply` → `/apply/confirmation` (mints `AY26-NNNNN`)
  - `/admissions` (Registrar intake & punch-in)
  - `/setup/report-templates` (Result Sheet & Document Template Studio with `examinee_number` & `sequence_number` bindings)
  - `/imports` (CSV score & applicant ingestion accepting `1`, `00001`, or `AY26-00001`)

## Verified Evidence (2026-10-17)

- **Focused Pest Suite:** `tests/Unit/Admission/ApplicantReferenceTest.php`, `tests/Feature/Admission/ReferenceCodeGeneratorTest.php`, and `tests/Feature/ResultSheet/ApplicantReferenceBindingsTest.php` — **22 passed / 50 assertions** (`85.63s` in Compose).
- **Code Style:** `vendor/bin/pint --dirty --format agent` — **passed**.
- **Production Frontend Build:** `npm run build` — **passed in 59.02s**.
- **OpenSpec Validation:** `openspec validate compact-applicant-reference-and-resolution --strict` — **passed**.
