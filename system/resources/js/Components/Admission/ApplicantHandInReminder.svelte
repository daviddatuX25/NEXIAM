<script>
    import { ArrowRight, Info, MapPin, School, UserRound } from 'lucide-svelte';

    let { reminder = null } = $props();

    function openWayfinder(roomId) {
        window.dispatchEvent(new CustomEvent('nexiam:open-wayfinding', { detail: { roomId } }));
    }
</script>

{#if reminder}
    <section class="border-border/80 bg-card mb-4 rounded-xl border p-4" aria-labelledby="applicant-hand-in-heading">
        <div class="flex items-center justify-center gap-5 py-2 text-primary" aria-hidden="true">
            <UserRound class="size-9" strokeWidth={1.6} />
            <ArrowRight class="hand-in-arrow size-7" strokeWidth={1.6} />
            <School class="size-10" strokeWidth={1.6} />
        </div>
        <div class="flex items-center justify-center gap-1">
            <h2 id="applicant-hand-in-heading" class="text-center text-sm font-semibold">Bring outstanding documents to the Registrar if you haven't already.</h2>
            <details class="relative shrink-0">
                <summary class="flex size-11 cursor-pointer list-none items-center justify-center rounded-md text-muted-foreground hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring [&::-webkit-details-marker]:hidden" aria-label="More information about Registrar document hand-in">
                    <Info class="size-4" aria-hidden="true" />
                </summary>
                <div class="border-border bg-popover text-popover-foreground absolute right-0 z-10 mt-1 w-72 max-w-[calc(100vw-3rem)] space-y-3 rounded-lg border p-4 text-sm shadow-lg">
                    <p>Not yet verified does not mean your documents were not received. If you already handed them in, contact the Registrar to confirm receipt or whether another visit is needed, and follow any correction instructions.</p>
                    {#if reminder.location}
                        <div class="space-y-1">
                            <p class="font-medium">Hand-in location: {reminder.location.name}</p>
                            {#if reminder.location.building_name}<p>{reminder.location.building_name}</p>{/if}
                            {#if reminder.location.floor_level}<p>{reminder.location.floor_level}</p>{/if}
                            {#if reminder.location.directions}<p>{reminder.location.directions}</p>{/if}
                            {#if reminder.location.coordinates_available}
                                <button type="button" class="inline-flex min-h-11 items-center gap-2 rounded-md border px-3 font-medium hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" onclick={() => openWayfinder(reminder.location.id)}><MapPin class="size-4" aria-hidden="true" />Open in Wayfinder</button>
                            {/if}
                        </div>
                    {:else}
                        <p>The receiving location is unavailable. Contact the Registrar{#if reminder.contact?.phone}{' at '}{reminder.contact.phone}{/if}{#if reminder.contact?.email}{' or '}<a class="underline" href="mailto:{reminder.contact.email}">{reminder.contact.email}</a>{/if}.</p>
                    {/if}
                </div>
            </details>
        </div>
    </section>
{/if}

<style>
    @media (prefers-reduced-motion: no-preference) {
        :global(.hand-in-arrow) {
            animation: hand-in-direction 2s ease-in-out infinite;
        }
    }

    @keyframes hand-in-direction {
        0%, 100% { transform: translateX(0); }
        50% { transform: translateX(4px); }
    }
</style>
