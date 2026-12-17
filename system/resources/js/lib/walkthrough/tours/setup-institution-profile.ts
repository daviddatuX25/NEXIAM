import type { TourDefinition, TourStep } from '../types';

export type SetupInstitutionProfileContext = {
    readonly hasLogo: boolean;
    readonly isDirty: boolean;
    readonly isSaving: boolean;
    readonly isUploadingLogo: boolean;
};

export function buildSetupInstitutionProfileGuide(
    context: SetupInstitutionProfileContext,
): TourDefinition {
    const isPending = context.isSaving || context.isUploadingLogo;
    const steps: TourStep[] = [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Institution profile',
            titleFil: 'Kamusta! Institution Profile & Identity',
            text: 'This page edits institutional identity, campus/location, admissions contact channels, and official branding. The live header simulation is only a preview; saving profile fields or uploading a logo persists those changes, and this page does not publish the public site.',
            textFil: 'Kamusta! Kuya Xiam here. Dito ine-edit ang official name, campus/location, at contact channels ng school. Tandaan na ang page na ito ay para sa profile settings lang at hindi agad nagpa-publish ng public site.',
            emotion: 'hi',
            target: { dataTour: 'setup-institution-profile-identity' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'profile-state' } },
        },
        {
            id: 'profile-state',
            phase: 'workflow',
            title: 'Review profile and branding state',
            titleFil: 'I-review ang branding at live header preview',
            text: `${context.isDirty ? 'Profile fields contain unsaved changes.' : 'Profile fields currently match the saved values.'} ${context.hasLogo ? 'An official logo is present.' : 'The institution currently uses its monogram fallback.'} ${isPending ? 'A profile save or logo upload is in progress.' : 'Profile and logo actions are currently idle.'} Reset Defaults replaces the editable profile values with environment defaults; logo removal is a separate action.`,
            textFil: `${context.isDirty ? 'May unsaved edits sa profile fields.' : 'Naka-match pa sa saved values ang profile fields.'} ${context.hasLogo ? 'May naka-upload nang official logo.' : 'Monogram fallback muna ang gamit ngayon.'} Silipin ang Live Header Simulation para makita kung paano lalabas ang branding.`,
            emotion: 'thinking',
            target: { dataTour: 'setup-institution-profile-preview' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'save-safely' } },
        },
        {
            id: 'save-safely',
            phase: 'guidance',
            title: 'Save profile changes deliberately',
            titleFil: 'I-save ang profile changes nang maingat',
            text: 'Use Save Changes to persist edited profile fields. The preview demonstrates how branding may render, but it does not save changes or publish them. This guidance does not grant access: server authorization and validation remain authoritative.',
            textFil: 'Gamitin ang Save Changes kapag handa nang i-save ang edited fields, o Reset Defaults kung ibabalik sa environment defaults. Guide lang ito at hindi magse-save mag-isa.',
            emotion: 'talking-presenting',
            target: { dataTour: 'setup-institution-profile-actions' },
            advance: { kind: 'next', destination: { kind: 'complete' } },
        },
    ];

    return {
        id: 'page:Setup/Institution/Index',
        revision: 2,
        title: 'Institution Profile Guide',
        domain: 'setup',
        persona: 'staff-copilot',
        start: 'overview',
        allowAskAi: false,
        steps,
    };
}
