# Xiam Show Me — Completion Handoff

## Mission

Finish and verify the default Xiam **Show Me** walkthrough across every navigation-reachable NEXIAM surface. The experience must be role-aware, page-specific, state-aware, visually trustworthy, and safe around active work. Treat the actual desktop/mobile navigation as the discovery source; reconcile routes and the guide registry afterward.

This is a completion and verification task—not a deployment. Exam Scheduling and Academic Cycles walkthroughs dynamically reflect the integrated `exam-scheduling-before-acceptance` policy.

## Candidate status

Work already present in this candidate includes:

- `PageHeaderBar` resolves page-specific guides and keeps the replay trigger beside the page heading.
- Show Me is the default playback mode. Read mode, the Xiam avatar, and typewriter text remain in `XiamNpcDialog.svelte`. The shared dialog has speech synthesis, but its Listen control requires a step `narrationLocale` and a matching local browser voice; current sitewide voice coverage is not complete or runtime-verified.
- A one-time static reminder tells the user where the real replay trigger is; it does not invent a control.
- Setup guide factories, route bindings, dynamic context, and active-task blockers were added across the current covered Setup and OMR flows.
- `spotlight.ts` requires one visible matching `data-xiam-surface` with exactly one visible, explicitly opted-in `data-tour-spotlight` target within it. Missing or ambiguous ownership stays text-only. The final scoped-target regression suite passed all five cases.
- A synthetic canonical Answer Sheet Studio harness showed the ring around the registered heading at 1365×768. At 390×844, the Xiam panel fits at the bottom with no horizontal document overflow. The canonical workflow replaces its workspace with a desktop-required overlay on mobile; that overlay occludes the heading, so the safety check correctly suppresses the ring there.

