<script lang="ts">
    import { onMount } from 'svelte';
    import { defaultAddressProvider } from '@/lib/address/ph-address-adapter';
    import type { AddressItem, AddressProvider } from '@/lib/address/types';
    import { Input } from '@/Components/ui/input';
    import { Label } from '@/Components/ui/label';

    interface Props {
        value?: string;
        error?: string | null;
        disabled?: boolean;
        required?: boolean;
        idPrefix?: string;
        provider?: AddressProvider;
    }

    let {
        value = $bindable(''),
        error = null,
        disabled = false,
        required = false,
        idPrefix = 'place-of-birth',
        provider = defaultAddressProvider,
    }: Props = $props();

    let isManual = $state(false);
    let regions = $state<AddressItem[]>([]);
    let provinces = $state<AddressItem[]>([]);
    let cities = $state<AddressItem[]>([]);
    let lookupMessage = $state('');
    let isLoadingRegions = $state(false);
    let isLoadingProvinces = $state(false);
    let isLoadingCities = $state(false);
    let regionGeneration = 0;
    let cityGeneration = 0;

    let selectedRegionCode = $state('');
    let selectedProvinceCode = $state('');
    let selectedCityCode = $state('');
    let manualInput = $state(value || '');
    let lastKnownValue = $state(value || '');

    function setValue(nextValue: string): void {
        lastKnownValue = nextValue;
        value = nextValue;
        if (isManual) {
            manualInput = nextValue;
        }
    }

    // Preserve externally changed values instead of letting stale selector codes represent them.
    $effect(() => {
        const currentValue = value;
        if (currentValue === lastKnownValue) return;
        lastKnownValue = currentValue;
        manualInput = currentValue;
        if (!isManual) {
            regionGeneration++;
            cityGeneration++;
            isLoadingRegions = false;
            isLoadingProvinces = false;
            isLoadingCities = false;
            selectedRegionCode = '';
            selectedProvinceCode = '';
            selectedCityCode = '';
            provinces = [];
            cities = [];
            if (currentValue.trim() !== '') {
                isManual = true;
            }
        }
    });

    onMount(async () => {
        const generation = ++regionGeneration;
        isLoadingRegions = true;
        try {
            regions = await provider.getRegions();
            if (generation !== regionGeneration) return;
            if (regions.length === 0) {
                lookupMessage = 'Philippine location data is unavailable. Enter the birthplace manually.';
                isManual = true;
                return;
            }
            if (value.trim() !== '') {
                isManual = true;
                manualInput = value;
            }
        } catch {
            if (generation !== regionGeneration) return;
            lookupMessage = 'Philippine location data could not be loaded. Enter the birthplace manually.';
            isManual = true;
        } finally {
            if (generation === regionGeneration) isLoadingRegions = false;
        }
    });

    async function handleRegionChange(event: Event): Promise<void> {
        const code = (event.currentTarget as HTMLSelectElement).value;
        const generation = ++regionGeneration;
        cityGeneration++;
        selectedRegionCode = code;
        selectedProvinceCode = '';
        selectedCityCode = '';
        provinces = [];
        cities = [];
        isLoadingCities = false;
        lookupMessage = '';
        setValue('');
        if (!code) {
            isLoadingProvinces = false;
            return;
        }

        isLoadingProvinces = true;
        try {
            const nextProvinces = await provider.getProvinces(code);
            if (generation !== regionGeneration || selectedRegionCode !== code) return;
            provinces = nextProvinces;
            if (provinces.length === 0) {
                lookupMessage = 'No province list is available for this region. Enter the birthplace manually.';
            }
        } catch {
            if (generation !== regionGeneration || selectedRegionCode !== code) return;
            lookupMessage = 'Province data could not be loaded. Enter the birthplace manually.';
        } finally {
            if (generation === regionGeneration) isLoadingProvinces = false;
        }
    }

    async function handleProvinceChange(event: Event): Promise<void> {
        const code = (event.currentTarget as HTMLSelectElement).value;
        const generation = ++cityGeneration;
        selectedProvinceCode = code;
        selectedCityCode = '';
        cities = [];
        lookupMessage = '';
        setValue('');
        if (!code) {
            isLoadingCities = false;
            return;
        }

        isLoadingCities = true;
        try {
            const nextCities = await provider.getCities(code);
            if (generation !== cityGeneration || selectedProvinceCode !== code) return;
            cities = nextCities;
            if (cities.length === 0) {
                lookupMessage = 'No city or municipality list is available for this province. Enter the birthplace manually.';
            }
        } catch {
            if (generation !== cityGeneration || selectedProvinceCode !== code) return;
            lookupMessage = 'City and municipality data could not be loaded. Enter the birthplace manually.';
        } finally {
            if (generation === cityGeneration) isLoadingCities = false;
        }
    }

    function handleCityChange(event: Event): void {
        const code = (event.currentTarget as HTMLSelectElement).value;
        selectedCityCode = code;
        const cityItem = cities.find((city) => city.code === code);
        const provinceItem = provinces.find((province) => province.code === selectedProvinceCode);
        if (cityItem && provinceItem) {
            lookupMessage = '';
            setValue(`${cityItem.name}, ${provinceItem.name}`);
        } else {
            setValue('');
        }
    }

    function toggleManual(): void {
        if (disabled) return;
        isManual = !isManual;
        if (isManual) {
            regionGeneration++;
            cityGeneration++;
            isLoadingRegions = false;
            isLoadingProvinces = false;
            isLoadingCities = false;
            manualInput = value;
            selectedRegionCode = '';
            selectedProvinceCode = '';
            selectedCityCode = '';
            provinces = [];
            cities = [];
        } else {
            lookupMessage = regions.length === 0
                ? 'Philippine location data is unavailable. Enter the birthplace manually.'
                : '';
        }
    }

    function handleManualInput(event: Event): void {
        const text = (event.currentTarget as HTMLInputElement).value;
        manualInput = text;
        setValue(text);
    }

