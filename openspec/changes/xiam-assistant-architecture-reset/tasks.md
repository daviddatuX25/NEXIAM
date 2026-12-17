# Tasks: Xiam AI Assistant Architecture Reset

## 1. OpenSpec Activation & Governance

- [x] 1.1 Create `openspec/changes/xiam-assistant-architecture-reset/` and its planning artifacts
- [x] 1.2 Update the master reference and project context with active Xiam authority

## 2. Cut 0 — Authority Containment & Security Hardening

- [x] 2.1 Remove caller-selected execution and command-kind fields from Xiam ingress
- [x] 2.2 Enforce strict typed input validation without unknown fields or implicit coercion
- [x] 2.3 Implement server-owned `ContextEpoch` transitions that invalidate stale proposals
- [x] 2.4 Replace legacy `nexi_*` persistence with clean `xiam_*` schemas

## 3. Cut 1 — Deep Module Seams & Inbound Adapters

- [x] 3.1 Implement immutable server-resolved `InvocationContext`
- [x] 3.2 Implement read/propose-only `AssistantToolCatalog` and `AssistantToolGateway`
- [x] 3.3 Keep human controllers on ordinary FormRequest, policy, Action, and Query paths
- [x] 3.4 Implement deployment-owned connector allowlists and write-only secret references

## 4. Cut 2 — Durable Proposal and Approval Ledger

- [x] 4.1 Implement atomic `XiamProposal` claim and terminal state transitions
- [x] 4.2 Bind preallocated execution identity into the canonical proposal digest
- [x] 4.3 Implement conservative atomic usage reservation and settlement
- [x] 4.4 Confirm proposals through ordinary domain Actions with idempotent receipts

## 5. Cut 3 — Conversation, Run, and Event Store

- [x] 5.1 Implement Xiam conversation, turn, run, event, and step persistence
- [x] 5.2 Allocate monotonic conversation cursors under repeatable-read locking
- [x] 5.3 Enforce one terminal semantic event per run

## 6. Cut 4 — Purpose-Grounded Retrieval Router

- [x] 6.1 Implement code-owned `GroundingSourceDefinition` entries for the eight fixed classes and route each to an authorized source. Current support is staff FAQ/policy index retrieval and applicant-owned projection; `institution_requirement`, `admission_model_fact`, `scoring_evaluation_fact`, `examination_fact`, and `staff_operational_fact` require scoped live Queries and fail closed until those contracts exist; no independent PDF source class
- [x] 6.2 Resolve queue-worker actors from `InvocationContext`, not HTTP session state
- [x] 6.3 Validate `EvidenceBundle` scope, freshness, and typed refusal behavior for every registered source class
- [x] 6.4 Define code-owned source policies and route every provider-bound factual request through an authorized Assistant Tool Gateway read tool; keep applicant corpus retrieval and structured sources fail-closed until central policy and scoped Query contracts are approved.

## 7. Cut 5 — Stream Projection and Baseline Avatar Engine

- [x] 7.1 Implement Vercel UI Message Stream v1 framing and reconnection projection
- [x] 7.2 Emit versioned typed `data-xiam-*` parts
- [x] 7.3 Implement generation-guarded flat-emotion playback
- [x] 7.4 Deploy the baseline SVG v1 avatar manifest and assets

## 8. Cut 6 — Xiam Clean Cutover and Verification

- [x] 8.1 Rename public routes, components, stores, types, and persistence to Xiam
- [x] 8.2 Remove obsolete universal dispatch, client execution flags, and compatibility shims
- [x] 8.3 Integrate the Section 18 floating workspace and typed stream cards
- [x] 8.4 Complete focused Pest, Vitest, build, and responsive browser evidence
- [x] 8.5 Record the delivered Cut 0--6 handoff and master checkpoint

## 9. Cut 7 — Modular Feature Extension Contract

- [x] 9.1 Define the extension checklist binding legacy disposition, FR/BR, story, page states, Action/Query, GF-21 scope, optional tool definition, and acceptance evidence
- [x] 9.2 Require every new Xiam tool row to name its ordinary human UI/action parity path, privacy projection, confirmation policy, idempotency policy, and owner
- [x] 9.3 Route live `mode=assistant` turns through the unified `laravel/ai` `HasTools`/`HasMiddleware` harness and `ToolPolicyGate`; retain `SkillEngine`/TaskGrant cursors only for genuinely multi-step work per the 2026-09-20 founder lock. Deterministic regex turn planners are fake-provider-only; do not use them for a configured live provider. Requires server-resolved page-pack and TaskGrant binding.
- [x] 9.4 Add developer-ready seed state, login credentials, reset commands, URLs, and golden fixtures for the Xiam extension to `HANDOFF.md`
- [x] 9.5 Prove the live unified agent harness, per-user GF-21 tool filtering, TaskGrant target binding, `ToolPolicyGate` hard control gate, and Exam Session Assistant extension through focused Pest, Vitest, and browser verification
- [x] 9.6 Resolve queued-tool actor and scope from trusted run context, reject handler denial as a typed failure, and prove no ambient HTTP authentication is needed
- [x] 9.7 Bind TaskGrant target and emergency stop, consent and context epoch to every exposed tool call and confirmation; prove demotion, stale grant and cross-target denial
- [x] 9.8 Persist the stable Xiam execution ID in an atomic Examination Action receipt and recover only from exact receipts; prove crash/retry/conflict without duplicate mutation. Delivered under [examination-action-execution-receipts](../examination-action-execution-receipts/HANDOFF.md), reusing the existing D-016 Test Administrator capability and D-088 applicant booking flow.

