# E2 Epics and Stories — Connected Admission-to-Release Slice

**Status:** ACTIVE — story package for OpenSpec handoff  
**Date:** 2026-08-05  
**PRD:** [`prd.md`](prd.md)  
**UX catalog:** [`e2-page-state-catalog.md`](e2-page-state-catalog.md)  
**Legacy traces:** [`legacy-reference/08-e2-connected-slice-trace.md`](legacy-reference/08-e2-connected-slice-trace.md)  
**Slice acceptance:** [GF-11](greenfield-foundation/11-connected-vertical-slice-and-acceptance.md)

Story readiness follows master §11. Active OpenSpec: `e2-connected-admission-release-slice`. **Parallel rule:** when a feature lands in `system/`, update the matching story here in the same change — field contracts, dispositions, and GWT — so later review has decisions recorded beside the code.

## Coverage map

| Epic | Stories | Primary REQ-VS | Primary FR |
|---|---|---|---|
| E2-E1 Foundation continuity | E2-S01 | 001, 016 | FR-065 |
| E2-E2 Admission intake & identity | E2-S02–S05 | 002–004, 019 | FR-002–007 |
| E2-E3 Exam session & proctor | E2-S06–S09 | 005–007, 020 | FR-008–016 |
| E2-E4 Grading (manual) | E2-S10–S12 | 008–009, 017, 021 | FR-017, FR-041 |
| E2-E5 Consultation & release | E2-S13–S16 | 011–015, 022–023 | FR-018–032 |
| E2-E6 UX / a11y / audit evidence | E2-S17–S20 | 015, 018, 026–032 | FR-033, FR-062 |
| E2-E7 Gated holds (non-coding) | E2-S21 | 010, 024–025, 029 | Tier B/C |

**FR→epic coverage (slice):** all COMMITTED Tier A journey FRs mapped; gated Tier B/C explicitly held in E2-S21.

---

## Epic E2-E1 — Foundation continuity

### E2-S01 — Deterministic seed supports the connected journey
- **Value:** Demo/QA can recreate the same actors and starting state.
- **FR/BR:** FR-065; REQ-VS-001, 016; BR-001
- **Disposition:** REWRITE (ops path from E0/E1)
- **Authz:** ops only; no applicant data leak in seed logs
- **Pages:** P-OPS-01
- **States:** ready / failed migration
- **GWT:**
  - Given empty approved DB, When `foundation:reset` runs, Then seeded actors/refs match fixture version (SCN-VS-016).
  - Given reset, When staff logs in, Then `/staff` ready without prior journey residue.
- **Tests:** Pest feature reset/seed; existing E1 auth smoke extended.

---

## Epic E2-E2 — Admission intake and identity

### E2-S02 — Submit cycle-scoped admission attempt
- **Status:** IMPLEMENTED (intake field expansion 2026-08-05)
- **FR/BR:** FR-001, FR-002, FR-004; REQ-VS-004, 019; SCN-VS-001/002/003
- **Disposition:** REWRITE — `SubmitAdmissionAttempt` + `AdmissionIntakeData`
- **Authz:** public submit within published window
- **Pages:** `/` Home (product landing), P-PUB-01 `/apply`, confirmation
- **Capability:** public route (no staff capability); server validates window/programs
- **Tx/audit:** atomic ApplicantIdentity + AdmissionAttempt + audit; hashed access challenge; after-commit notify outbox
- **Intake field contract (legacy → greenfield):**
  - PRESERVE: first/middle/last/suffix, email, birthdate, sex, applicant_type (`new`|`transferee`), last_school_enrolled, strand/previous course, gwa, phone, address_line/city/province/zip_code, terms_accepted with **Privacy Policy hyperlink+dialog** (legacy), three ordered program preferences (distinct)
  - TARGET UI refinement (`applicant-intake-form-inputs`): show public birthdate as `MM-DD-YYYY` but send the existing ISO date; use PSGC-only geographic selection on `/apply` while staff correction retains manual fallback; provide source-dated, searchable non-gating school and academic-history suggestions with unlisted freeform text accepted. Distinguish current SSHS tracks/clusters from legacy strands/specializations. Existing text fields remain the stored values.
  - ADD (D-086): catalog-driven digital grades — `intake_grade_fields` + `admission_attempt_grade_values` (seed GWA/ENG/FIL/MATH/SCI; no hard-coded subject columns; hard-copy Form 138/TOR still required)
  - REWRITE: preferences store `programs.code` (not legacy `courses.id`); no fabricated `@nexiam.local` email; access key hashed only (D-085)
  - REJECT on public path: `accept_immediately`; plaintext access keys in DB; planning/meta copy on product pages
- **GWT:** happy submit with full fields; duplicate identity → conflict; missing preference_1 / terms → validation; confirmation shows reference only (not raw setup token); public birthdate input `MM-DD-YYYY` → ISO request date; `/apply` uses PSGC without manual-mode toggle and does not block optional address on provider failure; searchable school/academic suggestions allow custom text and do not change existing persisted strings
- **Tests:** Pest AdmissionFlowTest + FoundationHealthTest apply page; Playwright pending G4

