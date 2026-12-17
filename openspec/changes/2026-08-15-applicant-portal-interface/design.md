# Design: Applicant Portal Interface

**OpenSpec:** `2026-08-15-applicant-portal-interface`
**Status:** Phase 8 bounded founder cut delivered; archive/founder review pending. Phase 9 bounded implementation and acceptance are complete; this is not a full-repository/full-suite claim.
**Decisions:** D-085, D-086, D-087, D-092, D-093; UI kit locked start set; GF-22 §3.2/§9.1

## 1. Canonical stage model

```text
LADDER (sequential, Registrar/Guidance-owned)
Submitted → Review(accepted) → Exam → Results → Enrolling → Enrolled

PARALLEL CARDS (independent badges; unlocked at accepted; neither blocks the other)
  Consultation   — booked / attended / none
  Program choice — ✦ Guidance default active (pending_acknowledgement)
                   · applicant ack = explicit current selection
                   · changes allowed until enrolling

RELEASE MODE BRANCH (authoritative: ResultRelease::mode)
  MODE_ONLINE  → results card shows released artifact, unlocks /applicant/results and PDF download immediately
  MODE_F2F     → initially held ("claim at Day of Release encounter");
                  UNLOCKED once Day of Release encounter is completed (AttemptConsultationStatus::isAdvised),
                  enabling /applicant/results and PDF download from the active ResultSheetTemplate
```

Stage node vocabulary (ported from legacy `ApplicationStatusTimeline`):

```
✓ done   ◐ current (expanded by default)   ○ locked (dimmed + truthful hint)
⚠ action needed (e.g. needs_correction)    ✦ auto-active (no ack required)
```

The spine renders stage **order** as: Submitted, Review, Exam, Results, Consultation, Program choice, Enrolling, Enrolled — but Results and the two parallel cards carry independent state badges and may visually swap emphasis by mode (f2f: consultation card sits under the claim-state results card; online: results artifact then consultation). The server projection emits `stage_order` and per-stage state; the client never reorders.

## 2. Applicant shell contract

- **Tokens:** UI kit lock — IBM Plex Sans, `--radius: 0.5rem`, layered paper background, `glass-panel`/solid card, brand green; dark token block; no new fonts/radii (see `ui-kit-locked-start-set.md` §2).
- **Layout:** mobile-first single column; header = identity row (NEXIAM › applicant name), notification bell with unread badge, overflow menu; desktop `max-w-3xl` content, nav inline.
- **Navigation (server-authorized):** hub, My Application, Schedule, Consultation, Results (when applicable), Program choice, Notifications, QR, Admission support. Items render only when the capability/projection allows; hidden items are not rendered client-side (REQ-VS-027).
- **Breadcrumbs:** on deep pages (`Home › Schedule`); final crumb drives document title; mobile collapses; never rendered on the hub itself.
- **NexiDock:** locked chrome, bottom-right, disclosed assistant states; no chat widget revival.
- **Sign out** always visible (shared-device copy on hub).

## 3. Status-spine hub — page/state matrix

`GET /applicant/portal` → `ApplicantPortalController::dashboard` (replaces the redirect) → renders `Applicant/Portal.svelte` (or renamed Dashboard) with a single server projection.

| State | Trigger | Rendering |
|---|---|---|
| `loading` | initial Inertia visit | skeleton spine (aria-busy), no empty success |
| `ready` | projection available | full spine + current-stage card expanded |
| `empty` | authenticated, no attempt | truthful "No application found for this account — contact the Registrar" + login key hint |
| `denied` | not authenticated | redirect to login (never a bare spine) |
| `error` | projection failure | retry + support path; never blank |
| `conflict` | stale version after staff change | banner "Your status changed — tap to refresh" with preserve-scroll reload |

Projection payload (server-authored, redacted):

