## ADDED Requirements

### Requirement: Booklet workspace SHALL preview answers on the selected immutable Answer Sheet
The selected Booklet workspace SHALL display actual compiled raster pages from its exact selected Answer Sheet version with question-option bubble geometry validated and normalized by the server to the raster coordinate frame. For an instrument-bound preview, the server MUST associate geometry to the exact selected immutable `OmrTemplateItemMapping` and native/review field using the mapping's template/instrument version, `test_instrument_item_id`, `subtest_id`, `native_label`, `page_no`, and `global_position`; it MUST NOT infer item/subtest identity from area/subtest names/codes, item counts, local-number coincidences, label parsing, or global ordering. Preserve typed item/subtest identity in the preview and local-key adapter. `OmrTemplateItemMapping` does not itself carry aptitude-area ID or area position. When the existing editor/save path needs those display/write fields, they MAY be supplied only by a unique exact bridge from native label/page/global position and literal option code plus normalized-region matches to the immutable physical question/option inventory; the matched question's own area foreign key/question number may then be used, and a missing/ambiguous bridge MUST NOT be guessed. Exact option tokens are opaque strings: a token such as `A-B` remains one option, not two letters or an option index. Every relevant scored item/expected position and its declared option tokens MUST have complete, unique, same-version mapping to physical geometry. If expected selected-subtest items exist but exact mapping or geometry is absent/mismatched, the preview MUST be unavailable, not ready with zero bubbles or a false missing-answer count; a mapped unanswered position remains a real missing-answer gap. Non-A generated keys MUST use the exact mapping for their persisted destination `global_position` and preserve the source item's key without reusing Set A's position mapping or changing Set-policy validation. Any explicitly unbound legacy-key path MUST stay separate; it MUST NOT be a fallback when an instrument-bound mapping is incomplete or invalid. In the typed profile-bound branch, a blank `OmrBookletSetItem.correct_option_code` MAY persist an explicitly unanswered row while preserving item/destination identity; preview and completion logic MUST treat it as unanswered and count valid non-empty allowed options, not row count. The unbound legacy branch remains unchanged unless its pre-existing contract already accepts blank values. Other key controls SHALL expose only literal option codes declared by that immutable Answer Sheet. The preview SHALL exclude identity fields and private paths. Every valid current local answer SHALL shade only its exact physical bubble immediately without a detector call or save request; changing/clearing it updates the preview immediately. This remains an authoring aid and SHALL NOT imply OMR detection, physical qualification, scoring, or session publication.

#### Scenario: Resolve a preview bubble through exact canonical mapping
- **GIVEN** the selected Booklet is bound to an immutable Answer Sheet and instrument profile with exact item/subtest/native-label/page/global-position mappings
- **WHEN** the workspace projects preview geometry for a current key row
- **THEN** the bubble identity and local key lookup use that same exact item and subtest mapping and matching native/review field, page, global position, and declared option token; area/count/name/local-number/global-order coincidence cannot substitute for the mapping

#### Scenario: Preserve a compound option token as opaque
- **GIVEN** the mapped instrument item declares the single allowed token `A-B` and the physical Answer Sheet declares that exact option
- **WHEN** staff choose or paste `A-B`
- **THEN** it is saved and shaded as one exact option code, without splitting it into A and B, translating by option index, or changing the persisted token

#### Scenario: Missing expected geometry is not an unanswered-key gap
- **GIVEN** the selected subtest has expected scored items but a required exact item/subtest/page mapping or option geometry is missing
- **WHEN** the selected Booklet workspace projects its preview
- **THEN** preview state is unavailable with a truthful mapping/geometry reason, not ready and not a zero missing-answer count

#### Scenario: Position a generated non-A key at its persisted destination
- **GIVEN** a generated non-A Set stores a source item's answer at a persisted destination `global_position`
- **WHEN** the viewer projects that Set
- **THEN** it shades the exact mapped destination bubble with the item's saved option token and does not use the corresponding Set A position or rewrite stored rows

#### Scenario: Reject mapping/profile/native-field mismatch
- **GIVEN** a mapping crosses the selected template/profile version, item/subtest, native label, page, or option inventory, or duplicates an expected slot
- **WHEN** geometry is projected
- **THEN** the preview fails closed as unavailable and does not fall back to aptitude-area aliases, question-number parsing, or positional guesses

#### Scenario: Preserve an explicitly unanswered typed key row
- **GIVEN** a profile-bound typed Set row has a known source item and exact destination but no correct option
- **WHEN** staff save or reload the Booklet and re-enter the same subtest/Set
- **THEN** the unanswered row remains bound to that item and destination, its blank `correct_option_code` shades no bubble, and completion counts only valid non-empty declared options rather than row count

#### Scenario: Clear an answer without deleting row identity
- **GIVEN** a profile-bound typed row currently has a valid option and exact destination
- **WHEN** staff clear that answer and save the Booklet
- **THEN** the request persists a blank answer for that same row, refresh/re-entry retains the unanswered item/destination, the preview shows a missing-answer gap, and finalization stays blocked until a valid key is saved

