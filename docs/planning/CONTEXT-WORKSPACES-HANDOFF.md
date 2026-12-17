# Context Workspaces & Applicant Conversations — Definitive Architecture & Handoff Specification

**Document Status:** SOLIDIFIED ARCHITECTURE & IMPLEMENTATION HANDOFF  
**Review Date:** 2026-10-08  
**Reviewing Authority:** Reviewer Agent (Ask Matt / Pocock Greenfield Review Track)  
**Foundational Grounding:** GF-04 (Traceability), GF-21 (Capability Authorization), D-087 (`Shared institutional setup + Program Head quota write`), D-016 (`Inherent Test Administrator`), D-024 (`Durable applicant identity vs cycle attempts`), D-079 (Refusal Inquiry Handoff), D-092 (Human Case Messaging Reliability)  
**Active OpenSpec Change Boundaries:**  
- `dean-program-head-tabfm-governance` (Program Quotas, Registrar Grants, Governance Discussions, Advising Notes)  
- `case-messaging-reliability-and-applicant-replies` (Internal & Applicant Support Threads, Sequence Watermarks, Reliable Chat)  
- `applicant-office-inquiries-and-xiam-handoff` (Applicant Office Inquiries, Desk Queues, Xiam Proposals)  
- `admission-clearance-boundary-and-workflow-cohesion` (Clearance State Transition, Enrollment Reconciliation)  

---

## 1. Executive Summary

This specification solidifies the system architecture for **Context Workspaces and Applicant Conversations** across the NEXIAM greenfield platform (`system/`). It integrates months of architectural reviews, UX prototypes, and concurrency analyses into a single, concrete, immutable developer and founder handoff document.

### Core Decisions Solidified

1. **Dual-Axis Context Separation (Hierarchy vs. Identity):**
   - **Axis 1 (Organizational Hierarchy):** `Institution` → `Academic Department` → `Academic Program` → `Academic Cycle`. This axis governs curriculum cataloging, quota governance, and administrative oversight. Staff actors are assigned participants within this topology, *never* hierarchical nodes.
   - **Axis 2 (Applicant Journey):** `ApplicantIdentity` (durable human identity across years) → `AdmissionAttempt` (institution- and cycle-scoped application instance) → `RecordThread` / `ApplicantOfficeInquiry` (contextual conversations). Conversations are strictly pinned to attempts, never collapsed across cycles or confused with administrative organizational roots.

2. **Quota Surface Consolidation (Canonical Hub vs. Overview):**
   - **Single Canonical Editor:** Resides exclusively inside the **Program Hub** (`/setup/programs/{program}/hub?tab=quotas`), scoped to the selected Academic Program and active/authorized `AcademicCycle`.
   - **Read-Only Overview:** The global `/setup/quotas` page is preserved strictly as a read-only cross-program analytical comparison grid. It features direct deep links ("Open Program Quota") targeting the canonical Program Hub editor while completely retiring the duplicate edit form.
   - **Preserved Governance Elements:** Bundled Registrar quota grants (`program.quota.read` + topic discussion) and chronological quota change audit logs (recent 8 changes surfaced visibly) remain first-class citizens in the canonical Program Hub.

3. **Resolution of Concurrency & Mutex Blocker (Tasks 4.0–4.3):**
   - Tasks 4.0–4.3 of `dean-program-head-tabfm-governance` are formally held pending the integration of a unified cycle-level mutex protocol (`AssignmentPlanningMutex::run` using `DOMAIN_QUOTA`).
   - The critical defect identified is that current reservation writers (`SelectApplicantProgram`, `TransferApplicantProgramSelection`, `ResolveProgramFollowUp`, `SetGuidanceProgramPool`) suffer from lock-order inversion and fail to serialize concurrent initial creation of absent quota roots. This document specifies the exact unified lock acquisition sequence required to unblock implementation.

4. **Conversational Workspace Topology (No CRUD Modals):**
   - Eliminates disruptive creation modals in favor of a cohesive, inline subject + first-message creation pattern.
   - Staff applicant conversation surfaces are partitioned into two strictly segregated lanes: **Staff Only** (internal Program Head ↔ Guidance collaboration) and **With Applicant** (applicant-visible program-specific support).
   - Applicant portal conversations are restricted strictly to **Office Inquiries** directed to verified administrative desks (`registrar` or `guidance`), completely isolated from internal staff deliberations and governance discussions.

5. **Standardized Reason Field Catalog:**
   - All human-entered rationale inputs across the platform (quota capacity adjustments, Registrar grant lifecycle, advising note revisions, inquiry resolutions, and consultation deferrals) adopt a unified prefill suggestion catalog with click-to-fill chips and mandatory server-side validation.

6. **Prototype Evidence & Validation:**
   - Standalone prototype hosted at `http://localhost:18000/context-workspaces-ui-lab.html` and `docs/context-workspaces-ui-lab.html`.
   - Cryptographic parity confirmed: **SHA-256 `b67850014d720d64861e275f8ef0a203245320e5a73d233fa520afd411c6b795`** on both copies.
   - Verified synthetic interaction passes: responsive mobile layouts (320px/390px/1440px), uncertain-send idempotency retry, draft isolation across thread switches, and zero layout shift.

---

## 2. Architecture Blueprints

### Blueprint 1: Dual-Axis Identity & Context Topology

The NEXIAM platform strictly maintains separation between the organizational structure that governs academic offerings and the durable identities of applicants traversing the admissions lifecycle.

```mermaid
graph TD
    subgraph Organizational Context Axis [Axis 1: Academic & Organizational Governance]
        Inst[Institution: code, name]
        Dept[Department: code, name, dean_user_id]
        Prog[Program: code, title, department_id]
        Cycle[AcademicCycle: code, year, semester, is_active]
        
        Inst -->|owns| Dept
        Dept -->|contains| Prog
        Prog -->|bound to cycle| Cycle
        
        User[User: Staff Actor]
        User -.->|assigned as Program Head| Prog
        User -.->|assigned as Dean via dean_user_id| Dept
    end

    subgraph Applicant Identity Axis [Axis 2: Applicant Journey & Durable Identity]
        AppIdent[ApplicantIdentity: durable UUID, national_id, email, birthdate]
        AppAttempt[AdmissionAttempt: cycle_id, institution_id, reference_code, status]
        
        AppIdent -->|applies across cycles| AppAttempt
        AppAttempt -.->|references target| Prog
        AppAttempt -.->|scoped to active| Cycle
        
        subgraph Conversation Threads
            InternalThread[RecordThread: type=internal_ph_guidance]
            SupportThread[RecordThread: type=applicant_support]
            OfficeInq[ApplicantOfficeInquiry: office=registrar|guidance]
        end
        
        AppAttempt -->|hosts internal staff case| InternalThread
        AppAttempt -->|hosts applicant-facing support| SupportThread
        AppAttempt -->|hosts administrative ticket| OfficeInq
    end
```

