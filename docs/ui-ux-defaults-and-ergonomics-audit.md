# NEXIAM UI/UX Defaults & Ergonomics Audit
**Document ID:** `AUDIT-UI-DEFAULTS-2026-10-01`  
**Status:** WORKING EXPLORATORY AUDIT & GRILLING MATRIX  
**Scope:** Complete greenfield UI (`system/resources/js/Pages` and `system/resources/js/Components`)  
**Context:** Field operations, Registrar, Guidance, Test Administration, Program Heads, and Public Applicant Portal  

---

## 1. Executive Summary & Design Principles

Entering data in high-volume university admissions environments is repetitive and time-critical. Admissions clerks, proctors, counselors, and applicants encounter dozens of forms during peak cycles. A system that leaves inputs blank, fails to deduce temporal anchors (e.g., *today*, *now*, *next 1 hour*), or forces users to pick obvious options repeatedly introduces cognitive fatigue, human error, and operational delays.

### Core Heuristic Principles
1. **Temporal Anchoring:**  
   - Time-sensitive walk-in/instant actions should initialize to `now` (rounded to clean intervals) with logical durations (e.g., standard +60m exam window).  
   - Calendar date pickers should default to the active admissions day or next business morning rather than blank dates.
2. **Contextual Cycle Inheritance:**  
   - When exactly one academic cycle is active, all cycle selectors should pre-select it automatically across forms, filters, dialogs, and reports.
3. **Physical & Geometric Alignment:**  
   - Desks and seating matrices should match room capacity automatically (e.g., Room Capacity = 30 $\rightarrow$ 5 rows $\times$ 6 cols = 30 desks).
4. **Intelligent Nomenclature Auto-Generation:**  
   - Session codes, labels, and batch identifiers should provide generated draft names (e.g., `Walk-in Assessment — 2026-10-01 09:00`, `EX-2026-1001-A`) that users can simply accept or tweak.
5. **Human-in-the-Loop Safety Guardrails:**  
   - Smart defaults should accelerate non-destructive and standard-path entry.  
   - Destructive operations (cancellations, dismissals, score resets, permanent role assignment) must remain explicit and require affirmative action or selection.
6. **Philippine Institutional Realism:**  
   - Address defaults (home province/region of the institution), paper sizes (Letter / Legal / A4), Philippine grading scales (1.00–5.00 vs. 75–100), and cancellation causes (typhoon suspensions, holidays) must mirror actual Philippine Higher Education Institution (HEI) realities.

---

## 2. Domain-by-Domain Input Audit & Defaults Catalog

---

### Domain 1: Exam Scheduling & Session Management

#### 1.1 Direct Assessment Creation (`Examination/DirectAssessment/Create.svelte` & `Admission/Index.svelte` Dialog)
- **Primary Use Case:** Guidance/Test Admin creating an offline walk-in session for immediate scoring of accepted applicants without room reservation or monitor check-in.
- **Current State:**
  - `academic_cycle_id`: Selected if `activeCycleId` prop is passed, but blank in `Admission/Index.svelte` direct assessment modal.
  - `label`: `""` (empty string). Placeholder: `"e.g. Walk-in Batch 1"`.
  - `date`: `""` (empty string).
  - `start_time`: `""` (empty string).
  - `end_time`: `""` (empty string).
  - `applicant_ids`: Selected applicants from table or empty array.
- **Proposed Intelligent Defaults:**
  - `academic_cycle_id`: Pre-select active cycle (`activeCycleId` or first active in `cycles`).
  - `date`: Current local date (`new Date().toISOString().slice(0, 10)`).
  - `start_time`: Current local time rounded to the next 5 or 15 minutes (or current hour:minute `HH:MM`).
  - `end_time`: `start_time + 1 hour` (e.g. 09:30 $\rightarrow$ 10:30). If crossing 24:00, clamp or wrap cleanly.
  - `label`: Auto-generated timestamped suggestion:  
    `Walk-in Assessment — ${date} ${formatTime(start_time)}` (e.g., `"Walk-in Assessment — Oct 1 09:30 AM"`).
- **Grilling & Alignment Points:**
  - *Term:* Should we call it `"Direct Assessment"`, `"Walk-in Scoring Session"`, or `"Direct Intake Assessment"`?
  - *Duration:* Is 1 hour the standard default for direct walk-in assessments, or should duration be configurable per institution/test type?

---

