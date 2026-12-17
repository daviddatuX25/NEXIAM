## ADDED Requirements

Founder continuation authorizes implementing optional original-frame photo integration and a versioned limited-purpose notice/acceptance path. Live activation remains gated by the explicit purpose, ownership, selection, read-lease and measured-PDF requirements below. Upload alone never authorizes embedding or physical-photo equivalence; preserve transparent physical-affix fallback.

### Requirement: Production defaults remain physical-first and preservation-safe

Fresh production/source-database seeds SHALL leave the unvalidated generic valid-ID photocopy requirement inactive and both Allow online submission and Show optional upload on Apply disabled for document requirements, including any photo-purpose binding. The dedicated synthetic `document_submission_demo` MAY explicitly seed the optional `passport_photos` upload affordance. A rerun SHALL preserve staff-edited settings, immutable policy history and existing evidence. Existing live-policy changes SHALL use current authorized version-checked successor-policy Actions, not bulk edits of historical policies or a shared reseed. This capability SHALL NOT authorize live data mutation.

#### Scenario: Fresh production/source baseline is created
- **WHEN** the production-default seed is run against a source/institution database
- **THEN** valid_id_copy is inactive and no document/photo item becomes online-enabled implicitly

#### Scenario: Dedicated synthetic demo baseline is created
- **WHEN** the same seed is run against the exact dedicated `document_submission_demo` database
- **THEN** the `passport_photos` item may expose one optional upload on Apply, while other document controls retain their configured defaults

#### Scenario: Staff-edited policy already exists
- **WHEN** the seed reruns over a staff-edited online-enabled item
- **THEN** that choice and all historical policy/evidence snapshots are preserved rather than overwritten with seed defaults

### Requirement: Online photo upload remains distinct from print-photo use

When an authorized policy enables online submission of `passport_photos`, the existing same-attempt document workflow MAY accept one optional digital file. That fact SHALL remain distinct from the institutional requirement for two physical passport-size photos with nametags. Upload permission alone SHALL NOT embed the file into Form 1a/1b, satisfy physical evidence, or imply digital equivalence. Without the separately approved current-purpose acceptance, eligible deliberate selection and read-lease binding, both photo shapes SHALL remain transparent.

#### Scenario: One optional digital photo file is uploaded
- **WHEN** the dedicated synthetic demo exposes the passport-photo upload control
- **THEN** the interface says one optional digital file is accepted and explicitly states that two physical passport-size photos with nametags are still required

#### Scenario: Upload does not populate the downloaded form
- **WHEN** a passport-photo file is uploaded without a separately approved print-use selection/read-lease policy
- **THEN** the interface states the upload will not appear on downloaded Form 1a/1b, and both photo frames remain blank

#### Scenario: No photo is uploaded or print binding is not approved
- **WHEN** an applicant downloads Form 1a/1b without a separately authorized photo-print selection
- **THEN** both transparent photo slots preserve the original physical-affix instructions and no image is embedded

#### Scenario: Existing evidence is uploaded
- **WHEN** a same-attempt passport-photo submission exists but no print-use selection/read-lease policy is approved
- **THEN** the print context does not read its path or bytes and does not embed it

### Requirement: Photo-to-form integration requires an explicit storage and selection boundary

Before any photo is embedded, the system SHALL obtain the image through the existing same-attempt private document-submission lineage, an explicit code-owned passport-photo purpose, a current eligible raster revision, and the managed-asset read-lease boundary. It SHALL NOT infer a portrait from a generic file label, PDF, staff avatar, filesystem path or foreign asset identifier. Applicant use/selection, purpose, retention, deletion-hold and authorized staff access SHALL be explicitly approved. No photo SHALL be necessary for a valid application or paper-affix print path.

#### Scenario: Another requirement or applicant owns the selected file
- **WHEN** a request supplies a document revision that is foreign, a generic ID copy, a PDF or not bound to passport-photo purpose
- **THEN** it is not embedded and foreign bytes are not exposed

### Requirement: Bounded automatic image processing preserves the visible identity

The system SHALL reuse existing private storage and image-sanitization/orientation/resize/re-encode primitives with measured byte, pixel, dimension, deadline, concurrency and output budgets. It SHALL size a print derivative to the actual measured official frames, not assume passport size means a two-inch square. It SHALL preserve aspect ratio, visible face and name tag using fit by default; any crop SHALL be previewed and explicitly confirmed. Unsupported codecs SHALL not be promised merely because an unrelated helper supports another format.

#### Scenario: Valid rotated phone image is supplied
- **WHEN** a supported JPEG/PNG image is accepted within the approved bounds
- **THEN** the safe derivative is oriented and resized/compressed automatically, strips incidental metadata and fits both frames without stretching or unconfirmed face/name-tag cropping

#### Scenario: Image exceeds safe decode limits or processing fails
- **WHEN** the photo is oversized, unreadable, unsupported, still processing or fails sanitization
- **THEN** the applicant receives actionable feedback and can submit without it or use the physical-affix form path
- **AND** no unsafe image is embedded or falsely marked clean

