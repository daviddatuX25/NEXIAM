## ADDED Requirements

### Requirement: Paper-backed use requires exact accepted kit pins
Every paper-backed production assessment MUST bind the exact currently applicable accepted kit version, manifest and selected acceptance receipt for OMR capture/scoring, manual fallback and imported raw ingress. A missing or mismatched kit pin MUST fail closed. The server MUST derive paper/no-paper applicability from the bound procedure and material contract; a null kit, direct/manual/import route name, QR state or client field MUST NOT establish no-paper applicability or bypass a paper-backed gate.

#### Scenario: Publish paper-backed session with accepted kit
- **WHEN** an authorized publication command binds a paper-backed session to an applicable Active kit with current acceptance
- **THEN** the immutable session material snapshot and applicable administrations pin exact kit, manifest and receipt alongside existing exact sheet/Booklet/Set/seat allocations

#### Scenario: Deny missing paper-backed pin
- **WHEN** a paper-backed administration reaches publication, manual raw entry, imported raw commit or reviewed OMR ingress without an exact current kit pin
- **THEN** the server denies the operation without using component Active, a legacy Pair, latest active selector or manual/import route as fallback

#### Scenario: Preserve genuine no-paper direct manual assessment
- **WHEN** the bound procedure/material contract proves an existing genuine no-paper direct-manual assessment with an approved profile/procedure/scoring binding
- **THEN** the system permits that existing contract without requiring a paper kit or creating a separate acceptance subsystem

#### Scenario: Null pin cannot claim no-paper
- **WHEN** a caller supplies or encounters a null kit pin without server-verified no-paper procedure applicability
- **THEN** the server treats the applicability as unresolved/paper-backed and fails closed

### Requirement: Exact kit follows publication, issuance and capture
The exact kit, manifest and acceptance reference MUST remain bound across publication, print job, blank instance/issuance, supplier stock allocation/use, capture, claims, adoption, review, retry and commit. New issuance and stock MUST match the selected kit and session; cross-kit reuse MUST be rejected even when sheet geometry or component versions are shared. Existing signed QR v1, unique-instance/reusable-master copy policy, reproduction allowance and append-only page claim semantics MUST remain intact. Ordinary new kit use MUST pin Set A while preserving existing internal Set/session/seat distribution contracts and keeping routine staff surfaces Set-free.

#### Scenario: Print and issue from selected kit
- **WHEN** an eligible session or authorized issuance command produces paper materials
- **THEN** the job and resulting instance preserve exact kit provenance and existing QR/signature/copy-policy behavior

#### Scenario: Reject stock from another kit
- **WHEN** a blank instance, allocated supplier stock or capture belongs to a different kit than the target session/administration
- **THEN** the server rejects its use even if component hashes or geometry happen to match

#### Scenario: Preserve Set-free staff distribution
- **WHEN** an ordinary A-only kit is published and monitored
- **THEN** internal snapshots preserve exact Set A and existing allocation records while ordinary staff session views remain Set-free

### Requirement: One exact administration and shared raw-scoring authority
Production scoring MUST resolve the exact eligible applicant attempt, same-session assignment and frozen administration/kit snapshot; applicant-only, latest-active, area/code/order or arbitrary current-administration fallbacks MUST NOT choose profile, key, item map or raw result. Reviewed OMR, manual and import adapters MUST use the applicable shared typed raw-result authority and exact profile/item mapping. This bundle contract MUST NOT replace TIS raw freshness, norms, conversions, finalization, release or correction authority.

#### Scenario: Score reviewed capture against frozen pins
- **WHEN** reviewed OMR evidence is committed for an eligible administration
- **THEN** the system evaluates exact mapped items and frozen key/Set/profile using the shared production raw kernel and kit receipt pins

#### Scenario: Reject ambiguous administration selection
- **WHEN** an applicant has multiple sessions/administrations or the submitted source cannot identify the exact eligible same-session binding
- **THEN** the system rejects or requires explicit authorized selection rather than choosing by applicant-only/latest fallback

#### Scenario: Manual fallback remains paper-gated
- **WHEN** staff use manual scoring for an assessment whose bound procedure is paper-backed
- **THEN** the same exact accepted-kit applicability and administration constraints apply; manual entry does not bypass acceptance

#### Scenario: Imported raw remains paper-gated
- **WHEN** a staged, multimode, direct or resumed import submits raw values for a paper-backed assessment
- **THEN** row-level review/replay behavior remains and commit requires the exact bound kit/profile/metric/scale contract with no fabricated acceptance certificate

#### Scenario: Keep raw acceptance separate from finalization
- **WHEN** a bundle is activated or raw values are accepted
- **THEN** no norm conversion, grading finalization, result release, percentile-model permission or post-finalization correction is implied

### Requirement: Full caller cutover removes component operational selectors
All production producers, dispatchers, consumers, readiness projections, setup pages, AI-safe projections and developer/research preparation paths MUST use the adopted kit predicate and pins where applicable. No new paper-backed path may use component Active, legacy Pair activation, latest active sheet, active Booklet without kit, raw-only fallback, or client-side permission as operational authority. Existing OMR physical/source restrictions and protected synthetic separation MUST be preserved. All current caller schema paths MUST be cut over together without a present-record backfill, compatibility lane or queue continuity requirement.

#### Scenario: Setup and assistant preflight agree with publication
- **WHEN** human create/edit, publish preflight or existing assistant proposal checks available assessment materials
- **THEN** each projects the same server-owned eligible kit predicate and cannot promise eligibility for a nonaccepted component combination

#### Scenario: Research and demo preparation preserve provenance
- **WHEN** safe practice/research/demo preparation creates a paper-backed scenario
- **THEN** it carries an explicitly protected synthetic accepted-kit fixture or an explicitly authorized institutional dependency and never relabels synthetic evidence as institutional qualification

#### Scenario: Cut over every producer and consumer
- **WHEN** the implementation change is declared software complete
- **THEN** publication, printing/issuance, stock, production capture, review/retry/commit, manual scoring, every import/resume mode, setup/readiness, AI-safe context, and seeds are inventoried and use exact pins or are explicitly proven not to select materials

### Requirement: Protected Answer Sheet builder and media privacy remain stable
The kit cut MUST preserve existing Answer Sheet builder routes, page/state/persistence, source and licensing behavior, upload/crop/multi-page flow, geometry/mapping/identity/option controls, undo/redo, save/conflict/history, compilation, verification and retry contracts. It MUST NOT merge kit editing into the builder or change Studio Verification & Test into bundle acceptance. Kit thumbnails MUST use bounded private version/checksum/transform keyed derivatives, show an unfilled sheet or permitted protected document view, never default to key-shaded previews, avoid synchronous list rasterization and private full-resolution fallback, and freshly authorize protected media access.

#### Scenario: Existing builder journey is preserved
- **WHEN** a staff member follows existing sheet Studio deep links through page edit, save/history, verification and compile
- **THEN** the kit feature does not alter builder state/layout/contracts and verification remains component-level

#### Scenario: Kit thumbnail cannot expose answer key
- **WHEN** a kit list/detail projects a thumbnail or a protected media request is unauthorized/missing derivative
- **THEN** the projection uses only an allowed unfilled source, applies private authorization/no-store behavior, and never falls back to a key-shaded image or full-resolution sensitive source
