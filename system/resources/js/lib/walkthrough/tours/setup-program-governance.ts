import type { TourDefinition, TourStep } from '../types';

export interface SetupDepartmentsGuideContext {
    readonly pageState?: 'ready' | 'denied';
    readonly departmentCount: number;
}

export type SetupProgramHubTab = 'overview' | 'quotas' | 'announcements' | 'policies' | 'benchmarks';

export interface SetupProgramHubGuideContext {
    readonly pageState?: 'ready' | 'denied';
    readonly activeTab?: SetupProgramHubTab;
    readonly selectedCycle: boolean;
    readonly canManageQuota: boolean;
    readonly announcementCount: number;
    readonly policyCount: number;
    readonly benchmarkAvailable: boolean;
}

export interface SetupPublicDetailsGuideContext {
    readonly pageState?: 'ready' | 'denied';
    readonly revision: number;
    readonly publishedRevision: number | null;
    readonly canPublish: boolean;
}

export interface SetupPublicDetailsPreviewGuideContext {
    readonly pageState?: 'ready' | 'denied';
    readonly revision: number;
    readonly publishedRevision: number | null;
}

function guide(id: string, title: string, steps: TourStep[]): TourDefinition {
    return {
        id,
        revision: 2,
        title,
        domain: 'setup',
        persona: 'staff-copilot',
        start: steps[0]?.id ?? 'overview',
        allowAskAi: false,
        steps,
    };
}

function unavailable(id: string, title: string): TourDefinition {
    return guide(id, title, [{
        id: 'unavailable',
        phase: 'guidance',
        title: 'Workspace unavailable',
        titleFil: 'Hindi available ang workspace',
        text: 'This workspace is not available under your current access. Follow the page’s access guidance or contact the responsible setup owner.',
        textFil: 'Hindi available ang workspace na ito sa current access ng account mo. Sundin ang access notice sa page o makipag-coordinate sa setup owner.',
        emotion: 'thinking',
        advance: { kind: 'next', destination: { kind: 'complete' } },
    }]);
}

export function resolveSetupDepartmentsGuide(context: SetupDepartmentsGuideContext): TourDefinition {
    const id = 'page:Setup/Departments';
    if (context.pageState === 'denied') return unavailable(id, 'Departments Guide');
    const countText = context.departmentCount === 0
        ? 'No departments are listed in this workspace; no colleges or academic departments are registered yet.'
        : `${context.departmentCount} departments are listed.`;
    const countTextFil = context.departmentCount === 0
        ? 'Wala pang colleges o academic departments na naka-register ngayon sa workspace.'
        : `May ${context.departmentCount} colleges/departments na naka-list ngayon.`;

    return guide(id, 'Departments Guide', [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Departments and academic scope',
            titleFil: 'Kamusta! Colleges & Academic Departments',
            text: `${countText} This page lists institutional departments and their assigned programs. Review only the controls available to your account; the guide does not create, edit, appoint, or activate records.`,
            textFil: `Kamusta! Kuya Xiam here. ${countTextFil} Ipinapakita sa page na ito ang mga department at assigned programs nila. Guide lang ito—hindi ito nagdagdag, nag-e-edit, o nag-a-appoint ng records.`,
            emotion: 'hi',
            target: { dataTour: 'departments-heading' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'create-department' } },
        },
        {
            id: 'create-department',
            phase: 'workflow',
            title: 'Add departments and deans',
            titleFil: 'Magdagdag ng department at dean',
            text: 'Use this inline form to register a college code, department name, and appointed college dean when available to your account. Submitting updates the department directory without assigning applicant records.',
            textFil: 'Gamitin ang form na ito para mag-register ng college code, name, at appointed dean kung available sa access mo. Hindi nito binabago ang mga program quota o applicant records.',
            emotion: 'talking-presenting',
            target: { dataTour: 'departments-create-form' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'directory-and-programs' } },
        },
        {
            id: 'directory-and-programs',
            phase: 'guidance',
            title: 'Review departments and open Programs',
            titleFil: 'I-check ang directory o pumunta sa Programs',
            text: 'Inspect assigned deans, linked program badges, and edit controls in the directory, or open View Programs & Courses to manage individual degree programs.',
            textFil: 'I-check dito sa listahan ang appointed deans, assigned programs, at Edit/Activate actions—o gamitin ang View Programs & Courses button sa itaas.',
            emotion: 'thinking',
            target: { dataTour: 'departments-list' },
            advance: { kind: 'next', destination: { kind: 'complete' } },
        },
    ]);
}

