## ADDED Requirements

### Requirement: Independent message drafts and immutable message versions
Each email-capable canonical institution/domain/slot family MUST have at most one mutable message draft and immutable published message versions. New message content MUST use `notice-content-3`; its bounded email blueprint retains `schema_version=notice-email-1` and the closed existing block schema. Schema identity is not renderer identity: new content3 action-aware email output proposes pinned renderer `notice-message-email-2`, subject to implementation-review validation before code. Historical `notice-email-1` output and existing renderer branches remain unchanged. Subject/title SHALL be at most 255 characters, portal caption at most 500 characters, and email body remains independently bounded. New messages use a shared optional action configuration, typed semantic email blueprint, and owned image assets. Email blocks MUST support approved bounded headings, formatted text runs, lists, tables, links, typed slot tokens and images without arbitrary stored executable HTML. Message records MUST NOT contain active document-builder, paper, document-mode, or Word-import state. A message version MAY explicitly pin one eligible, immutable, ready same-family document version; otherwise it has no document attachment. Publishing MUST atomically pin its own content and exact selected ready version or permitted none after fresh authorization, applicable current proofs, concurrency, idempotency and attributable audit. Document-version saves MUST NOT select a version automatically, mutate a message draft/published pointer, or publish/send a message.

#### Scenario: Save message content independently of a document draft
- **WHEN** authorized staff save a valid message draft while the same family has an independently edited document draft
- **THEN** the message draft stores only message content and its optional explicit immutable document-version reference
- **AND** saving the message does not mutate, reset, or make the independent document draft current or stale

#### Scenario: Publish without an attachment or with an explicit ready version
- **WHEN** staff publish a valid message with no selected document, or with an explicitly selected ready immutable document version owned by the same eligible family
- **THEN** the immutable message version pins its message content and exactly that selected document version or no document
- **AND** no later document save, latest-version lookup, or mutable report pointer can change the publication or its deliveries

#### Scenario: Preserve older message and delivery history
- **WHEN** a new message draft is saved or a later message version is published
- **THEN** older message versions, original source/image bindings, publication identities and hashes, renderer/schema meanings, receipt replay, and frozen deliveries remain unchanged
- **AND** no old publication is silently renumbered, rewritten, resent, flattened, or upgraded

#### Scenario: Keep historical renderer behavior
- **WHEN** new message content uses `notice-content-3` while older versions or deliveries use earlier schemas
- **THEN** the earlier semantic branches remain available unchanged for reading, replay, and delivery
- **AND** each new message version pins its applicable content schema and renderer version

### Requirement: Bounded responsive email content and exact link policy
Every message email blueprint MUST retain `schema_version=notice-email-1`, `layout=flow`, and validated blocks. Canonical blueprint JSON MUST NOT exceed 256 KiB, block count MUST NOT exceed 200, total authored text MUST NOT exceed 20,000 characters, and nesting MUST NOT exceed depth 4. Components, styles, token slots, table structure, and asset references MUST use a closed server-side schema. Unknown components, malformed structure, unsupported style/URL fields, foreign assets, and exceeded bounds MUST return HTTP 422 without silent truncation or writes. Subject/title MUST be at most 255 characters; portal caption MUST independently be at most 500 characters, and a longer valid email body MUST NOT be truncated to that portal limit.

Authored text links and action URLs MUST use the shared server-owned link policy: HTTPS for all nonlocal origins and in production; HTTP is permitted only in `local` or `testing` when its parsed scheme, host, and effective port exactly match the server-configured, verified local `app.url` origin. Client fields MUST NOT define trusted origin, environment, or locality. Credentials/user-info, protocol-relative URLs, and unsafe schemes MUST be rejected; HTTP lookalike hosts, subdomains, or different ports MUST NOT inherit the exception. Validation and rendering MUST NOT fetch destinations or remote assets and MUST NOT rewrite an accepted local HTTP URL to invented HTTPS. This exception does not relax private-image ownership or DOCX external-fetch rejection.

#### Scenario: Save long rich email without truncating portal copy
- **WHEN** subject, caption, blueprint structure, and total text each satisfy their independent limits, including email text longer than 500 characters
- **THEN** the complete typed email blueprint is retained and rendered without shortening it to the portal caption limit
- **AND** portal title/caption remain independently bounded

