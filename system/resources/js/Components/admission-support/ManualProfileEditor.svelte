<script>
  import { untrack } from "svelte";
  import { syntheticEducationScenarioLabel, syntheticIssueList, syntheticProfileOrigin, sameReadonlyGeneration } from "../../lib/syntheticProfileGeneration";
  import { syntheticContextSelection, sameSyntheticSelection, withSyntheticSelection, syntheticSelectionLabel, SYNTHETIC_EDUCATION_CATEGORIES } from "../../lib/syntheticCmi";
  import { CMI_APTITUDES } from "@/lib/cmiAptitudes";
  let {
    content,
    disabled = false,
    onChange = () => {},
    readOnly = false,
    syntheticCmiEnabled = false,
    idPrefix = "manual-profiles",
    onstatechange = () => {},
    initialState = null,
  } = $props();

  const metrics = [{ key: "gwa", label: "GWA" }, ...CMI_APTITUDES];
  const metricKeys = metrics.map(({ key }) => key);
  const nameCollator = new Intl.Collator(undefined, { sensitivity: "base" });
  const emptyForm = () => ({
    name: "",
    target_y: "",
    include_context: false,
    context_pathway: "unknown",
    context_category: "",
    ...Object.fromEntries(metrics.map(({ key }) => [key, ""])),
  });
  const clone = (value) => JSON.parse(JSON.stringify(value));
  const restoredState = untrack(() => initialState);
  let selectedId = $state(restoredState?.selectedId ?? null);
  let form = $state({ ...emptyForm(), ...(restoredState?.form ?? {}) });
  let baseline = $state(restoredState?.baseline ?? null);
  let baselineContext = $state(restoredState?.baselineContext ?? null);
  let formProfileId = $state(restoredState?.formProfileId ?? null);
  let dirty = $state(Boolean(restoredState?.dirty));
  let formOpen = $state(Boolean(restoredState?.formOpen));
  let search = $state(restoredState?.search ?? "");
  let originFilter = $state(restoredState?.originFilter ?? "all");
  let order = $state(restoredState?.order ?? "name-asc");
  let pendingRemove = $state(restoredState?.pendingRemove ?? null);
  let errors = $state([]);
  let profiles = $derived(
    content?.profiles &&
      typeof content.profiles === "object" &&
      !Array.isArray(content.profiles)
      ? content.profiles
      : {},
  );
  let entries = $derived.by(() => {
    const normalizedSearch = search.trim().toLowerCase();
    const filtered = Object.entries(profiles).filter(([id, profile]) => {
      const origin = syntheticProfileOrigin(profile ?? {}, metricKeys);
      const matchesSearch =
        `${profile?.name ?? ""} ${id} ${origin}`
          .toLowerCase()
          .includes(normalizedSearch);
      const matchesOrigin =
        originFilter === "all" ||
        (originFilter === "manual" && origin === "Manual") ||
        (originFilter === "generated" && origin === "Generated") ||
        (originFilter === "customized" && origin === "Generated + customized");
      return matchesSearch && matchesOrigin;
    });
    const direction = order === "name-desc" ? -1 : 1;
    return filtered.sort(([leftId, left], [rightId, right]) => {
      const byName = nameCollator.compare(left?.name ?? "", right?.name ?? "");
      return byName === 0
        ? leftId.localeCompare(rightId)
        : byName * direction;
    });
  });
  let selected = $derived(selectedId ? profiles[selectedId] ?? null : null);
  let isReadOnly = $derived(readOnly || disabled);
  let conflict = $derived(
    Boolean(
      formProfileId &&
      formOpen &&
      baseline &&
      (!sameProfile(profiles[formProfileId] ?? null, baseline)
        || !sameSyntheticSelection(syntheticContextSelection(content, formProfileId), baselineContext)),
    ),
  );

  function formFrom(profile, id) {
    const selection = syntheticContextSelection(content, id);
    return {
      name: profile?.name ?? "",
      include_context: selection !== null,
      context_pathway: selection?.pathway ?? "unknown",
      context_category: selection?.category ?? "",
      target_y:
        profile?.target_y === null || profile?.target_y === undefined
          ? ""
          : String(profile.target_y),
      ...Object.fromEntries(
        metrics.map(({ key }) => [
          key,
          profile?.values?.[key] === null ||
          profile?.values?.[key] === undefined
            ? ""
            : String(profile.values[key]),
        ]),
      ),
    };
  }

  function sameProfile(left, right) {
    if (
      !left ||
      !right ||
      (left.name ?? null) !== (right.name ?? null) ||
      (left.target_y ?? null) !== (right.target_y ?? null)
    )
      return false;
    return metrics.every(
      ({ key }) => left.values?.[key] === right.values?.[key],
    ) && sameReadonlyGeneration(left.generation ?? null, right.generation ?? null);
  }
  function snapshot() {
    untrack(() =>
      onstatechange({
        dirty,
        state: {
          selectedId,
          form: { ...form },
          baseline: baseline ? clone(baseline) : null,
          baselineContext: baselineContext ? clone(baselineContext) : null,
          formProfileId,
          dirty,
          formOpen,
          search,
          originFilter,
          order,
          pendingRemove,
        },
      }),
    );
  }

  function markDirty() {
    dirty = true;
    errors = [];
    snapshot();
  }

  function selectProfile(id) {
    if (dirty) return;
    selectedId = id;
    pendingRemove = null;
    formProfileId = null;
    formOpen = false;
    form = emptyForm();
    baseline = null;
    baselineContext = null;
    snapshot();
  }

  function startNew() {
    if (isReadOnly || dirty) return;
    selectedId = null;
    formOpen = true;
    formProfileId = null;
    form = emptyForm();
    baseline = null;
    baselineContext = null;
    dirty = false;
    pendingRemove = null;
    errors = [];
    snapshot();
  }

  function editSelected() {
    if (isReadOnly || dirty || !selected) return;
    formOpen = true;
    formProfileId = selectedId;
    baseline = clone(selected);
    baselineContext = syntheticContextSelection(content, selectedId);
    form = formFrom(selected, selectedId);
    dirty = false;
    errors = [];
    snapshot();
  }

  function updateField(key, value) {
    form[key] = value;
    markDirty();
  }

  function numeric(raw, label, required, outputErrors) {
    if (raw === "") {
      if (required) outputErrors.push(`${label} is required.`);
      return null;
    }
    const value = Number(raw);
    if (!Number.isFinite(value))
      outputErrors.push(`${label} must be a finite number.`);
    return value;
  }

  function saveProfile() {
    if (isReadOnly || !formOpen || conflict) return;
    const nextErrors = [];
    const name = form.name.trim();
    if (name.length > 255)
      nextErrors.push("Name must be 255 characters or fewer.");
    const values = Object.fromEntries(
      metrics.map(({ key, label }) => [
        key,
        numeric(form[key], label, true, nextErrors),
      ]),
    );
    const targetY = numeric(form.target_y, "Draft target", false, nextErrors);
    const contextSelection = form.include_context ? {
      pathway: form.context_pathway,
      category: ["new", "transferee"].includes(form.context_pathway) ? (form.context_category || null) : null,
    } : null;
    if (contextSelection && !syntheticCmiEnabled
      && !sameSyntheticSelection(contextSelection, syntheticContextSelection(content, formProfileId))) {
      nextErrors.push("New synthetic context selections are disabled. Keep the saved selection or remove it.");
    }
    if (nextErrors.length) {
      errors = nextErrors;
      return;
    }
    const id = formProfileId ?? crypto.randomUUID().toLowerCase();
    const profile = { ...(formProfileId ? profiles[formProfileId] : {}), values };
    if (name !== "") profile.name = name;
    else delete profile.name;
    if (form.target_y !== "") profile.target_y = targetY;
    else delete profile.target_y;
    onChange(withSyntheticSelection({ ...content, profiles: { ...profiles, [id]: profile } }, id, contextSelection));
    selectedId = id;
    formProfileId = id;
    baseline = clone(profile);
    baselineContext = contextSelection ? clone(contextSelection) : null;
    dirty = false;
    errors = [];
    formOpen = false;
    snapshot();
  }

  function cancelForm() {
    if (isReadOnly) return;
    dirty = false;
    errors = [];
    formProfileId = null;
    baseline = null;
    baselineContext = null;
    form = emptyForm();
    formOpen = false;
    snapshot();
  }

  function confirmRemove() {
    if (isReadOnly || dirty || !pendingRemove || !profiles[pendingRemove])
      return;
    const { [pendingRemove]: removed, ...remaining } = profiles;
    onChange(withSyntheticSelection({ ...content, profiles: remaining }, pendingRemove, null));
    if (selectedId === pendingRemove) selectedId = null;
    if (formProfileId === pendingRemove) {
      formProfileId = null;
      baseline = null;
      baselineContext = null;
      form = emptyForm();
      dirty = false;
      formOpen = false;
    }
    pendingRemove = null;
    snapshot();
  }
