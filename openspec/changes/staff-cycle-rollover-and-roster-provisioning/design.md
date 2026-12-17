## Context

NEXIAM structures institution operations around Academic Cycles (`AcademicCycle`). Personnel access and authority are bound to `StaffProfile.active_cycle_code`. When starting an academic cycle, HR and office heads need a cohesive way to review incumbent staff and onboard incoming staff without repetitive manual creation or risk of accidental lockout.

## Goals / Non-Goals

**Goals:**
- Provide atomic academic cycle dispositioning (`retain`, `rotate`, `archive`) for incumbent staff.
- Preserve canonical database values (`status = 'active'` vs `status = 'inactive'`) while presenting institutional "Archived" semantics.
- Enforce institution-level serialized guard preventing loss of the last active, MFA-confirmed HR administrator.
- Provide fast-entry multi-account provisioning with immediate voucher issuance and signed print tickets.
- Uphold zero-emoji institutional minimalism and responsive mobile UX ($\le 390$px).

**Non-Goals:**
- Hard deletion of user accounts or historical audits.
- Overwriting existing ready credentials for retained staff.
- Automatic creation of arbitrary applicant or operational pipeline data.

## Decisions

### 1. Separation of Cycle Binding from Employment Status
`active_cycle_code` represents active operational scope for capability checks, whereas `status` (`active`/`inactive`) represents ongoing institutional employment.
- Retained staff advance `active_cycle_code` while preserving existing password and MFA.
- Archived staff retain historical `active_cycle_code` for provenance while transitioning `status` to `inactive` with active session eviction.

### 2. Institution-Level Usable HR Safety Lock
In `TransitionStaffCycleDisposition`, the institution record is locked first (`Institution::lockForUpdate()`). Before committing any deactivation, the post-operation pool of usable HR administrators (status active, confirmed 2FA, valid password) is evaluated. If fewer than 1 remain, the entire transaction is aborted.

### 3. Dual Receipt Coordination for Fast Provisioning
`StaffAccountOperationReceipt` coordinates the unique creation of the user record, while `StaffVoucherBatchRowReceipt` guarantees single-reveal voucher issuance and idempotent replay without token rotation.

### 4. Zero-Emoji Institutional Minimalist UI
All components use Lucide icons, institutional muted color tokens, `@/Components/kit/BulkActionBar.svelte`, and `SwitchableListView` (desktop tables, mobile cards). Xiam guide is registered via `PageHeaderBar`'s `tourKey="page:Staff/Personnel/Rollover"`.

## Risks / Trade-offs

- **Risk:** High concurrency during cycle rollover across departments.
  - **Mitigation:** Order locks deterministically: Institution first, followed by Target User/Profile/State.
- **Risk:** Stale voucher tokens during print generation.
  - **Mitigation:** Generate signed print HMAC hashes directly in the provisioning response so the print view can be loaded immediately without re-querying raw secrets.
