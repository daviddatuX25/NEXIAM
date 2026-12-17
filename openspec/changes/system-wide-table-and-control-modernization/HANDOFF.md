# System-Wide Table & Control Modernization Handoff

## Six-interface action hierarchy — live and committed, 2026-10-29

- Supersedes the private-only section below. Founder explicitly requested publication and granular commits. Deployed the six-interface header wave: Release Day, Admissions detail, Program Head, Scoring, Room detail and Exam Monitoring. Test Setup is the authorized Scoring primary; scan/import remain available when authorized, and final-only sessions suppress the scanner using their explicit existing mode. No permissions, workflow writes, schema, seed, credential or service changes.
- Source commits: `5bde3ef1` Release Day; `4ab12690` Admissions and adapted consumer regression; `720e9119` Program Head; `fbb42448` Scoring and final-only regression; `ddd504b3` Room and active/inactive regression; `42e85e45` Monitoring and adapted conduct regression. Reviewer-identified missing Room `Badge` import was restored before commit.
- Focused Admission/Monitoring tests **35 passed**, final-only Scoring **2 passed**, Room active/inactive **2 passed**, and Scoring search/applicability **10 passed**. Independent source review found no other concrete P0/P1 after the Room import correction. The previous six-file integrated run initially had five expected action-visibility failures; corrected suites passed afterward. Project-wide suite not run.
- Existing private Guidance runtime: Release Day and Scoring each passed 320/390/768/980/1024/1440 × light/dark (24 cases), with menu containment, no document overflow, Escape/focus and no page errors. Private Admin Room and Program Head BSIT each passed the same widths/themes (24 cases), scoped menus and Escape/focus. Existing current-schema ICAT proof runtime `/admissions/13` passed the same matrix (12 cases), and selecting its official print template kept the actual print dialog mounted after parent disclosure closure. Program Head print dialog opened on the existing private fixture. No print job or business mutation was submitted. Final candidate Scoring 390/1440 was also checked after the visible walkthrough-target adjustment.
- Old private Admission proof runtime `18452` returned SQLSTATE42703 because retained database `nexiam_release_readiness_20261020` lacks `lrn`. A separate existing current-schema proof runtime `18369` supplied the actual successful Admission browser proof; neither database was migrated or reset. The separate QR chooser OMP session owns `ApplicantScanModal.svelte` and its navigation work. The earlier duplicate `Input` import is no longer present in its current source; this wave did not modify or release that concurrent file.
- Exact source overlay differs from the preceding live source in only the seven owned page files. Candidate `storage/app/private/operational-header-wave-20261029/build-release` built successfully. Guarded additive activation rechecked actual mount and baseline `83a81e04f5661b1b18a7eef3ecf26242a920ab1da2b54129800078df0494b8d7`, copied 587 collision-checked assets and activated manifest `3bf8b95f17da1dba683ba3cdf0c05224068d55522536f0cab8c57fd7548932c4`. Public manifest matches; entry `assets/app-Dg2YYIxb.js` and `/up` returned 200. Public authenticated use, physical devices, actual browser zoom and a real final-only session browser case remain unverified.
- Acceptance continuation: on the existing private Guidance runtime, completed Monitoring session 1 at 390px with a valid `return_to` query showed “Return to OMR scan” in the candidate overflow menu; it was enabled, Escape closed the menu and restored focus, and document width remained 390px. With browser network emulation offline, `navigator.onLine` was false and the offline indicator appeared. No return navigation or attendance mutation was submitted. The retained session was single-set; a new component regression verifies that multi-set distribution is disabled offline while the OMR return remains enabled: `npm test -- tests/frontend/exam-monitoring-conduct.test.ts` passed 29 tests, committed as `6ca3aa11`. A real multi-set offline browser case remains unverified.
- Final-only real-session proof remains open: the documented AD-15 runtime, Compose file, and matching container were unavailable, and all seven sessions on private runtime `18452` reported `is_final_only: false`; the current-schema `18369` scoring list was empty. No database was migrated, reset, or seeded. Public authenticated proof remains open: browser relay target discovery timed out and no verified current public test credentials were available. In headless Chromium, Ctrl-plus changed neither viewport nor DPR; this is not actual zoom proof. Physical-device checks remain open.
- Founder directed use of seeded accounts. Existing Guidance password login succeeded on public HTTPS without reset/reseed. Authenticated Chromium exercised `/exams/sessions`, `/exams/sessions/5`, `/consultation/sessions/1`, `/consultation`, and `/scoring` at 320px and 1440px: all returned 200, each overflow opened within the viewport and closed with Escape, and none caused document overflow. The same five surfaces were inspected at 390px; Scoring showed Test Setup primary with Scan any paper and Import CSV scores in overflow. Exam detail's first-use walkthrough was skipped; login/normal session and walkthrough state may be recorded. No domain command was submitted. One Xiam idle-blink image request was aborted; no other browser errors were reported. The public Scoring list showed no completed sessions under its current filters, so real final-only proof remains open. Public Admission, Program Head, Room, Monitoring and actual zoom/device checks were not exercised in this continuation.
- Additional authenticated public acceptance: Registrar Admin `/admissions/18` overflow opened within the viewport and closed with Escape at 320/390/1440px, with no horizontal document overflow. Program Head `/staff/programs/BSIT` rendered without overflow at those widths; at 390px its Program actions menu opened with Benchmark Studio, Quotas and Edit public details. Admin `/setup/rooms/1` rendered at 390px; Room actions opened and Escape closed it with focus restored. Guidance opened the existing draft `/exams/sessions/5/monitoring` (reconciliation excludes draft sessions); no business action was submitted. A valid `return_to` query was present in the browser URL but the public Inertia projection returned null for each of the three source-supported OMR return formats, so the return action did not render. This discrepancy requires a separate live-backend/route investigation; no root cause or fix is claimed. Source and public container filesystem hashes for `ExamMonitoringController.php` matched, but that alone does not prove which code handled public requests. Login and skipped walkthrough state may be recorded. The real final-only session, multi-set offline case, actual zoom and physical-device checks remain open; no shared seed/reset/migration or service restart was performed.
- Founder notes OMR scanning is not working yet and asks to hand off this action-layout cut. The public Monitoring return-target discrepancy above remains recorded for the OMR workflow; it was not repaired or accepted as working. Actual final-only browser, multi-set offline, zoom, and physical-device acceptance remain unverified.
- CTA size consistency follow-up — source implementation and bounded live cut: the shared `Button` `cta` size has a 44px minimum; Release Day Scheduling header/roster and Exam Monitoring conduct-policy, print, station/roster and empty-state actions opt into it. `EntityRowActions` comfortable mode uses the same treatment; session-calendar actions can opt in. Calendar actions stack below metadata and card footers wrap. `system/resources/css/operational-cta.css` is the page-scoped live compatibility layer; imported by `app.css` so later full builds retain the same sizing without changing filters or view toggles.
- Candidate browser smoke used authenticated, read-only `/consultation/sessions` data with candidate assets intercepted in a managed browser: 320px and 1440px showed the Schedule Release Day and roster actions at 44px with no document overflow or page errors. Release Day Calendar selected-session CTA measured 44px at 320/1440; stacked card stayed within 320px. No seed or domain action was run. Exam Monitoring index was not opened in a browser because its GET reconciles overdue public sessions; frontend tests covered its updated page actions.
- Live CSS-only activation used the actual served `nexiam-document-demo-app-1` build mount `/home/user/Projects/NEXIAM/system/storage/app/private/bulk-create-live-20261030/build-evidence`, with manifest `c7b057b1…c775c69` → `85e99263…bf08dd`. Added only `assets/cta-operational-actions-b94913368d59.css` (SHA-256 `b9491336…7810d`) and appended it to `resources/js/app.ts`’s CSS list; no app JS, route, server, database, seed, credential, permission or workflow changed. Guarded activation is recorded in `system/storage/app/private/cta-live-activation-b59a60eb/public-release/`; rollback from `system/`: `node storage/app/private/cta-live-activation-b59a60eb/public-release/rollback.cjs` (refuses a changed mount or manifest). Authenticated read-only Release Day Scheduling at `/consultation/sessions` measured 44px Schedule/Auto-Distribute/Roster CTAs at 320/1440px with no document overflow; the asset returned 200. Exam Monitoring’s public index was intentionally not opened because its GET can reconcile overdue sessions; a local fixture using its exact header/action selectors measured ≥44px at 320/1440 with no overflow. Focused frontend tests passed 29/29; the full system-wide audit remains open.
- Existing private demo logins: `guidance.counselor@nexiam.test`, `registrar.admin@nexiam.test`, `admin.lead@nexiam.test`, `bsit.head@nexiam.test` / `password`. Routes: `/consultation`, `/scoring`, `/scoring/sessions/{id}`, `/admissions/{id}`, `/staff/programs/{code}`, `/setup/rooms/{id}`, `/exams/sessions/{id}/monitoring`. Existing synthetic records/state were reused; no seed/reset was run. Guarded rollback from `system/`: `node storage/app/private/operational-header-wave-20261029/rollback.cjs`; refuses a changed mount or later manifest.

## Six-interface action hierarchy continuation — private candidate, 2026-10-29

- Founder approved the six-page action plan and clarified Scoring should prioritize authorized Test Setup rather than an OMR-first presentation. Local changes cover Release Day dashboard, Application detail, Program Head workspace, Scoring dashboard/session, Room detail, and Exam Monitoring session. Existing authorization, commands, statuses, timers, offline and modal ownership remain unchanged. Scanner is suppressed only for the existing explicit `is_final_only` session projection, not inferred from missing paper. Program Head's existing `setup_links.public_details` condition remains, but the current show controller does not populate that link; no route or grant was invented.
- `design.md` §11.10 records traces. Updated consumer regressions passed **35/35** across Admission/Monitoring after adapting menu interactions, and new Scoring applicability and Room state regressions passed **2/2 each**. An integrated 6-file run initially had five failures from changed menu visibility; four unaffected files passed, and the two affected files passed after correcting tests and stubbing jsdom's missing `ResizeObserver`. The reviewer identified and we restored the missing `Badge` import in Room detail. Exact private staged build: `system/storage/app/private/operational-header-wave-20261029/build-final`.
- Actual private 18452 Guidance staged browser: Release Day and Scoring dashboard at 390/1440, primary Quick Lookup/Test Setup, correct secondary actions, Escape/focus, no horizontal overflow and no page exceptions; Release Day 390 and Scoring 390 screenshots inspected. Private Institutional Admin Room detail `/setup/rooms/1` and Program Head `/staff/programs/BSIT` at 390 opened scoped overflow and restored focus; room active state and program print/setup destinations displayed, no page exceptions. No actions that mutate business data were submitted.
- Private Registrar `/admissions/16` returned HTTP 500 from the existing private runtime before page rendering; the candidate UI therefore has **no authenticated Admission browser acceptance**. The private Guidance account was correctly denied Room 403. Exam Monitoring fixture was a completed session with no conditional header actions; online/offline distribution and return-to-OMR must still receive actual staged browser coverage. Final-only scanner behavior is covered by synthetic consumer regression, not a real final-only browser session. Print-template modal continuity on these new pages, full desktop/mobile/theme/state matrix, and restricted Program Head/Room states remain open.
- Read-only diagnosis of the private Admission HTTP500: PostgreSQL `SQLSTATE[42703]`, undefined identity column `lrn`, on the old `nexiam_release_readiness_20261020` database. This is a stale private schema, not evidence of a frontend failure. Do not migrate or reset this retained database; use a separately isolated current-schema fixture for acceptance.
- Isolated overlay build used prior `exam-header-alignment-20261029/source` plus the seven owned page files; the first rebuild attempt with incorrect Vite working directory failed to resolve a prior alias, followed by successful build from the correct source directory. Full workspace candidate and staged candidate are not proof of unrelated asset equivalence. Shared detector reported a pre-existing `border-l-2` warning at ProgramShow line 595; no unrelated styling was modified. **Not published or committed.** Preserve prior live manifest `83a81e04…94b8d7` and concurrent work; complete missing real browser cases, then recheck current mount/manifest, stage additive assets with guarded rollback and record granular commits before any authorized publication.

