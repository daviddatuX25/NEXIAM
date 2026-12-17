export type PwaInstallPlatform = 'ios' | 'android' | 'other';
export type PwaInstallSurface = 'applicant' | 'staff';

export interface PwaInstallScope {
  accountId: string | number | null;
  institutionId?: string | number | null;
  workspaceId?: string | number | null;
  surface: PwaInstallSurface;
}

export interface PwaInstallSnapshot {
  available: boolean;
  standalone: boolean;
  platform: PwaInstallPlatform;
  installationEventObserved: boolean;
}

export interface PwaInstallInstructions {
  heading: string;
  steps: string[];
}

type InstallChoice = { outcome: 'accepted' | 'dismissed'; platform?: string };

interface BeforeInstallPromptEvent extends Event {
  prompt(): Promise<void>;
  userChoice: Promise<InstallChoice>;
}

type PwaInstallListener = (snapshot: PwaInstallSnapshot) => void;
type PwaInstallStorage = Pick<Storage, 'getItem' | 'setItem'>;

const dismissedInMemory = new Set<string>();

export function detectPwaInstallPlatform(userAgent: string, maxTouchPoints = 0): PwaInstallPlatform {
  if (/iPhone|iPad|iPod/i.test(userAgent) || (/Macintosh/i.test(userAgent) && maxTouchPoints > 1)) {
    return 'ios';
  }
  if (/Android/i.test(userAgent)) {
    return 'android';
  }
  return 'other';
}

export function getPwaInstallInstructions(platform: PwaInstallPlatform): PwaInstallInstructions {
  if (platform === 'ios') {
    return {
      heading: 'Add NEXIAM from Safari',
      steps: [
        'Open this page in Safari on your iPhone or iPad.',
        'Tap Share and choose “Add to Home Screen.”',
        'If “Open as Web App” is shown, leave it enabled, then tap Add.',
      ],
    };
  }

  if (platform === 'android') {
    return {
      heading: 'Add NEXIAM from your browser',
      steps: [
        'Open your browser menu (⋮) and choose “Install app.”',
        'If that option is not shown, choose “Add to Home screen.” Menu names vary by browser.',
      ],
    };
  }

  return {
    heading: 'Use your browser’s installation option',
    steps: [
      'Open this page in a browser that supports web app installation.',
      'Look in the browser’s page or menu options for “Install app,” “Install NEXIAM,” or “Create shortcut.”',
      'If no installation option is available, this browser or device may not support adding the app.',
    ],
  };
}
export function createPwaInstallScope(
  accountId: string | number | null,
  institutionId: string | number | null,
  workspaceId: string | number | null,
  surface: PwaInstallSurface,
): PwaInstallScope {
  return { accountId, institutionId, workspaceId, surface };
}


export function pwaInstallDismissalKey(scope: PwaInstallScope): string | null {
  if (scope.accountId === null || scope.accountId === undefined || String(scope.accountId).trim() === '') {
    return null;
  }

  const key = JSON.stringify([
    scope.surface,
    String(scope.accountId),
    scope.institutionId === null || scope.institutionId === undefined ? '' : String(scope.institutionId),
    scope.workspaceId === null || scope.workspaceId === undefined ? '' : String(scope.workspaceId),
  ]);

  return `nexiam:pwa-install:dismissed:v1:${encodeURIComponent(key)}`;
}
export interface PwaInstallSuggestionConditions {
  scope: PwaInstallScope;
  mobile: boolean;
  routeEligible: boolean;
  standalone: boolean;
  installationEventObserved: boolean;
  dismissed: boolean;
  blocked: boolean;
}

export function canShowPwaInstallSuggestion(conditions: PwaInstallSuggestionConditions): boolean {
  return pwaInstallDismissalKey(conditions.scope) !== null
    && conditions.mobile
    && conditions.routeEligible
    && !conditions.standalone
    && !conditions.installationEventObserved
    && !conditions.dismissed
    && !conditions.blocked;
}

function browserStorage(): PwaInstallStorage | null {
  if (typeof window === 'undefined') {
    return null;
  }

  try {
    return window.localStorage;
  } catch {
    return null;
  }
}

export function isPwaInstallSuggestionDismissed(
  scope: PwaInstallScope,
  storage: PwaInstallStorage | null = browserStorage(),
): boolean {
  const key = pwaInstallDismissalKey(scope);
  if (!key) {
    return false;
  }

  if (dismissedInMemory.has(key)) {
    return true;
  }

  try {
    return storage?.getItem(key) === 'dismissed';
  } catch {
    return false;
  }
}

export function dismissPwaInstallSuggestion(
  scope: PwaInstallScope,
  storage: PwaInstallStorage | null = browserStorage(),
): void {
  const key = pwaInstallDismissalKey(scope);
  if (!key) {
    return;
  }

  dismissedInMemory.add(key);
  try {
    storage?.setItem(key, 'dismissed');
  } catch {
    // The dismissal remains scoped to this browser session when storage is unavailable.
  }
}