### E2-S03 — Registrar correct / accept / dismiss / reopen-archive
- **Status:** PARTIAL (2026-08-05) — queue P-REG-01 + detail P-REG-02 scaffolded under `admission-attempt-detail`
- **FR/BR:** FR-003; REQ-VS-004; SCN-VS-004
- **Disposition:** REWRITE — Correct/Accept/Dismiss/reopen/archive; split in-place Correct vs Request correction
- **Authz:** Registrar capabilities; deny Guidance/Program Head/Applicant (SCN-VS-004)
- **Pages:** P-REG-01 `/admissions`, P-REG-02 `/admissions/{id}`
- **States:** conflict (stale version), validation, denied(403), success; Dialog confirm for dismiss/request/archive/reopen
- **Contract:**
  - PRESERVE: list Accept/Dismiss only on pending; detail action bar; reopen non-destructive
  - REWRITE: CapabilityAuthorizer; optimistic `version`; `CorrectAdmissionAttempt` stays in status; `RequestApplicationCorrection` pending→needs_correction with reason (D-074 scaffold); Archive detail-only not list peer of Accept
  - LANDED: applicant resubmit portal (`/applicant/applications/{id}/correct`); registrar reissue access key on detail
  - DEFER: bulk; slip print; full pipeline milestone chrome; Nexi forgot-key
- **GWT:** show payload; unauthorized deny; request correction → needs_correction + audit; in-place correct stays pending; stale version errors
- **Tests:** Pest AdmissionListTest + AdmissionDetailTest; Playwright pending G4

### E2-S04 — Applicant access key and portal login (D-085)
- **Status:** IMPLEMENTED (2026-08-05) — access key + birthdate (D-085)
- **FR/BR:** FR-005–007; REQ-VS-002, 019; **D-085 / D-AUTH-01**
- **Disposition:** REWRITE — hashed durable access key + birthdate login
- **Pages:** confirmation (key claim), P-APP-01 `/applicant/login`, portal
- **Authz:** public login; portal own-record only after session
- **Contract:**
  - PRESERVE: post-submit access before acceptance; email backup of key
  - REWRITE: confirmation shows key once + Save on this device + continue with birthdate; login = key + birthdate; public birthdate controls display `MM-DD-YYYY` and submit the existing ISO `YYYY-MM-DD` contract
  - REJECT: free-form password setup; birthday-only auth; key-only auth; forcing email before first portal entry
  - LANDED: staff reissue on P-REG-02 (revoke prior hashes + mint once)
  - DEFER: Nexi forgot-key request
- **GWT:** submit → confirmation key (hidden by default, ABCD-EFGH); confirmation and `/applicant/login` accept `MM-DD-YYYY` and send canonical ISO to existing date validation/authentication; save-device stores key only; login with key+birthdate enters portal; **Sign out** returns to applicant login; wrong birthdate fails; key alone fails; hash-only storage; acceptance independence
- **Tests:** Pest auth lifecycle; portal own-record; no plaintext key in DB

### E2-S05 — Own-record isolation on applicant portal
- **FR/BR:** FR-029, FR-033; REQ-VS-003
- **Disposition:** REWRITE — CapabilityAuthorizer scopes
- **Pages:** P-APP-02
- **GWT:** Applicant A cannot read Applicant B; cross-scope staff denied
- **Tests:** Pest scope denial suite

---

## Epic E2-E3 — Exam session and proctor duty

### E2-S06 — Create, assign, auto-distribute, and publish exam sessions
- **FR/BR:** FR-008–012; REQ-VS-005; REQ-EXAM-002/003/004/008; SCN-VS-005
- **Disposition:** PRESERVE the legacy scheduling index, filters, separate create/edit/detail pages, capacity cues, and single-applicant assignment fallback; REWRITE cohort planning, authorization, concurrency, provenance, and stale-preview handling. Legacy has no safe cohort operation.
- **Pages:** P-EXM-01 (`/exams/sessions` index + Auto-Distribute modal), P-EXM-02 (session detail); consultation parity uses its existing scheduling index.
- **Capability:** `guidance.exam.schedule` for exams; `guidance.consultation.plan` for consultations. CapabilityAuthorizer remains the decision authority.
- **GWT:** Given one cycle's eligible unassigned pool and selected draft staff-only sessions, when authorized staff preview FCFS/alphabetical/program ordering with sequential/balanced packing, then the server returns a deterministic versioned plan without writing assignments.
- **GWT:** Given an unchanged reviewed plan, when staff commit, then assignments, origin metadata, touched-session versions, and one aggregate audit event commit atomically; if pool/session/capacity state changed, nothing writes and the modal requires a fresh preview.
- **GWT:** Given published, reservation-open, in-progress, full, terminal, or cross-cycle sessions, when the index/modal projects targets, then they remain visible with an explanatory ineligible state and cannot be selected.
- **GWT:** Given continuous auto-assign is enabled on an eligible draft staff-only session, when acceptance/result-readiness commits, then the earliest eligible session may receive the attempt; no capacity leaves the source transition committed and the attempt in the pool.
- **Page states:** loading/skeleton, empty pool, no eligible targets, preview ready, partial-capacity remainder, stale-plan conflict/reload, validation/denied, commit in progress, success summary, and retryable operational error. Dialog is keyboard/focus managed and responsive.
- **Transaction/recovery:** domain-plus-cycle planning mutex; session-first ascending locks then candidate locks; exact pool fingerprint and plan hash; idempotent continuous/no-capacity handling; automated reconsideration closes batch/continuous assignments but preserves history.
- **Tests:** focused PostgreSQL/Pest determinism, capacity, mixed-cycle, stale-plan, audit, mutex/race, after-commit, and reconsideration coverage; Playwright exam/consultation modal states and seeded happy paths.

