## ADDED Requirements

### Requirement: After-commit, idempotent notification intent

A domain Action that has an approved notification effect MUST persist one delivery row per domain-event occurrence, recipient, and channel in the same transaction as the authoritative state and mandatory audit. The transport MUST run only after commit. A retry or replay MUST NOT create a second delivery for the same occurrence/recipient/channel, and a concurrent duplicate insert MUST NOT abort an otherwise valid domain command.

#### Scenario: Domain transaction rolls back
- **WHEN** a domain Action creates notification intent rows and then its transaction rolls back
- **THEN** no notification delivery is visible and no channel worker is dispatched

#### Scenario: Idempotent command replay
- **WHEN** the same committed domain occurrence is emitted again for the same recipient and channel
- **THEN** the existing delivery remains authoritative and no second inbox item or external attempt is created

#### Scenario: Concurrent intent insert
- **WHEN** concurrent workers attempt to create the same event/recipient/channel key
- **THEN** exactly one delivery row exists and the losing insert is handled without failing the domain transition

### Requirement: Stable, closed recipient identities

The notification core MUST support only server-owned recipient types: `User` for staff and `ApplicantIdentity` for applicants. Applicant delivery MUST NOT depend on creation of an `ApplicantAccount` or `User`. Applicant mail MUST resolve the current destination from the identity reached through the authorized attempt; it MUST NOT infer ownership by searching for a matching email. Unknown recipient types, missing recipients, cross-institution recipients, and invalid attempt/identity bindings MUST fail closed.

#### Scenario: Applicant has never logged in
- **WHEN** an approved domain event targets an applicant with an `ApplicantIdentity` but no `ApplicantAccount`
- **THEN** the intent can create the identity-addressed in-app and approved mail delivery rows without creating a login principal

#### Scenario: Applicant later activates portal account
- **WHEN** the applicant authenticates and the `ApplicantAccount` is linked to the same identity
- **THEN** the applicant's inbox projection can show prior identity-addressed in-app rows without rewriting recipient IDs or re-sending mail

#### Scenario: Recipient identifiers collide across types
- **WHEN** a `User` and an `ApplicantIdentity` have the same numeric ID
- **THEN** neither may read, mark, or count the other's deliveries because ownership includes the closed recipient type

#### Scenario: Unknown recipient type
- **WHEN** a delivery worker encounters an unrecognized recipient discriminator
- **THEN** it does not deliver to an arbitrary model or address and records a redacted terminal/reconciliation outcome

### Requirement: One in-app item per recipient and event

The notification bell, unread count, and `/notifications` list MUST project only in-app deliveries. Mail and other transport rows MUST remain independent outbox records and MUST NOT create duplicate inbox items or increase the unread count. Applicant and staff projections MUST use their respective own-recipient ownership rules for every list, count, mark-one-read, mark-all-read, and target navigation operation.

#### Scenario: Event has in-app and mail channels
- **WHEN** an event creates both an in-app row and a mail row for one recipient
- **THEN** the inbox shows one item and the unread count increases by one, while the mail row retains separate delivery status

#### Scenario: Applicant identity inbox
- **WHEN** an authenticated applicant requests the inbox
- **THEN** the server resolves the applicant's linked identity and returns only that identity's in-app rows

#### Scenario: Cross-recipient read attempt
- **WHEN** a user tries to read or mark another User's or ApplicantIdentity's delivery
- **THEN** the request is denied and no read state changes

#### Scenario: Inertia notification props are unavailable
- **WHEN** notification projection loading fails or props are absent because of an error
- **THEN** the UI renders an explicit unavailable/retry state and does not present an empty inbox as a successful result

### Requirement: Independent surfaced, read, and delivery timestamps

The system MUST distinguish adapter delivery state, first inclusion in the authenticated in-app projection, and explicit recipient read state. `seen_at` MUST mean first projected/surfaced to that recipient and MUST NOT be set by a background worker. `read_at` MUST mean explicitly marked read or followed through a safe action. Delivery success MUST have an immutable timestamp separate from `updated_at`; changing read state MUST NOT alter delivery time. `seen_at` MUST NOT be described as proof of comprehension.

