## Context

Public communications (Announcements and Public Policies) allow designated staff (Registrar clerks/leads, Guidance clerks/leads, and Program Heads/Deans) to author and publish notices and standing policies. Previously, these were placed as a top-level `Communications` group in `StaffNavigationBuilder.php`. At the same time, the management pages (`Communications/Index.svelte` and `Communications/Policies/Index.svelte`) rendered a legacy button-heavy interface with up to 5 buttons per table row/card, raw select dropdowns for status filtering, and prominent sub-navigation buttons occupying vertical space.

## Goals / Non-Goals

**Goals:**
- Consolidate announcements and public policies under the `/setup` readiness hub and preserve the existing Permissions/CapabilityAuthorizer boundaries.
- Implement segmented status filter pill buttons (`All`, `Published`, `Drafts`, `Scheduled`, `Withdrawn`) displaying active counts.
- Modernize table and card presentations using `SwitchableListView cardsInset={false}`.
- Replace the 4–5 inline row buttons with a single primary click-to-edit action and a unified `[···]` dropdown menu containing secondary actions (`Edit`, `Publish`, `View Live`, `Withdraw`).
- Show the public policy kind and current designated intake state on the existing Public Policies list without a second policy registry or editor.

**Non-Goals:**
- Altering public policy reading routes (`/announcements`, `/policies`, `/programs/{code}/policies`) or the public paper-pin bulletin design (`PolicyBulletinCard.svelte`).
- Creating a separate PrivacyPolicy editor, management route, authorization capability or approval stage; policy kind/designation mutations extend the existing shared PublicPolicy workspace and its existing publish authority.
- Changing unrelated announcement/profile APIs or their persistence contracts.

## Decisions

1. **Information Architecture Relocation**:
   - `StaffNavigationBuilder.php`: Remove `Communications` group.
   - `ComputeSetupReadinessQuery.php`: Add `public_communications` category under `institutional_setup`, verifying active cycle announcements and actual designated published PublicPolicy rather than legacy PrivacyPolicy activation.
   - `Setup/Index.svelte`: Add quick-action links to Announcements (`/communications`) and Public Policies (`/communications/policies`); retire the obsolete `/setup/privacy` link so there is one legal/public policy workspace.

2. **Index Header & Navigation**:
   - Remove the 3 sub-navigation outline buttons under the header.
   - Place a single subtle external link in the `PageHeaderBar` actions (`[ View Public Board ↗ ]` or `[ View Public Policies ↗ ]`) beside the primary creation button.

3. **Status Filter Button Sets**:
   - Implement interactive segmented filter pills displaying live counts (`All (N)`, `Published (N)`, `Drafts (N)`, `Scheduled (N)`, `Withdrawn (N)`).
   - Retain search input and placement dropdown (`All`, `General`, `Program`).

4. **Table & Card Action Hierarchy**:
   - Table: Title is clickable to edit. Enforce tabular numbers. Single `[···]` dropdown menu for secondary actions.
   - Card: 2-tier structure with Glance Tier (Title, Target, Status badge, 2-line summary) and Footer (single `Edit` button + `[···]` menu).
   - Menu items: `Edit`, `Publish` (if draft and authorized), `View live on portal ↗` (if published), and `Withdraw` (destructive).

## Risks / Trade-offs

- **Discoverability for Staff without General Setup Access**: Staff with announcement or policy capabilities but without general registrar setup access must still access `/setup` or direct routes.
  - *Mitigation*: Ensure `SetupDashboardController` permits users who hold `COMMUNICATIONS_ANNOUNCEMENTS_MANAGE` or `COMMUNICATIONS_POLICIES_MANAGE`, or retain direct route links. In `StaffNavigationBuilder`, verify they can access Setup.

## Founder correction: Unified intake privacy management

The existing `Communications/Policies` list/Create/Edit workflow is the sole new-policy authoring surface. Extend the shared `PolicyForm` with `kind` classification on create and unpublished Edit, and display the current published designation on policy rows/cards. Designation is not a draft checkbox: show a separate `Use for applicant intake` action only on eligible already-published general privacy rows, with the current selection and confirmation context. This is a display/interaction integration of the shared PublicPolicy management contract, not a parallel PrivacyPolicy CRUD surface. Program-scoped policy forms remain restricted to their existing owned-program source and cannot offer intake designation.

Policy-only Registrar/Guidance or owned-program managers remain able to reach Setup through the existing staff navigation without `registrar.setup.manage`. The Public Policies card and diagnostic action use only an existing source-scoped `communications.policies.manage` publisher result; announcement and knowledge diagnostic actions use their own manage capabilities rather than a shared “communications” boolean. Publish-only access does not imply draft-management/read access.

`Setup/Index.svelte` links only to `/communications/policies` for public policy work; remove its old `/setup/privacy` quick link when the route owner retires that writer. Preserve `privacy_policies`, historical attempt foreign keys and prior consent evidence. This UI plan does not directly edit `web.php` or remove the legacy controller; coordinate that route boundary with its owner.
