## ADDED Requirements

### Requirement: Physical run status SHALL be a deterministic aggregate

The physical-assurance coordinator SHALL derive the parent run status and aggregate progress from both method lifecycles and their required pages after every physical workflow mutation. A retryable capture outcome SHALL remain local to its attempt, page, and method and SHALL NOT terminalize the parent run or block an actionable sibling method.

#### Scenario: Failed pre-shaded attempt leaves hand-shaded actionable
- **GIVEN** a physical run whose Pre-shaded attempt fails a capture-analysis gate and whose Hand-shaded method is awaiting capture
- **WHEN** the coordinator persists the failed Pre-shaded attempt
- **THEN** it retains the Pre-shaded failure as immutable child evidence, derives the parent as active, does not set parent `finished_at`, and accepts a subsequent Hand-shaded capture with the normal `201 Created` submission response

#### Scenario: Mixed state prioritizes the next actionable method
- **GIVEN** one method has evidence awaiting review and the sibling method is awaiting print or capture
- **WHEN** the parent projection is derived
- **THEN** the parent remains in the applicable active print/capture state while each method card exposes its own detailed state

#### Scenario: Parent enters review only when no capture action remains
- **GIVEN** no attempt is active, no method is awaiting print or capture, and at least one required page has reviewable unselected evidence
- **WHEN** the parent projection is derived
- **THEN** the parent status is `needs_review`

#### Scenario: Parent passes only after both methods are complete
- **GIVEN** every required page in both physical methods has a valid selected passing attempt
- **WHEN** the parent projection is derived
- **THEN** the parent status is `passed`, `progress_done` equals `progress_total`, and `finished_at` is recorded

#### Scenario: Aggregate progress spans both methods
- **GIVEN** a run with required pages across both physical methods
- **WHEN** selected attempts change
- **THEN** `progress_total` equals all required method pages and `progress_done` equals the number of those pages with valid selected passing attempts

#### Scenario: Run-wide invalidation remains terminal
- **GIVEN** the target, plan, renderer, or immutable compiled binding is invalidated for the entire run
- **WHEN** the coordinator proves the mismatch under lock
- **THEN** it fails the parent run with a typed run-wide reason and leaves all prior attempt evidence unchanged

### Requirement: Passing analysis SHALL require low-friction staff evidence acceptance

A capture that passes the existing qualified-profile, registration, alignment, safe-shift, recovery, and expected-vector gates SHALL become an immutable passing candidate. It SHALL become the selected progression evidence only after an authorized staff member accepts it. Initial acceptance SHALL NOT require free-text justification; replacing an existing selection SHALL require one.

#### Scenario: Clean capture becomes a passing candidate
- **GIVEN** a submitted capture with no selected attempt for its method page
- **WHEN** analysis passes every applicable gate
- **THEN** the attempt becomes `passed`, the page is projected as awaiting evidence review, and qualification progress does not advance yet

#### Scenario: Staff accepts the first passing result
- **GIVEN** a passing candidate and no selected attempt for its method page
- **WHEN** authorized staff chooses `Accept result` without entering a note
- **THEN** the coordinator validates all bindings and page version, selects the attempt atomically, records actor, timestamp, and structured reason `staff_confirmed_exact_pass`, and re-derives method and run readiness

#### Scenario: Staff may inspect evidence before acceptance
- **GIVEN** a passing candidate awaiting acceptance
- **WHEN** staff opens its evidence
- **THEN** the interface exposes the immutable aligned image, overlay, gate summary, and expected/detected evidence before presenting the acceptance action

#### Scenario: Replacement selection requires justification
- **GIVEN** a method page already has a selected passing attempt
- **WHEN** staff selects a different historical passing attempt
- **THEN** a non-empty replacement reason and current `page_version` are required, the old selection is atomically superseded, and actor/reason/audit history is retained

#### Scenario: Failed evidence cannot be selected
- **GIVEN** a failed, active, superseded, cross-method, cross-page, or stale-target attempt
- **WHEN** staff requests selection
- **THEN** the coordinator rejects the command with a typed conflict and changes no selected pointer or evidence

### Requirement: Route-bound capture SHALL be the sole selection identity

The selection endpoint SHALL use route-bound `{capture}` as the only capture identity. Request-body validation SHALL NOT require or accept a second authoritative `capture_id`. The action SHALL fail closed on ownership and binding mismatches.

