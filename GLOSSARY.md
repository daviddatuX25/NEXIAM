# NEXIAM

Domain language for admission, assessment, and counselling. These definitions distinguish what a test measures from how answers are arranged on paper.

## OMR capture

**Scanner workbench**:
The staff-controlled workspace for capturing answer-sheet pages, inspecting their evidence and resolving capture issues. Using a phone camera does not move this workspace to the phone.

**Paired camera**:
A phone authorized as the camera peripheral of one scanner workbench. It supplies preview and page images but does not choose the applicant, advance assessment state or approve results.

**Command card**:
A separately printed QR instruction presented to the scanner to request an operator action. It is not an answer-sheet identity code, an applicant credential or permission to bypass the current workflow.

## Assessment

**Test instrument**:
An identified assessment with an edition or form, administration instructions, scoring rules, and intended interpretation. An instrument is not an answer-sheet layout or a conversion table.

**Test Setup**:
The scoring definition of an assessment: its subtests, required inputs, raw-scoring rules, measured abilities and applicable conversion choices. It is distinct from a Booklet or physical Answer Sheet.

**Test Kit**:
A named configuration referencing one selected Test Setup and the materials and exact item matching applicable to its use. It does not redefine the scoring rules. A Kit can support scoring without paper or combine paper-based answers with recorded measurements.

**Kit draft**:
An editable Kit configuration that has not been locked for use. Saving a draft does not create a locked Kit version.

**Kit version**:
A locked edition of a Test Kit identifying the exact definitions, materials and matching selected for use. A later edition does not change what an earlier applicant sitting used.

**Assessment administration**:
One applicant's actual sitting of an assessment, including the exact configuration used and the provenance of its inputs and results. It is distinct from the session's schedule or attendance.

**Automated-scoring verification**:
Evidence that a particular assessment configuration correctly recognized known marked answers and produced independently expected raw scores over its required acceptance cases. It does not establish institutional permission, norm validity or physical qualification by itself.

**Test section/subtest**:
A named part of a test instrument, such as Vocabulary or Computation, with its own items or measurement procedure. A subtest is distinct from an aptitude construct and may occupy several answer-sheet blocks or pages.
_Avoid_: Domain one, aptitude area when referring to a physical test's item group

**Answer-sheet mapping block**:
A group of answer locations on a particular sheet page. Several blocks may represent items belonging to one subtest.
_Avoid_: Subtest when referring only to a group of plotted bubbles

**Aptitude construct**:
The ability being assessed, such as Verbal Aptitude or General Ability. A construct is distinct from the subtests or measurements used to assess it.

**Item observation**:
The selected response, confirmed absence of a response, or unresolved mark recorded for an item. An observation does not itself establish whether the answer is correct.

**Item score**:
The points awarded to an item under the applicable scoring rule and answer key. An item score is distinct from a norm-converted result.

**Raw metric**:
A result before norm conversion, obtained from item scores, an approved measurement procedure, or a defined combination of other raw metrics. Its units and validity belong to the test instrument.

**Derived raw metric**:
A raw metric obtained from specified component raw metrics rather than a separate set of answered items. A composite does not imply an independent answer-sheet section.

**Norm conversion**:
The interpretation of an applicable raw metric using an approved reference population and conversion table. A raw percentage is not necessarily a percentile rank.

**Norm package**:
An identified set of norm tables with its source, edition, applicable population, and output measures. A package name alone does not establish applicability or approval.

**Percentile rank**:
A norm-relative measure of position in a specified reference population. It is not the fraction of test items answered correctly.

**Stanine**:
A nine-category norm-referenced score. It is not interchangeable with a raw score or percentile rank.

## Exam operations

**Simple-capacity exam**:
An exam scheduled by the number of applicants a room can accommodate, without prescribing each applicant's physical seat.

**Assigned-seating exam**:
An exam whose published plan assigns applicants to specific physical seats. Its seating plan remains part of that exam's recorded administration.

**Booklet Set**:
A particular ordered form of one Booklet with its own corresponding answer key. One Booklet normally uses one Set; different Booklets do not share a key merely because each uses a single Set.

**Booklet distribution list**:
A session-specific list telling authorized exam staff which Booklet Set to give each applicant. It does not contain correct answers.

## Release of results

**Release of Results**:
The admission phase covering release scheduling, result issuance, and Release Day academic advising and program-choice guidance. Advising is part of this phase, not a separate admission phase; result issuance and a recorded advising decision remain distinct facts.

**Release Day**:
The post-examination encounter in which an applicant receives the applicable result-release service and academic guidance. Result release, advising, and program-choice confirmation remain distinct facts.
_Avoid_: Day of Release, consultation when naming this workflow

**Release Day session**:
A staff-managed scheduled event with a date, time window, venue, and applicant capacity. It can accommodate multiple applicants.
_Avoid_: Appointment when referring to the entire event

**Release Day appointment**:
An individual applicant's reserved or assigned place in a Release Day session. An appointment does not establish that the encounter or advising has been completed.
_Avoid_: Consultation booking, release appointment without Release Day context

## Admission clearance

**Document requirement**:
A physical credential or supporting item configured for an applicant track that must or may be presented for Registrar review.
_Avoid_: Intake requirement, intake document requirement

**Document checklist**:
An applicant's per-application set of required and optional physical documents with their recorded Registrar inspection outcomes.
_Avoid_: Intake document requirements, intake checklist

**Admission clearance**:
Registrar's confirmation that an applicant has satisfied the admission requirements for the specified program. This is the final normal NEXIAM action; the applicant can proceed to the institution's separate enrollment process. It does not confirm that the applicant is enrolled.
_Avoid_: Enrolling, enrolled, final enrollment when describing admission clearance

**Enrollment-sheet handoff**:
A historical record of physical enrollment-sheet issue retained for audit. NEXIAM no longer requires or records new handoffs after admission clearance; existing receipts do not prove external enrollment.

**Paper follow-up verification**:
An authorized staff member's verification of an academic follow-up outcome recorded on institutional paper. It is distinct from a Program Head or Dean recording that outcome digitally.

## Admission

**Applicant number**:
The public academic-year reference identifying one applicant's admission application across notices, permits, rosters, and result documents. It is non-secret and distinct from the applicant's portal access key.

**Examinee number**:
The numeric sequence portion of an applicant number used on answer-sheet bubble grids, compact institutional permits, and cycle-scoped lookups. Within an academic cycle or examination session, it identifies the same application as the full applicant number.
