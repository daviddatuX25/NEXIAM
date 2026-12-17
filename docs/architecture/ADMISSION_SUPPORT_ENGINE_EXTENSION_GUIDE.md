# Admission Support Engine Extension Guide

**Status:** Canonical extension guidance; implementation remains governed by the matching approved OpenSpec change and binding GF decisions.  
**Scope:** Adding an admission-support model/provider across the backend SPI, setup/calibration surface, and consultation workspace.  
**Authority:** Founder decisions and verified evidence → GF contracts / ADRs → the provider's active OpenSpec → executable tests and runtime evidence. This guide does not authorize a provider, artifact, SDK, model, or UI behavior by itself.

## 1. Architectural decision: dual-surface adapter

Treat each admission model as one bounded provider with two consumer surfaces, not as two independently implemented copies of the model:

```text
                  ┌───────────── Provider ─────────────┐
                  │ manifest · readiness · evaluation │
                  └───────────┬──────────────┬─────────┘
                              │              │
                 setup/calibration       consultation
                 configure + verify      read-only evidence
                              │              │
                              └──── typed SPI ┘
                                     │
                       authoritative domain stays outside
```

The pattern is a good six-month extension seam: it gives providers a stable backend contract, makes model-specific setup and visualization possible, and keeps calibration, execution, and human decision ownership distinct. Adding a model should add one provider and its explicitly scoped adapters, not another admission workflow or a second decision authority.

### Invariants (must hold for every provider)

1. **Models advise; humans decide.** A provider proposes attributable analytical evidence only. It MUST NOT write `AdmissionAttempt`, `ProgramPool`, `ProgramSelection`, `ConsultationDecision`, quota, follow-up, release, or enrollment state. Only ordinary authorized domain Actions can perform those transitions.
2. **No blended score.** Each result remains an independent evidence object with provider, slot, engine/model version, relevant benchmark/artifact version, evaluation status/time, coverage/provenance, and that provider's output. Do not average, rank across providers, or create a synthetic cross-model aggregate (D-093).
3. **Backend is the contract authority.** Provider identity, slot, cycle readiness, capability to evaluate, input eligibility, and result status are resolved server-side. Browser data cannot enable a provider or claim evaluation success.
4. **Setup writes are governed separately.** Calibration or artifact-management commands use normal GF-21 capability/resource-scope authorization, validation, audit, transaction/concurrency, idempotency, and immutable/versioned artifact rules as appropriate. A provider manifest is descriptive metadata, never authorization.
5. **Missing, standby, invalid, stale, or unavailable is not a finding.** Return explicit truthful states and safe explanations. Never substitute a different algorithm, cached unbound result, fabricated chart, or silent zero score.
6. **Evidence is scoped and privacy-minimized.** Use only approved input fields and the caller's authorized applicant/cycle scope. Do not expose raw artifacts, model internals, or unrelated applicant data to the consultation projection.
7. **Manual operation remains complete.** The consultation decision and pool workflows work when no model is active or available.

### Fit with current NEXIAM implementation and approved decisions

The greenfield implementation now has `AdmissionEngineProvider`, `EngineManifest`, `AdmissionInputPayload`, `EngineEvaluationResult`, and `AdmissionEngineRegistry`; current providers include `TabFmPairwiseProvider` and a formally standby `YuKeeKMeansProvider`. The active admission-support OpenSpec establishes the TabFM benchmark adapter and its current integration. D-093 separately deferred the verified YuKee plugin and a transparent deterministic plugin; BGE/interest embedding is a separate future research option. Their existence in an example or frontend registry does not authorize implementation or activation.

The architecture sketch's provider-specific studios and dynamic model components are extension options, not claims about current routes or shipped UI. Current setup is benchmark-oriented, and current consultation renders its analysis states inline. Before changing either shape, use the matching approved OpenSpec and inspect the matching legacy UI when extending an existing feature. Preserve the approved consultation workspace; do not create a separate suggestion page. Existing route parameter naming should follow the actual route contract (currently the attempt, not an assumed `attemptId`).

## 2. Provider identity and DTO contract

Implement `App\AdmissionEngine\Contracts\AdmissionEngineProvider`:

```php
interface AdmissionEngineProvider
{
    public function identifier(): string;
    public function slot(): string;
    public function manifest(?int $academicCycleId = null): EngineManifest;
    public function canEvaluate(AdmissionInputPayload $input): bool;
    public function evaluate(AdmissionInputPayload $input): EngineEvaluationResult;
}
```

