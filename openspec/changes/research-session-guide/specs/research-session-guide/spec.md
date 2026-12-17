## ADDED Requirements

### Requirement: Dedicated role-adapted research reader
The system MUST provide a read-only local/testing Research Session Guide separate from the full `/demo` workflow/defense reader. It MUST cover exactly the four current Appendix N scenarios and 24 assigned tasks, using explicit canonical source bindings. Category selection MUST NOT change the authenticated actor, permissions, or operational data.

#### Scenario: Student task sequence
- **GIVEN** a reader is in local/testing
- **WHEN** the Student/applicant category is selected
- **THEN** A1–A6 are available as neutral task cards, with the approved physical-result-sheet restriction and no substituted online result task
- **AND** no application, inquiry, reservation, scoring or other domain command is executed by guide navigation

#### Scenario: Role or task selection
- **WHEN** a reader changes category or uses Previous/Next
- **THEN** the first or bounded task is selected correctly and no task is automatically marked completed
- **AND** an unknown category/task is denied without returning an unrelated instrument

### Requirement: Neutral participant content without facilitator leakage
Participant content MUST preserve approved briefing/task wording and restrictions. It MUST NOT include click coaching, instructional diagrams, questionnaire-item mapping or expected-rating cues, preparation commands, credentials, current operational records, or facilitator observation data. This participant projection MUST remain the same even for an actor holding operator capability.

#### Scenario: Operator opens participant reader
- **GIVEN** an authenticated operator has `demo.stage.control`
- **WHEN** that actor opens the participant research reader
- **THEN** only participant content is returned and no facilitator/operator fields or controls are included

#### Scenario: Guidance task restrictions
- **WHEN** Guidance task cards C1–C8 are displayed
- **THEN** their existing staff-managed scheduling, prepared ordinary scoring, face-to-face result-delivery and permitted paired-exchange restrictions remain
- **AND** no applicant self-booking, online consultation/release, setup validation, uncertain-mark adjudication or model-performance task is substituted

### Requirement: Correct role questionnaire after tasks
The post-task view MUST use the selected role's exact Appendix J matrix with the common consent/instructions and feedback context. Mapping MUST be explicit: scenario A→Section C/STU, B→Section A/REG, C→Section B/GUD, D→Section D/LEAD. The guide MUST NOT show rating questions during each task or collect, prefill, infer or persist responses.

#### Scenario: Registrar post-task instrument
- **WHEN** the Registrar sequence reaches the post-task view
- **THEN** the REG matrix is shown, not the STU/GUD/LEAD matrices
- **AND** the view is safely rendered and readable/printable or downloadable without a response-submission control

#### Scenario: Untested or failed task
- **WHEN** a reader sees the post-test instructions
- **THEN** attempted failures may be rated according to participant experience
- **AND** untested, unavailable and not-permitted items remain unanswered, with no blank-to-Neutral conversion or hidden exclusion of failures

### Requirement: Separately authorized facilitator reference
The facilitator route MUST require authentication, the local/testing environment boundary and a fresh existing `demo.stage.control` decision. It MUST provide source-bound preparation checks, neutral briefing, task/item mappings and a blank printable observation reference, not a live participant/session recorder or unrestricted case access. It MUST NOT introduce new grants.

#### Scenario: Missing or revoked facilitator capability
- **WHEN** a guest or actor without a current `demo.stage.control` grant requests the facilitator reference
- **THEN** authentication or capability denial occurs before facilitator content is returned
- **AND** no operational data or study responses are queried or disclosed

#### Scenario: Approved operator reads facilitator reference
- **WHEN** an eligible operator opens the facilitator route
- **THEN** preparation requirements and all six canonical observation statuses are shown separately from private questionnaire answers
- **AND** checklists do not claim the environment, approvals, accounts or fixtures have passed

### Requirement: Bound paired tasks and actual preparation prerequisites
The facilitator reference MUST link C5 and D4 as a same-case exchange between Guidance and an explicitly authorized Program Head or Dean. It MUST preserve the current approved thread/record scopes, Registrar handoff limits, separate actor identities and synthetic-only procedure. Missing approval, pilot, permissions, isolated fixtures, ordinary scoring or physical result-sheet evidence MUST remain explicit limitations, not successful software defaults.

#### Scenario: Unavailable paired task
- **WHEN** the current roles or synthetic thread are not verified for the paired exchange
- **THEN** the reference instructs the facilitator to record unavailable/not-permitted status and resolve the session plan
- **AND** no role impersonation, three-party membership, Registrar private-thread access, seeding or destructive reset is performed

### Requirement: Source integrity and safe reference delivery
The guide MUST reuse canonical N/J content and fixed-ID safe publication/rendering seams, not arbitrary request-selected files or independently rewritten instrument text. HTML/script/form content MUST not execute or collect responses. Outside local/testing, research reader/facilitator/instrument routes MUST be unavailable before protected content is delivered, including when a development route set was loaded earlier.

#### Scenario: Production or unsafe reference
- **WHEN** research content is requested outside local/testing, or an unknown/traversal source ID is provided
- **THEN** the request is denied without returning source paths, private tokens, operator values or arbitrary files

#### Scenario: Required source binding missing
- **WHEN** a required scenario/task/questionnaire section cannot be resolved from the approved snapshot
- **THEN** the guide fails visibly with a publication/configuration error
- **AND** it does not substitute the general click guide, another role's questionnaire or a stale success claim
