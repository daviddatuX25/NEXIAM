# Consultation, counselling, and departmental referrals audit

## 1. Scope, authority, and inspected sources

This is a source inventory, not runtime certification. It covers the 48 fixed route IDs in `consultation-routes.json`, consultation session planning/reservation/assignment, the Guidance queue/workspace and decision transactions, applicant choices, department handoffs, setup policy, and online encounter adapters. The audit authority is `action-core-authority-realignment` for inventory only. Implementation contracts remain in the domain OpenSpecs.

Owning contracts and decisions reviewed:

- `openspec/changes/consultation-delivery-print-and-online-cohesion/IMPLEMENTATION-CONTRACT.md:9-19,152-190,239-258,261-289,294-304` defines F2F default, distinct print receipts/document/release facts, explicit online start, readiness and close caveats, lock order, idempotency, and F2F decision invariants.
- `openspec/changes/consultation-delivery-print-and-online-cohesion/HANDOFF.md:1-17,76-95` records historical focused checks, the media readiness blockers, the key/Jitsi/control service caveats, and that end-to-end media proof is absent.
- `openspec/changes/consultation-lifecycle-and-navigation-cohesion/HANDOFF.md:22-40,54-75` records the daily queue and session workspace expectations, historical frontend observations, and seeded state notes.
- `openspec/changes/dean-program-head-tabfm-governance/design.md`, `tasks.md`, `HANDOFF.md`, and scoped specs are the Program Head/Dean ownership and data-scope contracts. This is a planning package, not proof of implemented benchmarks or stakeholder acceptance.
- `docs/legacy-reference/02-feature-replication-catalog.md:16-19` dispositions consultation as rewrite, result preparation/release as distinct transitions, and delivery as preserved intent with rewritten trust boundary. `docs/legacy-reference/06-open-clarifications.md:31-36,113-117` records Guidance ownership, F2F default, and result/print separation.

Inspected implementation includes the assigned route snapshot; `ConsultationDashboardController`; `ConsultationSessionController`; `ConsultationDecisionController`; `ConsultationEvidenceController`; `OnlineConsultationStartController`; `ConsultationEncounterController`; `ConsultationMediaController`; applicant consultation and program-choice controllers; Setup consultation-policy controller; Program Head controllers; `ReserveConsultationSlot`, `AssignApplicantToConsultationSession`, `StartOnlineConsultation`, `ManageConsultationPolicyAction`, `RecordConsultationDecision`, session lifecycle actions, and relevant query/support classes. See JSON `inspected_files` for paths. Relevant exact tests inspected include session lifecycle/reservation assertions, unified decision and print freshness assertions, policy/online start branches, departmental referral outcomes, and result-readiness support-query assertions.

Dependencies not exhaustively inspected include all FormRequest rules, every session action implementation, all framework middleware, notification dispatcher/queue internals, document/print/release command internals, room and cycle setup, quota/benchmark governance, all Program Head query projection internals, Jitsi/Prosody deployment services, and every route caller. The route file is authoritative for the fixed assignment; source review does not prove every possible runtime state.

## 2. Use-case cards

### UC-CON-001: Applicant consultation calendar and reservation

- **Actor / capability / scope:** Applicant principal linked through `applicantAccount`; only the latest attempt for that applicant identity. No staff capability substitutes for applicant ownership. Reservation is restricted to the same academic cycle.
- **Trigger / prerequisites:** Applicant visits `/applicant/consultation`. The page distinguishes no linked attempt, not-result-ready, existing active assignment, no open sessions, and reservable sessions. Reservation requires accepted/result-ready status, no prior advice, an open published session, capacity, and no competing active assignment.
- **Normal flow:** Calendar query returns sessions published and open for reservation in the attempt cycle with room and occupancy; applicant submits a selected session; `ReserveConsultationSlot` uses the cycle consultation planning mutex and shared reservation guard, records assignment/audit, and queues notification intent after commit.
- **Alternates and failures:** Own attempt missing or foreign attempt is denied. Non-ready applicant sees the readiness state; no open slots is empty. Full, closed, unpublished, advised, or already-assigned attempts conflict. Concurrent requests serialize through the planning mutex; same-key retry can reuse assignment; notification delivery outcome is not the booking result.
- **State:** Before: accepted attempt with finalized grading/current prepared document and no active assignment. After: an active reservation assignment, not a consultation decision, result release, or enrollment.
- **Final owner / recovery:** `ReserveConsultationSlot` with `ReservationGuard`; idempotent reservation and audited commit. Cancellation/reassignment is a staff action with preserved assignment history; this does not imply an applicant self-cancel path.
- **Evidence / gaps:** `ConsultationSessionFlowTest.php:197-276,278-327,461-550`; current pass not asserted. Exact expiry policy for open slots, applicant-facing provider notice status, and any applicant reschedule flow are not established here.

