## ADDED Requirements

This unchanged logistics capability is delivered by Cut 4 (tasks 14.1–14.5) of the approved five-cut plan. Reuse correct existing implementation and verify residual moved-owner callers; the thin-Kit authoring change does not authorize a new session workflow or weaker conduct/capacity rules.

### Requirement: Publication establishes logistics rather than assessment approval
An authorized valid session MUST publish without an attached kit or OMR/material acceptance. Existing cycle, venue, schedule, roster, capacity, collision, revision, scope and notification rules MUST remain enforced. Publication MUST freeze its operational capacity and applicable physical seating independently of assessment materials and MUST NOT create fake Booklet, Set, administration or acceptance evidence.

#### Scenario: Publish an ordinary no-kit session
- **WHEN** authorized staff create a simple-capacity session, assign an eligible roster and publish with valid operational prerequisites and no kit
- **THEN** the real publication path succeeds and records the schedule/capacity without asserting assessment or scoring readiness

#### Scenario: Invalid operational prerequisites
- **WHEN** publication has an inactive/wrong-kind room, invalid schedule, ineligible scope, stale revision or over-capacity roster
- **THEN** it is rejected with no partial operational plan, state change, notification or audit receipt

### Requirement: Booking and accommodation use logistical allocations
Reservations, automatic/staff/bulk assignments, walk-in accommodation, relocations and capacity checks MUST use the same current logistical capacity/seat authority rather than require a material snapshot. Simple capacity MUST NOT invent physical seat numbers or Set allocations. Assigned seating MUST allocate unique actual physical seats under the existing availability policy, with durable occupancy history.

#### Scenario: Compete for the final place
- **WHEN** two valid assignment/reservation/accommodation commands race for one remaining place
- **THEN** at most one succeeds and no duplicate active assignment/seat or over-capacity occupancy is committed

#### Scenario: Assign after publication without materials
- **WHEN** an eligible applicant is added or accommodated into a published/running session with available capacity but no assessment binding
- **THEN** logistical assignment succeeds under existing policy and future scoring remains separately gated

### Requirement: Actual conduct and workspace contracts remain intact
Start, attendance, QR check-in, submission reconciliation, manual Close and scheduled auto-close MUST use the existing actual lifecycle, staff capability/duty, assignment and concurrency rules. This change MUST NOT alter authorized early start, started_at/closed_at meaning, scheduled times, auto-close/grace policy or normal Scheduling/Monitoring/Scoring queue membership. Closure MUST initialize the existing grading ledger independently of assessment readiness.

#### Scenario: Conduct without a kit
- **WHEN** staff start a legitimately published no-kit session, record present/absent and close
- **THEN** actual timestamps, attendance/submission records and one grading ledger are retained while scoring requires its own valid binding

#### Scenario: Attendance races with closure
- **WHEN** a manual/QR attendance write races with Close
- **THEN** existing session-first serialization permits only a valid serial result and no attendance is accepted after closure

#### Scenario: Preserve workflow queues
- **WHEN** a session is published, actually started, actually closed and later finalized
- **THEN** existing overlapping Published queues and actual-state handoffs remain unchanged, including explicit history and missing-ledger work

### Requirement: Seating and Set distribution are independent
Physical seating, supported Booklet forms and applicant/seat-to-Set distribution MUST remain distinct. Institution settings MUST control new availability without reinterpreting frozen sessions. Dormant advanced identities and historical distributions MUST be preserved, but this change MUST NOT activate advanced settings or silently remove the explicit hold on unsupported new multi-Set use.

#### Scenario: Assigned seats without a material plan
- **WHEN** an authorized institution uses explicit assigned seating while material preparation is incomplete
- **THEN** the logistical plan can retain unique physical seats without choosing an answer key or fabricating a distribution

#### Scenario: Historical advanced session after settings disabled
- **WHEN** authorized staff view an existing frozen advanced session after availability is disabled
- **THEN** the recorded seat numbers and exact distribution remain historical truth and are not converted to simple mode or Set A

### Requirement: Terminal and reversal paths preserve both histories
Cancellation, unpublication, reassignment and seat relocation MUST preserve current lifecycle restrictions and append/supersede their applicable logistical and assessment records explicitly. They MUST NOT orphan allocations, silently rebind issued/captured/scored administrations or gain permission to unpublish after operational evidence exists.

#### Scenario: Unpublish before operational use
- **WHEN** an authorized permitted unpublication is requested before operational evidence
- **THEN** current logistical allocations are superseded consistently, dependent unused bindings are handled explicitly and history is retained atomically

#### Scenario: Attempt reversal after use
- **WHEN** a reversal or material replacement would reinterpret existing issuance, capture or accepted score evidence
- **THEN** it is rejected or routed through the already-authorized successor/correction policy without overwriting history

### Requirement: Final-only Kits do not create another examination lifecycle
An exact final-only Kit MUST be selectable through existing session create/edit and Direct Assessment paths without a Booklet, Sheet, norm package or scanner receipt. Candidate selection MUST remain draft intent; new accepted finals MUST use an eligible Active exact Kit. Ordinary no-Kit logistical publication/conduct MUST remain possible, with later scoring requiring explicit binding. Existing capacity/seating/assignment/attendance/actual Start/Close/ledger and release policies MUST NOT be changed by the definition's final-only kind.

#### Scenario: Scheduled final-only assessment
- **GIVEN** an approved final-only definition and its exact selected Kit
- **WHEN** authorized staff create/edit a session, assign applicants, publish, conduct and close it
- **THEN** the existing lifecycle produces its grading ledger without fake materials or changed timestamps and scoring accepts finals only after its separate exact eligibility/binding checks

#### Scenario: Direct final-only assessment
- **WHEN** authorized staff create a Direct Assessment with an exact eligible final-only Kit and selected applicants
- **THEN** its existing cohort/assignment/grading path binds the final operation without raw/paper evidence or a second session workflow
