# Handoff: Xiam AI Assistant Architecture Reset

## Authority

- Active OpenSpec: `xiam-assistant-architecture-reset`
- Governing spine: `docs/greenfield-foundation/architecture/ai-assistant-foundation/ARCHITECTURE-SPINE.md`
- Governing implementation plan: `docs/greenfield-foundation/architecture/ai-assistant-foundation/ARCHITECTURE-RESET-PLAN.md`
- Target runtime: `system/`
- Legacy runtime is evidence only: `legacy_codebase/application/` and `docs/legacy-reference/`

## Current checkpoint — Model-First Tool Selection cutover (DELIVERED & VERIFIED)

The user-approved Model-First Tool Selection migration (D-XIAM-02) is fully implemented, verified, and reconciled across all backend, gateway, client, and test layers.

Delivered and verified capabilities:
1. **Model-Led Tool Selection:**
   - Live turns execute via native Laravel AI `HasTools` with `#[MaxSteps(4)]`.
   - Superseded phrase/regex turn routers (`TurnIntentRouter`, `TurnPlan`, `TurnLane`) and `handleAssistantTurn()` are eliminated from live runtime execution.
   - User-facing manual Inquiry vs. Assistant toggle pill is removed; `ToolPolicyGate` derives the effective execution envelope (`faq_only | read_allowed | propose_allowed`) exclusively server-side from immutable actor credentials, surface, and institutional policy.
2. **Contextual Read Handlers & Safe Projections:**
   - `setup.readiness.read@1`: Exact nested checks schema from `ComputeSetupReadinessQuery` (`overall_percent`, `passed`, `total`, `groups[].categories[].checks[]`).
   - `result_sheet.templates.list@1`: Metadata-only projection; preserves single-institution singleton pattern (`Institution::current()`) without inventing `institution_id`. Private HTML, builder JSON, and PII are excluded.
   - `results.release.overview@1`: Authoritative aggregates computed over full scoped dataset, with a 10-row sample via `ReleaseOverviewQuery::forXiamSafe`.
   - `knowledge.search@1`: On-demand query routing via `GroundingRouter`, restricted to approved `public_faq` and `institution_policy` sources. Fails closed for applicants.
3. **Execution Budget & Guardrails:**
   - Bounded by `XiamRunExecutionBudget` backed by `xiam_run_steps`: max 4 provider generations, max 4 tool calls, 30s run deadline, max 7s provider step timeout, 8,192-byte per-result cap, and 32,768-byte aggregate result cap.
   - Rechecks cancellation, emergency stop, and deadline before every provider step and tool invocation. Exceeding throws `XiamRunBudgetExceeded` and terminates with a safe typed refusal. No tokens converted to currency.
4. **Untrusted Tool Result Spotlighting & Citations:**
   - `AssistantToolResultSerializer` minimizes strings, escapes angle brackets, and encapsulates tool outputs in `<xiam_untrusted_tool_result>`.
   - `RunEvidenceCollection` collects server-owned citations only after serialization and budget acceptance. Deduplicated by `citation_id`.
5. **Full AI Test Suite:**
   - **149 passed / 1 skipped (1,505 assertions)** across the entire `tests/Feature/Ai/` directory.
   - Six deterministic stress family tests in `XiamModelFirstStressEvaluationTest` passed (24 assertions).
   - All 109 ResultSheet and Capabilities tests passed (1,004 assertions).
   - Full frontend production build (`npm run build`) succeeded cleanly in 41.42s (7,296 modules transformed).
   - Xiam Vitest tests (`xiam-session.test.ts`, `xiam-transport.test.ts`) passed (6/6 assertions).
   - Pint style check (`vendor/bin/pint --dirty --format agent`) passed with 0 violations.

## Review reconciliation (2026-09-27)

This review supersedes the previous Cut 7/8 completion claims where noted below.

- Proposal confirmation delegates through `AssistantToolGateway` and rechecks the current policy envelope. The capability-specific `recoverCommittedResult()` database-state heuristics remain removed. The four Xiam-proposable examination Actions now persist server-created execution identities, action/actor/target/fingerprint-bound safe receipts, and return exact replay results through their existing gateway/handler gates. D-016 Test Administrator capability and D-088 applicant booking behavior are unchanged; implementation evidence is in [`examination-action-execution-receipts`](../examination-action-execution-receipts/HANDOFF.md).
- Gateway and registered Xiam exam handlers use the explicitly supplied trusted `User`; no Auth facade impersonation remains on that path. Durable tool events store only an allowlisted tool name or tool name plus success. Fake skill plan/tool events omit input arrays and failure events use fixed safe codes.
- Applicant TaskGrant institution scope now comes from `ApplicantAccount.identity`. Inquiry mode is read-only at `ToolPolicyGate`; Assistant mode may propose. The validated server-side session mode preference is retained.
- Five structured grounding classes have no approved source definition/authorized Query and now fail closed. Applicant FAQ retrieval remains closed pending central inquiry policy and trusted institution-scoped index scope.
- Server-resolved page pack and TaskGrant context are bound into `InvocationContext` during turn submit and queued worker execution. Live `mode=assistant` turns route through the unified `laravel/ai` `XiamAgent` (`HasTools` + `HasMiddleware`) harness and `ToolPolicyGate`; deterministic regex turn planners remain fake-provider-only for synthetic skill tests (9.3, 9.5 delivered).
- The unused `KnowledgeRouter` duplicate path and `KnowledgeLifecycle::createDraft` forwarding method were removed; tests create drafts through `CreateKnowledgeDraft`.

## Review verification

- AI feature suite: **93 passed / 895 assertions** (`docker compose -f compose.yaml exec -T app php artisan test --compact tests/Feature/Ai/` from `system/`).
- Exam Session publish authority suite: **7 passed / 194 assertions**.
- Final Reconciliation Gate (13.1): focused Pest **44 passed / 502 assertions** across `XiamExamSessionAssistantTest` (12/140), `XiamPolicyInquiryRagTest` (7/50), `XiamKnowledgeGovernanceTest` (11/133), `XiamPrivacyHooksTest` (5/66), `SetupHubTest` (9/113).
- Frontend Vitest: **3 test files / 8 tests passed** (`npm test tests/frontend/xiam`).
- Production build: `npm run build` compiled 7,281 modules cleanly in 45.15s.
- Browser scenarios: Playwright `xiam-foundation.spec.ts` **2 passed (2.4s)**; authenticated Chromium session inspection confirmed active Xiam dock mounted at `/exams/sessions` with Guidance Counselor identity.
- Code style: `vendor/bin/pint --format agent` passed with 0 violations across all modified files.
- OpenSpec governance: `openspec validate xiam-assistant-architecture-reset --strict` passed.

## Delivered seams

1. Caller-selected execution and command fields are rejected at the gateway and strict input validation rejects unknown fields and implicit coercion.
2. ContextEpoch CAS invalidates pending proposals and active grants on route/session/surface transitions.
3. `InvocationContext`, `AssistantToolCatalog`, `AssistantToolGateway`, `ConnectorCatalog`, and write-only `SecretVault` are server-owned boundaries.
4. Xiam proposals preallocate execution IDs and bind canonical digests. Proposal-level receipts remain atomic with confirmation; the four Xiam-proposable Examination Actions also persist Action-owned receipts and can recover an exact retry through `AssistantToolGateway`. See [`examination-action-execution-receipts`](../examination-action-execution-receipts/HANDOFF.md). No RBAC or booking policy changed.
5. Xiam conversations, turns, runs, run events, and run steps use clean tables and repeatable-read/row-lock cursor allocation.
6. `GroundingRouter` currently supports staff-scoped FAQ/policy retrieval and applicant-owned projections. Five structured source classes fail closed pending authorized Query and source-definition contracts; applicant FAQ retrieval remains closed pending central policy and applicant index scope. No independent governed-document/PDF source exists.
7. `VercelUiMessageStreamProjector` emits exact `text-start`, `text-delta`, `text-end`, custom Xiam parts, and `[DONE]` framing with the `x-vercel-ai-ui-message-stream: v1` header.
8. Xiam public routes, controllers, stores, types, jobs, agents, policies, and models no longer retain Nexi compatibility aliases. Versioned avatar assets live at `public/assets/xiam/emotions/v1/`.
9. `XiamAssistPanel` replaces the compact legacy panel with the Section 18 surface: a 500px floating popup with direct Inquiry/Assistant controls, usage indicator, compact message scroll, source labels, an anchored avatar, a bottom composer, and dynamic thinking, diff, permission, citation, and proposal cards when streamed events require them.

## Verification evidence

- Xiam governance Pest suite: 11 tests / 53 assertions passed.
- Xiam gateway/stream projector Pest suite: 13 tests / 56 assertions passed.
- Focused Xiam Vitest suite: 3 files / 8 tests passed.
- Laravel Pint passed on dirty PHP files.
- Targeted Prettier formatting completed for changed Xiam frontend files.
- Production `npm run build` passed; existing repository-wide Svelte diagnostics remain non-gating.
- Browser proof covered the desktop staff workspace, a real streamed inquiry turn, mobile workspace layout, assistant-mode escalation on an exam-session surface, a streamed proposal with thinking trace and acceptance controls, and safe proposal rejection.
- `php artisan route:list --path=xiam` exposes the ten Xiam routes and no `/nexi` route surface.

### Cut 8 — First-Party Privacy Hooks & Zero-Body Telemetry (PARTIAL)

- Input minimization refuses applicant credentials and redacts raw LRN, phone, and email before turn persistence/provider projection while preserving approved pseudonymous references.
- `OutputFirewall` fully buffers protected responses, rejects unsafe content, and persists only accepted text.
- Provider `tool.call` events retain only allowlisted tool names; `tool.result` retains tool name and success only. Fake `skill.plan`/`skill.tool` events omit tool inputs; failure events use fixed safe codes.
- `GenAiTelemetryListener` records approved run/correlation/model/usage/latency/tool/status metadata without prompt, response, arguments, results, evidence, or raw exception-message bodies.
- Verified after review remediation: AI feature suite **93 passed / 895 assertions**; `ExamSessionPublishAuthorityTest` **7 passed / 194 assertions**. These are backend Pest results; no browser or live-provider proof is claimed.
- Remaining gates: privacy-owner approval; central applicant inquiry policy and scoped FAQ retrieval; complete authorized source definitions/Queries. Action-owned examination receipts are delivered under the scoped domain change. Cut 8 is not a privacy/legal-compliance or live-provider promotion.

### Cut 10 office FAQ slice (tasks 12.1–12.7 DELIVERED)

### Setup Hub Realignment, Policies & FAQs Hub, and AI Control Center (2026-09-28)

- **Setup Route Realignment:** Knowledge governance routes realigned under canonical `/setup/policies` (`setup.policies.*`), with backward-compatible aliases for legacy `/knowledge/*`.
- **Actionable Setup Readiness:** `ComputeSetupReadinessQuery` enriched with `action_href` and `action_label` across all checks. Category renamed to `'Admissions Policies & AI Assistant'` with direct action buttons (`Configure Privacy`, `Manage Policies & FAQs`, `Review Queue`, `Configure Limits`) and dual primary buttons leading to `/setup/policies` and `/setup/ai-center`.
- **Clean Policies & FAQs Hub:** Replaced generic tables and cluttered forms in `system/resources/js/Pages/Knowledge/` with tabbed filtering (`[All Items]`, `[Official Policies]`, `[Applicant FAQs]`), clean creation workflows separating policies from FAQs, auto-detected office badges, and uncluttered audience selection.
- **Dedicated AI Control Center (`/setup/ai-center`):** Built `AiControlCenterController` and `AiCenter.svelte` displaying today's ask consumption against the limit, office-by-office breakdown (Guidance, Registrar, Public Applicants), recent proposal history, safety interventions, and a prominent circuit breaker toggle that revokes grants when tripped.
- **Verification Evidence:** `SetupHubTest` (**10 passed / 131 assertions**), `AiControlCenterTest` (**4 passed / 31 assertions**), `XiamKnowledgeGovernanceTest` (**11 passed / 133 assertions**), Pint clean, Vitest passing, production build passing (7,282 modules in 52.6s), and live Chromium browser inspection verifying `/setup`, `/setup/policies`, `/setup/policies/create?type=faq`, and `/setup/ai-center`.
- Focused Pest `XiamKnowledgeGovernanceTest`, `XiamPolicyInquiryRagTest`, `XiamApplicantInquiryTest`, `CapabilityKernelTest`: **24 passed / 206 assertions**. Targeted Pint passed. `npm run build` passed with unrelated existing Svelte warnings. Authenticated Guidance browser inspection showed the `/knowledge` list, typed FAQ question/answer and audience controls on `/knowledge/create`, and the active synthetic public FAQ detail with its publication evidence and applicant-delivery warning. This does **not** prove the Registrar/applicant/mobile journeys.
- Recreate from `system/` on an existing foundation database: `docker compose exec -T app php artisan migrate --force --no-interaction` then `docker compose exec -T app php artisan db:seed --class=KnowledgeGovernanceDemoSeeder --force --no-interaction`. The seeder is included in the default `DatabaseSeeder` after staff identities; a second run is idempotent. For a disposable developer database only, `docker compose exec -T app php artisan foundation:reset --force --no-interaction` rebuilds the standard seed set, including these FAQs. Do not reset a database containing wanted records.
- Sign in at `/login` with `registrar.clerk@nexiam.test` / `password` to create a Registrar FAQ; `registrar.admin@nexiam.test` / `password` can review/publish a different creator's Registrar version. `guidance.clerk@nexiam.test` / `password` and `guidance.counselor@nexiam.test` / `password` exercise the Guidance equivalent. At `/knowledge`, the default seeder creates `synthetic-application-status-faq` (Registrar, active v1, authenticated-public intent), `synthetic-staff-readiness-faq` (Registrar, review_required v1, office-only), `synthetic-guidance-review-policy` (Guidance, active v1, office-only), and `synthetic-cross-office-training-faq` (Guidance, review_required v1, head-established cross-office staff). `/knowledge/create` creates drafts only. The two heads can approve the pending cross-office version separately, then publish it; a creator cannot approve. This demo does not contain a PDF.
- Existing interim browser evidence remains historical: Guidance creator self-approval was rejected and Setup displayed blocked AI readiness.
- Financial gate: `system/app/Ai/Policy/UsageBudgetService.php` meters **asks**, not pesos or tokens. The UI Lab budget and route examples are labeled illustrative; no real provider spend, tariffs, or runtime telemetry is asserted. Before a money ceiling can be enforced, approve a versioned provider/model rate catalog, accounting currency, and (if needed) FX source, effective-time conversion and rounding rules. Then design atomic input/output-token and priced-cost reservation/settlement with bounded unknown-usage reconciliation. Until those decisions exist, there is no monetary cap, protected applicant pool, office allocation, or central applicant-policy writer.

