## Context

`ReferenceCodeGenerator::next()` (`system/app/Admission/Support/ReferenceCodeGenerator.php:16-49`) currently allocates a per-cycle integer from `admission_reference_counters` and formats it as `sprintf('APP-%s-%05d', $year, $seq)` (e.g. `APP-2026-00001`). That value is persisted to `admission_attempts.reference_code`, which carries a global `UNIQUE` index (`system/database/migrations/2026_08_05_160000_create_e2_connected_slice_tables.php:43`).

Three operational problems arise from this current shape:
1. **Format verbosity vs. compact paper/OMR usage**: Staff and applicants want a compact academic-year identifier (`AY26-00001`) whose 5-digit sequence (`00001` or `1`) can be entered directly on OMR bubble sheets, spreadsheet score imports, and proctor/desk lookups without typing a 14-character `APP-2026-00001` prefix.
2. **Multi-semester collision risk**: Because `admission_reference_counters` is keyed by `academic_cycle_id` while `admission_attempts.reference_code` is globally unique, two cycles in the same opening year (e.g. `2026-2027 1st Semester` and `2026-2027 2nd Semester`) both start `next_value` at `1` and produce identical `AY26-00001` codes, colliding at the database layer. Furthermore, `ReferenceCodeGenerator::next()` currently returns on the first iteration without checking whether a custom-imported or seeded `reference_code` already occupied that slot.
3. **Scattered exact-match queries**: Seven callsites across OMR, CSV score ingestion, proctor walk-in lookup, and QR check-in execute raw `where('reference_code', $input)` queries. If an examinee shades `00001` on an answer sheet or Excel strips leading zeros to `1` in a CSV, exact string comparison against `AY26-00001` fails.

Because a parallel agent session owns the Test Kit and OMR subsystem (`system/app/Assessment/Omr/*`, `system/app/Assessment/Actions/Omr/*`, and Answer Sheet Studio components), this change establishes a **deep module** at the `App\Admission\Support` seam, wires all non-OMR consumers (Admission, Result Sheet, Document Templates, Ingestion, Examination Monitoring, Consultation, and Staff QR lookup), and exposes a zero-friction contract for the OMR workstream.

## Goals / Non-Goals

**Goals:**
- Mint compact `AY<YY>-<05d>` canonical references (e.g. `AY26-00001`) collision-safely across multi-semester academic years and pre-existing seeded/imported records.
- Provide a deep module (`ApplicantReference` + `ApplicantReferenceResolver`) with a small interface that hides year-prefix derivation, sequence extraction, 5-digit OMR padding (`00001`), unpadded sequence formatting (`1`), and cycle-scoped candidate matching (`AY26-00001`, `APP-2026-00001`, `00001`, `1`, `2600001`).
- Expose full (`{{reference_code}}` / `{{applicant_no}}` → `AY26-00001`), 5-digit examinee (`{{examinee_number}}` → `00001`), and compact sequence (`{{sequence_number}}` → `1`) bindings across Result Sheets, Admission Slips, and Document Templates.
- Wire spreadsheet ingestion (`CreateAdmissionAttempt`, `StageImportBatch`, `CommitScoreIngestionBatch`) and staff desk lookups (`ProctorDutyController`, `SessionQrCheckinAction`, `ApplicantQrController`, `ConsultationApplicantLookupQuery`, `SessionSearchSuggestionQuery`) to the shared resolver.

**Non-Goals:**
- Editing OMR detection, scanner session resolution, pending capture actions, or Answer Sheet Studio Svelte/TS files (owned by the parallel Test Kit / OMR agent; handed off via explicit contract).
- Renaming the `admission_attempts.reference_code` database column or rewriting immutable historical `audit_events` rows.
- Changing applicant portal authentication credentials (`ApplicantAccessKey` + birthdate remain the portal login factors).

## Decisions

