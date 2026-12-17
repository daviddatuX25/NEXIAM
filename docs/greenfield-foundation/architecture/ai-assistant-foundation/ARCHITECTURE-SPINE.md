---
name: 'Xiam AI Assistant Foundation'
type: architecture-spine
purpose: build-substrate
altitude: feature
paradigm: 'Hexagonal modular monolith with a deep Action/Query core and a replaceable Assistant Tool Gateway'
scope: 'Universal Xiam Inquiry and Assistant interactions, grounded retrieval, tool/skill execution, usage governance, privacy, and provider integration'
status: final
created: '2026-08-09'
updated: '2026-09-20'
binds:
  - 'Xiam universal assist'
  - 'AI assistant foundation'
  - 'Inquiry/Grounding'
  - 'Page Assistant'
  - 'Schedule Assistant'
sources:
  - '../../03-product-scope-and-success-contract.md'
  - '../../06-workflows-and-state-transitions.md'
  - '../../08-security-privacy-and-audit-contract.md'
  - '../../10-capstone-research-and-technical-validation.md'
  - '../../20-application-and-integration-contract-catalog.md'
  - '../../21-authorization-enforcement-design.md'
  - '../../22-user-experience-and-interface-contract.md'
  - '../../23-operations-and-recovery-design.md'
  - '../../../MASTER-DELIVERY-ROADMAP.md'
companions:
  - 'ARCHITECTURE-RESET-PLAN.md'
  - 'STANDARDS-RESEARCH.md'
  - '.memlog.md'
---

# Architecture Spine — Xiam AI Assistant Foundation

## Design Paradigm

NEXIAM is a hexagonal modular monolith with one authoritative domain use-case core and distinct channel adapters. Human HTTP controllers remain ordinary Laravel adapters: FormRequests and policies/`CapabilityAuthorizer` protect calls to domain Actions and Queries. Xiam is another inbound adapter: a narrow Assistant Tool Gateway turns untrusted model tool requests into the same authorized Actions and Queries. “One core” means one implementation of business behavior and authorization semantics; it does **not** mean forcing every channel through one dispatcher.

```mermaid
flowchart LR
    Page[Inertia/Svelte pages] --> HTTP[HTTP controllers]
    HTTP --> Form[FormRequest + policy]
    Form --> Core[Domain Actions + Queries]

    Xiam[Xiam universal dock] --> Turns[Conversation / Run service]
    Turns --> Policy[Effective Policy + Page Pack]
    Policy --> Orchestrator[Bounded Orchestrator]
    Orchestrator --> Tools[Assistant Tool Gateway]
    Tools --> Authz[Policy Gateway]
    Authz --> Core
    Tools --> Proposals[Proposal / Approval Ledger]
    Tools --> Grounding[Grounding Router]
    Grounding --> Authz
    Grounding --> Core
    Grounding --> Corpus[(Approved semantic index)]

    Orchestrator --> Gateway[AiGateway]
    Gateway --> SDK[Laravel AI adapter]
    SDK --> Provider[Approved model provider]

    Core --> State[(PostgreSQL + audit + outbox)]
    Proposals --> State
    Turns --> Events[Canonical semantic events]
    Events --> Stream[Vercel UI stream projection]

    classDef authority fill:#dff3e4,stroke:#267a3b,color:#173b22
    classDef untrusted fill:#fff0dc,stroke:#a45b00,color:#4a2a00
    class Core,Authz,Proposals,State,Events authority
    class Provider,SDK,Gateway,Orchestrator untrusted
```

Dependency direction is inward. Provider/SDK, transport, UI, and route adapters depend on NEXIAM contracts; domain Actions, Queries, policies, and rules never depend on Xiam, prompts, Laravel AI, or a provider.

The load-bearing modules are deliberately few:

1. **Domain Actions and Queries** — authoritative use cases, invariants, transactions, audit, and outbox.
2. **Policy Gateway** — GF-21 capability decisions, resource scope, purpose, target state, and protected-read grants.
3. **Assistant Tool Catalog and Gateway** — Xiam-only read/propose contracts, strict validation, safe projections, and trusted invocation context.
4. **Proposal and Approval Ledger** — exact-action human consent, atomic claim, reauthorization, preflight, idempotency, and receipt.
5. **Conversation, Run, and Event Store** — application-owned lifecycle and browser-protocol projection.
6. **Grounding Router and Source Governance** — purpose-aware routing across authoritative structured facts, approved semantic corpora, and citations.
7. **AiGateway Adapter** — replaceable Laravel AI/provider integration with no domain authority.

### Naming

The assistant is **Xiam**. New public routes, UI copy, types, and target architecture use `Xiam*`. Existing `Nexi*` identifiers describe the current implementation only and are migrated as one clean cutover after the immediate safety fixes; permanent dual-name aliases are prohibited.

### Grounding vocabulary

- **Grounding** is the platform capability: select and retrieve current, authorized, purpose-relevant evidence before generation.
- **RAG** is retrieval-augmented generation, not a synonym for vector search or uploaded documents. A grounded answer may use deterministic domain Queries, exact/keyword retrieval, semantic/vector retrieval, or a governed composition.
- **Source class** describes authority and handling: public FAQ, institutional fact/requirement, policy document, examination fact, actor-owned record, approved operational projection, or an explicitly governed future class.
- **Retrieval strategy** is implementation: direct Query, exact lookup, full-text, vector, hybrid, or provider-native file search. Source class and purpose choose the strategy; the model does not.
- **EvidenceBundle** is the common result: source class, authority locator, version/as-of time, purpose, authorization/scope decision, classification, retrieval method, facts/excerpts, citation metadata, and typed no-support/refusal reason.


## Invariants & Rules

### AD-1 — One domain use-case core; channel adapters remain distinct [AMENDED 2026-09-20]

- **Binds:** human pages, assistant tools, scheduled work, and future channels
- **Prevents:** duplicated business logic, authorization drift, AI abstractions infecting ordinary Laravel flows, and a universal dispatcher becoming a second application framework
- **Rule:** domain Actions and Queries are the only implementation of business behavior. Human HTTP controllers use FormRequests, policies/`CapabilityAuthorizer`, and those Actions/Queries directly. Xiam invokes the same core only through the Assistant Tool Gateway, which resolves a server-owned `InvocationContext` and performs AI-specific tool validation, policy, minimization, projection, and evidence work. Scheduled jobs call explicit application services or Actions with system provenance. No channel may replay routes/controllers, submit caller-authored authority snapshots, or create an AI-specific clone of a domain use case.

