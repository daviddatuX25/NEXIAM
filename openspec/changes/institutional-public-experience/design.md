## Context

NEXIAM currently serves `/` from `system/resources/js/Pages/Home.svelte` inside a public shell that was ported from the legacy home page. The result preserves the legacy one-screen hero and admissions process strip, but it foregrounds NEXIAM and workflow language instead of ISPSC Tagudin's institutional welcome. The staff/applicant kit is intentionally locked around IBM Plex Sans, brand green, layered paper/glass, `0.5rem` radius, responsive shells, and restrained operational motion. This change adds an expressive public layer without changing staff workflow behavior or authorization.

The institution's approved photography, mission copy, program descriptions, and announcements are not yet available. Development therefore uses fixed remote stock-image URLs and explicitly marked simulated content behind a local preview flag. The projection must make replacement deterministic: approved media and copy can replace config entries without changing page structure.

## Goals / Non-Goals

**Goals:**

- Make the public homepage institution-first for prospective students and families.
- Establish the public navigation and content structure for Home, About/Mission, Programs, Admissions, Campus Life, News, and Contact/Visit.
- Make applicant Apply the only prominent CTA; retain program discovery and applicant sign-in as quieter links and staff entry only as plain navigation.
- Add reusable public components for media, editorial sections, program discovery, admissions gateway, announcements, and footer content.
- Add purposeful Motion.dev reveals with reduced-motion behavior and no scroll hijacking.
- Keep simulated media/content replaceable and visibly marked in local preview mode.
- Preserve the current staff/applicant UI kit and all existing authentication/application routes.
- Prove light/dark, mobile, keyboard, reduced-motion, no-overflow, and console-error behavior in the browser.

**Non-Goals:**

- No institutional claims, official mission wording, program facts, campus achievements, or student outcomes beyond verified source material.
- No database schema or domain-workflow changes.
- No React dependency or direct SmoothUI component adoption in the Svelte app.
- No automatic audio, ambient sound, scroll-jacking, WebGL requirement, or provider/AI integration.
- No replacement of the locked staff shell, Nexi chrome, or management-list primitives.
- No implementation of every supporting public route in this first slice; the homepage establishes their navigation/content contracts.

## Decisions

### 1. Use a public projection plus replaceable configuration

Create `App\PublicSite\Queries\PublicHomeProjection` as the server-owned read projection for `/`. It combines the current institution/cycle/program catalog with `config/public-site.php` for simulated copy, media, story blocks, and announcement fixtures. The projection emits a stable page contract (`institution`, `activeSeason`, `programs`, `stories`, `announcements`, `media`, `preview`). This keeps the root route thin and makes approved database/CMS content a later source replacement rather than a page rewrite.

Alternative rejected: embedding all content directly in `Home.svelte`, because it would make factual copy, data ownership, and asset replacement opaque.

### 2. Use fixed stock media during development, never random source URLs

Use deterministic remote Unsplash image URLs in config with descriptive alt text and a `source: simulated` marker. The local preview displays a discreet replaceable-content notice. Hero media loads eagerly; lower media is lazy and uses explicit aspect-ratio containers. Production asset replacement changes config/asset records only.

Alternative rejected: random `source.unsplash.com` URLs, because they are unstable, unreviewable, and can change visual content between screenshots.

### 3. Build a public editorial composition, not a feature-card grid

The homepage sequence is: institutional hero, mission, program explorer, campus/student story, admissions gateway, announcements, and contact/footer. Program cards are content-discovery controls, not claims about system features. NEXIAM appears as a quiet admissions/testing service identity in the shell/gateway/footer.

Alternative rejected: keeping the five-card process strip in the first viewport, because it repeats workflow language before the visitor understands the institution.

### 4. Extend the kit with public composites while retaining core tokens

Add public composites under `system/resources/js/Components/public/` and reuse existing UI primitives. Keep the current staff token lock unchanged. If a later founder decision changes shared fonts, radii, or core colors, update the locked evidence, `app.css`, live gallery, and static twin together under a separate decision/task.

