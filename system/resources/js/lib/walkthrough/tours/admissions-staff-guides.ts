import type {
    TourDefinition,
    TourDomain,
    TourPersona,
    TourStep,
} from '../types';

const complete = { kind: 'complete' } as const;

function makeGuide(
    id: string,
    title: string,
    domain: TourDomain,
    steps: readonly TourStep[],
    persona: TourPersona = 'staff-copilot',
    revision = 2,
): TourDefinition {
    return {
        id,
        revision,
        title,
        domain,
        persona,
        start: steps[0]?.id ?? 'overview',
        allowAskAi: false,
        steps,
    };
}

function safeCount(value: number | undefined): number {
    return typeof value === 'number' && Number.isFinite(value)
        ? Math.max(0, Math.trunc(value))
        : 0;
}

export interface ApplicantAdmissionSupportGuideContext {
    readonly pageState?: string;
    readonly role?: string | null;
    readonly activeTab?: string;
    readonly resultReady?: boolean;
    readonly hasCmi?: boolean;
    readonly canOpenDiscussion?: boolean;
}

export function buildApplicantAdmissionSupportGuide(
    context?: ApplicantAdmissionSupportGuideContext,
): TourDefinition {
    const id = 'page:Admission/ApplicantAdmissionSupport';
    const title = 'Applicant Admission Support Guide';
    const pageState = context?.pageState ?? 'ready';
    if (pageState !== 'ready') {
        return makeGuide(id, title, 'admissions', [
            {
                id: 'unavailable',
                phase: 'guidance',
                title: 'Support workspace unavailable',
                titleFil: 'Hindi available ang support workspace',
                text: 'Review support information and visible controls only when an authorized record is available in your scope. Private notes and protected assessment details are not guide content.',
                textFil: 'Hindi available ang support workspace na ito sa current access mo; hindi nagpapakita ng private notes ang guide.',
                emotion: 'thinking',
                speechMode: 'typewriter',
                advance: { kind: 'next', destination: complete },
            },
        ]);
    }

    const isProgramHead = context?.role === 'program_head';
    const roleOverview = isProgramHead
        ? 'In your departmental review role, use the workspace tabs to inspect academic eligibility context and authorized case discussions.'
        : context?.resultReady
          ? 'In Guidance advising, individual result readiness is active so you can review assessment evidence, recommendations, and recorded discussions.'
          : 'In Guidance advising, Release Day advising decisions remain locked until this examinee’s completed individual result is ready.';
    const analysisHint = isProgramHead
        ? 'Use Academic review to inspect program-scoped facts and Discussion to coordinate with Guidance where authorized.'
        : `Switch between Profile & Assessment, Recommendations & Analysis${context?.hasCmi ? ' (including course alignment comparison)' : ''}, Referrals & Activity Logs, and Discussion to inspect each part of the case separately.`;

    return makeGuide(id, title, 'admissions', [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Advisory & Decision Support Workspace',
            titleFil: 'Kamusta! Advisory & Decision Support Workspace',
            text: `Review support information and visible controls for this case workspace. ${roleOverview} Private notes and protected assessment details are not guide content.`,
            textFil: 'Kamusta! Kuya Xiam here. Gamitin ang workspace tabs para i-inspect ang assessment context, referrals, at case notes nang hiwalay.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'support-workspace-tabs' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'tabs-and-readiness' } },
        },
        {
            id: 'tabs-and-readiness',
            phase: 'concept',
            title: 'Separate evidence, analysis, and discussions',
            titleFil: 'Hiwalay ang evidence, analysis, at discussion',
            text: `${analysisHint} Keeping assessment views separate from discussion threads helps staff verify facts before taking action.`,
            textFil: 'Nasa main workspace ang active tab details—hiwalay ang assessment views at notes para malinaw ang verification.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: { dataTour: 'support-main-content' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'decision-boundary' } },
        },
        {
            id: 'decision-boundary',
            phase: 'guidance',
            title: 'Advisory tools vs official actions',
            titleFil: 'Advisory guidance vs official actions',
            text: `Recommendation models and advising notes are advisory only; ${context?.canOpenDiscussion ? 'case discussions remain separate from official decisions and never alter scores or eligibility.' : 'official Release Day decisions and referrals happen only through the page’s authorized action controls.'} This guide never records decisions, sends messages, or opens encounters.`,
            textFil: 'Advisory lang ang recommendations; sa header action buttons dumadaan ang official Release Day verdicts at referrals.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: 'support-header-actions' },
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export interface StaffLogsGuideContext {
    readonly canSupervise?: boolean;
    readonly hasPresence?: boolean;
    readonly activeTab?: 'audit' | 'presence';
    readonly viewScope?: string;
    readonly canExport?: boolean;
}

export function buildStaffLogsGuide(
    context?: StaffLogsGuideContext,
): TourDefinition {
    const canSupervise = context?.canSupervise === true;
    const hasPresence = context?.hasPresence === true;
    const inPresence = hasPresence && context?.activeTab === 'presence';
    const scopeSummary = canSupervise
        ? `Supervisory scope is enabled; the view filter (${context?.viewScope === 'own' ? 'personal trail' : 'authorized office/supervisory scope'}) narrows visible events without expanding your authority.`
        : 'This view shows only your personal activity trail within your authorized scope.';

    const steps: TourStep[] = [
        {
            id: 'overview',
            phase: 'overview',
            title: canSupervise ? 'Audit & Staff Presence' : 'My Activity Trail',
            titleFil: canSupervise ? 'Kamusta! Audit & Staff Presence Logs' : 'Kamusta! My Activity Trail',
            text: `Use authorized filters to review recorded institutional activity. ${scopeSummary} This page does not reveal records outside your scope.`,
            textFil: 'Kamusta! Kuya Xiam here. Dito makikita ang activity at audit logs na sakop lang ng role at office scope mo.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'logs-header' },
            advance: {
                kind: 'next',
                destination: { kind: 'step', stepId: 'tabs-and-timezone' },
            },
        },
        {
            id: 'tabs-and-timezone',
            phase: 'concept',
            title: hasPresence ? 'Audit trail vs live staff presence' : 'Timezone and immutable audit trail',
            titleFil: hasPresence ? 'Audit trail vs live presence tabs' : 'Manila time at audit trail notice',
            text: hasPresence
                ? `${inPresence ? 'You are viewing Live Staff Presence & Devices, where active sessions are inferred from recent eligible staff activity and background polling does not count as activity.' : 'You are viewing the Audit Event Trail, which records immutable institutional events and stored audit hashes.'} All dates and timestamps use Manila time (UTC+08:00).`
                : 'Your personal Audit Event Trail records immutable institutional events within your authorized scope. All dates and timestamps use Manila time (UTC+08:00).',
            textFil: 'Lahat ng timestamps dito ay naka-Manila time (UTC+08:00); hiwalay ang audit history sa live staff presence check.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: { dataTour: 'logs-timezone-notice' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'scope-and-export' } },
        },
        {
            id: 'scope-and-export',
            phase: 'guidance',
            title: 'Inspection and export boundaries',
            titleFil: 'Tabs, scope filters, at export boundary',
            text: `${hasPresence ? '' : 'All date filters and timestamps use Manila time (UTC+08:00). '}${context?.canExport ? 'CSV export follows the currently filtered, server-authorized scope.' : 'Export controls are hidden unless your role is authorized to export audit logs.'} Individual log entries and payloads are never spotlighted or altered by this guide.`,
            textFil: 'Gamitin ang view tabs o filters ayon sa scope mo; ang export CSV ay sumusunod lang sa authorized records.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            ...(hasPresence ? { target: { dataTour: 'logs-view-tabs' } } : {}),
            advance: { kind: 'next', destination: complete },
        },
    ];

    return makeGuide('page:Staff/Logs/Index', 'Audit History Guide', 'setup', steps);
}

export interface StaffProfileGuideContext {
    readonly pageState?: string;
    readonly mfaEnrolled?: boolean;
    readonly mfaRequired?: boolean;
    readonly hasUnsavedChanges?: boolean;
}

export function buildStaffProfileGuide(
    context?: StaffProfileGuideContext,
): TourDefinition {
    const id = 'page:Staff/Profile/Show';
    const title = 'Staff Profile Guide';

    if (context?.pageState === 'confirm_email') {
        return makeGuide(id, title, 'setup', [
            {
                id: 'confirm-email',
                phase: 'guidance',
                title: 'Confirm email change',
                titleFil: 'I-confirm ang pagpalit ng email',
                text: 'Verify your current password and two-factor code if prompted to complete the pending staff email change. Verification secrets and pending addresses are kept out of this guide.',
                textFil: 'I-enter ang current password at two-factor code kung hinihingi para matapos ang pending email update.',
                emotion: 'thinking',
                speechMode: 'typewriter',
                advance: { kind: 'next', destination: complete },
            },
        ]);
    }

    const mfaSummary = context?.mfaEnrolled
        ? 'Two-factor authentication is currently enrolled on your account.'
        : 'Two-factor authentication is not currently enrolled on your account.';
    const mfaRequirement = context?.mfaRequired
        ? ' Your current role or policy requires active two-factor protection.'
        : '';
    const dirtyWarning = context?.hasUnsavedChanges
        ? ' You currently have unsaved profile edits; save or discard them before navigating away.'
        : ' Unsaved edits automatically pause automatic walkthroughs so your work is never interrupted.';
    const cleanTarget = (dataTour: string) =>
        context?.hasUnsavedChanges ? undefined : { dataTour };

    return makeGuide(id, title, 'setup', [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Profile preferences vs security controls',
            titleFil: 'Kamusta! Staff Profile at Preferences',
            text: 'Review profile information, campus office details, and account preferences separately from security credentials. Password changes, email confirmation, linked Google accounts, and two-factor settings each use dedicated verification controls.',
            textFil: 'Kamusta! Kuya Xiam here. Dito naka-organize ang personal details mo, hiwalay sa office scope at security settings.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: cleanTarget('profile-identity-card'),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'security-and-mfa' } },
        },
        {
            id: 'security-and-mfa',
            phase: 'concept',
            title: 'Credentials and two-factor protection',
            titleFil: 'Office assignment at security settings',
            text: `${mfaSummary}${mfaRequirement} Passwords, authenticator secrets, and recovery codes are never read, echoed, or spotlighted by this guide.`,
            textFil: 'Hiwalay dito ang office assignment card at security controls; hindi binabasa ng guide ang passwords o authenticator secrets mo.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: cleanTarget('profile-office-section'),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'edit-safety' } },
        },
        {
            id: 'edit-safety',
            phase: 'guidance',
            title: 'Edit protection',
            titleFil: 'Security verification at save safety',
            text: `Each section saves independently.${dirtyWarning} This guide never submits profile forms or opens credential modals.`,
            textFil: 'Hiwalay mag-save ang bawat section, at may extra verification bago baguhin ang password, email, o 2FA settings.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: cleanTarget('profile-security-section'),
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export interface StaffPersonnelIndexGuideContext {
    readonly totalCount?: number;
    readonly canManage?: boolean;
    readonly canFullHr?: boolean;
    readonly canDelegateTa?: boolean;
    readonly canDelegateSetup?: boolean;
    readonly hasActiveFilters?: boolean;
}

export function buildStaffPersonnelIndexGuide(
    context?: StaffPersonnelIndexGuideContext,
): TourDefinition {
    const total = safeCount(context?.totalCount);
    const scopeNote = context?.canFullHr
        ? 'Full HR authority can review personnel across offices, manage permanent roles, and initiate cycle rollover.'
        : 'Your directory view is scoped to your office and rank authority; server-side controls govern which actions appear.';

    return makeGuide('page:Staff/Personnel/Index', 'Personnel Directory Guide', 'setup', [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Scoped personnel directory',
            titleFil: 'Kamusta! Personnel Directory',
            text: `Review staff records visible to your authority (${total} ${total === 1 ? 'record' : 'records'} in the current view). ${context?.hasActiveFilters ? 'Active filters narrow the visible list without changing underlying permissions.' : 'Use the search and filter toolbar to narrow visible records by office, role, or status.'}`,
            textFil: 'Kamusta! Kuya Xiam here. Gamitin ang search at filter toolbar para tingnan ang staff directory sa loob ng authority scope mo.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'personnel-filter-toolbar' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'scope-and-delegation' } },
        },
        {
            id: 'scope-and-delegation',
            phase: 'concept',
            title: 'Office, rank, and delegation boundaries',
            titleFil: 'Staff directory at delegations',
            text: `${scopeNote} ${context?.canDelegateTa || context?.canDelegateSetup ? 'Temporary Test Administrator or Setup delegations are granted separately from base office roles.' : 'Base office access and specialized delegations remain separated by server policy.'}`,
            textFil: 'Nandito sa directory list ang mga account sa scope mo; hiwalay pa rin ang base office access sa temporary delegations.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: { dataTour: 'personnel-directory-list' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'voucher-safety' } },
        },
        {
            id: 'voucher-safety',
            phase: 'guidance',
            title: 'Onboarding and single-use vouchers',
            titleFil: 'Header actions at voucher safety',
            text: `${context?.canManage ? 'Use Onboard Staff or Cycle Rollover only when authorized to provision accounts.' : 'Account provisioning controls are unavailable without management authority.'} Activation vouchers and one-time credentials are sensitive secrets and are never displayed or spotlighted by this guide.`,
            textFil: 'Gamitin lang ang header onboarding o rollover actions kung authorized ka; hindi ipinapakita dito ang secret vouchers.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: 'personnel-header-actions' },
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export interface StaffPersonnelPrepareGuideContext {
    readonly coverageCount?: number;
    readonly canCreate?: boolean;
    readonly canFullHr?: boolean;
    readonly hasSelection?: boolean;
    readonly batchMode?: boolean;
}

export function buildStaffPersonnelPrepareGuide(
    context?: StaffPersonnelPrepareGuideContext,
): TourDefinition {
    const coverageCount = safeCount(context?.coverageCount);
    const coverageText = coverageCount === 0
        ? 'No personnel coverage gaps or rows are currently listed in your authorized scope.'
        : `${coverageCount} coverage ${coverageCount === 1 ? 'row is' : 'rows are'} listed for your authorized scope.`;

    return makeGuide('page:Staff/Personnel/Prepare', 'Prepare Staff Access Guide', 'setup', [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Coverage readiness vs account activation',
            titleFil: 'Kamusta! Staff Coverage at Onboarding',
            text: `Review readiness and personnel setup options available to you. ${coverageText} Preparing an account or voucher here does not activate it until the recipient completes setup.`,
            textFil: 'Kamusta! Kuya Xiam here. Dito makikita ang current office coverage bago mag-prepare ng staff setup o vouchers.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'personnel-prepare-coverage-heading' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'recipient-scope' } },
        },
        {
            id: 'recipient-scope',
            phase: 'concept',
            title: 'Recipient preparation and office scope',
            titleFil: 'Recipient setup at office scope',
            text: `${context?.canCreate ? `${context?.batchMode ? 'Batch recipient mode prepares multiple single-use setup items for review before issuance.' : 'Single recipient mode prepares one identified staff record within your authorized office and role scope.'}` : 'Account preparation controls require personnel creation authority.'} ${context?.canFullHr ? 'Full HR scope can assign permanent roles across authorized units.' : 'Office-scoped administrators remain bounded to their own office.'}`,
            textFil: 'Piliin dito ang target office, role scope, o batch preparation kung may personnel creation authority ka.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: { dataTour: context?.canCreate ? 'personnel-prepare-recipient-form' : 'personnel-prepare-coverage-panel' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'credential-safety' } },
        },
        {
            id: 'credential-safety',
            phase: 'guidance',
            title: 'Voucher and password confirmation safety',
            titleFil: 'Voucher at credential confirmation safety',
            text: `${context?.hasSelection ? 'Keep batch selections verified before requesting reset vouchers.' : 'Credential resets and setup vouchers require explicit confirmation and follow server policy.'} This page and walkthrough never expose passwords, TOTP codes, or voucher payloads in guide copy.`,
            textFil: 'Kailangan ng explicit confirmation para sa batch preparation o reset vouchers; walang secret payload sa guide.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: context?.canCreate ? 'personnel-prepare-batch-toggle' : 'personnel-prepare-back-action' },
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export interface StaffPersonnelCreateGuideContext {
    readonly canFullHr?: boolean;
    readonly accountType?: string;
    readonly selectedOffice?: string;
    readonly hasUnsavedChanges?: boolean;
}

export function buildStaffPersonnelCreateGuide(
    context?: StaffPersonnelCreateGuideContext,
): TourDefinition {
    const canFullHr = context?.canFullHr === true;
    const roleRule = canFullHr
        ? context?.accountType === 'support'
            ? 'Support accounts use the natural role for the selected office rather than custom role checkboxes.'
            : 'Permanent staff accounts require explicit office assignment and authorized role selections.'
        : 'Your scope creates office-bound support staff; permanent role assignment is restricted to Full HR.';
    const programRule = context?.selectedOffice === 'program'
        ? ' Because the Academic office is selected, select only the programs this staff member should access.'
        : ' Program assignments apply only when the Academic office is chosen.';

    const cleanCreateTarget = (dataTour: string) =>
        context?.hasUnsavedChanges ? undefined : { dataTour };

    return makeGuide('page:Staff/Personnel/Create', 'Create Staff Record Guide', 'setup', [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Create a scoped staff record',
            titleFil: 'Kamusta! Gumawa ng Staff Record',
            text: `Enter requested staff details and review office and access scope before saving. ${roleRule} Test Administrator capabilities are delegated separately and are not granted during staff creation.`,
            textFil: 'Kamusta! Kuya Xiam here. Ilagay dito ang staff identity details; hiwalay pa rin ang temporary Test Admin delegations.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: cleanCreateTarget('personnel-create-identity-card'),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'scope-rules' } },
        },
        {
            id: 'scope-rules',
            phase: 'concept',
            title: 'Office and program scope',
            titleFil: 'Office at program assignment',
            text: `Verify the target office before saving.${programRule} Server-side validation enforces all rank and scope boundaries.`,
            textFil: 'Piliin dito ang office at academic programs (kapag Academic office) bago mag-save; server policy ang nag-e-enforce ng boundaries.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: cleanCreateTarget('personnel-create-office-card'),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'form-guard' } },
        },
        {
            id: 'form-guard',
            phase: 'guidance',
            title: 'Unsaved edit protection',
            titleFil: 'Review bago i-save ang record',
            text: `${context?.hasUnsavedChanges ? 'This form currently has unsaved changes; review entries carefully before saving.' : 'Active form edits automatically block automatic walkthroughs so data entry is never interrupted.'} This guide never fills or submits staff records.`,
            textFil: 'I-double-check ang inputs bago i-click ang Create action button; naka-protect ang unsaved entries sa form na ito.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: cleanCreateTarget('personnel-create-actions'),
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export interface StaffPersonnelEditGuideContext {
    readonly canFullHr?: boolean;
    readonly isSupport?: boolean;
    readonly canResetPassword?: boolean;
    readonly selectedOffice?: string;
    readonly hasUnsavedChanges?: boolean;
}

export function buildStaffPersonnelEditGuide(
    context?: StaffPersonnelEditGuideContext,
): TourDefinition {
    const rolePolicy = context?.isSupport
        ? 'Support staff accounts keep their natural office-bound role and cannot be reassigned to permanent roles here.'
        : context?.canFullHr
          ? 'Permanent role changes, credentials, and signatory positions follow your HR authority and rank safeguards.'
          : 'Role and signatory controls remain locked without Full HR authority.';

    const cleanEditTarget = (dataTour: string) =>
        context?.hasUnsavedChanges ? undefined : { dataTour };

    return makeGuide('page:Staff/Personnel/Edit', 'Edit Staff Record Guide', 'setup', [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Edit within rank and office safeguards',
            titleFil: 'Kamusta! I-edit ang Staff Record',
            text: `Change only fields allowed by the visible form; rank and office safeguards remain in force. ${rolePolicy}`,
            textFil: 'Kamusta! Kuya Xiam here. Dito ina-update ang basic staff record; naka-enforce pa rin ang rank at office safeguards.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: cleanEditTarget('personnel-edit-identity-card'),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'security-controls' } },
        },
        {
            id: 'security-controls',
            phase: 'concept',
            title: 'Separate credential and MFA controls',
            titleFil: 'Office, role, at security safeguards',
            text: `${context?.canResetPassword ? 'Password reset vouchers and two-factor toggles operate through dedicated guarded actions separate from identity fields.' : 'Password reset and security overrides require explicit authorization.'} ${context?.selectedOffice === 'program' ? 'Academic office assignments remain scoped to selected programs.' : 'Changing offices clears incompatible program assignments.'} Secrets and personal details are never repeated in this guide.`,
            textFil: 'I-check ang office o role scope sa section na ito; hiwalay pa rin ang credential resets at 2FA overrides.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: cleanEditTarget('personnel-edit-office-card'),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'dirty-guard' } },
        },
        {
            id: 'dirty-guard',
            phase: 'guidance',
            title: 'Review before saving',
            titleFil: 'I-review bago mag-save ng changes',
            text: `${context?.hasUnsavedChanges ? 'Unsaved changes are present on this form; save or discard before leaving.' : 'Unsaved edits protect this form from automatic walkthrough interruption.'} This guide never modifies or submits staff records.`,
            textFil: 'I-review muna ang updates bago pindutin ang Save changes; hindi nag-e-edit o nagsu-submit ang guide na ito.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: cleanEditTarget('personnel-edit-actions'),
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export interface StaffPersonnelRolloverGuideContext {
    readonly hasCycles?: boolean;
    readonly personnelCount?: number;
    readonly activeTab?: 'rollover' | 'onboarding';
    readonly canFullHr?: boolean;
    readonly selectedCount?: number;
}

export function buildStaffPersonnelRolloverGuide(
    context?: StaffPersonnelRolloverGuideContext,
): TourDefinition {
    const inOnboarding = context?.activeTab === 'onboarding';
    const personnelCount = safeCount(context?.personnelCount);
    const selectedCount = safeCount(context?.selectedCount);
    const targetDataTour = inOnboarding
        ? 'personnel-rollover-onboarding-heading'
        : 'personnel-rollover-heading';

    return makeGuide('page:Staff/Personnel/Rollover', 'Academic Cycle Rollover Guide', 'setup', [
        {
            id: 'overview',
            phase: 'overview',
            title: inOnboarding ? 'Fast roster additions' : 'Cycle rollover and retention',
            titleFil: inOnboarding ? 'Kamusta! Fast Roster Onboarding' : 'Kamusta! Academic Cycle Rollover',
            text: `${context?.hasCycles === false ? 'No target academic cycles are currently available in this view.' : 'Confirm the destination academic cycle before reviewing incumbents or provisioning incoming rosters.'} ${inOnboarding ? 'You are on Fast Roster Onboarding for incoming staff.' : `Review Incumbents lists ${personnelCount} active ${personnelCount === 1 ? 'account' : 'accounts'} in your manageable scope${selectedCount > 0 ? ` (${selectedCount} currently selected)` : ''}.`}`,
            textFil: 'Kamusta! Kuya Xiam here. Siguraduhing tama ang destination academic cycle bago mag-retain, mag-archive, o mag-onboard ng staff.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: targetDataTour },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'retention-archival' } },
        },
        {
            id: 'retention-archival',
            phase: 'concept',
            title: 'Retention, rotation, and archival rules',
            titleFil: 'Destination cycle at retention rules',
            text: 'Retained staff carry forward their active login credentials, while rotated assignments update scope for the target cycle. Archived accounts preserve historical audit records while revoking current access.',
            textFil: 'Dala ng retained staff ang existing logins nila; ang archived accounts naman ay tinatanggalan ng active access habang preserved ang audit trail.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: { dataTour: 'personnel-rollover-cycle-bar' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'voucher-boundary' } },
        },
        {
            id: 'voucher-boundary',
            phase: 'guidance',
            title: 'Single-use voucher safety',
            titleFil: 'Action bar at single-use voucher safety',
            text: `${context?.canFullHr ? 'HR single-use and timed voucher options govern initial onboarding activation.' : 'Voucher mode and office options follow your scoped authority.'} Provisioned secrets and printable voucher cards are sensitive credentials and are never repeated or spotlighted by this guide.`,
            textFil: 'I-review ang selections bago i-commit o i-set ang voucher mode; secret credentials ang printable vouchers.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: inOnboarding ? 'personnel-rollover-voucher-mode' : 'personnel-rollover-commit-bar' },
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export interface StaffApplicantScanGuideContext {
    readonly pageState?: string;
    readonly isScanning?: boolean;
    readonly isResolving?: boolean;
    readonly hasResultDialog?: boolean;
    readonly scanState?: string | null;
}

export function buildStaffApplicantScanGuide(
    context?: StaffApplicantScanGuideContext,
): TourDefinition {
    const id = 'page:Staff/ApplicantScan';
    const title = 'Applicant QR Lookup Guide';

    if (context?.pageState && context.pageState !== 'ready') {
        return makeGuide(id, title, 'admissions', [
            {
                id: 'unavailable',
                phase: 'guidance',
                title: 'QR lookup unavailable',
                titleFil: 'Hindi available ang QR lookup',
                text: 'Applicant QR lookup is unavailable under your current page state. Follow the displayed status notice or return to your authorized workspace.',
                textFil: 'Hindi available ang QR lookup sa current page state mo; sundin ang status notice sa page.',
                emotion: 'thinking',
                speechMode: 'typewriter',
                advance: { kind: 'next', destination: complete },
            },
        ]);
    }

    if (context?.isScanning || context?.isResolving || context?.hasResultDialog) {
        return makeGuide(id, title, 'admissions', [
            {
                id: 'deferred-task',
                phase: 'guidance',
                title: 'Lookup in progress',
                titleFil: 'May active scan o lookup pa',
                text: 'Finish the active camera scan, code resolution, or destination selection first. This guide pauses overlays while active scan or lookup tasks are running and never repeats scan payloads.',
                textFil: 'Tapusin muna ang ongoing camera scan o lookup bago ituloy ang guide.',
                emotion: 'thinking',
                speechMode: 'typewriter',
                target: null,
                advance: { kind: 'next', destination: complete },
            },
        ]);
    }

    return makeGuide(id, title, 'admissions', [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Locate an applicant record',
            titleFil: 'Kamusta! Applicant QR & Code Lookup',
            text: 'Use the camera scanner, enter an applicant locator or application number, or use the manual lookup search to resolve an applicant record within your authorized office scope.',
            textFil: 'Kamusta! Kuya Xiam here. Pwede kang mag-scan ng QR o mag-enter ng application number dito para hanapin ang applicant record.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'scan-code-input-card' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'locator-vs-authority' } },
        },
        {
            id: 'locator-vs-authority',
            phase: 'concept',
            title: 'Locator vs server authorization',
            titleFil: 'Identity verification lang ang QR locator',
            text: `${context?.scanState === 'no_destination' ? 'The last resolved code has no authorized destination for your current role. ' : ''}A scan code verifies identity only—it contains no name, scores, or permissions, and copying it grants no access. Destinations shown after lookup are determined strictly by server authority.`,
            textFil: 'Pang-verify lang ng identity ang QR code—walang scores o hidden access doon; server authority pa rin ang nagpapakita ng allowed actions.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: { dataTour: 'scan-reveal-heading' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'task-safety' } },
        },
        {
            id: 'task-safety',
            phase: 'guidance',
            title: 'Active scan protection',
            titleFil: 'Manual lookup fallback at scan protection',
            text: 'Walkthrough overlays defer automatically while the QR camera modal, code lookup request, or destination chooser is active, and never activate the camera or open a record.',
            textFil: 'Kung walang QR code, gamitin ang manual lookup card; naka-pause din ang walkthrough habang bukas ang camera o destination dialog.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: 'scan-manual-lookup-card' },
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export interface ReportsIndexGuideContext {
    readonly activeTab?: string;
    readonly hasAnalytics?: boolean;
    readonly canFilterDept?: boolean;
    readonly canFilterProgram?: boolean;
    readonly cycleCount?: number;
    readonly printQueueCount?: number;
}

export function buildReportsIndexGuide(
    context?: ReportsIndexGuideContext,
): TourDefinition {
    const cycleCount = safeCount(context?.cycleCount);
    const scopeText = context?.canFilterDept
        ? 'You can narrow analytics and exports by college or program within your institutional authority.'
        : context?.canFilterProgram
          ? 'Your scope is pinned to your department, with program-level filtering where multiple programs exist.'
          : 'Your view is scoped strictly to your assigned unit or program.';

    return makeGuide('page:Reports/Index', 'Reports Guide', 'setup', [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Scoped reports and analytics',
            titleFil: 'Kamusta! Reports & Analytics Hub',
            text: `Review reports and filters available to your account${cycleCount > 0 ? ` across ${cycleCount} listed ${cycleCount === 1 ? 'cycle' : 'cycles'}` : ''}. ${scopeText} All displayed counts and aggregates remain within authorized scope.`,
            textFil: 'Kamusta! Kuya Xiam here. Dito sa scope header mo sine-set ang active cycle at program filters—lahat ng numbers dito ay sakop ng access scope mo.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'reports-scope-header' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'viewing-vs-exporting' } },
        },
        {
            id: 'viewing-vs-exporting',
            phase: 'concept',
            title: 'Viewing analytics vs generating exports',
            titleFil: 'Analytics insights vs official exports',
            text: `${context?.hasAnalytics !== false ? 'Analytics charts and stage funnels summarize current aggregates for inspection only.' : 'Tabular report directories list the export types available to your role.'} Viewing an on-screen aggregate does not generate a certified export file or start a print job.`,
            textFil: 'Pang-inspection ang charts, quota matrix, at distributions dito; hindi ito awtomatikong gumagawa ng certified CSV o print job.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: { dataTour: 'reports-distributions' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'export-safety' } },
        },
        {
            id: 'export-safety',
            phase: 'guidance',
            title: 'Export and print queue boundaries',
            titleFil: 'Report templates at official exports hub',
            text: `Certified CSV/document exports and the Print Queue Monitor${safeCount(context?.printQueueCount) > 0 ? ` (${safeCount(context?.printQueueCount)} queued locally)` : ''} remain governed by server authorization. This guide never downloads, prints, or exposes row-level applicant data.`,
            textFil: 'Nasa Exports Hub ang CSV/PDF templates at Print Queue Monitor; server authority pa rin ang nagve-verify ng downloads.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: 'reports-exports-hub' },
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export interface NotificationsIndexGuideContext {
    readonly isApplicant?: boolean;
    readonly unavailable?: boolean;
    readonly totalCount?: number;
    readonly unreadCount?: number;
    readonly isQueueActive?: boolean;
    readonly hasProjectionError?: boolean;
}

export function buildNotificationsIndexGuide(
    context?: NotificationsIndexGuideContext,
): TourDefinition {
    const isApplicant = context?.isApplicant === true;
    const persona: TourPersona = isApplicant ? 'applicant-mentor' : 'staff-copilot';
    const domain: TourDomain = isApplicant ? 'applicant' : 'setup';
    const total = safeCount(context?.totalCount);
    const unread = safeCount(context?.unreadCount);

    const statusText = context?.unavailable
        ? 'Notification status is currently unavailable; use Retry to reload your inbox.'
        : total === 0
          ? 'Your inbox currently has no notifications.'
          : `Your inbox lists ${total} recent ${total === 1 ? 'notification' : 'notifications'} (${unread} unread).`;

    return makeGuide(
        'page:Notifications/Index',
        'Notifications Guide',
        domain,
        [
            {
                id: 'overview',
                phase: 'overview',
                title: 'Your notifications inbox',
                titleFil: 'Kamusta! Notifications Inbox mo',
                text: `Review notifications addressed to your account (${isApplicant ? 'application, exam schedule, and result updates' : 'operational alerts and assigned duties'}). ${statusText}`,
                textFil: 'Kamusta! Kuya Xiam here. Dito makikita ang portal notifications at alerts na naka-address sa account mo.',
                emotion: 'hi',
                speechMode: 'typewriter',
                target: { dataTour: 'notifications-heading' },
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'read-vs-delivery' } },
            },
            {
                id: 'read-vs-delivery',
                phase: 'concept',
                title: 'Marking read vs email delivery status',
                titleFil: 'Read state vs email delivery status',
                text: 'Opening a notification or choosing Mark all read updates only your portal inbox read state. Email delivery badges (queued, sending, accepted by mail service, failed, or unknown outcome) report separate mail-dispatch status and do not indicate whether you read the portal item.',
                textFil: 'Magkaiba ang portal read status at email delivery badges; gamitin ang Refresh o Mark all read sa toolbar kung kailangan.',
                emotion: 'thinking',
                speechMode: 'typewriter',
                target: { dataTour: 'notifications-toolbar-actions' },
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'refresh-and-safety' } },
            },
            {
                id: 'refresh-and-safety',
                phase: 'guidance',
                title: 'Queue updates and safe navigation',
                titleFil: 'Inbox list at live updates',
                text: `${context?.isQueueActive ? 'Queued or retrying notifications are currently active; use Refresh to check updated status.' : context?.hasProjectionError ? 'Use the Retry control if an inbox update failed to load.' : 'Use Refresh to check for newly dispatched notifications.'} Individual notification contents are never spotlighted, and this guide never marks items read or opens links.`,
                textFil: 'I-click ang updates sa inbox list para basahin; hindi mina-mark as read o binubuksan ng guide ang messages mo.',
                emotion: 'talking-presenting',
                speechMode: 'typewriter',
                target: { dataTour: 'notifications-inbox-list' },
                advance: { kind: 'next', destination: complete },
            },
        ],
        persona,
    );
}

export interface StaffApplicantActionHubGuideContext {
    readonly pageState?: string;
    readonly destinationsCount?: number;
    readonly hasPrintSlot?: boolean;
}

export function buildStaffApplicantActionHubGuide(
    context?: StaffApplicantActionHubGuideContext,
): TourDefinition {
    const id = 'page:Staff/ApplicantActionHub';
    const title = 'Applicant Action Hub Guide';
    const count = safeCount(context?.destinationsCount);

    if (context?.pageState && context.pageState !== 'ready') {
        return makeGuide(id, title, 'admissions', [
            {
                id: 'unavailable',
                phase: 'overview',
                title: 'Action hub unavailable',
                titleFil: 'Hindi available ang Action Hub',
                text: 'This applicant action hub is unavailable under your current page state or duty assignment. Return to the scanner or your main workspace.',
                textFil: 'Hindi available ang applicant action hub sa current role o duty assignment mo.',
                emotion: 'thinking',
                speechMode: 'typewriter',
                advance: { kind: 'next', destination: complete },
            },
        ]);
    }

    return makeGuide(id, title, 'admissions', [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Server-authorized applicant destinations',
            titleFil: 'Kamusta! Applicant Action Hub',
            text: `${count === 0 ? 'No workflow destinations are currently authorized for your role on this applicant.' : `${count} authorized workflow ${count === 1 ? 'destination is' : 'destinations are'} listed for your current office duty.`} Scanning a locator never runs an action by itself.`,
            textFil: 'Kamusta! Kuya Xiam here. Dito naka-summarize ang applicant reference at available office workflow routes.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'applicant-action-hub-overview' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'hub-summary' } },
        },
        {
            id: 'hub-summary',
            phase: 'concept',
            title: 'Review verified locator and duty context',
            titleFil: 'I-verify ang card context bago pumili',
            text: 'Check that the displayed reference matches the examinee or applicant in front of you before opening any workflow destination.',
            textFil: 'Siguraduhing tugma ang application reference sa card bago pumasok sa kahit anong office workflow.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: { dataTour: 'applicant-action-hub-card' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'scope-and-print' } },
        },
        {
            id: 'scope-and-print',
            phase: 'guidance',
            title: 'Choose an authorized step',
            titleFil: 'Piliin ang tamang authorized destination',
            text: `${context?.hasPrintSlot ? 'Any document print controls shown remain governed by your office authority and release status. ' : ''}Select only the listed destination that matches the applicant’s current stage; private records stay behind server checks.`,
            textFil: 'Piliin dito ang destination na tugma sa stage ng applicant; server checks pa rin ang masusunod pagbukas mo.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: 'applicant-action-hub-destinations' },
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export interface ProgramHeadApplicantShowGuideContext {
    readonly pageState?: string;
    readonly tier?: string | null;
    readonly lifecycle?: string | null;
    readonly canDecline?: boolean;
    readonly followUpsCount?: number;
}

export function buildProgramHeadApplicantShowGuide(
    context?: ProgramHeadApplicantShowGuideContext,
): TourDefinition {
    const id = 'page:ProgramHead/ApplicantShow';
    const title = 'Program Applicant Record Guide';

    if (context?.pageState && context.pageState !== 'ready') {
        return makeGuide(
            id,
            title,
            'admissions',
            [
                {
                    id: 'unavailable',
                    phase: 'overview',
                    title: 'Applicant record unavailable',
                    titleFil: 'Hindi available ang applicant record',
                    text: 'This program applicant record is currently restricted or unavailable for your assigned academic scope.',
                    textFil: 'Restricted o hindi available ang record na ito sa assigned academic scope mo.',
                    emotion: 'thinking',
                    speechMode: 'typewriter',
                    advance: { kind: 'next', destination: complete },
                },
            ],
            'staff-copilot',
            2,
        );
    }

    const tierLabel = context?.tier === 'B' ? 'Tier B (protected full record)' : 'Tier A (summary view)';
    const followUps = safeCount(context?.followUpsCount);

    return makeGuide(
        id,
        title,
        'admissions',
        [
            {
                id: 'overview',
                phase: 'overview',
                title: 'Scoped program applicant record',
                titleFil: 'Kamusta! Program Applicant Record',
                text: `You are viewing ${tierLabel}${context?.lifecycle ? ` at status “${context.lifecycle.replaceAll('_', ' ')}”` : ''}. This guide never exposes applicant identity or score details.`,
                textFil: 'Kamusta! Kuya Xiam here. Ipinapakita rito ang program applicant summary ayon sa Tier access level ng department mo.',
                emotion: 'hi',
                speechMode: 'typewriter',
                target: { dataTour: 'program-head-applicant-summary-card' },
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'record-details' } },
            },
            {
                id: 'record-details',
                phase: 'concept',
                title: 'Academic context and tier boundaries',
                titleFil: 'Academic details at tier boundaries',
                text: 'Inspect only the assessment summary and follow-up details authorized for your academic tier. Raw test answers and cross-program data remain restricted.',
                textFil: 'Nandito sa main panel ang allowed academic details at follow-ups para sa program mo.',
                emotion: 'thinking',
                speechMode: 'typewriter',
                target: { dataTour: 'program-head-applicant-body' },
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'decisions-and-followups' } },
            },
            {
                id: 'decisions-and-followups',
                phase: 'guidance',
                title: 'Follow-ups and program actions',
                titleFil: 'Follow-ups at program actions',
                text: `${followUps > 0 ? `${followUps} follow-up ${followUps === 1 ? 'item is' : 'items are'} listed for review. ` : ''}${context?.canDecline ? 'Program decline controls shown here require an explicit reason and are re-verified by the server.' : 'Available actions depend strictly on program tier, selection state, and server authority.'}`,
                textFil: 'Laging nakasalalay sa server authority at program tier ang decline o follow-up actions sa record na ito.',
                emotion: 'talking-presenting',
                speechMode: 'typewriter',
                ...(context?.canDecline ? { target: { dataTour: 'program-head-applicant-actions' } } : {}),
                advance: { kind: 'next', destination: complete },
            },
        ],
        'staff-copilot',
        2,
    );
}

export interface AdmissionPageGuideContext {
    readonly pageState?: string;
    readonly isDirty?: boolean;
}

function admissionBoundaryStep(
    id: string,
    title: string,
    restrictedText: string,
    restrictedTextFil: string,
    emptyText: string,
    emptyTextFil: string,
    pageState: string | undefined,
): TourDefinition | null {
    if (pageState === 'denied') {
        return makeGuide(id, title, 'admissions', [
            {
                id: 'overview',
                phase: 'guidance',
                title: 'Access restricted',
                titleFil: 'Restricted ang access',
                text: restrictedText,
                textFil: restrictedTextFil,
                emotion: 'thinking',
                speechMode: 'typewriter',
                advance: { kind: 'next', destination: complete },
            },
        ]);
    }
    if (pageState === 'empty' && id !== 'page:Admission/Index') {
        return makeGuide(id, title, 'admissions', [
            {
                id: 'overview',
                phase: 'overview',
                title: 'No records currently available',
                titleFil: 'Walang available na records',
                text: emptyText,
                textFil: emptyTextFil,
                emotion: 'thinking',
                speechMode: 'typewriter',
                advance: { kind: 'next', destination: complete },
            },
        ]);
    }
    return null;
}

export function buildAdmissionIndexGuide(
    context?: AdmissionPageGuideContext,
): TourDefinition {
    const id = 'page:Admission/Index';
    const title = 'Admissions Queue Guide';
    const pageState = context?.pageState ?? 'ready';
    const boundary = admissionBoundaryStep(
        id,
        title,
        'Access is restricted for the admissions queue under your current role.',
        'Restricted ang access mo sa admissions queue.',
        'No records are currently available in this admissions queue.',
        'Walang records sa admissions queue ngayon.',
        pageState,
    );
    if (boundary) return boundary;
    const isEmpty = pageState === 'empty';

    return makeGuide(id, title, 'admissions', [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Admissions queue overview',
            titleFil: 'Kamusta! Admissions Queue',
            text: isEmpty
                ? 'No records are currently available for the active filter or scope in this admissions queue.'
                : 'Review applications and queue controls permitted by your server-side authority.',
            textFil: 'Kamusta! Kuya Xiam here. Dito naka-organize ang admissions queue at actions base sa server-side authority mo.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'admission-header-actions' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'filter-queue' } },
        },
        {
            id: 'filter-queue',
            phase: 'concept',
            title: 'Filter by cycle, status, or search',
            titleFil: 'Mag-filter ng applications',
            text: 'Use the filter toolbar to narrow records by status, academic program, or search query without modifying application data.',
            textFil: 'Gamitin ang filter toolbar para hanapin ang applications by status, program, o search keyword.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: { dataTour: 'admission-filter-toolbar' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'inspect-queue' } },
        },
        {
            id: 'inspect-queue',
            phase: 'guidance',
            title: 'Open records with server-side authority',
            titleFil: 'Buksan ang record sa queue',
            text: 'Select an application row to inspect requirements, verification status, and authorized workflow actions. Individual PII is never echoed by this guide.',
            textFil: 'Pumili ng row sa queue para i-verify ang requirements at dossier; hindi naglalabas ng PII ang guide.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: 'admission-queue-container' },
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export function buildAdmissionShowGuide(
    context?: AdmissionPageGuideContext,
): TourDefinition {
    const id = 'page:Admission/Show';
    const title = 'Application Dossier Guide';
    const pageState = context?.pageState ?? 'ready';
    const boundary = admissionBoundaryStep(
        id,
        title,
        'Access is restricted for this applicant dossier.',
        'Restricted ang access mo sa applicant dossier na ito.',
        'No records are currently available for this application dossier.',
        'Walang available na record para sa application dossier na ito.',
        pageState,
    );
    if (boundary) return boundary;

    return makeGuide(id, title, 'admissions', [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Application dossier and authorized actions',
            titleFil: 'Kamusta! Application Dossier Review',
            text: 'Inspect the application dossier and run only stage actions enabled by your permission and server-side authority.',
            textFil: 'Kamusta! Kuya Xiam here. Dito makikita ang dossier summary at allowed stage actions base sa permissions mo.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'admission-show-actions-bar' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'dossier-details' } },
        },
        {
            id: 'dossier-details',
            phase: 'concept',
            title: 'Personal and academic summary card',
            titleFil: 'I-check ang dossier details',
            text: 'Verify submitted applicant details, program choices, and lifecycle stage in the summary panels before advancing or editing.',
            textFil: 'I-check ang profile summary, program preferences, at status history sa card na ito.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: { dataTour: 'admission-show-dossier-details' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'requirements-panel' } },
        },
        {
            id: 'requirements-panel',
            phase: 'guidance',
            title: 'Verify document requirements',
            titleFil: 'I-verify ang document requirements',
            text: 'Review submitted requirements here and record document verification checks or correction notices without bypassing Registrar review rules.',
            textFil: 'I-review at i-verify bawat uploaded requirement dito; hiwalay pa rin ang final clearance rules.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: 'document-requirements-panel' },
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export function buildAdmissionCreateGuide(
    context?: AdmissionPageGuideContext,
): TourDefinition {
    const id = 'page:Admission/Create';
    const title = 'Create Application Guide';
    const pageState = context?.pageState ?? 'ready';
    const boundary = admissionBoundaryStep(
        id,
        title,
        'Access is restricted for manual application creation.',
        'Restricted ang manual application creation sa access mo.',
        'No records are currently available to initialize a manual application form.',
        'Walang available data para sa application creation form.',
        pageState,
    );
    if (boundary) return boundary;
    const cleanTarget = (dataTour: string) => (context?.isDirty ? undefined : { dataTour });

    return makeGuide(id, title, 'admissions', [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Manual application entry',
            titleFil: 'Kamusta! Manual Application Entry',
            text: 'Enter verified applicant details here when authorized by your permission and server-side authority.',
            textFil: 'Kamusta! Kuya Xiam here. Dito ilalagay ang applicant identity at contact details kung authorized ang manual encoding.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: cleanTarget('admission-create-details-card'),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'stage-selection' } },
        },
        {
            id: 'stage-selection',
            phase: 'concept',
            title: 'Initial workflow stage and academic placement',
            titleFil: 'Piliin ang initial stage at programs',
            text: 'Assign the target academic year, entry classification, and program preferences accurately before submitting.',
            textFil: 'I-set nang tama ang entry type, academic track, at program choices sa section na ito.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: cleanTarget('admission-create-stage-card'),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'submit-bar' } },
        },
        {
            id: 'submit-bar',
            phase: 'guidance',
            title: 'Review before saving',
            titleFil: 'I-check muna bago mag-save',
            text: 'Double-check entries prior to submitting; active unsaved edits pause automatic guides and this guide never submits records.',
            textFil: 'I-review lahat bago pindutin ang Submit; hindi nagsa-submit ng forms ang walkthrough.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: cleanTarget('admission-create-submit-bar'),
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export function buildAdmissionEditGuide(
    context?: AdmissionPageGuideContext,
): TourDefinition {
    const id = 'page:Admission/Edit';
    const title = 'Edit Application Guide';
    const pageState = context?.pageState ?? 'ready';
    const boundary = admissionBoundaryStep(
        id,
        title,
        'Access is restricted for editing this application record.',
        'Restricted ang pag-edit ng application record na ito.',
        'No records are currently available to edit in this view.',
        'Walang available record na mae-edit sa view na ito.',
        pageState,
    );
    if (boundary) return boundary;
    const cleanTarget = (dataTour: string) => (context?.isDirty ? undefined : { dataTour });

    return makeGuide(id, title, 'admissions', [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Update application within server authority',
            titleFil: 'Kamusta! I-update ang Application Record',
            text: 'Review the current lifecycle status and apply permitted corrections governed by your permission and server-side authority.',
            textFil: 'Kamusta! Kuya Xiam here. I-check muna ang status banner sa taas bago baguhin ang application details.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: cleanTarget('admission-edit-status-banner'),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'edit-fields' } },
        },
        {
            id: 'edit-fields',
            phase: 'concept',
            title: 'Editable dossier fields',
            titleFil: 'Allowed profile at program fields',
            text: 'Modify only fields permitted for correction without bypassing document checks or test scoring boundaries.',
            textFil: 'Dito ina-update ang allowed dossier fields; nananatiling protected ang scores at clearance checks.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: cleanTarget('admission-edit-fields-card'),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'save-bar' } },
        },
        {
            id: 'save-bar',
            phase: 'guidance',
            title: 'Confirm updates explicitly',
            titleFil: 'I-review bago i-save',
            text: 'Confirm every edit carefully before saving changes; this guide never modifies or submits application records.',
            textFil: 'I-verify muna ang binagong entries bago mag-save; hindi nagmo-modify ng database ang guide.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: cleanTarget('admission-edit-submit-bar'),
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export function buildReleasePrintBatchGuide(): TourDefinition {
    return makeGuide('page:Release/PrintBatch', 'Print Batch Roster Guide', 'admissions', [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Result print batch controls',
            titleFil: 'Kamusta! Result Print Batch Roster',
            text: 'Manage result preparation and print-job generation separately from physical print-confirmation ("Mark Printed"). Inspect the batch toolbar before running actions.',
            textFil: 'Kamusta! Kuya Xiam here. Dito sa batch roster hiwalay ang PDF print-job generation sa physical Mark Printed confirmation.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'release-print-batch-toolbar' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'counts-and-search' } },
        },
        {
            id: 'counts-and-search',
            phase: 'concept',
            title: 'Batch readiness counters',
            titleFil: 'I-monitor ang batch readiness counts',
            text: 'Track how many examinees are complete, prepared, printed, or released in the summary strip before starting a bulk print job.',
            textFil: 'Tingnan sa summary strip kung ilan na ang prepared, printed, at released sa batch na ito.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: { dataTour: 'release-print-batch-counts' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'roster-safety' } },
        },
        {
            id: 'roster-safety',
            phase: 'guidance',
            title: 'Individual roster safeguards',
            titleFil: 'Batch roster at official confirmation',
            text: 'Use the roster table to preview individual slips or confirm Mark Printed only after physical sheets finish printing.',
            textFil: 'Gamitin ang roster table para i-preview ang bawat slip o i-confirm ang Mark Printed kapag hawak na ang printed copies.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: 'release-print-batch-roster' },
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export function buildReleaseResultSheetGuide(): TourDefinition {
    return makeGuide('page:Release/ResultSheet', 'Individual Result Sheet Guide', 'admissions', [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Result slip inspection toolbar',
            titleFil: 'Kamusta! Individual Result Sheet Preview',
            text: 'Inspect the formatted result certificate layout here. This walkthrough does not print, issue, deliver, or hand over an official slip.',
            textFil: 'Kamusta! Kuya Xiam here. Preview at print-control workspace ito para sa isang official result slip.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'release-result-sheet-toolbar' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'print-actions' } },
        },
        {
            id: 'print-actions',
            phase: 'concept',
            title: 'Print actions and status confirmation',
            titleFil: 'Print buttons at confirmation',
            text: 'Trigger printing or mark physical print completion only after verifying that scores, signatory blocks, and template headers rendered cleanly.',
            textFil: 'Siguraduhing malinaw ang signatories at layout bago mag-print o mag-Mark Printed dito.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: { dataTour: 'release-result-sheet-print-actions' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'sheet-preview' } },
        },
        {
            id: 'sheet-preview',
            phase: 'guidance',
            title: 'Official printable preview canvas',
            titleFil: 'Official printable slip canvas',
            text: 'Check margins, page breaks, and visible applicant slip sections on the canvas before sending to an authorized printer.',
            textFil: 'I-check ang margins at formatting sa preview canvas bago magpadala sa printer.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: 'release-result-sheet-preview' },
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export function buildReleaseResultSheetBulkGuide(): TourDefinition {
    return makeGuide('page:Release/ResultSheetBulk', 'Bulk Result Sheets Guide', 'admissions', [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Bulk result print preview toolbar',
            titleFil: 'Kamusta! Bulk Result Print Preview',
            text: 'Inspect multi-page certificate previews for the batch. This guide does not submit a print job or confirm physical printing.',
            textFil: 'Kamusta! Kuya Xiam here. Dito makikita ang combined print preview ng lahat ng prepared result slips sa batch.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'release-bulk-sheet-toolbar' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'bulk-print-action' } },
        },
        {
            id: 'bulk-print-action',
            phase: 'concept',
            title: 'Triggered batch print action',
            titleFil: 'Batch print trigger button',
            text: 'Use the print control only when ready to send the entire queued document stream; return to Print Batch afterward to confirm physical completion.',
            textFil: 'Pindutin lang ang batch print button kapag ready na ang printer, tapos balikan ang Print Batch para sa Mark Printed confirmation.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: { dataTour: 'release-bulk-sheet-print-action' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'bulk-preview' } },
        },
        {
            id: 'bulk-preview',
            phase: 'guidance',
            title: 'Verify multi-page slip formatting',
            titleFil: 'I-check ang page breaks sa batch preview',
            text: 'Scan the preview stack for clean per-examinee page breaks before printing the batch.',
            textFil: 'I-check na hiwa-hiwalay nang maayos ang bawat examinee sheet sa preview stack bago mag-print.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: 'release-bulk-sheet-preview' },
            advance: { kind: 'next', destination: complete },
        },
    ]);
}
