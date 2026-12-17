# Stories — Applicant Portal Interface

**Status:** Phase 8 bounded founder cut delivered; archive/founder review pending. Phase 9 approved, prospective, not started.

**Primary requirements:** FR-028/029/030; REQ-VS-003/016/018/023/026/027/028/030/031; GF-22 §3.2/§9.1; D-085/D-086/D-087/D-092/D-093

## S1 — The applicant home is a status spine

- **Value:** one glance answers "what happens to me now?" on mobile.
- **Disposition:** PRESERVE legacy timeline feel; REWRITE layout (single column, mobile-first).
- **GWT:** Given an accepted applicant with a reserved exam, when they open `/applicant/portal`, then a vertical spine renders Submitted ✓, Review ✓, Exam ◐ (expanded, with seat + change-slot), Results ○ locked, Consultation and Program-choice cards with independent badges, and no floating action rail; the current stage is expanded by default and each action hangs off its own stage.

## S2 — Release placement follows the mode

- **Value:** applicants never see scores in f2f mode and never wait for consultation in online mode.
- **GWT:** Given a released result with `MODE_ONLINE`, when the applicant opens the hub, then the Results stage shows the artifact with table alternative. Given `MODE_F2F`, then the Results stage shows "Results ready — claim them at your consultation session" with a Book-consultation action and no scores. Given unreleased, then a locked truthful hint renders (no empty chart).

## S3 — Guidance default projects without acknowledgement

- **Value:** the applicant sees their projection is active and acknowledgement is optional, not a blocker.
- **GWT:** Given a Guidance default `pending_acknowledgement`, when the applicant opens Program choice, then the card shows `✦ set by Guidance · projection active · No action needed` with optional `[This is my choice]`; no copy implies the projection is missing without ack; ack upgrades to explicit current selection with truthful confirmation.

## S4 — Exam and consultation share one reservation feel

- **Value:** applicants learn the pattern once and reuse it.
- **GWT:** Given slot rows on Schedule and on Consultation, both show date/time/venue/capacity bar and the same confirm sheet (what/when/consequence + Cancel/Confirm); full rows disable with "Full", closed windows explain why, and a changed-by-staff conflict shows a refresh banner — identical anatomy on both pages.

## S5 — Server-authorized navigation and breadcrumbs

- **Value:** applicants reach every surface without dead ends; staff can't hide UI to protect routes.
- **GWT:** Given the applicant shell, then nav renders only projection-allowed items; deep pages show `Home › …` breadcrumbs with the current page as the last crumb and the document title; hub has no breadcrumb; mobile collapses the trail; hidden items are never rendered client-side.

## S6 — My Application is read-only and own-scope

- **Value:** the applicant can always re-check what they submitted without editing it freely.
- **GWT:** Given the own attempt, the applicant sees status, personal info, preferences, digital grades, and submitted_at; `needs_correction` alone shows the fix prompt; another applicant's attempt 403s; staff-only fields never serialize.

## S7 — Notification center tells the truth

- **Value:** applicants know what is in-app, queued, or failed — never fake "sent".
- **GWT:** Given unread notifications, the bell badge matches the center; each entry shows truthful status wording (delivered/queued/failed) and mark-read/read-all work; an empty center cannot mask stored unread rows (REQ-VS-023).

## S8 — Public landing preserves the journey feel

- **Value:** first-time visitors understand the admissions process before applying.
- **GWT:** Given a configured active season, `/` shows the institution name, an open-admissions badge, a lean hero, the process strip, and the three sign-in CTAs; no marketing widgets; UI kit tokens only.

## S9 — Login stays access-key simple

- **Value:** D-085 remains the only applicant credential model.
- **GWT:** Given the login page, applicants sign in with access key + birthdate, see device-save and email-backup copy, and receive non-enumerating errors; no password field exists.

## S10 — Every page state is explicit

- **Value:** no blank screen is ever mistaken for success.
- **GWT:** Given hub, schedule, consultation, program choice, results, and notifications pages, each renders loading/ready/empty/denied/error/conflict states per design §3/§6; errors offer retry or a support path (REQ-VS-026).


## Phase 9 — approved prospective seven-step refinement

