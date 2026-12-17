# Specification: Knowledge Governance

## ADDED Requirements

### Requirement: office-scoped-faq-ownership
FAQ governance MUST support `admin`, `registrar`, and `guidance` office ownership while limiting each office to FAQs within its authorized subject and office scope.

#### Scenario: Admin manages general institutional FAQs
- GIVEN an authorized Admin office staff member creates or manages a general institutional FAQ about campus directives, the university calendar, or general institutional guidance
- WHEN the operation passes the ordinary knowledge governance checks
- THEN the FAQ MAY be owned by `admin`
- AND its ownership MUST NOT grant Admin authority over Registrar or Guidance FAQs.

#### Scenario: Reject Admin mutation of another office FAQ
- GIVEN a FAQ is owned by `registrar` or `guidance`
- WHEN an Admin office staff member attempts to approve, publish, edit, or revoke that FAQ without being an authorized participant under its governance
- THEN the system MUST reject the mutation
- AND MUST NOT treat Admin as a superuser or cross-office override.

### Requirement: creator-approver-separation
A FAQ version MUST be approved by an eligible approver distinct from the version's creator before publication.

#### Scenario: Reject self-approval
- GIVEN a staff member created a FAQ version
- WHEN that same staff member attempts to approve the version
- THEN the system MUST reject the approval
- AND the version MUST NOT become publishable on the basis of that attempt.

#### Scenario: Accept independent approval
- GIVEN a FAQ version is eligible for review and an authorized approver distinct from its creator reviews it
- WHEN the approver approves the version
- THEN the system MUST record the approver against that FAQ version
- AND publication MUST remain subject to all other required governance checks.

### Requirement: exact-participant-consensus-signatures
A cross-office FAQ MUST require consensus digest signatures from the exact participating office leads, with each signature bound to the reviewed FAQ version's digest.

#### Scenario: Require both participating office leads
- GIVEN a joint FAQ declares participating offices `['admin', 'registrar']` or `['guidance', 'registrar']`
- WHEN the FAQ is submitted for publication
- THEN the system MUST require a valid digest signature from the authorized lead of each declared office
- AND MUST NOT accept an arbitrary office lead or non-participating office as a substitute.

#### Scenario: Invalidate signatures after content changes
- GIVEN the required office leads signed the digest of a reviewed FAQ version
- WHEN the FAQ content changes and produces a different digest
- THEN the prior signatures MUST NOT satisfy consensus for the changed version
- AND publication MUST remain blocked until the exact participating office leads sign the new digest.

#### Scenario: Require fresh signatures for an edited joint FAQ
- GIVEN a published FAQ version required a specific supported set of participating offices
- WHEN its owner creates a successor draft
- THEN the successor MUST retain that exact required office set without copying any prior signature evidence
- AND publication MUST remain blocked until each required office signs the successor's current digest.

### Requirement: reject-cross-office-unilateral-mutation
A participating office MUST NOT unilaterally mutate or publish a cross-office FAQ in a way that bypasses the other participating office's required approval.

#### Scenario: Block unilateral joint FAQ publication
- GIVEN a joint FAQ requires signatures from two participating office leads and only one lead has signed its current digest
- WHEN either participating office attempts to publish the FAQ
- THEN the system MUST reject publication
- AND the FAQ MUST remain unavailable for public and applicant retrieval.

### Requirement: FAQ edits create reviewed successor versions
An authorized FAQ edit MUST create a new draft version bound to the existing source and exact latest version. It MUST NOT overwrite any existing version or alter source ownership, audience, category, institution, or policy-revision bindings. The successor MUST use fresh review fixtures, MUST preserve the exact required consensus-office set as version-bound unsigned requirements, and MUST receive fresh independent approvals and signatures from every required office. Existing published FAQ content MUST remain available until the successor passes the ordinary extraction, approval, consensus, and publication lifecycle.

#### Scenario: Preserve the published FAQ while reviewing an edit
- GIVEN an authorized owner edits an active FAQ
- WHEN the owner saves a changed question or answer against the exact current version
- THEN the system MUST persist the changed content as a new draft successor
- AND MUST preserve the previous active version and its exact policy dependency
- AND MUST NOT copy the predecessor's approval or signature evidence to the successor.
- AND public/applicant retrieval MUST continue using the previous active version until the successor is published.

#### Scenario: Revoke the published predecessor while a successor is pending
- GIVEN an authorized approver has a current active FAQ and its latest successor remains a draft
- WHEN the approver revokes the exact active publication version
- THEN retrieval MUST deny the revoked version immediately
- AND the pending successor MUST remain an unchanged draft
- AND a revoked or superseded historical version MUST NOT be revocable as the current publication.

#### Scenario: Preserve edits on invalid or stale submission
- GIVEN an owner enters a successor FAQ question and answer
- WHEN validation fails or the current version changes before save
- THEN the editor MUST preserve the entered values and report the field errors or version conflict
- AND MUST NOT mutate existing content or governance metadata.
