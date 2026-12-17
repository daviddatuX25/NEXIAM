## Context

**Status: founder-approved implementation scope (2026-10-24); controlled release is in progress.** `IMPLEMENTATION-CONTRACT.md` records the selections from the planning round. The public Messages assets are not live until the separately reviewed incumbent-preserving release is activated; previous content/case-messaging/inquiry delivery evidence remains historical.

### Observed baseline

| Evidence | Observation | Disposition |
|---|---|---|
| `system/app/Support/Navigation/StaffNavigationBuilder.php:274-320` | One combined Communications & Support group; Messages, Announcements, Public policies, FAQs. Knowledge visibility gates a mixed catalog. | PRESERVE group and independent gates; REWRITE content destination classification and naming. |
| `system/app/Http/Controllers/Knowledge/KnowledgeSourceController.php:36-84,113-126`; `Pages/Knowledge/Index.svelte:53-74` | One `/knowledge` catalog counts FAQ and `institution_policy`; create supports both; FAQ-only edit now creates reviewed successors. | Split by server-enforced class, not by a cosmetic tab filter. Preserve IDs, source metadata, reviews/signatures and existing held records. |
| `system/routes/web.php:356-366,416-430` | Public-policy management at `/communications/policies`; mixed knowledge lifecycle at `/knowledge`. | Replace staff route families and all callers in one bounded cut; public reader routes unchanged. |
| `StaffPublicPoliciesController.php:54-72`; `SavePublicPolicy.php:24-54,99-103`; `PublishPublicPolicy.php:24-31,51-68` | Separate save/publish commands, payload receipts, optimistic revision, separate publish authority and dependent-FAQ invalidation. | Compose existing typed actions for explicit save+publish; do not duplicate policy lifecycle. |
| `ApplicantOfficeInquiryController.php:116-148` | Staff Messages collections are `offices` and `case_threads`; no staff-office coordination collection. | Add distinct office-coordination domain/collection only after participant gate, not by adding Registrar to confidential case threads. |
| `RecordThread.php:19-21`; `RecordThreadService.php:110-123,365-400` | Existing record-thread types are Guidance–academic internal and applicant support. Registrar is not a participant. | Preserve existing audiences/denials. Do not relabel this as Registrar–Guidance chat. |
| `ApplicantOfficeInquiryAccess.php:59-103` | Applicant/staff inquiries require scoped real profiles/capabilities and local/testing environment gate. | Preserve gates; public HTTPS host does not prove production-mode authorization. New staff coordination must not inherit inquiry demo gating implicitly. |
| Appendix J, `REG-PU-04`/`REG-PEOU-04`, lines64/68 | Current words assess handoff information/locating it, not a chat send action. `GUD-PU-04` at84 explicitly assesses PH/Dean discussion. | Trace shared handoff evidence separately from new direct messaging. Do not silently amend researcher-authored items. |
| `GovernanceAuthorizer.php:56-84,109-125`; `ProgramGovernanceDiscussionQuery.php`; `ProgramGovernanceDiscussionPanel.svelte` | A narrow existing quota discussion permits Registrar read/send only with an explicit matching program/cycle grant. Guidance and academic staff use governance authority. This is outside the central Messages collections and forbids applicant details. | PRESERVE existing quota coordination, grant boundaries and participant semantics. General office-addressed messaging is missing; not all Registrar–Guidance communication is absent. Link to existing quota discussion instead of copying its history into a broad office thread. |

### Runtime observation, 2026-10-24

A dedicated Chromium profile used normal existing `registrar.admin@nexiam.test` / documented demo password login on the public HTTPS ingress. `/staff/inquiries` rendered `Admission/Inquiries/Index`, `groups_available={case_threads:false,offices:true}`, two existing applicant inquiries and no staff conversation creation/destination. No conversation opened, message sent, read watermark marked, applicant data altered or business fixture seeded. Ordinary login/session/presence and guide-close events are expected side effects. Screenshot inspected at desktop1440. The absence is established by both actor/thread source boundaries and rendered UI, not solely an empty inbox. No Guidance counterpart login is claimed by this observation.