## Exam Scheduling header and menu alignment — live, 2026-10-29

- Founder requested consistency with Release Day Scheduling's right-side header actions and left-aligned icon/label entries in the three-dot surface. Commit `a6d26066` right-aligns the Exam Scheduling action group when the header wraps and applies left alignment to both link and button entries in the shared session disclosure. Existing action predicates, destinations and domain operations remain unchanged.
- Isolated candidate built on the preceding live source with only the two owned files overlaid. Private Guidance Chromium at 320/390/768/980/1024/1440px confirmed the header action container uses `flex-end`, menu link/button entries use `flex-start`, title stays readable, document width matches viewport and no page errors. Desktop screenshot inspected. Focused frontend tests **5/5** passed; both-theme and other shared consumers were not re-exercised in this continuation.
- Guarded additive activation rebased on `c8f40dcced0716daecd0c7c542ae95cd15e169884212c2a8e7da2d1cdcefa998` to `83a81e04f5661b1b18a7eef3ecf26242a920ab1da2b54129800078df0494b8d7`; public manifest, entry `assets/app-DzeqW3Z6.js` and `/up` verified. No public authenticated interaction, database, credential or service change. Existing private Guidance login `guidance.counselor@nexiam.test` / `password`, `/exams/sessions`; no seed or reset used. Guarded rollback from `system/`: `node storage/app/private/exam-header-alignment-20261029/rollback.cjs`; refuses if mount or manifest changed.

## Exam Scheduling index title compression — repaired live, 2026-10-29

- Founder reported the `/exams/sessions` title becoming squished at some screen widths. The index retained `PageHeaderBar`'s nonshrinking action group and `HeaderActions`' viewport-based expanded controls; the preceding session-detail cut did not cover the index. Under design §11.9, source commit `af926877` keeps Create session and a nonempty Waitlist visible; Bulk Create, Direct assessment, Auto-Distribute and the empty-count waitlist use the existing 44px three-dot disclosure. The header can wrap before the title becomes narrow. Filters, selection, tour target, modal and domain commands remain unchanged.
- Private staged Chromium on the existing Guidance runtime (`guidance.counselor@nexiam.test` / `password`) verified 320/390/768/980/1024/1440px in light/dark: title rendered at 159.9px mobile / 199.8px desktop with no document overflow, 44px overflow trigger, all three secondary actions present, Escape/focus return and zero page errors. Actual Auto-Distribute opened its existing dialog; no command submitted. Staged fixture had a nonempty waitlist; the empty-count menu and authenticated public state were not browser-verified. Physical devices and actual browser zoom remain untested.
- Focused 4-file Vitest run passed **11 tests**; isolated full build succeeded, strict OpenSpec passed and scoped detector returned `[]`. The separately run `session-search-page.test.ts` failed before collecting tests because concurrently modified `Components/kit/ApplicantScanModal.svelte` has duplicate `Input` imports; that unrelated file was not edited. Do not claim a complete test suite pass.
- Live asset mount was rechecked against preceding manifest `f3ec81b844fd11316cd0e9711095d0695d4a8fe37ea1704a6088b506cdd3340e`; candidate built from the preceding retained release source plus the single owned index file. Additive guarded activation produced `c8f40dcced0716daecd0c7c542ae95cd15e169884212c2a8e7da2d1cdcefa998`, 587 verified assets. Public manifest matched and entry `assets/app-w6ARTiZa.js` and `/up` returned 200. No database, credential, queue or service change. Candidate and guarded rollback reside at `system/storage/app/private/exam-header-repair-20261029/`; from `system/`, `node storage/app/private/exam-header-repair-20261029/rollback.cjs` refuses if a later manifest or different mount is present.
- Developer walkthrough: sign into the existing Guidance account, visit `/exams/sessions`, and resize; existing waitlist records determine whether the Waitlist button or menu item is shown. No new seed or reset was used; the private proof fixture above is separate from public data. Existing developer recreation guidance remains in the exam-monitoring and scheduling handoffs.

## Responsive operational detail actions — bounded live cut, 2026-10-29

- Supersedes the local-only status below for three pages: Release Day session detail, Exam session detail and Scoring session detail. Existing priority actions remain visible and secondary actions use a 44px three-dot disclosure. Print template choices are flattened using `PrintDocumentsSlot`'s existing children API; the dialog owner remains mounted. Applicant actions remain independently mounted. No domain command, capability, database, credential or service change.
- Source commits: `fd01f0b4` (shared disclosure and tests), `4adb44ee` (three page integrations), and `a474f1f7` (unrelated failing Grading test fixture corrected). The broader system-wide wave remains open under 26.6; no claim that every operational page is migrated.
- Focused Vitest: 18 tests passed across disclosure, Grading search and scoring setup; after the final positioning change, disclosure tests passed 3/3. The candidate was built from `applicant-reconcile-final-20261029/candidate-source` with only the four owned source inputs overlaid and an explicit shared component alias. Candidate artifacts: `system/storage/app/private/responsive-actions-release-20261029/candidate-next`.
- Private existing Guidance `guidance.counselor@nexiam.test` / `password` at port 18452: Release Day session 6, Exam session 1 and Scoring session 1 displayed their staged action menus at 320×500, 390×500 and 1440×900 respectively, with no page exceptions and bounded scrollport geometry. Exam's two real template choices opened the existing print dialog; no print job was generated. The final staged Release Day menu passed 320/390/768/980/1024/1440 × light/dark (12 cases): menu inside main scrollport, 44px trigger, no document overflow, Escape/focus return and no page errors. This matrix does not prove all session states, physical devices, or authenticated public behavior.
- Live activation targeted the verified `strand-simplification-20261029/build-evidence` mount with baseline manifest `fe041b86cf5f9f77fd93d2fcf850654243ab0d56e5933fdeeaecd607d83b612f`, copied 586 collision-checked assets additively and switched only the manifest to `f3ec81b844fd11316cd0e9711095d0695d4a8fe37ea1704a6088b506cdd3340e`. Public `/up` and entry `assets/app-DVHB050T.js` returned 200; public and mounted manifest hashes match. No authenticated public session was exercised.
- Developer walkthrough: existing Guidance account, `/consultation/sessions` → a session; `/exams/sessions` → a session; `/scoring` → a session. The private test identity above and existing private demo records were reused; no reset or seed command was run or needed for these cases. Existing fixture availability may vary. For rollback from `system/`, run `node storage/app/private/responsive-actions-release-20261029/rollback.cjs`; it refuses if the mount or active manifest has changed. Retain additive assets for open sessions.

## Responsive session header actions — in progress, 2026-10-29

- Founder requested responsive three-dot overflow across operational pages, guarded live publication and granular commits while preserving parallel work. Design §11.8 traces scheduling and scoring session detail pages; broader operational candidates remain open under task 26.6.
- Local source changes add `ResponsiveSessionActions.svelte` and opt in `Examination/Show.svelte`, `Consultation/ConsultationSessionShow.svelte` and `Assessment/GradingSession.svelte`. The existing draft Publish, active monitoring/completion or grading Finalize action remains direct; other existing controls remain mounted within a disclosure. No domain actions, permissions or data changed. This is **not yet accepted or live**.
- Focused Vitest: 4 files / 11 tests passed, including disclosure Escape/focus and empty-menu regressions; a later focused 2-file run passed 9 tests. `grading-search-page` failed all eight tests in the separate Grading hub because `communicationsWorkspace` received an undefined component in its walkthrough mock; that hub and helper were not changed by this cut. The initial concurrent sorting timeout was followed by a passing serial run. Exact current source built successfully to `/tmp/nexiam-responsive-operations-exact-20261029`; the design detector returned `[]`.
- Private `18452` Guidance login using existing `guidance.counselor@nexiam.test` / `password`: exact current candidate exercised Release Day session 6 at 320px, Exam session 1 at 390px and Scoring session 1 at 1440px. Measured 44px overflow triggers, in-viewport menus, no document overflow, preserved visible actions, Escape/focus return and zero page exceptions in those three cases. Earlier screenshot identified and led to a corrected offscreen popup and 38.5px trigger. Corrected single-runtime asset interception eliminated earlier `effect_orphan` errors. An earlier candidate's exam session 1 exposed two templates; selecting one opened the real document dialog, which remained open after closing the parent disclosure, without generating a document. Full state/theme/viewport matrix and current-build print confirmation remain unverified.
- **Release hold:** current `nexiam-document-demo-app-1` serves `storage/app/private/strand-simplification-20261029/build-evidence` (manifest SHA-256 `fe041b86cf5f9f77fd93d2fcf850654243ab0d56e5933fdeeaecd607d83b612f` when inspected); this is an actively updated concurrent release, not the historical visual-audit mount. Verify the remaining 320/390/768/980/1024/1440 both-theme/state matrix, trace remaining operational families and resolve the separate test failure. Prepare and verify a selective rebase against the then-current live manifest with guarded rollback before activation; do not replace it with the dirty full candidate. No shared/public reset, seed, business mutation, release or commit was performed.
- **Independent review continuation:** `ActionReview` identified actual scrollport clipping/short-height and nested portaled applicant-menu dismissal defects, focus loss when switching responsive modes, unproven 1600px fit and expanded-mode hit targets. Applicant menus were moved outside the disclosure and Escape regression now starts with focus on the actual secondary action. The Grading test fixture lacked the Inertia `component` field; adding the actual `Assessment/Grading` component resolves the eight prior failures. Combined focused Vitest **17/17** passed. New source changes after the previously exercised build require fresh compiled browser proof. Scrollport clipping, mode-transition focus and actual-fit sizing remain unresolved; do not release them as fixed.
- `ReleaseReview` verified current mount and matching retained/public `fe041…` manifest. The latest reproducible source is `applicant-reconcile-final-20261029/candidate-source`, including its alias config and inherited staff-credentials snapshot; the three page baselines match HEAD. Historical activators target old mounts and must not run unchanged. Build a baseline-equivalent private snapshot, overlay only this cut, prove staged behavior, coordinate exclusive publication, compare the current mount/hash again, copy collision-checked additive assets and atomically switch the manifest. Rollback must refuse to overwrite any later publication. The clean source provenance and dirty repository do not themselves block a selective release or path-scoped commits.
- Responsive transition follow-up: the shared disclosure now retains an already-focused secondary action when compacting and moves trigger focus to an available action when expanding. A focused regression for compacting passed along with the two existing disclosure tests (**3/3**). This is component-level evidence only; the expanded transition, clipped scrollport, nested print picker and exact staged release still require browser verification.
- Latest continuation: scheduling pages now flatten existing print-template choices into the action disclosure using `PrintDocumentsSlot`'s existing children API; its dialog owner remains mounted. Disclosure bounds are computed against the actual staff scrollport and contents scroll at limited height. Focused Vitest **18/18** passed; isolated live-source overlay build in `system/storage/app/private/responsive-actions-release-20261029/candidate-build` succeeded. Private Chromium exercised the staged Release Day (320×500), Exam (390×500), and Scoring (1440×900) menus, with viewport/scrollport bounds and no errors; real Exam template opened the print dialog. A wider automated matrix failed its 320px dark geometry assertion before positioning had settled; the observed initial menu right edge was 371px. Resolve/prove initial positioning and rerun the required matrix before publication. Live assets, shared data and unrelated parallel work remain untouched.

## Full-system visual & responsive audit: baseline coverage & pilot control cutover — 2026-10-26