#### Scenario: Reject malformed or over-bound email without mutation
- **WHEN** a request contains unknown blocks, unsafe URLs, malformed structure, excessive blueprint size/depth/text/block count, or a foreign image reference
- **THEN** the server returns field-specific HTTP 422
- **AND** message draft/version state, pointers, assets, and successful mutation audit history remain unchanged

#### Scenario: Accept only the exact local development HTTP origin
- **WHEN** staff authors an HTTP link in `local` or `testing` whose parsed origin exactly matches the server-configured verified local `app.url`
- **THEN** validation accepts it without rewriting or fetching the destination
- **AND** preview keeps the link inert

#### Scenario: Reject production HTTP and lookalike origins
- **WHEN** staff authors an HTTP link in production, with another host/subdomain/effective port, or with credentials, protocol-relative syntax, or an unsafe scheme
- **THEN** validation rejects it without mutation
- **AND** caller-supplied origin, environment, or locality flags cannot widen the exception

### Requirement: Message-only Word prohibition and document-only safe Word source
New Word uploads MUST be document-only and MUST be accepted only for the three canonical PDF-eligible families: Admissions `accepted`, Examination `session-published`, and Results `released-online`. A Word upload MUST NOT import, replace, or otherwise become current message/email content for any family; composing a message MUST expose no Word upload or email-import path. For an eligible document draft, the server MUST retain the original DOCX privately under the same institution and family, record SHA-256, and verify the checksum on every read, preview, compile, version save, or attachment validation. Inspection/fill MUST use the approved original-DOCX package path and MUST NOT add dependencies, fetch external content, execute source content, accept caller-controlled filesystem paths/public source URLs, or turn Word into an email importer.

DOCX uploads MUST be limited to 10 MiB, at most 200 package members and 100 MiB expanded content, and at most 20 local PNG/JPEG images, each at most 2 MiB and 20 megapixels. XML parsing MUST disable external entities and network resolution. Before extraction/fill, reject traversal or absolute member paths, package bombs, malformed/encrypted or macro-enabled packages, active content, embedded executable/OLE objects, and external relationships requiring resource fetch. Any supported semantic/document-source mapping MUST preserve source order and token meaning; unsupported or lossy content MUST be surfaced for human correction and MUST NOT be silently discarded or represented as faithful conversion.

#### Scenario: Upload Word to an eligible document draft only
- **WHEN** authorized staff uploads a safe bounded DOCX to one of the three PDF-eligible family document editors
- **THEN** the original checksum-bound private source is associated with that document draft for PDF authoring
- **AND** message content, email assets, message review state, and message draft revisions remain unchanged

#### Scenario: Reject Word upload for message composition or ineligible families
- **WHEN** a client attempts to upload Word from a message composer or for a PDF-ineligible family, including by changing client-supplied family/type flags
- **THEN** the server rejects the request without creating a source, document draft, message revision, or audit success

#### Scenario: Reject unsafe DOCX before it becomes usable
- **WHEN** an uploaded package contains traversal, expansion/image-bound violations, external relationships, active objects, external-entity XML, encryption, macros, malformed package content, or an unsafe package type
- **THEN** the server rejects it with a redacted HTTP 422 before extraction or conversion into usable document state
- **AND** it performs no remote fetch, source execution, publication, or message mutation

#### Scenario: Detect source loss or checksum mismatch
- **WHEN** an original DOCX is missing or its bytes differ from the persisted checksum during read, preview, compile, version save, or attachment validation
- **THEN** the source/document cannot be treated as current or ready
- **AND** prior immutable message/document versions and referenced bytes remain preserved

### Requirement: Independent message and document history, revisions, and adoption
Each email-capable family MUST have its own message draft/version history; only the three PDF-eligible families MAY additionally have independently owned document draft/version history. New message content maps legacy multi-output fields explicitly and may hold an exact ready document-version reference; document drafts/versions own only their physical definition/source/paper/catalog/compiler/renderer and actual PDF proof, with thumbnail state as optional presentation metadata. `NoticeDocumentVersion` MUST be immutable and ready only after explicit save-version source/catalog/current actual-PDF validation. Creating or saving it MUST NOT mutate message draft/review/preview, selected attachment or publication. Adoption is an explicit guarded message-draft action. Historical “use as starting point” MUST map complete compatible content/source/provenance into the appropriate draft; inspection alone adopts nothing. Unsupported or unreviewed legacy work MUST retain actionable migration review rather than be discarded, flattened or silently declared publishable. Builtins gain no new authoring/history-generation operation.

