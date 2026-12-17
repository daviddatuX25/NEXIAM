# HANDOFF — Applicant Intake Form Inputs (`applicant-intake-form-inputs`)

## Status

Implemented in `system/`. Focused tests and Compose-browser behavior passed. The repository-wide frontend type check and production build are currently blocked by unrelated existing configuration/source errors listed below; do not claim a clean production build from this cut.

## Behavior delivered

- Public birthdate inputs on `/apply`, confirmation sign-in, and `/applicant/login` show `MM-DD-YYYY`. Valid dates are strictly parsed and transformed to the existing `YYYY-MM-DD` request contract. Impossible, incomplete, or differently ordered dates do not submit. Existing Laravel `date` / `before:today`, identity matching, and applicant access-key checks are unchanged.
- `/apply` only uses the PSGC cascading address selection; the manual-entry toggle is hidden. A PSGC data load failure is announced and does not make the existing optional address required. The selector's default stays manual-capable, preserving the staff admission address-correction flow.
- The school and academic-history controls provide local searchable suggestions with keyboard, pointer, Tab completion, Escape, and an explicit freeform option. Catalog suggestions do not gate submission or rewrite applicant input. Values remain the existing `last_school_enrolled` and `strand` strings; standard request middleware whitespace trimming still applies.
- Current Strengthened SHS Academic/TechPro tracks and elective clusters are separate from selected historical strands/TVL sectors/specializations. The UI does not claim current SSHS still has strands.

## External data/API research and catalog limits

Primary-source research is in [`docs/research/philippine-academic-intake-reference.md`](../../../docs/research/philippine-academic-intake-reference.md).

- DepEd's BEIS masterlist is a human-facing search page, not a documented public API. The open SY 2020–21 dataset inspected is a PDF; it was not extracted into an applicant school catalogue.
- data.gov.ph's SPA calls its custom metadata endpoint with an `x-api-key`. The endpoint has no published external integration contract; the dataset examined points to the same dated PDF. The CKAN-style path returned an Angular HTML shell. No runtime API call or scrape was added.
- CHED HEIDA's Region I page lists 153 HEIs and program-filter values. This local sample includes **ten observed Region I HEI names**, not all 153, not DepEd basic schools, and not all regions. Common CHED program titles and aliases are partial examples, not a national catalogue.
- Local catalog metadata is in `system/resources/js/lib/applicant-intake-reference-data.ts` (`2026-10-08.1`). Every entry points to a source and source/version description. Maintain it only through reviewed updates. Never label the sample complete/current or reject unlisted names.

## Developer reproduction

Run from `system/`. **`migrate:fresh` destroys the database; use only on a disposable developer database.**

```bash
docker compose -f compose.yaml up -d postgres app
docker compose -f compose.yaml exec -T app php artisan migrate:fresh --force --no-interaction
docker compose -f compose.yaml exec -T app php artisan db:seed --class='Database\Seeders\PublicIntakeDemoSeeder' --force --no-interaction
```

Expected state: active synthetic 2026 intake window, published Privacy Policy, offered programs, grade catalog, and active document requirements. `/apply` is ready; the window ends 2026-12-31, so after that the seeded intake is intentionally empty until an approved window is configured.

- `/apply` — public form; no login.
- `/apply/confirmation` — successful submission result; reference/key are session/one-time behavior, not reusable test credentials.
- `/applicant/login` — applicant entry.
- `/login` — staff entry.
- Applicant fixture: `demo.pending@nexiam.test`, access key `DEMO-PEND`, birthdate `2003-09-25`; accepted fixture: `demo.accepted@nexiam.test`, `DEMO-ACPT`, same birthdate.
- Registrar fixture: `registrar.clerk@nexiam.test` / `password`.

## Verification evidence

- Vitest focused applicant birthdate, suggestion matcher/component, and PSGC suites: **5 files / 31 tests passed**.
- Compose Pest `ApplicantSubmissionGuidanceTest.php` + `ApplicantAccessTest.php`: **12 passed / 155 assertions**. Covers custom school/SHS/course values persisted in existing strings and preserved applicant key/birthdate authentication behavior.
- Pint on `ApplicantSubmissionGuidanceTest.php` passed; targeted Prettier check for changed frontend files passed; strict OpenSpec validation passed.
- Compose Chromium `/apply` at 1440px: visible `MM-DD-YYYY` field, local school suggestions, no manual-address toggle; valid form submission reached confirmation. Read-only DB observation for `form-smoke-1791399606497@example.test` showed birthdate stored as `2003-09-25`, and freeform school/SHS values persisted unchanged. Submission reference: `APP-2026-00025`; no access key recorded.
- Confirmation and `/applicant/login` both showed `MM-DD-YYYY`; impossible dates were rejected client-side with zero login POSTs. A valid seeded applicant login using numeric `09252003` reached the existing login endpoint and got a 302, but the subsequent remembered destination `/exams/sessions?academic_cycle_id=1` returned 403; no portal-render success is claimed. Browser testing converted `09252003` to `09-25-2003`; Escape followed by Tab kept `BSIT` as typed. After ArrowDown navigation through the bounded list, the active SHS option scrolled into view (`scrollTop=146`). Keyboard suggestion selection populated the matched HEIDA label. PSGC mobile form at 390px had `scrollWidth=390`; Region I → Ilocos Sur → Tagudin → Ag-aguman selected and ZIP auto-filled to `2714`. No manual-address toggle appeared.
- Component tests verify PSGC provider failure is announced, restricted public mode does not restore manual entry, and the default staff-compatible selector still toggles to manual fields.
- Reviewer code check found three P2 issues (numeric date entry, Escape/Tab freeform preservation, and active-option visibility); all were fixed and regression-tested. A scoped follow-up review found no remaining findings.
- `npm run check` did not pass: normal execution hit the Laravel Vite CI/HMR guard; with `LARAVEL_BYPASS_ENV_CHECK=1`, Svelte check reported **324 errors / 609 warnings** across the working tree, including existing Vite-configuration and type errors. The changed Svelte components were exercised through focused Vitest and Compose HMR browser paths, but no clean repository-wide type-check is claimed.
- `npm run build` did not pass because unrelated `system/resources/js/Pages/Examination/Index.svelte:628` contains illegal `$bookingUnlocked`. No unrelated file was changed. Browser verification used the running Compose app and Vite HMR; no production-bundle smoke is claimed.
- Browser POST created one synthetic pending admission for the test above. No reset or cleanup ran. An earlier applicant-guidance smoke already left two synthetic pending attempts in the shared development DB; this cut added one more. Treat the database as retained shared state, not disposable fixture-only state.
