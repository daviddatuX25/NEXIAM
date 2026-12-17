# Release of Results & Terminology Restructuring Plan

**Status:** PROPOSED — Implementation Blueprint (Human-Facing UI & Navigation Layer)  
**Scope:** Staff Sidebar Navigation, `/release` (Printing of Results), `/consultation/sessions` (Scheduling), `/consultation` (Day of Release), Applicant Admission Support Workbench, Setup Surfaces, and Conditional Online Release ("Trojan Feature") Seam  
**Constraint:** Underlying URLs, route names, database columns, capability keys, and domain Action/Query contracts remain strictly invariant.

---

## Executive Summary

To align the NEXIAM operational interface with real-world institutional workflows and eliminate clinical/ambiguous **"Consultation"** and **"Counselling / Counseling"** terminology from the post-examination lifecycle:

1. **Assessment → Printing of Results (`/release`):**  
   The `/release` surface (`Release/Index.svelte`, `Release/PrintBatch.svelte`, `Release/ResultSheet.svelte`, `Release/ResultSheetBulk.svelte`) is explicitly shaped and labeled as the **"Printing of Results"** operational stage — where Guidance staff and clerks prepare and batch-print physical Certificate of Rating (result sheet) documents per finalized examination session prior to the applicant encounter.
2. **Release of Results Sidebar Group (`/consultation/*`):**  
   The sidebar section formerly labeled `"Advising & Consultation"` (or `"Counselling"`) is renamed to **`Release of Results`**, grouping the actual result release and academic advising lifecycle into clear operational steps:
   - *(Conditional / Policy-Gated Trojan Slot on Top)* **`Online Release`** — hidden by default during evaluated face-to-face (`f2f`) operations; conditionally surfaced at the top of the `Release of Results` navigation group (or as a top banner/card on `Scheduling`) when online release policy is enabled.
   - **`Scheduling`** (`/consultation/sessions`) — scheduling applicant release-of-results & academic advising batches/slots and auto-distributing result-ready examinees into rooms.
   - **`Day of Release`** (`/consultation`) — the live face-to-face release of results and embedded academic advising workbench (replacing `"Consultation"` / `"Consultation & Counselling"`).
3. **Bulk Terminology Replacement:**  
   All user-facing occurrences of `"Counselling"`, `"Counseling"`, and `"Consultation"` across pages, breadcrumbs, headers, buttons, dialogs, and empty states are systematically replaced with **`"Release of Results"`**, **`"Day of Release"`**, **`"Printing of Results"`**, or **`"Academic Advising"`** according to operational context, while preserving role titles (`Guidance Counselor`) where they refer to official personnel designations.

---

## Section 1: Operational Stage Architecture & Navigation Hierarchy

### 1.1 Two-Phase Operational Mental Model

```text
┌──────────────────────────────────────────────────────────────────────────────┐
│ SECTION: ASSESSMENT                                                          │
│  ├─ Exam Monitoring     (/exams/monitoring)                                  │
│  ├─ Scoring             (/grading)                                           │
│  └─ Printing of Results (/release)                                           │
│       └── Prepare & batch-print physical Certificate of Rating sheets        │
│           by finalized examination session before the release encounter.     │
├──────────────────────────────────────────────────────────────────────────────┤
│ SECTION: RELEASE OF RESULTS                                                  │
│  ├─ [Online Release]    (Conditional Trojan Slot — hidden in F2F default)    │
│  ├─ Scheduling          (/consultation/sessions)                             │
│  │    └── Create release/advising sessions, auto-distribute examinees,       │
│  │        and publish room rosters.                                          │
│  └─ Day of Release      (/consultation)                                      │
│       └── Hourly batch roster, walk-in QR/name lookup, face-to-face          │
│           result claim, and embedded Academic Advising decision workbench    │
│           (/consultation/applicants/{attempt}).                              │
└──────────────────────────────────────────────────────────────────────────────┘
```

### 1.2 How `/release` Is Shaped as "Printing of Results"

- **Operational Purpose:** Once an examination session's grading is finalized in **Scoring** (`/grading`), Guidance staff or clerks open **Printing of Results** (`/release`) to verify the active print template, open a session's batch printing workspace (`/release/print/batches/{gradingSession}`), generate PDF stacks (`/release/print/batches/{gradingSession}/preview`), and record append-only physical print confirmations (`MarkResultSheetsPrinted`).
- **UI & Label Alignment:**
  - **Sidebar Item (`StaffNavigationBuilder.php`):** `"Printing of Results"` (under `Assessment`), authorized for `guidance.results.release` OR `guidance.results.prepare` so `guidance_clerk` and `guidance_support_staff` can execute physical batch printing alongside `guidance_counselor`.
  - **Hub Header & Title (`Release/Index.svelte`):** `"Printing of Results"` (replacing `"Result Documents & Printing"`), with primary header action button linking to `/consultation` labeled **`"Day of Release queue"`** (replacing `"Consultation queue"`).
  - **Batch & Preview Breadcrumbs (`PrintBatch.svelte`, `ResultSheet.svelte`, `ResultSheetBulk.svelte`):** Root breadcrumb `"Printing of Results"` (linking to `/release`, replacing `"Release"`), back button `"Back to Printing of Results"` (replacing `"Back to release"`).

