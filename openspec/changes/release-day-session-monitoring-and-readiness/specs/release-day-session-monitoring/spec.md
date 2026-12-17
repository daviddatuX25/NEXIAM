## ADDED Requirements

### Requirement: Date-Independent Pending Release Day Sessions Sidebar
The authorized Release Day dashboard SHALL display upcoming `published` Release Day sessions scheduled outside today in the primary Right Sidebar panel (`Pending Release Sessions`), separate from today's active schedule. The list SHALL be scoped to the actor's institution and active academic cycle, ordered by closest upcoming `scheduled_at` first, include session code, scheduled date and time range, room, status, active assigned count, and expandable inner applicant rosters, and provide search, sort, pagination, and a link to Release Day Scheduling.

#### Scenario: Published future session is visible with expandable roster in Pending Release Sessions
- **GIVEN** an authorized Guidance staff member and a `published` session in the active academic cycle scheduled outside today with an assigned applicant
- **WHEN** the staff member opens Release Day
- **THEN** the session MUST appear in `Pending Release Sessions` with its date, time range, room, status, active assigned count, and expandable applicant list
- **AND** expanding the session MUST allow staff to open the assigned applicant's advising workspace (`/consultation/applicants/{attempt}?session_id={session}`) directly without mutating the session status

#### Scenario: Foreign-cycle sessions are not exposed
- **GIVEN** an authorized staff member with an active academic cycle and a published session belonging to another institution or cycle
- **WHEN** the staff member opens Release Day
- **THEN** the foreign session MUST NOT appear in `Pending Release Sessions`

#### Scenario: Large session sets remain bounded
- **GIVEN** more than 20 active published sessions scheduled outside today in the active cycle
- **WHEN** the staff member opens Release Day
- **THEN** the dashboard MUST return at most 20 session rows and MUST expose the total count and a link to Release Day Scheduling

#### Scenario: Long sidebar queues scroll independently
- **GIVEN** an authorized staff member with enough pending-session applicants or walk-in candidates to exceed the available viewport
- **WHEN** the staff member scrolls the right-hand queues
- **THEN** the sidebar MUST have a bounded, keyboard-focusable vertical scroll area without scrolling today's schedule
- **AND** on desktop it MUST remain sticky within the workspace, while narrow screens MUST retain the existing queue tabs and a viewport-bounded scroll area

#### Scenario: Staff hides and restores Pending Release Sessions
- **GIVEN** the Pending Release Sessions panel is visible
- **WHEN** staff activates its Hide control
- **THEN** only the panel body MUST collapse, leaving its title, total count, and Show control available
- **AND** restoring the panel MUST preserve search, sort, pagination, and expanded rosters without a request or domain mutation

### Requirement: Draft assignments remain in the pending applicant queue until publication

The lower result-ready applicant queue SHALL include accepted, not-yet-advised applicants whose only active Release Day assignment belongs to a draft session, as well as eligible unassigned applicants. Draft sessions SHALL NOT appear in today's active board or Pending Release Sessions. Print readiness SHALL remain independent, and existing result-ready, referral/re-advising, terminal and scope exclusions SHALL remain in effect. Publication SHALL move an applicant out of the lower queue into their session's existing date-appropriate group without changing assignment or print facts.

#### Scenario: Draft-assigned applicant remains visible
- **GIVEN** an accepted result-ready applicant assigned to a draft Release Day session today or later
- **WHEN** authorized staff opens Release Day
- **THEN** the applicant appears in the lower queue with their truthful print readiness
- **AND** the draft session appears in neither today's active board nor Pending Release Sessions

#### Scenario: Publication hands off to the session group
- **GIVEN** a draft-assigned applicant visible in the lower queue
- **WHEN** staff publishes the session through the existing authorized publication Action
- **THEN** a fresh dashboard excludes the applicant from the lower queue
- **AND** the published session includes them in today's board when scheduled today, or Pending Release Sessions when scheduled outside today
- **AND** dashboard reads do not modify session, assignment or print evidence


### Requirement: Early Session Opening onto Today's Active Board
Authorized Guidance staff holding `guidance.consultation.decide` or `guidance.consultation.plan` SHALL be able to open a `published` Release Day session early for today from `Pending Release Sessions` via a confirmation modal (`POST /consultation/sessions/{session}/open`). Opening a session early SHALL transition its status to `in_progress` under optimistic version locking, preserve its original `scheduled_at` timestamp, record an audit event, and move the session into the Left Column's active Release Day schedule board.