### Blueprint 2: Quota Consolidation & Navigation Architecture

The dual-editor anti-pattern between Program Hub and Cross-Program Quotas is eliminated. Quota mutation is consolidated into the canonical Program Hub editor, while the global `/setup/quotas` page becomes a read-only comparison matrix.

```mermaid
graph LR
    subgraph Cross-Program Overview [/setup/quotas]
        OverviewGrid[Cross-Program Quota Table
- Capacity, Committed, Remaining
- Over-Capacity Flag
- Academic Cycle Selector]
        
        DeepLink[Deep Link Action:
'Open Program Quota']
        OverviewGrid -->|Click| DeepLink
    end

    subgraph Canonical Program Hub [/setup/programs/{program}/hub?tab=quotas]
        HubHeader[Program Header: Institution > Dept > Program]
        CycleSelector[Cycle Context: Selected AcademicCycle]
        
        subgraph Quota Tab Surface
            CanonicalForm[Canonical Quota Editor
- Capacity Slots
- Reason Note + Suggestion Chips
- Save Quota Action]
            RecentHistory[Recent Change Log
- Up to 8 Changes
- Version, Old/New, Actor, Reason]
            GrantManager[Registrar Quota Grants
- Issue / Revoke Controls
- Bundled Fact + Discussion Read]
            GovDiscussion[Contextual Quota Discussion
- Topic: quota
- ProgramGovernanceThread]
        end
    end

    DeepLink -->|Redirect with ?tab=quotas&cycle_id=X| CanonicalForm
```

### Blueprint 3: Conversational Workspace Routing & Audience Segregation

Conversations are partitioned across three distinct domains, each maintaining strict audience isolation, dedicated database models, independent sequence cursors, and separate notification dispatchers.

```mermaid
graph TB
    subgraph Staff Case Workspace [/admission-support/{attempt}]
        direction TB
        StaffPicker[Conversations Segmented Control]
        
        subgraph Lane 1: Staff Only
            InternalList[Internal PH & Guidance Threads
RecordThread: type=internal_ph_guidance]
            InternalTranscript[Transcript: Left/Right Bubbles
Audience: Program Head & Guidance Staff Only]
            InternalComposer[Inline Composer: Subject + 1st Message
Character Limit: 4,000 chars]
        end
        
        subgraph Lane 2: With Applicant
            SupportList[Applicant-Visible Threads
RecordThread: type=applicant_support]
            SupportTranscript[Transcript: Left/Right Bubbles
Audience: Applicant + Assigned Program Head]
            SupportComposer[Inline Composer: Subject + 1st Message
Initiation: Program Head Only]
        end
        
        StaffPicker -->|Select Staff Only| InternalList
        StaffPicker -->|Select With Applicant| SupportList
        InternalList --> InternalTranscript --> InternalComposer
        SupportList --> SupportTranscript --> SupportComposer
    end

    subgraph Applicant Portal Workspace [/applicant/inquiries]
        AppList[Office Inquiries List
ApplicantOfficeInquiry: office=registrar|guidance]
        AppTranscript[Transcript: Left/Right Bubbles
Audience: Applicant + Desk Staff]
        AppComposer[Inline Composer:
Destination Office + Subject + 1st Message]
        
        AppList --> AppTranscript --> AppComposer
    end

    InternalTranscript -.->|NEVER LEAKS TO| ApplicantPortal[Applicant Portal]
    SupportTranscript -.->|VISIBLE TO| ApplicantPortal
```

---

## 3. Exact API & Data Contracts

### 3.1 Route Specification Table

