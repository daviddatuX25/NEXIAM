import { describe, expect, it } from 'vitest';
import { resolveEducationCatalogFormGuide, resolveEducationCatalogIndexGuide } from '../../resources/js/lib/walkthrough/tours/setup-education-catalog';

describe('education catalog walkthroughs', () => {
    const categories = [
        ['schools', 'Schools', 'school name', 'address'],
        ['strands', 'SHS strands and tracks', 'acronym', 'classification'],
        ['previous_courses', 'Previous college courses', 'course titles', 'discipline'],
    ] as const;

    it.each(categories)('resolves a distinct %s catalog and editor guide', (category, label, field, extra) => {
        const index = resolveEducationCatalogIndexGuide({
            category, entryCount: 2, enabled: true,
            previewing: false, importBusy: false, modalOpen: false,
        });
        const edit = resolveEducationCatalogFormGuide({
            category, editing: true, changed: false, enabled: true,
        });
        const create = resolveEducationCatalogFormGuide({
            category, editing: false, changed: false, enabled: true,
        });

        expect(index.id).toBe(`page:Setup/EducationCatalog/${category}/Index`);
        expect(index.title).toContain(label);
        expect(index.steps[0].text).toContain(field);
        expect(index.steps[0].text).toContain(extra);
        expect(edit.id).toBe(`page:Setup/EducationCatalog/${category}/Edit`);
        expect(edit.title).toContain(label);
        expect(edit.steps[0].title).toContain('Edit');
        expect(create.id).toBe(`page:Setup/EducationCatalog/${category}/Create`);
        expect(create.steps[0].title).toContain('Create');
    });

    it('covers empty and available catalogs with safe non-row structural targets', () => {
        const empty = resolveEducationCatalogIndexGuide({
            category: 'schools', entryCount: 0, enabled: true,
            previewing: false, importBusy: false, modalOpen: false,
        });
        const available = resolveEducationCatalogIndexGuide({
            category: 'schools', entryCount: 4, enabled: true,
            previewing: false, importBusy: false, modalOpen: false,
        });
        expect(empty.steps[0].text).toContain('catalog is empty');
        expect(available.steps[0].text).toContain('4 Schools');
        expect(available.steps[0].target?.dataTour).toBe('setup-education-catalog-overview');
        expect(available.steps.flatMap((step) => step.target ? [step.target.dataTour] : [])).toEqual([
            'setup-education-catalog-overview',
            'setup-education-catalog-filters',
            'setup-education-catalog-actions',
        ]);
    });

    it('explains disabled access without implying permission', () => {
        const guide = resolveEducationCatalogIndexGuide({
            category: 'strands', entryCount: 0, enabled: false,
            previewing: false, importBusy: false, modalOpen: false,
        });
        expect(guide.steps[0].text).toContain('disabled or unavailable');
        expect(guide.steps[0].text.toLowerCase()).toContain('server authorization');
        expect(guide.steps[0].target).toBeUndefined();
    });

    it.each([
        ['preview', { previewing: true, importBusy: false, modalOpen: false }],
        ['import task', { previewing: false, importBusy: true, modalOpen: false }],
        ['modal', { previewing: false, importBusy: false, modalOpen: true }],
    ] as const)('keeps the catalog guide text-only during a %s', (_state, state) => {
        const guide = resolveEducationCatalogIndexGuide({
            category: 'schools', entryCount: 3, enabled: true, ...state,
        });
        expect(guide.steps[0].text).toMatch(/close|finish/i);
        expect(guide.steps.flatMap((step) => step.target ? [step.target.dataTour] : [])).toEqual([]);
    });

    it('blocks changed editors and explains untouched forms without saving', () => {
        const untouched = resolveEducationCatalogFormGuide({ category: 'previous_courses', editing: false, changed: false, enabled: true });
        const changed = resolveEducationCatalogFormGuide({ category: 'previous_courses', editing: true, changed: true, enabled: true });
        expect(untouched.steps[0].text).toContain('untouched');
        expect(untouched.steps[0].text).toContain('does not save');
        expect(changed.steps[0].text).toContain('unsaved or unresolved changes');
        expect(changed.steps[0].text).toContain('does not save');
        expect(changed.steps[0].target).toBeUndefined();
    });

    it('keeps imported values and rows out of targets and separates preview from committed data', () => {
        const guide = resolveEducationCatalogIndexGuide({
            category: 'schools', entryCount: 3, enabled: true,
            previewing: false, importBusy: false, modalOpen: false,
        });
        expect(guide.steps[2].text).toContain('imports or commits');
        expect(guide.steps[2].text).toContain('not committed data');
        const targets = guide.steps.flatMap((step) => step.target ? [step.target.dataTour] : []);
        expect(targets).toEqual([
            'setup-education-catalog-overview',
            'setup-education-catalog-filters',
            'setup-education-catalog-actions',
        ]);
        expect(targets.some((target) => /row|import|value|preview/i.test(target))).toBe(false);
    });
});

