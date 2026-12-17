import { describe, expect, it } from 'vitest';
import { buildStaffOperationsTour } from '../../resources/js/lib/walkthrough/tours/staff-operations-dashboard';

describe('staff operations dashboard guide', () => {
    it('describes visible dashboard sections with at least 3 spotlighted steps and bilingual copy', () => {
        const tour = buildStaffOperationsTour({ staffName: 'Sam', hasGuidance: true } as never);
        const copy = tour.steps.map((step) => `${step.title} ${step.text}`).join(' ');

        expect(copy).toContain('available to Sam');
        expect(copy).not.toMatch(/real.?time|automatically|without delays|authorized office|all 7/i);
        expect(tour.steps.length).toBeGreaterThanOrEqual(3);
        expect(tour.steps.every((step) => Boolean(step.target?.dataTour))).toBe(true);
        expect(tour.steps.every((step) => Boolean(step.titleFil && step.textFil))).toBe(true);
        expect(tour.steps[1].target?.dataTour).toBe('operations-guidance-focus');
    });

    it('uses an account-neutral fallback when staff identity is unavailable', () => {
        const copy = buildStaffOperationsTour().steps[0].text;

        expect(copy).toContain('your account');
        expect(copy).not.toContain('undefined');
    });
});
