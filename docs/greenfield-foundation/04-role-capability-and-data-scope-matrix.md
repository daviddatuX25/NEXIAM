# Role, Capability, and Data-Scope Matrix

**Artifact:** NEXIAM-GF-04  
**Status:** DRAFT — REVIEW REQUIRED  
**Purpose:** Replace scattered role-name checks with one proposed capability and scope contract.  
**Default:** Deny unless an approved row grants the action within its scope.

**Founder supersession (2026-10-20):** Proctor duty is historical-only. The earlier DUTY-01/CAP-012–015 assignment and conduct-overlay rows no longer authorize current work. Existing Test Administrator capabilities authorize in-scope exam operations without per-session staff assignment; historical duty rows/audit remain retained. D-015/D-016/D-022 amendment and `exam-monitoring-attendance-and-walkin-accommodation` REQ-MON-007/008 control this cut.


## 1. Matrix vocabulary

- **ALLOW:** May perform the capability across the explicitly named institutional scope.
- **PUBLIC:** Available before authentication only through the explicitly bounded intake contract; grants no protected read scope.
- **OFFICE:** Limited to the actor’s approved office scope.
- **PROGRAM:** Limited to assigned program(s).
- **OWN:** Applicant’s own account/admission attempts/data only.
- **ASSIGNED:** Limited to a specific temporary assignment, such as one exam session.
- **BREAK-GLASS:** Exceptional, reasoned, audited access; not routine authority.
- **DENY:** No access.
- **REVIEW:** Stakeholder/founder decision required.

## 2. Proposed actor catalog

| Actor ID | Proposed actor | Nature | Evaluated | Proposed boundary | Decision |
|---|---|---|---|---|---|
| ACT-01 | Applicant | Base role/account type | Yes | Own portal and own admission data | D-ROLE-01 |
| ACT-02 | Registrar Clerk | Base staff role | Yes | Daily intake and record operations within Registrar scope | D-ROLE-01 |
| ACT-03 | Registrar Administrator | Base staff role | Yes | Registrar oversight, institutional/reference configuration, approvals, and delegated accounts | D-ROLE-01 |
| ACT-04 | Guidance Counselor | Base staff role | Yes | Counseling, scoring, release, and approved assessment capabilities | D-ROLE-01 |
| ACT-05 | Guidance Clerk | Base staff role | Yes | Guidance operational administration and delegated staff authority | D-ROLE-01 |
| ACT-06 | Program Head | Base staff role | Yes | Assigned-program projections; own quota; direct pre-enrolling decline; existing edge-follow-up resolution through enrolling; bounded messaging and Tier B read-only admission-support evidence | D-ROLE-01/D-ROLE-05/D-080/D-087/D-089–D-093 |
| ACT-07 | Staffing/HR Administrator | Personnel lifecycle role | No separate product evaluation | Create/deactivate approved permanent and support-staff accounts and role records; no operational applicant/admission authority; cannot grant Test Administrator/Proctor | D-ROLE-01/D-017/D-019 |
| ACT-08 | Super Admin | System oversight account | No | BREAK-GLASS only if retained; every use reasoned and audited | D-ROLE-04 |
| ACT-09 | Registrar Support Staff | Subordinate/temporary office role | Yes | Explicit Registrar operational subset: delegated intake/correction, accept/dismiss, and status visibility; no Registrar Clerk/Admin setup pages | D-ROLE-01/D-020/D-036 |
| ACT-10 | Guidance Support Staff | Subordinate/temporary office role | Yes | Guidance Clerk responsibilities by default; Test Administrator/Proctor only through explicit overlays | D-ROLE-01/D-015/D-016/D-020 |
| DUTY-01 | Proctor | Temporary contextual duty | No separate role | ASSIGNED examination session only | D-ROLE-02 |
| CAPSET-01 | Test Administration | Explicit capability set | No separate role | Assigned only to approved Guidance actors | D-ROLE-03 |

## 3. Proposed target capability matrix

Abbreviations: APP Applicant, RC Registrar Clerk, RA Registrar Admin, GC Guidance Counselor, GCL Guidance Clerk, PH Program Head, HR Staffing/HR Admin, SA Super Admin. Registrar Support Staff and Guidance Support Staff are not automatically equivalent to RC/GCL; each receives only the explicit overlays in §3.1.

