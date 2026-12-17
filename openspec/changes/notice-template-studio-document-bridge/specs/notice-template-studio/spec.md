## ADDED Requirements

### Requirement: Direct domain list preserves canonical notice classification
The system SHALL make `/setup/notifications/{domain}` the list-first catalog of all18 canonical notice families for the authorized institution/domain: Admissions5, Examination7 and Results6. Server-owned classification SHALL preserve exactly7 configured system-only built-in families,8 email-capable families with no optional PDF, and3 email-capable PDF-eligible families, based on actual producer/channel contracts rather than Lab/sample email strings or temporary policy suppression. System-only family configuration SHALL remain developer-owned and read-only to staff. An actionable email-capable family row SHALL enter `F=/setup/notifications/{domain}/templates/{slug}/edit` directly with the current published content or draft populated; a family workspace, template catalog or document card SHALL NOT be a mandatory intermediate page. The composer’s Document & Publish section SHALL expose exact document choices only for eligible families. The workspace route MAY remain a quiet secondary history/version view. No arbitrary named variants, delete/deactivate controls, or channel switches are introduced. Metadata-only Results readers SHALL receive only authorized family/version metadata, not message or document content.

#### Scenario: Open a domain list and edit the existing message
- **WHEN** authorized staff selects an actionable email-capable family row
- **THEN** the row opens the existing message composer directly with its saved content populated
- **AND** history/version inspection remains secondary and no family workspace or templates catalog is required first

#### Scenario: Show document choices only for eligible families
- **WHEN** staff opens Document & Publish for a PDF-eligible family
- **THEN** the section offers explicit No PDF, exact ready immutable-version selection, and entry to the separate notice-owned document host
- **AND** the exact current pin is shown; an ineligible family has no PDF controls, binding check, or document authoring route

#### Scenario: Preserve the three authoritative family classes
- **WHEN** staff capability or mail policy changes for a canonical family
- **THEN** its system-only, email/no-PDF, or email/PDF-eligible classification remains determined by actual producer and document eligibility contracts
- **AND** temporary mail suppression cannot create/remove authoring capability or change PDF eligibility

#### Scenario: Inspect history without changing authority
- **WHEN** authorized staff opens a historical message or document version
- **THEN** its content, provenance, source identity and receipt state are read-only, and current pointers, drafts, old deliveries and version numbering remain unchanged

#### Scenario: Keep Results metadata access content-free
- **WHEN** in-scope Guidance staff has `guidance.assessment.catalog` but not `guidance.results.release`
- **THEN** domain/workspace list responses expose only permitted canonical family, version/current-state and draft-availability metadata
- **AND** message text, assets, document bytes, thumbnail bytes, private paths, preview links and protected editor data are omitted

### Requirement: Message editing is a direct friendly composer
`F/edit` SHALL open the message composer directly, not a shared physical-document editor or preparation/setup/verification sequence. The composer SHALL edit a typed, bounded semantic email blueprint that preserves headings, styled text runs, lists, tables and owned images. Its ordinary toolbar SHALL expose bold, italic, underline, list, table, link, focused-selection token insertion, and image insertion. Images SHALL be visible in the authoring surface and provide labelled upload, replacement, alternative-text and selection controls; the actual owned image, not only alt text or UUID, SHALL be visually inspectable. Subject SHALL be at most 255 characters and also supply the portal title; a separate portal caption SHALL be at most 500 characters and SHALL NOT cap or replace the email body. Token choices SHALL be server-authorized for the focused slot, and rendered substitutions SHALL be context-encoded. Arbitrary stored executable HTML, silent flattening, unsafe URLs, remote image fetching, and new dependencies SHALL NOT be introduced.

The composer SHALL visibly present production-safe Email and Portal previews using the actual email renderer and real HTML layout at selectable 390, 768 and 1024 CSS-pixel widths. Width selection SHALL change the preview viewport and cause real responsive reflow, not scale a PDF, thumbnail, image or document canvas. `production_html` SHALL retain verified MIME CID references and image bytes; only browser-only `preview_html` MAY project verified owned bounded PNG/JPEG assets to data URIs. The Email preview SHALL be sandboxed without scripts, same-origin, forms, popups or top navigation and use CSP `default-src 'none'; img-src data:; style-src 'unsafe-inline'`; links SHALL be inert. The composer SHALL provide mobile Write/Preview views, reachable persistent actions, visible focus and no horizontal overflow. Save draft and synthetic test are composer actions; final message publication SHALL occur through a distinct Review & Publish action after applicable current checks, and SHALL apply only to future occurrences.

