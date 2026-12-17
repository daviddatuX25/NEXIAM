> SUPERSEDED TARGET, 2026-10-07: Use `admission-clearance-boundary-and-workflow-cohesion/specs/admission-clearance-interface-cutover/spec.md`. Safe audit evidence remains useful, but this package's prospective enrollment-stage controls are not the target.

## ADDED Requirements

### Requirement: Authoritative Facts and Action-Specific Readiness
The system SHALL project workflow status from committed authoritative facts rather than an independently editable pipeline status. Acceptance, document verification, assignment source/publication, individual attendance/submission, raw/norm/finalized scoring, current prepared/generated document, physical print, consultation outcome, effective channel issuance, acknowledgement and enrollment stamps SHALL remain distinct. Lists, detail pages, preflight and ordinary Actions SHALL use the same applicable predicates; an authorized view SHALL remain available when a mutation is blocked.

#### Scenario: Prepared is not printed or issued
- **WHEN** grading and the current document are ready without print or issuance evidence
- **THEN** staff see Result prepared with separate print/delivery facts rather than a universal Ready badge claiming all operations are permitted

#### Scenario: Document readiness does not masquerade as grading status
- **WHEN** grading is finalized but the document is missing or unavailable
- **THEN** the page names document preparation as the blocker rather than directing staff to finalize grading again

#### Scenario: Private values remain private
- **WHEN** Registrar or an applicant reviews stage readiness
- **THEN** the projection exposes only authorized status/own-issued fields and does not disclose confidential scoring tables, unissued scores or private counseling notes

### Requirement: Truthful Scheduling Source, Publication and Expectations
Exam and consultation pages SHALL prioritize an existing valid assignment before calendar availability. They SHALL distinguish staff assignment from applicant reservation and show publication separately. A Book/Reserve action SHALL appear only where the applicant can presently reserve an eligible slot. Empty/full/expired/ineligible availability SHALL NOT promise a future booking window, direct assignment or visit date. Supported future alternatives MAY be described conditionally using effective policy and verified instructions.

#### Scenario: Staff assignment awaiting publication
- **WHEN** Guidance assigns an applicant to an unpublished session
- **THEN** the portal shows Assigned by Guidance and Awaiting publication, without Booking done, Reserved by you or Official confirmation

#### Scenario: Applicant reservation
- **WHEN** an applicant has a valid self-reserved published slot
- **THEN** the portal identifies Reserved by you with its actual confirmation and session details, not staff-assigned wording

#### Scenario: Existing appointment despite no open slots
- **WHEN** the applicant has a valid assignment and there are no remaining self-booking slots
- **THEN** the portal displays that assignment and does not tell them to book another session

#### Scenario: No current availability with supported alternatives
- **WHEN** an eligible unassigned applicant has no presently reservable sessions and both paths are supported
- **THEN** the page states current unavailability and conditionally explains that slots will appear if booking opens or Guidance may assign directly, without promising either event

#### Scenario: All offered sessions are full
- **WHEN** published bookable sessions exist but no eligible capacity remains
- **THEN** the portal says No available slots rather than falsely claiming booking has not opened, and it has no executable Book action

#### Scenario: Unsupported future method
- **WHEN** effective policy does not permit applicant booking or no policy evidence supports a method
- **THEN** the page does not advertise that method or invent office hours, mandatory walk-in instructions or dates

### Requirement: Individual Conduct and Completion
A closed exam or consultation session SHALL NOT establish an individual's attended/submitted/advised/passed outcome. The applicant schedule SHALL stop showing an ended appointment as future, show the individual's evidenced outcome or Unverified, and derive the next step from actual scoring/result/consultation facts. Deferred/referred advice SHALL remain distinct from latest confirmed advice.

#### Scenario: Session completed but applicant absent
- **WHEN** an exam session is closed and the applicant was recorded absent
- **THEN** their portal shows the absent outcome with verified staff-contact/recovery guidance rather than Exam done and indefinite expected results

