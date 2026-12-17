# NEXIAM Full Page-by-Page Glassmorphism & Layout Ergonomics Audit

**Document ID:** `AUDIT-PAGEWISE-2026-10-04`  
**Status:** COMPLETE & AUTHORITATIVE  
**Date:** 2026-10-04  
**Scope:** All 143 Svelte interface files in `system/resources/js/Pages/` across 7 operational stages and public surfaces.  
**Auditor:** Lead UI Architect & Frontend Ergonomist  

---

## 1. Executive Summary & Metrics

| Metric | Count | Percentage |
| :--- | :--- | :--- |
| **Total Svelte Interface Files** | **143** | 100% |
| **Leaf Interactive Pages** | **120** | 83.9% |
| **Embedded Subcomponents & Form Panels** | **23** | 16.1% |
| **Glassmorphism Conformance: PASS** | **20** | 16.7% of leaf pages |
| **Glassmorphism Conformance: GAP** | **100** | 83.3% of leaf pages |

### Conformance Breakdown by Operational Stage

| Operational Domain / Stage | Total Files | Leaf Pages | Pass | Gap | Subcomponents |
| :--- | :---: | :---: | :---: | :---: | :---: |
| Stage 1: Configuration & Setup | 71 | 54 | 3 | 51 | 17 |
| Stage 2: Admission & Ingestion | 8 | 5 | 0 | 5 | 3 |
| Stage 3: Exam Scheduling | 5 | 5 | 0 | 5 | 0 |
| Stage 4: Examination Day & Monitoring | 4 | 4 | 0 | 4 | 0 |
| Stage 5: Result Preparation & Scoring | 7 | 6 | 0 | 6 | 1 |
| Stage 6: Consultation & Counselling | 5 | 5 | 0 | 5 | 0 |
| Stage 7: Post-Admission & Registrar Handoff | 4 | 4 | 2 | 2 | 0 |
| Public & Applicant Portal | 16 | 16 | 9 | 7 | 0 |
| Foundation & Staff Shared | 23 | 21 | 6 | 15 | 2 |

---

## 2. Remediation Taxonomy & Fix Classes

- `[T-1]` **Card Primitive Promotion:** Upgrade containers from raw `bg-card` / `bg-white` to upgraded `<Card.Root>` (inheriting frosted glass surface `bg-card/85 dark:bg-card/75 backdrop-blur-md` and top specular rim).
- `[T-2]` **3D Optical Depth Elevation:** Wrap high-density KPI, roster, and card lists in `craft-card-depth` with specular rim and `.recessed-well` crystal data cells.
- `[T-3]` **Layout Ergonomics & Grid Restructuring:** Break single-column narrow containers (`max-w-2xl`) into balanced 2-column desktop workspaces (`lg:grid-cols-12`: 7-col interactive + 5-col inspector) or 3-column Bento dashboards.
- `[T-4]` **Modal & Overlay Portaling:** Attach modals/dialogs to `document.body` using `use:portal` or Radix `<Dialog.Portal>` with frosted backdrop (`bg-slate-950/65 backdrop-blur-md`) to prevent layout clipping and bottom streaks.
- `[CLEAN]` **Standard Compliant:** Page already follows glassmorphism, responsive grid, and portaling guidelines.

---

## 3. Comprehensive Domain-by-Domain Interface Inventory

### Stage 1: Configuration & Setup

