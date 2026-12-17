# Context workspaces: current UI review and standalone lab brief

Status: PLANNING / SYNTHETIC DESIGN DRAFT ONLY. No production implementation approval, runtime readiness, institutional validation, credentials or completed verification is asserted. Source inspection only; no tests, builds, lint, formatter or browser gate run in this review.

## 1. Evidence and authority

Read `docs/GREENFIELD-MASTER-REFERENCE.md`, `docs/project-context.md`, incumbent `docs/ui-design-lab.html`, `system/resources/js/Components/Admission/CaseConversation.svelte`, `system/resources/js/Components/Admission/OfficeInquiryWorkspace.svelte`, `system/resources/js/Components/admission-support/GovernanceDiscussionPanel.svelte`, `system/resources/js/Pages/Setup/Programs/Hub.svelte`, `system/resources/js/Pages/Setup/Quotas.svelte`, `system/resources/js/Pages/Applicant/AdmissionSupport.svelte`, and caller import references in staff/applicant Inquiries pages and TabFmStudio. Legacy evidence: `legacy_codebase/application/resources/js/Pages/Admin/Courses/Index.svelte`, `Admin/Institution/Index.svelte`, `Admin/Setup/Index.svelte`, `Applications/Show.svelte`, and `docs/legacy-reference/04-ui-ux-observed-baseline.md`.

Planning authority is selected per work item, not globally: `dean-program-head-tabfm-governance` for program quota/governance semantics; `case-messaging-reliability-and-applicant-replies` for case-message protocol; `applicant-office-inquiries-and-xiam-handoff` for office inquiries; `shared-public-communications` for program public details/announcements/policies. `action-core-authority-realignment` owns inventory/sequence only. Institution/department navigation reorganization needs a matching traced change/story/page-state contract before production edits; the lab does not supply that authority.

Legacy disposition: PRESERVE institution profile/personnel identity, familiar course/program list-first presentation, explicit list activation, separate Create/Edit pages, breadcrumbs, and staff academic-year/semester vocabulary. REWRITE scope/authz/state/concurrency when subsequently authorized. Target hierarchy is an explicitly requested new grouping, not an observed legacy department tree. Legacy Courses list uses code/name/status, table/card alternatives, and Plus/Pencil/Pause/Play icons. Legacy Setup names Programs & Courses with BookOpen and Institution with Building2. Do not copy legacy role middleware or deletion behavior as authority.

## 2. Current versus target

