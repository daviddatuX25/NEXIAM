## ADDED Requirements

### Requirement: The system SHALL provide staged canonical-template authoring for five source kinds

The system SHALL provide a staged canonical OMR template authoring pipeline that accepts HTML, DOCX, PDF, image, and preset sources. Every source SHALL produce ordered intermediate page images plus detected physical metadata (paper size in mm, orientation, page count) and provenance through a source adapter. Conversion SHALL run as a queued job with progress, cancel, and retry, and SHALL be gated by per-source hostile-file preflight before conversion starts. Authoring photos (image sources without print-ready vector content) SHALL require manual-confirmed quadrilateral rectification with quality gates before the page is accepted. The preset adapter SHALL wrap the existing solver output by measuring the ACTUAL page dimensions of the existing rendered PDF and rescaling `fieldBlocks` with a normalized physical transform `x_new = round(x_old / old_page_width × new_page_width)` (likewise y/w/h) that preserves normalized regions; the preset path SHALL NOT use a fixed PPI-ratio formula, because the renderer's labeled PPI is not exact physical DPI.

#### Scenario: HTML source ingests through the sanitized adapter
- **WHEN** staff uploads an HTML source with scripts, event handlers, and remote assets
- **THEN** the preflight sanitizer strips or rejects those constructs, the queued conversion produces ordered intermediate pages, and the source is recorded with its SHA-256 and converter version

#### Scenario: Dynamic-looking tokens require allowlisted slots
- **WHEN** an HTML source contains `{{…}}` or other dynamic-looking tokens that are not represented by fixed `data-omr-overlay` slots
- **THEN** ingestion fails with `dynamic_token_rejected` and no conversion runs, while plain static text is accepted

#### Scenario: DOCX source with macros is rejected before conversion
- **WHEN** staff uploads a DOCX containing VBA/macros or exceeding decompression/member caps
- **THEN** ingestion fails with a typed `macro_rejected` or `zip_bomb` error, no conversion runs, and the rejection is audited

#### Scenario: Encrypted PDF is rejected with a typed error
- **WHEN** staff uploads a password-protected or otherwise encrypted PDF
- **THEN** ingestion fails with `encrypted_pdf` and no rasterization occurs

#### Scenario: Authoring photo requires server-confirmed rectification
- **WHEN** staff uploads a photographed supplier page and the quadrilateral rectification is not yet confirmed
- **THEN** the pipeline blocks at source stage until staff positions the four corners (frontend drag is advisory only), the server rectifies via the `POST /v1/source-rectification` worker seam from the confirmed points, the quality gates pass, and staff confirms the rectified page

#### Scenario: Preset source transforms geometry from actual page dimensions
- **WHEN** staff selects the preset adapter for a solved blueprint
- **THEN** the existing rendered PDF's actual page box is measured and `fieldBlocks` are rescaled by the normalized physical transform with parity checks, without rectification and without a fixed PPI-ratio formula

### Requirement: Staff SHALL confirm each intermediate page before composition

The pipeline SHALL require staff confirmation of every intermediate page before Stage-2 composition. Staff SHALL be able to reject a page with a typed reason (`wrong_page`, `duplicate_page`, `upside_down`, `illegible`); these reasons SHALL be recorded as staff classifications and SHALL NOT be asserted as automatic pixel-based claims. Re-ingestion SHALL return the draft to the `draft` stage and void prior confirmations. Composition SHALL refuse to start while any page is unconfirmed or rejected.

#### Scenario: Unconfirmed pages block composition
- **WHEN** staff uploads a three-page source and confirms only two pages
- **THEN** the compose action refuses with a typed `page_not_confirmed` error naming the missing page

#### Scenario: Staff reject reason is a recorded classification
- **WHEN** staff rejects a page as `wrong_page`
- **THEN** the draft records that reason as a user classification with the rejecting actor, and the pipeline treats it as a gate, not as an automatic pixel-derived claim

#### Scenario: Re-ingest voids confirmations
- **WHEN** staff re-ingests a source after confirming pages
- **THEN** the draft returns to the `draft` stage, confirmations are voided, and compose is blocked again

### Requirement: The system SHALL manage versioned marker profiles with qualified selection

The system SHALL maintain versioned marker profiles (`omr_marker_profiles`) with unique `code+version`, family, asset path and SHA-256, physical size_mm and quiet_zone_mm, matching options/config JSON, status `candidate|qualified|retired`, qualification evidence hash, and created/qualified-by/at. The upstream OMRChecker sample marker SHALL start as a candidate and SHALL NOT be assumed to be the production marker; the current custom fiducial profile SHALL be a comparison candidate. Template-independent calibration-artifact qualification SHALL promote EXACTLY ONE profile to `qualified` (any other qualified profile becomes `retired`); digital verification and template physical qualification SHALL NOT promote a marker profile. A draft SHALL select its `marker_profile_id`; compile and activation SHALL require a qualified profile (`marker_profile_unqualified` otherwise). Staff SHALL adjust marker insets only and SHALL NOT edit a profile's physical size or quiet zone.

#### Scenario: Candidates require qualification
- **WHEN** a draft selects a marker profile that is still `candidate`
- **THEN** the draft may proceed to mapping, but compile fails with `marker_profile_unqualified` until that profile is promoted to `qualified` on evidence

#### Scenario: Qualification promotes exactly one profile
- **WHEN** a qualification run succeeds for a profile
- **THEN** that profile becomes `qualified` with its evidence hash recorded, any other `qualified` profile becomes `retired`, and the single-qualified invariant holds

#### Scenario: Staff adjust insets only
- **WHEN** staff edits marker geometry on a draft
- **THEN** only per-side inset values within the quadrant split change, and the profile's physical size and quiet zone remain unchanged

### Requirement: Authoring drafts SHALL own staged work and compile atomically into immutable versions

Incomplete staged work SHALL live in an `omr_template_authoring_drafts` table (code, name, source_kind, stage, marker_profile_id, authoring_json, lock_version, owner, compiled_version_id) and SHALL NOT be written directly onto the immutable template version. Draft assets SHALL live in an `omr_template_assets` table with nullable `authoring_draft_id` and `template_version_id` foreign keys and a DB CHECK that exactly one is non-null, plus kind, page number, disk path, mime, byte count, SHA-256, and metadata; assets SHALL be immutable once written. On compile, assets SHALL be transferred/copy-pinned to version ownership, and garbage collection SHALL remove ONLY unreferenced draft-owned and temporary assets — version-owned provenance source assets SHALL NEVER be collected. Autosave SHALL use the draft `lock_version` for optimistic concurrency.

#### Scenario: Draft work never mutates the immutable version
- **WHEN** staff stages a source, confirms pages, and maps blocks on a draft
- **THEN** all staged state is written to the draft row and draft-owned asset rows, and no immutable template version row changes

#### Scenario: Asset ownership is a real foreign-key check
- **WHEN** an asset row would reference both a draft and a compiled version, or neither
- **THEN** the write is rejected by the exactly-one-owner check with `asset_owner_violation`

#### Scenario: Compile pins assets and preserves provenance
- **WHEN** compile succeeds
- **THEN** source, raster, PDF, and evidence assets are copy-pinned to version-owned rows, and a later GC pass deletes only unreferenced draft/temp rows while the version-owned provenance assets remain

#### Scenario: Autosave conflict uses the draft lock
- **WHEN** two staff autosave the same draft concurrently and the second save arrives with a stale `lock_version`
- **THEN** the save fails with `concurrency_conflict` and the editor shows a stale-draft banner without overwriting server state

### Requirement: The system SHALL sequence digital verification before compile and physical qualification after compile

Authoring-draft stages SHALL progress `draft → source_confirmed → page_prepared → mapping_complete → digital_verified → compiled`. Compile SHALL require the current mapping, a qualified marker profile, AND digital verification, SHALL atomically create the immutable template version with status `draft`, transfer assets and evidence, and freeze the canonical PDF and bundle; a failed compile SHALL leave no partial version. Physical qualification SHALL run against the exact compiled template version and PDF, SHALL bind evidence to version plus renderer plus marker-profile hashes, and SHALL NEVER be required before compile. Activation SHALL require a compiled version plus `physical_qualified` evidence and SHALL atomically swap the active version, leaving the previous active live until commit.

#### Scenario: Digital verification precedes compile
- **WHEN** staff attempts to compile a draft that is not `digital_verified` or has no qualified marker profile
- **THEN** compile fails with `compile_gate_missing` or `marker_profile_unqualified` and no immutable version is created

#### Scenario: Compile creates a draft-status immutable version
- **WHEN** compile succeeds on a digitally verified draft with a qualified profile
- **THEN** an immutable template version with status `draft` is created atomically, the canonical PDF and bundle are frozen, evidence transfers to version-owned assets, and the draft records `compiled_version_id` and stage `compiled`

#### Scenario: Physical qualification targets the compiled version
- **WHEN** staff runs physical qualification
- **THEN** it runs against the compiled template version and PDF and records evidence bound to version, renderer, and marker-profile hashes

#### Scenario: Activation requires compiled plus physical
- **WHEN** staff attempts to activate a version without `physical_qualified` evidence, or an uncompiled draft
- **THEN** activation fails with `activation_gate_missing` and no active swap occurs

#### Scenario: Old active stays live until swap
- **WHEN** a replacement template version activates
- **THEN** the previous active version remains live and immutable until the new activation commits, then is retired

### Requirement: Stage-2 composition SHALL produce an exact-size 300-PPI canonical page set with a DPI-gated enlargement

Stage 2 SHALL compose confirmed pages into one 300-PPI PNG per page plus an exact-size image-backed PDF print authority. Physical mm SHALL convert deterministically as `px = round(mm × 300 / 25.4)`. Placement SHALL support proportional scale, X/Y offset, and a 9-point alignment reference, with white padding only. Downscaling SHALL always be permitted; proportional visual enlargement SHALL be permitted ONLY when the effective source DPI after physical placement stays at or above the source-type-aware floor, and SHALL be rejected with `insufficient_resolution` otherwise. One paper size and orientation SHALL apply to all pages in v1; pages that violate this SHALL be rejected with a typed list. Independent per-side printer-safe, marker-inset, and content margins SHALL be recorded in mm per page. The system SHALL render the print PDF at an internal scale of exactly 100%; it SHALL NOT claim to enforce an external printer dialog's Fit-to-page setting, and every print surface SHALL show an explicit actual-size instruction and warning.

#### Scenario: Composition converts mm deterministically
- **WHEN** a 216×330 mm long-bond page is composed at 300 PPI
- **THEN** the canonical raster is exactly 2551×3898 pixels and the print PDF page size is exactly 216×330 mm

#### Scenario: Enlargement below the DPI floor is rejected
- **WHEN** a placement would require proportional enlargement that drops the effective source DPI below the source-type-aware floor
- **THEN** composition fails with `insufficient_resolution` and names the page and resulting effective DPI

#### Scenario: Mixed page sizes are rejected with a typed list
- **WHEN** a source contains both A4 and long-bond pages
- **THEN** composition fails with `mixed_page_sizes` and lists the offending page indices

#### Scenario: Print surfaces instruct actual size
- **WHEN** a print surface for a canonical template is shown
- **THEN** the UI displays an explicit `Print at 100% / actual size — do not fit to page` warning, and physical qualification verifies measured output rather than assuming the printer honored it

