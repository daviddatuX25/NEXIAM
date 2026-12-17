## ADDED Requirements

### Requirement: Message-template coverage is independent of PDF eligibility
All18 canonical message mappings MUST remain covered: Admissions5, Examination7, Results6; exactly7 are configured system-only builtins,8 are email-capable/no-PDF families, and3 are email-capable/PDF-eligible families. Only the eleven email-capable families use current staff-authored email revisions; the seven system-only families freeze approved developer-configured copy with no mail or PDF. Capability MUST follow actual producer/template-key/channel contracts, not transient policy suppression, Lab headings/sample email strings, or sample configuration. Optional PDFs remain limited to accepted, session-published and released-online under their exact existing event/registry tuples; other families including face-to-face remain PDF-free. Configuration/template content MUST not change channels, recipients, validity, event dedupe or canonical result authority.

#### Scenario: Resolve a document-free notice family
- **WHEN** an email-capable covered family outside the three PDF-enabled slots dispatches with a published responsive email version
- **THEN** that family's own scoped message is resolved without selecting a PDF or narrowing coverage to attachment-enabled families

#### Scenario: Attach only for the listed PDF slots
- **WHEN** one of the three eligible event/registry pairs selects a valid print source and policy enables email delivery
- **THEN** that email delivery may include its authorized official PDF

#### Scenario: Reject a forged attachment choice
- **WHEN** a noneligible family including face-to-face result release is submitted or dispatched with document attachment settings
- **THEN** server-side validation rejects the invalid configuration and dispatch does not borrow another family's print source

### Requirement: Scoped active-version resolution preserves recipient and policy authority
Before creating delivery rows, EMAIL-CAPABLE events MUST resolve their own immutable version by resource-derived institution, domain and canonical slot; system-only events MUST resolve their approved configured short copy. Neither path may use client/request-global/queued-worker tenant guesses or another institution's family/configured scope. Stable identity recipients, required/optional channels, suppression and generation validity remain workflow-owned; content/layout/config cannot broaden them or disable required inbox. A missing scoped email version retains existing safe producer payload with no borrowed version/document or invented facts. Built-in copy and historical preservation follow the configured-copy requirement below.

#### Scenario: Resolve admission acceptance in its institution
- **WHEN** `admission.accepted.v1` is dispatched for institution A's admission attempt
- **THEN** it resolves only institution A's `admissions/accepted` current version from the canonical resource relationship
- **AND** institution B's similarly named family is never considered

#### Scenario: Resolve examination publication in its institution
- **WHEN** `exam.session_published.v1` is dispatched for an exam session whose academic cycle belongs to institution A
- **THEN** it resolves institution A's `examination/session-published` version with each recipient's permitted event context

#### Scenario: Resolve the explicit online result mapping
- **WHEN** `ReleaseResult` emits `result.released.v1` with intent key `result.released.online`
- **THEN** it resolves that attempt's institution and registry key `result.released.online.v1` / `results/released-online`, not an assumed producer-key match or face-to-face slot

#### Scenario: Keep required inbox and optional channel rules
- **WHEN** a published version contains an email layout and optional PDF but contextual policy requires inbox and suppresses email
- **THEN** the required inbox delivery remains and the suppressed email is not created or sent merely because a template or attachment exists

#### Scenario: Preserve missing-template behavior
- **WHEN** the event institution has no matching current version and another institution does
- **THEN** the producer's existing safe static payload is frozen for the policy-selected recipients/channels with no foreign template or fabricated attachment

### Requirement: Configured system-only copy is frozen for new occurrences only
For a system-only family, dispatch MUST resolve its approved code-configured title/body/variant from actual producer-authorized per-recipient facts and freeze that final short message through the existing durable producer-safe payload/projection contract. It MUST NOT select a new staff-authored family version or create email/print/schema pins merely because historical default email strings exist. Named variants remain selected by existing producer logic. Before first cutover, differences from the current effective institution-owned override/default/fallback MUST receive explicit disposition, preserving earlier protected data and observable semantics rather than silently replacing them. No renderer/source-byte/provider work belongs in the producing transaction.