```json
{
  "identity": { "name", "applicant_no", "program_hint" },
  "stages": [
    { "key": "submitted", "label": "Submitted", "state": "done", "at": "…", "actions": ["view_application"] },
    { "key": "review", "state": "done", "at": "…" },
    { "key": "exam", "state": "current|done|locked", "session": {…}|null, "actions": ["reserve", "view_seat"] },
    { "key": "results", "state": "released|blocked|locked", "mode": "online|f2f", "actions": ["view_results"] },
    { "key": "consultation", "state": "booked|attended|none", "actions": ["book", "reschedule"] },
    { "key": "program_choice", "state": "default_active|acknowledged|chosen|none", "default": {…}|null, "actions": ["ack", "choose"] },
    { "key": "enrolling", "state": "…" },
    { "key": "enrolled", "state": "…" }
  ],
  "notices": { "results_blocked_reason": null | "f2f", "needs_correction": false },
  "quick_links": { "notifications", "qr", "admission_support", "help" }
}
```

Rules:
- Actions render **only** under the stage they serve; no floating action rail.
- `needs_correction` puts `⚠` on Submitted and opens it by default.
- `dismissed` renders a terminal card (truthful, not an empty spine).
- Every chip/count has a text alternative; charts (results) always pair with a table (REQ-VS-029).

## 4. Stage-card quick-link map

| Stage | Sub-actions (gated by projection) | Page |
|---|---|---|
| Submitted | View my application · Fix requested info (⚠ only) | `/applicant/application/{attempt}` · correction |
| Review | — (status copy only) | — |
| Exam | Reserve/change slot · My seat | `/applicant/schedule` |
| Results | View results (online) · Book consultation (f2f claim hint) | results card inline or `/applicant/results` |
| Consultation | Book · Reschedule · View booking | `/applicant/consultation` |
| Program choice | This is my choice (optional) · Choose/change | `/applicant/program-choice` |
| Enrolling/Enrolled | status copy (Registrar-owned) | — |

## 5. Release-mode presentation

- **ONLINE:** results card shows the released artifact (score chart + accessible table + version/freshness), per REQ-VS-022/FR-028. Unlocks `/applicant/results` and direct PDF download immediately.
- **F2F:** results card shows `🔒 Results ready — claim them at your Day of Release encounter.` with an encounter booking action. Once the encounter is completed (`AttemptConsultationStatus::isAdvised`), the official result unlocks for online viewing at `/applicant/results` and PDF download using the shared active `ResultSheetTemplate`.
- Pre-release: `○ locked — not yet released; we'll notify you here.` (REQ-VS-026: no empty chart).

## 6. Shared reservation UX (exam + consultation)

One component contract, two pages:

```text
SLOT ROW:  date · time · venue · capacity bar (seats ▓▓▓▓░░) · [Select]
CONFIRM SHEET: what · when · consequence copy · [Cancel] [Confirm]
STATES: open · full (disabled, "Full") · closed (window closed) ·
        already-booked (shows current booking) · changed-by-staff (conflict banner)
```

- Confirm posts carry the existing idempotency keys; the sheet must never claim publication or delivery beyond evidence (REQ-VS-028/030).
- Exam: `reserve` posts to `/applicant/schedule/reserve` (existing). Consultation: `/applicant/consultation/reserve` (existing). No new commands.

## 7. Program choice presentation (✦ semantics)

- Guidance default (`pending_acknowledgement`) renders as: `✦ BSCS — set by Guidance · projection active · No action needed` with optional `[This is my choice]`.
- Acknowledgement is **optional for the projection** (already reserved/visible to authorized staff); ack upgrades it to the applicant's explicit current selection. Copy must not imply the projection is missing without ack (D-093/`program-choice-and-quota` spec).
- Options list shows quota truth (`reserved/available/full`, "not configured → unavailable", no counters invented client-side).
- Changes allowed until enrolling; transfer/deny states copy from shipped backend rules.

## 8. My Application (read-only)

