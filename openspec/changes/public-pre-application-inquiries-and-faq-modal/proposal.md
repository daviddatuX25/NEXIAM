## Why

Prospective applicants on the public homepage (`/`) and the online application form (`/apply`) currently cannot ask the Registrar or Guidance Office a question before submitting their application, and clicking the FAQ escalation link on `/faqs` redirects unauthenticated visitors to `/applicant/login`. At the same time, navigating away to a standalone FAQ page interrupts `/apply` form completion, applicants must manually guess whether a question belongs to Registrar or Guidance when opening an inquiry, and relying on external email delivery for pre-application inquiries adds unnecessary SMTP cost and friction.

## What Changes

- **Focused In-Place FAQ & Office Inquiry Modal (`PublicFaqInquiryModal.svelte`)**:
  - Mount a single-focus modal on public and `/apply` surfaces (and accessible from the authenticated Applicant Portal moving island) that opens to the canonical FAQ search/category/accordion view first and swaps in-place to the `OfficeInquiryWorkspace` creation form or `CaseConversation` thread view without leaving the current page.
  - Preserve `/faqs`, `/applicant/admission-support`, and `/staff/inquiries` as full standalone pages; the modal is an in-place overlay so prospective applicants on `/apply` never lose form context.
- **Moving Island (`?` `HelpCircle`), 3-Item Desktop Capsule & Mobile Tandem Drop-Up**:
  - On public and `/apply` desktop viewports, render a magnetic edge-snapping `?` (`HelpCircle`) moving island launcher (`createLauncherDragTracker`) that opens the focused FAQ & Inquiry Modal directly; on mobile viewports, expose clean header and inline `/apply` triggers with zero floating screen clutter.
  - On the authenticated Applicant Portal desktop moving island (`XiamAssistPanel.svelte`), expand the capsule horizontally to 3 distinct tools: **`?` (`HelpCircle` — FAQs & Quick Inquiry Modal)**, **`Compass` (Campus Compass / Wayfinder)**, and **`Sparkles` (Xiam AI Chat)**.
  - On the authenticated Applicant Portal mobile bottom dock (`ApplicantLayout.svelte`), replace the right-hand single `Xiam Chat` button with a **joint tandem icon button (`?` + `Sparkles`)** that toggles a vertical drop-up menu offering **`[Sparkles] Xiam Chat`** and **`[?] FAQs & Office Inquiry`**.
- **Modular Pre-Application Office Inquiries & Transactional Device-to-Account Marriage**:
  - Extend `applicant_office_inquiries` and `applicant_office_inquiry_messages` to support pre-application inquiries bound to an HTTP-only signed cookie + browser device token (`guest_token_hash`) and a human-readable reference code (`INQ-YY-XXXXX`), with nullable `admission_attempt_id`, `applicant_identity_id`, `created_by_user_id`, and `sender_user_id` prior to application submission.
  - Require zero extra form fields (only Topic/Office, Subject, and Message—identical to the authenticated form) and zero transactional email/SMTP delivery (`in_app` / web-pull snapshot only).
  - Add `ClaimPreApplicationInquiries` to transactionally marry any unclaimed pre-application `applicant_office_inquiries` (and backfill `sender_user_id` on their messages) from the current device session to the newly created `ApplicantIdentity`, `AdmissionAttempt`, and `User` upon `/apply` submission or applicant portal sign-in, making the exact same thread immediately visible in `/applicant/admission-support?group=offices`.
- **Preset Subject Topics with Auto-Office Routing & Manual Override (`InquirySubjectPresets`)**:
  - Provide curated subject/topic presets across both pre-application and authenticated applicant inquiry forms that automatically select the responsible receiving office (`registrar` or `guidance`), pre-populate the subject line, and immediately trigger `matchFaqDeflection` while allowing the user to manually change the office or edit the subject text.
- **Unified Receiving Staff Queue (`/staff/inquiries`) & NFR Guardrails**:
  - Project pre-application inquiries (`[Public · INQ-YY-XXXXX]`) alongside authenticated applicant inquiries (`[Applicant · AY26-XXXXX]`) in the existing capability-scoped `/staff/inquiries` workspace for Registrar and Guidance staff, using the same reply and one-way `ResolveApplicantOfficeInquiry` workflow.
  - Enforce active-cycle availability in `ApplicantOfficeInquiryAccess`, dedicated rate limiters (`public-inquiry-create`: 3 per 15 minutes and 5 per day per IP + session; `public-inquiry-snapshot`: 30 per minute), a maximum of 2 open pre-application inquiries per device token, `CommandIdempotency`, and strict plain-text payload bounds.

## Capabilities

### New Capabilities
- `focused-faq-inquiry-modal-and-island`: Single-focus FAQ and office-inquiry modal for public/`/apply` surfaces, desktop `?` (`HelpCircle`) magnetic moving island, mobile clutter-free triggers, and the 3-action Applicant Portal desktop capsule (`?` FAQs/Inquiry, `Compass` Wayfinder, `Sparkles` Xiam AI).
- `pre-application-office-inquiries-and-marriage`: Modular pre-application office inquiry creation, device-token session binding (`guest_token_hash`), `INQ-YY-XXXXX` reference code generation, zero-email web-pull thread participation, transactional marriage to `ApplicantIdentity`/`AdmissionAttempt`/`User` upon `/apply` submission or login, and unified staff queue projection.
- `inquiry-subject-presets-and-routing`: Curated inquiry subject presets that auto-select `registrar` or `guidance` with manual override flexibility and immediate FAQ deflection, plus rate-limiting and open-inquiry cap NFRs.

### Modified Capabilities
- None in `openspec/specs/`.

## Impact

- **Database (`system/database/migrations/`)**: Additive migration updating `applicant_office_inquiries` (nullable `admission_attempt_id`, `applicant_identity_id`, `created_by_user_id`; new `public_reference_code`, `guest_token_hash`, and composite indexes) and `applicant_office_inquiry_messages` (nullable `sender_user_id`, explicit `sender_role`).
- **Backend (`system/app/Admission/`, `system/app/Http/Controllers/`, `system/app/Providers/AppServiceProvider.php`)**: `CreatePreApplicationOfficeInquiry` (or unified `CreateApplicantOfficeInquiry`), `ClaimPreApplicationInquiries`, `ApplicantOfficeInquiryQuery`, `ApplicantOfficeInquiryAccess`, `InquirySubjectPresets`, guest/public inquiry routes, and `RateLimiter` definitions.
- **Frontend (`system/resources/js/`)**: `PublicFaqInquiryModal.svelte`, `OfficeInquiryWorkspace.svelte` (preset subject chips + auto-office selection), `HomeLayout.svelte`, `Admission/Apply.svelte`, `Home.svelte`, `Public/Faqs.svelte`, and `XiamAssistPanel.svelte` (3-action capsule on Applicant Portal desktop).
- **Tests (`system/tests/`)**: Pest feature tests for pre-application inquiry creation, rate limiting, max-open cap, staff reply/resolve, transactional marriage on `/apply` submission, and Vitest component tests for the focused modal, preset subject auto-routing, and 3-item Applicant Portal capsule.
