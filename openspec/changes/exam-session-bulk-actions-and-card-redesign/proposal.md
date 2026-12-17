## Why

The Exam Scheduling sessions page has no session-level multi-select, so staff must repeat publication, booking-mode, and cancellation work one session at a time. Its current card presentation is cluttered and does not make key session metrics or selection/action context easy to scan; adding a shared selection model and a cleaner card view addresses both workflow efficiency and readability.

## What Changes

- Add session-level multi-select shared by the sessions table and card view through one `selectedSessionIds` state.
- Add bulk publish for selected sessions, applying the existing publication readiness preflight independently and returning a truthful published/skipped summary.
- Add bulk booking-mode update to an explicitly selected target mode: `open_for_reservation` or `staff_only`.
- Add bulk cancellation for selected sessions, requiring an audit reason and reporting the number cancelled.
- Redesign the UI Lab session cards as craft cards with clean metrics, a responsive `grid-cols-1 md:grid-cols-2 xl:grid-cols-3` grid, and a floating action bar visible when sessions are selected.
- Keep all session mutations under the `guidance.exam.schedule` capability and existing authoritative Actions; no UI selection state grants authorization.

## Capabilities

### New Capabilities
- `exam-session-bulk-actions`: Shared session selection, bulk publish/booking-mode/cancel behavior, and card/table interaction contract.

### Modified Capabilities
- None.

## Impact

- Target runtime: `system/` Exam Scheduling backend endpoints, Form Request, routes, sessions page/card UI, and relevant contract/browser tests.
- Backend boundary: `BulkExamSessionActionRequest`, `ExamSessionController`, and authenticated exam scheduling routes, using `CapabilityCatalog::GUIDANCE_EXAM_SCHEDULE` and existing session Actions.
- UI: `/exams/sessions` and its UI Lab card treatment. No database schema change is intended.
- Publication continues to use the existing publication preflight and authoritative publish Action; failed or ineligible sessions remain unchanged and are represented in the response summary.
