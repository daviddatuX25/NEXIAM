## ADDED Requirements

### Requirement: Isolated execution ownership

Implementation SHALL begin only after execution authorization and accepted handoffs for shared scope, route, UI and notification files. This change MUST NOT modify concurrent owners' contracts or application files during planning. Case delivery SHALL consume the final governance-owned authorization rather than introduce a second policy engine.

#### Scenario: Active shared-file owner
- **WHEN** a task needs an actively owned case scope or route file without accepted handoff
- **THEN** that integration task remains blocked and no competing file or authorization implementation is created

### Requirement: Current-case participant privacy

All open/read/history/delta/send/read-marker/replay/list operations SHALL freshly enforce authenticated principal, institution, cycle, program, exact case relationship and applicable read/send capability using ordinary GF-21 domain authority. An actual legacy enrollment stamp on the exact attempt SHALL deny subsequent case reads, lists, sends, replays and notice delivery/projection for every case audience; stored threads, messages, receipts and audit history MUST remain intact. Admission-clearance confirmation and physical enrollment-sheet issue are not a legacy enrollment stamp and MUST NOT trigger this cutoff. Internal threads MUST NOT be exposed to applicants or unrelated staff. Preference-only outreach and arbitrary recipients MUST NOT be allowed. Closure SHALL deny new sends without itself denying otherwise-authorized history; revocation SHALL remain opaque.

#### Scenario: Forged or unrelated case
- **WHEN** an applicant or unrelated program actor requests another case or internal thread
- **THEN** the safe not-found-equivalent response contains no thread content, existence metadata or success receipt

#### Scenario: Revoked principal with preloaded state
- **WHEN** a principal's case/program/capability scope is revoked after page load
- **THEN** the next read, write or receipt replay is denied using fresh state

#### Scenario: Closed but readable
- **WHEN** a still-authorized participant opens a closed thread
- **THEN** history is readable with a read-only explanation and new messages are denied

#### Scenario: Actual legacy enrollment stamp denies access without deleting history

- **WHEN** an actual legacy enrollment stamp exists for the exact attempt
- **THEN** fresh case read/list/send/replay requests and subsequent case-notice access are denied
- **AND** stored roots, messages, receipts and audit evidence remain unchanged.

#### Scenario: Clearance confirmation and sheet issue are not enrollment

- **WHEN** an otherwise eligible case has admission clearance confirmed or an enrollment sheet issued but has no actual legacy enrollment stamp
- **THEN** those events alone do not revoke otherwise-current case read/send/list authorization
- **AND** a closed thread remains read-only while all other eligibility checks pass.

### Requirement: Atomic staff-initiated applicant conversation

Assigned PH SHALL be able to explicitly open an applicant-visible support thread with subject and first message only for an authorized current selection or targeted follow-up before an actual legacy enrollment stamp on that attempt. Admission-clearance confirmation and enrollment-sheet issue are not enrollment stamps and do not close this window. Opening SHALL atomically commit thread, first message, mandatory audit, payload-bound receipt and notification intents. Browser-selected participants/type/scope overrides MUST NOT be accepted. Guidance applicant initiation MUST NOT be newly granted by this change. Applicants SHALL reply to eligible existing threads but MUST NOT open arbitrary office or employee conversations.

#### Scenario: Authorized PH initiates
- **WHEN** assigned PH confirms applicant-visible subject and first message for a current case
- **THEN** exactly one support thread and first message commit and the applicant can view and reply through own scope

#### Scenario: Preference-only, outside-window, or actually legacy-enrolled applicant

- **WHEN** staff attempt applicant outreach without current selection/follow-up, outside the support window, or after an actual legacy enrollment stamp on the exact attempt
- **THEN** no thread/message/success audit/notice is committed.

#### Scenario: Clearance or sheet issue alone does not close support

- **WHEN** an otherwise eligible applicant has admission clearance confirmed or an enrollment sheet issued, but no actual legacy enrollment stamp
- **THEN** those events alone do not deny an otherwise-authorized support conversation.

