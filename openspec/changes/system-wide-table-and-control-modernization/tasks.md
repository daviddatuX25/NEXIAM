# System-Wide Table and Control Modernization Tasks

## 1. Admissions Desk
- [x] 1.1 Upgrade `Admission/Index.svelte` with canvas-first sticky toolbar, unconstrained suggestions popover, and `Table.Root` styling with `aria-sort`.

## 2. Examination Operations
- [x] 2.1 Upgrade `Examination/Index.svelte` with full-width search, unconstrained suggestions, sticky toolbar, and consistent `Table.Root` styling.
- [x] 2.2 Upgrade `Examination/MonitoringIndex.svelte` with two-tier conduct toolbar, sticky controls, and `Table.Root` styling.

## 3. Assessment & Results
- [x] 3.1 Upgrade `Assessment/Grading.svelte` with scoring progress search, sticky toolbar, `Table.Root` styling, and touch targets.
- [x] 3.2 Upgrade `Release/Index.svelte` with two-tier template search, sticky toolbar, `Table.Root` styling, and prepared status indicators.

## 4. Institutional Setup Catalogues
- [x] 4.1 Upgrade `Setup/Requirements/Index.svelte` with track/kind filters, unconstrained suggestions, and clean `Table.Root`.
- [x] 4.2 Upgrade `Setup/Rooms/Index.svelte` and `Setup/SeatingArrangements/Index.svelte` with venue search and pattern filters.

## 5. Public Communications & Policies
- [x] 5.1 Upgrade `Communications/Index.svelte` and `Communications/Policies/Index.svelte` with two-tier placement/status search, sticky toolbar, and `Table.Root` styling.

## 6. Verification & Quality Gates
- [x] 6.1 Run Pint on all modified PHP files.
- [x] 6.2 Run Vite production build (`npm run build`).
- [x] 6.3 Run targeted Pest feature test suites across modified domains.
- [x] 6.4 Validate OpenSpec strictly with `openspec validate system-wide-table-and-control-modernization --strict`.
- [x] 6.5 Prepare `HANDOFF.md` with credentials and recreation steps.

## 7. Shared sortable columns — founder-directed 2026-10-15

- [x] 7.1 Extract Exam Scheduling's accessible sortable-header presentation into `Components/kit/SortableTableHead.svelte`; migrate Exam Scheduling and both Exam Monitoring tables without changing domain sorting/filtering/conduct behavior.
- [x] 7.2 Apply the same header module to Release Day Scheduling (`Consultation/ConsultationSessions.svelte`); retain existing server-supported sort options, keep display-only sorts explicitly local to loaded rows, and preserve row identity, selection, filtering and card/table parity.
- [x] 7.3 Verify ascending/descending column interaction, numeric count semantics, preserved selection/filters and existing timestamp-sort requests, responsive surfaces, and existing search regressions. Frontend 30 passed; build 88s; detector/strict validation and compiled desktop/mobile acceptance recorded in HANDOFF §5. Live Release Scheduling is empty; populated behavior covered by rendered regressions.

## 8. Contextual form and input guidance — founder-directed 2026-10-16

- [x] 8.1 Wave 1: Apply Zone A/B/C contextual guidance (`PageHeaderBar` description, section `InfoPopover`, and per-input `InfoPopover` / Tier 1 subtext) to `Examination/Create.svelte`, `Examination/Edit.svelte`, `Examination/DirectAssessment/Create.svelte`, `Consultation/ConsultationSessionCreate.svelte`, and `Consultation/ConsultationSessionEdit.svelte` (keeping `Test Kit` clean per KIT-04).
- [x] 8.2 Wave 2: Apply Zone B/C guidance to `Setup/SeatingArrangements/SeatingArrangementForm.svelte`, `Setup/Rooms/RoomForm.svelte`, `Setup/Cycles/Create.svelte`, `Setup/Cycles/Edit.svelte`, and `Setup/Requirements/RequirementForm.svelte`.
- [x] 8.3 Wave 3 & 4: Apply Zone B/C guidance to `Setup/Programs/Hub.svelte`, `Setup/AiCenter.svelte`, `Staff/Personnel/Create.svelte`, `Staff/Personnel/Edit.svelte`, `Communications/AnnouncementForm.svelte`, `Communications/Policies/PolicyForm.svelte`, and `Communications/Policies/Index.svelte`.
- [x] 8.4 Verify Vitest regressions, Vite production build, strict OpenSpec validation, and responsive browser rendering; update `HANDOFF.md` and `GREENFIELD-MASTER-REFERENCE.md`.

- [x] 8.5 Apply Zone B to `/apply` Personal information: move the existing official-records heading and identity instructions into one adjacent `InfoPopover`, remove the persistent pre-fields callout, and verify with a focused UI test and compiled desktop/mobile smoke.