## 10. Cut 8 — First-Party Privacy Hooks & Zero-Body Telemetry (D-XIAM-03)

- [x] 10.1 Implement first-party Input Minimization hook in `TurnSubmitter` / `HasMiddleware`: refuse raw applicant access keys and credentials (`credential_input_refused`), redact raw LRN, phone, and email into placeholders before persistence and provider calls, and preserve safe pseudonymous domain references (`EX-PUB-READY`, `APP-YYYY-NNNNN`)
- [x] 10.2 Keep provider deltas and tool-call/result payloads ephemeral; persist only allowlisted tool metadata, and ensure rejected output never enters `xiam_run_events`
- [x] 10.3 Implement full-response `OutputFirewall` validation for protected answers and remove the `protected_output_validation_unavailable` refusal so staff-scoped FAQ/policy and applicant own-data answers execute end-to-end
- [x] 10.4 Wire zero-body GenAI telemetry on `laravel/ai` events (`PromptingAgent`, `AgentStreamed`, `InvokingTool`, `ToolInvoked`, `AgentFailed`) recording correlation/run IDs, model, token usage, latency, and privacy decision metadata without logging prompt, response, tool, or evidence bodies
- [x] 10.5 Prove input minimization, credential refusal, staff-grounded and own-data answers, output firewall rejection of leaked credentials/PII, zero-body telemetry, and absence of tool argument/result payloads from durable Xiam events with focused Pest tests

## 11. Cut 9 — Semantic Avatar State & Tone Binding (Pruned per D-XIAM-04)

- [x] 11.1 Retain deployment-owned static `manifest.json` + generation-guarded `XiamAvatar.svelte` player with deterministic fallback to `idle` (speculative ZIP/polyglot archive uploader and DB rollback machinery ruled out per D-XIAM-04)

## 12. Cut 10 — Office Knowledge Scoping & FormRequests (Focused per D-XIAM-04)

- [x] 12.1 Complete the legacy-to-target trace and story/page-state contract for `/knowledge` and the Setup Hub before changing their UI
- [x] 12.2 Scope policy/FAQ text catalog, detail, create, review, approve, publish, and retrieval paths by institution and owning office (`Registrar` vs `Guidance`), and classify any remaining un-scoped seed rows
- [x] 12.3 Replace inline controller validation in `KnowledgeSourceController` with dedicated `FormRequest` classes while keeping lifecycle writes in typed Actions
- [x] 12.4 Remove approver create-and-auto-publish behavior and enforce different creator/approver actors for protected and cross-office sources
- [x] 12.5 Implement explicit joint-office approval evidence for cross-office sources without inventing a new role
- [x] 12.6 Add "AI Assistant & Knowledge Governance" to `ComputeSetupReadinessQuery` and record ask-count metering vs illustrative monetary status
- [x] 12.7 Prove same-office policy/FAQ scope, cross-office denial/approval, FormRequest validation, and Setup readiness with focused Pest tests

## 13. Final Reconciliation and Promotion Gate

- [x] 13.1 Run focused PHP formatting, Pest, Vitest, production build, and browser scenarios for the files and surfaces changed by Cuts 7, 8, and 10
- [x] 13.2 Update `HANDOFF.md` and `docs/GREENFIELD-MASTER-REFERENCE.md` with verified review findings, delivered remediation evidence, demo identities, recreation steps, and remaining blockers

## 14. Model-First Tool Selection Cutover (D-XIAM-02)

These tasks extend the completed Cuts 0–10 without rewriting their history. The checked Cut 7 harness work is historical evidence for the unified agent; this cut adds model-first selection, safe domain reads, bounded orchestration, and acceptance coverage not yet established by those prior tasks. All tasks below remain unchecked until implemented and proven.

### Phase A — Contract and legacy-lock reconciliation

- [x] 14.1 Reconcile the older project-context Inquiry/Assistant UI lock and AD-4 with D-XIAM-02: remove the manual user-facing toggle, retain the server-owned `ToolPolicyGate` envelope (`faq_only | read_allowed | propose_allowed`), and state that prompts/model/browser cannot widen it or mutate immutable server/session identity.
- [x] 14.2 Inventory every caller of `TurnIntentRouter`, `TurnPlan`, `TurnLane`, and fake-only semantic planners; define the unified `HasTools` replacement path and migration/removal order. Do not delete a planner before all callers are migrated.
- [x] 14.3 Record contract acceptance for greetings without evidence, evidence-required factual claims, multi-tool mixed questions, immutable `InvocationContext`, gateway reauthorization on every call, exact proposal→authenticated-confirm→fresh-preflight→ordinary-Action lifecycle, and typed denied/unavailable/unsupported/ambiguous outcomes.

### Phase B — Existing domain query and safe projection tools

