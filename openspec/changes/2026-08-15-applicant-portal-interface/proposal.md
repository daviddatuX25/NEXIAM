# Proposal: Applicant Portal Interface

**Change:** `2026-08-15-applicant-portal-interface`
**Status:** Bounded applicant cut delivered (2026-10-14); archive/founder review pending. Phase 9 approved, prospective, not started. Acceptance evidence is scoped to the delivered cut and does not certify the full repository. The 2026-08-15 implementation checkpoint is historical, not certification for the delivered cut.
**Authority:** founder direction 2026-08-15 and 2026-10-14; D-085/D-086/D-087/D-092/D-093; GF-22 §3.2/§9.1; FR-028/029/030; REQ-VS-003/016/018/023/026/027/028/030/031

## Why

The applicant portal already has a status-spine baseline; this bounded founder cut corrects the applicant-facing results, audit, counselor-signal, and schedule presentation contracts. Existing baseline implementation notes are historical until this cut's acceptance gates are evidenced.

This change preserves the applicant status spine and gives released results a dedicated destination, rather than placing score details on Home or duplicating them in a hub rail/card.

1. **Release placement is mode-dependent; F2F unlocks after encounter completion (founder override 2026-10-14).** Online results are available after release. F2F results remain held until the Day of Release encounter is completed (`AttemptConsultationStatus::isAdvised`), then become available for viewing and PDF download from the same active `ResultSheetTemplate` as online results.
2. **Home and results:** Applicant Home has no hero and no scores. The dedicated Results page is the single place for official result detail.
3. **Guidance's advised default does not require acknowledgement to project.** The default already reserves quota and drives projections while `pending_acknowledgement`. Present it as active/no action needed, with acknowledgement optional.
4. **TabPFN / TabFM counselor framing:** any compatibility signals surfaced to applicants require a clear expert-advisory warning; signals are exploratory and not admission decisions.
5. **Personal audit history:** support searchable/filterable history of applicant and administrative events, scoped to the applicant's own target and without payload leakage.
6. **Applicant schedules:** keep the existing schedule detail and booking affordance, show complete dates, and do not introduce floating action rails.
7. **Admission slip:** optional and deferred; Guidance/Admin own the future builder decision. This cut adds no slip page/link.
8. Applicant-facing copy uses "Release of Results" and "Day of Release / Encounter", not "advising".

## Canonical journey (mode-aware)

```text
Submitted → Review → Exam (schedule detail / booking) → RESULTS by mode:
   ONLINE:  dedicated Results destination shows the released artifact
   F2F:     Results remain held until Day of Release encounter completion;
            then the same dedicated Results destination shows the artifact
→ Consultation (independent card, unlocked at accepted)
→ Program choice (independent card; ✦ Guidance default active, ack optional)
→ Enrolling → Enrolled (Registrar-owned; cards only)
```

## Canonical truth — what this change may and may not touch

1. **No backend policy changes.** Release modes, quota/reservation semantics, `pending_acknowledgement`, capabilities, and Registrar/PH/Guidance ownership are shipped and authoritative (D-087/D-089–D-093). This change adds presentation projections (queries/controllers) and page chrome only. Any discovered backend gap is recorded and routed, not silently redesigned.
2. **Server-authored everything.** Navigation, breadcrumbs, stage order, and per-stage action visibility come from server projections (REQ-VS-027). UI is not authorization.
3. **The status spine is the hub, not a score surface.** `GET /applicant/portal` renders the hub; it links to dedicated Results and preserves deep-linkable Schedule/Consultation pages. No floating action rail.
4. **Schedule interaction:** retain detail-and-booking flow with full dates; do not invent a rail or replace the existing interaction shape.
5. **Shared reservation vocabulary.** Exam slot reservation and consultation booking use one slot-row + confirm-sheet component contract (identical anatomy, states, and truthful wording).
6. **Admission slip is optional and deferred.** Guidance/Admin own the future builder; no slip page or link ships in this cut.
7. **No legacy sounds/cooldowns (REJECT).** Notification presentation uses truthful in-app wording only; durable delivery states remain with the parked `notifications-delivery-outbox` change.

## Legacy evidence and disposition

| Legacy evidence | Disposition | Greenfield rule |
|---|---|---|
| `Portal/Dashboard.svelte` 3-column hub | **PRESERVE feel / REWRITE layout** | Status timeline + contextual quick links become the single-column status spine (GF-22 mobile-first); desktop gets sticky spine + detail pane |
| `ApplicationStatusTimeline.svelte` | **PRESERVE affordance** | Port as stage-node component: `✓ done · ◐ current · ○ locked · ⚠ action · ✦ auto` with accessible text alternative |
| `ApplicantTips.svelte` | **PRESERVE intent / MERGE** | "What's next" copy folds into the current-stage card |
| `PortalLayout.svelte` (bell, theme, logout) | **PRESERVE affordances** | Server-authorized nav + breadcrumbs + notification center per GF-22 §3.2 |
| `Portal/ApplicationShow.svelte` read-only record | **PRESERVE** | Own-scope read-only "My Application" page |
| `Portal/ApplicationEdit.svelte` free edit | **REWRITE (already shipped)** | `needs_correction`-gated correction form stays; edit prompt only in that state |
| `Portal/Dashboard` historical F2F-blocked banner | **HISTORICAL baseline / superseded** | Earlier checkpoint showed a claim-at-consultation message and withheld all F2F scores. Current cut unlocks the official result only after completed Day of Release encounter and presents it on the dedicated Results page. |
| `Home/Index.svelte` hero + ProcessFlow | **HISTORICAL baseline / superseded** | Applicant Home in the current cut has no hero and no scores. |
| `Applications/AdmissionSlip*` | **DEFER** | Optional; Guidance/Admin own a future builder decision; excluded from this cut. |

