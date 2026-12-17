## ADDED Requirements

### Requirement: Explicit Mock launch and resume remain distinct
The preparation page MUST preserve separate existing Resume and Launch controls. Resume MUST reopen the selected authorized existing run without creating another run. Launch MUST request a new guide-bound, revisioned and idempotent diagnostic context even when an older matching configuration exists, without deleting or locally clearing the old run's evidence or recovery references.

#### Scenario: Launch while the older capture set is expired
- **WHEN** staff chooses Launch Mock Scanner with an acknowledged exact guide while an older same-configuration run remains resumable
- **THEN** the ordinary new-run command returns and opens a new authorized run rather than silently reopening the older expired capture set
- **AND** explicit Resume still opens the old run and preserves its holds, receipts and evidence

#### Scenario: Explicit Resume enters the actual retained scanner
- **WHEN** staff chooses Resume for the authorized existing session from preparation, including after changing preparation-only configuration controls
- **THEN** the current tab displays that existing scanner, retains its captures and adopts its run URL, without opening a popup or creating another session
- **AND** reload restores the same retained scanner, while explicit fresh Launch remains a separate new scanner tab

#### Scenario: Resume contains a blocked previous command outcome
- **WHEN** an authorized retained-run snapshot contains existing captures and a blocked previous command outcome
- **THEN** Resume and reload display the actual scanner with its retained Queue and recovery holds, without creating another run or treating historical command feedback as failure of the read
- **AND** malformed, wrong-identity and unauthorized responses and rejected new command acknowledgements remain fenced

### Requirement: Explicit evidence-preserving Mock session cancellation
Authorized staff MUST be able to cancel the selected owner-scoped Mock session with a reason, expected revision and idempotency key. Cancellation MUST be an audited terminal `cancelled` state distinct from completion/recognition success; originals, attempts, captured evidence and selections MUST remain. Cancellation MUST NOT automatically launch another session or affect another run.

#### Scenario: Cancel a settled retained Mock
- **WHEN** the authorized owner confirms cancellation of the observed mutable unsealed Mock at its current revision with no active recognition or unresolved image/bridge operation
- **THEN** the atomic command records terminal cancellation, closes only its still-pending capture sets, preserves all evidence and removes that session from resumable selection
- **AND** exact replay returns the recorded outcome while changed-payload key reuse, stale concurrent commands and subsequent mutation or late processing fail
- **AND** authorized read-only history remains available and a later explicit Launch creates a separate guide-bound session

#### Scenario: Cancellation cannot erase uncertain work or cross authority
- **WHEN** the run has active or unresolved capture work, is terminal/sealed, belongs to another owner/scope, or is not a Mock rehearsal
- **THEN** cancellation is rejected without losing evidence, clearing unknown operation references, changing qualification or touching another run
- **AND** an unknown cancellation response is reconciled against server state/receipt rather than presented as local success

### Requirement: Immutable configuration bytes reach recognition unchanged
Detection and auxiliary worker requests MUST transport the exact verified UTF-8 configuration artifact as `native_config_json`, covered by the request signature. The worker MUST verify its raw-byte SHA256 against both the pinned config identity and immutable bundle file identity before decoding those same bytes for execution. Re-serialization MUST NOT redefine historical artifact identity; obsolete decoded-object transport MUST NOT be accepted as a fallback.

#### Scenario: Pinned pretty-printed configuration is recognized
- **WHEN** a valid immutable bundle contains pretty-printed `config.json` and an authorized diagnostic, candidate or production capture uses that material
- **THEN** producer and worker preserve and verify the exact file bytes without changing the persisted pin, regardless of whitespace in the artifact
- **AND** recognition uses the decoded verified artifact rather than an independently supplied configuration object

#### Scenario: Configuration transport is altered or inconsistent
- **WHEN** config bytes, their pinned digest or their bundle file binding differ, or the transported JSON is malformed, missing or not an object
- **THEN** the request fails before image recognition without rewriting hashes, accepting another representation or weakening source/page/engine validation

#### Scenario: Compare the founder's supplied Page1 with the current guide
- **WHEN** the preserved OASIS-3 Vocabulary photo reaches real recognition under the exact current Mock guide
- **THEN** all40 item observations are compared with the frozen guide, including intentionally ambiguous doubles at1/11/21/31, and item-level mismatches and review states are retained
- **AND** accepted storage or HTTP success is not recognition success, and this single page does not establish full190-item completion, applicant identity, official scores or physical/device qualification

### Requirement: Desktop-controlled paired camera
The desktop MUST retain the existing scanner workbench and continuous live preview when a phone supplies its camera. The phone MUST act only as an authorized camera peripheral, with permission/pairing/recovery controls but no independent assessment mode, page, review or scoring authority. Live preview MUST be separate from the immutable recognition image.

#### Scenario: Pair a phone without moving the workbench
- **WHEN** an authorized operator pairs the same account's phone to the exact active workbench and enables its camera
- **THEN** continuous phone preview appears in the existing desktop camera panel and desktop controls govern capture, queue, review and page/set state
- **AND** the recognition image is acquired and privately uploaded independently of compressed preview frames

#### Scenario: Lose the remote source
- **WHEN** phone/desktop visibility, permission, connection or valid pairing is lost
- **THEN** capture/countdown pauses or cancels, stale preview is visibly not live and late frames/commands cannot apply to a new target
- **AND** reconnection requires fresh authorized context and a new trigger/full lock, not replay of a buffered shutter

### Requirement: Configurable capture countdown without scanner clutter
Explicit shutter/keyboard/QR captures MUST default to a3-second countdown. Auto and Auto-steady Batch MUST default to the selected millisecond steady dwell without countdown. Countdown duration, apply-to-Auto and optional speech MUST remain configurable within existing compact Settings without replacing the frozen main controls.

#### Scenario: Cancel an explicit countdown
- **WHEN** a Manual/QR countdown is canceled or its framing, target, source or configuration becomes invalid
- **THEN** visual/speech countdown stops and no image acquisition/acceptance/page advance is triggered later by that operation

#### Scenario: Use fast Auto with optional countdown
- **WHEN** staff leaves the default Auto configuration unchanged
- **THEN** capture follows fresh steady-dwell and physical-swap rules without an added3-second delay
- **AND** enabling Auto countdown later requires a fresh cycle and preserves those safeguards

### Requirement: One lifecycle for local, phone and QR capture
All capture triggers and both camera sources MUST enter the same single-flight, target/source/config-bound operation lifecycle. Staged, submitted, accepted, processing, held and failed outcomes MUST remain distinct. Unknown submission outcomes MUST reconcile using the original operation identity.

#### Scenario: Retry an uncertain remote capture
- **WHEN** the phone stages a frame or submission times out before a matching acceptance receipt is observed
- **THEN** the stage alone does not count as captured and retry/reconciliation cannot create a duplicate capture or change its frozen page/policy

#### Scenario: Session expiry rejects submission before acceptance
- **WHEN** the authenticated capture endpoint definitively rejects submission with401 or419
- **THEN** the workbench explains that sign-in is required and offers ordinary authentication followed by reload/retake rather than retrying a POST with stale session/CSRF state
- **AND** a green quality outline cannot imply that capture is armed while this hold remains