### Requirement: Every new activation SHALL carry the mandatory four-marker registration from a qualified profile

Every NEW activated canonical template SHALL print four repeated markers from the qualified `omr_marker_profiles` record in the four corner quadrants (engine split `w/2 × h/3`), with `pageDimensions` equal to the marker-center rectangle. The system SHALL add no registration border; an imported supplier border SHALL NOT by itself fail a template — the corner-pattern false-positive probe SHALL prove that imported borders, decorative corners, and partial markers do not register before any activation. The marker contract SHALL have no three-of-four fallback and no Hough fallback. Marker-profile qualification SHALL be TEMPLATE-INDEPENDENT: a SYSTEM marker-calibration artifact/sheet generated by the canonical renderer (four candidate markers plus a controlled background/corner false-positive corpus) is bound to the marker asset hash + canonical renderer version + printer/device/paper evidence, and qualification SHALL NOT require a target template version. A qualified profile SHALL become selectable for drafts; compile SHALL require a qualified profile. After compile, a SEPARATE template physical qualification SHALL bind the compiled template version + the already-qualified marker profile + canonical renderer version + printer/device/paper and SHALL gate activation; template qualification SHALL NOT re-qualify the profile.

#### Scenario: Four markers from a qualified profile are mandatory
- **WHEN** staff attempts to activate a canonical template whose marker contract has fewer than four markers, adds a system registration border, or uses an unqualified profile
- **THEN** activation fails with a typed marker error and the template remains unactivated

#### Scenario: Corner patterns and imported borders never register
- **WHEN** the false-positive probe runs decorative corners, partial markers, border-like patterns, or an imported supplier border through the marker preprocessor
- **THEN** every probe yields `marker_missing` or `marker_mismatch`, none registers a page, and the source is not rejected merely for containing a border

#### Scenario: Marker profile qualifies from calibration evidence without a template
- **WHEN** a calibration-artifact run records marker-profile evidence bound to the marker asset hash, renderer version, and printer/device/paper, with the corner false-positive corpus passing
- **THEN** the physical marker size and quiet zone are frozen from those qualified results, the profile becomes `qualified` (single-qualified invariant), and no target template version is involved

#### Scenario: Template qualification binds version to an already-qualified profile
- **WHEN** template physical qualification runs against a compiled version
- **THEN** it records evidence binding the compiled version, the already-qualified marker profile, renderer version, and printer/device/paper, gates activation, and does not re-qualify the profile

### Requirement: Overlays SHALL be fixed boxes across three scopes with a closed tag set

Overlay layers SHALL support template-time, print-job, and blank-instance scopes with fixed-position boxes and no reflow. Allowed tags SHALL be limited to `institution`, `assessment`, `template`, `blank_instance_code`, `page_number`, `page_count`, and `blank_instance_qr`. Applicant identity tags SHALL be rejected. HTML source dynamic slots SHALL be fixed `data-omr-overlay` markers; unrecognized dynamic tokens SHALL be rejected at preflight rather than rendered.

#### Scenario: Applicant tags are rejected
- **WHEN** an overlay or tag payload references applicant name, number, or birthdate
- **THEN** the overlay action fails with `tag_forbidden` and no overlay is saved

#### Scenario: Static raster is instance-independent
- **WHEN** two blank instances of the same template version are composed
- **THEN** the canonical static raster bytes are identical and only the print-job overlay differs

#### Scenario: HTML dynamic slots are fixed markers
- **WHEN** an HTML source declares a dynamic slot
- **THEN** the slot is recognized only through a fixed `data-omr-overlay` marker, and dynamic tokens outside such slots are rejected at preflight

### Requirement: Blank instances SHALL use signed versioned QR payloads with a keyring and unique display codes

The blank-instance QR SHALL carry an opaque, versioned, signed payload encoding the instance code, page number, page count, signing key id, and an HMAC signature over those fields (`signature_version=1`), and SHALL print a UNIQUE checksummed display code beneath it as a human fallback. The system SHALL store each page's payload hash and signing key id, and the set's `qr_manifest_hash` (SHA-256 of the ordered per-page signed payload hashes — every page payload differs), SHALL verify signatures against a configured keyring so key rotation still verifies historical prints, and SHALL reject unknown keys or invalid signatures with `qr_key_unknown`/`qr_signature_invalid`. The QR SHALL NOT carry applicant identity.

#### Scenario: Signed payload verifies through the keyring
- **WHEN** a capture registration presents a QR whose payload signature verifies under the configured signing key
- **THEN** registration proceeds to instance and page validation

#### Scenario: Key rotation verifies historical prints
- **WHEN** a payload was signed with a rotated-out key that remains in the keyring
- **THEN** verification succeeds via the historical key id, and an unknown key id fails with `qr_key_unknown`

#### Scenario: Forged or altered payload is rejected
- **WHEN** a payload signature is invalid or missing
- **THEN** registration fails with `qr_signature_invalid` and records no capture

#### Scenario: Display code is a unique lookup aid only
- **WHEN** staff enters a display code for manual recovery
- **THEN** the code resolves to exactly one instance, and the code alone never authorizes a capture or bypasses signature verification

### Requirement: Blank instances SHALL track sets and pages with a terminal lifecycle and no applicant binding

The system SHALL record printed page sets in `omr_blank_instances` (one row per set, unique ≥128-bit instance code, unique short checksummed display code, monotonic per-version `page_set_no` that is never reused) and per-page rows in `omr_blank_instance_pages` (page number, QR payload hash, signing key id, print artifact hash, page status, captured page reference to `omr_capture_sheet_pages`). Neither table SHALL contain any applicant foreign key. Set status SHALL transition `printed → captured | superseded | void`; all three non-printed states SHALL be terminal, and `void` SHALL NOT be permitted after `captured` or `superseded`. A set SHALL become `printed` only when the complete page set rendered; failed or partial renders SHALL never mark a set printed. A `printed` set SHALL remain `printed` while partially captured, with page progress derived from page rows, and SHALL become `captured` only when ALL required pages are captured. Superseding a partially captured set SHALL require explicit whole-set replacement with audit, and old page captures SHALL remain evidence. Capture registration SHALL return typed issues for duplicate capture, missing or mixed pages, tamper, template mismatch, and superseded instances, while marker registration remains the recognition authority. DB CHECK constraints SHALL enforce status/page/page-count values and unique display codes, and terminal lifecycle transitions SHALL be enforced in the actions and covered by tests.

#### Scenario: Completed print batch creates set and page rows
- **WHEN** a blank-print batch completes for a template version
- **THEN** one `omr_blank_instances` row exists per printed page set with status `printed`, every page of the set has a `printed` page row, and page-set numbers are monotonic and never reused

#### Scenario: Partial render never prints a set
- **WHEN** one page of a page set fails to render
- **THEN** the failed page has no `printed` row, the set does not become `printed`, and the batch completes with partial status listing the failed page and its typed error

#### Scenario: Partial capture keeps the set printed until complete
- **WHEN** some but not all pages of a printed set are captured
- **THEN** the set remains `printed`, page rows show per-page `captured` status, and the set becomes `captured` only when all required pages are captured

#### Scenario: Duplicate and missing-page capture are typed
- **WHEN** a second sheet registers against an already-`captured` instance, or a set is missing page rows
- **THEN** registration returns `duplicate_instance` or `page_missing_from_set` respectively, and no duplicate capture is recorded

#### Scenario: Replacement supersedes the old page set
- **WHEN** staff performs an explicit, audited whole-set replacement
- **THEN** a new page set with the next page-set number is created, the previous set becomes `superseded` with a `superseded_by` link across all its pages, and prior page captures remain evidence

#### Scenario: Void follows only printed
- **WHEN** staff attempts to void a set that is `captured` or `superseded`
- **THEN** the void action is refused with a typed lifecycle error

#### Scenario: Tamper and template mismatch are typed
- **WHEN** a sheet scans with a valid signature but an instance row that is missing or void, or with a different template version
- **THEN** registration returns `tamper_detected` or `template_mismatch` respectively, and no capture is silently recorded

#### Scenario: Constraints reject invalid rows
- **WHEN** a write violates a stage, status, page_no, page_count, exactly-one-owner, or unique-display-code constraint, or a terminal transition
- **THEN** the write is rejected by the constraint and/or action with a typed error and the database remains consistent

### Requirement: Blank printing SHALL chunk at high volume with idempotent retries, per-page partial failure, and manifest downloads

Blank printing SHALL process high-volume requests in chunks with a per-item and per-page manifest and statuses, and SHALL preserve page order in any chunk download or ZIP artifact. Retrying a failed chunk SHALL be idempotent from pinned inputs and MUST NOT duplicate set or page rows. A failed instance SHALL produce no `printed` status, while successful instances SHALL remain downloadable.

#### Scenario: Large print request chunks with progress
- **WHEN** staff requests 500 blank instances
- **THEN** the batch renders in chunks of 100 with progress counters, successful sets receive one set row plus one page row per page, and chunk manifests preserve page order for download/ZIP

#### Scenario: Retry does not duplicate
- **WHEN** a chunk fails and staff retries it with the same idempotency key
- **THEN** the retry resumes or completes the same set and page rows without creating duplicates

#### Scenario: Failed instance is not printed but others download
- **WHEN** one instance in a chunk fails to render
- **THEN** that instance has no `printed` status, the batch finishes with partial status naming the failed instance and its typed error, and the successful instances remain downloadable

### Requirement: Manual damaged-QR recovery SHALL be an explicit audited fallback that never overrides a bad signature

When a QR payload is PRESENT but its signature or key is invalid, registration SHALL fail hard with `qr_signature_invalid`/`qr_key_unknown`, and manual display-code entry SHALL NOT override that failure. When the payload cannot be DECODED or is ABSENT, capability-gated staff SHALL be able to enter the unique checksummed display code; the server SHALL resolve the set, page, and template from the database, SHALL require explicit staff confirmation, SHALL record `instance_resolved_manually` with an audit event, and SHALL keep recognition blocked until confirmed. Manual recovery is an explicit audited fallback, NOT signature verification — there is no payload to verify when the QR is unreadable.

#### Scenario: Present-but-invalid payload is a hard error
- **WHEN** a sheet carries a QR whose payload decodes but fails signature or key verification, and staff attempts manual display-code entry
- **THEN** registration fails with the underlying `qr_signature_invalid`/`qr_key_unknown` error and the manual entry does not override it

#### Scenario: Undecodable QR resolves via display code with confirmation
- **WHEN** staff enters a display code for an undecodable or absent QR and confirms the resolved instance
- **THEN** the system resolves the set/page/template from the database, records `instance_resolved_manually` with the actor, and recognition remains blocked until the confirmation completes

### Requirement: Mapping SHALL use a native Svelte SVG scene with canonical-pixel coordinates and constrained editing

Staff mapping SHALL run in a native Svelte SVG scene over the canonical raster with native pointer events and SHALL NOT use Konva or Fabric, on tablet/desktop widths (phone view-only). The scene viewBox and all stored coordinates SHALL be canonical pixels, converted from pointer events through the inverse CTM, with mm derived for display only. The editor SHALL support overlay box drag/resize with 4px snap, OMR block/grid creation, and per-row uniform structural adjustment. Individual bubbles SHALL be inspect-only. The editor SHALL implement keyboard movement (1 px, Shift+Arrow 10 px), touch interaction with adequate hit targets, undo/redo, debounced autosave with draft `lock_version` conflict detection, and keyboard/ARIA accessibility.