#### Scenario: Delivery worker processes in-app row
- **WHEN** the in-app adapter makes a new row available
- **THEN** the row can become channel-delivered but `seen_at` remains null until it is included in the recipient's projection

#### Scenario: Notification appears in projection
- **WHEN** the row is first returned in an authorized recipient projection
- **THEN** `seen_at` is recorded once and remains stable on later polling

#### Scenario: Recipient marks a row read
- **WHEN** the recipient marks a notification read or follows its safe action link
- **THEN** `read_at` is set idempotently while `seen_at` and delivery timestamp remain unchanged

#### Scenario: Recipient marks all read
- **WHEN** the recipient marks all notifications read
- **THEN** only that recipient's in-app rows with null `read_at` are updated

### Requirement: Durable, truthful delivery lifecycle

Each supported channel MUST use the shared delivery worker and persist `pending -> processing -> delivered` or `processing -> retrying -> processing` until success or `failed_terminal`. Retry delay, attempt count, redacted diagnostics, provider reference, and transition audit MUST be durable. A due-work scan MUST recover work when queue dispatch is lost. Network I/O MUST NOT run while holding a database transaction or row lock. `delivered` MUST describe adapter/provider acceptance only; the UI MUST NOT claim inbox receipt or human reading without corresponding evidence. Provider-accepted but unrecorded outcomes MUST be treated as uncertain and reconcilable, not exactly-once.

#### Scenario: Retryable channel failure
- **WHEN** a channel fails before its attempt limit
- **THEN** the delivery enters persisted `retrying` with a future `next_attempt_at`, redacted error, and audit evidence, and is not claimable before that time

#### Scenario: Terminal channel failure
- **WHEN** the bounded attempt limit is exhausted
- **THEN** the delivery enters `failed_terminal`, retains a redacted diagnostic, and remains visible to its authorized operational owner without rolling back domain state

#### Scenario: Provider accepted then worker stopped
- **WHEN** an external provider accepts a message but the worker stops before persisting the outcome
- **THEN** the delivery is exposed as an uncertain/reconciliation case and the system does not claim exactly-once external delivery

#### Scenario: Read-state update after delivery
- **WHEN** a delivered item is later marked read
- **THEN** the stored delivery-success timestamp remains the original value

### Requirement: Context-owned notification policy

Notification policy MUST be edited beside the domain workflow it governs. Admissions policy MUST be cycle/institution scoped and writable only through existing Registrar Setup authority; Examination reminder defaults MUST be cycle-scoped, edited in the communication section of `Setup/Cycles/Edit` reached from Exam Scheduling, and authorized by `guidance.exam.schedule`; session overrides MUST be managed on draft session create/edit under that same capability; release/consultation consequences MUST remain owned by their approved Guidance workflow. The shared inbox is own-data only. A tab-free office-scoped notification operations hub MAY link to authorized domain desks and show scoped delivery activity, but MUST NOT be a global policy editor or confer cross-domain authority. Each policy panel and each operations query MUST independently enforce server-side capability and resource scope; setup readiness, route visibility, role labels, and hidden controls are not authorization. No cross-domain operations/retry capability is implied where GF-04/GF-21 have not defined one.

#### Scenario: Registrar edits intake notification policy
- **WHEN** an actor with `registrar.setup.manage` and the required institution/cycle scope edits Admissions communication defaults
- **THEN** only the corresponding admission policy is changed and the mutation is versioned/audited

#### Scenario: Guidance edits exam defaults
- **WHEN** an actor authorized by `guidance.exam.schedule` edits reminder defaults in the Exam Scheduling context
- **THEN** only the corresponding academic-cycle Examination policy is changed and the mutation is versioned/audited

#### Scenario: Actor lacks the domain capability or scope
- **WHEN** an actor directly posts to a policy endpoint without the owning capability, correct institution/cycle scope, or current version
- **THEN** the server denies or rejects the stale command regardless of visible controls

