---
title: 'Release Day terminology alignment'
type: chore
created: '2026-10-15'
status: done
review_loop_iteration: 0
baseline_commit: 7f9449cc5c7bb112198088d5e1560ca0c574abad
context:
  - docs/project-context.md
  - GLOSSARY.md
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** Release screens and Xiam guides use Release Day, Day of Release, consultation, and appointment interchangeably. Some guides name controls that no longer exist, so staff and applicants cannot reliably match instructions to the interface.

**Approach:** Align current user-facing release scheduling and conduct language to Release Day across staff/applicant surfaces, shared descriptions, notices, and registered walkthroughs. Preserve the distinction between a staff-managed Release Day session and an individual applicant's Release Day appointment.

## Boundaries & Constraints

**Always:** Use Release Day for the operational workspace; Release Day Scheduling for the scheduling list; Schedule Release Day for its create CTA; Manage Release Days for navigation to the scheduling list. Use Release Day session for the scheduled event and Release Day appointment for an applicant's slot. Preserve the broader Release of Results phase, actual online consultation, and academic advising/counseling meanings. Preserve existing layout, permissions, destinations, eligibility, privacy gates, and lifecycle facts. Preserve all concurrent edits.

**Ask First:** Any change requiring a different business meaning, mutation rule, stored institutional content rewrite, or broader scope than presentation and matching current contracts.

**Never:** Global consultation/appointment replacement; schema, route, model, capability, event, tool, or tour identifier renaming; historical record rewrites; data reset/reseed; new workflow engines; manuscript or legacy source rewriting. Do not claim that booking, result release, encounter completion, and advising completion are interchangeable.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|---|---|---|---|
| Staff scheduling | Existing authorized scheduling list | Schedule Release Day opens the existing create destination; Manage Release Days opens the existing list | Existing denied states retained with aligned visible wording |
| Applicant booking | Eligible applicant viewing available sessions or existing assignment | Release Day appointment wording identifies their individual reservation | Preserve validation conditions and reservation outcomes |
| Xiam walkthrough | Registered release scheduling or operational guide | Release Day titles and instructions match real current controls | Preserve existing targeting, navigation and unavailable-state behavior |
| Separate concepts | Online encounter, academic advice, result publication, or exam appointment | Keep the specific service/fact name rather than replacing it with Release Day | No expanded availability or privacy promises |

</frozen-after-approval>

## Code Map

- `system/resources/js/Pages/Consultation/{Dashboard,ConsultationSessions,ConsultationSessionCreate,ConsultationSessionEdit,ConsultationSessionShow,Waitlist}.svelte` — staff queue, scheduling, event details and feedback.
- `system/resources/js/Pages/Applicant/{ReleaseSchedule,ReleaseDay,Results,MyQr,ApplicantLayout}.svelte` — applicant reservation, encounter, results and shared guidance.
- `system/resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte`, shared admission-support components and setup return links — contextual release labels; retain actual advice decisions.
- `system/resources/js/lib/walkthrough/manifest.ts` and `tours/{consultation-scheduling,consultation-hub,applicant-consultation}.ts` — registered guide discovery and instruction text.
- `system/app/Applicant/Support/ApplicantPortalProjection.php`, applicant release/booking controllers and `system/app/Consultation/Actions/` — user-visible status, validation and flash strings only.
- `system/app/Notifications/Templates/CommunicationTemplateRegistry.php` and notification presentation queries/components — built-in future notice copy; do not mutate stored notices/templates.
- `system/app/Ai/Skills/Catalog/consultation-scheduling/SKILL.md`, Xiam progress/capability descriptions and page capability packs — visible scheduling descriptions only; execution contracts unchanged.
- `system/app/Support/Navigation/StaffNavigationBuilder.php`, `system/app/Applicant/Support/ApplicantNavigationBuilder.php` — existing authorized navigation; clarify release scheduling labels without changing access.
- `GLOSSARY.md`, this owning OpenSpec and the lifecycle presentation contract — canonical language, not additional implementation authority.

## Tasks & Acceptance