#### Scenario: Session expiry prevents checking a possibly committed capture
- **WHEN** a capture may have committed and its reconciliation request requires renewed authentication
- **THEN** the exact operation remains held while the current page exists, and only its non-secret actor/workbench/operation/idempotency/target reference is retained in session storage before submission
- **AND** ordinary login retains its required Staff Home landing; explicitly reopening the same scanner under the same actor holds new acquisition until the saved operation is reconciled by a read-only request
- **AND** Check outcome never resubmits or treats a missing receipt as proof of non-commit; another actor/workbench cannot inherit the recovery reference
- **AND** private image bytes, credentials and camera authorization tokens are not persisted in browser storage

#### Scenario: A delayed capture has no receipt yet
- **WHEN** exact-operation reconciliation cannot find a receipt while the original request may still arrive or finalize
- **THEN** the outcome remains pending/unknown and the exact recovery reference remains held
- **AND** camera unavailability does not prevent checking the request, and no local discard permits another capture without authoritative fencing

#### Scenario: Retake or remove an earlier selected page
- **WHEN** authorized staff selects Page 1 after Page 2 and confirms reasoned retake or removal
- **THEN** the server validates the exact capture/page/version and aggregate revision, preserves Page 2 and immutable prior evidence, and returns the authorized replacement target
- **AND** the typed client adopts the returned projection revision before the next mutation; terminal/sealed evidence and stale or late-processing attempts cannot change the selection
- **AND** removal followed by capture needs neither reload nor a newly invented pending set, and the audit actor is the authenticated operator

#### Scenario: Recognition finished but capture acceptance is unsettled
- **WHEN** recognition has finished while the exact image receipt or pending-page bridge is still reserved or uncertain
- **THEN** removal, completion and mutable progression remain held under the owning run lock, even if older selected pages are complete
- **AND** the operation remains read-only reconcilable after camera, target, source or configuration changes without resubmitting the image

#### Scenario: Historical failed evidence is replaced or discarded
- **WHEN** a valid selected-page successor replaces a failed attempt, or an attempt is explicitly discarded
- **THEN** the original recognition facts and immutable history remain, but current recovery and comparison follow current selections
- **AND** score invalidation, ordinary processing retry and late processing cannot promote the discarded attempt back into current evidence



#### Scenario: Capture failure feedback remains actionable after a toast disappears
- **WHEN** upload, processing, identity pairing or review fails or remains pending
- **THEN** the existing status/queue/recovery surface retains the available safe stage, domain reason and next valid action, with a support reference for unexpected server failure
- **AND** transient toast or speech is supplementary and must not blame image quality for an authentication or infrastructure failure
- **AND** accepted original bytes, completed recognition, confirmed identity and official scoring remain distinct facts

### Requirement: Printable command cards with safe recognition
Settings MUST provide printable, separately labeled Capture, Next Page, Next Set and Redo Last Page cards with exact versioned command payloads, quiet zones and no credentials, applicant identity or protected-sheet reproduction. Local and phone decoding MUST request ordinary authorized intents, never domain writes directly.

#### Scenario: Hold a printed Capture card in view
- **WHEN** the active camera observes a valid Capture card repeatedly
- **THEN** it accepts at most one intent per presentation and waits for card removal plus fresh sheet framing before countdown/acquisition
- **AND** ambiguous multiple cards, unknown/bare payloads, decoding errors or identity QR codes cannot produce extra command captures

### Requirement: Authorized next-page, next-set and redo commands
Command cards MUST NOT increment page/set counters or approve evidence. Next Page rearms only an accepted capture's authoritative next target; Next Set requests an eligible set under existing completion/identity/adoption rules; Redo Last Page opens desktop confirmation of the exact last accepted page with required reason and immutable prior history.

#### Scenario: Request Next Page after a failed upload
- **WHEN** staff presents Next Page while acceptance failed or remains unknown
- **THEN** no page is skipped and the workbench offers its truthful retry/reconciliation state

#### Scenario: Request a reasoned redo after target progression
- **WHEN** staff presents Redo Last Page after the server has projected a later page
- **THEN** desktop identifies the prior accepted page and obtains a reasoned authorized replacement target only after confirmation
- **AND** cancel preserves the accepted evidence and current target unchanged

### Requirement: Truthful lifecycle-driven voice and visual feedback
The shared lifecycle MUST drive countdown, capture/status and failure cues. Only the desktop speaks by default in paired operation. Optional speech MUST never trigger capture, mask failure or announce accepted/complete before the matching server outcome; readable visual feedback MUST remain when speech is unavailable.

#### Scenario: Stage an image without domain acceptance
- **WHEN** phone frame staging succeeds but ordinary capture acceptance is pending or rejected
- **THEN** feedback describes image/upload state, not a captured page, next-page success or completed set

### Requirement: Context-bound remote control and evidence
Pairing, preview signaling, commands, acknowledgments, private frames and finalization MUST remain scoped to the current authorized actor/institution/workbench/node/generation and frozen operation/target/config. One-use expiring codes, command/frame expiry, payload-bound replay, revocation, heartbeat hold and private-byte cleanup MUST be verified; pairing cannot grant scoring or qualification authority.

#### Scenario: Replay a stale or substituted remote operation
- **WHEN** a command/frame/finalization is expired, revoked, from another context, carries stale target/config or reuses an operation identity with changed payload
- **THEN** it fails closed without new capture, page progression, claim or score

### Requirement: Exclusive controller and device generation
One active desktop controller and one active phone node MUST own a paired workbench source. Role-bound credentials, lease/config/source generations and explicit takeover/rejoin MUST prevent stale tabs, replaced phones and phone-origin controller commands from acquiring or accepting images. Reload MUST reconcile rather than replay a shutter.

#### Scenario: Two desktops contend for one phone
- **WHEN** another authenticated desktop explicitly takes over the same workbench's remote source
- **THEN** the prior controller generation and its uncommitted commands/countdown are revoked
- **AND** the new controller must obtain current phone configuration/readiness before acquisition
- **AND** committed domain evidence remains accepted and recoverable, not duplicated or canceled

### Requirement: Atomic staged-image acceptance and cleanup
Staged-image consumption, the exact capture/domain receipt and attributable acceptance audit MUST commit atomically with ordinary production/diagnostic persistence. Production operation identity MUST be distinct from the image group's client capture identity. Diagnostic completed receipts MUST NOT remain a separate fallible write after accepted domain persistence. Replay MUST retain original payload/policy/target and resolve uncertain commitment before issuing new work.

#### Scenario: Lose the response after accepting a staged frame
- **WHEN** domain acceptance commits but its HTTP response is lost or a finalization lease expires
- **THEN** same-operation replay/reconciliation returns the original exact outcome without another page, claim, score input or retake
- **AND** stage cleanup cannot delete original bytes retained by accepted evidence

#### Scenario: Cancel while finalization is in progress
- **WHEN** cancellation races domain commitment
- **THEN** cancellation before commitment prevents acceptance
- **AND** commitment before cancellation remains immutable accepted history that the client reconciles without retargeting

#### Scenario: Review a timely acquired frame beyond the command deadline
- **WHEN** phone acquisition is durably acknowledged before its execution deadline and upload/Crop Check takes longer than that command lifetime
- **THEN** the same original frame remains usable until its separate unused-frame expiry, without issuing another capture
- **AND** finalization reserved before that expiry uses its own fenced lease while fresh scope/generation remains valid

#### Scenario: Cleanup encounters uncertain finalization
- **WHEN** a staging/worker lease expires while the domain commitment outcome remains unknown
- **THEN** cleanup reconciles the receipt before deleting or reusing the original frame
- **AND** a worker whose execution token was replaced cannot commit a duplicate result

