## Context

The 2026-08-11 `notifications-delivery-outbox` change is explicitly parked DEFERRED in `openspec/changes/archive/README.md`. Its outbox foundation now exists in `system/`, but the archived requirements still describe a User-only applicant inbox and do not cover the current broader application lifecycle or operator policy controls. This change is the new owning OpenSpec for notification behavior; it does not edit unrelated active change contracts.

Current evidence and authority (runtime observations are historical unless refreshed in the implementation handoff):

- `NotificationDelivery` is one row per event/recipient/channel; inbox projection and per-channel status are separate concerns. Historical observations about duplicate projection rows, incorrect `seen_at`, mutable delivery timestamps, retry state, or mail inside a transaction describe the earlier inspected implementation and are not acceptance authority.
- Applicants are addressed by stable `ApplicantIdentity`; staff by `User`. Pre-login applicants must not require a portal principal for an approved delivery.
- The prior blanket prohibition on a global notification page applied to global policy editing, shared cross-domain grants, and broadcast. It is superseded only for the approved tab-free office-scoped operational hub/domain desks; it does not authorize a global notification settings editor.
- The current capability baseline includes `registrar.setup.manage`, `registrar.applications.view`, `guidance.exam.schedule`, `guidance.results.prepare`, `guidance.results.release`, and `notify.read.own`. There is no `notify.configure` or broadcast capability. GF-20's `OperationsFailureQuery` says “Operations capability,” but GF-04/GF-21 do not catalog an operations inspection/retry grant.

The hub shape in this change is authorized product direction. Provider-specific status evidence, central/cross-domain inspection authority, and retry authority remain unresolved; this plan does not claim them shipped or approved.

## Goals / Non-Goals

**Goals:**

- Make one committed domain event produce idempotent, after-commit work and a correctly scoped recipient inbox item plus independent channel deliveries.
- Address an applicant by stable `ApplicantIdentity` before and after portal activation; retain `User` recipients for staff.
- Make machine delivery, projection surfacing, and applicant/staff read state distinct and truthful.
- Alert recipients to newly projected unread in-app items with a subtle, deduplicated sound cue governed by the existing opt-in Interface Sounds preference.
- Provide a tab-free, office-scoped notification operations hub and domain desks for scoped delivery inspection/recovery; it is an operational view, not a global policy editor.
- Make existing exam reminder offsets configurable through a domain-local default and optional, explicitly versioned session override. The scheduler must honor effective policy, avoid duplicates, and recover missed scans while the session is still upcoming.
- Trace every notification/alert effect in GF-20 and the action-use-case ledger as implemented, state-only, optional, deferred, or decision-required.
- Preserve after-commit delivery, scoped authorization, audit, redaction, accessibility, truthful feedback, and usable retry/reconciliation states.

**Non-Goals:**

- SMS, push-provider selection, provider credential management, personal channel preferences, general broadcasts, or Xiam notification tools. Notification sounds were previously excluded and are added only as the founder-approved presentation behavior below; they create no delivery row, channel, or sound-specific preference.
- Adding a new capability grant or treating a route, role label, role helper, setup readiness registration, or Super Admin status as authorization.
- Turning routine attendance/submission changes, every OMR observation, queue counters, or every audit event into inbox spam. These remain operational state unless GF-20 or an approved event policy calls for a durable notice.
- Using a notification to grant access, publish a result, change an admission decision, or substitute for the authoritative portal state.
- Persisting plaintext access keys in a delivery payload. D-085 requires a one-time confirmation/email handoff while the challenge table stores only a hash. The secure durable email handoff is a separately gated design decision; this change must not claim it is complete or regress the hash-only boundary.

## Decisions

### 1. One delivery core; contextual policy ownership

Keep `NotificationIntentDispatcher`, delivery adapters, event/recipient/channel deduplication, worker, and own-data inbox projection shared. Domain Actions remain the only owners of event emission. Policy is edited at its natural workflow surface, not in a monolithic notification module:

| Policy/effect | Surface | Existing authority |
|---|---|---|
| Intake/decision communication defaults, scoped to cycle/institution | Existing Admissions Setup (cycle/intake section) | `registrar.setup.manage`; event actions still require their own Registrar capability and scope |
| Exam reminder defaults | Guidance-owned communication section in `Setup/Cycles/Edit`, linked from Exam Scheduling; not Room setup | `guidance.exam.schedule` with the cycle's institution and Guidance-office scope |
| Per-session reminder override | Exam session Create/Edit before publication | `guidance.exam.schedule`, rechecked by the Action against the session/version |
| Result/consultation consequence | Existing Release/Consultation flow; mode rules remain domain-owned | `guidance.results.prepare` / `guidance.results.release` as applicable |
| Own inbox/read state | Shared shell and `/notifications` | `notify.read.own` + resolved recipient ownership |
| Provider secrets or cross-recipient failure operations | Not added here; requires a separately approved technical capability | No implied Super Admin/business bypass |