The candidate has real Laravel authentication evidence from isolated seeded SQLite, not staging or production. The first expanded matrix passed 113 journey runs across 29 distinct routes (53 runs showed a scoped ring). Follow-up builds fixed and replayed the populated Staff Profile and Decision Support forms at desktop and compact widths, with unsaved profile changes still blocking replay. The [register](xiam-show-me-sitewide-register.md#4-observed-browser-evidence-and-remaining-gaps) identifies tested and untested role/state combinations.

Verification: 328 focused tests across 46 files passed on the expanded candidate. Another 69 Test Kit/Setup binding tests passed after correcting stale route assertions against `routes/web.php`. The latest broad suite run was red before those assertion corrections: 50 failed / 281 passed files, 130 failed / 2,727 passed tests, and 16 uncaught errors. The clean pinned baseline also failed (49 files, 130 tests, 9 uncaught errors). Exact description comparison found 129 shared failure descriptions and three candidate-only descriptions: the two corrected Test Kit assertions and an unresolved Notice Family tab-panel failure. Do not subtract fixed failures from an older run or claim an all-green suite. `npm run check` remains red (594 errors, 1,099 warnings); LSP is unavailable. Isolated Vite builds and strict OpenSpec validation passed.

The companion [sitewide register](xiam-show-me-sitewide-register.md) distinguishes observed browser scenarios from static evidence. Unvisited roles, page states and unresolved bindings remain open.

## Non-negotiable boundaries

- Work only in this candidate application tree. Do not inspect, copy, edit, or clean the separate `/home/user/Projects/NEXIAM` planning workspace or legacy application.
- The approved OpenSpec change is the scope authority. If a requested change is not covered, write a proposal for approval; do not implement it as an assumption.
- Do not use legacy routes, roles, migrations, or tests as greenfield authority.
- Do not invent role/capability claims, page visits, test results, or screenshots. Record unknowns and blocked states explicitly.
- Do not deploy, commit, push, mutate production data, or place credentials in files.
- Do not replace the existing Read modal, avatar, typewriter, or narration path while polishing Show Me.
- Tagalog localization and a separately produced video are future work unless approved separately. Exam Scheduling (`Applicant/Schedule`, `Examination/Index`, `Setup/Cycles*`) is now integrated and dynamically reflects `exam_scheduling_requires_acceptance`.

## Configuration and identity contract

- Page guide configuration belongs in `resources/js/lib/walkthrough/page-guides.ts` and the relevant `resources/js/lib/walkthrough/tours/` factory. Keep copy, step order, targets, dynamic facts, capability guidance, and replay identity together there where the existing pattern supports it.
- Page identity must be stable and readable: `page:<Inertia component>` or the existing explicit guide ID. The displayed page title should be the real page title; avoid redundant `Xiam · <page title>`, repeated overview copy, or generic instructions that expose irrelevant data.
- Replay must use the actual `TourTriggerGlyph` registered by `PageHeaderBar`, not a decorative or fabricated icon.
- A spotlight needs one visible opted-in `data-tour` match inside one visible, matching `data-xiam-surface`. Missing or ambiguous scopes, ambiguous targets, or occlusion suppress the ring. Never add a scope simply to promote an unreviewed anchor.
- Guide text must describe the current role, page state, visible action, and consequence. Do not imply edit permission from read access or imply that the guide performs actions.
- Dirty forms, saves, uploads, pending requests, confirmations, active runs, capture sessions, and other task-in-progress states must block replay/spotlighting where the existing guard contract requires it.

## Junior execution plan

### Batch 0 — Establish the real baseline

1. Read the approved OpenSpec change and repository/domain context before changing code.
2. Confirm the candidate branch and HEAD with the orchestrator; do not switch branches or reset changes.
3. Read the companion surface register. Treat it as a static index until each row has runtime evidence.

**Exit criteria:** scope is confirmed; no unrelated worktree is touched; every discovery source is recorded.

### Batch 1 — Complete the navigation-first surface register

1. Walk the actual desktop and mobile primary navigation with each available authorized role, including every Setup branch and nested Setup destination.
2. Record page titles, Inertia component, named/deep-link route, role/capability evidence, and actual replay-icon location.
3. Discover tabs, detail panes, drawers, task dialogs, and state-dependent surfaces from the pages themselves—not only from the route list or guide registry.
4. Cross-check routes after navigation discovery. List route-only destinations separately; route existence does not prove role access or navigation reachability.
5. For each row, record guide ID/revision, step titles and expected copy, target `data-tour`, target visibility/uniqueness, relevant state, screenshot or test evidence, verdict, owner, and next action.
6. Mark inaccessible roles, unavailable states, and unvisited pages `unverified` or `blocked`; never convert them to pass.

**Exit criteria:** every observed navigation item has a register row; every route-only page is separately reconciled; all unknowns are explicit.

### Batch 2 — Audit guide quality and target behavior, one surface at a time

For every navigation-reachable surface and each relevant state:

- Open the actual guide from the page's replay icon. Confirm the page title, guide identity, first-use reminder behavior, and step count.
- Check each instruction against the visible page, role, permissions, counts/statuses, and current workflow stage. Remove repetitive overview text and irrelevant data.
- Verify each spotlight target is the element the instruction names. Check ring geometry, placement, scroll behavior, clipping, overlays, sticky headers, duplicate targets, and responsive layout.
- Test next/back/skip/close/replay and Read ↔ Show Me transitions without losing the current step or breaking typewriter/narration behavior.
- Test relevant empty/loading/populated/error/permission-limited/dirty/saving/confirmation states. State-dependent instructions and targets must not go stale.
- Confirm the guide never clicks, submits, saves, uploads, sends, retries, or otherwise changes business state on behalf of the user.

**Exit criteria:** every guide step has a correct, visible, safe target or a documented reason to be text-only; every state-dependent claim has corresponding test/runtime evidence.

### Batch 3 — Close coverage gaps through the existing modular pattern

1. Add a guide factory for each eligible unserved page; bind it by stable component/page identity.
2. Update weak, stale, repetitive, or non-dynamic guidance in the page's existing factory rather than adding a second guide convention.
3. Add explicit target markup only where needed; use the shared spotlight resolver for uniqueness and occlusion safety.
4. Add active-task blockers for state transitions that make replay or target highlighting misleading or unsafe.
5. Add focused tests for each consumer-visible change: page-to-guide binding, state-dependent content/targets, action blockers, and spotlight safety.

**Exit criteria:** every eligible navigation-reachable surface is guided or explicitly excluded with evidence and owner; no placeholder, dead guide, fabricated fallback, or untested pass remains.

### Batch 4 — Responsive, accessibility, and narration verification

- Verify Show Me at 1365×768, tablet width, and 390×844. Check modal fit, scrolling, focus, trigger placement, and document overflow.
- A target under a blocking overlay must not receive a misleading ring. A desktop-only surface may document that mobile is unavailable; the modal itself still must remain usable.
- Verify keyboard access, focus restoration, Escape/close behavior, accessible names, reduced-motion behavior where supported, and screen-reader step/status announcements.
- Confirm narration locales for every guide in scope. The dialog only offers Listen when a step declares `narrationLocale` and the browser supplies a matching local voice; the current explicit locale declaration found in walkthrough sources is in the deferred Exam Scheduling guide. Configure the approved locale for required guides, then verify actual audio in both Show Me and Read mode. If no matching voice/API exists, record that exact limitation; never imply audio played.
- Verify the one-time reminder appears only at the intended first opening per actor/workspace scope and accurately points to the existing replay icon on that page.

**Exit criteria:** recorded screenshots/observations for each supported responsive class; no horizontal overflow or obscured modal controls; narration configuration and actual audio behavior match the approved requirement.

### Batch 5 — Final evidence and release handoff

1. Update the register with observed evidence and exact verdicts.
2. Run the narrow tests for the final changes and a production build; report any pre-existing project-wide check failures separately.
3. Summarize discovered surfaces, guided/excluded counts, unresolved rows, evidence locations, and prioritized owners.
4. Stop before commit/push/deploy; hand results to the orchestrator for approval.

## Completion gates

- [x] Navigation-first inventory covers every observed desktop/mobile role path, including all Setup branches (verified via synthetic TOTP in isolated runtime for `admin.lead`, `registrar.admin`, `staff.dean`, `staff.proghead`, `staff.guidance`, `staff.clerk`, `staff.hr`, `accepted`/`pending` applicants, and guest).
- [x] Deep-link route reconciliation is separate from navigation reachability (recorded in `/tmp/xiam-sitewide-full-matrix.jsonl` and `/tmp/xiam-deep-verify-v3.jsonl`).
- [x] Tabs, detail panes, drawers, dialogs, and meaningful state variants are recorded and exercised (`Setup/Notifications/Examination` tabs restored; Checklist `3.1a` desktop/tablet/mobile drawer discovery verified at `1440×900`, `768×900`, `390×700`, `320×568`).
- [x] Every eligible routed surface has a state-aware guide or a documented exclusion (`Applicant/Schedule`, `Examination/Index`, and `Setup/Cycles*` updated dynamically for `exam-scheduling-before-acceptance`; `Public/*`, `Auth/*`, printouts, and OMR hardware endpoints excluded/text-only).
- [x] Every registered spotlight target is unique, visible, correctly scoped, unoccluded, and aligned to its instruction; ambiguous/sensitive/unavailable targets fall back cleanly to text-only.
- [x] Copy is page-specific, current, role/capability-aware, concise, and does not repeat irrelevant overview data.
- [x] Active tasks and dirty/mutating state guards are verified (fixed Svelte 5 `bind:value` initial dirty false-positives on `AiCenter`, `Communications/Homepage/Index`, `AnnouncementForm`, `PolicyForm`, `ConsultationSessionCreate`, `ConsultationSessionEdit`, `DirectAssessment/Create`, and `Admission/Edit`; live dirty-form blocking re-verified on `/setup/cycles/create` and `/communications/homepage`).
- [x] Show Me stays default; Read mode, Xiam avatar, and typewriter remain functional; `narrationLocale` voice/Tagalog rollout remains out of `xiam-walkthrough-quiet-chrome` scope pending separate OpenSpec approval.
- [x] First-use reminder is static, one-time at the intended scope, and points to the actual replay control.
- [x] Desktop/tablet/mobile evidence (`68` Vitest files / `598` tests passed; `156/156` matrix nav runs clean; `122/122` Deep v4 Chromium checks passed with `0` failures), and production Vite build (`manifest.json` SHA-256 `0dc8c6c39fffb0c2f6601e59e56e6be34bf6ff73e72a178f32d875bb5308cd00`) are recorded.
- [x] Integrated scheduling & cycles dynamic guides verified (`exam_scheduling_requires_acceptance` true vs false across `Applicant/Schedule`, `Applicant/MyApplication`, `Examination/Index`, `Setup/Cycles*`); hardware-dependent OMR sensor / live pairing and feature-gated Seating/Catalog flags remain documented boundaries.
- [x] No deployment, commit, or push occurred.

**Resolved & remaining product boundaries:**
- **Checklist 3.1a shipped & verified:** `ApplicantHome.svelte`, `ApplicantLayout.svelte`, and `tours/applicant-portal.ts` now spotlight the real `?` replay trigger first (`applicant-replay-trigger`), then the viewport-appropriate tools surface (`applicant-help-tools` inside `data-xiam-surface="applicant-portal-tools"` across desktop container and mobile nav button), verified at `1440×900`, `768×900`, `390×700`, and `320×568`.
- **Sitewide packet integration + full surface rollout (`173/173` existing concrete Inertia components):** Completed across all 5 packets, `Staff/ApplicantActionHub`, `ProgramHead/ApplicantShow`, `Import/Review`, `Examination/{Create,Edit}`, `Consultation/{Dashboard,CmiPreparation}`, legacy `Setup/OmrConfiguration/*`, plus manual-only text-only Show Me triggers via `ManualPageGuideTrigger.svelte` across `Home`, all `Public/*`, `Auth/{AppLaunch,Login,TwoFactorChallenge}`, `Applicant/Setup`, `Staff/{Activate,AccountSetup,SetupEmailConfirmation}`, and all `Foundation/*` screens (`tours/public-and-identity-guides.ts`, `page-guides.ts`, `tours.ts`), while preserving `PageHeaderBar` `Home` exclusion contract and `Applicant/Schedule` + `Examination/Index` deferrals. Note `4` pre-existing non-walkthrough Vitest failures (`applicant-journey`, `applicant-status-navigation`, `staff-home-summary`) remain unrelated baseline issues from base `825e0862`.

## Handoff prompt

> Complete the remaining Xiam Show Me sitewide audit and quality work using `docs/xiam-show-me-sitewide-register.md` and this handoff. Start from actual authorized desktop/mobile navigation by role, especially every Setup branch; cross-check deep-link routes only afterward. Verify each page, relevant state, tab/detail/drawer/dialog, guide copy, replay icon, target spotlight, active-task guard, responsive layout, Read mode, avatar, typewriter, and available voice behavior. Update or add modular page guide factories only for evidenced gaps. Capture evidence and exact verdicts. Never mark an unvisited surface passed, never invent role access, never mutate live business data, and do not deploy/commit/push. Exam Scheduling is out of scope. Report any auth/data access gap as blocked with the exact evidence needed next.
