# Design: Friendly Message Composition and Separate Notice Documents

## Context

**Approved direction; production implementation remains unproven.** HANDOFF§16's real permit walkthrough is primary problem evidence. Earlier shared-studio implementation and passing scopes are historical, not acceptance of the new product. Existing GF-19/20/21/22, producer/channel/capability contracts and E2-S33 remain authority; unchecked source tasks and absent parent evidence are not implementation proof.

Source facts:

| Source | Reusable implementation / constraint |
|---|---|
| `PhysicalDocument` notice host / `ResultSheetStudio.svelte` | The notice host embeds the standard shared physical canvas/interaction model only. `ResultSheetTemplateEditor.svelte` remains the ordinary result/report wrapper, persistence and authorization boundary. Reuse studio for PDFs only; never fork it or move notice lifecycle/grants into report routes. |
| `ReportTemplateController::update()` | Updates `ReportTemplate` in place and has report activation/source replacement behavior. Do not attach this mutable row, borrow its grants, or copy its lifecycle into notices. |
| `DocumentSurfaceInterface`, `DocumentBlueprintCompiler`, existing print renderer, DOCX filler/LibreOffice | Existing physical template/token/PDF seams. Actual recipient data still comes from authorized producers, not caller filters or report sample fallback. |
| `DocumentThumbnailService` | `read/store/purge(surface,intId,...)`, safe surface regex, checksum+transform fingerprint, private atomic bounded PNG writes/cache locks/stale-fingerprint cleanup. It already uses `PdfThumbnailRasterizer`; do not duplicate that renderer/cache. |
| `RenderReportTemplateThumbnailJob` | Loads `ReportTemplate` specifically and checks source before/after rendering. Reuse its pattern/dependencies, not this job with fake report rows/IDs. |
| `NoticeTemplateSurface` | Current default print blueprint has0 components and its required placeholder set is empty. Empty output is not a valid permit; mandatory permit/offer field catalogue is an implementation prerequisite, not guessed from email samples. |
| Current notification schema/renderer/resolver/scope/receipts | Retain safe rich `notice-email-1`, private assets, configured builtin freezing, real producer contexts, immutable delivery/idempotency/audit and scoped ownership. |
| Legacy Admin ResultSheetTemplates Index/Create/Edit/controller; HANDOFF§6/§16 | Preserve useful list/direct-edit and Word/PDF feel; reject the combined email-paper workbench and observed hardships. |

## Goals / Non-Goals

**Goals:** a compact notice list that enters direct message composition, independently reusable checks/drafts behind a single staff-facing Check action, separate familiar PDF authoring for the eligible families, explicit immutable attachment versions, real PDF previews/thumbnails, no blank-ready claims, private scoped historical preservation and verified production staff journeys before acceptance.

**Non-goals:** another generic studio/framework, paper geometry in email, report CRUD/role transfer, arbitrary notice variants/delete/deactivate, new channel/recipient/scoring authority, new dependencies, uncontrolled HTML/remote assets, automatic latest-version attachment, shared resets/replay or broad unchanged test/audit loops.

## Decisions

### Founder steering update: simplified staff flow

**Founder steering update (2026-10-07):** The proposed extra family-workspace intermediate click is superseded. Staff need a direct, boring path:

```text
Compact notice list (1 click on family row)
  -> Edit existing usable message
       |-- Existing email body & portal text populated (never empty)
       |-- Contextual formatting & collapsed advanced blocks
       |-- Optional document attachment behind an action (only 3 eligible families)
  -> ONE clear "Check preview" action (orchestrates server checks)
  -> Guarded "Review & publish"
```

1. **No mandatory intermediate family workspace:** Staff clicking an actionable notice row on the list enter the message editor directly. History, version comparisons, and raw digests are accessible as quiet secondary utilities, not a mandatory waystation.
2. **Keep existing usable message intact:** The editor starts with the current published content (or existing draft) fully populated in both Email and Portal projections. Opening a legacy message must never wipe the authored email into an empty blueprint.
3. **ONE visible Check action:** The editor presents a single clear **“Check preview”** primary validation button rather than three competing buttons (“Email Check”, “Portal Check”, “Attachment Check”). Clicking “Check preview” validates the draft and requests output readiness from the server. The backend preserves independent proof/digest authority (Email digest, Portal digest, Attachment/Document render digests remain independent server-side contracts), but the staff UI orchestrates them under one predictable action.
4. **Optional attachment behind an action:** For the three PDF-eligible families (`admissions/accepted`, `examination/session-published`, `results/released-online`), attachment controls sit behind an explicit “Attach official document” disclosure, not an intimidating permanent multi-stage paper studio. No-PDF families omit all attachment affordances entirely.
5. **Policy strictly separated:** Annual examination rules and session overrides are removed from the family catalog and placed in a dedicated, clearly labeled secondary section or tab.

#### Confirmed layout: Option A

Founder decision (2026-10-07): **Option A is selected; Option B is rejected.** Desktop uses the existing-message composer and live preview side by side. At 390px, the same composer and preview use simple Write/Preview switching with safe-area/keyboard-aware persistent actions. Do not implement the slide-over alternative.

```text
Desktop: compact notice list → direct existing message edit → compose | live Email/Portal preview → ONE Check → guarded Review & publish
Mobile 390px: direct edit → [Write | Preview] → same ONE Check → guarded Review & publish
```

The list opens the family’s existing usable message directly. Preserve the family hierarchy and quiet secondary history/version access; there is no mandatory family-workspace stop. The existing composer presents four freely revisitable sections—Audience & Subject, Message Content, Action, and Document & Publish—inside the selected Option A layout: sections in the left composer column and the live Email/Portal preview beside them on desktop, with those same sections inside mobile Write/Preview switching. Audience, producer trigger, and channels are server-owned information, never editable targeting or channel controls. Section changes are presentation state only: they neither mutate content, require an intermediate save, nor invalidate proofs. The new-message entry opens Audience & Subject; reopening an existing message preserves its populated state with Message Content immediately reachable; a document return opens Document & Publish with the exact returned candidate. Message content uses contextual formatting, typed allowed tokens, and visible owned-image upload/replace/alt controls. The Action section exposes only the optional canonical action; history remains a quiet secondary utility. Document controls appear only for the three eligible families. Examination-wide policy and session overrides stay in a separate, clearly labelled policy surface.

