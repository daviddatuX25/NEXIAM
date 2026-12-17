import type { TourDefinition, TourStep } from '../types';

export interface SetupOmrReadinessGuideContext {
    readonly hasKitContext: boolean;
    readonly hasSetupHold?: boolean;
    readonly hasOpenSession?: boolean;
    readonly busy?: boolean;
    readonly dirty?: boolean;
}

export interface SetupOmrIntakeGuideContext {
    readonly dirty?: boolean;
    readonly saving?: boolean;
    readonly hasError?: boolean;
    readonly hasStatus?: boolean;
}

export interface SetupOmrTemplateCatalogGuideContext {
    readonly templateCount: number;
    readonly activeVersionCount?: number;
    readonly draftVersionCount?: number;
}

export interface SetupOmrCanonicalCatalogGuideContext {
    readonly readyAnswerSheetCount: number;
    readonly draftCount: number;
    readonly kitScoped?: boolean;
    readonly readOnly?: boolean;
}

const complete = { kind: 'complete' } as const;

function guide(
    id: string,
    title: string,
    titleFil: string,
    text: string,
    textFil: string,
    step2: { title: string; titleFil: string; text: string; textFil: string; target: string | null },
    target1: string | null,
    target3: string | null,
): TourDefinition {
    const steps: TourStep[] = [
        {
            id: 'overview',
            phase: 'overview',
            title,
            titleFil,
            text,
            textFil,
            emotion: 'hi',
            target: target1 ? { dataTour: target1 } : null,
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'workspace-flow' } },
        },
        {
            id: 'workspace-flow',
            phase: 'workflow',
            title: step2.title,
            titleFil: step2.titleFil,
            text: step2.text,
            textFil: step2.textFil,
            emotion: 'talking-presenting',
            target: step2.target ? { dataTour: step2.target } : null,
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'workflow-boundary' } },
        },
        {
            id: 'workflow-boundary',
            phase: 'guidance',
            title: 'Keep the workflow in its setup state',
            titleFil: 'Setup boundary lang ito',
            text: 'Use the controls shown on this page and follow its permission, status, and validation messages. This guide does not start a rehearsal, submit a bundle, create or import a sheet, activate a version, or establish physical qualification.',
            textFil: 'Gamitin ang controls dito ayon sa status at permissions ng account mo. Hindi ito nagsisimula ng rehearsal, nag-i-import, o nag-a-activate ng version.',
            emotion: 'thinking',
            target: target3 ? { dataTour: target3 } : null,
            advance: { kind: 'next', destination: complete },
        },
    ];

    return {
        id,
        revision: 2,
        title,
        domain: 'setup',
        persona: 'staff-copilot',
        start: 'overview',
        allowAskAi: false,
        steps,
    };
}

export function buildSetupOmrReadinessGuide(context: SetupOmrReadinessGuideContext): TourDefinition {
    const blocked = Boolean(context.hasOpenSession || context.busy || context.dirty);
    const text = context.hasOpenSession
        ? 'An open Mock session is available to resume. Continue or close that session using the page controls; this guide will not overlay an active session.'
        : !context.hasKitContext
          ? 'This page rehearses a pinned Test Kit. Select a Test Kit first; no material is selected or verified by this page guide.'
          : context.hasSetupHold
            ? 'The pinned Test Kit currently has a Mock guide or setup hold. Review the visible hold and resolve it through the available workflow; a preview does not establish physical qualification or operational readiness.'
            : context.dirty || context.busy
              ? 'The Mock setup is being changed or prepared. Finish or leave that work before opening the guide; the guide does not launch a rehearsal.'
              : 'This page prepares a Mock rehearsal from the pinned Test Kit and its exact materials. The shading preview is for rehearsal only; it does not establish physical qualification, acceptance, or operational readiness.';
    const textFil = context.hasOpenSession
        ? 'Kamusta! Kuya Xiam here. May bukas na Mock session ngayon—tapusin o isara muna bago ituloy ang guide.'
        : !context.hasKitContext
          ? 'Kamusta! Kuya Xiam here. Pumili muna ng Test Kit bago mag-mock OMR rehearsal.'
          : blocked
            ? 'Kamusta! Kuya Xiam here. May pending update sa mock setup—tapusin muna bago ituloy.'
            : 'Kamusta! Kuya Xiam here. Rehearsal mode ito gamit ang pinned Test Kit at exact materials nito, hiwalay sa actual scoring.';

    return guide(
        'page:Setup/OmrTest',
        'OMR Mock Readiness Guide',
        'Kamusta! OMR Mock Session',
        text,
        textFil,
        {
            title: context.hasKitContext ? 'Inspect pinned kit context' : 'Review Test Kit requirement',
            titleFil: context.hasKitContext ? 'I-check ang pinned Test Kit context' : 'Tingnan ang Test Kit requirement',
            text: context.hasKitContext
                ? 'Verify the locked answer sheet, booklet set, and test setup shown in the pinned context summary before starting a dry run.'
                : 'Return to Test Kits when ready to select a locked kit version for your rehearsal.',
            textFil: context.hasKitContext
                ? 'I-verify rito ang nakapinned na Answer Sheet, Booklet, at Test Setup bago mag-dry run.'
                : 'Bumalik sa Test Kits kapag handa ka nang pumili ng locked kit para sa dry run.',
            target: blocked ? null : context.hasKitContext ? 'omr-mock-kit-context' : 'omr-mock-kit-notice',
        },
        blocked ? null : context.hasKitContext ? 'omr-mock-batch-setup' : 'omr-kit-required',
        blocked ? null : 'omr-mock-header',
    );
}

