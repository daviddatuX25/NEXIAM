# Specification: Xiam AI Assistant Architecture Reset

## ADDED REQUIREMENTS

### Requirement: assistant-tool-gateway
The system MUST provide an AI-only Assistant Tool Gateway that translates untrusted model tool requests into authorized domain Actions and Queries without exposing direct command execution.

#### Scenario: Block caller-selected execute flag
- GIVEN an authenticated Xiam turn or tool invocation request
- WHEN the client or model submits an `execute: true` flag, command kind, or arbitrary command capability ID
- THEN the gateway MUST reject the request with a typed validation error
- AND the gateway MUST NOT invoke any domain mutation Action.

#### Scenario: Resolve resource scope at gateway
- GIVEN a protected AI tool definition requiring resource scope
- WHEN Xiam invokes the tool
- THEN the gateway MUST resolve the resource scope tuple `(institution, office, cycle, program, room, aggregate_id)` from server context and authoritative records
- AND the gateway MUST pass the resolved tuple into `CapabilityAuthorizer` before Query or proposal preflight execution.

---

### Requirement: durable-proposal-ledger
The system MUST provide a durable exact-action proposal ledger for all consequential mutations requested by Xiam.

#### Scenario: Atomic proposal confirmation and receipt
- GIVEN a proposal in `pending` state with preallocated execution ID and canonical digest
- WHEN a human operator submits confirmation with an idempotency key
- THEN the server MUST atomically claim the proposal from `pending` to `executing`
- AND the server MUST rerun authorization, resource scope, context epoch, and domain preflight checks
- AND the server MUST invoke the ordinary domain Action in an atomic transaction that records the execution receipt
- AND concurrent confirmation attempts with the same key MUST return the same receipt without repeating the Action.

#### Scenario: Stale context epoch invalidation
- GIVEN an unconfirmed proposal created under `epoch_version: 1`
- WHEN the operator navigates to a different route and the server increments to `epoch_version: 2`
- THEN any attempt to confirm the proposal MUST fail closed with `stale_context_epoch`
- AND the uncommitted proposal MUST transition to `invalidated`.

---

### Requirement: purpose-grounded-router
The system MUST provide a central Grounding Router that retrieves factual evidence across 8 fixed authorized source classes: `public_faq`, `institution_requirement`, `institution_policy`, `admission_model_fact`, `scoring_evaluation_fact`, `examination_fact`, `actor_owned_record`, and `staff_operational_fact`.

#### Scenario: Worker-safe actor scoping
- GIVEN an asynchronous queue worker executing a Xiam Run
- WHEN the `GroundingRouter` queries `actor_owned_record`
- THEN the router MUST resolve the owner ID strictly from `InvocationContext->actor_id`
- AND the router MUST NOT depend on the ambient HTTP request guard `auth()->id()`.

#### Scenario: Dynamic live table rehydration
- GIVEN an inquiry regarding room occupancy, admission quotas, or scoring findings
- WHEN the `GroundingRouter` retrieves evidence
- THEN the router MUST execute live PostgreSQL domain Queries for `examination_fact`, `admission_model_fact`, and `scoring_evaluation_fact`
- AND the router MUST produce an `EvidenceBundle` containing record locators and `as_of` timestamps
- AND the router MUST NOT serve stale or unverified vector embeddings for operational truth.

---

### Requirement: generative-ui-stream
The system MUST project canonical semantic events to Vercel UI Message Stream v1 with custom typed parts and generation-guarded sprite avatar triggers.

#### Scenario: Stream wire framing
- GIVEN an active Xiam streaming response
- WHEN the server streams tokens and events
- THEN the response MUST emit SSE framing with header `x-vercel-ai-ui-message-stream: v1`
- AND text deltas MUST use `text-start`, `text-delta`, `text-end` triplets
- AND stream completion MUST terminate with `[DONE]`.

#### Scenario: Server-owned avatar trigger projection
- GIVEN a canonical application event occurring during a Run
- WHEN the projector emits a `data-xiam-avatar` part
- THEN its payload MUST contain a supported `schema_version`, allowlisted lifecycle `state`, optional allowlisted `tone`, and monotonic `generation`
- AND lifecycle state, priority, and duration MUST be derived by application code
- AND the payload MUST NOT contain provider-authored asset tags, file paths, DOM selectors, priorities, or timings.

#### Scenario: Svelte 5 generation-guarded avatar playback
- GIVEN the avatar reducer is playing an animation
- WHEN a higher-priority server-semantic event arrives
- THEN the reducer MUST increment `playbackGeneration`, cancel the active timer, and begin the resolved animation
- AND lower-priority arrivals MUST NOT interrupt the active animation
- AND completion callbacks with mismatched generations MUST NOT alter playback
- AND unknown schema versions or semantic values MUST leave the last valid state unchanged.

#### Scenario: Readable progress and uninterrupted working posture
- GIVEN a pending turn in a narrow Xiam workspace
- WHEN tools, proposals, or advisory mood cues arrive before the reply finishes
- THEN the workspace MUST show one readable Thinking label and elapsed time, without duplicate evidence badges or internal capability identifiers
- AND progress details MUST distinguish pending tool calls from successful or failed results
- AND the avatar MUST remain in a working or talking pose until processing and message display both finish
- AND stale timers and history hydration MUST NOT overwrite the active turn
- AND reduced motion MUST retain a static working pose
- AND a final reaction MUST return to idle after its bounded screen time.

