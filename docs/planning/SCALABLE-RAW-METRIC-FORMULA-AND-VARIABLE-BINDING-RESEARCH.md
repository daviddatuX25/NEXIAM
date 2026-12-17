# Scalable raw metric formulas and variable binding

**Updated:** 2026-10-18. Repository-source research and implementation decisions, not evidence of scoring science or official norm applicability. The approved owner is [assessment-composition-and-session-independence](../../openspec/changes/assessment-composition-and-session-independence/formula-scoring-spec.md); its HANDOFF records actual runtime checks and deployment limits.

## Initial limitation

The predecessor [instrument design](../../openspec/changes/versioned-test-instruments-and-scoring/design.md) deliberately supported only whole-subtest correct-item counts, recorded measurements and unweighted compatible raw sums. Its rejection of executable formulas was an explicit safety boundary, not merely a missing text input. The original metric-input table represented ordered metric dependencies, not coefficients or item selections.

The founder subsequently approved a bounded formula extension and exact item subsets. Arbitrary scripts, spreadsheet cells, volatile functions, statistical recalibration and inferred publisher rules remain outside that approval.

## Chosen calculation contract

A formula remains a named raw metric in the existing versioned Test Setup. It does not become a second conversion system or a rule owned by Test Kit.

- `correct_item_count` may count all scored items or an explicit nonempty subset of stable item codes belonging to its selected subtest. Practice, duplicate, unknown and foreign items are rejected.
- `recorded_measure` retains its declared unit, precision, bounds and procedure/source requirements.
- `sum_raw_metrics` remains a genuine unweighted sum with its historical compatible-input semantics.
- `formula_raw_metrics` is a distinct rule with server-compiled expression/AST, explicit input dependencies, output precision and formula-algorithm identity.

Only checked same-version metric codes may appear as variables. Every checked dependency must be used, avoiding false provenance and unnecessary missing-input requirements. Single-input scaling is supported. Subset totals are separate inputs: a whole-section raw total is never reused as a subset total.

Examples supported by the bounded grammar:

```text
=0.20*VOCABULARY_RAW+0.80*COMPUTATION_RAW
=AVERAGE(VOCABULARY_RAW,COMPUTATION_RAW)
=SUM(VOCABULARY_RAW,COMPUTATION_RAW)
=ROUND((VOCABULARY_RAW/40)*100,0)
=MAX(0,A_RAW-B_RAW)
```

The grammar supports decimal literals, parentheses, unary signs, `+ - * /`, `SUM`, `AVERAGE`/`AVG`, `MIN`, `MAX` and `ROUND`. A leading `=` is optional; identifiers/functions are case-insensitive. `ROUND` takes a literal precision from 0 through 6 and rounds halfway values away from zero. Division is rejected when the supported divisor interval includes zero. Hyphenated legacy metric codes cannot be referenced ambiguously as subtraction; formulas require letter/digit/underscore variable codes.

This is familiar Excel-style notation, **not Excel compatibility**. No cell addresses, ranges, lookups, dates, volatile functions or general-purpose execution are provided. A name such as `VOCABULARY_WRONG` is not an invented built-in counter: it must identify an actual declared supported metric with its own evidence. Raw percentages are not percentile ranks.

## Exact arithmetic and bounded execution

The [PHP engine](../../system/app/Assessment/Support/RawMetricFormulaEngine.php) uses Brick Math exact rationals. The [browser engine](../../system/resources/js/lib/raw-metric-formula.ts) uses BigInt rationals. Intermediate arithmetic is exact; explicit `ROUND` and the declared output scale determine rounding. Shared [worked examples](../../system/tests/Fixtures/raw-metric-formula.json) are consumed by both test suites.

Limits include 2,048 expression characters, 256 AST nodes, depth 32, bounded decimal inputs and bounded intermediate rational sizes. Persisted ASTs are structurally validated; authoring recompiles the expression rather than trusting submitted ASTs. Storage-sized bounds are separately checked against the existing `decimal(18,6)` contract.