#### 1.2 Exam Session Creation (`Examination/Create.svelte`)
- **Primary Use Case:** Scheduling an official classroom exam batch with room booking, seating arrangement grid, and booklet version.
- **Current State:**
  - `academic_cycle_id`: Defaults to `default_cycle_id` if passed; otherwise blank.
  - `room_id`: `""` (empty string).
  - `code`: `""` (empty string). Placeholder: `"e.g. EX-2026-FRI-A"`.
  - `date`: `""` (empty string).
  - `start_time`: `""` (empty string).
  - `end_time`: `""` (empty string).
  - `booklet_version_id`: Auto-selected only if `booklets.length === 1`; otherwise blank.
  - `seating_arrangement_id`: Auto-selected if room has a `default_seating_arrangement_id`; otherwise blank.
- **Proposed Intelligent Defaults:**
  - `academic_cycle_id`: Active cycle.
  - `date`: Tomorrow's date (or next working weekday: Monday if scheduled on Friday/weekend).
  - `start_time`: `"08:00"` (Standard Morning Session Slot 1) or `"13:00"` (Slot 2).
  - `end_time`: Auto-computed as `start_time + 2 hours` or booklet standard duration (e.g., 08:00 $\rightarrow$ 10:00).
  - `code`: Auto-generated pattern based on Cycle Code + Date + Room Code + Slot:  
    `EX-${cycleCode}-${MMDD}-${roomCode || 'S1'}` (e.g., `"EX-2026-1002-RM101-A"`).
  - `booklet_version_id`: If multiple booklets exist, select the active/primary booklet for the cycle if designated.
- **Grilling & Alignment Points:**
  - *Code Format:* What is the official institutional code convention: `EX-YEAR-DAY-SESSION` vs `SES-ROOM-DATE`?
  - *Standard Time Slots:* Should the UI offer quick slot pills (e.g., `[08:00–10:00]`, `[10:30–12:30]`, `[13:30–15:30]`, `[16:00–18:00]`) rather than manual raw time inputs?

---

#### 1.3 Exam Session Edit (`Examination/Edit.svelte`)
- **Primary Use Case:** Modifying a draft exam session prior to publication.
- **Current State:** Values reflect existing session attributes.
- **Proposed Enhancements:**
  - Changing `start_time` should offer to automatically shift `end_time` by the previously configured duration.
  - Changing `room_id` automatically re-verifies compatible seating arrangements and switches to the new room's default arrangement if the current one is incompatible.

---

#### 1.4 Exam Sessions Index & Filters (`Examination/Index.svelte`)
- **Primary Use Case:** Filtering and managing scheduled exam sessions across calendar days.
- **Current State:**
  - `filterSearch`: `""`.
  - `filterStatus`: `""` (shows all statuses: draft, published, completed, cancelled).
  - `filterCycleId`: `""` (shows all cycles rather than active cycle).
  - `cancelReason` in Bulk Cancel: `""` (blank text input).
- **Proposed Intelligent Defaults:**
  - `filterCycleId`: Default to active academic cycle on initial load.
  - `filterStatus`: Default to `""` (all active/upcoming), or preset view toggles: `"Upcoming / Active"` vs `"Completed"` vs `"Cancelled"`.
  - `cancelReason`: Provide quick chip presets:  
    - `[Typhoon / Weather Suspension]`  
    - `[Institutional Holiday]`  
    - `[Venue / Room Maintenance]`  
    - `[Administrative Rescheduling]`  
    - `[Custom / Other...]` (focuses text input).
- **Grilling & Alignment Points:**
  - *Cancellation Terminology:* Is "Bulk Cancel" clear, or should it be labeled "Cancel Sessions (Notify Applicants)"?

---

#### 1.5 Batch Cohort Auto-Distribution (`Components/scheduling/CohortAutoDistributeModal.svelte`)
- **Primary Use Case:** Automated packing of unassigned accepted applicants into draft staff-only exam sessions.
- **Current State:**
  - `sortStrategy`: `'fcfs'` (First-Come First-Served).
  - `packingStrategy`: `'sequential'`.
  - `autoAssignEnabled`: `false`.
  - `candidateTab`: `'all'`.
  - `selectedSessionIds`: `[]` (empty on initial open).
- **Proposed Intelligent Defaults:**
  - `selectedSessionIds`: Automatically select all eligible upcoming draft sessions with available capacity within the active cycle, or offer a "Select All Available Capacity" toggle.
  - `sortStrategy`: `'fcfs'` (sensible default for admissions queue fairness).
  - `packingStrategy`: Keep `'sequential'` with an explicit description: "Fill each room completely before moving to the next room."

