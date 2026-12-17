# Spec: Scoped Benchmark Governance

## ADDED Requirements

**Successor precedence:** BENCH-19–30 and design §23 govern the versioned successor, superseding only conflicting predecessor authoring, editor, Save-reason, strand-exclusion and filtered-preview clauses. BENCH-27–30 add recorded-score consumption, catalog-first, seed/evidence and practical catalog-tool boundaries. Linked intake/source owners maintain three Admin Office catalogs; schools remain optional free-text assistance, not a model feature or accreditation registry. Historical seven-feature/five-tier contracts, digests/results and other excluded inputs remain unchanged. Generator weights propose example targets only, never a live weighted CMI or fallback. The following BENCH-31 successor requirements further govern interpretation, execution, history/access, recovery, cross-program evaluation and operational safeguards; they do not authorize changing predecessor outputs or adopting predecessor bands/cutoffs/heuristics as successor policy. No numerical successor policy, category meaning, model right, or artifact use is implied unless explicitly approved below.

### Requirement: GF-GOV-BENCH-01 — Scoped TabFM Studio Access and Role-Aware Configuration Surface
The system MUST provide canonical Decision Support at `/setup/decision-support` as the sole benchmark configuration and preview surface and MUST keep `/staff/programs/{code}` operational, with context-preserving links rather than a duplicate editor or sandbox. Replace the old page entries and all in-repository callers; retain existing scoped governance JSON/POST route identities. The page MUST use scoped governance projection, never the institution-wide catalog dashboard. All reads, previews, writes, and receipt disclosures MUST be authorized by GF-21 `CapabilityAuthorizer` against current server state; page visibility and role labels MUST NOT be decision authority. The existing named `admission-support.show` applicant route and consultation layout remain unchanged.

#### Scenario: Explicitly assigned Program Head opens Studio
- **GIVEN** an authenticated active Program Head has a current explicit assignment to program P in the active institution
- **WHEN** the Program Head opens Studio with program P and an authorized cycle selected
- **THEN** the server returns only the program/cycle benchmark data the actor may read and edit
- **AND** the page retains one shallow program workspace with direct editing, `Advising Notes`/`Discussion` tabs, history under secondary actions and a consultation-card Preview action
- **AND** new inference draft content supports approved aptitude measures and GWA only; Strand Priority & Career Alignment/RIASEC are separate advisory tools, not inference features. Existing immutable broad sources remain readable historical evidence only, as specified by BENCH-18.

#### Scenario: Department member is not the Dean
- **GIVEN** an active staff member belongs to department D but is not its current explicitly assigned Dean and has no explicit assignment to sibling program P
- **WHEN** the member selects P, requests its Studio data, or follows a direct URL to it
- **THEN** the server denies the request without returning benchmark rows, previews, or revision history for P
- **AND** department membership alone does not expand Program Head scope to department programs

#### Scenario: Current Dean sees only owned active department programs
- **GIVEN** a Dean is the current explicit Dean of active department D, and D belongs to the actor's active institution
- **WHEN** the Dean opens Studio or requests a program in D
- **THEN** the server scopes readable/editable programs to active programs in D
- **AND** the server denies inactive, cross-institution, reassigned, or differently owned department/program identifiers
- **AND** current ownership, activity, institution, staff profile, and capability are rechecked on every request

#### Scenario: Ownership or actor state is revoked after page load
- **GIVEN** Studio was rendered for an actor whose profile, program assignment, department ownership, institution, capability, or resource activity subsequently changes
- **WHEN** the actor performs a read, preview, write, or retries a command using a previously loaded actor object
- **THEN** the server re-resolves current authorization and denies access that is no longer valid
- **AND** the denial does not disclose protected content or create a revision, publication, activation, or audit receipt claiming success

#### Scenario: Guidance and designated Test Administrator configuration access
- **GIVEN** current Guidance or a currently designated Test Administrator has the operation capability within their institution and selected academic year/semester
- **WHEN** the actor opens or edits program configuration
- **THEN** the server exposes only currently authorized program data and separately checked edit, publish, live-use and restore actions
- **AND** Test Administration remains the canonical delegated capability set, not an invented permanent role or a legacy middleware bypass
- **AND** existing import, assessment-catalog, runtime and instrument controls remain independently restricted

#### Scenario: Registrar quota grant does not grant benchmark access
- **GIVEN** a Registrar has an explicit quota read/history/discussion grant
- **WHEN** the Registrar requests benchmark Studio, benchmark preview, draft history, or benchmark publication/activation
- **THEN** the server denies the request without exposing benchmark configuration or inference contexts

#### Scenario: Studio has no authorized cycle or program
- **GIVEN** an authorized actor has no active cycle or no programs in their current scope, or the selected program has no active set or saved draft
- **WHEN** the actor opens Studio or selects the empty program context
- **THEN** the page shows a concise empty state identifying the missing prerequisite and only the next action permitted to that actor
- **AND** it does not substitute another program, fabricate a benchmark, broaden scope, or create draft/published/activation state

#### Scenario: Read-only and dirty editor states remain explicit
- **GIVEN** an actor may read a scoped benchmark but cannot edit it, or an authorized editor has unsaved changes
- **WHEN** Studio renders the calibration controls
- **THEN** read-only fields and unavailable actions are visibly non-editable, while dirty/saving/saved state is explicit for the editor
- **AND** validation, save/conflict, revoked-scope, and other errors preserve the editor's input and disclose no out-of-scope content

### Requirement: GF-GOV-BENCH-02 — Shared Versioned Program-Cycle Benchmark Drafts
The system MUST persist collaborative benchmark drafts and append-only revisions scoped to a required institution, program, and academic cycle. A draft revision MUST identify its base published-set identity, feature-schema identity/digest, canonical five-tier content, version, predecessor, actor, old/new diff, reason, timestamp, and stable command receipt identity. Draft writes MUST NOT change published sets, active cycle bindings, evaluation snapshots, applicant state, quotas, or admissions decisions.

#### Scenario: Save an authorized program draft
- **GIVEN** an authorized assigned Program Head, current Dean, Guidance or designated Test Administrator has a draft at version V and submits valid edits with expected version V, a non-empty reason and a stable idempotency key
- **WHEN** the Save Program Benchmark Draft Action commits
- **THEN** the system serializes the draft root, appends exactly one revision with actor, old/new diff, reason, timestamp, predecessor, and incremented version, and returns its durable receipt
- **AND** no published set or active benchmark changes

#### Scenario: Two editors submit from the same version
- **GIVEN** two authorized editors loaded version V and the first edit commits as version V+1
- **WHEN** the second editor submits expected version V
- **THEN** the command conflicts and returns the current version and diff sufficient for the editor to reconcile
- **AND** the editor's unsaved input is preserved for correction
- **AND** no last-write-wins replacement, speculative merge, or extra revision/audit record occurs

#### Scenario: Retry a committed draft command
- **GIVEN** a draft command committed with a stable key bound to actor, command, aggregate, and canonical payload
- **WHEN** the same currently authorized actor retries that exact command
- **THEN** the system returns the original receipt without another revision or audit event
- **AND** if the key is reused with a changed actor/command/aggregate/payload, the system returns a conflict rather than applying or misreporting the command
- **AND** current authorization is checked before replay details are disclosed

#### Scenario: Payload attempts to smuggle another program or governance fields
- **GIVEN** an editor may change only authorized benchmark cells for program P
- **WHEN** a request includes another program, institution, cycle, feature definition, catalog field, schema, publication status, activation pointer, or other server-owned state in its payload
- **THEN** the Action rejects the invalid payload rather than accepting, ignoring, or applying those fields
- **AND** no revision, publication, activation, audit-success receipt, or unrelated aggregate mutation is created

#### Scenario: Feature schema changes after a draft was based
- **GIVEN** a saved draft references feature schema S and the authoritative schema has changed incompatibly
- **WHEN** an editor attempts to save, preview, publish, or activate that draft
- **THEN** the system identifies the changed schema and requires explicit authorized rebase/review before the draft can be used as current content
- **AND** it does not silently convert, relabel, or reinterpret stored values

#### Scenario: Save conflict refresh preserves the working copy through a compatible rebase
- **GIVEN** an authorized editor has saved draft revision R and made additional unsaved changes, and another authorized command activates a compatible successor set N
- **WHEN** saving the working copy conflicts because the published base changed
- **THEN** the Studio refreshes the currently authorized active-set and draft identities while preserving the unsaved content and the version from which it was edited
- **AND** it exposes Compare and Rebase only when the latest saved revision is still R, N passes integrity checks, and R's exact feature schema is a prefix of N's schema
- **WHEN** the editor explicitly rebases
- **THEN** one append-only rebase revision copies the saved content onto N, the editor's local-only changes are reapplied to a separate unsaved working copy, and an exact comparison is available before ordinary Save
- **AND** Save, rebase, comparison, and recovered edits do not publish or activate a benchmark set

#### Scenario: Collaborator, schema, or integrity changes block automatic rebase
- **GIVEN** another editor has advanced the draft, the current schema is not a compatible successor, or a pinned set fails its integrity check
- **WHEN** the conflicted editor refreshes recovery state
- **THEN** the unsaved working copy remains intact and the Studio identifies the changed draft, incompatible schema, or integrity hold
- **AND** ordinary Rebase is unavailable until an authorized exact review resolves the applicable condition

#### Scenario: The benchmark badge distinguishes stale base from schema incompatibility
- **GIVEN** a saved draft pins an intact canonical schema that is an exact prefix of an intact newly active successor
- **WHEN** Studio projects the benchmark state
- **THEN** the badge identifies that a newer published base is active and explicit rebase is available, rather than reporting a schema change
- **AND** a genuinely incompatible schema remains a schema conflict with ordinary rebase unavailable

#### Scenario: Exact Save retry remains valid after later activation
- **GIVEN** a Save committed but its response was lost, and a later authorized operation activated a successor set
- **WHEN** the same authorized actor retries the exact Save payload and idempotency key
- **THEN** the original revision receipt is returned without another revision, version increment, or audit event
- **AND** changed-payload reuse still conflicts, while fresh authorization and pinned-source integrity checks remain mandatory

#### Scenario: Unknown Rebase outcome exposes only exact retry
- **GIVEN** a Rebase may have committed but its response was lost
- **WHEN** the editor retries
- **THEN** the Studio resubmits the original Rebase payload and idempotency key and returns the original receipt without a duplicate revision
- **AND** other writes remain blocked until that exact outcome is resolved

#### Scenario: Restore a historical draft revision
- **GIVEN** an actor is currently authorized for the program and selects historical revision R with the current expected version and a required reason
- **WHEN** the explicit restore command succeeds
- **THEN** it appends a new revision whose content is restored from R and whose provenance identifies R
- **AND** previous revisions remain unchanged and live publication/activation remain unchanged
- **AND** stale expected version, invalid scope, or unauthorized replay produces a conflict/denial with no new state

#### Scenario: UI distinguishes draft and live content
- **GIVEN** the Studio contains an active published set and a saved draft revision
- **WHEN** an editor views or saves calibration changes
- **THEN** the UI identifies the active set and draft revision separately and labels the save action `Save draft`
- **AND** saving never silently publishes or activates; only current Guidance/designated TA publication authority exposes or executes benchmark publication, while separately checked live-use/restore authority remains independent
- **AND** read-only users can inspect only their authorized program comparisons and cannot edit or invoke restricted controls

### Requirement: GF-GOV-BENCH-03 — Catalog-Bound Five-Tier Content and Dynamic Feature Semantics
New benchmark drafts, published successors and evaluation payloads MUST use an explicit aptitude-plus-GWA feature contract containing only currently approved aptitude measures and GWA. The five-tier profile contract—Honors, Regular, Cutoff (Tier 3), Cross-Strand (Tier 4), and Negative (Tier 5)—and positive target 1 for Tiers 1–4 / negative target 0 for Tier 5 remain. Tier 3 is the authoritative cutoff; tiers and exemplar labels MUST NOT be represented as applicant outcomes or psychometric equivalences. New inference MUST NOT author, bind, accept or consume subject-grade features, subject grades, Strand or RIASEC activity data. Strand/RIASEC remain separate advisory data and MUST NOT establish admission eligibility. Existing source units, missingness, and unsupported-feature rejection remain explicit; new schema contracts MUST reject incompatible broad inputs rather than silently ignore them. Historical broad sets, revisions and snapshots retain their original identities and displays and MUST NOT be rewritten or reevaluated. The system MUST NOT infer percentiles from raw scores, invent campus mappings, substitute missing values, or resolve unverified display labels without evidence.

#### Scenario: Validate current catalog feature keys and units
- **GIVEN** a draft or preview references aptitude feature keys
- **WHEN** the server validates or evaluates the content
- **THEN** every key, unit, and value shape is checked against the active catalog and pinned schema identity
- **AND** unknown, inactive, mismatched-unit, cross-institution, or unsupported features are rejected with actionable validation feedback
- **AND** catalog definitions cannot be changed through benchmark payloads

#### Scenario: Preserve real missingness
- **GIVEN** an evaluation input omits a feature or supplies an explicitly missing value allowed by its definition
- **WHEN** the server evaluates the input
- **THEN** it preserves and reports that missingness according to the selected provider contract
- **AND** it does not silently impute a score, zero, percentile, or synthetic penalty

#### Scenario: Apply Tier 3 cutoff semantics
- **GIVEN** a valid five-tier benchmark is evaluated or displayed
- **WHEN** the application compares an input with the benchmark
- **THEN** the minimum cutoff comparison uses Tier 3, not Tier 4
- **AND** the display preserves the catalog's established labels and units and presents the result as advisory compatibility information, not an admission decision

#### Scenario: Unverified label or campus mapping
- **GIVEN** the required instrument evidence for a display-label mapping or campus/program mapping is unavailable
- **WHEN** an editor or reviewer encounters the unresolved mapping
- **THEN** the system records/presents it as unresolved and does not create a fabricated mapping, seed it as authentic, or silently pin the inherited label as psychometric fact

### Requirement: GF-GOV-BENCH-04 — Exact-Manifest Immutable Benchmark Publication
Only current Guidance or a currently designated Test Administrator with the GF-21 publication capability and institution/year/program authority MAY publish reviewed benchmark drafts as an immutable full set. PH/Dean assignment, draft authority, inherited publication helper grants or stale explicit grants MUST NOT independently authorize publication. A PH/Dean who separately holds genuine current Guidance/TA authority MAY publish only through that separately verified authority. Publication MUST bind exact revisions, current base/schema, institution/year/program scope, a complete retained-program manifest, canonical digests, actor, reason and replay receipt. Every changed program MUST be authorized; unchanged programs MUST remain identical to the latest pinned base. Programs MUST NOT be silently omitted; exclusions require an independently approved catalog-retirement manifest and immutable historical evidence. Supported writes MUST NOT alter published content or children. GF-GOV-BENCH-05 activation and draft restoration, note sharing, quota, discussion, case and catalogue authority remain separately checked and are not narrowed by this publication-only correction.

#### Scenario: Publish the reviewed exact manifest
- **GIVEN** an authorized scoped publisher reviews specific draft revisions, current base, schema and the complete retained-program manifest
- **WHEN** the publication Action executes with current authorization and an unchanged reviewed context
- **THEN** it validates every included program, institution, cycle, feature binding, five-tier payload, and canonical digest
- **AND** creates an immutable published set tied to the exact manifest and revision identities with predecessor, actor, reason, and receipt
- **AND** carries unchanged programs from the pinned base set

#### Scenario: Draft or base changes after review
- **GIVEN** the draft revision, base set, feature schema, or manifest changes after review and before publication
- **WHEN** the scoped publisher attempts to publish the reviewed content
- **THEN** publication conflicts and requires a new review of the exact current context
- **AND** no published set is created from a different or implicitly latest revision

#### Scenario: Partial edit cannot drop programs
- **GIVEN** a published base set contains programs P and Q and the reviewed draft changes only P
- **WHEN** the authorized actor publishes the full set for its scoped change
- **THEN** the resulting exact manifest includes the reviewed content for P and the unchanged pinned-base content for Q
- **AND** the operation rejects a manifest that omits Q or contains unauthorized/inconsistent programs

#### Scenario: Detect published content tampering
- **GIVEN** a published set or child content no longer matches its stored canonical digest or manifest
- **WHEN** the set is read for preview, publication lineage, or activation
- **THEN** the system fails closed with an integrity error and does not use, activate, repair, or rewrite the content as if valid
- **AND** any audit-chain evidence is described as tamper-evident where supported, not as a cryptographic individual signature

#### Scenario: Academic draft authority cannot publish any benchmark field
- **GIVEN** an assigned PH or current owning Dean may edit program P but has no separate current Guidance/TA publication authority
- **WHEN** the actor submits a direct Action, HTTP request, alternate import path or publication replay for a supported aptitude/GWA draft, or attempts to introduce a subject/RIASEC model input
- **THEN** publication is denied before immutable set creation or protected receipt disclosure, even if an old helper or explicit publication grant remains
- **AND** the valid saved draft remains available to authorized editors; no field-specific exam read-only rule is introduced

#### Scenario: Current Guidance or designated TA publishes academic contributions
- **GIVEN** current Guidance/TA reviews exact authorized PH/Dean-authored revisions for P against the latest base containing P and Q
- **WHEN** the exact-manifest publication commits
- **THEN** it publishes the reviewed P content, carries Q unchanged and records both revision authorship and accountable publisher
- **AND** publishing is the review acceptance action, not a new mandatory PH -> Dean -> Guidance endorsement queue or implicit live activation