Existing rows, pending deliveries, successful event replays and authorized retries MUST continue consuming their original frozen copy. Config edits apply only to newly emitted occurrence identities; they MUST NOT backfill unread/read inbox text, clear read state, regenerate an existing delivery or cause a second occurrence. Current configuration, later template publications and mutable resource facts MUST NOT be consulted to repair older frozen messages. Historical authored versions/assets/receipts remain available under their existing scoped read and delivery contracts.

#### Scenario: Change copy after an occurrence exists
- **WHEN** a system-only occurrence was frozen from configuration A and developers deploy configuration B
- **THEN** existing own-recipient inbox/delivery/replay remains A while a genuinely new occurrence freezes B
- **AND** identity/channel/dedupe/read-state ownership is unchanged and no existing notification is resent

#### Scenario: Preserve conditional built-in variants
- **WHEN** the existing online-invitation producer selects scheduled or immediate invitation
- **THEN** the corresponding configured copy is resolved and frozen using that same code-owned branch
- **AND** config cannot change the scheduling decision, recipient scope or mail capability

#### Scenario: Do not add mail from configured copy
- **WHEN** system-only configuration contains descriptive email-like wording or a browser sends a forged authoring/type/channel flag
- **THEN** only the existing allowed system channel can be emitted under its ordinary policy
- **AND** neither an email delivery nor an authored template revision is created

### Requirement: Atomic frozen message and explicit document version with independent portal
For EMAIL-CAPABLE new split authoring, dispatch MUST atomically freeze the selected immutable `notice-content-3` message's email blueprint/subject/schema/renderer/assets and actual allowlisted per-recipient context in explicit `notice-delivery-3`, alongside its independently safe `portal` snapshot and optional exact immutable ready document-version definition/source/catalog/render pins. The message's document reference MUST belong to the same institution/family and eligible event type; dispatch MUST NOT select the latest document, mutable report-template row or unrelated family. Complete context has no missing keys/failure; missing required email values MUST freeze `email_context_missing` metadata without fabricated blanks/samples or suppressing mandatory inbox. No email/PDF/thumbnail rendering, source-byte/checksum/provider I/O occurs before commit. System-only families retain their configured-copy path without fake authored/email/document pins. Historical schema1/2 snapshots MUST retain their exact existing readers and meanings; the new envelope MUST NOT reinterpret them or dual-write obsolete aliases.

#### Scenario: Pin a message and a separately saved document
- **WHEN** an event selects message version7 explicitly attached to ready document version2
- **THEN** email freezes message7's schema/renderer/content/assets and document2's definition/source/render pins before commit, while inbox freezes its independently safe short snapshot
- **AND** saving document3 or publishing message8 later cannot change that delivery or cause a latest-version lookup during send/retry

#### Scenario: Reject a mutable report or foreign document reference
- **WHEN** a selected reference is a mutable report-template ID, document draft, nonready version or another family/institution's document
- **THEN** it cannot become a valid authored attachment binding or borrow protected source bytes
- **AND** producer, publication and postcommit handling retain their existing integrity versus channel-failure semantics without inventing a replacement attachment

#### Scenario: Personalize two recipients in one event
- **WHEN** a session publication targets recipients A and B with different names, links and permitted event facts
- **THEN** each delivery freezes only its own typed actual context and exact message/document/source pins while each inbox retains its own safe short snapshot
- **AND** B cannot receive A's values, substitutions, assets or applicant-specific link

#### Scenario: Preserve historical imported provenance without new email import
- **WHEN** a retained publication or explicitly mapped message originated from earlier reviewed Word-to-email content
- **THEN** its original source/report/review and asset references remain protected immutable provenance under the appropriate retained branch
- **AND** later document-only upload or ordinary new composer editing cannot silently rewrite historical bindings or require a new Word-to-email import

#### Scenario: Roll back domain dispatch
- **WHEN** the authoritative producer transaction fails before commit
- **THEN** no channel delivery snapshot or after-commit send is exposed as a committed workflow outcome

