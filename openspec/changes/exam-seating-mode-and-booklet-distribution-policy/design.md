## Context

Founder-confirmed direction (2026-10-06): assigned seating is per Exam Session, advanced controls and previews must be absent by default, and each Booklet normally has one answer key. Institution availability and per-Booklet multiple-Set mode are off by default. The founder accepted preserving advanced drafts while blocking advanced publication/finalization when availability is off, and accepted a separate simple monitoring distribution list with no misleading controls when the session does not use the feature.

Interpretation of “off”: ordinary new work and sessions that do not use assigned seating/alternate Sets show none of those operational controls. Availability is not a retroactive cancellation of a published exam's frozen seating or material-distribution obligations. This follows the earlier accepted history-preservation rule; an existing advanced session is explicitly labelled as published with advanced settings.

Implementation owner: `exam-seating-mode-and-booklet-distribution-policy`. The completed seating/material routing and publication changes are predecessor evidence. The concurrent `versioned-test-instruments-and-scoring` change owns instrument, norm, and result semantics; this cut must not alter them. `TRACEABILITY.md` binds the legacy layout, FR/BR, stories, page states, authorization, transactions and acceptance seams.

## Goals / Non-Goals

**Goals:**
- An ordinary new exam requires room, timing, one usable Booklet and accepted applicants, not an arrangement or alternate Sets.
- Explicit institution availability and per-session/per-Booklet choices; disabled UI and backend behavior agree.
- Freeze session mode, capacity and exact material allocation at publication; later configuration cannot reinterpret it.
- Keep normal roster/check-in Set-free; request a simple distribution list only for actual multi-Set use.
- Preserve history, immutable scoring pins, independent booking, and honest applicant/Xiam guidance.

**Non-Goals:**
- Automatic non-spatial A–D cycling, new scoring shortcut, instrument/result redesign, new permission registry, global disabling of existing published distribution, or deletion of historical material rows.
- New spatial-grid design, dedicated PDF/offline distribution system, wrong/damaged booklet replacement, post-submission Set changes, new report families, or changes to exam/consultation booking transitions.
- Application implementation in this planning pass. No new runtime or production-readiness claim.

## Decisions

### 1. Three state owners, no combined advanced-mode flag

| Owner | Persisted contract | Default for new work | Meaning |
|---|---|---|---|
| Institution | existing `enable_seating_arrangements`, existing `enable_multi_set_booklets`, new `exam_feature_policy_version` | false / false; version 1 | availability for new advanced actions, not interpretation of history |
| Draft Exam Session | new `seating_mode`: `simple_capacity` or `assigned_seating` | `simple_capacity` | whether this session deliberately uses physical seat assignment |
| Booklet version | existing `allow_multiple_sets` | false | allowed/required A-only or complete A–D keys for this version |
| Published material snapshot | new `seating_mode`, `capacity_limit`, `required_set_codes`; existing exact seats/Set pins | explicit at publication | immutable operational and scoring contract |

Use a forward migration to alter institution defaults and null-fallback semantics; do not edit already-run migrations. Preserve incumbent stored values. Fresh developer seeds leave availability off and supply an ordinary A-only exam without silently enabling advanced settings. Explicit advanced fixtures must not mutate the normal institution policy behind the developer's back.

The institution multi-Set field is retained: the founder explicitly requested this availability switch. The previous review's suggestion to remove it is rejected. The institution setting limits new alternate authoring; the Booklet version still owns required keys and finalization truth. Neither setting selects keys for an applicant.

### 2. Settings writes are atomic, versioned and scoped

Keep POST `/setup/rooms/seating-policy` with `enable_seating_arrangements` and add `expected_version`. Add POST `/setup/exam-materials/booklets/set-policy` with `enable_multi_set_booklets` and the same policy `expected_version`. Reserve the new static Booklet settings route before parameterized routes. Existing setup/assessment page capabilities and institutional scope decide access; no role middleware.

Use `UpdateExamSeatingAvailabilityRequest`, `UpdateBookletSetAvailabilityRequest`, and one `UpdateInstitutionExamFeaturePolicy` Action with typed intent, fresh actor/institution authority and a locked institution row. Each endpoint changes only its own boolean. Both share a revision so concurrent stale saves cannot overwrite one another. Record before/after, institution, actor, revision and request identity in the same transaction; emit no booking, publication, result or applicant notice. Same current value at a matching revision is a no-op. Stale request is a visible conflict, including stale no-op requests.

