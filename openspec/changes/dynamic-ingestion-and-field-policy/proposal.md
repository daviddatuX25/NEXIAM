## Why

In the legacy system, applicant intake and score ingestion were isolated silos requiring up to 5 manual cross-page stops per session (Applications $\rightarrow$ Scheduling $\rightarrow$ Monitoring $\rightarrow$ Grading $\rightarrow$ Score Import). Furthermore, workbooks were limited to a single sheet, and required fields were hardcoded in code rather than institutionally configurable. 

This change establishes a single-pass dynamic ingestion pipeline capable of ingesting examinee demographics, multi-session sheets, and aptitude scores in one atomic transaction, paired with an institutional field policy catalog on the Setup page to govern which intake fields are required, optional, or disabled.

## What Changes

- **Setup Intake & Import Field Policy (`/setup/intake-fields`):** Adds an institutional setup category under Governance & Intake allowing administrators to configure requirement rules (`REQUIRED`, `OPTIONAL`, `DISABLED`) per field, while preserving a non-negotiable code-owned floor (`first_name`, `last_name`, `birthdate`, `sex`, `course_preference_1`) to safeguard database constraints and D-085 applicant authentication.
- **Academic Cycle Policy Versioning:** Policies are versioned and pinned to the active `AcademicCycle`, preventing mid-season requirement changes from retroactively breaking previously accepted applicants.
- **Dynamic Ingestion Engine:** Replaces the rigid single-sheet importer with a multi-sheet and multi-session engine that inspects all worksheet tabs, auto-detects schema shape (Applicants Only, Scores Only, or All-in-One), and binds examinee identity, exam assignment, and score records in a single database transaction.
- **Preserved & Elevated Pre-Upload Health Checklist:** Retains the proven pre-upload analysis checklist (format, size, rows, required columns, fuzzy aliases) and interactive column mapping table (`Your Header` $\rightarrow$ `Mapped Property`), with real-time feedback powered by the active cycle's field policy.
- **Staged Batch Preview & Error Isolation:** Persists parsed batches and rows in durable database tables (`import_batches`, `import_batch_rows`) with explicit row statuses (`valid`, `invalid`, `duplicate`, `skipped`), per-row error drilldowns, and selective commit checkboxes.
- **Dual-Entry Navigation Access:** Surfaces a dedicated **Global Import Hub** in the staff sidebar under `System`/`Operations` (`/imports`) alongside retained contextual buttons on `/admissions` (`[ Import Applicants ]`) and `/grading` (`[ Import Scores ]`) that deep-link with pre-scoped presets.

## Capabilities

### New Capabilities
- `intake-field-policy`: Institutional field requirement governance managed under Setup, versioned per academic cycle, with code-owned mandatory constraints and unified grade field integration.
- `dynamic-ingestion-pipeline`: Unified multi-sheet and all-in-one spreadsheet ingestion engine with pre-upload checklist analysis, interactive column mapping, staged batch persistence, and single-pass atomic commitment.

### Modified Capabilities
None. (Existing specs in `openspec/specs/` do not cover intake field policies or data ingestion).

## Impact

- **Database:** Introduces `intake_field_policies`, `import_batches`, and `import_batch_rows` tables.
- **Controllers & Actions:** Introduces `IntakeFieldPolicyController` (`/setup/intake-fields`), `ImportController` (`/imports`), and domain ingestion actions.
- **Setup Readiness:** Updates `ComputeSetupReadinessQuery` to evaluate the readiness of the active cycle's intake field policy.
- **Staff UX:** Adds `/imports` to `StaffNavigationBuilder`, updates `/admissions` and `/grading` headers with contextual import buttons, and adds `/setup/intake-fields`.
- **Security & Authorization:** Enforces GF-21 `CapabilityAuthorizer` checks (`registrar.setup.manage`, `registrar.applications.import`, `guidance.scoring.import`).