#### Scenario: Isolate missing recipient facts to email
- **WHEN** a selected blueprint requires an absent or invalid authoritative recipient/event value
- **THEN** the domain transition and independent required inbox commit with the email preparation failure and catalog-key-only redacted metadata
- **AND** postcommit preparation reports failure without blank/sample substitution, current-fact relookup or a successful send claim

#### Scenario: Preserve atomic snapshot integrity failure
- **WHEN** snapshot serialization, durable receipt persistence or mandatory audit integrity fails in the producer transaction
- **THEN** the transaction fails without committed snapshots or committed delivery scheduling
- **AND** the error is not swallowed as a nonblocking email/PDF/thumbnail failure

#### Scenario: Keep inbox independent of postcommit asset failure
- **WHEN** committed email preparation finds a missing or checksum-invalid source/image
- **THEN** email fails truthfully under scoped recovery while the domain transition and required inbox remain available
- **AND** no email/document lookup failure suppresses the safe frozen portal copy

### Requirement: Responsive email rendering is distinct from print rendering
The production email renderer MUST render flow blocks from a blueprint with `schema_version=notice-email-1` into email-safe HTML/table markup and a usable plain-text alternative with safe inline styles, responsive images/tables, semantic text and context-encoded tokens. It MUST validate closed component/style/link rules and only owned checksum-valid assets. It MUST NOT use millimetre print HTML, a PDF/thumbnail/image approximation, arbitrary executable HTML or PDF scale as the email body. The direct composer Email preview and synthetic test MUST use the same exact pinned rendering branch at390/768/1024 CSS-pixel viewport widths. The independently bounded email body MUST NOT be truncated to the500-character portal caption. Original Word layout fidelity applies only to the separate physical document path.

Production email images MUST remain MIME CID references backed by verified owned PNG/JPEG bytes. Composer Email preview alone projects known CID references into bounded `data:image/png` or `data:image/jpeg` URIs after ownership/SHA/MIME/signature/dimension/size verification: at most20 images, each≤2MiB and20MP, with bounded base64 expansion. Unknown CID or missing/corrupt/foreign asset MUST fail without current proof. Preview-only data-URI projection MUST NOT alter production MIME bytes; historical content2/`notice-email-1` output remains unchanged under its pinned branch, while action-aware content3 uses its separately pinned renderer identity below. For content3, `email.projection_sha256`, `email_sha256` and server `preview_receipt` bind current email/output/renderer/context/assets, not whole-message caption/document fields or an unrelated changing lock; historical content2 keeps its original content_sha256 receipt semantics. Preview sandbox MUST exclude scripts/same-origin/forms/popups/top-navigation and use CSP `default-src 'none'; img-src data:; style-src 'unsafe-inline'`; links are inert, external loads forbidden, and data-URI projections never enter durable versions/deliveries/thumbnail caches. Clean projections/temporary resources after materialization/replacement/unmount; revoke blob URLs if allocated.

Renderer hyperlink/action validation MUST share the authoring policy: HTTPS for all nonlocal origins and all production links; HTTP only in `local`/`testing` for a parsed origin exactly matching the server-configured, verified local `app.url` scheme/host/effective port. Credentials/user-info, protocol-relative URLs and unsafe schemes MUST be rejected; HTTP to a lookalike/subdomain/different port or other origin MUST NOT qualify. Browser input MUST NOT establish the trusted origin/environment. Rendering MUST NOT fetch link destinations or remote assets, rewrite a frozen HTTP URL to HTTPS, or replace it with a current-origin URL. Allowed links MUST remain unchanged in `production_html` and inert in `preview_html`; the preview sandbox/CSP and frozen-context/retry rules remain unchanged. Invalid frozen links MUST fail affected email truthfully under the existing channel-isolation contract.


#### Scenario: Render a rich responsive email
- **WHEN** the mail channel receives a valid frozen flow blueprint and recipient context
- **THEN** it delivers that version's safe HTML and plain-text alternatives with complete component text within the email schema limits
- **AND** it does not substitute the 500-character portal caption for the full email layout

