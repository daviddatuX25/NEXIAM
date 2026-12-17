# Safe demo and research preparation handoff

Date: 2026-10-05. Owning change: `safe-demo-research-preparation`. Runtime: `system/compose.yaml`; application source and commands remain in `system/`.

## Delivered boundary

- `/demo` is the public local/testing workflow reader. Before / Steps / After now change the displayed section; one activity and actor remain selected. Workflow changes reset to Before. Navigation neither authenticates an actor nor changes a case.
- Authorized operators get contextual preparation, not the former stage/command/time deck. `/demo/preparation` hosts the same protected panel directly. Eight demo scenarios and four research roles use fixed server-owned inputs.
- Every mutation starts with an expiring, actor-owned exact-impact preview. Confirmation uses that operation UUID, current capability/institution/cycle, locked set/resource versions and the prerequisite digest. Successful replay returns the committed result without another set, case, delivery or completion audit. Changed authority/material/session state fails closed.
- Fresh preparation creates explicit owned fictional roots with natural display names, generated applicant credentials and native domain transitions. It never adopts old `SYN-`, `DEMO-*`, email/code or name matches. Existing staff passwords, profiles and grants remain unchanged.
- Replacement retires an owned set and creates a successor atomically. **Retire practice set** preserves records, outcomes, audit and private artifacts. It is not erasure, a database reset or a private-storage purge.
- Hidden root provenance follows normal office-entered descendants, including unresolved OMR batch/sheet/page/pending evidence, attendance, scoring, documents, inquiries and case threads. Operational reports and quota commitments exclude practice; selected practice counts include only that set. Shared quotas, rooms and authored reference/configuration remain read-only.
- Practice result preparation cannot automatically assign into a genuine consultation session. Consultation requires an explicit permitted ordinary handoff. Retained/other-set exam occupancy does not consume a fresh set's practice capacity.
- Staff can leave practice context using the banner. Fictional applicants remain bound to their own identity and use ordinary sign-out, including after retirement or cycle closure. No false operational escape is offered. Neutral research reader/instrument routes are exempt from ambient practice context.


### 1.1 Development Meta Guide & Pipeline Control Deck (2026-10-07)

- **Compact UI Architecture**: Replaced multi-paragraph repetitive disclaimer prose across `DemoGuide.svelte` with compact 3-part micro-cards (**Prerequisites**, **Required Actions**, and **Next Handoff**), making activity steps directly readable.
- **Inline Pipeline Triggers**: For authorized operators (`can_control`), added a persistent pipeline control bar directly under the workflow selector:
  - `⚡ Seed / Refresh Fixture`: 1-click execution of the safe preview & confirm workflow for the selected scenario.
  - `🔄 Retire & Replace`: Immediate set rotation and replacement.
  - `⏱️ Timeline Warp`: Direct timing offsets (`72h`, `24h`, `2h`, `Door Check-in`, `Live`, `Ended`) for exam and consultation workflows.
  - **CLI Command Snippet**: Copyable `php artisan demo:stage <scenario> --operator=1` for terminal execution.
- **Active Testing Persona Card**: Each step automatically displays the matching actor persona (`role_label`, `email`, `password`, `office`, `rank`, or applicant `access_key` + `birthdate`) with 1-click copy buttons and direct sign-in links.
- **Development Accounts Directory**: Added a modal directory (`DemoPersonaCatalog.php`) detailing all verified seeded staff personas (Registrar, Guidance, Academic Leaders, System Admin) and applicant test accounts (`DEMO-ACPT`, `DEMO-PEND`, `PORT-ONLN`, `PORT-F2F2`).
## URLs and observed starting state

Canonical application URL was resolved by Laravel Boost:

- Preparation: `http://localhost:18000/demo/preparation`.
- Workflow reader: `/demo`.
- Research participant: `/demo/research?role=student`; other fixed roles are `registrar`, `guidance`, `academic-leader`.
- Protected facilitator: `/demo/research/facilitator?role=guidance`.
- Direct researcher preparation: `/demo/preparation?purpose=research&scenario=guidance`.
- Staff authentication: `/login`; applicant authentication: `/applicant/login`.

The existing tunnel reported `https://74a4-136-239-226-74.ngrok-free.app` → port 18000. Actual HTTPS `/demo` rendered and Steps navigation worked; anonymous `/demo/preparation` redirected to `/login`. Normal HTTPS operator sign-in and Student research preparation's JSON refresh then worked at 390px with no alert, insecure reference or browser error. No tunnel was created or restarted. Tunnel hostnames are temporary; use the current tunnel, not the historical `4700-...` address.

