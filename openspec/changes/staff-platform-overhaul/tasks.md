# Tasks: Staff Platform Overhaul

## Phase 0 — Authorize and freeze the unified execution contract

- [ ] P00: Authorize and freeze the unified execution contract <!-- id: P00 -->
  - [ ] P00.1 Create the sole owning change and record the three founder tracks, inherited evidence, exact route/payload/units, state transitions, and security ownership. <!-- id: P00.1 -->
  - [ ] P00.2 Trace legacy Admin/Users Index/Create/Edit and controller behavior to disposition, FR-076, BR-012, CAP-029/030, named existing security/UX contracts, stories, states, audit/idempotency, and acceptance. <!-- id: P00.2 -->
  - [ ] P00.3 Record two-minute warning, browser preference scope, non-additive extension, remembered-token anchor, missing-proof reauthentication, and request-admission cutoff. <!-- id: P00.3 -->
  - [ ] P00.4 Complete strict OpenSpec validation and ensure no unresolved authz/scope decision reaches implementation. <!-- id: P00.4 -->

## Phase 1 — Foundations

- [ ] P10: Canonical office taxonomy and assignment boundaries <!-- id: P10 -->
  - [ ] P10.1 Enforce central-office null department/empty program invariants in create/update and active actor-scope construction, including Dean relationship derivation. <!-- id: P10.1 -->
  - [ ] P10.2 Allowlist office/program inputs; validate academic assignment against active same-institution programs only for `office=program`. <!-- id: P10.2 -->
  - [ ] P10.3 Resolve support edit role omission and office-derived Guidance/Registrar support-role consistency without making support roles pickable. <!-- id: P10.3 -->
  - [ ] P10.4 Preserve ordinary institutional capability access, restrictive program-office authorization, existing transaction/audit/delegation behavior; add assignment scope tests for direct Action calls and requests. <!-- id: P10.4 -->

- [ ] P11: Unified staff MFA policy <!-- id: P11 -->
  - [ ] P11.1 Remove local/testing bypass and implement forced/program/central policy precedence once. <!-- id: P11.1 -->
  - [ ] P11.2 Include `institutional_admin` in `enforced_roles`; reconcile misleading unused exemption configuration. <!-- id: P11.2 -->
  - [ ] P11.3 Cover central roles, Program Head/Dean exemptions, forced program staff, malformed offices, and enrolled-exempt challenge behavior. <!-- id: P11.3 -->
  - [ ] P11.4 Verify local/testing/production policy parity and that MFA does not grant HR authority. <!-- id: P11.4 -->

- [ ] P12: Atomic lease persistence and duration primitives <!-- id: P12 -->
  - [ ] P12.1 Add portable `staff_session_leases` migration/model keyed by HMAC session digest, with immutable shift timestamps, bounded idle deadline, preference, and safe projection. <!-- id: P12.1 -->
  - [ ] P12.2 Implement establish, renew, preference update, explicit extension, and revoke primitives with row lock and expired/mismatched-lease denial. <!-- id: P12.2 -->
  - [ ] P12.3 Register standard model pruning and daily scheduler for expired security-state rows. <!-- id: P12.3 -->
  - [ ] P12.4 Test configure/preference/activity/extension arithmetic, 15/30/60 values, clipped grant, non-additivity, immutable anchor, expiry equality, safe serialization, and pruning. <!-- id: P12.4 -->

- [ ] P13: Auditable Require MFA command <!-- id: P13 -->
  - [ ] P13.1 Add empty-body typed request and `RequireStaffMfa` action, freshly checking the target using existing personnel ceilings. <!-- id: P13.1 -->
  - [ ] P13.2 Lock target/security/profile state; set forced MFA; invalidate stale epoch/remember/attempt/voucher state through approved mechanisms; append audit. <!-- id: P13.2 -->
  - [ ] P13.3 Keep repeated force idempotent; do not change roles or reset enrolled factors. <!-- id: P13.3 -->
  - [ ] P13.4 Test HR authorization, Admin Lead denial, office/rank/foreign/self boundaries, enrolled targets, invalidation, no-op, and audit rollback. <!-- id: P13.4 -->