| Capability ID | Capability | APP | RC | RA | GC | GCL | PH | HR | SA | Status/evidence |
|---|---|---|---|---|---|---|---|---|---|---|
| CAP-001 | Create admission attempt | PUBLIC/OWN | DENY | OFFICE | DENY | DENY | DENY | DENY | BREAK-GLASS | Legacy permits public and staff intake; target pre-account identity/account activation follows D-073 |
| CAP-002 | View admission attempt | OWN | OFFICE (admission fields) | OFFICE (admission fields) | OFFICE/REVIEW | OFFICE/REVIEW | PROGRAM tiered candidate/record view | DENY | BREAK-GLASS | D-080 amended: accepted overview; protected record via effective unresolved target-program referral before issuance, or released result plus existing qualifying relationship; raw artifacts remain denied |
| CAP-003 | Correct application data before acceptance | OWN under guard | OFFICE | OFFICE | DENY | DENY | DENY | DENY | BREAK-GLASS | Own-edit freeze after assignment is useful legacy intent |
| CAP-004 | Accept/dismiss application | DENY | OFFICE | OFFICE | DENY | DENY | DENY | DENY | BREAK-GLASS | Registrar Clerk and explicitly authorized Registrar Support Staff may decide within Registrar scope; reason/version/audit required |
| CAP-005 | Reopen/archive/correct accepted attempt | DENY | DENY | OFFICE with reason | DENY | REVIEW | DENY | DENY | BREAK-GLASS | Must be non-destructive |
| CAP-006 | Import applications | DENY | OFFICE | OFFICE | DENY | DENY | DENY | DENY | BREAK-GLASS | Built; requires idempotency and error report |
| CAP-007 | Configure academic cycles/application windows | DENY | OFFICE (approved setup pages) | ALLOW | OFFICE | OFFICE | DENY | DENY | BREAK-GLASS | **D-087 shared setup:** Registrar Clerk/Admin and Guidance Counselor/Clerk may maintain; Support Staff denied; one Setup hub |
| CAP-008 | Configure programs/courses/rooms | DENY | OFFICE (approved setup pages) | ALLOW | OFFICE | OFFICE | PROGRAM read | DENY | BREAK-GLASS | **D-087 shared setup:** rooms and courses interchangeable between Registrar and Guidance; Program Head remains read on programs |
| CAP-009 | Create exam session | DENY | DENY | DENY | OFFICE/CAPSET | OFFICE/CAPSET | PROGRAM read | DENY | BREAK-GLASS | Examination ownership resolves through the concrete holder of Test Administrator capability, not a generic Guidance role |
| CAP-010 | Assign applicants to session | DENY | DENY | DENY | OFFICE/CAPSET | OFFICE/CAPSET | DENY | DENY | BREAK-GLASS | Includes applicant-reservation finalization and authorized manual late-cohort assignment; transactional eligibility/capacity required |
| CAP-011 | Publish/unpublish/cancel/reopen session | DENY | DENY | DENY | OFFICE/CAPSET | OFFICE/CAPSET | PROGRAM read | DENY | BREAK-GLASS | Reversal requires reason/audit; applicant notification follows publication |
| CAP-012 | Assign/revoke Proctor duty | DENY | DENY | DENY | CAPSET | CAPSET | DENY | DENY | BREAK-GLASS | Only the authorized Test Administrator capability holder may assign/revoke session-scoped Proctor duty |
| CAP-013 | View assigned proctor roster | DENY | DENY | REVIEW | ASSIGNED/office | ASSIGNED/office | DENY | DENY | BREAK-GLASS | Proctor scope is session assignment only |
| CAP-014 | Start/monitor/close assigned session | DENY | DENY | DENY | OFFICE/CAPSET | ASSIGNED | DENY | DENY | BREAK-GLASS | Test Administrator may manage within authorized scope; Proctor remains ASSIGNED; force-open/close uses the approved effective window |
| CAP-015 | Record attendance/submission | DENY | DENY | DENY | ASSIGNED | ASSIGNED | DENY | DENY | BREAK-GLASS | Idempotent session command |
| CAP-016 | Configure aptitude areas/rubrics | DENY | DENY | DENY | OFFICE | OFFICE | PROGRAM read | DENY | BREAK-GLASS | Guidance-owned proposed default |
| CAP-017 | Import/enter/correct scores | DENY | DENY | DENY | OFFICE/CAPSET | OFFICE/CAPSET | DENY | DENY | BREAK-GLASS | Active legacy routes grant Super Admin/Test Administrator; target counselor/admin capability and corrections require D-076 |
| CAP-018 | Finalize/reopen grading | DENY | DENY | DENY | OFFICE/CAPSET | OFFICE/CAPSET | DENY | DENY | BREAK-GLASS | Completeness and version/reason required |
| CAP-019 | Run OMR batch/review uncertainty | DENY | DENY | DENY | OFFICE/CAPSET | OFFICE/CAPSET | DENY | DENY | BREAK-GLASS | Not built; spike-gated |
| CAP-020 | Record counseling/triage decision | DENY | DENY | DENY | OFFICE | CAPSET/REVIEW | DENY | DENY | BREAK-GLASS | Guidance Counselor remains final human decision authority; Test Administrator capability may draft/assist only where explicitly granted |
| CAP-021 | Release/unrelease result | DENY | DENY | DENY | OFFICE | OFFICE | DENY | DENY | BREAK-GLASS | Exact Guidance authority needs confirmation |
| CAP-022 | View released own result/schedule | OWN | DENY | OFFICE operational view | OFFICE | OFFICE | PROGRAM aggregate only | DENY | BREAK-GLASS | Applicant own-data boundary |
| CAP-023 | Preview/generate/distribute admission/result documents | OWN released/approved docs | OFFICE intake docs | OFFICE intake docs | OFFICE result preview/release | OFFICE result preview/release | PROGRAM-scoped result/remark sheet view | DENY | BREAK-GLASS | Program Head may view authorized converted result evidence; raw answer sheets and confidential conversion tables remain restricted |
| CAP-024 | View Program Head dashboard and authorized applicant detail | DENY | DENY | REVIEW aggregate | REVIEW aggregate | REVIEW aggregate | PROGRAM aggregate + tiered candidate/record detail | DENY | BREAK-GLASS | D-ROLE-05/D-080/D-090: Potential/Upcoming/Follow-up/Enrolling/Enrolled projections; no score/release or Registrar Accept/Dismiss writes |
| CAP-025 | Modify program quota | DENY | DENY | DENY | OFFICE/CAPSET | DENY | PROGRAM | DENY | BREAK-GLASS | **D-087:** Program Head writes own program quotas; Guidance Counselor (TA) may also adjust with audit + PH communication seam; before result release / pre-enrolment |
| CAP-026 | Use institutional RAG | OWN/authorized | OFFICE/authorized | OFFICE/authorized | OFFICE/authorized | OFFICE/authorized | PROGRAM/public corpus | DENY | BREAK-GLASS | Policy, own-data, and staff-task contexts are separate; retrieval scope resolves before prompting and technical corpus administration is not an HR function |
| CAP-027 | Retrieve own data through assistant | OWN released/authorized data | DENY | DENY | DENY | DENY | DENY | DENY | BREAK-GLASS | No cross-applicant retrieval; own score/result/consultation visibility follows release authority |
| CAP-028 | Send/receive bounded inquiry thread | OWN confirmed thread | OFFICE assigned | OFFICE assigned | OFFICE assigned | OFFICE assigned | REVIEW | DENY | BREAK-GLASS | Not built; conditional workflow requires participant/routing/retention/SLA decisions and applicant confirmation |
| CAP-029 | Manage users in own office | DENY | DENY | OFFICE | DENY | OFFICE | DENY | ALLOW personnel | BREAK-GLASS | HR manages approved permanent personnel lifecycle; offices manage subordinate support staff |
| CAP-030 | Create/assign approved permanent and support-staff roles | DENY | DENY | OFFICE-limited | DENY | OFFICE-limited | DENY | ALLOW approved permanent and support-staff roles | BREAK-GLASS | HR may create/manage approved personnel accounts; Registrar and Guidance may create their own support staff; HR cannot grant Test Administrator/Proctor capability |
| CAP-031 | Manage system/integration settings | DENY | DENY | DENY | DENY | DENY | DENY | DENY | BREAK-GLASS | Technical support is Super Admin break-glass only |
| CAP-032 | Manage knowledge corpus | DENY | DENY | REVIEW | REVIEW | REVIEW | DENY | DENY | BREAK-GLASS | Content owner versus technical operator must be split |
| CAP-033 | View/export audit/report evidence | OWN access history optional | DENY | OFFICE/REVIEW | DENY | OFFICE/REVIEW | PROGRAM aggregate/REVIEW | personnel audit only | BREAK-GLASS (FULL AUDIT SCOPE) | Super Admin is the master full-audit user view; audit visibility does not grant routine business-data browsing, and audit-view use is itself logged/alerted |
| CAP-034 | Verify audit chain/checkpoints | DENY | DENY | DENY | DENY | DENY | DENY | DENY | BREAK-GLASS | Break-glass technical security operation |
| CAP-035 | Override protected transition/access | DENY | DENY | DENY | DENY | DENY | DENY | DENY | BREAK-GLASS | Must require reason, time bound, alert, and review |
| CAP-036 | View authorized converted result/remark sheet and per-domain scores | OWN released | DENY | DENY | OFFICE/CAPSET | OFFICE/CAPSET | PROGRAM protected record via effective referral or released qualifying relationship | DENY | BREAK-GLASS | D-080 founder referral amendment: effective unresolved target-program follow-up need not wait for issuance; otherwise preserve released-result relationship rules. Preference/pool alone, other-program choices and raw artifacts remain denied; every protected view is audited and applicant-visible |
| CAP-037 | Use authorized assistant task commands | OWN approved context | DENY | OFFICE/approved setup/task scope | CAPSET/office scope | CAPSET/office scope | PROGRAM/read-only approved context | DENY | BREAK-GLASS | Assistant may propose or invoke only typed UI-equivalent commands after server-side authorization; mutations require confirmation and audit; no direct model/database path |
| CAP-038 | Manage Guidance program pool and advised default | DENY | DENY | DENY | OFFICE/CAPSET | OFFICE/CAPSET | DENY | DENY | BREAK-GLASS | D-090: Guidance appends immutable pool versions and normally records an attributable quota-holding advised default; applicant may acknowledge through portal/Guidance or Registrar sheet submission under CAP-043 |
| CAP-039 | Select/acknowledge/change provisional program | OWN before enrolling | DENY | DENY | ASSISTED before enrolling | ASSISTED before enrolling | DENY | DENY | BREAK-GLASS | D-090: ordinary choice stays in Guidance pool and is FCFS/idempotent; after enrolling only PH edge resolution or Registrar paper finalization may change/release provisional commitment |
| CAP-040 | Open targeted PH follow-up | DENY | DENY | DENY | OFFICE/CAPSET before enrolling | OFFICE/CAPSET before enrolling | DENY | DENY | BREAK-GLASS | D-089: Guidance routes the edge case; after opening, assigned PH terminal activity is required; it permits enrolling and blocks enrolled |
| CAP-041 | Resolve assigned-program follow-up or directly decline selection | DENY | DENY | DENY | DENY | DENY | PROGRAM staged | DENY | BREAK-GLASS | D-089: direct decline is pre-enrolling; already-open follow-up clear/decline/request-appearance remains available during enrolling; PH cannot alter Registrar paper-final truth |
| CAP-042 | Participate in bounded admission-support thread | OWN current case | DENY | DENY | OFFICE/CAPSET | OFFICE/CAPSET | PROGRAM current selection/follow-up | DENY | BREAK-GLASS | D-092: internal PH↔Guidance and bounded PH↔applicant support with unread/read projection; preference alone cannot message |
| CAP-043 | Stamp/revert enrollment completion and verify paper program | DENY | OFFICE | OFFICE | DENY | DENY | DENY | DENY | BREAK-GLASS | D-091: HISTORICAL/LEGACY STAMP ONLY. Retired from prospective greenfield operations by founder decision (2026-10-07, BR-026). Retained for historical stamp read/reconciliation. Superseded by CAP-052–CAP-056. |
| CAP-052 | Confirm admission clearance | DENY | OFFICE | OFFICE | DENY | DENY | DENY | DENY | BREAK-GLASS | `registrar.admission.clearance.confirm`; pins admitted applicant & program against authoritative prerequisite vector; immutable clearance receipt; freezes prerequisite-invalidating mutations |
| CAP-053 | Reopen admission clearance with mandatory reason | DENY | DENY | OFFICE with reason | DENY | DENY | DENY | DENY | BREAK-GLASS | `registrar.admission.clearance.reopen`; appends reasoned revocation receipt before permitted corrections; preserves historical handoff facts; unfreezes ordinary prerequisite repair |
| CAP-054 | Verify physical intake documents | DENY | OFFICE | OFFICE | DENY | DENY | DENY | DENY | BREAK-GLASS | `registrar.documents.verify`; per-attempt checklist inspection (Verified/Deficient/Missing) on active all+track requirements; Registrar Support Staff receives delegated operational subset (intake counter verification) |
| CAP-055 | Verify paper academic follow-up endorsement | DENY | OFFICE (policy-gated) | OFFICE (policy-gated) | DENY | DENY | DENY | DENY | BREAK-GLASS | `registrar.follow_up.verify_paper` (or `registrar.admission.follow_up.verify_paper`); records Registrar verification of countersigned result sheet; distinct from PH signer; disabled until physical specimen & policy approval |
| CAP-056 | Record physical enrollment sheet issue | DENY | OFFICE | OFFICE | DENY | DENY | DENY | DENY | BREAK-GLASS | `registrar.enrollment_sheet.issue` (or `registrar.admission.sheet.issue`); records attributable handoff of physical enrollment sheet after effective confirmed clearance; NEXIAM lifecycle endpoint |
| CAP-044 | Resolve universal applicant QR into authorized action hub | OWN QR display | OFFICE underlying scope | OFFICE underlying scope | OFFICE underlying scope | OFFICE underlying scope | PROGRAM underlying scope | DENY | BREAK-GLASS | D-092: one opaque applicant locator has no feature destination; scan re-evaluates capability, duty, office/program/cycle relationship, case state, and scope; returns only authorized destinations and never mutates automatically |
| CAP-045 | Manage announcement drafts and scoped publication workspace | DENY | OFFICE | OFFICE | OFFICE | OFFICE | PROGRAM | DENY | explicit grant + resource scope | Latest founder correction; clerks can publish too; issuer/target separate; academic notices require own active target |
| CAP-046 | Publish/schedule/correct/withdraw public announcements | DENY | OFFICE | OFFICE | OFFICE | OFFICE | PROGRAM | DENY | explicit grant + resource scope | Registrar/Guidance Clerks included by founder correction; program attachment excludes home; no cross-office/profile/policy authority |
| CAP-047 | Historical campus announcement attribution grant | DENY | no new default | no new default | no new default | no new default | no new default | DENY | no new default | Earlier `communications.announcements.campus` is not homepage inclusion authority; inventory/migrate existing grants and preserve issuer/history without reattribution |
| CAP-048 | Edit own-program public profile draft/photos | DENY | DENY | DENY | DENY | DENY | PROGRAM | DENY | explicit grant + PROGRAM | `program.public_profile.manage`; current active academic ownership; no code/name/department/activation, quota, applicant-record or policy edit |
| CAP-049 | Explicitly publish own-program public profile/photos | DENY | DENY | DENY | DENY | DENY | PROGRAM | DENY | explicit grant + PROGRAM | `program.public_profile.publish`; ready same-program media, immutable published snapshot, revision/replay/audit; no policy publishing grant |
| CAP-050 | Manage new public-policy drafts in own issuing scope | DENY | OFFICE | OFFICE | OFFICE | OFFICE | PROGRAM | DENY | explicit grant + resource scope | `communications.policies.manage`; Registrar/Guidance general or program-attached; academic mandatory own active program; existing PrivacyPolicy unchanged |
| CAP-051 | Publish/correct/withdraw new public policies in own issuing scope | DENY | OFFICE | OFFICE | OFFICE | OFFICE | PROGRAM | DENY | explicit grant + resource scope | `communications.policies.publish`; founder selected own-scope publishing, including clerks; separate from announcement/profile capability and privacy activation |

