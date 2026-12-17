# Coordinated system use-case flow catalogue

**Reconciled:** 2026-10-19. **Owner:** `action-core-authority-realignment` inventory/documentation only; domain OpenSpecs retain behavioral authority. The first pass preserves the application → completed-advising spine and variants. A later source-led, module-by-module discovery loop expands beyond the old UC list; its register/diagrams retain explicit gaps. No scripts, recordings, app changes or shared-data mutations belonged to that discovery loop; later authorized capture evidence is separated below.

Read with [documentation reconciliation](USE-CASE-DOCUMENTATION-RECONCILIATION.md), [Feature Map](FEATURE-MAP.md), [canonical audit cards](../../openspec/changes/action-core-authority-realignment/use-case-audit/README.md) and [recording-library research](../research/automated-use-case-video-capture-2026-10-19.md). The October 5 audit and October 13 wave captures are dated evidence, not current acceptance. This catalogue supplements their stable IDs without renumbering them or claiming a refreshed route denominator.

**Prospective applicant/guidance overlay (2026-10-21; not runtime evidence):** [`Home/detail and first-page guidance plan`](../../openspec/changes/applicant-home-detail-and-guided-page-exploration/design.md) and [`corrected wireframes`](../../openspec/changes/applicant-home-detail-and-guided-page-exploration/WIREFRAMES.md) preserve current Home grouping while replacing applicant navigation with desktop Home/detail and branded mobile Home/QR/Tools. The plan separates review-only versus appearance, decision versus result delivery, staff document checking versus explicit correction, optional program-plan updates versus official program changes, and final current clearance. It prospectively removes supplemental acknowledgement as a clearance gate and adds remembered automatic Xiam introductions across page families. Existing diagrams/UC IDs/captures remain dated evidence; implementation must reconcile the named divergence/rejoin journeys and all-workspace walkthrough inventory before claiming delivery.

**Follow-on request — priority role storyboards (2026-10-19):** [Click-level walkthrough and capture plan](PRIORITY-ROLE-WALKTHROUGH-STORYBOARD.md) now specifies Guidance/Test Administrator, Registrar Admin, Applicant and Dean clip cards, literal controls, saved cut points, same-case chronological assembly and later-role expansion. The founder authorized these written instructions after the discovery loop; the earlier no-script statements describe that loop, not a prohibition on this later storyboard. No recording, automation, app change or shared-data operation is authorized/performed by the writing task.

**Actual task-capture follow-on (2026-10-19):** [Current editor handoff and observed index](VIDEO-EDITOR-HANDOFF.md) now separate25 full-length source recordings from68 planned clip cards. Main Maya/N7 actually reached submission → plain Registrar acceptance → manual assignment → published official exam schedule; three role editions stop there, with Dean same-program context only. Raw node attachments include transferee intake, incoming Auto-Assign, exact batch distribution/recovery and existing-root applicant follow-up. Self-booking failed; benchmark authoring lacked a baseline; quota writes remain owner-blocked. These bounded isolated observations do not execute every diagram, prove later physical/scoring/advising/clearance work or refresh the historical route/UC denominator.

## 1. How to read the trees

These are **source-reconciled planning views**, not executed workflows. `F*` identify diagrams; the retained `V-*` labels identify first-pass candidate scenarios, **not video scripts or new canonical UC cards**. A branch marked **HOLD** needs the named authority/evidence before it can be represented as working behavior. `HANDOFF reports` means a prior bounded observation, not a new run in this documentation session. A checked task alone does not establish a successful journey. Module-discovery records use separate `DISC-*` identifiers with explicit old-UC crosswalks; they do not silently expand the historical 146-card count.

Applicant class, booking mode, scoring source, result delivery and advising outcome are **independent dimensions**, not one enormous Cartesian-product tree. Record the ordinary spine once; each variant names its divergence and rejoin checkpoint. Never splice different applicants into a video represented as one end-to-end case.

## 2. F01 — Normal admission spine: application to advising done

```mermaid
sequenceDiagram
    autonumber
    participant A as Applicant
    participant R as Registrar
    participant T as Test Administrator
    participant P as Assigned Proctor
    participant C as Guidance Counselor
    participant W as System and workers
    A->>W: Submit valid application in current intake
    W-->>A: Reference and protected portal entry
    R->>W: Review and accept the same application
    W-->>T: Accepted attempt eligible for scheduling
    T->>W: Create draft session and assign or open booking
    opt Applicant self-booking is offered
        A->>W: Reserve own eligible draft slot
    end
    T->>W: Publish valid logistics and freeze capacity/optional physical seats
    W-->>A: Published appointment and applicable notice
    T->>W: Start exam under actual conduct window
    P->>W: Record this applicant present
    T->>W: Close exam and reconcile eligible submissions
    W-->>T: Completed exam available for authorized scoring
    T->>W: Bind exact selected locked Kit/Setup at actual assessment use
    T->>W: Record complete permitted scores and finalize
    C->>W: Prepare exact-current official result document
    C->>W: Confirm actual physical print for F2F decision
    C->>W: Arrange and publish Release Day appointment
    W-->>A: Current Release Day appointment
    A->>C: Attend face-to-face Release Day
    C->>W: Record approve, modify or override outcome
    W-->>C: Current advising outcome committed
    Note over A,W: PRIORITY END: same applicant has authoritative advising completion
    W->>W: Queue exact F2F result preparation and portal issuance
    W-->>A: My Results available only after verified issuance
```

**Scope choices:** use one accepted applicant, one valid ordinary exam and the F2F approved-outcome branch. Test Administrator and Counselor may be one staff person only if that person actually holds both capability sets; a Proctor is a session duty, not a blanket role grant. Score entry requires explicit scoring authority, not ordinary Guidance support access. Physical print is an actual attestation; do not click it merely to unblock the script.

**Not a rigid global ordering:** manual Release Day planning can occur independently under its existing gates. The diagram deliberately prints first so the highlighted F2F path and optional automatic scheduling can meet their requirements. Batch/continuous Release Day assignment requires finalized grading + exact-current ready document + its current confirmed print receipt; that extra automation conjunction must not be imposed on every manual reservation. General authorized result issuance may precede advising. The narrowly approved F2F after-decision portal copy is a separate asynchronous side effect.

**Definition of advising done:** latest applicable committed outcome is `approve`, `modify` or `override`. A booking, session close, print receipt, referral, defer, opened message or Home row alone is insufficient. If the live UI uses friendlier labels, capture those labels while asserting the authoritative outcome. Applicant program acknowledgement and Admission Clearance are separate downstream checkpoints, not silent requirements added to this priority film.