| HTTP Method | URI Pattern | Controller & Method | FormRequest | GF-21 Capability Key | Return Type / Wire Shape | Concurrency & Transaction Boundary |
|---|---|---|---|---|---|---|
| `GET` | `/setup/programs/{program}/hub` | `ProgramHubController@show` | None (URL params) | `REGISTRAR_SETUP_MANAGE` or `PROGRAM_HEAD_VIEW` | Inertia (`Setup/Programs/Hub.svelte`) | Read-only; queries program, authorized cycles, quota facts, announcements, policies, benchmarks |
| `GET` | `/setup/quotas` | `ProgramQuotaController@index` | None (Query params) | `GOVERNANCE_QUOTA_READ` or `PROGRAM_QUOTA_MANAGE` | Inertia (`Setup/Quotas.svelte`) | Read-only; cross-program comparison projection; historical cycle support |
| `POST` | `/setup/quotas` | `ProgramQuotaController@store` | `StoreProgramQuotaRequest` | `PROGRAM_QUOTA_MANAGE` | Redirect to Hub with flash receipt | **MUTEX PROTECTED**: `AssignmentPlanningMutex::run` (`DOMAIN_QUOTA`) → DB Transaction → row lock → upsert |
| `POST` | `/setup/quotas/programs/{program}/cycles/{cycle}/registrar-grants` | `ProgramQuotaController@issueRegistrarGrant` | `ManageRegistrarGrantRequest` | `REGISTRAR_SETUP_MANAGE` | JSON receipt / Redirect | DB Transaction → Version check on latest grant lineage → append issue record |
| `POST` | `/setup/quotas/programs/{program}/cycles/{cycle}/registrar-grants/revoke` | `ProgramQuotaController@revokeRegistrarGrant` | `ManageRegistrarGrantRequest` | `REGISTRAR_SETUP_MANAGE` | JSON receipt / Redirect | DB Transaction → Version check on latest grant lineage → append revocation record |
| `GET` | `/setup/admission-support/programs/{program}/cycles/{cycle}/governance` | `ProgramGovernanceController@index` | None (URL params) | `GOVERNANCE_DISCUSSION_READ` | Inertia (`GovernanceDiscussionPanel.svelte`) | Read-only; topic-filtered threads list (`benchmark`, `quota`, `advising`) |
| `POST` | `/setup/admission-support/programs/{program}/cycles/{cycle}/discussions` | `ProgramGovernanceController@open` | `OpenGovernanceDiscussionRequest` | `GOVERNANCE_DISCUSSION_SEND` | JSON `ProgramGovernanceThread` + receipt | **ATOMIC OPEN**: DB Transaction → Lock cycle/program context → Insert thread + message 1 + audit |
| `POST` | `/setup/admission-support/discussions/{thread}/messages` | `ProgramGovernanceController@sendMessage` | `SendGovernanceMessageRequest` | `GOVERNANCE_DISCUSSION_SEND` | JSON `ProgramGovernanceMessage` + receipt | DB Transaction → Lock thread row → verify open state → insert message → advance read watermark |
| `POST` | `/staff/programs/{program:code}/applicants/{attempt}/threads` | `ProgramHeadActionController@openThread` | `OpenRecordThreadRequest` | `RECORD_THREAD_PARTICIPATE` | JSON `RecordThread` + receipt | **ATOMIC OPEN**: DB Transaction → Lock attempt → Insert internal thread + message 1 + audit |
| `POST` | `/staff/programs/{program:code}/applicants/{attempt}/support-conversations` | `ProgramHeadActionController@openSupportConversation` | `OpenApplicantSupportConversationRequest` | `PROGRAM_HEAD_MESSAGE` | JSON `RecordThread` + receipt | **ATOMIC OPEN**: DB Transaction → Lock attempt → Insert support thread + message 1 (seq=1) + audit |
| `POST` | `/case-conversations/{thread}/messages` | `CaseConversationController@sendMessage` | `SendCaseConversationMessageRequest` | `RECORD_THREAD_PARTICIPATE` | JSON `CaseConversationMessageDTO` | DB Transaction → Lock attempt then thread → verify sequence → insert message → enqueue notice |
| `POST` | `/applicant/inquiries` | `ApplicantOfficeInquiryController@store` | `CreateApplicantOfficeInquiryRequest` | `APPLICANT_INQUIRY_CREATE` | JSON `ApplicantOfficeInquiry` + receipt | **ATOMIC OPEN**: DB Transaction → Verify demo actor fence → Lock attempt → Insert inquiry + message 1 (seq=1) |
| `POST` | `/inquiries/{inquiry}/messages` | `ApplicantOfficeInquiryController@reply` | `ReplyApplicantOfficeInquiryRequest` | `APPLICANT_INQUIRY_REPLY` | JSON `ApplicantOfficeInquiryMessage` | DB Transaction → Lock inquiry row → verify open state → verify sequence → insert message |
| `POST` | `/inquiries/{inquiry}/resolve` | `ApplicantOfficeInquiryController@resolve` | `ResolveApplicantOfficeInquiryRequest` | `APPLICANT_INQUIRY_RESOLVE` | JSON receipt | DB Transaction → Lock inquiry row → state `resolved` → append resolution audit |

### 3.2 Database Models & Persistence Schema

#### 1. Quota & Governance Storage

```sql
-- Canonical Quota Root
CREATE TABLE program_quotas (
    id BIGSERIAL PRIMARY KEY,
    institution_id BIGINT NOT NULL REFERENCES institutions(id),
    academic_cycle_id BIGINT NOT NULL REFERENCES academic_cycles(id),
    program_id BIGINT NOT NULL REFERENCES programs(id),
    capacity_slots INTEGER NOT NULL DEFAULT 0 CHECK (capacity_slots >= 0),
    created_at TIMESTAMP WITH TIME ZONE NOT NULL,
    updated_at TIMESTAMP WITH TIME ZONE NOT NULL,
    CONSTRAINT uq_program_quotas_cycle_prog UNIQUE (academic_cycle_id, program_id)
);
CREATE INDEX idx_program_quotas_inst_cycle ON program_quotas(institution_id, academic_cycle_id);

-- Append-Only Quota Audit Log
CREATE TABLE program_quota_changes (
    id BIGSERIAL PRIMARY KEY,
    program_quota_id BIGINT NOT NULL REFERENCES program_quotas(id) ON DELETE CASCADE,
    academic_cycle_id BIGINT NOT NULL REFERENCES academic_cycles(id),
    program_id BIGINT NOT NULL REFERENCES programs(id),
    actor_user_id BIGINT NOT NULL REFERENCES users(id),
    version_number INTEGER NOT NULL,
    previous_capacity INTEGER NOT NULL,
    new_capacity INTEGER NOT NULL,
    change_reason TEXT NOT NULL,
    operation_key VARCHAR(64) NOT NULL,
    committed_at TIMESTAMP WITH TIME ZONE NOT NULL,
    CONSTRAINT uq_quota_changes_version UNIQUE (program_quota_id, version_number),
    CONSTRAINT uq_quota_changes_opkey UNIQUE (operation_key)
);

-- Registrar Bundled Quota Grants
CREATE TABLE registrar_quota_grants (
    id BIGSERIAL PRIMARY KEY,
    institution_id BIGINT NOT NULL REFERENCES institutions(id),
    academic_cycle_id BIGINT NOT NULL REFERENCES academic_cycles(id),
    program_id BIGINT NOT NULL REFERENCES programs(id),
    recipient_user_id BIGINT NOT NULL REFERENCES users(id),
    granter_user_id BIGINT NOT NULL REFERENCES users(id),
    action_type VARCHAR(16) NOT NULL CHECK (action_type IN ('issued', 'revoked')),
    version_number INTEGER NOT NULL,
    reason TEXT NOT NULL,
    receipt_key VARCHAR(64) NOT NULL,
    created_at TIMESTAMP WITH TIME ZONE NOT NULL,
    CONSTRAINT uq_registrar_grants_version UNIQUE (academic_cycle_id, program_id, recipient_user_id, version_number),
    CONSTRAINT uq_registrar_grants_receipt UNIQUE (receipt_key)
);
```

#### 2. Program Governance Discussions

