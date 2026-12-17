<script>
    import { onDestroy, tick, untrack } from 'svelte';
    import { router, Link } from '@inertiajs/svelte';
    import { Button } from '@/Components/ui/button';
    import { Textarea } from '@/Components/ui/textarea';
    import {
        governanceRequest,
        governanceError,
        isUncertainCommandOutcome,
    } from '@/lib/governanceRequests';
    import { newIdempotencyKey } from '@/lib/utils';
    import { formatManilaDateTime } from '@/lib/date-utils';

    let {
        conversations = { data: [] },
        selected_coordination = null,
        urls,
        principal_key,
        actor_user_id = null,
        can_start = false,
        embedded = false,
        startOpen = false,
        onNavigationStateChange = () => {},
        onActivity = () => {},
        headerOwner = 'workspace',
        headerContextKey = '',
        onHeaderStateChange = () => {},
    } = $props();
    let rows = $derived(conversations?.data ?? []);
    let active = $state(null);
    let transcript = $state(null);
    let messages = $state([]);
    let replyBody = $state('');
    let subject = $state('');
    let firstBody = $state('');
    let contextType = $state('none');
    let contextId = $state('');
    let busy = $state(false);
    let loadingHistory = $state(false);
    let error = $state('');
    let pendingSend = $state(null);
    let pendingStart = $state(null);
    let pendingState = $state(null);
    let mobileView = $state('list');
    let newestBoundary = $state(null);
    let topicHeading = $state(null);
    let transcriptContainer = $state(null);
    let newMessagesAvailable = $state(false);
    let stickToLatest = false;
    let detailHeading = $state(null);
    let displayedPrincipal = null;
    let appliedSnapshot = null;
    let latestSnapshot = $state(null);
    let contextGeneration = 0;
    let historySequence = 0;
    let disposed = false;
    let lastMarked = '';
    $effect(() => {
        const state = {
            source: 'coordination',
            locked: Boolean(
                replyBody.trim() ||
                pendingSend ||
                pendingState ||
                pendingStart ||
                subject.trim() ||
                firstBody.trim(),
            ),
        };
        untrack(() => onNavigationStateChange(state));
    });
    $effect(() => {
        if (headerOwner !== 'messages' || !headerContextKey) return;
        const currentActive = active;
        const currentTranscript = transcript;
        const currentPendingState = pendingState;
        const currentBusy = busy;
        const currentLoading = loadingHistory;
        const currentPendingSend = pendingSend;
        untrack(() => {
            const actions = [];
            actions.push({
                id: 'refresh',
                label: 'Refresh',
                disabled: currentBusy || currentLoading,
                run: () => loadHistory(),
            });
            if (currentPendingState) {
                actions.push({
                    id: 'retry-state',
                    label: `Retry ${currentPendingState.action}`,
                    disabled: currentBusy,
                    run: () => changeState(currentPendingState.action),
                });
            } else if (
                currentTranscript?.conversation?.status === 'open' &&
                currentTranscript?.capabilities?.resolve
            ) {
                actions.push({
                    id: 'resolve',
                    label: 'Resolve conversation',
                    disabled: currentBusy || Boolean(currentPendingSend),
                    run: () => changeState('resolve'),
                });
            } else if (
                currentTranscript?.conversation?.status === 'resolved' &&
                currentTranscript?.capabilities?.reopen
            ) {
                actions.push({
                    id: 'reopen',
                    label: 'Reopen conversation',
                    disabled: currentBusy,
                    run: () => changeState('reopen'),
                });
            }
            onHeaderStateChange({
                key: headerContextKey,
                status:
                    currentTranscript?.conversation?.status ??
                    currentActive?.status ??
                    null,
                available: Boolean(currentActive),
                actions,
                handling: null,
            });
        });
    });

    function clearWorkspace() {
        contextGeneration++;
        historySequence++;
        active = null;
        transcript = null;
        messages = [];
        replyBody = '';
        subject = '';
        firstBody = '';
        contextType = 'none';
        contextId = '';
        pendingSend = pendingStart = pendingState = null;
        busy = loadingHistory = false;
        appliedSnapshot = null;
        latestSnapshot = null;
    }

    $effect(() => {
        const principal = principal_key;
        const snapshot = selected_coordination;
        untrack(() => {
            if (displayedPrincipal !== principal) {
                displayedPrincipal = principal;
                clearWorkspace();
            }
            const id = snapshot?.conversation?.id;
            if (id !== active?.id) {
                contextGeneration++;
                historySequence++;
                replyBody = '';
                subject = firstBody = contextId = '';
                contextType = 'none';
                pendingSend = pendingState = pendingStart = null;
                active = snapshot
                    ? { ...snapshot.conversation, ...snapshot }
                    : null;
                transcript = snapshot;
                messages = snapshot?.messages ?? [];
                mobileView = snapshot ? 'detail' : 'list';
                error = '';
                newMessagesAvailable = false;
                latestSnapshot = null;
                stickToLatest = Boolean(snapshot);
            }
            if (snapshot && snapshot !== appliedSnapshot) {
                appliedSnapshot = snapshot;
                const displayedSequence = BigInt(
                    transcript?.observed_sequence ?? '0',
                );
                const incomingSequence = BigInt(
                    snapshot.observed_sequence ?? '0',
                );
                if (incomingSequence > displayedSequence) {
                    latestSnapshot = snapshot;
                    newMessagesAvailable = true;
                    if (transcript) {
                        transcript = {
                            ...transcript,
                            conversation: snapshot.conversation,
                            capabilities: snapshot.capabilities,
                        };
                    }
                } else if (transcript) {
                    // A same-window refresh may update safe controls but must not replace
                    // the displayed proof or the oldest loaded-history cursor.
                    transcript = {
                        ...transcript,
                        conversation: snapshot.conversation,
                        capabilities: snapshot.capabilities,
                    };
                }
                if (stickToLatest) {
                    void tick().then(() => {
                        if (transcriptContainer && stickToLatest) {
                            transcriptContainer.scrollTop =
                                transcriptContainer.scrollHeight;
                            stickToLatest = false;
                        }
                    });
                }
            }
        });
    });

    $effect(() => {
        const target =
            embedded && startOpen
                ? detailHeading
                : mobileView === 'detail'
                  ? detailHeading
                  : topicHeading;
        if (
            target &&
            typeof matchMedia === 'function' &&
            matchMedia('(max-width: 1023px)').matches
        ) {
            target.focus({ preventScroll: true });
        }
    });

    function stillCurrent(generation) {
        return !disposed && generation === contextGeneration;
    }

    function visitTopic(event, href, showDetail = false) {
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey)
            return;
        event.preventDefault();
        if (showDetail && active?.show_url === href) {
            mobileView = 'detail';
            return;
        }
        if (busy || pendingSend || pendingState || replyBody.trim()) {
            error =
                'Send or clear your current reply, and finish any pending command before switching topics.';
            return;
        }
        router.get(href, {}, { preserveScroll: true, preserveState: true });
    }

    function showLatestMessages() {
        stickToLatest = true;
        void loadHistory(null, true);
    }
    async function loadHistory(beforeSequence = null, showLatest = false) {
        if (!active?.snapshot_url) return false;
        const generation = contextGeneration;
        const request = ++historySequence;
        const query = new URLSearchParams({ per_page: '50' });
        if (beforeSequence) query.set('before_sequence', beforeSequence);
        const previousScrollHeight = beforeSequence
            ? (transcriptContainer?.scrollHeight ?? 0)
            : 0;
        const previousScrollTop = beforeSequence
            ? (transcriptContainer?.scrollTop ?? 0)
            : 0;
        loadingHistory = true;
        try {
            const next = await governanceRequest(
                `${active.snapshot_url}?${query}`,
            );
            if (!stillCurrent(generation) || request !== historySequence)
                return false;
            if (beforeSequence) {
                const known = new Set(
                    messages.map((message) => String(message.id)),
                );
                const olderMessages = [];
                for (const message of next.messages ?? []) {
                    const id = String(message.id);
                    if (!known.has(id)) {
                        known.add(id);
                        olderMessages.push(message);
                    }
                }
                messages = [...olderMessages, ...messages];
                transcript = {
                    ...next,
                    messages,
                    observed_sequence: transcript.observed_sequence,
                    observation_token: transcript.observation_token,
                };
            } else if (showLatest) {
                messages = next.messages ?? [];
                transcript = next;
                latestSnapshot = null;
                newMessagesAvailable = false;
            } else {
                const displayedSequence = BigInt(
                    transcript?.observed_sequence ?? '0',
                );
                const incomingSequence = BigInt(next.observed_sequence ?? '0');
                transcript = {
                    ...transcript,
                    conversation: next.conversation,
                    capabilities: next.capabilities,
                };
                if (incomingSequence > displayedSequence) {
                    latestSnapshot = next;
                    newMessagesAvailable = true;
                }
            }
            if (beforeSequence && transcriptContainer) {
                await tick();
                transcriptContainer.scrollTop =
                    previousScrollTop +
                    transcriptContainer.scrollHeight -
                    previousScrollHeight;
            } else if (stickToLatest && transcriptContainer) {
                await tick();
                if (stillCurrent(generation) && request === historySequence) {
                    transcriptContainer.scrollTop =
                        transcriptContainer.scrollHeight;
                    stickToLatest = false;
                }
            }
            return true;
        } catch (failure) {
            if (stillCurrent(generation) && request === historySequence)
                error = governanceError(failure);
            return false;
        } finally {
            if (stillCurrent(generation) && request === historySequence)
                loadingHistory = false;
        }
    }
    $effect(() => {
        const boundary = newestBoundary;
        const sequence = transcript?.observed_sequence;
        const token = transcript?.observation_token;
        const endpoint = active?.read_url;
        const stamp = `${active?.id}:${sequence}`;
        const generation = contextGeneration;
        if (
            !boundary ||
            !sequence ||
            sequence === '0' ||
            !token ||
            !endpoint ||
            !transcript?.capabilities?.read ||
            typeof IntersectionObserver === 'undefined'
        )
            return;
        let marking = false;
        const observer = new IntersectionObserver(async (entries) => {
            if (
                !entries.some((entry) => entry.isIntersecting) ||
                document.visibilityState !== 'visible' ||
                marking ||
                lastMarked === stamp ||
                !stillCurrent(generation)
            )
                return;
            marking = true;
            try {
                await governanceRequest(endpoint, {
                    observed_sequence: sequence,
                    observation_token: token,
                });
                if (stillCurrent(generation)) {
                    lastMarked = stamp;
                    onActivity();
                }
            } catch (failure) {
                if (stillCurrent(generation)) error = governanceError(failure);
            } finally {
                marking = false;
            }
        });
        observer.observe(boundary);
        const resume = () => {
            if (document.visibilityState === 'visible') {
                observer.unobserve(boundary);
                observer.observe(boundary);
            }
        };
        document.addEventListener('visibilitychange', resume);
        return () => {
            observer.disconnect();
            document.removeEventListener('visibilitychange', resume);
        };
    });

    async function startConversation(event) {
        event.preventDefault();
        if (busy || !can_start || !subject.trim() || !firstBody.trim()) return;
        if (replyBody.trim() || pendingSend || pendingState) {
            error =
                'Finish or clear your current reply before starting another topic.';
            return;
        }
        pendingStart ??= {
            key: newIdempotencyKey(),
            payload: {
                subject: subject.trim(),
                body: firstBody.trim(),
                ...(contextType !== 'none'
                    ? { [`${contextType}_id`]: String(contextId).trim() }
                    : {}),
            },
        };
        const generation = contextGeneration;
        busy = true;
        error = '';
        try {
            const result = await governanceRequest(urls.store, {
                ...pendingStart.payload,
                idempotency_key: pendingStart.key,
            });
            if (!stillCurrent(generation)) return;
            pendingStart = null;
            subject = firstBody = contextId = '';
            contextType = 'none';
            router.get(
                result.urls.show_url,
                {},
                { preserveScroll: true, preserveState: true },
            );
        } catch (failure) {
            if (stillCurrent(generation)) {
                error = governanceError(failure);
                if (!isUncertainCommandOutcome(failure)) pendingStart = null;
            }
        } finally {
            if (stillCurrent(generation)) busy = false;
        }
    }

    async function sendMessage(event) {
        event.preventDefault();
        if (
            busy ||
            !active?.send_url ||
            !replyBody.trim() ||
            (!pendingSend &&
                (transcript?.conversation?.status !== 'open' ||
                    !transcript?.capabilities?.send))
        )
            return;
        pendingSend ??= {
            key: newIdempotencyKey(),
            payload: { body: replyBody.trim() },
        };
        const generation = contextGeneration;
        busy = true;
        error = '';
        try {
            await governanceRequest(active.send_url, {
                ...pendingSend.payload,
                idempotency_key: pendingSend.key,
            });
            if (!stillCurrent(generation)) return;
            pendingSend = null;
            replyBody = '';
            await loadHistory();
            if (stillCurrent(generation)) onActivity();
        } catch (failure) {
            if (stillCurrent(generation)) {
                error = governanceError(failure);
                if (pendingSend) {
                    if (isUncertainCommandOutcome(failure))
                        pendingSend.unconfirmed = true;
                    else if (!pendingSend.unconfirmed) pendingSend = null;
                }
            }
        } finally {
            if (stillCurrent(generation)) busy = false;
        }
    }

    async function changeState(action) {
        if (
            busy ||
            !active ||
            (!pendingState && !transcript?.capabilities?.[action])
        )
            return;
        if (pendingState && pendingState.action !== action) {
            error =
                'Retry the pending state change before choosing another action.';
            return;
        }
        pendingState ??= {
            action,
            key: newIdempotencyKey(),
            expected_version: transcript.conversation.version,
        };
        const generation = contextGeneration;
        const endpoint =
            action === 'resolve' ? active.resolve_url : active.reopen_url;
        busy = true;
        error = '';
        try {
            await governanceRequest(endpoint, {
                expected_version: pendingState.expected_version,
                idempotency_key: pendingState.key,
            });
            if (!stillCurrent(generation)) return;
            pendingState = null;
            await loadHistory();
            if (stillCurrent(generation)) onActivity();
        } catch (failure) {
            if (stillCurrent(generation)) {
                error = governanceError(failure);
                if (!isUncertainCommandOutcome(failure)) pendingState = null;
            }
        } finally {
            if (stillCurrent(generation)) busy = false;
        }
    }

    onDestroy(() => {
        disposed = true;
        contextGeneration++;
        historySequence++;
    });
