# Design: Consultation Lifecycle & Navigation Cohesion

## Context

The NEXIAM system models the full university admissions process as a 7-stage operational pipeline:
1. Configuration & Setup
2. Admissions Intake & Verification
3. Exam Scheduling
4. Examination Day & Monitoring
5. Result Preparation (5a Scoring, 5b Result Document Preparation & Printing)
6. Consultation & Counselling (6a Session Scheduling, 6b Advisory Hub & Workspace)
7. Post-Admission Handoff (Enrollment Eligibility)

## Goals / Non-Goals

### Goals
- Resolve the sidebar visibility defect in `StaffNavigationBuilder.php` by properly gating `/consultation` with `guidance.consultation.decide` and `/consultation/sessions` with `guidance.consultation.plan`.
- Separate Consultation & Counselling into its own primary sidebar section.
- Re-order sidebar sections to mirror the operational lifecycle: Admissions -> Assessment -> Consultation & Counselling -> Registrar & Handoff -> Reports -> System.
- Decouple `ReleaseController.php` by creating dedicated `ConsultationDashboardController` and `ConsultationDecisionController` in the `App\Http\Controllers\Consultation` namespace.
- Move `system/resources/js/Pages/Release/Consultation.svelte` to `system/resources/js/Pages/Consultation/Dashboard.svelte`.
- Enhance `ConsultationSessionShow.svelte` with direct action links to the one-on-one Advisory workspace (`/consultation/applicants/{attempt}`).
- Strictly prohibit and eliminate the term "triage" across all affected components, views, and routes.

### Non-Goals
- Changing the underlying database schemas or migration tables.
- Rewriting the TabFM inference worker or scoring conversion engine.
- Re-architecting Spatie roles (GF-21 CapabilityAuthorizer remains the sole decision authority).

## Decisions

1. **Navigation Sectioning in `StaffNavigationBuilder`**:
   - `Admissions`:
     - Applications (`/admissions` with `registrar.applications.view`)
     - Exam Scheduling (`/exams/sessions` with `examSessionManagementCapabilities()`)
   - `Assessment`:
     - Exam Monitoring (`/exams/monitoring` with `canMonitor()`)
     - Scoring (`/grading` with `guidance.scoring.manual`)
     - Result Documents & Printing (`/release` with `guidance.results.release` or `guidance.results.prepare`)
   - `Consultation & Counselling`:
     - Daily Queue (`/consultation` with `guidance.consultation.decide`)
     - Session Scheduling (`/consultation/sessions` with `guidance.consultation.plan`)
   - `Registrar & Handoff`:
     - Enrollment Eligibility (`/registrar/enrollment-eligibility` with `registrar.enrollment.eligibility`)
   - `Reports`:
     - Reports (`/reports`)
   - `System`:
     - Setup, Imports, Knowledge, Staff Directory, Audit Log

2. **Controller Decoupling**:
   - `ConsultationDashboardController`:
     - Method `index()`: serves `/consultation`, renders `Consultation/Dashboard`.
   - `ConsultationDecisionController`:
     - Method `store()`: handles `POST /consultation/{attempt}/decision`, calls `RecordConsultationDecision`.
   - `ReleaseController`:
     - Retains `index()`, `prepareDocument()`, `release()`, `unrelease()`.

3. **Session-to-Advisory Handoff**:
   - In `ConsultationSessionShow.svelte`, each examinee row in the assigned list displays an action "Advisory Workspace" leading to `/consultation/applicants/{attempt.id}` with return path context.

## Risks & Trade-offs

- *Route cache & references*: Any existing tests referencing `route('consultation.index')` or `route('consultation.decision')` will continue to function seamlessly as route names and URI paths remain stable while delegating to the cleaner controllers.

## Unified mobile consultation dock (approved 2026-10-03)

The index uses one large center Search circle. The guidance applicant workspace uses the same dock with List on the left and Record on the right. Search opens a shared manual-first lookup dialog; Scan QR closes that dialog before opening the existing global applicant scanner. Record invokes the existing decision modal opener, preserving readiness and business behavior.

Mobile section tabs remain controlled tabs, sticky at `top: 0` within the shell main scrollport, with an explicit selected indicator. Both pages reserve bottom clearance including the device safe area. Desktop keeps its existing inline lookup and header record action.

Legacy disposition: the nearest legacy Release/Index is result management, not an equivalent consultation dock/lookup. Reuse current greenfield lookup eligibility, status presentation, global scanner, and decision modal. No route, authorization, scoring, persistence, or decision payload changes. Detailed acceptance is in `MOBILE-NAVIGATION-SPEC.md`.
## Bounded applicant lookup and protected-view audit

