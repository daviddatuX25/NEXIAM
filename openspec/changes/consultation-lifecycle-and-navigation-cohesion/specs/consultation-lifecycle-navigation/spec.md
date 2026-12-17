# Capability: Consultation Lifecycle & Navigation

## ADDED Requirements

### Requirement: Server-Authored Sidebar Lifecycle Order
The staff sidebar MUST present operational domains in true lifecycle order:
1. Admissions
2. Assessment
3. Consultation & Counselling
4. Registrar & Handoff
5. Reports
6. System

#### Scenario: Guidance Counselor views Consultation & Counselling section
- Given a staff user with `guidance.consultation.decide` and `guidance.consultation.plan` capabilities
- When the staff user navigates to any staff page
- Then the sidebar MUST include a section labeled "Consultation & Counselling"
- And it MUST include "Daily Queue" pointing to `/consultation`
- And it MUST include "Session Scheduling" pointing to `/consultation/sessions`

#### Scenario: Guidance Clerk without consultation capabilities does not see Consultation section
- Given a staff user with only `guidance.scoring.manual` and `guidance.results.prepare`
- When the staff user navigates to any staff page
- Then the sidebar MUST NOT include the "Consultation & Counselling" section
- But it MUST include "Scoring" and "Result Documents & Printing" under "Assessment"

### Requirement: Controller Decoupling
The consultation dashboard and decision endpoints MUST NOT reside inside `ReleaseController`. They MUST be owned by dedicated controllers in `App\Http\Controllers\Consultation`.

#### Scenario: Guidance Counselor opens consultation dashboard
- Given an authenticated guidance counselor
- When they request `GET /consultation`
- Then `ConsultationDashboardController@index` MUST handle the request and render `Consultation/Dashboard`
- And the client page MUST render the Release Day queue and its existing sort/filter controls rather than fail during component initialization

#### Scenario: Staff sort and filter the Release Day walk-in queue
- Given an authorized counselor and ready walk-in candidates on `/consultation`
- When the counselor changes the queue sort key or direction
- Then the visible candidates MUST follow the selected ordering
- When the counselor filters by candidate name
- Then the queue MUST show only matching candidates without changing any applicant record

#### Scenario: Guidance Counselor records a consultation decision
- Given an authenticated guidance counselor with `guidance.consultation.decide`
- When they post to `/consultation/{attempt}/decision`
- Then `ConsultationDecisionController@store` MUST execute `RecordConsultationDecision` and return redirect with status flash

### Requirement: Roster-to-Advisory Navigation Handoff
Staff viewing an assigned consultation session MUST be able to navigate directly to the applicant's 1-on-1 advisory workspace.

#### Scenario: Counselor opens advisory workspace from session roster
- Given an assigned examinee in a consultation session
- When the counselor clicks "Advisory Workspace" on the applicant's row
- Then the application MUST navigate to `/consultation/applicants/{attempt}`
- And the breadcrumb MUST permit returning to the session roster

### Requirement: Unified Mobile Consultation Actions
The authorized ready consultation index MUST expose a single center Search circle in its mobile bottom dock. Ready guidance applicant workspaces MUST expose List, the same center Search circle, and Record consultation. Record MUST open the existing decision dialog and preserve its readiness-disabled behavior. Other roles and denied/non-ready surfaces MUST NOT expose the guidance dock.

#### Scenario: Manual lookup and scanner handoff
- Given either authorized consultation surface at mobile width
- When the counselor taps Search
- Then a shared manual-first lookup dialog MUST open
- And eligibility/status MUST come from the existing lookup endpoint
- And ineligible results MUST NOT offer an Open action
- When Scan QR is selected
- Then lookup MUST close before the existing global scanner opens
- And no second camera engine or decision write MUST be introduced

#### Scenario: Scrollable applicant workspace
- Given the mobile applicant workspace
- When the counselor scrolls active tab content
- Then the tab strip MUST stay at the shell main scrollport top with explicit selected state
- And final content MUST remain scrollable above the safe-area-aware dock
- And the existing desktop presentation and role-specific tab semantics MUST remain intact


