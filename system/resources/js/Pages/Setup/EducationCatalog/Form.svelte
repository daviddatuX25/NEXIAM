<script lang="ts">
    import { router, useForm } from '@inertiajs/svelte';
    import { onDestroy } from 'svelte';
    import StaffLayout from '@/Pages/Staff/StaffLayout.svelte';
    import PageHeaderBar from '@/Components/kit/PageHeaderBar.svelte';
    import { Button } from '@/Components/ui/button';
    import { Input } from '@/Components/ui/input';
    import { Label } from '@/Components/ui/label';

    type Category = 'schools' | 'strands' | 'previous_courses';
    type CatalogSource = {
        namespace: string;
        key: string;
        category: string | null;
        version: string | number | null;
        as_of: string | null;
    };
    type CatalogEntry = {
        id: number;
        version: number;
        name: string;
        aliases: string[] | null;
        acronym: string | null;
        demo_label?: string | null;
        classification: string | null;
        address: string | null;
        qualification_level: string | null;
        discipline_code: string | null;
        discipline_name: string | null;
        classification_provenance: Record<string, unknown> | null;
        source: CatalogSource | null;
    };
    type CatalogFormData = {
        id?: number;
        name: string;
        aliases: string;
        acronym?: string;
        demo_label?: string;
        classification?: string;
        address?: string;
        qualification_level?: string;
        discipline_code?: string;
        discipline_name?: string;
        expected_version: number;
        idempotency_key: string;
    };
    type CatalogForm = ReturnType<typeof useForm<CatalogFormData>>;
    let { category, entry = null } = $props<{
        category: Category;
        entry: CatalogEntry | null;
    }>();
    const formKey = (category: Category, entry: CatalogEntry | null) =>
        `${category}:${entry?.id ?? 'new'}:${entry?.version ?? 0}`;
    function createForm(
        category: Category,
        entry: CatalogEntry | null,
    ): CatalogForm {
        const editing = entry !== null;
        return useForm<CatalogFormData>(
            editing
                ? {
                      id: entry.id,
                      name: entry.name ?? '',
                      aliases: Array.isArray(entry.aliases)
                          ? entry.aliases.join('\n')
                          : '',
                      ...(category === 'strands'
                          ? {
                                acronym: entry.acronym ?? '',
                                demo_label: entry.demo_label ?? '',
                                classification: entry.classification ?? '',
                            }
                          : {}),
                      ...(category === 'previous_courses'
                          ? {
                                acronym: entry.acronym ?? '',
                                qualification_level:
                                    entry.qualification_level ?? '',
                                discipline_code: entry.discipline_code ?? '',
                                discipline_name: entry.discipline_name ?? '',
                            }
                          : {}),
                      ...(category === 'schools'
                          ? { address: entry.address ?? '' }
                          : {}),
                      expected_version: Number(entry.version),
                      idempotency_key: crypto.randomUUID(),
                  }
                : {
                      name: '',
                      aliases: '',
                      ...(category === 'strands'
                          ? {
                                acronym: '',
                                demo_label: '',
                                classification: '',
                            }
                          : {}),
                      ...(category === 'previous_courses'
                          ? {
                                acronym: '',
                                qualification_level: '',
                                discipline_code: '',
                                discipline_name: '',
                            }
                          : {}),
                      ...(category === 'schools' ? { address: '' } : {}),
                      expected_version: 0,
                      idempotency_key: crypto.randomUUID(),
                  },
        );
    }
    let disposeForm: (() => void) | undefined;
    function createScopedForm(
        category: Category,
        entry: CatalogEntry | null,
    ): CatalogForm {
        // Inertia creates effects; event-driven reinitialization needs an owned root.
        let nextForm!: ReturnType<typeof createForm>;
        const dispose = $effect.root(() => {
            nextForm = createForm(category, entry);
        });
        disposeForm?.();
        disposeForm = dispose;
        return nextForm;
    }
    onDestroy(() => disposeForm?.());
    let editing = $derived(entry !== null);
    let base = $derived(`/setup/education-catalogs/${category}`);
    let title = $derived(
        category === 'schools'
            ? 'school'
            : category === 'strands'
              ? 'strand'
              : 'previous course',
    );
    let currentFormKey = $derived(formKey(category, entry));
    let loadedFormKey = $state(formKey(category, entry));
    let pendingFormChange = $state(false);
    let uncertainSubmission = $state<{
        url: string;
        returnUrl: string;
        data: Record<string, unknown>;
    } | null>(null);
    let form = $state.raw(createScopedForm(category, entry));
    $effect(() => {
        if (currentFormKey === loadedFormKey) {
            pendingFormChange = false;
            return;
        }

        if (form.isDirty || form.processing || uncertainSubmission) {
            pendingFormChange = true;
            return;
        }

        form = createScopedForm(category, entry);
        loadedFormKey = currentFormKey;
        pendingFormChange = false;
    });
    function discardDraftAndLoadCurrentEntry() {
        if (uncertainSubmission || form.processing) return;
        form = createScopedForm(category, entry);
        loadedFormKey = currentFormKey;
        pendingFormChange = false;
    }
    let aliasErrors = $derived(
        Object.entries(form.errors).filter(([key]) =>
            /^aliases\.\d+$/.test(key),
        ),
    );
    const commandError = $derived(
        Object.entries(form.errors).find(([field]) => field === 'command')?.[1],
    );
    function submit() {
        if (pendingFormChange && !uncertainSubmission) {
            return;
        }
        const submittedData = form.data();
        const submission = uncertainSubmission ?? {
            url: `${base}/save`,
            returnUrl: base,
            data: {
                ...submittedData,
                aliases: String(submittedData.aliases ?? '')
                    .split('\n')
                    .map((value) => value.trim())
                    .filter(Boolean),
                ...(category === 'strands'
                    ? {
                          acronym: submittedData.acronym || null,
                          demo_label: submittedData.demo_label || null,
                          classification: submittedData.classification || null,
                      }
                    : {}),
            },
        };
        form.transform(() => submission.data);
        form.post(submission.url, {
            onSuccess: () => {
                uncertainSubmission = null;
                router.visit(submission.returnUrl);
            },
            onError: () => {
                uncertainSubmission = null;
            },
            onHttpException: () => {
                uncertainSubmission = submission;
                return false;
            },
            onNetworkError: () => {
                uncertainSubmission = submission;
                return false;
            },
            onCancel: () => {
                uncertainSubmission = submission;
            },
        });
    }
    function handleSubmit(event: SubmitEvent): void {
        event.preventDefault();
        submit();
    }
