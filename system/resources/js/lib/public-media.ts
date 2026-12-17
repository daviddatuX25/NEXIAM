export const ADMISSION_TUTORIAL_YOUTUBE_ID = 'iWRKM_cOods';

export const ADMISSION_TUTORIAL_YOUTUBE_WATCH_URL =
    'https://youtu.be/iWRKM_cOods';

export const ADMISSION_TUTORIAL_VIDEO_SRC =
    '/assets/branding/ispsc/media/ispsc-tagudin-admission-guide.mp4?v=20261124';

export interface YouTubePlayerLike {
    mute?: () => void;
    unMute?: () => void;
    playVideo?: () => void;
    pauseVideo?: () => void;
    destroy?: () => void;
}

export interface YouTubeApiLike {
    Player?: new (
        element: HTMLElement | string,
        options: {
            events?: {
                onReady?: () => void;
                onError?: (event: { data?: number }) => void;
            };
        },
    ) => YouTubePlayerLike;
}

export function buildAdmissionTutorialYoutubeEmbedUrl(options?: {
    autoplay?: boolean;
    muted?: boolean;
}): string {
    const params = new URLSearchParams({
        rel: '0',
        modestbranding: '1',
        playsinline: '1',
        enablejsapi: '1',
    });

    if (options?.autoplay) {
        params.set('autoplay', '1');
    }

    if (options?.muted) {
        params.set('mute', '1');
    }

    return `https://www.youtube-nocookie.com/embed/${ADMISSION_TUTORIAL_YOUTUBE_ID}?${params.toString()}`;
}