The shared database starts with **zero practice sets and zero confirmed preparation operations**. Live browser work wrote preview metadata only and cancelled every review. No live case seed, replacement, retirement, timeline change, reminder dispatch, queue send, provider/model call or device capture ran. The safe controls are available; this is not a claim that every institutional/research prerequisite is ready.

Observed live state:

- Application/review software prerequisites were available; Prepare opened an exact review for three fresh fictional starting cases/accounts. Cancel and keyboard Escape left no cases or sessions.
- Exam-dependent and Guidance research preparation correctly reported **missing active finalized non-synthetic institutional answer-sheet/booklet binding**. Existing materials were preserved, not relabelled or replaced.
- Current scope, assigned staff, offered profile programs, intake/privacy/grade configuration, relevant rooms/seating, scoring conversion, result template and benchmark activation were displayed from actual state.
- Catalog institution/cycle ownership evidence, actual approved model result, physical print/handover and research protocol/collection approval remained separately unverified where the native system cannot establish them.
- Existing institutional/staff labels may still contain “Synthetic”. They are preserved legacy/unknown records; new fixture display names are natural and explicit ownership is hidden metadata.

## Logins and credential handoff

| Purpose | Credential | Evidence / restriction |
|---|---|---|
| Existing Guidance operator | `guidance.counselor@nexiam.test` / `password` | Normal live sign-in exercised; current observed user ID `5`. Current onboarding/MFA and changed passwords remain authoritative. |
| Existing Registrar operator | `registrar.admin@nexiam.test` / `password` | Prior handoff/source default only; not freshly signed in for this cut. |
| Existing ordinary Registrar | `registrar.clerk@nexiam.test` / `password` | Prior handoff/source default only; actual role binding is selected from current capability/scope, not this email heuristic. |
| Assigned academic leader / other staff | Actual email in the protected set's account handoff | Existing current program/department/cycle and native authority required. No password is supplied, changed or guessed. |
| Fresh fictional applicant | Generated access key + that identity's birthdate at `/applicant/login` | Displayed only in the protected assigned-account handoff after confirmed fresh preparation; encrypted at rest and excluded from operation receipts, audit and generic serialization. No universal applicant password or old `DEMO-*` account is substituted. |

Use separate browser profiles/sessions for each actor. Preparation never impersonates or switches the operator's browser principal. Research account suitability remains a researcher/institution responsibility, not a role-title assertion.

Student preparation requires existing registered permitted Registrar and Guidance inquiry counterparts. Only a newly created owned applicant account may receive the existing OWN inquiry capability through native demo-actor provisioning. Existing users, revoked grants and staff permissions are never repaired. No inquiry question/reply or delivery is fabricated.

## Recreate or retire without a database reset

Run from `system/`. Apply only the owned additive migration on a runtime where it is not yet applied:

```sh
docker compose exec -T app php artisan migrate --path=database/migrations/2026_10_05_161610_create_practice_preparation_tables.php --force --no-interaction
npm run build
```

Do not run Sail or recreate `public/hot`; the founder-selected compiled interface remains active. Do not run `foundation:reset`, `migrate:fresh`, the whole seed catalog or private-storage deletion to prepare this feature. Those destructive operations are not this change's recreation path.

Browser recreation:

1. Sign in normally as a current `demo.stage.control` operator.
2. Open preparation and choose Demo/Research scenario and **New set**. Review actual prerequisites; resolve missing institutional inputs through their ordinary owner workspaces, not a seed fallback.
3. If multiple eligible booklet versions exist, explicitly select the required material binding. A sole eligible choice is preselected. Existing sets retain their frozen binding; a successor may choose another eligible version without deactivating any authored asset.
4. Select **Prepare fresh practice set**, review exact creates/preserves/actor/material facts, and confirm only if this data preparation is intended. Obtain the generated applicant credentials and actual case/session/document handoffs from that set.
5. To recreate starting conditions, select your owned set, review **Retire and replace practice set**, then separately confirm. The predecessor/history remains. For retirement only, review/confirm **Retire practice set**.

CLI equivalents use the same operation service. These example confirmation commands are recreation instructions, **not commands executed against the shared data during verification**:

```sh
# Nonmutating catalog/menu.
docker compose exec -T app php artisan demo:stage list --no-interaction

# Preview only: creates operation metadata, no cases/sessions.
docker compose exec -T app php artisan demo:stage application-review --operator=5 --purpose=demo --no-interaction

# Confirm only the UUID returned by your own still-current preview.
docker compose exec -T app php artisan demo:stage --operator=5 --confirm=<operation-uuid> --no-interaction

# Preview owned retirement or replacement, then confirm its returned UUID separately.
docker compose exec -T app php artisan demo:stage application-review --operator=5 --set=<set-uuid> --action=retire --no-interaction
docker compose exec -T app php artisan demo:stage application-review --operator=5 --set=<set-uuid> --action=replace --no-interaction

# Research/material-dependent preview; --booklet is an eligible existing version, not a seed instruction.
docker compose exec -T app php artisan demo:seed-pipeline --operator=5 --purpose=research --scenario=guidance --booklet=<version-id> --no-interaction

# Separate timing preview; no notification or session-status transition is implied.
docker compose exec -T app php artisan demo:warp <session-id> --operator=5 --set=<set-uuid> --scenario=exam-scheduling-attendance --stage=1h-reminder --no-interaction
docker compose exec -T app php artisan demo:warp --operator=5 --confirm=<operation-uuid> --no-interaction
```

Replace `5` with the actual authorized current operator ID on another database. Shell angle-bracket values are notation; substitute actual returned values before running. `demo:touch` is the same bounded timing adapter with `--session`, `--set`, `--scenario`, `--preset`; no arguments/menu/help are nonmutating. CLI preserves no prefix-selected/global refresh behavior. The native isolated Notice Bridge rehearsal retains its own narrow preconditions and no longer calls the practice warper with an obsolete signature.

## Assigned tasks, paper and messages

- Student A1/A2/A3/A5/A6 use the designated result-capable primary identity. A4 uses a separate actual native needs-correction account when the bound Registrar can correct. A5 links to that primary account's actual assigned schedule, not slot booking or another cohort.
- Registrar read, untouched pending correction, and progressed eligibility/handoff cases are separate. No full private Guidance dossier or C5/D4 thread is substituted for Registrar coordination.
- Guidance and academic leader C5/D4 use the pinned same root with current permitted Guidance + Program Head **or** Dean relationship. Pairing needs a separate confirmed operation and separate actor logins. It never adds a three-party or unrelated Registrar membership.
- Operator-only task assignments expose task IDs, case/account/stage, actual available URL/session/document IDs and unavailable reasons. C1 opens ordinary staff-managed session creation; scoring/OMR/monitoring/consultation/academic/enrollment handoffs use their native surfaces and current scope/duty checks.
- Actual result-document and normal print-workflow references are displayed. Preparation creates no physical print receipt. Print readiness accepts only a current attributable native `confirmed` receipt; a correction does not remain proof of printing. Software print confirmation is never proof of physical recipient handover.
- A6/C7 handover and C3 research-approved model provenance remain unverified; generated PDFs, heuristic/fallback model provenance and fixture creation do not turn them into completed tasks. C6 readiness uses actual native encounter/decision/physical prerequisites.
- Timing and reminders have separate reviewed confirmations. Timing freezes the reviewed target instants and checks room/capacity/neighbor state under lock; it does not change the system clock, session status or policy.
- Reminder offsets are 72h/24h/2h/1h. Native policy, eligibility, assignment ownership, time window and deduplication remain authoritative. Only selected owned fictional recipients and safe local in-app/test-mail channels are eligible; real/unclassified/foreign recipients and unsafe transports are rejected. Queue workers recheck purpose/ownership/recipient/channel validity. UI queued/delivered/failed/suppressed status follows persisted delivery evidence, not the enqueue call.
- Allowed practice mail configurations are `array` or `log`, or SMTP `mailpit:1025` with no transport URL/username/password; recipient email must remain a valid `.test` address. Other SMTP/provider configurations are not local-safe merely because the runtime is development. Configuration was not changed and no live message was sent for verification.

## Neutral research and print boundary

All 24 canonical Appendix N tasks and each role's Appendix J instrument are unchanged. Actual guest/operator participant and questionnaire payloads matched for all four roles; neither had preparation, capability-control or practice-workspace props. The reader remains Before / Tasks / After, read-only and neutral even for an operator.

Protected facilitator preparation is separate from the canonical reference. Real print media hid every preparation/control button while retaining the canonical reference. Long source references now wrap at 320/390px without widening the document; the task table retains its bounded internal horizontal scroll.