### Requirement: Remote preview freshness and still-coordinate integrity
Connected media transport alone MUST NOT establish a fresh preview or safe capture. Preview frame progress, current peer/source/config generation and fresh phone-local observations MUST gate remote automatic acquisition. Still photos that differ in dimensions/orientation from preview MUST carry correctly transformed/recomputed source-bound hints or omit the advisory hint honestly.

#### Scenario: Frozen preview while the peer reports connected
- **WHEN** decoded preview frames stop progressing beyond the configured freshness boundary
- **THEN** desktop marks preview stale and blocks remote acquisition/countdown until current media/config readiness is reestablished

#### Scenario: Still photo has a different coordinate frame
- **WHEN** a phone acquires a still with different dimensions/orientation than the preview
- **THEN** preview-space corners are never silently attached to the new pixels
- **AND** transformed/recomputed still-bound corners or honest no-hint/manual/server crop recovery preserve original-image validation

### Requirement: Full command semantics survive edge states
Next Page MUST be unavailable at a final page and MUST NOT become Next Set implicitly. Redo MUST remain unavailable without a current-context accepted page or when existing finalization rules prohibit replacement. Multiple spatial command cards, including identical payloads, MUST remain ambiguous across native and fallback decoders.

#### Scenario: Present two identical command cards
- **WHEN** the camera sees two spatially separate Capture cards with identical payloads
- **THEN** neither native nor fallback decoding deduplicates them into an executable single-card command

#### Scenario: Ask Next Page at the end of a set
- **WHEN** the last expected page is accepted and no next page exists in that set
- **THEN** Next Page performs no capture/group transition and reports no next page
- **AND** moving to another set still requires its separately authorized Next Set transition


### Requirement: Combined workflow acceptance is explicit
Remote preview alone, pairing tests, mocked QR detection, speech-function calls and local single-path tests MUST NOT establish combined workflow completion. Software evidence and actual two-device/printed-card/audio/camera/network evidence MUST be recorded separately for production and Mock, retaining all source/physical/scoring gates.

#### Scenario: Validate the complete assisted capture chain
- **WHEN** end-to-end acceptance is claimed
- **THEN** evidence includes print card, actual recognition once, removal/reframe, configured countdown, correct source acquisition, authorized image acceptance or recovery, truthful cue, and safe next-page/set/redo behavior on the intended devices/networks
- **AND** unavailable physical/device/infrastructure prerequisites remain named blockers rather than synthetic passes

### Requirement: Founder-locked production Capture presentation
Production and Mock MUST render the same scanner presentation extracted from `Assessment/Omr/Capture.svelte`. The current production camera/control placement, workbench layout, queue, evidence review and responsive behavior MUST be preserved; newer Mock-only styling MUST NOT replace it. Shared acquisition mechanics MAY extend existing secondary settings without redesigning the main controls. Production and diagnostic authority MUST remain distinct.

#### Scenario: Mobile scanner uses one full-width deck level
- **WHEN** the scanner is used below its existing desktop breakpoint
- **THEN** Camera occupies the available main surface without a queue/sidebar beneath or alongside it
- **AND** Gallery opens the existing queue as a full-width inner page, selecting a sheet opens Review, and explicit back navigation returns Review → Queue → Camera
- **AND** queue filters, selection, recovery, completion authority and unsaved review guards are preserved; capture stays mounted and paused outside Camera
- **AND** desktop retains its existing camera/queue split and batch-queue modal; the remote phone remains a camera peripheral, not an independent review workflow

#### Scenario: Resume a Mock in the finalized scanner UI
- **WHEN** authorized staff resumes an acknowledged Mock run
- **THEN** the scanner uses the preserved production Capture presentation with the Mock title, exit and optional guide, without production claims, scores or completion commands

#### Scenario: Apply Batch mechanics without redesign
- **WHEN** staff selects Batch and its supported trigger/delay settings
- **THEN** both callers use shared single-flight, target-bound acquisition and pause/rearm behavior without replacing the production layout or bypassing server permission

#### Scenario: Secondary capture surfaces stay above the queue
- **WHEN** staff opens capture Settings, Crop Check or command-card preview while the queue is visible
- **THEN** background queue controls do not paint above or intercept interaction with the foreground surface
- **AND** preview overlays remain scoped to the camera without trapping viewport-level dialogs behind adjacent panes
- **AND** command-card canvases fit their preview slots without covering labels or payloads, while preserving selected-card print layout and encoded quiet zones

#### Scenario: Narrow Production capture includes an identity hold
- **WHEN** a narrow or short viewport contains pending-page identity/recovery information above the camera
- **THEN** that pane scrolls to a non-collapsed camera and its existing controls instead of clipping them behind the queue
- **AND** unavailable-camera messages and capture status do not cover the file-upload control or cause horizontal page overflow
- **AND** pending identity/recovery text inherits the current theme's foreground instead of the dark camera shell's light text

#### Scenario: Target changes while acquiring a frame
- **WHEN** the run, set, page, revision or camera source changes before submission
- **THEN** the stale frame cannot be submitted as the new target and the operator retains an explicit recovery path

#### Scenario: Crop Check choice survives real analysis and retry
- **WHEN** staff chooses Keep Original or automatic document crop and submits through production or Mock
- **THEN** the validated choice is durably bound to that input and passed to the actual analysis pipeline and retries, without weakening layout checks
- **AND** reusing the same operation/input identity with a different crop policy is rejected rather than silently changing the original evidence

### Requirement: Upfront physical paper policy
The system SHALL require staff to select `registration_mode`, `qr_mode`, and a requested page count from one through four when creating an answer-sheet draft. These structural policies SHALL be chosen before the Studio opens and SHALL NOT be presented as ordinary canvas header toggles.

#### Scenario: Create recommended paper-bound draft
- **WHEN** authorized staff creates a two-page answer sheet with `document_bound` registration and `qr_disabled` production paper
- **THEN** the system creates a draft pinned to those policies and opens the Studio without marker-profile or QR controls

#### Scenario: Reject invalid page count
- **WHEN** draft creation requests zero pages or more than four pages
- **THEN** the system rejects the request without creating a draft

#### Scenario: Prevent destructive policy toggle
- **WHEN** staff attempts to change registration or QR policy after mapping or verification evidence exists
- **THEN** the system rejects the mutation and instructs staff to create a new draft or explicitly reset pre-mapping work

### Requirement: Safe mode migration and historical preservation
The system MUST introduce mode fields additively, deterministically backfill every existing draft and immutable version as `fiducial_anchored` and `qr_signed`, derive page counts from persisted ordered page data, verify the backfill, and only then enforce allowed values, page bounds, and non-null constraints. Historical artifacts MUST NOT be reinterpreted.

#### Scenario: Backfill existing immutable version
- **WHEN** migration processes an existing compiled version with marker metadata and signed QR issuance
- **THEN** it records `fiducial_anchored`, `qr_signed`, and the page count derived from its immutable compiled page list without changing artifact bytes or hashes

#### Scenario: Block unresolved backfill
- **WHEN** persisted page sources disagree or cannot be classified deterministically
- **THEN** migration stops before non-null constraints and reports the conflicting record

### Requirement: One immutable page authority
The draft SHALL store requested page count, authoring pages SHALL match it before mapping or compilation, and the ordered compiled/native page list SHALL be the immutable version authority. All downstream consumers MUST use that compiled page list, with a maximum of four pages.

#### Scenario: Reject uploaded PDF count mismatch
- **WHEN** staff uploads a three-page PDF to a draft configured for two pages
- **THEN** the server rejects confirmation before advancing stages and does not silently change requested page count

