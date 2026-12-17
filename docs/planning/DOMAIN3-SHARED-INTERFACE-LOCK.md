# Domain 3 shared-interface lock — authoritative replacement for §4.1 integration details

This companion supersedes the external Workbench prop/capture-snippet mapping in `local://domain3-implementation-spec.md` §4.1 and its headerActions suggestion. It reflects the Domain1 owner's explicit contract delivered after that draft. All backend purpose, lineage, guide, scoring, isolation and tracer-bullet requirements in the main specification remain binding. Main should merge this replacement into the permanent architectural specification, not publish both contradictory interfaces.

## Locked external module interface

The route prepares/resumes a run and mounts exactly one shared OmrWorkbench with:
- initialProjection: the acknowledged normalized projection from diagnostic launch/resume;
- adapter: the diagnostic implementation of Domain1's shared workbench adapter interface;
- title: projected Kit code + ' · Mock Session';
- onExit: dirty-safe return to Pre-Workbench Mock Setup;
- onOpenGuide: opens the read-only mock shading guide.

No external captureContent, queueContent, selectionContent, evidencePage, triageInventory, onSelectBubbleItem, onViewChange, onReviewAction, onComplete, sessionTitle or onBack props remain on this route-to-workbench interface. The user-named legacy prop responsibilities are preserved INSIDE the shared module and its normalized diagnostic adapter; they are not dropped, nor duplicated as a second external interface. Map sessionTitle→title, onBack→onExit, and Shading Guide→onOpenGuide explicitly.

The shared module owns and mounts the one OmrCameraDeck, queue, evidence stage, triage inventory, bubble selection, view state, review saving/acknowledgment and completion orchestration. OmrTest does not import or directly mount OmrCameraDeck or any scanner-stage modules after cutover. It owns only pre-run configuration, launch/resume, exit state and guide open state. Delete its page-owned camera snippets, duplicate evidence/queue computations and command orchestration after their real responsibilities migrate into the diagnostic adapter/shared module. Retain source/module exports only while actual callers/tests need them; migrate all such callers before deleting obsolete exports.

## Exact capture target

Use projection.context.capture_target with the locked shape:
- instance_id: string|null;
- sheet_id: number|null;
- page_no: integer1..4;
- target_revision: number;
- pending_capture_id: string|null;
- pending_capture_revision: number|null;
- client_capture_id: string.

For mock captures, instance_id is the server-frozen instance key and sheet_id is null unless Domain1's common semantics define an actual diagnostic logical sheet identity. Never invent a production sheet id. A target does not require instance_no/count/page_count: expose those display fields separately in context.mock_progress / context.mock_config / material context. The shared module derives Page x of P / Instance n of N from those normalized fields while passing the exact target page to its camera.

CaptureTargetKey includes workbench_id + nonnull instance/sheet/client identity + page_no + target_revision. Snapshot the complete target before image encoding, file hashing, client-quad calculation or network calls. Reject stale target on acknowledgment. A new target revision alone must NOT permit auto-capturing the same physical sheet again: retain Domain1's distinct physical-page-swap/removal/rearm gate. The same rule applies when instance2/page1 follows instance1/final-page.

client_capture_id is server allocated per physical target, retained across uncertain transport retries. New retake/rescan target gets a new immutable capture identity. Adapter maintains stable operation idempotency keys for the same logical request; do not use a fresh key on every network retry.

## Diagnostic adapter obligations

Use Domain1's exact operation names when its interface artifact lands; do not invent a parallel public adapter shape. The implementation must satisfy these behavioral obligations through that interface:
- load the owner-scoped run projection and normalize context, selected attempts, exact instance/page identities, media, triage and simulated outcome;
- capture through existing diagnostic endpoint using the snapshotted server target and source-bound client quad; forward instance target to both signed/disabled QR consumer branches;
- retry the precise selected capture with inherited instance/page identity;
- review an exact item with expected run/capture/item/evidence versions, reviewed evidence hash and acknowledgment validation;
- compare/complete through existing diagnostic_compare / diagnostic_complete commands, including the explicit mock purpose branch;
- return typed stale/blocked/invalid/denied outcomes rather than resolving them as success; never advance target optimistically;
- project cross-instance triage from only current selected attempts; no real-applicant-match action in mock purpose;
- return only authenticated/private media references; guide expectations never enter machine evidence or inference input;
- persist/refresh acknowledged state as the shared module expects, so leaving and resuming does not require a new run.

The route must still support Back→Mock Setup and Resume without rerunning initialization. OnExit obtains/retains the latest acknowledged run projection or durable public identity; it must not resurrect stale initialProjection. Reload rehydrates owner-scoped run ID through a GET. Merely retaining a parent variable containing the initial empty projection is insufficient. A terminal mock resumes read-only or explicitly starts a new run.

Guide open/close must pause/rearm capture through the shared module because it owns camera lifecycle. onOpenGuide is an event, not permission for a background auto shutter behind the modal. Domain1 should expose/use its internal modal pause lifecycle (or a common guide dialog host) without giving OmrTest another camera control interface. Close restores focus and capture target only after the normal rearm rule. onExit unmounts/stops camera and remote intake, preserving durable run state.

## Tracer-bullet corrections

D3-T5 integration acceptance is a compile-time and behavioral two-adapter contract: production route and mock route each mount the same Workbench using only initialProjection/adapter/title/onExit/onOpenGuide; no arbitrary scanner snippets, second header, separate camera/queue/triage/evidence stack or mock-only viewer. Verify required old triage/bubble/view/review responsibilities are implemented through the normalized diagnostic adapter and module internals, not silently omitted during prop removal.

Domain1 contract work is prerequisite to D3-T5 production UI cutover. D3-T1–T4 backend/guide work can proceed against the frozen normalized projection contract, and D3-T6 scoring work can proceed after exact norm/context agreement.

## Data caveat retained

Norm context should use the locked edition's explicitly saved sourcePreparation.norm_package_version_id where present, not an extra dropdown or latest-compatible inference. Missing explicit compatible approved norm is a named percentile prerequisite. Synthetic seeded OASIS PR is labeled simulated/synthetic, never verified publisher PR. This does not block the independent optical rehearsal or authorize fabricated outputs.
