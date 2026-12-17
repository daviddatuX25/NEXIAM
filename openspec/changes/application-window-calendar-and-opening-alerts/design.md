## Context

**Status: live under founder-authorized feature-only release, with private and public acceptance evidence.** [HANDOFF§6](HANDOFF.md) records commits, backup/preservation vectors, schema/templates, runtime flags, adopted assets, live flows and limits. This remains the single owner of the connected change; upstream contracts and other agents' work are preserved.

Planning baseline before this implementation (not a claim that these files remain unchanged):
- `system/resources/js/Pages/Setup/Cycles.svelte` retains table/cards and separate Create/Edit, with explicit Activate/Deactivate. Its only date input today is a formatted label from `AcademicCycleController::cycles`; the calendar needs structured data, not parsing that label.
- `system/app/Http/Controllers/Setup/AcademicCycleController.php::requireCycleSetup` permits `setup.cycles.manage` OR `setup.institution.manage` for the current institution. Neither grants access to subscriber email addresses.
- `system/app/Setup/Actions/UpdateAcademicCycle.php` currently mirrors entered application dates into cycle `opens_on`/`closes_on` and primary-window start-of-day/end-of-day timestamps. The UI has no separate academic-year-bound fields. A plan that always rejects extensions beyond the current cycle close would make ordinary extension unusable on these records.
- `system/app/Admission/Queries/CurrentIntakeQuery.php::forInstitution` requires same-institution active cycle, inclusive cycle dates, a published window containing now, and designated published privacy policy. Active is not synonymous with accepting applications.
- `system/app/Notifications/NotificationIntentDispatcher.php` currently accepts only User/ApplicantIdentity; adding anonymous recipients requires an explicit closed-union extension across rendering, worker, validity, projection and operations, not merely one model and a mail call.

Read-only public browser observation on 2026-10-23: `/setup/cycles` redirected to expired-session login; authenticated staff layout was not runtime-verified. `/apply` remained blank with `each_key_duplicate` in the served Apply asset. Homepage rendered desktop and 390px, with Apply CTAs and an open-period message. No closed-state live proof, subscriber flow, provider delivery or production write is claimed. Fix the Apply crash through its owning intake/catalog path before this feature's acceptance; do not guess at or delete duplicate data.

## Goals / Non-Goals

**Goals:** subtle existing-page enrichment; precise deadline and availability semantics; consent-based next-opening email; usable staff inspection; safe prefill; durable recovery through the current architecture.

**Non-Goals:** admissions priority/reservations, applicant creation at signup, marketing subscriptions, general broadcasts, SMS/push/browser permission prompts, general notification settings, new navigation module, calendar drag-to-edit, automatic extensions, catalog deduplication, history rewrites or production rollout during planning.

## Decisions

### 1. Vocabulary and single availability authority

Call the public feature **Application opening alerts** and staff action **View opening-alert signups**. Do not call it the existing examination Waitlist Pool. A signup reserves nothing and is not an AdmissionAttempt, ApplicantIdentity, ApplicantAccount or User.

Keep `CurrentIntakeQuery` as acceptance authority. Extend its read-side projection, or a shared sibling using the same predicates, with safe reason codes (no active cycle, upcoming, ended, unpublished, policy unavailable) and effective window identity/timestamps. Homepage, public header/mobile/footer CTAs, `/apply`, scheduler, and send-time validity must agree. Reads never create receipts, transition windows or dispatch mail. Do not infer eligibility from `is_active` alone. Keep existing deterministic multiple-window selection and show which window is selected; never bulk-extend all windows.

### 2. Calendar below the existing list

Keep existing header, list/cards, row actions and Create/Edit pages. Below the list add one bounded section: academic year + semester, application availability badge, exact opening/deadline including timezone, monthly grid, compact previous/next-month and Today controls. Default to this month while within the period, otherwise the nearest opening/closing month; span styling continues across week/month boundaries. Opening, deadline and Today are distinguishable by text/shape, not color alone. Render published application spans distinctly from unpublished windows; active cycle's primary window is the extension target and must be labeled if not the currently selected public window.

