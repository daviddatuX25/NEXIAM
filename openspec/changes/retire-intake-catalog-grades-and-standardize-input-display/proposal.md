# Proposal: Retire Intake Catalog Grades & Standardize Low-Noise Input Suggestions and Display Formatting

## Why
1. **Catalog Grade Retirement (`D-086` Part A Amendment, 2026-10-11):** Collecting digital catalog grades (`intake_grade_fields` / `admission_attempt_grade_values` / intake `gwa`) during public apply, staff punch-in/correction, and applicant imports is no longer required by the institution, and produced confusing `"Grades & consent"` / `"No catalog grades on this attempt."` states on `/admissions/{attempt}`. Physical report card (`Form 138 / SF9` or `TOR`) verification is already handled through the Registrar Document Checklist, and examination qualification uses exam/aptitude scores.
2. **Low-Noise QA Reason & Input Suggestions:** Staff reviewing documents and admission records repeatedly enter standard institutional reasons (document inspection instructions, internal checklist notes, application dismissal/correction/reopen/reconsider/reissue reasons, clearance revocation). Bulky buttons or verbose suggestion headers create visual clutter; staff need a compact, low-noise micro-pill bar (`ReasonSuggestionChips.svelte`) that fills or appends text on click without visual noise.
3. **Consistent Date, Timestamp, Enum & Dark-Mode Formatting:** Several operational surfaces render raw ISO-8601 strings (`verified_at`, `recorded_at`, `starts_at`, `created_at`), parse date-only `YYYY-MM-DD` strings via `new Date()` (causing UTC timezone day shifts on birthdates), or expose raw `snake_case` status codes (`Needs_correction`, `IN_PROGRESS`).

## What Changes
- **Workstream 1 (Catalog Grade Retirement — Slices S1, S2, S4, S8):**
  - Retire `grade_fields` and `grades` capture, validation, props, and writes from Public Apply, Staff Admission Create/Show/Edit/Correction, Applicant Portal (`MyApplication`, `Correction`), Setup Readiness (`/setup/grades`, `GradeScalesDefinition`, `ComputeSetupReadinessQuery`), Import (`ResolvedImportContract`, `StageImportBatch`, `CreateAdmissionAttempt`), and ordinary demo/practice seeders.
  - Replace the `"Grades & consent"` card and `"No catalog grades on this attempt."` on `Admission/Show.svelte` with a dedicated **"Privacy policy consent"** card while preserving the exact-revision `PublicPolicy` consent flow (`D-086` 2026-10-08 amendment).
  - Retain `intake_grade_fields`, `admission_attempt_grade_values`, and `admission_benchmark_subject_bindings` schema tables and existing rows untouched so historical attempts and TabFM benchmark bindings remain valid.
- **Workstream 2 (Low-Noise Reason & Input Suggestion Chips — Slices S3, S4, S5, S6, S7):**
  - Introduce `ReasonSuggestionChips.svelte` and `reason-suggestions.js` using compact, quiet micro-pills (`text-xs`, muted border/background, single inline label) with explicit `replace` or `append` semantics.
  - Expand `DocumentCorrectionInstructionSuggestions.php` to 4 concise Registrar document templates and add compact suggestion chips to `DocumentRequirementsPanel.svelte` (applicant instruction, staff-only internal note, overall request note) and `Admission/Show.svelte` / `Edit.svelte` / `IntakeCorrectionFields.svelte` / `EnrollmentEligibility.svelte` / `ProgramChoice.svelte`, followed by Consultation/PH (`S5`), Exam/Assessment/OMR (`S6`), and Import/Comms/Setup (`S7`).
- **Workstream 3 (Shared Date, Timestamp, Enum & Dark-Mode Formatting — Slices S3–S7):**
  - Extend `system/resources/js/lib/date-utils.js` with component-validated `parseDate`, `formatBirthdateDisplay`, `formatDateTime`, `formatInstantTime`, and `formatEnumLabel`.
  - Remediate raw ISO timestamp displays (`verified_at`, `recorded_at`, etc.), `YYYY-MM-DD` UTC-shift birthdate formatting, `snake_case` enum badges, and remaining light-only dark-mode alert classes.

## Capabilities
### New Capabilities
- `admission-grade-retirement-and-input-ergonomics`: Retires intake catalog grade capture/readiness while preserving `PublicPolicy` consent and historical/TabFM FK integrity, and standardizes low-noise suggestion chips and date/timestamp/enum formatting.

## Impact
- `docs/greenfield-foundation/decisions/D-086-intake-grades-and-privacy-consent.md`
- `system/app/Admission/**`, `system/app/Setup/**`, `system/app/Ingestion/**`, `system/database/seeders/**`
- `system/resources/js/lib/{date-utils.js,reason-suggestions.js}`, `system/resources/js/Components/kit/ReasonSuggestionChips.svelte`
- `system/resources/js/Components/Admission/DocumentRequirementsPanel.svelte`, `system/resources/js/Pages/Admission/**`, `system/resources/js/Pages/Applicant/**`, `system/resources/js/Pages/Registrar/**`
