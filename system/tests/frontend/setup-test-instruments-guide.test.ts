import { describe, expect, it } from 'vitest';
import { buildSetupTestInstrumentsGuide } from '../../resources/js/lib/walkthrough/tours/setup-test-instruments';

const forbidden = /question|subtest|score|norm|answer key|item content|authoring control/i;

describe('Setup test instruments walkthrough', () => {
    it('explains an empty catalog safely using non-content chrome without aptitude-area scope', () => {
        const guide = buildSetupTestInstrumentsGuide({ page: 'index', pageState: 'empty_scope', instruments: [] });
        expect(guide.steps[0].text).toContain('No test setup profiles are available');
        expect(guide.steps[0].text).toContain('separate from the aptitude-area setup pages');
        expect(guide.steps.flatMap((step) => step.target ? [step.target.dataTour] : [])).toEqual([
            'setup-test-instruments-header',
            'setup-test-instruments-catalog',
            'setup-test-instruments-actions',
        ]);
    });

    it('describes available catalog records without including profile content', () => {
        const guide = buildSetupTestInstrumentsGuide({ page: 'index', instruments: [{ status: 'draft' }, { status: 'approved' }] });
        expect(guide.steps[0].text).toContain('2 test setup profiles are available');
        expect(guide.steps[0].text).not.toMatch(forbidden);
    });

    it('keeps a clean create form replayable and does not create a profile', () => {
        const guide = buildSetupTestInstrumentsGuide({ page: 'create' });
        expect(guide.steps[0].text).toContain('replay this guide while the form is untouched');
        expect(guide.steps[0].text).toContain('not part of the guide');
    });

    it('reports unsaved create and edit forms truthfully', () => {
        expect(buildSetupTestInstrumentsGuide({ page: 'create', dirty: true }).steps[0].text).toContain('unsaved changes');
        expect(buildSetupTestInstrumentsGuide({ page: 'edit', dirty: true }).steps[0].text).toContain('unsaved changes');
    });

    it('distinguishes editable drafts and locked versions', () => {
        expect(buildSetupTestInstrumentsGuide({ page: 'edit' }).steps[0].text).toContain('edits a draft version');
        expect(buildSetupTestInstrumentsGuide({ page: 'edit', locked: true }).steps[0].text).toContain('version is locked');
    });

    it('describes draft, approved, and unavailable detail states', () => {
        expect(buildSetupTestInstrumentsGuide({ page: 'show', hasDraft: true }).steps[0].text).toContain('draft version is available');
        expect(buildSetupTestInstrumentsGuide({ page: 'show', hasApprovedVersion: true }).steps[0].text).toContain('approved version is available');
        expect(buildSetupTestInstrumentsGuide({ page: 'show' }).steps[0].text).toContain('no draft or approved version');
    });

    it('keeps stable page identities, bilingual steps, safe targets when clean, and free of sensitive values', () => {
        const pages = ['index', 'create', 'edit', 'show'] as const;
        for (const page of pages) {
            const first = buildSetupTestInstrumentsGuide({ page });
            const second = buildSetupTestInstrumentsGuide({ page });
            expect(first.id).toBe(second.id);
            expect(first.revision).toBe(2);
            expect(first.steps.length).toBeGreaterThanOrEqual(3);
            expect(first.steps.flatMap((step) => step.target ?? [])).toHaveLength(3);
            expect(first.steps.map((step) => step.text).join(' ')).not.toMatch(forbidden);
            expect(first.steps.every((step) => Boolean(step.titleFil) && Boolean(step.textFil))).toBe(true);
        }
        expect(buildSetupTestInstrumentsGuide({ page: 'edit', dirty: true }).steps.every((s) => s.target === null)).toBe(true);
    });
});
