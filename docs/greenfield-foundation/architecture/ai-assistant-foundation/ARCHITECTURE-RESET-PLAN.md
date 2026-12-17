---
name: 'Xiam AI Assistant Architecture Reset Plan'
type: implementation-plan
status: proposed
date: '2026-09-20'
architecture: 'ARCHITECTURE-SPINE.md'
mode: fast-path
purpose: implementation-ready
---

# Xiam AI Assistant Architecture Reset Plan

## 1. Decision

Use a **hexagonal modular monolith with a deep Action/Query core and a replaceable Assistant Tool Gateway**.

Keep the security and durability work already earned: GF-21 authorization, resource scope, domain Actions/Queries, exact-action proposals, audit/outbox, Conversation/Run state, TaskGrants for real workflows, usage reservations, emergency stop, and knowledge governance.

Remove the accidental second application framework around those pieces. Human controllers remain standard Laravel adapters. Only Xiam crosses the Assistant Tool Gateway. Laravel AI and the Vercel UI protocol remain replaceable edge adapters.

## 2. Non-negotiable execution model

```text
Human request
  → FormRequest
  → policy / CapabilityAuthorizer with resource scope
  → domain Action or Query
  → transaction + audit/outbox

Xiam read / grounded inquiry
  → authenticated Turn / Run
  → server-resolved InvocationContext
  → Assistant Tool Gateway
  → strict tool input validation
  → policy / CapabilityAuthorizer with resource scope
  → GroundingRouter
  → declared deterministic/full-text/vector/file-search retriever
  → canonical semantic event
  → Vercel UI stream projection

Xiam mutation
  → propose tool
  → domain preflight
  → durable exact-action proposal
  → human confirm endpoint
  → atomic proposal claim + idempotency
  → fresh context/authz/scope/preflight
  → same domain Action used by human UI
  → receipt + audit/outbox + semantic event
```


**Naming decision:** the chatbot is **Xiam**. `Nexi*` below denotes current code that must be migrated. The target public route, UI, component, type, config, event, and PHP namespace names use `Xiam*`; the cutover keeps no permanent `Nexi` alias.

**Grounding decision:** RAG means retrieval-augmented generation, not “search the knowledge-source table.” Xiam grounds answers through the source and strategy appropriate to purpose: deterministic domain Queries for current structured facts, exact/full-text search for precise text, vector/hybrid retrieval for semantic corpora, and approved provider file search only where its privacy/lifecycle contract is acceptable.
A provider, browser, SDK approval, page pack, prompt, or TaskGrant can narrow available work. None can grant a missing GF-21 capability, resource scope, or domain permission.

## 3. Current implementation disposition

| Current artifact | Disposition | Target responsibility |
| --- | --- | --- |
| Domain `Actions/*` and `Queries/*` | **Keep** | Single implementation of use cases and business behavior. |
| `CapabilityAuthorizer` | **Keep and deepen** | Capability plus institution/office/cycle/program/resource-scope decision; return auditable decision references. |
| `CapabilityKernel` | **Replace in place, then rename** | Narrow AI-only `AssistantToolGateway`; no human-controller mandate. |
| `CapabilityRegistry` / `CapabilityDefinition` | **Slim and rename** | AI-only `AssistantToolCatalog` / `ToolDefinition`; read/propose only. |
| `CapabilityInvocationRequest` | **Replace** | Untrusted tool request plus immutable server-resolved `InvocationContext`; never mix hints and authority. |
| `CapabilityInputValidator` | **Replace** | Laravel Validator plus typed DTO construction; reject unknown/nested/type/coercion errors. |
| `SkillToolInvoker` | **Split** | Read invocation and proposal creation; remove client-selected `execute`. |
| Human controllers currently using `CapabilityKernel` | **Migrate off** | FormRequest + policy/CapabilityAuthorizer + existing Query/Action, consistent with other controllers. |
| `NexiProposal` / `ProposalService` | **Keep and harden** | Durable exact-action ledger, atomic claim, fresh checks, idempotent receipt. |
| `SkillEngine` / TaskGrants | **Keep selectively** | Only multi-step/cross-page workflows; cursor belongs to each skill definition. |
| `AiGateway` / fake gateway | **Keep** | Framework-neutral provider port and deterministic test adapter. |
| Laravel AI adapter | **Keep and complete** | Installed v0.11.2 edge adapter; no SDK type or authority crosses inward. |
| `NexiConversation`, Turn, Run | **Keep** | Canonical ownership and lifecycle. SDK/provider history is metadata only. |
| `RunEventAppender` / `nexi_run_events` | **Migrate** | Atomic conversation-wide cursor; optional per-run ordinal. |
| Snapshot/SSE controllers | **Refactor** | Read canonical state/events and project Vercel UI Message Stream v1. |
| Page packs / Surface Profiles | **Keep** | Relevance, presentation, privacy, and isolation ceilings; not grants. |
| Knowledge source registry/router | **Generalize** | `GroundingSourceCatalog` + `GroundingRouter` across the eight fixed classes: `public_faq`, `institution_requirement`, `institution_policy`, `admission_model_fact`, `scoring_evaluation_fact`, `examination_fact`, `actor_owned_record`, and `staff_operational_fact`. FAQ and policy text remain separately governed/retrievable; no independent PDF source class is included. |
| Laravel AI native approvals | **Adapter-only** | Optional pause/render signal; never domain authorization or commit path. |
| `@ai-sdk/svelte` | **Spike before adoption** | Optional client implementation of the stable Vercel protocol boundary. |
| Internal MCP | **Do not add** | Use MCP only for a later explicit external interoperability requirement. |

