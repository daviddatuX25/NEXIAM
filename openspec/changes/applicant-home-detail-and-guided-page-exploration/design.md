## Context

Status: implementation authorized by founder2026-10-21 (“take over … go”), including concise Release Day copy, with explicit preservation of parallel staff work. This change is the single owner for the connected applicant presentation/policy cut and shared first-page walkthrough integration. Existing domain owners retain unrelated rules and historical evidence. No shared/public deployment or data operation is authorized.

Read `proposal.md`, all three specifications, and the evidence/acceptance sections below together. Authority remains founder decisions → master roadmap → GF contracts → this OpenSpec → tests → legacy evidence.

### Confirmed design locks

1. Preserve the existing applicant Home composition, progress line, phase grouping and status vocabulary. Founder amendment2026-10-24 exposes Release Day Scheduling as a separate step before Release Day; all other composition remains. No inserted next-step section/hero, new dashboard or duplicate overall progress.
2. Desktop: approximately 30% Home list / 70% selected detail. Home is the real existing Home, not a replacement sidebar menu.
3. Mobile: retain the institutional branded header. No `‹ Home / Release Day` header, redundant Home breadcrumb or replacement top navigation. Keep the detail heading in content and its document title.
4. Remove applicant sidebar/hamburger workflow navigation. Mobile dock: Home / existing QR Pass / Tools. Tools: Wayfinder, Xiam Chat, FAQs & Office Inquiry; three-part icon with readable Tools label. Keep contextual venue/office actions.
5. Recorded successful Release Day decision needs a clear local ending. Do not conflate it with result delivery, academic resolution, final clearance or external enrollment.
6. Supplemental program acknowledgement is optional, helpful and nonblocking. Program plans can change outside the normal route; distinguish intention/report from official state without fragmenting this into new Home milestones.
7. Registrar handoff follows current recorded applicant-safe instructions, not an unconditional proceed/wait rule.
8. Department office is the appearance destination; do not require individual head-room mapping.
9. Xiam automatically introduces pages on first exploration across all authorized workspaces, remembers progress/skip/completion and supports replay. This is not applicant-only or manual-help-only.

## Goals / Non-Goals

**Goals:** coherent Home/detail navigation; recognizable existing layout; truthful release/clearance endings; no optional hidden blocker; contextual location help; consistent first-page introductions; full journey/use-case traceability and measurable desktop/mobile acceptance.

**Non-goals:** redesigning Home or staff shells; changing scoring/result disclosure, scheduling, MFA or GF-21 grants; external enrollment tracking; AI-driven domain decisions; assumed physical-paper policies; new dependencies; shared/public data manipulation or deployment during planning.

## Decisions

### 1. Reuse Home and detail bodies, not nested shells

Extract reusable presentation bodies only where needed from `Portal.svelte` and existing details; keep one `ApplicantLayout` and one current server-owned projection per responsibility. Prefer existing Inertia canonical routes with shared layout context over a new parallel detail API or loading whole pages in iframes. Exact layout composition must follow the installed Svelte/Inertia lifecycle rather than assume React APIs.

Canonical Home and detail URLs remain reloadable and linkable. Direct detail entry selects the corresponding Home milestone where applicable; nonmilestone utilities/results/program plans retain their parent context without inventing a new milestone. Browser history restores selection. Preserve left scroll and detail scroll independently where useful; returning Home on mobile restores the prior Home position. Guard existing unsaved forms before leaving. Do not fetch all hidden detail data merely to keep the left pane visible.

At wide widths use a responsive two-column grid near 30/70 with readable minimums, not a draggable splitter or fixed ratio at every viewport. Below the measured readable threshold, show one pane. Respect current Home node shapes, colors, typography, grouping and relationships, while allowing width adaptation; no unrelated restyling. Exactly one visible selected detail, with selection distinct from completed/current domain status.

Recommended default: `/applicant/portal` keeps the Home identity and existing current-milestone semantics; show its relevant detail at desktop only when the authoritative route/projection supports that destination. Do not count automatically mounted detail as a second explored page or launch two tours. A direct detail route or deliberate selection makes that detail the walkthrough subject.

### 2. Keep mobile brand and existing QR; change only requested navigation

Remove hamburger/sidebar and their desktop offset. Retain institution logo/name, bell and appropriate existing preferences/account controls; keep sign-out accessible after removing its sidebar location. Detail headings are inside main content, not substitutes for branding. Bottom dock remains safe-area aware with existing center QR behavior, printing/download and dialog recovery.

Tools uses the existing utility implementations and their dispatch events; no duplicate chat/map/FAQ engines. A destination migration inventory must place every authorized old sidebar item: workflow items on Home; Results and Program plans in applicable detail/Home links; messages/inquiries and access history in existing secondary Home/account surfaces; public policy/announcements remain discoverable through appropriate existing links. This inventory is a pre-code gate, not permission to drop less prominent routes or turn Tools into another menu of everything.

