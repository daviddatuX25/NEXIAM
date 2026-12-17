# OMR Operational Workbench

## ADDED Requirements

### Requirement: Separate route hosts mount one shared nested workbench
The system SHALL retain separate route/host surfaces while requiring all OMR hosts to mount one nested `OmrWorkbench` module:

- `/grading/sessions/{gradingSession}/omr` SHALL remain the route-bound production host.
- `/setup/exam-materials/omr-test` SHALL remain the Setup-owned diagnostic host.
- `/grading/omr` SHALL remain the generic production intake/discovery host.

`OmrWorkbench` SHALL own the same operator rhythm on each host: capture/preflight → context resolution → processing → evidence → review → recovery or typed terminal outcome. Host shells SHALL supply only route-owned authorization, context labels, and the server projection. They SHALL NOT duplicate stage/review state or expose an execution-kind switch.

#### Scenario: Operator opens route-bound grading capture
- **WHEN** an authorized operator opens `/grading/sessions/{gradingSession}/omr`
- **THEN** the host mounts `OmrWorkbench` with the production authority adapter and `execution_kind=production`
- **AND** the page projects the production roster, batch, persisted sheets, recovery queue, and authoritative run status
- **AND** it offers no Dry Run control, diagnostic pseudo-sheet, or execution-kind switch

#### Scenario: Operator opens Setup OMR Test
- **WHEN** an authorized assessment staff member opens `/setup/exam-materials/omr-test`
- **THEN** the host mounts the same `OmrWorkbench` with the diagnostic authority adapter and `execution_kind=diagnostic`
- **AND** the visible stage rhythm and evidence/review interaction match the production workbench
- **AND** the host exposes only diagnostic terminal actions

#### Scenario: Legacy mode query is supplied to grading
- **WHEN** the grading URL includes `mode=dry_run` or an execution-kind claim
- **THEN** the server ignores or rejects the client claim and returns the route's production projection
- **AND** no grading Dry Run mutation or diagnostic asset route exists

### Requirement: Generic scanner adopts into production
The generic `/grading/omr` host SHALL use Applicant Number evidence for bounded server discovery and SHALL adopt an exact-one eligible submitted/frozen candidate into the production authority adapter and the same nested workbench. It SHALL never select diagnostic execution or infer a session from time, room, handwriting, name, birthdate, signature, observed Set, or a client claim.

#### Scenario: Exact-one generic match
- **WHEN** the server finds exactly one eligible assignment with a recorded submission and frozen seat/material allocation
- **THEN** it issues a server-owned adoption/continuation identity bound to a production run
- **AND** the nested workbench continues with the same production capture, evidence, review, recovery, and completion rhythm

#### Scenario: Generic match is unresolved, ambiguous, or missing submission
- **WHEN** zero, multiple, or submission-missing candidates are returned
- **THEN** the generic host shows the typed discovery/recovery state and bounded server actions
- **AND** it creates no diagnostic run and projects no answer key or score

### Requirement: Execution kind is immutable and server-owned
Each run SHALL store one closed `execution_kind` enum: `production` or `diagnostic`. The server SHALL derive it from the authorized route and authority adapter when the run is created. The client SHALL NOT set, replace, or convert it through a URL, form, status payload, or command. Every status, evidence, and command projection SHALL carry the run identity and execution kind; foreign or stale context SHALL be rejected before persistence.

#### Scenario: Background status has a foreign kind
- **WHEN** a status response has a different session, run, or execution kind, or a non-newer revision
- **THEN** the workbench ignores it
- **AND** preserves current selection and unsaved review decisions

#### Scenario: Client replays a command across kinds
- **WHEN** a client sends a diagnostic command to a production run or a production command to a diagnostic run
- **THEN** the server returns a typed denied/stale response before invoking an adapter
- **AND** no production or diagnostic state is changed

### Requirement: Capability and command projection is closed
The server SHALL project a finite route- and execution-kind-filtered capability/command set. The closed capability values SHALL be `capture`, `review`, `resolve_applicant`, `resolve_display_code`, `resolve_duplicate`, `quarantine`, `select_session`, `production_complete`, `diagnostic_compare`, and `diagnostic_complete` as applicable. The closed command union SHALL be `capture_start`, `capture_retry`, `review_save`, `resolve_applicant`, `resolve_display_code`, `resolve_duplicate`, `quarantine_capture`, `select_session`, `production_complete`, `diagnostic_compare`, and `diagnostic_complete`. The client SHALL render only commands in the current projection; no generic arbitrary-action dispatcher, client-authored command name, or mode switch is permitted.

#### Scenario: Unprojected command is submitted
- **WHEN** a client submits a command absent from the current route/kind projection
- **THEN** the server rejects it with a typed denied or stale response
- **AND** no authority adapter writes state

### Requirement: Production and diagnostic authority adapters are structurally distinct
The shared workbench and processing orchestrator SHALL depend on typed context, evidence, review, and terminal-outcome ports. The production adapter SHALL resolve real session, assignment, submission, frozen seat, material snapshot, and production persistence. The diagnostic adapter SHALL resolve explicitly test-owned aggregates and diagnostic persistence. They SHALL not share a repository that can cross the boundary, a scattered `dryRun` boolean, or a generic write dispatcher.

