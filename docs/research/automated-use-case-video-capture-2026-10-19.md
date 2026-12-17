# Automated use-case video capture — 2026-10-19

## Recommendation and scope

Use **Playwright for repeatable real-browser capture**, retain its raw recording plus assertions as evidence, and evaluate **playwright-recast** as an optional presentation layer. FFmpeg is the conservative local fallback for export and assembly. This is research, not implementation approval or a claim that any recording pipeline has run.

The user requested exploration of free, current libraries for automatically recording NEXIAM use cases. Official documentation, source licenses and release metadata were consulted. No dependencies, application code, database records, credentials, seeders or runtime configuration were changed. No application tests or video rendering were executed.

There is no selected OpenSpec owner for this new recording mission. Existing demo/research changes are related groundwork, not blanket authorization for capture automation. A bounded owning change is needed before implementation.

## Existing NEXIAM groundwork

- [`system/package.json`](../../system/package.json) already declares `@playwright/test` `^1.62.1` and `test:browser`; application-info reported installed Playwright 1.62.1.
- [`system/playwright.config.ts`](../../system/playwright.config.ts) already targets `tests/browser`, defaults to the Compose endpoint, runs Chromium, enables full parallelism and records traces only on first retry. It does **not** configure video. Its current settings are not a ready-made successful-use-case capture profile: capture needs successful-run artifacts, and dependent workflows must not mutate shared state in parallel.
- [`interactive-demo-stage-controller/proposal.md`](../../openspec/changes/interactive-demo-stage-controller/proposal.md) describes a canonical seven-stage guide with actor-labelled activities, prerequisites, expected outcomes and handoffs. Its preparation controls remain guarded and local/testing-only.
- [`research-session-guide/proposal.md`](../../openspec/changes/research-session-guide/proposal.md) identifies 24 approved evaluation tasks: applicant A1–A6, Registrar B1–B6, Guidance C1–C8 and academic leader D1–D4. These are a useful pilot catalogue, **not all system use cases**. Instructional videos must not silently become coaching for a neutral usability study.
- [`USE-CASE-LEDGER.md`](../../openspec/changes/action-core-authority-realignment/USE-CASE-LEDGER.md) explicitly labels itself a sampled inventory, not parity PASS. Reconcile its older rows with each domain's current OpenSpec and HANDOFF before defining coverage.
- [`docs/project-context.md`](../project-context.md) and [`GREENFIELD-MASTER-REFERENCE.md`](../GREENFIELD-MASTER-REFERENCE.md) prohibit unauthorized shared database recovery/reset/reseed. Existing demo preparation commands must not be executed merely because they exist. The founder's institution-only baseline direction does not authorize generating applicant pipeline fixtures for this mission.

## Library comparison

