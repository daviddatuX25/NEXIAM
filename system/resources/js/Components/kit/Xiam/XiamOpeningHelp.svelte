<script lang="ts">
    import { Button } from '@/Components/ui/button';

    let {
        starters = [],
        onChoose,
        disabled = false,
    } = $props<{
        starters?: Array<{ id: string; label: string; prompt: string }>;
        onChoose: (prompt: string) => void;
        disabled?: boolean;
    }>();

    const visibleStarters = $derived(starters.slice(0, 3));
</script>

<section class="space-y-3" aria-label="Xiam opening help">
    <p class="text-foreground text-[14px] leading-relaxed">
        I can help with examination-session information currently available to
        this workspace. Choose a prompt to edit it; choosing one does not send
        it.
    </p>

    {#if visibleStarters.length > 0}
        <div class="flex flex-col gap-2">
            {#each visibleStarters as starter (starter.id)}
                <Button
                    type="button"
                    variant="outline"
                    class="h-auto min-h-[44px] w-full min-w-[44px] justify-start px-3 py-2 text-left text-[14px] leading-snug whitespace-normal"
                    {disabled}
                    onclick={() => onChoose(starter.prompt)}
                >
                    {starter.label}
                </Button>
            {/each}
        </div>
    {/if}
</section>
