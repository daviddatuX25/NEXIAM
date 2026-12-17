# Proposal: Interactive Demo Stage Controller

## Context
NEXIAM already has deterministic, local/testing-only demo phase seeders (`demo:stage`) and a session timeline warper (`demo:warp`). Presenters currently need a terminal to refresh those fixed cohorts or adjust session times. A prior raw bulk-insert simulation was removed after it created invalid room occupancy; this change must not add applicant bulk inserts or a new cohort simulation path.

The canonical presenter flow covers institutional setup and the admission pipeline. The existing `StageCommand::PHASE_CATALOG` remains the authoritative seven-stage catalogue, shown to presenters as Stage 1–7 while retaining internal CLI indices 0–6. Stage seeders run their existing `seed()` methods; timeline changes reuse the same implementation as the Artisan warper. Setup is a refreshable fixture stage but does not create OMR or result-sheet templates.

## Proposed Change
Provide a public local/testing-only single workflow guide at `/demo`: select a workflow, select an actor-labelled activity, and read one step's prerequisite/actions/expected outcome/handoff. This replaces the competing role menu and full-stage stack without a Full/TAM mode. Saved diagrams and approved research references are fixed-ID downloads. Reading requires no staff authentication or operator capability. Authorized presenters additionally open a preparation drawer and can:
- Refresh one existing, named stage fixture after an explicit confirmation.
- Warp a selected `EX-STAGE-*` exam session to an existing, policy-aligned timeline preset.
- Review server-refreshed session status and reminder-relative timestamps after the POST redirect.
- Keep exam-dependent stages gated until an active finalized booklet uses an active, non-synthetic institutional answer-sheet template version; the deck must never author those assets.

Retain the dedicated `demo.stage.control` capability for Guidance Counselor and Registrar Admin helper grants. Mutations remain POST-only, authenticated, CSRF-protected, route-authorized and environment-guarded. Guests and ordinary staff receive no operator credentials, seed/reset commands or current timeline data. The existing read-only `/capstone/demo-guide` uses the same safe guide content.

The readable flow comes from the same canonical step data as its instruction panel. Detailed saved SVGs remain source-derived references, not acceptance proof. Research participants use the existing approved neutral task cards; this how-to guide is for learning, rehearsal, facilitator reference and defense. Role labels never switch authenticated identities or grant cross-role access.

## Non-Goals
- No synthetic applicant count generator, bulk applicant insert, or 700–1,000-person simulation.
- No production demo endpoint, production seeder changes, OMR answer-sheet/template creation, or result-sheet template changes.
- No automatic reminder dispatch, email send, scheduler trigger, or system-clock change from a warp. A warp only updates the selected demo session timeline; existing reminder policies/commands remain authoritative.
- No globally authoritative “active stage” state. The UI reports the last action in the current view/session only.
- No change to the domain behavior of existing stage seeders beyond correcting their fixture program choices to the authentic Tagudin catalog.