### E2-S07 — Assign and revoke contextual proctor duty
- **FR/BR:** FR-013; REQ-VS-006; SCN-VS-006
- **Disposition:** REWRITE — not permanent Proctor role
- **Pages:** P-EXM-02, P-PRC-01
- **GWT:** assigned staff can operate; revoke immediately denies; close removes duty
- **Tests:** Pest duty lifecycle

### E2-S08 — Attendance and submission idempotency
- **FR/BR:** FR-015; REQ-VS-007; SCN-VS-007
- **Pages:** P-PRC-01
- **GWT:** repeat same idempotency key → same outcome, no duplicate; outside window denied
- **Tests:** Pest idempotency

### E2-S09 — Extend deadline and close opens grading once
- **FR/BR:** FR-014, FR-016; REQ-VS-020; SCN-VS-017
- **Pages:** P-PRC-01, P-PRC-02
- **GWT:** effective deadline applies; manual/scheduler close race reconciles; grading opens exactly once
- **Tests:** Pest race; scheduler feature

---

## Epic E2-E4 — Manual grading

### E2-S10 — Manual multi-area score entry without inference
- **FR/BR:** FR-017, FR-041; REQ-VS-008, 017, 021; SCN-VS-008
- **Pages:** P-GRD-01
- **GWT:** provider down → ModeBanner degraded; manual scores commit transactionally
- **Tests:** Pest with inference disabled

### E2-S11 — Block incomplete finalization
- **FR/BR:** FR-017; REQ-VS-009; SCN-VS-010
- **Pages:** P-GRD-02
- **GWT:** missing aptitude area fails atomically; no scored projection advance
- **Tests:** Pest finalize guard

### E2-S12 — Staged import seam (minimal) with manual fallback
- **FR/BR:** NFR-023; REQ-VS-021; SCN-VS-018
- **Disposition:** REWRITE minimal seam; OMR SPIKE held
- **Pages:** P-GRD-01 (optional import panel) or DEFER UI if seam-only
- **GWT:** batch identity + row states OR explicit DEFER UI with documented hold pointing to manual path
- **Tests:** Pest batch states if implemented; else story documents DEFER with REQ-VS-008 proof

---

## Epic E2-E5 — Consultation, documents, release, notify

### E2-S13 — Counselor consultation decision & online encounter
- **Value:** Guidance Counselors preserve ordinary F2F counseling and may explicitly start one eligible scheduled/direct applicant online when the cycle policy is On and audited media readiness permits it.
- **FR/BR:** FR-020, FR-021, FR-023, FR-024, FR-048; BR-007, BR-022, BR-024, BR-025, BR-055, BR-072, BR-073, BR-084, BR-085; REQ-VS-011, REQ-VS-014; SCN-VS-011, SCN-VS-019
- **Pages:** Existing P-CON-01 (`Consultation/Dashboard.svelte`, `Consultation/Applicants/Show.svelte`, `Consultation/DailyQueue.svelte`), Release Day Scheduling and its existing session roster, conditional online view, existing Setup policy route `/setup/consultation-policy`.
- **Related unchanged requirement:** FR-085 remains owned by E2-S29; this Release Day change only updates navigation/readiness and does not alter decision-support content or semantics.
- **Legacy disposition:** PRESERVE the five-card decision modal, daily queue/scheduling layout, useful roster affordance, and existing F2F interaction; legacy `Release/` pages are result management/printing, with no day-of-release session monitor or current-print walk-in readiness projection. REWRITE authz/state/transaction boundaries; the new session list is scoped read-only visibility, not an early-start action. The online branch remains explicit and separate.
- **GWT criteria:**
  - **Given** an applicant with finalized grading and a prepared current result document, **when** a counselor records an existing consultation decision, **then** human provenance and pool updates commit atomically without prior result release, and the F2F layout/modal remains unchanged.
  - **Given** a cycle policy Off, **when** staff opens Setup, **then** only the simple toggle is shown (no exception target/date/reason/capacity CRUD), and no online start or entry is permitted.
  - **Given** the toggle On but media readiness false, **when** staff views an eligible applicant, **then** the safe unavailable reason is shown and Start is disabled; server attempts fail safely without encounter or invitation.
  - **Given** toggle On, positive audited media readiness, and an eligible scheduled/direct applicant, **when** the counselor explicitly clicks Start online consultation, **then** a single scoped encounter binds acting counselor, current document, policy version and booking path/window; scheduled path requires an active same-cycle booking, direct path uses bounded configured TTL.
  - **Given** a page GET/refresh or toggle-only update, **when** no explicit start command is submitted, **then** no encounter, token, online invitation, booking conversion or result notice is created.
  - **Given** toggle Off after an encounter exists, **when** access is fenced, **then** media close remains pending until actual control-service acknowledgement, and no disconnect/outcome is fabricated.
  - **Given** an active published/in-progress session outside today in the active cycle, **when** authorized Guidance staff opens Release Day, **then** it appears in the bounded `Other Release Day sessions` disclosure without changing today's counts or schedule; opening its existing roster leaves session status and scheduled time unchanged.
  - **Given** an accepted, finalized walk-in with no active appointment, **when** the current result is prepared and physically confirmed, **then** the queue and direct lookup report `Ready for Release Day`; without current print confirmation, both report `Needs Result Sheet Print`.
  - **Given** Guidance opens the advising workspace directly or from a session roster, **when** breadcrumbs render, **then** they use Release Day/session/applicant-reference vocabulary without old Consultation/Counselling labels; Program Head context remains `My Programs`.