## 9. Portaled row action menus — founder-directed 2026-10-17

- [x] 9.1 Add reusable Bits UI dropdown-menu wrappers with body portal, collision-aware positioning, viewport-bounded scrolling, and page-scroll preservation.
- [x] 9.2 Migrate shared `EntityRowActions` and `ActionDropdown` menus without changing caller props, row-action semantics, or mobile unrolled rendering.
- [x] 9.3 Verify single-row/bottom-row menu visibility, focus/navigation, confirm cancellation, native non-GET form submission, and table/card action behavior.
- [x] 9.4 Verify the compiled staff surface and update this handoff plus the master checkpoint.

## 10. A — System inventory and trace gates (2026-10-24 continuation)

**Continuation in progress.** Sections 1–9 remain earlier evidence, not acceptance of this continuation. Design §§4–8 define scope, stories, ownership, dependencies and acceptance; no public activation is authorized. Structural census and the explicitly traced Admissions pilot proceed without claiming completion of later families' semantic reconciliation; untraced families remain blocked.

- [ ] 10.1 Inventory every production button/badge/control family: shared imports/re-exports, native buttons/action anchors, wrappers, page-local pills, dynamic styles and CSS overrides. Expand design §8 with concrete routes, actor/scope, domain owner, states/labels, semantic mapping, affected themes/surfaces and migrate/preserve/blocked disposition.
- [ ] 10.2 Reconcile each family with its legacy page/controller or recorded no-equivalent finding, disposition, owning FR/BR/story/OpenSpec and GF-22 state/feedback contract. Stop untraced families; do not invent status meanings or change domain authorization.
- [x] 10.3 Capture current Exam Scheduling/Monitoring and Admissions table/card/detail visual references in an isolated Compose runtime, in light/dark desktop/mobile; record baseline defects without treating incumbent visuals as accessibility proof. Ordinary isolated18192 Registrar/Guidance logins; sixteen accepted synthetic applications, separate pending-document facts; captures in `system/storage/app/controls-pilot-evidence/baseline-*.png`. No domain-state mutation.
- [ ] 10.4 Assign exact file/route ownership for D–H, count/reconcile all inventory entries, and register deliberate exceptions for utilities, categories/counts, charts/documents, locked OMR/applicant layouts and third-party/generated/sample content.

## 11. B — Shared semantic contract and primitives (blocked by 10.1–10.4)

- [x] 11.1 Measure existing light/dark semantic token pairs against actual canvas/card/table-hover/selection/popover/dialog backgrounds; implement only missing or failing status surface/foreground/border roles in `resources/css/app.css`, preserving brand identity and existing Light/Dark/System preference behavior. Opaque opt-in status pairs measured8.79–11.07:1; compiled pilot samples passed4.5:1 and actual preference switching passed. Evidence in HANDOFF latest continuation.
- [x] 11.2 Update existing badge semantic presentation to measured soft-filled roles, explicit labels/supporting icons and readable lifecycle typography; keep category/count badges distinct and mapping domain-owned. Remove conflicting overrides for every affected caller before integration or keep changes opt-in through the existing API until migrated. `appearance="status"` is opt-in; normal12px scales15px at125% and24px in the200%-root-text smoke. Existing default consumers retain their appearance.
- [ ] 11.3 Audit/update existing Button variants and all affected consumers for at-rest workflow affordance, native link/command semantics, non-nesting, disabled navigation, understandable busy states, focus/contrast/targets and reduced motion. Preserve legitimate ghost utilities instead of blanket-filling them.
- [ ] 11.4 Update/reuse `EntityRowActions` and `ActionDropdown` with bounded workflow triggers and existing portaled menu behavior; preserve unrolled contexts, native form actions, target-specific accessible names, hidden/disabled semantics, keyboard navigation and focus return.
- [ ] 11.5 Prove shared-consumer behavior using focused regressions, rendered contrast evidence and compiled both-theme desktop/mobile checks. Record all affected families, failures/exceptions and exact evidence; do not merge an unverified global variant flip.

## 12. C — Admissions pilot (blocked by 11.5)

