## 1. Backend Navigation & Controllers

- [x] 1.1 Update `StaffNavigationBuilder.php` to add the dedicated `Consultation & Counselling` section, route `/consultation` to `guidance.consultation.decide`, route `/consultation/sessions` to `guidance.consultation.plan`, and move `Enrollment Eligibility` to a dedicated `Registrar & Handoff` section.
- [x] 1.2 Create `App\Http\Controllers\Consultation\ConsultationDashboardController` handling `GET /consultation` and rendering `Consultation/Dashboard`.
- [x] 1.3 Create `App\Http\Controllers\Consultation\ConsultationDecisionController` handling `POST /consultation/{attempt}/decision`.
- [x] 1.4 Update `routes/web.php` to bind `/consultation` and `/consultation/{attempt}/decision` to the new controllers and remove obsolete methods from `ReleaseController`.

## 2. Frontend Integration & Lifecycle Handoff

- [x] 2.1 Move `system/resources/js/Pages/Release/Consultation.svelte` to `system/resources/js/Pages/Consultation/Dashboard.svelte` and ensure page title/headers use "Consultation & Counselling" without banned terminology.
- [x] 2.2 In `ConsultationSessionShow.svelte`, add an "Advisory Workspace" action button for each examinee on the session roster linking to `/consultation/applicants/{attempt}`.
- [x] 2.3 Verify `ApplicantAdmissionSupport.svelte` breadcrumb and return links function cleanly back to the Daily Queue and Session Roster.

## 3. Verification & Handoff

- [x] 3.1 Run Pest test suite for staff navigation, release, and consultation routes.
- [x] 3.2 Run frontend build / type checks to confirm zero broken components or routes.
- [x] 3.3 Validate OpenSpec change with `openspec validate`.
- [x] 3.4 Produce `HANDOFF.md` with seed logins, recreate steps, and operational state evidence.

## 4. Unified Mobile Consultation Navigation

- [x] 4.1 Capture approved dock/lookup contract and legacy disposition in `MOBILE-NAVIGATION-SPEC.md`, design, and capability spec.
- [x] 4.2 Add shared mobile dock and manual-first applicant lookup dialog using the existing lookup endpoint and global scanner.
- [x] 4.3 Integrate index and detail pages, preserving desktop controls and existing decision-modal readiness behavior.
- [x] 4.4 Verify mobile layouts, lookup states, QR handoff, sticky selected tabs, and record-modal behavior; run production build.
- [x] 4.5 Update handoff and master checkpoint with exercised evidence and reproduction.


## 5. Bounded applicant lookup hardening (Track F integration)

- [ ] 5.1 Constrain both `GET /consultation/lookup` and `/consultation?q=...` to literal, minimum-two-character, accepted-applicant searches within actor institution and active practice workspace, preserving result limits and response shapes.
- [ ] 5.2 Append minimized mandatory protected-view audit evidence before either path returns applicant projections; fail closed on audit write failure.
- [ ] 5.3 Add PostgreSQL literal wildcard/backslash, scoping, minimum-length, audit payload minimization, and audit-failure regressions; apply the named lookup throttle through the Track F ingress owner.

## 6. Release Day page-opening recovery — 2026-10-15

- [x] 6.1 Reproduce authorized `/consultation` blank rendering and capture the client exception without changing authorization or domain data.
- [x] 6.2 Restore the existing shared queue sorting control import and add a page-render regression exercising walk-in sort/filter behavior.
- [x] 6.3 Verify the regression and final compiled desktop/mobile Release Day opening; record credentials, unchanged data and acceptance evidence in HANDOFF/master checkpoint. Direct assessment remains out of scope.

## 7. Release Day terminology alignment — founder-approved 2026-10-15

- [x] 7.1 Align staff Release Day queue, scheduling list/create/edit/detail/waitlist, navigation and contextual links while preserving layout, capabilities and destinations.
- [x] 7.2 Align applicant Release Day appointment guidance, booking/status/error copy and result-context wording without changing booking, encounter or result-availability conditions.
- [x] 7.3 Align registered Xiam guides, scheduling descriptions and built-in future notice presentation; preserve online consultation, actual advising and all internal identifiers.
- [x] 7.4 Execute existing focused consumer tests, compiled desktop/mobile UI and walkthroughs, scoped formatting/build and strict validation; record demo access, unchanged data, positive evidence and broader backend failures in HANDOFF/master. This does not claim green backend or full-suite acceptance.

