---
title: 'Applicant Form Guidance, Optional Collapsible Subjects, and Xiam Controls'
type: 'feature'
created: '2026-10-06'
status: 'done'
baseline_commit: 'ea44d888562391d40171dd42d87fc591462d242e'
review_loop_iteration: 0
context:
  - 'docs/GREENFIELD-MASTER-REFERENCE.md'
  - 'docs/project-context.md'
  - 'docs/greenfield-foundation/decisions/D-086-intake-grades-and-privacy-consent.md'
  - 'docs/greenfield-foundation/decisions/D-085-applicant-access-credential.md'
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** The public admission application form lacks contextual per-field guidance and interactive Xiam assistance; subject grades are rendered in a flat list with GWA without clarifying that subjects are optional counseling data; the Xiam assist panel uses a confusing minus icon instead of a standard close icon; and applicant access assumes mandatory email possession, creating an inclusiveness barrier for applicants without digital contacts.

**Approach:** Add accessible question-mark popovers across all apply fields, hook a dedicated Kuya Xiam application walkthrough tour, isolate subject grades in an optional collapsible section with GWA remaining visible, replace the Xiam panel minimize glyph with an "X" close icon, and formalize the inclusiveness architecture ensuring access key and birthdate provide complete portal access even without email or phone.

## Boundaries & Constraints

**Always:**
- Keep GWA visible and mandatory in the primary Academic Background grid.
- Keep subject grades optional on the public intake form, decoupled from TabFM model-required benchmark settings.
- Retain existing post-submission amendment and correction routes (`/applicant/applications/{attempt}/correct`) for updating grades prior to final acceptance.
- Preserve D-085 credential security: access keys are hashed with sha256 in the database and never logged or exposed in plaintext.
- Maintain Svelte 5 runes (`$state`, `$derived`, `$props`) and Tailwind CSS v4 styling matching the project's kit conventions.

**Ask First:**
- Making `email` nullable on the public submit request requires approval for synthetic email generation (`applicant.{id}@internal.nexiam.local`) during User creation.

**Never:**
- Never hardcode subject grade column names in the database schema or form requests (preserve D-086 `intake_grade_fields` catalog pattern).
- Never allow TabFM benchmark authoring or counselor live calibration to mutate public intake form validation rules.
- Never prevent applicants without subject grades from completing submission or entering the exam pipeline.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| Field guidance hover/focus | User hovers or focuses question mark next to any field | InfoPopover displays clear contextual help without layout shift | Closes on Escape or outside click |
| Xiam tour trigger | Applicant clicks Kuya Xiam glyph beside page header | XiamNpcDialog opens `applicant-apply-guide` tour walking through form sections | Close button terminates tour cleanly |
| Collapsed subjects toggle | User opens apply form | GWA is visible; subject grades are collapsed with "Additional subject grades (optional)" toggle | Auto-expands if any subject field triggers validation error |
| Submit without subjects | GWA filled, all subject fields left blank | Submission succeeds; attempt created with GWA and empty subject grade values | Standard success redirection to confirmation |
| Close Xiam panel | User clicks header close button on open XiamAssistPanel | Panel closes using "X" icon (`aria-label="Close Xiam"`) | No unexpected state reset |
| No-contact applicant | Applicant has no email and no phone | Application accepts submission; access key and birthdate permit portal entry | Fallback synthetic user email created safely without delivery crashes |

</frozen-after-approval>

## Code Map

- `system/resources/js/Components/kit/InfoPopover.svelte` -- Update glyph from `Info` to `CircleHelp` for uniform question-mark help.
- `system/resources/js/Pages/Admission/Apply.svelte` -- Add field-level help popovers, Xiam walkthrough integration, and collapsible subject grades section.
- `system/resources/js/Components/kit/Xiam/XiamAssistPanel.svelte` -- Change top-bar minimize button from `Minus` to `X`.
- `system/resources/js/lib/walkthrough/manifest.ts` -- Register `applicant-apply-guide` tour metadata.
- `system/resources/js/lib/walkthrough/tours/applicant-apply-guide.ts` -- Define multi-step application walkthrough tour steps.
- `system/resources/js/lib/walkthrough/tours.ts` -- Register tour builder in tour lookup registry.
- `system/resources/js/lib/walkthrough/types.ts` -- Define `ApplicantApplyContext` interface.
- `system/app/Admission/Actions/AuthenticateApplicantWithAccessKey.php` -- Support synthetic placeholder email when identity email is empty.
- `system/app/Http/Requests/Admission/SubmitAdmissionRequest.php` -- Allow nullable email when supported by institution policy.

## Tasks & Acceptance

