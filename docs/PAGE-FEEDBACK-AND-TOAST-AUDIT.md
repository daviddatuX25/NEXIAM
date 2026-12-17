# Page Feedback & Toast Audit: Program Head, Dean & Setup Governance

**Date:** 2026-10-11  
**Auditor:** NEXIAM Engineering  
**Scope:** Program Head workspace, Dean & Setup governance, Quota governance, Public profile management, TabFM benchmark studio, and Staff shell flash-to-toast pipeline.

---

## 1. Executive Summary

A critical user feedback issue was reported:
> *"some pages do not have proper feedback still!!!! .. so we can mass explore this gap... like the program dean i try to publish or so .. no feedback happened ...."*

Our mass audit traced the root cause to four systemic disconnects between backend mutation handling and client-side feedback mechanisms:
1. **The Global Flash-to-Toast Bridge Stagnated on Subsequent Actions:** In `ToastManager.svelte`, `lastStatus`, `lastSuccess`, `lastWarning`, and `lastError` were never reset when flash keys became null. Furthermore, consecutive identical messages (e.g. saving quotas or updating programs twice) shared the same string value, causing `flash.status !== lastStatus` to evaluate to `false` and suppress subsequent toasts completely. Additionally, `flash.status` was routed to subtle `info()` toasts instead of affirmative `success()` toasts.
2. **Direct JSON & Fetch Pipelines Bypassed Inertia Flash Entirely:** Core Dean/Program Head mutation workflows—including **TabFM Benchmark Studio** (`TabFmStudio.svelte`), **Program Public Details** (`ProgramPublicDetails.svelte`), **Advising Notes** (`TabFmStickyNoteBoard.svelte` / `ApplicantAdmissionSupport.svelte`), and **Governance Discussions** (`GovernanceDiscussionPanel.svelte`)—use client-side `fetch()` with `Accept: application/json` directly against JSON API controllers. These endpoints never pass through `HandleInertiaRequests` flash session sharing and previously lacked client-side `toastSuccess` / `toastError` invocations.
3. **Registrar Quota Access Protocol Mismatch:** `Hub.svelte`'s `changeRegistrarGrant` issued `router.post()` without the required `idempotency_key` parameter, while `RegistrarQuotaGovernanceGrantController` returned a raw `JsonResponse` instead of an Inertia redirect, failing Inertia navigation and leaving the user with an unresolved request.
4. **Silent Controller Redirects & Omitted Flash Keys:** `TestKitController.php` and `ReportTemplateController.php` contained redirect and `back()` mutations that returned without `->with('status', ...)`, or used non-shared keys like `'message'`. `HandleInertiaRequests.php` also omitted `'warning'` and `'message'` from the shared `flash` array.

---

## 2. Root Cause Analysis

### A. ToastManager & StaffLayout Stacking Context
- **Tracking Bug:** `ToastManager.svelte` previously tracked state with:
  ```js
  if (flash.status && flash.status !== lastStatus) {
      lastStatus = flash.status;
      info(flash.status);
  }
  ```
  When `flash.status` was cleared to `null` on subsequent navigations, `lastStatus` was never reset. On subsequent saves that returned the same status string (e.g. `'Program quota saved.'`), the equality check failed and no toast appeared.
- **Reference Tracking:** In Inertia, each full navigation or redirect creates a freshly deserialized `page.props.flash` object. We updated `ToastManager.svelte` to detect new flash objects via `flash !== lastFlashRef` and reset tracking variables when flash properties are falsy.
- **Severity Alignment:** Laravel controllers across NEXIAM use `->with('status', '...')` for positive confirmations. `ToastManager.svelte` now routes `flash.status` to `success()` (unless error/denial terms are present), giving affirmative audio and green `CheckCircle` visual confirmation.
- **Visual Contrast & Stacking:** Toast containers previously used `color-mix(..., 10%, transparent)` which made them 90% transparent and hard to read over busy tables. They now mix with `var(--card-solid, var(--background))`. In `StaffLayout.svelte`, `<header>` was raised from `z-20` to `z-40` so toasts and dropdowns are never occluded by lower layout elements.

### B. Program Public Details Publish & Save Workflow
- **File:** `system/resources/js/Pages/Setup/ProgramPublicDetails.svelte` and `system/resources/js/Components/Communications/ProgramProfileEditor.svelte`
- **Issue:** Program Deans and Program Heads editing degree profiles (BSN, BSIT, etc.) via `/setup/programs/{id}/public-details` clicked "Save draft" or "Publish saved draft revision". The requests were submitted via `fetch()` to `ProgramPublicProfileController`, which responded with JSON. The component only updated `statusMessage`, which rendered at the very top of the page—completely out of view from the bottom right "Save and publish" action card.
- **Fix:** Added `toastSuccess(statusMessage)` and `toastError(statusMessage)` on command completion, added toasts on photo staging, and added an inline status banner directly inside the "Save and publish" action card above the action buttons.

