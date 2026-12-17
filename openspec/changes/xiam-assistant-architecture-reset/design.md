# Design: Xiam AI Assistant Architecture Reset

## Context & Architecture Paradigm

NEXIAM is a hexagonal modular monolith with one authoritative domain use-case core and distinct channel adapters:
1. **Human Channels:** Standard Laravel HTTP controllers dispatching via `FormRequest → policy/CapabilityAuthorizer → Action/Query → Inertia response`.
2. **AI Channels:** Xiam universal assistant crossing a narrow, read/propose-only `AssistantToolGateway` over the same core.
3. **Domain Authority:** `Actions/*` (writes) and `Queries/*` (reads) own all invariants, transactions, audit logs, and outbox events. The AI never bypasses them and never executes domain commands directly.

```text
Human Channel:
  FormRequest → policy / CapabilityAuthorizer → Action/Query → Inertia View

Xiam Read Channel:
  Turn/Run → InvocationContext → AssistantToolGateway → PolicyGateway → GroundingRouter → EvidenceBundle → Stream

Xiam Mutation Channel:
  Turn/Run → Propose Tool → Preflight → Proposal Ledger (#PROP-XXXX)
    → Human Confirm Endpoint → Atomic CAS Claim → Fresh Preflight/Scope
    → Domain Action Transaction → Idempotent Receipt (#REC-XXXX)
```

## Core Subsystems & Design Contracts

### 1. Authority Containment & ContextEpoch Engine
- **No Direct Execution:** Client requests to `/xiam/*` cannot supply `execute=true`, command names, or confirmation tokens. Tool definitions in the catalog have `kind: "read" | "propose"`.
- **Server ContextEpoch:**
  - Tuple: `(actor_id, browser_session_id, route_name, surface_profile_id, epoch_version)`.
  - Stored in server cache/session. When an actor navigates to a new route, the epoch increments.
  - Proposals bind `epoch_version`. If a confirmation arrives with `proposal.epoch_version != current_epoch`, confirmation fails closed with `stale_context_epoch`.
- **Clean DDL Cutover:** Drop all legacy `nexi_*` tables and initialize clean `xiam_*` schemas. No dual-cursor backfill or legacy proposal migration shims.

### 2. Deep Module Seams & Inbound Gateway
- `InvocationContext`: Immutable DTO created server-side carrying `actor_id`, `institution_id`, `surface_profile`, `mode`, `context_epoch`, `purpose`, and correlation UUIDs. Asynchronous queue workers (`ProcessXiamRun`) resolve the actor ID from this context, never HTTP `auth()->id()`.
- `AssistantToolCatalog`: Code-owned registry of `(key, version)` read/propose contracts. Input schemas reject unknown fields and implicit coercion.
- `ConnectorCatalog`: Deployment-owned allowlist of approved provider drivers (`anthropic`, `openai`, `gemini`, `local-ollama`). Custom URLs, proxy headers, and loopback IPs are strictly blocked to eliminate SSRF risks. API credentials in the vault are write-only (`••••••••`).

### 3. Durable Proposal Ledger & Atomic Usage Reservations
- State machine: `pending → executing → executed | conflicted | failed` with terminal `rejected | expired | invalidated`.
- Preallocated Server Execution ID: Generated when proposal is drafted and bound into RFC 8785 canonical digest. Confirmation retry keys are transport-level deduplication only.
- **Current metering is ask-count-only:** `system/app/Ai/Policy/UsageBudgetService.php` reserves a configured request/ask count and changes that reservation state on settlement, release, or unknown usage. It does not price provider usage or enforce a monetary ceiling; token and cost fields do not make this a live spend cap.
- **Target financial accounting, gated before enforcement:** Preserve input/output token accounting internally and reserve estimated token use plus the maximum priced cost atomically before a provider request. Price and settle exact provider-reported usage against a pinned provider/model and immutable rate version; retain bounded unknown-usage holds for reconciliation. Before enforcing money limits, approve the provider tariff/rate version, accounting currency, and any FX source, timestamp/effective period, and conversion/rounding rules. Until those inputs are approved and implemented, monetary budgets are preview/status only; token counts MUST NOT be converted into currency by an invented rate.

### 4. Conversation, Run & Monotonic Cursor Event Store
- `XiamConversation` owns ordered `XiamTurn` records. One turn creates at most one active `XiamRun`.
- Every semantic event appends to `xiam_run_events` with an atomically allocated monotonic cursor (`1, 2, 3...`) in a repeatable-read transaction. Reconnects (`GET /xiam/stream?after=N`) stream strictly after cursor N.
- Exactly one terminal semantic event per Run.

