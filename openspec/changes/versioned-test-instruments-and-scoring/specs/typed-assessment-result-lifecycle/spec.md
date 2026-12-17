## ADDED Requirements

### Requirement: One finalization predicate and pinned completeness
Finalization SHALL use the administration/profile's frozen nonempty required Aptitude Area set, not the global currently active aptitude catalog. Every current eligible examinee MUST have one current valid `0–100` final-score revision per required area, with source/provenance identified as norm-converted or manual-converted (including explicit external attribution where applicable), and coherent observation/key/profile/package dependencies where applicable, with no unresolved source/review/correction holds. Human progress/preflight and the final grading Action MUST use the same predicate; the final Action SHALL freshly authorize and recheck under its locks and expected revision. Preflight success MUST NOT authorize the final Action or bypass changed eligibility.

#### Scenario: Raw-only direct finalize request
- **WHEN** required raw results exist but required `0–100` final-score revisions are missing and staff directly calls finalization
- **THEN** finalization is rejected without changing grading status, triggering consultation auto-assignment, preparing a final document or releasing a result

#### Scenario: Empty or changed required set
- **WHEN** the bound profile's requirement set is empty/invalid or staff attempts to alter it to omit an incomplete required measure
- **THEN** finalization fails rather than treating the absence of required work as complete

#### Scenario: Later active catalog change
- **WHEN** an unrelated construct/profile is activated or a new conversion version becomes available after final scores were accepted
- **THEN** completeness uses the original frozen requirements and accepted final-score snapshots, not newly active areas or live-table reconversion

#### Scenario: Stale finalization preflight
- **WHEN** raw/conversion/roster/dependency revisions change after a passing preflight
- **THEN** the final Action rejects the stale expected state and leaves existing result history unchanged

### Requirement: Explicit finalized result-set snapshot
Finalization SHALL create an attributable immutable result-set snapshot selecting exact administration/profile, required raw/conversion revisions and actor/time. Existing eligible roster, human confirmation, grading ownership, transaction/mutex/version audit and consultation/release prerequisites MUST remain enforced. Raw completeness or conversion success SHALL NOT automatically finalize, release or authorize enrolment. Ordinary current-result consumers MUST use the selected finalized result set rather than whichever active assignment or numeric score was most recently inserted.

#### Scenario: Complete synthetic assessment
- **WHEN** all synthetic supported required raw/conversion results are valid and an authorized human confirms finalization at the current revision
- **THEN** one coherent finalized snapshot is accepted with its receipt and release remains a separate protected operation

#### Scenario: Newer unrelated assignment
- **WHEN** an applicant has another assignment without an authorized successor-result selection
- **THEN** result reads do not silently replace or combine the explicitly selected finalized administration

### Requirement: Typed consumer scale discipline
Charts, supplemental evidence, model payloads, reports, documents and Applicant/Program Head result views SHALL request named supported final scores and provenance from the canonical assessment result Query. Each prospective final score is one numeric `0–100` value per Aptitude Area, with source distinguished as norm-converted or manual-converted and any external attribution retained. Consumers MUST NOT substitute raw totals, percent correct, unsupported historical values, or a value from another aptitude area; unsupported or unavailable values remain unavailable. Benchmark/model compatibility MUST be verified for the score source, profile and applicable evidence; shared construct names alone SHALL NOT authorize model use.

#### Scenario: No prospective stanine output
- **WHEN** new prospective scoring data is requested for an aptitude area
- **THEN** the result contract exposes only its single supported `0–100` final score and no stanine/category output

#### Scenario: Raw percentage is not a final score
- **WHEN** a valid subtest raw result is 18 of 25 and no final-score revision has been accepted
- **THEN** no final-score consumer receives 72 or 18 as a substitute

#### Scenario: Benchmark evidence is incompatible
- **WHEN** a candidate's score source/profile is incompatible with an existing benchmark package
- **THEN** that model region remains unavailable with its safe reason without inventing comparison values or preventing unrelated authorized human work

### Requirement: Explicit document and passing-report interpretation
New result documents/templates MUST use the one approved `0–100` score per Aptitude Area from the selected finalized snapshot and its recorded provenance. They MUST NOT invent an overall raw/max percentage or average of heterogeneous aptitude measures. Passing reports MUST require an office-approved criterion specifying the score, scale and applicability/comparability; absent policy SHALL produce an explicit unavailable state rather than universal failure/pass or a guessed cutoff. Already manufactured documents/reports MUST retain their original bytes and recorded interpretation/provenance.

#### Scenario: Missing passing criterion
- **WHEN** a new profile has finalized `0–100` aptitude-area scores but no approved passing-report criterion
- **THEN** the report is unavailable for that profile rather than comparing raw totals or guessed aggregates to a legacy numeric threshold