export function resolveSetupProgramHubGuide(context: SetupProgramHubGuideContext): TourDefinition {
    if (context.pageState === 'denied') return unavailable('page:Setup/Programs/Hub', 'Program Governance Guide');
    const tab = context.activeTab ?? 'overview';
    const tabDetail: Record<SetupProgramHubTab, { en: string; fil: string }> = {
        overview: {
            en: 'Overview shows catalog description and program status.',
            fil: 'Ipinapakita ng Overview ang description at catalog status ng program.',
        },
        quotas: !context.selectedCycle
            ? {
                en: 'No authorized academic cycle selected; cycle-specific quota information is unavailable.',
                fil: 'Walang napiling authorized academic cycle, kaya hindi pa available ang cycle-specific quota info.',
            }
            : context.canManageQuota
                ? {
                    en: 'Quota governance is shown for the selected academic cycle; review the current capability and page feedback before any change.',
                    fil: 'Makikita dito ang Quota governance para sa napiling academic cycle; i-review ang validation at feedback bago magbago.',
                }
                : {
                    en: 'Quota governance is read-only or unavailable for your current capability; ask the responsible setup owner if you need access.',
                    fil: 'Read-only o hindi editable ang Quota governance sa current access mo; makipag-coordinate sa setup owner kung kailangan ng edit access.',
                },
        announcements: {
            en: context.announcementCount === 0
                ? 'No public program announcements are listed here.'
                : `${context.announcementCount} public program ${context.announcementCount === 1 ? 'announcement is' : 'announcements are'} listed; this page is not an announcement editor.`,
            fil: context.announcementCount === 0
                ? 'Walang naka-list na public announcements para sa program na ito.'
                : `May ${context.announcementCount} public program announcement na naka-list dito; hindi dito ine-edit ang mismong announcement.`,
        },
        policies: {
            en: context.policyCount === 0
                ? 'No public program policies are listed here.'
                : `${context.policyCount} public program ${context.policyCount === 1 ? 'policy is' : 'policies are'} listed; this page is not a policy editor.`,
            fil: context.policyCount === 0
                ? 'Walang naka-list na public policies para sa program na ito.'
                : `May ${context.policyCount} public program policy na naka-list dito; hiwalay pa rin ang policy editor.`,
        },
        benchmarks: context.benchmarkAvailable
            ? {
                en: 'Benchmark information is available for the current page context; use its on-page explanation and capability limits.',
                fil: 'Available ang benchmark info para sa current context ng program; sundin ang guidelines sa panel.',
            }
            : {
                en: 'Benchmarks are not available for the current page context.',
                fil: 'Hindi available ang benchmarks para sa current context ng page.',
            },
    };

    return guide('page:Setup/Programs/Hub', 'Program Governance Guide', [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Selected program workspace',
            titleFil: 'Kamusta! Program Governance Hub',
            text: `This workspace is for the selected program. ${tabDetail[tab].en} Content and actions depend on the program, selected cycle, and your current capabilities.`,
            textFil: `Kamusta! Kuya Xiam here. Para sa napiling program ang workspace na ito. ${tabDetail[tab].fil}`,
            emotion: 'hi',
            target: { dataTour: 'program-governance-heading' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'workspace-tabs' } },
        },
        {
            id: 'workspace-tabs',
            phase: 'concept',
            title: 'Switch governance tabs',
            titleFil: 'Lumipat sa bawat governance tab',
            text: 'The tabs are Overview, Quota governance, Announcements, Policies, and Benchmarks / TabFM. Switching tabs organizes program materials without publishing content or assigning staff.',
            textFil: 'Gamitin ang tabs dito para lumipat sa Overview, Quota governance, Announcements, Policies, at Benchmarks / TabFM. Hindi ito nagpa-publish o nag-a-assign ng staff mag-isa.',
            emotion: 'thinking',
            target: { dataTour: 'program-governance-tabs' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'active-panel' } },
        },
        {
            id: 'active-panel',
            phase: 'guidance',
            title: 'Inspect the active panel safely',
            titleFil: 'Gamitin ang active tab panel nang maingat',
            text: 'Review the active tab details and page capability boundaries here. Governance information does not record or imply an academic decision, and this guide does not change quotas, grants, announcements, or policies, and does not print documents.',
            textFil: 'I-review dito ang details ng active tab. Tandaan na ang governance materials ay hindi admission decision, at hindi magbabago o magpi-print ang guide na ito para sa iyo.',
            emotion: 'talking-presenting',
            target: { dataTour: 'program-governance-panel' },
            advance: { kind: 'next', destination: { kind: 'complete' } },
        },
    ]);
}

