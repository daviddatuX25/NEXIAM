// @vitest-environment jsdom
import { cleanup, fireEvent, render, screen, within } from '@testing-library/svelte';
import { tick } from 'svelte';
import { afterEach, expect, it, vi } from 'vitest';
import PreferencesMenu from '../../resources/js/Components/kit/PreferencesMenu.svelte';
import { walkthroughCoordinator, walkthroughLaunchBlocked } from '../../resources/js/lib/walkthrough/coordinator';
import { error, success } from '../../resources/js/lib/toast';

const push = vi.hoisted(() => ({
    getCurrentSubscription: vi.fn(),
    subscribeToPush: vi.fn(),
    unsubscribeFromPush: vi.fn(),
}));
vi.mock('@/lib/push-notifications', () => ({
    ...push,
    isPushSupported: () => true,
    isIosSafari: () => false,
    getNotificationPermission: () => 'granted',
}));
vi.mock('@/lib/toast', () => ({ success: vi.fn(), error: vi.fn() }));

afterEach(() => {
    cleanup();
    vi.clearAllMocks();
    vi.unstubAllGlobals();
    localStorage.removeItem('nexiam.staff.idle.browser_alerts_enabled');
});

it('keeps applicant alerts enabled when an older opening lookup finishes after enabling', async () => {
    const { promise, resolve: finishLookup } = Promise.withResolvers<null>();
    push.getCurrentSubscription.mockReturnValue(promise);
    push.subscribeToPush.mockResolvedValue({ success: true });
    render(PreferencesMenu);
    await fireEvent.click(screen.getByRole('button', { name: 'Accessibility and display preferences' }));
    await fireEvent.click(await screen.findByRole('button', { name: 'Turn on alerts' }));
    await screen.findByRole('button', { name: 'Turn off alerts' });
    finishLookup(null);
    await tick();
    expect(screen.queryByRole('button', { name: 'Turn off alerts' })).not.toBeNull();
    expect(screen.queryByText(/^Off\. Turn on/)).toBeNull();
});

it('turns applicant alerts off without inheriting a previous staff idle-alert opt-in', async () => {
    vi.stubGlobal('isSecureContext', true);
    vi.stubGlobal('Notification', { permission: 'granted' });
    localStorage.setItem('nexiam.staff.idle.browser_alerts_enabled', 'true');
    push.getCurrentSubscription.mockResolvedValue({ endpoint: 'https://push.example/device' });
    push.unsubscribeFromPush.mockResolvedValue({ success: true });
    render(PreferencesMenu);
    await fireEvent.click(screen.getByRole('button', { name: 'Accessibility and display preferences' }));
    await fireEvent.click(await screen.findByRole('button', { name: 'Turn off alerts' }));
    expect(await screen.findByText(/^Off\. Turn on/)).toBeDefined();
    expect(localStorage.getItem('nexiam.staff.idle.browser_alerts_enabled')).toBe('true');
});

it('keeps alerts enabled and reports failure when turning them off fails', async () => {
    push.getCurrentSubscription.mockResolvedValue({ endpoint: 'https://push.example/device' });
    push.unsubscribeFromPush.mockResolvedValue({ success: false, error: 'Could not disable device alerts.' });
    render(PreferencesMenu);
    await fireEvent.click(screen.getByRole('button', { name: 'Accessibility and display preferences' }));
    await fireEvent.click(await screen.findByRole('button', { name: 'Turn off alerts' }));
    expect(screen.queryByRole('button', { name: 'Turn off alerts' })).not.toBeNull();
    expect(screen.queryByText(/^Off\. Turn on/)).toBeNull();
    expect(error).toHaveBeenCalledWith('Could not disable device alerts.');
    expect(success).not.toHaveBeenCalled();
});

it('disables both staff idle alerts and device alerts on the staff surface', async () => {
    vi.stubGlobal('isSecureContext', true);
    vi.stubGlobal('Notification', { permission: 'granted' });
    localStorage.setItem('nexiam.staff.idle.browser_alerts_enabled', 'true');
    push.getCurrentSubscription.mockResolvedValue({ endpoint: 'https://push.example/device' });
    push.unsubscribeFromPush.mockResolvedValue({ success: true });
    render(PreferencesMenu, { props: { isStaff: true } });
    await fireEvent.click(screen.getByRole('button', { name: 'Accessibility and display preferences' }));
    await fireEvent.click(await screen.findByRole('button', { name: 'Turn off alerts' }));
    expect(await screen.findByText(/^Off\. Turn on/)).toBeDefined();
    expect(localStorage.getItem('nexiam.staff.idle.browser_alerts_enabled')).toBeNull();
});

it('toggles automatic walkthroughs On/Off from the shared menu and keeps the choice on remount', async () => {
    push.getCurrentSubscription.mockResolvedValue(null);
    walkthroughCoordinator.setPlaybackMode('on');
    const menu = render(PreferencesMenu);
    await fireEvent.click(screen.getByRole('button', { name: 'Accessibility and display preferences' }));
    const toggle = await screen.findByRole('switch', { name: 'Automatically show Xiam walkthroughs' });
    expect(toggle.getAttribute('aria-checked')).toBe('true');
    expect(screen.getByText('Off disables automatic introductions only; question-mark page guides remain available.')).not.toBeNull();
    await fireEvent.click(toggle);
    await tick();
    expect(toggle.getAttribute('aria-checked')).toBe('false');
    expect(walkthroughCoordinator.getPlaybackMode()).toBe('off');
    expect(walkthroughCoordinator.beginAutomatic('page:unseen-preferences-test', 1)).toBeNull();
    menu.unmount();

    render(PreferencesMenu);
    await fireEvent.click(screen.getByRole('button', { name: 'Accessibility and display preferences' }));
    const reopened = await screen.findByRole('switch', { name: 'Automatically show Xiam walkthroughs' });
    expect(reopened.getAttribute('aria-checked')).toBe('false');
    await fireEvent.click(reopened);
    await tick();
    expect(walkthroughCoordinator.getPlaybackMode()).toBe('on');
    expect(reopened.getAttribute('aria-checked')).toBe('true');
    walkthroughCoordinator.setPlaybackMode('on');
});
