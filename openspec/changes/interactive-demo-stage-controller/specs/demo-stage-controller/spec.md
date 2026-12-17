## ADDED Requirements

### Requirement: Restricted interactive demo controls
The system MUST expose interactive demo controls only to authenticated users holding `demo.stage.control` in the `local` or `testing` environment. Requests from other environments MUST be rejected before a demo seeder or session mutation runs. Mutations MUST use POST routes under normal web middleware so CSRF validation remains active.

#### Scenario: Guest or ordinary staff reads the development guide
- **WHEN** a guest or authenticated reader opens `/demo` in local/testing
- **THEN** a single workflow guide with actor-labelled activity steps is available without `auth` or `demo.stage.control` route middleware
- **AND** a reader without operator capability receives no credentials, applicant access keys or birthdates, seeder classes, CLI preparation commands, or current demo-session/timeline data
- **AND** operational page links use the current application origin and retain those pages' ordinary authorization

#### Scenario: Authorized local presenter opens deck
- **WHEN** a Guidance Counselor or Registrar Admin with `demo.stage.control` opens `/demo` in local/testing
- **THEN** the same guide exposes an operator-only preparation drawer and only configured `EX-STAGE-*` session/timeline data

#### Scenario: Unauthorized reader attempts a mutation
- **WHEN** a guest or authenticated staff member without `demo.stage.control` requests a mutation endpoint
- **THEN** the guest is required to authenticate or the unauthorized actor is denied, and no stage seeder or timeline write executes

#### Scenario: Production request reaches demo routes
- **WHEN** any reader requests `/demo`, or an authenticated user requests a mutation route, outside local/testing
- **THEN** the environment gate returns 403 before querying or mutating demo state

### Requirement: Stage refresh reuses existing fixture seeders
The deck MUST resolve internal stage indices from `StageCommand::PHASE_CATALOG`, invoke only the catalogued `BaseStageSeeder::seed()` implementation, and MUST NOT accept a client-supplied class, command name, arbitrary seeder path, or bulk cohort payload. Refresh MUST present a confirmation dialog describing that the selected pinned demo fixture may be rebuilt; it MUST NOT truncate the database or claim a globally active stage. The Setup stage MAY refresh readiness configuration but MUST NOT create or modify OMR or result-sheet templates.

#### Scenario: Presenter refreshes one stage
- **WHEN** an authorized presenter confirms a catalogued stage refresh
- **THEN** the existing stage seeder runs through the shared application operation, the presenter receives a safe count/stage flash message, and unrelated stage data is not globally reset

#### Scenario: Presenter chooses an unknown stage
- **WHEN** a stage key is not in the server catalog
- **THEN** the request returns a controlled 404 and no seeder class is resolved

#### Scenario: Exam-dependent stage has no institutional OMR material
- **WHEN** an authorized presenter opens the deck or refreshes internal stage index 2–6 without an active finalized booklet linked to an active answer-sheet-template version whose template is non-synthetic
- **THEN** the affected refresh controls are disabled and the shared operation rejects the POST before running any seeder; synthetic demo booklets and inactive answer-sheet versions do not satisfy this prerequisite

### Requirement: Shared demo session timeline warp
The deck and `demo:warp` MUST use the same timeline-warp operation. The HTTP endpoint MUST accept only configured `EX-STAGE-*` sessions and whitelisted preset keys. It MUST update only the current demo timeline fields and status transitions already supported by the CLI. A timeline warp MUST NOT dispatch notifications or alter notification policy.

#### Scenario: Warp to a notification reminder window
- **WHEN** an authorized presenter selects a demo session and allowed reminder preset
- **THEN** the existing session starts/ends at the preset-relative times, the deck reloads current server props, and the flash message states the selected window

#### Scenario: Invalid session or warp preset
- **WHEN** the session is not a configured demo session or the warp preset is not allow-listed
- **THEN** the mutation is denied with a controlled 404/422 and the exam session remains unchanged

### Requirement: Preserve read-only walkthrough and templates
The existing local/testing `/capstone/demo-guide` MUST remain usable as a credential-free read-only guide, using the same canonical workflows as `/demo` and never rendering operator controls. Instructions MUST distinguish reading from actual domain actions, assigned scope from an actor label, and documented behavior from runtime acceptance. Interactive controls MUST not create, replace, publish, or modify OMR answer sheets, Result Sheet templates, or other institutional template assets. Stage refresh errors MUST be surfaced safely in the drawer.

#### Scenario: Guest opens read-only walkthrough
- **WHEN** a guest opens `/capstone/demo-guide` in local/testing
- **THEN** existing walkthrough content remains available and no mutation controls are rendered