#### Scenario: Scene coordinates are canonical pixels
- **WHEN** staff drags a block and reads the inspector
- **THEN** stored and communicated coordinates are canonical pixels from the inverse CTM, and the inspector derives mm via `px × 25.4 / 300` for display

#### Scenario: Bubble inspection is read-only
- **WHEN** staff selects a bubble in the mapping editor
- **THEN** the inspector shows page, block, row, option, pixel rect, and normalized region, and the bubble cannot be moved or resized

#### Scenario: Per-row adjustment preserves row uniformity
- **WHEN** staff adjusts row pitch, option pitch, or bubble diameter for one row
- **THEN** every bubble in that row updates uniformly and no individual bubble geometry is created

#### Scenario: Autosave conflict is surfaced
- **WHEN** the draft's stored `lock_version` changed since the editor loaded
- **THEN** autosave reports `concurrency_conflict`, the editor shows a stale-draft banner, and no client geometry is silently overwritten

#### Scenario: Keyboard and touch contracts hold
- **WHEN** staff uses keyboard arrows, Shift+Arrow, or touch drag on an overlay box
- **THEN** movement follows the documented 1 px / 10 px / 4px-snap contract with visible feedback and accessible labels

### Requirement: Mapping validation SHALL enforce regular geometry with explicit splitting

Mapping validation SHALL enforce unique contiguous question labels, supported regular option sets (v1 MCQ4/MCQ5/int), no duplicate/overlap/out-of-bounds regions, no marker/content/identity/header collisions, minimum physical bubble diameter (≥4.2 mm) and option edge gap, and source/page-count parity. Irregular option spacing SHALL be unsupported in v1. Overfull rows and irregular option rows SHALL be BLOCKING (`overfull_row`, `irregular_options`); the validator SHALL NEVER apply a split automatically — staff SHALL explicitly split the block into one-label regular blocks, preview the result, and only then SHALL the validator recheck.

#### Scenario: Under-sized bubbles block save
- **WHEN** a mapping row uses a bubble diameter below 4.2 mm
- **THEN** save fails with `bubble_too_small` and the offending row is named

#### Scenario: Collisions are precise
- **WHEN** a block overlaps the marker zone, content zone, or another block
- **THEN** save fails with a typed collision error naming both regions

#### Scenario: Overfull row blocks until explicit split
- **WHEN** a row's option span exceeds its column band
- **THEN** save fails with `overfull_row`, the validator never rewrites the geometry automatically, and save succeeds only after staff explicitly splits the block into one-label regular blocks, previews, and re-validates

### Requirement: fieldBlocks SHALL remain the recognition authority with hash-invalidation and read-only compiled versions

The saved mapping SHALL emit `field_blocks` in the OMRChecker shape. The recognition algorithm and the `fieldBlocks` contract SHALL remain pinned and unchanged; the compiler/bundle asset manifest and the worker request/response envelope MAY extend to carry canonical assets, QR decode, and item evidence without altering recognition semantics. Any source, composition, or overlay change SHALL invalidate the stored mapping and all verification hashes. Compiled and activated versions SHALL be read-only, and the previously active version SHALL remain live until the replacement activation commits.

#### Scenario: Mapping feeds the pinned bundle path
- **WHEN** a canonical mapping is compiled into a native bundle
- **THEN** the bundle contains the same `fieldBlocks` shape the worker already consumes, and the recognition algorithm and `fieldBlocks` contract are unchanged

#### Scenario: Source change invalidates mapping and verification
- **WHEN** the source or composition of a mapped draft changes
- **THEN** the mapping is cleared and verification hashes are invalidated with `stale_mapping` / `verification_invalidated`, requiring re-mapping and re-verification

#### Scenario: Compiled versions are read-only
- **WHEN** any edit attempts to mutate a compiled or activated version
- **THEN** the mutation is refused and the version's bundle, PDF, and manifest remain byte-identical

### Requirement: One server materialization SHALL bind editor intent, print artifacts, native geometry, markers, and engine preview

Before Question Bubbles, the system SHALL normalize the editable draft into one server-owned canonical sheet definition and deterministically materialize one candidate artifact set containing the exact 300-PPI page PNG, exact-size PDF, non-blank reference page, selected marker asset and inset geometry, native `template.json`/`config.json`, and activation-derived review manifest. Candidate profiles MAY use explicitly marked provisional geometry for draft preview; compile/activation SHALL still require evidence-qualified geometry. The browser SHALL NOT be a print or recognition geometry authority. Compile SHALL promote the verified candidate bytes without recalculating geometry; the immutable native bundle SHALL become runtime recognition authority.

#### Scenario: Entering Question Bubbles crosses the accuracy boundary
- **WHEN** staff continues from Sheet Designer to Question Bubbles
- **THEN** the server materializes the candidate, loads it through the pinned OMRChecker template path, expands native bubbles, runs the clean page through the existing `/v1/layout-verification` seam, and returns the canonical page plus engine overlay or a typed blocking error

#### Scenario: Stage 3 never redraws the sheet
- **WHEN** Question Bubbles displays a materialized candidate
- **THEN** its underlay is the server-rendered canonical page and its only client-drawn elements are selection/mapping guides derived from native expanded regions

#### Scenario: Printable artifact exists before mapping
- **WHEN** staff explicitly opens Print Preview after Sheet Designer or completes canonical composition for HTML, DOCX, PDF, image, or preset input
- **THEN** the materializer produces the full-paper raster/PDF, Question Bubbles can consume it, and the browser DOM or original source file is not treated as the printable authority

#### Scenario: Unchanged transition reuses the candidate
- **WHEN** staff enters Question Bubbles after a passing Print Preview without changing source, components, mapping, overlays, marker profile, or insets
- **THEN** navigation-only state is saved without invalidating the candidate and the exact existing artifact/hash is reused without another materialization request

#### Scenario: Question Bubbles separates paper and marker-frame diagnostics
- **WHEN** staff switches among Print Sheet, Engine Aligned, and Engine Overlay
- **THEN** the full printable paper remains the base, aligned/overlay bytes are placed only inside the declared marker frame, the QR reservation remains visible, and duplicate mapping guides are hidden on Engine Overlay

#### Scenario: Printable changes invalidate every downstream view
- **WHEN** staff changes any source, visual component, field geometry, overlay, marker profile, or inset after preview
- **THEN** the prior printable candidate and worker diagnostics are marked stale and Question Bubbles requires one new materialization/verification before editing continues

#### Scenario: Visual labels cannot appear only after transition
- **WHEN** a section header or other static label is enabled, disabled, or edited
- **THEN** that explicit property is consumed by the server print renderer and shown identically in the canonical Stage-3 underlay, PDF, and reference page

#### Scenario: Marker and page coordinates share one frame
- **WHEN** a qualified marker profile is selected
- **THEN** the same asset hash, physical size, quiet zone, and insets are rendered into the page, carried in the bundle, and used by `CropOnMarkers`, while native field origins and gaps are expressed in the returned marker-center `pageDimensions` frame

#### Scenario: Compile promotes verified bytes
- **WHEN** a digitally verified candidate is compiled
- **THEN** the version-owned PNG/PDF/reference/template/config/marker bytes and hashes equal the verified candidate artifact set, and any changed byte requires re-materialization and re-verification

### Requirement: Test capture SHALL provide the worker-produced aligned page and per-item evidence driven by the declared option set

The grading Test capture diagnostic SHALL accept an uploaded photo/scan only against a compiled immutable version. Canonical Stage 3 method captures MAY run against a candidate draft for rehearsal or a compiled version for final qualification, but candidate results SHALL remain non-qualifying. Both paths SHALL retain the upload as forensic input, default the proof UI to OMRChecker's returned clean aligned raster, provide the separate engine `draw_template_layout` overlay, and show interactive per-item/row evidence driven by the DECLARED OPTION SET (A–D for MCQ4, A–E for MCQ5, 0–9 for int): option circles and rectangles, crops, bubble means, threshold delta and status, field-block shifts, and marker matches. The result SHALL carry input, mapping, bundle, engine, patch, and aligned-image hashes. The diagnostic SHALL be read-only and SHALL provide a `Return to mapping and select row` path. Thresholds SHALL remain `Unqualified` until physical calibration; the uploaded source image SHALL never be presented as normalized proof.

#### Scenario: Per-item evidence matches the declared option set
- **WHEN** staff runs Test capture on a photo of the printed sheet and selects a row with four options
- **THEN** the panel shows A/B/C/D crops, rects, means, threshold status, and shift markers for that row, all read-only, with source/mapping/bundle hashes, and five-option or ten-option rows use their declared A–E or 0–9 sets

#### Scenario: Return-to-row selects the investigated row
- **WHEN** staff activates `Return to mapping and select row` from an evidence row
- **THEN** the mapping editor opens with that row selected and no geometry or score state is mutated

#### Scenario: Thresholds stay unqualified
- **WHEN** Test capture evidence shows per-bubble means and threshold deltas before calibration
- **THEN** the panel labels thresholds `Unqualified` and never presents them as accepted recognition truth

### Requirement: Activation SHALL require draft-scoped digital proof, a no-go matrix, and version-scoped physical qualification

Digital verification SHALL run on the draft candidate artifact set and SHALL be required before compile. The digital proof SHALL start from the candidate's final composed exact-size PDF, programmatically shade a deterministic declared answer vector derived from mapped labels (a paired booklet SHALL NOT be required for template proof), use a separate signed calibration-purpose QR and display code for verification, and SHALL shade a deterministic identity ONLY when a mapped identity grid exists — no fabricated identity field otherwise. The signed blank-instance QR SHALL be injected only by a real print job. Booklet compatibility with an answer key SHALL be tested separately when a pairing exists. Every clean/perspective/rotation/light/blur/glare/low-resolution/partial/missing-marker/wrong-marker/wrong-instance/superseded/duplicate/multipage-order variant SHALL execute through the real pinned `/v1/layout-verification` worker seam; expected outcomes are assertions and SHALL NOT be copied into actual outcomes without execution. Compile SHALL byte-promote the passing candidate, then repeat a hash-parity smoke against the frozen PDF and bundle. Physical qualification SHALL run against that compiled version, bind evidence to the template version, canonical renderer version, and marker profile, and SHALL record printer identity, device, paper, measured output, and per-variant outcomes; it SHALL gate `physical_qualified` without claiming to enforce external printer settings. Activation SHALL NEVER occur without genuine physical evidence.

#### Scenario: Digital proof is draft-scoped and booklet-independent
- **WHEN** staff runs digital verification on a draft with no paired booklet
- **THEN** the proof raster derives from the draft's composed exact-size PDF with a deterministic declared answer vector from mapped labels and a separate signed calibration-purpose QR; the blank-instance QR is not injected until a real print job

#### Scenario: Identity shading requires a mapped identity grid
- **WHEN** a template has no mapped identity grid
- **THEN** the digital proof adds no identity field and never fabricates one

