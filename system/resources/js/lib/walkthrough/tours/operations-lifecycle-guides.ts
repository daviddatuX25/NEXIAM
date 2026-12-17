import type { TourDefinition, TourDestination, TourDomain, TourPersona, TourStep } from '../types';

const done: TourDestination = { kind: 'complete' };

function makeGuide(
    id: string,
    title: string,
    domain: TourDomain,
    steps: readonly TourStep[],
    options: { revision?: number; persona?: TourPersona; allowAskAi?: boolean } = {},
): TourDefinition {
    return {
        id,
        revision: options.revision ?? 2,
        title,
        domain,
        persona: options.persona ?? 'staff-copilot',
        start: steps[0]?.id ?? 'overview',
        ...(options.allowAskAi !== undefined ? { allowAskAi: options.allowAskAi } : {}),
        steps,
    };
}

function deniedGuide(
    id: string,
    title: string,
    domain: TourDomain,
    message: string,
    messageFil?: string,
): TourDefinition {
    return makeGuide(
        id,
        title,
        domain,
        [
            {
                id: 'unavailable',
                phase: 'overview',
                title: 'Access unavailable',
                titleFil: 'Hindi available ang access',
                text: message,
                ...(messageFil ? { textFil: messageFil } : {}),
                emotion: 'thinking',
                speechMode: 'typewriter',
                advance: { kind: 'next', destination: done },
            },
        ],
        { revision: 3 },
    );
}

// ---------------------------------------------------------------------------
// 1. Communications: Announcement Form, Homepage Studio, Policy Form, Inquiry Thread
// ---------------------------------------------------------------------------

export interface CommunicationsAnnouncementFormContext {
    readonly mode: 'create' | 'edit';
    readonly pageState?: 'ready' | 'denied';
    readonly status?: string | null;
    readonly canSave?: boolean;
    readonly hasPublishers?: boolean;
    readonly hasConflict?: boolean;
}

export function buildCommunicationsAnnouncementFormGuide(
    ctx: CommunicationsAnnouncementFormContext,
): TourDefinition {
    const id = ctx.mode === 'edit' ? 'page:Communications/Edit' : 'page:Communications/Create';
    const title = ctx.mode === 'edit' ? 'Edit Announcement Guide' : 'Create Announcement Guide';

    if (ctx.pageState === 'denied') {
        return deniedGuide(
            id,
            title,
            'setup',
            'This announcement editor is not available under your current access. This guide cannot grant authoring or publishing authority.',
            'Hindi available ang announcement editor na ito sa current access mo.',
        );
    }

    const isWithdrawn = ctx.status === 'withdrawn';
    const isPublished = ctx.status === 'published';

    const overviewText =
        ctx.mode === 'create'
            ? ctx.hasPublishers === false
                ? 'No authorized publishing sources are currently available to this account. Review the notice structure here, and request publishing scope if needed.'
                : 'Use this form to draft an official announcement for an authorized office or academic program. Saving creates a draft without publishing it.'
            : isWithdrawn
              ? 'This announcement has been withdrawn and is read-only. Its content and revision history remain preserved for auditability.'
              : isPublished
                ? 'You are reviewing a published announcement. Saving changes records an attributable correction revision when you hold publish authority.'
                : 'Review and update this draft announcement. Changes remain unpublished until explicitly published from the Announcements list.';

    const saveText =
        ctx.canSave === false
            ? 'Save controls are currently disabled for this announcement state or account capability. Review the status banner above the form.'
            : isPublished
              ? 'Use Save correction after checking the preview and schedule window. Revision history tracks each saved update.'
              : 'Use Save draft or Save announcement when ready. Publication happens separately from the Announcements workspace.';

    return makeGuide(id, title, 'setup', [
        {
            id: 'overview',
            phase: 'overview',
            title: ctx.mode === 'edit' ? 'Announcement editing' : 'Draft an announcement',
            titleFil: ctx.mode === 'edit' ? 'Kamusta! I-edit ang Announcement' : 'Kamusta! Gumawa ng Announcement Draft',
            text: overviewText,
            textFil: 'Kamusta! Kuya Xiam here. Dito ka gagawa o mag-a-update ng announcement draft; hindi pa ito live sa public habang hindi pa published.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'announcement-content-section', scopeKey: id },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'scope-and-content' } },
        },
        {
            id: 'scope-and-content',
            phase: 'concept',
            title: 'Source, delivery target, and plain text',
            titleFil: 'I-check ang live preview ng notice',
            text: 'Select the issuing source and delivery target (institutional general bulletin or a specific program). Subject, summary, and full body are plain text and shown in the live preview.',
            textFil: 'Silipin sa live preview panel kung tama ang issuing office, target program, at formatted text bago i-save.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: { dataTour: 'announcement-preview-section', scopeKey: id },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'publication-settings' } },
        },
        {
            id: 'publication-settings',
            phase: 'workflow',
            title: 'Schedule settings and saving',
            titleFil: 'Schedule settings at pag-save',
            text: `${saveText} Optional start and end timestamps control visibility once published.`,
            textFil: 'I-set ang optional visibility schedule dito at i-save bilang draft—sa Announcements list pa rin ginagawa ang actual publish.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: 'announcement-publication-section', scopeKey: id },
            advance: { kind: 'next', destination: done },
        },
    ]);
}

export interface CommunicationsHomepageContext {
    readonly pageState?: 'ready' | 'denied';
    readonly activeTab?: 'hero' | 'stories';
    readonly previewMode?: 'draft' | 'live';
    readonly storiesCount?: number;
}