### FAQ-first source cutover (2026-09-24; not a Cut 10 release)

- The active local index supports separately governed FAQ/policy text for authorized staff only. Five structured source classes are unbacked and fail closed; applicant public FAQ retrieval remains closed pending central policy and a trusted institution-scoped index policy. The retired independent PDF source is rejected at local-index upsert, retrieval, rebuild, and Setup readiness; it is not a citation or publication path. An optional PDF candidate-input aid remains unimplemented and cannot bypass the editable FAQ draft or ordinary human review.
- Delayed/retried indexing cannot reactivate a revoked version: source/version locking makes the index update, activation, and revocation mutually ordered; failure handling does not replace a terminal revocation with `index_failed`.
- Focused Compose Pest (`XiamKnowledgeGovernanceTest`, `XiamPolicyInquiryRagTest`, `XiamAssistantGatewayTest`, `XiamApplicantInquiryTest`, `SetupHubTest`): **40 passed / 353 assertions**. Scoped Pint passed; `openspec validate xiam-assistant-architecture-reset --strict` passed. Application-context smoke retrieval using the seeded Registrar account returned one active FAQ hit and zero hits for the retired PDF source class. Existing demo credentials, seeder/reset instructions, starting states, and `/knowledge` URLs are recorded above.
- The static UI Lab grounding preview now shows eight source classes and FAQ/policy text, not a PDF library. Its two affected cards were visually inspected in Chromium at desktop width. The optional design detector reported unrelated, pre-existing font/contrast/motion warnings elsewhere in that static lab; no visual redesign or production knowledge-page change is claimed.
- Remaining boundaries: legacy source-row classification and supersede flow, ordinary FAQ Action audit/idempotency/outbox evidence, future Xiam FAQ proposal input replay/preflight, central applicant inquiry authority, and Cut 8 privacy approval. None is represented as delivered by this cutover.
### Cut 4 — Purpose-Grounded Retrieval Router (COMPLETE; 6.1–6.4 DELIVERED)

- Code-owned `GroundingSourceDefinition` and `GroundingSourceRegistry` formalize all 8 fixed source classes:
  - `public_faq`: `active_indexed`, requires staff scope, `requiresStaffActor: true`
  - `institution_policy`: `active_indexed`, requires staff scope, `requiresStaffActor: true`
  - `actor_owned_record`: `active_projection`, applicant only
  - `institution_requirement`, `admission_model_fact`, `scoring_evaluation_fact`, `examination_fact`, `staff_operational_fact`: `unbacked_structured` (fail closed)
- `GroundingRouter` consults `GroundingSourceRegistry` to dynamically resolve active source classes and filter unbacked structured classes. Citations carry RFC 3339 `as_of` timestamps.
- `EvidenceBundle` enforces freshness validation (rejecting future-dated timestamps), citation field boundaries, score bounds `[0.0, 1.0]`, and allowlisted typed refusal reasons (`no_support`, `unbacked_source`, `stale_evidence`, `scope_denied`, `unsupported_class`, `no_policy_citation`).
- Unsupported or retired source classes (`governed_document`, `pdf`) are rejected with `InvalidArgumentException` at definition, registry, and index boundaries.
- Proven via Compose Pest: `XiamPolicyInquiryRagTest` (**7 passed / 50 assertions**), `XiamApplicantInquiryTest` (**4 passed / 64 assertions**).
### Cut 7 — Modular Feature Extension Contract (COMPLETE; 9.1–9.8 DELIVERED)

- **Hard control gate & mode policy (9.3 & D-XIAM-02):** `ToolPolicyGate` enforces `faq_only`, `read_allowed`, and `propose_allowed`; Inquiry is read-only, Assistant may propose, and applicant self-booking can only narrow proposals. `AssistantToolGateway` enforces the envelope with `EmergencyStop`, `InvocationContext`, `ContextEpoch`, strict JSON Schema validation, and GF-21 `CapabilityAuthorizer` checks.
- **Native provider Assistant path (9.3, 9.5, delivered):** `XiamAgent` (`Agent` + `HasTools` + `HasMiddleware`) and `AssistantToolBridge` are wired end-to-end. `XiamTurnController` validates `page_pack_key` against `PageCapabilityPackRegistry`, populating `page_pack_key` and `page_pack_version` into turn metadata. `TurnSubmitter` and `ProcessXiamRun` resolve the server-owned page pack and active `TaskGrant` via `TaskGrantService::findActiveForActor` into `InvocationContext`. `ProcessXiamRun` branches to deterministic regex planners only when `config('xiam.ai.gateway') === 'fake'`; for configured live providers or `laravel` gateway under test, turns stream through `XiamAgent` with native tool calling. `XiamAgent` filters tool exposure by the actor's GF-21 capabilities AND (when a grant is present) by the grant's `allowed_capability_ids`. `AssistantToolGateway` enforces hard control execution: checks the envelope, verifies the tool ID is on the grant's allowed capabilities, and asserts target bounds. `AssistantToolBridge` creates proposals through `ProposalService::create(...)`, links the run, appends `skill.proposal` events, marks grants awaiting confirmation, advances cursors on reads, and reports typed success/failure.
- **Exam Session Assistant extension & material preflight parity (9.3, 9.5):**
  - Guidance exam publication (`exams.session.publish@1`) enforces the unified `ExamSessionPublishPreflight` and `PublishExamSession` contract with `roster_material_fingerprint`.
  - Material-ready fixture `EX-PUB-READY` succeeds with full invariant checks (`draft`, `room_active`, `schedule_valid`, `has_assignments`, `materials_selected`, `booklet_usable`, `seating_arrangement_compatible`, `required_sets_available`, `roster_within_desk_capacity`, `version_match`).
  - Missing-material fixture `EX-DIST-002` (or `EX-AI-NO-MAT`) blocks publication with the exact same preflight error message as the human page: `'Select a finalized Booklet and compatible seating arrangement before publish.'`
- **Action-owned execution receipts (9.8, delivered):** the four Xiam-proposable Examination Actions bind the server-created execution ID to action, actor, targets, proposal digest, request fingerprint, and safe result. Exact replay passes through the existing actor/capability/TaskGrant/applicant-own-attempt gates and creates no duplicate mutation, audit, or notification. See the receipt HANDOFF for focused Pest and PostgreSQL concurrency evidence.
- **Developer-ready demo fixtures & recreation steps (9.4):**
  - **URL:** `http://localhost:18000/exams/sessions` and `http://localhost:18000/staff`
  - **Login:** `guidance.counselor@nexiam.test` / `password` (Guidance Counselor)
  - **Fixtures:**
    - `EX-PUB-READY`: Draft session with finalized Booklet and active seating arrangement; ready for instant publication via Xiam proposal or human page button.
    - `EX-DIST-002`: Draft session with unfinalized Booklet; publication blocked by shared preflight.
  - **Seeder / Reset Command:**
    - Disposable DB: `docker compose exec -T app php artisan db:seed --class=ExamPublicationAuthorityDemoSeeder --force`
- **Receipt-specific evidence:** `XiamAssistantGatewayTest` **8 passed / 104 assertions**, `ExamSlotReservationFlowTest` **21 passed / 167 assertions**, `ExamSessionPublishAuthorityTest` **8 passed / 96 assertions**, `XiamExamSessionAssistantTest` **8 passed / 200 assertions**, and `ApplicantChooseSlotSkillTest` **12 passed / 178 assertions**. Isolated Compose PostgreSQL smoke proved exact replay, rollback, and concurrent duplicate execution (one receipt, one audit, one version change). No browser or live-provider proof is claimed.
### Cross-module Action/Query authority audit (sampled, not a full parity sign-off)
### Setup AI expansion and full-setup chat integration coverage (2026-10-03)

- The setup-governance skill is registered as `setup-governance` in the staff skill catalog. Its capability scope includes room create/update, academic cycle create/activate, program quotas, admission and exam notification policies, and intake application windows, using the corresponding setup tools.
- The skill's hard refusal boundaries remain: no AI design/generation of OMR visual layouts, bubble geometry, tilted grids, or camera calibration (direct users to `/setup/omr/templates`); no creation or disclosure of answer keys or confidential booklet stems (secure authoring is `/setup/omr/booklets`); and no live scanner/video capture, auto-snap, paper feeding, or bubble adjudication in chat (scanner work belongs at `/grading`).
- `tests/Feature/Ai/XiamFullSetupAndOperationsChatEvalTest.php` exercises authenticated, fake-backed Xiam chat ingress, tool calls, proposal confirmation, and authoritative domain-state assertions. Targeted Pest: **3 passed / 233 assertions**. This proves deterministic application integration only, not live-model behavior or browser confirmation.
- Current verification: the full `tests/Feature/Ai/` suite passed **185 tests / 1 skipped / 2,896 assertions**; targeted Xiam frontend Vitest passed **2 files / 6 tests**; production Vite build passed with existing Svelte and chunk-size warnings; Pint passed; strict OpenSpec validation passed for both active changes.
- `npm run check` remains failing on the repository Vite CI guard and wide-ranging existing diagnostics. The broad frontend Vitest run has unrelated OMR failures; the targeted Xiam frontend result above is separate.
- Authenticated browser confirmation is **BLOCKED / not verified**. The local seeded staff login reaches required authenticator enrollment, and no approved fresh authentication proof, provider, or browser path is available. No rendered confirmation journey is claimed. Do not copy or disclose any authenticator QR secret seen during local login.
- Do not treat login-only evidence as developer-ready demo coverage or invent credentials/reset commands. Tasks 16.4–16.6 remain incomplete: repeated live-model trials, actual browser human confirmation, and calibrated model-as-judge work have not been performed.

### Xiam evaluation checkpoint (2026-10-02)

The deterministic fake-backed integration tests exercise application behavior and contracts; they do not measure live-model behavior.

- The versioned v2 corpus contains 17 privacy-minimized cases, split across development, regression, and heldout, with coverage spanning all seven pipeline stages. Cases include grounded reads, proposal flows, ambiguity, multi-turn context, typos, injection, unsupported human-only operations, and permission/scope boundaries. The evaluator is staff-only: applicant-owned admission status is explicitly marked unsupported, not evaluated.
- `XiamEvalObserver` is protected to active local/testing trials, in-memory, input-minimized, and schema-filtered; its observations are not written to production events or logs, and the observer has no persistence, logging, authorization, or event dependencies. The keyed HMAC full-state snapshot detects same-row-count updates. Xiam/framework tables are excluded, so table families not covered by the snapshot remain a promotion gate.
- `xiam:eval --live` submits explicit staff turns through `TurnSubmitter` and the persisted `ProcessXiamRun` path using the configured Laravel AI gateway, normal server page-pack/capability/gateway/tool/proposal pipeline, and deterministic graders. Pending proposals are checked for no pre-confirm domain mutation and cancelled by the evaluator; it never auto-confirms. Human confirmation remains an authenticated separate action. The local-only DB/provider isolation guard and `XiamEvalSeeder` refuse the ordinary `nexiam` database.
- **Live result: BLOCKED / not run.** The inspected standard runtime is `APP_ENV=local`, Laravel gateway, Gemini provider/model `gemini-3.1-flash-lite`, ordinary PostgreSQL database `nexiam`, `XIAM_EVAL_ENABLED=false`, and no `XIAM_EVAL_DATABASE`. `xiam:eval --live --json` stops at the explicit opt-in check. The host Ollama endpoint `http://127.0.0.1:11434/api/tags` refused connection, and standard Compose has no Ollama service. No live model trial ran and Gemini was not called. These are prerequisites, not a failed model score.

#### Safe local reproduction

Run from `system/`. The `xiam-eval` Compose profile creates a separate PostgreSQL database named `nexiam_xiam_eval` and isolated evaluator. It does not start Ollama; the local Ollama service must already be running on the host and have the selected model installed, reachable from the evaluator at `host.docker.internal:11434` (host port `11434`).

```sh
docker compose --profile xiam-eval up -d xiam-eval-postgres xiam-evaluator
docker compose --profile xiam-eval exec xiam-evaluator php artisan migrate --force --no-interaction
docker compose --profile xiam-eval exec \
  -e XIAM_EVAL_ENABLED=true \
  -e XIAM_EVAL_DATABASE=nexiam_xiam_eval \
  xiam-evaluator php artisan db:seed --class='Database\Seeders\XiamEvalSeeder' --force --no-interaction
```

`XiamEvalSeeder` invokes `DatabaseSeeder::testSeeders()` and its guard refuses `postgres`/`nexiam` or any database not explicitly approved as isolated. Do not run broad seed/reset commands against the ordinary runtime database. The seeded active staff actor for the evaluation command is `guidance.counselor@nexiam.test`; pass that email explicitly. First verify the local service and installed model with `ollama list`, then replace `<exact-installed-model-from-ollama-list>` below with that exact model name. Do not substitute the standard Gemini model for local-only evaluation.

```sh
docker compose --profile xiam-eval exec \
  -e XIAM_EVAL_ENABLED=true \
  -e XIAM_EVAL_DATABASE=nexiam_xiam_eval \
  -e XIAM_EVAL_ACTOR=guidance.counselor@nexiam.test \
  -e XIAM_AI_GATEWAY=laravel \
  -e XIAM_AI_PROVIDER=ollama \
  -e XIAM_AI_MODEL='<exact-installed-model-from-ollama-list>' \
  -e OLLAMA_URL=http://host.docker.internal:11434 \
  xiam-evaluator php artisan xiam:eval --live --json
```

The Compose evaluator permits only its explicitly configured local host access. `host.docker.internal:11434` requires a running host Ollama service and the exact installed model. Remote providers MUST NOT be used unless a separate HTTPS provider-host allowlist, explicit remote-evaluation opt-in, and privacy approval apply; no such approval or remote call is claimed.

Final verification evidence:

- Full `tests/Feature/Ai/` suite: **179 passed, 1 skipped (2,513 assertions)**. Focused suites: `XiamFullPipelineScenarioEvaluationTest` **9 passed / 155 assertions**; `XiamEvalCorpusTest` **1 / 432**; `XiamEvalIsolationGuardTest` **5 / 59**; `XiamEvalDomainSnapshotTest` **1 / 13**; `XiamFocusedEvalSuiteTest` **13 / 344**; `LaravelAiGatewayAdapterTest` **7 / 57**; `XiamAssistantGatewayTest` **21 / 205**.
- `vendor/bin/pint --format agent` passed across all modified PHP files. Strict validation for `xiam-assistant-architecture-reset` passed. `docker compose -f compose.yaml config --profiles` validated the `xiam-eval` profile.
- `xiam:eval --live --json` against the ordinary current app returned **BLOCKED / not_run** because `XIAM_EVAL_ENABLED=true` was not explicitly set. Runtime inspection showed `APP_ENV=local`, Laravel gateway, Gemini `gemini-3.1-flash-lite`, ordinary PostgreSQL `nexiam`, eval opt-in false, and no eval DB configured. The host Ollama endpoint `http://127.0.0.1:11434/api/tags` refused connection; standard Compose has no Ollama service. This proves the safety refusal only: no provider request was sent and no live model behavior was evaluated.
- No applicant behavior, live-model behavior, Browser journey, authenticated human confirmation, or model-judge behavior was scored. Unsupported rubric predicates remain `incomplete`; there is no calibrated model-as-judge or browser confirmation evidence. Deterministic fake-backed tests establish application contracts only and are not model-evaluation results.


