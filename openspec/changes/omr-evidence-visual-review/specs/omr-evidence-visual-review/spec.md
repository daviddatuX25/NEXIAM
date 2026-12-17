## ADDED Requirements

### Requirement: Immutable machine evidence and separate review truth

The system SHALL preserve source scan pixels and normalized machine item output as immutable evidence. A human review SHALL be stored as a separate revision and SHALL NOT overwrite, redraw, or relabel the machine observation.

#### Scenario: Reviewer changes a detected answer
- **WHEN** a reviewer selects an option different from a definite machine selection and supplies the required reason
- **THEN** the system appends a review revision bound to the machine evidence hash
- **AND** the source/aligned assets and machine selection remain byte- and value-identical

#### Scenario: Reviewed item is displayed
- **WHEN** an item has a current review revision
- **THEN** the UI shows a Reviewed badge and detected-to-reviewed text
- **AND** it does not draw the reviewed choice as a machine fill on the image

### Requirement: Candidate-complete answer-key-blind machine envelope

The detector response SHALL report state, selected option, ordered unique observed options, per-option observations, confidence when qualified, and issue codes. The detector SHALL NOT receive or return the expected/correct option or a correctness classification.

#### Scenario: Definite machine mark
- **WHEN** the detector classifies an item as marked
- **THEN** exactly one allowed observed option is present
- **AND** `selected_option` equals that observed option

#### Scenario: Ambiguous multiple mark
- **WHEN** the detector classifies an item as ambiguous
- **THEN** at least two allowed observed options are retained
- **AND** no selected option is asserted

#### Scenario: Invalid provider cardinality
- **WHEN** a provider returns duplicate/unknown options or a state inconsistent with its candidate count
- **THEN** Laravel rejects the response as typed invalid evidence
- **AND** no reviewable or effective answer is produced

#### Scenario: Expected answer isolation
- **WHEN** Laravel invokes any real or synthetic detection provider
- **THEN** the request omits the challenge/booklet expected answer and correctness fields
- **AND** Laravel joins expected truth only after machine evidence is persisted

### Requirement: Provenance-bound crop geometry

Every reviewable item SHALL use the pinned native geometry and aligned-image coordinate space. The evidence contract SHALL provide aligned asset dimensions/hash/page, item crop rectangle, option rectangles, geometry manifest hash, and evidence version.

#### Scenario: Full aligned image crop
- **WHEN** a review crop is rendered from the aligned page
- **THEN** the item and option rectangles are transformed from the same normalized page coordinate space
- **AND** overlays remain registered at page edges and corners

#### Scenario: Residual physical bubble displacement
- **WHEN** a globally rectified physical page retains bounded local displacement between nominal option rectangles and printed bubble rings
- **THEN** the detector registers the complete row without expected-answer input and may refine each uniquely matched option center independently
- **AND** weak, incomplete, ambiguous, or out-of-bound ring evidence retains the pinned geometry rather than inventing a correction

#### Scenario: Dedicated crop asset
- **WHEN** a dedicated crop image is returned
- **THEN** its aligned-page source rectangle and asset hash are returned with it
- **AND** option coordinates are transformed through that source rectangle rather than guessed

#### Scenario: Missing or stale geometry
- **WHEN** image dimensions, asset hash, geometry hash, page number, or coordinate transform is missing or inconsistent
- **THEN** the item shows a typed evidence-unavailable/stale state
- **AND** review save and effective-answer application are blocked

### Requirement: Layered bubble evidence visualization

The shared renderer SHALL use translucent bubble fills for machine observations and a geometrically larger independent outer ring for an expected option. Color SHALL be supplemented by shape/pattern and textual state.

#### Scenario: Definite expected match
- **WHEN** a marked machine option equals the expected option
- **THEN** that bubble has a translucent green machine fill and a larger green expected ring

#### Scenario: Definite mismatch
- **WHEN** a marked machine option differs from the expected option
- **THEN** the machine option has a translucent red fill
- **AND** the expected option has a separate larger green outer ring

#### Scenario: Blank with expected answer
- **WHEN** the machine state is blank and an expected option exists
- **THEN** no machine fill is drawn
- **AND** only the expected option receives the larger green ring

#### Scenario: Expected option among ambiguous candidates
- **WHEN** the machine state is ambiguous and the expected option is one observed candidate
- **THEN** every observed candidate has an amber/yellow fill
- **AND** the expected candidate also has the larger green outer ring

#### Scenario: Ambiguous candidates exclude expected option
- **WHEN** the machine state is ambiguous and the expected option is not observed
- **THEN** only observed candidates have amber/yellow fills
- **AND** the expected option independently has the green outer ring

