## Why

When transitioning to a new academic cycle or onboarding new academic personnel, HR and scoped office heads (Deans, Registrar, Guidance) need a streamlined, unified workflow to disposition incumbent staff (Retain active access, Rotate assignments, or Archive departing accounts) and quickly define incoming personnel rosters with immediate voucher slip printing. Currently, staff management requires manual one-by-one account setup, lacks structured cycle rollover dispositioning, and separates creation from voucher generation.

## What Changes

- Add an authorized, scoped academic cycle rollover workspace where HR and office heads review incumbent personnel for a destination academic cycle and apply explicit dispositions:
  - **Retain:** Advances `active_cycle_code` to the target cycle, preserving active employment, credentials, and MFA without re-issuing vouchers.
  - **Rotate:** Advances `active_cycle_code` to the target cycle and rebinds program/department assignments while keeping historical sign-offs attributed to the original user ID.
  - **Archive:** Transitions `staff_profiles.status` to `inactive`, stamps `deactivated_at`, evicts active sessions via `InvalidateStaffAuthentication`, and revokes pending setup attempts and unredeemed vouchers.
- Add an institution-level serialization lock and post-operation invariant check ensuring that at least one usable HR administrator with confirmed MFA remains active at all times, preventing accidental or concurrent lockout.
- Add a fast-entry batch personnel onboarding interface allowing HR and scoped office heads to add multiple staff rows (Name, Office, Role Helper, Programs) and immediately commit them with single-use activation vouchers and signed print hashes in one atomic, idempotent transaction.
- Integrate directly with `VoucherSlipPrintService` for immediate A4 grouped cut-out slips and PDF download.
- Register the new workspace in Xiam page guides (`page-guides.ts`) under `setup` domain with contextual inline `TourTriggerGlyph`, adhering to NEXIAM's zero-emoji minimalist institutional design philosophy.

## Capabilities

### New Capabilities
- `staff-cycle-disposition`: Scoped academic cycle rollover dispositioning (Retain, Rotate, Archive) with atomic `active_cycle_code` advancement, session eviction, and HR lockout guards.
- `staff-fast-roster-provisioning`: Fast-entry multi-account provisioning with atomic account creation, profile binding, voucher issuance, dual operation receipts, and instant print slip generation.

### Modified Capabilities
None. Existing `staff-account-preparation` and `staff-voucher-distribution` remain unchanged authority.

## Impact

- System-only implementation in `system/app/Staffing/Actions`, `system/app/Http/Controllers/Staff`, `system/app/Http/Requests/Staff`, `system/resources/js/Pages/Staff/Personnel`, and `system/resources/js/lib/walkthrough`.
- Strict preservation of foreign key integrity; no historical admission records, scoring rosters, or clearance receipts are mutated.
- Zero emojis across UI, code, and documentation.