#### Scenario: Closed session without individual evidence
- **WHEN** a historical fixture/session is completed but attendance or submission evidence is absent
- **THEN** the checker shows the relevant Unverified conduct facts without manufacturing attendance, submission, passing or an upcoming appointment

#### Scenario: Exam and grading already complete
- **WHEN** individual conduct and grading finalization are complete
- **THEN** the next step uses the current preparation/delivery/consultation state and does not say Awaiting scoring finalization

### Requirement: Consultation Readiness Without New Overrides
Start Advising navigation SHALL use a subtle blocker explanation only when a relevant prerequisite is unmet; it SHALL permit authorized workspace review and link to the actual normal recovery path. It SHALL NOT create an F2F encounter or print/delivery evidence merely from lookup or navigation. F2F recording SHALL retain actual print evidence; explicitly permitted online recording SHALL retain encounter/admission/host/window evidence. Staff counseling SHALL NOT acquire a prior-release prerequisite from applicant-selection rules.

#### Scenario: Prepared unprinted F2F case
- **WHEN** staff opens Start Advising for a prepared but unprinted F2F applicant
- **THEN** the explanation identifies Print not confirmed and offers workspace review and an authorized printing path, without a release-first instruction or unapproved bypass

#### Scenario: Normal prepared and printed case
- **WHEN** ordinary F2F prerequisites are satisfied
- **THEN** navigation opens the workspace without repeated exception confirmations and the decision uses the existing atomic direct/scheduled workflow

#### Scenario: Lookup does not record conduct
- **WHEN** staff scan or look up an applicant
- **THEN** no consultation encounter/outcome is created merely by that navigation

### Requirement: Current Issuance and Downstream Gate Preservation
The system SHALL distinguish advised, printed, physically handed over and portal-issued outcomes. Book consultation prompts SHALL be removed after an effective advised outcome while outstanding delivery remains visible. Applicant result access SHALL require effective portal issuance for the exact current document. Applicant selection/acknowledgement, PH protected views and Registrar stamps SHALL retain their approved issuance, scope, quota and paper requirements. Any current release for a superseded document SHALL NOT certify current issuance.

#### Scenario: Advice complete but result not delivered
- **WHEN** an applicant is advised and issuance is still pending
- **THEN** the portal shows Consultation completed and Delivery pending, with no stale Book consultation CTA and no unissued scores

#### Scenario: Physical handover is not portal access
- **WHEN** valid physical delivery exists without a portal-channel issuance
- **THEN** paper delivery is shown accurately but portal result download is not granted merely from mode or physical channel

#### Scenario: Stale release receipt
- **WHEN** an older document was issued but the current document is a successor
- **THEN** status and final commands do not treat the older receipt as current-document issuance

#### Scenario: Program choice after advice without issuance
- **WHEN** staff have recorded advice/pool but the approved applicant issuance prerequisite remains unmet
- **THEN** the applicant sees the actual pending prerequisite and cannot submit selection/acknowledgement through a misleading enabled control

### Requirement: Registrar Enrollment Status and Existing Commands
The per-student checker SHALL show final Enrolled before Enrolling before pre-enrollment readiness, along with authorized program, checklist and follow-up facts. Approved controls SHALL reuse existing enrolling/enrolled/reversal Actions and preserve paper reference/hash/verifier, acknowledgement, reason, idempotency and final execution checks. UI availability SHALL NOT replace Action authorization.

#### Scenario: Already enrolled record
- **WHEN** Registrar opens a final-enrolled record
- **THEN** the checker shows Enrolled, its final program/stamp and read-only document history, not merely Eligible for enrollment

#### Scenario: Enrolling with unresolved PH work
- **WHEN** an applicant is enrolling with an unresolved targeted follow-up
- **THEN** the checker shows the current stamp and remaining work; final enrolled remains blocked without falsely reverting the record to unaccepted

#### Scenario: Signed-paper requirements remain
- **WHEN** a staff member attempts final enrollment with incomplete paper verification despite complete documents
- **THEN** the existing final command rejects the action for the paper prerequisite rather than treating checklist completion as sufficient

