## ADDED Requirements

### Requirement: Separate route hosts mount one shared nested OMR workbench
The system SHALL retain separate route/host surfaces for production grading, Setup diagnostics, and generic production discovery:

- `/grading/sessions/{session}/omr` SHALL remain the route-bound production host.
- `/setup/exam-materials/omr-test` SHALL remain the Setup-owned diagnostic host.
- `/grading/omr` SHALL remain the generic production intake/discovery host.

Each host SHALL mount the same nested `OmrWorkbench` module. That module SHALL own and render the same operator rhythm—capture/preflight, context resolution, processing, evidence, review, recovery, and a typed terminal outcome—without duplicating host-specific stage or review state. A host shell and its server projection may change labels, context, authorization, persistence, and terminal command, but SHALL NOT create a second workbench flow or expose an execution-kind switch.

#### Scenario: Production and Setup mount the same rhythm
- **WHEN** an authorized operator opens the route-bound grading host or the Setup OMR Test host
- **THEN** each host mounts `OmrWorkbench` with the same ordered capture, processing, evidence, review, and recovery states
- **AND** production shows a production completion action while Setup shows only a diagnostic outcome action

#### Scenario: Generic discovery adopts production
- **WHEN** `/grading/omr` receives an Applicant Number and the server finds exactly one eligible submitted assignment with a frozen allocation
- **THEN** the server creates or adopts an immutable production run and mounts `OmrWorkbench` through the production authority adapter
- **AND** zero, multiple, or missing-submission candidates remain bounded discovery/recovery states with no diagnostic fallback

### Requirement: Execution kind is immutable and server-owned
Every run SHALL carry one server-bound `execution_kind` from the closed enum `production | diagnostic`. The route and authority adapter SHALL determine the value when the run is created; the browser SHALL NOT provide, replace, or convert it through a URL, form field, status payload, or command. Status, evidence, and command projections SHALL repeat the run identity and execution kind, and the server SHALL reject foreign, stale, or mismatched context before any adapter write.

#### Scenario: Hosts create their only legal kind
- **WHEN** a run starts from `/grading/sessions/{session}/omr` or an exact-one generic adoption
- **THEN** its server projection carries `execution_kind=production`
- **AND** a run started from `/setup/exam-materials/omr-test` carries `execution_kind=diagnostic`

#### Scenario: Client attempts a kind conversion
- **WHEN** a client replays a diagnostic command against a production run or changes the execution-kind claim
- **THEN** the server rejects the command before persistence
- **AND** it performs no production score, release, page-claim, activation, or qualification write

### Requirement: Dry Run and OMR Scoring share one processing chain
The system SHALL execute capture preflight, session/material-context resolution, Applicant Number and QR resolution, processing, evidence projection, item review, effective-answer projection, and terminal confirmation through one application orchestrator for `production` and `diagnostic` execution kinds. Production and diagnostic authority adapters SHALL be separate implementations of the typed context/persistence ports; parity SHALL NOT be implemented as a `dryRun` boolean branch or duplicated resolver/scoring engine.

#### Scenario: Same input in both execution kinds
- **WHEN** equivalent production and diagnostic aggregates provide the same scan, template, applicant, submission, seat, Set, and key facts
- **THEN** recognition, resolver outcomes, evidence classifications, review behavior, and effective answers are identical
- **AND** only context construction, authorized persistence, and the terminal outcome differ

#### Scenario: Resolver failure in diagnostic execution
- **WHEN** a diagnostic fixture has a missing submission, seat, key, invalid QR, duplicate, or identity conflict
- **THEN** it receives the same typed blocking outcome, recovery owner, and recovery contract as production
- **AND** no expected vector or diagnostic shortcut clears the failure

### Requirement: Capability and command projection is closed
The server SHALL return one route- and execution-kind-filtered projection of allowed capabilities and commands. The closed capability set SHALL be `capture`, `review`, `resolve_applicant`, `resolve_display_code`, `resolve_duplicate`, `quarantine`, `select_session`, `production_complete`, `diagnostic_compare`, and `diagnostic_complete` as applicable; the closed command union SHALL be `capture_start`, `capture_retry`, `review_save`, `resolve_applicant`, `resolve_display_code`, `resolve_duplicate`, `quarantine_capture`, `select_session`, `production_complete`, `diagnostic_compare`, and `diagnostic_complete`. The client SHALL render only projected commands. There SHALL be no generic arbitrary-action dispatcher, client-authored command name, or mode-specific switch that bypasses server authorization.