---

### Domain 2: Academic Setup & Institutional Infrastructure

#### 2.1 Academic Cycles (`Setup/Cycles/Create.svelte` & `Edit.svelte`)
- **Primary Use Case:** Opening a new admissions period/school year.
- **Current State:**
  - `school_year`: `""`. Placeholder: `"e.g. 2025-2026"`.
  - `semester`: `'1'` (1st Semester).
  - `application_start_date`: `""`.
  - `application_end_date`: `""`.
- **Proposed Intelligent Defaults:**
  - `school_year`: Compute based on current calendar year:  
    If today is Sept/Oct 2026, suggest `"2027-2028"` (upcoming intake) or `"2026-2027"` (current cycle).
  - `semester`: `'1'`.
  - `application_start_date`: Today's date (`new Date().toISOString().slice(0, 10)`).
  - `application_end_date`: Auto-set to `today + 60 days` (standard 2-month admissions application window).
- **Grilling & Alignment Points:**
  - *Term:* "Academic Year" vs "School Year" vs "Admissions Cycle".
  - *Intake Window:* Should the system support multi-batch intake within a single semester (Batch 1, Batch 2)?

---

#### 2.2 Rooms & Spaces (`Setup/Rooms/RoomForm.svelte`)
- **Primary Use Case:** Defining physical testing rooms, assembly gyms, and intake service windows.
- **Current State:**
  - `space_kind`: `'room'`.
  - `code`: `""`. Placeholder: `"RM-102"`.
  - `name`: `""`.
  - `capacity`: `30`.
  - `is_active`: `true`.
- **Proposed Intelligent Defaults:**
  - `capacity` dynamic adjustment based on `space_kind`:
    - If `room` (Exam Room) $\rightarrow$ Default `30`.
    - If `assembly_venue` (Covered Court, Gymnasium, Auditorium) $\rightarrow$ Default `150`.
    - If `service_point` (Intake Window, Registrar Counter) $\rightarrow$ Default `1` (or not capacity-governed).
  - `name`: When user enters room code `"RM-102"`, auto-suggest name `"Room 102"` if name is blank.
- **Grilling & Alignment Points:**
  - *Space Kind Labels:* "Exam Room" vs "Testing Room", "Assembly Venue" vs "Multi-purpose Hall".

---

#### 2.3 Seating Arrangements (`Setup/SeatingArrangements/SeatingArrangementForm.svelte`)
- **Primary Use Case:** Configuring row $\times$ column desk geometries and test booklet distribution patterns.
- **Current State:**
  - `name`: `""`.
  - `rows`: `5`.
  - `columns`: `6`.
  - `booklet_pattern`: `'checkerboard'`.
  - `availability_mode`: `'all_rooms'`.
  - `is_active`: `true`.
- **Proposed Intelligent Defaults:**
  - `name`: Auto-generate name based on dimensions and pattern:  
    `${rows}×${columns} Grid (${rows * columns} Seats · Checkerboard A/B)`.
  - If user edits `rows` to `6` and `columns` to `5`, update suggested name dynamically until user manually overrides.
  - Dimension presets: Provide one-click presets:
    - `[30 Seats (5×6)]`  
    - `[40 Seats (5×8)]`  
    - `[50 Seats (5×10)]`  
    - `[25 Seats (5×5)]`
- **Grilling & Alignment Points:**
  - *Booklet Patterns:* Checkerboard (A/B) vs Latin Square (A/B/C/D) vs Uniform (Single Key). Is Checkerboard always the safest default for anti-cheating?

---

#### 2.4 Programs & Quotas (`Setup/Programs.svelte` & `Setup/Quotas.svelte`)
- **Current State in Programs:**
  - `code`: `""`. Placeholder: `"BSN"`.
  - `name`: `""`.
  - `is_active`: `true`.
- **Current State in Quotas:**
  - `program_id`: `programs[0]?.id`.
  - `academic_cycle_id`: `cycle?.id`.
  - `slots`: `40`.
  - `notice`: `""`.
- **Proposed Enhancements:**
  - In Programs: Capitalize program code automatically (e.g. `bsit` $\rightarrow$ `BSIT`).
  - In Quotas: `slots` default `40` is good (standard Philippine class/cohort size). If historical cycle data exists, default slots to the prior cycle's allocated quota for that program.

---

#### 2.5 Intake Document Requirements (`Setup/Requirements.svelte`)
- **Current State:**
  - `code`: `""`.
  - `label`: `""`.
  - `applicant_track`: `'freshman'`.
  - `item_kind`: `'document'`.
  - `sort_order`: `100`.
  - `is_mandatory`: `true`.
  - `is_active`: `true`.