Own-scope detail (`ApplicantScope::attemptBelongsToUser`): status, personal info, preferences, digital intake grades (D-086), submitted_at, correction prompt only when `needs_correction`. Desktop: breadcrumb `Home › My application`; mobile: `‹ Back`.

The own application `reference_code`, when displayed, uses the legacy **Applicant No.** label; it is not a Notice of Admission number. My Application shows it once in the header, not again in personal information. Exam Scheduling uses the same label.

## 9. Notification center

- Page at `/notifications` (existing `NOTIFY_READ_OWN` route) styled for applicant shell.
- Truthful status wording: `in-app · delivered` vs `queued` vs `failed`; never "sent" without provider evidence (REQ-VS-023/030); mark-read/read-all preserved.
- Bell badge = unread count from the same projection (REQ-VS-023: empty UI cannot mask stored unread).

## 10. Public landing

Preserve the existing Home page and its established presentation; do not introduce an “Action Required” hero or make the applicant dashboard’s current task the public landing hero.

`GET /` (`Home.svelte`): institution name, active-season badge (server prop `activeSeason`), lean hero, process strip (Submitted→Exam→Results→Enroll), three CTAs (Apply · Applicant sign in · Staff sign in). No marketing bloat; UI kit tokens; GuestLayout.

## 10.1 Applicant hub rails and dates

- Results is a separate destination at `/applicant/results`; the hub links to it and does not duplicate result details as another rail/card.
- Schedule and consultation remain separate destinations; do not add duplicate schedule or consultation rails to the hub.
- Render schedule dates in a user-readable formatted date, not an unformatted raw date value.

## 11. Route/page inventory

| Route | Page | New/Changed | Notes |
|---|---|---|---|
| GET `/` | `Home` | CHANGED | activeSeason + process strip |
| GET `/applicant/login` | `Applicant/Login` | CHANGED | D-085 copy polish |
| GET `/applicant/portal` | `Applicant/Portal` (hub) | NEW | replaces redirect; spine projection |
| GET `/applicant/application/{attempt}` | `Applicant/MyApplication` | NEW | read-only own record |
| GET `/applicant/schedule` | `Applicant/Schedule` | CHANGED | shared slot UX |
| GET `/applicant/consultation` | `Applicant/Consultation` | CHANGED | shared slot UX |
| GET `/applicant/program-choice` | `Applicant/ProgramChoice` | CHANGED | ✦ presentation |
| GET `/applicant/qr` | `Applicant/MyQr` | UNCHANGED | nav link added |
| GET `/applicant/admission-support` | `Applicant/AdmissionSupport` | UNCHANGED | nav link added |
| GET `/notifications` | `Notifications/Index` | CHANGED | applicant-shell styling + truthful wording |

No new write routes, no new capabilities, no new actions. New server work = one hub projection query + controller method + minor prop additions; controllers stay thin (project-context §3.8).

## 12. Evidence contract

- Pest: hub projection per release mode (online/f2f/pre-release), own-scope denial (REQ-VS-003/FR-030), needs_correction ordering, guidance-default ✦ payload, notification unread consistency (REQ-VS-023).
- Vitest: spine component states (✓/◐/○/⚠/✦), slot-row states (open/full/closed/booked), confirm-sheet wording.
- Playwright/browser: mobile 375px + desktop walkthrough of hub → schedule reserve → consultation book → program choice ack; breadcrumbs on deep pages; no console errors (REQ-VS-018/031).

## 13. Phase 9 — seven-step inner-page contract (accepted bounded implementation; evidence/limits in HANDOFF)

This section supersedes earlier presentation-only inventory where it conflicts (including §§1–5, §11, and the Phase 8 historical checkpoint). It does not change business-state ownership or retroactively alter Phase 8 evidence.

### 13.1 Home and step destinations

