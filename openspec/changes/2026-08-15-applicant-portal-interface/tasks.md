# Tasks — Applicant Portal Interface

- Status: Phase 8 bounded founder cut delivered; archive/founder review pending. Phase 9 bounded implementation and acceptance are complete within the evidence in `HANDOFF.md`; the entire repository/full suite is not claimed green.

## Phase 0 — Promotion preflight

- [x] `2026-08-15-admission-model-program-head` archived PASS (moved to `openspec/changes/archive/` + README row); this change is sole active code authority.
- [x] Founder approved design page inventory (design §11); admission slip is optional/deferred to a future Guidance/Admin-owned builder decision.
- [x] No new capability rows required — reuse `NOTIFY_READ_OWN`, schedule/consultation reserve caps, program-choice caps, own-scope routes.

## Phase 1 — Server projections

- [x] `ApplicantPortalController::dashboard` renders the hub instead of redirecting; new `ApplicantPortalProjection` query (thin controller, project-context §3.8) emitting design §3 payload: identity, stages with states/actions, release mode, notices, quick links.
- [x] `MyApplication` projection: own-scope read-only record (`ApplicantScope::attemptBelongsToUser`), redaction of staff-only fields.
- [x] Prop additions for landing (`activeSeason`), notifications truthful status, and ✦ program-choice presentation (reuse existing shipped actions; no new commands).
- [x] Pest: hub projection × mode (online/f2f/pre-release), own-scope 403, needs_correction ordering, guidance-default payload, unread-count consistency.

## Phase 2 — Applicant shell + navigation

- [x] Shell rework on locked kit tokens: identity header, server-authorized nav, bell badge, overflow menu, sign out; NexiDock disclosure untouched.
- [x] Breadcrumbs on deep pages (design §2); document titles from final crumb; mobile collapse.
- [x] Vitest: nav renders only allowed items; breadcrumb semantics.

## Phase 3 — Status-spine hub page (historical checkpoint; Phase 8 supersedes results/Home details)

- [x] `Applicant/Portal.svelte` (replace unrouted Dashboard): stage nodes `✓ ◐ ○ ⚠ ✦`, current stage expanded, actions under their stage only, terminal dismissed card.
- [x] Mode-aware results card (online artifact + table alternative vs f2f claim state vs locked hint).
- [x] Consultation + program-choice parallel cards with independent badges.
- [x] Explicit states: loading skeleton / empty / denied / error+retry / stale-conflict refresh banner (design §3).
- [x] Vitest: spine states; results card × mode; quick-link gating.

## Phase 4 — Shared reservation UX

- [x] Extract shared slot-row + confirm-sheet components (open/full/closed/booked/changed states); adopt in `Schedule.svelte` and `Consultation.svelte` with existing idempotent posts untouched.
- [x] Truthful confirm copy: reserve ≠ publish ≠ delivered.
- [x] Vitest: slot states + confirm wording.

## Phase 5 — Program choice, My Application, notifications, landing, login

- [x] `ProgramChoice.svelte`: ✦ default-active card ("No action needed"), optional ack, quota truth (reserved/available/full/not-configured), change-until-enrolling copy.
- [x] `MyApplication.svelte`: read-only record + correction prompt gated on `needs_correction`.
- [x] `Notifications/Index` applicant-shell styling + truthful queued/failed wording; mark-read/read-all preserved.
- [x] `Home.svelte`: active-season badge + process strip + three CTAs (kit tokens, GuestLayout).
- [x] `Login.svelte`: D-085 copy polish (key + birthdate + device save + email backup; non-enumerating errors).
- [x] Vitest per page; Pest for any new controller edge.

## Phase 6 — Seeds, handoff, browser proof, closeout (historical checkpoint only)

- [x] Seed one applicant at each spine state (fresh submit, accepted+calendar open, booked+released-online, released-f2f, guidance-default ✦) via `config/seed.php`/named seeder.
- [x] HANDOFF.md: applicant access key + birthdate credentials, reset command, expected starting state per scenario, feature URLs.
- [x] Playwright/browser: mobile 375px + desktop walkthrough (hub → reserve → consult → ack → results by mode); zero console errors (REQ-VS-018/031).
- [x] Full suite + fresh-seed proof; archive change and update master-reference checkpoint + archive README.

