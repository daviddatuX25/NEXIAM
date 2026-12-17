# Staff Personnel Specification

## ADDED Requirements

### Requirement: Canonical Staff Directory Presentation
The personnel directory SHALL retain an index-first table/card experience and separate Create/Edit journeys. Each actionable row/card SHALL present one primary call to action and one accessible overflow menu containing all secondary actions authorized for the current actor. The directory SHALL use the canonical designation “Test Administrator,” SHALL NOT present a redundant “Access” column/card section, and SHALL distinguish designation, account status, and capability-based access.

#### Scenario: HR opens an actionable staff row
- **WHEN** an HR actor opens `/staff/personnel`
- **THEN** each actionable row has one primary action and one keyboard-accessible three-dots menu
- **AND** all existing permitted lifecycle, voucher, delegation, and editing actions remain available in the correct menu
- **AND** the list contains no redundant Access column/section

#### Scenario: Actor cannot mutate a row
- **WHEN** an institutional administrator or office actor views a row without personnel-mutation authority
- **THEN** mutation actions are absent or disabled according to established UI conventions
- **AND** direct mutation requests remain denied by fresh server authorization

#### Scenario: Staff designation is shown
- **WHEN** a staff member holds the Test Administrator capability set
- **THEN** user-facing designation reads “Test Administrator”
- **AND** internal capability keys remain unchanged and are not substituted as user-facing role names

### Requirement: Mobile directory filters remain reachable
The staff directory SHALL preserve its collapsible mobile filter workflow without horizontal overflow. Expanded filter fields SHALL scroll within available viewport height while Sort and Reset remain outside the scrolling field area. Mobile filter, sort, direction, and reset controls SHALL have a minimum touch height of 44 CSS pixels. Existing filter query parameters, server authorization, and desktop filtering SHALL remain unchanged.

#### Scenario: Staff filters on a narrow phone
- **WHEN** staff expands the directory filters at a 320px or 390px viewport
- **THEN** Office spans the panel width and the other applicable fields use a compact two-column arrangement
- **AND** labels and chevrons remain inside their controls without horizontal page overflow

#### Scenario: Staff filters in short landscape
- **WHEN** staff scrolls the expanded filter toolbar into view on a short landscape screen
- **THEN** the field area can scroll independently while Sort and Reset remain reachable outside that area
- **AND** choosing filters, changing sort direction, resetting, and closing the disclosure retain their existing behavior


### Requirement: Central and Academic Assignment Separation
The system SHALL derive staff assignment and scope from current server-owned identity data. For central offices (`admin`, `registrar`, `guidance`), department SHALL be null and program scope SHALL be empty. Academic department/program assignment SHALL be allowed only for program-office staff and SHALL reference an active program belonging to the same institution. Server validation SHALL reject or ignore forged central academic assignment input; client filtering is not authorization.

#### Scenario: Central staff record is created or edited
- **WHEN** an authorized actor creates or edits an Admin, Registrar, or Guidance assignment
- **THEN** department is persisted as null and program scope as empty
- **AND** crafted department/program fields cannot establish academic jurisdiction
- **AND** institution-wide capability access remains unchanged and institution-scoped

#### Scenario: Program-office assignment is submitted
- **WHEN** an authorized actor assigns academic scope to a program-office staff member
- **THEN** the server validates that the selected program is active and belongs to the same institution
- **AND** invalid, inactive, or foreign program identifiers are rejected without partial mutation

#### Scenario: Central academic filter is submitted
- **WHEN** a central directory request contains department/program filters or stale academic filter values
- **THEN** the server does not use those values to broaden or alter staff scope
- **AND** the UI clears/hides inapplicable choices and associated filter chips

#### Scenario: Program Head or Dean assignment is preserved
- **WHEN** a program-office Dean or Program Head assignment is saved
- **THEN** valid same-institution program relationship and existing restrictive authorization remain intact
- **AND** central-office cleanup does not modify the academic record

### Requirement: Preserve Derived Support Assignments
Office-derived support roles SHALL NOT be offered as permanent pickable roles. When editing an existing support assignment, the client SHALL omit the permanent-role field rather than submit an empty replacement. Server actions SHALL preserve or derive the support role from the office according to the existing role-ceiling contract.