A setup hub may link to domain-owned policy sections or show a read-only effective-policy summary; it must not create duplicate editable settings. A panel on a mixed-capability page gets its own server-side read/write gate and minimal props. Hidden controls are not authorization.

`academic_cycles.admission_notification_policy` and `academic_cycles.exam_notification_policy` are separate closed JSONB shapes with `schema_version: 1` and a monotonically increasing policy `version`. Admissions keys: `applicant_status_email_enabled` and optional `registrar_new_submission_alert_enabled`, both defaulting to `true`; the cycle panel is independently gated to Registrar office plus `registrar.setup.manage`. Exam keys: `publication_email_enabled`, `reminder_offsets_minutes`, and `reminder_email_enabled`, defaulting to `true`, `[4320, 1440, 120]`, and `true`; the cycle panel is independently gated to Guidance office plus `guidance.exam.schedule`. `in_app` remains mandatory for contract-required notices; the two mail booleans control only optional external email. A null database policy resolves to the documented default at read time.

`exam_sessions.notification_policy` is null (inherit) or a closed v1 override with optional `publication_email_enabled`, `reminder_offsets_minutes`, and `reminder_email_enabled`. The only permitted offsets are 60, 120, 1440, and 4320 minutes (1h, 2h, 24h, 72h); an explicit empty list disables optional reminders. FormRequests reject unknown keys and duplicate/unsupported offsets. `notification_policy_snapshot` records the fully resolved policy, source cycle-policy version, and session version when publication commits.

### 2. Stable recipient identity and inbox ownership

Use a closed server-owned recipient union: staff rows target `User`; applicant rows target `ApplicantIdentity`. Do not create a User merely to send mail, and do not rewrite historical applicant deliveries after login. Use stable morph aliases or an equally closed discriminator; never accept a model class from the browser. Dispatcher and channel adapters resolve only the closed types, verify target existence and institution/attempt scope, and fail unknown types safely.

Applicant inbox queries resolve the authenticated User through its linked `ApplicantAccount` to the identity, then select only identity-addressed `in_app` rows. Staff inbox queries select only the authenticated User's `in_app` rows. Count, list, read-one, read-all, and safe navigation share that same ownership rule. Mail destination comes from the authorized recipient entity (identity email for applicants, User email for staff), not an email-to-account lookup. Retention/deletion behavior for polymorphic recipients is part of the migration contract.

D-085 access-key backup is a separate encrypted one-time mail handoff, not an ordinary notification. The queued credential mailable MUST use Laravel `ShouldBeEncrypted` so the access key and voucher are encrypted in both `jobs` and `failed_jobs`. Before transport, the worker MUST verify that the access-key and login-voucher challenges still match the identity/attempt, are unconsumed, and have not expired; a stale queued message is suppressed. Automatic or raw queue retries are disabled. A Registrar reissue is the retry operation: it revokes previous challenges and creates a new credential handoff. The plaintext key MUST remain absent from `notification_deliveries`, audit/log payloads, and bell content.

### 3. Inbox item vs. channel delivery

Keep the existing per-event/recipient/channel delivery table as the durable outbox. Treat its `in_app` row as the one inbox item and its `mail` row as an independent external delivery attempt. `NotificationProjection` lists/counts only `in_app`; it does not turn each mail attempt into another unread item. If later requirements need a combined per-event status view, add it as a separate projection rather than changing read semantics.

`read_at` means the recipient explicitly marked the inbox item read, including following its safe action link; mark-read and mark-all are idempotent and own-row scoped. `seen_at` means the in-app row was first included in the authenticated notification projection, not proof of human comprehension. Mark it once on projection, never in the background delivery worker. Keep a separate immutable `delivered_at` (or channel-appropriate success timestamp); reading a notification must not change when it was delivered.

### 4. Delivery state and honest provider semantics

Persist the GF-07 state machine: `pending -> processing -> delivered`; failure moves to persisted `retrying` with `next_attempt_at`, then is claimable when due; exhausted attempts move to `failed_terminal`. `delivered` means the adapter's defined success: in-app projection available or mail accepted by the configured transport/provider. It does not mean email reached the person's inbox or was read. Keep provider references and redacted diagnostics only where allowed.

Do not hold a database row lock/transaction across network mail I/O. Claim a durable attempt, call the adapter outside the transaction, then persist the result with a fencing/claim check. A provider-accepted/worker-crash window is an unknown outcome, not exactly-once delivery; retry policy must expose/reconcile that ambiguity and must not falsely guarantee exactly-once email. A due-scan recovers pending/retrying work if enqueue fails.

### 5. Closed, inherited exam reminder policy

