# applicant-status-spine Spec

## ADDED Requirements

### Requirement: The hub renders a server-projected status spine

`GET /applicant/portal` SHALL render a vertical status spine from one server projection: identity, ordered stages (`submitted`, `review`, `exam`, `results`, `consultation`, `program_choice`, `enrolling`, `enrolled`), per-stage state (`done|current|locked|action|auto`), timestamps, and per-stage allowed actions. The client SHALL NOT reorder stages or invent actions (FR-029; REQ-VS-026).

#### Scenario: Current stage expanded by default
- **WHEN** the projection marks Exam as current
- **THEN** Exam expands with its actions, done stages collapse, and locked stages dim with truthful hints

#### Scenario: needs_correction loops to Submitted
- **WHEN** the attempt status is `needs_correction`
- **THEN** the Submitted stage shows the ⚠ action badge, opens by default, and exposes the correction action; no later stage implies progression

#### Scenario: Dismissed is terminal
- **WHEN** the attempt is dismissed
- **THEN** the spine renders a terminal truthful card and no exam/results actions

### Requirement: Release placement follows the release mode

The Results stage SHALL render by `ResultRelease.mode`. `MODE_ONLINE` SHALL show the released artifact with an accessible table alternative and version/freshness. `MODE_F2F` SHALL show a claim-at-consultation state with a Book-consultation action and SHALL NOT serialize scores. Unreleased SHALL render a locked hint, never an empty chart (FR-028; REQ-VS-022).

#### Scenario: F2F release
- **WHEN** the release mode is `MODE_F2F`
- **THEN** the applicant sees "Results ready — claim them at your consultation session", the consultation card is emphasized, and no score value reaches the portal payload

#### Scenario: Online release
- **WHEN** the release mode is `MODE_ONLINE`
- **THEN** the Results stage shows the released artifact and the Consultation card remains an independent recommended step

### Requirement: Consultation and program choice are independent parallel cards

The Consultation and Program-choice cards SHALL carry independent state badges (`booked|attended|none` and `default_active|acknowledged|chosen|none`) and SHALL NOT gate each other or the Results stage. Unlock is acceptance-based; completion order is never assumed by the UI.

#### Scenario: Consultation before release
- **WHEN** the applicant booked consultation while results are unreleased
- **THEN** the Consultation card shows booked and the Results stage remains locked with a truthful hint

#### Scenario: Release before consultation
- **WHEN** results released online and consultation is unbooked
- **THEN** the Results stage shows the artifact and the Consultation card offers booking without implying it is required to see results

### Requirement: Every action hangs off its stage

No floating or global action rail SHALL exist on the hub. Each action SHALL render under the stage it serves, gated by the same projection that produced the stage state.

#### Scenario: Fix-request action placement
- **WHEN** `needs_correction` is active
- **THEN** the fix action renders inside the Submitted stage only

### Requirement: Explicit hub states

The hub SHALL render explicit loading, ready, empty (no attempt), denied (redirect to login), error (retry + support path), and stale/conflict (refresh banner) states. No failure SHALL render as an empty success screen (REQ-VS-026).

#### Scenario: Stale projection after staff change
- **WHEN** a staff action changed the applicant's stage between page visits
- **THEN** the hub shows a conflict banner offering a preserve-scroll refresh and never mutates state client-side

## Phase 9 — prospective applicant step-detail requirements

### Requirement: Home remains the sole overall progress indicator

The applicant Home status spine SHALL retain its existing left progress line and seven step cards as the only overall progress/status surface. Each card SHALL expose exactly one visible **View details** action with a distinct accessible name that identifies the step. Home SHALL add no status badges or hero, and inner pages SHALL NOT duplicate overall progress.

#### Scenario: All seven destinations are discoverable
- **WHEN** an applicant views Home
- **THEN** the seven cards are labeled My Application, Exam Scheduling, Exam Day, Exam Scoring, Release Scheduling, Release Day, and Admission Clearance, each with one distinctly named View details action

#### Scenario: Inner page stays single-purpose
- **WHEN** an applicant follows a step's View details action
- **THEN** the destination serves only that step's detail purpose and does not repeat the overall Home progress indicator

### Requirement: Home separates exam scheduling from live exam conduct

For the authenticated applicant's current active exam assignment, Home SHALL mark Exam Scheduling as done from the assigned schedule and keep it done after the assigned session enters `in_progress`. While the session is `in_progress`, Home SHALL mark Exam Day as current even if no attendance record exists. Exam Day SHALL become done only when the existing applicant-specific exam-completion evidence is present; missing attendance SHALL remain unknown and SHALL NOT be treated as absence.

#### Scenario: Published exam schedule
- **GIVEN** the applicant has an active assignment to a published exam session
- **WHEN** the applicant opens Home before the session starts
- **THEN** Exam Scheduling is done and Exam Day is upcoming

