import { describe, expect, it } from 'vitest';
import { resolvePageGuide } from '../../resources/js/lib/walkthrough/page-guides';

const admissionPages = [
    ['Admission/Index', '/admissions'],
    ['Admission/Create', '/admissions/create'],
    ['Admission/Show', '/admissions/attempt-1'],
    ['Admission/Edit', '/admissions/attempt-1/edit'],
] as const;

function guideFor(component: string, url: string, page_state: string) {
    const guide = resolvePageGuide(component, url, { page_state });
    expect(guide).toBeDefined();
    expect(guide!.id).toBe(`page:${component}`);
    expect(guide!.start).toBe(guide!.steps[0]?.id);
    expect(guide!.steps[0]?.id).toBe('overview');
    return guide!;
}

describe('Admission page walkthroughs', () => {
    it.each(admissionPages)('%s uses distinct, state-accurate copy', (component, url) => {
        const denied = guideFor(component, url, 'denied').steps[0].text as string;
        const empty = guideFor(component, url, 'empty').steps[0].text as string;
        const ready = guideFor(component, url, 'ready').steps[0].text as string;

        expect(denied).toMatch(/access is restricted/i);
        expect(empty).toMatch(/no records are currently available/i);
        expect(ready).not.toBe(denied);
        expect(ready).not.toBe(empty);
        expect(ready).toMatch(/permission|server-side authority/i);
    });

    it.each(admissionPages)('%s keeps denied text-only while providing >=3 safe steps when ready', (component, url) => {
        const denied = guideFor(component, url, 'denied');
        expect(denied.steps.every((step) => step.target === undefined)).toBe(true);
        expect(denied.steps[0].advance).toEqual({ kind: 'next', destination: { kind: 'complete' } });

        const ready = guideFor(component, url, 'ready');
        expect(ready.steps.length).toBeGreaterThanOrEqual(3);
        expect(ready.steps.every((step) => Boolean(step.target?.dataTour))).toBe(true);
        expect(ready.steps.every((step) => Boolean(step.titleFil && step.textFil))).toBe(true);
    });
});
