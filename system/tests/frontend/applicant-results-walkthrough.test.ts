import { expect, it } from 'vitest';
import { resolvePageGuide } from '../../resources/js/lib/walkthrough/page-guides';
import { resolveTour } from '../../resources/js/lib/walkthrough/resolver';

it.each([
    ['unlocked', true, 'displayed PDF download control'],
    ['unlocked', false, 'does not currently offer a PDF download'],
    ['held_f2f', true, 'View Release Day appointment'],
    ['preparing_pdf', true, 'official result PDF is now being prepared'],
    ['unavailable', true, 'Contact Guidance'],
    ['not_ready', true, 'have not been released'],
    ['denied', true, 'No applicant examination record'],
])('uses visible Results instructions for %s with PDF flag %s', (pageState, canDownload, instruction) => {
    const definition = resolvePageGuide('Applicant/Results', '/applicant/results', {
        page_state: pageState,
        can_download_pdf: canDownload,
    })!;
    const resolved = resolveTour(definition, {});
    const fullText = resolved.steps.map((s) => s.text).join(' ');
    expect(fullText).toContain(instruction);
    expect(resolved.steps.every((s) => Boolean(s.titleFil && s.textFil))).toBe(true);
    if (pageState !== 'unlocked') expect(fullText).not.toContain('displayed PDF download control');
});

it('does not point at a result when the projected state is unknown', () => {
    const definition = resolvePageGuide('Applicant/Results', '/applicant/results', {
        page_state: 'unknown', can_download_pdf: true,
    })!;
    const step = resolveTour(definition, {}).steps[0];
    expect(step.target).toBeNull();
    expect(step.text).not.toMatch(/download|released/i);
});
