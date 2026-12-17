## Why

Applicants must interpret disconnected Release Day, program acknowledgement and clearance screens, while repeated page changes leave applicants and staff without reliable first-use guidance. Preserve the existing applicant Home composition as the navigation anchor, clarify applicant responsibilities versus staff processing, and introduce remembered first-page Xiam walkthroughs across authorized workspaces.

## What Changes

- **BREAKING presentation:** Remove applicant sidebar/hamburger workflow navigation. Preserve the existing applicant Home phase groups, progress line, ordering and visual vocabulary; do not insert a new next-step hero or duplicate progress. Desktop uses approximately 30% Home / 70% selected detail; mobile retains full-page detail with the existing branded header, not a `‹ Home / page title` replacement. Founder amendment2026-10-24 exposes the existing Release Day Scheduling step independently after Exam Scoring and before Release Day, using consistent numbered cards/detail actions and retaining completed appointment facts.
- Mobile dock becomes Home / existing QR Pass / Tools. Tools contains the existing Wayfinder, Xiam Chat and FAQs & Office Inquiry utilities, with a three-part icon and visible label. Preserve contextual Find venue/office entry points and discoverability of all other previously authorized destinations.
- Present evidence-backed Release Day endings, academic review versus requested appearance, asynchronous document checks versus explicit correction requests, recorded Registrar instructions and final confirmed-clearance completion without claiming external enrollment.
- **BREAKING contract reconciliation:** Supplemental applicant program acknowledgement SHALL NOT block admission clearance. The current readiness evaluator already accepts a pending-acknowledgement selection; older clearance spec text conflicts and must be reconciled. Preserve this behavior, inspect remaining consumers and change code only where an actual conflicting gate exists. Keep effective program selection, quota, required academic outcomes and other prerequisites intact. Optional program-plan updates distinguish intention, permitted official change and applicant-reported external enrollment; reporting is not institutional verification.
- Automatically introduce each eligible page on first exploration with the existing Xiam walkthrough engine; persist seen/progress decisions, avoid account leakage or repeated visits, support replay, and cover applicant and other authorized workspaces rather than applicant-only rollout.
- Reconcile requirements/stories, page-state contracts, whole-journey use cases and walkthrough inventory before implementation; ship only with isolated clickable scenarios and observed desktop/mobile behavior.

## Capabilities

### New Capabilities

- `applicant-home-detail-navigation`: Preserved Home list-detail shell, branded mobile header, dock/tools and complete destination migration.
- `applicant-outcome-and-program-plans`: Outcome-specific applicant guidance, optional acknowledgement, bounded program-plan reporting and department-office handoffs.
- `remembered-page-walkthroughs`: Cross-workspace automatic first-page walkthroughs, stable identities, progress persistence, safe target handling and replay.

### Modified Capabilities

None registered in `openspec/specs/` for these areas; current owning change contracts are explicitly reconciled in the design. This change prospectively supersedes only named conflicting requirements, not historical implementation evidence.

## Impact

Applicant Svelte layout/Home/detail pages; own-scope applicant projections/controllers; clearance and program-selection acknowledgement consumers; department-location resolution; shared walkthrough component/registry, mounted shells and persistence; notification/help/capture callers and use-case documentation. GF-21 remains authorization authority; Xiam gateway/privacy/action rules remain unchanged. No new dependency, provider change, shared-data operation, deployment or implementation is authorized by this planning session.

## Non-goals

No Home redesign, staff shell redesign, enrollment tracking, automatic program/quota reassignment, inferred consent, new paper-follow-up policy, AI-controlled domain actions or arbitrary route availability. Approximately 30/70 is responsive intent, not permission to compress unreadable panes. Planning completeness does not imply implementation readiness while named domain or coverage decisions remain open.
