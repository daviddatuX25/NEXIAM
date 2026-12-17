# Communications & Support — completion gap assessment

Date: 2026-10-24. **Read-only source assessment and proposed scope; not implementation authority or a claim of fresh end-to-end production acceptance.** Builds on EVIDENCE.md and the preceding actual Registrar Messages list inspection. No application code, messages, thread membership, grants or live data changed. Existing proposal/design/specs/tasks remain the formal draft; the additional unified-governance/support recommendations here require reconciliation into those artifacts before code.

## 1. Product boundary

The target is a coherent institutional communication workspace, not a general social chat or external ticketing platform:

- **Messages** discovers and continues each authorized conversation in one familiar interface.
- **Announcements** distributes dated public updates; not a conversation or approval command.
- **FAQs** manages reviewed questions/answers and helps the public find an answer before asking an office.
- **Policies & Procedures** separates public legal/institutional publication from internal staff knowledge/governance.
- **Notifications** points to the exact current message/context; not another transcript or a substitute for unread state.

Within Messages, use four staff collections: Applicant inquiries, Office coordination, Academic case discussions, Program governance. Applicant-visible academic support remains separately projected for the applicant; it must never merge into the confidential staff case thread.

## 2. Current coverage versus actual gaps

| Area | Current evidence/status | Remaining completion work |
|---|---|---|
| Human applicant inquiries | Create/reply/read/close, subject routing/FAQ deflection, bounded history, pre-application device-bound inquiry and account claim already have code and historical feature proof. | Preserve and re-prove after changes; separately settle production eligibility/privacy activation. Do not describe them as generally production-ready while current local/testing refusal remains. |
| Academic case discussions | Existing Guidance/eligible PH-Dean threads already appear in Messages under case authorization; contextual applicant entry exists. | Clear audience labels, exact same-thread contextual entry/return, context-bearing discovery and regression proof under changed route/hub. Not a new chat aggregate. |
| Program governance | Existing benchmark/quota/advising topic discussions, program/cycle access, states/read markers and narrow Registrar quota grant. | **Missing central Messages collection**: authorized cross-program/cycle/topic discovery, same existing transcript/actions, exact typed selections, safe contextual return, unread/pulse/notification adapter. Do not copy threads/history or change governing permissions. |
| General Registrar–Guidance coordination | No staff-office topic aggregate/start/reply collection in current Messages; applicant and academic conversations are not substitutes. | New approved office-addressed topic conversations; exact office membership, initiators, context, lifecycle, cycle rollover/history, reliable send/read and badges. |
| Group membership | Existing participant predicates are domain-specific; new office audience remains a decision gate. | Show meaningful “who can read/reply” information without exposing unauthorized personnel. New group is capability/context membership, not an unrestricted staff picker. Revocation/transfer/academic-assignment changes must immediately affect every read/send/list/count. |
| Read/unread and attention | Existing MessagingBadgeProvider counts case_threads/program_support/offices; shared pulse and body-free notice machinery exist. | Extend only for coordination and governance; per-person unread, sender exclusion, exact typed deep links and no duplicate domain counts. Opening a group must not mark it read for all staff. |
| Team handling responsibility | Applicant inquiry model has office/status/closed_by but no handler/assignee field in the inspected root; same-office staff may reply. | **Product decision:** keep office-owned queue only, or add lightweight named handling ownership with audited claim/release and collision rules. Recommend a visible “Handling: <person>” claim for busy applicant queues—not a required ticket-routing system for every chat. |
| Wrong-office questions | Existing office inquiry contract explicitly excludes reassignment/forward/reopen. | Define a safe assistance/handoff policy. Recommend separate linked internal coordination with only an explicitly reviewed safe summary; applicant transcript stays with its original office. No automatic whole-transcript forwarding or silent office transfer. |
| Close/reopen | Existing applicant inquiries are deliberately one-way open→closed; composer states no reopen. Governance already has open/read_only/closed. | Define per-type recovery rather than changing every domain to one status engine. Office topics need resolve/reopen decision. Applicant follow-up/reopen is a separately approved extension, not an accidental generic UI button. |
| Search and filtering | Existing collections have bounded, audience-scoped search/history. Governance list requires exact program/cycle/topic. | Find conversations using allowed subject/applicant reference/program/cycle/topic/status metadata across a clearly selected collection; preserve per-domain permitted fields and safe pagination. No default raw-body global search or hidden-record existence oracle. |
| Context entry points | Applicant/advising and program governance pages already own their discussions. | Messages must reuse canonical thread ID and protocol; source page opens the same existing thread or context-filtered list, and Open context returns to its exact permitted record/topic/revision. No creating empty duplicates on page opening. |
| FAQ/policy organization | FAQ editor repaired, but `/knowledge` still mixes FAQs and internal procedures; public policies separate. | Execute drafted sibling workspaces, Public/Internal policy tabs, server-enforced source class and full route/deep-link/Xiam/citation migration. Preserve public routes and old version/governance evidence. |
| Public-policy publication | Ordinary save and publish are separate typed commands. | Optional default-Off explicit Save and publish for authorized public-policy source/target; exact revision, replay, transaction and consent designation safeguards. No immediate FAQ/internal auto-approval. |
| Production/operations | Historical tests/private demos and public-host rendering are not universal production activation/privacy assurance. | Approved live-data audience/grants, cycle history/retention/hold ownership, abuse/rate rules, exact migration/backup/assets, monitoring of delivery failures and end-to-end paired ordinary actors. No guessed SLA, automatic purge or shared synthetic data. |
| Research alignment | Current Registrar items describe handoff information; academic items concern Guidance↔PH/Dean. Current30-item/3-group manuscript conflicts with38-item/4-role packet/task sources. | Researcher identifies governing instrument/task snapshot; map actual tested behavior without editing questionnaires/results to hide unavailable features. Engineering scope may expand prospectively with explicit requirement decisions. |

