import type { TourDefinition, TourStep } from '../types';

export type SetupTestInstrumentGuideContext = {
    readonly page: 'index' | 'create' | 'edit' | 'show';
    readonly instruments?: readonly { readonly status?: string }[];
    readonly pageState?: string;
    readonly hasDraft?: boolean;
    readonly hasApprovedVersion?: boolean;
    readonly dirty?: boolean;
    readonly locked?: boolean;
};

export function buildSetupTestInstrumentsGuide(context: SetupTestInstrumentGuideContext): TourDefinition {
    let title: string;
    let titleFil: string;
    let text: string;
    let textFil: string;
    let targets: [string | null, string | null, string | null];

    switch (context.page) {
        case 'index': {
            title = 'Test Setup Catalog Guide';
            titleFil = 'Kamusta! Test Setup Catalog';
            const instruments = context.instruments ?? [];
            text = instruments.length === 0 || context.pageState === 'empty_scope'
                ? 'No test setup profiles are available in this list. This catalog is separate from the aptitude-area setup pages.'
                : `${instruments.length} test setup ${instruments.length === 1 ? 'profile is' : 'profiles are'} available. Use this catalog to review profile lifecycle status and open a profile; profile definitions are not shown in this guide.`;
            textFil = instruments.length === 0 || context.pageState === 'empty_scope'
                ? 'Kamusta! Kuya Xiam here. Wala pang test setup profiles sa listahang ito. Hiwalay ito sa aptitude-area setup.'
                : `Kamusta! Kuya Xiam here. May ${instruments.length} test setup profiles sa catalog. Dito makikita ang lifecycle status ng bawat profile.`;
            targets = [
                'setup-test-instruments-header',
                'setup-test-instruments-catalog',
                'setup-test-instruments-actions',
            ];
            break;
        }
        case 'create': {
            title = 'Create Test Setup Guide';
            titleFil = 'Kamusta! Bagong Test Setup Draft';
            text = context.dirty
                ? 'This new profile form has unsaved changes. Read the visible form at your own pace; replay this guide after leaving the form clean.'
                : 'This page starts a draft Test Setup profile. You can replay this guide while the form is untouched; creating or saving a profile is your action, not part of the guide.';
            textFil = context.dirty
                ? 'Kamusta! Kuya Xiam here. May unsaved changes pa sa form—tapusin muna bago i-replay ulit.'
                : 'Kamusta! Kuya Xiam here. Dito nagsisimula ng bagong Test Setup draft habang clean pa ang form.';
            targets = context.dirty
                ? [null, null, null]
                : [
                    'setup-test-instruments-form-header',
                    'setup-test-instruments-nav',
                    'setup-test-instruments-profile',
                ];
            break;
        }
        case 'edit': {
            title = 'Edit Test Setup Guide';
            titleFil = 'Kamusta! I-edit ang Test Setup Draft';
            text = context.locked
                ? 'This version is locked and cannot be changed here. Review its lifecycle status; this guide does not alter the version.'
                : context.dirty
                  ? 'This draft form has unsaved changes. Read the visible form at your own pace; replay this guide after leaving the form clean.'
                  : 'This page edits a draft version; approved versions remain unchanged. You can replay this guide before making edits. Saving changes is your action, not part of the guide.';
            textFil = context.locked
                ? 'Kamusta! Kuya Xiam here. Naka-lock ang version na ito kaya hindi na mababago rito.'
                : context.dirty
                  ? 'Kamusta! Kuya Xiam here. May unsaved edits sa draft form—tapusin muna bago mag-replay.'
                  : 'Kamusta! Kuya Xiam here. Draft version ang ine-edit dito; nananatiling unchanged ang approved versions.';
            targets = context.locked || context.dirty
                ? [null, null, null]
                : [
                    'setup-test-instruments-form-header',
                    'setup-test-instruments-nav',
                    'setup-test-instruments-profile',
                ];
            break;
        }
        case 'show': {
            title = 'Test Setup Details Guide';
            titleFil = 'Kamusta! Test Setup Details';
            text = context.hasDraft
                ? 'A draft version is available. Review the version lifecycle and use the page controls only when you are ready; this guide will not edit or approve a version.'
                : context.hasApprovedVersion
                  ? 'An approved version is available for read-only review. Starting a successor draft or changing lifecycle status is separate from this guide.'
                  : 'This profile has no draft or approved version available to review. This guide does not create or change a version.';
            textFil = context.hasDraft
                ? 'Kamusta! Kuya Xiam here. May available draft version dito—i-review ang lifecycle state bago mag-edit o mag-approve.'
                : context.hasApprovedVersion
                  ? 'Kamusta! Kuya Xiam here. Read-only approved version ito; hiwalay ang pagbukas ng successor draft.'
                  : 'Kamusta! Kuya Xiam here. Wala pang draft o approved version para sa profile na ito.';
            targets = [
                'setup-test-instruments-show-header',
                'setup-test-instruments-viewing',
                'setup-test-instruments-actions',
            ];
            break;
        }
    }

    const steps: TourStep[] = [
        {
            id: 'overview',
            phase: 'overview',
            title,
            titleFil,
            text,
            textFil,
            emotion: 'hi',
            target: targets[0] ? { dataTour: targets[0] } : null,
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'structure' } },
        },
        {
            id: 'structure',
            phase: 'workflow',
            title: context.page === 'index' ? 'Browse lifecycle status' : context.page === 'show' ? 'Inspect active version status' : 'Navigate setup sections',
            titleFil: context.page === 'index' ? 'I-review ang catalog list' : context.page === 'show' ? 'I-check ang current version status' : 'Gamitin ang setup section tabs',
            text: context.page === 'index'
                ? 'Review each profile card or table row for draft, approved, and review status before opening its details workspace.'
                : context.page === 'show'
                  ? 'Check the viewing bar to confirm which revision is shown and whether a draft or approved snapshot is active.'
                  : 'Use the section tabs and profile identity card to organize form details step by step before saving.',
            textFil: context.page === 'index'
                ? 'Tingnan dito sa listahan kung draft o approved na ang profile bago buksan ang details workspace.'
                : context.page === 'show'
                  ? 'I-check ang status banner dito para makita kung aling revision ang naka-display at kung active na ito.'
                  : 'Gamitin ang section navigation at profile card dito para maayos na ma-configure ang draft bago mag-save.',
            emotion: 'talking-presenting',
            target: targets[1] ? { dataTour: targets[1] } : null,
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'safe-use' } },
        },
        {
            id: 'safe-use',
            phase: 'guidance',
            title: 'Keep profile material protected',
            titleFil: 'Panatilihing protected ang test definitions',
            text: 'Test definitions can include protected assessment material. This guide never reproduces protected details or performs lifecycle saves on its own.',
            textFil: 'Pwedeng maglaman ng protected assessment materials ang setup profiles; guide lang ito at hindi nagbabasa ng items o nagse-save para sa iyo.',
            emotion: 'thinking',
            target: targets[2] ? { dataTour: targets[2] } : null,
            advance: { kind: 'next', destination: { kind: 'complete' } },
        },
    ];

    return {
        id: `page:Setup/TestInstruments/${context.page === 'index' ? 'Index' : context.page === 'create' ? 'Create' : context.page === 'edit' ? 'Edit' : 'Show'}`,
        revision: 2,
        title,
        domain: 'setup',
        persona: 'staff-copilot',
        start: 'overview',
        allowAskAi: false,
        steps,
    };
}
