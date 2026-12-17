# Design: TabFM Foundation-Model Inference Contract

## Context

The earlier design described TabPFN 3, a loaded model, calibrated five-tier exemplars, kernel fallback, mandatory strand alignment, and ready UI/runtime behavior without supporting evidence. The prior-session evidence supplied for this reconciliation instead records no running `tabfm-inference` service or available checkpoint, an unpinned `tabpfn>=2` dependency paired with a literal `tabpfn-v2` model identifier, and a `/health` path that checks object construction rather than completing inference. The exact model release, checkpoint, and license/distribution terms are unresolved external prerequisites.

A prior session observed a synthetic active benchmark set version 3 with 55 exemplars and version 2 superseded. That is historical database state only; it neither establishes authenticity/calibration nor authorizes reset, rollback, or reseeding. Earlier heuristic-forcing tests are not neural inference evidence. This design makes no claim that the feature has shipped or that the UI, permissions, tests, or browser behavior have been verified.

The founder contract is neural-only with no score fallback; an applicant strand is a required baseline indicator but is not a universal program-strand match rule. Dean/Program Head retain program-scoped benchmark ownership and editing; only Guidance/designated TA may publish. Activation remains the actual existing, separately authorized action. OMR remains outside this change.

## Goals / Non-Goals

**Goals:**

- Specify an isolated, neural-only inference boundary with truthful readiness, unavailable behavior, and model provenance.
- Make exact model identity, artifact availability, and license/distribution permission prerequisites rather than assumptions.
- Preserve dynamic benchmark fields/options, the required applicant strand indicator, and the three-anchor common range without inventing unsupported tiers or score semantics.
- Preserve program-scoped Dean/Program Head ownership and editing; restrict publication to Guidance/designated TA and keep publishing separate from the actual existing activation action.
- Define consultation UI states and acceptance evidence without claiming delivered behavior.

**Non-Goals:**

- Selecting or asserting an unverified TabPFN release, checkpoint, license, or model capability.
- Heuristic/kernel/in-process fallback, synthetic score generation on model failure, retraining, or automatic admission decisions.
- Creating authentic/calibrated benchmark exemplars, resetting current benchmark data, or rolling back/superseding set versions.
- Changing OMR, applicant/admission workflow authority, or assigning benchmark activation to Guidance.
- Making claims of bias-free scoring, no penalty from missing inputs, admission probability, predictive validity, guaranteed success, or legal compliance.

## Decisions

### 1. Neural-only results; fail closed without recommendations

The PHP provider calls only the isolated inference service for TabFM results. A worker timeout, missing/unapproved model artifact, unhealthy service, or model exception yields an unavailable result with no recommendation values and no fallback backend. Existing manual consultation remains available. This is preferred over retaining the Bayesian kernel or in-process heuristics because a fallback would make the displayed result contradict the founder's neural-only rule and obscure whether model inference occurred.

The provider and snapshot provenance distinguish an actual successful neural run from unavailable/error states. They must never label a kernel, fixture, or prior heuristic as neural output. Failure does not write an admission or advised-pool decision.

### 2. Exact model artifact and license gate

Before implementation can enable a live inference path, an external owner must identify and approve the exact model release, checkpoint, checksum/provenance, and license/distribution rights. Pin those identities in the worker build/configuration and deployment record. Do not use an open-ended dependency bound or floating model identifier as the approved production identity. The current `tabpfn>=2` / `tabpfn-v2` observations do not establish a TabPFN 3 release and must not be re-described as one.

This gate is preferred over choosing the most familiar or latest package because the project has no verified evidence here that a particular release/checkpoint can legally and technically be deployed. Until approval, live neural inference remains blocked; no substitute model is silently selected.

### 3. Isolated service and truthful readiness

Keep the TabFM worker in a dedicated Compose service, separate from the OMR inference image/process and its pinned qualification hashes. The service must load the approved artifact and complete a real representative forward pass against a fixed, non-applicant smoke fixture before reporting ready. Readiness evidence is tied to the pinned model/checkpoint identity. Object construction alone is insufficient. Health polling must report not-ready/unhealthy when loading or the smoke inference fails.

A real applicant request uses the same approved inference implementation and emits success provenance only after the forward pass and response validation succeed. Do not call a mock, heuristic, or generated score from readiness or request error paths. Service isolation is preferred to adding TabPFN dependencies to OMR because it prevents dependency/resource changes from invalidating OMR qualification.

### 4. Preserve typed, dynamic features and missingness truth

The request contract carries the applicant's required Senior High School strand indicator and the active benchmark's declared feature definitions and option values. Preserve those dynamic fields/options through validation, serialization, persistence, inference, and response rendering; do not collapse them into a hard-coded feature whitelist. The strand is a feature value, not a mandatory alignment predicate for each program.

