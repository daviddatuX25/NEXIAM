# Xiam knowledge and assistant use-case register

## 1. Scope, authority, and inspected sources

The shared runtime snapshot contains 536 route entries; this domain owns 31 of them. This is a finite route-denominator audit of assigned routes R0181-R0189, R0247-R0249, R0399-R0407, and R0527-R0536. It records behavior visible in the inspected source, not a claim that every conceivable use case is covered. Knowledge governance and Xiam runtime are separate workflows. The active `xiam-assistant-architecture-reset` governs Xiam gateway, privacy, and execution; `action-core-authority-realignment` owns this inventory only. Neither authorizes broadening publication or changing domain behavior.

Knowledge sources are limited to separately governed policy/FAQ text. Canonical institutional and human-domain facts belong in authorized domain Queries, not duplicate uploaded/indexed facts. PDF is not a source, index, citation, or readiness artifact; no PDF extraction aid is implemented. Current grounding has indexed staff FAQ/policy sources and applicant-owned projection; the other six structured source classes are registered but unbacked and fail closed. Applicant corpus retrieval is closed pending central policy and trusted scope. See the owning Xiam handoff and GF contract for controlling conditions.

### Inspected sources

- `openspec/changes/action-core-authority-realignment/use-case-audit/AUDIT-PROTOCOL.md:6-70`, `xiam-knowledge-routes.json:1-441`, and `route-snapshot.json` assigned entries.
- `openspec/changes/xiam-assistant-architecture-reset/specs/xiam-assistant-architecture-reset/spec.md:5-55,136-173,210-298`; `openspec/changes/xiam-assistant-architecture-reset/HANDOFF.md:41-48,61-70,93-125,201-233`.
- `docs/project-context.md:17-31`; `docs/GREENFIELD-MASTER-REFERENCE.md:85-98,290-300`.
- Legacy disposition and presentation baseline: `docs/legacy-reference/02-feature-replication-catalog.md:24-25` classifies AI companion/RAG and decision-support as `SPIKE` with separate policy/own-data/typed-task contexts and human authority; `docs/legacy-reference/08-e2-connected-slice-trace.md:379-392` defers E2 RAG provider and preserves Nexi chrome only. `docs/legacy-reference/04-ui-ux-observed-baseline.md:14-22` identifies legacy AI chat/knowledge-support affordances. This audit records target source behavior, not permission to widen the disposition.
- `system/routes/console.php:7`; `system/app/Jobs/Ai/ReconcileXiamUsageJob.php:9-17`; `system/app/Console/Commands/Ai/EvaluateXiamScenariosCommand.php:28-110`.
- `system/app/Http/Controllers/Knowledge/KnowledgeSourceController.php:29-285`; `system/app/Ai/Knowledge/KnowledgeSourceAccess.php:14-284`; `system/app/Ai/Knowledge/KnowledgeLifecycle.php:14-192`; `system/app/Ai/Knowledge/Actions/CreateKnowledgeDraft.php:15-123`; `EstablishCrossOfficeKnowledgeScope.php:12-49`; `StartKnowledgeExtraction.php:12-35`; `ApproveKnowledgeSourceVersion.php:16-100`; `PublishKnowledgeSourceVersion.php:15-72`; `RevokeKnowledgeSourceVersion.php:13-49`.
- `system/app/Jobs/Ai/ExtractKnowledgeVersionJob.php:11-50`; `IndexKnowledgeVersionJob.php:13-93`; `system/app/Ai/Knowledge/GroundingRouter.php:11-208`.
- `system/app/Http/Controllers/Setup/AiControlCenterController.php:26-329`; `system/app/Http/Controllers/Xiam/XiamConversationController.php:19-148`; `XiamProposalController.php:13-115`; `XiamRunController.php:12-40`; `XiamSkillController.php:18-157`; `XiamTurnController.php:13-75`.
- `system/app/Ai/Conversation/TurnSubmitter.php:24-231`; `ContextEpochService.php:12-180`; `XiamConversationSnapshotQuery.php:12-163`; `system/app/Ai/Gateway/ToolPolicyGate.php:15-119`; `system/app/Ai/Skills/SkillEngine.php:16-238`; `SkillToolInvoker.php:20-221`; `system/app/Ai/Proposals/ProposalService.php:25-840`; `system/app/Ai/Orchestration/ProcessXiamRun.php:22-436`; `system/app/Jobs/Ai/ProcessXiamRunJob.php:10-29`; `system/app/Ai/Policy/UsageBudgetService.php:14-235`; `EmergencyStop.php:10-35`.
- Existing test assertions were inspected in `system/tests/Feature/Ai/XiamKnowledgeGovernanceTest.php:19-455`, `XiamPolicyInquiryRagTest.php:43-390`, `XiamApplicantInquiryTest.php:29-194`, `XiamAssistantGatewayTest.php:60-904`, `AiControlCenterTest.php:22-210`, and `XiamFullSetupAndOperationsChatEvalTest.php:46-354`. Tests were not run.

