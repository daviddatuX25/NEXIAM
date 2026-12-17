import { describe, expect, it } from 'vitest';
import { buildYukeeStudioGuide, type YukeeStudioGuideContext } from '../../resources/js/lib/walkthrough/tours/setup-yukee-studio';
import type { TourDefinition } from '../../resources/js/lib/walkthrough/types';

const context = (overrides: Partial<YukeeStudioGuideContext> = {}): YukeeStudioGuideContext => ({
    entityKey: 'yukee-studio',
    safetyKey: 'research-advisory-v1',
    freshness: 'current',
    activeTab: 'overview',
    cycleName: '2026 Intake',
    programCount: 3,
    aptitudeAreaCount: 6,
    ...overrides,
});

const allText = (guide: TourDefinition<YukeeStudioGuideContext>) => guide.steps.map((step) => step.text).join(' ');

const prohibitedClaims = /\b(?:model|research grouping)\s+(?:decides admissions|diagnoses ability|is an admissions decision|replaces approved norms|replaces staff review)/i;

describe('YuKee Studio walkthrough', () => {
    it('follows the overview tab and reports setup counts without implying applicant results', () => {
        const guide = buildYukeeStudioGuide(context());

        expect(guide.id).toBe('page:Setup/AdmissionSupport/YukeeStudio');
        expect(guide.steps[0].text).toContain('3 configured programs');
        expect(guide.steps[0].text).toContain('6 configured aptitude areas');
        expect(guide.steps[0].text).toContain('2026 Intake');
        expect(guide.steps[0].text).toContain('configuration counts, not applicant results');
        expect(allText(guide)).not.toMatch(prohibitedClaims);
    });

    it('describes the selected clusters tab as static research context', () => {
        const guide = buildYukeeStudioGuide(context({ activeTab: 'clusters' }));

        expect(guide.steps[0].title).toBe('Research clusters and centroids');
        expect(guide.steps[0].text).toContain('static research summaries');
        expect(guide.steps[0].text).toContain('do not assess an individual');
        expect(guide.steps[0].text).not.toMatch(prohibitedClaims);
    });

    it('describes program mappings as advisory rather than official eligibility rules', () => {
        const guide = buildYukeeStudioGuide(context({ activeTab: 'alignment' }));

        expect(guide.steps[0].title).toBe('Advisory program alignment');
        expect(guide.steps[0].text).toContain('not an official eligibility rule');
        expect(guide.steps[0].text).not.toMatch(prohibitedClaims);
    });

    it('describes artifact prerequisites without presenting model output as a decision', () => {
        const guide = buildYukeeStudioGuide(context({ activeTab: 'artifact' }));

        expect(guide.steps[0].title).toBe('Model artifact and verification notes');
        expect(guide.steps[0].text).toContain('standby status');
        expect(guide.steps[0].text).toContain('does not show an applicant result');
        expect(guide.steps[0].text).not.toMatch(prohibitedClaims);
    });

    it('targets only safe studio header and navigation landmarks', () => {
        const guide = buildYukeeStudioGuide(context({ activeTab: 'overview' }));
        const targets = guide.steps.flatMap((step) => {
            const target = step.target;
            return target && typeof target !== 'function' ? [target.dataTour] : [];
        });

        expect(targets).toEqual([
            'setup-yukee-studio-heading',
            'setup-yukee-studio-tabs',
            'setup-yukee-studio-badges',
        ]);
        const target = guide.steps[0].target;
        expect(
            target && typeof target !== 'function' ? target : undefined,
        ).toEqual({ dataTour: 'setup-yukee-studio-heading', placement: 'bottom' });
    });

    it('handles missing cycle and singular setup counts accurately', () => {
        const guide = buildYukeeStudioGuide(context({ cycleName: null, programCount: 1, aptitudeAreaCount: 1 }));

        expect(guide.steps[0].text).toContain('No active cycle is available');
        expect(guide.steps[0].text).toContain('1 configured program');
        expect(guide.steps[0].text).toContain('1 configured aptitude area');
    });
});