Use the cycle-scoped Examination default and draft-session override defined above. The closed JSONB shapes are versioned, reject unknown fields, allow only the existing `in_app` and `mail` channels through the policy's email booleans, and permit only 60/120/1440/4320-minute offsets. No arbitrary templates, recipient lists, provider credentials, or delivery state live in policy JSON.

Absent session override inherits the approved default for its academic cycle. An explicitly empty reminder-offset list disables optional reminders for that session; it cannot suppress a separately required schedule-publication notice. At publish, the effective policy and cycle policy revision MUST be snapshotted; later default edits do not rewrite published-session commitments. A published-session policy change requires an authorized versioned amendment and reconciliation of unsent reminders.

Store due/claim/retry operational state in indexed operational rows, not in the JSON policy. A frequent bounded scheduler scan dispatches an offset once per assignment and schedule/policy generation, catches up a missed scan while the session remains upcoming, and rechecks session status and active assignment immediately before sending. Offsets and schedule cadence must come from one effective policy; no separate hand-maintained list in `config/examination.php` or cron.

### 6. Event/alert disposition matrix

The full implemented event matrix must be appended to this change's `HANDOFF.md` and include source command, disposition, event ID construction, recipients/scope, channels, payload/redaction class, required/optional setting, and recovery. Starting classifications from GF-20 and existing behavior:

| Lifecycle/event | Contract evidence | Target disposition for this change |
|---|---|---|
| Public intake submitted / new applicant arrives | GF-20 `SubmitAdmissionAttempt`; founder specifically requested the subtle new-arrival use case; D-085 defines access-key confirmation/email | The confirmation page exposes the one-time key; no outbox intent currently exists. Add a subtle, redacted Registrar in-app notice scoped to active institution-matched `registrar.applications.view` recipients. Applicant receipt/in-app history can target `ApplicantIdentity`; do not persist the one-time key in ordinary delivery. D-085 email backup remains separately gated. |
| Correction requested/resubmitted; accept/dismiss; archive/reopen/reissue | GF-20 admission command rows; legacy `ApplicationStatusChanged` | Identity-addressed applicant status/correction notice through shared outbox where specified; archive remains optional; staff resubmission remains queue state unless separately approved. Never reveal protected intake fields in staff-wide notices. |
| Reservation opened/closed, assignment/reservation, direct assessment | GF-20 exam command rows | Applicant-facing availability state where specified; confirmation/status notice only where the catalog specifies it; no duplicate notice for projection-only changes |
| Session publish, unpublish, cancel/reopen, applicant reassignment, proctor assign/revoke | GF-20 exam command rows; legacy published/postponed/cancelled/staff notices | After-commit applicant/staff notices with old/new schedule context and current recipients; event/version-aware dedupe; verify the changed assignment/scope at send time |
| Exam reminders | Existing target command/config and legacy reminder command | Policy-derived offsets; currently supported `in_app` + `mail`; schedule-correct, deduped, recoverable while upcoming |
| Session start/close/extend, attendance/submission | Founder decision (2026-10-16) amends GF-20:110: first session start notifies current proctors and authorized Test Administrators in-app; GF-20 attendance/submission remain `none`, extend remains roster state, close retains grading handoff | Preserve the session-start notice with readable payload copy and version-deduplication. Extension and attendance/submission remain monitoring state; never notify once per attendance/submission. |
| Grading review/return/finalize/reopen | GF-20 grading command rows | Notify the specified scorer/import owner or Guidance review recipient; finalized work opens result preparation but must not expose scores prematurely |
| Consultation decision/defer/revise, availability publish, slot reserve | GF-20 consultation rows; existing availability/reservation intents | Applicant/staff notice as specified, with F2F/online consequences separate and current availability checked |
| Release/reverse | PRD REQ-VS-013, GF-20 `ReleaseResult`/`ReverseResultRelease`, D-045 | After-commit mode-specific applicant notice; reversal is a superseding correction notice, not an edit to the old release delivery |
| Program pool/selection/follow-up/decline/enrollment stamps/messages | GF-20 program/handoff command rows | Notify only named participants and authorized program scope; no broad broadcast of protected result/admission details |
| Break-glass, audit-chain incident, retention hold | GF-20 operational/security rows; GF-22 banner contract | Persistent condition/security alert and designated reviewer task; not a routine applicant bell row. Exact reviewer routing is DECISION REQUIRED if target scope cannot be proven |
| Ordinary validation, conflict, saved draft, page refresh, zero counts, OMR uncertain row | GF-22 feedback and OMR authority | Inline/page state or deduplicated actor toast; no durable recipient notification absent an explicit event contract |

GF-20 labels some effects `optional`, `none`, `projection`, `job`, `notice`, or `alert`; these distinctions must be preserved. Where GF-20 does not name the recipient, channel, or mandatory status, mark `DECISION REQUIRED` and do not silently create a broadcast or allow a policy toggle to suppress a required effect.