#### Scenario: Open message editing directly
- **WHEN** staff selects an actionable email-capable row from the domain list
- **THEN** `F/edit` opens the saved subject, caption and email content directly in the friendly composer
- **AND** no Setup/Design/Verify stages, physical canvas, Layers/Inspector, millimeter controls, Word-upload flow, raw XML review, empty preparation page or PDF thumbnail appears as the email-authoring surface

#### Scenario: Use ordinary formatting and focused token insertion
- **WHEN** staff formats selected text or inserts a permitted token at a focused caret/selection
- **THEN** the ordinary toolbar applies the selected formatting or inserts only the server-offered token at that selection without replacing unrelated content
- **AND** unknown tokens and over-limit content are rejected with field-level correction feedback rather than silently removed or shortened

#### Scenario: Upload and correct a visible image
- **WHEN** staff uploads an owned image or replaces an image already in the email
- **THEN** the actual image is visible in the editable email, and labelled upload/replace and alternative-text controls remain available
- **AND** its private ownership, checksum and validated MIME/signature/dimensions govern use; no public source URL or external fetch is introduced

#### Scenario: Preview real responsive production email and portal
- **WHEN** staff switches between Email and Portal preview and selects 390, 768 or 1024 CSS-pixel email width
- **THEN** Email displays the production renderer's current semantic content with real responsive reflow, while Portal displays the shared subject/caption/action at its own portal context
- **AND** production email markup retains CID references, browser-only projected images do not change MIME output, and neither preview uses a PDF/thumbnail representation

#### Scenario: Keep preview inert and private
- **WHEN** authored or token-substituted content contains a link, unsafe scheme, markup, or malformed/foreign image
- **THEN** URL validation rejects unsafe links and the preview sandbox/CSP prevents navigation, script execution, forms, popups and external resource loading
- **AND** invalid assets cannot receive a current successful preview receipt and preview projections are temporary, non-durable resources

#### Scenario: Publish a message only after review
- **WHEN** authorized staff chooses Review & Publish for the current message
- **THEN** the system requires fresh applicable message checks and authoritative concurrency, authorization, audit and idempotency gates before creating an immutable message version
- **AND** publication pins the message for future occurrences only and does not retroactively alter or resend historical deliveries

#### Scenario: Send a synthetic test message
- **WHEN** authorized staff requests a test from the current composer state
- **THEN** the production email renderer uses synthetic values and sends only to that authenticated staff member's verified address
- **AND** the operation does not publish, create a workflow occurrence, notify applicants or claim Sent before an actual transport receipt

### Requirement: Physical document editing remains separate and reuses the incumbent studio
Eligible families SHALL expose a separate notice `PhysicalDocument` host for the three PDF-eligible slots. It SHALL embed the existing standard `ResultSheetStudio` and shared canvas/interaction model for physical editing: Designer Setup → Design → Preview/Verify; Word Copy → Upload → Preview; document navigation, picker, Layers/Inspector, history, paper controls and valid-PDF gates. `ResultSheetTemplateEditor` remains the ordinary result/report route wrapper, persistence and authorization boundary; it is not the notice host and its default consumers SHALL remain unchanged. The source/type choice SHALL precede authoring; no late Verify switch SHALL reveal a hidden editor. Scorecards SHALL continue to use typed canonical released-result authority. A shared-core change beyond notice-host integration blocks this scope pending separate approval.

Document edits and saved versions SHALL be independent of unsaved or saved message edits. Before leaving the composer for document editing, the system SHALL save or reconcile pending message work and preserve it on return. Saving a new document version SHALL NOT change the message's selected immutable document version or silently publish/send; staff SHALL be offered an explicit choice to use the new version or keep the previously selected version.

#### Scenario: Edit an eligible physical document
- **WHEN** staff opens Document & Publish and selects the separate document-authoring entry for an eligible family
- **THEN** `F/document/edit` opens the incumbent physical-document studio with source selection before authoring and the appropriate Designer or Word stages
- **AND** the message composer is not embedded as a mode, stage, or canvas within that studio