#### Scenario: No-go variant fails loudly
- **WHEN** a missing-marker or wrong-instance variant is processed in the matrix
- **THEN** the matrix records the typed failure for that variant and compile/activation stays blocked

#### Scenario: Post-compile proof repeats as hash parity
- **WHEN** the digital proof re-runs against the compiled version
- **THEN** it asserts only hash parity of repeated identical runs, never cross-path byte equality

#### Scenario: Physical evidence is required and version-bound
- **WHEN** a version has digital verification but no physical qualification evidence against the compiled version
- **THEN** activation fails with `physical_evidence_missing` and the version remains compiled/unactivated

#### Scenario: Fabricated physical evidence never activates
- **WHEN** an activation is attempted without genuine recorded physical qualification evidence bound to the compiled version, renderer, and marker profile
- **THEN** activation is refused, and seeded demo data cannot fabricate `physical_qualified` for supplier templates

#### Scenario: Qualification evidence gates the swap
- **WHEN** physical qualification records renderer, marker profile, printer, device, paper, and measured-output evidence with passing variants
- **THEN** activation proceeds, the version becomes `active`, and the previous active version is retired

### Requirement: Digital and physical verification SHALL consume one deterministic proof plan

The system SHALL derive a versioned `OmrProofPlan` from target artifact/native hash, purpose, method, and plan version. The plan SHALL own the method-bound expected label→value vector, per-page instructions, challenge code/hash, and optional calibration-number marks only when an identity grid exists. Digital proof and the required `pre_shaded` / `hand_shaded` methods SHALL consume the same plan interface. Historical/internal `quick_rehearsal` and `full_qualification` modes MAY remain as plan metadata but SHALL NOT be user-facing method choices. Repeating the same inputs SHALL reproduce the same plan; requesting another challenge SHALL create a new auditable plan rather than silently randomizing. A paired booklet SHALL NOT be required for template verification and SHALL remain the separate score-key authority.

#### Scenario: Repeated method plan is deterministic
- **WHEN** the same target hash, method, purpose, and plan version are planned twice
- **THEN** expected vector, instructions, challenge code, and plan hash are identical

#### Scenario: Pre-shaded plan covers every mapped label
- **WHEN** staff creates a `pre_shaded` plan
- **THEN** every expanded native field label has exactly one declared expected value, every declared option column is exercised, every page is represented, and no applicant identity is fabricated

#### Scenario: Hand-shaded plan covers its declared sample
- **WHEN** staff creates a `hand_shaded` plan
- **THEN** the plan contains the deterministic first/middle/last sample for each of six sections, option-balanced A/B/C/D values, deterministic calibration marks, every required page, and no fabricated applicant identity

#### Scenario: Candidate physical rehearsal cannot qualify
- **WHEN** a candidate or draft target passes either physical method, or both methods, during rehearsal
- **THEN** the result is labeled rehearsal-only and cannot satisfy physical qualification or activation

### Requirement: Template verification SHALL expose durable truthful progress and retry

Digital and physical verification SHALL run through durable `omr_template_verification_runs` with exactly one draft candidate OR compiled version target, idempotent start, optimistic run version, persisted phase/progress, safe error, hashes, actor, and timestamps. Allowed phases SHALL be `queued|preparing_proof|clean_recovery|variant_matrix|awaiting_print|awaiting_capture|analyzing_capture|needs_review|passed|failed`. POST SHALL return `202`; status polling SHALL report only completed real work, current phase/variant, and recoverable next action. A stale target hash SHALL fail closed; retry SHALL create the next attempt against the same pinned plan or an explicitly new challenge.

#### Scenario: Progress reports real phases
- **WHEN** a verification job completes proof generation and starts the third matrix variant
- **THEN** status reports `variant_matrix`, actual completed/total counts, and the current variant without timer-derived percentage

#### Scenario: Worker interruption is recoverable
- **WHEN** the worker times out or becomes unavailable
- **THEN** the run records a typed safe failure/retry state, preserves completed evidence, and never reports passed

#### Scenario: Target changes during run
- **WHEN** mapping, artifact, native bundle, or marker-profile hashes change while a run is active
- **THEN** completion is rejected as stale and cannot move the draft/version gate

### Requirement: Physical challenge packs SHALL bind print, instructions, capture, and expected recovery

The system SHALL create immutable method-bound challenge records for `pre_shaded` and `hand_shaded`, bound to target hashes and proof-plan hash. A challenge SHALL persist its immutable method, method-bound plan/artifacts, exact printable sheet, signed calibration-instance QR/display code, and expected-vector hash; the `hand_shaded` method SHALL also provide separate concise **Shading instructions**. Camera and upload SHALL use one capture interface and the same diagnostic runner. Capture evidence SHALL retain forensic input, clean aligned raster, separate recognition overlay, gates, marker matches, shifts, declared-option item/ID crops, means/threshold state, detected vector, and exact comparison summary. Candidate challenges MAY rehearse but SHALL NOT qualify; final qualification SHALL require the exact compiled version with both required methods.

Historical/internal `quick|full` challenge modes and `quick_rehearsal|full_qualification` run-purpose values MAY remain on compatibility rows, but SHALL NOT be user-facing method choices and SHALL NOT replace the method binding.

#### Scenario: Staff prepares the two method challenges
- **WHEN** staff opens the Physical tests stage
- **THEN** the UI exposes exactly `Pre-shaded test` and `Hand-shaded test`; each has its method-bound printable artifact, the hand method has separate `Shading instructions`, and each print surface shows `Print at 100% / Actual Size — do not fit`; challenge ids, hashes, and internal modes remain under `Technical details`

#### Scenario: Camera and upload share evidence
- **WHEN** equivalent challenge captures arrive from device camera and uploaded image for the same method and page
- **THEN** both produce the same normalized diagnostic-evidence shape and gates without cross-method reassignment

#### Scenario: Qualification is derived from both methods
- **WHEN** a compiled run has exact vector recovery, passing registration/dimension/shift gates for every required page of both methods, a qualified profile, and recorded printer/device/paper/measurements
- **THEN** physical qualification may be recorded from stored evidence without a manual “matrix passed” checkbox

### Requirement: Canonical compile and grading review SHALL share one template-owned geometry projection

Native review manifest SHALL be projected idempotently into version-owned pages, areas, questions, and declared-option regions by one `OmrTemplateGeometryProjector` used by canonical and predecessor activation paths. Correct answers SHALL remain booklet-version owned. `OmrReviewGeometryQuery` SHALL merge template geometry with the pinned booklet key by validated semantic area/question coverage. Grading review SHALL NOT depend on optional `bookletQuestion.templateQuestion` links to obtain regions/options. Missing, duplicate, or mismatched geometry/key coverage SHALL block pairing/analysis with a typed error rather than rendering full-page fallback crops.

#### Scenario: Canonical version supplies scanner geometry
- **WHEN** a canonical version compiles and is paired to a compatible booklet
- **THEN** grading review receives exact page/question/option regions for every paired item and the correct option from the booklet

#### Scenario: Projection is idempotent
- **WHEN** projection is retried with identical version and manifest hash
- **THEN** no duplicate pages/areas/questions/options are created and the projection hash remains identical

#### Scenario: Per-item scanner crop uses aligned geometry
- **WHEN** a real capture reaches review
- **THEN** each item crop uses the clean aligned image and template-owned normalized question/option regions, while detected observation and booklet correctness remain separate fields

### Requirement: Diagnostic evidence presentation SHALL be shared without sharing workflow authority

Canonical verification, template Test Capture, and grading review SHALL consume one normalized `OmrDiagnosticEvidence` and one shared evidence panel for captured/aligned/overlay tabs, gates, problems filter, per-item/ID crops, expected/detected values, means, threshold status, shifts, hashes, and return link. Camera/upload input MAY also be shared. The shared module SHALL be read-only and SHALL NOT own grading sessions, applicant binding, batch state, answer keys, score writes, qualification decisions, or activation commands.

#### Scenario: Same evidence renders in builder and scanner
- **WHEN** builder challenge and grading capture provide equivalent normalized evidence
- **THEN** the shared panel renders the same gate, raster, and item-evidence semantics while each caller retains its own workflow actions

#### Scenario: Builder evidence cannot write scores
- **WHEN** staff reviews builder diagnostic evidence
- **THEN** no applicant, booklet answer key, score proposal, or grading mutation interface is exposed

### Requirement: Scanner template identification SHALL use signed instance identity and pinned pairing

For canonical printed sheets, capture SHALL resolve signed blank-instance QR to immutable template version/page set before recognition; the active capture batch SHALL provide the pinned template–booklet pair and answer-key version. The scanner SHALL load internal native geometry automatically and SHALL NOT ask staff to select or download `template.json`, nor guess template identity from appearance. Absent/unreadable QR SHALL enter audited manual recovery; a present-invalid signature or template/page mismatch SHALL hard-fail.

#### Scenario: Signed QR resolves template
- **WHEN** a captured page contains a valid registered blank-instance QR
- **THEN** capture binds the matching immutable template version/page and verifies it matches the batch pair before OMR analysis

#### Scenario: Invalid signed QR cannot be overridden
- **WHEN** QR is present but forged, unknown, or bound to another template/page set
- **THEN** recognition is blocked with a typed tamper/mismatch issue and manual recovery cannot override it

### Requirement: Canonical authoring SHALL enforce security, audit, and operational controls

Source ingestion SHALL validate MIME against magic bytes, enforce upload/page/memory/time/concurrency limits and bounded pixel budgets (per-page and per-job) plus physical custom-size bounds, sanitize HTML with a RESEARCHED/PINNED server-side allowlist sanitizer (CSS property filtering, remote-off, dynamic-token rejection, deterministic output), reject encrypted PDFs and macro-bearing DOCX, normalize image EXIF and accept no-profile/sRGB while converting non-sRGB ICC profiles ONLY through a researched deterministic pipeline or rejecting with `image_icc_unsupported`, flatten transparency, and require a minimum effective DPI (≥150 for 4.2 mm bubbles). Assets SHALL store privately with SHA-256 provenance; garbage collection SHALL remove ONLY unreferenced draft/temp artifacts and never version-owned provenance assets. Every new action SHALL require the `guidance.scoring.omr` capability and SHALL write an audit event. Diagnostics SHALL be staff-only. Mutating actions SHALL require idempotency keys. The server-side QR renderer used by the print queue SHALL be a researched, pinned, maintained dependency with deterministic SVG/PNG output, fixed ECC and quiet zone, vetted license/security/version, and no network calls at render time; the client `qrcode` package SHALL NOT be treated as sufficient for PHP queue rendering, and the research task SHALL be completed before QR rendering implementation tasks begin.

#### Scenario: Pixel budget or resolution is exceeded
- **WHEN** an image source exceeds the per-page or per-job pixel budget, violates physical paper bounds, or yields an effective DPI below 150
- **THEN** ingestion fails with `pixel_budget_exceeded`, `paper_out_of_bounds`, or `insufficient_resolution` and a corrective message

#### Scenario: Unsupported ICC profile is rejected or converted deterministically
- **WHEN** an image carries a non-sRGB ICC profile and no researched deterministic conversion pipeline is pinned
- **THEN** ingestion fails with `image_icc_unsupported` rather than promising an unsupported conversion, and no conversion runs