Represent unrecorded optional evidence as missing rather than coercing it to zero. Do not assert that a particular model natively supports every missing value or that omission cannot affect CMI. Once the exact release is approved, verify its supported data types and missingness behavior; reject or return unavailable for unsupported inputs rather than inventing an imputation/fallback rule. This is preferred to query-dependent mean imputation because that changes applicant input and may contaminate benchmark context.

### 5. Pairwise binary context and limited score semantics

Evaluate applicant-program compatibility as a binary in-context problem using the applicable benchmark examples. Course/program identifiers are comparison context, not classes in a multiclass output head. The returned CMI is only a 0–100 compatibility index; it is not an admission probability, calibrated likelihood, or threshold decision. If deterministic institutional cutoff logic exists, keep its rule and result separate from the model's CMI and require independent approval/evidence for that rule. The inference result itself never writes a placement or admission outcome.

### 6. Three-anchor range and benchmark lifecycle

The common range interpolates only its three named anchors: Cutoff, Regular, and Honors. It does not synthesize Tier 4/Tier 5, a five-tier ladder, or any extra benchmark profile. Do not alter other existing dynamic profile fields or option tokens as a side effect of this range behavior. Existing synthetic exemplar data remain unchanged unless a separate explicit data decision authorizes a migration.

Dean/Program Head ownership and editing are program-scoped. Guidance/designated TA alone may publish; publish and activation are separate state transitions, each capability-checked and audited, and publishing must not activate implicitly. The actual existing activation capability/actor remains unchanged and must be confirmed from GF-21/application policy during implementation rather than inferred from a role name. Guidance may consume the active benchmark in consultation but does not gain ownership or activation authority through this change.

### 7. Honest consultation and benchmark UI

Consultation UI shows only evidence available in the applicant profile and indicates missing evidence neutrally. It renders CMI only for successful approved inference; on unavailable it shows no score/rank/driver derived from a substitute. Labels describe a compatibility index and do not promise no bias, no missing-data effect, cutoff clearance, or success.

Benchmark UI preserves current dynamic options and displays program-scoped ownership and distinct draft/published/active states. Before changing any existing staff page, implementation must inspect its matching legacy Index/Create/Edit or equivalent and preserve that interaction shape unless an explicit approved decision changes it. This design does not establish that the proposed former three-tab mockup is the legacy layout.

### 8. Evidence and claims

Persist provenance sufficient to identify the exact approved model/checkpoint and successful execution only when those values are actually known and returned. Record synthetic benchmark provenance as synthetic; do not call the prior 55-exemplar set authentic or psychometrician-calibrated. Research, conference, legal, model-validity, bias, and calibration claims require separate verified evidence and are not acceptance shortcuts for this feature.

### 9. Snapshot applicability, immutable results, and recorded history

A parent review found a **pre-existing snapshot-first currentness gap**, not a regression introduced by the current change: after a retake, old advice could be combined with current applicant evidence. Capture `assessment_context_id` and the evidence input digest only when a new snapshot is created. Never invent or backfill these identifiers or currentness fields for legacy snapshots, and never borrow evidence or assessment state from a retake to repair an older record.

Current applicability is a distinct, explicit projection: the current assessment must be ready; the new snapshot's captured context ID must match the selected current assessment context; the input digest must match current applicant evidence; and the stored backend provenance must identify the neural backend. A matching frozen neural result is explicitly `current_applicable = true` and may be used as current human advice without recomputation. This does not make neural approval, calibration, or successful inference true where provenance does not establish it.

A stale source snapshot (including the ScenarioDeltaH2 stale-source case), a legacy snapshot missing captured IDs, a non-ready assessment, or a snapshot with a non-neural stored backend is `current_applicable = false`. Keep it in its original recorded history; do not borrow/retake data, overwrite its source, or promote it into the current radar/rank. It may appear only in explicit recorded history with no modal/advice callback. Reading history MUST NOT alter or delete snapshots/results, backfill context/currentness, replace source data, recalculate or automatically evaluate results, call inference, or mutate assessment/evidence/advice/pool/admission state. The only permitted database side effect is the existing mandatory, append-only, data-minimized GF-21 protected-view access audit, recorded quietly with no additional UI or interaction. Existing access authorization and fail-closed audit behavior remain unchanged; this decision does not widen audit visibility or access rights.

A programme benchmark context change alone does not invalidate or recalculate an already frozen result when its original assessment context and input digest still match the selected current assessment and current evidence. Preserve the result and its original source/context as recorded; a changed benchmark is not a retake.

