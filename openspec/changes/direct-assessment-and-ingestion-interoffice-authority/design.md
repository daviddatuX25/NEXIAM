## Context

All-in-One ingestion spans distinct authorities: applicant identity/admission is Registrar-owned; exam assignment and scores are Guidance-owned. Existing code violates that boundary: Registrar approval calls a composite action that creates applicants, assignments, and scores under the Registrar actor. The batch must become an explicit consent/execution workflow rather than treating approval as score-import authority.

Multi-session workbooks combine applicant intake with exam-session assignment and may contain scores. They are Guidance exam operations (`guidance.exam.schedule`), not Registrar import actions. If a workbook introduces new applicant records, it must use the same Registrar-applicant-consent then Guidance-execution split.

Direct Assessment remains a separate late/same-day assessment path. It must not manufacture ordinary scheduling. It preserves accepted-attempt eligibility, attendance/submission evidence, canonical scoring and release invariants, GF-21 authorization, audit/idempotency, and concurrency safety.

The Import Hub is a shared surface for authorized office-specific operations. A beginner should upload first and let the server suggest a type; sensitive operations remain server-authorized, and the UI must not imply that analysis or preview is a committed import.

## Goals / Non-Goals

**Goals:**
- Separate Registrar applicant consent from Guidance assessment, session assignment, and score execution for non-delegated applicant-bearing batches.
- Keep cycle delegation explicit, narrow, default-deny, and Registrar-controlled.
- Simplify imports into progressive upload, inspection, durable review, and execution.
- Show Registrar a privacy-minimized applicant review without exposing score payloads.
- Provide office-specific approval, history, and actual specialized-import entry points without mixing file parsers.
- Preserve canonical Actions, GF-21 authorization, audit/idempotency, row-atomic phase effects, and PostgreSQL constraints.
- Create a Direct Assessment cohort and session atomically and race-safely.

**Non-Goals:**
- Granting Guidance general Registrar authority or Registrar any score-import authority.
- Treating Registrar consent as score or exam-assignment authorization.
- Creating room/time reservations, ordinary session publication, proctor duties, or monitoring for Direct Assessment.
- Making auto-detection authoritative or silently mutating domain data.
- Listing setup links that do not perform an actual import operation.

## Decisions

### Interoffice approval and delegation

1. **Separate phase ownership.** Guidance-started All-in-One and applicant-bearing Multi-Session batches are durably staged. Without explicit All-in-One delegation, applicant-bearing batches enter `pending_approval`; staging creates no applicant, assignment, or score records.
2. **Registrar consent is applicant-only.** An authorized Registrar may approve or reject only an applicant-bearing batch in `pending_approval`. Approval invokes applicant/admission Actions for selected valid rows only; it MUST NOT create exam assignments or call `RecordScores`. Consented rows advance to an explicit applicant-consented phase; unselected rows become terminally skipped. Registrar UI shows applicant fields, source sheet/row, and validation status, not score values.
3. **Guidance executes assessment.** After Registrar consent, Guidance resumes the batch. Multi-Session execution requires `guidance.exam.schedule`; any non-empty score payload additionally requires `guidance.scoring.import`. All-in-One execution requires `guidance.scoring.import`. These phases use canonical assignment/scoring Actions and MUST NOT recreate applicant/admission rows. Per-row failures remain explicit and safely retryable.
4. **Batch state and idempotency.** Legal non-delegated flow is `pending_approval → awaiting_guidance → completed`, or `pending_approval → rejected`. Each phase locks and checks batch type/status, institution/cycle scope, current capability, and durable phase outcomes. Consent and direct-commit operations accept explicit row IDs and reject empty, foreign, duplicate, or ineligible selections. Guidance resume is deliberately batch-wide: it has no selection field and processes the exact rows consented by Registrar. Replays return stored results without repeating completed writes.
5. **Delegation is Registrar-controlled auto-consent for All-in-One only.** `allow_guidance_all_in_one_intake` defaults false. When an authorized Registrar enables it for a cycle, Guidance with `guidance.scoring.import` may create applicant/admission data and perform assessment/scoring in the same All-in-One operation; the Guidance actor remains the score-writing actor. This setting does not bypass Registrar consent for Multi-Session applicant intake, cannot grant Guidance scoring capability, cannot permit a Registrar to import scores, and does not apply to other modes.
6. **No Registrar-originated combined import.** A Registrar without Guidance scoring capability may use applicant-only import. Combined data requiring scores or session assignment cannot be committed by that Registrar; Guidance must initiate the workflow.

