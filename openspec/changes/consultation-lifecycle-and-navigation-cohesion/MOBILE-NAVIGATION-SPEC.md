---
title: Unified consultation mobile navigation
type: feature
created: 2026-10-03
status: done
review_loop_iteration: 0
context:
  - docs/project-context.md
  - openspec/changes/consultation-lifecycle-and-navigation-cohesion/design.md
---

<frozen-after-approval reason="human-owned intent">

## Intent

**Problem:** The consultation index and applicant workspace expose inconsistent, competing mobile lookup controls. Counselors need one recognizable Search entry point and reachable detail actions while reviewing evidence.

**Approach:** Share an attached full-width mobile bottom dock (GCash-style, flush to the screen edge with an elevated center circular Search button) and an integrated applicant lookup dialog across both pages. On the consultation index, the dock shows only the elevated center Search circle. On the applicant detail page, the dock displays List on the left, the elevated center Search in the middle, and Record on the right (triggering the consultation decision modal). The lookup dialog embeds a live camera QR scanner directly inside the modal by default (eliminating nested modals); focusing or clicking the search input automatically hides the camera feed and reveals manual search results, with an explicit button to return to the live camera. Detail tabs remain sticky with explicit selected state styling.

## Boundaries & Constraints

**Always:** Reuse the authorized lookup endpoint, server-authored can_consult/status_label, global scanner, existing decision modal opener and readiness-disabled state. Preserve current desktop layout, role-specific tabs, session-roster breadcrumbs, and decision behavior. Support safe-area insets, keyboard navigation and modal focus restoration. Bind this cut to the consultation-lifecycle-and-navigation-cohesion OpenSpec before code work.

**Ask First:** Any change to lookup eligibility, decision payload, permissions, camera resolution, or desktop navigation.

**Never:** New scoring heuristics, model recalculation, What-If features, optional-information persistence, inferred RIASEC mappings, new camera engines, or direct decision submission from the dock. Never offer Start for can_consult=false.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected behavior | Error handling |
|---|---|---|---|
| Index Search | Authorized ready index, tap center circle | Manual lookup opens and focuses input; QR is secondary | Existing empty/loading/status semantics preserved |
| Detail Search | Ready guidance workspace, tap center circle | Same lookup surface; selecting eligible result navigates to its workspace | Do not reinterpret readiness |
| Too-short query | Fewer than two trimmed characters | Instruction, no lookup request | Clear previous results |
| Query changes | Rapid typing or dialog closes | Cancel obsolete request; newest results only | Abort is not an error |
| Lookup failure | Network or non-success response | Explicit lookup failure, retry available | Never report failure as no matches |
| Integrated Camera & QR | Open lookup dialog | Live camera stream activates in modal viewport with targeting reticle and direct locator code fallback; focusing/clicking search input automatically stops/hides camera and reveals manual results; "Return to Live Camera Feed" restores camera stream | Camera permission denial gracefully caught with inline status card and retry button |
| Ineligible match | can_consult=false | Show server status, no Start action | No navigation bypass |
| Record | Ready guidance, finalized result | Existing handleDecisionDialogChange(true) opens current form | Existing form validation remains unchanged |
| Not finalized | Ready guidance, unfinished result | Record control disabled, explanation available | No POST from dock |
| Other roles/states | Program Head or denied/non-ready | No guidance dock or lookup dialog opener | Existing authorized page remains unchanged |
| Scroll | Detail tab content scrolls in shell main | Tab strip remains at scrollport top, active tab unmistakable | Do not introduce body-scroll observers |

</frozen-after-approval>

## Code Map

- `system/resources/js/Pages/Consultation/Dashboard.svelte`: index header lookup, inline lookup, duplicate modal, fixed two-action dock.
- `system/resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte`: mobile tabs, header Record action, handleDecisionDialogChange and existing decision dialog.
- `system/resources/js/Pages/Staff/StaffLayout.svelte`: 80px non-scrolling header; main#main-content is actual scrolling element; mounts global scanner.
- `system/resources/js/lib/scan-modal.js`: existing admission-support scanner handoff.
- `system/resources/js/Components/ui/dialog/`: existing accessible modal primitives.
- `system/resources/js/Components/ui/tabs/`: existing selected/keyboard tab semantics.

## Tasks & Acceptance

**Execution:**
- [x] Extend owning design/spec/tasks with this mobile contract and legacy disposition: nearest legacy Release/Index is result management, not an equivalent consultation lookup/dock. Preserve existing greenfield lookup/modal behavior.
- [x] Create `system/resources/js/Components/consultation/ConsultationMobileDock.svelte`: index/detail modes, onSearch, listHref, onRecord, recordDisabled. Center Search circle; optional detail side actions; mobile-only; shared bottom clearance.
- [x] Create `system/resources/js/Components/consultation/ApplicantLookupDialog.svelte`: extract endpoint-backed manual search, cancellation, eligibility/status presentation, QR handoff and truthful error/retry state into one shared implementation.
- [x] Update `system/resources/js/Pages/Consultation/Dashboard.svelte`: replace mobile dock and duplicate modal with shared surfaces; preserve desktop inline lookup presentation and existing queue/scheduling actions. Gate openers on authorized ready state.
- [x] Update `system/resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte`: add shared detail dock and lookup; mobile header Record action moves to right dock action; desktop header action stays. Wire existing modal opener, keep readiness gating, sticky tab strip and bottom clearance.
- [x] Exercise both mobile pages in browser; backend tests intentionally unchanged because no server contract changed. Final production build passed after review fixes.
- [x] Update owning HANDOFF and master checkpoint with exercised evidence, limits, seed credentials and reproduction.

**Acceptance Criteria:**
- Given index at mobile width, when loaded, then only the centered Search action appears in its bottom dock.
- Given detail at mobile width, when loaded as guidance, then List, center Search and Record consultation appear in that order without duplicate mobile Record buttons.
- Given either page, when Search opens, then manual entry is immediately available and Scan QR is inside that dialog rather than a separate dock action.
- Given active detail content, when scrolled, then the selected tab stays visible beneath the shell header and final content can scroll clear of the dock.
- Given a lookup or decision modal, when opened, then bottom controls cannot compete for focus or overlap modal actions.

## Design Notes

The shell main already begins below its header: sticky tabs use top:0 inside main, not an additional 80px offset. Keep dock below z-50 dialogs. Use one row with accessible 44px minimum side-action targets and a larger center circular Search target. Do not squeeze full labels into tiny text; Record can have a short visible label and full accessible name. Content clearance includes rendered dock height plus bottom offset and device safe area.

Index:  [ ══════════════ ( Search ) ══════════════ ] (Attached flush to screen bottom)
Detail: [ ‹ List ═══════ ( Search ) ═══════ Record ] (Attached flush to screen bottom)

## Verification

- `npm run build` from system: affected Svelte surfaces compile; distinguish existing unrelated warnings.
- Mobile browser at 390px and 320px: dock actions, manual lookup, no matches, eligible/ineligible statuses, QR modal handoff, List navigation, Record modal opening and disabled state, sticky selected tabs and safe-area clearance.
- Desktop browser: existing header action and lookup remain usable, mobile dock absent.
- Existing server lookup/decision tests retain eligibility, capability and mutation contracts. No broad rerun to reconfirm user-reported failures.

## Spec Change Log

- Initial scope distilled from founder's unified center-Search dock instruction and two parallel read-only navigation investigations. Earlier What-If and arbitrary score-bonus work excluded.