Both the direct walk-in lookup endpoint and the legacy `/consultation?q=...` search SHALL accept only accepted applicants in the actor's institution and active practice workspace. Queries shorter than two Unicode characters SHALL return no matches. PostgreSQL wildcard characters (`%`, `_`, and `\`) SHALL be escaped so matching is literal; each path SHALL remain bounded to its existing result limit.

Before any applicant projection or redirect is returned, the controller SHALL append a mandatory protected-view audit containing only actor, matched attempt IDs, institution/workspace scope, relationship basis, purpose, correlation ID, and outcome/count. It SHALL NOT store the raw query or applicant names. Audit failure SHALL prevent the protected response. The `/consultation/lookup` endpoint and query-bearing `/consultation` request use the named `consultation-lookup` limiter; ordinary dashboard loads are not throttled by that search-specific rule. Route middleware and limiter registration are owned by the Track F ingress change.


## Release Day page-opening recovery — 2026-10-15

Founder reports that Release Day (`/consultation`, unchanged internal identifier) cannot open. The lifecycle four-phase/seven-step presentation contract supersedes the older user-facing consultation labels above; this repair does not rename identifiers or redesign the page.

Trace: legacy `legacy_codebase/application/resources/js/Pages/Release/Index.svelte` is a result-management list, not an equivalent queue; PRESERVE the established greenfield queue/filter/sort/mobile shape documented in §Unified mobile consultation dock. Existing GF-22 error/ready states and task 2.1 own page availability. The authenticated request returns HTTP 200, but `Dashboard.svelte` renders three undeclared `SortDropdown` components and throws `ReferenceError: SortDropdown is not defined`, leaving the shell blank.

Restore the import from the existing shared kit component only. Keep `guidance.consultation.decide`, route/controller/query scope, lookup audit, Action transactions, idempotency and after-commit effects unchanged; this rendering repair issues no domain mutation.

Acceptance: Given authorized Guidance and a ready dashboard, when Release Day opens, then the queue and controls render instead of a blank page. Given walk-in candidates, when staff change sort key/direction or filter by name, then the visible queue order/membership follows those controls. Verify the real compiled route and desktop/mobile surface; retain a page-render consumer regression, not a source/import assertion. Direct assessment is explicitly out of scope.

## Release Day terminology alignment — founder approval 2026-10-15

The approved implementation contract is [spec-release-day-terminology.md](spec-release-day-terminology.md). This section supersedes older visible Consultation & Counselling, Daily Queue, Session Scheduling, and Day of Release workspace names in this change. The broader phase remains Release of Results. Use Release Day for conduct, Release Day Scheduling for event planning, Schedule Release Day for the create-page entry, and Manage Release Days for queue-to-list navigation. Saving a draft must still say Save draft, not imply publication.

A Release Day session is a capacity-bearing scheduled event; a Release Day appointment is an individual applicant's reserved/assigned slot. Academic advising/counseling and actual online consultation retain their meanings. Booking, publication, result release, encounter completion and advice remain separate facts. No layout, route, capability, identifier, authorization, transaction, idempotency, audit or notification-trigger changes are authorized. Existing loading/empty/error/conflict/denied states and legacy disposition in §Release Day page-opening recovery remain.

Coverage includes current staff/applicant pages and contextual links, registered Xiam walkthrough discovery/instructions, scheduling descriptions, validation/flash messages and built-in future notice copy. Stored institutional templates, historical notifications, manuscript and legacy evidence are not rewritten. Current canonical vocabulary is recorded in the root glossary; older lifecycle labels are superseded only for this bounded terminology correction.

## Navbar label amendment — founder direction 2026-10-20

The staff navigation entry for `/consultation/sessions` is **Release Scheduling**, superseding the longer navbar label in §Release Day terminology alignment. This is a navigation-only abbreviation: Release Day sessions and applicant appointments retain their meaning, destinations, capability gates and queue badges. Legacy disposition remains presentation REWRITE under FR-030/GF-22; no command, transaction, audit, idempotency or notification change.

Acceptance: Given an authorized staff workspace, when navigation renders at desktop or mobile width, then Release Scheduling opens the existing scheduling list with the same active-route state and access. Existing scheduling/create labels are not globally renamed by this amendment.

## Release Day scheduling controls — 2026-10-20

Legacy disposition: the legacy `Pages/Consultation` directory and consultation scheduling controller do not exist in this checkout. The nearest scheduling UI evidence is `legacy_codebase/application/resources/js/Pages/Admin/TestScheduling/Index.svelte` and `app/Http/Controllers/Admin/ExamSessionController.php`: authorized staff receive a visible create-session action; the list remains index-first with edit/detail navigation. Preserve the target Release Day list/create/edit/detail journey and its existing mobile action overflow.