#### Scenario: Revoked publisher and separately designated academic actor
- **GIVEN** publication authority is re-resolved from current GF-21 state, including the canonical Guidance/TA designation
- **WHEN** a revoked designation retries publication, or an academic actor with a separate current designation publishes
- **THEN** the revoked path denies before replay disclosure, while the separately designated path succeeds only within its genuine operation and institution/year/program authority
- **AND** the cutover removes obsolete academic publication helper/grant paths without resetting unrelated grants, historical receipts or academic draft access

### Requirement: GF-GOV-BENCH-05 — Separate Expected-Current Benchmark Activation and Trusted Import Paths
Publication and activation MUST remain separate explicit commands. A currently authorized scoped editor—Guidance/designated TA, current Dean or assigned PH—MAY put an exact reviewed published version into use only for changed programs within their current authority. Whole-cycle activation MUST validate the target's delta against the latest active base: unrelated program content cannot change, disappear or revert, and a changed base requires new review rather than a stale whole-set switch. Activation MUST serialize competing changes, verify exact set/schema/content/scope and expected current activation, append immutable history, and bind replay to actor/command/scope/payload. Non-HTTP seed/system callers MUST retain explicit trusted context; null actors, role helpers, request fields or omitted context MUST NOT bypass authority. Reverting a program MUST create a new reviewed successor based on the latest live set, not re-activate an old entire set.

#### Scenario: Activate the reviewed published set
- **GIVEN** a currently authorized scoped editor has reviewed and published set S with digest H for institution I/year C, and the current activation is A
- **WHEN** the actor activates S with expected current activation A and an authorized program delta
- **THEN** the system verifies S, H, I, C, and content integrity, serializes the cycle binding, appends a new activation sequence, and returns an attributable receipt
- **AND** publication alone did not make S active

#### Scenario: Activation changed after the page was reviewed
- **GIVEN** the current activation has changed from A to B after an actor reviewed activation A
- **WHEN** the actor submits activation of S expecting A
- **THEN** the command returns a stale-activation conflict with the current activation identity
- **AND** it does not supersede B or mutate any activation history

#### Scenario: Stable activation replay and changed-payload key reuse
- **GIVEN** an activation command has already committed under a stable key
- **WHEN** the currently authorized actor retries the identical command
- **THEN** the Action returns the original activation receipt without appending a second activation
- **AND** reuse of the key with a different set, digest, cycle, expected current activation, actor, or command conflicts
- **AND** a revoked actor is denied before any receipt details are disclosed

#### Scenario: Direct Action and alternate caller authorization
- **GIVEN** an HTTP controller, importer, auto-activation flow, seeder, or system process invokes publication or activation
- **WHEN** the call reaches the authoritative Action
- **THEN** the Action enforces the same current capability, scope, exact-content, expected-version/current, integrity, and replay rules regardless of adapter
- **AND** HTTP callers cannot claim trusted-system status through request data
- **AND** seed/system execution is accepted only through an explicit non-HTTP trusted context with a server-owned declared purpose and permitted scope
- **AND** null actor/request fields or omitted trusted context do not bypass authorization
- **AND** unauthorized import/auto-activation produces no published set, activation, or success receipt

### Requirement: GF-GOV-BENCH-06 — Evaluation Snapshot Pins Actual Content, Activation, and Backend
Each benchmark evaluation MUST capture the exact input identity, selected draft revision or active activation/set, feature-schema and content digests, and actual backend/fallback provenance from the evaluation that produced the result. The evaluation result and any consultation snapshot MUST carry that identity forward atomically from the provider result; consumers MUST NOT perform a second current-activation lookup and stamp a newer activation onto older evaluated output. Later publication or activation MUST NOT recalculate or rewrite historical evaluation evidence.

#### Scenario: Activation races an in-flight evaluation
- **GIVEN** an evaluation starts against active activation A and activation B commits while provider execution is in progress
- **WHEN** the result from the original evaluation returns
- **THEN** its result and persisted snapshot identify activation A and its exact set/revision/schema/content digests and input identity
- **AND** the system does not reread current activation B to relabel the already computed result
- **AND** subsequent evaluations may identify B without changing the prior snapshot

#### Scenario: Draft preview identity is explicit
- **GIVEN** a user previews a saved draft revision R rather than active content
- **WHEN** the provider returns an evaluation
- **THEN** the result identifies R and its schema/content digests as a draft preview
- **AND** it cannot be persisted as an active evaluation or mutate applicant/admission state

#### Scenario: Activation preserves prior evidence
- **GIVEN** an applicant consultation snapshot records an earlier evaluation and activation
- **WHEN** a newer benchmark is published or activated
- **THEN** the earlier evaluation remains available with its original provenance and values
- **AND** activation causes no implicit reevaluation, applicant decision, selection, quota commitment, release, enrollment, or message

### Requirement: GF-GOV-BENCH-07 — Shared Server-Backed Consultation Playground
The workspace MUST expose one Preview action opening a playground that uses the same read-only TabFM result presentation as the real consultation model panel, not a separate Try sample scores editing tab or local scoring implementation. It MUST evaluate selected active content or an exact saved draft revision through the existing server provider, resolve authorized context server-side, and return request/input/source/revision/set/activation/schema/content/backend identity. The card MUST preserve ranked programs, compatibility indices, named match bands, cutoff comparison, selected-program benchmark comparison, actual score/evidence labels and honest unavailable states. Preview MUST NOT create applicant records, record supplemental evidence, send messages or make consultation decisions; operational controls remain only in the actual authorized consultation. No new engine or dependency is authorized.

#### Scenario: Evaluate active or saved draft content
- **GIVEN** an authorized user selects active content or an explicitly saved draft revision in Studio
- **WHEN** the user submits a preview with the current input and request identity
- **THEN** the server resolves allowed exemplar contexts, validates catalog units and missingness, evaluates through the existing provider, and returns the selected content and request provenance
- **AND** draft preview remains read-only and cannot publish, activate, or persist applicant state

#### Scenario: Browser attempts to supply privileged exemplars
- **GIVEN** a browser submits fabricated exemplars, unrelated program rows, altered feature definitions, or a forged active/draft identity
- **WHEN** the preview endpoint handles the request
- **THEN** the server ignores no invalid authority boundary: it rejects forged content/identity and resolves all permitted data from authorized server state
- **AND** no business state is written

#### Scenario: Input changes while an older request is pending
- **GIVEN** preview request R1 is pending and the user changes the input or selects a different revision, starting R2
- **WHEN** R1 returns after R2 or after the input changed
- **THEN** the UI does not display R1 as current; it cancels or discards the late response by request/input identity
- **AND** any prior output is visibly marked stale until a matching current response arrives
- **AND** the input remains available and no persistent business state changes

#### Scenario: Server preview is unavailable or errors
- **GIVEN** the provider is unavailable or returns an error for the current preview
- **WHEN** the user sees the Studio result area
- **THEN** the UI shows an explicit unavailable/error/fallback state and does not calculate or display a locally fabricated compatibility score
- **AND** calibration input remains available for retry without saving, publishing, activation, quota, or applicant mutations

#### Scenario: Backend disclosure matches actual execution
- **GIVEN** a preview succeeds through an in-process backend, a fallback, a fake/unit-test provider, or the dedicated `tabfm-inference` Python service
- **WHEN** provenance is returned or shown
- **THEN** it names the backend that actually evaluated the request and its fallback reason where applicable
- **AND** a health check, mocked/unit-test result, or fallback response alone MUST NOT be described as actual `tabpfn_pytorch`/Transformer execution
- **AND** a Transformer execution claim requires observed readiness and actual `tabpfn_pytorch` output from the dedicated `tabfm-inference` service plus PHP/Studio end-to-end provenance

#### Scenario: Preview cannot cause an admission outcome
- **GIVEN** a user views a successful or fallback benchmark preview
- **WHEN** the response is rendered or reused in consultation
- **THEN** it is identified as advisory compatibility information only
- **AND** preview creates no admission/rejection, program selection, reservation, enrollment, applicant message, release, or other authoritative decision

### Requirement: GF-GOV-BENCH-08 — Explicit Historical Recovery Without Reinterpreting Published Data
The system MUST offer explicitly authorized recovery of the known historical benchmark schema/tier format into scoped review drafts without rewriting historical sets, stored hashes, activations, or evaluation evidence. Recovery MUST snapshot current source content and provenance and MUST disclose that a historical import payload digest is not validated by the modern canonical digest. It MUST NOT bypass integrity checks for modern sets or treat recovered drafts as verified live benchmarks. Historical Honors High, Regular, Cutoff and Below Cutoff values map respectively to current Honors, Regular, Tier 3 Cutoff and Negative; Cross-Strand cells MUST remain explicitly missing until authored and reviewed.

#### Scenario: Known historical context opens for review
- **GIVEN** a currently authorized actor selects a context whose active source uses the known historical schema and tier layout
- **WHEN** Studio loads
- **THEN** it displays historical recovery provenance and the next permitted recovery action rather than interpreting historical rows as modern tiers
- **AND** the GET creates no recovery, draft, publication, activation, or applicant mutation

#### Scenario: Explicit recovery creates an attributable draft
- **GIVEN** an authorized editor reviews the source identity and submits a reason, expected version, exact source snapshot digest and stable idempotency key
- **WHEN** recovery commits
- **THEN** it appends a scoped draft revision and immutable source snapshot with actor, reason, source/activation identity, stored historical digests and current content digest
- **AND** historical cutoff values appear in Tier 3 while Cross-Strand and other missing source cells remain missing
- **AND** the original source, unused Honors Low row, hashes, activations and evaluation evidence remain unchanged

#### Scenario: Incomplete recovered content is editable but not consumable
- **GIVEN** a recovered draft still lacks required cells
- **WHEN** an editor saves or requests preview/publication
- **THEN** draft save preserves explicit missingness, while preview and publication reject incomplete content with actionable missing-cell information
- **AND** no automatic filling, imputation, local compatibility score or activation occurs

#### Scenario: Scoped publisher creates a complete recovered successor
- **GIVEN** an authorized scoped publisher reviews exact complete retained-program revisions and the pinned source/schema/activation are unchanged
- **WHEN** the actor publishes a complete manifest whose changed programs are within its scope and whose exclusions have independent catalog-retirement approval
- **THEN** a canonical successor preserves retained-program coverage, unchanged program values, immutable historical source and retirement provenance, with new canonical digests
- **AND** live use remains a separate exact-delta command and no old hashes, activations or recorded evaluations are rewritten

#### Scenario: Recovery rejects stale or unauthorized commands
- **GIVEN** source rows, current activation, schema, draft version, actor capability or scope changed after review
- **WHEN** recovery/save/preview/publication or a replay is requested
- **THEN** the command denies or conflicts without creating state or disclosing unauthorized content
- **AND** same-key changed-payload replay conflicts while an identical currently authorized replay returns its original receipt

#### Scenario: Modern integrity failure is not a recovery shortcut
- **GIVEN** a modern benchmark set no longer matches its canonical digests
- **WHEN** the set is opened or submitted for recovery
- **THEN** the system fails closed rather than accepting it as historical content, rehashing it or creating apparently verified recovery evidence

### Requirement: GF-GOV-BENCH-09 — Aptitude and GWA Authoring With Reviewed Exact Model Values
The workspace MUST preserve approved aptitude and GWA authoring in immutable versioned revisions and the five-profile contract. Common-range preparation, where supported by the aptitude/GWA feature definition, MUST follow GF-GOV-BENCH-13 and cannot generate other-strand/negative values or infer score meaning. Subject-grade values and RIASEC activity selections MUST NOT be authored as new inference features. Strand Priority & Career Alignment and RIASEC remain separate advisory data. Existing broad authoring sources remain historical and distinctly identified; no migration may reinterpret them as aptitude-plus-GWA or rewrite them. Exact source units, missingness, provenance, review and separate publication/activation remain mandatory.

#### Scenario: Canonical GWA uses the existing normalized scale contract
- **GIVEN** a new canonical aptitude-plus-GWA benchmark schema is materialized
- **WHEN** its GWA feature is validated and persisted
- **THEN** it identifies `gwa_scale` on the existing normalized 50–100 range produced by `GwaScaleNormalizer`
- **AND** the canonical validator accepts the same schema while unsupported feature keys remain rejected

#### Scenario: Save and reopen exact aptitude/GWA authoring
- **GIVEN** an authorized editor enters supported aptitude/GWA values for a selected program and academic year/semester
- **WHEN** the draft save commits and the editor reopens it
- **THEN** exact authored values and supported ranges are restored with any server-prepared values
- **AND** revisions retain attributable changes, exact replay binding and source provenance without publication or activation

#### Scenario: Historical broad source is preserved, not reinterpreted
- **GIVEN** an immutable source contains subject or RIASEC model inputs under an older schema
- **WHEN** a user views history or a new successor/evaluation is prepared
- **THEN** the old source remains distinctly identified and unchanged
- **AND** the successor uses the explicit aptitude-plus-GWA schema and does not consume, relabel, or silently discard unsupported inputs

#### Scenario: Incomplete or unsupported aptitude/GWA input
- **GIVEN** an entered supported value is missing, malformed, out of bounds, or tied to an unresolved unit
- **WHEN** an editor saves, previews, or publishes it
- **THEN** draft save follows the explicit missingness contract and consumption rejects invalid or required-missing values with actionable feedback
- **AND** no subject/RIASEC inference input or substituted value is introduced

#### Scenario: Server and HTTP authoring share the same contract
- **GIVEN** a payload includes unknown features, subject-grade keys, RIASEC activity inputs, invalid precision, or server-owned fields
- **WHEN** it reaches a direct Action or HTTP adapter
- **THEN** the command rejects the unsupported shape without creating a revision or changing published/active state

#### Scenario: Restore or rebase keeps exact supported provenance
- **GIVEN** an authorized editor restores or rebases a revision against an explicitly compatible aptitude-plus-GWA schema
- **WHEN** the command succeeds
- **THEN** supported values and provenance remain attached to the new revision
- **AND** historical broad inputs are not converted, silently omitted from their source, or treated as current inference content

#### Scenario: Save and next requires a confirmed save
- **GIVEN** an editor changes benchmark values and selects Save and next
- **WHEN** the save succeeds
- **THEN** the UI advances only after the exact draft revision receipt is confirmed
- **AND** invalid, denied, stale or uncertain outcomes retain entered values and current context

#### Scenario: Other tools are advisory and opened directly
- **GIVEN** an authorized user opens Decision Support
- **WHEN** ML Engine & Other Tools is selected
- **THEN** Program benchmarks and its current TabFM badge appear, followed by `Other tools` with Strand Priority & Career Alignment
- **AND** each existing editor opens directly without an engine-selection/detail page or model placeholder
### Requirement: GF-GOV-BENCH-10 — Scoped Editing Availability and Safe Catalog Disposition
Otherwise-authorized benchmark editors MUST be able to create and save explicit incomplete drafts for verified offered programs even when no program exemplars exist in the current set. Reads MUST NOT create drafts; new rows MUST begin explicitly missing rather than borrowing scores or manufacturing ranges. Active or explicitly planned academic-year configuration MUST NOT be disabled solely because an admission/calendar closing date passed; truly archived years remain read-only with explicit copy/review for new work. Catalog removal MUST be separately authorized and source-reviewed, preserve linked records and old benchmark evidence, and prevent seed/import paths from silently re-offering retired entries.

#### Scenario: Valid program has no benchmark examples
- **GIVEN** a currently authorized editor opens an offered Tagudin undergraduate program with no existing examples or draft
- **WHEN** the editor explicitly starts and saves benchmarks
- **THEN** a scoped draft uses the approved current feature schema and explicit missing cells with version/reason/replay/audit
- **AND** missing values block consumption/live use, not entry or incomplete draft save

#### Scenario: Active configuration survives a passed closing date
- **GIVEN** the selected year remains active or explicitly planned and the actor has current scope and edit capability
- **WHEN** a calendar/admission close date passes
- **THEN** benchmark configuration remains editable while admission-window and genuinely archived-year protections remain independent

#### Scenario: Uneditable does not mean dummy
- **GIVEN** a program cannot be edited due to scope, source coverage, missing draft, schema or lifecycle state
- **WHEN** catalog reconciliation runs
- **THEN** it classifies the cause rather than deleting the program as synthetic
- **AND** official campus/award/major evidence and catalog-owner approval govern active-offering changes

#### Scenario: Retired programs preserve history and operating records
- **GIVEN** a reviewed catalog disposition excludes an entry from new Tagudin undergraduate offerings and historical applicants/exemplars reference it
- **WHEN** an authorized retirement cut is applied
- **THEN** current offering/benchmark picker behavior changes without deletion, automatic reassignment, lost case access, rewritten historical sets or a deadlocked recovery manifest
- **AND** an explicit retirement manifest accounts for exclusion from future datasets