Desktop utility access must not depend on a hidden mobile dock or the Xiam chat panel mounting. Contextual Find venue/office opens the resolved destination directly. No invented appointment or navigation permissions.

### 3. Outcome presentation is a projection, not a second workflow

Enrich existing own-scope projections with authorized safe facts only. Reuse clearance checker truth and effective follow-up outcomes; do not calculate business readiness in Svelte or in tour copy.

| Condition | Detail emphasis | Instruction boundary |
|---|---|---|
| Assigned/tentative or published appointment | Actual appointment status/time/place | Preserve current booking/switch/publication rules |
| Online released results | Available exact result | No attendance gate added |
| Qualifying completed Release Day decision | Your Release Day is complete | Does not assert admission approval, clearance or PDF delivery |
| Required review pending, no appearance request | Your program review is underway | No invented visit or repeat booking |
| Effective appearance requested | Visit the named department office | Show recorded purpose/timing and location when configured |
| Current PDF issuance pending/failing | Preparing / truthful delivery recovery | Do not expose unissued scores or call it ready |
| Submitted documents not yet checked | Awaiting Registrar verification | No resubmission task without a request |
| Effective correction request | Requested items and safe instructions | No private remarks or unrelated resubmission |
| All prerequisites ready, not confirmed | Ready for Registrar confirmation | Not final completion |
| Current clearance confirmed | Admission processing complete | Recorded external handoff instructions; never Enrolled |
| Clearance reopened or evidence changed | Current correction/state explanation | Prior completion remains history, not current truth |

Multiple facts can coexist: e.g. review pending plus result available. Show the most relevant recorded instruction within existing detail content while retaining independent facts. Never replace the preserved Home composition with this matrix as new cards. A decline for one target does not imply every alternate program is denied; a valid successor remains governed by ordinary selection/follow-up rules.

Missing Registrar instruction reads as pending/no next-step instruction recorded. Do not invent a notification, service-level promise, office visit or eligibility claim. Home summary, details, notifications/help validity and Xiam context must agree on the same current evidence generation.

### 4. Optional program plans, bounded official change

Use one secondary `Your program plans` interaction: recorded program + optional `Still my plan` / `Something changed`. The latter distinguishes considering another program, chose another program, already enrolled in another program and need help deciding. Keep the interaction contextual, not a mandatory progress node or tour task. Final microcopy must preserve optionality and the distinction between plans and verified records.

Preserve the existing nonblocking readiness behavior: `AdmissionClearanceReadiness::evaluate` accepts a current nonterminal selection without a separate acknowledgement check, and `ProgramSelection::NON_TERMINAL_STATUSES` includes pending acknowledgement. Reconcile the older contradictory spec; inspect all remaining action/projection consumers and remove a gate only if one is actually found. Preserve an effective permitted selected/default program and all independent capacity, required-referral, result, document and confirmation rules. Do not relabel old defaults as applicant consent or delete old acknowledgement history. Do not rewrite a working checker merely to match a stale planning assumption.

Conservative recommended reporting seam: reuse the existing applicant office/support inquiry as an explicit editable unsent update where current thread/scope policy permits. Do not add a second program-report aggregate without a demonstrated gap. The user must review and send; delivery status follows existing receipts. Official changes continue through the existing authorized choice/transfer action; reports never automatically update program, quota, clearance or external enrollment. Post-clearance changes use existing correction/reopening rules. Recipient office, allowed fields and post-clearance availability must be traced and recorded before this write path is enabled; see gates below.

### 5. Resolve a department destination, not a person

Use program → responsible department → configured office/space mapping after verifying the real schema. No string-matching staff names or inferred rooms. If the relation is absent or ambiguous, record the missing relationship and implement an explicit scoped configuration only after its ownership/cardinality are settled. Keep existing room/space wayfinding, entrance photo, textual fallback, optional geolocation and zero-tracking privacy contract. A digital review without an appearance request does not gain a Find office task simply because a location exists.

### 6. One shared first-exploration coordinator

Reuse `XiamNpcDialog`, existing tour definitions, persona and action restrictions. Add shared launch/progress coordination instead of per-page cookie snippets or a second engine. Walkthrough is deterministic page guidance and must work without an LLM/provider connection; optional Ask AI remains separately gated by existing Xiam session rules.

Separate stable page identity/revision from existing per-entity/state freshness/instance identity. Route record IDs, search filters, current applicant status and content hashes do not create repeated introductory visits. A materially changed introduction can intentionally bump its semantic revision, not every build. Scope authenticated progress to the actual account and applicable institution/workspace, never a client-supplied actor identity.

Recommended persistence: minimal account-owned page/revision/disposition/cursor rows exposed through current authenticated session scope; bounded browser cache for immediate duplicate suppression, anonymous first-use fallback and transient network failure. No applicant data, chat text or authorization flags in storage. Unique identity and monotonic terminal disposition prevent late cursor updates from undoing completed/skipped state. Replay starts a playback session without clearing remembered completion. Migration is additive; do not copy an anonymous browser's completed tours onto a newly authenticated account.

