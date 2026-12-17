## Why

Public announcements and public policies are exposed in the primary staff navigation sidebar as a top-level "Communications" group, cluttering daily operational navigation with low-frequency institutional governance tasks. Their management indexes (`/communications` and `/communications/policies`) are also button-heavy, with raw status selects and prominent sub-navigation. This change consolidates those indexes into the Institutional Setup hub (`/setup`), streamlines their existing table/card actions, and makes the current PublicPolicy workspace the sole privacy notice and intake-designation editor; the legacy `/setup/privacy` write path is retired by its route owner.

## What Changes

- **Sidebar Information Architecture**: Remove the `Communications` section from `StaffNavigationBuilder.php`. Staff with announcement or policy capabilities access them via `System -> Setup`.
- **Setup Readiness Integration**: Add `public_communications` category under `institutional_setup` in `ComputeSetupReadinessQuery.php` using the designated published PublicPolicy revision for intake readiness, not legacy PrivacyPolicy activation.
- **Setup Hub Quick Links**: Add direct links to Announcements (`/communications`) and Public Policies (`/communications/policies`) in `Setup/Index.svelte`; remove the obsolete `/setup/privacy` editor link.
- **Index Pages Header Cleanup**: Remove the multi-button sub-navigation row under the header in `Communications/Index.svelte` and `Policies/Index.svelte`; place a clean `[ View Public Board ↗ ]` / `[ View Public Policies ↗ ]` link in the header action slot.
- **Status Filter Button Sets**: Replace `<select>` status dropdowns with an interactive segmented pill bar displaying active counts (`All`, `Published`, `Drafts`, `Scheduled`, `Withdrawn`).
- **Table Presentation**: Make the document title/row clickable to open edit/details, enforce tabular numbers, and consolidate the 4–5 inline buttons into a single `[···]` dropdown menu (`Edit`, `Publish`, `View Live`, `Withdraw`).
- **Card Presentation**: Align card views to `SwitchableListView cardsInset={false}` and `craft-card` layout with glance tier (Title, Target, Status badge, privacy kind/current-intake designation state where applicable, summary) and clean footer (single `Edit` button + `[···]` menu).
- **Unified Privacy Management**: Extend the existing shared `PolicyForm.svelte` with immutable-after-publication kind classification and add a separate `Use for applicant intake` action for eligible already-published general privacy rows. Program-scoped policy forms remain owned-program-only and cannot designate institution-wide intake consent. Show kind and selected/current state, with confirmation; use existing PublicPolicy commands/capabilities rather than a second editor or new role.

## Capabilities

### New Capabilities
<!-- None: uses existing capabilities and models -->

### Modified Capabilities
- `shared-public-communications`: Update staff navigation and index ergonomics to show PublicPolicy kind/designation state and the single privacy workspace while preserving existing policy manage/publish capabilities; the shared owner defines the underlying transaction/revision contract.

## Impact

- `system/app/Support/Navigation/StaffNavigationBuilder.php`: Removed `Communications` sidebar section.
- `system/app/Setup/Queries/ComputeSetupReadinessQuery.php`: Added `publicCommunications()` under `institutional_setup`.
- `system/resources/js/Pages/Setup/Index.svelte`: Added quick-links and category presentation for public communications.
- `system/resources/js/Pages/Communications/Index.svelte`: Refactored header, status pills, table kebab menu, and card layout.
- `system/resources/js/Pages/Communications/Policies/Index.svelte`: Refactored header, status pills, table kebab menu, and card layout.
- `system/resources/js/Pages/Communications/Policies/PolicyForm.svelte`: Add current PublicPolicy kind/designation controls and saved-versus-published presentation to the existing Create/Edit workflow.