Some source files are cited as inspected by relevant complete class/function ranges. This is not exhaustive dependency review of every route middleware, query implementation, migration, provider adapter, frontend component, or every domain Action reachable through the broad assistant catalog. Those are explicit limits, not assumed behavior.

## 2. Use-case cards

### UC-XIA-001: Govern policy/FAQ text lifecycle

**Goal and actor/scope.** Authorized active Registrar or Guidance staff with `knowledge.sources.manage` may create and maintain only a source owned by their institution and office. `knowledge.sources.approve` authorizes an eligible separate approver; cross-office scope requires office heads. Catalog visibility and item scope are distinct checks. Applicants and other offices do not gain management authority through a public audience flag.

**Trigger and prerequisites.** `/knowledge` and `/setup/policies` share `KnowledgeSourceController`; the latter is the canonical hub. Creation accepts only policy or FAQ, validates audience/classification/purpose in the Action, and creates a source plus version 1 in draft. FAQ needs question/answer; policy text is editable text. A created source is not approved or published. Extraction may be started after creation; source detail is the follow-on review surface.

**Normal flow and state.** Index projects scoped list, filters, page state and capability affordances; unauthorized index is a denied page with no rows. Create GET requires manage authority. Store invokes `CreateKnowledgeDraft`, then starts extraction; if extraction start throws a non-access runtime error, draft is retained and user receives a warning. Show uses a detail Query. Exact latest version is required by version operations; stale/non-latest version IDs are 404. Extraction goes `draft|index_failed|rejected → extracting → review_required`; empty extraction becomes rejected. A version is reviewable only after extraction, with title and source text/question-answer retained for a human to inspect.

**Alternates, denial, and gaps.** Unsupported source class/audience, blank title, invalid FAQ fields, scope failure, stale version, approved version re-extraction, and illegal state transitions are rejected. Extraction retry can run from draft/index_failed/rejected only if no approver/digest exists. Parser is explicitly a fake-safe local text sanitizer; no external extraction/provider is evidenced. The workflow has no demonstrated source supersede/create-next-version behavior. No PDF candidate-input path exists. Ordinary knowledge lifecycle audit/idempotency/outbox completeness is specifically not established by the handoff.

**State, final owner, and handoffs.** `CreateKnowledgeDraft`, `StartKnowledgeExtraction`, and `KnowledgeLifecycle` own mutations, with office/institution authorization in `KnowledgeSourceAccess`. Extraction job moves state but is not publication. Knowledge text can later supply only indexed policy/FAQ retrieval to Xiam under grounding gates. Canonical requirements or operational facts must hand off to the owning human-domain Query; no corpus copy is allowed.

**Evidence.** `KnowledgeSourceController.php:32-115,215-285`; `CreateKnowledgeDraft.php:30-122`; `StartKnowledgeExtraction.php:19-35`; `KnowledgeSourceAccess.php:23-73,108-177,231-284`; `KnowledgeLifecycle.php:21-49`; `ExtractKnowledgeVersionJob.php:20-48`. Tests: `XiamKnowledgeGovernanceTest.php:278-343,306-343`; no current execution implied.

### UC-XIA-002: Establish cross-office intent and collect independent approvals

**Goal and actor/scope.** An office head with knowledge approval capability may change an owned same-institution reviewed source to cross-office staff audience. Registrar and Guidance office heads each approve the exact latest version. The creator cannot establish cross-office scope or approve their version.

**Normal flow and state.** Creator produces reviewed version. Eligible head establishes cross-office audience/classification before approvals. Each office approval locks source/version, confirms latest, institution and office-head authority, different creator, review-required status, and one approval per office. Approval records bind approver, office, and publication digest. Version becomes approved only when both exact required offices are present and digest-matched; first signature leaves it awaiting the other.

**Denied/stale branches.** Non-head, unsupported office, source from another institution, creator, already-cross-office source, non-review state, duplicate office approval, stale version, or approval digest mismatch fails. Publication independently verifies all approvals against current digest. Cross-office visibility requires active version, valid digest, both offices, and no creator signature.