First exploration launches only after the page's authorized body is usable. Queue behind active authentication, required MFA, unsaved-action dialogs, camera tasks or other blocking overlays; do not steal focus or submit an action. Only one tour can run. Safe targets can arrive asynchronously; invalid/hidden targets cause a truthful fallback or deferral, never spotlight unrelated content. Navigation cancels old playback and stale writes cannot target the new account/page. Explicit Skip/close must have documented non-repeating disposition; interrupted playback resumes without first-step loops.

Preserve keyboard operation, focus return, Escape, complete text access and reduced motion. Auto-launch is not permission to force animation, sound, sensor permission, a chat request or a provider data transfer. Mandatory page instructions remain outside the tour.

### 7. Inventory all human page families, not just existing tour keys

Generate a route → rendered page → shell → tour → persona/authority/targets → revision → readiness mapping before implementation. Include applicant, Registrar, Guidance/Test Administrator, PH/Dean, HR/Admin/other mounted workspaces and public pages. Classify redirects, downloads, APIs, security challenges, dialogs and protected camera/task surfaces explicitly; do not treat every URL as an independent tour or hide uncovered human pages under an exclusion.

Existing tours are reuse evidence, not proof of complete coverage. Each uncovered page needs real page-specific introduction content and observed valid targets; a generic shell tour is not a silent substitute. Security/task-sensitive pages get an approved safe inline/deferred introduction where blocking autoplay would disrupt their task. Final coverage inventory and behavior for gated pages are required before claiming all-workspace delivery.

## Evidence and Legacy Disposition

| Evidence | Current fact / disposition | Target responsibility |
|---|---|---|
| `system/resources/js/Pages/Applicant/Portal.svelte:43-69` | Current source groups release scheduling/encounter into Release of Results and numbers six Home milestones; PRESERVE current composition, not obsolete seven-card prose | Home/detail presentation |
| `system/resources/js/Pages/Applicant/ApplicantLayout.svelte:358-429` | Existing brand on mobile; desktop offset/sidebar and breadcrumbs; PRESERVE brand, REWRITE requested shell navigation only | Single shared shell |
| Same file `:432-514` | Wayfinder / QR / Help & AI; help has Xiam Chat + FAQs & Office Inquiry | Home / QR / three-entry Tools |
| `system/resources/js/Pages/Applicant/ReleaseDay.svelte:29-35,73-170` | Appointment/completion/result/program links already separated; REWRITE emphasis and enrich current safe outcomes | Existing release projection/detail |
| `legacy_codebase/application/resources/js/Pages/Portal/Dashboard.svelte:119-141` | Explicit assigned date/time/room/building; PRESERVE useful appointment facts | Schedule/release details |
| `openspec/changes/2026-08-15-applicant-portal-interface/design.md` | Historical shell/seven-step detail inventory; current source grouping wins for preservation under new founder direction | Prospectively supersede sidebar and conflicting Home-count requirements only |
| `openspec/changes/admission-clearance-boundary-and-workflow-cohesion/specs/admission-clearance-endpoint/spec.md` versus `system/app/Admission/Support/AdmissionClearanceReadiness.php:24-74` and `AttemptProgramFacts.php:51-57` | Older spec says acknowledgement blocks; current evaluator accepts pending-acknowledgement selection without a separate acknowledgement check. RECONCILE stale contract and preserve working behavior; inspect other consumers before changes | No speculative checker rewrite |
| `openspec/changes/setup-spaces-spatial-coordinates-and-wayfinding/design.md:26-36` | GPS client-only, voluntary, manual/photo fallback; PRESERVE | Department destination adapter |
| `system/database/migrations/2026_10_04_020000_create_departments_and_link_to_programs.php:11-25` | Program → department exists; department creation has no office/room FK. Scout found no later linkage. Define explicit department-office mapping before automatic destination resolution | Named schema/configuration gap |
| `system/app/Http/Controllers/Applicant/ApplicantReleaseDayController.php:72-79` | Refer/defer emits one generic follow-up sentence rather than effective review/appearance distinction. REWRITE safe outcome projection | Do not infer appearance from decision type |
| `legacy_codebase/application/resources/js/Layouts/PortalLayout.svelte:60-127` | Legacy brand/user/bell/theme/logout header; no corresponding workflow sidebar. PRESERVE useful brand/header shape while applying founder split-view direction | Legacy disposition |
| `system/resources/js/Components/kit/Walkthrough/XiamNpcDialog.svelte:35-51,88-115` | Existing stateful tour playback and separate Ask AI availability; REUSE engine, separate first-use identity | Shared coordinator/progress |
| `system/resources/js/lib/walkthrough/preferences.ts:1-34` | Existing explored state is browser-local `nexiam:walkthrough:v1:<tour>:r<revision>`, no actor/workspace scope; REWRITE first-use persistence, do not adopt old flags as account completion | Progress migration |
| `system/resources/js/Components/kit/Walkthrough/TourTriggerGlyph.svelte:16-31` | Manual trigger marks explored before playback, and every mounted glyph listens to the same untargeted open event; REWRITE completion semantics and targeted launch arbitration | One active introduction |
| `system/resources/js/lib/walkthrough/manifest.ts:341-344` | Exact static route matcher exists; parameterized detail routes need explicit page-family identity | Registry, not raw URL keys |
| `system/resources/js/Components/ApplicationRoot.svelte:1-61` | Shared mounted root already guards staff generation and mounts XiamDock; REUSE as a coordination seam without weakening generation fencing | Cross-workspace coordinator |
| `docs/planning/COORDINATED-USE-CASE-FLOWS.md:15-80` | Independent dimensions and evidence checkpoints; acknowledgement downstream contract needs reconciliation, not historical capture rewrite | Journey updates and evidence |