export function buildCommunicationsHomepageGuide(
    ctx: CommunicationsHomepageContext = {},
): TourDefinition {
    const id = 'page:Communications/Homepage/Index';
    if (ctx.pageState === 'denied') {
        return deniedGuide(
            id,
            'Homepage Studio Guide',
            'setup',
            'Homepage Studio is not available under your current access. Public homepage content remains unchanged.',
            'Hindi available ang Homepage Studio sa current access mo; walang nagbago sa live public homepage.',
        );
    }

    const tabLabel = ctx.activeTab === 'stories' ? 'Campus Stories' : 'Hero Banner';
    const storiesCount = ctx.storiesCount ?? 0;
    const editorText =
        ctx.activeTab === 'stories'
            ? `You are viewing Campus Stories (${storiesCount} ${storiesCount === 1 ? 'story' : 'stories'} listed). You can create, reorder, edit, or toggle story visibility; uploading an image stages it until you save the story.`
            : 'You are viewing the Hero Banner editor. Set the eyebrow, headline, introduction, badge, and photo; uploading an image stages it until you click Save hero.';

    const previewText =
        ctx.previewMode === 'live'
            ? 'Live Page (/) displays the currently saved public homepage inside desktop or mobile viewports. Previewing never saves or publishes unsaved edits.'
            : 'Instant Draft previews your unsaved changes as you type. Switch to Live Page (/) after saving to verify the published public homepage.';

    return makeGuide(id, 'Homepage Studio Guide', 'setup', [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Homepage Studio',
            titleFil: 'Kamusta! Homepage Studio',
            text: 'Manage the institutional public homepage hero banner and campus stories from this workspace. Previewing changes does not update the live site until you explicitly save.',
            textFil: 'Kamusta! Kuya Xiam here. Dito mina-manage ang hero banner at campus stories ng public homepage; hindi mag-a-update ang live site hangga’t hindi naka-save.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'communications-homepage-heading', scopeKey: id },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'editor-sections' } },
        },
        {
            id: 'editor-sections',
            phase: 'workflow',
            title: `${tabLabel} editor`,
            titleFil: `${tabLabel} Editor Panel`,
            text: editorText,
            textFil: 'I-edit dito ang active section fields o campus stories; staged lang muna ang uploaded images hangga’t hindi mo sino-save.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: 'communications-homepage-editor', scopeKey: id },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'preview-modes' } },
        },
        {
            id: 'preview-modes',
            phase: 'guidance',
            title: 'Draft vs. live preview',
            titleFil: 'Instant Draft vs Live Page Preview',
            text: previewText,
            textFil: 'Gamitin ang preview panel para makita ang Instant Draft o ang current Live Page layout sa desktop at mobile.',
            emotion: 'thumbs-up',
            speechMode: 'typewriter',
            target: { dataTour: 'communications-homepage-preview', scopeKey: id },
            advance: { kind: 'next', destination: done },
        },
    ]);
}

export interface CommunicationsPolicyFormContext {
    readonly mode: 'create' | 'edit';
    readonly pageState?: 'ready' | 'denied';
    readonly status?: string | null;
    readonly canSave?: boolean;
    readonly canSaveAndPublish?: boolean;
}

export function buildCommunicationsPolicyFormGuide(
    ctx: CommunicationsPolicyFormContext,
): TourDefinition {
    const id =
        ctx.mode === 'edit'
            ? 'page:Communications/Policies/Edit'
            : 'page:Communications/Policies/Create';
    const title = 'Public Policies Guide';

    if (ctx.pageState === 'denied') {
        return deniedGuide(
            id,
            title,
            'setup',
            'This public policy form is unavailable under your current access.',
            'Hindi available ang public policy form na ito sa current access mo.',
        );
    }

    const isWithdrawn = ctx.status === 'withdrawn';
    const overviewText = isWithdrawn
        ? 'This policy was withdrawn and is read-only. Create a new policy to issue a replacement; internal staff procedures and FAQs remain separate workspaces.'
        : ctx.mode === 'edit'
          ? 'Review and edit this public policy. Saving a draft updates the draft revision without altering any currently published document.'
          : 'Draft a public policy for an authorized office or program. Internal staff procedures and FAQs are managed separately.';

    const publishText = ctx.canSaveAndPublish
        ? 'Publish after saving is optional, defaults to off, and commits the exact saved text atomically when checked. Designating an Application Privacy Policy remains a separate step on the policy list.'
        : 'Save draft keeps the public version unchanged; an authorized publisher can publish the saved revision separately from the Public Policies list.';

    return makeGuide(id, title, 'setup', [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Public policy lifecycle',
            titleFil: 'Kamusta! Public Policies Workspace',
            text: overviewText,
            textFil: 'Kamusta! Kuya Xiam here. Gamit dito ang public-policy lifecycle, hiwalay sa internal procedures at FAQs.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'policy-workspace-tabs', scopeKey: id },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'details-and-history' } },
        },
        {
            id: 'details-and-history',
            phase: 'concept',
            title: 'Issuer, placement, and version history',
            titleFil: 'I-check ang issuer, placement, at policy text',
            text: 'Check the issuing office or program, public placement, title, and plain-text policy body. Immutable revision history stays visible beside the editor.',
            textFil: 'I-verify ang issuing office, placement, at policy body dito—hindi pa nababago ang live version habang draft save lang.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: { dataTour: 'policy-details-section', scopeKey: id },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'explicit-publication' } },
        },
        {
            id: 'explicit-publication',
            phase: 'guidance',
            title: 'Explicit publication',
            titleFil: 'Version history at explicit publish',
            text: publishText,
            textFil: 'Nasa aside panel ang revision history; optional ang Publish after saving at available lang sa authorized publishers.',
            emotion: 'thumbs-up',
            speechMode: 'typewriter',
            target: { dataTour: 'policy-history-aside', scopeKey: id },
            advance: { kind: 'next', destination: done },
        },
    ]);
}

export interface AdmissionInquiryThreadContext {
    readonly pageState?: 'ready' | 'denied' | 'empty';
    readonly hasSelectedThread?: boolean;
    readonly listMode?: boolean;
}

export function buildAdmissionInquiryThreadGuide(
    ctx: AdmissionInquiryThreadContext = {},
): TourDefinition {
    const id = 'page:Admission/Inquiries/Show';
    if (ctx.pageState === 'denied') {
        return deniedGuide(
            id,
            'Office Inquiry Thread Guide',
            'admissions',
            'This office inquiry thread is not available under your current access. The guide cannot disclose restricted messages.',
            'Hindi available ang inquiry thread na ito sa current access mo.',
        );
    }

    return makeGuide(id, 'Office Inquiry Thread Guide', 'admissions', [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Authorized inquiry thread',
            titleFil: 'Kamusta! Office Inquiry Thread',
            text: 'Review the authorized conversation history for this office inquiry. Message collections keep separate participants and permissions, and replies do not alter admission or academic decisions.',
            textFil: 'Kamusta! Kuya Xiam here. Dito makikita ang authorized thread header at details; hiwalay ito sa official admission verdicts.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'messages-thread-header', scopeKey: id },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'audience-safety' } },
        },
        {
            id: 'audience-safety',
            phase: 'concept',
            title: 'Verify audience and privacy',
            titleFil: 'I-check ang participants at privacy',
            text: 'Check who can read the thread before composing a reply. Never share credentials, access keys, raw scores, or unrelated applicant data.',
            textFil: 'I-verify kung sino ang nakakabasa sa conversation pane bago mag-reply; huwag mag-paste ng passwords, keys, o scores.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: { dataTour: 'messages-conversation', scopeKey: id },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'reply-controls' } },
        },
        {
            id: 'reply-controls',
            phase: 'guidance',
            title: 'Navigating and replying',
            titleFil: 'Pag-switch ng thread at pag-reply',
            text: 'Use the page reply controls only when ready to send; this guide never composes or submits messages. Use Back on narrow screens to return to the inbox list.',
            textFil: 'Gamitin ang reply box kapag ready ka na mag-send, o i-click ang Back sa mobile para bumalik sa inbox list.',
            emotion: 'thumbs-up',
            speechMode: 'typewriter',
            target: ctx.hasSelectedThread && !ctx.listMode ? undefined : { dataTour: 'messages-inbox-pane', scopeKey: id },
            advance: { kind: 'next', destination: done },
        },
    ]);
}