These stories add read-only destinations and navigation/presentation cutover only. Where earlier stories describe consultation/encounter labels, those presentation clauses are superseded for Phase 9; underlying state owners and the existing F2F completion predicate remain unchanged.

## S11 — Home exposes one detail action for each operational step

- **Value:** applicants can reach step-specific facts without turning Home into a duplicate detail page.
- **Disposition:** PRESERVE the existing Home progress line and seven-card layout; add no status badges, hero, or second overall progress display.
- **GWT:** Given an applicant opens `/applicant/portal`, when the seven operational steps render, then the labels are My Application, Exam Scheduling, Exam Day, Exam Scoring, Release Scheduling, Release Day, and Admission Clearance, and each card has exactly one visible **View details** action with a distinct accessible name including the step; selecting it reaches the corresponding own-scope detail route.

## S12 — Exam Day reports only known attendance and live conduct

- **Value:** applicants can distinguish a missing record from absence and see a reliable live clock only when a real session is underway.
- **GWT:** Given an applicant opens `/applicant/exam-day`, when attendance is unrecorded, then the page says not recorded/unknown and never absent; when a record exists it shows only that own attendance fact and no submission status. Given an actual session is `in_progress`, when synchronized server time and `effective_end_at` are fresh, then a countdown is shown; when stale/reconnecting, exact remaining time is replaced by an honest uncertainty state. Given direct assessment, no fictitious countdown appears.
- **GWT:** Given the applicant opens Help, when the applicant uses the allowlisted `draft_reason=exam_time_extension` path, then the server derives their latest attempt and the existing Messages composer receives an editable unsent draft without a URL identity/free-text reason, draft clobber, inquiry auto-creation, or automatic send; no extension is granted or promised.

## S13 — Exam Scoring exposes no score material

- **Value:** applicants can understand whether scoring is progressing without disclosing results or guessed audit facts.
- **GWT:** Given an applicant opens `/applicant/exam-scoring`, when current own-administration scoring evidence exists, then only truthful processing and source-recorded actor/finalizer/timestamp facts appear; missing attribution stays omitted, completion is not inferred from result-document readiness, and no score, raw response, model, or scoring internals reach page props.

## S14 — Release booking and release-day actions remain distinct

- **Value:** applicants can book the release appointment separately from the release-day encounter and its independently available actions.
- **Disposition:** REWRITE presentation vocabulary, PRESERVE existing booking/assignment and result/program-choice authorities.
- **GWT:** Given an applicant opens `/applicant/release-schedule`, when they view or reserve a slot, then existing appointment/assignment states and Exam Scheduling's reservation interaction appear under release vocabulary. The URIs are `/applicant/release-schedule` and `/applicant/release-schedule/reserve`, registered under the unchanged names `applicant.consultation` and `applicant.consultation.reserve`; the old `/applicant/consultation` URI is removed with no alias, and hard-coded applicant links migrate without changing immutable template route bindings. Known own-applicant stored in-app schedule/reserved action URLs display the canonical URI without rewriting persisted payloads; old delivered external email URLs cannot be retroactively changed.
- **GWT:** Given an applicant opens `/applicant/release-day`, when a booking exists but no completion fact does, then appointment and completion are shown separately. Result and Program Choice actions are independently visible only when their respective existing rules allow them; an online released result remains available regardless of attendance, F2F keeps its current completion predicate, and result PDF uses the existing canonical artifact.

## S15 — Admission Clearance shows separate current and historical evidence

- **Value:** applicants can read their own checklist and distinguish current clearance from a separately issued enrollment sheet.
- **GWT:** Given an applicant opens `/applicant/admission-clearance`, when the latest clearance receipt is a revocation and a prior handoff exists, then the page shows current clearance as revoked and the historical sheet issue separately using its actual `issued_at`; Home's Step 7 and this detail agree through the shared server-owned clearance projection, and the page does not infer enrollment, expose internal remarks, offer downloads/templates, or mutate state.

## S16 — Applicant navigation names the seven operational destinations

