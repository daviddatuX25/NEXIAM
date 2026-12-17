<script>
    import Label from '@/Components/ui/label/label.svelte';
    import ApplicantIntakeSuggestionInput from '@/Components/ApplicantIntakeSuggestionInput.svelte';

    let {
        indigenousPeoplesStatus = $bindable(''),
        culturalMinorityGroup = $bindable(''),
        pwdStatus = $bindable(''),
        soloParentStatus = $bindable(''),
        fourPsStatus = $bindable(''),
        culturalGroupSuggestions = [],
        errors = {},
        disabled = false,
        readonly = false,
    } = $props();


    const options = [
        { value: 'yes', label: 'Yes' },
        { value: 'no', label: 'No' },
        { value: 'prefer_not_to_disclose', label: 'Prefer not to disclose' },
    ];
</script>

<section class="space-y-4">
    <div class="border-b pb-2">
        <h2 class="text-base font-semibold leading-7">
            Applicant Status Declarations
        </h2>
        <p class="text-xs text-muted-foreground">
            Choose one response for each question. You may choose &ldquo;Prefer not to disclose.&rdquo; Your responses do not affect exam scoring or admission eligibility.
        </p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <!-- Cultural Minority -->
        <div class="space-y-1.5">
            <Label for="indigenous_peoples_status" class="text-sm font-medium">
                Member of Cultural Minority
            </Label>
            <p id="indigenous_peoples_status-help" class="text-[11px] text-muted-foreground">
                Do you identify as a member of a Cultural Minority / Indigenous Peoples (IP) group?
            </p>
            {#if readonly}
                <div class="flex h-11 w-full items-center rounded-md border border-input bg-muted/20 px-3 py-2 text-sm text-foreground">
                    {options.find((o) => o.value === (indigenousPeoplesStatus || ''))?.label || 'Unanswered'}
                </div>
            {:else}
                <select
                    id="indigenous_peoples_status"
                    name="indigenous_peoples_status"
                    bind:value={indigenousPeoplesStatus}
                    {disabled}
                    aria-invalid={Boolean(errors.indigenous_peoples_status)}
                    aria-describedby={errors.indigenous_peoples_status ? 'indigenous_peoples_status-help indigenous_peoples_status-error' : 'indigenous_peoples_status-help'}
                    class="flex h-11 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <option value="" disabled hidden>Select an option</option>
                    {#each options as opt}
                        <option value={opt.value}>{opt.label}</option>
                    {/each}
                </select>
            {/if}
            {#if errors.indigenous_peoples_status}
                <p id="indigenous_peoples_status-error" role="alert" class="text-xs text-destructive">{errors.indigenous_peoples_status}</p>
            {/if}

            {#if indigenousPeoplesStatus === 'yes'}
                <div class="pt-2">
                    {#if readonly}
                        <div class="space-y-1.5">
                            <span class="text-xs text-muted-foreground font-medium">Cultural Minority Group</span>
                            <div class="flex h-11 w-full items-center rounded-md border border-input bg-muted/20 px-3 py-2 text-sm text-foreground">
                                {culturalMinorityGroup || 'Not specified'}
                            </div>
                        </div>
                    {:else}
                        <ApplicantIntakeSuggestionInput
                            id="cultural_minority_group"
                            label="If yes, specify your cultural minority group"
                            placeholder="e.g. Kankanaey, Tingguian, Bago, Ibaloi"
                            maxLength={255}
                            bind:value={culturalMinorityGroup}
                            suggestions={culturalGroupSuggestions}
                            {disabled}
                            error={errors.cultural_minority_group}
                        />
                    {/if}
                </div>
            {/if}
        </div>

        <!-- PWD -->
        <div class="space-y-1.5">
            <Label for="pwd_status" class="text-sm font-medium">
                Person with Disability (PWD)
            </Label>
            <p id="pwd_status-help" class="text-[11px] text-muted-foreground">
                Do you identify as a Person with Disability?
            </p>
            {#if readonly}
                <div class="flex h-11 w-full items-center rounded-md border border-input bg-muted/20 px-3 py-2 text-sm text-foreground">
                    {options.find((o) => o.value === (pwdStatus || ''))?.label || 'Unanswered'}
                </div>
            {:else}
                <select
                    id="pwd_status"
                    name="pwd_status"
                    bind:value={pwdStatus}
                    {disabled}
                    aria-invalid={Boolean(errors.pwd_status)}
                    aria-describedby={errors.pwd_status ? 'pwd_status-help pwd_status-error' : 'pwd_status-help'}
                    class="flex h-11 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <option value="" disabled hidden>Select an option</option>
                    {#each options as opt}
                        <option value={opt.value}>{opt.label}</option>
                    {/each}
                </select>
            {/if}
            {#if errors.pwd_status}
                <p id="pwd_status-error" role="alert" class="text-xs text-destructive">{errors.pwd_status}</p>
            {/if}
        </div>

        <!-- Solo Parent -->
        <div class="space-y-1.5">
            <Label for="solo_parent_status" class="text-sm font-medium">
                Solo Parent
            </Label>
            <p id="solo_parent_status-help" class="text-[11px] text-muted-foreground">
                Are you a solo parent?
            </p>
            {#if readonly}
                <div class="flex h-11 w-full items-center rounded-md border border-input bg-muted/20 px-3 py-2 text-sm text-foreground">
                    {options.find((o) => o.value === (soloParentStatus || ''))?.label || 'Unanswered'}
                </div>
            {:else}
                <select
                    id="solo_parent_status"
                    name="solo_parent_status"
                    bind:value={soloParentStatus}
                    {disabled}
                    aria-invalid={Boolean(errors.solo_parent_status)}
                    aria-describedby={errors.solo_parent_status ? 'solo_parent_status-help solo_parent_status-error' : 'solo_parent_status-help'}
                    class="flex h-11 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <option value="" disabled hidden>Select an option</option>
                    {#each options as opt}
                        <option value={opt.value}>{opt.label}</option>
                    {/each}
                </select>
            {/if}
            {#if errors.solo_parent_status}
                <p id="solo_parent_status-error" role="alert" class="text-xs text-destructive">{errors.solo_parent_status}</p>
            {/if}
        </div>

        <!-- 4Ps Beneficiary -->
        <div class="space-y-1.5">
            <Label for="four_ps_status" class="text-sm font-medium">
                4Ps Beneficiary
            </Label>
            <p id="four_ps_status-help" class="text-[11px] text-muted-foreground">
                Are you a registered 4Ps (Pantawid Pamilya) beneficiary?
            </p>
            {#if readonly}
                <div class="flex h-11 w-full items-center rounded-md border border-input bg-muted/20 px-3 py-2 text-sm text-foreground">
                    {options.find((o) => o.value === (fourPsStatus || ''))?.label || 'Unanswered'}
                </div>
            {:else}
                <select
                    id="four_ps_status"
                    name="four_ps_status"
                    bind:value={fourPsStatus}
                    {disabled}
                    aria-invalid={Boolean(errors.four_ps_status)}
                    aria-describedby={errors.four_ps_status ? 'four_ps_status-help four_ps_status-error' : 'four_ps_status-help'}
                    class="flex h-11 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <option value="" disabled hidden>Select an option</option>
                    {#each options as opt}
                        <option value={opt.value}>{opt.label}</option>
                    {/each}
                </select>
            {/if}
            {#if errors.four_ps_status}
                <p id="four_ps_status-error" role="alert" class="text-xs text-destructive">{errors.four_ps_status}</p>
            {/if}
        </div>
    </div>
</section>