- **Online encounter tests:** Planned Pest coverage for policy version/scope/migration preservation; explicit start eligibility/idempotency/notice timing; readiness failure; F2F unchanged; Off fencing. No test/media readiness evidence is claimed for the online branch.
- **Release Day extension evidence:** See the active `release-day-session-monitoring-and-readiness` OpenSpec and HANDOFF for focused authorization, current-print, consumer, and browser acceptance; this does not close the online encounter gate.

### E2-S14 — Prepare result document snapshot & physical print confirmation
- **Value:** Guidance staff prepares immutable result document snapshots and confirms physical printing independently from rendering pipelines and result release.
- **FR/BR:** FR-030, FR-031; REQ-VS-014, REQ-VS-022, REQ-VS-032; SCN-VS-019
- **Pages:** P-REL-01 (`Release/PrintBatch.svelte`, `Release/ResultSheet*.svelte`)
- **Legacy disposition:** PRESERVE batch and single print management affordances; REWRITE physical evidence tracking into append-only receipts; REJECT online print restrictions.
- **GWT criteria:**
  - **Given** an attempt with finalized scores,
  - **When** staff executes `PrepareResultDocument`,
  - **Then** the system freezes all applicant-safe variables and template source digest into `ResultDocument`, updating `current_result_document_id` under attempt lock.
  - **When** background PDF rendering completes,
  - **Then** the artifact manifest records PDF path and checksum, but zero print receipts are created.
  - **When** staff confirms physical paper printing via `MarkResultSheetsPrinted`,
  - **Then** an append-only receipt is added to `result_document_print_receipts` and a `result.paper_ready.v1` event is emitted.
  - **When** staff prints a sheet for an online candidate or unreleased candidate,
  - **Then** print confirmation succeeds without altering consultation medium or forcing digital release.
- **Tests:** Pest `ResultDocumentAuthorityTest`, `ResultSheetPrintedTrackingTest`, `PrintJobItemsTest`

### E2-S15 — Multi-channel result delivery, portal retrieval & decoupled notices
- **Value:** Authorized staff delivers result sheets across explicit channels (`physical`, `portal`, `email`), applicants retrieve official sheets securely, and notifications remain decoupled and truthful.
- **FR/BR:** FR-032; REQ-VS-012, REQ-VS-013, REQ-VS-023, REQ-VS-030; SCN-VS-012, SCN-VS-020
- **Pages:** P-REL-02 (`Release/Index.svelte`, `Release/DeliverModal.svelte`), P-APP-03/04 (`Applicant/Portal.svelte`)
- **Legacy disposition:** REWRITE release from an overloaded boolean/mode into an attributable multi-channel ledger.
- **GWT criteria:**
  - **Given** an attempt with current print confirmation and a recorded consultation decision,
  - **When** staff attests physical paper handover on the release delivery interface,
  - **Then** a `physical` channel release is recorded linking print receipt and consultation encounter.
  - **When** staff issues an official result sheet via the `portal` channel,
  - **Then** a `portal` channel release is created and `result.digital_issued.v1` is enqueued with a secure portal link (no raw attachments).
  - **When** an authenticated applicant accesses their portal,
  - **Then** official PDF download is enabled only if an active `portal` release exists for their current document, verified against manifest checksum.
  - **When** appointment booking changes occur,
  - **Then** generation-bound consultation events emit without claiming paper readiness.
