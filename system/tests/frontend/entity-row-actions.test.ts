// @vitest-environment jsdom

import {
    cleanup,
    fireEvent,
    render,
    screen,
    waitFor,
} from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import EntityRowActions from '../../resources/js/Components/kit/EntityRowActions.svelte';

afterEach(() => cleanup());

describe('EntityRowActions', () => {
    it('renders a primary destination as one focusable link without a nested button', () => {
        render(EntityRowActions, {
            primaryAction: { label: 'Open record', href: '/records/1' },
            comfortable: true,
        });
        const link = screen.getByRole('link', { name: 'Open record' });
        const destination = new URL(link.getAttribute('href') ?? '', window.location.href);
        expect(destination.origin).toBe(window.location.origin);
        expect(destination.pathname).toBe('/records/1');
        expect(link.querySelector('button')).toBeNull();
        link.focus();
        expect(document.activeElement).toBe(link);
    });

    it('calls the primary action and disables it when requested', async () => {
        const onclick = vi.fn();
        const { rerender } = render(EntityRowActions, {
            primaryAction: { label: 'Open record', onclick },
        });

        await fireEvent.click(
            screen.getByRole('button', { name: 'Open record' }),
        );
        expect(onclick).toHaveBeenCalledOnce();

        await rerender({
            primaryAction: { label: 'Open record', onclick, disabled: true },
        });
        expect(
            screen
                .getByRole('button', { name: 'Open record' })
                .getAttribute('disabled'),
        ).not.toBeNull();
    });

    it('does not turn disabled standard or destructive destinations into navigable links', () => {
        render(EntityRowActions, {
            unrolled: true,
            comfortable: true,
            overflowItems: [
                { label: 'Edit record', href: '/records/1/edit', disabled: true },
                { label: 'Delete record', href: '/records/1/delete', destructive: true, disabled: true },
            ],
        });
        for (const label of ['Edit record', 'Delete record']) {
            const item = screen.getByRole('menuitem', { name: label });
            expect(item.tagName).toBe('BUTTON');
            expect(item.hasAttribute('disabled')).toBe(true);
            expect(item.getAttribute('href')).toBeNull();
        }
    });

    it('portals overflow actions outside the cell and preserves keyboard navigation and Escape focus return', async () => {
        const { container } = render(EntityRowActions, {
            triggerLabel: 'Requirement actions',
            overflowItems: [
                { label: 'Edit requirement', onclick: vi.fn() },
                { label: 'Deactivate requirement', onclick: vi.fn() },
            ],
        });

        const trigger = screen.getByRole('button', {
            name: 'Requirement actions',
        });
        const actionCell = container.querySelector('[data-action-cell]');
        expect(trigger.getAttribute('aria-haspopup')).toBe('menu');
        trigger.focus();
        await fireEvent.click(trigger);

        const menu = await screen.findByRole('menu');
        const menuItems = screen.getAllByRole('menuitem');
        expect(trigger.getAttribute('aria-expanded')).toBe('true');
        expect(menuItems).toHaveLength(2);
        expect(actionCell?.contains(menu)).toBe(false);

        await fireEvent.keyDown(menu, { key: 'ArrowDown' });
        await waitFor(() => expect(document.activeElement).toBe(menuItems[0]));

        await fireEvent.keyDown(menuItems[0], { key: 'ArrowDown' });
        await waitFor(() => expect(document.activeElement).toBe(menuItems[1]));

        await fireEvent.keyDown(menuItems[1], { key: 'ArrowUp' });
        await waitFor(() => expect(document.activeElement).toBe(menuItems[0]));

        await fireEvent.keyDown(menuItems[0], { key: 'Escape' });
        await waitFor(() => expect(screen.queryByRole('menu')).toBeNull());
        expect(trigger.getAttribute('aria-expanded')).toBe('false');
        await waitFor(() => expect(document.activeElement).toBe(trigger));
    });

    it('disables the overflow trigger when every visible overflow item is disabled', () => {
        render(EntityRowActions, {
            triggerLabel: 'Requirement actions',
            overflowItems: [
                { label: 'Activate', disabled: true },
                { label: 'Deactivate', disabled: true },
            ],
        });

        expect(
            (
                screen.getByRole('button', {
                    name: 'Requirement actions',
                }) as HTMLButtonElement
            ).disabled,
        ).toBe(true);
    });
});