#### Scenario: Server-side QR rendering is pinned before printing
- **WHEN** the print queue renders blank-instance pages
- **THEN** the QR is rendered server-side by a researched, pinned, maintained renderer with deterministic output and no network calls, and the research task is recorded as complete in project documentation before QR rendering tasks begin

#### Scenario: Unauthorized action is denied and unobservable
- **WHEN** a staff member without `guidance.scoring.omr` calls an ingest, confirm, compose, map, verify, compile, activate, print, supersede, void, manual-resolve, qualify, or registration route
- **THEN** the route denies access without existence leakage and records no state change

#### Scenario: Every new action is audited
- **WHEN** a draft create, ingest, confirm, compose, overlay save, mapping save, marker-profile selection or qualification, digital verification, compile, physical qualification, activation, blank print, supersede, void, manual resolution, or capture registration succeeds
- **THEN** an audit event records actor, artifact, action, and relevant hashes

#### Scenario: Orphan draft and temp assets are collected without touching provenance
- **WHEN** a scheduled GC pass finds unreferenced draft-owned or temporary canonical assets past their TTL
- **THEN** they are deleted and the cleanup is recorded, while version-owned provenance assets are never collected

### Requirement: The authoring UX SHALL be staged with explicit per-screen states and microcopy

The authoring flow SHALL present stages Start, Convert/inspect, Prepare page, Overlay, Map, Digital verify, Compile, Physical qualify/Activate, and Post-activation blank print in one workflow shell, with stages 1–7 draft-scoped and the shell pivoting to the compiled template version for stages 8–9 after compile. Compile SHALL be blocked until mapping, a qualified marker profile, and digital verification pass; Physical qualify/Activate SHALL be blocked until compile; Blank print SHALL be disabled until the version is `active`. Every screen SHALL define loading, empty, error, blocked, conflict, success, and recovery states with corrective microcopy, primary and blocked CTAs, progress/cancel, back navigation, unsaved-change guards, focus management, and responsive behavior (phone view-only; editor requires ≥1024 px). Every print surface SHALL show the actual-size instruction and warning.

#### Scenario: Stage gates block forward progress
- **WHEN** a stage's required gate has not passed
- **THEN** the UI shows the blocked state with the missing gate and a corrective action, and the next stage is not reachable

#### Scenario: Compile and physical stages enforce sequencing
- **WHEN** a draft is not digitally verified or has no qualified marker profile, or a version has no compiled artifact
- **THEN** the Compile stage (for the draft) or Physical qualify/Activate stage (for the version) shows the blocked state and cannot be entered

#### Scenario: Unsaved mapping guards navigation
- **WHEN** staff navigates away with a pending autosave
- **THEN** the UI warns before leaving and keeps the pending save state visible

#### Scenario: Phone is view-only
- **WHEN** a phone-width viewport opens the mapping editor
- **THEN** the editor is read-only with an explicit open-on-tablet message, while earlier stages remain viewable

#### Scenario: Blank print stays disabled until active
- **WHEN** a compiled version is not yet `active`
- **THEN** the Blank print stage is disabled with a `No active compiled version` blocked state, and it enables only after activation commits

### Requirement: Migration SHALL retain the solver and old builder until semantic parity, then remove cleanly

The current layout solver SHALL be retained as the preset adapter. The old template builder SHALL remain live until a semantic parity checklist passes, then SHALL be hidden and removed in a clean cut with no dual builder and no re-export shims. Parity SHALL be semantic, using normalized transforms from actual page dimensions: same pages, labels, and options; physical centers and regions within a declared tolerance; normalized review regions within tolerance; deterministic recognition exactness; and a visual-diff threshold. Byte-identical rasters across render paths SHALL NOT be required and SHALL NOT be expected; hash equality SHALL apply only to repeated canonical runs with identical inputs. Historical markerless templates SHALL remain immutable and scan-only.

#### Scenario: Parity checklist gates the cutover
- **WHEN** the semantic parity checklist runs against the profile and seed templates
- **THEN** it passes only if pages, labels, options, physical regions within tolerance, normalized regions, and deterministic recognition outcomes agree, and the old builder is not hidden or removed before that

#### Scenario: Clean cut leaves no dual builder
- **WHEN** the old builder is removed
- **THEN** no old-builder code, aliases, or re-export shims remain and the canonical workflow is the only authoring entry

#### Scenario: Historical markerless templates stay scan-only
- **WHEN** an existing markerless template version is used for capture
- **THEN** it continues through the existing marker-less `CropPage` path unchanged and never gains a canonical marker contract

#### Scenario: Parity-phase rollback is a flag flip
- **WHEN** a regression appears during the parity phase
- **THEN** flipping the `omr.canonical.enabled` flag off restores the previous route and old builder without dropping any canonical data

#### Scenario: Post-cutover rollback is a forward-compatible deployment rollback
- **WHEN** a regression appears after the old builder is deleted
- **THEN** rollback deploys the previous application release while KEEPING all additive canonical tables and data, and the schema down-migrations are never used as an operational rollback because they destroy drafts, assets, and instances without restoring deleted code

#### Scenario: Down migrations are test/dev teardown only
- **WHEN** a developer runs the additive migrations' `down()` in a clean test or development environment
- **THEN** the tables drop with an explicit data-loss warning and no production data is affected


## 36. Stage 3 dual physical assurance and evidence review (PENDING IMPLEMENTATION)

The requirements in this section are new implementation work. They SHALL be implemented without changing the pinned recognition algorithm, `fieldBlocks` contract, marker-profile calibration workflow, scoring authority, or existing CSRF, idempotency, lock, and audit seams.

### Requirement: 36.1 Stage 3 SHALL require two method-bound physical tests

The Verification & Test Capture flow SHALL expose the five persisted checkpoints in this order: `Digital check → Physical tests → Capture → Evidence review → Qualification readiness`. Physical tests SHALL contain exactly two required method cards with method ids `pre_shaded` and `hand_shaded`, displayed as `Pre-shaded test` and `Hand-shaded test`. Both methods SHALL be completed for every required page before Qualification readiness can pass, and the methods MAY be completed in either order. Each method SHALL own its `method_state` and attempts; an operation on one method SHALL NOT advance, reset, overwrite, or select evidence for the other method. Each method state SHALL use only `not_started → challenge_ready → awaiting_capture → analyzing → needs_review|passed|failed`. A method SHALL be `passed` only when every required page has a selected passing attempt.

The additive persistence shape is fixed: the existing `omr_template_verification_runs` row remains the overall durable authority and derives its summary from child rows; add `omr_template_verification_methods` with unique `(run_id, method)` and method state, plan/challenge/page summary, and version; add `omr_template_verification_method_pages` with unique `(method_id, page_no)`, required flag, `selected_attempt_id`, page state, and version; extend `omr_physical_challenges` with immutable `method` and method-bound plan/artifacts; extend `omr_template_verification_captures` with `method`, `attempt_no`, `attempt_state`, orientation, and measurement fields plus unique `(run_id, method, page_no, attempt_no)`; and add `omr_template_verification_item_evidence` with unique `(capture_id, item_label)` rows, inline option evidence, and private crop references. No alternate columns-only or `omr_physical_test_methods` shape is permitted. The UI summary labels `pending|printed|captured|passed|failed` are projections only and are not a second persisted progression authority.

The two method cards SHALL render as two columns on desktop and SHALL stack vertically on narrow widths; each card SHALL keep its own capture status and attempts in both layouts.

#### Scenario: Both physical methods complete in the displayed order
- **GIVEN** a digitally verified candidate with two required physical methods and all required pages
- **WHEN** staff completes the `Pre-shaded test`, then the `Hand-shaded test`, and selects a passing attempt for every page
- **THEN** each method reaches `passed`, Qualification readiness becomes available, and the evidence shows the two method labels separately

#### Scenario: Both physical methods complete in the reverse order
- **GIVEN** a digitally verified target whose methods are `not_started`
- **WHEN** staff completes the `Hand-shaded test` before the `Pre-shaded test`
- **THEN** the hand-shaded method reaches its own `passed` state, the pre-shaded method remains independently addressable, and qualification remains blocked until the pre-shaded method also passes

#### Scenario: One method cannot satisfy the two-method gate
- **GIVEN** a target with a passing pre-shaded method and a hand-shaded method in `needs_review`
- **WHEN** staff opens Qualification readiness
- **THEN** readiness stays blocked, identifies `Hand-shaded test` as the next required action, and does not treat the pre-shaded result as both methods

#### Scenario: Refresh resumes method-owned state
- **GIVEN** a run with a persisted hand-shaded challenge and an analyzing pre-shaded attempt
- **WHEN** staff refreshes the page or signs in again
- **THEN** the server restores both method states, the active attempt and available evidence, without restarting, duplicating, or changing the other method

#### Scenario: Method and page rows enforce the locked selection boundary
- **GIVEN** a run has one `pre_shaded` method row and one `hand_shaded` method row with required page rows
- **WHEN** a write duplicates a run+method, duplicates a method+page, or points `selected_attempt_id` to a different method/page or a non-`passed` attempt
- **THEN** the database/action boundary rejects the write and the run summary remains derived from valid method rows

#### Scenario: Capture and item evidence retain the method boundary
- **GIVEN** a capture is submitted for one method and page
- **WHEN** the capture and its item evidence are persisted
- **THEN** the capture has a unique run+method+page+attempt identity and one item-evidence row per item with inline declared options and private crop references; no applicant or score foreign key is created

### Requirement: 36.2 The two methods SHALL have distinct physical purposes and deterministic challenge guides

The `Pre-shaded test` SHALL render a challenge in which the system fills every mapped answer in the declared option set; staff SHALL print it at actual size and capture it. Its evidence SHALL cover printer, paper, camera/scanner, four-marker `CropOnMarkers`, alignment, and full-position recognition. The `Hand-shaded test` SHALL render a blank challenge sheet carrying a signed calibration-purpose QR plus a separate concise `Shading instructions` guide; staff SHALL manually shade the guide's distributed sample. The default hand-shaded pattern SHALL select the first, middle, and last item of each of six sections (18 answer marks), SHALL balance A/B/C/D so option counts differ by no more than one, and SHALL include deterministic calibration marks (calibration-number marks only when a mapped calibration-number grid exists; never a fabricated identity field). The guide SHALL record the selected medium as `HB/#2 pencil` or `dark black pen`; an unrecorded or unsupported medium SHALL not be treated as a passing physical result. The sample, expected vector, guide copy, and calibration marks SHALL be deterministic and target-bound by the target identity/hash and plan version. If no calibration-number grid is mapped, the guide SHALL say so and SHALL NOT fabricate an identity field.

#### Scenario: Pre-shaded test exercises the complete mapped sheet
- **GIVEN** a target with mapped answer labels and a qualified marker profile
- **WHEN** staff opens `Pre-shaded test`
- **THEN** the printable sheet contains a system-filled answer for every mapped label, carries its signed challenge identity, shows `Print at 100% / actual size`, and does not use the hand-shaded guide as the expected vector

