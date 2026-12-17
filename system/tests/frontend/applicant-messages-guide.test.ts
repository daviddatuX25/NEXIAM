import { expect, it } from 'vitest';
import { resolvePageGuide } from '../../resources/js/lib/walkthrough/page-guides';

it.each([
    [{ groups_available: [] }, 'No messaging channels'],
    [{ groups_available: ['offices'], active_group: 'offices', urls: { create: '/inquiries' }, destinations: [{}] }, 'New inquiry'],
    [{ groups_available: ['offices'], active_group: 'offices', urls: { create: '/inquiries' }, destinations: [] }, 'If the list is empty'],
    [{ groups_available: ['offices'], active_group: 'offices', initial: {} }, 'Back to inquiries'],
    [{ groups_available: ['program_support'], active_group: 'program_support', case_snapshot: {} }, 'Back to conversations'],
])('explains only the actionable messaging state %j', (props, expected) => {
    const guide = resolvePageGuide('Applicant/AdmissionSupport', '/applicant/admission-support', props)!;
    const text = guide.steps.map((step) => step.text).join(' ');
    expect(text).toContain(expected);
    expect(guide.steps.every((step) => Boolean(step.titleFil && step.textFil))).toBe(true);
    if (expected !== 'New inquiry') expect(text).not.toContain('New inquiry');
});
