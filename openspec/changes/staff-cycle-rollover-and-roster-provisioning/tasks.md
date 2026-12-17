## 1. Backend Domain Actions & Security Invariants

- [x] 1.1 Implement `TransitionStaffCycleDisposition` Action supporting Retain, Rotate, and Archive dispositions with `Institution::lockForUpdate()`, post-operation usable HR admin guard, and `InvalidateStaffAuthentication` session eviction.
- [x] 1.2 Implement `BatchProvisionStaff` Action creating user records with blank email + random password, `StaffProfile` bound to destination cycle, single-use activation vouchers, dual operation receipts, and signed print hashes.
- [x] 1.3 Create `TransitionStaffCycleDispositionRequest` and `BatchProvisionStaffRequest` FormRequests enforcing actor ceiling and input structure.
- [x] 1.4 Implement `StaffCycleDispositionController` with disposition and fast-provision endpoints, and register named routes in `routes/web.php`.
- [x] 1.5 Add comprehensive Pest feature tests in `tests/Feature/Staffing/StaffCycleDispositionTest.php` and `tests/Feature/Staffing/StaffBatchProvisionTest.php`.

## 2. Frontend Rollover Workspace & Fast Roster Entry

- [x] 2.1 Implement `Rollover.svelte` component (or modal integration in `Personnel/Index.svelte`) with `SwitchableListView` supporting desktop tables and mobile cards with zero horizontal overflow at 390px.
- [x] 2.2 Integrate `BulkActionBar.svelte` for selecting multiple personnel to Retain or Archive.
- [x] 2.3 Implement spreadsheet-style fast-entry row editor for incoming staff with instant bridge to `VoucherSlipPrintService`.
- [x] 2.4 Register the workspace in `system/resources/js/lib/walkthrough/page-guides.ts` and attach `TourTriggerGlyph` via `PageHeaderBar` with zero emojis.
- [x] 2.5 Run Pint code formatter, Vitest frontend tests, and Pest test suite.

## 3. Founder-requested robustness review remediation (2026-10-23)

Earlier completion marks describe initial implementation, not acceptance of the consolidated flow. The reviewer found blocking defects; the following gates supersede blanket readiness claims.

- [x] 3.1 Restore directory rows and shared view-control interface, normalize program options, and mount the real directory component.
- [x] 3.2 Preserve voucher reveals across prop refresh, render all row outcomes, retain retry identities, and validate office-dependent role choices.
- [x] 3.3 Reauthorize locked lifecycle actors; validate destination scope/catalog, active targets and authoritative Dean designations; serialize HR-survival checks with existing deactivation, role removal/synchronization, MFA disable and full reset.
- [x] 3.4 Make recipient creation/voucher/audit atomic per row; bind receipt replay to actor, institution, purpose and payload; reject unsupported inputs before writes.
- [x] 3.5 Map expected lifecycle failures to actionable non-500 responses and verify behavior regressions.
- [x] 3.6 Exercise actual directory/dialog paths at desktop and mobile sizes, record verification limits, and complete a follow-up review. Synthetic rendered acceptance is recorded; this is not public mutation or PostgreSQL concurrency acceptance.
- [x] 3.7 Align the Setup staff-account card/checklist on the shared read-only cycle diagnostic, including no-active-cycle, current/stale parity, mixed issue summaries, and preserved legacy visibility/state semantics.
- [ ] 3.8 Exercise reciprocal lifecycle writers on an owned PostgreSQL runtime before claiming concurrency acceptance; reconcile broader suite failures and verify authenticated public rollout separately. No public credential/cycle writes or database reset are authorized by these test results.
