## ADDED Requirements

### Requirement: Versioned Test Kit families and candidate integrity
The system MUST provide institution-scoped Test Kit families with explicitly numbered immutable versions. Each version MUST bind one compiled Answer Sheet version, one finalized Booklet version, that Booklet's exact finalized Set A, its applicable approved instrument/profile and scoring contract, provenance class, and a canonical versioned manifest. The system MUST validate institutional ownership, same-version relations, Booklet-to-sheet relation, Set-to-Booklet relation, exact profile/item mapping and manifest integrity on the server. A family MAY have multiple versions and an institution MAY have multiple families; the system MUST NOT infer a global latest version, institution-wide singleton or cycle singleton.

#### Scenario: Create a candidate from exact eligible materials
- **WHEN** an authorized staff member creates a kit version from a compiled sheet, finalized compatible Booklet and its exact finalized Set A with coherent approved profile dependencies
- **THEN** the system creates a candidate with immutable pins and a server-generated canonical manifest hash

#### Scenario: Reject mismatched or incomplete assembly
- **WHEN** submitted materials cross institutions, reference a different sheet, Set, profile, item map, or are not compiled/finalized
- **THEN** the system rejects the candidate and creates no operationally eligible version

#### Scenario: Preserve exact Set A selection
- **WHEN** a candidate is created for ordinary kit use
- **THEN** it pins the exact Set A identity, order and key hash and does not select a first Set, infer a Set from QR/marks, or expose a new alternate-set matrix

### Requirement: Component readiness is distinct from kit lifecycle
The system MUST treat sheet compilation and Booklet finalization as component readiness only. Component readiness MUST NOT independently authorize production use or imply an Active kit. Kit progress and blockers MUST be derived from component, profile, source, acceptance and qualification evidence; the system MUST NOT persist a mutable generic ready flag.

#### Scenario: Compiled and finalized components remain non-operational
- **WHEN** a sheet is compiled and a compatible Booklet/Set is finalized without an Active accepted kit
- **THEN** those components remain usable for candidate preparation but cannot authorize new paper-backed production use

#### Scenario: Progress is derived
- **WHEN** kit detail is projected
- **THEN** it reports the current derived preparation, acceptance, source/physical hold and lifecycle state from authoritative records rather than a mutable ready boolean

### Requirement: Independent acceptance and bundle-owned lifecycle
The system MUST separate candidate rehearsal and acceptance from activation. Only a separate authorized, freshly validated activation command may make one candidate version Active, and activation MUST require a current passing selected acceptance receipt plus all applicable source, profile, applicability and physical qualification predicates. A software-accepted candidate MAY remain held from institutional activation. Multiple families MAY each have an Active version; the system MUST enforce no more than one Active version within a family and a successor MUST retire only its own family predecessor.

#### Scenario: Rehearse without Active status
- **WHEN** a valid candidate is selected for OMR Test rehearsal
- **THEN** the system permits candidate acceptance workflow without making the kit or components Active

#### Scenario: Completed diagnostic cannot activate
- **WHEN** a diagnostic run completed successfully but lacks a current passing selected bundle acceptance receipt
- **THEN** activation is denied

#### Scenario: Physical or source gate remains pending
- **WHEN** software acceptance passes but required institutional source rights, independent expected outputs, or genuine physical qualification evidence is absent
- **THEN** the candidate remains explicitly held and activation/live use is denied without fabricating evidence

#### Scenario: Activate a successor in one family
- **WHEN** an authorized actor activates an eligible successor version under the family lock
- **THEN** only that family's prior Active version is retired and no other family or session's frozen material pins are changed

### Requirement: Retirement and revocation preserve history
Ordinary retirement MUST prevent new unbound use while preserving legitimate already-pinned started/completed sessions, accepted claims, scores and history. Attributable revocation or hold MUST block affected future ingress or commits under the adopted policy while preserving evidence and accepted history; it MUST NOT delete evidence or silently unreleased/release results. The system MUST NOT infer post-finalization correction, withdrawal or release consequences outside the existing TIS/D-043 authority.

#### Scenario: Retire with a pinned active sitting
- **WHEN** a kit version is retired after a legitimate session has frozen its exact material snapshot
- **THEN** new unbound publication/issuance is denied while the existing pinned session can continue under its frozen contract

