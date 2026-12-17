## Why

The consultation workspace has durable case threads but no automatic message refresh, reliable uncertain-send retry UX, or completed applicant replies. Complete the approved D-092 human messaging journey without replacing domain authorization or disrupting concurrently executing consultation/governance work.

## What Changes

- Reuse `RecordThread`, `RecordThreadService`, and ordinary Actions; preserve internal Guidance/PH discussions separately from applicant-visible current-case support.
- Add a shared Svelte conversation component with server-authored read/send/open permissions, multiline composer, stable send identity, explicit pending/uncertain/error states, anchored history and unread indicators.
- Complete assigned-PH initiation of bounded applicant support and the applicant's reply path. No applicant-initiated general office inquiry is authorized by this package.
- Add authorized, bounded JSON message snapshots/deltas and non-overlapping polling for the selected visible conversation, with catch-up after reconnection.
- Add commit-ordered per-thread message sequences and monotonic observed-message read watermarks, including migration of existing data.
- Produce durable, deduplicated in-app recipient notices within the existing notification core; queue provider/channel work only after commit. Message bodies never appear in notice previews or logs.
- Preserve consultation layout, decision modal, applicant navigation conventions, program scope and admission lifecycle. Founder has released the narrowly scoped integration seams to the appointed coordinator; no other shared-file owner is displaced, and each technical contract/readiness gate remains tracked in the HANDOFF.
- Make internal staff conversation opening body-bearing and atomic: the existing `program-head.threads.open` route submits subject, actual first body and UUID to `SendAdmissionSupportMessage::openInternalThread`. Practice exchange setup defers its root until the same first-real-message path; do not create empty roots/fake messages or preserve unused subject-only service helpers.
- Under the founder-approved applicant-messaging alignment, project independently authorized case support alongside the separately owned Office inquiry collection on the existing applicant support entry as Messages. Keep case `RecordThread` roots and office inquiry roots, IDs, authorization, cursors, APIs and notice protocols separate; the office list/navigation delta belongs to its own OpenSpec. Keep Privacy & access history a separately findable, bounded destination.
- Add an authorized Applicant conversations summary to the operational program page, linking to the same existing attempt/thread and preserving exact program/cycle context; do not place applicant conversations in governance Discussions.
- No new dependencies. Inertia/Svelte and existing UI primitives are sufficient for this cut; Reverb/Echo remain a separately approved transport upgrade, not an incomplete task here.

## Capabilities

### New Capabilities

- `reliable-case-messaging`: Complete scoped staff/applicant case conversation contract, stable replay, ordered history, observed read state, polling, truthful notices and accessible UI.

### Modified Capabilities

None in the current canonical `openspec/specs/` tree cover case messaging. This new delta completes D-092/FR-054 and archived admission-support requirements, and consumes rather than supersedes the active governance change's case-scope corrections.

## Impact

**Implementation status:** authorized partial implementation, owner-gated and incomplete. Founder authorization covers execution and the narrow alignment seams only. Existing task evidence remains limited to 1.1, 1.2, 1.4 and isolated component/helper tasks 4.1–4.2; the focused SQLite backend union and isolated client checks are historical corrective-slice evidence, not PostgreSQL or end-to-end acceptance. Alignment adds applicant grouped collections and an operational program-page list; their normative requirements are recorded in the updated spec/design. Actual-stamp eligibility and clearance non-cutoff are settled direction but not implemented or verified. No broad completion is claimed.

**Integration boundary:** founder-authorized narrow page/routes/office-navigation/notification/typed-link seams are released to the appointed integration coordinator for this alignment. Founder separately clarified in this session (2026-10-08): “Enforce approved legacy-enrolled exclusion. Align case read/send/list/notice gates approved pre-enrolled rule; preserve stored history but deny after ACTUAL legacy enrollment stamp. Admission clearance/sheet issue are NOT enrollment and NOT cutoff. Closed readable while otherwise eligible.” The implementation must enforce this rule consistently without changing quota/clearance workflows. Demo/runtime uses only an authorized isolated synthetic database with additive fixtures; no shared reset, password overwrite, broad seeder or production/live applicant access.
Target integration surfaces: `system/app/Admission/{Actions,Support,Queries}`, thread models/migrations, dedicated messaging HTTP adapters/FormRequests, existing staff/applicant support pages, program operational page/record links, existing notification contracts, focused behavioral tests and demo seeding. Exact owners and route contracts are in `design.md`; task/acceptance mapping is in `TRACEABILITY.md`.

Authority: founder request → master reference → D-092, FR-054/082, GF-04/06/20/21/22/23 → this owning change for messaging delivery/presentation → tests. `dean-program-head-tabfm-governance` continues to own PH/Dean assignment and case-scope repair; `consultation-delivery-print-and-online-cohesion` owns media/result/decision work; notification/template/session owners retain their shared files.

Not included: general Registrar/Guidance messaging beyond the separately owned synthetic applicant office-inquiry feature, arbitrary employee PMs, public threads, governance discussion storage, message edits/deletes, attachments, typing/presence, email/SMS delivery, XIAM knowledge retrieval or handoff tools, video/Jitsi changes, quota/selection/decision/release mutations. Office inquiry production access and policy/retention changes remain outside this change.

**Alignment direction (source: founder's explicit answer in this session, 2026-10-08):** “Appoint this coordinator as integration owner and release case, page/routes, office-navigation, notification and typed-link seams required by plan. Preserve existing eligibility, synthetic-only office access and concurrent work; no TabFM, quota or clearance changes.” This releases the specified narrow implementation coordination, not office production access, policy/retention change, unrelated concurrent work, or completion evidence.
