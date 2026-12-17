<script>
    import StaffLayout from '@/Pages/Staff/StaffLayout.svelte';
    import InfoPopover from '@/Components/kit/InfoPopover.svelte';
    import { Button } from '@/Components/ui/button';
    import { Input } from '@/Components/ui/input';
    import { Link, useForm } from '@inertiajs/svelte';
    import TourTriggerGlyph from '@/Components/kit/Walkthrough/TourTriggerGlyph.svelte';
    import XiamNpcDialog from '@/Components/kit/Walkthrough/XiamNpcDialog.svelte';
    import { resolvePageGuide } from '@/lib/walkthrough/page-guides';
    import { filterRoleOptionsForOffice } from '@/lib/staffing/role-options';
    let {
        roles = [],
        can_full_hr = false,
        default_office = 'admin',
        available_programs = [],
    } = $props();
    let guideOpen = $state(false);
    const initialAccountType = can_full_hr ? 'permanent' : 'support';

    let selectedRoles = $state([]);
    let accountType = $state(initialAccountType);

    const form = useForm({
        first_name: '',
        middle_name: '',
        last_name: '',
        suffix: '',
        credentials: '',
        email: '',
        roles: [],
        account_type: 'permanent',
        office: default_office,
        program_codes: [],
    });
    const hasUnsavedChanges = $derived(
        form.isDirty || selectedRoles.length > 0 || accountType !== initialAccountType,
    );
    const createGuideContext = $derived({
        canFullHr: Boolean(can_full_hr),
        accountType,
        selectedOffice: form.office,
        hasUnsavedChanges,
    });
    const guideDefinition = $derived(
        resolvePageGuide('Staff/Personnel/Create', '/staff/personnel/create', { can_full_hr }, createGuideContext),
    );

    function toggleRole(name) {
        if (selectedRoles.includes(name)) {
            selectedRoles = selectedRoles.filter((r) => r !== name);
        } else {
            selectedRoles = [...selectedRoles, name];
        }
    }

    function toggleProgram(code) {
        if (form.program_codes.includes(code)) {
            form.program_codes = form.program_codes.filter((c) => c !== code);
        } else {
            form.program_codes = [...form.program_codes, code];
        }
    }
    const availableProgramCodes = $derived(
        (available_programs ?? []).map((p) => p.code),
    );
    const selectedAvailableProgramCount = $derived(
        availableProgramCodes.filter((c) => form.program_codes.includes(c))
            .length,
    );
    const allAvailableProgramsSelected = $derived(
        availableProgramCodes.length > 0 &&
            selectedAvailableProgramCount === availableProgramCodes.length,
    );

    function toggleAllPrograms() {
        if (allAvailableProgramsSelected) {
            form.program_codes = form.program_codes.filter(
                (c) => !availableProgramCodes.includes(c),
            );
        } else {
            form.program_codes = [
                ...new Set([...form.program_codes, ...availableProgramCodes]),
            ];
        }
    }

    function clearPrograms() {
        form.program_codes = [];
    }

    const visibleRoles = $derived(
        filterRoleOptionsForOffice(roles, form.office),
    );

    function changeOffice(event) {
        const nextOffice = event.currentTarget.value;
        form.office = nextOffice;
        const allowedForOffice = filterRoleOptionsForOffice(roles, nextOffice);
        const allowedNames = new Set(allowedForOffice.map((r) => r.name));
        selectedRoles = selectedRoles.filter((r) => allowedNames.has(r));
        if (selectedRoles.length === 0 && allowedForOffice.length === 1) {
            selectedRoles = [allowedForOffice[0].name];
        }
        if (form.office !== 'program') clearPrograms();
    }
    function submitForm(e) {
        e.preventDefault();
        form.account_type = accountType;
        form.roles =
            can_full_hr && accountType === 'permanent' ? selectedRoles : [];
        form.transform((data) => {
            const payload = { ...data };
            if (!can_full_hr) delete payload.credentials;
            return payload;
        }).post('/staff/personnel');
    }

    const breadcrumbs = [
        { label: 'Staff', href: '/staff/personnel' },
        { label: 'Create' },
    ];
</script>

<svelte:head><title>Create staff</title></svelte:head>

