## ADDED Requirements

### Requirement: Publish after saving is explicit and source-authorized
Subject to approval of design gate G3, the public-policy form SHALL offer a default-Off per-submission Publish after saving option only when the current actor can both manage and publish the selected source/target. The server SHALL freshly enforce those independent capabilities, source/target scope and expected version regardless of the UI. An internal document or FAQ SHALL NOT receive author self-approval or immediate publication from this convenience.

#### Scenario: Author leaves the option off
- **WHEN** an authorized author saves with publish intent false
- **THEN** ordinary draft-save behavior SHALL occur and the currently published snapshot, if any, SHALL remain unchanged.

#### Scenario: Existing publisher explicitly saves and publishes
- **WHEN** a source-scoped authorized publisher submits valid policy content with publish intent true
- **THEN** the server SHALL save and publish the exact returned saved revision through the ordinary typed actions within one transaction
- **AND** the page SHALL report the committed publication outcome, not merely a queued request.

#### Scenario: Nonpublisher forges the option
- **WHEN** an actor lacking current source-specific publish permission submits publish intent true
- **THEN** the composite operation SHALL be denied without leaving a silently saved or publicly visible partial result
- **AND** entered content SHALL remain available for an explicit ordinary Save draft recovery.

### Requirement: Composite publication preserves replay and concurrency integrity
Save-and-publish SHALL use one root operation identity bound to actor, source/target, expected revision, content/kind and publish intent, with deterministic domain-separated child identities for existing save/publish receipts. It SHALL preserve existing lock ordering, immutable revisions, audit atomicity and dependent-FAQ invalidation. A failed publish SHALL roll back the composite result; a lost response SHALL be recoverable without duplicate policy roots, saved revisions or publications. The command SHALL NOT publish a later unrelated revision.

#### Scenario: Same operation is retried after lost response
- **WHEN** the same actor replays the exact successful save-and-publish operation
- **THEN** the recorded successful result SHALL be returned without a second saved or published revision or duplicate business audit/outbox effect.

#### Scenario: Operation key is reused for altered intent
- **WHEN** the same operation identity is reused with changed text, target, expected revision or publish toggle
- **THEN** the server SHALL reject the conflict and preserve the committed policy/history.

#### Scenario: Publication fails or races with another update
- **WHEN** fresh authority, exact-version or publication prerequisites fail after the composite starts
- **THEN** no partial composite draft/publication SHALL commit and existing active content SHALL remain intact
- **AND** recovery SHALL not silently publish the concurrent update.

### Requirement: Publication does not designate applicant consent
Save-and-publish SHALL NOT modify the institution's designated intake privacy policy or historical applicant consent references. Existing explicit designation remains a separate scoped command. FAQ and internal-procedure review/signature requirements SHALL remain independent.

#### Scenario: A privacy policy is published through the option
- **WHEN** the authorized publisher saves and publishes a general privacy policy
- **THEN** it SHALL be published under ordinary privacy-policy rules
- **AND** the current intake designation SHALL remain unchanged until the separate authorized designation command succeeds.
