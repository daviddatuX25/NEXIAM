## ADDED Requirements

### Requirement: Local Roster Caching & Retention
The system SHALL cache room details and assigned examinee records in client-side IndexedDB when a session is opened, scoping the cache to the authenticated user, institution, and roster version, and purging the cache upon user logout or session completion.

#### Scenario: Client caches roster on session open
- **WHEN** an assigned proctor opens `/exams/sessions/{id}/monitoring` while online
- **THEN** the client caches the room roster in an IndexedDB object store keyed by the user, institution, and session ID
- **AND** sets a time-to-live expiration that purges upon user logout or terminal session close.

### Requirement: Outbox Replay & Semantic Conflict Classification
The system SHALL distinguish between idempotent duplicate replays and semantic conflicts during outbox synchronization:

#### Scenario: Matching idempotent replay
- **WHEN** an outbox item replays an attendance status that matches the server's current record
- **THEN** the server returns `already_applied` (HTTP 200) and the client prunes the entry from IndexedDB.

#### Scenario: Conflicting mutation quarantine
- **WHEN** an outbox item replays `present` for an examinee whom the Test Administrator marked `absent` online
- **THEN** the server returns HTTP 409 with a conflict payload
- **AND** the outbox quarantines the record for explicit proctor/admin reconciliation rather than silently deleting it.

### Requirement: Post-Close Reconciliation Protocol
The system SHALL admit offline mutations recorded prior to session completion through an audited reconciliation pathway if the session was closed before the station reconnected.

#### Scenario: Station reconnects after session was auto-closed
- **WHEN** a proctor tablet reconnects with 3 submissions whose client timestamps precede `session.completed_at`
- **THEN** the server admits the records through the grading repair pathway with reason "Offline station outbox sync after session close"
- **AND** the examinees are marked submitted and admitted to the grading roster.

### Requirement: Server Authority for Lifecycle Boundaries
The system MUST disable and reject session start, extension, and close operations while in offline mode.

#### Scenario: Proctor attempts lifecycle mutation while offline
- **WHEN** a proctor attempts to extend or close a session while the client is in offline mode
- **THEN** the system blocks the action and displays: "Server Authority Required: Extending or closing a session cannot occur while offline."