**Final owner/handoff.** `EstablishCrossOfficeKnowledgeScope` and `ApproveKnowledgeSourceVersion` are transaction/row-lock Actions; publication consumes their evidence. Index retrieval is separately scope-filtered and requires `cross_office_approved`. Gaps: tests and code reviewed, but no live two-office demonstration; lifecycle audit evidence remains incomplete.

**Evidence.** `EstablishCrossOfficeKnowledgeScope.php:16-49`; `ApproveKnowledgeSourceVersion.php:27-100`; `PublishKnowledgeSourceVersion.php:25-72`; `KnowledgeSourceAccess.php:86-106,129-215`. Test: `XiamKnowledgeGovernanceTest.php:344-381`.

### UC-XIA-003: Approve, publish, and revoke knowledge; reconcile index

**Goal and actor/scope.** A separate authorized approver reviews the exact latest version, and an authorized approver publishes it. Knowledge owner can revoke under approval capability and source office scope. Publication activates retrieval only after approval; revocation denies retrieval synchronously.

**Normal flow and state.** Approval requires review-required, creator differs from approver, and both citation and refusal fixtures. Publication requires approved or index_failed, persisted different approver, unchanged publication digest, and cross-office approvals where required. It locks and marks indexing, then dispatches index job. Index job re-locks source/version and acts only for `indexing`; it upserts FAQ question/answer or extracted/body text prefixed by title, then marks active. Existing active version is superseded and removed. On indexing error, only still-indexing version becomes index_failed. Revoke permits active/approved/indexing, locks source/version, marks revoked and removes index synchronously, so retrieval is denied before any later index cleanup. Delayed indexing does not reactivate a revoked version because job requires indexing status under source/version locks.

**Alternate/error/retry.** Self-approval, missing fixtures, non-latest version, invalidated digest, absent approver, incomplete cross-office approvals, illegal state, index failure, and unauthorized actor fail closed. Index-failed republish uses original distinct persisted approver and unchanged digest; revoked is terminal, and a delayed worker is a no-op. Concurrent publication/revoke/reindex ordering is implemented with locks; no independent concurrency runtime evidence in this audit.

**Final owner and evidence.** Approval/publish/revoke Actions call `KnowledgeLifecycle`; `IndexKnowledgeVersionJob` and `KnowledgeIndexPort` manage derived search rows. Tests assert creator/approver split, revoke retrieval denial, delayed-index revoke terminality, index-failure retry, fixture/digest gate, office-only visibility, cross-office approvals, authenticated-public FAQ visibility. Ordinary audit/idempotency/outbox coverage is a known unresolved contract, not asserted here.

**Evidence.** `KnowledgeLifecycle.php:51-181`; `ApproveKnowledgeSourceVersion.php:27-100`; `PublishKnowledgeSourceVersion.php:25-72`; `RevokeKnowledgeSourceVersion.php:20-49`; `IndexKnowledgeVersionJob.php:19-93`; `GroundingRouter.php:70-132`. Tests `XiamKnowledgeGovernanceTest.php:19-275,306-437`; `XiamPolicyInquiryRagTest.php:43-123,171-261`.

### UC-XIA-004: Read Xiam conversations, recover stream, and clear context

**Goal and actor/scope.** Authenticated staff/applicant reads only their own actor-partitioned conversation; scoped snapshot exposes projected messages, events, proposal summaries, run status and cursor. Stream uses Last-Event-ID or `after`, polls event sequence in batches, and projects SSE; browser reconnect can resume by sequence. Clear segments only the caller's latest open conversation for resolved surface, invalidates pending proposals, revokes active grants for prior epoch, and creates a new epoch/conversation.

**Branches and state.** Unknown/other actor conversation is denied. Snapshot’s query is the scoped read boundary. Stream stops after a bounded 15 seconds; an empty batch waits 200ms. Stream transport `[DONE]` is framing, not proof of run completion. Clear with no open conversation returns `cleared:false`; clear with open conversation returns closed/new IDs and epoch. Stale events are bounded by cursor. Clear does not claim to cancel a running provider request.

**Final owner/evidence.** `XiamConversationSnapshotQuery` resolves actor ownership and read projection; `VercelUiMessageStreamProjector` frames output; controller clear transaction invalidates pending proposal/grant and segments epoch. Test `XiamApplicantInquiryTest.php:165-193` asserts cross-applicant snapshot denial and clear segmentation. Worker/event recovery and physical browser reconnect are not verified in this audit.

