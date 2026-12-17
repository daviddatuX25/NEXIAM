# System use-case audit protocol

Date: 2026-10-05
Owner: `action-core-authority-realignment`, inventory and documentation only.

## Purpose and boundary

Build one source-traceable use-case register for the system manual, testing scenarios, and research activity diagrams. This work does not authorize application fixes, widen Xiam publication, replace approved institutional diagrams, certify stakeholder acceptance, or establish production readiness. This pass edits documentation only and executes no deliberate pipeline mutations or demo fixture commands. Read-side session, audit, seen-state, and derived-cache effects may occur during browser observations; an unchanged database is not claimed.

The existing `USE-CASE-LEDGER.md` calls itself a sampled inventory, not parity PASS. This audit expands the inventory against a captured runtime route denominator, source-declared background operations, relevant legacy dispositions, approved contracts, and existing tests. A finite inventory can establish coverage of those recorded surfaces, not prove all imaginable inputs or all system behavior.

The initial route capture contained 536 entries. A later runtime comparison observed one added benchmark draft recovery endpoint; reconciliation appends `R0537` without renumbering existing IDs, giving 537 recorded routes. `route-snapshot.json` retains the initial count and capture time plus the later reconciliation time. Domain documents referring to 536 describe the initial baseline, not an assertion that the mutable runtime still has exactly that count.

## Evidence hierarchy

Founder decisions and verified evidence, then master roadmap, GF contracts, owning domain OpenSpec, tests, and legacy reference/code as evidence only. The inventory owner is not the implementation owner. Read current source before repeating old ledger findings; resolved historical issues must not be presented as current bugs.

Each domain must inspect its assigned routes, complete handlers and final Action/Query guards, pertinent request/policy/model state definitions, jobs/commands, and relevant page states. Read complete relevant functions and their branches; use explicit ranges to retrieve all omitted bodies. Record exactly which files were inspected and which remaining dependencies were not. Language-server status: no configured servers were observed; targeted source searches may be used.

## Evidence labels

- `SOURCE_REVIEWED`: entry adapter, final owner, and relevant branches were inspected. Not runtime proof.
- `TEST_PRESENT`: exact existing test and scenario assertions were inspected. No current passing result implied.
- `HISTORICAL_PASS`: dated recorded result cited from a handoff; not rerun by this audit.
- `RUNTIME_OBSERVED`: actual scenario and result recorded by the parent with date, actor class, origin, and limits.
- `UNVERIFIED`: evidence unavailable or path not inspected/exercised.
- `BLOCKED`: missing prerequisite or explicit authority/contract conflict; name it and the owning handoff.

Keep source, tests, runtime, physical-device, live-provider, and stakeholder-validation evidence separate. Do not collapse them into a single PASS field.

## Domain deliverables

Write only the assigned `<domain>.md` and `<domain>.json` in this directory. The parent owns the index, protocol, route snapshot, consolidated register, appendix, and existing shared files.

Markdown sections:
1. Scope, owning contracts, and inspected sources with repository paths and line ranges.
2. Use-case cards with stable `UC-<DOMAIN>-NNN` IDs: goal, actor/capability/resource scope, triggers and prerequisites, normal steps, alternate/denied/error/empty/stale/cancel/retry branches, state before/after, cross-domain handoffs, final owner/transaction/audit/idempotency, evidence, and gaps. Group equivalent adapters only when their state contract is genuinely shared; retain per-operation differences.
3. Complete assigned route-to-use-case coverage table. Explicitly classify exclusions; do not silently drop endpoints.
4. Non-HTTP entrypoint inventory: jobs, commands, scheduled transitions, import/seed callers, and callbacks. Record discovered entries and scope limits.
5. Cross-domain handoff table and unresolved contracts/evidence.
6. At least one detailed Mermaid activity flow with actor swimlanes (`subgraph` per actor/system), guarded decision nodes, alternate/error end states, and explicit entry/exit. Add diagrams for materially distinct workflows rather than one untraceable giant graph. These are lane-based activity views, not a claim of formal UML conformance.
7. Manual disposition: ready to explain, explain with caveat, operator-only, research-only, or blocked.

JSON schema:
```json
{
  "domain": "<slug>",
  "prefix": "<DOMAIN>",
  "use_cases": [{"id":"UC-<DOMAIN>-001","title":"...","route_ids":["R0001"],"source_evidence":["repository/path:10-20"],"test_evidence":["repository/test.php:10-30"],"runtime_evidence":[],"gaps":["..."],"manual_disposition":"explain_with_caveat"}],
  "route_coverage": [{"route_id":"R0001","use_case_ids":["UC-<DOMAIN>-001"],"classification":"source_reviewed","reason":"..."}],
  "non_http_entrypoints": [{"id":"JOB-or-CMD-identifier","source":"repository/path:10-20","use_case_ids":["UC-<DOMAIN>-001"],"evidence":"source_reviewed","scope_limit":"..."}],
  "handoffs": [{"from":"UC-<DOMAIN>-001","to_domain":"<slug>","condition":"...","contract":"repository/path:10-20","gap":"..."}],
  "inspected_files":["repository/path"],
  "uninspected_dependencies":["repository/path or explicit boundary"],
  "limitations":["..."],
  "diagram_count":1
}
```

Route IDs are fixed by `route-snapshot.json`. Each assigned route must appear exactly once in `route_coverage`, with valid use-case IDs or an explicit exclusion/missing classification and reason. Count GET|HEAD as one Laravel route entry, not two independently audited use cases. An endpoint is not itself a complete use case.

## Safe execution

Do not run seeders, resets, commands that send messages, worker drains, provider requests, or mutations against the shared development database. Do not publish credentials, access keys, token values, personal data, answer keys, or clinical content in audit/manual/diagram artifacts. Mention credential locations without copying values.

Subagents skip builds, lint, tests, and formatters. Existing tests are source evidence only. The parent performs final artifact checks and safe read-only runtime observations once the documents are integrated. Do not claim historical full-suite failures have disappeared.

## Diagram and manuscript rules

Use real actor/system responsibility lanes and trace every modeled branch to use-case IDs and source evidence. Label source-derived and unexercised behavior. No invented notifications, automatic decisions, approval steps, reversal paths, or physical attestations. Unknown transitions belong in a gap table, not as apparently implemented nodes. Preserve the original institutional diagrams as historical approved artifacts. New activity views supplement them.

Manuscript prose uses the existing dissected appendix structure, English, and no em dashes. One appendix index references the audit sources; avoid reproducing divergent procedure text in multiple locations.