Alternative rejected: importing a second design system or copying React dashboard/animation packages into the Svelte tree.

### 5. Use Motion.dev for one coherent motion grammar

Use existing `motion` dependency and `lib/motion.js` actions for in-view reveals and staggered content. Add only purposeful transitions: media reveal, section entrance, program focus, and admissions CTA emphasis. Respect `prefers-reduced-motion`; content is visible without JavaScript animation. A future route-transition primitive may use progressive View Transitions where supported, with a normal Inertia navigation fallback.

Alternative rejected: adding SmoothUI as a dependency, because it targets React and would duplicate/adapt components rather than fit this Svelte codebase.

### 6. Keep sound optional and outside the first required path

Do not add audio to the initial homepage implementation. Reserve a future opt-in sound toggle and asset contract; sound must be muted by default, persisted, non-essential, and absent when reduced-motion/assistive preferences require a quieter experience.

### 7. Preserve the delivered homepage; refine only requested surfaces

Founder approval on 2026-10-05 retains the existing institution-first visual identity, hero media, mission/story/admissions/news/contact sequence, fonts, palette, and factual copy. The course section is the layout defect; do not replace the surrounding page. `Home.svelte` removes staff-entry promotion and `Access key + birthdate` helper text. Applicant login retains its credential instructions and auth behavior.

`HomeLayout.svelte` renders Apply as the only filled/prominent action. Staff Portal remains a plain desktop/mobile navigation link with its existing guest `/login` and staff `/staff` destinations. Applicant Portal remains a quiet utility link with its own guest/applicant destination, never relabeled as a staff CTA.

### 8. Reuse public display preferences without importing staff alerts

Reuse the shared `PreferencesMenu.svelte` theme and interface-scale controls in the public header, reachable without opening mobile navigation. Add an explicit public variant that excludes staff inactivity/browser-alert controls and sound controls; preserve existing staff defaults and behavior. Light/dark/automatic theme and 100/115/125-percent scaling retain shared persistence. Popover placement must fit 320px screens and enlarged scale, with keyboard dismissal and visible focus.

### 9. Compact, manually controllable program rails

`ProgramExplorer.svelte` retains seeded/configured course names, summaries, and honest empty state. Desktop and mobile split catalog order into two contiguous, balanced native horizontal rows with readable full names. A single course uses one row. Cards must not truncate names or rely on a tall minimum-height stack. Course application links stay visually quiet.

Founder corrections during implementation: continuous marquee on both desktop and mobile, with no visible scrolling controls. The first row starts at its first course (`scrollLeft = 0`) and advances toward later courses; the second starts at its last course and advances toward earlier courses. Each overflowing row has one inert, aria-hidden visual repeat copy so wrapping by measured original-group width plus gap is seamless and adds no duplicate focus targets. Hover/hold/touch and keyboard focus pause the affected row; leaving/releasing resumes it after scrolling settles. Native touch/keyboard scrolling and desktop wheel/Shift+wheel move backward/forward; ordinary vertical wheel input is translated horizontally only inside an overflowing row, per founder request. Suspend while the document/row is hidden, clean up animation/observers/timers/listeners on destroy, and disable automatic movement for reduced motion. No endpoint stop/restart, arrows, pause/resume buttons, or desktop grid.

Optional program image metadata follows the existing public media source convention. Use a lazy decorative image behind a theme-aware opaque-to-translucent gradient; the foreground must remain readable in both themes. Missing/failed media returns to the card surface. No course photography is supplied or invented.

### 10. Academic-year notice uses actual intake availability

`PublicHomeProjection` must reuse the eligibility behind `/apply` rather than treating `AcademicCycle::active()` as proof of an open intake. Preserve that query's current-institution, active-cycle dates, published-window, and effective-window checks; no new eligibility rule or write path. Project the academic-year label separately from staff semester wording and formatted date ranges.

