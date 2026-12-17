## ADDED Requirements

### Requirement: GF-GOV-DISC-01 — Governance Discussion Context and Case-Thread Separation

Governance discussions MUST be persisted independently from applicant case threads and appear in canonical Decision Support at `/setup/decision-support` under the `Discussion` tab, using the selected authorized program/year context. Every governance discussion MUST have a required institution, program, academic cycle, topic (`benchmark`, `quota`, or `advising`), subject, creator, creation time, and lifecycle state. A governance discussion MUST NOT have an applicant attempt as its identity, and an applicant `RecordThread` MUST remain bound to its required admission attempt. Implementations MUST NOT use a fake applicant or nullable applicant binding to combine these two privacy domains.

A discussion's institution MUST match its program, and its program and cycle MUST be valid for the discussion's scope. A discussion may reference a benchmark revision or quota change receipt only when that referenced object belongs to the same institution/program/cycle and is valid for that discussion topic. Client-submitted actor, role, participant, institution, program, cycle, topic, revision, or receipt fields MUST NOT override server-resolved identity or scope. A route-selected program/cycle and a referenced thread/receipt MUST be checked together on every operation; inconsistent or cross-context identifiers MUST be denied without exposing the referenced record.

Governance discussion content MUST NOT be populated by copying applicant case content, applicant identifiers, or clinical/counseling notes. The composer and message projection MUST identify the governance surface as having no applicant details. Free text cannot be guaranteed PII-free, so the system MUST NOT claim perfect free-text PII detection; it MUST prevent structured applicant/case data from being implicitly serialized or copied into governance discussions.

#### Scenario: Create a governance discussion in a valid program cycle
- **WHEN** an authorized staff actor opens a discussion for a valid institution/program/cycle and one supported topic
- **THEN** the system MUST persist a governance discussion with all required scope fields and no applicant-attempt binding
- **AND** any optional revision or quota-receipt reference MUST be validated against that same scope and topic.

#### Scenario: Reject forged or cross-context identifiers
- **WHEN** a request supplies a mismatched route program, cycle, institution, thread, revision, or quota receipt, or attempts to substitute a client-selected actor or participant
- **THEN** the system MUST deny the operation before reading or mutating the referenced object
- **AND** the response MUST NOT disclose data from the other context.

#### Scenario: Keep applicant and governance persistence disjoint
- **WHEN** a request attempts to create a governance discussion without its required governance context or by attaching a fake applicant attempt
- **THEN** the system MUST reject it
- **AND** an existing applicant `RecordThread` MUST continue to require its actual admission attempt.

#### Scenario: No business action from discussion text
- **WHEN** a message says that a quota, benchmark, advising note, applicant selection, follow-up, release, or enrollment is approved
- **THEN** the system MUST only append the message if authorized
- **AND** MUST NOT change quota capacity, benchmark publication/activation, note publication, applicant decision/pool/selection, follow-up resolution, release, or enrollment as a consequence of the message.

### Requirement: GF-GOV-DISC-02 — Current Read and Send Authorization

Every governance discussion read, list projection, message-page query, send, state change, and read-marker operation MUST authorize against the actor's current authenticated staff profile, active institution, current capabilities, and current explicit program/dean assignments. Authorization MUST be re-evaluated from current server state on every request, including direct Action invocation and idempotency replay; a previously loaded actor or previously valid participant relationship MUST NOT preserve revoked access. UI hiding MUST NOT be treated as authorization.

A currently authorized reader MAY read an open, read-only, or closed discussion and its permitted history; `canSend` MUST additionally require that the discussion is open and the actor currently has the applicable topic-specific send authority. A read-only or closed discussion MUST reject sends, reopen/close changes not otherwise granted, and other content mutation. Reassignment, department deactivation, institution mismatch, capability revocation, or loss of qualifying relationship MUST remove future access immediately without rewriting historical attribution. Academic-cycle closure/inactivation alone MUST NOT revoke an otherwise currently authorized reader's access to a closed discussion's archived history. Archived reads remain subject to current capabilities and explicit relationships, institution/program consistency, and a valid historical cycle association; invalid, mismatched, or otherwise unauthorized resources remain denied. Archived contexts MUST NOT permit writes. Future-cycle advising-note copies remain separate, explicitly authorized new drafts requiring fresh review and publication.

Program Head participation MUST be limited to explicitly assigned programs. College Dean participation MUST be limited to programs in the active, institution-matching department currently owned through an explicit dean assignment; department membership alone MUST NOT confer dean access. Guidance participation MUST follow its current institution/cycle/topic capabilities. Participants MUST be resolved by the server from these current authorities; there MUST NOT be a generic participant picker, direct-message facility, or general inbox.

