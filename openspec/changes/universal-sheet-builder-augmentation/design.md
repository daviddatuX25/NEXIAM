# Design: Guided office-document authoring

## 1. Context and authority

Founder planning revision, 2026-10-24. Proposal and this design replace the old crowded Setup layout. **Branding repeats; body is inserted once** supersedes earlier first-page/specific-page suggestions. No code or runtime acceptance is recorded by this revision.

Preserve the existing three authorized outcomes (`student`, `session`, `cycle_program`), office/program/institution boundaries, immutable source storage, optimistic locks, independent custom-document activation and `office_document` print lifecycle. A document per applicant can have multiple pages; “individual” never means forcibly one page.

GF-21 CapabilityAuthorizer remains authority; catalog visibility is not authorization. Current domain policy wins over stale proctor-duty, stanine and enrollment-sheet vocabulary in historical planning. Do not resurrect retired duties or introduce scores through a presentation change.

### Goals

Make fields understandable, insertion explicit, components genuinely usable, stationery predictable across pages, Word creation unblocked, and preview failures truthful.

### Non-goals

No OMR/result lifecycle rewrite, arbitrary component plugins, automatic Word-to-builder conversion, new dependencies, blanket hub redesign, first/specific-page stationery, mandatory ODT or public publication.

## 2. Evidence and trace

Observed source facts are not browser acceptance:

| Evidence | Disposition / consequence |
|---|---|
| Legacy `resources/js/Pages/Admin/ResultSheetTemplates/{Index,Create,Edit}.svelte`, legacy `app/Http/Controllers/Admin/ResultSheetTemplateController.php`, and `app/Services/ResultSheetTemplateService.php` | PRESERVE list-first Create/Edit, described copyable placeholders, source upload/analyze and preview recovery. REWRITE authorization, concurrency and state ownership. New guided interior/branding is an explicit founder-directed departure, not claimed legacy parity. |
| `system/resources/js/Components/ResultSheet/ResultSheetTemplateEditor.svelte`: `goToStage`, `setTemplateMode`, Word-copy branch and HTML-only name branch | Word-copy lacks an editable name although navigation requires one; the nested Word-name input cannot render inside the outer HTML-only branch. Repair state ownership, not validation bypass. |
| `MasterDataFieldCatalog`, `DocumentFieldPolicy`, `ValidateDocumentExecutionContract`, and `ReportTemplateController` | Descriptions/kinds exist but metadata is fragmented. Empty `selected_leaves` currently falls back to all policy-allowed fields. Program-code provenance can depend on recorded clearance versus preferences. Establish explicit selection semantics before changing the UI. |
| `CustomDocumentSurface::componentCatalog`, `ComponentRendererRegistry`, document schema/compiler | Renderer support is not equivalent to authorable, persistable, validated support. Image types exist in rendering but are absent from the inspected custom-document catalog. |
| `ReportTemplateController` upload/analysis/preview and shared `DocxTemplateFiller::fillOdt` | Report endpoints accept DOCX despite Word/ODT UI copy. ODT filler only scalar-replaces `content.xml`, without DOCX repeating rows/assets parity or XML escaping there. No ODT parity claim. |
| `ReportTemplateController::preview` | Unavailable LibreOffice currently permits a text-only PDF fallback. It cannot establish layout fidelity and must not satisfy Check output. |
| Owning HANDOFF §§9,12 | §12 supersedes older §9 geometry: portrait baseline, 900-twip table indent, 8,300-twip table width; preserve untouched branded package parts. These are historical accepted constraints, not current proof that the founder-reported distortion is fixed. |

Requirement anchors: GF-19/20/21/22; existing document preservation crosswalk in `docs/legacy-reference/02-feature-replication-catalog.md`; FR-030/031 and E2-S14 for preserving result document/print consumers, not permission to change them. E2-S15 release remains outside scope. New office-authoring stories B1–B9 below derive from this founder request; R0 maps precise applicable office-report FR/BR and existing spec names rather than inventing IDs.

## 3. Stories

