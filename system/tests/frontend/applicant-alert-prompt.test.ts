// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import ApplicantAlertPrompt from '../../resources/js/Components/kit/ApplicantAlertPrompt.svelte';
import * as push from '../../resources/js/lib/push-notifications';

vi.mock('@/lib/push-notifications', () => ({
  isPushSupported: vi.fn(),
  getNotificationPermission: vi.fn(),
  subscribeToPush: vi.fn(),
}));

vi.mock('@inertiajs/svelte', () => ({
  usePage: vi.fn(() => ({
    props: {
      auth: { user: { is_applicant: true, id: 910001 } },
      clearance: null,
    },
  })),
}));

vi.mock('@/lib/toast', () => ({
  error: vi.fn(),
  success: vi.fn(),
}));

describe('ApplicantAlertPrompt', () => {
  beforeEach(() => {
    localStorage.clear();
    sessionStorage.clear();
    vi.mocked(push.isPushSupported).mockReturnValue(true);
    vi.mocked(push.getNotificationPermission).mockReturnValue('default');
    vi.mocked(push.subscribeToPush).mockResolvedValue({ success: true, id: 'sub-1' });
  });

  afterEach(() => {
    cleanup();
    vi.clearAllMocks();
  });

  it('renders the contextual alert prompt when push is supported and permission is default', () => {
    render(ApplicantAlertPrompt);
    expect(screen.getByText('Turn on device alerts for exam updates?')).toBeDefined();
    expect(screen.getByRole('button', { name: 'Turn on alerts' })).toBeDefined();
    expect(screen.getByRole('button', { name: 'Not now' })).toBeDefined();
  });

  it('hides the prompt if push is unsupported or already granted', () => {
    vi.mocked(push.getNotificationPermission).mockReturnValue('granted');
    render(ApplicantAlertPrompt);
    expect(screen.queryByText('Turn on device alerts for exam updates?')).toBeNull();
  });

  it('subscribes to push and dismisses prompt on user action', async () => {
    render(ApplicantAlertPrompt);
    const enableBtn = screen.getByRole('button', { name: 'Turn on alerts' });
    await fireEvent.click(enableBtn);
    expect(push.subscribeToPush).toHaveBeenCalledTimes(1);
    expect(screen.queryByText('Turn on device alerts for exam updates?')).toBeNull();
  });

  it('dismisses prompt and persists dismissal when Not now is clicked', async () => {
    render(ApplicantAlertPrompt);
    const notNowBtn = screen.getByRole('button', { name: 'Not now' });
    await fireEvent.click(notNowBtn);
    expect(screen.queryByText('Turn on device alerts for exam updates?')).toBeNull();
    expect(sessionStorage.getItem('nexiam:applicant:alerts-prompt:dismissed:v1')).toBe('dismissed');
  });
});