- **Proposed Enhancements:**
  - Provide a **"Load Standard CHED/State University Requirements"** preset button that seeds:
    1. `form_138` — High School Report Card (Form 138 / SF-9) [Freshman, Mandatory]
    2. `good_moral` — Certificate of Good Moral Character [Freshman, Mandatory]
    3. `psa_birth_cert` — PSA Birth Certificate [Freshman, Mandatory]
    4. `id_pictures` — 2x2 ID Photos (White Background with Nametag) [Freshman, Mandatory]
    5. `tor_honorable` — Transcript of Records / Honorable Dismissal [Transferee, Mandatory]
  - `sort_order`: Auto-increment: `(max sort_order of existing items) + 10`.

---

#### 2.6 Intake Grade Fields (`Setup/Grades.svelte`)
- **Current State:**
  - `code`: `""`.
  - `label`: `""`.
  - `field_kind`: `'subject'`.
  - `sort_order`: `100`.
  - `is_required`: `false`.
  - `is_active`: `true`.
- **Proposed Enhancements:**
  - Provide standard subject preset chips:
    - `[GWA / Overall General Weighted Average]`
    - `[English / Communication Skills]`
    - `[Mathematics]`
    - `[Science]`
  - Setting `field_kind = 'gwa'` should default `label` to `"General Weighted Average (GWA)"` and `code` to `"gwa"`.

---

### Domain 3: Examination Materials & OMR Template Authoring

#### 3.1 New Booklet Dialog (`Components/Setup/NewBookletDialog.svelte`)
- **Current State:**
  - `name`: `""`. Placeholder: `"Entrance assessment"`.
  - `mode`: `'answer_keys_only'`.
  - `templateVersionId`: Auto-selected if only 1 answer sheet exists, else `""`.
- **Proposed Intelligent Defaults:**
  - `name`: Default to `"ICAT Answerkeys ${new Date().getFullYear()}"` (e.g., `"ICAT Answerkeys 2026"`).
  - `mode`: `'answer_keys_only'` (pinned standard).
  - `templateVersionId`: Default to the latest active canonical answer sheet template.

---

#### 3.2 New Answer Sheet Dialog (`Components/Setup/NewAnswerSheetDialog.svelte`)
- **Current State:**
  - `code`: `""`. Placeholder empty.
  - `name`: `""`.
  - `registration_mode`: `'document_bound'` (Standard Paper / Document Boundary).
  - `qr_mode`: `'qr_disabled'`.
  - `requested_page_count`: `1`.
- **Proposed Intelligent Defaults:**
  - `code`: Auto-generate: `AST-${new Date().getFullYear()}-01` (e.g., `AST-2026-01`).
  - `name`: Auto-generate: `"ICAT Answersheet ${new Date().getFullYear()}"` (e.g., `"ICAT Answersheet 2026"`).
  - If `requested_page_count` is changed to `2`, can append page indicator or maintain clean versioning.
  - `registration_mode`: `'document_bound'` (already recommended and default).

---

#### 3.3 Result Sheet Templates (`Setup/ResultSheetTemplates/` & `ResultSheetTemplateEditor.svelte`)
- **Current State:**
  - `paper_size`: `'a4'`.
  - `orientation`: `'portrait'`.
  - `source_kind`: `'builder'`.
  - `logical_unit`: `'full'`.
  - `watermark_text`: `""`.
  - `is_active`: `false`.
- **Proposed Intelligent Defaults:**
  - `paper_size`: In the Philippines, university registrar records frequently use **`letter`** (8.5 $\times$ 11 in) or **`long / legal`** (8.5 $\times$ 13 in / Folio) alongside **`a4`**.  
    Allow institution-wide default paper size configuration (defaulting to `'letter'` or `'a4'`).
  - `watermark_text`: Provide template token shortcuts:  
    `[OFFICIAL RESULT]`, `[CONFIDENTIAL]`, `[COPY FOR REGISTRAR]`, `[DRAFT]`.
  - `name`: Auto-suggest `"Official Admission Examination Result Slip — ${new Date().getFullYear()}"`.

---

### Domain 4: Admission & Applicant Intake Portal

