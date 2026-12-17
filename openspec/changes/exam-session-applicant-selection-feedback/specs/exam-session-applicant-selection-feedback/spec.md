## ADDED Requirements

### Requirement: Manual applicant selection SHALL expose its current selection and a direct reset

On a nonterminal Exam Session detail page, when one or more applicants are selected for manual assignment or reassignment, the page SHALL show the selected count and a Clear selection action. Clearing selection SHALL remove every selected ID in that selection group, including selections made on earlier pages or before changing the search filter, and SHALL NOT issue a server request or mutate assignments.

#### Scenario: Clear available-applicant selection
- **GIVEN** a draft or otherwise assignable session with accepted, unassigned applicants
- **WHEN** staff select one or more available applicants and activate Clear selection
- **THEN** the selected count and selected-row checkboxes return to zero/unchecked, and Assign selected remains disabled
- **AND** no assignment request is issued

#### Scenario: Clear assigned-applicant selection
- **GIVEN** a nonterminal session with one or more active assignments selected for reassignment
- **WHEN** staff activate Clear selection
- **THEN** all assigned-row selections are cleared and Reassign selected remains disabled
- **AND** no reassignment request is issued

### Requirement: Select All SHALL keep its existing page-scoped behavior

Select All SHALL select or clear only rows on the currently displayed page. The accessible label SHALL state this scope. Selection on other pages SHALL remain intact when staff navigate pages or change the search filter until explicitly cleared or submitted.

#### Scenario: Select all current page
- **GIVEN** an available-applicant list with multiple pages
- **WHEN** staff activate Select All on one page
- **THEN** only applicants displayed on that page are selected; the action SHALL NOT imply selection of every server-eligible applicant