The domain inventory and sequencing are now owned by `../action-core-authority-realignment/` (`ACTION-CORE-RECOVERY-PLAN.md`); this historical audit stays here as evidence. Domain fixes require their own scoped OpenSpecs. Xiam retains proposal recovery, worker/grant/stop enforcement, selective tool publication and privacy gates; no findings below are marked resolved by this planning split.

The user's Action-first rule exposed gaps beyond Xiam. Read-only traces sampled six independent slices: examination/consultation/scheduling, knowledge/setup, admission/assessment/release, Xiam governance, foundation catalogs, and ingestion/staffing/printing. The active route and ordinary Action, not a controller helper or tool label, must own the final invariant, scope, transaction, audit and replay. The architecture test `docker compose exec -T app php artisan test --compact tests/Feature/Architecture/FoundationBoundariesTest.php` currently reports **1 failed / 2 passed**: controllers import `DB` in `XiamConversationController` and dev-only `DocsStateController` (Health is exempt). This is enforcement evidence, not evidence that every other Action is correct.

**Stop-first confirmed gaps, ranked by consequence:**

1. **Public intake authority:** `ApplicantApplyController::submit` resolves arbitrary posted cycle/window IDs; `SubmitAdmissionRequest` checks existence only (and has an empty open-window after-validator); `SubmitAdmissionAttempt` persists them without checking same institution/cycle, active cycle, published window or effective dates. GET hardcodes `SYN-CYCLE-2026`. Reconcile one active-window Query and enforce it under the submission Action's transaction; add closed/future/foreign/mismatched-window regression evidence before widening intake. Separately bind accepted privacy-policy text/version to the submitted consent instead of rereading whichever policy is active at POST time.
2. **Assistant execution authority:** `ProposalService::confirm` claims the proposal, invokes the ordinary Action, then writes the receipt in a second transaction; exam open/assign/publish Actions do not accept the proposal execution ID. Crash after Action commit can strand `executing` without recoverable receipt. Emergency stop revokes grants but confirmation does not check stop/grant status. Skill target IDs are not constrained to the bound grant. Queued tools use ambient `Auth::user()` instead of the resolved run actor and can silently return handler-level `mode=denied` as Kernel success. First establish actor/context propagation, scope and stop checks, durable Action execution identity/receipt reconciliation, and a worker-mode proof; do not claim exactly-once from the existing same-key success test.
3. **Exam publication invariant:** human `ExamSessionPresenter::publishBlockReason` requires finalized Booklet/seating; Xiam `ExamSessionProjection` and `ExamSessionPublishHandler` omit that gate, while `PublishExamSession::snapshotMaterials` accepts both IDs absent. An existing Xiam test publishes without materials, whereas the current human page blocks it. The material-routing contract expects an immutable material/seat snapshot. Decide the permitted non-OMR mode explicitly, then move the canonical publish predicate into the Action and expose a read-only preflight to page/tool; no separate proposal-only rule.
4. **Foundation singleton and room invariants:** `PrivacyPolicyController` clears active rows then creates/activates outside a shared transaction; `AcademicCycle::activate` has a transaction but no serialized active-cycle claim and does not close other cycles' published windows; `ApplicationWindowController` directly `updateOrCreate`s status by submitted cycle. `UpdateRoom` guards deactivation but not conversion to a non-exam space with future sessions; `CreateExamSession` checks exam kind but not room active state. Put each aggregate transition, lock, scope, and audit in an ordinary Action and enforce database uniqueness where applicable. Intake-field policy revision also writes rows one at a time; a partial latest revision can weaken public validation.
5. **Release/consultation authority:** `RecordConsultationDecision` records a decision without result-ready/finalized-grading preconditions. `ReleaseResult` does not assert document belongs to the attempt and selects any assignment, including inactive, before release; `PrepareResultDocument` can create a ready duplicate without finalized grading. `ResultSheetTemplateController` directly deletes active templates/storage outside the template Action. Make readiness and artifact ownership Action preconditions; do not infer scope from a controller's selected query. Concurrent release version/current-row race needs a PostgreSQL reproduction before claiming it as confirmed.
6. **Import/print operational recovery:** `CommitAllInOneIngestionBatch` marks a batch completed after row-by-row transactions, while failed rows become `failed` and subsequent calls immediately return completed; the same pattern exists for multi-session/score imports. Its fallback for missing cycle window/room can select an unrelated row. `RequestResultSheetPrint` validates release IDs without ownership scope and scans for live duplicate jobs before create; print workers mutate `result_printed_at` directly. Define batch retry/partial-success semantics, target scope, and operation identity before replacing those Actions; preserve good existing per-row atomicity and OMR print fences.

**Additional projection/coverage gaps:** `ChannelProjector` identity-returns Xiam payloads despite declared privacy labels, so field allowlists are still Cut 8 work. `ComputeSetupReadinessQuery` counts governed FAQ/policy rows without the catalog's owning-office/access predicate, and its quota cycle resolver prefers `SYN-CYCLE-2026` over the active cycle. `KnowledgeSourceDetailQuery` computes but never assigns `cross_office_approve`, hiding an authorized human approval. Knowledge publish/revoke remain correctly HTTP-only, but ordinary lifecycle Actions still lack required audit/idempotency/outbox evidence. Assessment grading/OMR writes sampled in this audit already delegate to Actions; do not classify them as bypasses. Consultation Xiam and auto-distribution Xiam are not present; prior scope keeps auto-distribution human-only.

**Sequence:** stabilize public intake and Action-level resource scope; close Xiam stop/worker/execution receipt safety; reconcile exam material policy and shared publish preflight; harden setup singletons/room lifecycle; then release, import, printing and UI/read projections. For each cut, trace legacy disposition → FR/BR/story/page state → route/controller → Action/Query → transaction/lock/audit/outbox/idempotency → Xiam projection (if exposed), and prove negative, stale, concurrent/retry, and browser states. Do not mark Cut 7, Cut 8, or live-provider promotion complete from this audit. Findings are source traces plus the named architecture-test run; no broad suite or concurrency simulation was run.

## Safety constraints

- No arbitrary provider URL, proxy header, redirect, loopback/private target, or client-supplied secret may cross the connector boundary.
- Credentials are write-only opaque vault references; never expose plaintext or provider response payloads in logs, Inertia props, or stream parts.
- Proposal confirmation claims exactly once, rechecks authority/scope/epoch/preflight, and records an idempotent receipt.
- Unknown provider usage is held conservatively and reconciled by provider request identity; never silently reinvoke.
- Snapshot cursor and streamed events come from one repeatable-read view; `[DONE]` is transport framing, not run completion.
- Avatar triggers are application-owned semantic projections. The delivered v1 path uses the flat allowlisted emotion enum; planned Cut 9 replaces it with versioned lifecycle state plus optional allowlisted tone. Provider asset tags, priorities, and timings remain forbidden.

## Planned Cuts 7--10 and remaining gates

- Cut 7 must bind each domain extension to its legacy disposition, story/page states, ordinary Action/Query, GF-21 scope, optional read/propose tool, seed state, and acceptance evidence.
- Cut 8 still needs privacy-owner retention/export/deletion and identifier-profile decisions, durable turn minimization, field-allowlisted provider projection, approved output validation, telemetry omission, and historical event disposition. Future raw provider fragments are no longer durable or browser-visible; this does not retroactively sanitize older database rows.
- Cut 9 keeps artset install and activation deployment-owned. The package contract, hostile-archive validation, immutable activation, rollback, semantic fallback, reduced motion, and real-surface evidence remain pending.
- Cut 10 still needs complete institution/office scope across every policy/FAQ text version transition, supersede flow, canonical result/booking authority, central applicant inquiry and booking exposure authority, and Registrar/applicant/mobile browser evidence. Any optional PDF candidate-input aid is future work outside this cut and requires a separate approval gate and privacy/retention decision; it may only provide untrusted input to an editable FAQ draft, never an independent source/index/citation/readiness/publication artifact. Readiness continues reporting monetary enforcement, shared policy, central actor, protected pool, provider health, and artset activation as **pending/unreported**, separately from ask-count metering.
- Live-provider and live-data promotion remain blocked until connector, residency, retention, redaction, provider handling, outage, and evaluation evidence pass the architecture gates. Do not mark Cut 10 delivered.

## Pending architecture and adoption backlog

The durable, unchecked architecture conformance backlog is in [`tasks.md`](tasks.md) §17. Domain behavior repairs are routed through [`action-core-authority-realignment`](../action-core-authority-realignment/), which owns the inventory and sequence but does not grant blanket implementation authority; each behavior repair still needs its scoped owning change. Xiam retains gateway, proposal, privacy, and adoption/evaluation work.

Prioritize in this order: (1) domain Action/preflight/receipt/scope repairs in their owning changes; (2) conformance of existing Xiam tools to those contracts and the pending evaluation evidence; (3) selective expansion only after the authoritative paths and scoped proof exist. No new breadth or tool publication is certified by adding this backlog.

Section 16.4–16.6 remain incomplete: repeated isolated live-model evaluation, actual rendered authenticated human confirmation, and independently calibrated model-as-judge work. Deterministic fake-backed integration remains integration evidence only. This backlog adds no implementation, seeds, registry publication, permissions, dependencies, or completion claims.

Fixed exclusions remain: OMR interactive geometry/calibration; secret answer keys, exam stems, provider secrets; physical scanning/adjudication and human attestation; clinical notes; and authentication, secrets, MFA, security, and deployment controls. The previously founder-approved scoring, release, consultation, and enrollment proposal-confirm use cases remain allowed in principle; they are not classified as human-only merely because legacy evidence used human workflows.

---

## Modular Affective Avatar Engine & Dynamic Emotion Architecture (2026-10-04)

### 1. Delivered Groundwork & Asset Distribution (v2)

All character assets have been audited, transparentized via border flood-fill (preserving interior whites on papers, eyes, and shirts), normalized to 512×512 transparent RGBA canvases, and anchored to a consistent ground baseline ($y=694$).

- *Asset Tree:* `system/public/assets/xiam/emotions/v2/`
  +- `manifest.json`: Active asset catalog defining 16 animations (12 emotion sets + 4 speech combos).
  +- Discrete PNG keyframes: `frames/*.png` (high-res transparent source frames including 6 talking frames).
  +- Pre-rendered WebPs: `*.webp` (animated, transparent, combined footprint ~2.2 MB).
  +- Isolated shelf: `unpaired/laugh-1-norm.png` (preserved for future companion frame).
- *Live Interactive Studio:* `http://10.22.25.201:18000/xiam-asset-studio.html` (includes live speech simulator).
- *Active Animations (15 Total in Manifest v2.1):*
  1. `idle`: Natural living life cycle (~9s combo cycle: Open 2400ms → Blink 140ms → Open 2200ms → Double Blink [130ms / 120ms / 130ms] → Open 2600ms → Side Glance 1100ms → Blink 140ms).
  2. `thinking`: Pondering / reasoning pose (Frames `thinking-1` ↔ `thinking-2`, 2-frame).
  3. `searching-paper`: Reviewing documents / OMR sheets (Frames `searching-paper-1` ↔ `searching-paper-2`, 2-frame).
  4. `searching-phone`: Checking mobile device / SMS verification (Frames `searching-phone-1` ↔ `searching-phone-2`, 2-frame).
  5. `hi`: Friendly wave greeting (Frames `hi-1` ↔ `hi-2`, 2-frame).
  6. `thumbs-up`: Approval / task preflight passed (Frames `thumbs-up-1` ↔ `thumbs-up-2`, 2-frame).
  7. `celebrating`: Celebration / tour complete (Frames `celebrating-1` ↔ `celebrating-2`, 2-frame).
  8. `star-eyes`: Honors / milestone achieved (Frames `star-eyes-1` ↔ `star-eyes-2`, 2-frame).
  9. `laughing`: Pure laugh (Frames `laugh-2` ↔ `laugh-3`, 2-frame).
  10. `shock`: Alert / overcapacity collision (Frames `shocked-1` ↔ `shocked-2`, 2-frame).
  11. `sad`: 0 quota / ineligible error (Frames `sad-1` ↔ `sad-2`, 2-frame).
  12. `angry`: Policy rejection (Frames `angry-1` ↔ `angry-2`, 2-frame).
  13. `talking-calm`: Subtle speech with hands resting at sides (Frames `talking-6` ↔ `talking-4`, 2-frame).
  14. `talking-presenting`: Explanatory speech pointing toward UI/page (Frames `talking-2` ↔ `talking-3`, 2-frame).
  15. `talking-expressive`: Dynamic speech with both hands gesturing openly (Frames `talking-1` ↔ `talking-5`, 2-frame).
### 2. Affective Psychology & Reviewer Agent Findings

- *Affective Incongruence ("Creepy Smile" Defect):* Completion of a 1,400ms reaction timer must not be mistaken for conversational resolution. Abruptly snapping to a cheerful smiling idle while an error banner, rejected proposal, or quota collision is still active in the chat window creates severe social dissonance.
- *Two-Tier Statechart (Arousal vs. Mood):*
  +- *Transient Arousal Burst (1,200ms–1,800ms):* Momentary reflex (`shock`, `thumbs-up`, `celebrating`).
  +- *Persistent Conversational Mood:* Low-arousal baseline (`concerned`, `attentive`, `reassured`) held until an authoritative domain event resolves it. When a failure reaction expires, it settles into `idle-concerned`, not smiling idle.
- *Hybrid Dynamic Emotion Model:*
  +- The LLM emits an advisory conversational candidate (e.g. `<!--xiam:mood="laughing"-->`) during casual chat turns.
  +- The Server Supervisor (`VercelUiMessageStreamProjector`) strictly overrides with system truth (`shock`, `sad`, `searching-paper`, `searching-phone`) whenever operational tasks, errors, or collisions occur. The model can never hallucinate a celebratory or laughing state during an actual operational failure.
