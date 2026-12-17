## 1. Access authority and scope

- [x] 1.1 Map current office inquiry callers, capability grants, principal/profile/identity relations, practice-workspace bindings and active-cycle resolution; record exact reuse/disposition and all relevant scope tests.
- [x] 1.2 Add `OFFICE_INQUIRY_HANDLE` helper grants for Registrar support-counter ops and Guidance counselor/clerk/support; add `APPLICANT_OFFICE_INQUIRY_USE` to applicant capability grants without introducing role middleware authority.
- [x] 1.3 Refactor `ApplicantOfficeInquiryAccess::actor()` to fresh-load and fail closed for invalid/dual-surface principals, validate the applicant identity or active scoped staff profile, call `CapabilityAuthorizer::decideFresh()`, and attach only the in-memory compatibility relation where required.
- [x] 1.4 Replace demo-actor-table subqueries in applicant eligibility and office staff lookup with linked-account capability checks and scoped `staffProfile` discovery; preserve fixture-set office actor bindings, institution/office/cycle limits and opaque denial.
- [x] 1.5 Add regression coverage for all granted helper groups, revoked/missing capability, absent demo actor, stale/invalid/dual-surface actors, linked applicant eligibility, office/cycle/institution isolation and practice-set binding.

## 2. Unified two-pane Messages presentation

- [x] 2.1 Trace legacy list/detail interaction, current staff inquiry UI, applicant Messages group UI and state contracts; record route, page-state, capability, failure and mobile behavior before altering pages.
- [x] 2.2 Define shared presentation contracts for list/detail, selected IDs, loading/empty/denied/error/reconnect states and group-local URL/search/cursor state without merging domain adapters.
- [x] 2.3 Integrate the two-pane shell on `/staff/inquiries` and `/applicant/admission-support`; retain office and case-specific resolver, pagination, snapshot/cursor, write and read protocols.
- [x] 2.4 Ensure only authorized group metadata is projected; fetch selected transcript only after fresh exact-domain authorization; reject ambiguous/cross-domain selection without fallback.
- [x] 2.5 Add responsive list/detail navigation and group-isolation coverage at desktop and narrow viewport sizes; verify existing case and office journeys remain separately addressable.

## 3. Badge projection and components

- [x] 3.1 Inspect existing case message read-watermark, program-support message, office inquiry read-state and navigation contracts/indexes; define bounded aggregate queries against those canonical sources.
- [x] 3.2 Implement `MessagingBadgeProvider` with per-domain fresh authorization, efficient bounded grouped unread counts, self-sent exclusion and stable `case_threads`, `program_support`, `offices` groups.
- [x] 3.3 Implement `NavigationBadgeProjector::forUser()` with version, opaque scoped context key, deterministic SHA-256 revision, ISO timestamp, count/null item semantics and zero-filled group counts for authorized groups.
- [x] 3.4 Assign stable `key` and optional `badge_key` to navigation items; use `messages` for `/staff/inquiries` and `messaging` for the applicant admission-support entry.
- [x] 3.5 Implement reusable accessible `<NavBadge />` supporting `count` and `dot`; apply it consistently to StaffLayout, ApplicantLayout and Messages group tabs.
- [x] 3.6 Test query bounds/authorization, self-sent exclusion, no-unread payload, per-group aggregation, stable/changing revisions, context isolation and accessible badge rendering.

## 4. Single notification-spine pulse

- [x] 4.1 Add notification projection revision from unread count, latest visible delivery ID/created/read times and workspace ID; preserve body-free projection and visibility rules.
- [x] 4.2 Make staff navigation and navigation badge shared props lazy, keep badges null for non-user principals, and ensure unrequested notification props do not invoke delivery reads or read audits.
- [x] 4.3 Implement `realtimePulse.svelte.ts` with idempotent initialization, subscription lifecycle, revision baselines, one coalesced 30-second partial reload for `notifications`/`navigation_badges`, visibility/online pause, focus/online reconciliation and 401/419 stop.
- [x] 4.4 Initialize the shared pulse in both authenticated layouts and connect notification/messaging revision subscriptions without creating a second polling loop.
- [x] 4.5 Add `UserAttentionUpdated` after-commit event seam on `private-user.{userId}` with only domains, workspace ID and opaque revision; connect existing Echo only when already available and preserve REST fallback.
- [x] 4.6 Cover coalescing/non-overlap, initial baseline suppression, revision-change notifications, unsubscribe, hidden/offline pause, focus/online resume, session expiry and transaction rollback/after-commit event semantics.

## 5. Acceptance, handoff and integration

- [x] 5.1 Coordinate and record accepted ownership handoffs for shared capability/access, messaging, notification, shared-prop, route, navigation and layout files before edits; re-read sources at execution.
- [x] 5.2 Run the focused backend/frontend, authorization, query, browser and responsive acceptance suites after integration; record exact commands and outcomes in HANDOFF (do not claim unrun checks).
- [x] 5.3 Provide a developer-ready additive demo fixture with staff/applicant credentials, recreate/reset-safe commands, expected starting state and feature URLs; document limitations and never reset shared data.
- [x] 5.4 Update this task list and HANDOFF with implemented file paths, observed evidence, unresolved gates and the exact verification still required; claim completion only after all acceptance criteria pass.