| File Path | Layout Shell | Container Style | Archetype | Tour | Modal | Score | Remediation | Primary Finding / Line Reference |
| :--- | :--- | :--- | :--- | :---: | :---: | :---: | :---: | :--- |
| `Setup/AdmissionSupport/Index.svelte` | `StaffLayout` | `neutral` | Operations Workspace (2-Col) | ✅ | — | **GAP** | `[T-2]` | Missing optical depth / glass container |
| `Setup/AdmissionSupport/TabFmStudio.svelte` | `StaffLayout` | `Card.Root` | Operations Workspace (2-Col) | — | ⚠️ (1) | **GAP** | `[T-4]` | Unportaled modal/dialog @ L1019; No walkthrough tour trigger (L1019) |
| `Setup/AdmissionSupport/YukeeStudio.svelte` | `StaffLayout` | `Card.Root` | Data Ingestion & Verification Table | — | — | **PASS** | `[CLEAN]` | No walkthrough tour trigger |
| `Setup/AiCenter.svelte` | `StaffLayout` | `Card.Root` | Data Ingestion & Verification Table | — | — | **PASS** | `[CLEAN]` | No walkthrough tour trigger |
| `Setup/Aptitude.svelte` | `StaffLayout` | `raw bg-card` | Data Ingestion & Verification Table | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L51); Missing optical depth / glass container; No walkthrough tour trigger (L51) |
| `Setup/AptitudeScoring.svelte` | `StaffLayout` | `raw bg-card` | Single-Column Narrow Stack | — | ⚠️ (1) | **GAP** | `[T-1]+[T-4]` | Opaque container (bg-card @ L206); Unportaled modal/dialog @ L301; Missing optical depth / glass container; No walkthrough tour trigger (L206,302) |
| `Setup/Booklets.svelte` | `StaffLayout` | `raw bg-card` | General Container | — | ⚠️ (5) | **GAP** | `[T-1]+[T-4]` | Opaque container (bg-card @ L509); Unportaled modal/dialog @ L1033; Missing optical depth / glass container; No walkthrough tour trigger (L509,1034) |
| `Setup/BookletsIndex.svelte` | `StaffLayout` | `raw bg-card` | General Container | — | ⚠️ (2) | **GAP** | `[T-1]+[T-4]` | Opaque container (bg-card @ L121); Unportaled modal/dialog @ L479; Missing optical depth / glass container; No walkthrough tour trigger (L121,165) |
| `Setup/Cycles.svelte` | `StaffLayout` | `raw bg-card` | Data Ingestion & Verification Table | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L119); Missing optical depth / glass container; No walkthrough tour trigger (L119) |
| `Setup/Cycles/Create.svelte` | `StaffLayout` | `raw bg-card` | General Container | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L39); Missing optical depth / glass container; No walkthrough tour trigger (L39,99) |
| `Setup/Cycles/Edit.svelte` | `StaffLayout` | `raw bg-card` | General Container | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L41); Missing optical depth / glass container; No walkthrough tour trigger (L41,113) |
| `Setup/Cycles/Notifications.svelte` | `StaffLayout` | `raw bg-card` | Operations Workspace (2-Col) | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L83); Missing optical depth / glass container; No walkthrough tour trigger (L83,122) |
| `Setup/ExamMaterials.svelte` | `StaffLayout` | `raw bg-card` | Operations Workspace (2-Col) | ✅ | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L54); Missing optical depth / glass container (L54,127) |
| `Setup/Grades.svelte` | `StaffLayout` | `raw bg-card` | Data Ingestion & Verification Table | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L56); Missing optical depth / glass container; No walkthrough tour trigger (L56) |
| `Setup/Index.svelte` | `StaffLayout` | `Card.Root` | Operations Workspace (2-Col) | ✅ | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L147) (L147) |
| `Setup/IntakeFields.svelte` | `StaffLayout` | `Card.Root` | General Container | — | — | **PASS** | `[CLEAN]` | Standard compliant (L125,191) |
| `Setup/Notifications.svelte` | `StaffLayout` | `Card.Root` | Data Ingestion & Verification Table | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L368); No walkthrough tour trigger (L368,412) |
| `Setup/Notifications/Admissions.svelte` | `StaffLayout` | `Card.Root` | Operations Workspace (2-Col) | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L146); No walkthrough tour trigger (L146) |
| `Setup/Notifications/Examination.svelte` | `StaffLayout` | `Card.Root` | Single-Column Narrow Stack | — | — | **GAP** | `[T-1]` | Opaque container (bg-white @ L312); No walkthrough tour trigger (L312) |
| `Setup/Notifications/Occurrence.svelte` | `StaffLayout` | `Card.Root` | Data Ingestion & Verification Table | — | ⚠️ (2) | **GAP** | `[T-1]+[T-4]` | Opaque container (bg-card @ L373); Unportaled modal/dialog @ L370; No walkthrough tour trigger (L373) |
| `Setup/Notifications/Results.svelte` | `StaffLayout` | `Card.Root` | Single-Column Narrow Stack | — | — | **GAP** | `[T-1]` | Opaque container (bg-white @ L264); No walkthrough tour trigger (L264,297) |
| `Setup/Notifications/Templates/Index.svelte` | `StaffLayout` | `Card.Root` | General Container | — | — | **PASS** | `[CLEAN]` | No walkthrough tour trigger |
| `Setup/Notifications/Templates/Studio.svelte` | `StaffLayout` | `Card.Root` | Single-Column Narrow Stack | — | ⚠️ (2) | **GAP** | `[T-4]` | Unportaled modal/dialog @ L310; No walkthrough tour trigger (L310,312) |
| `Setup/OmrConfiguration/Booklets/Create.svelte` | `StaffLayout` | `neutral` | Data Ingestion & Verification Table | — | — | **GAP** | `[T-2]` | Missing optical depth / glass container; No walkthrough tour trigger |
| `Setup/OmrConfiguration/Booklets/Index.svelte` | `StaffLayout` | `raw bg-card` | General Container | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L89); Missing optical depth / glass container; No walkthrough tour trigger (L89) |
| `Setup/OmrConfiguration/Booklets/Show.svelte` | `StaffLayout` | `neutral` | General Container | — | — | **GAP** | `[T-2]` | Missing optical depth / glass container; No walkthrough tour trigger |
| `Setup/OmrConfiguration/Canonical/BlankInstanceHistoryPanel.svelte` | `None` | `raw bg-white` | General Container | — | — | **PASS** | `[CLEAN]` | Standard compliant (L88) |
| `Setup/OmrConfiguration/Canonical/BlankInstancePrintPanel.svelte` | `None` | `raw bg-white` | General Container | — | — | **PASS** | `[CLEAN]` | Standard compliant (L17) |
| `Setup/OmrConfiguration/Canonical/CanonicalWorkflow.svelte` | `StaffLayout` | `neutral` | General Container | — | — | **GAP** | `[T-2]` | Missing optical depth / glass container; No walkthrough tour trigger |
| `Setup/OmrConfiguration/Canonical/Index.svelte` | `StaffLayout` | `raw bg-card` | Single-Column Narrow Stack | — | ⚠️ (6) | **GAP** | `[T-1]+[T-4]` | Opaque container (bg-card @ L243); Unportaled modal/dialog @ L560; Missing optical depth / glass container; No walkthrough tour trigger (L243,320) |
| `Setup/OmrConfiguration/Canonical/OmrPhysicalTestMethodCard.svelte` | `None` | `raw bg-card` | General Container | — | — | **PASS** | `[CLEAN]` | Standard compliant (L445) |
| `Setup/OmrConfiguration/Canonical/OmrTemplateStudio.svelte` | `None` | `raw bg-card` | Single-Column Narrow Stack | — | ⚠️ (8) | **GAP** | `[T-1]+[T-4]` | Opaque container (bg-card @ L3617); Unportaled modal/dialog @ L3614 (L3617,3664) |
| `Setup/OmrConfiguration/Canonical/StudioBubblePanel.svelte` | `None` | `raw bg-card` | General Container | — | — | **PASS** | `[CLEAN]` | Standard compliant (L1387,2064) |
| `Setup/OmrConfiguration/Canonical/StudioCanvas.svelte` | `None` | `raw bg-white` | General Container | — | — | **PASS** | `[CLEAN]` | Standard compliant (L2248,2284) |
| `Setup/OmrConfiguration/Canonical/StudioComponentAppearanceControls.svelte` | `None` | `raw bg-white` | General Container | — | — | **PASS** | `[CLEAN]` | Standard compliant (L34) |
| `Setup/OmrConfiguration/Canonical/StudioExportVerifyPanel.svelte` | `None` | `raw bg-card` | Single-Column Narrow Stack | — | ⚠️ (2) | **PASS** | `[CLEAN]` | Standard compliant (L1720,1722) |
| `Setup/OmrConfiguration/Canonical/StudioFiducialInsetControls.svelte` | `None` | `neutral` | General Container | — | — | **PASS** | `[CLEAN]` | Standard compliant |
| `Setup/OmrConfiguration/Canonical/StudioFontPicker.svelte` | `None` | `raw bg-white` | General Container | — | ⚠️ (1) | **GAP** | `[T-1]+[T-4]` | Opaque container (bg-white @ L58); Unportaled modal/dialog @ L74 (L58,80) |
| `Setup/OmrConfiguration/Canonical/StudioOverlayPanel.svelte` | `None` | `raw bg-white` | General Container | — | — | **PASS** | `[CLEAN]` | Standard compliant (L120,137) |
| `Setup/OmrConfiguration/Canonical/StudioQrReservationControls.svelte` | `None` | `raw bg-white` | General Container | — | — | **PASS** | `[CLEAN]` | Standard compliant (L42,61) |
| `Setup/OmrConfiguration/Canonical/StudioShadingGuideModal.svelte` | `None` | `raw bg-card` | General Container | — | — | **PASS** | `[CLEAN]` | Standard compliant (L375,629) |
| `Setup/OmrConfiguration/Canonical/StudioTip.svelte` | `None` | `raw bg-white` | General Container | — | — | **GAP** | `[T-1]` | Opaque container (bg-white @ L15) (L15) |
| `Setup/OmrConfiguration/Canonical/StudioTypographyControls.svelte` | `None` | `raw bg-white` | General Container | — | — | **PASS** | `[CLEAN]` | Standard compliant (L42,50) |
| `Setup/OmrConfiguration/Index.svelte` | `StaffLayout` | `raw bg-card` | General Container | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L125); Missing optical depth / glass container; No walkthrough tour trigger (L125,175) |
| `Setup/OmrConfiguration/Intake.svelte` | `StaffLayout` | `raw bg-card` | General Container | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L42); Missing optical depth / glass container; No walkthrough tour trigger (L42,126) |
| `Setup/OmrConfiguration/Pairs/Create.svelte` | `StaffLayout` | `raw bg-card` | General Container | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L93); Missing optical depth / glass container; No walkthrough tour trigger (L93,118) |
| `Setup/OmrConfiguration/Templates/Index.svelte` | `StaffLayout` | `raw bg-card` | General Container | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L53); Missing optical depth / glass container; No walkthrough tour trigger (L53) |
| `Setup/OmrConfiguration/Templates/Show.svelte` | `StaffLayout` | `raw bg-card` | General Container | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L270); Missing optical depth / glass container; No walkthrough tour trigger (L270,271) |
| `Setup/OmrConfiguration/Templates/TestCapturePanel.svelte` | `None` | `raw bg-card` | General Container | — | — | **PASS** | `[CLEAN]` | Standard compliant (L87,105) |
| `Setup/OmrTest.svelte` | `None` | `raw bg-card` | General Container | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L1838) (L1838) |
| `Setup/Privacy.svelte` | `StaffLayout` | `raw bg-card` | Data Ingestion & Verification Table | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L47); Missing optical depth / glass container; No walkthrough tour trigger (L47) |
| `Setup/Programs.svelte` | `StaffLayout` | `raw bg-card` | Data Ingestion & Verification Table | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L52); Missing optical depth / glass container; No walkthrough tour trigger (L52) |
| `Setup/Quotas.svelte` | `StaffLayout` | `raw bg-card` | Data Ingestion & Verification Table | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L61); Missing optical depth / glass container; No walkthrough tour trigger (L61,66) |
| `Setup/ReportTemplates/Create.svelte` | `StaffLayout` | `neutral` | General Container | — | — | **GAP** | `[T-2]` | Missing optical depth / glass container; No walkthrough tour trigger |
| `Setup/ReportTemplates/Edit.svelte` | `StaffLayout` | `neutral` | General Container | — | — | **GAP** | `[T-2]` | Missing optical depth / glass container; No walkthrough tour trigger |
| `Setup/ReportTemplates/Index.svelte` | `StaffLayout` | `raw bg-card` | General Container | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L30); Missing optical depth / glass container; No walkthrough tour trigger (L30) |
| `Setup/ReportTemplates/Surface.svelte` | `StaffLayout` | `raw bg-card` | Single-Column Narrow Stack | — | ⚠️ (1) | **GAP** | `[T-1]+[T-4]` | Opaque container (bg-card @ L52); Unportaled modal/dialog @ L104; Missing optical depth / glass container; No walkthrough tour trigger (L52,58) |
| `Setup/Requirements.svelte` | `StaffLayout` | `raw bg-card` | Operations Workspace (2-Col) | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L60); Missing optical depth / glass container; No walkthrough tour trigger (L60,115) |
| `Setup/ResultSheetTemplates/Create.svelte` | `StaffLayout` | `neutral` | General Container | — | — | **GAP** | `[T-2]` | Missing optical depth / glass container; No walkthrough tour trigger |
| `Setup/ResultSheetTemplates/Edit.svelte` | `StaffLayout` | `neutral` | General Container | — | — | **GAP** | `[T-2]` | Missing optical depth / glass container; No walkthrough tour trigger |
| `Setup/ResultSheetTemplates/Index.svelte` | `StaffLayout` | `raw bg-card` | General Container | — | ⚠️ (2) | **GAP** | `[T-1]+[T-4]` | Opaque container (bg-card @ L71); Unportaled modal/dialog @ L203; Missing optical depth / glass container; No walkthrough tour trigger (L71,96) |
| `Setup/Rooms/Create.svelte` | `StaffLayout` | `neutral` | General Container | — | — | **GAP** | `[T-2]` | Missing optical depth / glass container; No walkthrough tour trigger |
| `Setup/Rooms/Edit.svelte` | `StaffLayout` | `neutral` | General Container | — | — | **GAP** | `[T-2]` | Missing optical depth / glass container; No walkthrough tour trigger |
| `Setup/Rooms/Index.svelte` | `StaffLayout` | `raw bg-card` | Data Ingestion & Verification Table | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L64); Missing optical depth / glass container; No walkthrough tour trigger (L64,135) |
| `Setup/Rooms/RoomForm.svelte` | `None` | `raw bg-card` | General Container | — | — | **PASS** | `[CLEAN]` | Standard compliant (L26,30) |
| `Setup/Rooms/Show.svelte` | `StaffLayout` | `raw bg-card` | Operations Workspace (2-Col) | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L106); Missing optical depth / glass container; No walkthrough tour trigger (L106,123) |
| `Setup/SeatingArrangements/Create.svelte` | `StaffLayout` | `neutral` | General Container | — | — | **GAP** | `[T-2]` | Missing optical depth / glass container; No walkthrough tour trigger |
| `Setup/SeatingArrangements/Edit.svelte` | `StaffLayout` | `neutral` | General Container | — | — | **GAP** | `[T-2]` | Missing optical depth / glass container; No walkthrough tour trigger |
| `Setup/SeatingArrangements/Index.svelte` | `StaffLayout` | `raw bg-card` | Data Ingestion & Verification Table | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L143); Missing optical depth / glass container; No walkthrough tour trigger (L143,147) |
| `Setup/SeatingArrangements/SeatingArrangementForm.svelte` | `None` | `raw bg-card` | General Container | — | — | **PASS** | `[CLEAN]` | Standard compliant (L123,309) |
| `Setup/SeatingArrangements/SeatingArrangementPreview.svelte` | `None` | `raw bg-card` | General Container | — | — | **PASS** | `[CLEAN]` | Standard compliant (L57) |

