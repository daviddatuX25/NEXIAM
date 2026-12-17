## ADDED Requirements

### Requirement: Native typed facts with channel parity

The system SHALL implement official-form facts as native typed fields, preserving existing form layout and correction/amendment boundaries. Public submission, staff entry, authorized correction, resubmission, accepted amendments, staged imports, own display and form rendering SHALL share validation and semantics. Historical values SHALL remain null unless genuinely supplied. New public, staff and admission-import entry SHALL require citizenship, birthplace, applicable school/provider facts and exactly two distinct active admission-offered in-scope program preferences. SHS Strand or transferee Previous Course is required for non-ALS tracks; ALS SHALL NOT require an invented SHS Strand. Acceptance retains current academic/state authority without a retrospective school-completeness gate. No custom readiness subsystem or express-intake flow is introduced.

#### Scenario: Same applicant details arrive through different channels
- **WHEN** equivalent valid official-form values are submitted through public, staff or staged-import entry
- **THEN** the persisted facts and later authorized display/form output agree under the same validators
- **AND** a channel cannot bypass current acceptance, consent or amendment authority

#### Scenario: Existing applicant lacks newly introduced fields
- **WHEN** an old record has no LRN, birthplace, school address or month-year facts
- **THEN** they remain unknown and print blank with appropriate completion guidance rather than invented defaults

### Requirement: LRN and personal data preserve their actual meaning

LRN SHALL be a nullable 12-digit string preserving leading zeros; digit-format validation SHALL NOT be presented as official external verification. New-entry place of birth and citizenship SHALL be required, with birthplace distinct from current/permanent address and citizenship reviewed rather than historically backfilled. Historical storage remains nullable. Religion and sensitive group specification SHALL remain optional and governed by actual collection policy.

#### Scenario: Leading-zero LRN is supplied
- **WHEN** the applicant supplies the valid-format string 012345678901
- **THEN** the same twelve digits appear in stored/authorized returned data and the official form without numeric conversion

#### Scenario: Applicant leaves optional sensitive details unanswered
- **WHEN** optional religion or group specification is omitted
- **THEN** the application does not invent an answer or make omission a new eligibility or printing prerequisite

### Requirement: Primary campus is derived Tagudin scope

The system SHALL derive the processing campus from the current Tagudin institution authority, show it as informational rather than an editable primary-campus selector and accept program preferences only from the active admission-offered catalog in that scope. It SHALL reject requests claiming contradictory processing-campus authority. A second-campus preference MAY be recorded as nullable verified-code metadata excluding the primary campus; it SHALL NOT alter authorization, programs, quotas, scheduling or submit to another campus.

#### Scenario: Applicant records an alternate campus
- **WHEN** a Tagudin applicant selects Sta. Maria as their optional second-campus preference
- **THEN** Tagudin remains the processing campus, only its programs remain selectable, and the printed campus section marks Tagudin as 1 and Sta. Maria as 2
- **AND** no Sta. Maria application, schedule or transfer is created

#### Scenario: Forged primary campus or foreign program
- **WHEN** a request changes the primary campus to Main Campus or supplies a program outside Tagudin's allowed catalog
- **THEN** the server rejects the contradictory or out-of-scope request rather than trusting the disabled control or routing it to another campus

#### Scenario: Campus list is displayed
- **WHEN** alternate campuses are listed from the official form
- **THEN** Main Campus and Candon remain distinct choices and no invented merged label is used

### Requirement: Full school names and school-specific dates

The system SHALL display helper text requiring the full official school name without abbreviation and SHALL bind full text to the official application form. Suggestions SHALL remain explicit search/selection aids, not automatic text rewriting or an eligibility allowlist. School address and completion/attendance month-year SHALL be distinct facts from applicant address and full-day dates. Track mapping is explicit: current SHS students/graduates use the upper school section; transferees use the lower prior-school section; ALS provider facts remain distinct and do not populate SHS-only paper fields.

#### Scenario: Applicant selects a full school name
- **WHEN** the applicant selects Tagudin National High School
- **THEN** that full value is printed, not TNHS or a result-sheet short-output alias