### 1.3 How the `Release of Results` Sidebar Section Groups the Post-Print Workflow

In `system/app/Support/Navigation/StaffNavigationBuilder.php` (handled in Track 1):
- **Section Header:** `'Release of Results'` (replacing `'Advising & Consultation'`).
- **Item 0 (Optional / Policy-Gated Trojan Slot):** `'Online Release'` — omitted by default in face-to-face evaluation mode; see **Section 3** for the exact policy-gated seam.
- **Item 1:** `'Scheduling'` (`/consultation/sessions`, icon `Calendar`, gated by `CapabilityCatalog::GUIDANCE_CONSULTATION_PLAN`).
- **Item 2:** `'Day of Release'` (`/consultation`, icon `MessagesSquare`, gated by `CapabilityCatalog::GUIDANCE_CONSULTATION_DECIDE`).

---

## Section 2: File-by-File Inventory of User-Facing Labels to Rename

### 2.1 Staff Navigation (`system/app/Support/Navigation/`)

> **Note:** `StaffNavigationBuilder.php` is being updated in Track 1; included here for completeness of the architectural record.

| File | Line(s) | Surface / Element | Current Text | Target Replacement Text |
| :--- | :--- | :--- | :--- | :--- |
| `system/app/Support/Navigation/StaffNavigationBuilder.php` | `55` | Admissions nav item | `'Admissions'` | `'Applications'` |
| `system/app/Support/Navigation/StaffNavigationBuilder.php` | `86` | Assessment nav item (`/release`) | `'Release of Results'` | `'Printing of Results'` |
| `system/app/Support/Navigation/StaffNavigationBuilder.php` | `102` | Release of Results nav item (`/consultation/sessions`) | `'Scheduling'` | `'Scheduling'` *(unchanged)* |
| `system/app/Support/Navigation/StaffNavigationBuilder.php` | `108` | Release of Results nav item (`/consultation`) | `'Consultation'` | `'Day of Release'` |
| `system/app/Support/Navigation/StaffNavigationBuilder.php` | `117` | Sidebar section label | `'Advising & Consultation'` | `'Release of Results'` |

---

### 2.2 Printing of Results Pages (`system/resources/js/Pages/Release/`)

| File | Line(s) | Surface / Element | Current Text | Target Replacement Text |
| :--- | :--- | :--- | :--- | :--- |
| `system/resources/js/Pages/Release/Index.svelte` | `49` | `breadcrumbs[0].label` | `'Result Documents & Printing'` | `'Printing of Results'` |
| `system/resources/js/Pages/Release/Index.svelte` | `52` | `<svelte:head><title>` | `'Result Documents &amp; Printing · NEXIAM'` | `'Printing of Results · NEXIAM'` |
| `system/resources/js/Pages/Release/Index.svelte` | `57` | `PageHeaderBar` `title` | `'Result Documents &amp; Printing'` | `'Printing of Results'` |
| `system/resources/js/Pages/Release/Index.svelte` | `58` | `PageHeaderBar` `description` | `'Prepare, print and track result document delivery by examination session.'` | `'Prepare and batch-print physical Certificate of Rating sheets by finalized examination session.'` |
| `system/resources/js/Pages/Release/Index.svelte` | `70` | Primary action button (`can_manage_templates` branch) | `'Consultation queue'` | `'Day of Release queue'` |
| `system/resources/js/Pages/Release/Index.svelte` | `89` | Primary action button (`{:else}` branch) | `'Consultation queue'` | `'Day of Release queue'` |
| `system/resources/js/Pages/Release/PrintBatch.svelte` | `48` | `breadcrumbs[0].label` | `'Release'` | `'Printing of Results'` |
| `system/resources/js/Pages/Release/PrintBatch.svelte` | `165` | `<svelte:head><title>` | `'Print result sheets · Release'` | `'Print result sheets · Printing of Results'` |
| `system/resources/js/Pages/Release/PrintBatch.svelte` | `176` | Header back button | `'Back to release'` | `'Back to Printing of Results'` |
| `system/resources/js/Pages/Release/ResultSheet.svelte` | `26` | `breadcrumbs[0].label` | `'Release'` | `'Printing of Results'` |
| `system/resources/js/Pages/Release/ResultSheet.svelte` | `67` | `<svelte:head><title>` fallback | `'Result sheet · {applicant.name ?? \'Release\'}'` | `'Result sheet · {applicant.name ?? \'Printing of Results\'}'` |
| `system/resources/js/Pages/Release/ResultSheetBulk.svelte` | `25` | `breadcrumbs[0].label` | `'Release'` | `'Printing of Results'` |
| `system/resources/js/Pages/Release/ResultSheetBulk.svelte` | `76` | `<svelte:head><title>` | `'Result sheet stack · Release'` | `'Result sheet stack · Printing of Results'` |

---

### 2.3 Release of Results: Scheduling & Day of Release Pages (`system/resources/js/Pages/Consultation/`)