### Requirement: Canonical Release Day Presentation
Current release-workflow presentation SHALL use Release Day for the operational queue and Release Day Scheduling for the scheduling workspace, superseding the older visible Consultation & Counselling, Daily Queue and Session Scheduling labels above. Release of Results SHALL remain the broader phase. The create-page entry SHALL say Schedule Release Day; queue-to-scheduling navigation SHALL say Manage Release Days. Draft-save wording SHALL NOT imply publication.

#### Scenario: Staff follow release navigation
- **GIVEN** an authorized staff member on Release Day
- **WHEN** they select Manage Release Days and then Schedule Release Day
- **THEN** the existing scheduling list and create destinations SHALL open with aligned visible titles and unchanged capability checks

#### Scenario: Session and applicant appointment remain distinct
- **GIVEN** a staff-managed scheduled event and an applicant's assigned or reserved slot
- **WHEN** staff or applicants view the corresponding guidance, status or error messages
- **THEN** the event SHALL be described as a Release Day session and the applicant slot as a Release Day appointment
- **AND** booking SHALL NOT be presented as encounter completion, advice completion or result availability

#### Scenario: Xiam explains current controls
- **GIVEN** the registered release scheduling or operational walkthrough
- **WHEN** a user opens the guide
- **THEN** guide discovery, titles and instructions SHALL use Release Day terminology and match actual control labels without obsolete Consultation & Triage workspace naming
- **AND** tour identifiers, targets and execution behavior SHALL remain unchanged

#### Scenario: Separate services and historical facts are preserved
- **GIVEN** actual online consultation, academic advising, or a historical notice
- **WHEN** the presentation terminology is aligned
- **THEN** distinct service meanings, domain facts, identifiers and stored historical content SHALL remain unchanged

### Requirement: Scheduling actions receive the listed session version

Release Day session list rows SHALL expose the actual current session version used by existing Publish, Cancel, reservation and completion controls. Versioned requests SHALL retain their required `expected_version` contract and Actions SHALL retain locked stale-version rejection, current institution/capability scope and lifecycle preconditions. Missing versions SHALL NOT be guessed or defaulted.

#### Scenario: Staff publish or cancel from a fresh session list
- **GIVEN** an authorized staff member views a current session row
- **WHEN** the staff member invokes Publish or confirms Cancel with its required reason
- **THEN** the request includes that row's actual version and reaches the existing transition checks
- **AND** a filled current version does not produce a false “expected version field is required” error

#### Scenario: Session changes after staff open the list
- **GIVEN** a listed version is older than the current saved version
- **WHEN** staff invoke a versioned transition using that stale row
- **THEN** the Action rejects the request without changing the session or active assignments
- **AND** the staff member must refresh before deliberately retrying

### Requirement: Release Day campus date and time remain stable across edits

A timezone-less schedule entered through Release Day Create/Edit SHALL represent `Asia/Manila` campus wall-clock time and SHALL be normalized to the established UTC storage convention. Explicit timezone-bearing inputs SHALL preserve their actual instant. Create preview, staff list/calendar, detail and Edit controls SHALL show the same campus date/time independently of browser timezone. Saving an unchanged draft repeatedly SHALL NOT add or subtract timezone offsets. Application/server timezone and stored historical schedules SHALL NOT be globally changed or automatically reinterpreted.

#### Scenario: Staff select a near-midnight campus schedule
- **GIVEN** staff select `2026-11-20T23:30` in the Create form
- **WHEN** they save and reopen the draft on Edit
- **THEN** its input and staff display show November20 at23:30 in campus time, not November21 at07:30
- **AND** an unchanged Edit save preserves the same instant

#### Scenario: Browser timezone differs from the campus
- **GIVEN** the same saved session is opened in browsers using different local timezones
- **WHEN** staff view or edit its schedule
- **THEN** campus date/time and calendar placement remain identical

#### Scenario: A caller supplies an explicit timezone offset
- **WHEN** an authorized caller supplies a valid offset-bearing schedule
- **THEN** the saved instant remains faithful to that offset and staff presentation resolves it into campus time