#### Scenario: Staff opens a future published session for today
- **GIVEN** a `published` future Release Day session in the actor's institution and active academic cycle
- **WHEN** authorized staff confirms `Open for Today` with the session's `expected_version`
- **THEN** the session status MUST transition to `in_progress` while its `scheduled_at` timestamp remains unchanged
- **AND** the session and its assigned applicants MUST appear on the active Release Day schedule board (`today_schedule`) and no longer appear in `Pending Release Sessions`

#### Scenario: Stale version or unauthorized early open is rejected
- **GIVEN** a `published` Release Day session
- **WHEN** a request to open the session supplies a stale `expected_version` or comes from an actor outside the institution/capability scope
- **THEN** the session status MUST remain `published` and the request MUST be rejected

### Requirement: Range-Based Active Schedule and Conditional Print Readiness
The Release Day active schedule SHALL display session time ranges (e.g., `08:00 AM – 09:30 AM`) and allow staff to switch freely across active sessions. The unscheduled result-ready pool SHALL be presented as `Results Not Printed Yet & Walk-Ins` with filter controls for `All`, `Needs Print`, and `Printed`. Across all Release Day applicant lists (Active Schedule, Pending Release Sessions, and Results Not Printed Yet & Walk-Ins), an applicant SHALL be labeled `Ready for Release Day` / `Printed` only when their current prepared result has a current confirmed print receipt; when `release_day_readiness === 'ready'`, the UI SHALL display a subtle printed/ready status badge without rendering a print button, and when `release_day_readiness === 'needs_print'`, the UI SHALL display `Needs Result Sheet Print` together with the modular `<PrintDocumentsSlot>` print action.

#### Scenario: Printed applicant shows subtle status without print button clutter
- **GIVEN** an accepted applicant with finalized grading, a current prepared result, and a current confirmed print receipt
- **WHEN** the applicant row renders in the Active Schedule, `Pending Release Sessions`, or `Results Not Printed Yet & Walk-Ins`
- **THEN** the row MUST display a subtle `Printed` / `Ready for Release Day` status indicator
- **AND** it MUST NOT render the per-row print action button

#### Scenario: Prepared but unprinted applicant shows Needs Result Sheet Print and print action
- **GIVEN** an accepted applicant with finalized grading and a current prepared result but no current confirmed print receipt
- **WHEN** the applicant row renders in the Active Schedule, `Pending Release Sessions`, or `Results Not Printed Yet & Walk-Ins`
- **THEN** the row MUST display `Needs Result Sheet Print` and render the modular print action for that applicant
- **AND** direct lookup MUST retain the `Needs Result Sheet Print` status

#### Scenario: Historical or manufacturing evidence is insufficient
- **GIVEN** an applicant has only a historical/corrected print receipt, a superseded document's receipt, or a completed print job without current confirmation
- **WHEN** the Release Day readiness state is projected
- **THEN** the applicant MUST receive `release_day_readiness = 'needs_print'` and MUST NOT be labeled `Ready for Release Day` or `Printed`

### Requirement: Current Release Day Navigation Vocabulary
Release Day staff navigation and the Guidance advising-workspace breadcrumb SHALL use `Release Day`, `Release Day Scheduling`, and, when applicable, `Release Day session`. These navigation surfaces MUST NOT display `Consultation` or `Counselling`. Internal route names, capability keys, and the separate online-consultation service vocabulary SHALL remain unchanged.

#### Scenario: Staff opens Release Day navigation
- **GIVEN** staff with the existing Release Day capabilities
- **WHEN** the staff sidebar renders
- **THEN** the operational item MUST be labeled `Release Day` and the scheduling item MUST be labeled `Release Day Scheduling`
- **AND** neither item nor its section breadcrumb MUST be labeled `Consultation` or `Counselling`

#### Scenario: Guidance opens an advising workspace
- **GIVEN** a Guidance staff member opens an applicant advising workspace directly or from a Release Day session roster
- **WHEN** its breadcrumbs render
- **THEN** they MUST identify `Release Day`, optionally the matching `Release Day session`, and the applicant reference
- **AND** they MUST NOT contain `Consultation` or `Counselling`
- **AND** any session breadcrumb MUST link to the existing session roster route

#### Scenario: Program Head navigation remains distinct
- **GIVEN** a Program Head opens the applicant record
- **WHEN** its breadcrumbs render
- **THEN** the existing `My Programs` context MUST remain and no Guidance-only Release Day navigation MUST be added

#### Scenario: Unauthorized staff do not receive Release Day projections
- **GIVEN** a staff member without the existing Release Day decision or planning capability
- **WHEN** the staff member requests the Release Day dashboard or a foreign session roster
- **THEN** existing denied/not-found behavior MUST remain and no session or applicant projection MUST be exposed