<StaffLayout {breadcrumbs}>
    <div class="max-w-5xl space-y-6" data-xiam-surface="page:Staff/Personnel/Create">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight">Create staff</h1>
                {#if guideDefinition}
                    <TourTriggerGlyph tourKey={guideDefinition.id} pageKey="page:Staff/Personnel/Create" location="beside the page heading" onclick={() => (guideOpen = true)} />
                {/if}
            </div>
            <p class="text-muted-foreground text-sm">
                Support staff are the natural role for each office. Test
                Administrator capabilities are delegated separately and are not
                granted during staff creation.
            </p>
        </div>
        {#if guideDefinition}
            <XiamNpcDialog tourKey={guideDefinition.id} pageKey="page:Staff/Personnel/Create" context={createGuideContext} definition={guideDefinition} bind:open={guideOpen} />
        {/if}

        <form onsubmit={submitForm} data-walkthrough-dirty={hasUnsavedChanges ? 'true' : 'false'} class="space-y-6">
            <div class="grid items-start gap-6 lg:grid-cols-2">
                <div
                    class="border-border bg-card space-y-4 rounded-xl border p-6 shadow-xs"
                    data-tour="personnel-create-identity-card"
                    data-tour-spotlight
                >
                    <h2
                        class="text-foreground border-border border-b pb-2 text-base font-semibold"
                    >
                        Account details
                    </h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-2">
                            <label for="first_name" class="text-sm font-medium">First name</label>
                            <Input id="first_name" bind:value={form.first_name} required autocomplete="given-name" />
                            {#if form.errors?.first_name}<p class="text-destructive text-sm">{form.errors.first_name}</p>{/if}
                        </div>
                        <div class="space-y-2">
                            <label for="middle_name" class="text-sm font-medium">Middle name (optional)</label>
                            <Input id="middle_name" bind:value={form.middle_name} autocomplete="additional-name" />
                            {#if form.errors?.middle_name}<p class="text-destructive text-sm">{form.errors.middle_name}</p>{/if}
                        </div>
                        <div class="space-y-2">
                            <label for="last_name" class="text-sm font-medium">Last name</label>
                            <Input id="last_name" bind:value={form.last_name} required autocomplete="family-name" />
                            {#if form.errors?.last_name}<p class="text-destructive text-sm">{form.errors.last_name}</p>{/if}
                        </div>
                        <div class="space-y-2">
                            <label for="suffix" class="text-sm font-medium">Suffix (optional)</label>
                            <Input id="suffix" bind:value={form.suffix} autocomplete="honorific-suffix" />
                            {#if form.errors?.suffix}<p class="text-destructive text-sm">{form.errors.suffix}</p>{/if}
                        </div>
                        {#if can_full_hr}
                            <div class="space-y-2 sm:col-span-2">
                                <label for="credentials" class="text-sm font-medium">Credentials (optional)</label>
                                <Input id="credentials" bind:value={form.credentials} placeholder="e.g. PhD, RGC" />
                                {#if form.errors?.credentials}<p class="text-destructive text-sm">{form.errors.credentials}</p>{/if}
                            </div>
                        {/if}
                    </div>

                    <div class="space-y-2">
                        <label for="email" class="text-sm font-medium"
                            >Email (optional until setup)</label
                        >
                        <Input
                            id="email"
                            type="email"
                            bind:value={form.email}
                            aria-describedby="email-setup-help"
                        />
                        <p
                            id="email-setup-help"
                            class="text-muted-foreground text-xs"
                        >
                            Leave blank if unknown. The recipient supplies their
                            email during voucher setup.
                        </p>
                        {#if form.errors?.email}<p
                                class="text-destructive text-sm"
                            >
                                {form.errors.email}
                            </p>{/if}
                    </div>

                    <p
                        class="border-border bg-muted/30 text-muted-foreground rounded-lg border p-3 text-sm"
                    >
                        This account starts as Awaiting setup. Issue a setup
                        voucher from Personnel so the recipient can choose their
                        own password and complete required security. Creating or
                        printing a voucher does not activate access.
                    </p>
                </div>
                <div
                    class="border-border bg-card space-y-4 rounded-xl border p-6 shadow-xs"
                    data-tour="personnel-create-office-card"
                    data-tour-spotlight
                >
                    <div
                        class="border-border flex items-center gap-1.5 border-b pb-2"
                    >
                        <h2 class="text-foreground text-base font-semibold">
                            Office & Role Assignment
                        </h2>
                        <InfoPopover
                            title="Institutional vs. Academic taxonomy"
                            content="Central offices (Admin, Registrar, Guidance) use two-factor authentication. Academic Programs scope access strictly to assigned degree programs."
                        />
                    </div>
                    <div class="space-y-2">
                        <label for="office" class="text-sm font-medium"
                            >Office</label
                        >
                        <select
                            id="office"
                            bind:value={form.office}
                            onchange={changeOffice}
                            required
                            class="border-input bg-background flex h-10 w-full rounded-md border px-3 py-2 text-sm"
                        >
                            <option value="admin">Admin Office</option>
                            <option value="registrar">Registrar Office</option>
                            <option value="guidance">Guidance Office</option>
                            <option value="program">Academic Programs</option>
                        </select>
                        {#if form.errors?.office}<p
                                class="text-destructive text-sm"
                            >
                                {form.errors.office}
                            </p>{/if}
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center gap-1.5">
                            <p class="text-sm font-medium">Account type</p>
                            <InfoPopover
                                title="Staff vs. Support staff"
                                content="Permanent staff pick explicit role helpers. Support staff inherit a bounded operational subset for their assigned office."
                            />
                        </div>
                        <div class="flex flex-wrap gap-4 pt-1">
                            <label
                                class="flex min-h-11 cursor-pointer items-center gap-2"
                            >
                                <input
                                    type="radio"
                                    name="account_type"
                                    value="permanent"
                                    checked={accountType === 'permanent'}
                                    onchange={() => (accountType = 'permanent')}
                                    class="accent-primary h-4 w-4"
                                />
                                <span class="text-sm"
                                    >Staff (pick role below)</span
                                >
                            </label>
                            <label
                                class="flex min-h-11 cursor-pointer items-center gap-2"
                            >
                                <input
                                    type="radio"
                                    name="account_type"
                                    value="support"
                                    checked={accountType === 'support'}
                                    onchange={() => (accountType = 'support')}
                                    class="accent-primary h-4 w-4"
                                />
                                <span class="text-sm"
                                    >Support staff (role follows office)</span
                                >
                            </label>
                        </div>
                    </div>

                    {#if accountType === 'permanent'}
                        <div class="space-y-2">
                            <p class="text-sm font-medium">Roles</p>
                            <p class="text-muted-foreground text-xs">
                                Select at least one approved role helper.
                            </p>
                            <div class="flex flex-wrap gap-4 pt-2">
                                {#each visibleRoles as r (r.name)}
                                    <label
                                        class="flex min-h-11 cursor-pointer items-center gap-2"
                                    >
                                        <input
                                            type="checkbox"
                                            checked={selectedRoles.includes(
                                                r.name,
                                            )}
                                            onchange={() => toggleRole(r.name)}
                                            class="border-input accent-primary h-4 w-4 rounded"
                                        />
                                        <span class="text-sm"
                                            >{r.display_name}</span
                                        >
                                    </label>
                                {/each}
                            </div>
                            {#if form.errors?.roles}<p
                                    class="text-destructive text-sm"
                                >
                                    {form.errors.roles}
                                </p>{/if}
                            {#if form.office === 'program'}
                                <div
                                    class="border-border/60 space-y-2 border-t pt-3"
                                >
                                    <div
                                        class="flex items-center justify-between"
                                    >
                                        <div class="flex items-center gap-1.5">
                                            <p class="text-sm font-medium">
                                                Assigned Programs (Jurisdiction)
                                            </p>
                                            <InfoPopover
                                                title="Chair vs. Dean jurisdiction"
                                                content="Assigning 1 program scopes a Department Chair; assigning multiple programs across a college scopes a College Dean."
                                            />
                                        </div>
                                        {#if available_programs.length > 0}
                                            <div
                                                class="flex items-center gap-3 text-xs"
                                            >
                                                <button
                                                    type="button"
                                                    class="text-primary cursor-pointer font-medium hover:underline"
                                                    onclick={toggleAllPrograms}
                                                >
                                                    {allAvailableProgramsSelected
                                                        ? 'Deselect all'
                                                        : `Select all (${available_programs.length})`}
                                                </button>
                                                {#if selectedAvailableProgramCount > 0}
                                                    <button
                                                        type="button"
                                                        class="text-muted-foreground hover:text-destructive cursor-pointer hover:underline"
                                                        onclick={clearPrograms}
                                                    >
                                                        Clear
                                                    </button>
                                                {/if}
                                            </div>
                                        {/if}
                                    </div>
                                    <p class="text-muted-foreground text-xs">
                                        Select 1 program for a Department Chair,
                                        or multiple programs for a College Dean
                                        (e.g. BSIT + BSCS for CCIT Dean).
                                    </p>
                                    <div
                                        class="grid grid-cols-2 gap-2 pt-1 sm:grid-cols-3"
                                    >
                                        {#each available_programs as prog}
                                            <label
                                                class="border-border/70 hover:bg-muted/40 flex cursor-pointer items-center gap-2 rounded-lg border p-2 text-xs transition-colors"
                                                title={prog.name ?? prog.code}
                                            >
                                                <input
                                                    type="checkbox"
                                                    checked={form.program_codes.includes(
                                                        prog.code,
                                                    )}
                                                    onchange={() =>
                                                        toggleProgram(
                                                            prog.code,
                                                        )}
                                                    class="border-input accent-primary h-3.5 w-3.5 shrink-0 rounded"
                                                />
                                                <div
                                                    class="min-w-0 flex-1 truncate"
                                                >
                                                    <span
                                                        class="text-foreground font-medium"
                                                        >{prog.code}</span
                                                    >
                                                    {#if prog.name}
                                                        <span
                                                            class="text-muted-foreground block truncate text-[10px]"
                                                            >{prog.name}</span
                                                        >
                                                    {/if}
                                                </div>
                                            </label>
                                        {/each}
                                    </div>
                                    {#if form.errors?.program_codes}<p
                                            class="text-destructive text-sm"
                                        >
                                            {form.errors.program_codes}
                                        </p>{/if}
                                </div>
                            {/if}
                        </div>
                    {:else}
                        <p
                            class="bg-muted text-muted-foreground rounded-md px-3 py-2 text-sm"
                        >
                            {form.office} office support staff
                        </p>
                    {/if}
                </div>
            </div>
            <div class="flex gap-2 pt-2" data-tour="personnel-create-actions" data-tour-spotlight>
                <Button type="submit" disabled={form.processing}>
                    {form.processing ? 'Creating…' : 'Create staff'}
                </Button>
                <Link href="/staff/personnel">
                    <Button type="button" variant="outline">Cancel</Button>
                </Link>
            </div>
        </form>
    </div>
</StaffLayout>