The notice-owned `PhysicalDocument` host embeds the existing standard `ResultSheetStudio` and shared canvas/interaction model for PDF authoring; it owns notice routing, source/render/version state, authorization and responsive host fit. `ResultSheetTemplateEditor` remains the ordinary result/report route wrapper, persistence, authorization and lifecycle boundary; it does not provide notice authority or notice persistence and is not repurposed as the notice host. Do not create a new template builder or change ordinary report/result defaults. If the shared studio itself needs modification beyond notice-host integration, record a blocker requiring separate scope.

### 11.2 Friendly composer and one visible Check action

The direct message editor starts populated from the current saved draft or published message; opening a legacy schema1 message must not project empty content when authored `email_body` exists. Show the current safe content and preserve it on conversion gaps for explicit review. “Check preview” is the single staff-facing orchestration action: it requests current Email and Portal proofs and, only when an eligible document is selected, attachment proof. Backend proof identities and currentness remain independent. A failure preserves content and reports a specific actionable error; it cannot certify stale output.

### 11.3 Independent document studio and PDF affordances

Only the three eligible families expose “Attach official document.” That action opens the exact document selection/standard studio path. Existing ordinary result/report consumers keep their default editor and print behavior. Word remains document-only. No extra template builder, paper controls in message composition, or report lifecycle/permission transfer.

### 11.10 Production implementation and acceptance

The isolated prototype is not production acceptance. Use the ordered execution cuts and acceptance contracts in `tasks.md` §12; all tasks remain unchecked until their corresponding runtime evidence is actually produced. Source/model contracts elsewhere in this design remain binding. The final confirmation must use isolated test-owned fixtures, serial real browser journeys, truthful PASS/FAIL/BLOCKED/NOT RUN reporting, and no shared reset or live send.

### 11.11 Deferred Resultsheet-generation radar

**Future radar only; not authorized by this change and not a notice-completion dependency.** A separate future effort may take user-reported resultsheet-generation bugs through real-example triage → shared `ResultSheetStudio`/builder extension-seam assessment → review of affected report-builder consumers. No implementation, generalized builder robustification, or readiness claim is included in this notice scope.

Before that separate work starts, capture actual failing examples, relevant legacy evidence and GF-19/20/21/22 contracts, result immutability and report permissions, all affected callers/defaults, renderer/version compatibility, and isolated synthetic fixtures; then obtain a distinct scope decision and owning OpenSpec. A shared-core defect discovered in the current notice-host cut is a blocker to record, not authority to expand this change. This future radar is not a prerequisite for notice acceptance or completion.

### 11.12 Owner and interface boundary

The notice host owns route, list entry, message/document state and current-notice fit. Its `PhysicalDocument` host embeds the standard `ResultSheetStudio` and common canvas only; the ordinary `ResultSheetTemplateEditor` remains on existing report/result routes with its persistence, authorization and lifecycle unchanged. Notice-only behavior enters through existing studio interfaces without a fork. No producer transaction may render PDFs/thumbnails, read source bytes or perform provider work; selected immutable assets are consumed postcommit under frozen pins.

| Staff task | Expected journey / outcome |
|---|---|
| Change reminder wording | Direct compose/live preview/save/reload/publish; no Word/PDF gate. |
| Change permit wording | Same journey; unchanged attachment PDF remains valid. |
| Change permit layout or replace Word | Enter document studio directly, preview/check, save ready version, explicitly use it in a message draft. No email overwrite or automatic publication. |
| Add/replace an email image | Visible image/upload/replace/alt controls and inline owned preview; no asset-UUID-only design placeholder. |
| Resume after interruption / native Back | Correct saved artifact draft and exact safe pending typing retained; real receipts, no stale cached DTO or false Saved. |
| Enter doc editor while message dirty | Save/reconcile first; on failure/unknown/conflict stay with safe message edits; controlled return restores message draft. |
| Save scorecard presentation | Separate document studio/typed print catalogue; actual scores remain canonical immutable released-result authority. |
| Inspect builtin / metadata-only Results | Read-only configured view or allowed metadata only; no hidden authoring/thumbnail/PDF authority. |

### 11.2 Friendly composer and one visible Check action

The compact notice row opens the existing message composer directly; there is no mandatory family-workspace intermediate click. Read-only history/version inspection remains a secondary, protected action. On open, show existing published or draft content in full, with saved state distinct from readiness.

The composer has one visible **Check preview** action. It orchestrates the current Email and Portal output checks (and the attachment check only if an eligible document is selected), while retaining separate backend proof digests and error details. Do not present Email, Portal, and Attachment checks as three peer primary buttons. Keep only current proof as ready; a failed or stale check never clears the user's draft or certifies earlier output.

The message body uses contextual formatting controls and typed allowed tokens; advanced formatting/token details remain collapsed until requested. Preserve safe image upload/replace/alt behavior, keyboard selection insertion, links, lists, simple tables, and rich body content without silent flattening. Keep the Portal caption distinct from email content, but do not make users inspect internal projection jargon.

The optional document attachment is disclosed only for the three eligible families. Selecting “Attach official document” reveals the exact ready version and its current check; it never auto-selects a latest version. No-PDF families and builtins have no attachment authoring affordance. Test-mail remains a secondary synthetic-only action; the primary sequence is edit → Check preview → guarded Review & publish, with publication future-only and no old-notice resend.

The confirmed Option A desktop layout and 390px mobile adaptation are specified above; Option B is rejected.

### 11.3 Independent document studio and PDF affordances

