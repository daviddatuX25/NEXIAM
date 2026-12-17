## Context

Currently in `system/`:
1. **Authenticated Office Inquiries (`ApplicantOfficeInquiry` + `ApplicantOfficeInquiryMessage`)**:
   - Bound strictly to `admission_attempt_id`, `applicant_identity_id`, and `created_by_user_id` (`2026_10_05_160000_create_applicant_office_inquiry_tables.php`).
   - Accessible through the two-pane Messages hub (`/applicant/admission-support?group=offices` for applicants and `/staff/inquiries?group=offices` for Registrar/Guidance staff) using `OfficeInquiryWorkspace.svelte` and `CaseConversation.svelte`.
2. **Public FAQ Reader (`GET /faqs` / `Public/Faqs.svelte`) & `/apply` (`Admission/Apply.svelte`)**:
   - Unauthenticated visitors and prospective applicants filling out `/apply` have no in-place FAQ/inquiry modal and cannot open an office inquiry before submitting `/apply` (the `/faqs` escalation CTA links to `/applicant/admission-support?group=offices`, which redirects guests to `/applicant/login`).
   - On `/apply`, the `"Ask Kuya Xiam!"` button only triggers `XiamNpcDialog.svelte` (a 3-step static walkthrough), not a searchable FAQ or office inquiry surface.
3. **Moving Island Launcher (`XiamAssistPanel.svelte` + `xiam-launcher-drag.ts`)**:
   - On the authenticated Applicant Portal desktop view, the magnetic edge-snapping launcher expands into a 2-action capsule (`Campus Compass` and `Ask Kuya Xiam AI`).
   - On public pages (`HomeLayout.svelte`), `XiamSessionViewBuilder::build()` returns `null` for guests, so no moving island or modal launcher is mounted.

## Goals / Non-Goals

**Goals:**
- Provide a **single-focus, in-place FAQ & Office Inquiry Modal (`PublicFaqInquiryModal.svelte`)** on public and `/apply` surfaces (and accessible from the authenticated Applicant Portal moving island) that defaults to FAQ search/accordions and transitions cleanly to the `OfficeInquiryWorkspace` creation form or `CaseConversation` thread view without losing page/form state.
- Keep `/faqs`, `/applicant/admission-support`, and `/staff/inquiries` as full standalone pages; use the modal strictly as a compact in-place overlay.
- Render a **`?` (`HelpCircle`) magnetic moving island** on desktop public/`/apply` pages (and clean header/inline buttons on mobile with zero floating clutter), while expanding the authenticated **Applicant Portal desktop moving island capsule to 3 distinct actions**: **`?` (FAQs & Quick Inquiry Modal)**, **`Compass` (Campus Compass / Wayfinder)**, and **`Sparkles` (Xiam AI Chat)**.
- Make `applicant_office_inquiries` and `applicant_office_inquiry_messages` **modular** so pre-application device sessions can open and participate in inquiries with **zero extra form fields** and **zero email/SMTP cost**, and **transactionally marry** those records to the applicant's new `ApplicantIdentity`, `AdmissionAttempt`, and `User` when they submit `/apply` or sign in on that device.
- Introduce **Preset Subject Topics (`InquirySubjectPresets`)** that auto-select the responsible office (`registrar` or `guidance`), pre-fill the subject, and immediately trigger `matchFaqDeflection`, while preserving manual office and subject editing.
- Project pre-application inquiries (`[Public · INQ-YY-XXXXX]`) into the existing `/staff/inquiries` queue alongside authenticated inquiries (`[Applicant · AY26-XXXXX]`), protected by multi-tier rate limiters and open-inquiry caps.

**Non-Goals:**
- Exposing live LLM (`XiamTurnController` / provider quota) to unauthenticated public traffic.
- Sending transactional emails or SMS for public/pre-application inquiries.
- Creating a second staff inbox or a separate non-unified inquiry table that requires data copying upon application submission.
- Replacing the standalone `/faqs`, `/applicant/admission-support`, or `/staff/inquiries` full-page experiences.

## Decisions

### 1. Modular Single-Table Schema & Transactional Device-to-Account Marriage
- **Decision:** Keep one canonical domain store (`applicant_office_inquiries`, `applicant_office_inquiry_messages`, `applicant_office_inquiry_reads`) rather than creating a separate `public_inquiries` table.
  - Make `admission_attempt_id`, `applicant_identity_id`, and `created_by_user_id` nullable on `applicant_office_inquiries`.
  - Add `public_reference_code` (`string(24)`, unique, e.g. `INQ-26-00001`), `guest_token_hash` (`char(64)`, nullable, indexed), and `guest_last_read_sequence` (`unsignedBigInteger`, default `0`) to `applicant_office_inquiries`.
  - Make `sender_user_id` nullable on `applicant_office_inquiry_messages` and add `sender_role` (`enum('applicant', 'staff')`, default `'applicant'`) so pre-application applicant messages are attributed accurately before a `User` row exists, and backfilled with `sender_user_id = $user->id` upon marriage.
