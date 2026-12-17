<script lang="ts">
    import { Button } from '@/Components/ui/button';
    import type {
        XiamSessionCollection,
        XiamSessionCollectionRow,
    } from '@/lib/xiam-session-collection';

    let {
        collection,
        onView,
        onAsk,
        expandedRowId = null,
        pendingRowId = null,
        actionError = '',
        disabled = false,
    } = $props<{
        collection: XiamSessionCollection;
        onView: (
            collection: XiamSessionCollection,
            row: XiamSessionCollectionRow,
        ) => Promise<void> | void;
        onAsk: (
            collection: XiamSessionCollection,
            row: XiamSessionCollectionRow,
        ) => Promise<void> | void;
        expandedRowId?: number | null;
        pendingRowId?: number | null;
        actionError?: string;
        disabled?: boolean;
    }>();
    const rows = $derived((collection?.rows ?? []).slice(0, 5));

    function formatStart(value) {
        if (!value) {
            return 'Start time unknown';
        }

        const date = new Date(value);
        if (Number.isNaN(date.getTime())) {
            return 'Start time unknown';
        }

        return new Intl.DateTimeFormat('en-PH', {
            dateStyle: 'medium',
            timeStyle: 'short',
            timeZone: 'Asia/Manila',
        }).format(date);
    }
</script>

<section class="space-y-2.5" aria-label="Examination sessions">
    <header class="space-y-0.5">
        <h2 class="text-foreground text-[14px] font-semibold">
            Examination sessions
        </h2>
        <p class="text-muted-foreground text-[12px]">
            Showing up to five sessions
        </p>
    </header>

    {#if rows.length === 0}
        <p
            class="border-border/70 bg-muted/20 text-muted-foreground rounded-lg border px-3 py-2.5 text-[14px]"
        >
            No examination sessions were returned for this request.
        </p>
    {:else}
        <ul class="divide-border/60 divide-y">
            {#each rows as row (row.id)}
                <li class="space-y-2 py-2.5 first:pt-0 last:pb-0">
                    <div class="min-w-0 space-y-0.5">
                        <p
                            class="text-foreground text-[14px] leading-snug font-semibold break-words"
                        >
                            {row.code}
                        </p>
                        <p
                            class="text-muted-foreground text-[12px] leading-snug break-words"
                        >
                            {row.status} · {formatStart(row.starts_at)} (Asia/Manila)
                        </p>
                    </div>

                    <div class="flex w-full flex-col gap-1.5">
                        <Button
                            type="button"
                            variant="outline"
                            class="h-auto min-h-[44px] w-full min-w-[44px] justify-center py-2 text-[14px] break-words whitespace-normal"
                            disabled={disabled ||
                                pendingRowId !== null ||
                                !row.actions.includes('view_facts')}
                            onclick={() => onView(collection, row)}
                        >
                            {#if pendingRowId === row.id}View facts…{:else}View
                                facts{/if}
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            class="h-auto min-h-[44px] w-full min-w-[44px] justify-center py-2 text-[14px] break-words whitespace-normal"
                            disabled={disabled ||
                                pendingRowId !== null ||
                                !row.actions.includes('ask')}
                            onclick={() => onAsk(collection, row)}
                        >
                            Ask about this session
                        </Button>
                    </div>

                    {#if pendingRowId === row.id}
                        <p
                            class="text-muted-foreground text-[12px]"
                            role="status"
                            aria-live="polite"
                        >
                            Checking current session access…
                        </p>
                    {/if}

                    {#if expandedRowId === row.id}
                        <dl
                            class="bg-muted/30 space-y-1 rounded-lg px-3 py-2 text-[12px]"
                        >
                            <div class="flex flex-wrap gap-x-1">
                                <dt class="text-foreground font-medium">
                                    Session:
                                </dt>
                                <dd class="text-muted-foreground break-all">
                                    {row.code}
                                </dd>
                            </div>
                            <div class="flex flex-wrap gap-x-1">
                                <dt class="text-foreground font-medium">
                                    Status:
                                </dt>
                                <dd class="text-muted-foreground break-words">
                                    {row.status}
                                </dd>
                            </div>
                            <div class="flex flex-wrap gap-x-1">
                                <dt class="text-foreground font-medium">
                                    Starts:
                                </dt>
                                <dd class="text-muted-foreground break-words">
                                    {formatStart(row.starts_at)} (Asia/Manila)
                                </dd>
                            </div>
                        </dl>
                    {/if}
                </li>
            {/each}
        </ul>
    {/if}

    {#if actionError}
        <p
            class="bg-destructive/10 text-destructive rounded-md px-3 py-2 text-[14px]"
            role="alert"
        >
            {actionError}
        </p>
    {/if}
</section>