#### Scenario: Hand-shaded guide selects the deterministic 18 marks
- **GIVEN** a target with six ordered sections
- **WHEN** staff opens `Hand-shaded test`
- **THEN** `Shading instructions` lists the first, middle, and last item of each section exactly once, contains 18 answer marks plus deterministic calibration marks, balances A/B/C/D within one mark, includes calibration-number marks only when a mapped calibration-number grid exists, and requires recording `HB/#2 pencil` or `dark black pen`

#### Scenario: Repeating a hand-shaded plan is deterministic
- **GIVEN** the same target identity/hash and plan version
- **WHEN** the hand-shaded challenge and guide are generated twice
- **THEN** the selected labels, expected values, calibration marks, guide text, plan hash, and printable bytes are identical; the operator records the selected medium as `HB/#2 pencil` or `dark black pen`

#### Scenario: A target change invalidates the prior guide
- **GIVEN** a hand-shaded guide generated for one target hash
- **WHEN** mapping, canonical artifact, marker profile, or plan version changes before capture
- **THEN** the guide is stale, its evidence cannot be attached to the new target, and staff receives a new target-bound challenge instead of silently reusing the old sample

### Requirement: 36.3 Qualification SHALL distinguish rehearsal, marker-profile readiness, and compiled-template qualification

Candidate and draft runs SHALL be rehearsal-only even when both physical methods pass and SHALL never set `physical_qualified` or activate a version. Marker-profile qualification SHALL remain the separate template-independent calibration-artifact workflow and SHALL never be inferred from a template rehearsal. Compile SHALL still require a `qualified` marker profile, digital verification, and the existing mapping gates. Final template qualification SHALL be post-compile only: it SHALL rerun both physical methods against the immutable compiled version and frozen canonical PDF, require a selected passing attempt for every required page of both methods, require exact recovery and all registration/alignment/recognition gates, and require recorded printer, device, paper, and measured output. Qualification SHALL be derived from immutable evidence and SHALL NOT be set by a checkbox or a client-supplied boolean. The sequencing invariant SHALL remain `digital → marker profile readiness → compile → compiled dual physical tests → qualification → activation`.

#### Scenario: Draft 1 remains rehearsal-only
- **GIVEN** Draft1 is `digital_verified`, uncompiled, and selects a marker profile in `candidate` status
- **WHEN** both physical method rehearsals appear to pass
- **THEN** Draft1 remains uncompiled and cannot satisfy qualification or activation; compile still refuses until the marker profile is qualified

#### Scenario: Candidate rehearsal cannot qualify
- **GIVEN** a candidate/draft target with a passing pre-shaded and hand-shaded rehearsal
- **WHEN** staff requests `physical_qualified` or activation
- **THEN** the request fails with a typed qualification gate such as `candidate_not_qualification_capable` or `physical_evidence_missing`, records no qualification, and leaves the rehearsal evidence intact

#### Scenario: Marker calibration is independent of template rehearsal
- **GIVEN** a marker calibration artifact has not qualified the selected profile
- **WHEN** a template rehearsal passes both methods
- **THEN** the profile remains `candidate`, no template evidence promotes it, and compile refuses with `marker_profile_unqualified`

#### Scenario: Compiled dual tests derive qualification
- **GIVEN** an immutable compiled version uses an already-qualified marker profile and has a passing digital check
- **WHEN** both physical methods are rerun against that exact compiled version and PDF, every required page has exact recovery and passing gates, and printer/device/paper/measurements are recorded
- **THEN** the server derives `physical_qualified`, exposes activation as the next action, and records the version/profile/renderer and physical evidence binding without a qualification checkbox

#### Scenario: Missing one compiled method blocks activation
- **GIVEN** a compiled version with a passing pre-shaded rerun but no selected passing hand-shaded page attempt
- **WHEN** staff requests qualification or activation
- **THEN** the request fails with the missing-method gate, the version remains compiled and inactive, and no active-version swap occurs

### Requirement: 36.4 Capture SHALL use the shared modular analysis pipeline, explicit method binding, and four-way orientation plus four-marker refusal

The challenge, capture submission, attempt, evidence projection, and selected attempt pointer SHALL each carry method identity (`pre_shaded` or `hand_shaded`) and required page identity. The shared `OmrCaptureInput` SHALL be used for camera and upload; the selected method SHALL be explicit in the request and persisted on challenge/capture evidence. A capture for one method SHALL be rejected when its challenge, target, page, or expected vector belongs to the other method.

Post-processing SHALL be composed from deep modules with constructors/dependency injection, typed immutable results/value objects, and typed failures: `OmrCapturePreflight` SHALL enforce only MIME, byte, pixel, and page-count limits; `OmrQuarterTurnNormalizer` SHALL try exactly `0`, `90`, `180`, and `270` degrees in that order and return ordered immutable candidates plus diagnostics without cropping, marker detection, or workflow-state writes; the existing `OmrLayoutVerificationPort` SHALL be the only layout seam and its `CropOnMarkers` adapter SHALL perform registration/alignment only, require all four markers in the required quadrants, and handle small skew or perspective after quarter-turn normalization; and `OmrCaptureAnalysisPipeline` SHALL orchestrate preflight → orientation candidates → layout port → the existing diagnostic/detection runner and return one typed immutable `OmrPreparedCaptureEvidence` without mutating workflow state. `CropOnMarkers` SHALL remain the only crop authority. No interface SHALL be introduced for hypothetical variation and no generic processing framework SHALL be added.

`OmrPhysicalAssuranceCoordinator` SHALL own only method/run/page/attempt transitions, idempotency, locks, audit, and selected-attempt decisions; it SHALL call the analysis interface and SHALL contain no GD, OpenCV, threshold, crop, or marker-detection code. Contract tests SHALL cover the pipeline boundary and both canonical-authoring and grading-scanner callers, proving that both callers consume the same evidence contract while retaining their own workflow authority. The pipeline SHALL NOT use a three-marker fallback, Hough detection, arbitrary-angle search, manual crop, or a new external crop library.

#### Scenario: Camera and upload produce equivalent method-bound evidence
- **GIVEN** a hand-shaded challenge with method `hand_shaded` and a valid signed challenge identity
- **WHEN** equivalent camera and uploaded-image submissions are analyzed for the same page
- **THEN** both use `OmrCaptureInput` and the same injected analysis pipeline, produce the same normalized evidence shape, method binding, orientation attempts, marker gates, and expected/detected comparison semantics, and leave workflow transitions to `OmrPhysicalAssuranceCoordinator`

#### Scenario: Shared pipeline contract holds for both callers
- **GIVEN** canonical-authoring and grading-scanner adapters receive the same target-bound capture fixture
- **WHEN** contract tests invoke the injected `OmrCaptureAnalysisPipeline` through each adapter
- **THEN** both callers receive one typed immutable `OmrPreparedCaptureEvidence` shape and identical preflight/orientation/layout/detection semantics, while only the caller adapters may perform their own state, scoring, review, qualification, or activation actions

#### Scenario: Preflight rejects bounded hostile input before analysis
- **GIVEN** a submitted capture with an unsupported MIME, excessive bytes, excessive pixels, or excessive page count
- **WHEN** `OmrCaptureAnalysisPipeline` invokes `OmrCapturePreflight`
- **THEN** it returns the corresponding typed failure (`unsupported_mime`, `bytes_exceeded`, `pixels_exceeded`, or `pages_exceeded`), invokes no orientation/layout/detection step, and writes no workflow state

#### Scenario: Quarter-turn normalization has one ordered candidate contract
- **GIVEN** a valid capture whose usable page is portrait and requires a quarter-turn
- **WHEN** `OmrQuarterTurnNormalizer` processes it
- **THEN** it tries exactly `[0, 90, 180, 270]` in that order, returns every candidate and diagnostic in that order, and performs no crop, marker detection, or state mutation

#### Scenario: Portrait recovery selects only an all-marker candidate
- **GIVEN** a valid challenge image whose first usable orientation is `90` or `270` degrees and has small skew or perspective
- **WHEN** the pipeline passes the ordered candidates to `CropOnMarkers`
- **THEN** only the candidate with all four valid markers in the required quadrants is accepted, `CropOnMarkers` performs registration/alignment on that candidate, the chosen orientation is recorded by the coordinator, and no arbitrary-angle search is attempted

#### Scenario: Three markers never produce a crop candidate
- **GIVEN** a capture in which only three markers are detected, or a decorative/imported border resembles a marker
- **WHEN** all four orientations are attempted
- **THEN** the analysis returns `marker_missing` or `marker_mismatch`, no crop is accepted, and no Hough, manual, arbitrary-angle, or three-marker fallback is attempted

#### Scenario: A cross-method capture is refused
- **GIVEN** a pre-shaded challenge and an active hand-shaded attempt
- **WHEN** staff submits the pre-shaded image against the hand-shaded challenge or page
- **THEN** the coordinator rejects it with a typed method/target mismatch, stores no passing evidence, and leaves both method states unchanged

#### Scenario: Concurrent method submissions remain isolated
- **GIVEN** one run has independent pre-shaded and hand-shaded challenges
- **WHEN** two staff devices submit captures at the same time
- **THEN** each submission is attached only to its declared method/page, each method's lifecycle and attempt lock is evaluated independently, and neither submission can advance or overwrite the other method

### Requirement: 36.5 Attempts SHALL be append-only, retryable, and selected per method/page

Every submitted physical capture attempt SHALL be retained as a private immutable asset and evidence record, including failed, accidental, and unusable captures. Attempt state SHALL be exactly one of `active|passed|failed|superseded`; no other attempt state SHALL be persisted. A submitted capture that analysis cannot accept SHALL remain a `failed` attempt with a typed safe reason, and any input, aligned, overlay, or evidence assets that were stored SHALL remain retrievable under authorization. Each required method/page SHALL own a `selected_attempt_id` pointer that MAY reference only a retained `passed` attempt for the same method, target, plan, and page. A failed attempt SHALL never be selected and SHALL never block a later selected passing attempt. A newer valid pass MAY be selected explicitly; when it replaces a previously selected pass, the old attempt SHALL transition to `superseded` with an immutable reason, actor, and audit event. Superseded means only that this previously selected passing attempt was replaced by another explicit passing selection; it SHALL NOT be a generic ignore or discard state. After submission, no delete or discard action SHALL remove an attempt from history. Earlier attempts SHALL be shown under `Earlier attempts (N)` with a compact default summary; the default view SHALL not render five or more full attempt cards and SHALL NOT offer `Collapse all`.

#### Scenario: Run31 failure history does not poison a later pass
- **GIVEN** Live Run31 has a first landscape capture that ended `marker_mismatch` and a second portrait capture that passed
- **WHEN** the portrait attempt is explicitly selected for its method/page
- **THEN** Run31 is passed from the selected portrait evidence, the landscape failure remains visible under `Earlier attempts (N)`, and the earlier failure does not poison qualification progression

#### Scenario: Accidental or unusable submission remains a typed failed attempt
- **GIVEN** a submitted camera capture is accidental or cannot be accepted by analysis
- **WHEN** the server completes the capture operation
- **THEN** the attempt is retained as `failed` with a typed safe reason and immutable forensic assets, no action removes it from history, and staff is offered Retry rather than a history-removal control

#### Scenario: Replacement supersedes only an explicitly selected passing attempt
- **GIVEN** a selected passing attempt is replaced by a new `passed` capture for the same method/page
- **WHEN** staff explicitly selects the new passing attempt and supplies the replacement reason
- **THEN** the old attempt transitions to `superseded`, the new attempt becomes the only selected passing pointer, both immutable records remain in history, and the transition is locked and audited