#### Scenario: Use matching preview and delivery rendering
- **WHEN** Check or synthetic test mail renders a draft at Phone, Tablet, or Desktop width
- **THEN** it uses the same validated email renderer as production with clearly synthetic substitutions
- **AND** width changes affect actual HTML reflow without changing print paper size or using PDF scaling

#### Scenario: Reflow a local image in preview and deliver it by CID
- **WHEN** Check renders an owned checksum-valid imported raster image and synthetic test mail or a workflow email uses the same pinned renderer/asset
- **THEN** the browser displays/reflows the verified image through `preview_html` data URIs while mail retains `production_html` CID references and matching verified inline attachment bytes
- **AND** preview creates no public resource, external fetch, durable projected output, or claim of transport success

#### Scenario: Encode hostile token values
- **WHEN** a permitted token value contains markup, quotes, or unsafe URL content
- **THEN** the renderer applies output-specific encoding and link validation rather than inserting executable markup or unsafe links

#### Scenario: Preserve a permitted exact local-origin link without fetching
- **WHEN** a local/testing render consumes a validated frozen HTTP URL for the exact server-configured verified local application origin
- **THEN** production email retains that URL while the browser projection makes the link inert
- **AND** schema and renderer use the same origin rule without a destination request, fabricated HTTPS conversion or current-origin substitution

#### Scenario: Enforce HTTPS outside the local-development exception
- **WHEN** rendering encounters HTTP in production, an HTTP foreign/lookalike/subdomain/different-port origin, or any credential-bearing/protocol-relative/unsafe-scheme URL
- **THEN** link validation fails that email truthfully without rewriting the destination, sending unsafe content or affecting required safe inbox delivery
- **AND** local-development configuration supplied by the browser cannot authorize that link

#### Scenario: Reject a foreign or corrupted email asset
- **WHEN** frozen email state references an asset outside the family/institution or with bytes failing its checksum
- **THEN** rendering fails safely without exposing that asset or falling back to an unverified remote fetch

### Requirement: Original-layout Word and physical PDF use the pinned document definition
For new split snapshots, any attachment MUST be the exact immutable ready document version pinned by the message, not active composer paper fields or a mutable report row. `source_kind=docx` uses the privately owned verified original Word plus existing typed filler/LibreOffice; `source_kind=builder` uses frozen physical blueprint/paper/catalog/compiler/render pins and existing PDF renderer. When no document is selected, no attachment is generated. Historical document_mode unions retain their original branches. Email edits MUST NOT rewrite document geometry/source and document saves MUST NOT rewrite email. Successful email rendering, a valid thumbnail or PDF header alone cannot certify document validity. Word, a thumbnail or synthetic preview MUST NOT replace the actual official PDF attachment.

#### Scenario: Edit email while preserving an exact Word document pin
- **WHEN** a new message version changes email text while explicitly retaining the same ready Word document version
- **THEN** email uses its new content and PDF fills the unchanged pinned original Word from the frozen actual authorized context
- **AND** no Word-to-email conversion, new document version or geometry rewrite is implied

#### Scenario: Compile the pinned physical blueprint
- **WHEN** a new delivery pins a ready builder document version
- **THEN** its frozen physical blueprint, paper/catalog/compiler/renderer pins are used, not email flow blocks or the current document draft

#### Scenario: Send without PDF where permitted
- **WHEN** the message has no selected document and its owning workflow permits that choice, or policy creates only inbox
- **THEN** no PDF is fabricated or required merely by family eligibility

#### Scenario: Reject empty document readiness rather than fake attachment success
- **WHEN** a proposed document has zero printable components, nonmeaningful content or missing required typed fields
- **THEN** it cannot receive successful current PDF proof, become a ready immutable version or satisfy an attachment publication
- **AND** postcommit selected-document integrity/render failure reports truthful affected-email failure rather than a successful blank or substituted attachment

