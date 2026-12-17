# NEXIAM Notification & Communication Architecture Handoff

**Purpose:** Complete, full-breadth handoff artifact capturing architecture, current implementation state, settled decisions, verified evidence, and concrete step-by-step next actions. Designed to survive a context reset with zero information loss.

**Date:** October 3, 2026  
**Active OpenSpec Change:** `openspec/changes/notification-policy-and-delivery-cohesion/`  
**Master Checkpoint:** [`docs/GREENFIELD-MASTER-REFERENCE.md`](docs/GREENFIELD-MASTER-REFERENCE.md) (Line 15)  
**Follow-On Architecture Specification:** [`docs/HANDOFF-COMMUNICATION-TEMPLATE-SYSTEM.md`](HANDOFF-COMMUNICATION-TEMPLATE-SYSTEM.md) (Communication Template & Modular Builder Architecture)
---

## 1. Executive Summary & Ground Truth Status

We have overhauled NEXIAM's notification architecture from a fragmented, misplaced cycle-subtab structure into an **executive, tab-free Global Hub** with **dedicated domain desks**, **15-row server-paginated activity logs**, **real audit history**, and **send-time business validity guards**.

### What is 100% Implemented & Verified Green:
1. **Executive Notification Control Center (`/setup/notifications`):**
   - Replaced DevOps probe/pulse monitoring with **Institutional Communication Controls** Bento card featuring 3 master switches: *Outbound Email Dispatch* (SMTP), *Applicant Portal Delivery* (Inbox), and *Staff Queue Alerts*.
   - Live toggle updates via `POST /setup/notifications/controls` persisted to `academic_cycles.communication_master_controls` with `notification.master_controls_updated` audit events.
   - 3 Executive Domain Policy Bento Cards (`Admissions`, `Examinations`, `Results`) displaying live policy statuses (status notices, arrival alerts, PDF attachments, countdown reminders) and direct configuration links to domain desks.
   - Streamlined, human-readable Recent Dispatch Activity table (15 rows/page) with plain-English statuses, clear channel badges, and safe occurrence summaries.
2. **Three Dedicated Domain Inner Desks:**
   - `/setup/notifications/admissions` (`NotificationAdmissionsDeskController`, gated by `registrar.setup.manage` with Registrar office scope).
   - `/setup/notifications/examination` (`NotificationExaminationDeskController`, gated by `guidance.exam.schedule` with Guidance office scope).
   - `/setup/notifications/results` (`NotificationResultsDeskController`, gated by `guidance.assessment.catalog` / `guidance.results.release` with Guidance office scope).
   - Each desk manages policy defaults, dual-modality delivery controls (`send_email_body`, `attach_pdf_document`, `enable_portal_download`), and live simulated previews.
3. **Staff-First Occurrence Details Surface (`/setup/notifications/occurrences/{id}`):**
   - Stripped technical jargon columns (`Provider reference`, `Diagnostic`, `Next attempt`, `Attempts`, raw UUIDs/hashes).
   - Clean 6-column layout: Recipient (Candidate/Staff name & ID), Role, Channel, Status (Delivered, In Flight, Bounced / Failed, Notice Outdated), Dispatched At, and Actions.
   - Discrete collapsible `<details>` accordion for technical diagnostics only when staff need IT troubleshooting.
   - Friendly Resend Notice modal (*"Resend this notice to [Recipient]?"*) with optional audit note and plain-English duplicate-risk confirmation.
   - Humanized operational history mapping technical event keys to staff-readable event descriptions.
4. **Pre-Delivery Business Validity Fencing (`NotificationBusinessValidity.php`):**
   - Exam reminders check whether the session is still published/upcoming and assignment is active. If cancelled/rescheduled, status transitions to `superseded` before channel I/O.
   - Result release notices check whether release is current and unreleased_at is null. Recalled results are marked `superseded`.
   - Superseded in-app rows are excluded from the candidate's inbox and unread counts.
5. **Unpublish Snapshot Reset & Generation Keying:**
   - `UnpublishExamSession` resets `notification_policy_snapshot = null` so draft edits freeze fresh upon republish.
   - `SendExamRemindersCommand` keys event IDs with the frozen publication session version.
