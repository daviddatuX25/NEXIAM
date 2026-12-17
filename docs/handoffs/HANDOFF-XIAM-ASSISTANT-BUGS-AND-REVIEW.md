# Handoff: Xiam Assistant Bugs Diagnosis, Fixes & Reviewer Hardening

**Date:** 2026-10-07  
**Scope:** Xiam Assistant Client & Backend Runtime (`system/app/Ai/`, `system/resources/js/Components/kit/Xiam/`, `system/resources/js/Components/kit/ToastManager.svelte`)  
**Status:** Verified, Tested & Production Compiled  

---

## 1. Executive Summary

During testing of the Xiam assistant on the applicant portal (Inquiry mode, student `PORT-DEFL`), three bugs were reported and investigated:
1. **Unformatted Navigation Links:** Xiam output `[[applicant.program_choice]] page` as raw unparsed text instead of formatting it into a clickable action button.
2. **Redundant In-Panel Status Banners:** Switching modes or applying actions inserted an inline banner under the Xiam panel header instead of relying on universal Toasts, with mobile toasts hiding behind modals.
3. **Usage Counter Reverting & Cramped Header Copy:** The usage counter showed `2/15 asks` during messaging but reverted to `0/15 asks` after idle polling; the header copy was also too long.

All three issues were diagnosed from live database traces and code paths, resolved, reviewed by an independent `reviewer` subagent, hardened against the reviewer's findings, and verified with automated Pest tests and headless browser smoke runs on desktop and mobile.

---

## 2. Root Cause Analysis & Reproductions

### Bug 1: Navigation Token Matching
- **Observation:** In response to *"Change my course selection"*, the LLM outputted:
  ```
  To proceed, you have two options:
  1. You may switch to **Assistant** mode yourself...
  2. You can navigate directly to the [[applicant.program_choice]] page to review or manage your program options.
  ```
- **Cause:** `XiamNavigationTargets::projectResponse` used an overly strict regex: `/\[\[navigate:([^\]\r\n]{1,120})\]\]/`. Because the LLM omitted the `navigate:` prefix, or introduced minor typos (e.g. `chpice`), the regex failed to match. As a result:
  - `navigation: []` was returned (no button rendered).
  - `removeUntrustedRouteClaims` only removed `\[\[navigate:...\]\]`, leaving the raw token in the text.
- **Proof:** Tinker test confirmed `[[applicant.program_choice]]` returned `navigation: []` with raw text intact, whereas `[[navigate:applicant.program_choice]]` worked.

### Bug 2: Mode Feedback & Mobile Toast Layering
- **Observation:** Switching interaction modes inserted an inline `<div class="border-border ...">{modeError || modeFeedback}</div>` under the header.
- **Cause:** `XiamAssistPanel.svelte` lines 1912–1920 duplicated the feedback already broadcast by `toastInfo` and `toastError`. On mobile, `.toast-placement-below-anchor` used `position: absolute` inside the `<header>`, trapping its stacking context below fixed modals (`z-[60]` / `z-[70]`). Furthermore, `ApplicantLayout.svelte` lacked `<ToastManager />`.

### Bug 3: Usage Counter Reset & Long Copy
- **Observation:** Usage counter showed `2/15 asks` upon turn submission, but reverted to `0/15 asks` after sitting idle.
- **Cause:** `applyUsageView(nextUsage)` unconditionally overwrote `liveUsage = nextUsage`. In `UsageBudgetService`, the daily quota queries `whereDate('created_at', today())`. When the client's local time rolled past UTC midnight or when stale/timezone-mismatched snapshots arrived, `used` reported `0`, overwriting the in-session count. Additionally, lines 1864–1888 rendered a cramped 3-line text block in the header.

---

## 3. Solutions Implemented

### Bug 1: Flexible Navigation Token Resolver (`XiamNavigationTargets.php`)
- Broadened regex in `XiamNavigationTargets::projectResponse` to `/\[\[(?:navigate:)?([a-zA-Z0-9_.-]{1,120})\]\]/`.
- Implemented multi-tier resolution:
  1. Exact ID match against actor's permitted targets (`$byId`).
  2. Normalized ID match (lowercased, `-` normalized to `_`).
  3. Fuzzy match using Levenshtein distance ($\le 2$) for minor typos (e.g. `applicant.program_chpice` $\rightarrow$ `applicant.program_choice`).
- Replaced the token with the friendly label in the text and populated the `navigation` array so the `<Button>Visit {label}</Button>` button renders.
- Updated `removeUntrustedRouteClaims` to strip any leftover unresolvable `\[\[...\]\]` tokens.
- Updated frontend `formatMessageMarkdown` to strip any unparsed bracket syntax as a fail-safe.