- `identifier()` is stable provider identity; `slot()` is the stable result/UI slot. Keep them distinct even when they currently have the same string. A slot has one configured owner at a time; reject duplicate identifiers/slots during registry composition rather than silently selecting whichever is iterated first.
- The manifest describes display name, description, engine version, runtime/cycle readiness, required artifacts, and supported input modalities. Treat it as server-produced data, not executable UI instructions or a grant of access.
- `AdmissionInputPayload` is the narrow, typed, provider-neutral input. Add fields only through an approved contract change; do not let arbitrary request payloads flow to engines.
- `canEvaluate()` is an eligibility/readiness predicate, not a substitute for validating inside `evaluate()`. Both paths must fail safely if preconditions change.
- `EngineEvaluationResult` (or a deliberately versioned successor DTO) must express explicit statuses and preserve provenance. Invalid/unavailable output must not be represented as `evaluated` with empty/partial fabricated values. Validate and bound provider/worker output before projection.
- For external workers, define a versioned request/response schema, authenticated private transport, timeout/size limits, and failure mapping. Keep workers isolated from domain-write credentials and tables. Never alter pinned worker files owned by another domain (for example, the OMR-pinned inference server) without its own authority.

## 3. Developer checklist: add a provider end to end

Do these steps in order. A provider cannot skip product trace or OpenSpec planning because the SPI already exists.

### A. Establish authority and product contract

1. Read the matching GF-10/GF-22 contracts, relevant D- decisions (especially D-093), existing admission support implementation, and any relevant legacy pages/controllers. Record legacy disposition for reused behavior.
2. Confirm which algorithm and evidence package are actually approved. For artifact-backed models, verify artifact provenance, format, hash/version, feature/label meanings, licensing, and reproducible expected outputs. For an unverified artifact or incomplete decision, stop; do not approximate the named model.
3. Write the input/output, actor/scope, status and page-state contract, setup mutation/audit/idempotency rules, and acceptance scenarios in the matching OpenSpec. Cover loading, no configuration, standby, not-ready input, unavailable worker, invalid output, stale inputs, denied scope, and successful evaluation. Keep output decision-support only.
4. Obtain approval for that change before coding. This guide and an existing generic seam do not authorize new model adoption.

### B. Implement the backend provider

5. Add one provider implementing `AdmissionEngineProvider` in `system/app/AdmissionEngine/Providers/`. Follow sibling provider conventions; keep algorithm-specific evaluation behind this provider or an existing engine port, not in controllers or UI.
6. Define its stable identifier and unique slot. Return an accurate manifest for the requested cycle. A ready-to-run provider with no active calibration/artifact should describe that state as not-ready/standby, not claim readiness.
7. Consume only the standardized `AdmissionInputPayload`; define explicit missing-modality behavior and coverage. Avoid applicant identifiers in the model payload unless a documented algorithm necessity requires them. Bind results to the cycle and exact active calibration/artifact version used.
8. Validate all inputs and outputs, rank/score ranges, list sizes, enums, and provenance. Map worker timeout/error/malformed response into an explicit non-evaluated status. Never silently retry via a different model or fallback algorithm.
9. Ensure the provider and any worker have no domain write path. Read the implementation and dependencies for hidden writes; keep all authoritative changes in existing Actions. Re-check authorization and scope at the query/setup boundaries.
10. Register the provider in `AdmissionEngineRegistry` (and any container composition required by convention). Ensure provider enumeration and slot lookup are deterministic and duplicate identities fail fast.
11. Extend the read-only consultation query to return the provider's independent, typed result in the correct slot and truthful standby/unavailable states. Preserve legacy `no_analysis` / `no_provider` behavior where the existing contract requires it. Do not mutate state from a query.

### C. Add setup and calibration integration