#### Scenario: Session starts before attendance is recorded
- **GIVEN** the applicant's active assigned session is `in_progress` and attendance is unrecorded
- **WHEN** the applicant opens Home
- **THEN** Exam Scheduling remains done, Exam Day is current, and the projection does not imply attendance or absence

#### Scenario: Exam completion retains its existing source
- **GIVEN** the existing applicant-specific `exam_completed` predicate is true
- **WHEN** the applicant opens Home
- **THEN** Exam Day is done

### Requirement: Applicant step details use canonical own-scope routes

The seven detail destinations SHALL be `/applicant/application/{attempt}`, `/applicant/schedule`, `/applicant/exam-day`, `/applicant/exam-scoring`, `/applicant/release-schedule`, `/applicant/release-day`, and `/applicant/admission-clearance`. New route names SHALL be `applicant.exam-day`, `applicant.exam-scoring`, `applicant.release-day`, and `applicant.admission-clearance`. Release scheduling SHALL register the existing names `applicant.consultation` and `applicant.consultation.reserve` at the sole canonical URIs `/applicant/release-schedule` and `/applicant/release-schedule/reserve`; only hard-coded applicant URLs migrate. Every route SHALL re-resolve authenticated own-applicant scope; an identifier SHALL NOT grant access. The old `/applicant/consultation` URI SHALL have no route, redirect, alias, or compatibility shim. Where known applicant-owned schedule/reserved in-app actions are projected, canonicalize their displayed URL event-specifically without rewriting persisted delivery payloads; previously delivered external email links cannot be retroactively changed.

#### Scenario: Foreign attempt is denied
- **WHEN** an applicant requests a detail destination using another applicant's attempt identifier
- **THEN** the server denies access and serializes no foreign record fields

#### Scenario: Old release-schedule URL is not retained as an alias
- **WHEN** a request targets the retired `/applicant/consultation` route
- **THEN** it does not resolve through a compatibility alias or redirect

#### Scenario: Stored in-app release-schedule action is projected canonically
- **WHEN** an own-applicant schedule/reserved in-app notification contains the retired consultation URI
- **THEN** the read projection displays the canonical release-schedule URI for that known event type without rewriting the persisted notification payload


### Requirement: Exam Day reports only authoritative attendance and live conduct facts

Exam Day SHALL show own attendance only from an existing authoritative attendance record; an absent record SHALL mean not recorded/unknown, never absent. It SHALL NOT show submission status or any numeric remaining-time countdown. For an `in_progress` session, synchronized server time MAY be used to determine whether the authoritative `effective_end_at` has passed; stale or reconnecting samples SHALL be disclosed as uncertain rather than producing a false end-state claim. Direct assessment SHALL NOT receive a fictitious live timer. Help SHALL open `/applicant/admission-support?group=offices&draft_reason=exam_time_extension` with an editable, unsent allowlisted reason draft, derive the applicant's latest attempt server-side, and SHALL NOT place free text or applicant identity in the URL. It SHALL NOT auto-send or grant/promise an extension. Existing extension remains session-wide.
Exam Day's time facts SHALL follow the shared session state. While `in_progress`, show recorded `started_at` as “Started at” and `effective_end_at` as “Expected end”; do not present scheduled `starts_at` as the actual start. While `completed`, show source-backed `started_at` and `closed_at` as “Started at” and “Ended at”; missing actual timestamps SHALL read “Not recorded” and SHALL NOT be inferred from scheduled times. For every other status, show scheduled `starts_at` and `effective_end_at` as “Scheduled start” and “Scheduled end”.


#### Scenario: Attendance has not been recorded
- **WHEN** the applicant has no attendance record
- **THEN** Exam Day says attendance is not recorded/unknown and does not label the applicant absent

#### Scenario: Live session clock is stale
- **WHEN** an otherwise live session's server-time sample is stale or the client is reconnecting
- **THEN** the page indicates timing is uncertain and does not claim the expected end has passed

#### Scenario: Direct assessment is not live conduct
- **WHEN** the applicant's assessment is a direct assessment rather than an in-progress live session
- **THEN** no countdown is presented
#### Scenario: Scheduled session shows planned times without a countdown
- **GIVEN** the assigned session is published but has not started
- **WHEN** the applicant opens Exam Day
- **THEN** Scheduled start and Scheduled end are shown, without a remaining-time countdown

#### Scenario: Live session shows actual timing facts without a countdown
- **GIVEN** the assigned session is `in_progress` with recorded `started_at` and `effective_end_at`
- **WHEN** the applicant's server-time sample is synchronized
- **THEN** Exam Day shows Started at and Expected end without a numeric countdown, and does not label `starts_at` as the actual start