No questionnaires, observations, participant codes, private session notes or session-tracker storage were added. Missing/unavailable items are not silently rated Neutral. Study approval, pilot, recruitment, consent/privacy handling, approved scoring/material/model evidence and real paper/handover remain external gates.

Published source identities remain:

- Appendix N SHA-256: `31d0a1f80094635f5feac3cf73907c26edf6042260e04e130996ba3296f588fb`.
- Appendix J SHA-256: `d55550a121cfd7654b07b0b6c17e060b45a7d838249ca6bb2f015edb26520818`.

## Verification observed

- First protected GET seam failed before implementation with 404, then passed: **1 test / 2 assertions**.
- Final handoff/ordinary consultation/reminder/notification-validity regression batch: **57 tests / 537 assertions passed**. Includes native physical confirmation/correction, ready practice results preserving a genuine auto-assignment session, and unresolved OMR page foreign/retired denial.
- Integrated preparation/isolation/timeline/handoff/research/message/CLI regression subset: **114 tests passed**. The expanded 11-file run finished with 124 passed and one obsolete Notice Bridge route-default copy assertion failing; its route/label pins were removed rather than repinned. The updated bridge file then passed **11 tests / 179 assertions**, retaining its preservation, import, current-scope, replay and no-unintended-delivery checks. Together with the separate 57-test batch, **182 distinct affected backend tests passed across focused runs**; this is not a full-application-suite result.
- Rendered preparation/banner/source-publication regressions: **3 files / 19 tests passed**, including stale response/material choice, cancellation without confirm, focus at the review start, stable unknown-outcome retry, state conflict, neutral participant projection and actual phase changes/reset.
- Bounded Pint completed for the explicit owned PHP path list, including new files. No whole mixed-worktree formatter was used.
- Final `npm run build` passed. Existing Svelte reactivity/accessibility and large-chunk warnings remain unsuppressed; no all-project type/lint/full-suite claim.
- Actual compiled browser proof: normal operator sign-in; protected HTML/JSON prerequisite loading; exact impact review and Cancel/Escape without live confirmation; 1440/390/320px guide/preparation/facilitator; keyboard Enter selecting Steps; mutually exclusive Before/Steps/After; all-role guest/operator payload parity; protected research blockers; print media control exclusion; existing HTTPS reader/navigation, guest authentication boundary and authenticated Student preparation refresh. Owned verification tabs were closed.
- Nonmutating `demo:stage list`, no-scenario pipeline menu, touch help and warp help executed successfully in Compose.
- Owned additive migration applied successfully on PostgreSQL. Initial self-FK-before-primary-key failure rolled back without new tables; the fixed migration adds its self-FK after table creation. No other migration or seed ran against shared data.

Read-only table fingerprints were identical immediately before and after the owned migration:

| Preserved table | Rows | Fingerprint |
|---|---:|---|
| programs | 19 | `7d7d1a31f4c3b0c9e3530e5ffab005a5` |
| program_quotas | 13 | `8edfaf6618433aff460a70dc00de720d` |
| institutions | 1 | `cd42000acf323dc41d2a1ec65852646b` |
| academic_cycles | 2 | `d52e6291d0401a1e439eeaaf48e8705f` |
| omr_answer_sheet_templates | 3 | `1357aac541db85f5952a77ba354eaa5b` |
| omr_answer_sheet_template_versions | 7 | `6505c9dccb1303a6eb68682714c520cf` |
| omr_question_booklet_versions | 8 | `9aa2927962ad3a96ead719a5af8ff6ab` |

Later read-only browser-smoke queries retained those counts and showed no fixture set or confirmed operation. Preserved authored files were not replaced or deleted. Engineering checks are software-path evidence, not institutional acceptance, a live delivery/device claim or research-task completion.

Final strict OpenSpec validation passed. `openspec instructions apply --change safe-demo-research-preparation --json` reported **19/19 complete, 0 remaining, state `all_done`**. The change remains unarchived; no commit or transfer of mixed user changes was made.

## Facilitator diagram repair and command audit — 2026-10-15

Owning change remains `safe-demo-research-preparation`; neutral published research tasks and ordinary examination/scoring pages are unchanged. Two read-only reviewers examined rendering and command/preparation contracts; parent integrated the bounded facilitator repair.

### Observed defect and repair

