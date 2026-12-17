# Technical Design: Exam Monitoring Live-Ops, Modular QR, & Offline Fallback (Hardened)

## 1. System Architecture & Component Interactions

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                             Staff Browser UI                                │
│                                                                             │
│   /exams/monitoring (Campus Radar)  /exams/sessions/{id}/monitoring (PWA)   │
│   ┌───────────────────────────┐   ┌─────────────────────────────────────┐   │
│   │ Telemetry Strip (Real DB) │   │ PWA Connectivity & Outbox Dock      │   │
│   │ Room Cards & Proctors     │   │ Header (Start/Close/Extend, Timer)  │   │
│   │ Absence Alerts (>20%)     │   │ [Scan QR Check-In] [Bulk Submit]    │   │
│   │ Policy Threshold Drawer   │   │ [Spatial Desk Grid] [Roster List]   │   │
│   └───────────────────────────┘   └──────────────────┬──────────────────┘   │
│                                                      │                      │
│                                           ApplicantScanModal                │
│                                           • Camera Video Viewport           │
│                                           • Manual Reference Fallback       │
└──────────────────────────────────────────────────────┬──────────────────────┘
                                                       │
                 ┌─────────────────────────────────────┴─────────────────────────────────────┐
                 │                                                                           │
        (Online Mode: Direct HTTP)                                                (Offline Mode: Service Worker)
                 │                                                                           │
                 ▼                                                                           ▼
   POST /exams/sessions/{id}/...                                              IndexedDB Storage & Outbox
   • /qr-checkin (session-bound)                                              • Scoped Roster Cache (TTL/Purge)
   • /attendance                                                              • Outbox Queue (idempotency_key)
   • /submission                                                              • Optimistic UI Updates
   • /submissions/bulk (batch key)                                                           │
   • /start (atomic version lock)                                             (Network Restores: Replay Sync)
   • /close (reconciliation barrier)                                                         │
                 │                                                                           │
                 └─────────────────────────────────────┬─────────────────────────────────────┘
                                                       ▼
                                          Laravel Backend Domain
                                ┌──────────────────────────────────────────────┐
                                │ Domain Actions & Boundaries:                 │
                                │ • StartExamSession (atomic version lock)     │
                                │ • CloseExamSession (in_progress barrier)     │
                                │ • RecordExamAttendance (door lead allowable) │
                                │ • RecordExamSubmission (present-enforced)    │
                                │ • RecordExamSubmissionBulk (batch-derived)   │
                                │ • SessionQrCheckinAction (tenant/cycle-bound)│
                                ├──────────────────────────────────────────────┤
                                │ Configuration & Policy Engine:               │
                                │ • ExamMonitoringSettings (thresholds)        │
                                │ • SendExamRemindersCommand (dynamic windows) │
                                │ • AutoCloseExamSessionsCommand (serialized)  │
                                └──────────────────────────────────────────────┘
```

## 2. Hardened Invariants & Domain Rules

1. **Authoritative Server Clocks for Lifecycle Transitions:**
   `StartExamSession`, `ExtendExamSession`, and `CloseExamSession` strictly require an active server connection and authorization. An offline device CANNOT start, extend, or close a session; the UI disables these actions while offline.
2. **Atomic Version Transitions for Session Start:**
   `StartExamSession` uses `lockForUpdate()` on the session row, verifies `expected_version`, verifies `status === STATUS_PUBLISHED`, increments `version`, updates to `STATUS_IN_PROGRESS`, and dispatches `exam.session_started.v1` keyed deterministically by `hash('sha256', "exam.session_started:{$session->id}:v{$session->version}")`. Concurrent start attempts from dual proctors reject the loser with a concurrency conflict.
3. **In-Progress Lifecycle Barrier Before Close:**
   Standard session close (`CloseExamSession`) requires `status === STATUS_IN_PROGRESS`. Sessions that were never started cannot be completed; they must be cancelled or unpublished.
4. **Post-Close Offline Reconciliation Protocol:**
   If a Test Administrator closes a session while an in-room tablet was temporarily offline with un-synced attendance or submissions:
   - When the outbox replays mutations with client timestamps preceding `session.completed_at`, the server admits them through an audited reconciliation path (`isGradingRepair = true` with reason `"Offline station outbox sync after session close"`), preventing loss of in-room work.
5. **Batch-Safe Bulk Submission Idempotency:**
   The bulk endpoint accepts one client `batch_idempotency_key`. The server creates a `batch_command_receipt` and derives deterministic, globally unique child keys for each assignment:
   $$\text{child\_key} = \text{hash}(\text{'sha256'}, \text{"{\$batchKey}:{\$assignment->id}"})$$
   This prevents partial retry collisions on unique database constraints while guaranteeing idempotent batch re-execution.
6. **Attendance-Before-Submission Enforcement:**
   `RecordExamSubmission` and bulk submission strictly verify that the examinee has an existing `ExamAttendanceRecord` with `outcome = 'present'`. Submitting an absent or unrecorded student is rejected at the domain boundary.
7. **Session-Bound QR Resolution & Tenant Isolation:**
   QR scanning at the door uses a dedicated endpoint `POST /exams/sessions/{session}/monitoring/qr-checkin`:
   - Decodes token via `ApplicantQrCode::verify($token)`.
   - Validates that the attempt matches the authenticated actor's `institution_id` and active `academic_cycle_id`.
   - Validates that the examinee holds an active assignment in this specific session.
   - If examinee belongs to another session, returns `{ status: 'mismatch', room: 'Room 102', starts_at: '10:00 AM' }` without leaking sensitive applicant data.
   - If matched, records attendance atomically and returns the desk label and booklet variant.
8. **Durable Outbox Conflict Classification:**
   The offline replay protocol distinguishes between duplicate replays and semantic conflicts:
   - Matching payload replay (e.g. server has `present`, replay has `present`): Server returns `already_applied` (HTTP 200), outbox deletes the entry.
   - Conflicting payload (e.g. server has `absent`, replay has `present`): Server returns structured conflict (HTTP 409). The mutation is retained in a quarantined outbox tab for audited staff resolution.

## 3. Data Structures & Endpoints

### 3.1 Live Telemetry Contract
Aggregated across all rooms in the current cycle without pagination caps:
```typescript
interface MonitoringTelemetry {
  is_live: boolean;
  active_rooms: number;
  total_rooms: number;
  total_scheduled: number;
  present_count: number;
  absent_count: number;
  submitted_count: number;
  attendance_rate_percent: number;
  as_of: string;
}
```

### 3.2 Spatial Seating Projection Contract
Loaded alongside the session roster for proctor visualization:
```typescript
interface SpatialSeatingDesk {
  desk_id: number;
  seat_label: string; // "S01", "S02"
  row: number;
  column: number;
  booklet_set_code: string; // "A" or "B"
  assignment_id: number | null;
  applicant_name: string | null;
  reference_code: string | null;
  attendance_status: 'present' | 'absent' | 'not_recorded' | null;
  is_submitted: boolean;
}
```

### 3.3 Duty-Scoped Authorization
- **Proctor Duty Holder:** Authorized for `/monitoring`, `/attendance`, `/submission`, `/qr-checkin`, `start`, `extend`, and `close` strictly for the sessions where they carry an active `ProctorDuty`.
- **Test Administrator:** Authorized for all sessions across the institution via `CapabilityCatalog::GUIDANCE_EXAM_SCHEDULE`.
