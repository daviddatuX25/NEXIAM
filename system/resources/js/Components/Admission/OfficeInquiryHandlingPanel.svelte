<script lang="ts">
    import { onDestroy, untrack } from 'svelte';
    import { Button } from '@/Components/ui/button';
    import { Input } from '@/Components/ui/input';
    import { Textarea } from '@/Components/ui/textarea';
    import { csrfHeaders, newIdempotencyKey } from '@/lib/utils.js';
    import * as Dialog from '@/Components/ui/dialog';

    type Handling = {
        handler_id: string | null;
        handler_version: string;
        handler?: { name?: string | null } | null;
        handler_recoverable: boolean;
        can_claim: boolean;
        can_release: boolean;
    };
    type HandlingCommand = 'claim' | 'release' | 'assistance';
    let {
        handling,
        inquiryId,
        urls,
        onNavigationStateChange = () => {},
        presentation = 'inline',
        open = $bindable(false),
        onHandlingStateChange = () => {},
        onDialogCloseFocus = () => {},
    }: {
        handling: Handling;
        inquiryId: string;
        urls: {
            claim: string;
            release: string;
            snapshot: string;
            assistance?: string | null;
        };
        onNavigationStateChange?: (state: {
            source: string;
            locked: boolean;
        }) => void;
        presentation?: 'inline' | 'dialog';
        open?: boolean;
        onHandlingStateChange?: (state: {
            handling: Handling;
            busy: boolean;
            uncertain: boolean;
        }) => void;
        onDialogCloseFocus?: (event: Event) => void;
    } = $props();
    let current = $state<Handling>(untrack(() => handling));
    let busy = $state(false);
    let error = $state('');
    let status = $state('');
    let pending = $state<{
        kind: HandlingCommand;
        fingerprint: string;
        key: string;
        payload: Record<string, string | null>;
    } | null>(null);
    let uncertain = $state(false);
    let assistanceOpen = $state(false);
    let reviewed = $state(false);
    let subject = $state('');
    let summary = $state('');
    let disposed = false;
    $effect(() => {
        const state = {
            source: 'handling',
            locked: Boolean(
                pending || uncertain || subject.trim() || summary.trim(),
            ),
        };
        untrack(() => onNavigationStateChange(state));
    });
    $effect(() => {
        const nextHandling = handling;
        untrack(() => {
            if (nextHandling && nextHandling !== current) {
                current = nextHandling;
            }
        });
    });
    $effect(() => {
        const h = current;
        const b = busy;
        const u = uncertain;
        untrack(() =>
            onHandlingStateChange({ handling: h, busy: b, uncertain: u }),
        );
    });
    onDestroy(() => {
        disposed = true;
        onNavigationStateChange({ source: 'handling', locked: false });
    });

    async function refresh() {
        const response = await fetch(urls.snapshot, {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { Accept: 'application/json' },
        });
        if (!response.ok)
            throw new Error(
                'Current handling state could not be loaded. Refresh this conversation.',
            );
        const snapshot = await response.json();
        if (!disposed && snapshot.handling) current = snapshot.handling;
    }

    async function submit(kind: HandlingCommand) {
        if (busy || (uncertain && pending?.kind !== kind)) return;
        const payload: Record<string, string | null> =
            uncertain && pending
                ? pending.payload
                : kind === 'assistance'
                  ? {
                        subject: subject.trim(),
                        body: summary.trim(),
                        office_inquiry_id: inquiryId,
                    }
                  : {
                        expected_handler_id: current.handler_id,
                        expected_handler_version: current.handler_version,
                    };
        if (
            kind === 'assistance' &&
            (!reviewed || !payload.subject || !payload.body || !urls.assistance)
        )
            return;
        const fingerprint = JSON.stringify({ kind, payload });
        if (pending?.fingerprint !== fingerprint) {
            if (uncertain) return;
            pending = { kind, fingerprint, key: newIdempotencyKey(), payload };
        }
        busy = true;
        error = '';
        status = '';
        let responded = false;
        try {
            const response = await fetch(
                kind === 'assistance' ? urls.assistance! : urls[kind],
                {
                    method: 'POST',
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: {
                        ...csrfHeaders(),
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        ...pending.payload,
                        idempotency_key: pending.key,
                    }),
                },
            );
            responded = true;
            uncertain = uncertain || response.status >= 500;
            const result = await response.json().catch(() => ({}));
            if (!response.ok)
                throw new Error(
                    result.message ??
                        'The request did not complete. Refresh the handling state or retry the same request.',
                );
            if (disposed) return;
            pending = null;
            uncertain = false;
            if (kind === 'assistance') {
                assistanceOpen = false;
                reviewed = false;
                subject = '';
                summary = '';
                status =
                    'Internal assistance topic created. This applicant inquiry stays with its original office.';
            } else {
                await refresh();
                if (!disposed) status = 'Handling responsibility updated.';
            }
        } catch (failure) {
            if (!responded && !disposed) uncertain = true;
            if (!disposed)
                error =
                    failure instanceof Error
                        ? failure.message
                        : 'The result is uncertain. Retry without changing the request to resolve it safely.';
        } finally {
            if (!disposed) busy = false;
        }
    }