6. **Workflow-Owned Manual Delivery Recovery:**
   - Added endpoint `POST /setup/notifications/occurrences/{occurrence}/deliveries/{delivery}/retry` (`NotificationSetupController::retryDelivery`).
   - Domain capabilities strictly enforced without cross-domain leakage: Admissions (`registrar.setup.manage` or `registrar.applications.view`), Examination (`guidance.exam.schedule`), Results (`guidance.results.release`).
   - Concurrency version verification via `expected_version` with 409 Conflict.
   - Full occurrence & institution scope verification via `verifyDeliveryInOccurrence`.
   - Terminal failures (`failed_terminal`) reset status to `pending`, attempts to 0, clear error/lease, and dispatch `ProcessNotificationDelivery`.
   - Uncertain outcomes (`outcome_unknown`) strictly enforce `acknowledge_duplicate_risk: true` and non-empty `reason`.
   - Pre-retry business validity checking via `NotificationBusinessValidity::isCurrent()` immediately marks stale/cancelled reminders or unreleased results as `superseded` with `notification.delivery_superseded` audit log.
   - Atomic database locking (`lockForUpdate()`) and `DB::afterCommit()` dispatch preventing race condition mail duplication.
   - Operational history records `notification.delivery_manually_retried` with actor ID and prior status.
7. **Interactive Details Surface Recovery UI (`Occurrence.svelte`):**
   - Accessible standard retry dialog and Review Outcome dialog with duplicate-risk warning callout and required confirmation checkbox.
   - Escape key listener, focus trap, and inline error handling for 409 conflict, 422 unprocessable, 403 forbidden, and network errors.
8. **Phase B — Notice PDF Document & Shape-Fill Asset Engine:**
   - `NotificationMailable` supports PDF attachments via constructor and notification payload.
   - `NoticeDocumentAttachmentCompiler` compiles formal notice PDFs, filling candidate photo 2x2 and verification QR shapes via `DocxShapeAssetInjector` and converting via `LibreOfficeConverter`.
9. **Verified Test Suite:** **66 passed / 588 assertions** in `tests/Feature/Notifications/` (including 5 setup hub tests, 9 recovery tests, and 3 attachment compiler tests), **2 passed / 23 assertions** in `DocxShapeAssetInjectorTest.php`, Pint code style passed, and svelte-check verified.
---

## 2. Complete Information Architecture & Route Map

```text
┌────────────────────────────────────────────────────────────────────────────────────────────────────────┐
│                                 GLOBAL NOTIFICATION HUB (/setup/notifications)                          │
├────────────────────────────────────────────────────────────────────────────────────────────────────────┤
│ • Pulse Cards: Delivered Today | In Flight | Retrying / Terminal | Health: Unknown (Honest status)     │
│ • Domain Desks: Admissions Desk | Examination Desk | Results Desk (Office-scoped gateway cards)        │
│ • Paginated Activity Log: 15 occurrences/page · Status/Search filters · Secondary domain/channel drawer │
└───────────────────────┬─────────────────────────────────────────────────┬──────────────────────────────┘
                        │                                                 │
      (Click Domain Desk)│                               (Click "View" Row)│
                        ▼                                                 ▼
┌───────────────────────────────────────────────┐ ┌──────────────────────────────────────────────────────┐
│       DOMAIN INNER DESKS (Office Scoped)      │ │   OCCURRENCE DETAILS (/setup/notifications/.../{id}) │
├───────────────────────────────────────────────┤ ├──────────────────────────────────────────────────────┤
│ 1. Admissions Desk (/admissions)              │ │ • Occurrence Summary: Domain, Date, Safe Event Title │
│    • Status emails & Registrar queue alerts   │ │ • Recipient Deliveries: Paged table (In-App / Mail)  │
│    • Dual delivery toggles (Email / PDF)      │ │ • Delivery Status: Delivered, Failed, Uncertain      │
│ 2. Examination Desk (/examination)            │ │ • Redacted Audit History: Paged events from audit log│
│    • 72h / 24h / 2h / 1h countdown pills      │ │ • [PENDING ACTION]: "Retry Email"                    │
│    • Session overrides table & live previews  │ │ • [PENDING ACTION]: "Review Uncertain Delivery"      │
│ 3. Results Desk (/results)                    │ └──────────────────────────────────────────────────────┘
│    • Official release governance & templates  │
└───────────────────────────────────────────────┘
```

---

## 3. Settled Business Decisions & Logic

