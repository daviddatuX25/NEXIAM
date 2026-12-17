## 1. Legacy-to-target trace and gates

- [x] 1.1 Build the command-by-command event matrix from GF-20 §4, the active Action/Query authority ledger, legacy notification classes/controllers/commands, and the founder-requested new-applicant arrival signal; record disposition, recipient scope, channels, mandatory/optional status, payload/redaction, and recovery in `HANDOFF.md`.
- [x] 1.2 Prove institution/office/resource scope for the implemented policy panels and event-recipient sets using `CapabilityAuthorizer`; do not infer authorization from role/permission strings. New hub inspection/retry authority remains a separate unresolved GF-04/GF-21 gate in §7.
- [x] 1.3 Implement D-085 credential email as an encrypted queued mailable; verify current access-key and login-voucher challenges before sending, and use authorized reissue (not raw queue retry) for a fresh delivery attempt. Keep plaintext keys out of ordinary notification payloads and logs.

## 2. Durable delivery and recipient model

- [x] 2.1 Add an additive migration for stable `User` and `ApplicantIdentity` recipient aliases, independent delivery-success time, and the minimal claim/lease data needed to recover abandoned processing without holding locks across channel I/O.
- [x] 2.2 Update `NotificationDelivery`, the dispatcher, and recipient derivation to accept only the closed recipient union, preserve institution/attempt binding, and handle concurrent duplicate inserts without failing the domain transaction.
- [x] 2.3 Update mail delivery to resolve destination from the typed recipient; keep per-channel outbox attempts independent and do not infer applicant ownership from email equality.
- [x] 2.4 Persist the documented retry/terminal/uncertain outcomes, due-work recovery, transition audit, redacted diagnostics, and independent delivered timestamp; do not claim exactly-once external mail.

## 3. Own-data inbox and human state

- [x] 3.1 Change the inbox projection to list/count only `in_app` rows and support applicant identity ownership through the authenticated applicant account; apply the same scope to read-one, read-all, and safe target navigation.
- [x] 3.2 Set `seen_at` once when a row is first returned by the authorized projection; retain `read_at` for explicit read, and never derive delivery time from `updated_at`.
- [x] 3.3 Add visible retry/error states for failed list/read operations and preserve empty-vs-unavailable distinction in both bell and `/notifications` page.
- [x] 3.4 Prove dedupe, same-ID cross-type isolation, never-logged-in applicant access, first-login historical inbox, mark-read idempotency, and mark-all own-recipient scope.

## 4. Contextual policy configuration

- [x] 4.1 Add typed, versioned Admissions communication defaults in the Registrar-owned cycle/intake setup surface; expose only policy fields justified by the approved event matrix.
- [x] 4.2 Add typed, versioned Examination defaults in the Exam Scheduling context and a closed JSONB reminder override on draft exam sessions; preserve mandatory publication notice behavior.
- [x] 4.3 Add authorized server read/write paths and optimistic version/audit evidence using existing domain capabilities; do not introduce a global policy editor or shared cross-domain configuration capability. This does not prohibit the separately approved office-scoped operations hub; §7 governs its authorization.
- [x] 4.4 Expose effective inherited defaults and session override controls with ready/loading/empty/denied/validation/stale states; published sessions show their frozen policy and require explicit authorized amendment to change it.

## 5. Reminder scheduling and notification emitters