#### Scenario: Revoke before a new commit
- **WHEN** a version is placed on an attributable revocation hold before a new affected ingress/commit
- **THEN** that new operation is denied while prior capture, receipt, result and document history remain unchanged

#### Scenario: Preserve future history using a fresh fixture
- **WHEN** the lifecycle contract is tested
- **THEN** retirement/revocation behavior is proven with newly created fixtures and does not require migrating or classifying current records

### Requirement: Scoped governance and attributable mutations
All candidate, acceptance-selection, activation, retirement and revocation mutations MUST use GF-21 CapabilityAuthorizer with institution/resource scope and contextual duty, fresh authorization inside locked mutation, expected revision, scoped idempotency key, exact-payload fingerprint and atomic redacted audit. Kit governance MUST use explicitly mapped scoped assessment-catalog authority; Booklet content and OMR capture privileges MUST remain separate. Exact replay MUST return the existing receipt after fresh disclosure checks; same key with a different payload MUST conflict.

#### Scenario: Deny an out-of-scope actor
- **WHEN** an actor lacks the required capability or institution/resource scope
- **THEN** the server denies the command regardless of UI visibility, role helper, browser-supplied scope or AI context

#### Scenario: Resolve a replay and payload conflict
- **WHEN** an authorized command is retried with its exact idempotency payload or reuses its key for a different payload
- **THEN** exact replay returns the original receipt and differing payload is rejected as a conflict

#### Scenario: Audit failure is atomic
- **WHEN** persistence of required audit evidence fails during a lifecycle command
- **THEN** the lifecycle mutation and command receipt roll back together

### Requirement: Honest kit management interface
The existing Exam Materials entry MUST expose a compact family/version list and history with explicit separate candidate creation, detail, activation, retirement and revocation actions. It MUST retain direct links to existing sheet and Booklet authoring rather than embedding a kit mega-editor. The UI MUST expose empty, preparing, incompatible, denied, stale/conflict, accepted-software-with-hold, eligible activation, active, retired and revoked states and MUST NOT label software acceptance as physical qualification or institutional readiness.

#### Scenario: Staff create from the list
- **WHEN** staff start a candidate from Exam Materials
- **THEN** the interface shows separate exact eligible sheet, finalized Booklet and Set A choices, mismatch reasons and links to existing component workspaces

#### Scenario: Candidate has software acceptance but physical hold
- **WHEN** the selected receipt is current and passed but genuine source or physical qualification is absent
- **THEN** the detail page shows the accepted software evidence and the specific hold separately, with activation unavailable

#### Scenario: Stale detail state
- **WHEN** a concurrent command changes the kit revision before staff submit a lifecycle action
- **THEN** the server rejects the stale action and the page offers a truthful refresh/review state rather than overwriting newer state

### Requirement: Kit-first families and separately revisioned preparation
The system MUST create a stable institution-owned Test Kit family from code/name before any profile, Answer Sheet or Booklet is selected or exists. A family MAY have zero sealed versions. Editable selections MUST belong to a separate `TestKitPreparation` aggregate with its own revision; they MUST NOT be represented as nullable or incomplete `TestKitVersion` material pins. A family MUST have at most one open preparation; closed preparations and their assembled authoring contexts MUST remain immutable history. Preparation references MUST be exact, same-family/institution/provenance validated and optional until assembly. A preparation started from a prior assembled preparation MAY preserve that predecessor's authoring snapshot in a separate immutable `source_context_json` and digest; this is historical context only, never the working edit target or a production norm pin. A new open preparation's `assembly_context_json` and digest MUST remain null until successful assembly. No persisted generic ready flag is permitted.

#### Scenario: Create a zero-version kit
- **GIVEN** an authenticated staff actor freshly authorized for the persisted institution's assessment-catalog scope
- **WHEN** the actor submits only a unique kit code and name
- **THEN** the system persists the family and one revision-1 open preparation with server-resolved institution and provenance, and creates no component, approval or sealed version

