## Why

A fully scored applicant is currently hidden or blocked in Release Day scheduling and Printing of Results until every examinee's grading session is finalized. The Release Day dashboard then loses applicants across narrow queues and gives staff no compact, reliable completed/follow-up view.

## What Changes

- **BREAKING:** individual complete, valid, current scoring for the exact sitting—not whole-session finalization—makes an accepted applicant schedulable and visible in the Release Day waiting pool. Preserve incomplete/raw-only/stale-input rejection, authorization, capacity, versions and correction evidence.
- Show open/review grading sessions with at least one individually scored applicant in the existing Printing of Results hub. Preserve the hub → session roster layout; enable individual and eligible-only bulk preparation before batch finalization, with truthful scoring/document/print states and counts.
- **BREAKING:** successful existing Prepare atomically freezes/reuses the individual's immutable assessment snapshot and creates/reuses their current prepared document. Failed preparation leaves neither a new freeze nor a ready document. Scheduling alone does not lock scores; no extra per-applicant Finalize action.
- Make preview, asynchronous PDF printing, advising and actual release consume the exact frozen individual evidence before batch closure. Preserve confirmed physical-print and separate delivery/release semantics. Later batch finalization validates the roster and reuses individual snapshots without rewriting issued history.
- Remove batch-finalization dependence from automated allocation while retaining the existing exact current document and confirmed physical-print receipt policy, fingerprint/version checks, deterministic capacity and after-commit behavior.
- Replace Release Day headline metrics with clickable Pending Release, Released and For Follow-up counts; use a wider globally hideable sidebar with Scheduled, Unscheduled, Released and Follow-ups tabs. Printing is an independent row status/filter; draft-only appointments remain tentative/Unscheduled; completed and outstanding follow-up records remain accessible.

## Capabilities

### New Capabilities

- `individual-release-readiness`: exact individual scoring readiness, scheduling, atomic preparation/freeze, printing before batch closure, batch coexistence, automation and compact Release Day operational views. One connected delta owned here; no parallel scoring engine or permissions.

### Modified Capabilities

None in the promoted catalog. Existing `print-quality` requirements remain binding and unchanged.

## Impact

Affected areas: assessment completeness and finalization, scheduling waitlists/manual/bulk/self-booking/automation, result snapshot preparation/providers, printing overview/session roster/preview/jobs, advising/result-release projections, Release Day dashboard and matching staff/applicant status copy. Implementation code stays in `system/` using Compose; no dependency changes or shared database reset/reseed.

This is the sole implementation owner for the conversation's new cross-domain behavior. It prospectively supersedes only batch-finalization-as-individual-readiness and the pending compact-sidebar amendment in `release-day-session-monitoring-and-readiness` §9, corresponding batch-status gates in `assessment-composition-and-session-independence`, `consultation-delivery-print-and-online-cohesion`, and `cohort-auto-distribute-engine`. Existing delivered history, instrument/norm/source qualification, OMR capture UI freeze, confidentiality, release-mode/print policy, GF-21 and unapproved D-043 correction restrictions remain intact.

Founder approved four implementation tickets and chose **lock when Prepare succeeds**. This is planning authority, not implementation evidence. Concurrent edits are active: implementers must re-read affected source and owning contracts immediately before editing, integrate rather than overwrite WIP, and stop on a conflicting domain decision. No implementation, tests/builds, seed, migration, public publication or shared-runtime mutation is performed by this planning change.
