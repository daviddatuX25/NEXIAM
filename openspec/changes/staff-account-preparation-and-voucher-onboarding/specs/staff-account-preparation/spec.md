## ADDED Requirements

### Requirement: One Scoped Staff Readiness Projection
The system SHALL compute current active-program Program Head coverage and active-department Dean coverage using canonical ownership and valid staff assignments in the actor's institution. Personnel and Setup SHALL use the same query. The query SHALL return covered, missing, awaiting_setup, setup_in_progress, conflict, inactive_scope and protected states with authorized next actions, and SHALL NOT create staff or grant permissions. Central office needs SHALL use approved role options with explicit counts, not inferred population targets.

#### Scenario: New program appears
- **GIVEN** an active program in the current institution has no valid assigned head
- **WHEN** an authorized actor opens readiness
- **THEN** its missing coverage SHALL appear with an authorized review action, without account creation.

#### Scenario: One person covers multiple programs
- **GIVEN** one valid person covers multiple current program positions
- **WHEN** readiness is computed
- **THEN** the existing person SHALL cover those rows without duplicate accounts.

#### Scenario: Program changes or disappears
- **GIVEN** an existing program is renamed, moved, deactivated or removed
- **WHEN** readiness is recomputed
- **THEN** stable identity and history SHALL be preserved, affected assignments SHALL be flagged, inactive scope SHALL confer no current access, and no staff account SHALL be deleted or silently transferred.

### Requirement: Capability and Hierarchy Boundaries
All preparation, assignment, reset, issuance and print operations SHALL freshly authorize the actor, institution, function and every target through GF-21 and existing staffing ceilings. HR MAY prepare approved institution roles. Guidance Counselors and Registrar Admins MAY prepare only existing assignable support roles in their own offices and manage only eligible strictly lower-ranked targets. Deans MAY manage eligible strictly lower-ranked staff in their current assigned departments; Dean ownership SHALL NOT itself grant creation of arbitrary roles. Cross-institution, peer, superior and self targets SHALL be rejected where prohibited. No-expiry issuance SHALL remain HR-only.

#### Scenario: Office lead attempts cross-office preparation
- **WHEN** a Guidance lead submits Registrar support or an unassignable permanent role
- **THEN** the command SHALL fail without account, assignment or voucher writes.

#### Scenario: Dean attempts ungranted role creation
- **WHEN** a Dean has target-management scope but no role-creation authority
- **THEN** the UI SHALL expose only the permitted existing-person and target operations and a forged create request SHALL fail.

### Requirement: Reviewed Recipient Preparation
The system SHALL preserve the Personnel list → separate preparation/review → explicit commit journey. A real account SHALL require an identified person and approved assignments but MAY omit email until recipient setup. Unfilled positions SHALL remain needs, not claimable anonymous accounts. Explicit nonproduction demo mode MAY generate visibly fictional identified recipients and unique non-deliverable demo contacts without operational applicant data. Commit SHALL recheck a server-issued preview fingerprint, current role ceilings, ownership, active scope and uniqueness. Existing ready accounts SHALL not be reset on ordinary repeat.

#### Scenario: Stale preparation preview
- **GIVEN** scope, ownership or relevant target state changes after review
- **WHEN** preparation is confirmed
- **THEN** the command SHALL return a conflict requiring refreshed review and SHALL not apply stale grants.

#### Scenario: Duplicate submission
- **GIVEN** a recipient preparation operation has committed
- **WHEN** the identical operation identity is retried
- **THEN** the system SHALL return the existing safe receipt without another account, assignment or credential rotation; different payload reuse SHALL conflict.

### Requirement: Explicit Protected Full Access Reset
Full reset SHALL be separate from printing, preparation, password recovery and MFA recovery. It SHALL require fresh operator password and enrolled-MFA proof, explicit selected-target review and reason. Under per-target locks it SHALL invalidate password, provider bindings, active/remembered sessions, pending email/provider/auth/setup attempts, factors, recovery codes and previous vouchers; advance current security generations; preserve user identity, assignments, authored records and audit; and return the target to Awaiting setup. Inactive employment SHALL not be silently reactivated. Operator, explicitly protected recovery/bootstrap identities and any batch that would remove the last usable in-scope HR recovery route SHALL be excluded. Protected state SHALL not be inferred from email, row ordering or display name.

#### Scenario: Reset preserves business identity
- **GIVEN** an eligible target has authored business records and old authentication methods
- **WHEN** its freshly authorized full reset succeeds
- **THEN** old login routes SHALL fail, setup SHALL be required, records and assignments SHALL retain the same user identity, and a non-secret audit receipt SHALL identify actor, target, reason and outcome.

#### Scenario: Protected or changed target
- **WHEN** a batch includes the operator, a protected recovery identity, an out-of-scope target or stale target generation
- **THEN** that row SHALL fail without reset and SHALL explain the exclusion without revealing security secrets.

### Requirement: Truthful Partial Batch Results
Each batch row SHALL be an independently transactional operation with a stable actor/institution/purpose/payload-bound identity. Audit failure SHALL roll back that row. A batch SHALL expose committed, failed, conflicted and protected outcomes without reporting global success for partial completion. Retry SHALL not rerun a completed reset. Audit receipts SHALL contain no passwords, voucher secrets or factor/recovery material.

#### Scenario: Partial failure and retry
- **GIVEN** one row committed and another failed
- **WHEN** the operator retries eligible failed rows
- **THEN** completed work SHALL remain unchanged and only newly authorized failed work SHALL execute.
