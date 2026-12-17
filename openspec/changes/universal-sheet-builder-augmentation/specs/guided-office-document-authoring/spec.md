## ADDED Requirements

### Requirement: Focused authoring with visible identity
The office-document editor SHALL preserve list-first Create/Edit discovery and provide Basics, Information, Build, Check output, and Save & availability steps using the existing draft and template lifecycle. A required name SHALL be editable in either authoring format. Back SHALL preserve work and SHALL NOT require future-step validity. Compatible metadata SHALL survive format switching. Saving SHALL NOT implicitly activate.

#### Scenario: Word creation without a pre-entered name
- **WHEN** an authorized author opens a new custom document and chooses Word before entering a name
- **THEN** an editable name input remains reachable and entering a valid name permits the next supported upload step
- **AND** a blank-name error focuses the visible name input rather than referring to a hidden screen.

#### Scenario: Editing and draft recovery
- **WHEN** an author revisits steps, switches formats, or restores a draft
- **THEN** name and compatible metadata are retained, paused autosave remains paused, and committed-template protections remain effective
- **AND** a file that was not durably stored is explicitly requested again rather than reported as restored.

### Requirement: Explained and authorized information
The chooser SHALL use verified catalog-derived meaning, provenance, illustrative example, value/table shape and actual row columns, filtered by existing server authority and outcome. It SHALL distinguish available, selected and used information. It SHALL NOT expose unauthorized metadata or real applicant values as illustrative samples.

#### Scenario: Field meaning and shape
- **WHEN** an author inspects a permitted field or repeating dataset
- **THEN** its verified meaning/source and illustrative shape are shown, including actual supported columns for tables
- **AND** unresolved provenance is not invented and forbidden fields are absent.

#### Scenario: Empty selection compatibility
- **WHEN** a revised new document is saved with an explicit empty optional selection
- **THEN** the empty selection remains empty and is not expanded to all allowed fields
- **AND** legacy missing/empty selections retain prior saved/render behavior until explicit editing under the versioned compatibility contract.

### Requirement: Stage 2 workflow context and session print guards
Stage 2 authoring SHALL preserve canonical workflow branch groupings. Release Day scheduling, applicant encounter/advising, result-document readiness and official result issuance SHALL remain distinct facts and references. Contextual session-roster printing SHALL enforce published/active session state guards and SHALL NOT print draft or cancelled sessions.

#### Scenario: Stage 2 branch grouping and Release Day facts
- **WHEN** an author opens the custom-document information catalog and selects permitted Release Day information
- **THEN** fields remain under their canonical workflow branches and distinguish scheduled session/appointment details, encounter/advising decisions, result readiness and official result issuance
- **AND** appointment status is not represented as encounter completion or result issuance.

#### Scenario: Contextual session roster print state
- **WHEN** an author requests printing from a contextual session roster
- **THEN** the print is permitted only for a published/active session
- **AND** draft or cancelled sessions are rejected without producing a print artifact.


### Requirement: Selection and insertion are separate operations
Selecting information SHALL NOT insert components. Explicit scalar insertion SHALL create an editable ordered labelled information block. Table insertion SHALL bind one supported dataset and actual selected columns, without guessing joins or inferring row columns from unrelated sibling fields. Actual content references and mandatory surface fields SHALL be validated server-side.

#### Scenario: Explicit scalar placement
- **WHEN** an author selects two scalar fields and explicitly inserts them once
- **THEN** one editable ordered block is created, not two copies from repeated pending activation
- **AND** selection alone leaves the layout unchanged and selected-but-unused information is labelled accordingly.

#### Scenario: Dataset table and continuation
- **WHEN** an author inserts a table for a permitted dataset and generates multipage output
- **THEN** only supported configured columns are used and each intended data row occurs once in order across continuation pages
- **AND** independent datasets are not multiplied or silently joined.

#### Scenario: Removing information that is used
- **WHEN** an author clears a selection, removes a used field or changes outcome incompatibly
- **THEN** affected references are identified for explicit resolution or cancellation, without silent content loss
- **AND** mandatory fields remain required for usable output and deleting a component does not silently alter selection.

### Requirement: Offered components are usable end to end
The Add content menu and contextual controls SHALL be aligned with server validation, document persistence and real renderer support. Supported content includes text, information blocks, dataset tables, images, signatures and simple dividers/spacers. Unsupported type/placement combinations SHALL NOT be advertised or accepted as new content. Existing unsupported saved content SHALL NOT be silently discarded. Staff SHALL configure supported types, not install arbitrary renderers.

#### Scenario: Component round trip
- **WHEN** an offered component is inserted, edited, reordered, saved and reopened
- **THEN** its content, bindings, order and supported settings are preserved and used in actual PDF output.

