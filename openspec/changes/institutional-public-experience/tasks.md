## 1. Projection and simulated content

- [x] 1.1 Add `config/public-site.php` with replaceable preview identity, mission copy, fixed stock media URLs, story blocks, announcements, program metadata, and source markers.
- [x] 1.2 Add `App\PublicSite\Queries\PublicHomeProjection` to combine configured preview content, active academic-cycle truth, and active seeded programs.
- [x] 1.3 Replace the root route closure's inline public props with the projection while preserving `/`, `/apply`, `/applicant/login`, `/login`, `/staff`, and `/applicant/portal` destinations.
- [x] 1.4 Add focused Pest coverage for projection shape, active-season absence, simulated preview metadata, and seeded program fallback.

## 2. Public shell and reusable composites

- [x] 2.1 Rework `HomeLayout.svelte` into an institution-first public shell with official-name-first navigation, utility applicant/staff actions, mobile menu behavior, and footer service attribution.
- [x] 2.2 Add `Components/public/MediaFrame.svelte` with stable aspect-ratio layout, alt text, eager/lazy loading inputs, simulated-source marker, and media fallback.
- [x] 2.3 Add `Components/public/StorySection.svelte` with editorial media/text variants and reduced-motion-safe Motion.dev reveal behavior.
- [x] 2.4 Add `Components/public/ProgramExplorer.svelte` using seeded/configured program data, clear program discovery links, and empty/fallback state.
- [x] 2.5 Add `Components/public/AdmissionsGateway.svelte` with active-cycle truth, Apply, Applicant Portal, and requirements/next-step links.
- [x] 2.6 Add `Components/public/AnnouncementRail.svelte` with populated and no-announcement states.

## 3. Institution-first homepage

- [x] 3.1 Replace the feature-led Home hero with institution identity, simulated/replaceable hero media, mission-led welcome copy, and `Explore programs` as primary action.
- [x] 3.2 Compose mission, program explorer, campus/student story, admissions gateway, announcement rail, and contact/visit sections in a non-card-grid editorial sequence.
- [x] 3.3 Add local-only preview notice and ensure simulated content is never presented as verified institutional evidence.
- [x] 3.4 Remove the legacy process strip from the first viewport; retain admissions workflow detail for the admissions gateway/supporting route.
- [x] 3.5 Add public page metadata, semantic landmarks, descriptive image alt text, keyboard focus states, and mobile no-overflow behavior.
- [x] 3.6 Add or update `/ui-kit` public reference coverage for shell, media, story, program, admissions, announcement, reduced-motion, and fallback states.

## 4. Motion, accessibility, and verification

- [x] 4.1 Add bounded public reveal/transition choreography using existing Motion.dev helpers; no scroll event loops, autoplay audio, or scroll hijacking.
- [x] 4.2 Verify reduced-motion mode renders all content immediately and preserves focus/keyboard behavior.
- [x] 4.3 Run focused Pest, Vitest, Svelte check, lint, format, and production asset build checks; record pre-existing failures separately.
- [x] 4.4 Browser-verify desktop and mobile populated/empty/preview states, media fallback, navigation, CTAs, dark mode, reduced motion, no horizontal overflow, and zero new console errors.
- [x] 4.5 Update this change's `HANDOFF.md` with simulated asset replacement inventory, seeded credentials, URLs, reset commands, and verification evidence.
- [x] 4.6 Update the master reference checkpoint with the approved institutional-public-experience change and its interim simulated-content limitation.

## 5. Founder-approved targeted homepage refinement (2026-10-05)

The founder approved this revision across proposal, design, specs, and tasks. It supersedes the original Explore Programs primary-action preference without redesigning the delivered homepage. Historical completed tasks above describe the earlier cut; unchecked tasks below are not shipped behavior.

