import type {
    ApplicantScheduleContext,
    TourDefinition,
    TourDestination,
    TourStep,
} from '../types';

type Ctx = ApplicantScheduleContext;

const done: TourDestination = { kind: 'complete' };

type SchedulePageProps = {
    attempt?: { id?: unknown; status?: string; exam_scheduling_requires_acceptance?: boolean };
    page_state?: Ctx['pageState'];
    message?: string;
    has_assigned_seat_instruction?: boolean;
    application?: { needs_correction?: boolean; actions?: { key: string }[] };
    calendar_days?: { slots?: { full?: boolean; remaining?: number }[] }[];
    assignment?: {
        source?: NonNullable<Ctx['appointment']>['source'];
        authorized_without_acceptance?: boolean;
        session?: { date?: string; start_time?: string; end_time?: string; room?: string; published?: boolean };
    } | null;
    scheduling_policy?: {
        requires_acceptance?: boolean;
        can_schedule_while_pending?: boolean;
        continuing_opt_in_sitting?: boolean;
    } | null;
};

export function buildApplicantScheduleTourContext(props: SchedulePageProps): Ctx {
    const session = props.assignment?.session;
    const slots = (props.calendar_days ?? []).flatMap((day) => day.slots ?? []);
    const availableSlotCount = slots.filter((slot) => !slot.full && (slot.remaining ?? 1) > 0).length;
    const pageState = props.page_state ?? 'denied';
    const needsCorrection = props.application?.needs_correction === true;
    const hasAssignedSeatInstruction = props.has_assigned_seat_instruction === true;
    const requiresAcceptanceBeforeScheduling =
        props.scheduling_policy?.requires_acceptance
        ?? props.attempt?.exam_scheduling_requires_acceptance
        ?? true;
    const attemptStatus = props.attempt?.status ?? null;
    const continuingOptInSitting =
        props.scheduling_policy?.continuing_opt_in_sitting === true
        || props.assignment?.authorized_without_acceptance === true;
    return {
        entityKey: String(props.attempt?.id ?? 'anonymous'),
        safetyKey: `${pageState}:${needsCorrection}:${session?.published === true}:${availableSlotCount > 0}:${hasAssignedSeatInstruction}:${requiresAcceptanceBeforeScheduling}:${attemptStatus ?? 'unknown'}:${continuingOptInSitting}`,
        freshness: 'current',
        pageState,
        hasAssignedSeatInstruction,
        message: props.message ?? '',
        needsCorrection,
        canOpenCorrection: needsCorrection && (props.application?.actions?.some((action) => action.key === 'fix_application') ?? false),
        slotCount: slots.length,
        availableSlotCount,
        reservationError: null,
        appointment: session ? {
            date: session.date ?? null,
            startTime: session.start_time ?? null,
            endTime: session.end_time ?? null,
            room: session.room ?? null,
            published: session.published === true,
            source: props.assignment?.source ?? 'unknown',
        } : null,
        schedulingPolicy: null,
        requiresAcceptanceBeforeScheduling,
        attemptStatus,
        continuingOptInSitting,
    };
}