### Requirement: Branding repeats and body is inserted once
Supported images, text, and existing built-in `header`/`footer` components with fully static content SHALL expose one OFF-default “Part of the template branding” choice. Composed groups may contain only static text/paragraph and verified image components. ON SHALL allow Header, Footer, Left sidebar or Right sidebar and repeat on every generated page of the individual document. OFF SHALL place content once in body reading order, allowing normal continuation. There SHALL be no first-page, page-range or separate repeat controls. Dynamic header/footer macro content, tables, signatures and unsupported groups SHALL NOT expose a branding option.

#### Scenario: Repeating stationery and batch boundaries
- **WHEN** supported branding occupies any of the four regions of a three-or-more-page document, including documents assembled in a batch
- **THEN** it repeats on each page of its own document, preserves proportions and stable element order, and does not overlap body content or cause a trailing blank page.


#### Scenario: Built-in stationery must be static before repeating
- **WHEN** an author selects a built-in header or footer that still contains a live merge-field macro
- **THEN** its branding toggle remains unavailable and it stays once in body
- **AND** replacing the live macro with literal text enables the toggle and moves that same component instance into its selected repeating region.
#### Scenario: Body and toggle behavior
- **WHEN** an author inserts a body image with a long table and later moves a supported element between branding and body
- **THEN** the body image is inserted once, table data continues without duplication, and the toggle moves the same instance without cloning it
- **AND** save/reopen preserves that placement.

### Requirement: Reserved geometry and private assets
Header/footer extents SHALL reserve space on every page, with sidebars between them and body in the remaining rectangle. Invalid region combinations, oversized images and unbreakable overflow SHALL produce actionable errors, not clipping, distortion or endless pagination. Uploaded branding/body assets SHALL use private authorized storage and existing safe upload limits; arbitrary remote URL fetching SHALL NOT be introduced. Versioned persistence SHALL preserve old absolute/flow documents without silently converting their header/footer labels into new repeating regions.

#### Scenario: Invalid layout
- **WHEN** branding or body dimensions cannot fit within a usable page, including both sidebars exhausting body space
- **THEN** the author receives a correction-oriented error and Check output is not marked successful.

#### Scenario: Asset security and compatibility
- **WHEN** an asset is invalid, unsafe, foreign-scope or referenced by a stale upload response
- **THEN** it cannot replace the current authorized selection or appear in output
- **AND** cleanup preserves assets referenced by saved documents or pending jobs and older document geometry is unchanged until an explicit accepted edit.

### Requirement: Current and truthful PDF proof
Check output SHALL use the actual document render path and current source/layout/assets/context/policy identity. Stale responses SHALL NOT satisfy current output checks or activation prerequisites. Missing/failed LibreOffice SHALL produce a precise unavailable/error state, not a text-only PDF presented as layout-faithful success. Recoverable draft saving SHALL remain distinct from usable-output/activation gates.

#### Scenario: Changed content during preview
- **WHEN** content, outcome, source, asset, geometry or policy changes while an earlier preview is pending
- **THEN** the earlier response cannot overwrite current proof or enable activation and a fresh check is required.

#### Scenario: Converter failure
- **WHEN** DOCX conversion is unavailable or fails
- **THEN** the author sees an actionable failure and can preserve their recoverable draft, retry or download the stored source
- **AND** no extracted-text substitute is labelled successful layout verification.

### Requirement: Evidence-led border repair and honest format support
The exact affected default template SHALL be traced across original conversion, filled conversion, preview and final office output under pinned source, fonts, converter and geometry. Repairs SHALL preserve approved institutional stationery, not mask distortion through changed margins or stretched artwork. DOCX SHALL remain supported; ODT SHALL NOT be mandated or advertised as equivalent without the surface's complete upload/analyze/fill/store/render evidence. Existing ODT records SHALL be preserved. A compatibility warning SHALL supplement rather than replace default-template repair.

#### Scenario: Exact-template repair acceptance
- **WHEN** a border correction is proposed for the founder-reported default
- **THEN** its exact source/checksum and first/middle/last-page output evidence identify the changed boundary and demonstrate preserved approved geometry
- **AND** an unrelated fixture or missing specimen is not claimed as a repaired default.

#### Scenario: Unsupported ODT operation
- **WHEN** a surface lacks verified ODT handling for the requested operation
- **THEN** its controls and server validation state the supported format consistently without silently converting or rewriting existing stored sources.

### Requirement: Existing authority and lifecycle remain intact
Save, preview, activation, rendering and private asset/artifact retrieval SHALL enforce current GF-21 actor/institution/office/program scope and actual references. Optimistic locks, immutable sources, existing audit and idempotent office-print receipts SHALL remain effective. Exclusive system defaults and independently active custom documents SHALL remain distinct. This capability SHALL NOT alter frozen result/blank workers, release/delivery, scoring, OMR or notifications.

