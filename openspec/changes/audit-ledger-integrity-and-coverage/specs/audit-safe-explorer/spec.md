## ADDED Requirements

### Requirement: Unified fail-closed audit scope
The system SHALL authorize list, discovery, counts, details, search and export using GF-21 capabilities and one catalog-backed institution/office/program policy. Missing institution context SHALL NOT imply global visibility. Only explicitly approved global event classes and viewer scope SHALL permit global access. Private-note policies SHALL apply before discovery/counts.

#### Scenario: Another institution's event has missing scope
- **WHEN** an institution-scoped viewer queries events whose historical institution cannot be resolved
- **THEN** those events, their metadata, suggestions and counts are excluded instead of admitted through a null-scope predicate.

#### Scenario: Registrar and Guidance inspect their domain evidence
- **WHEN** authorized office viewers request admission acceptance/correction/clearance or grading record/finalization events
- **THEN** exact catalog keys and scope rules include the approved events without singular/plural prefix omissions.

### Requirement: One safe projection for all event channels
The system SHALL build summaries, differences, actor identity, metadata, JSON, CSV and approved applicant labels from audience-allowlisted safe facts. Nested maps/lists and aliases including `contact_email` SHALL receive the same field policy. Raw payload derivation before redaction SHALL NOT bypass policy. New event storage SHALL be minimized independently of presentation masking.

#### Scenario: Nested sensitive changes and contact aliases
- **WHEN** a historical event contains contact-email aliases or nested identity changes
- **THEN** none of the disallowed values appears in summary, nested diff, metadata, JSON, actor fields or CSV even if raw payload projection would otherwise mask it.

### Requirement: Non-inferential safe search and taxonomy
The system SHALL search, sort, count and suggest using only fields visible and searchable to the requesting audience, and SHALL use the same exact catalog domain classification for badges and filters. Unknown historical keys SHALL remain safely classified without acquiring scope. Input type, length, dates, ordering and page/export limits SHALL be validated with bounded error responses.

#### Scenario: Guessing a redacted identity value
- **WHEN** a viewer searches two candidate values differing only in a hidden identity field
- **THEN** matching membership, counts and suggestions cannot reveal which candidate matches that hidden field.

#### Scenario: Filtering the displayed domain
- **WHEN** a visible event displays a System or other catalog domain badge and the viewer filters to that same domain
- **THEN** the event remains eligible under unchanged scope/search predicates.

#### Scenario: Invalid query bounds
- **WHEN** a request supplies invalid or inverted dates, unsupported types/sorts or an excessive search/selection/range
- **THEN** it receives a bounded validation response without a database parse exception, scope expansion or silent result truncation.

### Requirement: Preserved staff journey and accurate selection
The system SHALL preserve `/staff/logs`, authorized presence/audit tabs, table/card parity, per-column sorting, filter chips and the five-tab inspector while exposing truthful loading, empty, restricted, invalid, denied, failed and verification-degraded states. Selection SHALL be page-local and membership-based and SHALL clear when result identity, snapshot, sort, filter or page changes. Mobile and keyboard operation SHALL preserve accessible interaction without horizontal page overflow.

#### Scenario: Page changes after select-all
- **WHEN** a viewer selects the current page and navigates or changes filters/sort
- **THEN** prior hidden selections are cleared, header state reflects actual visible membership and bulk export cannot silently submit another page's IDs.

### Requirement: Consistent bounded export snapshot
The system SHALL use fresh export authorization, a frozen membership/result projection and the same safe scope/filter policy as viewing. Count and membership SHALL agree and exclude export/access receipts created after snapshot capture. Selected IDs SHALL be bound to the authorized current selection/filter/snapshot. Stable-key iteration SHALL replace offsets on mutable source results. CSV formula neutralization SHALL occur at encoding, not mutate canonical facts.

#### Scenario: Export occurs while events are appended
- **WHEN** authorized export membership is frozen and new matching events commit during multi-batch iteration
- **THEN** the file contains each frozen member exactly once, excludes later events including its own receipt, and its declared count/checksum matches the generated artifact.

#### Scenario: Selection contains hidden or cross-scope IDs
- **WHEN** an export submits IDs outside its current authorized filter/snapshot
- **THEN** no unauthorized event is exported and the response reports the selection conflict without exposing hidden event metadata.

### Requirement: Export request and worker replay
The system SHALL bind export acceptance to an actor/request-scoped operation identity and normalized request hash. Exact request retries SHALL reuse the original immutable manifest/status/artifact under fresh authorization; changed-request reuse SHALL conflict. Expired operations SHALL NOT silently recapture history. Worker claim/publication SHALL be crash-recoverable and idempotent with one authoritative completed artifact and completion event.

#### Scenario: Acceptance response is lost
- **WHEN** an accepted export response is lost and the actor retries the same request identity after additional events commit
- **THEN** the same authorized operation and original snapshot are returned without including later events; a changed request using that identity conflicts.

#### Scenario: Generation work is redelivered
- **WHEN** a worker receives the operation again after artifact generation or a recoverable crash
- **THEN** it reuses or safely resumes the existing operation, publishes no partial artifact and creates no second snapshot or successful completion.

#### Scenario: Expired operation is retried
- **WHEN** an actor retries an expired export operation
- **THEN** an explicit expired result requires a new deliberate request rather than silently generating a different current snapshot.

### Requirement: Export lifecycle and revocable private delivery
The system SHALL enforce explicit row/byte/date/selection limits, choose bounded synchronous or existing-queue generation without silent truncation, and retain private expiring artifacts for queued requests. Authorization SHALL be refreshed at generation and download. Append-only request/generated/failure/delivery-stage evidence SHALL distinguish server generation or stream progress from actual client receipt and include safe scope/filter/snapshot/count/checksum references.

#### Scenario: Export grant is revoked before generation or download
- **WHEN** the requesting actor loses required scope/capability after requesting a queued export
- **THEN** generation/download is denied at its current boundary and no reusable public artifact link releases the data.

#### Scenario: Stream or job fails
- **WHEN** export generation or streaming fails after request acceptance
- **THEN** evidence identifies failed/unknown transport state without claiming successful client delivery, and partial files are not published as complete artifacts.

#### Scenario: Queued export completes through the staff page
- **WHEN** an authorized viewer requests an export above synchronous limits from `/staff/logs`
- **THEN** the existing page receives a durable operation reference, displays authorized pending/ready/failed/expired state and provides the eventual authorized download without claiming delivery or losing current filters.

#### Scenario: Viewer refreshes or returns to a queued export
- **WHEN** the actor navigates away, refreshes or returns while their export is pending or ready
- **THEN** the actor-bound reference recovers the same reauthorized status/download without recapturing history or exposing a bearer download credential.

### Requirement: Evidence-based integrity presentation
The system SHALL display verifier status scoped to stream/epoch/range, checked-through sequence/checkpoint, verification time and freshness, with distinct verified, pending, degraded, failed and legacy-unverified states. Stored hash strings SHALL NOT alone imply verified history; uncheckpointed tail consistency SHALL NOT be labelled independently anchored.

#### Scenario: Legacy branch or checkpoint outage
- **WHEN** an inspected event belongs to known branched history or a new stream lacks a current acknowledged checkpoint
- **THEN** the UI names the applicable limitation and does not present blanket green tamper-evident assurance.