**Correction to the earlier proposal:** interval arithmetic yields conservative allowed bounds, not necessarily exact attainable extrema. For example, `A-A` can conservatively bound to `[-10,10]` even though its actual result is zero. The implementation and UI must not present such a bound as a proven attainable maximum. The parser/evaluators are not a credible “150-line” implementation claim.

## Norms and authoring

Raw calculation and normative conversion remain separate. A formula cannot manufacture an official percentile distribution. Numeric norm lookup uses exact decimal comparisons, and approved selection/final conversion check compatibility with the consuming metric's precision. Integer-written intervals `[0,1]` and `[2,3]` do not cover a precision-two result of `1.50`.

The [norm helper](../../system/resources/js/lib/norm-conversion-table.ts) retains exact pasted decimal boundaries, checks coverage on the declared grid and caps generated rows at 500. Generated percentile cells are blank, not fabricated zero values. Incomplete drafts remain editable/saveable under existing validity rules; approval and actual use retain completeness gates.

The existing Test Setup tabs and editor/card layouts are preserved. The shared [formula input](../../system/resources/js/Components/Setup/FormulaExpressionInput.svelte) adds variable/function insertion and keyboard autocomplete; it is not a spreadsheet widget. Both editor payloads retain formula, subset and precision fields while excluding server-owned algorithm identity from write payloads. Background notification-only refreshes must not trigger the unsaved-navigation guard; real navigation remains protected.

## Versioning and acceptance

Nullable database columns alone do not establish backward compatibility. New formula/subset definitions participate in immutable profile and scoring contracts; absent extensions retain the old payload shape. The existing evaluator identity is not globally bumped merely to add a formula algorithm identity. Existing approved versions, manifests, receipts, accepted revisions and released artifacts are not rewritten.

[Raw acceptance](../../system/app/Assessment/Actions/AcceptAssessmentRawResults.php) derives formulas from exact current same-sitting component revisions and rejects directly submitted derived totals. OMR evaluation and persisted derivation use the same bounded arithmetic. Missing inputs remain unavailable, not zero-filled. Corrections invalidate dependents. [Finalization](../../system/app/Assessment/Actions/FinalizeGradingSession.php) freezes calculation/component/source provenance for later explanation.

## Advising results

The [projection](../../system/app/Consultation/Support/ConsultationScoreProjection.php) separates metric names from construct labels and direct measurements from derived metrics. It shows percentile rank as PR, component substitutions and actual leaf sources. A shared internal norm label belongs in the card header; distinct per-metric norm references remain distinguishable.

Older finalized vectors may omit provenance while still pinning exact retained raw revision IDs. A read-only batch lookup may recover provenance only after administration, metric, revision, value and source identity checks. It never queries the latest/current revision, backfills a result, or guesses missing components. Explicit snapshot provenance remains authoritative. Missing retained evidence and externally recorded converted-only finals remain explicit.

Actual isolated retained-data smoke recovered `20+20=40/70` and `20+50=70/120` without altering their finalized vectors; the active v1 Kit manifest also verified. These observations do not certify institutional scoring/source rights.

## Safe examples and evidence

[FormulaScoringDemoSeeder](../../system/database/seeders/FormulaScoringDemoSeeder.php), invoked by the existing seed entry points, creates a distinct `FORMULA-SCORING-DEMO` synthetic draft. It demonstrates full-section inputs, a five-item subset, weighted arithmetic and a raw-only decimal formula. It does not overwrite an existing founder draft or approved OASIS version, manufacture scanner evidence or activate a synthetic Kit.

The existing draft was browser-edited to a 30/70 weighting; an isolated seeder rerun preserved that expression, revision and subset. Protected source data was copied read-only into a separate advising acceptance database; scoped migration left retained Kit/profile/result identities unchanged. No shared database migration/reseed or public asset rollout is implied. Recreate steps, staff login, exact URLs, focused check results and the unrelated concurrent strand-assertion failure belong in the active HANDOFF.