#### Scenario: Policy tries to suppress required notice
- **WHEN** an optional policy override attempts to disable every channel for a communication required by an approved domain contract
- **THEN** validation rejects the override and the authoritative event remains intact

### Requirement: Closed, versioned exam reminder policy

Exam reminder defaults and session overrides MUST use closed, versioned, validated policy shapes. Session absence inherits the approved default for its academic cycle; an explicit override replaces the inherited reminder list, and an empty list disables only optional reminders. The authoritative schedule-publication notice MUST remain independent of reminder configuration. At publication, the effective policy and source cycle-policy revision MUST be snapshotted; changing cycle defaults MUST NOT silently alter published-session commitments. Published-session policy changes MUST use an authorized versioned amendment and reconcile unsent work.

#### Scenario: Draft session inherits defaults
- **WHEN** an exam session has no reminder override
- **THEN** its preview and reminder scheduler use the current Examination default for the session's academic cycle

#### Scenario: Session overrides reminder windows
- **WHEN** a Test Administrator saves valid reminder offsets on a draft session
- **THEN** those offsets replace, rather than merge with, defaults and the session version advances

#### Scenario: Invalid policy input
- **WHEN** an update contains an unknown key, unsupported schema version/channel, duplicate or non-positive offset, or out-of-range reminder offset
- **THEN** validation rejects the whole change without mutating the policy or session version

#### Scenario: Cycle default changes after publication
- **WHEN** a cycle's Examination reminder default changes after one of its sessions has been published
- **THEN** the published session retains its snapshotted effective policy until an authorized amendment

### Requirement: Exam reminders are schedule-correct and recoverable

A reminder MUST be derived from the current effective policy, published session, active applicant assignment, and schedule generation. Each `(session, active assignment, offset, schedule/policy generation, channel)` MUST be idempotent. The scheduler MUST dispatch each due offset once, recover missed scans while the session remains upcoming, and recheck cancellation, rescheduling, and assignment status immediately before sending. The configured default offsets MUST be the same values the scheduler executes; no supported window may exist only in a UI/config list or only in cron.

#### Scenario: Reminder is due
- **WHEN** a published assigned applicant's configured reminder offset becomes due
- **THEN** one in-app inbox item and the configured independent mail delivery are created from the effective policy

#### Scenario: Scheduler misses its normal scan
- **WHEN** the scheduler is unavailable during an offset and resumes before the session starts
- **THEN** it catches up one reminder for the current schedule generation without duplicating prior deliveries

#### Scenario: Assignment is cancelled or session rescheduled before send
- **WHEN** a queued reminder is processed after its assignment was cancelled or the session schedule generation changed
- **THEN** the stale reminder is suppressed or superseded and no stale schedule is sent

#### Scenario: Session already started
- **WHEN** a due scan runs after the session has started
- **THEN** it does not send a pre-exam reminder

### Requirement: Approved domain notification effects are covered

Every after-commit effect listed for a command in GF-20 §4 and every founder-approved new-arrival use case MUST be explicitly classified in the notification event matrix as durable notice, state-only projection, actor toast, operational banner/reviewer alert, optional notice, deferred, or decision-required. Each emitted intent MUST use a stable event occurrence identity, a server-derived scoped recipient set, safe payload, versioned template, supported channel, and failure/recovery rule. The event matrix MUST NOT silently reinterpret `none`, `projection`, `job`, `optional`, `notice`, or `alert` effects.

#### Scenario: New applicant arrives
- **WHEN** a public intake submission commits
- **THEN** one subtle in-app notice is created for institution-scoped Registrar application viewers, deduplicated by the committed attempt, without exposing protected application fields in a broad staff message

#### Scenario: Admission status changes
- **WHEN** an approved correction, acceptance, dismissal, or other explicitly-notifying admission transition commits
- **THEN** the identity-addressed applicant notice is created after commit and does not require a portal User to exist