#### Scenario: Existing freeform school name is abbreviated
- **WHEN** an existing record contains TNHS without a verified full name
- **THEN** the system provides correction guidance rather than guessing an expansion or silently replacing the saved text

#### Scenario: Completion date has month and year only
- **WHEN** the applicant supplies May 2026 as school completion
- **THEN** the form displays that month-year without inventing a day or substituting the applicant's birth/current address information

### Requirement: Cultural Minority declaration and optional self-description

The public, Registrar and applicant-correction intake screens SHALL label the declaration **Member of Cultural Minority**, matching official ICAT Form 1a. For compatibility, the existing `indigenous_peoples_status` response enum/column SHALL hold its yes/no/prefer-not-to-disclose answer; no historical answer SHALL be rewritten or used to invent a group name. When the answer is Yes, an optional `cultural_minority_group` free-text value MAY be supplied. The managed `cultural_groups` list SHALL provide suggestions only, never an eligibility whitelist. Custom spellings and communities remain valid.

The official Form 1a SHALL mark Yes or No only for those explicit answers, and SHALL print a group only for Yes. Prefer-not-to-disclose and null leave both boxes and the specify line blank. Changing a saved answer away from Yes clears the group through every mutation channel; unrelated partial edits preserve it.

#### Scenario: Applicant specifies a suggested or custom group
- **WHEN** the answer is Yes and the applicant selects a suggestion or enters a custom community name
- **THEN** the optional text is stored on that admission attempt and appears on Form 1a without changing admission eligibility

#### Scenario: Answer is No, withheld, or historically unknown
- **WHEN** the effective declaration is No, prefer-not-to-disclose, or null
- **THEN** the group is null and Form 1a does not print a group or falsely mark a withheld/unknown answer as No

#### Scenario: Historical declaration has no group
- **WHEN** a historical attempt has a declaration but no `cultural_minority_group`
- **THEN** its existing declaration is preserved and the group stays blank; no group is inferred or backfilled

#### Scenario: Guidance reviews an applicant-bearing import
- **WHEN** Guidance has import-review authority but lacks scoped Registrar intake authority
- **THEN** the review payload omits all fixed declarations and `cultural_minority_group`, even though those columns are accepted for import

### Requirement: Printed facts remain truthful and independently attributable

The system SHALL derive age from validated birthdate at the recorded application date in Asia/Manila and preserve applicant identity spelling and suffix. Repeated email boxes SHALL use the same saved contact fact. Missing receipt/signature data SHALL remain blank. Existing third program preferences SHALL remain read-only historical facts, excluded from active input, writes and quota-demand totals.

#### Scenario: Applicant reprints after a birthday
- **WHEN** an application copy is regenerated after the applicant's birthday
- **THEN** application-date age remains the same rather than drifting with print time

#### Scenario: Historical applicant has three program preferences
- **WHEN** the official two-choice form is generated
- **THEN** only choices 1 and 2 appear, the historical third value remains unchanged, and no correction/import can write a new third choice

### Requirement: Numbering remains coherent with actual lookup

The system SHALL preserve its existing canonical application reference and lookup identity. The official derivative SHALL display the founder-approved `ICAT-TC2026-XXXXX` number using the existing application sequence, without allocating another sequence or printing the specimen's conflicting `MC2025` prefix. Both parts SHALL show the same number. The original source remains immutable.

#### Scenario: Official form is generated
- **WHEN** an application with an existing sequence is rendered
- **THEN** both parts use that sequence in the approved official number and the canonical reference, login and QR lookup remain unchanged

### Requirement: Applicable new-entry facts are mandatory without rewriting history

New public, staff and import admissions SHALL require citizenship and birthplace plus the applicable full school/provider name, school/provider address and month/year facts. All eleven new SHS/transferee/ALS education fields SHALL remain nullable in storage, with no historical backfill. Email and religion SHALL remain optional; existing sensitive declaration and prefer-not-to-disclose meanings remain unchanged. All tracks SHALL require two distinct current offered program choices.

#### Scenario: Current SHS student or graduate submits
- **WHEN** a new first-year applicant supplies currently_enrolled or graduated SHS completion status
- **THEN** full school name, school-specific address and expected or actual completion month/year respectively are required
- **AND** both branches populate only the upper SHS school/address/completion fields without inventing a day

