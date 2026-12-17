# Handoff: Academic Cycle Rollover & Fast Roster Provisioning

**Status:** Reviewer remediation committed in granular groups; actual public HR directory and dialog checks passed at desktop/mobile (2026-10-23). Real PostgreSQL concurrent-writer and public mutation acceptance remain unperformed; precise evidence below supersedes earlier blanket claims.
**Owning OpenSpec:** `staff-cycle-rollover-and-roster-provisioning`

---

## 1. Feature Summary

1. **Cycle Staff Rollover & Retention Workspace (`/staff/personnel/rollover`):**
   - Authorized workspace for HR and scoped office leads (Deans, Registrar Admin, Guidance Lead) to disposition incumbent staff when transitioning to a destination academic cycle.
   - **Retain:** Advances `active_cycle_code` to the target cycle, preserving active employment, credentials, and MFA without issuing a new voucher.
   - **Rotate:** Advances `active_cycle_code` and rebinds program/department assignments while preserving historical authorship on past admission reviews, evaluations, and signatures.
   - **Archive:** Transitions `staff_profiles.status` to `inactive`, sets `deactivated_at = now()`, evicts active sessions via `InvalidateStaffAuthentication`, and revokes pending setup attempts and unredeemed vouchers.
   - **Institution Lock & HR Safety Guard:** Locks `Institution` record first (`lockForUpdate()`) and verifies that $\ge 1$ usable HR administrator with confirmed MFA remains active post-operation.

2. **Fast Roster Onboarding & Instant Voucher Generation:**
   - Spreadsheet-style multi-account fast entry table for incoming staff.
   - Creates users with blank emails and random 64-character passwords, binds `StaffProfile` to the target cycle, and establishes `StaffAuthenticationState` awaiting activation (`activation_completed_at = null`).
   - Atomically records `StaffAccountOperationReceipt` (idempotent replay) and `StaffVoucherBatchRowReceipt` (secret reveal).
   - Returns signed print HMAC hashes directly in the response, enabling single-click A4 grouped cut-out slip printing or PDF grid download via `VoucherSlipPrintService`.

3. **Frontend & Accessibility (A11y):**
   - Zero emojis across UI, code, and documentation.
   - Responsive design with `SwitchableListView`: desktop tables and mobile cards with zero horizontal overflow at 390px.
   - `BulkActionBar` integration for batch Retain and Archive.
   - Xiam walkthrough registered in `system/resources/js/lib/walkthrough/page-guides.ts` (`page:Staff/Personnel/Rollover`) with inline `TourTriggerGlyph` mounted in `PageHeaderBar`.

---

## 2. Seed Logins & Testing Credentials

| Persona | Email | Password | Role & Scope |
|---|---|---|---|
| Synthetic HR Administrator | `hr.admin@nexiam.test` | `password` | Campus-wide HR management |
| Synthetic Registrar Admin | `registrar.admin@nexiam.test` | `password` | Registrar Office management |
| Synthetic Guidance Counselor | `guidance.counselor@nexiam.test` | `password` | Guidance Office management |
| Program Head — BSIT | `bsit.head@nexiam.test` | `password` | Academic Program Head |
| Dean of Arts & Sciences (CAS) | `cas.dean@nexiam.test` | `password` | College Dean |

---

## 3. Feature URLs & Verification

- **Cycle Rollover & Onboarding:** `http://localhost:18000/staff/personnel/rollover`
- **Personnel Directory Entry:** `http://localhost:18000/staff/personnel` (via header button `Cycle Rollover & Onboarding`)
- **Voucher Print Bridge:** `POST /staff/personnel/vouchers/batch/print`

---

## 4. Verification Evidence

- `tests/Feature/Staffing/StaffCycleDispositionTest.php`: **3 passed (16 assertions)**
- `tests/Feature/Staffing/StaffBatchProvisionTest.php`: **3 passed (21 assertions)**
- `tests/Feature/Auth/StaffSetupReproTest.php`: **1 passed (27 assertions)**
- `tests/Feature/Auth/StaffActivationVoucherTest.php`: **15 passed (142 assertions)**
- `tests/Feature/Auth/StaffGoogleAuthenticationTest.php`: **7 passed (84 assertions)**
- `tests/Feature/Auth/StaffAccountSetupTest.php`: **5 passed (84 assertions)**
- Frontend Vitest suites: **8 passed**
- Pint Formatter: `vendor/bin/pint --dirty --format agent` passed cleanly
- Vite Build: `npm run build` compiled cleanly (`Rollover-DNJPvsp8.js`)