#### Scenario: Template requests unsupported overall metric
- **WHEN** a template requires an average/overall field not defined and approved by the selected profile's result contract
- **THEN** new preparation is blocked with an actionable unsupported-field reason; no invented value is printed


### Requirement: Historical results remain historically typed or opaque
The system MUST preserve original compiled sheets, keys, captures/review lineage, accepted scores, documents and release evidence. Old opaque conversion strings SHALL remain original-format values where their source/scale/version cannot be verified. They MUST NOT be silently assigned new percentile/norm metadata, reconverted through today's tables, deleted or rewritten. All new producers/consumers SHALL cut over to typed versioned authority without dual writes or permanent raw-to-percentile compatibility aliases.

#### Scenario: Old numeric conversion has unknown scale
- **WHEN** a historical record has converted string "7" without verified scale metadata
- **THEN** historical display preserves the original value/limitation but percentile/model/pass consumers treat its typed meaning as unavailable

#### Scenario: New profile replaces scaffold
- **WHEN** prospective defaults/callers move to instrument/subtest-based authoring
- **THEN** retained six-by-25 sheet/key artifact hashes and accepted result values remain unchanged

### Requirement: Controlled corrections and dependency invalidation
Before finalization, accepted evidence changes SHALL append source-attributed successor raw and dependent composite/conversion revisions using expected-version, exact-payload receipt, atomic audit and a required reason where correction is involved. Post-finalization correction MUST remain operationally blocked until institutional D-043 authority/reopening/withdrawal policy is approved. Once approved, an explicit authorized correction SHALL preserve prior result/documents/releases, invalidate affected current dependencies, establish a correction hold and require complete successor conversion/finalization and existing authorized document/retraction/re-release actions. Profile/key/norm edits alone MUST NOT silently correct results or alter counselling/enrolment decisions.

#### Scenario: Component corrected before finalization
- **WHEN** an authorized correction supersedes one raw component
- **THEN** the dependent composite/conversion/current-readiness revisions become stale atomically while old evidence remains preserved and successor completeness is required

#### Scenario: Post-finalization policy not yet approved
- **WHEN** staff requests a post-finalization score/key/norm correction while D-043 handling remains unverified
- **THEN** no finalized score or released artifact is overwritten and the correction request remains an explicit policy hold rather than a successful no-op

#### Scenario: Approved released-result correction
- **WHEN** approved correction policy and fresh scoring/release authorities accept a correction to a released result
- **THEN** current dependent result/document/model readiness is fenced, old delivered evidence remains historical, and successor outputs require explicit appropriate retraction/preparation/finalization/re-release rather than automatic publication

### Requirement: New raw ingress is fenced until consumers and gates are safe
The system MUST NOT enable new-profile raw-only writes while legacy presence-based finalization or numeric percentile/report fallbacks can treat those records as complete results. Scale-discipline and readiness/current-result fencing SHALL precede raw-only ingress enablement. Raw-only and synthetic software paths MUST NOT weaken production OMR qualification or any existing Applicant/PH/Registrar/release/enrolment scope.

#### Scenario: Consumer cutover incomplete
- **WHEN** new raw storage exists but an affected finalization/current-result consumer still uses presence or numeric fallbacks
- **THEN** new-profile ingress/activation remains disabled until that boundary is migrated and exercised
### Requirement: Session-centric scoring identity is the completed exam
Public scoring and session-print routes MUST identify a completed `ExamSession` (E) and resolve its unique internal `GradingSession` (G) only through the scoped `exam_session_id` foreign-key relationship. G remains the internal lifecycle, version, score, result, receipt, audit, and historical-FK identity. Numeric equality between E and G MUST NOT be used as a lookup or fallback. Nested attempts, administrations, captures, and other children MUST belong to that exact E→G context and remain within the actor's fresh capability, institution, workspace, and resource scope.

#### Scenario: Overlapping exam and grading identifiers
- **GIVEN** exam 101 is related by its foreign key to grading ledger 700, while an unrelated exam 700 has grading ledger 101
- **WHEN** an authorized scorer opens exam 101
- **THEN** the request resolves ledger 700 through exam 101's foreign key and never substitutes ledger 101 because its number matches

#### Scenario: Foreign nested scoring child
- **GIVEN** a scorer is authorized for one completed exam and a nested attempt, administration, or capture belongs to another exam
- **WHEN** the scorer requests or mutates that nested resource through the first exam's route
- **THEN** access is denied without exposing the foreign record or changing either exam's evidence

#### Scenario: Direct assessment without scheduling authority
- **GIVEN** an actor has fresh scoring capability for an eligible completed Direct Assessment but no scheduling capability
- **WHEN** the actor opens its scoring route
- **THEN** the actor can access only its scoped scoring workflow and does not need a separate public grading-session opener