#### Scenario: Edit document without invalidating message work
- **WHEN** staff edits or saves a new document version while a message draft is open or already has current email/portal receipts
- **THEN** only that document draft's PDF/thumbnail receipts are invalidated by document edits
- **AND** message revisions, message review, email/portal receipts, and the currently selected attachment remain unchanged unless staff explicitly changes the selection

#### Scenario: Explicitly adopt a new ready document version
- **WHEN** staff saves ready document version N while message draft currently selects version M or no document
- **THEN** the message continues to select M or none until staff explicitly chooses `Attach this version` as a guarded message-draft change; `Keep current attachment` restores the prior exact pin
- **AND** final message publication rechecks ownership, readiness, and current selection

#### Scenario: Map historical content without rewriting it
- **WHEN** staff inspects a historical publication or explicitly starts a new message/document draft from compatible historical content
- **THEN** the original publication, current pointers, frozen deliveries, and source identities remain unchanged
- **AND** the new draft receives an explicit complete mapping, with unsupported content marked for human review rather than silently omitted or approved

### Requirement: Independent preview digests, current receipts, and nonblank PDF safety
Email, portal, document PDF, and document thumbnail projections MUST use independent canonical digests and current-receipt guards. Email digest inputs MUST include email blueprint, subject, shared action, owned image checksums, email renderer version, and synthetic email context. Portal digest inputs MUST include subject, caption, shared action, portal context, and its renderer version. Document PDF digest inputs MUST include immutable document definition/source checksum, paper/orientation, required-token catalog, compiler/renderer versions, and synthetic document context. Thumbnail cache identity MUST additionally bind the canonical document/render/catalog/synthetic-context digest and rasterizer version; it MUST NOT use a whole-message digest, mutable artifact ID alone, or another consumer's identifier as authority. UI and server MUST NOT promote late or mismatched asynchronous results to current.

Changing shared subject/action MUST invalidate Email and Portal only; changing caption MUST invalidate Portal only; changing email body/image MUST invalidate Email only; changing selected document version MUST invalidate attachment validation only; editing the document draft MUST invalidate that document's PDF/thumbnail only. A thumbnail is presentation-only and MUST NOT satisfy a current PDF check, mark a document ready, or satisfy message publication. Reuse the existing PDF thumbnail/rasterizer/cache facilities through a notice-specific adapter and fixed validated namespaces `notice-document-drafts` and `notice-documents`; scope authorization before returning image bytes and never return opaque cache paths as authority. A thumbnail-only failure MAY leave a valid PDF current, with an honest unavailable placeholder and retry/Preview PDF route.

Draft saves MAY retain empty or incomplete document definitions, but server-side current-PDF success, ready-version save, attachment validation, and message publication MUST reject zero printable components, whitespace-only/nonmeaningful document source, and missing or unknown required tokens. A PDF byte-size threshold or text-extraction-only test MUST NOT be used as the blank-output rule because valid image-based documents exist. Validation MUST use source/render semantics, an actual valid PDF, and a type-specific approved required-field catalog. Permits/offers require canonical `application_no`; online scorecards retain their existing `applicant_reference` requirement, aliases, recommended-field behavior, and canonical released-result authority. Other permit/offer fields remain optional/recommended.

#### Scenario: Reject a real blank PDF as current or ready
- **WHEN** a document definition has zero printable components or only whitespace/nonmeaningful source even if a renderer returns a valid one-page PDF
- **THEN** the server rejects current-PDF success, ready-version save, attachment validation, and publication with an actionable error
- **AND** no ready receipt, message/document version, pointer change, or success audit is written

#### Scenario: Reject missing or unknown required tokens
- **WHEN** a document source or typed definition has a missing or unknown token under the approved type-specific catalog
- **THEN** it cannot obtain a current PDF receipt, become a ready document version, or pass message publication
- **AND** the failure leaves prior current versions and safe draft work unchanged

#### Scenario: Preserve image-only valid document semantics
- **WHEN** a nonblank document uses valid image-based printable content and passes the approved source/catalog/render checks
- **THEN** the server may accept its actual valid PDF without requiring extracted text or a minimum byte size
- **AND** a thumbnail failure still cannot certify or invalidate the PDF receipt by itself