// ---------------------------------------------------------------------------
// 2. Consultation: Session Create/Edit, Session Show, Waitlist, Online Encounter, CmiPreparation
// ---------------------------------------------------------------------------

export interface ConsultationSessionFormContext {
    readonly mode: 'create' | 'edit';
    readonly pageState?: 'ready' | 'denied';
    readonly bookingMode?: string;
    readonly autoAssignEnabled?: boolean;
    readonly sessionCode?: string | null;
    readonly isDirty?: boolean;
}

export function buildConsultationSessionFormGuide(
    ctx: ConsultationSessionFormContext,
): TourDefinition {
    const id =
        ctx.mode === 'edit'
            ? 'page:Consultation/ConsultationSessionEdit'
            : 'page:Consultation/ConsultationSessionCreate';
    const title =
        ctx.mode === 'edit'
            ? 'Edit Release Day Session Guide'
            : 'Schedule Release Day Session Guide';

    if (ctx.pageState === 'denied') {
        return deniedGuide(
            id,
            title,
            'consultation',
            'This Release Day session form is unavailable under your current access.',
            'Hindi available ang Release Day session form na ito sa current access mo.',
        );
    }

    const modeSummary =
        ctx.bookingMode === 'open_for_reservation'
            ? 'Self-booking allows result-ready applicants to reserve a slot once the session is published.'
            : `Staff-only restricts slot placement to Guidance staff${ctx.autoAssignEnabled ? ', and Auto-Assign is currently enabled for remaining draft seats' : ''}.`;
    const modeSummaryFil =
        ctx.bookingMode === 'open_for_reservation'
            ? 'Sa Self-booking, pwede nang mag-reserve ng slot ang result-ready applicants kapag published na ang session.'
            : `Sa Staff-only, Guidance staff lang ang pwedeng mag-assign${ctx.autoAssignEnabled ? ', at naka-ON ang Auto-Assign para sa remaining draft seats' : ''}.`;
    const safeTarget = (dataTour: string) =>
        ctx.isDirty ? undefined : { dataTour, scopeKey: id };

    return makeGuide(
        id,
        title,
        'consultation',
        [
            {
                id: 'overview',
                phase: 'overview',
                title:
                    ctx.mode === 'edit'
                        ? `Editing ${ctx.sessionCode ?? 'draft Release Day session'}`
                        : 'Create a Release Day session',
                titleFil:
                    ctx.mode === 'edit'
                        ? `I-edit ang ${ctx.sessionCode ?? 'Draft Release Day Session'}`
                        : 'Gumawa ng Release Day Session',
                text:
                    ctx.mode === 'edit'
                        ? 'Update schedule, venue, and booking settings for this draft Release Day session. Changes are previewed in the Session Configuration panel before saving.'
                        : 'Configure the academic year, room, session code, date/time, and booking mode for a new Release Day counseling session.',
                textFil:
                    ctx.mode === 'edit'
                        ? 'I-update ang schedule, room, at booking settings ng draft Release Day session na ito. Makikita sa Session Configuration panel ang live summary bago mag-Save.'
                        : 'I-set dito ang Academic year, Room, Session code, scheduled date & time, at booking mode para sa bagong Release Day session.',
                emotion: 'hi',
                speechMode: 'typewriter',
                target: safeTarget('consultation-session-form-fields'),
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'booking-mode' } },
            },
            {
                id: 'booking-mode',
                phase: 'concept',
                title: 'Venue capacity and booking mode',
                titleFil: 'Booking Mode & Auto-Assign',
                text: `Room selection sets seat capacity. ${modeSummary}`,
                textFil: `Ang napiling Room ang nagse-set ng seat capacity. ${modeSummaryFil}`,
                emotion: 'thinking',
                speechMode: 'typewriter',
                target: safeTarget('consultation-session-booking-mode'),
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'draft-lifecycle' } },
            },
            {
                id: 'draft-lifecycle',
                phase: 'guidance',
                title: 'Save as draft before publishing',
                titleFil: 'I-verify sa Session Configuration at Save',
                text: 'Review the live Session Configuration panel before saving. Saving stores a Draft session; explicitly publish the schedule from the session detail page when ready for applicants.',
                textFil: 'I-check muna ang Session Configuration panel sa kanan bago mag-Save. Naka-Draft muna ang session hanggang i-publish mo sa session details page.',
                emotion: 'thumbs-up',
                speechMode: 'typewriter',
                target: safeTarget('consultation-session-preview'),
                advance: { kind: 'next', destination: done },
            },
        ],
        { revision: 3 },
    );
}

export interface ConsultationSessionShowContext {
    readonly pageState?: 'ready' | 'denied';
    readonly sessionCode?: string | null;
    readonly status?: string | null;
    readonly bookingMode?: string | null;
    readonly assignedCount?: number;
    readonly capacity?: number | null;
    readonly isPublishable?: boolean;
    readonly publishBlockReason?: string | null;
}