#### Scenario: Choose Word or designer before document authoring
- **WHEN** staff starts a new document draft
- **THEN** the source choice is presented before the authoring workspace, with Word Copy → Upload → Preview or Designer Setup → Design → Preview/Verify respectively
- **AND** no hidden authoring workspace is exposed by a later Verify-stage source toggle

#### Scenario: Save document work and return to pending message
- **WHEN** staff navigates from a dirty message composer into document editing
- **THEN** pending message edits are saved or reconciled before navigation and are restored on return without loss or silent publication
- **AND** independent document draft/version changes do not mark or conflict the message draft solely because the document was edited

#### Scenario: Choose a new document version explicitly
- **WHEN** staff saves a new immutable document version while a message selects an earlier one
- **THEN** version M remains the exact current pin while version N is only a pending candidate until staff explicitly chooses `Attach this version`; `Keep current attachment` restores M
- **AND** creating the document version alone neither changes message content nor sends or publishes anything

#### Scenario: Preserve existing report/result editing
- **WHEN** a report or result-sheet consumer opens its existing route in its default mode
- **THEN** its established editor, print behavior, validation and persistence remain unchanged
- **AND** notice message-composer controls and notice-specific attachment behavior are not enabled for that consumer

### Requirement: Document preview, validity and thumbnail are distinct
Document PDF preview SHALL render the actual compiled PDF from the selected source or physical blueprint through the existing document compiler/renderer and verified original DOCX filling path. A notice document thumbnail SHALL be produced from the actual PDF's first page as PNG by the existing `DocumentThumbnailService` and `PdfThumbnailRasterizer`; the thumbnail is presentation-only and SHALL NOT satisfy PDF validity, document readiness, review or publication checks. Thumbnail access SHALL first scope the family/artifact and authorization before returning image bytes. Thumbnail cache identity SHALL use validated fixed namespaces `notice-document-drafts` or `notice-documents`, scoped numeric document artifact IDs, and a supplied digest derived from canonical document definition/source, paper, catalog/compiler/renderer and synthetic-document-context inputs, so neither another source/type/tenant's thumbnail nor a message digest can be reused. UUID family/source identifiers SHALL NOT be cast to integer or replaced with report IDs. A notice-specific warm adapter/job SHALL use the existing thumbnail service; a fake `ReportTemplate` and a parallel rasterizer/cache service SHALL NOT be introduced.

PDF validity SHALL require a nonempty printable source with meaningful printable content, applicable known required-token satisfaction, and a current actual valid PDF render. Save of an empty draft MAY succeed, but zero printable components, whitespace-only/nonmeaningful source, or missing/unknown required tokens SHALL prevent a current PDF success, ready document-version save, and message publication when an attachment is selected. Byte-size thresholds and `pdftotext`-only checks SHALL NOT be used as validity rules because valid image-based documents exist. Thumbnail render failure alone SHALL leave an otherwise valid PDF current, while exposing an honest thumbnail-unavailable placeholder and a Preview PDF/retry path. Stale asynchronous results SHALL never be labeled current.

#### Scenario: Reject a blank or invalid actual PDF
- **WHEN** a document has zero printable components, nonmeaningful/whitespace-only source, missing or unknown required tokens, or an invalid actual render
- **THEN** it cannot receive a current successful PDF receipt, be saved as a ready document version, or satisfy publication's selected-document check
- **AND** a thumbnail or fabricated validity flag cannot make the document ready

#### Scenario: Render and thumbnail the actual document
- **WHEN** staff previews a valid document or opens Document & Publish for an eligible family
- **THEN** Preview PDF presents actual compiled PDF bytes and Document & Publish shows the first-page thumbnail rasterized from that PDF through the existing service
- **AND** the image is visibly distinguished from the full PDF and cannot stand in for the PDF validity receipt

#### Scenario: Keep thumbnails isolated by artifact and canonical inputs
- **WHEN** source, source mode, paper, token catalog, compiler/renderer or synthetic document context changes
- **THEN** the supplied thumbnail digest changes, and only a freshly authorized, scoped artifact lookup can return its private PNG
- **AND** UUIDs are not cast to integer, foreign report IDs/cache paths are not reused, and no opaque cache path is exposed as authority

#### Scenario: Recover when thumbnail rendering alone fails
- **WHEN** actual PDF validity is current but first-page PNG rasterization fails or is unavailable
- **THEN** Document & Publish shows a truthful unavailable placeholder and Preview PDF/retry action
- **AND** valid PDF status remains independent of thumbnail availability