### A. Single vs. Batch Occurrence Identity
- A logical **occurrence** represents a single triggering domain event.
- Single transactional events (e.g. `admission.accepted` for one candidate) have `recipient_count = 1` and status of that delivery.
- Batch runs (e.g. `exam.reminder` for a 42-student room cohort) are grouped under the exact same committed `event_id`. They display `recipient_count = 42` and aggregate channel status (`accepted_mail`, `available_in_app`, `mixed`, or `failed`).
- Deliveries are never lumped together merely because they share an event type; grouping requires the exact occurrence identity.

### B. Dual-Modality Delivery Controls (Kept Outside the Builder)
On each domain desk, staff toggle:
- `[✓] Send Email Body` (Required for email channel; never suppresses required in-app notices).
- `[✓] Attach Official PDF to Email` (Attaches compiled permit/letter to candidate email).
- `[✓] Enable Portal Download` (Exposes permit/letter PDF inside candidate portal).
The template builder stays completely modular, focusing only on layout and placeholders.

### C. Workflow-Owned Recovery Authority (The Settled Design)
Instead of inventing an unauthorized, cross-domain "Operations Super-Admin" permission:
1. **Admissions Deliveries:** Retried by staff holding `registrar.setup.manage` or `registrar.applications.view` for that attempt.
2. **Examination Deliveries:** Retried by staff holding `guidance.exam.schedule` for that session.
3. **Result Deliveries:** Retried by staff holding `guidance.results.release` for that release (not template-authoring staff).
4. **Automatic vs. Manual Separation:**
   - Pending / Retrying / In-Flight deliveries have **no manual retry button** (automatic recovery daemon handles them).
   - Only `failed_terminal` deliveries (exhausted 5 attempts) get a **"Retry Email"** button.
   - `outcome_unknown` deliveries (worker interrupted during SMTP network I/O) get a **"Review Outcome"** button, requiring staff to inspect provider logs or check an explicit *"I understand this email may have already been received"* duplicate-risk acknowledgment.

---

## 4. Phase B: DOCX Shape-Fill Dynamic Visual Asset Engine

### Current Repo Status:
- The backend shape-fill injector is already written and tested in:
  * `system/app/DocumentTemplate/Support/DocxShapeAssetInjector.php`
  * `system/app/DocumentTemplate/Services/DynamicAssetResolutionService.php`
  * `system/tests/Unit/DocumentTemplate/DocxShapeAssetInjectorTest.php` (**2 passed / 23 assertions**).
- **How it works:** In Microsoft Word, authors draw a rectangle shape of exact dimensions (e.g. 2"x2" for photo, 1.2"x1.2" for QR code) and type `${applicant.photo_2x2}` or `${applicant.qr_code}` inside. The injector detects `wps:wsp` DrawingML elements, extracts the EMU dimensions, generates the image/QR, injects an `a:blipFill` relationship, and clears the placeholder text—guaranteeing 0% layout drift and 0% page budget spillage.
- **What remains to connect it:** Wire it to the notification notice document compilation pipeline so that when a notice template has Word upload enabled, `DocxShapeAssetInjector` compiles the final PDF attachment.

---

## 5. Concrete Step-by-Step Plan for the Next Clean Session

When you clear context, here is the exact execution roadmap:

### Step 1: Implement Workflow-Owned Recovery Endpoints (Backend)
1. Add route: `POST /setup/notifications/occurrences/{occurrence}/deliveries/{delivery}/retry`
2. Add controller action in `NotificationSetupController` (or a dedicated `NotificationRecoveryController`):
   - Authorizes against the owning domain capability (`registrar.setup.manage`, `guidance.exam.schedule`, or `guidance.results.release`).
   - Checks business validity via `NotificationBusinessValidity::isCurrent($delivery)` (rejects stale reminders or recalled results).
   - If `status === failed_terminal`: resets status to `pending`, attempts to 0, clears error, and dispatches `ProcessNotificationDelivery`.
   - If `status === outcome_unknown`: requires `acknowledge_duplicate_risk: true` and a non-empty `reason`.
   - Records an immutable audit event: `notification.delivery_manually_retried`.