#### Scenario: Open session shows times without a countdown
- **GIVEN** the assigned session is `in_progress` with an authoritative `effective_end_at`, even if that end is far in the future
- **WHEN** the applicant opens Exam Day
- **THEN** the page shows actual Started at and Expected end but no numeric remaining time, without changing session status or attendance

#### Scenario: Completed session shows recorded closure without a countdown
- **GIVEN** the assigned session is completed
- **WHEN** the applicant opens Exam Day
- **THEN** recorded `started_at` and `closed_at` are shown as Started at and Ended at, missing timestamps say Not recorded, and no countdown is shown


#### Scenario: Help remains an unsent draft
- **WHEN** the applicant opens Exam Day help and edits the reason
- **THEN** the existing Messages composer contains an editable draft that remains unsent until the applicant explicitly sends it

### Requirement: Exam Scoring discloses metadata only

Exam Scoring SHALL expose only truthful processing status and source-backed recorded-by/finalized-by/time facts for the applicant's current own administration and result set when available. Finalized status SHALL come from current finalized scoring evidence, not result-document readiness. Attribution SHALL be displayed only when current scoring evidence identifies the actor and timestamp; legacy mutable `ScoreRecord.updated_at` SHALL be labeled **latest update**, not initial scoring time. The page SHALL NOT serialize scores, raw responses, scoring models/output, or internal scoring details, and SHALL NOT infer an actor or timestamp.

#### Scenario: No source-backed actor attribution exists
- **WHEN** current scoring evidence does not record an actor or timestamp
- **THEN** the corresponding attribution is omitted rather than guessed

### Requirement: Release Schedule and Release Day preserve independent state

Release Schedule SHALL reuse existing appointment booking/assignment state, own-attempt scope, and reservation interaction at `/applicant/release-schedule`; it SHALL use existing internal route names `applicant.consultation` and `applicant.consultation.reserve` for those canonical URIs and SHALL not introduce consultation vocabulary to applicants. Release Day SHALL present appointment and completion separately and SHALL NOT write either state. View Result and View Program Choice SHALL be independently available under their existing authoritative rules; online released results SHALL NOT require attendance, and the existing F2F completion predicate remains unchanged. Results SHALL continue to use the canonical result PDF.

#### Scenario: Online result released without attendance
- **WHEN** an online result is released and no appointment attendance is recorded
- **THEN** the independently authorized result action remains available

#### Scenario: Appointment is booked but incomplete
- **WHEN** Release Day has a booking but no completed encounter fact
- **THEN** it shows appointment and completion separately and does not claim completion

### Requirement: Admission Clearance is read-only and separates receipts

Admission Clearance SHALL show only the applicant-safe own requirement checklist, the latest clearance receipt as the current confirmation/revocation source, and enrollment-sheet issue as separate evidence. Home's Step 7 summary and Admission Clearance detail SHALL reuse the same server-owned clearance projection. A retained handoff SHALL NOT restore clearance or imply external enrollment; issue time SHALL use the actual `issued_at` fact. The page SHALL add no downloads, templates, staff actions, or applicant writes.

#### Scenario: Latest receipt is a revocation
- **WHEN** the latest clearance receipt records revocation and an older enrollment-sheet handoff remains
- **THEN** the page shows current clearance as revoked and separately shows the historical sheet issue without treating it as current clearance

### Requirement: Exam Schedule separates original appointment and actual lifecycle timing

The own-applicant Schedule SHALL preserve the existing appointment card, venue and booking/switch rules while showing the assigned session's actual lifecycle state. It SHALL NOT label running/completed sessions merely as Schedule published or combine original scheduled start and a live effective end into one appointment range. Original scheduled fields SHALL use campus wall-clock formatting; actual instants SHALL include full dates. No original scheduled end SHALL be invented from a mutated live deadline.

#### Scenario: Assigned session starts early
- **GIVEN** the active assigned session is in progress before its original appointment
- **WHEN** the applicant loads Schedule or its visible online lifecycle refresh completes
- **THEN** Schedule shows In progress and actual Started at/Expected end separately from the original scheduled start, without implying attendance or changing session state

#### Scenario: Assigned session is completed
- **WHEN** Schedule renders a completed assigned session
- **THEN** it shows Completed and actual Started at/Ended at, with Not recorded for missing actual timestamps

#### Scenario: Appointment has not started
- **WHEN** an unstarted tentative or published appointment renders
- **THEN** scheduled wall-clock date/time does not shift with the browser UTC offset and an overnight range includes the distinct end date

#### Scenario: Lifecycle refresh must not disrupt booking
- **WHEN** a booking selection/confirmation is active or the page is hidden, offline or unmounted
- **THEN** refresh preserves the booking interaction and does not keep polling a hidden, offline or unmounted page
