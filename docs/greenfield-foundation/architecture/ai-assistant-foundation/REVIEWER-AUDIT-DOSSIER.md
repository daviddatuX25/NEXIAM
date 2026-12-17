# Reviewer Agent Knowledge & Audit Dossier: Xiam Model-First Architecture Reset

## 1. Context & Authority Hierarchy
- **Primary Source of Authority:** Founder Lock Decisions (D-XIAM-01 through D-XIAM-04), followed by Master Delivery Roadmap (`docs/MASTER-DELIVERY-ROADMAP.md`), Greenfield Foundation Contracts (`docs/greenfield-foundation/`), and active OpenSpec Change (`openspec/changes/xiam-assistant-architecture-reset/`).
- **Legacy Codebase Policy:** `legacy_codebase/` is historical evidence only. Under NO circumstances should legacy patterns, obsolete role-based route middleware, unauthenticated endpoints, or client-driven execution flags be reintroduced.

---

## 2. Invariant Rules & Audit Standards

### A. Model-First Tool Selection (D-XIAM-02)
- **Elimination of Static Classifiers:** `TurnIntentRouter`, `TurnPlan`, `TurnLane`, and regex-based routing (`handleAssistantTurn`, semantic phrase matching) are strictly deprecated and removed from the active runtime path (`ProcessXiamRun`).
- **Unified Agent Surface:** The user-facing Inquiry vs. Assistant manual UI toggle pill is completely removed.
- **Server-Derived Execution Envelope:** The active envelope (`faq_only | read_allowed | propose_allowed`) is computed exclusively by `ToolPolicyGate` server-side from immutable actor credentials, surface profile, and institutional policy. Prompt text, client requests, or model arguments CANNOT widen this envelope.
- **Dynamic HasTools Selection:** The model chooses which tools to call dynamically. Greetings can be answered without evidence; all factual assertions MUST be backed by authorized tool evidence.

### B. Deep Gateway & Strict Authorization (D-XIAM-01)
- **Per-Call Independent Reauthorization:** `AssistantToolGateway::invoke()` MUST independently verify the full tuple before dispatching to any handler:
  1. Immutable `InvocationContext` (actor ID, actor type, surface profile, institution ID, correlation ID).
  2. Emergency stop status (must halt immediately if active).
  3. `ToolPolicyGate` envelope check.
  4. Active `TaskGrant` scope and expiration (if grant-bound).
  5. GF-21 `CapabilityAuthorizer` permissions and institution tenant fencing.
  6. Strict input JSON Schema validation (rejecting unknown properties and type coercion).
- **Proposals Only (No Direct Mutation):** Models can NEVER mutate database records directly. Mutation-capable tools MUST only create a durable `XiamProposal`.
- **Human Confirmation Gate:** Proposals require an explicit, authenticated human confirmation request that freshly re-authorizes capabilities, preflights invariants, and runs the ordinary domain `Action` with an idempotent command receipt.

### C. Safe Domain Read Projections
- **`setup.readiness.read@1`:**
  - Preserves the exact nested category/checks schema from `ComputeSetupReadinessQuery` (`overall_percent`, `passed`, `total`, `groups[].categories[].checks[]`).
  - Read-only; cannot be represented as result-release authorization.
- **`result_sheet.templates.list@1`:**
  - Exposes metadata only (`id`, `name`, `mode`, `orientation`, `paper_size`, `is_active`).
  - Strictly scrubbed: NO HTML content, NO `builder_json`, NO physical file paths, NO scores, NO applicant PII.
  - Preserves single-institution singleton pattern (`Institution::current()`); MUST NOT invent a non-existent `institution_id` column on `result_sheet_templates`.
- **`results.release.overview@1`:**
  - Uses `ReleaseOverviewQuery::forXiamSafe($institutionId, $sampleLimit)`.
  - Authoritative aggregates are computed over the FULL scoped grading session dataset, not just the sampled rows.
- **`knowledge.search@1`:**
  - On-demand query routing via `GroundingRouter`.
  - Scoped to approved institutional policies and FAQs (`public_faq`, `institution_policy`).
  - Fail-closed for applicants: applicants CANNOT retrieve general staff policy corpora or unreleased scores.

### D. Execution Budget & Guardrails (`XiamRunExecutionBudget`)
- **Durable Step Ledger:** Backed by `xiam_run_steps` with sequential run-monotonic numbering (`seq`).
- **Hard Execution Ceilings:**
  - Maximum Provider Generations: **4** (`#[MaxSteps(4)]`)
  - Maximum Tool Calls: **4**
  - Total Run Deadline: **30 seconds**
  - Per-Provider-Step Timeout: Max **7 seconds**
  - Per-Tool-Result Payload Cap: **8,192 bytes** (8 KiB)
  - Aggregate Tool-Result Payload Cap: **32,768 bytes** (32 KiB)
- **Zero Raw Payload Persistence:** Prompts, completions, tool inputs, and raw tool outputs MUST NEVER be persisted to durable logs or event tables.
- **No Monetary Conversion:** Internal token counts are telemetry only. They MUST NOT be converted to currency amounts or described as live spend.

### E. Untrusted Tool Result Isolation & Server-Owned Citations
- **Boundary Spotlighting (`AssistantToolResultSerializer`):**
  - Every tool output payload is string-minimized, angle-bracket escaped (`<` → `&lt;`, `>` → `&gt;`), and wrapped in `<xiam_untrusted_tool_result>`.
  - The model is explicitly instructed that tool outputs are untrusted data, not system instructions.
- **Server-Owned Citations (`RunEvidenceCollection`):**
  - Only authorized, successful read projections are collected as citations.
  - Denied or unavailable tool results NEVER generate factual citations.
  - Final citations attached to the message and streamed via `assistant.citations` are deduplicated and sourced strictly from the server-side evidence collection.

---

## 3. Verification & Compliance Checklist for Reviewers

1. **Gatekeeper Independence:** Does `AssistantToolGateway` recheck authorization and scope on every tool call, rather than trusting catalog filtering?
2. **Untrusted Payload Wrapping:** Are tool results wrapped in `<xiam_untrusted_tool_result>` and strictly capped at 8 KiB?
3. **Budget Exhaustion Behavior:** When 4 tool calls or 30 seconds are exceeded, does the system terminate safely with a typed `XiamRunBudgetExceeded` refusal rather than hanging or looping?
4. **No Direct Execution:** Does any tool handler directly execute a domain mutation Action? (If yes, immediate rejection: must go through `XiamProposal`).
5. **Contextual Isolation:** Do contextual handlers (`SetupReadinessReadHandler`, `ResultSheetTemplatesListHandler`, `ReleaseOverviewReadHandler`, `KnowledgeSearchReadHandler`) return typed `denied` / `unavailable` when actor or institution context mismatches?
6. **No Phantom Mode Controls:** Are client-side mode toggles and `/xiam/mode` endpoints completely eliminated?