## Phase 7 — Legacy home page port (historical baseline; superseded by current applicant Home contract)

- [x] Traced legacy `Pages/Home/Index.svelte` + `Layouts/HomeLayout.svelte` + `Components/blocks/ProcessFlow.svelte` (disposition: PRESERVE interaction shape; REWRITE chrome on locked kit tokens; greenfield routes only).
- [x] `Layouts/HomeLayout.svelte`: public shell (sticky header, Home/Application nav, auth-aware pill — `/staff` for staff, `/applicant/portal` for applicants, `/login` fallback; footer © ISPSC Tagudin).
- [x] `Components/blocks/ProcessFlow.svelte`: 5-phase glass cards (desktop) + vertical timeline (mobile); Registrar/Guidance offices, phase colors from legacy baseline.
- [x] `Pages/Home.svelte`: one-screener hero (glassmorphic wash, season badge + window, institution eyebrow, gradient headline, Admissions CTA) extended with greenfield features: applicant sign-in (`/applicant/login`), staff sign-in (`/login`), D-085 access-key hint.
- [x] `tw-animate-css` added (also activates latent `animate-in` utilities used by existing kit components); entrance animations now render.
- [x] Pest: seeded `/` asserts `activeSeason.name` + `activeSeason.window` payload (FoundationHealthTest); existing home contract unchanged.
- [x] Browser proof (Chrome, zero console errors): desktop 1280 — badge/headline/CTAs/5 cards, no overflow; mobile 390 — vertical timeline, no horizontal scroll; applicant login (PORT-DEFL/2003-09-25) → "View Portal" pill; staff login (registrar.clerk@nexiam.test/password) → "Staff Portal" pill; Admissions CTA → `/apply`.

## Phase 8 — Applicant results, advisory framing, personal audit, schedule alignment (founder-directed 2026-10-14; bounded cut delivered)

- [x] Home contract: applicant Home has no hero and no score details; the hub links to the dedicated Results page and does not duplicate results in an action rail/card. Browser verified score-free Home with Results action.
- [x] Dedicated Results page and PDF: `GET /applicant/results` and `GET /applicant/results/pdf`; online unlocks after release, F2F unlocks only after completed Day of Release encounter (`AttemptConsultationStatus::isAdvised`). Both modes use the same active `ResultSheetTemplate` via `ResultSheetRenderer::renderForApplicants` and `ResultSheetDataProvider`. Completed-F2F PostgreSQL demo rendered Results and canonical PDF **200 application/pdf** (`%PDF`, 221122 bytes); focused backend coverage passed.
- [x] Navigation and availability: Results navigation is available when applicable; hub links to `/applicant/results`; no score serialization into Home. Browser verified Results action and score-free Home.
- [x] Counselor/model framing: internal counselor notes are pruned from `ProgramChoice` props; applicant-visible compatibility signals require the expert-advisory framing and are not admission decisions. Held/privacy unit coverage passed. Live insights were unavailable and not surfaced; this is an honest unavailable boundary, not a live-model acceptance claim.
- [x] Personal audit explorer: `/applicant/access-history` supports own-target search/category filters without payload leakage. Final PostgreSQL browser evidence showed 18 own events; Examination and Guidance filters were exercised on mobile 390px. Other category rendering is covered by scoped tests; browser evidence is not claimed for every filter.
- [x] Terminology: applicant copy uses “Release of Results” and “Day of Release / Encounter”; underlying domain states were not renamed. Scoped terminology grep found no “advising” in the six owned applicant pages.
- [x] Schedule presentation: preserve schedule detail and booking interaction, show complete dates, and add no floating action rails. Mobile 390px verified October 1, 2026, 1:33 AM–4:03 AM; no duplicate rail or horizontal overflow.
- [x] Slip boundary: no slip page/link in this cut; optional future builder is deferred to Guidance/Admin owners.
- [x] Tests and acceptance evidence: backend **25/420** across four owned files; separate audit rerun **5/85**; frontend **20 tests**; strict OpenSpec validation and scoped Pint passed; final Vite build **58.95s**. Global environment-bypass `npm check` reported **452 errors / 855 warnings**, but scoped scan found no errors in the six owned pages. This is not a global clean-check or full-repository shipping claim. No reset, reseed, commit, or full-suite run; full suite was not a gate for this bounded cut.