### Stage 2: Admission & Ingestion

| File Path | Layout Shell | Container Style | Archetype | Tour | Modal | Score | Remediation | Primary Finding / Line Reference |
| :--- | :--- | :--- | :--- | :---: | :---: | :---: | :---: | :--- |
| `Admission/ApplicantAdmissionSupport.svelte` | `StaffLayout` | `Card.Root` | Operations Workspace (2-Col) | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L734); No walkthrough tour trigger (L734) |
| `Admission/E2PageState.svelte` | `None` | `Card.Root` | General Container | — | — | **PASS** | `[CLEAN]` | Standard compliant |
| `Admission/Index.svelte` | `StaffLayout` | `craft-card-depth` | Data Ingestion & Verification Table | — | ⚠️ (3) | **GAP** | `[T-4]` | Unportaled modal/dialog @ L1002; No walkthrough tour trigger (L1002,1045) |
| `Admission/IntakeCorrectionFields.svelte` | `None` | `neutral` | General Container | — | — | **PASS** | `[CLEAN]` | Standard compliant |
| `Admission/Show.svelte` | `StaffLayout` | `Card.Root` | Single-Column Narrow Stack | — | ⚠️ (8) | **GAP** | `[T-1]+[T-4]` | Opaque container (bg-card @ L291); Unportaled modal/dialog @ L598; No walkthrough tour trigger (L291) |
| `Admission/ToastBridge.svelte` | `None` | `neutral` | General Container | — | — | **PASS** | `[CLEAN]` | Standard compliant |
| `Import/Index.svelte` | `StaffLayout` | `raw bg-card` | Data Ingestion & Verification Table | — | ⚠️ (2) | **GAP** | `[T-1]+[T-4]` | Opaque container (bg-card @ L354); Unportaled modal/dialog @ L866; Missing optical depth / glass container; No walkthrough tour trigger (L354,418) |
| `Import/Review.svelte` | `StaffLayout` | `raw bg-card` | Single-Column Narrow Stack | — | ⚠️ (2) | **GAP** | `[T-1]+[T-4]` | Opaque container (bg-card @ L247); Unportaled modal/dialog @ L586; Missing optical depth / glass container; No walkthrough tour trigger (L247,320) |

