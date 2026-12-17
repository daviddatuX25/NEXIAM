## ADDED Requirements

### Requirement: Exact combined official document

The system SHALL use the supplied official ICAT Form 1a and Form 1b as one combined Letter-size document, preserving its unequal section proportions, source labels, branding, photo frames, signature lines and cut line. It SHALL preserve original source bytes and record source/derived template checksums. It SHALL NOT substitute the Folio result sheet or silently alter historical source text, including the specimen application-number prefix. Final numbering treatment requires the institutional decision defined in design G1.

#### Scenario: Template generation preserves the source geometry
- **WHEN** a valid synthetic applicant's official form is produced through the real Word-to-PDF pipeline
- **THEN** the result has exactly one 612 × 792 point page, complete readable content in the proper source regions, both photo frames and the unchanged cut-line position
- **AND** no added margin, crop, stretching, overlap or unreadable font shrinking is accepted as equivalent fidelity

#### Scenario: Data does not fit the approved layout
- **WHEN** a long valid name, address or full school name cannot fit readably in the approved bounds
- **THEN** generation reports a recoverable layout problem without clipping, abbreviation or silent repagination
- **AND** the saved application remains intact and paper completion remains possible

### Requirement: Bounded email typography and conditional upper-field wrapping

The renderer SHALL preserve the complete saved email in both original named shapes. Each shape SHALL independently use 7.5pt when it fits on one line, otherwise 7pt when it fits on one line. Only the upper `icat_contact_email_top` shape MAY use a deterministic, measured two-line layout at 7pt with the original exact 8.5pt line spacing, expanding its temporary filled-document height from 8.5pt to no more than 18pt while preserving its original position, width, writing rule and surrounding artwork. The lower `icat_contact_email` shape SHALL remain single-line; no lower-field expansion is authorized by this cut. The source template and saved value SHALL remain unchanged.

The selected font, line split and layout revision SHALL participate in the current-output fingerprint and SHALL be applied by the actual queue renderer. Unsupported characters or values that cannot fit the allowed layouts SHALL fail recoverably with an Email address label and paper/Registrar guidance, without truncation, abbreviation, omission or fonts below 7pt. Historical job fingerprints and artifacts SHALL not be rewritten.

#### Scenario: Email requires the qualified upper two-line layout
- **GIVEN** the complete email fits the lower shape on one line at an allowed font size and fits two measured upper lines at 7pt
- **WHEN** the current authorized applicant or staff requests the form
- **THEN** the queue renders the identical complete email in both shapes without clipping or obscuring the original rule, populated neighboring fields or other artwork
- **AND** the output remains one Letter page and its freshness identity includes the exact typography plan

#### Scenario: Email cannot fit the qualified layouts
- **WHEN** either shape cannot visibly contain the complete email under the allowed layouts
- **THEN** generation fails recoverably, preserves the saved email and allows paper completion or Registrar print assistance

#### Scenario: Wrapping has not passed real-render acceptance
- **WHEN** the actual queue-rendered upper field has not been verified with populated neighboring fields, boundary-width values and unobscured artwork
- **THEN** publication of wrapping remains held; synthetic XML text presence alone does not qualify the layout


### Requirement: Submitted applications cannot produce apparent examination approval

The system SHALL offer an early application-copy path following valid submission under current applicant ownership. Before Registrar acceptance, the NOA portion SHALL conspicuously be marked not valid and SHALL NOT expose an unqualified APPROVED assertion as a current exam permit. It SHALL leave unrecorded staff and schedule facts blank. An approved lower-region annotation or masking treatment MUST precede activation; merely leaving date/room/time blank is insufficient.

#### Scenario: Applicant downloads immediately after submission
- **WHEN** an own-record pending applicant requests an early combined application copy
- **THEN** Form 1a contains only saved facts, Form 1b is visibly not valid pending Registrar acceptance, and no tentative schedule is disclosed
- **AND** generating it does not accept, assign, publish, physically verify or clear the applicant