The observed missing `RecordAuditEvent` import in `RoomController` is repaired before moving the policy write into the Action. Reuse and strengthen the existing failing HTTP test; the previously observed 500 is established evidence, not something to re-run merely to reconfirm it.

Settings cards remain on the existing Rooms and Booklets management pages. Labels: “Allow assigned seating” and “Allow alternate Booklet Sets.” Explain that published exams are unchanged. Render current revision, loading/save error/conflict; controls require current server capability. Do not hide a stale error or optimistically claim success before commit.

### 3. Session create/edit remains ordinary until explicit opt-in

- With availability off, show no assigned-seating switch, arrangement picker, geometry/pattern preview, arrangement-derived capacity warning, or advanced column pretending to be applicable. Provide room headcount capacity and the ordinary Booklet summary.
- With availability on, show a secondary “Assign physical seats” switch, unchecked for a new session. Only checking it reveals the arrangement picker and preview. Room defaults suggest only after that choice.
- Save `simple_capacity` with null `seating_arrangement_id`; server rejects a non-null arrangement in simple mode rather than silently ignoring contradictory input.
- An incomplete assigned draft can retain mode without an arrangement; publication blocks with the missing-selection reason. A supplied arrangement is validated against room/activity/applicability/capacity.
- Turning availability off preserves existing assigned drafts and selections. Their edit view shows a truthful retained-disabled summary, not an interactive preview. Unrelated draft edits may preserve the exact selected arrangement; choosing/changing it or changing room incompatibly is blocked. Explicit switching to simple clears the draft arrangement atomically and requires confirmation of losing this draft choice, not deletion of the reusable catalog.
- Published/in-progress/completed views use their snapshot. Allowed unpublish/edit/republish follows existing lifecycle guards, creates a new revision, and retains old material/submission history.
- Catalog/default management remains retainable configuration, not active exam seating. When availability is off, Setup communicates that retained arrangements are inactive for new scheduling. Ordinary readiness needs an active exam room/capacity; optional assigned-seating readiness is advisory and never blocks simple scheduling.

New Action inputs require explicit mode. Update every direct, HTTP, import/demo/research, factory and Xiam confirmed-command caller. Missing mode on browser create requests receives the server-owned simple default; editing must carry its current mode/version rather than resetting an advanced draft. No Action shim permanently infers a mode from the arrangement argument.

### 4. Publication uses logical slots or physical desks, not hidden room defaults

One shared non-mutating `ExamSessionPublishPreflight` and the final locked `PublishExamSession` enforce the same rules. A usable finalized/active Booklet with compatible immutable Answer Sheet remains required for both modes.

**Simple capacity:** lock the selected room; freeze its positive capacity; generate exactly that many deterministic internal slots using the existing `exam_session_seats` and allocation chain. Every slot pins the selected Booklet's finalized Set A; require it explicitly. `seating_arrangement_id` is null; no reusable synthetic arrangement row is created. Internal ordinal/row/column/label values satisfy existing persistence constraints but are never exposed as physical desks or applicant seating. A room default with fewer desks cannot truncate this manifest. An existing finalized multi-Set Booklet may be used through its A key; this does not automatically use B–D or require a distribution list.

**Assigned seating:** require institution seating availability, an explicit active eligible arrangement, and a roster within that arrangement's actual desk count. Freeze its revision/geometry/pattern and exact ordered desk-to-Set mapping. Validate every code required by the pattern. If B–D are required, institutional alternate-Set availability must also be on at this new publication. An A-only/uniform arrangement works with a one-key Booklet. Never substitute `$sets->first()` for a missing code.

Freeze `required_set_codes` from the full manifest, not just currently occupied rows or the Booklet's total stored Sets. The list is operationally needed when this exact manifest requires more than one unique code. Existing published sessions do not recheck current availability.

Retain roster ordering `(admission_attempt_id, id)`, exclusive allocation constraints, submission-frozen allocation references and OMR resolution through the submitted allocation and frozen Set/key. No scoring algorithm change. For post-publication reservation/assignment/accommodation, use frozen capacity and unoccupied manifest slots; neither a later room-capacity edit nor a feature toggle expands/reduces the published limit. Relocation controls refer only to physical assigned seating and follow existing lifecycle/audit guards.

Fingerprint version 2 includes explicit mode, effective capacity, required codes, applicable policy revision, room/schedule, arrangement provenance if used, ordered roster and immutable Booklet/Answer Sheet/key identities. New publication validates it under locks. Preserve existing execution receipt replay: an already-committed receipt returns its original result without reinterpreting old command metadata. An unconfirmed stale proposal must be reproposed on mode/policy changes.