#### Scenario: Untested evidence without expected truth
- **WHEN** no expected option is available
- **THEN** machine observations use neutral blue styling
- **AND** no correctness color or expected ring is shown

#### Scenario: Unreadable evidence
- **WHEN** the machine state is unreadable
- **THEN** the renderer does not assert a selected-answer fill
- **AND** it shows an amber textual/pattern state and only candidate hatching actually present in machine evidence

#### Scenario: Accessible interpretation
- **WHEN** a reviewer uses a screen reader, forced colors, or keyboard focus
- **THEN** each bubble and item exposes machine, expected, review, and issue state in text/ARIA
- **AND** the workbench remains understandable without color alone

### Requirement: Shared workbench across verification and grading

Sheet Builder verification and production grading SHALL consume the same normalized evidence query, overlay renderer, list/detail behavior, filters, and review controls. Host pages SHALL provide context routing and orchestration only.

#### Scenario: Equivalent item evidence
- **WHEN** equivalent machine/geometry data is opened in either host
- **THEN** both hosts render the same bubble layers and state labels

#### Scenario: Hybrid spatial inspection
- **WHEN** aligned evidence has valid page dimensions and mapped item geometry
- **THEN** the workbench presents the full aligned sheet as the primary inspection surface with all mapped bubble layers in one SVG coordinate system
- **AND** selecting an item derives its detail crop, state, and issue rail from that same page-level geometry without a second coordinate source

#### Scenario: Evidence filtering
- **WHEN** staff filter the review queue
- **THEN** the workbench offers only `All` and `Needs review`
- **AND** filtering is performed by the server query with stable pagination while area/part group selectors, visible page-size controls, and report-style page or mismatch summaries remain absent

#### Scenario: Bounded evidence page
- **WHEN** a workbench page is loaded
- **THEN** at most 50 detailed review items are returned, defaulting to 25
- **AND** the page-level spatial map is bounded to 500 lightweight items
- **AND** the full sheet uses one image request and one SVG overlay surface without one image request per option

#### Scenario: Minimal synchronized inspection modes
- **WHEN** staff inspect a capture
- **THEN** the workbench offers only `Raw`, `Stencil`, and `Markings`
- **AND** the selected mode controls both the full-sheet canvas and every queue crop through the same overlay semantics
- **AND** `Raw` shows captured pixels without overlays, `Stencil` masks non-expected bubbles while preserving the expected bubble, and `Markings` shows accessible machine and expected evidence
- **AND** `Stencil` does not disclose expected truth during blind review and fails safely when expected geometry is unavailable

#### Scenario: Compact sheet and attempt identity
- **WHEN** evidence pagination or filtering excludes detailed identity rows
- **THEN** the workbench still derives the Examinee ID from the bounded full-sheet map and presents it with the Answer Sheet No. as required sheet identity
- **AND** referenced applicant, exam-session, schedule, room/seat, and score data are supplied by the host after attempt matching rather than embedded in diagnostic evidence
- **AND** Sheet Builder supplies explicitly simulated referenced data while production unmatched state remains explicit and never receives fabricated values
- **AND** desktop presents label-above-value ticket cards with score rightmost, while mobile keeps only Examinee ID, matched applicant name, and score in its sticky identity header
- **AND** optional configured image-only sheet components remain behind `View more` without increasing the default header height
- **AND** selecting the Examinee ID reveals the rectangular write-in cells and per-digit bubble evidence required to inspect or correct it

#### Scenario: One contextual item editor
- **WHEN** staff select an item from the sheet or queue
- **THEN** one compact review surface owns that item’s evidence and edit controls without repeating a second per-item detail list
- **AND** a definite detected item uses the entry label `Edit`, while blank, ambiguous, unreadable, low-confidence, or unresolved evidence uses `Mark`
- **AND** both labels open the same decision editor while persisted decisions remain `confirm_machine`, `set_option`, `blank`, or `unresolved`
- **AND** the editor appears as an anchored surface on desktop and a bottom sheet on mobile rather than expanding a queue row

#### Scenario: Review-first selected-item workspace
- **WHEN** staff select an issue from the full-sheet map or issue rail
- **THEN** the same workspace keeps the zoomable sheet visible while presenting the selected crop, confidence, expected-versus-detected meaning, and plain-language review decisions together
- **AND** supplementary provenance or technical explanation does not displace the decision controls

