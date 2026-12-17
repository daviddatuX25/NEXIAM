# Design: Applicant Office Inquiries and Xiam Handoff

## Context and trace

This is a narrow extension approved for two applicant-initiated office queues, not general inter-office messaging. D-079 keeps policy RAG distinct from released own-data and requires applicant confirmation before a bounded refusal handoff; it does not approve general messaging. CAP-028 supplies the bounded inquiry permission concept, while FR-054 keeps broader messaging conditional. FR-057/058 require typed task assistance to share ordinary command authority. FR-082 governs notices for applicant access-history, decline, follow-up, selection, paper-final-program, quota-variance, stamp, and admission-support-message events; it informs safe notice integration but does not itself authorize a general inquiry channel. The user-approved implementation gate is stricter than the older conditional planning language: synthetic actors only until institutional privacy approval.

Trace sources: `docs/greenfield-foundation/13-decision-and-batch-approval-matrix.md` (D-079); `docs/greenfield-foundation/04-role-capability-and-data-scope-matrix.md` (CAP-028); `docs/greenfield-foundation/03-product-scope-and-success-contract.md` and `12-requirements-traceability-matrix.md` (FR-054/057/058), plus `docs/prd.md` (FR-082/D-092); `06-workflows-and-state-transitions.md`, `07-failure-recovery-and-integration-contracts.md`, and `21-authorization-enforcement-design.md`; `docs/project-context.md` §§0.1–0.2, 3, 3.7–3.8; `docs/greenfield-foundation/architecture/ai-assistant-foundation/ARCHITECTURE-SPINE.md` AD-1/2/3/7/10/18/24; active `openspec/changes/xiam-assistant-architecture-reset/{design.md,tasks.md,HANDOFF.md}`. Existing behavior evidence and known gaps: `docs/legacy-reference/02-feature-replication-catalog.md`, and active communications audit `openspec/changes/action-core-authority-realignment/use-case-audit/communications.md` UC-COM-009/010 plus `communications.json`. Existing application sources described by that audit include `CaseConversationController`, `CaseConversationQuery`, `RecordThreadService`, `CaseConversationToken`, `SendAdmissionSupportMessage`, `OpenApplicantSupportConversation`, and their API tests. Those are reuse evidence, not an authority to broaden or declare the separate case-messaging work accepted. Before implementation, inspect the matching legacy applicant/staff pages and controllers and record their layout disposition; preserve the recognizable list → selected conversation, vocabulary, and shells while rewriting security/state boundaries.

## Goals and non-goals

Deliver applicant-originated Registrar and Guidance inquiries, ordinary page-based send/reply/resolve, safe private projections/notices, and optional Xiam propose-confirm over those same use cases. Keep feature unavailable to production and unregistered principals. Preserve existing case messaging unchanged except narrow, additive shared registry integration.

No general employee PM, Program Head/Dean participation, arbitrary staff routing, policy exception, automatic transcript forwarding, content editing/deletion/reassignment/reopen, attachment or clinical workflow, email/SMS, independently invented retention period/SLA, or new AI module/framework. Do not alter existing thread schema or other pending migrations.

## Data and authorization

Add four Admission-owned tables/models only:

- Inquiry root: institution, academic cycle, admission attempt, ApplicantIdentity, `office` (`registrar|guidance`), subject (≤120), `status` (`open|closed`), latest message sequence, creator, and close actor/time.
- Message: root, sender, positive sequence, encrypted body, creation time; unique `(root, sequence)`.
- Read: root, user, nonnegative last-read sequence; unique `(root, user)`.
- DemoActor: unique user, institution, actor type (`applicant|staff`), fixed namespace `applicant-office-inquiry-demo`.

Include indexes for identity+id and office+institution+id; add no fields to existing conversation tables. No retention/purge policy is invented here.

Canonical capabilities: `applicant.office-inquiry.use` and `admission.office-inquiry.handle`, registered as keys/constants in `CapabilityCatalog::all()` only. Never grant them to historical/global roles wholesale. The dedicated seeder grants only the intended new synthetic actors directly. A shared Admission `ApplicantOfficeInquiryAccess` domain policy calls fresh GF-21 `CapabilityAuthorizer::decideFresh` and verifies current identity, attempt lifecycle, institution/cycle, assigned office, and the explicit demo-actor registry. Even a permission-bearing production or unregistered principal is denied. Applicants may use only their own active attempt; staff only their active matching Registrar/Guidance office and institution/cycle. Closed records are readable, sends are not. Each replay and protected read reauthorizes.

