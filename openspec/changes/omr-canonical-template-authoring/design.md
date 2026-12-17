# Design — omr-canonical-template-authoring

## Context

Staff can today author OMR sheets only through the server-owned semantic blueprint solver (`system/app/Assessment/Omr/Layout/OmrTemplateLayoutSolver.php` → `SaveAuthoredTemplateDraft`), which cannot represent supplier forms (HTML, DOCX, PDF, scanned images) with print-exact fidelity. The predecessor change `omr-profile-test-readiness` delivered the marker-bearing bundle seam: `nexiam.omr.capture-policy.v1` (frozen in `system/config/omr/capture-policy.php`), the custom `nexiam.omr.fiducial.v1` fiducial (`fiducial.png`) as comparison evidence, marker-only `CropOnMarkers` normalization in `docker/inference/detect.py` with no Hough fallback, `/v1/layout-verification` (`docker/inference/verify.py`, `OmrLayoutVerificationResult`), and the read-only `Test capture` panel (`TestCapturePanel.svelte`).

This change builds a staged canonical-document authoring pipeline on those seams. Every source converges to an exact-size 300-PPI canonical page raster that staff map onto by hand; every NEW activated template carries the mandatory four-corner marker registration from a VERSIONED, QUALIFIED `omr_marker_profiles` record (the upstream OMRChecker sample marker and the current custom fiducial each start as candidates; qualification promotes exactly one to `qualified` on evidence); blank print instances are identified by a signed, versioned QR with no applicant binding. The existing `fieldBlocks` remain the recognition-geometry authority — the recognition algorithm and `fieldBlocks` contract stay pinned, while the compiler/bundle asset manifest and the worker request/response envelope MAY extend to carry canonical assets, QR decode, and item evidence.

**Sequencing invariant (founder-required):** physical qualification NEVER precedes compile. Digital proof is draft-scoped; compile atomically creates the immutable version; physical qualification runs against that exact compiled version/PDF; activation swaps.

**Constraints (binding):**
- No implementation code in this change; planning artifacts only.
- Work only under `openspec/changes/omr-canonical-template-authoring/`; never edit `system/` or the predecessor change.
- Recognition algorithm and `fieldBlocks` contract unchanged; bundle asset manifest and worker envelope may extend.
- All new routes use the existing `guidance.scoring.omr` capability; every new action is audited.
- Incomplete staged work never lives directly on the immutable template version: authoring drafts own their assets until atomic compile.
- Capture page references use the real `omr_capture_sheet_pages` table / `OmrCaptureSheetPage` model.

## Goals / Non-Goals

**Goals:**
- One staged pipeline for HTML, DOCX, PDF, image, and preset sources: draft stages `draft → source_confirmed → page_prepared → mapping_complete → digital_verified → compiled`, then version-scoped `physical_qualified → active`.
- Versioned marker profiles with candidate→qualified promotion on evidence; drafts select a profile; compile and activation require a qualified profile.
- Authoring drafts with owned assets and optimistic locking; atomic compile into an immutable template version + native bundle; physical qualification against the compiled version only.
- Canonical exact-size composition: 300-PPI PNG per page plus an exact-size image-backed PDF print authority, deterministic mm↔px conversion, proportional scale/offset/9-point alignment, white padding only, source-type-aware enlargement DPI gate; system-controlled 100% internal render scale with explicit external-printer instructions and measured physical verification.
- Staff hand-mapping over the canonical raster in a native Svelte SVG scene (no Konva/Fabric), overlay/tag layer with no applicant tags, explicit (never automatic) structural splitting.
- Signed, versioned blank-instance QR with keyring rotation, unique checksummed display codes, per-page tracking, terminal lifecycle, and typed capture issues; manual damaged-QR recovery as an explicit audited fallback that never overrides a bad signature.
- Draft-scoped digital proof (booklet-independent, identity only when a mapped identity grid exists) + no-go matrix; version-scoped physical qualification and activation gates; old active version stays live until replacement activation commits.
- Full security/ops (incl. DB CHECK constraints and provenance-preserving GC) and staged UX with per-stage wireframes and state/microcopy tables.