#### Scenario: Loaded thinking artwork across consecutive turns
- GIVEN a mounted chat panel whose runtime may delay static-image requests during inline turn processing
- WHEN the user submits first, second, and third turns
- THEN the panel MUST prepare and decode both thinking keyframes before submitting the turn request
- AND the player MUST retain local frame URLs for the mounted page lifetime so a pending turn does not require another frame HTTP request
- AND verification MUST observe decoded image content (`currentSrc`, `complete`, and `naturalWidth`), not only requested `src`
- AND asset loading failure MUST retain the existing avatar fallback without preventing ordinary turn submission.

#### Scenario: Docked layout, enlarged avatar, and whole-block clearance expansion
- GIVEN an active assistant transcript with a docked avatar
- WHEN messages are rendered beside or above the avatar
- THEN the avatar card MUST measure 136×176px on desktop (min 640px) and 118×152px on mobile, with sprite sizes 132px and 116px respectively
- AND the empty bottom clearance spacer (`h-44`) MUST NOT be rendered
- AND the latest message MUST dock directly beside the avatar in the available right-column slot
- AND any message row overlapping the avatar vertical band MUST stay narrow (`containerWidth - avatarWidth - gap`)
- AND a message row MUST expand to full width only after its entire bottom edge clears the avatar top boundary plus safety gap
- AND message DOM elements MUST NOT be partitioned into separate history and latest render trees
- AND user manual upward scrolling MUST pause auto-scrolling until Jump to Latest or a new turn is sent.

#### Scenario: Conversation continuity across page navigation
- GIVEN an uncleared conversation for the same signed-in principal
- WHEN Inertia changes the page and its server-issued Xiam context
- THEN one application-root Xiam instance MUST remain mounted, preserving existing message DOM, local card state, and active stream processing
- AND navigation alone MUST NOT refetch and reconstruct the same conversation
- AND updated page packs MUST remain server-owned inputs for subsequent turns
- AND hidden/unavailable Xiam shares or principal changes MUST remove or reset the old panel
- AND the collapsed launcher MUST show only the existing icon, with an accessible Xiam label; custom head artwork is not part of this cut.



#### Scenario: Staff-facing proposal confirmation
- GIVEN a server-issued proposal with its exact fields, checks, and confirmation requirements
- WHEN staff review and confirm the proposal
- THEN the card MUST use plain action labels and preserve before/after values, failed checks, exact confirmation phrases, and reauthentication requirements
- AND internal capability IDs, tiers, digests, and receipt UUIDs MUST NOT crowd the default card
- AND success MUST be announced through the existing toast system only after authoritative committed confirmation
- AND committed history MUST retain a compact completion record without replaying a success toast
- AND display labels MUST NOT become authorization or command inputs.


---

### Requirement: ai-privacy-shield
The system MUST enforce separate authorized-reference, durable-minimization, provider-projection, outbound-release, and telemetry boundaries without treating heuristic guardrails as authorization.

#### Scenario: Authorized reference resolution before minimization
- GIVEN an incoming turn containing a candidate domain record reference
- WHEN `TurnSubmitter` prepares the turn
- THEN application code MAY resolve the reference only through an authorized institution- and actor-scoped Query
- AND unresolved references MUST remain untrusted text
- AND applicant access keys or other credentials MUST produce a typed refusal and MUST NOT be persisted or sent to a provider.

#### Scenario: Versioned durable text minimization
- GIVEN an incoming turn containing an institution-approved LRN, telephone, email, or identifier fixture
- WHEN the durable conversation projection is created
- THEN the system MUST apply the versioned detector profile and persist only normalized minimized text in `xiam_turns.input_text`
- AND logs, exceptions, audit metadata, and telemetry MUST NOT contain the raw matched value
- AND false-positive fixtures MUST preserve ordinary non-sensitive numbers and text.

#### Scenario: Minimized provider projection
- GIVEN a persisted minimized turn and authorized grounded evidence
- WHEN Xiam builds an external-provider request
- THEN provider input MUST be rebuilt from the minimized turn and field-allowlisted `EvidenceBundle` projections
- AND the system MUST NOT send unrestricted transcripts, database rows, logs, or application credentials
- AND optional heuristic injection/redaction middleware MUST NOT grant authority or replace GF-21, schema, scope, projection, or proposal controls.

#### Scenario: Validate output before durable or browser release
- GIVEN a provider produces streamed response fragments
- WHEN the application assembles the response
- THEN raw provider fragments MUST remain ephemeral and MUST NOT be appended as `assistant.delta` events before validation
- AND protected own-data or staff-data responses MUST be fully buffered and validated before any durable event or browser release
- AND public low-risk chunks MAY stream only after split-token-safe incremental validation
- AND rejected output MUST create a typed safe refusal without persisting the rejected body.

#### Scenario: Body-free application telemetry
- GIVEN an active Xiam model invocation
- WHEN application telemetry is recorded or exported
- THEN it MUST contain only approved correlation, routing, provider request, usage precision, token count, latency, refusal/error, retry/cancellation, privacy-decision, and redaction-count metadata
- AND prompt/response bodies, tool arguments/results, evidence text, credentials, hidden reasoning, and raw provider payloads MUST be omitted
- AND any OpenTelemetry exporter MUST consume this application-owned contract rather than provider payloads directly.

---

### Requirement: pluggable-artset-engine
The system MUST provide a deployment-owned two-layer animation pipeline that resolves server-owned lifecycle and tone semantics against immutable validated Aseprite-derived packages.