|Surface|Observed current UI|Proposed target / limitation|
|---|---|---|
|Institution and programs|Legacy Institution is profile/personnel; legacy Courses is list-first. Current Program Hub breadcrumbs are Setup > Programs > program Hub; no institution/department breadcrumb in this page.|Institution > Departments > department program overview > selected program. Keep a scoped cross-program overview as a peer entry. People are participants/assignments, not the primary context tree.|
|Program hub|Overview & description, Quota governance, Announcements, Policies, Benchmarks / TabFM tabs. Program overview shows department and major codes. Benchmark tab is a summary linking Studio.|Preserve these recognizable tabs. Quota tab owns the only capacity editor and adjacent Discussion/History views. Advising documents remain distinct versioned documents in their existing domain, not chat messages.|
|Quotas|Cross-program table PLUS local selected-program editor PLUS Discussion/Changes side panel; mobile Quota/Discussion/Changes controls. Both this page and Hub post to setup.quotas.store.|Cross-program overview is read-only comparison (capacity, committed, remaining, over-capacity, not-set), with Open program quota carrying exact program/cycle/tab. No duplicate save surface.|
|Quota history|Quotas labels supplied recent changes, up to 8; Hub renders supplied changes.|Label Recent changes; do not imply full immutable history pagination exists. Target older-history navigation remains HOLD until API contract exists.|
|Registrar quota grants|Quotas alone has issue/revoke controls for one named recipient + program + cycle grant, bundling quota-fact/history read with quota-discussion read/send; reason and expected version are required and grant lineage is appended.|Preserve this bundled grant lifecycle in the canonical authorized quota workspace (access section), or explicitly retain a management entry. Recheck the named recipient’s current grant on read/send/replay. It does not authorize capacity edits, applicant data, benchmark or advising access.|
|Case conversation component|CaseConversation has left-other/right-self bubbles, sender/timestamp, status, refresh, older messages, new-message jump, inline composer, unknown-send controls.|Use this visual language for target conversation threads; do not call it already integrated everywhere. Import tracing finds it mounted through OfficeInquiryWorkspace only in the inspected tree.|
|Applicant support page|Applicant/AdmissionSupport renders static thread cards/all-left text plus access-history table; no CaseConversation import/reply composer.|Keep privacy/access-history as a separate document/history area. The requested office-only applicant Conversations grouping is a target; existing assigned-program support visibility cannot be removed without explicit disposition/contract.|
|Program governance discussion|Staff-only program/cycle/topic list; subjects searchable; all-left separator-based message rows; manual refresh/read acknowledgement; subject-only root then a separate reply; thread status controls.|Thread/inbox presentation, visible Staff only audience, inline subject + first message creation. This changes interaction and requires atomic governance create contract; current open API is subject-only. Preserve independent send/read/state powers.|
|Office inquiries|Index/detail pages through shared component; New inquiry opens modal, then review exact office/subject/body before send; resolve also modal; synthetic-only banner.|Applicant office list/detail with inline new-inquiry composer, not CRUD modal. Keep explicit office/audience/exact-message review and own-case context. No program/department/governance lanes appear in applicant view.|
|Staff applicant context|Separate case and office protocols, not a proven single generic inbox.|One applicant-focused Conversations presentation with visibly separate Staff only and With applicant lanes, each showing only eligible thread types and their real audience. No audience-switch on an existing thread.|

## 3. Actual chat style and meaningful differences

CaseConversation (render block, approximately lines 1670–1970) is a restrained institutional bubble chat: own messages right with primary/10 background and primary/25 border; other messages left with muted/40 background; rounded-lg; sender name, You marker, timestamp; preserved whitespace/long-word wrapping; bounded scroll region; 92% message width on narrow screens, 80% above small breakpoint. Composer is inline, four rows, 4,000-character limit; Enter adds newline and Ctrl/Command+Enter sends. Buttons have min-height 44px. It polls every 5 seconds while eligible/visible, pages older, does not force readers from older history, and holds an uncertain captured send identity.

GovernanceDiscussionPanel is not that bubble UI: all senders are left-aligned in border-bottom rows; subject/empty-root state; max-height transcript; explicit Refresh, subject search, paginated list, Load older messages, Mark displayed messages read/Acknowledge empty discussion. Reply limit is 8,000 characters. No automatic poll loop is present. Open/read/send/state use governanceRequest and governance receipts rather than signed case-observation sequence protocol. Reuse visual affordances, not pretend one server conversation service already exists.

OfficeInquiryWorkspace uses CaseConversation for detail, but creation/review and resolution remain modal. Applicant AdmissionSupport uses static cards instead. Xiam/legacy AI chat is not evidence for staff office eligibility or chat data models.

## 4. Concrete target grouping and flows

```text
Institution
  +-- Departments
  |     +-- Department overview (authorized program list)
  |           +-- Program overview
  |                 +-- Overview / public details
  |                 +-- Quota [academic year + semester]
  |                 |     +-- Capacity editor (authorized only)
  |                 |     +-- Staff-only discussion -> thread -> reply
  |                 |     +-- Recent changes
  |                 |     +-- Registrar access (authorized management only)
  |                 +-- Announcements
  |                 +-- Policies
  |                 +-- Benchmarks -> existing Studio
  +-- Cross-program quota overview
        +-- Open program quota -> SAME Program > Quota context
```