#### Scenario: Session publication, cancellation, or correction commits
- **WHEN** the authoritative exam Action publishes, cancels, unpublishes, reopens, or corrects an assigned schedule under an approved notice effect
- **THEN** affected applicants and/or assigned staff receive only the notice defined for that transition and current assignment scope

#### Scenario: Result released or reversed
- **WHEN** a result release or reversal commits
- **THEN** the matching mode-specific release or superseding correction notice is dispatched after commit without changing release state if delivery fails

#### Scenario: Event has no approved recipient/channel decision
- **WHEN** the command catalog indicates an effect but its recipient, channel, mandatory status, or privacy-safe payload is not resolved by an approved contract
- **THEN** the use case is recorded as `DECISION REQUIRED` and no speculative broadcast or sensitive notice is emitted

### Requirement: Communication surfaces are not conflated

Persistent system-condition alerts, ephemeral action toasts, durable in-app notifications, and external mail deliveries MUST remain separate surfaces with distinct authority and lifetime. A system banner reflects an ongoing condition and remains until that condition resolves; dismissing presentation does not resolve it. A toast gives immediate feedback to the actor and is not the only error path. An inbox item is own-recipient durable history. External delivery evidence is channel-specific. Messages and toasts MUST obey the same resource-scope and redaction rules as their source data.

#### Scenario: Break-glass or degraded condition is active
- **WHEN** the user is in an active break-glass, offline, degraded, or reconciliation state
- **THEN** the shell/page presents the authorized persistent condition state and does not rely on an ordinary inbox row or auto-dismiss toast

#### Scenario: Domain action commits while email is queued
- **WHEN** a domain transaction commits but its mail delivery remains pending
- **THEN** actor feedback says the domain action committed and mail is queued/pending, never that the email was sent or received

#### Scenario: Protected data is not needed for the notice
- **WHEN** a recipient is told that an authorized action is available
- **THEN** the message omits secrets and unnecessary protected data and links to a target that is freshly authorized on navigation

### Requirement: New unread notifications can produce a quiet sound cue

When the shared notification bell receives a newly projected unread in-app delivery, it MUST attempt one brief synthesized cue if the existing opt-in `Interface Sounds` preference is enabled, the document is visible, and the bell popover is closed. The initial projection MUST establish a silent baseline. The client MUST detect arrivals by delivery ID rather than unread-count changes alone, coalesce multiple new unread IDs in one projection update into one cue, and suppress repeats for duplicate polls or read-state changes. Sound attempts MUST be separated by at least five seconds. If the preference is disabled, the tab is hidden, the popover is open, or browser/audio-context policy prevents playback, the cue MUST fail silently. The cue MUST NOT add a toast, browser permission prompt, audio asset, notification preference, delivery row/channel, or server-side mutation.

#### Scenario: Initial inbox establishes the sound baseline
- **WHEN** the bell first receives an authenticated notification projection containing existing unread items
- **THEN** it displays the current unread state without playing a sound

#### Scenario: Newly unread items arrive while the bell is closed
- **WHEN** a later projection adds one or more unread in-app delivery IDs while the document is visible and `Interface Sounds` is enabled
- **THEN** one synthesized cue is attempted for that projection update, even if the unread count did not increase

#### Scenario: Enabled notification cue resumes a suspended audio context
- **WHEN** a newly unread item arrives while the audio context is suspended and the browser permits it to resume
- **THEN** the notification service waits for the context to reach `running` before scheduling the cue

#### Scenario: Poll repeats an existing item or only changes read state
- **WHEN** a later projection repeats known delivery IDs or changes only an item's read state
- **THEN** no additional notification cue is attempted

#### Scenario: New item arrives while muted, hidden, or already open
- **WHEN** a new unread item is projected while `Interface Sounds` is disabled, the document is hidden, or the bell popover is open
- **THEN** no sound plays and that item is not replayed later merely because the popover closes or the tab becomes visible

### Requirement: Office-scoped notification operations hub