## Phase 9 — seven-step applicant inner-page refinement (accepted bounded cut; archive pending)

- [x] Reconcile Home's seven step cards to the canonical applicant labels; retain the current left progress line as the sole overall status indicator and add exactly one visible, distinctly accessible **View details** action per card; do not add badges, hero, or inner-page overall progress.
- [x] Add own-scope, read-only Exam Day destination at `/applicant/exam-day` (`applicant.exam-day`); show attendance only when recorded (unknown is not absent), omit submission status, and show a countdown only for an actual `in_progress` session using synchronized `server_now` and `effective_end_at`; stale/reconnecting clocks disclose uncertainty; direct assessment has no timer.
- [x] Wire Exam Day help to the existing Messages flow as an editable unsent allowlisted reason draft; do not place free-text reason or applicant identity in the URL, clobber an existing draft, auto-send, create an inquiry before send, mutate attendance, promise an extension, or add a staff action.
- [x] Add own-scope Exam Scoring destination at `/applicant/exam-scoring` (`applicant.exam-scoring`); disclose only actual processing and recorded/finalized metadata, derive completion from current scoring evidence rather than result-document readiness, label legacy `updated_at` as latest update, and omit scores, raw responses, models/output, and unrecorded attribution.
- [x] Cut over release scheduling to `/applicant/release-schedule` and `/applicant/release-schedule/reserve`, retaining internal route names `applicant.consultation` and `applicant.consultation.reserve`; reuse existing appointment/assignment state and Schedule reservation UI. Migrate hard-coded applicant URLs only, preserve immutable template action-route bindings, remove old `/applicant/consultation` URI without redirect/alias, and canonicalize known own-applicant schedule/reserved in-app action URLs in the read projection without rewriting stored payloads. Record that previously delivered external email URLs cannot be retroactively repaired.
- [x] Add own-scope Release Day at `/applicant/release-day` (`applicant.release-day`); show appointment and completion separately; expose Result and Program Choice independently under existing authoritative gates; preserve F2F completion predicate, never gate online released results on attendance, and retain the canonical result PDF.
- [x] Add read-only own-scope Admission Clearance at `/applicant/admission-clearance` (`applicant.admission-clearance`); share the server-owned clearance projection with Home's Step 7 summary; show applicant-safe checklist, latest clearance receipt, and sheet issue separately; ensure retained handoff never restores clearance and show issue time only from `issued_at`; no external-enrollment claim, downloads, templates, or applicant writes.
- [x] Update server-authorized applicant sidebar with distinct Exam Schedule, Exam Day, Exam Scoring, Release Schedule, Release Day, My Results, Program Choice, and Admission Clearance entries; add distinct canonical routes `applicant.exam-day`, `applicant.exam-scoring`, `applicant.release-day`, and `applicant.admission-clearance`, with Release Schedule at the retained `applicant.consultation` name.
- [x] Add focused backend/frontend/browser acceptance coverage for own-scope denial, omitted sensitive DTO fields, attendance unknown-vs-recorded, live/stale/direct-assessment clock states, editable unsent help, scoring source attribution, old-URI removal/stable route names/hard-coded URL migration, in-app action canonicalization without payload rewrite, independent Release Day availability, and revoked-clearance with retained handoff.
- [x] Review applicant-facing portal copy for the locked vocabulary boundary: do not expose consultation, counseling, advising, or OMR terms; use scoped rendered-page acceptance, not a broad repository source-string test.
- [x] Keep `HANDOFF.md` current with existing credentials, safe recreate guidance, expected states, feature URLs, and evidence boundaries; final bounded-cut evidence and limits are recorded there. This acceptance does not close the repository or archive the change.

## Phase 10 — Mixed-modality scheduling & applicant slot reallocation (Pure Rule)

