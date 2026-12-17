## Why

The existing All-in-One ingestion path can create applicant, assessment, and score records in one operation, but its Registrar approval path crosses office authority: an authorized Registrar can trigger score writes under Registrar identity. Guidance must be able to prepare and validate combined data without writing domain records; Registrar consent may create applicant/admission records only; Guidance must execute exam-assignment and scoring work under Guidance capability. A cycle-level delegation policy is needed for institutions that explicitly allow a capable Guidance actor to complete both phases directly.

Direct Assessment is a separate operational path for a late or same-day cohort. It must not manufacture a scheduled examination or pass through scheduling and monitoring workflows merely to obtain assessment and grading context. It preserves accepted-attempt eligibility, attendance/submission evidence, canonical scoring and release invariants, GF-21 authorization, and concurrency safety.

The Import Hub also needs a beginner-friendly entry flow that recommends a spreadsheet type, explains validation, provides a real staged-row review, and exposes only actual specialized import operations.

## What Changes

- Add `allow_guidance_all_in_one_intake` to `academic_cycles`, defaulting to false. Non-delegated Guidance All-in-One imports are staged for Registrar consent. Consent commits applicant/admission rows only; Guidance separately performs exam-assignment and score work under Guidance capabilities. Rejection writes no domain records. Explicit cycle delegation permits only an actor holding every required capability to complete both phases directly.
- Extend import batch and row phases with durable phase outcomes, audit evidence, and idempotency boundaries.
- Update PostgreSQL `score_records` and `score_revisions` source constraints to accept `import` while preserving existing values and invariants.
- Support Direct Assessment sessions without room/time scheduling, with nullable `exam_sessions.room_id` and a nullable `label`; create a unique completed session per cohort using `EX-DIR-{cycle}-{ulid}`.
- Create a durable Direct Assessment context and open grading without ordinary scheduling, publication, proctor monitoring, or slot-reservation workflows; serialize cohort creation and lock attempts deterministically.
- Redesign `/imports` around capability-specific upload, pending Registrar consent, and batch history views; make auto-detection advisory, preview rows safely, and link to capability-authorized specialized import operations.
- Preserve contextual Applicant and Score entry points only when they honor the same capabilities, cycle, and honest action semantics.

## Capabilities

### New Capabilities

- `direct-assessment`: Authorized Test Administrators can create an atomic, schedule-free Direct Assessment cohort, bind eligible accepted attempts, record the required assessment lifecycle evidence, open grading, and continue to the role-appropriate workflow.
- `ingestion-interoffice-approval`: Guidance can stage and validate combined applicant/score imports; Registrar consent commits applicant/admission effects only; Guidance separately commits assessment and score effects; cycle-scoped delegation permits a capable Guidance actor to complete both phases.

### Modified Capabilities

- `dynamic-ingestion-pipeline`: Import batch states, type detection, preview, and commit authorization incorporate office-specific authority and the cycle-scoped delegation toggle.
- Assessment persistence: Direct Assessment sessions may omit a room and have a label; PostgreSQL score source checks permit authoritative imported score records/revisions.

## Impact

- Database migrations and Eloquent persistence for `academic_cycles`, `import_batches`, `import_batch_rows`, `exam_sessions`, `score_records`, and `score_revisions`; verify PostgreSQL-specific constraints on the Compose runtime.
- Import staging, type analysis, scoped preview, phase Actions, authorization, history/queue projections, and Svelte UI.
- Direct Assessment Actions, session/assignment/attendance/submission/grading integrations, and role-based redirects.
- Pest behavior/security coverage, developer seeds, and HANDOFF evidence.
