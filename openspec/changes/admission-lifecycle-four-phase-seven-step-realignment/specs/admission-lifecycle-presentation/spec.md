## ADDED Requirements

**Founder terminology correction (2026-10-15):** The current visible Step 6 name is **Release Day**, superseding **Day of Release / Encounter** below. Its scheduling workspace is **Release Day Scheduling**. The broader **Release of Results** phase, stable presentation IDs and all fact/privacy/authorization boundaries remain unchanged. The bounded implementation owner is `consultation-lifecycle-and-navigation-cohesion/spec-release-day-terminology.md`; this correction does not close other lifecycle tasks.


### Requirement: Canonical Four-Phase / Seven-Step Lifecycle
The system SHALL present the admission lifecycle using four ordered macro-phases and seven ordered operational steps: (1) **Application** — **Applications** (submission/intake and Registrar review); (2) **Examination** — **Exam Scheduling**, **Exam Monitoring**, **Scoring & OMR**; (3) **Release of Results** — **Release Scheduling**, **Day of Release / Encounter**; and (4) **Admission Clearance** — **Clearance & Enrollment** (admission clearance and separately evidenced enrollment-sheet issue). The existing stages presentation contract SHALL use IDs `application`, `exam_scheduling`, `exam_monitoring`, `scoring`, `release_scheduling`, `release_encounter`, and `admission_clearance`. These are presentation IDs only. The system SHALL map them to existing authorized facts without replacing current applicant projection records, merging workflow state owners, or synthesizing progress. Phase/step labels and progress SHALL NOT create authorization decisions, business states, or gates.

#### Scenario: Lifecycle navigation renders canonical hierarchy and IDs
- **WHEN** an authorized staff member views lifecycle navigation
- **THEN** the four macro-phases and seven steps appear in the specified order with the canonical presentation IDs, and Applications is identified as submission/intake and Registrar review

#### Scenario: Current projection records are not relabeled as steps
- **WHEN** the seven lifecycle steps are projected from applicant facts
- **THEN** submitted, review, exam, results, consultation, program-choice, and admission-clearance records remain distinct facts and are mapped to the relevant presentation context without being blindly renamed or merged

#### Scenario: Lifecycle phase is presentation rather than a gate
- **WHEN** a workflow is grouped under a phase or displayed with progress
- **THEN** existing domain rules determine action availability and state; the presentation adds no gate, mutation, or fabricated progress

### Requirement: Stable Identifiers, Routes, and GF-21 Authorization
Lifecycle realignment SHALL preserve every existing URI, Laravel route name, HTTP method, parameter, middleware assignment, capability identifier, tool identifier, model identifier, Jitsi callback, and external configuration. This includes `/consultation`, `/consultation/sessions`, `/exams/*`, `/grading`, and `/registrar/enrollment-eligibility` without being limited to them. Protected destinations SHALL continue to use server-authored GF-21 `CapabilityAuthorizer` decisions. Phase membership, navigation presence, and client-side visibility SHALL NOT authorize access. Exam Monitoring SHALL retain existing independent scheduling authorization or active proctor-duty scope.

#### Scenario: Existing destinations retain route identity
- **WHEN** lifecycle navigation links to existing consultation, exam, scoring, release, or Registrar work
- **THEN** the existing URI, route name, method, parameters, and middleware remain unchanged, with no compatibility alias introduced

#### Scenario: Hidden navigation does not grant access
- **WHEN** an actor lacks a destination capability or scope
- **THEN** the server denies the destination regardless of phase membership or client-side presentation

#### Scenario: Proctor duty remains independently scoped
- **WHEN** a proctor reaches Exam Monitoring through the lifecycle presentation
- **THEN** access remains limited to the actor's active assigned duty under the existing authorization contract

### Requirement: Step 6 Release-Day Encounter, Privacy, and Choice
Step 6 SHALL present **Day of Release / Encounter** with academic advising/counseling and the existing program pool/choice confirmation flow. Its supporting print destination SHALL be discoverable in the Release of Results context and SHALL NOT be represented as an eighth step or duplicated navigation link. The applicant SHALL be able to confirm a counselor-endorsed choice or deviate into the pool subject to existing domain rules. Result release, encounter, advising, booking, program choice, and follow-up SHALL remain distinct state owners; result release MAY precede an advising decision. F2F result score profiles SHALL NOT be serialized to the applicant before the in-person encounter. Online result release SHALL remain governed by the existing policy branch.

#### Scenario: Applicant confirms counselor-endorsed choice
- **WHEN** an applicant is offered a counselor-endorsed choice and elects to confirm it
- **THEN** Step 6 presents the existing confirmation path without representing it as an automatic counselor mutation

#### Scenario: Applicant deviates into the pool
- **WHEN** an applicant elects to deviate from the counselor-endorsed choice
- **THEN** Step 6 presents the existing pool-selection path subject to current eligibility and selection rules