#### Scenario: Equivalent contexts use different adapters
- **WHEN** production and diagnostic aggregates provide equivalent scan, template, applicant, submission, seat, Set, and key facts
- **THEN** the shared processing and review outcomes are identical
- **AND** only context construction, authorized persistence, and terminal outcome differ

### Requirement: Run state is server-owned and revision guarded
The workbench SHALL consume one server-owned run-status snapshot containing route context, session when production, run, immutable `execution_kind`, revision, stage, known-unit progress, page/sheet/batch state, permitted commands/capabilities, and owner-grouped attention items.

#### Scenario: Background status refresh succeeds
- **WHEN** the status snapshot matches the expected route context, run, and execution kind with a newer revision
- **THEN** the client applies the snapshot without replacing the current sheet selection or dirty review decisions

#### Scenario: Refresh is delayed or denied
- **WHEN** status requests fail, expire, or return denied capability
- **THEN** the workbench exposes a stale, retrying, expired, or denied state
- **AND** retries transient failures with bounded backoff and no overlapping request

#### Scenario: Confirmation follows a background update
- **WHEN** an operator confirms with a revision older than the locked authoritative production batch snapshot
- **THEN** production confirmation is rejected without partial scoring

### Requirement: Intake is manifest-driven
The workbench SHALL accept camera, upload, and multi-file Batch intake through a visible manifest with immutable client capture identifiers, captured intake method, multi-page grouping, deduplication, sequential backpressure, per-entry progress, and explicit retry. Intake completion SHALL NOT automatically finalize either kind of run.

#### Scenario: Mixed intake is queued
- **WHEN** an operator selects files in Auto or Manual and changes method before later files
- **THEN** each manifest entry retains the method captured when it was queued

#### Scenario: Duplicate file is selected
- **WHEN** a file with the same stable upload fingerprint is already present
- **THEN** the manifest refuses the duplicate without submitting it

### Requirement: Evidence presentation is shared
The workbench SHALL use `OmrDiagnosticEvidencePanel` for the desktop side-by-side review, its focus-modal wrapper, and the mobile evidence dock. Expanding the mobile review dock MAY pause new Auto capture but SHALL NOT cancel an in-flight upload or recognition operation.

#### Scenario: Operator changes evidence presentation
- **WHEN** the operator opens or closes the focus modal or mobile dock
- **THEN** current sheet, page, zoom, and review state remain attached to the same evidence session on either host

### Requirement: Attention is recovery-owner grouped
Unresolved sheets SHALL remain visible in Needs attention grouped by the recovery catalog's responsible owner. Each item SHALL preserve the server-projected primary action, support code, and safe technical detail. Production projections SHALL withhold answer keys and expected vectors; diagnostic expected vectors MAY appear only in authorized comparison evidence.

#### Scenario: Repair returns to the workbench
- **WHEN** an operator follows a recovery destination and returns through the bounded continuation
- **THEN** the workbench restores the same run and sheet when that context is still authorized and unexpired

### Requirement: Setup owns diagnostic Dry Run persistence and outcome
Dry Run SHALL remain beside answer-sheet verification under Setup, linked from the three-area Exam Materials hub to `/setup/exam-materials/omr-test`. The Setup host SHALL call the shared capture-analysis, evidence, review, and recovery path through the diagnostic adapter. It MAY persist immutable diagnostic captures, evidence, reviews, comparisons, and a diagnostic outcome, but SHALL be unable to create or change production captures, page claims, scores, releases, activation, assignment/submission state, or qualification state.

#### Scenario: Setup staff runs Dry Run
- **WHEN** authorized setup staff opens an eligible marker-bearing answer-sheet version and submits a supported image through OMR Test
- **THEN** the nested workbench returns normalized diagnostic evidence and the projected comparison/outcome
- **AND** the interface identifies the operation as a Setup diagnostic that writes no production data
- **AND** the grading-session workbench remains unchanged

#### Scenario: Diagnostic outcome is exact
- **WHEN** a diagnostic effective-answer vector equals its declared expected vector
- **THEN** the diagnostic outcome may report a passing comparison
- **AND** no production score, release, activation, page claim, or qualification record is created or changed

### Requirement: Production completion and physical qualification are independent
Only a production run with a fresh authorized revision MAY execute `production_complete`, which commits the existing production score/receipt contract. `diagnostic_complete` SHALL be available only to the diagnostic adapter and SHALL record an immutable diagnostic outcome. Neither terminal action SHALL mutate physical qualification. Successful Dry Run, generated fixtures, rehearsal captures, diagnostic outcomes, and production score receipts SHALL NOT satisfy the separate genuine printer/device corpus, measurement, pinned-baseline, approver, and qualification-report gate.

#### Scenario: Production completion is stale
- **WHEN** the production revision changes after validation
- **THEN** `production_complete` is rejected without a partial score or release write

#### Scenario: Diagnostic terminal command reaches production
- **WHEN** a diagnostic terminal command or outcome identifier is replayed against a production route
- **THEN** the server rejects it by execution kind and the production completion state remains unchanged