Primary inspected seams: `system/app/Models/Admission/ApplicantOfficeInquiry.php:18-46`; `Admission/Support/ApplicantOfficeInquiryAccess.php:168-262`; `Admission/Actions/ResolveApplicantOfficeInquiry.php:49-86`; `Components/Admission/OfficeInquiryWorkspace.svelte:635-636`; `Models/Admission/ProgramGovernanceThread.php:15-42`; `Admission/Queries/ProgramGovernanceDiscussionQuery.php:25-68,83-97`; `Support/Navigation/MessagingBadgeProvider.php:25-57`; existing inquiry and unified-messaging owner specs/HANDOFF. Wider mapped evidence is in EVIDENCE.md. “No handler field” describes the inspected inquiry root, not a claim that every possible staffing table was exhaustively audited.

## 3. Missing design for unified Program governance

The preceding draft preserved quota topics but did not yet specify the founder's later **central Program governance collection**. This is a material scope amendment, not just a sidebar link.

1. Add a read/discovery adapter over existing governance queries and GovernanceAuthorizer. It enumerates only permitted program/cycle/topic contexts, then bounded permitted threads; it must not load every thread and filter unauthorized rows in the browser.
2. Preserve existing program-governance IDs, storage and Actions. Typed collection/thread identity distinguishes governance IDs from numeric inquiry/case IDs; reject ambiguous selectors rather than opening another domain's same-numbered record.
3. Use the correct existing governance snapshot, paging, state and read-marker protocol; do not assume case observation tokens/cursors can be applied to another domain unchanged. Reuse presentation, not incompatible transport authority.
4. Show context metadata and Open context. A quota topic stays governed by the exact program/cycle Registrar grant; benchmark and advising topics keep their distinct actor rules. A revised benchmark link must not pretend the discussion is about whichever revision is latest now.
5. Add distinct governance unread/count/revision and notification projections without counting the same thread once from its original page and again from Messages. Staff read state is per user; a thread may be read but still operationally open.
6. Original pages keep contextual entry points; Messages continues existing discussions. When multiple subjects exist for one context, open a filtered discussion list. Starting a genuinely new subject is explicit; no automatic one-room-per-program/source and no data duplication.

## 4. Team support decisions—not silent scope expansion

These choices are needed for dependable daily handling, but the existing applicant inquiry contract intentionally excluded them. Record approval and new tests before implementing any change:

- **Handling ownership:** recommendation is optional claim/release on applicant inquiries, office retains accountability, named sender remains visible. Two staff claiming concurrently must not both be shown as sole handler. A handler being absent/deactivated must not strand a queue; define authorized release/reclaim. Do not apply this to every governance discussion unnecessarily.
- **Cross-office assistance:** recommend keeping an applicant inquiry's original office/audience, creating a separately authorized internal topic when needed. Sharing any applicant-authored material requires an explicit safe summary/authority rule; a generic “forward” can leak private content.
- **Follow-up after closure:** choose either a linked new inquiry or reasoned authorized reopening. Preserve one-way close until that explicit change is approved. A closed conversation must not lose its original attribution/history.
- **Cycle rollover:** decide historical read and continuing-work ownership for each audience. Do not assume current-office membership automatically authorizes every old-cycle topic, and do not silently hide unresolved work at rollover.