### 5. Backend Booklet authoring gates and preserved finalized keys

One Booklet has its own one-key default; there is no global key shared across different Booklets. Retain the existing `allow_multiple_sets`, optimistic `lock_version`, `confirm_discard_alternates`, A–D completeness and finalization/copy rules.

With institution alternate availability off:
- Brand-new drafts and ordinary forms show one key editor without Multiple Sets switch, A–D tab strip, B–D completion badges, alternate generation actions, or unconditional “enter keys A–D” instructions.
- A-only A saves/generation/finalization remain available under ordinary material authority.
- Existing multi-Set drafts retain their saved keys. Display a retained-disabled notice; finalization, alternate saves/generation and enabling multi-Set are blocked server-side. Permit A edits under existing rules and explicit conversion to A-only with confirmation before deleting populated B–D draft rows.
- Copying a finalized multi-Set version preserves its policy/keys, produces a retained-disabled successor draft and does not bypass the finalization gate. Brand-new Booklets remain A-only.
- Finalized source versions, question/key/hash history, issued materials and published session pins remain readable under their existing capability and lifecycle rules even if availability is off. Do not falsely render a finalized multi-Set version as single-key.

Check the shared institution row in `SetBookletSetsMode`, `GenerateBookletSets`, alternate `SaveBookletSetKeys` and any authored/generated alternate writers, and `FinalizeBookletVersion`; gating only the controller is insufficient. Reconcile key projection/preview and copy callers too. No new Set universe or partially configured two-Set policy.

### 6. Normal monitoring and separately requested distribution list

Normal scheduling, monitoring roster/spatial desk and QR check-in responses are allowlisted and contain no candidate-to-Set mappings, Set/key/hash/allocation identifiers or reconstructible distribution pattern. Normal physical-seat labels remain staff-only and only for assigned-seating snapshots. Capacity-only monitoring shows ordinary attendance/submission roster, with no Spatial Grid, seat column, Set column, distribution button, or logical-slot labels.

Distribution is a small list within the existing monitoring page, not a new designer. GET `/exams/sessions/{session}/monitoring/distribution` invokes a dedicated `ExamBookletDistributionQuery` with actor, session, requested snapshot ID/revision. Route and Query freshly apply GF-21 institution/cycle/session scope: scoped `guidance.exam.schedule` manager, or active Proctor duty for this exact session during the existing conduct lifecycle. This separates intent/payload, not grant persistence; do not invent a new permission or grant every staff member access. Historical completed distribution is scoped management read-only; duty-only historical access is denied. Record protected read evidence with actor/session/snapshot/purpose; no keys in audit payload.

The entry is shown only when the published snapshot's `required_set_codes` has multiple codes and the actor currently has access. Availability-off does not revoke an existing published obligation; show “This exam was published with alternate Sets” when needed. For ordinary new/simple/A-only sessions the entry does not exist, and a forged direct request returns an unavailable/conflict response with no mapping.

Returned fields: snapshot ID/revision, mode-resolution status, generated-at time and a simple roster of applicant reference/name and the exact frozen Set code. Do not include seat labels, row/column/order or logical slot identifiers: the founder wants a handout list, not a seating map that staff might confuse with physical placement. Show occupied-candidate counts per Set only as a separately labelled operational summary. No answer keys, question text, material hashes or allocation IDs. A Set may be listed from its actual frozen assignment pin even while physical seating mode is unresolved; unresolved history must not manufacture or display physical-seat meaning.

Fetch only after explicit click, with private no-store response and revision freshness check. Never preload the payload in ordinary Inertia props. Closing the list/navigation/logout clears its client state; revoked duty and superseded snapshot fail on refetch. Keep the normal accessible roster. Existing print/export readers must not leak mappings; adding a new dedicated distribution PDF/print/offline path is outside this cut.

### 7. Historical migration is evidence-based, not silent reinterpretation

Add nullable metadata for old snapshots; require valid non-null mode/capacity/required-code data for new normal publications. Maintain the existing immutable snapshot model guard. Introduce a narrow `ResolveExamSnapshotInterpretation` Action for enrichment of previously unknown metadata only, through scoped management request with expected snapshot/revision, reason and concrete provenance references. Use a conditional database update under lock that cannot alter existing known metadata, protected material fields, hashes, seats or pins; append attributable evidence atomically. No general snapshot-edit API.

