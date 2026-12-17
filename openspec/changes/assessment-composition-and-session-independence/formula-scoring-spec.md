---
title: Formula-aware Test Setup and evidence-bound advising results
type: feature
created: 2026-10-18
status: done
review_loop_iteration: 0
baseline_commit: 042926ce44ef80895f57a78b89a9204f469cbbd4
context:
  - docs/project-context.md
---

<frozen-after-approval reason="Founder-owned feature intent">

## Intent

**Problem:** Test Setup only counts entire keyed subtests or adds raw metrics. Staff cannot select a scored-item subset or author familiar weighted calculations. Advising labels composites as single subtests and hides the accepted component lineage.

**Approach:** Keep the existing Test Setup tabs/modal and variable checklist. Add an editable Excel-style formula, variable insertion controls, explicit precision and item scope. Carry the exact versioned calculation through manual/import/OMR acceptance and show its frozen derivation in advising. Upgrade existing synthetic seeding safely so the feature is inspectable without rewriting active instruments.

## Boundaries & Constraints

**Always:** Preserve existing uncommitted work. Code only in system/. One owner remains assessment-composition-and-session-independence; this approved extension supersedes the earlier formula-language exclusion only for the bounded grammar below. Existing capability/resource/sitting/source/material/idempotency/audit/finalization gates remain. Missing is not zero. Keep metric names separate from institutional construct labels. Retained locked definitions, manifests, receipts, raw revisions and released artifacts remain unchanged.

**Ask First:** New dependencies, shared database writes/reseeds, destructive data changes, public result disclosure, expanded statistical/scoring functions.

**Never:** eval, arbitrary scripts, cell references/spreadsheet runtime, volatile functions, silently treating formulas as sums, invented correctness/OMR/source evidence, fabricated norms presented as official, assigning a new meaning to old locked hashes.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|---|---|---|---|
| Default sum | Checked A and B, no custom edit | Existing A+B behavior | Missing component stays unavailable |
| Weighted | =ROUND(0.20*A+0.80*B,0), A=20 B=20 | 20, with declared rounding | Reject unchecked/unknown identifiers |
| One variable | =0.20*A, A=20 | 4 at declared output precision | No artificial two-input requirement |
| Average | =AVERAGE(A,B), also AVG | Same deterministic value | Reject empty args |
| Arithmetic | + - * / parentheses, SUM MIN MAX ROUND | PHP and browser agree using exact arithmetic | Reject divisor whose supported bound includes zero, invalid arity, excessive complexity |
| Selected items | Computation items 1-15 | Exact stable items, count 0-15 | Reject unknown, foreign, practice or empty subset |
| Decimal | Output precision 2 | Exact decimal result and interval comparison | No integer truncation or float boundary drift |
| Historical | Existing locked sum/version | Same values and identities | No forced rewrite/reverification of retained evidence |
| Advising | Finalized composite 20+20=40 | Metric name, 40/70, component values and actual leaf sources | Missing frozen lineage explicitly unavailable, not reconstructed from today's revisions |
| External final | Typed converted score only | Recorded converted score, no invented raw formula | Preserve typed/legacy fences |

</frozen-after-approval>

## Code Map

- system/app/Assessment/Support/AssessmentRawEvaluator.php — exact reviewed observation evaluation.
- system/app/Assessment/Support/TestInstrumentProfileValidator.php and TestInstrumentDraftWriter.php — normalized versioned definitions and approval hashes.
- system/app/Assessment/Actions/AcceptAssessmentRawResults.php — canonical persisted derived revisions.
- system/app/Assessment/Support/ExactTestKitItemMap.php and TestKitManifestBuilder.php — immutable evaluator payload/evidence identity.
- system/app/Assessment/Support/ScoreConverter.php — norm-table lookup.
- system/resources/js/Pages/Setup/TestInstruments/ and Components/Setup/ — existing authoring surfaces.
- system/database/seeders/FoundationalScoringSeeder.php and TestInstrumentDemoSeeder.php — existing synthetic entry points.
- system/app/Consultation/Support/ConsultationScoreProjection.php and resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte — selected finalized result display.

## Tasks & Acceptance

**Execution:**
- [x] Add bounded exact formula parsing/evaluation, decimal policy and conservative range analysis with shared PHP/browser examples.
- [x] Add versioned formula/item-subset persistence, request validation, normalized read/write/hash contracts, and evaluator/acceptance/mock integration; preserve historic identity.
- [x] Add minimal formula/checklist/item-scope controls to both existing editors, simulator, summaries and decimal-safe norm coverage; never generate millions of rows.
- [x] Update existing synthetic seeder entry points with idempotent distinctly owned draft examples; never modify existing approved versions, founder drafts or protected materials.
- [x] Render correctly named direct/derived results with selected frozen formula/components, raw bounds, PR notation and truthful mixed sources on desktop/mobile.
- [x] Exercise focused backend/frontend behavior, isolated Compose smoke and compiled browser flows, review integration, and record exact recreation/evidence in HANDOFF/master.

