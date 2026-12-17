# Program Communications Simplification Plan

**Status:** DRAFT — source-backed proposal for founder / owning-team validation; not implementation authority.  
**Prepared:** 2026-10-08  
**Scope:** Simplify staff access to program governance discussions across Program Hub, quota surfaces, and TabFM without changing TabFM’s inference/editor roadmap or blending staff governance with applicant conversations.

> **Authority and supersession.** This document is a planning proposal only. `docs/planning/CONTEXT-WORKSPACES-HANDOFF.md` presents itself as a “Definitive Architecture & Handoff Specification,” but it contains incorrect routes, capabilities, transaction/schema claims, and unverified prototype/runtime assertions. It is explicitly **not implementation authority** and must not be used to authorize code, schema, quota-lock, seed/reset, credential, model, or UI changes. Use founder decisions and verified current evidence, the greenfield contracts, then the owning OpenSpec. For governance discussions that is [`dean-program-head-tabfm-governance`](../../openspec/changes/dean-program-head-tabfm-governance/); TabFM inference remains governed only by [`tabfm-foundation-model-solidification`](../../openspec/changes/tabfm-foundation-model-solidification/). The latest owner-approved contract and current evidence supersede this draft.

## 1. Executive recommendation

Make **one Program Hub Discussions tab** the proposed canonical program-communications home, on the existing numeric Program Hub route. It should present authorized benchmark, quota, and advising topics as topic tabs, a searchable/paginated thread list, one selected transcript, and an inline composer. The same governance thread remains accessible from contextual links in quota and TabFM surfaces; those links open the same program/cycle/topic/thread rather than creating alternate discussion stores or competing editors.

Use one selected thread at a time. Display the current principal’s messages as self messages and other principals’ as other messages, based on server-projected identity—not role labels. Keep the existing topic-specific capability checks and same-scope data model. Do not create a global inbox, notification system, participant directory, presence/typing features, or new generic messaging store.

This is a **proposed location and navigation contract**, not an approved move or implementation instruction. In particular, the shared discussion panel is mounted by both Hub and Studio. Its presentation cannot be changed as a Hub-only patch while TabFM’s surface is frozen. Get the governance/shared-component owner and TabFM owner’s explicit release and integration decisions before shared UI work.

## 2. Evidence: one shared data source, duplicate entry/presentation

Current source mounts the same `GovernanceDiscussionPanel.svelte` in:

- `system/resources/js/Pages/Setup/Programs/Hub.svelte`, for the quota topic beside quota controls/history; and
- `system/resources/js/Pages/Setup/AdmissionSupport/TabFmStudio.svelte`, in the Studio Discussion tab with authorized topic selection.

Both projections use `ProgramGovernanceDiscussionQuery` for institution/program/academic-cycle/topic. They are two host locations for the **same persisted** `ProgramGovernanceThread` and messages when all those scope values match, not separate copies or stores. The Hub link without a `cycle_id` does not itself establish Studio’s selected cycle; Hub resolves an authorized active-cycle selection. Thread/topic/list selection is not currently encoded as a Hub deep link, and the governance JSON projection does not hydrate a selected thread from `thread_id`.

The existing panel is not the proposed chat UI. It changes between list and detail in its host; list has subject/state/message count/unread/search/page navigation, and detail has Back, subject, older history, transcript and reply. Messages are uniformly left-aligned rows, not self/other bubbles. It has manual Refresh but no polling, typing/presence, recipient read-by receipts, automatic mark-read-on-open, or automatic new-message following/jump contract. Do not promise delivery checkmarks or notification delivery. Explicit manual unread behavior is not proof a recipient saw a message: read state is actor-owned and marked through a displayed numeric message boundary (or explicit empty-thread acknowledgement).

Discussion creation currently creates only a subject/root. The first message is a separate send, so canceling before that reply can leave an empty thread. The current reply body/pending operation state is not keyed by thread: text typed in thread A can remain when opening B. It resets on program/cycle/topic scope changes/remount, but there is no principal/thread-isolated draft or safe unresolved-send contract. The proposed composer must not be implemented by chaining today’s two operations and calling that atomic.

