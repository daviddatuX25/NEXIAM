<script>
    import { onDestroy, tick, untrack } from 'svelte';
    import { Button } from '@/Components/ui/button';
    import { Textarea } from '@/Components/ui/textarea';
    import {
        governanceRequest,
        governanceError,
        isUncertainCommandOutcome,
    } from '@/lib/governanceRequests';
    import { newIdempotencyKey } from '@/lib/utils';
    import { formatManilaDateTime } from '@/lib/date-utils';

    /** @type {{ rows: any[], contexts?: any[], topics?: string[], selectedTypedId?: string | null, mobileView?: 'list' | 'detail' | 'both', principalKey?: string | null, actorUserId?: string | number | null, embedded?: boolean, onNavigationStateChange?: (state: { source: string, locked: boolean }) => void, onSelect?: (row: any | null) => void, onGovernanceActivity?: (activity: { type: 'discussion.read' | 'discussion.message-sent', threadId: number }) => void }} */
    let {
        rows = [],
        contexts = [],
        topics = ['benchmark', 'quota', 'advising'],
        selectedTypedId = null,
        mobileView = 'both',
        principalKey = null,
        actorUserId = null,
        embedded = false,
        onNavigationStateChange = () => {},
        onSelect = () => {},
        onGovernanceActivity = () => {},
        headerOwner = 'workspace',
        headerContextKey = '',
        onHeaderStateChange = () => {},
    } = $props();
    let active = $state(null);
    let transcript = $state(null);
    let messages = $state([]);
    let body = $state('');
    let busy = $state(false);
    let loadingHistory = $state(false);
    let error = $state('');
    let pendingCommand = $state(null);
    let historySequence = 0;
    let transcriptContainer = $state(null);
    let newMessagesAvailable = $state(false);
    let latestSnapshot = $state(null);
    let stickToLatest = false;
    let activeTypedId = null;
    let activePrincipalKey = principalKey;
    let selectionGeneration = 0;
    $effect(() => {
        const state = {
            source: 'governance',
            locked: Boolean(body.trim() || pendingCommand),
        };
        untrack(() => onNavigationStateChange(state));
    });
    $effect(() => {
        if (headerOwner !== 'messages' || !headerContextKey) return;
        const currentActive = active;
        const currentTranscript = transcript;
        const currentMessages = messages;
        const currentBusy = busy;
        const currentPendingCommand = pendingCommand;
        const currentBody = body;
        untrack(() => {
            const actions = [];
            actions.push({
                id: 'refresh',
                label: 'Refresh',
                disabled: currentBusy,
                run: () => void loadHistory(currentActive),
            });
            if (currentTranscript) {
                if (currentTranscript.thread.unread) {
                    if (currentMessages.length) {
                        actions.push({
                            id: 'mark-displayed-read',
                            label: 'Mark displayed messages read',
                            disabled:
                                currentBusy || Boolean(currentPendingCommand),
                            run: () =>
                                void command('read', {
                                    thread_id: currentTranscript.thread.id,
                                    through_message_id:
                                        currentMessages[
                                            currentMessages.length - 1
                                        ].id,
                                }),
                        });
                    } else if (currentTranscript.thread.message_count === 0) {
                        actions.push({
                            id: 'acknowledge-empty',
                            label: 'Acknowledge empty discussion',
                            disabled:
                                currentBusy || Boolean(currentPendingCommand),
                            run: () =>
                                void command('read', {
                                    thread_id: currentTranscript.thread.id,
                                    through_message_id: null,
                                }),
                        });
                    }
                }
                if (currentTranscript.can_manage_state) {
                    for (const status of ['open', 'read_only', 'closed']) {
                        if (currentTranscript.thread.status === status)
                            continue;
                        const label =
                            status === 'open'
                                ? 'Reopen discussion'
                                : status === 'closed'
                                  ? 'Close discussion'
                                  : 'Make read-only';
                        const actionId =
                            status === 'open'
                                ? 'reopen'
                                : status === 'closed'
                                  ? 'close'
                                  : 'make-read-only';
                        actions.push({
                            id: actionId,
                            label,
                            disabled:
                                currentBusy ||
                                Boolean(currentPendingCommand) ||
                                Boolean(currentBody.trim()),
                            run: () =>
                                void command('state', {
                                    thread_id: currentTranscript.thread.id,
                                    status,
                                }),
                        });
                    }
                }
            }
            onHeaderStateChange({
                key: headerContextKey,
                status: currentTranscript?.thread?.status ?? null,
                available: Boolean(currentActive && currentTranscript),
                actions,
                handling: null,
            });
        });
    });

    $effect(() => {
        const currentPrincipalKey = principalKey;
        const requestedId = selectedTypedId;
        const candidate = requestedId
            ? (rows.find((row) => row.typed_id === requestedId) ?? null)
            : null;
        untrack(() => {
            const principalChanged = currentPrincipalKey !== activePrincipalKey;
            const candidateId = candidate?.typed_id ?? null;
            if (!principalChanged && candidateId === activeTypedId) {
                const selectionRefreshed = candidate !== active;
                active = candidate;
                if (selectionRefreshed && candidate && transcript)
                    void loadHistory(candidate);
                return;
            }
            activePrincipalKey = currentPrincipalKey;
            activeTypedId = candidateId;
            active = candidate;
            selectionGeneration++;
            historySequence++;
            busy = false;
            transcript = null;
            messages = [];
            pendingCommand = null;
            newMessagesAvailable = false;
            latestSnapshot = null;
            stickToLatest = Boolean(candidate);
            if (candidate) void loadHistory(candidate);
        });
    });

    async function loadHistory(row, older = false, showLatest = false) {
        const sequence = ++historySequence;
        const cursor = older
            ? transcript?.pagination?.next_before_message_id
            : null;
        const query = new URLSearchParams({
            thread_id: String(row.thread.id),
            per_page: '30',
        });
        if (cursor) query.set('before_message_id', String(cursor));
        const previousScrollHeight = older
            ? (transcriptContainer?.scrollHeight ?? 0)
            : 0;
        const previousScrollTop = older
            ? (transcriptContainer?.scrollTop ?? 0)
            : 0;
        loadingHistory = true;
        error = '';
        try {
            const next = await governanceRequest(`${row.history_url}?${query}`);
            if (sequence !== historySequence) return false;
            const nextMessages = next.messages ?? [];
            if (older) {
                const known = new Set(
                    messages.map((message) => String(message.id)),
                );
                const olderMessages = [];
                for (const message of nextMessages) {
                    const id = String(message.id);
                    if (!known.has(id)) {
                        known.add(id);
                        olderMessages.push(message);
                    }
                }
                messages = [...olderMessages, ...messages];
                transcript = { ...next, messages };
            } else if (showLatest || transcript === null) {
                messages = nextMessages;
                transcript = next;
                latestSnapshot = null;
                newMessagesAvailable = false;
            } else {
                const hasNewMessages =
                    Number(next.thread?.message_count ?? 0) >
                    Number(transcript.thread?.message_count ?? 0);
                if (hasNewMessages) {
                    latestSnapshot = next;
                    newMessagesAvailable = true;
                }
                transcript = {
                    ...transcript,
                    thread: next.thread,
                    can_send: next.can_send,
                    can_manage_state: next.can_manage_state,
                };
            }
            if (older && transcriptContainer) {
                await tick();
                transcriptContainer.scrollTop =
                    previousScrollTop +
                    transcriptContainer.scrollHeight -
                    previousScrollHeight;
            } else if (stickToLatest) {
                await tick();
                if (sequence === historySequence && transcriptContainer) {
                    transcriptContainer.scrollTop =
                        transcriptContainer.scrollHeight;
                    stickToLatest = false;
                }
            }
            return true;
        } catch (failure) {
            if (sequence === historySequence) error = governanceError(failure);
            return false;
        } finally {
            if (sequence === historySequence) {
                busy = false;
                loadingHistory = false;
            }
        }
    }
    function showLatestMessages() {
        stickToLatest = true;
        void loadHistory(active, false, true);
    }

    function select(row) {
        const nextId = row?.typed_id ?? null;
        if (nextId !== activeTypedId && (pendingCommand || body.trim())) {
            error =
                'Finish the pending command or send or clear your reply before leaving this discussion.';
            return;
        }
        if (nextId !== activeTypedId) {
            activeTypedId = nextId;
            selectionGeneration++;
            historySequence++;
            busy = false;
            transcript = null;
            messages = [];
            body = '';
            error = '';
            pendingCommand = null;
            latestSnapshot = null;
            newMessagesAvailable = false;
        }
        active = row;
        onSelect(row);
        if (row && !transcript) loadHistory(row);
    }

    async function command(kind, payload) {
        if (!active || busy) return;
        if (
            kind === 'read' &&
            (mobileView === 'list' ||
                typeof document === 'undefined' ||
                document.visibilityState !== 'visible')
        )
            return;

        const generation = selectionGeneration;
        if (pendingCommand && pendingCommand.kind !== kind) {
            error =
                'Retry the pending command before starting a different action.';
            return;
        }
        const payloadSnapshot = pendingCommand?.payload ?? { ...payload };
        pendingCommand ??= {
            kind,
            key: newIdempotencyKey(),
            payload: payloadSnapshot,
            unconfirmed: false,
        };
        busy = true;
        error = '';
        const endpoint =
            kind === 'send'
                ? active.send_url
                : kind === 'read'
                  ? active.read_url
                  : active.state_url;
        try {
            await governanceRequest(endpoint, {
                ...pendingCommand.payload,
                idempotency_key: pendingCommand.key,
            });
            if (generation !== selectionGeneration) return;
            pendingCommand = null;
            if (kind === 'send' || kind === 'read') {
                onGovernanceActivity({
                    type:
                        kind === 'read'
                            ? 'discussion.read'
                            : 'discussion.message-sent',
                    threadId: Number(payloadSnapshot.thread_id),
                });
            }
            if (kind === 'send') body = '';
            await loadHistory(active);
        } catch (failure) {
            if (generation === selectionGeneration) {
                error = governanceError(failure);
                if (pendingCommand) {
                    if (isUncertainCommandOutcome(failure))
                        pendingCommand.unconfirmed = true;
                    else if (!pendingCommand.unconfirmed) pendingCommand = null;
                }
            }
        } finally {
            if (generation === selectionGeneration) busy = false;
        }
    }

    onDestroy(() => {
        selectionGeneration++;
        historySequence++;
    });
