## 1. Modular Schema & Preset Subject Catalog

- [x] 1.1 Create an additive migration updating `applicant_office_inquiries` (nullable `admission_attempt_id`, `applicant_identity_id`, and `created_by_user_id`; add unique `public_reference_code`, indexed `guest_token_hash`, and `guest_last_read_sequence`) and `applicant_office_inquiry_messages` (nullable `sender_user_id` and `sender_role` enum `'applicant' | 'staff'`).
- [x] 1.2 Create `App\Admission\Support\InquirySubjectPresets` and `system/resources/js/lib/inquiry-subject-presets.ts` defining the canonical topic presets (`application_details`, `document_requirements`, `transferee_academic_history`, `exam_schedule_slot`, `test_day_venue`, `results_release_advising`, `clearance_quota_enrollment`, `custom`) and their default office mappings (`registrar` or `guidance`).
- [x] 1.3 Update `ApplicantOfficeInquiry` and `ApplicantOfficeInquiryMessage` Eloquent models and `ApplicantOfficeInquiryAccess` to support active-cycle pre-application device sessions (`guest_token_hash`) and active-cycle authenticated applicants while preserving GF-21 capability checks and office/institution/cycle isolation for staff.

## 2. Pre-Application Office Inquiry Actions, Marriage & Rate Limiters

- [x] 2.1 Register `public-inquiry-create` (3 per 15 min and 5 per day per IP + device token), `public-inquiry-message` (10 per 15 min), and `public-inquiry-snapshot` (30 per min) rate limiters in `AppServiceProvider.php`.
- [x] 2.2 Update `CreateApplicantOfficeInquiry`, `SendApplicantOfficeInquiryMessage`, `MarkApplicantOfficeInquiryRead`, and `ApplicantOfficeInquiryQuery` to support pre-application device-bound inquiries (`guest_token_hash`), mint `INQ-<YY>-<05d>` reference codes, enforce the max-2-open-inquiries cap per device token, and project pre-application inquiries (`[Public · INQ-YY-XXXXX]`) into the staff office queue without sending emails.
- [x] 2.3 Implement `App\Admission\Actions\ClaimPreApplicationInquiries` and wire it transactionally into `CreateAdmissionAttempt` (`/apply` submission), `AuthenticateApplicantWithAccessKey`, and `RedeemApplicantLoginVoucher` so unclaimed inquiries on the current device token marry to the applicant's `ApplicantIdentity`, `AdmissionAttempt`, and `User` record and backfill `sender_user_id`.
- [x] 2.4 Expose public/pre-application inquiry HTTP endpoints (index/modal state, create, snapshot, send message, mark read, clear device session) and attach the HTTP-only signed `nexiam_inquiry_device_token` cookie.

## 3. Preset Subject Auto-Routing & Focused FAQ + Inquiry Modal UI

- [x] 3.1 Upgrade `OfficeInquiryWorkspace.svelte` to render Preset Subject Topic chips that automatically select `registrar` or `guidance` and immediately evaluate `matchFaqDeflection(faqs, subject)`, while keeping the Office selector and Subject input editable.
- [x] 3.2 Build `system/resources/js/Components/public/PublicFaqInquiryModal.svelte` with single-focus view transitions (`faqs` → `new_inquiry` → `thread`), embedding FAQ search/categories/accordions, `OfficeInquiryWorkspace`, and `CaseConversation` with `← Back to FAQs` navigation and zero multi-tab clutter.
- [x] 3.3 Mount the desktop magnetic `?` (`HelpCircle`) moving island (`createLauncherDragTracker`) and mobile header/footer triggers in `HomeLayout.svelte`, wire the inline help trigger in `Admission/Apply.svelte` and `Home.svelte`, and update `Public/Faqs.svelte` escalation to open the in-place inquiry flow for unauthenticated visitors while keeping `/faqs`, `/applicant/admission-support`, and `/staff/inquiries` as full pages.
- [x] 3.4 Update `XiamAssistPanel.svelte` on the authenticated Applicant Portal desktop view (`!isStaff`) so the moving island uses `?` (`HelpCircle`) and expands horizontally into the 3-action capsule (`?` Focused FAQ & Quick Inquiry Modal, `Compass` Wayfinder, and `Sparkles` Xiam AI Chat), and update `ApplicantLayout.svelte` on mobile (`md:hidden`) to replace the right-hand `Xiam Chat` quick-bar button with a joint tandem (`?` + `Sparkles`) button that opens a vertical drop-up menu for `Xiam Chat` and `FAQs & Office Inquiry`.
- [x] 3.5 Update staff office inquiry row presentation in `Admission/Inquiries/Index.svelte` and `OfficeInquiryWorkspace.svelte` to display the `[Public · INQ-YY-XXXXX]` badge for unclaimed pre-application inquiries and `[Applicant · AY26-XXXXX]` for married/authenticated inquiries.

## 4. Verification & Handoff

- [x] 4.1 Add Pest feature tests covering pre-application inquiry creation, `INQ-YY-XXXXX` generation, 2-open-inquiry cap, `429` rate limiting, staff office queue visibility/reply/resolve, and transactional marriage into `/applicant/admission-support?group=offices` upon `/apply` submission and login.
- [x] 4.2 Add Vitest component tests for `PublicFaqInquiryModal.svelte` (single-focus `faqs` ↔ `new_inquiry` ↔ `thread` transitions, `/apply` form preservation), `OfficeInquiryWorkspace.svelte` (preset subject auto-office routing + manual override + immediate FAQ deflection), and `XiamAssistPanel.svelte` (3-action Applicant Portal desktop capsule).
- [x] 4.3 Run Pint, Vitest, focused Pest suites, production Vite build, and desktop/mobile browser smoke checks (`1440px` and `390px`), then record demo credentials and verification evidence in `HANDOFF.md` and `docs/GREENFIELD-MASTER-REFERENCE.md`.

## 5. Desktop FAQ/inquiry width correction — 2026-10-18

- [x] 5.1 Override the shared dialog's small responsive width within `PublicFaqInquiryModal.svelte` only, preserving mobile width and focused FAQ/form/thread behavior.
- [x] 5.2 Exercise compiled public FAQ and inquiry views at desktop, tablet, mobile and short-desktop sizes; verify horizontal containment, short-height scrolling, automatic office selection and `/apply` draft preservation. Record passing component tests/build, existing lint blockers and rollout evidence in HANDOFF.

## 6. Founder-requested demo banner removal — 2026-10-19

- [x] 6.1 Remove the Demo / invented-details banner from `OfficeInquiryWorkspace.svelte` and `PublicFaqInquiryModal.svelte` without changing inquiry authorization, requests, or state.
- [x] 6.2 Run existing inquiry component coverage, rebuild the frontend, and verify the compiled inquiry form; record rollout evidence in HANDOFF.
