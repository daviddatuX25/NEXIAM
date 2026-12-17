import type { TourDefinition, TourStep } from '../types';

export type SetupAptitudeGuideContext = {
    readonly areaCount: number;
    readonly configuredCount: number;
    readonly dirty?: boolean;
    readonly saving?: boolean;
};

export type SetupAptitudeScoringGuideContext = {
    readonly areaLabel: string;
    readonly version: number;
    readonly maxItems: number;
    readonly conversionRowCount: number;
    readonly dirty?: boolean;
    readonly saving?: boolean;
    readonly pasteOpen?: boolean;
};

function pendingText(dirty?: boolean, saving?: boolean): string {
    if (saving) {
        return 'A save is in progress. Finish waiting for that request before opening Show Me; guidance does not interrupt or submit it.';
    }
    if (dirty) {
        return 'There are unsaved edits on this page. Finish or discard them before opening Show Me; this guide does not save or discard changes.';
    }
    return '';
}

export function resolveSetupAptitudeGuide(context: SetupAptitudeGuideContext): TourDefinition {
    const configuredCount = Math.min(context.configuredCount, context.areaCount);
    const pending = Boolean(context.dirty || context.saving);
    const catalogSummary = context.areaCount === 0
        ? 'No aptitude areas are currently listed. The catalog is where staff maintain aptitude constructs; an empty catalog does not imply that setup access is granted.'
        : `The catalog currently lists ${context.areaCount} aptitude area${context.areaCount === 1 ? '' : 's'}, ${configuredCount} with a conversion table and ${context.areaCount - configuredCount} without one. Each area can have its own instrument profile and versioned scoring setup.`;
    const steps: TourStep[] = [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Aptitude areas catalog',
            titleFil: 'Kamusta! Aptitude Areas Catalog',
            text: `${pendingText(context.dirty, context.saving)}${pending ? ' ' : ''}${catalogSummary}`,
            textFil: pending
                ? 'Kamusta! Kuya Xiam here. May naka-pending na edit o save ngayon—tapusin muna bago ituloy.'
                : `Kamusta! Kuya Xiam here. May ${context.areaCount} aptitude areas sa catalog ngayon (${configuredCount} may conversion table). Guide lang ito at hindi nagbibigay ng access mag-isa.`,
            emotion: pending ? 'thinking' : 'hi',
            ...(!pending ? { target: { dataTour: 'setup-aptitude-heading' } } : {}),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'add-area' } },
        },
        {
            id: 'add-area',
            phase: 'workflow',
            title: 'Register an aptitude area',
            titleFil: 'Magdagdag ng bagong aptitude area',
            text: 'Use the inline form to define a code, display name, and version number for a new construct before opening its conversion table setup.',
            textFil: 'Gamitin ang form na ito para mag-register ng code, name, at version number ng aptitude construct bago i-configure ang conversion table.',
            emotion: 'talking-presenting',
            ...(!pending ? { target: { dataTour: 'setup-aptitude-create-form' } } : {}),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'catalog-context' } },
        },
        {
            id: 'catalog-context',
            phase: 'concept',
            title: 'Areas and scoring setup',
            titleFil: 'Areas list at scoring configuration',
            text: 'Aptitude areas describe constructs maintained for assessment setup. A scoring link opens that area’s conversion-table configuration; it does not create an approved norm package or decide an applicant outcome. Follow institutional policy and the page’s authorization and validation feedback for all changes.',
            textFil: 'I-check dito sa table ang status ng bawat construct at buksan ang Scoring setup nito. Tandaan na iba pa rin ang approved norm packages at test instruments.',
            emotion: 'thinking',
            ...(!pending ? { target: { dataTour: 'setup-aptitude-table' } } : {}),
            advance: { kind: 'next', destination: { kind: 'complete' } },
        },
    ];

    return {
        id: 'page:Setup/Aptitude',
        revision: 2,
        title: 'Aptitude Areas Setup Guide',
        domain: 'setup',
        persona: 'staff-copilot',
        start: 'overview',
        allowAskAi: false,
        steps,
    };
}

export function resolveSetupAptitudeScoringGuide(context: SetupAptitudeScoringGuideContext): TourDefinition {
    const pending = Boolean(context.dirty || context.saving || context.pasteOpen);
    const tableState = context.conversionRowCount === 0
        ? `No conversion rows are currently present for ${context.areaLabel} v${context.version}.`
        : `${context.conversionRowCount} conversion row${context.conversionRowCount === 1 ? '' : 's'} currently cover a maximum raw score of ${context.maxItems} for ${context.areaLabel} v${context.version}.`;
    const pendingMessage = context.saving
        ? 'A scoring save is in progress. Wait for it to finish before opening Show Me.'
        : context.dirty || context.pasteOpen
          ? 'This page has an active draft or paste workflow. Finish or discard that work before opening Show Me.'
          : '';
    const steps: TourStep[] = [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Conversion-table setup',
            titleFil: 'Kamusta! Scoring Conversion Table',
            text: `${pendingMessage ? `${pendingMessage} ` : ''}${tableState}`,
            textFil: pending
                ? 'Kamusta! Kuya Xiam here. May active draft, paste modal, o ongoing save sa scoring table—tapusin muna iyon.'
                : `Kamusta! Kuya Xiam here. May ${context.conversionRowCount} conversion rows para sa ${context.areaLabel} v${context.version} hanggang raw score ${context.maxItems}.`,
            emotion: pending ? 'thinking' : 'hi',
            ...(!pending ? { target: { dataTour: 'setup-aptitude-scoring-heading' } } : {}),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'raw-score-limit' } },
        },
        {
            id: 'raw-score-limit',
            phase: 'workflow',
            title: 'Set max raw score and bulk paste tools',
            titleFil: 'I-set ang maximum raw score o mag-paste ng rows',
            text: 'Confirm the maximum raw score first so conversion ranges cover 0 through that score cleanly, or use Paste / Copy to transfer approved brackets.',
            textFil: 'I-set muna ang Maximum raw score para kumpleto ang sakop mula 0 hanggang sa limit na iyon, o gamitin ang Paste/Copy kung may ready table na.',
            emotion: 'talking-presenting',
            ...(!pending ? { target: { dataTour: 'setup-aptitude-scoring-max-score' } } : {}),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'policy-boundary' } },
        },
        {
            id: 'policy-boundary',
            phase: 'guidance',
            title: 'A conversion table is not a norm package',
            titleFil: 'Conversion table vs approved norm package',
            text: 'This page edits a raw-score conversion table for the selected aptitude area and version. A conversion table is not an approved norm package, does not itself establish assessment validity, and is not an applicant decision. Use only institutionally approved scoring policy; this guide cannot approve policy, change scores, or save the table.',
            textFil: 'Dito binubuo ang conversion rows, pero tandaan na hindi ito approved norm package o applicant decision. Gamitin lang ang approved scoring policy ng school.',
            emotion: 'thinking',
            ...(!pending ? { target: { dataTour: 'setup-aptitude-scoring-table' } } : {}),
            advance: { kind: 'next', destination: { kind: 'complete' } },
        },
    ];

    return {
        id: 'page:Setup/AptitudeScoring',
        revision: 2,
        title: 'Aptitude Scoring Configuration Guide',
        domain: 'setup',
        persona: 'staff-copilot',
        start: 'overview',
        allowAskAi: false,
        steps,
    };
}