### UC-CON-002: Applicant program choice and assisted-default acknowledgement

- **Actor / capability / scope:** Authenticated applicant, scoped to own identity's latest admission attempt. The route middleware includes `applicant.program.select`; action-level rules remain authoritative.
- **Trigger / prerequisites:** Applicant opens the program-choice page after receiving a Guidance pool/advice. Query presents program support projections; selectable options are constrained by the current pool/selection stage and quota rules in Admission.
- **Normal flow:** Applicant may acknowledge the suggested default, select an eligible program, transfer a current choice, or cancel with a reason. Each command includes an idempotency key and delegates to Admission actions. Historical receipts remain distinct from current selection.
- **Alternates and failures:** Missing linked attempt returns an error/denied projection. Invalid, out-of-pool, over-quota, already-enrolling/enrolled, stale or unauthorized operations are rejected by owner actions. Retry with same key is expected to return its prior receipt; changed payload conflicts under command identity. This register does not infer particular user-visible error text beyond controller behavior.
- **State:** Before: current pool/options and possibly no current applicant receipt. After: append-only acknowledgement/selection/transfer/cancellation evidence and a current-selection projection; does not record a Guidance consultation decision.
- **Final owner / evidence:** `AcknowledgeAssistedProgramSelection`, `SelectApplicantProgram`, `TransferApplicantProgramSelection`, `CancelApplicantProgramSelection` (Admission-owned). `ProgramSelectionTest.php:23-46,47-80` tests pool gates/replay/quota; broader applicant contract tests need separate review.
- **Gap:** Exact valid pre-enrollment/enrolling/post-enrollment action matrix is spread across Admission actions and not fully inspected for this audit. Do not present this surface as a consultation-owned quota workflow.

### UC-CON-003: Guidance daily queue, lookup, and applicant advisory workspace

- **Actor / capability / scope:** Guidance counselor or delegated Test Administrator with consultation decision capability. Queue/search are reads, but institution/cycle scope must be explicitly enforced by the query and response projection; source review found an unresolved dashboard isolation concern.
- **Trigger / prerequisites:** Staff enters `/consultation` or `/consultation/lookup`; can filter queue, search applicant, and open the advisory workspace. Result readiness, existing assignment, decision history and referral status affect available next actions.
- **Normal flow:** `ConsultationDashboardQuery` composes daily session rosters and counters. Lookup supports applicant/reference matching and returns a scoped status/readiness summary. `ConsultationAdmissionSupportQuery` combines applicant evidence, result-readiness, ordered decision history, current pool/follow-ups, and optionally benchmark/model analysis. Model recommendation is advisory only; query does not mutate decisions or selections.
- **Alternates and failures:** Unauthorized dashboard can render denied page state; empty/no-match and service failure are distinct UI states (historical browser record only). Not-ready candidates cannot be decided. The dashboard index search source does not visibly constrain accepted-attempt matches by institution/cycle before returning names; its queue query resolves cycle by code alone and loads accepted attempts/today's sessions without visible institution predicates. This is a scope-isolation blocker requiring owner review, not a claim of proven exploitability. Lookup search does apply an institution predicate. Workspace must not expose clinical fields through applicant/PH projections; allowed field set needs serialization-level verification.
- **State:** Read-only; no state change. Entry may surface pre-consultation, advised, referred, enrolling, or enrolled applicant state, but it cannot advance that state.
- **Evidence / gaps:** `ConsultationDashboardController.php:24-79,81-186`; `ConsultationDashboardQuery.php:32-84,174-182`; `ConsultationAdmissionSupportQuery.php:24-55,142-147,328-358`; `AdmissionSupportEngineTest.php:165-242` explicitly asserts support analysis does not mutate pool or selection. Published clinical-field exclusion was not demonstrated by reading the complete projection and response serializers; treat privacy as BLOCKED pending verification. Scope isolation in dashboard index/search is also BLOCKED pending review of institution/cycle predicates; no code change was made.