#### Scenario: Route-bound first selection omits body capture ID
- **GIVEN** an authorized staff request to `/verification-runs/{run}/captures/{capture}/select`
- **WHEN** the body supplies method, page, current binding hashes, page version, and idempotency key but omits `capture_id`
- **THEN** validation succeeds and the action evaluates the route-bound capture

#### Scenario: Capture belongs to another run
- **GIVEN** a route-bound capture whose `run_id` differs from `{run}`
- **WHEN** selection is requested
- **THEN** the request is rejected without revealing unauthorized evidence or changing either run

#### Scenario: Stale page version loses a selection race
- **GIVEN** two tabs loaded the same page version
- **WHEN** one tab selects evidence and the other submits its stale selection
- **THEN** the second command receives a typed stale-version conflict and refreshes the authoritative projection

#### Scenario: Replayed selection is idempotent
- **GIVEN** a completed selection command and its idempotency key
- **WHEN** the same actor repeats the identical command
- **THEN** the safe stored response is replayed without a second supersession or duplicate audit mutation

### Requirement: Physical methods SHALL have distinct but shared-module presentations

The interface SHALL render Pre-shaded and Hand-shaded tests through one shared method-card module while giving each method distinct labels, instructions, preparation actions, and summaries. Method and state SHALL be communicated by text and semantics rather than color alone.

#### Scenario: Pre-shaded card explains machine baseline
- **GIVEN** a Pre-shaded challenge
- **WHEN** staff views its method card
- **THEN** the card identifies `Machine baseline`, explains actual-size printing and full expected-vector recovery, and displays the server-projected mapped-position count

#### Scenario: Hand-shaded card explains human marks
- **GIVEN** a Hand-shaded challenge
- **WHEN** staff views its method card
- **THEN** the card identifies `Human marks`, separates the blank test sheet from the shading instructions, explains the deterministic 18-mark sample, and shows the medium selector

#### Scenario: Template-specific count is not hardcoded
- **GIVEN** templates with different mapped-position counts
- **WHEN** their Pre-shaded cards render
- **THEN** each card displays its server-projected count rather than a universal hardcoded 150-item claim

### Requirement: Preparation indicators SHALL be truthful and advisory

Opening print and instruction assets SHALL create lightweight browser-local indicators scoped to the exact target and challenge. These indicators SHALL NOT claim that printing occurred, authorize capture, mutate server state, or contribute to qualification.

#### Scenario: Opening hand-shaded preparation assets
- **GIVEN** an active Hand-shaded challenge
- **WHEN** staff opens the blank sheet and shading instructions
- **THEN** each opens separately and the card displays `Print opened` and `Instructions opened`

#### Scenario: Staff confirms paper is ready
- **GIVEN** a challenge in `challenge_ready`
- **WHEN** staff chooses `Printed and ready`
- **THEN** the existing server-owned transition advances the challenge to `awaiting_capture` and enables capture

#### Scenario: Regenerated challenge clears advisory checks
- **GIVEN** advisory indicators stored for one target hash, method, challenge ID, and plan hash
- **WHEN** any of those bindings changes
- **THEN** the new challenge renders unchecked indicators without mutating the old browser record

#### Scenario: Browser storage is unavailable
- **GIVEN** storage access is blocked, malformed, or cleared
- **WHEN** the card renders
- **THEN** preparation actions still work and unchecked advisory indicators do not block the server-authorized workflow

### Requirement: Hand-shaded medium selection SHALL default safely

The Hand-shaded card SHALL default to `HB / #2 pencil` and permit `Dark black ballpoint pen` as the supported alternative. Every Hand-shaded capture SHALL persist the selected medium; Pre-shaded captures SHALL not send one.

#### Scenario: Default pencil submission
- **GIVEN** staff has not changed the Hand-shaded medium control
- **WHEN** a capture is submitted
- **THEN** the payload includes `medium: "hb_2_pencil"`

#### Scenario: Ballpoint pen submission
- **GIVEN** staff selects `Dark black ballpoint pen`
- **WHEN** a capture is submitted
- **THEN** the payload includes `medium: "dark_black_pen"`

### Requirement: Capture progress SHALL report only confirmed worker phases

The capture worker SHALL persist stable coarse phase codes at actual module seams, and the interface SHALL translate those codes through one typed frontend label map. The interface SHALL NOT simulate phase advancement or percentages.

