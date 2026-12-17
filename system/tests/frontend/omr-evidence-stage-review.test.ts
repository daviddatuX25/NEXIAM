// @vitest-environment jsdom

import { cleanup, fireEvent, render, waitFor, within } from '@testing-library/svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import OmrEvidenceStage from '../../resources/js/Components/Omr/Workbench/OmrEvidenceStage.svelte';
import type { OmrWorkbenchSheet } from '../../resources/js/lib/omrWorkbench';

const items = [1, 2].map((questionNo) => ({
    item_id: `vocabulary-q-${questionNo}`,
    label: `Question ${questionNo}`,
    question_no: questionNo,
    reviewable: questionNo === 1,
    region: { x: 0.08, y: 0.30 + questionNo * 0.04, w: 0.24, h: 0.025 },
    crop_rect: { x: 0.08, y: 0.30 + questionNo * 0.04, w: 0.24, h: 0.025 },
    options: ['A', 'B', 'C', 'D'].map((code, index) => ({
        code,
        region: { x: 0.08 + index * 0.05, y: 0.30 + questionNo * 0.04, w: 0.03, h: 0.02 },
        mean: index === 1 ? 220.1 : 56.2,
    })),
}));

function sheet(id: number): OmrWorkbenchSheet {
    return {
        id,
        client_capture_id: `capture-${id}`,
        status: 'needs_review',
        version: 1,
        stage: 'review',
        pages: [{ page_no: 1, status: 'captured', captured: true }],
    };
}

function evidencePage(sheetItems = items) {
    return {
        page: 1,
        area: 'VOCABULARY',
        filter: 'all',
        blind_review: false,
        review_note_max: 500,
        lazy_asset_urls: {
            input: '/evidence/raw-page-1.png',
            aligned: '/evidence/aligned-page-1.png',
            overlay: '/evidence/markings-page-1.png',
        },
        sheet_map: {
            width: 2480,
            height: 3508,
            items: sheetItems,
        },
        items: sheetItems,
        review_reasons: [{ code: 'ambiguous', label: 'Ambiguous mark' }],
    };
}

function baseProps(overrides: Record<string, unknown> = {}) {
    const activeSheet = sheet(1);
    return {
        evidencePage: evidencePage(),
        contextSummary: { examinee_id: '004281', applicant_name: 'Sample Applicant' },
        sheets: [activeSheet, sheet(2)],
        activeSheet,
        activeSheetId: activeSheet.id,
        stageView: 'review' as const,
        selectedItemKey: null,
        selectedDecision: null,
        selectedReason: '',
        selectedNote: '',
        saving: false,
        saveError: null,
        focusOpen: false,
        ...overrides,
    };
}

function installMatchMedia(initialDesktop: boolean) {
    let desktop = initialDesktop;
    const listeners = new Set<(event: MediaQueryListEvent) => void>();
    vi.stubGlobal('matchMedia', vi.fn(() => ({
        get matches() { return desktop; },
        media: '(min-width: 1280px)',
        onchange: null,
        addListener: (listener: (event: MediaQueryListEvent) => void) => listeners.add(listener),
        removeListener: (listener: (event: MediaQueryListEvent) => void) => listeners.delete(listener),
        addEventListener: (_type: string, listener: (event: MediaQueryListEvent) => void) => listeners.add(listener),
        removeEventListener: (_type: string, listener: (event: MediaQueryListEvent) => void) => listeners.delete(listener),
        dispatchEvent: () => true,
    } as MediaQueryList)));

    return (nextDesktop: boolean) => {
        desktop = nextDesktop;
        for (const listener of listeners) {
            listener({ matches: desktop, media: '(min-width: 1280px)' } as MediaQueryListEvent);
        }
    };
}

beforeEach(() => {
    vi.spyOn(HTMLElement.prototype, 'offsetParent', 'get').mockReturnValue(document.body);
});

afterEach(() => {
    cleanup();
    vi.restoreAllMocks();
    vi.unstubAllGlobals();
});

