## ADDED Requirements

### Requirement: Advanced availability SHALL default off without rewriting incumbent choices
The system SHALL retain separate institution settings for assigned seating and alternate Booklet Sets. New institutions and null settings SHALL default both to false. Forward migrations SHALL preserve existing saved values. Every new ordinary Exam Session SHALL default to simple capacity even when institution seating availability is true; every brand-new Booklet SHALL default to one Set A key even when alternate availability is true.

#### Scenario: Fresh ordinary workflow
- **WHEN** staff creates a new institution, Booklet and ordinary Exam Session without opting into advanced features
- **THEN** both institution settings SHALL be off, the Booklet SHALL require only its own Set A, and the session SHALL use room capacity with no arrangement selection or preview.

#### Scenario: Incumbent institution is migrated
- **WHEN** forward migrations add policy revision and new defaults to an institution with saved enabled settings
- **THEN** the saved settings SHALL remain unchanged and a newly created ordinary session SHALL still default to simple capacity.

### Requirement: Policy writes SHALL be scoped optimistic atomic commands
Authenticated institution-scoped setup/assessment authority SHALL govern the corresponding setting. Settings commands SHALL accept the target boolean and expected shared policy revision, lock and recheck institution/actor authority, update only the requested setting, increment revision and append before/after audit atomically. A matching-value request with a current revision SHALL be a no-op. Denied, invalid or stale requests SHALL change no policy, sessions, keys, notices or audit success state. Reading settings SHALL not mutate them. The existing seating-policy POST SHALL resolve its dependencies without the observed controller-namespace RecordAuditEvent error.

#### Scenario: Authorized settings save
- **WHEN** an authorized scoped actor changes seating availability with the current revision
- **THEN** the command SHALL commit the boolean, next revision and attributable audit together and SHALL leave Booklet availability and every existing session unchanged.

#### Scenario: Stale concurrent setting save
- **WHEN** two forms use the same policy revision and one saves before the other
- **THEN** the second SHALL return a visible conflict without overwriting either setting.

#### Scenario: Unauthorized forged direct request
- **WHEN** a caller without the matching setting authority or institution scope posts a valid boolean
- **THEN** access SHALL be denied and no setting or domain artifact SHALL change.

#### Scenario: Policy retry or invalid input
- **WHEN** staff repeats an unchanged current-revision setting or sends an invalid boolean
- **THEN** the unchanged request SHALL be a no-op without a duplicate audit and the invalid request SHALL fail validation without writes.

### Requirement: Disable SHALL preserve saved work and block new advanced completion
Disabling assigned seating SHALL preserve advanced drafts but block their publication until staff re-enables availability or explicitly converts that draft to simple capacity. Disabling alternate Sets SHALL preserve multi-Set drafts and block their finalization and alternate authoring until re-enabled or explicitly converted to one key. No settings command SHALL convert a draft, delete an arrangement/key, mass-update bookings, create an encounter or issue applicant/result notifications.

#### Scenario: Advanced draft retained after seating disable
- **WHEN** staff disables seating availability while an assigned-seating draft exists
- **THEN** its mode and selection SHALL remain intact, the page SHALL explain the publication blocker, and publication SHALL fail with zero snapshots, allocations or publication notices.

#### Scenario: Multi-Set draft retained after alternate disable
- **WHEN** staff disables alternate availability while a multi-Set draft has B–D keys
- **THEN** all keys and version policy SHALL remain intact, finalization SHALL be blocked and the draft SHALL offer the explicitly confirmed one-key conversion or re-enable path.

### Requirement: Published obligations SHALL be independent of current availability
The system SHALL interpret published/in-progress/completed material using its frozen session mode, manifest, capacity and required Set codes. Later institution changes SHALL NOT hide an assigned-seat map from its authorized operational users, remove required distribution access, manufacture physical seats for simple sessions, or change submission/OMR key resolution. Existing advanced sessions viewed with availability off SHALL be labelled as published with those advanced settings.

#### Scenario: Physical exam survives toggle off
- **WHEN** an assigned-seating exam is published and institution seating availability is subsequently disabled
- **THEN** its authorized monitoring/detail/check-in SHALL retain the same frozen physical seat interpretation and its material pins SHALL be byte-identical.

#### Scenario: Simple exam survives toggle on
- **WHEN** a simple-capacity exam is published and institution seating availability is subsequently enabled
- **THEN** it SHALL remain capacity-only with no physical-seat labels or spatial map.

#### Scenario: Required published alternate distribution survives disable
- **WHEN** an exam requiring multiple frozen Set codes is published and alternate availability is disabled afterward
- **THEN** its authorized explicit distribution list SHALL remain available with a published-history explanation and its keys/allocations SHALL not change.

### Requirement: Exam feature settings SHALL NOT control booking domains
Exam booking SHALL remain owned by ExamSession booking mode and its existing Actions. Consultation booking SHALL remain owned by ConsultationSession booking mode and its existing Actions. Neither institution exam feature setting SHALL modify these modes, calendars' booking gates, assignments or consultation online/F2F policy.

#### Scenario: Toggle leaves two booking domains unchanged
- **WHEN** staff changes seating or alternate-Set availability with independently open/closed exam and consultation sessions
- **THEN** all booking modes, existing assignments and consultation policies SHALL remain unchanged and only the existing booking-mode gate SHALL control each new reservation.
