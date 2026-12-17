<script lang="ts">
    import { onDestroy, onMount, tick, untrack } from 'svelte';
    import { ExternalLink, RefreshCw } from 'lucide-svelte';
    import {
        ADMISSION_TUTORIAL_VIDEO_SRC,
        ADMISSION_TUTORIAL_YOUTUBE_WATCH_URL,
        buildAdmissionTutorialYoutubeEmbedUrl,
        type YouTubeApiLike,
        type YouTubePlayerLike,
    } from '@/lib/public-media';

    let {
        title = 'How ISPSC Tagudin admissions work',
        autoplay = false,
        active = true,
        muted = $bindable(false),
        fallbackSrc = ADMISSION_TUTORIAL_VIDEO_SRC,
        youtubeWatchUrl = ADMISSION_TUTORIAL_YOUTUBE_WATCH_URL,
        iframePreload = 'metadata',
    }: {
        title?: string;
        autoplay?: boolean;
        active?: boolean;
        muted?: boolean;
        fallbackSrc?: string;
        youtubeWatchUrl?: string;
        iframePreload?: 'auto' | 'metadata';
    } = $props();

    let useFallback = $state(false);
    let fallbackReason = $state<string | null>(null);
    let iframeEl = $state<HTMLIFrameElement | null>(null);
    let videoEl = $state<HTMLVideoElement | null>(null);
    let ytPlayer: YouTubePlayerLike | null = null;
    let destroyed = false;

    // Capture initial embed parameters so runtime mute/unmute uses YT.Player API without reloading the iframe.
    const embedSrc = buildAdmissionTutorialYoutubeEmbedUrl(
        untrack(() => ({
            autoplay,
            muted,
        })),
    );

    function syncYoutubeMute(nextMuted: boolean): void {
        if (!ytPlayer) return;
        try {
            if (nextMuted) {
                ytPlayer.mute?.();
            } else {
                ytPlayer.unMute?.();
                ytPlayer.playVideo?.();
            }
        } catch {
            // Ignore player teardown races.
        }
    }

    function syncFallbackMute(nextMuted: boolean): void {
        if (!videoEl) return;
        videoEl.muted = nextMuted;
        if (!nextMuted && videoEl.paused && typeof videoEl.play === 'function') {
            void videoEl.play().catch(() => {});
        }
    }

    export function switchToFallback(reason = 'Server backup video active'): void {
        if (useFallback) return;
        fallbackReason = reason;
        useFallback = true;

        if (ytPlayer) {
            try {
                ytPlayer.destroy?.();
            } catch {
                // Ignore destroy race.
            }
            ytPlayer = null;
        }

        void startFallbackPlayback();
    }

    async function startFallbackPlayback(): Promise<void> {
        await tick();
        const el = videoEl;
        if (!el || typeof el.play !== 'function') return;

        el.muted = muted;
        try {
            await el.play();
        } catch {
            muted = true;
            el.muted = true;
            try {
                await el.play();
            } catch {
                // Native controls remain available for manual play.
            }
        }
    }

    function attachYoutubePlayer(): void {
        if (destroyed || useFallback || !iframeEl) return;
        const win = window as unknown as { YT?: YouTubeApiLike };
        const PlayerCtor = win.YT?.Player;
        if (!PlayerCtor) return;

        try {
            ytPlayer = new PlayerCtor(iframeEl, {
                events: {
                    onReady: () => {
                        syncYoutubeMute(muted);
                    },
                    onError: () => {
                        switchToFallback(
                            'YouTube video is unavailable; playing server backup video.',
                        );
                    },
                },
            });
        } catch {
            // Keep standard iframe rendering if API instantiation fails.
        }
    }

    function ensureYoutubeApiLoaded(): void {
        if (typeof window === 'undefined' || useFallback) return;

        const win = window as unknown as {
            YT?: YouTubeApiLike;
            onYouTubeIframeAPIReady?: () => void;
            __nexiamYtReadyListeners?: Array<() => void>;
        };

        if (win.YT?.Player) {
            attachYoutubePlayer();
            return;
        }

        win.__nexiamYtReadyListeners ??= [];
        win.__nexiamYtReadyListeners.push(attachYoutubePlayer);

        const prevReady = win.onYouTubeIframeAPIReady;
        win.onYouTubeIframeAPIReady = () => {
            if (typeof prevReady === 'function') {
                prevReady();
            }
            const listeners = win.__nexiamYtReadyListeners ?? [];
            win.__nexiamYtReadyListeners = [];
            for (const fn of listeners) {
                fn();
            }
        };

        const existingScript = document.querySelector(
            'script[data-nexiam-yt-api="1"]',
        );
        if (!existingScript) {
            const script = document.createElement('script');
            script.src = 'https://www.youtube.com/iframe_api';
            script.async = true;
            script.dataset.nexiamYtApi = '1';
            script.onerror = () => {
                switchToFallback(
                    'Unable to reach YouTube; playing server backup video.',
                );
            };
            document.head.appendChild(script);
        }
    }

    $effect(() => {
        if (useFallback) {
            syncFallbackMute(muted);
        } else {
            syncYoutubeMute(muted);
        }
    });

    $effect(() => {
        if (!active) {
            if (videoEl) {
                try {
                    videoEl.pause();
                    videoEl.currentTime = 0;
                } catch {
                    // Ignore cleanup race.
                }
            }
            if (ytPlayer) {
                try {
                    ytPlayer.pauseVideo?.();
                } catch {
                    // Ignore cleanup race.
                }
            }
        }
    });

    onMount(() => {
        ensureYoutubeApiLoaded();
    });

    onDestroy(() => {
        destroyed = true;
        if (videoEl) {
            try {
                videoEl.pause();
            } catch {
                // Ignore cleanup error.
            }
        }
        if (ytPlayer) {
            try {
                ytPlayer.destroy?.();
            } catch {
                // Ignore cleanup error.
            }
            ytPlayer = null;
        }
    });