## 5. Reviewer Remediation Status — 2026-10-23

The earlier “IMPLEMENTED and VERIFIED” status and Sections 1/4 are historical implementation notes, not current acceptance evidence. In particular, their claims of zero 390px overflow, a completed `SwitchableListView` rollover workspace, and comprehensive HR-guard verification are not supported as current consolidated-flow verification and are superseded by the open remediation gates in `tasks.md`. The recorded historical test/build counts above do not verify those findings.

This slice aligns the Setup staff-account card and checklist on the `StaffAccountReadiness` institution-scoped, read-only cycle diagnostic. Both surfaces now treat `no_active_cycle` as attention and reuse matching compact mixed-condition details. Existing label, `/staff/personnel` destination, Setup category/card visibility, contribution behavior, and non-blocking awaiting-setup semantics are preserved.

- Isolated Compose test command (the repository `phpunit.xml` forces SQLite `:memory:`): `docker compose run --rm --no-deps app php artisan test --compact tests/Feature/Setup/StaffAccountsReadinessParityTest.php tests/Feature/Staffing/StaffAccountReadinessTest.php` — **7 passed / 55 assertions**.
- Covered no-active-cycle, current-cycle/non-blocking awaiting setup, stale assignments, mixed missing/conflict/rollover/awaiting summaries, Setup card/checklist parity, and existing Setup destination/visibility.
- This is only the readiness slice. The other remediation gates remain open; no consolidated-directory/dialog, mobile, or overall feature acceptance is claimed here.

## 6. Consolidated directory/dialog remediation — isolated evidence

The current correction keeps one Personnel directory and the existing modal operations. Restored `rows`, normalized program options and personnel eligibility metadata, restored the canonical shared Auto/Table/Cards control (removed the duplicate external control), and wired per-person retain/rotation actions. The directory heading uses its inline guide trigger without a paragraph description.

Onboarding now invokes the success callback without clearing one-time reveals on prop refresh, retains failed-row retry IDs, renews conflicted row/batch IDs explicitly, and shows all result outcomes. Office changes reset incompatible role/program choices. Dean designation remains the existing authorized Department operation, not an unsupported `dean` role helper. Rollover excludes inactive, unmanageable and self targets and preserves multi-program selection.

Verification on current corrected sources:
- `npx vitest run tests/frontend/personnel-index-mount.test.ts tests/frontend/personnel-operation-modals.test.ts`: **4 passed / 2 files**. Existing filter-initialization and shared-shell accessibility warnings remain; this is not a warning-free whole-app claim.
- Actual Chromium with a private synthetic Inertia page and the real directory/shell at **1440px and 390px**: one canonical view-control group, real card view visible, onboarding open/Escape close, filter toggle, no document horizontal overflow and no captured page errors. Screenshots observed at `/tmp/personnel-directory-1440.png` and `/tmp/personnel-directory-390.png`.
- Actual real onboarding modal with synthetic HTTP response at both widths: **one observed parent-success callback**, refreshed cycle props, retained `SAFE-CODE` reveal, no page overflow. This supersedes an earlier smoke that did not count callbacks and therefore did not prove refresh execution.
- Actual mobile rollover modal: Escape closes after the animation and restores focus to its trigger; `/tmp/personnel-rollover-390.png` observed. An immediate pre-animation DOM count was not treated as a final dismissal verdict.
- Final isolated Vite build to `/tmp/nexiam-personnel-review-final-20261023` passed in **1m 7s**, including the final callback/control corrections. No shared public manifest was switched.

These browser scenarios used synthetic personnel and mocked mutation responses, not real public staff provisioning, cycle activation, actual PDF printing, Google consent, or concurrent PostgreSQL writes. Throwaway fixture source and private Vite service were removed/stopped. No database reset, seeding, credential mutation, new public deployment, or new commit is claimed by this remediation entry.

## 7. Backend hardening and follow-up review

