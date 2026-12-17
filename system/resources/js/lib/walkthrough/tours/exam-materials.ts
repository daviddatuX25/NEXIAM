import type {
    ExamMaterialsContext,
    TourDefinition,
    TourDestination,
    TourStep,
} from '../types';

type Ctx = ExamMaterialsContext;

const done: TourDestination = { kind: 'complete' };

export function buildExamMaterialsTour(_c?: Readonly<Ctx>, kitCount?: number): TourDefinition<Ctx> {
    const emptyKits = kitCount === 0;
    const steps: TourStep<Ctx>[] = [
        {
            id: 'welcome',
            phase: 'overview',
            title: 'Test Kits overview',
            titleFil: 'Kamusta! Welcome sa Test Kits',
            text: emptyKits
                ? 'No Test Kits are listed yet. Use Create Test Kit only if it is available to your account to assemble a versioned examination bundle.'
                : 'In table or card view, compare each Test Kit’s code, name, version, scoring method, OMR readiness, and lifecycle status.',
            textFil: emptyKits
                ? 'Wala pang naka-list na Test Kits ngayon. Gamitin ang Create Test Kit kung available sa account mo para mag-assemble ng exam bundle.'
                : 'Sa Table o Cards view, i-compare ang code, name, version, scoring method, OMR readiness, at status ng bawat Test Kit.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'exam-materials-header', scopeKey: 'exam-materials' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'open-kit' } },
        },
        {
            id: 'open-kit',
            phase: 'workflow',
            title: 'Open Kit and Test Setup links',
            titleFil: 'Open Kit & Test Setup Links',
            text: emptyKits
                ? 'Once a kit is created, Open Kit opens its assembly and version history, while Configure Test Setup links the scoring rules.'
                : 'Use Open Kit to review one kit and its version history. A preparing kit may also offer Configure Test Setup; a locked setup is view-only. These links do not activate a version.',
            textFil: emptyKits
                ? 'Kapag may Test Kit na, gamitin ang Open Kit para sa assembly at version history, o Configure Test Setup para sa scoring rules.'
                : 'Gamitin ang Open Kit para i-review ang version history. May Configure Test Setup para sa preparing kits, habang view-only na ang locked setups.',
            emotion: 'searching-paper',
            speechMode: 'typewriter',
            target: { dataTour: 'exam-materials-list', scopeKey: 'exam-materials' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'independent-materials' } },
        },
        {
            id: 'independent-materials',
            phase: 'guidance',
            title: 'Independent material catalogs',
            titleFil: 'Shared Material Catalogs',
            text: 'Use the Independent Exam Materials section below to manage standalone Test Setups, Answer Sheets, and Question Booklets. Locked Test Kit versions keep their exact pinned materials.',
            textFil: 'Sa Independent Exam Materials section sa baba, pwede mong i-manage ang standalone Test Setups, Answer Sheets, at Question Booklets. Naka-pin pa rin ang exact versions ng locked Test Kits.',
            emotion: 'thumbs-up',
            speechMode: 'typewriter',
            target: { dataTour: 'exam-materials-catalog', scopeKey: 'exam-materials' },
            advance: { kind: 'next', destination: done },
        },
    ];

    return {
        id: 'exam-materials',
        revision: 5,
        title: 'Test Kits Guide',
        domain: 'examinations',
        persona: 'staff-copilot',
        start: 'welcome',
        steps,
    };
}

export const examMaterialsTour = buildExamMaterialsTour;