#### Scenario: Retried opening
- **WHEN** the same authorized opening payload and operation identity are retried after a lost response
- **THEN** the original thread and first-message receipt return without duplication

### Requirement: Durable ordered message replay

Message writes SHALL use one ordinary Action, owner-approved attempt-before-thread lock order, monotonically allocated per-thread sequences and payload-bound idempotency. Message, audit, sequence counter, command receipt and notice intent SHALL commit together. Same-key same-payload replay SHALL freshly check readable participant scope and return the original receipt; changed payload SHALL conflict. New sends SHALL require send permission. Messages MUST NOT mutate consultation/selection/quota/release/enrollment state.

#### Scenario: Concurrent duplicate send
- **WHEN** two requests submit the same key and payload
- **THEN** one message/sequence/audit-success/notice occurrence is committed and both responses identify the same message

#### Scenario: Changed payload
- **WHEN** the same operation key is reused with different body or target
- **THEN** the operation conflicts without another message

#### Scenario: Closure after a committed send
- **WHEN** a readable participant retries an already-committed send after closure
- **THEN** the original receipt returns without appending while a new key is denied

#### Scenario: Audit failure
- **WHEN** mandatory audit persistence fails
- **THEN** message, counter, receipt and notice-intent writes roll back together

#### Scenario: Concurrent independent messages
- **WHEN** participants send different messages concurrently
- **THEN** committed sequence order is unique and delta traversal cannot skip a delayed commit

### Requirement: Bounded protected conversation queries

Conversation Queries SHALL return authorized plain-text projections only, bounded latest/older/after windows and paginated thread summaries according to design limits. Cursors SHALL be thread-local commit-ordered sequences; consumed cursor SHALL advance only through returned rows. Every protected response SHALL audit access before serialization, fail closed on required audit failure, and use private no-store caching. Querying MUST NOT mutate read state.

#### Scenario: Overflow delta
- **WHEN** more new messages exist than the response limit
- **THEN** the next ascending batch and continuation flag return and the consumer drains all batches without advancing to an unreturned latest hint

#### Scenario: Older history and summaries
- **WHEN** the selected thread or thread list exceeds one page
- **THEN** older rows remain reachable through bounded cursors/pagination without fetching every history

#### Scenario: Forged cursor or audit outage
- **WHEN** a cursor is invalid/out of range or protected access audit cannot commit
- **THEN** no protected message content is returned

### Requirement: Validated plain-text HTTP writes

Writes SHALL use FormRequests, session/CSRF protection, explicit abuse limits and authoritative JSON receipts/errors. Subject/body/key/cursor constraints SHALL match design.md. Unknown authority fields and attachments SHALL be rejected. Sender labels and text SHALL be safely escaped; bodies MUST NOT appear in logs or telemetry. Authentication expiry MUST NOT be presented as successful HTML content.

#### Scenario: Invalid or unsafe body
- **WHEN** a body is blank, over character/byte limit, or accompanied by unsupported attachment/recipient fields
- **THEN** validation denies the mutation with field errors and draft remains available

#### Scenario: HTML-looking message
- **WHEN** an authorized participant sends text containing HTML or script syntax
- **THEN** it displays as inert text and executes no markup

#### Scenario: Session expiry or throttling
- **WHEN** CSRF/session expires or an abuse limit is reached
- **THEN** client handles the explicit expiry or Retry-After response without claiming a sent message

### Requirement: Retry-safe shared composer

Staff/applicant conversation UI SHALL retain a captured body and operation UUID across uncertain retries, allow at most one unresolved send per thread, distinguish sending/committed/uncertain/validation/access-lost states and clear only the successfully acknowledged draft. Drafts/pending identities SHALL be memory-only and principal/case/thread-scoped. Client MUST NOT label optimistic content sent or reuse an operation identity with a changed body.

#### Scenario: Commit followed by lost response
- **WHEN** the server commits but the browser times out
- **THEN** draft/pending identity remain uncertain and Retry returns the original message displayed once