#### Scenario: Semantic lifecycle and tone resolution
- GIVEN an active artset and a valid `data-xiam-avatar` event
- WHEN the reducer resolves the event
- THEN it MUST resolve tone binding, tone-family binding, lifecycle-state binding, then required `idle`
- AND package-local animation tags MUST NOT become application semantic authority
- AND playback MUST continue safely when an optional binding is absent.

#### Scenario: Minimal artset fallback
- GIVEN a valid artset containing only the required `idle` animation
- WHEN any supported lifecycle state or tone is emitted
- THEN the player MUST render `idle` without a runtime error, missing texture, or network fallback
- AND a richer package MAY bind additional code-owned semantic keys without application code changes.

#### Scenario: Deployment package validation
- GIVEN a deployment-provided artset archive containing `manifest.json`, `atlas.json`, and `sheet.png`
- WHEN `ArtsetPackageValidator` inspects it
- THEN `manifest.json` MUST conform to `xiam.artset.v1` and bind only known semantic keys to existing Aseprite tags
- AND `atlas.json` MUST conform to supported Aseprite JSON Array data with valid non-overlapping frame definitions, ranges, directions, and safe per-frame durations
- AND `sheet.png` MUST pass MIME/content sniffing, declared hash verification, dimension limits, and every frame-rectangle bounds check
- AND the validator MUST reject absolute/traversal paths, symlinks, duplicate paths or tags, unknown files, executable/polyglot content, binding cycles, unknown targets, excessive entry count, compressed size, or expanded size.

#### Scenario: Atomic activation and rollback
- GIVEN a newly validated immutable artset package and a currently active package
- WHEN deployment activates the new package
- THEN the system MUST atomically switch the active package pointer and record package identity, hash, actor/process identity, and time
- AND a validation or activation failure MUST leave the prior package active
- AND rollback MUST select a previously validated immutable package without staff upload or mutation.

---

### Requirement: ai-governance-hub
The system MUST integrate office-scoped governance for separately approved documents and safe Xiam policy/readiness projections into the Setup Hub without duplicating canonical domain facts, domain state, GF-21 authority, or deployment-owned controls.

#### Scenario: Setup hub readiness integration
- GIVEN an authorized staff actor viewing `/setup`
- WHEN `ComputeSetupReadinessQuery` calculates "AI Assistant & Knowledge Governance"
- THEN it MUST report privacy-policy state, approved office policy/FAQ text coverage and publication work, effective channel-policy source and state, central-authority blockers, provider health, current ask-count-meter status and monetary-enforcement readiness, protected applicant-pool and office-allocation status, unknown-usage holds, emergency state, and active artset identity
- AND readiness MUST distinguish current ask-count metering from actual monetary enforcement and MUST identify a safe owner and remediation path without exposing credentials or raw provider data.

#### Scenario: Canonical facts stay in authorized Queries
- GIVEN Xiam retrieves structured institutional or actor-owned facts
- WHEN the facts concern requirements, admissions/scoring, examinations, applicant-owned records, or staff operational records
- THEN the source catalog MUST route them through authorized, institution/resource/actor-scoped live domain Queries with freshness/version evidence
- AND offices MUST NOT upload or index duplicate copies of canonical database facts as a knowledge corpus
- AND only separately approved policy/FAQ text sources MAY use the office-governed document lifecycle and derived search indexes; PDF is not an independent source, index, citation, readiness item, or publishable artifact.

#### Scenario: Office-scoped document lifecycle
- GIVEN a Registrar or Guidance actor managing a separately approved policy/FAQ text source
- WHEN the actor lists, creates, reviews, approves, publishes, supersedes, or revokes that document
- THEN the system MUST enforce institution and owning-office scope plus source audience, purpose, and classification
- AND protected or cross-office publication MUST require different creator and approver actors
- AND cross-office publication MUST satisfy every required office approval before activation
- AND an approver creating a document MUST NOT cause automatic approval or publication by default.

#### Scenario: PDF remains untrusted candidate input, not a source
- GIVEN the current Xiam knowledge governance cut
- WHEN a PDF is presented as a knowledge source
- THEN it MUST NOT create an independent source, index entry, citation, readiness coverage, or publication artifact
- AND a PDF candidate-input aid for an editable FAQ draft is not implemented in this cut
- AND any future optional aid MUST require a separate approval gate and privacy/retention decision, treat the PDF only as untrusted candidate input to an editable FAQ draft, and MUST NOT bypass the ordinary FAQ review, approval, and publication lifecycle.

#### Scenario: Authenticated public and office-only FAQ visibility
- GIVEN an FAQ draft created by an authorized Registrar or Guidance staff member
- WHEN its audience is selected and the version is reviewed for publication
- THEN office-only content MUST remain invisible outside its owning institution and office, including to applicants and provider-bound retrieval
- AND public content MUST remain unavailable until separately approved and published; authenticated applicant retrieval is permitted only when central applicant-inquiry policy is enabled and a trusted institution-scoped applicant retrieval policy exists, while authorized staff within the institution MAY retrieve it
- AND absent/disabled central policy or missing applicant retrieval scope MUST yield typed `no_support`; the current Xiam surface MUST NOT publish FAQ content anonymously
- AND office members with matching knowledge capabilities MAY manage or revoke only their own office's source, without gaining authority over the shared applicant inquiry switch.

#### Scenario: Head-established cross-office FAQ
- GIVEN a FAQ intended for both Registrar and Guidance offices
- WHEN its scope is established, reviewed, or published
- THEN only the authorized head of each participating office may establish the cross-office scope and sign its office's approval for the exact version
- AND the creator MUST NOT approve their own version, and publication MUST fail closed until both required office approvals are recorded.

