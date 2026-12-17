import type { TourDefinition, TourStep } from '../types';

export type SetupConsultationPolicyGuideContext = {
    readonly onlineEnabled: boolean;
    readonly hasCycle: boolean;
    readonly cycleLabel?: string | null;
    readonly normalMethod: 'online' | 'f2f';
    readonly allowOnlineExceptions: boolean;
    readonly mediaReady: boolean;
    readonly dirty?: boolean;
    readonly saving?: boolean;
};

export function resolveSetupConsultationPolicyGuide(context: SetupConsultationPolicyGuideContext): TourDefinition {
    const available = context.onlineEnabled && context.hasCycle;
    const pending = Boolean(context.dirty || context.saving);
    const cycle = context.cycleLabel ? `the selected cycle (${context.cycleLabel})` : 'the selected academic cycle';
    const availability = !context.onlineEnabled
        ? 'Online consultation is disabled for this deployment. Policy controls are unavailable here; this page does not enable the deployment feature. Follow the institutional setup owner’s guidance.'
        : !context.hasCycle
          ? 'Create an academic cycle before configuring its consultation method. There is no cycle-specific policy to configure yet; coordinate with the institutional setup owner if you do not manage cycles.'
          : `This policy applies only to ${cycle}. Select the intended academic cycle before reviewing or changing its normal consultation method; it is not a deployment-wide default.`;
    const pendingText = context.saving
        ? 'A policy save is in progress. Wait for it to finish before opening Show Me or leaving the page.'
        : context.dirty
          ? 'This policy form has unsaved changes. Review and save them, or use the page’s existing discard confirmation when leaving; Show Me stays blocked while the draft is dirty.'
          : '';
    const method = context.normalMethod === 'f2f'
        ? `Face-to-face is the normal method for ${cycle}. ${context.allowOnlineExceptions
            ? 'Online exceptions are allowed: authorized staff may explicitly start an individual online encounter when appropriate, subject to media readiness and server checks.'
            : 'Online exceptions are not allowed by this policy; the face-to-face normal method does not authorize an individual online encounter.'} The Allow online exceptions checkbox applies only when face-to-face is selected; enabling it permits an explicit individual start, not an automatic switch of bookings.`
        : `Online is the normal method for ${cycle}; staff must explicitly start each individual online encounter when appropriate, subject to media readiness and server checks. The exception checkbox applies only to face-to-face and is hidden while Online is selected.`;
    const media = context.mediaReady
        ? 'The server reports online media ready. This is readiness information, not a booking, permission grant, or encounter start.'
        : 'Online media is temporarily unavailable. Face-to-face consultation remains available. Policy editing remains available, but saving an online normal method or allowing an exception does not make media ready or start a call; follow the page’s availability notice and contact the responsible support owner.';
    const steps: TourStep[] = [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Cycle-specific consultation policy',
            titleFil: 'Kamusta! Cycle-Specific Consultation Policy',
            text: `${pendingText ? `${pendingText} ` : ''}${availability}`,
            textFil: pending
                ? 'Kamusta! Kuya Xiam here. May ongoing save o unsaved edits sa consultation policy—tapusin muna iyon.'
                : !available
                  ? 'Kamusta! Kuya Xiam here. Piliin muna ang academic cycle o i-check kung enabled ang online consultation.'
                  : `Kamusta! Kuya Xiam here. Para lang sa ${context.cycleLabel ?? 'selected cycle'} ang consultation method policy na ito.`,
            emotion: pending || !available ? 'thinking' : 'hi',
            ...(available && !pending ? { target: { dataTour: 'setup-consultation-policy-cycle' } } : {}),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'method-and-media' } },
        },
        {
            id: 'method-and-media',
            phase: 'concept',
            title: available ? 'Normal method, exceptions, and media' : 'Respect feature and cycle boundaries',
            titleFil: available ? 'Normal method, exceptions, at media status' : 'Sundin ang feature at cycle boundaries',
            text: available
                ? `${method} ${media}`
                : 'A normal method and online exception setting can be reviewed only when this feature and a selected academic cycle are available. This guide cannot enable a disabled feature, create a cycle, or bypass access restrictions.',
            textFil: available
                ? `Naka-set ngayon sa ${context.normalMethod === 'online' ? 'Online' : 'Face-to-face'}. ${context.mediaReady ? 'Ready ang online media.' : 'Pansamantalang unavailable ang online media kaya F2F muna ang available.'}`
                : 'Hindi pwedeng i-configure ang normal method hangga’t disabled ang feature o wala pang academic cycle.',
            emotion: 'thinking',
            ...(available && !pending ? { target: { dataTour: 'setup-consultation-policy-method' } } : {}),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'save-boundary' } },
        },
        {
            id: 'save-boundary',
            phase: 'guidance',
            title: 'Policy saves are not consultation actions',
            titleFil: 'Hindi binabago ng policy save ang existing bookings',
            text: `${available ? 'Review the selected cycle and method before using Save; follow any validation, conflict, or permission feedback. ' : ''}Saving this policy never converts existing bookings or changes results. Booking management and staff starting an individual online encounter are separate workflows, not actions performed by this setup page. This guide does not save policy or start an encounter.`,
            textFil: 'Hindi automatic na kino-convert ng Save ang existing bookings o results. Guide lang ito—hindi ito nagse-save ng policy o nagsisimula ng encounter.',
            emotion: 'talking-presenting',
            ...(available && !pending ? { target: { dataTour: 'setup-consultation-policy-summary' } } : {}),
            advance: { kind: 'next', destination: { kind: 'complete' } },
        },
    ];

    return {
        id: 'page:Setup/ConsultationPolicy',
        revision: 3,
        title: 'Consultation Policy Setup Guide',
        domain: 'consultation',
        persona: 'staff-copilot',
        start: 'overview',
        allowAskAi: false,
        steps,
    };
}