#### Scenario: Retry creates a new attempt without rewriting history
- **GIVEN** a method/page attempt is `failed` because of a capture or worker error
- **WHEN** staff chooses Retry for the same target-bound challenge
- **THEN** the server creates the next attempt number with `active` state and the same plan/target hashes, preserves the prior failure and assets, and never rewrites or deletes the earlier evidence

#### Scenario: Failed attempts never block a later selected pass
- **GIVEN** a method/page has one retained `failed` attempt and a later valid `passed` attempt
- **WHEN** staff selects the valid passing attempt
- **THEN** `selected_attempt_id` points to the later `passed` attempt, the failed attempt remains in `Earlier attempts (N)`, and method progression uses only the selected pass

#### Scenario: Concurrent selection cannot select a failed or stale attempt
- **GIVEN** two staff devices try to select attempts for the same method/page concurrently
- **WHEN** one operation commits first and the other uses a stale row/version or a failed/superseded target
- **THEN** the second operation returns a typed concurrency or selection conflict, the selected pointer remains a passing attempt for the committed target, and no invalid attempt is selected

### Requirement: 36.6 Evidence review SHALL use shared read-only diagnostic presentation and the planned responsive method modal

Canonical authoring and grading scanner workflows SHALL reuse `OmrDiagnosticEvidencePanel` for shared normalized evidence presentation and the planned `OmrDiagnosticEvidenceModal` for detailed responsive presentation. These modules SHALL render only immutable evidence, navigation, and loading/error states; they SHALL not own grading sessions, applicant binding, answer keys, score writes, attempt/method state, qualification decisions, or activation commands. Canonical and grading caller adapters SHALL retain their own state, scoring, review, qualification, and activation authority. Evidence review SHALL preserve the tabs `Input`, `Aligned`, and `Recognition overlay`. The Stage 3 sidebar SHALL show only compact summaries for `Pre-shaded test` and `Hand-shaded test` plus `Open evidence`; detailed evidence SHALL open in the modal. Desktop SHALL use an image/evidence layout, tablet SHALL use tabbed evidence, and phone SHALL use a full-screen, read-only evidence view with no horizontal overflow.

#### Scenario: Canonical and grading callers render one evidence shape
- **GIVEN** canonical and grading callers receive equivalent normalized `OmrDiagnosticEvidence`
- **WHEN** staff opens evidence in either workflow
- **THEN** both shared presentation modules render `Input`, `Aligned`, and `Recognition overlay` with the same gate, marker, alignment, and item semantics, while each caller adapter keeps its own workflow actions

#### Scenario: Shared evidence cannot mutate grading or qualification authority
- **GIVEN** staff is viewing a canonical physical-test attempt
- **WHEN** `OmrDiagnosticEvidencePanel` or `OmrDiagnosticEvidenceModal` renders a crop, mismatch, or means value
- **THEN** it exposes no applicant, answer-key, score, attempt, qualification, or activation mutation and emits only presentation/navigation events such as opening a detail row

#### Scenario: Modal layout follows desktop, tablet, and mobile viewports
- **GIVEN** the same evidence has an image, overlay, and item detail
- **WHEN** staff opens the planned `OmrDiagnosticEvidenceModal` at desktop, tablet, and mobile phone widths
- **THEN** desktop shows image and evidence together, tablet provides tabbed views, and phone uses a full-screen read-only view with accessible close/back controls, keyboard focus management, reduced-motion-safe transitions, and no horizontal overflow

#### Scenario: Sidebar stays compact until evidence is requested
- **GIVEN** both methods have attempts and one has earlier history
- **WHEN** staff views the Stage 3 overview without opening evidence
- **THEN** the sidebar shows only each compact method summary and `Open evidence`, and it does not render full crops, all attempt rows, item rows, or duplicate long descriptions

### Requirement: 36.7 Item evidence SHALL be complete, aptitude-grouped, paginated, lazy, responsive, and accessible

`OmrEvidenceQuery` SHALL provide an authorized immutable evidence read and SHALL perform no method, attempt, selection, qualification, score, or workflow-state write. It SHALL accept the query parameters `method`, `capture_id`, `area`, `filter`, `page`, and `per_page`; `per_page` SHALL default to `25` and SHALL be bounded by a maximum of `50`. Pagination and filters SHALL be views only: every persisted item remains queryable, and no page or filter may delete, sample, or hide evidence permanently.

When `area` is omitted, evidence SHALL be grouped by aptitude area in canonical order. For the current six-area, 150-item sheet, each aptitude area SHALL naturally expose 25 item rows. Identity/calibration items SHALL appear in a separate named `Identity / calibration` group and SHALL not be mixed into aptitude totals. The `All areas` navigation SHALL permit traversal across every item. Within every response, rows SHALL have stable order `area_position → question_no → item id`; the server SHALL return total item count, mismatch count, and page count for each area and for the all-areas view.

The default `filter` SHALL be `mismatches` when mismatches exist and `all` when no mismatches exist; `all` SHALL always be an explicit view of every row. Each row SHALL represent exactly one item, with its declared options inline (A/B/C/D for the current sheet) and expected, detected, state, and means values. Activating a row SHALL request its detail/crop on demand. The normal status and sidebar responses SHALL contain summaries, counts, hashes, and authorized private asset references only: they SHALL contain zero item rows and zero base64 crop bytes. The first modal page SHALL contain at most `per_page` rows and one active image; the client SHALL not fetch inactive tab images, unrelated crops, or all crop bytes during initial status load. Loading, empty, error, retry, pagination, focus, keyboard, screen-reader, and reduced-motion states SHALL each have an explicit accessible representation.

The query implementation SHALL use the required capture/method/area/order indexes and set-based loading so query count is bounded independently of item count; it SHALL not perform an item-row N+1 query pattern. Query count, payload bytes, and render time SHALL be measured for status, sidebar, first modal page, and active-image requests.

#### Scenario: A 150-item result remains completely traversable
- **GIVEN** a passing evidence result contains 150 aptitude items and identity/calibration evidence
- **WHEN** staff traverses the six aptitude areas and then `All areas`
- **THEN** each area exposes its total, mismatch total, and pages (25 rows naturally for each current area), identity/calibration is a separate named group, and traversal returns every persisted item exactly once without sampling or omission

#### Scenario: Evidence endpoint honors its stable query contract
- **GIVEN** a capture has both `pre_shaded` and `hand_shaded` evidence
- **WHEN** an authorized request supplies `method`, `capture_id`, `area`, `filter`, `page`, and `per_page`
- **THEN** the response is scoped to that method/capture/area/filter, uses default 25 or requested `per_page` up to 50, includes total/mismatch/page counts, and orders rows by `area_position → question_no → item id` across repeated requests

#### Scenario: Problems default to mismatches while all rows remain queryable
- **GIVEN** a result contains at least one mismatch
- **WHEN** staff first opens Evidence review and then selects `all`
- **THEN** the first view uses `filter=mismatches`, the second view returns every row across the same immutable evidence, and neither view changes stored evidence or selection

#### Scenario: Identity and calibration evidence has its own group
- **GIVEN** a capture contains mapped identity/calibration items and aptitude items
- **WHEN** staff opens area navigation
- **THEN** identity/calibration totals and pages are shown under `Identity / calibration`, aptitude totals count only aptitude items, and `All areas` still reaches both groups

#### Scenario: Only the active evidence asset is lazy-loaded
- **GIVEN** the modal has `Input`, `Aligned`, and `Recognition overlay` tabs
- **WHEN** staff opens the modal on Input and then selects Recognition overlay
- **THEN** only Input is loaded initially and the overlay asset is fetched when its tab becomes active; inactive tab assets and unrelated crops are not fetched

#### Scenario: Status, sidebar, and modal stay within structural budgets without N+1
- **GIVEN** a 150-item capture is displayed
- **WHEN** status, sidebar, first modal page, and active-image requests are measured with query logging
- **THEN** status and sidebar contain zero item rows and zero base64/image bytes, the first modal page contains at most 25 rows by default and one active image, and query count does not increase per item or produce N+1 queries; payload bytes and render time are recorded for each request

#### Scenario: Evidence error offers a scoped retry
- **GIVEN** a page request or crop URL returns a recoverable error
- **WHEN** the error state is rendered
- **THEN** the UI preserves the method/capture/area/filter/page/row context, announces the error accessibly, and offers Retry for only the failed request without discarding retained attempts or changing selection

#### Scenario: Pagination is usable without a pointer device
- **GIVEN** item evidence spans more than one 25-row page
- **WHEN** a keyboard or screen-reader user navigates the list and pagination controls
- **THEN** focus order, labels, current-page state, row expansion, next/previous controls, and loading announcements are exposed without requiring drag, hover, or color alone

### Requirement: 36.8 Qualification readiness SHALL use concise terminology and one clear next action

The Qualification readiness view SHALL replace ambiguous `Calibration status: Unqualified` messaging with a checklist containing exactly these gates: `Digital check passed`, `Marker profile approved`, `Final sheet compiled`, `Pre-shaded test passed`, `Hand-shaded test passed`, and `Measurements recorded`. Each unchecked gate SHALL identify one corrective next action; the view SHALL expose one clear primary next action and SHALL NOT present a disabled unexplained `Next`. New user-facing method choice SHALL use only `Pre-shaded test` and `Hand-shaded test`; `quick_rehearsal` and `full_qualification` MAY remain internal or historical plan modes but SHALL NOT be shown as a Quick/Full choice. Challenge ids, hashes, and renderer codes SHALL be hidden from normal UI under `Technical details`. Each step SHALL have one title, one short sentence, one primary action, and at most one secondary action; the UI SHALL remove `(N of 5 complete)`, `Collapse all`, redundant badges, repeated descriptions, and multi-line button copy. Buttons SHALL be compact one-line controls side-by-side on desktop and stacked on narrow screens.

#### Scenario: Draft1 shows a useful blocked checklist
- **GIVEN** Draft1 is `digital_verified`, uncompiled, and uses a candidate marker profile
- **WHEN** staff opens Qualification readiness
- **THEN** all six checklist gates are visible, only the digital gate is passed, the next action identifies marker-profile approval or compile prerequisites, and the UI does not show an unexplained disabled Next

#### Scenario: A fully ready version exposes activation
- **GIVEN** a compiled version has both selected method passes and recorded measurements
- **WHEN** all six checklist gates pass
- **THEN** the view shows one primary `Activate` action, keeps technical ids under `Technical details`, and does not offer a redundant qualification checkbox or duplicate activation action

#### Scenario: Quick and Full are not user-facing method choices
- **GIVEN** a staff member opens a new Stage 3 physical-test screen
- **WHEN** the method choices render
- **THEN** exactly the `Pre-shaded test` and `Hand-shaded test` cards are available, and `Quick`/`Full` labels appear only where required to preserve internal or historical data semantics

#### Scenario: Responsive controls stay concise
- **GIVEN** the same readiness and evidence actions at desktop and narrow widths
- **WHEN** the viewport changes
- **THEN** desktop buttons remain one-line and side-by-side, narrow buttons stack without horizontal overflow, and no step gains an extra title, repeated description, or redundant badge