### Requirement: PDF thumbnails are scoped presentation derivatives only
Document preview MUST use actual verified synthetic-context PDF bytes through the existing physical compiler or original Word path. Document thumbnails MUST reuse `DocumentThumbnailService` and `PdfThumbnailRasterizer` with private scoped artifact/cache identity and the canonical document/render/catalog/synthetic-context digest. Thumbnail reads MUST freshly authorize the owning notice institution/family/full-source scope; report roles, browser IDs/cache paths or metadata-only list access MUST NOT grant bytes. A late job/different digest cannot certify or display another document as current. PNG cache cleanup MUST affect derivatives only. Thumbnail generation MUST NOT run inside a producing domain transaction, enter a frozen delivery snapshot, replace an official attachment or become PDF/readiness proof. A thumbnail-only failure MAY show an honest unavailable placeholder with valid actual PDF access, without falsely invalidating a valid message/document.

#### Scenario: Preview a document using existing PDF and thumbnail tools
- **WHEN** authorized staff previews a valid document version and its first-page thumbnail is prepared
- **THEN** the full preview displays actual verified PDF and the thumbnail rasterizes that PDF through the existing bounded service
- **AND** the thumbnail is labelled/presented as a document derivative, never responsive email or production attachment

#### Scenario: Reject foreign thumbnail or stale cache output
- **WHEN** a request or completed warm job targets a foreign institution/family or an obsolete source/render/context digest
- **THEN** it cannot expose private bytes or replace the requested current thumbnail
- **AND** no foreign cache/source/history is purged to repair it

#### Scenario: Distinguish thumbnail failure from actual PDF validity
- **WHEN** current source/catalog/PDF checks passed but first-page rasterization/cache preparation fails
- **THEN** UI reports thumbnail unavailable and retains truthful scoped PDF access
- **AND** neither a placeholder nor a successful blank PNG substitutes for content validation

### Requirement: Scorecards derive only from canonical released result authority
For online result release, an official scorecard MUST derive exclusively from the canonical released `ResultDocument` authority and its immutable score/release snapshot, whether using its existing verified PDF or an authorized frozen DOCX/builder presentation. The delivery MUST pin result-document identity/version, recipient/institution, release validity/generation, authorized official data binding, and checksums. A notice editor, token catalog, uploaded document, or email blueprint MUST NOT author competing scores or promote draft/unreleased result values. Scores MUST remain absent from general email/portal notice context; only the separately authorized official scorecard artifact may contain canonical released score content.

For protected `results/released-online`, new document-only Word authoring MUST retain the complete original private DOCX and distinct canonical typed print catalogue in the separate document studio while general email is composed independently. Message publication pins an exact ready document version; dispatch freezes its source/render definition and authorized immutable released-result identity/version/generation binding. Upload MUST NOT convert scorecard tables into general email, create email score tokens or manufacture an email conversion report. Document edits invalidate only their relevant PDF/thumbnail proof; unaffected email/portal checks remain current. Postcommit filling uses only the pinned authorized released `ResultDocument` snapshot/data-provider authority and original checksum, never caller scores, mutable grades or latest templates. Earlier `purpose=print`/combined-state sources remain unchanged under historical schema/read/replay branches; no new current email import is exposed.


#### Scenario: Attach a canonical released scorecard
- **WHEN** an eligible online release selects an official scorecard for the matching applicant and institution
- **THEN** the PDF uses only the canonical immutable released result snapshot and verified source/artifact binding
- **AND** email and portal notice text remain general release/link content without score values

#### Scenario: Reject another applicant's or unreleased result
- **WHEN** an attachment binding refers to another recipient/institution, an unreleased result, or caller-authored score values
- **THEN** attachment preparation rejects the binding without exposing result content or creating a second score authority

#### Scenario: Deliver separately designed email with an original Word scorecard PDF
- **WHEN** an eligible new released-online delivery freezes independently composed general email plus an exact ready original-Word document version and authorized immutable released-result binding
- **THEN** postcommit email rendering uses only frozen email state while PDF fills typed canonical print tokens from the pinned released result and verified original Word source
- **AND** no score values enter general email/portal context, no email conversion/report is fabricated and later source/result changes cannot reinterpret the frozen delivery

