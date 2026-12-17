## Why

Institutional field evidence from ISPSC Tagudin Campus establishes that physical campus spaces serve distinct operational purposes: testing rooms (e.g. ITBR 106) require desk grids and alternating booklet seating arrangements; mass assembly venues (e.g. Covered Court) require open-floor capacity for mass results release and counseling without desk grids; and service counters (e.g. Registrar Window 1) process 1-on-1 document intake. Additionally, physical credential checklists (Form 138, PSA SECPA, Good Moral, photos, folders) are currently fragmented or risk being hardcoded into core domain logic.

This change introduces first-class `space_kind` segregation on the `Room` aggregate and a data-driven document requirements catalog in the Setup Hub, allowing the institution to configure spaces and intake requirements cleanly without hardcoding site-specific instance data into application code.

## What Changes

- **Room Space Kinds (`Room::$space_kind`):** Add `space_kind` string-backed enum (`room`, `assembly_venue`, `service_point`) to the `Room` model and database migration.
- **Seating Arrangement Invariant:** Restrict seating arrangement assignments, defaults, and availability strictly to rooms where `space_kind === 'room'`. Assembly venues and service counters explicitly bypass desk grids and require `default_seating_arrangement_id = null`.
- **Setup Hub Spaces Catalog (`/setup/rooms`):** Update the room management interface to categorize spaces by kind with segregation tabs (`All`, `Exam Rooms`, `Assembly Venues`, `Service Windows`), dynamically showing or hiding seating configuration fields based on kind.
- **Setup Readiness Scoring:** Update `ComputeSetupReadinessQuery` to evaluate default seating arrangements only on active exam rooms (`space_kind === 'room'`), ensuring assembly venues and service windows do not degrade exam preparation readiness.
- **Intake Requirements Catalog (`IntakeRequirement`):** Create the data model, migration, and management interface (`/setup/requirements`) for configurable intake physical requirements (Form 138, PSA SECPA, Good Moral, Photos, Folders) supporting freshman, transferee, and ALS tracks.

## Capabilities

### New Capabilities

- `space-kind-segregation`: Classifies rooms by operational kind (`room`, `assembly_venue`, `service_point`) and restricts desk seating arrangements to testing rooms while allowing open-floor venues and service counters to bypass grids.
- `intake-requirements-catalog`: Manages configurable physical intake document requirements and tracks verification during applicant intake without hardcoding form names in domain actions.

### Modified Capabilities

None.