Application opening alerts amendment (founder implementation direction, 2026-10-23; `application-window-calendar-and-opening-alerts`): CAP-007 continues to govern calendar/deadline configuration. Inspecting anonymous signup addresses/counts uses current `setup.institution.manage` with current institution **and Registrar office** scope, freshly evaluated by GF-21. The formerly proposed Registrar key is deprecated and is not reintroduced. Bare cycle management, institution authority in another office, applicant-view access or Guidance access does not disclose subscriber data. No role grants, export, broadcast, deletion or notification-retry authority are added; protected subscriber-list reads are audited without copying addresses into the ledger.


## 3.1 Role inheritance and capability overlays

- `registrar_support_staff` is not Registrar Clerk-equivalent. It receives only delegated intake/correction, accept/dismiss, and status visibility; it cannot access institutional/reference/setup pages or Registrar role management.
- `guidance_support_staff` inherits Guidance Clerk responsibilities by default. It does not inherit Test Administrator or Proctor authority unless explicitly granted/assigned.
- HR may create both permanent staff and support-staff accounts, but account creation does not grant office capabilities beyond the approved role ceiling.
- Guidance Counselor has the Test Administrator capability inherently. Guidance Clerk and Guidance Support Staff may receive it only through explicit Guidance delegation with grant/revoke dates and audit evidence.
- Proctor is a session-scoped duty overlay. It is assigned only to an eligible staff account and grants only the assigned ExamSession operations.
- Test Administrator capability covers sensitive exam/test-specific operations: OMR intake/review, grading-session operation, score entry/import/correction within the approved lifecycle, result preparation/printing, exam slot-reservation control, manual scheduling/direct-assessment paths, release coordination where granted, consultation scheduling, and Proctor assignment. It does not grant HR, Registrar, or Program Head authority.
- Program Head remains read-only and program-scoped by default. Exceptions are own-program quota write (D-087), tiered protected record access (D-080), direct pre-enrolling decline, already-open follow-up resolution through `enrolling` (D-089), and bounded messaging (D-092). PH never Registrar-Accepts/Dismisses, writes scores/releases, alters paper-confirmed final enrollment, or accesses raw artifacts.

