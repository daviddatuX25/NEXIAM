## ADDED Requirements

### Requirement: Multi-Sheet Workbook Detection & Session Allocation
The ingestion engine SHALL inspect all worksheets in an uploaded spreadsheet workbook (`XLSX`, `XLS`, `CSV`). Staff SHALL be able to include or exclude specific sheets and map distinct sheets to target exam sessions or combine them into a single ingestion batch.

#### Scenario: Ingesting multi-session exam workbook
- **WHEN** a staff member uploads an Excel workbook containing `Batch 1 - Morning` and `Batch 2 - Afternoon` sheets
- **THEN** both sheets are recognized, examinee counts are enumerated, and each sheet can be assigned to its respective exam session target.

### Requirement: Single-Pass All-in-One Ingestion via Aggregate Actions
When an ingestion payload contains both examinee demographic fields and aptitude score columns, the ingestion orchestrator SHALL invoke canonical aggregate domain actions to create `ApplicantIdentity`, `AdmissionAttempt`, `ExamAssignment` (within a Direct Assessment or scheduled context), and `ScoreRecord` rows rather than writing models directly around aggregate boundaries.

#### Scenario: Ingesting combined applicants and score sheet
- **WHEN** an authorized user holding both admissions and scoring capabilities uploads an All-in-One spreadsheet
- **THEN** the system executes the domain actions atomically, producing canonical domain events, audit logs, and encrypted score records without manual navigation across scheduling, monitoring, or grading pages.

### Requirement: Row-Atomic Transaction Boundaries & Partial Batch Resumability
Each selected examinee row in an ingestion batch SHALL execute within its own row-isolated database transaction. If any stage of a row's processing throws an exception (e.g. score encryption error, duplicate key), that row's mutations SHALL roll back completely and record status `failed` on `import_batch_rows`, while preceding and subsequent valid rows SHALL remain committed and retryable.

#### Scenario: Partial batch import with row failure
- **WHEN** an import batch of 100 rows encounters a database error on row 42
- **THEN** row 42 rolls back completely without leaving orphaned identity records, its error is recorded on `import_batch_rows`, and the remaining 99 valid rows commit successfully.

### Requirement: Collision-Safe Batch Fingerprint & Row Idempotency
The ingestion engine SHALL derive a deterministic batch fingerprint over `(institution_id, academic_cycle_id, policy_version_id, file_hash)` and row idempotency keys over `(batch_fingerprint, sheet_name, row_index, normalized_payload_hash)`. Repeated ingestion requests using identical inputs SHALL return existing row outcomes without duplicate record creation.

#### Scenario: Re-uploading an already processed file
- **WHEN** staff re-upload an identical spreadsheet
- **THEN** the system recognizes the batch fingerprint and existing row idempotency keys, avoiding duplicate attempts or duplicate score records.

### Requirement: Policy-Driven Pre-Upload Health Checklist & Column Mapping
The ingestion analyzer SHALL provide immediate, real-time pre-upload verification checks (`format`, `size`, `rows`, `required_columns`, `fuzzy_aliases`, `session_allocation`) based on the active academic cycle's compiled `IntakeFieldPolicy`. It SHALL display an interactive column mapping table showing source headers mapped to internal properties with status badges.

#### Scenario: Detecting missing institutionally required column
- **WHEN** an uploaded file is missing a column configured as `INSTITUTION_REQUIRED` in the active cycle's field policy
- **THEN** the health checklist marks the required columns check as failed, listing the missing field, and prevents execution until corrected.

### Requirement: Dual-Entry Navigation Access & Mode-Specific Capability Gating
The system SHALL surface the ingestion engine via a dedicated Global Import Hub in the sidebar (`/imports`) and contextual action buttons on `/admissions` and `/grading`. While hub page viewing requires either `registrar.applications.import` OR `guidance.scoring.import`, write actions SHALL enforce strict mode-specific capability sets: All-in-One ingestion strictly requires both admissions and scoring capabilities.

#### Scenario: Unauthorized user attempting All-in-One commit
- **WHEN** a user with only Admissions capability attempts to commit an All-in-One batch containing score mutations
- **THEN** the server rejects the commit with a 403 authorization error.