This browser observation covers the Messages hub only. Source investigation also found existing quota-governance discussion at `/setup/programs/{program}/hub?cycle_id={cycle}&tab=quotas`; a Registrar needs explicit matching quota grants. No granted Registrar quota discussion was exercised in the browser, so it is source/test evidence, not fresh runtime acceptance.

## Goals / Non-Goals

**Goals**

1. FAQs contains question/answer work only; Policies & Procedures contains distinct public and internal lists/forms.
2. Readable, audience-specific staff route families with complete caller migration, no duplicate editors or unsafe aliases.
3. Explicit optional public-policy save+publish with honest outcome/retry and unchanged legal designation.
4. A first-class, bounded Registrar–Guidance operational thread collection using the existing Messages shell and reliability conventions after explicit access scope approval.
5. Evidence trace connecting actual features, requirements, instruments/tasks and acceptance, without manufacturing research or activation claims.

**Non-goals**

- General staff personal/direct messaging, extra offices/programs, anonymous conversations, attachment/media upload, message editing/deletion, typing/presence, external email/SMS, AI message reading/writing or AI automation.
- Registrar access to confidential Guidance/academic case threads, private counseling notes, raw test responses/norms or newly linked applicant records.
- Internal documents automatically becoming PublicPolicy records; copying old policy content, removing review requirements, approving authors' own drafts, changing privacy consent designation.
- Rewriting questionnaire/manuscript claims or data, shared/demo reset, full-stack redesign, new dependencies, broad public demo/business writes, or unapproved live changes. The only public schema/grant changes are the named backup-validated migration and explicit six-role grants authorized for this cut.

## Decisions

### D1 — One group, separate sibling workspaces

Keep the existing sidebar group. Its destinations are Messages, Announcements, FAQs, and Policies & Procedures. The latter has Public/Internal tabs which navigate to separate server-backed lists; no extra overview/landing page. Do not render a tab/destination without at least its existing scoped view/management authority; if only one tab is accessible, open it directly and do not expose hidden totals. The group is navigation, not an authority boundary.

Public policies remain `PublicPolicy`/immutable PublicPolicyRevision. Internal policies/procedures remain existing `KnowledgeSource` institutional-policy class with its actual restricted audience and knowledge lifecycle. FAQs remain public_faq-class sources, including staff-only FAQs if existing audience permits them; “FAQ” is a content shape, not an automatic public grant. No public/internal visibility switch is added.

Alternative rejected: putting internal documents under FAQs repeats the current mismatch. One combined CRUD/model would confuse legal/public policy publishing with independent knowledge approval and risk exposure.

### D2 — Canonical route cutover

| Current | Proposed staff route family | Required type |
|---|---|---|
| `/knowledge` FAQ rows/lifecycle | `/communications/faqs` | `public_faq` |
| `/knowledge` institutional-policy rows/lifecycle | `/communications/policies/internal` | `institution_policy` |
| `/communications/policies` list/Create/Edit/lifecycle | `/communications/policies/public` | `PublicPolicy` |
| `/staff/inquiries` combined Messages | `/communications/messages` | Existing collections plus separately gated coordination |

Each family owns index/create/detail/edit and only its supported lifecycle verbs. Do not invent internal-document editing as a side effect if no reviewed successor operation exists; initially preserve its real create/detail/extract/review/publish/revoke journey and show View, not a false Edit button. Public `/faqs`, `/policies`, program-policy readers, applicant support and public inquiry routes remain unchanged.

Use resource identity+class to select exact route; opaque wrong-family 404/denial after fresh authorization prevents classification or scope leakage. Static segments (`public`, `internal`, `create`) precede resource binding. Names follow `communications.faqs.*`, `communications.policies.public.*`, `communications.policies.internal.*`, `communications.messages.*`; IDs/version history remain unchanged.

