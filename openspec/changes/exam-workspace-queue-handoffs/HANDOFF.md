# Exam workspace queue handoffs

## Scope and authority

Founder-approved read-side queue cut and Monitoring Search consistency. See proposal/design/spec/tasks in this directory. No lifecycle transition, scoring eligibility, authorization, schema or seeded record is changed by the queue rules.

## Staff and applicant demo access

Reuse the existing staff-only demo from `../exam-monitoring-attendance-and-walkin-accommodation/HANDOFF.md` §Actual Start/Close Attendance Window:

- Guidance staff: `guidance.counselor@nexiam.test` / `password` (existing synthetic demo credentials).
- Duty-only staff: `registrar.clerk@nexiam.test` / `password`; requires existing active duty on the selected session. This change grants no duty/capability.
- Applicant: not applicable to this staff-list cut; no applicant account, credential or applicant seed mutation introduced.
- Browser verification reused an existing authenticated Synthetic Guidance Counselor session; no credential or session-policy bypass was introduced.

## Expected normal and historical views

- Scheduling (`/exams/sessions`): `draft` by default (`status=active`, matching the `exam_scheduling` sidebar badge 1-to-1); `status=published`, `status=all`, or specific states provide explicit conduct/historical access.
- Monitoring (`/exams/monitoring`): Active `published` (Standby) and `in_progress` (Live) by default (matching the `exam_monitoring` sidebar badge); `tab=history` explicitly selects Completed/Cancelled conduct.
- Scoring (`/scoring`): `completed` exams without finalized ledgers by default (`status=active`, matching the `scoring` sidebar badge), including missing-ledger repair cases; `status=finalized`/`status=all` recover completed work.
- Printing of Results (`/release`): finalized grading sessions with `unprinted_count > 0` (`examinees_count - printed_count`) by default (`status=unprinted`, matching the `result_documents` sidebar badge); `status=printed` and `status=all` recover completed printing work.
- Release Day Scheduling (`/consultation/sessions`): `draft` by default (`status=active`, matching the `consultation_scheduling` sidebar badge); once published, sessions move to Release Day (`/consultation`, `consultation_release` badge) and remain accessible in Release Day Scheduling via `status=published` or `status=all`.
- Clear/reset returns normal work queues (`active` for Exam/Release Day Scheduling, `unprinted` for Printing of Results).
## URLs

Existing staff routes: `/exams/sessions`, `/exams/monitoring`, `/scoring`. Historical views: `/exams/sessions?status=all`, `/exams/monitoring?tab=history`, `/scoring?status=finalized`.

## Runtime and recreation

No migration, reset or reseed is required. Preserve existing clickable sessions and applicant assignments. In the observed runtime, Scheduling's normal query includes draft session 7 and Published Batch-03/session 6; Monitoring includes running Batch-01/session 3 and Batch-03/session 6. Those are mutable demo facts, not fixed fixtures or institutional assessment evidence.

From `system/`, use `docker compose ps` to verify the existing runtime. On another prepared runtime, follow its existing foundation/monitoring seed instructions rather than `migrate:fresh` or destructive scoring reseeding. Build compiled assets with `npm run build`; do not create shared `public/hot`.

## Verification