### UC-CON-004: Plan, publish, reserve, assign, and close consultation sessions

- **Actor / capability / scope:** Guidance consultation planner (`guidance.consultation.plan`) for planning/lifecycle and assignment; applicant reservation acts only as UC-CON-001. Counselor decision capability can view session detail where allowed but does not imply planner authority. Cycle, institution, room, and capacity scope apply.
- **Trigger / prerequisites:** Planner opens the session index, creates/edits a draft, makes manual assignments or requests a cohort distribution preview, then publishes and optionally opens public reservation. Publish requires active assignments and valid session preconditions. Open reservation requires evaluable schedule state. Booking modes distinguish staff-only vs applicant reservation.
- **Normal flow:** Draft create/update -> assign/reassign or preview distribution -> commit preview using plan hash/session versions -> publish -> optionally open reservation -> applicant slot reservations or staff assignment -> close booking -> complete session. Each lifecycle action is a separate transaction/audit event; reservation/assignment and session completion coordinate on `AssignmentPlanningMutex::DOMAIN_CONSULTATION`.
- **Alternates and failures:** Draft-only edit; expected-version mismatch is stale conflict. Session publication with no assignments or invalid capacity is blocked. Full room, duplicate active assignment, not-ready candidate, terminal source/target, or same-session move blocks assignment/reassignment. Preview is non-mutating; commit returns 409 with stale session IDs when hash/version no longer matches. Bulk publish/cancel/booking-mode operations process each session independently and report skipped cases rather than all-or-none batch semantics. Cancel requires reason and terminalizes the session with active assignments canceled; unpublish requires published state and reason. Complete is repeat-safe for already completed session; it closes booking and fences active online encounters in its session, not a substitute for acknowledged media-room termination.
- **State:** Before: cycle's eligible pool and draft sessions. After: assignments/session status/version changes; applicants move to advised only when a decision is recorded, not on session completion. Cancellation/history remain distinct from new assignment.
- **Final owner / evidence:** Session Actions and `CommitCohortDistribution` own writes. Manual assignment uses cycle mutex, locks session and attempt, validates invariants, creates assignment and audit. `ConsultationSessionFlowTest.php:114-195,197-389,407-489`; `BulkConsultationSessionActionsTest.php` exists but its exact assertions were not inspected. The auto-distribution planner internals are not exhaustively inspected.

### UC-CON-005: Record consultation decision, separate evidence, and department referral