#### Scenario: Ignore late preview or thumbnail completion
- **WHEN** an older Email, Portal, PDF, or thumbnail job completes after a newer source, draft, renderer, context, or selection has changed
- **THEN** the stale digest prevents the result from replacing or satisfying the current projection
- **AND** no stale receipt can enable ready-version save or message publication

### Requirement: Separate message and document concurrency, idempotency, audit, and no-write failures
Every new message/document draft create/save, source upload, review, version save, attachment selection and publication MUST freshly authorize, validate family ownership, compare artifact-specific base/generation/lock guards, lock consistently, use stable payload-bound idempotency and atomically audit committed changes. Exact replay returns its original authoritative receipt without duplicate writes/assets/versions/audits; stale/rebound requests return no-write409, invalid/unsafe requests return no-write failure. Message and document generation/lock/op-key scopes MUST be independent, so one artifact save cannot falsely conflict, overwrite or dirty the other. Cross-artifact ownership/readiness/selection is checked freshly for attachment selection and publication. GET, history inspection, preview and pure navigation/view/stage switches MUST NOT change content or published pointers. An explicit guarded save MAY persist document UI phase in its own metadata/revision without invalidating unchanged render proof. Unknown outcomes retain local edits and the same key/payload for replay or authoritative reconciliation. Current output receipts MUST bind the scoped artifact/output/renderer/context/content digest, not an unrelated artifact lock or whole-message fingerprint; final mutation guards remain fresh.

#### Scenario: Detect concurrent edits to the same artifact
- **WHEN** two authorized clients mutate the same message draft or the same document draft from stale revision/lock guards
- **THEN** the later stale mutation returns HTTP 409 without overwriting the committed edit or changing versions, sources, pointers, or success audit

#### Scenario: Do not conflict independent message and document saves
- **WHEN** one client saves a message draft while another saves the same family's separate document draft using their respective current guards
- **THEN** each operation may commit against its own artifact revision
- **AND** neither save changes the other's draft or returns a conflict solely because the other artifact changed

#### Scenario: Replay an unknown mutation outcome
- **WHEN** a client retries the exact same mutation with the same idempotency key and canonical payload after losing its response
- **THEN** the server returns the original receipt without another revision, source, immutable version, pointer change, or success audit

#### Scenario: Reject rebound idempotency or stale attachment
- **WHEN** a client reuses a key with a different payload, or publishes with a stale, foreign, unready, or no-longer-selected document version
- **THEN** the server returns conflict or validation failure without mutating message/document state or recording success

### Requirement: Private asset ownership, scope, and canonical result authority
Every message draft, document draft/version, source, email image, preview, thumbnail, receipt, and historical artifact MUST resolve only within its canonical institution/domain/family and owning office. `CapabilityAuthorizer` remains decision authority: Admissions authoring uses `registrar.setup.manage`/Registrar; Examination uses `guidance.exam.schedule`/Guidance; Results message/document editing, private source/image access, previews, thumbnails, and mutations use `guidance.results.release`/Guidance. Results domain/family/version-list metadata alone MUST continue to allow `guidance.assessment.catalog` OR `guidance.results.release` with Guidance scope, while excluding private message content, document definitions, recipient context, source/image/report bytes, private paths, editor, preview, thumbnail, and mutation data. Client family/type/source flags MUST NOT broaden permissions. The seven configured builtin families MUST remain staff read-only for new authoring/import/preview/test-mail/publication; protected historical data remains scoped read-only. Mail suppression MUST NOT reclassify an authorable family.

A Results `released-online` document MUST derive scorecard values only from canonical immutable released-result identity/version/generation, typed print data, and authorized result-document/release bindings. The editor MUST NOT accept caller-authored score values, read mutable grades as document authority, score, release, or change release state. Message email/portal MUST NOT acquire score/rank/qualification or other protected result facts through document association. Existing domain validity, recipient/channel/dedupe/inbox policy, and email-only failure behavior remain producer-owned.

#### Scenario: Deny cross-family, cross-institution, or metadata-only access
- **WHEN** a user requests or submits another institution/family's message, document, source, image, preview, or thumbnail, or a Results metadata-only reader directly requests protected authoring data
- **THEN** the server denies safely without revealing protected content, existence, bytes, paths, or accepting the binding
- **AND** metadata-only Results access remains limited to permitted metadata