export function buildConsultationSessionShowGuide(
    ctx: ConsultationSessionShowContext = {},
): TourDefinition {
    const id = 'page:Consultation/ConsultationSessionShow';
    if (ctx.pageState === 'denied') {
        return deniedGuide(
            id,
            'Release Day Session Guide',
            'consultation',
            'This Release Day session is not available under your current access.',
            'Hindi available ang Release Day session na ito sa current access mo.',
        );
    }

    const codeLabel = ctx.sessionCode ? `Session ${ctx.sessionCode}` : 'This Release Day session';
    const statusLabel = ctx.status ?? 'draft';
    const assigned = ctx.assignedCount ?? 0;
    const capText = ctx.capacity ? ` of ${ctx.capacity} seats` : '';
    const capTextFil = ctx.capacity ? ` sa ${ctx.capacity} seats` : '';

    const lifecycleText =
        statusLabel === 'draft'
            ? ctx.isPublishable
                ? 'This draft session meets publish requirements. Use Publish only when the venue, schedule, and assigned roster are ready.'
                : `Publishing is currently blocked${ctx.publishBlockReason ? `: ${ctx.publishBlockReason}` : ' until required session details are complete'}.`
            : statusLabel === 'published' || statusLabel === 'in_progress'
              ? 'This session is active for Release Day. Official roster documents can be printed, and Complete session closes the schedule once encounters finish.'
              : `This session is ${statusLabel}. Past roster records remain preserved for auditability.`;
    const lifecycleTextFil =
        statusLabel === 'draft'
            ? ctx.isPublishable
                ? 'Pwede nang i-publish ang draft session na ito. Gamitin ang Publish button kapag ready na ang room, schedule, at roster.'
                : `Hindi pa pwedeng i-publish${ctx.publishBlockReason ? `: ${ctx.publishBlockReason}` : ' hanggang makumpleto ang required details'}.`
            : statusLabel === 'published' || statusLabel === 'in_progress'
              ? 'Active na ang session para sa Release Day. Pwede nang mag-print ng official rosters o i-click ang Complete session kapag tapos na.'
              : `Naka-${statusLabel} status na ang session na ito at preserved na para sa auditability.`;

    return makeGuide(
        id,
        'Release Day Session Guide',
        'consultation',
        [
            {
                id: 'overview',
                phase: 'overview',
                title: 'Session summary & capacity',
                titleFil: 'Session Summary & Capacity',
                text: `${codeLabel} is currently ${statusLabel} with ${assigned} assigned ${assigned === 1 ? 'applicant' : 'applicants'}${capText}.`,
                textFil: `Ang ${codeLabel} ay naka-${statusLabel} ngayon at may ${assigned} assigned ${assigned === 1 ? 'applicant' : 'applicants'}${capTextFil}.`,
                emotion: 'hi',
                speechMode: 'typewriter',
                target: { dataTour: 'consultation-session-overview', scopeKey: id },
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'roster-workflow' } },
            },
            {
                id: 'roster-workflow',
                phase: 'workflow',
                title: 'Roster management & documents',
                titleFil: 'Assigned Applicants & Roster Controls',
                text: 'Search, select, or reassign applicants using the roster controls below without exposing individual records in this guide. Official session rosters unlock for printing once published.',
                textFil: 'Pwede kang mag-search o mag-reassign ng applicants sa roster table sa baba. Magbubukas din ang official roster printing kapag published na ang session.',
                emotion: 'talking-presenting',
                speechMode: 'typewriter',
                target: { dataTour: 'consultation-session-roster', scopeKey: id },
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'lifecycle-controls' } },
            },
            {
                id: 'lifecycle-controls',
                phase: 'guidance',
                title: 'Session lifecycle actions',
                titleFil: 'Publish, Print & Session Controls',
                text: lifecycleText,
                textFil: lifecycleTextFil,
                emotion: 'thumbs-up',
                speechMode: 'typewriter',
                target: { dataTour: 'consultation-session-actions', scopeKey: id },
                advance: { kind: 'next', destination: done },
            },
        ],
        { revision: 3 },
    );
}

export interface ConsultationWaitlistContext {
    readonly pageState?: 'ready' | 'denied';
    readonly readiness?: string | null;
    readonly totalCount?: number;
    readonly visibleCount?: number;
    readonly readyCount?: number;
    readonly notReadyCount?: number;
    readonly canManage?: boolean;
}

export function buildConsultationWaitlistGuide(
    ctx: ConsultationWaitlistContext = {},
): TourDefinition {
    const id = 'page:Consultation/Waitlist';
    if (ctx.pageState === 'denied') {
        return deniedGuide(
            id,
            'Release Day Waitlist Guide',
            'consultation',
            'The Release Day waitlist is unavailable under your current access.',
            'Hindi available ang Release Day Waitlist sa current access mo.',
        );
    }

    const total = ctx.totalCount ?? ctx.visibleCount ?? 0;
    const readyText =
        typeof ctx.readyCount === 'number' && typeof ctx.notReadyCount === 'number'
            ? ` Current counts show ${ctx.readyCount} ready for Release Day and ${ctx.notReadyCount} not yet ready.`
            : '';
    const readyTextFil =
        typeof ctx.readyCount === 'number' && typeof ctx.notReadyCount === 'number'
            ? ` May ${ctx.readyCount} ready for Release Day at ${ctx.notReadyCount} not yet ready sa current counts.`
            : '';

    const manageText = ctx.canManage
        ? 'When your account has scheduling authority, select eligible ready applicants and confirm a target Release Day session.'
        : 'Scheduling mutation controls are not enabled for your current account view.';
    const manageTextFil = ctx.canManage
        ? 'Kung may scheduling permission ka, piliin ang eligible ready applicants at i-assign sa target Release Day session.'
        : 'View-only ang page na ito para sa current account mo.';

    return makeGuide(
        id,
        'Release Day Waitlist Guide',
        'consultation',
        [
            {
                id: 'overview',
                phase: 'overview',
                title: 'Applicant Waitlist & Pool',
                titleFil: 'Waitlist Overview & Readiness',
                text: `This pool tracks ${total} ${total === 1 ? 'applicant' : 'applicants'} awaiting Release Day scheduling.${readyText}`,
                textFil: `Sini-show ng pool na ito ang ${total} ${total === 1 ? 'applicant' : 'applicants'} na naghihintay ng Release Day schedule.${readyTextFil}`,
                emotion: 'hi',
                speechMode: 'typewriter',
                target: { dataTour: 'consultation-waitlist-scope', scopeKey: id },
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'readiness-concept' } },
            },
            {
                id: 'readiness-concept',
                phase: 'concept',
                title: 'Waitlist is not an appointment',
                titleFil: 'Filters & Pool List',
                text: `Appearing in the waitlist or pool does not confirm a Release Day appointment. Use readiness tabs, program, and blocker filters to inspect the pool. ${manageText}`,
                textFil: `Ang pagiging nasa Waitlist ay hindi pa confirmed appointment. Gamitin ang readiness tabs, program, at blocker filters para tingnan ang status. ${manageTextFil}`,
                emotion: 'thinking',
                speechMode: 'typewriter',
                target: { dataTour: 'consultation-waitlist-pool', scopeKey: id },
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'assignment-workflow' } },
            },
            {
                id: 'assignment-workflow',
                phase: 'guidance',
                title: 'Return to Release Day Scheduling',
                titleFil: 'Balik sa Release Day Sessions',
                text: 'Use Back to Sessions anytime to return to the Release Day Scheduling list, check session occupancy, or publish schedules.',
                textFil: 'I-click ang Back to Sessions anytime para bumalik sa Release Day Scheduling board at i-check ang session slots o mag-publish.',
                emotion: 'thumbs-up',
                speechMode: 'typewriter',
                target: { dataTour: 'consultation-waitlist-actions', scopeKey: id },
                advance: { kind: 'next', destination: done },
            },
        ],
        { revision: 3 },
    );
}

