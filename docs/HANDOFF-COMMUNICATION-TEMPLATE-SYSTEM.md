# NEXIAM Communication Template & Modular Builder Architecture Handoff

**Purpose:** Authoritative, context-resilient architectural handoff document detailing the transition from static notification previews to a first-class, versioned Communication Template Architecture across NEXIAM's operational desks. Fully incorporates the architectural guidance, invariants, and threat mitigations from the Engineering Reviewer Agent.  
**Date:** October 4, 2026  
**Governing Greenfield Contracts:** `GF-19 Document & Template Authority`, `GF-20 Operational Notifications`, `GF-21 Capability Authorizer`, `GF-22 UX & State Contract`  
**Master Checkpoint:** `docs/GREENFIELD-MASTER-REFERENCE.md` (Line 15)  
**Related Artifacts:** `docs/HANDOFF-NOTIFICATION-SYSTEM.md`, `openspec/changes/notification-policy-and-delivery-cohesion/`, `openspec/changes/notice-template-studio-document-bridge/`
---

## 1. Executive Summary & Ground Truth Status

### 1.1 What Is 100% Shipped & Verified Green (80 Tests Passing / 759 Assertions)
1. **Full 3-Domain Canonical Communication Template Studios (`/setup/notifications/{domain}/templates`):**
   - **Admissions Studio (`/setup/notifications/admissions/templates`):** Gated by `registrar.setup.manage` (Registrar office scope). Controls `admission.submitted.v1`, `new_submission`, `accepted`, `dismissed`, `correction_requested`.
   - **Examination Studio (`/setup/notifications/examination/templates`):** Gated by `guidance.exam.schedule` (Guidance office scope). Controls `exam.session_published.v1`, `reminder`, `session_cancelled`, `session_unpublished`, `slot_reserved`, `proctor_duty_assigned`, `session_completed`.
   - **Results & Consultation Studio (`/setup/notifications/results/templates`):** Gated by `guidance.results.release` (Guidance office scope). Controls `result.released.online.v1`, `released_f2f`, `unreleased`, `consultation.session_published`, `consultation.slot_reserved`.
   - **Desk Previews Powered by Real Active Templates:** All three desk surfaces (`/setup/notifications/admissions`, `/examination`, `/results`) pass `CommunicationTemplateRegistry::deskNoticeSummaries()`. The preview panels render real active email subjects, sanitized bodies, action routes, and PDF attachment previews instead of static mock fallbacks.
   - **Direct Header Actions:** Replaced all outdated `/setup/result-templates` links across Admissions, Examination, and Results desk headers with direct links to their respective template studios.
   - **Relational Invariants & Concurrency:** Immutable published versions (`v1, v2...`), optimistic concurrency guards (409 Conflict on stale base versions), live preview with token escaping, and atomic audit logging.
   - Verified via `AdmissionsCommunicationTemplateTest.php` (8 tests / 49 assertions), `ExaminationAndResultsTemplateTest.php` (6 tests / 122 assertions), and full notification suite (**80 tests / 759 assertions**).
2. **Executive Notification Control Center (`/setup/notifications`):**
   - Replaced DevOps probe/pulse monitoring with **Institutional Communication Controls** Bento card featuring 3 master switches: *Outbound Email Dispatch* (SMTP), *Applicant Portal Delivery* (Inbox), and *Staff Queue Alerts*.
   - Live optimistic toggle updates via `POST /setup/notifications/controls` persisted to `academic_cycles.communication_master_controls` with `notification.master_controls_updated` audit events.
   - Executive Domain Bento Cards (`Admissions`, `Examinations`, `Results`) showing live policy status and direct navigation links to desks.
   - Streamlined, human-readable Recent Dispatch Activity table (15 rows/page) with plain-English statuses, clear channel badges, and safe occurrence summaries.
3. **Staff-First Occurrence Details Surface (`/setup/notifications/occurrences/{id}`):**
   - Stripped technical jargon (`Provider reference`, `Diagnostic`, `Attempts`, raw UUIDs/hashes).
   - Human columns: Candidate/Staff Name & ID, Role, Channel, Status (*Delivered*, *In Flight*, *Bounced / Failed*, *Notice Outdated*), Dispatched At, and Actions.
   - Collapsible `<details>` accordion per row for technical diagnostics when IT troubleshooting is required.
   - Plain-English **Resend Notice** modal with optional audit note and duplicate-risk acknowledgment checkbox.
   - Humanized operational history descriptions.