**Acceptance Criteria:**
- Given an authorized draft, when staff save/reopen a selected subset and weighted formula, then exact selections/expression/precision survive and locked predecessors are untouched.
- Given the same valid inputs, when preview, manual/import acceptance or reviewed OMR evaluates the formula, then the same decimal output is obtained and accepted lineage identifies exact inputs.
- Given decimal/negative score bounds, when authoring conversion intervals, then coverage is evaluated on the declared decimal grid, not integer-only 0-to-max assumptions.
- Given a finalized result, when a later draft changes, then advising still explains the selected finalized calculation and never borrows another sitting/current inputs.
- Given a fresh isolated synthetic target, when the existing seeder is rerun, then examples remain clickable with no duplicate or overwritten locked/user data.

## Design Notes

Excel-style UX is a bounded language, not Excel compatibility. Interval arithmetic provides conservative bounds; repeated/correlated variables can make those bounds loose. Display an allowed range, not an unproved exact attainable maximum. ROUND uses explicit half-away-from-zero semantics; intermediate arithmetic must not silently round. Precision is explicit and persisted. PR is percentile rank, not percent correct. Formula revisions require explicit algorithm identity; preserve old payload shape where extension fields are absent. Existing historical sum support is retained data semantics, not a fake formula fallback.

## Verification

Focused existing and new Pest/Vitest tests cover numerical parity, invalid syntax and identifiers, range/precision, item ownership and missing data, same-sitting lineage, correction invalidation, historical sums, synthetic rerun and truthful advising. Parent serializes formatting/migrations/tests/builds after agent edits. Use Compose runtime and a uniquely isolated database; exercise actual Save/reopen and advising at desktop/mobile. No shared reseeding, production activation, automatic commit or claim of full-suite success.

## Verification outcome

Implemented and exercised on the isolated Compose targets recorded in [HANDOFF.md](HANDOFF.md). Core Pest: 60/388; advising/role checks: 29/565 after explicitly excluding the untouched failing strand assertion associated with concurrent admission-support work; frontend: 66. Scoped formatting, strict pure-module TypeScript, mechanical UI detection and private production build passed. Real desktop/mobile editor saves, raw-only bridge save, notification-only refresh handling and exact retained composite disclosures were observed. The retained Active v1 manifest verified and source/clone protected vectors remained unchanged. This feature's `done` status is not whole-change closure, public rollout, official scoring certification or a full-suite pass.

## Spec Change Log

- Integration review clarified draft-versus-use completeness: retain incomplete editable norms while enforcing the declared metric grid at approved selection and conversion. Keep exact arithmetic, source gates, locked identities and the existing Save/Lock lifecycle.
- Actual retained-data smoke established safe provenance recovery through immutable revision IDs omitted from older vector payloads. Keep explicit snapshot provenance authoritative; reject mismatched/foreign/missing retained evidence rather than querying latest values.
- Actual card-bridge smoke exposed notification-only reloads entering the discard guard and omission of the existing material declaration from the payload. Preserve real navigation guards and source applicability; do not infer no-paper eligibility.

## Suggested Review Order

**Calculation and immutable contracts**

- Start with the bounded grammar and exact arithmetic.
  [`RawMetricFormulaEngine.php:28`](../../../system/app/Assessment/Support/RawMetricFormulaEngine.php#L28)
- Follow normalized version semantics and absent-extension identity preservation.
  [`TestInstrumentProfileValidator.php:25`](../../../system/app/Assessment/Support/TestInstrumentProfileValidator.php#L25)
- Inspect canonical accepted dependencies and derived-result ownership.
  [`AcceptAssessmentRawResults.php:53`](../../../system/app/Assessment/Actions/AcceptAssessmentRawResults.php#L53)
- Follow provenance into the immutable finalized result.
  [`FinalizeGradingSession.php:35`](../../../system/app/Assessment/Actions/FinalizeGradingSession.php#L35)

**Staff surfaces and retained history**

- Review exact finalized selection and matched retained evidence.
  [`ConsultationScoreProjection.php:75`](../../../system/app/Consultation/Support/ConsultationScoreProjection.php#L75)
- Inspect the shared controlled input and native keyboard behavior.
  [`FormulaExpressionInput.svelte:1`](../../../system/resources/js/Components/Setup/FormulaExpressionInput.svelte#L1)

**Examples and boundary proof**

- Verify synthetic ownership and non-overwriting seed behavior.
  [`FormulaScoringDemoSeeder.php:20`](../../../system/database/seeders/FormulaScoringDemoSeeder.php#L20)
- Read the selected-item versus whole-subtest scoring regression.
  [`FormulaRawMetricsEvaluationTest.php:8`](../../../system/tests/Feature/Assessment/FormulaRawMetricsEvaluationTest.php#L8)