No active cycle: meaningful empty panel, no fabricated month events or extension action. Missing dates/unpublished/expired periods have distinct messages. Calendar is display-only; navigation does not change dates. Use date-only institution-timezone day keys and structured ISO instants, never browser-timezone slicing or formatted-label parsing. One 7-column month remains readable at 390px with concise cells and full date text outside the grid. Reuse existing kit buttons/dialogs/tokens; no new calendar dependency unless existing primitives prove insufficient.

Reuse assessment: `system/resources/js/Components/applicant/MonthGrid.svelte` provides Monday-first month geometry/navigation, but its current day buttons, disabled states and labels are slot-booking-specific. Reuse compatible date geometry/kit styling; do not feed fake available slots to make a span calendar work or regress applicant scheduling consumers.

Timezone prerequisite: `system/config/app.php:75` hardcodes UTC, while `CurrentIntakeQuery` uses the application clock/date and current Setup writes append literal `00:00:00`/`23:59:59`. Therefore “institution timezone” above is a target contract, not a verified runtime facility. Before code, establish the existing stored-date interpretation and shared formatting utility. Recommendation for this scoped cut is preserve current authoritative UTC instants, label UTC explicitly and convert display consistently, rather than silently reinterpret old dates or change global application timezone. If the founder requires Manila-local cutoff instead, approve an explicit coordinated intake/date conversion contract with boundary regression evidence; do not shift historical timestamps as part of this feature.

A quiet **View opening-alert signups (N)** trigger sits in the section header only for authorized staff. Fetch addresses lazily on opening, never ship a hidden email list to every cycle viewer.

### 3. Extension is an explicit command

Proposed `POST /setup/cycles/{cycle}/application-window/extend`, controller/FormRequest adapter into `ExtendApplicationWindow` in Setup. Proposed request: exact window ID, positive integer days, expected cycle/window baseline (including old deadline/status), request UUID and short reason. Server derives all dates; client supplies neither destination date authority nor institution/actor.

Dialog offers +1, +3, +10 and Custom days. Show **old deadline → new deadline**, timezone, total added calendar days, any linked cycle-bound change, and a single **Confirm extension**. Add days to the existing deadline, not to today's date; preserve the local closing time. Validate integer/overflow/database range. No hidden arbitrary business cap; calculate legal range from supported dates and approved bounds. Disable duplicate submission, preserve input on error, show inline stale conflict with Refresh rather than silently applying to a newer deadline.

Reauthorize the current institution and existing cycle-management capability inside the Action. Lock in the existing institution→cycle→window order; verify the exact target is still active, published and eligible under the approved temporal rule. Persist deadline/bounds, payload-bound idempotency receipt and old/new/reason audit atomically. Exact replay returns original receipt, mismatched payload rejects, concurrent stale commands return conflict with no extra extension/audit. Freeze action target and baseline, never resolve another newly active cycle at commit.

**Founder-confirmed date coupling:** preserve the existing mirrored-date behavior only when cycle close still equals the old primary-window closing date, explicitly previewing both changes. If independently bounded/multiple-window data contradict this interpretation, reject with an explanation and use ordinary Edit; do not enlarge unrelated windows or academic records. Existing window-within-cycle bounds remain enforced. Do not silently broaden UpdateAcademicCycle or its other callers as a shortcut.

Founder confirmed: quick extension applies to a currently accepting period; expired reopening remains an explicit ordinary Edit action, not an accidental side effect of +days. Activation, deactivation, publication and policy readiness remain separate. An extension while intake remains open does not send another opening alert or bulk-notify existing applicants.

### 4. Public signup and prefill

When intake is unavailable, retain public branding, existing unavailable explanation, FAQs/inquiry and portal link. Add a small email-only panel: **Get an email when applications open**, email input, unchecked purpose-specific consent, privacy link, **Notify me**. Copy states this does not submit an application or reserve a place. Do not reuse affirmative application/privacy consent as alert consent, nor imply a known opening date when none is published.

