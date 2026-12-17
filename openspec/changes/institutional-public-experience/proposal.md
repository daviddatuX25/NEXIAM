## Why

The current public landing is a functional legacy-parity port, but it presents NEXIAM and the admissions workflow before the institution itself. Prospective students and families need an authentic first impression of ISPSC Tagudin: welcome, mission, programs, campus life, and a clear path into admissions. Real institutional assets are not yet available, so the first implementation will use clearly replaceable stock imagery and simulated content while keeping claims conservative and easy to swap.

## What Changes

- Replace the feature-led public landing with an institution-first public experience for prospective students and families.
- Establish a public information foundation for Home, About/Mission, Programs, Admissions, Campus Life, News, and Contact/Visit routes.
- Make applicant Apply the only prominent homepage CTA; keep Explore Programs and Applicant Portal as quieter discovery/utility links, and omit Staff Portal from homepage navigation.
- Reposition NEXIAM as the admissions/testing service behind the institution rather than the public hero identity.
- Add reusable public-shell, media, editorial-story, program-explorer, admissions-gateway, announcement, and footer patterns without weakening the operational staff UI kit.
- Add purposeful Motion.dev-based reveals and route transitions with reduced-motion fallbacks; avoid scroll hijacking and animation-first content.
- Enable existing gesture-gated interface sounds on the homepage without autoplay or new audio assets; no essential state depends on sound and saved staff preferences remain unchanged.
- Use replaceable stock images and simulated program/announcement data for development; keep a documented replacement inventory for approved institutional assets and copy.
- **BREAKING**: The public homepage composition and hierarchy change from NEXIAM/workflow-first to institution-first; admissions workflow details move into the public Admissions section or supporting pages.
- Founder-approved refinement (2026-10-05): preserve the delivered homepage identity, hero media, editorial sections, and copy outside the requested controls. Refine courses into two continuously repeating opposite-direction rows on desktop/mobile, starting at first/last courses. Show no scrolling buttons; hover/hold/touch/focus pauses a row, interaction end resumes, and touch/wheel/keyboard provides manual movement with reduced-motion support.
- Founder correction (2026-10-05): remove homepage display/accessibility controls and Staff Portal links on desktop/mobile. Use automatic OS theme, sound on, and 100% app scale while the homepage is mounted; preserve saved staff preferences and restore them when leaving.
- Remove `Access key + birthdate` helper wording from the homepage, not from applicant sign-in.
- Replace homepage semester/date-range badges with a subtle academic-year notice. Claim applications are open only when the existing public intake eligibility query confirms an effective intake window; never infer openness from an active cycle alone.
- Support optional subtle course background images with a legible gradient and missing/failed-image fallback; no new course imagery or factual copy is invented.

## Capabilities

### New Capabilities

- `institutional-public-homepage`: Institution-first public homepage with real-or-replaceable media, mission/story sections, program discovery entry, admissions gateway, and responsive public navigation.
- `public-experience-foundation`: Reusable public shell, content/media primitives, motion contracts, simulated-content seams, and public information-architecture routes.

### Modified Capabilities

- None. Existing staff/applicant workflow capabilities remain behaviorally unchanged; this change modifies public presentation and adds public entry points only.
