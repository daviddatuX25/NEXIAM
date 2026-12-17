## ADDED Requirements

### Requirement: Scoped reserved program places summary
The staff dashboard SHALL project `course_placement` as a nullable aggregate containing `placed`, `quota`, and `percent`. It SHALL use existing active-cycle program commitment and quota rules, not result-document counts or enrollment-sheet issuance. Missing scope SHALL remain unavailable rather than being converted to zero.

Executive and Registrar actors SHALL retain their already-authorized academic scope. Program Heads and Deans SHALL retain assigned-program or department scope unless a broader existing Executive or Registrar capability applies. Guidance SHALL receive only an institution-and-cycle-scoped scalar aggregate when authorized by `GUIDANCE_REPORTS_VIEW`; exam scheduling or manual scoring capability alone SHALL NOT authorize the aggregate. Guidance's `academic_scope` SHALL remain null.

#### Scenario: Guidance has current program commitments
- **GIVEN** a Guidance actor authorized for aggregate reports and an active cycle with current program commitments
- **WHEN** the actor opens staff Home
- **THEN** Reserved program places shows the actual authorized commitment count
- **AND** no per-program rows or applicant records are added to Guidance's dashboard payload.

#### Scenario: Guidance lacks report authority
- **GIVEN** a Guidance actor with exam scheduling permission but no report authority
- **WHEN** staff Home is projected
- **THEN** `course_placement` is null rather than an institution-wide count or a fabricated zero.

#### Scenario: Program Head has a narrower scope
- **GIVEN** current commitments in both the assigned program and another program
- **WHEN** a Program Head without broader Executive or Registrar authority opens staff Home
- **THEN** the placement aggregate includes only the assigned program scope.

#### Scenario: Missing or foreign cycle
- **GIVEN** no active cycle or a cycle outside the actor's institution
- **WHEN** the placement aggregate is requested
- **THEN** the aggregate is unavailable rather than a fabricated zero or another institution's total.

### Requirement: Clear and nonduplicated Home summary
Staff Home SHALL retain only one visual indicator of elapsed academic-cycle time. It SHALL remove the duplicate horizontal elapsed-time bar while preserving the existing gauge and date context. Its Cycle Summary SHALL display separately labeled Applications, Applicants tested, Exam sessions completed, and Reserved program places rather than a mixed-unit tested/scored ratio or the secondary active-day pace card.

#### Scenario: Different attendance and session counts
- **GIVEN** the cycle contains six present attendance records and eleven completed or finalized exam sessions
- **WHEN** staff Home renders the Cycle Summary
- **THEN** Applicants tested shows six and Exam sessions completed shows eleven as independent metrics
- **AND** neither is presented as a numerator or denominator of the other
- **AND** the roadmap session metric describes completed sessions, not scored applicants.

#### Scenario: Elapsed cycle display
- **GIVEN** an active academic-cycle roadmap
- **WHEN** staff Home renders
- **THEN** the elapsed-time gauge and date context remain visible
- **AND** no second horizontal elapsed-time progress bar is rendered.