## Actions and transactional behavior

Place ordinary actions under existing `App\Admission\Actions`:

- `CreateApplicantOfficeInquiry::handle(User, office, subject, body, UUID key)` → `{inquiry_id, message_id, sequence, office, status}`.
- `SendApplicantOfficeInquiryMessage::handle(User, inquiryId, body, UUID key)` → same receipt shape.
- `ResolveApplicantOfficeInquiry::handle(User, inquiryId, UUID key)` → `{inquiry_id, status}`.
- `MarkApplicantOfficeInquiryRead::handle(User, inquiryId, observedSequence, token)` → `{own_read_sequence, unread_count, as_of}`.

The first three use existing `CommandIdempotency`; create/send payload-bind keys using subject/body SHA-256 digests (never duplicate raw body in the idempotency payload or receipt), resolve is staff-only/idempotent, and changed-payload reuse conflicts. Read marking is monotonic and limited to a sequence observed under a valid conversation token; it is not a domain write receipt. Reauthorize before replay. Trim plain UTF-8 subject/body, cap message body to 4,000 characters and 16 KiB, reject unknown authority fields, and accept canonical bigint wire strings and UUID idempotency keys. Lock order: admission attempt → inquiry → idempotency/read row. In a single transaction commit root/counter/message, audit, durable in-app notification intent, and receipt; dispatch only after commit. Receipt stores IDs/digest, never duplicate raw body.

All invariants are enforced at the Action seam; controllers and Xiam handlers are adapters. Return typed safe refusal/conflict/validation outcomes; never suppress authorization failures or infer policy exceptions.

## Queries, notices, and preflight

`ApplicantOfficeInquiryQuery::options(User)` returns only destination codes/labels for currently available synthetic office staff; never a staff roster or PII. `listFor(User, ?beforeId)` returns at most 20+1 scoped metadata summaries and a cursor. `snapshot(User, id, ?afterSequence, ?beforeSequence)` reuses `CaseConversationSnapshot` format with `thread_type='applicant_office_inquiry'`, empty program code, string identifiers/sequences, default 50/max 100 rows, monotonic own unread state, and a token only for a returned observed boundary. Keep thread token namespace `office-inquiry:<id>` to prevent collisions. `message(User,id,messageId)` returns only an allowlisted message after the mutation. Reads are transaction-consistent and freshly authorized/audited before serialization; mandatory access-view audit may append audit evidence but MUST NOT mutate inquiry, message, or read-watermark state. Queries do not mutate domain state.

`ApplicantOfficeInquiryPreflight` shares access, normalization, and validation with the Actions but is read-only and MUST NOT create an inquiry/message; proposal persistence uses the existing proposal ledger. Add event `admission.office_inquiry_message.v1` through `NotificationIntentDispatcher`: stable ApplicantIdentity recipient or currently eligible office staff, exclude sender, generic body-free title/preview, deterministic message occurrence, dispatch after commit. Recheck access when projecting/delivering; revoked recipients are suppressed. Add narrow new-event branches only; do not regress existing notification behavior or introduce templates/email/SMS.

## HTTP and page contract

Session-authenticated routes, CSRF, fresh GF-21 authorization, private `no-store` responses, and safe JSON errors (404/409/422/401/419/429). Apply 30 writes/minute and 60 reads/minute. Routes:

- `GET/POST /applicant/inquiries` — index/options and create.
- `GET /applicant/inquiries/{inquiry}` — applicant conversation page.
- `GET /staff/inquiries` and `GET /staff/inquiries/{inquiry}` — office queue/conversation.
- `GET /inquiries/{inquiry}/snapshot`; `POST /inquiries/{inquiry}/messages`, `/read`, `/resolve`.

FormRequests validate writes; thin controllers call Query/Action only and provide server-authored URLs. New pages: `Pages/Applicant/Inquiries/{Index,Show}` and `Pages/Admission/Inquiries/{Index,Show}`, plus shared `OfficeInquiryWorkspace`. Reuse the existing `CaseConversation` component with a narrow inquiry type/predicate extension. The applicant explicitly reviews exact office, subject, and body before send; stable retry key preserves safe retry. Show one selected thread only, retain existing shells/layout feel, render a conspicuous synthetic-data banner, and support 320/390/1440px. The unified Messages navigation may be present when either independently authorized group is available; Office data remains visible only to principals passing the existing synthetic Office access check.