Management submits POST `/exams/sessions/{session}/snapshots/{snapshot}/interpretation` through `ResolveExamSnapshotInterpretationRequest`, including expected revision, explicit mode, evidence references and reason. Resolve the snapshot through its parent session, reject foreign/known/stale metadata and authorize current scoped `guidance.exam.schedule` before reading evidence. The conditional write can only enrich previously unknown metadata; valid immutable manifest capacity/code derivation is server-owned rather than caller-supplied. The session detail panel is the ordinary human adapter; report/backfill share the same bounded domain resolution semantics.

Add read-only `exams:seating-mode-report` and bounded, idempotent `exams:backfill-seating-mode` commands. Automatic backfill writes only when retained publication/creation/migration evidence proves intent; otherwise leave unknown and report exact snapshot ID/revision/reason. Every revision is considered. Drafts with proven ordinary creation/no arrangement resolve simple; explicit selected arrangement with retained advanced intent resolves assigned. Direct-assessment completed cohorts are not ordinary room exams: preserve their assessment mode and mark seating not applicable at projection time, without manufacturing material snapshots.

A uniform one-row manifest, current global flag, mutable room default or prefix alone cannot prove physical intent. Capacity is backfilled from a complete frozen manifest, never today's room capacity. Required Sets derive from persisted immutable slot mappings; missing rows remain unresolved rather than guessed. Retain referenced synthetic arrangement rows as historical data but stop generating or selecting them for new simple sessions. Exclude only proven generated rows, never arbitrary name matches.

Unknown historical mode is not labelled simple or assigned. Management sees an actionable resolution panel; normal roster/attendance and valid frozen-key scoring remain available where existing prerequisites permit. Do not silently remove the live physical map at rollout: resolve current operational sessions before activating the changed projections. Unresolvable operational history blocks that activation with a classification report, not implementation of fake fallback.

### 8. Shared transaction order and concurrency boundary

`AssignmentPlanningMutex::run` already opens a transaction and acquires a PostgreSQL transaction-scoped advisory lock before its callback. Preserve that outer boundary for assignment/cohort/accommodation callers; never acquire this mutex after holding the institution policy row. For exam publication, use the same cycle exam mutex before institution -> confirmed-receipt claim -> session -> room -> ordered active roster -> Booklet -> Answer Sheet -> arrangement -> snapshot/slots/allocations. This keeps publication serialized with the existing exam assignment protocol while allowing policy writes to lock only the institution row. Session create/update policy-sensitive writes use institution before their session/room/material locks and do not nest a later planning mutex. Booklet authoring uses institution -> Booklet -> Set/item locks. Existing assignment/reservation callers do not take policy locks merely because the UI now has a toggle; their eligibility/booking rules are unchanged and their published-capacity collaborator reads the frozen snapshot. Migrate any nested publication/create caller to enter the mutex before policy locks, not the reverse. Lock-order tests cover cohort commit, accommodation, settings and publication; no blind retries.

Both settings writes increment the policy revision; advanced publication/finalization recheck actual booleans under this lock. Toggle-off racing publication/finalization either follows the already-committed advanced artifact (history is retained) or wins first and blocks the new artifact. Any failure leaves no partial material rows, audit or notification intents. No long-held transaction for read-only distribution rendering; verify duty and selected current revision and bound the returned snapshot payload.

### 9. Cross-surface contract and unchanged booking

Update all existing serializers rather than merely hiding HTML. `ExamSessionPresenter` material payload and safe Xiam projections must not carry applicant-to-Set reconstruction data in normal monitoring. Authorized Booklet authoring retains its required key visibility under separate material capability.

Applicant schedule and Xiam owned-data projections keep authorized own date/time/room/publication/assignment-source facts and a coarse snapshot-derived physical-instruction boolean. Xiam/provider-safe and shared applicant schedule props never expose seat maps, logical slots, another applicant's seat, Set code/key/pattern or allocation IDs. Preserve the existing attributable publication-notice contract: an applicant MAY receive only their own `seat_number` when the resolved published mode is `assigned_seating` and the current snapshot/allocation proves the seat. Simple/unknown sessions omit it. The guide SHALL describe actual booking state and staff instructions without claiming the ordinary appointment card contains a seat. No new AI/provider seat or distribution data.

Exam and consultation booking remain separate per-session `booking_mode` fields and existing Actions. Disabling seating or alternate Sets neither opens/closes booking nor removes assignments. Closing booking prevents new reservations while retaining existing assignments. Consultation uses its own room-capacity calendar and does not read these exam flags. Include both domains in negative leakage and isolation checks.