```sql
CREATE TABLE program_governance_threads (
    id BIGSERIAL PRIMARY KEY,
    institution_id BIGINT NOT NULL REFERENCES institutions(id),
    academic_cycle_id BIGINT NOT NULL REFERENCES academic_cycles(id),
    program_id BIGINT NOT NULL REFERENCES programs(id),
    topic VARCHAR(32) NOT NULL CHECK (topic IN ('benchmark', 'quota', 'advising')),
    subject VARCHAR(255) NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'open' CHECK (status IN ('open', 'closed', 'resolved')),
    created_by_user_id BIGINT NOT NULL REFERENCES users(id),
    created_at TIMESTAMP WITH TIME ZONE NOT NULL,
    updated_at TIMESTAMP WITH TIME ZONE NOT NULL
);

CREATE TABLE program_governance_messages (
    id BIGSERIAL PRIMARY KEY,
    program_governance_thread_id BIGINT NOT NULL REFERENCES program_governance_threads(id) ON DELETE CASCADE,
    sender_user_id BIGINT NOT NULL REFERENCES users(id),
    body TEXT NOT NULL CHECK (LENGTH(body) <= 8000),
    operation_key VARCHAR(64) NOT NULL,
    created_at TIMESTAMP WITH TIME ZONE NOT NULL,
    CONSTRAINT uq_gov_msg_opkey UNIQUE (operation_key)
);

CREATE TABLE program_governance_reads (
    id BIGSERIAL PRIMARY KEY,
    program_governance_thread_id BIGINT NOT NULL REFERENCES program_governance_threads(id) ON DELETE CASCADE,
    user_id BIGINT NOT NULL REFERENCES users(id),
    last_read_message_id BIGINT NOT NULL REFERENCES program_governance_messages(id),
    read_at TIMESTAMP WITH TIME ZONE NOT NULL,
    CONSTRAINT uq_gov_reads_user_thread UNIQUE (user_id, program_governance_thread_id)
);
```

#### 3. Case Conversations (Staff Internal & Applicant Support)

```sql
CREATE TABLE record_threads (
    id BIGSERIAL PRIMARY KEY,
    institution_id BIGINT NOT NULL REFERENCES institutions(id),
    admission_attempt_id BIGINT NOT NULL REFERENCES admission_attempts(id),
    program_id BIGINT NOT NULL REFERENCES programs(id),
    thread_type VARCHAR(32) NOT NULL CHECK (thread_type IN ('internal_ph_guidance', 'applicant_support')),
    subject VARCHAR(255) NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'open' CHECK (status IN ('open', 'closed')),
    current_sequence INTEGER NOT NULL DEFAULT 0,
    created_by_user_id BIGINT NOT NULL REFERENCES users(id),
    created_at TIMESTAMP WITH TIME ZONE NOT NULL,
    updated_at TIMESTAMP WITH TIME ZONE NOT NULL
);

CREATE TABLE record_thread_messages (
    id BIGSERIAL PRIMARY KEY,
    record_thread_id BIGINT NOT NULL REFERENCES record_threads(id) ON DELETE CASCADE,
    sender_user_id BIGINT NOT NULL REFERENCES users(id),
    sequence_number INTEGER NOT NULL,
    body TEXT NOT NULL CHECK (LENGTH(body) <= 4000),
    operation_key VARCHAR(64) NOT NULL,
    sent_at TIMESTAMP WITH TIME ZONE NOT NULL,
    CONSTRAINT uq_record_thread_seq UNIQUE (record_thread_id, sequence_number),
    CONSTRAINT uq_record_thread_msg_opkey UNIQUE (operation_key)
);

CREATE TABLE record_thread_reads (
    id BIGSERIAL PRIMARY KEY,
    record_thread_id BIGINT NOT NULL REFERENCES record_threads(id) ON DELETE CASCADE,
    user_id BIGINT NOT NULL REFERENCES users(id),
    last_read_sequence INTEGER NOT NULL DEFAULT 0,
    read_at TIMESTAMP WITH TIME ZONE NOT NULL,
    CONSTRAINT uq_record_thread_reads UNIQUE (user_id, record_thread_id)
);
```

#### 4. Applicant Office Inquiries

```sql
CREATE TABLE applicant_office_inquiries (
    id BIGSERIAL PRIMARY KEY,
    institution_id BIGINT NOT NULL REFERENCES institutions(id),
    academic_cycle_id BIGINT NOT NULL REFERENCES academic_cycles(id),
    applicant_identity_id BIGINT NOT NULL REFERENCES applicant_identities(id),
    admission_attempt_id BIGINT NOT NULL REFERENCES admission_attempts(id),
    destination_office VARCHAR(16) NOT NULL CHECK (destination_office IN ('registrar', 'guidance')),
    subject VARCHAR(120) NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'open' CHECK (status IN ('open', 'resolved', 'closed')),
    current_sequence INTEGER NOT NULL DEFAULT 0,
    operation_key VARCHAR(64) NOT NULL,
    created_at TIMESTAMP WITH TIME ZONE NOT NULL,
    updated_at TIMESTAMP WITH TIME ZONE NOT NULL,
    CONSTRAINT uq_office_inquiry_opkey UNIQUE (operation_key)
);

CREATE TABLE applicant_office_inquiry_messages (
    id BIGSERIAL PRIMARY KEY,
    applicant_office_inquiry_id BIGINT NOT NULL REFERENCES applicant_office_inquiries(id) ON DELETE CASCADE,
    sender_type VARCHAR(16) NOT NULL CHECK (sender_type IN ('applicant', 'staff')),
    sender_id BIGINT NOT NULL,
    sequence_number INTEGER NOT NULL,
    body TEXT NOT NULL CHECK (LENGTH(body) <= 4000),
    operation_key VARCHAR(64) NOT NULL,
    sent_at TIMESTAMP WITH TIME ZONE NOT NULL,
    CONSTRAINT uq_office_inquiry_seq UNIQUE (applicant_office_inquiry_id, sequence_number),
    CONSTRAINT uq_office_inquiry_msg_opkey UNIQUE (operation_key)
);
```

### 3.3 Cursor & Read Watermark Contracts

Due to the disparate storage and security boundaries, **cursors and read tokens MUST NOT be unified into a single generic format**. Each domain enforces its verified native protocol:

1. **Program Governance Discussions:**
   - **Ordering:** Deterministic `created_at ASC, id ASC`.
   - **Pagination:** Numeric `before_message_id` cursor for fetching older historical records.
   - **Read Watermark:** Monotonic `last_read_message_id` stored in `program_governance_reads`. Advancing requires validating that the target message actually belongs to the thread.

2. **Case Conversations (`RecordThread`):**
   - **Ordering:** Strict commit-ordered `sequence_number ASC` (1, 2, 3...).
   - **Pagination:** Fixed 50-message windows anchored to sequence numbers.
   - **Read Token & Watermark:** HMAC-signed observation token (`signed_observation_token` encoding `{thread_id, observed_sequence, expires_at}`). Server validates signature before monotonically advancing `last_read_sequence` in `record_thread_reads`.

3. **Applicant Office Inquiries:**
   - **Ordering:** Strict `sequence_number ASC`.
   - **Security:** String-based sequence cursors with inquiry-namespaced observation tokens. Prevents sequence probing between distinct admission attempts.

### 3.4 Idempotency & Operation Receipts

Every mutating Action implements canonical payload-bound idempotency using SHA-256 operation keys:

$$\text{OperationKey} = \text{SHA256}(\text{actor\_id} \parallel \text{context\_type} \parallel \text{context\_id} \parallel \text{action\_name} \parallel \text{normalized\_payload} \parallel \text{client\_token})$$

1. **Exact Replay Guarantee:** If an action is retried with an identical `OperationKey` and identical payload, the backend detects the existing receipt in the database transaction and returns the original committed response without duplicating database records, sequence increments, audits, or notification dispatches.
2. **Conflicting Replay Rejection:** If an action is retried with the same `client_token` but a modified payload, the backend immediately throws an `IdempotencyConflictException` (HTTP 409 Conflict).
3. **Uncertain Send Recovery:** On client network timeout or 5xx error, the client UI retains the exact text and `client_token`. The user is offered a "Retry Same Send" action, which re-executes the exact payload-bound request against the server.

---

## 4. Security & Privacy Boundaries

### 4.1 Decision Authority & Role Scope Resolution

Under GF-21 and NEXIAM greenfield architecture, **Spatie roles and permissions are purely diagnostic helpers**. All authorization decisions are strictly evaluated through `CapabilityAuthorizer::decideFresh()` and domain-specific authorizers (e.g., `GovernanceAuthorizer`).

#### Resolution of Actor Scope (`User::actorScope()`)

In `system/app/Models/User.php:93-138`, staff scope is dynamically derived from explicit database foreign keys:

- **Program Head Scope:** Resolved through direct assignment to `Program` records via `program_user` or assigned program codes.
- **College Dean Scope:** Dynamically resolved *only* where an active `Department` within the same `Institution` has its `dean_user_id` matching the current user. **Stale assumption rejected:** Generic membership in a department does *not* grant Dean scope.
- **Registrar Scope:** Requires `CapabilityCatalog::REGISTRAR_SETUP_MANAGE` evaluated against the specific institution.

### 4.2 Audience Segregation Matrix

| Conversation Domain | Eligible Producers | Eligible Consumers | Forbidden Participants | Privacy / Redaction Controls |
|---|---|---|---|---|
| **Program Governance** | Assigned Program Head, Current Owning Dean, Guidance TA | Assigned Program Head, Current Owning Dean, Guidance TA, Bundled Registrar Grant Holder | **Applicants**, Unassigned Program Heads, External Staff | **Zero applicant data.** Discussion subjects and messages must never reference applicant names, references, or scores. |
| **Case Thread: Staff Only** (`internal_ph_guidance`) | Assigned Program Head, Guidance Counselor | Assigned Program Head, Guidance Counselor | **Applicants**, Deans without case relationship, Unassigned Staff | Pinned to `AdmissionAttempt`. Visible only to staff with an active case relationship during an open cycle. |
| **Case Thread: With Applicant** (`applicant_support`) | Assigned Program Head (initial), Applicant (replies) | Assigned Program Head, Applicant | **Guidance Staff** (initiation explicitly denied), Deans | Server-derived program relationship. Guidance cannot open applicant support threads. |
| **Applicant Office Inquiry** (`registrar` or `guidance`) | Applicant (initial & reply), Destination Desk Staff (reply) | Applicant, Active Desk Staff of the selected office | Program Heads, Deans, Staff of the other office | Demo actor fence enforced. Desk staff see only inquiries addressed to their specific office. |

### 4.3 Registrar Bundled Grant Lifecycle

The Registrar Quota Grant is a narrowly scoped, bundled authorization token:
- **Bundle Scope:** Grants `program.quota.read` + historical quota change logs + `program.governance.discussion.read/send` strictly for `topic = 'quota'`.
- **Context Boundaries:** Tied to a specific tuple of `{recipient_user_id, institution_id, program_id, academic_cycle_id}`.
- **Explicit Exclusions:** Grants **NO** capacity write authority (`program.quota.manage`), **NO** benchmark or advising note access, and **NO** applicant-case private thread visibility.
- **Lifecycle Verification:** Managed via `ManageRegistrarQuotaGovernanceGrant.php`. Every read, send, or replay rechecks the active grant lineage. Revocation immediately renders the quota tab read-only and denies message posting.

### 4.4 In-Memory Draft Isolation Contract

To prevent data leakage across tabs, cycles, or actors, all client-side message drafts are held strictly in browser memory and partitioned by multi-dimensional keys:

$$\text{DraftKey} = \text{PrincipalID} \mathbin{\|} \text{InstitutionID} \mathbin{\|} \text{ContextKind} \mathbin{\|} \text{ContextID} \mathbin{\|} \text{LaneOrTopic} \mathbin{\|} \text{ThreadID} \mathbin{\|} [\text{Office}]$$

- Switching between "Staff Only" and "With Applicant" lanes restores *only* the matching draft for that lane.
- Switching programs, cycles, or applicants completely erases the previous active draft from the composer.
- Authentication logout or role revocation instantly purges all in-memory draft stores.

---

## 5. Concurrency Holds & Mutex Protocol