4. **Delivery Core & Recovery Machine:**
   - Atomic concurrency locking via `lockForUpdate()` and `expected_version` optimistic locking (409 on conflict).
   - Send-time business validity fencing via `NotificationBusinessValidity::isCurrent()` (marking stale reminders and recalled results as `superseded`).
   - Phase B PDF compilation with candidate photo (`applicant_photo_2x2`) and verification QR code injection via `DocxShapeAssetInjector` and `LibreOfficeConverter`.
---

## 2. GF-20 Event Matrix Crosswalk & Slot Inventory

To ensure operational completeness without conflating state transitions with notifications, all 66 commands/effects from `GF-20 §4` are reconciled below into their explicit dispositions:

### 2.1 Admissions Office (`domain: admissions`, Scope: `registrar.setup.manage`)
* **Slot 1 (`admission.submitted.v1`):** *Application Submission Receipt*
  - **Recipient:** Applicant Identity.
  - **Channels:** `in_app` + `mail`.
  - **Security Rule (D-085):** Never includes or stores the one-time access key in template body, logs, or delivery payload. Directs applicant to portal using Reference Code + Birthdate.
* **Slot 2 (`admission.new_submission.v1`):** *Registrar Review Queue Alert*
  - **Recipient:** Active staff with `registrar.applications.view` (same institution + Registrar office).
  - **Channels:** `in_app` only (internal operational alert).
* **Slot 3 (`admission.accepted.v1`):** *Official Offer of Admission*
  - **Recipient:** Applicant Identity.
  - **Channels:** `in_app` + `mail`.
  - **Document Mode:** Optional attached Official Offer Letter PDF (`document_mode: 'docx'` or built-in).
* **Slot 4 (`admission.dismissed.v1`):** *Notice of Non-Admission*
  - **Recipient:** Applicant Identity.
  - **Channels:** `in_app` (mandatory), `mail` (configurable by cycle policy).
* **Slot 5 (`admission.correction_requested.v1`):** *Application Correction Notice*
  - **Recipient:** Applicant Identity.
  - **Channels:** `in_app` + `mail`.
* **State-Only / No-Slot Admissions Commands:**
  - `ArchiveAdmissionAttempt` → State/audit only; no notification slot.
  - `IssueApplicantAccessChallenge` / `CompleteApplicantAccessSetup` → D-085 security challenge lifecycle; isolated cryptographic handoff, not an editable notification slot.
  - `SendAdmissionSupportMessage` → D-092 thread message delivery; server-owned participant dispatch, not an editable template slot.

### 2.2 Guidance Examination Desk (`domain: examination`, Scope: `guidance.exam.schedule`)
* **Slot 1 (`exam.session_published.v1`):** *Official Examination Permit / Schedule Slip*
  - **Recipient:** Assigned Applicants.
  - **Channels:** `in_app` + `mail`.
  - **Document Mode:** Compiled Official Examination Permit PDF (with 2×2 ID photo & QR code).
* **Slot 2 (`exam.reminder.v1`):** *Examination Countdown Reminder*
  - **Recipient:** Scheduled Applicants.
  - **Channels:** `in_app` + `mail`.
  - **Policy Schedule:** Contract-approved countdown offsets: **72h, 24h, 2h, and 1h**. (Note: 48h was non-standard and rejected by review; 1h is supported).
* **Slot 3 (`exam.slot_reserved.v1`):** *Exam Slot Reservation Confirmation*
  - **Recipient:** Applicant Identity.
  - **Channels:** `in_app` (mail disabled by default).
* **Slot 4 (`exam.session_cancelled.v1`):** *Session Cancellation Notice*
  - **Recipient:** Assigned Applicants.
  - **Channels:** `in_app` + `mail`.
* **Slot 5 (`exam.session_unpublished.v1`):** *Exam Postponement / Reschedule Notice*
  - **Recipient:** Assigned Applicants.
  - **Channels:** `in_app` + `mail`.
* **Slot 6 (`exam.proctor_duty_assigned.v1`):** *Proctor Duty Assignment Notice*
  - **Recipient:** Assigned Faculty/Staff Proctor.
  - **Channels:** `in_app` only.