- Focused Compose backend queue/search/lifecycle run: **16 passed / 178 assertions**. Covers default/history membership, shared-query compatibility, suggestions, and existing actual Start/Close/stale attendance boundaries.
- Final review regressions after corrections: **2 passed / 55 assertions**, overlapping the earlier run, not additive. Exercises malformed Scheduling status and finalized scoring-detail lookup as well as missing-ledger session suggestions.
- Final three affected frontend files: **32 passed**. Existing obsolete internal-ledger-ID and historical-route literal assertions were removed rather than preserving incidental implementation details.
- Scoped PHP Pint passed; strict OpenSpec validation passed; final scoped Impeccable detector returned `[]`.
- Read-only authenticated Inertia requests returned 200 for Scheduling default/all/in-progress, Monitoring default/history, and Scoring default/finalized/all. Scheduling default returned draft7/Published6, explicit all recovered running3/completed1–2; Monitoring Active retained running3/Published6 and History retained completed1–2; Scoring default returned open1 and explicit finalized returned ledger-finalized exam2.
- Real Monitoring search Enter, Clear search and Conduct History controls were exercised without exam mutations. Desktop/mobile visible label and historical rows were inspected.
- Final compiled Vite build passed in **65 seconds** after the last UI changes.
- Actual compiled desktop **1440px** and mobile **390px** screenshots were inspected across the three workspaces. Final **320px** measurements show all three Search fields at **264px**, visible associated Search labels, right edge **292px**, and no document horizontal overflow. Scoring's repaired 390px Search field measures **334px** rather than the previous collapsed 1.36px wrapper.
- Real Scheduling All sessions recovered running Batch-01; Reset returned `status=active` and removed it from normal work. Real mobile Scoring Finalized recovered exam2; Clear filters returned `active`; searching TABFM in the normal queue did not expose that finalized session and Clear search restored normal work.
- No JavaScript page errors were observed. Browser diagnostics contained navigation-cancelled image/request entries, not a zero-network-error claim. No exam state, applicant assignment, attendance, grading ledger or shared demo data was mutated during browser verification; the existing staff session was extended through its ordinary UI.

- **Single-home sidebar badge & workspace queue alignment (2026-10-17):** Focused Pest (`StaffNavigationTest`, `ExamSessionPagesTest`, `SessionSearchSuggestionTest`, `ConsultationWaitlistAndSearchTest`, `PrintQueriesAndPreviewTest`) passed **7 passed / 189 assertions**; focused Vitest (`session-search-page.test.ts`, `monitoring-search-page.test.ts`, `grading-search-page.test.ts`, `consultation-session-sorting.test.ts`) passed **40 passed (4 files)**; dirty Pint, production Vite build (**1m**), and strict OpenSpec validation passed.
### Re-run commands

From `system/`:

```bash
docker compose exec -T app php artisan test --compact \
  tests/Feature/Examination/SessionSearchSuggestionTest.php \
  tests/Feature/Assessment/GradingSearchTest.php \
  tests/Feature/Examination/ExamAttendanceLifecycleTest.php \
  tests/Feature/Examination/ExamSessionPagesTest.php \
  --filter='search|grading|scheduling defaults|attendance opens|early manual|published and cancelled'

docker compose exec -T app php artisan test --compact \
  tests/Feature/Examination/SessionSearchSuggestionTest.php \
  tests/Feature/Examination/ExamSessionPagesTest.php \
  --filter='scoring queue suggestions|scheduling defaults'

npm run test -- tests/frontend/session-search-page.test.ts \
  tests/frontend/monitoring-search-page.test.ts \
  tests/frontend/grading-search-page.test.ts

npm run build
```

### Review corrections and limits

Two independent backend reviews identified malformed-status handling and shared scoring-detail historical lookup scope; both were corrected and covered by final regressions. Integration additionally caught missing-ledger suggestions being dropped by redundant inner joins. General examination `active` queries retain running sessions; only Scheduling ingress selects its narrower active set.

Scoring Enter handles IME composition and consumes an activated suggestion once without a second hub-filter request. Normal queues do not count as extra user-applied filters. Browser inspection identified a collapsed mobile scoring search field; the existing shared FilterToolbar search wrapper now takes a full mobile row, matching its documented always-visible behavior. Scoring uses the existing Search-label option. No toolbar API or framework was added.

No full-suite result is claimed. Existing build warnings about Svelte state capture/accessibility and chunk sizes remain outside this bounded cut. PHP LSP was unavailable; source callsite inventory was used and the general-query compatibility regression exercised the affected shared seam.