#### Scenario: Invalidate after page command
- **WHEN** staff uses a lock-versioned add, remove, or reorder page command before mapping is finalized
- **THEN** the system updates ordered pages and deterministically invalidates mapping, materialization, digital verification, and dependent evidence

#### Scenario: Reject compiled page mismatch
- **WHEN** rendered PDF page count, native manifest pages, and compiled page list differ
- **THEN** compilation fails without producing an immutable version

### Requirement: Mode-pinned immutable artifacts
The system MUST snapshot registration mode, QR mode, and ordered compiled pages into authoring artifacts, review manifests, native bundle metadata, immutable versions, print inputs, qualification plans/evidence, detection requests, audit payloads, and every relevant hash. Any cross-representation mismatch SHALL fail closed.

#### Scenario: Detect mode mismatch at compile
- **WHEN** a document-bound draft carries marker-mode metadata in its materialized artifact
- **THEN** compilation rejects the candidate with a typed mode-mismatch error

#### Scenario: Detect page mismatch at capture
- **WHEN** a capture claims a page outside the immutable compiled page list
- **THEN** ingestion rejects the capture before recognition or claim creation

### Requirement: Exhaustive registration geometry dispatch
The complete compile and recognition chain MUST dispatch on explicit registration mode. `fiducial_anchored` SHALL require one qualified marker profile, four marker assets/configurations, and the marker-center coordinate frame. `document_bound` SHALL forbid marker profile/assets/zones and SHALL use the full physical paper coordinate frame with content margins as constraints only.

#### Scenario: Compile document-bound template
- **WHEN** a valid document-bound draft has page-aware recognition geometry and no marker state
- **THEN** the materializer and native compiler emit a marker-free bundle whose geometry is measured from full paper coordinates

#### Scenario: Reject stale markers
- **WHEN** saved Studio JSON or a replayed request includes a marker profile, marker zone, marker asset, or `CropOnMarkers` preprocessing under `document_bound`
- **THEN** save, materialization, or compilation rejects the state server-side

#### Scenario: Preserve anchored template behavior
- **WHEN** a fiducial-anchored draft compiles
- **THEN** the system still requires a qualified profile and exactly four compatible marker registrations

### Requirement: Clean-slate page-aware Studio
The Studio SHALL omit every marker stage, palette item, canvas decoration, and inspector control under `document_bound`, and SHALL omit every production QR palette item, reservation, canvas decoration, and inspector control under `qr_disabled`. Every visual component and recognition section MUST carry `page_no` through mapping, validation, geometry identity, rendering, and compilation.

#### Scenario: Open document-bound QR-disabled Studio
- **WHEN** staff opens a document-bound QR-disabled draft
- **THEN** the Studio shows Sheet Designer, Recognition Mapping, and Verification without marker profile or production QR controls; proof-only overlays, if enabled, remain distinct from production paper

#### Scenario: Continue from Recognition Mapping
- **WHEN** staff continues from Recognition Mapping to Verification
- **THEN** the Studio saves the current draft and rebuilds a missing or stale candidate geometry preview before entering Verification; this navigation does not start the full Digital engine check. Verification keeps the separate `Digital engine check → Physical tests → Evidence review` gates, and incomplete source inventory or identity declarations remain blocked there.

#### Scenario: Keep save rejection on the mapping stage
- **WHEN** the lock-versioned save for the forward transition returns a validation or conflict error
- **THEN** the Studio remains on Recognition Mapping, shows the safe server error, and does not request a candidate preview or start digital verification.

#### Scenario: Switch active page
- **WHEN** staff selects Page 2 and adds a question section
- **THEN** the component and derived recognition block retain `page_no = 2` and question numbering continues globally after Page 1

#### Scenario: Render multi-page document
- **WHEN** a two-page draft is composed
- **THEN** the renderer emits two fixed-size containers in stable order with deterministic page breaks and mode-specific decorations

### Requirement: Server-enforced mode-compatible authoring state
The server MUST reject mode-incompatible state independently of frontend visibility. Relevant policy or page mutations MUST invalidate materialization and verification evidence before later actions can proceed.

#### Scenario: Reject QR reservation when disabled
- **WHEN** a stale browser submits a production QR reservation or signed-instance slot for a `qr_disabled` draft
- **THEN** the server rejects the save and does not preserve hidden QR state

#### Scenario: Invalidate affected evidence
- **WHEN** an allowed pre-mapping structural change modifies page order or physical layout
- **THEN** all dependent candidate, mapping, verification, and qualification hashes become unusable

### Requirement: Private uploaded-source recognition frame, not reproduction
After staff confirms a supplier-issued unmarked PDF/image page, the system MUST pin its source kind (`uploaded_original`), private original bytes, separately derived private recognition raster, source-to-recognition transform, paper size/orientation, ordered page and hashes. A rectified photo SHALL be labelled a derived recognition reference and require full-page staff preview/approval; it is **not** an approved printable master. The system MUST NOT generate, serve or issue a printable reproduction, full-page challenge pack or production overlay from an uploaded source. The initial production-capable frame is verified A4 portrait; other sizes/orientations MAY be digitally rehearsed but MUST be rejected before supplier-stock allocation until source-specific capture geometry is approved. Staff SHALL declare expected questions per page/area, option labels/bubble rows and shaded-grid or write-in/manual Applicant Number. A 20-question mapping of a 150-question source SHALL NOT appear complete merely because its subset passed. Source/geometry/reference changes MUST invalidate dependent proof, compile and allocation eligibility without rewriting historical versions.

#### Scenario: Confirm genuine A4 supplier paper
- **WHEN** staff privately uploads a supplier-issued A4 blank PDF or confirms a cropped/rectified single-page photo, reviews its full-page reference and declares the expected inventory
- **THEN** the system retains original and recognition identities separately and opens staff-authored mapping without adding QR/markers or producing a printable copy

#### Scenario: Correct a photographed recognition reference without losing editable guides
- **WHEN** staff opens the original private photo from an editable mapped image draft, adjusts the four paper corners, and confirms a new server-rectified page
- **THEN** the original and old recognition assets remain addressable, existing question/identity guides remain editable at their old coordinates, mapping and verification are invalidated, and the new recognition raster replaces the old canvas background only after explicit rectification and page confirmation; no guide is silently reprojected or accepted as aligned
- **AND** navigation/autosave MUST NOT restore the old mapping as current until staff reviews the guides against the confirmed new page and acknowledges its exact asset identity; a stale asset acknowledgement is rejected
- **AND** cancelling before straightening does not mutate the draft; a failed pre-correction save leaves the current image and guides intact

#### Scenario: Save all rows of a 150-question uploaded paper
- **WHEN** staff plots 150 individual question guides plus an Applicant Number guide
- **THEN** the Studio and direct mapping endpoints accept the bounded guide collection rather than rejecting it at the former 100-guide transport limit; geometry, declaration, identity and readiness gates remain in force

#### Scenario: Reject silent frame normalization
- **WHEN** uploaded paper is landscape, non-A4 or its physical dimensions disagree with the recognition frame
- **THEN** staff may inspect it diagnostically but supplier-stock allocation is blocked with detected/expected size and corrective action; resampling never counts as proof of physical source size

#### Scenario: Prevent partial question mapping from appearing ready
- **WHEN** the declared source has 150 printed questions but only 20 are mapped
- **THEN** the draft visibly reports incomplete mapping and cannot advance to production-capable compile or supplier-stock allocation

