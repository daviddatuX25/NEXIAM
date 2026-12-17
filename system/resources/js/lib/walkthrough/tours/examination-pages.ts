import type { TourDefinition, TourDestination, TourStep } from '../types';

const done: TourDestination = { kind: 'complete' };

interface SessionDetailContext {
    code?: string;
    status?: string;
    assignedCount: number;
    canPublish: boolean;
    publishBlockReason?: string | null;
    pageState?: 'ready' | 'denied';
}

interface WaitlistContext {
    readiness?: string;
    totalCount?: number;
    visibleCount: number;
    readyCount?: number;
    notReadyCount?: number;
    blocker?: string;
    program?: string;
    canManage: boolean;
    pageState?: 'ready' | 'denied';
}

interface BulkCreateContext {
    cycleCount: number;
    roomCount: number;
    testKitCount: number;
    defaultCycleAvailable: boolean;
    pageState?: 'ready' | 'denied';
    isDirty?: boolean;
}

export interface ExamSessionFormGuideContext {
    readonly mode: 'create' | 'edit';
    readonly pageState?: 'ready' | 'denied';
    readonly sessionCode?: string | null;
    readonly seatingMode?: string | null;
    readonly isDirty?: boolean;
}

function deniedDefinition(id: string, title: string, message: string, messageFil: string): TourDefinition {
    return {
        id,
        revision: 2,
        title,
        domain: 'examinations',
        persona: 'staff-copilot',
        start: 'unavailable',
        steps: [
            {
                id: 'unavailable',
                phase: 'overview',
                title: 'Access unavailable',
                titleFil: 'Hindi available ang page',
                text: message,
                textFil: messageFil,
                emotion: 'thinking',
                speechMode: 'typewriter',
                advance: { kind: 'next', destination: done },
            },
        ],
    };
}

export function buildExamSessionDetailGuide(context: SessionDetailContext): TourDefinition {
    if (context.pageState === 'denied') {
        return deniedDefinition(
            'exam-session-detail',
            'Exam Session Details Guide',
            'This exam session is not available under your current access.',
            'Hindi available ang exam session na ito sa current access mo.',
        );
    }

    const sessionName = context.code ? `Session ${context.code}` : 'This exam session';
    const status = context.status ? ` Its current status is ${context.status}.` : ' Its status is not available in this view.';
    const statusFil = context.status ? ` Ang current status nito ay ${context.status}.` : ' Hindi available ang status sa view na ito.';
    const publishState = context.canPublish
        ? 'The page currently enables publishing; use the visible control only after reviewing the session details.'
        : context.publishBlockReason
            ? `Publishing is currently unavailable: ${context.publishBlockReason}.`
            : 'Publishing is not currently available for this session.';
    const publishStateFil = context.canPublish
        ? 'Pwede nang i-publish ang session; gamitin lang ang Publish button pagkatapos i-review ang details at roster.'
        : context.publishBlockReason
            ? `Hindi pa pwedeng i-publish: ${context.publishBlockReason}.`
            : 'Hindi available ang Publish action para sa session state na ito.';

    const steps: TourStep[] = [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Session summary and materials',
            titleFil: 'Session Summary & Materials',
            text: `${sessionName} has ${context.assignedCount} assigned applicant${context.assignedCount === 1 ? '' : 's'}.${status} Review the schedule, room capacity, communication policy, and attached Test Kit here.`,
            textFil: `Ang ${sessionName} ay may ${context.assignedCount} assigned applicant${context.assignedCount === 1 ? '' : 's'}.${statusFil} I-check dito ang schedule, room capacity, notifications, at attached Test Kit.`,
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'exam-session-summary', scopeKey: 'exam-session-detail' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'roster' } },
        },
        {
            id: 'roster',
            phase: 'workflow',
            title: 'Assigned applicants roster',
            titleFil: 'Assigned Applicants Roster',
            text: 'Search, sort, and switch between Table and Cards views for the assigned examinees. Select rows when you need to reassign candidates to another open session.',
            textFil: 'Pwede kang mag-search, mag-sort, o mag-switch between Table at Cards view para sa assigned examinees. Piliin ang rows kung kailangang i-reassign sa ibang open session.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: 'exam-session-roster', scopeKey: 'exam-session-detail' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'actions' } },
        },
        {
            id: 'actions',
            phase: 'guidance',
            title: 'Session actions and publishing',
            titleFil: 'Session Actions & Publishing',
            text: `${publishState} Print official rosters or open Live Monitoring from these header controls. This guide does not change assignments or session state.`,
            textFil: `${publishStateFil} Dito rin makikita ang Print rosters at Go to monitoring buttons. Guide lang ito at hindi nagbabago ng session state.`,
            emotion: 'thumbs-up',
            speechMode: 'typewriter',
            target: { dataTour: 'exam-session-actions', scopeKey: 'exam-session-detail' },
            advance: { kind: 'next', destination: done },
        },
    ];

    return {
        id: 'exam-session-detail',
        revision: 2,
        title: 'Exam Session Details Guide',
        domain: 'examinations',
        persona: 'staff-copilot',
        start: 'overview',
        steps,
    };
}