### Decision 1: Deep Module Seam at `App\Admission\Support\ApplicantReference` and `ApplicantReferenceResolver`
- **Choice**: Place all parsing, formatting, and scoped query resolution behind two classes in `App\Admission\Support`:
  1. `ApplicantReference` (pure value/formatting module, zero DB dependencies):
     - `cycleYearTwoDigits(AcademicCycle $cycle): string` — extracts 2-digit opening year (`26`) from `$cycle->school_year` (`2026-2027`), falling back to `$cycle->opens_on` (`2026-06-01`), then `now()->format('y')`.
     - `cycleYearFourDigits(AcademicCycle $cycle): string` — extracts 4-digit opening year (`2026`) using the same precedence.
     - `format(AcademicCycle $cycle, int $sequence, int $digits = 5): string` — returns `sprintf('AY%s-%0'.$digits.'d', $yy, $sequence)` (`AY26-00001`).
     - `extractSequence(string $rawInput, ?AcademicCycle $cycle = null): ?int` — parses positive integer sequence from `AY26-00001` (`1`), `APP-2026-00001` (`1`), pure digits `00001` / `1` (`1`), or 7-digit `YYNNNNN` (`2600001` → `1` when `$cycle` matches `26` and sequence `<= 99999`). Returns `null` for non-matching arbitrary strings.
     - `paddedDigits(string $referenceCode, ?AcademicCycle $cycle = null, int $digits = 5): ?string` — returns `'00001'` when a sequence is extractable, else `null`.
     - `compactNumber(string $referenceCode, ?AcademicCycle $cycle = null): ?string` — returns `'1'` when a sequence is extractable, else `null`.
     - `candidateCodes(string $rawInput, ?AcademicCycle $cycle = null): list<string>` — returns deterministic exact candidate strings (`['AY26-00001', 'APP-2026-00001', '00001', '1']`) for a given input and cycle.
  2. `ApplicantReferenceResolver` (Eloquent query/resolution module):
     - `applyMatch(Builder $query, string $rawInput, ?AcademicCycle $cycle = null, string $column = 'reference_code'): Builder` — applies `whereIn(UPPER($column), $candidates)` using `ApplicantReference::candidateCodes()`.
     - `resolveInCycle(AcademicCycle $cycle, string $rawInput, ?int $institutionId = null): ?AdmissionAttempt` — resolves a single `AdmissionAttempt` in `$cycle` (returns `null` if zero or `> 1` rows match, failing closed on ambiguity).
     - `resolveInSession(ExamSession $session, string $rawInput): ?AdmissionAttempt` — resolves within `$session->academicCycle` and `$session->institution_id`.
     - `normalizeForCycle(AcademicCycle $cycle, string $rawInput): string` — if `$rawInput` resolves to an existing attempt in `$cycle`, returns that attempt's canonical `reference_code`; otherwise if `$rawInput` is a pure numeric sequence (`1` or `00001`), formats it as `AY<YY>-<05d>`.
- **Rationale**: High depth and locality. Callers (controllers, ingestion batches, result sheets, and the OMR agent) pass raw input plus their `AcademicCycle` or `ExamSession` and receive either a constrained `Builder`, a resolved `AdmissionAttempt`, or formatted template tokens without duplicating regexes or year-parsing rules.
- **Alternatives considered**:
  - *Using `LIKE '%00001'` in callers*: Rejected because `1` would match `AY26-00011`, `AY26-00101`, etc., causing false conflicts.
  - *Adding a second database column `examinee_no`*: Rejected as primary mechanism because `AY26-00001` deterministically embeds `00001`, and existing seeded/historical records (`APP-2026-00001`) already carry the sequence suffix.

### Decision 2: Multi-Semester & Pre-Existing Row Collision Safety in `ReferenceCodeGenerator`
- **Choice**: When `ReferenceCodeGenerator::next(AcademicCycle $cycle)` allocates a sequence:
  1. Derive `$yy = ApplicantReference::cycleYearTwoDigits($cycle)`.
  2. Inside the `lockForUpdate()` transaction on `admission_reference_counters`, if the counter row is newly created OR its `next_value` produces a code that already exists in `admission_attempts.reference_code` (for example, from an earlier semester in the same `AY<YY>` or a custom CSV import), advance `next_value` past the maximum existing `AY{$yy}-%` sequence before returning.
- **Rationale**: Preserves the global `UNIQUE(reference_code)` invariant (`INV-003`) while guaranteeing that 2nd Semester in `AY 2026–2027` seamlessly continues the `AY26-NNNNN` sequence rather than colliding at `AY26-00001`.

### Decision 3: Dual Template Bindings for Result Sheets, Admission Slips & Document Templates
- **Choice**: Maintain `{{reference_code}}`, `{{applicant_reference}}`, `{{applicant_no}}`, and `{{applicant_number}}` as the canonical reference (`AY26-00001`), and add two explicit compact bindings across all student-grain document surfaces (`ResultSheetPlaceholderService`, `AdmissionSlipPrintService`, `DocumentPrintController`, `RenderDocumentPrintItem`, `MasterDataFieldCatalog`, `OfficeDocumentPackCatalog`, `ResultSheetTemplateEditor.svelte`):
  - `{{examinee_number}}`: 5-digit zero-padded sequence (`00001`, falling back to `reference_code` if non-numeric) — matches the 5-column OMR bubble grid.
  - `{{sequence_number}}`: unpadded sequence (`1`, falling back to `reference_code` if non-numeric) — for compact institutional permits.