Requirements baseline: FR-030 own-applicant access; REQ-VS-003 own scope, 018/031 responsive usable journeys, 022 released results, 023 notification consistency, 027 authorized navigation, 028/030 evidenced commands, 029 accessible alternatives; BR-026 external-enrollment boundary; GF-20 communications, GF-21 authorization, GF-22 state/accessibility, GF-23 evidence. Exact new story/trace rows must be bound in the implementation gate, not invented FR IDs.

### Founder amendment: walkthrough playback preference (2026-10-23)

Founder selected **Auto / Always / Off** after distinguishing first-visit enablement from forced repeat guidance. This amends only automatic launch policy; authentication, permissions, provider access and domain state are unchanged.

Trace: legacy `resources/js/Layouts/PortalLayout.svelte:60-127` exposes header theme controls but no walkthrough override; disposition **REUSE** the greenfield shared `PreferencesMenu.svelte` surface and coordinator, not a new page or per-tour implementation. Requirements: REQ-VS-018/029/031 and GF-22 accessibility/state; story: as a user, choose whether automatic Xiam introductions follow remembered progress, repeat on eligible visits, or never interrupt. Given/When/Then acceptance is in `remembered-page-walkthroughs`' explicit playback preference scenarios and tasks 8.1–8.3.

Page/state contract: existing Display & Accessibility popover, three pressed-state buttons and mode-specific explanation; immediate local change, no server loading/permission grant or domain audit. Scope derives only from the coordinator's existing server envelope; save one browser-local enum per scope, with session-memory recovery if storage fails. Not a cross-device account setting. No transaction, domain idempotency key or after-commit effect is needed; repeat selections are idempotent. Reversal selects Auto without clearing terminal progress. Existing manual guide buttons remain available, including in Off.

Always bypasses only terminal-progress suppression, not safety or route eligibility, and retains once-per-semantic-visit arbitration. Root launch generation includes mode so stale delayed starts are rechecked; cross-tab storage events refresh the shared policy. Verification targets: coordinator mode/terminal/scope/storage behavioral cases, mounted preference interaction, and private compiled applicant desktop/mobile selection/reload/revisit/manual replay. Existing seeded scenarios/logins remain sufficient; no seed or schema change.

### Walkthrough source findings

The bounded read-only walkthrough investigation found23 registered tour definitions:21 using the NPC dialog, one specialized import guide, and one exam-materials definition not passed into its page header. These are source-inventory findings, not runtime coverage proof or a count of all human pages. Missing applicant introductions include Release Day, results, clearance, exam-day, correction, support and access-history; other staff/setup/academic/public families also need explicit coverage.

`XiamNpcDialog` is currently a centered modal: declared tour targets are not used to spotlight or position against DOM elements. Reuse that presentation; this request does not authorize building a new spotlight engine. Target readiness means instructions correspond to actual available controls. The specialized import guide does interact with DOM targets and needs explicit coordination rather than a duplicate modal.

Existing first-use memory only changes the glyph's explored appearance; it does not automatically launch a tour, record cursor/completed/skipped distinctions or synchronize accounts/devices. The shared untargeted `nexiam:open-xiam-tour` event can reach multiple mounted glyphs; desktop Home plus detail must not broadcast-launch both. Use one selected page registration rather than merely emit the old event globally.

Current dialog focus trapping/Escape can be reused, but close does not restore prior focus and its typewriter interval does not honor reduced motion. Those become acceptance fixes for automatic presentation; no new arrow-key convention is required. Keep provider-independent playback and separately gated Ask AI behavior.

### Founder amendment: Show Me as the default presentation

**Approved for implementation.** This supersedes the centered-modal-only presentation decision above for the shared player. It does not authorize release, new page coverage, or changes to guide eligibility. Read mode retains the centered avatar, typewriter, and guide controls; Show Me uses the same avatar, playback state, and text in a compact dock.

