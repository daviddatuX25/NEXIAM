# Proposal: Staff Voucher Indefinite Mode, Per-Office Policy & Document Template Integration

## Why
Physical staff onboarding in university operations frequently involves handing paper credential slips to new hires during departmental orientations or faculty onboarding days, well before their active duty start date or over weekends. The current hardcoded 24-hour expiration forces frequent administrative reissue cycles for legitimate new staff who have not yet accessed a workstation. Furthermore, printing voucher slips currently relies on an unstyled inline `@media print` CSS hack with `window.print()` in `VoucherDialog.svelte`, which lacks institutional branding, cannot be centrally formatted in Document Template Studio, and produces unpredictable browser margins.

## What Changes
- Add support for configurable staff voucher validity modes (`standard_24h`, `extended_7d`, and `never_expires_single_use`) in `IssueStaffActivationVoucher`.
- Restrict `never_expires_single_use` strictly to initial account onboarding (`purpose = 'activation'`) for unactivated accounts, explicitly blocking it for `password_reset` and `mfa_reset`.
- Make `staff_activation_vouchers.expires_at` nullable and update all downstream continuation actions to support unexpired/null-expiry vouchers without SQL evaluation failures.
- Harden the 8-character fallback PIN with a lifetime failure cap (10 total failed attempts permanently disables the fallback PIN, preserving the high-entropy QR path).
- Extend NEXIAM's official Document Template engine (`App\DocumentTemplate`) with a new `staff_voucher_slip` surface in `DocumentSurfaceRegistry` and mount slot in `MountSlotRegistry`.
- Introduce `VoucherSlipPrintService` for server-side HTML preview and PDF generation using `PrintRenderer`.
- Upgrade `VoucherDialog.svelte` to support mode selection for authorized HR actors, embed official document template previews, and eliminate the legacy `@media print` CSS hack.

## Capabilities

### New Capabilities
- `staff-voucher-modes`: Configurable voucher validity lifetimes (standard 24h, extended 7d, non-expiring initial onboarding single-use) with strict security bounds, cumulative PIN failure lockouts, and downstream query safety.
- `staff-voucher-document-template`: Integration of physical voucher slips into the official Document Template system (`staff_voucher_slip` surface, MountSlotRegistry mounting, Document Template Studio customization, and dedicated print service).

### Modified Capabilities
- `staff-authentication`: Extend staff activation voucher generation and redemption to handle nullable expiry, multi-mode validity, and cumulative brute-force protection.
