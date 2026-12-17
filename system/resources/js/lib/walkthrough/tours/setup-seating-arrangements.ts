import type { TourDefinition } from '../types';

interface SeatingArrangementsGuideProps {
    page_state?: string;
    arrangements?: unknown[] | { data?: unknown[] };
    filters?: { search?: string; status?: string };
}

interface SeatingArrangementFormGuideProps {
    arrangement?: {
        name?: string;
        rows?: number;
        columns?: number;
        availability_mode?: string;
        room_ids?: (number | string)[];
        rooms?: ({ id: number | string } | number | string)[];
        is_active?: boolean;
    } | null;
    rooms?: { id: number | string; capacity?: number; is_active?: boolean }[];
    conflict?: unknown;
    errors?: Record<string, unknown>;
}

export function buildSetupSeatingArrangementsGuide(props?: SeatingArrangementsGuideProps | null): TourDefinition {
    const state = props?.page_state;
    const unavailable = state === 'denied' || state === 'loading' || state === 'error';
    const rows = Array.isArray(props?.arrangements) ? props.arrangements : props?.arrangements?.data;
    const canSpot = !unavailable && Array.isArray(rows);
    const filtered = Boolean(props?.filters?.search || props?.filters?.status);
    const overview = state === 'denied'
        ? 'This view reports that seating arrangement management is not available to this account. The guide cannot grant access.'
        : state === 'loading'
          ? 'Seating arrangements are still loading. Wait for the page status before reviewing layouts.'
          : state === 'error'
            ? 'Seating arrangements could not be loaded. Follow the page error message; the guide cannot recover the list.'
            : !Array.isArray(rows)
              ? 'Review the current page status and only the seating arrangement controls shown for your account.'
              : rows.length > 0
                ? 'These are reusable layouts, not applicant seat assignments. Search by arrangement name or filter by active status. Open a listed arrangement to review its configuration.'
                : filtered
                  ? 'No seating arrangements match the current filters. Adjust or clear the filters to broaden this view.'
                  : 'No seating arrangements are shown. If Create arrangement is available, it opens a reusable layout form; creating a layout is not required to finish this guide.';

    return {
        id: 'page:Setup/SeatingArrangements/Index',
        revision: 2,
        title: 'Seating Arrangements Guide',
        domain: 'examinations',
        persona: 'staff-copilot',
        start: 'overview',
        allowAskAi: false,
        steps: [
            {
                id: 'overview',
                title: 'Reusable seating layouts',
                titleFil: 'Kamusta! Reusable Seating Arrangements',
                phase: 'overview',
                emotion: 'hi',
                text: overview,
                textFil: state === 'denied'
                    ? 'Kamusta! Kuya Xiam here. Hindi available sa account mo ang seating arrangement management.'
                    : unavailable
                      ? 'Kamusta! Kuya Xiam here. Maghintay muna o i-check ang status message ng page.'
                      : 'Kamusta! Kuya Xiam here. Reusable desk layouts lang ito at hindi live applicant seat assignments.',
                target: canSpot ? { dataTour: 'setup-seating-arrangements-heading' } : null,
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'filter-layouts' } },
            },
            {
                id: 'filter-layouts',
                title: 'Search and sort layouts',
                titleFil: 'I-search at i-filter ang layouts',
                phase: 'workflow',
                emotion: 'talking-presenting',
                text: unavailable
                    ? 'Use the controls visible on screen once the list is available for your account.'
                    : 'Search by arrangement name or desk pattern, filter by Active or Inactive status, and sort by desk capacity.',
                textFil: 'Gamitin ang search at status/sort filters dito para makita ang active o inactive desk layouts.',
                target: canSpot ? { dataTour: 'setup-seating-arrangements-filters' } : null,
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'layout-use' } },
            },
            {
                id: 'layout-use',
                title: 'Layouts are not assignments',
                titleFil: 'Create button at live assignment boundary',
                phase: 'guidance',
                emotion: 'thinking',
                text: unavailable
                    ? 'No layout action is needed for this guide. Access and availability follow the page status.'
                    : 'Active status controls whether a layout is available for use. A room default or layout preview is not a live assignment. Examination session preparation, applicant allocation and publication are separate work; replay does not activate, save or assign anything.',
                textFil: 'Gamitin ang Create arrangement kapag gagawa ng bagong layout. Hindi pa ito live exam assignment; guide lang ito at hindi nagse-save o nag-a-assign.',
                target: canSpot ? { dataTour: 'setup-seating-arrangements-actions' } : null,
                advance: { kind: 'next', destination: { kind: 'complete' } },
            },
        ],
    };
}

