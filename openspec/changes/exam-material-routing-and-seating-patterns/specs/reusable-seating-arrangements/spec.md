## ADDED Requirements

### Requirement: Staff SHALL manage reusable seating arrangements independently of rooms
The system SHALL store each seating arrangement as a reusable named definition with rows, columns, a supported Booklet-distribution pattern, active state, and optimistic concurrency version. An arrangement SHALL NOT be owned by one room.

#### Scenario: Create a globally available arrangement
- **WHEN** authorized staff create an active arrangement with availability `all_rooms`
- **THEN** the system makes it selectable for every active room that can accommodate its seat count

#### Scenario: Create a selected-room arrangement
- **WHEN** authorized staff create an arrangement with availability `selected_rooms` and choose rooms
- **THEN** the system makes it selectable only for those chosen rooms that can accommodate it

#### Scenario: Concurrent arrangement edit
- **WHEN** staff submit an edit based on a stale arrangement version
- **THEN** the system rejects the overwrite and returns the current version for review

### Requirement: Arrangement applicability and room defaults SHALL be independently enforced
A room MAY reference one default seating arrangement. A default SHALL be active, applicable to that room, and capacity-compatible. Removing applicability, deactivating an arrangement, reducing room capacity, or changing arrangement dimensions SHALL be rejected while it would leave an invalid default until the default is cleared or replaced in the same transaction.

#### Scenario: Compatible global default
- **WHEN** staff set an active global arrangement whose seat count does not exceed room capacity as the room default
- **THEN** the system stores that default without creating a room-owned copy

#### Scenario: Restricted arrangement is not applicable
- **WHEN** staff try to select a restricted arrangement for a room absent from its applicability list
- **THEN** the system rejects the selection

#### Scenario: Arrangement exceeds room capacity
- **WHEN** the arrangement seat count exceeds the selected room capacity
- **THEN** preview, session save, and publication all reject the arrangement with a capacity conflict

### Requirement: Existing room profiles SHALL migrate conservatively
Each existing room seating profile SHALL become a selected-room arrangement applicable only to its original room. Existing defaults SHALL be preserved. Profiles that merely look alike SHALL NOT be automatically merged.

#### Scenario: Existing default profile migrates
- **WHEN** a room has a default room-owned profile at migration time
- **THEN** the migrated arrangement is restricted to that room and becomes its default with the same geometry and pattern

#### Scenario: Similar profiles exist in two rooms
- **WHEN** two rooms have profiles with equal names, dimensions, and patterns
- **THEN** migration preserves two arrangements unless staff explicitly consolidate them later

### Requirement: Session publication SHALL freeze an exact ordered seating manifest
Publishing an Exam Session SHALL create an immutable current material-snapshot revision containing arrangement provenance, copied geometry and pattern, and an ordered seat manifest. Each persisted session seat SHALL have a stable ordinal, row, column, label, and hidden Booklet Set derived from that frozen pattern.

#### Scenario: Publish with a compatible arrangement
- **WHEN** staff publish a session whose room, Booklet, Answer Sheet, scoring policy, and arrangement are valid
- **THEN** the system atomically creates the material snapshot, all ordered session seats, and initial active allocations

#### Scenario: Arrangement changes after publication
- **WHEN** staff later edit the reusable arrangement
- **THEN** the published session's copied seat manifest, hidden variants, and hashes remain unchanged

#### Scenario: Pattern references unavailable Set
- **WHEN** any generated session seat references a Set not finalized in the session's pinned Booklet snapshot
- **THEN** publication fails without creating a partial snapshot or allocation

#### Scenario: Unused Set is absent
- **WHEN** every Set referenced by the frozen arrangement is finalized but an unrelated Set code is absent
- **THEN** publication does not fail solely because the unrelated Set is absent

### Requirement: Seat allocation SHALL preserve history and exclusivity
The system SHALL represent an applicant's effective session seat as an append-only allocation relation rather than an independent Booklet Set field. Exactly one active allocation MAY exist per assignment, and exactly one active assignment MAY occupy a session seat.

#### Scenario: Deterministic initial allocation
- **WHEN** a session is published
- **THEN** assignments are ordered by the canonical deterministic roster order and allocated to ordered session seats reproducibly

#### Scenario: Authorized relocation before start
- **WHEN** authorized staff relocate an applicant before the session starts
- **THEN** the system closes the prior allocation, creates a reasoned replacement allocation, and derives the hidden variant from the replacement session seat

#### Scenario: Occupied target seat
- **WHEN** staff try to relocate an applicant to a session seat with another active occupant
- **THEN** the system rejects the relocation without changing either allocation

#### Scenario: Physical relocation after start
- **WHEN** an emergency changes an applicant's physical location after the session starts
- **THEN** the system records the operational relocation without silently recalculating the Booklet variant already distributed

### Requirement: Submission SHALL freeze the scoring seat
For an OMR-enabled session, recording submission SHALL reference the active seat allocation used for scoring. Later allocation or location changes SHALL NOT change the submission's frozen seat, Booklet variant, or key.

#### Scenario: Record a valid submission
- **WHEN** an assigned applicant with one active session-seat allocation submits
- **THEN** the submission record atomically stores that allocation reference

#### Scenario: Submission has no effective seat
- **WHEN** staff attempt to record submission without exactly one effective session-seat allocation
- **THEN** the system rejects submission and records no partial submission

### Requirement: Republish SHALL create a new immutable revision
Before session start and before attendance, submission, or capture evidence exists, authorized staff MAY unpublish a session. Unpublish SHALL supersede the current snapshot and close its allocations; republish SHALL create a new revision. Published evidence SHALL never be mutated in place.

#### Scenario: Safe pre-start republish
- **WHEN** an unused published session is unpublished, changed, and published again
- **THEN** the system retains the superseded revision and creates one new current snapshot with new seats and allocations

#### Scenario: Operational evidence exists
- **WHEN** attendance, submission, or capture evidence exists for the current snapshot
- **THEN** the system rejects unpublish and preserves the snapshot as current

### Requirement: Booklet variants SHALL remain hidden from applicant-facing surfaces
Applicant portals, notices, ordinary admission documents, and applicant-readable Answer Sheet content SHALL NOT expose Booklet Set letters or answer-key identity. Authorized operational staff MAY see the distribution pattern only where required to distribute or reconcile physical materials.

#### Scenario: Applicant views exam assignment
- **WHEN** an applicant views their session, room, or seat details
- **THEN** the response contains no Booklet Set or answer-key field

#### Scenario: Authorized staff distribute materials
- **WHEN** capability-authorized staff open the operational seating manifest
- **THEN** the system may show the hidden variant per session seat without changing applicant-facing data