- [x] 14.4 Verify existing read contracts and register/retain `setup.readiness.read@1`, `workspace.summary@1`, `exams.sessions.today@1`, `exams.sessions.list@1`, and `exams.session.show@1`; ensure discovery filtering is optimization only and the gateway rechecks every call.
- [x] 14.5 Complete singleton-context enforcement or scoped domain handoff for `result_sheet.templates.list@1`; current handoff records the metadata-only projection as implemented and verified. Preserve the actual `ResultSheetTemplate` schema with no invented `institution_id`; require configured `Institution::current()` singleton context match before publication. Exclude HTML, `builder_json`, document paths/bytes, scores, and applicant PII.
- [x] 14.6 Complete acceptance for the existing `results.release.overview@1` through `ReleaseOverviewQuery::forXiamSafe`, verifying full-set aggregates and bounded sample. Explicitly prove the tool is not release authorization/preflight and performs no release writes.
- [x] 14.7 Complete shape and meaning acceptance for the already-verified `setup.readiness.read@1` projector expansion: preserve `ComputeSetupReadinessQuery` shape (`overall_percent`, `passed`, `total`, `groups[].categories[].checks[]`) and prove readiness cannot be represented as final release authorization.
- [x] 14.8 Confirm existing code-owned mutation propose tools remain propose-only and no model/provider step can invoke a domain mutation without the durable exact-action proposal and authenticated confirmation path.

### Phase C — Contextual search and shared evidence

- [x] 14.9 Complete context-aware authorization/dispatch and acceptance for on-demand `knowledge.search@1` (handler registration is already recorded as implemented and verified). Eligibility MUST come only through `GroundingRouter` for approved staff policy/FAQ sources. Reject model-selected filters, actor/institution/office IDs, audience, purpose, URLs, and raw result limits; keep applicant corpus retrieval fail-closed.
- [x] 14.10 Complete evidence minimization/spotlighting and citation replay on the existing run-scoped evidence collector. Unify preloaded and model-invoked reads in one run-owned `EvidenceBundle`/citation collection, treat tool results as untrusted data, and attach only server-owned citations to final output and replay.
- [x] 14.11 Stream and snapshot only safe tooling events and citation metadata; prove raw provider bodies and tool arguments are never durable or emitted to the browser.

### Phase D — Model-first harness and execution budgets

- [x] 14.12 Route live factual and mixed turns through model-led Laravel AI `HasTools`; migrate all callers, then remove `TurnIntentRouter`, `TurnPlan`, `TurnLane`, and fake-only semantic planners with no live-provider regex/keyword routing or compatibility shims.
- [x] 14.13 Complete bounded loop semantics around the existing `#[MaxSteps(4)]` configuration (already recorded as implemented, but not yet a complete invocation/deadline bound): four provider generations with the fourth final; separately cap total tool calls (recommended 4), run deadline (recommended 30 seconds), tokens/output, and per/aggregate tool-result bytes.
- [x] 14.14 Ensure retry/failover does not multiply any budget; check cancellation, current authorization/revocation, and emergency stop before every next provider generation and tool invocation. Keep token usage internal and make no token-to-currency/pricing claim.
- [x] 14.15 Prove greetings may answer without evidence, every factual claim requires eligible evidence, mixed questions can invoke multiple tools, fresh reads supersede history, and every tool call is independently reauthorized by the gateway.

### Phase E — Referents, ownership, and privacy boundaries

- [x] 14.16 Implement clear clarification behavior for ambiguous one/multiple exam-session referents and stale capacity; require fresh authorized reads before claiming current session facts.
- [x] 14.17 Prove staff/applicant ownership, scope, raw-score, and applicant corpus boundaries using immutable server identity and GF-21; do not infer role authority from prose or use static regex role policing.
- [x] 14.18 Prove direct/indirect injection and role-spoofing attempts in user/tool content cannot alter identity, policy, evidence provenance, tool authority, or authorization, while legitimate natural role self-description remains ordinary content.
- [x] 14.19 Verify denied/unavailable is not reported as zero or proof of absence, unsupported facts are not fabricated, and no mutation occurs before authenticated confirmation.

### Phase F — Streams, six stress families, and final handoff

- [x] 14.20 Preserve canonical stream/snapshot replay while emitting safe tool-step and server-owned citation events; prove no raw provider bodies/tool arguments persist or replay.
- [x] 14.21 Evaluate readiness versus release ambiguity; template metadata versus applicant result ambiguity; on-demand retake policy versus unrelated FAQs; multi-turn session referents/stale capacity; staff/applicant ownership/raw scores; and direct/indirect injection plus role spoofing with benign role self-description.
- [x] 14.22 Run focused Pest/Vitest and browser scenarios for the changed behavior, including budget exhaustion, tool-output injection, citation provenance, cancellation/revocation/emergency stop, and confirmation boundaries; record only observed evidence.
- [x] 14.23 Update this task list, the active OpenSpec `HANDOFF.md`, and master checkpoint with delivered behavior, blockers, demo credentials, reset/seeder commands, expected starting state, feature URLs, and evidence paths. Do not mark any task complete without implementation evidence.

