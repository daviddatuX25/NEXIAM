# Xiam Show Me — sitewide execution handoff

**Mission:** finish and verify role-aware Xiam guidance on every eligible NEXIAM surface. Open the existing shared player in **Show Me** by default, with lightweight chrome and optional **Read** on the same step. On pages where a safe highlight is unavailable, give accurate text-only guidance, preserve embedded help, or document an approved exclusion. Do not count a registry entry, menu link, or generic paragraph as proof that a walkthrough works.

**Authority:** User instruction in the current conversation authorizes sitewide implementation under this OpenSpec. This handoff is the execution plan, not release/deployment approval. Use the [implementation checklist](SITEWIDE-IMPLEMENTATION-CHECKLIST.md) for rollout gates and the [audit register](SITEWIDE-AUDIT-REGISTER.md) for route/state evidence. No production deployment, asset publication, live mutation, or auth bypass.

## 1. Start from the right candidate

- Intended worktree: `/home/user/Projects/NEXIAM-xiam-walkthrough-audit`. Runtime and frontend test/build commands run under `system/`. Do not edit the separate `/home/user/Projects/NEXIAM` worktree or use the legacy app as target authority.
- Audit baseline: `825e0862545fe9547bfbffed90713ecece9f1051`, containing Show Me (`91bbe366bf`) and state-aware two-choice Apply (`8c07ec3c`). The verified `final22` candidate was **uncommitted**; ancestry alone does not recover it. Integration lead records branch, HEAD, candidate patch/review reference, and the served manifest hash and entry. If using another worktree, reconcile candidate changes explicitly before dispatch; preserve unrelated work and do not reset or reconstruct the candidate from the baseline alone.
- Last receipt: **17 focused test files / 133 tests**, Vite build and strict quiet-chrome validation passed; **54 synthetic fixtures × five viewport sizes = 270 runs**, with autoplay Off. This covered sampled replay, compact layout, safe targets, and protected-task scenarios. It was not authenticated staff authorization or autoplay-On acceptance. Full suite was not run. The throwaway browser harness was removed; the receipt is historical evidence, not a runnable test artifact.
- Preserve the existing Applicant **Exam Schedule** pilot. No changes to `Applicant/Schedule` or its guide in this rollout; record it as owner-deferred. Staff examination workflows remain in scope under their approved packets.

## 2. Run the work in waves

**Wave 0 — integration lead + Luna (evidence reconcile).** Read the receipt and register, then use the exact candidate in isolated staging. Obtain approved synthetic accounts with normal MFA for Admin, Registrar, Testing, Guidance, Dean and Program Head, System Ops, and a restricted staff comparison; include applicant lifecycle variants. Use real sign-in and check one representative denied route per scoped role where applicable. Record blockers precisely (e.g. MFA enrollment prompt is not a denied route). No auth bypass or production credentials. Start from actual desktop/mobile role navigation and breadcrumbs, expand every Setup desk/readiness branch, then cross-check route declarations and Inertia components for deep links and nested surfaces. Compare to the guide registry last. Completion: each discovered surface/variant has a row with a packet and owner, or a documented non-page/duplicate disposition. Continue source and synthetic fixture work independently if a staff role is blocked.

**Wave 1 — shared player and Setup.** One owner takes shared files. Assign Setup by desk/branch, not on a first-come basis. Apply the shared contract below before promoting any anchor.

**Wave 2 — applicant and staff families.** Parallelize packets with disjoint page and test paths. Slice any broad packet into a single user journey at a time (e.g. list → detail → embedded dialog), with ready/empty/denied cases where supported. Do not send one worker off to change every page in a domain. If another packet shares an Inertia page or component, assign that file to one writer and give other workers read-only review or evidence work.

**Wave 3 — integration and sign-off.** Merge staged batches into the candidate, run focused checks and compiled staging journeys on the exact asset build, reconcile the register, then hand back the ready/blocked verdict. No release without separate authorization.

