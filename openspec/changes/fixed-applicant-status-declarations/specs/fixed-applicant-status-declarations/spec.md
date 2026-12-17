## ADDED Requirements

### Requirement: Four fixed tri-state declarations with required interaction

The system SHALL provide code-owned Indigenous Peoples, PWD, Solo Parent and 4Ps declarations concerning the applicant, with the subjects and fixed keys in design.md. Each SHALL accept only Yes, No, or Prefer not to disclose. An explicit selection SHALL be required upon new submission without a pre-selected default. It SHALL NOT force affirmative disclosure (No and Prefer not to disclose remain valid penalty-free answers) and SHALL NOT introduce dynamic form authoring or a publication engine.

#### Scenario: Applicant omits declaration on new submission
- **WHEN** a new application omits any status declaration
- **THEN** validation returns a field error requiring an explicit selection before submission can proceed.
#### Scenario: Invalid choice submitted
- **WHEN** any channel supplies a boolean, unknown token or wrong type
- **THEN** validation returns a field or row error without partial attempt or declaration writes.

### Requirement: Native intake and typed persistence

The system SHALL use existing native layout/controls, typed attempt storage and one finite value validator across public intake, staff walk-in, existing correction/amendment and staged imports. Existing lifecycle, transaction, idempotency and per-row isolation SHALL remain authoritative. Historical answers SHALL NOT be inferred. Declaration values SHALL NOT persist in browser drafts.

#### Scenario: Existing attempt and correction
- **WHEN** an authorized correction omits a declaration on an existing attempt
- **THEN** its value remains unchanged; an explicit permitted clear records unanswered with existing correction provenance.

#### Scenario: Browser draft recovery
- **WHEN** an applicant reloads a saved browser draft
- **THEN** unrelated draft recovery continues but declaration values are not recovered from storage and stale stored declaration keys are removed.

#### Scenario: Equivalent import row
- **WHEN** a scoped Registrar import row uses the fixed column keys and accepted tokens or blank
- **THEN** it receives the same declaration validation as web intake without bypassing existing row transaction, retry or consent requirements.

### Requirement: Purpose-bound display and privacy

The system SHALL show own answers to the applicant and permit capture/view/correction only through explicitly scoped Registrar intake authority under CapabilityAuthorizer and existing lifecycle rules. Generic applicant-view access alone SHALL NOT disclose values. Guidance, generic lookup, sheets, general reports/exports and Xiam SHALL receive no declaration values. Generic audit logs SHALL NOT copy sensitive answers. Existing applicant/audit retention and legal holds SHALL apply.

#### Scenario: Generic or foreign reader
- **WHEN** a generic lookup consumer, unapproved office or foreign institution/cycle requests an applicant projection
- **THEN** declarations are omitted or denied server-side without value disclosure.

#### Scenario: Applicant reads own record
- **WHEN** an authenticated applicant opens their own application
- **THEN** recorded declaration states are shown with only existing lifecycle-authorized correction actions.

### Requirement: Explicit applicant assent and controlled activation

The system SHALL retain the designated immutable D-086 PublicPolicy receipt and explicit applicant assent for public, staff walk-in and each imported row. Staff action and interoffice consent SHALL NOT substitute for applicant assent. Unresolved capture/verification mechanisms SHALL block the affected implementation gate. Real collection SHALL remain disabled until approved policy coverage; synthetic fixtures SHALL NOT constitute approval.

#### Scenario: Import lacks row assent evidence
- **WHEN** a row has declaration values but no approved applicant-assent evidence
- **THEN** it cannot commit those values or manufacture a receipt from batch-level staff confirmation.

#### Scenario: Synthetic demonstration
- **WHEN** development data demonstrates the controls before institutional approval
- **THEN** only synthetic data is used and no real/public activation is claimed.

### Requirement: No automatic decisions or document side effects

Declarations SHALL be support context only and SHALL NOT automatically alter eligibility, scores, benefits, document requirements, upload settings, evidence review or clearance. Existing document and storage owners SHALL retain their plans and authority independently of the rejected form builder.

#### Scenario: Affirmative declaration
- **WHEN** an applicant records Yes to any declaration
- **THEN** no document obligation, upload activation, verification, benefit or admission decision is created by that answer alone.

#### Scenario: Separate document upload policy
- **WHEN** the document owner enables an authorized optional upload workflow
- **THEN** that workflow retains its own timing, storage, review and satisfaction rules without requiring a form-builder publication or transferring ownership to intake fields.