#### Scenario: Keep mapping guidance actionable without repeating navigation
- **WHEN** staff edits Recognition Mapping, restores a preview, or sees candidate geometry available
- **THEN** routine status cards below Applicant Number do not repeat the footer's Continue to Verification instruction; the single footer action remains and preview availability is indicated at its own controls
- **AND** incomplete inventory/identity, a corrected-crop review hold, save/preview failure details, and in-flight preview state remain visible and accessible. A geometry preview MUST NOT be described as a passed digital engine check.

#### Scenario: Small local tilt of a vertical shaded Applicant Number grid
- **WHEN** staff adjusts a supported vertical 0–9 shaded-grid reference on one page
- **THEN** the rendered bubble centers, source-bound saved mapping, compiled native identity positions, and detection/verification MUST use the same physical coordinates and ordered `APPLICANT_NUMBER_1..N` labels; zero tilt remains identical to the existing regular grid
- **AND** unsupported transforms, page-edge/collision failures, and a worker unable to honor those coordinates MUST fail closed rather than display a tilted guide over unrotated recognition geometry. Write-in/manual identity and other pages remain unchanged; this scenario does not authorize horizontal/irregular-grid machine reading.

#### Scenario: Preserve the pinned engine identity for explicit bubble positions
- **WHEN** a tilted question or vertical Applicant Number field uses explicit per-bubble positions
- **THEN** the versioned owned OMRChecker patch validates an ordered matrix of integer top-left pixel coordinates matching every field label and every option value, reads those coordinates for native classification, and emits matching per-option review/proof geometry
- **AND** bundles without explicit positions behave exactly as before; malformed, out-of-page, overlapping or stale geometry is rejected rather than falling back to origin/pitch, and an already compiled immutable bundle is not reinterpreted after patch identity changes.

### Requirement: Uploaded-source small bubble diameter allowance
For `uploaded_original` answer-sheet drafts and mappings (PDF, image, docx sources), the system MUST permit staff to position recognition guides matching small printed circles down to a minimum physical diameter of 2.5 mm, while strictly enforcing the 4.2 mm minimum physical diameter for `system_designed` (Visual Designer-generated) paper. The minimum option edge gap of 1.26 mm SHALL continue to apply to both source kinds. Existing saved geometry MUST remain intact without automatic resizing or template migration.

#### Scenario: Map recognition guide matching small printed circles on uploaded paper
- **WHEN** staff configures question guides or an Applicant Number shaded grid with a bubble diameter between 2.5 mm and 4.2 mm on an uploaded answer sheet
- **THEN** Studio UI controls, input validation, and server-side mapping validation accept the geometry and allow the draft to save and compile
- **AND** the compiled native bundle, review manifest, and recognition overlay reflect the smaller bubble dimensions without altering classification thresholds

#### Scenario: Reject bubbles below the uploaded floor on uploaded paper
- **WHEN** staff attempts to save or compile an uploaded sheet with a bubble diameter below 2.5 mm
- **THEN** server-side mapping validation rejects the block with `bubble_too_small`

#### Scenario: Enforce 4.2 mm minimum on system-designed paper
- **WHEN** staff attempts to save a system-designed answer sheet with a bubble diameter below 4.2 mm
- **THEN** the system rejects the geometry with `bubble_too_small`

### Requirement: Variable option tokens and paired comparisons
The system MUST permit question items to define arbitrary ordered option sets of 2 to 10 choices, including paired comparisons (e.g. `["A-B", "A-C", "A-D", "B-C", "B-D", "C-D"]`), binary/Likert tokens (`["TRUE", "FALSE"]`, `["1", "2", "3", "4", "5"]`), and custom string codes (1 to 32 characters, unique per item). Question Booklet authoring MUST dynamically pull and abide by the exact ordered option tokens declared by the paired Answer Sheet template version.

#### Scenario: Define paired comparison options on an answer sheet
- **WHEN** staff declares questions with paired options `["A-B", "A-C", "A-D", "B-C", "B-D", "C-D"]` in Studio
- **THEN** Studio UI, inventory declaration, and backend mapping validation accept the 6-option block
- **AND** the compiled native template emits `bubbleValues` with direction and omits `fieldType` to satisfy OMRChecker template schema

#### Scenario: Author Booklet paired with variable-option answer sheet
- **WHEN** staff authors answer keys for a Booklet paired with a variable-option Answer Sheet
- **THEN** the Booklet workspace dynamically displays the template's exact option tokens for key selection and validates submitted keys against them
- **AND** scoring evaluates candidate responses against the booklet key using exact string equality

### Requirement: Staff-confirmed identity method
QR-disabled production eligibility MUST require one explicitly declared identity method on every compiled page, including single-page sheets. `shaded_grid` SHALL use a validated vertical 0–9 grid with ordered contiguous `APPLICANT_NUMBER_1..N` positions, per-digit geometry and consistent digit count across pages; staff MAY tune grid position, bubble size, pitch and count for regular source patterns. `write_in_manual` SHALL name a visible region on **each** page and hold all captured pages for authorized, reasoned staff matching to one eligible assignment in the route-bound session; handwriting is never inferred by the worker, and a handwritten value MUST NOT be represented as a machine-detected digit. A missing region, unsupported horizontal/irregular grid without a declared write-in, or mixed identity method across pages is not pairable. A server-owned immutable identity projection SHALL supply native proof/inference/review metadata and the pairing method, while per-page human resolution is separate append-only evidence. Both methods need the same source/print/physical qualification gates.

#### Scenario: Map an alternate regular grid
- **WHEN** staff declares a six-digit vertical 0–9 Applicant Number grid with non-default pitch and position on every page
- **THEN** preview, native manifest, worker identity fields, review evidence, and page pairing use the same six ordered positions and coordinates

#### Scenario: Declare write-in-only Applicant Number
- **WHEN** the original shows a writable Applicant Number line on each page and staff selects `write_in_manual`
- **THEN** the version may proceed through source/geometry/physical qualification, but its production capture can only reach a held identity-review state until authorized staff confirms one eligible applicant against all captured page images; no OCR or synthetic detected number is used

#### Scenario: Reject unsupported identity layout
- **WHEN** a sheet has no readable identity region or only an unsupported horizontal/irregular bubble grid without a write-in region
- **THEN** the sheet remains diagnostic-only and production issuance explains the missing supported identity method

#### Scenario: Prevent mixed page identity
- **WHEN** Page 1 has a shaded grid but Page 2 has no corresponding declared identity method
- **THEN** the version cannot become production-pairable until the expected page set has a consistent declared identity method

### Requirement: Staff-confirmed answer inventory and observation semantics
Staff MUST declare the expected question count and option labels for each area/page and map every question to a unique valid bubble row before production-capable compile. The system SHALL use that immutable mapping to report a confidently unshaded mapped row as `blank`/unanswered, faint/multiple/uncertain marks as `unresolved` for human review, and an absent/misaligned/unmapped row as an error rather than a blank. Review SHALL preserve the machine observation, allow an authorized reviewer to confirm blank, select an option or leave unresolved with reason/version/audit, and SHALL NOT silently omit questions or score an unresolved row as unanswered.

#### Scenario: Map an existing uploaded supplier form
- **WHEN** staff maps a confirmed uploaded-original for recognition
- **THEN** staff confirms the scored-question inventory, option labels, bubble positions, and identity region against the existing source; the system neither generates a replacement sheet nor infers the map from pixels

#### Scenario: Treat a confidently empty row as unanswered
- **WHEN** an expected mapped question row is located and confidently has no shaded bubble
- **THEN** its observation is `blank` with no selected answer, not a mapping error