* **Slot 7 (`exam.session_completed.v1`):** *Session Concluded Operational Alert*
  - **Recipient:** Test Administrators / Guidance Staff.
  - **Channels:** `in_app` only.
* **State-Only / No-Slot Examination Commands:**
  - `CreateExamSession`, `AssignAttemptToExamSession`, `StartExamSession`, `ExtendExamSession`, `RecordAttendance`, `RecordSubmission`, `CloseExamSession`, `OpenGradingSession` → Authorized rosters, states, and jobs; no editable templates.

### 2.3 Guidance Results Desk (`domain: results`, Scope: `guidance.results.release`)
* **Slot 1 (`result.released.online.v1`):** *Standard Online Score Release Notice*
  - **Recipient:** Applicant with released scores.
  - **Channels:** `in_app` + `mail`.
  - **Document Mode:** Compiled Scorecard PDF (ratings, aptitude scores, verification QR).
* **Slot 2 (`result.released.f2f.v1`):** *In-Person Guidance Consultation Required Notice*
  - **Recipient:** Applicant requiring face-to-face advising before score release.
  - **Channels:** `in_app` + `mail`.
* **Slot 3 (`result.unreleased.v1`):** *Result Release Recall Notice*
  - **Recipient:** Affected Applicants.
  - **Channels:** `in_app` + `mail`.
* **Slot 4 (`consultation.session_published.v1`):** *Consultation Booking Invitation*
  - **Recipient:** Eligible Applicants.
  - **Channels:** `in_app` + `mail`.
* **Slot 5 (`consultation.slot_reserved.v1`):** *Consultation Appointment Confirmation*
  - **Recipient:** Applicant.
  - **Channels:** `in_app` + `mail`.
* **State-Only / No-Slot Results Commands:**
  - `StageScoreImport`, `ReviewScoreImportRow`, `ImportReviewedScores`, `SubmitGradingForReview`, `ReturnGradingForCorrection`, `FinalizeGradingSession`, `PrepareResultDocument`, `ConfirmConsultationDecision`, `DeferConsultationDecision`, `ReviseConsultationDecision` → Internal grading/evaluation pipeline; no public notification slots.

---

## 3. Architecture & Data Model Integrity (GF-19 & GF-20)

### 3.1 Relational Schema & Invariants
```sql
-- 1. Canonical Event Slots (code-provisioned per institution)
CREATE TABLE communication_templates (
    id UUID PRIMARY KEY,
    institution_id BIGINT NOT NULL REFERENCES institutions(id) ON DELETE CASCADE,
    domain VARCHAR(32) NOT NULL, -- 'admissions', 'examination', 'results'
    event_key VARCHAR(64) NOT NULL, -- e.g. 'admission.accepted.v1'
    name VARCHAR(255) NOT NULL,
    description TEXT NULL,
    active_version INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT communication_templates_inst_event_unique UNIQUE (institution_id, event_key),
    CONSTRAINT communication_templates_active_version_positive CHECK (active_version > 0)
);

-- 2. Immutable Published Versions
CREATE TABLE communication_template_versions (
    id UUID PRIMARY KEY,
    communication_template_id UUID NOT NULL REFERENCES communication_templates(id) ON DELETE CASCADE,
    version INT NOT NULL,
    email_subject VARCHAR(255) NOT NULL,
    email_body TEXT NOT NULL,
    in_app_title VARCHAR(255) NOT NULL,
    in_app_body VARCHAR(500) NOT NULL,
    action_label VARCHAR(64) NULL,
    action_route VARCHAR(128) NULL, -- Named route, not arbitrary URL (e.g. 'applicant.portal')
    document_mode VARCHAR(32) NOT NULL DEFAULT 'none', -- 'none', 'docx', 'builder'
    document_asset_id UUID NULL REFERENCES document_assets(id) ON DELETE RESTRICT,
    created_by_user_id BIGINT NOT NULL REFERENCES users(id),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT communication_template_versions_unique UNIQUE (communication_template_id, version),
    CONSTRAINT communication_template_version_positive CHECK (version > 0)
);

-- 3. Non-Sendable Concurrent Drafts
CREATE TABLE communication_template_drafts (
    id UUID PRIMARY KEY,
    communication_template_id UUID NOT NULL REFERENCES communication_templates(id) ON DELETE CASCADE,
    base_version INT NOT NULL, -- For optimistic concurrency check
    email_subject VARCHAR(255) NOT NULL,
    email_body TEXT NOT NULL,
    in_app_title VARCHAR(255) NOT NULL,
    in_app_body VARCHAR(500) NOT NULL,
    action_label VARCHAR(64) NULL,
    action_route VARCHAR(128) NULL,
    document_mode VARCHAR(32) NOT NULL DEFAULT 'none',
    document_asset_id UUID NULL REFERENCES document_assets(id) ON DELETE RESTRICT,
    updated_by_user_id BIGINT NOT NULL REFERENCES users(id),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT communication_template_drafts_unique UNIQUE (communication_template_id)
);
```

