## 1. Shared demo operations and authorization
- [x] 1.1 Add `demo.stage.control` to `CapabilityCatalog`; grant it only to `guidance_counselor` and `registrar_admin` helper roles.
- [x] 1.2 Add local/testing environment middleware for the interactive demo routes.
- [x] 1.3 Add `ActivateDemoStage` using the fixed stage catalog and existing `BaseStageSeeder::seed()` contract; make `StageCommand` use the same operation.
- [x] 1.4 Extract demo session timeline mutation to `WarpDemoSessionTimeline`; make `WarpSessionCommand` use it and add the approved one-hour reminder preset.
- [x] 1.5 Update pipeline stage fixture program profiles/defaults to use the authentic Tagudin degree-program codes without changing OMR assets.

## 2. Inertia controller and Svelte stage deck
- [x] 2.1 Add the original authenticated demo index and protected stage-refresh/session-warp POST routes; the later reader-access revision is tracked below.
- [x] 2.2 Add a Svelte 5 control surface to `Foundation/DemoGuide.svelte`: explicit fixture-refresh confirmation, pending/success/error feedback, demo-session timeline warp controls, and policy-aligned timing descriptions.
- [x] 2.3 Preserve the read-only `/capstone/demo-guide`; never expose mutation controls to guests or production.

## 3. Verification
- [x] 3.1 Add Pest coverage for role capability enforcement, local/testing vs production denial, OMR readiness gates (including synthetic/inactive material), stage seeding, and valid/invalid HTTP warps.
- [x] 3.2 Verify stage and warp CLI commands share the application operations and preserve existing presets/aliases, including the one-hour reminder.
- [x] 3.3 Run focused Pest suites, `vendor/bin/pint --dirty --format agent`, and `npm run build`; smoke-test the authenticated local demo deck.

## 4. Public development guide alignment (2026-10-05)
- [x] 4.1 Make GET `/demo` available to guests and ordinary readers in local/testing without auth/operator route middleware; keep mutation authentication, capability, CSRF and environment boundaries.
- [x] 4.2 Introduce a curated role/stage projection with relative links and current vocabulary; keep credentials, CLI internals, live session/timeline data and operator readiness queries out of ordinary reader payloads.
- [x] 4.3 Align the existing Svelte guide with role instructions, sign-in handoffs and clearly separated operator tools; make `/capstone/demo-guide` use the same safe projection.
- [x] 4.4 Verify guest/operator/production/revoked-capability boundaries, protected mutations, desktop/mobile guest reading and current-origin links; update HANDOFF and the master checkpoint without running live seed/reset commands.
- [x] 4.5 Simplify role/stage procedures with short active sentences, while retaining application terms. Use ASD-STE100-style wording without claiming full dictionary certification. Evidence and worktree-isolation limits are recorded in HANDOFF.

## 5. Single workflow reader and protected preparation drawer
- [x] 5.1 Replace role/phase public data with canonical actor-labelled workflow scripts and operator-only stage data; migrate both guide controllers and affected security tests without shims.
- [x] 5.2 Publish selected saved SVGs and approved protocol/questionnaire/activity-appendix snapshots inside app resources with fixed IDs, source hashes, safe MIME/download policy and local/testing-only asset routes.
- [x] 5.3 Replace competing role/stage stacks with workflow selection, clickable activity steps, one instruction panel, actual workspace/diagram links and bounded Previous/Next; keep short technical-English wording.
- [x] 5.4 Move existing fixture/timeline/credential helpers into an authorized operator drawer, preserving confirmation, pending states, no global reset and all server-side guards.
- [x] 5.5 Prove guest/production/unknown-asset/revoked-operator/mutation boundaries and actual desktop/mobile/HTTPS reading, navigation, reference downloads and drawer/Cancel interactions; update HANDOFF and master checkpoint.

## 6. In-page diagram and research reference viewer
- [x] 6.1 Make diagram and research controls open a labelled read-only modal while preserving workflow/activity selection and retaining source downloads.
- [x] 6.2 Reuse the existing safe Markdown renderer through a side-effect-free shared module; migrate its callers/tests without aliases or manuscript-reader boot side effects.
- [x] 6.3 Handle image/document loading and failures, ngrok interstitial avoidance, cancellation/stale responses, keyboard close/focus and small-screen scroll containment.
- [x] 6.4 Verify sanitization and actual diagram/document/modal/close behavior, build the changed UI, and update HANDOFF/master without altering reference sources or operator authority.

## 7. Demo pipeline application autogenerator alignment
- [x] 7.1 Implement `GenerateDemoPipelineApplicants` action producing authentic Filipino name combinations (compound first names, maternal middle names, authentic Ilocano/Philippine surnames), Tagudin high schools, SHS strands, canonical undergraduate program choices, sequential reference codes (`AY26-XXXXX`), Crockford access keys, and intake audit trails.
- [x] 7.2 Upgrade `demo:seed-pipeline` Artisan command with `{count?}` argument, `--count=` option, and `--status=` option (aliased to `demo:pipeline`), supporting on-demand generation of chosen applicant counts with a formatted summary table.
- [x] 7.3 Align `/demo` surface to present the dedicated Demo Pipeline Application Generator with preset count selectors (3, 5, 10, 25, 50), custom count input, intake status toggle, and `POST /demo/generate` endpoint.
- [x] 7.4 Feature the clean application autogenerator interface in `Foundation/DemoGuide.svelte` with instant copyable access keys, direct admission inspection links, and CLI command snippets.
- [x] 7.5 Verify with Pest feature tests (`DemoPipelineGeneratorTest`, `DemoStageControllerTest`, `PipelineCohortSeederTest`), Vitest (`practice-preparation`, `practice-workspace-banner`), Pint formatting, and production Vite compilation.
