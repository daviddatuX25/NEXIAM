## ADDED Requirements

### Requirement: Registrar staff share the existing workspace and capability authority

Registrar Clerk, Registrar Admin, and Support Staff SHALL use the same existing Registrar workspace. Existing authentication SHALL identify the staff session; GF-21 `CapabilityAuthorizer` and existing CQRS queries/actions SHALL remain authoritative for functions and resource scope. Navigation SHALL continue to reflect those authorized functions. This fix SHALL NOT add role-specific portals, role-name authorization rules, permissions, or a second access-control system.

#### Scenario: Clerk and Admin reach the same workspace
- **GIVEN** a Registrar Clerk or Registrar Admin completes the existing staff authentication flow
- **WHEN** they enter the staff home
- **THEN** they SHALL use the existing Registrar workspace, with their existing capability-authorized functions rather than separate role-specific portals

#### Scenario: Support Staff retain their explicit subset
- **GIVEN** Registrar Support Staff has an explicitly granted subset of functions
- **WHEN** they enter that same workspace and request permitted and non-permitted functions
- **THEN** existing navigation and CQRS authorization SHALL expose/allow only the permitted subset and retain direct-request denial for non-permitted functions

### Requirement: Staff navigation does not render the applicant dashboard

Every successful staff login-completion path SHALL discard `url.intended` and redirect to named `staff.home`. This founder-approved 2026-10-19 decision supersedes preserving staff deep links across authentication. The applicant dashboard SHALL reuse existing staff-session identification to redirect a valid staff session to `staff.home` before applicant projection/rendering. Existing authentication/security checks SHALL remain authoritative; no generic redirect-policy service SHALL be introduced.

#### Scenario: Staff login has a saved applicant destination
- **GIVEN** a staff login has `url.intended` pointing to an applicant-only path
- **WHEN** all existing authentication requirements complete successfully
- **THEN** the response SHALL redirect to `/staff` and discard that saved applicant destination

#### Scenario: Staff login has a saved staff destination from another account
- **GIVEN** a staff login has an intended staff work destination, including one the new account cannot access
- **WHEN** authentication completes successfully
- **THEN** saved intent SHALL be discarded and the new account SHALL land at `/staff`, without attempting the previous destination

#### Scenario: Clerk opens the reported applicant portal URL
- **GIVEN** an existing valid authenticated staff session
- **WHEN** `/applicant/portal` is opened directly or through Inertia navigation
- **THEN** it SHALL redirect to `/staff` without rendering Applicant Menu or a no-application state and without changing domain data

#### Scenario: A contributing entry link selects the staff workspace
- **GIVEN** a login/entry link is demonstrated to send the existing authenticated staff session into the applicant shell
- **WHEN** the corrected link is followed
- **THEN** it SHALL select the existing staff workspace using existing authentication information, without adding Clerk/Admin/Support-specific destinations

### Requirement: Existing applicant access and security remain unchanged

Real applicant authentication, own-resource authorization, and truthful applicant empty states SHALL retain existing behavior. This repair SHALL NOT change MFA, leases, logout, grants or applicant command/download policies, or introduce dual-profile switching. Global session validation SHALL retain existing authentication requirements and add only the stale-page correlation fence specified below. Staff function authorization SHALL remain unchanged.

#### Scenario: Genuine applicant opens their portal
- **GIVEN** a real applicant completes the existing login flow
- **WHEN** they open the applicant portal or an existing valid applicant deep link
- **THEN** the existing applicant page and own-data behavior SHALL remain available rather than redirecting to the staff workspace

#### Scenario: Genuine applicant has no application
- **GIVEN** a real applicant account has no applicable admission attempt
- **WHEN** that applicant opens the portal
- **THEN** the existing no-application state SHALL remain in the applicant layout

#### Scenario: Applicant requests another person's data
- **GIVEN** an authenticated applicant
- **WHEN** they request another applicant's protected application
- **THEN** existing ownership denial SHALL remain without unrelated data disclosure

#### Scenario: Staff session is not valid
- **GIVEN** a staff session fails the current authentication, MFA, expiry, or revocation checks
- **WHEN** it attempts to reach either dashboard
- **THEN** existing security rejection SHALL remain authoritative; the navigation repair SHALL NOT renew or bypass the session

### Requirement: Old staff pages cannot act as a newly authenticated account

Same-origin Inertia, shared Axios and fetch requests from a mounted staff page SHALL carry its existing rendered `auth.staff_inactivity_generation` in `X-Staff-Generation`. A nonempty generation that does not match the current validated session SHALL be rejected before downstream controller/action execution with HTTP 409, error `staff_account_changed`, no-store caching, and `X-Inertia-Location` targeting named `staff.home`. This SHALL NOT clear, renew or log out the new session or replay a mutation. Normal requests without this header retain existing authentication/capability checks.

#### Scenario: A stale tab submits an action after another tab signs in
- **GIVEN** an old staff page carries generation A and the browser now authenticates a different session with generation B
- **WHEN** the old page sends a read or write with generation A
- **THEN** the server SHALL reject it with the account-changed 409 before executing downstream work, preserving session B
- **AND** the client SHALL hard-navigate to `/staff` without retrying the write or invoking idle logout

#### Scenario: Current staff still lack a requested capability
- **GIVEN** the page generation matches a valid staff session
- **WHEN** the staff requests a function they are not permitted to use
- **THEN** existing capability/scope denial and denial auditing SHALL remain unchanged rather than redirecting every 403

#### Scenario: Another tab completes a new login
- **GIVEN** a mounted staff page and another tab publishing a different completed-login generation
- **WHEN** the tab observes the change, resumes, or attempts Inertia navigation
- **THEN** it SHALL replace its location with `/staff`, discard the stale rendered workspace and not replay work
- **AND** browser storage SHALL contain only non-secret generation metadata, not credentials or staff/applicant identity

#### Scenario: An old staff tab reached login during the switch
- **GIVEN** sign-out has already returned a sibling tab to staff `/login`
- **WHEN** another tab completes staff login and publishes its generation
- **THEN** the waiting staff-login tab SHALL navigate to `/staff` through normal authentication
- **AND** public pages and the applicant login SHALL NOT be redirected by this staff-login recovery
- **AND** a genuine guest transition SHALL remove the old staff request header before a subsequent login

#### Scenario: A stale staff page encounters an applicant session
- **GIVEN** the browser now has a valid applicant session and an old page sends a staff generation
- **WHEN** it attempts downstream work
- **THEN** the stale request SHALL be rejected rather than executing as that applicant
- **AND** genuine applicant requests without stale staff context SHALL retain existing behavior
