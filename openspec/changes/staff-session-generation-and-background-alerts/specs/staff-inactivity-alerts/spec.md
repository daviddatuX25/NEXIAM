## ADDED Requirements

### Requirement: Staff inactivity state belongs to one completed authentication
The system MUST issue a fresh, non-secret inactivity generation only when a staff authentication completes successfully. The generation MUST remain stable for that authenticated session, MUST be exposed to authenticated staff pages as session metadata, and MUST remain distinct from the durable security `auth.session_version`. Pending, failed, cancelled, and account-link-only flows MUST NOT issue or rotate an authenticated staff inactivity generation.

#### Scenario: Direct password authentication completes
- **WHEN** the staff password flow completes without an MFA/setup challenge
- **THEN** the new authenticated session has a fresh inactivity generation distinct from the previous login generation

#### Scenario: MFA or bound-provider authentication completes
- **WHEN** a valid MFA/recovery challenge completes, or a bound provider login completes successfully
- **THEN** the completed staff session receives one fresh inactivity generation after server session regeneration

#### Scenario: Staff account setup completes authentication
- **WHEN** either successful staff account-setup completion branch establishes an authenticated staff session
- **THEN** it uses the same generation semantics as ordinary staff authentication

#### Scenario: Authentication does not complete
- **WHEN** credentials, MFA, provider validation, or account-setup completion fail or are cancelled, or an authenticated user only links a provider identity
- **THEN** no new authenticated staff generation is issued

#### Scenario: Generation is shared only with staff sessions
- **WHEN** an Inertia page is rendered for a guest, applicant, or a session without `auth.surface === 'staff'`
- **THEN** no staff inactivity generation is exposed in its shared auth props

#### Scenario: Existing authenticated staff session lacks a generation
- **WHEN** an active staff session created before deployment requests a staff Inertia page without the new generation key
- **THEN** the server assigns and shares one fresh non-secret generation for that session without changing `auth.session_version`

### Requirement: The idle activity marker is scoped to the current generation
The client MUST reuse a valid activity timestamp only when its stored generation matches the current authenticated staff generation. A missing, malformed, legacy, future-dated, or mismatched marker MUST initialize a fresh client idle interval. A marker MUST survive reloads/page transitions within the same authentication generation, and ordinary staff sign-out MUST remove it. The current guard MUST reset its timer when it observes a different authenticated staff generation.

#### Scenario: Reload within the same login
- **WHEN** a staff page reloads with a valid marker for the same authentication generation
- **THEN** the guard preserves the prior elapsed inactivity time rather than restarting the countdown

#### Scenario: New login follows a stale marker
- **WHEN** a new staff authentication succeeds in the same browser tab while storage contains a prior generation's timestamp
- **THEN** the guard ignores the stale timestamp and starts a fresh 15-minute interval

#### Scenario: Existing page receives a new generation
- **WHEN** a mounted staff guard receives an Inertia update with a different non-null staff generation
- **THEN** it cancels the old generation's timers/requests and starts a fresh interval without reviving an already-expired state for the same generation

#### Scenario: Normal staff sign-out
- **WHEN** staff selects the normal shell sign-out action
- **THEN** the browser idle marker is removed before the logout request begins

#### Scenario: Invalid or legacy marker is read
- **WHEN** stored activity data is malformed, future-dated, or in the prior raw-timestamp format
- **THEN** the guard safely starts a fresh interval and stores a marker for the current generation

### Requirement: Idle deadlines reconcile after page suspension
The client MUST calculate inactivity from the absolute deadline, not the number of timer callbacks. On page visibility/resume events it MUST reconcile the deadline before extending the interval or presenting protected staff content. It MUST expire immediately after an elapsed deadline, MUST NOT replay missed countdown sounds as a backlog, and MUST NOT extend because of focus/visibility changes alone.

#### Scenario: Page returns before the deadline
- **WHEN** the hidden page becomes visible before its absolute idle deadline
- **THEN** the guard recalculates the remaining duration and continues the current generation's existing active or warning state

#### Scenario: Page returns after the deadline
- **WHEN** the hidden or frozen page becomes active after the absolute idle deadline
- **THEN** the guard enters the expired security state before accepting activity or rendering its protected staff controls

#### Scenario: Timer callbacks skip countdown seconds
- **WHEN** background throttling causes callbacks to skip one or more urgent countdown seconds
- **THEN** the system emits no stale-beep backlog and still expires at the absolute deadline

#### Scenario: Visibility changes without user input
- **WHEN** a staff page is focused or becomes visible but receives no deliberate activity/keepalive
- **THEN** the idle deadline is not extended

### Requirement: Hidden-tab alerts are user-controlled and best-effort
The system MUST keep the in-page warning and audible cues as user-controllable supplementary signals. It MUST offer a separate browser-notification preference that is off by default and requests browser permission only from an explicit user action. When enabled and permission is granted, the system MUST issue at most one generic notification per warning episode while the page is hidden, and MUST close that notification when the page is visible, the session is extended, the generation changes, the user signs out, or the session expires. Notification click MUST NOT extend or authenticate the session. Unsupported, denied, suspended, muted, or OS-suppressed alert channels MUST NOT block or falsely report session-state transitions.

#### Scenario: User explicitly enables browser notifications
- **WHEN** a staff member activates the browser-alert setting and the browser supports notifications
- **THEN** the application requests permission from that user action and records the local preference as enabled only when permission is granted

#### Scenario: Warning begins while hidden and permission is granted
- **WHEN** an opted-in staff warning begins while the document is hidden and browser permission is granted
- **THEN** one generic notification is shown without staff, applicant, office, exam, score, or record-specific details

#### Scenario: A renewed inactivity interval may notify again once
- **WHEN** a successful keepalive begins a later warning episode within the same authenticated session
- **THEN** one new generic notification may be shown for that episode, while repeated hidden-page events for that same episode do not duplicate it

#### Scenario: Warning begins while visible
- **WHEN** an opted-in warning begins while the document is visible
- **THEN** the in-page warning is shown and no browser notification is created

#### Scenario: Permission is unsupported, default, or denied
- **WHEN** browser notifications are unsupported, permission is default/denied, or the preference is off
- **THEN** no timeout-triggered permission prompt or notification is created and the in-page warning remains usable

#### Scenario: Notification is clicked
- **WHEN** a staff member clicks the generic warning notification
- **THEN** the application closes it and may request window focus, but does not call keepalive, change the idle deadline, or renew authentication

#### Scenario: Warning is dismissed by a lifecycle transition
- **WHEN** keepalive succeeds, the document becomes visible, authentication generation changes, logout starts, or expiry begins
- **THEN** any notification for that warning episode is closed and cannot be shown again as stale feedback

#### Scenario: Browser or operating system suppresses an alert
- **WHEN** the browser suspends audio/timers or the operating system suppresses notification presentation/sound
- **THEN** the client preserves the authoritative local expiry transition and does not claim that an audible alert or notification was delivered
