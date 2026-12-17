## ADDED Requirements

### Requirement: Structured Staff Identity on New Personnel Records
New staff-account creation SHALL collect a required first name and last name as separate fields. Middle name, suffix, and professional credentials SHALL be independently stored and optional. The created staff account SHALL retain a composed full-name projection for existing user-facing consumers; credentials SHALL NOT be folded into that projection.

#### Scenario: Create staff with required name parts only
- **WHEN** an authorized personnel actor creates a staff account with first and last names and omits middle name, suffix, and credentials
- **THEN** the staff profile stores the two required name parts, `users.name` contains the composed full name, and the account is created without credential text

#### Scenario: Reject missing required name parts
- **WHEN** an authorized personnel actor creates a staff account without either first or last name
- **THEN** field validation rejects the request and no user, staff profile, role grant, signatory assignment, or success audit event is committed

#### Scenario: Keep credentials optional and separate
- **WHEN** staff credentials are blank or omitted
- **THEN** account creation and personnel edits remain valid and the full-name projection contains no credentials or dangling punctuation

#### Scenario: Restrict credential changes for other staff to HR
- **WHEN** an office-level personnel actor submits credentials while creating or editing another staff member
- **THEN** validation rejects the credential field and does not change that staff profile

### Requirement: Safe Structured Updates and Legacy Name Preservation
Updating a structured staff name SHALL require both first and last names; middle name, suffix, and credentials SHALL remain optional. A staff member MAY edit or clear their own credentials through My Profile; HR MAY edit credentials in Personnel. A credentials-only self update SHALL NOT require or modify name parts. A legacy free-text name SHALL remain byte-for-byte unchanged when its owner changes only credentials or submits no name-part change. The system SHALL NOT parse, reorder, or backfill existing free-text names automatically. Applicant identity/account names SHALL remain unchanged.

#### Scenario: Edit a legacy unstructured staff account without changing its name
- **WHEN** an authorized actor edits a legacy staff account and submits no structured name parts
- **THEN** the original `users.name` is preserved byte-for-byte and no guessed name parts are stored

#### Scenario: Structure an existing staff name
- **WHEN** an authorized actor supplies both first and last names for a legacy staff account
- **THEN** those parts and optional values are stored and `users.name` is updated to the composed full name in the canonical first-middle-last-suffix order

#### Scenario: Reject a partial structured update
- **WHEN** a request submits a first name without a last name, or a last name without a first name
- **THEN** validation rejects the name change without partially updating the profile or `users.name`

#### Scenario: Edit own credentials without changing name parts
- **WHEN** a staff member changes or clears professional credentials on My Profile without submitting name changes
- **THEN** only `staff_profiles.credentials` changes; the staff member’s name parts and `users.name` remain unchanged

#### Scenario: Keep legacy free-text name during credential-only update
- **WHEN** a staff member without structured name parts updates their credentials
- **THEN** the credentials are stored separately and the existing free-text `users.name` remains byte-for-byte unchanged


### Requirement: Staff Greeting Uses a Short Name
The staff-home greeting SHALL use the staff profile’s structured first name. When a legacy staff account has no structured first name, the greeting SHALL use the neutral fallback “Colleague”; it SHALL NOT substitute the full `users.name` value. Personnel directory and account-detail displays SHALL continue to show the composed full name for structured records and the preserved legacy `users.name` for unstructured records.

#### Scenario: Greet a structured staff account
- **WHEN** a staff member with a stored first name opens Staff Home
- **THEN** the greeting uses that first name and does not include the member’s full name or credentials

#### Scenario: Greet an unstructured legacy staff account
- **WHEN** a staff member whose profile has no first name opens Staff Home
- **THEN** the greeting uses “Colleague” rather than the full legacy name

#### Scenario: Preserve directory display
- **WHEN** personnel are displayed in directory or account-detail surfaces
- **THEN** structured names display as composed full names, legacy names remain unchanged, and credentials remain separately available for signatory output