- [x] 5.1 Make configured default reminder offsets, command scanning, and scheduler cadence use one effective policy; support catch-up while a session remains upcoming and dedupe by assignment plus schedule/policy generation.
- [x] 5.2 Recheck published status, active assignment, current schedule generation, and effective recipient immediately before sending a reminder; stale/cancelled work is suppressed or superseded.
- [x] 5.3 Wire the approved GF-20 admissions, exam lifecycle, proctor duty, grading, consultation, release/reversal, applicant selection/handoff, and inquiry effects through the shared dispatcher without duplicate per-channel inbox rows.
- [x] 5.4 Emit a subtle deduplicated Registrar in-app new-applicant notice only to currently authorized institution-scoped intake viewers; keep its message redacted and separate from the public applicant receipt.
- [x] 5.5 Keep remaining unresolved GF-20 recipient/channel/mandatory-status cases `DECISION REQUIRED`; keep break-glass/degraded/reconciliation alerts in their condition-driven surfaces. Record founder-approved in-app `StartExamSession` notice exception to GF-20:110 in the source contract and handoff.
- [x] 5.6 Add and run a forced-start notification regression covering authorized Test Administrator and assigned proctor recipients, readable in-app copy, monitoring action URL, in-app-only channel, and repeat-start deduplication.
- [x] 5.7 Remove unavailable `building` and `seat_number` from the canonical exam-publication email default, and `seat_number` from its portal and seeded defaults; verify the simple-capacity mail snapshot has no missing required context.

## 6. Verification and handoff

- [x] 6.1 Add deterministic Pest tests for delivery concurrency/recovery, typed recipient isolation, delivery/read/surfaced timestamps, contextual policy authorization/inheritance, reminder catch-up/reschedule/cancellation, and every implemented event-matrix row.
- [x] 6.2 Exercise the actual Compose runtime path for staff intake notice, never-logged-in applicant mail/inbox delivery where D-085 permits, exam publication, reminder schedule, session cancellation, and result release/reversal; inspect resulting database state and browser surface.
- [x] 6.3 Update notification OpenSpec tasks, the event matrix and seed/recreate steps in `HANDOFF.md`, affected main specs/crosswalk, and the master checkpoint; report unresolved institutional/provider/security decisions without claiming them as shipped.
- [x] 6.4 Verify the active institution's published examination template uses the corrected immutable successor version; preserve the failed v1 delivery snapshot and do not retry it without authorized recovery.
- [x] 6.5 Add and exercise live Compose provider egress for app/queue; verify Plunk DNS/TCP and Google OAuth endpoint resolution without sending a synthetic message; preserve existing OMR overlays.

## 7. Notification operations hub contract gates (planning; no capability grant)

- [x] 7.1 Reconcile `/setup/notifications` as an office-scoped tab-free operations hub with the existing no-global-policy-page rule; cards/desks are independently gated, and each exposes only authorized domain summaries/occurrences.
- [ ] 7.2 Define and implement logical occurrence identity from immutable source event ID/version, subject type/ID, and genuine source revision; preserve channel/recipient delivery uniqueness and produce deterministic isolated `legacy_unresolved` rows where historical source identity cannot be proven.
- [x] 7.3a Implement 15-row server pagination, search/status/domain/channel/date filtering, single-occurrence rows, and paginated recipient/channel details using the existing staff list components.
- [x] 7.3b Provide paginated detail history from existing `audit_events`, scoped to delivery IDs authorized for the selected occurrence and projected only as event labels and timestamps; this is derived audit history, not a durable occurrence/history store.
- [ ] 7.3c Complete distinct empty/unavailable/denied/stale/loading states for the activity and detail surfaces.
- [x] 7.4 Keep inspection/retry gated by current GF-21 catalog only. Obtain an explicit GF-04/GF-21 decision naming capability, grantors, office/resource scope, and eligible actors before any cross-domain operations query or retry control; until then fail closed and do not create a new grant.
- [ ] 7.5 Define explicit occurrence/delivery state presentation and durable health evidence source/freshness; report unknown rather than hardcoding provider/daemon `ACTIVE`.
- [x] 7.6 Add a selected-delivery-only terminal retry contract with reason, idempotency, expected version, preserved attempt/content history, current business-validity checks, unknown-outcome evidence review or duplicate-risk acknowledgement; no retry-all UI/API.
- [x] 7.7a Recheck reminder session/assignment lifecycle and result-release restriction/reversal immediately before transport. Stale/unbound reminders and recalled or mode-mismatched result notifications are terminalized as `superseded`; superseded inbox rows are excluded from listing, surfaced notifications, and unread counts.
- [x] 7.7b Define and implement retry-time lifecycle rechecks for cancelled, rescheduled, started, inactive, recalled, or superseded work; until retry authority is approved, no manual retry path is available.
- [ ] 7.8 Keep operational event source identity, capability decision, scope, redacted payload, recovery policy, and unresolved provider/authority decisions in the event matrix and implementation handoff.