- **One player and one launch policy.** Keep `XiamNpcDialog`, the resolver, coordinator, and stored progress contract. Show Me opens by default for eligible launches and manual replay; Read mode is an in-guide control, not a new preference. Switching retains the current step, choices, and cursor. No automatic replay or revision bump merely for changing presentation.
- **One authoring path.** `page-guides.ts` owns the stable page binding; the guide definition owns its step titles, text, and semantic target IDs. Bind the displayed page title separately from the stable page/tour ID. Keep page-state predicates based on existing authorized page facts, not DOM inference; keep ordinary copy edits in Git. Do not add a separate spotlight registry.
- **Resolve the right target before drawing.** Scope lookup to the active page or selected detail pane; only spotlight a unique, rendered, permitted anchor. The page owner supplies a stable `data-tour` on a specific control or a safe summary. Unreviewed markers, repeated rows, credentials, QR payloads, and controls behind protected tasks do not get spotlighted. Missing or stale targets clear the spotlight immediately; keep truthful text and usable navigation. Preserve the embedded import guide and do not compete with active camera, MFA, confirmation, or unsaved-work surfaces.
- **Fit the actual viewport.** Use the existing portal for a viewport-fixed panel and a separate noninteractive spotlight mask. Scroll a valid target into view on a deliberate step change when necessary, then measure target and panel against the available viewport and safe areas. Prefer bottom, then top; if neither fits, reserve footer space in the active scroll surface. If that still cannot expose a useful target, use the readable non-targeted view. Re-measure on relevant scroll/resize/layout changes without repeatedly dragging the user's scroll position. Keep focus stable when the panel moves. Use reduced-motion-safe behavior.
- **Optional narration.** The same user-started playback control works in both views for vetted guide text only, not live page values. Keep text complete with audio unavailable or off; stop speech on step change, close, or interruption. Do not send page context to a speech or AI service. Use the matching installed local voice when available; a missing voice does not block the tour. Reviewed Filipino copy can use the same guide model without changing page identity.
- **Integration baseline.** Branch the implementation from `acee1e95` (`fix/xiam-walkthrough-audit`, local audit worktree). It includes `8c07ec3c`, the state-aware two-choice ICAT Apply guide. Preserve that behavior and the other changes already on the base; do not start from the older integration snapshot. Recheck target evidence on that pinned source before promoting any marker beyond the pilot.

## Journey and Verification Contract

Maintain one same-applicant ordinary journey plus bounded divergence/rejoin scenarios, not a combinatorial rewrite or splice of unrelated people. Update the existing coordinated-use-case catalogue and reconciliation doc with stable new references to this change; preserve old UC IDs and dated evidence.

1. Home → schedule → examination → release appointment → completed decision → recorded Registrar instruction → async verification → current confirmation.
2. Release review pending without requested appearance → request appearance → department destination → resolved → ordinary Registrar handoff.
3. Result processing/delivery lags decision; online result available independently; stale/failed issuance stays truthful.
4. Program plan unchanged/no response; considering a change; permitted official change; reported external enrollment; post-clearance correction.
5. Submitted/unreviewed documents versus explicit correction; clearance ready versus confirmed versus reopened.
6. First page visit in every workspace, second visit, entity/filter variation, replay, skip, interrupted resume, account switch, multi-tab late update, failed persistence and task-dialog contention.
7. Desktop split direct-link/reload/Back/Forward; mobile branded header/Home restoration; all old authorized destinations still reachable; keyboard/zoom/reduced motion; Tools and QR preserved.

Target behavioral tests only for plausible consumer-visible domain/persistence errors: acknowledgement nonblocking with other gates intact; scope/report invariants; fresh follow-up/doc projection; identity/terminal progress race. Follow existing Pest/Vitest conventions. Do not assert source strings, exact DOM copies or incidental spacing. Prove actual compiled surface at 1440px, short desktop, 390px and 320px plus keyboard/zoom; use Compose isolated runtime, no shared resets. No UI tests/build are claimed by this plan.

## Risks / Trade-offs

- Preserving Home at 30% can compress cards → measure existing nodes; responsive single-pane fallback instead of redesigning the Home content.
- Stale acknowledgement contracts can cause an unnecessary domain rewrite → preserve the already nonblocking readiness evaluator, reconcile old spec and prove other consumers keep valid-program/follow-up checks intact.
- Auto-guidance can become disruptive → short page-specific tours, skip remembered, one coordinator and task/security precedence; no repeated tour per record.
- Source tour definitions can drift from new pages → inventory validated targets alongside use-case changes and real page smoke.
- Department-office linkage and general safe Registrar instructions are missing from inspected sources → define bounded data/configuration ownership before implementing those writes; retain known document-item instructions and no-instruction fallback without inventing a location/visit.
- Optional reports can be mistaken for official enrollment → reuse bounded inquiry with explicit unverified label and no domain side effects.

## Migration Plan