#### Scenario: Open and refresh a zero-version kit
- **GIVEN** a family with an open preparation and no sealed versions
- **WHEN** staff open or refresh the canonical family route
- **THEN** the system displays its Preparing state without creating or changing records, fabricating a candidate or generating a trial/lifecycle URL; an invalid explicit version route is not found and never falls back to latest

#### Scenario: Start from an assembled predecessor
- **GIVEN** the latest family preparation is assembled with an immutable authoring context
- **WHEN** an authorized actor explicitly starts a new preparation
- **THEN** the new preparation may retain that snapshot only as separate immutable source context, starts with null assembly context, and edits only its explicitly selected exact profile/norm version and current lock version

#### Scenario: Select exact working revisions
- **GIVEN** an open preparation and same-institution eligible material/profile/norm versions
- **WHEN** an authorized actor selects exact IDs and saves against the current preparation revision
- **THEN** only those explicit validated references persist and preparation revision advances once; foreign ownership/provenance and stale revisions are rejected without lost updates

### Requirement: Exact Test Setup authoring and assembly boundary
The system MUST provide one authorized Test Setup context for Subtests and Aptitude Scoring, each combining its existing subtest/formula authoring with exact norm conversion interval-table authoring. Saves MUST target the exact selected editable profile and norm revisions, preserve norm-specific metadata, include explicit empty-table clearing, and atomically save all component changes and preparation selection under preparation/profile/norm counters. The system MUST keep approved versions read-only and require existing successor actions. Assembly MUST consume only locked preparation selections, invoke the existing authoritative immutable assembler, and atomically close the preparation with an immutable, hashed authoring context associated to the resulting sealed version. This context MUST NOT alter the OMR material manifest, imply norm approval/scientific applicability, or alter production scoring/conversion consumers. Incomplete assembly MUST leave preparation open and create no candidate.

#### Scenario: Save exact Subtests and Aptitude Scoring setup
- **GIVEN** an authorized actor has selected editable exact profile and norm revisions in an open preparation
- **WHEN** the actor saves subtests, existing raw formulas, norm metadata, and interval tables using current preparation/profile/norm revisions
- **THEN** all changes save atomically against those exact identities, each relevant counter advances once, and a stale counter rolls back the entire save

#### Scenario: Clear a selected norm draft's tables
- **GIVEN** an editable exact norm version is selected and currently has conversion intervals
- **WHEN** Test Setup submits an explicit empty table collection
- **THEN** the selected draft's intervals are cleared rather than silently retained or interpreted as an omitted save

#### Scenario: Protect preparation authoring context
- **GIVEN** a preparation contains confidential norm table content
- **WHEN** ordinary list/detail or provider-safe projections are read
- **THEN** the table content is absent; only an authorized Test Setup context can project the exact selected content and preparation selection does not grant component authoring/content capabilities

#### Scenario: Assemble exact selected preparation
- **GIVEN** an open preparation contains exact valid approved profile, compiled sheet, and finalized Booklet/Set A selections
- **WHEN** an authorized actor requests assembly using current preparation and family version counters
- **THEN** the existing assembler creates a sealed candidate from those exact selections and the system atomically closes the preparation with its hashed exact authoring context; no norm approval, institutional applicability or production scoring authority is implied

#### Scenario: Block incomplete assembly without losing draft
- **GIVEN** an open preparation is incomplete, stale or incompatible
- **WHEN** assembly is attempted
- **THEN** no candidate is created, the preparation remains editable and derived blockers explain the missing or invalid exact selection

#### Scenario: Preserve closed preparation history
- **GIVEN** a preparation has been assembled and closed
- **WHEN** an actor attempts to edit/delete it or a later preparation is started
- **THEN** the closed row/context remains unchanged and later work uses a distinct open preparation

### Requirement: Kit-first navigation and least-privilege component access
The Setup assessment entry MUST make Test Kits the primary destination. Standalone resource libraries MUST expose only Answer Sheets and Booklets; routine standalone Test Profile and Norm Package catalog links and obsolete hub callers MUST be removed, not merely hidden. Existing canonical nested kit routes, Studio/Booklet destinations and dedicated component endpoints MUST remain intact for authorized context/history use. Test Setup may combine profile/norm authoring without advertising those catalogs. Kit/preparation context MUST be server-verified navigation, never authorization; component capability checks and confidential projection boundaries remain independent. An open preparation MAY supply an exact `authoring_booklet_version_id` solely as verified Booklet workspace context, separate from the actual selected `booklet_version_id`; this context MUST be same-institution, same-provenance, canonical-route constrained, non-mutating on GET, and forbidden for sealed-version contexts. Creating/copying/managing a Booklet from this context MUST open an explicitly chosen new editable version without implicitly attaching it to the kit.

