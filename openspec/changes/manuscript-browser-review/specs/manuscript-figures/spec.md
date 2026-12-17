## ADDED Requirements

### Requirement: Source-backed manuscript figures
The research publication SHALL display only explicitly approved PNG figure assets, with readable captions and placement next to their owning discussion. Figure sources and vector output SHALL remain available for document preparation.

#### Scenario: SO1 figure publication
- **WHEN** the publisher reads the two approved SO1 figure entries
- **THEN** the published reader displays the source-based analysis sequence and reported admission-testing workflow with their captions and explanations
- **AND** no invented decision branch, time improvement, platform brand, or system-readiness claim is introduced by the figures

### Requirement: Bounded image rendering
The renderer SHALL allow only the fixed local PNG assets named in the publication manifest, and SHALL reject arbitrary remote, data, executable, traversal, or unknown image sources. Sanitization and unsafe-link protection SHALL remain active.

#### Scenario: Approved image
- **WHEN** allowlisted manuscript Markdown names an approved figure source
- **THEN** the renderer uses the copied same-publication image and preserves meaningful alternative text

#### Scenario: Unapproved image
- **WHEN** Markdown contains an unknown local image, remote tracking image, event handler, unsafe scheme, or path traversal
- **THEN** it is not rendered or fetched

### Requirement: Technical appendix separation
Full use-case, DFD Level 0/1, and ERD diagrams SHALL be located in Appendices C to F, not inside Chapter 3. Full TAM question matrices SHALL be located in Appendix J; long task/coverage maps SHALL be located with the Appendix N protocol. Main chapters SHALL retain concise explanations and the core results/requirements needed to answer the study objectives.

#### Scenario: Main chapter review
- **WHEN** a teammate reads Chapter 2 or Chapter 3
- **THEN** the main chapter explains the method/findings and references the full appendix material without duplicating all questions or full technical diagrams