## 4. OpenSpec gate

No implementation begins from this plan alone.

The repository currently contains multiple unarchived OpenSpec changes while the greenfield contract says there must be one active change. Resolve that governance conflict first. Then activate one dedicated AI architecture change, suggested key:
`xiam-assistant-architecture-reset`

Before activation, `docs/project-context.md` and `docs/GREENFIELD-MASTER-REFERENCE.md` must reflect this architecture and the installed Laravel AI adapter baseline; that reconciliation is now recorded on 2026-09-20. The OpenSpec proposal/design/spec/tasks/HANDOFF must trace every task and acceptance artifact through this matrix:

| Cut | Governing decisions |
| --- | --- |
| Cut 0 — containment | AD-1–AD-7, AD-10, AD-15, AD-17–AD-20, AD-23 |
| Cut 1 — deep seams | AD-1–AD-6, AD-9–AD-13, AD-20–AD-23 |
| Cut 2 — approval ledger | AD-4, AD-6–AD-8, AD-18, AD-20, AD-22 |
| Cut 3 — Run/Event ownership | AD-11, AD-15, AD-17, AD-18, AD-23, AD-24, AD-26 |
| Cut 4 — grounding | AD-3, AD-4, AD-6, AD-10–AD-12, AD-15, AD-18, AD-21–AD-23, AD-25 |
| Cut 5 — SDK/stream adapters | AD-9–AD-15, AD-17, AD-18, AD-21, AD-24, AD-26 |
| Cut 6 — Xiam cutover | AD-1–AD-3, AD-17–AD-19, AD-22–AD-26 |
| Cut 7 — vertical expansion | all applicable ADs; each capability's story names its subset explicitly |

Do not mix unrelated OMR/exam work into this OpenSpec. Each cut must finish and pass before the next expands the surface.

## 5. Cut 0 — Contain known authority and replay defects

This is the first implementation cut. No renames or UI-library work precede it.

### 5.1 Block caller-selected execution

**Targets**

- `system/app/Ai/Skills/SkillToolInvoker.php`
- `system/app/Application/Capabilities/CapabilityKernel.php`
- `system/app/Application/Capabilities/CapabilityInvocationRequest.php`
- `/nexi/skills/invoke`, `/nexi/skills/start`, and `/nexi/turns` request/controller paths

**Change**

- Remove `execute` and command-kind selection from client/tool input.
- Reject every provider/browser attempt to dispatch a command through the tool endpoint.
- Permit only catalog-owned `read` or `propose` definitions.
- Add server-minted confirmation provenance that cannot be constructed from request fields.
- On each Inertia page response, issue a short-lived server-minted `PageContextBinding` in `XiamSessionView`, bound to actor, authenticated session, surface, canonical source route name/parameters digest, page-pack key/version, publication, context epoch, and expiry.
- At current `/nexi/turns`, `/nexi/skills/start`, and tool ingress, verify the binding signature/reference, actor/session, epoch, publication, expiry, and current source-route/pack eligibility; the transport route itself is never treated as page identity. Resolve mode from the server consent record bound to that context. Cut 6 renames these guarded routes to `/xiam/*` without changing the invariant.
- Permit skill start only when the verified source page pack declares the skill and current policy authorizes it.

**Acceptance**

- A crafted `execute: true`, command kind, command capability ID, or confirmation provenance cannot invoke a domain mutation.
- Crafted `mode`, `page_pack_key`, `surface`, `skill_key`, consent fields, or page-context binding cannot activate Assistant or mint a TaskGrant outside the trusted page decision; stale, cross-user, cross-session, cross-tab/epoch, wrong-publication, and source-route-drift bindings fail closed and return a fresh-session/snapshot instruction.
- A valid read still works.
- A valid propose call persists a proposal but does not mutate domain state.

### 5.2 Enforce strict input contracts

**Targets**

- `CapabilityInputValidator`
- capability/tool schemas and fixtures

**Change**