- **Actor / capability / scope:** Guidance counselor with `guidance.consultation.decide`; optional pool fields require `guidance.selection.manage`; `refer` also requires `guidance.follow_up.manage`. Scoped to accepted, result-ready attempt in counselor's authorized institution/cycle. Referral target must be active at same institution.
- **Trigger / prerequisites:** Guidance opens eligible advisory workspace. `approve`, `modify`, `override`, `defer`, and `refer` branches are distinct; `override` and `defer` require notes; refer requires target program and <=500-character reason. Face-to-face requires current attributable print receipt (or current release print confirmation); prepared document alone and historical/superseded print are insufficient. No handover checkboxes are part of decision.
- **Normal flow:** Request validates fields and capabilities; `RecordConsultationDecision` acquires cycle planning mutex and attempt transaction/lock; claims idempotency fingerprint; verifies not enrolling/enrolled, accepted, result-ready, active assignment/encounter and branch rules; resolves or creates F2F encounter unless an explicitly started online encounter is supplied. It records a versioned decision, marks assignment consulted, closes encounter outcome, appends audit, and optionally writes a program pool. In referral branch it creates/refreshes an open `ProgramFollowUp`, and either keeps current pool or constructs successor pool after target addition/decline.
- **Alternates and failures:** Existing key with matching payload replays receipt without a second write; same key/different payload conflicts. Decision-only actor cannot smuggle pool or referral fields. Invalid target, unresolved active selection on defer, missing current print, stale/out-of-window/unadmitted online encounter, active enrollment, pool/quota validation failure all reject atomically. `SetGuidanceProgramPool` downstream rejection rolls back consultation decision writes. `OpenProgramFollowUp` currently gates on `isResultReleased`, while the owning implementation contract requires accepted plus current `AttemptResultReadiness::isReady`; treat this source/contract discrepancy as BLOCKED, not as resolved behavior. Referral is not PH clearance or applicant program acceptance.
- **State:** Before: pre-enrollment, accepted, result prepared, not yet advised or needing additional advice. After: append-only consultation decision/history and an outcome-recorded encounter; optional pool/follow-up state. Enrollment stages are guarded; ordinary consultation decision rejected once enrolling/enrolled. Out-of-pool/declined target can require successor-pool and later PH clearance. No undocumented reversal is asserted.
- **Clearance / handoff:** Department's separate resolution records selection/clearance receipt without overwriting applicant selection receipt; quota commitment and pool revision belong to Admission. Registrar eligibility/enrollment is a later owner and must freshly check accepted, grading finalized, current document/release requirement, consultation advice/selection and unresolved follow-up. This audit did not inspect every Registrar command.
- **Evidence / gaps:** `RecordConsultationDecision.php:49-202`; `:216-398`; `UnifiedConsultationDecisionTest.php:117-417,451-608,610-706,707-862`; `DepartmentReferralLifecycleTest.php:104-299`. Tests assert current print, idempotent replay, capability split, transaction rollback, post-enrollment deny, referral and PH outcome branches. Clinical field privacy boundaries in workspace projections are not fully inspected.

### UC-CON-006: Configure cycle-scoped consultation online policy

- **Actor / capability / scope:** Guidance planner with `guidance.consultation.plan`, institution and cycle scoped. `ConsultationPolicy` is the only current policy; exception records are historical only.
- **Trigger / prerequisites:** Staff selects a cycle, reads online toggle and media readiness, submits `online_enabled` and expected version. No cycle produces empty policy state.
- **Normal flow:** New policy defaults Off and ordinary method F2F. Action locks planning mutex, cycle and policy; validates expected version; writes incremented version and audit. Toggle may be saved On while media is unready; this does not convert appointments, create encounters, release results or send schedule notices.
- **Alternates / effects:** Foreign institution cycle is inaccessible; stale expected version returns validation error and leaves current state unchanged. Turning policy Off increments generation/fences active encounters, invalidates pending notices/credentials; this is access revocation, not proof of room termination. Existing outcomes remain evidence. Caller reloads and retries intentionally, not blind replay.
- **State / evidence:** Policy is cycle-scoped, default Off, versioned. `ManageConsultationPolicyAction.php:29-107`; `ConsultationPolicyController.php:21-88`; `ConsultationOnlinePolicyToggleTest.php:105-183`.
- **Gap:** Exact notice validity callback and provider delivery behavior require separate notification-owner audit.

### UC-CON-007: Start, enter, control, and close online encounter

