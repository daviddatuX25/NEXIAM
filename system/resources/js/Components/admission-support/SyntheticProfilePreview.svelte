<script>
  import { onDestroy, untrack } from "svelte";
  import { syntheticEducationScenarioLabel, syntheticIssueLabel } from "../../lib/syntheticProfileGeneration";
  import { CMI_APTITUDES } from "@/lib/cmiAptitudes";

  let {
    revision,
    sourceVersion = null,
    disabled = false,
    sourceDirty = false,
    fetchPreview,
    onAdd,
    existingCandidateIds = [],
    initialState = null,
    onstatechange = () => {},
  } = $props();

  const metrics = [{ key: "gwa", label: "GWA" }, ...CMI_APTITUDES];
  const categories = [
    { key: "highly", label: "Very strong alignment" },
    { key: "good", label: "Strong alignment" },
    { key: "less", label: "Moderate alignment" },
    { key: "not", label: "Low alignment" },
  ];
  const clone = (value) => JSON.parse(JSON.stringify(value));
  const restored = untrack(() => initialState);
  let open = $state(Boolean(restored?.open));
  let pathway = $state(restored?.pathway ?? "unknown");
  let includeEducation = $state(Boolean(restored?.includeEducation));
  let mixedPatterns = $state(clone(restored?.mixedPatterns ?? []));
  let preview = $state(restored?.preview ?? null);
  let previewFingerprint = $state(restored?.previewFingerprint ?? null);
  let selectedIds = $state(new Set(restored?.selectedIds ?? []));
  let loading = $state(false);
  let error = $state(null);
  let expandedId = $state(null);
  let requestNumber = 0;
  let controller = null;
  let disposed = false;
  let accessDenied = $state(false);

  const effectiveEducation = $derived(pathway === "new" || pathway === "transferee");
  const effectiveIncludeEducation = $derived(effectiveEducation && includeEducation);
  const requestSettings = $derived({
    pathway,
    include_synthetic_education: effectiveIncludeEducation,
    mixed_patterns: mixedPatterns.map((pattern) => ({
      ...(pattern.name?.trim() ? { name: pattern.name.trim() } : {}),
      categories: { ...pattern.categories },
      education_category: effectiveIncludeEducation && pattern.education_category ? pattern.education_category : null,
    })),
  });
  const fingerprint = $derived(JSON.stringify({ revision, settings: requestSettings }));
  const stale = $derived(Boolean(preview && (sourceDirty || previewFingerprint !== fingerprint)));
  const candidates = $derived(preview?.candidates ?? []);
  const chosen = $derived(candidates.filter((candidate) => selectedIds.has(candidate.candidate_id)));
  const existingCandidateIdSet = $derived(new Set(existingCandidateIds));
  const addable = $derived(chosen.filter((candidate) => candidate.can_add && !existingCandidateIdSet.has(candidate.candidate_id)));
  const mixedErrors = $derived(mixedPatterns.flatMap((pattern, index) => {
    const values = metrics.map(({ key }) => pattern.categories?.[key]);
    if (values.some((value) => !value)) return [`Mixed pattern ${index + 1}: choose an alignment for all seven measures.`];
    if (new Set(values).size < 2) return [`Mixed pattern ${index + 1}: use at least two different alignments.`];
    return [];
  }));

  function snapshot() {
    if (disposed) return;
    untrack(() => onstatechange({
      state: {
        open, pathway, includeEducation, mixedPatterns: clone(mixedPatterns),
        preview: preview ? clone(preview) : null, previewFingerprint, selectedIds: [...selectedIds],
      },
    }));
  }

  function stopRequest() {
    requestNumber += 1;
    controller?.abort();
    controller = null;
    loading = false;
  }

  function invalidate() {
    stopRequest();
    selectedIds = new Set();
    error = null;
    snapshot();
  }

  function changeSetting(callback) {
    callback();
    invalidate();
  }

  function addMixed() {
    if (mixedPatterns.length >= 32) return;
    const categoryMap = Object.fromEntries(metrics.map(({ key }) => [key, ""]));
    mixedPatterns = [...mixedPatterns, { name: "", categories: categoryMap, education_category: "" }];
    invalidate();
  }

  function removeMixed(index) {
    mixedPatterns = mixedPatterns.filter((_, itemIndex) => itemIndex !== index);
    invalidate();
  }

  function holdAfterDenied() {
    accessDenied = true;
    stopRequest();
    preview = null;
    previewFingerprint = null;
    selectedIds = new Set();
    error = "Access changed or expired. Preview was cleared. Recheck access before trying again.";
    snapshot();
  }

  async function runPreview() {
    if (disabled || accessDenied || sourceDirty || mixedErrors.length > 0 || loading || typeof fetchPreview !== "function") return;
    const currentRequest = ++requestNumber;
    controller?.abort();
    controller = new AbortController();
    const signal = controller.signal;
    const settings = clone(requestSettings);
    const revisionAtRequest = revision;
    const requestFingerprint = JSON.stringify({ revision: revisionAtRequest, settings });
    loading = true;
    error = null;
    selectedIds = new Set();
    try {
      const result = await fetchPreview({ source_revision_identity: revisionAtRequest, settings }, signal);
      if (disposed || accessDenied || currentRequest !== requestNumber || signal.aborted) return;
      if (sourceDirty || revision !== revisionAtRequest || fingerprint !== requestFingerprint) return;
      preview = result;
      previewFingerprint = requestFingerprint;
      expandedId = null;
      snapshot();
    } catch (cause) {
      if (disposed || currentRequest !== requestNumber || signal.aborted) return;
      const status = cause?.status ?? cause?.response?.status ?? cause?.response?.statusCode;
      if ([401, 403, 419].includes(Number(status))) {
        holdAfterDenied();
      } else {
        error = cause?.message ?? "Preview could not be loaded.";
      }
    } finally {
      if (!disposed && currentRequest === requestNumber) loading = false;
    }
  }

  function toggleCandidate(candidate) {
    if (accessDenied || stale || disabled || !candidate.can_add || existingCandidateIdSet.has(candidate.candidate_id)) return;
    const next = new Set(selectedIds);
    if (next.has(candidate.candidate_id)) next.delete(candidate.candidate_id);
    else next.add(candidate.candidate_id);
    selectedIds = next;
    snapshot();
  }

  function addSelected() {
    if (accessDenied || stale || disabled || !preview || addable.length === 0) return;
    const candidateIds = addable.map(({ candidate_id }) => candidate_id);
    if (onAdd({ preview: clone(preview), candidateIds }) === true) {
      selectedIds = new Set([...selectedIds].filter((id) => !candidateIds.includes(id)));
      open = false;
      snapshot();
    }
  }

  function closePreview() {
    open = false;
    snapshot();
  }

  function discard() {
    invalidate();
    preview = null;
    previewFingerprint = null;
    expandedId = null;
    snapshot();
  }

  function sourceChanged() {
    stopRequest();
  }


  $effect(() => {
    revision;
    sourceDirty;
    if (sourceDirty || (preview && previewFingerprint !== fingerprint)) sourceChanged();
  });

  onDestroy(() => {
    disposed = true;
    stopRequest();
  });
