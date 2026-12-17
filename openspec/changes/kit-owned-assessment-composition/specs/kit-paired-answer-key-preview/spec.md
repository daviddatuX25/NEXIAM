## ADDED Requirements

### Requirement: Combined answer-key preview belongs to exact kit context
The system SHALL render a paired Answer Sheet/Booklet answer-key preview only from an explicitly authorized saved kit preparation or sealed kit version. It SHALL use that context's exact sheet, Booklet/form, profile/map and current relevant revisions, not an unsaved browser selection or latest/active fallback. Moving this preview SHALL preserve the existing exact native-label/physical-position/option identity behavior rather than building another shading engine.

#### Scenario: Open paired preview from saved preparation
- **GIVEN** the saved preparation has a complete compatible composition and complete valid keys
- **WHEN** authorized staff open its current paired preview
- **THEN** the DTO identifies its exact selected component/page/mapping state and shades physical options from the exact Booklet key

#### Scenario: Reject a stale preview request
- **GIVEN** a preparation map or selected component changed after the preview context was issued
- **WHEN** a request presents the old context/revision
- **THEN** it does not display the old image/key as current or silently resolve another version

### Requirement: Missing mappings or keys do not fabricate shading
The preview SHALL distinguish missing source/geometry, unmapped/partial composition, missing key and incompatible option. Answer-key shading SHALL require the complete compatible map and valid key; an incomplete preparation SHALL instead expose an unfilled structural view and actionable compatibility report. It SHALL never default a missing key to A, remap by question number/area alone or split opaque multi-character tokens.

#### Scenario: Missing key is unavailable rather than A
- **WHEN** a mapped Booklet item has no valid corresponding key
- **THEN** the exact missing key is identified in the compatibility report and paired key shading remains unavailable rather than filling a default bubble

#### Scenario: Local numbers repeat across pages
- **WHEN** two mapped items use the same printed number on different sections/pages
- **THEN** paired shading uses the complete stable location/map identity and marks the correct page and literal option only

### Requirement: Paired media remains confidential and identity-bound
Paired preview and private media SHALL require fresh kit-scope authority plus the independent key/material privileges required for the exposed artifacts. Catalog access alone SHALL not expose confidential keys or full-resolution private source bytes. Source-purpose restrictions, uploaded-original no-print rules and existing bounded thumbnail/media behavior SHALL remain enforced. Cache identity SHALL include every relevant exact component/map/page/source hash and transformation identity, with no-store/fresh authorization where required.

#### Scenario: Kit manager lacks key visibility
- **WHEN** staff can manage a kit but lack the independent capability to inspect answer-key material
- **THEN** paired key DTO/media is denied or unavailable while permitted nonconfidential preparation information remains usable

#### Scenario: Same sheet different kit map
- **WHEN** two kits reference one sheet but different Booklet/key/mapping identities
- **THEN** a cached image or response from one kit cannot expose the other's key or be reused as the other's current paired preview

### Requirement: Intrinsic and recognition previews are not removed
The relocation SHALL remove obsolete Booklet-context paired-preview entry points after migrating their callers, while retaining sheet layout/recognition preview, Booklet content/key authoring preview and confidential physical-test guidance under their existing purpose contracts. Private recognition/expected-test evidence SHALL not be repurposed as a Booklet answer key.

#### Scenario: Independent Booklet retains its content preview
- **WHEN** staff open a Booklet without a sheet/kit association
- **THEN** its authorized intrinsic content preview still works and only the combined sheet/key action belongs to the kit

#### Scenario: Preserve uploaded-sheet recognition guidance
- **WHEN** staff inspect source-bound recognition guides or physical-test evidence in the sheet builder
- **THEN** those permitted overlays remain available without restoring a hidden sheet/profile/Booklet composition dependency or a printable uploaded master