- **Value:** applicants can navigate between distinct lifecycle steps without confusing release scheduling with the encounter or results.
- **GWT:** Given destinations are applicable, when the server builds applicant navigation, then Exam Schedule, Exam Day, Exam Scoring, Release Schedule, Release Day, My Results, Program Choice, and Admission Clearance each resolve to their distinct canonical route; new route names are `applicant.exam-day`, `applicant.exam-scoring`, `applicant.release-day`, and `applicant.admission-clearance`, while Release Schedule preserves the existing `applicant.consultation` name; inapplicable entries remain omitted by the server projection.

## Phase 10 — Mixed-modality scheduling & applicant slot reallocation

## S17 — Applicant switches a tentative exam slot

- **Value:** an applicant can move their own tentative exam appointment to an available date without staff intervention.
- **GWT:** Given an applicant has their own active exam assignment in a draft session, when they choose a different open, same-cycle draft exam session with remaining capacity and confirm the change, then the existing assignment is retired into history, exactly one active assignment remains on the new session, and the page shows the new tentative appointment. Given the current assignment was created by staff or has any recorded origin, then that does not change eligibility while its session is draft.

## S18 — Applicant switches a tentative Release Day appointment

- **Value:** an applicant can move their own tentative Release Day appointment using the same clear, self-service flow as Exam Scheduling.
- **GWT:** Given an applicant has their own active consultation assignment in a draft session, when they choose a different open, same-cycle draft session with remaining capacity and confirm the change, then the existing assignment is retired into history, exactly one active assignment remains on the new session, and the Release Schedule page shows the new tentative appointment. Given the current assignment was created by staff or has any recorded origin, then that does not change eligibility while its session is draft.

## S19 — Publishing a session closes switching

- **Value:** applicants can rely on publication as the clear cutoff for changing a tentative appointment.
- **GWT:** Given the applicant's current assigned session is draft, when staff publishes it before the applicant confirms a switch, then the switch is rejected against the fresh locked status, the current assignment remains active, and the page offers a truthful refresh path. Given the target session is published before confirmation, then it is not selectable or accepted as a switch target.

## S20 — Unpublishing restores draft switching

- **Value:** a session returned to draft becomes changeable again without a permanent historical-publication penalty.
- **GWT:** Given staff unpublishes the applicant's session and its current status returns to draft, when the applicant refreshes the schedule, then switching is available again subject to current target availability and scope. Historical `published_at`, audit history, source, or origin does not keep switching locked.

## S21 — Full or stale targets leave the current appointment intact

- **Value:** a failed switch never silently loses or replaces the applicant's confirmed appointment.
- **GWT:** Given a target was shown as available but becomes full before confirmation, when the applicant submits the switch, then the server rechecks capacity, rejects the change, keeps the current assignment active, and presents a refresh-and-choose-another message. Given the expected current assignment identity/version is stale because the assignment changed after the page loaded, when the applicant submits, then the server rejects the stale request without moving a different assignment and the applicant can refresh to see the current appointment.

## Phase 15 — Applicant Home, Exam Day, and My Application reference presentation

### S22 — Home reflects published scheduling and live Exam Day

- **Value:** applicants can tell that scheduling is complete and the exam is underway without Home falsely claiming attendance or completion.
- **Disposition:** PRESERVE the legacy done/current distinction and separate schedule/attendance milestones; REWRITE the seven-step status mapping to use the target's authoritative session state.
- **Trace:** Legacy `PortalAuthController::buildStatusTracker` and `ApplicationStatusTimeline.svelte` keep scheduled and attendance milestones separate; the publish command advances to `scheduled`, and a present attendance record advances to `attended`. Target seam: own-scope, read-only `GET /applicant/portal` through `ApplicantPortalProjection`; no new write, authorization, audit, transaction, idempotency, or recovery behavior.
- **FR/BR:** FR-029; REQ-VS-026; GF-06 §§3.2, 5, and 5.2.
- **GWT:** Given the applicant's active assignment is published, when Home loads, then Exam Scheduling is done and Exam Day is upcoming. Given that assigned session is `in_progress` with no attendance record, when Home loads, then Exam Scheduling stays done and Exam Day is current without implying attendance or absence. Given the existing applicant-specific exam-completion predicate is true, then Exam Day is done.

### S23 — Exam Day shows lifecycle-correct time facts