- **B1:** As an authorized template author, I can name and revisit a document in either format without losing work or encountering a hidden required input.
- **B2:** I can understand a field's meaning, actual source, illustrative value and shape before choosing it.
- **B3:** I can explicitly insert selected information and see which selections remain unused.
- **B4:** I can build a custom arrangement from supported text, information, table, image, signature and divider components, with only relevant controls.
- **B5:** I can mark supported elements as branding and place them in a repeating header/footer/left/right sidebar without obscuring body content.
- **B6:** I can insert non-branding content once, reorder it and let long content continue naturally.
- **B7:** I can upload a supported Word source, resolve missing fields and inspect the actual generated PDF without being misled by degraded conversion.
- **B8:** I can save/reopen a draft, resolve conflicts and explicitly control availability without overwriting the current active template or printing/releasing anything.
- **B9:** As an authorized template author, I can set a safe single-applicant ICAT PDF filename pattern and have Registrar and applicant downloads use the same server-generated name.

## 4. Screens and navigation

Use existing document hub and Create/Edit routes; step state lives in the existing draft, not five competing template records or a new role portal. Preserve breadcrumbs, Exit, committed/draft indicator and existing save protections. One primary action per step. Advanced geometry belongs with Build, mount slots with Save & availability; do not repeat them across panels.

| Step | Surface / forward condition |
|---|---|
| Basics | Editable document name, Design in NEXIAM versus Upload a Word document, and permitted outcome with an example. Name validation is inline and focuses the visible input. |
| Information | Search/preset/manual selection of permitted information. Show meaning, verified provenance, illustrative example, scalar/table kind and table columns. Allow an intentionally static custom document; fixed-surface mandatory fields remain mandatory for usable output. |
| Build | Contextual Add content or Word copy → upload/analyze substeps. Builder exposes canvas and only the selected component's controls. Selected unused fields stay visible without forcing insertion. |
| Check output | Actual current PDF, page navigation/count and actionable issues. Synthetic context visibly labelled. No green success from HTML thumbnail, extracted text or stale conversion. |
| Save & availability | Summary, validation, explicit save and existing placement/activation actions. Save does not activate. Preserve independent custom activation versus exclusive system-surface defaults. |

Back never requires valid future fields and preserves all entered work. Forward cannot skip an invalid required preceding step. Existing edit can revisit earlier completed steps; source/data/outcome/geometry changes invalidate downstream proof. Do not trap the author behind a name field on another inaccessible screen.

HTML↔Word preserves name, group and compatible selections. Changing a chosen file clears its analysis/preview only after explicit confirmation when work would be lost. File bytes are not restored by claiming a draft saved them: retain existing reselection notice unless actual durable upload is implemented. Existing autosave paused/committed-view protections apply to every step, including exit. Conflict retains local work, offers authoritative reload/discard and never silently overwrites.

Desktop and 390px mobile: ordinary page scrolling, single visible main task, reachable Back/Next/Save, no horizontal control overflow or nested full-height side panels. Keyboard access, visible labels, error summaries/focus and modal focus restoration are mandatory; no hover-only meaning.

## 5. Information and insertion contract

Use one server-projected catalog model filtered by existing actor/surface/outcome policy: stable key, human label, verified description/source, illustrative example, kind and actual supported row columns/format choices. Missing source semantics is an R0 investigation gate for that field, not invented copy. Metadata contains no unauthorized fields or real applicant samples. Do not project all fields then merely hide them in the browser.

Distinguish:
- **Available:** permitted by current policy/context.
- **Selected:** explicitly chosen as authoring information.
- **Used:** referenced by existing document content, including implicit bindings and table columns.

Checking a field changes selection only. Insert selected information creates an editable labelled information block for scalar fields, in chosen order. Repeating records open table configuration bound to one actual dataset and its columns; independent repeaters stay independent. No Cartesian joins, fabricated columns or scalar-to-table inference from sibling catalog leaves.