#### 4.1 Public Application Intake Form (`Admission/Apply.svelte`)
- **Current State:**
  - `applicant_type`: `'new'`.
  - `sex`: `""` (unselected).
  - `first_name`, `last_name`, `email`, `phone`, `birthdate`: `""`.
  - `program_preference_1`: `""` (first preference required).
  - `program_preference_2`, `program_preference_3`: `""`.
  - `address_line`, `city`, `province`, `zip_code`: `""`.
  - `terms_accepted`: `false`.
- **Proposed Intelligent Defaults & Ergonomics:**
  - `applicant_type`: `'new'` (already sensible; >90% of applicants are incoming freshmen).
  - `phone`: Auto-prefix with `+63 ` or `09` pattern formatting.
  - Address Selector: Auto-default Region and Province to the institution's host province (e.g., if institution is in Tagudin, Ilocos Sur $\rightarrow$ Region I, Ilocos Sur). Applicants from outside can still change it, but >75% of local applicants save 2 dropdown queries!
  - `terms_accepted`: Must stay `false` for legal/consent validity (explicit click required).
- **Grilling & Alignment Points:**
  - *Sex Options:* Current options are `Female` and `Male` (matching official government DepEd/CHED reporting categories). Is any additional self-identification required?
  - *Program Choices:* Should first-preference filter subsequent choices automatically? (Currently it does: options for preference 2 exclude preference 1; preference 3 excludes 1 and 2).

---

#### 4.2 Philippine Address Selector (`Components/PhilippineAddressSelector.svelte`)
- **Current State:**
  - Starts with completely empty Region, Province, City, Barangay selectors.
  - Requires 4 sequential asynchronous network/JSON lookups before typing street address.
- **Proposed Ergonomic Improvement:**
  - Add optional `defaultRegionCode` and `defaultProvinceCode` props.
  - If provided (e.g., institution home campus province), pre-populate Region and Province on mount, so applicant only chooses City/Municipality and Barangay.
  - Add automatic Postal/Zip Code mapping where the chosen City/Municipality has a standard PSGC postal code.

---

#### 4.3 Applicant Directory & Queue Filters (`Admission/Index.svelte`)
- **Current State:**
  - `filterSearch`: `""`.
  - `filterStatus`: `""` (shows all).
  - `filterCycle`: `""` (shows all).
  - `directAssessmentForm`:
    - `academic_cycle_id`: `""`.
    - `label`: `""`.
    - `date`: `""`.
    - `start_time`: `""`.
- **Proposed Intelligent Defaults:**
  - `filterCycle`: Default to the active admissions cycle.
  - `directAssessmentForm` inside modal:
    - Pre-fill `academic_cycle_id` with active cycle.
    - Pre-fill `date` with today.
    - Pre-fill `start_time` with current time rounded to next 15m.
    - Pre-fill `label` with `"Bypass Batch — ${date} (${count} applicants)"`.

---

#### 4.4 Applicant Exam Self-Scheduling (`Applicant/Schedule.svelte`)
- **Current State:**
  - When slots are open, slots are displayed in chronological order. No slot is pre-selected.
- **Proposed Ergonomic Improvement:**
  - Visually highlight the earliest available slot with high remaining capacity (`"Earliest available session"`).
  - If applicant selects a slot, the confirmation sheet shows full details (Date, Start Time, End Time, Venue/Room, Building, Campus) with one-tap confirmation.

---

### Domain 5: Grading, Scoring & OMR Capture

#### 5.1 Manual Scoring Entry (`Assessment/GradingScoreInput.svelte`)
- **Current State:**
  - `scores`: Form pre-populated with existing scores or empty strings.
  - `idempotencyKey`: Auto-generated UUID.
  - Score inputs have no default value; raw inputs.
- **Proposed Ergonomic Improvements:**
  - In keyboard scoring workflow, allow Tab/Enter navigation down the domain scores list.
  - Add quick action: `[Set to Zero / Absent]` and `[Set to Perfect Raw Score]`.
  - Display domain item bounds prominently: e.g. `Score (0 – 50 items)`.

---

#### 5.2 OMR Live Scanner (`Assessment/Omr/Scanner.svelte`)
- **Current State:**
  - `cameraState`: `'starting'` $\rightarrow$ starts camera stream with `{ ideal: 'environment' }` (rear camera on mobile/tablet).
  - Resolution and auto-snap thresholds are hardcoded in the capture pipeline.
- **Proposed Intelligent Defaults:**
  - Remember camera device selection if multiple cameras exist (e.g., external USB overhead document scanner vs. built-in laptop camera).
  - Audio feedback: Keep gentle audio chime upon successful scan (`sound.play('success')`) to enable heads-down paper scanning.

---