#### Scenario: Release precedes advising
- **WHEN** the applicable existing workflow releases results before an advising decision
- **THEN** release and advice remain distinct domain facts and advice does not become a new release prerequisite

#### Scenario: Staff applicant journey shows one advising-backed Result released status
- **GIVEN** a Guidance staff member views an authorized applicant's inner workspace
- **WHEN** Applicant journey renders
- **THEN** it SHALL contain one flat Result released row, matching the other journey rows, without a Release of Results subgroup or separate release/advising details
- **AND** the row SHALL show Complete exactly when existing `readiness.advised` is true and Pending otherwise, independently of `readiness.result_released`
- **AND** this staff-facing label SHALL NOT change release prerequisites, domain facts, advising commands, or applicant score visibility

#### Scenario: Registrar and applicant Home share the decision-backed release milestone
- **GIVEN** the latest effective Release Day decision is approve, modify or override
- **WHEN** Registrar reviews application milestones or the applicant views Home
- **THEN** a single release milestone SHALL be checked and show Released, even without a separate current publication row
- **AND** Registrar SHALL NOT show a separate Consultation advised milestone
- **AND** Home SHALL merge release scheduling and encounter into one Release of Results entry, retaining the booking destination while scheduling is actionable and the encounter destination otherwise
- **AND** publication alone, attendance, scheduling, referral and deferral SHALL NOT complete this milestone
- **AND** the seven operational domain steps, publication/access gates, clearance prerequisites and independent follow-up/document checks SHALL remain unchanged


#### Scenario: F2F scores remain unexposed before encounter
- **WHEN** an applicant has not yet reached the in-person encounter in F2F release mode
- **THEN** no applicant serialization or presentation exposes the result score profile

#### Scenario: Online result release remains policy-gated
- **WHEN** online release is not enabled by the applicable policy
- **THEN** the lifecycle presentation exposes no path that bypasses the policy

### Requirement: Compact Capability-Filtered Staff Navigation
Staff navigation SHALL keep Dashboard and authorized daily operational destinations visible. Dean and Program Head program destinations, Registrar Applications and Admission Clearance, and authorized Guidance Examination and Release of Results work SHALL remain directly discoverable. Existing delegated destinations SHALL NOT be removed merely because an actor has another office or role.

Governance, Communications & Support, and More Functions SHALL be independent accessible disclosure sections. Their links SHALL start collapsed for a new login, except Governance SHALL start expanded for Institutional Admin. Existing server-authored GF-21 capability and resource-scope decisions SHALL remain the authority; disclosure state SHALL NOT grant or remove access.

#### Scenario: Operational staff begin a new login
- **WHEN** operational staff open their staff workspace after a new login
- **THEN** the three supporting sections start collapsed and the actor's authorized operational links remain visible.

#### Scenario: Institutional Admin begins a new login
- **WHEN** Institutional Admin opens the workspace
- **THEN** Governance starts expanded and Communications & Support and More Functions start collapsed.

#### Scenario: Manual disclosure preferences survive navigation and refresh
- **GIVEN** a staff actor has manually opened or closed a supporting section
- **WHEN** the actor changes pages or refreshes within the same login
- **THEN** other section preferences remain associated with the existing actor ID and staff inactivity generation
- **AND** a different actor or login generation starts with its own defaults.

#### Scenario: Staff enter a page within a collapsed section
- **WHEN** staff enter a pathname whose active destination belongs to a collapsed section, including a direct link or another pathname within the same section
- **THEN** that section opens and identifies its active destination
- **AND** staff can manually collapse it until the next pathname entry.

#### Scenario: Communications has unread Messages
- **WHEN** Communications & Support is collapsed
- **THEN** its heading shows the existing Messages unread indicator
- **AND** when expanded the indicator appears on Messages instead, without inventing or combining counts.

#### Scenario: Keyboard or mobile interaction
- **WHEN** staff operate a section heading
- **THEN** it supports keyboard activation, visible focus, `aria-expanded` and a controlled region whose hidden links cannot receive focus
- **AND** toggling a heading does not close the mobile drawer, while choosing a destination retains the existing drawer-close behavior.

### Requirement: Step 7 Admission Clearance Boundary
Under the founder amendment of 2026-10-19 owned by `admission-clearance-boundary-and-workflow-cohesion`, Step 7 SHALL end at admission-clearance confirmation. Separate sheet-issue actions and completion milestones SHALL NOT remain. Historical sheet receipts SHALL be read-only evidence, never a requirement for completion. Confirmation SHALL NOT imply external enrollment or registration.

#### Scenario: Admission clearance is confirmed
- **WHEN** Registrar confirms admission clearance
- **THEN** lifecycle presentation shows admission processing complete without requesting sheet handoff

#### Scenario: External registration is outside NEXIAM
- **WHEN** an applicant or staff member views Step 7 scope
- **THEN** NEXIAM-managed clearance is distinguished from university registration, which is not tracked