## 4. Data-scope rules

1. **Applicant own scope:** one authenticated ApplicantAccount may access only its own admission attempts and approved derived artifacts.
2. **Admission-cycle scope:** operational queries must specify the active or selected cycle; historical cycles are not silently merged.
3. **Office scope:** Registrar and Guidance cross-office visibility is capability-specific, not role-wide.
4. **Program scope:** Program Head sees assigned-program aggregates and accepted Potential rows from preferences/Guidance pool. Under amended D-080, effective unresolved targeted referral authorizes bounded review before issuance; the existing released-result plus qualifying relationship path remains independently valid. Preference/pool membership alone never grants sensitive record access or messaging. Applicant issuance, review resolution and clearance remain separate.
5. **Session-assignment scope:** Proctor access begins and ends with an active, auditable exam-session assignment.
6. **Purpose limitation:** technical administrators do not gain routine counseling/admission authority merely because they administer the system.
7. **Break-glass:** exceptional access requires explicit reason, short duration, append-only audit event, alert, and post-use review. Super Admin may view the full audit scope, but that does not turn audit visibility into routine access to the underlying business records.
8. **Default deny:** absence of a matrix row is denial.

## 5. Separation-of-duty candidates

- Account/role administrators should not approve their own operational access elevation.
- A counselor who changes scores should not silently finalize/release without traceable authority where institutional workflow requires review.
- Program Head visibility never becomes ordinary admission authority: normal sheet processing requires no PH system action; only a Guidance-routed edge follow-up requires assigned-PH terminal activity before `enrolled` (D-089).
- Super Admin must not edit admission outcomes outside an explicitly approved, audited break-glass recovery action.
- Proctor assignment and use must be separately recorded.