## 8. Canonical communication template architecture and authoring (Phase 1 tracer bullet: admissions)

- [x] 8.1 Define schema and migration for `communication_templates`, `communication_template_versions`, and `communication_template_drafts` with relational constraints, immutable versions, and non-sendable drafts.
- [x] 8.2 Establish `CommunicationTemplateRegistry` and idempotent canonical template provisioning for Admissions slots (`admission.submitted.v1`, `admission.new_submission.v1`, `admission.accepted.v1`, `admission.dismissed.v1`, `admission.correction_requested.v1`) with default baseline templates and allowed placeholder tokens.
- [x] 8.3 Implement `AdmissionsCommunicationTemplateController` and actions for template listing, studio editing, optimistic concurrency draft autosave (409 on version mismatch), atomic publishing, live dual preview, and version reversion gated by `registrar.setup.manage` under Registrar office scope.
- [x] 8.4 Build Svelte frontend surfaces: `Templates/Index.svelte`, `Templates/Studio.svelte`, and `PlaceholderPicker.svelte` with live preview, token insertion popover, and version history drawer; update Admissions desk header link.
- [x] 8.5 Add deterministic Pest feature test suite covering authorization, canonical slot loading, draft autosave/concurrency, publishing immutability, token interpolation, and reversion.


## 9. New unread notification sound

- [x] 9.1 Record the founder-approved sound decision, legacy disposition, initial-projection baseline, mute/accessibility behavior, and no-toast boundary in the notification OpenSpec and GF-22.
- [x] 9.2 Add a quiet synthesized cue to the shared notification bell for newly projected unread in-app delivery IDs, using the existing `Interface Sounds` preference and suppressing initial, duplicate, read-only, open-popover, hidden-tab, and cooldown arrivals.
- [x] 9.3 Add frontend regressions for initial baseline, new unread IDs, duplicate polls/read updates, open-popover suppression, and muted audio synthesis.
- [ ] 9.4 Exercise the shared staff/applicant bell in a browser without changing notification delivery/read state or resetting shared data. Blocked: documented `DEMO-ACPT` returned the 15-minute access-key lock; no further sign-in attempt or reset was made.
- [x] 9.5 Update the notification handoff, legacy crosswalk, and master decision/checkpoint with observed implementation and verification evidence.
- [x] 9.6 Await successful AudioContext resume before scheduling notification cues; cover the SoundService path with a deterministic suspended-context regression.
- [x] 9.7 Keep delayed sound resume subject to current visibility/popover/unread state; normalize malformed/blank inbox copy and describe delivery backlog without claiming worker health. Add focused PHP and Vitest regressions.

## 10. Exceptional applicant exam changes — approved amendment (2026-10-19)

- [x] 10.1 Trace the reported Schedule mismatch and staff-only start recipients; record founder selection of exceptional-change-only in-app alerts in design §9.
- [x] 10.2 Approve the bounded design §9 amendment and linked applicant Schedule parity contract before runtime edits. Founder approved implementation in this conversation on 2026-10-19.
- [x] 10.3 Add early-start and reverted-start applicant notices through the existing transactional dispatcher, typed active-assignment recipients, version dedupe, after-commit enqueue and stale-intent validity; preserve routine staff notices and silence for on-time starts/attendance.
- [x] 10.4 Inspect existing published date/time/venue, unpublication, cancellation, extension and reassignment notice paths; repair missing approved exceptional effects without duplicate notifications. Existing publication/unpublication/cancellation/republication retained; extension and active accommodation covered.
- [x] 10.5 Prove positive/negative/replay/rollback/supersession boundaries with focused checks and compiled applicant browser smoke; update both owning HANDOFFs and master checkpoint without resetting shared data. Focused Pest 45/419; Vitest 13; real isolated Start/Extend/Revert deliveries and compiled responsive/lifecycle refresh exercised.