#### Scenario: Keep scorecard content under released-result authority
- **WHEN** authorized staff edits or previews a Results `released-online` document
- **THEN** printed score values come only from the authorized immutable released-result binding and approved typed catalog
- **AND** caller-provided scores, mutable grades, message content, or document selection cannot score, release, or expose protected result data

#### Scenario: Preserve configured builtin and historical records
- **WHEN** a builtin family or retained historical message/document/source/receipt is viewed during cutover
- **THEN** new authoring remains unavailable for builtin families and retained artifacts remain protected read-only under existing scope rules
- **AND** no migration, GET, configuration change, or new schema rewrites, deletes, publishes, or reinterprets historical records or frozen deliveries

### Requirement: Direct authoring paths expose the right controls and honest output state
Email-capable families MUST present a direct message composer for subject, caption, typed email content, owned images, and live responsive Email/Portal preview at exactly 390, 768, and 1024 CSS-pixel widths; the production-safe email renderer MUST be used, never a PDF thumbnail or scaled paper. Previews MUST remain inert and isolated from scripts, forms, navigation, network fetches, and parent-page access. The composer MUST NOT require Setup/Design/Verify stages, a print canvas, physical measurements, Word import, or raw XML review. Eligible families MUST expose their separate notice-owned document entry from the composer’s Document & Publish section, with source choice before document authoring; the document host MUST reuse the existing physical-document editor interaction model and MUST NOT be a hidden mode revealed only by a late Verify-stage choice or a mandatory family-workspace stop. Message and document pages MUST expose clear, reachable primary actions, current output states, actionable field errors, and honest loading/saving/conflict/not-saved/preview-error/document-not-ready/thumbnail-unavailable states. “Published”, “ready”, or “current” MUST be shown only when authoritative receipts and server state establish that outcome. Email image blocks MUST show the actual owned image in the editing surface and provide labelled insert/upload, replace, and alt-text controls. DOCX/document review findings MUST be explained in actionable staff language with a correction path; prior raw XML locations or technical diagnostics MAY appear only as secondary support detail, and there is no new email-import report/review flow. The domain list and composer MUST communicate the staff task with message identity/state and, only for eligible families, the exact selected document identity or honest document preview/thumbnail state rather than internal builder terminology. Responsive controls and persistent actions MUST remain reachable without horizontal page overflow.

#### Scenario: Enter PDF authoring without discovering a hidden mode
- **WHEN** authorized staff selects document authoring from Document & Publish for an eligible family
- **THEN** the independent document entry and current document state are visible before authoring begins, and source selection precedes document editing
- **AND** no message-composer step, late Verify choice, or hidden editor mode is required to expose the document workspace

#### Scenario: See and replace an owned email image while composing
- **WHEN** staff inserts or edits an owned image block in the message composer
- **THEN** the editor displays the actual image rather than only its alt text or asset identifier
- **AND** labelled upload/insert, replace, and alt-text controls operate on same-family owned assets

#### Scenario: Keep Word review out of message composition
- **WHEN** staff edits message text after a previous historical Word-based publication or document source exists
- **THEN** the message composer remains a message-only flow with no Word import, raw XML, or document-source review acknowledgement
- **AND** any currently required document-source findings remain in the document workspace and are phrased as actionable corrections, not an unexplained stale email review

#### Scenario: Keep primary preview actions reachable
- **WHEN** staff opens Email, Portal, PDF, or thumbnail preview on desktop or mobile
- **THEN** the relevant check/preview action and its current, loading, error, or unavailable state are plainly visible and reachable without hunting below unrelated review details
- **AND** the UI never reports an empty or failed render as checked, ready, or publishable

#### Scenario: Preserve valid output checks across independent edits
- **WHEN** staff changes only a document source/definition or only message text/image
- **THEN** only the affected document PDF/thumbnail or email receipt is invalidated, respectively, while Portal and attachment-selection checks follow their specified independent digest rules
- **AND** staff is not required to repeat unrelated current output checks

#### Scenario: Identify family work in staff vocabulary
- **WHEN** staff scans the domain list or reviews the composer
- **THEN** message and document purpose, draft/current version state, and an actual document thumbnail where eligible are understandable without labels such as “Build email” for physical layout work
- **AND** no redundant catalog, arbitrary named notice variant, or staff-facing authored JSON is introduced

