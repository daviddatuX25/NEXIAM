// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import PwaInstallControls from '../../resources/js/Components/kit/PwaInstallControls.svelte';
import MobilePwaInstallSuggestion from '../../resources/js/Components/kit/MobilePwaInstallSuggestion.svelte';
import PreferencesMenu from '../../resources/js/Components/kit/PreferencesMenu.svelte';
import {
  canShowPwaInstallSuggestion,
  createPwaInstallationLifecycle,
  detectPwaInstallPlatform,
  dismissPwaInstallSuggestion,
  initializePwaInstallation,
  isPwaInstallSuggestionDismissed,
  pwaInstallDismissalKey,
  type PwaInstallScope,
} from '../../resources/js/lib/pwa-installation.svelte';
const { mockPage, mockRouter } = vi.hoisted(() => ({
  mockPage: { component: 'Applicant/Portal', url: '/applicant/portal', props: {} as Record<string, unknown> },
  mockRouter: { on: vi.fn(() => () => {}) },
}));

vi.mock('@inertiajs/svelte', () => ({
  router: mockRouter,
  usePage: () => mockPage,
}));


const disposers: Array<() => void> = [];

function rememberDispose(dispose: () => void): void {
  disposers.push(dispose);
}

function makeBeforeInstallPrompt(outcome: 'accepted' | 'dismissed' = 'accepted') {
  const prompt = vi.fn().mockResolvedValue(undefined);
  const event = new Event('beforeinstallprompt', { cancelable: true }) as Event & {
    prompt: () => Promise<void>;
    userChoice: Promise<{ outcome: 'accepted' | 'dismissed' }>;
  };
  event.prompt = prompt;
  event.userChoice = Promise.resolve({ outcome });
  return { event, prompt };
}

class MemoryStorage implements Storage {
  private values = new Map<string, string>();

  get length(): number { return this.values.size; }
  clear(): void { this.values.clear(); }
  getItem(key: string): string | null { return this.values.get(key) ?? null; }
  key(index: number): string | null { return [...this.values.keys()][index] ?? null; }
  removeItem(key: string): void { this.values.delete(key); }
  setItem(key: string, value: string): void { this.values.set(key, value); }
}

function scope(
  accountId: string | number | null,
  surface: PwaInstallScope['surface'] = 'staff',
  workspaceId: string | number | null = 'registrar',
): PwaInstallScope {
  return { accountId, institutionId: 'institution-8', workspaceId, surface };
}

beforeEach(() => {
  mockPage.component = 'Applicant/Portal';
  mockPage.url = '/applicant/portal';
  mockPage.props = {};
  vi.stubGlobal('matchMedia', vi.fn((query: string) => ({
    matches: query === '(display-mode: standalone)' ? false : query === '(max-width: 767px)',
    addEventListener: vi.fn(),
    removeEventListener: vi.fn(),
  })));
});

afterEach(() => {
  cleanup();
  vi.useRealTimers();
  for (const dispose of disposers.splice(0).reverse()) {
    dispose();
  }
  initializePwaInstallation()();
  vi.unstubAllGlobals();
  vi.clearAllMocks();
});

