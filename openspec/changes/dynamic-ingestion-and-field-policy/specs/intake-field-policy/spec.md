## ADDED Requirements

### Requirement: Code-Owned Field Policy Registry Floor
The system SHALL maintain a code-owned intake field registry that designates non-negotiable system-mandatory fields (`first_name`, `last_name`, `birthdate`, `sex`, and `course_preference_1`) that cannot be set to optional or disabled by any institutional user.

#### Scenario: Attempting to disable mandatory identity fields
- **WHEN** an administrator attempts to set `birthdate`, `sex`, or `first_name` to optional or disabled
- **THEN** the request is rejected with a validation error and the field remains system-mandatory.

### Requirement: Institutional Field Requirement Configurability & Unified Application Rule
The system SHALL allow authorized staff to configure requirement rules (`INSTITUTION_REQUIRED`, `OPTIONAL`, `DISABLED`) for configurable intake fields (`middle_name`, `suffix`, `contact_email`, `contact_phone`, `address_line`, `city`, `province`, `zip_code`, `strand`, `last_school_enrolled`, `course_preference_2`, `course_preference_3`). The compiled field policy SHALL govern both public/portal intake requests (`SubmitAdmissionRequest`) and spreadsheet import validation identically.

#### Scenario: Configuring SHS Strand as mandatory
- **WHEN** an authorized staff member updates the intake field policy to set `strand` as `INSTITUTION_REQUIRED`
- **THEN** both the public intake application form and spreadsheet imports require `strand` and reject entries where it is missing.

### Requirement: Academic Cycle Policy Versioning
Intake field policies SHALL be revisioned and pinned to the active `AcademicCycle` (`institution_id`, `academic_cycle_id`, `version`). Changes made to requirement levels SHALL NOT retroactively invalidate previously submitted or accepted admission attempts.

#### Scenario: Mid-cycle policy update
- **WHEN** an administrator changes an optional field to required during an active academic cycle
- **THEN** a new policy revision is created, applying strictly to subsequent submissions while preserving the accepted status of prior applications.

### Requirement: Unified Grade Field Authority
Academic grade requirements (e.g. GWA, Senior High subject grades) SHALL remain governed by the `IntakeGradeField` catalog (D-086). The intake field policy resolver SHALL compose catalog grade rules rather than creating duplicate or conflicting grade requirement settings.

#### Scenario: Resolving intake requirements
- **WHEN** the intake schema resolver compiles active field requirements for an academic cycle
- **THEN** it merges core field policy rules with active `IntakeGradeField` definitions into a single authoritative validation contract.