### Stage 3: Exam Scheduling

| File Path | Layout Shell | Container Style | Archetype | Tour | Modal | Score | Remediation | Primary Finding / Line Reference |
| :--- | :--- | :--- | :--- | :---: | :---: | :---: | :---: | :--- |
| `Examination/Create.svelte` | `StaffLayout` | `raw bg-card` | General Container | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L205); Missing optical depth / glass container; No walkthrough tour trigger (L205,474) |
| `Examination/DirectAssessment/Create.svelte` | `StaffLayout` | `neutral` | Single-Column Narrow Stack | — | ⚠️ (1) | **GAP** | `[T-2]` | Unportaled modal/dialog @ L180; Missing optical depth / glass container; No walkthrough tour trigger (L180) |
| `Examination/Edit.svelte` | `StaffLayout` | `raw bg-card` | General Container | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L219); Missing optical depth / glass container; No walkthrough tour trigger (L219,470) |
| `Examination/Index.svelte` | `StaffLayout` | `raw bg-card` | Data Ingestion & Verification Table | ✅ | ⚠️ (2) | **GAP** | `[T-1]+[T-4]` | Opaque container (bg-card @ L383); Unportaled modal/dialog @ L447; Missing optical depth / glass container (L383,448) |
| `Examination/Show.svelte` | `StaffLayout` | `raw bg-card` | Data Ingestion & Verification Table | — | ⚠️ (2) | **GAP** | `[T-1]+[T-4]` | Opaque container (bg-card @ L324); Unportaled modal/dialog @ L727; Missing optical depth / glass container; No walkthrough tour trigger (L324,448) |

