import { describe, expect, it } from 'vitest';
import { getPageGuideCoverage, PAGE_GUIDE_COVERAGE, resolvePageGuide } from '../../resources/js/lib/walkthrough/page-guides';

interface GuideBindingCase {
    readonly component: string;
    readonly url: string;
    readonly routePattern: string;
    readonly guideId: string;
    readonly props: Record<string, unknown>;
    readonly expectedTitle?: string;
    readonly expectedText?: string;
}

const bindings: readonly GuideBindingCase[] = [
    {
        component: 'Setup/Institution/Index', url: '/setup/institution', routePattern: '/setup/institution',
        guideId: 'page:Setup/Institution/Index',
        props: { institution: { logo_url: null }, can_manage: false },
        expectedTitle: 'Institution Profile Guide',
        expectedText: 'live header simulation is only a preview',
    },
    {
        component: 'Setup/AdmissionSupport/YukeeStudio', url: '/setup/admission-support/yukee', routePattern: '/setup/admission-support/yukee',
        guideId: 'page:Setup/AdmissionSupport/YukeeStudio',
        props: {
            cycle: { id: 2, name: 'AY 2026–2027' },
            programs: [{}, {}],
            aptitude_areas: [{}, {}],
        },
        expectedTitle: 'ICAT Aptitude Profiling Studio Guide',
        expectedText: '2 configured programs',
    },

    {
        component: 'Setup/Departments', url: '/setup/departments', routePattern: '/setup/departments',
        guideId: 'page:Setup/Departments', props: { departments: [] },
    },
    {
        component: 'Setup/Programs', url: '/setup/programs', routePattern: '/setup/programs',
        guideId: 'page:Setup/Programs', props: { programs: [] },
    },
    {
        component: 'Setup/Programs/Hub', url: '/setup/programs/12/hub?tab=quotas', routePattern: '/setup/programs/{program}/hub',
        guideId: 'page:Setup/Programs/Hub', props: { selected_cycle_id: null, can_manage_quota: false, announcements: [], policies: [], benchmarks: null },
    },
    {
        component: 'Setup/ProgramPublicDetails', url: '/setup/programs/12/public-details', routePattern: '/setup/programs/{program}/public-details',
        guideId: 'page:Setup/ProgramPublicDetails', props: { revision: 0, published_revision: null, canPublish: false },
    },
    {
        component: 'Setup/ProgramPublicDetailsPreview', url: '/setup/programs/12/public-details/preview', routePattern: '/setup/programs/{program}/public-details/preview',
        guideId: 'page:Setup/ProgramPublicDetailsPreview', props: { revision: 0, published_revision: null },
    },
    {
        component: 'Setup/Cycles', url: '/setup/cycles', routePattern: '/setup/cycles',
        guideId: 'page:Setup/Cycles', props: { cycles: [{ is_active: true }, { is_active: false }] },
        expectedTitle: 'Academic Cycles Setup Guide', expectedText: '2 academic years are listed',
    },
    {
        component: 'Setup/Cycles/Create', url: '/setup/cycles/create', routePattern: '/setup/cycles/create',
        guideId: 'page:Setup/Cycles/Create', props: {},
        expectedTitle: 'Create Academic Year Guide', expectedText: 'Creating establishes a cycle',
    },
    {
        component: 'Setup/Cycles/Edit', url: '/setup/cycles/4/edit', routePattern: '/setup/cycles/{cycle}/edit',
        guideId: 'page:Setup/Cycles/Edit', props: { cycle: { id: 4 } },
        expectedTitle: 'Edit Academic Year Guide', expectedText: 'Editing changes the selected cycle only',
    },
    {
        component: 'Setup/Requirements/Index', url: '/setup/requirements', routePattern: '/setup/requirements',
        guideId: 'page:Setup/Requirements/Index',
        props: { page_state: 'ready', requirements: [{}, {}, {}], filters: { status: 'active' } },
        expectedTitle: 'Application Requirements Guide', expectedText: '3 document requirements',
    },
    {
        component: 'Setup/Requirements/Create', url: '/setup/requirements/create', routePattern: '/setup/requirements/create',
        guideId: 'page:Setup/Requirements/Create', props: { tracks: ['freshman', 'transfer'], kinds: ['document', 'supporting'] },
        expectedTitle: 'Create Requirement Guide', expectedText: '2 applicant tracks and 2 item kinds',
    },
    {
        component: 'Setup/Requirements/Edit', url: '/setup/requirements/4/edit', routePattern: '/setup/requirements/{requirement}/edit',
        guideId: 'page:Setup/Requirements/Edit',
        props: { requirement: { is_active: false, is_mandatory: true, version: 4 } },
        expectedTitle: 'Edit Requirement Guide', expectedText: 'currently inactive, mandatory, and at version 4',
    },
    {
        component: 'Setup/IntakeFields', url: '/setup/intake-fields', routePattern: '/setup/intake-fields',
        guideId: 'page:Setup/IntakeFields',
        props: {
            cycles: [{ id: 4 }], selected_cycle_id: 4,
            grouped_policies: { identity: [{ is_mandatory_floor: true }], contact: [{}] },
            capabilities: { requirements: true },
        },
        expectedTitle: 'Application Form Fields Guide', expectedText: 'covers 2 fields',
    },
    {
        component: 'Setup/ApplicationSuggestions', url: '/setup/application-suggestions', routePattern: '/setup/application-suggestions',
        guideId: 'page:Setup/ApplicationSuggestions',
        props: {
            suggestion_lists: {
                schools: { entries: [{ name: 'one' }, { name: 'two' }] },
                shs: { entries: [{ name: 'three' }] },
                programs: { entries: [] },
                cultural_groups: { entries: [{ name: 'four' }] },
            },
            education_catalogs: { enabled: true },
        },
        expectedTitle: 'Application Suggestions Guide', expectedText: '4 entries are represented',
    },
    {
        component: 'Setup/Quotas', url: '/setup/quotas?cycle_id=4', routePattern: '/setup/quotas',
        guideId: 'page:Setup/Quotas',
        props: {
            cycle: { id: 4 },
            quota_projections: [
                { program: { id: 1 }, quota: { slots: 10 }, commitments: 3, remaining: 7, over_capacity: 0, can_manage: true, write_enabled: true },
                { program: { id: 2 }, quota: null, commitments: 2, remaining: null, over_capacity: 1, can_manage: false, write_enabled: false },
            ],
        },
        expectedTitle: 'Program Quotas Guide', expectedText: '2 programs match',
    },

    {
        component: 'Setup/Aptitude', url: '/setup/aptitude', routePattern: '/setup/aptitude',
        guideId: 'page:Setup/Aptitude',
        props: { areas: [{ max_items: 80 }, { max_items: null }] },
        expectedTitle: 'Aptitude Areas Setup Guide', expectedText: '2 aptitude areas',
    },
    {
        component: 'Setup/AptitudeScoring', url: '/setup/aptitude/4/scoring', routePattern: '/setup/aptitude/{area}/scoring',
        guideId: 'page:Setup/AptitudeScoring',
        props: {
            area: { id: 4, code: 'REAS', name: 'Reasoning', version: 2, max_items: 80 },
            conversion_rows: [{}, {}],
        },
        expectedTitle: 'Aptitude Scoring Configuration Guide',
        expectedText: '2 conversion rows currently cover a maximum raw score of 80',
    },
    {
        component: 'Setup/OmrTest', url: '/setup/exam-materials/omr-test', routePattern: '/setup/exam-materials/omr-test',
        guideId: 'page:Setup/OmrTest', props: { test_kit_context: { test_kit_id: 4 } },
        expectedTitle: 'OMR Mock Readiness Guide', expectedText: 'pinned Test Kit',
    },
    {
        component: 'Setup/OmrConfiguration/Intake', url: '/setup/omr/intake', routePattern: '/setup/omr/intake',
        guideId: 'page:Setup/OmrConfiguration/Intake', props: { errors: {}, flash: {} },
        expectedTitle: 'Native OMR Bundle Intake Guide', expectedText: 'does not itself establish activation',
    },
    {
        component: 'Setup/OmrConfiguration/Templates/Index', url: '/setup/omr/templates', routePattern: '/setup/omr/templates',
        guideId: 'page:Setup/OmrConfiguration/Templates/Index',
        props: { templates: [{ versions: [{ status: 'active' }, { status: 'draft' }] }] },
        expectedTitle: 'Answer-Sheet Template Catalog Guide',
        expectedText: '1 answer-sheet template is listed. 1 active version and 1 draft version',
    },
    {
        component: 'Setup/OmrConfiguration/Canonical/Index', url: '/setup/exam-materials/answer-sheets', routePattern: '/setup/exam-materials/answer-sheets',
        guideId: 'page:Setup/OmrConfiguration/Canonical/Index',
        props: { ready_answer_sheets: [{}, {}], drafts: [{}], kit_context: null },
        expectedTitle: 'Canonical Answer Sheet Catalog Guide',
        expectedText: '2 ready Answer Sheet versions are listed and 1 authoring draft',
    },

    {
        component: 'Setup/OmrConfiguration/Templates/Show', url: '/setup/omr/templates/4', routePattern: '/setup/omr/templates/{template}',
        guideId: 'page:Setup/OmrConfiguration/Templates/Show',
        props: { template: { versions: [{ status: 'active' }, { status: 'draft' }] } },
        expectedTitle: 'Answer-Sheet Template Guide',
        expectedText: '2 version records: 1 active and 1 draft',
    },
    {
        component: 'Setup/OmrConfiguration/Canonical/CanonicalWorkflow', url: '/setup/exam-materials/answer-sheets/12/edit', routePattern: '/setup/exam-materials/answer-sheets/{draft}/edit',
        guideId: 'page:Setup/OmrConfiguration/Canonical/CanonicalWorkflow',
        props: { draft: { id: 12, stage: 'digital_verified', source_kind: 'pdf', can_edit: true }, kit_context: null },
        expectedTitle: 'Answer Sheet Workflow Guide',
        expectedText: 'The current stage compiles or reviews an immutable Answer Sheet version',
    },
    {
        component: 'Setup/OmrConfiguration/Canonical/Import', url: '/setup/exam-materials/answer-sheets/imports/operation-1', routePattern: '/setup/exam-materials/answer-sheets/imports/{operation}',
        guideId: 'page:Setup/OmrConfiguration/Canonical/Import',
        props: { operation: { phase: 'completed' } },
        expectedTitle: 'Answer Sheet Import Guide',
        expectedText: 'editable Answer Sheet draft',
    },

    ...(['schools', 'strands', 'previous_courses'] as const).flatMap((category) => [
        {
            component: 'Setup/EducationCatalog/Index',
            url: `/setup/education-catalogs/${category}`,
            routePattern: `/setup/education-catalogs/${category}`,
            guideId: `page:Setup/EducationCatalog/${category}/Index`,
            props: { category, entries: [], pagination: { total: 0 } },
        },
        {
            component: 'Setup/EducationCatalog/Form',
            url: `/setup/education-catalogs/${category}/create`,
            routePattern: `/setup/education-catalogs/${category}/create`,
            guideId: `page:Setup/EducationCatalog/${category}/Create`,
            props: { category, entry: null },
        },
        {
            component: 'Setup/EducationCatalog/Form',
            url: `/setup/education-catalogs/${category}/7/edit`,
            routePattern: `/setup/education-catalogs/${category}/{id}/edit`,
            guideId: `page:Setup/EducationCatalog/${category}/Edit`,
            props: { category, entry: { id: 7 } },
        },
    ]),
    {
        component: 'Setup/Rooms/Index', url: '/setup/rooms', routePattern: '/setup/rooms',
        guideId: 'page:Setup/Rooms/Index', props: { rooms: { data: [] }, filters: {}, enable_seating_arrangements: false },
    },
    {
        component: 'Setup/Rooms/Create', url: '/setup/rooms/create', routePattern: '/setup/rooms/create',
        guideId: 'page:Setup/Rooms/Create', props: {},
    },
    {
        component: 'Setup/Rooms/Show', url: '/setup/rooms/4', routePattern: '/setup/rooms/{room}',
        guideId: 'page:Setup/Rooms/Show', props: { enable_seating_arrangements: false },
    },
    {
        component: 'Setup/Rooms/Edit', url: '/setup/rooms/4/edit', routePattern: '/setup/rooms/{room}/edit',
        guideId: 'page:Setup/Rooms/Edit', props: {},
    },
    {
        component: 'Setup/SeatingArrangements/Index', url: '/setup/seating-arrangements', routePattern: '/setup/seating-arrangements',
        guideId: 'page:Setup/SeatingArrangements/Index', props: { page_state: 'ready', arrangements: [], filters: {} },
    },
    {
        component: 'Setup/SeatingArrangements/Create', url: '/setup/seating-arrangements/create', routePattern: '/setup/seating-arrangements/create',
        guideId: 'page:Setup/SeatingArrangements/Create', props: { arrangement: null, rooms: [], errors: {} },
    },
    {
        component: 'Setup/SeatingArrangements/Edit', url: '/setup/seating-arrangements/7/edit', routePattern: '/setup/seating-arrangements/{arrangement}/edit',
        guideId: 'page:Setup/SeatingArrangements/Edit', props: { arrangement: { id: 7 }, rooms: [], errors: {} },
    },
    {
        component: 'Setup/TestKits/Create', url: '/setup/exam-materials/test-kits/create', routePattern: '/setup/exam-materials/test-kits/create',
        guideId: 'page:Setup/TestKits/Create', props: {},
    },
    {
        component: 'Setup/TestKits/Show', url: '/setup/exam-materials/test-kits/4', routePattern: '/setup/exam-materials/test-kits/{testKit}',
        guideId: 'page:Setup/TestKits/Show', props: { test_kit: { code: 'SYN-KIT' }, test_kit_version: { version_number: 2 } },
    },
    {
        component: 'Setup/TestKits/TestSetup', url: '/setup/exam-materials/test-kits/4/test-setup', routePattern: '/setup/exam-materials/test-kits/{testKit}/test-setup',
        guideId: 'page:Setup/TestKits/TestSetup', props: { test_kit: { code: 'SYN-KIT' }, test_setup: { version: 2 } },
    },
    {
        component: 'Setup/TestInstruments/Index', url: '/setup/test-instruments', routePattern: '/setup/test-instruments',
        guideId: 'page:Setup/TestInstruments/Index', props: { page_state: 'empty', instruments: [] },
    },
    {
        component: 'Setup/TestInstruments/Create', url: '/setup/test-instruments/create', routePattern: '/setup/test-instruments/create',
        guideId: 'page:Setup/TestInstruments/Create', props: {},
    },
    {
        component: 'Setup/TestInstruments/Show', url: '/setup/test-instruments/4', routePattern: '/setup/test-instruments/{instrument}',
        guideId: 'page:Setup/TestInstruments/Show', props: { instrument: { current_approved_version: null, draft_version: null } },
    },
    {
        component: 'Setup/TestInstruments/Edit', url: '/setup/test-instruments/4/edit', routePattern: '/setup/test-instruments/{instrument}/edit',
        guideId: 'page:Setup/TestInstruments/Edit', props: { instrument: {}, version: { locked: false } },
    },
    {
        component: 'Setup/NormPackages/Index', url: '/setup/norm-packages', routePattern: '/setup/norm-packages',
        guideId: 'setup-norm-packages', props: { page_state: 'empty', norm_packages: [] },
    },
    {
        component: 'Setup/NormPackages/Create', url: '/setup/norm-packages/create', routePattern: '/setup/norm-packages/create',
        guideId: 'setup-norm-packages', props: {},
    },
    {
        component: 'Setup/NormPackages/Show', url: '/setup/norm-packages/4', routePattern: '/setup/norm-packages/{package}',
        guideId: 'setup-norm-packages', props: { norm_package: { id: 4, status: 'draft' }, version: { status: 'draft' } },
    },
    {
        component: 'Setup/NormPackages/Edit', url: '/setup/norm-packages/4/edit', routePattern: '/setup/norm-packages/{package}/edit',
        guideId: 'setup-norm-packages', props: { package: { id: 4, status: 'approved' }, version: { status: 'approved' }, is_successor: true },
    },
    {
        component: 'Setup/ReportTemplates/Index', url: '/setup/report-templates', routePattern: '/setup/report-templates',
        guideId: 'page:Setup/ReportTemplates/Index', props: {},
    },
    {
        component: 'Setup/ReportTemplates/Surface', url: '/setup/report-templates/admissions', routePattern: '/setup/report-templates/{surface}',
        guideId: 'page:Setup/ReportTemplates/Surface', props: { surface: { title: 'Admissions' }, templates: [] },
    },
    {
        component: 'Setup/ReportTemplates/Create', url: '/setup/report-templates/admissions/create', routePattern: '/setup/report-templates/{surface}/create',
        guideId: 'page:Setup/ReportTemplates/Create', props: { surface: { title: 'Admissions' } },
    },
    {
        component: 'Setup/ReportTemplates/Edit', url: '/setup/report-templates/admissions/4/edit', routePattern: '/setup/report-templates/{surface}/{template}/edit',
        guideId: 'page:Setup/ReportTemplates/Edit', props: { surface: { title: 'Admissions' }, template: { name: 'Synthetic' } },
    },
    {
        component: 'Setup/ResultSheetTemplates/Index', url: '/setup/result-templates', routePattern: '/setup/result-templates',
        guideId: 'page:Setup/ResultSheetTemplates/Index', props: { templates: [] },
    },
    {
        component: 'Setup/ResultSheetTemplates/Create', url: '/setup/result-templates/create', routePattern: '/setup/result-templates/create',
        guideId: 'page:Setup/ResultSheetTemplates/Form', props: { draft: null },
    },
    {
        component: 'Setup/ResultSheetTemplates/Edit', url: '/setup/result-templates/5/edit', routePattern: '/setup/result-templates/{resultTemplate}/edit',
        guideId: 'page:Setup/ResultSheetTemplates/Form', props: { draft: { id: 5 } },
    },
    {
        component: 'Setup/AiCenter', url: '/setup/ai-center', routePattern: '/setup/ai-center',
        guideId: 'page:Setup/AiCenter', props: { is_umbrella_admin: false, model_info: { emergency_stop: false }, policy: { applicant_inquiry_enabled: true } },
    },
    {
        component: 'Setup/ConsultationPolicy', url: '/setup/consultation-policy?cycle_id=4', routePattern: '/setup/consultation-policy',
        guideId: 'page:Setup/ConsultationPolicy', props: { academic_cycles: [{ id: 4, label: 'AY 2026–2027 · First semester' }], selected_cycle_id: 4, online_consultation_enabled: true, policy: { normal_method: 'online', allow_online_exceptions: false, media_ready: true } },
    },
];