- [x] 12.1 Migrate `Admission/Index.svelte` table/cards to Review + one three-dot menu; compose all eligible decisions, reopening and document/printing actions without nested menus, lost target/context, duplicate controls or changed callback/capability/state semantics. Rendered eligibility/template-context regressions and actual accepted-record menu/Review paths exercised; Dismiss/Reopen visibility aligned to existing server authority.
- [x] 12.2 Remove Applicant preview triggers/dialog and preview-only state/helpers/imports; retain Review navigation and all non-preview functionality. No Preview on actual compiled desktop/mobile surfaces.
- [x] 12.3 Align Index/Show admission-status mappings and separately visible checklist warnings with the semantic contract; verify Accepted plus mandatory-documents-pending without implying clearance/enrollment/release/delivery. Actual16accepted synthetic records retain separate warning badges; Review detail status is12px at normal scale.
- [ ] 12.4 Update affected Admissions regressions for actual authorized actions/targets, table/card parity, accepted/dismissed/reopen and pending/correction states, preview removal, cancellation/no-submit, invalid reasons, denied/stale-conflict behavior and preserved selection/filter/sort state. Do not substitute incidental class/markup snapshots for behavior.
- [ ] 12.5 Exercise the compiled pilot in isolated Compose: desktop/mobile light/dark, real Review/menu/confirmation cancellation, bottom-row/long document menu, restricted-capability account, keyboard/focus, zoom/forced-colors/reduced-motion and measured contrast. Record authentic evidence; do not mutate real public applicant decisions.
- [x] 12.6 Obtain pilot visual/interaction acceptance before rolling its hierarchy across later page families; record exact accepted captures/remaining corrections in HANDOFF. Founder observed the live effect, accepted neutral workflow buttons versus semantic status colors, and explicitly requested expanding the treatment especially to enrollment-eligibility. This clears presentation rollout, not the remaining full-workflow acceptance or domain-change gates.

**Historical private pilot evidence, not full workflow acceptance:** focused83tests/10files and final affected22/3files passed; private compiled table/cards, scale/reflow, focus, themes and contrast were exercised. Tasks12.4/12.5 and shared all-consumer acceptance remain open for their exhaustive state/authority coverage. The later bounded public pilot is recorded in§19; founder presentation acceptance12.6 is now cleared for the traced expansion in§20.


## 13. D — Registrar completion (presentation gate cleared; family reconciliation remains)

- [ ] 13.1 Finish the inventoried Registrar-accessible list/detail/checklist, setup/catalogue and communication control families. Name exact sources/routes/domain mappings in design §8 first; preserve list/detail composition and independently visible readiness.
- [ ] 13.2 Verify each Registrar family with applicable workflow states, restricted authority, unchanged confirmations/reasons and table/card parity; run affected behavioral regressions plus compiled both-theme responsive/contrast checks.
- [ ] 13.3 Reconcile all Registrar inventory entries and document approved utility/category/document exceptions; update tasks/HANDOFF/master checkpoint with actual evidence, isolated developer logins, recreation commands, expected fixture state and feature URLs.

## 14. E — Examination and Release operations (blocked by 12.6 and B)

- [ ] 14.1 Migrate inventoried Exam Scheduling, Monitoring active/history/conduct, scoring/import, Release Scheduling, Release Day and result-operation controls/statuses under exact domain traces; preserve session/attendance/scoring/release and offline/queued/conflict meanings.
- [ ] 14.2 Audit affected OMR controls for token/contrast/accessibility compatibility without changing founder-locked desktop/mobile camera/queue/review composition, capture rules, scoring authority or document appearance. Record legitimate specialized-control exceptions rather than redesigning them.
- [ ] 14.3 Verify each migrated operations family and affected shared callers with focused behavior tests and compiled light/dark desktop/mobile checks, including long/bottom menus, busy/offline/degraded/conflict where supported; reconcile inventory and update evidence/handoff/checkpoint.

## 15. F — Staff, governance and shared setup (blocked by B and D ownership reconciliation)

- [ ] 15.1 Migrate remaining inventoried Personnel/Admin/audit, shared spaces/cycles/programs/catalogues, communication/notification controls and status consumers; exclude files already assigned to D/E and retain capability/private-data boundaries.
- [ ] 15.2 Verify lifecycle vs category/delegation/count distinctions, actual enabled/disabled actions and native navigation/form semantics; run focused regressions, compiled both-theme responsive/contrast checks and reconcile all F inventory/evidence.

## 16. G — Academic, Guidance and assistant (blocked by B and shared-consumer ownership reconciliation)

- [ ] 16.1 Migrate inventoried academic review/advising/clearance, Guidance-specific and Xiam proposal/capacity/execution controls/statuses; keep action authority, private evidence, cancellation/conflict/unknown outcome and actual committed success distinct.
- [ ] 16.2 Verify domain-owned mappings and privacy/action invariants, focused behavioral regressions and compiled both-theme responsive/contrast checks; reconcile all G inventory/evidence and preserve locked existing compositions.

## 17. H — Applicant and public surfaces (blocked by 12.6 and B)

- [ ] 17.1 Migrate inventoried applicant status/action, login/recovery, application/public forms and public content controls; preserve approved applicant shell/navigation, brand assets, own-data visibility, consent, native links and document exceptions.
- [ ] 17.2 Verify applicable first-use/loading/empty/validation/error/disabled/busy and published-result states, keyboard/touch and Light/Dark/System behavior with focused regressions and compiled both-theme responsive/contrast checks; reconcile all H inventory/evidence.

