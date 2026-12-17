import { describe, expect, it } from 'vitest';
import { resolveProgramCatalogGuide } from '../../resources/js/lib/walkthrough/tours/program-catalog';

const headingTarget = 'program-catalog-heading';

describe('program catalog walkthrough', () => {
    it('replays the catalog with safe non-row structural targets across steps', () => {
        const guide = resolveProgramCatalogGuide({ programs: [] });

        expect(guide.id).toBe('page:Setup/Programs');
        expect(guide.title).toBe('Program Catalog Guide');
        expect(guide.steps.filter((step) => step.target).map((step) => step.target?.dataTour)).toEqual([
            headingTarget,
            'program-catalog-create-form',
            'program-catalog-actions',
        ]);
    });

    it('describes empty, populated, active, and inactive catalog states without targeting rows', () => {
        const cases = [
            { programs: [], expected: 'No programs are currently listed' },
            { programs: [{ is_active: true }], expected: '1 program is listed, including 1 active and 0 inactive' },
            { programs: [{ is_active: true }, { is_active: false }], expected: '2 programs are listed, including 1 active and 1 inactive' },
        ];

        for (const { programs, expected } of cases) {
            const guide = resolveProgramCatalogGuide({ programs });
            const text = guide.steps.map((step) => step.text).join(' ');

            expect(text).toContain(expected);
            expect(guide.steps.every((step) => !step.target?.dataTour?.includes('row'))).toBe(true);
            expect(guide.steps.every((step) => Boolean(step.titleFil) && Boolean(step.textFil))).toBe(true);
        }
    });

    it('separates catalog editing from Program Hub and never invokes actions', () => {
        const guide = resolveProgramCatalogGuide({ programs: [{ is_active: true }] });
        const text = guide.steps.map((step) => step.text).join(' ');

        expect(text).toContain('Program Hub');
        expect(text).toContain('Edit changes its name or department');
        expect(text).toContain('does not change quotas or governance');
        expect(guide.steps.every((step) => step.advance.kind === 'next')).toBe(true);
    });
});
