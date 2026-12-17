## 1. Information Architecture & Setup Integration

- [x] 1.1 Remove Communications navigation group from `StaffNavigationBuilder.php` and verify staff routing
- [x] 1.2 Add `publicCommunications()` category to `ComputeSetupReadinessQuery.php` and update capability gates in `SetupDashboardController.php`
- [x] 1.3 Add category card and direct quick-links to Announcements, Public Policies, and Privacy Policy in `Setup/Index.svelte`

## 2. Index Pages Ergonomics & Action Hierarchy Overhaul

- [x] 2.1 Refactor `Communications/Index.svelte` header, status filter button sets with counts, table kebab actions menu, and 2-tier card view
- [x] 2.2 Refactor `Communications/Policies/Index.svelte` header, status filter button sets with counts, table kebab actions menu, and 2-tier card view
- [x] 2.3 Update breadcrumbs in `Communications/Index.svelte`, `Communications/Policies/Index.svelte`, and create/edit sub-pages to reflect `Setup / ...`

## 3. Verification & Code Review

- [x] 3.1 Run Pint formatting on modified PHP files
- [x] 3.2 Run targeted Pest test suites (`StaffNavigationTest`, `SetupHubTest`, `PublicCommunicationsTest`, `PublicPoliciesTest`)
- [x] 3.3 Verify frontend compilation and run code review via reviewer agent

## 4. Unified PublicPolicy privacy management presentation

- [x] 4.1 Extend existing `PolicyForm` to select kind `policy|privacy` on create/unpublished Edit only; follow the shared owner contract, lock kind after publication/reference, and keep `is_designated_intake` out of Save/Publish forms. The UI provides the explicit unchanged-text publication recovery state for a privacy root whose old published snapshot kind is unknown.
- [x] 4.2 Show current kind, public published kind/version and the selected intake policy's safe current status in index/card DTOs. Add the separate `Use for applicant intake` action only to eligible published general privacy rows, with explicit title/version confirmation, current-selection conflict state and server-derived capability visibility.
- [x] 4.3 Keep `/communications/policies` as the only PublicPolicy workspace entry; remove/retire the legacy `/setup/privacy` source link/editor with the route owner.
- [x] 4.4 Author office-only and owned-program policy-manager regressions for staff navigation → Setup → Public Policies list/Create, source-filtered publishers, independent `public_policies` Manage visibility, and locked announcements/unrelated setup. Cover source-specific diagnostic action links and retired Setup routes.
- [ ] 4.5 Run Create/Edit/List, draft-kind validation, explicit selection after publication, confirmation/current-selection conflict, replay/source-scope denial, current/draft parity, no old Setup writer, and actual desktop/mobile browser evidence. Main must rebuild generated/SSR artifacts, confirm no `Setup/Privacy.svelte`/`/setup/privacy` references remain, and record outcomes in the owning Handoff.