</script>

{#snippet panelContent()}
    <section
        class="border-border bg-card space-y-3 rounded-lg border p-3"
        aria-label="Inquiry handling"
        aria-busy={busy}
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm">
                Handling: <span class="font-medium"
                    >{current.handler?.name ??
                        (current.handler_recoverable
                            ? 'Previous handler unavailable'
                            : current.handler_id
                              ? 'Assigned staff member'
                              : 'Unclaimed')}</span
                >
            </p>
            <div class="flex flex-wrap gap-2">
                {#if current.can_claim && !current.can_release}<Button
                        class="min-h-11"
                        variant="outline"
                        disabled={busy || uncertain}
                        onclick={() => submit('claim')}
                        >{current.handler_recoverable
                            ? 'Recover handling'
                            : 'Handle inquiry'}</Button
                    >{/if}
                {#if current.can_release}<Button
                        class="min-h-11"
                        variant="outline"
                        disabled={busy || uncertain}
                        onclick={() => submit('release')}
                        >Release handling</Button
                    >{/if}
                {#if urls.assistance}<Button
                        class="min-h-11"
                        variant="outline"
                        disabled={busy}
                        onclick={() => {
                            assistanceOpen = !assistanceOpen;
                            reviewed = uncertain;
                        }}>Request other-office help</Button
                    >{/if}
            </div>
        </div>
        {#if error}<p role="alert" class="text-destructive text-sm">{error}</p>
            <Button
                variant="outline"
                class="min-h-11"
                disabled={busy}
                onclick={async () => {
                    try {
                        await refresh();
                        error = '';
                    } catch (failure) {
                        error =
                            failure instanceof Error
                                ? failure.message
                                : 'Refresh failed.';
                    }
                }}>Refresh handling state</Button
            >{/if}
        {#if status}<p role="status" class="text-muted-foreground text-sm">
                {status}
            </p>{/if}
        {#if uncertain && pending}<p
                role="status"
                class="text-muted-foreground text-sm"
            >
                The result is uncertain. Retry the same request before changing
                it; the confirmation identity is retained.
            </p>
            <Button
                variant="outline"
                class="min-h-11"
                disabled={busy}
                onclick={() => {
                    if (pending) submit(pending.kind);
                }}>Retry original request</Button
            >{/if}
        {#if assistanceOpen}
            <form
                class="border-border space-y-3 border-t pt-3"
                onsubmit={(event) => {
                    event.preventDefault();
                    if (reviewed) submit('assistance');
                    else reviewed = true;
                }}
            >
                <p class="text-muted-foreground text-sm">
                    Write only the information you are authorized to share with
                    the other office. The applicant transcript is not forwarded;
                    this inquiry stays with your office.
                </p>
                <label class="block space-y-1 text-sm"
                    ><span>Internal topic</span><Input
                        bind:value={subject}
                        maxlength={120}
                        required
                        readonly={reviewed || uncertain}
                    /></label
                >
                <label class="block space-y-1 text-sm"
                    ><span>Safe assistance summary</span><Textarea
                        bind:value={summary}
                        maxlength={4000}
                        required
                        readonly={reviewed || uncertain}
                    /></label
                >
                {#if reviewed}<p role="status" class="text-sm font-medium">
                        Review the exact subject and summary above before
                        sending to the other office.
                    </p>{/if}
                <div class="flex flex-wrap gap-2">
                    <Button type="submit" class="min-h-11" disabled={busy}
                        >{reviewed
                            ? 'Send internal assistance request'
                            : 'Review assistance request'}</Button
                    >{#if reviewed}<Button
                            type="button"
                            variant="outline"
                            class="min-h-11"
                            disabled={busy || uncertain}
                            onclick={() => {
                                reviewed = false;
                            }}>Edit summary</Button
                        >{/if}<Button
                        type="button"
                        variant="outline"
                        class="min-h-11"
                        disabled={busy}
                        onclick={() => {
                            assistanceOpen = false;
                        }}>Cancel</Button
                    >
                </div>
            </form>
        {/if}
    </section>
{/snippet}

{#if presentation === 'dialog'}
    <Dialog.Root bind:open>
        <Dialog.Content
            class="max-h-[calc(100vh-2rem)] max-w-xl overflow-y-auto"
            onCloseAutoFocus={onDialogCloseFocus}
        >
            <Dialog.Header>
                <Dialog.Title>Inquiry handling</Dialog.Title>
                <Dialog.Description
                    >Manage office inquiry assignment and inter-office
                    assistance requests.</Dialog.Description
                >
            </Dialog.Header>
            {@render panelContent()}
        </Dialog.Content>
    </Dialog.Root>
{:else}
    {@render panelContent()}
{/if}
