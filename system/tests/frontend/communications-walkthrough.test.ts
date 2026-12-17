// @vitest-environment jsdom
import { afterEach, expect, it } from 'vitest';
import { WalkthroughCoordinator } from '../../resources/js/lib/walkthrough/coordinator';
import { getPageGuideCoverage, resolvePageGuide } from '../../resources/js/lib/walkthrough/page-guides';

const scope = { accountId: 'communications-guide-actor', institutionId: 'institution-one', workspaceId: null, surface: 'staff' as const, key: 'communications-guide-scope' };
afterEach(() => localStorage.clear());

it.each([
    ['Knowledge/Index', '/communications/faqs', '/communications/policies/internal'],
    ['Knowledge/Create', '/communications/faqs/create', '/communications/policies/internal/create'],
    ['Knowledge/Show', '/communications/faqs/42', '/communications/policies/internal/42'],
])('keeps internal exploration independent from FAQ completion on %s', (component, faqUrl, internalUrl) => {
    const faqCoverage = getPageGuideCoverage(component, faqUrl)!;
    const internalCoverage = getPageGuideCoverage(component, internalUrl)!;
    const faq = resolvePageGuide(component, faqUrl, { workspace: 'faqs' })!;
    const internal = resolvePageGuide(component, internalUrl, { workspace: 'internal' })!;
    const faqKey = faqCoverage.progressKey ?? `page:${faqCoverage.componentName}`;
    const internalKey = internalCoverage.progressKey ?? `page:${internalCoverage.componentName}`;
    const coordinator = new WalkthroughCoordinator({ storage: localStorage });
    coordinator.configure({ scope, records: [], persistenceAvailable: false });
    coordinator.setCurrentPage(faqKey, faq.revision);
    coordinator.beginAutomatic(faqKey, faq.revision, faq.id);
    coordinator.finish(faq.id, 'completed', 'continue-work');
    coordinator.setCurrentPage(internalKey, internal.revision);
    expect(coordinator.canAutomaticallyStart(internalKey, internal.revision)).toBe(true);
    const started = coordinator.beginAutomatic(internalKey, internal.revision, internal.id);
    expect(started).toMatchObject({ pageKey: internalKey, cursor: null, kind: 'automatic' });
    coordinator.finish(internal.id, 'completed', 'continue-work');
    coordinator.setCurrentPage(faqKey, faq.revision);
    expect(coordinator.canAutomaticallyStart(faqKey, faq.revision)).toBe(false);
    expect(coordinator.beginManual(faqKey, faq.revision, faq.id)?.kind).toBe('manual-replay');
});

it('does not direct a denied actor to restricted content targets', () => {
    const definition = resolvePageGuide('Knowledge/Index', '/communications/policies/internal', { page_state: 'denied' })!;
    expect(definition.steps.every(step => step.target === undefined)).toBe(true);
    expect(definition.steps[0].advance).toEqual({ kind: 'next', destination: { kind: 'complete' } });
});

it.each([
    [{}, 'Find a conversation', ['messages-title', 'messages-filter-form', 'messages-inbox-list']],
    [{ selected_message: {}, list_mode: true }, 'Find a conversation', ['messages-title', 'messages-filter-form', 'messages-inbox-list']],
    [{ selected_message: {} }, 'Check who can read your reply', ['messages-thread-header', 'messages-conversation']],
    [{ start_requested: true }, 'Start a conversation', ['messages-inbox-pane', 'messages-conversation']],
])('limits staff Messages guidance to the active surface (%j)', (props, title, targets) => {
    const guide = resolvePageGuide('Admission/Inquiries/Index', '/communications/messages', props)!;
    expect(guide.steps.length).toBeGreaterThanOrEqual(3);
    expect(guide.steps[1]?.title).toBe(title);
    expect(guide.steps.every((step) => Boolean(step.titleFil && step.textFil))).toBe(true);
    expect(guide.steps.flatMap((step) => [step.target?.dataTour].filter(Boolean))).toEqual(targets);
});