- **Tests:** Pest `ConsultationReleaseAuthorityTest`, `ReleaseFlowTest`, `ConsultationDeliveryNotificationsTest`

### E2-S16 — Reverse / unrelease & delivery retraction preserves history
- **Value:** Staff can retract accidental deliveries or supersede documents with full audit trail preservation.
- **FR/BR:** REQ-VS-012; SCN-VS-013
- **Pages:** P-REL-02 (`Release/Index.svelte`)
- **Legacy disposition:** PRESERVE retraction audit trail; REWRITE to ensure retraction of digital channels never erases physical handover facts.
- **GWT criteria:**
  - **Given** an active result delivery release,
  - **When** authorized staff submits a retraction command with a mandatory reason,
  - **Then** the release is marked retracted with actor, timestamp, and reason; applicant portal download access is immediately fenced; and physical handover receipts remain historically true.
  - **When** a score correction creates a successor `ResultDocument`,
  - **Then** prior print receipts cease to be current print evidence, requiring re-confirmation of the new sheet.
- **Tests:** Pest `ConsultationReleaseAuthorityTest`, `ReleaseFlowTest`
### E2-S33 — Author versioned notices with an optional official document
- **Value:** Registrar/Guidance staff compose friendly messages directly and edit eligible PDF documents separately with familiar sheet-builder controls, real PDF previews and recognizable thumbnails—not a mixed email/paper workspace.
- **Status / authority:** Tasks11.9/11.10 implementation cuts are recorded; bounded Task11.11 acceptance remains OPEN. The 2026-10-07 confirmed plan is planning only: direct compact-list→existing-message entry, desktop Option A side-by-side, mobile 390px Write/Preview, one Check preview orchestration, policy separate, eligible-only exact attachment pin, and notice-owned `PhysicalDocument` host embedding the standard ResultSheetStudio/canvas. Ordinary ResultSheetTemplateEditor/report/result authority, persistence, authorization and lifecycle remain unchanged; they do not provide notice authority or persistence. Option B/new builder are rejected. Tasks11.13–11.16 remain unchecked pending actual-transport regressions and serial real-UI cancellation/permit tracers. The known read-only attachment-check HTTP 422 (“The idempotency key field is required”) and schema-1 saved-body projection defect are implementation-pending; source presence or an expected-422 diagnostic is not acceptance. HANDOFF§24 records ordering/non-goals. No acceptance or implementation is implied.
- **Trace / disposition (existing IDs):** `PRESERVE` legacy list-first and independent document-edit/Word/token/analysis/PDF feel in `legacy_codebase/application/resources/js/Pages/Admin/ResultSheetTemplates/{Index,Create,Edit}.svelte` and `legacy_codebase/application/app/Http/Controllers/Admin/ResultSheetTemplateController.php`; `REWRITE` old role/storage/auth/state boundaries through GF-19/20/21/22; retain canonical families, not arbitrary named variants/delete/deactivate. Requirements: REQ-DOC-001/003, REQ-COMM-001, REQ-SEC-001/002, REQ-UX-003/004/008/009/012; FR-024/027/031/032/035; BR-007/014/015.
- **Coverage:** actual producer classes remain7 configured read-only builtin,8 email-only,3 optional-PDF. Eligibility stays admissions/accepted (`admission.accepted.v1`), examination/session-published (`exam.session_published.v1`), results/released-online (actual `result.released.v1` + `result.released.online`). Mail suppression does not reclassify; face-to-face/reminder/unlisted events stay PDF-free.
- **Routes / frontend use cases:** Domain list actionable row → existing message directly; no mandatory family workspace. History/version comparison is secondary. `F/edit` is direct friendly composer with subject/title≤255, caption≤500, bounded rich formatting/typed fields/real images, live Email/Portal preview and Review & publish. Option A desktop side-by-side, 390px Write/Preview. One Check preview action; backend proofs remain independent. Policy is separate and eligible attachment is explicit exact-version only. `F/document/edit` is hosted by notice `PhysicalDocument` using standard ResultSheetStudio/canvas and actual-PDF gates; ordinary ResultSheetTemplateEditor/report/result routes and lifecycle remain unchanged.
- **Independent state / versions:** new notice-content-3 message drafts/immutable versions own message content and nullable exact ready same-family document_revision_id; separate document drafts/immutable ready versions own physical source/paper/catalog/compiler/render pins. Gm/Gd generations/locks/operation scopes are independent. Saving a document version does not dirty/conflict another message, send/publish it or change its selected attachment; new-version adoption is explicit. Message publication atomically pins fresh valid selected references under current auth/revisions/receipts/audit.
- **Document preview / thumbnail:** reuse existing original-DOCX filler/LibreOffice or physical compiler/PDF renderer and DocumentThumbnailService/PdfThumbnailRasterizer first-page PNG. Private cache uses notice-owned numeric artifact IDs and validated independent namespaces/render/catalog/synthetic-context digest, never UUID casts, mutable report IDs or whole-message hash. Fresh full-source PNG/PDF access; stale jobs/foreign bytes denied. Thumbnail is presentation-only, not valid-PDF proof; unavailable thumbnail has honest placeholder/PDF fallback. No live applicant facts or email projections in thumbnail caches.
- **Source and blank-output gate:** empty drafts may be saved, but zero printable components/nonmeaningful source/missing required typed fields cannot obtain current PDF success, ready version or attached publication. Require canonical `application_no` for permit/offer; preserve scorecard `applicant_reference` plus aliases. Other allowlisted fields stay customizable/recommended; `preferred_program` is not an admission promise. No byte-size/pdftotext-only/fake-valid/thumbnail shortcut. New Word is safe private checksum-bound document-only for all3eligible families, not email conversion. Preserve package/MIME/dimension/bounds/link/no-external-fetch protections and old imported rich content/source/report/review as history/mapped work without flattening or silently waiving unresolved migration review.
- **Scopes:** GF-21 CapabilityAuthorizer remains authority. Admissions registrar.setup.manage/Registrar; Exam guidance.exam.schedule/Guidance; Results full message/document/PNG/PDF/source/history/test/mutations guidance.results.release/Guidance. Metadata domain/workspace lists allow assessment.catalog OR results.release only and omit private copy/assets/context/bytes/thumbnail/editor/preview links. No report role or UI flag expands access.
- **Independent current checks / friendly recovery:** email/body/image changes affect Email; caption affects Portal; shared subject/action affects both; document changes affect its PDF/thumbnail; explicit pin changes affect attachment binding. Current server proofs bind output/digest/renderer/context, not unrelated changing lock/whole-message hash. Late async output cannot be Current. Save/reconcile before Edit document; failure/unknown/conflict retains typing and safe stay/return/native Back. Plain states and associated focused errors; mobile Write/Preview and persistent keyboard-accessible actions without horizontal overflow.
- **Delivery / scorecard authority:** new notice-delivery-3 freezes message+exact document/source/render pins, actual per-recipient facts and independently safe portal; no render/asset/provider/thumbnail I/O before producer commit or latest/current-fact substitution on retry. Missing email context/postcommit failures stay truthful email-only, required inbox/domain stays authoritative; atomic serialization/receipt/audit failure still aborts. Scores remain absent from general message/portal and derive only from canonical immutable released-result binding in authorized document output. No scoring/release authority in either editor.
- **Historical preservation:** additive mappings retain original publication IDs/hashes/version numbering, sole drafts, original Word/images/report/ack refs, old renderer/schema1/2 behavior and frozen delivery semantics. Older HANDOFF/checkpoint snapshots counted eight reminder/permit delivered rows; the latest read-only current record is 14. Neither count indicates a new resend during the verification. No reset/republish/resend was performed. Current combined editor/email Word paths are removed from current authoring; required history/replay compatibility remains, not an alias to the old editor.
- **GWT:**
  - Given an email-only reminder, When staff opens Edit message and edits body/image, Then it immediately offers real message composition/live preview/save/reload/review without Word/PDF, and unrelated Portal proof stays current.
  - Given a permit message pinned to document2, When staff edits/saves document3 separately, Then message/pin/current Email/Portal remain unchanged; only explicit Use3 plus later message publication adopts3 for future events.
  - Given an original Word source or builder, When staff needs PDF authoring, Then the document entry/source choice is visible before authoring and actual PDF/thumb is available without late Verify switching or “Build email” labels.
  - Given a zero-component or required-missing document, When preview/ready save/attachment publication is requested, Then server rejects with actionable no-write/no-success-audit state rather than Checked/Ready from a blank page.
  - Given a valid PDF and failed thumbnail renderer, When the family card loads, Then honest placeholder/PDF access remains; a foreign/stale thumbnail cannot replace the current scoped image or certify readiness.
  - Given a legacy rich message/Word/image/source-only scorecard draft, When mapped into separate authoring, Then supported content and retained references remain intact and unresolved migration review is explicit, with no source reimport or old-row rewrite.
  - Given metadata-only Results or a builtin family, When direct editor/source/PNG/PDF/upload/test/publication is forged, Then scope/class rejects without private content or new state; configured builtin history stays read-only.
  - Given unknown save/native Back or document navigation while dirty, When staff stays or reconciliation fails, Then the same safe text persists and Saved/Published/Sent is never fabricated.
  - Given a new scoped event, When dispatch/send/retry occurs, Then frozen message/document/actual recipient and portal pins preserve policy/dedupe/privacy and historical schemas without latest lookup or new score authority.