export function buildExamWaitlistGuide(context: WaitlistContext): TourDefinition {
    if (context.pageState === 'denied') {
        return deniedDefinition(
            'exam-waitlist',
            'Exam Waitlist Guide',
            'The examination waitlist is not available under your current access.',
            'Hindi available ang Exam Waitlist sa current access mo.',
        );
    }

    const counts = [
        context.readyCount === undefined ? null : `${context.readyCount} ready for scheduling`,
        context.notReadyCount === undefined ? null : `${context.notReadyCount} not yet ready`,
    ].filter(Boolean).join(' and ');
    const currentScope = [
        context.blocker ? `blocker ${context.blocker}` : null,
        context.program ? `program ${context.program}` : null,
    ].filter(Boolean).join(' and ');
    const population = context.totalCount === undefined
        ? `${context.visibleCount} applicant${context.visibleCount === 1 ? '' : 's'} visible on this page`
        : `${context.totalCount} applicant${context.totalCount === 1 ? '' : 's'} in the current result`;
    const readinessLabel = context.readiness === 'ready'
        ? 'Ready for Scheduling'
        : context.readiness === 'not_ready'
            ? 'Not Yet Ready'
            : context.readiness;
    const state = readinessLabel ? ` The selected readiness view is ${readinessLabel}.` : '';
    const countText = counts ? ` The current counts show ${counts}.` : '';
    const filterText = currentScope ? ` Current filters include ${currentScope}.` : '';
    const manageText = context.canManage
        ? 'Assignment and cohort distribution controls are available according to the current page permissions; review the selected applicants and destination before confirming.'
        : 'Assignment controls are not available to this account in the current view.';
    const manageTextFil = context.canManage
        ? 'Available ang assignment at Auto-Distribute controls base sa permissions mo; i-verify muna ang napiling applicants at target session bago mag-confirm.'
        : 'View-only ang page na ito para sa account mo — walang assignment controls na active.';

    const steps: TourStep[] = [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Exam waitlist and pool',
            titleFil: 'Exam Waitlist & Pool Overview',
            text: `${population}.${state}${countText}${filterText} A waitlist result is not an assignment.`,
            textFil: `May ${population} sa current list.${readinessLabel ? ` Naka-select ngayon ang ${readinessLabel}.` : ''} Ang pagiging nasa Waitlist ay hindi pa confirmed exam assignment.`,
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'exam-waitlist-scope', scopeKey: 'exam-waitlist' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'pool-filters' } },
        },
        {
            id: 'pool-filters',
            phase: 'workflow',
            title: 'Filter readiness and assign eligible applicants',
            titleFil: 'Readiness Tabs, Filters & Assignment',
            text: `Switch between Ready for Scheduling and Not Yet Ready, filter by program or blocker, and inspect each candidate’s upstream status. ${manageText}`,
            textFil: `Mag-switch between Ready for Scheduling at Not Yet Ready, at gamitin ang program o blocker filters para i-check ang status ng applicants. ${manageTextFil}`,
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: 'exam-waitlist-pool', scopeKey: 'exam-waitlist' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'navigation' } },
        },
        {
            id: 'navigation',
            phase: 'guidance',
            title: 'Return to Exam Scheduling',
            titleFil: 'Balik sa Exam Scheduling',
            text: 'Use Back to Sessions anytime to return to the main Exam Scheduling board and review session capacity or publish schedules.',
            textFil: 'I-click ang Back to Sessions anytime para bumalik sa Exam Scheduling list at i-check ang session capacity o mag-publish.',
            emotion: 'thumbs-up',
            speechMode: 'typewriter',
            target: { dataTour: 'exam-waitlist-actions', scopeKey: 'exam-waitlist' },
            advance: { kind: 'next', destination: done },
        },
    ];

    return {
        id: 'exam-waitlist',
        revision: 2,
        title: 'Exam Waitlist Guide',
        domain: 'examinations',
        persona: 'staff-copilot',
        start: 'overview',
        steps,
    };
}