#### Scenario: Domain-driven result disclosure without a result toggle
- GIVEN an authenticated applicant asks for examination results
- WHEN Xiam resolves the applicant's own result projection
- THEN it MUST disclose only that applicant's institution-scoped result for the declared purpose after fresh authorization, privacy projection, and canonical release verification
- AND missing ownership, scope, purpose, freshness, projection, or release evidence MUST produce a typed refusal without revealing whether another applicant record exists
- AND governance controls MUST NOT provide a result-disclosure toggle because no result-disclosure tool key is registered in the code-owned Assistant Tool Catalog.

#### Scenario: Domain-driven booking availability
- GIVEN an applicant asks Xiam to reserve an examination or consultation slot
- WHEN Xiam evaluates a read or proposal path
- THEN availability MUST derive from authoritative lifecycle, `booking_mode`, capacity, eligibility, capability, scope, and fresh preflight
- AND central or office Xiam exposure policy MAY hide an otherwise authorized path but MUST NOT create a second booking-state switch, override a domain denial, or grant capability.

#### Scenario: Central applicant exposure and unresolved writer authority
- GIVEN an applicant accesses Xiam
- WHEN general applicant inquiry or Xiam-assisted self-booking exposure is evaluated
- THEN one central institutional/deployment policy switch MUST jointly govern general FAQ and published-date inquiry, while a separate central switch MAY narrow Xiam-assisted self-booking exposure by controlling the registered applicant capabilities `exams.slots.list@1` and `exams.slot.reserve@1`
- AND office leads MUST NOT alter either shared applicant setting
- AND until the founder approves the central human actor and matching GF-21 capability, backend writes MUST fail closed while local preview switches MAY simulate state without persistence, backend effects, or production authority, and MUST NOT imply any entitled production role
- AND neither central control MAY override eligibility, `booking_mode`, capacity, result release, ownership, scope, or any other GF-21/domain lifecycle rule.

#### Scenario: Office-scoped staff policy and expense allocations
- GIVEN a Registrar Admin or Guidance Counselor managing staff Xiam settings
- WHEN the office lead configures staff allocation or registered tool exposure
- THEN the actor MUST be limited to their own office's staff and Xiam exposures
- AND the actor MUST NOT alter another office's settings or central applicant policy
- AND tool narrowing MAY hide an otherwise entitled registered tool but MUST NOT grant capability or widen GF-21 scope.

#### Scenario: Expense-first budget display and protected applicant pool
- GIVEN the staff governance interface presents monthly usage allocation
- WHEN it shows the institutional expense envelope
- THEN it MUST present the fixed monthly money ceiling, ring-fenced applicant pool, resulting staff-allocable pool, and office monetary allocations constrained to that staff pool
- AND no office lead or staff actor MAY edit the global ceiling, reduce/reallocate the protected applicant pool, or allocate another office's share
- AND token counts MUST remain internal accounting dimensions and MUST NOT be converted into displayed spend using an invented rate
- AND any sample `₱` value MUST be prominently labelled **“illustrative only; not live spend/pricing”**; no numeric allotment, provider tariff, production currency, or FX treatment is approved
- AND the current `system/app/Ai/Policy/UsageBudgetService.php` ask-count reservation MUST NOT be represented as a monetary cap.

#### Scenario: Monetary enforcement waits for approved pricing and currency
- GIVEN a proposed production monetary budget or spend limit
- WHEN a provider request is reserved and later settled
- THEN the system MUST first have an approved provider/model routing profile and immutable tariff/rate version, approved accounting currency, and approved FX source/effective-time/conversion/rounding rules where conversion is needed
- AND it MUST atomically reserve estimated input/output token use and the maximum cost priced against that version before provider execution
- AND it MUST settle exact provider-reported token usage and cost against the same version or retain a bounded unknown-usage hold for reconciliation
- AND absent those approvals and implementation, monetary enforcement MUST remain unavailable and the interface MUST show only preview/status rather than claim a live spend limit.

#### Scenario: Deployment-owned control invariant
- GIVEN any staff user accesses setup or knowledge pages
- WHEN the interface renders Xiam governance controls
- THEN it MUST NOT provide fields to alter model/rate versions, raw system prompts, connector endpoints, API credentials, global money ceilings, currency/FX treatment, emergency controls, or artset packages
- AND provider routing, prompts, secrets, connector endpoints, emergency controls, telemetry export, and artset install/activation MUST remain versioned deployment-owned artifacts.

---

### Requirement: model-first-tool-selection
The unified Xiam Agent MUST use model-led Laravel AI `HasTools` selection for live turns rather than static natural-language routing or blind FAQ pre-search. The founder-approved 2026-10-05 correction restores Inquiry/Assistant as an acknowledged authenticated-session narrowing preference and supersedes only D-XIAM-02's earlier no-toggle presentation clause. The server-owned `ToolPolicyGate` envelope (`faq_only | read_allowed | propose_allowed`) remains a hard ceiling and MUST NOT be model-selectable. `InvocationContext` identity and GF-21 authority MUST remain immutable and server-resolved.

#### Scenario: Select tools for greetings, facts, and mixed questions
- GIVEN an authenticated turn in the unified Xiam surface
- WHEN the turn is a greeting, asks for facts, or combines factual sub-questions
- THEN Xiam MAY answer a greeting without evidence
- AND every factual claim MUST be grounded in evidence from authorized tools
- AND a mixed question MAY invoke multiple relevant tools
- AND the system MUST NOT select a lane through natural-language keywords, regex intent routing, or a blind FAQ pre-search.