- **Acceptance:** implementation cuts11.9/11.10 are complete, but this story is not fully accepted. Accepted-v1 history controls were corrected and rechecked; the regression fixture correction reported1 passed/5 skipped. Task11.11 remains open for the real browser PDF/thumbnail/ready/pin journey and recorded founder acceptance. The current handoff distinguishes actual read-only browser checks and isolated real PDF/PNG tests from unexercised live result delivery; see HANDOFF §22.

## Epic E2-E6 — Cross-cutting UX, a11y, audit

### E2-S17 — Connected pages expose explicit page_state model
- **FR/BR:** FR-062; REQ-VS-026, 028
- **Pages:** all P-* journey pages
- **GWT:** each page demonstrates loading/empty/denied/validation/error/conflict/degraded as applicable; failure ≠ empty success
- **Tests:** Pest Inertia props; Playwright state fixtures

### E2-S18 — Breadcrumbs, responsive, keyboard
- **FR/BR:** REQ-VS-027, 031
- **Pages:** staff + applicant multi-step
- **GWT:** server breadcrumbs; narrow drawer; keyboard dialogs/filters/tables
- **Tests:** Playwright a11y/responsive

### E2-S19 — Notification center and toast truthfulness
- **FR/BR:** REQ-VS-030; NFR-055
- **Kit:** ToastManager
- **GWT:** dedupe; never claim Sent/Released without evidence; SR live regions
- **Tests:** Vitest toast helpers; Playwright notify