describe('paper-first OMR question review', () => {
    it('collapses Review metadata and paper tools together without resetting the mounted canvas', async () => {
        installMatchMedia(false);
        const view = render(OmrEvidenceStage, baseProps());
        const svg = view.container.querySelector<SVGSVGElement>('svg[role="img"]')!;
        const originalViewBox = svg.getAttribute('viewBox');
        const toolbar = view.container.querySelector<HTMLElement>('[data-omr-evidence-toolbar]')!;
        const metadata = view.container.querySelector<HTMLElement>('[data-omr-review-metadata]')!;

        expect(toolbar.hidden).toBe(true);
        expect(metadata.hidden).toBe(true);
        await fireEvent.click(view.getByRole('button', { name: 'Tools' }));
        expect(view.getByRole('button', { name: 'Details & Actions' })).toBeTruthy();
        expect(toolbar.hidden).toBe(false);
        expect(metadata.hidden).toBe(false);

        await fireEvent.click(view.getByRole('button', { name: 'Zoom in' }));
        const zoomedViewBox = svg.getAttribute('viewBox');
        expect(zoomedViewBox).not.toBe(originalViewBox);
        await fireEvent.click(view.getByRole('button', { name: 'Hide tools' }));
        expect(toolbar.hidden).toBe(true);
        expect(metadata.hidden).toBe(true);
        expect(view.container.querySelector('svg[role="img"]')).toBe(svg);
        expect(svg.getAttribute('viewBox')).toBe(zoomedViewBox);

        await fireEvent.click(view.getByRole('button', { name: 'Tools' }));
        expect(toolbar.hidden).toBe(false);
        expect(svg.getAttribute('viewBox')).toBe(zoomedViewBox);
        await fireEvent.click(view.getByRole('button', { name: 'Hide tools' }));
        await fireEvent.click(view.container.querySelector('[data-sheet-item="vocabulary-q-1"]')!);
        expect(view.getByRole('dialog', { name: 'Question 1 review' })).toBeTruthy();
        await fireEvent.click(view.getByRole('button', { name: 'Close question review' }));
        expect(toolbar.hidden).toBe(true);
        expect(view.getByRole('button', { name: 'Tools' }).getAttribute('aria-expanded')).toBe('false');
    });
    it('changes the mounted paper canvas mode and explains blind stencil unavailability', async () => {
        installMatchMedia(true);
        const view = render(OmrEvidenceStage, baseProps({
            evidenceMode: 'markings',
            evidencePage: { ...evidencePage(), blind_review: true },
        }));
        const svg = view.container.querySelector<SVGSVGElement>('svg[role="img"]')!;
        expect((view.getByRole('button', { name: 'Markings' }) as HTMLButtonElement).getAttribute('aria-pressed')).toBe('true');
        await fireEvent.click(view.getByRole('button', { name: 'Raw' }));
        expect(svg.getAttribute('aria-label')).toBe('Raw aligned answer sheet');
        await fireEvent.click(view.getByRole('button', { name: 'Stencil' }));
        expect(view.getByRole('status').textContent).toContain('blind review');
        expect(view.queryByRole('button', { name: 'Show other marks' })).toBeNull();
        expect(svg.getAttribute('aria-label')).toBe('Expected-answer stencil answer sheet');
    });
    it('keeps translucent double-mark inspection coordinated with crop, zoom and the review draft', async () => {
        installMatchMedia(false);
        const asset = { url: '/evidence/aligned-page-1.png', sha256: 'a'.repeat(64), width: 2480, height: 3508, page_no: 1 };
        const stencilItems = items.map((item) => ({
            ...item,
            expected: 'B',
            crop_status: 'available',
            crop_provenance: { frame: 'aligned', page_asset: asset },
            machine: { state: 'ambiguous', selected_option: null, observed_options: ['B', 'C'], evidence_hash: 'b'.repeat(64) },
            geometry: { item_rect: item.region, options: item.options, aligned_asset: asset, geometry_manifest_hash: 'c'.repeat(64), evidence_version: 'v1', page_no: 1 },
        }));
        let note = 'Check both marks.';
        const props = () => baseProps({
            evidenceMode: 'stencil',
            reviewToolsExpanded: true,
            evidencePage: evidencePage(stencilItems),
            selectedNote: note,
            onNoteChange: (_item: unknown, value: string) => { note = value; },
        });
        const view = render(OmrEvidenceStage, props());
        const svg = view.container.querySelector<SVGSVGElement>('svg[role="img"]')!;
        const sheetCard = view.container.querySelector('[data-omr-sheet-stencil] [data-omr-stencil-card]')!;
        expect(Number(sheetCard.getAttribute('fill-opacity'))).toBeGreaterThan(0);
        expect(Number(sheetCard.getAttribute('fill-opacity'))).toBeLessThan(1);
        await fireEvent.click(view.getByRole('button', { name: 'Zoom in' }));
        const zoomedView = svg.getAttribute('viewBox');
        await fireEvent.click(view.getByRole('button', { name: 'Show other marks' }));
        expect(sheetCard.getAttribute('fill-opacity')).toBe('1');
        await fireEvent.click(view.container.querySelector('[data-sheet-item="vocabulary-q-1"]')!);
        expect(view.getByRole('dialog', { name: 'Question 1 review' })).toBeTruthy();
        expect(view.container.querySelector('[data-omr-bubble-stencil] [data-omr-stencil-card]')?.getAttribute('fill-opacity')).toBe('1');
        await fireEvent.input(view.getByLabelText('Review note'), { target: { value: 'Both marks inspected.' } });
        await view.rerender(props());
        await fireEvent.click(within(view.getByRole('dialog', { name: 'Question 1 review' })).getByRole('button', { name: 'Show other marks' }));
        expect(Number(sheetCard.getAttribute('fill-opacity'))).toBeLessThan(1);
        expect(svg.getAttribute('viewBox')).toBe(zoomedView);
        await fireEvent.click(view.getByRole('button', { name: 'Close question review' }));
        await fireEvent.click(view.container.querySelector('[data-sheet-item="vocabulary-q-1"]')!);
        expect(Number(view.container.querySelector('[data-omr-bubble-stencil] [data-omr-stencil-card]')?.getAttribute('fill-opacity'))).toBeLessThan(1);
        expect((view.getByLabelText('Review note') as HTMLTextAreaElement).value).toBe('Both marks inspected.');
    });
    it('shows tools automatically on desktop without changing the collapsed mobile preference', async () => {
        const resize = installMatchMedia(false);
        const view = render(OmrEvidenceStage, baseProps());
        const toolbar = view.container.querySelector<HTMLElement>('[data-omr-evidence-toolbar]')!;

        expect(toolbar.hidden).toBe(true);
        resize(true);
        await waitFor(() => expect(toolbar.hidden).toBe(false));
        expect(view.queryByRole('button', { name: 'Tools' })).toBeNull();
        resize(false);
        await waitFor(() => expect(toolbar.hidden).toBe(true));
        expect(view.getByRole('button', { name: 'Tools' })).toBeTruthy();
    });

    it('retains the selected question draft and same paper canvas through collapse and reopen', async () => {
        installMatchMedia(false);
        let note = '';
        const props = () => baseProps({
            selectedNote: note,
            onNoteChange: (_item: unknown, value: string) => {
                note = value;
            },
        });
        const view = render(OmrEvidenceStage, props());
        const svg = view.container.querySelector<SVGSVGElement>('svg[role="img"]')!;
        const originalViewBox = svg.getAttribute('viewBox');

        await fireEvent.click(view.container.querySelector('[data-sheet-item="vocabulary-q-1"]')!);
        await fireEvent.input(view.getByLabelText('Review note'), { target: { value: 'Check the faint second mark.' } });
        await view.rerender(props());
        expect(view.getByRole('dialog', { name: 'Question 1 review' })).toBeTruthy();

        await fireEvent.click(view.getByRole('button', { name: 'Close question review' }));
        await fireEvent.click(view.container.querySelector('button[aria-label="Inspect Question 1"]')!);

        expect((view.getByLabelText('Review note') as HTMLTextAreaElement).value).toBe('Check the faint second mark.');
        expect(view.container.querySelector('svg[role="img"]')).toBe(svg);
        expect(svg.getAttribute('viewBox')).toBe(originalViewBox);
    });

    it('contains reverse Tab, restores focus on Escape, and exits modal state on desktop resize', async () => {
        const resize = installMatchMedia(false);
        let note = '';
        const props = () => baseProps({
            selectedNote: note,
            onNoteChange: (_item: unknown, value: string) => {
                note = value;
            },
        });
        const view = render(OmrEvidenceStage, props());
        const question = view.container.querySelector<HTMLElement>('[data-sheet-item="vocabulary-q-1"]')!;
        question.focus();
        await fireEvent.click(question);

        const dialog = view.getByRole('dialog', { name: 'Question 1 review' });
        expect(dialog.getAttribute('aria-modal')).toBe('true');
        expect(document.activeElement).toBe(dialog);
        expect((view.container.querySelector('main[aria-label="Paper Evidence Theater"]') as HTMLElement).inert).toBe(true);
        const focusable = dialog.querySelectorAll<HTMLElement>(
            'button:not([disabled]), a[href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])',
        );
        const first = focusable.item(0);
        const last = focusable.item(focusable.length - 1);
        first.focus();
        await fireEvent.keyDown(window, { key: 'Tab', shiftKey: true });
        expect(document.activeElement).toBe(last);

        await fireEvent.keyDown(window, { key: 'Escape' });
        expect(document.activeElement).toBe(question);

        await fireEvent.click(view.container.querySelector('[data-sheet-item="vocabulary-q-1"]')!);
        await fireEvent.input(view.getByLabelText('Review note'), { target: { value: 'Draft stays open across breakpoints.' } });
        await view.rerender(props());
        resize(true);
        await waitFor(() => {
            expect(view.queryByRole('dialog', { name: 'Question 1 review' })).toBeNull();
            expect(view.container.querySelector('svg[role="img"]')).not.toBeNull();
        });
        expect(view.container.querySelector('[inert]')).toBeNull();
        expect(view.getByRole('region', { name: 'OMR evidence review' }).getAttribute('aria-modal')).toBeNull();
        expect((view.getByLabelText('Review note') as HTMLTextAreaElement).value).toBe('Draft stays open across breakpoints.');
    });

    it('clears the previous question when the selected sheet changes', async () => {
        installMatchMedia(false);
        let activeSheet = sheet(1);
        let currentEvidence = evidencePage();
        const props = () => baseProps({
            activeSheet,
            activeSheetId: activeSheet.id,
            evidencePage: currentEvidence,
            onSelectSheet: (next: OmrWorkbenchSheet) => {
                activeSheet = next;
                currentEvidence = evidencePage(items.map((item) => ({
                    ...item,
                    item_id: `${next.id}-${item.item_id}`,
                })));
            },
        });
        const view = render(OmrEvidenceStage, props());

        await fireEvent.click(view.container.querySelector('[data-sheet-item="vocabulary-q-1"]')!);
        expect(view.getByRole('dialog', { name: 'Question 1 review' })).toBeTruthy();

        activeSheet = sheet(2);
        currentEvidence = evidencePage(items.map((item) => ({
            ...item,
            item_id: `2-${item.item_id}`,
        })));
        await view.rerender(props());
        await waitFor(() => {
            expect(view.queryByRole('dialog', { name: 'Question 1 review' })).toBeNull();
        });
        expect(view.getByRole('tab', { name: /Open sheet #2/ }).getAttribute('aria-selected')).toBe('true');
        expect(view.container.querySelector('[data-sheet-item="2-vocabulary-q-1"]')).not.toBeNull();
        expect(view.container.querySelector('[data-sheet-item="vocabulary-q-1"]')).toBeNull();
        expect(view.container.querySelector('svg[role="img"]')).not.toBeNull();
    });

    it('keeps identity read-only, disables non-reviewable decisions, and exposes save failure', async () => {
        installMatchMedia(true);
        let note = 'Unsent review note';
        const view = render(OmrEvidenceStage, baseProps({
            selectedNote: note,
            saveError: 'The review could not be saved. Try again.',
            onNoteChange: (_item: unknown, value: string) => {
                note = value;
            },
        }));
        expect(view.container.querySelector('header p')?.textContent).toContain('Detected Applicant Number (read-only)');
        expect(view.container.querySelector('input')).toBeNull();
        expect(view.getByRole('alert').textContent).toContain('The review could not be saved. Try again.');

        await fireEvent.click(view.container.querySelector('[data-sheet-item="vocabulary-q-2"]')!);
        expect(view.getByRole('button', { name: 'A' }).matches(':disabled')).toBe(true);
        expect((view.getByRole('button', { name: 'Void' }) as HTMLButtonElement).matches(':disabled')).toBe(true);
        expect((view.getByRole('button', { name: 'Save Decision' }) as HTMLButtonElement).disabled).toBe(true);
        const densityReadings = view.getByLabelText('Density readings');
        expect(densityReadings.textContent).toContain('B:');
        expect(densityReadings.textContent).toContain('220/255 intensity');
        expect((view.getByLabelText('Review note') as HTMLTextAreaElement).value).toBe(note);
    });
});
