## Context

Founder approval follows the command/provenance audit and ASCII review. `interactive-demo-stage-controller` and `research-session-guide` are completed reference surfaces. This change owns preparation only, with all code in `system/`. Keep Compose and the mixed worktree; no dependency, runtime topology, permissions or role middleware changes. Legacy `DemoSetupCommand.php:16-67` / `config/demo.php` are evidence: REWRITE targeted reproducible natural-name cases and actor handoffs; REJECT fresh migration/default readiness/throttle weakening. Existing greenfield one-panel guides and canonical Appendix N/J remain UI/content authority.

## Goals / Non-Goals

**Goals:** Scoped fresh practice sets; explicit provenance independent of names; preserved institutional settings and real/unknown records; confirmed idempotent preparation/time/reminder actions; assigned actors/cases and honest prerequisite/paper status; a calmer general guide and protected researcher controls.

**Non-Goals:** Study/session/answer/observation persistence, automatic task completion or physical evidence, production practice activation, arbitrary commands, provider/model execution as preparation, real-data import shortcuts, new permissions, global purge/reset, staff impersonation, broad domain redesign.

## Decisions

### 1. Practice identity and retained history

`PracticeFixtureSet` uses a UUID, institution/current academic-cycle, fixed scenario, purpose `demo|research`, status `active|retired`, monotonic revision, creator, actor bindings, material snapshot and encrypted applicant access credentials. `PracticePreparationOperation` binds actor, exact action/parameters, selected set/revision and prerequisite digest, expiry, unique UUID confirmation identity and committed result/audit. No research participant identifiers or observations enter these tables.

Nullable `practice_fixture_set_id` on `ApplicantIdentity`, `AdmissionAttempt` and `ExamSession` is explicit ownership; legacy null rows remain unknown/protected. Descendants retain identity through ordinary case/session FKs, including office-entered attendance, scores, documents, decisions and messages. Natural names and stable opaque identifiers do not imply ownership. Practice intake identity normalization incorporates the set UUID so a matching name/birthdate cannot reuse or overwrite an operational identity. Normal intake normalization stays unchanged.

The write guard follows explicit typed ancestry through grading batches, unresolved OMR sheets/pages/pending evidence, inquiry replies and case-thread messages before any applicant match exists. It rejects cross-set/operational joins and retired descendants. No broad Assessment exemption is used. Practice result preparation does not invoke automatic consultation allocation into shared institutional sessions; an ordinary explicit authorized consultation handoff is required. Retained/other-set exam sessions do not consume a fresh successor's practice capacity.

Replacement atomically retires an owned set and creates a successor; cleanup is labelled **Retire practice set**, retaining historic rows/audits/private artifacts. No hard-delete graph, inferred adoption, or rewriting failed participant attempts. Retired sets are unavailable for new preparation/timing/reminders; they do not enter official reports or operational quota commitment counts. The selected active practice set's counts are separate from operational counts; quota configuration itself is shared read-only and never reset to 10/50.

### 2. Minimal purpose context, unchanged authorization

A scoped `PracticeWorkspace` exposes `currentId(): ?string`, `run(PracticeFixtureSet, Closure): mixed` and a request-scoped setter. It records purpose only, never capabilities or actor impersonation. Ordinary staff handoff URLs include an explicit set selector accepted only for current institution/cycle and an assigned actor; applicants derive the set from their own identity. Resource access still uses normal capability/office/program/own/duty guards. Server-generated links never grant authority.

Staff can leave the context through `/demo?practice_set=leave`. Applicants remain bound to their own fictional identity and use normal sign-out; the banner does not offer a false operational escape. Logout and neutral research reader/instrument routes remain available after retirement or cycle closure. Request-scoped context is cleared in `finally`, including denied requests.

Prefer explicit root/descendant query filters over pervasive model globals that can accidentally break authentication and queue workers. Operational reports and capacity helpers exclude practice roots by default; count functions acting on a practice attempt use only its set. Visible case/session lists use the validated workspace context. Bound handoff and protected eligibility lookups must recheck institution/cycle/actor scope rather than assume a role title. Unknown rows remain operationally visible under existing policy, never classified as verified genuine and never eligible for practice cleanup.

### 3. Preparation uses real boundaries and honest prerequisites

The catalog contains eight demo workflow keys (`application-review`, `exam-scheduling-attendance`, `scoring-results`, `consultation-referral`, `case-coordination`, `enrollment-verification`, `staff-accounts-delegation`, `account-technical-support`) plus four researcher scenario keys (`student`, `registrar`, `guidance`, `academic-leader`). Setup is a read-only prerequisite check, not automatic catalog configuration.

Retain existing stage builders where safe, inject the owned set/current context, generate fresh natural-name profiles and per-set session identifiers, and refuse old unknown pinned records. Remove institution/cycle/room/quota/catalog overwrites and direct manufactured print/delivery receipts. CLI `demo:stage`, `demo:seed-pipeline`, `demo:touch`, `demo:warp` invoke the same owned-set operations; retire prefix-only HTTP callers without bypass shims. CLI menu/help remains nonmutating, no stale `/result-sheets` or `/exams/grading` workspace instructions.

