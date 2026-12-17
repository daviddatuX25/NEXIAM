# Design: Retire Intake Catalog Grades & Standardize Low-Noise Input Suggestions and Display Formatting

## Context
 Full primary-source research and reviewer decisions are recorded in `docs/planning/qa-ergonomics-formatting-and-grades-retirement-plan.md`.

## Decisions

### 1. Low-Noise Suggestion Chip Ergonomics (`ReasonSuggestionChips.svelte`)
- **Visual Quietness:** Previous inline suggestion buttons in `DocumentRequirementsPanel.svelte` used full-size `Button variant="outline" class="min-h-11"` controls that competed visually with primary form actions.
- **New Pattern:** `ReasonSuggestionChips.svelte` renders a compact, quiet flex-wrap row (`gap-1.5 items-center`) with a subtle muted prefix label (`Quick fill:` for `replace` mode or `+ Add:` for `append` mode, `text-[11px] text-muted-foreground select-none`) and compact micro-pill buttons (`rounded-full border border-border/70 bg-muted/35 px-2.5 py-1 text-xs font-normal text-muted-foreground hover:border-border hover:bg-muted hover:text-foreground transition-colors`).
- **Behavior:**
  - `mode="replace"` (default for single-reason dialogs and per-document applicant instructions): clicking a pill sets the bound value to the suggestion text.
  - `mode="append"` (for cumulative internal notes, correction notes, overall request notes): clicking a pill appends the suggestion text using `separator` (default `' — '` or `'\n'`) if not already present in the field, respecting `maxlength`.
  - Never mutates state on mount or triggers network requests on chip click.

### 2. Catalog-Grade Intake Retirement & Consent Preservation (`D-086` 2026-10-11 Amendment)
- **Public Apply & Admission Dossier:**
  - `Admission/Show.svelte` replaces `"Grades & consent"` with a dedicated **"Privacy policy consent"** card (`attempt.consent`) and removes scalar `gwa` badges, `attempt.grades` list, and `"No catalog grades on this attempt."`.
  - `Admission/Apply.svelte` removes `grade_fields` / `grades` inputs and updates legal caption text while keeping `public_policy_id`, `public_policy_revision_id`, `public_policy_digest`, and `terms_accepted` unchanged.
- **Backend, Setup, Import & Seeders:**
  - `AdmissionIntakeData` drops `grades` and `gwa()`.
  - `SubmitAdmissionRequest`, `StoreAdminAdmissionRequest`, `CorrectAdmissionRequest`, `AuthorizeAcceptedAmendmentRequest`, and `ApplicantPortalController` stop validating or accepting `grades`.
  - `/setup/grades` routes, `IntakeGradeFieldController`, `Setup/Grades.svelte`, `GradeScalesDefinition`, and `ComputeSetupReadinessQuery` `grades` category are retired.
  - `ResolvedImportContract`, `ImportController`, `StageImportBatch`, and `CreateAdmissionAttempt` stop advertising or persisting catalog grades / intake `gwa` on applicant imports.
  - Database tables (`intake_grade_fields`, `admission_attempt_grade_values`, `admission_benchmark_subject_bindings`) remain in place so historical rows and TabFM bindings (`RESTRICT` FK) remain valid.

### 3. Shared Date, Timestamp, Enum & Dark-Mode Formatting (`date-utils.js`)
- `parseDate(value)` validates calendar components without JS rollover (`new Date(2026, 1, 31)` rejected) and parses `YYYY-MM-DD` locally without UTC day-shift.
- `formatBirthdateDisplay(isoDate)` formats `YYYY-MM-DD` to readable calendar date (`Sep 25, 2003`) with `'—'` fallback.
- `formatDateTime(instant)` formats ISO-8601 instants to readable date + 12-hour time (`Oct 11, 2026, 11:25 AM`) with `'—'` fallback.
- `formatEnumLabel(value, overrides)` humanizes `snake_case` enum codes (`needs_correction` → `Needs correction`, `in_progress` → `In progress`).