- [ ] P14: Optional profile MFA enrollment domain flow <!-- id: P14 -->
  - [ ] P14.1 Add authenticated first-enrollment begin/confirm Actions, distinct from re-enrollment and account setup. <!-- id: P14.1 -->
  - [ ] P14.2 Bind `mfa_profile_enrollment` attempts to actor/session, security/factor generation, purpose/phase, and expiry. <!-- id: P14.2 -->
  - [ ] P14.3 Atomically consume valid proof, establish factor/recovery state, invalidate stale authentication, and return recovery codes once; retain existing replacement protections. <!-- id: P14.3 -->
  - [ ] P14.4 Test exemption, wrong proof, existing factor, expiry/staleness, replay, concurrency, one-time codes, audit rollback, and rejection by login/setup finalizers. <!-- id: P14.4 -->

- [ ] P15: Frontend lease and preference interface <!-- id: P15 -->
  - [ ] P15.1 Add typed lease projection/parser, seconds-to-milliseconds conversion, and generation-fenced request helpers. <!-- id: P15.1 -->
  - [ ] P15.2 Implement allowlisted per-staff-browser timeout preference and same-origin confirmed-lease synchronization with blocked-storage fallback. <!-- id: P15.2 -->
  - [ ] P15.3 Expose subscribe/get/set preference and confirmed lease interfaces without optimistic deadline mutation. <!-- id: P15.3 -->
  - [ ] P15.4 Test malformed values, 15/30/60 allowlist, storage exceptions, identity isolation, stale generation, confirmed cross-tab state, and contract fields/CSRF. <!-- id: P15.4 -->

## Phase 2 — Personnel, identity, and session adapters

- [ ] P20: Personnel backend projection and adapters <!-- id: P20 -->
  - [ ] P20.1 Update personnel filters/projections with canonical academic-null fields and eagerly loaded safe MFA status/permissions. <!-- id: P20.1 -->
  - [ ] P20.2 Expose Require MFA and existing voucher/delegation visibility without giving `institutional_admin` HR privileges. <!-- id: P20.2 -->
  - [ ] P20.3 Wrap assignment and requested/derived-role synchronization in one outer transaction; retain existing Actions and protections. <!-- id: P20.3 -->
  - [ ] P20.4 Test filters independently enforced server-side, MFA states/permission combinations, support saves, permanent-role rejection/rollback, no secret projection, bounded queries, and lifecycle regressions. <!-- id: P20.4 -->

- [ ] P21: Profile MFA HTTP adapters <!-- id: P21 -->
  - [ ] P21.1 Add safe profile MFA status and first-enrollment begin/confirm adapters using P14 Actions and existing QR rendering. <!-- id: P21.1 -->
  - [ ] P21.2 Validate current-password/code fields; return no-store responses and deliberate reauthentication outcomes. <!-- id: P21.2 -->
  - [ ] P21.3 Preserve existing re-enrollment/recovery/password/provider/email routes and stronger proofs. <!-- id: P21.3 -->
  - [ ] P21.4 Test exact JSON/error/no-store shapes, staff self-scope, one-time codes, separation from re-enrollment, and existing MFA-reset/recovery behavior. <!-- id: P21.4 -->

- [ ] P22: Authentication, remember, middleware, and session API integration <!-- id: P22 -->
  - [ ] P22.1 Establish leases at the successful authentication finalizer; integrate password, bound Google, TOTP/recovery, approved setup, and trusted remembered restoration. <!-- id: P22.1 -->
  - [ ] P22.2 Implement bounded n2 remember claims and carry verified remembered human-interaction anchor through `StaffAuthenticationProof`; preserve secure multi-workstation recaller behavior. <!-- id: P22.2 -->
  - [ ] P22.3 Enforce current lease/generation in staff middleware; project only safe lease fields; reject missing legacy lease/n1 token and require reauthentication without legacy anchor hydration. <!-- id: P22.3 -->
  - [ ] P22.4 Implement typed keepalive/explicit extension and read-only status adapters; revoke current lease on explicit logout/security rejection; keep staff presence separate. <!-- id: P22.4 -->
  - [ ] P22.5 Cover authentication paths, stale/missing lease, token length, eight-hour ceiling, link/unlink retained-session behavior, all error units, and prove notification/navigation polling leaves lease unchanged. <!-- id: P22.5 -->

- [ ] P23: Developer seed parity and genuine authentication fixtures <!-- id: P23 -->
  - [ ] P23.1 Remove central academic scope from normal/messaging/consultation seed manifests while preserving academic heads/deans and historical academic fixtures. <!-- id: P23.1 -->
  - [ ] P23.2 Seed synthetic central demo/test identities with genuine confirmed MFA in local/testing only; preserve real passwords/factors on reseed. <!-- id: P23.2 -->
  - [ ] P23.3 Add explicit factor-fixture helper; do not auto-enroll through `actingAs`; arrange true TOTP proof in sensitive tests and explicit unenrolled state in ingress tests. <!-- id: P23.3 -->
  - [ ] P23.4 Establish simulated lease/generation once in test auth context; never restamp after security mutation. <!-- id: P23.4 -->
  - [ ] P23.5 Add stable enrolled/pending/exempt/forced personas, dependent fixtures, and tests for idempotent seed, preserved factor, central/academic scope, real-factor integrity, and non-restamping. <!-- id: P23.5 -->