export interface ConsultationOnlineEncounterContext {
    readonly pageState?: 'ready' | 'denied';
    readonly canControl?: boolean;
    readonly hasScoreSummary?: boolean;
    readonly isConnected?: boolean;
}

export function buildConsultationOnlineEncounterGuide(
    ctx: ConsultationOnlineEncounterContext = {},
): TourDefinition {
    const id = 'page:Consultation/OnlineEncounter';
    if (ctx.pageState === 'denied') {
        return deniedGuide(
            id,
            'Online Consultation Guide',
            'consultation',
            'This online consultation room is unavailable under your current access.',
            'Hindi available ang online consultation room na ito sa current access mo.',
        );
    }

    const scoreText = ctx.hasScoreSummary
        ? 'The sidebar displays the applicant’s finalized score summary for advising reference.'
        : 'No finalized score summary is currently shown in the sidebar for this appointment.';
    const scoreTextFil = ctx.hasScoreSummary
        ? 'Makikita sa sidebar ang finalized score summary ng applicant para sa advising reference.'
        : 'Walang finalized score summary na naka-display sa sidebar para sa appointment na ito.';

    const controlText = ctx.canControl
        ? 'Counselor controls let you admit participants from the lobby, mute or remove participants, end the conference, or open the consultation decision in a separate tab.'
        : 'Participant view is active; host moderation and conference-closing controls are restricted to authorized counselors.';
    const controlTextFil = ctx.canControl
        ? 'Sa Counselor controls, pwede kang mag-admit mula sa lobby, mag-mute/remove ng participants, mag-End Conference, o magbukas ng decision tab.'
        : 'Participant view ang active; naka-restrict sa authorized counselors ang host moderation controls.';

    return makeGuide(
        id,
        'Online Consultation Guide',
        'consultation',
        [
            {
                id: 'overview',
                phase: 'overview',
                title: 'Online consultation room',
                titleFil: 'Online Consultation Room',
                text: 'This workspace hosts the live Release Day video encounter. This guide never exposes session tokens, interrupts media, or triggers call controls.',
                textFil: 'Dito ginaganap ang live Release Day video consultation. Hindi nagpapakita ng tokens, hindi nagpuputol ng call, at hindi nagki-click ng controls ang guide na ito.',
                emotion: 'hi',
                speechMode: 'typewriter',
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'candidate-sidebar' } },
            },
            {
                id: 'candidate-sidebar',
                phase: 'concept',
                title: 'Applicant & score context',
                titleFil: 'Applicant & Score Summary',
                text: `${scoreText} Keep private counseling notes and applicant details confidential during screen sharing.`,
                textFil: `${scoreTextFil} Panatilihing confidential ang counseling notes at applicant details habang naka-screen share.`,
                emotion: 'thinking',
                speechMode: 'typewriter',
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'counselor-controls' } },
            },
            {
                id: 'counselor-controls',
                phase: 'guidance',
                title: 'Conference & decision controls',
                titleFil: 'Conference & Decision Controls',
                text: `${controlText} Ending the conference returns you to the Release Day workspace.`,
                textFil: `${controlTextFil} Kapag tapos na, ibabalik ka ng End Conference sa Release Day workspace.`,
                emotion: 'thumbs-up',
                speechMode: 'typewriter',
                advance: { kind: 'next', destination: done },
            },
        ],
        { revision: 3, allowAskAi: false },
    );
}

export interface ConsultationCmiPreparationContext {
    readonly pageState?: 'ready' | 'denied';
    readonly isProtected?: boolean;
}

export function buildConsultationCmiPreparationGuide(
    ctx: ConsultationCmiPreparationContext = {},
): TourDefinition {
    const id = 'consultation-cmi-preparation';
    if (ctx.pageState === 'denied') {
        return deniedGuide(
            id,
            'CMI Preparation Guide',
            'consultation',
            'CMI preparation is unavailable under your current access.',
            'Hindi available ang CMI Preparation sa current access mo.',
        );
    }

    const target = ctx.isProtected
        ? undefined
        : { dataTour: 'cmi-preparation-status', scopeKey: 'cmi-preparation' };

    return makeGuide(
        id,
        'CMI Preparation Guide',
        'consultation',
        [
            {
                id: 'overview',
                phase: 'overview',
                title: 'CMI preparation status',
                titleFil: 'CMI Preparation Overview',
                text: 'This overview shows counts for assigned student-course pairs on this page. Reading, refreshing, and changing pages never start CMI preparation automatically.',
                textFil: 'Ipinapakita dito ang counts ng assigned student-course pairs sa page na ito. Hindi kailanman nag-i-start mag-isa ang CMI preparation sa pag-browse o pag-refresh.',
                emotion: 'hi',
                speechMode: 'typewriter',
                target,
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'preview-pairs' } },
            },
            {
                id: 'preview-pairs',
                phase: 'workflow',
                title: 'Explicit pair selection & preview',
                titleFil: 'Pagpili at Preview ng Exact Pairs',
                text: 'Expand a student below, select eligible student-course pairs, and run Preview exact pairs to confirm the exact set before submitting preparation.',
                textFil: 'I-expand ang student sa baba, piliin ang eligible student-course pairs, at i-click ang Preview exact pairs bago mag-submit.',
                emotion: 'talking-presenting',
                speechMode: 'typewriter',
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'sensitive-work' } },
            },
            {
                id: 'sensitive-work',
                phase: 'guidance',
                title: 'Task-local privacy guard',
                titleFil: 'Privacy & Active Task Guard',
                text: 'Student identities, course details, exact pair previews, and uncertain-outcome reviews stay on the page and are never spotlighted. Close this guide before starting a protected task.',
                textFil: 'Hindi naka-spotlight ang student names, course details, at exact previews. I-close ang guide bago mag-process ng protected CMI task.',
                emotion: 'thinking',
                speechMode: 'typewriter',
                advance: { kind: 'next', destination: done },
            },
        ],
        { revision: 2, allowAskAi: false },
    );
}

// ---------------------------------------------------------------------------
// 3. Examination: Direct Assessment Create
// ---------------------------------------------------------------------------

export interface DirectAssessmentCreateContext {
    readonly pageState?: 'ready' | 'denied';
    readonly cyclesCount?: number;
    readonly kitVersionsCount?: number;
    readonly eligibleCount?: number;
    readonly selectedCount?: number;
    readonly isDirty?: boolean;
}