### Requirement: GF-GOV-BENCH-11 — Canonical Decision Support Workspace and Honest Scoped Cues
Canonical Decision Support MUST be served at `/setup/decision-support`; replace prior page entries and all in-repository callers while retaining existing scoped governance JSON/POST route identities. The page MUST use scoped governance projection, never institution-wide catalog-dashboard data. Resolve authorized program/year context once and preserve selected tab/tool/note plus the exact allowlisted Release Day return destination. Present tabs `ML Engine & Other Tools`, `Advising Notes`, and `Discussion`. The first tab MUST show Program benchmarks with the current TabFM badge, followed by `Other tools` containing the existing Strand Priority & Career Alignment editor. Open existing editors directly: no engine-selection/detail page or model placeholder. View changes MUST preserve the full draft, dirty state, and pending-command identity; scope/navigation changes retain existing dirty/pending guards. Editing revision and in-use version remain distinct. Optional details/history use progressive disclosure, errors remain actionable, and success feedback is brief. Badges MUST come from fresh authorized selected-scope queries and MUST NOT fabricate readiness, convert missingness to zero, expose cross-scope counts or duplicate notification-inbox authority. Benchmark-specific details MUST NOT occupy unrelated notes/discussion content. Familiar icons MUST have accessible names, visible keyboard focus, hover/focus help where needed and usable touch targets; consequential Save/Share/Publish/Put in use controls MUST retain text, and state MUST NOT rely on colour alone.

#### Scenario: Editing is direct and secondary content stays secondary
- **GIVEN** an authorized actor opens a selected program/year
- **WHEN** Benchmarks is selected
- **THEN** it opens directly into the selected range band, with other bands reachable in one action and optional fields/history progressively disclosed
- **AND** dirty values survive local band/tab/Preview switching while actual scope/navigation and pending-command guards remain

#### Scenario: Selected context is compact but remains changeable
- **GIVEN** the actor has selected an authorized programme/year, or follows an unscoped direct Studio entry
- **WHEN** the workspace renders or Change context is requested
- **THEN** a selected editor displays one context line and no duplicate programme/year header/form, while unscoped entry or Change opens the chooser in the same shallow surface
- **AND** genuine scope change respects dirty/pending guards; cancellation preserves current input and unknown-outcome retries keep their original payload/key

#### Scenario: Success and unrelated warnings do not dominate another task
- **GIVEN** a draft save succeeded or a benchmark-specific blocker exists
- **WHEN** staff continue editing or switch to notes/discussion
- **THEN** success uses brief accessible feedback with retained draft/live cues, and benchmark details remain in their affected section/tab
- **AND** persistent scope, conflict and unknown-command outcomes are not hidden as transient success messages

#### Scenario: Benchmark badge reports actionable incompleteness
- **GIVEN** selected content lacks required values, contains a partial authored range or has an unusable/schema-conflicted source
- **WHEN** the Benchmarks tab is rendered
- **THEN** its badge describes the actual source/validation state and opens the corresponding details without making all fields read-only
- **AND** unknown/integrity error is not mislabeled as complete or merely a missing draft

#### Scenario: Empty optional notes are not a blocker
- **GIVEN** there are zero authorized notes, or only unshared drafts, in the selected scope
- **WHEN** Advising notes is rendered
- **THEN** it shows a neutral empty cue or a drafts cue respectively, without blocking benchmark editing or pretending advising content exists

### Requirement: GF-GOV-BENCH-12 — Consultation Visualization Preservation
Consultation and Preview MUST share one result-view component with ranked program selection, actual 0–100 compatibility indices, readable match-level labels and cutoff status, and supported comparison axes derived only from approved aptitude evidence plus GWA where defined by the current result contract. Missing or unmapped values MUST remain visibly unmeasured; the chart MUST NOT draw them as zero deficits or claim percentile/scientific equivalence from numeric range alone. Strand/RIASEC and historical broad-schema features MUST NOT be presented as current inference axes. A non-evaluated model MUST retain a recognizable card with its exact unavailable/readiness reason rather than a generic vanished chart/result. Existing consultation decisions, referrals, pools/quotas, private threads, lookup/QR and mobile layout remain intact and separately authorized; removed subject-grade input controls are not restored.

#### Scenario: Program selection updates the shared comparison
- **GIVEN** the server returns an evaluated result with supported comparison data
- **WHEN** staff selects another ranked program in consultation or the playground
- **THEN** the same view updates that program's chart overlay, cutoff and named band using the exact returned data
- **AND** it does not compute an alternate client score

#### Scenario: Missing results remain understandable
- **GIVEN** results are unavailable, benchmarks need review, or some chart axes are missing/unmapped
- **WHEN** the model card renders
- **THEN** it explains the actual state and retains available authorized evidence without a fabricated index, low-match classification or zero-filled polygon
- **AND** preview cannot invoke operational evidence capture or applicant decisions



### Requirement: GF-GOV-BENCH-13 — One-Range Preparation Without Changing Profile Semantics
Authorized draft editors MUST be able to enter one confirmed common numeric reference interval per approved feature, with separate profile ranges available as finer refinement. Only an explicit Prepare model examples action MAY propose copying that interval into the three main authored ranges, preparing tier 3 from its lower endpoint, tier 2 from its midpoint at existing two-decimal precision and tier 1 from its upper endpoint. A review MUST show original and proposed affected ranges/model cells and the lower cell's actual cutoff-check use before explicit acceptance into the working draft. Preparation MUST NOT persist until the ordinary versioned Save, overwrite existing values by view switching, divide the interval into invented disjoint admission bands, infer units/percentiles/empirical Honors categories, or generate missing features/Other-strand/Negative profiles. Exact shared interval, preparation provenance, accepted per-profile ranges and manual overrides MUST survive save/reopen/restore/rebase and canonical replay. It MUST preserve existing valid authoring-version history and require explicit compatible metadata/schema migration rather than rewriting old revisions.

#### Scenario: One entered interval prepares reviewed points rather than bands
- **GIVEN** an authorized editor enters the confirmed interval 79–100 for one numeric feature
- **WHEN** Prepare is opened
- **THEN** the proposal shows lower 79, middle 89.5 and upper 100 with their exact target cells and cutoff meaning
- **AND** no draft revision, new admission band, additional evidence, other feature value, publication or activation is created before acceptance and ordinary Save

#### Scenario: Existing values are not silently replaced
- **GIVEN** separate saved profile values already exist or the working draft is dirty
- **WHEN** the editor switches between common/separate/focus views, cancels review or accepts preparation
- **THEN** view switching/cancellation preserves all values, while acceptance applies only the explicitly reviewed affected cells to the working copy
- **AND** any overlapping pending write keeps its exact payload/key and prevents a different preparation from masquerading as its retry

#### Scenario: Incomplete and unsupported intervals remain explicit
- **GIVEN** an interval is partial, reversed, out of pinned bounds, has invalid precision or an unconfirmed unit
- **WHEN** preparation, draft save or consumption is attempted
- **THEN** invalid preparation rejects without substituted values; incomplete drafts remain saveable only under existing missingness rules and consumption still rejects required missing/partial content
- **AND** a numeric interval alone is never treated as empirical validity, normalization or an admission outcome

#### Scenario: Accepted preparation and advanced overrides remain attributable
- **GIVEN** common-range preparation is accepted and an authorized editor refines one separate profile
- **WHEN** Save/reopen/restore/rebase or exact replay occurs
- **THEN** the exact interval, accepted ranges/model cells and explicit override are retained in revision content/diffs with existing actor/version/reason/source/receipt provenance
- **AND** the five-profile targets and explicit Other-strand/Negative requirements remain unchanged

### Requirement: GF-GOV-BENCH-14 — Section-Aware Version Comparison
Studio MUST provide concise selected-scope section change indicators and an on-demand paired comparison of an exact saved draft revision, or an explicitly labelled unsaved working copy, against the current in-use immutable set by default. An actor MAY select another currently authorized published baseline, whose identity and Published/not-in-use state MUST remain explicit. Comparison MUST distinguish edits since last Save from saved differences versus in-use content, and MUST compare aptitude/GWA authored ranges, resulting current model cells, advisory Strand/RIASEC metadata, historical-source identity and other persisted review metadata without treating advisory or historical values as current inference features. Added/removed/missing/unchanged values MUST remain distinguishable; missing MUST NOT become zero, and a range change MUST NOT disappear because its prepared point is unchanged. Incompatible units/schema/source versions MUST be identified as not directly comparable rather than silently converted. Mobile MUST present readable paired stacked values. Comparison is read-only, scope-filtered before serialization and MUST NOT merge/save/restore/publish/activate or discard input.

#### Scenario: Range changes without a model-point change
- **GIVEN** an authorized draft's range endpoints differ from its baseline but the prepared midpoint is unchanged
- **WHEN** the section cue or Changed only comparison renders
- **THEN** it includes the authored range difference and identifies the unchanged model point separately
- **AND** it does not claim no changes merely because one derived value matches

#### Scenario: Unsaved input and a different published baseline
- **GIVEN** a saved draft differs from live content and the editor makes additional unsaved changes
- **WHEN** Compare opens or another authorized published baseline is selected
- **THEN** it names both source identities and clearly distinguishes saved draft from working-copy values and Published/not-in-use from In use
- **AND** closing comparison or changing baseline preserves dirty input and performs no command

#### Scenario: Current base or schema changes during comparison
- **GIVEN** another authorized actor changes the live base or schema after the comparison loaded
- **WHEN** data refreshes or publication is attempted
- **THEN** old compared identities remain explicit, incompatible cells are marked not comparable and a stale publication requires new review
- **AND** no implicit reconciliation or sibling rollback occurs

#### Scenario: Narrow comparison cannot disclose a sibling programme
- **GIVEN** a PH/Dean may read P but not Q and a full set contains both
- **WHEN** comparison, history or baseline data is requested through UI or a forged direct request
- **THEN** only authorized P definitions/cells/diffs are returned and unsupported Q identifiers are denied
- **AND** keyboard/mobile presentation retains paired labels without page-level horizontal overflow

### Requirement: GF-GOV-BENCH-15 — Historical Subject-Evidence Preservation
Subject authoring, binding and live subject-grade input controls/paths are outside this cut and MUST NOT be implemented for new inference. This requires removing the prior optional subject authoring and live subject-grade capture/input path; it does not authorize deletion or rewriting of stored applicant evidence or historical broad benchmark sources. Existing records, snapshots and displays remain under their original schema, identity, source provenance and privacy rules; new evaluations use only the explicit aptitude-plus-GWA contract in GF-GOV-BENCH-03. A legacy subject value MUST NOT be silently converted, relabelled, ignored under a falsely compatible schema, or used to trigger automatic reevaluation. Historical subject evidence may remain visible as historical evidence under existing case authorization.

#### Scenario: Historical subject evidence remains attributable
- **GIVEN** a case or immutable benchmark source contains subject-grade evidence under a prior broad schema
- **WHEN** authorized staff view the historical record or a new aptitude-plus-GWA successor is created
- **THEN** historical source/value/provenance remains unchanged and distinctly identified
- **AND** the successor/evaluation does not consume the old subject value or cause automatic case reevaluation

#### Scenario: New subject feature is not accepted as inference input
- **GIVEN** a draft, publication, preview or evaluation request declares a subject-grade model feature
- **WHEN** the new aptitude-plus-GWA contract validates it
- **THEN** the unsupported feature is rejected explicitly rather than silently ignored or admitted under a widened schema
- **AND** no historical source, applicant evidence, snapshot or published set is rewritten

### Requirement: GF-GOV-BENCH-16 — RIASEC and Strand Data Remain Separate Advisory Tools
Strand Priority & Career Alignment, RIASEC activity selections, applicant preferences and existing recorded activities remain separate advisory data; they MUST NOT be benchmark inference features, evaluation payloads or admission eligibility. This cut MUST NOT add a model mapping from RIASEC groups/activities to inference flags. Existing historical activity selections, model flags and snapshots remain distinctly identified under their original provenance and MUST NOT be rewritten or automatically reevaluated. The existing Strand Priority & Career Alignment tool remains accessible as an independently authorized advisory tool under `Other tools`; its editorial capabilities are not inference authority.

#### Scenario: Advisory activity data is not sent to inference
- **GIVEN** a program or applicant record contains Strand/RIASEC advisory data
- **WHEN** a new aptitude-plus-GWA evaluation is prepared
- **THEN** the advisory data is excluded from inference input and does not affect an admission decision
- **AND** existing advisory and historical evaluation records remain unchanged

#### Scenario: Existing RIASEC history remains viewable as historical data
- **GIVEN** an authorized user opens a prior source or snapshot containing RIASEC activity/model data
- **WHEN** the historical record is displayed
- **THEN** it retains its original provenance and is distinguished from current inference inputs
- **AND** viewing it does not reevaluate, mutate or relabel the historical record

### Requirement: GF-GOV-BENCH-17 — Contextual Consultation Settings Navigation
The existing consultation header MUST provide one compact accessible Settings chooser linking existing Consultation policy and Admission support destinations, not embedded editors or a new settings application. Each destination MUST be independently projected from current server-authorized capability; the launcher appears only when at least one is authorized. Consultation session-planning authority MUST NOT substitute for benchmark access. Setup MUST retain these destinations grouped without merging business policies. Preserve valid authorized programme/year context and a safe return-to-consultation path where available; forged foreign context and revoked destination authority MUST deny. Opening the chooser is read-only and navigation MUST preserve existing dirty/pending guards and keyboard/mobile focus.

#### Scenario: Academic actor can open only admission-support settings
- **GIVEN** an actor may read scoped admission-support configuration but cannot configure consultation policy
- **WHEN** the chooser renders
- **THEN** it exposes only Admission support and does not grant policy/session-planning access or expose inaccessible destination data
- **AND** the current programme/year is retained only when valid and authorized

#### Scenario: Policy-only actor or revoked destination
- **GIVEN** policy access is allowed without benchmark access, or destination authority is revoked after the chooser loads
- **WHEN** the chooser renders or the destination is requested directly
- **THEN** only permitted rows appear and the current request is freshly denied if authority was revoked
- **AND** the chooser performs no writes and unauthorized context is never substituted silently

#### Scenario: Settings navigation retains pending work safely
- **GIVEN** an evidence/editor command has unsaved input or an unresolved outcome
- **WHEN** staff opens or navigates through Settings
- **THEN** merely opening/closing the chooser preserves the form, while a real leave uses the existing dirty/pending guard and return target
- **AND** labelled keyboard/mobile controls remain usable without hover-only meaning
### Requirement: GF-GOV-BENCH-18 — Explicit Aptitude-Plus-GWA Cutover and Historical Immutability
Every new draft/successor schema and evaluation payload MUST explicitly identify the supported aptitude measures and GWA and MUST reject unsupported broad-schema inputs; it MUST NOT silently ignore keys while claiming compatibility. Earlier broad-schema recovery may be displayed as historical evidence but MUST NOT create a new broad-input inference draft; any new successor requires the explicit current feature contract and preserves the old source. Existing immutable benchmark sets, revisions, publication/activation records, evaluation snapshots and note usages retain their identities, content, provenance and historical display and MUST NOT be rewritten, reset, backfilled or automatically reevaluated by cutover. Historical evidence is not fresh validation of current runtime, catalog or model behavior. Publication and activation remain distinct exact-version operations, and previewing historical evidence MUST NOT infer a new result.

#### Scenario: New inference uses only supported current features
- **GIVEN** an authorized user saves a new draft, creates a successor, or submits a new evaluation
- **WHEN** the feature contract is validated
- **THEN** only approved aptitude measures and GWA are accepted
- **AND** subject-grade and RIASEC-as-input keys fail explicitly without mutation

#### Scenario: Old immutable content remains historical
- **GIVEN** old immutable sources, snapshots, publications, activations or note usages contain broader inputs
- **WHEN** the cutover is applied or the records are read
- **THEN** their identities, content and provenance remain unchanged and clearly historical
- **AND** neither conversion nor automatic reevaluation occurs


### Requirement: GF-GOV-PROGRAM-OVERVIEW — Essential Operational Statistics
The operational program workspace MUST show only three overview statistics: Applicants interested from the current program preference count, Slots taken from the quota commitment count, and For follow-up from the effective pending-review count. A compact quota summary MUST show capacity and remaining places when configured, Not configured otherwise, and any over-capacity warning. It MUST NOT duplicate institutional exam/result/advising stages or claim external enrollment. Existing authorized applicant views, search and setup links MUST remain available. `GF-GOV-PROGRAM-UI` supersedes the earlier strand-filter preservation only; summary sources, applicant membership, scope and domain state MUST remain unchanged.

#### Scenario: Assigned reviewer opens a program
- **GIVEN** an authorized reviewer opens a ready program workspace
- **WHEN** its server-authored dashboard is rendered
- **THEN** exactly the three essential overview statistics use that program's current values
- **AND** filtering candidate lists does not change those dashboard totals

#### Scenario: Quota is absent or exceeded
- **GIVEN** the current program has no configured quota or commitments above capacity
- **WHEN** the summary is rendered
- **THEN** an absent quota shows Not configured without a misleading zero availability
- **AND** an exceeded quota retains its explicit over-capacity warning without changing commitments

### Requirement: GF-GOV-PROGRAM-UI — Familiar Language, Compact Printing and Useful List Sorting

The existing Program Head/Dean workspace MUST use the exact visible mapping in design §21.1: Interested applicants, Confirmed program choice, Follow-up and Cleared for enrollment views; Program connection and Application progress headings; unambiguous application/result/advising/choice labels; and Follow-up wording for its pending/cleared/outcome controls. Internal enums, commands, applicant membership and underlying permissions MUST NOT change merely to rename the interface. Interested and confirmed-choice views MAY overlap as before. A preference-only summary MUST NOT be represented as necessarily equal to the preference-plus-Guidance-options view. Clearing a follow-up MUST NOT imply admission clearance; Cleared for enrollment MUST mean current program-specific confirmed admission clearance, never external enrollment.

