// @vitest-environment jsdom
import { describe, expect, it } from 'vitest';
import { resolvePageGuide } from '../../resources/js/lib/walkthrough/page-guides';
import { walkthroughLaunchBlocked } from '../../resources/js/lib/walkthrough/coordinator';

describe('shared Xiam launch protection', () => {
    it('blocks launch from dirty personnel forms and active dialogs', () => {
        const form = document.createElement('form');
        const input = document.createElement('input');
        input.value = 'changed';
        input.defaultValue = 'unchanged';
        form.append(input);
        form.getBoundingClientRect = () => ({
            x: 0,
            y: 0,
            top: 0,
            right: 100,
            bottom: 100,
            left: 0,
            width: 100,
            height: 100,
            toJSON: () => ({}),
        }) as DOMRect;
        document.body.append(form);

        expect(walkthroughLaunchBlocked()).toBe(true);

        form.remove();
        const dialog = document.createElement('div');
        dialog.setAttribute('role', 'dialog');
        dialog.setAttribute('aria-modal', 'true');
        dialog.textContent = 'Protected dialog';
        dialog.getBoundingClientRect = () => ({ width: 100, height: 100 }) as DOMRect;
        document.body.append(dialog);

        expect(walkthroughLaunchBlocked()).toBe(true);

        dialog.remove();
    });
    it('treats an explicit clean state as authoritative when DOM defaults differ', () => {
        const form = document.createElement('form');
        form.dataset.walkthroughDirty = 'false';
        const input = document.createElement('input');
        input.value = 'controlled initial value';
        input.defaultValue = '';
        form.append(input);
        form.getBoundingClientRect = () => ({ width: 100, height: 100 }) as DOMRect;
        document.body.append(form);

        try {
            expect(walkthroughLaunchBlocked()).toBe(false);
        } finally {
            form.remove();
        }
    });
    it('blocks an explicitly dirty protected surface outside a form', () => {
        const surface = document.createElement('div');
        surface.dataset.walkthroughDirty = 'true';
        surface.getBoundingClientRect = () => ({
            x: 0,
            y: 0,
            top: 0,
            right: 100,
            bottom: 100,
            left: 0,
            width: 100,
            height: 100,
            toJSON: () => ({}),
        }) as DOMRect;
        document.body.append(surface);

        try {
            expect(walkthroughLaunchBlocked()).toBe(true);
        } finally {
            surface.remove();
        }
    });
});

describe('staff identity walkthrough replay', () => {
    it('resolves clean structural staff identity guides with zero credential or identity leakage', () => {
        for (const [page, key, path] of [
            ['Staff/Profile/Show', 'page:Staff/Profile/Show', '/staff/profile'],
            ['Staff/Personnel/Create', 'page:Staff/Personnel/Create', '/staff/personnel/create'],
            ['Staff/Personnel/Edit', 'page:Staff/Personnel/Edit', '/staff/personnel/123/edit'],
        ] as const) {
            const guide = resolvePageGuide(page, path, {
                user: {
                    name: 'Sensitive Fixture Name',
                    email: 'sensitive-fixture@example.test',
                    password: 'SensitiveFixturePassword',
                    token: 'SensitiveFixtureToken',
                },
            });
            const copy =
                guide?.steps
                    .map((step) => `${step.title} ${step.titleFil ?? ''} ${step.text} ${step.textFil ?? ''}`)
                    .join(' ') ?? '';

            expect(guide?.id).toBe(key);
            expect(guide?.steps.length).toBeGreaterThanOrEqual(3);
            expect(guide?.steps.every((step) => Boolean(step.target?.dataTour))).toBe(true);
            expect(copy).not.toContain('Sensitive Fixture');
        }
    });

});
