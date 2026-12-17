# Traceability Matrix: Consultation Delivery, Print, and Online Cohesion

**Owning Change**: `openspec/changes/consultation-delivery-print-and-online-cohesion/`  
**Governing Plan**: `docs/planning/consultation-print-release-implementation-plan.md`  
**Status**: PLANNING TRACE — original broad exception design is superseded by revised simple-toggle/explicit-start scope; task completion and runtime evidence remain open.

---

## 1. Plan Phase to Task Mapping

| Phase | Description | Task IDs | Target Subsystem / Slices |
|---|---|---|---|
| **P0** | Planning, Traceability, and Contract Baseline | 0.1, 0.2, 0.3, 0.4 | OpenSpec artifacts, GF-12, GF-11, epics-and-stories-e2, plan update |
| **P1** | Document Authority & Print Receipt Core | 1.1, 1.2, 1.3, 1.4, 1.5 | `ResultSheet/`, `Models/`, `Migrations/`, `AttemptResultReadiness` |
| **P2** | Print Workflow Decoupling & Manufacturing Independence | 2.1, 2.2, 2.3, 2.4, 2.5 | `ResultSheet/Actions/`, `Pipeline/`, `ReleasePrintController` |
| **P3** | Consultation core, existing cycle policy toggle, explicit individual starts | 3.1–3.7 plus 8.1, 8.3–8.6, 8.8 | Existing `ConsultationPolicy`, `ManageConsultationPolicyAction`, current decision/readiness and schedule paths |
| **P4** | Notifications & Template Event Cohesion | 4.1, 4.2, 4.3, 4.4, 4.5, 8.6 | Existing notification dispatch/templates and schedule generation |
| **P5** | Media admission/control proof | 5.1–5.6, 8.5, 8.8 | Existing media integration; real Prosody/control capability remains unverified |
| **P6** | Scoped print/setup/online UI | 6.1–6.6, 8.2, 8.7 | Existing `ConsultationPolicyController`, `Setup/ConsultationPolicy.svelte`, consultation applicant views |
| **P7** | Cutover, AI Schemas @2, Seeders & Verification | 7.1, 7.2, 7.3, 7.4, 7.5 | `Capabilities/Handlers/`, `Seeders/`, `Support/E2Helpers`, feature tests |

---

## 2. Requirement and Decision Traceability