#### Scenario: Photo is replaced while output is queued
- **WHEN** rendering pins photo A and a successor B becomes current
- **THEN** A is not mislabeled as B, a new current document uses the eligible selected revision, and historical artifacts retain their original photo provenance

### Requirement: Online photo convenience does not waive institutional obligations

The system SHALL preserve the official recent-photo instructions and institution-approved white-background/name-tag guidance without claiming an automated check certified them. It SHALL NOT imply that embedding a digital image waives two physical photos, manual signatures or any existing original-inspection rule. Optional collection and derivatives SHALL remain covered by actual purpose, consent, retention, access and deletion-hold authority; no new ad hoc consent checkbox or public image URL is permitted.

#### Scenario: Applicant prints an embedded photo
- **WHEN** an applicant downloads a form containing their uploaded photo
- **THEN** the UI does not claim the physical-photo requirement is satisfied unless an approved institutional policy actually establishes that equivalence

### Requirement: Clearance quick-copy is bounded assistance, not SIS integration

Authorized Registrar staff reviewing an applicant's admission clearance SHALL be able to copy already-permitted identity/contact/academic handoff fields individually or in an explicitly selected stable labeled row. The interface SHALL reuse the existing review page/dialog grammar, require a deliberate copy action and provide a selectable fallback on clipboard denial. It SHALL NOT expand generic projections to sensitive declarations, religion, internal notes, access credentials or confidential assessment data. External SIS/API integration, custom batch-import formats and recording enrollment completion are excluded.

#### Scenario: Clerk copies a known applicant value
- **WHEN** a scoped authorized clerk chooses Copy LRN or Copy full name within clearance review
- **THEN** the exact authorized value is copied, blank values remain blank and no clearance/enrollment fact changes

#### Scenario: Clipboard access is denied
- **WHEN** the browser refuses the copy operation
- **THEN** the interface reports failure honestly and exposes selectable authorized text without claiming success

#### Scenario: Unauthorized actor requests copy data
- **WHEN** an applicant, foreign-scope staff member or actor without the required clearance-view authority requests the copy projection
- **THEN** access is denied and no extra fields are exposed through the copy endpoint or page payload

### Requirement: Empty template photo slots preserve physical-affix artwork

The combined and standalone Word sources SHALL reserve named, measured image-fill shapes inside their existing photo frames without visible data macros. Empty slots SHALL remain transparent and preserve the original physical-affix instructions. Creating these authoring shapes SHALL NOT enable uploads, select an applicant image, resolve arbitrary paths, insert a fallback avatar or claim physical-photo compliance.

#### Scenario: No applicant photo flow is enabled
- **WHEN** the official form is generated using the template-only photo slots
- **THEN** both original physical-affix areas remain visible and no applicant photo or visible unresolved placeholder is printed


### Requirement: Approved original-frame sizing and fresh print-purpose acceptance

Photo placement SHALL retain the canonical Letter artwork and named Form1a83.28×76.82pt and Form1b83.28×74.55pt targets. It SHALL center and contain the complete image without stretch, face/nametag crop or neighboring-content overlap. These are approximately1.157×1.067in and1.157×1.035in reference-image canvases, NOT true2×2-inch prints. Preview SHALL truthfully show both final target proportions and actual-size limitations. Physical photos/signatures remain required under existing policy.

The founder-approved limited purpose is optional insertion of the applicant-chosen uploaded photo into official ICAT Form1a/1b, without physical equivalence or changed retention/access rules. Eligibility SHALL bind an approved immutable published notice revision explicitly associated with this purpose. An existing general upload/identity-verification receipt or merely current policy ID/digest SHALL NOT silently establish that association. New and existing applicants SHALL explicitly accept the current limited purpose through the existing policy presentation/receipt authority and deliberately select their sanitized preview, without overwriting original consent or adding an ad hoc checkbox.

#### Scenario: Existing applicant has only an older receipt
- **WHEN** an already-submitted applicant has not accepted the current approved photo-print purpose
- **THEN** the interface offers the current notice and an explicit acceptance/use path without automatically opting in
- **AND** the existing form remains downloadable with blank physical-affix frames

#### Scenario: Applicant chooses an authorized current photo
- **WHEN** fresh purpose acceptance and deliberate same-attempt eligible-preview selection are valid
- **THEN** generated output pins that selection and contains the full photo in the unchanged measured targets
- **AND** neither preview nor PDF claims a true2×2-inch print or satisfaction of physical inspection


#### Scenario: A successor notice requires a fresh photo choice
- **GIVEN** an applicant selected a photo preview under an earlier approved purpose acceptance
- **WHEN** the designated published notice advances and the applicant accepts its successor
- **THEN** accepting the notice alone SHALL NOT reactivate the earlier selection
- **AND** an earlier-acceptance preview SHALL NOT authorize a new selection
- **AND** the applicant must preview and deliberately select under the exact current acceptance, or choose blank frames
