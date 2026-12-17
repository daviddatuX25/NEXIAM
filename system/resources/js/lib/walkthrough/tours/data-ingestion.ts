import type {
    DataIngestionContext,
    TourDefinition,
    TourDestination,
    TourStep,
} from '../types';

type Ctx = DataIngestionContext;

const done: TourDestination = { kind: 'complete' };

export function buildDataIngestionTour(c?: Readonly<Ctx>): TourDefinition<Ctx> {
    const builder = Boolean(c?.builderOpen);
    const steps: TourStep<Ctx>[] = [
        {
            id: 'welcome',
            phase: 'overview',
            title: builder
                ? 'Build your import template'
                : 'Prepare, upload, then review',
            titleFil: builder
                ? 'Gumawa ng Import Template'
                : 'Mag-prepare, Mag-upload, at Mag-review',
            text: builder
                ? 'Choose the columns you need before collecting spreadsheet rows. This builder only prepares headers: it does not import applicants or scores.'
                : 'Prepare a template, upload your workbook, then review its saved rows before confirming any records. Applicant intake, exam scores and combined imports keep their own permission and review rules.',
            textFil: builder
                ? 'Piliin ang exact columns na kailangan bago punan ang spreadsheet. Headers lang ang ginagawa ng builder na ito — hindi pa ito nag-i-import ng applicants o scores.'
                : 'Mag-prepare ng template, mag-upload ng workbook, at i-review ang saved rows bago mag-confirm ng records. Hiwalay ang permission rules ng applicant intake, scores, at combined imports.',
            emotion: 'hi',
            speechMode: 'instant',
            target: builder ? undefined : { dataTour: 'data-ingestion-nav', scopeKey: 'data-ingestion' },
            advance: { kind: 'next', destination: done },
        },
    ];

    if (builder) {
        steps.push({
            id: 'template-context',
            phase: 'concept',
            title: 'Choose the right import context',
            titleFil: 'Piliin ang Tamang Import Context',
            text:
                c?.activePreset === 'applicants_only'
                    ? 'Applicant templates follow the selected academic year and semester’s intake policy. Required identity and admission fields stay included. No Test Kit is needed for applicant-only intake.'
                    : 'Score-bearing templates need an exact locked Test Kit version. Use the compatible completed session when importing existing applicants’ scores. The selected setup determines accepted inputs; a numeric value alone does not tell NEXIAM whether it is raw or final.',
            textFil:
                c?.activePreset === 'applicants_only'
                    ? 'Sumusunod ang applicant templates sa intake policy ng napiling academic cycle. Naka-lock ang required identity fields at hindi kailangan ng Test Kit.'
                    : 'Kailangan ng exact locked Test Kit version para sa score-bearing templates. Piliin din ang compatible completed session kung existing applicants ang may scores.',
            emotion: 'thinking',
            target: { dataTour: 'import-template-context' },
            advance: { kind: 'next', destination: done },
        });
        if (c?.hasTemplateSchema) {
            steps.push({
                id: 'template-fields',
                phase: 'workflow',
                title: 'Pick supported headers',
                titleFil: 'Piliin ang Supported Headers',
                text: 'Search by label, exact code or a supported alternate spelling. Required columns are locked; optional columns can be removed. Searching does not remove selected columns. Score columns come from the chosen setup, not a fixed six-area list.',
                textFil: 'Mag-search gamit ang label, exact code, o alternate spelling. Naka-lock ang required columns; pwede mong alisin ang optional columns.',
                emotion: 'searching-paper',
                target: { dataTour: 'import-template-fields' },
                advance: { kind: 'next', destination: done },
            });
            if (c?.hasFieldDetails) {
                steps.push({
                    id: 'template-details',
                    phase: 'concept',
                    title: 'Check meaning, source and format',
                    titleFil: 'I-check ang Format at Source',
                    text: 'Read the field’s source, format and example before filling it. Applicant No. matches an existing NEXIAM application number, such as ICAT-TC2026-0001; it is not automatically a school LRN. Similar-looking score codes are not interchangeable.',
                    textFil: 'Basahin muna ang source, format, at example ng bawat column. Ang Applicant No. ay tumutugma sa NEXIAM application number (hal. ICAT-TC2026-0001), hindi school LRN.',
                    emotion: 'thinking',
                    target: { dataTour: 'import-template-details' },
                    advance: { kind: 'next', destination: done },
                });
            }
            steps.push({
                id: 'template-preview',
                phase: 'workflow',
                title: 'Preview, copy or download',
                titleFil: 'Preview, Copy o Download CSV',
                text: 'The preview is the exact ordered header row. Copy all headers pastes columns into a spreadsheet; Download CSV creates a headers-only file. Neither action creates records. If the policy or scoring setup changes, refresh and review before downloading again.',
                textFil: 'Ang preview ang exact order ng header row. Pwede mong i-copy ang headers o i-download bilang CSV — walang records na maki-create sa pag-download.',
                emotion: 'thumbs-up',
                target: { dataTour: 'import-template-preview' },
                advance: { kind: 'next', destination: done },
            });
        } else {
            steps.push({
                id: 'template-prerequisites',
                phase: 'guidance',
                title: 'Resolve the context before choosing columns',
                titleFil: 'Ayusin muna ang Context',
                text: 'The header list is not ready yet. Select the required context, or read the displayed setup or connection error and retry. NEXIAM will not substitute an unrelated kit or a guessed header list.',
                textFil: 'Hindi pa ready ang header list. Piliin muna ang required context o basahin ang setup error bago mag-retry.',
                emotion: 'thinking',
                target: { dataTour: 'import-template-context' },
                advance: { kind: 'next', destination: done },
            });
        }
    } else {
        if (c?.hasTemplateEntry) {
            steps.push({
                id: 'template-entry',
                phase: 'workflow',
                title: 'Start with a template',
                titleFil: 'Magsimula sa Build Import Template',
                text: 'Build import template lets you discover exact headers, inspect their sources and formats, and choose optional columns before downloading. Applicant-only, score-only and combined files use different contracts.',
                textFil: 'Gamitin ang Build import template para makita ang exact headers, format rules, at optional columns bago mag-download ng file.',
                emotion: 'searching-paper',
                target: { dataTour: 'import-template-entry', scopeKey: 'data-ingestion' },
                advance: { kind: 'next', destination: done },
            });
        }
        if (c?.hasUploader) {
            steps.push({
                id: 'upload',
                phase: 'workflow',
                title: 'Upload for analysis',
                titleFil: 'Mag-upload para sa Analysis',
                text: 'Upload CSV, TXT, XLSX or XLS. Analysis checks the workbook and suggests a mode; it is not an import or permission grant. Score imports need the correct completed session and exact Test Kit context.',
                textFil: 'Mag-upload ng CSV, TXT, XLSX, o XLS file. Tinitingnan ng analysis ang structure ng workbook at nagbibigay ng suggested mode — hindi pa ito nagko-commit ng data.',
                emotion: 'searching-paper',
                target: { dataTour: 'data-ingestion-uploader', scopeKey: 'data-ingestion' },
                advance: { kind: 'next', destination: done },
            });
        }
        if (c?.hasAnalysisResult) {
            steps.push({
                id: 'analysis',
                phase: 'workflow',
                title: 'Check mappings before staging',
                titleFil: 'I-check ang File Checks bago mag-Stage',
                text: 'Check the detected columns, missing fields and worksheet targets. Correct invalid or ambiguous mappings before saving rows for review. Analysis does not confirm that the rows have been committed.',
                textFil: 'I-check ang detected sheets, mode, at File checks bago pindutin ang Stage for review. Ang staging ay nagse-save lang ng draft batch.',
                emotion: 'thinking',
                target: { dataTour: 'data-ingestion-preview', scopeKey: 'data-ingestion' },
                advance: { kind: 'next', destination: done },
            });
        }
        if (steps.length < 2) {
            steps.push({
                id: 'views-overview',
                phase: 'workflow',
                title: 'Track pending approvals and history',
                titleFil: 'Pending Approval & Batch History',
                text: 'Switch between Upload, Pending Approval, and Batch History tabs to track staged spreadsheets and open row-level review screens.',
                textFil: 'Mag-switch between Upload, Pending Approval, at Batch History tabs para i-track ang staged batches at buksan ang review screen.',
                emotion: 'searching-paper',
                target: { dataTour: 'data-ingestion-nav', scopeKey: 'data-ingestion' },
                advance: { kind: 'next', destination: done },
            });
        }
    }

    steps.push({
        id: 'review-boundary',
        phase: 'guidance',
        title: 'Review is separate from commitment',
        titleFil: 'Hiwalay ang Review sa Commitment',
        text: 'Review valid and invalid saved rows before confirming. A combined import may wait for Registrar consent; Guidance then performs its authorized scoring phase. Failed rows keep explicit outcomes, and retry must not duplicate already committed work. The guide never uploads or commits for you.',
        textFil: 'I-review muna ang valid at invalid rows bago mag-confirm. Sa combined imports, hintayin muna ang Registrar consent bago ituloy ng Guidance ang scoring phase. Hindi nag-u-upload o nagko-commit ang guide na ito.',
        emotion: 'thumbs-up',
        speechMode: 'instant',
        target: builder ? undefined : { dataTour: 'data-ingestion-nav', scopeKey: 'data-ingestion' },
        advance: { kind: 'next', destination: done },
    });
    for (let index = 0; index < steps.length - 1; index += 1) {
        steps[index] = {
            ...steps[index],
            advance: {
                kind: 'next',
                destination: { kind: 'step', stepId: steps[index + 1].id },
            },
        };
    }
    return {
        id: 'data-ingestion',
        revision: 4,
        variant: builder ? 'template' : 'upload',
        title: 'Import template and review guide',
        domain: 'setup',
        persona: 'staff-copilot',
        start: 'welcome',
        allowAskAi: false,
        steps,
    };
}

export const dataIngestionTour = buildDataIngestionTour;