These findings are source review, **not authenticated UI acceptance**. Reviewers report that both requested web URLs redirected to `/login`; no live authenticated Hub/Studio browser experience was verified for this plan. Current source review also notes Hub currently parses `?tab=` and includes Registrar-grant props/UI; older planning descriptions saying otherwise are stale. The historical `/setup/quotas` overview is now read-only with navigation, but its links to historical cycles can reach the Hub’s active-only cycle selection and regress to 404. Hub grant controls currently omit an `idempotency_key` that the actual grant controller requires. These are source findings to carry into owner planning, not fixes made here.

## 3. Proposed placement and host responsibilities

### Canonical Program Hub

Add a proposed `Discussions` tab to the existing numeric Hub route. It is a communication home only for currently authorized topics; it is not a permissionless “all programs” inbox. The topic tabs/list/detail are projections filtered by fresh topic scope and separate action booleans. Keep the existing quota business controls, grant controls and quota history in their business surface; discussions are linked contextually, not turned into quota-editing controls.

### Quotas

Keep `/setup/quotas` as its current read-only comparison/navigation surface and keep quota facts, grant visibility, and current-history presentation in the existing Hub/quota surfaces. Provide a contextual **Open quota discussions** link into the same Hub discussion context. A quota discussion cannot mutate quota capacity, commitments, pools, selections, reservations, follow-ups or admission decisions. The separate quota mutation/concurrency work remains independently blocked by governance OpenSpec tasks 4.0–4.3; this plan neither unblocks nor designs around that lock protocol.

### TabFM Studio — explicitly held for owner integration

Keep benchmark editing, review, calibration, current editor/owner states and Studio business behavior in Studio. Do not change Studio layout, calibrator, editor, inference UI, or the shared discussion presentation under this planning task. After its owner approves an integration contract, Studio may replace its generic all-topic Discussion tab with **one contextual “Discuss benchmarks”** entry and a benchmark-only cue. That entry routes to the canonical home with `topic=benchmark`; quota/advising links route to the same home with their own topic. Remove the duplicate Studio transcript only after equivalent authorized access, deep-link/return behavior, and owner acceptance are proven. Do not add another benchmark editor or relocate calibration.
This proposed move/replace is a **revision proposal against an existing layout contract**, not a layout decision inferred from the archive or an absence of Studio guidance. The current governance design §18.2 retains the shallow Benchmarks / Notes / Discussion / Preview / Compare / More workspace, one task visible at a time, context-once navigation, and dirty/pending guards (see `openspec/changes/dean-program-head-tabfm-governance/design.md` §18.2, lines 437–454). The design explicitly marks older permanent-side-panel illustrations as superseded (lines 135–137); the current shallow-workspace clause, not those illustrations, is the relevant contract. The foundation roadmap also requires legacy disposition before changing existing page structure (`tabfm-foundation-model-solidification/tasks.md` task 2.4). No relocation or exact replacement arrangement is approved by the inspected USER-message archive.

### Advising documents and other communication domains

Keep advising notes as distinct versioned/published documents with their own authorization, revisions, publication, retraction, and pinned usage history. A discussion about advising is not the advising document. Keep the existing shallow authorized advising-note view pending an explicit owner decision to move or remove it. Public announcements/policies remain publication content, not discussions. Applicant case threads and office inquiries remain attempt-/applicant-bound, separate data and permissions; do not bring them into this program staff discussion home.

## 4. Proposed route / URL contract

Use the existing numeric Program Hub path, not the legacy/nonexistent illustrative code route:

```text
/setup/programs/{program_id}/hub
  ?tab=discussions
  &cycle_id={academic_cycle_id}
  &topic={benchmark|quota|advising}
  [&thread_id={program_governance_thread_id}]
  [&discussion_search={encoded_subject_search}]
  [&discussion_page={positive_page}]
  [&return_context={program_quota|tabfm}]
```

Example only (IDs are illustrative; no current thread/account is asserted):

```text
/setup/programs/16/hub?tab=discussions&cycle_id=1&topic=quota&thread_id=42&return_context=program_quota
```

Contract requirements for an owner-approved implementation:

