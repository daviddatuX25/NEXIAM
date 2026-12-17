## ADDED Requirements

### Requirement: Academic cycle activation MUST enforce singleton active status per institution

`ActivateAcademicCycle` MUST lock the institution and target cycle under transaction, set `is_active = false` for any previously active cycles of that institution, activate the target cycle, set its primary window to `published` and other windows to `closed`, and record `foundation.cycle_activated` audit.

#### Scenario: Activating a new academic cycle
- **WHEN** an authorized user activates an inactive academic cycle
- **THEN** previously active cycles for that institution become inactive, the target cycle becomes active, primary window is published, and audit is emitted

### Requirement: Application window storage MUST enforce institution scope and cycle bounds

`StoreApplicationWindow` MUST verify that the cycle belongs to the current institution, `closes_at > opens_at`, and the timestamps fall within the cycle's `opens_on` and `closes_on` dates.

#### Scenario: Window bounds outside cycle rejected
- **WHEN** a window is stored with an opening date before the cycle start date or closing date after cycle end date
- **THEN** `StoreApplicationWindow` throws `ValidationException` and produces no database write

### Requirement: Privacy policy publication MUST enforce content revision under lock

`PublishPrivacyPolicy` MUST lock policies, deactivate existing active policies, verify the computed SHA-256 revision matches the title and content, and record `setup.privacy_published` audit.

#### Scenario: Policy published with verified revision
- **WHEN** an authorized user publishes a new privacy policy
- **THEN** it becomes the active policy, its revision is verified, and audit is emitted

### Requirement: Room deactivation MUST fail when active future sessions exist

`UpdateRoom` MUST reject setting `is_active = false` or selecting a non-room space kind if the room has active future exam sessions or consultation sessions.

#### Scenario: Room with future exam session cannot be deactivated
- **WHEN** a user attempts to deactivate a room that has a draft or published exam session in the future
- **THEN** `UpdateRoom` throws `ValidationException` with an explanatory message