When eligible, display a subtle `Applications for A.Y. {academic year} are now open.` notice. With a known active year but no effective intake, use neutral `A.Y. {academic year}` wording or omit the notice; with no cycle, omit it. Never render date ranges, imply enrollment is open, or fabricate a year. Apply still leads to the existing route and its authoritative ready/closed state.

### 11. Refinement acceptance story and legacy disposition

As a prospective applicant, I can scan the existing homepage, explore compact course cards, adjust display preferences, and find Apply without staff or credential instructions competing for attention.

Evidence: legacy `Pages/Home.svelte` promotes Apply/Staff Login and legacy `Layouts/HomeLayout.svelte` supplies the public shell; delivered greenfield `Pages/Home.svelte`, `Layouts/HomeLayout.svelte`, and `Components/public/ProgramExplorer.svelte` provide the incumbent surface. Disposition: PRESERVE surrounding institution-first layout and destinations; REWRITE CTA hierarchy, homepage helper copy, course density/mobile interaction, and display controls per founder approval. Public read-only scope: no capability grant, domain mutation, transaction, idempotency receipt, audit, or after-commit side effect; preferences remain client-local. Intake truth follows E2-S02/public-intake-window-consent-authority; responsive/focus/media/motion behavior follows GF-22 and the scenarios in this change's deltas.

Given a guest or authenticated visitor, when the homepage renders, then only Apply is prominent, staff entry exists only in navigation, credential helper text and date ranges are absent, and any open notice is backed by current eligibility. Given mobile overflow, when automatic rails run, then rows move in opposite requested directions and manual interaction pauses them. Given reduced motion, absent/failed images, empty courses, or unavailable intake, when the page renders, then full readable content/manual controls or the honest existing fallback remains without an invented open claim. No domain denied/invalid/conflict/retry mutation state is introduced; existing destination routes retain their own recovery/authorization.

### 12. Founder-approved homepage navigation simplification (2026-10-05)

This correction supersedes sections 6–8 and the preference/staff-entry portions of section 11: remove the preferences trigger and Staff Portal link from desktop and mobile homepage navigation. Keep Apply prominent, Applicant Portal quiet, and all institutional sections unchanged. Staff routes remain directly accessible; no authentication or authorization changes.

As a prospective applicant, I see only relevant homepage navigation without display calibration controls. Given any saved staff preferences, when the homepage mounts, then it uses automatic OS theme, enabled interface sounds, and 100% app scale (14px baseline), without overwriting saved staff preferences. Given OS theme changes, then the homepage follows them. Given navigation away, then the saved/current staff settings resume. Sound remains gesture-gated with no autoplay or new audio assets; app scale does not disable browser zoom.

Trace: the same legacy Home/HomeLayout/controller evidence and FR-public/GF-22 mapping from section 11 apply. Disposition REWRITE the public control/entry affordances per this founder decision; PRESERVE all other layout, intake, destination, reduced-motion and domain contracts. Public read-only scope has no capability, transaction, audit, idempotency, or after-commit change. Evidence targets: existing theme/scale and foundation tests plus actual desktop/mobile homepage navigation smoke, including stored-preference isolation and OS theme changes. Staff preferences UI remains unchanged apart from removing its unused public-only variant.


## Risks / Trade-offs

- **Simulated media can look like institutional proof.** Mitigation: local preview marker, source metadata, conservative copy, and a replacement inventory in `HANDOFF.md`.
- **Remote stock URLs can fail or change.** Mitigation: fixed IDs, explicit fallback styling, and a later local asset import before production.
- **A richer homepage may drift from the staff kit.** Mitigation: separate public composites, shared semantic tokens, and no changes to staff defaults in this change.
- **Motion can reduce accessibility or performance.** Mitigation: reduced-motion fallback, bounded transforms, lazy lower media, no scroll listeners, and browser checks at mobile/desktop.
- **Program catalog data is currently synthetic.** Mitigation: render actual seeded catalog names only as demo data, include preview metadata, and make copy/metadata replacement config-driven.
- **Public foundation routes may be incomplete.** Mitigation: expose navigation contracts and disabled/placeholder states honestly; do not add dead links without a planned route or clear coming-soon state.