#### Scenario: Honor invalidated release delivery
- **WHEN** authoritative release validity or generation rules suppress a pending result delivery
- **THEN** the existing validity worker/policy suppression remains effective despite the frozen notice version or PDF binding
- **AND** the worker does not rewrite the snapshot to a newer result or notice

### Requirement: Queue and recovery consume only frozen content
Queued mail, inbox delivery, mailable rendering, and authorized manual retry MUST consume only their existing frozen delivery snapshot or immutable owned artifact bindings. After commit the email channel MUST select the exact pinned `email_renderer_version` and schema branch, validate frozen context/assets, verify asset ownership/checksums, render HTML/plain text from the frozen blueprint, and prepare any selected PDF before provider I/O. They MUST NOT query a live family/draft/current version or current recipient/event facts to select content or fill missing context. A later publish, draft edit, DOCX reupload, recipient/event change, or renderer upgrade MUST not alter an existing delivery. Renderer/schema branches MUST remain available for retained snapshots; any changed semantic output MUST introduce a new version rather than rewrite an old branch. An unavailable pinned branch MUST fail truthfully, never substitute the newest renderer. Historical frozen rows, including already rendered HTML/text or separate channel fields, MUST use their original stored output/schema unchanged without regeneration or backfill to the new blueprint model. Notification occurrence deduplication, generation validity, idempotency, scoped recovery, and actual delivery outcome rules MUST remain authoritative.

#### Scenario: Publish while a delivery is queued
- **WHEN** version 8 is published after a delivery froze version 7 but before its queue attempt starts
- **THEN** the attempt uses only version 7's frozen recipient content, renderer/output pins, and source provenance

#### Scenario: Retry after DOCX reupload
- **WHEN** the original attempt fails and a later draft uploads another DOCX or publishes another layout
- **THEN** authorized retry uses the original frozen source and context rather than the current draft or version

#### Scenario: Deliver an old channel-field snapshot
- **WHEN** a retained delivery contains historical separate email subject/body and in-app title/body without the new email blueprint
- **THEN** the worker uses those original fields under their established schema rather than demanding new import review or rewriting them into shared fields

#### Scenario: Retry after renderer and recipient changes
- **WHEN** a delivery is retried after a new renderer version is deployed or the applicant name, seat, session, or link facts change
- **THEN** it uses its retained exact renderer/schema branch and frozen actual context without current-fact lookup
- **AND** no old renderer branch is semantically rewritten and an unavailable pinned branch reports failure rather than silently upgrading

#### Scenario: Preserve historical rendered email output
- **WHEN** a retained delivery already stores rendered HTML/plain text under its historical schema
- **THEN** send/retry consumes that stored output unchanged instead of rendering it from a new blueprint or current renderer

#### Scenario: Recover with current authority but immutable content
- **WHEN** staff requests delivery retry
- **THEN** the existing recovery action freshly checks capability/scope, delivery state, and validity/idempotency without substituting current template content

### Requirement: Verified private artifacts and attempt cleanup
Before attachment, source ownership and SHA-256 MUST be verified and generated PDF bytes MUST have their SHA-256 verified against the written file and recorded in attributable delivery-attempt artifact metadata. Original DOCX/source/report hashes are publication/dispatch provenance; generated PDF output hashes MUST be recorded at the actual render attempt, not fabricated at dispatch. Every attempt/preview MUST use unique private temporary artifact ownership; files MUST remain only until synchronous send or preview-response materialization finishes and MUST be removed in `finally` on success and failure. Retry MUST create a fresh temporary artifact from the same pinned source or reverify the immutable released PDF. Cleanup MUST not delete source/assets/reports referenced by historical versions or retained deliveries.

#### Scenario: Clean a successful PDF attempt
- **WHEN** synchronous mail completes with a verified attachment
- **THEN** the attempt retains safe checksum/provenance metadata and removes temporary PDF, filled DOCX, and private temporary directory

