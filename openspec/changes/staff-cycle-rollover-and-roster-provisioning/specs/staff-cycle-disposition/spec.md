## ADDED Requirements

### Requirement: Scoped Academic Cycle Personnel Rollover
The system SHALL provide an authorized workspace where HR administrators and scoped office leads (Deans, Registrar Admin, Guidance Lead) review incumbent personnel from a prior academic cycle and apply explicit dispositions (`retain`, `rotate`, `archive`) for a destination academic cycle. Authorization SHALL strictly follow the actor's staffing ceiling and institution boundary.

#### Scenario: Retaining incumbent staff advances active cycle code
- **GIVEN** an active staff member in the current institution
- **WHEN** an authorized actor submits a `retain` disposition for a validated destination academic cycle
- **THEN** the staff member's `StaffProfile.active_cycle_code` SHALL advance to the destination cycle
- **AND** their `status` SHALL remain `active`
- **AND** their existing credentials, password, and multi-factor enrollment SHALL remain unchanged without issuing a new voucher.

#### Scenario: Rotating academic roles preserves historical authorship
- **GIVEN** an incumbent Program Head or Dean rotating assignments
- **WHEN** an authorized actor submits a `rotate` disposition with new program codes or department assignment
- **THEN** the staff profile SHALL update assignments for the destination cycle
- **AND** all historical admission reviews, consultation decisions, and evaluations authored by the user ID SHALL remain immutable and accurately attributed.

#### Scenario: Archiving staff evicts active access while retaining records
- **GIVEN** an active staff account no longer continuing in the new cycle
- **WHEN** an authorized actor submits an `archive` disposition
- **THEN** `StaffProfile.status` SHALL transition to `inactive`
- **AND** `StaffProfile.deactivated_at` SHALL be stamped with the current timestamp
- **AND** active sessions, remembered tokens, pending MFA enrollments, unfinished setup attempts, and unredeemed vouchers SHALL be atomically revoked via `InvalidateStaffAuthentication`
- **AND** historical records and audit events SHALL remain intact.

### Requirement: Institution-Level Usable HR Safety Invariant
The system SHALL lock the institution record and verify that at least one usable HR administrator remains active before committing any batch deactivation or archive disposition.

#### Scenario: Attempting to archive the last active HR administrator fails
- **GIVEN** only one usable HR administrator exists with active status, valid credentials, and confirmed MFA
- **WHEN** a rollover or archive request targets this last HR administrator
- **THEN** the entire transaction SHALL roll back
- **AND** an error SHALL be returned stating that the last usable HR administrator route cannot be removed.
### Requirement: Consistent Setup Staff Readiness Diagnostics
The Setup staff-account card and checklist SHALL use the same institution-scoped, read-only academic-cycle readiness result. Absence of an active academic cycle SHALL NOT be reported as Ready. Diagnostics SHALL retain missing coverage, ownership conflicts, assignments needing rollover, and accounts awaiting setup in concise summaries when those conditions coexist. Existing Setup label, destination, contribution semantics, and visibility SHALL remain unchanged.

#### Scenario: Setup surfaces agree when no academic cycle is active
- **GIVEN** an institution has no active academic cycle
- **WHEN** the staff readiness card and checklist are computed
- **THEN** both SHALL report attention and explain that no academic cycle is active
- **AND** both SHALL expose matching diagnostic detail without changing the existing Setup destination or visibility.

#### Scenario: Setup surfaces agree on current and stale assignments
- **GIVEN** an institution has an active academic cycle and staff assignments may be current, missing, conflicting, awaiting setup, or stale
- **WHEN** the staff readiness card and checklist are computed
- **THEN** both SHALL use the same readiness status and truthful summary of applicable conditions
- **AND** awaiting account setup alone SHALL retain its existing non-blocking readiness semantics.
