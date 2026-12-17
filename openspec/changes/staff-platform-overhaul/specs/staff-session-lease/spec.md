# Staff Session Lease Specification

## ADDED Requirements

### Requirement: Server-Owned Bounded Staff Session Lease
Every successfully authenticated staff browser session SHALL have a server-side lease bound to the authenticated user, institution, framework session digest, and current authentication generation. The lease SHALL have immutable `shift_started_at` and `absolute_expires_at` values, with the absolute expiry no later than eight hours after the shift anchor. Its mutable idle expiry SHALL never exceed the absolute expiry. Missing, expired, revoked, wrong-session, or stale-generation leases SHALL fail closed and require reauthentication; a client SHALL NOT mint or restamp a lease.

#### Scenario: Staff authentication completes
- **WHEN** an approved staff authentication finalizer completes password, bound Google, MFA, account setup, or verified remembered restoration
- **THEN** the server establishes or validates the corresponding lease at that finalization boundary
- **AND** the session key is stored only as an HMAC digest

#### Scenario: Missing or legacy lease is presented
- **WHEN** protected staff middleware observes no valid lease, a legacy unbound remembered token, an expired lease, or a mismatched session/generation
- **THEN** it rejects protected staff data before projection and requires fresh authentication
- **AND** it does not copy a current epoch/time into an unbound session

#### Scenario: Absolute shift ceiling is reached
- **WHEN** current time equals or exceeds `absolute_expires_at`
- **THEN** the lease is expired regardless of activity, preference, extension, or polling
- **AND** no request can renew or revive it

### Requirement: Preference and Human Activity Are Not Explicit Extension
The workstation idle preference SHALL accept only 15, 30, or 60 minutes and SHALL determine the ordinary idle deadline. Preference update SHALL NOT change the immutable shift anchor or absolute expiry. A trusted human interaction may renew the idle deadline according to the selected preference only while the lease remains valid. Notification polling, background refresh, staff presence, timer ticks, synthetic events, and ordinary server requests SHALL NOT renew the human lease.

#### Scenario: Staff changes workstation preference
- **WHEN** a staff member selects 15m, 30m, or 60m and server confirms it
- **THEN** the current preference is recorded for that lease and the ordinary idle deadline follows the preference
- **AND** neither the prior extension nor the absolute shift limit is extended by the preference mutation

#### Scenario: Human interaction is accepted
- **WHEN** a trusted user interaction is accepted while the current lease is active and generation matches
- **THEN** the server updates `last_human_activity_at` and the bounded idle deadline
- **AND** the absolute expiry remains unchanged

#### Scenario: Notification polling or synthetic interaction occurs
- **WHEN** notification refresh, presence telemetry, a timer tick, or a synthetic event occurs without a trusted human action
- **THEN** no human activity timestamp or idle deadline is changed

### Requirement: Explicit Extension Presets Are Atomic and Non-Additive
The warning experience SHALL offer explicit `+15m`, `+30m`, and `+1h` extension presets. A valid extension SHALL be authorized by the current staff lease and generation, serialized with row locking, and computed from server time as the greater of the current idle deadline and the requested server-relative deadline, clipped to the immutable absolute expiry. It SHALL NOT be additive to previous extensions. Expired/revoked/mismatched leases SHALL NOT be revived.

#### Scenario: Staff accepts an extension
- **WHEN** a current staff session requests an allowed preset from the warning interface
- **THEN** the server locks/rechecks the lease and returns the confirmed resulting idle deadline and absolute expiry
- **AND** the client changes its deadline only after that response matches the active generation

#### Scenario: Repeated extension is submitted
- **WHEN** the same extension is submitted repeatedly or concurrently
- **THEN** each result is based on server time and the existing deadline, not added duration
- **AND** the stored deadline never exceeds the absolute expiry

#### Scenario: Extension is clipped at shift ceiling
- **WHEN** requested extension would cross the eight-hour absolute expiry
- **THEN** the returned deadline is clipped at the ceiling and the UI explains the earlier ending time

#### Scenario: Extension races with activity or expiry
- **WHEN** extension races with a human activity renewal or reaches expiry during processing
- **THEN** row locking/transaction ordering yields a coherent non-shortening active deadline or a denied expired result
- **AND** no stale response can revive client state

### Requirement: Safe Keepalive and Cross-Tab Reconciliation
`POST /staff/session-keepalive` SHALL remain a staff-only, CSRF-protected, typed endpoint that distinguishes trusted human-activity renewal from explicit extension and preference synchronization. A separate read-only status/resume projection MAY return the current safe lease state. Responses SHALL contain only safe server-confirmed timing, preference, generation, and active status. Requests SHALL be bounded and single-flight in the client; stale generations and late responses SHALL be ignored. A tab-local cached deadline SHALL NOT globally log out or revoke a potentially valid shared lease.

#### Scenario: Valid keepalive is accepted
- **WHEN** an authenticated staff browser submits a well-formed request for its current lease and generation
- **THEN** the response reports the server-confirmed safe lease fields
- **AND** an explicit extension is processed distinctly from ordinary activity and preference update

#### Scenario: Applicant or guest invokes the endpoint
- **WHEN** an applicant, guest, or wrong-surface principal calls the staff lease endpoint
- **THEN** the request is rejected without exposing or mutating staff lease state

#### Scenario: Keepalive or status response is stale
- **WHEN** a request returns after its lease generation has changed or after UI expiry
- **THEN** the response is discarded and cannot resurrect the UI

#### Scenario: Background tab has stale cached deadline
- **WHEN** one tab's cached deadline elapses while the server lease may remain valid for another tab
- **THEN** that tab conceals sensitive content and performs bounded read-only reconciliation
- **AND** it does not issue global logout solely from its local cache

### Requirement: Warning and Expiry State Machine
The staff timeout interface SHALL enter a warning state two minutes before the authoritative idle deadline and SHALL offer the three extension presets. It SHALL never display a frozen `00:00`; expiration synchronously locks/obscures the work surface and stops countdown behavior. Expired state is terminal for that lease. Explicit logout remains available. Notification polling cannot suppress, restart, or renew the warning.

#### Scenario: Idle deadline enters warning window
- **WHEN** the authoritative remaining idle time reaches two minutes
- **THEN** the warning dialog is shown and announces the remaining time accessibly
- **AND** the user can request one of the explicit extension presets or sign out

#### Scenario: Lease expires or server denies renewal
- **WHEN** the authoritative idle or absolute deadline is reached, or server rejects the lease as expired
- **THEN** the UI transitions immediately to an opaque expired state, destroys the numeric countdown, and ignores late responses
- **AND** underlying staff/applicant/examination data is concealed until fresh authentication

#### Scenario: Network failure occurs during extension
- **WHEN** extension cannot be confirmed within the bounded request window
- **THEN** the client retains the last confirmed deadline and reports failure without optimistic extension
- **AND** local expiry conceals sensitive content while status reconciliation remains bounded

### Requirement: Lease Retention and Privacy
Lease records SHALL store only session integrity and deadline state needed for security, keyed by an HMAC session digest and bound to institution/user/generation. They SHALL NOT store raw session identifiers, tokens, user-agent, IP, location, student/applicant data, or productivity measurements. Expired lease rows SHALL be pruned using standard model pruning and the registered daily schedule. Audit SHALL omit secret/session values.

#### Scenario: Lease state is projected or pruned
- **WHEN** a lease is returned to the browser or an expired row is pruned
- **THEN** only allowlisted safe status/time fields are exposed and only expired security state is removed
- **AND** no unrelated staff presence or audit history is deleted