export function buildDirectAssessmentCreateGuide(
    ctx: DirectAssessmentCreateContext = {},
): TourDefinition {
    const id = 'page:Examination/DirectAssessment/Create';
    if (ctx.pageState === 'denied') {
        return deniedGuide(
            id,
            'Direct Assessment Session Guide',
            'examinations',
            'Direct assessment creation is unavailable under your current access.',
            'Hindi available ang Direct Assessment sa current access mo.',
        );
    }

    const cycles = ctx.cyclesCount ?? 0;
    const kits = ctx.kitVersionsCount ?? 0;
    const eligible = ctx.eligibleCount ?? 0;
    const selected = ctx.selectedCount ?? 0;
    const safeTarget = (dataTour: string) =>
        ctx.isDirty ? undefined : { dataTour, scopeKey: id };

    return makeGuide(
        id,
        'Direct Assessment Session Guide',
        'examinations',
        [
            {
                id: 'overview',
                phase: 'overview',
                title: 'Direct Assessment workflow',
                titleFil: 'Kamusta! Welcome sa Direct Assessment',
                text: 'Use this page to register walk-in or offline examinees directly into an attended session ready for Step 4: Scoring, bypassing room scheduling and live monitoring.',
                textFil: 'Gamitin ito para i-register ang walk-in o offline examinees diretso sa attended session para sa Step 4: Scoring — hindi na dadaan sa room scheduling at monitoring.',
                emotion: 'hi',
                speechMode: 'typewriter',
                target: safeTarget('direct-assessment-overview'),
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'session-inputs' } },
            },
            {
                id: 'session-inputs',
                phase: 'concept',
                title: 'Cycle, schedule, and locked Test Kit',
                titleFil: 'Academic Cycle, Time & Test Kit',
                text: `Select from ${cycles} academic ${cycles === 1 ? 'cycle' : 'cycles'}, set the assessment date and time window, and choose one of ${kits} locked Test Kit ${kits === 1 ? 'version' : 'versions'}.`,
                textFil: `Pumili mula sa ${cycles} academic ${cycles === 1 ? 'cycle' : 'cycles'}, i-set ang date/time, at pumili ng locked Test Kit mula sa ${kits} available ${kits === 1 ? 'version' : 'versions'}.`,
                emotion: 'thinking',
                speechMode: 'typewriter',
                target: safeTarget('direct-assessment-kit'),
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'applicant-pool' } },
            },
            {
                id: 'applicant-pool',
                phase: 'workflow',
                title: 'Registering eligible applicants',
                titleFil: 'Pumili ng Eligible Applicants',
                text: `${eligible} eligible ${eligible === 1 ? 'applicant is' : 'applicants are'} listed (${selected} currently selected). Creating the session marks selected candidates Attended so Test Administrators can encode scores immediately.`,
                textFil: `May ${eligible} eligible ${eligible === 1 ? 'applicant' : 'applicants'} sa listahan (${selected} ang naka-select). Pag-create ng session, automatic silang naka-Attended para ready na sa scoring.`,
                emotion: 'talking-presenting',
                speechMode: 'typewriter',
                target: safeTarget('direct-assessment-pool'),
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'submit-session' } },
            },
            {
                id: 'submit-session',
                phase: 'guidance',
                title: 'Confirm and create attended session',
                titleFil: 'Create Session & Next Step',
                text: 'Verify your selected applicants and Test Kit version, then click Create Session to hand off the batch to Scoring.',
                textFil: 'I-verify muna ang selected applicants at Test Kit version, tapos i-click ang Create Session para mapunta sa Scoring.',
                emotion: 'thumbs-up',
                speechMode: 'typewriter',
                target: safeTarget('direct-assessment-submit'),
                advance: { kind: 'next', destination: done },
            },
        ],
        { revision: 3 },
    );
}

// ---------------------------------------------------------------------------
// 4. Assessment: GradingSession, GradingScoreInput, OMR CameraSensor, Import/Review
// ---------------------------------------------------------------------------

export interface GradingSessionGuideContext {
    readonly pageState?: 'ready' | 'denied';
    readonly sessionCode?: string | null;
    readonly isFinalized?: boolean;
    readonly isFinalOnly?: boolean;
    readonly scoredCount?: number;
    readonly pendingCount?: number;
    readonly canFinalize?: boolean;
    readonly hasOmrUrl?: boolean;
}

export function buildGradingSessionGuide(
    ctx: GradingSessionGuideContext = {},
): TourDefinition {
    const id = 'page:Assessment/GradingSession';
    if (ctx.pageState === 'denied') {
        return deniedGuide(
            id,
            'Scoring Session Guide',
            'examinations',
            'This scoring session is unavailable under your current access.',
            'Hindi available ang scoring session na ito sa current access mo.',
        );
    }

    const code = ctx.sessionCode ? `Session ${ctx.sessionCode}` : 'This scoring session';
    const scored = ctx.scoredCount ?? 0;
    const pending = ctx.pendingCount ?? 0;
    const modeNote = ctx.isFinalOnly
        ? ' This Test Setup uses Final Scores Only: enter supplied aptitude scores and source references; raw conversion and OMR do not apply.'
        : ctx.hasOmrUrl
          ? ' Use Open scanner for optical sheet capture, or switch between Roster and Fast entry below.'
          : ' Switch between Roster and Fast entry below to inspect or encode applicant scores.';
    const modeNoteFil = ctx.isFinalOnly
        ? ' Naka-Final Scores Only ang Test Setup na ito: supplied aptitude scores at source references lang ang kailangan.'
        : ctx.hasOmrUrl
          ? ' Pwede mong gamitin ang Open scanner para sa OMR capture, o mag-Roster / Fast entry sa baba.'
          : ' Mag-switch between Roster at Fast entry sa baba para i-check o i-encode ang scores.';

    const finalizeText = ctx.isFinalized
        ? 'This session is Finalized. All scores are permanently locked and ready for Step 5: Release Scheduling.'
        : ctx.canFinalize
          ? 'All required scores are complete and Finalize grading is enabled. Finalizing locks scores permanently and hands off results to Release Scheduling.'
          : `${pending} ${pending === 1 ? 'applicant still requires' : 'applicants still require'} complete scores against the Test Setup before Finalize grading becomes available.`;
    const finalizeTextFil = ctx.isFinalized
        ? 'Finalized na ang session na ito — permanently locked na ang scores at ready na sa Step 5: Release Scheduling.'
        : ctx.canFinalize
          ? 'Kumpleto na ang scores at enabled na ang Finalize grading. I-click ito kapag verified na lahat para ma-lock at mapunta sa Release Scheduling.'
          : `May ${pending} ${pending === 1 ? 'applicant pa na kulang' : 'applicants pa na kulang'} ng scores sa Test Setup bago mag-enable ang Finalize grading.`;

    return makeGuide(
        id,
        'Scoring Session Guide',
        'examinations',
        [
            {
                id: 'overview',
                phase: 'overview',
                title: 'Session scoring progress',
                titleFil: 'Scoring Progress Overview',
                text: `${code} shows ${scored} scored and ${pending} not yet scored.${modeNote}`,
                textFil: `Sa ${code}, may ${scored} scored at ${pending} not yet scored.${modeNoteFil}`,
                emotion: 'hi',
                speechMode: 'typewriter',
                target: { dataTour: 'grading-session-progress', scopeKey: id },
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'entry-modes' } },
            },
            {
                id: 'entry-modes',
                phase: 'workflow',
                title: 'Roster & Fast entry modes',
                titleFil: 'Roster & Fast Entry Modes',
                text: 'Roster mode opens individual score-entry forms per examinee; Fast entry allows rapid tabular score input without leaving this page. Individual applicant rows remain excluded from spotlights.',
                textFil: 'Sa Roster mode, pwede mong buksan ang individual score-entry page ng bawat examinee; sa Fast entry, mabilis ang tabular encoding sa iisang page. Hindi naka-spotlight ang applicant rows.',
                emotion: 'talking-presenting',
                speechMode: 'typewriter',
                target: { dataTour: 'grading-session-mode', scopeKey: id },
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'finalization' } },
            },
            {
                id: 'finalization',
                phase: 'guidance',
                title: 'Finalizing the session',
                titleFil: 'Open Scanner & Finalize Grading',
                text: finalizeText,
                textFil: finalizeTextFil,
                emotion: ctx.isFinalized ? 'celebrating' : 'thumbs-up',
                speechMode: 'typewriter',
                target: { dataTour: 'grading-session-actions', scopeKey: id },
                advance: { kind: 'next', destination: done },
            },
        ],
        { revision: 3 },
    );
}