</script>

<section
    class={embedded
        ? 'flex min-h-0 min-w-0 flex-1 flex-col'
        : 'grid min-w-0 gap-4 lg:grid-cols-[minmax(16rem,0.8fr)_minmax(0,1.6fr)]'}
    aria-label="Office coordination"
>
    {#if !embedded}
        <aside
            class:hidden={mobileView === 'detail'}
            class="border-border bg-card min-w-0 rounded-lg border p-4 lg:block"
        >
            <h2
                bind:this={topicHeading}
                tabindex="-1"
                class="mb-4 text-base font-semibold"
            >
                Office coordination
            </h2>
            <form
                action={urls.index.split('?')[0]}
                method="get"
                class="mb-4 flex flex-wrap gap-2"
            >
                <input type="hidden" name="group" value="coordination" />
                <input
                    name="search"
                    aria-label="Search coordination subjects"
                    placeholder="Search subjects"
                    maxlength="120"
                    class="bg-background min-h-11 min-w-0 flex-1 rounded-md border px-3"
                />
                <select
                    name="status"
                    aria-label="Topic status"
                    class="bg-background min-h-11 rounded-md border px-2"
                    ><option value="all">All topics</option><option value="open"
                        >Open</option
                    ><option value="resolved">Resolved</option></select
                >
                <Button type="submit" variant="outline">Search</Button>
            </form>
            <ul class="space-y-2" aria-label="Coordination topics">
                {#each rows as conversation (conversation.id)}
                    <li>
                        <a
                            href={conversation.show_url}
                            onclick={(event) =>
                                visitTopic(event, conversation.show_url, true)}
                            class="hover:bg-muted block min-h-11 rounded-md border px-3 py-2"
                            aria-current={active?.id === conversation.id
                                ? 'page'
                                : undefined}
                        >
                            <span class="block truncate font-medium"
                                >{conversation.subject}</span
                            >
                            <span class="text-muted-foreground block text-xs"
                                >{conversation.origin_office} → {conversation.recipient_office}
                                · {conversation.status}</span
                            >
                            {#if conversation.cycle_label}<span
                                    class="text-muted-foreground block text-xs"
                                    >{conversation.cycle_label}</span
                                >{/if}
                            {#if conversation.unread_count > 0}<span
                                    class="text-xs font-semibold"
                                    >{conversation.unread_count} unread</span
                                >{/if}
                        </a>
                    </li>
                {/each}
            </ul>
            {#if rows.length === 0}<p
                    class="text-muted-foreground py-5 text-sm"
                >
                    No coordination topics match this view.
                </p>{/if}
            {#if conversations.prev_page_url || conversations.next_page_url}<nav
                    aria-label="Coordination pages"
                    class="mt-4 flex justify-between gap-3"
                >
                    {#if conversations.prev_page_url}<a
                            class="min-h-11 py-2 underline"
                            href={conversations.prev_page_url}
                            onclick={(event) =>
                                visitTopic(event, conversations.prev_page_url)}
                            >Previous</a
                        >{/if}
                    {#if conversations.next_page_url}<a
                            class="min-h-11 py-2 underline"
                            href={conversations.next_page_url}
                            onclick={(event) =>
                                visitTopic(event, conversations.next_page_url)}
                            >Next</a
                        >{/if}
                </nav>{/if}
            {#if can_start}<details open={startOpen} class="mt-5 border-t pt-4">
                    <summary class="min-h-11 cursor-pointer py-2 font-medium"
                        >New conversation</summary
                    >
                    <form
                        data-tour="messages-new"
                        class="space-y-3 pt-3"
                        onsubmit={startConversation}
                    >
                        <label class="block text-sm font-medium"
                            >Subject<input
                                class="bg-background mt-1 min-h-11 w-full rounded-md border px-3"
                                bind:value={subject}
                                maxlength="120"
                                required
                                readonly={busy || Boolean(pendingStart)}
                            /></label
                        >
                        <label class="block text-sm font-medium"
                            >First message<Textarea
                                class="mt-1 min-h-28"
                                bind:value={firstBody}
                                maxlength="4000"
                                required
                                readonly={busy || Boolean(pendingStart)}
                            /></label
                        >
                        <label class="block text-sm font-medium"
                            >Optional context<select
                                class="bg-background mt-1 min-h-11 w-full rounded-md border px-3"
                                bind:value={contextType}
                                onchange={() => (contextId = '')}
                                disabled={busy || Boolean(pendingStart)}
                                ><option value="none">No linked context</option
                                ><option value="admission_attempt"
                                    >Admission attempt</option
                                ><option value="consultation_session"
                                    >Consultation session</option
                                ></select
                            ></label
                        >
                        {#if contextType !== 'none'}<label
                                class="block text-sm font-medium"
                                >{contextType === 'admission_attempt'
                                    ? 'Admission attempt ID'
                                    : 'Consultation session ID'}<input
                                    inputmode="numeric"
                                    pattern="[1-9][0-9]*"
                                    class="bg-background mt-1 min-h-11 w-full rounded-md border px-3"
                                    bind:value={contextId}
                                    required
                                    readonly={busy || Boolean(pendingStart)}
                                /></label
                            >{/if}
                        <Button
                            type="submit"
                            disabled={busy ||
                                !subject.trim() ||
                                !firstBody.trim()}
                            class="min-h-11 w-full"
                            >{busy
                                ? 'Starting…'
                                : pendingStart
                                  ? 'Retry start'
                                  : 'Start conversation'}</Button
                        >
                    </form>
                </details>{/if}
        </aside>
    {/if}

    <div
        class:hidden={mobileView === 'list' && !(embedded && startOpen)}
        class={`bg-card flex min-w-0 flex-col p-4 lg:flex ${embedded ? 'min-h-0 flex-1' : 'border-border min-h-[28rem] rounded-lg border lg:min-h-[34rem]'}`}
    >
        {#if headerOwner !== 'messages'}
            <div class="mb-3 flex flex-wrap items-center gap-3 border-b pb-3">
                {#if active}
                    {#if !embedded}
                        <div class="min-w-0 basis-full lg:flex-1 lg:basis-auto">
                            <h2
                                bind:this={detailHeading}
                                tabindex="-1"
                                class="font-semibold break-words lg:truncate"
                            >
                                {active.subject}
                            </h2>
                            <p class="text-muted-foreground text-xs">
                                {active.origin_office} → {active.recipient_office}
                                · {transcript?.conversation?.status}
                            </p>
                            {#if transcript?.conversation?.cycle_label}<p
                                    class="text-muted-foreground text-xs"
                                >
                                    {transcript.conversation.cycle_label}
                                </p>{/if}
                        </div>
                    {/if}
                    {#if !embedded}<Button
                            type="button"
                            variant="outline"
                            class="min-h-11 lg:hidden"
                            onclick={() => (mobileView = 'list')}
                            >Back to topics</Button
                        >{/if}
                    {#if embedded}
                        <details class="ml-auto">
                            <summary
                                class="border-border min-h-11 cursor-pointer rounded-md border px-3 py-2 text-sm font-medium"
                                >Conversation options</summary
                            >
                            <div
                                class="border-border bg-card absolute z-10 mt-1 flex flex-wrap gap-2 rounded-lg border p-2 shadow-lg"
                            >
                                <Button
                                    type="button"
                                    variant="outline"
                                    disabled={busy || loadingHistory}
                                    onclick={() => loadHistory()}
                                    >Refresh</Button
                                >
                                {#if pendingState}<Button
                                        type="button"
                                        variant="outline"
                                        disabled={busy}
                                        onclick={() =>
                                            changeState(pendingState.action)}
                                        >Retry {pendingState.action}</Button
                                    >
                                {:else if transcript?.conversation?.status === 'open' && transcript?.capabilities?.resolve}<Button
                                        type="button"
                                        variant="outline"
                                        disabled={busy || Boolean(pendingSend)}
                                        onclick={() => changeState('resolve')}
                                        >Resolve</Button
                                    >
                                {:else if transcript?.conversation?.status === 'resolved' && transcript?.capabilities?.reopen}<Button
                                        type="button"
                                        variant="outline"
                                        disabled={busy}
                                        onclick={() => changeState('reopen')}
                                        >Reopen</Button
                                    >{/if}
                            </div>
                        </details>
                    {:else}
                        <Button
                            type="button"
                            variant="outline"
                            disabled={busy || loadingHistory}
                            onclick={() => loadHistory()}>Refresh</Button
                        >
                        {#if pendingState}<Button
                                type="button"
                                variant="outline"
                                disabled={busy}
                                onclick={() => changeState(pendingState.action)}
                                >Retry {pendingState.action}</Button
                            >
                        {:else if transcript?.conversation?.status === 'open' && transcript?.capabilities?.resolve}<Button
                                type="button"
                                variant="outline"
                                disabled={busy || Boolean(pendingSend)}
                                onclick={() => changeState('resolve')}
                                >Resolve</Button
                            >
                        {:else if transcript?.conversation?.status === 'resolved' && transcript?.capabilities?.reopen}<Button
                                type="button"
                                variant="outline"
                                disabled={busy}
                                onclick={() => changeState('reopen')}
                                >Reopen</Button
                            >{/if}
                    {/if}
                {:else}<h2 class="font-semibold">Select a topic</h2>{/if}
            </div>
        {/if}
        {#if error}<p
                role="status"
                class="border-destructive/40 mb-3 rounded-md border p-3 text-sm"
            >
                {error}
            </p>{/if}
        {#if active}
            {#if !embedded && transcript?.conversation?.context?.url}<Link
                    href={transcript.conversation.context.url}
                    class="mb-3 min-h-11 py-2 text-sm underline"
                    >Open linked context</Link
                >{/if}
            <div
                bind:this={transcriptContainer}
                class={`min-h-0 flex-1 space-y-3 overflow-y-auto ${embedded ? '' : 'max-h-[55vh]'}`}
                aria-live="polite"
                aria-busy={loadingHistory}
            >
                {#if transcript?.pagination?.has_older}<Button
                        type="button"
                        variant="outline"
                        disabled={loadingHistory}
                        onclick={() =>
                            loadHistory(transcript.pagination.before_sequence)}
                        >Load older messages</Button
                    >{/if}
                {#each messages as message (message.id)}
                    {@const isSelf =
                        String(message.sender_user_id) ===
                        String(actor_user_id)}
                    <div
                        class={`flex ${isSelf ? 'justify-end' : 'justify-start'}`}
                    >
                        <article
                            class={`max-w-[90%] rounded-lg border px-3 py-2 ${isSelf ? 'border-primary/25 bg-primary/10' : 'border-border bg-muted/40'}`}
                        >
                            <header
                                class="text-muted-foreground mb-2 flex flex-wrap justify-between gap-2 text-xs"
                            >
                                <span class="text-foreground font-medium"
                                    >{message.sender_name} · {message.sender_office}{isSelf
                                        ? ' · You'
                                        : ''}</span
                                ><time datetime={message.created_at}
                                    >{formatManilaDateTime(message.created_at)} PHT</time
                                >
                            </header>
                            <p class="text-sm break-words whitespace-pre-wrap">
                                {message.body}
                            </p>
                        </article>
                    </div>
                {/each}
                <span
                    bind:this={newestBoundary}
                    class="block h-px"
                    aria-hidden="true"
                ></span>
                {#if newMessagesAvailable}<div
                        class="sticky bottom-1 flex justify-center"
                    >
                        <Button
                            type="button"
                            variant="outline"
                            onclick={showLatestMessages}
                            >New messages · show latest</Button
                        >
                    </div>{/if}
                {#if !loadingHistory && messages.length === 0}<p
                        class="text-muted-foreground py-6 text-center text-sm"
                    >
                        No messages in this topic yet.
                    </p>{/if}
            </div>
            {#if pendingSend?.unconfirmed}<p
                    class="text-muted-foreground mt-3 text-sm"
                >
                    Your previous send is unconfirmed. Retry the same request to
                    check its outcome; retrying never reopens a conversation.
                </p>{/if}
            {#if pendingSend || (transcript?.conversation?.status === 'open' && transcript?.capabilities?.send)}
                <form
                    data-tour="messages-composer"
                    class="mt-4 shrink-0 border-t pt-4"
                    onsubmit={sendMessage}
                >
                    <label
                        class="mb-2 block text-sm font-medium"
                        for="coordination-reply">Reply</label
                    >
                    <Textarea
                        id="coordination-reply"
                        bind:value={replyBody}
                        maxlength="4000"
                        required
                        readonly={busy || Boolean(pendingSend)}
                        class="min-h-24"
                    />
                    <div class="mt-3 flex gap-3">
                        <Button
                            class="min-h-11"
                            type="submit"
                            disabled={busy || !replyBody.trim()}
                            >{busy
                                ? 'Sending…'
                                : pendingSend
                                  ? 'Retry send'
                                  : 'Send message'}</Button
                        ><Button
                            class="min-h-11"
                            type="button"
                            variant="outline"
                            disabled={busy || Boolean(pendingSend)}
                            onclick={() => (replyBody = '')}>Clear reply</Button
                        >
                    </div>
                </form>
            {:else}<p class="text-muted-foreground mt-4 border-t pt-4 text-sm">
                    {transcript?.conversation?.status === 'resolved'
                        ? 'Resolved. An authorized staff member must explicitly reopen this conversation before replies resume.'
                        : 'This conversation is read-only for your current scope.'}
                </p>{/if}
            <p class="text-muted-foreground mt-3 text-xs">
                Messages do not change admission, quota or advising decisions.
            </p>
        {:else if embedded && startOpen && can_start}
            <div class="mx-auto my-auto w-full max-w-xl space-y-4">
                <h2
                    bind:this={detailHeading}
                    tabindex="-1"
                    class="text-lg font-semibold"
                >
                    Start an office coordination conversation
                </h2>
                <form
                    data-tour="messages-new"
                    class="space-y-3"
                    onsubmit={startConversation}
                >
                    <label class="block text-sm font-medium"
                        >Subject<input
                            class="bg-background mt-1 min-h-11 w-full rounded-md border px-3"
                            bind:value={subject}
                            maxlength="120"
                            required
                            readonly={busy || Boolean(pendingStart)}
                        /></label
                    >
                    <label class="block text-sm font-medium"
                        >First message<Textarea
                            class="mt-1 min-h-28"
                            bind:value={firstBody}
                            maxlength="4000"
                            required
                            readonly={busy || Boolean(pendingStart)}
                        /></label
                    >
                    <label class="block text-sm font-medium"
                        >Optional context<select
                            class="bg-background mt-1 min-h-11 w-full rounded-md border px-3"
                            bind:value={contextType}
                            onchange={() => (contextId = '')}
                            disabled={busy || Boolean(pendingStart)}
                            ><option value="none">No linked context</option
                            ><option value="admission_attempt"
                                >Admission attempt</option
                            ><option value="consultation_session"
                                >Consultation session</option
                            ></select
                        ></label
                    >
                    {#if contextType !== 'none'}<label
                            class="block text-sm font-medium"
                            >{contextType === 'admission_attempt'
                                ? 'Admission attempt ID'
                                : 'Consultation session ID'}<input
                                inputmode="numeric"
                                pattern="[1-9][0-9]*"
                                class="bg-background mt-1 min-h-11 w-full rounded-md border px-3"
                                bind:value={contextId}
                                required
                                readonly={busy || Boolean(pendingStart)}
                            /></label
                        >{/if}
                    <Button
                        type="submit"
                        disabled={busy || !subject.trim() || !firstBody.trim()}
                        class="min-h-11 w-full"
                        >{busy
                            ? 'Starting…'
                            : pendingStart
                              ? 'Retry start'
                              : 'Start conversation'}</Button
                    >
                </form>
            </div>
        {:else}<p class="text-muted-foreground m-auto text-center text-sm">
                Choose a topic or start a new conversation.
            </p>{/if}
    </div>
</section>