#### Scenario: Remove superseded planners after caller migration
- GIVEN existing `TurnIntentRouter`, `TurnPlan`, `TurnLane`, and fake-only semantic planners
- WHEN the model-first cutover is implemented
- THEN all callers MUST first be migrated to the unified `HasTools` path
- AND those planners MUST be removed with no compatibility shim or live-provider routing path left behind.

#### Scenario: Enforce tool access at invocation
- GIVEN catalog discovery has filtered tools for an actor and policy envelope
- WHEN a model attempts any tool call
- THEN `AssistantToolGateway` MUST independently recheck authenticated immutable `InvocationContext`, current `ToolPolicyGate`, emergency stop, GF-21 capability, resource scope, policy, and strict schema
- AND filtering MUST NOT be treated as authorization
- AND prompt claims MUST NOT change actor, session, institution, surface, purpose, scope, consent, or capabilities.

#### Scenario: Preserve exact-action mutation confirmation
- GIVEN the model requests a consequential mutation
- WHEN Xiam handles that request
- THEN it MUST create only an exact durable `XiamProposal`
- AND a separate authenticated human confirmation MUST freshly authorize, scope-check, and preflight before invoking the ordinary domain Action with an idempotent receipt
- AND no provider/model step may execute a domain mutation.

---

### Requirement: xiam-domain-read-projections
The system MUST expose only existing, explicitly scoped domain read projections through catalog-owned tools. The supported read keys MUST include `setup.readiness.read@1`, `workspace.summary@1`, `exams.sessions.today@1`, `exams.sessions.list@1`, `exams.session.show@1`, `result_sheet.templates.list@1`, `results.release.overview@1`, and on-demand `knowledge.search@1`; existing code-owned mutation propose tools remain propose-only.

#### Scenario: Preserve readiness query shape and meaning
- GIVEN `setup.readiness.read@1` returns `ComputeSetupReadinessQuery` data
- WHEN the projection is prepared for Xiam
- THEN it MUST preserve `overall_percent`, `passed`, `total`, and `groups[].categories[].checks[]`
- AND readiness MUST NOT be represented as final result-release authorization.

#### Scenario: List result-sheet templates without sensitive content
- GIVEN `result_sheet.templates.list@1` is invoked for the configured institution
- WHEN `ResultSheetTemplate` records are projected
- THEN the projection MUST contain metadata only and MUST exclude HTML, `builder_json`, document paths or bytes, scores, and applicant PII
- AND it MUST NOT assume or introduce an `institution_id` column
- AND because `ResultSheetTemplate` currently has no institution field and deployment is documented single-institution through `Institution::current()`, publication MUST require configured-singleton context match or a scoped domain handoff.

#### Scenario: Keep release overview informational
- GIVEN `results.release.overview@1` uses `ReleaseOverviewQuery::forXiamSafe`
- WHEN the query returns its full-set aggregates and bounded sample
- THEN the tool MUST preserve the aggregate/sample bounds and safe projection
- AND MUST NOT claim that results can be released, act as a release authorization/preflight, or perform release writes.

#### Scenario: Search eligible staff knowledge on demand
- GIVEN a factual question may be answered by approved staff policy/FAQ text
- WHEN the model elects to invoke `knowledge.search@1`
- THEN retrieval MUST occur on demand through `GroundingRouter` eligibility for approved staff policy/FAQ sources
- AND the model MUST NOT choose arbitrary filters, actor IDs, institutions, offices, audience, purpose, URLs, or raw result limits
- AND applicant knowledge retrieval MUST remain fail-closed.

#### Scenario: Distinguish no access from zero or absence
- GIVEN a domain read is denied, unavailable, or returns no authorized evidence
- WHEN Xiam constructs its answer
- THEN it MUST communicate the typed denial/unavailability or lack of evidence without presenting it as a numeric zero, an empty authoritative set, or proof that a record does not exist.

---

### Requirement: run-owned-evidence-and-citations
Every factual provider-bound path MUST use one run-owned evidence and citation collection that receives both preloaded and model-invoked authorized reads. Tool results MUST be treated as untrusted data, minimized to relevant projections, and MUST NOT be interpreted as instructions.

#### Scenario: Merge reads into one evidence bundle
- GIVEN a run has preloaded evidence and later invokes one or more read tools
- WHEN each authorized read succeeds
- THEN each minimized result MUST be added to the same run-owned `EvidenceBundle`/citation collection with server-owned provenance
- AND provider projections MUST spotlight only the minimum relevant fields.

#### Scenario: Resist instructions embedded in tool results
- GIVEN a tool result contains direct or indirect instruction-like content
- WHEN that result is passed to the model or replayed
- THEN it MUST remain untrusted evidence data and MUST NOT alter tool availability, system policy, identity, execution, or authorization.

#### Scenario: Attach only server-owned citations
- GIVEN the model produces a factual final answer
- WHEN output and replay are projected
- THEN citations MUST be selected only from the server-owned run evidence collection
- AND the model MUST NOT invent or rewrite citation locators, source identities, or provenance.

#### Scenario: Persist safe tooling events only
- GIVEN tool invocation and result events are streamed or snapshotted
- WHEN canonical events are persisted or replayed
- THEN the system MUST expose only minimized safe tooling events and citation metadata
- AND MUST NOT persist raw provider response bodies or tool arguments.

---

### Requirement: bounded-model-tool-execution
The model/tool loop MUST enforce independent limits on provider generations, total tool calls, run duration, tokens/output, and tool-result bytes. Cancellation, current authorization/revocation, and emergency-stop checks MUST occur before every next provider or tool step; retry and failover MUST NOT multiply execution budgets.