Recommended double opt-in: submit → generic confirmation screen → verify mailbox → subscribed. Duplicate/unsubscribed-address responses must not disclose whether someone is registered. Rate-limit by IP and privacy-safe address key, bound resends, CSRF/validation and expiry; never send repeated unbounded verification messages. If availability changes while submitting/verifying, return a safe **Applications are open—start your application** state with editable email rather than waiting indefinitely for another transition.

Same-browser prefill is optional and explicitly requested, not assumed persistent PII: offer **Remember this email on this device**, unchecked on shared devices. Store only after opt-in, set expiry, allow Forget; avoid cross-account/session overwrites and never override user-edited email or a recovered intake draft. No persistent email storage without that opt-in. Cross-device email CTA uses an opaque, scoped, expiring handoff; resolves to an editable email field only, not login or verification bypass. No email in URL, analytics, referral headers or logs. Clear handoff URL by redirect after server-side session binding. Forwarding an email must not expose application data or authenticate its recipient.

### 5. Additive data model, not applicant scaffolding

Proposed names, finalized against actual schema before migrations:

- `application_opening_subscriptions`: ID, institution FK, normalized email plus existing-safe display email handling, purpose consent timestamp/text version, verification timestamp, unsubscribe timestamp, terminal consumed/expired timestamp, state version, created/updated. Unique institution+normalized email; one pending consent generation per address, not duplicate registrations. No hardcoded cycle FK: signup must work with no active or future cycle. Explicit resubscribe rotates generation without reviving old grants or receipts.
- Separate hashed, purpose-bound, expiring verification/handoff token records (or reuse a proven existing token primitive); token generation, consumption and supersession are atomic. GET from an email scanner must not subscribe/unsubscribe/consume a one-time token: confirmation page + explicit POST mutation. Secure queued token delivery needs encrypted durable handoff, not raw token in ordinary notification JSON/audit. Encryption/key-loss/expiry behavior must be implemented, not a placeholder.
- `application_opening_occurrences`: immutable institution/cycle/window binding, availability generation/observed-at, source correlation and delivery cutoff; unique logical occurrence. A reconciler records a new occurrence only for a supported genuine opening, not each polling tick.
- `application_opening_alert_receipts`: subscription ID + consent generation + occurrence FK + unique key, outbox delivery reference/state and timestamps. Prevent duplicate scheduling, define one-shot consumption independently of provider delivery, and retain retry evidence; failed delivery does not silently become a new subscription.

Recommended lifecycle: one verified signup gets the **next actual intake opening**, then is consumed, not annual marketing enrollment. Unsubscribe cancels pending unsent work immediately. Proposed expiry: unverified token 24h; unverified row cleanup after 7 days; verified unconsumed signup expires after 12 months; subscriber address removed 90 days after consumption/unsubscribe/expiry, retaining only policy-permitted redacted receipts. These are proposed operational defaults, not an invented approved retention policy: reconcile with GF-08 before enabling collection; document the approved durations in implementation tasks. Do not cascade-delete delivery/audit history or retain raw email indefinitely inside frozen payloads after subscription erasure.

### 6. Real opening, durable fan-out and shared delivery

Use a scheduled bounded reconciler plus after-commit wakeups from existing availability-changing actions. Clock crossing, manual activation, window publication/date edits/extensions/reopening and restored designated-policy readiness all need reevaluation. Source event wakes work; `CurrentIntakeQuery` decides actual availability. No email at activation if the period starts next week or the privacy policy is missing. Scanner downtime catches up only while the target intake is still available; it must not announce an already-closed period.

Create the occurrence and chunked recipient claims atomically with durable progress; recover dispatch/enqueue failures on later scans. Lock subscription generation and recheck verified/not-unsubscribed/not-expired, eligibility at opening/catch-up and receipt uniqueness. Signup occurring while already open must receive the direct Apply path, not be accidentally included in old fan-out. Define ordering with opening timestamp and claim-time readiness; verification during an open period routes directly to Apply. Avoid holding an institution lock throughout a whole mailing list.

