// @vitest-environment jsdom
import { afterEach, expect, it, vi } from 'vitest';
import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { tick } from 'svelte';
import ResponsiveSessionActionsHarness from './fixtures/ResponsiveSessionActionsHarness.svelte';

afterEach(cleanup);

it('keeps secondary actions usable and restores focus after Escape', async () => {
    const onAction = vi.fn();
    render(ResponsiveSessionActionsHarness, { compact: true, onAction });
    const trigger = screen.getByLabelText('More session actions');
    const details = trigger.closest('details')!;
    expect(details.open).toBe(false);
    await fireEvent.click(trigger);
    await tick();
    expect(details.open).toBe(true);
    const action = screen.getByText('Edit session');
    action.focus();
    await fireEvent.click(action);
    expect(onAction).toHaveBeenCalledOnce();
    await fireEvent.keyDown(action, { key: 'Escape' });
    expect(details.open).toBe(false);
    expect(document.activeElement).toBe(trigger);
});

it('hides the overflow trigger when no secondary action exists', () => {
    render(ResponsiveSessionActionsHarness, { compact: true, hasAction: false });
    expect(screen.getByLabelText('More session actions').closest('details')?.classList.contains('hidden')).toBe(true);
});

it('keeps a focused secondary action available when the layout compacts', async () => {
    render(ResponsiveSessionActionsHarness, { compact: false });
    const action = screen.getByText('Edit session');
    action.focus();
    await fireEvent.click(screen.getByText('Change layout'));
    await tick();
    expect(screen.getByLabelText('More session actions').closest('details')?.open).toBe(true);
    expect(document.activeElement).toBe(action);
});