## 18. I — System reconciliation and coordinated release (blocked by C–H verification)

- [ ] 18.1 Re-run the structural usage inventory against production sources; reconcile every entry as migrated or explicitly preserved with reason/evidence. Remove obsolete duplicate styling/preview paths/temporary compatibility variants; identify any newly discovered family before declaring full-system completion.
- [ ] 18.2 Run integrated affected-consumer behavioral suites, production build, applicable UI detector and strict OpenSpec validation; inspect compiled representative surfaces for every affected family in light/dark and desktop/mobile. Complete the design §7 matrix, including theme switching, contrast, forced colors, zoom/reflow, focus and menu geometry. Report limits without claiming full WCAG certification.
- [ ] 18.3 Update HANDOFF and master checkpoint with exact source/asset scope, developer-ready isolated credentials/recreation commands, routes, starting states, exercised evidence, exceptions and private-versus-public status. Do not reset/reseed shared/public data.
- [ ] 18.4 Only after explicit publication authorization, use the existing coordinated deployment procedure with coherent complete JS/CSS assets and rollback set, preserving concurrent releases; perform safe authenticated public light/dark acceptance without submitting real domain mutations.

## 19. Founder-authorized live Admissions preview — 2026-10-24

**Historical pilot-publication boundary:** the founder explicitly requested seeing this pilot on live NEXIAM. At that point authorization covered the bounded preview, not12.6 acceptance, exhaustive12.4/12.5 coverage, D–H migration or the whole current workspace. Subsequent founder presentation acceptance and the expansion request are recorded in§20. Preserve unrelated incumbent semantics and guarded rollback; no business writes, migrations, seeds/resets, grants, password changes, queue restart or commit/push.

- [x] 19.1 Capture the exact current live manifest/runtime baseline and prepare a pilot-only JavaScript/CSS delta; prove unchanged unrelated modules and coherent dependency/export binding. Final r2 rebased onto scheduling baseline`f9aaf568…13d8`, scoped manifest`35c0e243…381d5`;523modules/14,426verified static bindings,517unaffected modules preserved and560active baseline files retained byte-identically.
- [x] 19.2 Exercise the exact scoped release package privately with existing isolated identities before activation; verify Admissions menu/status in light/dark and unaffected shell navigation. Fresh private18451 normal Registrar Admin login→Home→Admissions→Review/detail passed1440/390both themes, menu/Escape/focus/width and zero page exceptions; no historical source pin.
- [x] 19.3 Copy assets additively, retain per-destination rollback manifests, recheck the live baseline and atomically activate only the scoped pilot manifest. Both destinations switched to`35c0e243…381d5` at2026-10-24T02:01:21Z, verifying1,084staged assets/destination and retaining old files and guarded scheduling rollback.
- [x] 19.4 Verify the actual public Admissions page using normal existing Registrar login in light/dark desktop/mobile; inspect pending/accepted labels, Review/menu/Escape and assets without executing real applicant mutations. Actual HTTPS Registrar Admin (not Clerk) login→staff200→Admissions200; real Pending/Accepted colors, bounded menus, no Preview, focus return and Review117 passed1440/390both themes, no page exceptions/failed JS/CSS responses. Clerk changed password not used/reset.

**Prior hold resolved for the bounded live pilot:** the owning communications work registered the referenced Messages route; this release made no backend repair. Final r2 package/private/public evidence and rollback are in HANDOFF and `system/storage/app/private/controls-pilot-live-20261024-r2/`. Public service identities/start times/restarts were preserved. Founder presentation acceptance12.6 is subsequently cleared; broader/full-workflow acceptance remains open.


## 20. Founder-approved Registrar expansion — 2026-10-24

Presentation owner remains this change; clearance/domain authority remains `admission-clearance-boundary-and-workflow-cohesion` (BR-026, FR-003/004, AC-S02/Catalog, GF-21/22). Preserve existing list/detail/CRUD layouts. No eligibility, confirmation/reopen, document ledger, notification, capability, transaction, version/idempotency or audit changes. Neutral bounded workflow controls, green primary commands, red destructive confirmation and independent semantic statuses must work in both themes. No blind global ghost/default-badge replacement; concurrent communications route/content work is inventory-only unless independently traced.