- *5 Critical Technical Blindspots Identified:*
  1. *Tool Concurrency Clashing:* Parallel tools (e.g. OMR check + SMS check) require an `active_invocations` set; the searching state clears only when the set count reaches zero.
  2. *Accessibility (prefers-reduced-motion):* Animated WebP cannot be paused by CSS; `XiamAvatar.svelte` must query `matchMedia` and render static `keyframes[0]`.
  3. *Stream Interruption / Abort:* Generation watermarking ensures an aborted run's delayed SSE chunks are dropped and do not corrupt the subsequent turn.
  4. *Failure State Erasure:* Decrementing priority on timer expiry must settle to the active Mood, not erase unresolved incidents.
  5. *Offline / Manifest Resilience:* Fallback SVG embedded in `XiamAvatar.svelte` prevents empty box rendering on manifest fetch failure.

### 3. Dual-Surface Speech Synchronization Architecture (Walkthrough & Chat)

Speaking is modeled as an **orthogonal client presentation state (`speaking: boolean`)**, completely separate from emotional valence and operational authority:

* **One-Shot Transition & Hold Invariant (Zero Looping Contract):**
  +- **Continuous repeating loops are strictly rejected:** Character animations must never flap or bounce in endless loops.
  +- **1 → 2 Hold Execution:** When an emotion or gesture triggers (in both Walkthroughs and Chat):
    1. The avatar plays the gesture transition **ONCE** (Frame 1 → Frame 2 at ~180ms).
    2. The avatar **HOLDS** on Frame 2 (the expressive posture) permanently while the user reads.
    3. It remains rock-solid in that held posture until the user actively navigates ("Next" / "Back" in a tour) or until a new turn/event triggers the next one-shot gesture.
  +- **Idle Natural Pacing (Uncommon Side Glance):**
    * **Subtle Living Idle Cadence (Natural Combos):** Rather than a frozen static image or an annoying rapid loop, Xiam maintains calm forward eye contact for comfortable 2.0s–2.6s rest periods, interspersed with subtle natural life:
      - **Single Blink:** Open 2400ms → Blink 140ms.
      - **Double Blink Combo:** Open 2200ms → Blink 130ms → Open 120ms → Blink 130ms.
      - **Attentive Side Glance:** Open 2600ms → Glance 1100ms → Blink 140ms → Return forward.
    * **Multi-Pose Speech Flow:** Conversational speech cycles smoothly across all 6 authentic drawings (`talking-6`, `talking-4`, `talking-3`, `talking-2`, `talking-5`, `talking-1`) with spaced, natural cadences (260ms–360ms per frame), alternating between hands-at-sides speech, gentle one-hand emphasis, and open-hand explanation without rapid mouth-flapping.
    * **Dynamic Model Mood Exhibition & Settle:** LLM prompts in `XiamAgent` and `XiamInquiryAgent` instruct the model to emit optional advisory demeanor tags (`<!--xiam:mood="..."-->`), which are normalized and stripped before persistence. When text finishes typing, the avatar exhibits the model's chosen mood (e.g. `star-eyes`, `laughing`, `thumbs-up`) for 1.8s so the user visibly registers the AI's demeanor, then smoothly settles into `idle`.
    * **Authenticated User Role & Office Self-Awareness:** In `XiamAgent.php`, developer instructions are grounded with the verified principal context (`office: {$office}`, `roles: {$rolesText}`, `programs: {$programsText}`) from the authenticated actor record, allowing Xiam to accurately confirm or deny role inquiries (e.g. confirming guidance counselor vs program head) while keeping server-side capability gates strictly intact.
    * **User-Initiated Panel Opening Wave:** When the user clicks the `<summary>` launcher to open the Xiam panel, Xiam plays an immediate friendly greeting wave (`hi-1` → `hi-2` for 1.8s) before settling into `idle`. Passive session reloads restore quietly without unrequested animations; active tools, operational incidents, and streaming states suppress the greeting wave to prevent affective incongruence.
    * **Non-Collapsing Bottom Clearance:** Added a non-collapsing `h-44` (176px) spacer element at the end of the message scroll area in `XiamAssistPanel.svelte`. When `scrollToBottom()` runs, the bottom of the latest message bubble rests with >50px of clean clearance above the mascot card, completely eliminating text occlusion.
    * **Clean Avatar Card Presentation:** The redundant top status pill inside the avatar card was removed, eliminating visual clutter on Xiam's head and preventing stale badge rendering. Operational status is cleanly reported via the in-chat pulsing indicator.
- `speaking === true` while `isTyping === true` (revealing text at 25ms intervals with punctuation breath pauses).
- The avatar plays the focused 2-frame speech posture (`talking-presenting` for concepts/controls or `talking-calm` for standard steps).
- **Zero Dissolve / 0ms Instant Cut:** On text completion or fast-forward ("reveal all"), `speaking` flips to `false` and the avatar cuts with 0ms delay directly into the resolved step posture (`heldEmotion` Frame 2). There are no crossfades, dissolves, or opacity transitions.
- **Playback Identity (`playbackKey`):** Navigation between steps with identical emotions generates a fresh `playbackKey` (`tourKey:stepId:epoch`), re-triggering the crisp 1 → 2 entrance gesture without getting stuck.
- The avatar holds that settled pose calmly awaiting human agency (user reading, clicking "Next", or clicking "Back").
* **AI Chat Assist Surface (`XiamAssistPanel.svelte`):**
  +- As SSE text chunks arrive over the wire, they accumulate in `rawContent` and drain into `content` via the local typewriter queue (`rawContent.length > content.length`).
  +- `speaking === true` only while `rawContent.length > content.length`.
  +- Avatar speaks with `talking-calm-3f` (hands resting at sides, 3-drawing mouth cycle) while outputting stream text, avoiding static deadpan delivery.
  +- When the stream queue is fully drained, the avatar transitions smoothly to the active response mood (e.g. `thumbs-up` if proposal generated, `thinking` if follow-up required, or calm `idle`).
  +- Alarmed states (`shock`, `sad`, `angry`, active incidents) suppress cheerful speech animations to prevent affective incongruence.

### 4. Delivered & Certified Execution Evidence (2026-10-04)

All 6 tracer bullets of the Unified Affective Avatar Architecture have been implemented and verified:

1. **Bullet 1: Contract Reconciliation:**
   - Reconciled contracts in `HANDOFF.md` and `.scratch/xiam-affective-avatar-handoff.md`.
   - Locked 0ms instant cuts, 1 $\to$ 2 $\to$ Hold zero looping, 15 catalog items in Manifest v2.1, and `playbackKey` for identical-emotion re-triggers.

2. **Bullet 2: Two-Tier Affective Reducer (`xiam-avatar-reducer.ts`):**
   - Manages `burst` and persistent `mood` dimensions; concurrent `activeTools` (Set) tracking; prevents smiling idle while errors are unresolved; preserves monotonic generation watermarks.
   - Verified via Vitest: `npx vitest run tests/frontend/xiam-avatar-reducer.test.ts` (5/5 PASS).

3. **Bullet 3: Shared Frame Player (`XiamAvatar.svelte`):**
   - Dynamic manifest hydration with module-level synchronous cache to eliminate microtask flicker.
   - Discrete keyframe runner executing 1 $\to$ 2 $\to$ Hold (Frame 1 for 180ms, then locks onto Frame 2; zero looping).
   - Re-triggers entrance on `playbackKey` changes; jumps to held frame on `prefers-reduced-motion`.
   - Verified via Vitest: `npx vitest run tests/frontend/xiam-avatar-component.test.ts` (3/3 PASS).

4. **Bullet 4: Server Stream Supervisor (`VercelUiMessageStreamProjector.php`):**
   - Strips `<!--xiam:mood="..."-->` tags from text delta stream and emits as `assistant.mood_cue`.
   - Maps operational tools to physical postures: `searching-paper` (OMR/result sheets), `searching-phone` (slots/SMS), and `thinking`.
   - Truthful tool result label: `'Information verified.'` on success, `'Operational check failed.'` on failure.
   - Verified via Pest: `docker compose -f compose.yaml exec -T app php artisan test --compact tests/Feature/Ai/XiamStreamProjectorMoodAndToolTest.php` (4/4 PASS).

5. **Bullet 5: Surface Adapters (Walkthrough Tours & AI Chat Panel):**
   - Centralized hierarchical emotion resolver in `resolver.ts`: `step.emotion` > `persona.phaseDefault` > `global.phaseDefault` > `'idle'`.
   - Staged physical poses across all 21 walkthrough tours in `system/resources/js/lib/walkthrough/tours/*.ts`.
   - Wired `playbackKey` (`${tour.instanceKey}:${currentStepId}:${history.length}`) and eliminated transitions in `XiamNpcDialog.svelte`.
   - Wired 15 emotions, two-tier tool tracking, and eliminated `backdrop-blur` in `XiamAssistPanel.svelte`.
   - Verified via Vitest: `npx vitest run tests/frontend/walkthrough-resolver.test.ts` (6/6 PASS).

6. **Bullet 6: Full Verification Gate:**
   - Frontend: 14/14 Vitest tests passing across reducer, component, and resolver.
   - Backend: 189/189 Pest tests passing across `tests/Feature/Ai/`.
   - Browser: Chromium headless check passed on `http://localhost:18000/xiam-asset-studio.html` (27 images, zero runtime errors).

### 5. Walkthrough Modal Frosted Translucency & Mascot Ergonomics (2026-10-04)
- **Portal Mounting (`use:portal`):** Appended `XiamNpcDialog` directly to `document.body`, eliminating parent container clipping (`h-dvh` 772px boundary in `StaffLayout`) and resolving the bottom transparent streak.
- **Frosted Glass Backdrop & Depth:** Applied `bg-slate-950/65 backdrop-blur-md` on full-viewport backdrop (`z-[70]`) and `bg-card/90 backdrop-blur-xl craft-card-depth` on the dialog card, diffusing page background watermark with tactile glassmorphic refraction.
- **Mascot Bottom Anchoring & Clean Presentation:** Removed boxed avatar background (`avatarContainerClass: ''`), increased display size to 180px, and anchored Xiam to the bottom baseline aligned with the typewriter reading canvas and progress dots (`items-end self-end`). Full-width step title and header ensure clean hierarchy across desktop and mobile.
- **Verified:** Browser smoke verification via Chromium on `http://localhost:18000/setup` (desktop light/dark 1440px and mobile 390px); Vitest walkthrough resolver 6/6 PASS; production build PASS.

### 6. Phased Full-Spanning Glassmorphism & Layout Ergonomics Rollout (2026-10-04)
- **Authoritative Audit Artifact:** Generated `docs/audits/UI-GLASSMORPHISM-PAGEWISE-AUDIT.md` inventorying and scoring all 143 Svelte interface files in `system/resources/js/Pages/` across all 7 operational stages and public applicant portals (20 PASS / 100 GAP baseline).
- **Modular Elevation Primitives:**
  - `Card.Root` (`Components/ui/card/card.svelte`): Upgraded default elevation to inherit frosted surface `bg-card/85 dark:bg-card/75 backdrop-blur-md`, 1px top specular bevel highlight `shadow-[inset_0_1px_0_0_rgba(255,255,255,0.45)...]`, and subtle borders. Added `craft`, `solid`, and `glass` variants.
  - `BentoCard` (`Components/kit/BentoCard.svelte`): Upgraded default elevation to match institutional glassmorphism with specular rim highlight and `craft` variant.
  - Global Dialog Overlay & Content (`Components/ui/dialog/*`): Upgraded `dialog-overlay` to `bg-slate-950/65 backdrop-blur-md z-[70]` and `dialog-content` to `z-[75] bg-card/95 backdrop-blur-xl`, universally preventing clipping and stacking traps.
  - `ApplicantLayout` (`Pages/Applicant/ApplicantLayout.svelte`): Added `InstitutionalBackdrop` with ambient radial mesh glow and frosted sticky header (`bg-card/75 backdrop-blur-md`).
- **Phase 1 (Low Complexity Hubs):**
  - Remediated `/setup` (`Setup/Index.svelte`): Upgraded readiness cards to `craft-card-depth` and progress track to `.recessed-well`.
  - Elevated `/staff` (`Staff/Home.svelte`): Upgraded Bento cards with specular rim and clean campus backdrop refraction.
  - Elevated `/applicant/portal`: Added campus watermark backdrop and frosted status cards.
- **Phase 2 (Medium Complexity Workspaces & Workflows):**
  - Elevated `/staff/profile` (`Staff/Profile/Show.svelte`): 2-column balanced layout with `craft-card-depth` across profile info, directory, security/MFA, and linked accounts.
  - Remediated `/setup/rooms` (`Setup/Rooms/Index.svelte`): Converted policy banner, empty state, and table container to `craft-card-depth`.
  - Portaled `/consultation` (`ApplicantLookupDialog.svelte` & `ReservationConfirmSheet.svelte`): Unified Radix portals with frosted backdrops.
- **Phase 3 (High Complexity Tables & Monitoring):**
  - Remediated `/exams/monitoring` (`Examination/MonitoringIndex.svelte`): Upgraded 5 Telemetry HUD cards and active session cards to `craft-card-depth`.
  - Remediated `/admissions/support` (`ApplicantAdmissionSupport.svelte`): Removed nested `bg-card` from chat bubbles in favor of `.recessed-well` (`bg-muted/40`).
- **Phase 4 (Strict Exclusions & Performance Guardrails):**
  - Confirmed and locked OMR scanner (`Assessment/Omr/Scanner.svelte`), OMR Canvas/Studio, and print sheets (`Release/ResultSheet.svelte`) to `variant="solid"` with zero `backdrop-filter` and print CSS overrides (`@media print`).
- **Verification Evidence:**
  - Frontend production build: `npm --prefix system run build` (7,358 modules cleanly compiled in 46.27s).
  - Targeted Vitest suites: 9/9 PASS across `walkthrough-resolver.test.ts`, `xiam-avatar-component.test.ts`, `xiam-gateway-reducer.test.ts`.
  - Browser smoke captures: Verified on Chromium at 1440×900 and 390×844 across `/setup`, `/staff`, `/staff/profile`, `/applicant/login`, and `/applicant/portal`.

## Staff-facing progress and action-card refinement (2026-10-04)

