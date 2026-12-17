import type { TourDefinition, TourStep } from '../types';

export type SetupQuotasContext = {
    readonly hasCycle: boolean;
    readonly programCount: number;
    readonly writableCount: number;
    readonly configuredCount: number;
    readonly overCapacityCount: number;
};

export function resolveSetupQuotasGuide(context: SetupQuotasContext): TourDefinition {
    const steps: TourStep[] = [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Program quota overview',
            titleFil: 'Kamusta! Overview ng Program Quotas',
            text: context.hasCycle
                ? `This view covers the selected academic year and semester. ${context.programCount} programs match the current search and status filter; ${context.configuredCount} have configured capacity and ${context.overCapacityCount} are over capacity.`
                : 'No academic year and semester is selected, so there is no quota projection to review. Select an authorized cycle to view its capacity and commitments.',
            textFil: context.hasCycle
                ? `Kamusta! Kuya Xiam here. Sakop ng view na ito ang napiling academic year at semester. May ${context.programCount} programs na tumutugma sa filter ngayon; ${context.configuredCount} ang may set na capacity at ${context.overCapacityCount} ang over capacity.`
                : 'Kamusta! Kuya Xiam here. Walang napiling academic year at semester ngayon, kaya wala pang quota projection na mare-review. Pumili muna ng authorized cycle para makita ang capacity at commitments.',
            emotion: 'hi',
            target: context.hasCycle ? { dataTour: 'setup-quotas-projections' } : { dataTour: 'setup-quotas-overview' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'review-capacity' } },
        },
        {
            id: 'review-capacity',
            phase: 'workflow',
            title: 'Compare capacity and commitments',
            titleFil: 'I-filter at i-compare ang capacity vs commitments',
            text: context.hasCycle
                ? 'Use search, status filters, and sorting to inspect the visible program projections for this selected cycle. Capacity is the configured seat limit; commitments are seats already committed and are not the quota itself. Remaining capacity and over-capacity status describe the current projection. Server-projected write flags determine whether a row has quota controls; this guide does not recommend a capacity or make a quota decision.'
                : 'There are no program projections until a cycle is selected. After selecting one, compare its displayed capacity, commitments, and remaining capacity; this guide does not make quota decisions.',
            textFil: context.hasCycle
                ? 'Gamitin ang search, status filters, at sorting dito para i-inspect ang bawat program projection sa napiling cycle. Ang capacity ay ang naka-set na seat limit; ang commitments ay ang mga seat na naka-commit na. Guide lang ito at hindi nagde-decide o nagre-recommend ng quota.'
                : 'Walang program projections hangga’t walang napiling cycle. Kapag nakapili ka na sa toolbar, i-compare ang capacity, commitments, at remaining seats; guide lang ito at hindi nagde-decide ng quota.',
            emotion: 'thinking',
            target: { dataTour: 'setup-quotas-toolbar' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'change-safely' } },
        },
        {
            id: 'change-safely',
            phase: 'guidance',
            title: 'Keep quota changes within governance',
            titleFil: 'Panatilihing ayon sa governance ang quota changes',
            text: context.hasCycle
                ? `${context.writableCount} visible programs currently have server-projected write access. Any quota decision must follow approved governance; this guide does not change quotas, submit updates, or determine who should receive seats. Server permission and validation feedback remain authoritative.`
                : 'Without a selected cycle there are no quota updates to review. This guide never changes quotas or determines who should receive seats; server permission and validation feedback remain authoritative.',
            textFil: context.hasCycle
                ? `May ${context.writableCount} visible programs ngayon na may write access ayon sa server. Lahat ng quota updates ay kailangang sumunod sa approved governance; pwede ka ring bumalik sa Degree Programs o Readiness Hub mula rito.`
                : 'Walang quota updates na mare-review hangga’t walang napiling cycle. Guide lang ito—hindi ito nagbabago ng quotas o namimili kung sino ang makakakuha ng seats.',
            emotion: 'talking-presenting',
            target: { dataTour: 'setup-quotas-navigation' },
            advance: { kind: 'next', destination: { kind: 'complete' } },
        },
    ];

    return {
        id: 'page:Setup/Quotas',
        revision: 3,
        title: 'Program Quotas Guide',
        domain: 'admissions',
        persona: 'staff-copilot',
        start: 'overview',
        allowAskAi: false,
        steps,
    };
}