**Evidence.** `XiamConversationController.php:21-147`; `XiamConversationSnapshotQuery.php:29-163`; `ContextEpochService.php:77-179`; `XiamApplicantInquiryTest.php:165-193`; Xiam contract `spec.md:59-67,113-120`.

### UC-XIA-005: Submit Inquiry or Assistant turn, ground, and execute run

**Mode distinction.** The approved design distinguishes read-only Inquiry from Assistant, which may expose registered propose tools after server policy permits them. Tool policy resolves `blocked|faq_only|read_allowed|propose_allowed` from actor type, surface, institution policy, capability and emergency stop; model/client cannot select actor or command authority. However, inspected `TurnSubmitter` persists each submitted turn as `mode='assistant'`, and the inspected HTTP payload has no explicit mode input. Handoff records a retained server-side session mode preference; exact route-to-turn mode binding is not demonstrated in the inspected code. Therefore do not describe a caller-visible toggle or assume mode-specific UI intent reaches every persisted turn; this is a traced ambiguity/gap. Inquiry envelope must remain read-only by server enforcement, not prompt wording.

**Normal flow.** Authenticated turn validates text/page pack, resolves mountable surface and trusted server page pack, rejects credentials, minimizes text and tokenizes approved identifiers, verifies actor surface, checks idempotency and ask quota, resolves actor/institution-owned conversation, locks cursor allocation under repeatable-read transaction, persists minimized turn/run, reserves one ask and processes inline or enqueues unique run job. Worker resolves trusted actor/context from run persistence, checks emergency/cancel, enforces run execution budget, streams provider internally, buffers response, applies output firewall, emits only accepted answer/citations. Retrieval only uses supported source definitions and staff-filtered index; applicant own-record projection derives identity from invocation actor ID. Unsupported structured categories and applicant corpus return typed no_support/unbacked behavior.

**Alternate/error/retry branches.** Idempotency key reuses existing turn/run. Empty text, credentials, invalid surface, stop, quota exhaustion, gateway errors, timeout, invalid output, budget exceeded, unsupported source, or no grounding yield typed error/refusal and no unsupported factual claim. Worker observes cancellation/stop between fragments/tools; provider cancel requested, run terminalized, usage settled/released/held according to outcome. Unknown usage is not monetary spend and may require reconciliation. Queue job unique by run ID, tries 3; lease/deadline behavior is in run execution budget, but complete worker lease/reclaim recovery proof was not inspected. Stream raw output remains buffered until firewall validation for protected data.

**Provider/projection boundary.** The owning spec requires provider input to be rebuilt from minimized turn text and field-allowlisted `EvidenceBundle` projections, and requires body-free telemetry. This audit did not inspect the complete provider request builder/projection adapters, so treats those as contract requirements rather than independently verified implementation. Fake-backed integration is application-boundary evidence only. Live provider behavior, actual external data handling, provider pricing/currency enforcement, and monetary spend limits are not proven; usage meter is ask-count, not money or token-to-currency conversion.

**Evidence.** `XiamTurnController.php:15-74`; `TurnSubmitter.php:39-197`; `ToolPolicyGate.php:30-119`; `GroundingRouter.php:46-154,178-207`; `ProcessXiamRun.php:34-237,279-357`; `ProcessXiamRunJob.php:10-29`; `UsageBudgetService.php:20-77,120-215`; `EmergencyStop.php:15-35`; contract `spec.md:41-55,136-173,283-298`. Tests `XiamPolicyInquiryRagTest.php:43-169,263-390`; `XiamApplicantInquiryTest.php:29-163`; `XiamAssistantGatewayTest.php:337-405`; `XiamFullSetupAndOperationsChatEvalTest.php:86-354`.

### UC-XIA-006: Start/invoke a bounded skill and create exact proposal

**Goal and actor/scope.** Authenticated staff may start registered exam-session scheduling skill; applicant may start registered choose-slot skill only on applicant surface. Server creates TaskGrant bound to actor, institution, surface, context epoch, origin page-pack and allowed target/cursor. Invoke requires actor, active usable unexpired grant, matching conversation and capability in skill/catalog intersection; user/model data cannot specify execute/command authority. Skill state gates legal tool by cursor and target allowlist. Assistant tool gateway performs GF-21 authorization and proposal preflight; registered consequential write creates pending exact-action proposal containing capability, exact command, evidence/diff/checks, actor/scope, epoch, expiration, execution UUID and canonical digest. No domain write occurs on proposal creation.

