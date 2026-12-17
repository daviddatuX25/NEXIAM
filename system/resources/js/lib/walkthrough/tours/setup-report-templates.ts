import type { TourDefinition, TourStep } from '../types';

interface ReportTemplateGuideProps {
    surface?: { title?: string; surface_key?: string } | null;
    templates?: readonly unknown[] | null;
    template?: { name?: string } | null;
    draft?: { id?: string | number } | null;
}

const guide = (id: string, title: string, steps: TourStep[]): TourDefinition => ({
    id,
    revision: 2,
    title,
    domain: 'setup',
    persona: 'staff-copilot',
    start: 'overview',
    steps,
});

export function buildSetupReportTemplateIndexGuide(): TourDefinition {
    return guide('page:Setup/ReportTemplates/Index', 'Document & Template Hub Guide', [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Find a template area',
            titleFil: 'Kamusta! Document & Template Hub',
            text: 'This hub groups report and document templates by authorized desks, with institutional baselines kept separate. Choose a surface to review its scope and available layouts.',
            textFil: 'Kamusta! Kuya Xiam here. Dito naka-group ang report at document templates ayon sa authorized desks, hiwalay sa institutional baselines.',
            target: { dataTour: 'setup-report-templates-heading' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'desks' } },
        },
        {
            id: 'desks',
            phase: 'workflow',
            title: 'Switch desks and filter templates',
            titleFil: 'Mag-switch sa desk tabs at search filters',
            text: 'Use the desk tabs, folder tags, and search/office filters to locate templates without opening or issuing generated report output.',
            textFil: 'Gamitin ang desk tabs at search filters dito para mahanap ang template surface nang hindi naglalabas ng report output.',
            target: { dataTour: 'setup-report-templates-tabs' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'boundaries' } },
        },
        {
            id: 'boundaries',
            phase: 'guidance',
            title: 'Templates are not reports',
            titleFil: 'Hiwalay ang layout templates sa actual reports',
            text: 'A template describes layout and approved data scope. It does not contain a generated report, issue a document, or authorize an export. Preview and print tasks use separate controls.',
            textFil: 'Layout at allowed fields lang ang template—hindi ito generated report o official print command.',
            target: { dataTour: 'setup-report-templates-filters' },
            advance: { kind: 'next', destination: { kind: 'complete' } },
        },
    ]);
}

export function buildSetupReportTemplateSurfaceGuide(
    props?: ReportTemplateGuideProps | null,
): TourDefinition {
    const surfaceTitle = props?.surface?.title;
    const scope = surfaceTitle ? ` for ${surfaceTitle}` : '';
    const hasTemplates = Array.isArray(props?.templates) && props.templates.length > 0;
    return guide('page:Setup/ReportTemplates/Surface', 'Report Template Surface Guide', [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Review this surface',
            titleFil: 'Kamusta! Report Surface Overview',
            text: `This surface${scope} lists its configured layouts${hasTemplates ? ' and their current availability' : ', or indicates that no templates are currently listed'}. Template contents and report output remain private and are intentionally not highlighted.`,
            textFil: `Kamusta! Kuya Xiam here. Dito naka-list ang configured layouts${surfaceTitle ? ` para sa ${surfaceTitle}` : ''}. Hindi inilalantad ng guide ang template contents.`,
            target: { dataTour: 'setup-report-surface-header' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'catalog' } },
        },
        {
            id: 'catalog',
            phase: 'workflow',
            title: 'Browse layouts or add a template',
            titleFil: 'I-review ang layouts o gumawa ng bago',
            text: 'Review the template list shown here or select New Template to start an empty layout draft without generating a report.',
            textFil: 'I-check ang status ng nakalistang templates dito, o gamitin ang New Template kapag gagawa ng bagong layout draft.',
            target: { dataTour: 'setup-report-surface-actions' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'boundaries' } },
        },
        {
            id: 'boundaries',
            phase: 'guidance',
            title: 'Preview is not issuance',
            titleFil: 'Preview lang ito, hindi issuance',
            text: 'A preview helps inspect layout; it does not issue a report, publish a template, or export report values. Use the separate authorized workflow for any official output.',
            textFil: 'Layout check lang ang preview; hiwalay pa rin ang authorized workflow para mag-publish o mag-export ng report.',
            target: { dataTour: 'setup-report-surface-list' },
            advance: { kind: 'next', destination: { kind: 'complete' } },
        },
    ]);
}