Insertion is one explicit undoable document edit. Double activation of an in-flight insertion does not duplicate content; a later deliberate insertion can reuse a field. Removal/reordering edits component instances, not catalog IDs. Deleting content leaves selection intact. Removing a selected field that is still used identifies references and offers cancel or explicit removal of affected content; never silently leaves unrenderable bindings. Fixed-surface required fields cannot be removed from valid output.
**Stage 2 workflow branches and Release Day facts:** The custom-document catalog preserves each canonical branch's number, ID, label and description rather than flattening fields into one surface bucket. Release Day session scheduling, applicant appointment status, encounter/advising decisions, result-document readiness and official result issuance remain distinct facts; roster references resolve to the consultation/placement dataset. Contextual session-roster printing is available only for published/active sessions, never draft or cancelled sessions.


**Empty selection decision:** for newly saved revised documents, explicit empty means no optional information selected, not all allowed fields. Distinguish missing legacy selection from explicit empty using the existing schema version if adequate, otherwise a versioned discriminator chosen in R0. Old saved documents retain their actual referenced fields and previous render behavior until explicitly edited/saved; do not bulk reinterpret null/empty records. Clear selection with used references requires the same explicit resolution as removal. Allowed data never means actual data should be fetched or included unnecessarily. Server save/preview/activation/worker execution checks actual references, current permission and required-field rules, not just selection. Outcome changes identify incompatible bindings/components before acceptance, permit cancel and invalidate stale proof; no silent deletion.

**Fixed-surface mandatory data decision (2026-10-24):** a fixed surface's mandatory data set is the canonical field references used by its shipped `defaultBlueprint()`—including renderer-declared implicit bindings and table columns—resolved through the existing `DocumentFieldPolicy`. `placeholderCatalog()['required']` remains a DOCX macro-completeness contract; it is not the builder's mandatory-field list. `custom_document` has no mandatory field references and may remain static. If a default binding cannot map to one policy-authorized catalog leaf, or the default selected-leaf set omits that leaf, stop and reconcile the contract before enforcing it; never silently widen field authority.


## 6. Supported components and branding/body layout

Reuse catalogs/registry/schema/compiler; no second renderer or arbitrary staff-defined type. Derive UI choices and server validation from an aligned supported contract. Every offered type must insert, edit, save/reopen and render. Unsupported combinations are absent from the menu and rejected for new input server-side, while old unsupported documents are preserved and given actionable compatibility errors rather than silently dropped.

| Component | Contextual controls |
|---|---|
| Text | Content, permitted inline fields, formatting/alignment. |
| Information block / field | Authorized scalar binding(s), label, supported format; explanations available without raw macros dominating. |
| Table | One supported dataset, actual columns/order/headings/widths. Body only in this cut. |
| Image | Private upload/selection, aspect-preserving size/alignment. Branding/body toggle. |
| Signature | Supported signatory binding/label and visual line; no implication of cryptographic signing. Body only. |
| Divider / spacer | Supported appearance/size in body. |

Branding supports static images and text, plus the existing built-in `header` and `footer` components only when all their displayed content is literal text. The stock header containing `{{institution_name}}` remains body content until the author edits it to static copy; never repeat live fields as stationery. Groups may contain only static `text`, `paragraph` and verified `image` components. Do not expose the toggle on tables, signatures, live-data content or unsupported group children. Preserve the same component instances and order when moving them.

### Founder rule

New elements default to **Part of the template branding: OFF**.
- OFF: body content inserted once at its reading-order position. Overflow can continue to subsequent pages; a table's normal column headings may repeat without duplicating data rows.
- ON: choose Header, Footer, Left sidebar or Right sidebar. Repeat the same branding on **every generated page of that document**. No first-only, page-number list or independent Repeat toggle.
- Switching moves the same element/instance; never clones it. Preserve content/size and require a supported fit. Reject unsupported conversion with an explanation before changing the document.
- Multiple branding elements share a region in an explicit stable order, not overlapping freehand guesses. Region extent plus its gap is reserved on every page; body occupies the remaining rectangle. Header/footer own the full content width; sidebars occupy the height between them. Both sidebars can coexist only if positive usable body space remains. No element clipping or automatic distortion to force a fit.
- Keep image aspect ratio by default, no cropping without explicit supported control. A body image that cannot fit a fresh page yields a resize error, not endless blank pages. Oversized unbreakable body content also yields an actionable overflow error.
- Branding appears on every continuation page, does not itself create a trailing blank page, and repeats per individual document before batch assembly—not once globally per combined batch. Letterhead repetition does not duplicate body rows or fetch new data.