### E2-S20 — Audit attribution and tamper evidence
- **FR/BR:** FR-034; REQ-VS-015; SCN-VS-015
- **Pages:** P-AUD-01
- **GWT:** critical events attributable/redacted; tamper fixture fails verify
- **Tests:** Pest audit chain

### E2-S20b — Browser journey quality gate
- **FR/BR:** REQ-VS-018
- **GWT:** connected Playwright journeys leave no unhandled console errors or failed required requests
- **Tests:** Playwright report artifact

---

## Epic E2-E7 — Gated capability promotion

### E2-S21 — Development-qualified OMRChecker proposals with production hold
- **Status:** ACTIVE PHASE B PLAN — Phase A fake-provider capture shipped 2026-08-12
- **FR/BR:** FR-039–041; NFR-041; BR-031, BR-035, BR-054, BR-060; REQ-VS-010, 032
- **Value:** Test Administrators can develop and evaluate real marked-sheet proposals without making the detector a grading authority or falsely granting production clearance.
- **Disposition:** REWRITE legacy automated-OMR goal; PRESERVE shipped capture/gallery/review shape; SPIKE pinned native-bundle activation, headless isolated detection, and aligned evidence; DEFER calibrated confidence, automatic acceptance, Batch/offline/multi-page/free-form OCR.
- **Authz:** existing dedicated OMR capability plus session/sensitivity/lifecycle scope; worker repeats authority before invocation and cannot bind or score.
- **Pages:** P-OMR-01 capture/gallery and P-OMR-02 sheet review; ordinary P-GRD-01 manual scoring remains the complete fallback.
- **State/transaction:** upload creates one durable per-sheet run after commit; provider call occurs outside locks; persistence requires current run/claim/version; human review remains mandatory.
- **GWT:** Given the generated pack and matching development qualification, When Manual/Auto capture uses OMRChecker, Then observed marks reach review through the existing UI and NEXIAM alone derives correctness/scores.
- **GWT:** Given ambiguous marks, identity conflict, worker outage, timeout, malformed output, stale result, or revoked authority, When analysis executes, Then no score is written and a truthful retry/manual path remains.
- **GWT:** Given only synthetic benchmark evidence, When production selects OMRChecker, Then readiness fails closed with no fake fallback.
- **Tests:** Pest activation/envelope/run/adapter/state tests; Python native-bundle activation/worker/fixture tests; reproducible benchmark; Chromium Manual/Auto/outage proof.

### E2-S22 — Keep remaining gated capabilities explicit
- **Covers:** REQ-VS-024 (RAG), real provider/SDK activation (BR-022), and expanded analytics/exports beyond D-ROLE-05/D-080/D-090.
- **Disposition:** SPIKE/DEFER/EVIDENCE HOLD per [`08-e2-connected-slice-trace.md`](legacy-reference/08-e2-connected-slice-trace.md) and `2026-08-15-admission-model-program-head`.
- **Acceptance:** engine/provider holds remain documented; current consultation visualization uses only real released/application/consultation evidence; Nexi chrome remains presentation-only.

## Epic E2-E8 — Admission support, program choice, and Program Head

**Status:** APPROVED PLAN 2026-08-15 — implementation queued behind the sole active OMR cut.

### E2-S23 — Promote capabilities and canonical admission-support states
- **Covers:** FR-077–085; REQ-REP-003–010; D-ROLE-05/D-080/D-089–D-093.
- **Acceptance:** capability rows, grants, state tables, constraints, projections, audit names, and denied-path tests exist before UI.

### E2-S24 — Guidance pool and applicant program selection
- **Covers:** FR-078–080; REQ-REP-004/005.
- **Acceptance:** initial Guidance finalization atomically appends immutable pool/options + attributable pending advised default + FCFS reservation; applicant may acknowledge or transfer; commitment/idempotency guards prevent duplicate/overbook; later pool versions retain standing choice; paper finalization owns out-of-pool/quota variance.