| File | Line(s) | Surface / Element | Current Text | Target Replacement Text |
| :--- | :--- | :--- | :--- | :--- |
| `system/resources/js/Pages/Consultation/ConsultationSessions.svelte` | `242–243` | `breadcrumbs` | `[{ label: 'Counselling', href: '/consultation/sessions' }, { label: 'Consultation Scheduling' }]` | `[{ label: 'Release of Results', href: '/consultation/sessions' }, { label: 'Scheduling' }]` |
| `system/resources/js/Pages/Consultation/ConsultationSessions.svelte` | `258` | `<svelte:head><title>` | `'Consultation Scheduling · NEXIAM'` | `'Release of Results Scheduling · NEXIAM'` |
| `system/resources/js/Pages/Consultation/ConsultationSessions.svelte` | `263` | `PageHeaderBar` `title` | `'Consultation Scheduling'` | `'Release of Results Scheduling'` |
| `system/resources/js/Pages/Consultation/ConsultationSessions.svelte` | `264` | `PageHeaderBar` `description` | `'Schedule post-exam guidance sessions, assign eligible candidates to consultation rooms, and publish session schedules.'` | `'Schedule release of results and academic advising sessions, assign result-ready examinees to rooms, and publish session rosters.'` |
| `system/resources/js/Pages/Consultation/ConsultationSessions.svelte` | `299` | Denied state message | `'You do not have permission to manage consultation sessions.'` | `'You do not have permission to manage release of results sessions.'` |
| `system/resources/js/Pages/Consultation/ConsultationSessions.svelte` | `536–537` | Table empty state | `'No consultation sessions yet. Create one to get started.'` | `'No release of results sessions yet. Create one to get started.'` |
| `system/resources/js/Pages/Consultation/ConsultationSessions.svelte` | `671–672` | Cards empty state | `'No consultation sessions yet. Create one to get started.'` | `'No release of results sessions yet. Create one to get started.'` |
| `system/resources/js/Pages/Consultation/ConsultationSessions.svelte` | `730` | Cancel dialog title | `'Cancel consultation session'` | `'Cancel release session'` |
| `system/resources/js/Pages/Consultation/ConsultationSessions.svelte` | `761` | Bulk cancel dialog title | `'Cancel selected consultation sessions'` | `'Cancel selected release sessions'` |
| `system/resources/js/Pages/Consultation/ConsultationSessionCreate.svelte` | `47–49` | `breadcrumbs` | `[{ label: 'Consultation', href: '/consultation' }, { label: 'Session Scheduling', href: '/consultation/sessions' }, { label: 'Create' }]` | `[{ label: 'Release of Results', href: '/consultation' }, { label: 'Scheduling', href: '/consultation/sessions' }, { label: 'Create' }]` |
| `system/resources/js/Pages/Consultation/ConsultationSessionCreate.svelte` | `59` | `<svelte:head><title>` | `'Create Consultation Session · NEXIAM'` | `'Create Release Session · NEXIAM'` |
| `system/resources/js/Pages/Consultation/ConsultationSessionCreate.svelte` | `65` | `PageHeaderBar` `title` | `'Create Consultation Session'` | `'Create Release Session'` |
| `system/resources/js/Pages/Consultation/ConsultationSessionCreate.svelte` | `66` | `PageHeaderBar` `description` | `'Set the schedule date, time, and venue for a post-examination advising session.'` | `'Set the schedule date, time, and venue for a release of results and academic advising session.'` |
| `system/resources/js/Pages/Consultation/ConsultationSessionCreate.svelte` | `243` | Helper callout text | `'Consultation sessions enable counselors to review applicant exam results, discuss program suitability, and record official program endorsements.'` | `'Release sessions enable guidance staff to release applicant exam results, review program suitability, and record official academic advising endorsements.'` |
| `system/resources/js/Pages/Consultation/ConsultationSessionEdit.svelte` | `61–67` | `breadcrumbs` | `[{ label: 'Consultation', href: '/consultation' }, { label: 'Session Scheduling', href: '/consultation/sessions' }, { label: session.code ?? 'Session', ... }, { label: 'Edit' }]` | `[{ label: 'Release of Results', href: '/consultation' }, { label: 'Scheduling', href: '/consultation/sessions' }, { label: session.code ?? 'Session', ... }, { label: 'Edit' }]` |
| `system/resources/js/Pages/Consultation/ConsultationSessionEdit.svelte` | `77` | `<svelte:head><title>` | `'Edit Consultation Session · NEXIAM'` | `'Edit Release Session · NEXIAM'` |
| `system/resources/js/Pages/Consultation/ConsultationSessionEdit.svelte` | `83` | `PageHeaderBar` `title` | `'Edit Consultation Session'` | `'Edit Release Session'` |
| `system/resources/js/Pages/Consultation/ConsultationSessionEdit.svelte` | `84` | `PageHeaderBar` `description` | `'Update schedule details, venue assignments, and capacity for draft consultation sessions.'` | `'Update schedule details, venue assignments, and capacity for draft release of results sessions.'` |
| `system/resources/js/Pages/Consultation/ConsultationSessionEdit.svelte` | `261` | Helper callout text | `'Consultation sessions enable counselors to review applicant exam results, discuss program suitability, and record official program endorsements.'` | `'Release sessions enable guidance staff to release applicant exam results, review program suitability, and record official academic advising endorsements.'` |
| `system/resources/js/Pages/Consultation/ConsultationSessionShow.svelte` | `344–346` | `breadcrumbs` | `[{ label: 'Consultation & Counselling', href: '/consultation' }, { label: 'Session Scheduling', href: '/consultation/sessions' }, { label: session?.code ?? 'Session' }]` | `[{ label: 'Release of Results', href: '/consultation' }, { label: 'Scheduling', href: '/consultation/sessions' }, { label: session?.code ?? 'Session' }]` |
| `system/resources/js/Pages/Consultation/ConsultationSessionShow.svelte` | `351` | `<svelte:head><title>` fallback | `{session?.code ?? 'Consultation session'}` | `{session?.code ?? 'Release session'}` |
| `system/resources/js/Pages/Consultation/ConsultationSessionShow.svelte` | `367` | Header action button | `'Consultation decisions'` | `'Day of Release queue'` |
| `system/resources/js/Pages/Consultation/ConsultationSessionShow.svelte` | `710–712` | Ready pool description | `'Accepted applicants with finalized results and prepared documents, without an active consultation assignment.'` | `'Accepted applicants with finalized results and prepared documents, without an active release session assignment.'` |
| `system/resources/js/Pages/Consultation/ConsultationSessionShow.svelte` | `830–832` | Unpublish/Cancel dialog title | `'Unpublish consultation session'` / `'Cancel consultation session'` | `'Unpublish release session'` / `'Cancel release session'` |
| `system/resources/js/Pages/Consultation/ConsultationSessionShow.svelte` | `870–873` | Reassign dialog description | `'Move {n} seat(s) to another consultation session in this academic year.'` | `'Move {n} seat(s) to another release session in this academic year.'` |
| `system/resources/js/Pages/Consultation/Dashboard.svelte` | `253` | All-day schedule subtitle | `` `${dashboard?.today_schedule?.length ?? 0} sessions across ${rooms || 'all counseling rooms'}` `` | `` `${dashboard?.today_schedule?.length ?? 0} sessions across ${rooms || 'all assigned rooms'}` `` |
| `system/resources/js/Pages/Consultation/Dashboard.svelte` | `269` | Hourly batch card title | `` `${bucket.hourKey} Batch Consultation` `` | `` `${bucket.hourKey} Release Batch` `` |
| `system/resources/js/Pages/Consultation/Dashboard.svelte` | `357` | Lookup error throw | `'Consultation lookup failed.'` | `'Examinee lookup failed.'` |
| `system/resources/js/Pages/Consultation/Dashboard.svelte` | `402` | `<svelte:head><title>` | `'Consultation &amp; Counselling · NEXIAM'` | `'Day of Release · NEXIAM'` |
| `system/resources/js/Pages/Consultation/Dashboard.svelte` | `404` | `StaffLayout` `breadcrumbs` | `[{ label: 'Counselling', href: '/consultation/sessions' }, { label: 'Consultation' }]` | `[{ label: 'Release of Results', href: '/consultation/sessions' }, { label: 'Day of Release' }]` |
| `system/resources/js/Pages/Consultation/Dashboard.svelte` | `407` | `PageHeaderBar` `title` | `'Consultation &amp; Counselling'` | `'Day of Release'` |
| `system/resources/js/Pages/Consultation/Dashboard.svelte` | `408` | `PageHeaderBar` `description` | `'Monitor daily consultation queues, review candidate score percentiles, and confirm degree program recommendations.'` | `'Manage day-of-release queues, release examinee score sheets, and confirm academic advising program recommendations.'` |
| `system/resources/js/Pages/Consultation/Dashboard.svelte` | `435, 438, 439` | Settings popover button & heading | `'Consultation settings'` / `'Consultation settings destinations'` | `'Release & advising settings'` / `'Release & advising settings destinations'` |
| `system/resources/js/Pages/Consultation/Dashboard.svelte` | `540` | Tile 5 subtitle (`Rooms Active`) | `'Counselling suites'` | `'Advising rooms'` |
| `system/resources/js/Pages/Consultation/Dashboard.svelte` | `581` | Schedule card title | `"Today's Consultation Schedule &amp; Hourly Breakdown"` | `"Today's Release Schedule &amp; Hourly Breakdown"` |
| `system/resources/js/Pages/Consultation/Dashboard.svelte` | `816` | Empty schedule heading | `'No consultation sessions scheduled for today.'` | `'No release sessions scheduled for today.'` |
| `system/resources/js/Pages/Consultation/Dashboard.svelte` | `821` | Empty schedule CTA button | `'Create Consultation Session'` | `'Create Release Session'` |
| `system/resources/js/Pages/Consultation/OnlineEncounter.svelte` | `124` | Call error fallback | `'Unable to join the consultation call.'` | `'Unable to join the online advising call.'` |
| `system/resources/js/Pages/Consultation/OnlineEncounter.svelte` | `169` | `<svelte:head><title>` | `'Online consultation · NEXIAM'` | `'Online Release & Advising · NEXIAM'` |
| `system/resources/js/Pages/Consultation/OnlineEncounter.svelte` | `176` | Back link `aria-label` | `'Back to consultations'` | `'Back to Day of Release'` |
| `system/resources/js/Pages/Consultation/OnlineEncounter.svelte` | `180, 185` | Page `<h1>` and Badge | `'Online consultation'` | `'Online release & advising'` |
| `system/resources/js/Pages/Consultation/OnlineEncounter.svelte` | `196, 200` | Video call `aria-label` and loading text | `'Consultation video call'` / `'Connecting to the secure consultation room…'` | `'Online advising video call'` / `'Connecting to the secure advising room…'` |
| `system/resources/js/Pages/Consultation/OnlineEncounter.svelte` | `255` | Decision tab CTA button | `'Open consultation decision in new tab'` | `'Open advising decision in new tab'` |