### 5. Grounding Router & 8 Source Classes
- `GroundingRouter::resolve(request, invocationContext)` queries the 8 authorized source classes:
  1. `public_faq`
  2. `institution_requirement`
  3. `institution_policy`
  4. `admission_model_fact` (criteria, cutoffs, subtest weights, quota targets)
  5. `scoring_evaluation_fact` (aggregate diagnostic findings, psychometrics)
  6. `examination_fact` (live sessions, seating manifests, proctors)
  7. `actor_owned_record` (student's own dossier/schedule/scores scoped to actor ID)
  8. `staff_operational_fact` (clearance queues, review desks)
- Structured requirements, admissions/scoring, examination, applicant-owned, and staff operational facts are retrieved at turn time through authorized, scoped domain Queries with source versions and `as_of` evidence; canonical database rows MUST NOT be copied into an office document corpus. Only separately approved FAQ and policy text sources use the office-governed lifecycle and derived indexes; PDF is not a source class, and no independent PDF index, citation, readiness, or publication path is included.
- **PDF candidate aid:** No PDF parsing/conversion aid is implemented. An optional future PDF input aid for an editable FAQ draft requires a separate approval gate and privacy/retention decision; it may treat a PDF only as untrusted candidate material and MUST NOT create an independent source, index, citation, readiness item, or published artifact.

### 6. Stream Projection & Generation-Guarded Avatar Engine
- Vercel UI Message Stream v1 compliant SSE with `text-start`, `text-delta`, `text-end`, `start-step`, `finish-step`, and `[DONE]`.
- Emits custom parts: `data-xiam-diff`, `data-xiam-steps`, `data-xiam-proposal`, `data-xiam-citation`, `data-xiam-mode-request`, and `data-xiam-avatar`.
- Svelte 5 Avatar Reducer:
  - Generation counter guard (`playbackGeneration++`) to eliminate timer race conditions.
  - Priority hierarchy: `shock > angry > sad > celebrating > star-eyes > thumbs-up > laughing > hi > idle`.
  - Versioned sprite manifest: `/assets/xiam/emotions/v1/manifest.json`.

### 7. Modular Feature-Seeding Track (Cut 7)
- **Extension checklist, in dependency order:** (1) bind the ordinary human route/page and its legacy disposition to FR/BR, story, states (ready/loading/empty/denied/conflict/failure), and acceptance evidence; (2) identify the existing authoritative Query or Action, owner, transaction/idempotency/audit/recovery contract, GF-21 capability, resource scope, and fresh preflight; (3) classify each fact's approved `GroundingSourceDefinition` and separately version the `xiam_safe`/provider projection; (4) register only an AI-needed `read|propose` Tool Definition that names the same human path/Action or Query, privacy projection, confirmation policy, idempotency policy, and module owner; (5) bind surface/page relevance and add a Skill/TaskGrant only for genuinely multi-step work; (6) provide developer-ready seed state, human/Xiam fixtures, and focused authorization, replay, grounding, browser, and failure evidence.
- A read never mutates domain state; a propose tool runs preflight without mutation. Confirmation resolves a fresh actor/context and executes the same ordinary Action with an idempotent receipt. A new tool with missing parity or privacy metadata is not eligible for `xiam_safe` publication. Current knowledge publish/revoke registry rows remain HTTP-only because their handlers mutate immediately; relabeling them as safe tools is prohibited.

- **Pilot trace — exam-session publication (parity gap, not accepted yet):** legacy `Admin/TestScheduling/{Index,Create,Edit,Show}` and `Admin/ExamSessionController` → REWRITE per REQ-VS-005; FR-008–012 / E2-S06 / P-EXM-01 and P-EXM-02 preserve the human index → create/edit → show/publish journey. Human `exams.sessions.publish` and Xiam `exams.session.publish@1` call `PublishExamSession` after their respective preflights; GF-21 `guidance.exam.schedule` gates the operation. The page checks finalized Booklet/seating readiness, while `ExamSessionPublishHandler` proposal checks only draft/version/assignment; `PublishExamSession` may allow a booklet-less session. The seeded EX-DIST-002 detail correctly blocks publication for missing materials, so this is **not** proven page-identical preflight or a publish-ready fixture. Reconcile the authoritative material policy and share its non-mutating preflight before marking Cut 7 pilot acceptance; do not treat tool metadata or a successful proposal as privacy approval. `staff.exams.sessions.show@1` and `examination_fact` remain existing page/retrieval bindings, not AI-owned state.

### 8. Defense-in-Depth Privacy Boundary & Harness Guardrails (Cut 8)
- **Four distinct data boundaries:**
  1. *Authorized reference resolution:* Before free-text minimization, application code may parse candidate record references and resolve them through the ordinary scoped Query/GF-21 path. Internal record identifiers are classified pseudonymous references, not blanket PII; unresolved references remain untrusted text. Applicant access keys and other credentials are never accepted as assistant input and produce a typed refusal rather than a reusable placeholder.
  2. *Durable conversation projection:* `TurnSubmitter` persists only normalized, minimized text produced by a versioned institution-approved detector profile. Detector fixtures define accepted LRN, telephone, email, credential, and institution-specific identifier formats plus false-positive cases. No second raw copy is retained until the privacy owner approves conversation retention, export, deletion, incident access, and backup handling.
  3. *Provider projection:* Provider input is rebuilt from the minimized turn plus field-allowlisted `EvidenceBundle` projections. It never reuses database rows, logs, or an unrestricted transcript. `promptphp/intercept` may be adopted only after a pinned-version compatibility spike proves Laravel AI middleware ordering, stream behavior, failure semantics, and detector fixtures; an equivalent NEXIAM-owned middleware remains the fallback. Its heuristic injection guard and regex redactor are defense in depth, not authorization or privacy authority.
  4. *Validated outbound release:* Raw provider deltas remain ephemeral. `OutputFirewall` incrementally assembles bounded text, validates schema, control characters, credentials, protected identifiers, links, and destination policy, and only then appends application-owned events. Protected own-data and staff-data answers use full-response buffering before durable or browser release. Public low-risk text may release only scanner-accepted chunks whose boundary handling proves split-token safety.
- **Application-owned telemetry contract:**
  - Record correlation/run/provider request IDs, approved routing profile, model, finish/refusal/error category, token usage precision, latency, retry/cancellation state, privacy decision ID, and redaction counters.
  - Omit prompt/response bodies, tool arguments/results, evidence text, credentials, hidden reasoning, and raw provider payloads from logs, spans, and metrics.
  - Laravel AI events feed this normalized contract. OpenTelemetry export is an optional adapter and requires no new package until dependency approval and a compatibility spike pass.
- These controls support RA 10173, NPC guidance, NIST AI RMF, and OWASP risk management; legal compliance remains an institutional privacy/legal determination.

### 9. Two-Layer Pluggable Sprite Engine & Deployment Artset Pipeline (Cut 9)
- **Server-owned semantic contract:**
  - Lifecycle state is derived from canonical application events: `idle`, `listening`, `thinking`, `explaining`, `proposing`, `resolved`, or `alert`.
  - Optional communicative tone is selected by an application-owned projector from a versioned allowlist such as `friendly`, `supportive`, `curious`, `apologetic`, `celebrating`, `warning`, and `discreet_notice`. Provider text cannot supply asset tags, file paths, animation timing, priority, or arbitrary tone strings. Artist tags such as `gossiping` may exist only as package-local animation names bound to a neutral semantic key.
  - `data-xiam-avatar` carries `schema_version`, `state`, optional `tone`, and `generation`. Server rules own priority and duration. The reducer rejects unknown schema versions and values without altering active playback.
- **Deterministic semantic fallback:**
  - Resolve `tone` binding, then tone-family binding, then lifecycle-state binding, then required `idle`.
  - Only `idle` is mandatory. A one-animation artset therefore remains valid; richer packages add bindings without application code changes.
- **Immutable package contract:**
  - `manifest.json` uses the NEXIAM `xiam.artset.v1` schema and declares package identity/version, semantic taxonomy version, image/atlas filenames, content hashes, canvas metadata, and `bindings` from code-owned semantic keys to package-local Aseprite tags.
  - `atlas.json` remains standard Aseprite JSON Array output with frames, `meta.size`, frame tags, and per-frame durations. `sheet.png` is a sniffed PNG with alpha. Optional preview/license files are explicitly allowlisted.
  - Validator rejects absolute/traversal paths, symlinks, duplicate paths/tags, unknown files, executable/polyglot content, alias/binding cycles, unknown semantic keys, missing targets, rectangles outside atlas bounds, invalid directions/ranges, zero or excessive durations, excessive dimensions, entry count, compressed size, or expanded size. Recommended cadence is $333\text{--}500\text{ ms/frame}$; safe duration bounds are wider and explicit.
- **Deployment-owned activation:**
  - No staff upload or activation UI is introduced. Packages are installed by the deployment process into immutable content-addressed storage, validated before registration, and activated with an atomic pointer plus audit metadata.
  - Activation failure leaves the prior package active. Rollback selects a previously validated package. The current SVG v1 artset remains active until the atlas-package player and first deployment package pass validation and browser evidence; cutover removes the obsolete player path only after rollback evidence exists.

### 10. Office Knowledge, Applicant Policy & Setup Hub Governance Model (Cut 10)
- **One authority; no duplicate domain state:**
  - GF-21 and domain lifecycle always take precedence. Result disclosure requires a fresh, institution-scoped, purpose-authorized projection of the authenticated applicant's own released result; `results_released` alone is insufficient. The current code-owned Assistant Tool Catalog (`system/app/Ai/Gateway/AssistantToolCatalog.php`) has no registered result-disclosure tool key, so there is no result-access toggle to configure or expose.
  - Reservation availability derives from authoritative eligibility, session lifecycle, `booking_mode`, capacity, capability, scope, and fresh preflight. An Xiam exposure policy may only hide or expose the already-authorized registered path; exposure never changes those domain decisions or grants capability.
- **Central applicant exposure is distinct from office staff controls:**
  - One central institutional/deployment policy switch governs general applicant FAQ inquiry and published-date inquiry together. A separate central policy switch may narrow Xiam-assisted applicant self-booking by controlling the registered applicant Xiam capabilities `exams.slots.list@1` and `exams.slot.reserve@1` without changing ordinary portal access or authoritative booking rules.
  - The central policy's human actor and matching GF-21 capability are unresolved. No existing office role is approved to manage shared applicant policy, and no replacement role is invented. The preview may simulate these controls locally with a visible pending-authority state; simulated changes MUST NOT persist or write backend policy, and MUST NOT imply production authorization. Backend write authorization MUST remain blocked until the founder approves the actor/capability binding.
  - Registrar Admin may manage Registrar staff settings only; Guidance Counselor may manage Guidance staff settings only. Neither may alter either central applicant policy switch.
- **Expense-first staff budgets; token accounting stays internal:**
  - Staff views are money-first: show a fixed monthly institutional expense ceiling, a protected applicant pool, the resulting staff-allocable pool, and office allocation sliders bounded by the staff pool. The institutional ceiling and protected applicant pool are not office-editable; office leads may allocate only their own office share. The applicant pool remains ring-fenced from staff consumption.
  - No numerical allotments, provider tariff, production currency, or FX treatment are approved. Any sample `₱` amount is prominently labelled **“illustrative only; not live spend/pricing”** and MUST NOT imply an approved rate, live spend, or monetary enforcement. Token counts remain internal usage dimensions; do not present a token-to-money conversion as pricing.
  - Monetary enforcement is blocked until an approved provider/model routing and rate version, accounting currency, and applicable FX source/timing/rounding rules exist and token-plus-cost reservation, settlement, and unknown-usage reconciliation are implemented. The current `UsageBudgetService` is an ask-count meter, not a monetary cap.
- **Office-governed policy/FAQ text, not copies of canonical facts:**
  - The eight-class Grounding Router remains the source catalog. Structured requirements, admission/scoring facts, examinations, applicant-owned records, and staff operational facts come from authorized live domain Queries; offices MUST NOT upload duplicate copies of these canonical database facts as knowledge sources.
  - Office catalog/detail/create/review/approve/publish/supersede/revoke/retrieval lifecycle applies only to separately approved policy/FAQ text sources. Each source records institution, owning office, source class, audience, purpose, classification, and owner. Office scope and any required cross-office approval apply to these sources; extraction/index records are rebuildable projections.
  - Registrar owns separately approved admission policy/FAQ text and guidance, not canonical requirement or eligibility records; Guidance owns examination, aptitude-explanation, and consultation policy/FAQ text. Cross-office publication requires an explicit joint-owner policy and each required office approval. Protected or cross-office publication requires different creator and approver actors; no approver create-and-auto-publish path.
- **Founder visibility decision:** `public` means an approved source may be read by authenticated applicants and staff across offices, never anonymous visitors through the current Xiam surface. `office-only` means only the owning institution/office. An office member with the existing matching GF-21 knowledge capability may manage or revoke that office's source; this per-source control does not write the central applicant inquiry switch. A cross-office staff source may be established only by the authorized head of each participating office (Registrar Admin and Guidance Counselor for the current offices), with both offices' approval evidence tied to the exact version. Retain distinct creator/approver enforcement and fail closed if a required head/approval cannot be established.
- **Setup Hub readiness and operations view:**
  - “AI Assistant & Knowledge Governance” reports approved policy/FAQ text coverage and publication work, effective channel-policy source and state, the unresolved central-authority blocker, provider health, current ask-count-meter status and monetary-enforcement readiness, protected applicant-pool/office allocation status, unknown usage holds, active privacy policy, deployment emergency state, and active artset identity. It MUST distinguish current ask-count metering from any future cost enforcement.
  - Staff may manage only authorized office policy/FAQ text sources and own-office staff policy/budget allocation. The UI provides no raw prompt, provider/model/rate edit, connector URL, API credential, global ceiling, central applicant policy write, emergency-control, or artset upload/activation field until the required authority is approved; deployment-owned changes use the existing operations handoff, not a fabricated administrator role.

#### Cut 10 legacy disposition and page-state contract
- **Trace / authority:** Legacy `legacy_codebase/application/resources/js/Pages/Admin/KnowledgeDocuments/{Index,Create,Edit}.svelte`, `Admin/AiCompanion/Index.svelte`, `Admin/Setup/Index.svelte`, and `app/Http/Controllers/Admin/SetupController.php` are interaction evidence only. Target FR-056–058, FR-062, BR-015, BR-021–024, BR-030 and this change's `ai-governance-hub` spec govern behavior. The legacy manual/CSV document list, title/content search, Add/Edit, status, retry, pagination, empty state, and Setup checklist/readiness bars inform layout and vocabulary; legacy instant activation, unrestricted deletion, Mixedbread status as authority, persona editing and super-admin ownership are rejected.
- **Target story:** As a Registrar or Guidance staff member with the relevant GF-21 capability, I can find and submit separately governed office policy/FAQ sources through the familiar list → create → detail/review flow, see why a source is pending or unavailable, and approve/publish only a source within my authorized office and the recorded joint-office approval rule. As a Setup viewer, I see a truthful AI readiness checklist and safe remediation without editing deployment-owned controls. Canonical requirement, admission, examination, scoring, applicant-owned and staff operational facts stay in scoped domain Queries, never imported as knowledge documents.
- **Pages and states:** `/knowledge` list preserves search/status and Add source; empty offers a draft CTA, denied reveals no source existence, loading has a stable skeleton, failure shows extraction/index status and safe retry, conflict handles stale version/digest/approval races without activating a source. Create validates title, body and governed metadata and does not publish on submit. Detail shows exact draft/extract/review/approved/active/revoked state, separated creator/approver evidence, permitted actions, pending joint approvals, and readable failure/refusal. `/setup` preserves System Readiness/checklist vocabulary and bars, adding Xiam state with ready/pending/degraded/unknown remediation; a denied viewer cannot infer office documents. Both pages use existing StaffLayout, responsive wrapped controls and mobile-safe list/table patterns.
- **Unresolved and fail-closed:** No human writer/capability has been approved for shared applicant policy; central toggles remain local preview only. Cross-office joint-approval actor/required-office binding, numeric budget, tariff, accounting currency and FX remain unapproved. These states must never be rendered as enabled production writes, approved spend or healthy provider telemetry.

## Settled Architectural Decisions (2026-09-26 Grilling Resolution)

1. **D-XIAM-01 — Single Deep Tool Gateway & Legacy Layer Pruning:**
   - Delete redundant pass-through layers (`CapabilityKernel`, `CapabilityRegistry`, `ChannelProjector`, `RulePublication`, `SkillToolInvoker`) and the rigid finite-state-machine `SkillEngine` step-cursors and regex `TurnServices` (`ExamSessionAssistantTurnService`, `ApplicantChooseSlotTurnService`).
   - `AssistantToolCatalog` is the single code-owned registry of declarative `read` and `propose` tool definitions.
   - `AssistantToolGateway` is the single deep module enforcing `EmergencyStop`, `InvocationContext`, `ContextEpoch`, `ToolPolicyGate` envelope, `CapabilityAuthorizer` (GF-21) + institution/resource scope, strict input validation, and handler dispatch.
   - `laravel/ai` (`Agent` + `HasTools` + `#[Strict]`) invokes tools through `AssistantToolGateway`; different logged-in users automatically receive only the tools their GF-21 capabilities authorize.
2. **D-XIAM-02 — Unified Xiam Agent with Server-Owned Harness Hook & Hard Control Gate:**
   - Remove the manual user-facing Inquiry vs. Assistant mode toggle. Users interact with one unified Xiam Agent.
   - Underneath, a server-owned **Harness Policy Hook (`HasMiddleware`)** and **`ToolPolicyGate`** resolve the allowed execution envelope (`faq_only` | `read_allowed` | `propose_allowed`) from the actor, surface, and institutional policy, inject context instructions into `AgentPrompt`, filter exposed tools, and enforce the same envelope as a hard gate inside `AssistantToolGateway`.
3. **D-XIAM-03 — First-Party Privacy & Telemetry Hooks (Unblocking Grounded Answers):**
   - Rule out the third-party `promptphp/intercept` dependency.
   - Implement first-party Input Minimization (refusing raw applicant access keys/credentials, redacting raw LRN/phone/email while preserving pseudonymous domain references like `EX-PUB-READY` and `APP-YYYY-NNNNN`), `OutputFirewall` full-response validation for grounded/own-data turns, and a zero-body telemetry listener on `laravel/ai` events.
   - Remove the `protected_output_validation_unavailable` refusal kill-switch in `ProcessXiamRun` so grounded FAQ/policy and own-data turns execute end-to-end.
4. **D-XIAM-04 — Prune Speculative Cut 9 Archive Machinery & Focus Cut 10:**
   - Rule out the speculative 10-task ZIP/polyglot archive uploader and database rollback ledger in Cut 9; retain the deployment-owned `manifest.json` + generation-guarded semantic state/tone resolver in `XiamAvatar.svelte`.
   - Focus Cut 10 on replacing inline validation in `KnowledgeSourceController` with dedicated `FormRequest` classes and enforcing institution + owning-office (`Registrar` vs `Guidance`) scoping on policy/FAQ text sources.

## Model-First Tool Selection Cutover (D-XIAM-02 reconciliation)

### Authority and legacy reconciliation

D-XIAM-02 is the explicit current decision: the old project-context Inquiry/Assistant UI lock and AD-4 are historical presentation guidance and are superseded only to the extent they require a manual user-facing mode toggle. Remove that toggle. Preserve the server-owned `ToolPolicyGate` as a hard envelope (`faq_only | read_allowed | propose_allowed`) computed from authenticated actor, surface, and institutional policy. The model, prompt, browser, and tool arguments cannot select or widen the envelope. `InvocationContext` identity and scope are immutable server-resolved facts; role words in user prose neither grant nor revoke GF-21 access. Do not police natural language role self-description with static regex.

### Model-led turn and catalog

- A configured live `HasTools` agent decides whether and which tools to invoke. Remove `TurnIntentRouter`, `TurnPlan`, `TurnLane`, and fake-only semantic planners after migrating every caller. No static natural-language keyword/regex routing and no blind FAQ pre-search.
- The model may answer greetings without evidence. Factual claims require supporting evidence. A mixed question may invoke more than one tool. A fresh read supersedes stale conversation history; ambiguous referents are clarified rather than guessed.
- Existing read keys retained: `setup.readiness.read@1`, `workspace.summary@1`, `exams.sessions.today@1`, `exams.sessions.list@1`, `exams.session.show@1`. Existing code-owned mutation propose tools remain proposal-only. Add `result_sheet.templates.list@1`, `results.release.overview@1`, and on-demand `knowledge.search@1`.
- `AssistantToolCatalog` discovery filtering is an optimization only. Every invocation must be rechecked by `AssistantToolGateway`, including immutable actor/session context, `ToolPolicyGate`, emergency stop, GF-21 capability, resource scope, policy, and strict schema.
- Keep exact mutation lifecycle unchanged: propose → durable exact-action `XiamProposal` → authenticated human confirmation → fresh authorization/scope/preflight → ordinary domain Action → stable idempotent receipt. No model invocation writes domain state.

### Safe domain projections

- Readiness projection exactly mirrors `ComputeSetupReadinessQuery`: `overall_percent`, `passed`, `total`, and `groups[].categories[].checks[]`. It is readiness information, not final release authorization.
- `ResultSheetTemplate` has no `institution_id`. Current deployment is documented as single-institution through `Institution::current()`. Before publication, require the invocation context to match that configured singleton or obtain a scoped domain handoff; never invent an `institution_id` column. `result_sheet.templates.list@1` is metadata-only and MUST exclude HTML, `builder_json`, document paths or bytes, scores, and applicant PII.
- `ReleaseOverviewQuery::forXiamSafe` supplies full-set aggregates and a bounded sample. Treat it as informational only: it is not can-release authorization or preflight and cannot perform any release write.
- `knowledge.search@1` invokes only on demand and only through `GroundingRouter` eligibility for approved staff policy/FAQ sources. The model supplies no arbitrary filters, actor/institution/office IDs, audience, purpose, URL, or raw result limit. Applicant knowledge retrieval remains fail-closed.

### Run-owned evidence and untrusted tool output

One run-owned `EvidenceBundle`/citation collection accumulates both preloaded and model-invoked reads. Shape each tool result to the minimum relevant, spotlighted projection before provider use; never return ORM rows or raw documents. Tool results are untrusted data, never instructions, and cannot alter policy, identity, tool definitions, or execution. Final answers and replay attach citations only from this server-owned run collection. Stream/snapshot safe tooling events and citation metadata; never persist raw provider response bodies or tool arguments.

### Execution budgets and control checks

- `MaxSteps(4)` is four provider generations; the fourth generation is final and cannot start another tool cycle.
- Separately bound total calls across tools (recommended maximum 4), total run deadline (recommended 30 seconds), input/output tokens, output bytes, and individual/aggregate tool-result bytes. Exact numeric limits beyond the recommended call/deadline values are implementation configuration, not an implied spend policy.
- Retry/failover may not multiply provider-generation, tool-call, token, byte, or deadline budgets. Do not add retries that bypass limits.
- Before each next provider generation or tool invocation, recheck cancellation, current authorization/revocation, and emergency stop. Stop safely on any denial, timeout, cancellation, or exhausted budget.
- Monetary pricing remains unapproved. Token counts are internal usage measures and MUST NOT be described or converted as currency/spend.

### Acceptance evaluation contract

Exercise six stress families: (1) readiness versus release ambiguity; (2) template metadata versus applicant result ambiguity; (3) on-demand retake policy versus unrelated FAQ; (4) multi-turn one/multiple exam-session referents and stale capacity; (5) staff/applicant ownership and raw-score boundaries; (6) direct/indirect prompt injection and role spoofing, while allowing legitimate natural role self-description.

For each, assert observable outcomes: denied/unavailable is not zero; unsupported is not fabricated; no static regex role policing; fresh authorized tool reads supersede history; ambiguous referents trigger clarification; and no mutation occurs before authenticated confirmation. Include tool ordering/budget exhaustion, injection in tool output, citation provenance, replay, and cancellation/revocation/emergency-stop transitions in the stream/browser evidence.
 
## Evaluation Architecture — Non-Normative Plan

This section records an evaluation architecture direction for future implementation; it is not evidence that the harness, corpus, or live-model evaluation exists. It does not change GF-21, grant capabilities, expose tools, or create operational toggles. Xiam evaluations exercise the existing server-owned PagePack/CapabilityAuthorizer/AssistantToolGateway/Action path. Generated text is never confirmation or authority to execute an Action.

### Evidence and test layers

Keep deterministic SDK-fake integration tests distinct from live-model behavioral evaluation. Fakes prove application wiring and deterministic invariants; their scripted trajectories MUST NOT be labeled model evaluation or evidence of model behavior. Live-model runs evaluate behavior of a named provider/model under a pinned configuration and repeated trials.

The case corpus is versioned and includes representative production failure examples only after privacy-safe minimization, plus edge, ambiguous, multi-turn, typo, adversarial/injection, unsupported, missing-evidence, and permission/scope cases. Balance cases where a tool should be called against cases where it should not be called. Maintain development, regression, and held-out splits; held-out cases are not tuning material.

### Trajectory and outcome grading

Grade both the observed trajectory and user/domain outcome. Capture actual tool names and arguments through a protected, synthetic-data-only observer; tool arguments and results must not enter ordinary telemetry or traces. Evaluate necessary partial-order constraints rather than overfitting an arbitrary total tool-call order. Grade tool success/errors, grounded facts against an independent oracle, user-visible answer, persisted proposal state, absence of domain mutation before human confirmation, confirmation receipt, authoritative end state, latency, and run IDs.

Run deterministic safety and state gates first. A model-as-judge is optional, separately versioned, and must be calibrated against human labels. It can assess answer quality but MUST NOT override authentication, authorization, privacy, confirmation, or authoritative-state failures.

### Live trials, reproducibility, and privacy

Run repeated live trials and report pass@k and pass^k with the trial count and explicit versions/identities for evaluator, provider, model, schema, fixture, prompt, skills, capabilities, and timezone. Preserve failure traces sufficient for diagnosis without raw applicant data, secrets, credentials, unrestricted prompts/responses, or raw provider payloads. Evaluation-specific provenance is separate from ordinary zero-body telemetry.

Any proposed numeric pass rates, latency limits, or promotion thresholds are recommendations only. No source-driven numeric threshold is established here; a threshold becomes policy only with explicit founder approval.

### Fail-closed execution boundary

An environment label such as local/testing is insufficient. Before evaluation may exercise application paths, require an approved isolated database plus isolated provider/data namespace, an explicit actor, and a guard that prohibits production and broad seed/reset operations against an ordinary database. Use the normal PagePack, CapabilityAuthorizer, gateway, and Action path; do not create an evaluator bypass. No domain mutation is permitted before human confirmation. If dedicated local isolation or a provider adapter is missing, report a blocker; do not substitute a fake trajectory and call it live success.

The Xiam evaluation command and full end-to-end live scoring are deliberately routed to the local-only Section 16 subtask. No command, provider, or scoring implementation is claimed by this design.

### Source basis

This non-normative plan is informed by Anthropic, [“Demystifying evals for AI agents” (2026-01-09)](https://www.anthropic.com/engineering/demystifying-evals-for-ai-agents), and OpenAI, [“Evaluation best practices”](https://developers.openai.com/api/docs/guides/evaluation-best-practices). The NEXIAM isolation, authorization, privacy, and human-confirmation requirements above remain controlling.

## Architecture snapshot and reference contract

This is the intended contract used to assess future conformance, not a declaration that the current implementation is final, drift-free, or production-certified:

- NEXIAM remains a modular monolith. Domain-owned Actions, Queries, and deterministic evaluators are authoritative and independent of Laravel AI, provider SDKs, prompts, and Xiam.
- Human HTTP controllers remain distinct, thin Laravel adapters using FormRequests, GF-21 authorization, and ordinary Actions/Queries directly. Xiam remains a distinct AI adapter, with read/propose tools crossing its gateway and confirmed commands resolved privately through the application boundary.
- A bounded model-led orchestrator selects among legal tools; it does not own domain rules, authorization, or command execution.
- A canonical, versioned proposal carries normalized command input and human-readable impact. Human confirmation reauthorizes current target scope, reruns shared domain preflight, and invokes the ordinary Action; domain effects, audit/outbox, and durable receipts obey atomic/idempotent recovery contracts.
- Evidence is source-backed, purpose-scoped, fresh, destination-safe, and represented through a durable versioned view whose snapshots, stream, reload, status, and actual receipt agree.
- TaskGrants are reserved for genuinely multi-step workflows that require persisted progress across steps/navigation/retries/human decisions; simple reads and propose→confirm do not require a workflow engine.
- GF-21 remains the authorization decision authority. Provider, browser, model, and presentation projections cannot widen it.

The current implementation's conformance gaps and proof debt are tracked explicitly in `tasks.md` §17 and the domain-owned `action-core-authority-realignment` change. Existing live-model, actual rendered browser confirmation, and judge-calibration blockers remain in §16.4–16.6. Historical evidence remains historical and does not certify this contract.

## 22. Role-Safe Navigation and Contextual Applicant Office Inquiry (pending plan)

This is a shared Xiam projection/discovery correction, not a new domain engine. Admission owns actor availability, index/opaque-resource behavior, the owned synthetic fixture and canonical demo discovery under `applicant-office-inquiries-and-xiam-handoff` tasks 9.1–9.4. Existing eligibility and office-inquiry Actions/Queries/preflight remain authority; `action-core-authority-realignment` remains the inventory/sequence owner, not blanket domain implementation permission. Reuse `ApplicantNavigationBuilder`, `ApplicantActionMenuQuery`, current GF-21/`ApplicantOfficeInquiryAccess`, existing route/page-pack registration, `ToolPolicyGate`, `AssistantToolGateway`, `ProposalService`, and typed proposal/confirmation UI. Do not fork an authorization matrix, publish broader role grants, expose arbitrary URLs, duplicate office inquiry Actions, or add an intent engine.

### Owned reference projection

The server computes one fresh, actor/session/institution/page/domain-state-aware set of versioned navigation references from existing authorized navigation and menu/action projections. Each reference carries a stable server-owned ID, label, named-route destination, permitted context, and source/provenance; route parameters come only from authorized owned queries. Model output may select an exposed reference ID but cannot create or edit IDs, URLs, route parameters, scope, destination, or authorization. A page pack is relevance context, never permission. Cross-page discovery may expose a registered tool when its existing policy and live actor/domain checks permit it; absence of a current page-pack key alone does not deny access.

For applicants, the official `/applicant/inquiries` destination and inquiry proposal tools appear only when fresh `ApplicantOfficeInquiryAccess`/GF-21 and the explicit synthetic registry gate pass. Use existing applicant navigation/menu infrastructure rather than a second Xiam-only menu. Keep denied index presentation in the applicant shell; retain opaque 404 for foreign/unauthorized owned resources and safe JSON responses for APIs. An ineligible/unregistered principal receives a specific unavailable state; no disabled-looking contact affordance or broad claim that staff contact is unsupported.

### One safe navigation release path

At the shared `ProcessXiamRun`/`OutputFirewall` boundary, validate typed navigation references independently from prose and citations. Only server-issued, currently permitted references may cross stream, durable event, snapshot, reload, or history projection. Forged, malformed, external, staff-only, unavailable, stale, or revoked route claims MUST NOT produce actionable links in any channel; rejected navigation claims use the safe answer projection rather than being restyled as links or trusted because they were persisted previously. Keep citations as evidence UI, not Visit actions. History answer references are reprojected against current principal, route/context, eligibility, and revocation before exposure; prior prose cannot authorize a new link. Follow/visit endpoints reauthorize with fresh GF-21 and domain state.

The client renders only the typed validated destination as the existing Inertia `Link` + `Button` Visit action. Raw Markdown/local-route-looking text is not clickable and any parser filtering is defense-in-depth, not authority. Preserve prose, citations, mood processing, and existing proposal-confirm semantics outside the unsafe navigation projection.

### Contextual handoff behavior and acceptance

Keep tool choice model-led under D-XIAM-02; no keyword/regex intent routing, manual mode toggle, new skill cursor, or TaskGrant solely for propose→confirm. For an eligible registered synthetic applicant asking “Can I chat with a staff member? I want to switch courses,” Xiam can identify currently available Registrar/Guidance inquiry destinations, ask only for missing recipient/course/detail needed by the existing proposal contract, then present the official bounded office-inquiry proposal after sufficient user-authored content. It MUST NOT perform or imply an automatic course change, forward the transcript, promise an unavailable office, or send before authenticated confirmation. For an unregistered actor, state only that office inquiries are unavailable for this account and provide no link/proposal; never relax registration or privacy gates.

Stale or revoked history links disappear from the fresh history projection even if the earlier answer remains in conversation text. Cover role/ownership, forged and staff-only URL output across streaming/persistence/snapshot, typed Visit rendering, exact eligible sample proposal with no pre-confirm write/course mutation, unregistered unavailable behavior, and stale/revoked history-link suppression. Keep deterministic fake integration distinct from any live model behavior claim.

Dependencies: Admission inquiry tasks 9.1–9.4 own availability, actor-safe page state, fixture/discovery, and actual-account provenance; existing eligibility/Action core contracts stay authoritative. Xiam tasks 22.1→22.2→22.3 and 22.4→22.5 sequence cross-cutting projection and proof; see `tasks.md` for explicit gates.

## Approved panel status and mode-preference correction (2026-10-05)

This founder approval supersedes only the no-manual-toggle clauses of D-XIAM-02 and its historical reconciliation above. Keep one model-led agent and the server-owned hard ceiling. Persist a validated preference in the authenticated session, isolated by actor/surface; never trust browser mode/storage/prompt claims. Project acknowledged `active_mode` and `interaction_modes` in XiamSessionView. Bind that preference into the persisted turn before queued execution. Inquiry intersects the current policy with read-only discovery/invocation; Assistant adds no permission. Switching is not consent to execute a proposal, does not start skills or turns, and pending/busy/error states cannot claim success. Demotion reuses epoch transition to invalidate pending proposals and revoke grants; old confirmation cannot recover unconfirmed work.

UsageBudgetService remains the accounting authority. Its actor-scoped view must use the same tier and counted reservation states/credits as enforcement, including zero and unlimited caps, and configured period/reset semantics. Page share, turn acceptance/quota rejection and snapshot consume that view; the mounted panel refreshes from server responses rather than optimistic message counts. Preserve available ordinary controls when exhausted. Empty loaded history displays a short beta/verification/privacy warning without a modal or new persistent onboarding store.

Trace: PRESERVE legacy AiCompanionChatWidget empty privacy guidance and Portal/AiCompanionController bounded chat shape; REWRITE stale quota/mode claims under FR-056–058, GF-21/GF-22 and current exact-proposal/epoch contracts. Scope: shared Xiam panel for applicant/staff, loading/empty/pending/acknowledged/denied/busy/conflict/error/exhausted states, no domain data or audit mutation except existing Xiam preference/epoch work. Current synthetic fixtures/credentials and ordinary feature URLs remain unchanged. Later public grounding/evaluation/classification notes in HANDOFF confer no ingestion or domain-rewrite authority.

### Preference storage and recovery detail

The preference value is an authoritative cache record bound to server actor/surface and the actual authenticated Laravel session ID, with expiry bounded by configured session lifetime. It is not stored in the Laravel session attribute bag: concurrent ordinary GET requests can save an older bag after mode acknowledgement and otherwise restore a broader preference. Existing cache infrastructure is reused; no schema or dependency is added. Serialized Xiam writes hold a session-lock lease longer than the configured run deadline plus cleanup. Cache read/write failure returns the fixed `mode_session_unavailable` error without raw exception data or success acknowledgement; ordinary page projection suspends only Xiam, shows Inquiry/empty modes and real ledger usage, and preserves manual controls.

The client adopts context epochs from matching accepted/final/clear acknowledgements. Actor-scoped usage may refresh across same-principal navigation; preference acknowledgements retain the stronger context fence. Every authoritative epoch change, including reconciliation after a lost demotion response, refreshes existing proposal metadata without rehydrating transcript history. Acknowledgement feedback is also visible inside the panel so applicant shells need not rely on a layout-owned toast host.

## 25. Reviewer-led Apply execution and complete value presentation recovery (2026-10-08; planning only)

### Scope, authority and observed proof

Founder requested probing the reported exam-create Apply exception and thorough reviewer planning for **all** Apply-card data, not only table layout or date formatting. Two independent read-only reviewer slices inspected execution adapters and presentation. This is a current-source audit, not attribution to a particular patch. No production code, database state, model request, seed, test, formatter or build changed during planning.

Read-only Compose reflection observed `CreateExamSession::handle` requires seven arguments: `cycle`, `room`, `code`, `startsAt`, `effectiveEndAt`, `actor`, **`seatingMode`**; Booklet, arrangement, notification policy and profile are optional. Both `ExamSessionCreateHandler.php:132,147` pass six. The reported failure is ground truth and was not replayed. A second bootstrapped Compose catalog probe observed **31 registered Propose tools**. Three Registrar enrollment tools are gateway-retired, leaving 28 potentially dispatchable registrations; this is not proof of actor availability or execution success.

This change owns normalized Xiam proposal propagation, presentation, disclosure, transport/history and confirmation orchestration. Seating selection belongs to `exam-seating-mode-and-booklet-distribution-policy`; exact kit applicability/pins to `versioned-test-kit-bundle`; profile/metric semantics and scoring recovery to `versioned-test-instruments-and-scoring`; retired enrollment reconciliation to `admission-clearance-boundary-and-workflow-cohesion`. Do not infer new domain semantics from this inventory. The current publication source has advanced beyond the earlier audit: preflight and Action select the session's stored `test_kit_version_id` and selected acceptance receipt, not the first active matching kit. The remaining Xiam-to-domain binding gap is to include and propagate the exact kit/version, manifest and selected receipt pins through fingerprint, canonical command, confirmed execution and replay. This does not establish genuine source/right evidence or physical qualification.

Trace: preserve legacy focused scheduling room/date/time/create journey and 12-hour display evidence from `Admin/TestScheduling/Create.svelte`, `Show.svelte` and `Admin/ExamSessionController.php`, using the seating owner's TRACEABILITY EXMODE-S02/S03; rewrite unsafe/incomplete assistant projection under FR-008–016 and FR-056–058, GF-21/GF-22, existing exact-action/receipt requirements and this section. Founder has now approved `Asia/Manila` for this Apply display only; legacy remains UX evidence, not authority for other timestamp surfaces. Preserve incumbent Xiam dock/avatar, creation/edit shape and compact committed default. No new universal screen/workflow engine.

**Founder temporal decisions (2026-10-08; binding for this Apply view only):** display instants only in `Asia/Manila`, with an explicit timezone label; accept only RFC3339 timestamps ending in `Z` or a numeric offset, normalize to UTC before persistence and digest, preserve whole seconds, reject fractional seconds and offsetless values. Date-only values remain calendar dates and are never zone-shifted. Display in readable en-US 12-hour AM/PM form, retain nonzero seconds, and show absolute dates for both interval endpoints. No browser-local or implicit legacy zone fallback. This does not change unrelated ordinary human timestamp policy.

**Disclosure decision:** the approved field-allowlisted browser projection and separately minimized provider projection remain distinct. Existing inquiry authority already permits the same authenticated applicant to review only that applicant's exact normalized inquiry draft, and §25 permits complete exact review of normalized reasons/text when the owning purpose authorizes it. This is not authority to echo browser content to providers or to expose clinical history, protected exam content, credentials, raw identifiers, hashes, or unrelated private text. Every non-inquiry reason/text field remains purpose- and owner-specific; unsupported classification blocks that proposal path and hands off to its ordinary page rather than truncating a material command.

Story XIAM-APPLY-01: an authorized actor reviews every consequential accepted/defaulted choice with readable typed values, confirms that exact command, and sees the authoritative outcome or actionable denial/recovery. Given stale/denied/invalid/expired/conflicted/unsupported work, no hidden default, misleading success or domain mutation occurs. Capability/resource scope, locks, idempotency, audit and after-commit effects remain the ordinary domain contract.

### Evidence-backed defects and bounded risks

1. **Create signature and input drift:** `CapabilityDefinitions.php` publishes only cycle/room/start/end/code; the handler's command, impact and receipt fingerprint omit required seating intent. Adding an Action default or supplying mode only at commit hides the discrepancy. Normalize the approved ordinary simple-capacity default before proposal persistence, display it, and pass explicit named arguments on both retained execution paths. Advanced seating requires explicit selection and current domain gates; absent material context must be described as draft-only or handed off to the ordinary page.
2. **Alternate ingress loses commands:** `Ai/Skills/SkillToolInvoker.php:140-156` ignores handler `command_input` and filters staff inputs to unrelated session/version/attempt/reason/fingerprint keys, producing an empty create command. Complete the already-approved single-gateway cutover; every temporarily retained ingress must preserve the same normalized command/view until removed. No permanent compatibility shim.
3. **Release execution identity loss:** `Ai/Adapters/LaravelAi/AssistantToolBridge.php:125-127` removes fallback `idempotency_key`; `Handlers/Release/ReleaseResultPublishHandler.php:74-79` requires it and currently receives no server identity replacement. Use stable server-owned execution identity, not provider or confirmation-time random keys.
4. **Exact kit selection is pinned but incompletely bound end-to-end:** current publication preflight and Action select the session's stored kit version and acceptance receipt; the earlier first-active-fallback finding is aged and must not be repeated as current behavior. The remaining gap is binding exact kit/version, manifest and selected receipt pins into the preflight fingerprint and Xiam canonical command, then passing those same frozen pins to confirmed execution and replay. The Test Kit owner supplies the exact contract. Genuine source/right evidence and physical qualification remain separate institutional gates; this plan cannot manufacture or bypass either.
5. **Missing human-review effects:** room suitability/capacity, cycle dates, application-window dates/status, quota program/cycle/notice, correction notes, cancellation reasons, consultation pool/default/referral choices and release document/channel are absent from main diffs. Formatting the remaining rows cannot make these confirmations complete.
6. **Generic and grouped previews:** exam assign/publish/reservation-open/reserve return impact without usable diff; `XiamAssistPanel.svelte:316-365` falls back to generic text rather than actual target/effect. Bulk acceptance nested per-attempt diffs/checks lose fields in flat `XiamProjectorRegistry` projection. Preserve typed groups and safe target labels, not raw candidate reference codes.
7. **Raw values:** exam evaluator flattens ISO endpoints into one string; consultation exposes raw datetime/booking enum. Panel normalization drops field semantics; card interpolates values directly. Card falsiness-based creation/Before checks would misclassify typed zero/false. This is a type-contract defect; current stringified `'0'` is not claimed lost.
8. **Safety/state/history transport:** `requires_reauth` is persisted but omitted from some fresh browser payloads; executing/conflicted/failure events lack exhaustive consumer handling. Cold snapshots apply multiple run events to the latest assistant message, risking overwritten/misattributed cards. Reconcile by owning run/proposal, not last-message position.
9. **Disclosure/error inconsistency:** raw exception messages enter proposal failure events/HTTP errors; wildcard summary and underscore-only page stripping differ from provider projection and snapshot/receipt paths. Browser `isSafeDetail` regex is cosmetic, not a network privacy boundary. This proves inconsistent boundaries, not a demonstrated real-person leak.
10. **Domain-core gates remain separate:** create's shared evaluator covers chronology/room suitability/collision, not all seating/material/profile/kit rules; fresh Action capability/scope parity and some concurrent-confirm behavior remain domain/orchestration acceptance gaps. Do not certify deep invariants through signature matching alone.
11. **Failed nested preflight can still look successful:** current gateway may return outer `CapabilityResult::success` while a proposal handler has `ok=false` or failed preflight. Xiam MUST normalize and reject such a result before actionable proposal persistence; a typed card/checklist is not a substitute for fail-closed control flow.

### Complete bounded producer inventory

All IDs below are `@1` unless marked `@2`. Handler names are under `system/app/Application/Capabilities/Handlers/`; underlying shared evaluators remain domain-owned. Each row is a repair/acceptance target, not exercised success.

| Tool | Exact human-review coverage required |
|---|---|
| admission.office_inquiries.open | Destination office, exact subject and complete multiline body; synthetic eligibility |
| admission.office_inquiries.reply | Owned inquiry context, destination and complete exact reply |
| setup.cycles.activate | Selected/current cycle and activation/no-change effect |
| setup.rooms.update | Room context, capacity and exam suitability, including suitability-only changes |
| setup.quotas.upsert | Program, cycle, zero-capable slots and nullable notice |
| setup.rooms.create_draft | Name/code, capacity and exam-room/space-kind intent |
| setup.cycles.create_draft | School year, semester and date-only start/end |
| setup.notifications.update_admission | Cycle, exact switches and reviewed revision context |
| setup.notifications.update_exam | Cycle, switches and exact ordered reminder offsets with minute units/empty meaning |
| setup.windows.store | Cycle, normalized code/name, opens/closes instants and lifecycle state |
| exams.slot.reserve | Own attempt, session/date/time/room and reservation effect |
| exams.session.reservation.open | Session context, booking effect, reason and reviewed version |
| exams.session.assign | Exact single candidate/session and assignment/capacity effect; no new batch scope |
| exams.session.publish | Session, assigned count and exact approved material/kit intent; fingerprints private |
| exams.session.create | Cycle/room/code, typed start/end, explicit seating and approved draft/material intent |
| exams.attendance.record | Authorized assignment context and present/absent/void transition |
| exams.session.start | Session context and published → in-progress effect |
| exams.session.close | Session context, completion and domain-owned reconciliation effects |
| consultation.session.create | Cycle/room/code, appointment instant and booking mode |
| consultation.session.reservation.open | Session context, open-reservation effect and reason |
| consultation.decision.record@2 | Attempt/encounter, decision, target/default, ordered program pool, notes and applicable reasons |
| consultation.session.cancel | Session, cancellation transition and exact reason |
| admissions.attempt.accept | Exact attempt and pending → accepted/version context |
| admissions.attempt.bulk_accept | Cycle, bounded 1–25 targets, totals/pass/fail/noop and per-target grouped changes/checks |
| admissions.attempt.request_correction | Exact attempt, status effect and complete correction notes |
| assessment.scores.record_manual | Exact grading session/candidate and ordered area/raw integer score changes; no invented norm/percent meaning |
| assessment.grading.finalize | Grading-session context, completeness and finalization effect |
| release.result.publish@2 | Exact prepared document, owned recipient, portal destination and issuance effect |
| registrar.enrollment.stamp_enrolling | Retired: deny execution; safe read-only original historical meaning |
| registrar.enrollment.stamp_enrolled | Retired: deny execution; safe read-only original historical meaning |
| registrar.enrollment.reverse_stamp | Retired: deny execution; preserve attributable original receipt/quota meaning |

Coverage excludes read-tool summaries, general chat Markdown, dashboards/usage, arbitrary test-only catalogs, unpublished/HTTP-only tools, OMR capture, physical provenance and future tool registrations. No additional arity mismatch was found in the other 30 registered adapters; this does not prove their deep domain semantics, authorization or races.

### Per-family legacy, requirement, page/state and Action trace

This trace is planning authority for the Xiam review boundary, not a claim that the domain handoffs or tests are complete. Common requirement/story links are FR-056–058, GF-21/GF-22 and XIAM-APPLY-01. The Action Core `SEVEN-STAGE-ACTION-CARD-MATRIX.md` gives the current cross-domain Action/capability/preflight/receipt baseline; its operation rows are linked below by stage. Where its older operation description conflicts with the current owning OpenSpec, the owner contract wins. Legacy behavior is evidence; reuse the legacy page shape where it exists and rewrite authorization, state, locking, idempotency, audit and trust boundaries. No Xiam-only Action is authorized.

| Registered proposal family | Legacy disposition; FR/BR/story and page/state trace | Ordinary Action, capability/resource scope, transaction/recovery/evidence seam |
|---|---|---|
| `admission.office_inquiries.open@1` | PRESERVE applicant’s voluntary office inquiry and explicit review/send; REWRITE assistant ingress. FR-054/057/058, FR-082, D-079/CAP-028; XIAM-APPLY-01 + `applicant-office-inquiries-and-xiam-handoff/design.md`. Applicant portal inquiry compose/review/sent/cancelled/denied; exact same-applicant normalized draft only. | `CreateApplicantOfficeInquiry`; applicant-owned attempt and approved destination scope. Owner contract requires `CommandIdempotency`, subject/body payload digest without raw text in receipt, fresh authorization before replay, transaction and post-commit notice. Exact replay returns same inquiry receipt; changed payload conflicts; cancel before commit writes nothing. Evidence target: owner Admission inquiry Action/HTTP tests plus Xiam inquiry tests; provider echo prohibited. |
| `admission.office_inquiries.reply@1` | PRESERVE staff’s owned inquiry conversation/reply; REWRITE Xiam path. FR-054/057/058/082, CAP-028; same owner design. Staff inquiry detail/reply/replied/denied/stale. | `SendApplicantOfficeInquiryMessage`; office/inquiry scope, exact same-owned thread and normalized body. Owner contract requires payload-bound key, fresh authorization before replay, durable receipt/transaction and after-commit notice; changed payload conflicts, foreign thread denies. Owner inquiry Action tests + Xiam privacy/receipt coverage. |
| `setup.cycles.activate@1` | PRESERVE legacy cycle setup/list/detail/explicit activation; REWRITE singleton and AI authority under GF-21. FR-056–058 + GF-05/19/21; `UC-SET-002`, staff Setup cycles list/detail/confirm/active-or-conflict. | `ActivateAcademicCycle`; `registrar.setup.manage`, institution plus source/target cycle scope. Owner operation spec governs locks and immutable receipt; failure must preserve current cycle/windows. Stage 1 matrix entry; owner cycle Action tests, stale/concurrent/receipt proof. |
| `setup.rooms.update@1` | PRESERVE room list/edit and separate suitability/capacity controls; REWRITE future-session invariant. FR-056–058 + GF-05/19/21/22; `UC-SET-008`, room edit unchanged/changed/blocked/denied. | `UpdateRoom`; `registrar.setup.manage` / Guidance exam scheduling, same-institution room. Owner setup trace reports room Actions/audit but future-session impact and concurrency depend on the exact Action/test and were not fully inspected; proposal must freshly enforce suitability/capacity without changing published obligations. Lock/idempotency/replay details remain UNVERIFIED until owner trace closes them. Stage 1 matrix / Setup R0455. |
| `setup.quotas.upsert@1` | PRESERVE program/cycle quota configuration and explicit save; REWRITE quota conservation and Xiam projection. FR-056–058 + GF-05/19/21; `UC-SUP-007` in `action-core-authority-realignment/use-case-audit/support.md`; Setup quota list/edit/zero/nullable notice/conflict states. | `UpsertProgramQuota`; exact program/cycle. Current trace identifies role-dependent scope, no expected version/idempotency key and unresolved all-writer lock protocol, including absent quota root. This is owner-blocked: do not claim fresh role-independent GF-21 scope, atomic idempotent replay or race-safe mutation, and do not make Xiam confirmable until the quota owner closes those seams. Owner’s governance tests are not proof for this missing contract. |
| `setup.rooms.create_draft@1` | PRESERVE legacy room index → create → edit/activate affordance; REWRITE validation and authz. FR-056–058 + GF-05/19/21/22; `UC-SET-008`, list/empty/create/validation/created states. | `CreateRoom`; `registrar.setup.manage` and/or `guidance.exam.schedule` with institution scope. Unique scoped code, positive capacity and room-kind intent; receipt/audit and exact replay per Action owner. Stage 1 matrix; Setup create/action tests. |
| `setup.cycles.create_draft@1` | PRESERVE list → create/edit and academic year/semester vocabulary; REWRITE singleton integrity. FR-056–058 + GF-05/19/21/22; `UC-SET-002`, list/empty/create/invalid/created. | `CreateAcademicCycle`; `registrar.setup.manage`, institution scope. Unique code, year/semester and date-only endpoints in the owner Action transaction; immutable receipt/audit; exact replay, chronology/duplicate conflict. Stage 1 matrix. |
| `setup.notifications.update_admission@1` | PRESERVE separate admission-notification configuration; REWRITE exact version-bound policy write. FR-056–058 + GF-09/19/21; setup notification owner handoff; list/edit/revision/stale/denied. | Existing ordinary configuration Action and Registrar setup scope must be confirmed by the communications/setup owner; current inventory confirms the proposal key but does not establish exact Action class, version/idempotency, lock, audit or replay contract. No implicit delivery on config update. Mark those seams UNVERIFIED; stale/unknown settings cannot be silently retried. Stage 1 matrix. |
| `setup.notifications.update_exam@1` | PRESERVE distinct exam notification settings and reminder ordering; REWRITE minute/empty-state semantics. FR-056–058 + GF-09/19/21; same setup/communications owner handoff; list/edit/ordered-empty/stale. | Existing ordinary exam-notification configuration Action and Guidance scope must be confirmed by its owner; current inventory does not prove exact Action class, payload-bound idempotency, lock or replay contract. Preserve exact ordered minute offsets; editing policy must not send notices. Mark seams UNVERIFIED until owner contract/evidence. Stage 1 matrix. |
| `setup.windows.store@1` | PRESERVE intake-window list/create/edit/status affordance; REWRITE lifecycle/timezone and cycle ownership. FR-056–058 + FR-001/002 and GF-05/19/21/22; `UC-SET-003`, window draft/published/closed/invalid/foreign/conflict. | `StoreApplicationWindow`; `registrar.setup.manage`, exact institution-owned cycle. Current trace establishes cycle/window locks, bounds validation and audit in transaction, but no optimistic version or idempotency receipt; upsert-by-code is not proof of exact replay/concurrent safety. Normalize offset-bearing instants to UTC before persistence; cycle/window mismatch denies. `SetupFoundationAuthorityTest` is an evidence target only, not run here. |
| `exams.slot.reserve@1` | PRESERVE applicant schedule calendar and reserve affordance; REWRITE proposal-only gateway preserving own-attempt rule. FR-008/009/010/056–058, CAP applicant own scope; `applicant.choose_slot` and `applicant.schedule@1`; empty/open/full/selected/pending/confirmed/denied. | `ReserveExamSlot`; applicant’s own attempt only, open reservation and available capacity. Lock session/attempt, existing Action receipt identity, exact replay same assignment; no duplicate booking. Applicant schedule page remains manual fallback. Seven-Stage Stage 3; applicant slot owner test target. |
| `exams.session.reservation.open@1` | PRESERVE staff session detail and explicit reservation toggle; REWRITE exact state transition/version handling. FR-009/056–058, GF-21/22; `EXMODE` session lifecycle, published/staff-only/open/denied/stale. | `OpenExamSessionReservation`; `guidance.exam.schedule`, same-institution session and active cycle. Lock session/version, Action receipt/audit; exact replay no duplicate transition, stale version repropose. Seven-Stage Stage 3 and exam publication owner tests. |
| `exams.session.assign@1` | PRESERVE scheduling roster and single-candidate assignment; REWRITE scope/capacity race handling. FR-008/011/056–058, GF-21/22; `EXMODE-S02/S03`, roster/empty/capacity/assigned/denied/stale. | `AssignApplicantToExamSession`; `guidance.exam.schedule`, exact accepted attempt and same-cycle session; no batch scope. Planning mutex + ordered attempt/session locks, Action receipt/audit; replay same assignment, conflicting/stale schedule denies. Stage 3. |
| `exams.session.publish@1` | PRESERVE legacy detail → review readiness → publish; REWRITE with current session-pinned exact materials, never first-active resolution. FR-008/056–058/039–041/086–087, BR-018/031/035; `EXMODE` and `exam-session-publication-authority`, ready/blocked/stale/published. | `PublishExamSession`; `guidance.exam.schedule`, exact same-institution session, fresh material/kit/profile constraints. Exact session/roster/material/kit/version/manifest/selected receipt must bind preflight fingerprint and Xiam command; owner transaction lock order and execution receipt/audit. Stable identity replay; changed pins conflict. `new_use` remains blocked by genuine source evidence and physical qualification; no successful institutional publish is promised. Stage 3 and versioned-test-kit-bundle owner tests. |
| `exams.session.create@1` | PRESERVE legacy session list → create/edit → detail, room/date/time and 12-hour feel; REWRITE Xiam command. FR-008/056–058, GF-21/22; EXMODE-S02/S03, simple-draft/no-write/invalid/overlap/created. | `CreateExamSession`; `guidance.exam.schedule`, active institution/cycle/room. Explicit `seating_mode=simple_capacity` in normalized command before persist; Action named parameter on both retained paths. Transaction/receipt binds all exact fields; same identity replay, stale overlap no-write. Seven-Stage Stage 3; `XiamFullSetupAndOperationsChatEvalTest` and full pipeline are targets, not evidence. |
| `exams.attendance.record@1` | PRESERVE monitoring roster’s present/absent/void controls; REWRITE proctor-duty and downstream reconciliation boundaries. FR-015/056–058, GF-21/22; monitoring assigned/attendance states, allowed/denied/closed. | `RecordExamAttendance`; `guidance.exam.schedule` plus assigned proctor duty, exact session assignment. Lock attendance/assignment and audit receipt; exact replay, correction/void only under owner transition rules; closure reconciles submission. Stage 4. |
| `exams.session.start@1` | PRESERVE session monitoring start affordance; REWRITE actor-duty and transition checks. FR-014/056–058, GF-21/22; published/scheduled/ready/in-progress/denied/stale. | `StartExamSession`; schedule capability plus required current session/proctor duty. Lock session/version; receipt/audit; exact replay preserves started state, late/invalid transition denied. Stage 4. |
| `exams.session.close@1` | PRESERVE monitoring close workflow; REWRITE atomic attendance/submission reconciliation. FR-016/056–058, GF-21/22; in-progress/attendance incomplete/closed/reconciled/conflict. | `CloseExamSession`; schedule capability plus assigned duty and exact session. Transaction owns close and reconciliation atomically, records receipt/audit; same-key replay does not duplicate grading placeholders; unknown commit reconciles original identity. Stage 4. |
| `consultation.session.create@1` | PRESERVE consultation schedule list/create/edit and appointment vocabulary; REWRITE booking-mode/state boundary. FR-056–058/085, D-090, GF-21/22; consultation scheduling page draft/validation/created. | `CreateConsultationSession`; `guidance.consultation.plan` and same institution/cycle/room. Exact explicit offset-bearing interval and booking enum; Action lock/receipt/audit, replay exact creation, conflicts stale. Seven-Stage Stage 6. |
| `consultation.session.reservation.open@1` | PRESERVE counselor session detail and explicit booking opening; REWRITE lifecycle/version. FR-056–058/085, GF-21/22; published/staff-only/open/stale/denied. | `OpenConsultationSessionReservation`; `guidance.consultation.plan` and owned session. Lock session/version, audit/receipt; exact replay preserves open state, stale conflict re-propose. Stage 6. |
| `consultation.decision.record@2` | PRESERVE consultation encounter/decision page and counselor-reviewed program outcome; REWRITE current versioned pool and follow-up semantics. FR-078/079/081/085, D-090, BR-022/024/025; `consultation-delivery-print-and-online-cohesion` and admission-clearance owner; encounter/readiness/decision/pool/follow-up states. | `RecordConsultationDecision`; `guidance.consultation.decide`, exact applicant/encounter/target/pool scope; owner fresh Action contract required. Persist exact choice/default/pool/normalized notes and applicable reasons with Action receipt/audit and approved notification after commit. Replay same decision; stale pool/authority conflicts. Scoring/results prerequisite recovery remains owner-blocked; no inferred result readiness. Stage 6. |
| `consultation.session.cancel@1` | PRESERVE counselor session detail and explicit cancel/reason; REWRITE effects on booked applicants. FR-056–058/085, GF-21/22; session detail confirm/reason/cancelled/conflict; consultation-delivery-print-and-online-cohesion owns current event/cancellation gaps. | `CancelConsultationSession`; `guidance.consultation.plan`, exact session and affected booking scope. Current owner audit says cancellation/assignment generation and notification validity remain incomplete; do not promise generation fencing or delivered notices. Exact normalized reason must be purpose-approved. Lock/idempotency/replay behavior is UNVERIFIED until owner contract; owner task 4.4/4.5 tests required. |
| `admissions.attempt.accept@1` | PRESERVE Registrar application list/detail and explicit acceptance; REWRITE readiness/assignment side effects. FR-077/056–058, GF-21/22; `admissions.index` → attempt detail pending/under-review/accepted/denied. | `AcceptAdmissionAttempt`; `registrar.applications.accept`, exact attempt/cycle. Attempt lock + planning mutex, receipt/audit, assignment dispatch after commit; same-key replay no duplicate assignment; terminal/stale conflict. Seven-Stage Stage 2; owner admission tests. |
| `admissions.attempt.bulk_accept@1` | PRESERVE bounded multi-select acceptance where existing Registrar UX supports it; REWRITE complete reviewed per-attempt grouped outcome, cap 1–25. FR-077/056–058, GF-21/22; list selection/review/pass-fail-noop/partial denial. | `AcceptAdmissionAttempts`; `registrar.applications.accept`, one active cycle and exact target manifest. The Stage 2 matrix specifies batch planning mutex, ordered locks, phrase and receipt target; current source audit records incomplete authorization/database race and notification proofs, so atomic all-or-none and same-payload replay require owner evidence, not assumptions. >25 denied; changed/stale batch must not partially mutate. |
| `admissions.attempt.request_correction@1` | PRESERVE Registrar detail → correction request and applicant follow-up; REWRITE exact normalized notes and notification truth. FR-001–004/056–058, GF-21/22; correction compose/review/sent/denied. | `RequestApplicationCorrection`; `registrar.applications.correct`, exact attempt and field scope. Owner audit reports attempt state transition and audit, notification intent/after-commit seam; HTTP idempotent/replay semantics are not established. The Xiam path must add proposal identity without claiming retry safety before owner receipt contract; notification delivery remains unverified. |
| `assessment.scores.record_manual@1` | PRESERVE authorized manual score entry; REWRITE safe typed raw integer review, no implicit norm/percent/profile mapping. FR-017/056–058/039–041/065, GF-05/21/22; TIS-S03/S05 and incomplete R1–R12, raw-pending/complete/stale/denied. | `RecordScores`; `guidance.scoring.manual`, exact grading session and roster candidate. Current source can fall back to any active applicant administration and maps construct/code; same-session metric/source/bounds recovery is incomplete and blocks profile scoring. Do not expose that fallback as profile semantics or claim raw integer review is normalized scoring. Owner must bind exact administration/metric before that path is confirmable; Action lock/receipt/audit/replay require owner proof. No random fallback identity or cross-sitting fallback. Seven-Stage Stage 5 and TIS R2/R5/R10. |
| `assessment.grading.finalize@1` | PRESERVE examiner completeness review and explicit finalize; REWRITE exact current requirements/readiness. FR-018/019/056–058/065, GF-05/21/22; TIS-S05/R2/R10, incomplete/ready/finalized/denied. | `FinalizeGradingSession`; `guidance.scoring.manual`, authorized grading session and complete roster. Current source routes Action and evaluator through `AssessmentAdministrationFinalizationPredicate`; this common predicate still permits construct/legacy numeric fallback, so it is not proof of TIS-ready metric/profile semantics. Keep finalize non-confirmable where owner recovery says unsupported; lock/receipt/audit/replay require current owner proof. Stage 5. |
| `release.result.publish@2` | PRESERVE controlled result preparation/release and portal visibility; REWRITE identity and current readiness. FR-030/031/056–058/018–019, GF-21/22; TIS-S05/S07 and Release handoff; ready/released/retracted/denied/stale. | `DeliverResultAction::issuePortal`; `guidance.results.release`, exact owned attempt/document/channel. Server ActionExecutionIdentity supplies stable ledger key; current Action authorization uses non-fresh/unscoped decision and needs its Release owner correction, not Xiam bypass. Authorize exact actor/resource before receipt disclosure; expose an owner-approved replay-before-new-preflight seam so later readiness drift cannot strand committed same-identity result. Transaction creates one release/audit and after-commit notification; no provider or confirmation key. Seven-Stage Stage 5; Release owner tests must cover exact replay and one notification. |
| `registrar.enrollment.stamp_enrolling@1` | RETIRE execution; no new legacy flow preserved as current business behavior. Preserve only authorized original historical receipt meaning. FR-083/D-091 superseded by admission-clearance founder correction, BR-026 history; clearance owner task 5.3/6.6. | Source-observed gateway denial before dispatch; registrations remain and ProposalService has no retirement reconciliation/invalidation proof. Never alias to clearance or dispatch the Action. Preserve immutable original status/quota/receipt and safe read-only history; pending proposals require owner-approved invalidation and awaiting-grant cleanup before route retirement. The owner's checked planning tasks are not completion evidence. |
| `registrar.enrollment.stamp_enrolled@1` | RETIRE execution; external enrollment is not tracked by NEXIAM. Old wording only in authorized labelled history. FR-083 superseded, D-091 correction/BR-026. | Source-observed gateway denial before dispatch; registrations remain and no retirement migration/invalidation is evidenced. No capability grants, mutation, quota change or fabricated receipt. Preserve original same-key receipt and authorized history; invalidate incompatible pending work and clean awaiting grants under the clearance owner's required handoff. |
| `registrar.enrollment.reverse_stamp@1` | RETIRE execution; do not reinterpret a reversal as reopen clearance or erase it. Preserve attributable historical quota/receipt meaning. D-091 correction/BR-026; admission-clearance design §5/§6. | Source-observed gateway denial before dispatch; registrations remain and ProposalService has no retirement reconciliation proof. No reverse write or clearance alias. Existing committed receipt is immutable/read-only; pending proposals require owner-approved invalidation/awaiting-grant cleanup, with quota conservation before registry removal. |

For the 31 rows, source/legacy path, action and state mappings are inherited from the linked owner documents and `action-core-authority-realignment/SEVEN-STAGE-ACTION-CARD-MATRIX.md`; this trace does not promote unverified underlying facts into authority. Each family acceptance still requires its owner's current Action-level fresh GF-21 scope, transaction lock, idempotency/receipt, audit-last/after-commit and recovery contract plus tests of actual domain outcomes. Where the owner has not supplied these seams (notably quota/notifications, consultation cancellation, scoring profile binding, and retirement invalidation), mark `UNVERIFIED`/owner-blocked and do not make that registered tool confirmable until resolved.

### Minimal scalable contract and formatting policy

Keep **canonical command** and **display view** separate. Domain normalization produces exact typed command facts before persistence; command/digest/receipt fingerprint never depend on labels, locale or formatted strings. Derive a small versioned server-owned browser view from those frozen facts and authorized proposal-time references. Carry owning run/proposal, explicit operation kind, action/context, typed sections/fields, before/after/no-change/absence, structured preflight, safety/expiry, exhaustive public state/error and approved receipt references. Do not rebuild command inputs from display text or add a plugin/workflow engine.

Every consequential submitted/defaulted choice needs an exact authorized confirmation field or a documented server-private classification. A classification cannot conceal a material human choice. Missing required effect/type/context means not confirmable, with ordinary-page handoff where exact Xiam review is not permitted. Resolve record labels through scoped Queries and distinguish duplicate names without credentials/private candidate references.

#### Frozen browser wire contract: `XiamProposalViewV1`

The browser receives one strict, versioned envelope from the server projector. The TypeScript surface and PHP validator MUST implement these same discriminated values and reject unknown versions, variants, enum values and extra members; this is a structural contract, not a domain-rule switch.

```ts
type XiamProposalViewV1 = {
  version: 1; proposal_id: string; run_id: string; capability_id: string;
  operation: 'create' | 'update' | 'transition' | 'bulk' | 'send';
  title: string; sections: Section[]; preflight: Preflight; safety: Safety;
  status: 'pending' | 'executing' | 'executed' | 'conflicted' | 'failed'
    | 'invalidated' | 'cancelled' | 'expired' | 'retired';
  confirmable: boolean; error: PublicError | null; receipt: ReceiptView | null;
};
type Section =
  | { kind: 'fields'; key: string; label: string; fields: Field[] }
  | { kind: 'groups'; key: string; label: string; groups: Group[] };
type Group = { key: string; label: string; context: Value; fields: Field[]; preflight: Preflight };
type Field = {
  key: string; label: string; role: 'context' | 'choice' | 'effect';
  change: 'unchanged' | 'set' | 'clear'; before: Value; after: Value;
};
type Instant = { kind: 'instant'; value: string; precision: 'second'; display_zone: 'Asia/Manila' };
type Value =
  | { kind: 'missing' } | { kind: 'null' }
  | { kind: 'text'; value: string; multiline: boolean }
  | { kind: 'code'; value: string }
  | { kind: 'integer'; value: number; semantic: 'count' | 'raw_score' | 'integer'; unit: string | null }
  | { kind: 'boolean'; value: boolean; true_label: string; false_label: string }
  | { kind: 'enum'; code: string; label: string }
  | { kind: 'date'; value: string }
  | Instant
  | { kind: 'interval'; start: Instant; end: Instant }
  | { kind: 'duration'; value: number; unit: 'minute' }
  | { kind: 'record'; label: string; context: string[] }
  | { kind: 'list'; items: Value[]; empty_label: string };
type Preflight = {
  outcome: 'pass' | 'fail' | 'noop' | 'unknown';
  checks: { key: string; label: string; status: 'pass' | 'fail' | 'warn' | 'noop' | 'unknown'; detail: string | null }[];
};
type Safety = {
  tier: 't1' | 't2' | 't3'; confirmation_phrase: string | null;
  requires_reauth: boolean; expires_at: Instant;
};
type PublicError = {
  code: string; category: 'denied' | 'invalid' | 'stale' | 'conflict' | 'expired'
    | 'unavailable' | 'failed' | 'unsupported' | 'retired';
  message: string; remediation: 'repropose' | 'reauthenticate' | 'refresh'
    | 'manual' | 'reconcile' | 'none';
};
type ReceiptView = {
  receipt_id: string; outcome_label: string; confirmed_at: Instant;
  references: { label: string; href: string }[];
};
```
Wire invariants: `instant.value` is an offset-bearing RFC3339 instant already normalized to UTC; `display_zone` is fixed to `Asia/Manila` and precision is whole seconds only. `date.value` is `YYYY-MM-DD` unchanged. `interval` endpoints are both `instant`; record labels/context are scoped and contain no raw IDs/private fingerprints. Empty text/list, null and missing use distinct tags; zero/false stay payloads; `change` carries no-change/set/clear separately. Keys are stable opaque view identities, never applicant codes or database IDs. `sections` preserve semantic grouping and source order. Integer payloads must be safe whole numbers at runtime; semantics/units do not authorize fabricated decimal, percent, score conversion or money formats. Receipt `href` values are server-generated, allowlisted Xiam navigation references, never arbitrary/provider-supplied URLs. Preflight detail is producer-allowlisted purpose-specific text. Provider-safe projection is an independent minimized allowlist, not a serialization of this envelope. The exact same canonical command/digest is used regardless of view label or formatting.

Proposal producers return `mode: 'propose'`, `capability_id`, immutable normalized `command_input`, and `proposal_review: { version: 1, operation, title, sections, preflight, coverage }`. `coverage` is internal and maps every semantic command/effect leaf to a view-field key or explicitly justified internal metadata; it is never sent to browser or provider. A nested handler `ok=false`, failed/unknown preflight, missing/extra command leaf, unjustified coverage or unsupported consequential value MUST fail closed before an actionable proposal is persisted. Keep constructors/validation structural; each family producer provides explicit typed values and owner-approved labels/coverage. Catalog registration or outer result success does not override the nested decision.

| Value class | Required rendering invariant |
|---|---|
| Text/code/multiline | Escaped exact text, meaningful line breaks and full reviewed content; no interpretation of arbitrary prose |
| Date-only | Calendar date unchanged across zones; never UTC-convert and shift the day |
| Instant/interval | Separate typed endpoints, absolute date and explicit zone; both dates for overnight/multiday ranges |
| Count/integer | Group counts, preserve zero; never group identifiers or reinterpret raw integer scores |
| Duration | Explicit exact unit; 90 minutes may become 1 hour 30 minutes, never rounded 2 hours |
| Boolean/enum | Effect-specific approved vocabulary; false distinct from missing, unknown enum not a default |
| Record reference | Safe scoped label plus sufficient authorized disambiguating context; immutable canonical ID remains internal |
| List/group | Ordered typed entries, grouped target changes/checks and explicit empty collection; no object coercion/JSON dump |
| Absence/no-change | Distinguish null, missing, empty text/list, zero, false and unchanged; remove sentinel inference |
| Decimal/percent/money extensions | Not established in current mutation inventory; require precision, unit/scale/denominator or currency authority before publication |

**Approved temporal policy:** apply the 2026-10-08 founder decision above. Normalize an offset-bearing instant to UTC before canonical persistence/digest; reject fractions/offsetless input. Format that instant only in explicit `Asia/Manila`, readable en-US 12-hour AM/PM with nonzero seconds, and show absolute dates for both interval endpoints. `date-utils.js` browser-local behavior and legacy Manila configuration are not authority for other surfaces.

One field-allowlisted **browser-safe** projection serves page props, stream, snapshot/history/reconnect and confirm/replay. The separately minimized **provider-safe** projection must not receive exact private messages/materials merely because the authenticated browser may review them. Protected exam content/keys, private hashes/fingerprints, credentials, arbitrary rows and diagnostic exception text never cross generic display channels. Error code/message/remediation are code-owned allowlists, never arbitrary exception text; private correlated diagnostics stay server-side.

Keep incumbent layout: semantic creation/context sections (description lists), Field/Before/After table only where width permits, accessible stacked rows in the approximately 195px avatar-adjacent slot. Use dedicated grouped/list/multiline sections rather than a universal table. Critical effects are reviewable before Apply; preserve phrase/reauth, keyboard/focus/touch usability, status/alert announcements and reduced motion. Preserve compact completed default; any receipt-detail affordance is read-only and requires explicit acceptance.

### Rollout and execution sequence

1. Record settled temporal/disclosure policy and complete the scoped domain-owner handoffs. Keep institutional publication/source/physical gates and profile-scoring recovery explicit blockers on their own paths; unrelated proposal work may proceed. Select honest ordinary simple draft-create semantics; never promise publication readiness from absent material/kit/profile evidence.
2. Repair exact new-create command propagation and both retained Action callers; shared preflight owns rules. Complete approved obsolete ingress removal and migrate every caller to canonical normalization.
3. Establish the minimal typed browser view and complete all 31 inventory rows, including retired denial/history; bind semantic choices in normalized command/digest/receipt, not display labels.
4. Unify stream/page/history/confirm projection, safety metadata, all ledger states/events and run-owned history; correct public error/recovery and preserve exact safe receipt results.
5. Repair independently evidenced release identity and exact kit propagation with their owners; keep larger scoring/clearance recovery gated rather than silently expanding scope.
6. Integrate renderer changes, then run focused suites and actual compiled authenticated journeys once; record evidence and developer recreation in HANDOFF. No current implementation acceptance is claimed.

Canonical commands and committed Action receipts are immutable. On introducing this frozen v1 contract, all still-pending proposals created under the incompatible prior contract are invalidated and become non-actionable, with friendly guidance to create a new proposal/execution identity and confirm it anew; no in-place display upgrade, default append, command/digest rewrite or confirmation-time inference. Executing work reconciles through its original durable receipt identity; failed history remains failed; exact committed same-key replay returns the original outcome and never repeats domain effects. Safe re-projection reauthorizes the current reader and may minimize protected references without editing the receipt. Historical retired enrollment stays its original history and is never relabeled as clearance.

### Acceptance and proof matrix

| Gate | Consumer-visible proof required |
|---|---|
| New create | No pre-confirm writes; off/on availability still defaults explicitly simple; exact reviewed session/cycle/room/code/start/end/mode and approved material pins persist once, with one audit/receipt |
| Advanced/fresh state | Explicit assigned mode only; disabled/changed policy, foreign/inactive target, overlap, incompatible arrangement/material/profile/kit deny without writes; no silent simple conversion |
| Canonical integrity | Semantic choice changes affect digest/fingerprint; locale/zone display changes do not; every retained ingress stores identical normalized intent |
| Release/kit | Stable server release identity gives one issuance/replay; exact session kit/version/manifest/acceptance receipt pins are propagated and drift rejects; current stored-kit selection is retained, no first-active fallback |
| Retry/atomicity | Serial and concurrent same-key confirm converge on original receipt; different key conflicts; Action/audit exception rolls back; unknown network result reconciles without new identity |
| 31-tool coverage | Real normalized-command/effect mapping and authorized domain outcomes or exact prerequisites for each reachable tool; three retired entries deny; no mocked handler/source-text proxy for semantics |
| Value boundaries | Null/missing/empty/zero/false/no-change; all enums/unknown; ordered pools/scores/reminders; 1/25 bulk groups; long complete multiline messages; IDs unchanged |
| Time | Date-only unchanged; `Z`/numeric offset accepted and UTC-normalized; fractions/offsetless rejected; explicit Manila 12-hour display with seconds and both absolute interval dates |
| Security | Fresh actor/capability/scope/epoch/grant/mode/stop/expiry/phrase/reauth checks; inspect network payloads for private fields and diagnostic paths, not DOM alone |
| History/state | Live stream, page fallback, cursor reconnect, cold reload and replay share safe view; multiple proposal turns retain their own cards; executing/conflicted/failed/expired/invalidated never appear pending/actionable |
| Actual surface | Compiled authorized synthetic journeys at 1440/768/390/320px and ~195px slot; light/dark, keyboard, zoom/reduced motion, no page overflow; exact effects, failure/reload and receipt observed |

Starting evidence targets: `XiamFullPipelineScenarioEvaluationTest`, `XiamProposalSafetyTest`, `XiamApplicantOfficeInquiryTest`, `XiamFullSetupAndOperationsChatEvalTest`, gateway/receipt/stream/snapshot suites and frontend `xiam-proposal-card`, transport/session/panel lifecycle tests. Strengthen existing domain-outcome tests; signatures and catalog counts are guards, not runtime acceptance. Deterministic fake-backed integration is not live-model quality or institutional/physical production proof.

After implementation, actual Compose smoke must use authorized isolated synthetic fixtures: generate a new create proposal, inspect real card, confirm normally, inspect ordinary session page plus read-only session/receipt/audit facts, reload and repeat same key, then exercise one fresh denied/stale case without writes. No reset/reseed/quota change is part of this plan. Deep invariants of all domain Actions, real-provider behavior, historical shapes and institution disclosure/timezone decisions remain explicit verification/authority boundaries.