### 7. Communication surfaces remain distinct

- **System banner/alert:** current condition that changes safe operation (offline, degraded, active break-glass, reconciliation). State-driven and persistent until the condition resolves; hiding/dismissing presentation does not resolve it. Break-glass state is not hidden in the inbox.
- **Toast:** transient feedback to the actor who just attempted an action; deduplicated, accessible, with authoritative `committed` vs `queued` wording. Never the only error/recovery path.
- **In-app notification:** durable own-recipient awareness/action history with read state and a safe target link.
- **External delivery:** independent mail outbox attempt for recipients who may be outside the portal. Provider acceptance is not receipt evidence.

### 7.1 Founder-approved new unread arrival cue

Founder direction on 2026-10-16 supersedes the earlier sound exclusion in this change and the applicant-portal proposal. The shared `NotificationBell` compares in-app delivery IDs against the last successful projection; the initial projection establishes a silent baseline. One quiet synthesized cue is attempted for newly unread IDs only when the document is visible, the bell popover is closed, and the existing opt-in `Interface Sounds` preference is enabled. Batch arrivals produce one cue per projection update, with a five-second cooldown. Repeated IDs, read-state changes, email-only delivery rows, open-popover arrivals, and hidden-tab arrivals do not play a cue. Browser/audio-context restrictions fail silently. No toast, browser permission prompt, audio asset, new preference, delivery row, or server-side mutation is introduced.


### 8. Office-scoped Notification Operations Hub and recovery contract

The approved `/setup/notifications` surface is a tab-free hub, not a global notification-settings page. It MUST present office-scoped domain cards/desks and read-only operational activity; it MUST NOT merge or edit domain policy outside its existing owner. Each card, query, row detail, and mutation is independently authorized and scoped on the server. A staff member with no applicable current capability receives a safe denial and no aggregate counts, event names, recipient identity, or existence signal. Presence in the hub or setup-readiness catalog is never authority.

**Current capability baseline (no grants are created by this change):**

| Operation | Existing authority usable only with resource scope | Limit |
|---|---|---|
| Admissions desk inspection | `registrar.setup.manage` for the Registrar office; an attempt-linked view may instead use `registrar.applications.view` only for that authorized attempt | Intake-domain records only; never cross-office/global |
| Examination desk inspection | `guidance.exam.schedule` for the Guidance office; active Proctor duty may see only its assigned session when that row is needed for its duty | No general delivery console authority from Proctor duty |
| Results desk inspection | `guidance.results.prepare` or `guidance.results.release` for the Guidance office, only for the corresponding result workflow/resource | No score/result payload in a delivery listing |
| Retry terminal delivery | **No existing capability is cataloged for operational delivery retry.** `OperationsFailureQuery` in GF-20 names an “Operations capability” but GF-04/GF-21 do not define its key, grantors, scope, or eligible actors. Therefore no retry endpoint/control is authorized by this plan yet. |

The existing `notify.read.own` authorizes only a recipient's own inbox state; it does not authorize staff operational inspection or retry. `registrar.setup.manage`, `guidance.exam.schedule`, `guidance.results.prepare`, and `guidance.results.release` do not become cross-office delivery-retry grants by this hub. There is no `notify.configure`, broadcast, or operations capability grant in the current catalog. Do not add one implicitly. The exact authority for cross-domain/centralized inspection and any retry is a blocker requiring GF-04/GF-21 capability-catalog decision and named grant/scope rules before implementation. Existing domain desks may expose their own scoped operational occurrences read-only where the existing owning capability and record scope independently authorize it; this does not settle retry authority.

**Views and user-facing states:** the hub has no tabs. It MUST present office-authorized domain cards, each with independently queried counts and links; operational rows are paged at 15 per page by the server and use the existing FilterToolbar, ActiveFilterChips, and SimplePagination patterns. Search, status, secondary domain/channel/date filters are server-side, bounded, and retained in pagination links. Rows represent one logical occurrence, not one event type and not one channel/recipient attempt. A row aggregates only the channel and recipient attempts belonging to that exact occurrence and authorized resource scope. Details paginate recipient attempts and show redacted audit/retry history. Distinguish `Queued`, `In progress`, `Retry scheduled`, `Available in app` (in-app), `Accepted by mail transport` (mail), `Needs review` (external outcome unknown), `Failed`, and `Cancelled/Superseded`; do not label provider acceptance as recipient receipt. Empty, unavailable, denied, stale-filter, and loading states are distinct. “No retryable failures” is not provider-health evidence.

