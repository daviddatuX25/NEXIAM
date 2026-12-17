## Why

The sampled cross-module audit found domain predicates and writes split among controllers, presenters, Xiam handlers and ordinary Actions. Making more AI tools available before the underlying human/job use cases are authoritative would propagate those gaps across channels. Domain remediation needs its own OpenSpec owner and ordered gates, rather than being hidden in the Xiam assistant change.

## What Changes

- Establish a route/job-to-use-case authority ledger and an acceptance gate for each existing domain operation: legacy disposition → FR/BR → story → page/state → GF-21 scope → Action/Query → transaction/audit/retry → focused proof.
- Repair architectural guardrails deliberately: production state transitions belong to the ordinary domain Action; read paths use Queries; controllers, jobs and approved future adapters pass explicit actor or system provenance and target identity. Do not ban legitimate framework access or create a universal dispatcher.
- Sequence **separate scoped domain implementation changes** for admission intake, examination publication, Setup/room and policy lifecycle, release/consultation, ingestion/printing and knowledge governance. The ledger and dependency order here do **not** authorize a wholesale rewrite or supersede those domains' existing OpenSpec contracts.
- Keep Xiam-only proposal execution containment, Tool Catalog publication, provider projection/privacy and assistant UI in `xiam-assistant-architecture-reset`. The exam publication pilot cannot resume until its domain predicate and Xiam execution boundary both pass their respective gates.
- Record shipped domain cuts independently; never mark the whole architecture recovered from one passing pilot. No implementation is claimed by creating these planning artifacts.

## Capabilities

### New Capabilities

- `domain-use-case-authority`: Traceable ownership and channel-independent acceptance gates for ordinary domain Actions and Queries, with explicit evidence before optional Xiam exposure.

### Modified Capabilities

None. Domain-specific behavior changes require their own scoped OpenSpec deltas after legacy/requirements/page-state reconciliation.
