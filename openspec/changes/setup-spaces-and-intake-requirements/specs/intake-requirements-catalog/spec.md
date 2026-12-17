## ADDED Requirements

### Requirement: Data-Driven Intake Requirements Catalog
The system SHALL provide a configurable catalog of physical document requirements managed via `/setup/requirements`, supporting codes, labels, applicant tracks (`all`, `freshman`, `transferee`, `als`), item kinds (`document`, `container`), and mandatory flags.

#### Scenario: Listing intake requirements
- **WHEN** staff with setup capability visits `/setup/requirements`
- **THEN** all configured physical requirements are displayed with their code, label, track, mandatory state, and active toggle.

#### Scenario: Creating an intake requirement
- **WHEN** staff submits a new requirement with valid code, label, track, and sort order
- **THEN** the requirement is created, uniquely indexed by institution and code, and available for applicant intake checklists.

### Requirement: Requirement Completion Verification Gate
Applicant intake review SHALL record verification against active physical requirements, gating ICAT examination score release until physical prerequisites are confirmed complete.

#### Scenario: Complete prerequisite submission
- **WHEN** staff at Window 1 marks all mandatory intake requirements (Form 138, PSA SECPA, Good Moral, photos, folders) as verified
- **THEN** the applicant attempt is marked intake-verified and permitted to receive ICAT examination results.

#### Scenario: Missing prerequisite requirement
- **WHEN** an applicant has one or more mandatory physical requirements marked deficient or missing
- **THEN** examination results release is blocked with a clear prerequisite deficiency indication.