</script>

<section class="min-w-0 space-y-3" aria-label="Synthetic profile preview">
  {#if !open}
    <button type="button" class="min-h-11 rounded-md border border-border bg-background px-4 py-2 text-sm font-medium text-foreground" disabled={disabled || accessDenied} onclick={() => { open = true; snapshot(); }}>Generate demo profiles</button>
  {:else}
    <header class="flex flex-wrap items-start justify-between gap-3">
      <div><h3 class="font-semibold text-foreground">Draft profile generator</h3><p class="mt-1 text-sm text-muted-foreground">Creates hypothetical profiles and unreviewed proposed targets, not model predictions or applicant CMI.</p></div>
      <div class="flex gap-2"><button type="button" class="min-h-11 rounded-md border border-border px-3 text-sm" onclick={discard}>Discard preview</button><button type="button" class="min-h-11 rounded-md border border-border px-3 text-sm" onclick={closePreview}>Back to profiles</button></div>
    </header>
    <div class="mt-4 grid gap-3 sm:grid-cols-2">
      <label class="space-y-1 text-sm"><span class="font-medium">Fictional education pathway</span><select class="min-h-11 w-full rounded-md border border-input bg-background px-3" value={pathway} onchange={(event) => changeSetting(() => pathway = event.currentTarget.value)}><option value="new">New</option><option value="transferee">Transferee</option><option value="als">ALS</option><option value="unknown">Unknown</option></select></label>
      <label class="flex min-h-[44px] items-center gap-2 text-sm"><input type="checkbox" checked={effectiveIncludeEducation} disabled={!effectiveEducation} onchange={(event) => changeSetting(() => includeEducation = event.currentTarget.checked)} />Include fictional education scenario</label>
    </div>
    {#if !effectiveEducation}<p class="mt-2 text-sm text-muted-foreground">{pathway === "als" ? "Education is not applicable to ALS; proposed targets stay unavailable." : "Education is unknown; proposed targets stay unavailable."}</p>{/if}
    <div class="mt-4 space-y-3">
      <div class="flex items-center justify-between gap-2"><h4 class="text-sm font-semibold">Optional mixed patterns ({mixedPatterns.length}/32)</h4><button type="button" class="min-h-11 rounded-md border border-border px-3 text-sm" disabled={mixedPatterns.length >= 32} onclick={addMixed}>Add mixed pattern</button></div>
      {#each mixedPatterns as pattern, index (index)}
        <fieldset class="rounded-md border border-border p-3"><legend class="px-1 text-sm">Mixed pattern {index + 1}</legend>
          <label class="block text-sm">Pattern name <input class="min-h-11 w-full rounded border border-input bg-background px-2" value={pattern.name} oninput={(event) => changeSetting(() => mixedPatterns[index] = { ...pattern, name: event.currentTarget.value })} /></label>
          <div class="mt-2 grid gap-2 sm:grid-cols-2">{#each metrics as metric (metric.key)}<label class="text-sm">{metric.label}<select class="min-h-11 w-full rounded border border-input bg-background px-2" value={pattern.categories[metric.key]} onchange={(event) => changeSetting(() => mixedPatterns[index] = { ...pattern, categories: { ...pattern.categories, [metric.key]: event.currentTarget.value } })}><option value="">Choose alignment</option>{#each categories as category}<option value={category.key}>{category.label}</option>{/each}</select></label>{/each}</div>
          <div class="mt-2 flex items-center justify-between"><label class="text-sm">Fictional education category <select class="min-h-11 rounded border border-input bg-background px-2" value={pattern.education_category} disabled={!effectiveIncludeEducation} onchange={(event) => changeSetting(() => mixedPatterns[index] = { ...pattern, education_category: event.currentTarget.value })}><option value="">Not specified</option>{#each categories as category}<option value={category.key}>{category.label}</option>{/each}</select></label><button type="button" class="min-h-11 px-3 text-sm text-destructive" onclick={() => removeMixed(index)}>Remove</button></div>
        </fieldset>
      {/each}
      {#if mixedErrors.length}<ul class="list-inside list-disc text-sm text-foreground" role="alert">{#each mixedErrors as message}<li>{message}</li>{/each}</ul>{/if}
    </div>
    {#if sourceDirty}<p class="mt-3 rounded border border-amber-500/40 bg-amber-500/5 p-3 text-sm text-foreground" role="status">Source draft has unsaved changes. Save or discard it before previewing.</p>{/if}
    {#if stale}<p class="mt-3 rounded border border-amber-500/40 bg-amber-500/5 p-3 text-sm text-foreground" role="status">Preview is stale: source or settings changed. Review a fresh preview before selecting or adding.</p>{/if}
    {#if accessDenied}<p class="mt-3 rounded border border-destructive/40 bg-destructive/5 p-3 text-sm text-destructive" role="alert">{error}</p>{/if}
    <button type="button" class="mt-4 min-h-11 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground" disabled={disabled || accessDenied || sourceDirty || mixedErrors.length > 0 || loading} onclick={runPreview}>{loading ? "Loading preview…" : "Preview demo profiles"}</button>
    {#if error && !accessDenied}<p role="alert" class="mt-3 text-sm text-destructive">{error}</p>{/if}
    {#if preview && !stale && !accessDenied}
      <p class="mt-3 text-xs text-muted-foreground">{sourceVersion !== null ? `Saved revision ${sourceVersion}` : "Pinned saved source"}; {candidates.length} deterministic proposals (12 + 3 per mixed pattern). Preview does not change the draft.</p>
      <ul class="mt-3 space-y-2" aria-label="Preview candidates">{#each candidates as candidate (candidate.candidate_id)}
        {@const blocked = !candidate.can_add || existingCandidateIdSet.has(candidate.candidate_id)}
        {@const anchorLabel = candidate.generation?.anchor === "lower" ? "Lower" : candidate.generation?.anchor === "upper" ? "Upper" : "Midpoint"}
        <li class="rounded-md border border-border/70 p-3">
          <div class="flex flex-wrap items-center gap-3">
            <label class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center"><input type="checkbox" aria-label={`Select ${candidate.name}`} checked={selectedIds.has(candidate.candidate_id)} disabled={blocked || disabled || accessDenied} onchange={() => toggleCandidate(candidate)} /></label>
            <div class="min-w-0 flex-1"><p class="truncate text-sm font-medium">{candidate.name}</p><p class="text-xs text-muted-foreground">{anchorLabel} · proposed y: {candidate.target_y === null ? "Unavailable" : candidate.target_y}</p></div>
            <button type="button" class="min-h-11 px-2 text-sm underline" onclick={() => expandedId = expandedId === candidate.candidate_id ? null : candidate.candidate_id}>{expandedId === candidate.candidate_id ? "Hide details" : "Inspect details"}</button>
          </div>
          {#if blocked}<p class="mt-2 text-sm text-foreground">{candidate.can_add ? "This candidate is already in the draft." : "Cannot add: a value is missing, non-finite or outside supported numerical precision."}</p>{/if}
          {#if candidate.generation?.issues?.length}<ul class="mt-2 list-inside list-disc text-sm text-foreground">{#each candidate.generation.issues as issue}<li>{syntheticIssueLabel(issue)}</li>{/each}</ul>{/if}
          {#if expandedId === candidate.candidate_id}
            <dl class="mt-3 grid grid-cols-2 gap-2 border-t border-border pt-3 sm:grid-cols-4">
              {#each metrics as metric (metric.key)}<div><dt class="text-xs text-muted-foreground">{metric.label}</dt><dd class="text-sm">{candidate.display_values?.[metric.key] ?? (candidate.values?.[metric.key] === null || candidate.values?.[metric.key] === undefined ? "—" : candidate.values[metric.key])}</dd></div>{/each}
              <div><dt class="text-xs text-muted-foreground">Rule identity</dt><dd class="text-sm">{candidate.generation?.generator_identity ?? "synthetic-quarter-v1"}</dd></div>
              <div><dt class="text-xs text-muted-foreground">Anchor</dt><dd class="text-sm">{anchorLabel}</dd></div>
              <div class="sm:col-span-2"><dt class="text-xs text-muted-foreground">Education scenario</dt><dd class="text-sm">{syntheticEducationScenarioLabel(candidate.generation?.education_scenario)}</dd></div>
              <div><dt class="text-xs text-muted-foreground">Proposed target</dt><dd class="text-sm">{candidate.target_y === null ? "Unavailable" : candidate.target_y}</dd></div>
              <div class="sm:col-span-2"><dt class="text-xs text-muted-foreground">Source revision identity</dt><dd class="break-all text-xs">{candidate.generation?.source_revision_identity ?? "Pinned preview"}</dd></div>
              <div class="sm:col-span-2"><dt class="text-xs text-muted-foreground">Source content SHA-256</dt><dd class="break-all text-xs">{candidate.generation?.source_content_sha256 ?? preview.source?.content_sha256 ?? "Unavailable"}</dd></div>
            </dl>
          {/if}
        </li>
      {/each}</ul>
      <button type="button" class="mt-4 min-h-11 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground" disabled={disabled || accessDenied || stale || addable.length === 0} onclick={addSelected}>Add selected to draft ({addable.length})</button>
    {/if}
  {/if}
</section>