- **Trusted context:** `InvocationContext` is immutable and server-resolved from the authenticated request/job. It binds actor type and opaque ID, institution, surface, mode, purpose, provenance, context epoch, TaskGrant when present, destination policy, correlation ID, and publication version. Client-supplied page, surface, mode, history, approval, scope, or execution fields are hints only and never authority.

### AD-2 — The Assistant Tool Catalog is the only provider tool authority [AMENDED 2026-09-20]

- **Binds:** provider tool discovery, page relevance, skills, proposal creation, projection, audit, and tests
- **Prevents:** model-invented commands, raw URL/controller/ORM access, wildcard tools, client-selected execution, and incompatible schemas
- **Rule:** every AI-exposable operation has one immutable code-owned `(key, version)` Tool Definition containing `read|propose` kind, model-facing schema, authoritative server validation, application capability, resource-scope resolver, destination/privacy policy, risk, handler reference, safe result projection, and description. Only `read` and `propose` definitions may reach a provider. Domain commands, routes, controllers, Eloquent models, SQL, arbitrary callbacks, and an `execute` flag are never provider-visible or client-selectable.

- **Validation ownership:** provider JSON Schema is an interoperability contract, not business authority. Unknown fields, wrong scalar/nested types, implicit coercion, and undeclared defaults fail at the gateway. A typed input DTO crosses into the use case. Domain invariants and commit validation remain in the Action/rule evaluator; the Tool Catalog does not copy them.

- **Catalog boundary:** the catalog describes the AI adapter only. Ordinary HTTP use cases do not register as tools merely because they exist. Duplicate tool keys/versions or missing projections/scope resolvers fail build or boot, and compatibility fixtures pin canonical request/result forms.

### AD-3 — Page Capability Packs are relevance filters, not permission grants

- **Binds:** universal Xiam availability, route context, suggestions, projections, and UI intents
- **Prevents:** a global tool dump, duplicated route matrices, client-authored context, page-specific prompt sprawl, and **treating the current page as a cage** that hides Xiam or denies actor-authorized work
- **Rule:** a build-time registry maps each canonical Laravel route name to at most one owned, compiled `(pack_key, pack_version)` artifact; duplicates fail build or boot. The resolver returns one immutable decision containing route/page identity, context binding, effective modes, Tool Catalog versions, projections, navigation targets, disclosure, and privacy class. The pack is a **relevance lens** for suggestions, page identity, and optional skill start. It never grants a capability and never replaces the Policy Gateway or GF-21 authorization.
- **Founder clarification (2026-08-10):** a mountable `SurfaceProfile` keeps Xiam available (`degraded` / later `inquiry_only`) even when `page_pack` is null. `hidden` is reserved for feature-disabled, non-mountable surface, pack–surface mismatch, or suspension — not for “no pack on this route.” Fail-closed for unknown routes means do not inherit the previous page’s pack/tools, not “remove the dock.” Cross-page tool continuity uses actor capabilities plus TaskGrants; conversation history and confirm-to-apply do not belong to the pack registry.

### AD-4 — Interaction modes form a privilege boundary

- **Binds:** Inquiry, Assistant, mode switching, navigation, prompt assembly, and tool exposure
- **Prevents:** a Q&A turn silently gaining mutation tools or a model treating countdown text as consent
- **Rule:** every new context epoch defaults to Inquiry and exposes no mutation tools. Inquiry-to-Assistant requires an application-owned consent record bound to actor, authenticated session, disclosure version, surface/task grant, and expiry; a broader or changed pack requires fresh consent. Assistant may visibly demote to Inquiry when policy or page context narrows. Mode is re-resolved server-side on every turn and tool call.

### AD-5 — Skills are earned, bounded workflows over tools [AMENDED 2026-09-20]

- **Binds:** scheduling, conflict resolution, guided cross-page tasks, and other genuinely multi-step work
- **Prevents:** monolithic prompts, arbitrary agent scripts, hidden privilege, workflow machinery around simple requests, and repeated route hopping
- **Rule:** a single read or propose→confirm interaction is not a skill. A skill is introduced only when the domain requires persisted progress across multiple legal steps, navigation, retries, or human decisions. Then it is an immutable code-owned finite state machine with version-pinned tool keys, typed inputs/outputs/proposals, named legal transitions, a skill-owned persisted cursor, retry/idempotency, timeout/cancel, and terminal/fallback rules. The server alone advances state after validation; model output may recommend but never perform a transition. Skills use read/propose tools; confirmed commands execute through AD-7.

### AD-6 — Orchestration is finite and reauthorized

- **Binds:** model loops, tool calls, retries, sub-plans, provider failover, and long-running work
- **Prevents:** runaway cost, stale authorization, recursive agents, and confused-deputy execution
- **Rule:** server configuration caps steps, time, tokens, cost, retries, fan-out, and tool-chain depth. Before every tool call, the executor resolves a fresh trusted principal tuple (`actor_type`, opaque actor ID, institution, authenticated session/service identity, surface, provenance, correlation ID) and intersects mode, capability, scope, target state, page/task grant, privacy destination, and budget. Protected reads additionally require a short-lived server-issued invocation grant binding purpose, query keys, target/filter, maximum cardinality/pages, field projection, destination, and expiry; protected-view/egress evidence must persist before payload release. A cumulative disclosure ledger bound to context epoch, TaskGrant, and run decrements unique targets, sensitive fields, rows/pages, and overlapping-query allowance across calls/runs so repeated small reads cannot enumerate a larger set. Client/provider identity, mode, pack, scope, or grant fields are stale hints only.

### AD-7 — Assistant mutations require a durable exact-action approval [AMENDED 2026-09-20]

- **Binds:** create, update, publish, bulk scheduling, cancellation, release, exports, and other consequential operations
- **Prevents:** ambiguous consent, replay, client-controlled execution, approval drift, double execution, and confirmation of an open-ended model plan
- **Rule:** provider-facing tools never execute domain commands. A propose tool may run deterministic preflight and persist one immutable proposal naming a registered application command. Confirmation submits only proposal identity, decision, and idempotency identity to an application-owned endpoint. The server atomically claims the proposal, verifies actor/ownership/expiry/digest/publication/target versions, resolves fresh `InvocationContext`, reauthorizes capability and resource scope, reruns canonical preflight, and invokes the ordinary domain Action through a non-provider-visible command resolver. The Action owns locks, final invariants, transaction, audit, outbox, and typed outcome.

