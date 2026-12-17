// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import GenerationWeightEditor from '../../resources/js/Components/admission-support/GenerationWeightEditor.svelte';

afterEach(() => {
    cleanup();
});

type DraftContent = {
    weights: Record<string, number | null>;
    categories: {
        aptitude: { label: string; threshold: number };
        education: { label: string; threshold: number };
    };
    note: string;
};

function draftContent(): DraftContent {
    return {
        weights: {
            LOGIC: 1,
            PROFILE_VERBAL: 2,
            PROFILE_QUANT: 3,
            SPATIAL: 4,
            MEMORY: 5,
            LANGUAGE: 6,
            gwa: 7,
            education_fit: 8,
        },
        categories: {
            aptitude: { label: 'Aptitude category', threshold: 4 },
            education: { label: 'Education category', threshold: 2 },
        },
        note: 'Keep this draft metadata',
    };
}

describe('GenerationWeightEditor', () => {

    it('converts a blank input to null and preserves zero as a number', async () => {
        const content = draftContent();
        const onChange = vi.fn();
        render(GenerationWeightEditor, { props: { content, onChange } });

        await fireEvent.input(screen.getByRole('spinbutton', { name: 'General' }), {
            target: { value: '' },
        });
        expect(onChange).toHaveBeenLastCalledWith({
            ...content,
            weights: { ...content.weights, LOGIC: null },
        });

        await fireEvent.input(screen.getByRole('spinbutton', { name: 'GWA' }), {
            target: { value: '0' },
        });
        expect(onChange).toHaveBeenLastCalledWith({
            ...content,
            weights: { ...content.weights, gwa: 0 },
        });
    });

    it('preserves unrelated categories when a weight changes', async () => {
        const content = draftContent();
        const onChange = vi.fn();
        render(GenerationWeightEditor, { props: { content, onChange } });

        await fireEvent.input(screen.getByRole('spinbutton', { name: 'Spatial' }), {
            target: { value: '4.5' },
        });

        const updatedContent = onChange.mock.lastCall?.[0];
        expect(updatedContent).toMatchObject({
            ...content,
            weights: { ...content.weights, SPATIAL: 4.5 },
        });
        expect(updatedContent.categories).toBe(content.categories);
    });

    it('does not mutate content when its inputs are disabled', async () => {
        const onChange = vi.fn();
        render(GenerationWeightEditor, { props: { content: draftContent(), onChange, disabled: true } });

        const logicInput = screen.getByRole('spinbutton', { name: 'General' });
        expect(logicInput).toHaveProperty('disabled', true);
        await fireEvent.input(logicInput, { target: { value: '9' } });

        expect(onChange).not.toHaveBeenCalled();
    });


    it('plots proportional groups only for complete valid synthetic totals', () => {
        const content = draftContent();
        content.weights = { LOGIC: 0.1, PROFILE_VERBAL: 0.1, PROFILE_QUANT: 0.1, SPATIAL: 0.1, MEMORY: 0.1, LANGUAGE: 0.1, gwa: 0.2, education_fit: 0.2 };
        const { container } = render(GenerationWeightEditor, { props: { content, syntheticMode: true } });
        expect(container.querySelectorAll('svg[role="img"]')).toHaveLength(3);
        expect(screen.getByText(/Aptitude total: 0.6 of entered total 1/)).toBeTruthy();
    });

    it('keeps missing and null weights distinct from explicit zero for plotting', () => {
        const content = draftContent();
        content.weights.LOGIC = null;
        const { container } = render(GenerationWeightEditor, { props: { content, syntheticMode: true } });
        expect(container.querySelectorAll('svg[role="img"]')).toHaveLength(0);
        expect(screen.getByRole('status').textContent).toContain('unset');
    });

    it('plots complete explicit zero weights when the valid total is one', () => {
        const content = draftContent();
        content.weights = { LOGIC: 0, PROFILE_VERBAL: 0, PROFILE_QUANT: 0, SPATIAL: 0, MEMORY: 0, LANGUAGE: 0, gwa: 0, education_fit: 1 };
        const { container } = render(GenerationWeightEditor, { props: { content, syntheticMode: true } });
        expect(container.querySelectorAll('svg[role="img"]')).toHaveLength(3);
        expect(screen.getByText(/Aptitude total: 0 of entered total 1/)).toBeTruthy();
    });

    it('holds invalid weights without changing content or emitting changes', async () => {
        const content = draftContent();
        content.weights = { LOGIC: -0.1, PROFILE_VERBAL: 0.2, PROFILE_QUANT: 0.2, SPATIAL: 0.2, MEMORY: 0.2, LANGUAGE: 0.2, gwa: 0.1, education_fit: 0 };
        const onChange = vi.fn();
        const { container } = render(GenerationWeightEditor, { props: { content, syntheticMode: true, onChange } });
        expect(container.querySelectorAll('svg[role="img"]')).toHaveLength(0);
        expect(onChange).not.toHaveBeenCalled();
        expect(content.weights.LOGIC).toBe(-0.1);
    });

    it('keeps historical content unplotted in the default mode', () => {
        const { container } = render(GenerationWeightEditor, { props: { content: draftContent() } });
        expect(container.querySelectorAll('svg[role="img"]')).toHaveLength(0);
    });

    it('does not plot an incorrect total or silently rebalance it', () => {
        const content = draftContent();
        content.weights = { LOGIC: 0, PROFILE_VERBAL: 0.1, PROFILE_QUANT: 0.1, SPATIAL: 0.1, MEMORY: 0.1, LANGUAGE: 0.1, gwa: 0.1, education_fit: 0.1 };
        const onChange = vi.fn();
        const { container } = render(GenerationWeightEditor, { props: { content, syntheticMode: true, onChange } });
        expect(container.querySelectorAll('svg[role="img"]')).toHaveLength(0);
        expect(screen.getByRole('status').textContent).toContain('total must equal 1');
        expect(onChange).not.toHaveBeenCalled();
        expect(content.weights.LOGIC).toBe(0);
    });
});