describe('PWA installation lifecycle', () => {
  it('captures an early install event without suppressing browser behavior until a UI is ready', async () => {
    const lifecycle = createPwaInstallationLifecycle(window);
    rememberDispose(lifecycle.initialize());
    const early = makeBeforeInstallPrompt();

    window.dispatchEvent(early.event);

    expect(early.event.defaultPrevented).toBe(false);
    expect(lifecycle.getSnapshot().available).toBe(true);

    const unregisterUi = lifecycle.registerUi();
    const result = await lifecycle.promptFromUserGesture();
    unregisterUi();

    expect(result).toBe('accepted');
    expect(early.prompt).toHaveBeenCalledTimes(1);
    expect(lifecycle.getSnapshot().available).toBe(false);
  });

  it('prevents the default prompt only while an installation UI is registered and retains the event while a tour blocks promotion', async () => {
    const lifecycle = createPwaInstallationLifecycle(window);
    rememberDispose(lifecycle.initialize());
    const unregisterUi = lifecycle.registerUi();
    const available = makeBeforeInstallPrompt();

    window.dispatchEvent(available.event);

    expect(available.event.defaultPrevented).toBe(true);
    expect(canShowPwaInstallSuggestion({
      scope: scope(42),
      mobile: true,
      routeEligible: true,
      standalone: false,
      installationEventObserved: false,
      dismissed: false,
      blocked: true,
    })).toBe(false);
    expect(lifecycle.getSnapshot().available).toBe(true);

    expect(await lifecycle.promptFromUserGesture()).toBe('accepted');
    expect(available.prompt).toHaveBeenCalledTimes(1);
    unregisterUi();
  });

  it('calls the native prompt only from the explicit installation control and cleans up its UI readiness', async () => {
    const view = render(PwaInstallControls);
    const available = makeBeforeInstallPrompt();
    window.dispatchEvent(available.event);

    const installButton = await screen.findByRole('button', { name: 'Install NEXIAM' });
    expect(available.event.defaultPrevented).toBe(true);
    expect(available.prompt).not.toHaveBeenCalled();

    await fireEvent.click(installButton);
    expect(available.prompt).toHaveBeenCalledTimes(1);
    expect((await screen.findByRole('status')).textContent).toMatch(/accepted the install request/);

    view.unmount();
    const afterUnmount = makeBeforeInstallPrompt();
    window.dispatchEvent(afterUnmount.event);
    expect(afterUnmount.event.defaultPrevented).toBe(false);
  });
  it('preserves the explicit install gesture while mobile safety tracking and preferences focus are active', async () => {
    render(MobilePwaInstallSuggestion, { props: { scope: scope('focus-safe-install', 'applicant') } });
    render(PreferencesMenu);
    await fireEvent.click(screen.getByRole('button', { name: 'Accessibility and display preferences' }));
    const available = makeBeforeInstallPrompt();
    window.dispatchEvent(available.event);
    await fireEvent.click(await screen.findByRole('button', { name: 'Install NEXIAM' }));
    expect(available.prompt).toHaveBeenCalledTimes(1);
  });

  it('keeps manual browser installation steps available without a native prompt', async () => {
    render(PwaInstallControls);

    expect(screen.queryByRole('button', { name: 'Install NEXIAM' })).toBeNull();
    await fireEvent.click(screen.getByText('How to install from this browser'));

    expect(screen.getByText('Use your browser’s installation option')).toBeTruthy();
    expect(screen.getByText(/Look in the browser’s page or menu options/)).toBeTruthy();
  });

  it('waits for a safe mobile landing, remembers dismissal per account, and cleans up when unmounted', async () => {
    vi.useFakeTimers();
    const currentScope = scope('applicant-account-1', 'applicant', 'portal');
    const view = render(MobilePwaInstallSuggestion, { props: { scope: currentScope } });
    const blocker = document.createElement('div');
    blocker.setAttribute('role', 'dialog');
    blocker.setAttribute('aria-modal', 'true');
    vi.spyOn(blocker, 'getBoundingClientRect').mockReturnValue(new DOMRect(0, 0, 320, 200));
    document.body.append(blocker);

    await vi.advanceTimersByTimeAsync(1800);
    expect(screen.queryByText('Add NEXIAM to your Home screen?')).toBeNull();

    blocker.remove();
    await vi.advanceTimersByTimeAsync(400);
    expect(screen.getByText('Add NEXIAM to your Home screen?')).toBeTruthy();
    await fireEvent.click(screen.getByRole('button', { name: 'Not now' }));
    expect(screen.queryByText('Add NEXIAM to your Home screen?')).toBeNull();
    expect(isPwaInstallSuggestionDismissed(currentScope)).toBe(true);

    await view.rerender({ scope: scope('applicant-account-2', 'applicant', 'portal') });
    await vi.advanceTimersByTimeAsync(2100);
    expect(screen.getByText('Add NEXIAM to your Home screen?')).toBeTruthy();

    view.unmount();
    const afterUnmount = makeBeforeInstallPrompt();
    window.dispatchEvent(afterUnmount.event);
    expect(afterUnmount.event.defaultPrevented).toBe(false);
  });
  it('suppresses installation promotion for current confirmed clearance and permits it again after reopening', async () => {
    vi.useFakeTimers();
    mockPage.props = { clearance: { status: 'confirmed' } };
    const currentScope = scope('confirmed-install-account', 'applicant', 'portal');
    const view = render(MobilePwaInstallSuggestion, { props: { scope: currentScope } });
    await vi.advanceTimersByTimeAsync(2000);
    expect(screen.queryByText('Add NEXIAM to your Home screen?')).toBeNull();

    mockPage.props = { clearance: { status: 'revoked' } };
    await view.rerender({ scope: { ...currentScope } });
    await vi.advanceTimersByTimeAsync(1600);
    expect(screen.getByText('Add NEXIAM to your Home screen?')).toBeTruthy();
  });



  it('resets native install availability when appinstalled is observed', () => {
    const lifecycle = createPwaInstallationLifecycle(window);
    rememberDispose(lifecycle.initialize());
    const unregisterUi = lifecycle.registerUi();
    const available = makeBeforeInstallPrompt();
    window.dispatchEvent(available.event);

    expect(lifecycle.getSnapshot().available).toBe(true);
    window.dispatchEvent(new Event('appinstalled'));

    expect(lifecycle.getSnapshot()).toMatchObject({
      available: false,
      installationEventObserved: true,
    });
    unregisterUi();
  });

  it('detects only the current standalone display mode and updates when it changes', () => {
    let standalone = false;
    vi.stubGlobal('matchMedia', vi.fn((query: string) => ({
      matches: query === '(display-mode: standalone)' && standalone,
      addEventListener: vi.fn(),
      removeEventListener: vi.fn(),
    })));
    const lifecycle = createPwaInstallationLifecycle(window);
    rememberDispose(lifecycle.initialize());

    expect(lifecycle.getSnapshot().standalone).toBe(false);
    standalone = true;
    window.dispatchEvent(new Event('pageshow'));
    expect(lifecycle.getSnapshot().standalone).toBe(true);
  });

  it('removes its browser listeners when the app-level initializer is disposed', () => {
    const lifecycle = createPwaInstallationLifecycle(window);
    const removeListener = vi.spyOn(window, 'removeEventListener');
    const dispose = lifecycle.initialize();
    lifecycle.registerUi();

    dispose();
    const laterEvent = makeBeforeInstallPrompt();
    window.dispatchEvent(laterEvent.event);

    expect(removeListener).toHaveBeenCalledWith('beforeinstallprompt', expect.any(Function));
    expect(lifecycle.getSnapshot().available).toBe(false);
    expect(laterEvent.event.defaultPrevented).toBe(false);
  });
});