**Occurrence identity:** canonical logical occurrence key is `(source_event_id, source_event_version, occurrence_subject_type, occurrence_subject_id, occurrence_revision)`, where `source_event_id` is the immutable committed domain event/command occurrence ID, event version is the event schema version (not a mutable template version), subject is the domain resource whose committed transition caused the effect, and revision is a monotonically increasing source aggregate/event revision for a genuine correction/release/schedule supersession. All deliveries derived from one occurrence share this key; channel and recipient are children, never part of occurrence identity. `event_type` alone MUST NOT identify an occurrence. A repeated command/idempotency replay reuses the same source event ID/revision; a genuinely new committed transition gets a new event ID/revision even when event type and subject are unchanged. For fan-out, recipient set is server-derived at creation and remains part of that occurrence's immutable attempt snapshot; later scope changes do not silently add recipients to old occurrences.

Delivery-attempt uniqueness remains `(occurrence_key, recipient_type, recipient_id, channel)`; the template ID/version and rendered safe payload are immutable attributes captured on that delivery, not dedupe dimensions. Channel-specific retry updates that delivery row and its attempt history, not the occurrence key. Template revision changes MUST NOT replay an already-created occurrence. Deliberate corrected/resend content requires a new committed source occurrence/revision and must link to the superseded occurrence; a manual retry preserves the original recipient, channel, template/version, payload snapshot, and idempotency identity.

**Migration and backfill:** add/backfill occurrence identity without changing existing delivery IDs, status, payload, read/surfaced/delivered timestamps, provider references, attempt counts, or recipient morph ownership. Backfill each old row from persisted immutable event/subject/aggregate-version metadata when available. If no reliable source occurrence identity can be derived, assign a deterministic legacy occurrence key scoped to the legacy row (never coalesce by event type or guessed subject), mark provenance `legacy_unresolved`, and prohibit retry until evidence resolves whether resending could duplicate an effect. Existing rows sharing a provably identical source occurrence can be grouped only by exact source event/subject/revision plus verified recipient/channel; otherwise preserve separate legacy groups. Migration MUST be additive, restartable/idempotent, preserve FK/unique safety, and retain a reversible mapping from each old delivery ID to its occurrence. Do not fabricate provider evidence or claim deduplication of historical rows that cannot be proven duplicates.

**Retry boundary:** a future authorized retry command accepts exactly `occurrence_id`, selected `delivery_id`, expected delivery version, client idempotency key, required reason, and—only for an uncertain external outcome—an explicit duplicate-risk acknowledgement. Server re-loads and re-authorizes the occurrence, current resource lifecycle/office scope, current capability, delivery state, and version immediately before mutation. It retries only a selected `failed_terminal` delivery with known terminal non-acceptance and a still-valid business intent; it creates no new recipient/channel rows and preserves attempts, original content/template and provider evidence. Unknown/possibly accepted external outcomes are never automatically retried; they require review of provider/reference evidence or an explicit actor-confirmed duplicate-risk reasoned resend command. Existing GF-07 requires bounded attempts/deadline, audit, and visible history; exact caps/provider classifier and authorized operational actor remain unresolved authority/operations inputs, so no retry UI or API is implementation-ready until those are decided. No retry-all operation exists.

Business validity is rechecked at retry time: reminders are suppressed when the session is cancelled, rescheduled, started, or the assignment is no longer active; result notices are blocked or superseded when the release is restricted/recalled/reversed; other event types require their owning domain Action's current event-specific validity predicate. A blocked intent is marked `Cancelled/Superseded` with redacted reason and audit, not resent.

**API contract (planning shape; route/controller names are illustrative, permissions and unresolved authority are not granted here):**

- `GET /setup/notifications`: authenticated staff only; returns independently authorized domain cards, per-card scoped summaries, `health` only when backed by observed process/provider probes and freshness metadata, and paged recent occurrences for the caller's authorized domain scope. No all-office aggregation unless separately authorized by a future catalog decision.
- `GET /setup/notifications/occurrences?domain=&search=&status=&channel=&from=&to=&page=`: server-filtered, 15-row page. Response row: `{ occurrence_id, occurred_at, domain, safe_summary, status, resource_ref?, recipient_count, channel_summaries[], latest_attempt_at, retry_eligibility, version }`; omit protected identifiers/summary unless authorized. Pagination/filter values are allowlisted; `retry_eligibility` is a safe reason category, not authorization.
- `GET /setup/notifications/occurrences/{occurrence}`: scoped occurrence summary plus recipient attempts page (`15`), each `{ delivery_id, recipient_label?, recipient_type, channel, status, attempt_count, next_attempt_at, accepted_at?, provider_reference_redacted?, diagnostic_redacted?, version }`, plus redacted append-only audit/retry history page. No address, secret, raw provider payload, private result content, or unrelated recipients.
- `POST /setup/notifications/occurrences/{occurrence}/deliveries/{delivery}/retry`: **not authorized until the capability-catalog gap closes**. Future request `{ expected_version, idempotency_key, reason, acknowledge_duplicate_risk? }`; returns typed `AcceptedForProcessing`/existing state, `AlreadyApplied`, validation/conflict, safe authorization denial, or typed stale-intent/unknown-outcome hold. It cannot accept arbitrary recipient, channel, payload, template, or event IDs from the client.

