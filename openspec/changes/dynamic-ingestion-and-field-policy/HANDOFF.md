# Developer Handoff: Dynamic Ingestion Pipeline & Intake Field Policy

## 1. Feature Summary
This cut delivers the next-generation unified spreadsheet ingestion pipeline and institutional field requirements catalog:
- **Intake Field Policy:** Institutional field requirements configurable at `/setup/intake-fields` with a non-negotiable code-owned floor (`first_name`, `last_name`, `birthdate`, `sex`, `course_preference_1`) protecting PostgreSQL constraints and D-085 applicant portal login.
- **Dynamic Ingestion Engine:** Supports All-in-One single-pass ingestion, multi-session Excel workbooks, and contextual single-domain ingestion.
- **Pre-Upload Analysis & Staging:** Real-time `/imports/analyze` health checklist, column mapping with fuzzy aliasing, and durable PostgreSQL staging (`import_batches`, `import_batch_rows`) with row-atomic fault isolation.
- **Dual-Entry Navigation:** Global Import Hub at `/imports` (sidebar `System` group) plus contextual action buttons on `/admissions` (`[ Import Applicants ]`) and `/grading` (`[ Import Scores ]`).

---

## 2. Who to Log In As (Credentials)

| Role | Email | Password | Capabilities for this Feature |
| :--- | :--- | :--- | :--- |
| **Guidance Counselor (Office Lead)** | `guidance.counselor@nexiam.test` | `password` | Full All-in-One, Scoring Import, Setup Field Policy |
| **Registrar Administrator** | `registrar.admin@nexiam.test` | `password` | Full All-in-One, Admissions Import, Setup Field Policy |
| **Registrar Clerk** | `registrar.clerk@nexiam.test` | `password` | Admissions Import, Setup Field Policy |
| **Guidance Support** | `guidance.support@nexiam.test` | `password` | Scoring Import only |

---

## 3. Seed Commands & Fixture Recreation

### Run the Dedicated Demo Seeder
```bash
docker compose exec app php artisan db:seed --class=DynamicIngestionDemoSeeder
```

### What State to Expect
1. **Academic Cycle Policy:** Academic Cycle `2025-2026 1st Semester` has an active `IntakeFieldPolicy` revision (v1).
2. **Setup Readiness:** Under `/setup`, the `Intake & import field requirements` check reports 100% ready.
3. **Demo Ingestion Batch:** An initial completed All-in-One batch (`#1 • sample_all_in_one_examinees.csv`) appears in the recent batches table on `/imports`, with 5 examinees imported, direct assessment session records bound, and encrypted score records committed.
4. **Physical Demo Fixtures:** Two ready-to-use sample spreadsheets generated on disk:
   - `storage/app/demo_fixtures/sample_all_in_one_examinees.csv` (5 examinees with demographics + 4 aptitude scores).
   - `storage/app/demo_fixtures/sample_multi_session_examinees.xlsx` (2-sheet Excel file with Morning and Afternoon sessions).

---

## 4. Key URLs

| Screen | URL | Purpose |
| :--- | :--- | :--- |
| **Global Import Hub** | `http://localhost:18000/imports` | Central command center for All-in-One, multi-sheet, and batch history |
| **Setup Field Policy** | `http://localhost:18000/setup/intake-fields` | Configure required vs optional intake fields with locked floor |
| **Admissions (Contextual)** | `http://localhost:18000/admissions` | Has `[ Import Applicants ]` header button pre-scoping the engine |
| **Scoring (Contextual)** | `http://localhost:18000/grading` | Has `[ Import Scores ]` header button pre-scoping the engine |
| **UI Design Lab** | `http://localhost:18000/ui-design-lab.html#section-import-pipeline` | Interactive standalone prototype with theme dials |

---

## 5. Verification Commands

```bash
# Run all ingestion pipeline feature tests
docker compose exec app php artisan test --compact tests/Feature/Ingestion/DynamicIngestionPipelineTest.php

# Run setup field policy feature tests
docker compose exec app php artisan test --compact tests/Feature/Setup/IntakeFieldPolicyTest.php

# Run generated CSV/TXT/XLSX/XLS stress qualification
docker compose exec app php artisan test --compact tests/Feature/Ingestion/IngestionFileStressTest.php
```

## 6. Contextual modal initial-state crash — bounded repair 2026-10-20

Restoring the scoring CTA exposed `TypeError: Cannot read properties of null (reading 'total_rows')` before a file was selected. The footer now renders **Review rows** until analysis exists, retaining the existing readiness-derived disabled state; analyzed row counts remain source-backed. No template-builder, upload/staging, capability, scope, transaction, audit or idempotency changes.

`contextual-import-opening.test.ts`: **2 fail-before/pass-after cases**, applicant and score modes. Actual isolated Guidance score-import entry opens through desktop CTA and mobile390px More actions; Cancel remains usable and Review rows disabled. No spreadsheet was uploaded or staged. Current UI supplied by a successful **requested-surface-only** isolated smoke build: the later full build is independently blocked by concurrent `Release/PrintBatch.svelte:101` escaped-template syntax, left untouched. This is not a full-workspace build pass.

Existing fixture/runtime: `docker start nexiam-exam-change-demo`, separate SQLite/storage volumes; `guidance.counselor@nexiam.test` / `password`, path `/scoring`. No seed/reset/migration, applicant/score write or public/shared asset rollout. The three-mode template-builder extension and separate fast-score planning remain unchanged.