- **Device Binding:** When an unauthenticated visitor opens or views pre-application inquiries, the server issues/reads an HTTP-only signed cookie (`nexiam_inquiry_device_token`, 30-day TTL, `SameSite=Lax`) paired with an optional client `localStorage` backup token (`nexiam.inquiry_device_token`) sent via `X-Inquiry-Device-Token` header on inquiry requests. Only `hash('sha256', $rawToken)` is stored in `guest_token_hash`.
- **Transactional Marriage (`ClaimPreApplicationInquiries`):**
  - Invoked inside the database transaction of `CreateAdmissionAttempt` (when `/apply` is submitted) and `AuthenticateApplicantWithAccessKey` / `RedeemApplicantLoginVoucher` (when signing into the Applicant Portal on the same device).
  - Queries `applicant_office_inquiries` where `guest_token_hash = $hash`, `admission_attempt_id IS NULL`, `institution_id = $attempt->institution_id`, and `academic_cycle_id = $attempt->academic_cycle_id` with `lockForUpdate()`.
  - Updates `applicant_identity_id`, `admission_attempt_id`, and `created_by_user_id` (when an applicant `User` is present), backfills `sender_user_id` on `applicant_office_inquiry_messages` where `sender_role = 'applicant'` and `sender_user_id IS NULL`, migrates `guest_last_read_sequence` into `applicant_office_inquiry_reads`, clears `guest_token_hash = null`, and records an `admission.office_inquiry_claimed` audit event.
- **Rationale:** Zero row copying, preserved message sequences and timestamps, and seamless continuity from `/apply` into `/applicant/admission-support?group=offices`.

### 2. Single-Focus Modal UX (`PublicFaqInquiryModal.svelte`) vs. Full Pages
- **Decision:** The modal never renders a cluttered multi-tab dashboard header. Instead, it renders **one focused view at a time**:
  1. **`faqs` (Default):** Search input, category pills (`All Topics`, `General / Admin`, `Admissions / Reg.`, `Guidance / Testing`), accordion FAQ answers (`filterFaqs`), and a subtle footer bar with `New inquiry` and (if the device has existing inquiries) `View your inquiry`.
  2. **`new_inquiry`:** Header `← Back to FAQs`, preset subject topic selector, auto-selected Office dropdown (with manual override), Subject input with inline `matchFaqDeflection` card, Message textarea, and Review-before-send confirmation (`OfficeInquiryWorkspace` pattern).
  3. **`thread`:** Header `← Back to FAQs` + inquiry reference badge (`INQ-26-XXXXX`), rendering the shared `CaseConversation.svelte` component for reading replies and sending follow-ups.
- **Full Pages Preserved:** `GET /faqs`, `GET /applicant/admission-support`, and `GET /staff/inquiries` remain full pages.
- **Responsive width correction (2026-10-18):** Override the shared dialog's `sm:max-w-sm` locally with `sm:max-w-2xl lg:max-w-3xl`. Keep the current viewport-relative mobile width, `90dvh` height containment, vertical scrolling and single-focus flow. Do not widen shared dialogs globally or change public/applicant routing, launcher behavior or inquiry state.

### 3. Moving Island (`?`), 3-Action Desktop Capsule & Mobile Tandem Drop-Up
- **Decision:**
  - **Public & `/apply` Desktop (`>= 768px`):** `HomeLayout.svelte` mounts a magnetic edge-snapping `?` (`HelpCircle`) launcher using `createLauncherDragTracker` (`@/lib/xiam-launcher-drag.ts`). Clicking `?` opens `PublicFaqInquiryModal` directly.
  - **Public & `/apply` Mobile (`< 768px`):** No floating bubble on mobile; triggered via a compact `? FAQs & Help` button in `HomeLayout.svelte` and the inline help banner on `Admission/Apply.svelte`.
  - **Authenticated Applicant Portal Desktop (`XiamAssistPanel.svelte`):** When logged in as an applicant (`!isStaff`), clicking the moving island expands the horizontal capsule (`data-xiam-capsule-root`) to **3 distinct actions** (plus Close):
    1. **`?` (`HelpCircle`)** — Opens the focused `PublicFaqInquiryModal` (FAQs & Quick Office Inquiry) in-place over the current portal step.
    2. **`Compass`** — Opens `VenueCompassHud` (Campus Compass / Wayfinder).
    3. **`Sparkles`** — Opens the `XiamAssistPanel` AI chat drawer.
  - **Authenticated Applicant Portal Mobile Bottom Dock (`ApplicantLayout.svelte`):** In the mobile quick bar (`md:hidden`), replace the right-hand `Xiam Chat` button with a **joint tandem icon control (`HelpCircle` + `Sparkles`)** that opens a vertical drop-up menu anchored above the right slot with two stacked items:
    1. **`[Sparkles] Xiam Chat`** — Dispatches `nexiam:open-xiam-chat` and closes the drop-up.
    2. **`[?] FAQs & Office Inquiry`** — Opens the focused `PublicFaqInquiryModal` and closes the drop-up.
