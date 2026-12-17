# HANDOFF — Applicant Submission Guidance (`applicant-submission-guidance`)

## Status

Implemented and verified in `system/`. Public form eligibility and submission semantics are unchanged.

## Confirmation one-tap portal-entry repair — 2026-10-18

- The confirmation CTA branched on the one-time `credential_handoff` page prop. The confirmation controller intentionally `pull()`s that handoff once, so reloading the page removed the browser-visible voucher; `enterPortalDirectly()` then scrolled to and focused the duplicate birthdate form. A logged-in applicant also could not use the guest-only voucher endpoint. An `ApplicantAccount` already attached to an identity is supported by `RedeemApplicantLoginVoucher`; it is not by itself a redemption failure.
- Successful submission now stores the short-lived voucher in the same server session. The primary button POSTs `apply.confirmation.enter` with no voucher in client data. The action redeems the session-held voucher and establishes a session for its existing attached account; a matching authenticated applicant goes directly to the portal. Mismatched/staff accounts remain on confirmation with an error; `/apply` clears any unused session handoff.
- Removed the confirmation-only access-key/birthdate form and its scroll/focus fallback. Durable manual sign-in remains at `/applicant/login`; fresh and fallback QR behavior remains unchanged. Canonical route remains `/apply/confirmation`; no `/apply/confirm` alias.
- Focused backend regression command (`docker compose exec -T app php artisan test --compact tests/Feature/Admission/ApplicantAccessTest.php --filter='confirmation flash exposes access key once after submit|an authenticated applicant can enter their matching confirmation directly|confirmation entry does not switch a mismatched authenticated applicant'`) — **3 passed / 65 assertions**. Frontend `npm run test -- tests/frontend/applicant-confirmation-qr.test.ts` — **4 passed**.
- Scoped Pint passed. `npm run build` passed in **61 seconds**; emitted existing Svelte warnings in `Apply.svelte` and unrelated pages/components plus the large-chunk warning. `openspec validate applicant-submission-guidance --strict --no-interactive` reported valid.
- Compiled Compose Chromium at `/apply/confirmation`: HTTP 200, portal CTA visible, zero confirmation sign-in forms, zero page errors. Clicking on a direct visit with no submitted handoff correctly fell back to `/applicant/login`. The earlier whole-file `ApplicantAccessTest.php` run had one unrelated failure on `/applicant/schedule` because `App\Http\Controllers\Applicant\ApplicantSlotCalendar` is missing; no full-file pass is claimed.

## What ships

- `/apply` now uses the institution identity in the shared header only. The form heading no longer repeats the college name or shows the current window/cycle label. Server-provided cycle/window IDs remain in the form state and are still revalidated on submission; the closed-intake state is unchanged.
- Successful submission confirmation shows an immediate "What happens next" section with the current institution-scoped `IntakeRequirement` entries applicable to the submitted applicant type: all-applicant plus freshman for `new`, or all-applicant plus transferee for `transferee`.
- Requirement labels, document/container kind, and mandatory/optional status come from the catalog. An empty active catalog produces a Registrar contact instruction; no hard-coded fallback list remains.
- Confirmation states that physical documents have not been sent or verified online, the current list is preparation guidance, and this page neither decides admission nor assigns an exam schedule.
- Existing reference code, hidden-by-default one-time access key, save-on-device, and key-plus-birthdate portal sign-in remain intact. No email delivery promise or access key is logged.

## Legacy and authority trace

- Legacy public apply and success pages: `legacy_codebase/application/resources/js/Pages/Applications/Apply.svelte` and `Success.svelte`.
- Current public identity shell: `system/resources/js/Layouts/HomeLayout.svelte`.
- Intake list authority: institution-scoped, active `IntakeRequirement` catalog; public `new` maps to the `freshman` track. D-086 continues to require physical Form 138/TOR verification at Registrar. This reminder is not a verification ledger or acceptance/exam gate.
- Related approved behavior and reproducible demo seed: [`public-intake-window-consent-authority/HANDOFF.md`](../public-intake-window-consent-authority/HANDOFF.md).

## Developer-ready state and credentials

`/apply` is public and needs no login. On a disposable developer database, recreate the seeded active 2026 intake as described in the owning handoff. The reset deletes data; do not run it on a shared or retained database.

```bash
cd system
docker compose -f compose.yaml up -d postgres app
docker compose -f compose.yaml exec -T app php artisan migrate:fresh --force --no-interaction
docker compose -f compose.yaml exec -T app php artisan db:seed --class='Database\Seeders\PublicIntakeDemoSeeder' --force --no-interaction
npm run build
```

Expected state: synthetic active intake window, published privacy policy, offered programs, grade catalog, and active document requirements. The demo window ends 2026-12-31; it is not an institutional date commitment.

- Applicant portal: `demo.pending@nexiam.test` / access key `DEMO-PEND` / birthdate `2003-09-25`; accepted demo: `demo.accepted@nexiam.test` / `DEMO-ACPT` / same birthdate.
- Registrar: `registrar.clerk@nexiam.test` / `password`.
- `/apply` and `/apply/confirmation` are public submission surfaces; `/applicant/login` is the applicant entry and `/login` is staff entry.

## Verification evidence

