<script>
    import { Link, useForm } from '@inertiajs/svelte';
    import { Button } from '@/Components/ui/button';
    import { Input } from '@/Components/ui/input';
    import { Label } from '@/Components/ui/label';
    import InfoPopover from '@/Components/kit/InfoPopover.svelte';
    import DocumentRequirementCard from '@/Components/Admission/DocumentRequirementCard.svelte';
    import { Plus, Trash2 } from 'lucide-svelte';
    import DocumentReferenceSampleControls from '@/Components/Admission/DocumentReferenceSampleControls.svelte';

    let {
        requirement = null,
        tracks = [],
        kinds = [],
        defaults = {},
        indexUrl = '/setup/requirements',
    } = $props();
    const editing = requirement !== null;

    const availableDeclarationFields = [
        {
            value: 'indigenous_peoples_status',
            label: 'Indigenous Peoples status',
        },
        { value: 'pwd_status', label: 'Person with Disability status' },
        { value: 'solo_parent_status', label: 'Solo Parent status' },
        { value: 'four_ps_status', label: '4Ps Beneficiary status' },
    ];

    const form = useForm(
        editing
            ? {
                  label: requirement.label,
                  details_plain_text: requirement.details_plain_text ?? '',
                  applicant_track: requirement.applicant_track,
                  item_kind:
                      requirement.item_kind === 'container'
                          ? 'other'
                          : requirement.item_kind,
                  sort_order: requirement.sort_order,
                  is_mandatory: Boolean(requirement.is_mandatory),
                  is_active: Boolean(requirement.is_active),
                  online_submission_enabled: Boolean(
                      requirement.online_submission_enabled,
                  ),
                  show_optional_upload_on_apply: Boolean(
                      requirement.show_optional_upload_on_apply,
                  ),
                  include_photo_on_official_form: Boolean(
                      requirement.include_photo_on_official_form,
                  ),
                  condition_mode: requirement.condition_mode ?? 'ALL',
                  conditions: Array.isArray(requirement.conditions)
                      ? requirement.conditions.map((c) => ({
                            field_key: c.field_key,
                            equals_value: c.equals_value,
                        }))
                      : [],
                  expected_version: requirement.version ?? 1,
                  expected_policy_revision:
                      requirement.expected_policy_revision ?? null,
              }
            : {
                  code: '',
                  label: '',
                  details_plain_text: defaults.details_plain_text ?? '',
                  applicant_track: defaults.applicant_track ?? 'freshman',
                  item_kind:
                      defaults.item_kind === 'container'
                          ? 'other'
                          : (defaults.item_kind ?? 'document'),
                  sort_order: defaults.sort_order ?? 100,
                  is_mandatory: defaults.is_mandatory ?? true,
                  is_active: defaults.is_active ?? true,
                  online_submission_enabled: Boolean(
                      defaults.online_submission_enabled ?? false,
                  ),
                  show_optional_upload_on_apply: Boolean(
                      defaults.show_optional_upload_on_apply ?? false,
                  ),
                  include_photo_on_official_form: false,
                  condition_mode: defaults.condition_mode ?? 'ALL',
                  conditions: Array.isArray(defaults.conditions)
                      ? defaults.conditions
                      : [],
              },
    );
    const isPassportPhotoRequirement = $derived(requirement?.code === 'passport_photos' || form.code === 'passport_photos');

    function addCondition() {
        if (form.conditions.length >= 4) return;
        const usedKeys = new Set(form.conditions.map((c) => c.field_key));
        const available = availableDeclarationFields.find(
            (f) => !usedKeys.has(f.value),
        );
        if (!available) return;
        form.conditions = [
            ...form.conditions,
            { field_key: available.value, equals_value: 'yes' },
        ];
    }

    function removeCondition(index) {
        form.conditions = form.conditions.filter((_, i) => i !== index);
    }

    function submit() {
        if (editing) {
            form.put(`/setup/requirements/${requirement.id}`);
            return;
        }
        form.post('/setup/requirements');
    }

    function normalizeOptions(options) {
        if (Array.isArray(options))
            return options.map((item) =>
                typeof item === 'string'
                    ? { value: item, label: item }
                    : {
                          value: item.value ?? item.id,
                          label: item.label ?? item.name ?? item.value,
                      },
            );
        if (options && typeof options === 'object')
            return Object.entries(options).map(([value, label]) => ({
                value,
                label: String(label),
            }));
        return [];
    }
    const trackList = $derived(normalizeOptions(tracks));
    const kindList = $derived(normalizeOptions(kinds));
    const trackLabel = $derived(
        trackList.find((track) => track.value === form.applicant_track)
            ?.label ?? form.applicant_track,
    );
    const detailsCharCount = $derived((form.details_plain_text || '').length);