</script>

<section class="min-w-0 space-y-4" aria-label="Manual profiles">
  <header class="flex flex-wrap items-center justify-between gap-3">
    <h2 class="text-base font-semibold text-foreground">Profiles · Unreviewed draft</h2>
    <details class="text-sm text-muted-foreground">
      <summary class="min-h-11 cursor-pointer py-2 font-medium text-foreground">About draft profiles</summary>
      <p class="max-w-prose pb-2">{syntheticCmiEnabled || content?.synthetic_context ? "Synthetic selections use a 0–1 software target, not an academically validated target." : "Draft targets have no approved scale or meaning and are not CMI."}</p>
    </details>
    {#if !isReadOnly}<button
        type="button"
        disabled={dirty}
        class="min-h-11 rounded-md border border-border bg-background px-4 py-2 text-sm font-medium text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
        onclick={startNew}>Add profile</button
      >{/if}
  </header>
  {#if Object.keys(profiles).length > 0}
    <div class="grid min-w-0 grid-cols-2 gap-2 sm:grid-cols-[minmax(0,1fr)_auto_auto]">
      <label class="col-span-2 block min-w-0 space-y-1 text-sm sm:col-span-1" for={`${idPrefix}-search`}
        ><span class="font-medium text-foreground">Search profiles</span><input
          id={`${idPrefix}-search`}
          class="min-h-11 w-full min-w-0 rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
          type="search"
          value={search}
          oninput={(event) => {
            search = event.currentTarget.value;
            snapshot();
          }}
        /></label
      >
      <label class="block space-y-1 text-sm" for={`${idPrefix}-origin`}
        ><span class="font-medium text-foreground">Origin</span><select
          id={`${idPrefix}-origin`}
          class="min-h-11 w-full rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
          value={originFilter}
          onchange={(event) => {
            originFilter = event.currentTarget.value;
            snapshot();
          }}
        >
          <option value="all">All origins</option>
          <option value="manual">Manual</option>
          <option value="generated">Generated</option>
          <option value="customized">Customized</option>
        </select></label
      >
      <label class="block space-y-1 text-sm" for={`${idPrefix}-order`}
        ><span class="font-medium text-foreground">Order</span><select
          id={`${idPrefix}-order`}
          class="min-h-11 w-full rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
          value={order}
          onchange={(event) => {
            order = event.currentTarget.value;
            snapshot();
          }}
        >
          <option value="name-asc">Name A–Z</option>
          <option value="name-desc">Name Z–A</option>
        </select></label
      >
    </div>
  {/if}
  <div
    class={`grid min-w-0 grid-cols-1 gap-4 ${entries.length > 0 && (selected || formOpen) ? "lg:grid-cols-[minmax(12rem,0.8fr)_minmax(0,2fr)]" : ""}`}
  >
    {#if Object.keys(profiles).length > 0 || !formOpen}
      <div class="min-w-0 space-y-2" aria-label="Profile list">
        {#if entries.length === 0}<p
            class="rounded-lg border border-border/70 bg-card p-4 text-sm text-muted-foreground"
          >
            {Object.keys(profiles).length > 0 ? "No profiles match the current filters." : "No profiles saved in this draft."}
          </p>{/if}
        {#each entries as [id, profile] (id)}
          {@const originLabel = syntheticProfileOrigin(profile, metricKeys)}
          <div
            class="flex min-w-0 items-center gap-2 border-b border-border/70 py-1.5"
          >
            <button
              type="button"
              disabled={dirty}
              class="min-h-11 min-w-0 flex-1 rounded-md px-3 py-2 text-left text-sm text-foreground hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
              aria-label={`Open profile ${profile.name || "Unnamed profile"} (${id})`}
              aria-pressed={selectedId === id}
              onclick={() => selectProfile(id)}
              ><span class="flex min-w-0 items-center gap-2">
                <span
                  aria-hidden="true"
                  class="grid size-8 shrink-0 place-items-center rounded-full bg-muted text-xs font-semibold text-muted-foreground"
                  >{(profile.name || "Unnamed profile")
                    .trim()
                    .split(/\s+/)
                    .slice(0, 2)
                    .map((part) => part[0] ?? "")
                    .join("")
                    .toUpperCase()}</span
                ><span class="block min-w-0 truncate font-medium"
                  >{profile.name || "Unnamed profile"}</span
                ></span
              ><span class="block text-xs text-muted-foreground">{originLabel} · Unreviewed{profile.generation ? " · Synthetic" : ""}</span></button
            >
            {#if !isReadOnly}<button
                type="button"
                disabled={dirty}
                class="min-h-11 rounded-md px-3 text-sm text-destructive focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                aria-label={`Remove ${profile.name || id}`}
                onclick={() => {
                  if (!dirty) {
                    pendingRemove = id;
                    snapshot();
                  }
                }}>Remove</button
              >{/if}
          </div>
        {/each}
      </div>
    {/if}
    {#if selected || formOpen}<div
        class="min-w-0 rounded-xl border border-border/70 bg-card p-4"
      >
        {#if selected && !formOpen}
          {@const profileOrigin = syntheticProfileOrigin(selected, metricKeys)}
          <h3 class="mb-1 text-sm font-semibold text-foreground">
            {selected.name || "Unnamed profile"}
          </h3>
          <p class="mb-3 break-all text-xs text-muted-foreground">
            Profile ID: {selectedId}
          </p>
          <dl class="grid gap-2 sm:grid-cols-2">
            {#each metrics as metric (metric.key)}<div>
                <dt class="text-xs text-muted-foreground">{metric.label}</dt>
                <dd class="text-sm text-foreground">
                  {selected.values?.[metric.key]}
                </dd>
              </div>{/each}
          </dl>
          {#if selected.target_y !== undefined}
            <p class="mt-3 text-sm text-foreground">Draft target: {selected.target_y === null ? "Unavailable" : selected.target_y}</p>
          {/if}
          <p class="mt-3 text-sm font-medium text-foreground">{profileOrigin} · Unreviewed{selected.generation ? " · Synthetic" : ""}</p>
          {#if syntheticCmiEnabled || content?.synthetic_context}
            <p class="mt-3 text-sm text-foreground">{syntheticContextSelection(content, selectedId) ? "Included in synthetic model context" : "Not included in synthetic model context"}</p>
            {#if syntheticContextSelection(content, selectedId)}<p class="mt-1 text-sm text-muted-foreground">{syntheticSelectionLabel(syntheticContextSelection(content, selectedId))} · Fictional scenario</p>{/if}
          {/if}
          {#if selected.generation}
            <details class="mt-3 rounded-md border border-border/70 p-3">
              <summary class="flex min-h-11 cursor-pointer items-center text-sm font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">Read-only generation provenance</summary>
              <dl class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                <div><dt class="text-xs text-muted-foreground">Rule identity</dt><dd>{selected.generation.generator_identity}</dd></div>
                <div><dt class="text-xs text-muted-foreground">Anchor</dt><dd>{selected.generation.anchor === "lower" ? "Lower" : selected.generation.anchor === "upper" ? "Upper" : "Midpoint"}</dd></div>
                <div><dt class="text-xs text-muted-foreground">Education scenario</dt><dd>{syntheticEducationScenarioLabel(selected.generation.education_scenario)}</dd></div>
                <div><dt class="text-xs text-muted-foreground">Original name</dt><dd>{selected.generation.original_name || "Unnamed profile"}</dd></div>
                <div><dt class="text-xs text-muted-foreground">Original proposed y</dt><dd>{selected.generation.proposed_y === null ? "Unavailable" : selected.generation.proposed_y}</dd></div>
                <div class="sm:col-span-2"><dt class="text-xs text-muted-foreground">Source revision</dt><dd class="break-all">{selected.generation.source_revision_identity}</dd></div>
                <div class="sm:col-span-2"><dt class="text-xs text-muted-foreground">Source content SHA-256</dt><dd class="break-all">{selected.generation.source_content_sha256}</dd></div>
              </dl>
              <div class="mt-3 grid gap-2 sm:grid-cols-2"><h4 class="text-xs font-semibold sm:col-span-2">Original values</h4>{#each metrics as metric (metric.key)}<p class="text-sm">{metric.label}: {selected.generation.original_values?.[metric.key] === null || selected.generation.original_values?.[metric.key] === undefined ? "—" : selected.generation.original_values[metric.key]}</p>{/each}</div>
              {#if selected.generation.issues?.length}<ul class="mt-3 list-inside list-disc text-sm text-foreground">{#each syntheticIssueList(selected.generation.issues) as issue}<li>{issue}</li>{/each}</ul>{/if}
            </details>
          {/if}
          {#if !isReadOnly}<button
              type="button"
              disabled={dirty}
              class="mt-4 min-h-11 rounded-md border border-border bg-background px-4 py-2 text-sm font-medium text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
              onclick={editSelected}>Edit profile</button
            >{/if}
        {/if}
        {#if !isReadOnly && formOpen}
          <form
            class="space-y-4"
            onsubmit={(event) => {
              event.preventDefault();
              saveProfile();
            }}
            aria-label="Profile draft form"
          >
            <h3 class="text-sm font-semibold text-foreground">
              {formProfileId ? "Edit profile" : "New profile"}
            </h3>
            {#if conflict}<p
                role="alert"
                class="rounded-md border border-destructive/40 bg-destructive/5 p-3 text-sm text-destructive"
              >
                This saved profile changed elsewhere. Your local form is
                preserved; cancel and reopen the current saved profile before
                editing.
              </p>{/if}
            <label class="block space-y-1 text-sm" for={`${idPrefix}-name`}
              ><span class="font-medium text-foreground">Optional name</span
              ><input
                id={`${idPrefix}-name`}
                maxlength="255"
                class="min-h-11 w-full rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                value={form.name}
                oninput={(event) =>
                  updateField("name", event.currentTarget.value)}
              /></label
            >
            <div class="grid gap-3 sm:grid-cols-2">
              {#each metrics as metric (metric.key)}<label
                  class="block min-w-0 space-y-1 text-sm"
                  for={`${idPrefix}-${metric.key}`}
                  ><span class="font-medium text-foreground"
                    >{metric.label}</span
                  ><input
                    id={`${idPrefix}-${metric.key}`}
                    type="number"
                    step="any"
                    class="min-h-11 w-full rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    value={form[metric.key]}
                    oninput={(event) =>
                      updateField(metric.key, event.currentTarget.value)}
                  /></label
                >{/each}
            </div>
            <label class="block space-y-1 text-sm" for={`${idPrefix}-target`}
              ><span class="font-medium text-foreground"
                >Optional draft target</span
              ><input
                id={`${idPrefix}-target`}
                type="number"
                step="any"
                class="min-h-11 w-full rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                value={form.target_y}
                oninput={(event) =>
                  updateField("target_y", event.currentTarget.value)}
              /></label
            >
            {#if syntheticCmiEnabled || content?.synthetic_context}
              <fieldset class="space-y-3 border-t border-border pt-4">
                <legend class="pt-4 text-sm font-semibold text-foreground">Synthetic model context</legend>
                <label class="flex min-h-[44px] cursor-pointer items-center gap-3 text-sm" for={`${idPrefix}-context`}>
                  <input id={`${idPrefix}-context`} type="checkbox" class="size-4 accent-primary"
                    checked={form.include_context}
                    disabled={!syntheticCmiEnabled && !syntheticContextSelection(content, formProfileId)}
                    onchange={(event) => updateField("include_context", event.currentTarget.checked)} />
                  Include in synthetic model context
                </label>
                <p class="text-sm text-muted-foreground">Fictional software proof only. Inclusion is not academic review. Unknown education or an unset/out-of-range target holds CMI.</p>
                {#if form.include_context}
                  <div class="grid gap-3 sm:grid-cols-2">
                    <label class="block space-y-1 text-sm" for={`${idPrefix}-context-pathway`}>
                      <span class="font-medium text-foreground">Fictional education pathway</span>
                      <select id={`${idPrefix}-context-pathway`} class="min-h-11 w-full rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        value={form.context_pathway} disabled={!syntheticCmiEnabled}
                        onchange={(event) => {
                          const pathway = event.currentTarget.value;
                          form.context_pathway = pathway;
                          if (!["new", "transferee"].includes(pathway)) form.context_category = "";
                          markDirty();
                        }}>
                        <option value="unknown">Unknown pathway</option>
                        <option value="new">SHS</option>
                        <option value="transferee">Previous college</option>
                        <option value="als">ALS — not applicable</option>
                      </select>
                    </label>
                    {#if ["new", "transferee"].includes(form.context_pathway)}
                      <label class="block space-y-1 text-sm" for={`${idPrefix}-context-category`}>
                        <span class="font-medium text-foreground">Fictional education alignment</span>
                        <select id={`${idPrefix}-context-category`} class="min-h-11 w-full rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                          value={form.context_category} disabled={!syntheticCmiEnabled}
                          onchange={(event) => updateField("context_category", event.currentTarget.value)}>
                          <option value="">Unknown alignment</option>
                          {#each SYNTHETIC_EDUCATION_CATEGORIES as category (category.key)}<option value={category.key}>{category.label}</option>{/each}
                        </select>
                      </label>
                    {/if}
                  </div>
                {/if}
              </fieldset>
            {/if}
            {#if errors.length}<ul
                role="alert"
                class="list-inside list-disc space-y-1 text-sm text-destructive"
              >
                {#each errors as error}<li>{error}</li>{/each}
              </ul>{/if}
            <div class="flex flex-wrap gap-2">
              <button
                type="submit"
                class="min-h-11 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                disabled={conflict}>Apply to course draft</button
              ><button
                type="button"
                class="min-h-11 rounded-md border border-border bg-background px-4 py-2 text-sm font-medium text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                onclick={cancelForm}>Cancel local form</button
              >
            </div>
          </form>
        {/if}
      </div>
    {/if}
  </div>
  {#if !isReadOnly && pendingRemove && profiles[pendingRemove]}<div
      class="rounded-lg border border-destructive/40 bg-destructive/5 p-4"
      role="group"
      aria-label="Confirm profile removal"
    >
      <p class="text-sm text-foreground">
        Remove {profiles[pendingRemove].name || "this profile"} from the next working
        draft? Earlier saved revisions are unchanged.
      </p>
      <div class="mt-3 flex gap-2">
        <button
          type="button"
          class="min-h-11 rounded-md bg-destructive px-4 py-2 text-sm font-medium text-destructive-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
          onclick={confirmRemove}>Confirm remove</button
        ><button
          type="button"
          class="min-h-11 rounded-md border border-border bg-background px-4 py-2 text-sm text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
          onclick={() => {
            pendingRemove = null;
            snapshot();
          }}>Keep profile</button
        >
      </div>
    </div>{/if}
</section>
