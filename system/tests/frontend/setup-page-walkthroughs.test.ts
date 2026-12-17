// @vitest-environment jsdom
import { afterEach, describe, expect, it } from 'vitest';
import { WalkthroughCoordinator } from '../../resources/js/lib/walkthrough/coordinator';
import { resolveSetupApplicationSuggestionsGuide } from '../../resources/js/lib/walkthrough/tours/setup-application-suggestions';
import { resolveSetupIntakeFieldsGuide } from '../../resources/js/lib/walkthrough/tours/setup-intake-fields';
import { resolveSetupQuotasGuide } from '../../resources/js/lib/walkthrough/tours/setup-quotas';
import { resolveSetupRequirementCreateGuide } from '../../resources/js/lib/walkthrough/tours/setup-requirement-create';
import { resolveSetupRequirementEditGuide } from '../../resources/js/lib/walkthrough/tours/setup-requirement-edit';
import { resolveSetupRequirementsIndexGuide } from '../../resources/js/lib/walkthrough/tours/setup-requirements-index';

const scope = { accountId: 'setup-guide-actor', institutionId: 'institution-one', workspaceId: null, surface: 'staff' as const, key: 'setup-guides' };
afterEach(() => localStorage.clear());

const guideCases = [
    ['requirements index', () => resolveSetupRequirementsIndexGuide({ pageState: 'empty', requirementCount: 0, hasFilters: false }), 'page:Setup/Requirements/Index', 'separate from the application form-field policy'],
    ['requirements create', () => resolveSetupRequirementCreateGuide({ trackCount: 2, kindCount: 3 }), 'page:Setup/Requirements/Create', 'This separate page creates one checklist definition'],
    ['requirements edit', () => resolveSetupRequirementEditGuide({ isActive: false, isMandatory: true, version: 4 }), 'page:Setup/Requirements/Edit', 'currently inactive, mandatory, and at version 4'],
    ['intake fields', () => resolveSetupIntakeFieldsGuide({ cycleCount: 0, selectedCycle: false, fieldCount: 9, mandatoryFloorCount: 5 }), 'page:Setup/IntakeFields', 'No academic cycles are available'],
    ['application suggestions', () => resolveSetupApplicationSuggestionsGuide({ enabledCatalogs: true, selectedCategory: 'schools', listCounts: { schools: 2, shs: 1, programs: 3, cultural_groups: 4 } }), 'page:Setup/ApplicationSuggestions', '10 entries are represented across the lists'],
    ['quotas', () => resolveSetupQuotasGuide({ hasCycle: true, programCount: 8, writableCount: 2, configuredCount: 5, overCapacityCount: 1 }), 'page:Setup/Quotas', '8 programs match the current search and status filter'],
] as const;

describe('Setup page-family walkthroughs', () => {
    it.each(guideCases)('provides distinct, page-accurate guidance for %s', (_name, resolve, key, expectedText) => {
        const guide = resolve();
        expect(guide.id).toBe(key);
        expect(guide.steps.map((step) => step.id)).toEqual(['overview', expect.any(String), expect.any(String)]);
        expect(guide.steps[0].text).toContain(expectedText);
        expect(guide.allowAskAi).toBe(false);
        expect(guide.steps.flatMap((step) => step.target ? [step.target.dataTour] : [])).not.toContain(undefined);
    });

    it('describes active and filtered states without changing their owners', () => {
        const index = resolveSetupRequirementsIndexGuide({ pageState: 'ready', requirementCount: 7, hasFilters: true });
        const intake = resolveSetupIntakeFieldsGuide({ cycleCount: 3, selectedCycle: true, fieldCount: 12, mandatoryFloorCount: 5 });
        const suggestions = resolveSetupApplicationSuggestionsGuide({ enabledCatalogs: false, selectedCategory: 'schools', listCounts: {} });
        const quotas = resolveSetupQuotasGuide({ hasCycle: false, programCount: 0, writableCount: 0, configuredCount: 0, overCapacityCount: 0 });
        expect(index.steps[0].text).toContain('7 document requirements');
        expect(index.steps[1].text).toContain('Filters are active');
        expect(intake.steps[0].text).toContain('selected academic cycle');
        expect(intake.steps[1].text).toContain('5 code-protected mandatory floor fields');
        expect(suggestions.steps[1].text).toContain('The Schools list is editable here');
        expect(quotas.steps[0].text).toContain('Select an authorized cycle to view its capacity and commitments');
    });

    it.each(guideCases)('allows a manual replay after completion for %s', (_name, resolve, key) => {
        const guide = resolve();
        const coordinator = new WalkthroughCoordinator({ storage: localStorage });
        coordinator.configure({ scope, records: [], persistenceAvailable: false });
        coordinator.setCurrentPage(key, guide.revision);
        expect(coordinator.beginAutomatic(key, guide.revision, guide.id)?.kind).toBe('automatic');
        coordinator.finish(guide.id, 'completed', 'continue-work');
        expect(coordinator.canAutomaticallyStart(key, guide.revision)).toBe(false);
        expect(coordinator.beginManual(key, guide.revision)?.kind).toBe('manual-replay');
    });
});
it('targets only page landmarks outside editable forms', () => {
    const allowedTargets: Record<string, true> = {
        'setup-requirements-index-overview': true,
        'setup-requirements-index-filters': true,
        'setup-requirements-index-actions': true,
        'setup-requirement-create-overview': true,
        'setup-requirement-form-details': true,
        'setup-requirement-form-preview': true,
        'setup-requirement-edit-overview': true,
        'setup-intake-fields-overview': true,
        'setup-intake-fields-policy': true,
        'setup-intake-fields-delegation': true,
        'setup-application-suggestions-overview': true,
        'setup-application-suggestions-list-select': true,
        'setup-application-suggestions-actions': true,
        'setup-quotas-overview': true,
        'setup-quotas-projections': true,
        'setup-quotas-toolbar': true,
        'setup-quotas-navigation': true,
    };
    const targets = guideCases.flatMap(([, resolve]) => resolve().steps.flatMap((step) => step.target ? [step.target.dataTour] : []));
    expect(targets.every((target) => allowedTargets[target] === true)).toBe(true);
});