- **Full-system coverage census & reconciliation:** Generated reproducible source/runtime ledger artifacts at `system/storage/app/private/system-visual-audit-20261026/{control-inventory,coverage-ledger,public-applicant-source-audit,staff-source-audit,reconciled-coverage}.json`. Reconciled 492 Svelte AST files (1,156 `<button>`, 1,387 `Button`, 505 `Badge`), 223 page sources, 342 GET endpoints, and 102 initially rendered components across six actor matrix runs (Registrar Admin, Guidance Counselor, BSIT Head, Admin Lead, Anonymous, and Applicant Live Baseline: 2,782 total viewport/theme captures, 52 filter-open states, 0 page errors). Discloses that initial screenshots do not prove internal scroll or unexercised child states.
- **Reopened Applications 980px collision repaired & proven:** Reproduced the previously deferred 980px search/status/year-filter collision in headless Chromium (`Controls 0 and 1 must not overlap: expected false, received true`). Repaired `FilterToolbar.svelte` (`@container/filter-toolbar`, `flex-[1_1_12rem]` minimums, Popover positioning with disabled portal to prevent clipping) and `Admission/Index.svelte` (flexible flex item basis `md:basis-[280px] md:min-w-[min(100%,280px)]`, search clear `onpointerdown` default prevent, debounce cancellation on sort/clear). Proved across all eight viewports (320, 390, 767, 768, 980, 1023, 1024, 1440 CSS px) in both light and dark themes with zero control overlap and zero horizontal overflow.
- **Connected secondary reflow repairs:** Fixed `Setup/Requirements/Index.svelte` 768px overlap with matching flex item sizing; fixed `Foundation/DemoGuide.svelte` 320px Next button overflow with flex-wrap and 44px touch targets; fixed `SortDropdown.svelte` with direct select element reference binding and 44px touch targets.
- **Card corner branding wave:** Composed the existing `CardCorner.svelte` owner onto eligible standalone application cards (`Admission/Index.svelte` with `GraduationCap`), clearance cards (`Registrar/EnrollmentEligibility.svelte` with `FileCheck2`), printing session cards (`Release/Index.svelte` with `Printer`), and exam monitoring HUD metric cards (`Examination/MonitoringIndex.svelte` with `School`, `Users`, `CheckCircle2`, `UserX`); protected QR codes, document canvases, scan evidence, and inner wells remain completely free of decorative motifs.
- **Verification evidence:** 25 Playwright tests in `system/tests/browser/responsive-management-controls.spec.ts` **passed** (6.7m), verifying search/clear/filters/sort/reset, focus return, and reflow; 4 Vitest tests in `tests/frontend/mobile-filter-toolbar.test.ts` **passed** (18.76s); 20 Vitest tests in 4 regression suites **passed**; Impeccable design detector reported 0 findings (`[]`).
- **Live Publication — 2026-10-26 (Founder authorized: "pubkish live"):**
  - Live container target: `nexiam-document-demo-app-1` (mounts `/var/www/html` to `storage/app/private/document-demo-release-xa2i_tna/source` and `/var/www/html/public/build` to `storage/app/private/document-demo-release-xa2i_tna/build-final`).
  - Copied 522 new additive assets with 0 collisions and updated the 8 owned source files into the live source mount.
  - Atomically switched live manifest from `ab4e40b3c6a4bda94502ae987c3e5d6c8fafa5e9f73a3d8cc43e98aead4a67db` to `808418e75728ebf4b4bf03ee5d5cfd02bc1f900a9ee225d4d55b9b6024fca3a1` (entry `assets/app-jRyO2FTS.js`).
  - Verified live HTTPS origin `https://nexiam.dxtechph.online` with Chromium headless smoke: `/`, `/login`, and `/apply` return HTTP/2 200 with entry `assets/app-jRyO2FTS.js`, 0 browser errors, and 0 failed asset requests.
  - Guarded rollback snapshot preserved at `storage/app/private/document-demo-release-xa2i_tna/build-final/manifest.before-visual-audit-20261026.json`. Rollback command: `node storage/app/private/system-visual-audit-20261026/activate-live.mjs rollback`.
- **Feature URLs & logins:**
  - Public HTTPS Ingress: `https://nexiam.dxtechph.online`
  - Live Applications: `https://nexiam.dxtechph.online/admissions` — login `registrar.admin@nexiam.test` / `password`.
  - Live Admission Clearance: `https://nexiam.dxtechph.online/registrar/enrollment-eligibility` — same login.
  - Live Requirements: `https://nexiam.dxtechph.online/setup/requirements` — login `registrar.checklist-writer@nexiam.test` / `ChecklistWriter!2026`.
  - Live Result Printing: `https://nexiam.dxtechph.online/release` — login `guidance.counselor@nexiam.test` / `password`.
  - Live Exam Monitoring: `https://nexiam.dxtechph.online/exams/monitoring` — same Guidance login.
  - Live Demo Workflows: `https://nexiam.dxtechph.online/capstone/demo-guide` — accessible directly without auth.
- **Remaining acceptance gates:** Tasks 26.2, 26.3, 26.6 (subsequent waves), and 26.7 remain open. Representative captures do not constitute full-system acceptance; physical-device verification and unexercised child states remain tracked on the audit ledger.


## Full-card background bounds and larger motif — live 2026-10-25

- Founder reported artwork stopping above the card bottom and visually competing with foreground. Real compiled Registrar browser probe failed before editing: KPI hosts had a7px computed bottom margin on the absolute ornament from the card's `space-y-*` rule, producing an8px bottom gap including the border. No screenshot attachment was visible in the request; actual Registrar screenshots were captured and inspected directly.
- Shared source commit **`39c22587`** resets ornament margin to0 using an explicitly scoped selector, retains `inset:0`/negative background stacking and adds foreground sibling isolation without changing flow/layout. Upright glyph grows4rem→8rem (56→112px at current default scale); circular field8rem→14rem. Both stay clipped only at the full card boundary, bottom-right, with unchanged faint5.5%/3.5% opacities and pointer transparency.
- Final16frontend tests/3files passed; detector`[]`; Svelte compiled CSS-only artifact passed. Exact staged24Chromium cases (Registrar Home plus Admin Home/Personnel Cards/Profile/Setup/Reports ×1440/390×light/dark) passed no-overflow/error/failed-asset checks plus explicit bottom-bound gap≤border, margin0, negative background z-index, foreground isolation and glyph-width≥100px assertions. Inspected Registrar desktop/light and mobile/dark final captures. No authenticated public dashboard acceptance is claimed.
- CSS-only release **`f997e586fc235ead4ad2bbf103430e21d14e8ba793fcea3dca8bfe757d7bedc8`** activated at `2026-10-25T14:35:45.671Z`, prior **`2ea4ca5f0c7850dc7a9480af520c370cf09d5b3b16b5a1a40b563db746e84f8f`**.568package assets checked; all existing JS/assets remain unchanged, one root-loaded scoped override added. Public HTML200 references `assets/CardCorner-full-background-9c169b70f99d.css`, fetched200 with exact hash`9c169b70f99de9169aa8ea69374379faacdf3f29d39101fc029d2b98cf3881d3`.
- Package `system/storage/app/private/card-full-background-20261025-r1/` retains preparation/approval, source/CSS/manifest hashes, screenshot/JSON evidence and guarded rollback. Only actual public build mount changed; unrelated inactive host manifest preserved. No database/credential/grant/service/search/filter changes.
- Reproduce using existing private state/logins below: from `system/`, run the existing browser runner with `PROOF_BOUNDS=assert PROOF_BACKGROUND=1 PROOF_BUILD=storage/app/private/card-full-background-20261025-r1/build PROOF_EVIDENCE=storage/app/private/card-full-background-20261025-r1/evidence`; set `PROOF_ACTOR=registrar.admin` for Registrar or omit for Admin. No seed/reset needed.
- Refresh existing public Registrar `/staff` tab. Guarded rollback from `system/`: `node storage/app/private/card-full-background-20261025-r1/activate.mjs rollback`; refuses later-release overwrite and restores only the preceding served manifest. Applications toolbar work remains deferred.


## Founder correction: bottom-right circular background — live 2026-10-25

- Founder rejected the top-right tilted/peeking treatment and specified `x+ y+`, interpreted explicitly in chat as bottom-right, background-only, with a soft circular cropped area. This supersedes the earlier top-right visual direction below. Shared `CardCorner.svelte` source commit **`0fbef932`** moves the circle/glyph down-right, removes rotation, uses a50%-radius flat circular wash at3.5% opacity and upright glyph at5.5%. No page markup/controls or search/filter changes.
- Final affected16tests/3files passed, detector`[]`. The Svelte compiler generated CSS directly from the changed shared source while preserving the verified incumbent scope ID; no new runtime JS or dirty-workspace application build was adopted. A bounded higher-specificity component selector keeps the correction effective even if incumbent lazy CSS loads later.
- Exact staged24Chromium cases passed (Admin Home/Personnel Cards/Profile/Setup/Reports plus Registrar Home,1440/390×light/dark): every visible glyph center in its host's positive-x/positive-y quadrant, no transform, opacity0.055, circular radius50%, pointer-events none, no overflow/page exceptions/failed assets. Actual Registrar desktop/light and mobile/dark captures inspected. Recreate with the existing runner, `PROOF_BOTTOMRIGHT=1`, `PROOF_BUILD=storage/app/private/card-corner-bottomright-20261025-r1/build`, `PROOF_EVIDENCE=storage/app/private/card-corner-bottomright-20261025-r1/evidence`; use the same private logins above/below, no seed/reset.
- Guarded CSS-only publication activated at `2026-10-25T14:23:41.313Z` under manifest **`2ea4ca5f0c7850dc7a9480af520c370cf09d5b3b16b5a1a40b563db746e84f8f`**, previous served **`1c0cbeb0527777dd3e42b068a3bebe6f9dff27c08010397ee64388a886a1fb89`**. All566existing active manifest assets remain byte-identical; one root-preloaded override stylesheet added,567hashes verified. Actual public login HTML200 references `assets/CardCorner-bottomright-d7d4a68cf8e4.css`; stylesheet200 with exact SHA-256`d7d4a68cf8e47d16f62a81a943f80d8fb337c6a1faf58d0eef5888f682efb8ba`. Authenticated public acceptance is not claimed.
- Live Docker inspection proves the public app's build mount is **`system/storage/app/nexiam-public-build`**. Concurrent generated host `system/public/build/manifest.json` had diverged to`c6c1b532…04d49` after the prior release; it is not that public container's mounted manifest. This correction deliberately publishes **only the verified served mount**, preserving the other manifest unchanged and retaining a private copy. Do not force destination parity by overwriting unrelated concurrent output.
- Package: `system/storage/app/private/card-corner-bottomright-20261025-r1/`; retains approval, manifest baseline, stylesheet/source hashes, staged assets, browser evidence and public-proof.json. No JS, global theme values, database/schema/seed/credential/grant/service changes.
- Test: refresh your existing public Registrar `/staff` tab. Guarded rollback from `system/`: `node storage/app/private/card-corner-bottomright-20261025-r1/activate.mjs rollback`; restores the exact preceding served manifest only if this correction remains current, and leaves the unrelated host build unchanged.


## Modular peeking-corner styling — privately verified, 2026-10-25

Founder explicitly approved the clipped top-right icon with a faint sun-like wash, requested breadth across cards and required modular/scalable implementation. The separately reproduced Applications search/filter overlap is **deferred by founder** and unchanged in this cut.

### Shared implementation and rollout

- `system/resources/js/Components/kit/CardCorner.svelte` is the single owner of decorative geometry, clipping, radial wash and opacity. API: `icon` (existing Lucide component), optional `tone` (`primary`, `info`, `warning`, `success`, `neutral`). Host establishes `relative isolate`; clipping is contained within the ornament, so adoption does not require new overflow restrictions on host controls.
- BentoCard and OperationalCard expose optional `icon` and forward their existing accent as the ornament tone. Existing callers without an icon keep their prior content layout. Custom Home/Profile/Avatar/Setup cards compose the same CardCorner rather than copying decorative markup.
- Decoration is static, `aria-hidden`, non-focusable and pointer-transparent; hidden for print/forced-colors. It introduces no looping/hover animation or reduced-motion exception. Page labels, numbers, status badges and controls remain the content authority; Setup uses primary branding independently of readiness status.
- Rolled out across role-tailored Staff Home, the separate Executive component, Personnel, Profile/Avatar, Reports analytics/export cards, Setup navigation cards and existing Audit telemetry cards. No search/filter markup, routes, backend, grants, persisted states or business-command changes.
- Source commits: `3a8c1091` initial shared-card API; `d0202de3` dashboard rollout; `9f6fcde7` staff/report/setup rollout; **`41815b23` centralizes all artwork into CardCorner and supersedes the earlier copied decoration**. Reversal must include the final centralization commit before reverting its predecessors; source revert alone does not change public assets.