- [x] 5.1 Revise proposal, design, both deltas, and acceptance story/legacy disposition for the targeted refinement. Preserve surrounding homepage sections and existing domain/authentication behavior.
- [x] 5.2 Update `system/resources/js/Layouts/HomeLayout.svelte` and `system/resources/js/Pages/Home.svelte`: applicant Apply is the only prominent CTA; Staff Portal is a plain desktop/mobile navigation link only; remove staff promotion and `Access key + birthdate` helper wording from homepage content while preserving applicant sign-in instructions and destination behavior.
- [x] 5.3 Add an explicit public variant to `system/resources/js/Components/kit/PreferencesMenu.svelte` and use it in `HomeLayout.svelte`: shared light/dark/automatic theme and 100/115/125-percent scale, no public staff inactivity/browser-alert or sound controls, unchanged staff defaults, keyboard dismissal, and fitting 320px/enlarged-scale popover.
- [x] 5.4 Refine `system/resources/js/Components/public/ProgramExplorer.svelte` into compact cards in up to two balanced native horizontal rows on desktop and mobile. First starts at first course, second at last; repeat continuously in opposite scroll directions with inert/aria-hidden visual copies. Per final founder correction, show no scrolling controls: hover/hold/touch/focus pauses the affected row, release/leave resumes after scrolling settles, and native touch/keyboard plus desktop wheel/Shift+wheel provides manual movement. Preserve reduced-motion behavior, cleanup, full names, catalog order, and empty/single/non-overflow states.
- [x] 5.5 In `ProgramExplorer.svelte`, support optional supplied decorative course-image metadata beneath a legible theme-aware gradient, lazy loading, and missing/failed-image fallback. Reuse existing configured program metadata convention; no invented imagery or dependency changes.
- [x] 5.6 Update `system/app/PublicSite/Queries/PublicHomeProjection.php` and homepage consumers to reuse existing `/apply` intake eligibility and academic-year label. Remove visible semester/date-range badges; display `Applications for A.Y. {academic year} are now open.` only for eligible intake, otherwise neutral academic-year wording or no badge. Preserve all submission/window rules and authoritative closed-route behavior.
- [x] 5.7 Update affected existing consumer-visible contract tests for intake truth and public/staff preferences isolation. Per founder request, no further test expansion: prioritize direct frontend edits and actual desktop/mobile smoke for continuously repeating opposite-direction rows, control-free hover/hold/wheel/manual behavior, theme/scale, reduced motion, and media/empty fallbacks. Do not claim a visual pass from tests alone.
- [x] 5.8 After implementation smoke proof, update HANDOFF and master checkpoint with observed evidence, unchanged or revised demo seed/reset prerequisites, and feature routes; no fabricated asset, credential, or completion claim.
- [x] 5.9 Hide course-row scrollbar chrome without disabling native or automatic scrolling, per final founder request; verify production CSS and moving scroll positions before committing.

## 6. Founder correction: unobtrusive homepage navigation (2026-10-05)

Section 6 supersedes the staff-link/public-preferences behavior in historical completed tasks 5.2–5.3.

- [x] 6.1 Record founder decision, legacy disposition, acceptance states, and unchanged public/domain scope in proposal, design, and homepage delta.
- [x] 6.2 Remove desktop/mobile Staff Portal links and preferences trigger from `HomeLayout.svelte`; retain Apply, Applicant Portal, institutional navigation, and surrounding content.
- [x] 6.3 Apply homepage-only auto theme, enabled gesture-gated sound, and 100% app scale without persisting over staff settings; restore state on unmount. Remove the unused public variant from `PreferencesMenu.svelte` while preserving staff controls.
- [x] 6.4 Run affected frontend regressions and production build; exercise actual desktop/mobile homepage, OS appearance changes, stored-preference isolation, and navigation-away restoration. Update HANDOFF and master checkpoint with observed evidence and unchanged seed/reset prerequisites.
- [x] 6.5 Per founder follow-up, replace desktop/mobile navbar Apply pill corners with the shared button theme's `rounded-lg`; production browser observed 7px corners and retained 44px desktop touch target.