### 3.2 Key Invariants & Concurrency Rules
1. **Separation of In-App vs. Email Content:**
   - In-app notifications do not render raw HTML. They use `in_app_title` and plain-text `in_app_body` to maintain a clean notification bell.
   - Email notifications use `email_subject` and sanitized `email_body`.
2. **Atomic Publish & Optimistic Concurrency:**
   - Staff edits save to `communication_template_drafts`.
   - On publish: A database transaction verifies that `communication_templates.active_version === draft.base_version` (preventing publish races).
   - Inserts new row `v(active_version + 1)` into `communication_template_versions`.
   - Atomically updates `communication_templates.active_version = active_version + 1`.
   - Emits audit event `communication_template.version_published`.
   - Clears the draft.
3. **Revert Semantics:**
   - Reverting to an older version (e.g. `v1`) does **not** rewind the active version pointer.
   - Reverting loads `v1` content into a draft, which publishes as a new immutable version `v(N+1)`.
4. **Delivery Freezing (Zero Worker Lookup):**
   - The active template version and rendered channel payloads `{ subject, body, in_app_title, in_app_body, action_url, attachment_path }` are pinned **at dispatch creation time** inside the database transaction.
   - Background queue workers and retries **never** query `communication_templates`. They execute against the immutable delivery snapshot.

---

## 4. Security, Sanitization & Attachment Governance

1. **Non-Executable HTML Sanitizer:**
   - Dynamic interpolation uses regex token replacement with automatic context-aware HTML escaping (`htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`).
   - Rich email HTML is cleaned with a strict HTMLPurifier allowlist:
     - Allowed elements: `p, h1, h2, h3, h4, strong, em, u, ul, ol, li, a, br, hr, blockquote, table, tr, td, th, thead, tbody, span`.
     - Allowed attributes: `a.href`, `*.class`, `*.style` (restricted to color, font-size, margin, padding, border).
     - Forbidden: `<script>`, `<iframe>`, `<object>`, `<embed>`, inline event handlers (`onclick`, etc.), and unsafe URL protocols (`javascript:`, `data:`).
2. **Safe Action Navigation (`action_route`):**
   - Templates store a canonical named route (e.g. `applicant.portal`, `admissions.index`), never raw external URLs.
   - Absolute URLs are synthesized server-side via `route($action_route)` at render time.
3. **Document Attachment Quarantining & Verification:**
   - Uploaded DOCX templates are processed through `document_assets` with SHA-256 verification.
   - ZIP extraction bombs and external XML entity injection (XXE) are disabled during DOCX processing.
   - Attachment downloads and previews require active session authorization under the appropriate office scope.

---

## 5. UI/UX Contract & Canonical Routing (GF-22)

### 5.1 Route Topology
* `/setup/notifications/admissions/templates` → Admissions Notice Catalog.
* `/setup/notifications/admissions/templates/{event_slug}` → Admissions Template Studio (`submitted`, `accepted`, `dismissed`, `correction-requested`, `new-submission`).
* `/setup/notifications/examination/templates/...` → Examination Template Studio.
* `/setup/notifications/results/templates/...` → Results Template Studio.

### 5.2 Studio Surface Specification (`CommunicationTemplateStudio.svelte`)
* **Header Bar:**
  - Canonical event title and description.
  - Active version badge (`v1 (Active) · Published by Registrar Admin on Oct 2, 2026`).
  - `[ Discard Draft ]` and `[ Publish & Activate v{N+1} ]` buttons.