**Evidence owners:** [intake](../../openspec/changes/public-intake-window-consent-authority/), [monitoring](../../openspec/changes/exam-monitoring-attendance-and-walkin-accommodation/), [assessment](../../openspec/changes/assessment-composition-and-session-independence/), [delivery contract §§4–6](../../openspec/changes/consultation-delivery-print-and-online-cohesion/IMPLEMENTATION-CONTRACT.md), [Release Day](../../openspec/changes/release-day-session-monitoring-and-readiness/), [automation print gate](../../openspec/changes/cohort-auto-distribute-engine/HANDOFF.md).

**Source-led correction:** current assessment AD-7/Cut14 and `PublishExamSession` use logistics-only publication; Kit/paper/material snapshot is not a publish prerequisite. Exact approved Kit/Setup binds at actual assessment use, with source/paper holds only where applicable. The old protected-booklet publication failure is historical, not a universal current blocker. Later module-discovery rows also identify nonuniform release/channel, quota and clearance predicates; the ordinary spine is not proof these gaps are resolved.

## 3. Handoff checkpoints: one case, coordinated actors

| Checkpoint | Producer → next consumer | Required observed fact before advancing | What does not satisfy it |
|---|---|---|---|
| H0 — ready to begin | Operator → applicant | Approved isolated runtime, current intake/policy/catalogue and authorized accounts; actual-use scoring sources and applicable templates/materials separately ready | Historical credentials, old seed log or paper/Kit imposed as a universal publication requirement |
| H1 — submitted | Applicant → Registrar | Captured exact applicant identity/attempt/reference; successful submission and accessible Registrar record | Clicking Submit, or creating a different staff-side applicant |
| H2 — accepted | Registrar → scheduling actor | Current accepted state for that attempt | Notification delivery or a client-side toast alone |
| H3 — scheduled | Scheduling actor → applicant/proctor | Exact assignment/session, current frozen logistics, valid publication and matching own schedule | Draft reservation or a material snapshot treated as required current publication |
| H4 — examined | Proctor/session owner → scorer | Actual present attendance and completed-session reconciliation for the same assignment; no void/absent substitution | QR lookup or check-in treated as exam completion |
| H5 — finalized | Authorized scorer → results actor | Exact actual-use Kit/Setup/sitting binding, supported complete score vector and final result selection for this exam/attempt | Old generic scale, mock output, another sitting's final result or nonempty score rows |
| H6 — F2F ready | Results actor → counselor | Exact-current result and current attributable physical-print confirmation; applicable appointment/readiness | PDF download, browser print dialog, predecessor-document receipt or invented handover |
| H7 — advised | Counselor → applicant/optional program actor | Latest approve/modify/override linked to the same case; source record and next actor's view agree | Refer/defer, session completion or a transcript read |
| H8 — portal copy | Worker → applicant | Exact-current verified PDF plus applicable portal receipt/access; show Preparing or failure honestly until ready | Background job dispatch alone; historical release for another document |
| H9 — optional program-plan update | Applicant → existing permitted program action or office inquiry | Explicit optional acknowledgement, authorized official choice, or explicitly sent unverified plan report according to meaning; not required for clearance | Silence/page/tour viewed inferred as consent; a report treated as official enrollment or program change |
| H10 — cleared | Registrar → applicant | All applicable prerequisites and current confirmation receipt | Derived Ready state, historic sheet issue or external enrollment |

H1–H7 are the highlighted historical capture journey. H8 is a useful companion clip; H9 is optional and never a clearance gate. H10 requires the actual independent admission prerequisites and current confirmation. Record any blocked barrier as a blocker, not as a successful cut.

### Applicant Home/detail and guidance branches — current implementation contract

Owner: [`applicant-home-detail-and-guided-page-exploration`](../../openspec/changes/applicant-home-detail-and-guided-page-exploration/design.md); actual acceptance remains in its HANDOFF, not inferred from this catalogue.

| Branch | Divergence from ordinary journey | Rejoin / honest ending |
|---|---|---|
| Desktop versus mobile | Desktop retains existing Home on the left with canonical selected detail on the right; mobile retains brand and Home/QR/Tools dock | Same scoped page/domain facts; browser history and direct links preserve the selected detail |
| Academic review only | Effective follow-up is open without an appearance request | Wait for current recorded instructions; no office visit or repeat booking invented |
| Appearance requested | Effective target department requests appearance | Configured same-institution department office or truthful missing-location fallback; cleared follow-up removes current visit task |
| Decision before result delivery | Local Release Day decision is complete while exact PDF is pending/unavailable | Completion and delivery remain separate; no unissued scores or false download availability |
| Staff document checking | Supplied document items remain Not yet checked | No resubmission request without an explicit safe correction instruction |
| Correction requested | Explicit itemized request is current | Exact safe instructions; verified unrelated items remain intact; current confirmation is a separate event |
| Program plans change | Optional report or official choice uses its existing scoped path | No report mutates quota/program/clearance; post-clearance official corrections require existing reopening authority |
| First exploration | Page-specific Xiam introduction waits until safe, with provider-independent deterministic content | Completion/skip remembered, interrupted progress resumed, explicit replay available; another account/surface is isolated |


## 4. F02 — Applicant identity, intake and review variants

```mermaid
flowchart TD
    Start[Public admission entry] --> Help{Need help first?}
    Help -->|Yes| Inquiry[FAQ or device-bound office inquiry]
    Help -->|No| Kind{Applicant class}
    Inquiry --> Kind
    Kind -->|New applicant| New[Applicable new-applicant fields and requirements]
    Kind -->|Transferee| Transfer[Applicable transfer history and requirements]
    New --> Validate{Current intake and exact consent valid?}
    Transfer --> Validate
    Validate -->|No| Fix[Explain validation or unavailable intake; no submission success]
    Validate -->|Yes| Submit[Submit exact application payload]
    Submit --> Duplicate{Existing-application conflict?}
    Duplicate -->|Yes| Recover[Use supported existing-application access/recovery]
    Duplicate -->|No| Created[Pending attempt and exact reference]
    Created --> Review[Registrar review]
    Review --> Decision{Review outcome}
    Decision -->|Correction| Correct[Requested correction through authorized path]
    Correct --> Review
    Decision -->|Dismiss| Dismiss[Retain decision and history]
    Dismiss --> Reconsider[Reasoned reconsideration only if authorized]
    Reconsider --> Review
    Decision -->|Accept| H2[H2: scheduling handoff]
```

Public applicant type `new` maps to the `freshman` requirement track; `transferee` maps to `transferee`. The confirmation checklist includes applicable all-applicant plus track requirements, but does not prove receipt/verification. Suggestions are optional; unlisted text remains valid. Class affects applicable inputs/documents; it does not authorize a second untraced pipeline, automatic exam exemption, assumed transfer credit, scoring shortcut or different program entitlement. **HOLD** any extra applicant class/exemption until its current policy and form contract are found. Duplicate recovery must not create a second attempt just to simplify recording. Ordinary correction/editability must respect downstream freezes.

