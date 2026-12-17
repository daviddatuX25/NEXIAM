## ADDED Requirements

### Requirement: Published manuscript reader
The research reader SHALL render the explicitly allowlisted manuscript documents, preserve draft slots/metadata, support chapter and section selection, and offer exact Markdown downloads.

#### Scenario: Reading a section
- **WHEN** a teammate selects an available section in the published reader
- **THEN** its Markdown content is rendered with readable headings, tables, and metadata, and the selected document is identified

#### Scenario: Downloading the selected document
- **WHEN** a teammate activates the Markdown download control
- **THEN** the downloaded UTF-8 document matches the selected published Markdown and uses a descriptive filename

### Requirement: Bounded static publication
The publisher SHALL copy only fixed manuscript entries and its reader assets into an unguessable share directory, sanitize rendered Markdown, and SHALL NOT expose arbitrary repository files or institutional application operations.

#### Scenario: Hostile Markdown
- **WHEN** an allowlisted document contains script, event-handler, or unsafe-link markup
- **THEN** rendering does not execute it or preserve an unsafe interactive link

#### Scenario: Unexpected filesystem target
- **WHEN** an allowlisted source resolves outside the manuscript root
- **THEN** publication fails rather than copying the target

### Requirement: Explicit snapshot and sharing status
The reader SHALL identify publication time, draft status, and that re-publication is required to show source changes. The handoff SHALL state that anyone with the share link and network access may read the published documents.

#### Scenario: Continued section editing
- **WHEN** section sources change and the publisher runs again
- **THEN** the whole-chapter reading copies and published snapshot are refreshed under the same share link

#### Scenario: Restricted network reachability
- **WHEN** a teammate cannot reach the server's private network
- **THEN** no public internet access or tunnel is implied by the provided link

### Requirement: Traceable original research comparison
The reader SHALL offer the fixed original YuKee research PDF and all supplied page scans in an accessible comparison dialog. The presentation index SHALL distinguish original PDF position from verified printed pagination, organize verified pages without altering the original PDF, and disclose gaps, duplicate labels, and uncertain pagination without claiming the author's full manuscript is incomplete.

#### Scenario: Comparing a section
- **WHEN** a researcher opens the sidebar reference while reading a NEXIAM section
- **THEN** the original scan, page selector, zoom, previous/next controls, extracted text, and original PDF download are available without replacing the manuscript section
- **AND** closing the dialog restores trigger focus and preserves the manuscript reading position

#### Scenario: Uncertain page labels
- **WHEN** a supplied scan has unreadable or unverified printed pagination
- **THEN** it remains accessible by its original PDF position and is explicitly marked uncertain rather than assigned a guessed number

#### Scenario: Reference loading fails
- **WHEN** the reference index or scan cannot load
- **THEN** the reader displays an actionable retry state and manuscript reading remains available

### Requirement: Resilient reading continuation
The reader SHALL persist manuscript selection and per-document reading position and the reference page within browser-local state scoped to the publication. Explicit valid document URLs SHALL take precedence over saved selection. Unavailable or corrupt storage SHALL NOT prevent reading.

#### Scenario: Returning to the reader
- **WHEN** a researcher reloads or returns to the reader without an explicit document selection
- **THEN** valid saved selection and reading position restore, with unknown document/page identifiers falling back to available entries

#### Scenario: Explicit shared section
- **WHEN** a researcher opens a valid document URL that differs from stored selection
- **THEN** the URL-selected document is shown and browser Back/Forward remains functional

### Requirement: Searchable comparison text
The reader SHALL provide visible Find controls, Ctrl/Cmd+F access for the active reading surface, next/previous navigation, and match counts. Reference-wide text matches SHALL navigate to their source scan. Extracted text SHALL be labeled potentially inaccurate and pages without usable extracted text SHALL disclose that search is unavailable.

#### Scenario: Finding a reference passage
- **WHEN** a researcher searches extracted reference text and advances to a match
- **THEN** the corresponding original PDF page scan is displayed and the matching extracted passage is identified

#### Scenario: Finding manuscript text
- **WHEN** a researcher searches the currently selected manuscript
- **THEN** matching text is highlighted safely without executing source markup or breaking existing review controls