#### Scenario: Double click and draft change
- **WHEN** Send is activated twice or composition changes while the captured send is unresolved
- **THEN** no second submission or changed-payload retry is issued and matching receipt clears only its own draft

#### Scenario: Navigation or principal change
- **WHEN** navigation would lose an unresolved draft or the principal logs out/changes
- **THEN** navigation warns about loss without blocking logout/expiry and principal change clears all protected cached conversation/draft state

### Requirement: Selected visible conversation polling

Only the selected visible conversation SHALL poll the dedicated authorized Query with one in-flight request, a five-second post-completion success interval, bounded error backoff, foreground/reconnect catch-up and generation guards. Polling SHALL pause on hidden/unmounted/changed context. Stale state SHALL be labeled and forbidden state cleared. Automatic updates MUST NOT reload unrelated consultation model/decision evidence or write read markers implicitly.

#### Scenario: Retry-After exceeds local cap
- **WHEN** a transient polling response includes a valid Retry-After value more than 60 seconds in the future
- **THEN** the next automatic retry waits at least until that not-before time and is not shortened to the 60-second local backoff cap

#### Scenario: Invalid or expired Retry-After
- **WHEN** a transient polling response includes an invalid or past Retry-After value
- **THEN** the next automatic retry uses the local 10/20/40/60-second exponential backoff sequence

#### Scenario: Context changes during retry wait
- **WHEN** visibility, conversation scope, or mounted context changes while a retry wait is pending
- **THEN** the pending wait is cancelled and no retry runs for the prior context

#### Scenario: Late response after context switch
- **WHEN** a request for case A finishes after navigation to case B
- **THEN** its data is discarded and never appears in case B

#### Scenario: Offline recovery
- **WHEN** the browser loses connectivity and later reconnects
- **THEN** history remains marked stale, retries do not overlap, and authorized catch-up merges every missed batch once

#### Scenario: Background or scope loss
- **WHEN** the panel is hidden or its next response denies access
- **THEN** hidden polling pauses; denial clears protected state and stops further polling

### Requirement: Observed monotonic read state

Read acknowledgments SHALL use a signed short-lived token bound to principal/session/thread and highest returned sequence, freshly authorize the Action and monotonically advance only to the acknowledged observed boundary. The client SHALL acknowledge only an active foreground view whose loaded newest boundary is visible. Notification read state and message read-through state SHALL remain independent.

#### Scenario: New message during acknowledgment
- **WHEN** sequence 10 was observed and sequence 11 commits before the read request
- **THEN** acknowledgment of 10 leaves 11 unread

#### Scenario: Stale or forged acknowledgment
- **WHEN** a lower watermark, expired token, other-session token or unobserved future sequence is submitted
- **THEN** lower valid acknowledgment cannot regress state and invalid acknowledgment cannot advance it

#### Scenario: History browsing and own messages
- **WHEN** the viewer browses older history while new replies arrive
- **THEN** unseen new replies remain unread, own messages are excluded from unread count, and polling/bell opening alone does not mark replies read

### Requirement: Durable private recipient notices

Messages SHALL create deterministic message-occurrence in-app delivery intents through the existing notification core inside the domain transaction and enqueue delivery after commit. Recipients SHALL be fresh server-derived eligible participants excluding sender, with stable ApplicantIdentity for applicant notices. Notices MUST NOT contain raw body, user subject, protected case details or broad recipient lists. Recipient authorization SHALL be rechecked before delivery and before notice projection/count/deep-link access.

#### Scenario: Internal and support recipients
- **WHEN** an internal message or applicant-support message commits
- **THEN** only the corresponding currently authorized participant set receives an in-app notice and applicant receives no internal notice

#### Scenario: Replay rollback or queue outage
- **WHEN** a message is replayed, rolled back, or committed while queue processing is unavailable
- **THEN** replay adds no notice; rollback leaves none; queue outage preserves recoverable pending intent without claiming delivery or losing committed message