**Execution:**
- [x] `system/resources/js/Components/kit/InfoPopover.svelte` -- Replace `Info` icon with `CircleHelp` -- Standardizes contextual help glyph to a question mark.
- [x] `system/resources/js/lib/walkthrough/types.ts` -- Add `ApplicantApplyContext` interface -- Provides typed walkthrough context for the apply page.
- [x] `system/resources/js/lib/walkthrough/tours/applicant-apply-guide.ts` -- Create application guide tour definition -- Guides prospective applicants through form sections and access keys.
- [x] `system/resources/js/lib/walkthrough/manifest.ts` -- Add manifest entry for `applicant-apply-guide` -- Enables search and discovery in Xiam help catalog.
- [x] `system/resources/js/lib/walkthrough/tours.ts` -- Register `applicant-apply-guide` in tours map -- Connects tour key to the dialog renderer.
- [x] `system/resources/js/Pages/Admission/Apply.svelte` -- Integrate `TourTriggerGlyph`, `XiamNpcDialog`, field-level `InfoPopover` elements, and collapsible optional subject grades UI -- Delivers applicant guidance and clean visual hierarchy.
- [x] `system/resources/js/Components/kit/Xiam/XiamAssistPanel.svelte` -- Replace `<Minus class="size-4" />` with `<X class="size-4" />` and update labels to "Close Xiam" -- Clarifies panel dismissal action.
- [x] `system/app/Admission/Actions/AuthenticateApplicantWithAccessKey.php` -- Generate synthetic email fallback for email-less applicants during user provisioning -- Prevents authentication lockouts for applicants without digital contact.
- [x] `system/tests/Feature/Admission/AdmissionFlowTest.php` -- Add test verifying submission without subject grades and apply form walkthrough props -- Confirms regression safety.

**Acceptance Criteria:**
- Given an applicant on `/apply`, when inspecting form fields, then every input label displays an accessible question-mark popover explaining the field.
- Given an applicant on `/apply`, when clicking the Kuya Xiam glyph in the header, then an interactive guide opens explaining identity, GWA, optional subjects, and access keys.
- Given the Academic Background section on `/apply`, when the page loads, then GWA is visible while subject grades are enclosed in a collapsed toggle clearly labeled optional.
- Given an applicant who leaves subject grades empty, when submitting valid GWA and required details, then the application is successfully created without errors.
- Given an open Xiam assist panel, when viewing the top-right header, then an "X" icon is displayed with title and aria-label "Close Xiam".

## Design Notes

The collapsible subjects toggle uses a clean card container:
```svelte
<details class="group rounded-xl border border-border/80 bg-card/40 p-4 transition-all" bind:open={subjectsOpen}>
  <summary class="flex cursor-pointer items-center justify-between text-sm font-medium text-foreground">
    <span class="flex items-center gap-2">
      <span>Additional subject grades</span>
      <span class="rounded-full bg-muted px-2 py-0.5 text-xs text-muted-foreground">Optional</span>
    </span>
    <ChevronDown class="size-4 text-muted-foreground transition-transform group-open:rotate-180" />
  </summary>
  <p class="mt-2 text-xs text-muted-foreground">
    Digital subject grades (English, Math, Science) are optional and used for Academic Guidance counseling. You may leave them blank.
  </p>
  <div class="mt-4 grid gap-4 sm:grid-cols-2">
    <!-- subject fields -->
  </div>
</details>
```

## Verification

**Commands:**
- `docker compose exec -T app php artisan test --compact tests/Feature/Admission/AdmissionFlowTest.php` -- expected: All admission flow tests pass.
- `vendor/bin/pint --dirty --format agent` -- expected: Clean PHP style.
- `/home/user/.agents/skills/impeccable/scripts/impeccable detect --json system/resources/js/Pages/Admission/Apply.svelte` -- expected: Clean visual design check.

**Manual checks (if no CLI):**
- Verify on desktop (1440px) and mobile (390px) that question mark popovers open on hover/focus/tap.
- Verify that clicking Kuya Xiam launches the multi-step application guide.
- Verify that the subject grades section is collapsed by default and expands cleanly when toggled.
- Verify that the Xiam assist panel close button renders an "X" and dismisses the panel.

## Suggested Review Order

**Applicant Application Guidance & Optional Subjects UI**

- Field-level question marks, header walkthrough tour trigger, and collapsible optional subject grades.
  [`Apply.svelte:113`](../../system/resources/js/Pages/Admission/Apply.svelte#L113)

- Contextual help popover standardized to CircleHelp with accessible ARIA descriptions and responsive width.
  [`InfoPopover.svelte:60`](../../system/resources/js/Components/kit/InfoPopover.svelte#L60)

**Xiam Controls & Walkthrough Integration**

- Replaced minus glyph with X icon and updated label to Close Xiam.
  [`XiamAssistPanel.svelte:1899`](../../system/resources/js/Components/kit/Xiam/XiamAssistPanel.svelte#L1899)

- Application guide multi-step walkthrough definition explaining identity, GWA, optional subjects, and access keys.
  [`applicant-apply-guide.ts:13`](../../system/resources/js/lib/walkthrough/tours/applicant-apply-guide.ts#L13)

- Registry and manifest metadata entries for discoverable walkthrough guide.
  [`manifest.ts:238`](../../system/resources/js/lib/walkthrough/manifest.ts#L238)

**Inclusiveness Architecture (No-Contact Applicant Authentication)**

- Deterministic synthetic user provisioning preventing portal login lockouts for applicants without email.
  [`AuthenticateApplicantWithAccessKey.php:58`](../../system/app/Admission/Actions/AuthenticateApplicantWithAccessKey.php#L58)

**Verification & Tests**

- Pest regressions verifying submission without subjects and access key authentication with null email.
  [`AdmissionFlowTest.php:210`](../../system/tests/Feature/Admission/AdmissionFlowTest.php#L210)

- Vitest regression verifying applicant apply guide resolution and step content.
  [`walkthrough-resolver.test.ts:53`](../../system/tests/frontend/walkthrough-resolver.test.ts#L53)