- Validate object shape, required fields, unknown fields, nested objects/arrays, scalar types, enums, formats, bounds, and nullability.
- Disable implicit coercion and defaults at dispatch.
- Construct a typed input DTO before invoking a Query or proposal preflight.

**Acceptance**

- Strings such as `"false"`, `"0"`, malformed IDs, unknown nested fields, and wrong collection members fail with stable error paths.
- Domain Actions still repeat commit-critical invariant validation.

### 5.3 Resolve resource scope at the gateway

**Targets**

- `CapabilityKernel`
- `CapabilityAuthorizer`
- each existing AI-exposed definition

**Change**

- Require a code-owned scope resolver per protected tool.
- Resolve institution/office/cycle/program/aggregate from authenticated context and authoritative records, not arguments alone.
- Pass the resource tuple into `CapabilityAuthorizer` and persist its decision reference.

**Acceptance**

- Same capability, wrong institution/office/cycle/program/owner: denied before Query/Action invocation.
- Caller-supplied resource IDs cannot widen scope.

### 5.4 Make proposal confirmation atomic and idempotent

**Targets**

- `system/app/Ai/Proposals/ProposalService.php`
- `NexiProposal` persistence and migrations
- confirmation controller/request

**Change**

- First replace confirmation's current `execute=true`/`CapabilityKernel` dispatch with a non-provider-visible command resolver that maps the proposal's pinned command to the ordinary Action; only then remove command definitions from the provider-facing catalog.
- Retain the confirmation idempotency key and create one stable execution identity.
- Lock or compare-and-swap `pending → executing` before invocation.
- Bind actor, scope, context epoch, surface, consent/TaskGrant identity, command, normalized arguments, target versions, rule evidence, publication, expiry, execution identity, and digest.
- Rerun authorization, mode/consent, scope, emergency stop, target-version checks, and preflight after claim and immediately before commit.
- In the Action transaction, use the execution identity in the command-idempotency ledger and atomically commit domain state, audit, outbox, and command receipt. Proposal finalization reads that receipt; reconciliation distinguishes not-committed, committed, and indeterminate crash states without re-executing.
- Greenfield pre-production cutover: because the system has zero live production users, do not allocate effort to preserving legacy terminal proposal records, backfilling historical dual-cursors, or writing migration shims. Drop/recreate clean `xiam_*` schemas directly.
- Permit confirmation only for a proposal recreated under the active publication with the complete new digest.

**Acceptance**

- Two concurrent confirms produce one Action execution and one receipt.
- Same key/same proposal replays the receipt; same key/different proposal conflicts.
- Expired, drifted, revoked, wrong-owner, or wrong-scope proposals cannot commit.
- Mode demotion, consent expiry/revocation, context-epoch or surface change, TaskGrant revocation, or incompatible publication invalidates the unexecuted proposal.
- Crash before Action commit retries safely; crash after commit replays the command receipt and finalizes without a second mutation.
- No pre-reset `proposed` row can transition to `executing`; historical terminal rows remain queryable for audit.

### 5.5 Repair event ordering and skill cursor ownership

**Targets**

- `RunEventAppender`
- `nexi_run_events` schema/model
- snapshot/stream queries
- `SkillEngine` and skill definitions

**Change**

- Add and atomically allocate a unique monotonic cursor per conversation; retain old per-run `seq` as a diagnostic ordinal.
- In the same deployment, bump/segment the context epoch of every open conversation so old cursor tokens force a snapshot; deterministically backfill retained events in `(created_at, run_id, seq, id)` order, initialize the allocator from the maximum, verify row counts/uniqueness, and only then switch snapshot/stream readers.
- Make each skill restore and validate its own cursor type; remove exam-specific cursor assumptions from generic orchestration.

**Acceptance**

- Events from consecutive/concurrent Runs replay once in conversation order with no missed cursor values.
- Snapshot plus `after=<cursor>` yields complete non-duplicated state.
- Applicant and exam skills resume only their own legal cursor types.

### 5.6 Cut 0 verification gate

Required focused evidence:

- malicious tool invocation tests;
- forged mode/page-pack/skill-start tests;
- cross-scope authorization tests;
- scalar/nested schema rejection tests;
- concurrent proposal confirmation test;
- idempotent receipt replay/conflict tests;
- multi-Run conversation replay test;
- cross-skill cursor restoration test.

Run from `system/` through Compose:

```bash
docker compose exec -T app php artisan test --compact <focused-test-files>
docker compose exec -T app vendor/bin/pint --dirty --format agent
```

Do not continue while any direct command path, scope omission, duplicate confirmation, or replay gap remains.

## 6. Cut 1 — Establish the deep module seams

### 6.1 Introduce the target contracts