**Execution:**
- [x] Align staff session/queue labels and registered staff guides, retaining current controls and destinations.
- [x] Align applicant booking/status/error messages and release-context links without changing projection data or decisions.
- [x] Align shared navigation, Xiam descriptions and built-in notice presentation where they describe this workflow.
- [x] Synchronize current terminology contracts, owner tasks/HANDOFF and master checkpoint; retain historical evidence as historical.
- [x] Exercise the compiled desktop/mobile surfaces and registered tours, run affected existing tests, scoped PHP formatting if needed, production build and strict OpenSpec validation. Broader backend failures are explicitly recorded in HANDOFF §9; no green backend/full-suite claim.

**Acceptance Criteria:**
- Given staff can access release operations, when they follow queue-to-scheduling-to-create navigation, then visible names consistently distinguish Release Day from its scheduling workspace and preserve the same destinations.
- Given an applicant's appointment exists, when their schedule/results guidance renders, then reservation status is not presented as proof of encounter completion or result availability.
- Given a release guide is opened, when instructions name a control, then the actual control has the same label and no obsolete Consultation & Triage workspace title appears.
- Given an online consultation or separate academic-advising decision, when its explanation renders, then its service meaning and authority remain unchanged.

## Spec Change Log

- Integration review: aligned scheduling table/card empty states and cancellation dialogs missed by the first copy pass. Updated the actual built-in reservation-notice config and prospective action label, not only the template registry, so future notices use the same appointment vocabulary; stored notices remain unchanged.
- Actual applicant walkthrough acceptance exposed an existing unregistered page key and stale target selectors. Both page props now reference the existing `applicant-consultation` registration, and its targets reference the existing `release-schedule-header` / `release-schedule-content` elements. No registered identifier, route, tour flow or page element ID was renamed.
- Initial build caught a missing options-object closer adjacent to an edited advising error message; restored before final verification. Removed the obsolete Form 138 wording assertion exposed by focused walkthrough tests rather than repinning incidental copy.
- Backend verification exposed an accidentally omitted reservation-template `default_action_route`; restored the original `applicant.consultation` value, confirmed by the implementer's pre-edit history. No new destination was introduced.
- Compiled UI acceptance aligned the queue's empty-state list action and breadcrumb-derived browser title. The scheduling header lacked its registered guide entry; restored the existing shared header tour integration and pointed its steps at existing list/create targets. Historical Xiam chat text is retained, not rewritten.

## Design Notes

Legacy disposition is presentation REWRITE only: the nearest legacy Release/Index is a result-management list, not authority for renaming greenfield state. Preserve established greenfield journeys and GF-22 loading/empty/denied/conflict behavior. This owner governs navigation/presentation; approved founder vocabulary supersedes Day of Release wording in the current lifecycle presentation contract without broadening that contract's implementation scope.

## Verification

Use affected existing Vitest/Pest files discovered from actual consumers rather than permanent source-text or wording-only assertions. Remove obsolete wording assertions instead of re-pinning them. Run `npm run build`, scoped `vendor/bin/pint --dirty --format agent` for changed PHP, and `openspec validate consultation-lifecycle-and-navigation-cohesion --strict`. Browser proof covers authenticated staff dashboard, scheduling/create, Xiam walkthrough opening, applicant release views where existing access permits, and 390px layouts. No domain mutation or reseed is required; record any populated-state limit explicitly.

## Suggested Review Order

**Vocabulary and staff handoff**

- Read the approved session-versus-appointment distinction first.
  [GLOSSARY.md:59](../../../GLOSSARY.md#L59)
- Follow the operational queue's scheduling-list action.
  [Dashboard.svelte:437](../../../system/resources/js/Pages/Consultation/Dashboard.svelte#L437)
- Review the scheduling create entry and shared guide integration.
  [ConsultationSessions.svelte:389](../../../system/resources/js/Pages/Consultation/ConsultationSessions.svelte#L389)

**Applicant guidance and notices**

- Check individual reservation language and the real guide registration.
  [ReleaseSchedule.svelte:242](../../../system/resources/js/Pages/Applicant/ReleaseSchedule.svelte#L242)
- Check prospective built-in reservation copy without rewriting stored notices.
  [notification-messages.php:65](../../../system/config/notification-messages.php#L65)
- Check draft-save instructions match the actual control.
  [consultation-scheduling.ts:37](../../../system/resources/js/lib/walkthrough/tours/consultation-scheduling.ts#L37)

**Verification**

- Review the recorded browser evidence, test outcomes and demo boundaries.
  [HANDOFF.md:102](HANDOFF.md#L102)