Route inventory covers all active controller redirects, forms/actions, DTO links, navigation/setup/diagnostic entries, notifications, walkthrough and Xiam references. Source search finds no remaining `/staff/inquiries`, `/knowledge`, or mixed staff-policy callers. A read-only public data audit finds0 retired Xiam route names or walkthrough page keys;21 persisted inquiry notification payloads retain historical `/staff/inquiries` action-url bytes, but `NotificationProjection` rebuilds the canonical current destination from recipient class/inquiry ID. Those and immutable audit/legal records are not rewritten. Old mounted JS modules remain byte-preserved for in-flight clients; no permanent route alias is retained.

Alternative rejected: labels-only change leaves `/knowledge` ambiguous and stale links; broad redirects can turn a denied internal source into a publicly readable route.

### D3 — Public-policy publish convenience, not a scheduler

The approved per-submission control is **Publish after saving**, explicitly unchecked by default and rendered only when the current actor can manage **and** publish the selected public policy source/target. Selecting it changes the primary action to Save and publish; public/general versus owned-program target stays explicit. The existing preview shows the saved content; no new modal is introduced unless the existing destructive/legal designation requires one.

Implement the authorized public HTTP command through `SaveAndPublishPublicPolicy`, composing existing `SavePublicPolicy` and `PublishPublicPolicy` Actions. Do not chain two browser requests. The trusted root operation identity binds actor, source/target, create/update identity, expected revision, text/kind and publish intent; child save/publish receipt identities are deterministic, domain-separated and versioned. Reject changed-body or changed-toggle replay. Hold the existing institution/policy lock order and one outer transaction through both actions, receipts/audit/dependent-FAQ invalidation; after-commit work only on success. Re-authorize publication freshly. Publish the exact revision returned by save, never query whatever happens to be latest after releasing locks.

Publication failure rolls back the composite command (including new draft/receipts); the form preserves values and exposes explicit Save draft recovery rather than reporting partial success. A lost response replays the root result without duplicate roots/revisions/publications; retry cannot publish a later edited draft. Implementation preserves `PublicPolicyCommandSupport::run` lock order, payload-bound replay and stored result snapshot; a child save receipt alone is not proof that publish completed.

No automatic global setting, no “auto publish after future approval”, no automatic consent designation, no FAQ/internal-review bypass. Privacy policy can use the convenience only under its ordinary publish permission; choosing which published privacy policy applicants consent to remains the separate existing designation action.

### D4 — Separate office-coordination audience

**Approved scope, founder decision 2026-10-24:** office-addressed operational topics between authorized Registrar and Guidance personnel in the same institution and active cycle. Staff speak under their current attributable office, membership is controlled by the six independent coordination capabilities and fresh scope checks, and there is no arbitrary recipient picker. Optional typed applicant/session context is visible only when each existing context destination authorizes it; it adds no access to a private case or program-governance thread.

The Messages workspace uses a distinct **Office coordination** collection beside **Applicant inquiries**, **Academic case discussions**, and **Program governance**. Canonical selection is `/communications/messages?group=coordination&conversation_id=<uuid>`. Start derives origin/recipient office, institution and cycle server-side. A cycle-bound operational topic may have no applicant context; no applicant, program, HR/admin, or unrelated-office audience is inferred.

Do not add Registrar to `internal_ph_guidance` or let staff impersonate ApplicantIdentity to reuse office inquiry creation. Prefer a small separate operational-conversation aggregate because existing inquiry tables require an applicant and existing record threads require program/case relationships. Reuse proven message sequence, idempotency, encryption, read-token, no-store, safe notification protocols at narrow seams; no universal chat framework.

### D5 — Approved message lifecycle and privacy