- [x] 20.1 Trace and migrate `Pages/Registrar/EnrollmentEligibility.svelte` list/cards/detail and `Components/Admission/ApplicantActionsMenu.svelte`: one visible Review clearance link plus a compact target-named ellipsis using the same fresh authorized destination projection; no nested interactive roots or lost print/lookup destinations. Pending prerequisites/reopened use warning; ready uses information (not confirmed); confirmed uses success. Admission/selection/document facts remain separate.
- [x] 20.2 Migrate traced Registrar Admission Create/Edit/Show and `DocumentRequirementsPanel` status/actions; extend the alternate action wrapper opt-in, preserve portals/unrolled/native form behavior and inert disabled navigation. Review corrected empty-reason disabling, destructive Dismiss treatment and contained toggle-thumb geometry. Existing inspection/request/freeze/private-note and confirmation/reason behavior remains unchanged.
- [x] 20.3 Migrate traced Document Requirements and Academic Cycle catalog/list controls to theme-aware availability badges and neutral/primary/ellipsis hierarchy; separate editor forms already conform and remain unchanged. Preserve actual direct/unversioned cycle activation, calendar/other command-version checks and categorical year/semester labels. Runtime authorization was exercised under20.5; no grants were inferred from feature labels or legacy references.
- [x] 20.4 Reconcile remaining Registrar-accessible sources/routes against actual navigation/capabilities and owning traces; design§9.1 records preserve/migrate/blocked dispositions for concurrent communications, program/department scope/layout gaps and other owner families. This does not close the entire Registrar/system inventory.
- [x] 20.5 Verified the integrated affected97tests/13files and final clearance11/11, production build, actual compiled routes/themes, pointer-obscured action correction, fresh authorized menus, keyboard/end/escape/focus, hit targets, stale/dismissal-sensitive state, preserved selection, disabled incomplete confirm, reason-dialog cancellation/reason clearing, card/review/text bounds at320px/125%+200%, forced colors/reduced motion and live/public read-only cases; recorded exact evidence and confirmed no public business command was submitted.
- [x] 20.6 Updated this handoff and master checkpoint with exact scope, evidence, private identities/recreation, authorization gaps and rollback. Activated only the guarded incumbent-compatible r5 asset set after explicit live-preview/expansion authorization and performed actual public Registrar/Admin acceptance. Changed Clerk password untouched; existing release service IDs/start times/restart counts and live records preserved. Whole-system rollout remains open.

## 21. Founder-approved mobile search and filter toolbar unification — Wave 1 (Registrar & Admissions) — 2026-10-24

Standardize the search and secondary filter placement on mobile viewports (< 768px): search input and compact 44px `[F N]` filter toggle sit side-by-side on Row 1, with a non-destructive collapsible drawer directly below. Desktop inline filters, sort selects, active filter chips, search debouncing, and all query parameters remain 100% functional and preserved.

- [x] 21.1 Refactor shared `Components/kit/FilterToolbar.svelte`: on mobile (< 768px), allow search input (`flex-1 min-w-0`) and the filter button (`shrink-0 min-h-[44px] min-w-[44px]`) to share Row 1 side-by-side using `flex w-full basis-full items-end gap-2 md:w-auto md:basis-auto md:contents`, removing `basis-full` search blowout. Desktop multi-tier inline selects, sort, and actions remain unchanged.
- [x] 21.2 Update `Pages/Registrar/EnrollmentEligibility.svelte`: connect refactored mobile filter button to the clearance status filter drawer, ensuring clearance search and status filtering remain intact on mobile and desktop without unfunctional controls. Verified searchWidth 254px beside 44px filter button on mobile 390px.
- [x] 21.3 Update `Pages/Admission/Index.svelte`: replace separate full-width `Filters ({activeFilterCount}) ▾` row with compact Row 1 `[F N]` toggle beside search; expand status/cycle drawer below Row 1 without resetting search or active chips. Search input given accessible `type="search"` and `id="admission-search"`.
- [x] 21.4 Update `Pages/Setup/Requirements/Index.svelte`: integrate search input, compact `[F N]` filter launcher, and explicit Search action on mobile Row 1; preserve track/kind/mandatory filtering, debouncing, and desktop inline select layout.
- [x] 21.5 Run affected Vitest suites (`admission-checklist-list`, `document-requirements-catalog`, `registrar-clearance-selection`, `admission-document-layout`, and new `mobile-filter-toolbar.test.ts`), Vite production build (1m 8s), and strict OpenSpec validation. Tested real browser viewports (1440px desktop, 390px mobile, 320px narrow) in light/dark with verified drawer toggling and zero horizontal scroll.

## 22. Founder-approved mobile search and filter toolbar unification — Wave 2 (Exam Operations) — 2026-10-24

Unify Exam Operations pages (`Examination/Index`, `Examination/MonitoringIndex`, `Assessment/Grading`, `Release/Index`) onto the compact Row 1 mobile pattern: Search input (`flex-1 min-w-0`) and 44px `[F N]` Filter launcher (`shrink-0`) share Row 1 side-by-side, with collapsible drawer below on mobile, leaving desktop layouts, debouncing, and query parameters 100% intact.

