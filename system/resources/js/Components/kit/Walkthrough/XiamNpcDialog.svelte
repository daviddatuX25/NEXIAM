<script lang="ts">
    import { onMount, tick } from 'svelte';
    import { usePage } from '@inertiajs/svelte';
    import XiamAvatar from '@/Components/kit/Xiam/XiamAvatar.svelte';
    import { getTour } from '@/lib/walkthrough/tours';
    import { resolveTour } from '@/lib/walkthrough/resolver';
    import { observeSpotlight } from '@/lib/walkthrough/spotlight';
    import {
        getWalkthroughAudio,
        normalizeNarrationText,
        pickWebSpeechVoice,
        preloadWalkthroughAudio,
        resolveCachedVoiceUrl,
        resolveServerVoiceUrl,
        unlockWalkthroughAudio,
    } from '@/lib/walkthrough/voice';
    import {
        PERSONA_CONFIGS,
        type TourDefinition,
        type TourDestination,
        type WalkthroughLocale,
    } from '@/lib/walkthrough/types';
    import {
        localizeChoiceLabel,
        localizeStepNarration,
        localizeStepText,
        localizeStepTitle,
    } from '@/lib/walkthrough/filipino';
    import {
        claimWalkthroughDialog,
        createWalkthroughDialogId,
        releaseWalkthroughDialog,
        walkthroughCoordinator,
        walkthroughLaunchBlocked,
        type WalkthroughPlaybackMode,
    } from '@/lib/walkthrough/coordinator';
    import ChevronLeft from 'lucide-svelte/icons/chevron-left';
    import ChevronRight from 'lucide-svelte/icons/chevron-right';
    import Sparkles from 'lucide-svelte/icons/sparkles';
    import Volume2 from 'lucide-svelte/icons/volume-2';
    import VolumeX from 'lucide-svelte/icons/volume-x';
    import X from 'lucide-svelte/icons/x';
    import Zap from 'lucide-svelte/icons/zap';
    import { resolveXiamSession, xiamShouldMount } from '@/types/xiam';

    let {
        tourKey,
        pageKey = undefined,
        context = undefined,
        definition = undefined,
        open = $bindable(false),
        canAskAi = undefined,
        onStepTarget = undefined,
    }: {
        tourKey: string;
        pageKey?: string;
        context?: unknown;
        definition?: TourDefinition;
        open?: boolean;
        canAskAi?: boolean;
        // eslint-disable-next-line no-unused-vars
        onStepTarget?: ((dataTour: string | undefined) => void) | undefined;
    } = $props();
    let page: any = undefined;
    try {
        page = usePage();
    } catch {
        // Graceful fallback when rendered outside Inertia context (e.g. tests)
    }
    const effectivePageKey = $derived(
        pageKey ?? (typeof page?.component === 'string' ? `page:${page.component}` : `tour:${tourKey}`),
    );

    function portal(node: HTMLElement) {
        document.body.appendChild(node);
        return {
            destroy() {
                if (node.parentNode) {
                    node.parentNode.removeChild(node);
                }
            },
        };
    }

    const tour = $derived(
        definition
            ? resolveTour(definition, context as any)
            : getTour(tourKey, context as any),
    );
    const dialogId = createWalkthroughDialogId();
    let currentStepId = $state('');
    let history = $state<string[]>([]);
    let activeInstanceKey = $state('');
    let dialogElement = $state<HTMLElement | null>(null);
    let frame = $state<HTMLElement | null>(null);
    let ring = $state<HTMLElement | null>(null);
    let readMode = $state(false);
    let localVoice = $state<SpeechSynthesisVoice | null>(null);
    let speaking = $state(false);
    let voiceBlockedByBrowser = $state(false);
    let utterance: SpeechSynthesisUtterance | null = null;
    let activeAudio: HTMLAudioElement | null = null;
    let activeNarrationKey: string | null = null;
    let speechToken = 0;
    let activeSessionToken = $state<string | null>(null);
    let playbackMode = $state(walkthroughCoordinator.getPlaybackMode());
    let voiceMode = $state<WalkthroughPlaybackMode>(walkthroughCoordinator.getVoiceMode());
    let walkthroughLocale = $state<WalkthroughLocale>(walkthroughCoordinator.getWalkthroughLocale());
    let reducedMotion = $state(false);
    let ownedDialog = false;
    let wasOpen = false;
    let replayReminder = $state<string | null>(null);
    let returnFocus: HTMLElement | null = null;

    $effect(() => {
        if (!open || !tour) {
            return;
        }
        const stepStillValid = Boolean(
            currentStepId && tour.steps.some((step) => step.id === currentStepId),
        );
        if (tour.instanceKey !== activeInstanceKey || !stepStillValid) {
            const wasUninitialized = activeInstanceKey === '';
            activeInstanceKey = tour.instanceKey;
            if (wasUninitialized || !stepStillValid) {
                const session = walkthroughCoordinator.activeForTour(tour.id);
                const resumeCursor = session?.cursor;
                currentStepId = resumeCursor && tour.steps.some((step) => step.id === resumeCursor)
                    ? resumeCursor
                    : tour.start || tour.steps[0]?.id || '';
                history = [];
            }
        }
    });

    $effect(() => {
        if (open && !wasOpen) {
            if (walkthroughLaunchBlocked(dialogElement)) {
                interruptTour(false);
                return;
            }
            if (!claimWalkthroughDialog(dialogId)) {
                open = false;
                return;
            }
            ownedDialog = true;
            wasOpen = true;
            readMode = false;
            const replayTrigger = !walkthroughCoordinator.replayReminderSeen()
                && typeof page?.component === 'string'
                && typeof page?.url === 'string'
                ? walkthroughCoordinator.replayReminderTrigger(tour?.id ?? tourKey, page.component, page.url)
                : null;
            replayReminder = replayTrigger
                ? `To replay this guide, choose “${replayTrigger.label}” (the question-mark icon) ${replayTrigger.location}.`
                : null;
            returnFocus = document.activeElement instanceof HTMLElement
                ? document.activeElement
                : null;
            const session = tour
                ? walkthroughCoordinator.activeForTour(tour.id)
                    ?? walkthroughCoordinator.beginManual(effectivePageKey, tour.revision, tour.id)
                : null;
            activeSessionToken = session?.token ?? null;
            if (replayReminder) {
                const openingScope = walkthroughCoordinator.getScope().key;
                void tick().then(() => {
                    if (open && replayReminder && walkthroughCoordinator.getScope().key === openingScope
                        && dialogElement?.querySelector('[data-xiam-replay-reminder]')) {
                        walkthroughCoordinator.markReplayReminderSeen();
                    }
                });
            }
            void tick().then(() => {
                if (!open) return;
                dialogElement?.focus();
            });
        } else if (!open && wasOpen) {
            wasOpen = false;
            activeSessionToken = null;
            activeInstanceKey = '';
            replayReminder = null;
            const focusTarget = returnFocus;
            returnFocus = null;
            if (ownedDialog) {
                releaseWalkthroughDialog(dialogId);
                ownedDialog = false;
            }
            void tick().then(() => {
                if (focusTarget?.isConnected) {
                    focusTarget.focus();
                }
            });
        }
    });

    $effect(() => {
        const dataTour = currentStep?.target?.dataTour;
        if (open) {
            onStepTarget?.(dataTour);
            if (!readMode && typeof window !== 'undefined') {
                window.dispatchEvent(new CustomEvent('nexiam:reveal-all'));
            }
        }
        const surfaceKey = currentStep?.target?.scopeKey ?? tour?.id;
        if (open && !readMode && dialogElement && frame && ring && dataTour && surfaceKey) {
            return observeSpotlight(dialogElement, ring, frame, surfaceKey, dataTour);
        }
    });

    $effect(() => {
        if (!open || !frame || !dialogElement) return;
        const layer = frame;
        const panel = dialogElement;
        const check = () => {
            if (open && walkthroughLaunchBlocked(panel)) interruptTour(false);
        };
        const observer = new MutationObserver((records) => {
            if (records.some(({ target }) => !layer.contains(target)
                && !(target instanceof HTMLElement && target.hasAttribute('data-xiam-spacer')))) check();
        });
        observer.observe(document.body, {
            subtree: true, childList: true, attributes: true,
            attributeFilter: ['aria-modal', 'data-camera-active', 'data-walkthrough-blocker', 'hidden', 'open', 'role'],
        });
        document.addEventListener('input', check, true);
        document.addEventListener('focusin', check, true);
        document.addEventListener('playing', check, true);
        return () => {
            observer.disconnect();
            document.removeEventListener('input', check, true);
            document.removeEventListener('focusin', check, true);
            document.removeEventListener('playing', check, true);
        };
    });

    const displayStepTitle = $derived(
        currentStep ? localizeStepTitle(currentStep, walkthroughLocale) : '',
    );
    const displayStepText = $derived(
        currentStep ? localizeStepText(currentStep, walkthroughLocale) : '',
    );
    const displayStepNarration = $derived(
        currentStep ? localizeStepNarration(currentStep, walkthroughLocale) : '',
    );

    const effectiveNarrationLocale = $derived(
        open && currentStep
            ? currentStep.narrationLocale === 'off'
                ? 'off'
                : walkthroughLocale
            : null,
    );
    const cachedAudioUrl = $derived(
        open && currentStep && effectiveNarrationLocale && effectiveNarrationLocale !== 'off'
            ? resolveCachedVoiceUrl(displayStepText, displayStepNarration, effectiveNarrationLocale)
            : null,
    );
    const serverAudioUrl = $derived(
        open && currentStep && effectiveNarrationLocale && effectiveNarrationLocale !== 'off'
            ? resolveServerVoiceUrl(displayStepText, displayStepNarration, effectiveNarrationLocale)
            : null,
    );

    function stopNarration(resetStepKey = true): void {
        speechToken += 1;
        if (activeAudio) {
            const audio = activeAudio;
            activeAudio = null;
            audio.onended = null;
            audio.onerror = null;
            audio.pause();
        }
        if (utterance) {
            utterance = null;
            if (typeof window !== 'undefined' && window.speechSynthesis) {
                window.speechSynthesis.cancel();
            }
        }
        speaking = false;
        if (resetStepKey) {
            activeNarrationKey = null;
        }
    }

    function speakWithWebSpeech(text: string): void {
        if (!localVoice || typeof SpeechSynthesisUtterance === 'undefined' || !window.speechSynthesis) {
            speaking = false;
            return;
        }
        const speech = new SpeechSynthesisUtterance(text);
        speech.voice = localVoice;
        speech.lang = localVoice.lang;
        speech.onend = speech.onerror = () => {
            if (utterance === speech) {
                utterance = null;
                speaking = false;
            }
        };
        utterance = speech;
        speaking = true;
        window.speechSynthesis.speak(speech);
    }

    function playAudioStream(
        audioUrl: string,
        fallbackServerUrl: string | null,
        speechText: string,
        token: number,
    ): void {
        const audio = getWalkthroughAudio(audioUrl);
        if (!audio) {
            if (localVoice) {
                speakWithWebSpeech(speechText);
            } else {
                speaking = false;
            }
            return;
        }

        activeAudio = audio;
        speaking = true;
        voiceBlockedByBrowser = false;

        audio.onended = () => {
            if (activeAudio === audio && token === speechToken) {
                activeAudio = null;
                speaking = false;
            }
        };

        const handleFailure = () => {
            if (activeAudio !== audio || token !== speechToken) {
                return;
            }
            activeAudio = null;
            if (fallbackServerUrl && fallbackServerUrl !== audioUrl) {
                playAudioStream(fallbackServerUrl, null, speechText, token);
                return;
            }
            if (localVoice) {
                speakWithWebSpeech(speechText);
            } else {
                speaking = false;
            }
        };

        audio.onerror = handleFailure;

        try {
            const playResult = audio.play();
            if (playResult && typeof playResult.catch === 'function') {
                playResult.catch((err: unknown) => {
                    if (activeAudio !== audio || token !== speechToken) {
                        return;
                    }
                    const errName =
                        err instanceof DOMException
                            ? err.name
                            : typeof err === 'object' && err !== null && 'name' in err
                              ? String((err as { name?: unknown }).name ?? '')
                              : '';
                    if (errName === 'NotAllowedError') {
                        activeAudio = null;
                        audio.onended = null;
                        audio.onerror = null;
                        speaking = false;
                        voiceBlockedByBrowser = true;
                        return;
                    }
                    handleFailure();
                });
            }
        } catch {
            handleFailure();
        }
    }

    function startStepNarration(
        step: NonNullable<typeof currentStep>,
        playbackKey: string,
        cachedUrl: string | null,
        serverUrl: string | null,
        localeOverride: WalkthroughLocale = walkthroughLocale,
    ): void {
        stopNarration(false);
        const locale = step.narrationLocale === 'off' ? 'off' : localeOverride;
        if (locale === 'off') {
            activeNarrationKey = null;
            return;
        }
        const speechText = normalizeNarrationText(localizeStepNarration(step, locale));
        if (!speechText) {
            activeNarrationKey = null;
            return;
        }

        activeNarrationKey = playbackKey;
        const myToken = speechToken;
        const primaryUrl = cachedUrl ?? serverUrl;
        if (primaryUrl && typeof Audio !== 'undefined') {
            playAudioStream(primaryUrl, serverUrl, speechText, myToken);
            return;
        }

        if (localVoice) {
            speakWithWebSpeech(speechText);
        }
    }

    $effect(() => {
        const locale = effectiveNarrationLocale;
        if (!locale || locale === 'off' || typeof window === 'undefined' || !window.speechSynthesis || typeof SpeechSynthesisUtterance === 'undefined') {
            localVoice = null;
            return;
        }
        const synthesis = window.speechSynthesis;
        const chooseVoice = () => {
            localVoice = pickWebSpeechVoice(synthesis.getVoices(), locale);
        };
        chooseVoice();
        synthesis.addEventListener('voiceschanged', chooseVoice);
        return () => synthesis.removeEventListener('voiceschanged', chooseVoice);
    });

    $effect(() => {
        if (!open || !currentStep || effectiveNarrationLocale === 'off' || voiceMode !== 'on') {
            stopNarration();
            voiceBlockedByBrowser = false;
            return;
        }
        if (activeNarrationKey !== stepPlaybackKey) {
            startStepNarration(currentStep, stepPlaybackKey, cachedAudioUrl, serverAudioUrl);
        }
    });

    $effect(() => {
        if (!tour || voiceMode !== 'on') {
            return;
        }
        const steps = tour.steps;
        if (!steps.length) {
            return;
        }
        const activeIdx = Math.max(0, steps.findIndex((step) => step.id === currentStepId));
        const altLocale: WalkthroughLocale = walkthroughLocale === 'en' ? 'fil' : 'en';
        const urlsToPreload: string[] = [];
        const addStepUrl = (step: (typeof steps)[number], locale: WalkthroughLocale) => {
            if (step.narrationLocale === 'off') return;
            const shown = localizeStepText(step, locale);
            const spoken = localizeStepNarration(step, locale);
            const url = resolveCachedVoiceUrl(shown, spoken, locale)
                ?? resolveServerVoiceUrl(shown, spoken, locale);
            if (url) urlsToPreload.push(url);
        };
        const lookahead = open ? 4 : 2;
        for (let offset = 0; offset <= lookahead; offset++) {
            const targetStep = steps[activeIdx + offset];
            if (!targetStep) break;
            addStepUrl(targetStep, walkthroughLocale);
            if (offset <= 1) addStepUrl(targetStep, altLocale);
        }
        if (urlsToPreload.length > 0) {
            preloadWalkthroughAudio(urlsToPreload);
        }
    });

    $effect(() => {
        if (!open || !voiceBlockedByBrowser || typeof window === 'undefined') {
            return;
        }
        const resumeOnGesture = () => {
            if (!open || voiceMode !== 'on' || !currentStep) {
                return;
            }
            unlockWalkthroughAudio();
            voiceBlockedByBrowser = false;
            startStepNarration(currentStep, stepPlaybackKey, cachedAudioUrl, serverAudioUrl);
        };
        window.addEventListener('pointerdown', resumeOnGesture, { once: true, capture: true });
        window.addEventListener('keydown', resumeOnGesture, { once: true, capture: true });
        return () => {
            window.removeEventListener('pointerdown', resumeOnGesture, true);
            window.removeEventListener('keydown', resumeOnGesture, true);
        };
    });

    function toggleNarration(): void {
        if (voiceBlockedByBrowser && voiceMode === 'on' && currentStep) {
            voiceBlockedByBrowser = false;
            startStepNarration(currentStep, stepPlaybackKey, cachedAudioUrl, serverAudioUrl);
            return;
        }
        if (voiceMode === 'on') {
            walkthroughCoordinator.setVoiceMode('off');
            voiceMode = 'off';
            voiceBlockedByBrowser = false;
            stopNarration();
            return;
        }
        walkthroughCoordinator.setVoiceMode('on');
        voiceMode = 'on';
        voiceBlockedByBrowser = false;
        if (currentStep && effectiveNarrationLocale !== 'off') {
            startStepNarration(currentStep, stepPlaybackKey, cachedAudioUrl, serverAudioUrl, walkthroughLocale);
        }
    }

    function selectWalkthroughLocale(nextLocale: WalkthroughLocale): void {
        if (nextLocale === walkthroughLocale) return;
        unlockWalkthroughAudio();
        walkthroughCoordinator.setWalkthroughLocale(nextLocale);
        walkthroughLocale = nextLocale;
        voiceBlockedByBrowser = false;
        activeNarrationKey = null;
        if (open && voiceMode === 'on' && currentStep && currentStep.narrationLocale !== 'off') {
            const spoken = localizeStepNarration(currentStep, nextLocale);
            const shown = localizeStepText(currentStep, nextLocale);
            startStepNarration(
                currentStep,
                `${tour?.instanceKey ?? tourKey}:${currentStepId}:${history.length}:${nextLocale}`,
                resolveCachedVoiceUrl(shown, spoken, nextLocale),
                resolveServerVoiceUrl(shown, spoken, nextLocale),
                nextLocale,
            );
        }
    }

    onMount(() => {
        playbackMode = walkthroughCoordinator.getPlaybackMode();
        voiceMode = walkthroughCoordinator.getVoiceMode();
        walkthroughLocale = walkthroughCoordinator.getWalkthroughLocale();
        const unsubscribePlaybackMode = walkthroughCoordinator.subscribe(() => {
            playbackMode = walkthroughCoordinator.getPlaybackMode();
            voiceMode = walkthroughCoordinator.getVoiceMode();
            walkthroughLocale = walkthroughCoordinator.getWalkthroughLocale();
        });
        const motionPreference = typeof window.matchMedia === 'function'
            ? window.matchMedia('(prefers-reduced-motion: reduce)')
            : null;
        reducedMotion = motionPreference?.matches ?? false;
        const updateMotionPreference = (event: MediaQueryListEvent) => {
            reducedMotion = event.matches;
        };
        const cancelStaleTour = (event: Event) => {
            const token = (event as CustomEvent<{ token?: string }>).detail?.token;
            if (token && token === activeSessionToken) {
                activeSessionToken = null;
                open = false;
            }
        };
        motionPreference?.addEventListener('change', updateMotionPreference);
        window.addEventListener('nexiam:walkthrough:cancel', cancelStaleTour);
        return () => {
            unsubscribePlaybackMode();
            motionPreference?.removeEventListener('change', updateMotionPreference);
            window.removeEventListener('nexiam:walkthrough:cancel', cancelStaleTour);
            releaseWalkthroughDialog(dialogId);
            stopNarration();
            stopTyping();
        };
    });
    let displayedText = $state('');
    let isTyping = $state(false);
    let typingTimer: number | undefined;
    let activeTypingStepId: string | null = null;

    function stopTyping(): void {
        if (typingTimer !== undefined) {
            window.clearInterval(typingTimer);
            typingTimer = undefined;
        }
        isTyping = false;
    }
    const currentStep = $derived(
        tour?.steps.find((step) => step.id === currentStepId) ?? null,
    );
    const stepNumber = $derived(
        tour
            ? Math.max(
                  0,
                  tour.steps.findIndex((step) => step.id === currentStepId) + 1,
              )
            : 0,
    );
    const activePersona = $derived(
        currentStep?.personaOverride ?? tour?.persona ?? 'staff-copilot',
    );
    const personaConfig = $derived(
        PERSONA_CONFIGS[activePersona] ?? PERSONA_CONFIGS['staff-copilot'],
    );

    const stepPlaybackKey = $derived(
        `${tour?.instanceKey ?? tourKey}:${currentStepId}:${history.length}:${walkthroughLocale}`,
    );

    const isXiamActiveOnPage = $derived.by(() => {
        try {
            if (!page?.props) return false;
            const user = page.props.auth?.user ?? null;
            if (!user) {
                return false;
            }
            const session = resolveXiamSession(page.props.xiam);
            if (!session || !xiamShouldMount(session)) {
                return false;
            }
            return session.availability !== 'suspended';
        } catch {
            return false;
        }
    });

    const shouldShowAskAi = $derived.by(() => {
        if (canAskAi !== undefined) {
            return canAskAi;
        }
        if (currentStep?.allowAskAi !== undefined) {
            return currentStep.allowAskAi;
        }
        if (tour?.allowAskAi !== undefined) {
            return tour.allowAskAi;
        }
        return isXiamActiveOnPage;
    });

    $effect(() => {
        if (!open) {
            stopTyping();
            activeTypingStepId = null;
            return;
        }

        const step = currentStep;
        if (!step) {
            stopTyping();
            activeTypingStepId = null;
            return;
        }

        const stepKey = `${tour?.id ?? tourKey}:${step.id}:${walkthroughLocale}:${displayStepText}`;
        if (activeTypingStepId === stepKey) {
            return;
        }

        stopTyping();
        activeTypingStepId = stepKey;

        const text = displayStepText;
        if (step.speechMode === 'instant' || reducedMotion) {
            displayedText = text;
            isTyping = false;
            return;
        }

        displayedText = '';
        isTyping = true;
        let position = 0;
        typingTimer = window.setInterval(() => {
            position = Math.min(position + 1, text.length);
            displayedText = text.slice(0, position);
            if (position === text.length) {
                stopTyping();
            }
        }, 25);
    });

    function revealText() {
        displayedText = displayStepText;
        stopTyping();
    }

    function interruptTour(restoreFocus = true): void {
        if (!restoreFocus) returnFocus = null;
        if (tour) {
            walkthroughCoordinator.interrupt(tour.id, currentStepId || null);
        }
        open = false;
    }

    function skipTour(): void {
        if (tour) {
            walkthroughCoordinator.finish(tour.id, 'skipped', currentStepId || null);
        }
        open = false;
    }

    function completeTour(): void {
        if (tour) {
            walkthroughCoordinator.finish(tour.id, 'completed', currentStepId || null);
        }
        open = false;
    }

    function askAssistant() {
        const topic = currentStep?.title || tour?.title || '';
        skipTour();
        window.dispatchEvent(
            new CustomEvent('nexiam:open-xiam-chat', {
                detail: { prompt: topic ? `Tell me more about: ${topic}` : '' },
            }),
        );
    }

    function disableAutomaticWalkthroughs(): void {
        walkthroughCoordinator.setPlaybackMode('off');
    }
    function follow(destination: TourDestination): void {
        if (destination.kind === 'complete') {
            stopNarration();
            completeTour();
            return;
        }

        const nextStep = tour?.steps.find((step) => step.id === destination.stepId);
        if (!nextStep || !tour) {
            stopNarration();
            interruptTour();
            return;
        }

        const nextHistory = [...history, currentStepId];
        history = nextHistory;
        currentStepId = destination.stepId;
        walkthroughCoordinator.updateCursor(tour.id, destination.stepId);
        if (voiceMode === 'on') {
            const nextLocale = nextStep.narrationLocale === 'off' ? 'off' : walkthroughLocale;
            if (nextLocale !== 'off') {
                const nextPlaybackKey = `${tour.instanceKey}:${destination.stepId}:${nextHistory.length}:${nextLocale}`;
                const nextShown = localizeStepText(nextStep, nextLocale);
                const nextSpoken = localizeStepNarration(nextStep, nextLocale);
                startStepNarration(
                    nextStep,
                    nextPlaybackKey,
                    resolveCachedVoiceUrl(nextShown, nextSpoken, nextLocale),
                    resolveServerVoiceUrl(nextShown, nextSpoken, nextLocale),
                    nextLocale,
                );
            }
        }
    }

    function goBack(): void {
        const previous = history.at(-1);
        const prevStep = previous ? tour?.steps.find((step) => step.id === previous) : undefined;
        if (!previous || !tour || !prevStep) {
            return;
        }
        const nextHistory = history.slice(0, -1);
        history = nextHistory;
        currentStepId = previous;
        walkthroughCoordinator.updateCursor(tour.id, previous);
        if (voiceMode === 'on') {
            const prevLocale = prevStep.narrationLocale === 'off' ? 'off' : walkthroughLocale;
            if (prevLocale !== 'off') {
                const prevPlaybackKey = `${tour.instanceKey}:${previous}:${nextHistory.length}:${prevLocale}`;
                const prevShown = localizeStepText(prevStep, prevLocale);
                const prevSpoken = localizeStepNarration(prevStep, prevLocale);
                startStepNarration(
                    prevStep,
                    prevPlaybackKey,
                    resolveCachedVoiceUrl(prevShown, prevSpoken, prevLocale),
                    resolveServerVoiceUrl(prevShown, prevSpoken, prevLocale),
                    prevLocale,
                );
            }
        }
    }

    function handleKeydown(event: KeyboardEvent) {
        if (event.key === 'Escape') {
            event.preventDefault();
            skipTour();
            return;
        }

        if (!readMode || event.key !== 'Tab' || !dialogElement) return;
        const focusable = Array.from(
            dialogElement.querySelectorAll<HTMLElement>(
                'button:not([disabled]), [href], input:not([disabled]), [tabindex]:not([tabindex="-1"])',
            ),
        );
        if (focusable.length === 0) {
            event.preventDefault();
            dialogElement.focus();
            return;
        }
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    }

    function handleOutsideEscape(event: KeyboardEvent): void {
        if (open && !readMode && !event.defaultPrevented && event.key === 'Escape'
            && dialogElement && !walkthroughLaunchBlocked(dialogElement)) handleKeydown(event);
    }