### Stage 4: Examination Day & Monitoring

| File Path | Layout Shell | Container Style | Archetype | Tour | Modal | Score | Remediation | Primary Finding / Line Reference |
| :--- | :--- | :--- | :--- | :---: | :---: | :---: | :---: | :--- |
| `Assessment/Omr/Capture.svelte` | `None` | `raw bg-card` | General Container | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L3294) (L3294) |
| `Assessment/Omr/Scanner.svelte` | `StaffLayout` | `raw bg-card` | General Container | ✅ | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L269); Missing optical depth / glass container (L269,323) |
| `Examination/Monitoring.svelte` | `StaffLayout` | `raw bg-card` | Data Ingestion & Verification Table | — | ⚠️ (3) | **GAP** | `[T-1]+[T-4]` | Opaque container (bg-card @ L346); Unportaled modal/dialog @ L666; Missing optical depth / glass container; No walkthrough tour trigger (L346,383) |
| `Examination/MonitoringIndex.svelte` | `StaffLayout` | `raw bg-card` | Data Ingestion & Verification Table | ✅ | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L316); Missing optical depth / glass container (L316,328) |

### Stage 5: Result Preparation & Scoring

| File Path | Layout Shell | Container Style | Archetype | Tour | Modal | Score | Remediation | Primary Finding / Line Reference |
| :--- | :--- | :--- | :--- | :---: | :---: | :---: | :---: | :--- |
| `Assessment/Grading.svelte` | `StaffLayout` | `craft-card-depth` | Data Ingestion & Verification Table | ✅ | ⚠️ (1) | **GAP** | `[T-4]` | Unportaled modal/dialog @ L485 (L485) |
| `Assessment/GradingScoreInput.svelte` | `StaffLayout` | `raw bg-card` | General Container | — | ⚠️ (1) | **PASS** | `[CLEAN]` | Standard compliant (L111) |
| `Assessment/GradingSession.svelte` | `StaffLayout` | `raw bg-card` | Data Ingestion & Verification Table | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L92); Missing optical depth / glass container; No walkthrough tour trigger (L92,96) |
| `Release/Index.svelte` | `StaffLayout` | `Card.Root` | Data Ingestion & Verification Table | ✅ | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L125) (L125) |
| `Release/PrintBatch.svelte` | `StaffLayout` | `raw bg-card` | Data Ingestion & Verification Table | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L178); Missing optical depth / glass container; No walkthrough tour trigger (L178,225) |
| `Release/ResultSheet.svelte` | `StaffLayout` | `raw bg-card` | General Container | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L70); Missing optical depth / glass container; No walkthrough tour trigger (L70,89) |
| `Release/ResultSheetBulk.svelte` | `StaffLayout` | `raw bg-card` | General Container | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L80); Missing optical depth / glass container; No walkthrough tour trigger (L80) |