### Domain 6: Guidance Consultation, Triage & Counseling

#### 6.1 Consultation Session Creation (`Consultation/ConsultationSessionCreate.svelte`)
- **Current State:**
  - `academic_cycle_id`: Defaults to `default_cycle_id` if present.
  - `room_id`: `""`.
  - `code`: `""`. Placeholder: `"e.g. CS-2026-AUG-A"`.
  - `scheduled_at`: `""` (`datetime-local` input).
  - `booking_mode`: `'staff_only'`.
- **Proposed Intelligent Defaults:**
  - `academic_cycle_id`: Active cycle.
  - `scheduled_at`: Default to next business morning at `09:00:00` (e.g. tomorrow 09:00, or Monday 09:00 if created Friday/weekend).
  - `code`: Auto-generate: `CS-${cycleCode}-${MMDD}-A` (e.g. `"CS-2026-1002-A"`).
  - `booking_mode`: `'staff_only'` (proper conservative default; staff controls appointments).
  - Quick Duration/Slot Presets: Add buttons for `[30 mins]`, `[45 mins]`, `[60 mins]`.
- **Grilling & Alignment Points:**
  - *Booking Mode Naming:* "Staff-only (Office Assigns)" vs "Open for Student Booking / Reservation".
  - *Venue Selection:* Does consultation occur in Exam Rooms or dedicated Guidance Office Cubicles / Virtual Zoom links?

---

### Domain 7: Admission Support & Analytical Engines

#### 7.1 TabFM Studio & Calibrator (`Setup/AdmissionSupport/TabFmStudio.svelte`)
- **Current State:**
  - Sandbox GWA: `90.0`.
  - Sandbox Strand: `'STEM'`.
  - Aptitude Area Scores: `85` across all domains.
  - RIASEC: Realistic = true, Investigative = true, others false.
- **Evaluation:**
  - The sandbox dials already have sensible starting exemplar values (`90.0 GWA`, `STEM`, `85 scores`) for instant visualization without empty chart states!
- **Proposed Ergonomic Improvement:**
  - Add one-click persona presets:
    - `[High-STEM / Engineering Persona]` (GWA 94, Math 95, Science 95, RI)
    - `[Humanities / Social Sciences Persona]` (GWA 91, English 94, AS)
    - `[Borderline / Triage Persona]` (GWA 82, Aptitudes 75)

---

### Domain 8: Results Release, Credentials & Printing

#### 8.1 Results Printing Queue (`Release/PrintBatch.svelte`)
- **Current State:**
  - `copies`: `1`.
  - `selected`: `new Set()` (empty set).
- **Proposed Intelligent Defaults:**
  - `selected`: When opening a session to print result sheets, default `selected` to **all unprinted released applicants** (`selectedUnprinted`).  
    *Rationale:* A user visiting "Print result sheets" for a session expects to print the pending sheets immediately, not manually check 30–50 individual checkboxes.
  - Provide immediate 1-click toggles:  
    `[Select All Unprinted (${count})]` · `[Select All (${total})]` · `[Deselect All]`.
  - `copies`: `1` (standard).

---

#### 8.2 Official Reports & Analytics Hub (`Reports/Index.svelte`)
- **Current State:**
  - `selectedCycleId`: Defaults to `report.selected_cycle_id`.
  - `activeTab`: `'registrar'` or `'guidance'` based on user permissions.
  - Download format: `'csv'` by default.
- **Proposed Enhancements:**
  - Provide a toggle for export format: `[CSV (Spreadsheet)]` vs `[PDF (Official Print)]`.
  - Default census period to current active semester.

---

### Domain 9: Staff, Personnel & Access Management

#### 9.1 Staff Creation (`Staff/Personnel/Create.svelte`)
- **Current State:**
  - `name`: `""`.
  - `email`: `""`.
  - `office`: `default_office` (defaults to `'hr'`).
  - `account_type`: `'permanent'`.
  - `roles`: `[]`.
- **Proposed Intelligent Defaults:**
  - `office`: If logged-in user belongs to Guidance, default office to `'guidance'`. If Registrar, default to `'registrar'`.
  - `account_type`: `'permanent'`.
  - Email auto-completion: If user types `"juan.delacruz"`, offer domain suffix chip (e.g. `"@university.edu.ph"`).

---

### Domain 10: Ingestion & Data Import

#### 10.1 Universal Import Engine (`Import/Index.svelte` & `ContextualImportModal.svelte`)
- **Current State:**
  - `preset`: `'all_in_one'`.
  - Auto-analyzes file columns upon file drop.