---

### 2.4 Applicant Admission Support Workbench & Shared Components (`system/resources/js/Pages/Admission/` & `system/resources/js/Components/`)

| File | Line(s) | Surface / Element | Current Text | Target Replacement Text |
| :--- | :--- | :--- | :--- | :--- |
| `system/resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte` | `60–61` | `sessionRosterBreadcrumbs` | `[{ label: 'Consultation', href: '/consultation' }, { label: 'Session Roster', href: ... }]` | `[{ label: 'Day of Release', href: '/consultation' }, { label: 'Session Roster', href: ... }]` |
| `system/resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte` | `409` | `readinessLabels.advised` | `'Consultation advised'` | `'Academic advising completed'` |
| `system/resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte` | `700` | Evidence card title | `'Structured Consultation Evidence'` | `'Structured Advising Evidence'` |
| `system/resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte` | `858` | Logs section heading | `'Chronological Consultation History &amp; Activity Logs'` | `'Chronological Advising History &amp; Activity Logs'` |
| `system/resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte` | `870` | Log entry fallback badge | `'Consultation activity'` | `'Advising activity'` |
| `system/resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte` | `891` | Logs empty state | `'No consultation decisions or activity logs have been recorded.'` | `'No advising decisions or activity logs have been recorded.'` |
| `system/resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte` | `1204` | `StaffLayout` `breadcrumbs` (Guidance branch) | `[{ label: 'Counselling', href: '/consultation/sessions' }, { label: 'Consultation', href: '/consultation' }, ...]` | `[{ label: 'Release of Results', href: '/consultation/sessions' }, { label: 'Day of Release', href: '/consultation' }, ...]` |
| `system/resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte` | `1229` | Primary desktop CTA button | `'Record Consultation'` | `'Record Advising Decision'` |
| `system/resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte` | `1234, 1238, 1242` | Online encounter links/status | `'Open online consultation'` / `'Online consultation is temporarily unavailable'` / `'Start online consultation'` | `'Open online session'` / `'Online session is temporarily unavailable'` / `'Start online session'` |
| `system/resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte` | `1255–1256` | Readiness warning callout | `'Consultation is not ready'` / `'Grading must be finalized before this examinee can begin consultation. You can review the applicant record, but consultation decisions may be unavailable until results are ready.'` | `'Release & advising not ready'` / `'Grading must be finalized before this examinee can begin result release and advising. You can review the applicant record, but advising decisions may be unavailable until results are ready.'` |
| `system/resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte` | `1351` | Decision modal `DialogTitle` | `'Record Consultation Decision'` | `'Record Advising Decision'` |
| `system/resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte` | `1435` | Modify notes label | `'Consultation Notes &amp; Findings'` | `'Advising Notes &amp; Findings'` |
| `system/resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte` | `1495` | Deferral helper text | `'The student stays in the Guidance queue and is not cleared for enrollment until consultation is completed.'` | `'The student stays in the Guidance queue and is not cleared for enrollment until academic advising is completed.'` |
| `system/resources/js/Components/consultation/ConsultationMobileDock.svelte` | `60–61` | Mobile dock right action `aria-label` & `title` | `'Record consultation'` / `'Finalize the result before recording consultation'` | `'Record advising decision'` / `'Finalize the result before recording advising decision'` |
| `system/resources/js/Components/scheduling/CohortAutoDistributeModal.svelte` | `262` | Modal subtitle (`domain !== 'exam'`) | `'Interview & Consultation'` | `'Release of Results & Advising'` |
| `system/resources/js/Components/admission-support/SupplementalEvidenceModal.svelte` | `265` | Modal description | `'Record reviewed source-bound subject grades and vocational activities in this consultation.'` | `'Record reviewed source-bound subject grades and vocational activities during academic advising.'` |
| `system/resources/js/Components/admission-support/SupplementalEvidenceModal.svelte` | `387` | Textarea placeholder | `'Record relevant context from the consultation.'` | `'Record relevant context from the advising session.'` |
| `system/resources/js/Components/admission-support/TabFmResultView.svelte` | `132` | Card description | `'Multi-dimensional applicant evaluation for post-examination counseling.'` | `'Multi-dimensional applicant evaluation for post-examination academic advising.'` |
| `system/resources/js/Components/admission-support/TabFmResultView.svelte` | `395, 471` | Button `aria-label` | `` `Add ${selectedProgram.program_code} to the advised pool through the consultation decision` `` | `` `Add ${selectedProgram.program_code} to the advised pool through the advising decision` `` |
| `system/resources/js/Components/blocks/ProcessFlow.svelte` | `47` | Public process step 5 title | `'Results & Consultation'` | `'Release of Results & Advising'` |