```text
Staff > Applicant record > Conversations
  +-- Staff only -> eligible internal threads -> transcript / inline reply
  +-- With applicant -> eligible applicant-visible threads -> transcript / reply
  +-- New thread -> fixed eligible lane/context + subject + FIRST MESSAGE
                     -> explicit audience / exact content -> confirmed thread

Applicant > Office inquiries
  +-- Registrar / Guidance eligible inquiry list -> transcript / inline reply
  +-- New inquiry -> eligible office + subject + FIRST MESSAGE -> explicit send
  +-- NO staff-only, governance, department or benchmark transcript

Mobile thread -> Back -> same lane/filter/scroll list
Program quota -> Discussion -> thread -> Back -> same quota discussion list
```

Do not infer role powers from labels: show edit/reply/state/access actions only from freshly scoped capability projections. Guidance cannot be advertised as creating applicant-support case threads: backend reviewer traced an explicit denial in OpenApplicantSupportConversation. Assigned program actors have a separate permitted initiation path. Office inquiries are local/testing + explicit DemoActor only, not a general production messaging rollout. The synthetic staff preview must declare its actor office and filter inquiry list/read/send by matching destination; a Guidance preview must not expose Registrar-destined inquiries (use a separately labeled Registrar preview if needed). This is a lab fidelity rule, not authorization evidence; the synthetic actor switch is never auth evidence.

## 5. Inline composer, state and isolation contract

- New thread is not an empty subject record followed by a second screen. Show fixed context/audience, subject and first-message textarea together inside the workspace; explicit audience text stays beside Send. Creation occurs only after send confirmation. Governance atomic subject+first-message is HOLD: current open action creates empty root and separate send. Case/office actions already capture subject+body according to backend review; retain their distinct limits and eligibility.
- Draft key includes actor/principal, institution, context kind, program+academic-cycle OR applicant-attempt, lane/topic, thread ID; new-thread drafts additionally key eligible office/creation target. In-memory only; do not share between Staff only/With applicant, topics, programs, cycles, applicants or actors. Switching threads may restore only their matching draft; actor/attempt switch and revoked access erase protected state. No localStorage or Xiam text forwarding.
- Current CaseConversation already isolates same-component drafts by principal+attempt+thread, clears on principal/attempt changes, and clears on unmount. Do not promise cross-route persistence. Governance body/pending are shared across openHistory changes inside one scope, while scope changes reset and keyed caller remounts discard drafts; target isolation is not current capability.
- Open/empty: distinguish no threads from no messages and from no eligible office/scope. Show a creation CTA only when permitted. Loading does not show a fake empty-success state.
- Read-only/closed: retain eligible history and meaningful status; hide/disable send with reason. Closed history is not public or perpetually accessible after assignment/scope loss. Reopen control exists only for governance state capability; do not invent office reopen.
- Revoked/denied: cancel current work, clear transcript/draft/pending/protected list data, remove composer, show Conversation no longer available. Fresh scope may return different eligible contexts; no stale protected history remains behind a visual overlay.
- Refresh/transcript error: label stale retained messages explicitly; do not convert a transport failure into No messages. Provide Refresh/Retry fetch without automatically sending.
- Validation: keep editable unsubmitted draft and identify fields. If already captured for send, preserve exact text/identity until explicit abandonment; distinguish validation from uncertain commit.
- Sending: freeze exact captured text, target and identity. Outcome unknown: show Message may already be saved, Retry same message reuses exact captured request, no new identity/content until explicit abandonment. Abandon stops retries, cannot undo committed content. Refresh truth is available; no optimistic durable-success claim.
- Mobile: list and thread are separate views; persistent visible Back returns the exact lane/topic/filter and preserves only correctly scoped drafts. Display current program/cycle or applicant/office and audience above transcript; composer and Back remain reachable with virtual keyboard. Wide tables scroll within their own region, not the viewport. 44px actions, keyboard focus, wrap long subject/name/message, no hover-only access.

## 6. Standalone lab placement, identity and acceptance

