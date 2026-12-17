## ADDED Requirements

### Requirement: Office coordination is a separately approved staff audience
The founder-approved `IMPLEMENTATION-CONTRACT.md` grants Registrar–Guidance operational topics to authorized, active office staff within the same institution and active cycle. Membership is office-addressed rather than arbitrarily assigned; optional typed applicant/session context requires its own existing visibility predicate. The six exact view/start/send/read/resolve/reopen keys and helper-role grant boundary are recorded in GF-21 §10. The system SHALL keep this office audience distinct from applicant inquiries and confidential Guidance–PH/Dean case discussions; existing inquiry/case permission SHALL NOT implicitly authorize access.

#### Scenario: Academic or applicant roles cannot inherit the staff-office audience
- **WHEN** an applicant, PH/Dean case participant, other-office employee, or unrelated user without one of the explicit six coordination keys requests the office collection
- **THEN** the server SHALL expose no office-topic membership, subject, body, list/count existence, or staff identity
- **AND** an applicant/session context linked from an office topic SHALL still be reauthorized by its original destination’s existing access rules.

#### Scenario: Registrar opens academic case discussion without that authority
- **WHEN** an office-coordination participant requests an existing confidential Guidance–academic case thread
- **THEN** the original case authorization SHALL still deny access; office messaging SHALL NOT add Registrar to that audience.

### Requirement: Approved coordination supports attributable two-way office work
Under the approved office-addressed option, authorized active Registrar and Guidance personnel SHALL be able to start and reply to same-institution, academic-cycle-bound operational topics addressed to the opposite office. Origin office, institution, cycle and actor SHALL be server-derived and freshly authorized. Each message SHALL preserve actual sender and event-time office attribution. Applicant/program/admin/HR users SHALL NOT inherit membership merely from staff rank or broad account access.

#### Scenario: Registrar starts and Guidance replies
- **WHEN** an approved Registrar actor starts a valid topic and an approved Guidance actor opens and replies
- **THEN** both offices SHALL observe the same persisted conversation and ordered message sequence with actual sender/office attribution
- **AND** neither message SHALL require impersonating an applicant or academic actor.

#### Scenario: Opposite office or institution is forged
- **WHEN** a request supplies another actor, institution, office, cycle or inaccessible conversation identity
- **THEN** the server SHALL deny the request opaquely and SHALL NOT reveal message bodies, subject/count existence or recipient identities.

#### Scenario: General office topic has no applicant
- **WHEN** the founder approves general cycle topics and an authorized actor starts one without applicant context
- **THEN** the conversation SHALL persist without inventing or attaching an applicant record.

### Requirement: Context links never grant protected-record access
Optional applicant/session references SHALL be accepted only under the approved context contract and existing link visibility. Message membership SHALL NOT grant record details, scoring/raw-response/norm access, confidential counseling content, follow-up decision authority or admission clearance. Context navigation SHALL reauthorize its destination; full record snapshots SHALL NOT be automatically embedded.

#### Scenario: Operational message links an applicant
- **WHEN** an approved participant opens a linked applicant destination
- **THEN** that destination SHALL apply its existing action-specific authorization and field projection independently of the conversation membership.

### Requirement: Durable send and read protocols prevent duplicate and unseen acknowledgements
Start/send SHALL be payload-bound and idempotent with monotonic server message sequences; changed-payload reuse SHALL conflict. Read watermarks SHALL be per-user monotonic and limited to the highest sequence actually observed under a principal/conversation/generation-bound proof. Recipient counts, search, list, read and send SHALL share scope predicates. Stale sessions, office transfer or capability revocation SHALL not let a replacement actor replay another actor's draft.

#### Scenario: A send response is lost
- **WHEN** the sender retries an uncertain send with the same operation identity and body
- **THEN** one message SHALL exist and the previous receipt SHALL resolve the uncertainty without another sequence/audit/delivery completion.

#### Scenario: Message arrives after a snapshot
- **WHEN** a user acknowledges a rendered snapshot and a newer message was not observed
- **THEN** the read watermark SHALL not advance past the observed sequence and the newer message SHALL remain unread.

#### Scenario: Office membership is revoked during an open tab
- **WHEN** polling or sending follows a relevant capability/profile/session-generation change
- **THEN** fresh checks SHALL deny the old scope without disclosing further content or automatically replaying input as another principal.

### Requirement: Shared Messages shell preserves distinct collections and safe delivery
The system SHALL add an independently gated Office coordination collection to existing Messages, with desktop list/detail and mobile list-to-conversation navigation. It SHALL preserve applicant and academic collections, their original grants and data protocols. Notifications/outbox SHALL contain only permitted body-free operational metadata, exclude sender and recheck recipients before visibility/delivery. Message commitment SHALL be distinct from provider delivery; no automatic external channel or AI ingestion SHALL be introduced.

#### Scenario: An office has no unread coordination messages
- **WHEN** its authorized actor opens the collection
- **THEN** the empty/read state SHALL be honest without hiding the new-topic action when the actor can initiate
- **AND** it SHALL NOT display applicant inquiry counts as office-coordination counts.

#### Scenario: Notification transport fails after committed reply
- **WHEN** the ordinary outbox cannot deliver an allowed attention notification
- **THEN** the committed message SHALL remain readable and recovery SHALL not duplicate it or claim successful recipient delivery.

### Requirement: Conversation resolution does not mutate admission decisions
The approved open/resolved/reopen lifecycle SHALL be versioned and idempotent and SHALL NOT resolve academic referrals, reserve program quota, confirm admission clearance or imply a response-time SLA. Historical records SHALL remain under approved office/cycle/retention rules, with no automatic deletion or guessed legal retention.

#### Scenario: Staff resolves an operational topic
- **WHEN** an authorized participant resolves the exact current conversation version under the approved lifecycle
- **THEN** only the operational topic state SHALL change and admission, academic follow-up, program choice and quota facts SHALL remain unchanged.

### Requirement: Existing quota governance stays authoritative
The system SHALL preserve existing program/cycle quota-discussion access and explicit Registrar grants. Office coordination SHALL NOT grant quota read/write or governance approval, merge confidential topics, copy quota-governance messages into a broader audience or replace the authoritative quota discussion. Any optional navigation bridge SHALL reauthorize the exact program/cycle/topic and expose no inaccessible counts.

#### Scenario: Office conversation concerns quota coordination
- **WHEN** an office participant follows a link to the existing quota-governance discussion
- **THEN** its existing program/cycle-specific grant and governance capabilities SHALL still apply independently of office-conversation membership.
