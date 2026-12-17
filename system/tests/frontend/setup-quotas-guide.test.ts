import { describe, expect, it } from 'vitest';
import { resolveSetupQuotasGuide } from '../../resources/js/lib/walkthrough/tours/setup-quotas';

describe('setup quotas guide', () => {
    it('keeps missing selected-cycle context text-only for projections', () => {
        const guide = resolveSetupQuotasGuide({
            hasCycle: false,
            programCount: 0,
            writableCount: 0,
            configuredCount: 0,
            overCapacityCount: 0,
        });

        expect(guide.steps[0].text).toContain('No academic year and semester is selected');
        expect(guide.steps[1].text).toContain('There are no program projections');
        expect(guide.steps.some((s) => s.target?.dataTour?.includes('row'))).toBe(false);
        expect(guide.steps[2].text).toContain('there are no quota updates to review');
    });

    it('explains visible selected-cycle projections and keeps capacity distinct from commitments', () => {
        const guide = resolveSetupQuotasGuide({
            hasCycle: true,
            programCount: 3,
            writableCount: 1,
            configuredCount: 2,
            overCapacityCount: 1,
        });
        const text = guide.steps.map((step) => step.text).join(' ');

        expect(guide.steps[0].text).toContain('selected academic year and semester');
        expect(guide.steps[0].text).toContain('3 programs match the current search and status filter');
        expect(text).toContain('Capacity is the configured seat limit');
        expect(text).toContain('commitments are seats already committed and are not the quota itself');
        expect(text).toContain('1 are over capacity');
        expect(text).toContain('1 visible programs currently have server-projected write access');
        expect(guide.steps.map((step) => step.target?.dataTour).filter(Boolean)).toEqual([
            'setup-quotas-projections',
            'setup-quotas-toolbar',
            'setup-quotas-navigation',
        ]);
    });

    it('does not target writable program rows or issue quota updates', () => {
        const guide = resolveSetupQuotasGuide({
            hasCycle: true,
            programCount: 2,
            writableCount: 2,
            configuredCount: 1,
            overCapacityCount: 1,
        });
        const text = guide.steps.map((step) => step.text).join(' ');

        expect(guide.steps.every((step) => !step.target?.dataTour?.includes('row'))).toBe(true);
        expect(text).toContain('this guide does not change quotas, submit updates');
        expect(text).toContain('does not recommend a capacity or make a quota decision');
    });
});
