# Technical Design: Staff Voucher Indefinite Mode, Per-Office Policy & Document Template Integration

## Context
NEXIAM's staff onboarding and credential recovery pipeline (`staff_activation_vouchers`) currently enforces a strict 24-hour expiration (`$expiresAt = now()->addHours(24);`). In physical administrative workflows across Philippine state universities, appointment papers and onboarding slips are frequently distributed days prior to report-in or during multi-day faculty orientations. In addition, `VoucherDialog.svelte` currently uses an unstyled `.voucher-slip` container and an `@media print` CSS hack with `window.print()`, bypassing the official `DocumentTemplate` architecture introduced on 2026-10-15.

## Goals / Non-Goals

**Goals:**
- Provide 3 structured voucher lifetime modes: `standard_24h` (default), `extended_7d`, and `never_expires_single_use`.
- Restrict `never_expires_single_use` strictly to initial onboarding (`purpose = 'activation'`) for unactivated accounts, fail-closing against `password_reset` and `mfa_reset`.
- Migrate `staff_activation_vouchers.expires_at` to nullable timestamp and establish `scopeUnexpired` across all downstream setup query consumers.
- Add cumulative failed attempt tracking on fallback PINs to defeat slow distributed brute force on long-lived vouchers.
- Implement `staff_voucher_slip` as an official `DocumentSurfaceInterface` in `App\Reports\Surfaces` with MountSlotRegistry integration and `VoucherSlipPrintService`.
- Upgrade `VoucherDialog.svelte` with mode selection, document template preview, and print actions, removing inline `@media print` CSS.

**Non-Goals:**
- Merging applicant vouchers (`applicant_access_challenges`) and staff vouchers (`staff_activation_vouchers`) into a single table. They have distinct security semantics and lifecycle constraints.
- Modifying the finite 10-minute setup attempt window after redemption. Once redeemed, the user still must complete password and factor setup within 10 minutes.
- Enabling non-expiring recovery tokens for passwords or MFA resets.

## Decisions

### 1. Validity Modes & Onboarding Exclusivity
- **Decision:** Introduce an explicit `mode` parameter: `standard_24h`, `extended_7d`, and `never_expires_single_use`.
- **Constraint:** In `IssueStaffActivationVoucher`, if `$mode === 'never_expires_single_use'`, the action validates that `$purpose === 'activation'` and that target account setup is not yet completed (`$target->staffProfile->user->staffAuthenticationState?->activation_completed_at === null`).
- **Rationale:** MFA resets wipe existing factors and recovery codes immediately upon voucher redemption. Allowing non-expiring reset tokens would create long-term account takeover risks.

### 2. Centralized Unexpired Scope & SQL Safety
- **Decision:** Define `scopeUnexpired(Builder $query)` on `StaffActivationVoucher`:
  ```php
  public function scopeUnexpired(Builder $query): void
  {
      $query->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
  }
  ```
- **Rationale:** Plain SQL `WHERE expires_at > now()` evaluates to FALSE for NULL values, breaking downstream actions (`SetStaffSetupPassword`, `ConfirmStaffTwoFactorEnrollment`, `AccountSetupController`, `EstablishStaffSession`). Centralizing this query scope eliminates subtle SQL breakage.

### 3. Fallback PIN Lifetime Failure Cap
- **Decision:** Track `cumulative_failed_attempts` on `staff_activation_vouchers`. If `cumulative_failed_attempts >= 10`, fallback PIN redemption is permanently locked (`fallback_disabled = true`), but the high-entropy 128-bit QR path remains redeemable.
- **Rationale:** 40-bit Base32 PINs without a calendar expiration could otherwise be subjected to low-and-slow brute-force guessing over weeks or months.

### 4. Official Document Surface: `staff_voucher_slip`
- **Decision:** Register `staff_voucher_slip` under `DocumentSurfaceRegistry` (`office: 'admin'`) and `personnel_voucher_modal` in `MountSlotRegistry`.
- **Layout:** Default A4 blueprint rendering a two-part split: top recipient voucher slip with verification QR and fallback code, bottom institutional security instructions and office copy acknowledgment.
- **Rendering:** `VoucherSlipPrintService` compiles the blueprint or active `ReportTemplate` and renders either HTML preview or PDF via `PrintRenderer`.

### 5. Secret-Safe Print Transport
- **Decision:** The authorized print endpoint accepts credentials and the issuance HMAC in a CSRF-protected POST body, never in a query string or URL. It rechecks the user's current authority, voucher ownership/state/expiry, and token digest before rendering.
- **Rendering:** HTML and PDF are returned with `Cache-Control: no-store, private`. The frontend consumes them as in-memory `Blob` URLs, does not store them in IndexedDB, and revokes the HTML object URL when the dialog closes. The HMAC provides request integrity; it is not a substitute for confidentiality or authorization.

## Risks / Trade-offs

- **Risk: Unused Paper Slip Compromise:** A physical slip left unattended remains valid until redeemed or revoked.
  - *Mitigation:* Clear slip labeling ("No calendar expiry · Single-use · Revocable"), audit logging with issuing actor identity, and atomic revocation whenever HR reissues or deactivates the staff account.
- **Risk: Downstream Session Leakage:** A user assumes non-expiring voucher means non-expiring setup session.
  - *Mitigation:* Setup attempts remain strictly bound to a 10-minute timeout after redemption.
