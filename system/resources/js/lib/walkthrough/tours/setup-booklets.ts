import type { TourDefinition, TourStep } from '../types';

export type SetupBookletsPage = 'index' | 'detail';
export type SetupBookletLifecycle = 'draft' | 'official' | 'archived' | 'other';

export interface SetupBookletGuideRecord {
    readonly id?: number | string;
    readonly name?: string;
    readonly lifecycle_status?: string | null;
    readonly status?: string | null;
    readonly mode?: string | null;
    readonly workspace?: {
        readonly lifecycle_status?: string | null;
        readonly mode?: string | null;
        readonly is_finalized?: boolean;
        readonly items?: readonly { readonly prompt?: string; readonly correct_option_code?: string | null }[];
    } | null;
}

export interface SetupBookletsGuideContext {
    readonly page: SetupBookletsPage;
    readonly booklets?: readonly SetupBookletGuideRecord[];
    readonly selected_booklet_id?: number | string | null;
    readonly can_view_question_content?: boolean;
    readonly enable_multi_set_booklets?: boolean;
    readonly kit_context?: { readonly code?: string; readonly booklet_version_id?: number | string | null } | null;
}

const complete = { kind: 'complete' } as const;

function lifecycleOf(booklet: SetupBookletGuideRecord): SetupBookletLifecycle {
    const state = booklet.lifecycle_status ?? booklet.workspace?.lifecycle_status ?? booklet.status;

    if (state === 'draft') return 'draft';
    if (state === 'official' || state === 'finalized') return 'official';
    if (state === 'archived') return 'archived';

    return 'other';
}

function contentAccessText(canViewQuestionContent: boolean | undefined): string {
    return canViewQuestionContent === true
        ? 'Question content may be available in this authorized view, but the shared guide never repeats or targets questions or answer keys.'
        : 'Question content is not included in this projection. Follow the page’s server-authorized access boundary; this guide does not grant view or edit permission.';
}