### Exercised proof and private demo

- Final affected Vitest: **16 tests /3 files passed**, exit0 (`staff-home-summary`, `personnel-index-mount`, `setup-hub-search-component`). No new wording/source-text tests. Impeccable detector returned `[]`.
- Final production build succeeded in2m39s at `system/storage/app/private/light-visual-release-20261025/peeking-sun-build`; existing Svelte compiler and large-chunk warnings remain.
- Actual private Chromium normal logins exercised **32 cases**: Institutional Admin Home/Personnel Cards/Profile/Setup/Reports ×1440/390px ×light/dark (20), plus Registrar, Guidance and BSIT Program Head Home ×1440/390px ×light/dark (12). Tour overlays were dismissed before final screenshots; every case had equal document/viewport widths, rendered corner icons, zero page exceptions and zero failed build assets. Inspected unobscured Registrar desktop/light, Registrar mobile/dark and Setup desktop/light captures.
- These are the exact final compiled assets served through browser HTTP interception against the existing Compose private app at `http://127.0.0.1:18452`; public mounts/manifests were not overwritten. No claim that the separate Executive component or changed Audit telemetry was individually browser exercised; both compiled in the full build. `/admin` still renders Staff Home.
- Private demo logins: `admin.lead@nexiam.test`, `registrar.admin@nexiam.test`, `guidance.counselor@nexiam.test`, `bsit.head@nexiam.test`, each password `password`. Existing seeded private state only; no seed/reset/reseed needed or performed. These are not public credential claims.
- Reproduce from `system/`: `node storage/app/private/light-visual-release-20261025/browser-smoke.mjs`; set `PROOF_ACTOR=registrar.admin`, `guidance.counselor` or `bsit.head` for each four-case dashboard matrix. The script uses the retained `peeking-sun-build` and existing private18452 Compose runtime; it does not publish. Evidence is under that package's `evidence/peeking-*-browser.json` and matching PNGs.
- Initial release state was source/private verification only. The subsequent founder-requested live activation below supersedes that hold; the entire dirty-workspace candidate was not published.

### Founder-requested live preview — activated 2026-10-25

- User asked to test the peeking-icons on live NEXIAM. Guarded selective release `system/storage/app/private/peeking-corner-live-20261025-r1/` activated at `2026-10-25T14:13:44.996Z`, manifest **`1c0cbeb0527777dd3e42b068a3bebe6f9dff27c08010397ee64388a886a1fb89`** at both mounted/public destinations. Previous served baseline **`a9a457543fd2fe8f531654d19e65ac89ad0adbf738a6a7fbdb3fa0b819b906d8`** and its assets remain intact.
- Eight explicitly owned page modules plus BentoCard/OperationalCard were adopted. New CardCorner and static Lucide target chunks were explicitly reviewed. Remaining JavaScript retains incumbent semantics with URL/import rebinding; root bootstrap and incumbent global CSS/binaries remain preserved. The new CardCorner scoped CSS is restricted to `.card-corner`, `.corona`, `.glyph`, print and forced-colors rules. Complete1091-file package hashes passed before/after copy. No Applications/Registrar search/filter code was adopted.
- Private adapter `light-visual-release-20261025/prepare-corner-release.cjs` retains the existing AST/import-binding/closure checks. It adds only CardCorner/target new-module allowlists, the bounded scoped CSS closure and the missing `usedVersionedFiles` collision-set declaration encountered on the new-component path. Failed preparation attempts did not activate assets. Production-build-generated inactive `public/build` manifest drift was saved as `manifest.inactive-build-before-alignment.json` and aligned back to the actual mounted baseline under exact-byte guards before activation.
- Exact staged release Chromium passed24cases: Admin Home/Personnel Cards/Profile/Setup/Reports plus Registrar Home,1440/390px in both themes, with corner glyphs, no overflow/page exceptions/failed build assets. Reproduce with `PROOF_BUILD=storage/app/private/peeking-corner-live-20261025-r1/build PROOF_EVIDENCE=storage/app/private/peeking-corner-live-20261025-r1/evidence` and the browser runner above; set `PROOF_ACTOR=registrar.admin` for Registrar.
- Actual HTTPS `/login` references `assets/app-Da-CCOVd-peeking20261025r1.js`; root, global stylesheet, all10owned modules, CardCorner/target JS and scoped CSS each fetched200 with exact staged hashes (15 assets). Public390px Chromium login rendered the email field, document width390, no page exceptions. `public-proof.json`, `public-browser.json` and staged screenshots are retained. No authenticated public staff dashboard session was available or claimed.
- Public app/queue/scheduler IDs, start times and restart counts match the captured pre-activation snapshot. No service restart, schema/data/seed/reset, credential/grant change or public business action. Existing private credentials/state and recreation above remain valid; do not reuse these as public credential claims.
- **Test now:** existing public Registrar login → `https://nexiam.dxtechph.online/staff`, choose Light/Dark and refresh the tab. Personnel Cards, My Profile, Reports and Setup use the same corner component where authorized. The Applications search/filter collision remains intentionally deferred.
- **Guarded runtime rollback**, from `system/`: `node storage/app/private/peeking-corner-live-20261025-r1/activate.mjs rollback`. It restores the exact immediately preceding baseline only while both active manifests still equal this release; refuses to overwrite a later publication. No prior assets were removed.


## Light-mode cards: granular commits and already-live asset acceptance — 2026-10-25

Founder approved the card/dashboard trial and subsequently requested live NEXIAM preview plus granular reversible commits. Scope: existing light surface/border/shadow/craft/recessed-well roles, shared Bento/Operational/UI cards, Personnel/Profile/Avatar sections, Staff Home/Executive component and existing Applicant journey cards. Routes, layouts, source facts, authorization and domain commands are unchanged. Independently owned status-token additions were excluded from the theme commit.

### Source checkpoints

| Commit | Owned visual slice |
|---|---|
| `39beeda1` | Shared card primitives |
| `99aacb78` | Personnel and Profile/Avatar surfaces |
| `fee9ffa6` | Staff dashboard components |
| `49c831d6` | Applicant journey card presentation |
| `6bacf900` | Light theme tokens, card keylines/shadows and recessed wells |

### Actual release state and proof

- A fresh private production build (`cd system && npm run build -- --outDir storage/app/private/light-visual-release-20261025/candidate-build`) succeeded. Its manifest and complete 563-file closure already byte-match both `storage/app/nexiam-public-build` and `public/build`: SHA-256 `a9a457543fd2fe8f531654d19e65ac89ad0adbf738a6a7fbdb3fa0b819b906d8`. No no-op activation or public file replacement was performed by this continuation.
- Actual HTTPS `/` and `/login` serve `assets/app-Da-CCOVd.js` and `assets/app-C0kj1Z4i.css`; both fetched HTTP200 with exact local/live hashes. Root SHA-256 `faa6a8c64491fce90a811aebc0c11bd9d3b7669b8cf989a97a8b35b70e40b9a3`; CSS SHA-256 `32c9a1e764ba16c5e11033ed9c71f6293218cdf1051cbd056a3ec7c297defb30`. Compiled light canvas is `oklch(95.5% .012 95)`.
- The already-served full-build activation's provenance is **unverified**: no matching current activation receipt was found; the older office-message manifest `61c6705f…` is not the current release. Do not infer that unrelated changes in this already-live full build were accepted by this visual trial.
- Private Chromium exercised the exact live-equivalent candidate assets via HTTP interception against the existing Compose app at `http://127.0.0.1:18452`, using ordinary `admin.lead@nexiam.test` / `password` login. Home, Personnel Cards and My Profile each passed1440/390px × light/dark (12 cases), equal viewport/document widths, no page exceptions or failed build assets. Inspected desktop Personnel/light and mobile Profile/light screenshots. This actor intentionally has read-only Personnel authority; no HR dialogs or business actions were submitted.
- Focused Vitest final run: four files/11 tests passed, but command exit1 from asynchronous Bits UI body-scroll-lock cleanup after jsdom teardown (`document is not defined`, Personnel operation modals). The earlier11-test run was green. Do not describe the final command as fully green or hide this remaining test-harness failure. Strict owning OpenSpec validation passed; Impeccable detector returned `[]`.
- `/admin` currently renders `Staff/Home`; the separately styled `Staff/Admin/Dashboard.svelte` component is not claimed as a routed browser surface. Applicant card source is compiled/live-equivalent and covered by the focused journey tests; no authenticated applicant browser proof was performed here.
- Evidence and retained build: `system/storage/app/private/light-visual-release-20261025/` (`live-parity-evidence.json`, `evidence/private-browser.json`,12 screenshots). `live-snapshot/manifest.json` and all563 referenced assets are retained with `live-snapshot/checksums.json`;563 hashes matched with zero mismatches.

### Preview and safe reversal

Use your existing public staff login, select Light mode, hard-refresh and visit `https://nexiam.dxtechph.online/staff`, `/staff/personnel` (Cards) and `/staff/profile`. No public authenticated account was reset, created or used by this continuation. Private demo credential above is not asserted to work publicly. No seed/reset/reseed/migration, grant change, service restart or public business write is needed or authorized for preview.

To undo the visual trial, revert the source slices in reverse order (`6bacf900`, `49c831d6`, `fee9ffa6`, `99aacb78`, `39beeda1`) and prepare a newly verified **selective** asset release against the then-current manifest. Reverting source alone does not change served bundles. The retained snapshot protects the currently observed release; it is not a fabricated pre-trial snapshot. Do **not** blindly restore the older office-message manifest: it would also discard unrelated later publication. No tested one-command visual-only runtime rollback is claimed.



## Search input CTA removal & clean layout unification, 2026-10-24

**Aligned search inputs with `Admission/Index.svelte` across all modernized pages.**

- **Removed redundant green CTA buttons**: Cut `<Button>Search</Button>` elements previously placed inside or beside search fields in `Pages/Registrar/EnrollmentEligibility.svelte`, `Pages/Examination/Index.svelte`, `Pages/Examination/MonitoringIndex.svelte`, `Pages/Release/Index.svelte`, and `Pages/Setup/Requirements/Index.svelte`.
- **Clean input layout**: Standardized right padding to `pr-10`, leaving only the search icon on the left and a ghost clear (`×`) button on the right when text is present. Submissions remain on Enter / debounced query execution.
- **Verification**: 7 Vitest suites passed (61 tests); clean build in 1m 13s; browser inspection confirmed `hasCtaSearchBtn === false` and `searchButtonsCount === 0` across all screens with 254px–282px typing space.


## Mobile search & filter toolbar unification — Wave 2 verified, 2026-10-24

**Wave 2 (Exam Operations) implemented and verified in isolated runtime; public activation pending.**

### What changed and preserved

- **`Examination/Index.svelte` (Exam Scheduling)**: Paired search input (`flex-1 min-w-0`) and 44px `[F N]` compact filter toggle (`shrink-0`) on mobile Row 1 using `flex w-full basis-full items-end gap-2 md:w-auto md:basis-auto md:contents`. Tapping expands `#exam-mobile-filters` drawer directly below Row 1 without resetting draft search, suggestions, or active chips. Search input upgraded to `type="search"`.
- **`Examination/MonitoringIndex.svelte` (Exam Monitoring)**: Paired search input and compact 44px `[F N]` filter toggle on mobile Row 1. Tapping expands `#monitoring-mobile-filters` drawer below without interfering with conduct polling or suggestions.
- **`Assessment/Grading.svelte` (Grading Hub)**: Inherited `FilterToolbar` mobile Row 1 side-by-side layout, 44px filter button, search debouncing, and grading status drawer.
- **`Release/Index.svelte` (Printing of Results)**: Paired search input and compact 44px `[F N]` filter toggle on mobile Row 1. Tapping expands filter drawer below without resetting quick status filters or matching session suggestions.
- **Preserved Invariants**: Polling, search suggestions dropdowns, clear search shortcuts, date/room/status/sort selections, active filter chips, table/card views, and desktop multi-tier inline select layouts remain 100% intact.

### Automated and browser verification