| Tool | Free/local terms | What it provides | Decision and limitation |
|---|---|---|---|
| **Playwright** | Apache-2.0; no cloud subscription required for local capture | Scripted browser actions, assertions, isolated browser contexts, page videos and traces | Best foundation because it is already installed. Video saves on context closure. Set explicit capture size: the documented default scales the viewport to fit 800×800. Do not assume audio, desktop/native dialogs or a visible cursor are captured. [Videos](https://playwright.dev/docs/videos), [contexts](https://playwright.dev/docs/browser-contexts), [license](https://github.com/microsoft/playwright/blob/main/LICENSE). |
| **playwright-recast** | MIT; local rendering requires FFmpeg/ffprobe; hosted TTS may cost extra | Cursor overlay, click ripples, zoom, pacing, captions, MP4 export, narration and multi-page composition | Best polishing candidate to pilot, not yet locally qualified. Prefer native video plus trace; standalone trace screenshots have variable cadence. [Repository/docs](https://github.com/ThePatriczek/playwright-recast), [MIT license](https://github.com/ThePatriczek/playwright-recast/blob/v0.23.0/LICENSE), [release](https://github.com/ThePatriczek/playwright-recast/releases/tag/v0.23.0). |
| **playwright-demo-recorder** | MIT; local Playwright/FFmpeg dependencies | Scripted capture, synthetic cursor, paced typing/clicks, chapter cards and narration/subtitle cues | Younger alternative; initial release dated 2026-08-04. Documented failure behavior discards partial footage, so it does not meet this mission's failed-run evidence requirement unchanged. [Repository](https://github.com/mozdowski/playwright-demo-recorder), [history](https://github.com/mozdowski/playwright-demo-recorder/commits/main). |
| **Recordly** | MIT desktop recorder/editor | Screen/window capture, auto-zoom, cursor effects, captions and MP4 export | Relevant for manually captured desktop/physical-workflow explanation, not a deterministic browser scenario engine. Linux cursor-hiding limitations need inspection. Release v1.4.0 dated 2026-09-08. [Repository](https://github.com/webadderall/Recordly), [release](https://github.com/webadderall/Recordly/releases/tag/v1.4.0). |
| **Puppeteer** | Apache-2.0; local browser recording requires no hosted service | Current `Page.record()` records an MP4 stream through Chrome's recording protocol | Viable alternative, but no reason to introduce a second browser engine here. Current docs mark `Page.screencast()` obsolete; older tutorials can mislead. [Record API](https://pptr.dev/api/puppeteer.page.record), [obsolete API](https://pptr.dev/api/puppeteer.page.screencast), [license](https://github.com/puppeteer/puppeteer/blob/main/LICENSE). |
| **Cypress** | Cypress App is MIT; Cloud is optional and separately priced | Automatic MP4 capture during `cypress run`, one recording per spec file | Useful if already invested in Cypress; adds a second convention to NEXIAM. Not recorded in `cypress open`. [Video docs](https://docs.cypress.io/app/guides/screenshots-and-videos), [license](https://github.com/cypress-io/cypress/blob/develop/LICENSE), [pricing](https://www.cypress.io/pricing). |
| **FFmpeg** | Free/open source; LGPL/GPL terms depend on build and optional components | Local encoding, cuts, assembly and video/audio filters | Reliable finishing/export fallback, not a browser driver. Inspect the actual build and codecs if distributing binaries. [License source](https://github.com/FFmpeg/FFmpeg/blob/master/LICENSE.md), [filters](https://ffmpeg.org/ffmpeg-filters.html). |
| **rrweb** | MIT core; hosted service separate | Records DOM snapshots, mutations and interactions for session replay | Not direct pixel-video capture. Replaying/exporting to video adds another stage; not the default for this mission. [Repository](https://github.com/rrweb-io/rrweb), [export recipe](https://github.com/rrweb-io/rrweb/blob/master/docs/recipes/export-to-video.md). |
| **Remotion** | Source-available proprietary license, not OSI open source; verify version-specific free eligibility | Programmatic video composition | Not needed for the first cut. Playwright plus FFmpeg/recast is a smaller integration. Do not assume unrestricted free institutional use or apply prospective v5 terms to v4. [Terms](https://www.remotion.dev/docs/terms), [license overview](https://www.remotion.dev/docs/license). |

### Recency and compatibility

GitHub's latest-release API returned **playwright-recast v0.23.0, published 2026-10-04**. Its release notes describe multi-page composition, URL redaction, narration synchronization and package fixes. This is concrete recent maintenance evidence, not a guarantee of compatibility or correctness. Source: [release metadata](https://api.github.com/repos/ThePatriczek/playwright-recast/releases/latest).

The current Playwright videos documentation additionally describes action/test annotations. **Compatibility with NEXIAM's installed 1.62.1 was not established.** Do not copy current-docs options into the project without checking the installed API. Do not upgrade dependencies as part of research.

Recast v0.23.0 documents Playwright library per-page filenames requiring 1.59+, and 1.63 trace support requiring snapshots for action-to-page mapping. This is encouraging but does not qualify every feature against installed 1.62.1. Its preferred input is native page video plus trace; raw native recordings must remain available if the polishing layer fails.

## Proposed recording mission

### Two outputs, one scenario

1. **Evidence:** unedited browser recording, protected trace, scenario metadata and meaningful assertions of the expected visible result. A rendered clip or HTTP 200 alone is not a passed use case.
2. **Tutorial:** a derivative MP4 with captions, deliberate pacing, cursor/click emphasis and optional narration. Mark cuts, simulated presentation and time compression; do not pass edited timing off as runtime evidence.

Use scripted, deterministic steps for the catalogue. AI may help author/revise scripts, but exploratory AI browsing is not a reproducible coverage strategy.

### Coverage register

Each approved scenario should name a stable use-case ID, domain/OpenSpec owner, actor and actual scope, exact starting state, ordinary UI steps, expected result, assertion, viewport, privacy classification, run ID/version, artifact paths and outcome. Track `not recorded`, `blocked`, `failed` and `passed`; never mark a whole domain covered because one happy path was filmed.

Organize the catalogue by current lifecycle: Application; Examination (scheduling, monitoring, scoring/OMR); Release of Results (scheduling and Release Day); Admission Clearance. Add institutional governance, staff access, public communications, messages, reports and other supported functions separately. Reconcile the seven-stage guide with the current confirmation-only Admission Clearance endpoint rather than reviving external-enrollment claims.

Cover materially different transitions and permissions: happy path, validation failure, forbidden scope, empty/pending state, stale/conflict recovery, and relevant mobile behavior. Avoid mechanically multiplying every possible state/viewport combination.

### Execution and privacy boundaries

- Use an explicitly approved isolated Compose environment with verified database/storage/queue/mail destinations. Browser-context isolation is **not database isolation**.
- Prepare scenario data only by separately approved means. Do not reset/reseed the shared/public application or infer permission to create operational fixtures from this research.
- Use separate authenticated contexts for applicant and each staff actor; role labels never change identity or grants. Preserve normal GF-21 scope and MFA. Protect saved auth state: it can impersonate an account. [Playwright authentication guidance](https://playwright.dev/docs/auth).
- Start with serialized dependent journeys; parallelize only genuinely isolated data and actors. Existing `fullyParallel: true` is not proof of safe parallel mutations.
- Use explicit desktop capture dimensions and selected mobile captures; retain source resolution before zoom/export. Confirm saved video is finalized by closing its context.
- Treat traces as more sensitive than shareable videos: DOM snapshots, requests, entered values and auth data can leak. Keep raw artifacts access-controlled and inspect output before publication. A hidden password field or blurred final MP4 does not sanitize the trace.
- Keep protected assessment content, keys, real applicant identities/results, MFA secrets, vouchers and credentials out of shared artifacts. Default to captions and no external TTS; external narration providers require separate privacy/cost approval.
- Browser recordings cannot prove actual physical printing, attendance, paper delivery or OMR device qualification. Capture these separately with explicit evidence if they are within the approved scope.

### Bounded pilot before bulk capture

Proposed pilot: one approved applicant journey, one Registrar review, one Guidance scheduling/monitoring workflow, and one cross-role academic follow-up/message exchange, plus a mobile cut of the applicant journey. These are proposed selections, not claims their prerequisites are currently ready.

Acceptance: each scenario runs twice from an explicitly approved known starting state, shows the expected ordinary UI result, saves a playable raw recording, yields an inspected captioned MP4, keeps secrets out of publishable output and preserves failed-run evidence. A blocked prerequisite stays blocked rather than being bypassed. Qualify Recast on these samples before making it a dependency of the full catalogue.

Next planning deliverable: reconcile the current use-case register, select one owning OpenSpec for recording automation, and define the isolated pilot environment/data authorization. No implementation or recording execution is authorized by this note.

## Shared human/automatic editing follow-on — 2026-10-19

The founder requested one reusable capture/manifest package for a human editor and the researched automatic editor. [Editor handoff](../planning/VIDEO-EDITOR-HANDOFF.md), [scene/cue CSV](../planning/VIDEO-CLIP-MANIFEST.csv), [branch/presentation paths](../planning/VIDEO-EDIT-PATHS.json) and [copy-paste prompt](../planning/VIDEO-EDITING-PROMPT.md) are the current planning artifacts; exact button actions stay in the role storyboard rather than copied into a second script.

- Recast v0.23.0 takes trace ZIPs/directories and associated native WebM, not our custom CSV/JSON or arbitrary bare MP4. A selector/cue adapter must resolve branch/case/qualification and map inputs; it is not yet implemented/qualified. Sources: [pipeline](https://github.com/ThePatriczek/playwright-recast/blob/v0.23.0/src/pipeline/pipeline.ts), [input executor](https://github.com/ThePatriczek/playwright-recast/blob/v0.23.0/src/pipeline/executor.ts).
- Preserve screenshots/DOM snapshots and page-video identity. Library `page@ID.webm` and test fixture mappings are different; `.pages()` composes pages, not role authority or business handoffs. Sources: [page mapping](https://github.com/ThePatriczek/playwright-recast/blob/v0.23.0/src/pages/page-videos.ts), [multi-page documentation](https://github.com/ThePatriczek/playwright-recast/blob/v0.23.0/website/content/docs/pipeline/pages.mdx).
- `subtitlesFromTrace()` / narration markers or `subtitlesFromSrt()` can supply cues. Trace time, native first frame, Recast first-page-action SRT zero and rendered output time differ; speed/hold/cuts require real remapping, not guessed common timecodes. Sources: [narration helper](https://github.com/ThePatriczek/playwright-recast/blob/v0.23.0/website/content/docs/helpers/narrate.mdx), [timing executor](https://github.com/ThePatriczek/playwright-recast/blob/v0.23.0/src/pipeline/executor.ts).
- The suite reporter has its **own** versioned JSON and declaration ordering; tags do not validate a NEXIAM case/branch. Source: [suite types](https://github.com/ThePatriczek/playwright-recast/blob/v0.23.0/src/types/suite.ts). Keep semantic selection outside Recast.
- Use local captions by default; voiceover and optional direction are separate features needing execution/privacy/cost review. No TTS/provider call or dependency installation occurred. Source: [voiceover docs](https://github.com/ThePatriczek/playwright-recast/blob/v0.23.0/website/content/docs/pipeline/voiceover.mdx).

**Later exercised evidence, separate from the initial research pass:** four role agents recorded isolated technical samples (Applicant mobile390×844; staff1920×1080), with declared large pointer/tap overlays. Parent measured MP4s, CRC-checked traces and inspected frames. Unchanged raw bytes were arranged in local auto-input exports with actual trace page IDs; Recast itself was not run. A labelled24-second FFmpeg review was automatically assembled from existing clip tails. No shared/public case or domain transition was captured/proved; authentication/session/presence/audit effects stayed in the verified synthetic staff fixture. Current clip cues remain planning, and final-release mode excludes technical-only/private/failed/held assets.