#### Scenario: Command is not projected
- **WHEN** a client submits a command absent from the current route/kind projection
- **THEN** the server returns a typed denied or stale response
- **AND** neither authority adapter writes state

### Requirement: Diagnostic persistence and outcome are production-isolated
The diagnostic adapter MAY persist immutable diagnostic captures, processing evidence, review decisions, comparison results, and one diagnostic outcome in a diagnostic namespace. It SHALL be structurally unable to create or change production captures, page claims, scores, releases, activation, assignment/submission state, or physical qualification state. `diagnostic_complete` SHALL never be accepted by the production adapter, and `production_complete` SHALL never be projected by the diagnostic adapter.

#### Scenario: Diagnostic execution completes
- **WHEN** Setup staff finish review and invoke the projected diagnostic terminal command
- **THEN** the system records an immutable diagnostic outcome and any authorized comparison evidence
- **AND** no production capture, page claim, score, release, activation, or qualification record is created or changed

#### Scenario: Diagnostic output is presented to production
- **WHEN** a client attempts to use a diagnostic outcome as a production receipt or score confirmation
- **THEN** the server rejects the cross-kind reference
- **AND** the production run remains governed only by its production authority adapter

### Requirement: Expected vectors are comparison-only
The diagnostic adapter MAY carry a declared expected answer vector for authorized comparison. Expected answers SHALL be introduced only after detection, context/material resolution, review, and effective-answer projection. They SHALL NOT influence detection, geometry or transform selection, QR or Applicant Number resolution, answer-key selection, recovery outcomes, score projection, or command availability. Production projections SHALL never include diagnostic expected vectors.

#### Scenario: Expected vector differs from detected answers
- **WHEN** a diagnostic run compares its effective answers with a declared expected vector
- **THEN** the system records the difference as comparison evidence in the diagnostic outcome
- **AND** it does not rerun detection, select a different transform/key, or manufacture a production score

#### Scenario: Expected vector is exact
- **WHEN** all diagnostic effective answers equal the declared expected vector
- **THEN** the diagnostic comparison may pass
- **AND** the result remains diagnostic evidence and does not qualify, activate, release, or complete production

### Requirement: Physical qualification remains independent
The system SHALL NOT treat a successful diagnostic run, generated fixture, rehearsal capture, diagnostic outcome, or production scoring receipt as production physical qualification. Qualification SHALL remain a separate genuine printer/device corpus, measurement, pinned-baseline, approver, and qualification-report gate.

#### Scenario: Diagnostic run passes all software checks
- **WHEN** a diagnostic run completes with exact expected results
- **THEN** production activation remains blocked until the separate real printer/device corpus, measurements, pinned baseline, and qualification report pass
- **AND** no diagnostic command may mutate qualification state

### Requirement: Shared parity is proven at behavioral seams
The system SHALL verify parity at the shared orchestrator, authority-adapter ports, server projections, and browser workbench boundaries rather than by duplicating host-specific assertions.

#### Scenario: Host parity regression
- **WHEN** either host maps the same resolver code, review decision, or effective answer differently
- **THEN** focused parity verification fails before the change can be completed

### Requirement: Shared evidence has responsive presentations
The system SHALL use one evidence/review implementation as an embedded desktop panel, optional focused modal, and mobile review dock without duplicating selection or unsaved decision state.

#### Scenario: Desktop operator reviews a sheet
- **WHEN** a sheet is selected on a supported desktop width
- **THEN** its synchronized evidence, issues, decisions, and recovery actions appear beside the capture/gallery context on either host

#### Scenario: Mobile operator reviews an issue
- **WHEN** the mobile review dock opens
- **THEN** new Auto acquisition pauses, in-flight processing continues, the selected issue remains stable, and essential controls remain operable without swipe-only gestures

### Requirement: Live processing uses one guarded run contract
The system SHALL project authoritative page, sheet, and batch status through one run-scoped contract containing route context, session when production, run, immutable `execution_kind`, monotonic revision, normalized stage, raw status, known-unit progress, aggregate counts, safe projected commands/capabilities, and staleness.

#### Scenario: Old or foreign status arrives
- **WHEN** the client receives another run, session, execution kind, or non-newer revision
- **THEN** it ignores the update and preserves current operator selection and unsaved decisions

#### Scenario: Live transport is unavailable
- **WHEN** a stream is unavailable or disconnects
- **THEN** guarded polling refreshes an authoritative snapshot with bounded backoff and visible reconnect/stale state