export function buildSetupReportTemplateCreateGuide(
    props?: ReportTemplateGuideProps | null,
): TourDefinition {
    const restoredDraft = props?.draft != null;
    const scope = props?.surface?.title ? ` for ${props.surface.title}` : '';
    return guide('page:Setup/ReportTemplates/Create', 'Create Report Template Guide', [
        {
            id: 'overview',
            phase: 'overview',
            title: restoredDraft ? 'Continue the restored draft' : 'Prepare a new template draft',
            titleFil: restoredDraft ? 'Kamusta! Ituloy ang Restored Draft' : 'Kamusta! Bagong Template Draft',
            text: restoredDraft
                ? `This page has a restored draft${scope}. Review its scope and saved draft state before continuing; template contents are not shown in this guide.`
                : `This page starts a new template draft${scope}. The editor's field policy defines the allowed data scope; this guide does not inspect its fields or template content.`,
            textFil: restoredDraft
                ? 'Kamusta! Kuya Xiam here. May restored template draft dito; i-check muna ang allowed scope bago magpatuloy.'
                : 'Kamusta! Kuya Xiam here. Dito naghahanda ng bagong report template draft ayon sa allowed field policy.',
            target: { dataTour: 'setup-report-form-header' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'workspace' } },
        },
        {
            id: 'workspace',
            phase: 'workflow',
            title: 'Work within the allowed field policy',
            titleFil: 'Gamitin ang template editor workspace',
            text: 'Configure template blocks inside the editor workspace while keeping individual field payloads, preview data, and print controls untouched by guidance.',
            textFil: 'I-arrange ang layout sa editor workspace na ito; guide lang ito at hindi gumagalaw ng fields o preview payloads.',
            target: { dataTour: 'setup-report-form-workspace' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'boundaries' } },
        },
        {
            id: 'boundaries',
            phase: 'guidance',
            title: 'Preview and save boundaries',
            titleFil: 'Hiwalay ang preview/save sa report issuance',
            text: 'Saving or previewing does not publish or issue a report. Review the finished template through the authorized workflow; this walkthrough never changes, previews, or publishes it.',
            textFil: 'Hindi agad nagpa-publish o naglalabas ng report ang Save o Preview; dadaan muna ito sa authorized workflow.',
            target: null,
            advance: { kind: 'next', destination: { kind: 'complete' } },
        },
    ]);
}

export function buildSetupReportTemplateEditGuide(
    props?: ReportTemplateGuideProps | null,
): TourDefinition {
    const isDraft = props?.draft != null;
    const name = props?.template?.name;
    const subject = name ? `“${name}”` : 'this template';
    return guide('page:Setup/ReportTemplates/Edit', 'Edit Report Template Guide', [
        {
            id: 'overview',
            phase: 'overview',
            title: isDraft ? 'Review draft work' : 'Review the committed template',
            titleFil: isDraft ? 'Kamusta! I-review ang Draft Work' : 'Kamusta! I-edit ang Template Layout',
            text: isDraft
                ? `Draft work for ${subject} is available here. Check its allowed scope and draft status in the editor; this guide does not read template contents.`
                : `This page opens the committed template ${subject}. Any changes remain separate draft work until the authorized save or activation workflow is used.`,
            textFil: isDraft
                ? 'Kamusta! Kuya Xiam here. May saved draft work para sa template na ito; nananatiling hiwalay ito hanggang ma-confirm.'
                : 'Kamusta! Kuya Xiam here. Bukas dito ang committed template layout para sa maingat na editing.',
            target: { dataTour: 'setup-report-form-header' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'workspace' } },
        },
        {
            id: 'workspace',
            phase: 'workflow',
            title: 'Adjust layout safely',
            titleFil: 'I-adjust ang layout sa editor workspace',
            text: 'Edit layout structure within the studio shell without automatically replacing the active baseline or triggering report output.',
            textFil: 'I-edit ang structure sa studio shell na ito nang hindi awtomatikong pinapalitan ang active template o nagpi-print.',
            target: { dataTour: 'setup-report-form-workspace' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'boundaries' } },
        },
        {
            id: 'boundaries',
            phase: 'guidance',
            title: 'Preview is not issuance',
            titleFil: 'Preview ay layout check lang',
            text: 'Preview is for layout review only; it does not issue report output or publish template changes. Keep report values, preview payload, editor controls, and publish or issue actions out of walkthrough highlights.',
            textFil: 'Layout review lang ang preview; hindi ito nag-i-issue ng report values o nagpa-publish ng changes.',
            target: null,
            advance: { kind: 'next', destination: { kind: 'complete' } },
        },
    ]);
}