- [ ] P24: Personnel interface and form correction <!-- id: P24 -->
  - [ ] P24.1 Implement one primary row CTA and accessible ellipsis overflow in table/card modes; retain each authorized delegation/lifecycle action. <!-- id: P24.1 -->
  - [ ] P24.2 Use canonical Test Administrator and meaningful designations; remove redundant Access display. <!-- id: P24.2 -->
  - [ ] P24.3 Hide/reset academic filters and form choices for central offices while preserving URL filters/chips and separate Create/Edit journeys. <!-- id: P24.3 -->
  - [ ] P24.4 Omit support role key on edit; open existing VoucherDialog directly with `mfa_reset`; add Require MFA confirmation, busy/error/success states, and safe row refresh. <!-- id: P24.4 -->
  - [ ] P24.5 Test action visibility/count, terminology, Access removal, keyboard menu, central URL/filter behavior, form payloads, and direct reset-voucher purpose. <!-- id: P24.5 -->
  - [x] P24.6 Founder-directed mobile filter refinement: compact canvas-first two-column fields, bounded scrollable field area, separate reachable Sort/Reset footer with short-screen assistant clearance, 44px controls, preserved desktop/query behavior, and authenticated 320px/390px/short-landscape/desktop browser proof. Broader P24/P33 acceptance remains open. <!-- id: P24.6 -->

- [ ] P25: Profile MFA consumer and payload fix <!-- id: P25 -->
  - [ ] P25.1 Serialize every MFA POST payload; preserve existing recovery/re-enrollment field names. <!-- id: P25.1 -->
  - [ ] P25.2 Display Enrolled/Pending/Exempt accurately and dispatch first setup versus replacement to the correct endpoint. <!-- id: P25.2 -->
  - [ ] P25.3 Render no-store enrollment QR/recovery response, errors/conflicts, and deliberate reauthentication without losing one-time codes. <!-- id: P25.3 -->
  - [ ] P25.4 Test actual fetch bodies, optional initial setup, confirmed-factor re-enrollment, stale/error states, and retention of recovery output until deliberate exit. <!-- id: P25.4 -->

- [ ] P26: Staff-only timeout preference and shell presentation <!-- id: P26 -->
  - [ ] P26.1 Add Workstation Idle Timeout choices `15m Standard`, `30m Extended`, and `60m Desk work`. <!-- id: P26.1 -->
  - [ ] P26.2 Explicitly opt StaffLayout in; all other PreferencesMenu consumers remain hidden by default. <!-- id: P26.2 -->
  - [ ] P26.3 Use P15 per-user browser storage and server-confirmed preference; preserve theme, sound, scale, and browser-alert behavior. <!-- id: P26.3 -->
  - [ ] P26.4 Make timeout/login copy truthful for variable durations; test choices, defaults, storage fallback, no unconfirmed deadline, and unchanged existing preferences. <!-- id: P26.4 -->

- [ ] P27: Resilient idle guard and human-lease consumer <!-- id: P27 -->
  - [ ] P27.1 Consume authoritative deadlines and add warning `+15m`, `+30m`, `+1h` actions with single-flight bounded requests. <!-- id: P27.1 -->
  - [ ] P27.2 Coalesce trusted interaction heartbeat, apply saved preference once, preserve granted extension, and prevent warning/incidental interaction from renewing. <!-- id: P27.2 -->
  - [ ] P27.3 Implement resume/status GET, stale-generation fencing, confirmed cross-tab sync, and offline non-optimistic lock. <!-- id: P27.3 -->
  - [ ] P27.4 Remove global logout on cached tab-local expiry; retain deliberate logout and server-expired terminal transitions, audio, and notification fencing. <!-- id: P27.4 -->
  - [ ] P27.5 Test fake-clock presets, warning window, ceiling, trusted-event throttling, no polling/synthetic renewal, late/aborted requests, resume, tabs, generations, errors/offline, and no global logout on cached expiry. <!-- id: P27.5 -->

## Phase 3 — Routing, data cutover, and acceptance