#### Scenario: Hold ambiguous marks for review
- **WHEN** a mapped row has faint or multiple plausible marks
- **THEN** its observation is unresolved and requires review; it is not silently converted to blank or guessed as an option

#### Scenario: Reject missing mapped geometry
- **WHEN** the source declares 150 questions but only 20 are mapped, or a mapped row is missing at capture
- **THEN** compile/stock-allocation eligibility is blocked for incomplete mapping, or capture records a layout/analysis failure for a missing row; neither case silently changes the expected item count

### Requirement: Source-specific QR-disabled provenance without uploaded-sheet printing
`qr_signed` and `qr_disabled` **system-designed** production printing SHALL retain their existing signed or explicit no-QR print/claim policies. For `uploaded_original`, the system MUST NOT generate or deliver a printable PDF/reproduction of the licensed source, including in proof, qualification or diagnostic challenge packs, and MUST NOT treat upload as stock custody. Instead staff SHALL record a supplier-issued stock lot with vendor/source identification, received quantity and custody evidence and allocate available sheets to a scoped grading session/batch and immutable template/version/page set before production capture. The server SHALL enforce available quantity, revision/idempotency, append-only allocation/use/void history, input-hash/page claims, duplicate and audit rules. No null, fabricated or placeholder QR hashes, signing keys, printable-artifact IDs or individual-paper serials may represent provenance; an unnumbered sheet has weaker per-copy identity than signed QR paper. Capture and scoring remain blocked without qualifying physical evidence and an eligible supplier-stock allocation.

#### Scenario: Record supplier-issued sheets without reproducing them
- **WHEN** authorized staff records received stock for a qualified uploaded-original version and allocates available sheets to a matching grading session
- **THEN** the system records scoped allocation and auditable custody/remaining counts but returns no production print artifact or download

#### Scenario: Refuse uploaded-sheet print and proof export
- **WHEN** staff or a direct HTTP client requests print, full-page challenge PDF, or production overlay for an uploaded-original version
- **THEN** the server refuses the operation without creating a print record or leaking a printable copy; designed-sheet printing remains unchanged

#### Scenario: Preserve signed issuance
- **WHEN** staff prints a QR-signed system-designed sheet
- **THEN** existing signed per-page payload, keyring, manifest and claim rules continue unchanged

### Requirement: Source-specific diagnostic QR and non-exporting proof
An uploaded-original SHALL use private, QR-free digital proof with no downloadable/printable full-page rendering, purpose QR or overlay. System-designed paper MAY retain its existing purpose-bound, collision-checked diagnostic QR in proof-only artifacts; that QR never changes production `qr_mode` or satisfies capture provenance.

#### Scenario: Verify a dense licensed original
- **WHEN** a supplier-issued uploaded sheet has no area for a proof QR
- **THEN** digital proof runs privately without QR or printable artifact while retaining mode/page/source binding, answer-vector and document-bound acceptance/rejection gates

#### Scenario: Reject optional uploaded-original QR
- **WHEN** a client asks for a proof QR or full-page export on an uploaded licensed sheet
- **THEN** the server refuses that artifact and offers non-exporting QR-free proof, regardless of apparent free space

### Requirement: Source-specific all-page qualification
Digital and physical verification MUST execute a deterministic registration-mode matrix on every compiled page. Fiducial mode SHALL retain marker gates. Document-bound mode SHALL require unique paper-quad recovery, ambiguity rejection, aspect-ratio tolerance, homography quality, distributed content/bubble residuals, recognition correctness, and adversarial background/cropping gates. Physical method policy SHALL derive from immutable source kind and purpose. System-designed paper retains its existing pre-shaded and hand-shaded printable challenges. Uploaded-original paper SHALL require genuine supplier-issued unmarked negative captures plus genuinely human-marked known-answer supplier sheets on **every** page, without exporting or printing uploaded-source paper or generating a machine-pre-shaded substitute. Blank negatives MUST NOT fail merely for missing identity; positive grid captures MUST recover declared answers and detected shaded identity; write-in positives MUST prove visible per-page writing and held human-resolution path, without claiming OCR. Activation MUST require authentic supplier-stock custody/device capture provenance and a mode/page/method-aware physical corpus, never synthetic or candidate-only evidence.

#### Scenario: Qualify genuine supplier-issued original
- **WHEN** an eligible uploaded-original page passes real supplier-stock unmarked and human-marked captures with source, page, target, method, expected answers, supplier provenance and device evidence bound
- **THEN** the page can contribute to physical qualification without an application-printed copy or pre-shaded capture, subject to genuine corpus and all-page readiness

#### Scenario: Reject untested later page
- **WHEN** Page 1 passes but Page 2 has no passing required evidence
- **THEN** the template remains unqualified and cannot activate

#### Scenario: Ignore inapplicable marker variant
- **WHEN** a document-bound template runs verification
- **THEN** it executes document-bound gates instead of failing or passing through marker-only assumptions

#### Scenario: Reject incomplete corpus or simulated evidence
- **WHEN** a corpus lacks mode-specific adversaries, a required page/method, or trusted printer/device provenance, or evidence is synthetic/diagnostic-only
- **THEN** neither physical qualification nor production activation is derived, even if a digital proof passed

### Requirement: Progressive uploaded-original verification roadmap
For `uploaded_original`, Stage 4 SHALL present the existing production gates—Digital engine check, Physical tests, and Evidence review—as a visible sequence. It SHALL expand only the current checkpoint and represent later checkpoints by their prerequisite rather than as simultaneous blocked failures. The digital engine check SHALL remain distinct from the candidate geometry preview and SHALL require a complete staff-confirmed recognition map.

#### Scenario: Show mapping and upcoming prerequisites
- **WHEN** staff opens Verification for an uploaded-original whose inventory or identity declaration is incomplete
- **THEN** the digital checkpoint identifies the missing mapping work, Physical tests is shown as “After digital pass,” and Evidence review is shown as “After supplier captures”; only the current checkpoint is expanded

#### Scenario: Exercise private uploaded-source digital proof
- **WHEN** the uploaded-original has a complete staff-confirmed map and staff runs the Digital engine check
- **THEN** QR-free, non-exporting proof tests the expected answer vector and document-bound paper-quad/auto-crop, homography, and recognition gates without fiducial checks; any ephemeral synthetic marks remain digital-only evidence and do not satisfy physical qualification

#### Scenario: Advance to genuine supplier-paper qualification
- **WHEN** the uploaded-original passes its Digital engine check
- **THEN** Physical tests becomes the current checkpoint and requires genuine supplier-issued blank and human-marked known-answer captures with the existing source, page, method, and device provenance; Evidence review follows captured physical evidence and no uploaded source is printed

### Requirement: Explicit single-pass detection contract
The versioned inference envelope MUST carry immutable template/version identity, registration mode, expected page, source dimensions/orientation, input hash, and optional advisory client quad. Document-bound detection SHALL orient raw input, rectify the document exactly once, and then invoke recognition with no geometry-mutating `CropPage` or `CropOnMarkers` step.

#### Scenario: Detect document-bound capture
- **WHEN** inference receives a valid document-bound request
- **THEN** it performs one paper-boundary homography before OMRChecker recognition and records rectification diagnostics

#### Scenario: Reject implicit mode inference
- **WHEN** a detection request lacks an explicit supported registration mode
- **THEN** inference rejects it rather than inferring behavior from native preprocessors

