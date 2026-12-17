# Exam Session Applicant Selection Feedback Handoff

## Feature

Manual Exam Session detail selection now provides a selected count and direct Clear selection action for the Available applicants assignment set and Assigned applicants reassignment set. Selection remains client-side until the existing command is submitted.

Auto-Distribute continues to operate on its reviewed, server-derived candidate pool. Applicant-subset selection in that separate modal is not part of this change.

## Demo Access

- Guidance Counselor / Test Administrator: `guidance.counselor@nexiam.test` / `password`
- Demo source: `CohortDistributionDemoSeeder`
- Recreate with `docker compose exec app php artisan db:seed --class='Database\Seeders\CohortDistributionDemoSeeder'` from `system/`.
- Open `/exams/sessions`, then open an eligible draft session with an unassigned candidate pool (for example, `EX-TEST-DEBUG`).

## Verification

- Browser: `/exams/sessions/{id}`; select available/assigned rows, verify count and Clear selection, and confirm no POST occurs when clearing.
- Existing assignment and reassignment endpoints remain unchanged.
