<script lang="ts">
    import { onDestroy, onMount } from 'svelte';
    import { Compass, Sparkles, Volume2, VolumeX, X } from 'lucide-svelte';
    import { Button } from '@/Components/ui/button';
    import { ADMISSION_TUTORIAL_VIDEO_SRC } from '@/lib/public-media';
    import AdmissionTutorialPlayer from '@/Components/public/AdmissionTutorialPlayer.svelte';

    const STORAGE_KEY = 'nexiam:home-welcome-cloud:v1';

    let {
        enabled = true,
        delayAfterSplashMs = 180,
        onStartTour,
    }: {
        enabled?: boolean;
        delayAfterSplashMs?: number;
        onStartTour?: () => void;
    } = $props();

    let open = $state(false);
    let videoMuted = $state(true);
    let showSoundPrompt = $state(true);

    function markSeen(): void {
        try {
            localStorage.setItem(STORAGE_KEY, 'seen');
        } catch {
            // Ignore private-browsing storage limits.
        }
    }

    function alreadySeen(): boolean {
        try {
            return localStorage.getItem(STORAGE_KEY) === 'seen';
        } catch {
            return false;
        }
    }

    function toggleSound(): void {
        const nextMuted = !videoMuted;
        videoMuted = nextMuted;
        if (!nextMuted) {
            showSoundPrompt = false;
        }
    }

    function closeCloud(): void {
        open = false;
        markSeen();
    }

    function handleStartTour(): void {
        open = false;
        markSeen();
        onStartTour?.();
    }

    function handleKeydown(event: KeyboardEvent): void {
        if (event.key === 'Escape' && open) {
            event.preventDefault();
            closeCloud();
        }
    }

    onMount(() => {
        if (!enabled || alreadySeen()) return;

        let revealTimer: number | undefined;
        let fallbackTimer: number | undefined;
        let revealed = false;

        const revealCloud = () => {
            if (revealed) return;
            revealed = true;
            window.removeEventListener('nexiam:splash-dismissed', onSplashDone);
            if (fallbackTimer !== undefined) window.clearTimeout(fallbackTimer);
            revealTimer = window.setTimeout(() => {
                if (alreadySeen()) return;
                videoMuted = true;
                showSoundPrompt = true;
                open = true;
            }, Math.max(0, delayAfterSplashMs));
        };

        const onSplashDone = () => {
            revealCloud();
        };

        const win = window as unknown as {
            __nexiamSplashActive?: boolean;
            __nexiamSplashDismissed?: boolean;
        };
        const splashRunning =
            win.__nexiamSplashActive === true && win.__nexiamSplashDismissed !== true;

        if (splashRunning) {
            window.addEventListener('nexiam:splash-dismissed', onSplashDone, { once: true });
            fallbackTimer = window.setTimeout(revealCloud, 1750);
        } else {
            revealCloud();
        }

        return () => {
            window.removeEventListener('nexiam:splash-dismissed', onSplashDone);
            if (revealTimer !== undefined) window.clearTimeout(revealTimer);
            if (fallbackTimer !== undefined) window.clearTimeout(fallbackTimer);
        };
    });

    onDestroy(() => {
        open = false;
    });
</script>

<svelte:window onkeydown={handleKeydown} />