## 6. Required acceptance evidence

For every approved capability row:

- one allowed scenario;
- one denied scenario;
- one cross-scope denial where applicable;
- one revoked/expired-assignment scenario for contextual duties;
- actor, target, scope, reason, and audit-event assertions;
- browser/API behavior with no information leakage.

## 7. Decisions required before promotion

- D-ROLE-01: final base-role catalog and evaluated actors.
- D-ROLE-02: eligible Proctor assignees and assignment/revocation authority.
- D-ROLE-03: Test Administration capability membership/delegation.
- D-ROLE-04: retain or remove Super Admin; define break-glass process.
- D-ROLE-05: **RESOLVED 2026-08-15** — assigned-program metrics, candidate tiers, audit/access-history, and staff-only privacy boundary (D-ROLE-05/D-080/D-090).
- D-SCOPE-01: exact Registrar/Guidance office ownership and shared data.
- D-SCOPE-02: account-creation delegation and role ceiling.
- D-SCOPE-03: audit-view and knowledge-corpus content ownership.
- D-INTAKE-01/D-STATUS-01: public intake/account activation and canonical admission vocabulary.
- D-RELEASE-01/D-DOCUMENT-01/D-INQUIRY-01/D-REPORT-01: release, document, inquiry, and reporting scope reconciliation.

