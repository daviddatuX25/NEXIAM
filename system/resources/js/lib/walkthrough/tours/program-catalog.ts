import type { TourDefinition, TourStep } from '../types';

export interface ProgramCatalogGuideContext {
    readonly programs: readonly { readonly is_active?: boolean }[];
}

const complete = { kind: 'complete' } as const;

export function resolveProgramCatalogGuide(context: ProgramCatalogGuideContext): TourDefinition {
    const activeCount = context.programs.filter((program) => program.is_active === true).length;
    const inactiveCount = context.programs.length - activeCount;
    const catalogState = context.programs.length === 0
        ? 'No programs are currently listed. The form on this page can add a program when the option is available to your account.'
        : `${context.programs.length} ${context.programs.length === 1 ? 'program is' : 'programs are'} listed, including ${activeCount} active and ${inactiveCount} inactive. Active status is shown in the catalog; inactive programs remain listed for review.`;
    const catalogStateFil = context.programs.length === 0
        ? 'Wala pang naka-list na programs ngayon. Gamitin ang form sa ibaba para magdagdag kung available ito sa account mo.'
        : `May ${context.programs.length} ${context.programs.length === 1 ? 'program' : 'programs'} sa catalog: ${activeCount} active at ${inactiveCount} inactive. Makikita ang status ng bawat isa dito para ma-review.`;

    const steps: TourStep[] = [
        {
            id: 'catalog-overview',
            phase: 'overview',
            title: 'Program catalog',
            titleFil: 'Kamusta! Program Catalog',
            text: 'This page lists the institution’s programs and their active status. The available setup controls depend on your account’s access.',
            textFil: 'Kamusta! Kuya Xiam here. Dito makikita ang listahan ng degree programs ng school at kung active o inactive sila. Ang controls ay depende sa access ng account mo.',
            emotion: 'hi',
            target: { dataTour: 'program-catalog-heading' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'catalog-state' } },
        },
        {
            id: 'catalog-state',
            phase: 'concept',
            title: 'Reading and adding programs',
            titleFil: 'Mag-review at magdagdag ng program',
            text: catalogState,
            textFil: catalogStateFil,
            emotion: 'thinking',
            target: { dataTour: 'program-catalog-create-form' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'available-actions' } },
        },
        {
            id: 'available-actions',
            phase: 'workflow',
            title: 'Catalog controls and Program Hub',
            titleFil: 'Catalog controls at Program Hub navigation',
            text: 'Use the visible form to add a program; Edit changes its name or department, and Activate or Deactivate changes its active status. Program Hub opens a separate program workspace for catalog and governance information, including quota links when available. Editing here does not change quotas or governance. Public details appear only when an authorized link is provided. This guide does not perform any action.',
            textFil: 'Gamitin ang form para magdagdag, Edit para palitan ang pangalan o department, at Activate o Deactivate para sa status. Ang Program Hub ay hiwalay na workspace para sa quota at governance; pwede ka ring lumipat sa Departments o bumalik sa Readiness mula rito.',
            emotion: 'talking-presenting',
            target: { dataTour: 'program-catalog-actions' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'safe-use' } },
        },
        {
            id: 'safe-use',
            phase: 'guidance',
            title: 'Use only available controls',
            titleFil: 'Gamitin lang ang available na controls',
            text: 'Desktop tables and compact cards present the same program records with different layouts. Follow only controls visible to your account; this guide does not edit, activate, deactivate, or open a program.',
            textFil: 'Parehong program records lang ang ipinapakita sa desktop table at mobile cards. Guide lang ito—hindi ito nag-e-edit, nag-a-activate, o nagbubukas ng kahit anong program para sa iyo.',
            emotion: 'celebrating',
            advance: { kind: 'next', destination: complete },
        },
    ];

    return {
        id: 'page:Setup/Programs',
        revision: 2,
        title: 'Program Catalog Guide',
        domain: 'setup',
        persona: 'staff-copilot',
        start: 'catalog-overview',
        steps,
    };
}
