## MODIFIED Requirements

### Requirement: Guidance applicant-bearing imports MUST respect the Registrar consent boundary

A Guidance-started All-in-One or applicant-bearing Multi-Session import MUST first persist a durable batch and validated rows without creating or mutating `ApplicantIdentity`, `AdmissionAttempt`, `ExamAssignment`, or authoritative `ScoreRecord` data. Unless the explicit All-in-One cycle delegation is enabled, a valid applicant-bearing batch MUST enter `pending_approval`. Guidance MUST NOT execute exam/score work for these rows before Registrar consent.

#### Scenario: Guidance stages an All-in-One batch without delegation
- **WHEN** Guidance stages and validates an All-in-One batch for a cycle with delegation disabled
- **THEN** the batch is `pending_approval` and no applicant, assignment, or score mutations have occurred

#### Scenario: Guidance stages a Multi-Session workbook with new applicants
- **WHEN** Guidance stages a Multi-Session workbook containing applicant data for a cycle
- **THEN** the batch is `pending_approval` and no applicant, assignment, or score mutations have occurred

#### Scenario: Guidance cannot bypass Registrar consent
- **WHEN** Guidance attempts to execute a pending applicant-bearing batch before Registrar consent
- **THEN** the server denies the operation and leaves batch and domain state unchanged

### Requirement: Registrar consent MUST commit applicant intake only

Only an authorized Registrar actor may consent to or reject an applicant-bearing batch in `pending_approval`. Consent MUST process selected eligible applicant rows through canonical applicant/admission Actions only. It MUST NOT create exam assignments or invoke scoring Actions. Consented rows MUST be durably distinguished from rows awaiting Guidance work; rows omitted from a partial consent MUST become terminally skipped. Rejection MUST be terminal and MUST commit no applicant, assignment, or score records.

#### Scenario: Registrar consents to valid rows
- **WHEN** an authorized Registrar consents to selected valid rows of a pending batch
- **THEN** applicant/admission records are created row-atomically, selected rows advance to `awaiting_guidance`, and no assignment or score records are created by the Registrar action

#### Scenario: Registrar cannot create scores or assignments
- **WHEN** a Registrar consents to an All-in-One or Multi-Session batch
- **THEN** no score, revision, or exam-assignment writes occur and no Guidance Action runs under the Registrar actor

#### Scenario: Registrar rejects a batch
- **WHEN** an authorized Registrar rejects a pending batch with a reason
- **THEN** the batch becomes `rejected`, the decision is audited, and no domain rows are committed

### Requirement: Guidance MUST execute the post-consent operation phase

After Registrar consent, only an actor currently authorized for the operation may resume the batch. All-in-One resume requires `guidance.scoring.import`. Multi-Session resume requires `guidance.exam.schedule`; if any score values are present, it additionally requires `guidance.scoring.import`. Guidance resume is a batch-wide action over the exact set of Registrar-consented rows; it accepts no row selection, MUST process all currently applicant-consented rows, and MUST NOT recreate applicant/admission rows. Each row's phase effects MUST commit or roll back together. Completed rows MUST remain completed across retries; failed rows may be retried only through the explicit Guidance phase.

#### Scenario: Guidance completes an All-in-One batch
- **WHEN** an authorized Guidance actor resumes an `awaiting_guidance` All-in-One batch
- **THEN** only consented rows are assessed/scored through canonical Actions and the batch reports actual row outcomes

#### Scenario: Guidance completes a Multi-Session batch
- **WHEN** an actor with `guidance.exam.schedule` resumes a consented workbook batch
- **THEN** all applicant-consented rows are assigned only to their validated target sessions; score writes occur only if the actor also has `guidance.scoring.import`

#### Scenario: Guidance phase replay
- **WHEN** Guidance retries a row whose exam/score phase already completed
- **THEN** no duplicate assignment or score revision is written and the stored row outcome is returned

#### Scenario: Registrar cannot execute Guidance phase
- **WHEN** a Registrar without the required Guidance capability resumes a consented batch
- **THEN** the operation is denied and no assessment or score state changes

### Requirement: Cross-office phase state MUST be explicit, scoped, and idempotent

The non-delegated applicant-bearing path MUST be `pending_approval → awaiting_guidance → completed`, or `pending_approval → rejected`. Each operation MUST lock and recheck batch status/type, institution/cycle scope, current capabilities, and eligible row membership. Consent and direct-commit actions with a row-selection field MUST reject explicitly empty selections and foreign, duplicate, or ineligible IDs. Guidance resume is deliberately batch-wide and MUST reject the presence of a `selected_row_ids` field; it processes only the exact rows consented by Registrar. Replays MUST return stored outcomes without repeating phase writes.

#### Scenario: Wrong batch type or stale phase
- **WHEN** approval or Guidance resume targets a batch type or phase not eligible for that action
- **THEN** the server returns a typed conflict/validation failure and performs no domain writes

#### Scenario: Empty selection
- **WHEN** a caller explicitly submits an empty row selection for consent or execution
- **THEN** the operation is rejected and no rows are processed