---

### 2.5 Setup, Applicant Portal & Controller User-Facing Messages

| File | Line(s) | Surface / Element | Current Text | Target Replacement Text |
| :--- | :--- | :--- | :--- | :--- |
| `system/resources/js/Pages/Setup/ConsultationPolicy.svelte` | `27, 130, 135` | Breadcrumb, `<title>`, `PageHeaderBar` `title` | `'Consultation Policy'` | `'Release & Advising Policy'` |
| `system/resources/js/Pages/Setup/ConsultationPolicy.svelte` | `136` | `PageHeaderBar` `description` | `'Choose the normal consultation method for this academic cycle.'` | `'Choose the normal result release and advising method for this academic cycle.'` |
| `system/resources/js/Pages/Setup/ConsultationPolicy.svelte` | `142` | Return button label | `'Return to Consultation'` | `'Return to Day of Release'` |
| `system/resources/js/Pages/Setup/ConsultationPolicy.svelte` | `173` | Section heading | `'Consultation method'` | `'Release & advising method'` |
| `system/resources/js/Pages/Setup/AdmissionSupport/TabFmStudio.svelte` | `920` | Return button label | `'Return to Consultation'` | `'Return to Day of Release'` |
| `system/resources/js/Pages/Setup/Notifications.svelte` | `110` | Results notification desk card title | `'Results & Counseling Desk'` | `'Release of Results Desk'` |
| `system/resources/js/Pages/Setup/Notifications/Results.svelte` | `9, 12` | `<title>` and `PageHeaderBar` `title` | `'Results & Consultation Communications'` | `'Release of Results Communications'` |
| `system/resources/js/Pages/Applicant/Consultation.svelte` | `36–43` | Applicant headline map (`denied`, `no_open_sessions`, `booking_open`, `assigned_or_reserved`, `advised_completed`, fallback) | `'Consultation unavailable'` / `'Consultation booking closed'` / `'Choose your consultation slot'` / `'Your consultation appointment'` / `'Consultation completed'` / `'Consultation schedule'` | `'Release schedule unavailable'` / `'Release booking closed'` / `'Choose your release & advising slot'` / `'Your release & advising appointment'` / `'Release & advising completed'` / `'Release of Results schedule'` |
| `system/resources/js/Pages/Applicant/Consultation.svelte` | `158, 160` | `<svelte:head><title>` and `<ApplicantLayout title>` | `'Consultation schedule'` / `'Consultation'` | `'Release of Results schedule'` / `'Release of Results'` |
| `system/app/Http/Controllers/Consultation/ConsultationDashboardController.php` | `300` | Lookup `status_label` when ready | `'Ready for Consultation'` | `'Ready for Release & Advising'` |
| `system/app/Http/Controllers/Consultation/ConsultationDecisionController.php` | `56` | Flash status message | `'Consultation decision recorded.'` | `'Advising decision recorded.'` *(Note: verify if any Pest test asserts exact flash text before changing; see Section 4)* |
| `system/app/Http/Controllers/Consultation/ConsultationSessionController.php` | `134, 214` | Flash status messages | `'Consultation session created.'` / `'Consultation session updated.'` | `'Release session created.'` / `'Release session updated.'` *(Verify against Pest tests; see Section 4)* |