The report catalog currently advertises room utilization but exploration found no corresponding query/surface. Do not claim that report is verified or build it here. Audit actual existing report/print/export consumers for policy-driven wording/columns/field leaks; use headcount vs frozen desk capacity truthfully, not current policy to relabel history.

### 10. Implementation surface and test seams

Principal existing files (confirmed in this review/exploration):
- `system/app/Models/Foundation/Institution.php`, `Models/Examination/ExamSessionMaterialSnapshot.php`, the existing ExamSession model/schema.
- `Http/Controllers/Setup/RoomController.php`, `ExamMaterialsController.php`; `Http/Controllers/Examination/ExamSessionController.php`, `ExamMonitoringController.php`.
- `Examination/Actions/CreateExamSession.php`, `UpdateDraftExamSession.php`, `PublishExamSession.php`, `AccommodateApplicantExamSession.php`, `SessionQrCheckinAction.php`, existing assignment/reservation/relocation Actions.
- `Examination/Support/ExamSessionPublishPreflight.php`, `ExamSessionPresenter.php`; `Queries/MonitoringRosterQuery.php`; `Setup/Queries/ComputeSetupReadinessQuery.php`.
- `Assessment/Actions/Omr/SetBookletSetsMode.php`, `GenerateBookletSets.php`, `SaveBookletSetKeys.php`, `FinalizeBookletVersion.php` and the authored/copy/query counterparts found by references before editing.
- `resources/js/Pages/Examination/{Create,Edit,Show,Monitoring}.svelte`, `Setup/Rooms/{Index,Show}.svelte`, `Setup/Booklets.svelte`; actual Booklets index/settings page discovered from controller; existing applicant Schedule/tour and Xiam owned-data projection.
- `routes/web.php`, request contracts, migrations, factories/seeds/import/preparation and Xiam Action callers discovered through references.

New names above are deliberate design targets, not claims that files exist. Reuse sibling conventions. No dependency additions. Before implementation, use Boost version-specific docs and code-reference tools where available; require one integration owner for concurrent shared-file edits.

Primary acceptance seam is authenticated HTTP/Inertia plus domain Action invariants in existing Pest suites. Rendered-component tests/browser prove absent default previews/controls and explicit list fetch; field-absence assertions prove privacy rather than badges-only tests. Keep deterministic, isolated tests, using RefreshDatabase/factories/existing helpers and genuine state-transition/error boundaries. Do not re-pin source-text/wiring tests or fabricate runtime proof.

## Risks / Trade-offs

- Historical intent was not recorded everywhere -> read-only classification, provenance-only enrichment and operational activation gate; no guessed backfill.
- Current simple path can inherit a smaller physical default or fallback key -> exact room-capacity logical slots and explicit Set A requirement, preflight/Action parity tests.
- Institution policy creates an extra lock boundary -> consistent caller lock order, focused race tests; no retries added as a substitute for correctness.
- Existing advanced sessions with switches off can look contradictory -> distinguish future availability from frozen published behavior in the exact session's label. Hiding required live distribution is rejected.
- Broad changes touch concurrent instrument/scoring work -> one integration owner and explicitly bounded schema/material semantics. Do not edit that change's requirement/task authority.
- Logical slots reuse seat tables for scoring -> no physical labels/UI and explicit mode; avoids a second scoring/allocation model while preserving existing pins.
- Existing institution values may be on -> preserve them; new ordinary sessions still start simple. A staff settings click is the intentional way to change the current institution.

## Migration Plan

1. Repair/settings vertical slice and deploy typed policy writes, default-off fresh data, existing-value preservation, stale/denied behavior and settings UI.
2. Expand metadata with forward migrations; report and classify known history; supply the bounded management resolution path. Preserve old hashes/pins exactly. Do not reset shared data.
3. Integrate explicit mode through create/edit/Actions/preflight/publication/all callers, logical A-only slots, frozen capacity and confirmed-receipt behavior; remove runtime synthetic inference only after caller cutover.
4. Enforce alternate authoring gates and retained-disabled draft UX. Resolve operational old snapshots before activating frozen-mode monitoring; then remove normal mapping leaks and add the requested list.
5. Reconcile applicant/Xiam/report/print consumers and independent booking regression coverage; leave unknown history explicit.
6. Exercise focused Compose tests, rendered surfaces and authenticated browser at 390/1440px (320px overflow check for touched lists), final production build and scoped formatter; update HANDOFF/tasks/master only with actual evidence.