- **Actor / capability / scope:** Guidance counselor with decision capability; applicant participant must be the authorized identity for encounter. Encounter is tied to attempt, pinned counselor, current document and cycle. Staff internal admission/presence callbacks are service-authenticated paths.
- **Trigger / prerequisites:** Explicit `POST /consultation/applicants/{attempt}/online/start` only. Requires media readiness proof, policy On, accepted/result-ready attempt/current prepared document, Guidance authorization, and active same-cycle booking when scheduled. Direct start is separately bounded; request cannot choose medium, host, room or time. Start stores snapshot/policy version/schedule generation and only enqueues invitation after successful commit.
- **Normal flow:** Counselor starts encounter -> authorized participant visits encounter page -> token endpoint checks online active status, participant and window -> JWT issued -> Jitsi admission/presence callback updates encounter state -> counselor records outcome through currently active admitted encounter -> close fences access and asks control adapter to terminate room -> close pending until positive acknowledgment.
- **Alternates and failures:** Off policy denies start/token/admission. Unready media is 422 and creates neither encounter nor invite. Stale policy/generation, wrong participant, expired window, closed encounter or invalid service admission is rejected. Start retry with the same matching idempotency key returns its receipt while policy allows it; changed attempt/actor/payload conflicts. A configured origin or JWT service alone is not live-service proof. The cited historical handoff records navigation, signing-key, media-origin, service, and conference-control blockers. This audit did not inspect current secret values or exercise online encounter entry, paired Jitsi/Prosody admission, or room termination; those historical observations are not a fresh measurement of current configuration.
- **State:** invited -> waiting/in-progress -> outcome-recorded or closed; exact remote room termination can lag access fencing. Online outcome must link its started encounter, and is not a F2F print workflow.
- **Evidence / gaps:** `StartOnlineConsultation.php:30-47,60-128`; `ConsultationMediaController.php:20-76,78-128,130-207`; `ConsultationEncounterController.php:17-64`; policy test `ConsultationOnlinePolicyToggleTest.php:185-355`; media test exists but was not fully inspected. Real invite, token/Jitsi admission, participant pairing, room-control close and live provider are unverified or blocked.

### UC-CON-008: Program Head/Dean departmental queue, clearance, decline, and advising thread

- **Actor / capability / scope:** Program Head / Dean with `program-head` capability and assigned program/college scope. The applicant record is tiered/protected; broader raw score profiles, consultation notes/outcomes, recommendations and follow-ups are not exposed to Tier A. Staff discussion/thread tools are separate from formal referral resolution.
- **Trigger / prerequisites:** Department receives a Guidance referral (`ProgramFollowUp`) or reviews scoped pre-enrollment list. Program's current cycle/projection and follow-up status determine action. Support/benchmark/quotas setup remains a separate owner and is not included in this consultation use case.
- **Normal flow:** Program list/detail and applicant projection -> PH resolves follow-up or declines/records decline -> separate selection receipt/clearance is written or applicant returns to Guidance queue for re-advising. PH may open internal thread and endorse pre-enrollment list under its scoped action. Existing separate student selection receipt is preserved. Clearing during enrolling can preserve current selection/pool without creating a second quota commitment; clearing an old declined-pool referral can append a successor pool when required.
- **Alternates and failures:** Unassigned program, wrong institution/cycle, inactive staff, unauthorized tier or invalid follow-up prevents access/mutation. Quota/capacity failure rolls back clearance. Decline creates trace and Guidance follow-up queue state. Idempotent replay returns prior selection/clearance receipt. Do not infer PH can alter benchmark setup here, or that thread conversation resolves formal referral.
- **State:** Referral pending at program -> separately resolved/cleared or declined; consultation decision remains its own receipt, applicant program selection remains another receipt, pool version and quota hold remain Admission state. Pre-enrollment/enrolling/post-enrollment handling varies by owner actions and has only partially inspected assertions; Registrar's final enrollment stamp is outside the routes assigned here.
- **Evidence / gaps:** `ProgramHeadController.php:20-34,36-138`; `ProgramHeadActionController.php:23-145`; `AdmissionSupportWorkflowTest.php:36-115,116-286`; `DepartmentalGovernanceAndThreadsTest.php:74-111`; `ScopedApplicantProjectionTest.php:37-128`. Program Head response serialization and all lifecycle states were not completely inspected. Support benchmarks and quotas are expressly outside this owner.

## 3. Assigned route coverage

