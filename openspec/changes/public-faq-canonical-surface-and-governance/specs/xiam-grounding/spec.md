# Specification: Xiam Grounding

## ADDED Requirements

### Requirement: applicant-safe-public-faq-read-adapter
`GroundingRouter` MUST provide an applicant-safe read adapter for the `public_faq` source class without granting applicants staff knowledge capabilities or using staff-only retrieval paths.

#### Scenario: Route applicant FAQ question through safe adapter
- GIVEN a trusted applicant invocation asks a question eligible for public FAQ grounding
- WHEN the `GroundingRouter` resolves the request
- THEN it MUST use the applicant-safe FAQ read adapter
- AND it MUST NOT grant or invoke staff knowledge-management capabilities.

#### Scenario: Keep staff retrieval separate
- GIVEN an applicant invocation requests FAQ evidence
- WHEN the router selects a retrieval path
- THEN it MUST apply applicant FAQ eligibility rules independently of staff retrieval policy
- AND it MUST NOT retrieve internal or staff-only FAQ records as applicant evidence.

### Requirement: institution-status-and-audience-filtering
Applicant FAQ retrieval MUST filter source records by the trusted invocation institution, active status, and explicit applicant audience eligibility before evidence is returned.

#### Scenario: Return eligible FAQs only
- GIVEN an applicant invocation has a trusted institution context
- WHEN the router retrieves public FAQ candidates
- THEN every returned FAQ MUST belong to that institution, have active status, and explicitly include the applicant audience
- AND records failing any one of those conditions MUST be excluded.

#### Scenario: Fail closed for missing or mismatched context
- GIVEN the trusted institution context is missing or does not match an FAQ's institution
- WHEN applicant FAQ retrieval is attempted
- THEN the router MUST return no evidence for the mismatched or unscoped FAQ
- AND MUST NOT infer or substitute an institution from user or model supplied text.

### Requirement: fail-closed-faq-eligibility
Applicant grounding MUST fail closed for FAQs that are unapproved, revoked, superseded, or logically invalidated by a governing policy change.

#### Scenario: Exclude unapproved FAQ
- GIVEN an FAQ is not approved and active for applicant display
- WHEN the router evaluates it as a grounding candidate
- THEN the router MUST exclude it from the evidence bundle
- AND MUST NOT use its content to answer the applicant.

#### Scenario: Exclude invalidated policy-linked FAQ
- GIVEN an FAQ's governing policy revision has been superseded or revoked and the FAQ has not been re-certified
- WHEN the router resolves applicant FAQ evidence
- THEN it MUST treat the FAQ as `needs_review` or otherwise ineligible
- AND MUST NOT return its content as grounding evidence.

### Requirement: exact-faq-citation-links
Every FAQ item returned as applicant grounding evidence MUST carry an exact citation link to the canonical public FAQ entry and version used for that evidence.

#### Scenario: Cite the retrieved FAQ version
- GIVEN the router returns an FAQ in an applicant `EvidenceBundle`
- WHEN the evidence is projected for the applicant-facing answer
- THEN its citation MUST link to the canonical public FAQ entry and identify the exact FAQ version retrieved
- AND the citation MUST NOT resolve to a different FAQ or a newer version than the evidence supports.

#### Scenario: Do not emit an inexact citation
- GIVEN a retrieved FAQ has no resolvable canonical entry/version link
- WHEN the router constructs applicant evidence
- THEN it MUST withhold that FAQ from the returned evidence
- AND MUST NOT emit a guessed or generic citation link.