```text
+------------------------------------------------------------------+
| < Back to notice       Edit exam permit        Draft saved        |
|                                      [Save document version]     |
+------------------------------------------------------------------+
| Source: [Word document] [Visual designer]                         |
|                                                                  |
| Word:     Copy fields -> Upload -> Preview                        |
| Designer: Setup       -> Design -> Preview / Verify               |
|                                                                  |
| [Familiar document controls]      [Actual paper / PDF preview]    |
|                                                                  |
| Corrections: Empty document / Missing field / Source unavailable  |
+------------------------------------------------------------------+
```

Choose source before entering authoring, not in final verification to unlock a previously invisible editor. Reuse existing document bar/Exit/Back/Next/picker/canvas/history/Layers/Inspector only here. Keep ordinary result/report Word/ODT, paper geometry, save/preview/activation semantics unchanged; notice document uploads are bounded DOCX only under notice scope, never broader report grants/formats.

The initial designer state MAY be an empty, uninitialized document draft; a prebuilt or sample PDF is not required. Empty work cannot obtain a current PDF Check, ready version, or attachment receipt until it has meaningful printable content and the applicable required fields.

`Save document version` requires source validity and current actual PDF checks and creates an immutable ready definition; it sends nothing and does not change any message pointer/selected document. Its receipt returns the exact ready document identity/version to the composer, not a latest-version lookup. On return, show that identity as a pending candidate: `Document version 3 is ready. Message still uses version 2. [Attach this version] [Keep current attachment]`. `Attach this version` is a guarded message-draft change; `Keep current attachment` restores the previous exact pin. Reload revalidates the exact candidate identity. Neither option publishes or sends. No generic named alternatives or document activate/delete/deactivate lifecycle.

All three eligible families can use original Word or physical builder. Word fills/prints from its original verified source, not reconstructed email. Scorecard print tokens never enter the general composer; actual released values are not editable and cannot come from mutable grades/client fields.

### 11.4 Artifact model, revision guards and HTTP shape

The proposed new current authoring content schema is `notice-content-3`. Its bounded email blueprint continues to use `schema_version=notice-email-1`; that schema identifier is not the renderer identity. New content3 email output pins the proposed action-aware renderer identity `notice-message-email-2` consistently across Email preview, synthetic test mail, frozen delivery HTML/plaintext, and their receipts. The implementation reviewer MUST validate this renderer identity and complete persistence/digest/receipt/freeze/dispatch contract before code. Historical `notice-email-1` rendering and stored output remain unchanged.

| Owner | Current state / immutable artifact |
|---|---|
| Existing `CommunicationTemplate` family | Stable UUID institution/domain/slug/class and message published pointer; no GET provisioning. |
| Existing message draft/version models | New-schema subject≤255, caption≤500, action, bounded rich email/assets, optional `document_revision_id`; no active paper/builder/Word-email-import state in new DTO. One mutable message draft, guarded base/version/lock and payload-bound operation receipt. |
| Proposed `NoticeDocumentDraft` | Same-family independent source/blueprint/paper/catalog state and own draft/generation/lock/base revision; message edits do not share its mutable lock. |
| Proposed `NoticeDocumentVersion` | Ready immutable source kind `docx|builder`, source UUID/checksum OR canonical physical blueprint, paper settings, source/content/catalog/compiler/renderer digests and successful current PDF proof. Unique family/version; no mutable report-template reference. |
| Existing `CommunicationTemplateDocument` | Private original/image/report source asset, not confused with a document definition/version. Source asset IDs remain UUIDs. |

Use separate numeric document draft/version primary keys to fit existing thumbnail service integer IDs; family/source UUIDs remain unchanged. Never cast a UUID or borrow a `ReportTemplate` ID. Explicit FK/owned-binding validation ensures selected ready version belongs to the same family/institution and supported document type. Saving another document draft/version must not invalidate or conflict message writes merely through a combined family mutation generation; final message publication still freshly validates its selected immutable relationship and current capability/class.

Keep existing message draft/publish/preview/test-mail endpoints under F and add document-owned operations under `F/document`; no old mixed-purpose `F/import` current email alias. Existing completed historical import receipts/replay remain scoped read/reconciliation only. Canonical transports below are approved planning contracts, not implemented routes.

Each mutation freshly authorizes, locks its owning artifact in consistent order, checks actor/operation/canonical payload replay and base/generation/lock, validates source/relationship, and commits revision/receipt/audit atomically. Stale409 or invalid422 makes no write; unknown-outcome retry reuses the same operation identity rather than inventing another send/save. New source preparation may be bounded outside locks but association requires fresh guards and cleans only proven unreferenced candidates. Discard/publish prevents late autosave resurrection; deleting one artifact draft never discards the other.

Message guards `Gm={base_version,family_revision,lock_version}` retain existing field names but apply only to message mutations. Document guards `Gd={base_version,document_revision,lock_version}` use a separate family document generation and document draft lock. `lock_version=null` only when no artifact draft exists. Message operations increment message generation; document operations increment document generation, not both. Lock the scoped family then relevant draft/operation receipt consistently; selection/publication freshly check immutable document ownership/readiness. Every mutation also has a stable `idempotency_key`; canonical server request hash binds actor/institution/family/operation, intended state and supplied file SHA. Exact authorized replay precedes stale-generation rejection.

