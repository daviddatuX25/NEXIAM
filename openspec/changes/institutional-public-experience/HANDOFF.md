# HANDOFF — Institutional Public Experience (`institutional-public-experience`)

## Status

Implementation complete; founder review remains required before simulated copy and remote stock media are treated as launch-ready institutional content.

### Frontend-first layout preview delivered (2026-10-05)

A static, in-memory layout preview is live at `/prototype/public-content` for founder visual review. It provides three switchable screens:
1. **Homepage:** general Registrar and Guidance short titles only; no program notices. The lower news list is replaced by the general Public policies section.
2. **Program detail:** canonical BSN title/name, cover photo, short and full descriptions, photo gallery, program-attached notices only, and program-attached policies only.
3. **Program editor:** a dedicated profile editor with read-only catalog identity, character counters for descriptions, local file selection (JPEG/PNG/WebP, 5 MiB each, up to 6 photos), alt/caption editing, photo ordering, and a side-by-side public preview.

**Controls:**
- Top bar allows switching between `1. Homepage`, `2. Program detail`, and `3. Program editor`, plus a `Simulate empty` toggle.
- Ticker is title-only, moving right-to-left without visible playback or navigation buttons. It hides when empty and supports pointer/Escape stopping and reduced motion.
- **Limitations:** all preview state is in-memory and resets on page reload. No file uploads, backend mutations, or policy activations are performed; the `Publish` action is disabled with an explanatory note.


### Homepage navbar correction delivered (2026-10-05)

This correction supersedes the staff-link/public-preferences portions of the earlier refinement below. Desktop/mobile navigation now omits Staff Portal and display/accessibility controls. Homepage-only defaults: automatic OS theme, sound enabled for gesture-triggered cues without autoplay, and 100% app scale (14px baseline). Saved staff settings are not overwritten; navigation away removes the theme override and restores previous scale/sound state. Navbar Apply uses shared `rounded-lg` corners, observed as 7px rather than a pill, on desktop and mobile. Other sections and staff/applicant authentication are unchanged.

Evidence: theme and sound/scale regressions passed 27 tests; updated foundation suite passed 3 tests, including actual HomeLayout mount/unmount sound/scale isolation and retained staff controls. Final production build passed with existing unrelated Svelte/chunk warnings; strict OpenSpec validation passed. Mechanical UI scan returned no findings. Scoped ESLint reports 29 retained token/restyle warnings and four TypeScript parsing errors in existing TS syntax; no lint-clean claim.

Final clean Chromium session exercised Compose production homepage at 1440/390/320px: no staff links/preferences triggers, one homepage header, auto light/dark/light changes, 14px scale despite stored 125%, unchanged stored Dark/125%/muted preferences, 44px desktop Apply target, 7px desktop/mobile Apply radius, functioning mobile menu and applicant navigation, and no horizontal overflow or browser page errors. Navigation to `/applicant/login` restored saved dark appearance and 17.5px scale. Sound enable/no-autoplay/unmount restoration is proven by the HomeLayout regression, not an audible hardware test. An earlier diagnostic import remounted the app and was discarded; only the clean final browser session is acceptance evidence.

No seed/reset or login prerequisite changes: `/` remains guest-clickable. Existing credentials and reset instructions below remain historical expected demo identities; this cut did not reset data or authenticate seed users. `/login` and `/staff` remain direct staff routes, intentionally absent from the homepage.


### Targeted homepage refinement delivered (2026-10-05)

Delivered §5 without redesigning the surrounding homepage: applicant Apply is the only prominent CTA; Staff Portal exists only as plain navigation; public preferences reuse Light/Dark/Auto and interface scaling without staff alerts/sounds; credential helper text and semester/date ranges are removed. `PublicHomeProjection` reuses `CurrentIntakeQuery` and emits `{academic_year, is_open}` instead of `{name, window}`.

Course cards now occupy two continuously repeating horizontal rows on desktop and mobile. First starts at first course, second at last, with opposite scroll directions. Repeat groups are inert/aria-hidden. No pause/resume/arrows or visible scrollbars. Hover/hold/touch/focus pauses the affected row; leave/release resumes after scrolling settles. Wheel and Shift+wheel move it backward/forward; native touch/keyboard and reduced-motion behavior remain. All cards are visible without per-card reveal animation. Optional lazy image/gradient metadata is supported; no course photography was supplied or invented.

Observed evidence: Compose `FoundationHealthTest.php` **7 passed / 99 assertions**; frontend foundation/theme/sound-scale **3 files / 27 passed**; scoped Pint passed. Final production build passed with existing unrelated Svelte/chunk warnings. Final targeted three-file ESLint had **0 errors / 46 token/restyle warnings**; retained exact 44px targets because this app's 14px rem baseline makes `min-h-11` smaller than 44px. Initial mechanical design scan returned no findings. No further permanent test expansion after the founder requested direct frontend work.

Actual Chromium smoke used the Compose homepage and production assets at 1440/390/320px. Observed first/second scroll positions advancing oppositely, seamless repeat-boundary crossings, hover/hold pausing, wheel/Shift+wheel movement, leave/release resuming, zero course buttons, `scrollbar-width:none`, hidden WebKit scrollbar, `overflow-x:auto`, and no document horizontal overflow. Earlier theme smoke observed persisted Dark/125-percent scale and a fitting 320px popover, absent public staff controls, Escape dismissal/focus return; reduced-motion smoke held row positions while retaining native scrolling. Controlled browser image fixtures loaded existing preview media and removed failed images while preserving readable names. Physical touch hardware was not tested; no full repository suite or institutional-media approval is claimed.

