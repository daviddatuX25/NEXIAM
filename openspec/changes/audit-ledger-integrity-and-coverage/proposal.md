## Why

The audit system records many domain events but does not yet provide reliable serialized history, immutable application storage, complete attributable coverage, or consistently scoped/private investigation. The 2026-10-18 source audit and isolated runtime checks reproduced chain branching, timestamp exclusion, mutable records, redaction/search inconsistencies, and missing access/security evidence; these defects undermine FR-035 and GF-08 even when individual event hashes match.

## What Changes

- Preserve the native explicit-event design and existing `/staff/logs` list/filter/table/cards/inspector/export journey. Do not introduce an activity-log package, alternate authorization engine, event-sourced business aggregates, or a new audit portal.
- Establish a versioned, scoped, attributable canonical event envelope; serialize append through a locked chain head, hash authenticated canonical bytes including timestamps, and enforce append-only privileges for ordinary runtime identities.
- Preserve historical IDs, payloads and hashes without rehashing or claiming their branched links were valid. Establish a measured, independently checkpointed cutover with historical verification limits.
- Enforce one safe event projection and searchable-field policy across table, inspector, differences, summaries, event discovery, CSV and applicant history. Unknown institution scope fails closed; explicitly approved global events are distinct from missing scope.
- Make critical mutations and their required audit evidence atomic; record protected reads, denied protected actions and lockout transitions without logging submitted credentials. Reconcile actor provenance, event families, applicant targets and Xiam's separate run stream.
- Freeze export membership, audit request/completion/failure truthfully, use stable bounded iteration, correct page-local selection and show actual verification status rather than stored-hash assurances.
- Add verification/checkpoint health, backup/restore proof, retention-hold-aware audit archival and bounded read/export/presence work. Real destructive retention remains institutionally gated.
- **BREAKING:** migrate all affected recorder callers to the explicit event contract and remove obsolete signatures/adapters at cutover; null-scope legacy events and formerly searchable private fields cease being generally discoverable. Preserve route names and useful UI interactions.

## Capabilities

### New Capabilities

- `audit-ledger`: canonical events, serialized atomic appends, append-only enforcement and non-destructive historical cutover.
- `audit-access-evidence`: complete mandatory producer coverage, mutation/read failure semantics, security outcomes and attributable applicant history.
- `audit-safe-explorer`: scoped safe search/view/inspection, accurate actor/category projection, stable selection and receipt-bound export.
- `audit-lifecycle-operations`: verification, key/checkpoint lifecycle, bounded query operations, backup/restore and hold-aware retention governance.

### Modified Capabilities

None in the current `openspec/specs/` baseline. The completed `audit-log-explorer-modernization` change contains an unarchived explorer spec; this proposal is its named audit-remediation successor, not permission to reopen or rewrite its historical completion evidence. Reconcile overlapping capability artifacts before eventual archive/sync.

## Impact

- Execution status: **RECONCILING / IMPLEMENTATION REQUESTED (2026-10-19)**. Founder requested review against newer commits/OpenSpecs and then implementation without colliding with independent feature-mapping and OMR work. Dependency-ready reader containment is authorized after its focused trace; shared migrations, resets, seed changes, recorder API cutover and external-custody activation are not authorized by this request. CLI completeness alone remains no proof of delivery.
- One owner for audit remediation: this change. Domain owners retain business behavior and active feature work; integration must reconcile their audit-only caller changes before editing shared Actions, controllers or routes.
- Authority: FR-035; NFR-015/016; REQ-AUD-001/002/003; REQ-UX-012; GF-08 §§4/5/8/9; GF-19 audit/head/checkpoint catalog; GF-20 atomicity; GF-21 authorization; GF-22 existing surfaces; GF-23 recovery; D-052 / EV-012 / SEC-G5. Existing GF-08 research options remain proposals, not new grants.
- Legacy disposition: preserve list/filter/detail/export vocabulary from legacy `Admin/AuditLogController`, `Admin/Logs/Index.svelte` and `AuditService`; rewrite role middleware, arbitrary snapshots, best-effort persistence and unverifiable integrity claims. Existing greenfield explorer shape remains the UI baseline.
- Runtime implementation stays in `system/` using `system/compose.yaml`. Expected areas: Foundation recorder/model/migrations, Staff projections/catalog/controller/page, Applicant history, domain producer transactions, Xiam evidence adapters, Reports, auth/voucher paths, presence query, operations commands and role provisioning. No dependency changes planned.
- No legal compliance certification, historical tamper-proof claim, staff productivity scoring, new Super Admin/break-glass product, offline engine implementation, shared reset/reseed, or retention deletion is authorized by this proposal.

## Current-authority reconciliation (2026-10-19)

- `08213721` and the clearance endpoint OpenSpec supersede new enrollment-stamp/sheet workflows: use confirmed clearance and reasoned reopening for active replay proof; retain older events as historical evidence only.
- `d546fcc9` and the academic-referral change own PH release/relationship gates, case roots and protected PDF access. Audit readers preserve their privacy and non-deduplicated access evidence; no messaging/domain rewrite here.
- Staff account-switch middleware remains authority for validated principal/generation. A rejected stale tab cannot execute or attribute a domain event to the replacement user.
- The institution-only seed baseline forbids applicant/pipeline seeding. Acceptance fixtures belong only to isolated environments; shared/default seed paths remain unchanged.
- Shared `nexiam` is incident state after the documented test-isolation failure. No tests/migrations/reseed/restore target it. Direct Pest uses SQLite `:memory:` with absent config cache and an invalid PostgreSQL fallback; PostgreSQL-only proof requires a separate disposable runtime/database.
- Collision exclusions: feature-map/GLOSSARY documentation, OMR/Assessment and Examination producers, shared routes, seeds, published assets and other owners' releases/auth work. Preserve the existing uncommitted Registrar `setup.application_suggestions_saved` visibility change in `AuditLogProjection`.