- [ ] **10.1 — T0: Authority/auth trace.** Amend this change with the founder-authoritative status-bound cutoff, draft-only consultation initial reservation, own-applicant exam/consultation switch Actions and routes, Given/When/Then stories with FR/BR trace, page states, audit/receipt contract, and GF-21 consultation capability mapping. Remove the conflicting no-new-command scope for this cut; do not reopen unrelated completed work.
- [ ] **10.2 — T1: Lock/index/receipt contract.** Enumerate the scheduling-writer lock graph; bring exam reservation and both staff reassignment Actions into the correct domain/cycle mutex and lock order; integrate consultation publication; specify deployed partial-index acceptance and shared existing Operations replay/result behavior without schema columns. Add deterministic PostgreSQL race-harness tests using existing project patterns, not timing sleeps.
- [ ] **10.3 — T2: Exam vertical bullet.** Implement the exam Action, FormRequest, route/controller, and current-assignment/version/`slot_switch` projection so the shared confirmation sheet can complete a switch end-to-end. Cover atomic rollback/replay and one-active-assignment-index behavior.
- [ ] **10.4 — T3: Consultation parity bullet.** Migrate consultation calendar, reserve, and evaluator to draft-only availability; implement consultation Action, transport, and projection using the same operation and lock protocol; migrate the specified tests/fixtures. Retain initial-reservation readiness rules; do not re-gate switching an existing current assignment.
- [ ] **10.5 — T4: Shared calendar and confirmation sheet.** Deliver Month/Strip views and selected-day slot lists for initial reservation and switching on both Exam Schedule and Release Day Schedule, plus the tentative appointment card, confirmation lifecycle, and minimal user-facing copy. Initial reservation defaults to Strip; switching keeps Month as its existing default. Keep date selection and HTTP logic in owning pages; the shared calendar component is presentation-only. Meet exact 320px full-bleed Month geometry.
  - [x] **Initial-reservation parity follow-up (2026-10-16):** Both initial booking pages now use the shared calendar and selected-day slot list; the focused frontend regression covers Month/Strip selection and reservation confirmation. Authenticated browser proof remains open under 10.7.
- [ ] **10.6 — T5: Help, audit, and consumer integration.** Add the availability-derived Offices inquiry link/in-person fallback; audit labels, categories, and own-target dispatch; and publication recipient/material plus historical-notice regression coverage. Add no notification or tool family.
- [ ] **10.7 — T6/T7: Verification and shipping handoff.** After T2–T5 land, the main agent runs focused Pest/Vitest, isolated PostgreSQL concurrency/index checks, one final build/format cycle, and responsive/keyboard Playwright acceptance; records exercised evidence and unrelated failures. Then provide clickable idempotent exam/consultation seed cases and update these tasks, `HANDOFF.md`, and the master checkpoint with actual credentials, recreate commands, URLs, starting state, evidence, and limits. Make no completion claim without exercised acceptance.

## Phase 11 — My QR print recovery (2026-10-15)

- [x] 11.1 Repair square QR geometry and non-overlapping two-copy default layout in HTML/PDF; respect Registrar custom template sources and read-only GET. Original/corrected PDF raster and decode evidence recorded in HANDOFF.
- [x] 11.2 Keep My QR close controls within mobile/short viewport bounds, with internal scrolling and safe-area spacing. Built 390×740, 740×390, and desktop checks exercised.
- [x] 11.3 Print from both applicant entry points without a new tab; retain own-scope endpoint and actionable loading/error states. Both native print calls, one tab, and iframe cleanup exercised; focused frontend regressions pass.
- [ ] 11.4 Final live HTTP acceptance held: final native HTML printing is one A4 page with two decoded identical locators; initial backend 15/109 and built browser evidence are recorded. Final HTTP-suite rerun hits concurrent StaffMfaPolicy parse and console scheduler boot failures. Resume live endpoint acceptance after those owners repair boot; HANDOFF/master retain exercised evidence and limits.

## Phase 13 — Privacy & Access History standard domain format & filter repair (2026-10-15)

- [x] 13.1 Map missing applicant events (`admission.clearance.confirmed`, `admission.clearance.revoked`, `admission.document_verified`, `admission.requirement_set_initialized`, `registrar.eligibility_lookup`, `admission.attempt_corrected`, `admission.attempt_imported`, `admission.attempt_archived`, `admission.accepted_amendment_authorized`, `exam.direct_assessment_assigned`, `program.selection_declined`, `program.selection_cancelled`, `admission.access_key_reissued`, `auth.applicant_logout`) into canonical categories and labels in `ApplicantAuditLogQuery`; provide resilient headline fallback.
- [x] 13.2 Scope category count badges to active search and office filters; ensure paginator URLs retain query parameters with `->withQueryString()`.
- [x] 13.3 Adopt standard canvas-first list design on `/applicant/access-history` via `SwitchableListView` (Auto responsive / Table / Cards), sortable Date header, category badges, `ActiveFilterChips`, collapsible mobile disclosure, and `SimplePagination`. Bulk select is intentionally omitted as audit logs are immutable and read-only.
- [x] 13.4 Verify with focused Pest test suite (`ApplicantAccessHistoryTest` + `ApplicantMessagingProjectionTest`, 16 passed / 657 assertions), clean Vite production build (61.25s), and clean Pint formatting.