export function buildExamBulkCreateGuide(context: BulkCreateContext): TourDefinition {
    if (context.pageState === 'denied') {
        return deniedDefinition(
            'exam-session-bulk-create',
            'Bulk Create Exam Sessions Guide',
            'Bulk session creation is not available under your current access.',
            'Hindi available ang Bulk Create sa current access mo.',
        );
    }

    const cycleText = context.cycleCount === 1 ? '1 academic cycle' : `${context.cycleCount} academic cycles`;
    const roomText = context.roomCount === 1 ? '1 room' : `${context.roomCount} rooms`;
    const kitText = context.testKitCount === 1 ? '1 Test Kit version option' : `${context.testKitCount} Test Kit version options`;
    const cycleState = context.defaultCycleAvailable
        ? 'A default cycle is available, but review the selected cycle in the form.'
        : 'No valid default cycle is available, so select a cycle in the form.';
    const safeTarget = (dataTour: string) =>
        context.isDirty ? undefined : { dataTour, scopeKey: 'exam-session-bulk-create' };

    const steps: TourStep[] = [
        {
            id: 'baseline',
            phase: 'overview',
            title: 'Shared baseline settings',
            titleFil: 'Shared Baseline Settings',
            text: `This form is configured with ${cycleText}, ${roomText}, and ${kitText} available as inputs. ${cycleState} Set the date range, optional prefix, and Test Kit bundle here.`,
            textFil: `May ${cycleText}, ${roomText}, at ${kitText} na available sa form. I-set dito ang Academic Year, Exam Date Range, code prefix, at Test Kit bundle.`,
            emotion: 'hi',
            speechMode: 'typewriter',
            target: safeTarget('exam-bulk-baseline'),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'strategy' } },
        },
        {
            id: 'strategy',
            phase: 'concept',
            title: 'Room assignment & propagation strategy',
            titleFil: 'Room Strategy & Time Windows',
            text: 'Choose Targeted Room, Dedicated per Batch, or Parallel Rooms, then configure your daily time windows and venues. Each configured row repeats across every date in the range.',
            textFil: 'Pumili ng Room Strategy (Targeted Room, Dedicated per Batch, o Parallel Rooms) at i-set ang daily time windows. Uulit ang setup sa bawat araw ng napiling date range.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: safeTarget('exam-bulk-strategy'),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'preview' } },
        },
        {
            id: 'preview',
            phase: 'workflow',
            title: 'Review the live generation preview',
            titleFil: 'I-check ang Live Generation Preview',
            text: 'Review the generated session preview, dates, rooms, and time windows before creating the batch. The preview is not a saved or published session.',
            textFil: 'I-review ang Live Generation Preview sa Table o Calendar view bago mag-submit. Draft preview pa lang ito — hindi pa saved o published.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: safeTarget('exam-bulk-preview'),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'submit' } },
        },
        {
            id: 'submit',
            phase: 'guidance',
            title: 'Create draft batch safely',
            titleFil: 'Save Batch as Draft',
            text: 'Use Create Exam Sessions only after verifying room capacities and the 50-session batch limit. Created sessions start as Drafts for final review.',
            textFil: 'I-click ang Create Exam Sessions kapag verified na ang rooms, time windows, at 50-session limit. Magse-save ito bilang Drafts para ma-review muna.',
            emotion: 'thumbs-up',
            speechMode: 'typewriter',
            target: safeTarget('exam-bulk-submit'),
            advance: { kind: 'next', destination: done },
        },
    ];

    return {
        id: 'exam-session-bulk-create',
        revision: 2,
        title: 'Bulk Create Exam Sessions Guide',
        domain: 'examinations',
        persona: 'staff-copilot',
        start: 'baseline',
        steps,
    };
}