- `ConnectorCatalog` — deployment-owned allowlist of approved provider drivers (Anthropic, OpenAI, Gemini, Local-Ollama). Arbitrary user-supplied URLs, custom proxy headers, and loopback/private IP targets are strictly prohibited to prevent SSRF and cloud metadata exfiltration. Local endpoints require server-pinned environment configuration and DNS-rebinding protection.
- `SecretVault` — write-only credentials interface. Encrypted keys are never returned in Inertia props, API responses, log contexts, or error boundaries (masked as `••••••••`).

### 6.1 Introduce the target contracts

Create or reshape these concepts inside existing folders; do not create another top-level architecture:

- `InvocationContext` — immutable trusted actor/surface/purpose/provenance/publication context.
- `AssistantToolDefinition` — AI-only read/propose metadata.
- `AssistantToolCatalog` — immutable lookup and publication version.
- `AssistantToolGateway` — validate → authorize/scope → invoke Query or proposal preflight → project/evidence.
- `PolicyDecision` — allow/deny, capability, resource scope, reason, decision reference, policy/publication version.
- `ToolResult` — safe typed result or stable error; no raw model/ORM payload.

### 6.2 Migrate callers in this order

1. Create a knowledge catalog Query and explicit knowledge lifecycle Actions for create/extract, approve, publish, and revoke. Move authorization/scope, legal transitions, idempotency, audit/outbox, and transaction ownership into those use cases; `KnowledgeLifecycle` becomes an internal domain service callable only by the Actions.
2. Migrate `KnowledgeSourceController` index/create/approve/publish/revoke and the separately governed policy/FAQ text grounding adapters to those Query/Actions; remove controller/gateway access to CapabilityKernel, Eloquent source queries, and direct lifecycle entry points.
3. Grounding reads for the separately governed `public_faq` and `institution_policy` text sources.
4. Setup requirements/institutional-facts Query and Grounding Source Definition.
5. Setup-dashboard AI read.
6. Exam-session read/propose tools and examination-fact source.
7. Applicant owned-record read/propose tools.
8. Skill engine tool invocation.
9. Proposal confirmation path.

For each tool, prove parity before removing its old definition/handler path.

Knowledge migration parity must cover list projections, create/extract, approve, publish, revoke, separation of duties, lifecycle conflicts, idempotent replay, audit/outbox evidence, and grounded retrieval eligibility before old handlers are removed.

### 6.3 Remove human controllers from the gateway

The two current human controllers that call `CapabilityKernel` migrate to the established Laravel pattern used elsewhere:

```text
FormRequest → policy/CapabilityAuthorizer → Query/Action → Inertia response
```

No new HTTP endpoint may call the Assistant Tool Gateway unless it is a Xiam transport endpoint.

### 6.4 Cut 1 exit gate

- No human page controller depends on `AssistantToolGateway`.
- No Xiam tool directly calls a controller, route, model, SQL statement, or domain command.
- Knowledge human/controller and Xiam paths converge on the same catalog Query and lifecycle Actions; old registry handlers, direct `KnowledgeLifecycle` controller entry points, and controller/adapter Eloquent queries are deleted.
- Every exposed tool is read/propose and has strict input, scope resolver, required capability, projection, risk, and fixtures.
- Old kernel/registry names and compatibility shims are deleted after all callers migrate.
- Architecture tests enforce dependency direction.

## 7. Cut 2 — Complete the durable proposal/approval module

### Deliverables

- Proposal aggregate with legal transitions and optimistic version.
- Canonical proposal serializer/digest.
- Approval decision and execution receipt records.
- Proposal creation service driven by domain preflight.
- Confirmation service with atomic claim and final Action invocation.
- Reconciliation command for stale `executing` proposals.
- Typed UI projection for pending, executed, rejected, expired, invalidated, conflicted, and failed outcomes.

### Explicit non-goals

- Do not use Laravel AI `Approvable` as the command boundary.
- Do not let the browser resubmit proposal arguments.
- Do not keep a generic “execute arbitrary capability” endpoint.

### Exit gate

A complete propose→inspect→confirm→commit→receipt flow works with the fake gateway and with no provider. Provider unavailability never blocks the ordinary human page path or confirmation of an already durable proposal when policy permits it.

## 8. Cut 3 — Normalize Conversation/Run/Event ownership

### Schema and lifecycle

- Consume the conversation-wide cursor migrated in Cut 0; Cut 3 does not introduce a second cursor or reinterpret old `seq`.
- Define legal Run statuses and exactly one terminal semantic event.
- Transition a Run to terminal state, append its one terminal event, and settle/release usage in one row-locked/CAS transaction with an idempotent terminal identity and database uniqueness.
- Keep final safe assistant messages, proposal/citation/usage/status/error events, and audit references.
- Do not retain hidden reasoning or unrestricted provider/tool payloads; give validated text chunks bounded retention or compaction after the final message is committed.

### Recovery contract