Extend the existing server-owned recipient union with exactly `ApplicationOpeningSubscription` (mail-only). Audit every current User/ApplicantIdentity type assumption: dispatcher, recipient context/template resolver, worker/channel routing, business validity, practice safety, delivery schema constraints, operations projection/redaction and retention. Unknown types remain fail-closed. Create real template families for verification and intake-opening notices with institution identity, year/semester, current deadline, Apply CTA and unsubscribe; no Applicant No or fake account. Reuse `NotificationIntentDispatcher`, `NotificationDelivery`, `ProcessNotificationDelivery`, configured transport, immutable template snapshots and existing retry machinery. Anonymous recipients have no bell/in-app/push rows.

Send-time validity rechecks current institution/effective intake, the exact subscription generation and consent state. Changed deadline content must not falsely announce obsolete dates: supersede stale unsent content through ordinary occurrence/version semantics, never rewrite sent snapshots. Suppress stale closed/foreign/unsubscribed work with truthful reason; leave one-shot signup eligible for a later genuine opening if no opening notice was accepted and policy allows. Never auto-resend a provider-unknown outcome. Deduplicated intent is achievable; exactly-once external email is not promised. Mail transport acceptance, browser visibility and human receipt remain different.

### 7. Staff visibility and authorization

Subscriber inspection uses current `setup.institution.manage` plus current institution **and Registrar office** scope, freshly evaluated by GF-21. The planned `registrar.setup.manage` key is deprecated and stripped by the existing capability seeder; it is not reintroduced. Bare cycle management, institution setup in another office, applicant-view access, and Guidance access do not reveal subscriber addresses or counts. This is a resource-specific use of current institutional setup authority, not a new role grant, export, broadcast or notification retry permission.

Centered existing-kit dialog with server pagination (15 rows), bounded search and status filters, email, signup/verification dates and truthful alert state. States: loading, no signups, filtered-empty, denied, fetch failure/retry and narrow-screen overflow. Escape closes, focus traps/restores to trigger, title/description are announced. No automatic export, delete, subscribe-other-person, resend-all or bulk mail button. Delivery detail links only to the already scoped Admissions desk; this feature grants no operational retry authority. Audit protected inspection using existing access-event conventions, without duplicating email into audit payload.

### 8. Implementation and proof sequence

1. Resolve §9, approved retention/notice, exact legacy/FR/story/UI trace; isolate Apply crash repair ownership. No code with missing authority.
2. Calendar/query + extension full path with concurrency/idempotency proof; preserve ordinary list/Create/Edit and other windows.
3. Subscription/verification/unsubscribe/prefill full path using real DB/secure token handoff/common mail delivery. No fake recipient implementation.
4. Opening reconciler/occurrence/chunked claims and mail-only recipient/template/operations integration; cover every availability-changing path.
5. Staff dialog + all homepage CTA variants; end-to-end private Compose verification, acceptance and source rollout handoff.

Use isolated disposable runtime/database/storage/Mailpit, verified actual Laravel connection before tests. Never reset/reseed shared `nexiam`, publish assets or send external test mail. Focused behavioral tests: temporal boundaries/timezone/multiple windows; permission/foreign-resource denial; two stale extension submissions and exact replay; consent/duplicate/verify/unsubscribe/expired tokens; clock-trigger + activation + readiness catch-up; duplicate scheduler and worker failure; cancellation-before-send; token email prefill without login or draft overwrite; subscriber union denial from bell/push and private projections. Browser exercise at desktop and 390px, light/dark, keyboard: list→calendar→confirm→reload, closed homepage→signup→Mailpit verify→clock opening→email→prefilled Apply, unsubscribe race, staff dialog pagination. Observe provider acceptance only from Mailpit, not human receipt. Add developer-ready synthetic fixtures and exact recreate commands/logins to HANDOFF without touching public data.

## Risks / Trade-offs

