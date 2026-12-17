---
name: NEXIAM Harness Hooks and Inquiry/Assistant Modes Research
type: architecture-research
status: research-recommendation
updated: 2026-09-30
scope: Agent harness lifecycle hooks, graded autonomy, human interrupts, and NEXIAM Xiam seams
---

# Harness Hooks and Inquiry/Assistant Modes Research

## Executive summary

An agent harness is the application-owned runtime around a model: it assembles trusted context, chooses available tools, mediates each proposed call, handles results, pauses for human decisions, and validates what can be released. Production frameworks expose lifecycle callbacks at input, tool invocation, tool result, subagent, and turn completion boundaries. Those callbacks are useful seams, but they are not themselves an authorization system: hook decisions must be backed by the application's trusted identity, policy, persistence, and domain execution boundaries.

The useful alternative to a rigid Inquiry/Assistant UI switch is **graded autonomy**: let the user converse naturally, keep read/grounding available under the effective policy, and put deterministic gates immediately around propose/mutation-capable tools. If policy does not currently permit proposing, the harness can return a typed mode-request interrupt rather than a generic failure. In NEXIAM's founder-locked D-XIAM-02 design, the preferred unified-agent form is to expose the eligible propose tool and let a **preflighted, exact-action `XiamProposalCard`** be the human decision point; `ToolPolicyGate` still hard-enforces the allowed envelope. A proposal's `[Confirm & Execute]` action is a separate, exact-action approval and must not be conflated with switching a conversation into a broader mode.

For NEXIAM, implement hooks as a small, server-owned pipeline around the existing `XiamAgent` / `ToolPolicyGate` / `AssistantToolBridge` / `AssistantToolGateway` / `ProcessXiamRun` seams. Hooks may narrow, sanitize, project, interrupt, or add safe evidence; they must not create GF-21 capability, resource scope, domain authority, or execution consent. Current contracts describe both an older explicit mode-consent boundary (ARCHITECTURE-SPINE AD-4) and the later D-XIAM-02 decision removing the user-facing mode toggle. Treat D-XIAM-02 as the newer founder decision for the unified Xiam design, while keeping the hard envelope and durable proposal confirmation guarantees from the spine.

## 1. What hooks are in an agent harness?

Hooks are application-registered callbacks or handlers bound to lifecycle events. The framework invokes them at defined points and passes event context; depending on the event, a handler can allow/deny/defer a tool, transform tool input/output, inject context, or observe/record an outcome. Anthropic's Claude Code reference calls out per-turn `UserPromptSubmit`, per-tool `PreToolUse`/`PostToolUse`, permission and failure events, subagent start/stop, and turn-ending `Stop` / `StopFailure`. Its SDK documentation describes hooks as callbacks capable of blocking, modifying, auditing, requiring approval, or injecting context. [Anthropic: Hooks reference](https://code.claude.com/docs/en/hooks) · [Anthropic: Agent SDK hooks](https://code.claude.com/docs/en/agent-sdk/hooks)

A practical lifecycle map for NEXIAM is:

| NEXIAM conceptual hook | Lifecycle point | Appropriate responsibilities | Must not do |
|---|---|---|---|
| `PreTurnHook` | Before durable turn processing / before provider invocation (`UserPromptSubmit`-like) | Resolve authenticated actor and server context; normalize/minimize prompt; refuse credentials; resolve the effective surface, policy envelope, page pack and task grant; inject minimized, authorized context and instructions; select an eligible route/model profile; start run/privacy/budget decisions. | Accept client-provided identity, role, mode, page pack, scope, consent, or trust claims as authoritative; let a sanitizer decide authorization. |
| `PreToolUseHook` | Before each tool executes | Re-resolve trusted invocation context and current emergency/policy state; validate tool identity and strict input; enforce tool kind, page-pack/task-grant relevance, institution/resource scope, capability, purpose, privacy destination, and domain preflight; deny, narrow/transform validated input, or create a typed interrupt. | Call the domain mutation Action; treat model choice or page-pack membership as permission; turn an approval into a reusable blanket grant. |
| `PermissionRequest` / `ModeRequestInterrupt` | When policy requires a human decision before continuation | Persist a typed pending request with opaque ID, target, purpose, requested elevation/decision, context epoch, expiry, and replay-safe state; render a user-authorized approval UI; resume only after authenticating and authorizing the decision. | Trust a browser-submitted serialized run, tool arguments, approval identity, or decision as sufficient authority. |
| `PostToolUseHook` | After tool invocation, before its result re-enters the model or is released | Validate and project output; scrub or reject sensitive fields; register authorized `EvidenceBundle` references; append safe tool metadata/evidence; advance a server-owned skill/task cursor only after the relevant successful transition; classify typed failure. | Assume an after-hook can undo a side effect. It cannot; mutations must already be proposals/ordinary Actions with transactional controls. |
| `PostTurnHook` | Before final response/events become durable or visible (`Stop` / `SubagentStop`-like) | Validate final response and citations; check factual claims against eligible evidence; apply output firewall and safe link/render policy; append validated semantic events and terminal status; record zero-body telemetry; settle/release usage reservations and close run resources. | Release raw provider deltas, tool payloads, hidden reasoning, or an unvalidated final answer to durable history/browser. |