**Branches.** Unsupported skill, mismatched surface/actor, missing/deactivated account, grant missing/revoked/expired, wrong actor/conversation, capability absent from skill allowlist, wrong cursor, wrong target, stale epoch, emergency stop, validation/authorization/preflight denial all fail. Applicant skill target is constrained to applicant-owned attempt/session. Skill can wait for explicit confirmation; grants expire and context transition/clear can revoke. This registers existing skills only; no inference that all domains are assistant-writable.

**Final owner/handoff.** `SkillEngine`/`SkillToolInvoker` constrain workflow, `AssistantToolGateway` and code-owned catalog call owning Actions/Queries. Proposal records exact pre-confirm values. Human confirmation is separate UC-XIA-007. Domain Action implementation/receipt behavior varies and domain-specific gaps are referred to owning route audit, not assumed repaired by Xiam.

**Evidence.** `XiamSkillController.php:20-155`; `SkillEngine.php:20-219`; `SkillToolInvoker.php:40-220`; `ProposalService.php:55-202`; `spec.md:5-38`. Tests `ApplicantChooseSlotSkillTest.php` (source inspected through matches at lines 81-213, 295-310), `XiamAssistantGatewayTest.php:132-240,569-680`, `XiamFullSetupAndOperationsChatEvalTest.php:86-354`. Exact source/test range completeness for all skill classes is limited.

### UC-XIA-007: Confirm, cancel, or invalidate an exact-action proposal

**Goal and actor/scope.** Authenticated proposal creator reviews displayed action and before/after/preflight checks, supplies required phrase/reauth where required, and confirms with idempotency key. Controller checks principal matches proposal actor, validates request, confirmation phrase and reauth. Service locks proposal and atomically claims pending→executing, checks emergency stop, digest integrity, expiry, open conversation, context epoch, active principal status, current grant status/actor/epoch/allowlist/target and then calls ordinary gateway/Action. Receipt is persisted with executed status; replay of same key returns receipt, different key is rejected. Action-owned receipt guarantees are not universal; service-level receipt atomicity and downstream ordinary Action commit boundary differ and must not be overstated.

**Alternate/retry/conflict.** Stale epoch, stop, revoked actor, expired proposal/grant, digest mismatch, stale domain version/preflight, target mismatch, unauthorized tool, provider/application failure, missing confirmation, wrong phrase, or missing reauth deny or invalidate. Claim conflict rejects concurrent/different key attempts. Same-key executed replay returns result; crash-recovery path recognizes proposal receipt already persisted and returns it. Tests cover exact replay, crash-after-commit recovery and handler rollback, but domain action receipts still vary per owner. Pending-only cancel atomically sets cancelled; cancel against nonpending state does not mutate. Context clear invalidates pending proposals. Proposal expiry cannot be confirmed. No promise that arbitrary in-flight executions can be cancelled after claim.

**State and handoff.** Proposal ledger owns proposal statuses pending/executing/executed/conflicted/failed/invalidated/cancelled; domain Action owns actual domain state. Confirmation event and UI success follow authoritative result; label/projection is not authority. Emergency stop toggling is governed by Setup AI center; active stop blocks invocation/confirm and revokes grants. The separate testing/dev `xiam/emergency-stop` route is explicitly local/testing only and does not represent production control.

**Evidence.** `XiamProposalController.php:19-114`; `ProposalService.php:208-625,627-653,737-839`; `XiamRunController.php:14-39`; `AiControlCenterController.php:240-329`; `spec.md:22-38,124-131`. Tests `XiamAssistantGatewayTest.php:482-568,569-680,681-904`; `ApplicantChooseSlotSkillTest.php:200-213`; `AiControlCenterTest.php:106-210`.

### UC-XIA-008: Operator reviews control center and changes stop/tool exposure

**Goal and actor/scope.** Staff holding required setup capability views institution-fenced ask count, provider/model configuration labels, emergency state, tool switchboard, recent proposals and refusal/failure interventions. Authorized operator toggles institutional emergency stop, which revokes active grants in institution, or toggles only a registered tool's exposure and increments policy version; both write audit events. Narrowing hides otherwise authorized tool but does not grant capability. Control center usage is asks, not spend. Provider health/monetary enforcement readiness are readiness concerns, not proven by usage display.

**Denial/gaps.** Unauthenticated users redirect to login; actor lacking setup capability denied. Tool request is validated; enabling/disabling only alters disabled-tools policy and is not a domain capability grant. Broader central applicant settings have no authorized writer in current plan. AI emergency stop route on `XiamRunController` is explicitly local/testing only and should not be mistaken for production switch.