#### Scenario: Ignore stale asynchronous preview completion
- **WHEN** an earlier document preview or thumbnail response completes after a newer document edit/source selection
- **THEN** the earlier response is not labeled current and cannot satisfy the latest document check or selected attachment validation

### Requirement: Independent previews and immutable cross-artifact selection
Email, Portal, Document PDF and thumbnail SHALL have independent currentness inputs. Email digest SHALL cover email blueprint, subject, shared action, owned image checksums, email renderer and synthetic email context. Portal digest SHALL cover subject, caption, shared action, portal context and renderer. Document digest SHALL cover immutable document definition/source, paper, token catalog, compiler/renderer and synthetic document context. Email body/image changes invalidate Email only; caption changes invalidate Portal only; shared subject/action changes invalidate Email and Portal; document draft changes invalidate that document's PDF and thumbnail only. Selecting a different immutable document version invalidates attachment validation only; it SHALL NOT invalidate the current message's Email or Portal previews. No blanket all-preview invalidation SHALL be applied. UI SHALL reject stale/out-of-order results as current.

An email-capable message MAY select no attachment, or one explicitly selected READY immutable document version of the same family when eligible. It SHALL NOT bind a mutable report/document ID or resolve “latest” at send time. Message publication SHALL atomically pin its own fields and selected ready document version only after fresh authorization, concurrency, audit, idempotency and applicable current-message and attachment checks. A document edit/save SHALL NOT mutate a live message pointer. Families without PDF eligibility SHALL never have a PDF publication gate. Future split deliveries SHALL preserve independently frozen message, optional document-version/source/render pins and actual per-recipient context; delivery workers SHALL NOT read latest message/document/report/config/recipient facts. Existing historical delivery readers and snapshots SHALL retain their original schema meanings.

#### Scenario: Invalidate only the affected preview
- **WHEN** staff changes only email body/image, only portal caption, shared subject/action, or only the document draft
- **THEN** respectively only Email, only Portal, Email and Portal, or that document's PDF/thumbnail become stale
- **AND** unrelated current output receipts remain usable

#### Scenario: Change the selected immutable document version
- **WHEN** staff explicitly selects another ready immutable document version for the message
- **THEN** attachment validation becomes stale and must be rechecked against that exact version
- **AND** current Email and Portal previews remain current unless their own digest inputs changed

#### Scenario: Publish a message with an explicit attachment
- **WHEN** staff publishes an eligible message selecting a ready document version
- **THEN** publication pins that exact same-family immutable version and its source/render identity with the immutable message version
- **AND** later document edits, new versions or latest pointers cannot change the published message or a frozen delivery

#### Scenario: Publish a message without a document or from a no-PDF family
- **WHEN** staff publishes with no attachment where the owning workflow permits that choice, or publishes a family that is not PDF-eligible
- **THEN** no mutable/latest document lookup occurs and no PDF check is imposed on the message
- **AND** mandatory inbox, producer-owned channels and existing domain validity remain authoritative

#### Scenario: Preserve historical delivery interpretation
- **WHEN** a historical publication, frozen delivery or replay uses an earlier schema/version
- **THEN** its IDs, hashes, renderer, source/image/report/acknowledgment references, channel meanings and recipient snapshot remain readable and unchanged
- **AND** new split-delivery logic does not reinterpret old payloads or fetch current configuration

### Requirement: Authoring recovery, safe navigation and accessible actions
The catalog, family workspace, composer and physical-document studio SHALL distinguish loading, draft saved, saving, not saved/unknown outcome, conflict with safe local edits, preview updating/current/error, document not ready, thumbnail loading/unavailable, and publication/test outcomes backed by real receipts. Validation SHALL preserve safe input, associate field/form errors and focus an error summary or first invalid control. Conflicts SHALL retain pending work and require explicit authoritative reconciliation; they SHALL NOT silently refresh concurrency tokens and resubmit. Unknown network outcomes SHALL retain safe work and offer idempotent retry or outcome reconciliation, without claiming Saved, Published or Sent absent the corresponding authoritative receipt. Internal and browser navigation with dirty edits SHALL warn, and cancellation SHALL retain the edits. Composer Write/Preview views and persistent actions SHALL remain keyboard reachable at mobile widths and increased text zoom, with semantic labels, visible focus, logical order, textual asynchronous feedback and no horizontal page overflow. Synthetic test/preview contexts SHALL be visibly labeled and exclude credentials, answer sheets, live scores and unrelated applicant data.

