// @vitest-environment jsdom
import { expect, it } from 'vitest';
import { resolvePageGuide } from '../../resources/js/lib/walkthrough/page-guides';

it('resolves report guidance with scoped spotlight targets and bilingual copy', () => {
    const guide = resolvePageGuide('Reports/Index', '/reports', {
        filters: { cycle_id: 'synthetic-cycle', program_code: 'SYNTHETIC' },
        report: { rows: [{ applicant_name: 'Synthetic Person', score: 99 }] },
    });
    const copy = guide?.steps.map((step) => `${step.title} ${step.text}`).join(' ') ?? '';

    expect(guide?.id).toBe('page:Reports/Index');
    expect(guide?.title).toBe('Reports Guide');
    expect(guide?.steps.length).toBeGreaterThanOrEqual(3);
    expect(guide?.steps.every((step) => Boolean(step.target?.dataTour))).toBe(true);
    expect(guide?.steps.every((step) => Boolean(step.titleFil && step.textFil))).toBe(true);
    expect(copy).toMatch(/reports and filters available to your account/i);
    expect(copy).toMatch(/aggregates remain within authorized scope/i);
    expect(copy).not.toContain('Synthetic Person');
});