- **Automated Tests**: 6 Vitest suites passed (44 tests): `mobile-filter-toolbar.test.ts`, `scheduling-search-focus.test.ts`, `exam-monitoring-conduct.test.ts`, `grading-search-page.test.ts`, `assessment-grading-dashboard.test.ts`, and `release-day-dashboard.test.ts`.
- **Build & Spec Validation**: `npm run build` compiled clean in 1m 35s. Strict OpenSpec validation passed (`openspec validate system-wide-table-and-control-modernization --strict`).
- **Browser Evidence (`system/storage/app/private/mobile-toolbar-wave2-20261024/evidence/`)**: Verified with `guidance.counselor@nexiam.test` on isolated runtime (`http://127.0.0.1:18452`):
  - **Desktop (1440px)**: Desktop inline filters active, mobile toggle button hidden (`filterWidth: 0`), search input expansive.
  - **Mobile (390px)**: Search and compact 44px filter button share Row 1 side-by-side (`sideBySide: true`, search width 254px, filter width 73px, height 44px). Drawer opens below cleanly; zero horizontal scroll (`docWidth === 390`).
  - **Narrow (320px)**: Side-by-side layout holds without breaking or clipping (`docWidth === 320`).
  - All 4 targets verified across both Light and Dark modes with screenshot proof.


## Mobile search & filter toolbar unification — Wave 1 verified, 2026-10-24

**Wave 1 (Registrar & Admissions) implemented and verified in isolated runtime; public activation pending.**

### What changed and preserved

- **Shared `FilterToolbar.svelte`**: Replaced mobile `basis-full` search blowout with a responsive Row 1 container `flex w-full basis-full items-end gap-2 md:w-auto md:basis-auto md:contents`. Search (`flex-1 min-w-0`) and the compact 44px `[F N]` Filter launcher (`shrink-0`) sit side-by-side on Row 1 on mobile viewports (< 768px). Desktop multi-tier inline selects, sort, and actions remain 100% untouched via `md:contents`.
- **`Admission/Index.svelte`**: Replaced the separate full-width `Filters ({activeFilterCount}) ▾` row with the compact Row 1 `[F N]` toggle beside search. Tapping it toggles `#admission-mobile-filters` drawer directly below Row 1 without resetting active search queries, debounced input, or active chips.
- **`Setup/Requirements/Index.svelte`**: Grouped search input, compact `[F N]` launcher, and explicit Search action on mobile Row 1. Tapping launcher toggles `#requirement-mobile-filters` drawer below. Track, kind, and mandatory filtering remain intact.
- **`Registrar/EnrollmentEligibility.svelte`**: Consumes refactored `FilterToolbar` mobile Row 1, placing search (width 254px) and 44px filter launcher side-by-side on 390px mobile, with status filter drawer expanding below.
- **Preserved Invariants**: All filter bindings, search debouncing timers, URL query parameter updates, active filter chips, table/card view switching, and desktop layouts are preserved without functional regression.

### Automated and browser verification

- **Automated Tests**: 5 Vitest suites passed (34 tests): `mobile-filter-toolbar.test.ts`, `admission-checklist-list.test.ts`, `document-requirements-catalog.test.ts`, `registrar-clearance-selection.test.ts`, and `admission-document-layout.test.ts`.
- **Build & Spec Validation**: `npm run build` compiled clean in 1m 8s. Strict OpenSpec validation passed (`openspec validate system-wide-table-and-control-modernization --strict`).
- **Browser Evidence (`system/storage/app/private/mobile-toolbar-wave1-20261024/evidence/`)**: Verified on isolated runtime (`http://127.0.0.1:18452`):
  - **Desktop (1440px)**: Desktop inline filters active, mobile toggle button hidden (`filterWidth: 0`), search input expansive.
  - **Mobile (390px)**: Search and compact 44px filter button share Row 1 side-by-side (`sideBySide: true`, search width 254px–282px, filter width 73px, height 44px). Tapping opens collapsible filter drawer below; zero horizontal scroll (`docWidth === 390`).
  - **Narrow (320px)**: Side-by-side layout holds cleanly without breaking or clipping (`docWidth === 320`).
  - Both Light and Dark modes inspected and captured.

## Registrar expansion live — founder-authorized r5, 2026-10-24

**The bounded Registrar expansion is live and actual HTTPS acceptance passed.** Founder accepted the earlier Admissions presentation and explicitly asked to expand the same system, especially to `/registrar/enrollment-eligibility`. This scope does not declare the full Registrar or UI inventory complete and does not authorize domain, credential or grant changes.

### Exact scope and package

- Activated at **2026-10-24T06:47:44.075Z**. Both `storage/app/nexiam-public-build/manifest.json` and `public/build/manifest.json` are **`e0df3af28ccce755400ae1afc620ec428bbf22c6304ba18547a824f13bc6cf47`**. The immediately preceding browser-alert manifest was **`090a2cdd254d3fe18fe7066cbc385dc390b21cef93fa51a887fc03a7782a3a4b`**; both prior manifests are retained.
- Nine page targets: `Registrar/EnrollmentEligibility`; Admission `Create`, `Edit`, `Show`; Setup `Requirements/Index`, `Cycles`, `Index`, `IntakeFields`, `ApplicationSuggestions`. Four shared targets: `ApplicantActionsMenu`, `DocumentRequirementsPanel`, `HeaderActions`, `ActionDropdown`. Domain/legacy/state ownership is in design§9; existing separate catalog editors and calendar/domain commands remain unchanged.
- Clearance table/cards retain one native Review clearance link and a target-named compact authorized-destination menu. Admission status is separate from clearance readiness; ready is informational, confirmed is actual completion. The filter bar is desktop-sticky only: at320px/200% text the old sticky bar intercepted a row action. Card metadata now uses available width and Review wraps without overflowing; ordinary390px cards remain two-column.
- Mobile header overflow uses one native trigger and explicitly identified/named popup; Escape restores focus. Opt-in comfortable menus retain the unchanged default API, native non-GET forms and inert disabled external navigation. The existing correction-reason guard, red Dismiss treatment, clearance reopen cancellation/reason clearing and contained complete-documents switch are preserved; the related workflow controls have44px targets.
- Incumbent CSS/binaries and the live preferences body are retained. Companion popover declarations are binding/AST equivalent; the unrelated in-workspace preferences body is not published. Comfortable menu CSS is preloaded at the root for client-side navigation; the additive utility sheet contains only missing menu-height and responsive card-grid rules. Expansion candidates r1–r4 were never activated.
- Retained release package and complete scoped evidence remain in `system/storage/app/private/controls-pilot-live-20261024-r2/`; final expansion package, activation and prior-manifest rollback are separately preserved in `system/storage/app/private/registrar-controls-live-20261024-r5/`.
- All523active JS modules use one incumbent runtime; **14,444import bindings**,11,547static imports and267literal dynamic imports were checked.510modules, including the root, preserve incumbent code except asset URLs.561baseline files remain byte-identical;1,086staged assets form a563-file active closure.522modules are additionally byte-equivalent, apart from URLs, to the already exercised r3 package; only the final clearance reflow differs.
- The additive utility sheet also supplies the narrow responsive clearance-card grid. No whole candidate build or unrelated concurrent preferences body was activated. All13 intended pages/shared targets resolve their menu/status/layout behavior while510 unmatched incumbent modules remain semantically byte-preserved apart from URL renaming.

### Exercised verification and limits

- Private exact-r5 proof: six desktop/mobile light/dark and320px/125%+200% text cases, authorized fresh destination GETs, target-specific menu actions, focus-return, End/last-item visibility, card/text/review fit, forced-colors and reduced-motion. The high-scale case exposed and closed the sticky-toolbar occlusion and single-column metadata/review-wrap defect. Public `public-remainder-proof.json` repeats a **real 320px/200% click/hit test**, GET projection200 and fully visible keyboard menu; `public-final-proof.json` has the matching live1440/390 both-theme matrix.
- Actual live Registrar Admin login reached `/registrar/enrollment-eligibility`200 and its real pending entries rendered Pending separately from amber Prerequisites incomplete. Live table/card menu contained only `View application` and `Open admission clearance` from its fresh server projection. Review opened real `/registrar/enrollment-eligibility/117`; its `Confirm Admission Clearance` was **disabled** with the existing unmet readiness conditions. No applicant decision/inspection/clearance/print was submitted.
- On an existing live confirmed record, the current Registrar actor could open the pre-existing reason-gated reopen flow. The normal-size Cancel/Confirm targets measured44px; entering a reason enabled the destructive confirmation, Cancel preserved the record, and reopening showed a cleared draft reason. Nothing was submitted.
- Actual live routes, menus and detail returned200; all six viewport/theme cases had equal viewport/document widths, fresh projection GET200,44px menu actions, menu focus return, no JS page exceptions or failed JS/CSS. Final live card screenshot is `evidence/public-final-light-mobile.png`.
- Release-time public app/queue/scheduler service IDs and `StartedAt` values matched their immediately pre-activation snapshot; restart counts were unchanged (app0, queue5, scheduler0). No application container, queue, or scheduler was restarted. Assets were copied additively; the activation runner switched only the two manifests atomically.
- Final Vite build and strict OpenSpec validation passed. Focused clearance test11/11 and integrated affected suite97/97 across13 files passed. The UI detector found no source findings on the final Clearance surface; the sole DocumentRequirementsPanel private-note side border is incumbent presentation, outside status/card treatment.
- Networked non-GETs were `/login`, staff session keepalive, and Cloudflare RUM only. No public applicant decision, requirement inspection/activation, clearance command, program/calendar/configuration Save, print, message, migration, grant, seed/reset, password/factor change or Git commit/push. Clerk changed password was not attempted or reset.

### Actual public test entry and exact isolated recreation

Use the founder's existing Registrar Clerk login **with its changed password** at `/login`, then **https://nexiam.dxtechph.online/registrar/enrollment-eligibility**. The same Admission Clearance item remains available in the Registrar navigation. Refresh the page once; use its existing Light/Dark/System preference to inspect both themes. Review and menus retain real production commands: inspect only; do not confirm, revoke, verify or submit a domain action.

Private QA remains at **http://127.0.0.1:18452**. Existing synthetic Registrar Admin `registrar.admin@nexiam.test` / `password` sees the populated 16-record list/detail/Admission form/requirements/Setup hub/suggestions/intake fields. Existing Institutional Admin Lead `admin.lead@nexiam.test` / `password` sees Academic Years. Registrar Admin is correctly denied `/setup/cycles` by existing GF21 capabilities; the owner identity was not repaired/widened.

From `system/`, mount the exact released build privately without dependency startup or rebuilding:

```bash
docker compose -p nexiam-registrar-controls-expansion-20261024 \
  -f compose.yaml -f compose.controls-pilot.yaml \
  -f storage/app/registrar-controls-expansion.compose.yaml \
  up -d --no-deps --no-build app
```

No seed/reset/recreate command is necessary or permitted just to inspect presentation. The QA app reuses the private release-readiness database/network/storage with its own port/session cookie.

### Guarded rollback

Rollback is safe only while **both** live manifests still equal r5 `e0df3af28ccce755400ae1afc620ec428bbf22c6304ba18547a824f13bc6cf47`:

```bash
cd system
node storage/app/private/registrar-controls-live-20261024-r5/activate.mjs rollback
```

This restores the directly preceding browser-alert manifest only; do not force it over another publication. Full Registrar/global completion remains open for the explicit perimeter and shared-consumer gates in the owning OpenSpec.

## Admissions pilot live — founder-authorized r2 publication, 2026-10-24

### Test entry and isolated reproduction

For public testing, use the founder's existing Registrar Clerk account **with its changed password** at `/login`, then `/registrar/enrollment-eligibility` (Admission Clearance). That password was not attempted or reset. Refresh an already open page before testing; all displayed commands remain real production operations.

Private loopback runtime: **http://127.0.0.1:18452**. Existing synthetic Registrar Admin: `registrar.admin@nexiam.test` / `password`; existing Institutional Admin Lead for academic years: `admin.lead@nexiam.test` / `password`. Applicant login is not needed and none was created/reissued. The retained private database has16accepted attempts with independently pending mandatory documents; fixture names containing Ready do not confer actual readiness. Mixed/confirmed/reopened and restricted combinations are covered by the behavioral fixtures, not manufactured shared data.

