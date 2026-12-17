## 1. Intake requirements projection

- [x] 1.1 Add a read-only institution-scoped query returning active all-applicant plus applicant-track requirements in catalog order, mapping public `new` to `freshman` and exposing only safe reminder fields.
- [x] 1.2 Include the server-derived requirements in the successful submission session handoff and confirmation projection; do not change submission eligibility, persistence, or one-time access-key handling.
- [x] 1.3 Keep the requirements projection through confirmation reloads in the same session and clear it when a new `/apply` form visit begins.

## 2. Applicant-facing pages

- [x] 2.1 Remove the duplicate institution name and visible window/cycle line from `/apply`; retain hidden cycle/window IDs and all open/closed states.
- [x] 2.2 Replace the static confirmation requirements sentence with mandatory/optional catalog items, kind labels, an honest empty-catalog state, and immediate truthful physical-verification/portal next steps.

## 3. Acceptance and handoff

- [x] 3.1 Add focused Pest tests for new/freshman and transferee catalog projection, inactive/track-excluded entries, empty catalog, safe payload shape, one-time key behavior, refresh persistence, and new-application clearing.
- [x] 3.2 Exercise `/apply` and post-submit confirmation in the running Compose app at desktop and mobile widths; update HANDOFF and the master checkpoint with observed commands, evidence, and limits.

## 4. Confirmation QR recovery — 2026-10-15

- [x] 4.1 Reproduce blank canvas without one-time credentials; retain supplied credential QR URLs and render a current-origin sign-in QR when credentials are unavailable, with explicit manual-sign-in wording and no consumed-key recovery.
- [x] 4.2 Add failing-before/passing-after component coverage using real QR generation and per-module rendered pixels for credential-free and supplied-handoff URLs; verify the built Compose page at 320px, 390px, and 1440px, and update handoff/master evidence.

## 5. Confirmation admission slip Document Template cutover — 2026-10-15

- [x] 5.1 Extract shared `AdmissionSlipPrintService` backing both `/applicant/qr/print` and new public/guest route `GET /apply/confirmation/print` (`apply.confirmation.print`), compiling the official `admission_slip` Document Template with two-copy A4 layout, sharp dynamic QR code PNG data URI, and HTML/PDF modes.
- [x] 5.2 Update `Confirmation.svelte` to use the official Document Template: embed responsive document iframe preview, connect `printApplicantQr` and `downloadApplicantQrPdf` actions, preserve on-screen scan QR canvas, and eliminate the buggy inline `@media print` style block and `window.print()` trigger.
- [x] 5.3 Verify with backend tests (`ConfirmationSlipPrintTest.php` 51 assertions, `ApplicantQrPrintTest.php` 98 assertions), Vitest frontend tests (3 passed in `applicant-confirmation-qr.test.ts`, 3 passed in `applicant-my-qr.test.ts`), Pint format, and full Vite production build.

## 6. Confirmation one-tap portal entry repair — 2026-10-18

- [x] 6.1 Retain the one-time voucher in the server session across confirmation reloads; add a throttled, CSRF-protected session-bound portal-entry action that redeems it without a client-supplied token.
- [x] 6.2 Route matching authenticated applicants directly to their own portal, authenticate a valid handoff against an already-attached ApplicantAccount, and reject mismatched authenticated accounts without switching them.
- [x] 6.3 Remove the confirmation sign-in form and scroll/focus fallback; retain the portal button and QR/login fallback behavior.
- [x] 6.4 Add backend regressions for reload entry, attached accounts, matching sessions, and mismatch protection; update confirmation UI regression and verify focused tests/build/Compose surface.
