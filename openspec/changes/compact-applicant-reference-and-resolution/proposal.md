## Why

Applicant and Notice of Admission (NOA) references currently mint verbose `APP-YYYY-NNNNN` strings (e.g. `APP-2026-00001`) while downstream lookups, CSV score imports, and OMR bubble grids require exact string equality against `admission_attempts.reference_code`. Adopting the compact `AY<YY>-<05d>` canonical format (e.g. `AY26-00001`) alongside a shared resolution and formatting seam allows printed permits, result sheets, spreadsheets, desk check-ins, and 5-digit OMR examinee grids (`00001` or `1`) to interoperate deterministically without cross-semester collisions or duplicate-check bypasses.

## What Changes

- **Compact Canonical Reference Generation (`AY<YY>-<05d>`)**: Update `ReferenceCodeGenerator` to mint `AY<YY>-<05d>` codes (e.g. `AY26-00001`) derived from the cycle's opening academic year, with multi-semester sequence continuity and existence-checked retry loops so two cycles in the same academic year or prior seeded/imported rows never collide on `admission_attempts.reference_code`.
- **Deep Formatting & Resolution Seam (`ApplicantReference` & `ApplicantReferenceResolver`)**: Introduce a shared module in `App\Admission\Support` that:
  - Extracts and formats the canonical reference (`AY26-00001`), the 5-digit OMR examinee number (`00001`), and the unpadded sequence number (`1`).
  - Resolves shorthand numeric inputs (`00001`, Excel-stripped `1`, or 7-digit `2600001`), canonical `AY26-00001` codes, and legacy/seeded `APP-2026-00001` codes within an `AcademicCycle` or `ExamSession` without loose substring false positives.
- **Result Sheet, Admission Slip & Document Template Bindings**: Expose `{{reference_code}}` / `{{applicant_no}}` (`AY26-00001`), `{{examinee_number}}` (`00001`), and `{{sequence_number}}` (`1`) across `ResultSheetPlaceholderService`, `AdmissionSlipPrintService`, `DocumentPrintController`, `RenderDocumentPrintItem`, `MasterDataFieldCatalog`, `OfficeDocumentPackCatalog`, and the Result Sheet Studio / Template Editor previews, updating sample references from `APP-2026-***` / `NOA-2026-***` to `AY26-00001` (`00001`).
- **Spreadsheet Ingestion & General Desk Lookups**: Wire `CreateAdmissionAttempt`, `StageImportBatch`, `CommitScoreIngestionBatch`, `ProctorDutyController`, `SessionQrCheckinAction`, `ApplicantQrController`, `ConsultationApplicantLookupQuery`, and `SessionSearchSuggestionQuery` to `ApplicantReferenceResolver` so staff and CSVs can supply `1`, `00001`, or `AY26-00001` interchangeably within the active cycle.
- **Modular OMR Handoff Boundary**: Keep OMR scanner/capture actions and Answer Sheet Studio files untouched in this change so the parallel Test Kit / OMR workstream can consume `ApplicantReference` and `ApplicantReferenceResolver` cleanly without merge conflicts.

## Capabilities

### New Capabilities
- `applicant-reference-and-resolution`: Canonical `AY<YY>-<05d>` reference generation, multi-semester collision safety, shorthand numeric resolution (`00001` / `1` / `AY26-00001`), and dual full/compact template bindings across Result Sheets, Admission Slips, ingestion, and staff desk lookups.

### Modified Capabilities

## Impact

- **Admission & Reference Generation**: `system/app/Admission/Support/ReferenceCodeGenerator.php`, `system/app/Admission/Support/ApplicantReference.php` (new), `system/app/Admission/Support/ApplicantReferenceResolver.php` (new), `system/app/Admission/Actions/CreateAdmissionAttempt.php`.
- **Result Sheets, Admission Slips & Document Templates**: `system/app/ResultSheet/Support/ResultSheetPlaceholderService.php`, `system/app/ResultSheet/Data/ResultSheetDataProvider.php`, `system/app/ResultSheet/Data/TemplateFieldAliasCatalog.php`, `system/app/ResultSheet/Builder/ResultSheetBuilderSchema.php`, `system/app/Reports/Services/AdmissionSlipPrintService.php`, `system/app/Reports/Surfaces/*`, `system/app/DocumentTemplate/MasterDataFieldCatalog.php`, `system/app/DocumentTemplate/OfficeDocumentPackCatalog.php`, `system/app/Http/Controllers/Reports/DocumentPrintController.php`, `system/app/Jobs/Printing/RenderDocumentPrintItem.php`, `system/resources/js/Components/ResultSheet/*`.
- **Ingestion & Desk Lookups**: `system/app/Ingestion/Actions/StageImportBatch.php`, `system/app/Ingestion/Actions/CommitScoreIngestionBatch.php`, `system/app/Http/Controllers/Examination/ProctorDutyController.php`, `system/app/Examination/Actions/SessionQrCheckinAction.php`, `system/app/Http/Controllers/Staff/ApplicantQrController.php`, `system/app/Consultation/Queries/ConsultationApplicantLookupQuery.php`, `system/app/Examination/Queries/SessionSearchSuggestionQuery.php`.
- **Out of Scope (Delegated to Test Kit / OMR Agent)**: `system/app/Assessment/Omr/*`, `system/app/Assessment/Actions/Omr/*`, `system/resources/js/Pages/Setup/OmrConfiguration/*`, `system/resources/js/lib/omrComponents.ts`.