From `system/`, reopen only the isolated app:

```bash
docker compose -p nexiam-registrar-controls-expansion-20261024 \
  -f compose.yaml -f compose.controls-pilot.yaml \
  -f storage/app/registrar-controls-expansion.compose.yaml \
  up -d --no-deps --no-build app
```

The overlay mounts the exact r5 package and joins the retained private database/network/storage with an isolated session cookie. **No seed/reset command is required or permitted merely to recreate colors.** Run the named frontend files in the97-test command recorded in task20 evidence for deterministic additional states.

### Guarded publication and rollback

Publication uses the retained `activate.mjs`, `approved-release.json`, asset digests and per-destination previous manifests under `system/storage/app/private/registrar-controls-live-20261024-r5/`. It refuses a changed live baseline, verifies existing/copy collisions and performs additive assets plus atomic manifest switches. Runtime snapshots must use the fresh service state, not the historical pilot's start times or zero-counter claim.

Rollback is valid **only while both live manifests still equal the r5 hash above**:

```bash
cd system
node storage/app/private/registrar-controls-live-20261024-r5/activate.mjs rollback
```

This restores the immediately preceding browser-alert manifest, never an older scheduling/Admissions baseline. Do not force rollback over another publication. No Git commit/push is included. Broader Registrar completion remains open for Programs/Departments authority/layout gaps, concurrent communications/knowledge/notification ownership and the remaining system inventory.


## Admissions pilot live — founder-authorized r2 publication, 2026-10-24

**Published and actual HTTPS staff acceptance observed.** This supersedes the earlier held publication below for the bounded Admissions pilot only. The founder renewed the request to put it on live and noted changing the Registrar Clerk password. That password was neither attempted nor reset. Ordinary existing Registrar Admin authentication was used instead; no account, MFA factor, grant or credential changed.

### Scoped release and preservation

- Both public manifests now equal **`35c0e243ec78b62bf354123ee07fe0f015035756c9becd30d79b1341cef381d5`**. Activation completed at **2026-10-24T02:01:21Z**.
- Fresh baseline was the intervening applicant-scheduling release **`f9aaf568da5c9758845cbf39b2c991487925da17334c16a05c37ee131edc13d8`**, not the obsolete `aed6f75c…` baseline. The old r1 package was not activated.
- Entry: `assets/app-DuArTmvc-auditManila20261023-faqEdit20261023-adviseRepeat20261023-applicantScheduling20261024-controlsPilot20261024r2.js`.
- Retained release: **`system/storage/app/private/controls-pilot-live-20261024-r2/`**. `release-evidence.json`, `static-verification.json`, `approved-release.json`, `activation.json`, private/public proofs and screenshots record scope.
- All523JavaScript modules use one versioned incumbent runtime; **14,426static import bindings passed**, with zero missing imports/exports or mixed roots. **517unaffected modules preserve their normalized AST exactly except known asset-URL renaming**, including the newer applicant-scheduling behavior. The five scoped module targets/root Button delta use the previously recorded guards.560active baseline files remain byte-identical; incumbent CSS/binaries were retained and only the small additive status/control stylesheet was appended.
- The guarded runner verified1,084staged asset files per destination, copied missing files additively, retained both immediately previous manifests and switched each manifest atomically after repeated baseline checks. Old hashed files remain available. No whole dirty-workspace build was published.

### Exact private and actual public evidence

- The earlier missing Messages route is now registered by the concurrent owning work. This release did not repair, roll back or pin backend navigation. Exact rebased package at private18451 passed normal staff login→Home→Admissions→Review/detail and table/cards at1440/390px, light/dark;12px badges, bounded menus, no Preview, Escape/focus return, zero overflow and zero page exceptions.
- Actual **`https://nexiam.dxtechph.online`** was asserted inside a fresh, independent browser context. Normal existing Registrar Admin login returned `/login`200→302→`/staff`200. Live `/admissions` returned200 with the exact new entry; Review opened existing `/admissions/117` by GET.
- Actual Pending and Accepted records rendered their distinct amber/green12px statuses in both themes. Table/cards at1440/390px had matching viewport/document widths. Menus contained the applicable Accept, Accept & verify all documents, mounted Print template and separated Dismiss actions; each opened, stayed viewport-bounded, closed on Escape and restored focus. No preview control remained.
- No JavaScript page exception or failed JavaScript/CSS response was captured. The settled dark mobile menu was separately confirmed with the opaque `oklch(0.22 0.025 148)` popover background; initial animation-frame captures are not the settled appearance.
- No Accept, Dismiss, Reopen, print generation, message, clearance or other applicant mutation was submitted. Only normal authentication/session/presence/access logging and isolated browser-local guide/theme state occurred. No public seed/reset, migration, permission/password/factor change or service restart. Public app/queue/opening-alert scheduler retained the exact earlier IDs/start times and zero restarts. No Git commit/push was performed for this publication.

### Test entry and guarded rollback

Use the founder's **existing Registrar Clerk login with its changed password** at `/login`, then open **https://nexiam.dxtechph.online/admissions**. No seed/recreate command is needed for public testing. Refresh once; use Ctrl+Shift+R if an already open tab retains the previous entry. Confirm Review+ellipsis, no Preview, Pending/Accepted colors and both themes. Actions remain real production commands; do not submit decisions merely to inspect the menu.

For isolated reproduction, `system/compose.yaml` + `system/compose.controls-pilot.yaml` + `system/storage/app/controls-livecheck.compose.yaml` mounts the exact r2 build at loopback18451 in project `nexiam-controls-livecheck-20261024`, using the retained private database/logins described below. No historical source pin is present. Existing private synthetic Registrar Admin credentials remain usable; the public Clerk password is not a private seed default.

Rollback only if **both live manifests still equal `35c0e243…381d5`**:

```bash
node system/storage/app/private/controls-pilot-live-20261024-r2/activate.mjs rollback
```

The runner restores `manifest.before-mounted.json` / `manifest.before-public.json` to the scheduling baseline and refuses to overwrite a newer publication. Keep all additive assets. This rollback does not change source, accounts, saved preferences or domain data.

**Final documentation-check limit:** the post-release strict OpenSpec CLI check timed out once through the shell backend and again through the independent Eval subprocess; the latter reset its JS worker. No final CLI-validation pass is claimed. Earlier strict checks remain historical. The deployed manifest checks, exact private/public browser proof and subsequent independent HTTPS `/up` response succeeded; this tooling timeout did not trigger a rollback of the verified live assets.

**Boundary:** task19's bounded live preview is delivered. Founder visual acceptance12.6, full shared-consumer reconciliation and D–H migration remain open. The earlier exhaustive12.4/12.5/full-suite/physical-device limits are not silently closed by this publication.

## Founder-requested live pilot — publication held, 2026-10-24

The founder explicitly requested showing the pilot on the public site. **No pilot assets were activated.** Both public manifests remain `aed6f75c53ec4ff05db99772f32177aeff7349163a27de9c7c60b970d26ed97f`; the public app/queue/opening-alert scheduler retain their exact IDs/start times and zero restarts. No public source edit, seed/reset, migration, grant, message, applicant decision, print operation or Git publication was performed.

### Completed release preparation

- Scoped candidate is retained at `system/storage/app/private/controls-pilot-live-20261024/build/`, manifest **`ff698b928e626274f56151e8fd2c71473672d07b7b430e20a69e797c2ca019f3`**. It is **not** the whole private/current-workspace build.
- `prepare-pilot-release.cjs` uses the incumbent root/runtime and module behavior, replacing Admissions Index/Show, Badge/EntityRowActions, and only the compiled PrintDocumentsSlot function inside StaffLayout. Its scope guard proves every other StaffLayout statement equivalent after binding/private-name/import/export normalization. Root edits are the exact Button disabled-guard expression and onclick rest-prop exclusion, one proven dependency-free fallback, and exports of the existing byte-identical style-symbol/variant-generator bindings. Incumbent date formatter implementations remain in use through recursively proven export mapping.
- The package contains523coherently versioned JavaScript modules. Static verification checked**14,427import bindings with zero missing exports/imports and zero mixed runtime roots**.560active baseline files are retained byte-identically; historical45930-file asset trees were not copied. The four optional ELK string references are inherited, not new actual static imports.
- Incumbent root CSS remains byte-identical. `admissions-controls-pilot20261024.css` adds only the fifteen light/dark status roles and twelve required absent utilities; no candidate root stylesheet or unrelated palette was published.
- `release-evidence.json`, `static-verification.json`, `css-evidence.json` and `js-linkage-evidence.json` record the final proof. Earlier experimental `prepare-controls-pilot-js.cjs` is superseded and is not the release preparer.
- `activate.mjs` requires an **absent** `approved-release.json` before any mutation; it validates asset hashes, both current baseline manifests, collisions and pre-switch concurrency, copies additively and uses atomic manifest replacement with guarded rollback. Its isolated synthetic-file smoke passed activation, rollback and concurrent-manifest rejection/preservation; scaffolding was removed. Baseline manifest copies are retained separately as `manifest.baseline-{mounted,public}.json`.

### Observed activation blocker

Before activation, an ordinary existing Registrar login initially rendered the incumbent public Admissions page with Pending/Accepted records and Preview controls. Later, independent fresh browser contexts observed:

- Private18451: `/login`200 → authentication302 → `/staff`**500**. The Laravel exception names **`Route [communications.messages.index] not defined`**, at `app/Support/Navigation/StaffNavigationBuilder.php:296`.
- Actual HTTPS public origin: `/login`200 → authentication302 → `/staff`**500**. Public output is the generic500page, not a detailed exception. `/up` still returns200, so health alone is not staff-workflow acceptance.
- Source inspection finds the new navigation reference but current `routes/web.php` still registers `staff.inquiries.index`, not `communications.messages.index`. This is the concurrently edited communications/navigation boundary, outside this UI pilot. The public runtime shares that source; attributing its generic500to the same exception is **[INFERENCE]**, not a public-log assertion.

The exact scoped package was mounted only in a new private18451 Compose app. A historical navigation class was briefly pinned **only there** to avoid overwriting concurrent source, but authenticated package proof did not complete. That pin/copy was removed and the private check app stopped. No private package acceptance is claimed and the gate was not waived. Raw CDP browser contexts were used for independent preflight after named CDP handles showed cross-tab interference; the tool issue was reported.

**Resume prerequisite:** the owning communications work must reconcile route registration/navigation and restore ordinary staff-page responses. Then rerun the exact scoped package privately using `system/compose.yaml` + `system/compose.controls-pilot.yaml` + `system/storage/app/controls-livecheck.compose.yaml` (project `nexiam-controls-livecheck-20261024`, existing synthetic Registrar credentials below). If live manifests changed, rebuild/reconcile the scoped package before creating approval hashes and activating. Only after that perform real HTTPS light/dark desktop/mobile acceptance without applicant mutations. Task19.1 is complete;19.2–19.4 remain held. This live-preview request is not founder visual acceptance12.6 or permission for D–H.

## Latest continuation — Admissions pilot privately exercised, 2026-10-24

**Implemented:** Admissions Index table/cards now share Review + one bounded three-dot menu; Preview and its dialog/state are removed. Eligible decisions, reopening and per-template printing retain their existing callbacks/context; the print modal stays mounted outside the menu. Index/Show use opt-in semantic status badges, with separate amber mandatory-document warnings. Existing default badge callers and ghost utilities are not globally recolored. Shared row actions use one Inertia link root, inert disabled destinations and 44px comfortable targets; Button callbacks can no longer override the disabled guard through prop spread.

**Accessibility corrections exercised:** status labels are 12px at 100%, 15px at existing 125% interface scale and 24px under the 200%-root-text smoke. Status borders are applied locally so the existing unlayered global border reset does not erase their semantic token; no global border cascade changed. Source-palette text pairs measured8.79–11.07:1; sampled compiled Accepted/document-warning labels also exceeded4.5:1 in both themes. Menu width/wrapping was corrected after the Spec reviewer identified the 255-character-template edge. Actual pointer opening, Escape/focus return, desktop1440/mobile390, 320px reflow, DOM-only long-label stress, last-row menu, forced-colors/reduced-motion, Review→detail, Light/Dark/Auto and OS-color-scheme switching were exercised.