For the existing applicant consultation surface, the named `admission-support.show` route and current layout MUST be retained. Before serializing any Inertia or JSON response, applicant-bound support, follow-ups, consultation notes/history, model outputs, and internal `RecordThread` messages MUST be filtered using the actor's current qualifying case relationship and program scope. Program Head Tier A relationships MUST receive only the specifically permitted Tier A projection; Tier B protected-record data MUST be returned only under the applicable current Tier B relationship. A relationship to one program MUST NOT reveal another program's internal thread or other protected case data. Applicant/case thread reads and writes MUST also verify route program-to-attempt consistency and the applicable current case relationship; browser-provided program IDs MUST NOT widen it. Required protected-open audit MUST succeed before protected content is disclosed; if audit recording fails, the read MUST fail closed.

An explicit Registrar grant MAY authorize only quota-topic discussion access and the corresponding scoped quota read/history for the granted institution/cycle/program. That grant MUST NOT authorize benchmark or advising discussions, applicant-private threads, private model/advising data, benchmark or model editing/preview/publication/activation, or quota mutation. Registrar quota mutation MUST remain denied unless a distinct, separately authorized business capability is present; the quota-discussion grant itself MUST never imply it.

#### Scenario: Preserve history but reject sending to a closed discussion
- **WHEN** an actor currently has read authority for a closed or read-only discussion but not a separate state-changing grant
- **THEN** the actor MUST be able to read the authorized paginated history
- **AND** MUST NOT be able to send, reopen, close, or otherwise mutate the discussion.

#### Scenario: Revoke access after assignment or capability changes
- **WHEN** an actor loses an explicit program assignment, current dean ownership, active institution relationship, or applicable capability after loading a discussion
- **THEN** the actor's next read, send, read-marker, state-change, or replay request MUST be denied using current state
- **AND** the denial MUST NOT erase existing messages or their authorship.

#### Scenario: Department member is not the current Dean
- **WHEN** a staff member belongs to a department but is not its current explicit dean owner
- **THEN** department membership alone MUST NOT grant that member access to discussions for the department's programs.

#### Scenario: Isolate two programs on the shared consultation route
- **WHEN** a Program Head has a qualifying relationship to an applicant for Program A but not Program B
- **THEN** the existing consultation page and its JSON projections MUST include only the data and internal threads authorized for Program A
- **AND** MUST omit Program B's thread and all other unauthorized protected data before serialization.

#### Scenario: Fail closed when protected-open audit cannot be recorded
- **WHEN** a protected applicant record requires an audit event and recording that event fails
- **THEN** the request MUST fail without returning protected content in Inertia props, JSON, or another response channel.

#### Scenario: Registrar has only an explicit scoped quota grant
- **WHEN** a Registrar has an explicit institution/cycle/program quota read-and-discuss grant
- **THEN** the Registrar MAY read that quota's permitted history and participate in its quota discussion while currently authorized
- **AND** MUST be denied benchmark/advising discussion, model, and applicant-private case data
- **AND** MUST be denied quota mutation through that grant.

### Requirement: GF-GOV-DISC-03 — Bounded Message, Audit, and Read-State Lifecycle

Governance messages MUST be append-only, actor-attributed, timestamped, escaped as untrusted text at every rendering boundary, and paginated using a stable ordering with a deterministic tie-breaker. The system MUST NOT provide message editing or deletion; corrections MUST be new messages. A page MUST NOT load an unbounded discussion history. Read markers MUST be actor-owned, scoped to one discussion, and updated only after current `canRead` authorization succeeds; marking read MUST NOT grant access to messages or participants.

Opening a discussion, appending a message, changing discussion state, and changing a read marker MUST use the applicable typed command/query boundary, current authorization, and mandatory audit behavior. Message append, required audit, and stable idempotency receipt MUST commit atomically. If required audit persistence fails, the message or state change MUST NOT commit. A message command's stable idempotency key MUST be bound to actor, command, discussion, and canonical payload. Replaying the same authorized command MUST return its original receipt without duplicating a message or audit event; reuse with changed payload MUST conflict. Current authorization MUST be checked before disclosing any replay receipt or message content.

Discussion endpoints MUST NOT send applicant details to messages or business state, and MUST NOT enact quota, benchmark, advising-note, admission, selection, release, or enrollment transitions. Any notification is optional and MUST reuse the existing notification domain contract, occur only after the transaction commits, and describe only the committed event; this requirement does not create a general messaging or notification service.