1. Complete source/legacy → disposition → FR/BR → story → page/state → OpenSpec → verification trace, destination map and global tour coverage inventory. Record unresolved facts as gated, not implementation freedom.
2. Reconcile the named older owner contracts and use-case documentation to point to this prospective change; do not change unrelated active work or rewrite historic evidence.
3. Land connected tracer cuts in task order: scoped nonblocking-acknowledgement boundary; shared Home/detail bodies and complete navigation; outcome/department/report path; shared walkthrough persistence/coordinator; complete workspace content rollout. Cuts are sequencing, not reduced final scope.
4. Run focused programmatic checks once per completed cut, then compiled isolated browser acceptance for affected surfaces. Observe program/quota/clearance state before/after actual permitted actions.
5. Supply dedicated synthetic scenarios and staff/applicant login/recreation commands in HANDOFF. No real user credentials or shared DB seeds. Build/publish only after explicit deployment authority.
6. Activation must be coherent: no hiding a clearance-required action before its policy cutover, no removing sidebar links before replacement discoverability, no claiming global walkthrough support with missing page families. Roll back shell/tour activation coherently without deleting additive progress/history or reverting valid domain records.

## Open Questions and Implementation Gates

- G1: Complete the authoritative route/destination and legacy controller/source trace, especially current grouped release route behavior and secondary sidebar destinations. Evidence gate, not a founder layout question.
- G2: The current evaluator already accepts pending-acknowledgement selections; reconcile the stale blocking spec and inspect remaining confirmation/selection consumers before any domain change. Keep valid selection and consent histories separate. Source finding closed; remaining caller/behavior proof is an implementation gate.
- G3: Program → department exists, but inspected department schema has no office/room edge and the source investigation found no later mapping. Define the explicit institution-scoped department → office relation/configuration and owner; no per-person room assumption or invented coordinate.
- G4: Effective follow-up distinguishes `open` versus `appearance_requested`, but Release Day projects a generic refer/defer sentence. The investigation found safe `applicant_instruction` on document items, not a general Registrar handoff field. Specify any missing safe recording/projection capability, freshness and privacy before implementing it; never expose raw follow-up reasons.
- G5: Bind program-plan reports to an existing allowed support recipient/subject and current post-clearance thread policy; if no allowed path exists, obtain recipient/retention/correction decisions before a new write surface.
- G6: Finalize inventory of every human page family and any security/task-sensitive deferred introductions; do not label unreviewed pages excluded. Account persistence is the recommended implementation, not a claim of existing behavior.

Gates are finite prerequisites to the affected implementation task; they do not drop any requested capability. This plan does not declare the application ready to ship.

## Implementation Gate Resolutions — 2026-10-21

- **G1 / source-story chain:** Existing `ApplicantPortalProjection::for` is reused for Home on detail pages via lazy `applicant_home`; the current Home route keeps direct props to avoid a duplicate projection. Only authenticated applicant routes in the actual applicant session surface receive the share. Existing canonical page routes remain responsible for their own scope. S26–S29 in the portal stories bind the founder direction to FR-030, BR-026, REQ-VS-003/018/022/023/027–031 and GF-20/21/22. PHP LSP references were attempted but no PHP language server was available; direct source trace is the fallback.
- **Navigation disposition:** Application/exam/release/clearance stay in existing grouped Home; independently legal Results and Program plans remain contextual detail/secondary Home links. Messages, access history, policies and announcements remain in existing authorized secondary/account surfaces; bell, preferences, sign-out and QR remain shell controls. Tools has only Wayfinder, Xiam Chat and FAQs & Office Inquiry. No new workflow menu.
- **G2:** `AdmissionClearanceReadiness::evaluate` already includes pending selections via `AttemptProgramFacts::currentSelection` and `ProgramSelection::NON_TERMINAL_STATUSES`; preserve code. The old acknowledgement-blocking requirement is reconciled prospectively, with regression proof of actual independent blockers.
- **G3:** Use nullable `departments.office_room_id`, multiple departments may share a room, same-institution validation required. Configure through the existing scoped department update endpoint/editor and existing management capability; no new staff workflow or personal room map. Preserve actual room/space wayfinding privacy/fallback.
- **G4:** Effective `open` and `appearance_requested` are distinct; raw reasons are private. Render a safe status and honest absence of additional instructions. Reuse explicit document-item instructions; no invented new general Registrar instruction field or policy, and no automatic visit/wait direction.
- **G5:** Reuse allowlisted `draft_reason` values for considering/changing/enrolled-elsewhere/help into the existing editable unsent office-inquiry draft. Send remains explicit, its existing office routing, access, privacy, retention, receipt and post-clearance policy apply. The current inquiry service is local/testing-gated; preserve that boundary and its truthful unavailable/contact fallback rather than silently grant production access. No new report aggregate or official-program mutation.
- **G6:** Exact Inertia component-family inventory drives `page-guides.ts`, reusing existing contextual factories and explicit page-specific introductions, not route IDs/title-generated generic tours. Shared root coordinates one introduction; mounted contexts take precedence. Account progress tuple includes actual account, institution, auth surface and practice workspace with a server-derived expected-scope key; anonymous memory cannot suppress an authenticated introduction.