- Snapshot returns the authoritative session view at cursor `N`.
- Stream starts strictly after `N`.
- Gap, stale epoch, source revocation, or profile mismatch forces a new snapshot.
- `[DONE]` closes transport only; Run completion comes from canonical state.

### Exit gate

Concurrent Runs cannot allocate duplicate cursors. Reconnect after any event boundary produces the same final session projection as an uninterrupted stream. Crash/retry at each terminal-transition boundary yields one terminal event, one terminal Run state, and one usage settlement.

## 9. Cut 4 — Unify purpose-grounded retrieval and module augmentation

This cut moves grounding ahead of live-provider and browser promotion so Xiam has one factual authority before real generation is enabled.

### 9.1 Define the grounding contracts

Keep one deep retrieval seam:

- `GroundingSourceDefinition` — source class, authority, scope, purpose/mode eligibility, classification, freshness/effective rules, strategy, projection, citation, retention, and failure behavior.
- `GroundingRequest` — trusted purpose, question, actor/surface/context epoch, eligible source classes, freshness, destination, and cardinality/field limits.
- `GroundingPlan` — server-selected retrievers and limits; the model may suggest intent/search text but cannot add a source or widen scope.
- `GroundingRetriever` — adapter contract for deterministic Query, exact/full-text, PostgreSQL vector/hybrid, or approved provider file search.
- `EvidenceBundle` — normalized current facts/excerpts with stable fact IDs, authority locator, source version/as-of time, authorization decision, classification, method, citation, and typed no-support reason.
- `GroundedResponse` — ordered structured answer segments. Each factual segment carries one or more `fact_ids`; non-factual connective/UX text is explicitly marked. Deterministic validation rejects unknown/inactive/out-of-scope fact IDs before release.

Do not create a generic knowledge graph, rules DSL, or ETL platform. Add only retrievers required by real source classes.

### 9.2 Initial source taxonomy

| Source class | Authoritative source | Default retrieval | Typical purpose | Citation/freshness |
| --- | --- | --- | --- | --- |
| `public_faq` | approved FAQ records/pages | exact/full-text, optional semantic | public explanation/navigation | public URL/FAQ version |
| `institution_requirement` | setup requirements and space configuration tables | deterministic Query; optional locator-only semantic index | explain/compare requirements & spaces | record/version/as-of |
| `institution_policy` | approved policy source versions | full-text + vector hybrid | explain policy/eligibility rules | document/version/exact span |
| `admission_model_fact` | admission models, programs, criteria, and quotas | authorized deterministic Query | explain criteria, cutoffs, quotas, and advising pool | model/version/as-of |
| `scoring_evaluation_fact` | OMR scoring results, diagnostic reports, subtest stats | authorized deterministic Query | explain diagnostic findings, psychometrics, rubrics | report/version/as-of |
| `examination_fact` | examination/session/assignment domain tables | authorized deterministic Query | status, schedule, room allocation, proctor staffing | aggregate ID/version/as-of |
| `actor_owned_record` | applicant/user-owned domain records | owner-scoped deterministic Query (`InvocationContext->actor_id`) | “my” status, own schedule, own test results | safe record reference/as-of |
| `staff_operational_fact` | scoped operational projections (clearance, review) | authorized role-scoped deterministic Query | staff triage/planning, clearance desk | decision reference/as-of |

The table defines the eight fixed source classes. Separately governed FAQ and policy text remain retrievable through `public_faq` and `institution_policy`; PDF is not an independent source. No PDF ingestion/conversion, indexing, citation, readiness, or publication pipeline is implemented or included. An optional PDF candidate-input aid for an editable FAQ draft is future-gated separately, requires approval plus a privacy/retention decision, and may only supply untrusted draft input.

Structured truth is never bulk-copied into embeddings as primary authority. Semantic discovery indexes only minimum versioned projections and source locators, then rehydrates the live authoritative record before release.

### 9.3 Purpose and mode policy

| Purpose | Inquiry mode | Assistant mode |
| --- | --- | --- |
| explain / answer / compare | grounded reads | grounded reads |
| navigate / locate workflow | grounded reads + safe UI intent | grounded reads + safe UI intent |
| inspect own/current state | authorized deterministic Query | authorized deterministic Query |
| plan a change | explain constraints only | grounded read + propose tool |
| mutate state | unavailable | durable proposal → explicit confirmation → Action |
| multi-step operational task | unavailable | earned Skill + TaskGrant + read/propose tools |

Mode changes the operation ceiling, not the source of truth. Inquiry is not document search; Assistant gets no second retrieval path.

### 9.4 Module-augmentation meta-plan

For each domain module: inventory user intents; classify authoritative facts; define purpose; reuse/add authorized Queries and safe projections; register source definitions; map useful changes to existing Actions through propose tools; add page relevance; add Skill/TaskGrant only for real persisted multi-step work; prove scope/freshness/revocation/no-support/citations; keep the manual page complete.

