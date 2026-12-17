## ADDED Requirements

### Requirement: Legacy-shaped room management
The system SHALL manage rooms through a room list with separate create and edit/detail pages, preserving search, activation state, capacity, and safe deactivation behavior.

#### Scenario: Staff manages rooms
- **WHEN** authorized setup staff opens `/setup/rooms`
- **THEN** the system shows the room list and a separate Add room action
- **AND** creating or editing a room occurs on a dedicated page rather than an inline form above the list

#### Scenario: Room has future use
- **WHEN** staff attempts to deactivate a room that is protected by future exam-session rules
- **THEN** the system refuses the transition with an actionable reason and retains the room

### Requirement: Reusable rectangular seating profiles
An authorized staff member SHALL be able to create, edit, activate, deactivate, and select one default rectangular seating profile for a room.

#### Scenario: Staff creates a seating profile
- **WHEN** staff submits a unique profile name, positive row and column counts, a supported booklet pattern, and active/default state
- **THEN** the system persists the profile under the selected room
- **AND** emits an auditable setup mutation

#### Scenario: Staff selects a new default
- **WHEN** staff makes an active profile the room default
- **THEN** the system clears the previous default for that room in the same transaction
- **AND** exactly one active default remains

#### Scenario: Staff deactivates the default profile
- **WHEN** staff deactivates the current default profile
- **THEN** the profile becomes inactive and is no longer the default
- **AND** the system does not silently choose another default

### Requirement: Seating profile validation
The system MUST validate seating-profile geometry and room capacity before persistence.

#### Scenario: Valid rectangular layout
- **WHEN** rows and columns are positive integers and `rows × columns` does not exceed room capacity
- **THEN** the profile is accepted and its desk count is derived from the geometry

#### Scenario: Layout exceeds room capacity
- **WHEN** `rows × columns` exceeds the room capacity
- **THEN** the system rejects the mutation with a capacity-specific validation message
- **AND** no partial profile change is stored

#### Scenario: Room capacity is reduced below an active layout
- **WHEN** staff submits a room capacity smaller than the desk count of any active profile
- **THEN** the system rejects the room update and identifies the blocking profile or required minimum capacity

#### Scenario: Duplicate profile name in one room
- **WHEN** a room already has a profile with the submitted normalized name
- **THEN** the system rejects the duplicate without affecting profiles in other rooms

### Requirement: Deterministic seating preview
The system SHALL derive an ordered desk preview from the profile rather than persisting one database row per desk.

#### Scenario: Preview is rendered
- **WHEN** staff opens or edits a profile with `R` rows and `C` columns
- **THEN** the preview contains exactly `R × C` desks in row-major order
- **AND** each desk has a deterministic row-letter and one-based-column label such as `A1`
- **AND** each desk displays the selected booklet-pattern intent

#### Scenario: Setup preview is viewed
- **WHEN** staff views the seating preview in Room setup
- **THEN** the interface states that it is a reusable layout preview
- **AND** it contains no applicant identity or claim that session seats have been assigned

### Requirement: Supported booklet patterns
The first seating-profile version SHALL support `uniform`, `checkerboard`, `latin_four`, and `linear_alternating` pattern values with deterministic preview output.

#### Scenario: Checkerboard pattern
- **WHEN** the checkerboard pattern is selected
- **THEN** adjacent horizontal and vertical desks alternate between booklet intents A and B

#### Scenario: Latin-four pattern
- **WHEN** the latin-four pattern is selected
- **THEN** the preview repeats A, B, C, and D deterministically by row and column offset

#### Scenario: Uniform pattern
- **WHEN** the uniform pattern is selected
- **THEN** every previewed desk carries booklet intent A

### Requirement: Seating setup does not allocate sessions
Room seating-profile mutations MUST NOT create or update exam assignments, applicant records, session snapshots, monitoring runs, booklet versions, or printed artifacts.

#### Scenario: Profile is saved
- **WHEN** a seating profile is created or updated
- **THEN** only the room-owned profile and its audit evidence are mutated
- **AND** operational seat allocation remains deferred

### Requirement: Seating-profile authorization and concurrency
Every seating-profile mutation SHALL use the existing setup authorization authority and SHALL serialize competing default/profile updates safely.

#### Scenario: Unauthorized mutation
- **WHEN** an actor without room setup authority submits a seating-profile mutation
- **THEN** the system denies the request without changing profile state

#### Scenario: Concurrent default updates
- **WHEN** two requests attempt to make different profiles default for the same room concurrently
- **THEN** the committed state contains at most one active default profile