#### Scenario: Institutional annotation treatment is unresolved
- **WHEN** the original APPROVED statement cannot yet be safely qualified under an approved layout
- **THEN** early combined-NOA activation is held with a documented gate rather than issuing a misleading permit or silently abandoning the early application-copy requirement

### Requirement: Registrar acceptance and published scheduling are independent authorities

The system SHALL rely on existing Registrar application acceptance and Guidance applicant-visible publication/assignment predicates. Submission, online document review, automatic distribution, printable reference or photo upload SHALL NOT constitute acceptance. The form integration SHALL NOT impose final clearance's all-document verification predicate at initial acceptance or invent rules for partially submitted physical requirements.

#### Scenario: Accepted applicant has a tentative allocation
- **WHEN** Registrar has accepted an application but the assignment's schedule is not currently published to the applicant
- **THEN** the application copy states that the published examination schedule is awaited and contains no tentative room/date/time
- **AND** no schedule-complete NOA is available

#### Scenario: Pending application is given an internal allocation
- **WHEN** an unaccepted applicant has scheduling-related internal data
- **THEN** that data cannot grant a valid permit or bypass the accepted-applicant scheduling gate

#### Scenario: Accepted applicant receives a published schedule
- **WHEN** the accepted applicant has a current active own assignment and its exact schedule is applicant-visible and published
- **THEN** the same combined official form can include its campus, building/room, date and actual time without additional business-state mutations

### Requirement: Exact published times cannot be misrepresented by AM or PM labels

The system SHALL use the actual published interval in Asia/Manila. It SHALL mark the printed 8:00–11:00 AM or 1:00–4:00 PM checkbox only for a matching interval. A nonmatching interval SHALL require an approved exact-time supplement that does not contradict a standard tick or alter the official layout. Unapproved layout treatment SHALL hold that permit variant rather than guess or add another page.

#### Scenario: Nonstandard morning exam interval
- **WHEN** the assigned published examination is 9:00 AM–12:00 PM
- **THEN** the 8:00–11:00 AM box is not marked solely because the start is in the morning
- **AND** the output uses the approved exact-time treatment or reports the unresolved layout gate

#### Scenario: Standard published afternoon exam
- **WHEN** the exact published interval is 1:00–4:00 PM
- **THEN** only the matching afternoon checkbox is marked and any derived reporting-time guidance remains consistent with the institution's recorded rule

### Requirement: Current permits are version-bound private artifacts

The system SHALL resolve fresh own-attempt or authorized staff institution/cycle scope, bind output to the exact applicant/template/receipt/assignment/publication/photo revision context and recheck current eligibility at delivery. It SHALL preserve completed historical artifacts immutably while preventing superseded work from being delivered as a current permit. Authorized repeated generation of an unchanged context SHALL reuse the existing artifact/receipt mechanism without duplicate domain effects.

#### Scenario: Assignment changes while conversion is queued
- **WHEN** a render begins with assignment A and the authoritative assignment changes to B before delivery
- **THEN** the queued artifact for A is not offered as the current permit and the request can recover using the current context
- **AND** a previously issued A artifact is historical, not silently rewritten

#### Scenario: Applicant attempts foreign download
- **WHEN** an applicant changes an attempt reference, artifact identifier or photo revision to another applicant's
- **THEN** access is denied without revealing foreign bytes, draft data or one-time credentials

#### Scenario: Published schedule is cancelled or withdrawn
- **WHEN** the current publication or assignment becomes invalid
- **THEN** no new current NOA is issued from that schedule and the portal explains the current state without claiming old physical paper was remotely revoked

### Requirement: Printing remains optional and does not certify staff actions

The system SHALL preserve paper-first, online-with-handwritten-paper and online-with-optional-print paths within the same applicant record. Portal guidance SHALL explain how to copy the existing reference and later published schedule to an already-held paper form. It SHALL NOT require a reprint, invent free campus printing or replace applicant/testing signatures with synthetic marks. Received by, Received Date and Testing Personnel SHALL retain physical handwriting lines without scalar prefill tags. Permit validity SHALL remain a code-owned lifecycle presentation, not a staff-entered receipt or approval fact.