### Requirement: Real Operational Metrics and Safe Fixtures
Dashboard backlog SHALL derive unfinished grading facts within the authorized workspace/cycle. Charts and turnaround SHALL use documented real aggregates or explicit Unavailable states, not hardcoded example values presented as live. Demo seeds SHALL preserve practice isolation and genuine simulated conduct transitions rather than fabricating institutional history; their scored numerator and eligible denominator SHALL be consistent.

#### Scenario: Completed exam with finalized grading
- **WHEN** grading for a completed session is already finalized
- **THEN** that session is excluded from the pending-finalization backlog

#### Scenario: Unsupported turnaround metric
- **WHEN** no approved implemented calculation supplies turnaround
- **THEN** the dashboard shows Unavailable rather than a hardcoded zero-day success value

#### Scenario: Demo grading consistency
- **WHEN** a developer recreates a finalized consultation demo through the supported fixture path
- **THEN** its attendance/submission/roster evidence matches scored progress and is identified as synthetic, without changing real history

### Requirement: Bounded Broken-Path Repair and Owner Handoffs
The plan SHALL track confirmed printing failure, published-session reassignment allocations, reconsideration reconciliation and reservation time eligibility with exact owner/current-source evidence. Repairs SHALL preserve root/mutex ordering, historical allocations, scope, idempotency and existing timing exceptions. Typed raw/norm/finalized discovery and result/print consumers SHALL be integrated only after their owner delivers the required R2/R10/R11 acceptance; this plan SHALL NOT certify typed operation from legacy-only proof.

#### Scenario: Batch printing loads its real grading model
- **WHEN** authorized staff opens the existing batch-print page
- **THEN** the page uses the canonical Assessment grading model and renders the actual applicants/history instead of the previously observed namespace TypeError

#### Scenario: Reassigned published candidate
- **WHEN** an authorized reassignment to a published target succeeds
- **THEN** source allocation is ended and the target has its required current material allocation atomically, including simple-capacity logical allocations, so otherwise-valid conduct closure is not blocked by the transfer

#### Scenario: Reconsideration has explicit assignment disposition
- **WHEN** acceptance is reconsidered for an applicant with manual/reserved/automated assignments
- **THEN** the approved disposition is applied or explicitly surfaced as an unresolved reconciliation conflict, not silently represented as reconciled after a swallowed failure

#### Scenario: Expired reservation offer
- **WHEN** ordinary applicant reservation is outside the approved session/reservation timing rules
- **THEN** calendar and final Action agree that the slot is unavailable; an existing approved staff accommodation remains a separate path

#### Scenario: Typed raw completion is not finalization readiness
- **WHEN** typed raw metrics are complete but required norm outputs are pending
- **THEN** the scoring page distinguishes raw completion from Awaiting norms and finalization remains denied under the typed owner's predicate

#### Scenario: Typed finalized result discovery
- **WHEN** the typed owner completes supported finalized-result consumer delivery
- **THEN** printing/backlog discovers the selected finalized result without requiring duplicate legacy score rows, preserving institutional evidence holds and role privacy

### Requirement: Recovery Does Not Fabricate Evidence
The plan SHALL keep existing normal methods separate from new recovery policies. External official-document intake, F2F advice without required paper, retrospective conduct recording and post-enrollment checklist repair SHALL remain decision-required until their own scoped evidence/authorization/correction contracts are approved. Reason, evidence upload or double confirmation SHALL NOT independently waive identity, verified documents, scores, issuance, acknowledgements, quota or enrollment invariants.

#### Scenario: Template engine fails
- **WHEN** staff report external Word preparation because the generator is unusable
- **THEN** the plan identifies the authorized external-content verification/approval contract still required and does not automatically bind uploaded bytes as official results

#### Scenario: Staff seek late recording
- **WHEN** actual work occurred outside the software window
- **THEN** the system uses an already approved recovery method or shows the missing policy boundary, without inventing timestamps, submissions or completion through a generic override