#### Scenario: Modal-owned adaptive test review
- **WHEN** a physical test has analyzed capture evidence awaiting staff review
- **THEN** the Stage 3 checkpoint card exposes only review completion status and a `Review` entry point
- **AND** completing the test review or requesting a recapture is available only inside the evidence modal when the host supplies and authorizes those actions
- **AND** desktop uses a portrait-canvas-first layout with an approximately 64/36 sheet-to-review-rail split
- **AND** mobile initially shows the queue as one 42–48px row containing `All`, `Needs review`, `Raw`, `Stencil`, `Markings`, and an expansion control
- **AND** the collapsed queue shows no title, explanatory copy, column header, or item rows
- **AND** scrolling into review collapses the sticky identity header to one line and expands the queue to approximately 45–55 percent of the viewport
- **AND** the expanded queue keeps the combined filter/mode row and its column header sticky above independently scrolling item rows
- **AND** the completion action bar remains compact and does not grow with the queue

#### Scenario: Three-checkpoint rehearsal interface
- **WHEN** staff use Verify & Export against the current candidate draft
- **THEN** the interface presents only Digital engine check, Physical tests, and Evidence review
- **AND** it does not expose a separate Qualification checkpoint, measurement form, or activation action
- **AND** removing that interface step does not weaken the existing server-side physical-qualification or activation gates

#### Scenario: Completed rehearsal exit
- **WHEN** all three visible verification checkpoints are complete
- **THEN** the interface offers a prominent non-mutating action to finish and return to OMR Configuration
- **AND** the action navigates to the current OMR configuration hub without changing draft, evidence, qualification, or activation state

#### Scenario: Explicit unkeyed control item
- **WHEN** an item has no expected option
- **THEN** the workbench labels it `No expected answer`
- **AND** explains that the item is an intentionally unkeyed control rather than an unanswered keyed item

### Requirement: Explicit item review decisions

An authorized reviewer SHALL be able to confirm a definite machine answer, set an allowed option, declare blank, or leave an item unresolved. The UI SHALL retain a local choice until explicit save and SHALL display only server-confirmed review state.

#### Scenario: Confirm definite machine answer
- **WHEN** a marked item is saved as `confirm_machine`
- **THEN** the review revision references the machine evidence hash
- **AND** no reason is required

#### Scenario: Override definite machine answer
- **WHEN** a reviewer chooses a different allowed option
- **THEN** a structured reason and bounded note are required
- **AND** the new decision is appended rather than replacing history

#### Scenario: Resolve ambiguous item by selecting an option
- **WHEN** a reviewer selects one allowed option for ambiguous evidence and saves a reason
- **THEN** the current review is `set_option`
- **AND** all ambiguous machine candidates remain visible in evidence history

#### Scenario: Declare blank
- **WHEN** a reviewer determines that no option should be scored
- **THEN** a `blank` review is appended
- **AND** clearing a definite machine selection requires a reason

#### Scenario: Leave unresolved
- **WHEN** a reviewer cannot determine the answer and supplies a reason
- **THEN** an `unresolved` review is appended
- **AND** the item remains review-required in production

#### Scenario: Unsaved navigation
- **WHEN** a reviewer changes an item choice and attempts to close, paginate, filter, or navigate away before save
- **THEN** the UI requires explicit discard or continued editing

### Requirement: Append-only review persistence and concurrency

Review revisions SHALL have explicit verification-item or grading-sheet parentage, a monotonically increasing item revision, the reviewed evidence hash, actor/time/reason, and idempotency/correlation evidence. Exactly one parent context SHALL be valid.

#### Scenario: First review revision
- **WHEN** an authorized item review is saved with current parent/item versions
- **THEN** the action locks the context parent, appends revision 1, increments the parent version, records an audit event, and returns the current projection atomically

#### Scenario: Correct a prior review
- **WHEN** an authorized reviewer changes an existing human decision
- **THEN** a new revision supersedes it logically
- **AND** every prior row remains immutable and queryable

#### Scenario: Stale concurrent edit
- **WHEN** the submitted parent version or item review revision is stale
- **THEN** the system returns a typed conflict without appending or applying a decision
- **AND** the UI reloads current evidence before allowing another save

#### Scenario: Idempotent replay
- **WHEN** the same actor repeats the same command key and payload
- **THEN** the original safe result is returned without another revision or audit event

#### Scenario: Reused key with different payload
- **WHEN** an idempotency key is reused with a different payload fingerprint
- **THEN** the command fails with a typed conflict and changes nothing

#### Scenario: Evidence changed after review
- **WHEN** re-analysis produces a different machine evidence hash
- **THEN** the previous review remains visible as stale history
- **AND** it is not used as the current effective answer