These resolutions authorize their bounded implementations. Actual checks, browser acceptance, credentials and any remaining failure are recorded in HANDOFF; source design is not runtime proof.

### Founder-supplied department office locations

Source: founder message during implementation2026-10-21. Coordinates identify department destinations, not individual staff rooms or GPS tracking. Preserve these exact source strings; room columns retain their existing7-decimal precision (round on database storage, no invented precision requirement).

| Department | Latitude supplied | Longitude supplied |
|---|---|---|
| CAS | 16.93901190822347 | 120.44463602458315 |
| CTE | 16.93779076919476 | 120.44375006009733 |
| CBME | 16.93751429189841 | 120.44397923620706 |

Use explicit service-point records and institution-scoped department links through a non-destructive baseline seeder. Do not overwrite staff-curated existing office mappings or move unrelated rooms. Source/seeder integration and isolated QA are in scope; shared/public seeding or migration remains separately gated.

## Applicant scheduling separation and retained appointment details — 2026-10-24

**Status: source-complete and isolated-verified. Baseline commit: `2361808dd26560df7ae36eec475d4e877bf5ea50`.** Founder approved the bounded plan. This continuation amends only the earlier six-milestone collapse, preserves parallel work and does not authorize public activation.

### Intent

**Problem:** Applicant Home combines Release Day Scheduling and Release Day in one milestone, with a calendar-icon action unlike the other detail links. After a recorded completed decision, the scheduling page says no appointment is listed even when an appointment record exists.

**Approach:** Expose the existing release-scheduling step immediately after Exam Scoring and before Release Day, using the same journey node, numbered card and View details action as Exam Scheduling. Keep recorded appointment facts readable after completion without turning a historical appointment into an active reservation or reopening booking.

### Boundaries and trace

- **Always:** Keep the four phase groups, existing desktop split/mobile header/dock, current canonical URLs, server-owned status semantics and own-latest-application scope. Use seven numbered steps solely because the already-projected scheduling step becomes independently visible. Remove the release-only calendar-icon button rather than adding icons to every other step.
- **Ask first:** New workflow rules, showing records from prior applications, a full cancelled/reassignment timeline, new routes/schema/dependencies, or public/shared publication. These are not required to retain the completed appointment.
- **Never:** Change capacity/active-status definitions, reservation/switch commands, scoring readiness, result visibility, advising/clearance completion rules, grants or audit behavior. Do not add a new backlog widget to Home or manufacture an appointment for a walk-in/direct/online decision.
- **Legacy disposition:** `legacy_codebase/application/resources/js/Pages/Portal/Dashboard.svelte:119–142` displays assigned date/time/room/building; `legacy_codebase/application/app/Http/Controllers/PortalAuthController.php:234–304` projects the applicant's schedule. PRESERVE useful appointment facts; REWRITE only the requested Home presentation and own-scope completed read projection. Do not copy legacy guards or its published-only query.
- **Requirements/story:** FR-030, REQ-VS-003/018/022/027/029/031 and GF-21/GF-22. As an applicant, I can open release scheduling separately and revisit my recorded appointment after completion without confusing it with result availability or final clearance.
- **Transactions/idempotency/audit:** Read-only presentation/projection change; no new command, transaction, idempotency token, audit event or after-commit effect. Existing booking receipts and authorization remain authoritative. Recovery uses ordinary reload/navigation and existing request-error states.

### Observed source facts and code map

- `system/resources/js/Pages/Applicant/ApplicantHome.svelte:50–79,166–212` collapses the server's two release steps and adds the exceptional scheduling button/summary. Render the existing steps individually; number scheduling5, Release Day6 and clearance7. Keep the existing result/contextual destination reachable when the encounter primary link points to My Results.
- `system/app/Applicant/Support/ApplicantPortalProjection.php:245–265,591–686` already projects separate steps, but its appointment lookup uses `active()`; consulted rows disappear and a completed decision can leave scheduling marked upcoming. Select relevant assigned/consulted facts deterministically within the existing attempt, retaining completed appointment date/venue without changing active seat-hold semantics.
- `system/app/Http/Controllers/Applicant/ApplicantConsultationController.php:66–78` returns `advised_completed` before querying the appointment. Include safe recorded appointment details for completed states; preserve the existing readiness and switching branches for active assignments.
- `system/resources/js/Pages/Applicant/ReleaseSchedule.svelte:627–653` owns the misleading empty appointment panel. Show completed context and the retained session date/time/venue when present; explain the genuine no-appointment case separately. Both keep View Release Day; neither offers rebooking merely because completion is recorded.
- `system/app/Http/Controllers/Applicant/ApplicantReleaseDayController.php:71–76` already reads assigned/consulted rows under the same attempt; reuse this selection convention without copying its unrelated result/media/follow-up projection.
- `system/app/Http/Controllers/Applicant/ApplicantScheduleController.php:103–199` retains exam-completion and appointment facts. Preserve this working behavior as the comparison baseline; do not refactor examination scheduling without a demonstrated need.
- `system/tests/frontend/applicant-home-layout.test.ts`, `applicant-portal.test.ts`, `system/tests/Feature/Applicant/ApplicantPortalInterfaceTest.php` and `ApplicantReleaseDayTest.php` are the existing behavioral test seams. Update changed navigation contracts and add focused completed-appointment scope/status coverage, not source-text or icon-count tests.