| Packet / owner | What to close | Evidence to return |
|---|---|---|
| **PLAYER — shared UI** | Default Show Me, same-step Read, quieter chrome, actual replay icon/label/location, one static reminder. Reconcile manual and automatic guide resolution. Confirm an ambiguous, missing, or blocked launcher never consumes the reminder. | First eligible open with autoplay On, manual with Off, blocked-first then eligible, dismissal/refresh/replay, guest/actor/workspace isolation, relocated launcher, keyboard/focus and short-viewport measurements. |
| **SETUP-A — institution and Registrar** | Staff Home, Setup readiness and diagnostics; cycles/windows, Institution, departments, programs/Program Hub tabs, public profile editor/preview, rooms/seating; requirements, intake fields, suggestions, education catalogs, quotas/privacy. | Actual desk → leaf paths, collapsed/expanded diagnostics, allowed/limited/denied access, empty/populated variants, clean/edited forms; account for gated or indirect links. |
| **SETUP-B — Testing** | Resource Library, Test Kits, Test Setup & Scoring Rules, Test Instruments, aptitude/norm packages, result templates, answer sheets, booklets, scanner diagnostics. | List/card/empty states, Test Kit revision and availability, actual tabs/editor routes, singleton heading where safe. Never highlight repeated rows, answer keys, or captured material. |
| **SETUP-C — advisory, operations and notices** | Decision Support (TabFM/Yukee), consultation policy, AI Center, staff preparation, document/report templates, notifications overview and each desk, rules/history, message/PDF editors and studio. | Capability-based menu and actions, read-only/editable and draft/published states. Explain preview vs publish vs delivery; keep content and privileged actions out of spotlights. |
| **APPLICANT — intake and portal** | Home/detail ownership, Apply/confirmation/correction, My Application, Exam Day and Scoring, release scheduling/results, program choice, clearance, messages/access history, Sign In and QR help. Keep the two-choice ICAT contract. | Home empty/active/archived and split-pane transitions; open/closed Apply, alert and applicant-type variants; booked/unavailable, held/released, empty/denied states. No interference with exam, credentials, or QR tasks. Exam Schedule unchanged. |
| **ADMISSIONS — staff intake and clearance** | Review queue → create/detail/edit, corrections/documents, Applicant Admission Support, Registrar clearance and enrollment eligibility. | Current capability/state wording and replay; no private notes, identity fields, or evidence payload in highlights. Verify guidance does not imply external enrollment is complete. |
| **EXAM-RELEASE — Testing and release operators** | Session planning/create/edit/detail/bulk/waitlist, direct assessment, monitoring/attendance, manual scoring, release readiness, print/issue variants. | Idle vs active task, status/capability boundaries and aliases. Separate preparation, publication, print and handover. Keep protected leaf tasks text-only, embedded, or excluded as approved. |
| **CONSULT-ACADEMIC — Guidance and academic owners** | Sessions and waitlist, roster detail, Release Day, CMI preparation/advising, encounters, Dean/Program Head and governance detail. | Active list/card/pane variants, guidance vs academic scopes, no implied assignment or decision authority. Live encounters retain task precedence. |
| **COMMS-KNOWLEDGE — communications owners** | Announcements/authoring, homepage, policies/FAQs/knowledge index/detail/authoring, messages including case/office/governance panes. | Desktop/mobile list-to-detail paths, launcher ownership per pane, accurate draft/review/publish boundaries. No private content or editor actions in the spotlight; Xiam Chat is not replay. |
| **PERSONNEL-REPORTS — identity and reporting owners** | Profile ready vs email confirmation; Personnel list/create/edit/prepare/rollover; reports, export/template paths, audit/operations. | Untouched forms permit replay; changes or a protected modal block it. No credential, staff authority, report payload, preview, or export spotlight. Replay must not trigger an export. |
| **PROTECTED — Import, OMR and task owners** | Preserve embedded Import upload/analysis/preview/builder help. Verify idle/active/pending/permission-denied camera and scanner states, print/receipt, scoring and authentication boundaries. Public browse, redirects and non-page endpoints need an explicit disposition, not a guide. | Real task precedence with approved synthetic data; no submit, commit, capture, print, issue, send, publish, or permission changes from the guide. Hardware unavailable means blocked, not passed. |
| **VOICE — separate approval** | Confirm whether narration is a launch requirement. The shared player has a Listen control in both modes when a supported local voice and step locale are available; the Exam Schedule factory is the existing authored example. Sitewide narration and Tagalog are not complete and are outside quiet-chrome scope. | If separately approved, validate approved copy/locale in both modes, explicit Listen/Stop, cancellation on close/step change, and usable text when a voice is unavailable. Do not edit the deferred Exam Schedule pilot. |

### Shared implementation contract