</script>

<div class="space-y-2">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <Label for={isManual ? `${idPrefix}-input` : `${idPrefix}-region`} class="text-sm font-medium min-w-0 flex-1">
            Place of birth (Town/City, Province/Country)
            {#if required}<span class="text-destructive">*</span>{/if}
        </Label>
        <button
            type="button"
            onclick={toggleManual}
            {disabled}
            class="text-xs text-primary hover:underline font-medium cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed inline-flex min-h-11 shrink-0 items-center px-2"
        >
            {#if isManual}
                Use Philippine city/province selector
            {:else}
                Born abroad / enter custom
            {/if}
        </button>
    </div>

    {#if isManual}
        <!-- Custom / International Text Entry -->
        <Input
            id={`${idPrefix}-input`}
            type="text"
            value={manualInput}
            oninput={handleManualInput}
            maxlength={255}
            {disabled}
            {required}
            placeholder="e.g. Tagudin, Ilocos Sur or Toronto, Canada"
            class="min-h-11"
            aria-invalid={Boolean(error)}
            aria-describedby={error ? `${idPrefix}-error` : undefined}
        />
        <p class="text-[11px] text-muted-foreground">
            Enter town/city and province, or country if born outside the Philippines.
        </p>
        {#if lookupMessage}
            <p class="text-muted-foreground text-xs" role="status" aria-live="polite">
                {lookupMessage}
            </p>
        {/if}
    {:else}
        <!-- Structured Philippine Selector -->
        <div class="grid gap-2 sm:grid-cols-3">
            <!-- Region -->
            <div class="space-y-1">
                <Label for={`${idPrefix}-region`} class="text-xs text-muted-foreground font-medium">1. Region</Label>
                <select
                    id={`${idPrefix}-region`}
                    value={selectedRegionCode}
                    onchange={handleRegionChange}
                    disabled={disabled || isLoadingRegions || regions.length === 0}
                    {required}
                    aria-invalid={Boolean(error)}
                    aria-describedby={error ? `${idPrefix}-error` : undefined}
                    class="border-input bg-background focus-visible:ring-ring flex min-h-11 w-full rounded-md border px-3 text-sm focus-visible:ring-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <option value="">{isLoadingRegions ? 'Loading regions…' : 'Select Region'}</option>
                    {#each regions as r (r.code)}
                        <option value={r.code}>{r.name}</option>
                    {/each}
                </select>
            </div>

            <!-- Province -->
            <div class="space-y-1">
                <Label for={`${idPrefix}-province`} class="text-xs text-muted-foreground font-medium">2. Province</Label>
                <select
                    id={`${idPrefix}-province`}
                    value={selectedProvinceCode}
                    onchange={handleProvinceChange}
                    disabled={disabled || isLoadingProvinces || !selectedRegionCode || provinces.length === 0}
                    {required}
                    aria-invalid={Boolean(error)}
                    aria-describedby={error ? `${idPrefix}-error` : undefined}
                    class="border-input bg-background focus-visible:ring-ring flex min-h-11 w-full rounded-md border px-3 text-sm focus-visible:ring-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <option value="">{isLoadingProvinces ? 'Loading provinces…' : 'Select Province'}</option>
                    {#each provinces as p (p.code)}
                        <option value={p.code}>{p.name}</option>
                    {/each}
                </select>
            </div>

            <!-- City / Municipality -->
            <div class="space-y-1">
                <Label for={`${idPrefix}-city`} class="text-xs text-muted-foreground font-medium">3. City / Town</Label>
                <select
                    id={`${idPrefix}-city`}
                    value={selectedCityCode}
                    onchange={handleCityChange}
                    disabled={disabled || isLoadingCities || !selectedProvinceCode || cities.length === 0}
                    {required}
                    aria-invalid={Boolean(error)}
                    aria-describedby={error ? `${idPrefix}-error` : undefined}
                    class="border-input bg-background focus-visible:ring-ring flex min-h-11 w-full rounded-md border px-3 text-sm focus-visible:ring-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <option value="">{isLoadingCities ? 'Loading cities…' : 'Select City/Town'}</option>
                    {#each cities as c (c.code)}
                        <option value={c.code}>{c.name}</option>
                    {/each}
                </select>
            </div>
        </div>
        {#if lookupMessage}
            <p class="text-muted-foreground text-xs" role="status" aria-live="polite">
                {lookupMessage}
            </p>
        {/if}

        {#if value}
            <div class="flex items-center gap-2 rounded-md bg-muted/40 px-3 py-1.5 text-xs text-foreground border border-border/50">
                <span class="text-muted-foreground">Selected Place of Birth:</span>
                <span class="font-medium text-primary">{value}</span>
            </div>
        {/if}
    {/if}

    {#if error}
        <p id={`${idPrefix}-error`} class="text-destructive text-sm" role="alert">{error}</p>
    {/if}
</div>