</script>

<StaffLayout
    breadcrumbs={[
        { label: 'Setup' },
        {
            label:
                category === 'schools'
                    ? 'Schools'
                    : category === 'strands'
                      ? 'Strands'
                      : 'Previous courses',
            href: base,
        },
        { label: editing ? 'Edit' : 'Create' },
    ]}
>
    <div
        data-xiam-surface="page:Setup/EducationCatalog/Form"
        data-walkthrough-blocker={pendingFormChange || form.isDirty || form.processing || uncertainSubmission ? 'true' : 'false'}
        class="mx-auto max-w-3xl min-w-0 space-y-6 p-4 sm:p-6"
    >
        <div data-tour="setup-education-catalog-form-header" data-tour-spotlight>
        <PageHeaderBar
            title={`${editing ? 'Edit' : 'Create'} ${title}`}
            tourKey={`page:Setup/EducationCatalog/${category}/${editing ? 'Edit' : 'Create'}`}
            description={editing
                ? 'Review changes before saving this catalog entry.'
                : 'Add a catalog entry. New entries are not activated automatically.'}
            context={{
                category,
                editing,
                changed: pendingFormChange || form.isDirty || form.processing || uncertainSubmission !== null,
                enabled: true,
            }}
        />
        </div>
        {#if pendingFormChange}
            <div
                class="rounded-md border border-amber-500/40 bg-amber-500/5 p-3 text-sm"
                role="status"
            >
                <p>
                    This entry or its revision changed. Your unsaved draft is
                    preserved. Reload the current entry before saving.
                </p>
                <Button
                    type="button"
                    variant="outline"
                    class="mt-3 min-h-touch"
                    disabled={uncertainSubmission !== null || form.processing}
                    onclick={discardDraftAndLoadCurrentEntry}
                    >Discard draft and load this entry</Button
                >
            </div>
        {/if}
        <form
            data-walkthrough-dirty={pendingFormChange || form.isDirty || form.processing || uncertainSubmission ? 'true' : 'false'}
            class="border-border bg-card space-y-5 rounded-xl border p-5"
            onsubmit={handleSubmit}
        >
            <fieldset
                disabled={form.processing || uncertainSubmission !== null}
                class="min-w-0 space-y-5"
                data-tour="setup-education-catalog-form-fields"
                data-tour-spotlight
            >
                <div class="space-y-2">
                    <Label for="name"
                        >{category === 'previous_courses'
                            ? 'Official title'
                            : 'Name'}</Label
                    ><Input
                        id="name"
                        bind:value={form.name}
                        required
                        maxlength="255"
                        aria-invalid={Boolean(form.errors.name)}
                        aria-describedby={form.errors.name
                            ? 'name-error'
                            : undefined}
                    />{#if form.errors.name}<p
                            id="name-error"
                            class="text-destructive text-sm"
                        >
                            {form.errors.name}
                        </p>{/if}
                </div>
                {#if category === 'previous_courses'}
                    <div class="space-y-2">
                        <Label for="acronym"
                            >Acronym <span class="text-muted-foreground"
                                >(optional)</span
                            ></Label
                        ><Input
                            id="acronym"
                            bind:value={form.acronym}
                            maxlength="32"
                            aria-invalid={Boolean(form.errors.acronym)}
                            aria-describedby={form.errors.acronym
                                ? 'acronym-error'
                                : undefined}
                        />{#if form.errors.acronym}<p
                                id="acronym-error"
                                class="text-destructive text-sm"
                            >
                                {form.errors.acronym}
                            </p>{/if}
                    </div>
                    <div class="space-y-2">
                        <Label for="qualification_level">Qualification</Label
                        ><select
                            id="qualification_level"
                            bind:value={form.qualification_level}
                            class="border-input bg-background block min-h-touch w-full rounded-md border px-3"
                            aria-invalid={Boolean(
                                form.errors.qualification_level,
                            )}
                            ><option value="">Unknown / not classified</option
                            ><option value="bachelor">Bachelor's degree</option
                            ><option value="associate">Associate degree</option
                            ><option value="diploma">Diploma</option><option
                                value="postgraduate"
                                >Postgraduate qualification</option
                            ><option value="other">Other qualification</option
                            ></select
                        >{#if form.errors.qualification_level}<p
                                class="text-destructive text-sm"
                            >
                                {form.errors.qualification_level}
                            </p>{/if}
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-2">
                            <Label for="discipline_code">Discipline code</Label
                            ><Input
                                id="discipline_code"
                                bind:value={form.discipline_code}
                                maxlength="64"
                                aria-invalid={Boolean(
                                    form.errors.discipline_code,
                                )}
                            />{#if form.errors.discipline_code}<p
                                    class="text-destructive text-sm"
                                >
                                    {form.errors.discipline_code}
                                </p>{/if}
                        </div>
                        <div class="space-y-2">
                            <Label for="discipline_name">Discipline name</Label
                            ><Input
                                id="discipline_name"
                                bind:value={form.discipline_name}
                                maxlength="255"
                                aria-invalid={Boolean(
                                    form.errors.discipline_name,
                                )}
                            />{#if form.errors.discipline_name}<p
                                    class="text-destructive text-sm"
                                >
                                    {form.errors.discipline_name}
                                </p>{/if}
                        </div>
                    </div>
                    <details class="border-border rounded-md border p-3">
                        <summary
                            class="min-h-touch cursor-pointer py-2 text-sm font-medium"
                            >Source and classification details</summary
                        >
                        <div class="space-y-2 pt-2 text-sm">
                            {#if entry?.source}<p>
                                    Source crosswalk: {entry.source
                                        .namespace}:{entry.source
                                        .key}{#if entry.source.as_of}
                                        · as of {entry.source.as_of}{/if}
                                </p>{/if}
                            <p class="text-muted-foreground text-xs">
                                Original source facts and attributable local
                                corrections are preserved separately.
                            </p>
                            <pre
                                class="bg-muted/40 max-h-64 overflow-auto rounded p-3 text-xs break-words whitespace-pre-wrap">{JSON.stringify(
                                    entry?.classification_provenance ?? {},
                                    null,
                                    2,
                                )}</pre>
                        </div>
                    </details>
                {/if}
                <div class="space-y-2">
                    <Label for="aliases">Aliases</Label><textarea
                        id="aliases"
                        bind:value={form.aliases}
                        rows="4"
                        aria-invalid={Boolean(
                            form.errors.aliases || aliasErrors.length,
                        )}
                        aria-describedby={[
                            form.errors.aliases ? 'aliases-error' : '',
                            ...aliasErrors.map(
                                ([key]) => `${key.replace('.', '-')}-error`,
                            ),
                            'aliases-help',
                        ]
                            .filter(Boolean)
                            .join(' ')}
                        class="border-input bg-background block min-h-touch w-full rounded-md border px-3 py-2"
                        placeholder="One alias per line"></textarea>
                    <p id="aliases-help" class="text-muted-foreground text-xs">
                        Enter one alternate name per line. Commas within an
                        alias are preserved.
                    </p>
                    {#if form.errors.aliases}<p
                            id="aliases-error"
                            class="text-destructive text-sm"
                        >
                            {form.errors.aliases}
                        </p>{/if}{#each aliasErrors as [key, message] (key)}<p
                            id={`${key.replace('.', '-')}-error`}
                            class="text-destructive text-sm"
                        >
                            {message}
                        </p>{/each}
                </div>
                {#if category === 'strands'}
                    <div class="space-y-2">
                        <Label for="acronym">Acronym</Label><Input
                            id="acronym"
                            bind:value={form.acronym}
                            maxlength="32"
                            oninput={() => {
                                if (form.acronym?.trim()) form.demo_label = '';
                            }}
                            aria-invalid={Boolean(form.errors.acronym)}
                            aria-describedby={form.errors.acronym
                                ? 'acronym-error'
                                : 'acronym-help'}
                        />
                        <p id="acronym-help" class="text-muted-foreground text-xs">
                            Use only an official institutional acronym. For a demo identity, use the separate demo label instead.
                        </p>
                        {#if form.errors.acronym}<p
                                id="acronym-error"
                                class="text-destructive text-sm"
                            >
                                {form.errors.acronym}
                            </p>{/if}
                    </div>
                    <div class="space-y-2">
                        <Label for="demo_label">Demo label <span class="text-muted-foreground">(optional; not an official acronym)</span></Label>
                        <Input
                            id="demo_label"
                            bind:value={form.demo_label}
                            maxlength="255"
                            oninput={() => {
                                if (form.demo_label?.trim()) form.acronym = '';
                            }}
                            aria-invalid={Boolean(form.errors.demo_label)}
                            aria-describedby={form.errors.demo_label
                                ? 'demo-label-error'
                                : 'demo-label-help'}
                        />
                        <p id="demo-label-help" class="text-muted-foreground text-xs">
                            This clearly marks a demonstration identity; entering an official acronym clears the demo label.
                        </p>
                        {#if form.errors.demo_label}<p id="demo-label-error" class="text-destructive text-sm">{form.errors.demo_label}</p>{/if}
                    </div>
                    <div class="space-y-2">
                        <Label for="classification">Classification</Label
                        ><select
                            id="classification"
                            bind:value={form.classification}
                            aria-invalid={Boolean(form.errors.classification)}
                            aria-describedby={form.errors.classification
                                ? 'classification-error classification-help'
                                : 'classification-help'}
                            class="border-input bg-background block h-11 w-full rounded-md border px-3"
                            ><option value="">Unspecified</option><option
                                value="current">Current</option
                            ><option value="legacy">Legacy</option></select
                        >
                        <p
                            id="classification-help"
                            class="text-muted-foreground text-xs"
                        >
                            Choose Current or Legacy only when the catalog
                            entry’s classification is known. Unspecified
                            preserves an unknown classification.
                        </p>
                        {#if form.errors.classification}<p
                                id="classification-error"
                                class="text-destructive text-sm"
                            >
                                {form.errors.classification}
                            </p>{/if}
                    </div>
                {/if}
                {#if category === 'schools'}
                    <div class="space-y-2">
                        <Label for="address"
                            >Address <span class="text-muted-foreground"
                                >(optional)</span
                            ></Label
                        ><Input
                            id="address"
                            bind:value={form.address}
                            maxlength="500"
                            aria-invalid={Boolean(form.errors.address)}
                            aria-describedby={form.errors.address
                                ? 'address-error'
                                : undefined}
                        />{#if form.errors.address}<p
                                id="address-error"
                                class="text-destructive text-sm"
                            >
                                {form.errors.address}
                            </p>{/if}
                    </div>
                {/if}
            </fieldset>
            {#if editing}<input
                    type="hidden"
                    name="expected_version"
                    value={form.expected_version}
                /><input
                    type="hidden"
                    name="idempotency_key"
                    value={form.idempotency_key}
                />{/if}
            {#if uncertainSubmission}<p class="text-sm" role="status">
                    The save outcome is unresolved. Retry the exact submitted
                    values with the same request identity; editing is paused
                    until the server confirms the result.
                </p>{/if}
            {#if Object.keys(form.errors).length}<div
                    class="border-destructive/40 bg-destructive/5 rounded-md border p-3 text-sm"
                    role="alert"
                >
                    <p class="font-medium">
                        The entry was not saved. Correct the highlighted fields
                        and try again.
                    </p>
                    {#if commandError}<p class="mt-1">
                            {String(commandError)}
                        </p>{/if}
                </div>{/if}
            <div class="flex flex-wrap justify-end gap-2" data-tour="setup-education-catalog-form-actions" data-tour-spotlight>
                <Button
                    variant="outline"
                    type="button"
                    class="min-h-touch"
                    disabled={form.processing || uncertainSubmission !== null}
                    onclick={() => {
                        if (!form.processing && !uncertainSubmission)
                            router.visit(base);
                    }}>Cancel</Button
                >
                <Button
                    type="submit"
                    disabled={form.processing ||
                        (pendingFormChange && !uncertainSubmission)}
                    class="min-h-touch"
                    >{form.processing
                        ? 'Saving…'
                        : uncertainSubmission
                          ? 'Retry exact save'
                          : 'Save entry'}</Button
                >
            </div>
        </form>
    </div>
</StaffLayout>