**Scenarios:** `V-INT-01` new applicant; `02` transferee; `03` interrupted draft and return; `04` invalid/closed intake or changed consent; `05` duplicate conflict/recovery; `06` correction/resubmission; `07` dismissal/reconsideration; `08` pre-application office inquiry retained after legitimate account claim. Ordinary spine uses `01`; others rejoin H1 or H2 only after the actual state supports it.

**UC anchors:** ADM-001–007. Guest office inquiry is an explicit extension/gap in the old 146-card catalogue, not COM-009/010 renamed. Sources: [intake form](../../openspec/changes/applicant-intake-form-inputs/), [suggestion lists](../../openspec/changes/simple-application-suggestion-lists/), [submission](../../openspec/changes/applicant-submission-guidance/), [public inquiries](../../openspec/changes/public-pre-application-inquiries-and-faq-modal/), [clearance/checklist](../../openspec/changes/admission-clearance-boundary-and-workflow-cohesion/).

## 5. F03 — Booking, switching and publication

```mermaid
flowchart TD
    Accepted[H2 accepted applicant] --> Mode{Assignment path}
    Mode -->|Applicant choice offered| Open[Eligible draft with reservation open]
    Mode -->|Staff assignment| Manual[Authorized draft roster action]
    Mode -->|Automation| Auto[Preview/commit or continuous eligibility]
    Open --> Assigned[Current tentative assignment]
    Manual --> Assigned
    Auto --> Capacity{Target available?}
    Capacity -->|No| Wait[Remain unassigned or in eligible waitlist]
    Capacity -->|Yes| Assigned
    Assigned --> Switch{Change appointment?}
    Switch -->|No| Publish{Publish preflight passes?}
    Switch -->|Current and target draft| Target{Different same-cycle open target with capacity?}
    Target -->|Yes| Move[Own-applicant switch; preserve history and one active assignment]
    Target -->|No| Reject[Reject without losing old appointment]
    Move --> Publish
    Switch -->|Already published/running| Locked[Ordinary switch denied; ask office]
    Publish -->|No| Block[Keep draft; show actual blocker]
    Publish -->|Yes| H3[H3 published schedule]
    H3 --> Unpublish{Authorized unpublish still allowed?}
    Unpublish -->|Yes| Assigned
    Unpublish -->|No| Conduct[Continue published conduct path]
```

Applicant switching, ordinary staff reassignment, monitoring accommodation and a staff member switching the selected session **are different operations**. Do not add a booking-origin or source-booking-mode gate where the applicant switch contract only uses current/target status and ordinary scope/capacity. Conversely, an unchecked expanded acceptance task must not be described as completed because a basic switch Action exists.

**Evidence conflict retained:** applicant-portal HANDOFF Phase 10 reports delivered exam/Release Day switch Actions/routes and focused tests; its expanded tasks 10.1–10.7 remain unchecked, including concurrency and authenticated acceptance. The switches belong in the tree as source-supported candidates with **full recording qualification HOLD**, not as nonexistent features or fully verified end-to-end behavior. Consultation calendar documentation also conflicts with older published-only reservation prose; use the current domain implementation/expanded contract and qualify both domains before filming.

**Scenarios:** `V-SCH-01` manual assignment; `02` applicant initial reservation; `03` automatic assignment; `04` draft exam-slot switch; `05` draft Release Day-slot switch; `06` published switch denial; `07` stale/full target preserves original; `08` unpublish/re-publish recovery where allowed; `09` no capacity/waitlist. Rejoin H3 only after actual publication.

**UC anchors:** EXM-001–007,012–014; CON-001/004 for the Release Day counterpart. Sources: [applicant portal HANDOFF Phase 10](../../openspec/changes/2026-08-15-applicant-portal-interface/HANDOFF.md), [expanded tasks](../../openspec/changes/2026-08-15-applicant-portal-interface/tasks.md), [publication](../../openspec/changes/exam-session-publication-authority/), [distribution](../../openspec/changes/cohort-auto-distribute-engine/).

## 6. F04 — Monitoring movement and conduct exceptions

```mermaid
flowchart TD
    Room[Published or actually running exam] --> Action{Requested operation}
    Action -->|Mark attendance| Window{Actual started and not closed?}
    Window -->|No| Deny[No attendance mutation]
    Window -->|Yes| Attendance{Present / absent / void}
    Attendance -->|Present| Present[Retain eligible present examinee]
    Attendance -->|Absent or void| Incomplete[No invented completion or scores]
    Action -->|Accommodate applicant| Target{Authorized target and current logistics capacity or valid legacy allocation?}
    Target -->|No| Refuse[Reject without partial move]
    Target -->|Yes| Prior{Any prior submission or score?}
    Prior -->|Yes| Refuse
    Prior -->|No| Source{Supported source condition?}
    Source -->|Eligible future/open assignment| Accommodate[Reasoned accommodation with source history]
    Source -->|Completed-source absent| Accommodate
    Source -->|Other condition| Hold[HOLD: no unrestricted mid-exam transfer rule]
    Accommodate --> Window
    Action -->|Manual close| Recorded{Every active assignment has attendance?}
    Recorded -->|No| Missing[Reject manual close; do not infer absent]
    Recorded -->|Yes| Close{Any present examinees?}
    Action -->|Actually overdue reconciliation| Auto[Mark missing attendance absent under reconciliation rules]
    Auto --> Close
    Close -->|Yes| Reconcile[Reconcile eligible submissions and complete session]
    Close -->|Zero| Cancel[Cancel zero-present session; no empty scoring session]
    Cancel --> Pool[Eligible absent/void cases return to staff Ready pool]
    Reconcile --> H4[H4: eligible scoring handoff]
```

Moving an applicant who has already participated is not an acceptable general-purpose demo variation. A valid **monitoring accommodation** must satisfy its own source/target, participation, timing, capacity and provenance rules; publication lock on ordinary roster edits is not a bypass. A session selected in the monitoring UI can change without moving any applicant.

**Exact movement gap:** current accommodation source rejects an in-progress source marked Present or Void, but appears to permit an unrecorded/Absent in-progress source and an already-released terminal Void case. The current spec expressly describes future/open sources and completed-source Absent rescue, not these extra cases. Keep them **HOLD: source/spec mismatch**, not approved normal policy. Any prior submission, assessment-use record or score blocks accommodation. Target must be published or in progress and not closed; the code applies effective-end checking to the in-progress target branch. Accommodation needs Test Administrator authority; Proctor duty alone does not grant it.