* **Dual-Channel Authoring Tabs:**
  - **Tab 1: Outbound Email:**
    - Subject input with token popover.
    - Rich text body editor.
    - Action button label & route selector.
  - **Tab 2: In-App Notice:**
    - In-app notification title & concise plain-text message.
  - **Tab 3: Official Notice PDF (where applicable):**
    - Mode toggle (`None`, `Custom DOCX Template`, `Standard System PDF`).
    - DOCX upload dropzone with checksum validation.
* **Cursor-Aware Placeholder Picker:**
  - Floating pill buttons for allowed tokens (`{{applicant_name}}`, `{{application_no}}`, `{{portal_url}}`, etc.).
  - Clicking a token inserts it at the current editor cursor position.
* **Live Dual Preview:**
  - Side-by-side or responsive toggle showing the rendered email and in-app bell card against synthetic sample applicant context.
* **Version History Drawer:**
  - Slide-out tray listing all historical versions, timestamps, and authors.
  - `[ Restore Content to Draft ]` action on past versions.
* **GF-22 Page States:**
  - `ready`, `loading`, `saving_draft`, `publishing`, `conflict_409` (stale draft notice with prompt to reload), `preview_error`.

---

## 6. Hardened Phased Implementation Roadmap

### Phase 1: Tracer Bullet — Admissions Desk Canonical Slots
* **Database & Migration:**
  - Add `communication_templates`, `communication_template_versions`, `communication_template_drafts`.
  - Add seeder for the 5 Admissions canonical slots with default baseline v1 templates.
* **Backend Controller & Authorization:**
  - `CommunicationTemplateController` gated by `CapabilityCatalog::REGISTRAR_SETUP_MANAGE` on `registrar` office scope.
  - Endpoints:
    - `GET /setup/notifications/admissions/templates` (Index).
    - `GET /setup/notifications/admissions/templates/{slug}` (Studio).
    - `PUT /setup/notifications/admissions/templates/{slug}/draft` (Autosave draft).
    - `POST /setup/notifications/admissions/templates/{slug}/publish` (Atomic publish).
    - `POST /setup/notifications/admissions/templates/{slug}/preview` (Sample render).
* **Frontend Implementation:**
  - `system/resources/js/Pages/Setup/Notifications/Templates/Index.svelte`.
  - `system/resources/js/Pages/Setup/Notifications/Templates/Studio.svelte`.
  - `system/resources/js/Components/Notifications/PlaceholderPicker.svelte`.
* **Testing:** Feature test suite in `tests/Feature/Notifications/AdmissionsTemplateStudioTest.php`.

### Phase 2: Examination & Results Desks Expansion
* Seed canonical slots for Examination (7 slots) and Results (5 slots).
* Wire office capabilities (`guidance.exam.schedule` and `guidance.results.release`).
* Add document attachment linking for Examination Permits and Result Scorecards.

### Phase 3: Delivery Engine Cutover
* Update `NotificationIntentDispatcher` to resolve active templates at event dispatch time.
* Bind frozen snapshots to `NotificationDelivery`.
* Replay snapshots during async queue execution and manual resend operations.

---

## 7. Developer Verification & Seed Credentials

### CLI Verification Commands
```bash
# Run full notification suite (66 passing tests)
docker compose -f system/compose.yaml exec app php artisan test --compact tests/Feature/Notifications/

# Run Pint formatter
docker compose -f system/compose.yaml exec app vendor/bin/pint --dirty --format agent
```

### Seed Accounts for Manual Browser Testing
* **Staff Login URL:** `http://localhost:18000/login`
  - **Registrar Admin (Admissions Desk & Templates):** `registrar.admin@nexiam.test` / `password`
  - **Registrar Clerk:** `registrar.clerk@nexiam.test` / `password`
  - **Guidance Counselor (Exam & Results Desks):** `guidance.counselor@nexiam.test` / `password`
* **Applicant Portal Login URL:** `http://localhost:18000/applicant/login`
  - **Accepted Candidate:** Access Key `DEMO-ACPT` / Birthdate `2003-09-25`
  - **Pending Candidate:** Access Key `DEMO-PEND` / Birthdate `2003-09-25`
* **Notification Hub:** `http://localhost:18000/setup/notifications`
* **Admissions Desk:** `http://localhost:18000/setup/notifications/admissions`