#### Scenario: Recover from validation or conflict
- **WHEN** a composer or document save receives HTTP 422 or a stale-write HTTP 409
- **THEN** safe local edits remain available, errors are associated with fields and announced/focused, and conflict reconciliation presents authoritative state without overwriting either writer

#### Scenario: Reconcile an unknown save outcome
- **WHEN** the network fails before the client learns whether a save or test operation committed
- **THEN** the interface shows Not saved/Unknown outcome, retains safe work and offers the same idempotency identity for retry or reconciliation
- **AND** it does not claim Saved, Published or Sent without the authoritative receipt

#### Scenario: Preserve work during native navigation
- **WHEN** staff attempts internal or browser Back/navigation with dirty work or an unresolved save outcome
- **THEN** the interface offers to remain or leave, preserves edits when staff remains, and saves/reconciles message work before direct document navigation
- **AND** returning from document editing restores pending message state rather than stale pre-navigation text

#### Scenario: Use the composer on mobile and with a keyboard
- **WHEN** staff authors and previews a message by keyboard at phone width or increased text zoom
- **THEN** Write/Preview views and persistent actions remain reachable with visible focus, semantic labels, logical focus order and textual live status
- **AND** the page has no horizontal overflow

#### Scenario: Keep synthetic context distinct and safe
- **WHEN** staff opens a synthetic email, portal or document preview/test
- **THEN** the context is visibly labeled synthetic and uses only purpose-bounded sample values
- **AND** credentials, answer sheets, live scores and unrelated applicant data are absent

### Requirement: Scope, privacy and system-only configuration remain authoritative
Every catalog, workspace, composer, document editor, upload, asset, history, preview, thumbnail, test, save, version selection and publication operation SHALL use server-side `CapabilityAuthorizer` and canonical institution/domain/office/resource scope. Admissions SHALL require `registrar.setup.manage` with Registrar scope; Examination SHALL require `guidance.exam.schedule` with Guidance scope. Results domain/workspace version metadata SHALL retain `guidance.assessment.catalog` OR `guidance.results.release` with Guidance scope; Results message/document content, historical sources/assets, preview/thumbnail/editor, test and every mutation SHALL require `guidance.results.release`. Metadata-only readers SHALL not receive subject/body, blueprints, recipient context, document bytes, source/report bytes, private paths, image bytes, thumbnail bytes or protected preview/editor links. Hidden controls, client flags, role-helper grants and role middleware SHALL NOT grant authority. Denied/not-found responses SHALL not disclose foreign resource existence, content or private paths. Private source/assets SHALL remain private and safe URL policy SHALL require HTTPS except HTTP only for the exact server-configured verified local application origin in local/testing; credentials/user-info, protocol-relative URLs and unsafe schemes SHALL be rejected. No validation, preview or renderer SHALL fetch external links or assets.

System-only families SHALL show configured purpose/type and, under existing full-source authority, configured title/body and code-owned variants read-only. They SHALL have no staff message composer, document editor, draft creation, upload, test or publication controls, and direct operations SHALL be rejected server-side. Configuration SHALL NOT become staff-controlled channel or recipient policy. Retained drafts, versions, receipts and assets SHALL remain protected historical data and SHALL NOT be deleted or silently adopted as new configuration. Scorecards SHALL freeze canonical released-result identity/version/generation and typed print data; no editor may author scores, release results or broaden score visibility. New source/type/client flags SHALL NOT broaden access.

#### Scenario: Deny foreign-scope access
- **WHEN** a capable user requests another institution's or office's family, draft, message/document version, source, asset, preview, thumbnail or test
- **THEN** the server returns safe denied/not-found feedback without protected content or existence disclosure

#### Scenario: Preserve Results metadata and full-source gates
- **WHEN** metadata-only Results staff opens a workspace or directly requests an editor, source, asset, preview or document thumbnail
- **THEN** only permitted family/version metadata is returned and every content-bearing operation is denied safely
- **AND** Results release-authorized staff receives the same scoped privacy, validation and concurrency protections without an extra assessment-catalog grant

