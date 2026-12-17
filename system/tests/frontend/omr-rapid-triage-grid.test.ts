// @vitest-environment jsdom

import { cleanup, fireEvent, render } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import OmrRapidTriageGrid from '../../resources/js/Components/Omr/Workbench/OmrRapidTriageGrid.svelte';

const item = {
    id: 'sheet-1-question-3',
    type: 'ambiguous_bubble' as const,
    sheet: { number: 1 },
    question: { number: 3 },
    imageUrl: '/private/aligned.webp',
    cropRect: { x: 0.2, y: 0.3, w: 0.2, h: 0.08 },
    crop_status: 'available' as const,
    crop_provenance: { frame: 'aligned', map_hash: 'map-v1' },
    evidence: { options: [{ code: 'A' }, { code: 'B' }], expected: 'B' },
    options: [{ code: 'A' }, { code: 'B' }],
    observedSelection: 'A',
    recommended_review_reason: 'manual_visual_review',
};

afterEach(() => cleanup());

describe('rapid triage evidence and structured review reasons', () => {
    it('uses validated crops, shares evidence mode, and keeps unavailable provenance truthful', async () => {
        const onEvidenceModeChange = vi.fn();
        const view = render(OmrRapidTriageGrid, {
            props: {
                items: [item, { ...item, id: 'missing', crop_status: 'unavailable', crop_provenance: null }],
                evidenceMode: 'markings',
                onEvidenceModeChange,
                reasonOptions: [{ code: 'manual_visual_review', label: 'Manual visual review' }],
            },
        });

        await fireEvent.click(view.getAllByRole('button', { name: 'Raw' })[0]);
        expect(onEvidenceModeChange).toHaveBeenCalledWith('raw');
        expect((view.getAllByRole('button', { name: 'Raw' })[0] as HTMLButtonElement).getAttribute('aria-pressed')).toBe('true');
        expect(view.getByText(/validated crop provenance or source image is missing/i)).toBeTruthy();
        expect(view.queryAllByRole('img', { name: /High-resolution crop/ })).toHaveLength(0);
    });
    it('shares the translucent-to-opaque stencil preference on validated triage crops', async () => {
        const asset = { url: '/private/aligned.webp', sha256: 'a'.repeat(64), width: 1200, height: 1600, page_no: 1 };
        const options = [
            { code: 'A', region: { x: 0.21, y: 0.31, w: 0.04, h: 0.04 } },
            { code: 'B', region: { x: 0.31, y: 0.31, w: 0.04, h: 0.04 } },
        ];
        const evidence = {
            expected: 'B',
            machine: { state: 'ambiguous', selected_option: null, observed_options: ['A', 'B'], evidence_hash: 'b'.repeat(64) },
            geometry: { item_rect: item.cropRect, options, aligned_asset: asset, geometry_manifest_hash: 'c'.repeat(64), evidence_version: 'v1', page_no: 1 },
        };
        const view = render(OmrRapidTriageGrid, {
            props: { items: [{ ...item, evidence }, { ...item, id: 'second', evidence }], evidenceMode: 'stencil' },
        });
        const covers = [...view.container.querySelectorAll('[data-omr-bubble-stencil] [data-omr-stencil-card]')];
        expect(covers).toHaveLength(2);
        expect(covers.every((cover) => Number(cover.getAttribute('fill-opacity')) > 0 && Number(cover.getAttribute('fill-opacity')) < 1)).toBe(true);
        const toggles = view.getAllByRole('button', { name: 'Show other marks' });
        await fireEvent.click(toggles[0]);
        expect(covers.every((cover) => cover.getAttribute('fill-opacity') === '1')).toBe(true);
        expect(toggles.every((toggle) => toggle.getAttribute('aria-pressed') === 'false')).toBe(true);
        await fireEvent.click(toggles[1]);
        expect(covers.every((cover) => Number(cover.getAttribute('fill-opacity')) < 1)).toBe(true);
    });
    it('keeps Stencil explicitly unavailable in blind triage even without a validated crop', async () => {
        const view = render(OmrRapidTriageGrid, {
            props: {
                items: [{
                    ...item,
                    id: 'blind-question',
                    crop_status: 'unavailable',
                    crop_provenance: null,
                    blind_review: true,
                    evidence: { blind_review: true, expected: null },
                }],
            },
        });

        await fireEvent.click(view.getByRole('button', { name: 'Stencil' }));
        expect(view.getByRole('status').textContent).toContain('blind review');
        expect(view.queryAllByRole('img', { name: /High-resolution crop/ })).toHaveLength(0);
    });

    it('prefills the projected structured reason and sends it separately from the editable note', async () => {
        const onConfirmDecision = vi.fn().mockResolvedValue(true);
        const view = render(OmrRapidTriageGrid, {
            props: {
                items: [item],
                recommendedReason: 'manual_visual_review',
                reasonOptions: [{ code: 'manual_visual_review', label: 'Manual visual review' }],
                onConfirmDecision,
            },
        });

        expect((view.getByLabelText('Review reason (required)') as HTMLSelectElement).value).toBe('manual_visual_review');
        await fireEvent.click(view.getByRole('button', { name: /Observed A/ }));
        await fireEvent.input(view.getByLabelText('Review note'), { target: { value: 'Check the faint second mark.' } });
        await fireEvent.click(view.getByRole('button', { name: 'Confirm Decision' }));

        expect(onConfirmDecision).toHaveBeenCalledWith(item, 'A', 'manual_visual_review', 'Check the faint second mark.');
    });
    it('offers an explicit unresolved decision without inventing answer options', async () => {
        const onConfirmDecision = vi.fn().mockResolvedValue(true);
        const unresolvedItem = {
            ...item,
            id: 'unreadable-question',
            options: [{ code: 'A' }, { code: 'B' }],
            observedSelection: null,
            unreadable: true,
            geometryReviewRequired: true,
            reviewable: true,
            evidence: { options: [] },
        };
        const view = render(OmrRapidTriageGrid, {
            props: {
                items: [unresolvedItem],
                reasonOptions: [{ code: 'manual_visual_review', label: 'Manual visual review' }],
                recommendedReason: 'manual_visual_review',
                onConfirmDecision,
            },
        });

        expect(view.getByRole('button', { name: 'Unresolved' })).toBeTruthy();
        expect(view.queryByRole('button', { name: 'A' })).toBeNull();
        await fireEvent.click(view.getByRole('button', { name: 'Unresolved' }));
        await fireEvent.click(view.getByRole('button', { name: 'Confirm Decision' }));

        expect(onConfirmDecision).toHaveBeenCalledWith(unresolvedItem, 'unresolved', 'manual_visual_review', '');
    });
    it('does not report a decision confirmed without a save callback', async () => {
        const view = render(OmrRapidTriageGrid, {
            props: {
                items: [item],
                reasonOptions: [{ code: 'manual_visual_review', label: 'Manual visual review' }],
                recommendedReason: 'manual_visual_review',
            },
        });

        await fireEvent.click(view.getByRole('button', { name: /Observed A/ }));
        const confirm = view.getByRole('button', { name: 'Confirm Decision' }) as HTMLButtonElement;
        expect(confirm.disabled).toBe(true);
        await fireEvent.click(confirm);
        expect(view.queryByText('Decision Confirmed')).toBeNull();
    });

    it('does not reuse decision or edited reason across an item revision', async () => {
        let current = {
            ...item,
            reviewReason: 'manual_visual_review',
            item_revision: 1,
        };
        const view = render(OmrRapidTriageGrid, {
            props: {
                get items() { return [current]; },
                reasonOptions: [
                    { code: 'manual_visual_review', label: 'Manual visual review' },
                    { code: 'unclear_scan', label: 'Unclear scan' },
                ],
                recommendedReason: 'manual_visual_review',
                onConfirmDecision: vi.fn().mockResolvedValue(true),
            },
        });

        await fireEvent.click(view.getByRole('button', { name: /Observed A/ }));
        await fireEvent.change(view.getByLabelText('Review reason (required)'), { target: { value: 'unclear_scan' } });
        current = { ...current, item_revision: 2 };
        await view.rerender({ items: [current] });

        expect((view.getByLabelText('Review reason (required)') as HTMLSelectElement).value).toBe('manual_visual_review');
        expect((view.getByRole('button', { name: /Observed A/ }) as HTMLButtonElement).getAttribute('aria-pressed')).toBe('false');
    });

    it('keeps Void read-only for ineligible items', () => {
        const view = render(OmrRapidTriageGrid, {
            props: {
                items: [{ ...item, reviewable: false }],
                reasonOptions: [{ code: 'manual_visual_review', label: 'Manual visual review' }],
            },
        });

        expect((view.getByRole('button', { name: 'Void' }) as HTMLButtonElement).disabled).toBe(true);
    });
});