#### Scenario: Append safely and page history
- **WHEN** an authorized actor sends a valid message to an open discussion
- **THEN** the system MUST append an attributed immutable message and required audit/receipt atomically
- **AND** MUST return only a bounded stable page of messages with escaped text at rendering time.

#### Scenario: Reject duplicate or payload-changed retries
- **WHEN** an authorized actor repeats the same message command and idempotency key with the same canonical payload
- **THEN** the system MUST return the original receipt without appending a duplicate
- **WHEN** that key is reused with a different payload or discussion context
- **THEN** the system MUST return a conflict without changing history.

#### Scenario: Audit failure prevents append
- **WHEN** mandatory audit persistence fails while appending a message or changing discussion state
- **THEN** the entire operation MUST fail without a committed message/state transition or success receipt.

#### Scenario: Read markers do not grant participation
- **WHEN** an actor marks a discussion read
- **THEN** the system MUST update only that actor's marker after `canRead` succeeds
- **AND** MUST NOT add the actor as a participant or grant read/send authority.

### Requirement: GF-GOV-QUOTA-01 — Versioned Quota Changes and Reservation Concurrency

Quota capacity MUST remain a separate business command through the existing `UpsertProgramQuota` domain path (or its direct successor), never a side effect of a discussion, benchmark edit, preview, message, or note. Every quota create or edit MUST require current quota-write capability and scope, a valid institution/program/cycle combination, a mandatory non-empty reason, an expected quota version, and a stable idempotency key bound to actor, command, quota identity, expected version, and canonical payload. Fresh authorization and scope checks MUST occur before first execution and before replay disclosure. A stale expected version MUST conflict without overwriting the current capacity or its history. A same-key changed-payload request MUST conflict; an authorized identical replay MUST return the original receipt without creating another change record or notice.

Each accepted quota change MUST atomically persist the exact old and new slot counts, incremented version, actor, reason, timestamp, and stable command receipt. Initial creation MUST have an explicit absent/current-version contract and MUST be serialized so concurrent creators cannot create duplicate quota roots or lose a creation receipt. The change record MUST remain historically exact after later edits. Discussion and history reads MUST project those persisted receipts without granting quota write authority.

Quota creation and edits MUST serialize against reservation/selection operations that consume the same program/cycle capacity, without imposing an unsupported global lock order. Existing code does not establish one common order: `system/app/Admission/Actions/SelectApplicantProgram.php` locks the `AdmissionAttempt` root, then existing `ProgramQuota` rows via `QuotaReservation::lockQuotaRows()` in ascending program-ID order, checks capacity via `QuotaReservation::assertCapacityFor()`, then locks the standing selection via `SelectionGuard::lockStandingSelection()`; `system/app/Admission/Actions/SetGuidanceProgramPool.php` likewise locks quota rows before a standing selection. In contrast, `system/app/Admission/Actions/TransferApplicantProgramSelection.php` and `system/app/Admission/Actions/DeclineApplicantProgramSelection.php` lock a standing selection before quota rows. `system/app/Admission/Actions/ResolveProgramFollowUp.php` locks the attempt and follow-up roots and has paths that acquire quota and selection locks in differing sequences. `SelectionGuard` documents the attempt-root-first convention, while `QuotaReservation` locks only existing quota rows, sorted by program ID; capacity checks fail closed when the quota row is absent. These paths do not establish a safe quota-writer order or absent-root serialization (`system/app/Setup/Actions/UpsertProgramQuota.php` currently uses `firstOrNew` without a root lock). Before quota concurrency acceptance, implementation MUST inventory all participating writers, document and establish one compatible common protocol—including safe serialization of an absent quota root—and align quota writes and participating reservation/selection paths with it without lock inversion. It MUST NOT assume that adding cycle/program locks or globally rewriting existing lock acquisition is safe. If that compatible protocol and absent-root mechanism cannot be established, quota create/edit concurrency acceptance MUST remain blocked.

Reducing capacity below already committed reservations MUST preserve every commitment and MUST expose an explicit over-capacity state/count. The system MUST NOT evict, reject, transfer, release, or silently decommit an applicant to satisfy a lower capacity. Capacity and commitments MUST remain distinct values. Any approved post-commit Program Head notice MUST use the existing notification contract after the quota transaction commits; notification failure MUST NOT falsify the quota receipt or roll back an already committed quota change.