Before implementation, open the matching legacy pages above and mimic their useful interaction shape. Authorization, privacy, state, audit, and trust boundaries remain rewrites.

## In scope — founder cut (2026-10-14)

1. Applicant shell and navigation.
2. Status-spine hub without score details; results link to the dedicated Results destination.
3. My Application read-only page (own-scope).
4. Existing exam schedule detail and booking interaction with complete dates; no floating action rail.
5. Program choice presentation and mandatory expert-advisory warning for any TabPFN/TabFM compatibility signals.
6. Dedicated Results view and PDF download: same active result-sheet template for online and post-encounter F2F.
7. Personal audit explorer: own-target records only, searchable/filterable categories, no payload leakage.
8. Notification center and login; no applicant Home hero.
9. Evidence and demo handoff only after proof is supplied; no database reset.

## Phase 9 — seven-step applicant inner-page refinement (approved, prospective)

This phase adds a truthful detail destination for each operational step without changing the delivered Phase 8 evidence or its historical records. Home remains the only overall progress spine/status indicator: keep its existing left progress line and seven cards, add exactly one visible **View details** action per card (with a distinct accessible name), and add no badges, hero, or second progress display.

Applicant card labels, in canonical order: **My Application**, **Exam Scheduling**, **Exam Day**, **Exam Scoring**, **Release Scheduling**, **Release Day**, **Admission Clearance**. Inner-page routes: `/applicant/application/{attempt}`, `/applicant/schedule`, `/applicant/exam-day`, `/applicant/exam-scoring`, `/applicant/release-schedule`, `/applicant/release-day`, `/applicant/admission-clearance`. Release Day links to the existing `/applicant/results` and `/applicant/program-choice` destinations independently when each is legally available.

The applicant sidebar uses distinct items: **Exam Schedule**, **Exam Day**, **Exam Scoring**, **Release Schedule**, **Release Day**, **My Results**, **Program Choice**, **Admission Clearance**, plus already-authorized shell destinations. The release booking surface is canonically `/applicant/release-schedule` (+ `/reserve`); retain internal route names `applicant.consultation` and `applicant.consultation.reserve` to preserve immutable communication-template bindings, migrate hard-coded applicant URLs only, and remove `/applicant/consultation` as a URI without a compatibility redirect or alias. Canonicalize known own-applicant schedule/reserved in-app action URLs only at read projection; do not rewrite persisted payloads. Previously delivered external email URLs cannot be retroactively changed and receive no alias.

Each detail page is own-applicant scoped and single-purpose; none repeats Home's overall progress. Exam Day reads only own attendance and session facts; an unrecorded attendance fact is not absence and there is no submission-status UI. Show a countdown only for an actually live conduct session, based on synchronized server time; stale/reconnecting clients disclose uncertainty rather than asserting a precise remaining time. Direct assessment has no invented timer. Help opens the existing Messages destination with an editable, unsent allowlisted reason draft; no free-text reason or identity in the URL, no draft clobbering, auto-send, or extension grant/promise. Existing extension policy remains session-wide.

Exam Scoring exposes only truthful processing status and recorded-by/finalized-by/time facts from current own-administration scoring evidence; do not infer an actor or serialize scores, raw responses, model output, or scoring internals. Legacy `ScoreRecord.updated_at` is labeled **latest update**, not initial scoring time. Release Scheduling reuses the existing appointment booking/assignment states and Exam Schedule's reservation UI, with release vocabulary. Release Day shows appointment and completion as separate facts; result and program-choice actions are independently gated by their existing authoritative rules, and online results are never attendance-gated. Results continue to use the same canonical result PDF. Applicant-facing portal copy SHALL NOT expose consultation, counseling, advising, or OMR terminology.

Admission Clearance is read-only: own requirement checklist, latest confirmation or revocation receipt, and enrollment-sheet issue shown as separate evidence. Home's Step 7 summary and the inner page reuse one server-owned `ApplicantClearanceProjection`; retained sheet handoff never restores clearance, and issue time comes from `issued_at`. Do not claim external enrollment, add downloads, or invent document templates. No applicant write authority or staff behavior changes.

## Phase 9 non-goals and boundaries

No OMR/scoring-domain, authorization, staff workflow, clearance action, new capability, message-send, extension, enrollment, template, or dependency changes. Preserve all earlier Phase 0–8 records as historical evidence; Phase 9 acceptance remains unchecked until separately implemented and evidenced.

## Explicit non-goals

- Optional admission slip page/view/PDF, deferred to a future Guidance/Admin-owned builder decision.
- Backend policy, mode, reservation, or quota semantics changes.
- Notification delivery outbox / mail provider claims (parked DEFERRED).
- Legacy sounds, cooldowns, theme toggle (staff kit keeps its own), or AI companion chat widget (NexiDock is the locked chrome).
- Any staff/PH/Registrar surface change.
- Missed-exam/reassignment policy (separate parity item, DECISION REQUIRED).

## Change safety

This bounded cut is delivered with the evidence limits recorded in `HANDOFF.md`; archive/founder review remains pending. The live model was unavailable and its insights were not surfaced; held/privacy coverage passed. Global `npm check` diagnostics remain non-green, while scoped scan found no errors in the six owned applicant pages. The full repository is not claimed shipped and no full-suite run was a gate. Do not reset the database. All changed pages retain applicable UI kit tokens (IBM Plex Sans, `--radius: 0.5rem`, layered paper/glass) — see `docs/greenfield-foundation/evidence/ui-kit-locked-start-set.md`.