- **Consent binding:** a proposal binds context epoch, surface, Assistant consent identity/version/expiry, and TaskGrant when one exists. Mode demotion, consent expiry/revocation, epoch/surface change, or incompatible publication invalidates an unexecuted proposal. A user may return to Assistant and create a new proposal; old consent is never revived.

- **Crash-safe execution:** confirmation creates one stable execution identity. The Action transaction records that identity in the command-idempotency ledger and commits domain state, audit, and outbox atomically. Proposal finalization consumes the durable command receipt. A crash before commit is safely retryable; a crash after commit replays the receipt and finalizes the proposal without repeating the Action; indeterminate states fail closed for reconciliation.

- **Lifecycle:** one compare-and-swap state machine governs `pending → executing → executed|conflicted|failed` and terminal `rejected|expired|cancelled|invalidated`. The idempotency key is retained through confirmation and receipt lookup. Concurrent confirms return the same committed receipt or a typed non-commit outcome; they never start a second Action.

- **Digest:** RFC 8785 canonical proposal bytes and a domain-separated SHA-256 digest bind actor, institution, context epoch, surface, consent/TaskGrant identity, command/version, stable execution identity, normalized arguments, target versions, impact, expiry, idempotency identity, publication/rule dependencies, complete `ConstraintEvidence`, projection/privacy version, and observation time.

- **Framework approval boundary:** Laravel AI `Approvable` and Vercel approval parts may pause or render orchestration, but they are not authorization and never resume a closure that commits domain state. A native approval is accepted only after it is mapped to the durable proposal decision; the Proposal/Approval Ledger remains authoritative.

### AD-8 — Bulk work is a first-class application command

- **Binds:** multi-applicant scheduling, batch status changes, exports, and queued assistant work
- **Prevents:** N hidden POST requests, partial state without a contract, page bouncing, and irreconcilable retries
- **Rule:** bulk skills end in a purpose-built batch command or queued operation with declared atomic/partial semantics, per-item outcomes, operation identity, idempotency, conflict handling, and audit. The model never loops ordinary write routes to simulate a batch.

### AD-9 — The AI controls no DOM or component path

- **Binds:** Xiam navigation, page refresh, highlighting, panel opening, and result rendering
- **Prevents:** model-authored selectors, XSS, fragile page automation, and UI state diverging from server truth
- **Rule:** provider output may request but never construct a final UI intent. Trusted application code maps an approved request to a versioned discriminated `UiIntent` union with registered route/panel/region key, strict parameters, context/pack or task-grant binding, expiry, and deduplication ID. The Svelte shell revalidates for defense in depth, ignores stale/unknown intents, uses named application navigation/refresh behavior, and renders authoritative command/query results.

### AD-10 — Authorization and minimization precede prompt construction [ADOPTED]

- **Binds:** page context, own-data lookup, staff projections, RAG, provider payloads, logs, and citations
- **Prevents:** cross-applicant leakage, overbroad prompts, and an LLM deciding record access
- **Rule:** each Action or Query returns one authoritative typed result; the calling adapter selects a separately registered, versioned channel projection after authorization. Provider-visible projections use a code-owned classification/destination matrix, fail closed on unclassified fields, and use pseudonymous references unless identity is required and approved. Every provider turn reconstructs minimized context from a server-owned context epoch bound to actor/session, institution, purpose, mode, page pack or TaskGrant, and privacy class; SDK/provider history is never blindly replayed across an epoch. Scope, duty, break-glass, impersonation, institution, purpose, or privacy-class changes close or segment the epoch. Never send raw models, unrestricted Eloquent serialization, or authorization evidence to the provider.

### AD-11 — Prompt/data firewall is defense in depth, not authorization

- **Binds:** user input, retrieved documents, tool results, provider output, Markdown/links, and audit metadata
- **Prevents:** prompt injection becoming executable authority, secret leakage, unsafe rendering, and misplaced trust in a sanitizer library
- **Rule:** treat all natural-language and provider content as untrusted data. Deterministic controls perform input limits/normalization, instruction-data separation, field classification/minimization, schema validation, secret/PII checks, output escaping, and link allowlisting. Raw provider deltas never reach the browser: an application-owned output assembler buffers and validates bounded chunks, and protected own/staff-data answers default to full buffered validation before release. Citation, refusal, link, and terminal events become durable/replayable only after schema, privacy, source-eligibility, and allowlist checks pass. Each provider call records a hash-linked `PrivacyDecision` containing projection/rule versions, classifications, transformations, destination profile, and pseudonym-map retention without storing prohibited raw payloads. Prompts and sanitizers never replace tool authorization or confirmation.

### AD-12 — Grounding is purpose-aware and retrieval-strategy neutral [AMENDED 2026-09-20]

- **Binds:** Inquiry, Assistant planning, public FAQs, institutional requirements, policy documents, examination facts, actor-owned data, staff operational context, embeddings, and citations
- **Prevents:** equating RAG with one upload table or vector database, embedding live operational truth indiscriminately, stale facts, cross-scope retrieval, and citation-free generated claims
- **Rule:** every generated factual answer is preceded by a `GroundingRequest` containing trusted actor/context, declared purpose, question, eligible source classes, freshness need, destination, field/cardinality limits, and context epoch. `GroundingRouter` intersects that request with the `GroundingSourceCatalog`, Policy Gateway, privacy destination, lifecycle/effective version, and budget before choosing one or more retrieval strategies. The model may phrase a search request but never chooses source eligibility, authorization predicates, or released fields.

- **Strategy:** public/institutional documents may use authorized full-text or semantic/hybrid retrieval. Current requirements, setup facts, examination facts, actor-owned records, and operational state default to deterministic authorized Queries. If semantic discovery needs a derived fact index, it contains versioned locators and minimal searchable text; release rehydrates the current authoritative record and rechecks scope/freshness before building evidence.