</script>

<section
    class={embedded
        ? 'flex min-h-0 min-w-0 flex-1 flex-col'
        : 'grid min-h-[min(70vh,820px)] min-w-0 gap-4 lg:grid-cols-[minmax(15rem,0.85fr)_minmax(0,1.5fr)]'}
    aria-label="Governance messages"
    aria-busy={busy}
>
    {#if !embedded}
        <aside
            class={`bg-card min-w-0 space-y-3 rounded-lg border p-4 ${mobileView === 'detail' ? 'hidden lg:block' : ''}`}
            aria-label="Governance discussions"
        >
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-semibold">Program governance</h2>
                <span class="text-muted-foreground text-xs">{rows.length}</span>
            </div>
            {#if contexts.length}
                <p class="text-muted-foreground text-xs">
                    Authorized program and Academic year contexts only.
                </p>
            {/if}
            {#if rows.length}
                <ul class="divide-y">
                    {#each rows as row (row.typed_id)}
                        <li class="py-2">
                            <button
                                type="button"
                                class="hover:bg-muted focus-visible:ring-ring w-full rounded-md p-2 text-left focus-visible:ring-2 focus-visible:outline-none"
                                aria-current={active?.typed_id === row.typed_id
                                    ? 'true'
                                    : undefined}
                                onclick={() => select(row)}
                            >
                                <span
                                    class="flex items-center justify-between gap-2"
                                    ><span class="font-medium"
                                        >{row.thread.subject}</span
                                    >{#if row.thread.unread}<span
                                            class="bg-primary text-primary-foreground rounded-full px-2 py-0.5 text-xs"
                                            >Unread</span
                                        >{/if}</span
                                >
                                <span
                                    class="text-muted-foreground mt-1 block text-xs"
                                    >{row.program.code} · {row.cycle.name} · {row
                                        .thread.topic}</span
                                >
                            </button>
                            {#if row.context_url}<a
                                    class="px-2 text-xs underline underline-offset-2"
                                    href={row.context_url}
                                    >Open governance context</a
                                >{/if}
                        </li>
                    {/each}
                </ul>
            {:else}
                <p class="text-muted-foreground text-sm">
                    No governance discussions are available in your authorized
                    contexts.
                </p>
            {/if}
            {#if topics.length}
                <p class="text-muted-foreground border-t pt-3 text-xs">
                    Topics: {topics.join(', ')}
                </p>
            {/if}
        </aside>
    {/if}

    <article
        class={`bg-card flex min-w-0 flex-col gap-4 p-4 ${embedded ? 'min-h-0 flex-1' : 'min-h-[28rem] rounded-lg border lg:min-h-[34rem]'} ${mobileView === 'list' ? 'hidden lg:block' : ''}`}
        aria-label="Governance discussion detail"
    >
        {#if error}<p role="alert" class="text-destructive text-sm">
                {error}
            </p>{/if}
        {#if active && transcript}
            {#if !embedded}
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="font-semibold break-words">
                            {transcript.thread.subject}
                        </h3>
                        <p class="text-muted-foreground mt-1 text-xs">
                            {active.program.code} · {active.cycle.name} · {transcript.thread.status.replace(
                                '_',
                                ' ',
                            )}
                        </p>
                    </div>
                    {#if active.context_url}<a
                            href={active.context_url}
                            class="text-sm underline underline-offset-2"
                            >Open context</a
                        >{:else}<p class="text-muted-foreground text-xs">
                            The original workspace is unavailable for this
                            retained program.
                        </p>{/if}
                </div>
            {/if}
            {#if pendingCommand?.unconfirmed}
                <div
                    class="space-y-2 rounded-md border p-3 text-sm"
                    role="status"
                >
                    <p>
                        The previous {pendingCommand.kind} response is unconfirmed.
                        Retry its original request before starting another command.
                    </p>
                    <Button
                        type="button"
                        variant="outline"
                        disabled={busy}
                        onclick={() =>
                            command(
                                pendingCommand.kind,
                                pendingCommand.payload,
                            )}>Retry {pendingCommand.kind}</Button
                    >
                </div>
            {/if}
            <div
                bind:this={transcriptContainer}
                aria-live="polite"
                class={`min-h-0 flex-1 overflow-y-auto ${embedded ? '' : 'max-h-[min(45vh,32rem)]'}`}
            >
                {#if transcript.pagination?.has_more}<Button
                        variant="outline"
                        size="sm"
                        disabled={loadingHistory}
                        onclick={() => loadHistory(active, true)}
                        >Load older messages</Button
                    >{/if}
                <ol class="space-y-3" aria-label="Messages">
                    {#each messages as message (message.id)}
                        {@const isSelf =
                            String(message.sender?.id) === String(actorUserId)}
                        <li
                            class={`flex ${isSelf ? 'justify-end' : 'justify-start'}`}
                        >
                            <article
                                class={`max-w-[90%] rounded-lg border px-3 py-2 ${isSelf ? 'border-primary/25 bg-primary/10' : 'border-border bg-muted/40'}`}
                            >
                                <div
                                    class="text-muted-foreground flex justify-between gap-3 text-xs"
                                >
                                    <span class="text-foreground font-medium"
                                        >{message.sender?.name ??
                                            'Staff'}{isSelf
                                            ? ' · You'
                                            : ''}</span
                                    ><time datetime={message.created_at}
                                        >{formatManilaDateTime(
                                            message.created_at,
                                        )} PHT</time
                                    >
                                </div>
                                <p
                                    class="mt-2 text-sm break-words whitespace-pre-wrap"
                                >
                                    {message.body}
                                </p>
                            </article>
                        </li>
                    {/each}
                </ol>
                {#if newMessagesAvailable}<div
                        class="sticky bottom-1 flex justify-center"
                    >
                        <Button
                            variant="outline"
                            size="sm"
                            onclick={showLatestMessages}
                            >New messages · show latest</Button
                        >
                    </div>{/if}
            </div>
            {#if headerOwner !== 'messages' && (transcript.thread.unread || transcript.can_manage_state)}
                <details class="border-border rounded-md border px-3 py-2">
                    <summary
                        class="min-h-11 cursor-pointer py-2 text-sm font-medium"
                        >Conversation options</summary
                    >
                    <div class="flex flex-wrap gap-2">
                        {#if mobileView !== 'list' && typeof document !== 'undefined' && document.visibilityState === 'visible' && transcript.thread.unread}
                            {#if messages.length}<Button
                                    variant="outline"
                                    size="sm"
                                    disabled={busy || Boolean(pendingCommand)}
                                    onclick={() =>
                                        command('read', {
                                            thread_id: transcript.thread.id,
                                            through_message_id:
                                                messages[messages.length - 1]
                                                    .id,
                                        })}>Mark displayed messages read</Button
                                >
                            {:else if transcript.thread.message_count === 0}<Button
                                    variant="outline"
                                    size="sm"
                                    disabled={busy || Boolean(pendingCommand)}
                                    onclick={() =>
                                        command('read', {
                                            thread_id: transcript.thread.id,
                                            through_message_id: null,
                                        })}>Acknowledge empty discussion</Button
                                >{/if}
                        {/if}
                        {#if transcript.can_manage_state}<div
                                class="flex flex-wrap gap-2"
                                aria-label="Discussion state"
                            >
                                {#each ['open', 'read_only', 'closed'] as status}<Button
                                        variant="outline"
                                        size="sm"
                                        disabled={busy ||
                                            Boolean(pendingCommand) ||
                                            Boolean(body.trim()) ||
                                            transcript.thread.status === status}
                                        onclick={() =>
                                            command('state', {
                                                thread_id: transcript.thread.id,
                                                status,
                                            })}
                                        >{status === 'open'
                                            ? 'Reopen'
                                            : status === 'closed'
                                              ? 'Close discussion'
                                              : 'Make read-only'}</Button
                                    >{/each}
                            </div>{/if}
                    </div>
                </details>
            {/if}
            {#if transcript.can_send || pendingCommand?.kind === 'send' || body.trim()}
                <form
                    data-tour="messages-composer"
                    class="shrink-0 space-y-2 border-t pt-4"
                    onsubmit={(event) => {
                        event.preventDefault();
                        command('send', {
                            thread_id: transcript.thread.id,
                            body,
                        });
                    }}
                >
                    <label
                        class="block text-sm font-medium"
                        for="governance-message-reply">Reply</label
                    >
                    <Textarea
                        id="governance-message-reply"
                        bind:value={body}
                        maxlength="8000"
                        required
                        disabled={busy}
                        readonly={Boolean(pendingCommand) ||
                            !transcript.can_send}
                    />
                    {#if !pendingCommand}<div class="flex gap-2">
                            {#if transcript.can_send}<Button
                                    type="submit"
                                    disabled={busy || !body.trim()}
                                    >Send reply</Button
                                >{/if}
                            <Button
                                type="button"
                                variant="outline"
                                disabled={busy || !body.trim()}
                                onclick={() => (body = '')}>Clear reply</Button
                            >
                        </div>{/if}
                </form>
            {:else}<p class="text-muted-foreground text-sm">
                    This discussion is readable; replies are unavailable.
                </p>{/if}
        {:else if active}<p role="status" class="text-muted-foreground text-sm">
                Loading discussion history…
            </p>
        {:else}<p class="text-muted-foreground text-sm">
                Select a governance discussion to view its history.
            </p>{/if}
    </article>
</section>
