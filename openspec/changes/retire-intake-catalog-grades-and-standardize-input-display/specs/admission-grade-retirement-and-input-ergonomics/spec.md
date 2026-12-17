## ADDED Requirements

### Requirement: Catalog-Grade Intake Retirement and Privacy Consent Separation
The system SHALL retire digital catalog-grade capture, validation, setup readiness checks, and display from active Public Apply, Registrar intake/review/correction/amendment, Applicant Portal, and applicant imports while preserving exact-revision `PublicPolicy` consent and historical grade/binding database integrity.

#### Scenario: Admission detail dossier renders Privacy policy consent without catalog grades
- **WHEN** authorized staff view `/admissions/{attempt}` (`Admission/Show.svelte`)
- **THEN** the dossier SHALL render a dedicated **Privacy policy consent** card showing the attempt's recorded consent provenance (`attempt.consent`) and SHALL NOT render `"Grades & consent"`, scalar GWA badges, catalog grade rows, or `"No catalog grades on this attempt."`

#### Scenario: Public apply and staff/applicant corrections succeed without catalog grades
- **WHEN** an applicant submits `/apply` with valid designated `PublicPolicy` consent or staff/applicant submits `/admissions/create`, `/admissions/{attempt}/edit`, or `/applicant/correction`
- **THEN** the system SHALL validate and persist the application without requiring or writing `admission_attempt_grade_values` or intake `gwa`, while preserving any historical grade values on existing attempts during unrelated edits

#### Scenario: Setup readiness and routes exclude retired intake grade catalog
- **WHEN** staff view `/setup` or request `/setup/grades`
- **THEN** `ComputeSetupReadinessQuery` and `SetupReadinessRegistry` SHALL exclude the retired `grades` category and `/setup/grades` SHALL return 404

### Requirement: Low-Noise Contextual Suggestion Chips
The system SHALL provide compact, low-noise suggestion pills (`ReasonSuggestionChips.svelte`) for document review instructions, internal notes, and admission lifecycle action reasons without auto-populating or auto-submitting on mount.

#### Scenario: Document checklist and admission dialogs offer compact click-to-fill and click-to-append suggestions
- **WHEN** authorized staff open the deficiency instruction editor, internal note editor, or document correction request composer in `DocumentRequirementsPanel.svelte`, or open Dismiss, Ask applicant to correct, Revert to pending, Reconsider acceptance, or Reissue access key in `Admission/Show.svelte`
- **THEN** the UI SHALL render compact suggestion pills that replace standalone reason/instruction fields or append to cumulative note fields on click while leaving the textarea editable and respecting `maxlength`

### Requirement: Standardized Date, Timestamp, and Enum Display Formatting
The system SHALL format ISO-8601 timestamps, calendar birthdates, and `snake_case` enum statuses using shared helpers in `system/resources/js/lib/date-utils.js` without UTC calendar-day shifts or raw ISO string output.

#### Scenario: Document checklist history and admission dossier format timestamps and birthdates cleanly
- **WHEN** a user views `DocumentRequirementsPanel.svelte` verification/request history or `Admission/Show.svelte` / `Admission/Edit.svelte`
- **THEN** `verified_at` and `recorded_at` timestamps SHALL render human-readable date and time via `formatDateTime`, `birthdate` SHALL render without UTC day-shift via `formatBirthdateDisplay` / `formatDate`, and `attempt.status` badges SHALL render humanized labels (`Needs correction`) without underscores
