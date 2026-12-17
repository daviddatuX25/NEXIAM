## 1. Deep Module Seam (`ApplicantReference` & `ApplicantReferenceResolver`)

- [x] 1.1 Create `system/app/Admission/Support/ApplicantReference.php` with pure formatting and parsing methods: `cycleYearTwoDigits()`, `cycleYearFourDigits()`, `format()`, `extractSequence()`, `paddedDigits()`, `compactNumber()`, and `candidateCodes()`.
- [x] 1.2 Create `system/app/Admission/Support/ApplicantReferenceResolver.php` with `applyMatch()`, `resolveInCycle()`, `resolveInSession()`, and `normalizeForCycle()`, failing closed (`null`) on zero or ambiguous matches.
- [x] 1.3 Update `system/app/Admission/Support/ReferenceCodeGenerator.php` to mint `AY<YY>-<05d>` codes (e.g. `AY26-00001`), advance past any existing `AY<YY>-` sequences across semesters in the same academic year, and verify uniqueness inside its retry loop.
- [x] 1.4 Add unit and feature tests (`system/tests/Unit/Admission/ApplicantReferenceTest.php` and `system/tests/Feature/Admission/ReferenceCodeGeneratorTest.php`) covering `AY26-00001` minting, multi-semester sequence continuity, and candidate resolution (`AY26-00001`, `00001`, `1`, `2600001`, `APP-2026-00001`) without substring false positives (`1` never matching `AY26-00011`).

## 2. Result Sheets, Admission Slips & Document Templates

- [x] 2.1 Update `ResultSheetPlaceholderService.php`, `TemplateFieldAliasCatalog.php`, and `ResultSheetBuilderSchema.php` to expose `{{examinee_number}}` (`00001`) and `{{sequence_number}}` (`1`) alongside `{{applicant_reference}}` / `{{applicant_no}}` / `{{applicant_number}}` (`AY26-00001`), and update builder sample references to `AY26-00001` (`00001`).
- [x] 2.2 Update `AdmissionSlipPrintService.php`, `DocumentPrintController.php`, and `RenderDocumentPrintItem.php` to inject `examinee_number` (`00001`) and `sequence_number` (`1`) into student-grain print contexts.
- [x] 2.3 Update `MasterDataFieldCatalog.php`, `OfficeDocumentPackCatalog.php`, `DocumentFieldPolicy.php`, `ResultSheetTemplateEditor.svelte`, `ResultSheetComponentPreview.svelte`, and report surface sample payloads (`AdmissionSlipSurface`, `ApplicationsCensusSurface`, `ClearanceSlipSurface`, `CourseQuotaQualifiersSurface`, `CustomDocumentSurface`, `DailyAdmissionsLogbookSurface`, `ExamSessionAttendanceSurface`, `PassingReportSurface`) to include the compact bindings and `AY26-00001` sample codes.
- [x] 2.4 Add feature/unit tests verifying that Result Sheet and Admission Slip rendering outputs `AY26-00007`, `00007`, and `7` for `{{reference_code}}`, `{{examinee_number}}`, and `{{sequence_number}}`.

## 3. Spreadsheet Ingestion & Staff Desk Lookups

- [x] 3.1 Update `CreateAdmissionAttempt.php`, `StageImportBatch.php`, and `CommitScoreIngestionBatch.php` to normalize and resolve `applicant_number` inputs (`1`, `00001`, `2600001`, `AY26-00001`, `APP-2026-00001`) via `ApplicantReferenceResolver` within the batch's `AcademicCycle`, including canonical duplicate detection across equivalent shorthand representations.
- [x] 3.2 Update `ProctorDutyController.php` (`lookupApplicant` and `accommodateApplicant`), `SessionQrCheckinAction.php`, and `ApplicantQrController.php` to resolve manual shorthand inputs (`1`, `00001`, `AY26-00001`) within the target session or active `AcademicCycle`.
- [x] 3.3 Update `ConsultationApplicantLookupQuery.php` and `SessionSearchSuggestionQuery.php` so numeric shorthand queries (`00001` or `1`) include exact candidate matches via `ApplicantReference::candidateCodes()` alongside existing name/reference search.
- [x] 3.4 Update notification template samples (`CommunicationTemplateRegistry.php`, `AdmissionClearanceNotificationTemplate.php`) from `APP-2026-0812` to `AY26-00812` and run focused Pest tests, Pint, and Vite build verification.

## 4. Parallel Handoff to Test Kit / OMR Agent (External Scope)

- [x] 4.1 Hand off `ApplicantReference` and `ApplicantReferenceResolver` contract to the Test Kit / OMR workstream to wire `OmrCaptureResolver`, `OmrScannerSessionResolver`, `ConfirmOmrPendingCaptureIdentity`, `AdoptOmrPendingCapture`, and the 5-digit default `Examinee Number` (`digitsCount = 5`) in Answer Sheet Studio.
