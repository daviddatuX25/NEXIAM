## Context

In the legacy system, applicant intake and score ingestion were siloed across disparate controllers, requiring repeated manual trips per session. Single-sheet limitations forced staff to manually split workbooks. Furthermore, required fields were hardcoded in code rather than institutionally configurable, leaving universities unable to enforce fields like SHS Strand or GWA without code changes.

This design introduces an institutional intake field policy catalog under Setup, revisioned per academic cycle, and a unified dynamic ingestion pipeline that supports multi-sheet, multi-session, and All-in-One single-pass ingestion.

## Goals / Non-Goals

**Goals:**
- Provide an institutional setup interface (`/setup/intake-fields`) to configure required, optional, and disabled intake fields.
- Safeguard database constraints and D-085 applicant authentication by enforcing a non-negotiable code-owned floor (`first_name`, `last_name`, `birthdate`, `sex`, `course_preference_1`).
- Support native multi-sheet Excel files, allowing sheet selection and session allocation.
- Execute All-in-One single-pass ingestion (identity, admission attempt, exam assignment, score records) through canonical domain actions within row-isolated transactions.
- Replace fragile session storage with durable database staging (`import_batches`, `import_batch_rows`) supporting collision-safe idempotency and selective confirmation.
- Implement dual-entry navigation: a Global Import Hub in the sidebar (`/imports`) and contextual deep-link buttons on `/admissions` and `/grading`.
- Unify field policy resolution between public web intake (`SubmitAdmissionRequest`) and spreadsheet import validation.

**Non-Goals:**
- Custom user-defined ad-hoc database columns (fields map to a strictly typed, code-owned registry).
- Direct OMR scanner image analysis inside the spreadsheet importer (OMR remains an assisted camera/scanner workflow that feeds into score records).
- Automated applicant credential fabrication (no dummy `@nexiam.local` emails).

## Decisions

### 1. Code-Owned Field Registry with Non-Negotiable Floor
- **Decision:** Fields are defined by an enum registry (`IntakeFieldKey`). `first_name`, `last_name`, `birthdate`, `sex`, and `course_preference_1` are permanently designated `SYSTEM_MANDATORY`.
- **Rationale:** `applicant_identities.birthdate` and `sex` are `NOT NULL` in PostgreSQL and essential for identity deduplication. D-085 locks applicant portal authentication to `access_key + birthdate`; making birthdate optional would create unauthenticated accounts.
- **Alternatives Considered:** Free-form string fields (rejected: risks unmapped data, SQL errors, and auth lockouts).

### 2. Cycle-Bound Policy Versioning & Shared Public Resolver
- **Decision:** `IntakeFieldPolicy` records are grouped into revisions keyed by `(institution_id, academic_cycle_id, version)`. Staged batches and admission attempts record the policy version ID. The compiled policy is consumed by both `SubmitAdmissionRequest` and the import pipeline.
- **Rationale:** Prevents mid-season requirement changes from retroactively invalidating previously accepted applicants while guaranteeing parity between public portal forms and back-office spreadsheet ingestion.
- **Alternatives Considered:** Global mutable settings row (rejected: alters validation retrospectively for all historic data).

### 3. Aggregate Action Routing & Row-Atomic Transactions
- **Decision:** The ingestion orchestrator executes one database transaction per selected examinee row, invoking canonical domain actions (`CreateAdmissionAttempt`, `AssignDirectAssessmentSession`, `RecordScore`) rather than creating raw models.
- **Rationale:** Preserves aggregate boundaries, domain events, and audit logs. If score encryption or attempt creation fails on row 42, row 42 rolls back completely and marks `failed`, while sibling valid rows remain safely committed and retryable.
- **Alternatives Considered:** One giant transaction for all 5,000 rows (rejected: one bad row crashes the entire batch, defeating selective confirmation).

### 4. Collision-Safe Batch & Row Idempotency
- **Decision:** Batch fingerprint: `sha256(institution_id + cycle_id + policy_version + file_hash)`. Row idempotency key: `sha256(batch_fingerprint + sheet_name + row_index + normalized_payload_hash)`.
- **Rationale:** Prevents collisions across cycles and institutions, enables deduplication on re-upload, and safely supports partial retries.
- **Alternatives Considered:** Using only row ordinal or raw content (rejected: collides across files and re-runs).

### 5. Native Multi-Sheet Architecture
- **Decision:** The spreadsheet parser enumerates all worksheets via `PhpSpreadsheet`. The pre-upload analyzer exposes an interactive sheet selector, allowing staff to toggle sheets and map individual tabs to specific exam sessions or combine them into a single batch.
- **Rationale:** Matches real-world testing center workbooks (e.g. `Room 101 - Morning`, `Room 102 - Afternoon`).
- **Alternatives Considered:** Demanding staff upload CSV only (rejected: forces manual workbook splitting).

### 6. Durable Database Staging over Session Storage
- **Decision:** Staged batches and rows are persisted in `import_batches` and `import_batch_rows`.
- **Rationale:** Storing 5,000 parsed rows in PHP session cookies or session cache causes memory exhaust and session dropouts. Database staging allows resumability, error export, and auditability.
- **Alternatives Considered:** Redis/session cache storage (rejected: non-durable, cannot be audited or resumed across days).

### 7. Explicit Capability Enforcement (GF-21)
- **Decision:** Register `CapabilityCatalog::REGISTRAR_APPLICATIONS_IMPORT = 'registrar.applications.import'` and `CapabilityCatalog::GUIDANCE_SCORING_IMPORT = 'guidance.scoring.import'`. Hub viewing allows either key, but All-in-One commits strictly enforce both capability sets or delegated office lead authority.
- **Rationale:** Prevents privilege escalation where an actor holding only Admissions capability could mutate scoring records.

### 8. Unified Grade Authority via IntakeGradeField
- **Decision:** GWA and Senior High grades remain owned by `IntakeGradeField` (D-086). The import schema resolver merges core field policies with active grade field definitions.
- **Rationale:** Prevents duplicate, contradictory requiredness settings between web forms and spreadsheet imports.

## Risks / Trade-offs

- **Risk:** Large spreadsheet imports (5,000+ rows) causing N+1 database queries during policy validation.
  - **Mitigation:** The validation engine compiles a cached `ResolvedImportContract` in memory once per batch before iterating rows.
- **Risk:** Staff uploading files without applicant email addresses when email is configured as optional.
  - **Mitigation:** The system registers the examinee as an on-file paper applicant without generating fake `@nexiam.local` emails. Portal login remains access key + birthdate per D-085.
- **Risk:** Cross-sheet relational workbooks failing naive column checks.
  - **Mitigation:** In relational topology, required column validation evaluates joined row data rather than individual sheet headers.

## Contextual modal initial-state repair — 2026-10-20

The scoring CTA smoke exposed a null-analysis render crash in the existing shared contextual modal: its footer read `analysis.total_rows` before a file was analyzed. This repair preserves legacy `Grading/Import.svelte` upload-before-preview shape and the existing modal layout under FR-030/GF-22; no template-builder extension or ingestion-rule change is authorized by it. Given either contextual import mode opens with no analysis, the dialog renders and its Review rows action is disabled. Given analysis is available, the footer uses that result's row count. Existing capability/scope, exact-kit/target readiness, staging transactions, audit and idempotency stay unchanged. No row is created by opening or dismissing the dialog.