Audit before mutation or protected detail release records actor, effective existing capability and office/resource scope, occurrence/delivery IDs, purpose/reason, decision, expected/current version, idempotency/correlation IDs, outcome, and redacted prior/new state. Provider health is reported as `healthy`, `degraded`, `unknown`, or `not_configured` only with source and `observed_at`; missing probe or stale observation is `unknown`, never hardcoded `ACTIVE`.

**Unresolved real authority/evidence gaps:** GF-20 `OperationsFailureQuery`'s capability is undefined in the current capability catalog; GF-21 has no cross-domain notification-operations scope or delivery retry authority. The catalog also does not name central hub inspection authority, provider/daemon health evidence source/SLO/freshness, provider-specific acceptance/unknown-outcome classifier and idempotency support, retry caps/deadlines, or approved actors for duplicate-risk resend. These remain fail-closed; implementation may not invent grants, infer them from office roles, or fabricate provider evidence. Delivery-effect owner/action mapping still governs reminder/result validity and redaction.


### 9. Exceptional exam changes and applicant schedule truth — approved amendment (2026-10-19)

**Status:** Founder selected **Exceptional changes only** and approved implementation in this conversation (2026-10-19). Bounded implementation and exercised acceptance are recorded in HANDOFF under “Exceptional applicant exam changes”; unrelated notification-operations gates remain open. This section supersedes §6's staff-only start policy only for the exceptional applicant notices defined here. Routine staff-start behavior remains unchanged.

**Problem and evidence:** Public Batch-06/session 18 was observed running with an actual start before its scheduled date. `ApplicantScheduleController` and `Applicant/Schedule.svelte` join scheduled `starts_at` to live `effective_end_at`, omit the end date, and label running/completed sessions “Schedule published.” `StartExamSession` addresses only staff. Legacy `Portal/Dashboard.svelte:119-141` supplies the appointment-card/venue shape (PRESERVE); legacy `ExamSessionStarted.php` is a database-only proctor-link notification (REWRITE recipient scope and applicant destination; never reuse its staff URL). Trace: FR-030 own-applicant access, REQ-VS-023/026/030 truthful notices/state, GF-20 exam lifecycle effects, GF-21 existing session action authority, GF-22 page/feedback states; applicant story S23 supplies the existing actual-timing semantics on Exam Day, extended to Schedule by S25 and the linked applicant design amendment.

**User value:** Applicants see the actual state of their assigned sitting and receive an actionable in-app notice when an exceptional change affects their appointment, without routine attendance/start spam.

**Scope and ownership:** This change owns the exceptional notice policy and existing shared outbox integration. `2026-08-15-applicant-portal-interface` owns only the linked Schedule read projection/presentation. Preserve existing session authorization, institution/cycle/active-assignment scope, action row locks, optimistic versions, audit, reminder policy, practice safety, and after-commit enqueue. No role middleware, new grants, channels, email policy, global broadcast, or lifecycle/data correction is authorized.

**Event contract:**

| Committed transition | Applicant behavior |
|---|---|
| Start with actual `started_at < starts_at` | One mandatory in-app early-start notice per current assigned applicant identity and session transition version; readable session code, actual start and expected end with full dates, safe own Schedule link. |
| Start on/after scheduled start | No new applicant start notice; retain existing staff notice. |
| Published appointment date/time/venue change, unpublication or cancellation | Reuse existing lifecycle producers and schedule-change notices; inspect coverage and repair missing effects without duplicating an already-covered occurrence. Changed live expected end is a time change and must use the same bounded change policy, not attendance events. |
| Revert an early start, manually or through existing recovery | Supersede undelivered early-start work; retain delivered history truthfully and create one correction notice for affected applicant identities explaining return to the published appointment. Repeated/rejected reverts create no notice. |
| Attendance/submission, reads, repeated commands or unchanged saves | No applicant notice. |

Recipients derive server-side from active assignments bound to the session's institution/cycle and typed `ApplicantIdentity`, never from supplied IDs or email matching. No portal User is required. Existing reassignment/cancellation effects retain their transition-time recipient rules. Dedupe uses immutable committed transition identity/session revision plus recipient/channel, never template revision. Record outbox intent inside the domain transaction and enqueue only after commit; rollback, stale-version denial and idempotent replay create no additional effect. Pending exceptional-start work must be rechecked against assignment and session state before delivery; a reverted/completed/cancelled or reassigned sitting cannot newly deliver a “started now” instruction. Existing delivered history is not rewritten.

**Execution and acceptance (Given/When/Then):**