## 8. Shared public communications authority (founder approval 2026-10-05)

`openspec/changes/shared-public-communications/` owns revised FR-088. Issuing authority and nullable program destination are distinct. General homepage notices are Registrar/Guidance only; attaching any notice to a program excludes it from home/general directory. Registrar/Guidance may target an active same-institution program without gaining profile/catalog edit rights. Academic staff may publish only for currently owned active programs, including dean-derived ownership. Legacy HR/campus/unmapped records retain history but gain no implicit homepage eligibility or guessed issuer correction.

Founder-approved own-scope publishing includes Registrar Clerk and Guidance Clerk, their office leads, and academic heads/deans for currently owned active programs. Manage and publish remain separate capability decisions, but clerk assignment helpers receive both for announcements and new public policies; support-staff inheritance/delegation follows existing role rules and is not silently expanded. Office policy owners may issue general or same-institution program-attached documents; academic policy owners require their own program attachment. No new central approval workflow. New policy revisions/publication/withdrawal need fresh source/target authorization, explicit publication, reasoned withdrawal and immutable revision/audit/payload-bound replay. Announcement/profile capabilities alone do not grant CAP-050/051. Existing PrivacyPolicy authoring/activation and consent stay unchanged. Internal configuration is not automatically public policy.


## Exam material projection clarification (founder direction 2026-10-06)

