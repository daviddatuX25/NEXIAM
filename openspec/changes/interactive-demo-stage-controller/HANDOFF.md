# Public development guide handoff

Date: 2026-10-05
Owner: `interactive-demo-stage-controller`, public reader access revision.

**Preparation cutover (2026-10-05):** [safe-demo-research-preparation/HANDOFF.md](../safe-demo-research-preparation/HANDOFF.md) is the current authority for controls, scenario navigation, assigned credentials and recreation. The old operator deck, prefix-selected POST routes and pinned-record refresh semantics below are historical evidence, not current instructions.

## Delivered behavior

- `/demo` is an anonymous read page in `local` and `testing`. GET has normal `web` infrastructure and `EnsureDemoEnvironment`, not `auth` or `demo.stage.control` route middleware.
- Eleven role/duty guides and seven lifecycle stages share one curated `App\Foundation\DemoGuideCatalog`. The role menu includes Applicant, HR administrator, Registrar Admin, Registrar clerk/support, Guidance Counselor, Guidance clerk/support, Program Head, Dean/academic owner, IT/DSR, Test Administrator capability set, and assigned proctor duty.
- Roles describe procedures, not authority. Linked system pages retain normal authentication, capability and resource-scope checks.
- A fresh `CapabilityAuthorizer` decision adds the operator deck only for `demo.stage.control`. Ordinary readers receive no credential values, applicant access keys/birthdates, seeder classes, CLI preparation hints, current demo sessions or timeline presets. Their projection does not query OMR/session state.
- `/capstone/demo-guide` uses the same safe reader projection. It has an explicit environment guard as well as local/testing-only registration, including protection when a locally built route set is reused outside development.
- Both demo POST routes retain `web`, `auth`, `EnsureDemoEnvironment` and `capability:demo.stage.control`. CSRF is not disabled.
- Public links are relative to the current origin. Grading uses `/grading`; result preparation uses `/release`, not the obsolete `/result-sheets` path.

## Reader wording

Procedures use short direct sentences and retain terms used by the application: OMR, quota, Test Administrator, Program Head, Registrar, session, and enrollment. One main action is used per step where possible. The live reader projection's longest procedural step had 13 whitespace-separated words during inspection.