- `program_id` in the existing numeric route is authoritative. Institution and department resolve server-side; do not trust redundant client scope/actor fields.
- `cycle_id` is the AcademicCycle ID. A quota-origin link must include it; the source quota URL may omit a cycle, so the source must carry the actual authorized selection rather than infer one at the destination.
- Topic is one of the existing authorized governance topics. A missing thread means show that topic’s list. A selected thread must match exact institution + program + cycle + requested topic and fresh read scope.
- Explicit unknown, foreign, revoked, wrong-topic, or wrong-cycle thread requests must return a safe denied/not-found result. Never silently fall back to another cycle/topic/thread or leak its subject, counts, sender, or body.
- `discussion_search` searches subjects under the existing server contract (currently request limit 120 characters); `discussion_page` preserves the list context. Existing older-message paging remains a history API cursor (`before_message_id`), not navigation identity. Keep list state when returning from detail.
- `return_context` is a bounded enum, not a client-provided URL. `program_quota` resolves server-side to the same numeric Hub’s quota tab and same program/cycle; `tabfm` resolves to the existing Studio entry with same program/cycle. Any optional shallow Studio return view needs TabFM-owner approval. Existing dirty/pending Studio work must be saved, discarded with explicit choice, canceled, or awaited before leaving; do not promise restoration of discarded in-memory edits.
- Browser Back and in-workspace Back must agree with selected thread/list/search/page/origin state. No current governance endpoint provides this proposed deep-link resolution today; the owner must add it through the existing authorized query/HTTP boundary, not assume query parameters alone are enforced.

## 5. Proposed presentation sketches (not current UI)

Desktop: an authorized topic selector, list, one selected transcript and composer. Role is not the identity discriminator; the authenticated principal is.

```text
+---------------------------------------------------------------------+
| Program > Discussions     Academic Year / Semester     Staff only   |
| Topic [Quota v]  Search subjects [................] [New discussion]|
+--------------------------+------------------------------------------+
| Subject / state / unread | Subject · Open                 [Refresh]|
| > Selected discussion    | Staff only · program · year · topic     |
|   Other discussion       | [Load older messages]                    |
| Previous / Page / Next   | Other staff · time  [message bubble]     |
|                          |                      [my bubble] You · time|
|                          | [Mark displayed messages read]           |
|                          | Reply [................................] |
|                          |                                      [Send]|
+--------------------------+------------------------------------------+
```

Mobile: list and detail are separate full-width states with explicit Back; do not squeeze a desktop two-column transcript into a narrow screen.

```text
+----------------------------------+
| Program · AY / Sem · Staff only  |
| Topic [Quota v]          [Return]|
| Search subjects / thread list    |
+----------------------------------+
             select thread
+----------------------------------+
| [Back to threads] Subject        |
| Open  [Refresh] [Load older]     |
| Other staff · time [bubble]      |
|                   [my bubble] You|
| [Mark displayed messages read]   |
| Reply [........................] |
|                         [Send]   |
+----------------------------------+
```

New discussion is an inline selected-topic state with Subject, First message, Cancel and Send. Cancel creates nothing. Its first message is created atomically with the discussion under the approved domain command. State changes remain separate authorized thread actions rather than being represented as message-bubble behavior. Preserve keyboard access, visible scope, errors, focus, history scroll when prepending older messages, and explicit “jump to newest” behavior if approved; do not force a user reading history to the bottom.

## 6. Current source contract to preserve

### Persistence, APIs, and boundaries

Current domain data is already separated by institution → program → AcademicCycle → topic → thread → messages. The existing governance migration defines thread/message/read tables; it does not define the guessed columns or broad schema asserted in `CONTEXT-WORKSPACES-HANDOFF.md`. The message model has sender user, body and timestamp. There is no established per-message operation-key column, participant-membership table, or signed observation token. Existing HTTP send/action limits and API behavior—not that archived handoff’s hand-written DDL—are the source of truth.

Current authenticated routes under `system/routes/web.php` (exact method names and wire contracts must be rechecked by the implementation owner before any change):

| Method and current path | Current behavior |
|---|---|
| `GET /setup/admission-support/programs/{program}/cycles/{cycle}/governance` | `ProgramGovernanceController::show`, `ProgramGovernanceReadRequest`; JSON topic-filtered governance projection, not an Inertia discussion index. It does not currently hydrate `thread_id`. |
| `POST .../discussions` | `ProgramGovernanceController::openDiscussion`, `GovernanceCommandRequest`; subject-only root creation with topic, key and optional same-scope benchmark-revision/quota-change references. |
| `GET .../discussions/history` | History for a thread with numeric `before_message_id` paging; controller constrains route program/cycle and query reauthorizes the actual thread topic. |
| `POST .../discussions/messages` | Send body to `thread_id` with idempotency key; only open threads accept a send. |
| `POST .../discussions/read` | Explicit read marker through optional `through_message_id`; null is only valid for empty-thread acknowledgment. |
| `POST .../discussions/state` | Separate authorized `open`, `read_only`, or `closed` state action. |