- [x] 22.1 Update `Pages/Examination/Index.svelte`: paired search input and compact 44px `[F N]` filter toggle on mobile Row 1 side-by-side using `flex w-full basis-full items-end gap-2 md:w-auto md:basis-auto md:contents`; expanded `#exam-mobile-filters` drawer directly below Row 1 without resetting draft search, suggestions, or active chips. Verified searchWidth 254px beside 44px filter button on 390px mobile.
- [x] 22.2 Update `Pages/Examination/MonitoringIndex.svelte`: paired search input and compact 44px `[F N]` filter toggle on mobile Row 1 side-by-side; expanded `#monitoring-mobile-filters` drawer below without interfering with conduct polling or suggestions. Verified 44px hit target and drawer toggle.
- [x] 22.3 Verify `Pages/Assessment/Grading.svelte`: verified inherited `FilterToolbar` mobile Row 1 side-by-side layout, 44px filter button, search debouncing, and grading status drawer function correctly across viewports.
- [x] 22.4 Update `Pages/Release/Index.svelte`: paired search input and compact 44px `[F N]` filter toggle on mobile Row 1 side-by-side; expanded filter drawer below without resetting quick status filters or matching session suggestions. Verified searchWidth 254px beside 44px filter button.
- [x] 22.5 Run affected Vitest suites (6 test files / 44 tests passed), Vite production build (1m 35s), and strict OpenSpec validation; verified real Chromium desktop/mobile light/dark rendering and zero horizontal scroll at 390px/320px in isolated runtime (`http://127.0.0.1:18452`).

## 23. Founder-directed search input CTA removal & clean layout unification — 2026-10-24

Align all modernized search inputs with the clean `Pages/Admission/Index.svelte` benchmark: remove redundant solid green `<Button>Search</Button>` CTA elements placed inside or beside search textboxes, restoring standard Enter/debounced submission and clean `pr-10` input padding.

- [x] 23.1 Removed redundant solid green Search CTA buttons from `Pages/Registrar/EnrollmentEligibility.svelte` (actions snippet), `Pages/Examination/Index.svelte` (inside input), `Pages/Examination/MonitoringIndex.svelte` (inside input), `Pages/Release/Index.svelte` (inside input), and `Pages/Setup/Requirements/Index.svelte` (inside input).
- [x] 23.2 Restored standard input right-padding (`pr-10`), keeping only the magnifying glass icon on the left and the ghost clear (`×`) button on the right when text is present.
- [x] 23.3 Verified all 7 affected Vitest test files (61 tests passed), Vite production build (1m 13s), and strict OpenSpec validation (`openspec validate --strict`). Confirmed in headless Chromium browser proof that `searchButtonsCount === 0` across all modernized mobile and desktop surfaces while preserving 254px–282px typing space.

## 24. Founder-approved light-mode cards and dashboards — 2026-10-25

Presentation-only continuation requested in chat: improve light-mode card separation, layered account metadata/action trays and dashboard accents; founder subsequently authorized granular reversible commits and selective live preview. Retain existing layouts, fields, routes, capabilities, domain states and theme preferences. No database, seed, credential, grant or business-command changes.

- [x] 24.1 Refine light canvas/card/border/shadow/craft/recessed-well roles and existing BentoCard, OperationalCard and ui/card primitives; preserve independently owned semantic status-token changes.
- [x] 24.2 Apply existing identity/metadata/action anatomy to Personnel cards and Profile/Avatar sections without changing controls, assignment facts or authentication behavior.
- [x] 24.3 Refine Staff Home/Executive Dashboard and existing Applicant journey card presentation without changing the grouped journey, routing or domain milestones.
- [x] 24.4 Recorded fresh production build and12actual private Chromium cases (Home/Personnel Cards/Profile ×1440/390×light/dark), no overflow/page errors/failed assets; final Vitest11tests passed but exit1 from asynchronous Bits UI/jsdom teardown is explicitly retained as a verification limit. Applicant and unused Executive component browser acceptance are not claimed.
- [x] 24.5 Created five granular visual source commits, verified current public HTTPS root/CSS and complete563-file parity with the private build, retained hash-checked live snapshot and recorded safe source-revert/selective-rebuild instructions. The desired compiled changes were already live under `a9a457…b906d8`; no no-op activation was performed. Existing full-build activation provenance is unverified; old unrelated manifest rollback is prohibited.

## 25. Modular peeking-corner card styling — founder-directed 2026-10-25

Founder selected the clipped top-right icon/glow treatment and explicitly deferred the Registrar Applications search/filter collision. This cut is decorative branding only; no toolbar, filtering, domain status, route, capability or data change.