The implemented office-coordinate aggregate consists of `OfficeCoordinationConversation`, immutable attributed `OfficeCoordinationMessage` rows, per-user monotonic `OfficeCoordinationRead` state, and payload-bound `OfficeCoordinationCommandReceipt` rows. The approved schema is installed through the separately authorized migration; predecessor context and existing inquiry identities remain intact.
Actions and scope boundaries are explicit: `StartOfficeCoordination`, `SendOfficeCoordinationMessage`, `MarkOfficeCoordinationRead`, `ResolveOfficeCoordination`, `ReopenOfficeCoordination`, `OfficeCoordinationQuery`, and `OfficeCoordinationAccess`. Their six independent permissions and helper-role assignments are recorded in GF-04 §10; inquiry-handling capability does not infer membership.

- Start/send/resolve lock deterministic cycle/conversation roots using approved ordering. Same-key same-body retry commits once, changed-body reuse conflicts, duplicate starts by different identities are distinct legitimate topics. Enforce finite subject/body/rate/page limits consistent with existing messaging; no browser-chosen sequence, institution, actor or sender office.
- Read/snapshot/search/count/unread consistently scope to authorized conversations. Do not expose staff identities or subject/body search existence across offices/institutions/cycles/practice sets.
- Rendered observation token binds principal/conversation/generation/observed sequence; marking read cannot mark unseen future messages. Author revocation/office transfer/old-tab replacement must deny both polling and send, preserve unsent input only within current safe scope and never replay it as the replacement actor.
- Reuse body-free notification/outbox after commit, exclude sender and freshly recheck eligible recipients. Bell and navigation counts use same audience predicate. Opening the collection is not marking every conversation read. A failed delivery is not a failed committed message; recover via existing notification owner.
- Approved lifecycle is versioned open/resolved with explicit authorized reopen, read-only history under continuing authorized access, and no automatic deletion or invented SLA. Inquiry closure remains separate; applicant follow-up creates a linked new inquiry rather than reopening the closed record.
- Shared operational handoff text does not authorize attachment of private notes, raw scores or unrestricted record snapshots. Links are separately authorized on click; do not auto-copy protected detail. No AI ingestion or provider forwarding.

### D6 — Page/state acceptance

| Surface | Required states and recovery |
|---|---|
| FAQ-only index/editor | Authorized filtered list; empty/no matches; wrong class/foreign denial; loading; prefilled edit; invalid/stale preserved input; success new reviewed successor; prior active publication retained and independently revocable. |
| Public/Internal policy lists | Scope-specific tabs/counts; no inaccessible totals; list→separate form; old published records/history unchanged; held internal records stay held; no automatic visibility conversion. |
| Save and publish | Off draft behavior; allowed exact publish; forbidden actor/tampered intent; stale expected version; rollback failure; same-key replay; changed payload conflict; lost response recovery; unchanged consent designation. |
| Office coordination | No available destination (no fake recipient); empty list; loading; create→selected conversation; sender/office attribution; unread; history pagination; offline/uncertain send keeps same operation identity; failed validation retains draft; resolved read-only/recovery per approved lifecycle; scope revocation denies stale view/send without disclosing content. |

Desktop retains existing two-pane Messages; mobile list→conversation→back with one selected pane. Keyboard focus returns to row/new-conversation trigger, labels identify thread audience, minimum44px primary targets, no horizontal page overflow at390px. No all-thread polling loop or presence feature; reuse selected-thread/pulse behavior. Content tabs and office collection must not change current authorized applicant/academic layout or gate behavior.

## Risks / Trade-offs