The notification operations hub MUST be tab-free and MUST present only independently authorized office/domain cards, scoped summaries, and recent logical occurrences. It MUST NOT be a global policy editor, broadcast console, or source of cross-domain authority. Its occurrence list MUST use server-side pagination of 15 rows and server-side search/status/domain/channel/date filters compatible with the existing `FilterToolbar`, `ActiveFilterChips`, and `SimplePagination` patterns. One row MUST represent one exact logical occurrence across its allowed channel and recipient attempts; grouping by event type alone or by a recipient/channel row is forbidden. The details view MUST paginate recipient attempts and expose only redacted audit/retry history. Rows and details MUST minimize protected data and recheck scope at every request.

The existing capability catalog is authoritative: `notify.read.own` is only own-inbox authority; `registrar.setup.manage`/`registrar.applications.view`, `guidance.exam.schedule`, and `guidance.results.prepare`/`guidance.results.release` may authorize only their stated office/resource. Proctor duty is only assigned-session authority. No current catalog entry authorizes cross-domain operations inspection or terminal-delivery retry; GF-20's unnamed “Operations capability” is unresolved. Until GF-04/GF-21 define that capability and grants/scope, the hub MUST NOT expose global aggregates or retry controls. It MUST NOT invent grants, rely on role strings, treat setup registration as authorization, or infer a Super Admin bypass.

#### Scenario: Staff opens a domain operations card
- **WHEN** a staff actor requests the hub or a domain card
- **THEN** each card is independently authorized by an existing cataloged capability and resource scope; unauthorized card data, counts, recipient identities, and existence are omitted or safely denied without leaking another office

#### Scenario: Operator searches and pages occurrences
- **WHEN** an authorized actor searches by visible text and applies status, secondary domain/channel/date filters
- **THEN** the server applies allowlisted filters before pagination, returns at most 15 logical occurrences, and preserves active filters in pagination links

#### Scenario: Multiple channels and recipients belong to one event
- **WHEN** one committed event occurrence has in-app/mail deliveries to multiple authorized recipients
- **THEN** the list shows one occurrence row with scoped channel/recipient summaries and the details page paginates individual attempts without exposing unauthorized recipients or protected payload

#### Scenario: No matching occurrence or operational query fails
- **WHEN** an authorized filter has no rows, or the operations query is unavailable
- **THEN** the UI distinguishes empty from unavailable/retry state and does not show a fabricated healthy/active provider status

#### Scenario: Actor lacks an applicable existing capability
- **WHEN** the actor has no applicable existing capability/resource scope, or requests cross-office rows
- **THEN** the system denies safely and returns no aggregate or protected existence information; it does not infer a grant from route access, a role label, or setup readiness

### Requirement: Stable logical occurrence and safe migration

Every notification effect MUST have an immutable logical occurrence identity derived from committed source event ID, event schema version, subject type/ID, and genuine aggregate/event revision. Event type alone MUST NOT identify or merge occurrences. Channel and recipient attempts MUST be children of the occurrence; delivery uniqueness MUST bind the occurrence, closed recipient type/ID, and channel, while template/version and rendered safe payload are immutable attributes captured on that delivery. Replays reuse the source occurrence; a new committed correction/release/schedule revision creates a distinct linked occurrence. Template changes MUST NOT silently resend prior occurrences.

Migration MUST preserve every existing delivery ID, recipient type/ID, status, payload, attempt count/history, read/surfaced/delivery timestamps, and provider reference. Rows with provable source metadata are backfilled from that exact metadata. A row without sufficient evidence receives a deterministic row-scoped `legacy_unresolved` occurrence identity and MUST NOT be coalesced or retried until duplicate risk is resolved. Migration is additive, idempotent/restartable, and preserves an old-row-to-occurrence mapping; it MUST NOT fabricate historical source/provider evidence.

#### Scenario: Replayed source event
- **WHEN** delivery intent creation is retried for the same committed source occurrence
- **THEN** the same occurrence and recipient/channel delivery attempts are reused without a duplicate notice or external attempt