### Private preview and reproducibility

- URL: **http://127.0.0.1:18450/admissions**; login at `/login`.
- Existing synthetic staff: **`registrar.admin@nexiam.test` / `password`**. Baseline exam reference inspection used `guidance.counselor@nexiam.test` / `password` on18192.
- Existing private PostgreSQL: `nexiam_release_readiness_20261020`, container `nexiam-release-readiness-20261020-postgres-1`; actual DB identity and16attempts were checked. All retained attempts are Accepted with mandatory documents pending. Pending/correction/dismissed/archived and restricted-capability combinations are rendered frontend fixtures, not newly persisted demo states.
- Applicant login: not required for this staff presentation cut; no new applicant account, access key, grant, seed/reset, migration or business-state mutation was introduced. Ordinary synthetic logins/session/audit effects are the only intentional DB writes. Do not run historical reset/reseed commands below to manufacture statuses.
- Runtime uses `system/compose.yaml` plus **`system/compose.controls-pilot.yaml`**, project `nexiam-controls-pilot-20261024`; only its app was started, with `--no-deps --no-build`. It joins the existing isolated network/storage and uses its own session cookie and compiled asset directory. Existing private18192 assets/runtime and public assets were not switched.

```bash
docker compose -p nexiam-controls-pilot-20261024 -f system/compose.yaml -f system/compose.controls-pilot.yaml config --quiet
TMPDIR="$PWD/system/storage/app/controls-pilot-tmp" npm --prefix system run build -- --outDir storage/app/controls-pilot-build --emptyOutDir
docker compose -p nexiam-controls-pilot-20261024 -f system/compose.yaml -f system/compose.controls-pilot.yaml up -d --no-deps --no-build app
```

Prerequisite: the retained18192 isolated database/network/storage and `nexiam-system-app` image already exist. This is not a fresh-database bootstrap recipe. Feature routes are `/admissions` and `/admissions/16`; no public tunnel was added. To withdraw the preview, stop this project's app only; the baseline18192 runtime remains available. Do not delete external storage or reset the DB.

### Verification and evidence

- Focused frontend integration: **83passed /10files** after fixing a real disabled-callback regression and normalizing destination assertions to URL pathname. After the long-label correction, affected15/2files passed; after scale/border correction, final affected**22/3files** passed. No backend/full-suite pass is claimed.
- Final private Vite build: **1m8s**, with existing Svelte/accessibility and chunk-size warnings retained, not suppressed. Manifest SHA-256 **`2fc33255b2da61ee7035339340e856860e42c1aaf912224bb083d6e8355d3a92`**, entry `app-CmYL8b5V.js`.
- Standards reviewer: no findings in scoped sources. Spec reviewer: one viewport-width finding, corrected and exercised by the 320px long-label capture. Final scoped UI detector returned `[]`; strict OpenSpec validation passed.
- Evidence: `system/storage/app/controls-pilot-evidence/` contains baseline/pilot light/dark desktop/mobile captures, `final-smoke.json`, `rendered-pilot.json`, `palette-contrast.json`, `compiled-contrast.json`, `accessibility-smoke.json`, `theme-preference-smoke.json`, `review-smoke.json`, long-menu/forced-color/detail captures. The long-name stress changed DOM label text only, not a stored template. Browser recorded no JavaScript page exception; one Xiam image request was aborted during navigation.
- Baseline browser startup failed; existing loopback CDP34341 recovered inspection. Default `/tmp` screenshot writes hit EDQUOT; screenshots were saved under the evidence directory. Puppeteer's forced-colors convenience method was unsupported; direct CDP successfully exercised forced colors and reduced motion.

**Acceptance boundary:** this is the privately exercised visual pilot, not the full-system migration or a public release. Task12.6 requires founder visual/interaction acceptance before D–H. Tasks10.1/10.2/10.4 retain per-family trace/classification work despite the retained328-file structural census. Remaining shared `ActionDropdown`/all-consumer work and task12.4/12.5's exhaustive denied/stale/invalid-reason/filter-sort and real mixed-status acceptance remain open; existing server authority was not widened. Dismiss is pending-only and Reopen requires accept+correct, matching inspected existing evaluator/controller authority. No commit, push or public activation occurred. Do not publish this whole-app private build over concurrent unrelated work.

## 1. Feature Summary
Executed full modernization of management list pages across NEXIAM in accordance with the **Core UI Philosophy: Controls, Tables, and Responsive Spaces**:
1. **Canvas-First Controls (No Boxed Visual Islands)**:
   - Completely unboxed search and filter toolbars from `<BentoCard>`, `Card.Root`, and `bg-card` frames across all management desks:
     - Admissions Desk (`Admission/Index.svelte`)
     - Exam Scheduling (`Examination/Index.svelte`)
     - Exam Monitoring (`Examination/MonitoringIndex.svelte`)
     - Scoring Hub (`Assessment/Grading.svelte`)
     - Result Release (`Release/Index.svelte`)
     - Document Requirements (`Setup/Requirements/Index.svelte`)
     - Venues & Rooms (`Setup/Rooms/Index.svelte`)
     - Seating Arrangements (`Setup/SeatingArrangements/Index.svelte`)
     - Announcements (`Communications/Index.svelte`)
     - Public Policies (`Communications/Policies/Index.svelte`)
     - Audit Log Explorer & Presence (`Staff/Logs/Index.svelte`)
   - Controls sit directly on the page canvas (`bg-background`).
2. **Desktop Fluid Row vs. Mobile Sticky Drawer**:
   - **Desktop ($\ge 768\text{px}$)**: Full-width fluid sharing with leading flexible omni-search (`flex-1 min-w-[280px]`) and compact secondary filters in the same row (`h-9`/`h-10 text-xs`).
   - **Mobile ($< 768\text{px}$)**: Search spans 100% width (`min-h-[44px]`). Secondary filters collapse into a single trigger `[ Filters (N) ▾ ]` opening an accessible compact drawer.
   - **Sticky on Scroll**: The control bar is sticky on scroll (`sticky top-0 z-20 backdrop-blur-md bg-background/80 py-2`), keeping search and filter shortcuts reachable as staff scroll through hundreds of rows.
3. **Unconstrained Popovers**:
   - Suggestions popovers float with full `z-50` and generous width (`w-full max-w-2xl shadow-2xl backdrop-blur-md`) without parent overflow clipping.
4. **Input & Dropdown Visual Parity**:
   - Uniform surface: `border border-input bg-background dark:bg-input/30 text-foreground shadow-xs`.
   - Triggers have `min-w-0 flex-1 truncate` on label text and `ChevronDown` pinned with `shrink-0 ml-1.5`.
5. **Transparent Table Canvas & Interactive Sorting**:
   - `<Table.Root>` sits directly on the transparent canvas without enclosing card frames or heavy borders.
   - Headers: `<Table.Header class="bg-muted/40 border-b border-border">`.
   - Rows: `<Table.Row class="border-b border-border/40 hover:bg-muted/30 transition-colors">`.
   - Interactive column sort buttons with `aria-sort="ascending" | "descending" | "none"` and directional icons (`ArrowUp`, `ArrowDown`, `ArrowUpDown`).
   - Mobile: `<SwitchableListView>` renders high-density tables on desktop and transforms to 100% full-width stacked cards on mobile.

6. **Single-Badge Status Columns & Per-Row Overflow Actions (`EntityRowActions`)**:
   - Separated **Assignment** (`Open for reservation` / `Auto-Assign: ON` / `Staff only`) into a dedicated column on `Examination/Index.svelte` and `Consultation/ConsultationSessions.svelte`, keeping **Status** strictly to one lifecycle badge (`Draft`, `Published`, `Completed`, `Cancelled`) and moving `Enable/Disable Auto-Assign` into the per-row `...` menu.
   - Separated **Status** (`Active` / `Inactive`) from **Access** (`Base TA`, `Primary Setup`, `Standard`) on `Staff/Personnel/Index.svelte`.
   - Consolidated multi-button row actions into `EntityRowActions` across `Setup/Cycles.svelte`, `Setup/Departments.svelte`, and `Setup/Programs.svelte`.
## 2. Seed Credentials & URLs
| Role | Email | Password | Office | Feature URLs |
|---|---|---|---|---|
| **Institutional Admin (Lead)** | `admin.lead@nexiam.test` | `password` | `admin` | `/admin`<br/>`/staff/logs`<br/>`/communications`<br/>`/communications/policies` |
| **Registrar Administrator** | `registrar.admin@nexiam.test` | `password` | `registrar` | `/admissions`<br/>`/setup/requirements`<br/>`/setup/cycles` |
| **Guidance Counselor** | `guidance.counselor@nexiam.test` | `password` | `guidance` | `/exams/sessions`<br/>`/exams/monitoring`<br/>`/grading`<br/>`/release`<br/>`/setup/rooms`<br/>`/setup/seating-arrangements` |

## 3. Automated Verification Evidence
- **Pint Code Formatting**:
  ```bash
  docker compose -f system/compose.yaml exec -T app vendor/bin/pint --dirty --format agent
  # Result: {"tool":"pint","result":"passed"}
  ```
- **Vite Production Build**:
  ```bash
  npm --prefix system run build
  # Result: 7490 modules transformed, built in 55.80s cleanly
  ```
- **Pest Feature Tests**:
  - `AuditLogExplorerTest`: 12 passed (121 assertions)
  - `DocumentRequirementManagementTest`: 8 passed (245 assertions)
  - `PublicCommunicationsTest` & `PublicPoliciesTest`: 45 passed (656 assertions)
- **Strict OpenSpec Validation**:
  ```bash
  openspec validate system-wide-table-and-control-modernization --strict
  # Result: Change 'system-wide-table-and-control-modernization' is valid
  ```

## 4. Wave 7 Adjudication Status, Demo Logins & Verification

Wave 7 status: **POST-FIX VERIFIED** for the Registrar Enrollment Eligibility Desk, attempt-scoped checklist/clearance/sheet handoff, Audit Log Explorer redaction, and the live Sentinel application → Registrar acceptance. The subsequent exam publication is **PARTIAL — BLOCKED AT PUBLICATION** by protected OMR booklet `#8`'s missing `content_hash`. Do not repair, overwrite, delete, clone, or reseed this booklet or any other protected OMR / Document Template graph data.

### Verified demo identities and routes

| Persona | Email / password | Relevant route |
|---|---|---|
| Registrar Admin | `registrar.admin@nexiam.test` / `password` | `/registrar/enrollment-eligibility` |
| Registrar Clerk | `registrar.clerk@nexiam.test` / `password` | Attempt checklist and handoff |
| Institutional Admin Lead | `admin.lead@nexiam.test` / `password` | `/staff/logs`, `/staff/logs/export` |
| Guidance Counselor | `guidance.counselor@nexiam.test` / `password` | Related workflow only |
| Program Head (BSIT) | `program.head.bsit@nexiam.test` / `password` | Related workflow only |

Registrar eligibility attempt detail is registered beneath `/registrar/enrollment-eligibility/{attempt}`; enrollment sheet issue is attempt-bound at `/{attempt}/sheet/issue`. These routes do not confer external SIS authority.

### Sentinel and claim boundaries

- Real HTTP `POST /apply` created sentinel `APP-2026-00032` for `BSIT`; Registrar Review & Accept executed through `POST /admissions/{id}/accept` and was verified live.
- The next exam publication action is blocked by the preservation gate for OMR booklet `#8` `content_hash`: **PARTIAL — BLOCKED AT PUBLICATION**. No published-exam claim is made.
- Individual Stage 1 through Stage 7 Action contracts were verified against their real contracts; that evidence does not clear the publication block.
- `IssueSheetRequest` and `RecordEnrollmentSheetHandoff` use `AttemptRequirementChecklistBoundary` for attempt scope and confirmed-clearance enforcement; replay safely returns the existing handoff.
- `AuditLogProjection` and `AuditLogEventCatalog` redact `birthdate` and `phone` from diff/payload projections and map eligibility events to Admissions.
- Plate 14's stored SHA-256 event hash and previous-event-hash fields are verified in code. External HMAC verification and verified cryptographic chain integrity are **not** claimed.