### Acceptance

1. Given Home at any application stage, when its journey renders, then Release Day Scheduling is a separate consistently styled step after Exam Scoring and before Release Day; selection and browser history distinguish the two existing URLs.
2. Given a consulted appointment and completed decision, when its applicant opens scheduling or reloads Home, then the recorded date/time/venue remain available, scheduling is not falsely upcoming, and no reserve/switch controls become available.
3. Given a completion with no appointment, when scheduling opens, then completion remains explicit without invented session facts; the applicant can still open Release Day.
4. Given a currently assigned appointment, scoring blocker, unpublished session or open-booking state, when scheduling opens, then the existing tentative/confirmed/readiness/reservation behavior remains intact.
5. Given cancelled or foreign-applicant assignments, when completed appointment facts are resolved, then those rows cannot be presented as this applicant's completed appointment. A completed session alone cannot manufacture an individual completed encounter.
6. Given a released result, when the applicant follows existing result links, then result access remains governed by its existing independent availability rules; scheduling completion does not imply PDF readiness or admission clearance.

### Verification and parallel-work boundary

Run the affected frontend files with `npm run test -- tests/frontend/applicant-home-layout.test.ts tests/frontend/applicant-portal.test.ts`; run affected Pest files only through an isolated Compose testing database. Extend the existing guarded applicant demo scenarios only if they lack a consulted appointment. Record exact additions/logins/recreation in HANDOFF; do not reset or reseed shared data.

Build to a unique ignored private output directory, not `public/build`, and use a dedicated isolated runtime if the current QA asset mount is in use. Exercise actual desktop1440px/mobile390px Home → scheduling → Release Day, reload/history and completed/no-appointment variants. Retain existing exam-completed details in the smoke. Validate this OpenSpec and record only exercised evidence.

Before each edit, refresh only the named target ranges; preserve concurrent hunks. No whole-tree formatter, shared manifest switch, commit, deployment, service restart or shared database operation is part of this draft. Update the navigation requirement and affected story/guide text with this amendment during implementation; historical six-step evidence remains dated history.

### Review correction

The independent frontend review identified an assigned-but-not-consulted retained appointment under a completed decision. Its details remain readable, but the UI must call only the encounter complete unless the appointment itself is `consulted`. This is a bounded presentation patch under the existing independent-evidence rule, not a new completion predicate. The ordinary journey-node Completed status replaces the obsolete hardcoded Released label from the former combined card.

Compiled acceptance also exposed absolute server-generated URLs being compared directly with relative selected paths. Normalize only their pathname for selection/deduplication, retaining the original navigation URL; the regression uses an absolute URL with a query. Completed appointment payloads additionally reuse the existing calendar's separate date/start_time fields so the new detail agrees with its wall-clock summary rather than applying a browser timezone shift. No global timezone policy or active-scheduling rewrite is introduced.

### Suggested Review Order

- Independent steps/selection: [`ApplicantHome.svelte:41`](../../../system/resources/js/Pages/Applicant/ApplicantHome.svelte#L41).
- Scoped retained appointment: [`ApplicantConsultationController.php:66`](../../../system/app/Http/Controllers/Applicant/ApplicantConsultationController.php#L66).
- Home projection: [`ApplicantPortalProjection.php:591`](../../../system/app/Applicant/Support/ApplicantPortalProjection.php#L591).
- Distinct completion facts: [`ReleaseSchedule.svelte:628`](../../../system/resources/js/Pages/Applicant/ReleaseSchedule.svelte#L628).
- Guarded scenarios: [`ApplicantGuidanceDemoSeeder.php:38`](../../../system/database/seeders/ApplicantGuidanceDemoSeeder.php#L38).

### Founder-authorized public publication — 2026-10-24

Founder explicitly requested “make things live (nexiam) and grained commit”. This supersedes the prior no-public-activation boundary only for the completed applicant scheduling continuation. Publish an incumbent-preserving coherent frontend closure, retain current backend source binds and ordinary authz/state rules, make granular scoped local commits and record actual public proof/rollback. No unrelated pending UI/control changes, schema/data reset, synthetic public seeding, credential reissue or Git push is authorized.