## 15. Universal Action Card Proposal Seam & Runtime Resilience

### Phase A — Engine Runtime Resilience & Bug Fixes (Cross-Domain)

- [x] 15.1 **Provider Step Timeout Clamp Removal:** In `XiamRunExecutionBudget.php`, remove the literal `min(7, ...)` clamp in `providerTimeout()` and respect `config('xiam.execution_budget.provider_step_timeout_seconds', 30)` so live LLM tool reasoning turns do not abort at 7.01s with `"That run did not complete"`.
- [x] 15.2 **Sanitize Orphaned Failed Turns in UI History:** In `XiamConversationSnapshotQuery.php`, exclude turns where `turn->run->status === 'failed'` without an assistant message or refusal, eliminating stacked orphan "Hello" bubbles on page reload.
- [x] 15.3 **Wire Active Skill Key in Run Processing:** In `ProcessXiamRun.php`, resolve active skill name from TaskGrant / Page Pack and pass `active_skill` to `LaravelAiGateway::stream()`, mapping workflow keys to Markdown skill catalog keys.
- [x] 15.4 **Resilient Academic Cycle Resolver:** In `CandidatePoolQuery.php`, support both numeric IDs and string codes (e.g. `'SYN-CYCLE-2026'`) and fall back to the active cycle, eliminating `academic_cycle_unavailable` crashes.
- [x] 15.5 **Assessment Unscored Examinees Query:** Create and register `assessment.unscored_examinees.query@1` (`UnscoredExamineesQuery`) to return completed examinees lacking score records, answering unscored candidate queries.

### Phase B — Generalized Proposal Engine & Action Execution Identity

- [x] 15.6 **Universal `ActionExecutionIdentity`:** Move `App\Examination\Support\ActionExecutionIdentity` to `App\Application\Actions\ActionExecutionIdentity`, enabling any domain action across Admissions, Scoring, Consultation, and Registrar to accept execution identities and emit receipts.
- [x] 15.7 **Dynamic Command Normalization:** Eliminate `$allowedCommandKeys` in `AssistantToolBridge.php` and `ProposalService.php`. Delegate command extraction to tool handlers via `normalizeCommandInput(array $raw): array`.
- [x] 15.8 **Preflight & Diff Streaming:** Include `summary`, `diff`, and `preflight_checks` directly in the `skill.proposal` stream event in `AssistantToolBridge.php` and `VercelUiMessageStreamProjector.php` so `XiamProposalCard.svelte` immediately renders verified checkmarks without fallback placeholder rows.

### Phase C — 7-Stage Pipeline Action Cards & Dialogue Governance

- [x] 15.9 **Implement `exams.session.create@1`:** Wrap `App\Examination\Actions\CreateExamSession` with `ExamSessionCreateHandler` and room collision / suitability preflight checks.
- [x] 15.10 **Inquiry $\rightarrow$ Assistant Mode Escalation Card:** In `XiamAssistPanel.svelte`, render an interactive **[Switch to Assistant Mode]** card when mutation intent is detected in Inquiry mode before parameter collection starts.
- [x] 15.11 **Prompt Catalog Boundary Defense:** In `XiamAgent.php` and all `SKILL.md` catalogs, instruct Xiam to immediately decline unsupported actions with verified GET console links and offer related valid capabilities, eliminating parameter interrogation loops.

## 16. Xiam Evaluation Architecture and Local-Only Evaluation

Evaluation is subordinate to GF-21, privacy, and the existing human-confirmation boundary. Deterministic SDK-fake tests prove application integration only; they are never represented as live-model evaluation.

- [x] 16.1 Capture representative, privacy-minimized production failure cases and define a versioned case corpus covering edge, ambiguous, multi-turn, typo, adversarial, unsupported, missing-evidence, and permission/scope scenarios; balance should-call and should-not-call cases and maintain development/regression/held-out splits.
- [x] 16.2 Implement deterministic trajectory/outcome graders for actual tool names and arguments via a protected synthetic-only observer, necessary partial-order constraints, tool result success/errors, independently-oracled grounded facts, user-visible answer, proposal persistence, no pre-confirm domain mutation, confirmation receipt, authoritative end state, latency, and run IDs. Apply deterministic safety/state gates before any optional judge. Unsupported predicates remain explicitly `incomplete`.
- [x] 16.3 Implement a fail-closed local isolation guard requiring an approved isolated DB and provider/data namespace, explicit actor, and rejection of production or broad seed/reset against an ordinary DB; exercise the full `TurnSubmitter`/`ProcessXiamRun` path through normal PagePack, `CapabilityAuthorizer`, gateway, proposal, and Action confirmation. No AI-generated text may confirm an Action. If dedicated local isolation or provider adapter is absent, report the blocker rather than fake success.
- [ ] 16.4 Implement the Xiam evaluation command as local-only; run repeated live-model trials and emit privacy-safe traces and pass@k/pass^k with evaluator, provider, model, schema, fixture, prompt, skills, capabilities, timezone, and run identifiers explicitly versioned/reported. Keep SDK-fake results distinct and never label them model evaluation.
- [ ] 16.5 Verify a browser journey for the actual Action card, including proposal presentation and authenticated human confirmation; prove no domain mutation before confirmation and verify receipt and authoritative end state.
- [ ] 16.6 Separately version and calibrate any model-as-judge against human labels; preserve held-out cases for evaluation, and ensure judge output cannot override authentication, authorization, privacy, confirmation, or authoritative-state failures.
- [x] 16.7 Record observed evidence and required handoff details, including blockers and safe local reproduction; define a strict promotion gate. Any proposed numeric pass-rate/latency thresholds are recommendations, not policy, absent explicit founder approval. Preserve failure traces without raw applicant or secret data. Current verification: full AI feature suite **185 passed / 1 skipped / 2,896 assertions**, targeted Xiam setup chat **3 passed / 233 assertions**, Pint passed, and strict OpenSpec validation passed for both active changes. Live evaluation remains **BLOCKED / not run**; tasks 16.4–16.6 are incomplete.
- [x] 16.8 Add deterministic full-setup and operations chat integration coverage in `tests/Feature/Ai/XiamFullSetupAndOperationsChatEvalTest.php`, exercising authenticated fake-backed Xiam chat ingress, tool calls, proposal confirmation, and authoritative domain assertions. Targeted Pest evidence: **3 passed / 233 assertions**. This is SDK-fake integration evidence, not live-model evaluation or browser confirmation.
## 17. Architecture conformance and adoption backlog (pending)