The defect is presentation gating, not missing route or server command: Release Day creation already has an index header CTA and empty-state CTA, and server `GET /consultation/sessions/create`/`POST /consultation/sessions` require `guidance.consultation.plan`; however, booking-mode radios and open-reservation UI were hidden behind `bookingUnlocked` (query/localStorage/Easter-egg UI state). Remove that unrelated client-only gate. The server remains authoritative: create/edit routes retain plan capability and institutional scope, reservation routes retain plan capability, version locking and `ConsultationReservationEvaluator` draft/room/schedule checks.

Render list open/close reservation entries only for draft rows, matching Examination Scheduling's row/card scope; the detail page may close an already-open reservation while nonterminal, but may offer opening only for a draft. A user who can view a session through `guidance.consultation.decide` alone SHALL NOT receive reservation controls; use the existing `can_plan` projection for that visibility. Keep the existing create destination, action labels, and responsive wrapping/overflow treatment. Do not change reservation eligibility, applicant readiness, transaction, audit, or notification behavior.

Acceptance: Given staff can access Release Day Scheduling, when the list is rendered at desktop or mobile width, then the existing Schedule Release Day CTA remains available and each draft staff-only/open session exposes its matching reservation action in the existing row action overflow. Given a plan-authorized user opens create/edit, both booking modes are visible without a hidden unlock gesture. Given a decide-only user views a session, reservation actions are absent. Given a published/non-draft row is listed, it does not offer opening reservation; an existing open reservation can still be closed on a nonterminal detail page. Existing server gates reject stale or ineligible reservation transitions.

## Effective-default policy readiness correction — founder request (2026-10-23)

The same Setup false-positive audit found zero stored `ConsultationPolicy` rows and a Critical card, although `ConsultationPolicyResolver::forCycle()` and the existing policy editor supply the supported Online/version0/no-online-exceptions package policy. Correct only `ConsultationPolicyDefinition` and behavioral coverage to derive configuration readiness from the actual current institution/cycle and that existing resolver, not row count. Valid saved F2F or Online policies remain configured; an unsaved default is not incomplete. Invalid policy/missing active cycle and foreign or historical-only setup must not hide real missing context.

Preserve policy editor/layout, runtime resolver, media/session preflights, GF-21 authority, transaction/audit/idempotency, seed data and current Release Day wording. A configured policy does not establish media-server health or an appointment's readiness. No new screen, automatic Save, migration, seed/reset, operational mode or broad activation/readiness rewrite follows.

Acceptance: default Online/version0 resolves for an active own cycle without a stored row and Setup does not show Critical solely for that absence; supported saved policies pass; invalid current method or missing/foreign/historical-only context does not falsely pass. Tests exercise these state boundaries using isolated data, with fail-before/pass-after evidence. This work item remains separately owned here; notification policy checks belong to `notification-policy-and-delivery-cohesion` design§13.

## Release Day scheduling integrity repair — founder report 2026-11-06

Observed defects: effective deployed `ConsultationSessionPresenter::listPayload()` omits `version`, while the row actions post `session.version`; actual row1/version5 therefore yields null and “The expected version field is required.” The main working-tree presenter already exposes the version, so reconcile deployed source rather than weakening FormRequests or substituting a guessed version. Retain every Action's fresh authority, resource scope, locked version comparison and lifecycle preconditions.

Private native browser in `Asia/Manila` selected `2026-11-20T23:30` on Create; the saved draft reopened on Edit as `2026-11-21T07:30`. A `datetime-local` value has no offset; it represents the campus wall clock, not UTC. Explicit timezone-bearing inputs remain instants. Normalize the campus-local input at the existing domain write boundary into the established UTC storage convention, then render/edit using the campus timezone instead of the browser's implicit zone. Do not alter application/server timezone, infer new durations, backfill/reinterpret existing rows, or rewrite other scheduling domains.

Trace/story: FR-030/GF-21/GF-22; legacy nearest exam `Admin/TestScheduling/{Index,Create,Edit}.svelte` plus `Admin/ExamSessionController` preserve user-selected scheduling and list-first navigation; Release Day lifecycle implementation is the current authoritative target. Staff `guidance.consultation.plan` with current institution owns Create/Edit and transitions. Existing Action transactions, audit events, notifications, reservation/state checks and retry semantics remain authoritative; stale pages must recover through refresh, not automatic replay. States: draft/create/edit/current success, invalid/missing input, stale conflict, denied/foreign, published/noneditable and cancel reason.

Acceptance: given a current listed version, Publish/Cancel send that exact version and can reach the existing valid transition; stale or missing versions still reject. Given a Manila date/time near midnight or a year boundary, Create→read→unchanged Edit preserves the wall clock independently of browser timezone. A supplied explicit offset resolves to the correct Manila display; no existing row is automatically corrected. Verify native compiled forms/calendar/detail and scoped behavioral tests before claiming completion.