- **Proposed Ergonomic Defaults:**
  - If imported from Admissions page (`importType="applicants_only"`), lock preset to `'applicants_only'` and pre-select active academic cycle.
  - If imported from Grading page, lock preset to `'scores_only'` and pre-select the active exam session.
  - Conflict resolution policy: Default to `'skip_existing'` (safest; does not overwrite existing records without explicit override).

---

## 3. Top-Priority "Quick Wins" Summary Table

| Domain / Feature | Specific Field | Current Default | Proposed Intelligent Default | User Impact |
|---|---|---|---|---|
| **Direct Assessment** (`DirectAssessment/Create.svelte`) | `date` | `""` | `Today (YYYY-MM-DD)` | Eliminates manual date picking for walk-ins |
| **Direct Assessment** (`DirectAssessment/Create.svelte`) | `start_time` | `""` | `Now (rounded to current/next 15m)` | One-click immediate start |
| **Direct Assessment** (`DirectAssessment/Create.svelte`) | `end_time` | `""` | `start_time + 60 minutes` | Prevents invalid session ranges |
| **Direct Assessment** (`DirectAssessment/Create.svelte`) | `label` | `""` | `"Walk-in Assessment — {Date} {Time}"` | Clear descriptive audit record |
| **Admission Bypass** (`Admission/Index.svelte` Dialog) | `academic_cycle_id` | `""` | Active Academic Cycle ID | Prevents cycle mismatch errors |
| **Admission Bypass** (`Admission/Index.svelte` Dialog) | `date`, `start_time` | `""`, `""` | `Today`, `Now` | Instant registration for walk-in applicants |
| **Exam Session** (`Examination/Create.svelte`) | `code` | `""` | `EX-{Cycle}-{Date}-{Room}` | Standardizes institutional session naming |
| **Exam Session** (`Examination/Create.svelte`) | `date`, `start_time`, `end_time` | `""`, `""`, `""` | `Tomorrow`, `08:00`, `10:00` | Instant scheduling template |
| **Exam Index** (`Examination/Index.svelte`) | `filterCycleId` | `""` | Active Academic Cycle ID | Filters out stale historical sessions |
| **Exam Bulk Cancel** (`Examination/Index.svelte`) | `cancelReason` | `""` | Presets: Typhoon, Holiday, Maintenance | Saves typing during emergency campus suspensions |
| **Cycles** (`Setup/Cycles/Create.svelte`) | `school_year` | `""` | Calculated next cycle (e.g. `2027-2028`) | Prevents cycle format typos |
| **Cycles** (`Setup/Cycles/Create.svelte`) | `application_start_date` / `end_date` | `""`, `""` | `Today`, `Today + 60 days` | Sets realistic intake window |
| **Rooms** (`Setup/Rooms/RoomForm.svelte`) | `capacity` | `30` (static) | `30` for Room, `150` for Assembly Venue | Adapts to space kind |
| **Seating Grids** (`SeatingArrangementForm.svelte`) | `name` | `""` | `"{Rows}×{Cols} Grid ({Capacity} Seats)"` | Auto-names layout mathematically |
| **Document Requirements** (`Setup/Requirements.svelte`) | Requirements list | Empty | "Load Standard CHED Requirements" preset | One-click university foundation setup |
| **Results Printing** (`Release/PrintBatch.svelte`) | `selected` | Empty Set (`[]`) | All Unprinted Released Applicants | Instant 1-click batch printing |
| **Applicant Intake** (`Admission/Apply.svelte`) | Region / Province | Empty | Institution's host Province & Region | Saves 2 sequential dropdown lookups for local applicants |
| **Consultation** (`ConsultationSessionCreate.svelte`) | `scheduled_at` | `""` | Next business morning at `09:00` | Clean morning office slot |

---

## 4. Alignment & Terminology Grilling Agenda

Before implementing these defaults in code, the following architectural and terminology choices are prepared for review and alignment:

1. **Direct Assessment vs. Walk-in Bypass:**  
   - *Question:* Should this feature consistently be named **"Direct Assessment"** across all buttons, page headers, breadcrumbs, and audit logs, or is **"Walk-in Assessment"** preferred by the frontline staff?
2. **Default Session Durations:**  
   - Standard Examination Session: **120 minutes (2 hours)**.  
   - Direct Walk-in Assessment: **60 minutes (1 hour)**.  
   - Guidance Consultation Session: **45 minutes**.  
   - *Question:* Are these durations the exact institutional standards?