- [ ] P30: Single-owner routing and end-to-end contract integration <!-- id: P30 -->
  - [ ] P30.1 Wire Require MFA, profile enroll begin/confirm, and read-only lease status; preserve keepalive name and voucher routes. <!-- id: P30.1 -->
  - [ ] P30.2 Apply existing personnel/staff-surface gates, CSRF, and suitable throttles; give every producer value an explicit consumer. <!-- id: P30.2 -->
  - [ ] P30.3 Resolve adapter/consumer mismatches against P00 without alternate payloads or compatibility shims. <!-- id: P30.3 -->
  - [ ] P30.4 Test route methods/names/gates, exact payload/errors, voucher continuity, applicant denial, secret exclusion, MFA purpose isolation, navigation, and session lease API; inspect staff routes. <!-- id: P30.4 -->

- [ ] P31: Audited existing-data normalization <!-- id: P31 -->
  - [ ] P31.1 Create forward-only central assignment normalization for Admin/Registrar/Guidance only. <!-- id: P31.1 -->
  - [ ] P31.2 Lock/capture prior department/program values, append chained `staff.central_scope_normalized` audit, and update in same transaction; preserve program-office rows/dean assignments. <!-- id: P31.2 -->
  - [ ] P31.3 Run read-only affected-row preflight; test repeat no-op/rollback; apply additive migration only after compatible code/fixtures. <!-- id: P31.3 -->
  - [ ] P31.4 Verify institutional Guidance/Registrar flows and academic-only consumers; add no broad grants; exercise isolated migration/data assertions and preserve shared data. <!-- id: P31.4 -->

- [ ] P32: Real PostgreSQL concurrency acceptance <!-- id: P32 -->
  - [ ] P32.1 Extend the independent-process PostgreSQL harness for lease concurrency and MFA enrollment/force serialization in an isolated database/schema. <!-- id: P32.1 -->
  - [ ] P32.2 Preserve voucher/recovery races; prove extension/activity interleaving cannot shorten, exceed ceiling, or revive a lease. <!-- id: P32.2 -->
  - [ ] P32.3 Prove Require MFA/repeated enrollment commits at most once and assert final timestamps, epochs, and audit counts; skipped tests are not acceptance. <!-- id: P32.3 -->

- [ ] P33: Compiled browser acceptance across the three tracks <!-- id: P33 -->
  - [ ] P33.1 Use dedicated synthetic P23 personas and isolated seeded Compose interface; do not bypass real authentication. <!-- id: P33.1 -->
  - [ ] P33.2 Exercise HR support edit, central/academic filters, table/card actions, MFA state/Require/reset-voucher/profile enrollment journeys. <!-- id: P33.2 -->
  - [ ] P33.3 Exercise staff-only timeout menu, warning extensions, ceiling presentation, two-tab reconciliation, and notification polling without lease renewal. <!-- id: P33.3 -->
  - [ ] P33.4 Capture 1440px/390px layout, keyboard overflow use, network responses, genuine MFA, support save, action retention, JSON payloads, and optional enrollment; server ceiling must have backend/PostgreSQL proof, not intercepted browser response. <!-- id: P33.4 -->

## Phase 4 — Developer-ready handoff and authoritative checkpoint

- [ ] P40: Developer-ready handoff and authoritative checkpoint <!-- id: P40 -->
  - [ ] P40.1 Update tasks/trace/HANDOFF with exact exercised results and independent limitations. <!-- id: P40.1 -->
  - [ ] P40.2 Record staff/applicant logins, synthetic authenticator enrollment only for demo personas, seeder prerequisites/recreation, expected starting states, and feature URLs. <!-- id: P40.2 -->
  - [ ] P40.3 Record missing-lease/n1 reauthentication and conservative shared-recaller-anchor behavior; update legacy crosswalk and master/context selected-owner pointers. <!-- id: P40.3 -->
  - [ ] P40.4 Link all required package/test/browser evidence; validate strict OpenSpec; ensure no unrun check or unrelated global failure is reported as passing. <!-- id: P40.4 -->

## Bounded amendment — Ordinary Guidance scoring grants (2026-10-19)

- [x] G1: Remove manual scoring/result preparation from ordinary Guidance Clerk and Support defaults; preserve exam scheduling and explicit Test Administrator grants.
- [x] G2: Add and apply targeted forward-only audited migration for the two inherited grants, preserving direct delegations, other roles and domain data.
- [x] G3: Prove both roles deny by default, allow after delegation/sync, deny after revoke; prove migration atomicity/idempotency and live Synthetic Guidance Support denial; record runtime and handoff evidence.