#### Scenario: Clean conversion or transport failure
- **WHEN** conversion, checksum verification, or synchronous send throws
- **THEN** any temporary/intermediate artifacts are removed and the attempt records the truthful failure state without marking delivery successful

#### Scenario: Retry after prior temporary output removal
- **WHEN** a failed delivery is retried after cleanup
- **THEN** it renders a new private artifact using the frozen source and records that attempt's verified checksum without an old temporary path

#### Scenario: Verify an existing official result PDF
- **WHEN** a snapshot binds an immutable released `ResultDocument` PDF
- **THEN** the matching recipient/institution/release binding and stored PDF checksum are verified before attachment

### Requirement: Synthetic test mail is isolated from workflow delivery
Test mail MUST require the same scoped authoring capability, a current validated draft/review state, and payload-bound idempotency. It MUST send only to the authenticated staff member's server-verified address using safe synthetic recipient/event values and the same email renderer and eligible PDF security path. Client-supplied applicant addresses, arbitrary recipients, live recipient lookup, access credentials, live score snapshots, or another tenant's assets MUST be rejected. The test MUST not publish a version, create a workflow occurrence/applicant notification, satisfy production delivery gates, or claim Sent from mere enqueue/preview success. Test attempts MUST have isolated attributable audit and truthful queued/sent/failed outcome, without leaking private paths or content.

#### Scenario: Send one safe synthetic test
- **WHEN** authorized staff requests a test of a current valid draft
- **THEN** only that staff member's verified address receives the synthetic email and any eligible synthetic PDF, with isolated audit and actual transport outcome
- **AND** applicants, workflow occurrences, version pointers, and production inbox counts remain unchanged

#### Scenario: Reject arbitrary test recipients
- **WHEN** the browser submits an applicant, another staff address, or an unverified address as test recipient
- **THEN** the server rejects the request instead of broadening the verified staff recipient boundary

#### Scenario: Retry a test with an unknown response
- **WHEN** staff retries the same test operation after a network response loss
- **THEN** the same idempotency receipt/outcome is returned rather than sending a duplicate test or reporting an unobserved success

### Requirement: Delivery failures preserve the authoritative workflow
Missing required email context, mail rendering, PDF conversion, asset/checksum verification, or provider failures MUST be isolated to the email channel without rolling back or blocking the committed admission, scheduling, or release transition or independently safe required inbox. Email/PDF rendering, asset reads/checksum verification, and provider work MUST occur only after the authoritative producer commit. Required email context absence MUST be persisted as a preparation failure during dispatch without throwing a domain rollback; after-commit preparation MUST report it truthfully. Failures MUST retain frozen blueprint/context/version/source pins, record truthful redacted degraded/failed/retry state, and never relookup current facts, upgrade the renderer, or fabricate output on retry. Snapshot serialization, durable receipt persistence, and mandatory atomic audit integrity errors MUST still fail the producer transaction; they are not email rendering/provider failures. An email requiring its selected official PDF MUST not be silently sent as successful without it. No failure path may substitute another tenant/recipient/source, truncate content, bypass acknowledgment, or declare delivery success from preview or queue acceptance.

#### Scenario: Fail the selected PDF path
- **WHEN** the DOCX converter or PDF renderer is unavailable for an email requiring that selected official PDF
- **THEN** the email attempt reports failure/degradation with recovery, not a successful attachment-free send
- **AND** the committed domain transition and independently required inbox behavior remain authoritative

#### Scenario: Fail the provider after commit
- **WHEN** the email provider fails after the event and delivery snapshot commit
- **THEN** the core workflow remains committed and the delivery records the actual failure with scoped recovery rather than a Sent claim

## Trace and disposition