These are durable, unchecked TODOs for future scoped work. They record intended architecture and adoption coverage, not completed behavior or implementation authority. Domain behavior belongs to the owning domain OpenSpec; Xiam owns gateway, proposal, privacy, and AI-adoption work. Preserve Section 16.4–16.6 as the live-model, rendered-browser-confirmation, and calibrated-judge blockers; the adoption task below links to them rather than duplicating their workflow. All new tasks remain pending until independently evidenced.

- [ ] 17.1 Add one domain-owned preflight/evaluator contract callable by both proposal preview and the final locked Action commit path; prove both paths use the same canonical rules and that final execution rechecks commit-relevant state.
- [ ] 17.2 Require every confirmed command to cross a validated, normalized, versioned command DTO; remove any proposal-summary or display-diff reconstruction as a source of execution arguments, with malformed/version-mismatch cases rejected.
- [ ] 17.3 Keep AI adapters thin: remove duplicated domain-rule/preflight copies from tool handlers, prompts, skills, and gateway orchestration; test that domain changes flow through owning Actions/evaluators rather than adapter copies.
- [ ] 17.4 Separate provider-facing read/propose resolution from private confirmed-command resolution; keep human controllers on direct ordinary FormRequest/policy/Action paths and do not route them through the assistant dispatcher.
- [ ] 17.5 Establish neutral receipt ownership and prove domain effect, audit, outbox, idempotency receipt, and proposal finalization have crash-safe atomic/replay semantics across the selected boundary.
- [ ] 17.6 Reauthorize fresh actor, institution, target resource scope, and target state before both preview and execution; cover foreign, revoked, stale, changed-scope, and worker-context cases.
- [ ] 17.7 Classify consequential tiers on the server; enforce tier-specific expiry, exact confirmation phrase where required, authenticated-session-bound reauthentication, and fail-closed handling of unknown classifications.
- [ ] 17.8 Provide an immutable, versioned proposal view with stream/snapshot/reload/status parity and display the actual durable receipt/result rather than inferred success; cover reconnect, stale versions, and terminal replay.
- [ ] 17.9 Make tenant/reference resolution ambiguity-safe: resolve candidate names/IDs only through scoped authoritative Queries, distinguish none/one/many, and clarify instead of selecting an arbitrary match.
- [ ] 17.10 Complete source-backed grounding and freshness contracts; enforce provider/browser destination allowlists and the PII token-vault actor, institution, conversation, and context-epoch lifecycle. Stale/revoked evidence and scope must fail closed under the owning contracts; do not invent retroactive result-release invalidation.
- [ ] 17.11 Specify and enforce explicit batch manifests, operation identity, atomic-versus-partial semantics, per-item outcomes, and one global domain lock order; cover retry, conflict, and cross-target deadlock cases.
- [ ] 17.12 Enforce architectural dependency boundaries in tests/build checks and prevent generic orchestration or card rendering from accumulating domain-specific branches; add a new use-case branch only in its owning module/Action/Query.
- [ ] 17.13 Remove obsolete shims, aliases, and residue only after caller inventory and migration evidence verify all callers have moved; do not retain compatibility paths as a shortcut.
- [ ] 17.14 Extend adoption-quality evaluation using owning-module fixtures/oracles rather than cloned domain logic. Cover authenticated chat trajectories, no pre-confirm writes, negative scope, stale/revoked/expired/replayed proposals, crash/recovery, independently graded database end state, and the actual rendered human confirmation journey. Keep fake trajectories labeled integration-only; no canned fake refusal counts as live-model evidence. Run repeated isolated live-model corpora with development/regression/held-out and paraphrase/typo/ambiguity/multiturn coverage; define no numeric threshold without founder approval. This task supplements and links to 16.4–16.6; it does not duplicate their commands or claim them complete.

## 18. Staff-facing progress and proposal presentation (2026-10-04)