{#if open}
    <div
        class="bg-background/50 fixed inset-0 z-50 flex items-center justify-center p-4 backdrop-blur-xs"
        role="presentation"
        onclick={(event) => {
            if (event.target === event.currentTarget) closeCloud();
        }}
    >
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="home-welcome-cloud-title"
            class="cloud-drift relative w-full max-w-2xl"
        >
            <!-- Fluffy cumulus cloud puffs around the card -->
            <div class="pointer-events-none absolute inset-0 -z-10" aria-hidden="true">
                <div class="bg-card/95 border-border/50 absolute -top-9 left-8 size-28 rounded-full border shadow-sm sm:-top-11 sm:left-16 sm:size-36"></div>
                <div class="bg-card/95 border-border/50 absolute -top-12 left-1/2 size-36 -translate-x-1/2 rounded-full border shadow-sm sm:-top-14 sm:size-44"></div>
                <div class="bg-card/95 border-border/50 absolute -top-8 right-8 size-24 rounded-full border shadow-sm sm:-top-10 sm:right-16 sm:size-32"></div>
                <div class="bg-card/95 border-border/50 absolute -bottom-5 left-12 size-24 rounded-full border sm:left-20 sm:size-28"></div>
                <div class="bg-card/95 border-border/50 absolute -bottom-6 right-12 size-24 rounded-full border sm:right-20 sm:size-28"></div>
            </div>

            <!-- Main floating cloud frame -->
            <div class="bg-card/95 border-border/60 relative rounded-3xl border px-5 py-5 shadow-2xl sm:px-7 sm:py-6">
                <div class="flex items-start justify-between gap-3 pb-3">
                    <div class="min-w-0">
                        <span class="bg-primary/10 text-primary inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold">
                            <Sparkles class="size-3.5" aria-hidden="true" />
                            <span>First-time visitor guide · 1:32</span>
                        </span>
                        <h2
                            id="home-welcome-cloud-title"
                            class="text-foreground mt-1.5 text-base font-bold tracking-tight sm:text-lg"
                        >
                            How ISPSC Tagudin admissions work
                        </h2>
                    </div>

                    <div class="flex shrink-0 items-center gap-1.5">
                        <button
                            type="button"
                            class="text-muted-foreground hover:bg-muted/70 hover:text-foreground inline-flex size-8 items-center justify-center rounded-full transition-colors"
                            aria-label={videoMuted ? 'Unmute admission guide video' : 'Mute admission guide video'}
                            onclick={toggleSound}
                        >
                            {#if videoMuted}
                                <VolumeX class="size-4" />
                            {:else}
                                <Volume2 class="size-4" />
                            {/if}
                        </button>

                        <button
                            type="button"
                            class="text-muted-foreground hover:bg-muted/70 hover:text-foreground inline-flex size-8 items-center justify-center rounded-full transition-colors"
                            aria-label="Close welcome guide"
                            onclick={closeCloud}
                        >
                            <X class="size-4" />
                        </button>
                    </div>
                </div>

                <div class="relative">
                    <AdmissionTutorialPlayer
                        title="How ISPSC Tagudin admissions work"
                        autoplay={true}
                        active={open}
                        bind:muted={videoMuted}
                        fallbackSrc={ADMISSION_TUTORIAL_VIDEO_SRC}
                        iframePreload="auto"
                    />

                    {#if showSoundPrompt && videoMuted}
                        <button
                            type="button"
                            class="border-white/25 bg-black/75 hover:bg-black/90 absolute top-3 left-3 inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-semibold text-white backdrop-blur-xs transition"
                            onclick={toggleSound}
                        >
                            <Volume2 class="size-3.5 text-emerald-300" aria-hidden="true" />
                            <span>Tap for sound</span>
                        </button>
                    {/if}
                </div>

                <div class="mt-4 flex flex-col-reverse items-stretch justify-between gap-2 sm:flex-row sm:items-center">
                    <button
                        type="button"
                        class="text-muted-foreground hover:text-primary inline-flex items-center justify-center gap-1.5 px-2 py-1.5 text-xs font-medium transition-colors sm:justify-start"
                        onclick={handleStartTour}
                    >
                        <Compass class="size-3.5" aria-hidden="true" />
                        <span>Take a quick guided tour of the page</span>
                    </button>

                    <Button
                        type="button"
                        onclick={closeCloud}
                    >
                        Continue to homepage
                    </Button>
                </div>
            </div>
        </div>
    </div>
{/if}

<style>
    .cloud-drift {
        animation:
            cloud-entrance 420ms cubic-bezier(0.22, 1, 0.36, 1) both,
            cloud-float 6s ease-in-out 420ms infinite;
    }

    @keyframes cloud-entrance {
        from {
            opacity: 0;
            transform: scale(0.93) translateY(14px);
        }
        to {
            opacity: 1;
            transform: scale(1) translateY(0);
        }
    }

    @keyframes cloud-float {
        0%, 100% {
            transform: translateY(0);
        }
        50% {
            transform: translateY(-5px);
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .cloud-drift {
            animation: none;
        }
    }
</style>