export function buildExamSessionCreateGuide(context: ExamSessionFormGuideContext = { mode: 'create' }): TourDefinition {
    const id = 'page:Examination/Create';
    if (context.pageState === 'denied') {
        return deniedDefinition(
            id,
            'Create Exam Session Guide',
            'Exam session creation is not available under your current access.',
            'Hindi available ang Create Exam Session sa current access mo.',
        );
    }

    const safeTarget = (dataTour: string) =>
        context.isDirty ? undefined : { dataTour, scopeKey: id };

    return {
        id,
        revision: 2,
        title: 'Create Exam Session Guide',
        domain: 'examinations',
        persona: 'staff-copilot',
        start: 'overview',
        steps: [
            {
                id: 'overview',
                phase: 'overview',
                title: 'Configure session venue and materials',
                titleFil: 'Venue, Seating & Test Kit Setup',
                text: 'Select the Academic year, Room, optional physical seating arrangement, locked Test Kit, and date/time window. New sessions save as Drafts.',
                textFil: 'Piliin ang Academic year, Room, seating mode, locked Test Kit, at date/time window. Lahat ng bagong session ay naka-save muna bilang Draft.',
                emotion: 'hi',
                speechMode: 'typewriter',
                target: safeTarget('exam-create-details'),
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'notifications' } },
            },
            {
                id: 'notifications',
                phase: 'concept',
                title: 'Schedule notifications and reminders',
                titleFil: 'Notifications & Reminders Policy',
                text: 'Review the Academic Year default email and countdown reminders, or check Customize for this session to override email delivery.',
                textFil: 'I-check ang Academic Year defaults para sa publish emails at countdown reminders, o i-check ang Customize for this session kung kailangan ng override.',
                emotion: 'thinking',
                speechMode: 'typewriter',
                target: safeTarget('exam-create-notifications'),
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'preview-and-save' } },
            },
            {
                id: 'preview-and-save',
                phase: 'guidance',
                title: 'Verify capacity preview before saving',
                titleFil: 'I-verify ang Preview bago mag-Save',
                text: 'Confirm the room capacity or desk grid preview on the right, then click Create session. You can publish from the session detail or scheduling list later.',
                textFil: 'I-check ang room capacity o seating preview sa kanan bago i-click ang Create session. Pwede mo itong i-publish pagkatapos sa session details.',
                emotion: 'thumbs-up',
                speechMode: 'typewriter',
                target: safeTarget('exam-create-preview'),
                advance: { kind: 'next', destination: done },
            },
        ],
    };
}

export function buildExamSessionEditGuide(context: ExamSessionFormGuideContext = { mode: 'edit' }): TourDefinition {
    const id = 'page:Examination/Edit';
    if (context.pageState === 'denied') {
        return deniedDefinition(
            id,
            'Edit Exam Session Guide',
            'Editing this exam session is not available under your current access.',
            'Hindi available ang Edit Exam Session sa current access mo.',
        );
    }

    const codeLabel = context.sessionCode ? `session ${context.sessionCode}` : 'this draft exam session';
    const safeTarget = (dataTour: string) =>
        context.isDirty ? undefined : { dataTour, scopeKey: id };

    return {
        id,
        revision: 2,
        title: 'Edit Exam Session Guide',
        domain: 'examinations',
        persona: 'staff-copilot',
        start: 'overview',
        steps: [
            {
                id: 'overview',
                phase: 'overview',
                title: 'Update draft session details',
                titleFil: 'I-update ang Draft Session Details',
                text: `Review and update venue, seating mode, Test Kit, and time details for ${codeLabel}. Changes stay in Draft until saved and explicitly published.`,
                textFil: `I-review at i-update ang venue, seating mode, Test Kit, at oras para sa ${context.sessionCode ?? 'draft session na ito'}. Mananatili itong Draft hanggang ma-save at ma-publish.`,
                emotion: 'hi',
                speechMode: 'typewriter',
                target: safeTarget('exam-edit-details'),
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'notifications' } },
            },
            {
                id: 'notifications',
                phase: 'concept',
                title: 'Review reminder & Auto-Assign settings',
                titleFil: 'Auto-Assign & Notifications Check',
                text: 'Verify whether Auto-Assign is enabled for remaining seats and whether this session uses Academic Year defaults or custom notification rules.',
                textFil: 'I-verify kung naka-ON ang Auto-Assign para sa remaining seats at kung default o custom notification rules ang gamit ng session.',
                emotion: 'thinking',
                speechMode: 'typewriter',
                target: safeTarget('exam-edit-notifications'),
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'preview-and-save' } },
            },
            {
                id: 'preview-and-save',
                phase: 'guidance',
                title: 'Confirm preview and Save',
                titleFil: 'I-check ang Preview at i-Save',
                text: 'Confirm the live seating or capacity summary on the right, then click Save. Unsaved edits pause this walkthrough automatically.',
                textFil: 'I-confirm muna ang live seating o capacity summary sa kanan bago i-click ang Save. Kusang magpo-pause ang guide kapag may unsaved edits.',
                emotion: 'thumbs-up',
                speechMode: 'typewriter',
                target: safeTarget('exam-edit-preview'),
                advance: { kind: 'next', destination: done },
            },
        ],
    };
}
