## Why

Ordinary exams should schedule against room capacity and use one Booklet answer key without showing advanced seating previews or alternate-Set controls. Today a broken seating-policy endpoint, UI-only Set gating, and live-global-flag interpretation of published sessions make that simple path unreliable and can misrepresent immutable exam history.

## What Changes

- Default new institution availability settings to off and every new ordinary Exam Session to `simple_capacity`; advanced seating is a deliberate per-session `assigned_seating` choice. Preserve saved incumbent settings and historical material pins.
- **BREAKING**: make draft seating mode explicit, freeze it with capacity and required Set codes at publication, and migrate every HTTP, Action, seed/import, and confirmed-command caller. Remove current-global-toggle and arrangement-name inference from published views.
- Keep both institution settings: Allow assigned seating and Allow alternate Booklet Sets. Use typed, capability-authorized, optimistic, atomic settings commands. Repair the observed `RecordAuditEvent` dependency error on the seating-policy POST.
- Keep Set A as each Booklet's own default key. Preserve explicit per-version A–D opt-in, completeness/finalization rules, and confirmed removal of populated draft alternates. Enforce institution availability on backend authoring, not only visible tabs.
- Simple-capacity publication uses that selected Booklet's finalized Set A for every logical allocation. It never inherits a room layout, fabricates physical seating, or automatically cycles A–D. Assigned seating uses its explicit compatible arrangement and rejects missing required Sets instead of substituting another key.
- Hide arrangement selectors/previews and alternate-Set UI on the ordinary path. Monitoring renders physical seating only for assigned-seating snapshots and offers a separate simple distribution list only when that snapshot actually requires multiple Sets, with fresh session authorization and no answer keys.
- Disabled availability blocks new advanced publication/finalization without silently converting drafts or deleting saved work. Existing published seating and required distribution remain available under their frozen contract, including when current settings are off; label that historical distinction explicitly.
- Classify existing data conservatively; unresolved historical intent remains an explicit resolution state. Never infer history from the present flag, current room default, uniform geometry, or a name prefix alone.
- Reconcile applicant/Xiam guidance, ordinary props, reports and existing print/export consumers; preserve independent exam/consultation booking controls and cover their isolation.

## Capabilities

### New Capabilities

Only `print-quality` is currently promoted under `openspec/specs/`. The following new canonical specifications supersede the named predecessor change requirements for this cut without reopening their completed task lists:

- `exam-advanced-feature-availability`: default-off institution settings, draft transition gates, atomic policy writes, and published-history preservation.
- `exam-session-seating-mode`: simple/default vs explicit assigned seating, mode-specific publication, frozen capacity/material allocations, and conservative historical classification.
- `booklet-alternate-set-availability`: institutional opt-in layered over the existing per-Booklet Set policy, one-key defaults, preserved finalized versions, and server-enforced authoring gates.
- `exam-monitoring-distribution-projection`: ordinary Set-free monitoring/check-in, optional separately requested multi-Set list, and applicant/provider/report projection boundaries.

### Modified Capabilities

None in the promoted canonical catalog. Predecessor requirements in `exam-material-routing-and-seating-patterns`, `exam-session-publication-authority`, and `booklet-live-answer-sheet-preview` are reconciled explicitly in the design and traceability file.

## Impact

- Schema: institution defaults/policy version; draft session seating mode; immutable snapshot interpretation fields; guarded, attributable legacy classification. No reset or deletion of historical materials/allocations.
- Runtime: `system/` only, using `system/compose.yaml`; settings adapters, exam save/publication/capacity Actions and Queries, Booklet authoring gates, scoped monitoring distribution read, and their frontend pages.
- Cross-surface: applicant tours and Xiam safe projections, setup readiness, seeds/imports, existing report/print/export readers. No new AI tool or provider disclosure.
- Authority: this is the sole implementation owner for this work item. The concurrent test-instrument/scoring change owns instrument/norm/result redesign, not these seating/default controls; coordinate shared Booklet/schema files before implementation.
- Non-goals: booking redesign, non-spatial automatic A–D cycling, wrong/damaged Booklet replacement policy, post-submission Set reassignment, new spatial designer, new report families, new PDF/offline distribution subsystem, production or physical-device claims.
- Deliverable at planning time: reviewed proposal, design, executable scenarios, traced stories, dependency-ordered tasks, and a planning handoff. Application implementation and verification remain unchecked.