No seed/reset change. Homepage is guest-clickable; current live starting state was 19 courses and applications open for A.Y. 2025-2026. Seed identities below are historical expected demo identities, not newly authenticated in this cut. The reset command was not executed. Commit boundary: existing domain work remains separate; notably `system/app/Admission/Queries/CurrentIntakeQuery.php` was already present but untracked, so this homepage-only checkpoint relies on the owning public-intake change being committed separately before a clean-checkout deployment.

## What ships

- Institution-first public homepage at `/` for Ilocos Sur Polytechnic State College — Tagudin Campus.
- Legacy public shell shape retained as evidence: institutional header, anchor navigation, applicant/staff entry points, footer service attribution, and responsive mobile menu.
- New public sequence: hero, mission, program explorer, campus stories, admissions gateway, announcements, preview notice, and contact/footer.
- Applicant Apply is the only prominent CTA; Explore Programs and Applicant Portal remain quiet links; Staff Portal is absent from homepage navigation.
- Applicant Portal retains `/applicant/portal` versus guest `/applicant/login`; staff `/login` and `/staff` routes remain directly accessible.
- Homepage display controls are absent; automatic OS theme, enabled gesture-gated sound, and 100% app scale are scoped to the homepage without replacing saved staff preferences.
- Reduced-motion-safe Motion.dev reveals, fixed aspect-ratio media, remote-media fallback, semantic landmarks, focus rings, and mobile no-overflow behavior.
- Public UI-kit reference at `/ui-kit` includes media, story, program, admissions, announcement, reduced-motion, and fallback states.

## Legacy trace and disposition

| Legacy evidence | Greenfield disposition |
|---|---|
| `legacy_codebase/application/resources/js/Pages/Home.svelte` | Preserve public entry-point intent; rewrite CTA hierarchy per founder decision while retaining the delivered institutional composition. |
| `legacy_codebase/application/resources/js/Layouts/HomeLayout.svelte` | Preserve sticky identity/navigation/footer affordances; rewrite with the greenfield public shell and auth-aware links. |
| `legacy_codebase/application/resources/js/Components/blocks/ProcessFlow.svelte` | Remove from the first viewport; admissions workflow detail now lives in the admissions gateway/supporting journey. |
| `legacy_codebase/application/app/Http/Controllers/HomeController.php` | Preserve public read intent; effective intake availability now delegates to existing `CurrentIntakeQuery`, not active-cycle status alone. |

## Content and media replacement inventory

Replace these preview entries before public launch:

- `system/config/public-site.php` — institution copy, hero, stories, program fallback metadata, announcements, and preview notice.
- Hero image — Unsplash photo ID `1498243691581-b145c3f54a5a`; current source marker: `simulated stock photography`.
- Story image 1 — Unsplash photo ID `1522202176988-66273c2fd55f`; current source marker: `simulated stock photography`.
- Story image 2 — Unsplash photo ID `1517486808906-6ca8b3f04846`; current source marker: `simulated stock photography`.
- Replace remote URLs with approved local or managed institutional assets and retain descriptive alt text.
- Set `PUBLIC_SITE_PREVIEW=false` only after approved copy and media have replaced the preview inventory.

No institutional outcome, ranking, accreditation, or achievement claim is included.

## Seed and recreate

```bash
cd system
docker compose exec -T app php artisan foundation:reset --force
```

Expected seeded verification identities:

- Staff: `registrar.clerk@nexiam.test` / `password`
- Applicant: `PORT-DEFL` / birthdate `2003-09-25`

## URLs and expected state

- `/` — institution-first homepage, active season badge when a cycle is seeded, preview marker in local mode.
- `/apply` — existing applicant intake flow.
- `/applicant/login` — existing applicant portal entry.
- `/login` — existing staff entry.
- `/ui-kit` — authenticated public foundation reference states.

## Verification evidence

- Pest: `docker compose exec -T app php artisan test tests/Feature/FoundationHealthTest.php --compact` — 4 tests passed, 51 assertions.
- Vitest: `npm test` — 6 files passed, 19 tests passed.
- Targeted ESLint: `npx eslint resources/js/Pages/Home.svelte resources/js/Layouts/HomeLayout.svelte resources/js/Pages/UiKit/Gallery.svelte resources/js/Components/public/*.svelte` — passed.
- Formatting: targeted Prettier check — passed.
- Production build: `npm run build` and Docker app rebuild — passed; unrelated existing Svelte warnings remain in other pages.
- Browser desktop at 1280px: institution-first hero, all public section anchors, loaded hero media, theme toggle, no horizontal overflow, zero new console errors.
- Browser mobile at 390px: wrapped institution copy, mobile navigation, theme control, no horizontal overflow, zero hidden reduced-motion content.
- Browser media failure: invalid hero source rendered the accessible image placeholder and replacement copy.
- Browser lower-page scroll: all three configured images loaded with descriptive alt text; reduced-motion mode left revealed content visible.
- `npm run check` remains blocked by the repository's existing Vite/svelte-check configuration and unrelated TypeScript/implicit-any diagnostics; the full `npm run lint` remains blocked by 151 pre-existing diagnostics. Changed public files pass targeted lint/build checks.

## Founder review gates

- Approve or replace the simulated institution copy and three media assets.
- Confirm whether `/about`, `/programs`, `/admissions`, `/campus-life`, `/news`, and `/contact` remain homepage anchors or receive dedicated public routes.
- Homepage sound uses only existing gesture-gated interface cues, without autoplay or new audio assets; no public announcement audio is introduced.