- Compose Pest: `ApplicantSubmissionGuidanceTest.php`, `ApplicantAccessTest.php`, and `PublicIntakeAuthorityTest.php` — **19 passed / 244 assertions** across focused runs.
- Pint `--dirty --format agent` — passed.
- `npm run build` — passed. Build emitted existing Svelte warnings in unrelated pages/components and the existing large-chunk warning; no build failure.
- Targeted Prettier check for `Apply.svelte` and `Confirmation.svelte` — passed.
- Strict OpenSpec validation for `applicant-submission-guidance` — passed.
- Actual Compose Chromium: `/apply` rendered `Admission application` without the repeated institution or visible window/cycle labels at 1440px and 390px; no horizontal overflow.
- Actual successful public POST showed the current six freshman/all requirements and a masked one-time key. Reload preserved the requirements while the key stayed unavailable. Visiting `/apply` cleared the previous reminder; a subsequent confirmation did not show another applicant’s list. Confirmation had no horizontal overflow at 320px, 390px, or 1440px. No reset occurred.
- Browser smoke created two synthetic pending attempts and their normal submission records in the current development database; one observed reference was `APP-2026-00023`. No reset or manual cleanup ran. Neither one-time access key nor submitted emails are recorded.

## Confirmation QR recovery — 2026-10-15

- Canonical route is `/apply/confirmation`; no `/apply/confirm` alias was added.
- Root cause: without a fresh one-time key/handoff, `qrUrl` was null and the expanded drawer displayed an untouched transparent 300×150 canvas. The same running browser rendered a 176×176 QR after manual key input and after a genuine synthetic public submission, isolating the unavailable-input branch.
- Fix: keep the exact supplied handoff QR; otherwise generate current-origin `/applicant/login`, retaining the key fragment only if a key is present. Credential-free QR opens the login page, does not authenticate, and explicitly requires the saved access key and birthdate. The slip says the key is unavailable rather than displaying a misleading mask. No backend/session/authentication, applicant-locator QR, seed, or database schema changes.
- Regression command: `npm run test -- tests/frontend/applicant-confirmation-qr.test.ts` — before fix **1 failed / 1 passed**, after fix **2 passed**. Tests use the real QR encoder/canvas renderer and verify rendered module pixels against the intended encoded URL; cover drawer reopen and the preserved fresh handoff.
- `npm run build` passed in **75 seconds**, with existing Svelte and chunk-size warnings. `openspec validate applicant-submission-guidance --strict --no-interactive` passed.
- Built Compose Chromium: direct/reloaded confirmation had no key/handoff but drew a **176×176** QR with **11,813 opaque black pixels** and explicit manual-sign-in wording. Actual slip screenshots inspected at desktop and 390px. At **320px / 390px / 1440px**, document scroll width equalled viewport width. Fresh real submission rendered correctly before the source repair; exact fresh URL preservation after repair is covered by the component regression. No camera-scan/automatic voucher redemption or physical print acceptance is claimed.
- One synthetic pending application was created through the normal public POST for this investigation; no reset, reseed, or manual record cleanup ran. One-time credentials were not recorded. Existing synthetic portal/staff logins and disposable-only recreation commands above remain unchanged. To reproduce the repaired fallback, open `/apply/confirmation` directly and expand **View QR Code & Printable Slip**. To exercise fresh credentials, submit a new synthetic application through `/apply` and open the drawer before reloading.

## Confirmation admission slip Document Template cutover — 2026-10-15

- Root cause of reported print failure (https://ibb.co/whs7rfvy): clicking "Print Admission Slip" on `/apply/confirmation` previously invoked `window.print()` against an inline `@media print` style sheet that hid `body`, positioned a custom `.printable-slip` with a 2px dashed border, and failed to render the HTML5 canvas bitmap buffer in Chrome print preview (resulting in a blank white square). Furthermore, it bypassed the official `admission_slip` Document Template system entirely.
- Architecture & Service extraction: extracted shared `AdmissionSlipPrintService` (`App\Reports\Services\AdmissionSlipPrintService`) used by both `/applicant/qr/print` (`ApplicantQrController::print`) and the new `/apply/confirmation/print` (`ApplicantApplyController::printConfirmationSlip`).
- Security & Session scope: `/apply/confirmation/print` verifies attempt ownership through matching session confirmation reference (`confirmation_reference_code` / `reference_code`), HMAC signature (`hash_hmac('sha256', $reference, config('app.key'))`), or authenticated applicant identity. Invalid or tampered requests return 404.
- Document Template: renders the official `admission_slip` surface (two-copy A4 layout with cut line, applicant name, NOA reference number, program code, status, and sharp verification QR code PNG data URI) in standalone HTML, embedded HTML (`embedded=1`), or binary PDF (`format=pdf`).
- Frontend UX: `Confirmation.svelte` now displays an embedded Document Template preview iframe, connects "Print Admission Slip" to `printApplicantQr` (hidden iframe silent print waiting for image decode), and adds "Download PDF" via `downloadApplicantQrPdf`. The bugged `@media print` style block and `window.print()` trigger have been removed. The on-screen quick scan QR canvas remains available for mobile camera sign-in.
- Verification evidence:
  - Pest: `ConfirmationSlipPrintTest.php` (1 test / 51 assertions), `ApplicantQrPrintTest.php` (13 tests / 98 assertions), `ApplicantAccessTest.php`, and `ApplicantSubmissionGuidanceTest.php` passed (27 tests / 333 assertions).
  - Vitest: `applicant-confirmation-qr.test.ts` (3 passed) and `applicant-my-qr.test.ts` (3 passed).
  - Code formatting: `vendor/bin/pint --dirty --format agent` passed.
  - Production build: `npm run build` passed in 65s with 0 errors.
  - OpenSpec validation: `openspec validate applicant-submission-guidance --strict --no-interactive` passed.
