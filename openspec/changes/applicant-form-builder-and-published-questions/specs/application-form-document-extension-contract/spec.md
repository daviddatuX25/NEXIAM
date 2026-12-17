> **SUPERSEDED — historical, unimplemented delta; do not apply or promote.** Current fixed-field scope creates no builder API prerequisite. Existing separate document/upload/storage plans remain unchanged.

## ADDED Requirements

### Requirement: Separate form and document authority

The form module SHALL own question definitions and typed answers only. Document Requirements SHALL remain the owner of requirement applicability, online-submission policy, opening stage, required-by deadline, file/evidence lifecycle, verification and final satisfaction. Application Form and applicant portal surfaces SHALL compose their authorized projections without merging domain ownership.

#### Scenario: Form publication
- **WHEN** staff publish new supplemental questions
- **THEN** existing document catalogs, checklists, verification receipts and clearance gates are unchanged.

### Requirement: Read-only stable references for future applicability

The unified field catalog SHALL provide scoped published core/custom field metadata and authorized effective answers identified by immutable publication, source revision/entry and question/choice IDs as applicable. Later document-domain consumers SHALL NOT infer mappings from labels, unchecked booleans or unpublished definitions; typed core storage SHALL NOT be copied into a competing generic answer store.

#### Scenario: Document planning references PWD
- **WHEN** a separately authorized document feature resolves a question and effective answer for an attempt
- **THEN** it receives the attempt's pinned publication and stable IDs with explicit answered/unanswered state under current permission scope.

#### Scenario: Cross-institution request
- **WHEN** a consumer requests references or answers outside its authorized institution/attempt scope
- **THEN** the query denies access without exposing sensitive values or permitting a rule change.

### Requirement: Multiple document submission surfaces without generic uploads

The composition seam SHALL accommodate a document-owned Documents & Attachments section after all application questions and before existing consent/Submit, and the same document-owned submission in My Application, subject to its timing/authority. Native Preview SHALL compose an available authorized projection without allowing editor schema to create/reorder/redefine it. The form cut SHALL NOT expose a generic upload control, fake upload panel or document storage/toggle implementation.

#### Scenario: Later portal submission
- **WHEN** a future document policy allows an upload after application submission
- **THEN** that capability can be presented through the document domain in My Application without creating another application or changing the original form definition.

#### Scenario: Preview with available document projection
- **WHEN** the document domain supplies an authorized entry projection to native Preview
- **THEN** Documents & Attachments appears below the questions and above consent/Submit without a question-publication side effect or transferred document permissions.

#### Scenario: Document integration unavailable
- **WHEN** no authorized document projection is available
- **THEN** form editing and native preview do not fabricate upload actions or claim that document implementation is complete.


### Requirement: Independent evidence and satisfaction states

Integration contracts SHALL distinguish question answers, upload availability, uploaded-copy receipt/review, required physical-original verification and final document satisfaction. No received file or affirmative declaration SHALL itself confirm verification or admission clearance.

#### Scenario: Advance copy received
- **WHEN** a separately implemented document workflow receives an advance digital copy for an item that requires physical inspection
- **THEN** receipt alone cannot satisfy that physical obligation or confirm admission clearance.