### Requirement: Capability and resource-scope authorization

Every evidence read and review write SHALL use `CapabilityAuthorizer` with `CapabilityCatalog::GUIDANCE_SCORING_OMR` (`guidance.scoring.omr`) and the host resource scope. The legacy trace label `grading.omr.review` SHALL remain vocabulary only. Route IDs SHALL never authorize access by themselves.

#### Scenario: Authorized in-scope reviewer
- **WHEN** a user with the effective `guidance.scoring.omr` capability accesses an item in an allowed grading session or authoring context
- **THEN** the minimum necessary evidence/reviewer projection is available

#### Scenario: Cross-scope identifier
- **WHEN** an otherwise capable user submits an item/capture/sheet outside the authorized resource scope
- **THEN** the request is denied before evidence disclosure or mutation
- **AND** no audit event falsely records a review

#### Scenario: Legacy role string
- **WHEN** a user has only a legacy role label without the effective capability/scope decision
- **THEN** evidence review remains denied

### Requirement: Context-specific effective-answer semantics

The latest valid review SHALL be observational in Sheet Builder and authoritative only through the production grading effective-answer projector.

#### Scenario: Sheet Builder review
- **WHEN** a verification item review is saved
- **THEN** raw expected/detected vectors, mismatch totals, gate results, attempt selection, and qualification status remain unchanged
- **AND** the review appears only as rehearsal evidence

#### Scenario: Grading option review
- **WHEN** a current grading review sets or confirms an option
- **THEN** the server-derived effective answer uses that option and identifies its machine/review source
- **AND** aggregate reviewed scores are regenerated from item answers rather than accepted from client totals

#### Scenario: Grading blank review
- **WHEN** a grading item is explicitly reviewed as blank
- **THEN** it is treated as a resolved no-answer for scoring
- **AND** the original machine observation remains available

#### Scenario: Required item remains unresolved
- **WHEN** a required grading item has no valid review or has an unresolved decision
- **THEN** its required issue remains open
- **AND** sheet/batch commit is blocked

#### Scenario: Aggregate score bypass attempt
- **WHEN** a client submits an adjusted area score or generic issue reason without required item decisions
- **THEN** the system refuses to clear item uncertainty or commit that score as reviewed truth

### Requirement: Review lifecycle and safe error states

Item review SHALL be available only while its context is reviewable. The workbench SHALL expose truthful loading, saving, saved, unavailable, unauthorized, validation, network, and conflict states.

#### Scenario: Closed grading lifecycle
- **WHEN** a sheet is reviewed, committed, rejected, or belongs to a non-open batch
- **THEN** item review mutation is denied
- **AND** historical evidence/revisions remain read-only to authorized users

#### Scenario: Save fails
- **WHEN** validation, authorization, network, or server persistence fails
- **THEN** the UI retains the unsaved local decision, labels the failure, and offers retry/reload as appropriate
- **AND** it does not show a Reviewed badge

#### Scenario: Blind production review
- **WHEN** a grading reviewer opens an unresolved item before deciding
- **THEN** expected/correctness styling is hidden by default while machine evidence remains visible
- **AND** the expected-to-final comparison may be disclosed only after a successful saved decision according to the host policy

## Suggested Review Order

**Shared workbench contract**

- Start with ticket, canvas, queue, action semantics, and responsive composition.
  [`OmrDiagnosticEvidencePanel.svelte:931`](../../../../../system/resources/js/Components/Omr/Diagnostics/OmrDiagnosticEvidencePanel.svelte#L931)

- Confirm mobile scroll gestures coordinate ticket and bounded review-dock states.
  [`OmrDiagnosticEvidenceModal.svelte:48`](../../../../../system/resources/js/Components/Omr/Diagnostics/OmrDiagnosticEvidenceModal.svelte#L48)

- Verify Raw prefers the canvas source while preserving dedicated optional crops.
  [`OmrRegionCrop.svelte:79`](../../../../../system/resources/js/Components/Omr/Diagnostics/OmrRegionCrop.svelte#L79)

**Host boundaries**

- Review production context separation, raw fallback, and stable grading item keys.
  [`Capture.svelte:241`](../../../../../system/resources/js/Pages/Assessment/Omr/Capture.svelte#L241)

- Confirm deterministic Sheet Builder metadata remains explicitly simulated.
  [`StudioExportVerifyPanel.svelte:323`](../../../../../system/resources/js/Pages/Setup/OmrConfiguration/Canonical/StudioExportVerifyPanel.svelte#L323)