**Evidence.** `AiControlCenterController.php:30-238,240-329`; `XiamRunController.php:21-39`; `EmergencyStop.php:15-35`; test `AiControlCenterTest.php:22-210`. Displayed proposal rows are institution scoped. Historical/fake-provider telemetry cannot establish external-provider health or monetary spend.

## 3. Assigned route-to-use-case coverage

The same controller serves legacy `/knowledge` and canonical `/setup/policies`; every route ID is listed once, even for same-handler aliases.

| Route | Route / operation | Use case | Classification / reason |
|---|---|---|---|
| R0181 | GET knowledge.index | UC-XIA-001 | source_reviewed, scoped catalog |
| R0182 | POST knowledge.store | UC-XIA-001 | source_reviewed, draft and extraction start |
| R0183 | GET knowledge.create | UC-XIA-001 | source_reviewed, manage gate |
| R0184 | GET knowledge.show | UC-XIA-001 | source_reviewed, detail Query |
| R0185 | POST knowledge.approve | UC-XIA-002, UC-XIA-003 | source_reviewed, approval guard |
| R0186 | POST knowledge.cross-office | UC-XIA-002 | source_reviewed, head/scope guard |
| R0187 | POST knowledge.extract | UC-XIA-001 | source_reviewed, latest-version extraction |
| R0188 | POST knowledge.publish | UC-XIA-003 | source_reviewed, digest/index path |
| R0189 | POST knowledge.revoke | UC-XIA-003 | source_reviewed, sync retrieval denial |
| R0247 | GET setup.ai-center | UC-XIA-008 | source_reviewed, setup capability and institution-fenced projection |
| R0248 | POST setup.ai-center.emergency-stop | UC-XIA-008 | source_reviewed, institutional stop/grant revocation |
| R0249 | POST setup.ai-center.tools.toggle | UC-XIA-008 | source_reviewed, registered tool exposure policy |
| R0399 | GET setup.policies.index | UC-XIA-001 | source_reviewed, canonical route alias to catalog |
| R0400 | POST setup.policies.store | UC-XIA-001 | source_reviewed, canonical route alias to draft creation |
| R0401 | GET setup.policies.create | UC-XIA-001 | source_reviewed, canonical route alias to create page |
| R0402 | GET setup.policies.show | UC-XIA-001 | source_reviewed, canonical route alias to detail Query |
| R0403 | POST setup.policies.approve | UC-XIA-002, UC-XIA-003 | source_reviewed, canonical route alias |
| R0404 | POST setup.policies.cross-office | UC-XIA-002 | source_reviewed, canonical route alias |
| R0405 | POST setup.policies.extract | UC-XIA-001 | source_reviewed, canonical route alias |
| R0406 | POST setup.policies.publish | UC-XIA-003 | source_reviewed, canonical route alias |
| R0407 | POST setup.policies.revoke | UC-XIA-003 | source_reviewed, canonical route alias |
| R0527 | POST xiam.conversations.clear | UC-XIA-004 | source_reviewed, segment/epoch and pending invalidation |
| R0528 | GET xiam.conversations.snapshot | UC-XIA-004 | source_reviewed, own-conversation projection |
| R0529 | GET xiam.conversations.stream | UC-XIA-004 | source_reviewed, cursor-based SSE projection |
| R0530 | POST xiam.emergency-stop | UC-XIA-008 | source_reviewed, local/testing-only operator seam |
| R0531 | POST xiam.proposals.cancel | UC-XIA-007 | source_reviewed, pending-only cancellation |
| R0532 | POST xiam.proposals.confirm | UC-XIA-007 | source_reviewed, confirmation/receipt path |
| R0533 | POST xiam.runs.cancel | UC-XIA-005 | source_reviewed, requester-scoped cancellation |
| R0534 | POST xiam.skills.invoke | UC-XIA-006 | source_reviewed, grant/cursor checked invocation |
| R0535 | POST xiam.skills.start | UC-XIA-006 | source_reviewed, registered bounded skill start |
| R0536 | POST xiam.turns.store | UC-XIA-005 | source_reviewed, minimized turn/run submit |

No assigned endpoint was silently excluded. Aliases are separate route entries but shared adapters. `GET|HEAD` is counted once per protocol.
Static public files and conditional production-only routes are outside the captured local runtime route set and are not inventoried here.

## 4. Non-HTTP entrypoints