export function resolveSetupPublicDetailsGuide(context: SetupPublicDetailsGuideContext): TourDefinition {
    if (context.pageState === 'denied') return unavailable('page:Setup/ProgramPublicDetails', 'Public Program Details Guide');
    const draftStatus = context.revision > 0
        ? `A saved profile draft exists at revision ${context.revision}.`
        : 'No profile draft has been saved yet.';
    const publicationStatus = context.publishedRevision === null
        ? 'Visitors have no published profile revision to see.'
        : `Visitors continue to see the last explicitly published revision (${context.publishedRevision}).`;
    const permissionStatus = context.canPublish
        ? 'Publishing is a separate, explicit action available only when its control and current state allow it.'
        : 'Publishing is unavailable to this account or current state; follow the page capability and validation feedback.';

    return guide('page:Setup/ProgramPublicDetails', 'Public Program Details Guide', [
        {
            id: 'draft-boundary',
            phase: 'overview',
            title: 'Private profile editing',
            titleFil: 'Kamusta! Private Profile Editing',
            text: `${draftStatus} ${publicationStatus} A saved draft stays private.`,
            textFil: `Kamusta! Kuya Xiam here. ${context.revision > 0 ? `May saved profile draft sa revision ${context.revision}.` : 'Wala pang naka-save na profile draft.'} Nananatiling private ang bawat draft hangga’t hindi napa-publish.`,
            emotion: 'thinking',
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'preview-vs-publish' } },
        },
        {
            id: 'preview-vs-publish',
            phase: 'concept',
            title: 'Preview is private and separate',
            titleFil: 'Hiwalay ang Private Preview sa Publish',
            text: `Preview is private and does not publish. ${permissionStatus}`,
            textFil: `Private lang ang Preview at hindi nito ina-update ang public page. ${context.canPublish ? 'May hiwalay na explicit Publish action kung allowed sa state at account mo.' : 'Hindi available ang Publish sa current state o account access mo.'}`,
            emotion: 'talking-presenting',
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'safe-editing' } },
        },
        {
            id: 'safe-editing',
            phase: 'guidance',
            title: 'Fields and photos remain untouched',
            titleFil: 'Safe guidance lang para sa editor',
            text: 'This guidance does not inspect profile fields or photos, and does not save, upload, preview, or publish anything.',
            textFil: 'Hindi binabasa o ginalaw ng guide na ito ang profile fields o photos, at hindi ito magse-save, mag-a-upload, o magpa-publish para sa iyo.',
            emotion: 'hi',
            advance: { kind: 'next', destination: { kind: 'complete' } },
        },
    ]);
}

export function resolveSetupPublicDetailsPreviewGuide(context: SetupPublicDetailsPreviewGuideContext): TourDefinition {
    if (context.pageState === 'denied') return unavailable('page:Setup/ProgramPublicDetailsPreview', 'Private Profile Preview Guide');
    const previewStatus = context.revision > 0
        ? `This private preview shows saved profile revision ${context.revision}.`
        : 'No saved draft is available to preview.';
    const publicationStatus = context.publishedRevision === null
        ? 'No profile revision has been published; visitors do not see this draft.'
        : `Visitors continue to see published revision ${context.publishedRevision}; they do not see this draft.`;

    return guide('page:Setup/ProgramPublicDetailsPreview', 'Private Profile Preview Guide', [
        {
            id: 'private-preview',
            phase: 'overview',
            title: 'Private preview is not publication',
            titleFil: 'Kamusta! Private Profile Preview',
            text: `${previewStatus} Preview is private; it is not a publication and does not change what visitors see.`,
            textFil: `Kamusta! Kuya Xiam here. ${context.revision > 0 ? `Ipinapakita sa private preview na ito ang saved draft revision ${context.revision}.` : 'Wala pang saved draft para sa preview.'} Private lang ito at hindi pa nakikita ng public visitors.`,
            emotion: 'hi',
            target: { dataTour: 'program-profile-preview-heading' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'publication-notice' } },
        },
        {
            id: 'publication-notice',
            phase: 'concept',
            title: 'Compare published vs draft status',
            titleFil: 'I-check ang published vs draft notice',
            text: publicationStatus,
            textFil: context.publishedRevision === null
                ? 'Wala pang naka-publish na profile revision; hindi nakikita ng public visitors ang draft na ito.'
                : `Ang huling published revision (${context.publishedRevision}) pa rin ang nakikita ng visitors, hindi ang private draft na ito.`,
            emotion: 'thinking',
            target: { dataTour: 'program-profile-preview-notice' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'return-to-editor' } },
        },
        {
            id: 'return-to-editor',
            phase: 'guidance',
            title: 'Return to the editor to make changes',
            titleFil: 'Bumalik sa editor para mag-update',
            text: 'Use the editor page for any separately authorized work; this guide does not reveal profile content or operate controls.',
            textFil: 'Gamitin ang Back to editor button kung may babaguhin o ipa-publish sa authorized editor; guide lang ito at hindi gumagalaw ng controls.',
            emotion: 'talking-presenting',
            target: { dataTour: 'program-profile-preview-actions' },
            advance: { kind: 'next', destination: { kind: 'complete' } },
        },
    ]);
}