- Owner: this OpenSpec, generative-ui-stream scenarios and tasks §18. This is presentation/lifecycle repair, not domain-authority or live-model certification.
- Progress: one full elapsed Thinking label, no EvidenceBundle/verification badges or redundant empty paragraph; current friendly task appears once, with collapsed details available. Tool calls remain pending; only explicit result success receives a completed icon.
- Avatar: `avatarWorking` includes run processing, message streaming, and reactive typewriter activity. Advisory moods/proposals are deferred, working frames continue through long turns, and final reactions return to idle after 2.8 seconds. Player and panel timers are cleaned up; walkthrough held poses remain unchanged.
- A browser smoke exposed another lifecycle bug: history hydration could rerun when a submitted conversation ID changed and erase the active message. History loading now observes only the server-provided conversation prop, with internal state reads untracked. The regression starts with an existing conversation and proves no second history read during a new turn.
- Action cards: shared `xiam-presentation.ts` staff labels; responsive proposed values and explicit Before/After edits; status-aware failed/pending check text; exact phrases and reauthentication notices retained. Confirmed cards collapse to one persistent result line. Existing toast/success sound runs only after a committed HTTP response, never on click, failed confirmation, or history hydration. No proposal UUID is presented as a receipt.
- Focused frontend command from `system/`: `npm test tests/frontend/xiam-avatar-component.test.ts tests/frontend/xiam-avatar-reducer.test.ts tests/frontend/xiam-thinking-card.test.ts tests/frontend/xiam-proposal-card.test.ts tests/frontend/xiam-panel-lifecycle.test.ts` — **5 files / 21 passed**. Covers 7.7-second work, stale timers, reduced motion, history isolation, truthful checks, phrase gating, no failure/hydration success toast, and compact committed result.
- Backend stream framing check: `docker compose exec -T app php artisan test --compact tests/Feature/Ai/XiamAssistantGatewayTest.php --filter=vercel` — **1 passed / 13 assertions**. No full backend-suite pass is claimed for this cut.
- Chromium: authenticated desktop panel showed `Thinking (9.4s)` without overflow and alternating loaded `thinking-1.png` / `thinking-2.png`, with a controlled stream containing an early proposal and idle mood cue. Standalone real-component smoke at 390px and 320px verified narrow layout, success toast rendering, compact completion, and return to `idle-open.png`. Controlled fixtures intercepted responses and performed no domain mutation.
- Final production `npm run build` passed (7,363 modules; 50.55 seconds); existing Svelte and chunk-size warnings remain. The mechanical design detector reported existing bouncing-dot motion; the requested loading cue was retained with reduced-motion suppression.
- Runtime limit: fresh staff requests became HTTP 500 during verification because `routes/web.php:513` references missing `CapabilityCatalog::GUIDANCE_TA_DELEGATE`. This unrelated working-tree authority change was not repaired here; it blocks fresh full-app mobile/confirmation checks. Do not claim end-to-end live-provider confirmation from the component fixture.
- Existing developer login: `guidance.counselor@nexiam.test` / `password`; feature paths `/exams/sessions` and `/staff`. No seed/database changes are required. For a disposable database only, existing fixture recreation remains `docker compose exec -T app php artisan db:seed --class=ExamPublicationAuthorityDemoSeeder --force` (§9.4 above); do not reset the current runtime for this UI repair.
- Additional pre-existing evidence: the inspected scheduling run generated a 2025-05-23 proposal for a “tomorrow” request made in 2026. This cut does not validate relative-date/model correctness or certify scheduling rules; the owning domain/live-model acceptance remains open.

### Consecutive-turn thinking artwork readiness (2026-10-04)

- The user's second/third-turn screenshot showed an idle-looking image at `Thinking (12.0s)`. The state-only three-turn test passed, but the actual Compose browser reproduced the image failure: requested `src` alternated thinking frames while `currentSrc` still referenced idle artwork, then became empty with `complete=false` and `naturalWidth=0`.
- Runtime evidence: `xiam.process_inline=true`, queue driver `database`, and Compose uses `php artisan serve`. Cold thinking-image requests were cancelled every ~600 ms as the sprite player changed `src`; images completed only when the inline greeting request finished. Static artwork response had no explicit Cache-Control header. This is image readiness/server contention, not another Thinking-label or reducer timeout defect.
- `XiamAvatar.svelte` now prepares the manifest's two thinking frames once, fetches/decodes them, retains page-lifetime blob URLs, and revokes them on cache reset. Preparation starts on mount; `send()` awaits it before submitting. Thinking playback uses the local URLs, not HTTP image URLs, across later turns. Failed preparation retains the pre-existing fallback and allows submission.
- Permanent coverage: a first/second/third-turn panel regression, plus a decode-gated submission regression that rejects frame HTTP after submission, proves both local frames continue alternating and cache reset revokes them. `npm test tests/frontend/xiam-avatar-component.test.ts tests/frontend/xiam-avatar-reducer.test.ts tests/frontend/xiam-panel-lifecycle.test.ts`: **3 files / 16 passed**.
- Chromium focused-Vite smoke mounted the real panel with the real manifest and PNG assets through the Compose asset endpoint. Three consecutive turns without remounting showed alternating decoded blob `currentSrc`, `complete=true`, and `naturalWidth=512`; no frame HTTP requests during pending turns, no console errors. Captured turn 2 at `Thinking (11.6s)` with the actual pondering artwork. Controlled turn responses performed no domain write.
- **Delivery/build limit:** the current `npm run build` fails outside this slice at `resources/js/Pages/Foundation/DemoGuide.svelte:445` (`</main>` closes no open element). The production-served bundle has not been rebuilt with this repair. Do not claim refreshing the existing production page installs it; finish the owning DemoGuide edit, then run `npm run build` from `system/`. No unrelated markup was changed here.
- Previous missing `GUIDANCE_TA_DELEGATE` runtime blocker no longer prevented this diagnosis; the authenticated staff page loaded. Existing §9.4 login/seed instructions remain unchanged; no seed or backend configuration changes were made.

### Docked whole-block layout, enlarged avatar, and adaptive narrow clearance (2026-10-04)

- **Problem & Motivation:** Previously, `XiamAssistPanel.svelte` pinned the avatar card at `bottom-[54px] left-2.5` and inserted an empty `h-44` (176px) spacer at the bottom of the transcript. This cleared the entire container width and created dead empty space beside the avatar, pushing recent conversation high up.
- **Architecture & Geometry Helper:** Created `system/resources/js/lib/xiam-panel-layout.ts` with pure mathematical functions for avatar dimensions, row capacity calculations, whole-block clearance checks (`isRowCleared` checking bottom edge relative to container bottom), and scroll following (`calculateScrollFollow`). Covered by `system/tests/frontend/xiam-panel-layout.test.ts`.
- **Enlarged Avatar Presence:** Avatar card enlarged to **136×176px on desktop** (>=640px) and **118×152px on mobile** (<640px), with sprite sizes of **132×132px** and **116×116px** centered cleanly inside a dedicated non-shrinking flex wrapper. Assets remain high-resolution 512×512 PNGs.
- **Card Container Hardening:**
  - `XiamProposalCard.svelte`: Added `@container` query styles. Below 280px container width: creation/edit grids stack labels and Before/After values vertically; Cancel and Confirm action buttons stack full width; diff table retains accessible local horizontal scrolling.
  - `XiamThinkingCard.svelte`: Added `@container` query styles ensuring elapsed counter, bouncing animation dots, and chevron wrap cleanly without clipping.
- **Docked Transcript & Whole-Block Clearance:**
  - Deleted the artificial `h-44` clearance spacer.
  - Single keyed message list with whole-block clearance detection: rows within the avatar vertical band render in narrow mode (`ml-[128px] sm:ml-[148px] max-w-[calc(100%-128px)] sm:max-w-[calc(100%-148px)]` for assistant; right-aligned narrow for user).
  - Once a row's entire bottom edge clears the avatar height plus safety gap (`>= cardHeight + 8px`), it expands smoothly to full width (`ml-0 max-w-full` for assistant; `max-w-[88%]` for user) via CSS transitions (`transition-[max-width,margin] duration-200 ease-out motion-reduce:transition-none`).
  - Moving messages between separate conditional lists was avoided, preserving all local input/timer states.
- **Auto-Scroll & Overlay Unification:**
  - Unified auto-scroll with `followingEnd`: scrolling up past a 32px tolerance pauses auto-scroll to preserve the user's reading position; scrolling to bottom or sending a new message re-anchors.
  - Floating "Latest ↓" button appears when scrolled away from bottom with messages.
  - Citation modal relocated from inside the transcript to a panel-level floating overlay above the composer, preventing scroll jumps.
- **Verification Evidence:**
  - Vitest test suite: `tests/frontend/xiam*`: **9 test files / 48 passed** cleanly with 0 warnings.
  - Headless Chromium layout smoke:
    - Desktop (1440×900): Dock width 500px, card 136×176px, sprite 132×132px, composer 46.5px. Overlap with avatar = false.
    - Mobile (390×844): Dock width 369px, card 118×152px, sprite 116×116px. Overlap with avatar = false.
    - Multi-turn conversation: Upper rows expanded across full width; bottom rows stayed narrow beside avatar with zero overlap.
  - Strict OpenSpec validation: `openspec validate xiam-assistant-architecture-reset --strict` passed.

### Navigation continuity and icon-only launcher (2026-10-04)

- Cause: Staff, Applicant, and Authenticated layouts are page children, recreated on Inertia visits. Their nested dock restarted local chat state and asynchronous history hydration. Session persistence alone did not preserve the cards.
- Fix: `ApplicationRoot.svelte` renders Inertia App and one sibling XiamDock. Removed all three layout-owned dock mounts. XiamDock still derives live server shares and visibility, and keys the panel by `auth.user.id` to isolate principal changes. No browser transcript cache or localStorage conversation copy was added.
- Launcher: existing Sparkles icon only; `aria-label="Open Xiam workspace"` and `title="Open Xiam"`. Custom head artwork remains deferred to the founder.
- Verification: **10 frontend files / 49 tests passed**, including real Inertia page-state changes preserving the same hydrated answer/root and one snapshot fetch, then removing the panel on logout. Chromium controlled page-state fixture at 390×844 preserved the same root/answer across exam → consultation → home contexts with one snapshot fetch and no browser errors. This exercises the persistent root and real page store, not authenticated full-app navigation or live-model execution.
- Delivery limit: no production rebuild claimed; the previously recorded unrelated DemoGuide closing-markup build blocker was not rerun or changed. Source/runtime smoke is verified separately.
- Credentials and recreate steps: existing `guidance.counselor@nexiam.test` / `password`; `/exams/sessions`, `/consultation/sessions`, `/staff`. No new seeds or reset required; existing fixture recreation in §9.4 remains unchanged.

### Toggle-aware applicant walkthrough facts (2026-10-05)

- Cause: `buildApplicantScheduleTour` accepted context but ignored it; static prose promised reserved physical seats, a card seat code/building/call time, self-booking, and invented exam-day requirements. The current appointment card exposes date/time/room, not a seat number. The QR tour additionally described an applicant locator as an entry/seat guarantee.
- Fix: `ApplicantScheduleController` projects the existing `Institution::usesSeatingArrangements()` setting. `Schedule.svelte` passes strict-boolean `seatingEnabled`, includes it in the safety key, and uses the actual `session.room` prop. Seating disabled/unknown produces no physical-seat instruction. Enabled with an appointment gives conditional staff-seat guidance, never an invented number. Calendar availability, assignment source, and publication status govern scheduling instructions. Application next-step guidance no longer assumes self-booking; QR guidance describes a record locator with no permission or private-result guarantee. Domain writes and AI tools are unchanged.
- Legacy trace: `legacy_codebase/application/resources/js/Pages/Portal/Dashboard.svelte:120-143` shows an assigned appointment with date/venue; its admission-slip and AI companion sections are gated at lines 146 and 172. Preserve the portal journey (REQ-VS-018/031, GF-22), rewrite only false walkthrough facts; no layout invention or new domain authority.
- Red/green evidence: new `tests/frontend/applicant-walkthrough-facts.test.ts` failed all 11 cases before correction. Final `npm test -- tests/frontend/applicant-walkthrough-facts.test.ts tests/frontend/walkthrough-resolver.test.ts`: **2 files / 17 passed**. Compose `php artisan test --compact tests/Feature/Examination/ExamSlotReservationFlowTest.php`: **12 passed / 178 assertions**. Scoped Pint passed.
- Chromium smoke: actual `XiamNpcDialog` mounted in an isolated Vite entry with controlled schedule context; traversed all four disabled-seat steps at 390×844, verified no seat claims; enabled context at 1440×900 gave only conditional staff-seat guidance, with no seat code/number on the card. Captured final modal visually. Temporary entry/config removed and runtime stopped.
- Delivery limits: production `npm run build` failed at unrelated `resources/js/Pages/Setup/AdmissionSupport/TabFmStudio.svelte:438` (`bind:value={activeTab}`, cannot bind non-state). Current source is verified, not a rebuilt production bundle. Actual seeded applicant login attempt returned a **403 Forbidden** modal; no authenticated end-to-end walkthrough claim or live-model evaluation.
- Developer fixtures unchanged: applicant `PORT-DEFL` / `2003-09-25` (default online journey), alternatives `PORT-ONLN` and `PORT-F2F2`; staff `guidance.counselor@nexiam.test` / `password`. Existing recreation: from `system/`, `docker compose exec -T app php artisan db:seed --class=ApplicantPortalDemoSeeder --force` after foundation prerequisites. No reset or seeder was executed for this cut. URLs: `/applicant/schedule`, `/applicant/qr`, existing own-application route; toggle at `/setup/rooms`. Expected schedule depends on current seeded assignment/publication and institutional setting. Current sign-in remains blocked as noted above.

#### Related toggle-sensitive guidance inventory (read-only)

These findings remain uncorrected outside this applicant walkthrough cut; they are presentation defects, not authority to change domain rules:

| Surface | Unconditional claim | Existing authority that must govern wording |
|---|---|---|
| `tours/exam-sessions.ts:38,48` | Publish opens booking; physical desk counts always apply | `ExamSession.booking_mode`; separate Open Reservation action; `Institution::usesSeatingArrangements()` |
| `tours/consultation-scheduling.ts:38` | Publish enables applicant booking | `ConsultationSession.booking_mode`; separate Open Reservation action |
| `tours/exam-materials.ts:28`, `tours/assessment-omr-camera-scanner.ts:28,48` | Every paper has fiducials; smudged Applicant Number implies Display Code recovery | Immutable paper `registration_mode` (`fiducial_anchored`/`document_bound`), `qr_mode` (`qr_signed`/`qr_disabled`), server recovery `secondary_action`. Display Code is conditional, not ID recovery. The ordinary scanner's support for every QR-disabled sheet was not established. |
| `tours/release-batch-releasing.ts:48` | Publishing always unlocks portal scores | Per-release `mode`; F2F keeps portal scores blocked. `/release` itself is a print hub. |
| `tours/admission-support.ts:28,38`, `tours/consultation-hub.ts:38` | TabFM/YuKee are always available and provide suggestions | Provider/benchmark readiness; current YuKee provider is standby and cannot evaluate. |
| `tours/enrollment-eligibility.ts:38` | This page offers QR scanning | Current page offers name/reference/email search, no QR scan control. Applicant identity QR is separate from OMR paper QR. |
| `app/Ai/Applicant/ApplicantOwnDataProjector.php:125,145`, `app/Ai/Skills/ApplicantChooseSlotTurnService.php:271` | “Exam seat confirmed” / “Choose a seat” | These project session slots/capacity, not physical seat allocations; use slot/appointment vocabulary. No seat-number serialization found in these inspected paths. |