#### Scenario: Keep a configured family read-only
- **WHEN** appropriately scoped staff opens a system-only built-in or directly attempts current authoring
- **THEN** full-source staff may inspect configured copy read-only and metadata-only staff see purpose/type only, with no current editor or mutation controls
- **AND** direct writes are rejected without draft/version/source/audit-success/provider activity and GET does not provision a draft or alter policy

#### Scenario: Preserve typed scorecard authority
- **WHEN** staff previews or publishes a scorecard document for released online results
- **THEN** its print values derive only from canonical immutable released-result identity/version/generation and authorized typed print data
- **AND** email/portal content and general tokens do not expose scores, ranks, qualification, access keys or answer-sheet facts

#### Scenario: Reject unsafe navigation and remote resources
- **WHEN** content contains an unsafe URL or attempts to load a remote image/resource
- **THEN** the server applies the shared server-owned URL policy, rejects unsafe links and does not fetch destinations or assets
- **AND** an allowed exact-local development HTTP link remains inert in preview, while production markup retains validated URLs without invented scheme rewriting

### Requirement: Enforce the approved source catalog and verify production acceptance
Permits and offers MUST require the canonical `application_no` field in source-gated document readiness. Online scorecards MUST retain their existing `applicant_reference` requirement, aliases, recommended-field behavior, and canonical released-result authority. Other allowlisted permit/offer fields MUST NOT be silently promoted to required; `preferred_program` MUST NOT be represented as an admitted or enrolled program. Empty drafts MAY be saved, but zero printable components, nonmeaningful content, or required-missing/unknown fields MUST block successful PDF proof, ready-version creation, selected-attachment validation, and publication. Production implementation MAY proceed without a founder walkthrough of the isolated prototype; production staff workflows still require real end-to-end verification before acceptance.


#### Scenario: Prevent blank document readiness
- **WHEN** staff attempts the observed zero-component Print-builder path or a nonmeaningful source path
- **THEN** it cannot appear as a current checked PDF or enable message publication with an attachment
- **AND** this prevents the observed 919-byte blank one-page PDF from being represented as ready without relying on a byte-size threshold

#### Scenario: Select the document authoring path before authoring
- **WHEN** staff needs optional PDF authoring for a family
- **THEN** the workspace exposes its separate Document entry and the initial document screen exposes Word or Designer choice before the authoring workspace
- **AND** staff is not required to enter Verify, choose a late Print builder mode, return to Design and discover a newly exposed Print layout

#### Scenario: Inspect and replace an image visibly
- **WHEN** staff edits a message containing an existing banner or inserts a new image
- **THEN** the real image is visible in the editing surface and labelled upload, replacement and alt-text controls are available
- **AND** staff is not limited to an alt-text/UUID placeholder or an asset dropdown with no visible replacement action

#### Scenario: Review meaningful human-facing corrections
- **WHEN** an edit makes an existing document-source review receipt stale
- **THEN** the interface explains in plain language what changed, what needs rechecking and why, and presents actionable correction/review steps
- **AND** raw XML/XPath diagnostics and already-checked opaque findings are not the primary staff workflow or a substitute for acknowledging an unrelated output

#### Scenario: Find previews and actions without deep pane scrolling
- **WHEN** staff first enters a preview/review state on a desktop viewport
- **THEN** the current Email/Portal or Document preview state and its reachable actions are visible in the page flow without requiring a separate sidebar to be scrolled below long source diagnostics
- **AND** the initial state is not a blank viewer that merely instructs staff to choose an output hidden far below

#### Scenario: Avoid repeated cross-output checks
- **WHEN** staff changes only the document source or only message review/content
- **THEN** only projections whose own digest inputs changed become stale, as specified by the independent-preview contract
- **AND** a print-source or document-review change does not force staff to recheck an otherwise current Email and Portal output

#### Scenario: Use staff task language for the active surface
- **WHEN** staff is authoring a message or a physical document
- **THEN** headings, stage labels and actions accurately say Message/Email or Document/PDF for the active surface
- **AND** the domain list and composer expose the message sample and, only for eligible families, the exact selected document version or honest document preview/thumbnail state rather than internal builder terminology such as generic “Build email”

## Legacy disposition and trace

These requirements bind **E2-S33**, `REQ-DOC-001/003`, `REQ-COMM-001`, and `REQ-UX-003/004/009/012`; they use GF-19/20 for provenance and command/delivery boundaries, GF-21 for scoped decision authority, and GF-22 for page, form, accessibility, and protected-preview states. E2-S14/S15 remain supporting result-document/release authorities, not a competing score-authoring permission.

