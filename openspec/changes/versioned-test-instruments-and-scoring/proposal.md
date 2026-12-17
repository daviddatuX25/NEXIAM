## Why

NEXIAM currently uses `AptitudeArea` for answer-sheet item grouping, raw-score bounds, conversion lookup and result interpretation; this cannot faithfully distinguish physical subtests, derived aptitude metrics and norm-referenced outputs. Align those boundaries before further institutional OMR/scoring work, without claiming that the supplied OASIS-3 example or unavailable Guidance norm tables are verified.

## What Changes

**Status: founder-accepted planning handoff; partial implementation exists and requires R1–R12 recovery.** Founder confirmed on 2026-10-06: retain reviewed raw results while norms are unavailable, without institutional finalization/release or percentile-based model use; provide bounded Guidance-managed instrument profiles rather than code-owned profiles or global OASIS hardcoding. Founder accepted the handoff after clarification of minimal Studio changes, separate Setup profiles/norm packages and canonical conversion-editor cutover. This planning update changes documents only; no code was added. Scoped implementation readiness and operation-specific evidence gates remain. Artifact completeness and partial software tests do not authorize institutional activation.

- Introduce named, versioned instrument/form profiles with distinct **test sections/subtests**, stable item identities, required raw metrics, construct mappings, approved measurement procedures and bounded scoring rules. Physical mapping blocks may split one subtest across pages.
- Bind scoring to one administration and pinned profile/form, material/Set/key, observation/review and scoring-rule versions. This identifies a sitting without enabling new retake policy.
- **BREAKING, prospective:** replace aptitude-area ownership of new plotted items and Booklet work groups with explicit subtest/item mappings. Preserve geometric placement and reuse the existing recognition/review pipeline; never reinterpret compiled historical sheets or keys.
- Separate immutable observations, scored-item evidence, subtest raw totals, derived raw metrics and separately recorded measurements. Initial rule kinds are keyed correct-item count, explicit sum of compatible raw metrics, and approved recorded measurement; no executable formula language.
- Permit reviewed raw-result revisions in a truthful `Awaiting norm conversion` state. Missing/ambiguous observations and invalid/unadministered measures are not zero. Raw-only completion is not grading finalization.
- Introduce confidential, approved, immutable norm packages with source/applicability metadata and explicitly typed outputs. Conversion freezes the exact raw-result and table versions; no invented OASIS values, interpolation, percentile substitutes or inferred cohort selection.
- **BREAKING, prospective:** finalization uses the administration's frozen required metrics and valid conversion snapshots, not the global active construct catalog. Human and assistant preflight share the final Action's predicate. Finalization/release remain blocked without required conversions.
- Cut over manual/import/OMR producers and charts, documents, passing reports, applicant/Program Head views and admission-support inputs together. Remove raw/stanine-to-percentile fallbacks and unapproved aggregate/pass criteria; missing metrics remain unavailable, not fabricated.
- Preserve existing result/document/release history. Profile/key/norm updates do not recalculate history; corrections create attributable successors and require approved lifecycle handling before any affected result can be current/released again.
- Keep the genuine supplier-paper physical qualification, identity, duplicate, no-reproduction and blind-detector gates under the existing OMR lifecycle authority.
- Address ordinary scoring by the existing completed ExamSession / Direct Assessment identity, with the prospective public route `/scoring/sessions/{examSession}`. The unique internal `GradingSession` remains the scoring ledger and is resolved only by the scoped `exam_session_id` foreign key; completion/direct creation initialize it, never a GET or prefetch. Remove the normal Open-scoring-session action/modal and cut over operational consumers without changing historical internal foreign keys, receipts, result identities, or frozen artifacts.
- Session-centric identity is a prospective cut, not implementation approval. Historical reconciliation, if needed, is a separately reviewed exact-scope preview/apply with audit; no blanket reset, sample deletion, compatibility lane, or implicit mutation is authorized.
- Test instrument and norm preparation navigation is coordinated with `versioned-test-kit-bundle`: its approved kit-first preparation is an implementation-pending dependency. This change does not claim the kit navigation is shipped or create a competing standalone Test Profile/Norm authoring convention.

## Capabilities

### New Capabilities

- `test-instrument-profiles`: Bounded staff-managed versioned profiles, subtests, required metrics, stable item identities, physical and Booklet/Set mapping, source approval and administration binding.
- `assessment-raw-results`: Reviewed item scoring, subtest aggregation, explicit raw composites, recorded measurements, raw-only persistence and source/revision conflict control.
- `versioned-norm-conversion`: Confidential norm-package authoring/approval, applicability selection, typed multi-output conversion and immutable provenance.
- `typed-assessment-result-lifecycle`: Required-result snapshots, finalization parity, downstream scale discipline, historical preservation and controlled correction/invalidation.

### Modified Capabilities

None of the affected scoring/OMR requirements are available as current main specs under `openspec/specs/`; the discovered main `print-quality` capability is unrelated and unchanged. This change introduces consolidated new capability contracts. Before implementation, explicitly reconcile the archived `nexi-scoring` SCV-1–4/7–8 and `grading-session` contracts and the active Answer Sheet/Booklet authoring contracts as described in `design.md`; preserve confidentiality, history, manual fallback and physical gates. Do not silently edit another change's authority.

## Impact

- **Reference/setup:** `AptitudeArea`, `AptitudeAreaController`, `SaveAptitudeScoring`, `ScoreConverter`, readiness and catalog seeds. Existing opaque historical conversion outputs remain opaque where their scale/source cannot be proven.
- **OMR/materials:** Studio plotting/inventory, workflow projection, geometry/pinned snapshots, Booklet contracts/Set generation, examination material publication, effective-answer projection and batch confirmation. This is semantic binding work, not replacement of OMRChecker or camera/rectification.
- **Assessment:** manual score request/Action, staged score imports, direct-assessment binding, score revisions, grading progress/finalization and controlled corrections.
- **Consumers:** consultation/supplemental evidence, admission-engine payloads and benchmark compatibility, result templates/printing, passing reports, applicant and Program Head result projections.
- **Authority:** this change owns the proposed scoring/profile semantic cut. `omr-dual-mode-and-flexible-paper-lifecycle` retains recognition, source/identity/provenance and genuine physical qualification; existing Booklet, release/document and admission-support changes retain their unrelated behavior.
- **Dependencies:** no new runtime package/provider proposed. Future code stays in `system/`, uses Compose and ordinary GF-21-authorized Actions/Queries.
- **Evidence gates:** official Guidance instrument/form/key/scoring/Manual Dexterity instructions, permissible norm digitization and applicable tables, worked scoring examples and consumer interpretation approval remain unavailable or unverified. Planning can be completed; institutional scoring activation cannot.
- **Session-centric transport (prospective):** existing ExamSession (E) is the public scoring identity; unique GradingSession (G) remains internal and is resolved only by scoped FK. A lifecycle initializer and exact audited historical repair are proposed; no GET/open endpoint, route-numeric fallback, destructive cleanup, or implementation approval.
- **Kit-first dependency (prospective, not shipped):** `versioned-test-kit-bundle/HANDOFF.md` owns Test Kit → Test Setup preparation navigation. This change adds no competing standalone Test Profile/Norm Package catalog convention; route/return-link integration remains blocked on the kit owner.
- **Preservation:** founder preference for one canonical seed and removal of competing disposable samples is recorded, but no deletion/seed/reset is authorized. Any future cleanup requires critical preservation findings and individually approved exact ownership/lineage disposition; R1–R12 and E1–E3 remain open.
