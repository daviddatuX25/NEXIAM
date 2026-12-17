## ADDED Requirements

### Requirement: Public Communications Setup Hub Integration
Staff navigation SHALL integrate public announcements and public policies under System Setup rather than a separate top-level Communications sidebar item.

#### Scenario: Staff with communication capabilities navigates from Setup
- **GIVEN** an authenticated staff member holding `COMMUNICATIONS_ANNOUNCEMENTS_MANAGE` or `COMMUNICATIONS_POLICIES_MANAGE`
- **WHEN** the user navigates to `/setup`
- **THEN** the system displays the "Public Communications & Standing Policies" readiness category with direct links to `/communications` and `/communications/policies`
- **AND** the sidebar does not render a standalone "Communications" navigation section

### Requirement: Management Index Status Filter Button Sets
Announcement and Public Policy management index pages SHALL render segmented status filter button sets with active record counts.

#### Scenario: Filtering announcements by status pill
- **GIVEN** an authorized staff member on `/communications`
- **WHEN** the user selects the "Drafts" status button
- **THEN** the list updates to display only draft announcements
- **AND** the active status button indicates the selected state and count

### Requirement: Consolidated Table and Card Actions Menu
Announcement and Public Policy table and card views SHALL consolidate row actions into a single primary action plus a kebab dropdown menu.

#### Scenario: Accessing secondary actions via kebab menu
- **GIVEN** an announcement row or card in published or draft state
- **WHEN** the user opens the `[···]` action menu
- **THEN** the menu displays contextual secondary actions (`Edit`, `Publish`, `View live on portal`, `Withdraw`)
- **AND** the row or card does not display multiple competing inline buttons

### Requirement: Policy index and form expose unified privacy designation controls

The existing Public Policies index and shared Create/Edit form SHALL expose `PublicPolicy.kind` on create/unpublished edit without creating a second PrivacyPolicy editor. The explicit intake designation SHALL be a separate row action only for an already-published general `kind=privacy` policy, not a draft checkbox. Staff list/card views SHALL clearly distinguish saved draft kind from the current published kind/designation and identify the selected policy safely; a `Use for applicant intake` action SHALL show the current selection and require explicit confirmation. These pages project authoritative query/action state and MUST NOT claim a designation changed before the designation Action succeeds. The Setup card SHALL use existing source-scoped PublicPolicy manage capability, not general `registrar.setup.manage`; announcement and PublicPolicy diagnostic links SHALL each use their own manage authority. No new role, capability or approval stage is introduced.

#### Scenario: Publisher changes kind before first publication
- **GIVEN** a staff member with existing policy manage authority editing an unpublished policy in their source scope
- **WHEN** they select `policy` or `privacy`
- **THEN** the existing PublicPolicy workspace saves the classification, while no public/intake designation or reader changes

#### Scenario: Publisher explicitly designates a published general privacy policy
- **GIVEN** an authorized publisher on an already-published general privacy row and the current institution selection is shown
- **WHEN** they choose `Use for applicant intake` and confirm the displayed title/revision
- **THEN** the UI submits the separate designation action with the current-selection version and updates the list from its server result

#### Scenario: Policy kind and current designation stay distinct in the list
- **WHEN** the index or card renders a saved draft, published revision, or currently selected policy
- **THEN** it shows kind, revision and current-selection state from the authoritative DTO without exposing foreign/private draft content

### Requirement: Legacy PrivacyPolicy editor link is retired from Setup

The Setup hub SHALL route public/privacy policy management only to the existing Communications/PublicPolicy workspace. Its current `/setup/privacy` quick link SHALL be removed along with its legacy write route/controller under the route owner. Existing `privacy_policies` rows, old attempt links and historical consent evidence SHALL remain preserved; no numeric ID mapping or backfill is permitted.

#### Scenario: Staff opens privacy policy management
- **WHEN** an authorized Registrar user follows the Setup Public Policies quick link
- **THEN** the existing Communications/PublicPolicy workspace is the only policy authoring path and the legacy `/setup/privacy` writer is unavailable
#### Scenario: Policy-only staff reach their own workspace from Setup
- **GIVEN** a current office or owned-program publisher with `communications.policies.manage` but without `registrar.setup.manage` or announcement manage
- **WHEN** they follow the existing staff Setup navigation
- **THEN** Setup renders the Public Policies card and it opens the existing policy workspace scoped to their authorized source
- **AND** the diagnostic announcement link remains locked, unrelated setup/exam access is not granted, and a publish-only actor without Manage does not receive a misleading workspace link