Home remains `GET /applicant/portal`, with its current left progress line as the sole overall progress/status indicator. Keep exactly seven step cards and add one visible **View details** control to each, each with a distinct accessible name that includes its step. No additional status badges, hero, duplicate progress bar, or overall-progress component appears on any inner page.

| Step | Applicant card label | Detail route | Route name | Own-scope purpose |
|---|---|---|---|---|
| 1 | My Application | `GET /applicant/application/{attempt}` | Existing route | Existing read-only own application |
| 2 | Exam Scheduling | `GET /applicant/schedule` | Existing route | Existing exam slot/assignment scheduling |
| 3 | Exam Day | `GET /applicant/exam-day` | `applicant.exam-day` | Own attendance and actual session-conduct facts |
| 4 | Exam Scoring | `GET /applicant/exam-scoring` | `applicant.exam-scoring` | Minimal scoring progress and recorded attribution facts |
| 5 | Release Scheduling | `GET /applicant/release-schedule`; `POST /applicant/release-schedule/reserve` | Existing names `applicant.consultation`; `applicant.consultation.reserve` | Existing release appointment booking/assignment states |
| 6 | Release Day | `GET /applicant/release-day` | `applicant.release-day` | Appointment/completion separately, plus independently legal result/program-choice actions |
| 7 | Admission Clearance | `GET /applicant/admission-clearance` | `applicant.admission-clearance` | Own checklist and separately evidenced clearance/sheet issue |

Applicant sidebar labels remain distinct: **Exam Schedule**, **Exam Day**, **Exam Scoring**, **Release Schedule**, **Release Day**, **My Results**, **Program Choice**, **Admission Clearance**, alongside other already-authorized shell destinations; the navigation key for Release Schedule is `release_schedule`. Applicant-facing portal copy SHALL NOT expose “consultation,” “counseling,” “advising,” or “OMR.” The detail page may link to the existing Results and Program Choice pages; availability is independently decided by each existing owner, not by appointment attendance. Preserve the existing F2F result-completion predicate; an online released result is never gated by attendance.

Every detail page is single-purpose, server-projected, applicant-own-scope, read-only except existing booking/program-choice commands on their existing pages, and does not repeat the overall Home progress. The detail route must re-resolve current authenticated applicant scope; a supplied attempt/session identifier never grants access.

#### Exam-step status mapping

For the applicant's current active exam assignment, Exam Scheduling stays done after assignment and does not regress when the session starts. The assigned session's actual `in_progress` state makes Exam Day current before an applicant attendance record exists; the existing `exam_completed` predicate alone marks Exam Day done. A missing attendance record remains unknown. This mapping is a read-only projection and adds no state owner or applicant write.

### 13.2 Exam Day projection

Attendance is shown only when an authoritative attendance record exists. A missing record means **not recorded/unknown**, never absent. Do not show submission status.

A numeric remaining-time countdown is not shown for any Exam Day session. The synchronized server sample is retained only to identify when `effective_end_at` has passed while the shared session remains open; stale or reconnecting samples are disclosed as uncertain, never as a false end-state claim. Direct assessment has no live conduct timer.