- **Evidence:** every route returns a typed `EvidenceBundle`. Generation may claim only facts supported by active bundles and cites their authority locators. Unsupported, stale, conflicting, unauthorized, or indeterminate evidence yields a typed no-support/refusal result rather than model interpolation.

- **Mode:** Inquiry and Assistant use the same Grounding Router and truth sources. Inquiry exposes read/grounding tools only. Assistant adds propose tools and may use grounded evidence to construct a proposal, but AD-7 and domain preflight remain the mutation boundary.

### AD-13 — Laravel AI is a replaceable adapter behind NEXIAM ports [AMENDED 2026-09-20]

- **Binds:** provider invocation, streaming, structured output, tool calls, usage, embeddings, failover, and tests
- **Prevents:** framework/provider APIs leaking into domain modules, SDK conversations becoming business authority, and a pre-1.0 package controlling NEXIAM policy
- **Rule:** application code targets NEXIAM-owned request/response/event DTOs on `AiGateway` (`generate`, `stream`, typed `requestCancel`, `health`) and `KnowledgeIndexPort`; no SDK type crosses the adapter. `requestCancel` reports `requested|unsupported`; the invariant is durable Run cancellation and suppression of later browser/domain effects. Upstream HTTP abort or cost avoidance is adapter-specific and claimed only when proven. The installed `laravel/ai` adapter owns provider-specific agents, structured output, streaming events, invocation IDs, tool transport, and usage normalization. Provider connectors are governed by a deployment-owned allowlist; arbitrary user-supplied proxy URLs or loopback addresses are prohibited to prevent SSRF. Encrypted credentials in the key vault are strictly write-only and never exposed in responses or logs. Provider conversation identifiers and SDK persistence are adapter metadata; NEXIAM Conversation/Turn/Run records remain canonical.

- **Conformance:** the adapter normalizes finish/refusal/error reasons, tool requests, usage precision, provider request IDs, timeouts/retries, privacy/routing evidence, and cancellation support. Common fixtures cover stream fragmentation, malformed/duplicate tools, missing usage, safety refusal, timeout-after-output, durable cancellation/suppression, resumed turns, and unknown errors. Provider transport abort is an optional capability with separate evidence. Package upgrades remain pinned and pass this suite before merge.

- **Native approvals:** Laravel AI approvals MAY provide a transport pause for non-domain or future adapter operations. They MUST NOT replace AD-7, GF-21 authorization, resource scoping, proposal digests, idempotency, or Action transactions.

### AD-14 — Provider/model routing is centrally pinned and privacy-gated

- **Binds:** model selection, failover, configuration, evaluations, cost, and incident response
- **Prevents:** silent model drift, unexpected data transfer, inconsistent behavior, and cross-provider policy bypass
- **Rule:** approved routing profiles pin provider, model, purpose, data classes, timeouts, and budgets. Dynamic cheapest/smartest routing and cross-provider failover are disabled until each target has equivalent approved privacy, retention, region, cost, and evaluation evidence.

### AD-15 — Availability and usage have one effective-policy resolver

- **Binds:** global switch, per-page modes, actor access, per-user/admin controls, quotas, rate limits, and degraded UI
- **Prevents:** contradictory flags, client-side enforcement, concurrent budget overruns, and demo counters becoming authority
- **Rule:** effective availability is a deny-dominant intersection of emergency state, immutable published institutional policy version, actor capability/scope/purpose, per-user narrowing, page pack/task grant, privacy destination, provider health, durable budget, and burst rate state. No admin/user override can add a capability, widen scope, bypass lifecycle/purpose/step-up, or exceed its approved ceiling. Each run atomically reserves a multi-dimensional budget (asks, input/output tokens, tool steps, provider-cost micro-units/currency) by institution, user, routing profile, pricing version, policy timezone/reset, then settles/releases or enters an explicit unknown-usage reconciliation state. Current emergency, suspension, authorization, provider health, and budget are rechecked at each provider/tool/confirm boundary.

### AD-16 — Admin control is bounded configuration

- **Binds:** assistant administration, quotas, feature availability, corpus publication, model profiles, and emergency response
- **Prevents:** routine administrators injecting prompts/tools, registering executable classes/URLs, or bypassing deployment review
- **Rule:** admins use typed, authorized, audited commands to select approved policy values, quotas, users/surfaces, routing profiles, and corpus versions. Raw production prompts, registry code, tool schemas, and executable adapters are deployment-owned artifacts.

- **Knowledge governance:** source create, approve, publish, supersede, revoke, and delete are distinct typed domain Actions with separation-of-duty policy where required, immutable decision evidence, idempotency, and outbox events. Assistant propose tools may request those Actions only through AD-7. An approver identifier in a row is not authority by itself.

### AD-17 — Conversations, runs, and semantic events are application-owned [AMENDED 2026-09-20]

- **Binds:** session history, provider turns, streaming, tools, proposals, confirmations, citations, usage, errors, and clear-history behavior
- **Prevents:** cross-user access, dual conversation authority, cursor gaps across runs, unbounded sensitive retention, and storage of hidden reasoning
- **Rule:** a Conversation owns ordered Turns; one submitted Turn creates at most one active Run; a Run may create tool calls and proposals. Canonical status enums, legal transitions, optimistic versions, one-active-run uniqueness, and terminal immutability are code-owned contracts. Laravel AI/provider conversation IDs are untrusted adapter metadata and MUST NOT become ownership or replay authority.

- **Ordering and replay:** every durable browser-visible event receives one monotonically increasing **conversation-wide** cursor allocated atomically; optional per-run sequence is secondary metadata only. Durable semantic state, citation, proposal, safe final-message, usage, error, and terminal events replay by cursor. Validated text chunks may use a bounded short-lived replay store; reconnect otherwise loads an authoritative snapshot plus later events. Exactly one terminal semantic event belongs to a Run. Vercel `finish` or `[DONE]` ends a transport stream, not the business Run.

- **Retention:** raw provider deltas, hidden reasoning, unrestricted prompts, and unprojected tool payloads are not durable conversation history. Clear/export/retention operations act on the NEXIAM ledger and associated adapter identifiers under the approved policy.

### AD-18 — Manual operation and visible degradation remain complete [ADOPTED]

