<script>
    import { Link, router, usePage } from '@inertiajs/svelte';
    import { onMount, tick, untrack } from 'svelte';
    import { ChevronLeft, Ellipsis } from 'lucide-svelte';
    import { Button } from '@/Components/ui/button';
    import { Badge } from '@/Components/ui/badge';
    import * as DropdownMenu from '@/Components/ui/dropdown-menu';
    import { SvelteURLSearchParams } from 'svelte/reactivity';
    import StaffLayout from '@/Pages/Staff/StaffLayout.svelte';
    import CaseConversation from '@/Components/Admission/CaseConversation.svelte';
    import CaseConversationStarter from '@/Components/Admission/CaseConversationStarter.svelte';
    import OfficeInquiryWorkspace from '@/Components/Admission/OfficeInquiryWorkspace.svelte';
    import CommunicationsGuideTrigger from '@/Components/kit/Walkthrough/CommunicationsGuideTrigger.svelte';
    import OfficeCoordinationWorkspace from '@/Pages/Messages/OfficeCoordinationWorkspace.svelte';
    import GovernanceMessageWorkspace from '@/Pages/Messages/GovernanceMessageWorkspace.svelte';

    import { formatManilaDateTime } from '@/lib/date-utils';
    import { subscribeRealtimePulse } from '@/lib/realtime-pulse.svelte';
    const manilaInboxTimeFormatter = new Intl.DateTimeFormat('en-PH', {
        timeZone: 'Asia/Manila',
        hour: 'numeric',
        minute: '2-digit',
    });
    let props = $props();
    const page = usePage();
    const inboxRows = $derived(props.inbox?.rows ?? []);
    const activeMessage = $derived(props.selected_message ?? null);
    const startRequested = $derived(Boolean(props.start_requested));
    let navigationLock = $state({ typedId: null, sources: {} });
    const actorScopeKey = $derived(
        [
            page.props.auth?.user?.id ?? '',
            page.props.auth?.staff_inactivity_generation ?? '',
            props.principal_key ?? '',
            page.props.practice_workspace?.id ?? '',
        ].join(':'),
    );
    $effect(() => {
        const scope = actorScopeKey;
        if (scope !== retainedScope) {
            retainedScope = scope;
            navigationLock = { typedId: null, sources: {} };
        }
    });
    const displayedMessage = $derived(activeMessage);
    const showConversation = $derived(
        Boolean(activeMessage && !props.list_mode),
    );
    $effect(() => {
        if (!displayedMessage && !startRequested) {
            navigationLock = { typedId: null, sources: {} };
        } else if (
            displayedMessage &&
            navigationLock.typedId &&
            navigationLock.typedId !== displayedMessage.typed_id
        ) {
            navigationLock = {
                typedId: displayedMessage.typed_id,
                sources: {},
            };
        }
    });
    let liveHeader = $state(null);
    let actionsOpen = $state(false);

    const headerKey = $derived(
        `${actorScopeKey}\u0000${displayedMessage?.typed_id ?? ''}`,
    );

    function handleHeaderState(state) {
        if (state.key === headerKey) {
            liveHeader = state;
        }
    }

    $effect(() => {
        const key = headerKey;
        untrack(() => {
            actionsOpen = false;
            liveHeader = null;
        });
    });

    const displayedStatusText = $derived(
        liveHeader?.status
            ? liveHeader.status.replaceAll('_', ' ')
            : activeStatus
              ? activeStatus.replaceAll('_', ' ')
              : '',
    );
    const activeInboxRow = $derived(
        inboxRows.find((row) => row.typed_id === displayedMessage?.typed_id) ??
            null,
    );
    const activeTitle = $derived(
        activeInboxRow?.title ??
            displayedMessage?.payload?.thread?.subject ??
            displayedMessage?.payload?.conversation?.subject ??
            displayedMessage?.payload?.subject ??
            displayedMessage?.typed_id ??
            '',
    );
    const activeAudience = $derived(
        activeInboxRow?.audience ??
            (displayedMessage?.type === 'offices'
                ? 'With applicant'
                : displayedMessage?.type === 'case_threads' &&
                    displayedMessage?.payload?.thread?.thread_type ===
                        'applicant_support'
                  ? 'With applicant'
                  : 'Staff only'),
    );
    const activeParticipants = $derived(
        activeInboxRow?.participants ??
            (displayedMessage?.type === 'coordination'
                ? `${displayedMessage.payload?.conversation?.origin_office ?? ''} → ${displayedMessage.payload?.conversation?.recipient_office ?? ''}`
                : displayedMessage?.type === 'governance'
                  ? `${displayedMessage.payload?.program?.name ?? displayedMessage.payload?.program?.code ?? ''} · ${displayedMessage.payload?.cycle?.name ?? ''}`
                  : (displayedMessage?.payload?.thread?.applicant
                        ?.display_name ?? '')),
    );
    const activeContextUrl = $derived(
        activeInboxRow?.context_url ??
            displayedMessage?.payload?.context?.url ??
            displayedMessage?.payload?.conversation?.context?.url ??
            displayedMessage?.payload?.context_url ??
            displayedMessage?.payload?.case_record_url ??
            null,
    );
    const activeStatus = $derived(
        activeInboxRow?.status ??
            displayedMessage?.payload?.conversation?.status ??
            displayedMessage?.payload?.thread?.status ??
            '',
    );
    let inboxHeading = $state(null);
    let navigationError = $state('');
    let messageHeading = $state(null);
    let retainedScope = null;
    let lastFocusIdentity = null;

    $effect(() => {
        const currentId = activeMessage?.typed_id ?? null;
        const focusIdentity = `${currentId ?? (startRequested ? `start:${props.group}` : '')}:${props.list_mode ? 'list' : 'detail'}`;
        if (focusIdentity === lastFocusIdentity) return;
        lastFocusIdentity = focusIdentity;
        void tick().then(() => {
            if (
                typeof matchMedia !== 'function' ||
                !matchMedia('(max-width: 1023px)').matches
            )
                return;
            if (currentId && props.list_mode) {
                const rowLink = Array.from(
                    document.querySelectorAll('[data-conversation-id]'),
                ).find(
                    (link) =>
                        link.getAttribute('data-conversation-id') === currentId,
                );
                if (rowLink) {
                    rowLink.focus({ preventScroll: true });
                    rowLink.scrollIntoView?.({ block: 'nearest' });
                    return;
                }
                const returnLink = document.querySelector(
                    '[data-return-to-current-conversation]',
                );
                (returnLink ?? inboxHeading)?.focus({ preventScroll: true });
                return;
            }
            const target =
                currentId || startRequested ? messageHeading : inboxHeading;
            target?.focus({ preventScroll: true });
        });
    });
    const startContext = $derived(
        props.group === 'case_threads' ? props.start_context : null,
    );
    const starterProgramCode = $derived(
        props.program_context?.program_code ?? '',
    );
    const starterAudience = 'internal_ph_guidance';
    const starterPrincipalContext = $derived(
        [
            props.principal_key ?? '',
            page.props.auth?.user?.id ?? '',
            page.props.auth?.staff_inactivity_generation ?? '',
            page.props.practice_workspace?.id ?? '',
            props.group ?? '',
            startContext?.cycle_code ?? '',
            props.program_context?.program_code ?? '',
        ].join(':'),
    );

    let navigating = false;
    function refreshMessages() {
        if (navigating) return;
        router.reload({
            only: [
                'inbox',
                'selected_message',
                'messages_capabilities',
                'navigation_badges',
                'governance_rows',
                'governance_contexts',
            ],
            preserveState: true,
            preserveScroll: true,
        });
    }
    onMount(() => {
        const removeStartListener = router.on('start', () => {
            navigating = true;
        });
        const removeFinishListener = router.on('finish', () => {
            navigating = false;
        });
        const unsubscribe = subscribeRealtimePulse(
            'messaging',
            refreshMessages,
        );

        return () => {
            unsubscribe();
            removeStartListener();
            removeFinishListener();
        };
    });

    function startUrl(group) {
        const params = new SvelteURLSearchParams();
        params.set('group', group);
        params.set('start', 'true');
        if (props.inbox?.filters?.filter)
            params.set('filter', props.inbox.filters.filter);
        if (props.inbox?.filters?.search)
            params.set('search', props.inbox.filters.search);
        const cursor = new SvelteURLSearchParams(
            page.url.split('?')[1] ?? '',
        ).get('inbox_cursor');
        if (cursor) params.set('inbox_cursor', cursor);
        return `${props.urls.index.split('?')[0]}?${params.toString()}`;
    }

    function applyInboxFilters(event) {
        if (!guardMessageNavigation(event)) return;
        event.preventDefault();
        const formData = new FormData(event.currentTarget);
        const selectedFilter = String(formData.get('filter') ?? '');
        router.get(
            props.urls.index.split('?')[0],
            {
                filter: selectedFilter || props.inbox.filters?.filter || 'all',
                search: String(formData.get('search') ?? ''),
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }
    function applyQuickFilter(filter, event) {
        if (!guardMessageNavigation(event)) return;
        router.get(
            props.urls.index.split('?')[0],
            {
                filter,
                search: props.inbox.filters?.search ?? '',
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }
    function selectedConversationUrl() {
        const params = new SvelteURLSearchParams(page.url.split('?')[1] ?? '');
        params.delete('view');
        params.delete('start');
        const query = params.toString();
        return `${page.url.split('?')[0]}${query ? `?${query}` : ''}`;
    }
    function inboxReturnUrl() {
        const params = new SvelteURLSearchParams(page.url.split('?')[1] ?? '');
        params.set('filter', props.inbox?.filters?.filter ?? 'all');
        params.set('search', props.inbox?.filters?.search ?? '');
        params.delete('start');
        params.set('view', 'list');
        return `${page.url.split('?')[0]}?${params.toString()}`;
    }
    function updateNavigationState(typedId, state) {
        const source = state?.source ?? 'conversation';
        const locked = Boolean(state?.locked);
        if (
            navigationLock.typedId === typedId &&
            navigationLock.sources[source] === locked
        )
            return;
        const sources =
            navigationLock.typedId === typedId ? navigationLock.sources : {};
        navigationLock = { typedId, sources: { ...sources, [source]: locked } };
    }

    function guardMessageNavigation(event, nextTypedId = null) {
        const isLocked = Object.values(navigationLock.sources).some(Boolean);
        if (isLocked && nextTypedId !== navigationLock.typedId) {
            event.preventDefault();
            navigationError =
                'Finish the current reply or pending operation before switching conversations.';
            return false;
        }
        navigationError = '';
        return true;
    }
</script>

<StaffLayout breadcrumbs={[{ label: 'Messages' }]}>
    <div class="min-w-0 p-3 sm:p-5" data-xiam-surface="page:Admission/Inquiries/Index">
        <div class="mb-3 flex justify-end">
            <CommunicationsGuideTrigger />
        </div>
        <section
            class="border-border bg-card grid h-[calc(100dvh-10rem)] min-h-[26rem] min-w-0 overflow-hidden rounded-xl border lg:grid-cols-[minmax(18rem,24rem)_minmax(0,1fr)]"
            aria-label="Messages inbox"
        >
            <aside
                data-tour="messages-inbox-pane"
                data-tour-spotlight
                class:hidden={showConversation || startRequested}
                class="border-border bg-muted/20 flex min-h-0 min-w-0 flex-col border-b lg:flex lg:border-r lg:border-b-0"
            >
                <div class="border-border space-y-3 border-b p-4">
                    <div class="flex items-center justify-between gap-2">
                        <h1
                            data-tour="messages-title"
                            data-tour-spotlight={showConversation || startRequested ? undefined : ''}
                            bind:this={inboxHeading}
                            tabindex="-1"
                            class="text-xl font-semibold tracking-tight"
                        >
                            Messages
                        </h1>
                        {#if props.messages_capabilities?.coordination_start || props.messages_capabilities?.case_start || props.groups_available?.governance}
                            <details class="relative">
                                <summary
                                    data-tour="messages-new"
                                    data-tour-spotlight
                                    class="border-border bg-background min-h-11 cursor-pointer rounded-md border px-3 py-2 text-sm font-medium"
                                    >New message</summary
                                >
                                <div
                                    class="border-border bg-card absolute right-0 z-20 mt-2 w-64 rounded-lg border p-2 shadow-lg"
                                >
                                    {#if props.messages_capabilities?.coordination_start}
                                        <Link
                                            onclick={guardMessageNavigation}
                                            preserveState
                                            preserveScroll
                                            href={startUrl('coordination')}
                                            class="hover:bg-muted block min-h-11 rounded px-3 py-2 text-sm"
                                            >Office coordination</Link
                                        >
                                    {/if}
                                    {#if props.messages_capabilities?.case_start}
                                        <Link
                                            onclick={guardMessageNavigation}
                                            preserveState
                                            preserveScroll
                                            href={startUrl('case_threads')}
                                            class="hover:bg-muted block min-h-11 rounded px-3 py-2 text-sm"
                                            >Academic case discussion</Link
                                        >
                                    {/if}
                                    {#if props.groups_available?.governance}
                                        <Link
                                            onclick={guardMessageNavigation}
                                            preserveState
                                            preserveScroll
                                            href={startUrl('governance')}
                                            class="hover:bg-muted block min-h-11 rounded px-3 py-2 text-sm"
                                            >Program discussion context</Link
                                        >
                                    {/if}
                                </div>
                            </details>
                        {/if}
                    </div>
                    <form
                        data-tour="messages-filter-form"
                        data-tour-spotlight
                        data-walkthrough-dirty="false"
                        onsubmit={applyInboxFilters}
                        class="space-y-2"
                    >
                        <label class="sr-only" for="unified-messages-search"
                            >Search conversation subjects</label
                        >
                        <input
                            id="unified-messages-search"
                            name="search"
                            value={props.inbox.filters?.search ?? ''}
                            maxlength="120"
                            placeholder="Search conversations"
                            class="border-input bg-background focus-visible:ring-ring h-11 w-full rounded-md border px-3 text-sm outline-none focus-visible:ring-2"
                        />
                        <div class="flex gap-2">
                            <button
                                type="button"
                                aria-pressed={!props.inbox.filters?.filter ||
                                    props.inbox.filters?.filter === 'all'}
                                onclick={(event) =>
                                    applyQuickFilter('all', event)}
                                class={`min-h-11 flex-1 rounded-md border px-3 py-2 text-sm font-medium ${!props.inbox.filters?.filter || props.inbox.filters?.filter === 'all' ? 'border-primary bg-primary text-primary-foreground' : 'border-border hover:bg-muted'}`}
                                >All</button
                            >
                            <button
                                type="button"
                                aria-pressed={props.inbox.filters?.filter ===
                                    'unread'}
                                onclick={(event) =>
                                    applyQuickFilter('unread', event)}
                                class={`min-h-11 flex-1 rounded-md border px-3 py-2 text-sm font-medium ${props.inbox.filters?.filter === 'unread' ? 'border-primary bg-primary text-primary-foreground' : 'border-border hover:bg-muted'}`}
                                >Unread</button
                            >
                        </div>
                        <div class="flex gap-2">
                            <label class="sr-only" for="unified-messages-filter"
                                >Filter by conversation type</label
                            >
                            <select
                                id="unified-messages-filter"
                                name="filter"
                                value={[
                                    'offices',
                                    'coordination',
                                    'case_threads',
                                    'governance',
                                ].includes(props.inbox.filters?.filter)
                                    ? props.inbox.filters.filter
                                    : ''}
                                class="border-input bg-background h-11 min-w-0 flex-1 rounded-md border px-3 text-sm"
                            >
                                <option value="">Filter by type</option>
                                {#if props.groups_available?.offices}<option
                                        value="offices"
                                        >Applicant inquiries</option
                                    >{/if}
                                {#if props.groups_available?.coordination}<option
                                        value="coordination"
                                        >Office coordination</option
                                    >{/if}
                                {#if props.groups_available?.case_threads}<option
                                        value="case_threads"
                                        >Academic discussions</option
                                    >{/if}
                                {#if props.groups_available?.governance}<option
                                        value="governance"
                                        >Program governance</option
                                    >{/if}
                            </select>
                            <button
                                type="submit"
                                class="border-border hover:bg-muted min-h-11 rounded-md border px-3 text-sm font-medium"
                                >Apply</button
                            >
                        </div>
                    </form>
                    {#if props.list_mode && activeMessage && !activeInboxRow}<Link
                            data-return-to-current-conversation
                            href={selectedConversationUrl()}
                            preserveState
                            preserveScroll
                            class="border-border text-primary block min-h-11 border-t px-4 py-3 text-sm font-medium underline underline-offset-2"
                            >Return to current conversation</Link
                        >{/if}
                </div>
                <div class="min-h-0 flex-1 overflow-y-auto" data-tour="messages-inbox-list" data-tour-spotlight>
                    {#if inboxRows.length === 0}
                        <p class="text-muted-foreground p-5 text-sm">
                            {props.inbox.filters?.filter === 'unread'
                                ? 'No unread conversations in your authorized scope.'
                                : 'No conversations match this view.'}
                        </p>
                    {:else}
                        <ul class="divide-border divide-y">
                            {#each inboxRows as row (row.typed_id)}
                                <li>
                                    <div>
                                        <Link
                                            data-conversation-id={row.typed_id}
                                            onclick={(event) =>
                                                guardMessageNavigation(
                                                    event,
                                                    row.typed_id,
                                                )}
                                            preserveState
                                            preserveScroll
                                            href={row.open_url}
                                            aria-current={displayedMessage?.typed_id ===
                                            row.typed_id
                                                ? 'page'
                                                : undefined}
                                            class={`hover:bg-muted/50 block min-h-20 px-4 py-3 ${displayedMessage?.typed_id === row.typed_id ? 'bg-muted' : ''}`}
                                        >
                                            <span
                                                class="flex items-start justify-between gap-3"
                                            >
                                                <span class="min-w-0">
                                                    <span
                                                        class="block truncate font-medium"
                                                        >{row.title}</span
                                                    >
                                                    <span
                                                        class="text-muted-foreground mt-1 block truncate text-xs"
                                                        >{row.participants}</span
                                                    >
                                                    <span
                                                        class="text-muted-foreground mt-1 block truncate text-sm"
                                                        >{row.sender_is_self
                                                            ? 'You: '
                                                            : row.sender_name
                                                              ? `${row.sender_name}: `
                                                              : ''}{row.preview}</span
                                                    >
                                                    <span
                                                        class="border-border text-muted-foreground mt-1 inline-flex rounded-full border px-2 py-0.5 text-[11px]"
                                                        >{row.audience}</span
                                                    >
                                                </span>
                                                <span
                                                    class="shrink-0 text-right"
                                                >
                                                    {#if row.unread_count > 0}<span
                                                            class="bg-primary text-primary-foreground block rounded-full px-2 py-0.5 text-xs font-semibold"
                                                            >{row.unread_count} unread</span
                                                        >{/if}
                                                    {#if row.activity_at}<time
                                                            class="text-muted-foreground mt-1 block text-[11px] whitespace-nowrap"
                                                            datetime={row.activity_at}
                                                            title={`${formatManilaDateTime(row.activity_at)} PHT`}
                                                            >{manilaInboxTimeFormatter.format(
                                                                new Date(
                                                                    row.activity_at,
                                                                ),
                                                            )} PHT</time
                                                        >{/if}
                                                </span>
                                            </span>
                                        </Link>
                                        {#if row.context_url}<Link
                                                href={row.context_url}
                                                onclick={guardMessageNavigation}
                                                preserveState
                                                preserveScroll
                                                class="text-primary ml-4 text-xs underline underline-offset-2"
                                                >Open context</Link
                                            >{/if}
                                    </div>
                                </li>
                            {/each}
                        </ul>
                    {/if}
                </div>
                {#if props.inbox.next_cursor}
                    <div class="border-border border-t p-3">
                        <Link
                            onclick={guardMessageNavigation}
                            preserveState
                            preserveScroll
                            href={`${props.urls.index.split('?')[0]}?filter=${encodeURIComponent(props.inbox.filters?.filter ?? 'all')}&search=${encodeURIComponent(props.inbox.filters?.search ?? '')}&inbox_cursor=${encodeURIComponent(props.inbox.next_cursor)}`}
                            class="text-primary hover:bg-muted block min-h-11 rounded-md px-3 py-2 text-center text-sm font-medium"
                            >Load older</Link
                        >
                    </div>
                {/if}
            </aside>
            <main
                data-tour="messages-conversation"
                data-tour-spotlight
                class:hidden={!showConversation && !startRequested}
                class={`bg-background flex min-h-0 min-w-0 flex-col lg:flex ${startRequested ? 'overflow-y-auto' : 'overflow-hidden'}`}
            >
                {#if displayedMessage}
                    <header
                        data-tour="messages-thread-header"
                        data-tour-spotlight
                        class="border-border flex min-h-12 min-w-0 items-center justify-between gap-2 border-b px-3 py-2 sm:px-4"
                    >
                        <div class="flex min-w-0 items-center gap-2">
                            <Link
                                preserveState
                                preserveScroll
                                href={inboxReturnUrl()}
                                class="text-muted-foreground hover:bg-muted hover:text-foreground inline-flex min-h-11 min-w-11 items-center justify-center rounded-md p-1.5 lg:hidden"
                                aria-label="Back to messages"
                            >
                                <ChevronLeft class="size-5" />
                                <span class="sr-only">Back to messages</span>
                            </Link>
                            <div class="min-w-0">
                                <div class="flex min-w-0 items-center gap-2">
                                    <h2
                                        bind:this={messageHeading}
                                        tabindex="-1"
                                        class="truncate text-sm font-semibold tracking-tight sm:text-base"
                                    >
                                        {activeTitle}
                                    </h2>
                                    <Badge
                                        variant={activeAudience ===
                                        'With applicant'
                                            ? 'secondary'
                                            : 'outline'}
                                        class="hidden text-[10px] tracking-wider uppercase sm:inline-flex"
                                        >{activeAudience}</Badge
                                    >
                                    {#if displayedStatusText}
                                        <span
                                            class="text-muted-foreground hidden text-xs capitalize sm:inline"
                                            >· {displayedStatusText}</span
                                        >
                                    {/if}
                                </div>
                            </div>
                        </div>
                        <div class="flex shrink-0 items-center gap-1.5">
                            {#if liveHeader?.handling}
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    class="min-h-9 px-2.5 text-xs font-medium"
                                    disabled={liveHeader.handling.disabled}
                                    onclick={liveHeader.handling.run}
                                >
                                    {liveHeader.handling.label}
                                </Button>
                            {/if}
                            <DropdownMenu.Root bind:open={actionsOpen}>
                                <DropdownMenu.Trigger>
                                    {#snippet child({ props })}
                                        <Button
                                            {...props}
                                            type="button"
                                            variant="ghost"
                                            size="icon-sm"
                                            class="min-h-9 min-w-9"
                                            aria-label="Conversation actions"
                                        >
                                            <Ellipsis class="size-4" />
                                        </Button>
                                    {/snippet}
                                </DropdownMenu.Trigger>
                                <DropdownMenu.Portal>
                                    <DropdownMenu.Content
                                        sideOffset={6}
                                        align="end"
                                        collisionPadding={8}
                                        class="w-64"
                                    >
                                        <div
                                            class="text-muted-foreground border-b px-2.5 py-2 text-xs"
                                        >
                                            <p
                                                class="text-foreground truncate font-medium"
                                            >
                                                {activeTitle}
                                            </p>
                                            <p class="truncate">
                                                {activeAudience} · {activeParticipants}
                                            </p>
                                            {#if displayedStatusText}<p
                                                    class="capitalize"
                                                >
                                                    Status: {displayedStatusText}
                                                </p>{/if}
                                        </div>
                                        {#if activeContextUrl}
                                            <DropdownMenu.Item
                                                class="cursor-pointer text-sm"
                                                onSelect={() =>
                                                    router.visit(
                                                        activeContextUrl,
                                                    )}
                                            >
                                                Open context
                                            </DropdownMenu.Item>
                                        {/if}
                                        {#each liveHeader?.actions ?? [] as action (action.id)}
                                            <DropdownMenu.Item
                                                disabled={action.disabled}
                                                class="cursor-pointer text-sm"
                                                onSelect={() => action.run()}
                                            >
                                                {action.label}
                                            </DropdownMenu.Item>
                                        {/each}
                                    </DropdownMenu.Content>
                                </DropdownMenu.Portal>
                            </DropdownMenu.Root>
                        </div>
                    </header>
                    {#if navigationError}<p
                            role="status"
                            class="border-destructive/30 bg-destructive/5 text-destructive mx-4 my-2 rounded-md border p-3 text-sm"
                        >
                            {navigationError}
                        </p>{/if}
                    {#key actorScopeKey}
                        {#if displayedMessage.type === 'coordination'}
                            <OfficeCoordinationWorkspace
                                conversations={props.conversations}
                                selected_coordination={displayedMessage.payload}
                                can_start={false}
                                urls={props.urls}
                                principal_key={props.principal_key}
                                actor_user_id={page.props.auth?.user?.id}
                                embedded={true}
                                headerOwner="messages"
                                headerContextKey={headerKey}
                                onHeaderStateChange={handleHeaderState}
                                onNavigationStateChange={(state) =>
                                    updateNavigationState(
                                        displayedMessage.typed_id,
                                        state,
                                    )}
                                onActivity={refreshMessages}
                            />
                        {:else if displayedMessage.type === 'governance'}
                            <GovernanceMessageWorkspace
                                rows={[
                                    ...(props.governance_rows ?? []).filter(
                                        (row) =>
                                            row.typed_id !==
                                            displayedMessage.typed_id,
                                    ),
                                    displayedMessage.payload,
                                ]}
                                contexts={props.governance_contexts ?? []}
                                topics={props.governance_topics ?? []}
                                selectedTypedId={displayedMessage.typed_id}
                                principalKey={props.principal_key}
                                actorUserId={page.props.auth?.user?.id}
                                mobileView="detail"
                                embedded={true}
                                headerOwner="messages"
                                headerContextKey={headerKey}
                                onHeaderStateChange={handleHeaderState}
                                onNavigationStateChange={(state) =>
                                    updateNavigationState(
                                        displayedMessage.typed_id,
                                        state,
                                    )}
                                onGovernanceActivity={refreshMessages}
                            />
                        {:else if displayedMessage.type === 'case_threads'}
                            <CaseConversation
                                initial={displayedMessage.payload}
                                snapshotUrl={displayedMessage.payload
                                    .snapshot_url}
                                sendUrl={displayedMessage.payload.send_url}
                                readUrl={displayedMessage.payload.read_url}
                                principalContext={displayedMessage.payload
                                    .principal_key}
                                attemptContext={displayedMessage.payload
                                    .attempt_key}
                                embedded={true}
                                headerOwner="messages"
                                headerContextKey={headerKey}
                                onHeaderStateChange={handleHeaderState}
                                onNavigationStateChange={(state) =>
                                    updateNavigationState(
                                        displayedMessage.typed_id,
                                        state,
                                    )}
                            />
                        {:else}
                            <OfficeInquiryWorkspace
                                {...props}
                                initial={displayedMessage.payload}
                                embedded={true}
                                headerOwner="messages"
                                headerContextKey={headerKey}
                                onHeaderStateChange={handleHeaderState}
                                onNavigationStateChange={(state) =>
                                    updateNavigationState(
                                        displayedMessage.typed_id,
                                        state,
                                    )}
                            />
                        {/if}
                    {/key}
                {:else if startRequested && props.group === 'coordination' && props.messages_capabilities?.coordination_start}
                    <div class="border-border border-b px-3 py-2 lg:hidden">
                        <Link
                            onclick={guardMessageNavigation}
                            preserveState
                            preserveScroll
                            href={inboxReturnUrl()}
                            class="text-primary min-h-11 rounded-md px-3 py-2 text-sm font-medium"
                            >← Back to messages</Link
                        >
                    </div>
                    <OfficeCoordinationWorkspace
                        conversations={props.conversations}
                        selected_coordination={null}
                        can_start={true}
                        startOpen={true}
                        urls={props.urls}
                        principal_key={props.principal_key}
                        actor_user_id={page.props.auth?.user?.id}
                        embedded={true}
                        onNavigationStateChange={(state) =>
                            updateNavigationState('start:coordination', state)}
                    />
                {:else if startRequested && props.group === 'case_threads' && startContext}
                    <div class="border-border border-b px-3 py-2 lg:hidden">
                        <Link
                            onclick={guardMessageNavigation}
                            preserveState
                            preserveScroll
                            href={inboxReturnUrl()}
                            class="text-primary min-h-11 rounded-md px-3 py-2 text-sm font-medium"
                            >← Back to messages</Link
                        >
                    </div>
                    <div class="space-y-4 p-4">
                        <h2
                            bind:this={messageHeading}
                            tabindex="-1"
                            class="text-lg font-semibold"
                        >
                            Start an academic case discussion
                        </h2>
                        <CaseConversationStarter
                            programs={startContext.programs ?? []}
                            cycleCode={startContext.cycle_code}
                            principalContext={starterPrincipalContext}
                            initialProgramCode={starterProgramCode}
                            initialAudience={starterAudience}
                            allowApplicantSupport={true}
                            applicantLookupUrl={startContext.lookup_url}
                            destination="messages"
                            destinationUrl={props.urls.index}
                            onNavigationStateChange={(state) =>
                                updateNavigationState('start:case', state)}
                        />
                    </div>
                {:else if startRequested && props.group === 'governance'}
                    <div class="border-border border-b px-3 py-2 lg:hidden">
                        <Link
                            preserveState
                            preserveScroll
                            href={inboxReturnUrl()}
                            class="text-primary min-h-11 rounded-md px-3 py-2 text-sm font-medium"
                            >← Back to messages</Link
                        >
                    </div>
                    <section class="space-y-3 p-4">
                        <h2
                            bind:this={messageHeading}
                            tabindex="-1"
                            class="text-lg font-semibold"
                        >
                            Start a program discussion
                        </h2>
                        <p class="text-muted-foreground text-sm">
                            Choose an authorized program and Academic year
                            context. Discussion creation follows the context's
                            existing topic and permission rules.
                        </p>
                        {#each props.governance_contexts ?? [] as context (context.program.id + ':' + context.cycle.id)}
                            {#if context.context_url}<Link
                                    preserveState
                                    preserveScroll
                                    href={context.context_url}
                                    class="border-border text-primary block min-h-11 rounded-md border px-3 py-2 text-sm underline underline-offset-2"
                                    >Open {context.program.code} · {context
                                        .cycle.name}</Link
                                >{/if}
                        {/each}
                    </section>
                {:else}
                    <div
                        class="text-muted-foreground hidden h-full min-h-80 items-center justify-center p-8 text-center text-sm lg:flex"
                    >
                        Select a conversation to read and reply.
                    </div>
                {/if}
            </main>
        </section>
    </div>
</StaffLayout>
