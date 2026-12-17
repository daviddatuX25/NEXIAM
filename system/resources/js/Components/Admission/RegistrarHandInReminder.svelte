<script>
    import { MapPin } from 'lucide-svelte';

    let { reminder = null } = $props();

    function openWayfinder(roomId) {
        window.dispatchEvent(new CustomEvent('nexiam:open-wayfinding', { detail: { roomId } }));
    }
</script>

{#if reminder}
    <section class="border-border/80 bg-card space-y-3 rounded-xl border p-5" aria-labelledby="hand-in-reminder-heading">
        <div class="space-y-1">
            <h2 id="hand-in-reminder-heading" class="text-foreground text-base font-semibold">Next step: Registrar document verification</h2>
            <p class="text-muted-foreground text-sm">The following required physical items are not yet verified by the Registrar. This checklist records verification only, not whether you have already handed an item in.</p>
        </div>
        <ul class="list-disc space-y-1 pl-5 text-sm">
            {#each reminder.outstanding_items ?? [] as item, index (`${index}:${item}`)}<li>{item}</li>{/each}
        </ul>
        <p class="text-muted-foreground text-sm">If you have not handed these outstanding items in, visit campus and bring them to the Registrar{reminder.location ? ' at the listed hand-in location' : '; contact the Registrar first to confirm where to go'}.</p>
        <p class="text-muted-foreground text-sm">Already handed an item in? It remains unverified until the Registrar records verification. Follow any item-specific correction instructions and contact the Registrar to confirm receipt or whether another visit is needed.</p>
        {#if reminder.location}
            <div class="space-y-1 text-sm">
                <p class="font-medium">Hand-in location: {reminder.location.name}</p>
                {#if reminder.location.building_name}<p>{reminder.location.building_name}</p>{/if}
                {#if reminder.location.floor_level}<p>{reminder.location.floor_level}</p>{/if}
                {#if reminder.location.directions}<p>{reminder.location.directions}</p>{/if}
                {#if reminder.location.coordinates_available}
                    <button type="button" class="mt-2 inline-flex min-h-11 items-center gap-2 rounded-md border px-3 text-sm font-medium hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" onclick={() => openWayfinder(reminder.location.id)}><MapPin class="size-4" aria-hidden="true" />Open in Wayfinder</button>
                {/if}
            </div>
        {:else}
            <p class="text-sm">The receiving location is unavailable. Please contact the Registrar{#if reminder.contact?.phone} at {reminder.contact.phone}{/if}{#if reminder.contact?.email} or <a class="underline" href="mailto:{reminder.contact.email}">{reminder.contact.email}</a>{/if}.</p>
        {/if}
    </section>
{/if}