This is ASD-STE100-style wording, not certified compliance. The approved dictionary and all controlled-language rules were not formally checked. Reference: [official ASD-STE100 FAQ](https://www.asd-ste100.org/STE_faq.html). The guide is not an all-use-cases-validated claim.

## URLs and starting state

- Development reader: `http://localhost:18000/demo`
- Safe capstone reader: `http://localhost:18000/capstone/demo-guide`
- Staff sign in: `/login`
- Applicant sign in: `/applicant/login`
- Observed shared HTTPS reader: `https://4700-136-239-226-74.ngrok-free.app/demo`. Tunnel URLs can change; use the currently running tunnel to port 18000.

The reader works without a login, a fixture refresh or existing exam sessions. Open it in a guest browser, select a role, and read the steps. Stage filters do not mutate data. Ask the operator for assigned synthetic accounts and starting cases before acting on system records.

In the observed live operator session, `omr_ready=false`; five exam-dependent refresh controls were disabled. No missing institutional OMR asset was fabricated. No live fixture refresh, timeline warp or reset was executed for this cut.

## Seed identities and recreation

These are development defaults from seed source, not production credentials or a promise that an existing password has not changed. Keep account distribution with the operator; these values are not in the anonymous guide projection.

| Purpose | Fresh-seed login | Fresh-seed password / access data |
|---|---|---|
| Demo operator / Guidance | `guidance.counselor@nexiam.test` | `password`; live staff sign-in and deck reading were observed |
| Demo operator / Registrar Admin | `registrar.admin@nexiam.test` | `password`; source default and isolated test coverage, not a fresh live sign-in |
| Ordinary Registrar reader | `registrar.clerk@nexiam.test` | `password`; source default |
| Bootstrap HR | `hr.admin@nexiam.test` | `password`; overridable through `SEED_HR_*` configuration |
| Default pending applicant | `DEMO-PEND` | Birthdate `2003-09-25`; source defaults in `config/seed.php`, not a fresh live sign-in |
| Default accepted applicant | `DEMO-ACPT` | Birthdate `2003-09-25`; source defaults in `config/seed.php`, not a fresh live sign-in |

No seed is needed to read `/demo`. Do not reset the shared database or private storage to prepare a rehearsal. The current safe workflow creates an explicit fresh practice set, or retires an owned set and prepares its successor while retaining history.

Use `/demo/preparation` after normal authorized sign-in, or the exact preview/confirm CLI flow documented in [the owning preparation handoff](../safe-demo-research-preparation/HANDOFF.md#recreate-or-retire-without-a-database-reset). `demo:stage` no longer refreshes pinned emails/records; an explicit `--operator` and separate reviewed operation confirmation are required. Institutional OMR, conversion, benchmark and paper gates are never fabricated. Normal staff onboarding/MFA and changed credentials remain authoritative.

## Verification exercised

- `php artisan test --compact tests/Feature/Testing/DemoStageControllerTest.php`: **11 passed, 197 assertions**, isolated forced SQLite `:memory:` configuration. Cases cover reader privacy, operator projection, effective role-grant revocation, production denial, guest/nonoperator POST denial, catalogued refresh, OMR readiness and timeline behavior.
- Focused Pint formatting passed on changed PHP; no blanket formatting of the worktree.
- `npm run build` passed. Existing Svelte warnings in other components and large-chunk warnings remained; they were not suppressed or repaired in this scope.
- Impeccable mechanical detector for `DemoGuide.svelte` returned `[]`.
- Actual 1440px desktop and 390px mobile guest reading rendered without horizontal overflow. Program Head selection showed its eight steps; stage selection showed one selected stage. No guest operator copy/refresh/warp controls appeared.
- Guest props showed eleven roles, seven stages, `can_control=false`, no operator sessions/presets and no private guide values.
- The ngrok HTTPS page rendered without sign-in. No guide links pointed at localhost and no HTTP resource requests or browser errors were observed in that check.
- Guest GET `/demo` returned 200. A POST refresh without CSRF returned 419.
- Existing synthetic Guidance sign-in reached the staff dashboard. `/demo` showed the operator deck, eight warp presets and five disabled OMR-dependent refreshes. The fixture confirmation's reset/template warnings and Cancel action were exercised; Confirm was not submitted.
- Strict OpenSpec validation passed.

These checks do not prove all operational role workflows, physical OMR, printing, media or provider behavior. The earlier use-case audit remains the engineering register for those separate gaps.

## Worktree and parallel work

This cut was completed in the current shared worktree. No worktree was created, no user changes were moved/reset, and no commit was made. At assessment, the root contained 670 modified and 638 untracked files. A fresh worktree from current HEAD would omit active uncommitted dependencies.

For later parallel work, first prepare a coherent reviewed baseline. A separate worktree also needs an isolated Compose project, ports, database and storage; the current `compose.yaml` fixes project name and port 18000, so filesystem isolation alone is not runtime isolation. Do not bind two worktrees to the same live application/data volumes.

`/manuscript-review/`, manuscript sources, research share tokens, activity diagrams and module cleanup were intentionally unchanged.

## Single workflow reader revision (latest delivery)

This revision supersedes the earlier eleven-role menu and full seven-stage reading stack. `/demo` and `/capstone/demo-guide` now use one workflow selector, actor-labelled clickable activity nodes and exactly one selected step panel. Eight scripts cover application/review, exam scheduling/attendance, scoring/results, consultation/referral, case coordination, enrollment verification, personnel/delegation, and account/technical support. Application review includes the applicant's outcome step; case coordination explicitly uses Guidance → eligible Program Head/Dean → Guidance on the same permitted case, not announcement authoring or assumed three-party membership.

Each panel identifies actor, starting conditions, short actions, expected result, next handoff and actual workspace. Previous/Next are bounded, and changing workflow starts its first step. Selection changes only the guide; it never authenticates another actor, performs the task, or marks an operation completed. The `roles`/`phases` props and their old catalog methods were removed, not shimmed. Public props now include `workflows` and `materials`; `operator_stages` and live readiness/session/timeline data remain operator-only.

Preparation is a right-side drawer available only after fresh `demo.stage.control`. Relevant presets are highlighted, all seven existing fixed stage presets remain inside the drawer, and existing POST/CSRF/environment/capability rules remain. Cancel was exercised without submitting a live refresh. Server `flash.error` is not reported as a completed refresh. No global reset, seeded cohort, template creation, role impersonation or new three-party conversation was added.

### Saved diagrams and research downloads

Ten relevant SVG snapshots and three research documents are published under `system/resources/views/capstone/demo-guide/assets/`. The existing 38 original diagrams and manuscript sources remain unchanged. The code allowlist and fixed source manifest prevent request-selected filenames. Asset bodies are checked against published hashes only when delivered; normal link projection does not hash all files.

```sh
# Run from system/ on the host; the source repository must be present.
node bin/publish-demo-guide.mjs
```

`asset-sources.json` is the canonical title/note/source manifest, and `published-manifest.json` records filename, source, byte count and SHA-256. SVGs are served inline at `/demo/diagrams/{approved-id}` with nosniff, frame denial and a sandbox/no-script CSP. Research documents are Markdown attachments at `/demo/materials/protocol`, `/demo/materials/questionnaire`, and `/demo/materials/activity-appendix`. Unknown, wrong-kind, traversal and production requests are denied. Source paths and the manuscript-review token are not serialized into guide props.

The research links reference Appendix N's neutral task cards, Appendix J's questionnaire and Appendix O's engineering evidence. They do not create a second guide mode. Actual evaluation participants must use the approved cards rather than these click instructions; ordinary scoring, physical printing, privacy approvals and fixture readiness are not certified by a diagram or guide.

### Verification for this revision

- Focused isolated suite: **12 passed, 234 assertions** in `tests/Feature/Testing/DemoStageControllerTest.php`. Guest/operator privacy, actual role-grant revocation, existing mutation/readiness/no-write behavior, approved reference media, unknown/wrong-kind/traversal requests and production denial passed.
- Scoped Pint passed/fixed only owned guide PHP targets. The final frontend build passed with the existing unrelated Svelte/chunk warnings left intact.
- Actual 1440px desktop and 390px mobile views were inspected; computed 320px and 768px checks showed no horizontal overflow and exactly one instruction panel.
- Last-step Next is disabled; changing workflow resets selection and disables Previous. Application and case-coordination actor handoffs, current workspace links, selected states and research expansion were exercised.
- An existing Guidance session showed a contained right-side drawer (504px wide at 1440px viewport), scrollable content, two available refreshes and five blocked OMR-dependent refreshes. The reset warning, Cancel and Close tools were exercised. No live seed, warp or broad reset ran.
- A guest view showed no operator button/drawer/credentials, no old role/phase props, and one instruction panel.
- All thirteen HTTP reference downloads returned 200 and matched the published SHA-256 values. An actual SVG document rendered its three actor lanes and 23 nodes under the response CSP; this is diagram delivery proof, not workflow execution.
- The anonymous ngrok HTTPS guide showed eight workflows and one panel, with no localhost links, insecure resources or browser errors. The Vite hot pointer was not recreated.
- Strict owning OpenSpec validation passed. The runtime failure found during integration was a missing asset-helper import; that was corrected before the final checks.

No worktree, commit, reset or transfer of mixed user work was made. Code and runtime isolation requirements in the earlier worktree section still apply. Field-device/provider acceptance, all-domain validation, actual research collection and manuscript sign-off remain outside this cut.

## In-page reference viewer revision

Diagram and research-material controls now open a read-only `DemoReferenceViewer` modal rather than navigating away from the guide. The workflow and selected activity remain in place. Diagrams provide a scrollable image, 50–200% zoom, fit-width, source download and separate-window options. Research references render their headings, lists, quotations and tables in place, with a source-download link. They do not collect questionnaire responses.

The existing manuscript renderer was extracted to `resources/js/lib/safeMarkdownHtml.js`; both the standalone reader source and modal use it, and its test import was migrated without a compatibility re-export. Sanitization rejects scripts, unsafe navigation, remote resources and interactive form controls. No package dependencies, published manuscript snapshots, questionnaire wording, private share token or backend asset guards were changed.

The viewer fetches only its server-provided reference URL with the existing ngrok interstitial-bypass header. It rejects HTML/error responses, cancels pending requests on close/change, and ignores late responses. SVG is decoded as a fetched Blob image, never inserted as executable markup. The object URL is revoked on cleanup; this avoids the browser's direct SVG-image rejection under the server sandbox policy without weakening that policy.

Verification:
- Focused `tests/frontend/manuscript-reader.test.ts`: **4 passed**. Existing executable-content/link/resource protection, path safety, and ngrok behavior passed; the new research-table case preserves table content while removing response-collection controls.
- Final frontend build passed with existing unrelated Svelte/chunk warnings. The scoped UI detector returned no findings.
- Actual 1440px diagram preview loaded, zoom changed image width to 125%, the body scrolled, and Close preserved the Registrar step and returned focus to the originating diagram control.
- Questionnaire preview rendered its correct Appendix J heading and all four role tables, with no script, iframe, form or input. Escape closed it and returned focus while preserving the selected workflow/activity.
- Actual 390px protocol modal stayed inside the viewport, had no page-level horizontal overflow, and retained a scrollable document body. The footer Close remained reachable.
- A simulated HTML gateway response produced an explicit error, not rendered gateway content. Closing during a held request kept the modal closed and did not show the late document.
- The ngrok HTTPS protocol modal loaded the correct Appendix N text with no gateway content, unsafe elements or browser errors. Source files, operator state and domain records remained outside the viewer's actions.

The earlier twelve backend tests remain the recorded reference-route/access proof; they were not rerun for this frontend-only change. This viewer is still a reference tool, not workflow execution, research collection, institutional acceptance or a substitute for the approved neutral participant task cards.