The program title MUST occupy a full-width wrapping row with a separate wrapping action row. The existing print slot MUST use a compact icon-plus-Print trigger; zero/one/multiple template behavior, exact template identities/names inside the chooser/manager, selected context, permissions and generated artifacts MUST remain unchanged. These local changes MUST NOT redesign shared headers or print controls on unrelated pages.

Supported table columns MUST use accessible sortable headers; the card/narrow-display sort control MUST expose only fields meaningful to the active view. Design §21.3 defines the exact per-view allowlist. Header and dropdown MUST share one state and the existing scoped query MUST authoritatively order rows; duplicate client ordering MUST be removed. Sorting MUST preserve active view, program/year and search; unsupported fields MUST normalize visibly to Name ascending. Dates MUST sort chronologically, missing values MUST stay last in both directions and ties MUST be deterministic. Alphabetical progress/status ordering MUST use visible wording, not pretend to define lifecycle precedence. Do not add protected fields or fictional score aggregates to support sorting.

Remove this workspace's desktop/mobile strand filter and Query/DTO strand-filter path, including stale bookmarked query values, while preserving stored SHS-strand data and authorized profile facts. General search and other offices' strand controls remain unchanged. Tables MUST have consistent alignment/padding, readable names/statuses, and only bounded local overflow when needed; the Upcoming view's empty Basis and repeated Stage columns MUST be removed.

#### Scenario: Program Head and Dean read the same facts in familiar language
- **GIVEN** an assigned PH or current owning Dean opens the authorized program
- **WHEN** overview, tabs, applicant rows and follow-up outcomes are rendered
- **THEN** they use design §21.1's wording, with Follow-up rather than academic-review UI labels
- **AND** enum identities, count sources, allowed rows, outcome authority and current-clearance truth remain unchanged

#### Scenario: Print no longer squeezes a tablet title
- **GIVEN** a long program name and zero, one or several authorized mounted templates
- **WHEN** the workspace opens at 768, 820 or 1024px
- **THEN** the full program name wraps on its own row without clipping or overlap
- **AND** a compact Print trigger is absent for zero templates, opens the existing manager for one, or opens the existing chooser for several
- **AND** full document identity and print scope remain available without changing the generated document

#### Scenario: Visible columns provide consistent bidirectional sorting
- **GIVEN** records with differing names/references/progress or confirmation dates in the applicable view
- **WHEN** the user sorts an enabled header or its equivalent compact control
- **THEN** the actual displayed records follow the selected field/direction and both controls expose the same state
- **AND** search, active view and authorized program/year are retained
- **AND** missing/equal values use last-position and deterministic tie rules without mutating source arrays

#### Scenario: A tab cannot retain a meaningless sort
- **GIVEN** Follow-up is sorted by Date opened
- **WHEN** the user opens Confirmed program choice
- **THEN** sorting normalizes to Name ascending and unsupported GWA/Score/Date opened choices are not presented
- **AND** no extra applicant facts or cross-program rows are projected to support sorting

#### Scenario: Removing strand controls does not leave hidden exclusions
- **GIVEN** an old program URL contains `strand=BSIT` or another strand filter
- **WHEN** the authorized workspace is opened
- **THEN** the obsolete parameter does not exclude applicants and no Strand selector is rendered
- **AND** stored SHS-strand values, authorized profile display, general search and other workspaces remain unchanged

#### Scenario: Responsive presentation and denied states remain usable
- **GIVEN** populated/empty or denied data at 390, 768, 820, 1024 and 1440px
- **WHEN** the user reads, searches, sorts, changes tabs or opens/closes Print
- **THEN** controls remain keyboard-accessible and the document has no horizontal page overflow
- **AND** any unavoidable table overflow is contained locally with readable names and progress labels
- **AND** inaccessible data and print actions are not exposed


### Requirement: GF-GOV-BENCH-19 — Reviewed education–program alignment

Program benchmarks MUST be the sole successor authoring surface for separately reviewed SHS strand→program and previous-college course→program relationships, organized within the four selected categories. Every current offered-program × exact SHS Apply-option pair and reviewed previous-course relationship MUST retain unreviewed, reviewed unknown or reviewed value with authorized source/reviewer/time. Existing Other tools career/RIASEC content remains separate; successor relationship authoring MUST NOT be duplicated there. Qualified approval is required for shared meanings, model encoding and source identity. The system MUST NOT infer identity from substrings, unselected preferences or course-title similarity, or conflate TechPro with TVL. Unlisted text remains unchanged and unresolved; ALS is a distinct pathway with non-numeric applicability. Historical facts remain intact.

Successor display labels MUST be **Very strong alignment**, **Strong alignment**, **Moderate alignment** and **Low alignment**, in descending order. Low alignment is not automatically no alignment, a rejection or ineligibility. Unreviewed, reviewed unknown and not applicable remain distinct from all four levels. This wording decision does not approve numeric boundaries or alter historical results.

Founder authorizes a freshly `admission.benchmark.governance.view`-authorized reader of the selected institution, program and cycle to read that institution's active strand/track and previous-college-course identities, versions, labels and source identifiers through the bounded Program Benchmarks source list. This is read-only source selection, not catalog management, source or academic review, benchmark edit, publication, model execution, applicant information, schools or addresses. Catalog-only access does not confer benchmark access. The server MUST freshly authorize the selected scope before returning the list, keep colliding source identities separate and recheck an exact entry and version when writing.

#### Scenario: Benchmark source selection does not grant catalog management
- **GIVEN** a staff member has current benchmark governance-view authority for a program and cycle, but no catalog-management grant
- **WHEN** they open that program's source list
- **THEN** they may read only the authorized institution's active strand/track and previous-course identity fields, with distinct source-qualified collisions
- **AND** they cannot manage catalog entries, see schools or applicant information, review alignment or execute a model by virtue of this read

#### Scenario: Source-list scope is revoked
- **GIVEN** the staff member's program, cycle, institution or benchmark-view authority is no longer current
- **WHEN** they request the source list again
- **THEN** the request is denied before source rows are returned

#### Scenario: Broad current track lacks evidence
- **GIVEN** TECHPRO is recorded and a program has no reviewed specific relationship
- **WHEN** the program's alignment is requested
- **THEN** the system returns unreviewed or reviewed unknown, never TVL-ICT, zero, an eligibility decision or an invented elective

#### Scenario: Catalog membership changes
- **GIVEN** an offered program or Apply strand option is added after policy review
- **WHEN** a successor is reviewed for consumption
- **THEN** the new pair is explicitly unreviewed and cannot silently inherit a relationship

#### Scenario: Transferee previous course is unlisted
- **GIVEN** a transferee's recorded previous course has no reviewed exact identity
- **WHEN** its relationship to a target program is requested
- **THEN** the original text is preserved, no SHS relationship or value is inferred, and successor CMI is unavailable unless an approved missingness contract permits it

#### Scenario: ALS pathway has no strand
- **GIVEN** the current pathway is ALS, including an attempt that retains inactive old strand data
- **WHEN** education alignment is resolved
- **THEN** the system does not consume the inactive strand or invent an equivalent, neutral or low value
- **AND** applicability is distinguished from unreviewed and reviewed unknown; successor CMI is unavailable unless approved model handling permits the exact case

### Requirement: GF-GOV-BENCH-20 — Evidenced benchmark examples

The successor Program benchmarks editor MUST provide four category-first course-specific GWA and six aptitude intervals using exact approved source scales, eight draft-generation weights, and variable-size generated/custom example profiles. Existing five-tier content MUST remain readable only under its predecessor contract. The generator MUST propose coordinated lower/mid/upper numeric positions for each category (12 raw starting candidates) and three coordinated candidates per explicitly requested mixed pattern; education is a separately reviewed categorical relationship with no endpoints. Qualified owners MUST approve the encoding, target y formula, direction, boundary, zero-width, rounding, weighting, missingness and evidence rules; no applicant CMI or live fallback follows from the generator.

#### Scenario: Example alignment is unsupported
- **GIVEN** an example has no evidenced applicable education identity or independently approved alignment assertion
- **WHEN** successor inference is requested
- **THEN** the successor remains unavailable, without inventing the example's value or changing historical rows

#### Scenario: Manual proposal authoring precedes numerical-policy approval
- **GIVEN** an editor has current scoped draft-edit authority and the generator/target/scale policy is not yet approved
- **WHEN** they explicitly add, edit or remove a manual profile with seven finite numeric values and an optional finite decimal target, then save the course draft
- **THEN** the system records stable profile identity and Manual/Unreviewed semantics in an explicitly versioned append-only course revision with the existing expected-version, full-payload receipt and fresh authorization protections
- **AND** unset and zero remain distinct; no normalization, automatic target, academic review, generated origin, inferred education relationship, model execution, publication or activation follows
- **AND** prior revisions remain unchanged; supported same-version Restore and conflict review retain exact content without overwriting unrelated collaborator profiles

#### Scenario: Switching course sections preserves unfinished work
- **GIVEN** an editor has numeric edits, staged education identities, an unfinished manual-profile form or an uncertain command outcome
- **WHEN** they switch between Definitions, Weights, Profiles and History in the same course
- **THEN** all local work and the exact pending payload/key remain intact without a request caused solely by the section switch
- **AND** course Save/Restore cannot silently omit an unfinished profile; explicit add/cancel/discard resolves it before submission
- **AND** no unapproved or nonfunctional generator/review control is presented as completed behavior

#### Scenario: Explicitly authorized synthetic-only generation
- **GIVEN** the local/testing synthetic-generation gate is enabled and a freshly scoped draft editor selects an exact saved revision and explicit software scenarios
- **WHEN** the `synthetic-quarter-v1` preview is requested with m valid mixed patterns
- **THEN** the response retains 12 + 3m coordinated candidate rows and exact source identity/hash, with the declared toy weighted target calculation only where all prerequisites are present
- **AND** missing/unknown/non-applicable/ALS evidence and invalid numerical prerequisites yield null targets with reasons, never zero, clipping or fallback
- **AND** no revision, receipt, model request, publication, activation or applicant state changes before ordinary course Save

#### Scenario: Selected synthetic proposals retain verifiable origin
- **GIVEN** an editor explicitly adds selected preview candidates to the working draft and optionally customizes their ordinary fields
- **WHEN** the course Save commits under current authority and expected version
- **THEN** the server re-derives and verifies new generation provenance, binds the full request to the receipt and atomically appends a v4 revision without overwriting manual/customized profiles
- **AND** forged or changed generation snapshots, duplicate/reused IDs and unsupported transitions fail without partial mutation
- **AND** original values/proposed target/source/rule remain attributable after customization, removal and same-version Restore; earlier v1–v3 bytes and digests remain unchanged
- **AND** disabling generation blocks new preview/addition but not separately authorized historical readback or exact committed receipt replay

#### Scenario: Denied preview retains only protected, paired local recovery
- **GIVEN** selected generated profiles and their exact source/settings selections are staged locally
- **WHEN** a preview is denied and scoped read access is later independently restored
- **THEN** draft content and matching pending-generation selections recover together without exposing content while access is unavailable
- **AND** explicit discard drops both; an uncertain command keeps its original complete payload and key unchanged

#### Scenario: A collaborator retires a locally edited profile
- **GIVEN** the current server revision removed a profile that was edited locally
- **WHEN** the editor reviews the conflict
- **THEN** complete local values remain inspectable and affected identities are named before an explicit discard-only-those-profile-changes disposition
- **AND** that choice preserves unrelated remote/local changes and cannot resurrect a retired UUID or strip generated provenance automatically

#### Scenario: Unsupported precision and combined geometry errors
- **GIVEN** a synthetic source interval is zero-width, reversed or outside the shared numerical precision contract
- **WHEN** the complete candidate batch is previewed
- **THEN** applicable diagnostics coexist, unsupported interpolation/addition is held, and exact server endpoint strings remain inspectable rather than browser-rounded substitutes
- **AND** integer and decimal representations of equal endpoints are numerically zero-width; duplicate diagnostics use the complete immutable preview universe

#### Scenario: Profile presentation is not a course mutation
- **WHEN** an editor searches, filters actual origin or orders profile names
- **THEN** colliding names remain separate identities, unchanged content remains pristine and an unfinished form survives presentation-state restoration
- **AND** no unapproved target ranking, review decision, model execution or implicit Save occurs


### Requirement: GF-GOV-BENCH-21 — Single neural-derived CMI

The successor MUST carry server-derived reviewed applicant–program alignment and independently evidenced example alignment with approved aptitude and GWA under an explicitly versioned model contract. CMI MUST remain a single model-derived 0–100 compatibility index; no live weighted composite, fallback score, admission/success probability or automated decision is authorized. The founder-selected successor task is regression on decimal example targets; its exact target meaning, scale, mapping, source, model artifact, rights and activation require separately documented approval. The historical binary classifier and results remain unchanged.

#### Scenario: Alignment is unknown or unreviewed
- **GIVEN** an applicant or required example has unknown or unreviewed alignment
- **WHEN** successor evaluation is requested
- **THEN** CMI is unavailable unless an independently approved and verified missingness contract permits that exact case
- **AND** the system does not substitute zero, a heuristic or an older-schema score

#### Scenario: Model or permission is unavailable
- **GIVEN** the model, compatible context or required model-use permission is unavailable
- **WHEN** successor evaluation is requested
- **THEN** the system shows an unavailable reason without a CMI, rank or substitute score and manual advising remains available

#### Scenario: Different reviewed pathways use one approved definition
- **GIVEN** a qualified owner has approved common construct, levels and encoding for SHS and previous-college examples
- **WHEN** the server builds applicant–program and exemplar–program inputs
- **THEN** each pair uses its own independently evidenced relationship under that exact definition, never a shared global applicant value
- **AND** a numeric encoding does not claim a percentage contribution or guaranteed effect on CMI

#### Scenario: Regression transport is implemented before execution approval
- **GIVEN** a separately versioned numeric-matrix adapter and configured private worker credential
- **WHEN** execution, approved input/target/purpose identity, rights declarations, operational limits or exact local pins are missing
- **THEN** execution stays unavailable before estimator import/load, without fetching a checkpoint or invoking the classifier
- **AND** a status probe never initializes a model, exposes a token or treats an HTTP failure body as readiness

#### Scenario: Numeric regression wire data is not an admission policy
- **GIVEN** an explicitly configured and authorized matrix contract
- **WHEN** complete context and query vectors pass the exact versioned envelope
- **THEN** decimal targets remain decimal, raw finite regression means remain unscaled and unclassified, and response identity binds the exact request-body digest
- **AND** boolean/null/nonfinite/wrong-width/over-limit data rejects without zero substitution, truncation, clipping, legacy cutoff or fallback
- **AND** this transport does not define education encoding, CMI mapping, academic validity or applicant execution permission

#### Scenario: A slow body cannot occupy the sole inference slot indefinitely
- **WHEN** an authenticated request sends data within the idle timeout but exceeds the absolute upload deadline
- **THEN** the worker rejects it with a typed timeout before model construction and releases its admission slot
- **AND** another request can proceed without unbounded queued inference or logging raw vectors


### Requirement: GF-GOV-BENCH-22 — Full-context preview and immutable policy provenance

Active and exact saved-draft simulations MUST use the same complete captured model context as corresponding advising, with only the authorized selected-program successor substituted for draft preview. The server MUST freshly authorize full-context processing and return only the actor's authorized program/case projection. Immutable policy/schema/alignment/exemplar/context/model and applicant-evidence identities MUST be recorded with new results; historical snapshots and old digest algorithms MUST remain unchanged.

#### Scenario: Draft preview retains sibling context without disclosure
- **GIVEN** an assigned program editor may preview program P but not read sibling program Q
- **WHEN** an exact saved successor is evaluated against an authorized full context
- **THEN** the worker receives the identical captured context with only P substituted and the response exposes no protected Q content or hidden global rank
- **AND** if the full-context processing purpose is not authorized, the preview is held rather than silently filtered

#### Scenario: Captured base has the older seven-feature schema
- **GIVEN** one saved successor draft has alignment but sibling context rows do not have reviewed successor-schema alignment
- **WHEN** a neural preview requests the full context
- **THEN** the neural preview is held until a complete authorized immutable successor context package exists
- **AND** sibling values are not guessed, borrowed from mutable drafts, dropped or silently filtered

#### Scenario: Restoring across incompatible schema versions
- **GIVEN** a historical revision uses a different schema or evidence identity from the active draft
- **WHEN** an authorized actor requests restore or rebase without an approved compatible transition
- **THEN** the operation fails without mutation, preserving original bytes, digest and source identity
- **AND** an explicitly authorized successor operation never implicitly publishes or activates

#### Scenario: Predecessor queued work encounters successor activation
- **GIVEN** a predecessor job was queued before the successor activation
- **WHEN** the job executes
- **THEN** it retains its original evaluation semantics or fails safely without silent successor upgrade
- **AND** it does not rewrite historical results

#### Scenario: Approval is revoked during inference
- **GIVEN** a successor evaluation captured authorized evidence and policy before inference
- **WHEN** the actor's scope or required approval is revoked before commit
- **THEN** fresh checks prevent unauthorized successor persistence or disclosure
- **AND** the network operation does not hold an applicant row lock throughout inference
- **AND** a transient active/draft preview or first-view GET freshly rechecks scope, purpose and approval before returning, and returns no protected result or successor snapshot if revoked in flight

#### Scenario: Applicant evidence changes during a computation
- **GIVEN** computation begins with activation A and captured applicant evidence E, and the applicant evidence changes before completion
- **WHEN** the result is returned or recorded
- **THEN** it retains A/E provenance and cannot be represented as applicable to the changed evidence
- **AND** no historical result is rewritten