### 5.1 Exact Blocker on Tasks 4.0–4.3 (`dean-program-head-tabfm-governance`)

Implementation of quota editing and capacity modifications in the Program Hub is currently **BLOCKED** at Tasks 4.0–4.3 due to a critical concurrency vulnerability across participating transaction writers.

#### The Concurrency Vulnerabilities

1. **Lock-Order Inversion Across Writers:**
   - `SelectApplicantProgram.php:50-73`: Acquires quota row locks via `QuotaReservation::lockQuotaRows` **before** acquiring the standing selection lock via `SelectionGuard::lockStandingSelection` (Order: Quota → Selection).
   - `TransferApplicantProgramSelection.php:48-82`: Acquires attempt lock, then standing selection lock, then old/new quota row locks (Order: Selection → Quota).
   - `ResolveProgramFollowUp.php:71-105`: Contains branches where clearance locks selection then quota, while decline locks quota then selection.
   - `SetGuidanceProgramPool.php:57-140`: Locks attempt, then pool, then quota, then standing selection.
   *Result:* High-load concurrent execution of quota capacity reduction against simultaneous student selections causes PostgreSQL deadlocks (`SQLSTATE[40P01]: Deadlock detected`).

2. **The Absent Quota Root Race:**
   - `QuotaReservation::lockQuotaRows` (`system/app/Admission/Support/QuotaReservation.php:24-38`) executes `SELECT ... FOR UPDATE` against existing `ProgramQuota` rows sorted by `program_id`.
   - When a program quota has *never been created* for a cycle, `lockQuotaRows` matches zero rows and acquires **zero locks**.
   - `UpsertProgramQuota.php:45-66` uses `ProgramQuota::firstOrNew()` without prior serialization. Two concurrent requests creating the initial quota root will race, resulting in duplicate key violations or lost updates.

3. **Capacity Lowering Over-Capacity Risk:**
   - Lowering capacity must never unilaterally release, transfer, or reject existing student commitments. It must accurately reflect an `over_capacity` state without violating integrity constraints.

### 5.2 The Unified Cycle-Mutex Solution

To resolve this blocker, the owner of `AssignmentPlanningMutex` must expand its domain boundaries, and all participating writers must adopt a single, deterministic lock sequence:

```mermaid
graph TD
    Start[Mutating Transaction Initiated] --> Step1
    
    subgraph Lock Sequence Protocol
        Step1[Step 1: Cycle-Level Advisory Lock
AssignmentPlanningMutex::run DOMAIN_QUOTA
pg_advisory_xact_lock cycle_id] --> Step2
        
        Step2[Step 2: Admission Attempt Row Lock
SELECT ... FROM admission_attempts WHERE id = X FOR UPDATE] --> Step3
        
        Step3[Step 3: Pool / Follow-up Row Lock
SELECT ... FROM program_pools WHERE attempt_id = X FOR UPDATE] --> Step4
        
        Step4[Step 4: Program Quota Row Locks
Ascending program_id order
SELECT ... FROM program_quotas WHERE id IN (...) ORDER BY program_id FOR UPDATE] --> Step5
        
        Step5[Step 5: Standing Selection Row Lock
SelectionGuard::lockStandingSelection] --> Execution
    end
    
    Execution[Execute Capacity Validation / Mutation / Reservation] --> Commit[Commit Transaction & Release Advisory Lock]
```

#### Mandatory Implementation Steps for Task 4.0 Unblocking

1. **Extend `AssignmentPlanningMutex.php`:** Add `const DOMAIN_QUOTA = 'quota';` and register its advisory lock domain mapping.
2. **Enforce Top-Level Advisory Lock:** Wrap `UpsertProgramQuota::handle`, `SelectApplicantProgram::handle`, `TransferApplicantProgramSelection::handle`, `SetGuidanceProgramPool::handle`, and `ResolveProgramFollowUp::handle` within `AssignmentPlanningMutex::run(DOMAIN_QUOTA, $cycleId, function() { ... })`.
3. **Deterministic Row-Lock Order:** Ensure that secondary row locks strictly follow the sequence: Attempt → Pool → Quotas (ascending ID) → Standing Selection.

---

## 6. Standardized Reason Field Catalog

To ensure institutional auditing compliance and eliminate arbitrary, unhelpful rationale text, all human-entered rationale inputs are backed by a standardized prefill suggestion catalog.

### 6.1 Catalog Definitions Table

| Operational Domain | Form Input Field | Suggested Prefill Chips | Server Validation Rule | Audit Storage Target |
|---|---|---|---|---|
| **Program Quota Adjustment** | `change_reason` | 1. `Reviewed against confirmed cycle commitments`  <br>2. `Department capacity confirmed for academic year and semester`  <br>3. `Laboratory facility constraint adjustment`  <br>4. `Academic council enrollment expansion mandate` | Required string, min 10 chars, max 2000 chars. | `program_quota_changes.change_reason` |
| **Registrar Quota Grant** | `reason` | 1. `Authorized curriculum planning audit review`  <br>2. `Academic cycle intake preparation oversight`  <br>3. `Inter-office quota verification assignment`  <br>4. `Temporary accreditation assessment coverage` | Required string, min 10 chars, max 1000 chars. | `registrar_quota_grants.reason` |
| **Program Advising Notes** | `revision_reason` | 1. `Updated curriculum prerequisite guidance`  <br>2. `Refined cutoff bands based on applicant distribution`  <br>3. `Clarified alternative career pathways for non-qualifiers`  <br>4. `Alignment with university retention guidelines` | Required string, min 10 chars, max 1000 chars. | `program_advising_note_revisions.revision_reason` |
| **Office Inquiry Resolution** | `resolution_notes` | 1. `Inquiry resolved via phone consultation`  <br>2. `Official transcript documents verified and cleared`  <br>3. `Endorsed to department chair for specialized evaluation`  <br>4. `Applicant advised of official intake deadline` | Required string, min 10 chars, max 2000 chars. | `applicant_office_inquiries.resolution_notes` |
| **Consultation Deferral / Re-Advising** | `deferral_reason` | 1. `Applicant requested additional consideration time`  <br>2. `Awaiting certified high school grade verification`  <br>3. `Referred for specialized aptitude counseling`  <br>4. `Parent/guardian joint consultation requested` | Required string, min 10 chars, max 1000 chars. | `consultation_appointments.deferral_notes` |