**Important lifecycle distinctions.** Anthropic documents `PreToolUse` before execution and states it can block or modify input; `PermissionRequest` is a distinct event when its permission system needs a decision. `PostToolUse` runs after success, and can change what the model sees but cannot reverse the already completed operation; a separate `PostToolUseFailure` handles failures. `Stop` and `SubagentStop` mark completion boundaries, not transactional rollback points. The exact event inventory varies by runtime: Anthropic's Agent SDK supports callbacks for tool, prompt, stop, permission, subagent, and other events, whereas OpenAI's Agents SDK exposes run/agent lifecycle callbacks such as `on_tool_start`, `on_tool_end`, `on_agent_start`, and `on_agent_end`. Do not assume a portable framework-standard event vocabulary. [Anthropic: hooks lifecycle and events](https://code.claude.com/docs/en/hooks) · [Anthropic: SDK available hooks and outputs](https://code.claude.com/docs/en/agent-sdk/hooks) · [OpenAI Agents SDK: lifecycle](https://openai.github.io/openai-agents-python/ref/lifecycle/)

A tool-call gate should be deterministic and default-deny. Claude's `PreToolUse` allows/denies/asks/defers and can return updated input; its permission request callback is a separate permission decision. OpenAI's human-in-the-loop flow pauses the run, surfaces pending approval interruptions, stores resumable run state, and resumes after approval/rejection. LangGraph's `interrupt()` similarly checkpoints a graph and waits for external input, then resumes with a supplied value. These are useful **control-flow patterns**, not authorization authority. NEXIAM should persist its own authoritative interrupt/proposal state and treat SDK/framework snapshots and decision payloads as untrusted transport. [Anthropic: Hooks reference](https://code.claude.com/docs/en/hooks) · [OpenAI Agents SDK: Human-in-the-loop](https://openai.github.io/openai-agents-python/human_in_the_loop/) · [LangGraph: Interrupts](https://docs.langchain.com/oss/python/langgraph/interrupts)

## 2. Hooks versus rigid manual Inquiry/Assistant mode silos

### Manual mode silos

A strict two-mode interface can make permission legible, but if every user request requires an up-front switch it separates ordinary conversation from authorization mechanics. A question that arrives while the UI is in Inquiry can encounter a dumb refusal even when a read is safe; conversely, entering a broad Assistant mode before the user has expressed a concrete action can unnecessarily expand the opportunity for tool use. A persistent toggle can also become stale when route, surface, identity, capability, task context, or policy changes.

This is a design contrast, not a claim that every framework uses bad toggles. Codex demonstrates that named profiles and approval policies can be useful user controls. Its documentation deliberately separates the sandbox's technical capabilities from approval policy: changing the reviewer does not expand the sandbox. That separation supports NEXIAM's rule that an approval affordance cannot widen server-side capability/scope. [OpenAI Codex: Permissions](https://developers.openai.com/codex/permission-modes) · [OpenAI Codex: Agent approvals & security](https://developers.openai.com/codex/agent-approvals-security)

### Hook-driven graded autonomy

Instead of making the UI mode toggle the only gate, the harness resolves the action's risk and current authority at the point of use:

1. **Read / grounding tools** (`CapabilityKind::Read`) remain available whenever the actor, purpose, source, policy envelope, and scope authorize them. Inquiry and Assistant can share the same authorized read path and Grounding Router.
2. **Proposal tools** (`CapabilityKind::Propose`) are gated immediately before invocation. The decision intersects trusted actor/context, effective policy, tool exposure, page-pack or task-grant relevance, GF-21 capability, resource scope, privacy destination, emergency state, and domain preflight.
3. If the effective policy permits proposing, the tool performs only a deterministic preflight and persists an immutable exact-action proposal. It does not commit the domain mutation. A proposal card presents the operation's bounded impact and an explicit confirm/reject action. Confirmation reauthorizes, reruns preflight, claims atomically, calls the ordinary Action, and records an idempotent receipt.
4. If proposing is unavailable only because the effective session envelope is Inquiry/read-only, return a typed `assistant.mode_request` interrupt **only if the product retains a meaningful elevation decision**. Approval must create or update a server-owned consent/policy record bound to actor, authenticated session, surface, context epoch, disclosure, expiry, and any task grant. It then causes a fresh policy resolution; it does not directly execute the blocked tool.
5. If underlying capability, scope, policy, source eligibility, or domain rules deny the operation, deny with a typed reason and safe next step. Do not offer mode elevation as a path around a substantive denial.

This yields two distinct human decisions:

- **Elevation/continuation decision (optional):** permits a broader class of proposal construction under policy. It does not approve any particular mutation.
- **Exact-action confirmation (required for consequential mutations):** approves one persisted proposal, one action identity, one normalized argument set, one context/publication, and one idempotent execution identity.

NEXIAM's later D-XIAM-02 founder decision chooses one unified Xiam Agent without a manual user-facing Inquiry/Assistant toggle. The harness still derives an effective envelope (`faq_only`, `read_allowed`, `propose_allowed`) server-side and filters tools; the same `ToolPolicyGate` remains a hard check inside the gateway. In that preferred design, a legal propose request can flow directly to a preflighted proposal card; the card's exact confirmation is the HITL gate. This is not “auto-elevate”: the policy has already allowed `propose`, and the user confirms the particular proposal. If `ToolPolicyGate` returns read-only, Xiam must not expose/call the propose tool; a mode-request interrupt is a separate optional UX for requesting changed policy, not a bypass. [NEXIAM: ARCHITECTURE-SPINE AD-2, AD-3, AD-4, AD-7, AD-12; OpenSpec D-XIAM-02 in design](ARCHITECTURE-SPINE.md) · [OpenAI Agents SDK: approval interruptions and resume](https://openai.github.io/openai-agents-python/human_in_the_loop/) · [LangGraph: pause and resume](https://docs.langchain.com/oss/python/langgraph/interrupts)

### Failure modes and safe semantics

- **No generic failure for an ordinary question:** read tools continue when authorized, regardless of whether a proposal is currently available.
- **No accidental elevation:** a tool request, user sentence, provider output, page pack, or card click alone cannot change a server-owned envelope.
- **No blanket approval:** approving mode/elevation never substitutes for exact-action proposal confirmation.
- **No after-the-fact gate:** PostToolUse can project/register results, not prevent side effects that already happened.
- **No framework snapshot authority:** OpenAI explicitly warns serialized `RunState` is not authenticated and should remain server-stored or have full integrity/ownership checked; LangGraph requires a durable checkpointer and stable thread identity. NEXIAM should retain its application-owned Xiam Run/proposal/event ledger rather than make SDK serialized state the record of consent or execution. [OpenAI Agents SDK: server-side approval state](https://openai.github.io/openai-agents-python/human_in_the_loop/) · [LangGraph: interrupt persistence](https://docs.langchain.com/oss/python/langgraph/interrupts)

## 3. Recommended NEXIAM hook pipeline

### Existing architecture seams

The active architecture already provides the key enforcement points:

- **`XiamAgent`** implements Laravel AI `Agent`, `Conversational`, `HasMiddleware`, and `HasTools`. It resolves the `ToolPolicyGate` envelope and filters tool definitions to allowed kinds before advertising them. Its middleware list is the natural provider/harness integration seam, but currently exposes `extraMiddleware` rather than named first-party lifecycle hook classes.
- **`ToolPolicyGate`** resolves `blocked`, `faq_only`, `read_allowed`, or `propose_allowed`; it checks emergency state, actor/surface/mode, applicant policy and institutional tool exposure, then filters `Read` versus `Propose` kinds. It is the policy-envelope control, not a replacement for the gateway's per-call authorization.
- **`AssistantToolBridge`** adapts one registered `AssistantToolDefinition` to Laravel AI's `Tool`, calls `AssistantToolGateway`, converts successful propose results into persisted `XiamProposal` records, appends proposal events, and sends a safe projected result back to the agent.
- **`AssistantToolGateway`** is the AI-only deep module that validates invocation, applies context/policy/scope/capability checks, dispatches registered handlers, and returns a safe typed result. Keep final per-call enforcement here even when tools are filtered in `XiamAgent` or hooks reject calls earlier.
- **`ProcessXiamRun`** owns orchestration around the provider loop: trusted run actor/context resolution, input minimization, output firewall, event persistence, cancellation, usage settlement, and final run status. This is the integration/turn boundary for pre-turn and post-turn stages.
- **`XiamProposal` / `ProposalService` and confirmation endpoint** own durable human approval and atomic exact-action execution. A mode request should have a distinct typed event/record and resumption path; it must not be represented as a proposal or interpreted as the proposal confirmation itself.

These descriptions reflect the architecture and current source layout: `system/app/Ai/Adapters/LaravelAi/XiamAgent.php`, `system/app/Ai/Gateway/ToolPolicyGate.php`, `system/app/Ai/Adapters/LaravelAi/AssistantToolBridge.php`, `system/app/Ai/Gateway/AssistantToolGateway.php`, `system/app/Ai/Orchestration/ProcessXiamRun.php`, and `system/app/Ai/Proposals/ProposalService.php`. D-XIAM-02 and D-XIAM-03 are recorded in the active Xiam OpenSpec design; the task ledger marks the unified agent/policy gate and privacy hooks delivered. [NEXIAM: active Xiam OpenSpec design](../../../../openspec/changes/xiam-assistant-architecture-reset/design.md) · [NEXIAM: active Xiam OpenSpec tasks](../../../../openspec/changes/xiam-assistant-architecture-reset/tasks.md)

### Recommended ordering and ownership

```text
Authenticated request / TurnSubmitter
  → PreTurnHook
      authenticate + resolve trusted InvocationContext / surface / effective policy
      minimize input; refuse credentials; bind epoch, purpose, budget and privacy decision
      resolve page pack / TaskGrant relevance; build only minimized prompt context
  → ProcessXiamRun / XiamAgent
      advertise only tools in the resolved envelope (relevance + narrowing)
  → model proposes a tool call
  → PreToolUseHook + AssistantToolGateway hard gate
      strict schema → fresh emergency/envelope → tool exposure → capability + scope
      purpose/privacy checks → typed handler → (read result OR proposal preflight)
  → PostToolUseHook / AssistantToolBridge
      project safe result; register EvidenceBundle / proposal event; update skill cursor on success
  → provider final response
  → PostTurnHook / ProcessXiamRun OutputFirewall
      validate claims/citations/PII/links; persist safe semantic events; finish telemetry/run/budget
  → durable event stream → UI projection
```

`XiamAgent` filtering is a **discovery and relevance optimization**, not security authorization: a model may return a fabricated or stale tool call. `AssistantToolGateway` must independently recompute all security-relevant decisions on every invocation. Policy and context are re-resolved for confirmations too. This matches the NEXIAM spine's distinction between a page pack as relevance rather than a grant, and the gateway's reauthorization boundary. [NEXIAM: ARCHITECTURE-SPINE AD-2/3/6/7](ARCHITECTURE-SPINE.md)

### Hook contracts (recommended)

Keep the API boring and typed. A first-party set of orchestrator-owned hook services can be composed through the existing Laravel AI middleware/provider adapter without creating a second generic workflow engine:

- `PreTurnHook::prepare(SubmittedTurn, TrustedRunContext): PreparedTurn` — returns normalized/minimized durable input, purpose and policy/privacy decision references, effective tool envelope, page/task relevance, and bounded context. A refusal is typed and safe; no raw prompt or secret enters logs.
- `PreToolUseHook::authorize(ToolCall, InvocationContext): ToolDecision` — returns `allow(ValidatedToolInput)`, `deny(TypedReason)`, or `interrupt(InterruptDescriptor)`. Only the gateway invokes the handler after `allow`; transform only by producing a fresh validated DTO and recording the transformation/version.
- `PostToolUseHook::project(ToolOutcome, InvocationContext): SafeToolOutcome` — returns safe model-facing/UI-facing projections plus evidence/proposal references. It is explicitly non-transactional and cannot erase effects; cursor advancement follows only confirmed successful application-level transitions.
- `PostTurnHook::finalize(ProviderOutput, RunContext): FinalizedTurn` — buffers protected answers; validates source-backed factual claims/citations, privacy, output schema and links; appends safe semantic events and final run outcome. Untrusted/raw output is never durable by default.
- `PermissionRequest` / interrupt handler — store a NEXIAM-owned pending request and emit typed `assistant.mode_request` (or proposal event); approve/reject routes authenticate the human, authorize access to that pending item, validate its identity/expiry/context epoch, perform an atomic one-time transition, and resume from server-owned state. Resumption re-resolves policy and gateway checks.

Hooks should compose as a linear pipeline and return explicit outcomes; avoid hook-to-hook hidden mutable state. Durable application services own persistence, tool enforcement, proposals, evidence, and execution. Framework middleware provides convenient event placement only. Keep audit metadata minimal and body-free as required by the existing privacy contract.

### Mode and card behavior recommendation

For D-XIAM-02, use the **unified agent + proposal card** as the ordinary path:

- `read_allowed`: expose authorized read tools; factual answers route through the Grounding Router and carry eligible evidence.
- `propose_allowed`: expose authorized read/propose tools; a propose call does preflight and yields a safe exact proposal card; it still does not mutate state.
- `faq_only` / `blocked`: expose no domain tools; provide only policy-permitted FAQ/degraded behavior or a typed refusal.
- proposal confirmation: the existing durable confirmation service re-resolves trusted context and authorization and calls the ordinary Action once, with idempotent receipt.

If product policy later wants users to request elevation from a currently read-only session, use a typed `assistant.mode_request` event as an interrupt, not a fake proposal. The projector already recognizes an `assistant.mode_request` semantic event in `system/app/Ai/Streaming/VercelUiMessageStreamProjector.php`; verify that any user-facing flow has a server-owned consent contract, authenticated decision endpoint, replay-safe persistence, and explicit OpenSpec coverage before relying on it. Its event projection support alone does not establish that the complete elevation lifecycle is implemented. The older AD-4 mode-consent model and D-XIAM-02's removal of the UI toggle need explicit spec reconciliation for that optional request flow.

### Open architectural reconciliation

There is a real contract tension to retain visibly:

- `ARCHITECTURE-SPINE.md` AD-4 says a new context epoch defaults to Inquiry and Inquiry-to-Assistant requires an application-owned consent record.
- The active OpenSpec's D-XIAM-02 says to remove the manual user-facing toggle and instead resolve the effective envelope in a unified agent harness hook; its active implementation task currently speaks of live `mode=assistant` turns.
- `ToolPolicyGate` still distinguishes Inquiry/read-only from Assistant/propose-enabled based on server-resolved invocation mode, and the UI's `XiamAssistPanel.svelte` processes `assistant.mode_request` events.

The recommended reconciliation is not to discard mode as a server policy dimension: preserve a server-resolved effective envelope and any policy-required consent record, remove manual mode switching as the sole interaction model, and require exact proposal confirmation for every consequential mutation. Specify whether a permission-triggered elevation request can mint/revise consent or whether only policy defaults can yield `propose_allowed`; specify epoch binding, expiry, demotion/invalidation, rejection, replay, and surface/task-grant rules in the active OpenSpec before changing code. Do not infer these unresolved rules from `assistant.mode_request` projection support.

## 4. Security and engineering implications

1. **Enforcement sits at the choke point.** Filtering tools sent to a model improves efficiency and reduces accidental selection, but only the gateway/hard gate can enforce a call. Re-resolve identity, policy, scope, and emergency stop for every invocation and confirm.
2. **Least privilege is multidimensional.** Sandbox/permission settings in Codex demonstrate that execution boundaries and approval policy are distinct controls. NEXIAM's equivalent is the intersection of tool kind, capability, institution/resource scope, page/task relevance, purpose, privacy destination, domain state, and exact-action consent.
3. **Approvals are authenticated application workflows.** OpenAI's SDK supports pausing/resuming approval calls but warns serialized run state is not authenticated. LangGraph's checkpoint/resume similarly supplies control flow, not application identity. Keep complete state server-side; send only authorized, escaped summaries and opaque identifiers to the browser.
4. **Preflight is not commit validation.** The proposal preview is useful to a human but can go stale. Reauthorize and rerun the canonical domain preflight at confirmation and enforce final invariants in the ordinary Action transaction.
5. **Post hooks are release boundaries, not undo.** Use post-tool hooks for result minimization/evidence and post-turn hooks for output validation, but do not depend on them to reverse completed effects. Protected responses must be buffered and validated before durable/browser release.
6. **Hooks should improve harness feedback, not replace business rules.** Martin Fowler's Thoughtworks article frames harness engineering as feedforward guides plus feedback sensors, with computational controls valued for determinism and inferential controls as supplemental; it also cautions that a harness directs human review rather than eliminating it. For Xiam, policy/schema/preflight/output checks are computational controls; model-generated plans and semantic citation assessment are candidate signals only. [Martin Fowler / Thoughtworks: Harness engineering for coding agent users](https://martinfowler.com/articles/harness-engineering.html)

## 5. Primary-source reference list

- Anthropic, [Claude Code Hooks reference](https://code.claude.com/docs/en/hooks) — event lifecycle, `UserPromptSubmit`, `PreToolUse`, `PermissionRequest`, `PostToolUse`, failures, subagents and stops; hook decisions and matching.
- Anthropic, [Claude Agent SDK: Hooks](https://code.claude.com/docs/en/agent-sdk/hooks) — callback lifecycle, matchers, allow/deny/ask/defer, input/output transformation, context injection and SDK event inventory.
- Anthropic, [Claude Agent SDK overview](https://code.claude.com/docs/en/agent-sdk) — SDK as a library exposing agent loop, built-in tools, permissions, sessions and hooks.
- OpenAI, [Agents SDK lifecycle](https://openai.github.io/openai-agents-python/ref/lifecycle/) — run/agent/tool callback boundaries and concurrency caution around mutating shared agent tools.
- OpenAI, [Agents SDK human-in-the-loop](https://openai.github.io/openai-agents-python/human_in_the_loop/) — approval conditions, interruptions, durable run state, pause/resume, and server-side authorization/integrity cautions.
- OpenAI, [Codex permission modes](https://developers.openai.com/codex/permission-modes) and [Codex permissions](https://developers.openai.com/codex/permissions) — named permission profiles and distinction between sandbox capabilities and approvals.
- OpenAI, [Codex agent approvals & security](https://developers.openai.com/codex/agent-approvals-security) — sandbox/approval layers, default boundaries and approval policy.
- LangChain, [LangGraph interrupts](https://docs.langchain.com/oss/python/langgraph/interrupts) — dynamic pause, checkpoint, interrupt payload and resume patterns.
- Birgitta Böckeler (Thoughtworks), [Harness engineering for coding agent users](https://martinfowler.com/articles/harness-engineering.html) — feedforward/feedback, computational/inferential controls and the continuing role of humans.
- NEXIAM, [ARCHITECTURE-SPINE.md](ARCHITECTURE-SPINE.md), [active Xiam OpenSpec design](../../../../openspec/changes/xiam-assistant-architecture-reset/design.md), and [tasks](../../../../openspec/changes/xiam-assistant-architecture-reset/tasks.md) — binding application decisions and current delivery scope.

---

**Research boundary:** This report is architectural research and recommendation, not authorization to alter runtime behavior. Any code change to mode elevation, hook ordering, permission persistence, or proposal UX must be covered by the owning Xiam OpenSpec, with the conflicting AD-4/D-XIAM-02 decision explicitly reconciled first.
