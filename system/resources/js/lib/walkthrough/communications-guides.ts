import type { TourDefinition, TourStep } from './types';

interface GuidePageProps {
    page_state?: string;
    selected_message?: unknown;
    start_requested?: boolean;
    list_mode?: boolean;
}

export function communicationsWorkspace(component: string | null | undefined, url: string | null | undefined): 'internal' | 'faqs' | null {
    if (typeof component !== 'string' || !component.startsWith('Knowledge/')) return null;
    const pathname = new URL(url ?? '/', 'http://nexiam.local').pathname;
    return /^\/communications\/policies\/internal(?:\/|$)/.test(pathname) ? 'internal' : 'faqs';
}

function guide(
    id: string,
    title: string,
    items: readonly { title: string; titleFil: string; text: string; textFil: string; target?: string }[],
    revision = 2,
): TourDefinition {
    const stepIds = ['overview', 'find-content', 'review-context', 'continue-work'];
    const steps: TourStep[] = items.map((item, index) => ({
        id: stepIds[index],
        phase: index === 0 ? 'overview' : index === items.length - 1 ? 'guidance' : 'workflow',
        title: item.title,
        titleFil: item.titleFil,
        text: item.text,
        textFil: item.textFil,
        emotion: index === 0 ? 'hi' : index === items.length - 1 ? 'talking-presenting' : 'thinking',
        speechMode: 'typewriter',
        ...(item.target ? { target: { dataTour: item.target } } : {}),
        advance: { kind: 'next', destination: index + 1 === items.length ? { kind: 'complete' } : { kind: 'step', stepId: stepIds[index + 1] } },
    }));
    return { id, title, revision, domain: 'communications', persona: 'staff-copilot', start: 'overview', steps };
}