#### Scenario: Stage refresh requires unavailable OMR prerequisite
- **WHEN** a phase seeder fails because its finalized OMR booklet/template prerequisite is unavailable
- **THEN** the deck shows a safe failure toast/message and leaves the user able to finish the OMR authoring workflow; it does not fabricate or modify the answer sheet

### Requirement: One workflow and selected activity step
The guide MUST present a workflow selector, an actor-labelled clickable activity sequence, and exactly one selected instruction panel. Each step MUST identify its actor, prerequisites, short actions, expected outcome, next actor and actual workspace link. Navigation MUST not switch authenticated identities, execute domain actions or claim a task is completed. Previous/Next MUST stay within the selected workflow; changing workflow MUST select its first step. The separate role menu, full-stage stack and Full/TAM guide modes MUST be removed.

#### Scenario: Reader follows an application handoff
- **WHEN** a reader chooses Application and Registrar review and selects the Registrar activity
- **THEN** only that step's instructions appear, with the pending-review prerequisite, Admissions link, expected recorded decision and applicant handoff
- **AND** the guide remains a read view and does not grant Registrar authority

#### Scenario: Reader changes workflow or reaches an endpoint
- **WHEN** the reader changes the workflow or uses Previous/Next
- **THEN** selection is reset or bounded correctly, with no out-of-range panel or false completion indicator

### Requirement: Approved reference assets and research boundaries
Detailed diagram and research-material links MUST resolve to fixed, published source snapshots under the application's resources. Only approved asset IDs MAY be served; request parameters MUST NOT select arbitrary files. Diagram/material requests MUST be denied outside local/testing even if development routes were cached. SVG responses MUST disallow executable content through response policy; research documents MUST be served as plain-text downloads. Originals and manuscript-review tokens MUST remain unchanged. Source-derived diagrams MUST NOT imply fresh execution or institutional acceptance.

#### Scenario: Reader opens a detailed diagram or research reference
- **WHEN** a guest selects a linked diagram or the approved protocol, questionnaire or activity appendix
- **THEN** the published reference is available in local/testing with the correct media type, provenance and non-certification context

#### Scenario: Unknown reference or production access
- **WHEN** a caller requests an unapproved asset ID, a traversal path, or any reference outside local/testing
- **THEN** no arbitrary file or protected operator data is returned

#### Scenario: Rehearsal and research remain separate purposes
- **WHEN** a reader views the instructional workflow
- **THEN** the page explains that actual TAM participants use the approved neutral task cards rather than coached click instructions
- **AND** multi-actor work uses separate browser identities and current permitted scopes, not role impersonation or an assumed three-party thread

### Requirement: Operator preparation stays out of the reading path
Only a fresh `demo.stage.control` decision MAY expose the preparation drawer, stage presets, test credentials, readiness and timeline data. The drawer MUST reuse existing approved stage/warp operations and retain explicit confirmation and OMR gates. Ordinary-reader responses MUST omit all operator state and the retired role/phase public interfaces. No broad reset command or automatic seed/run action MAY be introduced for research-session preparation.

#### Scenario: Operator opens preparation and cancels a refresh
- **WHEN** an authorized operator opens tools and cancels a stage-refresh confirmation
- **THEN** the reader's workflow remains selected and no seeder or timeline mutation executes

### Requirement: In-page read-only reference viewer
Diagram and research-reference controls MUST open a labelled modal while preserving the selected workflow and activity. The modal MUST provide scrollable reading, loading/failure states, Close/Escape behavior, and existing download links. Diagram display MUST use an image resource, not executable inline SVG. Research Markdown MUST use the existing sanitized renderer without booting the standalone manuscript reader. Opening or closing a reference MUST NOT authenticate an actor, mutate data, submit a questionnaire or alter source material.

#### Scenario: Reader opens and closes a reference
- **WHEN** a reader opens a saved diagram or approved research document and closes the modal
- **THEN** the reference is readable in place and the same workflow/activity remains selected
- **AND** focus returns to the reference control

#### Scenario: Document request fails or is superseded
- **WHEN** loading fails, returns an HTML gateway/error page, or the viewer closes or selects a different reference before a response arrives
- **THEN** a clear loading/failure state is shown as appropriate, stale responses cannot replace the current document, and no false content or success is displayed

#### Scenario: Reader views an instrument table
- **WHEN** the questionnaire or protocol is opened
- **THEN** its headings, task tables and wording are safely rendered as read-only reference content, with no executable markup or rating/response collection