#### Scenario: Support employee is edited without role selection
- **WHEN** an authorized actor edits a support employee's name or permitted assignment fields
- **THEN** the update does not remove the support role merely because the edit form omitted it
- **AND** no support role is exposed as an independently assignable permanent role

### Requirement: Require MFA for a Personnel Target
The system SHALL expose a personnel Require MFA action only to actors with fresh, authorized personnel scope and SHALL enforce the same capability/rank/office/institution rules on the server. The command SHALL set the individual forced-MFA state without changing roles or resetting a confirmed factor, SHALL invalidate stale security attempts using the approved authentication-generation mechanism, and SHALL append audit evidence atomically. Repeating the operation for an already-forced target SHALL be an idempotent no-op.

#### Scenario: HR requires MFA for an eligible target
- **WHEN** HR submits `POST /staff/personnel/{user}/require-mfa` for an eligible staff account
- **THEN** the server freshly authorizes the actor, locks and rechecks the target, sets forced MFA, invalidates applicable stale attempts, and records an audit event
- **AND** the response contains only safe required/enrolled status

#### Scenario: Institutional Admin attempts HR-only personnel mutation
- **WHEN** an institutional administrator attempts to require MFA without the HR personnel capability
- **THEN** the server denies the request even though institutional administrators are themselves MFA-enforced
- **AND** no target state or audit success is written

#### Scenario: MFA is already forced or target has a factor
- **WHEN** the target is already individually forced or has an enrolled factor
- **THEN** repeating Require MFA is a safe no-op or policy-only update
- **AND** the action never replaces, removes, or exposes the enrolled factor

### Requirement: Reset MFA Voucher Uses Existing Reset Flow
The directory SHALL expose **Reset MFA Voucher** only to actors authorized for the target and SHALL invoke the established `mfa_reset` voucher purpose and proof lifecycle. It SHALL NOT create a new reset token flow, reset factors directly, or weaken account/session binding.

#### Scenario: HR resets an eligible target's MFA voucher
- **WHEN** an authorized HR actor selects Reset MFA Voucher
- **THEN** the existing voucher interface opens with purpose `mfa_reset`
- **AND** all existing one-time delivery, expiry, revocation, and attempt-binding rules remain in force

### Requirement: Scoring Authority Requires Explicit Guidance Delegation
Ordinary `guidance_clerk` and `guidance_support_staff` role defaults SHALL NOT grant `guidance.scoring.manual` or `guidance.results.prepare`. Guidance Counselor retains inherent Test Administrator authority. Eligible clerks/support receive sensitive scoring authority through the existing explicit Test Administrator grant/revoke Actions; navigation and HTTP/Action checks continue using the shared `CapabilityAuthorizer`.

#### Scenario: Ordinary Guidance staff attempts scoring
- **WHEN** an ordinary Guidance Clerk or Support account without explicit scoring delegation reads or writes scoring or prepares results
- **THEN** the existing capability boundary denies the operation
- **AND** unrelated office and existing exam-scheduling grants remain unchanged

#### Scenario: Explicit delegation survives role reconciliation
- **WHEN** an eligible clerk/support receives Test Administrator delegation and the catalog is synchronized or inherited defaults are migrated
- **THEN** direct delegated scoring and result-preparation grants remain usable
- **AND** revoking that delegation denies both capabilities without an inherited fallback

#### Scenario: Existing unsafe role defaults are removed
- **WHEN** the targeted forward-only migration runs
- **THEN** it removes only the two sensitive inherited grants from the two ordinary web roles and records exact changes atomically in the audit ledger
- **AND** direct grants, other roles and domain records are preserved
- **AND** audit failure rolls back the removal, repeat application creates no extra audit, and permission caches are invalidated after commit

## Invariants

- Personnel list presentation does not grant authority; every write performs a fresh server decision.
- A row exposes at most one primary CTA and one overflow trigger; all permitted actions remain discoverable and keyboard operable.
- Central office records have no academic scope; program-office assignments remain institution-bound.
- Existing permanent role boundaries, support derivation, activation/deactivation, delegation, transactions, and audit semantics remain intact.
- `institutional_admin` MFA enforcement does not imply `hr.staff.manage`.
- MFA status projections contain no TOTP secret, recovery-code plaintext, voucher token, session credential, or raw authentication material.