### 9.5 Grounding exit gate

- Migrate every existing provider-bound factual path, including separately governed policy/FAQ text and applicant own-data projection, through `GroundingRouter`.
- Setup requirements answer institution-scoped questions from current tables with version/as-of evidence.
- Public FAQ, policy-text, examination-fact, and actor-owned-record routes use declared strategies and refuse unauthorized cross-class fallbacks.
- Changed/revoked facts cannot release from a stale index.
- Inquiry and Assistant return the same factual evidence for the same authorized context; only Assistant offers eligible proposals.
- Every released factual segment references active facts from an authorized `EvidenceBundle`; deterministic fixtures verify reference existence/scope/freshness. Semantic faithfulness beyond reference coverage is a versioned evaluation metric with an explicit promotion threshold, not claimed as a deterministic proof.

## 10. Cut 5 — Laravel AI v0.11.2 adapter and Vercel projection

### Laravel AI adapter

Use v0.11.2 for provider invocation, structured output, provider tool transport, invocation IDs, normalized stream events, usage, and failure reporting. Keep `AiGateway` inward. Common conformance covers fragmented text; tool correlation; malformed/duplicate calls; refusal; missing usage; timeout-after-output; durable Run cancellation and suppression of later application effects; stream errors; resumed turns; unknown events. Upstream provider transport abort/cost avoidance is optional and reported `requested|unsupported`.

### Browser stream projector and Svelte spike

Project canonical events to Vercel UI Message Stream v1 with strict SSE framing, `x-vercel-ai-ui-message-stream: v1` response headers, and compliant `text-start`, `text-delta`, `text-end`, `start-step`, `finish-step`, and `[DONE]` termination. Provider events never pass verbatim.

Custom stream parts (`data-xiam-diff`, `data-xiam-steps`, `data-xiam-proposal`, `data-xiam-citation`, `data-xiam-mode-request`, `data-xiam-avatar`) use versioned JSON schemas with stable entity IDs derived from canonical PostgreSQL events to prevent state duplication or race conditions during Svelte 5 store reconciliation.

### Server-owned avatar trigger projection (data-xiam-avatar)

Avatar emotions are never guessed by client heuristics and never selected by arbitrary model prompt output. A server-side event mapper translates canonical PostgreSQL semantic event codes into a typed `data-xiam-avatar` projection:
- **Payload Schema:** `schema_version`, `trigger_id`, `source_event_id`, conversation `cursor`, `context_epoch`, `emotion`, `asset_set_version`.
- **Allowlisted Enum (9 clips):** `idle | hi | thumbs-up | celebrating | star-eyes | laughing | shock | sad | angry`.
- **Strict Invariant (AD-9):** Payload contains zero DOM selectors, component paths, relative/absolute URLs, or provider-authored timings.
- **Event Mapping:**
  - Session opened / dock expanded $	o$ `hi` (greeting wave)
  - Proposal created / preflight passed / confirmed $	o$ `thumbs-up`
  - Exam closed / batch stamped / 100% capacity $	o$ `celebrating`
  - Optimal solution / honors cutoff discovered $	o$ `star-eyes`
  - Overcapacity collision / emergency kill-switch tripped $	o$ `shock`
  - Ineligible applicant / quota 100% full (0 seats) $	o$ `sad`
  - Proposal rejected / GF-21 permission denied $	o$ `angry`
  - Default baseline / return target $	o$ `idle`

### Race-free Svelte 5 avatar playback reducer

To prevent timer collisions, delta overlaps, or race conditions:
1. **Orthogonal State:** `streamPhase` (text streaming) and `avatarPlayback` (emotion sprite animation) are maintained as independent state runes.
2. **Total Priority Hierarchy:** `shock > angry > sad > celebrating > star-eyes > thumbs-up > laughing > hi > idle`.
3. **Preemption Rule:** Higher-priority events immediately cancel and replace the active one-shot animation; equal or lower-priority arrivals are dropped rather than queued into an awkward backlog.
4. **Generation Guard:** The player owns exactly one timeout and increments a monotonic `playbackGeneration` counter on every transition. When a frame hold timer fires, it checks `capturedGeneration === activeGeneration` before changing frames or returning to `idle`. Old/preempted timers can never corrupt active playback.

### Deployment-owned sprite asset manifest

Asset loading is modular and decoupled from Svelte code and stream payloads:
- **Location:** `public/assets/xiam/emotions/<asset_set_version>/manifest.json`.
- **Manifest Schema:** `schema_version`, immutable `asset_set_version`, and 9 clip entries declaring `loop`, `repeat`, `return_to`, and ordered frame definitions with relative `png`, relative `svg_fallback`, and `duration_ms` hold times.
- **Vite Cache-Busting:** Versioned asset-set directory paths (`/v1/`, `/v2/`) prevent stale browser caching without requiring Vite to hash public files.
- **Pluggable Art:** Dropping in new production PNG assets updates only the images and `manifest.json`; animation logic, Svelte runes, and stream payloads remain completely untouched.