#### Scenario: Activation alone changes during a computation
- **GIVEN** a result has captured A/E and the activation changes while evidence E remains current
- **WHEN** the result is recorded or read
- **THEN** it retains A/E and may remain evidence-applicable under its captured policy while explicitly marked policy-superseded
- **AND** activation alone does not relabel, rewrite or automatically recompute it

### Requirement: GF-GOV-BENCH-23 — Editable synthetic seed and human-only release

An optional isolated synthetic draft MUST be clearly labeled, preserve staff data and MUST NOT publish or activate the successor. No synthetic scale or example is an institutional default. Real-applicant successor use MUST remain blocked until institutional purpose, scale, relationship and exemplar evidence, target semantics, missingness, model rights and qualified model review are documented. Human decision-making remains independent.

#### Scenario: Recreating synthetic review data
- **GIVEN** an isolated owned synthetic fixture with no matching draft
- **WHEN** its explicitly identified demo seed runs
- **THEN** it creates an editable synthetic draft with traceable fixture identity and no successor publication or activation
- **AND** a rerun does not overwrite staff edits or any unrelated/shared database

#### Scenario: Synthetic fixture rerun and unsafe target
- **GIVEN** the guarded predecessor GOV fixture and a separately opted-in successor fixture
- **WHEN** the successor seed runs again after staff edits or the effective database/path/opt-in is not owned
- **THEN** it preserves staff and unrelated records, creates no duplicate successor revision and refuses an unsafe target before writes
- **AND** existing predecessor activation is not presented as successor activation or institutional approval

#### Scenario: The successor demo reuses an available offered catalog scope
- **GIVEN** the owned GOV predecessor fixture, its original Guidance identity and an existing offered BSIT course
- **WHEN** the separately opted-in safe SQLite seed runs
- **THEN** it creates only its incomplete BSIT authoring fixture and ordinary receipts/audit, not a duplicate course, grant or active model
- **AND** GOV-DEMO-A/B predecessor roots, activation and digests remain intact; an occupied predecessor or unrelated/edited BSIT root refuses without partial overwrite


#### Scenario: Required approval is missing
- **GIVEN** the successor's applicable institutional, evidence or model-use approvals have not been documented
- **WHEN** an operator attempts real-applicant activation or scoring
- **THEN** CMI remains unavailable and manual advising remains possible; configuration flags and demo results are not treated as approval

#### Scenario: Unapproved successor reaches an ordinary read or queued job
- **GIVEN** the successor is disabled or lacks applicable result-specific approval
- **WHEN** an ordinary protected-case GET, predecessor queued job, replay or direct Action is executed
- **THEN** no unapproved successor evaluation, scoring or snapshot write occurs
- **AND** predecessor work retains its original semantics or fails safely without silent upgrade; existing protected-view audit remains permitted

### Requirement: GF-GOV-BENCH-24 — Independent Release Day domain comparisons

An authorized protected applicant/program view MUST present independently available aptitude, applicable education relationship and GWA categories from exact approved course bands and source facts without requiring a successful CMI or using generator weights. Each domain MUST report its own unknown or unavailable state; no deterministic overall result, fallback CMI, automatic admission or zero-filled absence is permitted. The successor aptitude radar MUST reflect exact approved per-axis category boundaries with accessible text/table and MUST omit predecessor Cutoff/Regular/Honors labels. Missing, ambiguous, incompatible, non-nested or unsupported geometry MUST NOT produce invented gradient thresholds.

#### Scenario: Neural inference is unavailable
- **GIVEN** an authorized selected program has approved course bands and recorded aptitude and GWA, while TabPFN is unavailable
- **WHEN** Release Day is viewed
- **THEN** applicable aptitude and GWA categories remain visible, CMI remains separately unavailable and no model request or replacement score is created

#### Scenario: ALS relationship is non-applicable
- **GIVEN** the current applicant pathway is ALS with no approved education relationship
- **WHEN** independent domain comparisons are opened
- **THEN** education states its actual non-applicable/unavailable status while eligible aptitude and GWA remain available, without using inactive strand values or implying a penalty

#### Scenario: Final-only aptitude source without a norm package
- **GIVEN** an approved final-only Test Setup provides six explicitly sourced percentile-rank outputs with an inapplicable norm package
- **WHEN** an authorized actor views supported aptitude comparisons
- **THEN** the system uses the pinned setup, scale and source provenance without requiring or fabricating a norm
- **AND** it never interprets a generic 0–100 score as percentile rank merely because it is numeric

#### Scenario: Domain policy is approved but neural rights are unavailable
- **GIVEN** the applicable domain bands, evidence, privacy purpose and protected-case scope are approved but model-service rights are absent
- **WHEN** the selected domain comparison is opened
- **THEN** eligible independent comparisons remain available without a neural call or CMI score

### Requirement: GF-GOV-BENCH-25 — Safe profile generation and editing

Profile generation MUST be an explicit preview and optional draft addition. A course-level revision MUST preserve exact source scales, band definition, weights, generator/method version, proposed and edited y, profile origin and attributed review history; a separate per-profile version UI is not required. Routine successor course-draft Save MUST NOT require a human-entered reason but MUST retain fresh authorization, expected course version, exact payload-bound idempotency, atomic actor/time audit and conflict recovery. Existing reason requirements for other operations and historical reasons remain unchanged.

#### Scenario: Regeneration after manual edits
- **GIVEN** a generated profile was customized or a manual profile was added
- **WHEN** bands or weights are changed and generation is previewed
- **THEN** the preview is explicitly stale/rebuilt and existing customized or manual profiles are not silently overwritten

#### Scenario: Independent first assessment
- **GIVEN** a qualified reviewer is asked for an independent initial assessment
- **WHEN** the profile is presented
- **THEN** the generator's proposed y, proposed category and other reviewers' judgments are not disclosed until the initial assessment is recorded
- **AND** source evidence, original assessments, disagreement and subsequent adjudication remain attributable

### Requirement: GF-GOV-BENCH-26 — Responsive course benchmark workspace

The successor MUST present the category-first numeric bands and integrated education lists, eight-weight three-group view, profile-generation preview, searchable/sortable generated/manual profile collection, editable profile detail and separate exact publication/activation within the existing Decision Support workspace. Layout MUST preserve existing consultation navigation and authorized actions, provide accessible numeric alternatives and textual category labels, and remain usable at 320/390/720/768/1024/1440px without page-level horizontal overflow.

#### Scenario: Mobile profile and comparison interaction
- **GIVEN** an authorized actor on a narrow viewport with or without an available CMI
- **WHEN** they edit a course profile or open an independent domain comparison
- **THEN** content is full-width or in an existing viewport-bounded inner sheet, preserving keyboard focus, edits and list filters on return
- **AND** denied, empty, loading, conflict and unavailable states remain explicit without changing applicant decisions

### Requirement: GF-GOV-BENCH-27 — Consume existing scored aptitude outputs

The successor MUST consume the valid current/finalized six typed aptitude outputs already present, with their actual available source/result/scale identity, whether norm-converted, raw-capable direct `manual_converted` or final-only `external_final`. It MUST NOT reconstruct/select a norm, repeat conversion/scoring, require a norm for a valid norm-null direct result, or require new source approval merely to consume an already-valid result. Existing finite 0–100 PR bounds and zero-versus-missing semantics MUST be preserved; a different scale MUST NOT be relabeled PR. Test Setup and scoring redesign are outside this successor.

#### Scenario: Direct finals are already valid
- **GIVEN** current/finalized typed six-output direct finals with a legitimately absent norm
- **WHEN** an authorized successor comparison consumes them
- **THEN** it uses those outputs and existing lineage without norm authoring, conversion or source reapproval
- **AND** zero remains a valid score, while actual missing, stale or incompatible values remain explicit

#### Scenario: Holland reference is opened
- **WHEN** an authorized actor opens optional career/background information
- **THEN** the information is clearly secondary context with source/limitations, not an independent configuration module
- **AND** no substring match, priority label or Holland mapping establishes fit level, generated target or CMI input without separate qualified review

### Requirement: GF-GOV-BENCH-28 — Catalog-first Admin Office and required intake integration

The successor MUST use the linked intake/catalog owners' Admin Office Strands / tracks and Previous college courses as stable benchmark source identities, distinct from offered target programs and reviewed relationships. The same list → separate Create/Edit → explicit Activate/Deactivate management pattern and BENCH-30 tools apply to lightweight Schools; school coverage MUST NOT become CMI readiness, accreditation or a mandatory applicant foreign key. Preserve free-text school intake and independent cultural suggestions. Writes MUST use scoped GF-21 operations; catalog authority grants no benchmark publication, model execution or protected case access.

`/apply` MUST offer maintained previous-course options plus Other / not listed and preserve the applicant's original entry separately from selected identity/revision and matching normalization. Unlisted, unresolved and empty-list cases MUST remain valid intake and unknown relationship evidence. New options MUST NOT inherit a fit level; source labels, retired identities and inactive pathway facts MUST NOT silently relink historical applicants or supply ALS alignment.

For the narrow catalog capability, GF-21 MUST combine current independent role/direct grants with an attributed, same-institution, active explicit catalog delegation and current recipient eligibility. Catalog delegation operations MUST NOT create, remove or repair direct catalog permission pivots. Current active staff identity and resource scope MUST be checked regardless of grant source; preloaded grants/delegations MUST NOT preserve revoked authority. Participating role/lifecycle and catalog writers MUST use the shared institution-first serialization fence, reject foreign targets before locking them and revoke newly ineligible delegations atomically. Other Setup scope semantics MUST remain unchanged. Routes MUST remain withheld until isolated verification and coordinated integration; ambiguous old pivots MUST NOT be guessed disposed.

#### Scenario: Independent permission survives delegation revocation
- **GIVEN** eligible staff holds an independent catalog grant and a separate catalog delegation
- **WHEN** the catalog delegation is revoked or replaced
- **THEN** the independent grant remains unchanged and current GF-21 checks can authorize through that source
- **AND** a delegation-only recipient loses catalog authority without losing unrelated Setup or assessment grants

#### Scenario: Fresh demo uses attributed delegation
- **GIVEN** a verified freshly seeded isolated database
- **WHEN** Admin Office delegates only education catalog management
- **THEN** an attributed delegation grants only that effective capability without a direct catalog permission pivot
- **AND** role/lifecycle revocation serializes with catalog mutation without resurrecting the old delegation on a later promotion

#### Scenario: Admin edits a catalog but cannot author benchmark relationships
- **GIVEN** an actor has current scoped catalog-maintenance authority but no independent benchmark write authority
- **WHEN** they create/edit/activate/deactivate an entry
- **THEN** only the catalog changes through its ordinary guarded command, with history retained
- **AND** benchmark relationship, publication, model and case operations remain independently denied

#### Scenario: Other or inactive source reaches a benchmark
- **GIVEN** an applicant explicitly enters Other text or retains a historically selected inactive source
- **WHEN** the current pathway and target program are resolved
- **THEN** original text/source history remains visible under applicable scope, without guessed replacement identity or review
- **AND** current applicability follows the reviewed source/relationship policy, never a default zero or Low alignment

### Requirement: GF-GOV-BENCH-29 — Distinct seed packages and concise evidence claims

Catalog/reference seeds, synthetic demonstration profiles and academically reviewed benchmark handoff seeds MUST remain distinguishable. Existing strand priorities/reference names/Holland information MUST NOT be promoted into four fit levels, numeric bands or targets without the separate qualified evidence workstream. Synthetic proof MUST NOT be described as institutional educational validity. Successor staff instructions SHOULD use a clean current template/guide with predecessor collateral marked historical rather than converting every obsolete mockup.

Ordinary seed reruns MUST preserve staff and unrelated records. Any later disposable-demo fixture replacement MUST be separately explicit, exact-environment/DB/record-scoped, backed up, audited and recoverable. It MUST NOT reset/reseed shared data, rewrite historical results, imply public activation authority or waive institutional/model hosted-use rights.

#### Scenario: Existing reference seed has no four-level evidence
- **GIVEN** a maintained strand/course name or priority mapping exists but qualified category evidence does not
- **WHEN** benchmark seed readiness is assessed
- **THEN** the reference remains usable as reference only and the unsupported benchmark level/target remains unresolved

#### Scenario: Demonstration is described as nonproduction
- **GIVEN** an operator calls a publicly hosted environment a demonstration
- **WHEN** replacement or model execution is proposed
- **THEN** exact target scope, preservation/recovery and applicable model/service permission remain required
- **AND** no operation is authorized merely by that description

### Requirement: GF-GOV-BENCH-30 — Practical catalog import, search and bulk lifecycle

The linked intake/catalog owners MUST provide Schools, Strands / tracks and Previous college courses with bounded JSON/CSV import, supported templates and explicit row-level preview before Apply. Preview MUST distinguish add/update/unchanged/conflict/error and MUST NOT write, activate, infer, delete or follow executable/remote content. Applying an exact selected set MUST validate its scoped stable identities/expected versions and permitted fields, freshly authorize each member, commit atomically and preserve audit/idempotency/history. Invalid or ambiguous selected changes MUST block Apply with recoverable errors; no guessed label merge, hidden replacement or automatic status activation is permitted.

Catalog-specific JSON/CSV template downloads MUST be available; current-data export MAY be offered under the catalog-only disclosure boundary. Import Apply MUST NOT activate/deactivate records: new imported rows MUST be shown as inactive, while existing status is preserved. Any supported imported active-state value MUST be visibly deferred to a separate explicitly confirmed lifecycle command, not applied or ignored silently. Optional school-catalog address MUST NOT relax existing applicant school/provider-address requiredness or historical grandfathering.

Staff and applicable intake controls MUST share search across display names, local codes where present, one maintained aliases/keywords collection and derived initials, with search-only case/accent/whitespace/punctuation normalization and appropriate maintained abbreviations. Search MUST preserve official/display/original text and MUST NOT establish identity, credibility, reviewed relationship or model input. Shared acronyms MUST remain distinct candidates; only explicit selection may choose one.

Bulk Activate/Deactivate MUST bind explicit selected IDs, expected versions, catalog/institution and confirmed count to the command; freshly authorized all-or-nothing changes MUST preserve historical identity and exact replay semantics. Hidden across-page selection, automatic fit approval and bulk deletion are not permitted.

#### Scenario: Import is inspected before saving
- **WHEN** staff uploads JSON or CSV and inspects proposed new/updated entries
- **THEN** no catalog or active state changes before explicit Apply
- **AND** selected malformed/foreign/stale/ambiguous records block the atomic command without losing preview input or overwriting existing work

#### Scenario: Acronym or Saint abbreviation is searched
- **GIVEN** maintained school names/aliases support TNHS and appropriate Saint/St. forms
- **WHEN** staff or an applicant searches initials, full-name words or punctuation variants
- **THEN** appropriate candidates appear, with multiple acronym matches distinguishable
- **AND** no entry, applicant text, relationship or fit level changes without the corresponding independent explicit action

#### Scenario: One bulk target is stale or unauthorized
- **WHEN** a confirmed bulk lifecycle command includes a stale or unauthorized member
- **THEN** none of the selected entries changes and actionable conflict/denial is returned
- **AND** retained history and same-payload retry remain intact without hidden partial activation

#### Scenario: Imported file requests active status
- **WHEN** staff applies catalog content from a file containing a supported active-state value
- **THEN** new rows are inactive and existing rows retain status, with the unapplied lifecycle request visible
- **AND** activation requires the separate explicit authorized lifecycle action rather than content Apply
### Requirement: GF-GOV-BENCH-31 — Successor Result Interpretation and Historical Separation

The successor MUST keep its CMI, aptitude-domain comparisons, education-domain comparisons and GWA comparisons distinct and describe each only according to its separately approved meaning and evidence. It MUST NOT inherit historical 80/68 bands, a Tier 3 cutoff, equality-based heuristic drivers, or other predecessor thresholds/interpretations as successor semantics. A successor result MUST identify its own approved interpretation/version and input/output provenance; it MUST NOT relabel a predecessor result as successor output. The published v3 default-regressor source reference may be recorded as metadata with SHA-256 `311ce18d97e9533d8585eaadafe040fbdd8070533209ed8696641dadc97a7301`; this reference does not authorize downloading or executing an artifact, infer use rights, or make a binary v3 checkpoint a reusable regressor.

#### Scenario: Successor output is presented
- **GIVEN** a valid successor execution returns a CMI and separate domain comparisons
- **WHEN** the result is projected to an authorized staff user
- **THEN** each output is separately labeled with its approved meaning and version-specific disclosure
- **AND** no historical band, cutoff or equality heuristic is presented as successor policy unless independently approved for that successor
- **AND** no result is described as admission eligibility, selection, ranking policy or an admissions decision

#### Scenario: Historical result is inspected beside successor output
- **GIVEN** an applicant has a historical predecessor evaluation and a separately produced successor result
- **WHEN** an authorized reader compares the records
- **THEN** each remains identifiable by its original model/version, inputs, provenance and interpretation
- **AND** the successor does not rewrite, recalculate, relabel or claim historical outputs as its own