### Persistence, rendering and assets

Represent body versus branding, branding region, stable instance/order, dimensions and schema/compiler version in the existing document contract. Exact field names and migration depend on the R0 schema inventory. Read older absolute/flow documents without blanket movement or restyling; editing offers an explicit conversion preview where required. Do not silently infer old `header`/`footer` labels as new repeating branding. Save only accepted changes; keep old source and version pins.

The same layout calculation must drive authoring bounds and final print renderer. Default new body content uses document flow, not absolute coordinates that overlap on overflow. Use existing rendering capability first; prove repeated regions and table continuation with the actual renderer before building decorative controls. If the engine cannot satisfy this, stop at the R0 feasibility gate, record the exact limitation and seek approval before any dependency replacement. Do not ship a page-one-only approximation.

Reuse private asset storage/validation and authorization; no arbitrary remote image URL fetches. Enforce existing upload byte/MIME/dimension limits, reject undecodable images and sanitize or disallow active SVG. Authorize reads/reuse within institution/office/template scope. Failed upload or stale response must not replace a newer selection or create a successful-looking empty image. Draft asset cleanup must not remove files referenced by saved templates or pending jobs; source/asset hashes are included in the preview identity.

## 7. Word, border diagnosis and format compatibility

Fix the visible naming path first; do not loosen the name requirement. Maintain actual DOCX source workflow and immutable uploaded package storage. Do not promise builder-editability of imported Word stationery or map its headers into our branding controls. Uploaded document geometry remains source-owned; prevent contradictory settings from silently overriding it.

Before border repair, inventory the exact affected template ID, mode, source checksum, active/draft state and original specimen. Use copies in a private run. Compare (a) original directly converted, (b) filled source converted by the same LibreOffice, (c) actual preview and (d) actual production-path office output. Pin converter version/fonts/source, page settings, sample rows, assets and compiler. Determine which boundary first changes borders; user-reported failure is ground truth, not a reason to rerun shared actions. Test one variable at a time. If the exact affected specimen is unreachable, report that prerequisite; do not nominate an unrelated fixture as repaired.

Preserve approved institutional source geometry/header/footer relationships. HANDOFF §12's portrait/900-twip indent supersedes §9's old 1,200-twip instruction; 8,300-twip table budget is not permission to redesign the stationery. Never widen margins, flatten branding into a screenshot or stretch images to mask clipping. New builder stationery need not round-trip through Word.

No converter means **Preview unavailable: document converter unavailable**; offer source download/retry, never text-only fallback as Check output success. A thumbnail is presentation only. Conversion/layout failure prevents activation or successful output claims, but a recoverable draft can still be saved under existing lifecycle rules.

Compatibility policy:
- DOCX remains the report upload route; align client accept labels and backend checks.
- Do not mandate ODT or silently convert stored DOCX. ODT only appears on a surface after its real upload/analyze/fill/store/preview/final path is supported; do not remove or rewrite existing ODT records elsewhere.
- Full ODT row/assets/XML-safe parity is not bundled into this cut. Inventory and preserve affected existing consumers; unsupported operations get explicit format-specific errors rather than corrupt output.
- Display: “Word formatting can change during PDF conversion. Check borders, tables, headers and page breaks in the generated PDF before printing.” This is guidance, not a substitute for repairing the supplied default.