### C. TabFM Benchmark Studio & Advising Notes
- **File:** `system/resources/js/Pages/Setup/AdmissionSupport/TabFmStudio.svelte`
- **Issue:** All 12 benchmark and advising note mutations (saving drafts, recovering historical benchmarks, rebasing, restoring revisions, publishing benchmark sets, activating benchmark sets, sharing/retracting advising notes, copying notes across cycles, and approving/applying subject bindings) use `governanceRequest()` via raw `fetch()`. The component only updated local `notice` or `error` variables, which rendered in a small banner above the fold that auto-dismissed after 5 seconds. Users scrolled into the Calibrator or Confirmation Dialog saw zero feedback.
- **Fix:** Connected reactive `$effect` handlers to `notice` and `error` in `TabFmStudio.svelte` to immediately trigger `toastSuccess(currentNotice)` and `toastError(currentError)` alongside enhanced high-visibility inline banners.

### D. Registrar Quota Governance Grants
- **Files:** `system/resources/js/Pages/Setup/Programs/Hub.svelte` & `system/app/Http/Controllers/Setup/RegistrarQuotaGovernanceGrantController.php`
- **Issue:** `changeRegistrarGrant` called `router.post()` without `idempotency_key` (triggering 422 validation errors), and the controller always returned `JsonResponse` (breaking Inertia's redirect protocol).
- **Fix:** Added `idempotency_key: newIdempotencyKey()` and explicit `toastSuccess` / `toastError` in `Hub.svelte`. Updated `RegistrarQuotaGovernanceGrantController` to detect Inertia requests (`$request->header('X-Inertia')`) and return `back()->with('status', ...)` with error bag preservation, while preserving pure JSON responses for HTTP API callers.

### E. Quota Facts Refresh & Cycle Navigation
- **File:** `system/resources/js/Pages/Setup/Quotas.svelte`
- **Issue:** Clicking "Refresh facts" reloaded partial props silently with no user feedback. Cycle switches that failed gave no toast error.
- **Fix:** Added `toastSuccess('Quota projections refreshed.')` on `refreshContext` success, and `toastError` on failures.

### F. Program Head Pipeline & Pre-Enrollment List Endorsements
- **File:** `system/resources/js/Pages/ProgramHead/ProgramShow.svelte`
- **Issue:** When a Dean or Program Head endorsed the official pre-enrollment list or resolved a candidate follow-up, failure modes had no toast notifications, and `flash.status` was only visible if the user noticed header toasts.
- **Fix:** Added `toastError` on form submission failures and an inline status banner that renders directly beneath the page header when `page.props.flash?.status` is present.

### G. Public Policies Management
- **File:** `system/resources/js/Pages/Communications/Policies/Index.svelte`
- **Issue:** When publishing, designating intake, or withdrawing public policies, `onSuccess` re-triggered an immediate partial list reload (`refreshFilteredList()`) without triggering client-side toasts (unlike `Communications/Index.svelte`).
- **Fix:** Added `toastSuccess` and `toastError` handlers for `publish`, `designateIntake`, and `withdraw` actions.

### H. Backend Silent Mutations
- **Files:** `TestKitController.php` and `ReportTemplateController.php`
- **Issue:** Several actions (`activate`, `retire`, `revoke`, `selectReceipt` in `TestKitController`; `store`, `update`, `activate`, `deactivate`, `destroy` in `ReportTemplateController`) redirected without flash messages or used the non-shared key `'message'`.
- **Fix:** Standardized all mutation redirects to include descriptive `->with('status', ...)` messages and shared `'warning'` and `'message'` in `HandleInertiaRequests.php`.

---

## 3. Full Audit & Remediation Matrix

| Area / Page | Controller | Action / Mutation | Prior Behavior | Remediated Behavior |
| :--- | :--- | :--- | :--- | :--- |
| **Program Public Profile** (`Setup/ProgramPublicDetails.svelte`) | `ProgramPublicProfileController` | Publish saved revision | Silent JSON response; status banner far above fold | Immediate `toastSuccess` toast + local status banner in action card |
| **Program Public Profile** (`Setup/ProgramPublicDetails.svelte`) | `ProgramPublicProfileController` | Save draft revision | Silent JSON response; status banner far above fold | Immediate `toastSuccess` toast + local status banner in action card |
| **Program Public Profile** (`Setup/ProgramPublicDetails.svelte`) | `ProgramPublicProfileController` | Stage photos | Errors only shown as field text | `toastSuccess` on upload + `toastError` on rejection |
| **TabFM Benchmark Studio** (`Setup/AdmissionSupport/TabFmStudio.svelte`) | `ProgramGovernanceController` | Publish benchmark revision / set | Silent JSON; notice auto-cleared at page top | Immediate `toastSuccess` toast + styled status banner |
| **TabFM Benchmark Studio** (`Setup/AdmissionSupport/TabFmStudio.svelte`) | `ProgramGovernanceController` | Activate published set | Silent JSON; notice auto-cleared at page top | Immediate `toastSuccess` toast + styled status banner |
| **TabFM Benchmark Studio** (`Setup/AdmissionSupport/TabFmStudio.svelte`) | `ProgramGovernanceController` | Save / recover / rebase draft | Silent JSON; notice auto-cleared at page top | Immediate `toastSuccess` toast + styled status banner |
| **TabFM Benchmark Studio** (`Setup/AdmissionSupport/TabFmStudio.svelte`) | `ProgramGovernanceController` | Publish / retract advising note | Silent JSON; notice auto-cleared at page top | Immediate `toastSuccess` toast + styled status banner |
| **Governance Discussions** (`GovernanceDiscussionPanel.svelte`) | `ProgramGovernanceController` | Open thread / reply / state | Silent JSON response | Immediate `toastSuccess` toast on send/open/state + `toastError` |
| **Program Hub** (`Setup/Programs/Hub.svelte`) | `ProgramQuotaController` | Save program quota | Toasts suppressed on consecutive saves | Consecutive saves trigger `toastSuccess` reliably + green check indicator |
| **Program Hub** (`Setup/Programs/Hub.svelte`) | `RegistrarQuotaGovernanceGrantController` | Grant / revoke Registrar quota access | Missing idempotency key (422) + raw JSON break | Valid key sent; Inertia redirect with `toastSuccess` & status flash |
| **Quotas Overview** (`Setup/Quotas.svelte`) | `ProgramQuotaController` | Refresh facts / change cycle | Silent partial reload | Immediate `toastSuccess('Quota projections refreshed.')` + `toastError` on failure |
| **Program Head Workspace** (`ProgramHead/ProgramShow.svelte`) | `ProgramHeadActionController` | Endorse pre-enrollment list | Relied solely on flash (subject to bridge bugs) | Toast notification + prominent inline status banner |
| **Program Head Workspace** (`ProgramHead/ProgramShow.svelte`) | `ProgramHeadActionController` | Resolve applicant follow-up | Form errors had no toast feedback | Toast notification + prominent inline status banner |
| **Applicant Admission Support** (`Admission/ApplicantAdmissionSupport.svelte`) | `ProgramGovernanceController` | Record advising note used | Silent state change | Immediate `toastSuccess('Advising note recorded as used...')` |
| **Public Policies** (`Communications/Policies/Index.svelte`) | `StaffPublicPoliciesController` | Publish / designate / withdraw | Partial reload masked flash message | Immediate `toastSuccess` on all actions + `toastError` |
| **Test Kits** (`Setup/TestKits/Show.svelte`) | `TestKitController` | Activate / retire / revoke / select | Bare `back()` or non-shared `message` key | Descriptive `->with('status', ...)` on every mutation |
| **Report Templates** (`Setup/ReportTemplates/Surface.svelte`) | `ReportTemplateController` | Activate / deactivate / delete / save | Bare `redirect()` without flash | Descriptive `->with('status', ...)` on every mutation |
| **Global Shell** (`StaffLayout.svelte` / `ToastManager.svelte`) | `HandleInertiaRequests` | Flash message bridge | Trapped in `z-20` header; 90% transparent; stagnant state | Elevated to `z-40`, solid card contrast, new-object tracking |

---

## 4. Verification

1. **Inertia Flash Lifecycle:** Tested multiple back-to-back saves with identical status strings (`Program quota saved.`). Verified that each response triggers the notification without being suppressed by previous state.
2. **Asynchronous / JSON Actions:** Tested TabFM draft saving, benchmark publishing, advising note sharing, and degree profile publishing. Verified that notifications display immediately while keeping forms in place.
3. **Contrast and Legibility:** Verified in both Light and Dark mode that toasts render with high-contrast tinted card backgrounds instead of translucent overlays.
4. **Backward Compatibility:** All existing HTTP and JSON API tests (including `GovernanceHttpIntegrationTest` and `ReportControllerExportTest`) continue to pass without regression.