#### Scenario: Owned synthetic development context is explicitly selected
- **GIVEN** the local/testing synthetic CMI switch is enabled and a server-owned manifest pins owned synthetic attempts, existing offered-course IDs and immutable source revisions
- **WHEN** authorized staff explicitly save `successor-json-v5` context profile selections and fictional education scenarios
- **THEN** only those explicit selections form the complete pinned development context, with separate binary course/category columns and decimal targets on 0–1
- **AND** incomplete selected rows hold evaluation rather than being omitted, and no selection is represented as academic approval
- **AND** v1–v4 history/digests, same-version Restore and ordinary atomic Save/retry boundaries remain intact

#### Scenario: Synthetic evaluation requires the displayed selected source
- **GIVEN** an authorized staff member discovers the current saved selected-program source through the comparison GET
- **WHEN** an evaluation omits or nulls its source identity, or supplies a no-longer-current selected revision
- **THEN** missing identity fails HTTP validation and direct context capture conflicts without model execution or protected result disclosure
- **AND** stale selected P conflicts rather than falling back to its fixture baseline, while sibling Q uses its immutable pinned baseline rather than Q's current editor head

#### Scenario: Every synthetic staff read remains non-executing
- **GIVEN** an owned synthetic case, including when its switch is disabled, or an enabled local/testing synthetic workspace without a valid manifest
- **WHEN** any existing consumer calls the shared staff projection, including a secondary encounter GET
- **THEN** no inference provider or model request is resolved and admission/result state remains unchanged
- **AND** eligible recorded history and ordinary predecessor behavior outside this read-only predicate remain intact

#### Scenario: Synthetic regression mean is outside the authorized development scale
- **GIVEN** a separately permitted synthetic regression execution returns a raw mean
- **WHEN** the synthetic-only result mapper interprets it
- **THEN** a finite mean within 0–1 maps once to CMI = 100 × mean
- **AND** nonfinite or out-of-range means remain unavailable without clipping, probability wording, inherited cutoff, automatic decision or weighted fallback
- **AND** this development mapping grants no institutional validity, real-applicant processing, model execution or rollout permission

#### Scenario: Development comparisons remain available without neural execution
- **GIVEN** staff have current protected-case and selected-program scope and the owned synthetic fixture has independently usable recorded inputs and saved bands
- **WHEN** staff read its aptitude, education and GWA comparisons while inference is disabled
- **THEN** each independently supported domain is shown without weights, aggregation or a model call
- **AND** unknown, ambiguous, missing-unit and ALS states remain explicit, with no invented radar zeroes

### Requirement: GF-GOV-BENCH-32 — Applicant Reads Never Execute Successor Inference

Applicant-facing GET/read, consultation rendering and disclosure paths MUST NOT trigger successor inference, lazy evaluation, refresh, retry or alternate-provider execution. Applicant output MUST disclose the separately approved, version-specific information for an existing authorized result only; a missing or unavailable result remains explicitly unavailable. Reading an applicant page MUST NOT create a successor result, inference request, execution receipt, evidence record or other state.

#### Scenario: Applicant opens a consultation page
- **GIVEN** an applicant requests a consultation or result view, whether or not a successor result exists
- **WHEN** the server handles the GET and renders the page
- **THEN** it reads only already-persisted, authorized-to-disclose material and does not invoke successor inference
- **AND** any disclosed successor interpretation/version is separately approved and explicitly version-specific
- **AND** missing output remains unavailable without an inferred substitute or execution side effect

### Requirement: GF-GOV-BENCH-33 — Historical Identity, Applicability, Access and Execution Are Independent

The system MUST distinguish (1) historical identity/provenance, (2) current evidence applicability to the requested context, (3) current authorization to access a result, and (4) authorization to initiate a new execution. Retaining a historical identity MUST NOT imply that its evidence applies now, that the current actor may access it, or that a new execution is permitted. Applicability decisions MUST use the separately approved policy and preserve unknown/unresolved states rather than guessing or silently substituting evidence.

#### Scenario: Historical evidence is retained but not applicable
- **GIVEN** a prior result remains historically identifiable but its source, context or status is not applicable to the current request
- **WHEN** the current request is evaluated
- **THEN** the historical record remains unchanged and is not silently treated as current input
- **AND** applicability is reported as unresolved or not applicable under the approved policy, not coerced to a score or negative category

#### Scenario: Current access is revoked while history remains
- **GIVEN** an actor previously had access to a result but current authorization or scope has changed
- **WHEN** the actor requests the historical result or retries a protected receipt
- **THEN** the server rechecks current authorization before disclosing result or receipt details
- **AND** preserved historical identity does not grant access or permit new execution

### Requirement: GF-GOV-BENCH-34 — Transient Preview and Persistent Command Recovery

The successor MUST distinguish transient staff preview/first-view evaluations from persistent commands. A transient preview or first-view GET MUST NOT create a durable execution record, result, or retry receipt; it MAY create only the permitted access audit. Durable idempotency receipts and crash/timeout recovery apply only to commands explicitly defined as persistent. A lost transient response is unavailable: a later user request is a new request with a fresh captured context and is not guaranteed-once or an exact replay. Same-key changed-payload conflict and durable recovery requirements MUST NOT be imposed on these transient reads. Applicant GET paths MUST make zero successor inference calls.

#### Scenario: Staff first-view or preview is transient
- **GIVEN** an authorized staff user opens a first-view or requests a preview
- **WHEN** successor evaluation is attempted
- **THEN** the operation captures context for that request only and creates no durable execution/result/retry record
- **AND** only the permitted access audit may persist

#### Scenario: Transient request loses its response
- **GIVEN** a staff preview or first-view result was computed but its response was lost or timed out
- **WHEN** the user later makes another request
- **THEN** the prior result is unavailable for exact replay and the new request is a fresh capture
- **AND** the system does not promise guaranteed-once execution or treat the new request as a retry of a persistent command

#### Scenario: Applicant GET requests a result view
- **GIVEN** an applicant opens any consultation, result or applicant-facing page
- **WHEN** the server handles its GET/read path
- **THEN** it makes zero successor inference calls and creates no successor execution or result
- **AND** it may disclose only an already-existing result when separately authorized by the applicable disclosure policy

#### Scenario: Persistent command has an unknown outcome
- **GIVEN** a separately authorized persistent command durably captured its immutable context and its outcome is pending or unknown
- **WHEN** timeout, process crash or exact retry occurs
- **THEN** recovery resolves only that command's original captured identity and does not duplicate its result or receipt
- **AND** same-key changed-payload reuse conflicts, while exact replay details require fresh authorization


### Requirement: GF-GOV-BENCH-35 — Full Cross-Program Context and Influence Assessment

Before successor evaluation is accepted, its context contract MUST account for the row count and program composition across the complete intended cross-program context and assess whether sibling-program rows can influence another program's outputs. The system MUST NOT silently truncate, sample, reorder, omit or substitute rows to fit a provider limit. Any explicit partitioning or bounded-context strategy requires documented, approved semantics and provenance that makes evaluated coverage and omitted context explicit; it MUST NOT claim full-context results when only partial context was evaluated.

#### Scenario: Cross-program context exceeds provider capacity
- **GIVEN** the full intended context contains multiple programs and its rows exceed provider capacity
- **WHEN** evaluation is prepared
- **THEN** the system reports the capacity/context condition and does not silently truncate or return a result as if complete
- **AND** any approved partitioned evaluation identifies exact rows, programs and coverage for each output

#### Scenario: Sibling rows may affect a program result
- **GIVEN** evaluation includes sibling-program rows alongside the target program
- **WHEN** a result is produced or validated
- **THEN** cross-program influence is assessed and its context is disclosed in provenance
- **AND** the result is not described as program-isolated unless that isolation is established by the approved evaluation protocol

### Requirement: GF-GOV-BENCH-36 — Frozen Evaluation Protocol and Stop Criteria

Before any successor candidate evaluation begins, responsible reviewers MUST freeze and record the evaluation rubric, held-out profile-family selection, metrics, comparison protocol and stop criteria. Held-out profile families MUST be separated from profile families used to author, tune or select the successor; evaluation results MUST retain protocol/version and dataset-family provenance. No candidate evaluation, including exploratory evaluation, may proceed before this freeze or contaminate, inspect, tune against, replace or selectively report held-out families. The system or operator MUST stop and withhold acceptance when leakage is detected, required evidence is unavailable, or a frozen stop criterion is met. No numerical threshold or acceptance criterion may be invented by implementation or inferred from predecessor results.

#### Scenario: Candidate evaluation is requested before protocol freeze
- **GIVEN** the rubric, held-out profile families, metrics, comparison protocol or stop criteria are not frozen and recorded
- **WHEN** any successor candidate evaluation is requested
- **THEN** the evaluation is blocked
- **AND** no exploratory exception may use or contaminate held-out profile families

#### Scenario: Held-out evaluation reaches a stop condition
- **GIVEN** a frozen protocol is in force and evaluation identifies leakage, missing required evidence or a stop criterion
- **WHEN** the evaluation is reviewed
- **THEN** acceptance stops and the issue, protocol identity and affected evidence are recorded
- **AND** no threshold is relaxed, held-out family is replaced, or result is selectively reported to claim acceptance
### Requirement: GF-GOV-BENCH-37 — Redacted Operational Monitoring and Controlled Stop/Recovery

Successor operations MUST provide privacy-preserving operational monitoring sufficient to detect execution state, provider availability, integrity/recovery failures and authorization denials without exposing applicant inputs, scores, identity, credentials or protected result content in routine operational telemetry. Stop and recovery actions MUST be explicit, attributable and scoped to the affected execution/service context; resumption MUST reconcile pending/unknown executions against their stable captured identity and actual outcome. Operational thresholds and alert cutoffs MUST be explicitly approved rather than invented by this contract.

#### Scenario: Operator monitors a failed or delayed execution
- **GIVEN** a successor execution is delayed, unavailable, or has an unknown outcome
- **WHEN** an authorized operator inspects operational status
- **THEN** the operator sees redacted state, failure class and recovery guidance without applicant-level input or output disclosure
- **AND** the operator can stop affected execution and recover the exact pending identity without silently rerunning or duplicating it

#### Scenario: Service resumes after an operational stop
- **GIVEN** execution was stopped during a provider, integrity or recovery incident
- **WHEN** an authorized operator resumes the scoped service after resolving the incident
- **THEN** pending outcomes are reconciled before new work proceeds where necessary to prevent duplicate or misattributed results
- **AND** the recovery action and actual outcome are attributable, with no invented numerical operating threshold

### Requirement: GF-GOV-BENCH-38 — Editable unreviewed research-informed defaults

All maintained target programs MUST have an editable starting proposal with stable identity/version, source URLs, rationale and explicit numerical/relationship assumptions. Drafting, preview, local Apply, ordinary versioned Save/history,12+3m profile generation and fictional comparisons MUST NOT be blocked merely because academic review is pending. Such content MUST remain visibly unreviewed; curricular facts MUST NOT be represented as validating numeric cutoffs/weights or individual subject completion. Exact source-qualified education identities, null/unknown and ALS semantics MUST remain distinct. Proposal Apply MUST preserve customized/manual profiles and require explicit confirmation before replacing proposal-owned sections.

#### Scenario: Staff applies a researched starting proposal
- **GIVEN** current scoped draft authority and an existing maintained program
- **WHEN** staff previews, edits and explicitly applies its unreviewed proposal locally, then Saves
- **THEN** the normal revision/receipt retains sources, assumptions and edited values without academic-approval claims
- **AND** previous profiles/history and unrelated programs remain unchanged

### Requirement: GF-GOV-BENCH-39 — Persistent fictional verification and truthful prediction origin

Explicit persistent evaluation MUST bind one actor/case/course/source/payload command to one captured context before unlocked inference and atomically recheck current authority/evidence/source before commit. Same-key pending/final retries MUST resolve the original command, not recapture, rerun or duplicate its result. Expired unknown executions MUST become explicit unavailable rather than being silently retried. Failed evidence recording MUST create no evaluation result. Current execution disabling MUST NOT by itself hide an otherwise authorized recorded historical command. Applicant reads MUST never execute or expose these successor commands.

An isolated test adapter MAY verify fictional software behavior without loading a checkpoint, but MUST remain test-asset-only, exact-target guarded and labeled `test_adapter`/not genuine TabPFN. Genuine execution MUST use the real provider and preserve actual artifact/task/package/hash provenance. Licensing compliance remains operator/institution responsibility, not an application license-attestation prerequisite; explicit real-applicant processing authorization remains independently required.

#### Scenario: A response is lost or access is revoked during inference
- **WHEN** a command is retried after a lost response or authority changes during unlocked inference
- **THEN** the original receipt resolves without duplicate prediction/result and revoked access cannot commit or disclose protected output
- **AND** unavailable, conflict, historical and test-adapter states remain explicit rather than zero or genuine-model claims

### Requirement: GF-GOV-BENCH-40 — Operator execution control and technical readiness

The regression worker and PHP client MUST use one explicit default-disabled execution switch. When intentionally enabled, the real regression path MUST run subject to authentication, exact checkpoint/task/package/hash, declared input/target/purpose contract, finite matrix validation, operational limits and normal GF-21/evidence/recovery safeguards. The application MUST NOT require institutional/hosted license-attestation booleans, an approval-reference string, academic signoff or demo-status declarations as additional runtime prerequisites. Licensing compliance remains separately operator-owned; removal of an application attestation MUST NOT fabricate permission, remove notices or bypass vendor access controls. Applicant no-execution and explicit real-applicant authorization MUST remain enforced.

#### Scenario: Operator enables technically ready isolated regression
- **GIVEN** execution is intentionally enabled and actual artifact/package/contracts/authentication/limits are valid
- **WHEN** an authorized fictional case requests regression
- **THEN** missing application license-attestation fields do not block the real provider
- **AND** stored/UI provenance distinguishes genuine prediction from test-adapter output and unreviewed benchmark judgments

#### Scenario: Technical material or authority is invalid
- **WHEN** checkpoint hash/task/package, finite input contract, operational limits, case scope or current authority fails
- **THEN** the request remains unavailable or denied without invented output, clipping, weighted fallback or authorization bypass

### Requirement: GF-GOV-BENCH-41 — Minimal independent definition and relationship authoring

The current benchmark workspace MUST separate Aptitude fit, Education fit and GWA, preserve other metric values during an edit, and retain a single versioned draft and ordinary Save/conflict/retry path. The superseded Other tools alignment authoring path MUST be retired while historical preferences and result readers remain readable.

Education relationship authoring MUST use exact pathway/namespace/key identity, explicit alignment or Unknown, staff-entered rationale and unreviewed provenance. Search MUST consume actual catalog names, acronyms and aliases, retain inactive references without activating them, and distinguish collisions. Add/Edit/Remove MUST affect only the selected local relationship; sources and assumptions MUST remain available without repeated expanded prose.

An entered Add-form query or other unsaved relationship input MUST participate in navigation, scope restoration, access-loss recovery, discard and Save guards. Retained row edits MUST re-resolve their exact identity after reordering or refreshed data; an absent edited identity or withdrawn keyboard option MUST NOT redirect the edit or selection to another row. Routine view changes MUST retain form state without executing a model or issuing an additional source request.

#### Scenario: Staff edits one education relationship
- **GIVEN** current scoped authoring access and source-qualified reference choices
- **WHEN** staff explicitly selects an identity, alignment and rationale, then adds or edits it and Saves
- **THEN** the ordinary revision retains that exact relationship and its unreviewed provenance
- **AND** unrelated relationships, metric definitions, profiles and issued evidence remain unchanged

#### Scenario: A retained form encounters changed context
- **GIVEN** an entered search or an open edit bound to an exact identity
- **WHEN** views change, access is lost, or refreshed source/row ordering changes
- **THEN** unsaved input is guarded and recoverable subject to fresh access
- **AND** a missing row or highlighted option never becomes a different identity by index, name or default

### Requirement: GF-GOV-BENCH-42 — Verified initial bachelor's references and classification

The initial previous-college-course load MUST use the founder-approved550 source-verified bachelor-title observations with attributable CHED-backed title/source keys and explicit scope/date/edition limits. It MUST replace the partial27-label limit without claiming an exhaustive/current national register, recognized-program status or institutional offerings. Completeness, qualification, selectable status and offering/accreditation remain distinct claims. Associate/diploma/postgraduate records MUST NOT be added or activated by this load; existing history and Other/not listed MUST remain valid.

The existing Admin Office master list and separate details/Edit MUST provide name/acronym/alias search, attributable discipline/qualification fields, selectable-status filtering and stable bounded pagination. Source facts and staff corrections MUST remain distinguishable. The same source identity MUST feed Apply and the benchmark picker; discipline/qualification is classification, never an automatic alignment rule. Source-key/label collisions MUST receive explicit disposition without identity merging or invented degree level.

#### Scenario: Initial load contains limited or unsupported source evidence
- **GIVEN** regional title observations, classification-only, nonbachelor or unverified records
- **WHEN** the bachelor package is validated
- **THEN** verified bachelor-title observations retain their exact source/limits; unsupported or nonbachelor entries are excluded or held without invented degree level/status
- **AND** the approved initial550 references are not described as a complete current national offering list

#### Scenario: Staff group and inspect courses
- **GIVEN** current same-institution catalog authority
- **WHEN** staff filter by discipline or open course details/Edit
- **THEN** exact identity, qualification and attributable classification remain available under ordinary version/audit rules
- **AND** a group edit changes neither applicant history nor any target-program alignment

### Requirement: GF-GOV-BENCH-43 — Fixed education selection survives every interactive channel