export function buildApplicantScheduleTour(c?: Readonly<Ctx>): TourDefinition<Ctx> {
    const hasAppointment = (c?.pageState === 'assigned_tentative' || c?.pageState === 'assigned_published') && Boolean(c.appointment);
    const canReserve = c?.pageState === 'calendar_open' && c.availableSlotCount > 0 && !c.needsCorrection;
    const isPendingApplicant = c?.attemptStatus === 'pending';
    const pendingOptInActive = c?.requiresAcceptanceBeforeScheduling === false;
    const schedulingText = hasAppointment
        ? isPendingApplicant
            ? 'A reservation or assignment is recorded while your Registrar application review continues separately. Its status tells you whether the schedule is draft or published.'
            : 'A reservation or assignment is recorded. Its status tells you whether it is tentative or published.'
        : canReserve
            ? pendingOptInActive && isPendingApplicant
                ? 'This intake allows you to choose an available exam slot while Registrar document verification continues. Review the date and time before confirming; booking does not mark your application accepted.'
                : 'Choose an available slot from the calendar. Review the date and time before confirming; availability can change.'
            : c?.pageState === 'pending_acceptance'
                ? 'This intake requires Registrar acceptance before exam scheduling opens. Return here after your application is accepted.'
                : pendingOptInActive && isPendingApplicant
                    ? 'Exam scheduling is allowed for this intake while Registrar review continues, though no self-service slot is open right now. Follow the status shown on this page.'
                    : 'There is no slot to reserve right now. Follow the current status and instructions shown on this page.';
    const schedulingTextFil = hasAppointment
        ? isPendingApplicant
            ? 'May naka-record na reservation o assignment habang nagpapatuloy ang Registrar review ng application mo. Makikita sa status kung draft pa ito o published na.'
            : 'May naka-record nang reservation o assignment. Makikita sa status kung tentative pa ito o published na.'
        : canReserve
            ? pendingOptInActive && isPendingApplicant
                ? 'Pwede ka nang pumili ng available exam slot dito kahit nagpapatuloy pa ang Registrar document verification. I-check ang date at time bago mag-confirm; hindi nito awtomatikong ina-accept ang application mo.'
                : 'Pumili ng available slot sa calendar. I-check mabuti ang date at time bago mag-confirm dahil pwedeng magbago ang availability.'
            : c?.pageState === 'pending_acceptance'
                ? 'Sa intake na ito, kailangan munang ma-accept ang application mo ng Registrar bago magbukas ang exam scheduling. Balik ka rito kapag accepted na.'
                : pendingOptInActive && isPendingApplicant
                    ? 'Allowed ang exam scheduling habang nagpapatuloy ang Registrar review, pero wala pang open na self-service slot sa ngayon. Sundan lang ang status sa page na ito.'
                    : 'Walang slot na pwedeng i-reserve sa ngayon. Sundan ang current status at instructions na makikita sa page na ito.';
    const appointmentText = hasAppointment
        ? c?.appointment?.published && c.pageState === 'assigned_published'
            ? c.continuingOptInSitting && isPendingApplicant
                ? 'Your published exam date, time, and testing room are ready—including optional Form 1b permit download—while Registrar acceptance continues separately.'
                : 'Review the date, time, and room shown on your published appointment. Follow the current instructions on this page.'
            : 'Your seat is reserved in a draft session (not yet published). Exact date, time, and room details stay hidden until Guidance publishes the official exam schedule.'
        : 'Appointment details appear after an assignment or reservation is recorded. Follow the status shown on this page.';
    const appointmentTextFil = hasAppointment
        ? c?.appointment?.published && c.pageState === 'assigned_published'
            ? c.continuingOptInSitting && isPendingApplicant
                ? 'Ready na ang published exam date, time, at testing room mo—kasama ang optional Form 1b permit download—habang nagpapatuloy pa ang Registrar acceptance.'
                : 'I-review ang date, time, at room sa published appointment mo. Sundan ang mga instructions sa page na ito.'
            : 'Naka-reserve ang seat mo sa isang draft session na hindi pa published. Nakatago muna ang exact date, time, at room hanggang i-publish ng Guidance ang official exam schedule.'
        : 'Lalabas dito ang appointment details kapag may naka-record nang assignment o reservation. Sundan lang ang status sa page na ito.';
    const seatingInstruction = (c?.seatingEnabled === true || c?.hasAssignedSeatInstruction === true) && hasAppointment
        ? ' Follow any assigned-seat instructions shown on this page.'
        : '';
    const seatingInstructionFil = (c?.seatingEnabled === true || c?.hasAssignedSeatInstruction === true) && hasAppointment
        ? ' Sundan din ang assigned-seat instructions na nakalagay sa page na ito.'
        : '';
    const steps: TourStep<Ctx>[] = [
        {
            id: 'welcome',
            phase: 'overview',
            title: 'Welcome to Step 2: Exam Scheduling!',
            titleFil: 'Kamusta! Welcome sa Step 2: Exam Scheduling!',
            text: "Hello there! Kuya Xiam here. You've reached Step 2: Exam Scheduling! Whether you're reserving a slot yourself or waiting for testing staff to assign your session, this page keeps your test day plans clear and organized.",
            textFil: 'Kamusta! Kuya Xiam here. Nasa Step 2: Exam Scheduling ka na! Ikaw man ang pipili ng slot o naghihintay ng assignment mula sa testing staff, dito naka-organize ang plans para sa test day mo.',
            emotion: 'hi',
            speechMode: 'typewriter',
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'scheduling-concept' } },
        },
        {
            id: 'scheduling-concept',
            phase: 'concept',
            title: 'How Exam Booking Works',
            titleFil: 'Paano Gumagana ang Exam Booking',
            text: schedulingText,
            textFil: schedulingTextFil,
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: canReserve
                ? { dataTour: 'exam-schedule-slots' }
                : c?.needsCorrection
                    ? { dataTour: 'exam-schedule-correction' }
                    : c?.pageState === 'waiting_for_reservation_open' || c?.pageState === 'pending_acceptance'
                        ? { dataTour: 'exam-schedule-status' }
                        : null,
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'appointment-workflow' } },
        },
        {
            id: 'appointment-workflow',
            phase: 'workflow',
            title: 'Your Date, Time & Testing Room',
            titleFil: 'Date, Time, at Testing Room mo',
            text: appointmentText,
            textFil: appointmentTextFil,
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: hasAppointment ? { dataTour: 'exam-schedule-appointment' } : null,
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'guidance' } },
        },
        {
            id: 'guidance',
            phase: 'guidance',
            title: 'Kuya Xiam’s Exam Day Checklist',
            titleFil: 'Exam Day Checklist ni Kuya Xiam',
            text: `Follow the official exam notice and Guidance instructions for your arrival time and what to bring. Check this page for any schedule updates before travelling. Get a good night's sleep—you are going to do great!${seatingInstruction}`,
            textFil: `Sundan ang official exam notice at Guidance instructions para sa arrival time at mga dadalhin. I-check ulit ang page na ito bago bumiyahe para sa kahit anong schedule update. Matulog nang maaga—kaya mo 'yan!${seatingInstructionFil}`,
            emotion: 'celebrating',
            speechMode: 'typewriter',
            advance: { kind: 'next', destination: done },
        },
    ];

    return {
        id: 'applicant-exam-schedule',
        revision: 5,
        title: 'Exam Scheduling & Test Day Guide',
        domain: 'applicant',
        persona: 'applicant-mentor',
        start: 'welcome',
        steps: steps.map((step) => ({ ...step, narrationLocale: 'en' })),
    };
}

export const applicantScheduleTour = buildApplicantScheduleTour;
export const applicantExamScheduleTour = buildApplicantScheduleTour;