## Xiam extension and shared-file ownership

Use the current `AssistantToolCatalog`, `AssistantToolGateway`, `ToolPolicyGate`, `ProposalService`, `ActionExecutionIdentity`, and existing page-pack registry. Add only `admission.office_inquiries.options@1` (`read`), `admission.office_inquiries.open@1` (`propose`), and `admission.office_inquiries.reply@1` (`propose`), with explicit strict schemas alongside the capability definitions and only the narrow required allowlist/page-pack entries. Exact schemas reject unknown fields. Do not change core middleware or broadly rewrite shared registries. No caller/model-selected actor, recipient, office authority, institution, execution kind, credentials, or automatic raw conversation transcript forwarding. A proposal may carry only minimized applicant-authored draft text required for its own human review/confirmation; never include unrelated thread history. Preflight itself has no inquiry/message write (proposal persistence uses the existing ledger); confirmation freshly checks the existing policy envelope (including read-only/emergency/cancel/revocation), access and preflight, then calls the ordinary Action with stable UUID execution identity/idempotency. Confirmation produces exactly one domain result under duplicate/retry. Missing policy evidence remains fail-closed; personal question content cannot grant an exception.

Existing case conversations stay separately governed. The founder appointed the parent integration coordinator and released only the plan-required case, page/routes, office-navigation, notification and typed-link seams. The Xiam owner retains Xiam execution, tools and privacy authority; the coordinator migrates only navigation targets/page-pack links needed to the canonical Offices group, without changing proposal/tool scope. Each shared file must be freshly read and changed additively, preserving all concurrent work. No broad registry rewrite or office production release is authorized.

## Verification and migration

Use only the new migration path; do not run blanket migrations/reset against concurrent work. Keep verification lean: syntax/targeted formatting/build once; focused domain scenarios for authorization, payload-bound replay, transaction/unread/notice safety; one Xiam proposal-confirm integration proving no pre-confirm write and exactly one post-confirm result; actual applicant and staff browser smoke at 320/390/1440px. Do not add an exhaustive duplicate suite or rerun broad case-messaging suites. Deterministic fake-model integration is not live-model evidence. No production/live-data gate may pass until institutional privacy approval is documented.

## Correction: availability, owned fixtures, and existing entry points (2026-10-05)

The observed live account's `ApplicantOfficeInquiryDemoActor` registration was false; its source/fixture ownership is UNVERIFIED. The current inquiry Access gate requires the explicit demo registry (`ApplicantOfficeInquiryAccess::isAvailable/actor`), and `ApplicantOfficeInquiryController::page()` catches thrown access failures through its generic JSON failure path. Therefore a document/index request for an unregistered applicant can become a raw JSON 404 instead of a useful applicant-shell unavailable state. Keep this distinct from an owned inquiry detail/snapshot requested by a wrong or foreign actor: that resource remains an opaque generic 404 with private, no-store response. Do not relax the query/action gate or reveal whether a foreign inquiry exists.

The existing dedicated `ApplicantOfficeInquiryDemoSeeder` validates the SYN institution, active cycle, published window, active privacy policy, and exact owned fixture source; it fails closed on ownership collisions and creates example records through ordinary Actions. Those safeguards are useful but do not prove that the separate current live account is owned. Integrate an explicitly owned synthetic fixture into the canonical developer demo discovery/setup path without broad reset or mutation of shared credentials, MFA, or lifecycle. If ownership cannot be proven, retain the unavailable state and do not register it.

Also preserve the ordinary applicant portal's official inquiry-history entry point for an already-authorized/registered actor when Xiam is unavailable or unused. Xiam is optional assistance, not the navigation authority or prerequisite. This is an additive navigation correction; it does not make an unregistered account's private inquiry query succeed.

Source evidence: `system/app/Admission/Support/ApplicantOfficeInquiryAccess.php:25-45`; `system/app/Http/Controllers/Admission/ApplicantOfficeInquiryController.php:99-139`; `system/database/seeders/ApplicantOfficeInquiryDemoSeeder.php:51-87,125-180`; prior bounded browser evidence and historical demo credentials in this change's `HANDOFF.md`. Current-account registration was observed false; source provenance remains UNVERIFIED, not inferred from a route name, account label, institution, or environment.

### Correction boundary and dependencies