| Endpoint | Canonical request -> response |
|---|---|
| `GET F`, `GET F/edit`, `GET F/editor-state` | Classed workspace or message DTO with family metadata, message guards/draft/version, email/portal/attachment digests, owned asset metadata and server endpoints/return URL. GET provisions no artifacts. Metadata-only/builtin restrictions apply before content projection. |
| `POST F/drafts`, `PUT/DELETE F/drafts/{messageDraft}` | `{state,Gm,idempotency_key}` -> existing mutation envelope `{draft,family_revision,active_version,content_sha256,output_digests,operation_id,replayed}`; DELETE additionally `discarded,return_url` and cannot delete document draft. State is message-only plus nullable document_revision_id. |
| `POST F/images` | Multipart `{image,message_draft_id,Gm,idempotency_key}` -> owned `{asset:{id,sha256,mime,width,height,alt},operation_id,replayed}` after bounded PNG/JPEG checks; composer first flushes/create-saves its draft. Source receipt includes server file hash; insertion/replacement is a separate guarded message-content save, preserving prior visible content on upload failure. Unattached candidates remain scoped and only proven unreferenced candidates are pruned. |
| `POST F/preview` | `{view:email|portal,Gm,output_sha256}` -> `{view,output_sha256,preview_receipt,diagnostics,email:{email_renderer_version:notice-message-email-2,production_html,preview_html,text,assets,projection_sha256}|portal:{title,body,action}}` for the requested current output only. The email receipt/digest binds the pinned renderer identity; no print branch. |
| `POST F/attachment-check` | `{Gm,selected_document_version_id|null,binding_sha256}` -> scoped `{binding_sha256,binding_receipt,selected_document_version:{id,version,definition_sha256}|null}`; accepts only the exact ready immutable same-family version or, for an eligible family, an explicit permitted-none selection. Null is a current binding proof, not a PDF-render check. |
| `POST F/publish` | `{Gm,idempotency_key,content_sha256,preview_receipts:{email,portal},attachment_binding_receipt?}` -> immutable content3 message with `schema_version=notice-email-1`, pinned `email_renderer_version=notice-message-email-2`, and the exact selected ready document pin or permitted none. Eligible families require a current binding receipt for either selection; noneligible email families have no attachment binding or PDF gate. |
| `POST F/test-mail` | `{Gm,idempotency_key,email_sha256,preview_receipt,attachment_binding_receipt?}` -> isolated `{test_send_id,status,recipient_masked,email_renderer_version:notice-message-email-2,operation_id,replayed}` only after actual synchronous configured send. The same pinned renderer governs action-aware HTML and plaintext, and the test receipt binds its identity. Server selects the verified staff address and safe synthetic values; no arbitrary destination/live applicant data. Ambiguous/in-flight outcome is reconciled, never automatically resent. |
| `GET F/document/edit`, `GET F/document/editor-state` | Eligible full-source document DTO with `Gd`, document draft/ready versions, physical source/catalog/blueprint settings, current render digest/proof, derived thumbnail state and safe return URL. No message content editing/GET provisioning. |
| `POST/PUT/DELETE F/document/drafts[/{documentDraft}]` | `{state,ui_state?,Gd,idempotency_key}` -> `{document_draft,document_revision,latest_ready_version,render_sha256,operation_id,replayed}`; document-only state/optional saved phase; incomplete drafts allowed. DELETE affects only this document draft. |
| `POST F/document/upload` | Multipart `{document,document_draft_id,Gd,idempotency_key}` -> same document envelope plus server-derived `{source:{asset_id,sha256,filename,mime},diagnostics}`. Safe original Word only; no email import candidate/report/purpose switch. |
| `POST F/document/preview` | `{Gd,render_sha256}` -> current source/catalog validation plus `{render_sha256,pdf:{pdf_base64,sha256},preview_receipt,diagnostics}`. Empty/unsafe/required-missing source cannot return a successful current receipt. |
| `POST F/document/versions` | `{Gd,idempotency_key,render_sha256,preview_receipt}` -> ready immutable `{document_version:{id,version,definition_sha256},document_revision,document_draft:null,operation_id,replayed,return_url}`. Message selection/pointer unchanged. |
| `GET F/document/versions/{version}/pdf`, `.../thumbnail` | Fresh full-source scoped actual synthetic PDF or bounded private first-page PNG for exact immutable definition/render identity; no caller paths/report IDs/latest substitution. A scoped draft thumbnail read uses its draft/render identity. Warm/retry is an explicit bounded document operation; placeholder is not current-PDF proof. |

`content_sha256` is the message publication digest; `output_digests={email_sha256,portal_sha256,binding_sha256}` and document `render_sha256` are server-computed current proof identities. A proof binds owning artifact/institution/family/output/renderer/context/digest, not an unrelated changing artifact lock or whole-message fingerprint; final mutation guards remain fresh. Thus caption-only save can reuse unchanged email proof while its portal proof changes. Pure navigation/stage/width switches do not mutate content or readiness. An explicitly guarded save may persist document UI phase and increment its own metadata lock without invalidating unchanged render proof.

Validation422 has associated `errors/diagnostics`; stale409 has safe current artifact guard metadata and no write/audit success. Unknown operation outcomes retain local state and same key for replay/reconcile. Converter unavailable503, denied403/hidden404, session/CSRF401/419 never claim successful save/current preview. Source/file/hash/private-path authority is always server-owned.

### 11.5 Current checks without cross-output busywork

| Change | Stale proof |
|---|---|
| Email text/style/owned image | Email only |
| Subject/shared portal title or shared action | Email + Portal |
| Portal caption | Portal only |
| Select another exact ready document version or explicit none | Attachment-binding proof only; it does not invalidate Email/Portal renders. Eligible none is a permitted selection, not a PDF render. |
| Document source/blueprint/paper/catalog/render context | That document PDF/thumbnail, not message renders |
| View/width choice | No content mutation; layout view only |

Email digest binds email content+subject/action+owned asset checksums+schema/renderer+synthetic context version. Portal digest binds subject/caption/action+portal context. Document render digest binds canonical document definition/source/paper/catalog/compiler/renderer+synthetic document context version. Attachment selection digest binds selected ready immutable document identity/content/type/institution/family. Relevant current server receipts are required at final publication, not client booleans or a blanket whole-message fingerprint for every output.

Autosave/live preview is serialized/coalesced; requests follow the latest acknowledged saved artifact. Late responses cannot replace later text, advance revisions or certify current proof. Keep last good preview labelled Updating when appropriate; hide or label stale output, never show Current on an earlier digest. Source checksum/render/catalog/context/authority changes invalidate their relevant proof even when visible text happens to match. Guard publication under fresh authority regardless of reused unaffected checks.

### 11.6 PDF preview and existing thumbnail service

Reuse the existing original-DOCX filler/LibreOffice and physical blueprint/print renderer to generate real synthetic-context PDF. PDF preview displays those verified bytes with checksum/current source proof. It is not an email screenshot and is not generated in a producing domain transaction.

