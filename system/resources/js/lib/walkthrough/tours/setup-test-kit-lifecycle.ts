import type { TourDefinition, TourStep } from '../types';

export type TestKitLifecyclePage = 'create' | 'show' | 'test-setup';

export interface TestKitLifecycleContext {
    readonly version?: number | string;
    readonly kitCode?: string;
}

const pageDetails: Record<
    TestKitLifecyclePage,
    {
        id: string;
        title: string;
        titleFil: string;
        text: (context: TestKitLifecycleContext) => string;
        textFil: (context: TestKitLifecycleContext) => string;
        targets: readonly [string, string, string];
        step2Title: string;
        step2TitleFil: string;
        step2Text: string;
        step2TextFil: string;
    }
> = {
    create: {
        id: 'Create',
        title: 'Create Test Kit Guide',
        titleFil: 'Kamusta! Gumawa ng Test Kit',
        text: () => 'This page starts a Test Kit record. Review the kit identity and the visible validation before saving; this guide does not create, activate, or version a kit.',
        textFil: () => 'Kamusta! Kuya Xiam here. Dito nagsisimula ng bagong Test Kit record; guide lang ito at hindi agad nagki-create o nag-a-activate.',
        targets: ['setup-test-kit-header', 'setup-test-kit-create-fields', 'setup-test-kit-create-actions'],
        step2Title: 'Enter kit code and display name',
        step2TitleFil: 'Ilagay ang kit code at name',
        step2Text: 'Provide a unique uppercase kit code and descriptive name. Components and version locking happen later inside the kit workspace.',
        step2TextFil: 'Ilagay ang unique uppercase code at malinaw na pangalan ng Test Kit. Sa susunod na workspace pa ise-set ang exact components.',
    },
    show: {
        id: 'Show',
        title: 'Test Kit Details Guide',
        titleFil: 'Kamusta! Test Kit Details',
        text: (context) => {
            const subject = context.kitCode ? `Test Kit ${context.kitCode}` : 'This Test Kit';
            const version = context.version === undefined ? '' : ` Version ${context.version} is shown in the page lifecycle.`;
            return `${subject} groups assessment materials and versioned setup.${version} Reviewing this page does not activate a kit or authorize a test session.`;
        },
        textFil: (context) => {
            const subject = context.kitCode ? `Test Kit ${context.kitCode}` : 'Test Kit na ito';
            return `Kamusta! Kuya Xiam here. Pinagsasama sa ${subject} ang versioned exam materials. Hindi nito automatic na ina-activate ang session.`;
        },
        targets: ['setup-test-kit-header', 'setup-test-kit-readiness', 'setup-test-kit-actions'],
        step2Title: 'Check readiness and lifecycle controls',
        step2TitleFil: 'I-check ang readiness status ng kit',
        step2Text: 'Inspect applicable readiness checks across instrument, booklet, norm, and OMR components before preparing or locking a version.',
        step2TextFil: 'I-review dito ang readiness checklist para sa instrument, booklet, norms, at OMR bago mag-prepare o mag-lock ng version.',
    },
    'test-setup': {
        id: 'TestSetup',
        title: 'Test Setup Guide',
        titleFil: 'Kamusta! Test Setup Configuration',
        text: (context) => {
            const version = context.version === undefined ? '' : ` The selected setup version is ${context.version}.`;
            return `This page configures the exact Test Setup associated with a kit.${version} Instrument, norm, and paper relationships are version-specific. Save and Lock are separate lifecycle actions; this guide does not change or approve a setup.`;
        },
        textFil: () => 'Kamusta! Kuya Xiam here. Dito kino-configure ang exact Test Setup para sa kit version. Hiwalay ang Save at Lock actions.',
        targets: ['setup-test-kit-header', 'setup-test-kit-sections', 'setup-test-kit-definition'],
        step2Title: 'Navigate setup definition sections',
        step2TitleFil: 'Mag-switch sa setup sections at definition type',
        step2Text: 'Switch between subtest sections and aptitude brackets using the section bar, and confirm whether scoring uses raw items or external final ranks.',
        step2TextFil: 'Gamitin ang navigation tabs at definition selector dito para ayusin ang setup rules bago mag-save.',
    },
};

export function setupTestKitLifecycleTour(
    page: TestKitLifecyclePage,
    context: TestKitLifecycleContext = {},
): TourDefinition {
    const details = pageDetails[page];
    const steps: TourStep[] = [
        {
            id: 'overview',
            phase: 'overview',
            title: details.title,
            titleFil: details.titleFil,
            text: details.text(context),
            textFil: details.textFil(context),
            emotion: 'thinking',
            target: { dataTour: details.targets[0] },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'configure-kit' } },
        },
        {
            id: 'configure-kit',
            phase: 'workflow',
            title: details.step2Title,
            titleFil: details.step2TitleFil,
            text: details.step2Text,
            textFil: details.step2TextFil,
            emotion: 'talking-presenting',
            target: { dataTour: details.targets[1] },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'protected-materials' } },
        },
        {
            id: 'protected-materials',
            phase: 'guidance',
            title: 'Keep assessment material protected',
            titleFil: 'Panatilihing protektado ang assessment items',
            text: 'Test definitions, item content, and scoring details are not repeated or highlighted here. Follow the page lifecycle and current capability checks; replay does not create, edit, lock, approve, or activate anything.',
            textFil: 'Hindi binabasa o inilalantad dito ang exact items at scoring details; guide lang ito at hindi nagla-lock o nag-a-activate mag-isa.',
            emotion: 'thinking',
            target: { dataTour: details.targets[2] },
            advance: { kind: 'next', destination: { kind: 'complete' } },
        },
    ];

    return {
        id: `page:Setup/TestKits/${details.id}`,
        revision: 2,
        title: details.title,
        domain: 'setup',
        persona: 'staff-copilot',
        start: 'overview',
        allowAskAi: false,
        steps,
    };
}