Admission owns actor/fixture availability and the human portal entry point in tasks 9.1–9.3. Xiam owns the shared navigation references, output/history firewall, rendered typed links, and contact handoff in `xiam-assistant-architecture-reset` §22; those tasks depend on Admission's availability contract but may not invent or broaden inquiry authority. No code, fixture, or verification is claimed by this planning correction.

## Applicant Messages integration addendum (2026-10-08)

The founder's explicit answer in this session (2026-10-08) states: “Appoint this coordinator as integration owner and release case, page/routes, office-navigation, notification and typed-link seams required by plan. Preserve existing eligibility, synthetic-only office access and concurrent work; no TabFM, quota or clearance changes.” The release does not remove the existing synthetic-only marker, authorize production/live applicants, alter current attempt/identity/office/cycle eligibility, change retention, or transfer office aggregate/action/notification ownership.

The Offices group is a presentation/query adapter over the existing `ApplicantOfficeInquiryQuery`, `ApplicantOfficeInquiryAccess`, `OfficeInquiryWorkspace`, current list cursor, selected inquiry snapshot and Actions. No new root, participant, capability, persistence, token namespace, notice event or message protocol is introduced. The Messages page and office detail links use the domain-qualified selection `group=offices&inquiry_id={id}`; Program support uses its own `group=program_support&thread_id={id}`. If both domains' selectors are supplied, reject the ambiguous selection; never treat a numeric ID as cross-domain identity. Transcript loads only after the existing office Query freshly authorizes the exact inquiry.

The new applicant Messages page SHALL compose Office summaries only when the existing office access check allows them. Retain the existing 20-row-plus-one `beforeId` pagination semantics and `CaseConversationSnapshot` 50/default, 100/max history limits. Optional search is limited to a trimmed subject query of at most 120 characters, uses literal subject matching only, is bounded to the authorized current applicant identity/attempt, exposes no body/sender search, and resets the office cursor when query changes. The continuation remains office-domain scoped and bound to its search; do not reuse case summary cursors. If the underlying office Query cannot support this scope safely, keep search unavailable rather than scan unauthorized records.

`/applicant/admission-support` remains the Messages entry. Migrate existing applicant navigation, portal quick action, notices, Xiam typed targets/page packs, practice links and in-app back/deep links to the Office group and exact inquiry ID. Preserve existing `/applicant/inquiries` and detail routes as source entry points only during caller migration; remove obsolete HTML paths only after every caller has a canonical new link. Preserve Office create/reply/resolve/read endpoints and staff `/staff/inquiries` untouched. No Office root/action/schema is changed by this integration. The UI retains the synthetic-data banner and safe unavailable/empty/denied states.

Every mounted `OfficeInquiryWorkspace` SHALL receive nonempty opaque `principal_key` and `attempt_key` values from its owning page adapter. Reuse the case presentation-context HMAC pattern only as a presentation-state partitioner, never as authorization: principal context binds authenticated user and current session generation without exposing a raw session ID; attempt context encodes `[office,institution_id,attempt_id,cycle_code,office]` with decimal-string IDs. Pass the exact selected inquiry attempt/cycle/office; do not fall back to collection scope. Its local memory key is `[principal_key,attempt_key,inquiry_id]`; preserve independent create-operation identity, cursor and token namespace, and never persist protected text/context in browser storage. If this component is reused with case context, the `case`/`office` domain discriminator is mandatory.

The office-only staff summary DTO, after exact current `canRead` and demo guard, may expose only applicant display name and exact reference code for recognizing a row. No DOB/contact/access-key/score/other-choice/recipient directory or identity search; keep subject-only search. Any added applicant identity fields require eager-loading the minimal fields for authorized bounded rows and preserving protected access audit before serialization.

#### GWT — office-only capability

Given a currently registered synthetic applicant with eligible Office access but no case participation, when the Messages shell opens the Offices group, then the existing Office Query returns only its own authorized summaries and the existing workspace opens the exact inquiry; no case props are serialized.

#### GWT — stale, foreign, or ambiguous selection

Given a foreign, stale, revoked, wrong-cycle, or ambiguous office selection, when it is requested through the Messages shell, then the existing opaque private denial applies without inquiry existence metadata, and no case root is selected as fallback.

#### GWT — production remains denied

Given a production or unregistered applicant, when the applicant Messages shell or Office group is requested, then Office access remains refused by the current synthetic registry regardless of case authorization or ordinary grants.