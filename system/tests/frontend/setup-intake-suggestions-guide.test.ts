import { describe, expect, it } from 'vitest';
import { resolveSetupApplicationSuggestionsGuide } from '../../resources/js/lib/walkthrough/tours/setup-application-suggestions';
import { resolveSetupIntakeFieldsGuide } from '../../resources/js/lib/walkthrough/tours/setup-intake-fields';

describe('setup intake field guide', () => {
    it('distinguishes no available cycle from a selected cycle without targeting editable policy controls', () => {
        const empty = resolveSetupIntakeFieldsGuide({ cycleCount: 0, selectedCycle: false, fieldCount: 0, mandatoryFloorCount: 0 });
        expect(empty.steps[0].text).toContain('No academic cycles are available');
        expect(empty.steps[0].target).toBeNull();

        const selected = resolveSetupIntakeFieldsGuide({ cycleCount: 2, selectedCycle: true, fieldCount: 12, mandatoryFloorCount: 5, requirementsCapability: true });
        expect(selected.steps[0].text).toContain('scoped to the selected academic cycle');
        expect(selected.steps.map((s) => s.target?.dataTour).filter(Boolean)).toEqual([
            'setup-intake-fields-overview',
            'setup-intake-fields-policy',
            'setup-intake-fields-delegation',
        ]);
    });

    it('keeps active policy edits text-only and explicitly uncommitted', () => {
        const guide = resolveSetupIntakeFieldsGuide({ cycleCount: 1, selectedCycle: true, fieldCount: 12, mandatoryFloorCount: 5, policyDirty: true });
        expect(guide.steps.every((step) => step.target === null)).toBe(true);
        expect(guide.steps[0].when?.({ cycleCount: 1, selectedCycle: true, fieldCount: 12, mandatoryFloorCount: 5, policyDirty: true })).toBe(false);
        expect(guide.steps[2].text).toContain('does not save');
    });
});

describe('application suggestions guide', () => {
    const counts = { schools: 3, shs: 2, programs: 4, cultural_groups: 1 };
    it('identifies selected retired catalogs without implying a catalog permission grant', () => {
        const retired = resolveSetupApplicationSuggestionsGuide({ enabledCatalogs: true, selectedCategory: 'schools', listCounts: counts });
        expect(retired.steps[1].text).toContain('retained as historical');
        expect(retired.steps[1].text).toContain('does not grant this account access');
        expect(retired.steps.map((step) => step.target?.dataTour).filter(Boolean)).toEqual([
            'setup-application-suggestions-overview',
            'setup-application-suggestions-list-select',
            'setup-application-suggestions-actions',
        ]);
        expect(retired.steps[2].text).toContain('does not choose a file');

        const maintained = resolveSetupApplicationSuggestionsGuide({ enabledCatalogs: true, selectedCategory: 'cultural_groups', listCounts: counts });
        expect(maintained.steps[1].text).toContain('maintained in this list editor');
    });

    it('suppresses targets and opening guidance during staged imports or editing', () => {
        for (const state of [{ importBusy: true }, { editorDirty: true }, { modalOpen: true }]) {
            const context = { enabledCatalogs: false, selectedCategory: 'schools' as const, listCounts: counts, ...state };
            const guide = resolveSetupApplicationSuggestionsGuide(context);
            expect(guide.steps.every((step) => step.target === null)).toBe(true);
            expect(guide.steps[0].when?.(context)).toBe(false);
        }
    });
});