#### Scenario: Applicant already has a handwritten form
- **WHEN** the schedule is published after the applicant submitted Form 1a and retained Form 1b
- **THEN** the portal provides the current details for handwriting without making a new print a scheduling or examination prerequisite

#### Scenario: Staff requests an official form
- **WHEN** a staff member renders an application
- **THEN** Received by/Date and Testing Personnel remain handwriting areas without requester/date substitution or document bindings
- **AND** the lower permit still truthfully indicates pending invalidity or the current published schedule under existing authority

### Requirement: Existing document-template workflow remains the rendering authority

The official form SHALL be registered as a distinct student-grain surface using existing scoped catalog, Word analysis, actual PDF preview, explicit activation, private artifact and queue conventions. It SHALL preserve the applicant QR-pass surface and result-release/clearance semantics. Unsupported DOCX rendering on an existing HTML QR-pass endpoint SHALL NOT be treated as an implemented official-form path.

#### Scenario: Staff preview an inactive derived Word template
- **WHEN** authorized staff upload and preview the official-form derivative
- **THEN** the actual production converter supplies the PDF and missing/unknown bindings or source changes invalidate readiness
- **AND** saving or previewing does not activate the template or mark results printed

#### Scenario: Converter fails
- **WHEN** the real Word-to-PDF conversion fails or exceeds its bounded deadline
- **THEN** the request reports a truthful recoverable error, does not offer a substitute text-only document as a faithful preview and leaves application/scheduling state unchanged


### Requirement: Published intervals are independent of conduct deadlines

The ICAT renderer, eligibility predicate and applicant Schedule scheduled fields SHALL use the same publication-bound interval resolver. Actual start, expected conduct end and actual close SHALL remain separate. Publication SHALL capture the exact start/end and session/cycle/institution/publication/revision identity atomically in the independent nullable `exam_sessions.published_schedule_snapshot` JSON column without changing the existing notification-policy snapshot, notification choices or decoder. The exact additive nullable-column migration SHALL precede candidate activation, with no historical backfill; the column SHALL remain on source-only rollback so incumbent policy decoding is unchanged. Unpublish/republish SHALL invalidate previous identities; authorized unstarted scheduled-end extension SHALL revise an existing authoritative entry, while started-session end changes SHALL remain conduct-only. Current-output fingerprints SHALL include the resolved interval identity without rewriting historical pins.

#### Scenario: Early conduct does not shorten a published permit
- **GIVEN** an actual published 08:00–11:00 appointment
- **WHEN** authorized conduct starts at 07:00 with an expected end of 10:00
- **THEN** the permit and scheduled Schedule props still say 08:00–11:00 and actual conduct remains separately labeled

#### Scenario: Legacy published interval cannot be recovered
- **GIVEN** a started/completed published legacy session with no authoritative published interval entry
- **WHEN** an applicant or staff requests its form or the applicant views Schedule
- **THEN** no end is inferred from duration/current conduct; the current applicant permit is unavailable and Schedule directs confirmation with Guidance
- **AND** combined/staff copies remain printable with blank schedule facts and a not-valid/confirm-published-times statement, not a misleading awaiting-publication claim
- **AND** unstarted published legacy rows may use their current ordered interval without writing a snapshot; malformed or foreign/revision-mismatched entries fail closed


#### Scenario: New conduct preserves still-known legacy published times
- **GIVEN** an unstarted published legacy session whose current ordered interval is authoritative and whose schedule metadata is absent
- **WHEN** the ordinary authorized Start operation is about to replace its end with a conduct deadline
- **THEN** the existing locked transaction captures those known current times first with explicit pre-conduct capture time/version and the existing publication/scope binding
- **AND** an unknown original publication version remains unknown; no notification-policy choices are manufactured
- **AND** the permit retains those captured published times through conduct/reversal; existing authoritative, unavailable or malformed metadata is never overwritten by this transition
- **AND** already-started legacy history with lost interval provenance is not reconstructed