## Phase 15 — Applicant Home, Exam Day, and My Application reference presentation (2026-10-16)

- [x] 15.1 Record the legacy timeline disposition and the published-to-live Exam Scheduling/Exam Day status contract in the applicant story, design, spec, and legacy crosswalk. Scope remains the authenticated own-applicant, read-only Home projection.
- [x] 15.2 Add a `GET /applicant/portal` regression for a published active assignment and the same session in `in_progress` without an attendance record; keep Exam Scheduling done and make Exam Day current without implying attendance or absence.
- [x] 15.3 Serialize authoritative `started_at`/`closed_at` in the applicant Exam Day projection and show scheduled, in-progress, and completed time facts without any numeric countdown; cover the open-session no-timer boundary and lifecycle-specific fields in frontend tests.
- [x] 15.4 Run the focused Compose/frontend checks, attempt the applicant browser smoke and record its login gate, and update the HANDOFF/master with exact evidence. Do not reset/reseed shared data.
- [x] 15.5 Keep the own application reference in legacy Applicant No./Ref vocabulary; remove the duplicate/misleading NOA label from My Application and correct the Exam Schedule label; test single display and Schedule wording.

## Phase 16 — Applicant Schedule dependency resolution repair (2026-10-19)

- [x] 16.1 Restore ApplicantScheduleController's existing shared calendar-query import without changing own-applicant scope, booking rules, routes or UI; reproduce the exact 500 through the existing schedule regression, run schedule/switching coverage and scoped Pint, record founder's live confirmation and historical-demo login limitation in HANDOFF/master. No shared reset or commit.

## Phase 17 — Lifecycle-correct Exam Schedule (founder-approved 2026-10-19)

- [x] 17.1 Trace the mixed scheduled-start/live-end defect, legacy appointment-card disposition and approved state-specific timing contract in design §13.2; keep exceptional notice policy under `notification-policy-and-delivery-cohesion` §9.
- [x] 17.2 Project existing actual timestamps and separate campus-wall-clock original appointment from full-date actual conduct facts; retain own-scope and booking/switch/venue behavior.
- [x] 17.3 Refresh only assigned lifecycle facts while visible/online without resetting booking interaction; clean up polling on unmount.
- [x] 17.4 Prove focused projection/UI regressions and compiled desktop/390px applicant Schedule/inbox behavior; record isolated demo credentials/recreation, runtime assets and limits in HANDOFF/master without shared-data reset. Combined backend 45/419, frontend 13, real isolated lifecycle/outbox/browser proof recorded.

## Phase 18 — Draft/Published label parity (2026-10-20)

- [x] 18.1 Record founder's same-page conflict and authoritative status rule in design §14.3.
- [x] 18.2 Align projection, pipeline, generic/card labels and walkthrough consumers.
- [x] 18.3 Verify focused behavior and compiled surface; record evidence and shared-data boundaries. Bounded evidence only: HANDOFF records two unrelated OMR fixture failures and synthetic Draft browser replay.

## Phase 19 — Separate release reservation and switch QA (2026-10-20)

- [x] 19.1 Trace selected-room loss between the shared slot list and release reservation confirmation; preserve existing Reserve/Switch authority and draft-only publication cutoff.
- [x] 19.2 Keep the selected venue in confirmation and exercise initial reservation, tentative current appointment, explicit switch, dismissal/reopen, no alternatives and published cutoff. Calendar regressions pass; compiled synthetic replay proves presentation only.
- [x] 19.3 Record targeted checks, responsive browser evidence and environmental limits in HANDOFF/master without shared data reset. Live endpoint acceptance remains blocked by the concurrent missing `IndividualScoringReadiness` dependency; Phase 10's broader acceptance is not closed.