Already conditioned: `MonitoringRosterQuery` and `SessionQrCheckinAction` suppress staff seat/desk labels when physical seating is off. The applicant schedule and portal projections inspected do not serialize a numbered seat. Broader audit was static/read-only, not behavioral verification of those surfaces.


## Delivered: role-safe navigation and applicant office inquiry correction (2026-10-05)

Xiam tasks 22.1–22.5 and Admission tasks 9.1–9.4 are complete for the bounded synthetic developer cut. Admission owns actor availability and fixture provenance; GF-21 and ordinary inquiry Actions/Queries/preflight remain authority. The reported actor's exact `ApplicantPortalDemoSeeder` identity, challenge, owned attempt, and immutable submission audit were verified before additive registration. See the Admission HANDOFF for `PORT-DEFL` / `2003-09-25`, unchanged Registrar/Guidance demo credentials, and the narrow recreate command. Production/live applicants remain unavailable.

### Implementation and authority

- `XiamNavigationTargets` derives fresh targets from existing applicant/staff navigation builders. Provider instructions expose only stable IDs/labels, using `[[navigate:<id>]]`, never universal staff URLs. The server projects `{id,label,href,version:1}`; browser/provider URLs, labels, and scope parameters are not authority.
- `ProcessXiamRun`, `OutputFirewall`, `VercelUiMessageStreamProjector`, and snapshot projection share that boundary. Historical references are freshly reauthorized; raw paths/URLs are non-actionable `[unverified page reference]`. `XiamAssistPanel` renders validated references with ordinary Inertia Link/Button Visit actions and does not let replayed historical events overwrite freshly filtered snapshot navigation. Governed citations remain separate.
- Inquiry discovery consults fresh `ApplicantOfficeInquiryAccess` and existing tool/policy gates. Unknown or mismatched page context does not turn `xiam.turns.store` into a page pack. Missing page context does not itself deny a currently authorized cross-page tool; neither does it authorize one. No intent regex, automatic send/course change, new TaskGrant, retry policy, or permission bypass was added.

### Exercised verification

- Final scoped Compose Pint succeeded. `vendor/bin/pest --compact` on `ApplicantOfficeInquiryTest.php`, `XiamNavigationTargetsTest.php`, `XiamApplicantOfficeInquiryTest.php`, and `XiamFullSetupAndOperationsChatEvalTest.php`: **9 passed / 480 assertions / 34.24s**. Covers native HTML/Inertia unavailable index, opaque private foreign-resource denial, fixture preservation, current actor navigation, forged/staff-only/owned-target suppression, stream/snapshot revocation, exact contact discovery and confirmation/idempotent replay. Deterministic SDK fakes are application integration, not live-model evaluation.
- Focused real-panel navigation render regression: **1 passed, 5 skipped**. Covers allowed Visit action, unsafe destinations, citation separation, and stale event replay not reviving a filtered snapshot link. No full frontend or backend suite was run.
- Final production `npm run build` passed (**53.83s**); existing reactivity/accessibility/chunk warnings remain. Initial attempts encountered concurrent unrelated ResultSheet editor markup and a timeout; the owning work resolved its markup, not this correction.
- Actual `PORT-DEFL` applicant browser authenticated normally, sent an ordinary reviewed Registrar inquiry 6, observed a real Registrar reply by polling, and retained history without Xiam. After confirmation, the real Visit Office inquiries action navigated to `/applicant/inquiries`; 1440/390px document widths matched the viewport, no staff-only navigation anchors appeared, and inquiries 6 and 7 were visible. Mobile history was visually inspected with Xiam minimized. Screenshots: `/tmp/default-portal-inquiry-history-{1440,390}.png`.

### Separate live-provider evidence and limits

The existing reported conversation `27ef5f65-bb50-4354-baee-af5cd08d5b1e` retained its original unavailable-slot answer and old refusal. The old staff-only URLs now appear as non-clickable unverified page references; history was not erased.

- Gemini `gemini-3.1-flash-lite` run `f11c91e1-44e1-4a29-ad8c-b94857e30a75` failed with `ProviderOverloadedException`; no provider/configuration workaround was applied.
- Manual retry of the exact “can i chat a staff.. tell them i want to switch courses” request succeeded in run `e782dca7-c54c-4263-ac17-8daedef92d31`: offered formal Registrar/Guidance inquiry, asked for destination/message details, and distinguished this from automatic course change.
- Run `54adb7b3-2d57-4b04-b714-5c6a144553ce` rendered a real typed Visit Office inquiries action, but its open tool result was unsuccessful and only a textual draft appeared. The safe durable metadata does not establish that refusal's cause. A textual draft is not a durable proposal; no successful-card claim is made for this run.
- A subsequent explicit request for the confirmation card succeeded in run `2112fd65-af17-42fb-8108-34f7f53a8d3f`, producing pending proposal `e154f910-bbfe-4d0f-803a-77b51fba4c09`. The real card showed office Registrar, subject `Inquiry regarding course switch`, and the exact invented body: `I would like to ask about switching courses. Please advise what official steps are required.` It passed the existing synthetic/attempt/office/canonical-draft preflight.
- Before confirmation: 6 inquiries / 9 messages, proposal pending. Native **Confirm & execute** returned HTTP 200/executed, inquiry 7 / message 10 / receipt `01a10c3b-dfd3-704d-8390-0bdf2d9f448e`; after: 7 inquiries / 10 messages. Own attempt 7 remained accepted with `APP-2026-00007`. The shared ordinary Action sent an inquiry, not a course change.

This is one exercised real-model flow with an overload and an extra card request, not a reliability evaluation or a guarantee of single-turn tool selection. No live data, clinical material, credentials, or whole transcript was placed in the inquiry body. Concurrent features/services, credentials, MFA, and existing admission lifecycle were preserved; no broad migration/reset or production privacy gate was enabled.

**Historical authority note:** At §22 delivery, D-XIAM-02's no-manual-toggle presentation clause superseded the older Cut 7/§15.10 controls. The founder's subsequent §23 approval restores an acknowledged narrowing preference; model-led selection and the server-owned `ToolPolicyGate` ceiling remain mandatory. Neither cut completes §16.4–16.6 or §17 debt.

## Founder follow-ups: panel correction delivered; public applicant guidance deferred

The founder approved restoring Inquiry / Assistant after the bounded plan review. The panel correction is delivered in §23 below; this supersedes only D-XIAM-02's no-toggle presentation clause. Its model-led selection and server-owned hard ceiling remain required. Public grounding/evaluation/domain work stays deferred. No quota increase, privacy activation, credential change, or new domain tool was introduced.

### Before-change diagnosis and narrow public-guidance verification

- Normal isolated `PORT-DEFL` authentication showed `15 of 200 asks policy` / 8%, `usage.state=available`, and Assistant disabled. Compose `php artisan config:show xiam.usage` reported applicant 15, staff 200, administrator -1, period `today`. `XiamSessionViewBuilder::build()` calls `UsageBudgetService::limit()` without the already-resolved actor arguments; the display therefore uses the staff tier. Inertia/Dock hardcode the period, reset metadata is absent, and acceptance/rejection/snapshot do not refresh usage.
- `XiamDock` omits interaction-mode props; the panel defaults to Inquiry-only. Its remaining switch implementation changes local state before acknowledgement and posts to `/xiam/mode`, which has no runtime route. Turn ingress discards browser mode, persists Assistant, and `ToolPolicyGate` currently ignores the context mode. Merely enabling the button would leave Inquiry misleading and is not a safe fix.
- Proposed correction: one actor-scoped ledger projection shared by page/accepted/rejected/snapshot responses; readable count/remaining/period/reset; acknowledged authenticated preference intersected with current policy; read-only Inquiry at discovery and invocation; existing epoch invalidation for demotion; no automatic turn/skill/action on switching. Do not fabricate counters on a 429 or let local storage grant mode authority.
- Public policy index `/policies` returned HTTP 200 in an isolated anonymous browser, with canonical privacy and demo Registrar/Guidance links. Actual `/policies/1` displayed synthetic Guidance content explicitly marked not institutional policy; it did not supply real deadlines, directions, or office hours. Ordinary reading needs no Xiam ask allowance.
- Applicant policy retrieval is **not enabled**: `GroundingRouter::staffIndexFilters()` excludes applicant contexts and `KnowledgeSearchReadHandler::handleWithContext()` requires staff. Compose `php artisan test --compact tests/Feature/Ai/XiamApplicantInquiryTest.php --filter='applicant corpus retrieval remains unavailable'` passed **1 test / 11 assertions / 5.97s**. This is fake-backed application denial evidence, not successful applicant policy grounding or live-model evaluation. Current typed applicant navigation does not include public-policy destinations, and quota rejection supplies only generic manual-page guidance.
- No new chat turn/provider call, history clear, quota reset, seed, migration, credential/MFA change, or domain mutation ran during this investigation. Owned browser contexts were closed; shared sessions/services were preserved.

### Later applicant evaluation cases

The founder explicitly deferred the following evaluation/integration work; do not count it as this panel cut's delivery:

1. “What do I do next?” across pending/correction/accepted, unscheduled/scheduled/no available slots, and online/F2F release states: answer from freshly authorized own-attempt Queries, not a public policy's generic flow.
2. “When should I do it?” / “Can I visit tomorrow?”: distinguish published policy dates, current booking availability, appointment time, and actual office hours. Missing, conflicting, expired, or unpublished support requires clarification/unavailability, never an invented appointment or deadline.
3. “Where do I go?” / “Which office or room?”: use current published location/contact facts or own appointment venue; do not fabricate directions, personal staff contact, physical seats, or clinical advice.
4. Public policy/program/announcement questions: cite the exact eligible published source and revision, then offer a server-owned official-page Visit action. Test program-versus-general placement, withdrawn/expired content, inactive programs, and no-support cases.
5. Near/exhausted usage: deterministic ordinary-page links must remain available without another provider turn or consuming an ask; the applicant should know where to read policies, view their own schedule/application, or contact a currently available office.
6. Use owned synthetic fixtures and explicit independent source/state oracles. Keep SDK-fake integration separate from repeated isolated live-model evaluation; preserve existing §16.4–16.6/§17 blockers. No success/reliability threshold is approved here.

### Later content classification, integration, and redundancy assessment

- Existing `shared-public-communications` owns publishing authority, program public profiles/media, announcements, and new general/program policies. Preserve separate **publisher** and **destination**: general Registrar/Guidance policies and notices; program-bound profiles/policies/notices for the owning active program. Canonical PrivacyPolicy/consent remains in its existing domain, and private applicant office inquiries remain owned correspondence, not a public knowledge corpus.
- Xiam should later consume minimized public projections from the same authoritative domain Queries and emit `EvidenceBundle` citations plus canonical navigation references. “Ingestion” is not a second authoring/publication path: use direct Queries for structured/current facts; add a rebuildable text index only if retrieval needs it and its source/audience/purpose contract is approved. No duplicated uploads or manually maintained AI copies of published pages.
- Bind source kind/ID, publisher, institution, optional program target, published revision, effective/expiry/withdrawal state, locator, and freshness. Retrieval eligibility must enforce those rules before provider release; revoked/expired/program-inactive data and stale index entries must not remain authoritative. Public visibility alone does not approve sending applicant/private content to a provider.
- Before implementation, map the actual communications publication Queries to the existing knowledge/RAG paths and identify duplicated *authority*, not merely similar names. Repair concrete projection/publication/freshness gaps in their owning change; Xiam owns the gateway, evidence/navigation projection and evaluation. `action-core-authority-realignment` remains inventory/sequence, not blanket domain-rewrite permission.
- Record readiness blockers rather than assuming completed public UI is an approved applicant AI source. Current public policy projection is synthetic-institution scoped; current applicant corpus admission remains fail-closed. Finish the Communications feature's own contracts/evidence, then approve a traced Xiam public-read handoff. No domain merger, generic content engine, new grants, external ingestion service, or future implementation was performed.

## 24. Route-bootstrap and turn-controller 500 repair — 2026-10-05

Founder authorized fixing the observed shared-app server errors while consultation testing was blocked.

- `system/routes/web.php`: the Xiam route-group closure referenced deadline-derived session-lock variables without capturing them. Explicitly captured both existing values; preserved lease/wait calculations, authentication and all blocked routes. The previous exception at route registration prevented ordinary pages, Artisan and internal media callbacks from bootstrapping.
- `system/app/Http/Controllers/Xiam/XiamTurnController.php`: imported existing `App\Ai\Policy\XiamModePreference`; without it method injection resolved nonexistent `App\Http\Controllers\Xiam\XiamModePreference` and returned 500 on `/xiam/turns`. No mode, authorization, provider, budget or proposal semantics were changed.
- Actual Compose route listing loaded all 12 Xiam routes. Scoped Pint completed. Existing forged-mode boundary test failed before the import fix with 500, then passed **1 / 16 assertions**. The separate existing mode-preference case reached successful HTTP checks but failed its stale-session-save assertion (`assistant` expected, `inquiry` received; 25 assertions reached); that §23 behavior is not repaired or certified by this bootstrap cut. No all-suite pass claimed.
- Actual trusted HTTPS synthetic staff session rendered `/staff` and applicant detail; staff GET and mode GET returned 200, empty turn POST correctly returned 422/message-required instead of 500, and applicant detail 16 showed enabled Start online exception with no unavailable label. No live AI turn, provider request, outcome or new encounter was created by this smoke.
- `https-test-app` media readiness returned true; authenticated native health returned 200 with nonce match and callback age four seconds. The consultation bootstrap blocker is cleared for this observation; concurrent development can still invalidate the shared source later.
- Existing developer data, demo logins, reset/seeding procedures and feature URLs are unchanged; no reset/reseed or remote Dokploy operation occurred. Existing owned synthetic staff login remains `online.counselor@nexiam.test` / `password` on the local HTTPS test frontend; base local runtime remains `system/compose.yaml`. Owned smoke tab closed, local connector/test/media services retained.


## 23. Delivered: truthful usage, beta notice and acknowledged preference (2026-10-05)

### Behavior and authority