Feed real PDF bytes to existing `DocumentThumbnailService`/`PdfThumbnailRasterizer`; do not introduce another rasterizer/cache pipeline. Use validated fixed namespaces `notice-document-drafts` and `notice-documents`, scoped numeric artifact IDs and a supplied render digest including source definition/paper/catalog/compiler/renderer/synthetic context version. Existing service fingerprint adds its raster transform version. A notice-specific warm adapter/job checks the immutable version or expected draft digest before and after generation; the report-specific job does not load notice data via fake `ReportTemplate` rows.

Fresh full-source authorization precedes PNG/PDF bytes; client cache URL/ID/digest is not authority. Cache/lock identity cannot collide with another institution/family/report or purge its source/history. PNGs remain derived private caches with existing signature/dimension/byte checks and atomic temporary-file cleanup; no email projections/live applicant context become durable cache contents. Cache purge affects derivatives only, not original Word/assets/versions/deliveries.

Thumbnail states are Loading, ready image, or honest Unavailable placeholder with actual Preview PDF path/retry. A thumbnail failure may leave a valid checked PDF/document usable; blank/invalid PDF cannot become ready because thumbnail generation succeeded. Metadata-only and builtin routes get no protected document thumbnail access. No source/path/hash text substitutes for the promised image affordance.

### 11.7 Source safety and blank-output stop gate

Empty draft work may be saved, but a source with0 printable components, whitespace-only/nonmeaningful content or missing/unknown required typed fields cannot receive successful PDF proof, create a ready document version or become an attached publication. Validate source meaning/type fields and actual bounded output; a nonempty PDF file/header, byte-size threshold, empty text extraction or valid PNG alone is not sufficient. Image-bearing legitimate documents need source/catalog-aware checks, not a pdftotext-only rule.

**Approved source disposition:** permits and offers require the canonical `application_no` document field. The scorecard retains its existing canonical `applicant_reference` requirement and aliases. Other allowlisted fields remain optional/recommended; `preferred_program` remains an applicant preference, not an admitted/enrolled-program promise. The isolated prototype was not reviewed by the founder and is not an implementation gate. Proceed with production safety work and verify the actual interface before acceptance.
Document DOCX bounds remain10MiB compressed,200 members,100MiB expanded,20 local PNG/JPEG images,2MiB/20MP each; reject traversal/duplicate/absolute members, bombs/encryption, malformed core parts, macros/executables/OLE, DTD/entities/XXE and external-fetch relationships before extraction. No external fetch, unapproved dependency or physical-fidelity-to-email claim. New image uploads/paste obey the same safe raster ownership/MIME/signature/dimension/count/link bounds.

Email stays typed canonical JSON≤256KiB,≤200 blocks,≤20,000 authored characters,depth≤4; allow supported runs/headings/list/simple table/image/divider/spacer and bounded CSS/token/link semantics only. Preserve exact server-owned HTTPS/local-origin exception: HTTP only local/testing for parsed scheme/host/effective port matching verified configured local app.url; no browser-supplied trust, user-info/protocol-relative/unsafe scheme, destination fetch or URL rewrite.

### 11.8 Scope and immutable delivery

Preserve the original18-slot canonical matrix as the comparison baseline, not an exclusion whitelist. The separately approved `admissions/document-correction-requested` producer is additive and makes the intended inventory19 mappings: Admissions6, Examination7, Results6. Classification is7 configured builtins,9 email-capable/no-PDF families, and3 email-capable/optional-PDF families:

| Domain | Builtin configured read-only | Email / PDF forbidden | Email / PDF eligible |
|---|---|---|---|
| Admissions | submitted,new-submission | dismissed,correction-requested,document-correction-requested | accepted |
| Examination | slot-reserved,proctor-duty-assigned,session-completed | reminder,session-cancelled,session-unpublished | session-published |
| Results | consultation-reserved,consultation-online-invited | released-f2f,unreleased,consultation-published | released-online |

Existing `notification-messages.php` stays developer-owned builtin purpose/title/body/variants, using actual producer facts; future copy freezes once. Old copy/read-state/dedupe, scheduled/immediate branches and protected earlier data remain unchanged; no new authored/mail/PDF pins for builtin. Do not repeat initial copy cutover or add channel switches.

Every message/document/draft/history/source/PNG/PDF/report/test/mutation requires GF-21 plus institution/family/office: Admissions registrar.setup.manage+Registrar; Exam guidance.exam.schedule+Guidance; Results full source results.release+Guidance. Results domain/family metadata assessment.catalog OR results.release only, without private content/assets/thumbnails/context or protected endpoints. Reports/roles/UI flags do not grant notice authority.

New split authoring freezes explicit `notice-delivery-3`: message identity/version/content3+email schema/renderer/content/assets; optional selected immutable document version and source/paper/catalog/compiler/render pins; actual recipient/event resource/context; independently safe portal. System-only retains compatible short-copy branch, not an empty new authored message. Historical schemas1/2/readers/rendered bytes stay unchanged. No worker consults latest report/doc/message/config/recipient values to repair an existing snapshot.

Producer transactions select the current scoped message, resolve its explicit ready document reference, actual per-recipient facts and canonical release binding if applicable; freeze atomically with existing durable occurrence/channel/recipient dedupe and mandatory audit. No rendering, thumbnailing, source-byte/provider I/O there. Missing email facts persist redacted email-only failure, never sample/blank fallback or required-inbox suppression; serialization/receipt/audit integrity still fails the domain transaction. After commit render exact retained branches, verify owned source/CID/output SHA and clean unique temps in finally. Selected-PDF failure cannot silently send attachment-free success. Existing generation/validity/recovery rules stay authoritative.

Synthetic test uses the same safe renderer and selected eligible synthetic PDF only when requested/valid, restricted to the authenticated verified staff address with isolated receipt/audit and truthful transport outcome. No real applicant/scoring data, arbitrary recipient, occurrence, pointer change or duplicate unknown-outcome send.

### 11.9 Migration, old work and clean cutover