Rollback: do not reverse migrations that would drop new metadata or delete published rows. Halt new advanced publication if a cutover fails, preserve committed snapshots/receipts and restore only a compatible application release that understands the expanded schema. Export the classification report and preserve database recovery evidence before any destructive recovery; user approval required. Fresh development reset is optional on disposable databases only.

## Open Questions

No product decision remains open for the confirmed simple/default controls and history semantics. Implementation discovery gates remain: actual old-data provenance, complete caller/report/print references, and shared-file coordination with instrument work. The planning-mutex transaction boundary was inspected and its ordering is specified above. Each remaining gate has a concrete task and must fail closed/report evidence rather than invent a default. These are not claims that migration/runtime acceptance already passed.

## Direct review corrections incorporated

1. Repaired the missing settings dependency plan rather than treating the flag as usable.
2. Separated institution availability from session interpretation.
3. Made the arrangement preview opt-in even when advanced availability is enabled.
4. Preserved disabled advanced drafts without an invisible conversion.
5. Retained the requested institution Set toggle instead of removing it.
6. Required backend gates for every alternate writer/finalizer, including copied drafts.
7. Specified one key per Booklet, not one shared institutional key.
8. Rejected unapproved automatic A–D cycling in simple mode.
9. Removed hidden room-default inheritance and missing-key fallback.
10. Derived distribution visibility from required frozen codes, not total stored Sets/global flags.
11. Restricted normal JSON props, not only rendered Set badges.
12. Kept published obligations operable after availability changes with explicit labels.
13. Added conservative historical resolution and live-session activation gates.
14. Kept booking domains separate and included their cross-surface guidance in acceptance.
15. Scoped reports/print coverage to real consumers; no nonexistent report verification claim.

### Session creation duplicate-code recovery — 2026-10-15

Founder screenshot establishes a duplicate `(academic_cycle_id, code)` insert for `Batch-01` leaking SQL into the creation error toast. This bounded repair extends Slice B's creation/error contract and GF-22 invalid/conflict recovery; it does not introduce automatic numbering or change uniqueness. Legacy `app/Http/Requests/StoreExamSessionRequest.php` is validation evidence only (REWRITE); preserve the existing separate greenfield Create page and manual Session code field.

Given any retained session, including Cancelled or practice fixtures, when a caller creates the same code in that academic year, then the shared Action returns a `code` ValidationException before insertion or audit. Check all records, not the current workspace, to match the database constraint. Use the existing institution lock shared by create/edit, so cooperating concurrent writers cannot pass the check together. Existing GF-21 route/Action caller authorization, material selection, scheduling rules and transaction/audit boundaries remain unchanged. Given a corrected available code, creation succeeds normally; the same code in a different year remains valid. Existing inline code error and shared validation toast provide correction without raw SQL. No schema, numbering, seed/reset or historical-data mutation.

### Editable session-code suggestions — 2026-10-19

Founder requests the next available numbered suggestion instead of the fixed exam `Batch-01`, including the analogous Release Day creation field. This supersedes only the preceding repair's exclusion of suggestions; manual naming and the existing uniqueness/transaction contracts remain unchanged. This change is the single owner for the bounded cross-domain creation convenience.

Both authorized Create adapters return `session_code_suggestions`, keyed by the academic-cycle IDs already offered to the actor. One shared Scheduling query reads retained session codes without queue, status or practice-workspace exclusions. Exam suggestions use `Batch-`, Release Day suggestions use `Release-`, with a minimum two-digit positive suffix, advancing beyond the highest matching numeric suffix in that domain/year. Empty years start at `01`; custom nonmatching names do not alter the sequence. The two domains and academic years remain independent. Suggestions disclose no session roster, applicant, material or other-institution data.

Both existing Create pages initialize the editable Session code from the default year's suggestion. Changing year updates an untouched suggestion, but never overwrites a manually edited or deliberately cleared value, including after validation failure. No endpoint, counter table, schema, reservation, automatic save-time rename, lifecycle or authorization change is introduced. Concurrent form loads may receive the same suggestion: existing save-time duplicate validation remains authoritative and permits correction without SQL leakage.

Acceptance: given retained `Batch-01` and `Batch-03`, including cancelled/practice records, exam Create suggests `Batch-04`; given suffix `99`, it suggests `100`; another year/domain starts independently. Given a custom input or explicit clear, changing year preserves it; an untouched suggestion follows the new year. Denied actors receive no suggestions. Verify the shared query and real Create surfaces, preserve existing records, and record actual evidence in HANDOFF.
