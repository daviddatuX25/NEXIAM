## Why

Founder observed sessions remaining in earlier operational workspaces and lighting up multiple sidebar badges simultaneously after their work had moved onward. The approved direction establishes a strict single-home session model across the examination and release workspaces (while keeping Registrar's Applications and Admission Clearance applicant-counted): every session belongs to one current operational workspace both in the sidebar badge (`OperationalQueueBadgeProvider`) and in that workspace's default list filter.

## What Changes

- Align `exam_scheduling` sidebar badge and Exam Scheduling (`/exams/sessions`) normal queue (`status=active`) to `draft` exam sessions only; once published, an exam session moves to Exam Monitoring (`published` Standby / `in_progress` Live) while remaining accessible in Scheduling via explicit `published` or `all` filters.
- Keep `exam_monitoring` sidebar badge and Exam Monitoring (`/exams/monitoring`) Active tab on `published` and `in_progress` conduct, with explicit History (`completed`, `cancelled`).
- Keep `scoring` sidebar badge and Scoring (`/scoring`) normal queue (`status=active`) on `completed` exam sessions without a finalized ledger (including missing-ledger repair cases).
- Add `result_documents` sidebar badge (`Printing of Results`, `/release`) for finalized exam sessions that still have unprinted examinees (`unprinted_count > 0`, where `unprinted_count = max(0, examinees_count - printed_count)`), and default `/release` to `status=unprinted` across finalized sessions while preserving explicit `printed` and `all` filters and general/Xiam read callers.
- Align `consultation_scheduling` sidebar badge and Release Day Scheduling (`/consultation/sessions`) normal queue (`status=active`) to `draft` Release Day sessions only; once published, a Release Day session moves to Release Day (`/consultation`, `published` / `in_progress`) while remaining accessible in Release Day Scheduling via explicit `published` or `all` filters.
- Apply committed queue scope to backend rows, aggregates, examinee matches, and search suggestions across Scheduling, Monitoring, Scoring, Printing of Results, and Release Day Scheduling; preserve general-purpose non-workspace reads and Registrar's applicant-counted badges (`admissions` and `admission_clearance`).
## Capabilities

### New Capabilities
- `exam-workspace-queues`: read-side normal/history membership and coherent controls across the three exam workspaces.

### Modified Capabilities
None. Existing transition, scoring, authorization and material eligibility contracts remain unchanged.

## Impact

`system/` examination/scoring list queries, HTTP list ingress, search suggestions, three existing Svelte list pages and focused regression tests. No schema, dependency, route, capability, lifecycle write, data reset or new handoff subsystem.