#### Scenario: Transferee submits
- **WHEN** a transferee supplies prior school and Previous Course
- **THEN** full prior-school name/address and last-attended month/year are required and populate the lower section

#### Scenario: ALS applicant submits
- **WHEN** an ALS passer supplies provider/learning-center name, address and completion month/year
- **THEN** those native ALS facts are required but an SHS Strand is not required or invented
- **AND** SHS-only paper school fields remain blank rather than relabeling an ALS provider as a high school

#### Scenario: Unrelated historical correction
- **WHEN** a historical attempt has unknown new school facts and only unrelated details change
- **THEN** saved unknowns remain unknown and no retrospective school-completion gate blocks the correction
- **AND** actual education changes validate the complete effective applicable section without silently deleting inactive-section history

### Requirement: School address suggestions carry explicit data only

School suggestions MAY prefill an address only when the selected managed record explicitly contains one. Full name/address SHALL remain editable; manual and unlisted entries SHALL remain valid. Existing name-only seed records SHALL NOT acquire inferred addresses from town names, aliases or identifiers.

#### Scenario: Selected school has no stored address
- **WHEN** a name-only suggestion is selected
- **THEN** no address is guessed and manual school-address entry remains available

#### Scenario: Selected school has an explicit stored address
- **WHEN** a user deliberately selects that school
- **THEN** its stored address may prefill the applicable field and the user can correct either value before submitting

### Requirement: Filled public education fields survive the request boundary

Public request validation SHALL include the shared applicable education rules before constructing the typed intake data. Filled SHS status/address/month/year, prior-school address/attendance, and ALS provider/address/completion SHALL survive `validated()` and reach the ordinary submission Action unchanged except for validated numeric conversion. Required facts SHALL NOT be made optional as a workaround, and historical records SHALL NOT be rewritten.

#### Scenario: SHS applicant has already filled all four reported fields
- **GIVEN** a new applicant supplies graduated or currently_enrolled status, school address and completion month/year
- **WHEN** the public HTTP form is submitted with otherwise valid facts and current consent
- **THEN** the request and Action accept those supplied facts and persist them on the new attempt
- **AND** no false missing-status/address/month/year error is returned

#### Scenario: An applicable education fact is genuinely absent
- **WHEN** an applicant omits an applicable required fact or supplies an invalid month/year/status
- **THEN** the request rejects it before application creation, preserving the remaining entered values for correction

### Requirement: Public previous-course choices are list-first

When maintained intake catalogs are disabled, public transferees SHALL choose Previous Course from the existing published CHED-backed course suggestions. Only the explicit Other / not listed option SHALL reveal a custom course input. This does not expand the reference catalogue, create a maintained identity, infer fit, restrict historical/staff/import values, or replace the catalog-enabled identity/revision contract.

#### Scenario: Applicant selects a listed course or Other
- **WHEN** a transferee selects a listed course
- **THEN** its exact published label becomes the supplied Previous Course without an editable custom input
- **WHEN** the transferee instead selects Other / not listed
- **THEN** an actual course name is required and preserved as text

#### Scenario: A draft contains an unlisted course
- **WHEN** that draft is restored
- **THEN** its text remains visible and preserved until the applicant explicitly chooses Other to keep it or a listed course to replace it

### Requirement: School address uses optional detailed PSGC entry

Public SHS, prior-school and ALS-provider address controls SHALL reuse the Philippine address provider and region/province/city/barangay plus house/street interaction. The applicable school address remains required; barangay and house/street details remain optional. Existing scalar addresses, explicit suggestion-prefilled addresses and manual unlisted addresses SHALL remain editable without guessing or clearing on mount. Structured upstream changes SHALL clear stale downstream locality rather than combining unrelated locations. No address-schema migration or historical conversion is introduced.

#### Scenario: Applicant knows the school city but not its street or barangay
- **WHEN** the applicant selects its province and city and leaves barangay and house/street blank
- **THEN** the composed school address remains valid and those optional details do not block submission

#### Scenario: A suggested or restored school address already exists
- **WHEN** the school-address control mounts with that supplied text
- **THEN** it remains visible and editable unchanged until an explicit manual edit or picker change