The JSON APIs derive principal and route scope from the authenticated server context. They do not trust client-supplied role/participant/institution authority. Lists currently sort by creation time/id descending and use subject search and offset pagination. The component requests 30 history messages; the query defaults to 50 and bounds `per_page` at 1–100. Older messages use numeric timestamp/id ordering and `before_message_id`; don’t substitute applicant-conversation sequence tokens. Existing subject limit is 255 for opening; body HTTP limit is 8,000, though the current send Action does not independently enforce that maximum. The current panel search input can exceed the governance request’s 120-character `discussion_search` limit; align any future UI with actual server validation rather than advertise unsupported input.

Open/send/state/read commands use payload-bound idempotency, transactional audit and fresh scope checks; same key with changed payload conflicts. Existing replay nuances are not universal original-snapshot recovery: send checks current open state before replay; empty acknowledgment checks emptiness before replay; state replay returns current state; read replay preserves stored marker values. Any closed-after-commit or revoked-after-commit receipt recovery change needs explicit owner specification and must not reveal data after access revocation. Opening a root and sending its first message as two requests is not an atomic first-message operation.

### Capabilities, scope, and unread

Authorization is by GF-21 `CapabilityAuthorizer` with fresh server-side actor/program/cycle relationships—not role-name middleware or client hiding. Topic keys are distinct: `admission.governance-discussion.{benchmark|quota|advising}.{read|send|manage-state}`. Listing/history/read markers require topic `read`; send requires `send` and an open thread; state changes require `manage-state`; opening currently requires both read and send. A parent Hub view capability is not permission to serialize every topic’s payload.

A Registrar quota grant is explicitly scoped to institution/program/cycle and grants quota fact/history plus quota-topic read/send only. It grants neither quota mutation, benchmark/advising/case access nor discussion-state management. A quota-only user must not be required to gain benchmark/editor permissions merely to reach the proposed discussion context. Discussion-only page access and communication projections need an owner-approved admission/privacy contract; do not reuse Hub’s broader quota/catalog/benchmark projection wholesale for a restricted user.

Unread is a per-actor read watermark, not notification state or proof of recipient delivery. Own messages do not increment the actor’s unread. A new empty thread may count as an unread thread until explicit empty acknowledgment. GET does not mark read. Mark only through the last actually displayed message ID; newer messages stay unread. There is no recipient read-by, typing/presence, polling, or governance notification producer currently established. No notifications are promised by this proposal.

### Business and privacy non-mutation

Discussion navigation/read/send/state may only affect governance thread/message/read/audit/receipt state appropriate to that command. Message text such as “approve quota,” “activate benchmark,” or “clear applicant” is not a business command. It must not mutate quota capacity/history or commitments, reservation/selection/pool/follow-up/decision/release/enrollment state, benchmark drafts/publication/activation, advising-note publication/usage, or inference snapshots/results. No applicant attempt, record thread, private case data, or office inquiry is serialized into this staff governance view.

## 7. In-memory draft, pending-send, and first-message contract to decide

The proposed future shared component should key memory-only drafts by authenticated principal/session generation + institution + program + cycle + topic + thread; new-discussion subject/body use a separate fixed-scope key. Back, switching A/B, and ordinary same-scope refresh should preserve independent drafts. Do not persist private message text in local/session storage without separate approval. Principal change, revoked access, stale session replacement, and denied scope must clear protected data; invalidate in-flight requests and reject late responses against the captured principal/context/request identity.

On submit, capture immutable operation type, target, exact body/subject/references and original idempotency key. A definitive receipt clears only that draft and reconciles its committed thread/message. An uncertain transport/result retains exactly that payload and key; retry means the same operation, not an edited/new payload with a replacement key. Validation/conflict should preserve editable text with actionable errors. Distinguish post-commit refresh failure from send failure so refresh does not resubmit a committed message. Abandoning an unresolved command requires a truthful warning that it may already have committed. Resolve the existing closed-after-commit and revoked-after-commit replay/privacy behavior with the governance owner before claiming safe receipt recovery.