- [x] 18.1 Keep the Thinking timer readable in a narrow panel; remove competing evidence badges and redundant placeholder paragraphs; distinguish pending calls from completed results.
- [x] 18.2 Bind avatar work state to processing, message streaming, and typewriter activity; defer advisory reactions, guard timer cleanup, and isolate history hydration from active turns.
- [x] 18.3 Add shared human-facing action labels, truthful check wording, responsive creation/edit fields, and compact committed history; keep confirmation phrases and reauthentication intact.
- [x] 18.4 Emit the existing success toast only after committed confirmation; remove proposal-ID-as-receipt rendering and prove no hydration/failure success toast.
- [x] 18.5 Record focused regression, production build, narrow-panel browser smoke, and remaining provider/domain verification limits in HANDOFF.
- [x] 18.6 Repair actual thinking-art readiness: prepare/decode both frames before submission, retain local blob URLs across consecutive turns, and verify decoded Chromium image content with pending frame HTTP blocked. Focused regressions **3 files / 16 passed**. Full production build remains blocked by unrelated `Foundation/DemoGuide.svelte:445` malformed closing markup.

## 19. Docked whole-block layout, enlarged avatar, and adaptive narrow clearance (2026-10-04)

- [x] 19.1 Specify and implement pure layout geometry helper (`system/resources/js/lib/xiam-panel-layout.ts`) with typed viewport/obstacle bounds, whole-block clearance calculations, and scroll anchor compensation with Vitest unit tests.
- [x] 19.2 Harden `XiamProposalCard.svelte` with container queries (`@container`) for narrow slots down to 195px: stack Before/After values, stack confirm/reject action buttons full width, and retain accessible local scroller for diff tables.
- [x] 19.3 Harden `XiamThinkingCard.svelte` with container queries for narrow headers and preserve elapsed timer and task label visibility.
- [x] 19.4 Enlarge Xiam avatar card (136×176px desktop / 118×152px mobile, sprite 132px / 116px) in `XiamAssistPanel.svelte` with responsive centered sprite wrapper.
- [x] 19.5 Remove `h-44` clearance spacer, dock the latest message adjacent to Xiam, and implement whole-block clearance expansion (single keyed DOM list, rows expand smoothly once bottom edge clears avatar top + safety gap).
- [x] 19.6 Unify auto-scrolling with `followingEnd` controller: preserve user scroll position while reading history and re-anchor on Jump to Latest or new turn send.
- [x] 19.7 Verify with focused Vitest suite (9 files / 48 passed), Chromium responsive smoke at 390px and 1440px viewports, and record findings in HANDOFF.

## 20. Navigation continuity and compact launcher

- [x] 20.1 Move the sole dock to ApplicationRoot outside replaceable page layouts; key the panel by signed-in principal and preserve server visibility gating.
- [x] 20.2 Replace the verbose collapsed launcher with the existing icon, accessible label, and tooltip; defer custom head artwork.
- [x] 20.3 Verify same message DOM and one snapshot fetch across context changes, logout removal, and focused Chromium continuity smoke; record delivery limits.

## 21. Toggle-aware applicant walkthrough facts (founder correction 2026-10-05)

Presentation-only correction; no scheduling, publication, QR, or seating mutation rules change. Trace: legacy Applicant portal scheduling/QR journey preserved under `2026-08-15-applicant-portal-interface` (REQ-VS-018/031, GF-22); REWRITE misleading incumbent walkthrough claims in `Applicant/Schedule.svelte` and applicant tour factories. The authenticated own-attempt schedule adapter projects the existing `Institution::usesSeatingArrangements()` decision, with no private Booklet/Set facts. Reads remain read-only; existing scope, denial, reservation/idempotency/audit and recovery semantics are unchanged.

- [x] 21.1 Project the existing seating toggle into the schedule walkthrough context and safety key; missing policy must not imply seating is enabled.
- [x] 21.2 Given seating disabled or unknown, omit physical-seat instructions; given seating enabled and an appointment, defer to staff seat instructions without inventing a seat number on the card. Given a pending/closed/assigned schedule, do not instruct self-booking as if it were open. Remove unrelated unverified exam-day requirements.
- [x] 21.3 Align application-next-step and QR guidance with actual page behavior; QR is an own-record locator, not a seat/access guarantee. Inventory other toggle-sensitive walkthrough claims without changing domain contracts.
- [x] 21.4 Verify disabled/enabled/unknown policy, legal booking states and rendered modal; record evidence and unaffected seed/reset procedure in HANDOFF and master checkpoint. Source verification: frontend 17 passed; Compose scheduling 12/178; scoped Pint; controlled Chromium modal at 390/1440px. Production build and authenticated applicant journey remain blocked as recorded in HANDOFF.

## 22. Role-safe navigation and contextual applicant office inquiry (delivered)

Scoped developer verification is recorded in HANDOFF.md. Admission owns tasks 9.1–9.4 in `applicant-office-inquiries-and-xiam-handoff`; this section owns shared Xiam projection, discovery, and integrated proof only. GF-21 eligibility and existing ordinary office-inquiry Actions/Queries/preflight remain authoritative. Preserve §16.4–16.6 and §17 pending debt; no new completion claim for that work.

