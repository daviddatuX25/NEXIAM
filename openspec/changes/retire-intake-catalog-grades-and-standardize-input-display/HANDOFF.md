# Handoff: Retire Intake Catalog Grades & Standardize Low-Noise Input Suggestions and Display Formatting

## Status
- **Phase 0:** Complete (`D-086` amended; OpenSpec `retire-intake-catalog-grades-and-standardize-input-display` created and validated).
- **Slices S1–S4 (Always-On Document Checklist, Catalog Grade Retirement, Shared Low-Noise `ReasonSuggestionChips`, and `date-utils.js` Formatting on Admission/Applicant/Registrar):** Complete & verified across Pest, Vitest (8 suites), Production Vite build, and Playwright Chromium (1440×900 & 390×844).
- **Slice S5 (Consultation Desk Grade 12 Removal & CHED CMO Priority Strand Alignment Conversion):** Complete & verified.
  - `ApplicantEvidenceBar.svelte`: Removed Grade 12 Subject Grades section; balanced grid to 3 cards (`High School GWA`, `SHS Track & Strand`, `Career Activities`); updated disclaimers.
  - `HollandRadarHexagon.svelte` -> CHED Curriculum & Priority Strand Alignment: Replaced Holland RIASEC radar with dynamic CHED CMO curriculum & strand alignment card that evaluates against the **selected program context** (`selectedProgram`), not the applicant's static P1 choice.
  - `PhilippineDegreeHollandMap.php`: Added authoritative CHED CMO priority strands for all 13 Tagudin undergraduate programs; added `evaluateStrandAlignment(?string $strand, string $programCode)`.
  - `ProgramPriorityStrandSeeder.php`: Seeded CHED CMO priority strands into `DatabaseSeeder::productionSeeders()` and `DatabaseSeeder::testSeeders()`.
  - `TabFmResultView.svelte`: Updated view selector to `Curriculum Fit` and passed active `applicantEvidence`.
  - `SupplementalEvidenceModal.svelte`: Humanized legend to `Vocational & Career Activities (Advisory)`.
- **Slices S6–S8:** Examination/Assessment/OMR (`S6`), Import/Communications/Setup (`S7`), and TabFM boundary regression (`S8`).

## Seed Credentials & Verification Targets
- **Registrar Clerk:** `registrar.clerk@nexiam.test` / `password`
- **Checklist Writer:** `registrar.checklist-writer@nexiam.test` / `ChecklistWriter!2026`
- **Target Dossier URL:** `/admissions/4532` (and `/admissions/4537`)
- **Setup Hub URL:** `/setup`

## Consultation Verification Targets
- **Guidance Counselor:** `guidance.counselor@nexiam.test` / `password`
- **Target Consultation URL:** `/consultation/applicants/15` (and synthetic demo attempts)
  - Verified: Grade 12 Subject Grades card removed from `ApplicantEvidenceBar`.
  - Verified: Selecting `BSIT` shows `Directly Aligned` with `CHED CMO No. 25, s. 2015` and `STEM / TVL-ICT`.
  - Verified: Selecting `BSEd` shows `Non-Traditional Strand · Bridging Recommended` with `CHED CMO No. 75, s. 2017`.

## Remaining ordinary-intake source retirement — private verification2026-10-25

Removed public Apply GWA controls/state/restored-draft keys and the retired grade/GWA arguments from `AdmissionIntakeData`, public validation and new-submit writes. Ordinary submissions explicitly keep `gwa=null` and omit `gwa_meta`; old historical grade evidence remains readable. Removed the Consultation demo's new/backfill GWA writes and migrated remaining retired DTO callers, including `E2Helpers`. The private-only publication limit at that checkpoint is superseded by the public synthetic activation below.

Four focused backend regressions passed (24assertions): new grade-free fields, stale public GWA/catalog-grade input ignored, and preservation of historical grade evidence. Shared `IntakeCorrectionFields` now binds its suggestion input to `form.strand`; selected suggestions and custom text have focused interaction coverage, and the actual private applicant correction page saved/reopened `Custom Synthetic Science Strand` after selecting the legacy SHS suggestion.

The document continuation's guarded runtime/credentials/recreation and exact verification evidence are in `../admission-clearance-boundary-and-workflow-cohesion/DOCUMENT-SUBMISSION-HANDOFF.md`. On2026-10-26, the fresh full bundle was verified on the real public HTTPS synthetic demo: no GWA controls, valid native strand selection, Submit and same-attempt portal worked. Public manifest704629453074d65d140faea8da678c42bc09be234d5ccd9cb4c571f975038c56 includes this source retirement. All268 original tables/15,271 rows, including historical grade evidence, were preserved exactly in the dedicated clone; no public reset/reseed occurred. Earlier full-build resource failures are historical. This is not a full-suite or institutional real-data approval.