**Non-Goals:**
- No change to the recognition algorithm or the `fieldBlocks` contract; the compiler/bundle asset manifest and worker envelope may extend for canonical assets, QR decode, and item evidence.
- No applicant identity binding anywhere in canonical templates, overlays, QRs, or blank instances.
- No irregular option spacing, no freehand per-bubble geometry, no multi-size/multi-orientation page sets in v1.
- No enforcement of external printer settings (a printer dialog's Fit-to-page cannot be detected or refused by software); the system renders exact-size output, instructs/warns, and verifies measured output during physical qualification.
- No result-sheet printing, no applicant data, no new OMR provider.
- No permanent dual builder: the old builder is removed in a clean cut after the semantic parity checklist.

## Decisions

### D1. One stage machine; all sources converge to the same canonical page

Every adapter produces the same intermediate artifact — ordered page images at a bounded pixel budget plus detected physical metadata (paper size in mm, orientation, page count) and provenance — which staff confirm page-by-page, then a single Stage-2 composer turns confirmed pages into the exact-size 300-PPI canonical raster + print PDF. The preset adapter wraps the existing solver output: the existing rendered PDF's actual page dimensions are measured and `fieldBlocks` are rescaled by a NORMALIZED physical transform `x_new = round(x_old / old_page_width × new_page_width)` (and likewise y/w/h), preserving normalized regions. There is NO fixed `px242 × 300/242` ratio — the renderer's 242 PPI label is not exact physical DPI; only the actual page box in the rendered PDF is authoritative.

*Rationale:* one verification, mapping, and activation path regardless of source; normalized transforms are dimension-agnostic and testable. *Alternatives rejected:* per-source bespoke mapping; a fixed PPI-ratio transform; using intermediate pages directly as canonical.

### D2. Adapters are thin, preflight-hardened converters

- **HTML**: allowlist sanitizer (server-side allowlist + CSS property filtering, remote-off, deterministic output) rendered with the existing HTML→PDF path (DomPDF/Browsershot family already used for result sheets) exactly once. The sanitizer is a RESEARCHED, PINNED, maintained dependency (Foundation prerequisite before the HTML adapter is implemented — no package assumed); vetted license/security/version. Dynamic slots MUST be fixed `data-omr-overlay` markers. Unrecognized `{{…}}` or dynamic-looking tokens (e.g., `{{name}}`, `[Q1]`, `$var`) are REJECTED at preflight unless represented by an allowlisted `data-omr-overlay` slot; plain static text is fine.
- **DOCX**: LibreOffice headless → PDF exactly once (already the result-sheet pattern), inside the queue worker; hostile preflight first.
- **PDF**: MediaBox inspection for page size/orientation; encrypted/passworded rejection; page count cap.
- **Image**: EXIF orientation applied; no-profile and sRGB accepted; non-sRGB ICC profiles are converted ONLY by a researched deterministic pipeline (Foundation research/pin) or otherwise rejected with typed `image_icc_unsupported` (no promised unsupported conversion); transparency flattened onto white; DPI floor check.
- **Preset**: solver blueprint output transformed via the normalized physical transform (D1).

Authoring photos (supplier scans/photos with page edges visible) require **manual-confirmed quadrilateral rectification**: the frontend preview may SUGGEST corners and let staff drag them, but the SERVER is the authority — staff-confirmed four points plus the image go to the inference worker seam `POST /v1/source-rectification` (new bounded child `rectify.py` reusing the exact existing child-process/HMAC envelope pattern), which returns the rectified raster plus quality metrics (edge straightness residual, content aspect ratio, resolution after warp); staff confirm the rectified page before it is accepted. No auto-magic corner detection is trusted for authoring photos — confirmation is mandatory. Ordinary capture never exposes a manual quad (marker registration remains the capture path). Staff reject reasons for source pages (`wrong_page`, `duplicate_page`, `upside_down`, `illegible`) are user classifications recorded as-is, never automatic claims.

*Rationale:* hostile-file handling belongs at the boundary; photos without printed edges cannot be auto-rectified safely; staff judgment owns page rejection. *Alternatives rejected:* automatic corner detection as the only path; client-side rectification only; auto-claiming wrong pages from pixel heuristics.

### D3. Staff page confirmation is a hard gate between ingest and compose

After conversion, the UI shows every intermediate page; staff confirm each page or reject it with a typed reason (user classification). Composition refuses to start until every page is confirmed. `source_confirmed` is a terminal-until-change state: any re-ingest returns the draft to `draft` and voids confirmations.

*Rationale:* a wrong page silently propagated into the canonical raster corrupts every downstream gate. *Alternatives rejected:* trusting converter output blindly.

### D4. Stage-2 composition: exact-size 300-PPI raster + image-backed PDF, system-controlled 100% render

- PPI is exactly 300 for canonical rasters; `px = round(mm × 300 / 25.4)`, `mm = px × 25.4 / 300`.
- One size/orientation for all pages in v1; mixed offending pages are rejected with a typed list (`mixed_page_sizes`).
- Per-page independent per-side mm settings: **printer-safe margin** (unprintable band), **marker inset** (marker-center distance from the paper edge), **content margin** (staff-configured content safe zone). All stored in mm, converted deterministically.
- Placement: proportional scale `s` with white padding only. Downscaling is always allowed (`0 < s ≤ 1`). Proportional visual ENLARGEMENT (`s > 1`) is allowed ONLY when the effective source DPI after physical placement stays at or above the source-type-aware floor (e.g., ≥150 effective DPI for the ≥4.2 mm bubble contract); no detail is invented below the floor — such placements are rejected (`insufficient_resolution`). A 9-point alignment reference chooses which page corner/edge/center lands on which canvas corner/edge/center (default center); X/Y offset completes placement.
- Output: one 300-PPI PNG per page (mapping underlay) + one exact-size PDF whose page size in mm equals the paper size and whose image is placed at internal renderer scale 100% — the print authority.
- **External printer scope:** the system controls the PDF page box and its own render scale; it CANNOT detect or refuse a printer dialog's Fit-to-page/scale setting. Every print surface shows an explicit `Print at 100% / actual size — do not fit to page` instruction and warning; physical qualification verifies measured output (e.g., printed marker-center distance vs expected mm) before activation. Later printer profiles can warn or require institution policy qualification per printer.
- The composer records `composition_hash` over page assets + settings; `BundleRenderer::PPI` (242) is untouched for existing templates — canonical templates render via the new exact-size path only.

*Rationale:* deterministic math makes mm↔px provable in tests; the DPI gate rejects unsupported enlargement; image-backed PDF avoids font/subset drift. *Alternatives rejected:* vector PDF from HTML/DOCX directly; unconditional `s ≤ 1`; claiming enforcement of external printer settings.

### D5. Marker profiles: versioned domain, candidate→qualified promotion, per-template selection

- **New `omr_marker_profiles` table** (versioned, unique `code+version`): `family` (e.g., `omrchecker.sample`, `nexiam.custom`), asset path + SHA-256 (fiducial image), physical `size_mm` and `quiet_zone_mm` (nullable until qualified), matching options/config JSON (match thresholds, rescale range), status `candidate|qualified|retired`, `qualification_evidence_hash`, `created_by_user_id`, `qualified_by_user_id`/`qualified_at` (nullable), timestamps.
- The upstream OMRChecker sample marker starts as a CANDIDATE (never an assumed production marker); the current custom `nexiam.omr.fiducial.v1` profile is a COMPARISON candidate. Candidate qualification is TEMPLATE-INDEPENDENT: `GenerateOmrMarkerCalibrationArtifact` renders a dedicated SYSTEM marker-calibration artifact/sheet through the canonical renderer — four candidate markers plus a controlled background/corner false-positive corpus — bound to the marker asset hash + canonical renderer version + printer/device/paper evidence; it does NOT require a target template version. `QualifyOmrMarkerProfile` accepts the calibration evidence, promotes EXACTLY ONE profile to `qualified` (atomically marking any other `qualified` profile `retired` — single-qualified invariant), and records `qualification_evidence_hash`/`qualified_by`/`qualified_at`. Pixel sizes are derived from the qualified physical mm at 300 PPI; legacy pixel constants are never carried into canonical sizing.
- A draft selects `marker_profile_id` (qualified profiles are selectable); **compile requires a qualified profile** (`marker_profile_unqualified` otherwise). Staff adjust marker INSETS only (asymmetric insets within the engine quadrant split `w/2 × h/3`); they never edit the profile's physical size/quiet zone.
- **TEMPLATE physical qualification** (post-compile, `RunOmrPhysicalQualification`) is a SEPARATE gate: it binds the compiled template version + the ALREADY-QUALIFIED marker profile + canonical renderer version + printer/device/paper and records per-variant outcomes and measured output; it gates activation. Marker-profile qualification NEVER requires a compiled version and template qualification NEVER re-qualifies the profile.
- `pageDimensions` MUST equal the marker-center rectangle (frame anchoring invariant from the predecessor); all mapped geometry is derived in that frame; the physical paper is the frame plus the inset ring. Four repeated markers from the qualified profile are **mandatory on every NEW activation**. The system adds no registration border; an imported supplier border is NOT rejected — the corner-pattern false-positive probe MUST prove imported borders, decorative corners, and partial markers do not register. No three-of-four fallback, no Hough fallback.
- **Corner-pattern false-positive testing**: a fixture corpus of page corners WITHOUT markers (decorative borders, company logos at corners, dark corner shadows, partial markers clipped by the edge, imported supplier borders) MUST produce `marker_missing`/`marker_mismatch`, never a registration. New python test `test_corner_false_positive.py` plus fixtures in `generate_fixture.py`.

*Rationale:* a versioned, evidence-promoted marker domain makes the registration contract auditable and reversible; per-template selection lets new printers qualify a fresh profile without mutating live templates. *Alternatives rejected:* hardcoding the current custom profile sizes; AprilTags/encoded marker IDs; 3-of-4 fallback.

### D6. Overlay layer: three scopes, fixed boxes, no applicant tags

Overlays are fixed-position boxes (no reflow, no auto-layout). Three scopes:

1. **Template-time**: static text/logo/writing boxes baked into the canonical raster (e.g., institution header, `NAME (PRINT):` writing box, instructions). In HTML sources, dynamic slots are fixed `data-omr-overlay` markers; all other content is static.
2. **Print-job**: dynamic values rendered when a blank-print job runs — allowed tags `blank_instance_code`, `page_number`, `page_count`, `blank_instance_qr`.
3. **Blank-instance**: per-instance rendering of the signed QR + display-code fallback (subset of print-job tags, produced by the instance service).

Allowed tag set is closed: `institution`, `assessment`, `template`, `blank_instance_code`, `page_number`, `page_count`, `blank_instance_qr`. **NO applicant tags.** The canonical static raster excludes per-instance values by construction — a re-render of the same template version with a different instance yields identical raster bytes (hash-stable) and only the print-job overlay differs.

*Rationale:* fixed boxes keep the raster hash-stable and the mapping valid; the closed tag set prevents identity leakage by construction. *Alternatives rejected:* flowing/auto-layout overlays; applicant tags (explicitly forbidden).

### D7. Blank instances: set + page rows, signed QR with keyring, terminal lifecycle, audited manual fallback

Two additive tables, **no applicant FK anywhere**:

- `omr_blank_instances` (set row): immutable `omr_answer_sheet_template_version_id` (restrict), unique high-entropy `instance_code` (≥128-bit: 26-char Crockford base32 random), UNIQUE short checksummed `display_code` (human fallback; lookup aid only, NEVER a security authority), monotonic per-version `page_set_no` (never reused), `page_count`, `status` (`printed|captured|superseded|void`), `print_job_id`, `superseded_by_instance_id` (self-FK), `qr_manifest_hash` (SHA-256 of the ORDERED per-page signed payload hashes — every page payload differs, so the set-level hash is a manifest hash, not a single payload hash), `signing_key_id`, `signature_version`, `created_by_user_id`, timestamps.
- `omr_blank_instance_pages` (per-page rows): `instance_id` FK, `page_no`, `qr_payload_hash` (this page's signed payload hash), `signing_key_id`, `print_artifact_hash` (SHA-256 of the rendered page artifact), `status` (`printed|captured|void`), `captured_page_id` (nullable FK to `omr_capture_sheet_pages` / `OmrCaptureSheetPage`), unique `(instance_id, page_no)`.

**Signed QR with keyring:** payload is opaque AND signed/versioned — `nexiam:blank:v1:<instance_code>:p<page_no>:p<page_count>:k<signing_key_id>:<hmac>` where `hmac = HMAC-SHA256(key[signing_key_id], "v1|<instance_code>|p<page_no>|p<page_count>|k<signing_key_id>")`; `signature_version=1`. Storage keeps the per-page payload hash, the signing key id, and the signature version; the set stores `qr_manifest_hash`. Raw unsigned payloads are never trusted. Verification resolves the key from a configured keyring so KEY ROTATION still verifies historical prints; an unknown key id fails with `qr_key_unknown`, an invalid HMAC with `qr_signature_invalid`.

**Lifecycle:** `printed → captured | superseded | void`; all three non-printed states are TERMINAL — `void` is never allowed after `captured` or `superseded`. `printed` means the COMPLETE page set rendered (every page row `printed`); a failed/partial render never transitions the set to `printed`. A set STAYS `printed` while partially captured — page progress derives from page rows — and becomes `captured` only when ALL required pages are captured. Superseding a partially captured `printed` set is allowed ONLY via explicit whole-set replacement with audit; old page captures remain evidence. Whole-set replacement prints the next page set and supersedes the previous set (all its pages).

**Manual damaged-QR recovery — explicit audited fallback, two branches:**
- Payload PRESENT but signature/key invalid → HARD typed error (`qr_signature_invalid` / `qr_key_unknown`). Manual display-code entry MUST NOT override a present-but-invalid payload.
- Payload cannot be DECODED or is ABSENT → capability-gated staff may enter the unique checksummed `display_code`; the server resolves the set/page/template from the DB, requires explicit staff confirmation, records `instance_resolved_manually` (audited), and recognition remains BLOCKED until confirmed. This is an explicit audited fallback path, NOT signature verification — there is no payload to verify.

**Capture registration** lives in the grading/capture flow (not the setup builder) and validates set + page rows; marker registration remains the recognition authority — the QR is advisory identity only.

*Rationale:* opaque signed instance codes give auditability, tamper detection, key-rotation capability, and per-page partial-failure representation without making the sheet a PII carrier; the two-branch manual fallback is honest about what can and cannot be verified. *Alternatives rejected:* unsigned payloads; manual entry overriding a bad signature; a single static signing key; applicant identity in QR (forbidden).

### D8. Authoring drafts, owned assets, atomic compile

- `omr_template_authoring_drafts`: `template_id` (nullable FK to an existing `omr_answer_sheet_templates`), `code`, `name`, `source_kind`, `stage`, `marker_profile_id` (nullable FK to `omr_marker_profiles`), `authoring_json` (source/canonical/markers/overlay/mapping/verification blocks), `lock_version` (optimistic lock for autosave), `owner_user_id`, `compiled_version_id` (nullable, set by compile), timestamps. DB CHECK on `stage` values.
- `omr_template_assets`: REAL FKs, no polymorphism — nullable `authoring_draft_id` FK and nullable `template_version_id` FK with a DB CHECK that exactly one is non-null (indexed); `kind` (`source`, `intermediate_page`, `raster_page`, `print_pdf`, `evidence`, `digital_proof`, `marker_profile`), `page_no` (nullable), `disk`, `path`, `mime`, `bytes`, `sha256`, `metadata`, timestamps. Assets are immutable once written.
- **Asset lifecycle**: on compile, assets are TRANSFERRED/COPY-PINNED to version ownership (source, raster, PDF, and evidence rows get version-owned copies). GC removes ONLY unreferenced draft-owned and temp assets past TTL; provenance source assets (source file, converter output, evidence) are NEVER garbage-collected once version-owned.
- **Compile** (`CompileOmrCanonicalDraft`, DRAFT-scoped): requires stage `mapping_complete` PLUS a QUALIFIED marker profile PLUS `digital_verified` evidence; atomically validates, creates the immutable `omr_answer_sheet_template_versions` row with status `draft`, derives the `NativeBundle` from `fieldBlocks`, FREEZES the canonical PDF/bundle, copy-pins assets/evidence into version-owned rows, stores on the version ONLY a compact authoring manifest (hashes + summary, no full geometry), and sets the draft `compiled_version_id` + stage `compiled`. A failed compile leaves no partial version (`compile_failed`).
- Autosave optimistic locking uses the draft `lock_version` (`concurrency_conflict` on mismatch), never the immutable template version's `updated_at`.
- DB CHECK constraints across the new tables enforce: draft `stage` values, blank set/page `status` values, `page_no ≥ 1` and `page_no ≤ page_count`, `page_count ≥ 1`, exactly-one asset owner, unique `display_code`; TERMINAL lifecycle transitions (`void` after `captured`/`superseded`, etc.) are enforced in the actions AND covered by tests.

*Rationale:* incomplete work is inherently mutable and must not pollute the immutable version table; real FKs make ownership provable and indexable; provenance must outlive draft cleanup. *Alternatives rejected:* polymorphic owner columns; GC of version-owned provenance assets; staging JSON columns directly on `omr_answer_sheet_template_versions`.

### D9. Mapping editor: native Svelte SVG scene

`CanonicalMapEditor.svelte` renders the 300-PPI raster as an SVG `<image>` underlay; the scene `viewBox` and ALL stored coordinates are **canonical pixels** (not mm); pointer events convert through the inverse CTM to canonical px; the inspector derives mm via `px × 25.4 / 300`. **No Konva, no Fabric** — native SVG + Svelte pointer events only. Tablet/desktop (≥1024 px) required for editing; phone is view-only.

- **Overlay layer editing**: template-time boxes drag/resize (handles + numeric inspector), snap to a 4px grid.
- **OMR block/grid mapping**: staff draw block bounding boxes and grid parameters (columns, rows, options per row); per-row uniform structural adjustment (row pitch, option pitch, bubble diameter for the whole row) — no per-bubble edits.
- **Explicit structural split (never automatic)**: when a row is overfull or option spacing is irregular, the validator reports the block as blocking (`overfull_row`/`irregular_options`); staff must explicitly split the block into one-label regular blocks, preview the result, and only then does the validator recheck. No silent split-to-one-row fallback exists.
- **Individual bubbles are inspect-only**: click a bubble → read-only readout (page/block/row/option, pixel rect, normalized region); never draggable.
- Interaction contract: inverse-CTM px conversion; pointer drag with live ghost; 4px snap (blocks); keyboard arrows 1px, Shift+Arrow 10px; touch drag/resize with ≥44 px hit targets; undo/redo stack (bounded 200 steps); autosave (debounced 800 ms) with explicit saved/saving/conflict states; conflict detection against the draft `lock_version` with a stale-draft banner and merge-by-reload; accessibility: keyboard-operable, ARIA labels per block/row, focus ring, screen-reader readouts, `prefers-reduced-motion` respected.
- Output is the `mapping` JSON whose `field_blocks` are the OMRChecker `fieldBlocks` shape; the compiler/bundle asset manifest and worker envelope may extend around it, but the recognition contract stays pinned.

*Rationale:* canonical-pixel storage matches the raster 1:1 and keeps the math transparent/testable; mm is a derived display unit. *Alternatives rejected:* Konva/Fabric; mm-based scene coordinates; per-bubble freehand; automatic row splitting.

### D10. fieldBlocks authority, hash invalidation, read-only compiled versions

- `mapping.field_blocks` is the only geometry the worker consumes; grid/structural edits rewrite `field_blocks` deterministically server-side (client never posts raw bubble coordinates).
- Hash chain (see diagram): `source_sha256 → converter(version+settings) → page_assets → composition_hash → overlay_hash → mapping_hash → verification hashes → bundle hash`. Any source/composition/overlay change invalidates the stored mapping and all verification hashes (typed `stale_mapping` / `verification_invalidated`); staff must re-map and re-verify.
- Compiled versions are immutable and read-only; activation (`ActivateOmrCanonicalTemplate`, VERSION-scoped) requires the compiled version + qualified marker profile + `physical_qualified` evidence and atomically swaps the active version — the previous active stays live until commit.

### D11. Verification: draft-scoped digital proof, version-scoped physical qualification

- **Digital proof** (`GenerateOmrDigitalProofJob`, DRAFT-scoped): starts from the draft's final composed exact-size PDF, programmatically shades a DETERMINISTIC declared answer vector derived from mapped labels (e.g., cycle A/B/C/D per question — a paired booklet is NOT required for template proof), plus a separate signed calibration-purpose QR + display code for verification. The signed blank-instance QR is injected only by a real print job. A deterministic identity is shaded ONLY when a mapped identity grid exists (e.g., an applicant-number grid); otherwise NO fabricated identity field is added. Booklet compatibility (answer key ↔ fieldBlocks/options) is tested separately when a pairing exists.
- **No-go matrix** (`RunOmrNoGoMatrixJob`, draft-scoped with digital proof): runs clean + perspective/rotation/light/blur/glare/low-res/partial/missing-marker/wrong-marker/wrong-instance/superseded/duplicate/multipage-order variants; every variant must produce the declared outcome or a typed rejection — no false accepts.
- **Post-compile parity smoke**: after compile, the digital proof re-runs against the frozen PDF/bundle; only hash parity of repeated identical runs is asserted (no cross-path byte equality).
- **Physical qualification** (`RunOmrPhysicalQualification`, VERSION-scoped — runs against the COMPILED template version/PDF): staff print at 100% on the target printer (UI instructs actual-size) and capture via the extended Test-capture panel. TEMPLATE evidence binds the compiled template version + the ALREADY-QUALIFIED marker profile + canonical renderer version and records printer identity, device, paper, measured output (e.g., marker-center distance vs expected mm), and per-variant outcomes; gates `physical_qualified`. The selected marker profile was qualified independently through the system marker-calibration artifact (D5) — template qualification never re-qualifies the profile. Software cannot enforce an external printer's Fit setting — later new-printer profiles may warn or require institution policy qualification.
- Test-capture evidence extension: whole normalized page + `draw_template_layout` overlay AND per-item/row evidence driven by the DECLARED OPTION SET — A–D for MCQ4, A–E for MCQ5, 0–9 for int (A–D is the common example): circles/rectangles, crops, bubble means, threshold delta/status, field-block shifts, marker match scores, and source/mapping/bundle hashes; read-only with a `Return to mapping and select row` path that jumps the mapping editor to the row under investigation. Thresholds stay `Unqualified` until calibration.

### D12. Security/ops

- Hostile-file preflight per adapter (MIME + magic bytes, DOCX zip-bomb/member caps/macro rejection, PDF encrypted/xref/page-box checks, HTML sanitization via a RESEARCHED/PINNED server-side allowlist sanitizer with CSS filtering + remote-off + dynamic-token rejection, image EXIF/ICC/transparency/DPI checks where non-sRGB profiles are converted only by a researched deterministic pipeline or rejected `image_icc_unsupported`); bounded pixel budgets and physical custom-size bounds; caps/timeouts/queue/progress/cancel for heavy conversion; private SHA-256 storage chain (`OmrTemplateAssetStore`, draft/version FK-owned); temp/orphan GC that NEVER removes version-owned provenance assets; rate limits; `CapabilityAuthorizer` on every route; `RecordAuditEvent` on every action; staff-only diagnostics.
- **QR renderer (FOUNDATION prerequisite):** the PHP queue runtime has no QR package; a maintained server-side QR renderer MUST be researched and pinned FIRST, with the research task COMPLETED BEFORE the QR rendering implementation tasks. Acceptance: deterministic SVG/PNG output, fixed ECC level and quiet zone, vetted license/security/version, no network calls at render time. npm `qrcode` serves the Svelte client only and cannot cover the PHP queue.

### D13. Migration: preset adapter + semantic parity checklist, then clean cut

- The solver becomes the **preset adapter** (existing renderer PDF transformed by the normalized physical mapping, parity checks).
- Old builder stays live and is the parity baseline. Cutover parity is SEMANTIC: same pages/labels/options, physical centers/regions within a declared tolerance, normalized review regions within tolerance, deterministic recognition exactness, and a visual-diff threshold — all using normalized transforms from actual page dimensions. Byte-identical rasters across render paths are NOT required and NOT expected; hash equality applies only to repeated canonical runs with identical inputs.
- After the checklist passes, hide the old builder, then delete it in a clean cut — **no dual builder**.
- Historical markerless templates remain immutable and scan-only (`CropPage` path unchanged); canonical markers apply only to NEW activations.

## Domain / Schema

Existing tables (unchanged, referenced): `omr_answer_sheet_templates`, `omr_answer_sheet_template_versions` (status `draft|active|retired`), `omr_question_booklets`, `omr_question_booklet_versions`, `omr_template_areas`, `omr_template_questions`, `omr_template_question_options`, `omr_question_booklet_questions`, `omr_template_booklet_pairs`, `omr_capture_batches`, `omr_capture_sheets`, `omr_capture_sheet_pages` (`OmrCaptureSheetPage`), `print_jobs`, `operations` (idempotency keys), `audit_events`.

### Additive migration A: `omr_marker_profiles`

| column | type | notes |
|---|---|---|
| `id` | bigint PK | |
| `code` | string(64) | e.g. `omrchecker.sample` |
| `version` | int | unique with `code` |
| `family` | string(64) | `omrchecker.sample` / `nexiam.custom` |
| `asset_path` | string(512) | fiducial asset (private disk) |
| `asset_sha256` | string(64) | |
| `size_mm` | decimal nullable | physical; NULL until qualified |
| `quiet_zone_mm` | decimal nullable | physical; NULL until qualified |
| `matching_config` | JSON | match thresholds/rescale options |
| `status` | string(16) | check `candidate\|qualified\|retired` |
| `qualification_evidence_hash` | string(64) nullable | evidence asset reference |
| `created_by_user_id` | FK users restrict | |
| `qualified_by_user_id` | FK users nullable | |
| `qualified_at` | timestamp nullable | |
| timestamps | | |

Unique `(code, version)`. Qualification promotes EXACTLY ONE profile to `qualified` (others → `retired`).

### Additive migration B: `omr_template_authoring_drafts`

| column | type | notes |
|---|---|---|
| `id` | bigint PK | |
| `template_id` | FK `omr_answer_sheet_templates` nullable | pre-existing template or null for new |
| `code` | string(64) | natural key per template scope |
| `name` | string(190) | |
| `source_kind` | string(16) | `html\|docx\|pdf\|image\|preset` |
| `stage` | string(32) | check `draft\|source_confirmed\|page_prepared\|mapping_complete\|digital_verified\|compiled` |
| `marker_profile_id` | FK `omr_marker_profiles` nullable | selected by staff |
| `authoring_json` | JSON | source/canonical/markers/overlay/mapping/verification blocks |
| `lock_version` | int | optimistic lock for autosave |
| `owner_user_id` | FK users restrict | |
| `compiled_version_id` | FK `omr_answer_sheet_template_versions` nullable | set by atomic compile |
| timestamps | | |

### Additive migration C: `omr_template_assets`

| column | type | notes |
|---|---|---|
| `id` | bigint PK | |
| `authoring_draft_id` | FK `omr_template_authoring_drafts` nullable | indexed |
| `template_version_id` | FK `omr_answer_sheet_template_versions` nullable | indexed |
| `kind` | string(24) | `source\|intermediate_page\|raster_page\|print_pdf\|evidence\|digital_proof\|marker_profile` |
| `page_no` | int nullable | |
| `disk` | string(64) | private disk |
| `path` | string(512) | |
| `mime` | string(127) | |
| `bytes` | bigint | |
| `sha256` | string(64) | provenance |
| `metadata` | JSON nullable | |
| timestamps | | |

DB CHECK: exactly one of `authoring_draft_id` / `template_version_id` non-null. Immutable once written; compile copy-pins to version ownership; GC removes ONLY unreferenced draft/temp rows.

### Additive migration D: `omr_answer_sheet_template_versions` gains compact `authoring_manifest` JSON

Only hashes + summary (source hash, converter version/settings hash, composition hash, overlay hash, mapping hash, verification hashes, marker profile reference, pixel/page summary) — never full geometry.

### Additive migration E: `omr_blank_instances`

| column | type | notes |
|---|---|---|
| `id` | bigint PK | |
| `omr_answer_sheet_template_version_id` | FK restrict | immutable compiled version |
| `instance_code` | string(40) unique | ≥128-bit: 26-char Crockford base32 random |
| `display_code` | string(24) UNIQUE | short checksummed human fallback; lookup aid only |
| `page_set_no` | int | monotonic per template version; never reused |
| `page_count` | int | check `> 0` |
| `status` | string(16) | check `printed\|captured\|superseded\|void` |
| `print_job_id` | FK `print_jobs` nullable | |
| `superseded_by_instance_id` | self-FK nullable | |
| `qr_manifest_hash` | string(64) | SHA-256 of ordered per-page signed payload hashes |
| `signing_key_id` | string(32) | keyring reference |
| `signature_version` | int | `1` = HMAC-SHA256 scheme |
| `created_by_user_id` | FK users restrict | |
| timestamps | | |

Unique `(template_version_id, page_set_no)`; unique `display_code`; NO applicant FK.

### Additive migration F: `omr_blank_instance_pages`

| column | type | notes |
|---|---|---|
| `id` | bigint PK | |
| `instance_id` | FK `omr_blank_instances` cascade | |
| `page_no` | int | check `≥ 1` |
| `qr_payload_hash` | string(64) | THIS page's signed payload hash |
| `signing_key_id` | string(32) | |
| `print_artifact_hash` | string(64) | rendered page artifact SHA-256 |
| `status` | string(16) | check `printed\|captured\|void` |
| `captured_page_id` | FK `omr_capture_sheet_pages` nullable | real capture-page model `OmrCaptureSheetPage` |
| timestamps | | |

Unique `(instance_id, page_no)`; no applicant FK.

## Artifact / Hash chain

```mermaid
flowchart LR
  SRC[Source file] -->|SHA-256| H1[source_sha256]
  H1 --> AD[Adapter + preflight]
  AD --> IP[Intermediate pages + physical metadata]
  IP -->|"staff confirm (D3)"| C2[Stage-2 composer]
  C2 --> RA[Raster PNG 300 PPI per page]
  C2 --> PA[Exact-size image-backed PDF]
  C2 --> CH[composition_hash]
  RA --> OV[Overlay template-time layer]
  OV --> OH[overlay_hash]
  PA --> ED[Mapping editor - native SVG, px scene]
  ED --> FB[fieldBlocks - recognition authority]
  FB --> MH[mapping_hash]
  PA --> DP[Digital proof - draft-scoped, deterministic vector]
  DP --> NG[No-go matrix]
  NG --> DH[digital verification hash]
  FB --> CM[Compile: qualified profile + immutable version + frozen PDF/bundle]
  MH --> CM
  CH --> CM
  CM --> BH[bundle_hash]
  CM --> PQ[Physical qualification - version-scoped]
  PQ --> PHS[physical_qualified]
  PHS --> ACT[Activate - atomic swap]
  ACT --> BI[Blank instance printing]
  BI --> BIQ[omr_blank_instances + pages + signed QR]
```

Invalidation rule: changing `SRC`, converter settings, composition settings, or overlays recomputes downstream hashes and clears `mapping`, `verification.digital`, `verification.physical` (typed `stale_mapping`/`verification_invalidated`). Compiled/activated versions never re-hash.

## Engine-parity correction spine (founder decision 2026-08-22)

The editor-stage continuity fix is not sufficient evidence of print or detection parity. The correction uses three authorities at different lifecycle points, never two authorities at the same point:

1. **Editable draft authority — `CanonicalSheetDefinition`**: server-validated paper, visual components, explicit section-header visibility/text, overlay slots, qualified marker-profile identity/insets, and OMR block intent. Geometry is normalized to canonical integer pixels at 300 PPI; millimetres remain presentation metadata.
2. **Materialized candidate authority — `CanonicalArtifactSet`**: one deterministic server operation consumes the definition and emits the exact unmarked page PNG, image-backed PDF, non-blank reference page, native `template.json`, `config.json`, marker asset, expanded review manifest, and hashes. No browser HTML or green overlay is an artifact authority.
3. **Runtime authority — immutable `NativeBundle`**: compile promotes the already-verified candidate bytes without regenerating geometry. From that point, OMRChecker native expansion is canonical and NEXIAM projections remain read-only derivatives.

```mermaid
flowchart LR
  DEF[CanonicalSheetDefinition] --> MAT[CanonicalArtifactMaterializer]
  MAT --> PNG[300-PPI page PNG]
  MAT --> PDF[exact-size PDF]
  MAT --> REF[non-blank reference page]
  MAT --> NT[native template/config + marker]
  NT --> EXP[pinned OMRChecker Template expansion]
  EXP --> MAN[derived review manifest]
  PNG --> CLEAN[clean digital proof]
  NT --> CLEAN
  CLEAN --> LV[/v1/layout-verification]
  LV --> AL[worker aligned raster]
  LV --> OL[draw_template_layout overlay]
  PNG --> HASH[artifact-set hash]
  PDF --> HASH
  REF --> HASH
  NT --> HASH
  MAN --> HASH
  HASH --> COMPILE[atomic immutable compile]
```

### Pinned OMRChecker use

- Preserve upstream `Template`/`FieldBlock.generate_bubble_grid`, preprocessor order, page/marker alignment, field-block shifting, bubble sampling, thresholding, and classification. NEXIAM MUST NOT recreate native bubble expansion in Svelte or PHP.
- Use `CropOnMarkers` with the exact bundled qualified marker asset and profile-owned `sheetToMarkerWidthRatio`. Its output marker-center rectangle is resized to native `pageDimensions`; all `origin`, `bubbleDimensions`, `bubblesGap`, and `labelsGap` coordinates live in that frame.
- Keep upstream generic `auto_align` disabled for canonical marker sheets; upstream documents it as deprecated/low-performance on generic sheets. Retain OMRChecker's bounded per-field shifts, return them, and fail the existing half-pitch unsafe-shift gate.
- Keep the owned patch that returns the clean, unannotated aligned page from `read_omr_response`; `draw_template_layout` remains a separate diagnostic image. The uploaded photo is forensic input, never the normalized proof image.
- Keep the one-child-per-sheet supervisor boundary, pinned commit `de3f6982822895491be760325fd43e65e90fa293`, patch identity `nexiam-headless-overlay-v1`, bounded HMAC envelope, null confidence, and mandatory staff review.

### Stage boundary

- **Sheet Designer** uses a responsive client renderer for editing, but exposes an explicit **Print Preview** backed by `CanonicalArtifactMaterializer`; that server-owned full-paper raster/PDF is the first printable product, not the browser DOM.
- **Entering Recognition Mapping** reuses the unchanged candidate artifact already previewed in Sheet Designer; if none exists or the definition changed, it saves, materializes, loads the pinned native template, derives expanded bubbles, and runs the clean candidate through `/v1/layout-verification`. Navigation-only saves never invalidate byte-identical artifacts.
- **Recognition Mapping** always keeps the full printable canonical sheet as its fixed base—including visual content, four markers, and the read-only QR reservation. `Print Sheet`, `Aligned Check`, and `Recognition Overlay` switch only the diagnostic surface. Every authoring source renders the same translucent bubble/ID guides. Unlocked guides edit native field-block coordinates only; print components remain unchanged. Lock state is editor metadata. Collision guards stop invalid geometry before autosave.
- **Digital verification** runs the declared synthetic/no-go variants through the same worker endpoint and candidate artifact hash; expected outcomes are assertions, not recorded actuals.
- **Compile** byte-promotes the passing candidate artifact set into the immutable version. Any byte/hash change forces re-verification.
- **Verification & Test Capture** exposes the candidate PDF with Actual Size print instructions and allows method-bound camera/photo/scan rehearsal against a candidate; final physical qualification accepts captures only after immutable compile. It defaults to OMRChecker's returned aligned raster, with the engine overlay as the comparison tab. Grading Test Capture remains compiled-version scoped.
- **Runtime pairing** resolves the signed blank-instance QR to the immutable template version; capture-batch/template-booklet pairing resolves the answer key. Scanner code loads internal native `template.json` automatically and never guesses geometry from appearance alone.
- **Native download** remains an authenticated diagnostics endpoint for engineering evidence, but ordinary staff authoring UI does not expose `template.json`, client mapping JSON, or copy/download controls.

### Reuse seams

- Extract bundle assembly from `OmrCanonicalNativeBundleCompiler` so draft materialization and atomic compile call the same implementation.
- Generalize `OmrDiagnosticRequestBuilder` over a pinned diagnostic-geometry value object; compiled versions and draft candidates then share one request/envelope path.
- Reuse `NativeManifestDeriver`, `OmrCheckerDetection::verifyLayout`, `OmrLayoutVerificationResult`, diagnostic asset streaming, and unsafe-shift gates.
- Replace `OmrNoGoMatrixRunner`'s contract-only loop; do not add a second detector, threshold algorithm, alignment implementation, or browser geometry compiler.

## Shared verification and scanner architecture spine

**Paradigm:** modular-monolith diagnostic kernel with immutable geometry snapshots, ports/adapters at the candidate/version seam, durable pipeline state machines, and read-only evidence projections.

### Adopted decisions

**AD-1 — One diagnostic kernel**
- **Binds:** canonical verification, template Test Capture, and grading scanner evidence.
- **Prevents:** three request builders, three evidence schemas, or browser-owned recognition math.
- **Rule:** `OmrCaptureAnalysisPipeline` consumes an immutable `OmrCaptureAnalysisRequest`; after `OmrCapturePreflight`, `OmrQuarterTurnNormalizer`, and `OmrLayoutVerificationPort`, it invokes the existing `OmrTemplateDiagnosticRunner`/`OmrDiagnosticRequestBuilder` + detection seam and returns `OmrPreparedCaptureEvidence`. The runner receives only the accepted normalized layout and target snapshot; no browser path performs recognition math.

**AD-2 — Two target adapters, one interface**
- **Binds:** draft candidate artifact and immutable compiled version.
- **Prevents:** candidate rehearsals silently acting as compiled qualification.
- **Rule:** `CandidateArtifactDiagnosticTarget` exposes current artifact/native/mapping hashes and is rehearsal-only; `CompiledVersionDiagnosticTarget` exposes pinned version/native/manifest/config hashes and is qualification-capable. Every result repeats target kind/id/hashes.

**AD-3 — One deterministic proof plan**
- **Binds:** digital synthetic proof and the required `pre_shaded` / `hand_shaded` physical methods.
- **Prevents:** random retries, browser-selected answers, fabricated applicant identity, and digital/physical expected-vector drift.
- **Rule:** `OmrProofPlanner::plan(target, purpose, seed)` returns versioned `OmrProofPlan` with method-bound expected label→value vector, optional calibration-number marks only when an identity grid exists, per-page shading instructions, challenge code, seed, and plan hash. Seed = artifact/native hash + plan version + purpose + method. `OmrDigitalProofGenerator` renders a machine-filled plan; `OmrPhysicalChallengeRenderer` renders the exact method-bound sheet plus separate **Shading instructions** for the hand-shaded method. Historical `quick_rehearsal` / `full_qualification` values remain internal plan modes only.

**AD-4 — Template geometry and answer keys have separate owners**
- **Binds:** canonical compile/activation and grading review.
- **Prevents:** scanner crops/options disappearing when booklet rows lack `template_question_id`, and prevents the shared diagnostic module from owning scores.
- **Rule:** extract `OmrTemplateGeometryProjector` from `ActivateOmrConfiguration`; it idempotently projects native review manifest → version-owned pages/areas/questions/options. Canonical compile and legacy activation call it. `OmrReviewGeometryQuery` reads template geometry and merges pinned booklet correct options by validated semantic area/question coverage. Booklet pairing owns correctness; template version owns regions/options.

**AD-5 — Evidence is read-only and normalized**
- **Binds:** builder evidence review, legacy Test Capture, and grading scanner review.
- **Prevents:** provider-specific JSON in pages and scoring mutations from diagnostic UI.
- **Rule:** `OmrDiagnosticEvidence` carries target/proof hashes, captured/aligned/overlay assets, gates, marker matches, shifts, declared-option item crops/rectangles/means/threshold status, expected/detected values, timings, and safe issues. It contains no applicant binding or score command.

**AD-6 — Durable runs report real progress**
- **Binds:** digital matrix and physical method challenge/capture.
- **Prevents:** fake percentages, request timeouts, lost retries, and UI-only run state.
- **Rule:** `omr_template_verification_runs` remains the overall durable authority for `queued|preparing_proof|clean_recovery|variant_matrix|awaiting_print|awaiting_capture|analyzing_capture|needs_review|passed|failed`, phase detail, progress done/total, hashes, safe error, actor, timestamps, and optimistic version; `omr_template_verification_methods` and `omr_template_verification_method_pages` own method/page state and selection, and the run derives its physical summary from those rows. The normalized run/method/evidence rows—not the generic operation ledger, browser state, or job payload—are the recovery and qualification authority. POST starts idempotently and returns `202`; status GET polls persisted progress. Jobs lock the run and affected method/page rows, verify expected run version/target hashes, update after each actual phase/variant, and dispatch follow-on work only after commit.

**AD-7 — Qualification is derived, never checked manually**
- **Binds:** method results and activation gate.
- **Prevents:** “matrix passed” checkbox or rehearsal evidence activating production.
- **Rule:** candidate/draft `pre_shaded` and `hand_shaded` runs are rehearsal-only. Physical qualification requires a compiled target, both method plans, exact expected-vector recovery, passing marker/dimension/shift gates, a qualified profile, printer/device/paper/measurement evidence, and stored capture hashes. `RunOmrPhysicalQualification` derives pass from the run.

**AD-8 — Runtime identification is QR + pinned pair**
- **Binds:** blank-instance capture and grading scanner.
- **Prevents:** template guessing from appearance and staff selecting native JSON.
- **Rule:** signed blank-instance QR resolves immutable template version/page set; capture batch resolves active template–booklet pair; analysis requires both to match before building the request. Unreadable/absent QR uses audited manual recovery before recognition; present-invalid signature hard-fails. Internal native bundle loads automatically. Calibration challenge QR uses a distinct signed payload purpose and cannot enter applicant capture lifecycle.

**AD-9 — Shared frontend is diagnostic presentation, not workflow**
- **Binds:** setup Test Capture, canonical Stage 3, and grading review.
- **Prevents:** coupling canonical builder to grading sessions/applicants/scores, or duplicating 428/556-line diagnostic panels.
- **Rule:** extract one deep `OmrDiagnosticEvidencePanel.svelte` plus planned `OmrDiagnosticEvidenceModal.svelte` (tabs, gates, area pagination, problems filter, item evidence, return link) and one `OmrCaptureInput.svelte` (camera/upload boundary). `OmrRegionCrop.svelte` moves under the shared diagnostic module. The frontend emits read-only intents; `OmrPhysicalAssuranceCoordinator` and each caller adapter own mutations. Canonical and scanner workflows remain separate callers.

**AD-10 — Data and asset deletion order is explicit**
- **Binds:** failed compile, failed run/capture, retry, and GC.
- **Prevents:** orphan private images, deleted evidence still referenced by run rows, or version evidence lost on cleanup.
- **Rule:** create immutable asset → persist referencing row in one action boundary; on failure delete only newly-created unreferenced draft/run assets; version-owned assets never delete; GC queries references from run/challenge/capture/version rows before storage deletion. Run/challenge rows are retained per evidence policy even when failed.

### Module map

```mermaid
flowchart LR
  CAND[CandidateArtifactDiagnosticTarget] --> TARGET[OmrDiagnosticTarget]
  VER[CompiledVersionDiagnosticTarget] --> TARGET
  TARGET --> PLAN[OmrProofPlanner]
  PLAN --> DIGITAL[Digital proof renderer]
  PLAN --> PHYSICAL[Physical challenge renderer]
  DIGITAL --> PIPE[OmrCaptureAnalysisPipeline]
  CAMERA[OmrCaptureInput camera/upload] --> COORD[OmrPhysicalAssuranceCoordinator]
  COORD -- calls injected analysis port --> PIPE
  PIPE --> PREFLIGHT[OmrCapturePreflight]
  PREFLIGHT --> TURN[OmrQuarterTurnNormalizer]
  TURN --> LAYOUT[OmrLayoutVerificationPort / CropOnMarkers]
  LAYOUT --> RUNNER[Existing diagnostic/detection runner]
  TARGET --> PIPE
  RUNNER --> EVIDENCE[OmrPreparedCaptureEvidence / immutable evidence]
  COORD --> PERSIST[(attempt + method/page + audit)]
  EVIDENCE --> PERSIST
  PERSIST --> QUERY[OmrEvidenceQuery]
  QUERY --> PANEL[EvidencePanel / planned Modal]
  PANEL --> CANON[Canonical caller adapter]
  PANEL --> SCANNER[Grading caller adapter]
  MANIFEST[Native review manifest] --> PROJECTOR[OmrTemplateGeometryProjector]
  PROJECTOR --> GEOMETRY[(Template geometry rows)]
  BOOKLET[(Pinned booklet key)] --> REVIEW[OmrReviewGeometryQuery]
  GEOMETRY --> REVIEW
  REVIEW --> SCANNER
```

### Persistence seed

| table | ownership | required fields |
|---|---|---|
| `omr_template_verification_runs` | draft XOR version target | overall purpose/status/phase, progress, target/artifact/native/manifest/config hashes, proof-plan hash, derived method summary, safe error, actor, timestamps, version |
| `omr_template_verification_methods` | verification run + method | unique run+method, `method` (`pre_shaded|hand_shaded`), method state, plan/challenge/page summary, version, target/plan/vector hashes |
| `omr_template_verification_method_pages` | verification method + page | unique method+page, required flag, page state/version, audited `selected_attempt_id` pointer to a same-method/page passed attempt |
| `omr_physical_challenges` | verification run + method | immutable method, internal mode (`quick|full` only for historical compatibility), method-bound target/plan hashes, expected vector, instruction manifest, signed QR/display code, sheet/guide asset ids, page manifest |
| `omr_template_verification_captures` | verification run + method/page/attempt | method, page, positive attempt number/state (`active|passed|failed|superseded`), typed safe failure reason, input/aligned/overlay/evidence asset ids+hashes, orientation, outcome/gates, superseded-by attempt/reason, printer/device/paper/measurements, created/finished timestamps |
| `omr_template_verification_item_evidence` | capture + item | one row per capture+item with `area_key`, `area_position`, `question_no`, `item_id`, declared option set, inline option evidence, expected/detected/state/means, private crop references, row version |

Images remain immutable `omr_template_assets`; rows reference asset ids and never embed image bytes. Additive DB CHECKs enforce exactly one run target, method/state/attempt enums, page/selection identity, phase/status enums, internal mode, and compiled-only qualification. The run remains overall durable authority and derives its summary from method rows.

### Complexity and deletion rules

- `Capture.svelte` remains grading orchestration but loses capture-input and evidence-rendering implementation; do not rewrite unrelated gallery/batch/review state.
- `StudioExportVerifyPanel.svelte` becomes verification-run orchestration and uses shared modules; delete duplicated camera/upload/proof-tab/item-evidence code.
- `Templates/TestCapturePanel.svelte` becomes a thin caller or is deleted after its show page uses the shared modules.
- `ActivateOmrConfiguration` delegates geometry persistence to `OmrTemplateGeometryProjector`; no second canonical projector.
- Controllers validate/request-project/delegate only. Actions own transitions. Query modules own page projections.
- No generic OMR “service registry,” no score callbacks in shared UI, no polymorphic image ownership, and no compatibility aliases after all callers migrate.

## Adapters

| adapter | preflight | conversion | page output | notes |
|---|---|---|---|---|
| `html` | sanitizer allowlist; scripts/events/remote/iframes rejected; dynamic-looking tokens rejected unless `data-omr-overlay` | existing HTML→PDF path once | 300-PPI page images + mm size | dynamic slots = fixed `data-omr-overlay`; plain static text fine |
| `docx` | zip magic, member cap, zip-bomb ratio, `content-types`/`document.xml` present, no VBA/macros | LibreOffice headless → PDF once (queue worker) | same | result-sheet DOCX pattern |
| `pdf` | xref parse, page count ≤ cap, no encryption/password, MediaBox size/orientation per page | page rasterization | same | mixed page sizes → typed reject list |
| `image` | MIME+magic, EXIF orientation, no-profile/sRGB acceptance, non-sRGB ICC conversion only through the researched deterministic pipeline or typed `image_icc_unsupported`, alpha flatten white, DPI floor | n/a (single page; multipage TIFF rejected v1) | same | authoring photo → mandatory manual quad rectification + quality gates |
| `preset` | solver draft exists | existing rendered PDF's actual page box measured; normalized physical transform of `fieldBlocks` | exact mm size | parity checks; no fixed PPI-ratio transform |

All adapters return `OmrSourceIngestionResult` through `OmrSourceAdapterRegistry`. Conversion runs as `RenderOmrSourcePagesJob` (queued, progress/cancel/retry).

## Formulas and limits

- `px = round(mm × 300 / 25.4)`; `mm = px × 25.4 / 300`.
- Preset normalized transform from ACTUAL rendered-PDF page dimensions: `x_new = round(x_old / old_page_width × new_page_width)`, same for y/w/h; normalized regions preserved. No fixed PPI ratio (242 PPI label is not exact physical DPI).
- Alignment scale `s`; downscale always allowed (`0 < s ≤ 1`); enlargement (`s > 1`) only when effective source DPI after placement ≥ source-type-aware floor (≥150 for ≥4.2 mm bubbles); offset `o = ref_canvas − s·ref_page` for the chosen 9-point reference; white padding only.
- Effective DPI `eff = min(w_px / w_in, h_px / h_in)` (research: Addmen 100-DPI floor, NEXIAM phone-capture headroom; `docs/omr-bubble-size-research.md`).
- Minimum bubble diameter `4.2 mm`; minimum option edge gap `1.26 mm` (52 px @242 geometry); below floors → `bubble_too_small`/`pitch_too_tight`.
- Marker sizing: derived from the QUALIFIED profile's physical mm (FROZEN by qualification, D5) at 300 PPI; quadrant split `w/2 × h/3`; asymmetric insets only within split. No legacy px constants carried over.
- Limits (`config/omr/canonical.php`, config-owned and boundary-tested): upload ≤ 25 MB; pages per source ≤ 20; max pixels 20M/page and 100M/job (300-PPI long bond = 2551×3898 ≈ 9.95M px) plus physical custom-size bounds (`min_paper_mm`/`max_paper_mm`, e.g. 127×178 … 216×356); conversion timeout 300 s/page; 1 conversion per draft; queue concurrency 2; blank-print chunk = 100 instances; undo stack 200 steps; autosave debounce 800 ms; snap 4px; keyboard 1px / Shift+10px.
- Regular geometry v1: options per row ∈ {4 (MCQ4), 5 (MCQ5), 10 (int 0–9)}; uniform pitch per row; overfull/irregular rows are BLOCKING until staff explicitly split the block into one-label regular blocks (`explicit_split_required`), preview, then re-validate. No automatic split.

## Routes / Actions / Requests / Jobs / Services / Components

### Draft-scoped routes (`/setup/omr/templates/canonical/drafts`, capability `guidance.scoring.omr`)

| route | verb | purpose |
|---|---|---|
| `/drafts` | GET/POST | list drafts / create draft |
| `/drafts/{draft}` | GET | workflow shell (stage state, per-screen props) |
| `/drafts/{draft}` | DELETE | abandon draft (GC unreferenced draft assets only) |
| `/drafts/{draft}/source/ingest` | POST | adapter ingest (queued) |
| `/drafts/{draft}/source/ingest/{run}` | GET | progress/cancel |
| `/drafts/{draft}/source/rectify` | POST | worker `POST /v1/source-rectification` for staff-confirmed quad (server authority) |
| `/drafts/{draft}/source/pages/confirm` | POST | staff page confirmation/rejection |
| `/drafts/{draft}/compose` | POST | Stage-2 compose |
| `/drafts/{draft}/overlay` | PUT | save overlay layer |
| `/drafts/{draft}/mapping` | GET/PUT | read/save mapping (autosave endpoint, lock_version) |
| `/drafts/{draft}/marker-profile` | PUT | select marker profile (candidate list) |
| `/drafts/{draft}/verification-runs` | POST | idempotently start queued digital or method-bound candidate verification; returns 202 + status URL |
| `/drafts/{draft}/verification-runs/{run}` | GET | owner/capability-scoped persisted phase/progress/result/evidence |
| `/drafts/{draft}/verification-runs/{run}/retry` | POST | next attempt against the pinned proof plan |
| `/drafts/{draft}/verification-runs/{run}/challenges` | POST | create one explicit `pre_shaded` or `hand_shaded` challenge, its printable sheet, and (for hand-shaded) `Shading instructions` |
| `/drafts/{draft}/verification-runs/{run}/captures` | POST | submit camera/upload capture and queue analysis through `OmrPhysicalAssuranceCoordinator` |
| `/drafts/{draft}/verification-runs/{run}/captures/{capture}/select` | POST | select a same-method/page passing attempt; explicit replacement supersedes the prior selected pass under lock/audit/reason |
| `/drafts/{draft}/verification-runs/{run}/evidence` | GET | authorized immutable paginated evidence (`method`, `capture_id`, `area`, `filter`, `page`, `per_page`) |
| `/drafts/{draft}/compile` | POST | atomic compile → immutable version + frozen PDF/bundle + geometry projection (requires qualified profile + digital) |
| `/setup/omr/templates/canonical/diagnostics` | GET | staff-only diagnostics |

### Marker-profile routes

| route | verb | purpose |
|---|---|---|
| `/setup/omr/templates/canonical/marker-profiles` | GET/POST | list/create marker profile candidates |
| `/setup/omr/templates/canonical/marker-profiles/{profile}/calibration-artifact` | POST | generate SYSTEM marker-calibration sheet (four candidate markers + false-positive corpus; template-independent) |
| `/setup/omr/templates/canonical/marker-profiles/{profile}/qualify` | POST | record calibration evidence; promote ONE profile to `qualified` (others retire) |

### Version-scoped routes (post-compile)

| route | verb | purpose |
|---|---|---|
| `/setup/omr/templates/{templateVersion}/verification-runs` | POST | start compiled dual-method physical-assurance run |
| `/setup/omr/templates/{templateVersion}/verification-runs/{run}` | GET | persisted phase/result/evidence |
| `/setup/omr/templates/{templateVersion}/verification-runs/{run}/challenges` | POST | render the method-bound compiled challenge pack |
| `/setup/omr/templates/{templateVersion}/verification-runs/{run}/captures` | POST | submit compiled challenge capture through `OmrPhysicalAssuranceCoordinator` |
| `/setup/omr/templates/{templateVersion}/verification-runs/{run}/captures/{capture}/select` | POST | select a same-method/page passing attempt; explicit replacement supersedes the prior selected pass under lock/audit/reason |
| `/setup/omr/templates/{templateVersion}/verification-runs/{run}/evidence` | GET | authorized immutable paginated evidence (`method`, `capture_id`, `area`, `filter`, `page`, `per_page`) |
| `/setup/omr/templates/{templateVersion}/verify/physical` | POST | derive physical qualification from passing compiled `pre_shaded` and `hand_shaded` method runs |
| `/setup/omr/templates/{templateVersion}/activate` | POST | activation (requires compiled + qualified profile + derived physical qualification) |
| `/setup/omr/templates/{templateVersion}/blank/print` | POST | print blank instances (chunked) |
| `/setup/omr/templates/{templateVersion}/blank/instances` | GET | instance history (sets + pages) |
| `/setup/omr/templates/{templateVersion}/blank/instances/{instance}/supersede` | POST | whole-set replacement (explicit; audited; allowed on partial capture) |
| `/setup/omr/templates/{templateVersion}/blank/instances/{instance}/void` | POST | void (only while `printed`) |

### Capture-flow routes (grading, not setup builder)

| route | verb | purpose |
|---|---|---|
| `/grading/…/omr/blank-instance/register` | POST | QR capture registration (typed issues; marker registration remains authority) |
| `/grading/…/omr/blank-instance/manual-resolve` | POST | manual damaged-QR recovery (two-branch contract; audited; recognition blocked until confirmed) |

### Actions (`system/app/Assessment/Actions/Omr/Canonical/`)

`CreateOmrAuthoringDraft`, `IngestOmrSourceDocument`, `RectifyOmrSourcePage`, `ConfirmOmrSourcePages`, `ComposeOmrCanonicalPages`, `SaveOmrCanonicalOverlay`, `SaveOmrCanonicalMapping`, `SelectOmrMarkerProfile`, `GenerateOmrMarkerCalibrationArtifact`, `QualifyOmrMarkerProfile`, `RunOmrDigitalVerification`, `CompileOmrCanonicalDraft`, `RunOmrPhysicalQualification`, `ActivateOmrCanonicalTemplate`, `PrintOmrBlankInstances`, `SupersedeOmrBlankInstanceSet`, `VoidOmrBlankInstanceSet`, `RegisterOmrBlankInstanceCapture`, `ResolveOmrBlankInstanceManually`, `ResolveOmrBlankInstanceIssue`, `SelectOmrVerificationAttempt` (explicit same-method/page pass selection and supersession).

### Requests (`system/app/Http/Requests/Omr/Canonical/`)

`CreateOmrAuthoringDraftRequest`, `IngestOmrSourceRequest`, `RectifyOmrSourcePageRequest`, `ConfirmOmrSourcePagesRequest`, `ComposeOmrCanonicalRequest`, `SaveOmrOverlayRequest`, `SaveOmrMappingRequest`, `SelectOmrMarkerProfileRequest`, `GenerateOmrMarkerCalibrationArtifactRequest`, `QualifyOmrMarkerProfileRequest`, `RunOmrDigitalVerificationRequest`, `CompileOmrCanonicalDraftRequest`, `RunOmrPhysicalQualificationRequest`, `PrintOmrBlankInstancesRequest`, `SupersedeOmrBlankInstanceRequest`, `RegisterOmrBlankInstanceCaptureRequest`, `ResolveOmrBlankInstanceManualRequest`, `SelectOmrVerificationAttemptRequest` (idempotency key on every mutating request). Evidence GETs use an authorized projection request with bounded `per_page`, not a mutating idempotency path.

### Jobs

`RenderOmrSourcePagesJob` (conversion), `RenderOmrMarkerCalibrationArtifactJob`, `RenderOmrBlankInstanceBatchJob`, `RunOmrTemplateVerificationJob` (proof + clean + per-variant persisted progress), `AnalyzeOmrTemplateVerificationCaptureJob` (camera/upload evidence), `GcOmrCanonicalTempAssetsJob`. `GenerateOmrDigitalProofJob` and `RunOmrNoGoMatrixJob` are folded into the durable verification job and deleted after callers migrate.

### Shared diagnostic modules

`OmrDiagnosticTarget` + candidate/version adapters; `OmrProofPlanner`, `OmrProofPlan`, `OmrPhysicalChallengeRenderer`; `OmrCapturePreflight`, `OmrQuarterTurnNormalizer`, existing `OmrLayoutVerificationPort` with `CropOnMarkers`, `OmrCaptureAnalysisPipeline` → immutable `OmrPreparedCaptureEvidence`; `OmrPhysicalAssuranceCoordinator`; `OmrEvidenceQuery`; `OmrDiagnosticEvidencePanel` + planned `OmrDiagnosticEvidenceModal`; `OmrTemplateDiagnosticRunner`, `OmrDiagnosticEvidence`; `OmrTemplateGeometryProjector`; `OmrReviewGeometryQuery`. Existing `OmrDiagnosticRequestBuilder`, detection/layout ports, OMRChecker adapter, native expansion, and unsafe-shift gates remain the implementation seams; no duplicate crop/detection implementation is added.

### Worker (`docker/inference/`)

Extend the EXISTING `/v1/layout-verification` endpoint (`server.py`, child `verify.py` behind the server route — NOT a new HTTP endpoint) so its multipart/result payload additionally carries item evidence (per-item declared-option-set rects, crops, means, threshold delta/status, field-block shifts, marker matches) and source/mapping/bundle hashes; the existing HMAC envelope is retained. Add a new bounded child `rectify.py` served as `POST /v1/source-rectification` in `server.py` (same child-process/HMAC envelope pattern) accepting staff-confirmed four points + image and returning the rectified raster + quality metrics. Add an optional QR-decode passthrough for blank-instance verification; new `test_corner_false_positive.py`; new fixtures in `generate_fixture.py` (corner decorations, partial markers, imported borders, wrong-marker, wrong-instance, superseded/duplicate page sets). `detect.py` recognition untouched.

### Shared and workflow Svelte modules

- `resources/js/Components/Omr/Diagnostics/OmrDiagnosticEvidencePanel.svelte`: deep read-only evidence presentation.
- `resources/js/Components/Omr/Diagnostics/OmrDiagnosticEvidenceModal.svelte`: planned responsive modal wrapper for the shared evidence panel (wide columns/tablet tabs/phone read-only).
- `resources/js/Components/Omr/Diagnostics/OmrCaptureInput.svelte`: camera/upload input; `OmrCapturePreflight` remains the server analysis boundary.
- `resources/js/Components/Omr/Diagnostics/OmrRegionCrop.svelte`: lazy aligned-region crop and declared-option markers.
- Canonical `StudioExportVerifyPanel.svelte` and legacy `Templates/TestCapturePanel.svelte` become workflow callers.
- Grading `Capture.svelte` retains batch/applicant/review/score orchestration and calls shared evidence presentation; no wholesale scanner redesign in this cut.

## UX IA and wireframes

IA: `Setup › OMR Configuration › Templates › Canonical authoring`. Three staff-facing top stages: Sheet Designer/Source Preparation → Recognition Mapping → Verification & Test. Verification presents five persisted checkpoints: **Digital check → Physical tests → Capture → Evidence review → Qualification readiness**. Domain stages and the compile pivot remain server-owned; Blank print appears only after activation. The earlier checkpoint labels remain historical implementation terminology in completed §35 records only.

### Stage wireframes

**1 Start — source selection**
```
┌ Canonical authoring · new draft ───────────────────────────────┐
│ Choose source                                        [Create]  │
│ ┌──────────┐ ┌──────────┐ ┌──────────┐ ┌──────────┐ ┌───────┐ │
│ │ HTML     │ │ DOCX     │ │ PDF      │ │ Image    │ │Preset │ │
│ │ sanitized│ │ LibreOfc │ │ MediaBox │ │ photo ok │ │solver │ │
│ └──────────┘ └──────────┘ └──────────┘ └──────────┘ └───────┘ │
│ Existing drafts: AQ-2026-01 (mapping_complete) · open · delete │
└────────────────────────────────────────────────────────────────┘
```

**2 Convert/inspect — progress, metadata, photo quad**
```
│ Uploaded: source.pdf (18 MB, sha256 9f2c…)      [Convert] [X]  │
│ Progress: page 3/8 ████████░░ 62%  · [Cancel] [Retry]          │
│ Detected: long bond 216×330 mm · 8 pages · orientation ok      │
│ ┌ photo quad (image sources only) ───────────────────────────┐ │
│ │ drag four corners → quality gates: edge 0.8 ✓ ratio ✓ dpi ✓│ │
│ │ [Confirm rectified page]  [Reject: illegible]              │ │
│ └────────────────────────────────────────────────────────────┘ │
```

**3 Prepare — three-column controls/preview/layers**
```
│ Controls            │ Preview                  │ Layers         │
│ Paper 216×330 mm    │ ┌──────────────────────┐ │ ☑ printer-safe │
│ PPI 300 (locked)    │ │ raster 300 PPI       │ │ ☑ marker inset │
│ Printer margin mm   │ │ margins/alignment    │ │ ☑ content zone │
│  T6 R6 B6 L6        │ │ ghost frame + 9-pt   │ │ ☑ markers      │
│ Marker inset mm     │ │ alignment dots       │ │ ☐ grid         │
│  T22 R22 B22 L22    │ │                      │ │                │
│ Content margin mm…  │ │                      │ │ collisions: 0  │
│ Scale 1.00 (100%)   │ └──────────────────────┘ │ [Confirm page] │
│ Align: center [9-pt]│ ⚠ DPI after placement:  │                │
└─────────────────────┴──────────────────────────┴────────────────┘
```

**4 Overlay/tag editor**
```
│ Overlay scope: [template-time] [print-job] [blank-instance]    │
│ Box: Institution header · tags: [institution] [text] [logo]    │
│ Drag/resize on raster; snap 4px; NO applicant tags (blocked)   │
│ Dynamic slot (HTML): <div data-omr-overlay="blank_instance_qr">│
│ [Add box] [Tag picker (closed set)] [Delete]  Save ● saved     │
└────────────────────────────────────────────────────────────────┘
```

**5 Map** (see full wireframe below)
```
│ ┌───────────────────────── raster 300 PPI ─────────────────────┐ │
│ │  [marker]  Institution header overlay            [marker]    │ │
│ │  NAME (PRINT): ______  QR slot (blank-instance)              │ │
│ │  ┌── Block 1 ─────────────────────────────────────────────┐  │ │
│ │  │ Q1  ○ A ○ B ○ C ○ D   ← grid rows; row selected        │  │ │
│ │  └────────────────────────────────────────────────────────┘  │ │
│ │              [marker]                           [marker]     │ │
│ └───────────────────────────────────────────────────────────────┘ │
│ Inspector: block 1 · origin (402, 1350) px · rows 25 · options 4 │
│ pitch R 80 / O 54.6 px · bubble 50 px (4.2 mm)                   │
│ ⚠ overfull row Q12: explicit split required (never automatic)   │
│ [Add block] [Grid] [Per-row] [Split block] [Overlay] [Undo][Redo]│
│ Save: ● saved · ○ saving… · ⚠ conflict (stale draft, lock v12)   │
└──────────────────────────────────────────────────────────────────┘
```

**Verification & Test — five persisted checkpoints**
```
│ 1 Digital check                                               │
│   ✓ prepare plan  ✓ render  ● clean recovery  ○ variant 3/10   │
│   Current: rotation · persisted progress · [Retry]              │
│                                                                │
│ 2 Physical tests                                               │
│   [Pre-shaded test]        [Hand-shaded test]                  │
│   [Prepare] [Print]        [Prepare] [Shading instructions]    │
│                                                                │
│ 3 Capture                                                      │
│   Select method · [Device camera] [Upload photo/scan]          │
│   preflight → analyze · method/page status stays separate       │
│                                                                │
│ 4 Evidence review                                              │
│   area [All areas] [Aptitude 1–6] [Identity] [Calibration]      │
│   [Input] [Aligned] [Recognition overlay] · gates              │
│   [Mismatches only] · area 2 · page 1/1 · 25 rows               │
│   Q37 expected C / detected B / crop+means                     │
│   [Previous] [Next] · [Return to Recognition Mapping]           │
│                                                                │
│ 5 Qualification readiness                                      │
│   Candidate methods: Rehearsal only                            │
│   Compiled dual methods: printer/device/paper measurements      │
│   [Compile] → [Record qualification] → [Activate]              │
└────────────────────────────────────────────────────────────────┘
```

The progress list reflects durable run phases and completed variants, never timer animation. **Shading instructions** is separate from the exact sheet. Candidate evidence cannot qualify. The shared evidence panel is read-only; canonical workflow owns compile/qualification and grading workflow owns review/scores.

**9 Blank print**
```
│ Quantity: [500] · copies/chunk: 100 · [Print] [Cancel]          │
│ Chunk 3/5 ████████░░ 60% · per-item statuses · [Download ZIP]   │
│ History: set #12 NI-… printed · captured(3/4 pages) · supersede │
│ Manual QR recovery:                                            │
│  undecodable/absent QR → enter display code [Resolve]          │
│  ⚠ instance_resolved_manually — audited; recognition blocked   │
│  until confirm. Present-but-invalid signature → hard reject,   │
│  no override.                                                  │
└────────────────────────────────────────────────────────────────┘
```

### Per-stage state / microcopy table

| Stage | primary CTA | blocked copy | error/retry | progress/cancel | success | conflict/unsaved | focus return |
|---|---|---|---|---|---|---|---|
| Start | Create draft | no source kind selected: "Choose a source type" | ingest list failed → Retry | — | draft created → next | — | back to adapter cards |
| Convert | Confirm pages / Confirm quad | "Confirm every page before continuing" | typed ingest error + corrective sentence → Retry/Replace | % + Cancel/Retry | pages confirmed | re-ingest voids confirmations (warn) | return to failed page |
| Prepare | Confirm page composition | "Resolve collisions / DPI warning first" | composition error → Re-open controls | ghost frame + saving | page_prepared | unsaved margins guard | return to offending control |
| Overlay | Save overlay | "Select a tag from the allowed set" | tag_forbidden: "Applicant tags are not allowed" | saving… | overlay saved | autosave conflict banner | return to box |
| Map | Save mapping | overfull/irregular: "Split this block explicitly" | validation errors named → Fix | autosave dot | mapping_complete | lock_version conflict → reload | return to selected row |
| Digital check | Start / Retry | "Current mapping and marker profile required" | named variant/worker/stale-target issue → evidence/retry | persisted phase + actual variant done/total | exact clean + declared matrix outcomes | stale target fails run | failed variant/item |
| Physical tests / Capture | Prepare or analyze the selected method | candidate methods are rehearsal only; qualification requires compiled dual methods | preflight/QR/marker/vector/gate issue → retry or mapping | persisted awaiting/analyzing phase and method/page attempts | method evidence `needs_review|passed` | new challenge explicitly changes plan hash | failed item/ID or mapping row |
| Qualification readiness | Compile → derived qualification → Activate | qualified profile + digital; qualification requires both compiled method runs | no partial compile; physical evidence issue → capture | actual job/capture state | immutable version / physical_qualified / active | version/hash mismatch fails closed | failing gate |
| Blank print | Print instances | "No active compiled version" (disabled until active); manual QR: undecodable/absent → audited confirmation; present-but-invalid signature → hard reject, no override | partial failure list → Retry chunk | chunk progress | sets printed | duplicate retry blocked (idempotency) | return to failed instance |

Phone view-only throughout the editor stages (≥1024 px required; explicit open-on-tablet message).

## State / Error catalog

Draft stages: `draft → source_confirmed → page_prepared → mapping_complete → digital_verified → compiled`. Compiled version status: `draft` (immutable) → `active` (activation swap) → `retired`. Marker profile status: `candidate → qualified | retired` (single-qualified invariant).

Typed errors (all carry HTTP status, corrective copy, and a retry/recover path): `unsupported_source`, `hostile_docx`, `zip_bomb`, `macro_rejected`, `encrypted_pdf`, `invalid_pdf_xref`, `page_count_over_cap`, `pixel_budget_exceeded` (per-page/job), `paper_out_of_bounds`, `unsanitizable_html`, `dynamic_token_rejected`, `remote_asset_forbidden`, `image_icc_unsupported`, `transparency_unflattenable`, `insufficient_resolution` (incl. enlargement DPI gate), `quad_confirmation_required`, `quad_quality_failed`, `page_not_confirmed`, `mixed_page_sizes`, `composition_failed`, `marker_missing`, `marker_mismatch`, `marker_quadrant_violation`, `corner_false_positive`, `marker_profile_unqualified` (compile/activation gate), `marker_profile_not_selected`, `tag_forbidden` (applicant tag), `overlay_invalid`, `mapping_invalid`, `bubble_too_small`, `pitch_too_tight`, `overfull_row`, `irregular_options`, `explicit_split_required`, `page_parity_mismatch`, `stale_mapping`, `verification_invalidated`, `digital_verification_failed`, `no_go_variant_failed`, `compile_gate_missing`, `compile_failed`, `physical_evidence_missing`, `activation_gate_missing`, `draft_not_found`, `concurrency_conflict` (draft `lock_version`), `asset_owner_violation`, `duplicate_instance`, `page_already_captured`, `page_missing_from_set`, `qr_signature_invalid`, `qr_key_unknown`, `tamper_detected`, `template_mismatch`, `superseded_instance`, `page_set_reused`, `instance_resolved_manually` (recorded outcome, not an error), `idempotency_conflict`.

Verification/scanner additions: `verification_run_stale`, `proof_plan_invalid`, `challenge_mode_invalid`, `candidate_not_qualification_capable`, `challenge_qr_mismatch`, `expected_vector_mismatch`, `orientation_candidate_failed`, `geometry_projection_missing`, `geometry_projection_stale`, `pair_geometry_coverage_mismatch`, `pair_option_set_mismatch`, `capture_attempt_active`, `evidence_query_failed`, `evidence_asset_expired`, `evidence_cache_unavailable`, `qualification_run_invalid`. `No mismatches` and `No evidence yet` are typed empty projections, not failures.

## Authz / Audit / Idempotency / Concurrency

- **Authz**: every route behind `CapabilityAuthorizer` with `guidance.scoring.omr`; drafts owner-scoped for edit (authorized staff may view); manual QR recovery and marker-profile qualification additionally require the capability and are audited; diagnostics staff-only; every download re-authorizes before streaming, with immutable evidence/images using private version-keyed caching + ETag and mutable/status responses remaining `no-store`.
- **Audit**: `RecordAuditEvent` on draft create, ingest, confirm, compose, overlay save, mapping save, marker-profile selection/qualification, digital verification, compile, physical qualification, activation, blank print, supersede/void, capture registration, and MANUAL resolution — actor, draft/version/profile id, event type, hashes.
- **Idempotency**: mutating actions require an idempotency key (`newIdempotencyKey()`, `operations` table); blank-print batch retries are idempotent per chunk and per page (pinned inputs: version + page_set_no + chunk range + page_no).
- **Concurrency**: autosave optimistic lock on the DRAFT `lock_version` (`concurrency_conflict` → stale-draft banner, merge-by-reload); one conversion per draft; blank-print chunk jobs independent with per-page statuses; marker-profile qualification is serialized (one `qualified` profile); compile and activation are serialized — compile validates + creates the immutable version atomically (no partial version), activation locks/switches the active version atomically with the previous active remaining live until commit. Terminal lifecycle transitions are enforced in the actions and covered by tests.

## Migration / Rollback

1. Phase 1 (parity): add the canonical capability behind flag `omr.canonical.enabled`; solver = preset adapter; old builder remains default. SEMANTIC parity checklist using normalized transforms from actual page dimensions: same pages/labels/options, physical centers/regions within declared tolerance, normalized review regions within tolerance, deterministic recognition exactness, visual diff threshold. Hash equality only for repeated canonical runs with identical inputs.
2. Phase 2 (cutover): hide old builder after checklist; canonical workflow is the only entry; delete old builder code cleanly (no dual builder, no re-export shims).
3. Historical markerless templates: immutable, scan-only (`CropPage`) forever; canonical markers apply to NEW activations only.
4. Rollback (honest, two phases): during the feature-flag/parity phase, rollback = flip `omr.canonical.enabled` off / restore the previous route (old builder remains available). AFTER the clean-cut deletion, rollback = deploy the previous application release while KEEPING all additive canonical tables and data (drafts, assets, instances) — the code returns, the data survives (forward-compatible deployment rollback). Migration `down()`/table drops are for clean test/dev teardown ONLY, with an explicit data-loss warning (they destroy drafts/assets/instances and do NOT restore deleted code); they are never an operational production rollback path.

## Tests

- **Unit**: `OmrPageDimensionMathTest` (mm↔px rounding, normalized preset transform from actual page dims, 9-point alignment, scale bounds incl. DPI-gated enlargement, padding-only, effective DPI, pixel budgets, paper bounds), `OmrMarkerProfileTest` (candidates, template-independent calibration-artifact qualification, single-qualified promotion, insets-only editing, compile gate `marker_profile_unqualified`), `OmrMarkerCalibrationTest` (calibration sheet renders four candidate markers + false-positive corpus via the canonical renderer, bound to marker asset hash + renderer version, NO template version required), `OmrQrPayloadTest` (sign/verify HMAC via keyring, forged payload rejection, key-rotation verification, unknown key → `qr_key_unknown`, `qr_manifest_hash` composition from ordered page payload hashes), `OmrOverlaySpecTest` (closed tag set, applicant-tag rejection, no-reflow, `data-omr-overlay` slots, dynamic-token rejection), `OmrMappingValidatorTest` (regular geometry, collisions, min sizes, page parity, `overfull_row`/`irregular_options` blocking, explicit split recheck), `OmrBlankInstanceServiceTest` (≥128-bit codes, unique checksummed display codes, lifecycle incl. terminal rules and partial-capture semantics, page rows, page_set_no monotonicity, constraint enforcement).
- **Adapter**: `OmrSourceAdapterTest` — HTML sanitization + slot markers + dynamic-token rejection, DOCX (zip bomb/macro rejected), PDF (encrypted rejected, MediaBox parsed), image (EXIF/ICC/alpha/DPI), preset normalized-transform parity.
- **Feature**: `OmrCanonicalAuthoringTest` (draft stage transitions incl. `digital_verified → compiled`, gates block incl. qualified-profile gate, hash invalidation, atomic compile with no partial version, `compile_gate_missing`, read-only compiled versions, previous-active-live, lock_version conflict), `OmrTemplateAssetOwnershipTest` (exactly-one-owner via real FKs, immutable writes, copy-pin on compile, provenance never GC'd, GC of unreferenced draft/temp only), `OmrBlankInstanceLifecycleTest` (print→captured/superseded/void incl. terminal rules, partial-capture stays `printed` until all pages captured, explicit audited supersede of partial capture, per-page rows, typed issues, idempotent retry, DB constraint violations), `OmrBlankPrintChunkTest` (chunking, manifest/ZIP with page order, failed instance never `printed`, successful instances downloadable), `OmrManualRecoveryTest` (present-but-invalid payload is a hard error manual entry cannot override; undecodable/absent payload resolves via display code with `instance_resolved_manually`, capability+audit, recognition blocked until confirmed), `OmrDigitalProofTest` (draft-scoped booklet-independent vector; identity only when identity grid mapped — no fabricated identity; booklet compatibility when paired; post-compile hash parity smoke), `OmrNoGoMatrixTest` (every variant outcome), `OmrPhysicalQualificationTest` (version-scoped after compile, evidence binding to version+renderer+marker profile, printer/device/paper recorded, `physical_evidence_missing`), `OmrCanonicalAuthzTest` (denied without capability, audited actions, staff-only diagnostics).
- **Python worker**: `test_corner_false_positive.py` (decorations/partial markers/imported borders → no registration), item-evidence payload contract within the existing `/v1/layout-verification` response, and `test_source_rectification.py` (staff-confirmed quad → rectified raster + quality metrics; HMAC envelope).
- **Browser**: stage flow incl. compile-gate and physical-after-compile sequencing, SVG editor (px scene, 4px snap, keyboard/touch/undo/autosave/conflict/accessibility), per-stage states and microcopy, explicit-split UX, blank print chunk UI + per-page states, manual recovery UI, Test-capture per-item evidence + return-to-row, actual-size print warning surfaces.
- Seeds/handoff: `OmrCanonicalDemoSeeder` seeds five authoring drafts at useful stages (one per adapter kind) and MAY compile the digitally verified examples, but MUST NOT fabricate physical qualification or activate supplier templates; marker profiles are seeded as candidates only; credentials and recreate steps recorded in `HANDOFF.md`.
- **Shared verification/scanner**: `OmrProofPlanTest`, `OmrTemplateGeometryProjectorTest`, `OmrTemplateVerificationRunTest`, `OmrPhysicalChallengeTest`; contract tests for candidate/version targets and normalized evidence; canonical compile→pair→grading props prove exact nonzero item/option geometry and correct-option merge; camera/upload equivalence; candidate cannot qualify; compiled `pre_shaded` and `hand_shaded` method runs derive qualification together.
- **Complexity regression**: imports/static checks prove one projector, one evidence panel, one capture input, no duplicate native expansion/detector, no geometry fallback, and no shared-module imports of grading/applicant/score actions.

## Risks / Trade-offs

- **[Risk] LibreOffice/HTML raster drift across environments** → pin converter images/versions; converter version + settings hashed into provenance; semantic parity checklist compares tolerances.
- **[Risk] Authoring photos without print edges cannot auto-rectify** → mandatory manual quad confirmation with quality gates; typed failure otherwise.
- **[Risk] Corner-pattern false positives register wrong geometry (incl. imported borders)** → dedicated fixture corpus + `test_corner_false_positive.py` gate before any activation; supplier borders are never auto-rejected, only proven non-registering; only the system-generated registration border is absent by design.
- **[Risk] Physical printer margins and dialog Fit settings vary** → independent per-side margins, actual-size instruction/warning, measured-output verification in physical qualification; later printer profiles may warn/require policy qualification. Software never claims to enforce external settings.
- **[Risk] Unqualified marker profiles selected for activation** → versioned marker-profile domain with candidate→qualified promotion on evidence; compile and activation hard-block on `marker_profile_unqualified`.
- **[Risk] Enlargement invents detail** → source-type-aware effective-DPI gate rejects any placement whose effective DPI after scaling falls below the floor.
- **[Risk] QR forgery/swap or key compromise** → signed/versioned payload with keyring, stored payload hashes + key id + set-level manifest hash; typed tamper/mismatch/unknown-key issues; manual recovery is an explicit audited fallback that never overrides a present-but-invalid payload; QR advisory only — marker registration remains the recognition authority.
- **[Risk] Old-builder parity drift** → semantic parity checklist (normalized transforms) is a stop gate before hiding/deleting; clean cut, no dual builder; hash equality only for identical canonical runs.
- **[Trade-off] Image-backed PDF over vector** → provable exact-size print authority at the cost of larger files; acceptable for sheet printing.
- **[Trade-off] One size/orientation per template in v1** → simpler validator/editor; mixed sizes rejected with a typed list until v2.
- **[Trade-off] Draft staging doubles persistence (drafts + versions)** → necessary to keep the immutable version table clean; compile is the single atomic hand-off and the physical-qualification anchor.
- **[Risk] Shared diagnostic UI grows grading authority** → normalized evidence is read-only; workflow commands stay in canonical/grading callers and import checks enforce the direction.
- **[Risk] Canonical per-item scanner crops use missing legacy links** → template-owned projector/query is a stop gate before scanner adoption; no full-page fallback regions.
- **[Risk] Human shading variance obscures geometry defects** → digital and pre-shaded machine-filled plans isolate engine geometry; the hand-shaded method isolates usability and mark-density behavior; only a compiled dual-method run with exact recovery may qualify.
- **[Trade-off] Dedicated verification-run tables over generic operations payload** → more schema, but truthful progress, retries, evidence provenance, and qualification gates remain local and queryable.
## 36. Stage 3 dual physical assurance and evidence review (implementation work pending)

This append-only addendum is the binding design for Stage 3. Earlier `quick` / `full` labels and the two-line “Shading guide” presentation remain useful historical context and internal plan modes, but they are not staff choices. The staff-facing methods are exactly `Pre-shaded test` and `Hand-shaded test`; the hand method's separate printable artifact is labelled `Shading instructions`.

### 36.1 Binding scope, sequence, and terminology

- Stage 3 is the persisted sequence `Digital check → Physical tests → Capture → Evidence review → Qualification readiness`.
- The lifecycle invariant remains `digital → marker profile readiness → compile → compiled dual physical tests → qualification → activation`.
- Both physical methods are REQUIRED for a physical-assurance pass and may be completed in either order. Each method has independent state, challenge, capture, evidence, and attempts; one method never writes or clears the other method's state.
- `Pre-shaded test` fills every mapped answer from a deterministic expected vector. Staff print the exact target sheet at `100% / actual size`, then capture it; candidate sheets are rehearsal-only and final qualification reruns the method on the immutable compiled sheet. It exercises printer, paper, camera/scanner, four-marker `CropOnMarkers`, alignment, and full-position recognition.
- `Hand-shaded test` prints a blank challenge sheet with a signed calibration-purpose QR plus concise `Shading instructions`. Staff manually shade the deterministic target-bound default sample: first/middle/last item of each of six sections (18 marks), option-balanced across A/B/C/D, plus deterministic calibration marks (calibration-number marks only when a mapped calibration-number grid exists, never a fabricated identity field). The operator records the medium as `HB/#2 pencil` or `dark black pen`.
- Candidate/draft runs are rehearsal-only even if both methods pass. They can expose evidence and improve mapping, but they can never set `physical_qualified` or activate a version.
- Marker-profile qualification remains the separate template-independent calibration-artifact workflow. Compile still requires a `qualified` marker profile; template rehearsal never promotes a marker profile.
- Final template qualification is post-compile only and reruns both methods against the immutable compiled version and exact compiled PDF/bundle. It requires every required page passed, exact recovery and recognition gates passed, the already-qualified marker profile, and recorded printer/device/paper/measurement evidence. Qualification is derived from those facts, never a checkbox.
- Use `pre_shaded` and `hand_shaded` as persisted/internal method values and `Pre-shaded test` and `Hand-shaded test` as UI labels. Keep `quick|full` only as internal plan modes for historical rows and compatibility; never expose them as a user method choice.

### 36.2 Deep modules, ports, and caller adapters

The implementation extends the existing diagnostic spine with small, concrete modules and one existing layout port; it does not introduce a generic workflow framework, a second detector, or a second cropper. Every module is constructed through dependency injection and exchanges typed immutable DTOs/value objects. Interfaces are reserved for real seams: the existing `OmrLayoutVerificationPort` and the narrow `OmrCaptureAnalysisPort` implemented by `OmrCaptureAnalysisPipeline`; no hypothetical adapter interfaces are introduced.

#### Immutable boundary types

- `OmrCaptureInput`: immutable submitted asset reference, MIME, byte count, pixel dimensions, page count, SHA-256, method/challenge/page binding, and target revision; it never carries applicant or score data.
- `OmrPreflightResult`: immutable accepted metadata or a typed safe failure; it contains no crop, detection, workflow, or persistence result.
- `OmrOrientationCandidate`: immutable original-asset hash, one quarter-turn (`0°|90°|180°|270°`), rotated dimensions, and temporary asset reference.
- `OmrOrientationDiagnostics`: immutable ordered candidate list with rotation timings and safe per-candidate failures.
- `OmrLayoutVerificationResult`: immutable accepted frame/aligned asset, all-four marker matches, skew/perspective diagnostics, frame dimensions, and typed gate outcome.
- `OmrCaptureAnalysisRequest`: immutable capture input, target snapshot, qualified marker profile, canonical geometry, expected-vector hash, and diagnostic options.
- `OmrPreparedCaptureEvidence`: immutable input/orientation/layout/diagnostic hashes, accepted orientation, marker/frame/shift gates, per-item evidence references, timings, and typed safe failure; it has no state-transition methods.

#### Exact module contracts

| Module/port | Owns | Input → output | Forbidden responsibilities |
|---|---|---|---|
| `OmrCapturePreflight` | Capture resource limits | `validate(OmrCaptureInput)` → `OmrPreflightResult`; checks MIME, byte, pixel, and page limits only | QR decode, orientation, crop/detection, thresholding, target lookup, state writes, or audit |
| `OmrQuarterTurnNormalizer` | Deterministic rotation candidates | `candidates(ImmutableCaptureAsset)` → ordered `OmrOrientationDiagnostics` containing exactly `0°`, `90°`, `180°`, `270°` candidates | Marker detection, crop/alignment, arbitrary-angle search, workflow persistence, or state writes |
| `OmrLayoutVerificationPort` (existing) with `CropOnMarkers` adapter | Registration and alignment | `verify(OmrOrientationCandidate, QualifiedMarkerProfile, CanonicalGeometry)` → `OmrLayoutVerificationResult`; handles small skew/perspective after quarter-turn and requires all four markers | Hough/manual/browser crop, three-marker fallback, arbitrary-angle search, recognition thresholds, score/state writes, or a new external crop provider |
| `OmrCaptureAnalysisPipeline` (`OmrCaptureAnalysisPort`) | Pure analysis orchestration | `analyze(OmrCaptureAnalysisRequest)` → `OmrPreparedCaptureEvidence`; sequence is preflight → quarter-turn candidates → layout port → existing diagnostic/detection runner | Method/run/page/attempt transitions, idempotency, locks, audit, qualification, score writes, or direct workflow mutation |
| `OmrPhysicalAssuranceCoordinator` | Physical assurance workflow boundary | `submit(OmrPhysicalCaptureCommand)` / `select(OmrAttemptSelection)` → durable attempt receipt and method/page projection; constructor-injects and calls `OmrCaptureAnalysisPort` | GD/OpenCV/threshold code, crop/detection implementation, geometry projection, score writes, or changing the other method's state |
| `OmrEvidenceQuery` | Authorized immutable evidence read | `page(OmrEvidenceScope, OmrEvidencePageRequest)` → complete `OmrEvidencePage` with rows/assets and area/page totals | Any state, score, qualification, selection, or evidence mutation; returning unauthorized data or mutable projections |
| `OmrDiagnosticEvidencePanel` + planned `OmrDiagnosticEvidenceModal` | Shared presentation | props `OmrEvidencePage`/gates/assets → read-only tabs, rows, details; emits `requestPage`, `openAsset`, `returnToMapping` intents | Fetching or mutating workflow state, selecting attempts, qualification, applicant/review/score commands, or embedding base64 |

#### Shared target and caller adapters

- `CandidateArtifactDiagnosticTarget` and `CompiledVersionDiagnosticTarget` are concrete adapters of the existing `OmrDiagnosticTarget`: the former exposes current candidate hashes and is rehearsal-only; the latter exposes pinned immutable version/native/manifest/config hashes and is qualification-capable. Results repeat target kind/id and every input hash.
- `CanonicalPhysicalAssuranceAdapter` is a thin canonical caller: it supplies the candidate/compiled target, invokes `OmrPhysicalAssuranceCoordinator`, consumes `OmrEvidenceQuery`, and owns draft/version readiness, physical qualification derivation, compile, and activation.
- `GradingCaptureAdapter` is a thin scanner caller: it supplies the pinned compiled target and template-owned geometry from `OmrTemplateGeometryProjector`/`OmrReviewGeometryQuery`, consumes the same analysis/evidence projection, and retains grading-session, applicant review, answer-key, and score authority. It cannot call canonical qualification or activation.
- Both caller adapters use the same `OmrCaptureAnalysisPipeline`, `OmrDiagnosticEvidencePanel`, and planned modal; neither reimplements capture preflight, orientation, layout verification, item evidence mapping, or crop rendering.

The dependency direction is `target snapshot → proof/challenge plan → challenge renderer → shared capture coordinator → analysis pipeline → existing diagnostic/detection runner → immutable evidence → OmrEvidenceQuery → panel/modal`, while caller adapters own their workflow commands. The grading caller may share camera/upload/evidence presentation but never canonical qualification or score-write actions. Contract tests cover the pipeline and both caller adapters; no generic workflow framework is introduced.

#### 36.2.1 Failure ownership and propagation

A failure is classified once at the deepest module that can prove it, then returned as a typed immutable result. The coordinator owns persistence of the failure on the active attempt; no lower module writes workflow state or retries itself.

| Failure boundary | Owner and typed outcome | Coordinator/caller action |
|---|---|---|
| Capture resource boundary | `OmrCapturePreflight` → MIME/byte/pixel/page-limit failure | Persist the submitted attempt as `failed` with the safe reason; do not invoke orientation or detection. |
| Rotation candidate generation | `OmrQuarterTurnNormalizer` → ordered diagnostics plus typed rotation/decode failure | Persist `failed`; retain original input and candidate diagnostics; retry appends a new attempt. |
| Registration/alignment | `OmrLayoutVerificationPort`/`CropOnMarkers` → `marker_missing`, `marker_mismatch`, or quadrant/frame gate failure | Persist `failed` or `needs_review` per existing gate policy; never run recognition on a non-all-four frame. |
| Recognition/evidence execution | Existing diagnostic/detection runner → typed unsafe-shift, threshold, or recognition outcome inside `OmrPreparedCaptureEvidence` | Coordinator persists immutable aligned/overlay/item evidence and terminal attempt outcome; it does not reinterpret thresholds. |
| Binding/idempotency/concurrency | `OmrPhysicalAssuranceCoordinator` → `challenge_qr_mismatch`, `verification_run_stale`, `capture_attempt_active`, `idempotency_conflict`, or lock conflict | Reject before a new attempt or leave prior evidence unchanged; own lock, audit, and after-commit job dispatch. |
| Attempt selection/supersession | `OmrPhysicalAssuranceCoordinator` → invalid/non-passing/mismatched selection | Reject selection; only an explicit replacement pass may supersede a selected pass with actor/reason/audit. |
| Evidence read/cache/asset authorization | `OmrEvidenceQuery` → denied, expired asset, query/cache error, or typed empty state | Return authorized error/empty projection; never mutate attempts or turn a cache failure into `No evidence`. |
| Qualification and activation | Canonical caller adapter + `OmrPhysicalQualificationDeriver` → named blocking gate | Keep method evidence unchanged; only compiled dual-method evidence can derive `physical_qualified`, and activation remains caller-owned. |

### 36.3 Method and attempt state machines

Each method owns one durable lifecycle. The two lifecycles may advance in either order, but they are never merged into one “physical passed” flag.

```text
not_started
    │ create method challenge
    ▼
challenge_ready
    │ print / select capture
    ▼
awaiting_capture
    │ upload or camera submission
    ▼
analyzing
    ├── needs_review ── staff opens evidence / retry ──> awaiting_capture
    ├── passed
    └── failed ─────── retry with a new attempt ───────> awaiting_capture
```

The method lifecycle and attempt lifecycle are separate authorities:

```text
submit capture
      │
      ▼
   active ───────────────► passed
      │                       │
      └──────────────────────► failed (typed safe reason)
                              │
selected passed + explicit replacement passed
      └── lock + actor/reason/audit ─────► superseded

failed and superseded facts are terminal; retry always appends a new attempt_no.
Only a selected passed attempt can be superseded; no generic ignore/removal transition exists.
```

- `challenge_ready` means the method plan and printable artifacts exist; it does not mean the page was printed.
- `needs_review` means analysis completed but the evidence/gate decision needs staff review; review is read-only and a retry appends another attempt.
- `passed` is method-level only when every required page has a selected passing attempt; a passing candidate method remains rehearsal-only.
- A new challenge may use the same plan hash for a retry, or a new plan hash only after an explicit plan regeneration; changing the plan never mutates old evidence.
- State transitions are action-owned, persisted, idempotent, and audited. A stale target/hash or wrong method returns `verification_run_stale`, `challenge_qr_mismatch`, or `expected_vector_mismatch` and leaves prior evidence unchanged.

Attempts are append-only evidence rows with `attempt_state` values `active|passed|failed|superseded`.

- Before submission, the client may cancel local file selection without creating an attempt. A submitted capture starts `active`; analysis terminates it as `passed` or `failed`. An accidental or unusable submitted capture remains a `failed` attempt with a typed safe reason; its input and any produced evidence are retained.
- A prior `passed` attempt may become `superseded` only when an explicitly selected replacement `passed` attempt replaces the pointer. Supersession records `superseded_by_attempt_id`, actor, reason, and timestamp; it is not a generic ignore mechanism.
- Terminal attempt facts and evidence assets are immutable. Retrying creates a new positive attempt number; it never reopens or overwrites an old attempt.
- `omr_template_verification_method_pages.selected_attempt_id` is the sole current progression pointer for each required method/page. It may point only to a same-method, same-page `passed` attempt whose target, plan, vector, and hashes match. Failed attempts are never selected and never block a later selected pass.
- Replacing a selected pass is one lock-protected transaction: validate the replacement, set the pointer, mark the old selected pass `superseded`, persist actor/reason/audit, and re-derive method readiness. No operation deletes, hides, or removes evidence from the query.
- The default summary shows the selected attempt and compact counts. Attempts beyond the summary collapse under `Earlier attempts (N)`; no bulk ignore control or five-plus-attempt wall is shown.

### 36.4 Candidate versus compiled sequencing

```text
draft digital_verified
        │
        ├─ marker profile readiness (separate calibration artifact)
        ▼
compile → immutable compiled version
        │
        ├─ Pre-shaded test (compiled target)
        ├─ Hand-shaded test (compiled target)
        │       └─ either order; both required
        ▼
evidence review → qualification readiness
        │
        ▼
derived physical_qualified → atomic activation
```

- A draft/candidate target may run both methods for rehearsal, and its method cards may show `passed`, but its qualification capability is `candidate_not_qualification_capable`.
- `CompileOmrCanonicalDraft` remains gated by current mapping, digital verification, and an already `qualified` marker profile. Compile freezes the PDF/bundle and target hashes; no physical run can silently follow a changed draft.
- Version-scoped physical runs pin the immutable compiled version, canonical renderer version, qualified marker profile, proof-plan hash, expected-vector hash, and page manifest. Any mismatch fails closed.
- Qualification readiness requires the selected passing attempt for every required page in both methods, exact marker/dimension/shift/recovery gates, all required evidence review decisions, and measurements/printer/device/paper. `RunOmrPhysicalQualification` derives `physical_qualified`; `ActivateOmrCanonicalTemplate` accepts only that derived state.
- Run31 is a historical/fixture proof of this rule: its first landscape capture failed `marker_mismatch`, its second portrait capture passed, and the run passed. The first failed attempt remains history and is not qualification poison.
- Draft1 is currently `digital_verified`, uncompiled, and selected against a candidate marker profile. It remains rehearsal-only and cannot qualify.

### 36.5 Additive persistence and constraints

The existing durable run/challenge/capture records remain the evidence authority. Additive rows/columns make method state and selection explicit without embedding image bytes or applicant identity.

| Record | Additions/required fields | Invariants |
|---|---|---|
| `omr_template_verification_runs` | Keep draft XOR compiled-version target, target/artifact/native/manifest/config hashes, proof-plan hash, truthful phase/progress, actor, safe error, and optimistic version; add physical-assurance summary derived from child method rows. | Candidate targets cannot derive `physical_qualified`; run target and all child target hashes must match. |
| `omr_template_verification_methods` | `run_id`, `method`, `method_state`, plan version/seed/hash, expected-vector hash, challenge id, required page count, summary timestamps, and version. | Unique `(run_id, method)`; `method` is `pre_shaded|hand_shaded`; state values are `not_started|challenge_ready|awaiting_capture|analyzing|needs_review|passed|failed`. |
| `omr_template_verification_method_pages` | `method_run_id`, `page_no`, required flag, `selected_attempt_id`, page state/summary, and version. | Unique `(method_run_id, page_no)`; selected attempt is same method/page, `passed`, target/plan/vector-hash equal, and not `superseded`. |
| `omr_physical_challenges` | `method`, internal `mode` (`quick|full` only), target/hash snapshot, plan version/seed/hash, expected-vector hash, signed QR payload/hash, sheet/guide asset ids/hashes, required-page manifest, and print metadata. | Challenge method is immutable; candidate challenge can never be used by version qualification; `hand_shaded` always has `Shading instructions`. |
| `omr_template_verification_captures` | `method`, `page_no`, positive `attempt_no`, `attempt_state` (`active|passed|failed|superseded`), typed safe failure reason, selected-pointer audit data, input/aligned/overlay/evidence asset ids and hashes, orientation tried/accepted, marker/gate result, superseded-by attempt/reason, printer/device/paper/measurements, actor and timestamps. | Unique `(run_id, method, page_no, attempt_no)`; evidence assets are immutable; all attempts retain history; no applicant FK. |
| `omr_template_verification_item_evidence` | Capture id, `area_key`, `area_position`, `question_no`, `item_id`, declared option set, expected/detected value, state, per-option means, threshold delta/status, crop asset id/hash, rectangle, and row version. | Unique `(capture_id, item_id)` gives one row per item, not one row per option; `(capture_id, area_key, area_position, question_no, item_id)` is the stable traversal order. Item rows are server-paginated and reference private assets instead of base64. |
| Derived qualification summary on the existing run/version authority | Version id, both selected method/page attempt ids, target/plan/vector/renderer/profile hashes, all-page gate summary, printer/device/paper/measurement values, actor, and derived timestamp. | Derived from immutable evidence; no manual boolean override; any later hash/version change invalidates readiness. No separate method or qualification authority is introduced. |

Database checks enforce method/state/attempt enums, positive page and attempt numbers, unique method/page selection, same-run foreign keys, and compiled-only qualification. The application action enforces transition and target checks because terminal lifecycle rules and selection changes need actor/reason/audit context.

#### 36.5.1 Persistence and read-flow diagram

```mermaid
flowchart LR
  SUB[Capture submission] --> COORD[OmrPhysicalAssuranceCoordinator]
  COORD --calls pure analysis--> PIPE[OmrCaptureAnalysisPipeline]
  PIPE --> PRE[OmrCapturePreflight]
  PRE --> TURN[OmrQuarterTurnNormalizer]
  TURN --> LAYOUT[OmrLayoutVerificationPort / CropOnMarkers]
  LAYOUT --> RUNNER[Existing diagnostic/detection runner]
  RUNNER --> PREP[OmrPreparedCaptureEvidence immutable]
  PREP --single after-result transaction--> ATT[(capture attempt + immutable assets)]
  ATT --> ITEM[(item evidence rows)]
  ATT --> PAGE[(method/page row)]
  PAGE --> SEL[selected_attempt_id]
  SEL --> READY[Derived method/qualification readiness]
  ITEM --> QUERY[OmrEvidenceQuery]
  QUERY --> AUTH[authorize scope first]
  AUTH --> CACHE[(private hash/version cache)]
  CACHE --> PANEL[Panel/modal read-only view]
  STATUS[mutable status/readiness/permissions] -. bypass or invalidate .-> CACHE
  COORD --> AUDIT[(audit + idempotency + lock)]
```

`PIPE` and its value objects have no workflow write edge; only `COORD` persists the immutable result and owns transitions/selection. `QUERY` reads complete item rows/assets and has no write edge. Cache keys include authorized scope plus immutable hashes/version and dimensions; mutable status never enters the immutable evidence cache.

### 36.6 Request, response, and projection contracts

#### Start or render a method challenge

- Candidate route `POST /drafts/{draft}/verification-runs/{run}/challenges` and compiled route `/templates/{templateVersion}/verification-runs/{run}/challenges` accept an explicit `method` (`pre_shaded|hand_shaded`), idempotency key, and target revision/hash; `quick|full` may be accepted only as an internal plan mode.
- The response returns `202` for queued rendering (or the existing idempotent completed response) with `run_id`, `method`, method state, status URL, plan hash, expected-vector hash, and printable sheet/`Shading instructions` asset links when ready. It does not return item crops or a large expected vector in normal status.
- Challenge and printable assets are bound to target, method, page manifest, plan hash, and signing key; a challenge cannot be submitted under the other method.

#### Submit and analyze capture

- `POST .../captures` accepts `challenge_id`, explicit `method`, `page_no`, camera/upload input, idempotency key, and the target revision/hash. Server validation compares method/challenge/page/target before persisting an `active` attempt.
- The selected method/page lock rejects a second active submission with `capture_attempt_active`; the other method remains independent and may be prepared or captured in either order.
- `202` returns only run/method/page/attempt identifiers, attempt state, method state, durable phase/progress, and status/evidence URLs. The normal status response contains no base64 crops and no 150-item evidence payload.
- `POST .../captures/{capture}/select` selects a same-method/page `passed` attempt; replacing an existing selected pass marks only that old selected pass `superseded` in the same lock-protected transaction. The replacement request requires the candidate attempt id, non-empty reason, capability, CSRF, idempotency key, and audit event. It never deletes, hides, or rewrites the input, aligned image, overlay, item evidence, or history. No post-submission removal or ignore route exists.

#### Method summary and evidence

The workflow shell receives a compact projection:

```text
physical_tests:
  required: [pre_shaded, hand_shaded]
  methods:
    pre_shaded:
      label: "Pre-shaded test"
      method_state: <locked lifecycle value>
      required_pages: <n>
      passed_pages: <n>
      selected_attempts: <n>
      attempts_total: <n>
      latest_outcome: <safe status>
      open_evidence_url: <authorized URL>
    hand_shaded:
      label: "Hand-shaded test"
      method_state: <locked lifecycle value>
      required_pages: <n>
      passed_pages: <n>
      selected_attempts: <n>
      attempts_total: <n>
      latest_outcome: <safe status>
      open_evidence_url: <authorized URL>
  qualification_readiness: <derived checklist and one next action>
```

The projection may carry page and attempt counts for server-side gate computation, but the normal sidebar renders method state, latest outcome, `Open evidence`, and one next action without progress-count copy. Technical identifiers, hashes, renderer versions, and internal mode values are hidden from normal staff UI under `Technical details`; they remain in authorized evidence responses and audit records.

`GET .../evidence` is served by `OmrEvidenceQuery` and accepts `method`, `capture_id`, `area` (`all|<canonical aptitude-area key>|identity|calibration`), `filter` (`all|mismatches`), `page`, and `per_page`; `per_page` defaults to 25 and is bounded to a maximum of 50. `capture_id` scopes the immutable attempt evidence; omitting it uses the selected attempt for the method/page projection. The default grouping is aptitude area in canonical area order. For the current six-area/150-item sheet, each area naturally contains 25 rows; identity and calibration items are separate named groups, not silently mixed into aptitude totals. An `All areas` navigation entry traverses every group.

The query returns complete evidence, never a sampled or deleted view: `total`, `mismatch_total`, `area`, `area_position`, `page`, `per_page`, `page_count`, area navigation totals/pages, `filter`, one row per item, and signed lazy asset URLs. Stable row order is `area_position → question_no → item id`; the same order is used across pages and filters. The default filter is `Mismatches only` if any item/gate problem exists, otherwise `All items`; filters change only the view and never remove evidence. Each row contains inline declared options (A–D for MCQ4, A–E for MCQ5, 0–9 for int), expected, detected, state, means, and a detail URL. Detail/crop is loaded only when its row is opened.

`OmrEvidenceQuery` authorizes the institution/resource scope before query or cache lookup and returns a typed empty state (`No mismatches` or `No evidence yet`) distinct from denied, expired-asset, and query-error states. It executes a bounded projection query with no N+1 asset/item lookups.

### 36.7 Orientation normalization and marker gate

Orientation normalization is deterministic and occurs before the existing crop authority:

1. Preflight the upload, preserve the original input asset and hash, and verify the capture is bound to the selected challenge/method/page/target.
2. Produce lossless quarter-turn candidates in fixed order `0° → 90° → 180° → 270°`; do not search arbitrary angles or mutate the original.
3. For each candidate, call the existing `CropOnMarkers` path with the challenge's qualified marker profile and current geometry. Record the orientation, four marker detections, quadrant checks, page/frame checks, and safe gate outcome.
4. Accept only a candidate with all four valid markers and valid profile/frame gates. A missing or partial set returns `marker_missing`/`marker_mismatch`; no three-marker fallback is allowed.
5. If more than one candidate appears valid, use only the existing deterministic matcher ordering/tie behavior; if no deterministic winner exists, fail closed as `marker_mismatch`. Do not add a confidence algorithm.
6. Persist the accepted orientation, normalized aligned raster, and diagnostic overlay as immutable evidence. Continue recognition only after the all-four gate; the original input remains the `Input` view.

No Hough transform, manual crop, arbitrary-angle search, new external crop library, or browser-only crop is permitted. QR decode may identify the challenge but never becomes crop or recognition authority.

### 36.8 Evidence review architecture and responsive wireframes

`OmrDiagnosticEvidencePanel` and the planned `OmrDiagnosticEvidenceModal` own presentation only. `OmrPhysicalAssuranceCoordinator` owns method/run/page/attempt transitions and selection; canonical and grading caller adapters retain qualification, review, and score-write authority. The sidebar never embeds a full evidence table:

```text
Desktop (wide)
┌ Verification & Test ───────────────────────────────────────────────┐
│ 1 Digital check ✓    2 Physical tests    3 Capture    4 Evidence   │
│ ┌ Pre-shaded test ───────────────┐ ┌ Hand-shaded test ───────────┐ │
│ │ Passed · selected pass         │ │ Needs capture                │ │
│ │ [Open evidence]                │ │ [Prepare challenge]          │ │
│ └────────────────────────────────┘ └─────────────────────────────┘ │
│ Qualification readiness                                             │
│ □ digital passed □ marker profile approved □ final sheet compiled │
│ □ pre-shaded passed □ hand-shaded passed □ measurements recorded   │
│ Next: Capture Hand-shaded test                                      │
└─────────────────────────────────────────────────────────────────────┘

Wide evidence modal
┌ Evidence · Pre-shaded test · Aptitude area 2 ───────────────────────┐
│ Area: [All areas] [Area 1] [Area 2] [Area 3] [Area 4] [Area 5] [Area 6]│
│       [Identity] [Calibration] [Close]                             │
│ [Input] [Aligned] [Recognition overlay]                              │
│ ┌ image (only active tab loaded) ┐ ┌ Mismatches only · 25 rows ┐     │
│ │                                 │ │ Q37  A B C D              │     │
│ │                                 │ │ expected C · detected B   │     │
│ │                                 │ │ state mismatch · means …  │     │
│ │                                 │ │ [Open crop/detail]         │     │
│ └─────────────────────────────────┘ └ area page 1/1 · Next       ┘     │
│ Area 2: 25 total · 2 mismatches · 1 page · All areas: 150 total      │
└──────────────────────────────────────────────────────────────────────┘
```

```text
Tablet (evidence modal is tabbed)
┌ Evidence · Hand-shaded test ───────────────────────┐
│ area [All] [Aptitude 1] [Aptitude 2] [Aptitude 3]    │
│      [Aptitude 4] [Aptitude 5] [Aptitude 6]          │
│      [Identity] [Calibration]                       │
│ [Input] [Aligned] [Recognition overlay]             │
│ Aptitude 1 · 25 total · page 1/1 · Mismatches only  │
│ Q1  A B C D · expected A · detected A · pass        │
│ Q7  A B C D · expected D · detected C · mismatch    │
│ [Previous] [Next] · [Open crop/detail]              │
└────────────────────────────────────────────────────┘

Phone (method cards stack; evidence is full-screen/read-only)
┌ Physical tests ───────────────┐
│ Pre-shaded test                │
│ Passed · selected pass         │
│ [Open evidence]                │
│ Hand-shaded test               │
│ Awaiting capture               │
│ [Prepare challenge]            │
└────────────────────────────────┘
```

- Desktop method cards/columns become stacked cards on narrow widths. Method actions are one-line controls, side-by-side on desktop and stacked on narrow screens.
- The evidence modal uses image/evidence columns on wide desktop, tabs on tablet, and a full-screen read-only surface on phone where editing/selection is not appropriate. Area navigation always includes `All areas`, the canonical aptitude-area order, and separately named `Identity`/`Calibration` groups. It shows total counts, mismatch counts, and page counts for the active area; navigation traverses every item without sampling. Only the active image/tab and opened row crop are loaded.
- The default summary shows the selected attempt and compact history count under `Earlier attempts (N)`. It does not show challenge IDs/hashes/renderer codes outside `Technical details`, does not show `Collapse all`, and does not repeat method descriptions.
- Every checkpoint has one title, one short sentence, one primary action, and at most one secondary action. Remove `(N of 5 complete)`, redundant badges, repeated descriptions, and multi-line buttons; method actions stay one line, side-by-side on desktop and stacked on narrow screens.

### 36.9 Copy and state presentation contract

Copy is concise, human, and jargon-light. Every checkpoint has one primary action and at most one secondary action.

| Surface/state | Title or sentence | Primary action | Secondary/actionable recovery |
|---|---|---|---|
| Digital check ready | `Check the mapped sheet before printing.` | `Start digital check` | `View results` |
| Physical tests | `Run both tests on the same required pages.` | `Prepare next test` | `Open evidence` |
| Pre-shaded ready | `The system fills every mapped answer.` | `Prepare Pre-shaded test` | `View plan` |
| Hand-shaded ready | `Shade the marked sample, then record your medium.` | `Prepare Hand-shaded test` | `View Shading instructions` |
| Awaiting capture | `Print at 100% / actual size, then capture this page.` | `Capture` | `Replace capture` |
| Analyzing | `Checking markers, alignment, and answers…` | `View progress` | `Cancel` only when the durable job supports cancellation |
| Needs review | `Review the evidence before choosing another attempt.` | `Open evidence` | `Capture again` |
| Failed marker gate | `We could not confirm all four markers. Try a clearer capture.` | `Capture again` | `Open evidence` |
| Passed method | `This method passed for every required page.` | `Open evidence` | `View earlier attempts` |
| Candidate restriction | `Rehearsal only. Compile before qualification.` | `Compile final sheet` | `Open marker profile` |
| Qualification ready | `All required checks are recorded.` | `Record qualification` | `Open evidence` |
| Qualification blocked | `Complete the next required check: <derived action>.` | `<one derived next action>` | `Open evidence` only when useful |
| Earlier attempts | `Earlier attempts (N)` | `View earlier attempts` | `Open evidence` when useful |

The readiness card replaces `Calibration status: Unqualified` with exactly these concise checks: `digital passed`, `marker profile approved`, `final sheet compiled`, `pre-shaded passed`, `hand-shaded passed`, and `measurements recorded`. It always derives one clear next action in deterministic order: digital check, marker-profile readiness, compile, Pre-shaded test, Hand-shaded test, measurements, then evidence/qualification. It never renders a disabled unexplained `Next`.

### 36.10 Accessibility and responsive behavior

- Method cards expose their method label, method state, required-page progress, selected attempt, and next action as one accessible group; state is conveyed by text and icon/colour together, never colour alone.
- Durable phase and analysis outcome updates use an `aria-live="polite"` region; failures include the corrective sentence and a focus return to the failed page or row.
- Camera permission, upload errors, orientation attempts, marker failure, and retry controls have labelled status text. Upload and camera controls remain keyboard reachable; touch targets are at least 44px.
- The evidence modal traps focus while open, restores focus to `Open evidence` on close, supports Escape and an explicit close button, labels each image view, and exposes the active tab/filter/page to screen readers.
- Item rows are real table/list semantics with one item per row; inline A/B/C/D options have accessible names containing option, expected, detected, and state. Crop/detail opens from the row without changing the selected attempt.
- Pagination has labelled Previous/Next controls and a page announcement. Loading, empty (`No mismatches` / `No evidence yet`), error, retry, and inaccessible/expired asset states are distinct and actionable.
- Stage editor responsiveness remains the existing contract (tablet editor at ≥1024px; phone view-only where editing is unsafe). Physical method cards stack on narrow screens. Evidence presentation uses wide columns on desktop, tabs on tablet, and full-screen/read-only on phone where appropriate. Reduced-motion settings disable progress animation; no state depends on motion.

### 36.11 Performance, security, audit, rollback, and seed contracts

**Performance, projection, and index contracts**

- Keep normal run/status/sidebar projections compact: no base64 crops, no 150-item evidence payload, no inactive method images/tabs, and no mutable readiness rows in an immutable evidence response. The status JSON budget is `status_payload_max_bytes` (default 64 KiB); the initial sidebar includes method summaries, area counts, and one next action only.
- The evidence projection fetches 25 rows by default and never more than 50. Its JSON budget is `evidence_page_payload_max_bytes` (default 256 KiB, apart from separately streamed media); first render fetches one active image/tab, and a crop is fetched only after its row detail opens. The UI never prefetches all areas or all 150 item crops.
- Measure and record `query_count`, `payload_bytes`, and `render_ms` for status/sidebar, first evidence page, area navigation, and row-detail/image requests. Configured budgets are acceptance gates: sidebar and evidence-page query counts must remain within their named query budgets, and a cache hit must not bypass authorization measurement.
- Required query indexes avoid N+1 lookups:
  - template projection rows use unique `(template_version_id, area_position)`, `(area_id, question_no)`, and `(template_question_id, option_position)` keys;
  - `omr_template_verification_method_pages` uses unique `(method_run_id, page_no)` plus `(method_run_id, page_state, page_no)`;
  - `omr_template_verification_captures` uses unique `(run_id, method, page_no, attempt_no)` plus `(run_id, method, page_no, attempt_state, created_at)`;
  - `omr_template_verification_item_evidence` uses unique `(capture_id, item_id)` plus `(capture_id, area_key, area_position, question_no, item_id)` and a state/filter index;
  - private assets use indexed content hashes and owner/version foreign keys.
  `OmrEvidenceQuery` joins the bounded item, geometry, and asset projection in one planned query (or a fixed bounded query set), never one query per item/option/image. Query plans and counts are measured in contract tests.
- Heavy rendering/analysis remains queued with truthful persisted phases, progress, cancellation, retry, one active attempt per selected method/page, and existing pixel/time/concurrency caps. Digital and each physical method report independent progress.

**Private, version-keyed cache contract**

- Evidence rows/assets are immutable after capture. The server cache key is `omr:evidence:v1:{institution_scope_hash}:{authorized_scope_hash}:{capture_hash}:{evidence_version}:{area}:{filter}:{page}:{per_page}`; a numeric capture id may be an index component only when the immutable capture/evidence hash and version are also present. No key may be based on a numeric id alone.
- Authorization and resource-scope checks run before cache lookup, `If-None-Match` evaluation, `304`, or private-asset streaming. A cache hit cannot reveal row counts, hashes, timing, or asset existence to an unauthorized actor.
- Immutable evidence JSON and hash-addressed private images use `Cache-Control: private` plus an ETag derived from the immutable evidence hash/version and projection dimensions. `If-None-Match` may return `304` only after authorization; caches are never public/shared. Mutable qualification readiness, `selected_attempt_id`, method/attempt state, permissions, and current workflow status bypass this cache or carry an explicit mutable version that invalidates it.
- Cache invalidation follows immutable evidence/version hashes and projection version, not fragile manual deletion. A cache miss, backend/cache error, or expired asset falls back to the DB/private store and returns a typed loading/error state; it must never be rendered as an empty evidence result.
- Frontend URL query or Inertia remembered state preserves method, capture, area, filter, page, `per_page`, and open tab. Refresh restores that view and conditionally refetches the immutable page and active asset after authorization; it never replays a write or attempt selection.

**Security**

- Every route uses `CapabilityAuthorizer` with `guidance.scoring.omr`, CSRF, idempotency, owner/scope checks, authorization-before-cache/304/asset, private version-keyed streaming, and the existing signed worker HMAC envelope.
- Server rechecks method, target, challenge, page, expected-vector, marker-profile, and hash bindings; the browser cannot choose an expected vector, alter geometry, select another scope, or promote a candidate. `OmrEvidenceQuery` performs no state, score, qualification, or selection write.
- Challenge QR is signed/versioned and challenge-purpose bound. A present invalid signature is a hard error; undecodable/absent payload follows the explicitly audited display-code confirmation branch. QR is identification assistance only; four-marker `CropOnMarkers` remains recognition authority.
- `OmrCapturePreflight` enforces only MIME, byte, pixel, and page limits. Adapter/source hostile-file checks remain at their own ingress boundary (magic/extension, DOCX/PDF/HTML/image checks); neither boundary accepts an unbounded payload.
- Evidence assets remain private, checksummed, immutable, and hash-addressed. Logs/metrics carry ids, hashes, timings, and typed safe outcomes only—never uploaded bytes, base64 crops, QR secrets, or applicant identity. Temp candidates are cleaned after reference checks, but version-owned provenance and failed-attempt evidence are retained. No applicant identity, score action, or applicant tag enters physical evidence.

**Audit and immutability**

- Audit challenge creation/print, capture submission, orientation outcomes, analysis, evidence opening/review, attempt selection, supersession reason, plan regeneration, measurement recording, qualification derivation, and activation with actor, target, method, page, attempt, hashes, and timestamps.
- Never physically delete a failed/accidental capture or its evidence. GC may remove only newly-created unreferenced temporary assets after reference checks; run/challenge/capture/evidence history remains per evidence policy.
- The selected pointer is auditable and replaceable; attempt facts are immutable. Grading review may annotate its own review state but cannot mutate canonical physical evidence or scoring through the shared panel.

**Rollback**

- During parity, disable the canonical flag/restore the previous route while retaining all additive rows and evidence. After clean cutover, deploy the previous release while keeping canonical tables/assets/data forward-compatible.
- Never roll back by deleting evidence, clearing selected pointers, or dropping additive tables. Migration `down()` remains test/dev teardown only with an explicit data-loss warning. The prior active template remains live until an activation transaction commits.
- A worker/projection failure leaves the attempt/run retryable with history; it does not mark another method failed or fabricate qualification.

**Seed/handoff**

- `OmrCanonicalDemoSeeder` and the active `HANDOFF.md` must show both `pre_shaded` and `hand_shaded` method cards, method states, challenge assets, and representative failed-then-selected-passing attempt history (including the Run31-shaped marker failure example where useful).
- Seeds may compile a digitally verified example, but MUST NOT seed `physical_qualified`, activation, genuine printer/device/paper measurements, or a qualified marker profile. Marker profiles remain candidates unless real calibration evidence promotes one.
- Handoff records staff credentials, seeder/reset commands, expected starting state, method status/attempt examples, evidence URLs, and the explicit statement that candidate/draft physical passes are rehearsal-only.

### 36.12 Rejected alternatives and implementation boundaries

**Rejected alternatives**

- Exposing `Quick` / `Full` as the staff method choice: rejected because both physical methods are required; `quick|full` survives only as internal/historical plan mode.
- Treating hand shading as an optional guide or folding it into pre-shaded capture: rejected because human mark density, incomplete marks, erasure, and medium are separate assurance evidence.
- Letting a candidate pass qualify, using a manual qualification checkbox, or inferring marker-profile qualification from template rehearsal: rejected by the compiled-only and separate-calibration invariants.
- Accepting three markers, Hough/manual/arbitrary-angle crop, a new crop provider, or a browser crop as recovery: rejected; only all-four `CropOnMarkers` after the four quarter-turn attempts is valid.
- Deleting failed captures, replacing attempt rows, or allowing a failed earlier attempt to poison a later selected pass: rejected; immutable evidence plus audited selection and explicit supersession is the history model.
- Sending all item crops/base64 in status, rendering one row per option, or duplicating the diagnostic panel in canonical and grading pages: rejected by the paginated read-only evidence contract.
- Moving recognition thresholds, `fieldBlocks`, geometry, score authority, or state transitions into the shared presentation module: rejected; existing engine and caller authorities remain.

**Junior implementation ownership (pending work; do not implement in this planning section)**

| Owner boundary | May change | Must not change | Completion proof |
|---|---|---|---|
| Challenge-plan owner | Method plan derivation, deterministic seeds, expected vectors, printable sheet/`Shading instructions` assets, plan persistence | Recognition, `fieldBlocks`, marker-profile qualification, applicant tags | Plan hash/vector fixtures prove target-bound determinism and both methods' exact assets. |
| Run/method-state owner | Method rows, method/page projections, durable transitions, idempotent challenge/capture commands | Other method state, immutable version status, generic workflow framework | State transition and stale-target tests prove independent either-order progression. |
| Capture/worker owner | Explicit method capture contract, quarter-turn normalization, existing `CropOnMarkers` invocation, orientation evidence fields | Crop algorithm, Hough fallback, threshold/recognition changes, manual crop | Run31-shaped first-failure/second-pass and all-four orientation fixtures prove history and gates. |
| Attempt-history owner | Immutable attempt rows, selected pointer, explicit supersession reason action, compact `Earlier attempts (N)` summary | Physical deletion, generic ignore/delete action, qualification bypass, score writes | Failed → later selected pass, supersession, and idempotency tests retain all assets. |
| Evidence-projection/panel owner | Shared `OmrDiagnosticEvidencePanel`, 25-row query, filters, lazy tabs/crops, modal responsive states | Caller state/qualification/grading authority, base64 payloads | Canonical and grading contract tests show identical presentation projection and isolated caller commands. |
| Qualification/activation owner | Derived six-check readiness, exact recovery/gates, printer/device/paper/measurements, compiled-only action | Marker-profile promotion, candidate qualification, manual boolean override | Draft blocks, compiled dual pass derives readiness, and old active version stays live until atomic activation. |
| Migration/seed owner | Additive constraints, private asset references, demo method states/history, HANDOFF entries | Destructive down migration, seeded qualification/activation | Constraint, reset, and handoff evidence show both methods and no fabricated qualification. |

Implementation order is intentionally narrow: persistence constraints → deterministic plans/challenge assets → method/run state → capture/orientation worker seam → attempt selection/history → evidence projection/panel → compiled qualification derivation → browser states/seeds. Every owner consumes the preceding contract and keeps changes inside the existing capability, lock, CSRF/idempotency, audit, geometry, QR, and shared diagnostic seams.
