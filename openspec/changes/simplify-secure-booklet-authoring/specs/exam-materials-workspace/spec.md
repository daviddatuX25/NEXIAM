## MODIFIED Requirements

### Requirement: Exam Materials SHALL be a simple preparation overview
`/setup/exam-materials` SHALL show exactly two primary destination cards: Current Answer Sheet and Booklets. It SHALL link to the dedicated Answer Sheet and Booklets surfaces without embedding Booklet creation, authoring, Set, key, or finalization controls. Staff-facing Exam Kit, Pair, hash, canonical-code, and engine-configuration cards SHALL be absent.

#### Scenario: Authorized staff opens Exam Materials
- **WHEN** the page loads with an Answer Sheet and Booklet records
- **THEN** it presents Answer Sheet status and a Booklet count with one action to each dedicated surface

#### Scenario: Staff starts a Booklet
- **WHEN** staff opens `/setup/exam-materials/booklets` and selects New Booklet
- **THEN** a dialog asks only for name, matching Answer Sheet when a real choice exists, and whether NEXIAM stores questions or answer keys only

### Requirement: Answer Sheet creation SHALL defer the editor-mode decision
The Answer Sheet list/create surface SHALL ask only for reference code and name. After creation, the editor SHALL ask once between Sheet Designer and Upload Document; the list/create surface SHALL NOT ask for Image, PDF, DOCX, HTML, or Standard layout.

#### Scenario: Staff creates an Answer Sheet
- **WHEN** staff submits a valid reference code and name
- **THEN** the draft opens with no persisted Stage 1 mode and the editor presents Sheet Designer and Upload Document

### Requirement: Answer Sheet and Booklet indexes SHALL share one visual-record pattern
`/setup/exam-materials/answer-sheet` and `/setup/exam-materials/booklets` SHALL use the same low-volume index grammar: page title with one create action, no search control, and one visual record row per item containing a document preview, human name, status, concise progress, and one primary action. Answer Sheet rows SHALL use the latest authorized persisted first-page raster when available. Booklet rows SHALL use a truthful structural cover: stored-question Booklets may show question/Set structure, while answer-key-only Booklets SHALL state that question content remains external and SHALL NOT fabricate a document preview.

#### Scenario: Staff distinguishes saved materials
- **WHEN** multiple Answer Sheets or Booklets exist
- **THEN** each row can be distinguished by its preview, name, mode/stage, progress, and status without opening it

#### Scenario: A saved Answer Sheet has no current raster
- **WHEN** no authorized persisted first-page preview exists
- **THEN** its row shows a stable no-preview sheet placeholder rather than a broken or synthetic image

### Requirement: Booklets SHALL have a dedicated index and workspace
`/setup/exam-materials/booklets` SHALL own the low-volume visual Booklet list and New Booklet dialog. `/setup/exam-materials/booklets/{booklet}` SHALL open the requested Booklet workspace.

#### Scenario: Staff opens Booklets
- **WHEN** authorized staff follows the Booklets action from Exam Materials
- **THEN** the dedicated index presents truthful mode-aware Booklet previews and one Manage action per row without search, Pair, or Exam Kit controls

### Requirement: Booklet work SHALL remain in one workspace
`/setup/exam-materials/booklets/{booklet}` SHALL own question/key authoring, aptitude navigation, Set generation/import, Set previews, selected Answer Sheet visibility, finalization, and read-only finalized history. The normal workflow SHALL NOT navigate through separate create, Set, Answer Key, Pair, compatibility, or Exam Kit pages.

#### Scenario: Stored-question draft opens
- **WHEN** authorized question-content staff opens a stored-question Booklet
- **THEN** the page shows aptitude progress and one focused question list/editor with Generate Sets as the next gated action

#### Scenario: Key-only draft opens
- **WHEN** staff opens a key-only Booklet
- **THEN** the page shows Set and aptitude navigation with only positions, correct answers, and import controls

### Requirement: Route cutover SHALL preserve authorized bookmarks
All internal staff links SHALL use the Exam Materials routes. Supported legacy GET routes under `/setup/omr/booklets*` and `/setup/omr/pairs` SHALL perform one capability- and ownership-safe redirect to Exam Materials or the matching Booklet workspace. Legacy mutation endpoints SHALL be removed after every caller migrates.

#### Scenario: Staff follows an old Booklet bookmark
- **WHEN** an authorized actor requests a resolvable legacy Booklet URL
- **THEN** the server redirects once to the matching Exam Materials Booklet workspace

#### Scenario: Unauthorized actor follows an old bookmark
- **WHEN** an actor lacks the required capability or protected-content scope
- **THEN** the server refuses access without disclosing Booklet/question existence

## REMOVED Requirements

### Requirement: Exam Materials delegates to separate booklet and pairing workflows
**Reason:** Separate Booklet CRUD, Pair activation, and Exam Kit cards expose implementation plumbing and delay Answer Sheet compatibility until after authoring.

**Migration:** Internal callers move to the unified Booklet workspace. New Booklet finalization establishes compatibility; Exam Session publication creates the internal material snapshot. Authorized legacy GET bookmarks redirect during cutover.