#### Scenario: Preserve key-only and stored-question Set position contracts
- **GIVEN** the Booklet uses the existing multi-set policy
- **WHEN** staff add a new profile-bound key-only Set row with no prior destination or review an existing row
- **THEN** only that new row may use its exact canonical home mapping; an existing persisted non-home destination wins and is never moved. `GenerateBookletSets` remains rejected for `answer_keys_only`, while `stored_questions` B/C/D remain tied to their actual persisted generated permutations with no home-slot fallback

#### Scenario: Leave unbound legacy key behavior unchanged
- **GIVEN** a legacy unbound key-only Booklet uses its existing save contract
- **WHEN** a staff member saves or clears an answer
- **THEN** this typed preview correction does not add blank acceptance, alter row schema, or change its existing save/Set behavior

#### Scenario: Staff selects a different Answer Sheet version
- **WHEN** a draft changes its Answer Sheet selection to another compatible immutable version
- **THEN** the workspace SHALL load only that version's authorized raster, pages, and geometry before showing its preview

#### Scenario: Staff changes a key-only answer
- **WHEN** staff chooses option C for an existing Set/aptitude/position row
- **THEN** the C bubble at that exact page and physical area position SHALL receive a graphite overlay immediately and any former selected option overlay SHALL disappear

#### Scenario: Selected sheet has a restricted option set
- **WHEN** the selected Answer Sheet declares fewer than four options for a question
- **THEN** key controls and preview geometry SHALL expose only the declared options and SHALL not shade or accept an unsupported bubble

#### Scenario: Missing answer gap is visible
- **WHEN** an expected position has no valid answer in the active Set
- **THEN** no option bubble SHALL be shaded and the preview SHALL identify the missing aptitude position in text with a keyboard-accessible navigation action

#### Scenario: Multi-set preview follows active Set
- **WHEN** multi-set mode is enabled and staff switches between Sets
- **THEN** the editor and preview SHALL use the same active Set, with stored-question B/C/D previews based on their actual generated positions rather than Set A's positional mapping

#### Scenario: Unsaved or invalid input
- **WHEN** a valid answer is entered locally but not saved
- **THEN** the preview SHALL update and be labeled unsaved without treating server finalization readiness as satisfied
- **WHEN** pasted input is invalid
- **THEN** the system SHALL preserve prior valid rows and preview overlays while showing the parse error

### Requirement: Booklet raster and geometry reads SHALL be private and version-bound
A raster page SHALL be served only to an actor authorized for the selected Booklet workspace and only when the route Booklet version, its selected immutable Answer Sheet version, page number, and raster asset all match. The response SHALL stream private bytes with an allowed image MIME, private/no-store caching, and content-type protections. The response and workspace props SHALL not expose disk/path values or protected question content beyond the actor's existing content capability. A missing, stale, malformed, or inaccessible raster/geometry SHALL produce an explicit unavailable/error state rather than fabricated geometry or a synthetic sheet.

#### Scenario: Authorized Booklet workspace reads its selected raster
- **WHEN** authorized staff opens a Booklet with a compatible selected Answer Sheet and its real raster page
- **THEN** the authorized page endpoint SHALL stream that exact version/page raster with private response headers

#### Scenario: Client substitutes another template or page
- **WHEN** a request names a raster not belonging to the Booklet's selected immutable Answer Sheet version or page
- **THEN** the server SHALL refuse the request without exposing the unrelated asset

#### Scenario: Actor lacks Booklet authorization
- **WHEN** an actor without the existing Booklet-management capability requests workspace geometry or a raster URL directly
- **THEN** the server SHALL deny access and SHALL not reveal resource existence, storage paths, geometry, or image bytes

#### Scenario: Geometry or asset integrity is unavailable
- **WHEN** a required raster is missing, hashes/mime/page identity disagree, or question geometry cannot be normalized to the raster coordinate frame
- **THEN** the UI SHALL show a truthful unavailable-preview state and SHALL not substitute a different Answer Sheet, synthetic raster, or guessed coordinates

### Requirement: Booklet live preview SHALL remain accessible and responsive
The editor and preview SHALL remain usable with keyboard and assistive technology at desktop and narrow viewport sizes. The preview SHALL preserve raster aspect ratio and keep overlays aligned during fit/zoom/page changes. Missing positions SHALL be conveyed by text and non-color indicators; finalized Booklets SHALL show the same preview read-only. Loading, denied, missing-raster, invalid-geometry, and failed-image states SHALL be distinguishable.

#### Scenario: Staff uses a narrow viewport or keyboard navigation
- **WHEN** an authorized staff member uses the Booklet workspace on a narrow screen or keyboard only
- **THEN** the key editor and preview SHALL remain reachable in a stacked/full-width layout, Set/page/gap controls SHALL be labeled and focusable, and no required action SHALL depend on color or pointer hover

#### Scenario: Finalized Booklet opens
- **WHEN** staff opens a finalized Booklet with a selected Answer Sheet
- **THEN** its page preview and saved Set key overlays SHALL render read-only and no mutation control SHALL change the frozen version
