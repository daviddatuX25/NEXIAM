# Tasks: Retire Intake Catalog Grades & Standardize Low-Noise Input Suggestions and Display Formatting

## 1. Phase 0 — Authority & OpenSpec Setup
- [x] 1.1 Append 2026-10-11 Catalog-Grade Intake Retirement amendment to `docs/greenfield-foundation/decisions/D-086-intake-grades-and-privacy-consent.md`
- [x] 1.2 Create OpenSpec change `retire-intake-catalog-grades-and-standardize-input-display` (`proposal.md`, `design.md`, `specs/admission-grade-retirement-and-input-ergonomics/spec.md`, `tasks.md`, `TRACEABILITY.md`, `HANDOFF.md`)

## 2. Slice S3 — Shared Low-Noise Suggestion & Formatting Primitives
- [x] 2.1 Extend `system/resources/js/lib/date-utils.js` with component-validated `parseDate`, `formatBirthdateDisplay`, `formatDateTime`, `formatInstantTime`, and `formatEnumLabel`
- [x] 2.2 Create `system/resources/js/Components/kit/ReasonSuggestionChips.svelte` with compact, low-noise micro-pill styling (`replace` and `append` modes, `maxlength` guard, accessible keyboard buttons) and `system/resources/js/lib/reason-suggestions.js`
- [x] 2.3 Expand `system/app/Admission/Support/DocumentCorrectionInstructionSuggestions.php` with concise Registrar document templates (`Present for Registrar inspection`, `Provide missing document`, `Provide clearer copy`, `Present original with photocopy`)
- [x] 2.4 Add Vitest unit coverage in `system/tests/frontend/date-utils.test.ts` and `system/tests/frontend/reason-suggestion-chips.test.ts`

## 3. Slice S1 & S2 — Backend Catalog-Grade Retirement (Admission, Setup, Import & Seeders)
- [x] 3.1 Remove `grades` and `gwa()` from `AdmissionIntakeData.php`, remove dynamic `grades.*` validation from `SubmitAdmissionRequest.php`, `StoreAdminAdmissionRequest.php`, `CorrectAdmissionRequest.php`, `AuthorizeAcceptedAmendmentRequest.php`, and `ApplicantPortalController.php`, and remove grade writes/projections from `SubmitAdmissionAttempt.php`, `PunchInAdmissionAttempt.php`, `CorrectAdmissionAttempt.php`, `AuthorizeAcceptedAdmissionAmendment.php`, `AmendPendingAdmissionAttempt.php`, `ResubmitApplicationCorrection.php`, `ApplicantApplyController.php`, `AdmissionReviewController.php`, and `ShowAdmissionAttemptQuery.php`
- [x] 3.2 Retire `/setup/grades` routes (`routes/web.php`), `IntakeGradeFieldController.php`, `StoreIntakeGradeFieldRequest.php`, `UpdateIntakeGradeFieldRequest.php`, `Setup/Grades.svelte`, `GradeScalesDefinition.php`, `SetupReadinessRegistry.php`, and the `grades` category in `ComputeSetupReadinessQuery.php`
- [x] 3.3 Remove intake catalog grade advertising and persistence from `ResolvedImportContract.php`, `ImportController.php`, `StageImportBatch.php`, and `CreateAdmissionAttempt.php` while preserving assessment score columns
- [x] 3.4 Migrate `PracticePrerequisites.php`, `BaseStageSeeder.php`, `SeedSetupStage.php`, `DatabaseSeeder.php`, `E2Helpers.php`, and demo seeders to grade-free applicant creation while keeping historical schema tables and `GovernanceDemoSeeder` benchmark bindings intact
- [x] 3.5 Implement Always-On Document Checklist (`EnsureAttemptRequirementChecklist.php`, `AttemptRequirementChecklistQuery.php` live catalog projection when `set === null`, and atomic ensure-on-write in `VerifyAdmissionAttemptDocument.php` and `RecordRequirementInternalNote.php`)

## 4. Slice S4 — Admission, Document Review, Applicant & Registrar UI Pilot
- [x] 4.1 Update `DocumentRequirementsPanel.svelte` to remove the manual `"Initialize requirements"` gate (rendering checklist cards whenever `items.length > 0`), use compact, low-noise `ReasonSuggestionChips` for `applicant_instruction` (`replace`), staff-only `internal_remarks` (`append`), and composer `overallNote` (`append`), format `observation.verified_at` and `request.recorded_at` with `formatDateTime`, and add dark-mode classes to remaining amber alerts
- [x] 4.2 Update `Admission/Show.svelte` to replace `"Grades & consent"` / `"No catalog grades on this attempt."` with a dedicated **"Privacy policy consent"** card, fix `birthdate` UTC-shift with `formatBirthdateDisplay` / `formatDate`, and add compact `ReasonSuggestionChips` to the Dismiss, Ask applicant to correct, Revert to pending, Reconsider acceptance, and Reissue access key dialogs
- [x] 4.3 Update `Admission/Apply.svelte`, `Admission/Create.svelte`, `Admission/Edit.svelte`, `Admission/IntakeCorrectionFields.svelte`, `Applicant/MyApplication.svelte`, `Applicant/Correction.svelte`, `Applicant/ProgramChoice.svelte`, `Registrar/EnrollmentEligibility.svelte`, and walkthrough tour files (`manifest.ts`, `types.ts`, `applicant-apply-guide.ts`, `applicant-my-application.ts`) to remove catalog grades, humanize `attempt.status` (`Needs correction`), and mount compact `ReasonSuggestionChips`
- [x] 4.4 Update and run affected Pest, Vitest, Production Vite build, and Playwright verification suites for Slices S1–S4

## 5. Subsequent Domain Rollout Slices (S5–S8)
 - [x] 5.1 Slice S5: Consultation, Program Head / Dean & TabFM UI (`ApplicantEvidenceBar.svelte` Grade 12 removal, `HollandRadarHexagon.svelte` CHED CMO priority strand alignment conversion for selected program context, `ProgramPriorityStrandSeeder.php`, `TabFmResultView.svelte`)
- [ ] 5.2 Slice S6: Examination, Assessment, OMR (`Capture.svelte` `abstainReason` bound input fix), Release & Schedules UI
- [ ] 5.3 Slice S7: Import, Communications & Setup UI (`Import/{Index,Review}.svelte`, `Communications/**`, `Setup/**`)
- [ ] 5.4 Slice S8: Downstream TabFM & Retention Boundary Regression Suite (`TabFmGradeRetirementBoundaryTest.php`)
