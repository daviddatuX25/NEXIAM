# Architectural Decision Record (ADR): Elimination of Ad-Hoc AI Adapters in Favor of Domain CQRS Safe Projections

**Status:** APPROVED (Founder Lock / Architectural Standard)  
**Date:** 2026-10-01  
**Context:** Reviewer investigation into ad-hoc adapter proliferation for AI tool execution (e.g., dedicated one-off handler classes for result sheet templates, release overview, setup readiness).

---

## 1. Problem: The Anti-Pattern of Prompt-Specific Adapters
Creating dedicated capability wrapper classes (`Application/Capabilities/Handlers/*Handler.php`) for each user question or tool prompt introduces severe architectural rot:
- **Duplication & Drift:** Separate handler classes duplicate authorization, tenant fencing, and data-shaping logic already present in authoritative domain CQRS queries (`Queries/*Query.php`).
- **Phony Phrasing Bias:** Tailoring tools to specific natural language questions ("ResultSheetTemplatesListHandler") creates narrow, brittle adapters instead of exposing institutional domain resources.
- **Maintenance Overhead:** Adding new AI capabilities requires writing boilerplate handlers, registration entries, projector schemas, and bridge tests for every query.

---

## 2. Decided Architecture: Reusable CQRS Query Projections

### Principle 1: Domain Queries Declare `forXiamSafe()` Directly
Authoritative CQRS Query classes own both human presentation projections (`forInertia()`) and AI-safe projections (`forXiamSafe()`) on the exact same domain data models.
- **No Intermediate Handlers:** The domain Query itself is the projection authority.
- **Tenant & Permission Fencing:** The query strictly fences by `institution_id` and strips sensitive fields (HTML bodies, builder schemas, raw tokens, unreleased student scores) in `forXiamSafe()`.
- **Authoritative SQL Aggregates:** Total counts, active counts, and status summaries are computed over the full un-limited SQL dataset, with a bounded sample array.

### Principle 2: Schema-Driven Universal Tool Discovery
Instead of registering dozens of custom PHP handler classes, the Assistant Tool Catalog treats domain Queries as the standard read unit:
- The catalog specifies the CQRS Query class and its authorized GF-21 capability.
- `AssistantToolGateway` executes queries via a standardized invocation contract (`ContextualReadToolHandler` or direct Query resolution), enforcing:
  1. Immutable `InvocationContext` (actor ID, actor type, tenant institution ID).
  2. GF-21 `CapabilityAuthorizer` permission checks.
  3. Emergency stop and execution budget limits.

### Principle 3: Model-First Domain Resource Access
The model interacts with structured institutional entities (Templates, Exam Sessions, Readiness Categories, Knowledge Policies) via general-purpose domain queries. It is the model's responsibility via `HasTools` to combine, reason over, and synthesize answers from these authoritative domain projections, rather than relying on hand-crafted prompt handlers.

---

## 3. Reviewer Audit Verification & Enforcement
Reviewers must audit all future and current tool additions against this standard:
1. **Flag Ad-Hoc Wrappers:** Reject any new PR or cut that introduces single-purpose handlers in `Capabilities/Handlers/` when an authoritative CQRS query already exists.
2. **Verify Shared Query Parity:** Ensure human views (`forHumanIndex()`, `forInertia()`) and AI views (`forXiamSafe()`) query the exact same database tables and models without divergent business logic.
3. **Verify Zero Leakage:** Ensure `forXiamSafe()` projections never emit private template source, builder JSON, applicant PII, or raw passwords.
