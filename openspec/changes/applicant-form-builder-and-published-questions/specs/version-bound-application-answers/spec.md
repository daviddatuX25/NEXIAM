> **SUPERSEDED — historical, unimplemented delta; do not apply or promote.** Current scope is `fixed-applicant-status-declarations`, not version-bound form answers.

## ADDED Requirements

### Requirement: Preserve public application appearance

The system SHALL retain current public application structure, styling, core-field order, specialized controls, draft recovery, errors, consent and submission behavior. Supported institution-defined questions SHALL render natively at approved insertion points within existing sections, defaulting declarations before consent, without a vendor public viewer, isolated supplemental form or added wizard.

#### Scenario: No supplemental publication
- **WHEN** a cycle has no published supplemental questions
- **THEN** no empty declarations section appears and existing intake remains available subject to its unchanged gates.

#### Scenario: Additional choice question
- **WHEN** an applicant opens a form with a published single-choice declaration
- **THEN** it uses current NEXIAM styling and accessible responsive controls rather than vendor theme/CSS defaults.

### Requirement: Authoritative typed conditional answer validation

The system SHALL validate allowed IDs, values, types, lengths, ranges, choices and visibility on the server under the exact bound publication. It SHALL distinguish absence, No and Prefer not to disclose; enforce visible required questions; exclude currently hidden values from newly accepted effective answers; and retain historical receipts.

#### Scenario: Browser bypass
- **WHEN** a direct submission sends an unknown choice, wrong type or omits a visible required question
- **THEN** the server returns field errors without persisting an application or partial answer receipt.

#### Scenario: Follow-up hidden
- **WHEN** an upstream answer hides a previously filled follow-up before submission
- **THEN** the hidden value is not accepted as an effective answer and the hidden question is not required.

### Requirement: Publication and answer provenance

The system SHALL bind definitions, answers and corrections to their institution/cycle, admission attempt, immutable publication and stable field/choice IDs. It SHALL NOT backfill unknown historical answers or reinterpret prior attempts under current questions.

#### Scenario: Publication changes while applying
- **WHEN** a new submission refers to a publication superseded after the applicant loaded the page
- **THEN** the server returns a recoverable conflict before any application/credential write and the applicant can review the new form without silent loss or auto-submission of retained answers.

#### Scenario: Historical correction
- **WHEN** an authorized correction is made to an existing submitted attempt
- **THEN** its pinned definition and existing lifecycle authority apply, previous values remain in correction history, and today's newly required questions are not imposed retroactively.

### Requirement: Intake channel parity and scoped presentation

The system SHALL apply one published definition/validation module to public intake, staff walk-in, staff correction/amendment, applicant correction, own-application display and imports. General lookup/export/report/AI permissions SHALL NOT imply access to sensitive supplemental answers.

#### Scenario: Applicant views My Application
- **WHEN** an authenticated applicant opens their own application
- **THEN** authorized recorded answers are shown with their historical definitions and only existing lifecycle-authorized correction actions are offered.

#### Scenario: Unapproved staff visibility
- **WHEN** an actor with generic applicant access but no approved sensitive-answer scope requests declarations
- **THEN** sensitive answers are omitted/denied server-side, including auxiliary exports and provider projections.

### Requirement: Version-bound import parity

The system SHALL expose stable question/choice keys and value formats in existing import contracts/templates, validate rows with the same rules as web intake, and pin staged analysis/confirmation to a publication checksum. Existing per-row transaction, idempotency and interoffice-consent rules SHALL remain intact.

#### Scenario: Multi-choice import
- **WHEN** an import uses the documented JSON-array cell format of accepted stable choice IDs
- **THEN** each row receives the same effective answer result as an equivalent web submission and invalid arrays/options produce actionable row errors.

#### Scenario: Publication changed after staging
- **WHEN** publication changes between import analysis and confirmation
- **THEN** affected confirmation requires explicit reanalysis before writes rather than silently applying new requirements or inventing answers.

### Requirement: Sensitive-question activation gate

The system SHALL require approved question subject, disclosure wording, collection purpose, visibility and applicable published-policy coverage before real status questions are activated. Named IP/PWD/Solo Parent/4Ps examples SHALL NOT themselves establish institution-approved definitions or automatic eligibility/document obligations.

#### Scenario: Unreviewed default declaration
- **WHEN** demo questions have not received the necessary institutional decisions
- **THEN** they remain synthetic/private draft examples and are not automatically published for real applicants.

### Requirement: Shared source semantics across intake channels

The system SHALL resolve managed options and normalization through one source contract across public intake, staff entry/corrections and imports. New-student SHS strand SHALL be a canonical constrained choice; school and transferee previous-course entry SHALL allow unlisted text under their suggestion policies. Source selection, canonical meaning and presentation SHALL remain distinct.

#### Scenario: SHS alias through import
- **WHEN** an accepted exact unambiguous SHS alias is supplied through an intake channel
- **THEN** the shared resolver produces the same canonical strand identity/code and provenance as selecting its native control.

#### Scenario: School absent from the source
- **WHEN** an applicant or authorized staff enters an unlisted school name
- **THEN** the text remains valid without fabricated school identity or automatic eligibility inference.

#### Scenario: Transferee history
- **WHEN** a transferee enters a previous course
- **THEN** SHS-only membership rules are not applied to that different semantic branch.

### Requirement: Explicit sheet formats and preserved document contracts

The system SHALL resolve eligible sheet fields through registered canonical field bindings and explicit supported formats, using the same formatter for preview and actual output. It SHALL retain existing template contracts and historical issued artifacts; an abbreviation/display change SHALL NOT mutate stored academic meaning.

#### Scenario: Strand code requested by a sheet
- **WHEN** an editable sheet field is explicitly bound to the strand code/short format
- **THEN** preview and newly generated output show the same canonical short/code value instead of an independently selected long label.

#### Scenario: School abbreviation unavailable
- **WHEN** an eligible school field lacks an approved abbreviation
- **THEN** output preserves full text unless the template explicitly requests a clearly derived format, without treating generated initials as official metadata.

#### Scenario: Full-label template or issued document
- **WHEN** source labels or formatting profiles change
- **THEN** existing full-label template meaning and issued document evidence are not silently rewritten by a global abbreviation replacement.

### Requirement: Preserve admission-support meaning and historical source facts

The system SHALL supply existing admission-support consumers with explicit canonical academic/type/program values without changing recommendation formulas. New question definitions SHALL NOT automatically become sheet tokens, export fields or decision inputs. Accepted source/value/format provenance SHALL remain recoverable under pinned publications.

#### Scenario: Similar label on a new question
- **WHEN** staff create an institution-defined question named Strand
- **THEN** it cannot replace or feed the system academic mapping merely by label matching.

#### Scenario: Source entry retired after submission
- **WHEN** an accepted source entry is later retired or renamed
- **THEN** historical answers remain readable/correctable under their pinned definitions and issued output remains intact.