### 6.2 UX Rules for Prefill Chips

- **Non-Destructive Insertion:** Clicking a prefill chip populates the textarea. If the textarea already contains text, the chip replaces it *only* if unmodified, or appends cleanly.
- **Full Editability:** Prefill chips are strictly baseline inspirations; the user retains full capability to type custom rationales.
- **Zero Auto-Submit:** Clicking a chip *never* triggers form submission. The user must explicitly click the primary action button ("Save Quota", "Issue Grant", "Resolve Inquiry").
- **Client & Server Parity:** Suggestions are rendered as accessible `<button type="button" class="suggestion-chip">` elements with clear hover and focus rings.

---

## 7. Step-by-Step Cutover Sequence

```text
Phase 0: Founder Validation & Baseline Sign-Off
   │
   ▼
Phase 1: Comprehensive Caller & Data Census
   │
   ▼
Phase 2: Mutex Protocol Integration & Concurrency Unblock (Tasks 4.0–4.3)
   │
   ▼
Phase 3: Backend Action Atomic Consolidation (Subject + 1st Message)
   │
   ▼
Phase 4: Frontend Workspace Integration & URL State Alignment
   │
   ▼
Phase 5: Caller Migration & Duplicate Surface Retirement
   │
   ▼
Phase 6: Multi-Actor Behavioral Verification & Formal OpenSpec Archival
```

### Detailed Phase Breakdown

1. **Phase 0 — Founder Validation & Baseline Preservation:**
   - Present this specification, the prototype UI lab (`http://localhost:18000/context-workspaces-ui-lab.html`), and the backend/UX reviews to the founder.
   - Obtain explicit sign-off on the layout direction (Variant A guided hierarchy vs. Variant B directory workspace), the single quota editor model, and the inline-first-message pattern.

2. **Phase 1 — Comprehensive Caller & Data Census:**
   - Map every invocation path calling `UpsertProgramQuota`, `ProgramQuotaController`, `ProgramGovernanceController`, `RecordThreadService`, and `ApplicantOfficeInquiryController`.
   - Identify HTTP controllers, FormRequests, console commands, seeder classes, and XIAM AI proposal handlers that mutate these boundaries.

3. **Phase 2 — Mutex Protocol Integration & Concurrency Unblock:**
   - Extend `AssignmentPlanningMutex` with `DOMAIN_QUOTA`.
   - Refactor `UpsertProgramQuota`, `SelectApplicantProgram`, `TransferApplicantProgramSelection`, `SetGuidanceProgramPool`, and `ResolveProgramFollowUp` to acquire the cycle-level advisory lock.
   - Execute PostgreSQL multi-process race suites to verify deadlock elimination and safe absent-root creation.
   - Mark `dean-program-head-tabfm-governance` Tasks 4.0–4.3 as unblocked and complete.

4. **Phase 3 — Backend Action Atomic Consolidation:**
   - Replace subject-only open actions (`OpenProgramGovernanceDiscussion` and `RecordThreadService::openInternalThread`) with atomic subject + first-message command actions.
   - Wrap thread insertion, first message creation, initial sequence setup, operation receipt generation, and audit logging into a single database transaction.
   - Validate payload-bound idempotency and replay returns.

5. **Phase 4 — Frontend Workspace Integration & URL State Alignment:**
   - Fix `Hub.svelte:24-32` URL query parameter parsing to properly initialize `activeTab = 'quotas'` from `?tab=quotas`.
   - Mount the canonical Quota Editor into `Setup/Programs/Hub.svelte` with live capacity, commitments, over-capacity indicators, recent change history, Registrar grant controls, and contextual governance discussions.
   - Convert `/setup/quotas` (`Setup/Quotas.svelte`) into a read-only cross-program analytical table with "Open Program Quota" links targeting `route('setup.programs.hub', { program: p.code, tab: 'quotas', cycle_id: c.id })`.
   - Implement the two-lane Staff Conversation workspace in `ApplicantAdmissionSupport.svelte`.

6. **Phase 5 — Caller Migration & Duplicate Surface Retirement:**
   - Migrate all form submissions and external callers to target the canonical endpoints.
   - Remove the duplicate edit form, duplicate grant controls, and redundant mutation handlers from `Setup/Quotas.svelte`.
   - Verify zero orphaned routes or broken deep links across the entire application.

7. **Phase 6 — Multi-Actor Behavioral Verification & Formal Handoff:**
   - Run the complete end-to-end Pest test suite across all staff roles and applicant personas.
   - Execute browser verification across desktop (1440px), tablet (768px), and mobile (390px/320px) viewports.
   - Document final verification evidence, update OpenSpec task tracking, and update the master handoff ledger.

---

## 8. Test & Verification Specification

### 8.1 Test Matrix & Regression Suites

| Test Area | Target Suite / File | Verification Criteria | Expected Result |
|---|---|---|---|
| **Quota Boundary & Ownership** | `tests/Feature/Setup/UpsertProgramQuotaBoundaryTest.php` | Program Head mutates assigned program quota; attempts mutation of foreign program quota. | Assigned succeeds; foreign fails with 403 Forbidden. |
| **Quota Mutex & Concurrency** | `tests/Feature/Setup/ProgramQuotaConcurrencyTest.php` | 10 concurrent processes creating initial quota for new program/cycle; concurrent edit vs. student selection. | Zero deadlocks; zero duplicate rows; exact commitments preserved; over-capacity flagged accurately. |
| **Registrar Grant Lifecycle** | `tests/Feature/Setup/RegistrarQuotaGrantTest.php` | Issue grant with version check; read quota facts; revoke grant; attempt mutation; attempt benchmark access. | Read succeeds while active; write denied (403); benchmark denied (403); revoked grant immediately cuts off access. |
| **Atomic Governance Open** | `tests/Feature/Governance/AtomicGovernanceDiscussionTest.php` | Post subject + first message; verify rollback on body error; replay identical operation key; replay modified payload. | Atomic creation; rollback leaves zero empty threads; identical replay returns 200 receipt; modified payload returns 409 Conflict. |
| **Case Thread Segregation** | `tests/Feature/Admission/CaseThreadAudienceTest.php` | Applicant attempts to read `internal_ph_guidance` thread; Guidance staff attempts to open `applicant_support` thread. | Applicant receives 404/403; Guidance open denied (403); Program Head open succeeds. |
| **Office Inquiry Fencing** | `tests/Feature/Applicant/ApplicantOfficeInquiryAccessTest.php` | Unregistered applicant creates inquiry; Registrar views Guidance queue; Applicant replies to closed inquiry. | Unregistered denied by demo fence; Registrar sees only Registrar queue; reply to closed inquiry denied (422/403). |
| **URL State & Deep Linking** | `tests/Browser/Setup/ProgramHubDeepLinkTest.php` | Navigate to `/setup/programs/BSIT/hub?tab=quotas&cycle_id=1`; verify Quota tab active and cycle selected. | Quota tab mounted directly; Overview tab inactive; correct cycle data displayed. |
| **Mobile Keyboard & Viewport** | `tests/Browser/Conversations/MobileConversationViewportTest.php` | Load conversation at 390px and 320px width; focus composer with virtual keyboard open; trigger Back navigation. | Zero horizontal overflow; composer and Back button remain visible and tappable; Back returns to exact lane/filter. |