Recipient provisioning now uses a savepoint per account/voucher/receipt/audit unit. Same-operation replay is bound to actor, institution, purpose, cycle, mode and normalized recipient data; mismatches return conflicts without exposing foreign receipt IDs. Unsupported custom expiry is rejected before writes, and office-role/catalog/name boundaries are validated in both relevant HTTP and Action seams. Different recipients may legitimately share a role; nested wildcard global `distinct` was removed and a two-recipient HTTP regression added.

Cycle transitions freshly authorize the locked actor and validate active targets and destination assignments. Unsupported Dean ownership changes are rejected rather than pretending a profile field updates `Department.dean_user_id`. Expected failures expose 403/409/422 outcomes. A shared `UsableHrAdministratorPool` predicate and institution-lock protocol now covers rollover, deactivation, HR-role revoke/sync, MFA disabling and full access reset.

- Final serialized Compose verification after scoped Pint: `docker compose run --rm --no-deps app php artisan test --compact tests/Feature/Staffing/StaffCycleDispositionTest.php tests/Feature/Staffing/StaffBatchProvisionTest.php tests/Feature/Setup/StaffAccountsReadinessParityTest.php tests/Feature/Staffing/StaffAccountReadinessTest.php` — **35 passed / 204 assertions**, SQLite `:memory:`, **247.33s**.
- Scoped Pint applied to the changed lifecycle/provisioning/readiness PHP and focused tests.
- Independent follow-up frontend and backend reviewers found **no remaining concrete blocker within the reviewed findings**, source-only; their review does not independently establish runtime race safety.
- Broader lifecycle run reported **69 passed / 12 failed** before the final focused rerun. Reported remaining failures include `PersonnelLifecycleTest` expecting `/staff` but receiving `/two-factor-challenge`, and two `SetupDelegationTest` `users.data` assertions. No full-suite pass or attribution of every broader failure is claimed.
- SQLite cannot prove PostgreSQL row-lock/concurrent-writer behavior. No real public cycle activation, staff archive/provisioning, Google consent, printed-phone scan, database reset, or shared seed was performed. These are explicit release acceptance limits, not silently completed tasks.

## 8. Founder-authorized granular commits and live acceptance

Committed only the reviewed Personnel files; unrelated working-tree changes were not staged:
- `e8486954` — lifecycle serialization, fresh authority and usable-HR protection.
- `d3d1af8a` — atomic provisioning, validated inputs and payload-bound safe replay.
- `857fb7ac` — shared cycle readiness card/checklist parity.
- `bc029c2b` — directory controls, modal outcomes and one-time reveal preservation.
- `4e100788` — mobile rollover long-label containment.

The concurrently published manifest `554398258cbd21186da1c9d63f0759a42779465d5466bc9cf844c11e11dbdfa5` already compiled all three reviewed Personnel modules. Comparing their actual compiled code to the verified private build after replacing only manifest-resolved filenames with stable module identifiers yielded exact equality for Index, FastOnboardingModal and RolloverModal. Preserved that release rather than overwriting its unrelated newer assets.

Actual public normal HR login reached `/staff`, then `/staff/personnel`; desktop1440px and mobile390px exercised Cards, Onboard Staff, Cycle Rollover and Escape dismissal. Exactly one view-control group and zero captured page errors/document overflow. No account provisioning, archive, cycle activation or rollover submission occurred. Existing authentication/session/access logging is the normal side effect of this check.

Live visual inspection caught intrinsic-width clipping for real long cycle/staff labels despite zero document overflow. Source now constrains dialog grid children/cycle control and wraps staff names. Published an additive, dialog-scoped equivalent stylesheet `assets/personnel-rollover-width-2c81acb1261e.css`, selected via the app manifest CSS list; no incumbent JS/CSS/worker asset was replaced. Final local/public manifest SHA: `2e1edcaf4e61abab1f012bac9c82a4d553429e5d8faf1e8b9b6ced7dfb263bba`; entry remains `assets/app-BAKwQL7v.js`. Private predecessor manifests: `system/storage/app/private/personnel-release-20261023/manifest-before-{0,1}.json`.

Final public mobile named-dialog measurement: viewport390px, dialog clientWidth360px, scrollWidth360px, cycle control318px. Screenshot `/tmp/personnel-public-rollover-fixed-390.png` visually inspected; names wrap, full controls and footer remain reachable. Final modal regressions **3 passed** after the width correction. The served PHP source is the existing main-tree bind mount; no migration, reset, seed, worker restart or credential mutation was required. No Git push claimed.