#### Scenario: Same event type on distinct business transitions
- **WHEN** two distinct source events have the same event type and subject but different committed occurrence/revision IDs
- **THEN** they remain separate logical occurrence rows and do not suppress one another

#### Scenario: Legacy delivery lacks source identity
- **WHEN** migration encounters a delivery row without verifiable source occurrence metadata
- **THEN** it preserves the row under an isolated unresolved legacy occurrence and blocks retry/coalescing absent review evidence

### Requirement: Reasoned, scoped, idempotent terminal retry

No retry authority is implied by the operations hub. A retry command MUST remain unavailable until an approved current capability and scope are added to GF-04/GF-21; the implementation MUST NOT invent a permission grant. When authorized, retry MUST select one delivery under one occurrence, require expected version, idempotency key, and reason, re-evaluate current capability/resource scope and business validity, and write audit evidence atomically with the retry transition. It MUST preserve original recipient, channel, template/version, payload, delivery identity, attempt history, and provider references. Retry MUST NOT reset attempt count or create a replacement row.

Only a known terminal non-acceptance may use ordinary retry. Unknown/possibly accepted provider outcomes MUST be held for evidence review; any resend despite unresolved duplicate risk requires explicit duplicate-risk acknowledgement and a reasoned, separately authorized command. No retry-all endpoint/control is allowed. The action is unavailable for nonterminal/in-flight/delivered deliveries and for stale intents. Numeric limits and actor grants remain unconfigured until the provider/operations authority decisions close.

#### Scenario: Authorized known terminal failure retry
- **WHEN** a scoped authorized operator retries one terminal delivery known not to have been accepted, with a fresh version, reason, and idempotency key
- **THEN** exactly that existing delivery returns to processing with preserved content/recipient/channel and appended attempt/audit history

#### Scenario: Concurrent retry or idempotent replay
- **WHEN** two commands race on one terminal delivery or the same retry idempotency key is replayed
- **THEN** at most one new attempt is accepted and the loser receives the current typed state/conflict without resetting attempts or creating another delivery

#### Scenario: External result is unknown
- **WHEN** provider acceptance may have occurred but durable local success evidence is missing
- **THEN** automatic retry is blocked and the occurrence is shown as `Needs review`; a resend is possible only through an authorized reasoned duplicate-risk acknowledgement after review

#### Scenario: Retry exceeds current authority or resource scope
- **WHEN** the actor's capability is revoked, office/resource scope changes, or the source business intent is no longer valid before retry
- **THEN** execution is denied or marked `Cancelled/Superseded`; no transport attempt is made

#### Scenario: No retry-all behavior
- **WHEN** a user attempts to retry an occurrence with multiple failed recipient/channel deliveries
- **THEN** the command requires selection of one delivery and never retries all children implicitly

### Requirement: Truthful delivery operations status

User-facing operations status MUST distinguish `Queued`, `In progress`, `Retry scheduled`, `Available in app` (in-app), `Accepted by mail transport` (mail), `Needs review`, `Failed`, and `Cancelled/Superseded`; status MUST derive from durable delivery and source-lifecycle evidence. Mail transport acceptance MUST NOT be described as recipient receipt or human reading. Health MUST include evidence source and observation time and use `unknown` when evidence is missing or stale; it MUST NOT be hardcoded to `ACTIVE` or inferred from empty failure counts.

#### Scenario: Reminder's source becomes invalid
- **WHEN** a reminder's session is cancelled, rescheduled, started, or its assignment becomes inactive before send/retry
- **THEN** the delivery is suppressed or marked `Cancelled/Superseded` with a safe reason and audit, and no stale reminder is sent

#### Scenario: Result release is restricted or recalled
- **WHEN** a release notice is pending/retrying after the result is restricted, recalled, reversed, or superseded
- **THEN** the old intent is blocked or marked superseded and no notice falsely links to a currently unavailable result