---

## 9. Seed Credentials & Reproduction Steps

All credentials adhere strictly to verified seed files in `system/database/seeders/` (`StaffIdentitySeeder.php`, `GovernanceDemoSeeder.php`, `ApplicantOfficeInquiryDemoSeeder.php`).

### 9.1 Verified Staff & Applicant Test Accounts

| Persona / Role | Email Address | Password | Primary Scope & Expected Access |
|---|---|---|---|
| **Registrar Administrator** | `registrar.admin@nexiam.test` | `password` | Full institutional setup, cycle windows, department & program catalog management. |
| **Registrar Clerk** | `registrar.clerk@nexiam.test` | `password` | Catalog viewing, student verification, applicant office inquiry queue (`registrar`). |
| **Guidance Counselor (TA)** | `guidance.counselor@nexiam.test` | `password` | Psychometrics, testing materials, TabFM benchmark publication, office inquiry queue (`guidance`). |
| **Program Head (BSIT)** | `program.head.bsn@nexiam.test` | `password` | BSIT Program Hub, canonical Quota editor, internal case threads, applicant support initiation. |
| **College Dean (CCIT)** | `dean.ccit@nexiam.test` | `password` | Dean of Computing & IT; oversees BSIT and computing programs; collaborative benchmark/quota review. |
| **College Dean (CAS)** | `dean.cas@nexiam.test` | `password` | Dean of Arts & Sciences; oversees BA-Psych and BA-EL programs. |
| **Applicant (Office Inquiry Demo)** | `applicant.office-inquiry-demo@nexiam.test` | `InquiryDemo!2026` | Applicant Portal, Office Inquiries creation, reply, and ticket resolution tracking. |
| **Applicant (Standard Portal)** | `demo.portal.online@nexiam.test` | `password` | Standard applicant portal, application status, consultation review, assigned program support. |

### 9.2 Reproducible Local Commands (Compose Runtime)

Execute all commands strictly within the repository root targeting the Compose runtime (`system/compose.yaml`):

```bash
# 1. Reset and run database migrations with canonical seeds
docker compose -f system/compose.yaml exec app php artisan migrate:fresh --seed

# 2. Run dedicated governance and demo seeders
docker compose -f system/compose.yaml exec app php artisan db:seed --class=GovernanceDemoSeeder
docker compose -f system/compose.yaml exec app php artisan db:seed --class=ApplicantOfficeInquiryDemoSeeder

# 3. Run targeted behavioral test suites
docker compose -f system/compose.yaml exec app php artisan test --compact tests/Feature/Setup/
docker compose -f system/compose.yaml exec app php artisan test --compact tests/Feature/Governance/

# 4. Format PHP code with Pint
docker compose -f system/compose.yaml exec app vendor/bin/pint --dirty --format agent

# 5. Build frontend Vite assets
docker compose -f system/compose.yaml exec app npm run build
```

### 9.3 Prototype Verification

The interactive UX prototype is hosted directly within the running application container:

- **Container URL:** `http://localhost:18000/context-workspaces-ui-lab.html`
- **Local Static Alternative:**
  ```bash
  python3 -m http.server 18763 --bind 127.0.0.1 --directory docs
  # Open http://127.0.0.1:18763/context-workspaces-ui-lab.html#institution-workspace
  ```
- **Verification Check:** Click **"Reset demo"** in the prototype header to restore initial in-memory state. Inspect Scenario 1 (Program Quota Editor & suggestions), Scenario 2 (Registrar Grants), Scenario 3 (Staff Conversations with Staff-Only vs. With-Applicant lanes), and Scenario 4 (Applicant Office Inquiries).

---

## 10. Suggested Skills for Next Phase Implementation

When initiating implementation under the owning OpenSpec changes, activate the following domain-specific skills:

1. `laravel-best-practices`:
   - **Trigger:** Implementation of `UpsertProgramQuota`, atomic first-message actions, `AssignmentPlanningMutex` integration, and FormRequest validation.
   - **Focus:** Transaction boundaries, advisory lock integration, Eloquent eager loading, and strict capability authorizer checks.

2. `inertia-svelte-development` (or project equivalent):
   - **Trigger:** Authoring `Setup/Programs/Hub.svelte`, `Setup/Quotas.svelte`, and `CaseConversation.svelte` components.
   - **Focus:** Query parameter initialization (`?tab=quotas`), in-memory draft isolation, responsive layouts without layout shifts, and accessible ARIA attributes.

3. `tailwindcss-development`:
   - **Trigger:** Styling the canonical Quota Editor, suggestion chips, segmented lane controls, and bubble chat layouts.
   - **Focus:** Mobile responsive layouts at 320px/390px, table-local horizontal scrolling, and touch target accessibility (min 44px).

4. `tdd`:
   - **Trigger:** Authoring test-first regression suites for concurrency locks, atomic opens, replay idempotency, and audience isolation.
   - **Focus:** Red-green-refactor loop using Pest 5 on PostgreSQL under Compose.

---

*Handoff document authored and certified by Reviewer Agent. Ready for founder sign-off and phased implementation.*