Reference: https://help.libreoffice.org/latest/en-US/text/shared/guide/ms_import_export_limitations.html documents conversion differences, including tables and frames. It does not prove this defect's cause or that ODT fixes it.
Acceptance SHALL include actual private desktop1440/mobile390 editor interaction, save/reopen and production-path PDF inspection, plus focused behavioral regression tests at existing seams. Controls SHALL remain labelled, keyboard/touch reachable and free of horizontal control overflow. Planning, thumbnails and mock-only assertions SHALL NOT establish completion. Exact trace, renderer feasibility and migration inventory SHALL precede dependent implementation as specified in tasks R0–R8 and design A1–A16.
## 8. State, security and lifecycle invariants

- Loading/empty/search-no-results/invalid/denied/conflict/offline/queued/failed/ready states are distinct. Keep local edits after recoverable errors; no automatic mutation replay after session/account change.
- Preview identity includes document/source, selected/used bindings, outcome, geometry, asset hashes, sample context, catalog/policy and compiler/converter revision. A stale response cannot overwrite the current document or enable activation. Cancel/invalidate outstanding analysis/preview on changes.
- Reauthorize current actor and scope at save, preview, activation, job snapshot/render and binary retrieval. Forbidden fields/assets never enter PDF output. Policy revocation is not masked by a cached successful preview.
- Draft writes use existing optimistic locks. Content-addressed source/asset persistence precedes atomic record-reference updates; errors leave the saved template unchanged. Repeat requests use existing operation/receipt semantics, not duplicate activation/jobs. Audit mutations through existing domain authority; catalog reads create no activation or print evidence.
- Saving, activating, requesting render, marking physically printed, issuing results and confirming admission remain different actions. Do not modify frozen result/blank workers or manufacture receipts during preview.
- Preserve async office printing: single eligible HTML document may remain synchronous; document conversions/batches use existing queued preparation/render/assembly and authenticated private downloads. Preserve historical generated artifacts/version pins.

### Server-authoritative PDF filenames

The template builder SHALL expose a download-filename pattern only for the official ICAT student-grain form in this cut. The pattern applies to a single-applicant PDF, not an assembled multi-applicant batch or another surface. Other outputs use a sanitized template-name fallback rather than a literal `document.pdf`.

The code-owned ICAT filename-token catalog contains `application_number` (required) and `applicant_name` (optional). The default pattern uses Application Number plus a static ICAT form label; applicant name is available only by explicit template-author choice because filenames are visible in device download history. Do not reuse the full content-field catalog, accept arbitrary paths, include access credentials, or accept client-supplied filenames.

Validate placeholder syntax, token allowlist, length, separators and control characters when the pattern is saved. At render request, resolve values from the same freshly authorized `IcatApplicationFormContext` used for the document, sanitize each value and the final basename, append the server-owned `.pdf` extension, and omit empty optional segments. A missing required Application Number, invalid pattern or unresolved token MUST fail before the job can be marked ready; never emit a raw token or path.

Pin the pattern and resolved basename in the immutable print-job input/output snapshot and include the pattern in queued-job replay identity; already queued jobs retain their original name. **For single-applicant ICAT output, do not read or write an unversioned local browser PDF cache in this cut.** The current cache cannot prove the authenticated actor or current applicant/schedule/template execution identity, so every ICAT preview/download must use the freshly authorized server job and binary response. Other surfaces retain their existing cache behavior. Job status, PDF `Content-Disposition`, Registrar manager download link and applicant direct download MUST use the same server-produced name. Existing ICAT authorization, freshness checks, receipts, template activation, source bytes and historical artifacts remain unchanged; filename generation creates no print receipt or admission-state transition.

**Delivery boundary:** The working tree and mounted queue are separate runtime sources in the reported print flow. Source implementation and isolated verification do not update or restart a mounted queue; any runtime rollout remains separately authorized.

## 9. Acceptance and verification seams

Use the highest existing seam: ordinary staff editor → save/reopen → actual PDF through office-document rendering. Focused backend and frontend tests protect uncertain transitions and permissions; screenshots/source-string assertions alone do not prove behavior. No new dependency required by this plan.