#### Scenario: Conflict or changed authority
- **WHEN** a concurrent save conflicts or an actor loses access or changes session/account
- **THEN** existing denied/conflict semantics prevent overwrite/disclosure, preserve recoverable work and do not automatically replay mutations.

#### Scenario: Save is not activation or issuance
- **WHEN** an author saves or previews a template
- **THEN** no implicit activation, physical print receipt, result release or admission completion occurs
- **AND** explicit existing activation semantics and historical artifacts remain preserved.

### Requirement: Accessible and observed acceptance
Acceptance SHALL include actual private desktop1440/mobile390 editor interaction, save/reopen and production-path PDF inspection, plus focused behavioral regression tests at existing seams. Controls SHALL remain labelled, keyboard/touch reachable and free of horizontal control overflow. Planning, thumbnails and mock-only assertions SHALL NOT establish completion. Exact trace, renderer feasibility and migration inventory SHALL precede dependent implementation as specified in tasks R0–R8 and design A1–A16.

#### Scenario: Integrated authoring proof
- **WHEN** the capability is presented as completed
- **THEN** A1–A14 have observed evidence, developer-ready isolated logins/recreation steps and source hashes are recorded, and public publication has not been inferred from private proof.

### Requirement: ICAT PDF download filenames are server-authoritative

The official `icat_application_form` template SHALL support a configurable `download_filename_template` for one-applicant student-grain PDFs. The builder SHALL expose only the code-owned `application_number` and optional `applicant_name` tokens, with a safe application-number/template-label default; it SHALL explain that applicant names may be visible in device download history. The server SHALL resolve the pattern from the same authorized ICAT context used to render the form, sanitize the output as a basename, append `.pdf`, and pin that result to the print job. Registrar Print Manager status/download and applicant direct download SHALL use the same server-produced filename. Client-supplied paths or filenames SHALL NOT be accepted.

Known empty optional tokens SHALL be omitted cleanly. Unknown tokens, unsafe paths, invalid lengths, or missing required Application Number SHALL fail validation or rendering without exposing a raw token, marking the job ready, or changing template activation/print-receipt state. Multi-applicant/batch outputs SHALL use a generic template-based filename rather than one applicant's identity. Existing template rows and historical artifacts SHALL remain unchanged.

Single-applicant ICAT PDF bytes SHALL NOT be read from or written to the existing unversioned browser-local print cache. Until a cache key is bound to the current authenticated actor and the authoritative applicant/schedule/template execution identity, the manager SHALL obtain the current server-authorized job and download response for every ICAT preview. Other surfaces keep their current cache behavior.


#### Scenario: Applicant downloads one official ICAT form
- **WHEN** an applicant requests their own current Form 1a/1b through the secure portal
- **THEN** the PDF download uses the server-resolved Application Number filename from the authorized context
- **AND** the response does not rely on a browser-only `document.pdf` fallback.

#### Scenario: Registrar prints one applicant's form
- **WHEN** Registrar Print Manager creates a ready single-applicant ICAT PDF
- **THEN** job status, the manager's Download PDF action, and the binary response use the same pinned filename
- **AND** opening or downloading the file does not create a physical-print receipt.

#### Scenario: Optional applicant name is empty
- **WHEN** the configured filename pattern includes `applicant_name` and the authorized context has no applicant name
- **THEN** the output omits that empty segment and contains no unresolved placeholder or repeated empty separator.

#### Scenario: Invalid filename pattern is submitted
- **WHEN** a template author uses an unsupported token, path separator, control character, or overlong pattern
- **THEN** the server rejects the save before activation or rendering and preserves the prior template version.

#### Scenario: Multiple applicants are combined
- **WHEN** a single queued PDF combines more than one applicant
- **THEN** the system uses a generic sanitized template-based filename and does not select or expose one applicant's identity as the batch name.

#### Scenario: A changed filename pattern invalidates prior output names
- **WHEN** an author changes the ICAT filename pattern after a prior job or browser-cached output exists for the same template and applicant
- **THEN** the next request uses the newly resolved filename and cannot replay or download a prior cached file under the new pattern
- **AND** already queued jobs retain the filename pinned when they were submitted.

#### Scenario: A same-name ICAT browser-cache entry is stale
- **WHEN** an applicant or schedule fact changes, or current output freshness changes, while a local cached ICAT PDF with the same filename exists
- **THEN** the Registrar manager does not read or display that cached blob
- **AND** the next preview uses a freshly authorized server job and its current PDF response.


#### Scenario: A DOCX field cannot be filled
- **WHEN** a required ICAT context binding is absent or a source macro remains unresolved after filling
- **THEN** the output job fails with an actionable safe error before conversion/readiness
- **AND** a ready PDF is never delivered with raw template macros.
