import type {
    ApplicantProgramChoiceContext,
    TourDefinition,
    TourDestination,
    TourStep,
} from '../types';

type Ctx = ApplicantProgramChoiceContext;

const done: TourDestination = { kind: 'complete' };

export function buildApplicantProgramChoiceTour(): TourDefinition<Ctx> {
    const steps: TourStep<Ctx>[] = [
        {
            id: 'welcome',
            phase: 'overview',
            title: 'Your program plans',
            titleFil: 'Ang Program Plans mo',
            text: 'This page shows the program recorded for you, if one is on file, and any updates currently available. It reflects your current record; it does not make a decision or change anything.',
            textFil: 'Kamusta! Kuya Xiam here. Ipinapakita sa page na ito ang program na naka-record para sa iyo at ang mga updates na available ngayon. View lang ito ng current record mo at hindi nagbabago ng kahit ano mag-isa.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: (ctx) => ctx.pageState && ctx.pageState !== 'ready'
                ? { dataTour: 'program-choice-status' }
                : { dataTour: 'program-choice-heading' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'current-record' } },
        },
        {
            id: 'current-record',
            phase: 'concept',
            title: 'Check your current record',
            titleFil: 'I-check ang Current Record mo',
            text: (ctx) => ctx.selectedProgramCode
                ? `Your recorded program is ${ctx.selectedProgramCode}. ${ctx.isAcknowledged ? 'It is marked as acknowledged.' : 'Check whether it is a Guidance recommendation or a choice you recorded.'}`
                : ctx.hasDefaultProgram
                    ? `Guidance currently recommends ${ctx.defaultProgramName}. Your own program choice has not been recorded yet.`
                    : 'There is no recorded program or current Guidance recommendation to review yet.',
            textFil: (ctx) => ctx.selectedProgramCode
                ? `Ang naka-record mong program ay ${ctx.selectedProgramCode}. ${ctx.isAcknowledged ? 'Naka-mark na ito bilang acknowledged.' : 'I-check kung Guidance recommendation ito o sarili mong choice na naka-record.'}`
                : ctx.hasDefaultProgram
                    ? `Inire-recommend ng Guidance ang ${ctx.defaultProgramName}. Wala pang sariling program choice na naka-record para sa iyo sa ngayon.`
                    : 'Wala pang naka-record na program o Guidance recommendation na pwedeng i-review sa ngayon.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: (ctx) => ctx.pageState && ctx.pageState !== 'ready' ? null : { dataTour: 'program-choice-status' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'available-actions' } },
        },
        {
            id: 'available-actions',
            phase: 'workflow',
            title: 'Optional updates',
            titleFil: 'Mga Optional Updates',
            text: (ctx) => {
                const guidanceAcknowledgementPending = ctx.selectionSource === 'guidance_default'
                    && !ctx.isAcknowledged
                    && Boolean(ctx.selectedProgramCode);
                const choices = ctx.canStillChoose && ctx.alternativeOptionsCount > 0
                    ? 'Available Guidance options are shown on this page. Selecting one opens a confirmation; it does not change your record until you confirm.'
                    : 'No selectable alternative is currently offered on this page.';
                const acknowledge = guidanceAcknowledgementPending
                    ? 'If “Still my plan” is shown, you may acknowledge the Guidance recommendation.'
                    : '';

                return `${acknowledge} ${choices} “Something changed” offers reporting and help paths; reports open as editable drafts and do not change your program. These updates are optional and not required for clearance.`;
            },
            textFil: (ctx) => {
                const guidanceAcknowledgementPending = ctx.selectionSource === 'guidance_default'
                    && !ctx.isAcknowledged
                    && Boolean(ctx.selectedProgramCode);
                const choices = ctx.canStillChoose && ctx.alternativeOptionsCount > 0
                    ? 'Makikita rito ang available Guidance options. Kapag pumili ka ng isa, magbubukas muna ang confirmation bago ma-save ang pagbabago.'
                    : 'Walang selectable alternative na available sa page na ito sa ngayon.';
                const acknowledge = guidanceAcknowledgementPending
                    ? 'Kung makikita ang “Still my plan”, pwede mong i-acknowledge ang Guidance recommendation.'
                    : '';

                return `${acknowledge} ${choices} May reporting at help links sa “Something changed”; nagbubukas ito ng editable draft at hindi agad nagpapalit ng program mo. Optional lang ang mga updates na ito at hindi required para sa clearance.`;
            },
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: (ctx) => ctx.pageState && ctx.pageState !== 'ready' ? null : { dataTour: 'program-choice-plans' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'finish' } },
        },
        {
            id: 'finish',
            phase: 'guidance',
            title: 'Your choice stays yours',
            titleFil: 'Ikaw pa rin ang May Hawak ng Choice mo',
            text: 'Review only the actions currently available to you. This guide will not acknowledge a recommendation, choose a program, or submit a report.',
            textFil: 'I-review lang ang mga options na available sa iyo dito. Hindi mag-a-acknowledge, pipili ng program, o magsu-submit ng report ang guide na ito para sa iyo.',
            emotion: 'celebrating',
            speechMode: 'typewriter',
            advance: { kind: 'next', destination: done },
        },
    ];

    return {
        id: 'applicant-program-choice',
        revision: 6,
        title: 'Program Choice Guide',
        domain: 'applicant',
        persona: 'applicant-mentor',
        start: 'welcome',
        steps,
    };
}


export const applicantProgramChoiceTour = buildApplicantProgramChoiceTour;