## 8. Separate scheduling QA and navbar amendment — 2026-10-20

- [x] 8.1 Record founder's navbar-only Release Scheduling label amendment without changing routes, capabilities or Release Day session/appointment semantics.
- [x] 8.2 Exercise the rendered staff navigation and scheduling destination at desktop/mobile widths; record observed proof and limits in HANDOFF. Compiled 1440px/390px navigation, list/create CTA and booking radios exercised; no session created.

## 9. Release Day scheduling controls — 2026-10-20

- [x] 9.1 Trace existing Release Day create/reservation routes, capability/resource-scope guards, reservation evaluator state checks, and nearest legacy exam scheduling list/controller; distinguish missing UI exposure from missing route.
- [x] 9.2 Remove the localStorage/query/Easter-egg visibility gate from authorized Release Day create/edit and reservation controls; align draft-only opening row/card actions with Examination while preserving nonterminal close of an existing reservation and gate detail actions with `can_plan`.
- [x] 9.3 Add a focused frontend regression for visible staff-only and self-booking choices on session creation; record exact implementation, authorization/state boundary, test commands and unverified runtime evidence in HANDOFF.
- [ ] 9.4 Resume live reservation/open/close/detail acceptance after the concurrent `IndividualScoringReadiness` dependency is available. The final lifecycle suite fails at dependency resolution before the requested paths; preserve the documented UI proof and do not bypass readiness.

## 10. Effective-default policy readiness (2026-10-23)

- [x] 10.1 Trace the false Critical row-count check against `ConsultationPolicyResolver::forCycle` version0 Online defaults; record the bounded policy-configuration contract in design.
- [x] 10.2 Derive policy readiness from actual own active cycle and supported effective default/saved method; preserve media/session preflights, policy editor and all seed/data/authorization boundaries.
- [x] 10.3 Prove fail-before/pass-after default behavior and current/foreign/historical/method boundaries; exercise actual Setup card and record scoped verification without asserting media health. Original-definition regression failed ready/critical; corrected1/10 passed, actual public desktop/mobile Ready and original editor link verified with no policy row inserted.

## 11. Release Day scheduling integrity — founder report 2026-11-06

Owner: this change; FR-030, GF-21/GF-22. Legacy nearest scheduling `Admin/TestScheduling/{Index,Create,Edit}.svelte` and `Admin/ExamSessionController` preserve the list→Create/Edit/detail journey and staff-entered schedule. No legacy consultation scheduler exists. Preserve current institution/Guidance capability scope, optimistic locking, lifecycle eligibility, audits, notifications, booking mode, roster and no-duration policy. No historical schedule rewrite, data reset/reseed, global timezone or permission change.

- [x] 11.1 Restore actual session version in deployed and integrated list projections; actual5→null/required failure reproduced, actual5→listed5/no errors after repair. Required requests and locked stale rejection preserved; normal Publish and list-derived current/stale Cancel regressions pass.
- [x] 11.2 Normalize native campus input at Create/Update request boundary and preserve explicit-offset instants with UTC storage. Campus summary/Edit/list/calendar/detail helpers retain selected time independent of browser; no global timezone or old-row rewrite.
- [x] 11.3 Backend23/263 and frontend16 pass. Actual private before23:30→next-day07:30, after Create→read→unchanged Edit23:30 and LosAngeles390 input23:30; normal row cancellation succeeded. Offset, stale/no-mutation and nonzero-second checks retained.
- [x] 11.4 Scoped Pint/syntax/detector,135.21s exact-current-source build,574-file asset closure, additive atomic manifest publication and public hash/health200 passed. HANDOFF records current733f111f manifest, fourPHP fingerprints, credentials/recreation, rollback and public-authenticated-mutation/physical-device limits; previous Apply and shared runtime/data preserved.