## 5. Minimum full-featured acceptance

The module is not complete merely because all four collections render. Require observable connected behavior:

1. An eligible public/applicant user finds a FAQ, starts an authorized office inquiry when needed, sees it after account claim where applicable, receives a real office reply, and retains readable closed history under approved lifecycle.
2. Authorized Registrar starts an operational topic; authorized Guidance replies; Registrar reopens the same persisted discussion, sees correct personal unread/read state and safe notification. An unauthorized applicant/academic/other-institution user cannot discover its subject/count/body.
3. Guidance and assigned PH/Dean continue an existing academic case from Messages and its applicant page; both entry points show the same history and preserve applicant-visible versus internal separation.
4. Eligible governance participants continue benchmark/quota/advising discussions from Messages and original topic pages using the same thread IDs. Registrar's explicit quota-only grant does not enable benchmarks, advising topics or quota mutation.
5. New-message arrival, repeated/lost send response, stale cursor/token, offline/reconnect, signout/account-switch, office transfer and grant revocation preserve exact-once writes and privacy. Reuse existing passed behavior where still valid; add regressions only for newly affected boundaries.
6. Sender labels/timezones, statuses, counts, page titles, route families, contextual links and mobile list/detail navigation are coherent. No duplicate notification, duplicate empty thread or browser-dependent audit timestamp is introduced.
7. Content separation/public-only save+publish preserves all existing source/revision/signature/consent history; verified backup and scoped migrations/assets precede authorized activation. Research documentation never claims unexercised functions.

## 6. Recommended delivery order

| Phase | Complete outcome | Dependency |
|---|---|---|
| 1 | Finish content separation and readable routes; preserve all current chat/publication callers. | Existing content draft approval and source-class/route trace. |
| 2 | Bring existing program-governance discussions into Messages, including context links and unread/counts. | New collection adapter spec; no new participant grants. |
| 3 | Add the missing Registrar↔Guidance topic-group conversations. | Explicit office participation/context/lifecycle/GF-21 decisions. |
| 4 | Add approved lightweight queue ownership, cross-office assistance and closed-inquiry recovery. | Separate applicant-support contract amendment; not mandatory generic chat features. |
| 5 | Public-policy Save and publish convenience. | Explicit immediate-publication decision, exact-version transaction/replay proof. Can run independently after Phase1. |
| 6 | Production eligibility, retained-history rules, cumulative ordinary-actor acceptance and controlled activation. | All relevant audience/privacy/operational gates; no simulation presented as production acceptance. |

Attachments, arbitrary staff DMs, typing indicators, voice/video, autonomous AI replies, automatic transcript summarization/forwarding, read receipts naming every recipient, SLA escalation and full-text global search are **not prerequisites** for this completion scope. Add only for an evidenced need and separate approval; do not inflate a bounded office feature into a chat platform.

## 7. Planning handoff

Next formal amendment must reconcile proposal/design/capability specs/tasks for (a) unified Program governance discovery/read/send/read-state adapter, (b) no-duplicate contextual entry points, (c) new office group boundaries, and (d) whichever support handling/recovery decisions are selected. The current four-capability proposal has not been silently rewritten by this assessment. Existing pending implementation tasks stay unchecked. No implementation or deployment authorization is inferred from the phrase “fully fledged.”

Verification in this assessment: strict owning OpenSpec validation passed. A disposable Compose PHP process with SQLite`:memory:`, absent config cache and invalid PostgreSQL fallback executed `artisan route:list --path=inquiries --except-vendor --json` successfully against the real application bootstrap. This confirms current route discovery only, not message behavior, production authorization or new feature delivery. No tests/builds, schema migration, seed or public business operation ran.

## 8. Resolution and later implementation status — 2026-10-24

The assessment above records the pre-implementation investigation. Its decision gates and recommended phases were resolved in `IMPLEMENTATION-CONTRACT.md`, the founder-approved GF-21 §10 amendment, and the current capability specifications/tasks; they no longer mean that office coordination, central governance Messages discovery, handling, linked follow-up or atomic policy publication is unapproved. The actual scoped implementation, private runtime/browser/PostgreSQL evidence, retained research gate, public schema/permission rollout, current asset blocker and outstanding public-acceptance limits are recorded in [`HANDOFF.md`](HANDOFF.md). The current 30-item/3-group versus38-item/4-role instrument mismatch remains a researcher-owned acceptance gate; no questionnaire, results, or manuscript claim was changed.