12. Add the provider to the existing Setup dashboard projection through its manifest. A shared studio is preferred when its lifecycle and controls fit; use a provider-specific studio only when the provider has genuinely different configuration semantics. Do not create one-off pages merely to repeat common readiness, version, activation, and history UI.
13. For each setup write, specify a server-owned Action, FormRequest/validation, GF-21 capability and resource/cycle scope, audit event, idempotency/concurrency rule, and versioning/immutability boundary. A UI control cannot grant itself authority.
14. Build calibration controls only for configuration the approved model actually needs. Keep calibration data separate from applicant decision records; publish/freeze content with a stable content hash and activate per authorized cycle where the domain lifecycle requires it.
15. If model artifacts are uploaded, follow the approved private-file/quarantine/checksum/version/verification lifecycle. Validate actual format and manifest, not just filename/extension. Do not activate an unverified artifact. A runtime ping checks availability only and must not imply valid model behavior or calibration.
16. If a synthetic calibration sandbox is approved, label it synthetic, segregate its inputs/results from real applicant records, prevent accidental activation, and test that boundary. The sandbox is optional, not a universal obligation.
17. Project explicit setup states: unconfigured, draft, invalid, verification pending/failed, ready, active, superseded, and runtime degraded as applicable. Show who can act and why without exposing secrets or private artifacts.

### D. Add the consultation card

18. Define an output contract that is attributable and useful as evidence: source/provider identity, version, timestamp, status, input/modality coverage, explanation, and output fields needed by the model-specific visualization.
19. Implement a dedicated presentational Svelte card for a model only when its native visualization differs meaningfully. Pass the typed model result to the card; keep routing, authoritative decisions, mutations, and model calculation out of the card.
20. Render evaluated evidence with the model's faithful native view (for example ranked compatibility bars, a radar profile, or semantic-similarity evidence). Provide a same-meaning accessible text/table/list alternative; charts must not invent business truth through browser-side recomputation.
21. Render standby, not-ready, unavailable, invalid, and unknown states as bounded explanations without findings. Keep model evidence visibly separate and labeled; never put model output into an action form's submitted fields by default.
22. Keep the card read-only, including no links/buttons that imply automatic admission, no auto-selection, and no write action. The counselor's existing separate authorized human workflow remains the only decision path.
23. Respect existing workspace layout, actor-specific projection, responsive behavior, and visibility limits. A Program Head's authorized bounded projection does not confer Guidance consultation authority or reveal other-program outputs.

### E. Prove and hand off

24. Add/update contract tests for provider readiness/status/provenance, cycle/version binding, validation/failure mapping, registry uniqueness, query non-mutation, and no decision/pool/selection writes. Test authorization/scope and every documented setup transition. UI tests should exercise consumer-visible status and output rendering, not component wiring alone.
25. Run scoped tests and smoke the actual setup and consultation paths under Compose. Verify the page visually and with an authorized actor, an unauthorized actor, no active provider, and provider failure. Tests alone do not prove the surface.
26. Update the approved OpenSpec tasks and `HANDOFF.md` with seed credentials, reset/recreate commands, expected starting state, URLs, and evidence. Update the master checkpoint when the feature cut ships. Do not report a model as operational based only on a passing ping or synthetic fixtures.

## 4. Svelte 5 consultation dispatch

Use a code-owned, static registry keyed by the server-projected slot. Do not dynamically import a path, component name, or code from provider data. Components must exist in the bundled allowlist; unknown slots render a safe generic card.

Example for `ApplicantAdmissionSupport.svelte` (adapt imports/fields to the actual result DTO and UI kit):

```svelte
<script>
    import TabFmConsultationCard from '@/Components/admission-support/TabFmConsultationCard.svelte';
    import YuKeeConsultationCard from '@/Components/admission-support/YuKeeConsultationCard.svelte';
    import UnknownEngineCard from '@/Components/admission-support/UnknownEngineCard.svelte';

    // Code-owned allowlist. Never populate this from a manifest or request value.
    const MODEL_COMPONENTS = Object.freeze({
        tabfm_pairwise: TabFmConsultationCard,
        yu_kee: YuKeeConsultationCard,
    });

    function componentForSlot(slot) {
        return MODEL_COMPONENTS[slot] ?? UnknownEngineCard;
    }
</script>

<div class="grid gap-4 xl:grid-cols-2">
    {#each support.models ?? [] as model (model.slot)}
        {@const ModelCard = componentForSlot(model.slot)}
        <ModelCard model={model} />
    {/each}
</div>
```

Svelte 5 accepts a component value in a capitalized component tag; `<svelte:component>` is not needed for this pattern. Each specialized card receives one result object (`model`) and owns only its representation. It branches on explicit result status: evaluated outputs may render their native visualization; standby/unavailable/not-ready/invalid outputs render explanation only. A card must not infer success from missing status or empty arrays.