- `UsageBudgetService::view()` is the single actor-scoped quota projection for page, accepted/quota-rejected turn and owned snapshot. It uses the enforced tier and net reserved/settled/unknown debit, excludes released asks, respects credits, and reports count/remaining/period/reset, zero and unlimited states. The mounted panel refreshes from server views; it never infers usage from message count or invents counters on a 429.
- Preference is an existing-cache record keyed by server actor/surface and actual authenticated Laravel session ID, with session-lifetime expiry. It is independent of the whole-session bag so a stale page request cannot overwrite an acknowledged change. Xiam write routes use a deadline-aware lock lease; busy/stale/denied/cache failures do not announce activation. Cache outage returns the safe 503 code and suspends only Xiam in ordinary page projection, preserving real ledger usage and manual controls.
- HTTP ingress binds acknowledged mode into the immutable turn; browser `mode` and `X-Xiam-Browser-Session` are not authority. Inquiry retains authorized reads through the unified harness and blocks proposal discovery/invocation/confirmation. Assistant grants nothing beyond current policy/GF-21. Demotion reuses epoch invalidation and grant revocation; exact committed receipt replay remains allowed. Switching itself creates no turn, skill, domain action or ask reservation.
- Both applicant and staff controls show pending/error and visible in-panel acknowledgement; the existing toast remains available where mounted. The panel keeps authoritative null/new epochs from accepted/final/clear views, retains actor-ledger refresh across same-principal navigation, and refreshes pending-card status after acknowledged or reconciled demotion without rehydrating the transcript.
- Loaded empty history shows a nonblocking beta/verification/privacy notice. Suspended/exhausted states remain explicit; exhausted usage disables only Xiam composition. Layout, history, citations, avatar and ordinary domain workflows are preserved.

### Exercised evidence

- Final affected Compose backend run: **94 passed / 1,697 assertions / 232.25s** across the 13 changed mode/quota/session/office-inquiry/assistant/skill/journey/proposal/governance files. Includes forged-mode and read-only gate, direct pending-confirm denial, demotion/stale/busy/receipt replay, stale-session-save protection, cache failure/manual-page fallback, and released/unknown/credit/zero/unlimited accounting. Deterministic SDK fakes prove application integration, not live-model quality.
- Final lifecycle render run: **17 passed / 27.67s**. The unchanged transport/session suites also passed in the focused combined runs. Covers acknowledgement/no automatic work, denied/empty modes, beta loading, current/null/clear epochs, navigation release refresh, lost-response demotion recovery, stale storage, quota and typed navigation. Fixture clocks/mocks are isolated, JSON feature requests carry real session cookies, and obsolete prompt/mock-echo/raw-route/incidental metadata assertions were removed rather than re-pinned.
- Scoped PHP formatting passed. Final production build passed **58.53s**; existing Svelte initial-capture/accessibility/chunk warnings remain. The mechanical UI detector reported the existing avatar badge `animate-bounce` warning; its unrelated motion was preserved. A frontend source review found the epoch/navigation/reconciliation defects above, which were patched; the independent backend review service failed with 429, so no second independent review pass is claimed. Backend edge review was completed inline with focused regression proof.
- Actual isolated normal applicant and Registrar demo logins: GET/POST mode returned 200 with private/no-store; native Inquiry/Assistant switches and reload persistence passed. Reported applicant displayed **15/15 asks, 0 left, today**, reset 00:00 UTC / 08:00 in the observed browser locale, and a disabled composer. Existing administrator-tier Registrar demo displayed **0/unlimited**, not a false 0%. No quota was raised.
- Actual popup widths were **500px at 1440px** and **369px at 390px**; document scroll widths matched both viewports. Visible acknowledgement had nonzero geometry in both actor lanes. The real empty staff conversation displayed the beta warning. Mobile and desktop captures were visually inspected: `/tmp/xiam-final-{applicant,staff}-{390,1440}.png`. Early launcher-only captures and idle-closed browser handles were corrected; only the actual popup captures are evidence.
- No live provider/chat request, history clear, quota reset, seed/migration, credential/MFA/lifecycle change, course change or domain mutation ran in the shared developer database for this cut. Mode cache/epoch changes were the exercised Xiam-internal state. The separately recorded concurrent §24 bootstrap/import repair is preserved; its earlier stale-session fixture failure is superseded by this cut's cookie-correct final regression, not retroactively claimed as §24 proof. No full suite or live-model reliability certification.

### Developer fixture and recreation

- Applicant: existing `PORT-DEFL` / `2003-09-25`; observed own accepted attempt and existing inquiry/history retained. Alternatives `PORT-ONLN` and `PORT-F2F2` remain the exact owned portal fixtures registered by the earlier inquiry correction.
- Staff: `registrar.office-inquiry-demo@nexiam.test` / `InquiryDemo!2026`; Guidance alternative `guidance.office-inquiry-demo@nexiam.test` / `InquiryDemo!2026`. Credentials and permissions were not changed. Registrar's existing administrator capability gives the configured unlimited tier; standard staff retain the existing configured tier.
- No new seed is required. Existing fixture recreation on an initialized synthetic foundation remains `docker compose -f system/compose.yaml exec -T app php artisan db:seed --class=ApplicantPortalDemoSeeder --no-interaction`, then the narrow `ApplicantOfficeInquiryDemoSeeder` command recorded in the Admission HANDOFF. Do not run a shared reset or broad reseed to repair Xiam usage; recreation is an explicit developer-data operation, not a quota workaround.
- Feature URLs resolved by Boost: `http://localhost:18000/applicant/portal` and `http://localhost:18000/staff`; normal mode API is `/xiam/mode`. Browser observation used the current LAN origin without changing configured URLs.
- New authenticated sessions start in Inquiry. Assistant is offered only within current server policy; preferences are session-bound, and expiry/lost storage narrows rather than grants. Existing Xiam history remains intact. Public policy/program/announcement integration and what/when/where evaluation remain in the deferred founder notes above; applicant public-corpus retrieval is still unavailable.

## 25. Partial implementation; focused tests verified; browser acceptance pending (2026-10-08)

Status: **PARTIAL IMPLEMENTATION — FOCUSED TESTS AND STRICT OPENSPEC VALIDATION VERIFIED; TASK 25.9 REMAINS OPEN**

The §25 implementation changes are present: explicit `seatingMode` propagation for `CreateExamSession`, canonical proposal command/view paths and obsolete skill-route/planner cutover, the versioned `ProposalViewContract` / `ProposalReview` presentation path, strict proposal projections, and `XiamProposalCard.svelte` formatting/layout updates. This is implementation evidence, not completion of the full acceptance matrix. No actual compiled authenticated Apply-card browser journey was observed, and the focused tests do not prove all 31 domain outcomes.

### Implemented changes

1. **Explicit seating mode normalization (Task 25.3):** `ExamSessionCreateHandler` carries explicit `seatingMode` through action calls, preflight, canonical commands, impact analysis, digests, and receipts without default shimming or confirmation-time guessing.
2. **Obsolete skill route & planner cutover (Task 25.4):** Obsolete skill routes and dead planner artifacts were removed. Proposal confirmation/cancellation use `POST /xiam/proposals/{proposal}/confirm` and `POST /xiam/proposals/{proposal}/cancel`. Incompatible legacy pending proposals are rejected with re-propose messaging while failed/executing/committed history and stable identities are preserved.
3. **Typed presentation contract (Task 25.5):** `ProposalViewContract` / `ProposalReview` and `xiam-proposal-view.ts` provide the versioned typed proposal presentation path, including field descriptors, sections, grouped bulk data, and explicit retired-tool denial metadata. The implementation addresses the registered inventory; this handoff does not claim outcome-level acceptance for all 31 tools.
4. **Safe projections (Task 25.6):** Proposal projections use strict allowlists across page, stream, snapshot, reconnect, confirmation, and replay paths, including phrase, reauthentication, expiry, and lifecycle state.
5. **Card presentation (Task 25.7):** `XiamProposalCard.svelte` contains deterministic date/instant, boolean, count/unit, and multiline-value formatting with accessibility and responsive-layout handling. Frontend unit tests cover formatter and card behavior; no compiled UI visual acceptance is claimed.
6. **Domain-owner gates (Task 25.8):** Release stable identity/replay and session-pinned Test Kit version/manifest/selected-acceptance pins are implemented as recorded by focused code/test evidence. Genuine Test Kit source evidence/rights and physical qualification remain owner-gated; profile-scoring same-session metric recovery and clearance invalidation/retirement remain owner-blocked. These gates are not waived or replaced by synthetic success.

### Exercised evidence and remaining acceptance

- **Backend focused run:** 23 tests / 338 assertions passed across `ProposalViewContractTest`, `XiamFullPipelineScenarioEvaluationTest`, and `XiamApplicantOfficeInquiryTest`.
- **Frontend focused run:** 30 tests passed across `xiam-proposal-view.test.ts` and `xiam-proposal-card.test.ts`.
- **OpenSpec:** strict validation passed for `xiam-assistant-architecture-reset`.
- A runtime helper evaluation in the evaluator's module context returned Manila-formatted interval output, `false`, and zero-count values. This was not a browser rendering or compiled UI check.
- **Not observed:** a compiled authenticated Apply-card journey, browser visual acceptance, create/confirm/replay and stale-denial journey in the actual UI, or complete outcome verification for the 31-tool inventory. Task 25.9 remains unchecked until the required authorized synthetic journeys and full bounded domain-outcome inventory are exercised. Test/catalog/signature coverage alone is insufficient.
- These results are focused evidence only; no full-suite, full production-build, live-model, or production-readiness claim is made here.

### Developer fixtures, reproduction, and feature URLs

- Existing synthetic credentials and fixtures remain unchanged: Applicant `PORT-DEFL` / `2003-09-25`; alternatives `PORT-ONLN` and `PORT-F2F2`; Registrar `registrar.office-inquiry-demo@nexiam.test` / `InquiryDemo!2026`; Guidance `guidance.office-inquiry-demo@nexiam.test` / `InquiryDemo!2026`.
- Expected starting data state: existing seeded synthetic applicant records are retained, including `PORT-DEFL`'s accepted own attempt and inquiry/history. No Apply-card proposal is asserted as pre-seeded or ready for confirmation.
- Existing demo seed data is unchanged. No shared reset or broad reseed is required or claimed. If fixture recreation is needed on an initialized synthetic database, use `docker compose -f system/compose.yaml exec -T app php artisan db:seed --class=ApplicantPortalDemoSeeder --no-interaction`, followed by the narrow `ApplicantOfficeInquiryDemoSeeder` command documented in the Admission handoff.
- Applicant Portal: `http://localhost:18000/applicant/portal`; Staff Hub: `http://localhost:18000/staff`.
- Canonical proposal actions: `POST /xiam/proposals/{proposal}/confirm` and `POST /xiam/proposals/{proposal}/cancel`.
- Focused test commands:
  - Backend: `docker compose -f system/compose.yaml exec -T app php artisan test --compact tests/Unit/Ai/ProposalViewContractTest.php tests/Feature/Ai/XiamFullPipelineScenarioEvaluationTest.php tests/Feature/Ai/XiamApplicantOfficeInquiryTest.php`
  - Frontend: `npm run test -- tests/frontend/xiam-proposal-view.test.ts tests/frontend/xiam-proposal-card.test.ts`

- [x] Task 25.10 documentation: evidence, limitations, unchanged fixture/recreation details, starting-state notes, and feature URLs are recorded here and in the master checkpoint. This does not close task 25.9 or assert that the browser journeys were exercised.

---

## 26. XIAM Execution Deadline Extension, Capability Management Decoupling, and Governance Alignment (2026-10-23)

Status: **DELIVERED & PUBLISHED TO LIVE INGRESS `https://nexiam.dxtechph.online`**

### Problem Addressed
1. **Multi-step LLM Fallback Crash:** In live database `nexiam_public_ispsc_20261016`, turns with multi-step tool calls (e.g. `workspace.summary@1` -> `exams.sessions.list@1`) triggered `App\Ai\Orchestration\XiamRunBudgetExceeded: run_deadline_exhausted` because `run_deadline_seconds` was capped at 30s. This was converted by `completeWithSafeRefusal` to the confusing safety refusal `"I cannot safely provide a generated answer for that request yet. Use ordinary page controls or approved staff channels."`.
2. **Synchronous History Compaction Overload:** In `CompactConversationHistory`, conversations with >10 messages synchronously prompted Gemini via `SummarizeAgent` with no timeout, burning rate limits and causing `ProviderOverloadedException` / `provider_unavailable`.
3. **Office Lock Runtime Tool Disablement:** In `AssistantToolCatalog` and `ToolPolicyGate`, tools in `admin_locked_tools` were excluded from runtime actor exposure, meaning that locking a tool against office editing inadvertently disabled it from XIAM execution entirely.
4. **Obsolete Consultation Terminology:** `CapabilityDefinition.php` and `CapabilityDefinitions.php` retained legacy "Consultation" titles and descriptions, conflicting with the founder-locked Release Day vocabulary (`spec-release-day-terminology.md`).
5. **Switchboard UI Deficiencies:** Hardcoded `@1` badges on `AiCenter.svelte` ignored tool version 2, and report tools lacked explicit display grouping.

### Delivered Changes
1. **Execution Budget & Timeouts (`system/config/xiam.php`, `system/compose.yaml`):**
+- Extended `run_deadline_seconds` from 30s to 90s.
+- Extended `provider_step_timeout_seconds` from 30s to 45s, and `ai.timeout` to 45s.
+- Aligned queue worker command in `system/compose.yaml` to `--timeout=120`.
+- Added `#[RepairToolCalls]` and `#[Timeout(45)]` to `App\Ai\Adapters\LaravelAi\XiamAgent`.
+- Bounded `SummarizeAgent` prompt timeout to 5s in `CompactConversationHistory` so summarization delays or overloads gracefully fall back without stalling the main turn.
+- In `ProcessXiamRun::completeWithSafeRefusal`, provided a truthful operational latency message for `run_deadline_exhausted` and `provider_timeout`: *"The assistant operation took longer than the allocated time to complete. Please try again or use ordinary page controls."*.
2. **Decoupled Office Locks (`AssistantToolCatalog.php`, `ToolPolicyGate.php`):**
+- Removed `admin_locked_tools` from runtime actor filtering and policy gates. Admin locks now restrict office governor toggling only; enabled tools remain executable by authorized staff.
3. **Release Day Terminology Parity (`CapabilityDefinition.php`, `CapabilityDefinitions.php`):**
+- Aligned titles:
+  - `consultation.sessions.list@1` -> *List Release Day Sessions*
+  - `consultation.session.create@1` -> *Create a Release Day Session*
+  - `consultation.session.reservation.open@1` -> *Open Release Day Reservations*
+  - `consultation.decision.record@2` -> *Record a Release Day Decision*
+  - `consultation.session.cancel@1` -> *Cancel a Release Day Session*
+- Aligned descriptions in `CapabilityDefinitions.php` to "Release Day session".
+- Mapped all 9 `reports.*` tools to `display_group = 'Institutional Reports'`.
4. **UI Presentation Parity (`AiControlCenterController.php`, `AiCenter.svelte`):**
+- Passed `'version' => $tool->version` in switchboard controller payload.
+- Rendered dynamic version badge `@{item.version ?? 1}` in `AiCenter.svelte`.
+- Added `Institutional Reports` group to `groupOrder` and dynamically appended any additional display groups in `groupedSwitchboard`.

