# Audit Log Explorer Modernization Design

## 1. Domain Architecture & Actor Resolution

### 1.1 Actor Resolution Strategy
In NEXIAM's `audit_events` table, `actor` is stored as a string (`'system'`, or string representation of a User ID such as `'5'` or UUID).
To prevent N+1 queries when rendering up to 100 log entries:
1. `AuditLogProjection` fetches the paginated `AuditEvent` records.
2. Extracts all unique numeric actor tokens:
   ```php
   $actorUserIds = collect($logs)
       ->pluck('actor')
       ->filter(fn ($actor) => is_numeric($actor))
       ->map(fn ($actor) => (int) $actor)
       ->unique()
       ->values()
       ->all();
   ```
3. Performs a single batch query:
   ```php
   $users = User::query()
       ->whereIn('id', $actorUserIds)
       ->with('staffProfile')
       ->get(['id', 'name', 'email']);
   ```
4. Maps each `actor` string to a rich actor object:
   - `kind`: `'system'` (for `'system'` or automated tasks), `'staff'` (if associated with a staff profile or staff email), `'applicant'`, or `'unresolved'`.
   - `name`: User's full name, or "System Worker", or "User #X".
   - `email`: User's email or `null`.
   - `office`: StaffProfile office (e.g., `'guidance'`, `'registrar'`, `'admin'`) or `null`.
   - `avatar`: StaffProfile avatar object (`type`, `preset`, `path`) or fallback initials.
   - `id`: Original string token.

### 1.2 Event Catalog & Action Shapes
`AuditLogEventCatalog` acts as the server-side source of truth for presentation metadata:
- **Domains**:
  - `admissions`: Applications, Corrections, Clearance, Identity Sync, Requirements.
  - `assessment`: Examination sessions, Attendance, Proctoring, Scoring, OMR captures.
  - `consultation`: Inquiries, Counseling queues, Program Head endorsements, Case notes.
  - `setup`: Academic cycles, Venues, Programs, Quotas, Notice templates.
  - `security`: Staff logins, Applicant access challenges, Vouchers, Presence sessions.
  - `system`: CSV exports, Batch maintenance, Background triggers.
- **Diff Extraction**:
  - Detects `before_identity` and `after_identity` objects.
  - Detects `old_values` / `new_values` or `before` / `after` dictionaries.
  - Detects `fields` array when before/after snapshots are not recorded, presenting explicit field names that were updated.
  - Projects structured diff items: `{ field: string, label: string, old_value: mixed, new_value: mixed, kind: 'changed' | 'added' | 'removed' }`.
- **Summary Generation**:
  - Automatically synthesizes a clean, readable one-line summary from payload fields (`reference_code`, `attempt_id`, `inquiry_id`, `office`, `reason`, `status`).

## 2. Querying, Search, and Filtering

### 2.1 Multi-Field Search
Search input parses query terms and applies them across:
1. `event_type` column matching.
2. `actor` column matching.
3. Subquery on `users` table: matching `name` or `email` resolves User IDs, which match the `actor` column.
4. JSON payload scalar fields: `reference_code`, `attempt_id`, `reason`, `inquiry_id`, `receipt_number`.

### 2.2 Category & Event Filtering
- `category`: Filters events belonging to a designated domain (`admissions`, `assessment`, `consultation`, `setup`, `security`, `system`).
- `event`: Direct filter for specific `event_type`.
- Date range: `date_from` (start of day) and `date_to` (end of day).

### 2.3 Per-Column Modular Sorting
Extends `ModularSortScope` to support:
- `created_at` (default, desc)
- `actor` (asc / desc)
- `event_type` (asc / desc)
- `tieBreakColumn`: `id`

## 3. Frontend Architecture (`Staff/Logs/Index.svelte`)

### 3.1 Layout & UI Kit Consistency
- **Header**: Preserves existing page title and Presence status badges.
- **Tabs**: Preserves tab switching between `Audit Event Trail` and `Live Staff Presence & Devices`.
- **Filter Section**:
  - Integrates `FilterToolbar` with search input and desktop filter controls.
  - Integrates `ActiveFilterChips` for rapid filter viewing and clearing.
- **Bulk Selection**:
  - Integrates `BulkActionBar` appearing when 1+ rows are selected.
  - Actions: "Export Selected (CSV)", "Copy Selected IDs", "Clear".
- **Switchable View**:
  - Integrates `SwitchableListView` (`bind:viewMode`).
  - `{#snippet table()}`: Rich table with checkboxes, clickable sortable headers (`ArrowUp`/`ArrowDown`), actor badge with avatar and office, color-coded domain badges, formatted human summary, and "Inspect" button.
  - `{#snippet cards()}`: Tactile card grid for mobile and alternative desktop viewing.

### 3.2 Rich Event Inspection Modal
Replaces raw JSON dump with a structured dialog:
- **Header**: Domain icon, event type badge, human readable title, timestamp, and close button.
- **Actor Card**: Full width card with actor avatar, full name, email, office, kind badge, and user ID.
- **Tabs / Sections**:
  - **Overview**: Event summary, resource IDs, execution context.
  - **Changes & Diff**: Side-by-side or stacked diff table highlighting old vs new values.
  - **Metadata**: Key-value grid for all scalar payload attributes.
  - **Chain Integrity**: Displays `event_hash` and `prev_hash` with one-click copy buttons and SHA-256 chain verification explanation.
  - **Raw JSON**: Cleanly formatted JSON with syntax styling and "Copy JSON" button.

## 4. Export & Authorization Security

- `GET /staff/logs/export`:
  - Checked via `CapabilityAuthorizer::decideFresh($user, CapabilityCatalog::AUDIT_EXPORT)`.
  - Supports `ids` query parameter: comma-separated list of selected `AuditEvent` IDs. If provided, filters strictly to those IDs while maintaining institutional scope.
  - Formula injection mitigation: prefixing cells starting with `=`, `+`, `-`, `@`, `\t`, `\r` with a single quote `'`.
  - Audited with `audit.logs_exported` event.