| Entrypoint | Source | Use case | Evidence and limits |
|---|---|---|---|
| Extract text from a knowledge version | `system/app/Jobs/Ai/ExtractKnowledgeVersionJob.php:14-50` | UC-XIA-001 | source_reviewed; fake-safe local parser, no live extraction provider |
| Index activated FAQ/policy version | `system/app/Jobs/Ai/IndexKnowledgeVersionJob.php:13-93` | UC-XIA-003 | source_reviewed; locks and status checks, catches errors to index_failed only if still indexing |
| Process queued Xiam run | `system/app/Jobs/Ai/ProcessXiamRunJob.php:10-29`; `system/app/Ai/Orchestration/ProcessXiamRun.php:34-237` | UC-XIA-005 | source_reviewed; unique per run, retries 3; no queue drain or worker execution observed |
| Inline turn processing | `system/app/Ai/Conversation/TurnSubmitter.php:187-195` | UC-XIA-005 | source_reviewed; testing/sync/config inline path |
| Hourly stale usage reservation sweep | `system/routes/console.php:7`; `system/app/Jobs/Ai/ReconcileXiamUsageJob.php:9-17` | UC-XIA-005 | source_reviewed; invokes `markUnknownStaleReservations`; no monetary settlement or provider charge inference. |
| Isolated Xiam evaluation CLI (`xiam:eval`) | `system/app/Console/Commands/Ai/EvaluateXiamScenariosCommand.php:28-110` | UC-XIA-005 | source_reviewed; local/testing only; requires `--live`, explicit opt-in, isolated DB, permitted provider endpoint and explicit active staff actor. No CLI evaluation was run; no live provider call is claimed. |
| Seed/import callers | bounded source search only | none found | uninspected dependency boundary; no claim that none exist system-wide |

## 5. Cross-domain handoffs and unresolved contracts

| From | To | Condition / contract | Gap or limit |
|---|---|---|---|
| UC-XIA-001/003 | owning domain Queries (admissions, examination, scoring, consultation, staff operations) | Structured institutional/human-domain facts must use authorized live Queries; Xiam foundation `spec.md:41-55,219-224` | Five structured source classes unbacked; each consuming domain audit owns its Query/evidence. Do not index canonical rows as knowledge. |
| UC-XIA-003 | UC-XIA-005 grounding | Approved active FAQ/policy text may enter staff retrieval after source audience, office, classification, institution and purpose filters; `GroundingRouter.php:70-132,178-207` | Applicant FAQ retrieval closed pending central policy and institution-scoped applicant retrieval scope; publication does not equal applicant exposure. |
| UC-XIA-006/007 | domain owning Action/Query route | Assistant tools share ordinary domain Actions/Queries; confirmation reauthorizes and runs fresh preflight; `project-context.md:21-29`, `ProposalService.php:493-559` | Domain Action transactional receipt/idempotency and audit evidence is heterogeneous; defer per-tool invariant claims to domain registers. |
| UC-XIA-005/007 | Setup governance | institutional tool exposure narrows the registered catalog; emergency stop blocks and revokes grants; `AiControlCenterController.php:240-329` | Central applicant-inquiry settings lack approved writer; no monetary budgets/pricing/currency/FX enforcement. |
| UC-XIA-005 | provider deployment/privacy owner | minimized turn plus allowlisted evidence projection; `spec.md:136-173` | Privacy-owner approval, retention/deletion, live provider and external residency evaluation remain unverified or pending. Fake gateway tests do not prove provider behavior. |

## 6. Activity diagrams

### Knowledge approval, publication, indexing, and revocation

```mermaid
flowchart TD
  subgraph Creator["Creator: authorized office staff"]
    A([Enter create page]) --> B{Manage capability and own office?}
    B -- No --> X([Denied])
    B -- Yes --> C[Create text FAQ or policy draft]
    C --> D[Start extraction]
  end
  subgraph Worker["System: extraction and index workers"]
    D --> E{Allowed draft state?}
    E -- No --> F([Extraction refused])
    E -- Yes --> G[Sanitize text]
    G --> H{Nonempty extraction?}
    H -- No --> J([Rejected])
    H -- Yes --> I[Mark review_required]
  end
  subgraph Approver["Approver: distinct authorized office approver"]
    I --> K{Creator differs, fixtures complete, exact latest?}
    K -- No --> L([Approval blocked])
    K -- Yes --> M[Seal digest and approve]
    M --> N{Cross-office source?}
    N -- No --> P[Publish after digest check]
    N -- Yes --> O[Collect Registrar and Guidance head signatures for exact digest]
    O --> Q{Both valid signatures?}
    Q -- No --> R([Await second approval])
    Q -- Yes --> P
  end
  subgraph Index["System: publication and retrieval index"]
    P --> S[Set indexing and dispatch index job]
    S --> T{Still indexing under source/version lock?}
    T -- No, revoked/stale --> U([No-op, remains unavailable])
    T -- Yes --> V[Upsert approved FAQ/policy text]
    V --> W{Index succeeded?}
    W -- No --> Y([index_failed, retry with same approver])
    W -- Yes --> Z[Activate version; supersede/remove prior index]
    Z --> AA([Available only under audience/scope/purpose gates])
    Z --> AB[Authorized revoke]
    AB --> AC[Set revoked and synchronously remove index]
    AC --> AD([Retrieval denied immediately])
  end
```

