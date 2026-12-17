## ADDED Requirements

### Requirement: Handling ownership is attributable without changing audience
Authorized same-office inquiry staff SHALL be able to claim an unclaimed inquiry, release their own claim, or explicitly reclaim according to current authorized handling rules when work is stranded. Handling attribution SHALL NOT confer exclusive private access or change the inquiry office/audience. Concurrent incompatible claims SHALL conflict rather than display two sole handlers; all transitions SHALL preserve actor/time and payload-bound replay.

#### Scenario: Two staff claim concurrently
- **WHEN** two authorized same-office actors claim the same unclaimed inquiry
- **THEN** only one sole-handler claim SHALL commit and the other SHALL receive current-state conflict recovery without changing conversation membership.

#### Scenario: Handler leaves the office
- **WHEN** a handler becomes inactive or no longer belongs to the inquiry office
- **THEN** an authorized current same-office handler SHALL be able to recover responsibility explicitly without obtaining another office's transcripts or deleting history.

### Requirement: Closed inquiry follow-up creates a linked new conversation
Closed applicant inquiries SHALL stay closed. An eligible applicant SHALL be able to start a new inquiry linked to their own authorized predecessor under current office/cycle eligibility, using ordinary creation and payload-bound replay. The original transcript/close attribution SHALL remain unchanged; predecessor links SHALL not disclose foreign applicant or office histories.

#### Scenario: Applicant follows up after closure
- **WHEN** an eligible applicant sends a follow-up linked to their own closed inquiry
- **THEN** one new inquiry SHALL be created with the validated predecessor link and the closed original SHALL remain unchanged and readable under its existing scope.

### Requirement: Cross-office assistance is a separately reviewed internal topic
Authorized office staff SHALL request help through an independently authorized office-coordination topic with an explicitly reviewed safe summary and bounded authorized context reference. The system SHALL NOT automatically forward applicant transcript bodies, silently reassign the applicant inquiry, impersonate its applicant or expose the internal discussion to the applicant.

#### Scenario: Registrar requests Guidance assistance
- **WHEN** an authorized Registrar staff member reviews and sends a safe assistance summary
- **THEN** the internal office topic SHALL be separate from the original inquiry and the original receiving office SHALL retain applicant-facing responsibility.