Legacy rich content, channel-specific actions and titles require explicit mapping review. Map only structures whose meaning is preserved; headings, nested formatting, lists, tables, links, mixed paragraph text, a differing `in_app_title`, and an existing action MUST NOT be flattened, dropped, merged into another channel, or silently removed when unsupported. Preserve the original safe content, source and history and block saving/publishing an incomplete converted projection until explicit human review resolves the mapping. There is no `strip_tags` fallback, blank replacement, or fabricated “Dear candidate,” content. A failed mapping never clears existing work or changes old publication IDs, hashes, renderer output, deliveries, read state or assets.

Do not resend/republish to migrate. Published reminder/permitv2, eight recorded delivered rows and original scorecard draft remain protected acceptance invariants. A failed mapping leaves the original safe data/history available and blocks enabling that current authoring projection; it does not mark migration valid or clear work. Retain historical rendering/import receipt readers where required, not dual current editors or aliases.

After all callers and flows migrate, remove combined noticeAdapter/noticeEmailFlow/Word-email current authoring/workbench helpers from physical studio paths; preserve default report/result consumers and required historical schema/import/source support. No shared reset/reseed, hot override, branch checkout, services/container cleanup or unrelated source edits.

### 11.10 Production implementation and acceptance

The isolated prototype is retained as design evidence but was not reviewed by the founder and is not an implementation gate or production acceptance. The approved workflow and source-field disposition authorize production implementation. Follow the existing task graph: test-first behavior, end-to-end integration, Standards+Spec review, then actual production UI and staff-task verification. No second planning workspace/spec/ADR hierarchy.


| Cut | End-to-end gate |
|---|---|
| Source catalogue | Permit/offer `application_no` disposition and source/scope trace are recorded in HANDOFF§18 and task11.1. |
| Blank-PDF safety | Actual HTTP rejects empty/required-missing source with no ready version/publication/audit; never merely change button wording. |
| Reminder composer | Direct message-only edit/image/token/live preview/save/reload/test/publish with current receipts, native Back and phone/keyboard/error states. |
| Permit document | Independent Word/builder doc draft->actual validPDF->real thumbnail->ready version->explicit message pin; old pin unchanged by doc edits/new version, email/PDF proofs independent. |
| Legacy/offer/scorecard | Preserved versions/hashes/drafts/assets and scoped typed result authority; source replacement never edits email or current result values. |
| All classes / final cutover | All19 current mappings, class/capability links, metadata/builtin denials, default report/result regression, late responses/conflicts/foreign thumbs and complete obsolete-current-path removal. |

Each cut carries domain semantics and actual UI proof, not permanent scaffolds or a backend-only delivery claim. Use focused consumer tests for plausible bugs, no source-string/wiring assertions, broad unchanged reruns or shared delivery recreation. Run joined production build/scopedPHP formatter once; real staff walkthrough on desktop/mobile and default sheet-builder consumers is mandatory. Existing unexercised full-suite/client/provider-chaos/live released-scorecard matrices remain explicit, not fabricated acceptance.

### 11.11 Execution contract and acceptance

The active recovery/tracer execution contract is tasks.md §12 (tasks11.13–11.16) and the user-confirmed HANDOFF §24. This design section records the source-backed defects and invariants; it does not create a second execution matrix. Execute only in the one-owner isolated browser/HTTP/DB/storage/queue-sink fixture, through actual transport and real UI. Keep the pre-repair baselines, historical preservation, independent proofs and truthful failure statuses required by the tasks.

Acceptance ordering is strict: actual-transport failing regressions first; targeted projection/422/attachment-proof repairs and focused Pest edge tests second; confirmed compact direct-list Option A / one-Check flow and notice-host mobile fit third; serial cancellation and permit tracers plus bounded mobile/tablet/default-consumer smoke last. Build once before harness-server startup; rerun only changed failed scopes. No shared reset, live provider/model/data, real occurrence/send, broad matrix, repeated passing checks, or claim of global green.
The known HTTP 422 on the read-only attachment-check path (“The idempotency key field is required”) remains an implementation defect, not an accepted outcome or completion evidence. Source presence or an expected-422 diagnostic only establishes a reproduced path; acceptance requires the corrected read-only request contract, a current attachment receipt, and successful guarded publication. The schema-1 saved-body projection defect also remains pending until its real-transport regression is corrected and passes.

### 11.12 Execution ownership boundary

Notice-owned list/editor/host integration owns routing and notice state. Notice `PhysicalDocument` embeds the standard `ResultSheetStudio` / common canvas for physical authoring; the ordinary `ResultSheetTemplateEditor` wrapper, report/result route lifecycle, persistence and authorization remain unchanged. The NoticeDocument host owns Gd, source, render, immutable version and attachment selection; message host owns Gm, content and publication. A shared-core change beyond notice-host integration is a blocker requiring separate scope. Producer transaction and postcommit boundaries remain as specified in §11.8.

### 11.13 Drastic Simplification, Instant Keystroke Preview & Office Scoping

These seven founder decisions refine the staff-facing notification hub and template Studio. They govern presentation and office visibility without changing notification ownership, delivery, capability, or document-lifecycle authority:

1. **Remove version jargon and raw timestamps from staff screens.** Do not show `v1`, `Published v1`, `Draft v2`, or raw database timestamps in user-facing screens. Staff-facing status should communicate the useful state without exposing implementation version labels or database fields.
2. **Interpolate the live preview on every keystroke.** The preview immediately reflects text changes using the sample candidate context `Maria Santos` and `Oct 25, 2026`. Do not freeze the preview behind a Check action or require manual “Check preview” merely to see updated text; Check remains a separate readiness/proof operation where applicable.
3. **Make breadcrumbs the primary navigation authority.** Use functional breadcrumbs in the form `Setup > Examination Notices > Template Name`. Remove redundant header sub-navigation pills; breadcrumbs provide the navigation path.
4. **Use a modular, single-row list toolbar.** Follow the `/staff/logs` pattern: dynamic search, `All`, `Active`, `Draft`, and `System` filter pills, plus a view toggle, composed as one toolbar row.
5. **Enforce strict office scoping.** `guidance` sees only Examination and Results; `registrar` sees only Admissions; `admin` sees all three and has oversight authority. Apply scope to visible desks and their accessible data/actions, not only disabled-state presentation.
6. **Frame system templates as rendered communication.** In `Studio.svelte`, show a real email preview with a `System Template` badge instead of exposing the raw database property inspector.
7. **Use toast notifications for transient outcomes.** Adopt toast notifications for transient operation results; persistent errors and current workflow state must remain accessible in the relevant page/context.