- **Value:** applicants can distinguish a future schedule from an actual live start and a completed session without a misleading remaining-time countdown.
- **Disposition:** PRESERVE the shared session's status, scheduled start, actual `started_at`, effective end, and actual `closed_at` sources; REWRITE only the applicant read projection/presentation. No matching legacy applicant live countdown was found; the target Exam Day detail SHALL display no numeric timer for an open session. Start/Close authority, attendance, and deadlines do not change.
- **Trace:** Applicant Portal Interface Phase 9 design §13.2 and `applicant-status-spine` Exam Day lifecycle requirement; existing examination session timestamps and shared Start/Close actions.
- **GWT:** Given a published session has not started, when Exam Day loads, then it shows Scheduled start/Scheduled end without a countdown. Given the session is `in_progress`, when Exam Day loads, then it shows actual Started at/Expected end and no numeric remaining time even when the expected end is hours or days away, without showing Scheduled start as the actual start. Given the session is `completed`, when Exam Day loads, then it shows recorded Started at/Ended at facts, labels missing actual times Not recorded, and shows no countdown.

### S24 — Applicant reference is labeled truthfully

- **Value:** applicants can distinguish their own application number from a Notice of Admission number.
- **Disposition:** PRESERVE the source-backed application reference and the legacy Applicant No./Ref vocabulary; REWRITE incorrect NOA labels and remove the duplicate personal-information row. Do not mint a separate NOA or change reference data.
- **Trace:** Legacy `Portal/ApplicationShow.svelte` uses Applicant No. and `Portal/Dashboard.svelte` uses Ref:; target `MyApplication.svelte` and `Schedule.svelte`; `applicant-self-service-records` reference-label requirement.
- **GWT:** Given the own application's `reference_code` is displayed, when My Application renders, then it appears once as Applicant No. and never as NOA No. Given the applicant's Schedule page displays the same code, then its label is Applicant No.

### S25 — Schedule distinguishes the appointment from actual exam conduct

- **Value:** applicants do not mistake a future booked start for the actual start of an already-running sitting.
- **Disposition:** PRESERVE legacy `Portal/Dashboard.svelte:119-141` appointment-card/venue layout; REWRITE the mixed date range and status copy using authoritative session facts. Extend S23's timing distinction to Schedule without changing Start/Close authority.
- **Trace:** FR-030, REQ-VS-023/026/030, GF-20/GF-21/GF-22; own-scope `ApplicantScheduleController`, existing `Applicant/Schedule.svelte`, design §13.2 and notification-policy design §9. No page-driven notification or session mutation is introduced.
- **GWT:** Given an early-started assigned session, when Schedule loads or refreshes while visible/online, then it shows In progress and actual Started at/Expected end with full dates, separately from the original campus-wall-clock scheduled start. Given completion, it shows Started at/Ended at and Not recorded for missing actual timestamps. Given an unstarted appointment, it shows the scheduled wall-clock times without a browser UTC shift or a date-hidden overnight range. Given a booking interaction or hidden/offline/unmounted page, lifecycle refresh neither resets selection nor continues hidden/offline/unmounted polling.

### S30 — Release scheduling remains separate and completed appointments stay readable

- **Value:** applicants can revisit appointment details without cluttering Release Day or confusing completed scheduling with available results.
- **Owner/trace:** `applicant-home-detail-and-guided-page-exploration` design continuation2026-10-24/tasks§9; FR-030, REQ-VS-003/018/022/027/029/031, GF-21/GF-22. PRESERVE legacy `Portal/Dashboard.svelte:119–142` appointment facts and existing greenfield Exam Scheduling completion treatment; REWRITE only the collapsed release presentation and completed own-scope read projection.
- **GWT:** Given Home, when its operational steps render, then Release Day Scheduling follows Exam Scoring and precedes Release Day with the ordinary numbered card/View details pattern. Given a consulted appointment and completed decision, when scheduling or Home reloads, then recorded appointment facts remain available without rebooking controls or a false upcoming status. Given a completed decision with no appointment, then no session is invented. Cancelled, foreign-applicant and prior-application records cannot replace the current application's appointment; decision, result delivery and clearance remain independent.