Session timing is state-specific and read-only. Before start, show scheduled start/end without a countdown. During `in_progress`, show recorded `started_at` as **Started at** and `effective_end_at` as **Expected end**, but no timer. After `completed`, show recorded `started_at`/`closed_at` as **Started at**/**Ended at**, display **Not recorded** for missing actual timestamps, and show no timer. For every other status, show scheduled start/end. The own-scope read projection serializes existing session timestamps; Start/Close authority, attendance state, and session-wide deadlines are unchanged.

**Schedule parity amendment — founder-approved (2026-10-19):** Extend these lifecycle timing semantics to the existing `/applicant/schedule` appointment card without changing its layout, venue, assignment ownership or booking/switch eligibility. Running/completed sessions must not retain “Schedule published” as their current status or combine original `starts_at` with live `effective_end_at` into one appointment range. Show full-date actual Started at/Expected end while running and Started at/Ended at after completion; missing actual timestamps read Not recorded. Retain original scheduled start separately using campus wall-clock formatting. Do not fabricate an original scheduled end from the mutated live deadline. Before start, retain the scheduled appointment using wall-clock date/time consistently. A bounded visible/online partial refresh follows the existing applicant lifecycle pattern, preserves booking interaction, and cleans up on unmount. Exceptional in-app notice policy, recipient identity, dedupe, reversals and delivery validity belong exclusively to `notification-policy-and-delivery-cohesion/design.md` §9; this page creates no notifications. Acceptance extends the own-scope Schedule projection/UI suites and compiled desktop/390px checks; no shared session reset or Batch-06 mutation.

Help uses the existing Messages/office-inquiry surface at `/applicant/admission-support?group=offices&draft_reason=exam_time_extension` as an editable **unsent** reason draft. `draft_reason` is a bounded allowlisted preset; resolve the applicant's latest attempt server-side, and never place free-text reason or applicant identity in the URL. Carry the selected reason into the existing composer without clobbering any existing draft; the applicant may edit it and must explicitly send it. It must not auto-send, create an inquiry before send, alter attendance, promise an extension, or provide a staff action. Existing exam extension remains session-wide and outside this applicant page.

### 13.3 Exam Scoring projection

Return only a truthful processing state and source-backed recorded-by/finalized-by/time facts for the applicant's current own administration and result set when available. Finalized status must come from current finalized scoring evidence (including the current `GradingSession`/`AssessmentResultSet` relationship where applicable), not `AttemptResultReadiness` or result-document readiness. Attribution may be displayed only when current scoring evidence identifies the actor and timestamp (such as `AssessmentScoringRun.actor_user_id` with `created_at`, or the supported legacy `ScoreRecord.recorded_by_user_id` with `updated_at`); for the legacy mutable score record, label `updated_at` as the **latest update**, not as the time scoring was first recorded. Do not guess or collapse multiple records into a fabricated single attribution. Never serialize numeric scores, raw answers/responses, scoring models, model output, or OMR/scoring internals.

### 13.4 Release Schedule and Release Day

Release Scheduling reuses the current consultation booking and assignment states, own-attempt scope, and the same slot-row/confirm-sheet interaction as Exam Scheduling, with applicant-visible release vocabulary. Its canonical endpoints are `GET /applicant/release-schedule` and `POST /applicant/release-schedule/reserve`, registered under the stable internal names `applicant.consultation` and `applicant.consultation.reserve`. Preserve those names because immutable communication-template action bindings depend on them; migrate only hard-coded applicant URLs. Remove `/applicant/consultation` as a URI without redirect, alias, or compatibility shim. Do not rewrite persisted notification payloads; only canonicalize displayed URLs for known own-applicant schedule/reserved in-app actions in the read projection. Previously delivered external email URLs cannot be retroactively changed and receive no alias.

Release Day presents appointment/reservation and completed encounter as separate facts. It does not itself create appointment/completion state. View Result and View Program Choice are separate links whose visibility follows their respective current result-release/F2F-completion and program-choice rules. Online release availability never depends on attendance. Result PDF remains the existing canonical PDF from the shared active result-sheet template.

### 13.5 Admission Clearance projection

The applicant page is read-only and own-scope. Use the shared server-owned `ApplicantClearanceProjection` for Home's Step 7 summary and this detail destination so both surfaces agree on current state without duplicating clearance logic. Show the applicant-safe requirement checklist, the latest clearance receipt as the sole source of current confirmation/revocation status, and enrollment-sheet issue as separate evidence. A retained handoff receipt never restores or implies current clearance; preserve its historical issue fact and display issue time only from its `issued_at`. Do not imply external enrollment, add downloads, expose internal remarks, or invent templates or document artifacts.

### 13.6 Phase 9 state and evidence

Acceptance evidence and limits are recorded in `HANDOFF.md`; this contract does not claim live-session browser proof, whole-repository diagnostics, or full-suite success.

- `HANDOFF.md` records the existing applicant credentials, non-destructive reproduction boundary, expected states, all feature URLs, scoped acceptance evidence, and limits.

## 14. Phase 10 — Mixed-modality scheduling & applicant slot reallocation (Pure Rule)

### 14.1 Status-bound cutoff and domain symmetry

Applicant slot switching is governed solely by the current assignment's session status: switching is available only when `currentAssignment.session.status === 'draft'`. A published session locks switching; if staff unpublishes it back to draft, switching resumes naturally. Do not use `published_at`, publication/audit history, assignment origin/source, counters, quotas, or prior publication as eligibility gates. This is the same rule in both scheduling domains:

| Applicant journey | Session / assignment records |
|---|---|
| Exam Scheduling | `exam_sessions` / `exam_assignments` |
| Release Day / Consultation Scheduling | `consultation_sessions` / `consultation_assignments` |

The same own-applicant, active-assignment and cycle-scope checks apply to either modality. A switch target must be a different same-cycle draft session, open for reservation, with positive remaining capacity according to `AssignmentInvariant::remainingCapacity`; source booking mode and origin do not gate a switch. Initial reservation remains a separate create-only command and retains its eligibility checks. Consultation initial reservation and its calendar must use draft sessions: change `ApplicantConsultationCalendar::openSessions` from `STATUS_PUBLISHED` to `STATUS_DRAFT`; do not retain a published-only booking query.

### 14.2 Concurrency and atomic state transition

Both switch Actions run under the existing domain/cycle `AssignmentPlanningMutex`. Discover the source session from the expected active assignment, then lock the distinct source and target session IDs in ascending order, explicitly issuing the lower-ID lock first (`min($fromId, $toId)`, then `max($fromId, $toId)`). Lock the attempt and current assignment afterward; recheck current assignment identity/version, ownership, both sessions' cycle/status/mode, and target capacity under lock. Do not acquire an unplanned third session lock.

Within the same transaction, retire the current active assignment before inserting its replacement, so the existing one-active-assignment partial index is respected and history is retained. Increment the old assignment version, insert the new active reservation assignment, increment both source and target session versions once, and persist the idempotency result and one modality-specific audit atomically. Any failure rolls back the retirement, insertion, versions, receipt, and audit together. Publication-first rejects the switch against the locked non-draft session; switch-first leaves publication to consume the new active roster. Unpublishing back to draft restores eligibility after refresh, irrespective of historical publication timestamps.

### 14.3 Minimalist applicant calendar and tentative appointment

Use the shared `CalendarViewToggle.svelte` to switch between **Month** and **Strip** views. Month is a compact seven-column, Monday-first calendar; Strip is a chronological date strip. Apply the same presentation to initial reservation and switch flows on both schedule pages. Initial reservation opens in Strip to preserve the familiar date strip; switching keeps Month as its existing default. Keep date selection and HTTP requests in the owning pages, with the shared calendar component limited to presentation. Keep the existing narrow, single-column applicant schedule pages and show selected-day slot cards below the calendar. Do not add a second calendar framework or expose technical terms, session codes, assignment provenance, versions, or capacity internals. Show genuine date, time, venue, available seats, and a clear **Switch** action.

The current draft appointment is presented as a compact **Tentative** card, with a **Guidance inquiry** link only when server-derived inquiry access includes Guidance. The link enters the existing Offices inquiry flow; it does not submit an inquiry. If access is unavailable or Guidance is not an available destination, show the truthful in-person fallback **Contact Guidance in person.** Keep confirmation explicit about the current and proposed appointments, and preserve the existing appointment until the applicant confirms a valid switch.

**Founder clarification (2026-10-20):** Assigned Draft sessions project `assigned_tentative`; Published sessions project `assigned_published`. Generic state and appointment card must agree: Tentative before publication, Published/official afterward; unpublication restores Tentative. In-progress/completed presentation remains unchanged. The recorded contradiction was within a Draft page, not between polls. Preserve legacy `Portal/Dashboard.svelte:119–141` layout and `PortalAuthController.php:234–248` publication distinction. This own-scope read correction follows FR-030, REQ-VS-023/026, GF-21/GF-22 and S17/S19/S20; no booking, authorization, transaction or audit change. Verify Draft → Published → Draft and generic/card parity.

**Release reservation confirmation QA (2026-10-20):** Preserve the shared calendar/confirmation layout and S19–S21 draft-only switch contract. `ReleaseSchedule.svelte` maps the selected slot's room into its presentation `venue` string; confirmation must consume that same selected venue rather than replacing it with “the assigned room.” This is own-applicant presentation only (FR-030, REQ-VS-028/030, GF-22), preserving legacy `Portal/Dashboard.svelte`'s explicit date/time/room appointment facts and the existing authenticated Reserve/Switch Actions, receipts, locking, audit and recovery rules. Given a selected release reservation, its confirmation shows that slot's actual date/time/venue. Given a draft assignment, switching remains explicit and dismissible; given publication, switching disappears. No new eligibility, notification, route or capability.

## 15. My QR print recovery — founder-directed 2026-10-15

This change alone owns the bounded applicant QR recovery. The supplied four screenshots and previous session `01a13adf-2d7c-7076-ab27-81a90a250ece` establish clipped modal controls, distorted PDF QR images, overlapping fields, and unwanted new tabs. Preserve the existing two-copy pass and Registrar-owned `admission_slip` authoring surface; rewrite only rendering geometry and applicant print interaction. This is not a staff print-queue redesign or an admission-clearance document.

Trace: legacy `legacy_codebase/application/resources/js/Pages/Applications/AdmissionSlipSingle.svelte` uses an explicit native Print button and separately records staff printed state; `app/Http/Controllers/Admin/AdmissionSlipTemplateController.php` preserves list/create/edit template authoring with two-slip paper layouts (its disabled legacy routes are evidence only). Existing greenfield `Applicant/MyQr.svelte`, `ApplicantLayout.svelte`, `ApplicantQrController::print`, and `AdmissionSlipSurface` supply the applicant-specific incumbent contract. Disposition **REWRITE** the defective rendering, **PRESERVE** applicant own-scope consumption, two-copy paper layout, and Registrar template ownership; staff receipt controls remain excluded. FR-028/029/030 and GF-21/GF-22 applicant privacy and modal-state contracts apply. No authorization, receipt, transaction, or admission state changes; GET remains read-only and custom staff templates must not be silently overwritten.

- Given an authenticated own applicant, when either My QR print action is clicked, then the approved document invokes native printing in the existing page context without opening a browser tab or exposing staff selection/receipt controls.
- Given mobile portrait, short viewport, or landscape, when My QR opens, then a Close control remains visible and usable; content scrolls within the viewport and the QR remains square.
- Given the institution's default two-copy pass, when HTML or PDF is rendered, then both complete QR codes remain square with quiet zones, decode to the same applicant locator, and do not intersect fields, footer, or cut line.
- Given a saved Registrar template, when the applicant prints, then the chosen source and paper geometry are respected without a GET mutation. Any repair of existing generated default templates must be explicit, narrowly identified, and preserve custom sources.
- Given unavailable/failed document loading, then show an actionable error and restore enabled actions; no success claim, blank print, or new-tab fallback.

Evidence targets: real mobile dialog bounds and dismissal; print call and unchanged tab count from both entry points; rendered PDF rasterization and QR decode; focused applicant backend/frontend tests; Registrar template authoring/default source confirmation. Existing synthetic applicant credentials and safe recreation are retained in HANDOFF.