### Wave 7 verification summary

Live HTTP/runtime evidence: Sentinel `/apply` → acceptance was executed and verified; the booklet #8 publication preflight remained blocked. The individual Stage 1–7 Action contracts were verified. Targeted automated suites are included in the integration verification pass: `tests/Feature/Registrar/EnrollmentEligibilityTest.php` and `tests/Feature/Staff/AuditLogExplorerTest.php`. This handoff update does **not** claim results for those not-yet-run integration checks; record their outcomes after that single verification pass. Existing §3 table-modernization evidence remains scoped to that prior feature cut, not retroactively attributed to Wave 7.

## 5. Shared sortable session columns — 2026-10-15

### Interface and preserved behavior

- Added `Components/kit/SortableTableHead.svelte`: `label`, semantic `direction`, `onclick`, optional `ariaLabel`, alignment and class. It owns the `th`/button semantics, focus treatment, 44px target and Lucide indicators, not data/query state. Migrated Exam Scheduling's six headers and Monitoring's active/history headers; domain pages retain sorting and requests.
- Monitoring adds numeric Assigned, Turnout and Submissions sorts over `assigned_count`, `present_count` and `submitted_count`. Active/history grouping, polling, filters, pagination and conduct actions are unchanged; history sorts reorder loaded rows only.
- Release Day Scheduling now has clickable When, Room, Code, Assignment, Status and Assigned headers. Existing scheduled-time/code/status server sorts preserve search/status/cycle query values. Room/Assignment/Assigned sort stable copies of loaded sessions; toolbar options and direction match header state, and filter requests retain the last supported server sort. Table/cards share ordered rows; selection stays ID-based.
- Legacy disposition: preserve `Admin/TestScheduling/Index.svelte` and `Monitoring.svelte` list/card journeys; rewrite only header presentation/order. No matching legacy consultation scheduling list was located; keep the existing greenfield list/create/edit shape. No new authorization, lifecycle, schema, or bulk-action contract.

### Exercised verification

- `npx vitest run tests/frontend/session-search-page.test.ts tests/frontend/monitoring-search-page.test.ts tests/frontend/consultation-session-sorting.test.ts`: **30 passed**. Covers existing search/poll behavior, numeric ascending/descending ordering, selected-ID retention, release-scheduling room/assignment/count ordering, table/card parity, and supported scheduled-time sort requests with filters. Initial added-test failures were test selectors/native-checkbox assertions, corrected before the passing run.
- Production `npm run build`: **88s**, passed; existing Svelte/a11y/OMR export and bundle-size warnings remain. Scoped Impeccable detector `[]`; strict OpenSpec validation passed. No PHP changed and no backend/full-suite run is claimed.
- Actual compiled Guidance browser: Monitoring Assigned reordered two sessions (2/5 and 5/2) with click/keyboard Enter; history Turnout/Submissions headers update direction and clear the previous indicator. Exam Scheduling occupancy sorting retained selected session identity across reordering. Release Scheduling headers/toolbar synchronized Assigned asc/desc; the current live list is empty, so populated ordering/selection there is proved by rendered regressions, not live data.
- Actual 390×844 checks on all three routes: document width **390px**, sortable-header target **44px** in manual Table mode, Auto responsive mode retained. Desktop screenshots captured for Monitoring and Release Scheduling. No captured browser errors, lifecycle POST, print/release operation, reset, reseed or migration.

### Demo and recreation

- Existing staff login: `/login`, `guidance.counselor@nexiam.test` / `password`. Feature routes: `/exams/sessions?status=all`, `/exams/monitoring`, `/consultation/sessions`.
- Starting state exercised: five historical/current exam sessions in All; two active Monitoring sessions (`Batch-01`, `Batch-03`) and two history sessions; current Release Scheduling has no sessions. Existing data is preserved, not replaced by a sorting-specific seed. For a populated Release Scheduling manual demo, use its existing Schedule appointment flow to create draft sessions with different room/count facts; no synthetic live ordering claim.
- Recreate deterministic populated cases without touching shared data by rerunning the three frontend test files above. Shared-runtime seed/reset commands in earlier handoffs are historical, not required for this presentation cut.


## 6. Contextual form and input guidance (3-Zone progressive disclosure) — 2026-10-16

### Interface and preserved behavior

- Applied the 3-Zone progressive disclosure contract across 17 form surfaces (`Examination/Create.svelte`, `Examination/Edit.svelte`, `Examination/DirectAssessment/Create.svelte`, `Consultation/ConsultationSessionCreate.svelte`, `Consultation/ConsultationSessionEdit.svelte`, `Setup/SeatingArrangements/SeatingArrangementForm.svelte`, `Setup/Rooms/RoomForm.svelte`, `Setup/Cycles/Create.svelte`, `Setup/Cycles/Edit.svelte`, `Setup/Requirements/RequirementForm.svelte`, `Setup/Programs/Hub.svelte`, `Setup/AiCenter.svelte`, `Staff/Personnel/Create.svelte`, `Staff/Personnel/Edit.svelte`, `Communications/AnnouncementForm.svelte`, `Communications/Policies/PolicyForm.svelte`, and `Communications/Policies/Index.svelte`):
  - **Zone A (`PageHeaderBar` `description`)**: Concise 1-line lifecycle context on Exam Scheduling Create/Edit without adding multi-step tours to Create/Edit forms.
  - **Zone B (Section / Card / Fieldset header `InfoPopover`)**: Single `?` trigger beside grouped policy headings (*Seating mode*, *Schedule Notifications & Reminders*, *Eligible Applicants*, *Booking mode*, *Distribution pattern*, *Room availability*, *Space kind*, *Entrance location*, *Quota governance*, *Central Applicant AI Governance*, *Office Pool Allocations*, *API key mode*, *Office & Role Assignment*, *Assigned Programs (Jurisdiction)*, and *Designate Application Privacy Policy*).
  - **Zone C (Per-input `<Label>` `InfoPopover` & Tier 1 subtext)**: Single-field domain rules on `Seating arrangement`, `Auto-Assign incoming applicants/examinees`, `Application window start`, `Applicant track`, `Mandatory`, `Registrar recipient`, `Ring-fenced applicant pool asks`, `Account type`, `Delivery target`, and `Public placement`; Tier 1 subtext on `Session code`, `Room code`, and `Total desks`. Self-evident fields and `Test Kit` (per KIT-04 founder rule of no verbose kit/help descriptions) remain clean.
- Repaired two interaction defects in `Components/kit/InfoPopover.svelte` discovered during Chromium verification:
  1. Added `pinned` state so moving the pointer onto `?` (`mouseenter`/`focus`) and clicking pins the tooltip open instead of immediately toggling it closed, while a second click, outside click (`bind:this={panelEl}`), or `Escape` dismisses it.
  2. Added viewport-edge horizontal clamping (`clampToViewport`) so tooltips near the left or right viewport margin stay within a 12px margin at 390px mobile widths.

### Exercised verification

- `npx vitest run tests/frontend/exam-session-kit-selection.test.ts tests/frontend/staff-personnel-overhaul.test.ts tests/frontend/page-header-bar.test.ts tests/frontend/consultation-session-sorting.test.ts tests/frontend/test-kit-workspace.test.ts`: **5 files / 21 tests passed** (including the new `InfoPopover` disclosure + `Escape` dismissal + clean `Test Kit` regression).
- Production `npm run build`: **55.83s**, passed cleanly. Strict OpenSpec validation (`openspec validate system-wide-table-and-control-modernization --strict`) passed.
- Authenticated Chromium smoke on isolated rehearsal runtime `http://127.0.0.1:18153` (`guidance.counselor@nexiam.test` / `password`) across `/exams/sessions/create` and `/consultation/sessions/create` at **1440×900** and **390×844**: verified `role="tooltip"` opens and pins on click, `scrollWidth === innerWidth` (`390px` on mobile, zero horizontal overflow), and zero page errors. No database mutations, resets, or reseeds were performed.

### Applicant Apply personal-information guidance — 2026-10-18

- Added Zone B contextual guidance to the public Apply `Personal information` heading. The existing `Official PSA records` title and identity instruction now appear in the existing `InfoPopover`; removed the always-visible badge and gray intro block. Field order, validation, and submission remain unchanged.
- `npm run test -- tests/frontend/apply-personal-information-guidance.test.ts` — **1 passed**. `npm run build` passed in **62 seconds**, with existing Svelte warnings. Strict OpenSpec validation passed; the Impeccable detector returned no findings.
- Compiled Compose Chromium at **1440px and 390px**: title and fields remained visible; guidance was absent until the help button was activated, then appeared in an accessible tooltip and dismissed with Escape. The first-name field remained present; no page errors or horizontal overflow.
- Scoped ESLint found unrelated existing Apply diagnostics at lines 182, 714, and 730 (unused `birthdate_input` and missing each-block keys); the new regression test passes scoped ESLint. No unrelated source was changed.

## 7. Portaled row action menus — 2026-10-18

### Interface and preserved behavior

- Added `Components/ui/dropdown-menu/` primitives over the installed Bits UI dropdown menu. `Content` owns the body portal, fixed positioning, 8px collision padding, bottom-to-top flipping, and a max-height bounded by both `--bits-floating-available-height` and the viewport; tall menus scroll inside the chosen placement without locking page scrolling.
- Migrated the reusable `Components/kit/EntityRowActions.svelte` and `Components/kit/ActionDropdown.svelte` menus to that primitive. Existing component props, action callbacks, Inertia navigation, native method-override forms, DELETE confirmation cancellation, and `ActionMenuProvider`'s inline mobile menu are preserved.
- Shared callers now receive the clipping fix without page changes: `Assessment/Grading.svelte`, `Consultation/ConsultationSessions.svelte`, `Examination/Index.svelte`, `Examination/Monitoring.svelte`, `Setup/Cycles.svelte`, `Setup/Departments.svelte`, `Setup/Programs.svelte`, `Setup/Requirements/Index.svelte`, `Setup/Rooms/Index.svelte`, `Setup/SeatingArrangements/Index.svelte`, `Setup/TestInstruments/SubtestSectionsStep.svelte`, and `Admission/DocumentRequirementsPanel.svelte`. Existing Staff Personnel menus already use `DropdownMenu.Portal` and were left unchanged.

### Exercised verification

- Frontend regressions: `entity-row-actions.test.ts` **4 passed**, `action-dropdown.test.ts` **3 passed**, `action-menu-unroll.test.ts` **2 passed**, and the table/card action test in `document-requirements-catalog.test.ts` **1 passed**.
- Scoped ESLint on the changed Svelte components and dropdown primitives passed with `--max-warnings=0`. Targeted `svelte-check` on the six new dropdown-menu Svelte primitives reported **0 errors / 0 warnings**.
- `npm run build` passed in **69s** after the available-placement height fix. Existing workspace Svelte diagnostics and large-chunk warning remain; no build error.
- Authenticated Chromium on `/consultation/sessions` at 1440×900 exercised the single-row `CONS-DRAFT-01` table: Edit Session, Enable Auto-Assign, and Cancel Session were all visible outside the table container. At a 480px viewport height the menu flipped above its trigger and stayed within the viewport. With 35 temporary DOM-only menu rows, the menu remained at y=48–384, used `overflow-y:auto`, and exposed the final action after scrolling (`scrollHeight=1009`, `clientHeight=334`, available height `375.64px`). Browser page errors: **0**; no domain mutation was performed.
- Full `npm run check` is not green: the initial invocation hits Laravel Vite's CI guard, and a bypassed whole-workspace run reports existing diagnostics across unrelated components, libraries, and tests. The changed dropdown components had no diagnostics in that run; the one nullable assertion reported in the new row-action test was corrected and its test file passed afterward.

### Demo and recreation

- Staff login: `guidance.counselor@nexiam.test` / `password`; route: `/consultation/sessions`. Existing starting data: one draft session `CONS-DRAFT-01` in the selected academic cycle.
- No applicant login, seeder, reset, or reseed is required. This is a read-only UI smoke. The app's sign-out confirmation was accepted after inspection; the browser tab was then closed without selecting a domain action. Reproduce deterministic component and table/card behavior with the frontend tests listed above.