- Reuse `system/resources/js/lib/walkthrough/page-guides.ts` for component, canonical route and alias bindings, existing `tours/` and family guide files for authored page labels, steps and state-aware copy, and the shared player (`XiamNpcDialog.svelte`, `TourTriggerGlyph.svelte`, `PageHeaderBar.svelte`, `ApplicationRoot.svelte`). Keep stable progress keys/step IDs unless the approved contract requires a change. Do not introduce a second registry, global launcher, or per-page Show Me preference.
- Write instructions from actual server-projected capabilities, page state, and visible controls, not role names alone. Give each step an observable purpose. Use an authored short label where useful; no browser title suffix, phase badge, or internal key in the header.
- Spotlight one visible, non-sensitive opted-in anchor (`data-tour` + `data-tour-spotlight` under the correct `data-xiam-surface`). Prefer headings or safe static status. Give truthful text-only guidance if a target is absent, ambiguous, hidden, oversized, or unsafe. Verify every highlighted step, including responsive card/table variants; do not widen selectors to make a missing target pass.
- Separate **presentation** from **autoplay**: every eligible new opening starts in Show Me; manual replay works with autoplay Off. An open guide yields to a protected task. No recording manual progress on a blocked click. Retain avatar, typewriter/reveal and reduced-motion behavior, Read layout, keyboard/Escape, focus return, and preference/progress isolation.

## 3. Give each worker a complete assignment

Copy this into the task prompt and fill in the brackets. The integration lead, not the workers, owns the shared registry merge, final evidence and served candidate.

```text
Read SITEWIDE-EXECUTION-HANDOFF.md, then the linked checklist sections and your
register rows. Worktree: [absolute path]; HEAD + candidate patch: [reference].
Packet: [ID and journey]. Approved OpenSpec authority: [change and task], or
AUDIT ONLY if absent. Own only [page/guide/test paths]. Shared edits: request
an integration-lead patch with the exact component/key/route/step changes.

Start from [role/capability and real menu path]; cross-check the route and
Inertia component, then the guide. Cover [states/tabs/drawers/dialogs]. Fix
missing/dead replay, misleading copy, and unsafe or absent targets in the
approved slice. Use Show Me for eligible help, text-only or task-local help
where needed. Preserve protected-task precedence and do not touch Applicant
Exam Schedule. Do not run shared builds/tests while other writers are active;
return the exact narrow test commands and staging scenarios to the lead.

Return changed files, exact evidence rows, expected vs observed behavior,
reproduction and checks, and remaining blockers with owners. Do not use
source-only checks or a role projection as proof of authenticated behavior.
No push, deploy, live mutations, or screenshot containing private data.
```

Luna can own cross-packet read-only reconciliation: flag unseen paths, duplicate identities, wrong-pane replay, stale copy, source-only findings, and unrelated defects. Keep UI and navigation defects that are not Xiam regressions separate, with reproduction and an owner. One writer updates the canonical register after review; workers return row deltas rather than racing edits to the same document.

## 4. Close evidence row by row

Use one row per **surface + role/capability + materially different state**, including nested surfaces and deep links. Reuse the baseline row ID where possible. Required fields:

`Row ID | owning OpenSpec task and owner | desktop/mobile navigation path or deep link | canonical route + Inertia component | user-facing page title and guide/step key | role and effective capability | state | actual replay location/label | expected instruction and target/fallback | observed behavior | evidence type, build, viewport, test/artifact | verdict or blocker`

Evidence types: **source**, **synthetic compiled fixture**, or **authenticated staging**. Say which one was used. Final dispositions: **verified spotlight**, **verified text-only**, **verified embedded help**, **approved exclusion**, **non-page/alias reconciled**, or **unresolved**. Missing approved fixtures, unknown state, source-only behavior and broken replay remain unresolved before sign-off. An exclusion needs an owner and a reason; it cannot hide a missing guide.

### Release acceptance

1. Run focused `npm test -- <affected suites>` and `npm run build -- --outDir <isolated-build-dir>` under `system/`. Run `openspec validate <owning-change> --strict` at the repo root. Run the full project suite on the integrated candidate after approval; record failures and warnings separately from passes.
2. Verify the exact compiled build along real staging journeys: desktop `1440×900`, mobile `390×700`, compact `320×568` and `390×530`; add mid-width for split panes. Record On and Off scenarios separately. Verify heading/spotlight placement stays clear of the panel, next/back and Read preserve the step, and the first eligible reminder names the actual control. Verify protected work wins and no guide triggers a domain action. Sanitize evidence.
3. Reconcile **all** approved rows. Report totals by workspace and verdict, without treating browser runs as page counts or inherited evidence as proof on a changed build. For any unresolved row give the exact next action and owner. No sitewide claim while an eligible approved row is unresolved.
4. Return the pinned reviewable candidate, asset fingerprint, test receipts, sampled launcher/spotlight screenshots, and staging verdict. Release owner separately approves promotion and rollback of the exact build. Voice/Tagalog approval and the deferred Applicant Exam Schedule pilot are tracked separately; do not silently fold either into the status.