export function buildSetupOmrIntakeGuide(context: SetupOmrIntakeGuideContext = {}): TourDefinition {
    const blocked = Boolean(context.saving || context.dirty);
    const text = context.saving
        ? 'Bundle registration is in progress. Let the current submission finish before continuing; the guide does not submit or verify files.'
        : context.dirty
          ? 'The bundle form contains an entered code or selected files. Keep working in the form and replay the guide after clearing or submitting that work.'
          : context.hasError
            ? 'The last bundle registration reported an error. Review the page message and the required package structure; this guide does not infer that any file is verified.'
            : context.hasStatus
              ? 'The page reports a bundle registration status. That message does not establish activation or physical qualification; use this form only for a new package submission.'
              : 'Registering a Native OMRChecker bundle submits its template, configuration, manifest, and reference assets for processing. A successful upload does not itself establish activation or physical qualification.';
    const textFil = blocked
        ? 'Kamusta! Kuya Xiam here. May selected files o pending upload sa bundle form—tapusin muna bago mag-replay.'
        : 'Kamusta! Kuya Xiam here. Dito nire-register ang verified Native OMRChecker bundle (.json at reference assets).';

    return guide(
        'page:Setup/OmrConfiguration/Intake',
        'Native OMR Bundle Intake Guide',
        'Kamusta! Native OMR Bundle Intake',
        text,
        textFil,
        {
            title: 'Verify expected bundle files',
            titleFil: 'I-check ang required package structure',
            text: 'Match template.json, config.json, and manifest.json against the package structure reference before submitting a bundle.',
            textFil: 'Siguraduhing kumpleto ang template.json, config.json, at manifest.json base sa Bundle Structure guide card dito.',
            target: blocked ? null : 'omr-bundle-structure',
        },
        blocked ? null : 'omr-bundle-package-files',
        blocked ? null : 'omr-bundle-intake-header',
    );
}

export function buildSetupOmrTemplateCatalogGuide(context: SetupOmrTemplateCatalogGuideContext): TourDefinition {
    const text = context.templateCount === 0
        ? 'No answer-sheet templates are listed. This catalog is empty; creating a sheet or registering a bundle is a separate action.'
        : `${context.templateCount} answer-sheet ${context.templateCount === 1 ? 'template is' : 'templates are'} listed. ${context.activeVersionCount ?? 0} active version${context.activeVersionCount === 1 ? '' : 's'} and ${context.draftVersionCount ?? 0} draft version${context.draftVersionCount === 1 ? '' : 's'} are represented. A draft is not active, and a catalog entry does not establish physical qualification.`;

    return guide(
        'page:Setup/OmrConfiguration/Templates/Index',
        'Answer-Sheet Template Catalog Guide',
        'Kamusta! Answer-Sheet Templates',
        text,
        `Kamusta! Kuya Xiam here. May ${context.templateCount} answer-sheet templates dito (${context.activeVersionCount ?? 0} active, ${context.draftVersionCount ?? 0} draft).`,
        {
            title: 'Start new sheets or inspect bundles',
            titleFil: 'Gumawa ng sheet o mag-register ng bundle',
            text: 'Use New answer sheet to open the visual studio or Register bundle for an existing OMRChecker package.',
            textFil: 'Gamitin ang New answer sheet para sa visual studio, o Register bundle para sa ready OMR package.',
            target: 'omr-template-actions',
        },
        'omr-template-catalog',
        'omr-template-index-header',
    );
}