This capability binds E2-S33, `REQ-COMM-001`, `REQ-DOC-001/003`, and `REQ-UX-003/004/009/012` through GF-19/20/21/22; canonical result-document authority and E2-S14/S15 remain unchanged. **PRESERVE** the established policy/durable recipient/after-commit/recovery behavior and the existing DOCX original-layout and millimetre print seams. **REWRITE** content resolution into complete per-recipient frozen multi-output/provenance pins and add distinct responsive email rendering. Legacy/report document affordances do not authorize arbitrary score authoring, new recipients/channels, a second renderer canvas, or broadened PDF slot eligibility. Historical focused checks do not prove semantic Word import, complete recipient isolation, or this corrected end-to-end delivery contract.

### Requirement: Staff authoring uses one Check and exact selected output pins
The staff composer MUST be entered directly from the actionable compact family list, with no mandatory intermediate family workspace. It MUST use confirmed desktop Option A side-by-side layout and 390px mobile Write/Preview switching; Option B is rejected. One visible Check preview action MUST orchestrate Email, Portal, and only the selected eligible attachment proof without coupling their backend digests. Attachment selection MUST be an explicit exact ready immutable version, never latest. Examination policy/session controls remain separate. The notice-owned `PhysicalDocument` host reuses the standard `ResultSheetStudio`/shared canvas for physical authoring; the ordinary `ResultSheetTemplateEditor` report/result routes and their authority, persistence, authorization and lifecycle remain unchanged and MUST NOT provide notice authority or persistence. No builder fork is permitted. These UI decisions MUST NOT alter producer transaction ownership, frozen recipient…

#### Scenario: Check a message and publish its explicit attachment
- **WHEN** staff checks and publishes a message with an explicitly selected eligible ready document
- **THEN** one staff action orchestrates current proofs and publication pins the selected immutable version under fresh scoped guards
- **AND** no worker resolves latest or performs final rendering/assets/provider work inside the producer transaction.

#### Scenario: Preserve document rendering and delivery ownership
- **WHEN** a selected immutable document is eventually consumed by a producer workflow
- **THEN** producer transaction freezes its exact source/render identity and actual recipient context only
- **AND** rendering, final asset generation and provider I/O remain postcommit and source-origin isolated.

### Requirement: Action-aware email rendering pins a distinct renderer identity
The email blueprint for new `notice-content-3` messages MUST keep `schema_version=notice-email-1`; schema identity MUST NOT be reused as the new renderer identity. New action-aware email output MUST pin proposed `email_renderer_version=notice-message-email-2` consistently for composer Email preview, verified-staff synthetic test mail, frozen delivery HTML and plaintext, and each corresponding preview/test/dispatch receipt or digest. The renderer MUST include the same canonical optional action semantics in its safe HTML and plaintext output. A published action's enabled state, bounded label, server-derived canonical family destination and recipient-specific resolved link MUST be frozen with the message and recipient delivery; workers and retries MUST NOT consult later family defaults or client/request URLs. Disabled actions MUST produce no action link. The implementation reviewer MUST validate this proposed identity and the complete persistence/digest/receipt/freeze/dispatch contract before code. This is not a claim that a new renderer exists or has passed acceptance.

Existing historical `notice-email-1` renderer/output branches, stored rendered HTML/plaintext, MIME bytes, receipts and frozen deliveries MUST remain semantically and byte-for-byte unchanged. A new semantic rendering behavior MUST use its pinned new branch; a worker MUST fail truthfully if that exact branch is unavailable rather than upgrade old output. Email schema, document source formats, family eligibility, recipient/channel authority, report/result recovery ownership, and canonical released-result scorecard bindings remain unchanged.

#### Scenario: Render an action-aware new message consistently
- **WHEN** Check, synthetic test mail, or a new frozen delivery renders the same content3 message with a canonical action enabled
- **THEN** HTML/plaintext output uses `notice-message-email-2` and the same frozen server-derived action label/destination semantics
- **AND** each corresponding receipt binds that renderer identity while the blueprint remains `notice-email-1`

#### Scenario: Preserve historical output and disabled action
- **WHEN** a historical delivery is retried or a new content3 message has its action disabled
- **THEN** the historical output remains unchanged, and the new disabled-action output has no action destination
- **AND** no historical branch is silently upgraded or given a current family-default route