Evaluate `@ai-sdk/svelte` 5.x with compatible `ai` 7.x for typed custom parts, cancel intent, authoritative snapshot/cursor reconnect, confirmation deduplication, epoch reset, accessibility, and bundle impact. Adopt only if it deletes more state/protocol code than it introduces; never imply browser abort proves provider/billing cancellation.

### AI-native UX primitives (beautifului.dev inspiration)

Implement the grounded interactive component suite inside `resources/js/Components/kit/Xiam/`:
1. **Approval Card:** Human-in-the-loop exact-action confirmation presenting proposed command, target snapshot, preflight invariants/warnings, and an interactive side-by-side **Diff Table** with atomic commit receipt (`executed` state).
2. **Mode-Switch Card:** Explicit privilege boundary card for Inquiry → Assistant escalation with authenticated GF-21 staff grant confirmation; countdown text is never consent.
3. **Expandable Thinking Traces & Tool Chips:** Collapsible real-time trace disclosing tool names, timing (e.g. 1.14s), and evidence assembly without exposing raw internal prompts or hidden chain-of-thought.
4. **Context & Citation Cards:** Interactive source chips opening preview popovers showing authoritative record locators, SHA-256 digests, and as-of timestamps.
5. **Character Art-Space & Wrap Island:** Retain the signature left-floated art-space avatar with CSS breathing/bobbing keyframes (`xiam-body-shape`, `xiam-head`, `xiam-shadow`) and natural newspaper text wrapflow (`xiam-wrapflow`).

### Laravel AI grounding adapters

- Use ordinary Laravel AI tools only as thin handlers that call `GroundingRouter` and return validated `EvidenceBundle` projections.
- Start with PostgreSQL full-text. Before vector columns, pin a pgvector-capable PostgreSQL 16 runtime, verify extension privileges and backup/restore, bind embedding model/dimensions/index profile, add an extension migration, and prove Compose parity. Implement the application-owned `KnowledgeIndexPort` with Laravel vector query APIs directly; do not use provider-facing `SimilaritySearch::usingModel()` as the port or expose its model serialization.
- Use provider `FileSearch` only after destination, deletion, metadata filtering, residency, revocation, and conformance approval.
- Vector absence is supported: structured Queries/full-text continue and semantic routes degrade explicitly.

### Exit gate

Fake and one approved real provider pass the common adapter fixtures and Cut 4 grounding gates. Browser proof covers grounded text/citations, proposals, confirm/reject, reconnect, durable cancellation/suppression, provider error, and manual fallback; provider abort is asserted only for adapters that declare and prove it.

## 11. Cut 6 — Xiam clean cutover and structural simplification

### 11.1 Deployment choreography

1. Quiesce new AI turns, skill starts, proposals, and confirmations.
2. Drain or reconcile database-queue payloads that serialize `Nexi*` job classes; verify none remain queued/reserved/failed.
3. Finish or terminally reconcile active Runs and usage reservations.
4. Preserve ledger IDs/history while renaming tables, foreign keys, models, namespaces, routes, config/env keys, Inertia props, TypeScript contracts, components/stores, event types, and custom stream parts to `Xiam*`/`xiam_*`.
5. Invalidate old context epochs, TaskGrants, browser reconnect/storage state, and every legacy nonterminal proposal.
6. Deploy backend routes/contracts and frontend consumer together while AI remains disabled.
7. Run schema row-count/FK checks, route/contract fixtures, queue-payload inspection, snapshot/reconnect proof, and targeted browser journeys.
8. Re-enable only after no queued payload or public identifier references Nexi. Do not retain route/class/type aliases.

### 11.2 Structural deletion

Delete only after the replacement path is proven:

- universal-dispatch assumptions from docs/tests;
- client-controlled execution fields;
- command entries from provider-facing registries;
- duplicated validation/projection code;
- human-controller gateway calls;
- obsolete kernel/registry classes and aliases;
- raw-provider-to-browser event mappings;
- skill machinery around one-step interactions;
- stale per-run replay cursor assumptions.

Keep:

- GF-21 authority;
- domain Actions/Queries/rules;
- exact proposals and receipts;
- Conversation/Run/event durability;
- budget/emergency stop;
- knowledge governance;
- TaskGrants where workflows genuinely cross steps/pages.

No compatibility aliases or deprecated paths remain after the cutover.

## 12. Cut 7 — Modular Feature-Seeding & Capability Extension Track

The architecture reset establishes the hardened hexagonal substrate (Cuts 0–6). Ongoing domain feature development (e.g. Applicant Import, Sheet Scoring, and Consultation/Admission Support) does not delay the reset. Instead, new and in-flight features plug into Xiam as independent follow-up slices along this standardized extension track.