Legacy evidence: `legacy_codebase/application/resources/js/Pages/Admin/ResultSheetTemplates/Index.svelte`, `Create.svelte`, `Edit.svelte`, and `legacy_codebase/application/app/Http/Controllers/Admin/ResultSheetTemplateController.php`. **PRESERVE** list-first discovery, separate document editing, familiar placeholder guidance, Word-versus-design choice, analysis/settings and preview affordances. **REWRITE** storage, authority, concurrency and activation into canonical notice-family/current-version/one-draft semantics. Legacy named alternatives, deletion and deactivate controls are not approved for notice families. The direct domain catalog and compact family workspace are the explicit target disposition.

The existing standard `ResultSheetStudio.svelte` and shared canvas/interaction model are used by the notice-owned `PhysicalDocument` host only for physical authoring. That notice host owns notice routing, authority, persistence, source/render/version state and authorization. `ResultSheetTemplateEditor.svelte` remains the ordinary result/report route wrapper with its existing authority, persistence, authorization and lifecycle; it does not provide notice authority or notice persistence and is not repurposed as a notice host. Neither is the email editor. The friendly semantic message composer is distinct; new Word-to-email import is not a normal current authoring path. Historical Word-to-email/import/report branches remain only as required to inspect/read/replay original meanings. This specification defines acceptance behavior and makes no runtime-completion claim.
### Requirement: Confirmed direct-list Option A workflow and shared PDF studio
The current notice workflow MUST use the compact domain list to open the existing usable message directly; it MUST NOT require a family-workspace intermediate click. History and version comparison remain secondary. Desktop MUST use the confirmed Option A side-by-side composer/preview; 390px mobile MUST use Write/Preview switching. Option B is rejected. One visible Check preview action MUST orchestrate applicable Email, Portal and selected eligible attachment proofs while the server retains independent proof identities. Policy/session controls remain separate from family rows. Eligible-family attachment is explicit and pins an exact ready immutable document version, never latest. The notice `PhysicalDocument` host embeds the standard `ResultSheetStudio` and common canvas; `ResultSheetTemplateEditor` remains the ordinary result/report wrapper and lifecycle, never notice authority or persistence. No builder fork or change to ordinary defaults is permitted.

#### Scenario: Open the existing message directly and check once
- **WHEN** staff selects an actionable family row and edits the existing message
- **THEN** the composer opens directly with saved content populated and one Check preview action orchestrates the applicable independent proofs
- **AND** no mandatory workspace stop or competing primary Check buttons appear.

#### Scenario: Use the selected responsive layout
- **WHEN** staff uses the editor on desktop or at 390px
- **THEN** desktop shows side-by-side compose/live preview and mobile uses Write/Preview switching with reachable actions
- **AND** no slide-over Option B or builder fork is introduced.

#### Scenario: Preserve shared standard PDF consumers
- **WHEN** staff enters eligible document authoring or an ordinary report/result consumer
- **THEN** notice uses the standard shared PDF studio and ordinary consumers retain default behavior
- **AND** any shared-core defect beyond notice-host fit is reported as a blocker, not silently expanded.

### Requirement: Four-section Option A composer and guarded final action
The existing message composer MUST present four freely revisitable sections: **Audience & Subject**, **Message Content**, **Action**, and **Document & Publish**. Desktop MUST keep those sections in the composer column beside the live Email/Portal preview; mobile at390px MUST keep them inside the same Option A Write/Preview switching, not add a slide-over or competing navigation model. New message entry starts at Audience & Subject; existing-message entry preserves saved content with Message Content immediately reachable; document return opens Document & Publish with the exact returned candidate. Section switches are presentation state only and MUST NOT mutate content, require an intermediate save, or invalidate proofs. Audience, trigger and channels MUST remain server-owned/read-only, not targeting or channel controls.
The Action section SHALL expose an explicit enabled/disabled toggle and bounded editable label for the optional shared action; its destination SHALL be derived from the server-owned canonical family mapping, never a client-supplied route or URL. If no approved family destination exists, the control remains unavailable/disabled and no destination is invented. Historical action or channel-title data that cannot be mapped without semantic loss MUST remain in its original safe record and require explicit conversion review rather than being removed, merged or fabricated.