#### Scenario: Worker reports real phase progression
- **GIVEN** a queued physical capture
- **WHEN** analysis crosses submission, preflight, orientation, layout verification, recognition, evidence persistence, and review boundaries
- **THEN** the worker persists the applicable `queued`, `preflight`, `orientation`, `layout_verification`, `recognition`, `evidence_persistence`, and `awaiting_review` codes with heartbeat updates

#### Scenario: Long-running coarse phase remains truthful
- **GIVEN** the inference implementation cannot expose sub-phases within one call
- **WHEN** that call remains active
- **THEN** the UI continues showing the last confirmed phase with an indeterminate activity indicator instead of rotating invented steps

#### Scenario: Unknown phase remains safe
- **GIVEN** the server returns a newer phase code unknown to the current frontend bundle
- **WHEN** status renders
- **THEN** the interface displays a neutral `Analysis in progress` fallback and preserves polling

#### Scenario: Worker heartbeat becomes stale
- **GIVEN** an analyzing capture whose heartbeat exceeds the configured timeout
- **WHEN** the status is refreshed
- **THEN** the active capture, method page, method, challenge, and parent run are closed consistently in one transaction
- **AND** staff sees a safe interruption/recovery message and only the server-authorized retry path becomes available

#### Scenario: Retrying an interrupted capture restores an upload boundary
- **GIVEN** a timed-out capture is retained as immutable failed evidence
- **WHEN** staff retries the physical run
- **THEN** each method resumes from its own selected-page, print, and capture history
- **AND** a method restored to `awaiting_capture` accepts the next capture without `verification_capture_active`

### Requirement: Capture actions SHALL follow method state

The method card SHALL expose mutually coherent actions for preparation, capture, analysis, evidence review, retry, resume, and selected evidence. It SHALL prevent a second submission while one capture is active.

#### Scenario: Capture is enabled only while awaiting capture
- **GIVEN** a method in `awaiting_capture`
- **WHEN** no capture attempt is active
- **THEN** the uploader is enabled

#### Scenario: Analysis disables duplicate capture
- **GIVEN** a method in `analyzing`
- **WHEN** staff views the card or double-submits from another tab
- **THEN** the uploader is disabled and the server rejects any duplicate active attempt without creating evidence

#### Scenario: Review state presents evidence decisions
- **GIVEN** a method page with ambiguous or passing-unselected evidence
- **WHEN** the card renders `needs_review`
- **THEN** capture is disabled and staff receives `Open evidence`, the applicable `Accept result`, and `Retake` actions

#### Scenario: Retake preserves history
- **GIVEN** a failed or reviewable attempt
- **WHEN** staff chooses `Retake`
- **THEN** an idempotent locked transition returns the method page to `awaiting_capture`, and the next submission appends a new positive attempt number without altering prior evidence

#### Scenario: Resume performs no redundant retry
- **GIVEN** an existing challenge already in `awaiting_capture`
- **WHEN** staff chooses `Resume capture`
- **THEN** the existing capture surface is restored without creating a challenge, attempt, retry transition, or audit mutation

### Requirement: Rehearsal and compiled qualification SHALL remain distinct

The UX SHALL describe candidate/draft physical runs as rehearsals and SHALL never derive qualification from them. Compiled qualification SHALL remain a separate server-derived action requiring both methods, every required page, reviewed selected passing evidence, immutable binding checks, and required physical metadata.

#### Scenario: Draft physical methods both pass
- **GIVEN** a draft rehearsal with selected passing evidence for every required page in both methods
- **WHEN** the workflow summary renders
- **THEN** it displays `Rehearsal complete`, leaves `physical_qualified` false, and does not expose activation as available

#### Scenario: Compiled evidence is complete
- **GIVEN** an immutable compiled version with both methods complete, every required page selected and reviewed, and printer, device, paper, and measurement evidence recorded
- **WHEN** readiness is derived
- **THEN** the interface displays `Ready to qualify` and qualification remains a distinct authorized server command

#### Scenario: One compiled method remains incomplete
- **GIVEN** a compiled version with complete Pre-shaded evidence but incomplete Hand-shaded evidence
- **WHEN** qualification is requested
- **THEN** the request fails with the missing-method/page gate, retains all evidence, and leaves activation unavailable