- **Binds:** provider outage, quota exhaustion, flag disablement, evaluation failure, scheduling, and all authoritative workflows
- **Prevents:** AI becoming a single point of failure or degraded state masquerading as success/empty data
- **Rule:** every AI-assisted workflow retains its ordinary page path. Xiam exposes only the canonical availability states `hidden`, `inquiry_only`, `assistant_available`, `assistant_active`, `degraded`, `quota_exhausted`, and `suspended`, each with a manual next action; AI failure never rolls back or blocks an otherwise valid domain workflow. The emergency stop is checked at every provider/tool/confirm boundary, blocks new work and uncommitted commands, revokes TaskGrants, requests best-effort cancellation of in-flight generation, and never labels an already committed command as cancelled. Reconciliation settles orphan usage reservations, stale Runs, executing proposals, failed outbox work, corpus deletion/reindex, and retention erasure with idempotent audit.

### AD-19 — Cross-page skills use revocable task grants

- **Binds:** skill start, navigation, mode changes, logout, policy publication, capability revocation, and pending proposals
- **Prevents:** a copied page pack becoming durable authority or navigation unpredictably cancelling/preserving privilege
- **Rule:** starting an earned multi-step skill from an eligible Assistant pack creates a persisted server-issued TaskGrant bound to actor/session, institution, surface, skill/version, allowed tool versions, scope/cardinality bounds, origin pack/version, context epoch, creation/expiry, and status. Later steps require the grant plus fresh Policy Gateway authorization and never inherit destination-page tools. Logout, session/scope change, mode demotion, suspension, emergency stop, capability revocation, or incompatible pack/skill publication revokes the grant and invalidates pending proposals; navigation alone may preserve it only within its original bounds.

### AD-20 — Domain rules are the canonical proposal authority

- **Binds:** domain invariants, eligibility, capacity/overlap checks, workflow state, proposal previews, prompts, skills, confirmation, and rule changes
- **Prevents:** prompt-only business rules, duplicated constraint logic, stale “valid” proposals, and a model certifying feasibility
- **Rule:** domain state, Actions/Queries, policies, and deterministic constraint/preflight evaluators own business truth. Every mutation-capable registry entry references a versioned `RuleDependencySet` of `RuleSetRef` entries and one canonical preflight that normalizes arguments, checks actor/scope/target versions and domain constraints, and returns typed `ConstraintEvidence`. Proposal persistence requires a pass or explicit confirmable result; confirmation reruns the same preflight and invalidates on rule/target drift. System prompts receive only a generated versioned rule digest and skill guidance; provider output is a candidate plan, never authority. A rule change updates the domain rule/action and tests first, rebuilds registry descriptors/page packs/skills/prompt digests, segments affected context epochs, and invalidates incompatible proposals/task grants. Capability/version changes are required only when the contract or semantics change.

- **Constraint evidence contract:** `RuleDependencySet` is an ordered canonical list of `(rule_key, rule_version, digest, compatibility_class)` entries plus one set digest. Versioned `ConstraintEvidence` contains preflight key/version, normalized-argument digest, target snapshot/version digest, the dependency set, ordered per-rule code/outcome/safe facts, assumptions, observed-at, actor/scope decision reference, overall outcome, expiry, and evidence digest. Outcomes are `pass`, `confirmable_warning`, `hard_fail`, or `indeterminate`; only registry-owned warning codes marked confirmable by domain policy may proceed, and neither prompts, users, nor ordinary admins can downgrade a hard fail or indeterminate result.
- **Shared evaluator and commit rule:** the proposal preflight and the authoritative Action invoke the same domain-owned evaluator path. At final execution, the command transaction/queue worker acquires domain-defined locks, resolves the active safety publication and current dependencies, reruns all commit-relevant rules, and commits only on a matching valid result. A post-confirm conflict is a typed non-commit outcome tied to the proposal; partial success is allowed only where AD-8 explicitly declares it.

### AD-21 — One Grounding Source Catalog governs every factual path [AMENDED 2026-09-20]

- **Binds:** public FAQs, setup requirements, institutional facts, separately governed policy/FAQ text, examination facts, released own-data, operational records, retrieval, citations, and future source classes
- **Prevents:** feature-local “RAG” silos, ad hoc embeddings, uncited answers, operational records silently becoming corpus documents, and provider stores becoming the system of record
- **Rule:** every source class has one immutable code-owned `GroundingSourceDefinition` with stable key/version, authority owner, source system, audience, institution/scope policy, allowed purposes/modes, classification, freshness/effective/revocation rules, retrieval strategy, projection, citation form, retention, and failure behavior. Duplicate definitions, missing authorization, or ambiguous routing fail build/publication.

