# Handoff — Public Pre-Application Inquiries, Focused FAQ Modal & Moving Island (`public-pre-application-inquiries-and-faq-modal`)

## Summary of Delivered Capabilities

1. **Focused In-Place FAQ & Office Inquiry Modal (`PublicFaqInquiryModal.svelte`)**:
   - Single-focus modal (`faqs` → `new_inquiry` → `thread`) mounted on public and `/apply` surfaces (`HomeLayout.svelte`) and on the authenticated Applicant Portal (`ApplicantLayout.svelte`).
   - Preserves `/apply` form progress in-place without navigating away, while keeping `/faqs`, `/applicant/admission-support`, and `/staff/inquiries` as full standalone pages.
2. **Moving Island (`?` `HelpCircle`), 3-Action Desktop Capsule & Mobile Tandem Drop-Up**:
   - **Public & `/apply` Desktop (`>= 768px`):** Magnetic edge-snapping `?` (`HelpCircle`) moving island (`createLauncherDragTracker`) opens `PublicFaqInquiryModal` directly.
   - **Public & `/apply` Mobile (`< 768px`):** Clutter-free header `[? Help]` button and inline `/apply` `[? FAQs & Ask an Office]` trigger.
   - **Authenticated Applicant Portal Desktop (`XiamAssistPanel.svelte`):** Moving island uses `?` (`HelpCircle`) and expands horizontally into the 3-action capsule: **`?` (`FAQs & Office Inquiry`)**, **`Compass` (`Campus Compass`)**, and **`Sparkles` (`Ask Kuya Xiam AI`)**.
   - **Authenticated Applicant Portal Mobile Bottom Dock (`ApplicantLayout.svelte`):** Right-hand quick-bar slot uses a joint tandem (`?` + `Sparkles`) button (`Help & AI`) that opens a vertical drop-up menu with **`[Sparkles] Xiam Chat`** and **`[?] FAQs & Office Inquiry`**.
3. **Modular Pre-Application Office Inquiries & Transactional Marriage (`ClaimPreApplicationInquiries`)**:
   - Pre-application inquiries use the same `applicant_office_inquiries` and `applicant_office_inquiry_messages` tables (`admission_attempt_id = null`, `applicant_identity_id = null`, `created_by_user_id = null`), bound to an HTTP-only signed cookie (`nexiam_inquiry_device_token`) + browser `localStorage` token (`guest_token_hash`) and a unique `INQ-YY-XXXXX` reference code.
   - Zero extra form fields and zero email/SMTP delivery cost.
   - When the visitor submits `/apply` (`SubmitAdmissionAttempt`) and signs in (`AuthenticateApplicantWithAccessKey` / `RedeemApplicantLoginVoucher`), `ClaimPreApplicationInquiries` transactionally marries their pre-application inquiries and messages to their new `ApplicantIdentity`, `AdmissionAttempt`, and `User`, making the thread visible in `/applicant/admission-support?group=offices`.
4. **Preset Subject Topics with Auto-Office Routing (`InquirySubjectPresets`) & NFR Guardrails**:
   - Topic preset chips auto-select `registrar` or `guidance`, populate the subject, and immediately trigger `matchFaqDeflection`, while keeping both Office and Subject editable.
   - Protected by `public-inquiry-create` (`3/15min` & `5/day` per IP + device token), `public-inquiry-message` (`10/15min`), `public-inquiry-snapshot` (`30/min`), a max-2-open-inquiries cap per device token, and `CommandIdempotency`.

## Demo Credentials & Seed / Migration Commands

```bash
docker compose -f system/compose.yaml exec -T app php artisan migrate --path=database/migrations/2026_10_17_150000_add_pre_application_support_to_applicant_office_inquiries.php --no-interaction
docker compose -f system/compose.yaml exec -T app php artisan db:seed --class=PublicIntakeConsentDemoSeeder --no-interaction
docker compose -f system/compose.yaml exec -T app php artisan db:seed --class=ApplicantOfficeInquiryDemoSeeder --no-interaction
```

- **Public / Pre-Application Surfaces:**
  - `/` (Homepage — `?` moving island on desktop, `[? Help]` header button on mobile, `[Ask an Office]` button in `#faqs`)
  - `/apply` (Online Application Form — `[? FAQs & Ask an Office]` header button + `?` moving island)
  - `/faqs` (Standalone FAQ Reader — `"Open an official support inquiry"` opens in-place modal for guests)
- **Staff Receiving Office Accounts (`/staff/inquiries?group=offices`):**
  - Guidance Counselor: `guidance.counselor@nexiam.test` / `password`
  - Registrar Clerk: `registrar.clerk@nexiam.test` / `password`
- **Synthetic Applicant Account (`/applicant/login` → `/applicant/admission-support?group=offices`):**
  - Access Key: `INQR-DEMO` · Birthdate: `2004-05-15`

## Verification Evidence (2026-10-18)

- **Database Migration:** `2026_10_17_150000_add_pre_application_support_to_applicant_office_inquiries` applied cleanly in Compose PostgreSQL (`110.94ms DONE`).
- **Backend Pest Suites:**
  - `tests/Feature/Admission/PreApplicationOfficeInquiryAndMarriageTest.php`: **3 passed (65 assertions)** — covers pre-application inquiry creation (`INQ-YY-XXXXX`), idempotency replay, zero email dispatch, staff queue visibility (`is_pre_application: true`), staff reply & resolve, guest snapshot & read marking, max-2-open-inquiries cap (`422`), rate limiting (`429`), and transactional marriage (`ClaimPreApplicationInquiries`) on `/apply` submission (`SubmitAdmissionAttempt`) and login (`AuthenticateApplicantWithAccessKey`) into `/applicant/admission-support?group=offices`.
  - `tests/Feature/Applicant/ApplicantMessagingProjectionTest.php`: **10 passed (522 assertions)**.