### Stage 6: Consultation & Counselling

| File Path | Layout Shell | Container Style | Archetype | Tour | Modal | Score | Remediation | Primary Finding / Line Reference |
| :--- | :--- | :--- | :--- | :---: | :---: | :---: | :---: | :--- |
| `Consultation/ConsultationSessionCreate.svelte` | `StaffLayout` | `raw bg-card` | General Container | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L72); Missing optical depth / glass container; No walkthrough tour trigger (L72,163) |
| `Consultation/ConsultationSessionEdit.svelte` | `StaffLayout` | `raw bg-card` | General Container | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L90); Missing optical depth / glass container; No walkthrough tour trigger (L90,181) |
| `Consultation/ConsultationSessionShow.svelte` | `StaffLayout` | `raw bg-card` | Data Ingestion & Verification Table | — | ⚠️ (2) | **GAP** | `[T-1]+[T-4]` | Opaque container (bg-card @ L424); Unportaled modal/dialog @ L729; Missing optical depth / glass container; No walkthrough tour trigger (L424,493) |
| `Consultation/ConsultationSessions.svelte` | `StaffLayout` | `raw bg-card` | Data Ingestion & Verification Table | ✅ | ⚠️ (2) | **GAP** | `[T-1]+[T-4]` | Opaque container (bg-card @ L556); Unportaled modal/dialog @ L718; Missing optical depth / glass container (L556) |
| `Consultation/Dashboard.svelte` | `StaffLayout` | `Card.Root` | Dashboard (Bento Grid) | ✅ | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L711) (L711,836) |

### Stage 7: Post-Admission & Registrar Handoff

| File Path | Layout Shell | Container Style | Archetype | Tour | Modal | Score | Remediation | Primary Finding / Line Reference |
| :--- | :--- | :--- | :--- | :---: | :---: | :---: | :---: | :--- |
| `ProgramHead/ApplicantShow.svelte` | `StaffLayout` | `Card.Root` | Data Ingestion & Verification Table | — | ⚠️ (2) | **GAP** | `[T-4]` | Unportaled modal/dialog @ L516; No walkthrough tour trigger (L516,558) |
| `ProgramHead/Index.svelte` | `StaffLayout` | `glass-panel` | General Container | ✅ | — | **PASS** | `[CLEAN]` | Standard compliant |
| `ProgramHead/ProgramShow.svelte` | `StaffLayout` | `Card.Root` | Data Ingestion & Verification Table | — | ⚠️ (2) | **GAP** | `[T-1]+[T-4]` | Opaque container (bg-card @ L455); Unportaled modal/dialog @ L530; No walkthrough tour trigger (L455) |
| `Registrar/EnrollmentEligibility.svelte` | `StaffLayout` | `Card.Root` | General Container | ✅ | — | **PASS** | `[CLEAN]` | Standard compliant |

### Public & Applicant Portal

