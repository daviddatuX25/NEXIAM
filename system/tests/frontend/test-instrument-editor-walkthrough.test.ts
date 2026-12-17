// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/svelte', async (importOriginal) => {
    const actual = await importOriginal<Record<string, unknown>>();
    const actualRouter = (actual.router as Record<string, unknown>) ?? {};

    return {
        ...actual,
        Link: () => null,
        usePage: () => ({
            props: {
                auth: { user: { id: 12, name: 'Guidance Reviewer', office: 'guidance' } },
                flash: {},
                staff_navigation: [],
            },
        }),
        router: {
            ...actualRouter,
            on: () => () => {},
        },
    };
});

import TestInstrumentEditor from '../../resources/js/Pages/Setup/TestInstruments/TestInstrumentEditor.svelte';
import { walkthroughLaunchBlocked } from '../../resources/js/lib/walkthrough/coordinator';

afterEach(() => cleanup());

describe('Test Instrument editor walkthrough protection', () => {
    it('blocks replay while form edits are unsaved and permits it after reverting', async () => {
        const view = render(TestInstrumentEditor, {
            props: { mode: 'create', request_id: 'test-instrument-dirty', constructs: [] },
        });
        const form = view.container.querySelector<HTMLFormElement>('form');

        if (!form) {
            throw new Error('Expected the Test Instrument editor form.');
        }
        Object.defineProperty(form, 'getBoundingClientRect', {
            configurable: true,
            value: () => ({
                x: 0,
                y: 0,
                top: 0,
                right: 100,
                bottom: 100,
                left: 0,
                width: 100,
                height: 100,
                toJSON: () => ({}),
            }),
        });

        const codeInput = screen.getByLabelText('Instrument code') as HTMLInputElement;
        expect(form.getAttribute('data-walkthrough-dirty')).toBe('false');
        expect(walkthroughLaunchBlocked()).toBe(false);

        await fireEvent.input(codeInput, { target: { value: 'UNSAVED-TEST' } });
        codeInput.blur();
        expect(form.getAttribute('data-walkthrough-dirty')).toBe('true');
        expect(walkthroughLaunchBlocked()).toBe(true);

        await fireEvent.input(codeInput, { target: { value: '' } });
        codeInput.blur();
        expect(form.getAttribute('data-walkthrough-dirty')).toBe('false');
        expect(walkthroughLaunchBlocked()).toBe(false);
    });
});