The unknown card must show the unrecognized slot as escaped text, state that output is unavailable, and render no score/recommendation. It must not guess a component from `provider_id`, `label`, or `manifest`. Keep a server-projected slot with no registered UI safe; log/monitor the integration gap through the existing approved observability path, not a client-side fallback algorithm.

### Missing-slot and fail-closed behavior

- Backend projection owns expected slots and statuses. Return a slot as `standby` / `not_configured` when it is part of the declared consultation contract but has no active provider; do not make the browser manufacture an evaluated card or assume that an omitted slot means standby.
- If the result includes an unknown slot, render the generic unknown card. Do not drop it silently and do not pass it to an untrusted component loader.
- Duplicate slots are a server registry/configuration error and must fail during composition or be rejected before projection; frontend keyed iteration is not a uniqueness policy.
- If the entire analysis property is absent or malformed, show the workspace's explicit no-analysis/unavailable state; do not iterate partial fabricated data.
- Treat provider labels, messages, and output strings as untrusted text. Do not render provider-supplied HTML.
- Keep human decision forms/actions structurally separate from model component props and result objects.

## 5. Setup surface decision guide

Use one setup hub listing provider manifests and cycle readiness. The hub is a catalog/projection, not a generic command surface. Link only to a studio route that the approved change defines and the actor is authorized to access.

Prefer a **shared setup studio** when providers share the same lifecycle (draft → validate → publish/version → activate per cycle → supersede/history) and the variation is mostly schema-driven calibration fields. Prefer a **provider-specific studio** when the artifact format, validation workflow, calibration experiment, or review evidence is materially different. In either case:

- share stable shell/navigation/readiness/history patterns;
- keep provider-specific calibration semantics explicit and typed;
- never let model metadata select arbitrary view modules;
- never add UI controls without an authorized server command;
- avoid a generic plugin framework until at least two real providers prove the shared contract.

A `runtimeStatus: ready` / successful ping means the runtime answered, not that its artifact, calibration, scientific validity, cycle activation, or output correctness has been verified. Model state should distinguish these facts.

## 6. Architectural risks and controls

| Risk | Required control |
|---|---|
| Two surfaces drift in meaning or version | One provider identity and result contract; both surfaces display matching version/readiness provenance. |
| Registry and frontend map silently diverge | Explicit unknown card; contract check that every server-declared slot has known/unknown rendering; unique server slot ownership. |
| One mega-provider accumulates algorithms | One provider per named algorithm/model and independent slot/output; share only stable DTOs and infrastructure. |
| Setup becomes a generic untyped plugin framework | Add only evidenced common lifecycle; provider-owned typed calibration schemas; no arbitrary code/config execution. |
| A ping or loaded file is mistaken for scientific validity | Separate transport health, artifact verification, calibration readiness, cycle activation, and evaluated status. |
| User-controlled metadata selects executable UI | Static source-controlled Svelte allowlist; server sends data only. |
| Provider begins to mutate authoritative state | Read-only provider/query boundary; Actions remain sole transition owners; tests assert domain state unchanged. |
| Scores are blended or appear authoritative | One card per provider/slot, explicit advisory labeling and provenance, no aggregate, human workflow remains separate. |
| Missing data is interpreted as zero or negative evidence | Explicit null/coverage policy, honest not-ready state, no hidden imputation without approved model contract. |
| Sensitive applicant data crosses to an external worker | Approved minimal payload, isolated worker, bounded transport, scoped authorization, no write credentials, documented retention. |
| Provider error blocks ordinary consultation | Explicit degraded/no-analysis states and usable manual workflow; no silent fallback to a different model. |

## 7. Definition of ready for a provider extension

A provider extension is ready only when all are true:

- an approved OpenSpec and trace cover the provider and both surfaces;
- approved algorithm/artifact and input/output semantics are known;
- provider identity/slot are unique and registry-resolvable;
- evaluation is cycle/version-bound, validated, attributable, and non-mutating;
- setup commands are authorized, audited, concurrency/idempotency safe, and artifact/calibration states truthful;
- consultation renders evaluated and failure states through a static component allowlist with safe unknown handling;
- models remain independent evidence and human decisions remain authoritative;
- targeted tests and actual Compose/browser smoke evidence cover both setup and consultation;
- developer handoff provides reproducible seed/reset instructions and human-clickable URLs.