- **Rationale**: Existing templates continue showing `AY26-00001` with zero template breakage, while institutions that want a compact permit number (`1` or `00001`) can bind `{{sequence_number}}` or `{{examinee_number}}` directly in the Document Studio.

## Legacy → Target Trace (`project-context.md` §3.1)

| Field | Trace Detail |
|---|---|
| **1. Legacy source path(s)** | `legacy_codebase/application/app/Models/Application.php:98-105` (`APP-{$year}-%05d`), `legacy_codebase/application/app/Services/AdmissionSlipTemplateService.php:18-27,70-72`, `legacy_codebase/application/app/Services/ResultSheetTemplateService.php:36-47,661-663`, `legacy_codebase/application/app/Services/ScoreImportService.php:73-75,160-167` |
| **2. Observed actor/scope** | Public applicant (submission/confirmation), authenticated applicant (portal/schedule/slip), Registrar staff (intake, import, clearance, printing), Guidance/Proctor staff (exam monitoring, walk-in lookup, score import, result release) |
| **3. Visible states** | Ready/resolved (`AY26-00001` displayed; `00001` / `1` resolved), validation/not-found (`404`/`422` when shorthand does not exist in active cycle), conflict (fails closed if ambiguous), collision-safe retry on concurrent submission |
| **4. Disposition** | **REWRITE** format from `APP-YYYY-NNNNN` to `AY<YY>-<05d>` (`AY26-00001`) and replace exact-string lookup fragility with `ApplicantReferenceResolver`; **PRESERVE** `INV-003` row-locked counter + unique retry and legacy `Applicant No.` label |
| **5. FR/BR IDs** | `REQ-ADM-002`, `GF-05 INV-003` (collision-safe non-secret reference used across intake, permits, and answer-sheet/score binding) |
| **6. Target command/query + page/component** | `ReferenceCodeGenerator`, `ApplicantReference`, `ApplicantReferenceResolver`, `CreateAdmissionAttempt`, `StageImportBatch`, `CommitScoreIngestionBatch`, `ProctorDutyController`, `SessionQrCheckinAction`, `ApplicantQrController`, `AdmissionSlipPrintService`, `ResultSheetPlaceholderService`, `ResultSheetTemplateEditor.svelte`, `ResultSheetComponentPreview.svelte` |
| **7. Capability + resource scope + duty** | Unchanged GF-21 capability gates; all shorthand resolutions strictly scoped to the target `AcademicCycle` (`$session->academic_cycle_id`, `$batch->academic_cycle_id`, or active cycle) and `institution_id` |
| **8. Transaction / idempotency / audit / after-commit** | `ReferenceCodeGenerator` runs inside `DB::transaction` with `lockForUpdate()` on `admission_reference_counters`; resolved shorthand inputs always record the canonical `$attempt->reference_code` (`AY26-00001`) in audit events and import batch rows |
| **9. Recovery/retry/reversal rules** | Generator advances past any occupied `AY<YY>-NNNNN` codes up to `$maxAttempts`; invalid or unresolvable shorthand returns a clean validation/not-found response without partial writes |
| **10. Pest/Vitest/Playwright evidence targets** | Unit tests for `ApplicantReference` & `ApplicantReferenceResolver`; Feature tests for `ReferenceCodeGenerator` multi-semester/existing-code collision safety, `CommitScoreIngestionBatch` with `1`/`00001`/`AY26-00001`, `ProctorDutyController` lookup/walk-in with shorthand, and Result Sheet / Admission Slip placeholder rendering |

## Risks / Trade-offs

- **[Risk] Existing seeded demo records use `APP-2026-***` or `SYN-***` prefixes** → **Mitigation**: `ApplicantReference::candidateCodes()` includes both `AY<YY>-<05d>` and `APP-<YYYY>-<05d>` plus the raw uppercase input, so existing seeded records and tests continue resolving whether queried by `APP-2026-00001`, `AY26-00001`, `00001`, or `1`.
- **[Risk] Excel strips leading zeros (`00001` → `1`) when staff edit score CSVs** → **Mitigation**: `StageImportBatch` and `CommitScoreIngestionBatch` resolve via `ApplicantReferenceResolver`, matching `1` to `AY26-00001` (or `APP-2026-00001`) in the batch's `academic_cycle_id` and detecting duplicate rows in the same CSV even if one row says `1` and another says `00001` or `AY26-00001`.
- **[Risk] Merge conflicts with active Test Kit / OMR workstream** → **Mitigation**: Zero files under `system/app/Assessment/Omr/*`, `system/app/Assessment/Actions/Omr/*`, or `system/resources/js/Pages/Setup/OmrConfiguration/*` are modified in this change; the OMR agent consumes `ApplicantReferenceResolver` through a stable interface.
