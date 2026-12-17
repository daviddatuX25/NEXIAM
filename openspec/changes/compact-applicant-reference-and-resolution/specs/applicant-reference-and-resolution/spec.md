## ADDED Requirements

### Requirement: Compact Academic-Year Applicant Reference Generation
`ReferenceCodeGenerator` SHALL mint canonical applicant references in the format `AY<YY>-<05d>` (for example, `AY26-00001`), where `<YY>` is the two-digit opening year of the `AcademicCycle` (`school_year` opening year, falling back to `opens_on`, then current year) and `<05d>` is a five-digit zero-padded sequence number. Allocation SHALL remain collision-safe under concurrency (`INV-003`) and across multiple cycles or semesters within the same academic year by advancing past any sequence already occupied under the `AY<YY>-` prefix.

#### Scenario: First submission in an academic year mints AY<YY>-00001
- **GIVEN** an active `AcademicCycle` with `school_year = "2026-2027"` and no prior `AY26-` attempts
- **WHEN** `ReferenceCodeGenerator::next()` allocates the first reference code
- **THEN** it returns `"AY26-00001"`

#### Scenario: Second semester in the same academic year continues sequence without collision
- **GIVEN** Cycle 1 (`2026-2027 1st Semester`) has allocated `"AY26-00001"` through `"AY26-00005"`
- **AND** Cycle 2 (`2026-2027 2nd Semester`) is activated with a fresh cycle counter
- **WHEN** `ReferenceCodeGenerator::next()` allocates the first reference code for Cycle 2
- **THEN** it detects the occupied `AY26-` sequences, advances the counter, and returns `"AY26-00006"` without throwing a unique constraint violation

### Requirement: Cycle-Scoped Shorthand Reference Resolution
`ApplicantReference` and `ApplicantReferenceResolver` SHALL resolve an applicant within a target `AcademicCycle` or `ExamSession` when given any of the following representations of the same sequence:
1. The exact canonical code (case-insensitive, e.g. `AY26-00001` or `ay26-00001`),
2. The five-digit zero-padded examinee number (`00001`),
3. The unpadded positive integer sequence (`1`),
4. The seven-digit year-prefixed numeric string (`2600001` when the cycle's two-digit year is `26`), or
5. A legacy `APP-<YYYY>-<05d>` code (`APP-2026-00001`) belonging to that cycle.

Resolution SHALL use exact candidate matching rather than substring wildcard matching so that input `"1"` never matches `"AY26-00010"` or `"AY26-00011"`. If zero or more than one attempt in the target cycle matches, `resolveInCycle()` and `resolveInSession()` SHALL return `null` (fail closed).

#### Scenario: Resolving 5-digit OMR examinee number or unpadded integer within a cycle
- **GIVEN** an `AdmissionAttempt` in the `2026-2027` cycle with `reference_code = "AY26-00001"`
- **WHEN** `ApplicantReferenceResolver::resolveInCycle()` is called with `"00001"`, `"1"`, `"2600001"`, or `"AY26-00001"`
- **THEN** it returns that exact `AdmissionAttempt`
- **AND** it does not match an attempt with `reference_code = "AY26-00011"`

#### Scenario: Spreadsheet score import accepts shorthand and Excel-stripped numbers
- **GIVEN** an `AdmissionAttempt` with `reference_code = "AY26-00005"` assigned to a completed `ExamSession` in the batch's `AcademicCycle`
- **WHEN** a `scores_only` CSV batch is staged and committed with `applicant_number` set to `"00005"` or `"5"`
- **THEN** `StageImportBatch` and `CommitScoreIngestionBatch` resolve the attempt to `"AY26-00005"`, reject intra-batch duplicates across equivalent representations (`"5"` and `"00005"`), and record the canonical `"AY26-00005"` on the committed row

#### Scenario: Proctor desk lookup and QR manual fallback accept shorthand numbers
- **GIVEN** an `AdmissionAttempt` with `reference_code = "AY26-00003"` in the session's `AcademicCycle`
- **WHEN** staff look up or check in the applicant via `ProctorDutyController::lookupApplicant`, `ProctorDutyController::accommodateApplicant`, `SessionQrCheckinAction`, or `ApplicantQrController` using `"00003"` or `"3"`
- **THEN** the action resolves the attempt in the active/session cycle and returns its canonical `reference_code` (`"AY26-00003"`)

### Requirement: Dual Full and Compact Bindings on Result Sheets and Admission Slips
Student-grain document rendering (`ResultSheetPlaceholderService`, `AdmissionSlipPrintService`, `DocumentPrintController`, `RenderDocumentPrintItem`, `MasterDataFieldCatalog`, `OfficeDocumentPackCatalog`, and `ResultSheetTemplateEditor`) SHALL provide:
- `{{reference_code}}`, `{{applicant_reference}}`, `{{applicant_no}}`, and `{{applicant_number}}` bound to the canonical reference (`AY26-00001`),
- `{{examinee_number}}` bound to the 5-digit zero-padded sequence (`00001`) for OMR bubble alignment, and
- `{{sequence_number}}` bound to the unpadded sequence (`1`) for compact institutional permits.

#### Scenario: Rendering full and compact placeholders for an applicant
- **GIVEN** an `AdmissionAttempt` with `reference_code = "AY26-00007"`
- **WHEN** an Admission Slip or Result Sheet template renders `{{reference_code}}`, `{{examinee_number}}`, and `{{sequence_number}}`
- **THEN** `{{reference_code}}` renders `"AY26-00007"`, `{{examinee_number}}` renders `"00007"`, and `{{sequence_number}}` renders `"7"`