This refinement changes no underlying family/office capability grants, producer/channel rules, or immutable-version guarantees. The `/setup/notifications` hub filters inaccessible desks entirely: Guidance staff must not see even a disabled Admissions Desk. Server authorization remains authoritative regardless of UI filtering.
### 11.14 Binding architecture invariants

- **Ownership and references:** Message mutations guard only message generation/base/lock (`Gm`); document mutations guard only document generation/base/lock (`Gd`). Each artifact owns its own draft, operation receipt, audit and immutable versions. Cross-artifact attachment references use canonical same-institution/family foreign-key ownership and are freshly checked; never cast source UUIDs to numeric cache IDs or borrow report IDs.
- **Proof versus mutation:** Email/Portal/PDF/attachment proof checks are read-only and do not require mutation idempotency receipts. Every state mutation and publish still requires fresh CapabilityAuthorizer scope, canonical payload-bound idempotency, artifact guards and atomic audit. Scope is re-evaluated before reads, replay, bytes, selection and publication.
- **Check and late output:** One UI Check orchestration has an interaction epoch plus independent output digests. Every async result must match the latest requested epoch and its own current server digest before displaying Current or enabling an action. Older response completion cannot replace newer draft/preview state or certify output.
- **Legacy and delivery integrity:** Legacy projections are bounded and lossless; where losslessness cannot be established, preserve the original and require explicit human review. Versions and frozen deliveries are immutable. Producers resolve only resource-derived institution and recipient context, freeze exact explicit ready pins, and never consult “latest” on retry.
- **Transaction and assets:** No render, thumbnail, source-byte I/O or provider operation occurs in a producer transaction. Final rendered attachments/assets are created postcommit in unique private attempt-owned paths, verified against the frozen source and checksum, and removed in `finally`; never write final output beside or over an owned source asset. Rendering/provider failure remains channel-local without altering authoritative workflow state.
- **Shared UI boundary:** Notice host owns its route/state and host fit; shared `ResultSheetStudio`/canvas remains the standard physical builder and default report/result consumer. No fork; shared-core changes beyond notice-host integration block pending separate scope.


### 11.15 Reviewer-selected integration contract

This is the single current integration contract for the existing notice composer and its document bridge; it refines the direct-list Option A decision above without creating a new builder, another authoring system, new prototype, or founder-QA gate.

**Lab-aligned presentation.** Within Option A, the four left-column composer sections are Audience & Subject, Message Content, Action, and Document & Publish; the right column remains the live Email/Portal preview. At 390px, mobile keeps the same sections inside Write/Preview switching rather than introducing a competing navigation model or slide-over. Sections are freely revisitable presentation state. New authoring starts in Audience & Subject; existing content stays populated with the body immediately reachable; a document return enters Document & Publish with the exact candidate from the ready-version receipt. Audience, producer trigger and channels are server-owned, read-only context. The Lab is layout evidence only: its Examination Desk count of8, Results Desk count of5, sample routes/tokens/recipients/document values/copy, “Edit Message” labels and PDF Attached filter do not change canonical capability or class data.

**Check and proof currency.** The UI exposes one Check preview action. It requests Email and Portal proofs and, for an eligible family, an attachment-binding proof for the exact selected ready immutable document version or the explicit permitted-none selection. A none binding is a current selection proof, not a physical PDF check; no-PDF and builtin families expose no attachment controls or binding check. Backend proof digests remain independent: subject/action affect Email and Portal; body/image affects Email; caption affects Portal; document source affects document PDF/thumbnail; selected version or none affects only attachment binding. Reuse an unaffected current proof by its own digest. The client maintains a monotonically advancing Check interaction epoch; a response is displayable/current or action-enabling only if both its epoch is the latest requested epoch and its server receipt/digest matches the current output. Older completions cannot replace newer state.

**Exact candidate and attachment selection.** Saving a document returns an immutable ready-version receipt with its exact document identity/version and a safe direct return to the composer. Return carries that identity, not a “latest” query; reload revalidates the same authorized same-family ready candidate. Candidate browsing is local pending selection only. `Attach this version` explicitly commits a guarded message-draft selection; `Keep current attachment` clears the candidate and restores the prior exact pin. Neither action publishes. A genuinely new message defaults to no PDF. Reopening an existing draft/publication-derived message preserves its existing explicit pin, including none; it never adopts the newest ready document. Changing between a version and none invalidates only the binding proof. Eligible publication requires a current binding receipt for either exact version or permitted none, but none never requires PDF render proof.

**Canonical action and renderer pin.** New messages model an optional shared action with an explicit enabled/disabled toggle and a bounded editable label. The destination is derived from the server-owned canonical family mapping; clients cannot supply or edit a route/URL, and disabled is not encoded by an empty label with a live destination. The destination/action label is frozen under the message and delivery identities so later family configuration cannot rewrite historical output. The email blueprint remains schema `notice-email-1`; new content3 action-aware rendering uses proposed renderer identity `notice-message-email-2` across composer preview, verified-staff synthetic test mail, frozen delivery HTML and plaintext, and all corresponding digests/receipts. The implementation reviewer must validate this identity and the persistence-to-dispatch pin before code. Existing `notice-email-1` output, old versions, rendered bytes and deliveries remain semantically and byte-for-byte unchanged. Unsupported historical action, rich-content or channel-title mappings preserve the original safe record and require explicit review; no silent route removal, channel-title merge, flattening, strip-tags fallback or invented replacement content is allowed.
If the canonical family mapping has no approved action destination, the Action control remains unavailable/disabled; no destination or route is invented.