### 4. Preset Subject Topics with Auto-Office Routing (`InquirySubjectPresets`)
- **Decision:** Define a shared catalog of preset inquiry topics in backend (`App\Admission\Support\InquirySubjectPresets`) and frontend (`@/lib/inquiry-subject-presets.ts`):
  - `application_details` → *"Application Form & Personal Details"* → `registrar`
  - `document_requirements` → *"Document Requirements (Form 138, PSA, TOR)"* → `registrar`
  - `transferee_academic_history` → *"Transferee, Second-Courser, or School Not Listed"* → `registrar`
  - `exam_schedule_slot` → *"Entrance Exam Schedule & Slot Reservation"* → `guidance`
  - `test_day_venue` → *"Test Day Requirements & Venue"* → `guidance`
  - `results_release_advising` → *"Release Day Appointment, Results & Advising"* → `guidance`
  - `clearance_quota_enrollment` → *"Admission Clearance, Program Quota & Enrollment"* → `registrar`
  - `custom` → *"Other / Custom Topic"* → preserves current office selection and lets user type a custom subject (`1–120` chars).
- **Behavior:** Selecting a preset sets `office` to its target office (if that office is in `availableDestinations`), populates `subject` with the preset label (unless already customized, or prefixes/sets it cleanly), and immediately evaluates `matchFaqDeflection(faqs, subject)`. The user can still change the `Office` dropdown or edit the `Subject` text freely.

### 5. Rate Limiting, Open-Inquiry Cap, and Active-Cycle Access
- **Decision:**
  - `RateLimiter::for('public-inquiry-create')`: dual window — max **3 requests per 15 minutes** and **5 per day** keyed by `ip + guest_token_hash` (or user ID if authenticated).
  - `RateLimiter::for('public-inquiry-message')`: max **10 messages per 15 minutes** keyed by `ip + guest_token_hash`.
  - `RateLimiter::for('public-inquiry-snapshot')`: max **30 requests per minute** keyed by `ip + guest_token_hash`.
  - **Open-Inquiry Cap:** Pre-application device sessions may have at most **2 `open` inquiries** simultaneously in the active cycle (`ValidationException` on `office`/`subject` with clear guidance to use their existing open inquiry until resolved).
  - **Active-Cycle Access (`ApplicantOfficeInquiryAccess`):** Permit active-cycle pre-application sessions and active-cycle authenticated applicants in the active institution/cycle, while keeping GF-21 capability checks (`APPLICANT_OFFICE_INQUIRY_PARTICIPATE` / `STAFF_OFFICE_INQUIRY_MANAGE`) and office/institution/cycle isolation authoritative for staff.

## Risks / Trade-offs

- **[Shared Device Exposure Before Application Submission]** → If a prospective applicant uses a public computer, asks a question, and leaves without clearing cookies, the next person on that browser could see the pre-application inquiry until it is claimed. **Mitigation:** Display a clear `"Clear device session"` control in the modal thread header on public pages, bind auto-claim to `/apply` submission, and display the safety reminder never to include passwords, access keys, or sensitive medical notes.
- **[Queue Flooding on Unauthenticated Endpoints]** → Anonymous bots could attempt to spam Registrar/Guidance queues. **Mitigation:** Enforce the `3 per 15 min` / `5 per day` rate limiter, the max-2-open-inquiries cap per device token, `CommandIdempotency`, plain-text byte limits, and FAQ deflection before review/send.
- **[Unclaimed Pre-Application Inquiries After Cycle Close]** → A visitor may ask a pre-application question and never submit `/apply`. **Mitigation:** Scope all inquiries to `institution_id` and `academic_cycle_id`; staff can resolve (`closed`) pre-application inquiries normally, and cycle closure archives/closes remaining open inquiries automatically.