The released14 SHS options MUST have an explicit verified source-key crosswalk preserving legacy/current tracks, clusters, sectors and specializations as distinct. Public Apply, Registrar Create/walk-in/correction/accepted amendment and applicant pending/correction resubmission MUST save or retain the exact listed ID/version/choice/source snapshot consumed by benchmarks. New/changed listed selection MUST NOT pass as text only. Original text and historical attribution MUST remain preserved; new selection validates canonical text/identity agreement, active institution/category/version and fresh authority at the write boundary. Bounded prior-course lookup MUST return only eligible active bachelor's choices without loading the whole national corpus into page props.

Other remains actual unlisted transferee text with no listed identity; ALS remains a separate pathway. Unchanged legacy education MUST remain legal for unrelated corrections. Existing import text/defaults MUST NOT be silently relinked or changed; optional identity-aware import behavior requires its own owner-approved contract. School suggestions/free-text/optional address, sensitive declarations, consent/documents and target `Program.code` preferences MUST remain independent.

#### Scenario: Ordinary public applicant chooses STEM
- **GIVEN** the reviewed fixed option maps to the legacy STEM source identity
- **WHEN** a new applicant selects it and submits through the actual Apply HTTP form
- **THEN** the attempt stores that exact choice/version/source snapshot and a permitted correction form reopens with it selected
- **AND** it does not become the strengthened-SHS STEM cluster or an unlinked text-only field

#### Scenario: Listed bachelor transferee is corrected
- **GIVEN** an existing listed previous-course snapshot
- **WHEN** authorized staff or the owning applicant makes a permitted correction
- **THEN** unchanged attribution survives and any new listed choice is freshly resolved with its correct pathway
- **AND** missing, foreign, inactive, forged text/ID or stale replacement rejects without partial changes

#### Scenario: Other, ALS or legacy imported text reaches intake
- **WHEN** the current pathway or unchanged historical facts do not supply a listed identity
- **THEN** their actual text/history and distinct unresolved/not-applicable state remain truthful
- **AND** neither target-program codes nor label/alias matching fabricate a source identity

### Requirement: GF-GOV-BENCH-44 — Accounted-for relationships and category-filtered benchmark selection

Each current target-program/cycle MUST expose coverage against the exact released selectable education-source inventory, distinguishing saved nonnull alignment, explicit Unknown/null and Unassigned/missing. All intended CMI-supported pairs MUST have deliberate saved relationships; supported missing starter proposals MAY be completed under the existing research-informed editable/unreviewed policy with explicit rationale/source assumptions. Existing edited categories/provenance/history MUST NOT be overwritten by reseeding or refresh. Blanket Low, blanket Unknown, discipline inheritance, priority/Holland inference and source-name equivalence MUST NOT manufacture coverage.

The existing four alignment lists plus Unknown MUST remain the only relationship authoring surface. Their Add picker MUST support bounded search, discipline/qualification/assignment filters and exact checkbox selection, explicit page counts, existing-group disclosure and deliberate moves. Local Add/Move/Remove MUST use one course-level versioned Save; no hidden across-page selection, automatic field-to-alignment assignment, catalog activation or model execution. Profile generation remains12+3m and MUST NOT multiply by education catalog size.

#### Scenario: Staff select bachelor courses by discipline
- **GIVEN** the Strong alignment group's Add picker is filtered to one discipline
- **WHEN** staff check two exact courses and confirm Add
- **THEN** only those two identities are added or explicitly moved locally, with their proposed rationale/provenance
- **AND** unchecked/unseen members of the discipline are not rated, saved or activated

#### Scenario: Coverage preparation encounters missing and edited relationships
- **GIVEN** current selectable sources and existing customized program revisions
- **WHEN** coverage is audited and an additive completion is reviewed
- **THEN** existing tuples/categories/rationale and profiles survive while proposed missing tuples are explicit
- **AND** unresolved pairs stay Unassigned, deliberate null pairs stay Unknown, and neither is misrepresented as CMI-supported

#### Scenario: STEM relationships are required for the reported case
- **GIVEN** a confirmed exact STEM identity and selected BPEd or BSIT
- **WHEN** that course lacks the exact STEM relationship
- **THEN** readiness identifies the absent relationship until an authorized versioned authoring decision is saved
- **AND** linking the applicant identity alone cannot invent an alignment or a CMI

### Requirement: GF-GOV-BENCH-45 — Evaluation readiness agrees with actual capture prerequisites

Current CMI reads and explicit evaluation MUST share the actual identity/relationship/input/profile/full-context readiness contract without predictor execution on reads. The response MUST distinguish missing or invalid education identity, unassigned relationship, explicit Unknown, ALS, missing/invalid values or units, incomplete profile/full context, operator-disabled execution and provider availability. Authorized remedies MUST refer only to accessible existing correction/benchmark surfaces. New unready evaluation MUST be disabled/rejected before predictor use; independent comparisons and authorized original pending/historical receipt recovery MUST remain available.

Fresh capture, unlocked genuine inference and atomic authorized recheck/commit MUST retain existing scope/version/evidence/source protections. Selected-source, evidence, context and schema applicability MUST remain distinct. Existing receipts MUST NOT be rewritten or recaptured after a correction; a genuinely new evaluation uses a new explicit command. No weighted substitute, zero, clipping, extra obsolete real-use/academic-signoff flag or applicant inference path is introduced.

#### Scenario: Source manifest exists but applicant education is incomplete
- **GIVEN** all course sources exist but the applicant lacks a listed identity or exact relationship
- **WHEN** current comparisons load or a new evaluation is requested
- **THEN** a specific safe prerequisite reason is returned and no predictor is invoked
- **AND** the UI does not enable a new Evaluate merely because operator switches/full source manifest exist

#### Scenario: Old unavailable command is reopened after data correction
- **GIVEN** an unavailable or pending command captured the earlier identity/context
- **WHEN** authorized staff reopen it after a correction or benchmark change
- **THEN** its original outcome/source remain readable with truthful applicability and exact recovery
- **AND** a new explicit command is required for a corrected fresh context rather than silently rerunning the old command

#### Scenario: Evidence or source changes during inference
- **WHEN** the selected relationship, applicant snapshot or pinned context changes before commit
- **THEN** fresh recheck prevents stale-result publication under the old capture
- **AND** retry and historical access retain original command identity and current authorization

### Requirement: GF-GOV-BENCH-46 — Reviewed reconciliation and ordinary applicant release proof

Existing unlinked records MUST be reconciled only through explicit reviewed selections and ordinary authorized correction/accepted-amendment Actions, retaining expected versions, reasons, audit, state/clearance restrictions and original evidence/history. A read-only report/exact execution manifest MUST NOT become fuzzy text backfill or permission for direct database edits. Catalog activation, course draft completion, schema and record reconciliation are separately attributable release operations; a global flag or shared seeder is not a substitute.

Acceptance MUST exercise native public HTTP Apply and ordinary staff/applicant correction paths through acceptance, valid existing finalized scores, exact selected-program comparison, explicit genuine regression, persisted result/reload and negative/recovery cases. A directly constructed fixture, known fictional case20 or test-adapter result alone MUST NOT establish ordinary intake-to-CMI completion. Source/import completeness and deliberately unsupported cases MUST be reported truthfully; current data, old receipts/docs, credentials/MFA and unrelated deployed cuts MUST remain preserved.

#### Scenario: Reviewed Akiro-shaped record is resolved
- **GIVEN** approved exact record scope, a confirmed strand identity and deliberate BPEd/BSIT relationships
- **WHEN** normal correction and a new explicit eligible evaluation are performed
- **THEN** all six recorded aptitudes/GWA and old unavailable receipt survive while actual new backend provenance is persisted and reloadable
- **AND** no copied fictional result, hidden fixture marker or invented alignment is used

#### Scenario: New ordinary applicant proves the complete contract
- **GIVEN** the approved initial bachelor/SHS references and accounted-for supported program relationships
- **WHEN** newSTEM and listed-bachelor transferee cases complete actual Apply, acceptance, existing-score and explicit-CMI journeys at desktop/mobile widths
- **THEN** the same exact source identity survives every boundary and genuine supported results reload under normal authorization
- **AND** Other/ALS/unknown/stale/revoked cases and partial-release recovery remain truthful without resets, silent backfill or automatic model calls

### Requirement: GF-GOV-BENCH-47 — Private qualification preserves contracts and truthful holds
The integrated private source SHALL repair type/lint contracts and affected callsites/fixtures without disabled checks, diagnostic exclusions, suppression comments, unsafe type escapes, weakened meaningful assertions or fabricated runtime data. Shared UI optionality/events and fixture data SHALL describe actual supported interfaces. Deterministic school acronym/initial search SHALL survive bounded lookup cutover without automatic identity or fit attribution.

#### Scenario: A check exposes a shared interface mismatch
- **WHEN** a real type/lint failure identifies optional-prop, event, data or consumer drift
- **THEN** the responsible interface and affected callers are repaired coherently while domain/authz/privacy/source/physical semantics remain unchanged
- **AND** parent-run quality checks and actual representative surfaces establish the result

#### Scenario: Genuine assessment proof lacks institutional source evidence
- **WHEN** an active source-backed Kit or approved scoring/norm/rights evidence is absent
- **THEN** the missing prerequisite remains explicitly held; synthetic activation, fabricated final scores and historical reinterpretation do not count as proof
- **AND** private qualification grants no live record/flag/benchmark/worker/deployment authority


### Requirement: GF-GOV-BENCH-48 — Reproducible guarded reference and CMI defaults seeding
An explicit reproducible seed workflow SHALL include the approved550 bachelor references alongside the existing TabFM/CMI defaults. It SHALL reuse verified source/import and existing default-authoring boundaries, exact target guards and current authority. New references SHALL be inactive; activation SHALL remain a separate explicit authorized lifecycle operation. Reruns SHALL preserve staff edits, source identities, prior explicit activation and authored benchmark content. Unsupported course–program pairs SHALL remain Unassigned, not automatically assigned any alignment category.

#### Scenario: Seed approved initial references and defaults
- **GIVEN** the exact isolated target, existing foundation/actors and explicit seed guards
- **WHEN** the workflow first runs
- **THEN** the550 exact source references and maintained editable CMI defaults exist without automatic activation or blanket relationship creation
- **AND** HANDOFF states the executable commands, prerequisites and expected demo state

#### Scenario: Rerun after staff maintenance
- **GIVEN** a staff-edited source entry, explicit activation and an authored benchmark revision
- **WHEN** the same workflow is rerun
- **THEN** exact source identities are reused and those saved edits/status/revisions remain unchanged
- **AND** unsupported tuples remain Unassigned rather than Low, Unknown or an inferred fit


### Requirement: GF-GOV-BENCH-49 — Capstone handoff retains editable benchmarks and non-OMR assessment computations

For this capstone handoff, Level2 SHALL mean only that the Test Kit is not fit for OMR. The handoff SHALL retain the existing research-informed CMI/TabFM benchmark baseline and Test Setup's six configured aptitudes, applicable computations/conversions and supported manual/import acquisition. OMR fitness SHALL NOT be required for an otherwise eligible manual operation; the label SHALL NOT select external-final mode, disable calculations or automatically declare no-paper applicability.

Supplying/qualifying answer sheets, answer keys, questionnaires and OMR recognition/scoring SHALL be outside this delivery package. Existing assets/history SHALL be preserved. Actual operation-specific authorization, source/scale, approved version/Kit/sitting, norm applicability, completeness, finalization and release guards SHALL remain effective; missing data SHALL NOT become invented scores, formulas, norms or OMR evidence.

Authorized staff SHALL retain editing through existing benchmark and Test Setup draft/successor editors without changing used immutable versions or finalized results. Seed reruns SHALL preserve staff edits and explicit lifecycle state. Activation SHALL remain explicit; unsupported course–program pairs SHALL remain Unassigned. The existing source/provenance labels SHALL NOT become stronger institutional-validity claims merely because the baseline is handed over.

#### Scenario: Kit is not OMR-fit but manual computations are eligible
- **GIVEN** the exact configured six-aptitude Setup/Kit and all prerequisites for its selected manual operation
- **WHEN** authorized staff enter/import supported measurements and run the applicable configured computations/conversions
- **THEN** that operation uses its actual scoring contract without requiring OMR recognition/qualification
- **AND** the handoff neither switches to final-only entry nor fabricates missing norm/source/material prerequisites

#### Scenario: Recipient staff maintain the delivered definitions
- **GIVEN** the shipped editable benchmark baseline and six-aptitude Test Setup
- **WHEN** authorized staff save/reopen a draft or permitted successor and repeat the guarded seed workflow
- **THEN** staff-authored content and explicit lifecycle state survive while used versions/results retain their original identities
- **AND** unsupported pairs remain Unassigned without automatic rating or publication

#### Scenario: Handoff readiness is assessed without a paper package
- **WHEN** the capstone's manual/computation and ordinary CMI journey is assessed
- **THEN** its own actual results and unresolved blockers are recorded independently of excluded OMR/paper-package work
- **AND** neither an OMR hold nor this scope note is used to misstate manual readiness, scientific validity or completed acceptance

### Requirement: GF-GOV-BENCH-50 — Final freeze distinguishes committed, deployed and verified handoff state

The capstone freeze SHALL preserve the bounded non-OMR scope of BENCH-49 and stop further benchmark/research/feature expansion. Committed source, private seed/test proof, deployed source/data and ordinary operational acceptance SHALL be reported separately. A final-ready claim SHALL require the exact reviewed candidate/data scope to be deployed and the bounded handoff recreation/editing/manual-computation/CMI-reload path actually verified; commit existence, record counts or an OMR hold SHALL NOT substitute for those gates.

Production/recreation seeding SHALL have an approved exact target and explicit source/actor/version boundaries. It SHALL preserve staff edits, benchmark revisions and explicit activation, keep unsupported pairs Unassigned and avoid unapproved demo applicants or benchmark publish/activation side effects. Private target/environment guards SHALL NOT be bypassed or misrepresented as production acceptance. Current live peer changes and recovery preconditions SHALL be preserved before a separately authorized cutover.

#### Scenario: Latest source exists only in the integration branch
- **GIVEN** a committed private candidate and a live runtime serving an older or independently overlaid source/assets/data generation
- **WHEN** final-freeze readiness is requested
- **THEN** the handoff reports committed but not fully deployed/verified, records the concrete differences and prepares the scoped remaining cut
- **AND** it does not tag the application final, overwrite peer work or execute an unapproved seed/migration/activation/publication

#### Scenario: Assessment recreation would change benchmark activation
- **GIVEN** an existing scoring demo seed has applicant or benchmark publish/activation side effects
- **WHEN** the non-OMR handoff recreation recipe is prepared
- **THEN** that seed is not used unchanged as an assessment-only production command; the safe exact-target baseline path is qualified separately
- **AND** the six-aptitude computations and staff editing remain in scope without fabricated source/norm/Kit readiness

### Requirement: GF-GOV-BENCH-51 — Production-bound handoff defaults preserve editing and lifecycle

An explicitly requested handoff seed mode SHALL permit production console execution only against the exact configured and resolved PostgreSQL database/host/port/user, verified write-PDO database/user and sole declared institution. Environment/configuration URL overrides and read/write splitting SHALL be refused. Explicit target confirmation, existing stage opt-ins/source hash and fresh actors SHALL remain required. Without this mode, existing private target/environment guards SHALL remain unchanged.

The combined handoff seed SHALL preflight every stage before initial writes and retain canonical per-stage transactions/receipts without an outer CMI authoring transaction. It SHALL import550 references inactive and preserve staff edits, source identities, benchmark heads/history and explicit lifecycle; unsupported pairs SHALL remain Unassigned. The assessment-only stage SHALL create the existing six-computation synthetic editable draft/preparation only when its named families are absent, with no generated norm values, approval, Active Kit, applicants, account/grant changes or benchmark publication/activation.

#### Scenario: Seed a fresh explicitly bound production target
- **GIVEN** an exact PostgreSQL target, existing foundation and freshly authorized catalog/benchmark/assessment actors
- **WHEN** the operator explicitly invokes the combined handoff seed in production mode
- **THEN** the inactive550 references, existing unreviewed benchmark defaults and six-computation draft are prepared without fabricating operational/scientific readiness
- **AND** a malformed target, stale resolved connection, URL/read-write override or missing actor refuses before initial writes

#### Scenario: Staff edits survive the production handoff seed repeat
- **GIVEN** existing edited benchmark, assessment and catalog definitions or used versions
- **WHEN** the exact guarded workflow repeats or resumes after a stage interruption
- **THEN** finished stages are preserved without duplicate identities, rewritten staff content, new published/Active state or synthetic applicant injection
- **AND** retained used/locked results and source provenance are not relabelled




### Requirement: GF-GOV-BENCH-52 — Exact publication preserves owner fences and recoverable current data

The bounded publisher SHALL bind the founder-authorized packet, immutable source/build and exact current three-service recipes/identities to a separately reviewed window. It SHALL preserve opaque environment, credentials, storage/TAM/non-code bindings and staff data, stage only approved source/build plus explicit predecessor assets, and retain old/new hashed assets through source-only recovery.

Rehearsal SHALL use a distinct private project/database, owned non-overlapping writable storage and no nested foreign storage mount; it SHALL never acquire production authority from its fixture acknowledgment. Production activation SHALL refuse missing current producer, custody, TAM writer closure, marker-drain acceptance or plan-bound paired-live-recovery evidence. Founder scope authorization and historical window acknowledgments SHALL NOT fabricate those facts.