### Bug 2: Universal Toasts & Mobile Stacking (`ToastManager.svelte`, `XiamAssistPanel.svelte`)
- Removed the inline mode banner from `XiamAssistPanel.svelte`.
- Mounted `<ToastManager />` in `ApplicantLayout.svelte`.
- Added mobile fixed styling in `ToastManager.svelte`:
  ```css
  @media (max-width: 639px) {
    .toast-placement-viewport,
    .toast-placement-below-anchor {
      position: fixed !important;
      inset-block-start: max(1rem, env(safe-area-inset-top)) !important;
      inset-inline-start: max(1rem, env(safe-area-inset-left)) !important;
      inset-inline-end: max(1rem, env(safe-area-inset-right)) !important;
      width: auto !important;
      z-index: 99999 !important;
    }
  }
  ```

### Bug 3: Guarded Usage Reset & Compact Usage Modal (`XiamAssistPanel.svelte`)
- **Reset Guard:** In `applyUsageView(nextUsage)`:
  ```javascript
  if (liveUsage && Number(liveUsage.used) > 0 && Number(nextUsage.used) === 0) {
      const currentResetsAt = liveUsage.resets_at ? new Date(liveUsage.resets_at).getTime() : 0;
      const nextResetsAt = nextUsage.resets_at ? new Date(nextUsage.resets_at).getTime() : 0;
      if (nextResetsAt <= currentResetsAt || nextResetsAt <= Date.now()) {
          return;
      }
  }
  ```
- **Compact Header Button:** Replaced the 3-line text with an accessible pill button displaying `{usageLabel}` (e.g. `2/15 asks`) and status dot.
- **Usage Details Modal:** Clicking the pill opens a dialog with full breakdowns (allowance, remaining, period, resets_at, credits, and explanation) with Escape key and button dismissal.

---

## 4. Reviewer Agent Audit & Applied Hardening

The `reviewer` subagent evaluated the implementation and raised three findings:
1. **P1 (Modal Accessibility):** Modal claimed `role="dialog"` and `aria-modal="true"` without focus management, `aria-labelledby`, or Escape handling.  
   *Hardening Applied:* Added `bind:this={usageModalEl}`, `aria-labelledby="xiam-usage-title"`, focus management on open, Escape key dismissal, backdrop click dismissal, and focus restoration to `usageButtonEl` on close.
2. **P2 (Touch Targets):** Header pill and modal close controls were undersized on touch devices.  
   *Hardening Applied:* Expanded hit area on the header pill with `before:absolute before:-inset-1`, and gave close buttons `min-h-[44px] min-w-[44px]`.
3. **P2 (Reset Guard Condition):** The reset guard accepted past reset timestamps if `nextResetsAt > currentResetsAt`.  
   *Hardening Applied:* Required `nextResetsAt > Date.now()` in addition to `nextResetsAt > currentResetsAt`.

---

## 5. Verification Evidence

- **Automated Tests:**
  - `tests/Feature/Ai/XiamNavigationTargetsTest.php`: 2 passed (36 assertions) covering unprefixed tokens, typos, standard tokens, and invalid token stripping.
  - Full suite: **38 passed / 327 assertions** across `XiamNavigationTargetsTest`, `XiamApplicantInquiryTest`, `XiamPolicyInquiryRagTest`, `KnowledgeSourceReconciliationTest`, and `SetupHubTest`.
- **Browser Smoke Test (Desktop & Mobile 390px):**
  - Verified header pill displays `2/15 asks`.
  - Verified clicking pill opens `Xiam Usage & Limits` dialog with title and details.
  - Verified Escape key dismisses modal and restores focus (`modalClosedWithEscape: true`).
  - Verified mode switching displays toast notification with `inlineBannerPresent: false`.
  - Verified mobile viewport computed styles: `.toast-manager` has `position: fixed; z-index: 99999; top: 17.5px`.
- **Code Style & Compilation:**
  - `vendor/bin/pint --dirty --format agent` passed.
  - Prettier formatted modified Svelte files.
  - `impeccable detect` returned `[]` (0 design defects).
  - Production build compiled successfully (`npm run build` in 56s).

---

## 6. Modified Files

| File | Changes |
|---|---|
| `system/app/Ai/Context/XiamNavigationTargets.php` | Flexible regex, exact/normalized/fuzzy target resolution, unresolvable token stripping |
| `system/resources/js/Components/kit/ToastManager.svelte` | Fixed mobile placement (`z-index: 99999`) above modals and bottom dock |
| `system/resources/js/Components/kit/Xiam/XiamAssistPanel.svelte` | Removed inline mode banner, added usage pill, accessible usage details modal, reset guard, markdown token fallback |
| `system/resources/js/Pages/Applicant/ApplicantLayout.svelte` | Mounted `<ToastManager />` on applicant pages |
| `system/resources/js/Pages/Assessment/GradingScoreInput.svelte` | Fixed unclosed `<p>` tag causing build failure |
| `system/resources/js/lib/noticeMessageComposer.ts` | Cleaned duplicate type and initialization blocks causing build failure |
| `system/tests/Feature/Ai/XiamNavigationTargetsTest.php` | Regression tests for flexible token parsing, typos, and token stripping |
