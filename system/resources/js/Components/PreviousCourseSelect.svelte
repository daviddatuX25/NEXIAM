<script lang="ts">
    import { Label } from '@/Components/ui/label';

    export interface PreviousCourseSuggestion {
        key: string;
        label: string;
        aliases: string[];
    }

    interface Props {
        id: string;
        label: string;
        suggestions: readonly PreviousCourseSuggestion[];
        value?: string;
        required?: boolean;
        error?: string | null;
        disabled?: boolean;
    }

    let {
        id,
        label,
        suggestions,
        value = $bindable(''),
        required = false,
        error = null,
        disabled = false,
    }: Props = $props();

    const otherValue = 'other';
    let selected = $state('');
    let customValue = $state('');
    let restoredValue = $state('');

    $effect(() => {
        const currentValue = value;
        const match = suggestions.find((suggestion) => suggestion.label === currentValue);

        if (match) {
            selected = match.key;
            customValue = '';
            restoredValue = '';
        } else if (currentValue && selected !== otherValue) {
            selected = '';
            restoredValue = currentValue;
            customValue = '';
        }
    });

    function changeSelection(event: Event): void {
        const nextSelection = (event.currentTarget as HTMLSelectElement).value;
        selected = nextSelection;

        if (nextSelection === otherValue) {
            customValue = restoredValue;
            restoredValue = '';
            value = customValue;
            return;
        }

        restoredValue = '';
        customValue = '';
        value = suggestions.find((suggestion) => suggestion.key === nextSelection)?.label ?? '';
    }

    function changeCustomValue(event: Event): void {
        customValue = (event.currentTarget as HTMLInputElement).value;
        value = customValue;
    }
</script>

<div class="space-y-2">
    <Label for={id}>{label}{#if required}<span class="text-destructive" aria-hidden="true"> *</span>{/if}</Label>
    {#if restoredValue}
        <p class="text-muted-foreground text-xs">Previously entered: {restoredValue}. Choose Other / not listed to keep it, or select a listed course.</p>
    {/if}
    <select
        {id}
        value={selected}
        required={required && selected === ''}
        disabled={disabled}
        aria-invalid={Boolean(error)}
        aria-describedby={error ? `${id}-error` : undefined}
        class="border-input bg-background flex min-h-[44px] w-full min-w-0 rounded-md border px-3 text-sm"
        onchange={changeSelection}
    >
        <option value="">Select {label.toLowerCase()}</option>
        {#each suggestions as suggestion (suggestion.key)}
            <option value={suggestion.key}>{suggestion.label}</option>
        {/each}
        <option value={otherValue}>Other / not listed</option>
    </select>
    {#if selected === otherValue}
        <input
            id={`${id}-other`}
            type="text"
            value={customValue}
            required={required}
            maxlength="255"
            disabled={disabled}
            class="border-input min-h-[44px] w-full rounded-md border px-3 text-sm"
            placeholder="Enter the actual course name"
            aria-label={`Other ${label.toLowerCase()}`}
            oninput={changeCustomValue}
        />
    {/if}
    {#if error}<p id={`${id}-error`} class="text-destructive text-sm" role="alert">{error}</p>{/if}
</div>