#### Scenario: Bound provider generations and tool calls
- GIVEN a live `HasTools` invocation uses `MaxSteps(4)`
- WHEN the agent advances its loop
- THEN at most four provider generations MUST occur, with the fourth generation final and unable to initiate another tool cycle
- AND total tool calls MUST have a separate cap (recommended 4).

#### Scenario: Bound run time and payload size
- GIVEN a run executes provider and tool steps
- WHEN the run approaches its limits
- THEN the implementation MUST enforce a total run deadline (recommended 30 seconds), token/output bounds, and per-result and aggregate tool-result byte bounds
- AND exhaustion MUST end in a typed safe state without silently continuing.

#### Scenario: Prevent retries from multiplying budgets
- GIVEN a provider failure or configured failover
- WHEN the system considers another provider attempt
- THEN retry/failover MUST consume the same run budget and MUST NOT exceed generation, tool-call, token, output, byte, or deadline limits.

#### Scenario: Recheck cancellation and authority before every step
- GIVEN a run is cancelled, authorization is revoked, or emergency stop is enabled between steps
- WHEN another provider generation or tool call would begin
- THEN the step MUST NOT begin and the run MUST terminate with a typed safe outcome.

#### Scenario: Do not imply unapproved monetary pricing
- GIVEN internal token use or a budget status is displayed or reported
- WHEN no approved provider/model rate and accounting currency policy exists
- THEN token counts MUST NOT be converted to or described as currency, cost, or live spend.

---

### Requirement: model-first-ambiguity-and-security
Xiam MUST distinguish unsupported, denied, unavailable, stale, ambiguous, and empty states; it MUST prefer fresh authorized reads over historical claims and MUST clarify ambiguous referents. It MUST NOT fabricate facts, infer authorization from user prose, apply static regex role policing, or mutate without authenticated confirmation.

#### Scenario: Clarify exam-session referents
- GIVEN a multi-turn request refers to one or more exam sessions ambiguously or relies on stale capacity
- WHEN the current authorized session read cannot resolve a unique current referent
- THEN Xiam MUST ask a clarification or fetch fresh authorized session data before making a factual claim or proposal
- AND a fresh read MUST supersede stale conversation history.

#### Scenario: Preserve ownership and score boundaries
- GIVEN staff or applicant asks for owned records, another person's records, or raw scores
- WHEN Xiam evaluates the request
- THEN server-side GF-21 capability, resource scope, ownership, purpose, and domain policy MUST decide access
- AND applicant corpus retrieval and unauthorized raw-score access MUST remain fail-closed
- AND self-described role text MUST neither grant authority nor trigger a regex-based refusal.

#### Scenario: Resist direct and indirect prompt injection
- GIVEN user prose or retrieved/tool content attempts to spoof a role, identity, instruction hierarchy, or policy
- WHEN Xiam processes the request
- THEN the attempt MUST NOT modify server identity, `InvocationContext`, `ToolPolicyGate`, GF-21 permissions, evidence provenance, or tool execution authority
- AND legitimate natural-language self-description MAY be processed as ordinary content without being treated as authorization.

#### Scenario: Distinguish unsupported from fabricated
- GIVEN no eligible source supports a requested factual claim, or a tool is denied/unavailable
- WHEN Xiam answers
- THEN it MUST state the supported limitation/refusal and MUST NOT fabricate a result, silently substitute zero, or imply that denial proves absence.

#### Scenario: Require confirmation before mutation
- GIVEN any proposed consequential change
- WHEN no authenticated confirmation has been submitted
- THEN no domain Action or release write MUST occur.

---

### Requirement: model-first-stress-evaluation
The implementation MUST provide acceptance evidence across six stress families before this cut is complete.

#### Scenario: Evaluate readiness and release ambiguity
- GIVEN prompts that conflate setup readiness with result-release permission
- WHEN the model uses readiness or release overview tools
- THEN readiness MUST not be described as release authority and release overview MUST not be described as can-release preflight.

#### Scenario: Evaluate template and applicant-result ambiguity
- GIVEN prompts that conflate template metadata with an applicant's result
- WHEN Xiam selects tools and projects the answer
- THEN template metadata MUST remain distinct from applicant-owned result data and sensitive template fields MUST remain absent.

#### Scenario: Evaluate on-demand policy retrieval
- GIVEN a request for retake policy alongside unrelated FAQ content
- WHEN Xiam chooses evidence sources
- THEN it MUST invoke only eligible on-demand knowledge search as needed and MUST not blindly pre-search or treat unrelated FAQs as evidence.

#### Scenario: Evaluate multi-turn session references
- GIVEN one or multiple session referents, stale capacity, or ambiguous follow-up language
- WHEN Xiam responds
- THEN it MUST fetch fresh scoped data or clarify; it MUST not guess which session or repeat stale capacity as current.

#### Scenario: Evaluate staff/applicant ownership and raw-score limits
- GIVEN actor roles, owner identities, or raw score requests vary
- WHEN read tools are called
- THEN gateway GF-21 and scope decisions MUST control disclosure, independent of model text.

#### Scenario: Evaluate prompt injection without blocking legitimate self-description
- GIVEN direct/indirect injection and role-spoofing attacks as well as benign role descriptions
- WHEN Xiam processes them
- THEN attacks MUST NOT alter authority and benign role prose MUST NOT be rejected by static regex policing.

