import type {
    StaffOperationsContext,
    TourDefinition,
    TourDestination,
    TourStep,
} from '../types';

type Ctx = StaffOperationsContext;

const done: TourDestination = { kind: 'complete' };

export function buildStaffOperationsTour(c?: Readonly<Ctx>): TourDefinition<Ctx> {
    const staffLabel = c?.staffName ?? 'your account';
    const cycleSentence = c?.activeCycleName
        ? ` The active cycle summary reflects ${c.activeCycleName}.`
        : '';
    const cycleSentenceFil = c?.activeCycleName
        ? ` Ang active cycle summary ngayon ay naka-set sa ${c.activeCycleName}.`
        : '';

    const workspaces: string[] = [];
    if (c?.hasProgramHead) workspaces.push('program leadership');
    if (c?.hasGuidance) workspaces.push('Guidance');
    if (c?.hasRegistrar) workspaces.push('Registrar operations');
    const workspaceScope = workspaces.length > 0
        ? workspaces.join(', ')
        : 'program leadership, Guidance, or Registrar operations';

    const activityNote = typeof c?.activityCount === 'number' && c.activityCount > 0
        ? ` ${c.activityCount} recent activity ${c.activityCount === 1 ? 'entry is' : 'entries are'} shown in your stream.`
        : '';

    const isAcademicLeader = Boolean(c?.hasProgramHead) && !c?.hasRegistrar && !c?.hasGuidance;
    const isGuidance = Boolean(c?.hasGuidance) && !c?.hasRegistrar && !c?.hasProgramHead;
    const isRegistrar = Boolean(c?.hasRegistrar) && !c?.hasGuidance && !c?.hasProgramHead;

    const focusTarget = isAcademicLeader
        ? 'operations-program-quota'
        : isGuidance
          ? 'operations-guidance-focus'
          : isRegistrar
            ? 'operations-registrar-focus'
            : 'operations-cycle-road-meter';

    const steps: TourStep<Ctx>[] = [
        {
            id: 'welcome',
            phase: 'overview',
            title: 'Welcome to your staff dashboard',
            titleFil: 'Kamusta! Welcome sa Staff Dashboard mo',
            text: `This dashboard highlights the operational sections currently available to ${staffLabel}.${cycleSentence} Use this top command bar to check your active cycle and jump straight into daily queues.`,
            textFil: `Kamusta! Dito makikita ang operational sections na available para kay ${staffLabel}.${cycleSentenceFil} Gamitin ang top bar na ito para i-check ang active cycle at mabilis na makapunta sa daily tasks mo.`,
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'operations-header', scopeKey: 'staff-operations-dashboard' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'workspace' } },
        },
        {
            id: 'workspace',
            phase: 'concept',
            title: 'Role-specific workspace & queues',
            titleFil: 'Workspace at priority queues mo',
            text: `This main section organizes KPIs, progress meters, and priority queues for ${workspaceScope}. Each card summarizes current volume without granting permissions beyond your assigned role.`,
            textFil: `Sa main section na ito naka-group ang KPIs, progress meters, at queues para sa ${workspaceScope}. Ipinapakita rito ang current totals ayon sa role na naka-assign sa iyo.`,
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: focusTarget, scopeKey: 'staff-operations-dashboard' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'activity' } },
        },
        {
            id: 'activity',
            phase: 'workflow',
            title: 'Recent activity & audit trail',
            titleFil: 'Recent activity at audit trail',
            text: `Check your recent actions and operational stream here to track completed verifications, releases, or updates.${activityNote} This keeps day-to-day handoffs transparent across offices.`,
            textFil: `Dito mo mamo-monitor ang recent actions at updates mo para masundan ang completed tasks at handoffs sa iba't ibang office.${activityNote}`,
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: { dataTour: 'operations-activity', scopeKey: 'staff-operations-dashboard' },
            advance: { kind: 'next', destination: done },
        },
    ];

    return {
        id: 'staff-operations-dashboard',
        revision: 5,
        title: 'Staff dashboard guide',
        domain: 'admissions',
        persona: 'staff-copilot',
        start: 'welcome',
        steps,
    };
}

export const staffOperationsTour = buildStaffOperationsTour;
export const staffOperationsDashboardTour = buildStaffOperationsTour;