### E2-S25 — Program Head dashboard and canonical lists
- **Covers:** FR-036/038/053; REQ-REP-001/005.
- **Acceptance:** own-program metrics + Potential/Upcoming/Follow-up/Enrolling/Enrolled lists show definition/source/freshness/basis tags; cross-program access denied.

### E2-S26 — Tiered candidate and protected record access
- **Covers:** FR-037; REQ-REP-006; D-080.
- **Acceptance:** Potential summary is minimal; protected view requires released result + strong assigned-program relationship; other program options/history and raw artifacts are absent; audit + applicant access history/notice emitted.

### E2-S27 — Follow-up, PH decline, and reconsideration
- **Covers:** FR-081; REQ-REP-007; D-089.
- **Acceptance:** normal processing needs no PH action; direct PH selection decline is pre-enrolling; Guidance opens an edge follow-up before enrolling, assigned PH resolves it during enrolling, and it blocks enrolled only; decline writes canonical outcome/releases quota; reasons/audit/notices and overlap/race guards required.

### E2-S28 — Bounded admission-support messaging
- **Covers:** FR-054/082; D-092.
- **Acceptance:** PH↔Guidance and current-selection/follow-up PH↔applicant threads enforce participants/scope; potential-only outreach denied; UI/server states are unread/ready/denied without a general inbox.

### E2-S29 — Consultation-embedded admission-support visualization
- **Covers:** FR-048–052/085; REQ-REP-010; D-093.
- **Acceptance:** existing consultation selected-attempt workspace shows real released-score charts + same-value table, preferences, structured consultation evidence, independent future-analysis regions, and human decision/pool/follow-up/history; no provider/fake engine ships; YuKee and deterministic/rule-based plugins remain separate deferred changes; PH Tier B reuse remains bounded.

### E2-S30 — Registrar admission-completion stamps
- **Covers:** FR-083; REQ-REP-008; D-091.
- **Acceptance:** Registrar starts enrolling on sheet submission after core milestones and may acknowledge the pending default; final enrolled requires terminal edge follow-up + signed-paper verification, records final program even outside pool/quota, releases reservation, reports variance, and enforces split freeze/reversal rules.

### E2-S31 — Universal applicant QR and actor-specific action hub
- **Covers:** FR-084; REQ-REP-009; D-092.
- **Acceptance:** one portal/printed opaque applicant locator contains no sensitive fields, action, destination, or authority; authenticated Registrar, Guidance/TA, and PH receive only ordinary capability/duty/scope-derived destinations through scanner/manual fallback; invalid/expired/no-destination states reveal no applicant data; scan never mutates.

### E2-S32 — Demonstration data and end-to-end proof
- **Covers:** all E2-E8 stories.
- **Acceptance:** deterministic founder/demo states—not a fake admission engine—staff/applicant credentials, URLs/reset steps, consultation chart/table and no-analysis evidence, same-QR role-menu isolation, targeted suites + full-suite blocker/status, and Chromium proof are recorded in HANDOFF.

---

## Story ID index

| ID | Title |
|---|---|
| E2-S01 | Deterministic seed |
| E2-S02 | Submit admission attempt |
| E2-S03 | Registrar review commands |
| E2-S04 | Access key + birthdate login (D-085) |
| E2-S05 | Own-record isolation |
| E2-S06 | Exam create/assign/publish |
| E2-S07 | Proctor duty |
| E2-S08 | Attendance/submission |
| E2-S09 | Extend/close/grading-open |
| E2-S10 | Manual scoring |
| E2-S11 | Finalize completeness |
| E2-S12 | Import seam / defer |
| E2-S13 | Consultation |
| E2-S14 | Result document/preview |
| E2-S15 | Release + notify + retrieve |
| E2-S16 | Unrelease |
| E2-S17 | page_state model |
| E2-S18 | Breadcrumb/a11y |
| E2-S19 | Notifications/toasts |
| E2-S20 | Audit evidence |
| E2-S20b | Browser quality |
| E2-S21 | Development-qualified OMRChecker |
| E2-S22 | Remaining gated holds |
| E2-S23 | Promote capabilities and canonical admission-support states |
| E2-S24 | Guidance pool and applicant program selection |
| E2-S25 | Program Head dashboard and canonical lists |
| E2-S26 | Tiered candidate and protected record access |
| E2-S27 | Follow-up, PH decline, and reconsideration |
| E2-S28 | Bounded admission-support messaging |
| E2-S29 | Consultation-embedded admission-support visualization |
| E2-S30 | Registrar admission-completion stamps |
| E2-S31 | Universal applicant QR and actor-specific action hub |
| E2-S32 | Demonstration data and end-to-end proof |
| E2-S33 | Versioned notice authoring and optional official-document delivery bridge |