| Task ID | Spec Capability & Requirement | Promoted FR / BR | REQ-VS / SCN-VS | Founder Decision | Legacy Evidence Source | Target Implementation File(s) |
|---|---|---|---|---|---|---|
| **1.1** | `result-document-authority`: Current Pointer | FR-030, FR-031 | REQ-VS-014, 032 | D-078 | `migrations/` | `database/migrations/2026_10_04_100000_add_current_document_and_manifest.php` |
| **1.2** | `result-document-authority`: Frozen Snapshot | FR-030 | REQ-VS-014, 022 | D-078, D-080 | `Models/ResultSheet/ResultDocument.php` | `app/Models/ResultSheet/ResultDocument.php`, `AdmissionAttempt.php` |
| **1.3** | `result-document-authority`: Immutability | FR-030, FR-031 | REQ-VS-014, SCN-VS-019 | D-078 | `PrepareResultDocument.php` | `app/ResultSheet/Actions/PrepareResultDocument.php` |
| **1.4** | `result-document-authority`: Readiness Predicate | FR-031 | REQ-VS-014, 032 | D-077, D-078 | `AttemptResultReadiness.php` | `app/Consultation/Support/AttemptResultReadiness.php` |
| **1.5** | `result-document-authority`: Verification | FR-030, FR-031 | REQ-VS-014, 032 | D-078 | `tests/Feature/ResultSheet/` | `tests/Feature/ResultSheet/ResultDocumentAuthorityTest.php` |
| **2.1** | `physical-print-confirmation`: Decoupled Print | FR-030 | REQ-VS-014, SCN-VS-019 | D-077, D-078 | `ReleasePrintController.php` | `app/ResultSheet/Actions/RequestResultSheetPrint.php`, FormRequest |
| **2.2** | `physical-print-confirmation`: Append Receipts | FR-031 | REQ-VS-014, SCN-VS-019 | D-078 | `MarkResultSheetsPrinted.php` | `app/ResultSheet/Actions/MarkResultSheetsPrinted.php`, FormRequest |
| **2.3** | `physical-print-confirmation`: Manufacturing Indep. | FR-030 | REQ-VS-014 | D-078 | `FillAndConvertJob.php` | `app/ResultSheet/Pipeline/FillAndConvertJob.php`, `AssemblePrintJob.php` |
| **2.4** | `physical-print-confirmation`: Batch Receipts | FR-030, FR-031 | REQ-VS-014 | D-077, D-078 | `ReleasePrintController.php` | `app/Http/Controllers/Release/ReleasePrintController.php` |
| **2.5** | `physical-print-confirmation`: Verification | FR-030, FR-031 | REQ-VS-014, SCN-VS-019 | D-078 | `ResultSheetPrintedTrackingTest` | `tests/Feature/ResultSheet/ResultSheetPrintedTrackingTest.php` |
| **3.1** | `result-delivery-channels`: Delivery Ledger | FR-032 | REQ-VS-012, SCN-VS-012 | D-077 | `2026_08_14_200000_add_mode...` | `database/migrations/2026_10_04_110000_create_consultation_cohesion_tables.php` |
| **3.2** | `consultation-policy-and-exceptions`: Existing Policy Model | FR-023 | REQ-VS-011 | D-010 | `Models/Consultation/ConsultationPolicy.php` | Existing `app/Models/Consultation/ConsultationPolicy.php`; additive column rename, no new exception model |
| **3.3** | `consultation-policy-and-exceptions`: Versioned Mode Action | FR-023 | REQ-VS-011 | D-010 | Existing policy action | `ManageConsultationPolicyAction`; `normal_method` and F2F-only `allow_online_exceptions` |
| **3.4** | `consultation-policy-and-exceptions`: F2F Decision | FR-023, FR-048 | REQ-VS-011, SCN-VS-011 | D-010, REV-2.1-05 | `RecordConsultationDecision.php` | `app/Release/Actions/RecordConsultationDecision.php` |
| **3.5** | `result-delivery-channels`: Gate Decoupling | FR-023, BR-084 | REQ-VS-011, 012 | D-089, D-090 | `SetGuidanceProgramPool.php` | `app/Admission/Actions/SetGuidanceProgramPool.php`, `OpenProgramFollowUp.php` |
| **3.6** | Existing consultation scheduling integrity | FR-023 | REQ-VS-011 | D-038, D-040 | Existing reserve/capacity logic | Preserve ordinary F2F room capacity; no online virtual-capacity field |
| **3.7** | `online-consultation-encounter`: Session Cleanup | FR-023 | REQ-VS-011 | D-040, REV-2.1-03 | `CompleteConsultationSession.php`| `app/Consultation/Actions/CompleteConsultationSession.php` |
| **4.1** | `consultation-delivery-notifications`: Gen Column | FR-032 | REQ-VS-013, SCN-VS-012 | D-060 | `consultation_sessions` | `database/migrations/2026_10_04_120000_add_schedule_generation_columns.php` |
| **4.2** | `consultation-delivery-notifications`: Templates | FR-032 | REQ-VS-013, SCN-VS-020 | D-067 | `CommunicationTemplateRegistry` | `app/Notifications/Templates/CommunicationTemplateRegistry.php` |
| **4.3** | `consultation-delivery-notifications`: Validity | FR-032 | REQ-VS-013 | D-060, D-067 | `NotificationBusinessValidity` | `app/Notifications/NotificationBusinessValidity.php` |
| **4.4** | `consultation-delivery-notifications`: Decoupled | FR-032 | REQ-VS-013, SCN-VS-012 | D-060 | `PublishConsultationSession` | `app/Consultation/Actions/PublishConsultationSession.php`, `Cancel...` |
| **4.5** | `consultation-delivery-notifications`: Verif. | FR-032 | REQ-VS-013 | D-060, D-067 | `NotificationFlowTest` | `tests/Feature/Notifications/ConsultationDeliveryNotificationsTest.php` |
| **5.1** | `online-consultation-encounter`: Media readiness | FR-023 | REQ-VS-011 | D-010 | Media configuration/control | Existing config and media adapter; no readiness claim until audited proof |
| **5.2** | `online-consultation-encounter`: Signed token/admission | FR-023 | REQ-VS-011 | D-010 | Existing encounter/media integration | Align to actual existing `JitsiMediaAdapter.php`; named module/control service remains an audited blocker, not a guessed file |
| **5.3** | `online-consultation-encounter`: Close fencing | FR-023 | REQ-VS-011 | D-010 | Existing encounter/media integration | Existing online controller/service callsites to be confirmed; pending until media control acknowledgement |
| **6.1** | `physical-print-confirmation`: Print UI | FR-030 | REQ-VS-014 | D-077, D-078 | `Release/PrintBatch.svelte` | `resources/js/Pages/Release/PrintBatch.svelte`, `ResultSheet*.svelte` |
| **6.2** | `consultation-policy-and-exceptions`: Setup Toggle UI | FR-023 | REQ-VS-011 | D-010 | Existing `ConsultationPolicyController` | `resources/js/Pages/Setup/ConsultationPolicy.svelte`; remove exception controls |
| **6.3** | `online-consultation-encounter`: Explicit Online View | FR-023 | REQ-VS-011 | D-010 | Existing applicant and encounter surfaces | Implement only after actual routes/call components are inspected; no assumed class/path names |
| **6.4** | `result-delivery-channels`: Handover UI | FR-032 | REQ-VS-012 | D-077 | `Release/Index.svelte` | `resources/js/Pages/Release/Index.svelte`, `DeliverModal.svelte` |
| **6.5** | `result-delivery-channels`: Portal Download | FR-032 | REQ-VS-012, SCN-VS-014 | D-025, D-080 | `Applicant/Portal.svelte` | `resources/js/Pages/Applicant/Portal.svelte`, `ApplicantPortalProjection.php` |
| **6.6** | Preserve ordinary F2F | FR-023 | REQ-VS-011 | D-010 | Existing consultation pages | Verify only narrow Setup link/conditional Start change; preserve ordinary layouts and five-card modal |
| **7.1** | Assistant Cutover: Schemas @2 | FR-023, FR-032 | REQ-VS-011, 012 | D-010, D-077 | `CapabilityDefinitions.php` | `app/Application/Capabilities/Definitions/CapabilityDefinitions.php`, handlers |
| **7.2** | Test Support: Decoupled Fixtures | FR-030, FR-032 | REQ-VS-011, 014 | D-078 | `system/tests/Support/E2Helpers`| `tests/Support/E2Helpers.php` |
| **7.3** | Stage Seeders: 4 Paths Demo Data | FR-023, FR-032 | REQ-VS-011, 012 | D-010, D-077 | `SeedConsultationStage.php` | `app/Testing/Seeders/Stages/SeedConsultationStage.php`, etc. |
| **7.4** | Feature Test Migration | FR-023, FR-030, 032 | REQ-VS-011, 012, 014 | D-077, D-078 | `ConsultationReleaseAuthorityTest` | Test suites across `ResultSheet`, `Release`, and `Consultation` |
| **7.5** | End-to-End Contract Verification | All | All | All | Complete pipeline | Full trace verification |