Each route below occurs exactly once in the JSON `route_coverage`. GET|HEAD is one entry. Route declaration does not equal full end-to-end proof.

| Route IDs | Endpoint family | Use case | Classification / notes |
|---|---|---|---|
| R0023-R0024 | Applicant consultation calendar/reserve | UC-CON-001 | Source reviewed; linked-applicant scope and readiness/capacity guard. |
| R0028-R0032 | Applicant program choice/acknowledge/cancel/select/transfer | UC-CON-002 | Source reviewed as adapter; detailed Admission action invariants are owner handoff. |
| R0054 | Guidance dashboard | UC-CON-003 | BLOCKED: source query has no visible institution/cycle predicates for accepted attempts or today's sessions; owner isolation review needed. |
| R0063 | Guidance lookup | UC-CON-003 | Source reviewed: lookup explicitly filters accepted attempts by actor institution; clinical-field output boundary remains unverified. |
| R0084-R0085, R0087 | Decision, supplemental evidence, set program pool | UC-CON-005 | Source reviewed; Admission owns pool/quota behavior and result-support evidence remains non-decisional. |
| R0086 | Open follow-up | UC-CON-005 | BLOCKED: current Action checks result released, while approved contract requires current result readiness; owner reconciliation required. |
| R0255-R0256 | Setup consultation policy | UC-CON-006 | Source reviewed, historical exceptions are not authority. |
| R0056, R0058-R0062 | Explicit start, encounter page, token, close, internal admission and presence callbacks | UC-CON-007 | Source reviewed in part; live provider and callback integration not verified. |
| R0503-R0506, R0508-R0510 | Department program list/detail/applicant view, decline, internal thread, pre-enrollment endorsement, follow-up resolution | UC-CON-008 | Source reviewed as controller adapter; scope projections and lifecycle remain partial. |

## 4. Non-HTTP entrypoints

| Entry | Use case | Evidence / scope limit |
|---|---|---|
| `system/app/Console/Commands/Demo/StageCommand.php` and `system/app/Testing/Seeders/Stages/SeedConsultationStage.php` (`demo:stage consultation`) | UC-CON-004, UC-CON-005 | Demo fixture/recreation only; not a production state transition. Handoff documents command; no seed/reset run in audit. |
| `system/app/Console/Commands/Demo/TouchCommand.php` consultation date updates | UC-CON-004 | Developer clock-shift/testing helper; explicitly out of ordinary staff workflow. No execution performed. |
| `NotificationIntentDispatcher` after-commit intents from publish/reserve/start | UC-CON-001, UC-CON-004, UC-CON-007 | Notification domain owns delivery/retry; no provider result is inferred. Queue worker internals not inspected. |
| Jitsi admission and presence service callbacks | UC-CON-007 | HTTP callbacks are listed routes R0061-R0062, not non-HTTP jobs. External service origin/authentication/readiness remain unverified. |
| Generic notification delivery job `ProcessNotificationDelivery` and scheduled `notifications:recover-deliveries` command | UC-CON-001, UC-CON-004, UC-CON-007 | Generic notification worker can process consultation-related intents. `routes/console.php:11-15` schedules delivery recovery; `RecoverNotificationDeliveriesCommand.php:48-50` dispatches delivery jobs. Communications owns retry/provider semantics; exact consultation delivery rows and policy were not inspected. |
| Xiam typed consultation capabilities and handlers | UC-CON-003, UC-CON-004, UC-CON-005 | `CapabilityDefinitions.php:559-577,802-928` declares scoped session list and explicit-proposal create/open/cancel plus consultation decision proposal. `ConsultationSessionsListHandler` enforces actor-context/institution and `forXiamSafe()` projection; write handlers invoke ordinary Actions. Proposal/confirm ingress is outside assigned route set and not runtime exercised here. |
| Consultation-specific scheduled transitions | None found in inspected registration | `routes/console.php:7-16` schedules Xiam/OMR/result-sheet cleanup, exam reminders, generic notification recovery, and `sessions:auto-close`; `AutoCloseExamSessionsCommand.php:17-20` identifies auto-close as overdue exam sessions. No consultation state transition found in these schedules. External schedulers and uninspected triggers remain a boundary. |