---

## Section 3: Conditional Online Release ("Trojan Feature") Integration Seam

### 3.1 Context & Design Philosophy

The current institutional evaluation and primary operational workflow is **Face-to-Face (`f2f`)**:
1. Guidance prepares and prints physical result sheets in **Assessment → Printing of Results** (`/release`).
2. Guidance schedules examinees into rooms in **Release of Results → Scheduling** (`/consultation/sessions`).
3. Examinees arrive on the **Day of Release** (`/consultation`) to claim their printed Certificate of Rating and undergo face-to-face academic advising.

However, NEXIAM already contains backend primitives for **Online Release & Online Encounters**:
- `ConsultationPolicy` (`normal_method`: `'f2f'` vs `'online'`, plus `allow_online_exceptions` boolean) managed at `/setup/consultation-policy`.
- `ReleaseResult::MODE_ONLINE` (`'online'`) on `POST /release/{attempt}` (`ReleaseController::release`) and `candidate_portal_release_enabled` on the Results Notification Desk.

To ensure **Online Release** acts as a clean **"Trojan Feature"** (ready for future activation or demonstration without cluttering or confusing the evaluated face-to-face workflow), we define a dual-layer conditional integration seam.

### 3.2 Seam A: Top of `Release of Results` Sidebar Group (`StaffNavigationBuilder.php`)

When the active academic cycle's `ConsultationPolicy` is configured with `normal_method === ConsultationPolicy::METHOD_ONLINE` (or when an explicit cycle-level online release flag is active), `StaffNavigationBuilder` can conditionally prepend an **`Online Release`** item at the **very top** of the `Release of Results` sidebar section:

```php
// Inside StaffNavigationBuilder::for(?User $user):
$onlineReleaseEnabled = $this->isOnlineReleaseModeActive($user);

$releaseOfResults = array_merge(
    $this->when($onlineReleaseEnabled && $this->allows($user, CapabilityCatalog::GUIDANCE_RESULTS_RELEASE), [
        'href' => '/consultation/sessions?mode=online-release', // or dedicated online release view
        'label' => 'Online Release',
        'icon' => 'Send',
        'match' => 'exact',
    ]),
    [
        [
            'href' => '/consultation/sessions',
            'label' => 'Scheduling',
            'icon' => 'Calendar',
            'match' => 'prefix',
        ],
        [
            'href' => '/consultation',
            'label' => 'Day of Release',
            'icon' => 'MessagesSquare',
            'match' => 'prefix',
        ],
    ],
);
```

- **Default Evaluated State (`normal_method === 'f2f'`):** `Online Release` is **completely hidden** from the sidebar. The `Release of Results` group shows only:
  1. `Scheduling`
  2. `Day of Release`

### 3.3 Seam B: Conditional Banner / Card at the Top of `Scheduling` (`ConsultationSessions.svelte`)

As requested by the founder (*"if its online (though its trojan feature and something we'd do on future) we can just insert if its online on top of scheduling page.. on that release of results group"*), `ConsultationSessionController::index` passes a lightweight policy prop to `Consultation/ConsultationSessions.svelte`:

```php
// In ConsultationSessionController::index():
$policy = $activeCycleId
    ? ConsultationPolicy::query()
        ->where('institution_id', $institutionId)
        ->where('academic_cycle_id', (int) $activeCycleId)
        ->first()
    : null;

'release_policy' => [
    'normal_method' => $policy?->normal_method ?? ConsultationPolicy::METHOD_F2F,
    'online_release_enabled' => $policy?->normal_method === ConsultationPolicy::METHOD_ONLINE,
    'policy_url' => route('setup.consultation-policy.index', array_filter(['cycle_id' => $activeCycleId])),
],
```

And at the top of `system/resources/js/Pages/Consultation/ConsultationSessions.svelte` (immediately below `<PageHeaderBar>` and above the session filters/table):

```svelte
{#if release_policy?.online_release_enabled}
    <Card.Root class="border-sky-500/30 bg-sky-500/5 shadow-xs" data-tour="online-release-trojan-banner">
        <Card.Content class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-start gap-3">
                <div class="rounded-lg bg-sky-500/10 p-2.5 text-sky-600 dark:text-sky-400">
                    <Send class="size-5" />
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-sm font-semibold text-foreground">Online Result Release Active</h2>
                        <Badge variant="outline" class="border-sky-500/30 text-sky-700 dark:text-sky-300 text-[11px]">
                            Online Mode
                        </Badge>
                    </div>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        Active cycle policy is set to Online Release. Finalized score profiles can be published directly to the Applicant Portal prior to online advising sessions.
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                {#if release_policy?.policy_url}
                    <Link href={release_policy.policy_url}>
                        <Button variant="outline" size="sm" class="h-9 text-xs">
                            Release Policy
                        </Button>
                    </Link>
                {/if}
            </div>
        </Card.Content>
    </Card.Root>
{/if}
```

**Why this seam is safe and zero-clutter:**
1. When the cycle is in **Face-to-Face (`f2f`)** mode (the institutional default for physical Certificate of Rating distribution), `release_policy.online_release_enabled` is `false` and **zero pixels** of online release UI are rendered on `/consultation/sessions`.
2. Note on `ConsultationPolicy` default: Currently `ConsultationPolicy::$attributes['normal_method']` defaults to `METHOD_ONLINE` when no row exists (for legacy online encounter tests in `ConsultationOnlinePolicyToggleTest.php`). Therefore, the UI banner on `Scheduling` should check an explicit persisted `ConsultationPolicy` row with `normal_method === 'online'` AND a feature/query gate (or only show when explicitly toggled in Setup) so default unconfigured F2F demo environments remain 100% focused on Face-to-Face scheduling and Day of Release.

---

## Section 4: Test & Route Stability Contract

### 4.1 Invariant Technical Boundaries (MUST NOT CHANGE)

To guarantee zero regressions across the 90+ feature test files, Xiam AI tool gateway definitions, and database migrations, the following technical identifiers **must remain untouched**:

1. **HTTP Routes & URI Paths (`system/routes/web.php`):**
   - `/release`, `/release/{attempt}/prepare`, `/release/{attempt}`, `/release/records/{release}/unrelease`
   - `/release/print/batches/{gradingSession}`, `/release/print/batches/{gradingSession}/preview`, `/release/print/batches/{gradingSession}/applicants/{attempt}`, `/release/print`, `/release/print/mark-printed`
   - `/consultation`, `/consultation/lookup`, `/consultation/{attempt}/decision`, `/consultation/{attempt}/evidence`, `/consultation/applicants/{attempt}`, `/consultation/applicants/{attempt}/support`
   - `/consultation/sessions`, `/consultation/sessions/create`, `/consultation/sessions/{session}`, `/consultation/sessions/{session}/edit`, and all `/consultation/sessions/*` action endpoints
   - `/setup/consultation-policy` and `/applicant/consultation`