## 3. Revised Simple Online Cut Task Mapping

| Task | Contract | Existing implementation seam |
|---|---|---|
| 8.1 | Migrate mode storage while preserving prior On/Off decisions | Existing policy/model/migrations; Online default, F2F-only permission, historical exception rows retained |
| 8.2 | Setup GET/update: mode, F2F exception flag, version, readiness/reason | Existing policy controller/action and Setup page; Online default, no exception CRUD |
| 8.3 | Settings create no booking conversions, encounters, or results/notices | Mode predicate consumed consistently by policy, Start, token, admission and notification validity |
| 8.4 | Explicit `POST /consultation/applicants/{attempt}/online/start`; `{encounter_id,url,status}` | Shared consultation routes remain sole backend owner's responsibility; endpoint API contract is in `IMPLEMENTATION-CONTRACT.md` §2.7 |
| 8.5 | Positive nonce health and real admission/control, not URL/key presence | Prosody admission/control modules; parent local two-identity decoded-video and exact room-close evidence; remote deployment still requires its own proof |
| 8.6 | Direct-online invite notification only after successful encounter commit | Existing notification dispatcher; no invite/result notice on denied start |
| 8.7 | Subtle Setup link plus conditional explicit Start, no F2F redesign | Existing setup and consultation pages; actual file naming must be inspected before edits |
| 8.8 | Off fences start/token/admission; close remains pending until actual acknowledgement | Existing media integration; no fake service/readiness |
| 8.9 | Handoff limitations and verified seed/login information only | `HANDOFF.md`; current runtime/seed evidence must be verified by implementation owner |

---

## 4. Reviewer Finding Integration Trace

| Finding ID | Reviewer Finding Summary | Spec & Design Section | Task ID | Enforcement Contract |
|---|---|---|---|---|
| **REV-2.1-01** | Prior target exception precedence/uniqueness proposal | Historical reviewer material; superseded by revised simple-toggle scope | Prior tasks 3.1–3.3 | No new exception resolution or CRUD; existing rows historical only. |
| **REV-2.1-02** | Prior virtual capacity proposal | Historical reviewer material; superseded (no online capacity field) | Prior task 3.6 | F2F room capacity remains unchanged; online start uses no new virtual capacity contract. |
| **REV-2.1-03** | Session completion and media-close handling | Online spec, Design §§6/12.3 | 3.7, 5.4, 8.8 | Unfinished encounters close without outcome; media close remains pending until positively acknowledged. |
| **REV-2.1-04** | Consultation cycle mutex proposal | Historical reviewer material, retain where applicable for existing scheduling invariants | Prior task 3.6 | Does not authorize target exception operations. |
| **REV-2.1-05** | Authority split and ordinary F2F immutability | Policy spec, Design §5 | 3.4, 6.6, 8.2/8.7 | F2F forms/modal remain unchanged; only subtle Setup link/conditional explicit Start. |