| ID | Given / When / Then |
|---|---|
| A1 | New unnamed custom document → choose Word → visible name can be entered → upload stage reachable; HTML↔Word and Back retain it; blank name focuses its input. |
| A2 | Available field → inspect → verified explanation/example/shape appears; permission-denied fields and real personal sample values are absent. |
| A3 | Select two scalar fields → no content inserted; explicit Insert → one editable ordered block; save/reopen retains bindings and unused badges are accurate. |
| A4 | Select roster dataset → table offers only actual supported columns; generated PDF contains exact expected rows/values once, including continuation pages; no unrelated join or invented columns. |
| A5 | Clear selection with references → explicit resolution/cancel; new empty selection stays empty; legacy null/empty fixture preserves prior render and saved source until explicit edit. |
| A6 | Branding image/text/group in each of four regions → 3+ page PDF repeats each on every page with correct proportions and no body overlap. Two assembled individual documents repeat their own branding independently. |
| A7 | Body image and long body table → image occurs once, table rows occur once across continuation pages; repeated column headings are not extra records. Toggle branding/body moves one instance; save/reopen preserves it. |
| A8 | Excessive region size, both sidebars leaving no usable body, oversized image/unbreakable content → actionable error, no clipping, infinite pagination or fake successful preview. |
| A9 | Edit field/source/asset while old preview is in flight → old result stays stale; cannot mark Check output current or enable activation. Lost upload/reload states tell the truth. |
| A11 | Exact affected default source and known long table fixture → original/filled/preview/final comparison identifies defect boundary; repaired path preserves approved border/letterhead geometry, observed first/middle/last pages. |
| A12 | Concurrent edit or changed account/permission → existing 409/denied behavior, no overwrite, unauthorized image/field disclosure or automatic mutation replay. |
| A13 | Save → no automatic activation; explicit activation preserves exclusive system default versus independent custom activation; preview creates no physical-print/release receipt. |
| A14 | Desktop1440 and mobile390 → steps, chooser, insertion, Word upload/error recovery, PDF and save/reopen operable by keyboard/touch without control overflow; zero new page errors. |
| A15 | One applicant ICAT form → configure a safe filename pattern → job status, manager download and applicant response use the same sanitized server-generated basename; null optional tokens are omitted, invalid tokens are rejected, and multi-applicant batches remain generic. |
| A16 | Fill the approved ICAT DOCX through the current context → known empty optional values are blank and no unresolved macro reaches a ready PDF; a missing required binding fails before Ready. |

Prior art: `system/tests/frontend/result-sheet-template-editor-interaction.test.ts`, `system/tests/Feature/Setup/ReportTemplateSetupTest.php`, `system/tests/Feature/Setup/AdminOfficeTemplateQrTest.php`, `system/tests/Unit/DocumentTemplate/DocxTemplateFillerTest.php`, and `system/tests/Feature/Reports/PassingReportDataQueryTest.php`. Extend appropriate behavioral seams; do not re-pin incidental labels or generate mock-only evidence. Add an actual renderer-level pagination fixture where current tests cannot detect overlap/repetition.

## 10. Risks, delivery and engineering gates

Main risk: current renderer/schema may not support true repeating regions. R0 proves real three-page output before R4 UI work; renderer change requires separate dependency approval if necessary. Other risks: legacy empty-selection reinterpretation, shared-result regressions, source-versus-generated geometry differences and stale proof. Address with explicit compatibility/versioning, frozen-consumer checks, differential artifacts and generation fencing respectively.

Implementation order and blockers are tasks R0–R8. No reset/reseed/shared data mutation to obtain proof. Create isolated synthetic data through existing safe fixtures/seed commands only after target isolation is established; no assumption that historical `password` logins still work. HANDOFF must record exact private runtime, synthetic staff login, recreate commands, starting templates/source hashes and URLs for each delivered cut. Private acceptance is not public activation. Deployment/commit authorization remains separate.

Remaining prerequisites belong to R0, not another founder interview: exact affected default specimen; caller/spec/FR/BR mapping; existing-record format/selection/layout inventory; real renderer feasibility; private runtime credentials. Stop the dependent path and record precise evidence if any is unavailable; continue independent reachable work. Do not call the complete feature ready until A1–A16 pass.