These rules do not change the existing role authorization or privacy boundary. They govern applicability and presentation of recorded model results only; they grant no new access, data visibility, or mutation authority. The narrowly permitted protected-view access audit above is the sole read-side database-effect exception; it does not change historical result state or authorize any model/domain write.

### 10. Honest test-subject hexagon radar comparison (Founder-approved behavior; implementation pending)

The founder approved restoring the visual hexagon comparison of a student's recorded assessment scores against the candidate program's Cutoff (tier 3), Regular (tier 2), and Honors (tier 1) benchmark anchors. The visual comparison uses the same current, approved neural evaluation or applicable frozen result; it does not launch another evaluation or change result/currentness state.

The six axes use these exact test-subject labels and existing source keys:

| Display label | Source code |
|---|---|
| Logic | `LOGIC` |
| Verbal | `PROFILE_VERBAL` |
| Numerical | `PROFILE_QUANT` |
| Spatial | `SPATIAL` |
| Memory | `MEMORY` |
| Language | `LANGUAGE` |

No aliases, fallback mappings, or clinical/psychological construct labels (including Perceptual or Manual Dexterity) are permitted. Applicant values come only from typed `percentile_scale` values recorded on an `AssessmentResultSet`. Benchmark values require an exact `aptitude_area_id` and source-code binding plus explicit pinned `percentile` or `percentile_rank` scale evidence compatible with the student values. Current benchmark feature/import data does not establish that scale contract; absent or ambiguous source/scale evidence therefore makes the radar unavailable, not silently remapped or normalized. Do not infer scale compatibility from a 0–100 bound, legacy `ScoreRecord`, `AptitudeArea` name/code alone, or a guessed norm.

Preserve recorded values exactly: zero is a real value, decimals are not rounded, and values are not clamped, coerced, or imputed. Missing values remain null; incomplete series do not draw fabricated closed polygons. If one or more required axis values or the shared scale proof is missing, show an honest unavailable/partial-evidence state instead of a six-axis polygon. Provide friendly student/program tier legends and an accessible table of exact values alongside the chart.

For older frozen result payloads without this explicit radar-source/scale contract, do not invalidate the neural result, alter applicability, or backfill/recompute it. Suppress only the radar comparison; existing valid CMI/currentness remains governed by its own provenance and snapshot contract.

## Risks / Trade-offs

- **[External model artifact or license is unavailable]** → Keep deployment and model-specific success blocked; do not swap in an unapproved model or fallback.
- **[The pinned release does not support required dynamic fields or missing values]** → Validate against that release's documented/observed contract and return a defined non-result for unsupported requests; do not discard fields, impute silently, or fabricate a score.
- **[Synthetic exemplars yield plausible-looking but unvalidated CMI values]** → Preserve synthetic provenance, prevent authenticity/calibration claims, and do not treat the current set as production validation.
- **[Health checks pass while inference is broken]** → Gate readiness on a real forward pass using a fixed non-applicant fixture and verify the request path separately.
- **[Publish is mistaken for activation or cross-program authority]** → Keep state transitions and capabilities separate, program-scope every action, and test denied cross-program access and non-activation after publish.
- **[UI implies strand alignment, cutoff clearance, probability, or no penalty]** → Use neutral feature and score wording; include negative/unknown-state browser assertions.

## Migration Plan

1. Resolve and record exact model release, checkpoint identity/checksum, license/distribution permission, and supported feature/missingness contract before enabling the service.
2. Implement and test the isolated service and provider without modifying OMR. Keep TabFM unavailable by default until actual inference readiness and successful-request provenance are proven.
3. Preserve existing benchmark records and their provenance. No reseed, rollback to version 2, replacement of version 3, or synthetic-to-authentic conversion is part of this change; obtain separate authorization before any such data operation.
4. Deploy the neural-only path only after role/lifecycle, focused test, and authenticated browser acceptance passes. If the model is unavailable or a deployment fails, disable/leave TabFM unavailable and use the existing manual consultation workflow. Do not roll back to a heuristic provider.

## Open Questions

- Which exact model release/checkpoint may be used, who approves it, and what license permits its deployment and redistribution in the target environment?
- Does the approved model support every existing dynamic feature type/option and the required missing-value representation? What is the evidenced behavior for each unsupported or missing field?
- Which existing GF-21 capability/actor owns the separate activate/deactivate action for a program benchmark? Confirm from the current application policy; do not infer from labels.
- What provenance and validation evidence is available for replacing or qualifying synthetic benchmark exemplars? No data replacement is authorized by this design.
- Which legacy benchmark and consultation pages establish the layout/state baseline for implementation? Complete that review before changing their UI.