A future atomic open command should validate subject and nonempty first body at request and Action boundaries, derive principal/context server-side, validate topic and any reference, freshly authorize read+send, and atomically create thread + first attributed message + required audit(s) + exact receipt under the existing governance transaction/lock approach. Identical authorized replay returns the same IDs without a duplicate; changed payload conflicts; validation/audit failure leaves no partial root; revoked replay reveals nothing. This is a contract proposal, not an asserted Action signature/schema. Update every caller (including demo seeding and direct Action tests) in the owning cut. Preserve historical empty roots; never fabricate first messages for them. No universal DB-merger or new generic messaging table is proposed.

## 8. TabFM roadmap non-interference anchors

The current TabFM foundation-model roadmap is [`HANDOFF.md`](../../openspec/changes/tabfm-foundation-model-solidification/HANDOFF.md) and [`tasks.md`](../../openspec/changes/tabfm-foundation-model-solidification/tasks.md), current 2026-10-08. Its status is **IN PROGRESS, BLOCKED for successful neural inference, not shipped**. Communications planning must not be used to imply a repaired or available model. Preserve these exact anchors:

1. **Neural-only, no fabricated output:** no heuristic, kernel, in-process, cached-score, or other synthetic-score fallback. Unavailable/unapproved/unready/failed inference yields unavailable with no scores/recommendations; manual workflow remains. The latest handoff records a valid inference POST returning 503/no scores, not successful inference.
2. **Exactly three interpolation anchors and dynamic fields:** common range interpolation uses Cutoff, Regular, Honors only; no generated Tier 4/Tier 5 or extra profiles. Preserve existing dynamic field definitions/options/tokens. The required applicant SHS strand is a baseline indicator, not a universal program-match/eligibility gate. Missing evidence stays missing rather than coerced to zero.
3. **Ownership and lifecycle:** Dean/Program Head retain program-scoped benchmark ownership/editing; Guidance/designated TA alone may publish; save, publish and activate are distinct actions/states. Activation remains the actual existing separately authorized action, not a role-label assumption or side effect of publication. CMI means a 0–100 compatibility index, not admission probability; inference does not make admissions decisions/writes.

The roadmap lists model version/checkpoint/provenance/checksum/license/package approval, real forward-pass evidence, integration, and remaining authorization/browser acceptance as unresolved; no seed reset, rollback, replacement, synthetic-to-authentic migration, or live benchmark overwrite is authorized. Do not adjust anchors, dynamic fields, publication/activation rules, applicant decisions, or model state to simplify communications UI. TabFM remains frozen until its owner explicitly approves the integration seam.

## 9. Owner matrix and staged adoption

| Owner / gate | Work that may be proposed | Hold / stop condition |
|---|---|---|
| Founder + governance owner | Approve or reject one Hub Discussions home, topic navigation, exact deep-link/return behavior, historical-cycle read policy, list/detail states, atomic first-message semantics, draft/retry/revocation behavior, and communication-specific authorized projection. Update governance trace/story/page-state/OpenSpec before implementation. | No code authority from this draft. Stop if legacy disposition, role/scope privacy, historical cycle policy, state/replay, or OpenSpec acceptance is missing. |
| Governance backend owner | After contract approval, reuse current Queries/Actions/routes/tables/capabilities for selected-thread resolution and atomic first-message command; migrate all callers and tests. Preserve audit, idempotency, fresh authorization and topic boundaries. | Do not invent schema/signatures, widen grants, expose full Hub projection, create a second message store, or treat quota mutation as unblocked. |
| Shared presentation owner | Only after release from the frozen Studio owner, change shared panel to list/detail/bubbles, identity from server principal, per-thread drafts, and honest manual read/unread states; keep limits/cursors and explicit error/uncertain states. | Any shared panel edit changes both hosts. Do not label it Hub-only or remove either incumbent mount before parity/cutover. No presence, read-by, notification, or polling claims. |
| Program Hub owner | After projection/API contract approval, implement existing-route tab/deep-link/list-return behavior, authorized topic choices, no-leak invalid selection, desktop/mobile and accessible states. | Hub URL’s active-only cycle behavior and non-topic-specific projection need explicit treatment; historical deep-link regression remains a source finding. |
| Quota owner | Add a contextual link to canonical discussion home and preserve quota business surface/read-only overview. | Current grant UI omits required idempotency key; report this as a gap, do not claim grant success. Quota tasks 4.0–4.3 remain blocked on protected mutex/reservation/pool writer integration. No invented `DOMAIN_QUOTA`. |
| TabFM owner (separate approval) | Later add one contextual **Discuss benchmarks** entry, benchmark-only unread cue, exact selected scope/thread and bounded return; preserve editor dirty/pending guard and activity refresh contract. Remove duplicate Studio transcript only after canonical parity acceptance. | No Studio/calibrator/shared-panel/layout edit in this planning task. No duplicate benchmark editor. No leaving with unguarded dirty/pending state. |
| Advising-note owner | Keep shallow authorized notes view while discussion links share the common home; separately decide any future placement change. | No conversion of documents to chat, no note CRUD removal without explicit decision. |

