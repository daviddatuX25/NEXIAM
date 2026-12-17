// @vitest-environment jsdom
import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';

vi.mock('@inertiajs/svelte', async (importOriginal) => {
    const actual = await importOriginal<Record<string, unknown>>();
    return { ...actual, usePage: () => ({ component: 'Assessment/GradingSession', url: '/scoring/sessions/1', props: { auth: { user: { id: 1 } }, staff_navigation: [], notifications: {}, errors: {} } }) };
});
vi.mock('@/Pages/Staff/StaffLayout.svelte', () => ({ default: (anchor: unknown, { children }: { children?: (anchor: unknown) => void }) => children?.(anchor) }));

import GradingSession from '@/Pages/Assessment/GradingSession.svelte';

beforeEach(() => vi.stubGlobal('ResizeObserver', class { observe() {} unobserve() {} disconnect() {} }));
afterEach(() => { cleanup(); vi.unstubAllGlobals(); });

it.each([true, false])('shows scanner only when supplied and final-only is %s', async (isFinalOnly) => {
    render(GradingSession, { props: { is_final_only: isFinalOnly, session: { id: 1, exam_session_id: 1, exam_code: 'EX-1', room_name: 'Hall', status: 'open', omr_url: '/scoring/omr/scanner' }, applicants: [], can_manage_catalog: true, setup_links: { test_kits: '/setup/exam-materials/test-kits' } } });
    await fireEvent.click(screen.getByLabelText('More session actions'));
    await vi.waitFor(() => expect(screen.getByRole('link', { name: 'Test Setup' })).toBeTruthy());
    expect(Boolean(screen.queryByRole('link', { name: 'Open scanner' }))).toBe(!isFinalOnly);
    if (isFinalOnly) expect(screen.getByText(/Raw calculation, local norms and OMR do not apply/)).toBeTruthy();
});