### Requirement: Cycle delegation MUST be explicit, narrow, and default-deny

`academic_cycles.allow_guidance_all_in_one_intake` MUST default to `false`. When enabled by an authorized Registrar setup actor, it delegates the applicant-consent phase for All-in-One imports only to Guidance. A Guidance actor with `guidance.scoring.import` may then complete both applicant and score phases without a Registrar decision. The setting MUST NOT grant Guidance scoring capability, permit a Registrar to import scores, apply to Multi-Session or other modes, or bypass validation, row atomicity, audit, or idempotency.

#### Scenario: Default cycle requires Registrar consent
- **WHEN** a cycle is created without an explicit delegation setting
- **THEN** Guidance All-in-One batches require Registrar applicant consent

#### Scenario: Registrar enables cycle delegation
- **WHEN** an authorized Registrar enables `allow_guidance_all_in_one_intake` for a cycle and Guidance stages a valid combined batch
- **THEN** Guidance may complete applicant intake and scores under its own actor, with no Registrar approval action

#### Scenario: Guidance lacks score capability
- **WHEN** cycle delegation is enabled but the Guidance actor lacks `guidance.scoring.import`
- **THEN** direct combined execution is denied

#### Scenario: Registrar cannot use delegation to import scores
- **WHEN** a Registrar-only actor stages or commits score-bearing combined data
- **THEN** the server denies combined processing; the actor may use applicant-only mode only

### Requirement: PostgreSQL score source constraints MUST allow authoritative imports

The PostgreSQL source constraint for both `score_records` and `score_revisions` MUST accept `import` in addition to the existing supported sources. The migration MUST retain all previous allowed source values and all other uniqueness, validity, and audit invariants.

#### Scenario: Guidance import source is persisted
- **WHEN** the authorized Guidance phase writes a score record and revision with `source = 'import'`
- **THEN** PostgreSQL accepts both rows under the named source checks

#### Scenario: Unsupported source remains rejected
- **WHEN** a score record or revision is written with an unsupported source
- **THEN** PostgreSQL rejects the write through its source constraint

### Requirement: Import Hub MUST provide a clear, office-safe workflow

The shared `/imports` surface MUST present authorized Applicant Intake, Score Intake, and Guidance-owned Exam Sessions modes without defaulting to All-in-One. Auto-detection MUST be advisory; ambiguous classification MUST require explicit resolution. Upload, durable row review, execution, pending Registrar consent, and history MUST be visually distinct. Actionable batches MUST be discoverable independently of the latest-history limit. Registrar review MUST expose applicant fields and row errors only, not score payloads. The interface MUST state whether an action imports applicants, requests Registrar consent, or resumes Guidance exam/score work.

#### Scenario: Office-specific default
- **WHEN** a Registrar, Guidance scorer, or Guidance exam scheduler opens `/imports`
- **THEN** the default operation is authorized for that user and no unauthorized mode appears selected

#### Scenario: Registrar reviews consent
- **WHEN** Registrar opens an actionable pending batch
- **THEN** the queue shows count, uploader/cycle, source sheet/row, applicant-only preview, validation outcomes, and explicit consent/reject actions

#### Scenario: Guidance sees a pending receipt
- **WHEN** Guidance stages a non-delegated applicant-bearing batch
- **THEN** a durable receipt states batch ID, cycle, row counts, pending Registrar consent, and a tracking destination

#### Scenario: Specialized import entry
- **WHEN** a user opens the collapsed specialized-import section
- **THEN** it lists only supported imports for which the actor has destination capability: answer-sheet bundles, result-sheet documents, benchmark sets, or report-template document authoring; each destination rechecks authorization

### Requirement: Spreadsheet analysis MUST suggest type safely and minimize data exposure

Analysis MUST distinguish demographic identity fields from applicant-number identifiers and recognize aptitude columns from the active resolved catalog. More than one non-empty data sheet indicates Multi-Session topology, not authorization. Blank score cells MUST NOT count as score records; numeric zero MUST count as populated. Low-confidence or mixed schemas MUST be unresolved rather than silently routed. Analysis MUST NOT return full raw payloads or arbitrary columns.

#### Scenario: Score file with applicant number is not applicant intake
- **WHEN** a file contains applicant number and active aptitude score columns but no demographic identity fields
- **THEN** analysis suggests Score Intake and never Applicant Intake or All-in-One

#### Scenario: Blank sheets do not trigger Multi-Session
- **WHEN** a workbook has multiple worksheets but exactly one non-empty data sheet
- **THEN** analysis does not suggest Multi-Session topology

#### Scenario: Blank scores do not become records
- **WHEN** demographics include aptitude headers but all score cells are blank
- **THEN** analysis suggests Applicant Intake and no score records are created

#### Scenario: Unknown columns contain sensitive values
- **WHEN** a spreadsheet includes unmapped fields
- **THEN** those values are excluded from analysis and Registrar review projections