</script>

<svelte:window onkeydown={handleOutsideEscape} />

{#if open && tour}
    <div
        use:portal
        bind:this={frame}
        class="fixed inset-0 z-[70] flex justify-center"
        class:read-frame={readMode}
        class:show-frame={!readMode}
        role="presentation"
        onclick={(event) => readMode && event.target === event.currentTarget && skipTour()}
    >
        {#if !readMode}
            <div class="spotlight" bind:this={ring} aria-hidden="true" hidden></div>
        {/if}
        <div
            bind:this={dialogElement}
            class={readMode
                ? 'border-border/80 bg-card/90 text-card-foreground craft-card-depth read-panel relative flex w-full max-w-2xl flex-col justify-between rounded-3xl border p-6 shadow-2xl backdrop-blur-xl outline-none motion-reduce:transition-none sm:min-h-[min(460px,100%)] sm:max-w-3xl sm:p-8 lg:max-w-4xl'
                : 'border-border bg-card text-card-foreground show-panel relative flex w-full max-w-2xl flex-col rounded-2xl border p-3 shadow-xl outline-none sm:p-4'}
            role={readMode ? 'dialog' : 'region'}
            aria-modal={readMode ? 'true' : undefined}
            aria-label="Xiam walkthrough"
            data-xiam-walkthrough="true"
            tabindex="-1"
            onkeydown={handleKeydown}
        >
            {#if currentStep}
                <div class={readMode ? 'flex flex-col gap-3.5 sm:gap-4.5' : 'flex flex-col gap-1.5'}>
                    <header class="flex items-center justify-between gap-2">
                        <div class="flex min-w-0 items-center gap-2">
                            <span
                                class="text-muted-foreground/80 whitespace-nowrap text-xs font-medium"
                                >Step {stepNumber} of {tour.steps.length}</span
                            >
                        </div>
                        <div class="flex shrink-0 items-center gap-1 sm:gap-1.5">
                            <div
                                class="border-border/60 bg-muted/40 inline-flex items-center rounded-lg border p-0.5 font-mono leading-none"
                                role="group"
                                aria-label="Walkthrough language"
                            >
                                <button
                                    type="button"
                                    class={`rounded-md px-1.5 py-0.5 text-xs font-semibold tracking-wide transition-colors ${walkthroughLocale === 'en' ? 'bg-background text-foreground ring-border/70 shadow-2xs ring-1' : 'text-muted-foreground hover:text-foreground'}`}
                                    aria-pressed={walkthroughLocale === 'en'}
                                    title="English speaker"
                                    onclick={() => selectWalkthroughLocale('en')}
                                >
                                    ENG
                                </button>
                                <button
                                    type="button"
                                    class={`rounded-md px-1.5 py-0.5 text-xs font-semibold tracking-wide transition-colors ${walkthroughLocale === 'fil' ? 'bg-background text-foreground ring-border/70 shadow-2xs ring-1' : 'text-muted-foreground hover:text-foreground'}`}
                                    aria-pressed={walkthroughLocale === 'fil'}
                                    title="Filipino / Taglish speaker"
                                    onclick={() => selectWalkthroughLocale('fil')}
                                >
                                    FIL
                                </button>
                            </div>
                            <button
                                type="button"
                                class="text-muted-foreground hover:bg-muted/70 hover:text-foreground inline-flex min-h-8 items-center rounded-lg px-2 text-xs font-medium whitespace-nowrap transition-colors"
                                onclick={() => (readMode = !readMode)}
                            >
                                {readMode ? 'Show Me' : 'Read mode'}
                            </button>
                            {#if effectiveNarrationLocale !== 'off'}
                                {@const voiceAriaLabel = voiceBlockedByBrowser
                                    ? 'Play Xiam voice'
                                    : voiceMode === 'on'
                                      ? 'Mute Xiam voice'
                                      : 'Enable Xiam voice'}
                                <button
                                    type="button"
                                    class="inline-flex size-9 items-center justify-center rounded-full transition-colors {voiceBlockedByBrowser
                                        ? 'bg-primary/15 text-primary animate-pulse hover:bg-primary/25'
                                        : voiceMode === 'on'
                                          ? 'text-primary hover:bg-primary/10'
                                          : 'text-muted-foreground/75 hover:bg-muted/60 hover:text-foreground'}"
                                    aria-label={voiceAriaLabel}
                                    aria-pressed={voiceMode === 'on' && !voiceBlockedByBrowser}
                                    title={voiceAriaLabel}
                                    onclick={toggleNarration}
                                >
                                    {#if voiceMode === 'on'}
                                        <Volume2 class={`size-4 ${speaking ? 'animate-pulse' : ''}`} />
                                    {:else}
                                        <VolumeX class="size-4" />
                                    {/if}
                                </button>
                            {/if}
                            <button
                                type="button"
                                class="text-muted-foreground/80 hover:bg-muted/60 hover:text-foreground inline-flex size-9 items-center justify-center rounded-full transition-colors"
                                aria-label="Close tour"
                                title="Close"
                                onclick={skipTour}
                            >
                                <X class="size-4" />
                            </button>
                        </div>
                    </header>

                    <!-- Step Title -->
                    <h2
                        class={readMode ? 'text-foreground text-xl leading-snug font-bold tracking-tight sm:text-2xl' : 'text-foreground text-base leading-snug font-bold sm:text-lg'}
                    >
                        {displayStepTitle}
                    </h2>
                    {#if replayReminder}
                        <p class="text-muted-foreground text-xs leading-relaxed" data-xiam-replay-reminder>
                            {replayReminder}
                        </p>
                    {/if}

                    <!-- Interactive Content Stage: Avatar on Left (Bottom-Anchored, No Background) + Typewriter Speech Bubble on Right -->
                    <div
                        class={readMode ? 'read-stage flex flex-col items-center gap-4 pt-1 sm:flex-row sm:items-end sm:gap-6' : 'flex items-end gap-2 sm:gap-3'}
                    >
                        <!-- Mascot Avatar: Clean illustration, zero background box, bottom-anchored aligned with typewriter section -->
                        <div
                            class="flex shrink-0 items-end justify-center self-end sm:self-end"
                        >
                            <div
                                class={readMode ? 'avatar-slot -mb-1 flex w-[130px] items-end justify-center sm:-mb-2 sm:w-[176px]' : 'flex w-14 items-end justify-center sm:w-24'}
                            >
                                <XiamAvatar
                                    size={readMode ? 180 : 92}
                                    label="Xiam, {currentStep.emotion}"
                                    heldEmotion={currentStep.emotion}
                                    playbackKey={stepPlaybackKey}
                                />
                            </div>
                        </div>

                        <!-- Reading Canvas & Progress Dots Column -->
                        <div
                            class="flex w-full min-w-0 flex-1 flex-col justify-end"
                        >
                            <!-- Reading Canvas / Speech Bubble with Fixed Height & Ghost Pre-sizer -->
                            <button
                                type="button"
                                class={`group relative flex w-full cursor-text flex-col justify-between rounded-2xl border text-left ${readMode ? 'read-text h-[168px] p-5 sm:h-[184px] sm:p-6' : 'max-h-[min(20dvh,8rem)] min-h-14 p-2 sm:p-3'} ${personaConfig.bubbleBorderClass} hover:border-primary/40 focus:ring-primary/25 overflow-y-auto focus:ring-2 focus:outline-none`}
                                aria-label="Tour explanation. Click to reveal all text immediately."
                                aria-describedby={`${dialogId}-explanation`}
                                onclick={revealText}
                            >
                                <div class="grid w-full grid-cols-1">
                                    <!-- Invisible Ghost Text Sizer: pre-allocates exact spatial layout from frame 0 -->
                                    <div
                                        class={`pointer-events-none invisible col-start-1 row-start-1 whitespace-pre-line select-none ${readMode ? 'text-base leading-relaxed sm:text-[1.0625rem] sm:leading-8' : 'text-sm leading-snug'}`}
                                        aria-hidden="true"
                                    >
                                        {displayStepText}
                                    </div>

                                    <!-- Visible Streamer Text: perfectly overlaid without shifting or resizing -->
                                    <div
                                        class={`text-foreground/90 col-start-1 row-start-1 whitespace-pre-line ${readMode ? 'text-base leading-relaxed sm:text-[1.0625rem] sm:leading-8' : 'text-sm leading-snug'}`}
                                    >
                                        {displayedText}{#if isTyping}<span
                                                aria-hidden="true"
                                                class={`ml-1 inline-block animate-pulse font-bold ${personaConfig.accentClass}`}
                                                >▍</span
                                            >{/if}
                                    </div>
                                </div>

                                {#if isTyping && readMode}
                                    <div
                                        class="text-muted-foreground/70 mt-2 flex shrink-0 items-center justify-end gap-1.5 font-mono text-[11px] transition-opacity"
                                    >
                                        <Zap class="size-3" />
                                        <span>Click text to reveal all</span>
                                    </div>
                                {/if}
                            </button>
                            <p class="sr-only" id={`${dialogId}-explanation`}>{displayStepText}</p>

                            <!-- Discrete Step Progress Indicator -->
                            <div
                                class={readMode ? 'mt-3.5 flex items-center gap-1.5 px-1' : 'mt-1.5 flex items-center gap-1.5 px-1'}
                                aria-hidden="true"
                            >
                                {#each tour.steps as s, idx (s.id)}
                                    <div
                                        class={`h-1.5 rounded-full transition-all duration-300 ${
                                            s.id === currentStepId
                                                ? 'bg-primary w-7 shadow-xs'
                                                : idx < stepNumber
                                                  ? 'bg-primary/40 w-2'
                                                  : 'bg-muted/80 w-2'
                                        }`}
                                        title={`Step ${idx + 1}: ${s.title}`}
                                    ></div>
                                {/each}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Dialog Action Footer -->
                <footer
                    class={readMode ? 'border-border/50 mt-6 flex flex-wrap items-center justify-between gap-3 border-t pt-4 sm:mt-7 sm:pt-5' : 'border-border/50 mt-2 flex flex-wrap items-center justify-between gap-x-2 gap-y-1 border-t pt-1.5'}
                >
                    {#if currentStep.advance.kind === 'next'}
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                class="text-muted-foreground hover:bg-muted/70 hover:text-foreground rounded-xl px-3.5 py-2 text-sm transition-colors"
                                onclick={skipTour}
                            >
                                Skip Tour
                            </button>
                            {#if shouldShowAskAi}
                                <button
                                    type="button"
                                    class="border-primary/25 bg-primary/10 text-primary hover:bg-primary/20 inline-flex items-center gap-1.5 rounded-xl border px-3 py-2 text-xs font-semibold shadow-xs transition-all"
                                    onclick={askAssistant}
                                    title="Ask Xiam AI assistant about this topic"
                                >
                                    <Sparkles class="size-3.5" />
                                    <span>Ask Xiam AI</span>
                                </button>
                            {/if}
                        </div>
                        <div class="ml-auto flex items-center gap-2.5">
                            <button
                                type="button"
                                class="border-border bg-muted/30 text-foreground hover:bg-muted inline-flex items-center gap-1 rounded-xl border px-4 py-2 text-sm font-medium transition-colors disabled:cursor-not-allowed disabled:opacity-40"
                                disabled={history.length === 0}
                                onclick={goBack}
                            >
                                <ChevronLeft class="size-4" />
                                <span>Back</span>
                            </button>
                            <button
                                type="button"
                                class="bg-primary text-primary-foreground inline-flex items-center gap-1 rounded-xl px-5 py-2 text-sm font-semibold shadow-sm transition-all hover:opacity-95 active:scale-[0.99]"
                                onclick={() => {
                                    if (currentStep.advance.kind === 'next') follow(currentStep.advance.destination);
                                }}
                            >
                                <span
                                    >{currentStep.advance.destination.kind ===
                                    'complete'
                                        ? 'Complete Tour'
                                        : 'Next Step'}</span
                                >
                                {#if currentStep.advance.destination.kind !== 'complete'}
                                    <ChevronRight class="size-4" />
                                {/if}
                            </button>
                        </div>
                    {:else}
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                class="text-muted-foreground hover:bg-muted/70 hover:text-foreground rounded-xl px-3.5 py-2 text-sm transition-colors"
                                onclick={skipTour}
                            >
                                Skip Tour
                            </button>
                            {#if shouldShowAskAi}
                                <button
                                    type="button"
                                    class="border-primary/25 bg-primary/10 text-primary hover:bg-primary/20 inline-flex items-center gap-1.5 rounded-xl border px-3 py-2 text-xs font-semibold shadow-xs transition-all"
                                    onclick={askAssistant}
                                    title="Ask Xiam AI assistant about this topic"
                                >
                                    <Sparkles class="size-3.5" />
                                    <span>Ask Xiam AI</span>
                                </button>
                            {/if}
                        </div>
                        <div class="ml-auto flex flex-wrap justify-end gap-2.5">
                            {#if history.length > 0}
                                <button
                                    type="button"
                                    class="border-border bg-muted/30 text-foreground hover:bg-muted inline-flex items-center gap-1 rounded-xl border px-4 py-2 text-sm font-medium transition-colors"
                                    onclick={goBack}
                                >
                                    <ChevronLeft class="size-4" />
                                    <span>Back</span>
                                </button>
                            {/if}
                            {#each currentStep.advance.options as option (option.id)}
                                <button
                                    type="button"
                                    class="border-primary/30 bg-primary/10 text-foreground hover:bg-primary/20 rounded-full border px-5 py-2 text-sm font-semibold shadow-xs transition-all"
                                    onclick={() => follow(option.destination)}
                                >
                                    {localizeChoiceLabel(option, walkthroughLocale)}
                                </button>
                            {/each}
                        </div>
                    {/if}
                    {#if playbackMode === 'on'}
                        <button
                            type="button"
                            class="text-muted-foreground hover:bg-muted/60 hover:text-foreground -mx-2 mt-1 min-h-11 rounded-lg px-2 text-xs transition-colors"
                            onclick={disableAutomaticWalkthroughs}
                        >
                            Turn off automatic walkthroughs
                        </button>
                    {/if}
                </footer>
            {/if}
        </div>
    </div>
{/if}

<style>
    .read-frame {
        align-items: center;
        padding: max(1rem, env(safe-area-inset-top)) 1rem max(1rem, env(safe-area-inset-bottom));
        background: rgb(2 6 23 / 65%);
        backdrop-filter: blur(12px);
    }
    .read-panel {
        max-height: 100%;
        overflow-y: auto;
    }
    @media (max-width: 639px) and (max-height: 600px) {
        .read-panel { padding: 1rem; }
        .read-panel .read-stage { gap: 0.5rem; }
        .read-panel .avatar-slot { width: 5rem; }
        .read-panel .read-text { height: 7.25rem; padding: 0.75rem; }
        .read-panel footer { margin-top: 0.625rem; padding-top: 0.5rem; gap: 0.125rem 0.5rem; }
    }
    .show-frame {
        pointer-events: none;
        align-items: flex-end;
        padding: max(0.5rem, env(safe-area-inset-top)) max(0.5rem, env(safe-area-inset-right))
            max(0.5rem, env(safe-area-inset-bottom)) max(0.5rem, env(safe-area-inset-left));
    }
    .show-frame:global([data-xiam-placement='top']) {
        align-items: flex-start;
    }
    .show-panel {
        pointer-events: auto;
        max-height: min(54dvh, 100%);
        overflow: auto;
        overscroll-behavior: contain;
    }
    .spotlight {
        position: fixed;
        border-radius: 0.875rem;
        outline: 2px solid var(--primary);
        box-shadow: 0 0 0 200vmax rgb(2 6 23 / 62%);
    }
</style>