Traces UC-XIA-001/002/003. No provider extraction, automatic approval, or anonymous FAQ endpoint is modeled.

### Assistant proposal, explicit confirmation, and run recovery

```mermaid
flowchart TD
  subgraph User["Authenticated actor: Inquiry or Assistant intent"]
    A([Submit turn]) --> B{Mountable trusted surface?}
    B -- No --> X([Denied])
    B -- Yes --> C[Credential refusal and minimization]
  end
  subgraph Runtime["System: turn/run and grounding"]
    C --> D{Emergency stop and ask quota allow?}
    D -- No --> E([Typed refusal or quota error])
    D -- Yes --> F[Persist minimized turn, run and ask reservation]
    F --> G[Resolve trusted actor, scope and server context]
    G --> H{Effective tool envelope}
    H -- Inquiry/read only --> I[Authorized Query or supported grounding]
    H -- Assistant/propose allowed --> J[Tool gateway checks schema, capability, scope, policy]
    H -- Blocked or unsupported --> K([No support or denial])
    I --> L[Validate response before durable/browser release]
    J --> M{Consequential mutation?}
    M -- No --> L
    M -- Yes --> N[Persist exact proposal, diff, checks, digest, expiry, execution ID]
  end
  subgraph Actor["Actor: proposal review and confirmation"]
    N --> O[Review before/after and required confirmation]
    O --> P{Cancel, expired, stale, revoked, or stop active?}
    P -- Yes --> Q([Cancelled or invalidated; no intended write])
    P -- No --> R[Confirm with idempotency key]
  end
  subgraph Action["System: atomic claim and ordinary domain Action"]
    R --> S{Claim pending and reauthorize/preflight?}
    S -- No --> T([Conflict, refusal, or invalidated])
    S -- Yes --> U[Invoke ordinary Action and record receipt]
    U --> V{Committed receipt available?}
    V -- No --> W([Failed/unknown; do not claim success])
    V -- Yes --> Y[Executed receipt; same-key replay returns same result]
    Y --> Z([Report success after authoritative commit])
  end
  subgraph Recovery["Queue and transport recovery"]
    F --> AA[Queue unique run job or inline processor]
    AA --> AB{Cancel/stop/deadline/provider failure?}
    AB -- Yes --> AC([Cancel/fail safely; settle/release/hold usage])
    AB -- No --> AD[Buffer, validate, persist accepted events]
    AD --> AE([Reconnect snapshot/stream by cursor; stream end is not run success])
  end
```

Traces UC-XIA-004/005/006/007. Separate Inquiry and Assistant tool envelopes are architectural authority; persisted turn mode wiring is an explicit gap above. Diagram does not assert live-provider trials, all downstream domain Action receipt implementations, or durable worker lease recovery.

## 7. Manual disposition

- **Ready to explain with caveat:** staff FAQ/policy draft, human review/independent approval, digest and publication gate, cross-office two-head approval, index revocation protection, ask-count and Setup tool/emergency controls.
- **Explain with caveat:** Xiam actor-scoped conversation, proposals and run lifecycle, bounded skills, fail-closed grounding, exact proposal confirm/cancel/stale paths. Distinguish service-level receipt from domain Action receipt guarantees.
- **Research-only / blocked:** production applicant FAQ retrieval, live-provider behavior, provider health and spend, central applicant policy writer, worker lease/reclaim recovery, privacy-owner/legal approval, unsupported structured facts, PDF candidate-input tool, comprehensive route dependency/test inventory, and definitive route input mapping to Inquiry vs Assistant. No all-possible-use-cases, production-readiness, or live-model parity claim is made.