Under `exam-seating-mode-and-booklet-distribution-policy`, ordinary CAP-013–015 monitoring, scheduling detail and QR check-in remain free of candidate-to-Booklet-Set mappings and key/pattern reconstruction data. Physical seats are staff-only and follow the frozen assigned-seating session, not the current institution setting.

The explicit multi-Set distribution read is a separate purpose/projection in the existing monitoring workspace: institution/cycle/session-scoped `guidance.exam.schedule` management or an active duty for that exact session during its conduct lifecycle. Completed historical distribution is scoped management read-only; duty-only history is denied. Fresh protected-view evidence precedes payload release. No new base role, staff-wide grant, applicant/provider distribution access, question content or answer-key authority is introduced. Simple/A-only sessions have no distribution action. Current availability-off gates future advanced work, not required distribution for a previously published snapshot.

## 9. Admission clearance and enrollment sheet handoff authority (founder decision 2026-10-07)

Under `admission-clearance-boundary-and-workflow-cohesion` (BR-026 corrected lifecycle endpoint), NEXIAM finishes admission checks and enables the applicant to obtain a physical enrollment sheet. External university enrollment (tuition/payment, subjects/class lists, matriculation SIS records) is outside the system.

### 9.1 Registrar clearance capability definitions

The prospective admission completion workflow replaces former enrolling/enrolled stamp operations (CAP-043) with five explicit GF-21 capabilities:

1. **`registrar.admission.clearance.confirm` (CAP-052):**
   - **Allowed scopes:** Registrar Lead / Admin (`OFFICE`), Registrar Clerk (`OFFICE`).
   - **Explicit denial:** Registrar Support Staff (`DENY` - clearance confirmation requires permanent Registrar staff), Guidance staff, Program Head / Academic staff, Applicant, System Admin (except `BREAK-GLASS`).
   - **Resource scope:** Institution-scoped, active admission cycle, target `AdmissionAttempt`.
   - **Preconditions:** Fresh evaluation of the prerequisite vector: accepted application, evidenced assessment, finalized and issued results, acknowledged selected program, all applicable mandatory documents verified, and all required targeted follow-ups terminally cleared.
   - **Effects:** Appends an immutable `AdmissionClearanceReceipt`, pins the admitted program, retains the single quota commitment, and freezes prerequisite-invalidating mutations (program transfers, checklist corrections, exam/consultation scheduling).

