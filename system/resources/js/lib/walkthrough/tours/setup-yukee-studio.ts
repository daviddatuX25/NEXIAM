import type { TourContextBase, TourDefinition, TourStep } from '../types';

export type YukeeStudioGuideContext = TourContextBase & {
    readonly activeTab: 'overview' | 'clusters' | 'alignment' | 'artifact';
    readonly cycleName: string | null;
    readonly programCount: number;
    readonly aptitudeAreaCount: number;
};

type TabGuidance = {
    readonly title: string;
    readonly titleFil: string;
    readonly text: string | ((context: Readonly<YukeeStudioGuideContext>) => string);
    readonly textFil: string | ((context: Readonly<YukeeStudioGuideContext>) => string);
};

const tabGuidance: Record<YukeeStudioGuideContext['activeTab'], TabGuidance> = {
    overview: {
        title: 'Research overview and setup context',
        titleFil: 'Kamusta! Research Overview & Context',
        text: (context) => {
            const programs = `${context.programCount} configured ${context.programCount === 1 ? 'program' : 'programs'}`;
            const areas = `${context.aptitudeAreaCount} configured aptitude ${context.aptitudeAreaCount === 1 ? 'area' : 'areas'}`;
            const cycle = context.cycleName ? `The active cycle is ${context.cycleName}. ` : 'No active cycle is available. ';

            return `${cycle}This overview shows ${programs} and ${areas} from institutional setup, alongside the page's research-model description. These are configuration counts, not applicant results. The research grouping is advisory only; it does not decide admissions or replace approved norms or staff review.`;
        },
        textFil: (context) => {
            const cycle = context.cycleName ? `Active cycle: ${context.cycleName}. ` : 'Walang active cycle ngayon. ';
            return `Kamusta! Kuya Xiam here. ${cycle}Ipinapakita rito ang ${context.programCount} programs at ${context.aptitudeAreaCount} aptitude areas bilang setup context, hindi applicant results.`;
        },
    },
    clusters: {
        title: 'Research clusters and centroids',
        titleFil: 'Kamusta! Research Clusters & Centroids',
        text: 'This tab presents research cluster descriptions, centroid values, and validation labels as reference material. These static research summaries do not assess an individual, diagnose ability, or decide admissions; interpret any use only with approved norms and staff review.',
        textFil: 'Kamusta! Kuya Xiam here. Reference material lang ang cluster descriptions at centroids dito; hindi ito individual assessment o admission decision.',
    },
    alignment: {
        title: 'Advisory program alignment',
        titleFil: 'Kamusta! Advisory Program Alignment',
        text: 'This matrix displays research-derived mappings between selected degree programs, clusters, and aptitude themes. It is advisory context, not an official eligibility rule or admissions decision, and cannot replace approved norms or staff review.',
        textFil: 'Kamusta! Kuya Xiam here. Advisory context lang ang program mapping matrix na ito—hindi ito official eligibility rule at hindi pumapalit sa staff review.',
    },
    artifact: {
        title: 'Model artifact and verification notes',
        titleFil: 'Kamusta! Model Artifact & Verification',
        text: 'This tab describes the expected research artifact, its standby status, and technical verification prerequisites. The page does not show an applicant result or operate the model here; an artifact or model output is not an admissions decision and must not replace approved norms or staff review.',
        textFil: 'Kamusta! Kuya Xiam here. Ipinapakita sa tab na ito ang standby status at technical verification notes ng research artifact; walang applicant results dito.',
    },
};

export function buildYukeeStudioGuide(context: Readonly<YukeeStudioGuideContext>): TourDefinition<YukeeStudioGuideContext> {
    const guidance = tabGuidance[context.activeTab];
    const text = typeof guidance.text === 'function' ? guidance.text(context) : guidance.text;
    const textFil = typeof guidance.textFil === 'function' ? guidance.textFil(context) : guidance.textFil;
    const steps: TourStep<YukeeStudioGuideContext>[] = [
        {
            id: 'studio-context',
            phase: 'overview',
            title: guidance.title,
            titleFil: guidance.titleFil,
            text,
            textFil,
            emotion: 'thinking',
            target: { dataTour: 'setup-yukee-studio-heading', placement: 'bottom' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'studio-tabs' } },
        },
        {
            id: 'studio-tabs',
            phase: 'workflow',
            title: 'Explore research tabs',
            titleFil: 'Lumipat sa bawat research section',
            text: 'Use these tabs to switch between the Overview, Learner Clusters & Centroids, Program Alignment, and Model Artifact & Verification sections.',
            textFil: 'Gamitin ang tabs dito para i-check ang Overview, Learner Clusters & Centroids, Program Alignment, at Model Artifact.',
            emotion: 'talking-presenting',
            target: { dataTour: 'setup-yukee-studio-tabs', placement: 'bottom' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'safe-use' } },
        },
        {
            id: 'safe-use',
            phase: 'guidance',
            title: 'Use as research context only',
            titleFil: 'Para sa research reference lang',
            text: 'No applicant-specific information or editable control is part of this guide. Keep any interpretation subordinate to approved norms and staff review.',
            textFil: 'Walang applicant data sa page na ito. Laging unahin ang approved norms at staff review sa totoong counseling.',
            emotion: 'hi',
            target: { dataTour: 'setup-yukee-studio-badges', placement: 'bottom' },
            advance: { kind: 'next', destination: { kind: 'complete' } },
        },
    ];

    return {
        id: 'page:Setup/AdmissionSupport/YukeeStudio',
        revision: 2,
        title: 'ICAT Aptitude Profiling Studio Guide',
        domain: 'setup',
        persona: 'staff-copilot',
        start: 'studio-context',
        allowAskAi: false,
        steps,
    };
}