### Requirement: 36.9 Evidence and qualification SHALL be immutable, target-bound, hash-verifiable, and privately cacheable

Every challenge, guide, capture attempt, method/page selection, and evidence projection SHALL persist the method id, target identity/hash, plan version/hash, expected-vector hash, challenge hash, renderer version/hash, qualified marker-profile identity/hash where applicable, page number, attempt number, orientation result, input SHA-256, aligned/overlay/evidence hashes, gate outcomes, and actor/timestamps needed to reproduce the result. Evidence rows and assets SHALL be immutable after capture. Final compiled qualification SHALL additionally bind the immutable compiled version/PDF, already-qualified marker profile, canonical renderer, printer, device, paper, measured output, and every required page's selected evidence. Evidence assets and attempt history SHALL be append-only and private; a client SHALL NOT alter a stored hash, expected vector, gate result, or qualification state. Any target, mapping, bundle, renderer, marker-profile, or plan drift SHALL invalidate dependent candidate evidence and block qualification until a new bound run completes.

The server SHALL cache only immutable evidence JSON projections and hash-addressed private images. Every cache key SHALL include the institution, authorized resource scope, `capture_id` together with the capture/evidence hash or immutable version, and `area`, `filter`, `page`, and `per_page`; a numeric capture id alone SHALL never be a cache key. Immutable evidence JSON and hash-addressed private-image responses SHALL use `Cache-Control: private` and an `ETag` derived from their immutable evidence version/hash; they SHALL never use a public/shared cache. `If-None-Match` MAY yield `304 Not Modified` only after capability/resource authorization succeeds. Authorization SHALL execute before every cache lookup, `304` response, JSON body, or private image response. Qualification readiness, `selected_attempt_id`, attempt/method state, permissions, and current workflow status are mutable and SHALL bypass this cache or be invalidated by their own version.

The client SHALL remember `method`, `capture_id`, `area`, `filter`, `page`, `per_page`, and open tab in URL query state or Inertia remembered state. A refresh SHALL restore that view, conditionally re-fetch immutable projections, and SHALL NOT replay capture, selection, qualification, or other writes. A cache miss or cache/storage error SHALL fall back to the authorized database or private storage; it SHALL not produce a false empty state. Cache invalidation SHALL follow immutable version/hash changes and SHALL not depend on fragile manual deletion.

#### Scenario: Target drift fails closed
- **GIVEN** a hand-shaded attempt was captured for a candidate target hash
- **WHEN** the mapping or canonical artifact changes before evidence selection
- **THEN** the server marks the attempt stale or rejects selection with `verification_run_stale`/`verification_invalidated`, retains the old evidence, invalidates dependent projections by version/hash, and requires a new target-bound challenge

#### Scenario: Tampered evidence cannot qualify
- **GIVEN** an evidence asset or expected-vector hash does not match its persisted bytes and plan
- **WHEN** qualification or selection validates the evidence chain
- **THEN** validation fails with a typed hash/evidence error, the attempt cannot become selected, and no qualification or activation occurs

#### Scenario: Missing physical measurements keep readiness blocked
- **GIVEN** both compiled method runs have passing recognition results but printer, device, paper, or measured output is absent
- **WHEN** staff opens or submits Qualification readiness
- **THEN** `Measurements recorded` remains unchecked, the server refuses `physical_qualified`, and the checklist presents the one action to record the missing measurements

#### Scenario: Authorized immutable evidence supports ETag revalidation
- **GIVEN** an authorized staff member has an immutable evidence JSON response and its `ETag`
- **WHEN** the staff member requests the same projection with `If-None-Match`
- **THEN** authorization runs before cache lookup and the server returns `304 Not Modified` with no evidence body only when the hash/version still matches; a different authorized scope gets a distinct key and an unauthorized caller receives the standard non-leaking denial instead of `304`

#### Scenario: Mutable workflow status never comes from an immutable evidence cache
- **GIVEN** the selected attempt, method state, permissions, or qualification readiness changes after an evidence projection is cached
- **WHEN** staff refreshes the run
- **THEN** the mutable status is read from its authoritative current source or version-invalidated response, while unchanged evidence may revalidate by its immutable hash/version and no stale status authorizes a transition

#### Scenario: Refresh restores the view without replaying writes
- **GIVEN** a method has a selected passing attempt, retained earlier failures, and URL or remembered state for an area, filter, page, and open tab
- **WHEN** staff refreshes, re-authenticates, or opens the run from its status URL
- **THEN** the same hashes, selected pointer, attempt history, page progress, and evidence summaries are restored from durable records, the requested projection is conditionally fetched, and recognition/capture/selection/qualification is not rerun

#### Scenario: Cache miss or private-storage failure does not claim empty evidence
- **GIVEN** an authorized evidence projection or hash-addressed image is absent from cache or its cache read fails
- **WHEN** staff requests the page or active image
- **THEN** the server reads the authorized database/private storage and returns the retained evidence, or returns a typed storage error with a retryable state; it never returns a successful false empty result and never mutates evidence

### Requirement: 36.10 All Stage 3 routes and mutations SHALL preserve capability authorization, idempotency, audit, and concurrency contracts

Every Stage 3 route and mutation, including challenge creation, capture submission, retry, supersession, selection, evidence reads, qualification derivation, and activation, SHALL use `CapabilityAuthorizer` with `guidance.scoring.omr` and existing resource/owner scope rules. `OmrEvidenceQuery` and private asset delivery SHALL authorize before database/storage reads, cache lookup, `304 Not Modified`, or response bytes. Unauthorized callers SHALL receive a non-leaking denial and SHALL cause no artifact, attempt, selection, qualification, or activation mutation or evidence disclosure. Every mutating request SHALL require the existing CSRF and idempotency seams. Replaying the same idempotency key with the same method, target, page, payload, and plan SHALL return the original outcome without a second attempt or audit mutation; reusing it with different input SHALL fail with `idempotency_conflict`. Every successful mutation, supersession, selection, qualification, and activation SHALL write an audit event containing actor, action, target/version, method, page, attempt, reason where applicable, before/after state, and relevant hashes. Method/page transitions, selected pointers, qualification derivation, and activation SHALL be row-locked or otherwise serialized so concurrent requests cannot select invalid evidence, create duplicate active attempts, or qualify a partial method set. Retry SHALL preserve completed evidence and create only the next immutable attempt.

#### Scenario: Unauthorized evidence and private-asset access is denied without existence leakage
- **GIVEN** a staff member lacks `guidance.scoring.omr` or the required resource scope
- **WHEN** that staff member requests a challenge, capture, evidence, private image, selection, qualification, or activation route
- **THEN** authorization fails before cache/storage lookup and the server returns the standard non-leaking denial, performs no state or asset mutation, never returns `304`, and does not reveal whether the target, attempt, challenge, or asset exists

#### Scenario: Duplicate capture replay is idempotent
- **GIVEN** a capture submission committed with an idempotency key
- **WHEN** the same authorized request is retried with the same key and identical payload
- **THEN** the original attempt/result is returned, no duplicate capture or audit event is created, and method/page progression is unchanged

#### Scenario: Idempotency conflict is refused
- **GIVEN** an idempotency key is already bound to one method/page payload
- **WHEN** a second request reuses that key for another method, page, image, or plan
- **THEN** the server returns `idempotency_conflict`, creates no attempt, and leaves the original operation and evidence intact

#### Scenario: Concurrent qualification cannot use a partial pair
- **GIVEN** two authorized requests concurrently try to select attempts or derive qualification for the same compiled version
- **WHEN** one request commits before the other
- **THEN** locking and revalidation make the second request observe the committed selected pointers, qualification is derived only when both methods and all required pages pass, and no duplicate `physical_qualified` transition or activation swap occurs

#### Scenario: Concurrent selection rejects stale state
- **GIVEN** two authorized requests select different passing attempts for the same method/page
- **WHEN** the second request uses a stale row/version after the first commits
- **THEN** the second request returns a typed concurrency conflict, the first selected pointer and supersession audit remain authoritative, and no invalid pointer or duplicate active attempt is written

#### Scenario: Retry after a worker or device failure preserves evidence
- **GIVEN** a capture worker times out after storing forensic input and before producing recognition evidence
- **WHEN** staff chooses Retry
- **THEN** the original attempt remains retained with a typed safe failure, completed assets remain available, one new attempt is created with a new idempotent operation, and no stale failure is reported as a pass

### Requirement: 36.11 Migration SHALL preserve historical runs and existing scanner compatibility without fabricating qualification

The migration SHALL be additive and idempotent. It SHALL retain existing `omr_template_verification_runs`, physical challenges, capture attempts, private assets, marker-calibration artifacts, and grading scanner routes. New method-scoped projections SHALL use `pre_shaded` and `hand_shaded`; new captures SHALL require a method, while historical rows that lack unambiguous method evidence SHALL remain immutable historical records rather than receiving an invented method. Existing `quick|full` challenge modes and `quick_rehearsal|full_qualification` run-purpose values MAY remain as internal or historical plan modes, but SHALL NOT be rendered as a new user choice and SHALL NOT satisfy final compiled dual-method qualification unless they are explicitly bound to both required methods under the new contract. Historical or unbound runs SHALL never set `physical_qualified`. The shared evidence panel SHALL remain presentation-only, and grading callers SHALL retain applicant, review, answer-key, and score authority. A parity-phase feature-flag rollback or forward-compatible deployment rollback SHALL preserve all new runs, attempts, assets, and hashes; destructive down migrations SHALL remain test/dev teardown only.

#### Scenario: Historical quick/full rows survive migration
- **GIVEN** existing runs contain `quick|full` challenge modes or `quick_rehearsal|full_qualification` run-purpose values and no method-bound rows
- **WHEN** the additive migration runs one or more times
- **THEN** original ids, modes, assets, hashes, and history remain readable, no method is fabricated, no row qualifies a version, and the migration makes no duplicate projections

#### Scenario: Existing historical run can be viewed but not newly qualified
- **GIVEN** staff opens a pre-migration physical run from the new workflow
- **WHEN** the run is displayed or staff requests qualification from it
- **THEN** the run is shown as historical/internal mode under the appropriate technical detail, the new UI offers method cards for a new run, and qualification is refused unless a new compiled dual-method run satisfies every gate

#### Scenario: Scanner review keeps its authority after the shared-panel migration
- **GIVEN** a grading capture uses existing applicant, batch, booklet, and score state
- **WHEN** its normalized evidence is rendered through `OmrDiagnosticEvidencePanel`
- **THEN** the scanner continues to use template-owned geometry and its existing review/score commands, while the shared panel performs no grading or qualification mutation

#### Scenario: Rollback preserves new evidence
- **GIVEN** the canonical feature flag is disabled or a previous compatible application release is deployed
- **WHEN** the rollback completes
- **THEN** existing canonical routes are restored according to the parity rollback contract, all new method rows, attempts, private assets, hashes, and audit events remain intact, and no down migration deletes physical-assurance history

**Implementation status:** Section 36 is pending implementation. New method-scoped persistence, dual challenge/capture orchestration, immutable attempt selection, responsive evidence review, checklist terminology, migration, and their focused acceptance evidence SHALL be added before this section is marked complete.