Prerequisite checks select actual institution/cycle-bound actors, programs, room/seating, active finalized non-demo answer-sheet/booklet, grade/conversion configuration, approved benchmark provenance and current document/template as relevant. No fake template, score-validity/physical/model-performance claim or blanket Ready label. Prepare permissible initial records; missing institutional materials block dependent actions before case writes. Physical print/handover and real model output cannot be synthesized: material/case preparation and those gates are reported separately. Later milestones use ordinary UI/domain actions; direct workspace/print references point to actual assigned IDs.

Student inquiry preparation registers only fresh owned applicant actors and checks the existing staff registry/capabilities, preserving no-real-recipient routing. Native `AuthenticateApplicantWithAccessKey::handle` may provision a new owned applicant account without `Auth::login` or switching the request principal. The existing inquiry demo-seeder authority (`ApplicantOfficeInquiryDemoSeeder.php:176–180`) may provision its existing OWN inquiry capability only during that fresh account creation, after verifying set-owned identity/attempt/account and marker. It must never grant staff handling rights, broaden roles, adopt an existing user, restore revoked grants or repair existing account permissions. C5/D4 checks one assigned case and authorized Guidance plus PH **or** Dean, uses the native thread boundary, and blocks until current case/party/result requirements genuinely hold. Registrar gets authorized handoff facts, not private thread access. Staff account/delegation/support cases reuse existing explicitly scoped actors; preparation does not grant missing staff authority or reveal guessed passwords. Applicant keys are generated and encrypted per set; staff sign-in uses normal authentication.

### 4. Fixed HTTP and frontend contract

All preparation endpoints use web, local/testing, auth, CSRF on POST, and fresh `demo.stage.control` plus institution/cycle/set checks. No client-supplied class/command/path/database/table name.

- `GET /demo/preparation` (`demo.preparation.index`): JSON for `Accept: application/json`, otherwise Inertia `Foundation/PracticePreparation`. Fixed `purpose`, `scenario`, optional set UUID and eligible `booklet_version_id`.
- `POST /demo/preparation/preview` (`demo.preparation.preview`): validates fixed action/inputs and creates an expiring actor-bound operation; returns the exact impact/prerequisites. No case/session write at preview.
- `POST /demo/preparation/operations/{operation}/confirm` (`demo.preparation.confirm`): exact operation identity only; locks/re-authorizes/rechecks before running, stable replay returns the committed outcome.

Index payload: `{purpose,scenario,scenarios:[{key,label}],context:{institution,cycle},sets:[{id,label,scenario,purpose,status,revision}],selected_set,materials:{booklets:[{id,label}],selected_booklet_version_id:int|null},prerequisites:[{key,label,status:'available'|'missing'|'unverified',reason}],actions:[{key,label,enabled,reason}],preserved:[string],endpoints:{index,preview,confirm_template}}`. A sole eligible institutional booklet binding is selected automatically; multiple eligible bindings require an explicit choice, without deactivating or modifying any asset. An existing set keeps its frozen binding; only a new successor may select a different one.

Selected set projection: `{id,label,scenario,purpose,status,revision,designated_case_id?,assignments?:[{task_ids,case_id,account_name,actor,stage,available,reason,url,session_id?,document_id?}],cases:[{id,name,state,url,actor,stage,task_ids?,available,reason,handoffs:[{key,label,actor,url,available,reason,...actual_ids}]}],actors:[{role,name,email,login_url,access_key?,birthdate?,case_id?,stage?,task_ids?,designated?,checks:[{label,allowed,reason}]}],sessions:[{id,label,status,starts_at,ends_at}],documents:[{label,url,print_url,physical_status}],paired_exchange:{status,reason,url?},deliveries:[{id,window,channel,status,reason}]}`. All this is operator-only, no source tokens or real/unrelated case bodies. URLs are relative named-route outputs for the current origin. Read-only native scope/duty/readiness checks do not open audited protected records or start devices/providers.

Preview input: `{purpose,scenario,action:'prepare'|'replace'|'retire'|'time'|'reminder'|'pair',set_id?,session_id?,window?,preset?,booklet_version_id?}`. A material override is accepted only for prepare/replace. Result: `{operation:{id,action,expires_at,confirm_url},impact:{creates:[string],replaces:[string],preserves:[string]},prerequisites,can_confirm,reason}`. Confirmation success: `{message,set_id,result,preparation}`; domain conflicts return 409, blocked prerequisites 422, denial 403/404. Commit mandatory actor-attributed audit with state/result; fail rollback does not silently mark Ready.