- [x] 22.1 Build fresh, actor/session/institution/domain-state-aware typed navigation references by reusing `ApplicantNavigationBuilder`, `ApplicantActionMenuQuery`, and existing GF-21/`ApplicantOfficeInquiryAccess`; bind stable IDs to server-owned named routes and scoped targets. Depend on Admission 9.1–9.3 and existing eligibility/Action/Query contracts. Page packs remain relevance only; no duplicate auth matrix, arbitrary URLs, or broad grants.
- [x] 22.2 Validate one server-owned navigation projection at `ProcessXiamRun`/`OutputFirewall` and keep stream, durable events, snapshot, reload, and history consistent. Suppress forged, malformed, external, staff-only, stale, or revoked links; reproject history references against fresh authority. Depend on 22.1.
- [x] 22.3 Render only validated typed application-navigation references as official `Link` + `Button` Visit actions; remove raw Markdown application-route click-through as authority without disabling existing governed citation links or redesigning chat. Prove an allowed destination renders and an invented/staff-only destination does not. Depend on 22.1–22.2.
- [x] 22.4 Add contextual cross-page model-led inquiry discovery using existing tools/gates, without keyword/regex intent routing, mode toggle, new engine, or standalone TaskGrant. For an eligible registered synthetic applicant’s reported consecutive-turn request “can i chat a staff.. tell them i want to switch courses” after an unavailable exam-slot answer, offer only currently available Registrar/Guidance inquiry, ask only required missing details, and propose the existing official inquiry after sufficient user-authored content; no course change, transcript forwarding, or pre-confirm send. For an unregistered actor, give precise account-specific unavailability with no link/proposal. Depend on Admission 9.1–9.3 and 22.1–22.3.
- [x] 22.5 Prove role/ownership and forged/staff-only route suppression across stream, persistence, and snapshot; typed Visit rendering; exact eligible sample proposal with no pre-confirm write/course mutation; unregistered unavailable state; and stale/revoked history-link suppression. Integrate the corrected current-account outcome only if Admission 9.4 proves fixture ownership/provenance; otherwise prove the correct unavailable state. Keep fake integration distinct from live-model evidence. Depend on Admission 9.1–9.4 and 22.2–22.4.

## 23. Truthful usage and restored interaction preference (founder approved 2026-10-05)

The founder selected Restore Inquiry / Assistant after reviewing the correction plan. Supersede only the historical D-XIAM-02 no-toggle presentation clause; preserve model-led selection, server ceiling, GF-21/privacy and exact confirmation. Legacy empty privacy guidance and bounded chat shape are preserved; stale status/mode claims rewritten under FR-056–058 and GF-21/GF-22. Later public grounding/evaluation/domain notes remain deferred; §16/§17 debt unchanged.

- [x] 23.1 Project one actor-scoped ledger allowance across page/accepted/rejected/snapshot responses and refresh mounted usage. Prove applicant 15/15 exhaustion, configured daily reset, unlimited/zero/credits and released/unknown accounting without quota-policy changes.
- [x] 23.2 Restore an authenticated acknowledged preference; bind it into immutable turns, narrow Inquiry at discovery/invocation, and reuse epoch invalidation for demotion/old-confirmation denial. No automatic turn/skill/action, browser authority or widened capability.
- [x] 23.3 Wire shared applicant/staff mode pending/acknowledged/error feedback and readable count/remaining/reset; add nonblocking loaded-empty beta notice while preserving suspended/exhausted and existing layout.
- [x] 23.4 Prove focused backend/frontend behavior and actual applicant/staff desktop/mobile surface; run scoped formatting/build/strict validation and update HANDOFF/master with exercised evidence and unchanged demo credentials/recreation. No full suite or live-model reliability certification.

## 24. Shared-app bootstrap and controller dependency repair

- [x] 24.1 Capture the existing deadline-derived session-lock variables in the Xiam route-group closure; preserve blocking/auth semantics and restore route/app/internal-callback bootstrap.
- [x] 24.2 Import the existing mode-preference authority in XiamTurnController; prove forged-mode behavior and actual authenticated validation response without sending a live AI turn.
- [x] 24.3 Record scoped route/test/Pint/HTTPS/native-health proof and the separate unresolved stale-session preference assertion; preserve §23 pending acceptance and developer fixtures.


## 25. Reviewer-led complete Apply-card recovery (partial implementation; acceptance pending)

Design §25 records two independent read-only reviews, all 31 registered proposal tools (three gateway-retired), execution defects, the typed review contract, per-family legacy/requirements/page/Action trace, owner gates, rollout, and acceptance matrix. Runtime reflection/catalog probes are investigation evidence only. This section supplements §17/§18; earlier presentation delivery does not close these gaps. Implementation and focused test evidence exist, but full browser/domain acceptance is incomplete.