#### Scenario: Distinguish current success from errors and uncertain saves
- **WHEN** a save has an unknown outcome, a revision conflict occurs, or a preview/thumbnail fails
- **THEN** the interface preserves safe local edits and presents a truthful recovery action and state
- **AND** it does not imply a successful save, current preview, ready document, or publication without authoritative confirmation

## Trace and disposition

This capability binds E2-S33 and `REQ-DOC-001/003`, `REQ-COMM-001`, `REQ-UX-003/004/009/012` through GF-19/20/21/22. Legacy `Admin/ResultSheetTemplates/Index.svelte`, `Create.svelte`, `Edit.svelte`, and `Admin/ResultSheetTemplateController.php` supply list-first, Word, design, placeholder, analysis, and preview behavior evidence, not greenfield authorization or an approved alternatives/delete/deactivate model. The existing shared result/report editor remains the physical-document authoring archetype; its print compiler remains unchanged. This spec plans independent message composition and document authoring, with source fields approved as above. The isolated prototype was not reviewed by the founder; implementation completion requires actual production workflows.

### Requirement: Notice host uses the confirmed direct composer and standard shared builder
The actionable compact family list MUST open the existing message directly; a family workspace MUST NOT be mandatory. Desktop MUST use Option A side-by-side composition/preview and mobile at 390px MUST use Write/Preview switching; Option B is rejected. One visible Check preview action orchestrates applicable Email, Portal and selected attachment checks while preserving independent server-side proofs. Eligible attachment selection is explicit and exact-version only. The notice-owned `PhysicalDocument` host MUST embed the existing standard `ResultSheetStudio` and common canvas for physical authoring, with no new template builder. `ResultSheetTemplateEditor` and its ordinary report/result routes, authority, persistence, authorization and lifecycle MUST remain unchanged and MUST NOT provide notice authority or persistence. A shared-core defect beyond notice-host fit blocks this notice scope pending separate approval.

#### Scenario: Recover the existing message through the confirmed route
- **WHEN** an authorized staff member selects an actionable notice row
- **THEN** the existing saved message opens directly in Option A's desktop composer/preview or the 390px Write/Preview mobile view
- **AND** a single Check preview action orchestrates required checks while retaining independent proof currentness.

#### Scenario: Reuse standard physical authoring without forking
- **WHEN** staff selects an eligible document operation
- **THEN** the current standard ResultSheetStudio and shared canvas handle physical authoring and existing report/result defaults remain unchanged
- **AND** a shared-core fix beyond notice-host integration is blocked for separate scope.

### Requirement: Canonical action and explicit historical conversion review
New `notice-content-3` messages MUST represent the shared optional Email/Portal action with an explicit enabled/disabled state and a bounded editable label. The server MUST derive its destination from the canonical family mapping; clients MUST NOT submit or edit an arbitrary route or URL. Disabled MUST be an explicit state, not an empty label paired with a live route. The server-resolved action semantics and recipient-specific destination MUST be frozen with the message/delivery identity, not reread from later family defaults. New content3 action-aware Email preview, verified-staff test mail, frozen delivery HTML/plaintext and all corresponding digests/receipts MUST pin `email_renderer_version=notice-message-email-2`; the email blueprint's `schema_version=notice-email-1` remains unchanged. The implementation reviewer MUST validate the proposed renderer identity and persistence/digest/receipt/freeze/dispatch interface before code. Existing historical renderer branches, rendered HTML/plaintext, delivery bytes and receipts MUST remain unchanged.
If the canonical family mapping has no approved action destination, the action MUST remain unavailable/disabled and the system MUST NOT invent or accept a route.

Historical message conversion MUST preserve original safe content and history. Rich content with unsupported heading, nested formatting, list, table, link, mixed paragraph text or image semantics; a noncanonical `action_route`/`action_label`; or an `in_app_title` that differs from `email_subject` MUST be explicitly marked for human conversion review when the new model cannot represent its meaning exactly. Such a projection MUST remain inspectable in the historical reader and MUST NOT be silently saved or published as converted content. No flattening, action removal, channel-title merge, `strip_tags` fallback, blank replacement, or fabricated “Dear candidate,” content is permitted. Review or conversion MUST NOT mutate the original publication, receipt, source, hash, delivery, read-state or version number.