- **Research wording overinterpreted as chat requirement** → exact current item/task trace; direct messaging is a separately approved product addition, not fabricated satisfaction of an instrument item.
- **Office-addressed access broader than personal chat** → founder chooses audience and start authority before grants/schema; office transfers and capability revocation checked at query and action.
- **Public/internal model fusion leaks confidential material** → distinct classes, actions and source-scoped route binding; no audience toggle/backfill.
- **Old route references** → active source callers were migrated and typed inquiry notifications are re-projected at read time; confirmed walkthrough/Xiam route identities contain no retired route key. Historic notification action-url payloads/audit/legal bytes remain unmodified. The bounded asset cutover still must preserve old in-flight files and update only verified runtime loaders.
- **Composite publish double receipts/lock deadlock** → deterministic child identity and shared outer transaction; real PostgreSQL replay/concurrent save/revoke tests and rollback probes before activation.
- **Existing published “internal” legacy corpus has unresolved provenance** → retain hold/reconciliation and draft-only policy; navigation changes confer no approval.
- **Historical context / staff rollover** → staff coordination history is visible read-only to currently authorized offices, never writable outside the active cycle, and preserved without automatic deletion. No inferred real-person demo grants or automatic retention rule.

## Migration Plan

1. Freeze current actor/class/route/requirements/instrument trace and decision gates. Use current legacy pages/controllers as interaction evidence, not authorization.
2. Cut A: split content adapters/routes/callers with immutable data; private all-role browser and regression proof; update per-source demo instructions. No messaging/new grant dependency.
3. Cut B: public-policy save+publish operation after its explicit semantics are approved; SQLite behavior plus actual disposable PostgreSQL transaction/concurrency and private UI proof. No internal/FAQ auto-publish.
4. Cut C: approved office-coordination domain and capability matrix, additive migrations in an isolated database; exact paired synthetic Registrar/Guidance demo accounts and blocked outsider proofs.
5. Cut D: add Office coordination collection, new-topic/reply/read/resolve (approved lifecycle), badges/notifications and safe context links; exercise bidirectional same-thread persistence and loss/replay/revocation on actual app.
6. Each cut gets standards+spec review, focused checks, private production build and desktop390px actual-surface proof, then scoped code/test/contracts commits. Live activation is separate founder authorization, with exact current-runtime verification, backup, named additive migrations only, incumbent-preserving assets and rollback manifest guards. Never publish a whole dirty-workspace build or run shared reset/seed.
7. Verify cumulative public/applicant policy/FAQ readers and all Messages collections after cutover. Leave researcher instruments untouched; give facilitator a feature/task availability matrix and untested-item handling.

## Approved implementation decisions — 2026-10-24

Founder explicitly requested implementation and selected the following answers through the decision UI; `IMPLEMENTATION-CONTRACT.md` records exact integration ownership.

- **G1/G2:** authorized Registrar/Guidance office groups, office-addressed topics, optional applicant/session context. No arbitrary recipient picker or other-office/academic-case grant.
- **G3:** default-Off explicit immediate Save and publish by an existing source-scoped manage+publish actor; no future-approval scheduler or consent designation.
- **G4:** either authorized office resolves; explicit authorized reopen before continuing. Historical-cycle topics read-only under continuing scoped access; no automatic deletion.
- **Support handling:** optional named claim/release/reclaim and linked assistance using explicitly reviewed safe summary. Closed applicant inquiries stay closed; follow-up uses a linked new inquiry, never automatic transcript forwarding.
- **Unified governance:** existing program/cycle/topic conversations surface in Messages with the same persisted IDs/history/actions and original topic authority; contextual pages remain entry points.

GF-04 capability matrix §10 records the six independent office-coordination keys and exact Registrar/Guidance helper-role grants. Founder authorized the controlled public rollout; its backup validation, two named additive migrations and six role grants are complete. The public asset-manifest switch, live authenticated staff-role acceptance and production message delivery are still pending. Applicant privacy and local/testing eligibility gates have not been removed.

Independent research reconciliation identified a separate **research-acceptance gate**, not permission to edit instruments: Chapter2 §2.5/Appendix J currently describe30items/3groups; the October6 authored packet/deployed guide includes38items/4roles/24tasks, and the older task summary's Appendix N label is stale because current Appendix N is AI/privacy. See `EVIDENCE.md` §7. Researcher must identify the governing instrument/task snapshot before any evaluated-feature claim. This founder-approved engineering scope is independent of that research decision. The early F9 office-message proposal remains unconfirmed as research evidence.