</script>

<div class="space-y-2">
    <div class="relative overflow-hidden rounded-lg bg-black shadow-inner">
        {#if !useFallback}
            <iframe
                bind:this={iframeEl}
                src={embedSrc}
                {title}
                class="aspect-video w-full border-0 bg-black"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                allowfullscreen
                referrerpolicy="strict-origin-when-cross-origin"
                onerror={() =>
                    switchToFallback(
                        'Unable to load YouTube player; playing server backup video.',
                    )}
            ></iframe>
        {:else}
            <video
                bind:this={videoEl}
                src={fallbackSrc}
                controls
                {muted}
                autoplay
                preload={iframePreload}
                playsinline
                class="aspect-video w-full bg-black object-contain"
            >
                <a
                    href={fallbackSrc}
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    Download the admission tutorial video
                </a>
            </video>
        {/if}
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted-foreground">
        {#if !useFallback}
            <button
                type="button"
                class="hover:text-primary inline-flex items-center gap-1 font-medium underline-offset-2 hover:underline"
                onclick={() =>
                    switchToFallback('Switched to server backup video.')}
            >
                <RefreshCw class="size-3" aria-hidden="true" />
                <span>Not loading? Play server backup copy</span>
            </button>
            <a
                href={youtubeWatchUrl}
                target="_blank"
                rel="noopener noreferrer"
                class="hover:text-primary inline-flex items-center gap-1 font-medium underline-offset-2 hover:underline"
            >
                <span>Open on YouTube</span>
                <ExternalLink class="size-3" aria-hidden="true" />
            </a>
        {:else}
            <span>{fallbackReason ?? 'Playing server backup copy.'}</span>
            <button
                type="button"
                class="hover:text-primary inline-flex items-center gap-1 font-medium underline-offset-2 hover:underline"
                onclick={() => {
                    fallbackReason = null;
                    useFallback = false;
                    void tick().then(() => ensureYoutubeApiLoaded());
                }}
            >
                <span>Retry YouTube stream</span>
            </button>
        {/if}
    </div>
</div>