#### Scenario: Provider health evidence is absent
- **WHEN** a provider/worker health probe is missing, stale, or has no verified observation
- **THEN** the operations UI reports `unknown` with missing/stale source metadata rather than `ACTIVE`/healthy

### Requirement: Meaningful forced session-start notice

On the first successful `StartExamSession` transition, the system MUST create one in-app notice for each currently assigned active proctor and institution-scoped authorized Test Administrator. The notice MUST provide a non-empty subject/body and a safe link to the session's monitoring page. Repeated calls against an already in-progress session MUST NOT create duplicate start notices. The notice MUST NOT be sent through email.

#### Scenario: Authorized Test Administrator force-starts a published session
- **WHEN** an authorized Test Administrator starts a published session before its scheduled start within the existing force-start rules
- **THEN** assigned active proctors and currently authorized Test Administrators receive an in-app notice stating that the session is in progress and attendance is open
- **AND** the notice links to that session's monitoring view

#### Scenario: Proctor starts an assigned session
- **WHEN** an assigned proctor successfully starts a published session
- **THEN** the assigned proctors and currently authorized Test Administrators receive the same in-app notice

#### Scenario: Session start is replayed after the transition
- **WHEN** `StartExamSession` is called again for a session already in progress
- **THEN** it creates no additional notification delivery

### Requirement: Exceptional exam changes notify affected applicants

In addition to the existing staff-start notice, an actual start before scheduled `starts_at` MUST create one in-app notice per current institution/cycle-matched assigned applicant identity. Normal on-time/late starts and attendance/submission updates MUST NOT create applicant start notices. Notices MUST contain readable session/timing context with full dates and a safe own-applicant Schedule link, never a staff monitoring URL. Existing publication/unpublication, cancellation and reassignment producers MUST remain the single notice owners for their transitions; changes to a published or running session's expected end MUST notify affected applicants without introducing routine attendance alerts or a new external channel.

#### Scenario: Early start is committed
- **GIVEN** a published session has current assigned applicants and an authorized actor
- **WHEN** the actor starts it before its scheduled start and the transaction commits
- **THEN** each scoped applicant identity has one in-app early-start notice, separate from existing staff notices, with actual start and expected end
- **AND** a repeat or failed/stale/rolled-back command creates no additional notice

#### Scenario: Session starts on schedule
- **WHEN** the assigned session starts on or after its scheduled start
- **THEN** existing staff start notices remain and no applicant start notice is created

#### Scenario: An early start is reverted
- **WHEN** an early start is successfully reverted manually or through the existing automatic recovery
- **THEN** affected applicants receive one independently deduplicated correction explaining return to the published appointment, while delivered historical notices remain unchanged
- **AND** undelivered early-start instructions cannot subsequently be delivered as current

#### Scenario: Delivery becomes stale
- **WHEN** an exceptional start/change notice is processed after its assignment ends or the session facts are superseded, reverted, completed or cancelled
- **THEN** the worker suppresses the stale instruction through the existing supersession lifecycle without rewriting delivered history

#### Scenario: Scope does not match
- **WHEN** an applicant is unassigned, inactive, or outside the session's institution or cycle
- **THEN** no exceptional-session notice targets that identity

### Requirement: Filtered Notification Lists Preserve the JSON Array Contract
After business-validity or ownership filtering, bell `notifications.recent` and the notification-center row list SHALL serialize as dense JSON arrays, including when leading or middle candidates are hidden. Filtering SHALL not change authorized row order, result limits or unread semantics. The shared bell SHALL not receive a keyed object that crashes applicant/staff interaction effects.

#### Scenario: Hidden candidates leave sparse internal keys
- **GIVEN** the own-recipient stream includes stale or otherwise invisible candidates before and between valid notices
- **WHEN** the server projects the bell or inbox rows
- **THEN** surviving rows SHALL be returned as a dense JSON array in the existing authorized order, not an object with numeric property names
- **AND** the existing bell and portal controls SHALL remain interactive without disabling notification effects or widening visibility