describe('sitewide Setup guide resolver bindings', () => {
    it.each(bindings)('$component resolves $url to $guideId', ({ component, url, routePattern, guideId, props, expectedTitle, expectedText }) => {
        const coverage = getPageGuideCoverage(component, url);
        const guide = resolvePageGuide(component, url, props);

        expect(coverage?.routePatterns).toContain(routePattern);
        expect(coverage?.tourKey).toBe(guideId);
        expect(guide?.id).toBe(guideId);
        if (component.startsWith('Setup/EducationCatalog/')) {
            expect(coverage?.progressKey).toBe(guideId);
        }
        if (expectedTitle) {
            expect(coverage?.progressKey ?? `page:${component}`).toBe(guideId);
            expect(guide?.title).toBe(expectedTitle);
        }
        if (expectedText) {
            expect(guide?.steps.map((step) => step.text).join(' ')).toContain(expectedText);
        }
        expect(guide?.steps.length).toBeGreaterThan(0);

    });
    it('uses the canonical route category when projected catalog category is stale', () => {
        const guide = resolvePageGuide(
            'Setup/EducationCatalog/Index',
            '/setup/education-catalogs/strands',
            { category: 'schools', entries: [], pagination: { total: 0 } },
        );

        expect(guide?.id).toBe('page:Setup/EducationCatalog/strands/Index');
        expect(guide?.title.toLowerCase()).toContain('strands and tracks');
    });
    it('uses the AI Center header context to describe its current scope and tab', () => {
        const guide = resolvePageGuide(
            'Setup/AiCenter',
            '/setup/ai-center',
            { is_umbrella_admin: false, model_info: { emergency_stop: false } },
            {
                isUmbrellaAdmin: true,
                activeTab: 'Capability Switchboard',
                emergencyStopActive: true,
                applicantInquiryPaused: false,
                modalOpen: false,
            },
        );
        const text = guide?.steps.map((step) => step.text).join(' ') ?? '';

        expect(guide?.id).toBe('page:Setup/AiCenter');
        expect(text).toContain('Institutional Umbrella view');
        expect(text).toContain('Capability Switchboard is currently selected');
        expect(text).toContain('active emergency stop');
        expect(guide?.steps.flatMap((s) => s.target?.dataTour ?? []).every((id) => id.startsWith('setup-ai-center-'))).toBe(true);
    });

    it('resolves consultation policy against the selected cycle and method', () => {
        const guide = resolvePageGuide(
            'Setup/ConsultationPolicy',
            '/setup/consultation-policy?cycle_id=4',
            {
                academic_cycles: [{ id: 4, label: 'AY 2026–2027 · First semester' }],
                selected_cycle_id: 4,
                online_consultation_enabled: true,
                policy: { normal_method: 'online', allow_online_exceptions: false, media_ready: true },
            },
        );
        const text = guide?.steps.map((step) => step.text).join(' ') ?? '';

        expect(guide?.id).toBe('page:Setup/ConsultationPolicy');
        expect(text).toContain('AY 2026–2027 · First semester');
        expect(text).toContain('Online is the normal method');
        expect(text).toContain('never converts existing bookings or changes results');
    });
    it('uses live Institution and Yukee page-header context', () => {
        const profileGuide = resolvePageGuide(
            'Setup/Institution/Index',
            '/setup/institution',
            { institution: { logo_url: null } },
            {
                hasLogo: true,
                isDirty: true,
                isSaving: false,
                isUploadingLogo: true,
            },
        );
        const yukeeContext = {
            entityKey: 'yukee-studio',
            safetyKey: 'none:overview',
            freshness: 'current',
            activeTab: 'overview' as const,
            cycleName: null,
            programCount: 4,
            aptitudeAreaCount: 7,
        };
        const yukeeOverviewGuide = resolvePageGuide(
            'Setup/AdmissionSupport/YukeeStudio',
            '/setup/admission-support/yukee',
            { cycle: null, programs: [], aptitude_areas: [] },
            yukeeContext,
        );
        const yukeeAlignmentGuide = resolvePageGuide(
            'Setup/AdmissionSupport/YukeeStudio',
            '/setup/admission-support/yukee',
            { cycle: null, programs: [], aptitude_areas: [] },
            { ...yukeeContext, activeTab: 'alignment' },
        );
        const profileText = profileGuide?.steps.map((step) => step.text).join(' ') ?? '';
        const overviewText = yukeeOverviewGuide?.steps.map((step) => step.text).join(' ') ?? '';
        const alignmentText = yukeeAlignmentGuide?.steps.map((step) => step.text).join(' ') ?? '';

        expect(profileText).toContain('An official logo is present');
        expect(profileText).toContain('A profile save or logo upload is in progress');
        expect(yukeeOverviewGuide?.steps[0].title).toBe('Research overview and setup context');
        expect(overviewText).toContain('No active cycle is available');
        expect(overviewText).toContain('4 configured programs');
        expect(overviewText).toContain('7 configured aptitude areas');
        expect(yukeeAlignmentGuide?.steps[0].title).toBe('Advisory program alignment');
        expect(alignmentText).toContain('not an official eligibility rule');
    });

    it('maps live OMR pages to declared routes and excludes redirects or missing pages', () => {
        const routes = [
            ['Setup/OmrTest', '/setup/exam-materials/omr-test', '/setup/exam-materials/omr-test'],
            ['Setup/OmrConfiguration/Intake', '/setup/omr/intake', '/setup/omr/intake'],
            ['Setup/OmrConfiguration/Templates/Index', '/setup/omr/templates', '/setup/omr/templates'],
            ['Setup/OmrConfiguration/Templates/Show', '/setup/omr/templates/4', '/setup/omr/templates/{template}'],
            ['Setup/OmrConfiguration/Templates/Builder', '/setup/omr/templates/builder', '/setup/omr/templates/builder'],
            ['Setup/OmrConfiguration/Canonical/Index', '/setup/exam-materials/answer-sheets', '/setup/exam-materials/answer-sheets'],
            ['Setup/OmrConfiguration/Canonical/CanonicalWorkflow', '/setup/exam-materials/answer-sheets/12/edit', '/setup/exam-materials/answer-sheets/{draft}/edit'],
            ['Setup/OmrConfiguration/Canonical/Import', '/setup/exam-materials/answer-sheets/imports/operation-1', '/setup/exam-materials/answer-sheets/imports/{operation}'],
        ] as const;

        for (const [component, url, routePattern] of routes) {
            expect(getPageGuideCoverage(component, url)?.routePatterns).toContain(routePattern);
        }

        expect(getPageGuideCoverage('Setup/OmrConfiguration/Templates/Builder', '/setup/omr/templates/builder')?.status).toBe('deferred');
        expect(getPageGuideCoverage('Setup/OmrConfiguration/Index', '/setup/omr')).toBeUndefined();
        expect(PAGE_GUIDE_COVERAGE.map((entry) => entry.componentName)).not.toContain('Setup/OmrConfiguration/Index');
        expect(PAGE_GUIDE_COVERAGE.map((entry) => entry.componentName)).not.toContain('Setup/OmrConfiguration/Booklets/Index');
        expect(PAGE_GUIDE_COVERAGE.map((entry) => entry.componentName)).not.toContain('Setup/OmrConfiguration/Booklets/Show');
        expect(PAGE_GUIDE_COVERAGE.map((entry) => entry.componentName)).not.toContain('Setup/OmrConfiguration/Booklets/Create');
        expect(PAGE_GUIDE_COVERAGE.map((entry) => entry.componentName)).not.toContain('Setup/OmrConfiguration/Pairs/Create');
    });

    it('keeps the OMR readiness guide text-only while a resumable run is open', () => {
        const guide = resolvePageGuide(
            'Setup/OmrTest',
            '/setup/exam-materials/omr-test',
            {
                test_kit_context: { test_kit_id: 4 },
                resumable_run: { id: 'synthetic-run', status: 'open' },
            },
        );
        const text = guide?.steps.map((step) => step.text).join(' ') ?? '';

        expect(guide?.id).toBe('page:Setup/OmrTest');
        expect(text).toContain('An open Mock session is available to resume');
        expect(guide?.steps.every((step) => step.target == null)).toBe(true);
    });

    it('uses live import and authoring stage context from OMR page headers', () => {
        const importGuide = resolvePageGuide(
            'Setup/OmrConfiguration/Canonical/Import',
            '/setup/exam-materials/answer-sheets/imports/operation-1',
            { operation: { phase: 'completed' } },
            { phase: 'checking', busy: true },
        );
        const workflowGuide = resolvePageGuide(
            'Setup/OmrConfiguration/Canonical/CanonicalWorkflow',
            '/setup/exam-materials/answer-sheets/12/edit',
            { draft: { id: 12, stage: 'draft', source_kind: 'pdf', can_edit: false }, kit_context: { read_only: true } },
            { activeStage: 'digital_verify', busy: false, readOnly: true },
        );
        const importText = importGuide?.steps.map((step) => step.text).join(' ') ?? '';
        const workflowText = workflowGuide?.steps.map((step) => step.text).join(' ') ?? '';

        expect(importText).toContain('archive is being checked');
        expect(importGuide?.steps[0].target).toBeNull();
        expect(workflowText).toContain('digital verification');
        expect(workflowText).toContain('read-only exact Test Kit pin');
        expect(workflowGuide?.steps[0].target).toEqual({
            dataTour: 'omr-canonical-workflow-overview',
        });
    });

    it('resolves Booklets using canonical exam-material paths without exposing content', () => {
        const indexUrl = '/setup/exam-materials/booklets';
        const indexProps = {
            booklets: [
                { id: 1, name: 'BOOKLET_NAME_SENTINEL', lifecycle_status: 'draft', mode: 'answer_keys_only' },
                { id: 2, name: 'Official', lifecycle_status: 'official' },
                { id: 3, name: 'Archived', lifecycle_status: 'archived' },
            ],
            can_view_question_content: false,
            enable_multi_set_booklets: true,
            kit_context: null,
        };
        const indexCoverage = getPageGuideCoverage('Setup/BookletsIndex', indexUrl);
        const indexGuide = resolvePageGuide('Setup/BookletsIndex', indexUrl, indexProps);
        const indexText = indexGuide?.steps.map((step) => step.text).join(' ') ?? '';

        expect(indexCoverage?.routePatterns).toContain(indexUrl);
        expect(indexGuide?.id).toBe('page:Setup/BookletsIndex');
        expect(indexGuide?.title).toBe('Question Booklets Guide');
        expect(indexText).toContain('1 draft');
        expect(indexText).not.toContain('BOOKLET_NAME_SENTINEL');
        expect(indexGuide?.steps.every((step) => !/(question|item|key)/i.test(step.target?.dataTour ?? ''))).toBe(true);

        const detailUrl = '/setup/exam-materials/booklets/10';
        const detailProps = {
            booklets: [{
                id: 10,
                name: 'BOOKLET_NAME_SENTINEL',
                lifecycle_status: 'draft',
                workspace: {
                    mode: 'answer_keys_only',
                    lifecycle_status: 'draft',
                    items: [{ prompt: 'PRIVATE_PROMPT_SENTINEL', correct_option_code: 'PRIVATE_KEY_SENTINEL' }],
                },
            }],
            selected_booklet_id: 10,
            can_view_question_content: false,
            enable_multi_set_booklets: true,
            kit_context: { code: 'PRIVATE_KIT_SENTINEL', booklet_version_id: null },
        };
        const detailCoverage = getPageGuideCoverage('Setup/Booklets', detailUrl);
        const detailGuide = resolvePageGuide('Setup/Booklets', detailUrl, detailProps);
        const detailText = detailGuide?.steps.map((step) => step.text).join(' ') ?? '';

        expect(detailCoverage?.routePatterns).toContain('/setup/exam-materials/booklets/{booklet}');
        expect(detailGuide?.id).toBe('page:Setup/Booklets');
        expect(detailGuide?.title).toBe('Booklet Workspace Guide');
        expect(detailText.toLowerCase()).toContain('answer-key-only');
        expect(detailText).not.toMatch(/PRIVATE_(?:PROMPT|KEY|KIT|BOOKLET)_SENTINEL/);
        expect(detailGuide?.steps.every((step) => !/(question|item|key)/i.test(step.target?.dataTour ?? ''))).toBe(true);
    });

});
