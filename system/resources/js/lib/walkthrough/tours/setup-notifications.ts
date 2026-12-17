import type { TourDefinition, TourStep } from '../types';

type NoticeDeskContext = {
    readonly pageState?: 'ready' | 'denied';
    readonly noticeCount?: number;
    readonly draftCount?: number;
    readonly canManage?: boolean;
    readonly hasActiveCycle?: boolean;
    readonly overrideCount?: number;
};

type NotificationOverviewContext = {
    readonly pageState?: 'ready' | 'denied';
    readonly canManage?: boolean;
    readonly activeChannelCount?: number;
    readonly channelCount?: number;
    readonly visibleOccurrenceCount?: number;
    readonly totalOccurrenceCount?: number;
};

type OccurrenceContext = {
    readonly pageState?: 'ready' | 'denied';
    readonly status?: string;
    readonly deliveryCount?: number;
    readonly canRetry?: boolean;
    readonly hasRetryableFailure?: boolean;
    readonly hasUnknownOutcome?: boolean;
};

type MessageContext = {
    readonly pageState?: 'ready' | 'denied';
    readonly status?: string;
    readonly readOnly?: boolean;
    readonly supportsPdf?: boolean;
};

type DocumentContext = {
    readonly pageState?: 'ready' | 'denied';
    readonly status?: string;
    readonly previewCurrent?: boolean;
    readonly hasDraft?: boolean;
};
type TemplateInspectionContext = {
    readonly pageState?: 'ready' | 'denied';
    readonly authoringMode?: string;
    readonly canEdit?: boolean;
    readonly hasDraft?: boolean;
    readonly activeVersion?: number;
    readonly publishedVersionCount?: number;
    readonly isHistoricalInspection?: boolean;
};

const complete = { kind: 'complete' } as const;

function unavailable(id: string, title: string): TourDefinition {
    return {
        id,
        revision: 1,
        title,
        domain: 'setup',
        persona: 'staff-copilot',
        start: 'unavailable',
        allowAskAi: false,
        steps: [{
            id: 'unavailable',
            phase: 'guidance',
            title: 'Workspace unavailable',
            titleFil: 'Hindi available ang workspace',
            text: 'This workspace is not available under your current access. Follow the page’s access guidance or contact the responsible setup owner.',
            textFil: 'Hindi available ang workspace na ito sa current access mo. Sundin ang access notice o kontakin ang responsible setup owner.',
            emotion: 'thinking',
            advance: { kind: 'next', destination: complete },
        }],
    };
}

function guide(id: string, title: string, steps: TourStep[]): TourDefinition {
    return { id, revision: 1, title, domain: 'setup', persona: 'staff-copilot', start: steps[0]?.id ?? 'overview', allowAskAi: false, steps };
}

function safeCount(value: number | undefined): number | undefined {
    return typeof value === 'number' && Number.isFinite(value) ? Math.max(0, value) : undefined;
}

function denied(context: { readonly pageState?: string } | undefined): boolean {
    return context?.pageState === 'denied';
}