### Import Hub interaction

1. **Office-specific modes.** Applicant intake is available only with `registrar.applications.import`; score intake only with `guidance.scoring.import`; Multi-Session only with `guidance.exam.schedule` and with Guidance scoring capability additionally required when scores are present. Combined All-in-One is an advanced Guidance-started workflow. A Registrar with actionable pending batches sees the queue as the default view.
2. **Auto-detect is advisory.** `/imports/analyze` suggests applicant, score, combined, or multi-sheet topology from active intake policy and active aptitude catalog. Applicant numbers are not demographic fields. More than one populated sheet indicates Multi-Session topology, not authorization. Blank score cells do not create scores; numeric zero is populated. Ambiguous/incomplete matches require user resolution; staging rechecks mode and capabilities.
3. **Progressive disclosure.** Shared page views are Upload, Pending Approval, and Batch History. Explicit upload presets remain honored. Specialized-import cards are collapsed and link only to verified import actions, filtered by destination capability.
4. **Durable review.** Analysis does not return row PII. After staging, a durable review reads rows with source sheet/row, allowlisted fields, status, and errors. Registrar consent projection excludes scores. Selection distinguishes select-all-eligible from an empty selection. Counts and receipts describe actual phase outcomes.
5. **Recoverable receipts.** Guidance sees a receipt with batch ID, cycle, selected/eligible row counts, current phase, and durable tracking link. Pending count is queried independently of the recent-history limit.
6. **Templates and specialized imports.** The spreadsheet template download uses the active cycle's resolved policy and aptitude catalog. A collapsed secondary section links only to verified non-spreadsheet import operations: OMR answer-sheet bundles, result-sheet document templates, admission benchmark sets, and report-template document authoring where the actor can author at least one report surface. Destination routes independently authorize requests.

### Direct Assessment architecture

1. **Schedule-free mode.** The Direct Assessment command bypasses slot planning/reservation, ordinary session scheduling/publication, and monitoring/proctor assignment. It creates a durable completed `ExamSession` for the cohort, labelled Direct Assessment and identified with `EX-DIR-{cycle}-{ulid}`. Its room may be absent and no schedule timestamps are required; ordinary sessions retain their existing requirements.
2. **Atomic cohort boundary.** The command validates Test Administrator capability and accepted/eligible attempts before writes. It acquires `AssignmentPlanningMutex::DOMAIN_EXAM` and executes one transaction. Affected attempts are locked in ascending primary-key order and revalidated under lock. Replays cannot duplicate sessions or assignments.
3. **Assessment evidence and grading.** For each assigned attempt, record attendance `present` and submission `submitted` through canonical contracts, with actor/time/audit/idempotency. Open exactly one appropriate `GradingSession`. Score completeness, corrections, finalization, and release continue through ordinary workflows.
4. **Role-based redirect.** The adapter directs the actor only to a capability-authorized grading or assessment surface. Redirect choice never grants access.
5. **Unique cohort identity.** Normalize and order cohort membership before idempotency/fingerprint computation. Enforce stable cohort identity and database uniqueness; replay resolves to the existing result.

### Schema modifications

- `academic_cycles`: add non-null `allow_guidance_all_in_one_intake`, default false.
- `import_batches` and `import_batch_rows`: persist applicant-consent and Guidance-execution phases and outcomes through a forward-only migration preserving history.
- PostgreSQL score-source constraints retain prior values and add `import`.
- Direct Assessment schema and uniqueness requirements remain as specified by the direct-assessment capability.

## Risks / Trade-offs

- Applicant creation and Guidance assessment are no longer one cross-office transaction. Durable `awaiting_guidance` state makes this explicit; Guidance retries must not recreate applicant/admission rows.
- Registrar review must not expose scores or arbitrary raw spreadsheet data. Project only approved fields and rely on escaped rendering.
- Auto-detection may be wrong; it is a suggestion and cannot authorize or execute an operation.
- Multi-session assignment has a separate `guidance.exam.schedule` capability; score columns are additionally guarded by `guidance.scoring.import`.
- Phase replays can create partial work if row outcomes and counters are not locked together; use batch/row locks, stable outcomes, and separate idempotency identities.
- PostgreSQL Compose runtime is required to verify check constraints and locking behavior.
