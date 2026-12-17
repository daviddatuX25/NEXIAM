## ADDED Requirements

### Requirement: Explicit Institution-Scoped Signatory Assignment
Each result-sheet signatory position SHALL be explicitly assigned to at most one active staff account in the same institution. A staff account MAY hold more than one signatory position. Assignment SHALL be managed only by an actor with current `hr.staff.manage` authority; assignment changes SHALL serialize with staff edits and be audited atomically. Position ownership SHALL NOT be inferred from role helpers, capabilities, department labels, applicant decisions, or unverified configuration names.

#### Scenario: Assign a signatory position
- **WHEN** an HR-authorized actor assigns a signatory position to an active same-institution staff account
- **THEN** that account becomes the sole owner of the position and the owner/position change is included in the staff mutation audit

#### Scenario: Replace an existing position owner
- **WHEN** an HR-authorized actor explicitly assigns a position currently owned by another staff account
- **THEN** ownership transfers to the selected account in one transaction and the prior owner no longer resolves for that position

#### Scenario: Reject unauthorized, inactive, or foreign assignment
- **WHEN** a non-HR actor attempts to change signatory ownership, or HR selects an inactive or different-institution account
- **THEN** the request is denied or validation fails without changing assignments or writing a success audit event

#### Scenario: Reject an active but unstructured legacy profile
- **WHEN** HR attempts to assign a signatory position to an active staff profile without structured first and last names
- **THEN** validation rejects the assignment and leaves the current owner unchanged

#### Scenario: Reject stale assignment edits
- **WHEN** the institution’s signatory ownership changed after the personnel edit was opened
- **THEN** the server reports a conflict and preserves the current assignments rather than applying the stale form

### Requirement: Signatory Tags Resolve to Their Assigned Person
Role-specific `*_name`, `*_credentials`, and `*_full_name_and_credentials` tags SHALL resolve from the active staff account explicitly assigned to that institutional position. Existing `*_title` tags SHALL retain their position-title meaning. If a position has no active assignment, its name, credentials, and composite values SHALL render empty; unverified static name/credential strings SHALL NOT be used as fallback. Credentials SHALL remain optional and composite values SHALL omit the separator when credentials are blank.

#### Scenario: Render a signatory with optional credentials
- **WHEN** a result sheet renders for a position assigned to a structured staff profile with credentials
- **THEN** the position’s name, credentials, and composite tags resolve from that same staff profile, with the composite formatted as `full name, credentials`

#### Scenario: Render a signatory without credentials
- **WHEN** the assigned staff profile has no credentials
- **THEN** the composite tag renders only the full name without a comma or trailing whitespace

#### Scenario: Render an unassigned or inactive position
- **WHEN** a role-specific signatory position is unassigned or its assigned staff profile is inactive
- **THEN** name, credentials, and composite tags render empty and no stale configured person name is substituted

#### Scenario: Keep an unstructured legacy assignment from leaking a full name
- **WHEN** a legacy assignment points at an active staff profile without structured first and last names
- **THEN** the signatory name, credentials, and composite tags render empty rather than falling back to `users.name`

### Requirement: Distinct Applicant and Signatory Full-Name Tags
`{{full_name}}` SHALL continue to resolve to the applicant’s full name. The new `{{full_name_and_credentials}}` macro SHALL resolve to the institution’s explicitly assigned Guidance Counselor signatory; role-specific composites SHALL be available for every supported signatory position. The picker, analyzer, builder allowed bindings, preview sample context, HTML rendering, and DOCX rendering SHALL agree on each advertised tag and its source. Signatory credentials SHALL NOT become required template fields.

#### Scenario: Preserve applicant full name
- **WHEN** a template uses `{{full_name}}`
- **THEN** it renders the applicant name exactly as `{{applicant_name}}` does, not a staff or signatory name

#### Scenario: Choose the generic or role-specific composite
- **WHEN** staff choose `{{full_name_and_credentials}}` or a role-specific full-name-and-credentials tag
- **THEN** the picker description identifies the relevant signatory position and HTML/DOCX output resolves the assigned person’s full name plus optional credentials

#### Scenario: Keep applicant-specific counselor separate
- **WHEN** a template uses `{{counselor_full_name_and_credentials}}`
- **THEN** it resolves the counselor recorded for that applicant’s consultation decision and does not alias to the institution’s Guidance Counselor assignment

#### Scenario: Credentials omitted from a template
- **WHEN** a template omits every credentials and composite tag
- **THEN** analysis and save remain valid because signatory credentials are optional

### Requirement: Signature Components Preserve Person-to-Role Integrity
A builder signature component SHALL accept only a designated counselor or institutional signatory name/composite binding. It SHALL NOT accept applicant, institution, credential-only, title-only, or unrelated fields as the signed person. The role label rendered in preview and output SHALL be derived from the selected signer binding, not from the picker’s macro caption or an unrelated free-form field label.

#### Scenario: Reject an unrelated signature binding
- **WHEN** a signature component is bound to `applicant_name`, `institution_name`, a credentials-only tag, or another non-signer field
- **THEN** builder validation reports an invalid signature binding and preview/save/render does not present that value as a staff signatory

#### Scenario: Keep a correct position label
- **WHEN** a signature component is bound to the Registrar or Guidance Counselor signatory
- **THEN** preview and rendered output show that binding’s canonical position label even if the macro picker caption contains “name” or “credentials”

### Requirement: Personnel Picker Categories Match Their Data Sources
The result-sheet builder SHALL categorize applicant identity, institution details, applicant-specific counselor data, and institutional signatory fields separately. Every advertised signatory tag SHALL be accepted by analysis/builder validation and populated by the actual render path; applicant or institution fields SHALL NOT appear in the Personnel category merely because their keys contain `_name`.

#### Scenario: Browse personnel fields
- **WHEN** staff filter the placeholder picker to Personnel
- **THEN** it contains only institutional signatory fields and signatory composites, not applicant identity or institution fields

#### Scenario: Verify advertised signatory tags
- **WHEN** staff select any advertised signatory name, credentials, title, or composite tag
- **THEN** analyzer acceptance and actual HTML/DOCX replacement keys agree, while unsupported tags are not advertised

### Requirement: Result-Sheet Thumbnail Cache Tracks Rendering Revision
Result-sheet template thumbnails SHALL be keyed by the saved template checksum and the result-sheet rendering revision. Changing that revision SHALL invalidate an older cached thumbnail without invalidating unrelated document-thumbnail surfaces or changing the saved template.

#### Scenario: Replace a stale result-sheet thumbnail after a renderer fix
- **WHEN** a renderer revision changes while the saved template checksum remains unchanged
- **THEN** the catalog requests a new thumbnail, the old cached artifact is not served, and the saved template and unrelated thumbnail surfaces remain unchanged
