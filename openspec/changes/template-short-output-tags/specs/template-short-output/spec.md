## ADDED Requirements

### Requirement: Optional short-output template fields
The system SHALL offer `{{last_school_short}}` and `{{strand_or_prev_course_short}}`, with `{{school_short}}` and `{{history_short}}` aliases respectively, for supported applicant template contexts. Existing full-text fields and aliases SHALL retain their meanings. The applied-course short choice SHALL use existing `{{course_applied_code}}` and its existing code aliases, not initials of the full program name.

#### Scenario: Choose compact academic history
- **WHEN** staff use the history short field for a new applicant's strand or a transferee's previous course
- **THEN** rendering uses abbreviated presentation of the saved academic-history string
- **AND** existing raw-history tags still output their original values

#### Scenario: Native school remains selectable
- **WHEN** staff choose `{{last_school_enrolled}}` rather than a school short tag
- **THEN** both Word and HTML output the original school string without abbreviation
- **AND** the picker exposes native school and school abbreviation as distinct choices

#### Scenario: Keep applied course separate
- **WHEN** a transferee has a previous course different from their first-choice applied program
- **THEN** the history short field derives from previous-course history and the applied-course code retains the selected institution program code
- **AND** neither field overwrites the other's source

### Requirement: Known abbreviation lookup precedes heuristics
The formatter SHALL use exact unambiguous normalized known-name or declared-alias mappings before abbreviation recognition or initial generation. Known mapping output SHALL preserve its declared spelling. Mutable autosuggestion aliases SHALL NOT automatically become print mappings. Unknown or conflicting mappings SHALL NOT pick an arbitrary record or use fuzzy matching.

#### Scenario: Known nonliteral acronym wins
- **WHEN** history is Humanities and Social Sciences and its HUMSS mapping exists
- **THEN** the short field outputs HUMSS, not HSS

#### Scenario: Preserve mapped mixed-case code
- **WHEN** a known name or declared alias maps to BSCpE
- **THEN** short output is BSCpE rather than an uppercased or newly inferred variant

#### Scenario: Staff edit search aliases
- **WHEN** staff change or reorder autosuggestion search aliases
- **THEN** print abbreviations remain determined by the versioned print mapping and declared fallback rules

### Requirement: Already-abbreviated input recognition
Absent a known mapping, the system SHALL uppercase a compact single alphabetic token of 2–16 letters, or compact a sequence of single letters separated only by dots, hyphens or whitespace. Capitalization alone SHALL NOT classify a multiword full name as an abbreviation. Other spaced abbreviations SHALL require explicit mappings.

#### Scenario: Preserve existing acronym regardless of case
- **WHEN** the school text is ispsc or ISPSC
- **THEN** school short output is ISPSC

#### Scenario: Normalize letter-separated acronym
- **WHEN** unmapped text is I.S.P.S.C. or I S P S C
- **THEN** short output is ISPSC

#### Scenario: All-caps full name is not a ready acronym
- **WHEN** unmapped school text is ILOCOS SUR COLLEGE
- **THEN** short output is ISC rather than the full uppercased text

### Requirement: Unmatched names receive deterministic generated initials
Absent a known mapping or already-abbreviated match, the formatter SHALL generate uppercase initials from Unicode letter/number words, removing possessive apostrophes and ignoring the fixed connective words and, of, the, in and for when substantive words remain. If only connective words remain, it SHALL use their initials. Empty or punctuation-only input SHALL yield empty output. Generated output SHALL NOT be described as official or source-verified, and missing official mappings SHALL NOT block best-effort short rendering.

#### Scenario: Generate unknown school initials
- **WHEN** school text is Ilocos Sur College and no corresponding record or mapping exists
- **THEN** short output is ISC without requiring a school registry entry

#### Scenario: Ignore connective words
- **WHEN** unmapped history is Bachelor of Science in Example Studies
- **THEN** short output is BSES

#### Scenario: Missing history does not become school history
- **WHEN** strand/previous-course text is blank but a school name is present
- **THEN** the new history short tag renders empty, not the school's abbreviation

#### Scenario: Preserve qualification distinction
- **WHEN** a qualification title includes NC II and no explicit print mapping applies
- **THEN** the full title's substantive tokens participate in derivation
- **AND** the system does not replace every NC II qualification with the same NC II value

### Requirement: Word and HTML offer clear equivalent tag selection
The existing authorized Word Copy and HTML Insert pickers SHALL expose human-labelled short fields and a sample output, distinguishing full-name values, abbreviation values, and macro aliases. The current Short alias caption SHALL become Tag aliases. Each advertised tag SHALL be accepted by analyzer/builder validation and populated by its actual render context. Unsupported non-applicant surfaces SHALL NOT advertise these applicant fields.

#### Scenario: Copy or insert short tag
- **WHEN** staff choose a new short tag or its alias in Word Copy or HTML Insert
- **THEN** Copy copies the chosen macro and Insert binds the chosen macro
- **AND** both actual rendering paths resolve equivalent short output for the same input

#### Scenario: Applied-course choice is discoverable
- **WHEN** staff search the picker for course applied
- **THEN** the picker distinguishes full name from program code and offers the existing course code aliases

### Requirement: Presentation changes preserve data and document authority
Short-output generation SHALL NOT modify application values, intake validity, autosuggestion behavior, permissions, score semantics, active template selection, old template tag meanings, or historical generated artifacts. Existing authorization and scope SHALL apply to authoring, previews and printing. Template deployment SHALL NOT automatically replace a saved Word source or activate a template. Existing frozen contexts SHALL remain unchanged.

#### Scenario: Applicant-entered text survives printing
- **WHEN** staff render a short tag for an applicant whose school is Ilocos Sur College
- **THEN** the short field prints ISC while the stored school text remains Ilocos Sur College

#### Scenario: Deploy optional fields
- **WHEN** the new fields are deployed
- **THEN** existing active templates, full-text output and generated historical files remain unchanged until staff explicitly edit and save a template through its existing workflow

#### Scenario: Unauthorized print access
- **WHEN** an actor without the required existing scope or capability requests a short-field document
- **THEN** existing authorization denies access without exposing applicant values
