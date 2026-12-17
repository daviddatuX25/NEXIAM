# Tasks: Staff Voucher Indefinite Mode, Per-Office Policy & Document Template Integration

## 1. Database & Schema Updates

- [x] 1.1 Create additive migration to make `staff_activation_vouchers.expires_at` nullable and add `lifetime_fallback_attempts` (default 0) and `fallback_disabled` (default false).
- [x] 1.2 Update `StaffActivationVoucher` model with `lifetime_fallback_attempts` cast, `fallback_disabled` cast, and define centralized `scopeUnexpired` query scope.

## 2. Core Actions & Security Invariants

- [x] 2.1 Update `IssueStaffActivationVoucher` to accept `$mode = 'standard_24h'` (`standard_24h`, `extended_7d`, `never_expires_single_use`), enforce onboarding-only for non-expiring mode, and set appropriate `expires_at`.
- [x] 2.2 Update `ReissueStaffActivationVoucher` to propagate validity mode.
- [x] 2.3 Update `RedeemStaffActivationVoucher` to enforce `fallback_disabled` when lifetime fallback attempts reach 10, increment lifetime attempts on fallback failure, and allow valid unexpired/null-expiry vouchers.
- [x] 2.4 Update downstream continuation actions (`SetStaffSetupPassword`, `ConfirmStaffTwoFactorEnrollment`, `AccountSetupController`, `EstablishStaffSession`, `ConsumeStaffTwoFactorChallenge`) to use `scopeUnexpired` instead of raw `where('expires_at', '>', now())`.

## 3. Document Template Extension for Voucher Slips

- [x] 3.1 Implement `StaffVoucherSlipSurface` in `App\Reports\Surfaces` implementing `DocumentSurfaceInterface` with standard blueprint (two-part recipient slip + office acknowledgment).
- [x] 3.2 Register `staff_voucher_slip` in `DocumentSurfaceRegistry` (`office: 'admin'`) and `personnel_voucher_modal` in `MountSlotRegistry`.
- [x] 3.3 Create `VoucherSlipPrintService` to compile active templates, inject dynamic verification QR codes from ephemeral tokens, and render HTML or PDF.
- [x] 3.4 Expose CSRF-protected POST `/staff/personnel/{user}/vouchers/print` with HMAC verification; keep credential values out of URLs.

## 4. Frontend Integration & Print Polish

- [x] 4.1 Update `VoucherDialog.svelte` to allow mode selection for authorized HR actors (`standard_24h`, `extended_7d`, `never_expires_single_use`).
- [x] 4.2 Replace inline `@media print` CSS hack in `VoucherDialog.svelte` with official document template iframe preview and print actions.
- [x] 4.3 Update countdown display in `VoucherDialog.svelte` to show "No calendar expiry · Single-use" when voucher is non-expiring.

## 5. Automated Verification & Quality Gates

- [x] 5.1 Add Pest tests in `tests/Feature/Auth/StaffActivationVoucherTest.php` covering standard 24h, extended 7d, and non-expiring activation vouchers.
- [x] 5.2 Add Pest tests ensuring non-expiring mode is rejected for `password_reset` and `mfa_reset`.
- [x] 5.3 Add Pest tests covering fallback PIN cumulative lockout after 10 attempts while QR remains redeemable.
- [x] 5.4 Add Pest tests verifying downstream setup continuation (`SetStaffSetupPassword`, `AccountSetupController`) works for non-expiring vouchers.
- [x] 5.5 Add Pest test for `VoucherSlipPrintService` and print route rendering.
- [x] 5.6 Run Pint and update HANDOFF.md with reproducible test proof.