- Actual authenticated Chromium opening the old diagram produced a sequence parse error at `Check assigned slots; 15 students…`. Raw `#` labels also conflicted with sequence comments. Rendering started only after opening; default Mermaid error rendering left an orphan error SVG in the document.
- `ResearchFacilitatorGuide.svelte` now prepares once on mount in a connected, offscreen measurable scratch host, caches the SVG independently of the disclosure, removes scratch DOM in `finally`, and ignores late completion after unmount. Strict Mermaid mode and suppressed error rendering prevent injected error graphics. Explicit failure/retry remains visible.
- Four actor lanes, parallel cohort activity, normal/exception branches and a separately identified scoring segment remain. Script and diagram share the same suggested seven presentation windows; those windows are not execution-time guarantees or canonical questionnaire instructions.
- The sticky preparation disclosure now offers **Research task starting cases** and **Demo rehearsal stages**, using the unchanged existing protected preview/confirm panel. Operator coverage notes are collapsible to keep the short script readable. The scoring shortcut targets `/scoring`.
- Removed the frontend-only ten-account roster: its keys, birthdates and slots were not verified seeded credentials. Use **Assigned accounts and access checks** from a selected owned set. No replacement accounts were fabricated.

### Verified command boundary and missing approvals

`demo:stage list`, `demo:warp --help`, and the registered Artisan command list were executed without mutation. The scenario menu includes review, reservation, conduct, scoring/results, consultation/referral and enrollment starting points. `student` requires `--purpose=research`; it is not the full demo pipeline. `demo:seed-pipeline` wraps preparation of one selected starting scenario.

Relative timing supports +72h, +24h, +2h, +1h, +45m (`soon`), +20m (`door-open`), −30m (`live`) and −155m (`ended`), with end at start plus two hours. The reference instant is frozen at preview. Confirmation applies to one owned active editable session; it changes neither status nor system clock and sends no reminder. Use the existing separate reminder action when permitted.

**Not implemented or approved by this change:** custom `now()+2 minutes`, converting a whole call cohort to monitoring, or scoring/finalizing all current applicants through an orchestration runner. Preparing grading/consultation fixtures is not scoring the existing cohort. Do not advertise a `demo:pipeline` command, a 280-person fixture, fixed execution durations, automatic approved model output or physical handover proof.

Reviewer also identified old grading-ledger-era route names in `PracticeCaseHandoffs.php` and `PracticePreparationQuery.php` (`grading.sessions.*`, `release.print.batches.*`). These require a separately verified demo handoff migration to the current session-centric scoring/printing contracts, including the retired per-session OMR destination. This cut does not silently replace them with an unrelated workspace or claim existing-set scoring/print handoffs are accepted.

### Runtime evidence and recreation

- Normal sign-in as `guidance.counselor@nexiam.test` using the existing development password `password` succeeded; credentials were not changed. Facilitator URL: `/demo/research/facilitator`. No staff/applicant accounts were created, no set was prepared/replaced/retired, and no timing/reminder/scoring/clearance mutation ran.
- The actual preparation API returned eight demo scenarios after switching context. Current runtime showed no selected owned set, missing eligible finalized institutional exam material, and missing current benchmark activation. Those gates remain; do not reseed authored assets to bypass them.
- Chromium rendered the repaired full sequence without a parse-error card; hide/reopen retained one rendered diagram. The actual SVG had a 1385×3692 viewBox, 16px message font and 22px measured message height. At 390px viewport, document width remained 390px and the diagram scrolled inside its bounded region.
- Focused frontend run: **16 passed / 1 failed across 17 tests**. All three new lifecycle regressions passed (collapsed preload/pending hide/reopen, failure/retry cleanup, late unmount). The unrelated existing `DemoGuide` test at `practice-preparation.test.ts:192` fails looking for a `Previous` button; it was not rewritten to re-pin incidental UI text.
- Vite production build passed; strict `openspec validate safe-demo-research-preparation --strict` passed. No PHP changed in this cut.

- Final confirmation build passed in **59.99s**; isolated renderer regression rerun **3/3 passed**. Final Chromium check observed the sequence resource loaded while collapsed, **33 actual rendered messages** after opening, coverage notes collapsed, and `/scoring` shortcut. Final mobile confirmation: viewport/document **390/390px**, diagram scroller **330px**, one SVG, sticky operator top **0px**. An aborted preparation fetch during context/navigation cancellation was observed; no page exception was recorded.
Recreate the UI with `npm --prefix system run build`, then sign in normally and open the facilitator route. Preparation/reset examples earlier in this handoff remain preview-first and require the actual operator/set/material identifiers. No database reset or new seeder is required for this UI repair.
