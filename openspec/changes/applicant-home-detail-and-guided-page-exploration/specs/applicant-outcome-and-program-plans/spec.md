## ADDED Requirements

### Requirement: Applicant Outcomes Reflect Independent Evidence
Home summaries, Release Day, clearance detail and Xiam explanations SHALL agree on current source-backed facts while distinguishing applicant action from staff processing. Appointment, encounter decision, academic review, appearance request, result availability, document verification and confirmed clearance SHALL remain independent. Completed Release Day SHALL have an explicit ending without implying admission approval, current clearance or external enrollment. Online released results SHALL not depend on appointment attendance; F2F access SHALL retain its existing owner predicate.

#### Scenario: Decision recorded but document delivery pending
- **WHEN** the applicant has a qualifying completed decision but the current official portal result is still preparing
- **THEN** Release Day reports its completion and delivery preparation separately without exposing unreleased scores, restarting booking or claiming a download is ready

### Requirement: Review Is Not an Appearance Request
A required academic referral SHALL show applicant-safe review status and only current safe instructions. A referral alone SHALL not instruct an office visit or another Release Day booking. An explicit appearance request SHALL show its department, purpose, recorded timing and instructions, with contextual wayfinding when configured. Resolved or superseded requests SHALL cease to be current applicant actions.

#### Scenario: Asynchronous department review
- **WHEN** an effective referral is pending without an appearance request
- **THEN** the applicant sees review underway with no invented visit, deadline, turnaround promise or duplicate appointment task

#### Scenario: Appearance requested then resolved
- **WHEN** a previously required appearance has been authoritatively resolved
- **THEN** Home, detail and Xiam stop presenting that visit as outstanding while preserving appropriate historical facts

### Requirement: Registrar Handoff Follows Recorded Instructions
Registrar visit/wait/submission instructions SHALL come from current applicant-safe recorded instructions. Missing instructions SHALL be disclosed, not replaced by a fabricated visit, notification promise or enrollment eligibility. Not yet checked SHALL remain distinct from Missing/Deficient. Previously submitted documents awaiting staff verification SHALL not alone generate an applicant resubmission task. Explicit correction requests SHALL show their exact items and safe instructions.

#### Scenario: Staff verification pending
- **WHEN** supplied documents await checking and no correction request or visit instruction exists
- **THEN** the applicant sees verification pending with no current requested action and is not told to resubmit or automatically proceed for enrollment

#### Scenario: Correction requested
- **WHEN** Registrar sends an effective itemized correction request
- **THEN** the applicant sees the current requested items and instructions without private remarks or demands to resubmit unrelated verified documents

### Requirement: Supplemental Acknowledgement Is Not a Clearance Gate
The optional program-plan acknowledgement SHALL NOT be required for admission clearance. Effective permitted program selection, ordinary quota reservations, required academic follow-up resolution, document verification, result/decision prerequisites and attributable Registrar confirmation SHALL remain required under their existing authorities. Removing acknowledgement SHALL not create an automatic selection, consent receipt, clearance or external enrollment fact. Existing acknowledgements SHALL remain historical evidence.

#### Scenario: Unacknowledged Guidance program
- **WHEN** an otherwise valid effective Guidance program exists and all remaining clearance prerequisites hold but supplemental acknowledgement is absent
- **THEN** acknowledgement alone does not block confirmation and no applicant-consent event is fabricated

#### Scenario: No valid program or unresolved required follow-up
- **WHEN** the applicant lacks an effective permitted program or a required academic follow-up remains unresolved
- **THEN** clearance remains blocked for that actual prerequisite regardless of optional plan acknowledgement

### Requirement: Program Plans Distinguish Reports From Official Changes
Program-plan prompts SHALL be optional and contextual, never an unfinished mandatory Home milestone. They SHALL distinguish still my plan, considering another program, choosing another program, reporting external enrollment and needing help. An official change SHALL use the existing freshly authorized choice/transfer path; a report SHALL be attributable and clearly unverified, with no automatic program, quota, referral resolution or clearance mutation. No response or page view SHALL count as agreement. The affected report recipient, retention, correction and notification contracts SHALL be explicit before enabling a new report write path.

#### Scenario: Applicant reports another enrollment
- **WHEN** an applicant submits an allowed report of external enrollment
- **THEN** staff receive the report through its approved scoped path while the official admission program, reservations and clearance remain unchanged until any separately authorized correction

#### Scenario: Official change after confirmed clearance
- **WHEN** the applicant requests a program change after current confirmed clearance
- **THEN** the existing correction/reopening boundary applies and the optional prompt cannot silently overwrite the pinned program

### Requirement: Department Office Is the Wayfinding Destination
An appearance destination SHALL resolve from the authorized target program to its responsible department's configured office location rather than an individual staff member's presumed room. Absent or ambiguous mapping SHALL show an honest contact fallback. Geolocation SHALL remain optional and existing privacy/manual/photo fallback rules SHALL apply.

#### Scenario: Two programs share a department
- **WHEN** their valid appearance instructions resolve to the same configured department office
- **THEN** both use that destination without requiring per-Program-Head room mapping

### Requirement: Current Confirmation Is the Admission Ending
Only current authoritative confirmed admission clearance SHALL produce final admission-processing completion. Ready, recorded decision, historical confirmation or sheet issue SHALL not substitute. Reopening SHALL remove current completion language. External enrollment SHALL never be declared by clearance or an applicant report.

#### Scenario: Clearance confirmed then reopened
- **WHEN** an authorized reasoned reopening invalidates current clearance
- **THEN** applicant completion changes to the current correction state without erasing the historical confirmation or claiming external enrollment was reversed