export function resolveCommunicationsGuide(component: string, url: string, value: unknown): TourDefinition | undefined {
    const props: GuidePageProps = value && typeof value === 'object' ? value : {};
    const workspace = communicationsWorkspace(component, url);
    if (workspace) {
        const internal = workspace === 'internal';
        const label = internal ? 'Internal procedures' : 'FAQs';
        const labelFil = internal ? 'Internal Procedures' : 'FAQs';
        const id = internal ? `page:Knowledge/Internal/${component.split('/')[1]}` : component === 'Knowledge/Index' ? 'xiam-knowledge-governance' : `page:${component}`;
        if (props.page_state === 'denied') {
            return guide(id, `${label} Guide`, [{
                title: 'Workspace unavailable',
                titleFil: 'Hindi available ang workspace',
                text: 'This workspace is not available under your current access. The guide cannot grant access or show restricted records.',
                textFil: 'Hindi available ang workspace na ito sa current access mo. Hindi pwedeng magbukas ng restricted records ang guide.',
            }], 4);
        }
        if (component === 'Knowledge/Index') {
            return guide(id, `${label} Guide`, [
                {
                    title: label,
                    titleFil: `Kamusta! ${labelFil} Workspace`,
                    text: internal
                        ? 'These are staff-only policy and procedure sources. They are separate from public policies and FAQs; their existing audience and review rules still apply.'
                        : 'Manage questions and answers here. Internal procedures and public policies have separate workspaces. Saving an FAQ does not publish it.',
                    textFil: internal
                        ? 'Kamusta! Kuya Xiam here. Dito naka-organize ang staff-only policies at procedures, hiwalay sa public policies at FAQs.'
                        : 'Kamusta! Kuya Xiam here. Dito mina-manage ang FAQs; hiwalay ito sa internal procedures at hindi automatic na published ang saved draft.',
                    target: 'knowledge-workspace-heading',
                },
                {
                    title: 'Find a record',
                    titleFil: 'I-filter ang knowledge records',
                    text: 'Use search, office and status filters, sort the list, or clear active filters. Table and cards show the same authorized records.',
                    textFil: 'Gamitin ang search, office, status, at sort controls para mahanap agad ang tamang record sa listahan.',
                    target: 'knowledge-catalog-filters',
                },
                {
                    title: 'Open and review',
                    titleFil: 'Buksan at i-review ang entries',
                    text: internal
                        ? 'Open a procedure to inspect its source, versions and available lifecycle actions. Internal procedures do not have the FAQ question-and-answer editor.'
                        : 'Open an FAQ for details. Edit is available only where authorized; it prepares a successor without replacing the current published answer.',
                    textFil: 'Buksan ang entry sa listahan para makita ang version details at allowed actions—hindi napapalitan ang live version nang walang approval.',
                    target: 'knowledge-catalog-list',
                },
                {
                    title: 'Independent review',
                    titleFil: 'Hiwalay ang draft, review, at publish',
                    text: 'Draft, review and publication are separate states. Use only the actions offered to your account; held or revoked sources do not become approved through this guide.',
                    textFil: 'Hiwalay ang draft, review, at publication states; gamitin ang tabs o header controls ayon sa role permissions mo.',
                    target: 'content-public-internal-tabs',
                },
            ], 4);
        }
        if (component === 'Knowledge/Create') {
            return guide(id, `${label} Authoring Guide`, [
                {
                    title: internal ? 'Draft an internal procedure' : 'Author an FAQ',
                    titleFil: internal ? 'Kamusta! Mag-draft ng Internal Procedure' : 'Kamusta! Gumawa o Mag-update ng FAQ',
                    text: internal
                        ? 'Prepare the staff-only source using the fields shown. This does not create a public policy.'
                        : 'Enter the question and answer. When editing, the saved successor still requires the existing independent review.',
                    textFil: internal
                        ? 'Kamusta! Kuya Xiam here. Ihanda dito ang staff-only procedure content—hindi ito gumagawa ng public policy.'
                        : 'Kamusta! Kuya Xiam here. I-type ang question at answer sa form; dadaan pa rin sa independent review ang saved draft.',
                    target: 'knowledge-authoring-form',
                },
                {
                    title: 'Review before saving',
                    titleFil: 'I-check ang preview at grounding',
                    text: 'Check the content and any enabled source or audience fields. Validation or a stale-version conflict must be resolved without discarding your work.',
                    textFil: 'Silipin ang grounding preview at i-verify ang audience o source fields bago mag-save.',
                    target: 'knowledge-grounding-preview',
                },
                {
                    title: 'Save is not publication',
                    titleFil: 'Draft lang ang Save',
                    text: 'Saving does not bypass extraction, approval, required signatures, holds or publication authority. Return to the source details for its current state.',
                    textFil: 'Hindi automatic na published o approved ang entry kapag nag-Save—i-check ang source details page para sa next lifecycle step.',
                    target: 'content-save-draft',
                },
            ], 4);
        }
        if (component === 'Knowledge/Show') {
            return guide(id, `${label} Details Guide`, [
                {
                    title: internal ? 'Internal procedure details' : 'FAQ details',
                    titleFil: internal ? 'Kamusta! Internal Procedure Details' : 'Kamusta! FAQ Details',
                    text: internal
                        ? 'Review this staff-only source and its current version. Public-policy publication is a separate workflow.'
                        : 'Review this FAQ version and the currently published answer separately. A new draft does not replace the active publication.',
                    textFil: internal
                        ? 'Kamusta! Kuya Xiam here. Dito mo makikita ang header actions at details ng staff-only procedure na ito.'
                        : 'Kamusta! Kuya Xiam here. Dito naka-display ang FAQ version at active answer nang hiwalay.',
                    target: 'knowledge-detail-bar',
                },
                {
                    title: 'Content and version history',
                    titleFil: 'I-check ang status at version history',
                    text: 'Review the displayed content and version state. Expand technical details only when needed; event times use Manila time.',
                    textFil: 'I-review ang current status badge, content, at version history sa card na ito (Manila time ang lahat ng timestamps).',
                    target: 'knowledge-detail-status',
                },
                {
                    title: 'Available actions',
                    titleFil: 'Authorized review at publish controls',
                    text: 'Use only the review, extraction, publication or withdrawal controls actually offered to your account. Approval and publication remain separate, and author self-approval is not granted.',
                    textFil: 'Gamitin lang ang review, approval, o publish actions na naka-enable sa account mo; hiwalay pa rin ang author at approver.',
                    target: 'content-detail-actions',
                },
            ], 4);
        }
    }
    if (component === 'Admission/Inquiries/Index') {
        const id = 'page:Admission/Inquiries/Index';
        if (props.page_state === 'denied') {
            return guide(id, 'Messages Guide', [{
                title: 'Messages unavailable',
                titleFil: 'Hindi available ang Messages',
                text: 'No messaging actions are available in this view. Return to your workspace or contact your administrator if you need help.',
                textFil: 'Walang messaging actions na available sa view na ito sa current access mo.',
            }], 3);
        }
        const showingDetail = Boolean(props.selected_message && !props.list_mode);
        if (showingDetail) {
            return guide(id, 'Messages Guide', [
                {
                    title: 'Your conversations',
                    titleFil: 'Kamusta! Active Inquiry Thread',
                    text: 'This workspace lists conversations available to your account. A link to a case or program does not grant extra access.',
                    textFil: 'Kamusta! Kuya Xiam here. Ipinapakita rito ang active conversation thread na kasama sa scope mo.',
                    target: 'messages-thread-header',
                },
                {
                    title: 'Check who can read your reply',
                    titleFil: 'I-verify kung sino ang nakakabasa ng reply',
                    text: 'Check the audience shown before replying. On mobile, use Back to return to the list. A message does not change a case or academic decision.',
                    textFil: 'I-check muna ang thread participants bago mag-reply; hindi nagbabago ng case o academic verdict ang pag-send ng message.',
                    target: 'messages-conversation',
                },
                {
                    title: 'Stay within conversation boundaries',
                    titleFil: 'Inbox switching at privacy',
                    text: 'Return to the inbox pane to inspect another thread or filter messages. Avoid pasting credentials, raw scores, or unrelated applicant records in chat.',
                    textFil: 'Balikan ang inbox list para lumipat ng thread, at huwag mag-share ng credentials o unrelated personal details sa chat.',
                },
            ], 3);
        }
        if (props.start_requested) {
            return guide(id, 'Messages Guide', [
                {
                    title: 'Your conversations',
                    titleFil: 'Kamusta! Office Messages Inbox',
                    text: 'This workspace lists conversations available to your account. A link to a case or program does not grant extra access.',
                    textFil: 'Kamusta! Kuya Xiam here. Nandito ang inbox pane at conversation composer para sa office messages.',
                    target: 'messages-inbox-pane',
                },
                {
                    title: 'Start a conversation',
                    titleFil: 'Piliin ang conversation type at recipient',
                    text: 'Review the available conversation types and recipients. If no start options are shown, return to the inbox. Nothing is sent by this guide.',
                    textFil: 'Piliin dito ang available conversation type at recipient; walang ipinapadalang message ang guide na ito.',
                    target: 'messages-conversation',
                },
                {
                    title: 'Sending requires explicit confirmation',
                    titleFil: 'Siguraduhin ang recipient bago mag-send',
                    text: 'Verify the target recipient and subject before submitting a new inquiry thread; sent threads become part of the office record.',
                    textFil: 'I-verify muna ang recipient at message bago i-submit dahil mare-record ang thread sa office log.',
                },
            ], 3);
        }
        return guide(id, 'Messages Guide', [
            {
                title: 'Your conversations',
                titleFil: 'Kamusta! Office Messages Workspace',
                text: 'This workspace lists conversations available to your account. A link to a case or program does not grant extra access.',
                textFil: 'Kamusta! Kuya Xiam here. Dito nakalista ang lahat ng office at applicant inquiries sa scope ng account mo.',
                target: 'messages-title',
            },
            {
                title: 'Find a conversation',
                titleFil: 'Maghanap gamit ang inbox filters',
                text: 'Use the filters shown to find an existing conversation. If New message is available, use it to see which conversation types you can start.',
                textFil: 'Gamitin ang filter controls para mahanap ang thread, o i-click ang New message kung kailangan magsimula ng bago.',
                target: 'messages-filter-form',
            },
            {
                title: 'Select a thread from the inbox',
                titleFil: 'Pumili ng thread sa inbox list',
                text: 'Open any conversation in the inbox list to inspect its messages and reply within your authorized office scope.',
                textFil: 'I-click ang kahit anong thread sa inbox list para basahin ang conversation o sumagot kung authorized.',
                target: 'messages-inbox-list',
            },
        ], 3);
    }
    if (component.startsWith('Communications/Policies/')) {
        const form = component !== 'Communications/Policies/Index';
        if (form) {
            return guide(`page:${component}`, 'Public Policies Guide', [
                {
                    title: 'Public policies',
                    titleFil: 'Kamusta! Public Policies Editor',
                    text: 'These documents use the public-policy lifecycle. Internal staff procedures and FAQs are separate; publication does not designate the applicant-consent policy.',
                    textFil: 'Kamusta! Kuya Xiam here. Gamit dito ang public-policy lifecycle—hiwalay ito sa internal procedures at FAQs.',
                    target: 'policy-workspace-tabs',
                },
                {
                    title: 'Prepare the policy',
                    titleFil: 'Ihanda ang policy details',
                    text: 'Review the issuer, any program target and policy content. Save draft keeps the public version unchanged.',
                    textFil: 'I-verify ang issuing office, target placement, title, at plain-text content; draft pa lang ang Save draft.',
                    target: 'policy-details-section',
                },
                {
                    title: 'Explicit publication',
                    titleFil: 'Version history at explicit publish',
                    text: 'Publish after saving is optional, defaults off and appears only for an authorized publisher. Otherwise save a draft and follow the available publication process. Internal procedures and FAQs do not use this shortcut.',
                    textFil: 'Optional ang Publish after saving at para lang sa authorized publishers; naka-record sa aside panel ang revision history.',
                    target: 'policy-history-aside',
                },
            ], 2);
        }
        return guide(`page:${component}`, 'Public Policies Guide', [
            {
                title: 'Public policies',
                titleFil: 'Kamusta! Public Policies Workspace',
                text: 'These documents use the public-policy lifecycle. Internal staff procedures and FAQs are separate; publication does not designate the applicant-consent policy.',
                textFil: 'Kamusta! Kuya Xiam here. Dito naka-manage ang public policies at consent designation, hiwalay sa internal procedures.',
                target: 'policies-privacy-designation',
            },
            {
                title: 'Find a policy',
                titleFil: 'Maghanap at mag-filter ng policies',
                text: 'Search and filter the records, review status, and open the available policy actions.',
                textFil: 'Gamitin ang filter toolbar para hanapin ang policy records by status o placement.',
                target: 'policies-filter-toolbar',
            },
            {
                title: 'Explicit publication',
                titleFil: 'I-review ang list bago mag-publish',
                text: 'Inspect drafts and published policies in the catalog below; only authorized publishers can publish or withdraw public policies.',
                textFil: 'I-check ang status ng bawat entry sa catalog list; authorized publishers lang ang pwedeng mag-publish o mag-withdraw.',
                target: 'policies-catalog-list',
            },
        ], 2);
    }
    return undefined;
}