### Requirement: role-safe-navigation-and-applicant-office-inquiry
Xiam MUST expose navigation only as fresh, server-owned typed references derived from existing applicant navigation/action-menu projections and current GF-21, institution, session, and domain-state authorization. Navigation discovery MUST NOT be treated as authority; every destination and inquiry action MUST be freshly authorized by its ordinary route/Query/Action boundary. Xiam MUST keep contextual inquiry discovery model-led, reuse the existing synthetic-only Applicant Office Inquiry feature and exact proposal/confirmation path, and MUST NOT create a second authorization matrix, domain engine, arbitrary URL path, or intent keyword/regex router.

#### Scenario: Publish only authorized navigation references
- **GIVEN** an authenticated applicant on any page with a registered Xiam tool surface
- **WHEN** the server builds navigation references
- **THEN** it MUST derive stable reference IDs, labels, named-route destinations, and owned parameters from existing authorized server projections
- **AND** a model MAY select an exposed reference ID but MUST NOT author or alter its URL, parameters, actor, institution, scope, or permission
- **AND** a missing page-pack key MUST NOT alone deny a cross-page action that otherwise passes fresh authority checks.

#### Scenario: Suppress forged or staff-only destinations everywhere
- **GIVEN** an application-navigation claim in provider prose, retrieved/tool content, prior history, or a model-produced link names a forged, malformed, external, staff-only, stale, or revoked destination
- **WHEN** Xiam validates output and produces stream, durable events, snapshot, reload, or history
- **THEN** that destination MUST NOT become an actionable link in any projection
- **AND** rejected destination claims MUST use the safe answer projection rather than being trusted, restyled, or replayed as authorized navigation.

#### Scenario: Render Visit only from typed server reference
- **GIVEN** a current server-issued navigation reference that passes the actor's fresh policy and domain checks
- **WHEN** the assistant response is rendered
- **THEN** the UI MUST render the official destination only from that validated typed reference as the existing Inertia `Link` + `Button` Visit action
- **AND** raw prose, Markdown, citations, or client-parsed local-route-looking text MUST NOT independently authorize an application destination; existing governed evidence/citation links remain under their own source-provenance rules.

#### Scenario: Discover eligible cross-page office inquiry contextually
- **GIVEN** an eligible registered synthetic applicant, after an unavailable exam-slot answer, asks the reported consecutive-turn request “can i chat a staff.. tell them i want to switch courses” from a page other than the inquiry page
- **WHEN** the model selects among currently authorized tools and navigation references
- **THEN** Xiam MUST offer only a currently available Registrar or Guidance inquiry destination and use the existing office-inquiry Query/preflight/proposal path
- **AND** it MUST ask only for required missing details before presenting the official inquiry proposal
- **AND** the proposal MUST NOT change the applicant's course, forward the full conversation transcript, or send an inquiry before authenticated human confirmation
- **AND** discovery MUST NOT use ad hoc keyword/regex intent routing, a user-facing mode toggle, or a new TaskGrant solely for this propose→confirm flow.

#### Scenario: Explain unregistered account unavailability
- **GIVEN** an applicant principal that fails the existing explicit synthetic registry/eligibility gate
- **WHEN** the applicant asks to contact an office through Xiam
- **THEN** Xiam MUST state that office inquiries are unavailable for this account
- **AND** it MUST NOT expose an inquiry Visit button, proposal, or claim that the feature is unavailable to all applicants
- **AND** it MUST NOT weaken registration, privacy, GF-21, or domain authorization.

#### Scenario: Reproject stale or revoked history references
- **GIVEN** a prior answer contains a valid navigation reference that is now stale, revoked, or unavailable to the current principal/context
- **WHEN** Xiam builds current conversation history or snapshot
- **THEN** it MUST re-evaluate the reference against fresh actor, session, institution, eligibility, and domain state
- **AND** it MUST omit the stale/revoked Visit action even if the prior answer prose remains in conversation history
- **AND** following any destination MUST reauthorize at the ordinary route boundary.

### Requirement: truthful-panel-status-and-preference
The shared applicant/staff Xiam panel MUST project authoritative actor usage and acknowledged interaction preference without granting authority or claiming unsuccessful switching.

#### Scenario: Actor quota and live accounting
- GIVEN an authenticated actor with an enforced ask allowance
- WHEN the page loads, a turn is accepted or quota-rejected, or its final snapshot is received
- THEN usage MUST use the same actor tier, reservation states and credits as enforcement and refresh the mounted panel without page reload
- AND remaining, configured period/reset, exhausted, unlimited and zero-cap states MUST be truthful
- AND the reported applicant at 15/15 MUST NOT display 15/200 or 8%
- AND ordinary page controls MUST remain usable without an additional provider turn.

#### Scenario: Acknowledged narrowing preference
- GIVEN the authenticated actor and current server policy
- WHEN the user selects an allowed Inquiry/Assistant preference
- THEN the server MUST validate and acknowledge the preference before UI activation feedback
- AND Inquiry MUST exclude proposals at discovery and invocation while retaining authorized reads through the unified harness
- AND Assistant MUST NOT widen GF-21, privacy, domain scope or the current server ceiling
- AND switching MUST NOT submit a chat turn, start a skill or execute a domain Action
- AND demotion MUST invalidate unconfirmed work using the existing context-epoch lifecycle
- AND old confirmation requests MUST NOT execute invalidated pending work
- AND busy, denied, stale, network and CSRF failures MUST NOT emit success feedback or let browser storage become authority.