#### Scenario: Follow primary assessment navigation
- **GIVEN** staff use Setup's assessment navigation and resource-library links
- **WHEN** they choose the assessment destination
- **THEN** Test Kits is primary and the only standalone libraries offered are Answer Sheets and Booklets; no routine Test Profiles or Norm Packages catalog navigation is advertised

#### Scenario: Preserve canonical component routes
- **GIVEN** an actor has the appropriate independent component capability and a verified kit/preparation context
- **WHEN** they open the existing nested kit, Studio, Booklet or dedicated component endpoint
- **THEN** the canonical route remains available and preserves verified return context without creating a kit-lock inversion or elevating the actor's capabilities

#### Scenario: Deny navigation without component privilege
- **GIVEN** an actor can manage a kit but lacks an independent Studio or Booklet capability
- **WHEN** the kit detail is projected or the actor follows a component action
- **THEN** privileged component props are not disclosed and the action is denied or honestly unavailable, regardless of navigation context

#### Scenario: Open a separate Booklet authoring version from preparation
- **GIVEN** an open preparation with a verified same-institution and same-provenance kit context, including a kit with no selected Booklet
- **WHEN** an authorized actor explicitly chooses Create/Copy/Manage to open an editable Booklet version
- **THEN** the server carries only that exact `authoring_booklet_version_id` and verified Back-to-Kit context on the canonical Booklet route, displays a concise “Not selected for {kit}” notice when applicable, and leaves the actual `booklet_version_id` selection unchanged until an explicit preparation save

#### Scenario: Reject Booklet workspace override without changing selection
- **GIVEN** a sealed-version context or mismatched institution, provenance, preparation, or route family
- **WHEN** a request supplies `authoring_booklet_version_id` or a Booklet page is loaded
- **THEN** the context is rejected; GET performs no preparation-selection write and no Booklet version is implicitly attached

#### Scenario: Keep external evidence holds independent
- **GIVEN** a software candidate lacks required official source/rights or genuine physical qualification
- **WHEN** its software status and activation eligibility are projected
- **THEN** the applicable source and physical holds remain separate and explicit, and neither preparation nor Test Setup invents, waives or claims that evidence

### Requirement: Kit-first session draft intent without component fallback
Exam-session create/edit SHALL expose one exact Test Kit version selector and MAY persist a draft with no kit attached. An unattached draft SHALL NOT imply genuine no-paper applicability or publication/scoring eligibility. The session HTTP material input SHALL reject independent Booklet selection; kit-selected Booklet/profile fields SHALL be resolved by the server and cleared if the kit is explicitly detached. The UI SHALL NOT switch to a standalone Booklet form when no kit is available, nor implicitly attach a sole kit to new/unbound work.

#### Scenario: Prepare a schedule before automated materials exist
- **WHEN** authorized staff saves a valid Simple-capacity draft with no kit
- **THEN** the schedule persists with no fabricated component pins
- **AND** existing publication/material/scoring gates remain unchanged

#### Scenario: Attach a kit with an independent intrinsic Booklet
- **WHEN** staff chooses a same-institution valid exact kit version for draft intent
- **THEN** the server resolves its exact Booklet/profile pins without requiring the Booklet to own the kit's Answer Sheet
- **AND** forged independent Booklet input cannot override the kit
- **AND** publication preflight and new snapshots resolve the Answer Sheet from the same exact kit, retaining all operational eligibility gates and existing snapshot history

#### Scenario: Preserve seating independence
- **WHEN** staff changes Simple capacity to permitted assigned seating or back
- **THEN** kit selection is not changed by the seating mode
- **AND** draft incomplete-material allowance does not waive arrangement validity, explicit-clear guards, publication gates or frozen historical material snapshots