</script>

<form
    data-walkthrough-dirty={form.isDirty ? 'true' : 'false'}
    onsubmit={(event) => {
        event.preventDefault();
        submit();
    }}
    class="space-y-6"
>
    {#if form.errors.expected_version}
        <div
            role="alert"
            class="border-destructive/40 bg-destructive/10 text-destructive rounded-lg border p-4 text-sm"
        >
            This requirement changed since you opened it. Reload the page to
            review the latest version before saving.
            <p class="mt-1">{form.errors.expected_version}</p>
        </div>
    {/if}
    {#if editing}
        <div
            role="note"
            class="border-border bg-muted/40 text-muted-foreground rounded-lg border p-4 text-sm"
        >
            Changes apply to future checklist initializations and do not alter
            already-inspected applicant checklists.
        </div>
    {/if}
    <div class="grid min-w-0 gap-6 lg:grid-cols-12">
        <section
            class="border-border bg-card min-w-0 rounded-xl border p-5 lg:col-span-8"
            aria-label="Requirement details"
            data-tour="setup-requirement-form-details"
            data-tour-spotlight
        >
            <div class="space-y-5">
                {#if editing}
                    <div class="space-y-2">
                        <Label for="requirement-code">Code</Label>
                        <Input
                            id="requirement-code"
                            value={requirement.code}
                            readonly
                            aria-describedby="requirement-code-help"
                            class="select-text"
                        />
                        <p
                            id="requirement-code-help"
                            class="text-muted-foreground text-sm"
                        >
                            Code cannot be changed after creation.
                        </p>
                    </div>
                {:else}
                    <div class="space-y-2">
                        <Label for="requirement-code">Code</Label>
                        <Input
                            id="requirement-code"
                            bind:value={form.code}
                            autocomplete="off"
                        />
                        {#if form.errors.code}<p
                                class="text-destructive text-sm"
                            >
                                {form.errors.code}
                            </p>{/if}
                    </div>
                {/if}
                <div class="space-y-2">
                    <Label for="requirement-label">Requirement label</Label>
                    <Input
                        id="requirement-label"
                        bind:value={form.label}
                        required
                    />
                    {#if form.errors.label}<p class="text-destructive text-sm">
                            {form.errors.label}
                        </p>{/if}
                </div>
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-1.5">
                            <Label for="requirement-details"
                                >Details & instructions (plain text)</Label
                            >
                            <InfoPopover
                                title="Plain-text formatting"
                                content="Clear instructions displayed to staff and applicants. Line breaks and dashes for lists are preserved literally. No HTML or rich text formatting."
                            />
                        </div>
                        <span
                            class="text-xs {detailsCharCount > 2000
                                ? 'text-destructive font-medium'
                                : 'text-muted-foreground'}"
                            >{detailsCharCount}/2000</span
                        >
                    </div>
                    <textarea
                        id="requirement-details"
                        bind:value={form.details_plain_text}
                        maxlength="2000"
                        rows="4"
                        class="border-input bg-background focus-visible:ring-ring w-full rounded-md border p-3 text-sm focus-visible:ring-2 focus-visible:outline-none"
                        placeholder="e.g. Submit original Form 138 (SF-9) with complete Grade 11 and 12 marks.&#10;- Graduating students may present certificate of candidacy for graduation."
                    ></textarea>
                    {#if form.errors.details_plain_text}<p
                            class="text-destructive text-sm"
                        >
                            {form.errors.details_plain_text}
                        </p>{/if}
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="space-y-2">
                        <div class="flex items-center gap-1.5">
                            <Label for="requirement-track"
                                >Applicant track</Label
                            >
                            <InfoPopover
                                title="Track applicability"
                                content="Assigns this checklist item to all applicants or only to a specific intake track (e.g., Freshman vs. Transferee)."
                            />
                        </div>
                        <select
                            id="requirement-track"
                            bind:value={form.applicant_track}
                            class="border-input bg-background min-h-11 w-full rounded-md border px-3 text-sm"
                        >
                            {#each trackList as track (track.value)}<option
                                    value={track.value}>{track.label}</option
                                >{/each}
                        </select>
                        {#if form.errors.applicant_track}<p
                                class="text-destructive text-sm"
                            >
                                {form.errors.applicant_track}
                            </p>{/if}
                    </div>
                    <div class="space-y-2">
                        <Label for="requirement-kind">Item kind</Label>
                        <select
                            id="requirement-kind"
                            bind:value={form.item_kind}
                            class="border-input bg-background min-h-11 w-full rounded-md border px-3 text-sm"
                        >
                            {#each kindList as kind (kind.value)}<option
                                    value={kind.value}>{kind.label}</option
                                >{/each}
                        </select>
                        {#if form.errors.item_kind}<p
                                class="text-destructive text-sm"
                            >
                                {form.errors.item_kind}
                            </p>{/if}
                    </div>
                </div>
                <div class="space-y-2">
                    <Label for="requirement-sort">Sort order</Label>
                    <Input
                        id="requirement-sort"
                        type="number"
                        min="0"
                        bind:value={form.sort_order}
                    />
                    {#if form.errors.sort_order}<p
                            class="text-destructive text-sm"
                        >
                            {form.errors.sort_order}
                        </p>{/if}
                </div>
                <div
                    class="border-border bg-muted/20 space-y-4 rounded-xl border p-4"
                >
                    <div>
                        <p class="text-foreground text-sm font-medium">
                            Online Document Submission
                        </p>
                        <p class="text-muted-foreground text-xs">
                            Control whether digital submissions are accepted for
                            this requirement.
                        </p>
                    </div>
                    <div class="space-y-3">
                        <div class="flex items-start gap-2.5 text-sm">
                            <input
                                id="requirement-online-submission"
                                type="checkbox"
                                bind:checked={form.online_submission_enabled}
                                onchange={(e) => {
                                    if (!e.currentTarget.checked) {
                                        form.show_optional_upload_on_apply = false;
                                    }
                                }}
                                class="border-input mt-0.5 rounded"
                            />
                            <div>
                                <Label
                                    for="requirement-online-submission"
                                    class="text-foreground cursor-pointer font-medium"
                                    >Allow online submission</Label
                                >
                                <p class="text-muted-foreground text-xs">
                                    Enables applicant document uploads in the
                                    portal and Apply flow.
                                </p>
                            </div>
                        </div>
                        <div
                            class="ml-6 flex items-start gap-2.5 text-sm {form.online_submission_enabled
                                ? ''
                                : 'opacity-50'}"
                        >
                            <input
                                id="requirement-show-apply"
                                type="checkbox"
                                bind:checked={
                                    form.show_optional_upload_on_apply
                                }
                                disabled={!form.online_submission_enabled}
                                class="border-input mt-0.5 rounded"
                            />
                            <div>
                                <Label
                                    for="requirement-show-apply"
                                    class="text-foreground cursor-pointer font-medium"
                                    >Show optional upload on Apply</Label
                                >
                                <p class="text-muted-foreground text-xs">
                                    Displays an optional upload card on the
                                    initial public application form before
                                    Submit.
                                </p>
                            </div>
                        </div>
                        {#if form.errors.show_optional_upload_on_apply}
                            <p class="text-destructive text-sm">
                                {form.errors.show_optional_upload_on_apply}
                            </p>
                        {/if}
                    </div>
                </div>
                {#if isPassportPhotoRequirement}
                    <div class="border-border bg-muted/20 ml-6 space-y-2 rounded-md border p-3">
                        <div class="flex items-start gap-2.5 text-sm">
                            <input
                                id="requirement-photo-print-use"
                                type="checkbox"
                                bind:checked={form.include_photo_on_official_form}
                                class="border-input mt-0.5 rounded"
                            />
                            <div>
                                <Label for="requirement-photo-print-use" class="text-foreground cursor-pointer font-medium">
                                    Allow explicitly selected photo on official ICAT Form 1a/1b
                                </Label>
                                <p class="text-muted-foreground text-xs">
                                    Requires the current published photo-use notice and the applicant's separate preview and deliberate choice. Two physical photos with nametags remain required.
                                </p>
                            </div>
                        </div>
                        {#if form.errors.include_photo_on_official_form}
                            <p class="text-destructive text-sm" role="alert">{form.errors.include_photo_on_official_form}</p>
                        {/if}
                    </div>
                {/if}

                <div
                    class="border-border bg-muted/20 space-y-4 rounded-xl border p-4"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="flex items-center gap-1.5">
                                <p class="text-foreground text-sm font-medium">
                                    Conditional Applicability
                                </p>
                                <InfoPopover
                                    title="Declaration conditions"
                                    content="This requirement applies if the applicant matches the selected track AND meets the declaration conditions below. If no conditions are added, it applies to all applicants in the track."
                                />
                            </div>
                            <p class="text-muted-foreground text-xs">
                                Optionally condition this requirement on the
                                four fixed applicant status declarations.
                            </p>
                        </div>
                        {#if form.conditions.length < 4}
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onclick={addCondition}
                                class="gap-1.5 text-xs"
                            >
                                <Plus class="size-3.5" />Add condition
                            </Button>
                        {/if}
                    </div>

                    {#if form.conditions.length > 0}
                        <div class="flex items-center gap-2 text-xs">
                            <span class="text-muted-foreground"
                                >Applicant must match</span
                            >
                            <select
                                bind:value={form.condition_mode}
                                class="border-input bg-background rounded border px-2 py-1 text-xs font-semibold"
                            >
                                <option value="ALL"
                                    >ALL (every condition below)</option
                                >
                                <option value="ANY"
                                    >ANY (at least one condition below)</option
                                >
                            </select>
                        </div>

                        <div class="space-y-2.5">
                            {#each form.conditions as condition, idx (idx)}
                                <div
                                    class="border-border/70 bg-card flex items-center gap-2 rounded-lg border p-2.5 text-sm"
                                >
                                    <div class="min-w-0 flex-1">
                                        <select
                                            bind:value={condition.field_key}
                                            class="border-input bg-background w-full rounded border px-2 py-1 text-xs"
                                        >
                                            {#each availableDeclarationFields as field (field.value)}
                                                <option value={field.value}
                                                    >{field.label}</option
                                                >
                                            {/each}
                                        </select>
                                    </div>
                                    <span
                                        class="text-muted-foreground shrink-0 text-xs"
                                        >equals</span
                                    >
                                    <div class="w-24 shrink-0">
                                        <select
                                            bind:value={condition.equals_value}
                                            class="border-input bg-background w-full rounded border px-2 py-1 text-xs"
                                        >
                                            <option value="yes">Yes</option>
                                            <option value="no">No</option>
                                        </select>
                                    </div>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        class="text-muted-foreground hover:text-destructive size-7 shrink-0"
                                        onclick={() => removeCondition(idx)}
                                    >
                                        <Trash2 class="size-3.5" />
                                    </Button>
                                </div>
                            {/each}
                        </div>
                    {:else}
                        <p class="text-muted-foreground text-xs italic">
                            Applies to all applicants in the selected track (no
                            declaration conditions configured).
                        </p>
                    {/if}
                    {#if form.errors.conditions}<p
                            class="text-destructive text-sm"
                        >
                            {form.errors.conditions}
                        </p>{/if}
                </div>
                <div class="flex flex-wrap gap-6">
                    <span class="inline-flex items-center gap-1.5">
                        <label class="flex items-center gap-2 text-sm"
                            ><input
                                type="checkbox"
                                bind:checked={form.is_mandatory}
                            />Mandatory</label
                        >
                        <InfoPopover
                            title="Clearance gate"
                            content="Mandatory items must be verified by the Registrar before Step 7 Admission Clearance can be confirmed."
                        />
                    </span>
                    <label class="flex items-center gap-2 text-sm"
                        ><input
                            type="checkbox"
                            bind:checked={form.is_active}
                        />Active</label
                    >
                </div>
                <div
                    class="border-border flex flex-wrap items-center gap-3 border-t pt-5"
                >
                    <Button type="submit" disabled={form.processing}
                        >{form.processing
                            ? 'Saving…'
                            : editing
                              ? 'Save changes'
                              : 'Create requirement'}</Button
                    >
                    <Link
                        href={indexUrl}
                        class="text-muted-foreground hover:text-foreground text-sm"
                        >Cancel</Link
                    >
                </div>
            </div>
        </section>
        <aside
            class="min-w-0 lg:col-span-4"
            aria-label="Live requirement preview"
            data-tour="setup-requirement-form-preview"
            data-tour-spotlight
        >
            <p class="text-foreground mb-3 text-sm font-medium">Preview</p>
            <DocumentRequirementCard
                label={form.label || 'Untitled requirement'}
                code={editing ? requirement.code : form.code || null}
                itemKind={form.item_kind}
                isMandatory={form.is_mandatory}
                {trackLabel}
            />
        </aside>
    </div>
</form>

{#if editing && requirement.can_manage_sample}
    <DocumentReferenceSampleControls
        {requirement}
        sample={requirement.sample}
        expectedVersion={requirement.version}
        expectedPolicyRevision={requirement.expected_policy_revision}
        allowSynthetic={requirement.allow_synthetic_sample_content}
        disabled={form.isDirty}
        onChanged={() => location.reload()}
    />
{/if}