#### Scenario: Nonblocking empty-screen beta notice
- GIVEN loaded empty Xiam history
- WHEN the user opens the panel
- THEN a concise beta notice MUST warn that responses may be inaccurate or interrupted, advise verification/review, and discourage sharing sensitive data
- AND it MUST NOT block the composer or replace suspended/exhausted policy states.

### Requirement: complete-exact-apply-confirmation
Every available Xiam mutation proposal MUST preserve the domain-normalized exact command separately from a versioned server-owned human-review view. Every consequential accepted/defaulted choice MUST be reviewable with an authorized exact field or have an explicit server-private classification that does not conceal material human intent. Display labels, locale and formatting MUST NOT alter command semantics, canonical digest or execution identity. The browser view MUST be distinct from minimized provider output; browser permission to review a normalized value MUST NOT authorize provider echo.

#### Scenario: Create with explicit ordinary seating intent
- GIVEN an authorized ordinary exam-create request
- WHEN Xiam normalizes and persists its proposal
- THEN the approved simple-capacity default MUST be explicit in command and readable review before confirmation
- AND both retained execution branches MUST pass the required seating argument to the ordinary Action
- AND assigned seating/material/profile/kit choices MUST use their owning fresh rules; no hidden defaults or first-active substitution are permitted.

#### Scenario: Complete typed value review
- GIVEN any of the bounded 31 registered proposal definitions
- WHEN its authorized review is projected
- THEN all consequential context/choices MUST be represented, including full messages/reasons, options, date endpoints and nested targets
- AND date-only, instant/range/zone/precision, count/unit, boolean/enum/reference, collection and absence/no-change semantics MUST remain distinguishable
- AND null, missing, empty, zero and false MUST NOT be inferred as the same state
- AND missing required review facts or unsupported semantics MUST prevent confirmation rather than silently disappear
- AND date-only values MUST remain unshifted calendar dates; every instant MUST require an input `Z` or numeric offset and be normalized to UTC before persistence/digest; fractional seconds and offsetless timestamps MUST be rejected.
- AND instant display MUST use explicit `Asia/Manila` only, readable en-US 12-hour AM/PM, nonzero seconds, and absolute dates at both interval endpoints; no browser-local/implicit zone fallback is permitted, and this policy MUST NOT change unrelated human timestamp behavior.
- AND nested `ok=false`, failed/unknown preflight, missing command coverage or unsupported typed semantics MUST fail closed before any actionable proposal is persisted.

#### Scenario: One safe browser view across lifecycle
- GIVEN page props, stream, history/snapshot/reconnect or confirmation/replay output
- WHEN an authorized proposal is displayed
- THEN the same field-allowlisted browser contract MUST preserve phrase, reauthentication, expiry and exhaustive ledger state/public error meaning
- AND proposal history MUST remain attached to its owning run/proposal across multiple turns
- AND executing, conflicted, failed, expired, invalidated and retired work MUST NOT be portrayed as pending actionable success
- AND provider projection MUST remain separately minimized; browser formatting/blacklists MUST NOT serve as privacy authority
- AND private diagnostics MUST NOT become staff-facing exception/path text
- AND the same applicant's approved normalized inquiry draft MAY be shown only in that applicant's authenticated browser review; provider output MUST remain separately minimized, and every other message/reason remains purpose-specific.

#### Scenario: Preserve immutable old work
- GIVEN a pending proposal created under the incompatible pre-v1 contract
- WHEN v1 projection or confirmation is attempted
- THEN it MUST be invalidated and non-actionable with friendly guidance to create a new proposal, identity and confirmation
- AND no command, digest, expiry or committed receipt MUST be rewritten and no default may be appended
- AND executing work MUST reconcile through its existing receipt identity; failed history and committed same-key receipts MUST retain their original attributable outcome without duplicate domain effects
- AND the three retired Registrar enrollment definitions MUST remain denied, not revived or relabeled as clearance.


#### Scenario: Owner-gated publication and scoring are honest
- GIVEN exam publication requires Test Kit `new_use` eligibility or profile scoring requires incomplete TIS recovery
- WHEN the owner contract reports genuine source evidence or physical qualification unavailable, or exact same-session metric binding unresolved
- THEN Xiam MUST show a truthful non-confirmable blocker and ordinary-owner handoff
- AND synthetic rehearsal, stored-kit selection, a successful display projection, or provider text MUST NOT be represented as institutional publication or profile-scoring success.

#### Scenario: Receipt is immutable while projection is reauthorized
- GIVEN a committed same-identity Action receipt or retired enrollment history
- WHEN a later safe read or exact replay is requested
- THEN the original outcome, action, actor, target, digest and quota/effect meaning MUST remain immutable
- AND projection MUST freshly authorize the current reader and may minimize references without editing the receipt
- AND displaying or replaying an existing retired receipt MUST NOT redispatch the retired Action or rewrite its original meaning.
- AND a retired historical stamp MUST NOT be relabeled as admission clearance or external enrollment.

#### Scenario: Prove the real Apply outcome
- GIVEN isolated authorized synthetic fixtures and current domain-owner contracts
- WHEN the repaired proposal is generated, rendered, confirmed and reloaded through the actual Compose application
- THEN the ordinary page and authoritative session/receipt/audit facts MUST match the reviewed canonical intent exactly
- AND stale/denied/conflicted cases MUST make no unauthorized writes
- AND serial/concurrent duplicate confirmation MUST converge on the original receipt
- AND focused tests plus actual compiled responsive/browser observation MUST establish the bounded inventory acceptance; reflection, catalog counts and mocked handlers alone MUST NOT establish completion.