Registrar quota read/history/discussion authority MUST NOT satisfy the quota-write capability. A distinct quota-write capability, when present, MUST be evaluated independently with current scope; a role label or the existence of a Registrar discussion grant MUST NOT be a write decision.

#### Scenario: Stale quota edit conflicts and retains exact history
- **WHEN** two authorized editors submit changes from the same expected quota version and the first commits
- **THEN** the second MUST conflict without changing capacity
- **AND** the first receipt MUST retain its exact old/new slots, actor, reason, version, and time.

#### Scenario: Concurrent first creation produces one quota root
- **WHEN** multiple authorized requests concurrently create the quota for the same program and cycle after a compatible common reservation/selection lock protocol and absent-root serialization mechanism have been established
- **THEN** that documented protocol MUST serialize the absent-root case
- **AND** exactly one logical quota root and a valid attributable receipt per accepted command MUST result without lost updates.

#### Scenario: Reservation and capacity update contend
- **WHEN** a quota edit/create races with a reservation or selection that consumes that same program/cycle capacity after implementation establishes and documents a compatible common lock protocol
- **THEN** all participating writers MUST use that documented protocol and serialize their capacity checks and writes
- **AND** the final result MUST be equivalent to a serial execution: a new reservation MUST be accepted only when the then-current quota has capacity for it, and a race MUST NOT create additional over-capacity commitments. An authorized capacity reduction MAY leave the quota over capacity by preserving commitments that existed before the reduction; that existing over-capacity does not permit further reservations while commitments meet or exceed current capacity.

#### Scenario: Capacity reduction preserves commitments
- **WHEN** a valid quota change reduces slots below existing commitments
- **THEN** all existing commitments MUST remain unchanged
- **AND** the quota projection MUST show the resulting over-capacity amount
- **AND** no applicant status, selection, reservation, transfer, or release may be changed implicitly.

#### Scenario: Registrar discussion grant cannot mutate capacity
- **WHEN** a Registrar submits a quota write using only the explicit quota read/history/discussion grant
- **THEN** the command MUST be denied without changing the quota, version, receipt history, or notification state.

#### Scenario: Same-key retry is payload-bound and reauthorized
- **WHEN** the same still-authorized actor retries an identical quota command with its stable key
- **THEN** the original receipt MUST be returned without a duplicate change or notice
- **WHEN** access has been revoked or the key is reused with a different payload
- **THEN** the request MUST be denied or conflicted without disclosing a receipt or changing quota state.

### Requirement: GF-GOV-DISC-04 — Registrar Quota-Only Participation

A Registrar MAY participate in quota discussion only through an explicit grant scoped to institution, academic cycle, and program. That grant MUST enable only the corresponding quota read, quota change-history read, and quota discussion read/send functions, subject to current authorization and discussion lifecycle. It MUST NOT be inferred from Registrar role membership or broad Setup access.

The Registrar quota projection MUST contain only quota capacity, commitments/over-capacity state, and authorized quota-change history needed for that scope. It MUST exclude benchmark content or provenance, model previews/results, advising notes or discussions, applicant identifiers, case threads, and unrelated program/cycle data. No Registrar quota-write control or write endpoint may become authorized from the quota discussion grant. Explicit quota mutation authority, if independently granted by policy, remains a separate decision and cannot be inferred here.

#### Scenario: Explicit grant limits Registrar to quota data
- **WHEN** a Registrar requests an explicitly granted program/cycle quota context
- **THEN** the projection MUST return only authorized quota facts and quota history
- **AND** MUST omit benchmark, model, advising, applicant, and case-thread data.

#### Scenario: Unscoped Registrar request is denied
- **WHEN** a Registrar requests quota information for an institution, cycle, or program outside the explicit grant
- **THEN** the system MUST deny the request without leaking whether the out-of-scope quota or discussion exists.

#### Scenario: No implied mutation authority
- **WHEN** a Registrar has quota discussion access but submits a quota edit directly to an Action or HTTP endpoint
- **THEN** current independent quota-write authorization MUST deny the request
- **AND** discussion participation MUST remain unchanged.

### Requirement: GF-GOV-DISC-05 — Behavioral Authorization and Concurrency Proof

The discussion and quota implementation MUST have behavioral tests for HTTP/Inertia and JSON projections, direct Action invocation, current-scope revocation, idempotent replay, audit failure, and concurrency boundaries. Tests MUST exercise the actual role/capability/assignment and resource scopes; mocked UI visibility or happy-path-only command tests are insufficient. Applicant-protected projections MUST be asserted before serialization for Tier A/Tier B relationships and across at least two programs. Quota concurrency tests MUST cover first-create serialization, stale edits, edit-versus-reservation/selection, and over-capacity reduction without applicant mutation.