- Tiny public UI hides substantial lifecycle/security work → complete recipient union, consent and scheduled-opening seams, not a direct Mail shortcut.
- Existing cycle/window dates are coupled → founder approval of explicit mirrored extension required; never silently extend unrelated academic bounds.
- Anonymous signup can be abused → recommended mailbox confirmation and bounded resend; added friction is intentional.
- One-shot signup can outlive a particular cycle → institution-level scope with approved expiry, no perpetual marketing.
- Shared-device prefill can leak email → explicit remember opt-in and clear/expiry, otherwise opaque email link only.
- Existing Apply crash prevents acceptance → record exact observation and complete bounded owning-path repair before feature sign-off.
- Delivery snapshots can preserve PII beyond subscriber deletion → approve and implement retention across outbox/templates/tokens, not merely delete a subscriber row.

## 9. Founder Decisions and Remaining Implementation Gates

Founder confirmed in the planning clarification round, 2026-10-23:

1. **Extend both matching dates:** quick extension moves the mirrored cycle/application close dates together, with explicit before/after confirmation; independently bounded data requires ordinary Edit.
2. **Open periods only:** quick extension does not reopen an ended period. Reopening remains an explicit Edit operation.
3. **Next opening only:** a signup covers one actual opening, not every future cycle.
4. **Confirm email first:** mailbox ownership confirmation is required before opening-alert eligibility.

These decisions supersede recommendation/provisional wording for these four choices elsewhere in this draft. Remaining gates: approved subscriber-read resource mapping under GF-04/GF-21, purpose-specific notice and retention/erasure contract, timezone/storage interpretation, the Apply rendering prerequisite, and explicit implementation authorization. No code, migration or deployment is authorized merely by answering product-policy questions.

## 10. Implementation authorization — 2026-10-23

Founder explicitly requested execution of this plan, including templates, developer seeds and robustness/rate limits, while preserving concurrent live/source work. Use the four confirmed product choices, UTC-preserving date arithmetic and §5's bounded controlled-development retention defaults with GF-08 hold protection. Source reconciliation replaces the retired planned permission with current `setup.institution.manage` plus institution/Registrar-office scope. Synthetic fixtures explicitly grant current capabilities only to their named fictional staff; no real-user grants or role-helper definitions are changed.

Source-mounted public safety: `APPLICATION_OPENING_ALERTS_ENABLED` defaults false. A fully implemented feature is enabled only in the isolated acceptance runtime until additive migration, canonical template provisioning, institutional privacy/notice and real-holder mapping have been explicitly cleared. Disabled signup returns setup-unavailable rather than fake success; ordinary existing pages do not query unmigrated subscription tables. Calendar/date extension need no subscription migration. Public DB/schema writes, source commits and asset activation are not authorized by this execution request.

The owning proposal/spec/task artifacts remain the build contract; their prior “planning-only” status is superseded for source implementation by this authorization, not for deployment. Real acceptance evidence is recorded in HANDOFF after execution, not inferred from code or synthetic fixtures.

## 11. Live authorization and scoped operation — 2026-10-23

Founder explicitly requested granular commits and live application, then reinforced feature-only scope. That request supersedes the earlier deployment hold in §10. HANDOFF§6 records actual execution, not inferred completion.

The actual existing public scheduler targeted a different database; activation therefore adds a dedicated public opening-alert scheduler. `APPLICATION_OPENING_ALERTS_SCHEDULER_ONLY=true` registers only reconciliation, daily purge and mail-only `notifications:recover-deliveries --opening-alerts-only`. Default scheduling/recovery remains unchanged elsewhere. The canonical provisioner accepts an optional slug allowlist so feature bootstrap never fills other missing families.

Live app/queue/scheduler preserve the previous image/key/provider context; only these services enable opening alerts. Public request diagnostics are disabled and app access output is quiet so consent URLs are not captured. The main `.env`, existing grants, admission dates, applicant records, other pending migrations and unrelated services remain unchanged. Matching assets were concurrently published and adopted as-is, not restored or overwritten. Existing public intake is open, so the ordinary Apply form remains the correct visible state; closed-state mail signup/full delivery was already exercised privately and will follow actual availability.

No public demo seeding or test message was sent. Live SMTP authentication succeeded; human recipient delivery, institutional certification and a clean unrelated full suite are not claimed. Backups and non-destructive feature-flag rollback are recorded privately and in HANDOFF.
