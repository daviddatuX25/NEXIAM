## ADDED Requirements

### Requirement: Space Kind Classification
The `Room` model SHALL classify physical spaces by their operational `space_kind`, supporting `room` (testing rooms/classrooms), `assembly_venue` (covered courts, gymnasiums, auditoriums), and `service_point` (service counters, intake windows).

#### Scenario: Default room classification
- **WHEN** a new space is created without specifying space kind or a legacy room is loaded
- **THEN** `space_kind` defaults to `room`.

#### Scenario: Creating non-room spaces
- **WHEN** staff with setup capability creates a space with `space_kind: assembly_venue` or `space_kind: service_point`
- **THEN** the space is persisted with the chosen kind and its capacity reflects open-floor or counter occupancy.

### Requirement: Seating Arrangement Eligibility Restriction
Seating arrangements and desk grids SHALL only be associated with or assigned to spaces classified as `space_kind === 'room'`. Non-room spaces (assembly venues and service points) must bypass desk grids and require `default_seating_arrangement_id` to be null.

#### Scenario: Assigning seating arrangement to a testing room
- **WHEN** an administrator creates or edits a seating arrangement and associates it with a room having `space_kind === 'room'`
- **THEN** the association is accepted if room capacity accommodates the desk count.

#### Scenario: Preventing seating arrangement on assembly venues or service points
- **WHEN** an administrator attempts to assign a seating arrangement or set a default seating arrangement on an `assembly_venue` or `service_point`
- **THEN** validation rejects the assignment and `default_seating_arrangement_id` remains null.

### Requirement: Readiness Scoring by Space Kind
Setup Hub exam preparation readiness checks SHALL evaluate seating arrangement completeness only against active rooms with `space_kind === 'room'`.

#### Scenario: Active assembly venue in catalog
- **WHEN** `ComputeSetupReadinessQuery` calculates exam preparation readiness and active spaces include `Covered Court` (`assembly_venue`) with no seating arrangement
- **THEN** the absence of a seating arrangement does not flag a readiness warning or degrade the exam readiness score.