## 7. Confirmed F2F Portal Copy — Founder Amendment (2026-10-19)

Trace: E2-S13–S16; FR-023/030/031/032, REQ-VS-012/014/022, D-077/078/080, GF-20/21/22/23. Legacy evidence: `legacy_codebase/application/resources/js/Pages/Portal/Dashboard.svelte` result-blocked banner and `resources/js/Pages/Release/Index.svelte` / `app/Http/Controllers/Release/ReleasePrintController.php` result/print workflow. **PRESERVE** existing list/detail, applicant Results controls and ordinary Release Day modal; **REWRITE** automatic portal issuance and artifact/access boundary. Legacy in-person-only banner is not target policy authority.

Given exact-current prepared finalized document and approved F2F outcome, when decision commits, then issuer records attributable portal availability once after verified PDF preparation; if pending, show Preparing without score/PDF exposure until safe issuance. Refer/defer, pre-encounter, wrong owner, stale document, corrupt/missing PDF, revoked authority, rollback and withdrawn access deny; retry does not duplicate or resurrect. Existing physical handover/print evidence remains separate. Existing digital-issuance mail provides an authenticated link only, independently from portal download. Task10.1–10.5 map Actions/queue/artifact helper → own-applicant Results/Release Day/Home → lifecycle/access/notification tests and isolated browser/PDF smoke. No shared-record publication or mass backfill is acceptance evidence.


## 8. Applicant Release Day Reliability and Decision Update (2026-10-19)

Owner task11; founder requests notification after a recorded decision and reports Release Day500. GF-20:128–130 specifies consultation/follow-up/revision notifications; GF-21 own-identity scope, GF-22 page states, FR-023/032 and E2-S13–S16 apply. Existing route test failed with HTTP500 and `App\\Http\\Controllers\\Applicant\\ConsultationEncounter` not found at controller120: missing model import introduced during §10. Legacy `Portal/Dashboard.svelte` in-person banner and `app/Notifications/ResultReleasedF2F.php` provide release-awareness evidence, not a separate confirmed-decision event. **PRESERVE** existing page shape, appointment and legal links; **REPAIR** import and status truth. **REWRITE** decision awareness through the existing durable in-app dispatcher, exact committed decision ID, own recipient, after-commit delivery and latest-decision worker validity; no new mail provider, confidential preview fields or GET-side writes. Approve/modify/override complete; refer/defer remain follow-up. PDF-issued mail stays independent. Acceptance: actual own-applicant page/bell→Release Day→Results flow plus absent/expired online, pending/withdrawn PDF, stale/foreign, replay and rollback regressions.


## 9. Honest program option/confirmation presentation (2026-10-19)

Founder asks whether a chooser should exist only when real alternatives exist. Read-only public attempt28/AY26-00016 has approve, current pool3 with **BEEd only**, a pending Guidance default and no acknowledgement/publication; attempt21 has BSIT only, active Guidance source with no acknowledgement. These facts are not interchangeable. `SetGuidanceProgramPool` records the complete allowed pool and pending default; `AcknowledgeAssistedProgramSelection` records applicant confirmation under `SelectionGuard`. D-090 explicitly forbids inferring applicant acknowledgement from staff presence. Preserve those Actions, quota and history; refine counselor/applicant UI and read-only action eligibility only.

Existing counselor modal already posts `default_program_code` + `pool_options`; its alternate control sits after the full program catalog/notes and auto-selects the first unused catalog entry on Add. Existing ProgramChoice always renders Choose another program even with no alternatives and says acknowledgement optional/no action needed while mutation readiness is not projected. Preserve modal/page shape, make deliberate alternatives discoverable, retain recorded pool on revisit, remove misleading chooser/copy, and expose only existing permitted mutations. Legacy evidence remains Release list/controller and applicant Portal dashboard; no legacy analogue is authority for automatic choice. FR-023/029/032, E2-S13–S16, GF-21/22 and D-090; tests cover zero/one/many options, no silent pool wipe/default addition, blocked prereqs, locked and explicit acknowledgement. Historical missing portal issuance remains separately attributable recovery, not a display patch.

