# Audit Log Explorer Modernization & Action Shapes Proposal

## Problem Statement
The current Audit Log Explorer at `/staff/logs` (`AuditLogController.php`, `AuditLogProjection.php`, `Staff/Logs/Index.svelte`) suffers from several user experience and functional deficiencies:
1. **Raw Actor Identifiers**: The table shows raw numeric IDs (e.g., Actor: `5`) instead of resolving who the person is (name, email, office, avatar, role), leaving staff unable to identify who performed security actions without manual database lookup.
2. **Raw JSON Inspector**: The detail modal dumps the entire raw event payload into a `<pre>{JSON.stringify(...)}</pre>` block without structured presentation, human-readable labels, before-and-after diffs, or domain-specific context.
3. **No Multi-Field Search or Active Chips**: Free text search is limited to exact text on `actor` string or `event_type`, missing actor names, emails, reference codes, and payload attributes. There are no active filter chips or quick domain presets.
4. **No Per-Column Sorting**: Table headers are static text. Sorting requires selecting from a form dropdown and toggling a direction button, rather than clicking column headers directly.
5. **No Bulk or Individual Row Selection**: Rows cannot be selected individually or in bulk. There is no `BulkActionBar` for exporting selected events or copying IDs.
6. **Inconsistent UI Kit Pattern**: Unlike other management list views across NEXIAM (which use `SwitchableListView`, `FilterToolbar`, `ActiveFilterChips`, `BulkActionBar`, and `BentoCard`), the audit log page uses a customized table layout that lacks card-view parity on mobile.

## Proposed Solution
1. **Batch Actor Resolution (`AuditLogProjection`)**:
   - Collect all distinct actor IDs for the paginated result set and batch-query `User` models with `StaffProfile` eager loaded in a single database round-trip (no N+1 queries).
   - Project structured actor information: kind (`staff`, `applicant`, `system`, `unresolved`), display name, email, office, avatar preset, role label, and stable user ID.
2. **Domain Action Catalog & Diff Shape (`AuditLogEventCatalog`)**:
   - Establish a server-owned catalog defining domains (`admissions`, `assessment`, `consultation`, `setup`, `security`, `system`), human display titles, summary formatters, Lucide icons, and diff extractors.
   - For update events with `before`/`after` or `fields` (e.g. `admission.attempt_corrected`, `admission.applicant_amended_pending`), generate a structured before-and-after diff.
3. **Responsive Management UI Kit Integration (`Staff/Logs/Index.svelte`)**:
   - Embed `FilterToolbar` with instant/debounced search, Category selector, Event type selector, and Date inputs.
   - Add `ActiveFilterChips` for rapid inspection and filter clearing.
   - Provide clickable per-column table headers with active sort direction arrows (`created_at`, `actor`, `event_type`, `summary`).
   - Integrate `SwitchableListView` supporting both high-density Table and tactile Card views with 0px horizontal overflow at 390px mobile.
   - Implement row checkboxes with indeterminate page selection and `BulkActionBar` ("Export Selected CSV", "Copy Selected Event IDs", "Clear Selection").
4. **Rich Inspection Modal**:
   - Tabbed inspector: **Overview** (prominent Actor card, event badge, timestamp, summary, impacted resources), **Changes / Diff** (visual Before vs After comparisons), **Metadata** (key-value cards), **Integrity** (SHA-256 event_hash and prev_hash chain links with copy), and **Raw JSON** (syntax formatted, copy button).
5. **Enhanced Export Capability**:
   - Extend `AuditLogController::export()` to support both whole filtered queries and explicitly selected event IDs with CSV formula-injection neutralization.