## 11. Filtered inbox JSON list integrity — applicant responsiveness repair (2026-10-19)

- [x] 11.1 Reproduce the public NotificationBell map-not-a-function failure and trace sparse server list serialization without changing applicant records or browser sessions.
- [x] 11.2 Reindex the shared visible notification collection after filtering so both bell recent rows and inbox serialize as JSON lists, preserving row order, limits, visibility and unread authority.
- [x] 11.3 Verify fail-before/pass-after projection regression and actual portal control responsiveness with the existing served JavaScript; record rollout/data boundaries and exercised evidence.

## 12. Reservation fact allowlist repair (2026-10-20)

- [x] 12.1 Diagnose the isolated validator failure and record the unchanged transaction contract.
- [x] 12.2 Restore only the two already-resolved reservation facts.
- [x] 12.3 Verify reservation, notice and existing boundaries; record runtime evidence and limits. Combined run: 15 passed, two OMR fixture failures; no full-suite/public-rollout claim.

## 13. Existing Email & Notifications navigation consolidation (2026-10-23)

- [x] 13.1 Record the founder's existing-surface-only decision and source/disposition/scope/state/acceptance trace in design §12.
- [x] 13.2 Replace three scattered Setup cards with one Email & Notifications entry and keep it reachable under authorized office desk filters; preserve readiness semantics and existing hub/desk controls.
- [x] 13.3 Point cycle edit and monitoring navigation at the hub; retire the duplicate cycle editor, authorize the old GET redirect and explicitly reject historical-cycle context switching. Preserve cycle PUT Actions.
- [x] 13.4 Obtain bounded reviewer findings; correct unsupported readiness-health claims and ambiguous historical-cycle copy. Repair only the two notification tests' obsolete OMR fixtures.
- [x] 13.5 Run isolated focused backend/frontend checks and compiled desktop/mobile navigation smoke; update HANDOFF and master checkpoint with actual proof, credentials/recreation and build/publication limits. Focused backend17/194, frontend21/2files; private compiled1440px/390px hub entry, Admin cycle link and active-cycle302 exercised. Full-app build held by unrelated FastOnboardingModal syntax; no public/shared asset activation.
- [x] 13.6 Reconcile the founder-authorized commit/publication with parallel changes; preserve the newer incumbent release, complete only remaining owned Git hunks and exercise real public Guidance Setup→hub→desk→hub plus390px navigation. Public entry `app-Zse9y4ZN.js`, manifest `ef8b9545…`; no separate stale-manifest activation or unrelated source staging.

## 14. Effective-default Setup readiness correction (2026-10-23)

- [x] 14.1 Trace the reported Critical badge against live read-only institution/cycle data, effective typed defaults and seeded active template versions; record design§13 and a fail-before regression.
- [x] 14.2 Replace override-count readiness with current scoped effective-policy validity and use the same checks for the card and Setup diagnostics; remove the unconditional scanner-health claim without changing delivery or policy data.
- [x] 14.3 Verify default/custom/optional-disabled, invalid, foreign and historical state boundaries in isolated Compose; exercise actual public Setup and update HANDOFF/master with observed proof and limits. Public1440px/390px badges are Ready; overrides remain null, no reseeding/policy Save/asset rollout. Focused18 distinct passing cases across the two owners, scoped Pint and both OpenSpecs passed; no provider-health or Kit-mode claim.