**Waitlist is staff-side:** Ready means accepted with no blocking assignment; there is no applicant queue position or automatic replacement booking. Missing attendance blocks manual close; actual overdue reconciliation first records missing attendance as Absent. Zero Present is therefore not synonymous with zero recorded attendance. Present-backed close must also satisfy required allocation guards. Zero-present cancellation/rescheduling is source/HANDOFF-backed, with explicit monitoring-spec coverage still incomplete.

**Scenarios:** `V-MON-01` start/present/close; `02` absent; `03` void/walkout; `04` allowed walk-in/early traveler; `05` completed-source absent rescue; `06` prior participation rejects transfer; `07` full/incompatible target rejects transfer; `08` accidental start revert only when its zero-attendance conditions hold; `09` authorized extension/overdue reconciliation; `10` zero-present cancellation and eligible waitlist return; `11` wrong/revoked Proctor duty denial. Current monitoring is attendance-only; do not restore submission buttons/counts in the tutorial because they exist in old diagrams.

**UC anchors:** EXM-008–011, OPS-002 as historical timing reference only. Source: [monitoring tasks §§1,3,5,7–10](../../openspec/changes/exam-monitoring-attendance-and-walkin-accommodation/tasks.md), [monitoring HANDOFF](../../openspec/changes/exam-monitoring-attendance-and-walkin-accommodation/HANDOFF.md). No time warp is authorized by this plan.

## 7. F05 — Scoring sources and material boundaries

```mermaid
flowchart TD
    Exam[H4 eligible assessment context] --> Source{Approved scoring source}
    Source -->|External final values| Final[Enter all declared final outputs]
    Source -->|Raw scores| Raw[Enter permitted raw values and apply pinned rules/norms]
    Source -->|OMR| Paper{Actual qualified source and capture prerequisites?}
    Source -->|Import| Import[Stage and review file under correct interoffice authority]
    Paper -->|No| Block[HOLD: mock/software preview is not official scoring proof]
    Paper -->|Yes| Review[Capture, resolve identity/duplicates and review uncertain marks]
    Review --> Commit[Explicit authorized score commit]
    Import --> Commit
    Final --> Complete{Required vector complete and current?}
    Raw --> Complete
    Commit --> Complete
    Complete -->|No| Fix[Show incomplete/conflicting evidence; do not finalize]
    Complete -->|Yes| Finalize[Authorized finalization]
    Finalize --> H5[H5: exact-current result preparation]
```

External-final mode includes every declared final output, including composite-labelled outputs; raw-derived outputs remain read-only in raw mode. Formula/item scopes and conversion lineage are versioned. Do not reuse the October 13 generic `0–100` manual-score claim as the current contract. No-paper Kit/session support does not prove that a genuinely zero-subtest Test Setup can be approved or that official OMR works. Direct Assessment/import is an alternative authorized entry, not an unseen substitute for the exam in the normal journey.

**Scenarios:** `V-SCO-01` external-final vector; `02` raw-derived vector; `03` missing/invalid component blocks finalization; `04` staged import/Registrar consent boundary; `05` qualified OMR review/commit (**HOLD** until actual prerequisites); `06` direct assessment (**separate-source qualification**); `07` mock scanner launch/resume (**software demonstration only**).

**UC anchors:** GRD-001–008; OMR-001–039 as the historical non-contiguous card namespace, not 39 existing cards; IMP-001–005. Sources: [assessment tasks §§16–19](../../openspec/changes/assessment-composition-and-session-independence/tasks.md), [versioned instruments](../../openspec/changes/versioned-test-instruments-and-scoring/), [OMR lifecycle](../../openspec/changes/omr-dual-mode-and-flexible-paper-lifecycle/), [interoffice imports](../../openspec/changes/direct-assessment-and-ingestion-interoffice-authority/).

## 8. F06 — Results, scheduling and advising outcomes

```mermaid
flowchart TD
    Scores[H5 finalized scores] --> Prepare[Prepare exact-current frozen document]
    Prepare --> Medium{Encounter/delivery path}
    Medium -->|F2F ordinary pilot| Print[Actual print and current print confirmation]
    Print --> Plan{Release Day assignment path}
    Plan -->|Manual or applicant booking| Manual[Apply existing reservation/readiness rules]
    Plan -->|Batch or continuous automation| Gate[Finalized + current ready document + current print receipt]
    Gate --> Slot[Assign only when eligible target/capacity exists]
    Manual --> Appointment[Publish appointment and attend]
    Slot --> Appointment
    Appointment --> F2F[Ordinary F2F advising]
    Medium -->|Online alternative| Online{Policy, explicit Start and actual media ready?}
    Online -->|No| Hold[HOLD: no simulated media success]
    Online -->|Yes| Encounter[Authorized online encounter]
    F2F --> Decision{Latest advising outcome}
    Encounter --> Decision
    Decision -->|Approve / modify / override| Advised[H7: advised]
    Decision -->|Refer| Referral[Targeted academic review, not advised completion]
    Decision -->|Defer| Deferred[Pending follow-up, not advised completion]
    Referral --> Revisit[Return to counselor when the real workflow permits]
    Deferred --> Revisit
    Revisit --> Decision
    Advised --> F2FOnly{Completed F2F approved outcome?}
    F2FOnly -->|Yes| Queue[Queue exact decision-bound portal-copy preparation/issuance]
    Queue --> PDF{Verified current PDF access ready?}
    PDF -->|No| Pending[Honest Preparing/error; advice remains committed]
    PDF -->|Yes| Available[H8: own-applicant download and print]
    F2FOnly -->|No| Digital[Keep ordinary authorized online release separate]
```

Generated PDF, physical print, physical handover, portal issuance, advising completion and applicant acknowledgement are separate facts. The UI's Home **Result released** row is currently advising-backed presentation; it is not the protected PDF-access predicate. A session moving from the pending panel to today's board is not applicant reassignment. Do not make an online branch pass by joining an arbitrary video room.

**Scenarios:** `V-REL-01` ordinary F2F approved outcome; `02` changed recommendation/override with required rationale; `03` refer; `04` defer; `05` auto-assignment excludes missing/stale/corrected print evidence; `06` portal copy Preparing → available; `07` failed preparation leaves advice committed; `08` explicit physical handover (**separate attestation/device evidence HOLD**); `09` policy/media-gated online encounter (**qualify current provider path**); `10` published future Release Day session opened early; `11` draft assignment remains pending until publication.

**UC anchors:** DOC-002–005; CON-001,003–007. Sources: [delivery contract](../../openspec/changes/consultation-delivery-print-and-online-cohesion/IMPLEMENTATION-CONTRACT.md), [delivery HANDOFF §§18–19 and subsequent amendments](../../openspec/changes/consultation-delivery-print-and-online-cohesion/HANDOFF.md), [automation](../../openspec/changes/cohort-auto-distribute-engine/HANDOFF.md), [Release Day](../../openspec/changes/release-day-session-monitoring-and-readiness/HANDOFF.md).