**Conflicts, navigation, discard and final confirmation.** Message conflict and unknown-outcome states count as unsaved work for internal and native Back/Forward navigation. Reconciliation offers an explicit load-current-guards/preserve-local path that does not overwrite typing or silently resubmit, and a separate confirmed reload-server path that replaces local work only after confirmation; no invisible last-writer-wins. Before a document handoff, navigation waits until the latest acknowledged local message state is saved/reconciled—an older successful save cannot authorize leaving while newer typing exists. Message-draft discard and document-draft discard are separately confirmed and affect only their named artifact; neither deletes the other draft, immutable versions, or retained source assets, and late autosaves cannot resurrect a discarded draft. Unknown mutations are reconciled with the same identity before another mutation.

Review & publish opens an accessible final confirmation only after all applicable current proofs. Opening it sends no publish request. The dialog summarizes server-owned family/audience/channels, exact document version or permitted none, current proof state, and that publication is future-only with no resend; it offers Cancel and explicit `Publish message`. Use the existing accessible dialog primitive, with title/description, contained and restored keyboard focus, Escape/Cancel safety, and inert background. Any intervening content, selection, proof or guard change invalidates the confirmation. Double-click/unknown outcomes use one payload-bound publication identity and reconcile its authoritative receipt rather than creating a duplicate.

**Inventory and scope fence.** The original18-slot matrix is the preserved baseline, not an exclusion whitelist. With the separately approved real `admissions/document-correction-requested` producer, intended canonical inventory is19 mappings (Admissions6, Examination7, Results6):7 configured builtin,9 email-capable/no-PDF,3 email/optional-PDF. The actual registry count is canonical; persisted desk-row counts are separate and do not prove coverage. The Lab's visual counts are presentation evidence only. Domain/family GETs remain non-provisioning. The new admission slot is authorable but PDF-ineligible; no other slot is added or made PDF-eligible. Existing document formats, capabilities/scopes, independent `Gm`/`Gd` mutation guards, shared `ResultSheetStudio`, blank-output gates and canonical released-result scorecard authority remain unchanged. Report/result generation and recovery, report routes/grants, activation/source lifecycle, provider/cycle/office filters and CSV/Word behavior remain owned outside this notice bridge. Parent/GateRunner retains the ordered sequence document recovery → ordinary result generation → passing_report/course_quota_qualifiers operational expo…

These are proposed planning contracts, not evidence that the source implementation has been checked or accepted. Existing document formats, capabilities, scorecard authority and producer/recovery ownership are retained; implementation remains subject to its active tasks and HANDOFF evidence.

### 11.16 Additive admission document-correction notice

The original 18-slot matrix is the preserved inventory baseline, not an exclusion whitelist. The separately approved admission document-correction request adds a real nineteenth authorable notice source: `admissions/document-correction-requested`, emitted by `RequestAdmissionDocumentCorrection` as `admission.document_correction_requested.v1` / `admission.document_correction_requested`. It is email-capable and PDF-ineligible. The resulting intended inventory is 19 canonical message mappings: Admissions 6, Examination 7, Results 6; classification remains 7 configured builtins, 9 email-capable/no-PDF families, and 3 email-capable/optional-PDF families. Do not add or repurpose a PDF slot, make the admission request a result/report source, or use this additive mapping to claim producer or feature coverage.

The producer derives its request snapshot and applicant context from the committed document-correction request; it is not an application-field correction and does not alter admission acceptance. Source paths were verified read-only: `system/app/Admission/Actions/RequestAdmissionDocumentCorrection.php`, `system/app/Notifications/Templates/CommunicationTemplateRegistry.php`, `system/app/Notifications/Templates/NotificationTemplateResolver.php`, `system/app/Notifications/Templates/AdmissionExaminationNoticeContext.php`, `system/app/Notifications/NotificationProjection.php`, and `system/app/Notifications/NotificationBusinessValidity.php`. The producer and applicant projection are owned by the separately approved bounded document-correction cut in `admission-clearance-boundary-and-workflow-cohesion/design.md` §§3.6–3.7 and `tasks.md` tasks 9.2/9.6; this notice bridge records the inventory relationship only and does not claim those tasks as coverage evidence.

The code registry is the canonical slot inventory. Persisted desk-row counts are a separate storage observation and must not be substituted for registry count or treated as feature coverage. Domain/family GETs remain non-provisioning; adding this mapping does not authorize row creation on read.

## Risks / Trade-offs

- **Two independent artifact lifecycles:** explicit document version adoption adds a choice. Mitigation: clear current/available versions, single final Publish message, save-and-return and no automatic latest pin.
- **Mutable report lifecycle:** sharing report CRUD would break frozen notices. Mitigation: reuse editor/compiler/rasterizer only and keep notice-owned immutable definitions/grants.
- **Lossy old content migration:** legacy HTML/import/source/review can contain unsupported work. Mitigation: lossless mappings or explicit pending review, no truncation/waiver/reset and old history retained.
- **Derived cache/privacy drift:** checksum-only thumbnail identity or borrowed numeric IDs can show wrong content. Mitigation: scoped namespace/artifact/render digest, fresh auth and stale-job rejection; derivative-only purge.
- **Blank versus legitimate image-based output:** PDF bytes/text count alone cannot prove a useful document. Mitigation: approved type catalogue/source semantics, actual current PDF and no validity from thumbnails.
- **Premature frontend acceptance:** tests/builds did not reveal the rejected usability problems. Mitigation: verify actual integrated production tasks with focused technical checks before acceptance; prototype evidence alone does not count.

## Implementation and Acceptance Sequence

Tasks§11 are the only active replacement execution frontier. Sections1–10/checkmarks in older tasks and HANDOFF§§6–16 remain historical evidence/omissions, not commands to rebuild the rejected same-editor workflow. The source catalogue/scope trace and approved workflow direction are recorded; implement blank-source safety, complete message-only and document-linked cuts, preserve/map old work, clean-cut all current callers and verify scoped integration. Production behavior and UI acceptance remain unproven until task11.11.