The reusable `PracticePreparationPanel.svelte` loads this contract only for an authenticated operator, shows one scenario and selected set, prerequisite/preserve summaries, expandable assigned accounts/handoffs/paper/timing/delivery sections, and accessible exact-action confirmation. Retry never creates new identity silently. Discard stale responses on scenario/set change; no research codes/notes/localStorage. `PracticePreparation.svelte` hosts the same panel for direct access.

Research preparation pins task-specific cases in the set's material snapshot rather than deriving every task from a role's first case. Student A1/A2/A3/A5/A6 share a result-capable primary account; A4 uses a separate native needs-correction case where the Registrar has correction authority. Registrar keeps distinct read, correction and progressed cases. Guidance C5 and academic-leader D4 share the pinned pair root. Missing task prerequisites remain unavailable with their reason. C3 approved model provenance and A6/C7 physical handover remain unverified unless independently evidenced; current print readiness accepts only an attributable native `confirmed` receipt, never a `corrected` receipt.

`DemoGuide.svelte` retains one actor-labelled activity and actual mutually exclusive Before/Steps/After navigation, diagrams/research material viewer, and subtle contextual preparation. Workflow changes reset to Before; selecting an activity opens Steps. Remove the unsafe old stage/copy-command/warp deck. `ResearchFacilitatorGuide.svelte` adds a protected preparation entry/panel; its canonical reference remains printable without controls. `ResearchSessionGuide.svelte` and participant/instrument payloads remain unchanged and omit preparation even for operators. Impact review starts at its heading, with focus inside the dialog and keyboard cancel/close, rather than scrolling immediately to confirmation.

### 5. Timing and reminders are separate

Preview/confirm time changes only the selected owned active set's session, with current revision/state and actual target window; never manipulate the system clock or dispatch automatically. Supported reminder windows are `72h|24h|2h|1h`; normal session notification-policy snapshots, time windows and eligible assignment rules decide permitted delivery. A scoped reminder operation must reuse ordinary policy/intent/dispatcher logic for one session and only its registered practice identities, not invoke the global scanner as an HTTP shell command. Deduplication remains session/attempt/window-bound.

Allow in-app and safe configured local test-mail delivery only; reject real recipients/foreign assignments/unsafe mail transports before dispatch. Persist/serialize practice identity through notification work without weakening business validity. Surface queued/delivered/failed/suppressed based on actual delivery records, not the dispatch call. No live reminder/provider run during verification.

## Traceability and acceptance seams

| Story | Evidence/disposition | FR/BR and boundary | Page/state and proof |
|---|---|---|---|
| Preserve institutional inputs and known office data | Legacy fresh reset REJECT; current SeedSetup/Program quota overwrite REWRITE | FR-065/071/072, NFR-008/010/016, BR-030/073/085/086 | Missing/unverified prerequisites; preservation/replay Pest |
| Prepare owned fresh cases with hidden origin | Legacy natural actor/case labels PRESERVE; pinned-email ownership REWRITE | FR-002/004/030/033/035/071, BR-007/072 | Exact preview/confirm/conflict; duplicate genuine name and descendant-source Pest |
| Hand off only authorized cases/threads | Current guide/case services PRESERVE; guessed scope REJECT | FR-029/033/036/037/054, BR-018/087/090/091 | Denied, missing actor, blocked pair and actual URL checks |
| Paper references without forged evidence | Legacy generated sheets PRESERVE; stage print/delivery simulation REJECT | FR-018/019/024/025, BR-033/035 | Document link, unverified physical gate; no print receipt on prepare |
| Practice-only timing and delivery | Current warper/reminder dispatcher REWRITE scoped adapter | FR-032/035/068/069/072, NFR-009/010/055 | Distinct confirmation, disabled policy, stable delivery replay Pest |
| Friendly separate purposes | Approved research readability PRESERVE, current demo copy-command wall REWRITE | FR-062/074, NFR-024/025/052/054, BR-034/035 | Native keyboard/mobile UI smoke and participant isolation |

Primary accepted seams: HTTP/Inertia/JSON operations and ordinary domain query outcomes, real persisted authority/ownership invariants, source-bound participant reader and actual browser rendering. Parent owns red-before-green first HTTP slice and final tests/build/format/browser; implementation delegates skip checks until integration. No exact-prose/source-wiring tests. New tests cover only consumer-visible boundaries, stale/replay, preservation, scope and unsafe delivery.

## Risks / Trade-offs

- Existing unclassified cohorts cannot be safely auto-adopted; preserved as unknown. Fresh registered sets provide the cutover, with explicit handoff.
- Retiring retains history rather than physically reclaiming rows/files; UI says so. Hard purge/retention is outside this cut.
- Institutional materials, physical paper, model provenance and assigned actors can be missing. Honest blockers are required; no substitution or fake fallback.
- Practice counts need consistent purpose filters, including raw report joins; identify and migrate affected callers before shipping.
- Shared unrelated source edits can block runtime. Do not repair Xiam or suppress exceptions; finish reachable code and use isolated verification only when legitimate, recording the exact runtime gate.
