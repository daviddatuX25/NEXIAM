import type {
    AdmissionSupportSetupContext,
    TourDefinition,
    TourDestination,
    TourStep,
} from '../types';

type Ctx = AdmissionSupportSetupContext;

const done: TourDestination = { kind: 'complete' };

export function buildAdmissionSupportTour(_c?: Readonly<Ctx>): TourDefinition<Ctx> {
    const steps: TourStep<Ctx>[] = [
        {
            id: 'welcome',
            phase: 'overview',
            title: 'Decision Support',
            titleFil: 'Kamusta! Decision Support',
            text: 'Review program benchmarks and staff advice in Decision Support. TabFM’s empty model slot explains how to request another model.',
            textFil: 'Kamusta! Kuya Xiam here. I-review dito ang program benchmarks at staff advice sa Decision Support. Makikita rin sa empty model slot ng TabFM kung paano mag-request ng bagong model.',
            emotion: 'hi',
            speechMode: 'typewriter',
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'authority-concept' } },
        },
        {
            id: 'authority-concept',
            phase: 'concept',
            title: 'Staff make the decision',
            titleFil: 'Staff pa rin ang may final decision',
            text: 'TabFM compares applicant results with program benchmarks. Its results support counseling; they do not admit or reject an applicant.',
            textFil: 'Ikinukumpara ng TabFM ang applicant results sa program benchmarks bilang support sa counseling; hindi nito ina-admit o nire-reject nang kusa ang applicant.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: { dataTour: 'benchmark-status-badge' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'studios-workflow' } },
        },
        {
            id: 'studios-workflow',
            phase: 'workflow',
            title: 'Prepare and review benchmarks',
            titleFil: 'Mag-prepare at mag-review ng benchmarks',
            text: 'On the Benchmarks tab, authorized editors can save changes as a draft. Guidance reviews the exact draft before publishing, and publication is separate from putting a version into use. On other tabs or in read-only views, follow only the controls available there; this guide does not ask you to edit them.',
            textFil: 'Sa Benchmarks tab, pwedeng mag-save ng draft ang authorized editors. Nire-review muna ito ng Guidance bago i-publish, at hiwalay ang pag-publish sa paglalagay nito in use.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: 'tabfm-studio-card' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'guidance' } },
        },
        {
            id: 'guidance',
            phase: 'guidance',
            title: 'Check what is in use',
            titleFil: 'I-check ang active version na in use',
            text: 'When reviewing Benchmarks, check whether saved content needs review and open Previous versions to inspect published versions. Saving a draft does not change the version in use.',
            textFil: 'Sa pag-review ng Benchmarks, tingnan kung may draft na kailangan i-review at buksan ang Previous versions para makita ang published versions. Hindi nito agad pinapalitan ang version in use.',
            emotion: 'celebrating',
            speechMode: 'typewriter',
            advance: { kind: 'next', destination: done },
        },
    ];

    return {
        id: 'admission-support',
        revision: 3,
        title: 'Decision Support guide',
        domain: 'setup',
        persona: 'staff-copilot',
        start: 'welcome',
        steps,
    };
}

export const admissionSupportTour = buildAdmissionSupportTour;
