# Change: TabFM Foundation-Model Inference Contract

## Why

The earlier TabFM plan conflated an unverified model/version and synthetic benchmark data with a ready neural inference feature, and allowed heuristic fallback behavior that the founder has rejected. This change establishes one truthful, neural-only decision-support contract while preserving applicant-feature, benchmark-authority, and activation boundaries; implementation readiness remains blocked until the exact model artifact and license are approved.

## What Changes

- Define an isolated TabFM inference service that returns recommendations only after a successful run of an externally approved, exactly pinned model. Failure, missing artifacts, or unready service returns an unavailable result and no scores; no heuristic, kernel, or other synthetic recommendation fallback is allowed.
- Require the exact model release, checkpoint identity/provenance, checksum, and license/distribution permission to be confirmed externally before deployment. Do not claim TabPFN 3 or another specific version without that evidence.
- Keep Senior High School strand as a required applicant baseline indicator, not a universal same-strand eligibility or matching rule. Preserve dynamic benchmark fields/options and represent missing evidence honestly without claiming it cannot affect a model score.
- Define pairwise binary applicant-program compatibility, with CMI interpreted only as a 0–100 compatibility index—not an admission probability or guarantee. Keep any institutional cutoff decision separate from CMI and human counseling decisions.
- Limit common-range interpolation to its three named anchors (Cutoff, Regular, Honors). Do not auto-generate Tier 4/Tier 5 profiles or other tiers.
- Preserve Dean/Program Head ownership and program-scoped authoring; restrict publication to Guidance/designated TA and retain the actual existing separately authorized activation action. Saving or publishing a benchmark must not activate it or transfer ownership to Guidance.
- Clarify recorded-history reads: do not alter snapshots/results, backfill, reevaluate, call inference, or mutate applicant/admission state; permit only the existing mandatory, append-only, data-minimized GF-21 protected-view access audit, quietly and without extra UI. Preserve current authorization and audit-failure behavior.
- Under Founder Decision Authority, restore the hexagon radar chart comparing student test scores against program benchmark profiles (Cutoff, Regular, Honors), labeling axes with actual test subjects (Logic, Verbal, Numerical, Spatial, Memory, Language) rather than clinical constructs.
- Record the previously observed synthetic benchmark state as historical state only; this change does not authorize reseeding, rollback, replacement, or promotion to production data.

## Capabilities

### New Capabilities
- `tabfm-inference-engine`: Neural-only, isolated TabFM inference and its benchmark/profile, governance, provenance, and consultation-facing contract.

### Modified Capabilities

None. The repository has no existing OpenSpec capability spec for this behavior; this change adds the named capability rather than placing a delta under a mismatched capability path.

## Impact

- Future implementation scope includes the isolated Python worker/container and Compose service, PHP admission-engine provider/configuration and result provenance, benchmark/profile persistence and authorization, consultation and benchmark-management UI, and associated Python/Pest/Vitest/Playwright coverage.
- Current recorded blockers are the absent running service/checkpoint, unpinned `tabpfn>=2` dependency and `tabpfn-v2` identifier, and unavailable external approval for an exact model release, checkpoint, and license. Existing `/health` object construction is not inference readiness.
- No OMR files, active benchmark data, seed/reset state, applicant/admission decision authority, or institutional activation state are changed by this planning update. No implementation, test, build, or browser result is claimed.