- [x] 25.1 Add one optional `CardCorner.svelte` presentation component, consumed by BentoCard/OperationalCard and existing custom cards. Centralize icon geometry, restrained tone, radial wash and clipping; hide from accessibility/print/forced-colors, ignore pointer events, keep static for reduced-motion compatibility.
- [x] 25.2 Apply caller-owned Lucide icons to role-tailored Staff Home/Executive components, Reports, Setup navigation cards, Personnel/Profile/Avatar and existing Audit summary cards. Preserve content, control layout and authorization; Setup branding uses primary, not a new status interpretation.
- [x] 25.3 Final affected16tests/3files passed, production build passed, detector`[]`,32actual unobscured private Chromium desktop/mobile light/dark cases passed across Admin Home/Personnel/Profile/Setup/Reports and Registrar/Guidance/BSIT Home. Shared CardCorner centralization commit`41815b23`; HANDOFF records credentials, exact recreation and retained evidence. Public activation was not performed; separate Executive/Audit browser acceptance not claimed.
- [x] 25.4 Founder-requested live preview activated as guarded selective release`1c0cbeb0…1fb89`;1091file hashes, exact staged24browser cases,15public asset hashes/HTTP200 and public390px login verified. HANDOFF records previous baseline, bounded adapter, preserved services/data and guarded rollback. Applications search/filter fix remains deferred; public authenticated dashboard acceptance not claimed.
- [x] 25.5 Founder rejected the top-right treatment: shared source`0fbef932` corrects to a subtle bottom-right circular background, no tilt. Final16tests/3files, scoped Svelte CSS compile, detector and24exact staged geometry/theme/viewport cases passed; CSS-only correction`2ea4ca5f…e84f8f` activated on verified served mount with567hashes and public HTML/CSS200 hash proof. Concurrent inactive host manifest preserved; HANDOFF records one-mount guarded rollback.
- [x] 25.6 Reproduced7px ornament spacing margin/8px bottom truncation, corrected shared margin/foreground stacking and doubled the faint glyph size in`39c22587`. Final16tests/3files, scoped CSS compile/detector and24exact browser bounds/layer/theme/viewport cases passed. CSS-only live`f997e586…7bedc8` public HTML/CSS200 hash proof,568checked assets, inactive host preservation and guarded rollback recorded in HANDOFF.
- [x] Previously deferred Applications search/filter collision is reopened by founder direction and verified repaired in §26.5: failing 980px geometry overlap signal reproduced, corrected via flex item basis and workspace wrapping without layout breaks, and proven across all eight viewports (320, 390, 767, 768, 980, 1023, 1024, 1440) in both light and dark modes.

## 26. Proposed next slice: full-system visual and responsive audit — 2026-10-25

Owner: this OpenSpec. Founder authorized execution after the planning/live-state clarification (“we go then now”, 2026-10-26). Design§11 remains the scope and acceptance contract; checked26.0 records the approved plan, not completed audit/migration. Implementation and release checks below close only on their own evidence.