export function buildSetupBookletsGuide(context: SetupBookletsGuideContext): TourDefinition {
    const booklets = context.booklets ?? [];
    const isIndex = context.page === 'index';
    const selectedBooklet = booklets.find((booklet) => (
        context.selected_booklet_id != null && String(booklet.id) === String(context.selected_booklet_id)
    )) ?? (isIndex ? null : booklets[0] ?? null);
    const counts = booklets.reduce((summary, booklet) => {
        summary[lifecycleOf(booklet)] += 1;
        return summary;
    }, { draft: 0, official: 0, archived: 0, other: 0 });
    const workspace = selectedBooklet?.workspace;
    const lifecycle = selectedBooklet ? lifecycleOf(selectedBooklet) : 'other';
    const mode = workspace?.mode ?? selectedBooklet?.mode;
    const modeText = mode === 'answer_keys_only'
        ? 'This is an answer-key-only workspace; question text is not authored here.'
        : mode === 'stored_questions'
          ? 'This workspace stores question material; the guide does not read or repeat that material.'
          : 'The current content mode is not reported in this projection.';
    const kitContextText = context.kit_context
        ? 'This workspace was opened with Test Kit context. Use the page’s return path to go back; the guide does not change or select a Test Kit version.'
        : 'A Booklet workspace may also be opened from a Test Kit; its exact version selection remains a separate workflow.';
    const steps: TourStep[] = isIndex
        ? [
            {
                id: 'inventory-overview',
                phase: 'overview',
                title: 'Booklet inventory',
                titleFil: 'Kamusta! Question Booklets Inventory',
                text: booklets.length === 0
                    ? 'No Booklets are listed in this view. Use the page’s available creation option only when your account and approved source material allow it.'
                    : `${booklets.length} Booklets are listed: ${counts.draft} draft, ${counts.official} official, ${counts.archived} archived, and ${counts.other} in another state. The guide does not identify individual records or expose their contents.`,
                textFil: booklets.length === 0
                    ? 'Kamusta! Kuya Xiam here. Wala pang Booklets na naka-list dito ngayon.'
                    : `Kamusta! Kuya Xiam here. May ${booklets.length} Booklets dito (${counts.draft} draft, ${counts.official} official, ${counts.archived} archived). Hindi binabasa ng guide ang mismong items o keys.`,
                emotion: 'hi',
                target: { dataTour: 'setup-booklets-index-catalog' },
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'set-policy' } },
            },
            {
                id: 'set-policy',
                phase: 'concept',
                title: 'Alternate Set policy vs finalized Booklets',
                titleFil: 'Alternate Sets policy vs finalized Booklets',
                text: context.enable_multi_set_booklets === true
                    ? 'Alternate Sets may be enabled for new drafts; finalized Set allocations remain separate.'
                    : 'New drafts use the configured Set policy; do not infer that older finalized Sets changed.',
                textFil: context.enable_multi_set_booklets === true
                    ? 'Naka-enable ang alternate Sets para sa bagong drafts; hindi nito binabago ang finalized Sets.'
                    : 'Naka-set sa configured Set policy ang bagong drafts; nananatiling intact ang finalized Sets.',
                emotion: 'thinking',
                target: { dataTour: 'setup-booklets-index-policy' },
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'lifecycle-boundary' } },
            },
            {
                id: 'lifecycle-boundary',
                phase: 'guidance',
                title: 'Follow the visible version lifecycle',
                titleFil: 'Safe guidance lang para sa Booklets',
                text: `Draft, official, and archived versions have separate lifecycle actions. ${contentAccessText(context.can_view_question_content)} This guide never creates, finalizes, archives, restores, or selects a Booklet.`,
                textFil: 'Gamitin ang controls dito kung gagawa o babalik sa Test Kit. Guide lang ito at hindi nagki-create, nagfa-finalize, o pumipili ng Booklet.',
                emotion: 'talking-presenting',
                target: { dataTour: 'setup-booklets-index-actions' },
                advance: { kind: 'next', destination: complete },
            },
        ]
        : [
            {
                id: 'workspace-overview',
                phase: 'overview',
                title: 'Booklet workspace',
                titleFil: 'Kamusta! Booklet Workspace',
                text: selectedBooklet
                    ? `The selected Booklet is in ${lifecycle} state. ${modeText}`
                    : 'A selected Booklet is not available in this projection. Follow the page’s state and access message; the guide does not infer which record should be opened.',
                textFil: selectedBooklet
                    ? `Kamusta! Kuya Xiam here. Nasa ${lifecycle} state ang Booklet na ito. Hindi inilalantad ng guide ang question items o answer keys.`
                    : 'Kamusta! Kuya Xiam here. Walang napiling Booklet sa view na ito; sundin ang page status.',
                emotion: selectedBooklet ? 'hi' : 'thinking',
                target: { dataTour: 'setup-booklets-workspace-header' },
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'workspace-shell' } },
            },
            {
                id: 'workspace-shell',
                phase: 'concept',
                title: 'Authoring shell and access boundary',
                titleFil: 'Authoring shell at privacy boundary',
                text: contentAccessText(context.can_view_question_content),
                textFil: context.can_view_question_content === true
                    ? 'Authoring workspace ito; pero tandaan na hindi kailanman inuulit o tina-target ng guide ang questions o answer keys.'
                    : 'Wala sa projection ang question content; server authorization ang masusunod sa pag-view o pag-edit.',
                emotion: 'thinking',
                target: { dataTour: 'setup-booklets-workspace-shell' },
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'workspace-boundary' } },
            },
            {
                id: 'workspace-boundary',
                phase: 'guidance',
                title: 'Keep material and selection separate',
                titleFil: 'Hiwalay ang material sa Test Kit selection',
                text: `${kitContextText} The guide does not reveal, edit, save, finalize, archive, restore, or select question content or answer keys.`,
                textFil: 'Gamitin ang navigation button sa itaas para bumalik sa Test Kit o All Booklets; guide lang ito at hindi nagse-save o nagfa-finalize.',
                emotion: 'talking-presenting',
                target: { dataTour: 'setup-booklets-workspace-nav' },
                advance: { kind: 'next', destination: complete },
            },
        ];

    return {
        id: isIndex ? 'page:Setup/BookletsIndex' : 'page:Setup/Booklets',
        revision: 2,
        title: isIndex ? 'Question Booklets Guide' : 'Booklet Workspace Guide',
        domain: 'setup',
        persona: 'staff-copilot',
        start: steps[0].id,
        allowAskAi: false,
        steps,
    };
}