describe('PWA installation guidance and dismissal', () => {
  it('does not request installation or notification permission merely for opening manual help', async () => {
    const requestPermission = vi.fn();
    vi.stubGlobal('Notification', { requestPermission });
    rememberDispose(initializePwaInstallation());
    const available = makeBeforeInstallPrompt();
    window.dispatchEvent(available.event);
    render(PwaInstallControls);
    await fireEvent.click(screen.getByText('How to install from this browser'));
    expect(available.prompt).not.toHaveBeenCalled();
    expect(requestPermission).not.toHaveBeenCalled();
    expect(detectPwaInstallPlatform('Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15)', 5)).toBe('ios');
    expect(detectPwaInstallPlatform('Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15)', 0)).toBe('other');
  });

  it('remembers dismissal only for the same account, institution, workspace, and surface', () => {
    const storage = new MemoryStorage();
    const registrar = scope('account-1', 'staff', 'registrar');
    const guidance = scope('account-1', 'staff', 'guidance');
    const applicant = scope('account-1', 'applicant', 'registrar');
    const otherAccount = scope('account-2', 'staff', 'registrar');

    expect(pwaInstallDismissalKey(scope(null))).toBeNull();
    dismissPwaInstallSuggestion(registrar, storage);

    expect(isPwaInstallSuggestionDismissed(registrar, storage)).toBe(true);
    expect(isPwaInstallSuggestionDismissed(guidance, storage)).toBe(false);
    expect(isPwaInstallSuggestionDismissed(applicant, storage)).toBe(false);
    expect(isPwaInstallSuggestionDismissed(otherAccount, storage)).toBe(false);
    expect(storage.getItem(pwaInstallDismissalKey(registrar)!)).toBe('dismissed');
  });

  it('keeps the suggestion out of blocked, ineligible, desktop, dismissed, and standalone states', () => {
    const base = {
      scope: scope(72),
      mobile: true,
      routeEligible: true,
      standalone: false,
      installationEventObserved: false,
      dismissed: false,
      blocked: false,
    };

    expect(canShowPwaInstallSuggestion(base)).toBe(true);
    expect(canShowPwaInstallSuggestion({ ...base, blocked: true })).toBe(false);
    expect(canShowPwaInstallSuggestion({ ...base, routeEligible: false })).toBe(false);
    expect(canShowPwaInstallSuggestion({ ...base, mobile: false })).toBe(false);
    expect(canShowPwaInstallSuggestion({ ...base, dismissed: true })).toBe(false);
    expect(canShowPwaInstallSuggestion({ ...base, standalone: true })).toBe(false);
    expect(canShowPwaInstallSuggestion({ ...base, installationEventObserved: true })).toBe(false);
    expect(canShowPwaInstallSuggestion({ ...base, scope: scope(null) })).toBe(false);
  });
});
