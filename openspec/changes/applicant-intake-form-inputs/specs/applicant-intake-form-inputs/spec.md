## ADDED Requirements

### Requirement: Consistent applicant birthdate format

Public applicant birthdate fields on `/apply`, application confirmation sign-in, and `/applicant/login` MUST show and accept `MM-DD-YYYY`. A valid entered date MUST be converted to the existing `YYYY-MM-DD` request value before submission. Existing server-side validation, identity matching, and access-key rules MUST remain authoritative and unchanged.

#### Scenario: Applicant enters a valid birthdate

- **WHEN** an applicant enters `09-25-2003` on a public birthdate field and submits
- **THEN** the request contains `2003-09-25`
- **AND** the field continues to display `MM-DD-YYYY` as its format cue

#### Scenario: Applicant types a birthdate with the mobile numeric keyboard

- **WHEN** an applicant enters the eight digits `09252003`
- **THEN** the field formats the visible value as `09-25-2003`
- **AND** submission sends `2003-09-25`

#### Scenario: Applicant enters an invalid calendar date

- **WHEN** an applicant enters a malformed or impossible date such as `02-29-2001`
- **THEN** submission is stopped with an error associated with the birthdate field
- **AND** the invalid value is not converted into a different date

#### Scenario: Existing server date constraints still apply

- **WHEN** an applicant enters a syntactically valid future birthdate
- **THEN** the existing server-side `before:today` validation rejects it
- **AND** the public field preserves the entered value for correction

### Requirement: PSGC-only address selection on public application

The public `/apply` page MUST use the Philippine Standard Geographic Code (PSGC) cascading address selector without offering a switch to unrestricted manual address entry. Existing PSGC location hierarchy, street/address detail, postal-code behavior, and submission contract MUST remain intact. Staff address-correction surfaces MUST retain their current manual-entry behavior.

#### Scenario: Applicant enters an address

- **WHEN** a guest completes the address section on `/apply`
- **THEN** geographic region, province, city/municipality, and barangay are selected through the PSGC selector
- **AND** no manual-mode toggle or freeform geographic-address mode is offered

#### Scenario: PSGC reference data cannot load

- **WHEN** the local PSGC provider fails to load its geographic data
- **THEN** the public form explains that the PSGC selector is temporarily unavailable
- **AND** it does not silently enable manual address mode or make the optional address a submission blocker

#### Scenario: Staff corrects an applicant address

- **WHEN** staff opens the existing admission address-correction surface
- **THEN** its current manual-entry option remains available
- **AND** the PSGC address behavior remains available as before

### Requirement: Searchable academic-background suggestions with freeform values

The public application MUST provide searchable suggestions for last school attended and for the applicant-type-specific academic-history value (SHS track/strand/specialization or SSHS cluster for new applicants; prior course/program for transferees). Suggestions MUST be sourced from a documented, versioned local reference set and MUST NOT be presented as a complete or eligibility-controlling authority. Applicants MUST be able to submit an unlisted freeform value; existing request normalization of surrounding whitespace remains unchanged, and catalog matching MUST NOT replace or rewrite the applicant's text. The form MUST NOT depend on a runtime external lookup API.

#### Scenario: Applicant searches and selects a suggestion

- **WHEN** an applicant types a query and selects a matching school or academic-history suggestion by keyboard or pointer
- **THEN** the selected display name populates the existing freeform form field
- **AND** the existing submission contract continues to store the displayed value as text

#### Scenario: Applicant enters a value absent from the suggestions

- **WHEN** an applicant enters a school or academic-history value that is not in the local reference set
- **THEN** the entered school or academic-history value remains usable and can be submitted, subject only to existing request normalization of surrounding whitespace
- **AND** no selection from the suggestion list is required

#### Scenario: Applicant uses a current or legacy SHS curriculum label

- **WHEN** a new applicant searches for an SHS history value
- **THEN** suggestions distinguish current Strengthened SHS tracks/elective clusters from legacy strands and TVL specializations
- **AND** the form does not claim that current SSHS has legacy strands or require a catalog selection

#### Scenario: Reference data is unavailable or has no matches

- **WHEN** local suggestion data is empty or the query matches no entry
- **THEN** the applicant can still enter and submit a freeform value
- **AND** the form does not wait for or call a remote API

#### Scenario: Applicant navigates suggestions accessibly

- **WHEN** an applicant uses the keyboard or assistive technology to navigate the suggestions
- **THEN** focus, expanded state, active option, result list, and freeform value are communicated and operable without a pointer

#### Scenario: Dismissing suggestions preserves freeform text

- **WHEN** an applicant types a unique alias, dismisses the suggestion list with Escape, and tabs away
- **THEN** the typed text remains unchanged
- **AND** no dismissed suggestion is selected implicitly

#### Scenario: Active keyboard suggestion remains visible

- **WHEN** an applicant moves the active option with ArrowUp or ArrowDown
- **THEN** the active suggestion scrolls into view in the bounded result list

#### Scenario: Applicant completes a match with Tab

- **WHEN** one suggestion uniquely matches the applicant's query, or the applicant highlights a suggestion with arrow keys, and then presses Tab
- **THEN** the active suggestion populates the field while focus continues to the next control
- **AND** Tab without a unique match or active suggestion leaves the typed freeform value unchanged