#### Scenario: Revocation before delivery or bell access
- **WHEN** recipient access is revoked after message commit
- **THEN** unauthorized delivery and notice projection/count/action access are suppressed without deleting message evidence

### Requirement: Preserved accessible conversation surfaces

The shared component SHALL preserve staff consultation tabs/dock/decision behavior and applicant shell/access-history shape, visibly separate internal and applicant-visible communication, provide multiline keyboard-accessible composer and explicit loading/empty/read-only/error/stale states. New messages MUST NOT force scroll while history is being read; older history prepend SHALL preserve anchor and new-message indicator SHALL provide an explicit jump action.

#### Scenario: History reading and arrivals
- **WHEN** messages arrive while the viewer is scrolled away from bottom
- **THEN** position remains stable and a labeled new-message control appears

#### Scenario: Mobile and keyboard
- **WHEN** conversation is used at 320/390px or keyboard-only with reduced motion
- **THEN** composer/history/actions remain usable without page overflow, focus loss or intrusive announcements

#### Scenario: Applicant closed or empty view
- **WHEN** no eligible thread exists or a readable thread is closed
- **THEN** applicant sees truthful empty/read-only copy with no arbitrary start-inquiry or send affordance

### Requirement: Safe existing-data migration

Sequence/read migration SHALL preserve stored messages/authorship/IDs/receipts, backfill deterministic historical sequence, set thread counters, constrain uniqueness and migrate every writer/consumer before resumed traffic. Timestamp-only historical read state SHALL NOT be converted into fabricated exact observations. Owner-approved maintenance and backup/reversal procedure SHALL be recorded.

#### Scenario: Nonempty migration
- **WHEN** migration runs against existing threads with equal timestamps and read rows
- **THEN** stable `(created_at,id)` ordering, correct counters, unique sequences and conservative zero read watermark result without body/receipt loss

#### Scenario: Writer cutover
- **WHEN** service traffic resumes
- **THEN** all writers allocate sequences under the common protocol and no legacy timestamp-only reader/writer remains

### Requirement: Evidence-backed implementation handoff

Completed implementation SHALL include focused deterministic behavior/privacy tests, PostgreSQL concurrent-send proof, authenticated two-principal browser scenarios, measured polling/catch-up behavior, and non-destructive labeled synthetic demo data. HANDOFF SHALL record verified credentials, Compose reproduce commands, starting states and URLs; source presence, mocks or planning validation MUST NOT be called runtime proof.

#### Scenario: Planning deliverable
- **WHEN** only this planning package is delivered
- **THEN** implementation work remains incomplete, and no runtime, credential, or feature-completion claim is made merely because documentation tasks or OpenSpec validation passed

#### Scenario: Feature completion
- **WHEN** implementation is claimed complete
- **THEN** every mapped acceptance scenario and shared-owner integration gate has recorded evidence or the feature remains explicitly incomplete


### Requirement: Independently authorized applicant Messages collections

The existing applicant admission-support entry SHALL render a minimal Messages shell whose Offices and Program support groups are independently queried and authorized by their owning domains. The shell MUST NOT require case participation merely to render or reveal the Office group, and Office authorization MUST NOT reveal any case summary or payload. Case summaries and selected-root resolution SHALL apply the existing case authorization and applicant capability freshly for each exact root; an actual legacy stamp on the exact attempt withholds the root from lists/details while stored history is preserved. Admission-clearance confirmation and enrollment-sheet issue are not legacy stamps and do not cut off the root. Each domain SHALL keep its own bounded pagination, search semantics, resolver, IDs, cursor/token namespace, failure states, and client state. The selected transcript is fetched lazily only after its exact root is authorized. Privacy/access history SHALL remain a separate, read-only destination at `/applicant/access-history`, using only the existing bounded access-history projection, and MUST NOT claim a complete audit ledger. Office Actions, storage, routes, tokens and current synthetic-only authorization remain under the office OpenSpec and MUST NOT be changed by this requirement.