- **Initial classes:** 8 fixed source classes: `public_faq`, `institution_requirement`, `institution_policy`, `admission_model_fact` (criteria, GPA cutoffs, subtest weighting, quota targets, prerequisite matrices), `scoring_evaluation_fact` (diagnostic findings, subtest item psychometrics, rubric evaluations), `examination_fact` (sessions, seating manifests, proctors), `actor_owned_record` (applicant's own data scoped to `InvocationContext->actor_id`), and `staff_operational_fact` (clearance, operational queues). FAQ and policy text remain separately governed and retrievable under their respective source classes; there is no `governed_document` or other independent PDF source class. New classes require an explicit definition and evidence contract; they do not require a new router.

- **Routing:** provider-bound factual acquisition enters an Assistant Tool Gateway read tool, which delegates only to `GroundingRouter.resolve(request, invocation_context)`. The router reuses the gateway's trusted context, Policy Gateway decision vocabulary, disclosure accounting, and safe projection boundary; it is an internal application service, never a parallel provider/tool entry. It may dispatch deterministic Queries, `KnowledgeIndexPort`, full-text, PostgreSQL vector/hybrid search, or an approved provider file-search adapter and returns `EvidenceBundle` records plus a grounding decision ID required by the Prompt/Data Firewall. Ordinary human UI reads continue through existing authorized Queries.

- **Laravel AI boundary:** v0.11.2 supplies `Embeddings`, a provider-facing `SimilaritySearch` Tool, and provider `FileSearch`. NEXIAM's PostgreSQL `KnowledgeIndexPort` adapter uses Laravel vector query APIs directly; `SimilaritySearch::usingModel()` is never the governed port or exposed unrestricted because it serializes model fields. Any model-facing retrieval Tool calls `GroundingRouter` and returns only validated `EvidenceBundle` projections. Provider vector stores remain opt-in and require destination, retention/deletion, residency, metadata-filter, revocation, and conformance approval.

- **Lifecycle:** structured facts inherit lifecycle/version from their authoritative domain records. Separately governed policy/FAQ text follows AD-25. Derived search artifacts are rebuildable projections with source locators and publication versions; revocation or fact change invalidates them and rehydration prevents stale release while asynchronous reindex completes.

### AD-22 — Safety publications and dependency invalidation are atomic

- **Binds:** rule releases, surface profiles, registry descriptors, page packs, skills, prompt digests, evaluators, frontend contract versions, runs, proposals, TaskGrants, caches, and queued workers
- **Prevents:** mixed rule artifacts, delayed invalidation preserving authority, and workers executing under a different rule set than the user confirmed
- **Rule:** an immutable `RulePublication` bundle references compatible surface-profile, Tool Catalog, page-pack, skill, `PromptSpec`, evaluator, and frontend-contract digests plus an indexed reverse-dependency set. A monotonic active pointer publishes the bundle atomically; mixed or unavailable bundles fail closed for proposal creation and confirmation. Runs record the publication version. Publication emits an idempotent outbox event; consumers invalidate affected proposals, TaskGrants, context epochs, cached descriptors, citations, and evaluations. The Policy Gateway and Proposal/Approval Ledger independently reject stale dependencies if event processing is delayed; reconciliation reports and repairs incomplete invalidation before affected authority can be used.

### AD-23 — Surface profiles are explicit isolation boundaries

- **Binds:** staff, applicant, proctor/session, knowledge-administration, operations, and break-glass shells; context epochs; page packs; disclosures; conversations; skills; and provider destinations
- **Prevents:** applicant-to-staff capability leakage, accidental prompt/history reuse between actor surfaces, URL-derived authority, and a universal component becoming a universal trust boundary
- **Rule:** every Xiam page load, turn, retrieval, tool request, proposal, and confirmation resolves exactly one immutable code-owned `SurfaceProfile` from authenticated server context before resolving the page pack. A profile pins allowed actor types, authentication class, base modes, context classes, tool/skill ceilings, disclosure, conversation partition, retention policy, destination policy, and emergency/manual fallback. Deny-on-ambiguity precedence uses matched server route plus trusted context: active break-glass, operations, knowledge administration, active proctor duty, authenticated applicant, then ordinary staff. Role strings and client URLs do not resolve the profile. Profiles may share presentation and domain Actions/Queries but never inherit another profile's packs, prompts, projections, history, consent, or TaskGrants. Unknown or conflicting resolution fails closed.

### AD-24 — The frontend consumes a typed projection, never AI authority [AMENDED 2026-09-20]

- **Binds:** universal dock mounting, navigation, context changes, streaming/reconnect, mode consent, usage display, citations, proposals, confirmation, cancellation, and degraded/manual recovery
- **Prevents:** URL/local-storage authority, stale streams crossing context boundaries, model-authored UI execution, duplicate confirmation, and a transport protocol becoming the audit model
- **Rule:** the server projects one versioned `XiamSessionView` containing surface/profile version, context epoch, page pack/publication version, effective availability/modes, disclosure, conversation cursor, active Run, usage/budget state, pending proposal summaries, and safe manual fallback intents. Local expansion/motion preferences may persist; local mode, URL-derived context, capability arrays, model text, and provider events are never authority.

- **Wire protocol:** browser streaming uses Vercel UI Message Stream v1 as a projection of validated NEXIAM semantic events. Custom `data-*` parts carry versioned citations, usage, proposal summaries, availability, and `UiIntent`s. Unknown/stale/duplicate parts are ignored; sequence gaps or epoch changes trigger an authoritative snapshot. `@ai-sdk/svelte` may be adopted only after a focused compatibility/accessibility/reconnect spike; the protocol, not that client package, is the boundary.

- **Commands and UI intents:** confirmation sends only proposal ID, decision, and idempotency identity. The client never submits command arguments, execution kind, capability/scope, or provider approval as authority. UI intents use registered route/panel/region keys and are revalidated before execution.

### AD-25 — Knowledge publication is governed, testable, and reversible

- **Binds:** knowledge-source create/upload/edit, extraction, validation, approval, publish, supersede, revoke, index/reindex, citation tests, retention, purge, and operator recovery
- **Prevents:** generic file CRUD becoming corpus authority, unreviewed text entering retrieval, same-person silent publication, stale citations surviving revocation, and deletion being reported before indexes/backups reconcile
- **Rule:** knowledge administration uses typed audited commands over a legal version lifecycle: `draft → extracting → review_required → approved → indexing → active`, with terminal or corrective `rejected`, `superseded`, `revoked`, `index_failed`, `deletion_pending`, and `deleted` outcomes. New files enter private quarantine; content-type sniffing, size/page limits, malware/content checks, and a sandboxed no-network/no-credential parser worker must pass before an immutable extraction artifact exists. Source ownership, approver authority, audience/purpose/data classification, checksum, effective dates, extraction artifact, and retention policy are mandatory. Approval records an RFC 8785 canonical, domain-separated SHA-256 `KnowledgePublicationDigest` over source/version metadata, content checksum, extraction digest, classification, audience, purpose, effective fields, index profile, and required query/citation/refusal fixtures; any bound change invalidates approval. The active index admits only approved effective versions whose extraction and citation fixtures pass; publish, supersede, revoke, and purge require risk-appropriate confirmation and separation of duties where policy requires it. Revocation denies retrieval synchronously before asynchronous cache/index deletion. Every transition exposes status, failure, retry/reconcile, audit correlation, and a deterministic test-query/citation snapshot; ordinary operational records remain Queries and never enter this lifecycle merely because Nexi can discuss them.
- **Current cut boundary:** AD-25 remains the source/version governance contract for separately governed policy/FAQ text; it does not mean a PDF parser, conversion pipeline, or independent PDF source/index/citation/readiness/publication path is delivered. An optional PDF candidate-input aid for an editable FAQ draft is unimplemented and requires a separate approval gate, including a privacy/retention decision. If later approved, the PDF may only be untrusted input to an editable draft and never an independent or publishable source.

### AD-26 — Queue, storage, stream projection, and recovery topology are pinned [AMENDED 2026-09-20]

- **Binds:** turn submission, provider execution, browser streaming, reconnect, queue workers, scheduler reconciliation, PostgreSQL state, private knowledge storage, index rebuild, backup/restore, and emergency enablement
- **Prevents:** provider calls tied to browser connections, raw provider streams bypassing policy, per-run cursors breaking conversation replay, accidental infrastructure, derived indexes becoming authority, and restore re-enabling stale knowledge
- **Rule:** the modular monolith uses the existing Laravel app, PostgreSQL, database-backed queue/cache, private storage, queue worker, and scheduler. Turn submission persists one Run and enqueues an idempotent worker. The worker calls `AiGateway`, passes output through AD-11, and appends canonical semantic events with an atomic conversation cursor. A reauthorized stream projector emits Vercel UI Message Stream v1 with heartbeats, bounded connection/runtime, terminal closure, and snapshot fallback; no provider byte stream or database transaction remains attached to the browser.

- **Infrastructure restraint:** Echo, Redis, WebSockets, external workflow engines, and internal MCP are not required. Database jobs also own extraction, indexing, invalidation, usage settlement, retention erasure, and reconciliation. Scheduler jobs repair stale runs, usage reservations, executing proposals, publication invalidation, and derived indexes. Backup manifests cover PostgreSQL and private source artifacts; AI stays disabled after restore until migrations, reconciliation, source eligibility, and index rebuild checks pass.

## Consistency Conventions

| Concern | Convention |
| --- | --- |
| Capability keys | Domain-oriented dot keys such as `exams.sessions.list.v1` and `exams.assignments.batch_propose.v1`; Laravel route names are never tool keys. |
| Page-pack keys | Stable page identity plus version, such as `exams.sessions.show@1`; resolved server-side from the matched route/page contract. |
| Skill keys | Outcome-oriented names plus version, such as `schedule.accepted_applicants@1`; never named after prompts or providers. |
| Envelopes | Every turn/run/tool/proposal carries UUID, actor reference, mode, pack/skill version, correlation ID, timestamps, and typed status/failure. |
| Data formats | UTC ISO-8601 instants, opaque public IDs, explicit versions for mutable targets, JSON Schema-compatible inputs/outputs. |
| Contract schemas | Code-owned JSON Schema Draft 2020-12 subset; strict unknown-field rejection, no implicit coercion/defaults, stable error paths, canonical fixtures. |
| Rule authority | Domain policies/constraints/preflight evaluators are canonical; `RuleSetRef` and `ConstraintEvidence` are versioned projections used by proposals and prompts. |
| Proposal validity | Candidate output → canonical preflight/evidence → persisted exact proposal → fresh preflight at confirmation; rule/target drift invalidates. |
| Rule dependencies | Ordered `(rule_key, rule_version, digest, compatibility_class)` entries plus a canonical set digest; proposal/run/publication binds the exact set. |
| Rule publication | Immutable `RulePublication` bundle and monotonic active pointer; mixed artifact versions fail closed. |
| Grounding sources | One catalog routes public FAQs, institutional facts, separately governed policy/FAQ text, examination facts, owned records, and operational facts; no feature invents a parallel retrieval path. |
| Grounding routing | All provider-bound factual retrieval crosses `GroundingRouter` and carries a purpose, source decision, scope decision, and `EvidenceBundle` before Prompt/Data Firewall release. |
| Surface profiles | One code-owned profile per authenticated shell/trust boundary; shared UI never implies shared packs, history, or authority. |
| Frontend session | `XiamSessionView` plus Vercel UI Message Stream v1 projection and versioned `UiIntent` unions; client storage and URL parsing are non-authoritative. |
| Knowledge publication | Typed source-version lifecycle with owner/approver, extraction/citation evidence, synchronous revocation denial, and asynchronous reconciliation. |
| Availability | Canonical enum only: `hidden`, `inquiry_only`, `assistant_available`, `assistant_active`, `degraded`, `quota_exhausted`, `suspended`. |
| Protected reads | Per-call invocation grant plus cumulative epoch/TaskGrant/run disclosure budget; overlapping reads cannot enumerate around limits. |
| Streaming | Queued Run worker → output firewall/assembler → conversation-cursor semantic event store → Vercel UI Message Stream v1 projector → snapshot recovery. |
| Recovery | PostgreSQL + private-storage backup manifest; derived index rebuild; AI remains disabled until restore/reindex/reconciliation verification. |
| Execution context | Immutable server-resolved `InvocationContext` (`human_http`, `nexi_read`, `nexi_confirm`, `system_job`); caller snapshots are never trusted. |
| Mutations | Human controller or confirmed proposal → domain Action → one authoritative transaction → audit/outbox → typed result. |
| Reads | Scope resolver → field-allowlisted Query/projection → freshness/classification metadata → typed result. |
| Provider calls | After policy, budget reservation, context projection, and privacy firewall; never inside an authoritative domain transaction. |
| Errors | Versioned envelope: stable machine code/category, safe message key, correlation ID, retriable flag, retry/reset instant, manual fallback intent, sanitized details; categories include denied, invalid, conflict, stale, approval_required, quota_exhausted, degraded, provider_failed, unsupported, refused, and cancellation states. |
| Logging | Correlation/operation metadata and redacted classifications; no credentials, raw sensitive payloads, hidden reasoning, or unrestricted prompt dumps. |
| Configuration | Environment emergency stop; database-backed approved policy/quotas; code-owned registry/page packs/skills/prompts. |

## Stack

| Name | Version |
| --- | --- |
| PHP | 8.4 |
| Laravel Framework | 13.24.0 installed |
| Inertia Laravel | 3.2.1 installed |
| Svelte | 5.51+ (repository constraint) |
| Inertia Svelte | 3.6.1 installed |
| TypeScript | 5.9.3 installed |
| PostgreSQL | 16 |
| Laravel AI | 0.11.2 installed and pinned by Composer |
| Vercel AI SDK / `@ai-sdk/svelte` | Not installed; protocol/client spike required. Registry evidence: `ai` 7.0.107 and `@ai-sdk/svelte` 5.0.107 on 2026-09-20. |
| pgvector | Not installed in the current plain `postgres:16-alpine` Compose service; separate runtime/extension gate required before vector migrations. |

## Structural Seed

```text
system/app/
  <Domain>/
    Actions/                       # authoritative writes, transactions, audit, outbox
    Queries/                       # authorized read projections
    Rules/                         # canonical constraints and preflight evaluators
  Application/
    Authorization/                # GF-21 decisions, resource scope, protected-read grants
    AssistantTools/               # AI-only catalog, gateway, typed inputs, safe projections
  Ai/
    Contracts/                    # AiGateway, KnowledgeIndexPort, Run/Event DTOs
    Context/                      # immutable InvocationContext, epochs, page packs
    Conversation/                 # Turn/Run lifecycle and semantic event store
    Proposals/                    # exact-action ledger, confirmation, receipts
    Orchestration/                # bounded turn loop
    Skills/                       # only earned multi-step workflows and TaskGrants
    Grounding/                    # source catalog, GroundingRouter, EvidenceBundle
    Adapters/LaravelAi/           # only laravel/ai and provider-facing code
    Transport/Vercel/             # semantic-event → UI Message Stream v1 projection
  Http/Controllers/Xiam/          # thin turn/snapshot/stream/confirm adapters

system/resources/js/
  Components/kit/Xiam/            # universal dock and typed part rendering
  stores/xiam/                    # session, stream, proposal, reconnect state
  lib/xiam-intents/               # fixed client handlers for declarative UI intents
  types/xiam-session.ts           # checked session, proposal, usage, and custom data parts
```

```mermaid
stateDiagram-v2
    [*] --> Hidden
    Hidden --> Inquiry: policy permits / new epoch
    Inquiry --> AssistantPending: action intent detected
    AssistantPending --> Assistant: user explicitly confirms mode change
    AssistantPending --> Inquiry: user declines
    Assistant --> AwaitingConfirmation: mutation proposal
    AwaitingConfirmation --> Assistant: reject / expire / drift
    AwaitingConfirmation --> Executing: confirmed + reauthorized
    Executing --> Assistant: committed result / typed conflict
    Assistant --> Inquiry: page or policy narrows
    Inquiry --> Degraded: provider or budget unavailable
    Assistant --> Degraded: provider or budget unavailable
    Degraded --> Inquiry: service restored
    Degraded --> Hidden: policy disables
```

## Capability → Architecture Map

| Capability / Area | Lives in | Governed by |
| --- | --- | --- |
| Universal Xiam shell | Svelte Xiam component + store | AD-3, AD-4, AD-9, AD-18 |
| Staff/applicant/proctor/admin isolation | Surface profiles + server resolver | AD-4, AD-10, AD-23 |
| Frontend session/stream protocol | XiamSessionView + Vercel UI stream projection + snapshot recovery | AD-9, AD-17, AD-24 |
| Inquiry | Orchestrator + GroundingRouter across authorized source classes | AD-4, AD-10–AD-12, AD-21 |
| Page Assistant | Page packs + Assistant Tool Catalog | AD-1–AD-4 |
| Multi-step skills | Earned skill FSMs + TaskGrants + bounded orchestrator | AD-5–AD-8, AD-19 |
| Assistant mutations | Propose tool + durable Proposal/Approval Ledger + domain Action | AD-1, AD-7, AD-8 |
| Proposal validity | Domain rule sets/preflight + ConstraintEvidence | AD-20 |
| Rule publication/invalidation | Atomic RulePublication + reverse dependencies + outbox/reconciliation | AD-18, AD-20, AD-22 |
| Scheduling assistant | Examination Queries/Actions + scheduling skill only if multi-step | AD-5–AD-8, AD-18 |
| Provider/SDK | `AiGateway` + Laravel AI adapter | AD-13, AD-14 |
| Usage/admin | Effective policy + ledger/reservations + admin Actions | AD-15, AD-16 |
| Conversation/audit | NEXIAM Conversation/Turn/Run/event/proposal ledgers | AD-7, AD-15, AD-17 |
| Grounded retrieval/citations | GroundingRouter + deterministic Queries + KnowledgeIndexPort | AD-10–AD-12, AD-21 |
| Grounding source governance | GroundingSourceCatalog + route selection + lifecycle metadata | AD-12, AD-21 |
| Evidence bundles | Purpose/scope/freshness-bound factual support for generation | AD-10–AD-12, AD-21 |
| Policy/FAQ source administration | Typed source-version Actions + extraction/index/citation evidence | AD-16, AD-21, AD-25 |
| Transport/worker/recovery | Database queue + semantic event store + Vercel projector + scheduler + backup manifest | AD-11, AD-17, AD-18, AD-26 |

## Deferred

- **Svelte AI client:** evaluate `@ai-sdk/svelte` against the existing Svelte 5 dock for custom data parts, abort, reconnect, accessibility, and bundle cost. The server protocol remains stable whether the package is adopted or not.
- **Provider and model:** decide through ADR after privacy, retention/ZDR, region, cost, latency, tool/structured-output, and evaluation evidence; revisit before live provider OpenSpec.
- **Semantic index:** full-text is available first. Before vector use, choose and pin a pgvector-capable PostgreSQL 16 runtime, verify extension-creation privileges and backup/restore, add the extension migration, then benchmark full-text plus pgvector hybrid for approved document/fact projections. Provider-hosted vector stores remain opt-in adapters, never default authority.
- **Publication storage/reconciliation:** choose exact tables, active-pointer rollout, outbox consumers, cache invalidation, and operator repair mechanics in the grounding/publication OpenSpecs; the atomic bundle and fail-closed contract bind now.
- **Conversation retention/export:** privacy owner must approve duration, clear/export semantics, backup copies, and incident access before pilot.
- **Exact quotas and loop limits:** set from provider pricing, concurrency tests, and pilot usage; central limits are mandatory but values are operational policy.
- **Rule DSL/rules engine:** deferred. The initial source of truth remains code-owned domain policies/constraints and preflight evaluators; introduce a declarative rules product only when a concrete requirement justifies its own governance and conformance model.
- **Applicant live promotion:** the separate profile/pack/threat boundary is decided by AD-23; provider-backed policy/own-data Inquiry and any applicant Assistant commands remain separately gated implementation cuts.
- **Voice, file attachments, web search/fetch, external MCP, sub-agents, and arbitrary connectors:** excluded until separate need, threat model, and OpenSpec.
- **Cross-provider failover:** excluded until equivalent provider handling and deterministic regression evidence exist.