2. **Named Routes:**
   - `release.index`, `release.prepare`, `release.store`, `release.unrelease`, `release.print.*`
   - `consultation.index`, `consultation.lookup`, `consultation.decision`, `consultation.evidence.store`, `consultation.sessions.*`, `admission-support.show`
   - `setup.consultation-policy.index`, `setup.consultation-policy.update`, `applicant.consultation`, `applicant.consultation.reserve`
3. **Inertia Page Component Paths:**
   - `Release/Index`, `Release/PrintBatch`, `Release/ResultSheet`, `Release/ResultSheetBulk`
   - `Consultation/Dashboard`, `Consultation/ConsultationSessions`, `Consultation/ConsultationSessionShow`, `Consultation/ConsultationSessionCreate`, `Consultation/ConsultationSessionEdit`, `Consultation/OnlineEncounter`
   - `Admission/ApplicantAdmissionSupport`, `Setup/ConsultationPolicy`, `Applicant/Consultation`
4. **GF-21 Capability Keys (`CapabilityCatalog.php`):**
   - `guidance.results.prepare`, `guidance.results.release`
   - `guidance.consultation.plan`, `guidance.consultation.decide`
5. **Database Tables, Columns & Eloquent Models:**
   - `consultation_sessions`, `consultation_assignments`, `consultation_decisions`, `consultation_encounters`, `consultation_policies`, `result_documents`, `result_releases`, `result_document_print_receipts`
6. **Xiam AI Tool & Skill Identifiers & Tour Keys:**
   - `consultation.sessions.list@1`, `consultation.session.show@1`, `consultation-scheduling` skill
   - `tourKey` props: `"release-batch-releasing"`, `"consultation-scheduling"`, `"consultation-hub"`, `"applicant-consultation"`
   - `entityKey` props in Svelte context objects: `'release-hub'`, `'consultation-scheduling-hub'`, `'consultation-hub'`

### 4.2 Test Files Requiring Synchronized Assertion Updates

When executing the UI terminology changes, the following test files should be inspected and updated where they assert against human-facing labels:

1. **`system/tests/Feature/Staffing/StaffNavigationTest.php` (Lines 141–157):**
   - Currently asserts:
     - `$guidanceItemLabels` contains `'Release of Results'`
     - `$guidanceSectionLabels` contains `'Advising & Consultation'`
   - Target updated assertions (handled in Track 1 alongside `StaffNavigationBuilder.php`):
     - `$guidanceItemLabels` contains `'Printing of Results'`, `'Scheduling'`, and `'Day of Release'`
     - `$guidanceSectionLabels` contains `'Release of Results'`
     - `$registrarItemLabels` contains `'Applications'` and `'Admission Clearance'`
2. **`system/tests/Feature/Consultation/ConsultationOnlinePolicyToggleTest.php` & `DirectConsultationTest.php`:**
   - Check if any assertion matches the exact string `'Ready for Consultation'` from `ConsultationDashboardController::lookup` (Line 300). If asserted in backend JSON tests, either update the test assertion to `'Ready for Release & Advising'` or keep the JSON `status_label` synchronized with the test.
3. **Playwright / Vitest Frontend Specs (if applicable):**
   - Any browser/component test querying by heading text (`getByRole('heading', { name: /Consultation & Counselling/i })` or `getByText('Consultation Scheduling')`) must be updated to match `'Day of Release'`, `'Release of Results Scheduling'`, and `'Printing of Results'`.

---

## Section 5: Phased Execution Checklist

- [x] **Step 1 (Track 1 — Active):** Update `StaffNavigationBuilder.php` sidebar labels (`Applications`, `Printing of Results`, `Release of Results` -> `Scheduling` & `Day of Release`) and authorize `guidance.results.prepare` on `/release/print/*` controller gates.
- [ ] **Step 2:** Update `system/resources/js/Pages/Release/*.svelte` (`Index.svelte`, `PrintBatch.svelte`, `ResultSheet.svelte`, `ResultSheetBulk.svelte`) titles, breadcrumbs, descriptions, and `"Day of Release queue"` button labels per Section 2.2.
- [ ] **Step 3:** Update `system/resources/js/Pages/Consultation/*.svelte` (`ConsultationSessions.svelte`, `ConsultationSessionCreate.svelte`, `ConsultationSessionEdit.svelte`, `ConsultationSessionShow.svelte`, `Dashboard.svelte`, `OnlineEncounter.svelte`) per Section 2.3.
- [ ] **Step 4:** Update `system/resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte` and shared consultation/admission-support components (`ConsultationMobileDock.svelte`, `CohortAutoDistributeModal.svelte`, `SupplementalEvidenceModal.svelte`, `TabFmResultView.svelte`, `ProcessFlow.svelte`) per Section 2.4.
- [ ] **Step 5:** Update Setup & Applicant Portal labels (`Setup/ConsultationPolicy.svelte`, `Setup/Notifications.svelte`, `Setup/Notifications/Results.svelte`, `Applicant/Consultation.svelte`) per Section 2.5.
- [ ] **Step 6 (Optional / Future Trojan Activation):** Wire `release_policy` prop in `ConsultationSessionController::index` and conditional `Online Release` card in `ConsultationSessions.svelte` per Section 3.
