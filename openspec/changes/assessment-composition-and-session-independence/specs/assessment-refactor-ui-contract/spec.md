## ADDED Requirements

### Requirement: Existing interfaces are a refactor constraint
The refactor MUST preserve existing staff/applicant routes, navigation, list/create/edit/detail layouts, editor stages, workflows and staff vocabulary except for necessary small functional changes to existing controls/fields (including removing obsolete inputs/attachments), selectors, labels, conditional visibility, readiness and wiring across affected surfaces. Five known incompatibilities are explicitly required examples, not an exhaustive limit: truthful conditional kit assembly/progress; trial status distinguishing not-applicable/current/stale evidence; explicit exact-kit selection in Direct Assessment; exact target-session context in scores-only imports; and exact reviewed-plan identity in OMR Test. Broader functional changes are permitted only within the existing Test Kit automated-scoring matching/paired-preview area. No new pages, major sections, wizards or redesign; substantial new workflows require approval. Backend Queries, presenters, requests, commands and frontend wiring MUST provide truthful contracts. Never fabricate ready/selected/passed values or infer first/latest/sole identity.

#### Scenario: Existing session and scoring pages
- **WHEN** existing Scheduling, Monitoring and Scoring pages consume a no-kit session or scoring-only configuration
- **THEN** their current layout/navigation/controls remain intact, no paper-selection field becomes required for logistics and absent material props are handled through a truthful compatible backend contract

#### Scenario: Contract cannot be preserved truthfully
- **WHEN** a static frontend assumption cannot represent the new backend state truthfully
- **THEN** make the necessary small correction within the existing surface and approved scope, record the exact contract and implementation proof under the relevant later task, and preserve all safety gates; do not invent props or implicit identity. A substantial workflow/UI addition, new page/major section/wizard or redesign requires approval.

### Requirement: Bounded functional UI changes preserve incumbent workflows
Necessary small functional changes MUST remain confined to existing surfaces and controls/fields, selectors, labels, conditional visibility, readiness and wiring needed to express approved backend/domain truth, including removal of obsolete inputs or attachments where required. The five known changes are explicitly required examples, not an exhaustive limit. Broader functional work is permitted only within the existing Test Kit automated-scoring matching/paired-preview area, bounded to exact saved composition, applicability, mapping issues, page/section/form navigation and earned current verification. Existing route families, surrounding layouts, editor stages, navigation, workflows and vocabulary MUST remain intact. No new pages, major sections, wizards or redesign; substantial new workflows require approval.

#### Scenario: Review exact saved matching
- **WHEN** authorized staff save a section's explicit item matching and reopen its paired preview
- **THEN** the viewer uses the acknowledged current exact component/map revisions and displays the selected form's correct native bubbles, not unsaved choices or name/order inference

#### Scenario: Partial or stale matching
- **WHEN** mapping/key/geometry is incomplete or a late response belongs to another selection/revision
- **THEN** the area shows unfilled structure and actionable issues or discards the obsolete response; it never shades a guessed answer or replaces the current selection

### Requirement: Key and protected media permissions remain independent
Paired answer-key shading MUST require fresh kit scope and separate key/material authority, exact private media context and purpose restrictions before bytes or cache reuse. Independent unfilled sheet/intrinsic Booklet previews MUST remain available under their own existing permissions. The detector and assistant-safe projections MUST NOT receive correct keys or confidential norm content.

#### Scenario: Unauthorized preview or cached key
- **WHEN** an actor lacks key authority or requests another kit/revision's private preview
- **THEN** the request and any cached/304 disclosure are denied without leaking key-shaded content or changing saved selections

### Requirement: Actual surface proof accompanies backend acceptance
Implementation completion MUST include real Compose-backed browser checks of incumbent affected surfaces, all necessary minimal functional adjustments (including but not limited to the five known cases), and the bounded matching/preview area, using truthful synthetic test-owned data and protected-data preservation. Backend tests alone MUST NOT establish UI compatibility. Required changes remain implementation work and MUST NOT be claimed complete before actually implemented and verified.

#### Scenario: Backend passes but page action is unusable
- **WHEN** integration tests pass but the existing form cannot seal/select the new configuration or a page fails to render
- **THEN** the refactor is not accepted until the adjustment is implemented within the existing-surface scope and verified, or any substantial new workflow/UI addition, new page/major section/wizard or redesign receives explicit approval.

### Requirement: Save and Lock use the existing Kit surface
Existing Kit controls MUST expose the thin draft/locked-version workflow without a new page, wizard, duplicated scoring editor or independent staff-managed preparation/map revision stages. Save MUST acknowledge the editable draft identity/revision and truthful issues; Lock MUST target that acknowledged draft and expose the resulting locked version. Required preparation/selection context MUST reach the real Action. Lock MUST NOT be presented as earned OMR verification or institutional qualification.

#### Scenario: Save reopen Lock and Edit in the existing page
- **WHEN** authorized staff select an existing Setup, Save/reopen, Lock and Edit the locked version
- **THEN** the existing page preserves its layout/navigation, shows saved issues or the exact numbered version truthfully, opens the next draft without changing the prior version, and handles nonapplicable paper/trial state without fabricated IDs or zero-of-zero readiness