## 5. Cross-domain handoffs and unresolved contract evidence

| From | To | Condition | Contract / current gap |
|---|---|---|---|
| UC-CON-001 | Admissions / Applicant identity | Applicant books own eligible attempt | `ApplicantScope`, applicant calendar and shared reservation guard; applicant expiry/reschedule contract not established. |
| UC-CON-002 | Admission pool/selection/quota | Applicant confirms or changes program | Admission Actions own selection, quota and receipt lifecycle; current pre/enrolling/post state matrix not fully reviewed here. |
| UC-CON-003 | Assessment/Result Documents | Workspace readiness gates advice | Readiness requires finalized grading and prepared current document; current artifact can be superseded/revoked, query must use current readiness rather than historical receipt. |
| UC-CON-004 | Scheduling mutex / notification | Reservation/publish/cancel lifecycle | Consultation planning mutex + transaction/audit; notification enqueue is after commit. Actual delivery/retry evidence belongs to Communications owner. |
| UC-CON-005 | Admission program pool and referral | `refer` decision or selected pool branch | `IMPLEMENTATION-CONTRACT.md:294-304`; `SetGuidanceProgramPool` and follow-up/quota lock owners. `OpenProgramFollowUp.php:53-63` conflicts with contract's accepted + current result-readiness gate by checking released status instead; R0086 is blocked for owner reconciliation. |
| UC-CON-005 | Result Documents / Release | F2F consultation decision | Current attributable print confirmation is required; printed receipt is separate from document preparation and result release. Reprint/supersession/revocation recovery remains Result Document owner. |
| UC-CON-005 | Program Head / Dean | Open referral or decision requires department review | PH/Dean scoped follow-up resolution and decline; clearance is separate from consultation decision and applicant selection receipts. |
| UC-CON-008 | Registrar enrollment | Follow-up resolved and applicant reaches enrollment-ready state | Registrar eligibility/enrollment owns the final gate; 4-point eligibility projection is described in lifecycle handoff, but target registrar final guards were not inspected in this slice. |
| UC-CON-006 / UC-CON-007 | Media deployment / Communications | Online policy On and explicit start | Historical handoff records media/configuration blockers; current token, paired-call, admission/control, encounter UI, and real invitation behavior were not exercised by this audit. No online happy-path pass is claimed. |
| UC-CON-008 | Support governance | PH needs benchmark/quota configuration | Explicit owner boundary: program support model/benchmarks/quotas setup belongs to Support owner, not this audit. |

## 6. Activity diagrams

These diagrams describe source-backed target flows. Labels identify known branches; they do not certify execution.

### 6.1 Session planning and reservation (UC-CON-001, UC-CON-004)

```mermaid
flowchart TD
  subgraph Guidance_Planner[Guidance planner]
    A([Entry: open session index]) --> B{Can plan?}
    B -- no --> X[Denied]
    B -- yes --> C[Create or edit draft]
    C --> D[Assign manually or preview distribution]
    D --> E{Preview current at commit?}
    E -- no --> E1[409 stale plan; refresh and preview again]
    E -- yes --> F[Commit assignment plan]
    F --> G{Session publishable?}
    G -- no --> G1[Conflict: no valid assignment or session state]
    G -- yes --> H[Publish and enqueue appointment intent after commit]
    H --> I[Open reservation or remain staff-only]
  end
  subgraph Applicant[Applicant]
    I --> J{Published, open, own-cycle, result-ready?}
    J -- no --> J1[Empty, not-ready, or unavailable state]
    J -- yes --> K{Capacity and no active assignment?}
    K -- no --> K1[Conflict: full or already assigned]
    K -- yes --> L[Reserve slot]
  end
  subgraph System[Consultation system]
    L --> M[Planning mutex + reservation guard + audit]
    M --> N([Exit: active assignment; decision still pending])
    I --> O[Close reservation / complete / cancel]
    O --> P([Exit: lifecycle closed; no advice implied])
  end
```