export function buildNotificationOverviewGuide(context?: NotificationOverviewContext): TourDefinition {
    const id = 'page:Setup/Notifications';
    if (denied(context)) return unavailable(id, 'Email & Notifications Guide');
    const active = safeCount(context?.activeChannelCount);
    const channels = safeCount(context?.channelCount);
    const visible = safeCount(context?.visibleOccurrenceCount);
    const total = safeCount(context?.totalOccurrenceCount);
    const channelText = active !== undefined && channels !== undefined
        ? `${active} of ${channels} system delivery channels are active.`
        : 'The channel panel shows system-level email, applicant inbox, and staff alert availability.';
    const activityText = visible !== undefined && total !== undefined
        ? `${visible} ${visible === 1 ? 'occurrence is' : 'occurrences are'} shown on this page out of ${total} matching records; filters scope the visible activity.`
        : 'Recent Dispatch Activity is a filtered operational record, not a queue for composing or sending messages.';
    return guide(id, 'Email & Notifications Guide', [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Channels, policies, and delivery records',
            titleFil: 'Kamusta! Delivery Channels & Notification Policies',
            text: `This page separates system channels, office notice rules, and delivery records. ${channelText} Only authorized staff should change channel settings; toggling one does not send a notice.`,
            textFil: 'Kamusta! Kuya Xiam here. Hiwalay dito ang delivery channels, office rules, at delivery logs; hindi nagse-send ng notice ang pag-toggle ng channel settings.',
            emotion: 'hi',
            target: { dataTour: 'notification-channels-heading' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'desks' } },
        },
        {
            id: 'desks',
            phase: 'concept',
            title: 'Choose the responsible desk',
            titleFil: 'Piliin ang tamang office desk',
            text: `Open Admissions, Examination, or Results & Consultation to review that office’s canonical notice families and applicable policies. ${context?.canManage === true ? 'Management controls may be available where the page explicitly exposes them.' : 'Desk actions depend on page permissions; do not assume edit access from being able to view this page.'} A saved message draft or preview is not a delivered notice.`,
            textFil: 'Buksan ang Admissions, Examination, o Results & Consultation para i-review ang templates at notice policies ng bawat opisina.',
            emotion: 'thinking',
            target: { dataTour: 'notification-desks-heading' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'activity' } },
        },
        {
            id: 'activity',
            phase: 'workflow',
            title: 'Review recent dispatch activity',
            titleFil: 'I-check ang recent dispatch logs',
            text: `${activityText} Open an occurrence to inspect its recipient delivery statuses and audit history. Retry is limited to eligible failed or unconfirmed delivery rows and requires the page’s retry capability; delivered or in-flight rows are not resend actions. This guide does not send, retry, or change notifications.`,
            textFil: 'Operational log ang Recent Dispatch Activity; pwede mong buksan ang occurrence para i-check ang delivery status o mag-retry kung eligible.',
            emotion: 'talking-presenting',
            target: { dataTour: 'notification-activity-heading' },
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

function buildDeskGuide(id: string, title: string, domain: string, context?: NoticeDeskContext): TourDefinition {
    if (denied(context)) return unavailable(id, `${title} Guide`);
    const count = safeCount(context?.noticeCount);
    const drafts = safeCount(context?.draftCount);
    const listText = count === undefined
        ? 'The notice list contains the canonical notice families visible to your account.'
        : count === 0
          ? 'No notice families are currently shown for this desk and account.'
          : `${count} ${count === 1 ? 'notice family is' : 'notice families are'} shown for this desk${drafts === undefined ? '' : `; ${drafts} ${drafts === 1 ? 'has' : 'have'} a draft`}.`;
    const permissionText = context?.canManage === true
        ? 'Editing controls may appear for eligible templates, but drafting, previewing, and saving do not deliver a notice; publication is a separate explicit action.'
        : 'This view does not grant edit or publication authority. Follow only controls shown for your account; a draft or preview is not active delivery content.';
    const rulesTarget = domain === 'admissions'
        ? { dataTour: 'admissions-notification-rules-heading' }
        : domain === 'examination'
          ? { dataTour: 'examination-notification-rules' }
          : { dataTour: 'results-notification-rules' };
    const policyText = domain === 'admissions'
        ? context?.hasActiveCycle === false
            ? 'No active academic year is available, so the admissions rule form is unavailable. Required inbox delivery behavior remains distinct from optional email policy.'
            : 'Admissions rules control optional status-change email and Registrar submission alerts for the active academic year; they do not compose or send a notice.'
        : domain === 'examination'
          ? `Examination rules control optional schedule and countdown email. ${safeCount(context?.overrideCount) === undefined ? 'The override list shows session-specific settings when available.' : `${safeCount(context?.overrideCount)} session-specific ${safeCount(context?.overrideCount) === 1 ? 'override is' : 'overrides are'} shown.`} Existing session overrides and publication snapshots can take precedence over academic-year defaults.`
          : 'Official score release and consultation workflows govern results notices. Editing or previewing a template does not release scores or invite applicants.';
    return guide(id, `${title} Guide`, [
        {
            id: 'families',
            phase: 'overview',
            title: `${title} notice families`,
            titleFil: `Kamusta! ${title} Notice Families`,
            text: `${listText} Use the visible search and status filters to find a family. Active versions, drafts, and built-in templates are different states; the list’s view/edit action is the source of truth for your access.`,
            textFil: `Kamusta! Kuya Xiam here. Dito nakalista ang notice families para sa ${title}. Magkaiba ang active version, draft, at built-in template; i-filter lang para mahanap ang kailangan mo.`,
            emotion: 'hi',
            target: { dataTour: `${domain}-notice-families-heading` },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'rules' } },
        },
        {
            id: 'rules',
            phase: 'concept',
            title: 'Rules are separate from message content',
            titleFil: 'Hiwalay ang rules sa message content',
            text: policyText,
            textFil: 'Kinokontrol ng rules dito kung kailan nagti-trigger ang notifications, hiwalay sa actual template content.',
            emotion: 'thinking',
            target: rulesTarget,
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'template-safety' } },
        },
        {
            id: 'template-safety',
            phase: 'guidance',
            title: 'Drafts and previews do not deliver',
            titleFil: 'Hindi nagse-send ang drafts at previews',
            text: `${permissionText} A preview is for inspection only. Do not treat this guide as an instruction to send, publish, activate a notice, or change policy.`,
            textFil: 'Pang-inspection lang ang preview at draft; hiwalay na explicit action ang pag-publish o pag-send ng notice.',
            emotion: 'talking-presenting',
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export function buildAdmissionsNotificationsGuide(context?: NoticeDeskContext): TourDefinition {
    return buildDeskGuide('page:Setup/Notifications/Admissions', 'Admissions Desk', 'admissions', context);
}

export function buildExaminationNotificationsGuide(context?: NoticeDeskContext): TourDefinition {
    return buildDeskGuide('page:Setup/Notifications/Examination', 'Examination Desk', 'examination', context);
}

export function buildResultsNotificationsGuide(context?: NoticeDeskContext): TourDefinition {
    return buildDeskGuide('page:Setup/Notifications/Results', 'Results & Consultation Desk', 'results', context);
}

export function buildNotificationOccurrenceGuide(context?: OccurrenceContext): TourDefinition {
    const id = 'page:Setup/Notifications/Occurrence';
    if (denied(context)) return unavailable(id, 'Notification Occurrence Guide');
    const deliveryCount = safeCount(context?.deliveryCount);
    const retryGuidance = context?.canRetry === true && context.hasRetryableFailure === true
        ? 'A failed delivery may offer a resend action when this account is authorized; the page requires a reason. A resend queues a new delivery and is not guaranteed to succeed.'
        : context?.canRetry === true && context.hasUnknownOutcome === true
          ? 'An unconfirmed outcome may offer review/resend only after acknowledging duplicate-delivery risk and providing a reason. Check provider/audit details first; the original may already have arrived.'
          : context?.canRetry === true
            ? 'Retry capability exists, but no failed or unconfirmed row is currently eligible. Delivered and in-flight rows do not expose resend.'
            : 'Retry controls are unavailable to this account. Do not infer that a delivery can be resent from its status alone.';
    const rowsText = deliveryCount === undefined
        ? 'Recipient rows show scoped status and channel information without exposing raw provider payloads.'
        : `${deliveryCount} ${deliveryCount === 1 ? 'recipient delivery is' : 'recipient deliveries are'} listed for this occurrence.`;
    return guide(id, 'Notification Occurrence Guide', [
        {
            id: 'occurrence',
            phase: 'overview',
            title: 'One notification occurrence',
            titleFil: 'Kamusta! Inspection ng Notification Occurrence',
            text: `This page is an audit view for one triggered notice, with delivery records and event history; it is not a template editor. ${rowsText} Read the status and channel together to understand each outcome.`,
            textFil: 'Kamusta! Kuya Xiam here. Audit view ito para sa isang triggered notice—hindi ito template editor. Basahin nang magkasama ang status at channel ng bawat delivery.',
            emotion: 'hi',
            target: { dataTour: 'notification-occurrence-summary' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'delivery-status' } },
        },
        {
            id: 'delivery-status',
            phase: 'workflow',
            title: 'Use status-specific delivery actions',
            titleFil: 'Gamitin ang status-specific delivery actions',
            text: retryGuidance,
            textFil: 'Nakadepende sa actual delivery status at permissions ang resend o outcome review; hindi lahat ng row ay pwedeng i-retry.',
            emotion: 'thinking',
            target: { dataTour: 'notification-recipient-deliveries-heading' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'audit-history' } },
        },
        {
            id: 'audit-history',
            phase: 'guidance',
            title: 'Keep an audit trail',
            titleFil: 'I-check ang operational audit history',
            text: 'Review the occurrence history before taking any authorized operational action. The guide does not retry, send, or alter a delivery; follow the confirmation dialog and audit requirements if an eligible resend is explicitly needed.',
            textFil: 'I-review muna ang history bago mag-trigger ng kahit anong resend; sinusundan nito ang confirmation at audit reason requirements.',
            emotion: 'talking-presenting',
            target: { dataTour: 'notification-history-heading' },
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export function buildNotificationMessageTemplateGuide(context?: MessageContext): TourDefinition {
    const id = 'page:Setup/Notifications/Templates/Message';
    if (denied(context)) return unavailable(id, 'Message Template Guide');
    const readOnly = context?.readOnly === true;
    const status = context?.status;
    const stateText = status === 'dirty' || status === 'saving'
        ? 'There are unsaved message edits; saved server content has not yet changed.'
        : status === 'conflict'
          ? 'A newer server draft conflicts with this local work; the composer preserves your input until you reconcile or explicitly reload.'
          : status === 'error' || status === 'unknown'
            ? 'The last save outcome is not a confirmed successful save; use the visible recovery/status guidance before continuing.'
            : status === 'saved'
              ? 'The composer reports a saved draft; that draft is not the active published notice.'
              : 'The composer separates message content, previews, and version/publication controls.';
    const capabilityText = readOnly
        ? 'This historical message version is read-only; do not expect draft, test, or publication actions to be available.'
        : 'Available draft and publication controls depend on this template’s current state and your account. A preview renders content for inspection and does not send or publish it.';
    const actionText = readOnly
        ? 'This historical version is read-only; save, test, and publication actions are unavailable here. This guide will not send or publish anything.'
        : 'Saving preserves a draft. Publishing is a separate explicit action that changes the active notice version, and test email is a real test delivery to the configured verified staff address. Do not publish or send from this walkthrough; use those controls only when specifically authorized and ready.';
    return guide(id, 'Message Template Guide', [
        {
            id: 'composer',
            phase: 'overview',
            title: 'Compose separately from delivery',
            titleFil: 'Kamusta! Hiwalay ang Composer sa Delivery',
            text: `${stateText} ${capabilityText} The email and Portal previews are renderings of the current content, not proof of recipient delivery.`,
            textFil: 'Kamusta! Kuya Xiam here. Hiwalay ang message composition, preview, at actual publication. Rendering lang ang previews at hindi proof ng recipient delivery.',
            emotion: 'hi',
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'message-preview' } },
        },
        {
            id: 'message-preview',
            phase: 'concept',
            title: 'Inspect each channel preview',
            titleFil: 'I-check ang bawat channel preview',
            text: `Review the email and Portal presentations independently. ${context?.supportsPdf === true ? 'The optional PDF document is managed separately and is not attached merely because a document draft or preview exists.' : 'A message preview does not trigger the operational notification.'} A test-mail control, if present, sends a test message; this guide will not invoke it.`,
            textFil: 'I-review nang hiwalay ang email at Portal previews; ang PDF attachment ay hiwalay ding mina-manage kung applicable.',
            emotion: 'thinking',
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'message-actions' } },
        },
        {
            id: 'message-actions',
            phase: 'guidance',
            title: 'Treat save, test, and publish as distinct',
            titleFil: 'Ihiwalay ang save, test email, at publish',
            text: actionText,
            textFil: 'Magkaibang actions ang Save draft, Test email, at Publish—gamitin lang ang publish kapag authorized at final na ang content.',
            emotion: 'talking-presenting',
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export function buildNotificationDocumentTemplateGuide(context?: DocumentContext): TourDefinition {
    const id = 'page:Setup/Notifications/Templates/PhysicalDocument';
    if (denied(context)) return unavailable(id, 'PDF Document Guide');
    const stateText = context?.status === 'Stale' || context?.status === 'Unknown'
        ? `The current document state is ${context.status.toLowerCase()}; inspect the recovery notice before saving or replacing work.`
        : context?.status === 'Unsaved changes'
          ? 'The document has unsaved changes; a saved draft is separate from a checked PDF and a ready document version.'
          : context?.hasDraft === true
            ? 'A document draft exists, but it is not automatically attached to a message or active as a ready version.'
            : 'This workspace creates a separate PDF document for a notice family.';
    const checkText = context?.previewCurrent === true
        ? 'The current PDF check matches the document render; the ready-version action can still depend on current eligibility and server validation.'
        : 'Check PDF renders and validates the document; saving a draft alone is not a successful PDF check or ready version.';
    return guide(id, 'PDF Document Guide', [
        {
            id: 'document',
            phase: 'overview',
            title: 'A separate document workspace',
            titleFil: 'Kamusta! Hiwalay na PDF Document Workspace',
            text: `${stateText} This document is separate from the email/Portal message body and is not attached automatically.`,
            textFil: 'Kamusta! Kuya Xiam here. Hiwalay ang PDF document workspace na ito sa email at Portal message body—hindi ito automatic na naka-attach.',
            emotion: 'hi',
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'document-check' } },
        },
        {
            id: 'document-check',
            phase: 'workflow',
            title: 'Draft, check, and ready version are distinct',
            titleFil: 'Magkaiba ang draft, check PDF, at ready version',
            text: `${checkText} Check the actual rendered PDF and resolve required content or field diagnostics before saving a document version.`,
            textFil: 'I-run ang Check PDF at i-resolve ang required field diagnostics bago gawing ready version ang document.',
            emotion: 'thinking',
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'document-safety' } },
        },
        {
            id: 'document-safety',
            phase: 'guidance',
            title: 'Do not mistake a document version for delivery',
            titleFil: 'Hindi nagse-send ng notice ang document save',
            text: 'Saving or checking a document does not publish the message, attach the document automatically, release scores, or send a notification. This guide does not save, publish, or send anything.',
            textFil: 'Hindi nagpa-publish ng message o nagse-send ng notice ang pag-save o pag-check ng PDF document.',
            emotion: 'talking-presenting',
            advance: { kind: 'next', destination: complete },
        },
    ]);
}
export function buildNotificationTemplateInspectionGuide(context?: TemplateInspectionContext): TourDefinition {
    const id = 'page:Setup/Notifications/Templates/Studio';
    if (denied(context)) return unavailable(id, 'Notification Template Guide');
    const builtin = context?.authoringMode === 'builtin';
    const historical = context?.isHistoricalInspection === true;
    const summary = historical
        ? 'This is a protected historical inspection; the displayed content does not alter the configured message, active version, or deliveries.'
        : builtin
          ? 'This is a system-managed template preview. Automated workflow notices follow institutional policy and do not require manual editing.'
          : context?.canEdit === true
            ? 'This page shows template metadata and retained history; use the explicit edit route only when you are authorized to work on the draft.'
            : 'This is a metadata-only view; message content and authoring controls are not available to this account.';
    const draftText = context?.hasDraft === true
        ? 'A retained draft is distinct from the current published version and from delivery.'
        : 'No retained draft is shown here; this does not imply anything about past delivery.';
    const versionCount = safeCount(context?.publishedVersionCount);
    const historyText = versionCount === undefined
        ? 'Published history records versions, not recipient delivery outcomes.'
        : `${versionCount} published ${versionCount === 1 ? 'version is' : 'versions are'} listed${context?.activeVersion === undefined ? '' : `; active version ${context.activeVersion} is marked in the list`}. Published history records versions, not recipient delivery outcomes.`;
    return guide(id, 'Notification Template Guide', [
        {
            id: 'template-view',
            phase: 'overview',
            title: 'Template preview and metadata',
            titleFil: 'Kamusta! Template Preview at Metadata',
            text: `${summary} Viewing a message preview is not a dispatch and does not change the active version.`,
            textFil: 'Kamusta! Kuya Xiam here. Inspection lang ng template preview at metadata ito—hindi ito nagpapadala ng notice o nagpapalit ng active version.',
            emotion: 'hi',
            target: { dataTour: 'notification-template-view' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'template-draft' } },
        },
        {
            id: 'template-draft',
            phase: 'concept',
            title: 'Draft and published history are separate',
            titleFil: 'Hiwalay ang draft sa published history',
            text: `${draftText} ${historyText}`,
            textFil: 'Hiwalay ang retained draft sa published version history; version tracking ito, hindi delivery log.',
            emotion: 'thinking',
            target: { dataTour: 'notification-template-history-heading' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'template-safety' } },
        },
        {
            id: 'template-safety',
            phase: 'guidance',
            title: 'Keep preview separate from live workflow',
            titleFil: 'Ihiwalay ang preview sa live workflow',
            text: 'Only an explicitly authorized publication changes the active notice version; operational workflows trigger actual notifications. This guide does not edit, publish, or send a notice.',
            textFil: 'Authorized publication lang ang nagpapalit ng active notice version; ang actual workflows ang nagti-trigger ng live notifications.',
            emotion: 'talking-presenting',
            advance: { kind: 'next', destination: complete },
        },
    ]);
}