2. **`registrar.admission.clearance.reopen` (CAP-053):**
   - **Allowed scopes:** Registrar Lead / Admin (`OFFICE with mandatory reason`).
   - **Explicit denial:** Registrar Clerk (`DENY`), Registrar Support Staff (`DENY`), Guidance staff, Program Head, Applicant.
   - **Resource scope:** Institution-scoped, active admission cycle, cleared `AdmissionAttempt`.
   - **Preconditions:** Active confirmed clearance exists; mandatory non-empty audit reason provided.
   - **Effects:** Appends a reasoned revocation `AdmissionClearanceReceipt`, preserves prior confirmation and physical handoff history, unfreezes prerequisite records for legitimate corrections, and requires fresh confirmation against corrected evidence.

3. **`registrar.documents.verify` (CAP-054):**
   - **Allowed scopes:** Registrar Lead / Admin (`OFFICE`), Registrar Clerk (`OFFICE`), Registrar Support Staff (`OFFICE` delegated operational subset for counter intake inspection).
   - **Explicit denial:** Guidance staff, Program Head, Applicant (`OWN` portal view is read-only safe instructions), System Admin.
   - **Resource scope:** Institution-scoped, target `AdmissionAttempt`, frozen attempt requirement set.
   - **Preconditions:** Attempt requirement set initialized matching locked applicant classification (freshman/transferee/ALS).
   - **Effects:** Records append-only inspections (`Verified`, `Deficient`, `Missing`) with verifier user ID, timestamp, deficiency reason, and applicant-safe instructions. Blocked when clearance is confirmed (requires reopen first).

4. **`registrar.follow_up.verify_paper` / `registrar.admission.follow_up.verify_paper` (CAP-055):**
   - **Allowed scopes:** Registrar Lead / Admin (`OFFICE`), Registrar Clerk (`OFFICE`).
   - **Explicit denial:** Registrar Support Staff (`DENY`), Guidance staff, Program Head (`PROGRAM` scope resolves follow-ups digitally via `program.head.follow_up.resolve`; cannot record Registrar paper verification), Applicant.
   - **Operational gate:** **POLICY-GATED HOLD.** Disabled until the founder-approved physical paper specimen and valid endorsement/signatory policy are provided. When enabled, records paper decision verified by Registrar, attributing the claimed academic signatory separately from the verifying Registrar. Discrepancies (digital decline vs. paper approval, unmet conditions) surface as follow-up conflicts blocking clearance.

5. **`registrar.enrollment_sheet.issue` / `registrar.admission.sheet.issue` (CAP-056):**
   - **Allowed scopes:** Registrar Lead / Admin (`OFFICE`), Registrar Clerk (`OFFICE`), Registrar Support Staff (`OFFICE` counter handoff duty).
   - **Explicit denial:** Guidance staff, Program Head, Applicant, System Admin.
   - **Resource scope:** Institution-scoped, confirmed `AdmissionAttempt`.
   - **Preconditions:** Active effective confirmed clearance exists (`AdmissionClearanceReceipt` with operation `confirm`).
   - **Effects:** Appends an `EnrollmentSheetHandoffReceipt` recording issuing actor, timestamp, and physical paper serial/reference where available. Does NOT assert external enrollment or create additional quota commitments.

### 9.2 Scope boundaries and role ceilings

- **Registrar Lead / Admin (`RA`):** Holds full administrative oversight, configuration, clearance confirmation (`CAP-052`), reasoned reopening (`CAP-053`), document verification (`CAP-054`), paper follow-up verification (`CAP-055`), and enrollment sheet issue (`CAP-056`).
- **Registrar Clerk (`RC`):** Holds routine operational clearance confirmation (`CAP-052`), document verification (`CAP-054`), paper follow-up verification (`CAP-055`), and enrollment sheet issue (`CAP-056`). Strictly denied reopening (`CAP-053`).
- **Registrar Support Staff (`ACT-09`):** Subordinate/temporary office role. Permitted counter document inspection (`CAP-054`) and physical enrollment sheet handoff (`CAP-056`) under Clerk supervision. Strictly denied clearance confirmation (`CAP-052`), clearance reopening (`CAP-053`), paper follow-up verification (`CAP-055`), and setup/configuration.
- **Guidance Counselors / Clerks:** Denied all clearance and enrollment sheet issue capabilities. Guidance maintains counseling, assessment, and program pool governance.
- **Program Heads / Deans:** Retain digital follow-up resolution (`program.head.follow_up.resolve`) and candidate visibility; denied Registrar document verification, clearance confirmation/reopening, and enrollment sheet issuance.