### 6.2 Consultation decision and departmental referral (UC-CON-005, UC-CON-008)

```mermaid
flowchart TD
  subgraph Guidance[Guidance counselor]
    A([Entry: open eligible workspace]) --> B{Decision capability and accepted result-ready attempt?}
    B -- no --> X[Denied or blocked, no write]
    B -- yes --> C[Choose approve, modify, override, defer, or refer]
  end
  subgraph System[Consultation command]
    C --> D{Branch prerequisites valid?}
    D -- no --> E[Reject: notes, target, reason, print or state guard]
    D -- yes --> F[Lock attempt; claim idempotency; validate current artifact]
    F --> G{Face-to-face or started online?}
    G -- F2F --> H{Current attributable print receipt?}
    H -- no --> E
    H -- yes --> I[Record versioned decision and close outcome]
    G -- online --> I
    I --> J{Refer?}
    J -- no --> K{Pool fields supplied with capability?}
    K -- no --> N([Exit: decision receipt; no pool mutation])
    K -- yes --> L[Commit program pool in same transaction]
    L --> N
    J -- yes --> M[Create or refresh follow-up and current/successor pool]
  end
  subgraph Program_Head_or_Dean[Program Head / Dean]
    M --> O[Scoped referral queue]
    O --> P{Clear or decline?}
    P -- clear --> Q[Separate clearance/selection receipt]
    P -- decline --> R[Decline record and Guidance re-advising state]
    Q --> S([Exit: eligible for Registrar recheck, not auto-enrolled])
    R --> T([Exit: back to Guidance follow-up])
  end
```

### 6.3 Online consultation explicit start and media lifecycle (UC-CON-006, UC-CON-007)

```mermaid
flowchart TD
  subgraph Guidance[Guidance planner / counselor]
    A([Entry: select cycle policy or eligible applicant]) --> B{Policy On?}
    B -- no --> X[Start denied; ordinary F2F unchanged]
    B -- yes --> C[Explicit online start with idempotency key]
  end
  subgraph System[Consultation boundary]
    C --> D{Actor, current document, result readiness, booking path valid?}
    D -- no --> E[Reject; no encounter or invitation]
    D -- yes --> F{Media readiness proven?}
    F -- no --> E
    F -- yes --> G[Commit encounter snapshot, pinned counselor and policy generation]
    G --> H[After-commit invitation intent]
  end
  subgraph Applicant[Applicant participant]
    H --> I{Authorized participant and active access window?}
    I -- no --> J[No encounter access]
    I -- yes --> K[Request participant token]
  end
  subgraph Media_Service[Media service / callbacks]
    K --> L{Real service admits token?}
    L -- no --> M[Admission denied or provider error]
    L -- yes --> N[Presence callback updates encounter state]
  end
  subgraph Counselor[Counselor]
    N --> O[Record online outcome only while admitted host/window active]
    O --> P[Close encounter; fence access and request room termination]
  end
  subgraph System2[Consultation system]
    P --> Q{Control service acknowledged close?}
    Q -- no --> R[Close pending; do not claim room terminated]
    Q -- yes --> S([Exit: encounter closed])
  end
```

## 7. Manual disposition

- **Ready to explain with caveat:** appointment planning and reservation state model; F2F consultation decision branches and print prerequisite; pool/referral versus PH clearance versus Registrar handoff distinction.
- **Operator-only / explain with caveat:** current queue and support analysis as staff projections; applicant program-choice branches, pending full Admission state matrix.
- **Blocked:** claiming online/Jitsi is usable; claiming live invites or remote room termination; claiming clean staff encounter UI while authenticated encounter/setup routes are recorded as failing. Also blocked pending explicit verification that published applicant and PH response fields exclude clinical notes/outcomes beyond intended scope.
- **Research-only:** benchmark/model explanations, provider readiness, exact institution-specific clinical counseling policy, and any physical meeting/print proof beyond current system receipts.

No clinical details, personal records, credentials, provider secrets, or live media claims are included.
