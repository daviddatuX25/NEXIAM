## Context

Setup foundation models (`AcademicCycle`, `ApplicationWindow`, `PrivacyPolicy`, `Room`) underpin the entire NEXIAM domain pipeline: admission attempts depend on an active cycle and published window; public intake consent depends on the active privacy policy; and exam/consultation scheduling depends on active rooms with compatible capacities and arrangements.

## Goals / Non-Goals

**Goals:**
- Guarantee singleton active cycle per institution under row lock.
- Synchronize primary and secondary application windows automatically upon cycle activation and deactivation.
- Restrict application windows to cycles owned by the current institution, with window open/close timestamps strictly bounded by cycle start/end dates.
- Enforce SHA-256 content revision verification and singleton active policy under row lock when publishing privacy notices.
- Reject room deactivation or space kind conversion when active future exam or consultation sessions exist.

**Non-Goals:**
- Creating autonomous AI tools for cycle or policy creation (these remain human-only staff workflows).
- Changing frontend UI components or routes.

## Decisions

1. **Singleton Active Cycle under Institution Lock:**
   `ActivateAcademicCycle` locks the institution row and target cycle row with `lockForUpdate()`. Any existing active cycle for the same institution is deactivated, the target is activated, and primary window status is updated to `published` while other windows become `closed`.

2. **Window Date Bounds inside Cycle:**
   `StoreApplicationWindow` asserts `cycle->institution_id === currentInstitution->id`. It parses `opens_at` and `closes_at`, requiring `closes_at > opens_at`, `opens_at >= cycle->opens_on`, and `closes_at <= cycle->closes_on`.

3. **Room Future-Session Protection:**
   `UpdateRoom` checks `ExamSession` and `ConsultationSession` for the target room where `status != 'cancelled'` and `scheduled_at/effective_end_at > now()`. If found, deactivation (`is_active = false`) and non-room space kinds (`SpaceKind::AssemblyVenue` etc.) throw `ValidationException`.

## Risks / Trade-offs

- *Strict window date checks:* Windows cannot span across academic cycles. This is the intended greenfield invariant; cross-cycle admissions require an explicit transition.