export interface GradingScoreInputContext {
    readonly pageState?: 'ready' | 'denied';
    readonly canWrite?: boolean;
    readonly isFinalized?: boolean;
    readonly isIndividualFrozen?: boolean;
    readonly isFinalOnly?: boolean;
    readonly hasScoringProfile?: boolean;
}

export function buildGradingScoreInputGuide(
    ctx: GradingScoreInputContext = {},
): TourDefinition {
    const id = 'page:Assessment/GradingScoreInput';
    if (ctx.pageState === 'denied') {
        return deniedGuide(
            id,
            'Score Entry Guide',
            'examinations',
            'Score entry is unavailable under your current access.',
            'Hindi available ang Score Entry sa current access mo.',
        );
    }

    const stateText = ctx.isFinalized
        ? 'This grading session is finalized, so scores are locked and read-only.'
        : ctx.isIndividualFrozen
          ? 'This individual applicant result is frozen; routine edits and clearing are locked while other examinees in the batch remain open.'
          : ctx.isFinalOnly
            ? 'This Test Setup accepts Final Scores Only. Enter required supplied aptitude outputs and source references.'
            : ctx.hasScoringProfile === false
              ? 'Select an exact locked Test Kit version and load its scoring profile before entering raw scores.'
              : 'Use this form to enter or verify raw aptitude scores for one examinee. Individual scores and fields are never highlighted by this guide.';
    const stateTextFil = ctx.isFinalized
        ? 'Finalized na ang session na ito, kaya locked at read-only na ang scores.'
        : ctx.isIndividualFrozen
          ? 'Naka-freeze ang individual result na ito; naka-lock ang routine edits habang open pa ang ibang examinees.'
          : ctx.isFinalOnly
            ? 'Naka-Final Scores Only ang Test Setup na ito. Ilagay ang supplied aptitude scores at source references.'
            : ctx.hasScoringProfile === false
              ? 'Pumili muna ng exact locked Test Kit version at i-load ang scoring profile bago mag-enter ng raw scores.'
              : 'Gamitin ang form na ito para mag-encode o mag-verify ng raw aptitude scores ng examinee. Hindi hina-highlight ng guide ang score fields.';

    const writeText =
        ctx.canWrite === false || ctx.isFinalized || ctx.isIndividualFrozen
            ? 'Editing controls are locked in the current state.'
            : 'Review entered values carefully before saving. Overriding an OMR-derived metric requires an explicit reason, and saving does not finalize the entire session.';
    const writeTextFil =
        ctx.canWrite === false || ctx.isFinalized || ctx.isIndividualFrozen
            ? 'Naka-lock ang editing controls sa current state na ito.'
            : 'I-review muna ang values bago mag-Save. Kailangan ng explicit reason kung mag-o-override ng OMR-derived metric, at hindi pa nito fina-finalize ang buong session.';

    return makeGuide(
        id,
        'Score Entry Guide',
        'examinations',
        [
            {
                id: 'overview',
                phase: 'overview',
                title: 'Individual score entry',
                titleFil: 'Individual Score Entry',
                text: stateText,
                textFil: stateTextFil,
                emotion: 'hi',
                speechMode: 'typewriter',
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'kit-binding' } },
            },
            {
                id: 'kit-binding',
                phase: 'concept',
                title: 'Test Kit & norm provenance',
                titleFil: 'Test Kit & Norm Provenance',
                text: 'Scores are bound to an exact locked Test Kit version and, for raw scoring, an approved Norm Package version. Derived composites compute according to the bound profile.',
                textFil: 'Naka-bind ang scores sa exact locked Test Kit version at approved Norm Package version (kung raw scoring). Automatic ang computation base sa bound profile.',
                emotion: 'thinking',
                speechMode: 'typewriter',
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'save-rules' } },
            },
            {
                id: 'save-rules',
                phase: 'guidance',
                title: 'Saving & OMR override rules',
                titleFil: 'Save & OMR Override Rules',
                text: writeText,
                textFil: writeTextFil,
                emotion: 'thumbs-up',
                speechMode: 'typewriter',
                advance: { kind: 'next', destination: done },
            },
        ],
        { revision: 3, allowAskAi: false },
    );
}

export interface OmrCameraSensorContext {
    readonly sensorState?: string;
    readonly hasPairingId?: boolean;
}