### 12.1 The 5-Step Module Seeding Recipe

For each domain module (current or newly developed), follow this standard 5-step integration recipe:

1. **Domain Use-Case Core:** Verify or implement the authoritative domain Action (mutations) and Query (read projections) with commit-critical invariants, transactions, and audit outbox. Ordinary web controllers call these directly.
2. **GF-21 ScopeResolver & RBAC:** Define the code-owned resource scope resolver `(institution, office, cycle, program, room, aggregate_id)` and map allowed actor roles. Never rely on ambient HTTP session guards.
3. **Assistant Tool Catalog Registration:** Expose the capability strictly as `read` or `propose` (never direct `execute`). Input schemas reject unknown fields and implicit coercions. Propose tools bind domain preflight evaluators.
4. **PageCapabilityPack Relevance Lens:** Map the canonical Laravel route to a versioned PageCapabilityPack providing contextual suggestions, quick prompts, and action chips without granting permissions.
5. **Seeder Stage & Golden Fixtures:** Add the capability to `PipelineCohortSeederTest` and provide golden fixtures for fake-gateway tests, citation verification, and interactive UI preview.

### 12.2 In-Flight & Upcoming Feature Seeding Queue

Implement capabilities in separate, manageable follow-up tasks along this queue:

1. **Public FAQ & Policy Inquiry:** Citations from approved handbooks; zero-data-retention external provider test.
2. **Physical Venues & Space Requirements:** Real-time room capacity queries, intake prerequisite checks, and space-kind segregation.
3. **Applicant Import & Intake Verification:** Read import batch status, propose applicant roster validation, and resolve intake discrepancies.
4. **Examination Facts & Proctor Staffing:** Live session schedules, room congestion telemetry, and proctor assignment proposals with overlap preflight.
5. **Scoring Diagnostics & Sheet Evaluation:** OMR diagnostic report queries, psychometric item discrimination analysis, and manual override verification trails.
6. **Consultation & Admission Support Pool:** Admission model criteria inspection, quota target tracking, and advising pool selection proposals.
7. **Registrar Clearance & Stamping:** Read student clearance status and propose enrollment clearance stamping with atomic receipts.
8. **Setup Hub AI Administration Console:** Manage allowlisted connector profiles, write-only API keys, quota allocations, and emergency kill-switches.
9. **Multi-Step Guided Workflows:** Earned TaskGrants for cross-page tasks (e.g. Batch Scheduling Wizard) with server-owned cursor transitions.

## 13. Architectural fitness checks

Add stable automated checks only where they defend a boundary:

- domain namespaces do not import Laravel AI, provider SDK, Xiam transport, or frontend protocol types;
- only `Ai/Adapters/LaravelAi` imports `Laravel\\Ai`;
- only Xiam transport/orchestration depends on `AssistantToolGateway`;
- provider-facing catalog contains no command kind;
- each protected tool has scope resolver and safe projection;
- each confirmed command reaches an existing domain Action;
- event cursor uniqueness is conversation-wide;
- raw provider payloads are absent from browser protocol and durable history;
- page packs and TaskGrants never bypass `CapabilityAuthorizer`;
- no internal MCP server/client is introduced without a separate approved change.
- every provider-bound factual answer is routed through `GroundingRouter` and backed by an `EvidenceBundle`;
- mutable structured facts are rehydrated from authoritative Queries before provider release;
- new target public identifiers use Xiam; no permanent Nexi/Xiam compatibility layer remains after cutover;

## 14. Final readiness gate

The architecture reset is complete only when all are true:

1. One active OpenSpec authorizes the cut and its tasks/HANDOFF/master checkpoint are current.
2. Known execution, validation, resource-scope, confirmation, cursor, and skill-cursor defects have regression evidence.
3. Human and Xiam paths share Actions/Queries and authorization semantics without sharing an unnecessary dispatcher.
4. Provider tools are read/propose only.
5. Proposal confirmation is durable, atomic, idempotent, freshly authorized, and domain-validated.
6. NEXIAM owns Conversation/Run/event state; provider/SDK state is metadata.
7. Browser streaming is a projection of safe canonical events and reconnect is deterministic.
8. Laravel AI can be replaced behind `AiGateway`; the chosen frontend client can be replaced behind Vercel UI Message Stream v1.
9. Ordinary manual workflows remain complete when AI is disabled, degraded, quota-exhausted, or suspended.
10. Obsolete paths are deleted rather than retained as aliases.
11. Grounding covers structured institutional/examination/owned facts and governed semantic corpora through one purpose-aware router.
12. Xiam naming is complete across public API/UI/code contracts, with current-state `Nexi*` identifiers removed rather than aliased.