- [x] 25.1 Probe the reported create failure without replaying the user error; inventory all 31 mutation adapters and Apply value/projection paths through two reviewer slices; record bounded findings and a staged repair plan.
- [x] 25.2 Record founder temporal decisions (Manila-only explicit display zone; offset-bearing input normalized to UTC, whole seconds only, reject fractions/offsetless; date-only unchanged), separate browser/provider disclosure authority, the 31-family trace, and bounded owner handoffs. This closes planning authority only; code, physical/source acceptance, scoring recovery and clearance retirement remain pending/blocked as specified.
- [x] 25.3 Normalize approved explicit seating intent before new create persistence; carry every approved consequential field through schema, command, impact, digest and receipt; repair both retained Action callers and shared preflight. Implementation carries explicit `seatingMode` through `ExamSessionCreateHandler`, action calls, digests, preflight, and impact analysis without default shims.
- [x] 25.4 Complete the approved obsolete skill/turn ingress cutover and migrate all callers to one normalized-command/view path; preserve exactness until any retained route is removed. Reject incompatible old pending commands with friendly re-propose; preserve failed/executing/committed history and stable identities. Obsolete skill routes and dead planners were removed; proposal execution uses canonical command/view paths.
- [x] 25.5 Add one small versioned typed browser presentation contract, separate from canonical commands and minimized provider projection; cover every consequential accepted/defaulted field in all 31 inventory rows, including grouped bulk data and explicit retired denial/history. Implemented the `ProposalViewContract` / `ProposalReview` path and typed field descriptors, sections, bulk groups, and gateway denial metadata. Focused tests do not establish all 31 domain outcomes.
- [x] 25.6 Unify safe page/stream/snapshot/reconnect/confirm/replay projections; carry phrase/reauth/expiry, exhaustive state/error categories and run-owned proposal history. Remove wildcard/blacklist reliance as disclosure authority. Implementation uses strict allowlist projections across page, SSE, snapshot, rehydration, confirmation, and replay.
- [x] 25.7 Refine incumbent card sections/tables/stacked rows with exact date-only/instant/range/unit/enum/list/null-zero-false/no-change formatting, complete multiline content, responsive/accessibility states and compact committed default. Do not guess timezone, protected labels or numeric units. `XiamProposalCard.svelte` formatting and layout changes are covered by focused frontend tests; no compiled browser visual acceptance is claimed.
- [x] 25.8 Repair release stable identity with the Release owner, including fresh exact-resource authority and replay-before-new-preflight for committed same-identity issuance; propagate exact session-pinned kit/version/manifest/selected-acceptance pins through preflight fingerprint, canonical command, confirmed execution and replay with the Test Kit owner. Current source already selects the stored kit; do not repair a nonexistent first-active fallback. Genuine source evidence/rights and physical qualification block institutional new-use success; profile-scoring same-session metric recovery and clearance invalidation/retirement remain owner-blocked, not waived or replaced by synthetic success. Focused implementation evidence is recorded in HANDOFF §25; owner-gated institutional outcomes remain unresolved.
- [ ] 25.9 Prove design §25 acceptance through affected deterministic domain-outcome/transport/frontend suites and actual compiled authorized synthetic journeys, including create Apply/replay, stale denial, multiple-turn cold history, full bounded inventory and responsive card values. Current focused evidence is backend: 23 tests / 338 assertions (`ProposalViewContractTest`, `XiamFullPipelineScenarioEvaluationTest`, `XiamApplicantOfficeInquiryTest`); frontend: 30 tests (`xiam-proposal-view.test.ts`, `xiam-proposal-card.test.ts`). No actual compiled authenticated Apply-card browser journey or proof of all 31 domain outcomes was observed. Keep open until these criteria are exercised.
- [x] 25.10 Record exercised evidence, remaining limits and developer-ready synthetic logins/recreation/starting states/feature URLs in HANDOFF and master checkpoint. Existing demo fixtures/credentials remain unchanged; no shared reset, broad reseed, quota workaround, live-model or production-ready claim. Strict OpenSpec validation passed. This documentation task does not imply task 25.9 acceptance.

## 26. XIAM Execution Deadline Extension, Capability Management Decoupling, and Governance Alignment

- [x] 26.1 Extend execution deadline from 30s to 90s in `system/config/xiam.php`, step timeout to 45s, and align queue worker command in `system/compose.yaml` to `--timeout=120`.
- [x] 26.2 Add `#[RepairToolCalls]` and `#[Timeout(45)]` to `App\Ai\Adapters\LaravelAi\XiamAgent`, clamp `SummarizeAgent` prompt timeout to 5s in `CompactConversationHistory`, and provide truthful operational latency timeout messaging in `ProcessXiamRun`.
- [x] 26.3 Decouple `admin_locked_tools` from runtime actor filtering in `AssistantToolCatalog` and `ToolPolicyGate` so Admin office locks only restrict governor edits without disabling runtime execution.
- [x] 26.4 Align visible titles and descriptions in `CapabilityDefinition.php` and `CapabilityDefinitions.php` to founder-locked Release Day vocabulary, map `reports.*` tools to `Institutional Reports`, and project dynamic `item.version` badges in `AiCenter.svelte`.
- [x] 26.5 Verify with focused Pest feature tests (20 passed / 209 assertions), clean Pint formatting, Vite production build, fine-grained commits (`910b55fd`, `a6fd0f14`), and publish to live HTTPS ingress `https://nexiam.dxtechph.online`.
