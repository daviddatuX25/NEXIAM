import type { TourContextBase, TourDefinition, TourDestination, TourStep } from '../types';

export interface SetupNormPackagesContext extends TourContextBase {
    readonly page: 'index' | 'show' | 'create' | 'edit';
    readonly pageState?: 'ready' | 'empty';
    readonly packageStatus?: 'draft' | 'approved' | 'retired';
    readonly versionStatus?: 'draft' | 'approved' | 'retired';
    readonly isSuccessor?: boolean;
    readonly isSynthetic?: boolean;
    readonly editorDirty?: boolean;
    readonly dialogOpen?: boolean;
}

type Ctx = SetupNormPackagesContext;
const done: TourDestination = { kind: 'complete' };

export function buildSetupNormPackagesTour(c: Readonly<Ctx>): TourDefinition<Ctx> {
    const clean = !c.editorDirty && !c.dialogOpen;
    const step1Target = c.page === 'index'
        ? { dataTour: 'norm-package-provenance-note' }
        : c.page === 'show'
          ? { dataTour: 'norm-package-details' }
          : { dataTour: 'norm-package-identity' };
    const step2Target = c.page === 'index'
        ? { dataTour: 'norm-package-catalog' }
        : c.page === 'show'
          ? { dataTour: 'norm-package-versions' }
          : { dataTour: 'norm-package-tables-section' };
    const step3Target = c.page === 'index' || c.page === 'show'
        ? { dataTour: 'norm-package-actions' }
        : { dataTour: 'norm-package-stage-nav' };

    const steps: TourStep<Ctx>[] = [
        {
            id: 'provenance-and-scope',
            phase: 'overview',
            title: c.page === 'index' ? 'Norm package catalogue' : c.page === 'show' ? 'Norm package record' : 'Norm package drafting',
            titleFil: c.page === 'index' ? 'Kamusta! Norm Package Catalogue' : c.page === 'show' ? 'Kamusta! Norm Package Details' : 'Kamusta! Norm Package Editor',
            text: c.page === 'index'
                ? c.pageState === 'empty'
                    ? 'No packages are currently listed. A future package still needs independently verified source provenance, form, edition and population before any approval review.'
                    : 'Browse the package records and their recorded states. A package being present—even when approved—does not by itself establish that it applies to a particular result or authorize its use.'
                : c.page === 'show'
                  ? 'Review the recorded source, form, edition and applicable population alongside each version status. Package presence or approval alone does not prove applicability to a result or authorize scoring.'
                  : c.isSuccessor
                    ? 'This editor drafts a successor from an existing version; the earlier version remains unchanged. Treat source provenance and applicability as matters for independent review, not as implied by the copied values.'
                    : 'This editor records package identity, source references and a draft version. Entering conversion data or saving a draft does not establish scientific validity or applicability to a result.',
            textFil: c.page === 'index'
                ? 'Kamusta! Kuya Xiam here. Dito naka-list ang norm packages at source metadata nila, hiwalay sa raw scores.'
                : c.page === 'show'
                  ? 'Kamusta! Kuya Xiam here. I-review dito ang provenance details tulad ng source, edition, at population bago gamitin sa scoring.'
                  : 'Kamusta! Kuya Xiam here. Ilagay muna sa card na ito ang package identity at source provenance.',
            emotion: 'thinking',
            speechMode: 'instant',
            target: clean ? step1Target : null,
            when: (ctx) => !ctx.editorDirty && !ctx.dialogOpen,
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'version-state' } },
        },
        {
            id: 'version-state',
            phase: 'concept',
            title: 'Read recorded version state',
            titleFil: 'I-review ang version status at tables',
            text: c.page === 'show'
                ? `The package is ${c.packageStatus ?? 'in a recorded state'}${c.versionStatus ? `; this version is ${c.versionStatus}` : ''}. Drafts are not approved; approved versions are immutable, and a successor is a separate draft. Verify source, form, population and permitted use independently.`
                : c.page === 'edit'
                  ? c.isSuccessor
                      ? 'A successor draft has its own version lifecycle. The source version is preserved; it is not an active approval for the new draft.'
                      : `This editing view concerns a ${c.versionStatus ?? 'draft'} version. Changes are authoring activity, not evidence that the data applies to any result.`
                  : c.page === 'create'
                    ? 'A newly saved package starts as an unapproved draft. Approval requires a separate source review and does not establish applicability to every result.'
                    : 'Use the status shown on each record as a lifecycle fact only. It is not a scoring instruction or proof that a package applies to a result.',
            textFil: c.page === 'show'
                ? `Status ng version na ito: ${c.versionStatus ?? 'recorded'}. Hiwalay ang draft sa immutable approved version.`
                : c.page === 'index'
                  ? 'Tingnan dito sa catalog list ang status ng bawat norm package bago mag-open o gumawa ng successor draft.'
                  : 'I-review dito ang norm tables section; hindi pa ito official scoring authority hangga’t hindi dumaan sa approval.',
            emotion: 'thinking',
            speechMode: 'instant',
            target: clean ? step2Target : null,
            when: (ctx) => !ctx.editorDirty && !ctx.dialogOpen,
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'safe-use-boundary' } },
        },
        {
            id: 'safe-use-boundary',
            phase: 'guidance',
            title: c.isSynthetic ? 'Synthetic data boundary' : 'Keep provenance separate from results',
            titleFil: c.isSynthetic ? 'Synthetic data boundary lang ito' : 'Provenance vs scoring authority',
            text: c.isSynthetic
                ? 'Synthetic packages are software-only and cannot be used for institutional assessment, conversion, finalization or release.'
                : 'This guide does not inspect or highlight conversion rows, candidate scores, or provider payloads. Confirm authoritative source and permitted use through the approved review process; package presence alone is never scoring authority.',
            textFil: c.isSynthetic
                ? 'Software-only ang synthetic norm packages at hindi pwedeng gamitin sa totoong assessment o release.'
                : 'Hindi binubuksan ng guide na ito ang individual rows o scores; siguraduhing approved ang provenance bago gamitin.',
            emotion: 'thinking',
            speechMode: 'instant',
            target: clean ? step3Target : null,
            when: (ctx) => !ctx.editorDirty && !ctx.dialogOpen,
            advance: { kind: 'next', destination: done },
        },
    ];

    return {
        id: 'setup-norm-packages',
        revision: 2,
        title: 'Norm Package Provenance Guide',
        domain: 'setup',
        persona: 'staff-copilot',
        start: 'provenance-and-scope',
        steps,
    };
}

export const setupNormPackagesTour = buildSetupNormPackagesTour;