export function buildOmrCameraSensorGuide(
    ctx: OmrCameraSensorContext = {},
): TourDefinition {
    const id = 'page:Assessment/Omr/CameraSensor';
    const statusNote =
        ctx.sensorState === 'ready'
            ? 'This phone camera is currently connected to the desktop workstation.'
            : ctx.sensorState === 'error' || ctx.sensorState === 'paused'
              ? 'The camera connection is paused or needs attention. Use Reconnect camera to re-establish pairing.'
              : 'Enter the one-time six-character code displayed on your desktop OMR station and allow camera access.';
    const statusNoteFil =
        ctx.sensorState === 'ready'
            ? 'Naka-connect na ngayon ang phone camera sa desktop workstation.'
            : ctx.sensorState === 'error' || ctx.sensorState === 'paused'
              ? 'Naka-pause o may issue ang connection. Gamitin ang Reconnect camera para i-pair ulit.'
              : 'Ilagay ang one-time 6-character pair code mula sa desktop OMR station at i-allow ang camera permission.';

    return makeGuide(
        id,
        'Paired OMR Camera Guide',
        'examinations',
        [
            {
                id: 'overview',
                phase: 'overview',
                title: 'Remote OMR phone camera',
                titleFil: 'Remote OMR Phone Camera',
                text: 'This page turns a mobile browser into a paired camera sensor for the desktop OMR Capture workstation. Pairing codes and tokens are never repeated by this guide.',
                textFil: 'Ginagawang paired camera sensor ng page na ito ang phone browser mo para sa desktop OMR Capture workstation. Hindi kailanman inuulit ng guide ang pairing codes o tokens.',
                emotion: 'hi',
                speechMode: 'typewriter',
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'pairing-flow' } },
            },
            {
                id: 'pairing-flow',
                phase: 'workflow',
                title: 'Pairing & camera permission',
                titleFil: 'Pairing & Camera Permission',
                text: `${statusNote} Keep this page open and visible while capturing sheets.`,
                textFil: `${statusNoteFil} Panatilihing bukas at visible ang page na ito habang nag-i-scan ng sheets.`,
                emotion: 'searching-paper',
                speechMode: 'typewriter',
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'framing-recovery' } },
            },
            {
                id: 'framing-recovery',
                phase: 'guidance',
                title: 'Sheet framing & desktop control',
                titleFil: 'Sheet Framing & Desktop Control',
                text: 'Align the answer sheet under even lighting until the framing indicator shows ready. The authorized desktop workstation controls capture acceptance and grading.',
                textFil: 'Itapat ang answer sheet sa maliwanag na lugar hanggang maging ready ang framing indicator. Sa desktop workstation pa rin ang capture acceptance at grading.',
                emotion: 'thumbs-up',
                speechMode: 'typewriter',
                advance: { kind: 'next', destination: done },
            },
        ],
        { revision: 3, persona: 'exam-administrator-guide', allowAskAi: false },
    );
}

export interface ImportReviewGuideContext {
    readonly batchStatus?: string | null;
    readonly reviewMode?: string | null;
    readonly isRegistrar?: boolean;
    readonly isGuidance?: boolean;
    readonly canApprove?: boolean;
    readonly totalRows?: number;
    readonly pageState?: 'ready' | 'denied';
}

export function buildImportReviewGuide(
    ctx: ImportReviewGuideContext = {},
): TourDefinition {
    const id = 'page:Import/Review';
    if (ctx.pageState === 'denied') {
        return deniedGuide(
            id,
            'Import Batch Review Guide',
            'admissions',
            'This import batch review is unavailable under your current access.',
            'Hindi available ang Import Batch Review sa current access mo.',
        );
    }

    const roleScope = ctx.isRegistrar
        ? 'As Registrar, you verify applicant intake rows and consent checks without exposure to assessment scores.'
        : ctx.isGuidance
          ? 'As Guidance, you review score rows and status readiness before resuming or committing processing.'
          : 'You are reviewing staged spreadsheet rows within your assigned office authority.';
    const roleScopeFil = ctx.isRegistrar
        ? 'Bilang Registrar, ive-verify mo ang applicant intake rows at consent checks nang walang exposure sa assessment scores.'
        : ctx.isGuidance
          ? 'Bilang Guidance, nire-review mo ang score rows at status readiness bago ituloy o i-commit ang batch.'
          : 'Nire-review mo ang staged spreadsheet rows sa loob ng office authority mo.';

    const actionNote = ctx.canApprove
        ? 'Select eligible ready rows and confirm approval or rejection using explicit controls.'
        : ctx.batchStatus === 'pending_approval'
          ? 'This batch is waiting on Registrar approval before Guidance can continue score or session processing.'
          : 'Review displayed row statuses and error downloads; applicant row data is never spotlighted.';
    const actionNoteFil = ctx.canApprove
        ? 'Piliin ang eligible ready rows at gamitin ang explicit Approve o Reject controls.'
        : ctx.batchStatus === 'pending_approval'
          ? 'Naghihintay pa ng Registrar approval ang batch na ito bago maituloy ng Guidance ang score o session processing.'
          : 'I-review ang row statuses at error downloads; hindi naka-spotlight ang applicant row data.';

    const rowCountText = typeof ctx.totalRows === 'number'
        ? `This batch lists ${ctx.totalRows} total ${ctx.totalRows === 1 ? 'row' : 'rows'}.`
        : '';
    const rowCountTextFil = typeof ctx.totalRows === 'number'
        ? `May ${ctx.totalRows} total ${ctx.totalRows === 1 ? 'row' : 'rows'} sa batch na ito.`
        : '';

    return makeGuide(
        id,
        'Import Batch Review Guide',
        'admissions',
        [
            {
                id: 'overview',
                phase: 'overview',
                title: 'Scoped batch review',
                titleFil: 'Scoped Import Batch Review',
                text: `${roleScope} ${rowCountText}`.trim(),
                textFil: `${roleScopeFil} ${rowCountTextFil}`.trim(),
                emotion: 'hi',
                speechMode: 'typewriter',
                target: { dataTour: 'import-review-summary' },
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'batch-metadata' } },
            },
            {
                id: 'batch-metadata',
                phase: 'concept',
                title: 'Batch metadata and row checks',
                titleFil: 'Batch File Info & Row Checks',
                text: 'Check the source workbook, import type, total row count, and any row error downloads before selecting eligible rows. Individual applicant row details are never spotlighted.',
                textFil: 'I-check ang source filename, import type, total row count, at Download row errors kung may errors. Hindi naka-spotlight ang individual applicant rows.',
                emotion: 'thinking',
                speechMode: 'typewriter',
                target: { dataTour: 'import-review-batch-card', scopeKey: id },
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'workflow-guards' } },
            },
            {
                id: 'workflow-guards',
                phase: 'guidance',
                title: 'Approval, resume, and safety',
                titleFil: 'Approval, Resume & Safety Guards',
                text: `${actionNote} This guide never approves, rejects, or commits a batch on your behalf.`,
                textFil: `${actionNoteFil} Guide lang ito — hindi ito nag-a-approve, nagre-reject, o nagko-commit ng batch para sa iyo.`,
                emotion: 'thumbs-up',
                speechMode: 'typewriter',
                target: { dataTour: 'import-review-actions', scopeKey: id },
                advance: { kind: 'next', destination: done },
            },
        ],
        { revision: 3, allowAskAi: false },
    );
}