- **Frontend Vitest Suites:**
  - `tests/frontend/public-faq-inquiry-modal-and-presets.test.ts` + `tests/frontend/applicant-exam-help-draft.test.ts`: **7 passed (2 files)** — covers preset topic auto-office routing + manual override + immediate FAQ deflection, single-focus modal transitions (`faqs` → `new_inquiry` → `thread`), 3-action Applicant Portal desktop capsule (`?`, `Compass`, `Sparkles`), and mobile tandem (`?` + `Sparkles`) vertical drop-up menu.
- **Code Style & Build:**
  - `vendor/bin/pint --dirty --format agent`: **passed**.
  - `npm run build`: **passed in 1m 2s** (`7,553 modules transformed`).
  - `openspec validate "public-pre-application-inquiries-and-faq-modal" --strict`: **valid (15/15 tasks complete)**.
- **Compiled Chromium Browser Smoke Check (`http://localhost:18000/apply`):**
  - Desktop (`1440×900`): `?` moving island opens `PublicFaqInquiryModal` (`faqs` → `new_inquiry`), selecting `exam_schedule_slot` auto-selects `guidance` and populates `"Entrance Exam Schedule & Slot Reservation"` with `[data-modal-auto-routed]` visible, `0px` horizontal overflow, `0` page errors.
  - Mobile (`390×844`): floating moving island hidden (`display: none`), mobile header `[? Help]` trigger (`>= 44×44px`) opens the focused FAQ modal in-place, `0px` horizontal overflow, `0` page errors.

## Desktop FAQ/inquiry width repair — 2026-10-18

- **Observed cause:** the shared `Dialog.Content` supplies `sm:max-w-sm`; the modal previously set only unprefixed `max-w-2xl`. The responsive shared limit therefore constrained the actual public modal to **336 CSS px** on a 1440px desktop.
- **Change:** `PublicFaqInquiryModal.svelte` now overrides that limit locally with `sm:max-w-2xl lg:max-w-3xl`. The same component supplies FAQ, inquiry creation/review and thread views on public/applicant mounts. No global dialog defaults, state, authorization, messaging endpoints or launcher behavior changed.
- **Compiled public Chromium checks:** FAQ and inquiry widths **672px at 1440×900**; tablet width **588px at 768×1024**; mobile FAQ/inquiry width **369px at 390×844**, all with zero horizontal modal overflow. Mobile `/apply` retained the synthetic first-name value after help was closed; selecting the exam-schedule preset selected Guidance. At **1280×600**, the settled inquiry modal measured **672×540px**, top/bottom **30/570px**, with vertical scrolling. Desktop/mobile browser errors were empty. Public FAQ data currently renders its truthful no-published-answers state; no FAQ seeds or inquiry messages were created for this check.
- **Verification:** existing `public-faq-inquiry-modal-and-presets.test.ts` **6 passed**; production Vite build passed in **1m 3s**; Impeccable detector returned no findings. Scoped ESLint remains failing on the existing unkeyed field-error `{#each}` and pre-existing style diagnostics (1 error, 37 warnings); those unrelated statements were not changed or suppressed.
- **Rollout/recreation:** run `npm run build -- --outDir storage/app/nexiam-faq-responsive-build-20261018` from `system/`; copy its hashed assets additively into `storage/app/nexiam-public-build/assets/` and `public/build/assets/`, then install the generated manifest into each build root. Existing hashed assets are retained. The public container uses the existing persistent `nexiam-public-build` mount. No migration, reset, seeding or applicant login is needed; open `/` or `/apply` and use the existing help launcher. Existing staff/applicant seed credentials above are unchanged. Authenticated browser acceptance was not repeated for this CSS-only shared-component change.

## Founder-requested inquiry demo banner removal — 2026-10-19

- Removed the conditional Demo / invented-details banner from `OfficeInquiryWorkspace.svelte` and `PublicFaqInquiryModal.svelte`. It appeared when `synthetic_only` was true. Founder-requested presentation-only override; authorization, messaging requests, persistence and existing composer helper text unchanged.
- Existing inquiry component suite: **6 passed**. Production Vite build: **1m 10s**, with existing unrelated Svelte and chunk-size warnings.
- Recreation: from `system/`, run `npm run build -- --outDir storage/app/inquiry-notice-removal-build`; copy hashed assets additively and install its manifest into `public/build/` and `storage/app/nexiam-public-build/`, preserving old assets. Both build roots updated.
- Actual compiled Chromium: local `/apply` desktop and public-container `/apply` at 390px render the inquiry form without the banner; screenshots inspected. No inquiry submitted, seed/reset/migration or credential changes; existing logins and feature paths above remain valid. Office workspace exercised by existing component suite, not a fresh authenticated browser session.
- Separate pre-existing `/apply` inline “FAQs & Ask an Office” trigger threw `dispatchEvent is not a function` before rollout; verification used the floating help launcher. Not repaired by this banner-only change.
