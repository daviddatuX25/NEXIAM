<script lang="ts">
    import { tick } from 'svelte';
    import { onDestroy } from 'svelte';
    import { Input } from '@/Components/ui/input';
    import { Label } from '@/Components/ui/label';
    import {
        filterApplicantIntakeSuggestions,
        type ApplicantIntakeSuggestion,
    } from '@/lib/applicant-intake-suggestions';

    interface Props {
        id: string;
        label: string;
        value?: string;
        suggestions?: readonly ApplicantIntakeSuggestion[];
        helperText?: string;
        error?: string | null;
        placeholder?: string;
        maxLength?: number;
        disabled?: boolean;
        required?: boolean;
        resultLimit?: number;
        optionsUrl?: string;
        initialNextCursor?: number | null;
        onselect?: (suggestion: ApplicantIntakeSuggestion) => void;
    }

    type SuggestionPage = {
        items: ApplicantIntakeSuggestion[];
        next_cursor: number | null;
    };
    let {
        id,
        value = $bindable(''),
        label,
        suggestions = [],
        helperText = '',
        error = null,
        placeholder = '',
        maxLength = undefined,
        disabled = false,
        required = false,
        resultLimit = 8,
        optionsUrl = '',
        initialNextCursor = null,
        onselect = () => {},
    }: Props = $props();

    let isOpen = $state(false);
    let activeIndex = $state(-1);
    let remoteSuggestions = $state<ApplicantIntakeSuggestion[]>([
        ...suggestions,
    ]);
    let nextCursor = $state<number | null>(initialNextCursor);
    let lookupLoading = $state(false);
    let lookupError = $state('');
    let requestSequence = 0;
    let activeRequest: AbortController | null = null;
    let searchTimer: ReturnType<typeof setTimeout> | null = null;
    const remoteLookupEnabled = $derived(
        Boolean(optionsUrl && initialNextCursor !== null),
    );

    $effect(() => {
        remoteSuggestions = [...suggestions];
        nextCursor = initialNextCursor;
    });

    onDestroy(() => {
        if (searchTimer !== null) clearTimeout(searchTimer);
        activeRequest?.abort();
    });

    $effect(() => {
        if (disabled) {
            isOpen = false;
            activeIndex = -1;
        }
    });

    const listboxId = $derived(`${id}-suggestions`);
    const helperId = $derived(`${id}-help`);
    const errorId = $derived(`${id}-error`);
    const matchingSuggestions = $derived(
        remoteLookupEnabled
            ? remoteSuggestions
            : filterApplicantIntakeSuggestions(suggestions, value, resultLimit),
    );
    const typedValue = $derived(value.trim());
    const hasCustomChoice = $derived(
        typedValue.length > 0 &&
            !matchingSuggestions.some(
                (suggestion) =>
                    suggestion.label.trim().toLowerCase() ===
                    typedValue.toLowerCase(),
            ),
    );
    const choiceCount = $derived(
        matchingSuggestions.length + (hasCustomChoice ? 1 : 0),
    );
    const activeDescendant = $derived.by(() => {
        if (activeIndex < 0) {
            return undefined;
        }

        if (activeIndex < matchingSuggestions.length) {
            return `${listboxId}-option-${matchingSuggestions[activeIndex].key}`;
        }

        return hasCustomChoice && activeIndex === matchingSuggestions.length
            ? `${listboxId}-custom`
            : undefined;
    });
    const descriptionIds = $derived(
        [helperText ? helperId : null, error ? errorId : null]
            .filter(Boolean)
            .join(' ') || undefined,
    );
    const resultAnnouncement = $derived.by(() => {
        if (!isOpen) {
            return '';
        }
        if (lookupLoading) {
            return 'Searching school suggestions.';
        }
        if (matchingSuggestions.length === 0) {
            return 'No suggested matches. You can submit your entered text.';
        }

        return `${matchingSuggestions.length} suggestions available. ${hasCustomChoice ? 'You can also use your entered text.' : ''}`;
    });
    $effect(() => {
        const activeOptionId = activeDescendant;

        if (activeOptionId) {
            void tick().then(() => {
                document
                    .getElementById(activeOptionId)
                    ?.scrollIntoView?.({ block: 'nearest' });
            });
        }
    });

    async function loadSuggestions(
        cursor: number | null = null,
    ): Promise<void> {
        if (!remoteLookupEnabled) return;
        const sequence = ++requestSequence;
        activeRequest?.abort();
        const controller = new AbortController();
        activeRequest = controller;
        const query = new URLSearchParams({ limit: '25' });
        const search = value.trim();
        if (search) query.set('search', search);
        if (cursor !== null) query.set('cursor', String(cursor));
        const separator = optionsUrl.includes('?') ? '&' : '?';
        lookupLoading = true;
        lookupError = '';

        try {
            const response = await fetch(
                `${optionsUrl}${separator}${query.toString()}`,
                {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                },
            );
            if (!response.ok)
                throw new Error('School suggestions could not be loaded.');

            const result = (await response.json()) as SuggestionPage;
            if (sequence !== requestSequence) return;
            remoteSuggestions = result.items;
            nextCursor = result.next_cursor;
        } catch (cause) {
            if (sequence === requestSequence && !controller.signal.aborted) {
                lookupError =
                    cause instanceof Error
                        ? cause.message
                        : 'School suggestions could not be loaded.';
            }
        } finally {
            if (sequence === requestSequence) lookupLoading = false;
        }
    }

    function handleInput(event: Event): void {
        if (disabled) return;
        value = (event.currentTarget as HTMLInputElement).value;
        if (remoteLookupEnabled) {
            if (searchTimer !== null) clearTimeout(searchTimer);
            activeRequest?.abort();
            requestSequence += 1;
            lookupLoading = false;
            lookupError = '';
            if (value.trim() === '') {
                remoteSuggestions = [...suggestions];
                nextCursor = initialNextCursor;
            } else {
                remoteSuggestions = [];
                nextCursor = null;
                searchTimer = setTimeout(() => {
                    searchTimer = null;
                    void loadSuggestions();
                }, 180);
            }
        }
        isOpen = choiceCount > 0;
        activeIndex = -1;
    }

    function handleFocus(): void {
        if (disabled) return;
        isOpen = choiceCount > 0;
    }

    function handleBlur(event: FocusEvent): void {
        const nextFocus = event.relatedTarget;
        if (
            nextFocus instanceof HTMLElement &&
            nextFocus.dataset.schoolSuggestionMore === 'true'
        ) {
            return;
        }
        setTimeout(() => {
            isOpen = false;
            activeIndex = -1;
        }, 0);
    }

    function handleKeydown(event: KeyboardEvent): void {
        if (disabled) {
            isOpen = false;
            activeIndex = -1;
            return;
        }

        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            if (choiceCount === 0) {
                isOpen = value.trim().length > 0;
                return;
            }

            event.preventDefault();
            isOpen = true;
            const direction = event.key === 'ArrowDown' ? 1 : -1;
            activeIndex =
                activeIndex < 0
                    ? direction > 0
                        ? 0
                        : choiceCount - 1
                    : (activeIndex + direction + choiceCount) % choiceCount;
            return;
        }

        if (event.key === 'Enter' && isOpen && activeIndex >= 0) {
            event.preventDefault();
            if (activeIndex < matchingSuggestions.length) {
                chooseSuggestion(matchingSuggestions[activeIndex]);
            } else if (
                hasCustomChoice &&
                activeIndex === matchingSuggestions.length
            ) {
                chooseTypedValue();
            }

            return;
        }

        if (event.key === 'Escape' && isOpen) {
            event.preventDefault();
            isOpen = false;
            activeIndex = -1;
            return;
        }

        if (event.key === 'Tab') {
            isOpen = false;
            activeIndex = -1;
        }
    }

    function chooseSuggestion(suggestion: ApplicantIntakeSuggestion): void {
        if (disabled) return;
        value = suggestion.label;
        onselect(suggestion);
        isOpen = false;
        activeIndex = -1;
    }

    function chooseTypedValue(): void {
        if (disabled) return;
        isOpen = false;
        activeIndex = -1;
    }