#### Scenario: Registrar creates a Direct Assessment
- **GIVEN** a Registrar has authority to create a Direct Assessment but lacks scoring capability
- **WHEN** the Registrar creates it
- **THEN** creation does not grant scoring access or redirect the Registrar into a scoring workflow

### Requirement: Lifecycle-owned ledger initialization and read purity
The unique G ledger for an E MUST be initialized transactionally by the authorized lifecycle completion or Direct Assessment creation paths, with initializer attribution distinct from scoring authorization. Replays and concurrent initializers MUST retain one G and MUST NOT rewrite existing scores, finalization, or historical attribution. Draft, published, cancelled, empty, or otherwise ineligible sittings MUST NOT gain a scoring ledger or inferred score evidence. Ordinary GET, reload, search, preview, status, image, scanner, workbench, and prefetch requests MUST NOT initialize or reconcile G, convert results, or mutate pending scoring/OMR state; existing independently required protected-view audit effects remain distinct.

#### Scenario: Duplicate completion and Direct initialization
- **GIVEN** a completed exam already has its unique G ledger
- **WHEN** a completion, scheduler, or Direct Assessment initializer is replayed or races another initializer
- **THEN** the same E→G relationship remains, no second G or creation audit is added, and existing ledger version, scores, finalization, and attribution remain unchanged

#### Scenario: Ineligible or empty sitting
- **GIVEN** an exam is draft, published, cancelled, or completed without eligible submitted examinees
- **WHEN** a lifecycle initializer or scoring read is attempted
- **THEN** no ledger or zero-score evidence is fabricated and the sitting remains outside scoring

#### Scenario: Missing historical ledger is read-only
- **GIVEN** a completed historical exam has no related G ledger
- **WHEN** a user, search, preview, scanner, or prefetched request reads its scoring context
- **THEN** the response reports the missing-ledger repair state without inserting a ledger or changing pending OMR state, versions, or domain audit history

### Requirement: Explicit audited repair of historical missing ledgers
Historical missing-G repair MUST be an explicit, authorized, auditable reconciliation operation, separate from ordinary reads and lifecycle initialization. A preview MUST be scoped, nonmutating, classify eligible and held records, and bind its exact candidate set and source revision to a digest. Apply MUST require the reviewed preview digest, execution identity, actor and scope, revalidate under transaction locks, create only missing ledgers for eligible completed exams, and atomically record attributable repair evidence. Stale previews, contaminated or incoherent evidence, and integrity-held records MUST fail closed; repair MUST NOT fabricate attendance, submissions, bindings, scores, approvals, paper evidence, or completion times, nor reset, delete, renumber, or rewrite existing history.

#### Scenario: Preview then exact eligible repair
- **GIVEN** a scoped preview identifies a completed exam with coherent evidence and no G ledger
- **WHEN** an authorized operator applies the unchanged preview with its digest and execution identity
- **THEN** one G is created under the exam FK and an atomic audit records the actual repair actor, time, source, reason, exam, new ledger, and preview/execution identity

#### Scenario: Stale or integrity-held preview
- **GIVEN** the preview digest is stale, or a candidate has contaminated, mismatched, or incoherent provenance
- **WHEN** the operator applies the preview
- **THEN** the affected repair is refused with an explicit hold and no candidate evidence or existing ledger is rewritten

#### Scenario: Exact repair retry
- **GIVEN** a repair was committed with an execution identity and exact preview
- **WHEN** the same actor retries the identical operation
- **THEN** the existing outcome and identities are returned without another ledger or audit; a changed scope or payload conflicts

### Requirement: Prospective transport versioning preserves historical evidence
New operational scoring, nested-resource, search, print, and dispatch transports MUST identify E explicitly and carry any expected G revision as a distinct typed value; E identifiers MUST NOT be reinterpreted as G identifiers. Historical persisted foreign keys, result/document values, print scopes, notices, and execution receipts MUST retain their original meaning and bytes. Unexecuted proposals using an obsolete transport version MUST be refused for execution and require refresh/reproposal; already executed receipts and historical views MUST remain readable through their original typed scope without a permanent second operational API family or compatibility alias.

#### Scenario: Obsolete unexecuted proposal
- **GIVEN** an unexecuted proposal targets the prior transport version
- **WHEN** confirmation is attempted after the prospective transport cutover
- **THEN** execution is refused and the user must refresh and create a proposal in the current E-based transport

#### Scenario: Executed receipt and historical print scope
- **GIVEN** an action receipt or printed result was created under the historical typed scope
- **WHEN** the record is read after transport cutover
- **THEN** its original scope, receipt, result, and document evidence remain intact and are not reinterpreted by numeric identifier equality