- [x] 26.0 Record full-system audit/card rollout/responsive-control plan, explicitly reopen the Registrar980px toolbar collision, retain full scope beyond the first pilot and distinguish source/route discovery from actual visual acceptance.
- [x] 26.1 Build the reconciled route→page→actor/scope coverage ledger across staff, public, applicant, and specialized surfaces; record non-page/redirects/dynamic unrouted entries and fixture gates. Generated `system/storage/app/private/system-visual-audit-20261026/{control-inventory,coverage-ledger,public-applicant-source-audit,staff-source-audit,reconciled-coverage}.json`: 492 Svelte AST files, 223 page sources, 342 GET endpoints, 102 initially rendered components across 6 actor matrix runs (2,782 total captures, 52 filter-open states, 0 page errors). Discloses that initial screenshots do not prove internal scroll or unexercised child states.
- [ ] 26.2 Run the complete rendered visual review and card census; mark each existing card Adopt/Quiet/No motif/Blocked with a reason and exact source/evidence. Cover hierarchy, spacing, density, long labels, theme/contrast, foreground/background, empty/loading/error/conflict and focus. Keep artifacts/QR/camera/canvas/table rows/inner wells/toolbar controls free of inappropriate decoration.
- [ ] 26.3 Capture direct browser review of every routable page/meaningful role composition at320/390/768/980/1024/1440CSSpx in light/dark; child rows for expanded filters, suggestions, chips, sort, actions, pagination, table/cards, dialogs and tabs. Add shared-archetype/known-failure edge-width, scale/reflow/zoom, landscape/mobile-keyboard and real-phone gates with truthful emulated-versus-physical labels. Record overlap/overflow/hit/focus/retained-state assertions and screenshots.
- [x] 26.4 Lock the smallest composable shared card/control interfaces using existing CardCorner/BentoCard/OperationalCard, FilterToolbar/HeaderActions/PageHeaderBar/SortDropdown/ActiveFilterChips/SwitchableListView and overlay/pagination primitives. FilterToolbar uses `@container/filter-toolbar`, safe flex-item minimums (`flex-[1_1_12rem]`), and collision-aware Popover with disabled portal to prevent offscreen clipping; SortDropdown enforces 44px hit targets and direct DOM select sync.
- [x] 26.5 First implementation pilot: reproduce the existing Applications 980px search/status/year-filter collision with a failing browser geometry signal; repair the proven seam; exercise real search/clear/filter/sort/suggestions/chips/selection at all core widths/themes, plus Clearance and Setup. Verified in 25 Playwright tests across 320/390/767/768/980/1023/1024/1440px in both themes with zero overlap, zero overflow, and retained queries through reset.
- [ ] 26.6 Apply accepted shared fixes/card opt-ins in traced waves: Registrar/Admissions; exam/scoring/Release Day; institution/setup/academic; personnel/communications/reports/imports/audit; public/applicant; specialized studios/scanners/documents/Xiam/research. Keep every family on the ledger until browser-accepted or explicitly blocked; don't treat a shared import migration as user-visible proof.
  - Bounded 2026-10-29 session-detail action cut is live for Release Day, Exam Scheduling and Scoring; see HANDOFF for source commits, staged checks, current manifest and rollback. Whole-system and remaining operations families stay open.
  - Exam Scheduling index title/action follow-up `af926877` is live with private 12-case responsive evidence; the separate session-search test remains blocked by an unrelated concurrent duplicate import. See HANDOFF for exact scope and rollback.
  - Exam Scheduling action-group alignment and shared disclosure entry alignment `a6d26066` are live; six staged viewport cases and focused tests are recorded in HANDOFF. Remaining shared consumers and physical devices remain unverified.
  - Six-interface action continuation is live and granularly committed under design §11.10. Current-schema Admission proof passed after the older private runtime exposed a missing `lrn` column; 60 staged browser cases and focused tests are recorded in HANDOFF. Full-system task and unobserved real final-only/offline/public cases remain open.
- [ ] 26.7 Reconcile full-system coverage and P0/P1 findings, exercise affected behavioral regressions, preserve approved exclusions and unresolved actor/fixture/device gates, and obtain founder visual review. No global pass claim from representative pages alone.
- [x] 26.8 Publish only founder-authorized verified bounded waves with granular source commits, exact staged/public artifact proof and guarded rollback against the actual served mount; preserve unrelated concurrent assets, seeds/accounts/data/grants/workflows/services. Founder explicitly authorized live publication ("pubkish live", 2026-10-26). Activated on served document demo mount `storage/app/private/document-demo-release-xa2i_tna/build-final` under manifest `808418e75728ebf4b4bf03ee5d5cfd02bc1f900a9ee225d4d55b9b6024fca3a1` (prior `ab4e40b3c6a4bda94502ae987c3e5d6c8fafa5e9f73a3d8cc43e98aead4a67db`), copying 522 additive assets with 0 collisions and updating 8 owned source files. Live HTTPS public smoke check verified `/`, `/login`, `/apply` return HTTP/2 200 with entry `assets/app-jRyO2FTS.js`, 0 page errors, and 0 failed assets. Guarded rollback available via `node storage/app/private/system-visual-audit-20261026/activate-live.mjs rollback`.
## 27. Operational CTA size consistency — founder-directed 2026-10-29

- [x] 27.1 Add a shared 44px-minimum CTA size and apply it to Release Day Scheduling and Exam Monitoring primary, roster/station and empty-state actions. Preserve the existing three-dot disclosure, destinations, capability predicates, workflow actions and compact filter/view controls.
- [x] 27.2 Keep the Release Day calendar action readable at narrow widths; allow cards and action groups to stack/wrap. Add page-scoped CSS compatibility rules for the currently served build without widening other pages.
- [x] 27.3 Focused Vitest suites passed 29/29; isolated CSS-only Vite compile passed. Authenticated public Release Day Scheduling measured 44px CTAs at 320px and 1440px with no document overflow. Monitoring's public GET was not opened because it can reconcile overdue sessions; a read-only fixture from the exact header/action selectors measured at least 44px at 320px and 1440px with no overflow.
- [x] 27.4 Activate only the additive CSS asset against the rechecked served mount and manifest `c7b057b1…c775c69`; new manifest `85e99263…bf08dd`. No JS bundle, route, workflow, DB, seed, credentials, permission or service changed. Full-system audit §26.6–26.7 remains open.