### Requirement: Validated advisory client quad
A client quad MUST contain exactly four finite normalized sensor-frame points in canonical order plus source dimensions and orientation, and MUST be bound to input hash and expected page. The server MUST independently validate, refine, or reject the hint and record accepted/rejected use. A client hint MUST NOT bypass server rectification or qualification gates.

#### Scenario: Accept valid advisory quad
- **WHEN** a quad is finite, ordered, bound to the uploaded image hash/page, and independently plausible
- **THEN** the server may use it as a rectification candidate and records that use

#### Scenario: Reject tampered advisory quad
- **WHEN** the quad is out of range, malformed, stale, or bound to a different image/page
- **THEN** the server rejects the hint and follows the safe recovery or capture rejection path

### Requirement: Server-owned QR-disabled capture context
QR-disabled capture MUST operate only inside a route-bound or server-issued context that pins grading/diagnostic authority, immutable template version, ordered expected pages, source-specific designed-print issuance **or** supplier-stock allocation/custody, and revisioned pending capture set. Browser-selected template, page or stock metadata SHALL NOT become scoring authority.

#### Scenario: Start sequential no-QR capture
- **WHEN** staff starts capture from an authorized grading session using a two-page QR-disabled template
- **THEN** the server creates a pending set with Page 1 as the active target and returns revision-bound page controls

#### Scenario: Reject browser template substitution
- **WHEN** a client submits a different template version or unexpected page target
- **THEN** the server rejects the command without analysis, claim, or score writes

### Requirement: Complete same-identity page pairing
Before material resolution, claims, or scoring, every expected page in a QR-disabled set MUST be bound to the **same** eligible applicant in the route-bound session. `shaded_grid` SHALL require the same non-null machine-detected Applicant Number on every expected page. `write_in_manual` SHALL keep the set held for authorized staff to inspect the preserved identity region on each page and confirm the selected eligible assignment on **each** page with reason, actor, revision, and audit; disagreement or unreadable writing remains held, not guessed. No partial page confirmation binds an applicant or creates claims/scores. Missing identity SHALL produce a reviewable missing/identity-hold state and differing detected or manually confirmed identities SHALL produce `pairing_conflict`, with immutable per-page evidence. Stale or conflicting manual decisions MUST NOT win silently.

#### Scenario: Pair matching shaded-grid pages
- **WHEN** all expected pages contain the same non-null detected Applicant Number
- **THEN** the pending set may proceed to ordinary material resolution and review

#### Scenario: Resolve matching written identities
- **WHEN** authorized staff confirms the same eligible session assignment from each expected page's visible write-in region with a recorded reason
- **THEN** the revisioned set may proceed to ordinary material resolution and review exactly once without recording any invented detected digits

#### Scenario: Hold an unmatched written page
- **WHEN** one page has a reviewed write-in assignment but another page remains unreadable or unreviewed
- **THEN** the set remains held with per-page evidence and performs no applicant binding, claim, or scoring

#### Scenario: Block conflicting identities
- **WHEN** expected pages contain different detected Applicant Numbers or staff confirms conflicting assignments
- **THEN** the system emits `pairing_conflict`, retains per-page evidence, and performs no applicant binding or scoring

#### Scenario: Reject stale manual identity review
- **WHEN** two reviewers submit competing identity decisions against the same pending-set revision
- **THEN** at most one decision commits and the other receives a stale/conflict response without a partial claim or score

### Requirement: Safe multi-page capture lifecycle
The pending capture set MUST enforce idempotency, optimistic revision, expiry, sequential default progression, per-page immutable evidence, and zero partial scoring. Completing one page SHALL NOT increment completed-sheet counts or create a score.

#### Scenario: Advance after Page 1
- **WHEN** Page 1 upload succeeds for a two-page set
- **THEN** the server records Page 1 evidence, advances the active target to Page 2, and leaves the set unscored

#### Scenario: Complete set after Page 2
- **WHEN** Page 2 succeeds and identity pairing passes
- **THEN** the set becomes ready for ordinary resolver/review processing exactly once

#### Scenario: Reject stale page command
- **WHEN** two clients submit against the same prior revision
- **THEN** only one command may commit and the other receives a stale-state response

### Requirement: Local advisory viewfinder and latched auto-snap
The browser SHALL process downscaled camera frames locally with no network request, at most one analysis in flight, stale-frame dropping, and generation cancellation on stream/device/page/visibility/review/unmount changes. It SHALL present the detected quad and `in_bounds`, `angle_ok`, `steady_ok`, and `lighting_ok` gates. Auto-snap SHALL require 300 ms continuous lock and synchronously latch before image draw or encoding; manual capture SHALL remain available.

#### Scenario: Auto-snap once after continuous lock
- **WHEN** all gates remain satisfied for 300 ms
- **THEN** exactly one full-resolution capture is enqueued and further worker frames cannot enqueue another until the latch resets safely

#### Scenario: Cancel stale lock
- **WHEN** active page, camera device, document visibility, review state, or stream generation changes
- **THEN** pending lock and stale worker results are discarded

#### Scenario: Manual fallback
- **WHEN** automatic gates do not stabilize
- **THEN** authorized staff can manually capture and the server still performs authoritative validation

#### Scenario: Explicit file selection for a new server-owned target without a camera
- **WHEN** the server has authorized a different page or set target after a prior accepted capture and staff explicitly selects a new image file
- **THEN** that file may enter the shared Crop Check and ordinary acceptance path without camera sheet-removal observations
- **AND** stale/same accepted targets, changed source/config scope, unknown submissions and unauthorized state remain blocked
- **AND** this explicit file action does not clear the camera Auto or paired-still physical-swap barrier or automatically consume deferred files

### Requirement: Existing authorization and evidence invariants remain binding
All new routes and commands SHALL use the existing `guidance.scoring.omr` capability, resource scope, CSRF protection, idempotency, optimistic locking, audit, immutable evidence, blind-review redaction, and no-partial-score rules. Diagnostic work SHALL remain incapable of production score, claim, qualification, activation, or release writes.

#### Scenario: Denied operator
- **WHEN** an actor without the OMR capability attempts a new draft, policy, page, capture-set, or review command
- **THEN** the server denies the request without disclosing cross-scope data

#### Scenario: Diagnostic isolation
- **WHEN** a Setup OMR Test run uses dual-mode or multi-page capture
- **THEN** it reuses recognition/evidence behavior but cannot mutate production claims, scores, qualification, activation, or releases
### Requirement: Multi-page Studio Navigation and Page-Aware Preview Resolution
The authoring studio and workflow projection MUST provide explicit, page-indexed asset and preview resolution for all ordered pages (1 to 4 pages). The canvas MUST display the exact raster asset corresponding to the active page number and MUST NOT leak another page's canonical preview or raster. Page toggle controls MUST expose active and loading states (`aria-busy`), and high-resolution asset loading MUST provide visual feedback while guarding against race conditions from rapid page switching. Plotted section and document field selection MUST synchronize to the active page and MUST NOT allow mutating another page's items.

#### Scenario: Display exact active page raster
- **WHEN** staff toggles to Page N in a multi-page answer sheet studio
- **THEN** the canvas displays the raster image for Page N, showing a loading indicator until the asset is decoded and never substituting Page 1

#### Scenario: Synchronize section and field selection on page change
- **WHEN** staff changes the active page
- **THEN** the bubble mapping panel synchronizes `activeSectionIndex` to the first section of the new page (or empty state if none exist) and clears document field selection if that field was on the former page

#### Scenario: Guard rapid toggle race conditions
- **WHEN** staff rapidly switches pages before earlier image requests complete
- **THEN** asynchronous image completion callbacks from superseded requests are discarded, ensuring the settled canvas state matches the currently active page URL