#### Scenario: Office-only applicant does not receive case metadata

- **WHEN** an authenticated applicant has a valid office inquiry feature session but no current case participation
- **THEN** the Messages shell and Office group may render through the existing office authorization
- **AND** no case subject, count, activity, cursor, link, unread state, or transcript is serialized.

#### Scenario: Case-only applicant does not receive office metadata

- **WHEN** an authenticated applicant has case support access but no eligible Office inquiry feature access
- **THEN** Program support may render through current case authorization
- **AND** no office destination, count, subject, activity, inquiry ID, cursor, or message is serialized.

#### Scenario: Collections keep independent identity and cursor contracts

- **WHEN** case and office roots have equal numeric IDs or a continuation token is submitted to the other group
- **THEN** the client/server preserve domain-qualified identity and reject the foreign token without exposing or opening the other root.

#### Scenario: Case historical eligibility remains unchanged

- **WHEN** the collection encounters an actual legacy enrollment stamp on the exact attempt, or any root outside the existing relationship/capability scope
- **THEN** it denies or omits that root without exposing subject/count/activity/cursor or inferring archive entitlement
- **AND** stored messages and access/audit history remain intact; clearance confirmation or sheet issue alone is not a denial.

### Requirement: Operational program Applicant conversations

The operational page for a selected program MAY list bounded applicant-support summaries only when the current staff actor is freshly authorized for the exact institution, program, cycle, attempt, and case root under the existing GF-21 case authority. Each summary link SHALL resolve the same existing attempt/thread with explicit selected program/cycle context; it MUST NOT create a new root, choose a first-permitted-program fallback, expose internal content to applicants, or include governance Discussions. Exact program ownership and selected-root resolution are server-derived; role/title alone is insufficient.

#### Scenario: Authorized program actor opens same case thread

- **WHEN** a currently authorized actor opens an Applicant conversations row from the operational program page
- **THEN** the destination is the existing applicant record and exact thread in that same selected program/cycle context.

#### Scenario: Unrelated program or stale scope is opaque

- **WHEN** an actor requests a row or selected-thread link after program/cycle/capability scope is absent or revoked
- **THEN** no row or case metadata is returned and the selected-root request receives the existing safe denial behavior.

#### Scenario: Governance discussions stay separate

- **WHEN** the operational program page renders Applicant conversations
- **THEN** it contains only authorized applicant-support case roots and never projects Program Hub governance discussions.

### Requirement: Atomic internal case-thread opening

An authorized staff request to start a new internal case conversation SHALL submit subject, the real first message body, and one UUID operation key through the existing `program-head.threads.open` route and `SendAdmissionSupportMessage::openInternalThread(AdmissionAttempt $attempt, int $programId, string $subject, string $body, User $creator, string $uuid)` method. The method SHALL atomically create the `internal_ph_guidance` root and append its first actual message, audit, single payload-bound receipt and approved notice intent under the common attempt-before-thread lock order. It MUST NOT call `SendAdmissionSupportMessage::handle()` as a nested command, create a second receipt namespace, or create an empty root on subject-only input. The subject-only `RecordThreadService::openInternalThread` and unused `RecordThreadService::openApplicantThread` helpers SHALL be removed after caller inventory confirms no remaining production callers; test-only `openApplicantThread` fixtures SHALL migrate to `OpenApplicantSupportConversation` with an authorized program-side actor, not a fake Guidance grant. Existing empty internal roots remain preserved history. Internal message visibility remains staff-only under current program/cycle/capability scope and actual-stamp exclusion.

#### Scenario: Staff opens an internal conversation with the first body

- **WHEN** an authorized staff member submits subject, a real first body and a UUID for the exact attempt/program
- **THEN** exactly one internal root, first message at sequence 1, audit, receipt and approved notice intent commit atomically
- **AND** the route returns that operation's receipt without a second message command.

#### Scenario: Exact internal opening retry is idempotent