export function buildSetupOmrCanonicalCatalogGuide(context: SetupOmrCanonicalCatalogGuideContext): TourDefinition {
    const text = context.kitScoped
        ? context.readOnly
            ? 'This Answer Sheet Studio view is scoped to a read-only exact Test Kit pin. The visible draft catalog is for review; the guide does not change the pin or grant edit permission.'
            : 'This Answer Sheet Studio view is scoped to a Test Kit preparation. Drafts and selected versions remain preparation state; this guide does not activate or select material.'
        : context.draftCount === 0 && context.readyAnswerSheetCount === 0
          ? 'No ready Answer Sheet versions or authoring drafts are listed. Creating, importing, compiling, or activating material is a separate workflow.'
          : `${context.readyAnswerSheetCount} ready Answer Sheet ${context.readyAnswerSheetCount === 1 ? 'version is' : 'versions are'} listed and ${context.draftCount} authoring ${context.draftCount === 1 ? 'draft is' : 'drafts are'} listed. Drafts remain authoring state; ready status does not establish production authorization or physical qualification.`;

    return guide(
        'page:Setup/OmrConfiguration/Canonical/Index',
        'Canonical Answer Sheet Catalog Guide',
        'Kamusta! Answer Sheet Studio Catalog',
        text,
        context.kitScoped
            ? 'Kamusta! Kuya Xiam here. Naka-scope ang Answer Sheet Studio na ito sa napiling Test Kit.'
            : `Kamusta! Kuya Xiam here. May ${context.readyAnswerSheetCount} ready Answer Sheets at ${context.draftCount} drafts dito.`,
        {
            title: 'Separate ready sheets from drafts',
            titleFil: 'Hiwalay ang ready sheets sa authoring drafts',
            text: 'Compiled ready versions stay separate from editable drafts below; choose an action in the top bar only when authorized.',
            textFil: 'Tingnan dito ang kaibahan ng ready compiled sheets sa editable drafts bago mag-import o gumawa ng bago.',
            target: context.kitScoped ? 'omr-ready-answer-sheets' : 'omr-answer-sheet-drafts',
        },
        context.kitScoped ? 'omr-answer-sheet-drafts' : 'omr-ready-answer-sheets',
        'omr-canonical-studio-actions',
    );
}

export interface SetupOmrTemplateDetailGuideContext {
    readonly versionCount: number;
    readonly activeVersionCount: number;
    readonly draftVersionCount: number;
    readonly dirty?: boolean;
    readonly saving?: boolean;
    readonly editorOpen?: boolean;
    readonly retirementOpen?: boolean;
    readonly dryRunBusy?: boolean;
}

export function buildSetupOmrTemplateDetailGuide(
    context: SetupOmrTemplateDetailGuideContext,
): TourDefinition {
    const blocked = Boolean(
        context.dirty ||
            context.saving ||
            context.editorOpen ||
            context.retirementOpen ||
            context.dryRunBusy,
    );
    const text = context.saving
        ? 'A template update is in progress. Wait for the request to finish before opening Show Me.'
        : context.retirementOpen
          ? 'A retirement confirmation is open. Finish or cancel that decision before opening Show Me.'
          : context.editorOpen || context.dirty
            ? 'The template has an open editor or unsaved changes. Finish or discard that work before opening Show Me.'
            : context.versionCount === 0
              ? 'No versions are registered for this answer-sheet template yet. Version history and Dry Run controls appear after a version is created.'
              : `This template has ${context.versionCount} version records: ${context.activeVersionCount} active and ${context.draftVersionCount} draft. Drafts are not active, and a Dry Run does not establish physical qualification.`;

    return guide(
        'page:Setup/OmrConfiguration/Templates/Show',
        'Answer-Sheet Template Guide',
        'Kamusta! Template Versions & History',
        text,
        blocked
            ? 'Kamusta! Kuya Xiam here. May pending operation o nakabukas na dialog—tapusin muna bago mag-replay.'
            : `Kamusta! Kuya Xiam here. May ${context.versionCount} template versions dito (${context.activeVersionCount} active, ${context.draftVersionCount} draft).`,
        {
            title: 'Return to studio for new revisions',
            titleFil: 'Pumunta sa Answer Sheet Studio',
            text: 'Use the studio shortcut in the header to create or adjust layouts while preserving immutable active versions.',
            textFil: 'Gamitin ang Answer Sheet Studio shortcut sa itaas kung gagawa ng bagong layout revision.',
            target: blocked ? null : 'omr-template-detail-actions',
        },
        blocked ? null : 'omr-template-version-history',
        blocked ? null : 'omr-template-detail-header',
    );
}

export interface SetupOmrCanonicalWorkflowGuideContext {
    readonly stage: string;
    readonly kitScoped?: boolean;
    readonly readOnly?: boolean;
    readonly canEdit?: boolean;
    readonly dirty?: boolean;
    readonly busy?: boolean;
}