</script>

<div class="space-y-2">
    <Label for={id} class=""
        >{label}{#if required}
            <span class="text-destructive">*</span>{/if}</Label
    >
    <Input
        {id}
        {disabled}
        type="text"
        role="combobox"
        bind:value
        autocomplete="off"
        maxlength={maxLength}
        {placeholder}
        {required}
        aria-autocomplete="list"
        aria-haspopup="listbox"
        aria-expanded={isOpen}
        aria-controls={listboxId}
        aria-activedescendant={activeDescendant}
        aria-invalid={Boolean(error)}
        aria-describedby={descriptionIds}
        class="min-h-11"
        oninput={handleInput}
        onfocus={handleFocus}
        onclick={handleFocus}
        onblur={handleBlur}
        onkeydown={handleKeydown}
    />
    {#if helperText}
        <p id={helperId} class="text-muted-foreground text-xs">
            {helperText}
        </p>
    {/if}
    {#if error}
        <p id={errorId} class="text-destructive text-sm" role="alert">
            {error}
        </p>
    {/if}
    <p class="sr-only" role="status" aria-live="polite">
        {resultAnnouncement}
    </p>
    {#if isOpen && !disabled}
        <div
            id={listboxId}
            role="listbox"
            aria-label={`${label} suggestions`}
            class="border-border bg-popover text-popover-foreground max-h-64 overflow-y-auto rounded-md border p-1 shadow-md"
        >
            {#each matchingSuggestions as suggestion, index (suggestion.key)}
                <button
                    type="button"
                    id={`${listboxId}-option-${suggestion.key}`}
                    role="option"
                    aria-selected={activeIndex === index}
                    {disabled}
                    tabindex="-1"
                    class="hover:bg-accent hover:text-accent-foreground flex w-full flex-col items-start rounded-sm px-2 py-2 text-left text-sm"
                    class:bg-accent={activeIndex === index}
                    onpointerdown={(event) => event.preventDefault()}
                    onpointerenter={() => (activeIndex = index)}
                    onclick={() => chooseSuggestion(suggestion)}
                >
                    <span>{suggestion.label}</span>
                    {#if suggestion.address}
                        <span class="text-muted-foreground text-xs"
                            >{suggestion.address}</span
                        >
                    {/if}
                </button>
            {/each}
            {#if hasCustomChoice}
                <button
                    type="button"
                    id={`${listboxId}-custom`}
                    role="option"
                    aria-selected={activeIndex === matchingSuggestions.length}
                    {disabled}
                    tabindex="-1"
                    class="hover:bg-accent hover:text-accent-foreground flex w-full items-center rounded-sm px-2 py-2 text-left text-sm"
                    class:bg-accent={activeIndex === matchingSuggestions.length}
                    onpointerdown={(event) => event.preventDefault()}
                    onpointerenter={() =>
                        (activeIndex = matchingSuggestions.length)}
                    onclick={chooseTypedValue}
                >
                    Use entered text: {value}
                </button>
            {/if}
        </div>
    {/if}
    {#if isOpen && optionsUrl && nextCursor !== null}
        <button
            type="button"
            data-school-suggestion-more="true"
            class="border-border bg-background text-foreground inline-flex min-h-11 items-center rounded-md border px-3 text-sm"
            disabled={disabled || lookupLoading}
            onpointerdown={(event) => event.preventDefault()}
            onclick={() => void loadSuggestions(nextCursor)}
            onblur={() => {
                isOpen = false;
                activeIndex = -1;
            }}>Load more school suggestions</button
        >
    {/if}
    {#if lookupLoading}<p class="text-muted-foreground text-sm" role="status">
            Searching school suggestions…
        </p>{/if}
    {#if lookupError}<p class="text-destructive text-sm" role="alert">
            {lookupError} You can still enter the school name.
        </p>{/if}
</div>
