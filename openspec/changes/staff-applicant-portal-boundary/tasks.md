## 1. Lock the narrow regression

- [x] 1.1 Trace login → saved destination and existing staff home/session/client seams; inspect legacy `AuthController::store()` and recorded applicant-shell evidence. PHP LSP references attempted but no server available. Founder approved always-home completion and stale-tab generation recovery on 2026-10-19.
- [x] 1.2 Extended existing Auth/Applicant tests with old staff/applicant intent safe landing, staff applicant-dashboard recovery and applicant preservation; added stale-generation read/write, remembered restore and current-generation denial regressions. Relevant fail-before proof observed. Final three suites: 27 passed / 142 assertions; genuine setup completion: 1 passed / 11 assertions.

## 2. Repair existing seams

- [x] 2.1 Updated `CompleteStaffAuthentication` to discard all saved intent and redirect to named `staff.home`; account-setup completion also clears intent. `ApplicantPortalController::dashboard()` reuses `StaffSurface` to redirect valid staff before projection. No role routing or intended-URL resolver.
- [x] 2.2 Added `X-Staff-Generation` mismatch fencing to `EnsureActiveStaffSession` after real session validation, including remembered/nonstaff transition paths. Stale reads/writes receive 409/no-store/location before downstream work; session, capabilities, denial audit and lease policy remain authoritative.
- [x] 2.3 Added root lifecycle and same-origin Inertia/shared Axios/fetch generation guards, hard recovery without write replay, and account-change-aware idle handling. Genuine guest transitions remove old headers; a waiting staff `/login` tab follows a completed sibling login, excluding applicant/public pages. Focused frontend regressions: 30 passed; scoped library TypeScript check passed.

## 3. Verify and record

- [x] 3.1 Focused Compose auth/session/applicant regressions passed (27/142 + setup 1/11 + applicant preservation 2/28 + mismatched-confirmation 1/7); frontend 30 passed, scoped library TypeScript and Pint passed. Normal production build passed; scoped ESLint limitations disclosed. Actual compiled HTTPS two-tab switching, waiting staff-login recovery, staff applicant-dashboard redirect and genuine `/admin` 403 were exercised. No reset/reseed or MFA-policy change.
- [x] 3.2 Updated HANDOFF, project context, master checkpoint and original applicant-interface diagnostic with observed proof, existing demo credentials, no-seed/reset requirement, reproduction steps, paths and limits. Amended OpenSpec strictly validated; no full-suite or clean-global-lint claim.
