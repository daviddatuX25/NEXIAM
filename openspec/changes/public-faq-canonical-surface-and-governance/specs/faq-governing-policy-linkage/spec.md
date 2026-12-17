# Specification: FAQ Governing Policy Linkage

## ADDED Requirements

### Requirement: immutable-governing-policy-revision-link
A governed FAQ version MUST link to one or more immutable `PublicPolicyRevision` records that govern its explanation; a linked revision MUST belong to the same institution as the FAQ.

#### Scenario: Link a same-institution policy revision
- GIVEN an authorized FAQ editor is linking a policy revision to an FAQ version
- WHEN the selected `PublicPolicyRevision` belongs to the FAQ's institution
- THEN the system MUST persist the link against that exact immutable revision
- AND the link MUST identify the FAQ version it governs.

#### Scenario: Reject a foreign-institution revision
- GIVEN an FAQ belongs to institution A and a selected `PublicPolicyRevision` belongs to institution B
- WHEN an editor attempts to link the revision to the FAQ
- THEN the system MUST reject the link
- AND the FAQ's existing policy links and publication eligibility MUST remain unchanged.

### Requirement: policy-change-logical-invalidation
When a governing policy revision is superseded or revoked, every FAQ version linked to that revision MUST become logically invalid for applicant retrieval until re-certified against current policy.

#### Scenario: Supersede a governing policy revision
- GIVEN an active FAQ version is linked to a `PublicPolicyRevision` that is superseded by a newer revision
- WHEN the newer revision becomes effective
- THEN the linked FAQ version MUST be marked or resolved as `needs_review`
- AND it MUST be excluded from public/applicant FAQ delivery and applicant grounding until re-certified.

#### Scenario: Revoke a governing policy revision
- GIVEN an active FAQ version is linked to a `PublicPolicyRevision`
- WHEN that policy revision is revoked
- THEN the linked FAQ version MUST become logically invalid and ineligible for applicant retrieval
- AND the system MUST preserve the immutable policy revision and historical FAQ linkage for audit/history.

### Requirement: faq-policy-recertification
The system MUST provide a re-certification workflow that re-establishes a FAQ version's policy currency through review and required approval, without modifying immutable policy revisions.

#### Scenario: Re-certify against the current revision
- GIVEN a FAQ version is in `needs_review` because a linked governing policy changed
- WHEN an authorized owner reconciles the answer with the current, same-institution `PublicPolicyRevision` and completes the required review and approval
- THEN the system MUST bind the reviewed FAQ version to the current revision
- AND it MUST restore public/applicant eligibility only after all applicable publication and governance checks pass.

#### Scenario: Keep FAQ unavailable while review is incomplete
- GIVEN a policy-linked FAQ is `needs_review` and has not completed re-certification and approval
- WHEN public or applicant retrieval is requested
- THEN the FAQ MUST remain unavailable to those surfaces
- AND the prior revision link MUST NOT be treated as evidence that the FAQ is current.
