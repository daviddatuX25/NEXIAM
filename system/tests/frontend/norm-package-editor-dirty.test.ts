// @vitest-environment jsdom
import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/svelte', async (importOriginal) => {
    const actual = await importOriginal<Record<string, unknown>>();

    return {
        ...actual,
        Link: () => null,
        usePage: () => ({ props: { auth: { user: null }, flash: {} } }),
    };
});

import NormPackageEditor from '../../resources/js/Pages/Setup/NormPackages/NormPackageEditor.svelte';
import { walkthroughLaunchBlocked } from '../../resources/js/lib/walkthrough/coordinator';
function makeVisible(element: HTMLElement | null): asserts element is HTMLElement {
    if (!element) {
        throw new Error('Expected an editor form.');
    }

    Object.defineProperty(element, 'getBoundingClientRect', {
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
}

afterEach(() => cleanup());

describe('norm package editor walkthrough protection', () => {
    it('blocks launch for unsaved edits and permits launch after reverting them', async () => {
        render(NormPackageEditor, { props: { request_id: 'request-1' } });
        const form = document.querySelector('form');
        makeVisible(form);
        expect(form?.getAttribute('data-walkthrough-dirty')).toBe('false');
        expect(walkthroughLaunchBlocked()).toBe(false);

        const nameInput = screen.getByLabelText('Package name');
        await fireEvent.input(nameInput, { target: { value: 'Unsaved package' } });
        nameInput.blur();
        expect(form?.getAttribute('data-walkthrough-dirty')).toBe('true');
        expect(walkthroughLaunchBlocked()).toBe(true);

        await fireEvent.input(nameInput, { target: { value: '' } });
        nameInput.blur();
        expect(form?.getAttribute('data-walkthrough-dirty')).toBe('false');
        expect(walkthroughLaunchBlocked()).toBe(false);
    });
    it('protects an ephemeral sample score until it is cleared', async () => {
        render(NormPackageEditor, {
            props: {
                request_id: 'request-2',
                version: {
                    tables: [{
                        metric_code: 'RAW',
                        output_scale: 'percentile_rank',
                        intervals: [],
                    }],
                },
            },
        });
        const form = document.querySelector('form');
        makeVisible(form);
        const sampleScore = screen.getByLabelText('Sample raw score');
        expect(form?.getAttribute('data-walkthrough-dirty')).toBe('false');

        await fireEvent.input(sampleScore, { target: { value: '35' } });
        sampleScore.blur();
        expect(form?.getAttribute('data-walkthrough-dirty')).toBe('true');
        expect(walkthroughLaunchBlocked()).toBe(true);

        await fireEvent.input(sampleScore, { target: { value: '' } });
        sampleScore.blur();
        expect(form?.getAttribute('data-walkthrough-dirty')).toBe('false');
        expect(walkthroughLaunchBlocked()).toBe(false);
    });
});