## 9. F07 — Program choice and coordinated academic follow-up

```mermaid
flowchart TD
    Case[Exact applicant/program/year case] --> Outcome{Current counselor outcome}
    Outcome -->|Approved choice exists| Options{Actual allowed options}
    Options -->|One| Confirm[Applicant explicitly confirms real option]
    Options -->|Multiple| Choose[Applicant selects permitted option and acknowledges]
    Confirm --> H9[H9: effective acknowledged selection]
    Choose --> H9
    Outcome -->|Refer| Access{Current referral-open and released-access gates pass?}
    Access -->|No| Hold[HOLD: reconcile current predicate, do not manufacture release]
    Access -->|Yes| Notice[Targeted reviewer receives permitted in-app attention]
    Notice --> Head[PH or owning Dean opens exact authorized review]
    Head --> Audience{Conversation audience}
    Audience -->|Staff discussion| Internal[Guidance and academic reviewer; staff-only root]
    Audience -->|With applicant| Applicant[Authorized academic reviewer and own applicant; separate root]
    Internal --> Resolve[Explicit authorized review resolution/decline]
    Applicant --> Resolve
    Resolve --> Counselor[Return actual outcome to counselor workflow]
```

Messages, notifications and review resolution are not interchangeable. Opening/reading Messages does not clear Follow-up. Guidance's internal discussion authority must not be promoted into applicant-outreach authority. Protected academic results require current release authority; print readiness alone is insufficient. Private counselor notes stay absent from academic/applicant projections.

**Open contract gap:** the delivery contract's downstream accepted/readiness predicate and the current `OpenProgramFollowUp` released/advised predicate are not fully reconciled. The academic cut deliberately retains the released-result gate. Do not draw a universal pre-release referral-opening path; qualify a case meeting actual current predicates or route the mismatch to its owner.

**Scenarios:** `V-PRG-01` one-option confirmation; `02` multiple recorded alternatives; `03` targeted referral + staff discussion + explicit resolution; `04` separate applicant conversation/reply; `05` wrong program/private audience denial; `06` unread message persists after review cleared; `07` quota or stale selection conflict under ordinary rules. Rejoin H7/H9 only after the applicable real action, not after sending a message.

**UC anchors:** CON-002/008, SUP-001/004–006, COM-009/010. Sources: [academic review HANDOFF](../../openspec/changes/academic-referral-review-and-messaging-cohesion/HANDOFF.md), [program governance](../../openspec/changes/dean-program-head-tabfm-governance/), [delivery downstream contract §5](../../openspec/changes/consultation-delivery-print-and-online-cohesion/IMPLEMENTATION-CONTRACT.md).

## 10. F08 — Optional continuation: Admission Clearance, not enrollment

```mermaid
flowchart TD
    Start[Selected continuation after advice/program work] --> Ready{Contract-required clearance prerequisites satisfied?}
    Ready -->|No| Pending[Show exact pending documents, issuance, choice or targeted follow-up]
    Pending --> Resolve[Correct through actual owner and authorized evidence]
    Resolve --> Ready
    Ready -->|Yes| Registrar[Registrar explicitly confirms Admission Clearance]
    Registrar --> Done[H10: current confirmed completion; applicant thank-you]
    Done --> External[Institutional enrollment occurs outside NEXIAM]
    Done --> Reopen{Authorized correction needed?}
    Reopen -->|Yes, with reason| Withdraw[Withdraw current completion and reopen permitted checks]
    Withdraw --> Ready
    Done -.-> History[Old sheet-issue receipts: read-only history only]
```

Confirmation is terminal; **no new sheet-issue step, enrolling/enrolled stamp or external enrollment claim**. A ready projection is not confirmation. Applicant completion must disappear when clearance is reopened. Paper countersignature resolution remains unavailable without its approved specimen/policy. The latest bounded endpoint cut did not establish a fresh real confirmation/reopen journey, so that recording remains separately qualified.

**CONFLICT, not accepted implementation:** fresh source discovery found the readiness implementation does not explicitly require current result issuance and applicant acknowledgement despite the active contract, and confirmed-clearance freeze is not uniform across all program writers. F08 shows the required target boundary; it must not be narrated as source-enforced end-to-end acceptance. See DISC-ENR-02 and DISC-SUP-03/04.

**Scenarios:** `V-CLR-01` applicable-document verification and confirmation; `02` missing prerequisite blocks confirmation; `03` authorized reasoned reopening and fresh confirmation; `04` retained historical issue receipt does not restore current clearance; `05` paper follow-up method (**HOLD: approved specimen/policy**).

**UC anchors:** ENR-001 is the old readiness anchor. ENR-002/003's old final-enrollment/issue/reversal semantics are historical/retired; link the current replacement explicitly rather than pretending the old card title is still correct. Source: [founder amendment](../../openspec/changes/admission-clearance-boundary-and-workflow-cohesion/proposal.md), [HANDOFF §14](../../openspec/changes/admission-clearance-boundary-and-workflow-cohesion/HANDOFF.md).

## 11. F09 — Supporting families needed for full-system coverage

```mermaid
flowchart LR
    Catalogue[System flow catalogue] --> Core[Admission spine F01-F08]
    Catalogue --> Foundation[Institutional foundations]
    Catalogue --> Production[Assessment and document production]
    Catalogue --> Services[Supporting services and operations]
    Foundation --> Identity[Identity: vouchers, MFA, profile, delegation, sessions]
    Foundation --> Setup[Setup: cycles, requirements, programs, quotas, venues]
    Production --> Materials[Test Setup, Kit, Booklet and OMR qualification]
    Production --> Documents[Document authoring, preview, publication and print]
    Production --> Imports[Import staging, consent, commit and partial recovery]
    Services --> Communications[FAQ, policies, inquiries, notices and read/retry]
    Services --> Reporting[Scoped reports, export and audit]
    Services --> Xiam[Grounded read, proposal, human confirmation and recovery]
    Services --> Operations[Manual/research readers and guarded preparation]
```

These families retain all 14 historical UC domains; they do not imply every operation has a recording script. Their source register and all 90 current change roots are crosswalked in the [reconciliation](USE-CASE-DOCUMENTATION-RECONCILIATION.md). Add concrete clips only after opening the current family cards and owner evidence. Meaningful variants include wrong/foreign/revoked scope, stale version, duplicate/replay, invalid input, empty/unavailable state and interrupted/unknown outcome; do not manufacture every combination of actor, screen width and branch.