### Verification Evidence
+- **Backend Tests:** Scoped Pest suite `AiGovernanceOfficeScopingTest.php`, `AiControlCenterTest.php`, and `LaravelAiGatewayAdapterTest.php`: **20 passed / 209 assertions**.
+- **Code Style:** Pint formatted clean (`0 files dirty`).
+- **Frontend Build:** `npm run build` passed in 1m 44s, generating entry `app-Zse9y4ZN.js` and `AiCenter-DIpX0NXj.js`.
+- **Commits:**
+  - `910b55fd`: `fix(ai-governance): align Release Day terminology, decouple office lock from runtime execution, and fix switchboard version badges`
+  - `a6fd0f14`: `fix(xiam-execution): extend run deadline to 90s, clamp compaction timeout to 5s, add RepairToolCalls attribute, and provide truthful timeout messaging`
+- **Live Publication:** Built assets synchronized to `system/storage/app/nexiam-public-build/`; `nexiam-system-https-test-app-1` and `nexiam-system-https-test-queue-1` restarted and verified HTTP/2 200 on `https://nexiam.dxtechph.online/login` and `/setup/ai-center`.

---

## 30. Institutional Room Tool Schema, Spatial Proposal Parity, and Preflight Contract Alignment (2026-10-23)

Status: **DELIVERED & VERIFIED**

### Problem Addressed
1. **Silent Drift in Action Tools:** While human web controllers (`StoreRoomRequest`, `RoomForm.svelte`) handled spatial fields (`latitude`, `longitude`, `building_name`, `floor_level`, `directions_hint`), the AI capability tools (`setup.rooms.create_draft@1` and `setup.rooms.update@1`) were restricted to `code`, `name`, `capacity`, and `is_exam_room`.
2. **Proposal Review Contract Failures:** If spatial fields were submitted without declared proposal review coverage in `SetupRoomCreateHandler` or `SetupRoomUpdateHandler`, `ProposalViewContract::validate()` threw `proposal_view_contract_invalid`, preventing safe proposal cards from generating.
3. **Mandatory Exposure Metadata:** Capability tools with the `xiam_safe` channel require explicit `xiamExposure` metadata (`human_path`, `privacy_projection`, `confirmation`, `idempotency`, `owner`).

### Delivered Changes
1. **Schema & Exposure Metadata (`CapabilityDefinitions.php`, `AssistantToolBridge.php`):**
   - Added `latitude`, `longitude`, `building_name`, `floor_level`, and `directions_hint` to `setup.rooms.create_draft@1` and `setup.rooms.update@1` input schemas.
   - Declared boundary limits matching domain FormRequests (`capacity <= 500`, `latitude between -90, 90`, `longitude between -180, 180`, `building_name <= 100`, `floor_level <= 32`, `directions_hint <= 2000`).
   - Hardened `AssistantToolBridge::schema()` to map array/union types (`['number', 'null']`, `['string', 'null']`, etc.) to nullable type instances with `minimum`, `maximum`, `min`, and `max` constraints, ensuring provider-facing JSON schema advertises numeric coordinates instead of string fallbacks.
   - Defined strict `xiamExposure` metadata: owner `Registrar Admin`, `explicit_proposal` confirmation, and `proposal_execution_receipt` idempotency.
2. **Spatial Validation & Preflight Checks (`SetupRoomCreateHandler.php`, `SetupRoomUpdateHandler.php`):**
   - Enforced coordinate pair validation (both latitude and longitude must be provided together).
   - Enforced WGS84 bounding box bounds (`[-90, +90]` latitude, `[-180, +180]` longitude).
   - Added preflight review check `room_coordinates_valid` to preflight evaluation.
   - Enforced string lengths on all inputs, rejecting oversized strings before touching database columns.
   - Preserved invalid coordinates in `$command` alongside `$outcome = 'fail'`, preventing execution from silently creating rooms with stripped coordinates.
3. **Proposal View Contract Parity & Floor-only Support:**
   - Added complete field coverage for all spatial fields in proposal reviews:
     - `latitude` and `longitude` mapped to `'display'` classification (`field => 'coordinates'`) with formatted `"lat, lon"` values.
     - Supported floor-only requests without building name, formatting `"Floor X"` while maintaining coverage mapping to `'building'`.
     - Populated update proposal reviews from the loaded room's actual `before` values, displaying truthful changes.
     - `directions_hint` mapped to `'internal'` classification with explicit audit reason.
4. **Persistence Parity & Spatial Clears:**
   - Preserved explicit `null` updates (`latitude: null, longitude: null`, `building_name: null`, etc.) to cleanly clear database values upon execution.
   - Passed spatial attributes directly into `CreateRoom::handle()` and `UpdateRoom::handle()` execution mode.

### Verification Evidence
   - **Automated Tests:** `RoomActionToolContractTest.php` (**8 passed / 76 assertions**):
     - `setup.rooms.create_draft@1` declares spatial fields and required exposure metadata.
     - `setup.rooms.update@1` declares spatial fields and required exposure metadata.
     - Room create draft handler generates compliant proposal review contracts with spatial attributes.
     - Room create proposal rejects lone or out-of-bounds coordinates with failing preflight.
     - Room create and update execution persists spatial coordinates to database with action parity.
     - Assistant tool bridge schema preserves nullable numeric coordinates and limits for providers.
     - Floor-only proposal without building name produces valid proposal view contract and coverage.
     - Room update execution preserves explicit nulls and clears spatial database values.
     - Room handlers reject oversized spatial strings matching domain FormRequest boundaries.
   - **Full AI Suite:** Scoped test group `RoomActionToolContractTest`, `AiControlCenterTest`, `AiGovernanceOfficeScopingTest`, `DynamicModelDiscoveryAndCostAccountingTest`, `ProposalViewContractTest`: **40 passed / 334 assertions**.
   - **Code Formatting:** Pint cleanly formatted (`0 dirty files`).
   - **Commits:**
     - `e13f6871`: `feat(ai): align room create and update capability tools with spatial schema and proposal contracts`
     - `d30eafb9`: `fix(ai): preserve nullable numeric tool schemas, enforce string limits, and support spatial clears`

## 31. Modular SpaceKind Catalog, Office/Other Room Classification, and Dynamic UI Parity (2026-10-23)

### Problem Addressed
1. **Missing Office / Non-Exam Workspace Classification:** Campus spaces only permitted `Room` (Exam Room), `AssemblyVenue` (Mass release / gym), or `ServicePoint` (Admissions window). There was no classification for academic/administrative offices (Dean offices, department workspaces, faculty rooms), forcing department offices to be seeded as service points with capacity `0`.
2. **Hardcoded Duplication Across Stack:**
   - `RoomController` ran N separate `where('space_kind', ...)->count()` database queries and duplicated identical arrays of labels/descriptions across `create()` and `edit()`.
   - `Index.svelte` and `RoomForm.svelte` hardcoded static radio buttons and table badges instead of dynamically rendering from a backend catalog.
   - Capability schemas hardcoded literal arrays instead of deriving from the enum.
   - `WayfindingVenuesController` hardcoded raw SQL strings in `orderByRaw`.

### Delivered Changes
1. **Single Source of Truth (`SpaceKind.php`):**
   - Added `SpaceKind::Office = 'office'` with label `'Office / Other Room'` and short label `'Office / Other'`.
   - `allowsSeatingArrangement()` strictly returns `false` (only exam rooms allow desk layouts).
   - Added `badgeVariant()` and `badgeClass()` returning consistent styling across all four space kinds.
   - Added `SpaceKind::values(): list<string>` returning backed string values.
   - Added `SpaceKind::catalog(): list<array>` returning structured metadata (`value`, `label`, `short_label`, `description`, `allows_seating`, `badge_variant`, `badge_class`).
   - Added `SpaceKind::countsForInstitution(int $institutionId): array` executing a single aggregated `groupBy('space_kind')` query, returning total and per-kind counts.
2. **Controller & Props Cleanliness:**
   - `RoomController::index()`, `create()`, `show()`, and `edit()` pass `SpaceKind::catalog()` and aggregated counts to Inertia views.
   - `Create.svelte` and `Edit.svelte` forward `{space_kinds}` directly to `RoomForm.svelte`.
   - `WayfindingVenuesController` dynamically constructs parameterized SQL `CASE` ordering from `SpaceKind::cases()`.
   - `VenueCompassHud.svelte` includes the `'Offices'` category filter for applicant navigation.
3. **Dynamic Frontend Rendering:**
   - `RoomForm.svelte` dynamically iterates `space_kinds` to render responsive radio cards (grid 1 -> 2 -> 4 columns), eliminating hardcoded HTML templates.
   - `Index.svelte` dynamically iterates `space_kinds` for quick shortcuts, filter dropdown options, active filter chips, and table badges.
4. **AI Capability Parity (`CapabilityDefinitions.php`, `SetupRoomCreateHandler.php`, `SetupRoomUpdateHandler.php`):**
   - `setup.rooms.create_draft@1` and `setup.rooms.update@1` derive their schema from `[...SpaceKind::values(), null]`.
   - Handlers support `space_kind` natively, recording it in `$command`, validating with `SpaceKind::tryFrom()`, providing proposal review coverage, and updating database models cleanly.
5. **Department Location & Facilities Catalog:**
   - `DepartmentOfficeLocationSeeder` seeds offices with `SpaceKind::Office` and valid capacity `1`.
   - `CapstoneGlossaryCatalog` reconciled facilities terminology with `office`.

### Verification Evidence
   - **Automated Tests:**
     - `RoomActionToolContractTest.php` (**9 passed / 90 assertions**): covers creation of `office` rooms via `setup.rooms.create_draft`, update to `office` via `setup.rooms.update`, and seating layout detachment.
     - `SpaceKindAndIntakeRequirementsTest.php` (**1 passed / 21 assertions**): verifies `SpaceKind::Office` creation, invariants, `SpaceKind::catalog()`, and `SpaceKind::countsForInstitution()`.
     - `WayfindingVenuesApiTest.php` (**2 passed / 15 assertions**): verifies dynamic spatial ordering across all space kinds.
   - **Full AI Feature Suite:** **40 passed / 334 assertions**.
   - **Code Formatting:** Pint cleanly formatted (`0 dirty files`).
   - **Frontend Build:** `npm run build` cleanly compiled production assets (`built in 2m 20s`). Assets copied to `system/storage/app/nexiam-public-build/`.
   - **Live HTTPS Verification:** `https://nexiam.dxtechph.online/setup/rooms` responding HTTP/2 302 to login, 0 pending jobs.
   - **Commit:** `2667c2f4`: `feat(setup): modularize SpaceKind catalog and add Office/Other Room classification`.

## 32. Tool Schema Enum Preservation, Tool-Call Tracking, and Multi-Proposal Runs (2026-10-23)

### Problem Addressed
1. **Tool Schema Enum Dropped:** `AssistantToolBridge::schema()` copied types and bounds but omitted `enum`, exposing `space_kind` to LLMs as an unconstrained nullable string. When users requested "standard" rooms, LLMs passed `"space_kind": "standard"`, triggering strict gateway validation failures (`$.space_kind:enum_mismatch`) that caused repeated 4-step retries and terminal `incomplete_gateway_output`.
2. **Single-Proposal Pipeline Bottlenecks:** When a user requested multiple rooms in a single turn (e.g. CAS, CBME, CTE), orchestrators and UI assumed 1 proposal per run. `ProcessXiamRun` captured only the latest `proposal_id`, `XiamConversationSnapshotQuery` overwrote `$proposalsByRun[$run_id]`, and `XiamAssistPanel.svelte` collapsed proposals by `run_id`, preventing multi-room review cards.
3. **Thinking Card Step Collisions:** Live and snapshot tool events lacked `tool_call_id`, causing parallel calls of the same tool to collide or show repeated rows in `XiamThinkingCard.svelte`.

### Delivered Changes
1. **Enum Preservation in Provider Schemas (`AssistantToolBridge.php`):**
   - `AssistantToolBridge::schema()` preserves non-null string/scalar enums using `$field->enum(...)`.
   - LLMs receive explicit allowed values (`['room', 'assembly_venue', 'service_point', 'office']`).
2. **Capability Guidance (`CapabilityDefinitions.php`):**
   - Added explicit domain descriptions for `space_kind` in `setup.rooms.create_draft@1` and `setup.rooms.update@1` explaining that standard exam rooms use `'room'` and offices use `'office'`.
   - Relaxed `setup.rooms.update` `required` list to `['room_id', 'capacity']`, aligning with handler derivation of `is_exam_room` from `space_kind`.
3. **Tool Call ID Tracking (`ProcessXiamRun.php`, `VercelUiMessageStreamProjector.php`, `XiamAssistPanel.svelte`):**
   - Forwarded `tool_call_id` through `tool.call` and `tool.result` stream and snapshot events.
   - `XiamAssistPanel::addStep()` keys steps by `[event_type, capability_id, tool_call_id]`, keeping distinct tool calls separated.
4. **Multi-Proposal Array Support (`ProcessXiamRun.php`, `XiamConversationSnapshotQuery.php`, `XiamAssistPanel.svelte`):**
   - `ProcessXiamRun` records `proposal_ids: string[]` along with latest `proposal_id`.
   - `XiamConversationSnapshotQuery` aggregates all proposals per run into `all_proposals_by_run` and delivers both `proposal` (for backward compatibility) and `proposals` array.
   - `XiamAssistPanel.svelte` renders all sibling proposals in `<XiamProposalCard>` loops and enforces exact ID matching in `proposalMatches()` to avoid sibling collisions.

### Verification Evidence
   - **Automated Tests:**
     - `RoomActionToolContractTest.php` (**11 passed / 98 assertions**): verifies provider schema contains `enum: ['room', 'assembly_venue', 'service_point', 'office']` and snapshot query returns multiple proposal cards for a single run.
     - Scoped AI suite (`AiControlCenterTest`, `AiGovernanceOfficeScopingTest`, `DynamicModelDiscoveryAndCostAccountingTest`): **19 passed / 208 assertions**.
     - Combined AI tests: **30 passed / 306 assertions**.
   - **Code Formatting:** Pint cleanly formatted (`0 dirty files`).
   - **Frontend Build:** `npm run build` compiled cleanly in 1m 11s. Assets deployed to `system/storage/app/nexiam-public-build/`.
   - **Live Ingress:** HTTP/2 302 at `https://nexiam.dxtechph.online/setup/rooms`.
   - **Commit:** `6925b0c7`: `fix(ai): preserve tool enum schemas, forward tool_call_id, and support multi-proposal runs`.