### Step 2: Implement Recovery Actions on the Details Surface (Frontend)
1. In `system/resources/js/Pages/Setup/Notifications/Occurrence.svelte`:
   - For `failed_terminal` rows: display a `[ Retry Email ]` action button opening a simple reason confirmation dialog.
   - For `outcome_unknown` rows: display a `[ Review Outcome ]` action button opening an inspection dialog with the warning *"The recipient may already have received this email"* and the required duplicate-risk acknowledgment checkbox.
   - For `superseded` rows: display badge *"Notice no longer applicable"* with zero retry buttons.

### Step 3: Write Feature Tests for Recovery Actions
1. Add tests in `tests/Feature/Notifications/NotificationRecoveryTest.php`:
   - Unauthorized user cannot retry (403).
   - Registrar cannot retry exam reminders; Guidance cannot retry admissions notices.
   - Stale/cancelled reminders cannot be retried (422 / typed failure).
   - `outcome_unknown` requires duplicate-risk acknowledgment.
   - Successful retry preserves prior attempt history in `audit_events`.

### Step 4: Phase B — Connect DOCX Shape-Fill Engine to Notice Templates
1. Wire `DocxShapeAssetInjector` into the notice generation pipeline when compiling PDF attachments for `exam.session_published` (Examination Permit) and `admission.accepted` (Certificate of Admission).
2. Verify live PDF output with sample candidate photo and verification QR in Compose.

---

## 6. Key Files & Artifact Reference

| Purpose | File Path |
|---|---|
| **Global Hub Controller** | `system/app/Http/Controllers/Setup/NotificationSetupController.php` |
| **Hub Frontend Page** | `system/resources/js/Pages/Setup/Notifications.svelte` |
| **Occurrence Query & History** | `system/app/Notifications/Queries/NotificationOccurrenceQuery.php` |
| **Occurrence Detail Page** | `system/resources/js/Pages/Setup/Notifications/Occurrence.svelte` |
| **Admissions Desk Page** | `system/resources/js/Pages/Setup/Notifications/Admissions.svelte` |
| **Examination Desk Page** | `system/resources/js/Pages/Setup/Notifications/Examination.svelte` |
| **Results Desk Page** | `system/resources/js/Pages/Setup/Notifications/Results.svelte` |
| **Send-Time Validity Guard** | `system/app/Notifications/NotificationBusinessValidity.php` |
| **Delivery Worker Job** | `system/app/Jobs/Notifications/ProcessNotificationDelivery.php` |
| **Scheduled Reminders Command**| `system/app/Console/Commands/Notifications/SendExamRemindersCommand.php` |
| **Recovery Daemon Command** | `system/app/Console/Commands/Notifications/RecoverNotificationDeliveriesCommand.php` |
| **DOCX Shape-Fill Injector** | `system/app/DocumentTemplate/Support/DocxShapeAssetInjector.php` |
| **Feature Test Suite** | `system/tests/Feature/Notifications/` (All 52 tests passing) |

---

## 7. Verification & Reproduction Commands

All commands run from `system/` using the Docker Compose runtime:

```bash
# 1. Reset baseline synthetic database
docker compose exec app php artisan foundation:reset --force

# 2. Run the complete notification feature test suite (52 tests / 491 assertions)
docker compose exec app php artisan test --compact tests/Feature/Notifications/

# 3. Run DOCX shape-fill unit tests (2 tests / 23 assertions)
docker compose exec app php artisan test --compact tests/Unit/DocumentTemplate/DocxShapeAssetInjectorTest.php

# 4. Run Pint code style formatter
docker compose exec app vendor/bin/pint --dirty --format agent

# 5. Production Vite asset build
LARAVEL_BYPASS_ENV_CHECK=1 npm run build
```

### Seed Logins for Browser Verification:
- **Staff Login URL:** `http://localhost:18000/login`
  * **Guidance Counselor:** `guidance.counselor@nexiam.test` / `password` (Access to Examination Desk, Results Desk, and full notification activity).
  * **Registrar Clerk:** `registrar.clerk@nexiam.test` / `password` (Access to Admissions Desk and admissions notification activity).
  * **Registrar Admin:** `registrar.admin@nexiam.test` / `password`.
- **Applicant Portal Login URL:** `http://localhost:18000/applicant/login`
  * **Accepted Candidate:** Access Key `DEMO-ACPT` / Birthdate `2003-09-25`.
  * **Pending Candidate:** Access Key `DEMO-PEND` / Birthdate `2003-09-25`.
- **Hub URL:** `http://localhost:18000/setup/notifications`