#### Scenario: Recover an interrupted role replacement without a running app
- **GIVEN** a durably fenced packet and owned per-role create intents, with an app stopped and a maintenance container absent
- **WHEN** source-only recovery reconciles the exact known generations
- **THEN** it validates marker ownership independently of app availability, removes only an owned marker replay-safely, and makes a verified fenced app available before database probing
- **AND** it retains current data/import versions and every other role's outstanding create intent

#### Scenario: Reopening may have occurred before the final journal write
- **GIVEN** a persisted reopen intent and legitimate newer application data
- **WHEN** activation or source recovery resumes after interruption
- **THEN** it re-fences/drains writers and captures a fresh current protected baseline rather than reverting or rejecting data solely for differing from the pre-open snapshot
- **AND** no database/TAM backup is restored automatically

#### Scenario: A maintenance or forced worker would run before reopening
- **GIVEN** a queue command that bypasses maintenance or a continuous maintenance loop that ignores Laravel down mode
- **WHEN** the operator prepares/holds a cutover
- **THEN** unsupported/forced/expanded worker arguments are refused and maintenance remains staged stopped until the controlled reopening
- **AND** a foreign restore marker or unconfirmed137 stop stays held rather than being bypassed


### Requirement: GF-GOV-BENCH-53 — Exact education closure preserves authored content and explicit lifecycle

The approved closure SHALL inventory all13 maintained program drafts against the exact14 SHS identities and550 approved source-qualified bachelor references, distinguishing assigned, explicit Unknown and Unassigned regardless of source activation. A separate explicit completion command SHALL bind its reviewed document to the configured/resolved write target, actor, institution, cycle and immutable source/proposal hashes; it SHALL recompute all source proposals and preflight the complete batch before initial writes. Only existing supported missing defaults may be appended through ordinary Save; authored categories, rationale, Unknown rows, numeric/profile content, activation and history SHALL remain unchanged. Exact repeat and partial resume SHALL not append redundant revisions.

Ordinary public/staff/correction selection SHALL use the existing managed identity path after separately reviewed catalog lifecycle preparation. Seeds SHALL remain inactive-first and SHALL NOT activate or rate references. The bounded publisher MAY explicitly change only `EDUCATION_CATALOG_INTAKE_ENABLED=false` to `true` after verifying all564 exact reviewed active source IDs/versions and preserving every other environment/configuration binding and existing publication/recovery gate. No source-distinct same-name equivalence, historical backfill or automatic inference is authorized.

#### Scenario: Existing defaults were added after bootstrap drafts
- **GIVEN** saved BPEd/BSIT drafts omit the source-qualified legacySTEM proposals already present in current defaults
- **WHEN** the authorized operator reviews and applies exact completion
- **THEN** only those missing proposals are appended, at Moderate/Strong respectively, while original revisions and nonrelationship content remain exact
- **AND** repeating the original reviewed operation performs no additional Save or activation

#### Scenario: A later member is stale before batch execution
- **GIVEN** an exact reviewed13-program document and a subsequent staff edit to its final member
- **WHEN** the batch is submitted
- **THEN** it rejects before writing earlier members; a genuinely interrupted concurrent run remains recoverable through ordinary receipts and source versions

#### Scenario: Explicit lifecycle enables normal identity capture
- **GIVEN** separately reviewed source activation, qualified native intake and a fresh guarded publication window
- **WHEN** the managed switch is explicitly enabled and a new listed applicant submits
- **THEN** ID/version/choice/source snapshot persist and unsupported exact course pairs remain Unassigned
- **AND** Akiro's confirmed identity correction uses ordinary accepted amendment, preserving his recorded measures, documents/status and original unavailable commands


#### Scenario: Comparison readers overlap without weakening authority writers
- **GIVEN** one authorized comparison read holds its institution/staff/case read fence
- **WHEN** another authorized reader opens the same case and a real authority revocation is requested
- **THEN** the independent read completes without inference while the revocation remains excluded until the held read releases
- **AND** fresh rights are enforced after revocation; command capture/recheck/mutation callbacks retain exclusive fences and no lock timeout or retry policy is weakened


### Requirement: GF-GOV-BENCH-54 — Current-offering CMI comparison and result freshness

The system MUST project only currently active, admission-offered programs authorized for the exact institution, cycle, case, and benchmark-view scope. The same scoped course-status/freshness projection MUST serve applicant comparison and Release Day preparation. It MUST validate exact education identity and relationship, supported measures and units, required profile, selected source revision, full benchmark context, and current model schema/target contract. Unsupported, Unknown, Other, ALS, absent, or incomplete inputs MUST be `unavailable`, never unfinished, zero, or Low. Provider availability MUST be reported separately and MUST NOT shrink data eligibility or invalidate an otherwise matching saved result.

A result MUST be `current` only for a finite in-range genuine regression result whose evidence snapshot, education identity, selected revision, full-context digest, schema, target, and model contract match current state. Test-adapter, invalid, and mismatched results MUST NOT be current. Historical, unevaluated, unavailable, pending, failed, and uncertain outcomes MUST remain distinct. Only current successful results in the same exact comparable cohort MAY be score-sorted; tie order MUST be course code then stable course ID. A later failed attempt MUST NOT hide an earlier still-current success. Authorized coworkers MAY read matching current status/result without receiving the original actor's command key or changing the immutable actor-attributed `Operation` receipt.

#### Scenario: Compare current offerings without inference
- **GIVEN** an authorized staff member opens or expands the CMI comparison for a case
- **WHEN** the comparison loads the first five active offered programs or the staff member selects Explore more
- **THEN** it uses the shared scoped projection and existing `CmiComparisonPanel`/`createCmiConsultation` path
- **AND** GET, open, expand, select, switch, poll, and refresh perform no prediction and enqueue no work

#### Scenario: Unsupported or incomplete course pair
- **GIVEN** the applicant has Unknown/Other/ALS identity, no exact relationship, incompatible or absent measures/units, or incomplete profile/full context for a course
- **WHEN** the course status is projected
- **THEN** it is unavailable with its precise blocker and is not presented as an unfinished or low-scoring pair
- **AND** independent current results and provider availability remain separately visible

#### Scenario: Current and historical result cohorts
- **GIVEN** saved genuine results include current and stale contexts, a later failed attempt, and an authorized coworker's current success
- **WHEN** the projection is read
- **THEN** only matching finite successful results are current and comparable, with ties ordered by course code/ID
- **AND** the older still-current success remains visible after the later failure, while historical and non-success states remain in separate groups
- **AND** coworker visibility does not transfer receipt ownership or expose another actor's replay key

### Requirement: GF-GOV-BENCH-55 — Explicit Release Day CMI pair preparation

The system MUST add CMI preparation to the existing Release Day session row menu and provide one session-scoped page with active assigned students, 25 students per page, expandable current-offering course states, and explicit per-pair selection. A server-revalidated confirmation preview MUST identify the exact student/course/context pairs. Each request MUST contain at most 50 unique explicit pairs and MUST atomically reject stale, duplicate, foreign, unauthorized, non-offered, or no-longer-assigned selections. Hidden cross-page select-all is prohibited.

One additive CMI pair-work table MUST enforce a database unique key over institution, admission attempt, offered program, and pinned context identity and retain the original actor, exact session/assignment reference, durable claim token/expiry, stable command key, and work state. The same claim Action MUST guard individual Evaluate and batch preparation. A new command key MUST NOT bypass an active claim. Current matching success MUST be skipped; historical results remain visible; authorized coworkers may join status/result reads without changing the original execution actor or `Operation` receipt. Uncertain work MUST never auto-retry and MUST require a separately reviewed new attempt.

The course status projection MUST expose a non-identifying `review_retry_allowed` boolean only to the original execution actor while current authority remains. For `uncertain` work, a new attempt MUST require `reviewed_new_attempt: true` on both the exact preview and confirmation; that flag is bound to the preview token and pinned context. The individual Evaluate request uses the same explicit intent. A fresh command key by itself MUST NOT clear uncertainty or create another claim. An authorized coworker may view status/result but cannot authorize or own that retry; the prior `Operation` remains attributed and unchanged.


#### Scenario: Confirm exactly the reviewed pairs
- **GIVEN** the staff member selected eligible pairs from visible student/course rows
- **WHEN** the confirmation preview is submitted with no more than 50 unique pairs
- **THEN** the server rechecks each exact identity, context, offered program, actor authority, session membership, and assignment before claiming any pair
- **AND** only that explicit set is claimed and dispatched; no cross-page or preference-based pairs are added

#### Scenario: Stale, duplicate, foreign, or over-limit selection
- **GIVEN** a submitted pair is duplicated, exceeds 50, no longer matches its pinned context/assignment, or is outside the actor/institution/session scope
- **WHEN** the batch is confirmed
- **THEN** the entire request is rejected before any new pair is claimed or queued
- **AND** the affected existing work/receipt remains unchanged

#### Scenario: Batch and individual Evaluate race
- **GIVEN** two staff, or batch and individual Evaluate, concurrently request the same student/course/context
- **WHEN** their claims race in PostgreSQL
- **THEN** the unique claim and shared Action produce one execution owner and one durable claim
- **AND** other authorized staff may read status/result but cannot replace the owner or bypass the claim with a fresh command key

#### Scenario: Uncertain work requires original-actor reviewed retry
- **GIVEN** a pair is uncertain and the original execution actor still has current authority
- **WHEN** that actor previews and confirms a new attempt with `reviewed_new_attempt: true` for the exact current context
- **THEN** a new command key may be claimed only after the exact context and actor are rechecked
- **AND** the earlier `Operation` remains unchanged and the pair is not automatically redispatched
- **WHEN** an authorized coworker submits that retry intent or the original actor submits a fresh key without it
- **THEN** the server rejects the retry while preserving read-only status/result access

### Requirement: GF-GOV-BENCH-56 — Pinned CMI execution, recovery, and isolated operations

After commit, the dedicated worker MUST reauthorize the original execution actor and verify exact current session membership/assignment, offered program, and pinned CMI context before invoking the existing `EvaluateCmiCommand`. The command MUST enforce the pinned context within its fresh capture/recheck fence; changed context MUST NOT be silently recaptured. Existing `Operation` receipts remain actor-attributed and immutable after completion. An already committed receipt MUST reconcile interrupted work acknowledgment without another prediction. Stale/revoked/removed assignments MUST NOT execute.

The dedicated `cmi-preparation-worker` MUST start in normal Compose without an opt-in profile, with one replica/consumer. App and dedicated worker MUST resolve `CMI_PREPARATION_ENABLED` consistently: true by default, with explicit false respected. It MUST use 210-second job, 240-second worker, 120-second provider, 180-second command and 300-second queue visibility budgets; incompatible budgets MUST refuse execution. Shared/default worker configuration MUST NOT change. CMI MUST NOT block result printing/release or human admission decisions. Founder operational approval authorizes a guarded complete source/assets/additive migration deployment to `nexiam.dxtechph.online`, preserving live data/credentials/results/unrelated services and reusing the authorized genuine model runtime. No bulk inference/reset is permitted. CI/CD wiring MUST use a verified existing deployment workflow; no deployment may bypass exact packet/plan checks.

#### Scenario: Interrupted acknowledgment after a committed receipt
- **GIVEN** `EvaluateCmiCommand` committed its original successful `Operation` but the worker stopped before updating pair-work status
- **WHEN** the same claim is reconciled
- **THEN** the existing receipt is attached to the work status without another provider call or a new actor-bound receipt

#### Scenario: Provider outcome becomes uncertain
- **GIVEN** provider execution began but no trustworthy terminal response/receipt was committed
- **WHEN** the work lease expires or the worker is interrupted
- **THEN** the pair is shown as Uncertain and is not automatically dispatched again
- **AND** retry requires an explicit newly reviewed attempt after status/context review

#### Scenario: Isolated qualification does not change live operations
- **GIVEN** the isolated Compose/PostgreSQL target and synthetic demo data
- **WHEN** desktop/mobile behavior, duplicate races, zero-inference reads, and one bounded genuine result are exercised
- **THEN** the default/shared worker configuration, live catalog/data, Akiro record, and live CMI receipts remain unchanged
- **AND** the handoff distinguishes committed/private verification from deployment

#### Scenario: Normal deployment includes the dedicated worker
- **GIVEN** no explicit `CMI_PREPARATION_ENABLED` override
- **WHEN** normal Compose configuration is rendered without profiles
- **THEN** the app and one dedicated preparation worker are enabled with matching approved budgets
- **AND** the shared queue service definition is unchanged

#### Scenario: Operator explicitly disables preparation
- **GIVEN** `CMI_PREPARATION_ENABLED=false`
- **WHEN** app and dedicated-worker configuration is resolved
- **THEN** both refuse new preparation execution consistently
- **AND** saved current results remain readable without inference

#### Scenario: CMI unavailable does not gate a human decision
- **GIVEN** an authorized Guidance actor opens a ready applicant case with a current individually prepared result
- **AND** the current offered-course CMI statuses are all `Unavailable`
- **WHEN** the protected applicant workspace renders
- **THEN** the existing desktop `Record Decision` and mobile `Record` actions remain enabled and open the ordinary human decision form
- **AND** CMI status causes no decision write or inference on page open
- **AND** a Program Head or actor without current Guidance decision authority does not receive the Guidance decision action
- **AND** the existing individual-result readiness gate remains in force when that result is not prepared

### Requirement: GF-GOV-BENCH-57 — Complete provisional CMI education mappings

The current CMI defaults MUST preserve pathway and exact source namespace/key across all 13 offered programs, the 14-entry SHS manifest, and all 550 HEIDA previous-program observations: 7,332 exact pairs. Each pair MUST receive one of Very strong, Strong, Moderate, or Low in the current editable default map, with a concise rationale and an honest evidence-basis label: cited curriculum, general domain knowledge, or provisional inference. Every row MUST remain `unreviewed`.

The four tiers MUST reflect plausible curricular overlap: Very strong means direct or multiple core-domain overlap; Strong means several meaningful adjacent areas; Moderate means one material shared area or broad-pathway context; Low means limited identifiable shared foundations. Low MUST NOT mean unknown, missing evidence, or a penalty. Unassigned MUST NOT be used solely because a direct source-curriculum citation is unavailable; any actual Unassigned pair MUST name why no defensible relationship remains.

HEIDA observations establish exact title/region source identity only. A HEIDA title MUST NOT be described as evidence of its institution's curriculum, academic year, completed courses, outcomes, equivalence, or learner attainment. Every relevant proposal MUST disclose those missing facts. No relationship may assert completion, transfer credit/equivalence, individual fit, eligibility, or admission outcome. Same-title HEIDA observations MUST retain separate exact namespace/key rows.

The current reviewed 7,332-pair inventory contains 4,505 Low, 2,267 Moderate, 415 Strong, 145 Very strong, and zero Unassigned pairs. Separately review the six legacy `application-suggestions.json#programs` identities without merging them into HEIDA: BPEd → elementary education Moderate, BSEntrep → entrepreneurship Strong, BPA → business administration Moderate, BA-EL → secondary education Moderate, BA-Psych → business administration Moderate, and BASS → secondary education Moderate.

The existing `CmiBenchmarkDefaultsSeeder` MUST consume `UnreviewedCmiDefaults` through the existing guarded clean-scaffold chain. No second seeder or broad/default `DatabaseSeeder` reset path may be added. This change MUST NOT run a seed/reset, change live data or applicant drafts, run inference, or deploy. Client visibility requires a later guarded source release and a separately authorized fresh setup through the existing clean-scaffold seeder.

#### Scenario: Every exact source pair has a rationale-bearing default
- **GIVEN** the validated current 14-entry SHS manifest, 550-entry HEIDA package, and 13 offered target programs
- **WHEN** the existing `UnreviewedCmiDefaults` resolves each target
- **THEN** it emits 14 exact `new` SHS and 550 exact `transferee` HEIDA rows per target, with 7,332 unique source pairs overall
- **AND** each row has an allowed tier, `unreviewed` status, basis label, citations, missing-evidence caveat, and unchanged exact namespace/key
- **AND** same-title HEIDA observations remain separate rows

#### Scenario: Provisional evidence does not become applicant fact
- **GIVEN** a HEIDA title-only source observation or SHS pathway identity without an individual transcript
- **WHEN** the default proposal is authored
- **THEN** its evidence basis and missing source/learner facts remain explicit
- **AND** Low describes limited overlap, not unknown or penalty
- **AND** the proposal does not establish course completion, transfer equivalence, eligibility, or admission

#### Scenario: Six legacy suggestions keep separate reviewed identities
- **GIVEN** the six separate `application-suggestions.json#programs` identities
- **WHEN** the complete 7,332-pair defaults are resolved
- **THEN** each of the six retains its exact legacy namespace/key and its own rationale, provisional basis, citation, and `unreviewed` status
- **AND** BPEd → `program-elementary-education` is Moderate, BSEntrep → `program-entrepreneurship` is Strong, and the other four named source/target pairs are Moderate
- **AND** none is merged into an identically titled HEIDA observation

#### Scenario: Existing clean scaffold remains the only seed path
- **GIVEN** a later authorized, disposable fresh setup and passing exact-target/actor preflights
- **WHEN** the operator explicitly invokes the existing `CapstoneHandoffDefaultsSeeder` path
- **THEN** the current `CmiBenchmarkDefaultsSeeder` writes these editable unreviewed proposals through its existing versioned Save boundary
- **AND** no broad/default reset, live applicant update, or second seeder is introduced
- **AND** this mapping change itself performs no seed, reset, inference, live write, or deployment