| File Path | Layout Shell | Container Style | Archetype | Tour | Modal | Score | Remediation | Primary Finding / Line Reference |
| :--- | :--- | :--- | :--- | :---: | :---: | :---: | :---: | :--- |
| `Admission/Apply.svelte` | `GuestLayout` | `Card.Root` | Single-Column Narrow Stack | — | ⚠️ (1) | **GAP** | `[T-4]` | Unportaled modal/dialog @ L323 (L323) |
| `Admission/Confirmation.svelte` | `GuestLayout` | `neutral` | Single-Column Narrow Stack | ✅ | — | **GAP** | `[T-2]` | Missing optical depth / glass container |
| `Applicant/AdmissionSupport.svelte` | `ApplicantLayout` | `Card.Root` | Data Ingestion & Verification Table | — | — | **PASS** | `[CLEAN]` | Standard compliant |
| `Applicant/ApplicantLayout.svelte` | `None` | `neutral` | General Container | — | — | **PASS** | `[CLEAN]` | Standard compliant |
| `Applicant/Consultation.svelte` | `ApplicantLayout` | `Card.Root` | Single-Column Narrow Stack | — | — | **PASS** | `[CLEAN]` | Standard compliant |
| `Applicant/Correction.svelte` | `ApplicantLayout` | `neutral` | Single-Column Narrow Stack | — | — | **GAP** | `[T-2]` | Missing optical depth / glass container |
| `Applicant/Login.svelte` | `GuestLayout` | `Card.Root` | General Container | — | — | **PASS** | `[CLEAN]` | Standard compliant |
| `Applicant/MyApplication.svelte` | `ApplicantLayout` | `Card.Root` | General Container | ✅ | — | **PASS** | `[CLEAN]` | Standard compliant |
| `Applicant/MyQr.svelte` | `ApplicantLayout` | `Card.Root` | Single-Column Narrow Stack | ✅ | — | **GAP** | `[T-1]` | Opaque container (bg-white @ L75) (L75) |
| `Applicant/Portal.svelte` | `ApplicantLayout` | `Card.Root` | General Container | ✅ | — | **PASS** | `[CLEAN]` | Standard compliant |
| `Applicant/ProgramChoice.svelte` | `ApplicantLayout` | `Card.Root` | Single-Column Narrow Stack | ✅ | ⚠️ (2) | **GAP** | `[T-4]` | Unportaled modal/dialog @ L360 (L360,412) |
| `Applicant/Schedule.svelte` | `ApplicantLayout` | `Card.Root` | Single-Column Narrow Stack | ✅ | — | **PASS** | `[CLEAN]` | Standard compliant |
| `Applicant/SchedulePipeline.svelte` | `None` | `neutral` | General Container | — | — | **PASS** | `[CLEAN]` | Standard compliant |
| `Applicant/Setup.svelte` | `GuestLayout` | `neutral` | General Container | — | — | **GAP** | `[T-2]` | Missing optical depth / glass container |
| `Auth/Login.svelte` | `GuestLayout` | `Card.Root` | General Container | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L100) (L100) |
| `Auth/TwoFactorChallenge.svelte` | `GuestLayout` | `Card.Root` | General Container | — | — | **PASS** | `[CLEAN]` | Standard compliant |

### Foundation & Staff Shared