3. **Session Code Format Rules:**  
   - Proposed syntax: `EX-{ACADEMIC_YEAR}-{DATE}-{ROOM_CODE}-{AM/PM}` (e.g. `EX-2026-1002-RM101-AM`).  
   - *Question:* Does the institution prefer simple alphanumeric sequence numbers (e.g., `SES-001`, `SES-002`) or date-coded tags?
4. **Philippine Address Pre-Selection Policy:**  
   - Pre-filling the host university's Region/Province saves time for the majority of applicants.  
   - *Question:* Should this be configured in an `institution_settings` table (e.g., `default_region`, `default_province`) rather than hardcoded?
5. **Print Batch Selection Behavior:**  
   - Should entering the Print Batch screen automatically pre-select all unprinted candidates, or should it require one explicit tap on a prominent `"Select All Unprinted"` button?

---

## 5. Confirmed Decisions & Target Implementation Specifications

*Recorded and locked during the alignment session (2026-10-01):*

| Area / Feature | Confirmed Standard | Concrete Implementation Specification |
|---|---|---|
| **Exam Session Code** | `Batch-01`, `Batch-02`, ... | Sequential batch sequence per active academic cycle. Auto-suggests the next number in sequence (e.g. `Batch-01`, `Batch-02`). |
| **Direct Assessment Label** | `Walk-in Batch 1`, `Walk-in Batch 2`, ... | Auto-suggests `Walk-in Batch {N}` where `{N}` is auto-incremented based on existing direct assessment sessions for that cycle. |
| **Exam Session Duration** | `90 Minutes` (1.5 Hours) | When `start_time` is selected (e.g., `08:00`), `end_time` defaults to `start_time + 90m` (`09:30`). |
| **Direct Assessment Duration** | `60 Minutes` (1 Hour) | Default `start_time` = current time (rounded to next 5/15 min); default `end_time` = `start_time + 60m`. |
| **Consultation Duration** | `30 Minutes` | Consultation slots default to 30-minute intervals (e.g., `09:00 - 09:30`). |
| **Bulk Cancel Reasons** | 4 Presets + Custom Box | Modal displays 4 quick-select chips: `[Weather / Typhoon Suspension]`, `[Holiday Declaration]`, `[Venue / Room Maintenance]`, `[Administrative Rescheduling]`, with an optional free-text box for specific notes. |
| **Print Batch Initial State** | Auto-select All Unprinted | On page mount, `selected` Set automatically populates with all released applicants whose `printed === false`. |
| **Result Sheet Paper Size** | Long / Folio (`8.5 × 13 in`) | Default paper size in Result Sheet Template Editor is set to standard Philippine long bond paper (`long_folio` / `8.5x13`). |
| **Philippine Address Selector** | Pre-fill Host Region & Province | Region and Province pre-populate with the institution's home province (e.g. Region I, Ilocos Sur), allowing local applicants to immediately select City/Municipality and Barangay. |
| **Room Capacity & Grid** | `30 Desks` (5 Rows × 6 Columns) | Exam Room capacity defaults to `30`. Seating arrangement defaults to `rows: 5`, `columns: 6` (`5×6 Grid · 30 Seats · Checkerboard A/B`). |
| **Admissions Window** | `60 Days` (2 Months) | Academic cycle start date defaults to `today`, end date defaults to `today + 60 days`. |
| **Document Requirements** | Manual UI / Database Seeder | Keep UI entry clean without pre-built button clutter; standard institutional requirements are populated via database seeds. |
| **Booklet Default Title** | `ICAT Answerkeys {Year}` | When creating a new Booklet/Key, the title pre-fills with `ICAT Answerkeys {CurrentYear}` (e.g. `ICAT Answerkeys 2026`). |
| **Answer Sheet Title** | `ICAT Answersheet {Year}` | When creating a new Answer Sheet template, the title pre-fills with `ICAT Answersheet {CurrentYear}` (e.g. `ICAT Answersheet 2026`). |
| **Scoring Non-Attendee Policy** | Reschedule Pool (No raw 0) | Do NOT add zero/absent button in manual scoring form; unassigned/absent candidates return to the ready-for-scheduling pool per domain contract. |
| **Program Choices** | 1st Required, 2nd & 3rd Optional | First preference is strictly mandatory; second and third preferences remain optional alternative fallback pathways. |
| **Staff Creation Office** | Inherit Creator's Office | Default office matches the creating staff member's department (`guidance` $\rightarrow$ `guidance`, `registrar` $\rightarrow$ `registrar`). |