#### Scenario: Verify authorization and projections end to end
- **WHEN** the behavioral suite exercises authorized, unauthorized, revoked, cross-program, and forged-context requests through HTTP/Inertia, JSON, and direct Actions
- **THEN** it MUST prove that only current authorized data is returned or mutated
- **AND** MUST prove audit failure, closed-history, and replay boundaries.

#### Scenario: Verify quota concurrency and consumer behavior
- **WHEN** the behavioral suite races quota creation/edit with reservation or selection and applies a capacity reduction below commitments
- **THEN** it MUST prove a serially valid outcome, exact versioned receipts, preserved commitments, and visible over-capacity
- **AND** MUST prove that discussions, Registrar grants, messages, notes, and previews cause no quota or applicant business mutation.

### Requirement: GF-GOV-DISC-06 — Scoped Unread Thread Cues and Standard Conversation View

The workspace Discussion tab MUST show a fresh per-user count of unread readable threads within the selected institution/program/year and permitted topics. It MUST use existing actor-owned thread read state, extended only where empty-thread acknowledgements require it, rather than a parallel inbox or permission store. A thread created by another actor and not yet acknowledged MAY count as new even before replies; unseen messages from other actors MUST count that thread once. Self-authored activity, unreadable scopes and inaccessible topics MUST NOT inflate the cue. Opening the tab or seeing a notification MUST NOT mark every thread read. Reading a selected conversation MUST acknowledge only the visible thread/message boundary after current authorization, preserving messages arriving later as unread. Existing notification delivery/read authority remains independent and post-commit.

#### Scenario: New thread and several replies count one unread conversation
- **GIVEN** another authorized actor creates a readable thread and posts several messages not yet read by the current actor
- **WHEN** the selected-scope badge is projected
- **THEN** it reports one unread thread, not a message or notification total
- **AND** the unread filter opens that same accessible conversation

#### Scenario: Empty new thread can be acknowledged
- **GIVEN** another actor creates a readable thread with no messages and the current actor has no read marker
- **WHEN** the actor opens and acknowledges that conversation
- **THEN** actor-owned read state records the seen thread without inventing a message ID
- **AND** later messages from others make it unread again

#### Scenario: Read does not hide concurrent new messages
- **GIVEN** staff viewed through message M while M+1 arrives
- **WHEN** the read command acknowledges the displayed boundary
- **THEN** M+1 remains unread and the tab cue refreshes from the authoritative cursor
- **AND** duplicate read commands are idempotent and cannot affect another actor's cursor

#### Scenario: Self activity and revoked scopes do not leak badge data
- **WHEN** staff sends its own message, changes selected program/year, or loses read authority
- **THEN** own activity does not manufacture a new-thread cue and counts are recomputed only for currently readable scope
- **AND** inaccessible counts, subjects, senders and old-scope late responses are not shown

#### Scenario: Conversation is local workspace content, not a second inbox
- **GIVEN** the actor has dirty range or note input in the selected scope
- **WHEN** Discussion is selected
- **THEN** it displays a compact topic list and one selected conversation while retaining the editor's local state
- **AND** message creation never grants editing/publishing rights or changes model/admission state


## Baseline evidence (not an implementation guarantee)

The current source contains applicant-bound `RecordThread` with a required `admission_attempt_id` field (`system/app/Models/Admission/RecordThread.php`), `RecordThreadService::forAttempt()` and current open-thread participation logic (`system/app/Admission/Support/RecordThreadService.php`), and a send Action that locks the thread before appending a message (`system/app/Admission/Actions/SendAdmissionSupportMessage.php`). The shared consultation projection is in `system/app/Http/Controllers/Admission/AdmissionSupportController.php`. These are evidence for preserving the case-thread domain and shared consultation surface, not proof of the authorization, per-program filtering, closed-history, pagination, audit fail-closed, or governance-thread requirements above.

`UpsertProgramQuota` currently checks `PROGRAM_QUOTA_MANAGE`, uses `firstOrNew` inside a transaction without locking the quota root, and writes actor/from-slots/to-slots/notice history (`system/app/Setup/Actions/UpsertProgramQuota.php`). This baseline does not provide expected-version conflict handling, payload-bound replay, mandatory reason/version receipts, or a demonstrated common lock protocol with reservation/selection consumers. The requirements above specify target behavior and MUST NOT be read as claims that those guarantees already exist.