### Requirement: Paper-first responsive OMR question review preserves review state
The shared Production/Mock Review MUST retain the existing Camera → Queue → Review → Rapid Triage shell, desktop composition, authorization, save, receipt, dirty-state and evidence semantics. On mobile, selecting a question MUST open a focused modal review sheet while retaining the same paper canvas. Closing and reopening the question MUST preserve its unsaved draft and the canvas SVG/viewBox. Switching sheets MUST clear selection and prevent a previous question draft from appearing on the new sheet. A mobile sheet MUST support Escape dismissal, contained forward/reverse Tab navigation, and focus restoration; resizing to desktop while open MUST remove modal/inert behavior without losing the draft. Identity MUST remain read-only, non-reviewable controls MUST remain disabled, and save failures MUST remain visibly exposed without implying success or discarding the draft.

#### Scenario: Select a paper question, collapse, and reopen its mobile review
- **WHEN** staff selects a mapped question on a narrow viewport, enters a decision note, collapses the review sheet, and reopens that question
- **THEN** the selected question and its unsaved draft remain visible, and the same evidence SVG and viewBox remain in place

#### Scenario: Dismiss the mobile question sheet accessibly
- **WHEN** the mobile question sheet is open and focus is inside it
- **THEN** Escape closes it, Tab and reverse Tab do not escape the modal while it is open, and focus returns to the question that opened it
- **AND** a resize to desktop while open removes modal and inert behavior without clearing the question draft

#### Scenario: Switch sheets while a question draft is open
- **WHEN** staff switches to another sheet in the batch
- **THEN** the previous question selection and draft are cleared from the new sheet while the selected sheet's evidence is shown

#### Scenario: Preserve read-only identity and expose save failure
- **WHEN** the selected evidence includes read-only identity, a non-reviewable question, or a failed save
- **THEN** identity cannot be edited, decision controls for non-reviewable evidence remain disabled, and the save error is visibly announced while the draft remains available

### Requirement: Mock cancellation is housed in shared scanner Settings
The scanner MUST expose the projected Mock cancellation action only in the existing capture Settings surface, not as a persistent status-row control. Preparation-screen cancellation MUST remain unchanged. Existing reason, confirmation, expected-revision, idempotency, unknown-outcome reconciliation, and active/unknown-operation fences MUST remain intact. The same Settings UI MUST be available from Camera, Queue, and Review while capture remains mounted and paused outside Camera.

#### Scenario: Cancel from scanner Settings
- **WHEN** an authorized mutable Mock projects `diagnostic_cancel` and staff opens Settings from Camera, Queue, or Review
- **THEN** the existing Settings surface displays Cancel Mock session, and no persistent status row displays that control
- **AND** cancellation continues through the existing reasoned confirmation and server command contract

#### Scenario: Preparation cancellation remains available
- **WHEN** staff is on the Mock preparation screen for an eligible selected run
- **THEN** the existing preparation-screen Cancel Mock session action remains available with its current disablement and confirmation semantics


### Requirement: Mobile Review metadata and paper tools collapse together
The shared Production/Mock Review MUST default to collapsed tools below 1280px. One shared state MUST hide or show the existing Review navigation row, compact sheet/candidate/Details metadata, and paper Raw/Markings/zoom toolbar together; the paper Tools overlay MUST be the only new affordance and MUST NOT add another row. Expanded mobile Review MUST expose Queue, Review, and Collapse in the existing navigation row. Desktop MUST always show expanded metadata and paper tools without overwriting the user's mobile preference on breakpoint changes. The shell and bottom Previous/#/Next controls MUST remain unchanged. Visibility changes MUST preserve the mounted SVG, viewBox/zoom, selection, unsaved question drafts, and independent question-review bottom sheet.

#### Scenario: Expand and collapse mobile Review tools
- **WHEN** staff opens Review below 1280px and toggles Tools on the paper
- **THEN** the navigation row, compact metadata/Details controls, and paper toolbar appear and disappear together
- **AND** expansion adds no new row and collapse preserves the same evidence SVG, viewBox/zoom, selection, and unsaved review values

#### Scenario: Desktop visibility does not reset mobile preference
- **WHEN** staff has collapsed mobile tools and crosses to desktop, then returns to mobile
- **THEN** desktop Review remains expanded, and the prior collapsed mobile preference is restored

#### Scenario: Keep the question sheet independent
- **WHEN** staff opens or dismisses the mobile question-review bottom sheet while tools are collapsed
- **THEN** the sheet follows its existing modal behavior without changing the shared tools-collapse preference

### Requirement: Local-alignment investigation preserves authoritative evidence
The approved investigation MUST inspect existing registration rather than assume the engine lacks snapping, MUST preserve original maps/captures/reviews/scores, and MUST NOT promote an alternative from review-count reduction or expected-answer agreement.

#### Scenario: Inspect retained troublesome items
- **WHEN** the existing worker is replayed offline against copied retained photo/template evidence
- **THEN** worker/config/page/source identity and existing alignment/classification outputs are recorded without creating or changing a domain capture
- **AND** missing geometry provenance or independently adjudicated marks remains an explicit limitation

#### Scenario: Evaluate an alternative
- **WHEN** residual evidence justifies one bounded alternative to a named registration stage
- **THEN** baseline and candidate use the same accepted raster and pinned map, retain separate attempt outputs, and do not automatically clear review or alter official scores
- **AND** uncertainty, multiple marks, unsafe shifts and stale evidence cannot be converted into acceptance by selecting fewer flagged items

### Requirement: Shared OMR review is contextual and evidence-bound
Production and Mock MUST share contextual stage headers, compact expandable Queue controls, Raw/Markings/authorized Stencil, validated exact-item Review/Triage crops and structured editable reason defaults. Existing authorization, note, draft, evidence identity and save guards MUST remain authoritative.

#### Scenario: Review an item without losing paper context
- **WHEN** staff enters mobile Review, opens header Tools, selects a question and switches permitted evidence modes
- **THEN** one contextual Back to Queue header and unchanged bottom sheet navigation remain; metadata/toolbar collapse together without replacing SVG, zoom or draft
- **AND** Review and Rapid Triage show the same item's validated attempt-bound crop, with no expected-truth disclosure in blind mode and no fake crop on missing provenance

#### Scenario: Complete Mock explicitly
- **WHEN** staff is capturing, reviewing or saving triage decisions
- **THEN** no implicit diagnostic comparison/completion executes
- **AND** explicit completion owns comparison/recording under existing current-page/instance/review/in-flight gates

### Requirement: Partial-anchor registration remains bounded and auditable
Recognition MAY infer unsupported option positions from trustworthy distributed printed-outline correspondences through the single existing registration seam, but MUST preserve pinned map identity, matching/inference provenance, geometry uncertainty, full-footprint bounds and unchanged answer classification rules.

#### Scenario: Discover a partially visible row
- **WHEN** nominal and whole-row candidate discovery fail but independent distributed anchors support one bounded coherent fit
- **THEN** deterministic candidate discovery may propose remaining positions without an answer key, record matched versus inferred geometry, and preserve all review/qualification gates

#### Scenario: Reject unsafe predicted geometry
- **WHEN** anchors are ambiguous/clustered, a competing row or option assignment remains plausible, uncertainty reaches a bound, or required evidence is incomplete
- **THEN** the engine retains held/unreadable status rather than widening search, clipping geometry, choosing fewer flags or manufacturing a blank/single answer