function standaloneInWindow(targetWindow: Window | null): boolean {
  if (!targetWindow) {
    return false;
  }

  const mediaStandalone = typeof targetWindow.matchMedia === 'function'
    && targetWindow.matchMedia('(display-mode: standalone)').matches;
  const navigatorWithStandalone = targetWindow.navigator as Navigator & { standalone?: boolean };
  return mediaStandalone || navigatorWithStandalone.standalone === true;
}

export interface PwaInstallationLifecycle {
  initialize(): () => void;
  registerUi(): () => void;
  getSnapshot(): PwaInstallSnapshot;
  subscribe(listener: PwaInstallListener): () => void;
  promptFromUserGesture(): Promise<InstallChoice['outcome'] | 'unavailable'>;
}

export function createPwaInstallationLifecycle(
  targetWindow: Window | null = typeof window === 'undefined' ? null : window,
): PwaInstallationLifecycle {
  let snapshot: PwaInstallSnapshot = {
    available: false,
    standalone: standaloneInWindow(targetWindow),
    platform: targetWindow
      ? detectPwaInstallPlatform(targetWindow.navigator.userAgent, targetWindow.navigator.maxTouchPoints ?? 0)
      : 'other',
    installationEventObserved: false,
  };
  let deferredPrompt: BeforeInstallPromptEvent | null = null;
  let uiRegistrations = 0;
  let cleanupListeners: (() => void) | null = null;
  let standaloneMedia: MediaQueryList | null = null;
  const listeners = new Set<PwaInstallListener>();

  const publish = (next: PwaInstallSnapshot): void => {
    snapshot = next;
    for (const listener of listeners) {
      listener({ ...snapshot });
    }
  };

  const refreshStandalone = (): void => {
    publish({ ...snapshot, standalone: standaloneInWindow(targetWindow) });
  };

  const handleBeforeInstallPrompt = (event: Event): void => {
    deferredPrompt = event as BeforeInstallPromptEvent;
    if (uiRegistrations > 0) {
      event.preventDefault();
    }
    publish({ ...snapshot, available: true, installationEventObserved: false });
  };

  const handleAppInstalled = (): void => {
    deferredPrompt = null;
    publish({
      ...snapshot,
      available: false,
      standalone: standaloneInWindow(targetWindow),
      installationEventObserved: true,
    });
  };

  const initialize = (): (() => void) => {
    if (!targetWindow) {
      return () => {};
    }
    if (cleanupListeners) {
      return cleanupListeners;
    }

    standaloneMedia = typeof targetWindow.matchMedia === 'function'
      ? targetWindow.matchMedia('(display-mode: standalone)')
      : null;
    targetWindow.addEventListener('beforeinstallprompt', handleBeforeInstallPrompt);
    targetWindow.addEventListener('appinstalled', handleAppInstalled);
    targetWindow.addEventListener('pageshow', refreshStandalone);
    standaloneMedia?.addEventListener?.('change', refreshStandalone);

    cleanupListeners = () => {
      targetWindow.removeEventListener('beforeinstallprompt', handleBeforeInstallPrompt);
      targetWindow.removeEventListener('appinstalled', handleAppInstalled);
      targetWindow.removeEventListener('pageshow', refreshStandalone);
      standaloneMedia?.removeEventListener?.('change', refreshStandalone);
      standaloneMedia = null;
      deferredPrompt = null;
      uiRegistrations = 0;
      cleanupListeners = null;
      publish({ ...snapshot, available: false, installationEventObserved: false });
    };

    refreshStandalone();
    return cleanupListeners;
  };

  const registerUi = (): (() => void) => {
    initialize();
    uiRegistrations += 1;
    let active = true;
    return () => {
      if (!active) {
        return;
      }
      active = false;
      uiRegistrations = Math.max(0, uiRegistrations - 1);
    };
  };

  return {
    initialize,
    registerUi,
    getSnapshot: () => ({ ...snapshot }),
    subscribe(listener) {
      listeners.add(listener);
      listener({ ...snapshot });
      return () => listeners.delete(listener);
    },
    async promptFromUserGesture() {
      const event = deferredPrompt;
      if (!event) {
        return 'unavailable';
      }

      deferredPrompt = null;
      publish({ ...snapshot, available: false });
      try {
        await event.prompt();
        const choice = await event.userChoice;
        return choice.outcome;
      } catch {
        return 'unavailable';
      }
    },
  };
}

const pwaInstallation = createPwaInstallationLifecycle();

/** Call once before Inertia creates delayed page components so early install events are retained. */
export function initializePwaInstallation(): () => void {
  return pwaInstallation.initialize();
}

export function registerPwaInstallUi(): () => void {
  return pwaInstallation.registerUi();
}

export function getPwaInstallSnapshot(): PwaInstallSnapshot {
  return pwaInstallation.getSnapshot();
}

export function subscribePwaInstall(listener: PwaInstallListener): () => void {
  return pwaInstallation.subscribe(listener);
}

/** Call directly from a user's click handler; this is the only native install-prompt path. */
export function promptPwaInstallFromUserGesture(): Promise<InstallChoice['outcome'] | 'unavailable'> {
  return pwaInstallation.promptFromUserGesture();
}