export function buildSetupSeatingArrangementFormGuide(
    mode: 'create' | 'edit',
    props?: SeatingArrangementFormGuideProps | null,
): TourDefinition {
    const arrangement = props?.arrangement;
    const rows = Number(arrangement?.rows ?? 5);
    const columns = Number(arrangement?.columns ?? 6);
    const deskCount = rows * columns;
    const dimensionsValid = Number.isInteger(rows) && Number.isInteger(columns)
        && rows >= 1 && rows <= 500 && columns >= 1 && columns <= 500;
    const selectedOnly = arrangement?.availability_mode === 'selected_rooms';
    const selectedIds = (arrangement?.room_ids ?? arrangement?.rooms?.map((room) => (
        typeof room === 'object' ? room.id : room
    )) ?? []).map(String);
    const activeRooms = props?.rooms?.filter((room) => room.is_active !== false);
    const selectionInvalid = selectedOnly && (selectedIds.length === 0 || (activeRooms !== undefined && selectedIds.some((id) => (
        !activeRooms.some((room) => String(room.id) === id && Number(room.capacity ?? 0) >= deskCount)
    ))));
    const conflict = Boolean(props?.conflict || props?.errors?.lock_version || props?.errors?.conflict);
    const hasErrors = Boolean(props?.errors && Object.keys(props.errors).length > 0);
    const incomplete = !arrangement?.name?.trim() || !dimensionsValid || hasErrors;
    const safeToSpot = !conflict && !selectionInvalid && !incomplete && Array.isArray(activeRooms) && activeRooms.length > 0;
    const compatibility = conflict
        ? 'The page reports a conflict or version warning. Review that warning before continuing; replay does not reload or overwrite the arrangement.'
        : selectionInvalid
          ? 'Review the room selection: selected-room availability needs at least one available, active room with enough capacity. Missing or incompatible selections need attention before saving.'
          : incomplete
            ? 'Complete the required details and review validation messages. Rows and columns define the desk count; compatible rooms need enough capacity for that count.'
            : activeRooms === undefined
              ? 'Review room compatibility on the page. This guide cannot confirm room availability without the current room options.'
              : activeRooms.length === 0
                ? 'No active room options are shown. Review availability before using this layout for a future session.'
                : 'Review the compatibility check and room availability. All compatible rooms excludes rooms that are too small; selected-room availability limits use to the compatible rooms you choose.';

    return {
        id: `page:Setup/SeatingArrangements/${mode === 'edit' ? 'Edit' : 'Create'}`,
        revision: 2,
        title: `${mode === 'edit' ? 'Edit' : 'Create'} Seating Arrangement Guide`,
        domain: 'examinations',
        persona: 'staff-copilot',
        start: 'overview',
        allowAskAi: false,
        steps: [
            {
                id: 'overview',
                title: mode === 'edit' ? 'Review a reusable layout' : 'Prepare a reusable layout',
                titleFil: mode === 'edit' ? 'Kamusta! I-review ang Seating Layout' : 'Kamusta! Gumawa ng Seating Layout',
                phase: 'overview',
                emotion: 'hi',
                text: mode === 'edit'
                    ? `This form edits a reusable layout for future use. ${arrangement?.is_active === false ? 'The selected layout is inactive. ' : ''}It does not change existing published manifests. Replay leaves all entries untouched and does not save or assign seats.`
                    : 'This form prepares a reusable desk grid, distribution pattern and room availability. It is not an examination session or an applicant assignment. Replay leaves all entries untouched and does not save or assign seats.',
                textFil: mode === 'edit'
                    ? 'Kamusta! Kuya Xiam here. Dito ine-edit ang reusable seating layout. Hindi nito binabago ang mga naka-publish nang exam manifests.'
                    : 'Kamusta! Kuya Xiam here. Dito gumagawa ng reusable desk grid at booklet pattern. Guide lang ito at hindi agad nagse-save o nag-a-assign ng seats.',
                target: safeToSpot ? { dataTour: 'setup-seating-form-actions' } : null,
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'compatibility' } },
            },
            {
                id: 'compatibility',
                title: 'Check capacity and availability',
                titleFil: 'I-check ang room compatibility at capacity',
                phase: 'guidance',
                emotion: 'thinking',
                text: compatibility,
                textFil: 'Tingnan dito sa Compatibility check kung sapat ang desk count para sa active rooms bago mag-save.',
                target: safeToSpot ? { dataTour: 'setup-seating-form-compatibility' } : null,
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'preview' } },
            },
            {
                id: 'preview',
                title: 'Preview is not a live assignment',
                titleFil: 'Deterministic grid preview lang ito',
                phase: 'concept',
                emotion: 'thinking',
                text: 'The deterministic preview illustrates desk order and distribution variants; it is not a live assignment and does not place applicants in seats. Saving the layout, choosing a room default and preparing or publishing a session are separate actions. Close the guide to continue; unsaved edits, saving and protected dialogs take precedence over replay.',
                textFil: 'Sample grid order at booklet distribution pattern lang ang preview na ito—hindi nito nilalagay ang applicants sa totoong upuan.',
                target: safeToSpot ? { dataTour: 'setup-seating-form-preview' } : null,
                advance: { kind: 'next', destination: { kind: 'complete' } },
            },
        ],
    };
}