Placement: `docs/context-workspaces-ui-lab.html`, separate from incumbent `docs/ui-design-lab.html`. Main app/runtime stays untouched. Incumbent lab top app bar already contains a Catalog link around lines 461–463; add one peer anchor only, `href="./context-workspaces-ui-lab.html#institution-workspace"`, labelled Context workspaces · Draft. Use stable `id="context-workspaces-lab-link"`. Optionally the existing left sidebar can link to the same standalone artifact, but do not transplant/rewrite the enormous incumbent lab. Standalone back-link is `./ui-design-lab.html#context-workspaces-lab-link`.

New lab is Operate-mode interactive design: pinned notice Synthetic fixtures · in-memory only · not connected to production; named applicant/program data and every count/history row must be clearly synthetic. Reset clears only page memory. No credentials, database reset/seeding instructions, production fetch/form targets, session/auth simulation claims, actual notifications, attachments, search engines, presence, delivery ticks or fake readiness.

Visual authority is actual incumbent lab, not conflicting historical slate/bento prose. Preserve N monogram; pine dark/light warm-paper tokens; Inter active font, IBM Plex Mono for codes; sharp institutional baseline (8px cards, 6px inputs/actions), subtle borders, familiar outlined institutional icons. Observed token values: dark background `150 25% 6%`, foreground `145 20% 92%`, card `150 20% 9%`, primary `150 75% 40%`; light background `40 20% 97%`, foreground `150 30% 14%`, card white, primary `150 65% 32%`. Retain Building2/BookOpen/Users/Megaphone/Settings2/BarChart3/MessageSquareText/History semantics; no RPG icons, progress rewards or macro lifecycle strip. The new lab should include theme toggle with source-aligned tokens, not a replacement brand.

Acceptance interactions for founder review (not production gates): (1) enter institution, select department, select program, use five familiar program tabs; (2) compare cross-program quotas and open exact program/cycle quota tab, with no editor in overview; (3) change only synthetic quota, observe synthetic recent-change record in canonical workspace; (4) use shared program quota Discussion/History areas and Back; (5) switch Staff only vs With applicant, with clearly different audience and isolated drafts; (6) applicant mode exposes only office inquiries, never staff lane data; (7) start inline subject+first-message thread, cancel without creating empty row, confirm send adds synthetic thread/message together; (8) state controls demonstrate empty, loading, error/stale, read-only/closed, revoked, sending and unknown-send; unknown retry does not duplicate synthetic message; (9) type in thread A, switch B, verify no draft leak, return A and recover only A's draft; actor/attempt switch/revoke clears it; (10) narrow mobile thread Back restores exact list/lane/context and keyboard-accessible controls. Synthetic state toggles must be labelled Scenario, not powers granted to real roles.

## 7. Holds before implementation

1. Institution/department navigation requires matching legacy disposition, FR/BR/story/page-state/OpenSpec trace; the lab itself cannot approve it.
2. Governance atomic first-message creation, payload-bound retry/revocation state and per-thread draft isolation require explicit contract and tests, not only CSS changes.
3. Quota save currently lacks expected-version/idempotency/lock-reload protection per backend review. Show this as current limitation; canonical UI does not silently solve concurrency.
4. Canonical quota route must carry cycle and tab. Current Hub hardcodes activeTab='overview', ignores Quotas' `?tab=quotas`, and lists active cycles only. Historical contexts/deep-link support are not shipped.
5. Do not remove current Registrar grant management or existing applicant program-support access/history when grouping workspaces. Office-only applicant navigation needs explicit disposition for the incumbent support page.
6. CaseConversation reliable component currently has only office-workspace imports in inspected frontend tree; trace actual case callers before claiming reliable bubble/reply UI is live for every case type.
7. Full history, attachments, participant addition, presence, read receipts, unread inbox aggregation and general office availability were not established by this review; exclude or mark HOLD rather than fabricate.

The source review itself exercised no verification. Parent-reported local synthetic-lab browser smoke and its exact scope/limits are recorded in the [plan evidence ledger](context-workspaces-plan-and-handoff.md#9-status-and-evidence-ledger). LabContractReview and PlanCoverageReview findings remain pending until `LabReviewCorrections` reports completion and the parent confirms the fixes; production changes remain outside this cut.
