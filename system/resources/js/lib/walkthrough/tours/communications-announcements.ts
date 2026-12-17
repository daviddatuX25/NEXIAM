import type { TourDefinition, TourStep } from '../types';

export interface AnnouncementsGuideContext {
    pageState?: string;
    visibleCount?: number;
    totalCount?: number;
    status?: string;
    placement?: string;
    canManage?: boolean;
    canPublish?: boolean;
    hasPublishers?: boolean;
}

const complete = { kind: 'complete' } as const;

function countLabel(count: number): string {
    return `${count} ${count === 1 ? 'announcement' : 'announcements'}`;
}

function statusLabel(status: string): string {
    return ({
        all: 'All statuses',
        published: 'Published',
        draft: 'Draft',
        scheduled: 'Scheduled',
        withdrawn: 'Withdrawn',
        expired: 'Expired',
    } as Record<string, string>)[status] ?? status;
}

function placementLabel(placement: string): string {
    return ({
        all: 'All placements',
        general: 'General placement',
        program: 'Program placement',
    } as Record<string, string>)[placement] ?? placement;
}

export function buildAnnouncementsGuide(context?: AnnouncementsGuideContext): TourDefinition {
    const denied = context?.pageState === 'denied';
    const hasCounts = typeof context?.visibleCount === 'number' && typeof context.totalCount === 'number';
    const visibleCount = hasCounts ? Math.max(0, context.visibleCount!) : undefined;
    const totalCount = hasCounts ? Math.max(0, context.totalCount!) : undefined;
    const status = typeof context?.status === 'string' ? context.status : undefined;
    const placement = typeof context?.placement === 'string' ? context.placement : undefined;
    const emptyText = hasCounts && visibleCount === 0 && totalCount === 0
        ? 'No announcements are currently shown for this authorized workspace and filter selection.'
        : hasCounts && visibleCount === 0
          ? `No announcements are on this page of the current results. The filters show ${status ? statusLabel(status) : 'the selected status'} and ${placement ? placementLabel(placement) : 'the selected placement'}; clear or adjust them to review other matching records.`
          : hasCounts
            ? `The current page contains ${countLabel(visibleCount!)}${visibleCount !== totalCount ? `, with ${totalCount} matching records across the filtered results` : ' in the current results'}. The current view uses ${status ? statusLabel(status) : 'the selected status'} and ${placement ? placementLabel(placement) : 'the selected placement'}.`
            : 'Review only the announcements and controls currently shown in this workspace; available records depend on your account and selected filters.';
    const manageText = context?.canManage === true && context.hasPublishers === true
        ? 'The New announcement action is available when shown in the page header. Creating a draft does not publish it.'
        : context?.canManage === true
          ? 'You may manage eligible records, but no publisher is currently available for a new announcement. Do not treat that action as available unless it appears in the page header.'
          : 'Create, edit and other management actions are limited to controls explicitly available for your account.';
    const publishText = context?.canPublish === true
        ? 'Publish is offered only for eligible drafts and when the action is available to your account. Publishing is an explicit action; a saved draft is not public.'
        : 'A draft is not public. Use only the publication controls explicitly available to your account; this guide does not publish or change an announcement.';

    let steps: TourStep[];
    if (denied) {
        steps = [{
            id: 'unavailable',
            phase: 'overview',
            title: 'Announcements unavailable',
            titleFil: 'Hindi available ang Announcements',
            text: 'This workspace is not available under your current access. The guide cannot grant access or reveal restricted announcements.',
            textFil: 'Hindi available ang workspace na ito sa current access mo. Hindi makakapagbukas ng restricted notices ang guide.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            advance: { kind: 'next', destination: complete },
        }];
    } else {
        steps = [
            {
                id: 'overview',
                phase: 'overview',
                title: 'Staff announcements',
                titleFil: 'Kamusta! Staff Announcements Workspace',
                text: 'Review announcements for your authorized office or academic program. The records and actions shown depend on your access.',
                textFil: 'Kamusta! Kuya Xiam here. Dito mo makikita at mama-manage ang announcements para sa office o program scope mo.',
                emotion: 'hi',
                speechMode: 'typewriter',
                target: hasCounts ? { dataTour: 'announcements-heading' } : undefined,
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'list-state' } },
            },
            {
                id: 'list-state',
                phase: 'workflow',
                title: hasCounts && visibleCount === 0 && totalCount === 0 ? 'No matching announcements' : 'Current list and filters',
                titleFil: 'I-filter ang announcements list',
                text: emptyText,
                textFil: 'Gamitin ang filter toolbar para i-check ang announcements ayon sa status o placement.',
                emotion: 'thinking',
                speechMode: 'typewriter',
                target: hasCounts ? { dataTour: 'announcements-filter-toolbar' } : undefined,
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'available-actions' } },
            },
            {
                id: 'available-actions',
                phase: 'guidance',
                title: 'Use only available actions',
                titleFil: 'Authorized catalog actions lang',
                text: `${manageText} ${publishText}`,
                textFil: 'Hiwalay ang draft saving sa actual publish action; gamitin ang catalog controls na available lang sa account mo.',
                emotion: 'talking-presenting',
                speechMode: 'typewriter',
                target: hasCounts ? { dataTour: 'announcements-catalog-list' } : undefined,
                advance: { kind: 'next', destination: complete },
            },
        ];
    }

    return {
        id: 'page:Communications/Index',
        revision: 1,
        title: 'Announcements Guide',
        domain: 'communications',
        persona: 'staff-copilot',
        start: steps[0].id,
        steps,
    };
}