Additional catalogue gaps requiring explicit future cards/crosswalks: guest office inquiry/account marriage; independent Test Setup/Kit composition and formula lineage; current clearance confirmation/reopening replacing old ENR semantics; expanded Messages attention and audience-specific initiation. These are not safely covered merely because adjacent old cards exist.

## 12. F10 — Recording coordination strategy

```mermaid
flowchart LR
    Manifest[One run manifest and exact case IDs] --> Coordinator[Single scenario coordinator]
    Coordinator --> Applicant[Separate applicant browser context]
    Coordinator --> Registrar[Separate Registrar context]
    Coordinator --> Exam[Separate TA/proctor contexts as duties require]
    Coordinator --> Guidance[Separate counselor context]
    Coordinator --> Academic[Optional PH/Dean context]
    Applicant --> Barrier[Observe committed outcome and next actor view]
    Registrar --> Barrier
    Exam --> Barrier
    Guidance --> Barrier
    Academic --> Barrier
    Barrier --> Check{Expected current checkpoint reached?}
    Check -->|Yes| Next[Record handoff; advance next actor]
    Next --> Coordinator
    Check -->|No or timeout| Stop[Retain failed clip/trace; record blocker; no bypass]
    Barrier --> Raw[Protected raw artifacts and run ledger]
    Raw --> Edit[Optional local captions/cursor/zoom derivative]
    Edit --> Publish[Inspect privacy and truthfulness before sharing]
```

### Orchestration contract

1. **One coordinator; explicit actors.** Separate browser contexts/cookie jars, not just tabs sharing a login. Keep exact identity/attempt/cycle/session/assignment/document/decision/program/referral/thread IDs in a protected run manifest. No secrets in the public catalogue. Normal staff logins land at `/staff`; the script navigates from there rather than relying on saved intended URLs.
2. **One domain-writing step at a time for the main case.** A role's script ends at a handoff barrier. The coordinator waits for committed state and the next actor's actual UI projection before advancing. Browser context isolation does not isolate database, storage, queues, email or quota. Parallel read observations are useful; concurrent writes to the same case are reserved for an explicitly approved race scenario, not routine recording.
3. **Background work is a real participant.** Observe queue-driven PDF/issuance and polling with bounded readiness waits. A timeout is Pending/failed evidence; do not substitute an arbitrary sleep, direct SQL status update, forced command or GET-side mutation. Only operate workers/notifications under approved environment destinations and scope.
4. **Keep the state vector separate.** Store admission status; assignment and session lifecycle; attendance/submission; scoring/finalization; current document and print receipt; issuance/access; encounter and latest decision; selection/acknowledgement; referral and audience-root IDs; clearance. A single `stage=done` cannot prove these facts.
5. **Fork variants at named checkpoints.** Reuse H1/H2/H3/H5/H7 only through a separately authorized isolated snapshot/clone or ordinary UI reconstruction. A snapshot must cover database and relevant files/queue state consistently. It is not permission to restore the shared application, copy real applicants, reseed protected materials or treat prepared state as filmed history. Identify checkpoint-start clips as variants; only the normal film claims its full continuous lineage.
6. **During monitoring, coordinate visible effects.** Hold applicant and staff views on the same source/target assignment while a permitted accommodation executes. Show source history, target roster/capacity, applicant schedule and no second active assignment. For the forbidden prior-participation branch, show refusal and the unchanged valid assignment. Selecting another session tab is filmed separately as navigation.
7. **Evidence and tutorial are different outputs.** Preserve unedited per-role recordings and protected traces, scenario/version/outcome metadata and meaningful checkpoints. The tutorial may join role clips, add actor/title cards and compress waits, but label edits and pending work. Do not depict shortened waits as measured performance or a mocked printer/media session as real operation.
8. **No credential/MFA shortcut.** Complete normal setup beforehand unless setup itself is the clip. Keep passwords, MFA QR/recovery codes, vouchers, private counseling/assessment content and real identities out of publishable videos. Traces may expose hidden DOM/request content even when the final MP4 is blurred; restrict them separately. Default to local caption-only processing.

### Recording order and readiness gate

| Order | Deliverable | Required qualification |
|---|---|---|
| P0 | Documentation and use-case reconciliation (this cut) | Current source/owner links, diagrams rendered, explicit conflicts; no runtime acceptance claim |
| P1 | **One normal application → advising-done pilot** (`V-INT-01`, ordinary choices from F03–F06) | Approved isolated environment/accounts/materials; ordinary UI creates the operational case; H1–H7 same-case evidence; actual print attestation if F2F |
| P2 | Result-copy and program-choice companion clips | H8/H9 independently proved; asynchronous Preparing/failure shown honestly |
| P3 | Transferee and draft-slot-switch variants | Applicable field/checklist policy; expanded switch acceptance/concurrency holds resolved or explicitly limited |
| P4 | Monitoring accommodation and no-participation refusals | Exact source/target window, no prior submission/score, frozen-capacity/provenance rules and independent actor views |
| P5 | Referral/PH/Dean/applicant coordinated exchange | Current release/referral predicates resolved; separate immutable audiences; explicit review outcome and actual next counselor step |
| P6 | Optional clearance continuation and remaining supporting families | Current confirmation/reopening acceptance, applicable paper-policy holds and owner-specific readiness; no external-enrollment claim |

**Pilot pass criteria:** run the same declared ordinary scenario twice from approved independent starting states; reach H7 for the exact same-case lineage each time; save playable raw artifacts; inspect one captioned derivative for readability, correct actor handoffs and absence of secrets. Failed runs remain retained. No one-click bulk-capture approval or reusable seed/reset procedure is implied. Video automation requires its own scoped OpenSpec before code changes.

## 13. Supporting-module flow diagrams from the fresh discovery loop

