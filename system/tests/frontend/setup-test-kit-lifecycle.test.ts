import { describe, expect, it } from 'vitest';
import { setupTestKitLifecycleTour } from '../../resources/js/lib/walkthrough/tours/setup-test-kit-lifecycle';

describe('Setup Test Kit lifecycle guides', () => {
    it.each([
        ['create', 'page:Setup/TestKits/Create', {}, /does not create, activate, or version a kit/i],
        ['show', 'page:Setup/TestKits/Show', { kitCode: 'SYN-KIT', version: 4 }, /Test Kit SYN-KIT.*Version 4/i],
        ['test-setup', 'page:Setup/TestKits/TestSetup', { version: 2 }, /exact Test Setup.*version is 2/i],
    ] as const)('gives %s lifecycle guidance with safe container spotlights without exposing test content', (page, id, context, copy) => {
        const guide = setupTestKitLifecycleTour(page, context);
        const text = guide.steps.map((step) => `${step.title} ${step.text}`).join(' ');

        expect(guide.id).toBe(id);
        expect(guide.steps.map((step) => step.id)).toEqual(['overview', 'configure-kit', 'protected-materials']);
        expect(guide.steps.flatMap((step) => step.target ? [step.target.dataTour] : [])).toHaveLength(3);
        expect(text).toMatch(copy);
        expect(text).toMatch(/does not (create|activate|change|approve)/i);
        expect(text).not.toMatch(/answer key|correct answer|applicant score/i);
        expect(guide.steps.every((step) => Boolean(step.titleFil) && Boolean(step.textFil))).toBe(true);
    });
});
