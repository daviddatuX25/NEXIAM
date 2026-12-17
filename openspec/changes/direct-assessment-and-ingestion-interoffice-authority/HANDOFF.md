# Developer Handoff: Direct Assessment & Ingestion Interoffice Approval

## Feature Summary

- **Direct Assessment:** existing schedule-free cohort workflow remains part of this OpenSpec and its Direct Assessment tasks remain tracked separately.
- **Applicant and exam imports:** `/imports` now uses an upload-first advisory classifier, capability-specific modes, durable row review, separate approval/history views, cycle-specific CSV templates, and a collapsed capability-filtered specialized-import list.
- **Cross-office authority:** Registrar approval is applicant/admission consent only. It never assigns an exam or records scores. Guidance performs the separately authorized exam/score continuation. The All-in-One cycle flag is an explicit Registrar-controlled applicant auto-consent setting; Guidance still needs `guidance.scoring.import` to execute scores. Registrar-only combined imports are denied.
- **Multi-Session authority:** applicant-bearing multi-session rows wait for Registrar consent, then Guidance assigns approved rows to mapped sessions under `guidance.exam.schedule`; score-bearing rows additionally require `guidance.scoring.import`.

## Staff Credentials

| Role | Email | Password | Feature responsibility |
| --- | --- | --- | --- |
| Guidance Counselor | `guidance.counselor@nexiam.test` | `password` | Starts combined or exam-session imports; resumes consented Guidance work; initiates Direct Assessment |
| Registrar Admin | `registrar.admin@nexiam.test` | `password` | Reviews applicant-only consent for pending combined batches; manages Registrar-owned applicant imports |
| Registrar Clerk | `registrar.clerk@nexiam.test` | `password` | Reviews applicant-only consent for pending combined batches |

Demo staff authentication may require a configured TOTP/recovery code; these are seeded account passwords, not an MFA bypass.

## Seed and Recreate

Run against the migrated Compose database:

```bash
docker compose exec app php artisan migrate --force --no-interaction
docker compose exec app php artisan db:seed --class=DirectAssessmentDemoSeeder --force --no-interaction
```

Do not reset a shared database. The seeder ensures the synthetic institution, active cycle, reference catalogs, staff accounts, Direct Assessment applicants, and an All-in-One batch awaiting Registrar consent. It does not yet seed an `awaiting_guidance` batch; reach that state by consenting to the pending batch as Registrar.

## Expected Starting State

- Active cycle: `SYN-CYCLE-2026` / `2025-2026 1st Semester`; `allow_guidance_all_in_one_intake=false`.
- One Guidance All-in-One batch is `pending_approval`. Staging wrote no applicant/admission, exam-assignment, or score domain records.
- Registrar consent creates applicant/admission records only; resulting rows enter `applicant_imported` and the batch `awaiting_guidance`. No assignment or score rows are created by that decision.
- Guidance continuation creates exam assignments and scores via canonical Actions. A retry does not replay applicant creation or duplicate completed score effects.
- Three accepted applicants (`direct.assessment.mika@nexiam.test`, `direct.assessment.paolo@nexiam.test`, and `direct.assessment.althea@nexiam.test`) have no exam assignments for the Direct Assessment workflow.

## Key Feature URLs

| Feature | Path |
| --- | --- |
| Import Hub upload, consent queue, and batch history | `/imports` |
| Durable import row review | `/imports/{batch}/review` |
| Admissions contextual Applicant Intake | `/admissions` |
| Scoring contextual Score Intake | `/grading` |
| Intake field policy | `/setup/intake-fields` |
| Cycle-scoped Guidance All-in-One delegation | `/setup/cycles/{cycle}/guidance-delegation` |
| Direct Assessment | `/exams/direct-assessment` |

## Focused Verification Evidence

Run from `system/`:

```bash
docker compose exec -T app php artisan test --compact tests/Feature/Ingestion/IngestionInterofficeApprovalTest.php
docker compose exec -T app php artisan test --compact tests/Feature/Ingestion/DynamicIngestionPipelineTest.php
docker compose exec -T app php artisan test --compact tests/Feature/Ingestion/IngestionFileStressTest.php
npm run build
```

- `IngestionInterofficeApprovalTest.php`: **6 passed / 83 assertions**.
- `DynamicIngestionPipelineTest.php`: **13 passed / 79 assertions**.
- `IngestionFileStressTest.php`: **19 passed / 143 assertions**.
- Focused ESLint for the two Import Hub pages: passed with zero warnings. Focused Svelte compiler parse: all five changed Svelte components parsed.
- `npm run build`: latest run is blocked by an existing modified, unrelated `resources/js/Pages/Staff/Profile/Show.svelte:508` parse error (`Unexpected block closing tag`). An earlier build completed before the last edits to this feature; it is not current build evidence.
- `LARAVEL_BYPASS_ENV_CHECK=1 npm run check`: repository-wide check remains failing on existing app/OMR/test TypeScript errors. Changed Import Hub Svelte paths were not among specific TypeScript errors after bypassing the Vite environment guard.
- Browser smoke: the authenticated Guidance Import Hub rendered Upload / Pending Approval / Batch History, the active cycle, a cycle-specific template link, and the collapsed Other Imports section; browser console/page errors were empty. Upload analysis detected a one-row Applicant Intake and correctly explained that this Guidance account could not perform that Registrar-owned operation. A fresh Guidance login required MFA, so the browser did not complete upload/consent/resume; focused Pest tests cover that workflow.

## OpenSpec Progress

The import authority and beginner-safe Hub tasks in phases 2 and 4, plus phase 5.1–5.2, are implemented and covered by focused regression suites. Remaining phase 5 validation items and Direct Assessment phases 1/3 remain open; this handoff does not claim the complete authority change is finished.