These diagrams extend beyond the first-pass admission examples. Their `DISC-*` source/evidence crosswalks are in [reconciliation §8](USE-CASE-DOCUMENTATION-RECONCILIATION.md#8-source-led-module-feature-register). Solid arrows show source-found structural paths; labeled HOLD/conflict nodes are not approved shortcuts. No diagram is a video script, runtime run or permission to exercise an operator command.

### F11 — Staff identity and security lifecycle

```mermaid
stateDiagram-v2
    [*] --> Credentials
    Credentials --> Challenge: existing confirmed factor
    Credentials --> Setup: enrollment required
    Credentials --> Authenticated: policy permits no factor
    Voucher --> Setup: purpose-bound redeem
    Challenge --> Authenticated: valid TOTP or unused recovery
    Challenge --> Credentials: cancel or expire
    Setup --> Authenticated: valid purpose-specific completion
    Authenticated --> OwnProfile: self-service
    OwnProfile --> NewGeneration: security identity changes
    NewGeneration --> Credentials: fresh authentication as required
    Authenticated --> Ended: logout, account invalidation or lease expiry
    Authenticated --> ContextRecovery: stale staff-generation request
    ContextRecovery --> Authenticated: safe staff-home recovery without replay
```

DISC-IDN-01–10: voucher purpose, policy versus enrolled factor, personnel rank, own proof, lease and presence remain separate. Current MFA exemption/disable/office-head and extension-spec conflicts must be resolved by the owner; the policy branch is not a claim that every desired exemption is implemented.

### F12 — Institutional governance dependencies and delegation

```mermaid
flowchart LR
    Actor[Current staff actor] --> Scope[Fresh capability plus institution or program scope]
    Scope --> Staffing[Personnel and separate rank/office ceiling]
    Scope --> Delegation{Delegation type}
    Delegation --> TA[Test Administrator capability set]
    Delegation --> Setup[Cycles / rooms / programs setup grants]
    Setup --> Broad[CONFLICT: all three can add umbrella institution grant]
    Scope --> Cycles[Cycle and application window lifecycle]
    Scope --> Policy[Published policy and exact intake designation]
    Scope --> Catalog[Requirements, suggestions, programs and departments]
    Cycles --> Intake[Public intake and shared import field contract]
    Policy --> Intake
    Catalog --> Intake
    Catalog --> Checklist[Per-attempt requirement snapshot]
    Scope --> Rooms[Venue and spatial lifecycle]
    Rooms --> Logistics[Exam and Release Day logistics]
    Rooms --> Public[Allowlisted public venue navigation]
```

DISC-SET-01–10: read-only readiness is not mutation permission. Lazy policy seeding is a read-side writer; source singleton institution and stored-but-unenforced delegation cycle must not be represented as proven multi-institution/cycle isolation.

### F13 — Versioned scoring provenance and finalization

```mermaid
flowchart TD
    Draft[Test Setup draft and source declarations] --> Approve{Valid review and complete declarations?}
    Approve -->|No| Draft
    Approve -->|Yes| Version[Immutable approved Setup version]
    Version --> Kit[Exact saved composition and locked Kit]
    Kit --> Use[Actual-use administration for exact assignment/sitting]
    Use --> Input{Permitted input source}
    Input -->|Raw| Raw[Append raw and derived dependency revisions]
    Raw --> Norm[Explicit compatible approved norm conversion]
    Input -->|External typed final| Typed[Declared final outputs and external provenance]
    Raw --> Correct[Reasoned pre-final correction invalidates conversion]
    Correct --> Raw
    Norm --> Predicate{Exact finalization predicate complete?}
    Typed --> Predicate
    Predicate -->|No| Missing[Keep open with current missing/conflicting evidence]
    Predicate -->|Yes| Frozen[Immutable exact result set]
    Frozen --> Consumers[Advising, result documents and selected-result readers]
    Frozen --> Hold[Post-final correction HOLD under separate authority]
```

DISC-GRD-01–07: legacy conversion tables, versioned norm packages and typed-final provenance are not interchangeable. Source API no-stanine conflict and new zero-subtest Setup/typed-final CSV gaps remain explicit.

### F14 — Imports: direct commit versus consented continuation

```mermaid
flowchart TD
    File[Authorized file and current cycle policy] --> Analyze[Advisory analyze and mode choice]
    Analyze --> Stage[Durable staged batch and row results]
    Stage --> Mode{Allowed mode and actor authority}
    Mode -->|Applicants only| Registrar[Registrar direct row commit]
    Mode -->|Scores only| Scores[Guidance raw scores into existing exact completed sitting]
    Mode -->|Delegated or dual-authority All-in-One| Direct[Applicant plus Direct Assessment plus raw scores]
    Mode -->|Consent-required All-in-One or Multi-Session| Consent[Registrar approves selected applicant rows or rejects]
    Consent -->|Approve| Resume[Guidance resumes assignment and permitted scores]
    Consent -->|Reject| Rejected[No applicant/scoring execution for rejected consent]
    Registrar --> Complete[Direct batch completed after row pass]
    Scores --> Complete
    Direct --> Complete
    Complete --> Terminal[Failed direct rows have no resume lane found]
    Resume --> Retry[Failed applicant-imported continuation rows can retry]
    Resume --> Downstream[Exact assessment finalization and domain handoff]
```

DISC-IMP-01–04: all these paths are synchronous in inspected source. A failed-row status is not automatically retryable; direct-completed versus consented continuation is a source/spec conflict, not generic retry support.

### F15 — OMR purpose and authority boundaries

```mermaid
flowchart TD
    Source[Designed sheet or uploaded original] --> Author[Owned draft, ordered pages, inventory and identity]
    Author --> Proof[Digital proof and immutable compile]
    Proof --> Qualify[Source/method/page physical challenge and review]
    Qualify --> Hold[HOLD: genuine physical provenance unavailable]
    Proof --> Kit[Exact Kit map with independent Booklet and Setup]
    Kit --> Purpose{Operation purpose}
    Purpose -->|Diagnostic or mock| Diagnostic[Purpose-bound capture/evidence only]
    Purpose -->|Eligible production use| QR{Identity/custody mode}
    QR -->|Signed QR| Queue[Queued sheet analysis and recovery]
    QR -->|QR disabled| Pending[Ordered pending pages and inline shared analysis]
    Pending --> Identity[Pair/confirm same eligible identity; adopt once]
    Queue --> Review[Hash/version-bound issue and item review]
    Identity --> Review
    Review --> Confirm{Exact complete eligible batch?}
    Confirm -->|No| Recover[Named recovery or reasoned correction]
    Confirm -->|Yes| Raw[Assessment raw-result revisions only]
    Raw --> Norm[Separate norm conversion and finalization]
    Sensor[Paired phone sensor with TTL and commands] --> QR
```

DISC-OMR-01–11: no physical qualification inferred from compiled/mock/camera/stock state. Direct activation guard, production route prefix, obsolete pairing/options, worker size/timeout and real corpus gaps remain conflicts, not branches asserted to work.

### F16 — Three different document lifecycles

```mermaid
flowchart LR
    Result[ResultSheetTemplate owner draft] --> ResultPreview[Builder preview or queued Word preview]
    ResultPreview --> ResultActive[Save and explicit result-template activation]
    ResultActive --> Prepared[Current result document from frozen result]
    Prepared --> Pinned[Pinned result print jobs and protected artifact]
    Pinned --> Receipt[Separate attributable current physical-print receipt]
    Office[Office ReportTemplate surface/office/fields/grain/slots] --> OfficeSave[Mutable save and explicit activation]
    OfficeSave --> Render[Scope-authorized sync single HTML or queued office print]
    Render --> OfficeArtifact[Protected office artifact and optional print audit]
    Message[Notice message draft] --> Bind[Explicit ready document-version binding]
    Physical[Separate notice physical-document draft] --> Preview[Source/revision-bound PDF preview proof]
    Preview --> Version[Immutable notice document definition/version]
    Version --> Bind
    Bind --> Publish[Publish message through notice owner]
```

DISC-DOC-01–10: office print audit/local browser metadata is not the result print receipt. Source-found mutable office inputs/empty-data sample fallback/retention, thumbnail synchronous GET, notice PDF recompute and unwired bundle/email-import routes remain unresolved.

### F17 — Public information, inquiries and notification delivery

```mermaid
flowchart TD
    Publish[Authorized public policy/content/FAQ publication] --> Public[Eligibility-filtered public browse]
    Public --> Intake[Exact current intake consent]
    Public --> Inquiry[Device-bound office inquiry]
    Inquiry --> Claim[Legitimate Apply/login claims same inquiry root]
    Claim --> Office[Office-scoped reply/read/resolve]
    Domain[Committed ordinary domain transition] --> Intent[Typed recipient/channel/content-frozen intent]
    Intent --> Valid{Current business-validity allows delivery?}
    Valid -->|No| Superseded[Superseded; no channel I/O]
    Valid -->|Yes| Channel{Channel}
    Channel -->|In-app| Inbox[Durable own inbox row]
    Inbox --> Seen[Projection surfaced state]
    Seen --> Read[Explicit read watermark]
    Channel -->|Mail| Attempt[Provider attempt]
    Attempt -->|Failure| Retry[Backoff and bounded recovery]
    Attempt -->|Ambiguous| Unknown[Unknown outcome; no blind automatic resend]
    Unknown --> Review[Scoped manual decision with duplicate-risk acknowledgement]
```

DISC-ADM-01–05 and DISC-COM-01–07: public publication is not automatically notification broadcast; office, staff-only case and applicant-support roots differ. Inquiry production availability, master-switch consumption, credential-email authority and unknown-outcome retry contract remain unresolved.

### F18 — Xiam turn, tools, proposal and run recovery boundaries

```mermaid
flowchart TD
    Actor[Authenticated actor and server surface/mode] --> Turn[Minimize input; idempotent turn and usage reserve]
    Turn --> Run[Inline or queued run]
    Run --> Tool{Current permitted read or proposal}
    Tool -->|Read| Evidence[Authorized Query and bounded evidence projection]
    Tool -->|Propose| Pending[Exact durable reviewable proposal]
    Pending --> Confirm{Creator confirms with fresh required proof?}
    Confirm -->|No/cancel/expired| Invalidate[No domain write]
    Confirm -->|Yes| Action[Fresh domain authorization and ordinary Action]
    Action --> Receipt[Stored result/receipt and output firewall]
    Evidence --> Receipt
    Receipt --> Stream[Actor-owned snapshot/SSE cursor replay]
    Run --> Cancel[Cooperative cancel; upstream abort may be unsupported]
    Run --> Crash[Interrupted run]
    Crash --> Gap[HOLD: no stale-run lease reclaimer found]
    Usage[Hourly usage reconciliation] --> Unknown[Stale budget hold unknown; not run recovery]
```

DISC-XIA-01–06/09–11: registered model tools, HTTP-only capabilities and internal skill residue differ. Missing pack-key persistence, safety-tier default, generic report citations and uniform all-tool receipt proof remain source/contract gaps.

### F19 — Knowledge governance, index and policy dependency

```mermaid
flowchart TD
    Author[Scoped staff creates text FAQ/policy source] --> Extract[Quarantine and text extraction/sanitization]
    Extract --> Review[Review-required version and fixtures]
    Review --> Approval[Independent approval / required office consensus]
    Approval --> Publish[Publish exact latest version]
    Publish --> Index[Index job activates lexical entry]
    Index --> Staff[Staff knowledge read]
    Index --> Public[Allowlisted public/applicant FAQ query]
    Governing[Governing public policy revision changes] --> Invalidate[Invalidate affected approved/active FAQ]
    Invalidate --> Recertify[Recertification/approval-history contract]
    Revoke[Authorized revoke] --> Remove[Remove index and reject delayed stale publish]
    Publish --> Race[CONFLICT: indexing-time policy change not rechecked at activation]
    Public --> Guard[Query rechecks current dependency]
```

DISC-XIA-07/08: diagram shows the intended approval/consensus boundary with current source conflicts explicitly retained. Request/detail field omissions, absent-signature publication and direct recertify approval are not accepted implementations of that target. Applicant FAQ browsing does not prove an applicant Xiam retrieval tool exists.

### F20 — Reports, audit and exact operator preparation

```mermaid
flowchart TD
    Staff[Current authorized staff] --> Report[Capability-shaped report and filtered export]
    Report --> Scope[Surface/data/field/program/cycle scope]
    Scope --> Artifact[CSV/DOCX/PDF output or scoped print pipeline]
    Staff --> Audit[Scoped audit/presence view or selected export]
    Audit --> Redact[Projected redaction and audit of export]
    Redact --> Limits[Stored hashes are not independently verified ledger]
    Operator[Authorized local/testing operator] --> Preview[Exact purpose/set/input preview with UUID and expiry]
    Preview --> Check{Fresh identity/scope/digest/revision still matches?}
    Check -->|No/expired| Conflict[Conflict; fresh preview required]
    Check -->|Yes, explicit confirm| Commit[Locked domain work and audit]
    Commit --> Replay[Exact replay returns recorded operation result]
    Reader[Guide/research/manuscript reader] --> Reference[Read-only reference path where actually read-only]
    Reference --> NotAuthority[No fixture grant or workflow acceptance]
```

DISC-REP-01–05 and DISC-OPS-01–10: reports need per-surface semantic/privacy qualification; exact-operation command names are not global resets. Docs-state/annotations/health/policy/notice/overdue-read effects remain writers even if entered from a reader or GET surface.

## 14. Discovery coverage and continuation boundary

The [reconciliation register](USE-CASE-DOCUMENTATION-RECONCILIATION.md#8-source-led-module-feature-register) lists source-found operation families and their existing UC anchors or NEW-GAP extensions, with normal final facts, variants/errors, recovery/background work, handoffs and source/authority references. Its closing section documents the source census, conflicts, unexamined boundaries and next discovery targets. All nine assigned module slices have returned; that is a completed exploratory loop, **not proof the catalogue contains every possible feature or branch**.

No video script, recording, application behavior change, shared database query/mutation, fixture operation, provider/device call or application test was performed. Diagram rendering and citation/identifier/census checks validate the documentation only. Rehearsal or automation requires a later explicitly scoped environment, source/authority and operational authorization.

