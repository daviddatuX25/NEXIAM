# Handoff: Staff Voucher Indefinite Mode, Per-Office Policy & Document Template Integration

## Overview
Delivered complete support for staff voucher validity modes (`standard_24h`, `extended_7d`, and HR-only `never_expires_single_use`), cumulative fallback PIN lockout protection (10-attempt cap), null-expiry continuation across all 5 setup consumers, and official Document Template integration. Credential-bearing print requests use CSRF-protected POST bodies; voucher tokens and fallback codes do not appear in print URLs. HTML/PDF responses are no-store, and the frontend handles print blobs in memory without IndexedDB persistence. Replaced the legacy inline `@media print` CSS hack with the official template iframe preview and PDF download.

## Verification Proof

### 1. Backend Integration Tests (Pest)
Ran `docker compose exec -T app php artisan test --compact tests/Feature/Auth/StaffActivationVoucherTest.php`:
- **13 passed / 102 assertions** in 96.33s:
  - `HR admin can issue an activation voucher for an unactivated staff member` (PASSED)
  - `staff can redeem a voucher via its full QR token` (PASSED)
  - `staff can redeem a voucher via its eight-character Base32 fallback code` (PASSED)
  - `redeeming a voucher twice is rejected` (PASSED)
  - `expired voucher cannot be redeemed` (PASSED)
  - `five consecutive wrong fallback attempts lock out the voucher` (PASSED)
  - `guidance counselor can issue voucher for clerk in own office even if auth state was not pre-populated` (PASSED)
  - `guidance counselor cannot issue voucher for clerk in a different office` (PASSED)
  - `HR can issue a non-expiring activation voucher with null expires_at and redeem it` (PASSED)
  - `HR can issue an extended 7-day voucher` (PASSED)
  - `non-expiring mode is strictly rejected for password_reset and mfa_reset` (PASSED)
  - `ten cumulative wrong fallback attempts permanently disables fallback PIN while QR remains redeemable` (PASSED)
  - `voucher print route renders official document template with signed ticket` (PASSED — covers both HTML template compilation and binary `%PDF-` streaming)

Ran `docker compose exec -T app php artisan test --compact tests/Feature/Auth/StaffAccountSetupTest.php`:
- **4 passed / 50 assertions** in 31.33s:
  - `setting a password completes only the password stage before setup finalization` (PASSED)
  - `an mfa-reset voucher starts a new authenticator enrollment without a password stage` (PASSED)
  - `confirming a new factor on an mfa-reset continuation yields recovery codes without completing the account attempt` (PASSED)
  - `an existing staff account completes mfa-reset enrollment and authenticates only after setup completion` (PASSED)

### 2. Frontend Assets Compilation (Vite & Svelte 5)
Ran `npm run build`:
- **7,538 modules transformed, built in 1m 3s**.
- No Svelte syntax/component errors; existing repository Svelte warnings remain.
- Artifact: `public/build/assets/VoucherDialog-BXOyTXqc.js`.

### 3. Code Style (Laravel Pint)
Ran `docker compose exec -T app vendor/bin/pint` across all 16 modified PHP files:
- **16 files PASS**.

## Demo & Clickable Data

### Seed Credentials
| Persona | Email | Password | Role / Office | Access Target |
|---|---|---|---|---|
| Campus HR Admin | `hr.admin@nexiam.test` | `password` | HR Administrator (Rank 4) | `/staff/personnel` |
| Guidance Counselor | `guidance.counselor@nexiam.test` | `password` | Guidance Counselor (Rank 3) | `/staff/personnel` (Guidance office only) |
| Registrar Clerk | `registrar.clerk@nexiam.test` | `password` | Registrar Clerk (Rank 2) | Target for onboarding voucher |

### Feature Recreation Steps
1. Log in as HR Admin (`hr.admin@nexiam.test` / `password`) at `/login`.
2. Navigate to `/staff/personnel`.
3. Locate an unactivated staff member (e.g. `registrar.clerk@nexiam.test` or newly created staff member).
4. Click `···` -> `Issue Voucher` (or click `Manage Profile` -> `Issue Voucher`).
5. In `VoucherDialog`:
   - Select **Purpose**: `Account Activation`.
   - Select **Validity Mode**: `No calendar expiry · Single-use onboarding slip`.
   - Click `Generate Voucher`.
6. Observe:
   - Header badge shows: `No calendar expiry · Single-use`.
   - Slip displays official public reference and fallback code.
   - Click `Print Official Slip` -> sends credential details in an authenticated POST, renders an in-memory document preview, and opens the browser print dialog.
   - Click `Download PDF` -> streams a no-store PDF and downloads a local Blob URL; no credential is placed in the print URL.
7. Navigate to `/staff/activate` in an incognito window, enter the voucher reference and token/fallback, and complete the 10-minute setup wizard.

### Database Migration
Applied migration:
- `2026_10_16_140000_update_staff_activation_vouchers_table.php` (nullable `expires_at`, `mode`, `lifetime_fallback_attempts`, `fallback_disabled`).