One visible Check preview action MUST request applicable Email and Portal proofs and, only for eligible families, the attachment-binding proof for the exact selected ready immutable version or explicit permitted-none selection. Output proofs MUST remain independent by canonical digest. The client MUST maintain a monotonically advancing interaction epoch; a result may display as current or enable an action only when its epoch is the latest requested and its receipt/digest matches the current output. An older async result MUST NOT replace newer content or certify it. Reuse unaffected current proofs by their own digest.

Document & Publish MUST offer an explicit No PDF selection, the exact ready immutable versions, and entry to the separate notice-owned Word/designer host only for the three eligible families. A genuinely new message defaults to No PDF; reopening an existing draft or publication-derived message preserves its exact existing pin, including none, and MUST NOT infer the latest ready version. Saving a document version MUST return its exact immutable ready identity to the composer; candidate browsing is pending/local only. `Attach this version` explicitly commits a guarded message-draft selection; `Keep current attachment` clears the candidate and restores the prior exact pin. Neither action publishes or auto-attaches. An eligible-family selection of No PDF requires a fresh current binding receipt at publication but no PDF render; no-PDF families and builtins have no attachment controls, binding check, or PDF gate.

The persistent composer actions MUST be quiet More, Save draft and one Check preview. Review & publish MUST open an accessible final confirmation only after all applicable current proofs; opening it MUST send no publication request. The dialog MUST summarize the server-owned family/audience/channels, exact selected version or No PDF, current proof state, and future-only/no-resend effect; it MUST provide Cancel and explicit `Publish message`. Use the existing accessible dialog primitive with labelled title/description, contained/restored focus, Escape/Cancel safety and inert background. Content, selection, proof or guard changes invalidate the confirmation. Double-click or unknown outcome MUST reconcile the same payload-bound publication identity/receipt, not create another publication.

Message conflicts and unknown outcomes MUST count as unsaved work for internal navigation and native Back/Forward. Conflict recovery MUST offer explicit load-current-guards/preserve-local reconciliation without silent resubmission and a separately confirmed reload-server replacement; no last-writer-wins token refresh is allowed. Before document handoff, navigation MUST wait until the latest acknowledged local message state is saved/reconciled, not merely any earlier successful save. Message-draft discard and document-draft discard MUST be separately confirmed and affect only their named draft; neither deletes the other artifact, immutable versions, or retained source assets, and late autosaves MUST NOT resurrect discarded drafts.

#### Scenario: Keep one current Check across independent outputs
- **WHEN** staff checks a composer with Email, Portal and an eligible attachment selection, then a newer Check is requested before an earlier response completes
- **THEN** only the newest interaction epoch and each output's matching current server digest/receipt may be shown as current
- **AND** unchanged output proofs remain reusable while a selected-version or permitted-none binding change invalidates only that binding proof

#### Scenario: Return an exact ready candidate without attaching it
- **WHEN** a document save returns ready immutable version N and the composer opens its direct return
- **THEN** the composer presents N as the pending candidate by the exact receipt identity, including after reloading that return
- **AND** the existing pin remains unchanged until `Attach this version` is explicitly confirmed; `Keep current attachment` restores the exact prior pin

#### Scenario: Publish an eligible message with permitted none
- **WHEN** staff selects No PDF for one of the three eligible families and requests publication
- **THEN** publication requires a fresh binding receipt for that exact none selection and all other applicable current proofs
- **AND** it does not require a PDF render or silently choose a ready document

#### Scenario: Confirm publication accessibly and only once
- **WHEN** staff opens Review & publish with all applicable proofs current
- **THEN** an accessible confirmation shows the exact publication scope and sends no publish request until `Publish message`
- **AND** Cancel, Escape, changed content/proof/guard, double-click, or an unknown response cannot create an unconfirmed or duplicate publication

#### Scenario: Preserve local work through conflict, Back and independent discard
- **WHEN** a message mutation conflicts or its outcome is unknown and staff uses native Back/Forward, reconciles, discards a draft, or enters document editing
- **THEN** navigation remains guarded until explicit reconciliation/choice; preserving local work never silently resubmits or overwrites the server version
- **AND** message and document discard remain independent and handoff waits for the latest acknowledged message state

This specification records the proposed contract only. It adds no UI prototype or founder-QA milestone and makes no source-implementation or acceptance claim.