export function buildSetupOmrCanonicalWorkflowGuide(
    context: SetupOmrCanonicalWorkflowGuideContext,
): TourDefinition {
    const blocked = Boolean(context.dirty || context.busy);
    const stageText =
        context.stage === 'blank_print'
            ? 'The current stage records a blank Answer Sheet print job; printing alone does not prove physical qualification.'
            : context.stage === 'digital_verify'
              ? 'The current stage runs a digital verification. A passing digital check does not establish physical qualification.'
              : context.stage === 'compile' || context.stage === 'compiled'
                ? 'The current stage compiles or reviews an immutable Answer Sheet version. Compilation is separate from physical qualification.'
                : context.stage === 'map' || context.stage === 'overlay'
                  ? 'The current stage reviews page mapping and overlay. Preview and mapping are authoring evidence, not an approval.'
                  : 'The current stage prepares an Answer Sheet draft. Source selection, conversion, and mapping are separate workflow steps.';
    const text = context.busy
        ? 'An Answer Sheet operation is in progress. Let the current request finish before opening Show Me.'
        : context.dirty
          ? 'The Answer Sheet draft has unsaved changes. Finish or discard that work before opening Show Me.'
          : context.kitScoped && context.readOnly
            ? `This workflow is scoped to a read-only exact Test Kit pin. Review the current stage without assuming edit authority. ${stageText}`
            : context.canEdit === false
              ? `The selected Answer Sheet is not editable in this page state. Follow the visible status and access messages. ${stageText}`
              : stageText;

    return guide(
        'page:Setup/OmrConfiguration/Canonical/CanonicalWorkflow',
        'Answer Sheet Workflow Guide',
        'Kamusta! Answer Sheet Studio Workflow',
        text,
        blocked
            ? 'Kamusta! Kuya Xiam here. May unsaved draft changes o active operation—tapusin muna bago magpatuloy.'
            : `Kamusta! Kuya Xiam here. Nasa ${context.stage} stage ka ng Answer Sheet Studio.`,
        {
            title: 'Work inside the studio stage',
            titleFil: 'Gamitin ang studio stage workspace',
            text: 'Use the active workspace panel to inspect blank prints or bubble mapping without bypassing compilation or verification.',
            textFil: 'I-review sa workspace na ito ang active stage (blank print o mapping studio) ayon sa access permissions mo.',
            target: blocked ? null : 'omr-canonical-workflow-workspace',
        },
        blocked ? null : 'omr-canonical-workflow-overview',
        null,
    );
}

export interface SetupOmrImportGuideContext {
    readonly phase: string;
    readonly busy?: boolean;
}

export function buildSetupOmrImportGuide(
    context: SetupOmrImportGuideContext,
): TourDefinition {
    const terminal =
        context.phase === 'completed' ||
        context.phase === 'failed' ||
        context.phase === 'cancelled';
    const blocked = Boolean(context.busy || !terminal);
    const text =
        context.phase === 'queued'
            ? 'The private bundle upload is queued for validation. Wait for the archive check before deciding whether to restore a draft.'
            : context.phase === 'checking'
              ? 'The archive is being checked before any Answer Sheet draft is created.'
              : context.phase === 'needs_review'
                ? 'The archive needs review before it can be restored. Read the visible safe error and follow the page controls; no draft has been confirmed.'
                : context.phase === 'ready_to_restore'
                  ? 'The archive has passed checks and is waiting for explicit confirmation. Restoring creates an editable draft, not an active or physically qualified sheet.'
                  : context.phase === 'restoring'
                    ? 'The checked archive is being restored. Wait for the operation result; the guide does not interrupt or repeat the import.'
                    : context.phase === 'completed'
                      ? 'The import completed and produced an editable Answer Sheet draft. Scoring setup, activation, and physical qualification remain separate.'
                      : context.phase === 'failed'
                        ? 'The import failed before a draft was confirmed. Review the page status before retrying or choosing a replacement file.'
                        : context.phase === 'cancelled'
                          ? 'The import was cancelled. The private upload remains separate from any Answer Sheet draft.'
                          : 'Review the import status and follow the controls currently shown on this page.';

    return guide(
        'page:Setup/OmrConfiguration/Canonical/Import',
        'Answer Sheet Import Guide',
        'Kamusta! Answer Sheet Bundle Import',
        text,
        blocked
            ? 'Kamusta! Kuya Xiam here. Kasalukuyang pino-process o naghihintay ng confirmation ang bundle import.'
            : 'Kamusta! Kuya Xiam here. Tingnan dito ang import status at notes kung handa nang gamitin ang draft.',
        {
            title: 'Follow allowed import actions',
            titleFil: 'Gamitin ang available import actions',
            text: 'Use the actions section to retry, confirm restoration, or return to the Answer Sheets catalog once checks finish.',
            textFil: 'Gamitin ang action controls dito para mag-retry, mag-confirm, o bumalik sa Answer Sheets list.',
            target: blocked ? null : 'omr-import-actions',
        },
        blocked ? null : 'omr-import-status',
        blocked ? null : 'omr-import-header',
    );
}