- Given an own assigned running/completed session, when `ApplicantScheduleController.php` projects it and `Applicant/Schedule.svelte` renders, then Schedule uses actual Started at/Expected end or Started at/Ended at with dates, truthful status, and separately labeled original scheduled start. Missing actual timestamps say Not recorded; no fabricated original end is reconstructed from a mutable live deadline.
- Given an unpublished/published unstarted appointment, when Schedule renders, then scheduled wall-clock fields are not shifted by browser UTC parsing; original card, room, booking/switch rules and own-scope denial remain intact.
- Given a visible online assigned Schedule, when staff starts/reverts/changes the sitting elsewhere, then a bounded existing-style partial refresh updates lifecycle facts without resetting booking selection; hidden/offline/unmounted pages do not keep polling.
- Given an authorized early start, when its transaction commits, then only current assigned applicant identities receive the readable in-app notice once, distinct from staff notices. On-time start, foreign/inactive assignment, denial, rollback and repeat are covered by negative tests.
- Given a revert or another superseding lifecycle change before queued delivery, when the worker runs, then stale early-start instruction is suppressed; already-delivered history remains and the appropriate correction is independently deduplicated.

**Code map / verification:** `StartExamSession.php`, `RevertStartedExamSession.php`, `ExtendExamSession.php`, `UnpublishExamSession.php`, `CancelExamSession.php`, existing draft-edit/republication and reassignment producers; `NotificationRecipients.php`, `NotificationBusinessValidity.php`, and existing dispatcher/projection; `ApplicantScheduleController.php` and `Applicant/Schedule.svelte`. Extend `StartExamSessionNotificationTest.php`, `ApplicantScheduleProjectionTest.php`, and neighboring notification-validity/Schedule UI suites with consumer-visible boundaries. Run focused Compose Pest and Vitest, scoped Pint, one Vite build, strict OpenSpec validation, and compiled desktop/390px applicant smoke. Use isolated synthetic data; do not start/revert/reset Batch-06 or regenerate real applicant keys. Update both owning HANDOFFs and the master checkpoint with exercised evidence and existing login/recreate facts; disclose any authenticated-browser limitation.

## Risks / Trade-offs

- **[RISK] Polymorphic recipient ownership lacks a conventional FK.** Use closed morph aliases, existence/scope checks, recipient deletion policy, unique constraints, and tests for same numeric User/Identity IDs and cross-applicant denial.
- **[RISK] A queued network call can have an unknown outcome after worker failure.** Do not hold locks across I/O or claim exactly-once external delivery; preserve provider reference/idempotency when available and expose reconciliation.
- **[RISK] Session policy can drift from the policy used by the scheduler.** Resolve one typed effective policy at publish and on each due scan, snapshot publication revision, version amendments, and test changed schedules/cancelled assignments.
- **[RISK] Existing setup capabilities do not prove every actor's resource scope.** Verify server-side `CapabilityAuthorizer` scope for each policy read/write and staff recipient set before implementing; use no raw role-string query or implicit Super Admin fallback.
- **[RISK] D-085 credential mail contains an access key and one-time voucher.** Encrypt the queued mailable, verify both challenge records remain current immediately before rendering, and do not retry an old credential job. Only the existing authorized reissue action may mint a fresh key/voucher pair for another delivery attempt.
- **[BLOCKER] Current GF-04/GF-21 do not define the OperationsFailureQuery capability, central inspection scope, or terminal retry authority.** Do not expose cross-domain inspection/retry until an explicit capability/grantor/resource-scope decision is recorded. Provider health evidence source/freshness, accepted-vs-unknown classification, bounded retry limits, and duplicate-risk resend actor also remain unset.

## 10. Dense JSON lists after notification filtering (2026-10-19)

Public applicant logs showed `NotificationBell-BcIysO8M.js` failing at `recent.map` across Home/application pages. Exact public user41 read-only inspection found visible keys `[0,1,3,4,5,6,7,8]`; position2 was an older `release_day.decision_recorded.v1` filtered by latest-decision validity. The new decision-notice suppression exposed a pre-existing sparse-list serialization defect: PHP encoded numeric gaps as a JSON object instead of the bell's expected array. Preserve filtering; do not disable sound/effects or add a frontend fake-empty fallback. `NotificationProjection::visibleDeliveries` reindexes its collected visible stream with `values()`, so both bell and center maintain the declared list contract, current order/limit and own-recipient visibility. This requires no data migration, applicant decision rewrite, frontend rebuild or public bundle replacement.

Trace: GF-21 own-inbox, GF-22 interaction/feedback, REQ-VS-023; existing shared notification shell, not new UI. Regression creates hidden leading/middle candidates around valid notices and verifies both JSON list envelopes and surviving authorized IDs/order. Existing stale-notice suppression must remain effective. Public read-only post-fix keys must be dense. Existing-bundle replay uses only isolated synthetic applicant props, never an impersonated public session. A previously faulted open page needs one full reload.


