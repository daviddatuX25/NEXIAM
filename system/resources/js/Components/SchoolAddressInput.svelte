<script lang="ts">
    import PhilippineAddressSelector from '@/Components/PhilippineAddressSelector.svelte';
    import { Input } from '@/Components/ui/input';
    import { Label } from '@/Components/ui/label';
    import type { AddressProvider } from '@/lib/address/types';

    interface Props {
        id: string;
        label: string;
        value?: string;
        error?: string;
        disabled?: boolean;
        required?: boolean;
        provider?: AddressProvider;
    }

    let {
        id,
        label,
        value = $bindable(''),
        error = '',
        disabled = false,
        required = true,
        provider,
    }: Props = $props();

    let addressLine = $state('');
    let city = $state('');
    let province = $state('');
    let zipCode = $state('');
    let lastSnapshot = $state('');
    let useCustomFieldOnly = $state(Boolean((value ?? '').trim()));

    $effect(() => {
        const trimmed = (value ?? '').trim();
        if (trimmed && trimmed !== lastSnapshot && !addressLine && !city && !province) {
            useCustomFieldOnly = true;
        }
    });

    function updateSnapshot(payload: {
        address_line: string;
        city: string;
        province: string;
        zip_code: string;
    }): void {
        zipCode = payload.city ? payload.zip_code : '';
        const nextValue = [payload.address_line, payload.city, payload.province, zipCode]
            .map((part) => part.trim())
            .filter(Boolean)
            .join(', ');
        lastSnapshot = nextValue;
        value = nextValue;
    }
</script>

<div class="space-y-3">
    <div class="space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <Label for={id}
                >{label}{#if required}<span
                        class="text-destructive"
                        aria-hidden="true"
                    >
                        *</span
                    >{/if}</Label
            >
            <button
                type="button"
                onclick={() => (useCustomFieldOnly = !useCustomFieldOnly)}
                class="text-xs font-semibold text-primary hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
            >
                {useCustomFieldOnly ? 'Pick locality from list' : 'Type custom address only'}
            </button>
        </div>
        <Input
            {id}
            type="text"
            bind:value
            oninput={() => {
                useCustomFieldOnly = true;
            }}
            maxlength={500}
            {disabled}
            {required}
            aria-invalid={error ? 'true' : undefined}
            aria-describedby={error ? `${id}-error` : undefined}
            placeholder="Enter the school address, or pick locality below"
            class="min-h-11"
        />
        {#if error}
            <p id="{id}-error" class="text-destructive text-xs" role="alert">
                {error}
            </p>
        {/if}
    </div>

    {#if !useCustomFieldOnly}
        <div class="rounded-lg border border-border bg-muted/50 p-3.5 space-y-2">
            <p class="text-muted-foreground text-xs">
                Choose the school’s region, province, and city below to fill the address field above automatically.
            </p>
            <PhilippineAddressSelector
                idPrefix="{id}-ph-address"
                bind:address_line={addressLine}
                bind:city
                bind:province
                bind:zip_code={zipCode}
                showHeader={false}
                showPreview={false}
                allowManual={false}
                required={false}
                {disabled}
                {provider}
                onChange={updateSnapshot}
            />
        </div>
    {/if}
</div>