A proposed sequence is: (1) founder/owner validates this plan and reconciles the existing governance story/trace/spec/tasks; (2) backend contract and tests for authorized projection, selected-thread route resolution, atomic open/replay, no business mutation; (3) shared component owner release and presentation/draft contract, with shared host parity; (4) Hub and Quota contextual entry/return integration; (5) TabFM owner integration only after a separate explicit approval; (6) retire duplicate host transcript only after scope/history/accessibility/retry and owner acceptance. This sequence does not alter the independent model-readiness or quota-concurrency gates.

## 10. Proposed acceptance coverage (future owner-approved OpenSpec)

- Same-root continuity across Hub, Quota entry and approved TabFM entry for identical institution/program/cycle/topic; no duplicate root/store.
- Correct numeric program/cycle/topic/thread deep link; explicit denial/not-found and no fallback/leak for foreign, mismatched, unknown, archived/revoked scope; exact Back to search/page/origin.
- Topic-by-topic least privilege for assigned Program Head, current owning Dean, Guidance/designated TA, quota-granted Registrar, revoked/inactive/reassigned/cross-institution actor, and discussion-only access. No benchmark/schema/note/case payload from quota-only view.
- Atomic subject + first body, validation/audit rollback, exact replay IDs/no duplicate, changed-payload conflict, revoked replay privacy, historical empty-thread preservation, and safe current-status/replay outcomes.
- Independent A/B/new-thread memory drafts across local switches; same-scope refresh preservation; principal/scope revocation clearing; stale response fencing; exact unresolved retry; post-commit refresh failure without resubmission; explicit closed-after-commit receipt policy.
- Correct older-message prepend/dedup and numeric cursor boundary; explicit read only through displayed message; empty acknowledgment only when empty; own messages/new messages do not create false unread; no automatic mark-read or notification implication.
- Business-state invariants: no quota, selection, applicant decision, benchmark, activation, advising note, or inference mutation from discussion actions.
- Accessible staff-only identity/scope, keyboard/focus/error/loading/empty/denied/read-only/closed/uncertain states, safe escaped text, 320/390/desktop layout, keyboard-open composer, preserved reading position.
- TabFM owner seam preserves dynamic benchmark fields/options and three anchors, edit/publication/activation authority, dirty/pending behavior and truthful unavailable/no-score state. No new score or applicant decision write.

## 11. Prototype and evidence boundary

The archived handoff names `docs/context-workspaces-ui-lab.html` and a localhost prototype as an illustration. Prototype hashes, simulated retries/drafts, viewport checks, and zero-layout-shift claims are **not** current production UI, authenticated acceptance, backend behavior, or permission evidence. No prototype was treated as live behavior here. Source findings and reviewer reports above are the only current basis; no tests/build/lint/browser checks were run for this planning document.

## 12. USER roadmap archive cross-check and Studio synergy

The requested archived session `01a11712-8b32-7256-8f99-2c86796915ec` was reviewed by the roadmap reviewer using the archive file at `/home/user/.omp/agent/sessions/-Projects-NEXIAM/2026-10-07T15-54-13-682Z_01a11712-8b32-7256-8f99-2c86796915ec.jsonl` (31 USER messages). Relevant explicit USER decisions recorded there:

- `8ddc6a10` (2026-10-07 15:17): if the model does not work, say it does not work; no fallback.
- `1222dd08` (15:55): preference for friendly/simple mock/UI Lab benchmarking.
- `31675b76` (16:11): retain/display optional fields.
- `05b47efa` / `bc8dd8be` (16:17): required strand and role/interface permission context.
- `6e67f445` (16:26): reduce clutter by removing text descriptions, while preserving balanced, uncramped, high-contrast evidence cards.
- `a6225d85` (22:44): do not touch the answer sheet for TabFM.
- `7b586b40` (16:59), `7c9bad4e` (22:43), and `ab2ad621` (23:13): reviewer-led hard decisions and delegated coding.

That inspected archive has no USER decision approving communications relocation to Program Hub, moving/removing advising notes, or the exact proposed Studio discussion arrangement. Archived assistant messages `82a971d9` (16:22), `f0e8a548` (16:27), and `342bb10e` (16:53) propose UI Lab benchmark-authoring tabs and consultation evidence cards; these concern authoring/preview mock details, not relocating the outer Studio Discussion entry. The Hub Discussions recommendation and Studio replacement above remain new recommendations requiring owner approval—not inherited founder approval. This is evidence about the named archive only, not a claim that no other founder decision exists.

For current Studio synergy, keep benchmark authoring/review/current-use and separate advising notes in Studio. Existing `TabFmStudio.svelte` has Benchmarks / Advising notes / Discussion, Preview and More, note edit/publication, review/publish/use/history/comparison, and dirty/pending navigation guards (source observations: `system/resources/js/Pages/Setup/AdmissionSupport/TabFmStudio.svelte`, lines 126–159, 789–799, 853–901). The all-topic discussion currently mounts the shared component (lines 853–866). The proposed change is limited to relocating generic all-topic communications to the common home and, only after TabFM owner approval, replacing the generic Studio Discussion entry with one benchmark-context link/cue. Do not remove notes, history, audit, review, current-use, or unsaved-state protection; do not modify inference/model/benchmark semantics. Foundation roadmap task 2.4 (legacy layout disposition) remains unchecked, and the handoff remains IN PROGRESS / BLOCKED for successful neural inference; this communications plan cannot close either.

## 13. Sources consulted

- `agent://ProgramCommsUXReview/explanation:raw` — source-level UX and current-host observations; not authenticated UI acceptance.
- `agent://ProgramCommsBackendReview/explanation:raw` — source-level route/action/authz/replay/data and owner-boundary review; tests described there were inspected, not rerun for this plan.
- [`dean-program-head-tabfm-governance/tasks.md`](../../openspec/changes/dean-program-head-tabfm-governance/tasks.md), particularly tasks 4.0–4.3 (blocked quota protocol), 5.1–5.7 (governance), 6.1–6.5 (existing surfaces), 17.1–17.10 (current refined benchmark/editor authority).
- [`dean-program-head-tabfm-governance/design.md`](../../openspec/changes/dean-program-head-tabfm-governance/design.md), including one-surface-per-job, current capability boundaries, and design §18.2 shallow context / notes decision as reported by reviewers.
- [`dean-program-head-tabfm-governance/TRACEABILITY.md`](../../openspec/changes/dean-program-head-tabfm-governance/TRACEABILITY.md) for the preserved legacy catalog interaction shape and bounded governance extension; this plan is not a fresh legacy UI audit.
- [`tabfm-foundation-model-solidification/HANDOFF.md`](../../openspec/changes/tabfm-foundation-model-solidification/HANDOFF.md) and [`tasks.md`](../../openspec/changes/tabfm-foundation-model-solidification/tasks.md), current 2026-10-08.
- Current source paths named in the backend review: `ProgramHubController.php`, `GovernanceDiscussionPanel.svelte`, `ProgramGovernanceDiscussionQuery.php`, `ProgramGovernanceController.php`, `GovernanceAuthorizer.php`, `CommandIdempotency.php`, governance migration, and grant Actions/controllers. Implementation owner must reopen current source before changing any contract.
- `docs/planning/CONTEXT-WORKSPACES-HANDOFF.md` was read only to identify claims that must not be repeated as current authority; its prototype claims are historical illustration, not production proof.