- **WHEN** the same authorized internal-opening payload and UUID are retried
- **THEN** the original root and first-message receipt return without duplicate root/message/sequence/audit/notice
- **AND** fresh scope and actual-stamp eligibility are checked before replay.

#### Scenario: Changed payload, stamp, or failure cannot leave an empty root

- **WHEN** the opening UUID is reused with a changed payload, the attempt has an actual legacy enrollment stamp, or root/message/audit persistence fails
- **THEN** the request conflicts or denies without returning protected content
- **AND** no new empty root, partial message, counter, receipt, or notice remains.

#### Scenario: Practice exchange preparation defers the root

- **WHEN** a practice exchange is prepared before any staff message is composed
- **THEN** no new case thread, message, receipt, or notice is created; the first actual staff body uses the same atomic internal opener.

### Requirement: Conversation context and safe pending retry

Every mounted case or Office conversation client SHALL receive nonempty server-derived `principal_key` and `attempt_key` values in summaries/page props and selected snapshots. The principal key MUST be an opaque, purpose-bound authenticated-principal/session-generation presentation context (or a stronger equivalent) and MUST NOT expose raw session IDs or credentials. It grants no authorization and MUST NOT substitute for fresh server checks. The attempt key SHALL encode the domain namespace (`case` or `office`), institution, exact attempt, cycle, and exact program or office, using decimal-string IDs. Client memory identity SHALL include principal key, attempt key, and root ID so same-numbered roots or same-user session changes cannot inherit pending text. Context is never persisted in local/session storage.

#### Scenario: Same numeric roots remain isolated

- **WHEN** a mounted conversation context changes between case and Office domains or between exact attempts while root IDs are numerically equal
- **THEN** drafts, pending body/key, messages and late responses from the prior context are cleared or fenced and never appear in the new context.

#### Scenario: Same user receives a new authentication generation

- **WHEN** the same user authenticates into a new session generation and loads a conversation
- **THEN** the new principal key partitions its in-memory conversation state from the prior session without exposing a raw session identifier.

#### Scenario: Lost-response retry remains available while closed-readable

- **WHEN** a captured send body/UUID has an uncertain response and the fresh snapshot is closed but still readable
- **THEN** the UI permits only retry of that exact captured operation while `can_read` remains true
- **AND** it offers no new composition/send action unless fresh `can_send` is true.

#### Scenario: Auth expiry or access loss clears pending content

- **WHEN** a conversation request returns 401/419 or opaque 403/404
- **THEN** protected transcript, drafts and retry identity are cleared and cannot cross to another principal/context.

#### Scenario: Navigation warns before losing local composition

- **WHEN** ordinary in-app or browser navigation would discard unsent composition or an unresolved captured operation
- **THEN** cancellable navigation warning is shown without persistence or automatic send
- **AND** logout, authentication expiry and access revocation are never blocked.

### Requirement: Minimal authorized staff applicant identity

Staff-only case summary and selected-root projections MAY include exactly `applicant.display_name` and `applicant.reference_code` from the exact authorized `AdmissionAttempt` and its `ApplicantIdentity`, only after fresh root authorization and mandatory protected-access audit. Applicant-own rows MUST NOT receive this staff summary DTO unless required for their own representation. Office may project the same two values only after its own exact inquiry `canRead` and synthetic-only checks. The DTO MUST NOT include DOB, email/contact, access key, scores/results, other program choices, recipient lists or search-by-name/reference capability. Search remains bounded, literal and subject-only; display strings are escaped as plain text.

#### Scenario: Authorized staff sees only minimal applicant identity

- **WHEN** authorized staff loads a case conversation summary or selected detail after passing all exact-root gates
- **THEN** the projection may include only that exact applicant's display name and reference code
- **AND** denied, stamped, unaudited, applicant-facing or unrelated rows expose no staff identity fields.

#### Scenario: Search and identity fields do not expose extra records

- **WHEN** an actor searches the Messages collection
- **THEN** only bounded subject text is searched and no applicant name/reference, contact, or message-body search is available.
