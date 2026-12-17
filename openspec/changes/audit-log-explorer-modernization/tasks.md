# Audit Log Explorer Modernization Tasks

## 1. Backend Architecture & Projection
- [x] 1.1 Implement `App\Staff\Support\AuditLogEventCatalog` with domain taxonomy, event definitions, Lucide icon keys, human summaries, and before/after diff extraction.
- [x] 1.2 Update `App\Staff\Queries\AuditLogProjection` with batch actor resolution into `User` and `StaffProfile` (single query for the page, no N+1).
- [x] 1.3 Add category/domain filtering and multi-field search (actor name, email, actor ID, event type, reference_code, attempt_id) to `AuditLogProjection`.
- [x] 1.4 Support per-column sorting on `created_at`, `actor`, and `event_type` with tie-break stability in `AuditLogProjection`.

## 2. Controller & Export Upgrades
- [x] 2.1 Update `App\Http\Controllers\Staff\AuditLogController` to accept selected `ids` parameter for selective CSV exports.
- [x] 2.2 Preserve PII-neutralization and formula injection sanitization in CSV streaming export.
- [x] 2.3 Verify `CapabilityCatalog::AUDIT_EXPORT` authorization semantics for `institutional_admin` vs office leads.

## 3. Frontend UI Kit & Experience
- [x] 3.1 Refactor `system/resources/js/Pages/Staff/Logs/Index.svelte` to integrate `FilterToolbar` and `ActiveFilterChips`.
- [x] 3.2 Add clickable sortable column headers with visual sort indicators (`ArrowUp`, `ArrowDown`, `ArrowUpDown`) to the table view.
- [x] 3.3 Add row selection checkboxes, header select-all/indeterminate checkbox, and `BulkActionBar` (Export Selected, Copy IDs, Clear).
- [x] 3.4 Integrate `SwitchableListView` supporting both high-density Table and tactile Card views with 0px horizontal overflow on 390px mobile.
- [x] 3.5 Replace raw JSON modal with Rich Event Inspection Modal (Actor Profile Card, Domain Icon, Event Summary, Diff/Changes tab, Key-Value Metadata, Hash Chain Integrity, and Copyable Raw JSON).

## 4. Testing & Verification
- [x] 4.1 Update `tests/Feature/Staff/AuditLogExplorerTest.php` to verify actor resolution, multi-field search, category filtering, per-column sorting, and selected IDs export.
- [x] 4.2 Run Pint code formatting on dirty PHP files.
- [x] 4.3 Run Vite production build (`npm run build`).
- [x] 4.4 Validate OpenSpec change with `openspec validate audit-log-explorer-modernization --strict`.
- [x] 4.5 Prepare `HANDOFF.md` with credentials and recreation steps.