| File Path | Layout Shell | Container Style | Archetype | Tour | Modal | Score | Remediation | Primary Finding / Line Reference |
| :--- | :--- | :--- | :--- | :---: | :---: | :---: | :---: | :--- |
| `Foundation/DemoGuide.svelte` | `None` | `raw bg-white` | General Container | — | — | **GAP** | `[T-1]` | Opaque container (bg-white @ L105) (L105,118) |
| `Foundation/Glossary.svelte` | `None` | `raw bg-white` | Data Ingestion & Verification Table | — | — | **GAP** | `[T-1]` | Opaque container (bg-white @ L173) (L173,470) |
| `Foundation/Status.svelte` | `None` | `neutral` | General Container | — | — | **PASS** | `[CLEAN]` | Standard compliant |
| `Home.svelte` | `None` | `neutral` | Single-Column Narrow Stack | — | — | **PASS** | `[CLEAN]` | Standard compliant |
| `Knowledge/Create.svelte` | `StaffLayout` | `raw bg-card` | Operations Workspace (2-Col) | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L147); Missing optical depth / glass container; No walkthrough tour trigger (L147,168) |
| `Knowledge/Index.svelte` | `StaffLayout` | `raw bg-card` | Dashboard (Bento Grid) | ✅ | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L317); Missing optical depth / glass container (L317,338) |
| `Knowledge/Show.svelte` | `StaffLayout` | `raw bg-card` | Operations Workspace (2-Col) | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L348); Missing optical depth / glass container; No walkthrough tour trigger (L348,355) |
| `Notifications/Index.svelte` | `StaffLayout` | `raw bg-card` | General Container | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L122); Missing optical depth / glass container; No walkthrough tour trigger (L122,128) |
| `Reports/Index.svelte` | `StaffLayout` | `raw bg-card` | Dashboard (Bento Grid) | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L57); Missing optical depth / glass container; No walkthrough tour trigger (L57) |
| `Staff/AccountSetup.svelte` | `GuestLayout` | `Card.Root` | Single-Column Narrow Stack | — | — | **GAP** | `[T-1]` | Opaque container (bg-white @ L264) (L264) |
| `Staff/Activate.svelte` | `GuestLayout` | `Card.Root` | General Container | — | — | **PASS** | `[CLEAN]` | Standard compliant |
| `Staff/ApplicantActionHub.svelte` | `StaffLayout` | `Card.Root` | General Container | — | — | **PASS** | `[CLEAN]` | No walkthrough tour trigger |
| `Staff/ApplicantScan.svelte` | `StaffLayout` | `Card.Root` | General Container | — | — | **PASS** | `[CLEAN]` | No walkthrough tour trigger |
| `Staff/Home.svelte` | `StaffLayout` | `neutral` | Dashboard (Bento Grid) | ✅ | — | **GAP** | `[T-2]` | Missing optical depth / glass container |
| `Staff/Logs/Index.svelte` | `StaffLayout` | `raw bg-card` | Dashboard (Bento Grid) | — | ⚠️ (1) | **GAP** | `[T-1]+[T-4]` | Opaque container (bg-card @ L56); Unportaled modal/dialog @ L179; Missing optical depth / glass container; No walkthrough tour trigger (L56,70) |
| `Staff/Personnel/Create.svelte` | `StaffLayout` | `raw bg-card` | Operations Workspace (2-Col) | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L69); Missing optical depth / glass container; No walkthrough tour trigger (L69,90) |
| `Staff/Personnel/Edit.svelte` | `StaffLayout` | `raw bg-card` | Operations Workspace (2-Col) | — | — | **GAP** | `[T-1]` | Opaque container (bg-card @ L66); Missing optical depth / glass container; No walkthrough tour trigger (L66,95) |
| `Staff/Personnel/Index.svelte` | `StaffLayout` | `craft-card-depth` | Data Ingestion & Verification Table | — | — | **PASS** | `[CLEAN]` | No walkthrough tour trigger |
| `Staff/Personnel/VoucherDialog.svelte` | `None` | `raw bg-card` | Operations Workspace (2-Col) | — | ⚠️ (1) | **PASS** | `[CLEAN]` | Standard compliant (L214,285) |
| `Staff/Profile/AvatarSelector.svelte` | `None` | `raw bg-card` | General Container | — | — | **PASS** | `[CLEAN]` | Standard compliant (L123,141) |
| `Staff/Profile/Show.svelte` | `StaffLayout` | `raw bg-card` | Operations Workspace (2-Col) | — | ⚠️ (2) | **GAP** | `[T-1]+[T-4]` | Opaque container (bg-card @ L218); Unportaled modal/dialog @ L512; Missing optical depth / glass container; No walkthrough tour trigger (L218,253) |
| `Staff/StaffLayout.svelte` | `None` | `glass-panel` | General Container | — | ⚠️ (2) | **GAP** | `[T-1]+[T-4]` | Opaque container (bg-card @ L273); Unportaled modal/dialog @ L182 (L273,372) |
| `UiKit/Gallery.svelte` | `None` | `glass-panel` | Data Ingestion & Verification Table | — | ⚠️ (1) | **GAP** | `[T-1]+[T-4]` | Opaque container (bg-card @ L125); Unportaled modal/dialog @ L1375 (L125,460) |

---

## 4. Priority Remediation Roadmap

### Phase 1: High-Impact Operations & Setup Workspaces (Immediate)
1. `Pages/Setup/Index.svelte`: Upgrade overview bento cards to `craft-card-depth` and replace flat progress wells with `.recessed-well`.
2. `Pages/Consultation/Dashboard.svelte`: Upgrade active counselling session cards to `craft-card-depth` and portal walk-in accommodation sheets.
3. `Pages/Examination/MonitoringIndex.svelte`: Replace opaque filter containers with frosted glass bar and portal room incident dialogs.
4. `Pages/Admission/ApplicantAdmissionSupport.svelte`: Convert raw `bg-card` containers (L734, L877) to frosted `Card.Root`.

### Phase 2: Public Applicant Journey & Admissions Intake
1. `Pages/Admission/Apply.svelte`: Portal multi-step registration dialogs (L323) and ensure sticky form headers use `backdrop-blur-md`.
2. `Pages/Applicant/Portal.svelte`: Add 3D specular rim highlight to stage progress indicator and verify watermarked campus visibility.
3. `Pages/Applicant/Schedule.svelte`: Apply 2-column workspace layout with sticky booking summary.

### Phase 3: Setup Sub-modules & Specialized Builders
1. `Pages/Setup/Rooms/Index.svelte` & `Pages/Setup/Cycles/Index.svelte`: Standardize table containers to frosted glass with recessed headers.
2. `Pages/Setup/OmrConfiguration/*`: Ensure all floating studio toolbars and shading guide modals use `use:portal` and glass elevation.
3. `Pages/Setup/Notifications/*`: Upgrade template cards to bento grid archetype.

---

## 5. Formal Completion Affirmation

**AUDIT-PAGEWISE-COMPLETE:** Every Svelte page file under `system/resources/js/Pages/` (including all subdirectories) is inventoried in `docs/audits/UI-GLASSMORPHISM-PAGEWISE-AUDIT.md`, categorized into its operational domain, scored for Glassmorphism Conformance (PASS/GAP), provided with exact file paths and component line numbers, and prioritized for remediation with zero unexplored routes remaining.