#### Scenario: Render the canonical optional action
- **WHEN** an authorized editor enables or disables the optional message action and supplies a valid bounded label
- **THEN** the action's enabled state and label are shared by Email and Portal, while its destination is derived only from the canonical server family mapping
- **AND** a disabled action emits no destination, and forged client destinations are rejected

#### Scenario: Preserve unsupported historical message meaning
- **WHEN** a historical message contains rich content, a noncanonical action or a channel-specific title that cannot be represented exactly
- **THEN** the original safe content remains inspectable and conversion is explicitly blocked for human review
- **AND** no content, action, title, receipt or frozen historical output is silently dropped, merged, flattened or replaced

### Requirement: Exact ready candidate, permitted-none binding, and pin preservation
For a genuinely new message in an eligible family, the default attachment selection MUST be explicit No PDF. Reopening an existing draft or creating a draft from an existing published message MUST preserve its exact current immutable document pin or none; it MUST NOT select the latest ready version. A document-version save receipt MUST return the exact immutable document identity/version and safe direct composer return. Returning or reloading MUST revalidate that exact same-family ready candidate, never infer a candidate by list order or latest pointer. Candidate browsing is pending selection only: `Attach this version` performs a guarded message-draft mutation; `Keep current attachment` clears the candidate and restores the previous exact pin. Neither may auto-publish, send, or alter the pin without the explicit attach action.

Eligible-family publication MUST include a fresh attachment-binding receipt for the exact selected ready immutable document version or the explicit permitted-none selection. A permitted-none receipt proves only the current binding choice; it MUST NOT require a physical document render. Changing version↔none invalidates only the binding proof, while Email and Portal receipts remain current if their own digest inputs do not change. No-PDF families and builtins MUST NOT expose attachment controls, binding checks, or a PDF publication gate. Document/source formats, actual-PDF readiness, thumbnail behavior, and canonical scorecard authority remain as separately specified.

#### Scenario: Preserve a current pin while browsing a candidate
- **WHEN** version N is returned as ready while the message already pins version M or none
- **THEN** N remains pending by its exact receipt identity until staff chooses `Attach this version`
- **AND** choosing `Keep current attachment` restores the exact prior selection without mutation of the document or publication

#### Scenario: Publish an eligible message with no document
- **WHEN** an eligible-family message selects explicit No PDF and is submitted for publication
- **THEN** publication requires the current binding receipt for that exact none selection
- **AND** it requires no PDF render, does not clear a pre-existing pin silently, and does not select latest

### Requirement: Check epoch and artifact-local recovery
The composer MUST have one visible Check preview orchestration action for applicable Email, Portal and eligible-family attachment-binding proofs. Proof identities MUST remain independent canonical digests and the client MUST fence asynchronous completions with a monotonically advancing interaction epoch in addition to each output's current digest/receipt. A completion from an earlier epoch MUST NOT replace newer state, appear current, or enable publication; unaffected current proofs MAY be reused by their own digest.

Message conflicts and unknown outcomes MUST count as unsaved work for internal and native Back/Forward navigation. A `409` MUST preserve local edits and offer explicit load-current-guards/preserve-local reconciliation, plus a separately confirmed reload-server replacement; refreshing guards MUST NOT silently resubmit. Document handoff MUST wait for the latest acknowledged message save/reconciliation, so an earlier successful save cannot authorize navigation while newer typing remains. Message-draft and document-draft discard MUST be independently confirmed and artifact-local: neither discard may remove the other draft, immutable versions, or retained source assets, and late autosaves MUST NOT resurrect a discarded draft. An unknown operation MUST be reconciled with the same idempotency identity before a new mutation.

#### Scenario: Reject an old Check completion
- **WHEN** an earlier output request completes after a newer Check epoch or output digest has been requested
- **THEN** the old completion cannot replace the latest preview or satisfy its proof gate
- **AND** current proofs for unaffected output digests remain reusable

#### Scenario: Reconcile a conflict without losing either writer
- **WHEN** a guarded message save receives HTTP 409 and staff chooses to preserve local work
- **THEN** current server guards are loaded separately from the local draft, with no overwrite or automatic resubmission
- **AND** reload-server replacement requires a separate explicit confirmation