## 11. Reservation built-in fact repair (2026-10-20)

Isolated Compose validation found `examination.slot-reserved` uses `session_code`/`exam_date`, but its fact allowlist is empty, producing the reported exception. The scoped recipient resolver already supplies both. Restore only these facts; retain unsupported-fact rejection, typed recipient binding, atomic reservation/audit/outbox and after-commit enqueue. Do not suppress the notice or exception. Existing GF-20 emission and tasks5.3/6.1 own this repair. Given an accepted own applicant and open Draft session, confirmation must persist the assignment and readable recipient-bound notice containing actual session/date, with no session errors or raw placeholders. Existing full/closed/conflict and replay behavior remains unchanged.

## 12. Existing Email & Notifications front door — founder-approved (2026-10-23)

**Scope:** navigation only. Reuse `Setup/Notifications.svelte` with its existing title **Email & Notifications** and description **System delivery channels, office notice policies, and recent dispatch activity.** Replace the three Setup-stage entry cards with one existing `NotificationsDefinition` entry in institutional setup; authorized Registrar, Testing and Guidance desk filters retain this entry. Keep the hub, independently authorized Admissions/Examination/Results desks, templates, delivery channels and activity layouts unchanged.

**Trace/disposition:** GF-20 contextual policy ownership, GF-21 capability/resource scope and GF-22 navigation remain binding. The target hub and three desks already exist; legacy notification producers remain evidence only, not a new interface blueprint. Retire only the duplicate target `Setup/Cycles/Notifications.svelte` editor and unused split Setup definitions. Existing cycle policy PUT Actions, versions, audit and transaction boundaries remain unchanged. No provider-health claim, readiness formula redesign, new surface, grant, schema, event or delivery is authorized.

**Story and states:** staff opening notification setup from `/setup`, cycle editing or Exam Monitoring reaches the existing hub. Cycle edit explicitly identifies institution-wide active-year context. The old cycle GET reauthorizes the bound institution: an authorized active cycle redirects to `setup.notifications`; denied/foreign access remains denied; a historical cycle returns an explicit conflict rather than quietly presenting another year's policy. The hub independently reauthorizes every domain. No historical policy editor is introduced.

**Acceptance:**
- Given a notification-authorized Admin, Registrar, Testing or Guidance desk, when Setup renders, then its one Email & Notifications entry opens `/setup/notifications` without adding a page or removing the three office desks inside that hub.
- Given a bound active cycle and authorized office, when the former communication GET is requested, then it redirects to the hub; unauthorized/foreign requests reject and historical requests report the active-year context conflict.
- Given notification policies and session publication, when focused tests run, then existing office ownership, version checks, optional-mail suppression and frozen publication policy still hold. Session-only tests use existing simple-capacity logistics without manufacturing OMR materials.

**Separate later work:** the founder clarified that Test Kit readiness depends on the chosen conceptual mode and applicable materials. An answer sheet is not a universal prerequisite. That review belongs to `assessment-composition-and-session-independence`; no assessment/readiness change follows from this navigation cut.

## 13. Effective-default Setup readiness — founder-requested correction (2026-10-23)

This bounded readiness amendment supersedes §12's navigation-only exclusion only for the evidenced notification false positive. Live read-only diagnosis found active institution/cycle1, null admission/examination overrides,19 seeded template families (6/7/6), and valid version0 policies from both ordinary runtime `fromStorage(null)` resolvers. `NotificationsDefinition` instead counted only non-null overrides and inherited a Critical failure for0 rows. Null means package defaults, not absent policy.

Reuse those typed runtime policy resolvers and actual institution/active-cycle scope for notification configuration checks. Valid package defaults and valid saved policies, including deliberately disabled optional channels, count as configured. Missing active cycle, foreign/inactive-only configuration and malformed saved policy must not become green. Show defaults/customization truthfully; do not seed a redundant override, mutate live policy, hardcode a template count, or equate configuration with SMTP/worker delivery health.

Use the same notification definition checks for Setup's card and diagnostic percentage, replacing the separate custom-override check and unconditional countdown-scanner-health claim. No provider probe, dispatch, schema, new screen, capability, mode conversion or generic global readiness redesign is authorized. Shipped seed data is ordinary domain data, subject to the same checks after edits/deactivation; no seed-provenance bypass.

Acceptance: Given a current institution with an active cycle and null overrides, when ordinary policy resolution succeeds, then Setup notification readiness passes without requiring Save. Valid custom/optional-disabled policies also pass; missing current cycle, foreign/historical-only overrides and malformed current policies do not falsely pass. Card/diagnostic outcomes agree. Backend regression must fail before the correction, pass afterward, and actual public Setup must stop labeling the valid-default notification configuration Critical without policy writes or reseeding.