### Requirement: Final-only mode uses the existing authoring and scoring surfaces
Both existing Setup editors MUST expose the final-only declaration and six construct/PR settings without subtest/item/formula/norm controls, while keeping shared identity/source fields reachable. Final-only rows MUST NOT be marked Needs Formula/Table. Existing Kit cards MUST truthfully show inapplicable materials and omit their configure/scan actions. Scoring MUST default to Aptitude Final Scores for the selected final-only definition before its first save and omit incompatible raw/norm/OMR actions in that context. This MUST NOT add a new page/wizard, duplicate scoring editor, institution-wide mode toggle or blanket removal of other authorized raw/OMR workflows.

#### Scenario: First final-only setup and score entry
- **WHEN** authorized staff author a final-only definition in either editor, reopen its Kit and open an unscored applicant
- **THEN** the existing surfaces retain their layout, shared metadata and exact selection; no dummy subtest/norm is required and the initial scoring mode is final-only without an empty raw editor

#### Scenario: Final-only context does not disable another assessment
- **WHEN** an authorized operator moves from a final-only Kit/session to a real raw/OMR Kit/session
- **THEN** its applicable existing controls return under the same capability/source decisions and no institution-wide setting has reclassified it

### Requirement: Connected final-only browser proof is mandatory
Final-only completion MUST include observed isolated Compose/browser journeys through both authoring editors, scheduled and Direct Assessment entry, save/reopen/clear/finalize, supported typed-final import/review/resume, Guidance explanation, actual Word/HTML/PDF and canvas, release and audience-safe student/academic views. Desktop and390px surfaces MUST be exercised. Focused backend passes or this planning validation MUST NOT establish integration assurance; affected existing raw/formula/OMR paths MUST also retain their behavior.

#### Scenario: Entry works but a downstream surface still assumes raw values
- **WHEN** final-score saving passes but a document, released table, readiness check or report invents raw/zero values, uses another sitting or serializes private source data
- **THEN** the final-only feature remains unaccepted until that concrete connected seam is corrected and exercised


### Requirement: Session fast entry preserves individual scoring authority
The existing session scoring page MUST retain roster-to-individual entry and offer an alternate contract-driven fast table with explicit atomic Save applicant row. Scored / Not scored counts MUST use the full eligible roster, not attendance or filtered rows. Exact Setup/Kit/sitting inputs, scales, precision, requiredness, sources and individual freeze MUST remain authoritative. Computed raw inputs MUST remain read-only; final-only MUST omit raw/norm controls. No autosave or all-roster transaction is introduced.

#### Scenario: Save one applicant without losing another draft
- **GIVEN** two applicants have edited rows
- **WHEN** staff explicitly save one row or its validation fails
- **THEN** only that row is submitted atomically and the other draft remains intact; successful saves survive another row's failure

#### Scenario: Keyboard and recovery
- **WHEN** staff use Tab, Shift+Tab, Enter or Ctrl/Cmd+Enter in an editable row
- **THEN** native control traversal remains available, Enter advances without saving and Ctrl/Cmd+Enter explicitly saves that applicant; invalid controls receive focus and failures preserve entered values
- **AND** uncertain retries preserve operation identity and exact payload, conflict requires explicit review/reload, and dirty navigation/reload warns before discard without promising persistent browser recovery

#### Scenario: Another scorer or release preparation changes the result
- **GIVEN** a row loaded an exact baseline
- **WHEN** its current scoring state changes or the individual freezes before Save
- **THEN** canonical transaction guards reject stale or frozen mutation without overwriting accepted results; another applicant's save alone does not stale this row

### Requirement: Kit matching and contextual navigation remain usable
The editable Kit matching projection MUST include the canonical selected component snapshot required by its save contract. A freshly opened unchanged review MUST NOT be reported stale because that snapshot was omitted. Genuine preparation/component changes MUST remain rejected. Kit card/detail Test Setup navigation MUST preserve exact authorized preparation/locked-edition context without creating drafts on GET or bypassing stale/cross-Kit guards. Independent material-catalog links MUST remain accessible but visually secondary to Kit configuration, with existing info popovers explaining the distinction where useful.

#### Scenario: Save a fresh section review
- **GIVEN** an authorized current draft with exact selected compatible materials
- **WHEN** staff open a section, explicitly match its items and Save
- **THEN** the review submits the canonical component vector and expected revision, acknowledges the saved draft, and reopened matching retains those exact identities
- **AND** a genuinely changed revision/vector or another Kit's context is rejected without overwriting the draft

#### Scenario: Open Test Setup without leaving the selected Kit context
- **GIVEN** an authorized Kit with an open preparation or a locked edition
- **WHEN** staff follow the Test Setup link from its card/detail
- **THEN** the existing editor resolves that exact context rather than returning404 from an omitted selection; locked inspection remains read-only and GET creates no preparation
- **AND** Sheet/Booklet catalog links remain reachable without competing with the Kit's selection/matching actions

