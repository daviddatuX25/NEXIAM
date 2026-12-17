<?php

use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\DocumentTemplate\DocumentFieldPolicy;
use App\DocumentTemplate\DocumentSurfaceRegistry;
use App\DocumentTemplate\Rendering\DocumentBlueprintCompiler;
use App\DocumentTemplate\Rendering\LibreOfficeConverter;
use App\DocumentTemplate\Services\SurfaceDocumentFieldCatalog;
use App\DocumentTemplate\Services\ValidateDocumentExecutionContract;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Consultation\ConsultationAssignment;
use App\Models\Consultation\ConsultationSession;
use App\Models\Examination\ExamAssignment;
use App\Models\Examination\ExamSession;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Program;
use App\Models\Foundation\Room;
use App\Models\Printing\PrintJob;
use App\Models\Reports\ReportTemplate;
use App\Models\User;
use App\Printing\PrintRenderer;
use App\Reports\Queries\ExamSessionAttendanceDataQuery;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpWord\PhpWord;

beforeEach(function (): void {
    seedE2Foundation();
});

test('report authoring receives descriptive master data restricted to its current field policy', function (): void {
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $allowedLeaves = [];

    actingAsAdmissionSupportStaff($this, $registrar)
        ->get('/setup/report-templates/admission_slip/create')
        ->assertOk()
        ->assertInertia(function ($page) use (&$allowedLeaves): void {
            $page->component('Setup/ReportTemplates/Create')
                ->where('field_policy.allowed_leaves', function ($leaves) use (&$allowedLeaves): bool {
                    $allowedLeaves = collect($leaves)->all();

                    return in_array('applicant_name', $allowedLeaves, true)
                        && ! in_array('aptitude_subtest_scores', $allowedLeaves, true);
                })
                ->where('master_data_catalog.schema_version', 2)
                ->where('master_data_catalog.branches', function ($branches) use (&$allowedLeaves): bool {
                    $leaves = collect($branches)->flatMap(
                        static fn ($branch) => collect(data_get($branch, 'leaves', [])),
                    );
                    $leafIds = $leaves->pluck('id');
                    $schoolAbbreviation = $leaves->firstWhere('id', 'last_school_short');

                    return $leaves->isNotEmpty()
                        && $leaves->every(static fn ($leaf): bool => is_string(data_get($leaf, 'id'))
                            && in_array(data_get($leaf, 'kind'), ['field', 'repeater', 'image'], true)
                            && in_array(data_get($leaf, 'id'), $allowedLeaves, true))
                        && $leafIds->contains('applicant_name')
                        && ! $leafIds->contains('aptitude_subtest_scores')
                        && data_get($schoolAbbreviation, 'description')
                            === 'Example: Ilocos Sur College → ISC. Known abbreviation, otherwise generated initials.';
                })
                ->where('sampleContext.applicant_name', 'Sample Applicant')
                ->missing('sampleContext.qr')
                ->missing('sampleContext.first_name');
        });
});

test('repeating field metadata uses the current surface column and sample-row contract', function (): void {
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();

    actingAsAdmissionSupportStaff($this, $registrar)
        ->get('/setup/report-templates/course_quota_qualifiers/create')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('master_data_catalog.datasets', fn ($datasets): bool => collect($datasets)->contains(
                fn ($dataset): bool => ($dataset['key'] ?? null) === 'qualifiers'
                    && ($dataset['field_id'] ?? null) === 'qualifiers'
                    && collect($dataset['columns'] ?? [])->pluck('key')->contains('applicant_name')
                    && ($dataset['example_row']['applicant_name'] ?? null) === 'Amara Santos',
            ))
        );
});

test('explicit empty field selection differs from legacy unrestricted selection', function (): void {
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $contract = app(ValidateDocumentExecutionContract::class);

    $contract->validate($guidance, 'custom_document', 'student', [], null, '<p>{{applicant_name}}</p>');

    expect(fn () => $contract->validate(
        $guidance,
        'custom_document',
        'student',
        [],
        null,
        '<p>{{applicant_name}}</p>',
        true,
    ))->toThrow(ValidationException::class);
});

test('new templates persist explicit empty field selection and reject unselected references', function (): void {
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $route = route('setup.document-templates.store', ['surface' => 'custom_document']);

    actingAsAdmissionSupportStaff($this, $guidance)
        ->postJson($route, [
            'name' => 'Explicit Empty Field Filter',
            'mode' => 'html',
            'content' => '<p>{{applicant_name}}</p>',
            'selected_leaves' => [],
            'field_selection_explicit' => true,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('selected_leaves');

    $response = actingAsAdmissionSupportStaff($this, $guidance)
        ->postJson($route, [
            'name' => 'Static Office Notice',
            'mode' => 'html',
            'content' => '<p>Office notice</p>',
            'selected_leaves' => [],
            'field_selection_explicit' => true,
        ])
        ->assertCreated();

    $template = ReportTemplate::query()->findOrFail($response->json('id'));

    expect($template->selected_leaves)->toBe([])
        ->and($template->field_selection_explicit)->toBeTrue();
});

test('fixed-surface requirements come from the shipped builder bindings', function (): void {
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();

    actingAsAdmissionSupportStaff($this, $registrar)
        ->get('/setup/report-templates/admission_slip/create')
        ->assertOk()
        ->assertInertia(function ($page): void {
            $page->component('Setup/ReportTemplates/Create')
                ->where('field_policy.field_policy_version', 2)
                ->where('field_policy.mandatory_leaves', fn ($leaves): bool => collect($leaves)->contains('program_code')
                    && collect($leaves)->contains('applicant_locator_qr'))
                ->where('field_policy.default_selected_leaves', fn ($leaves): bool => collect($leaves)->contains('program_code')
                    && collect($leaves)->contains('applicant_locator_qr'))
                ->where('master_data_catalog.branches', function ($branches): bool {
                    $fields = collect($branches)->flatMap(
                        static fn ($branch) => collect(data_get($branch, 'leaves', [])),
                    );
                    $locatorQr = $fields->firstWhere('id', 'applicant_locator_qr');

                    return data_get($locatorQr, 'kind') === 'image'
                        && str_contains(strtolower((string) data_get($locatorQr, 'label')), 'applicant');
                });
        });
});

test('v2 fixed-surface saves require the shipped blueprint field set', function (): void {
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $surface = DocumentSurfaceRegistry::resolve('admission_slip');
    $blueprint = $surface->defaultBlueprint('a4', 'portrait');
    $defaultSelectedLeaves = [];

    actingAsAdmissionSupportStaff($this, $registrar)
        ->get('/setup/report-templates/admission_slip/create')
        ->assertOk()
        ->assertInertia(function ($page) use (&$defaultSelectedLeaves): void {
            $page->where('field_policy.field_policy_version', 2)
                ->where('field_policy.default_selected_leaves', function ($leaves) use (&$defaultSelectedLeaves): bool {
                    $defaultSelectedLeaves = collect($leaves)->all();

                    return in_array('program_code', $defaultSelectedLeaves, true)
                        && in_array('applicant_locator_qr', $defaultSelectedLeaves, true);
                });
        });

    $payload = [
        'name' => 'Admission Slip Builder Contract',
        'mode' => 'html',
        'builder_json' => $blueprint,
        'selected_leaves' => array_values(array_filter(
            $defaultSelectedLeaves,
            static fn (string $leaf): bool => $leaf !== 'program_code',
        )),
        'field_selection_explicit' => true,
        'field_policy_version' => 2,
        'grain' => 'student',
    ];

    actingAsAdmissionSupportStaff($this, $registrar)
        ->postJson(route('setup.report-templates.store', ['surface' => 'admission_slip']), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('selected_leaves');

    $payload['selected_leaves'] = $defaultSelectedLeaves;

    actingAsAdmissionSupportStaff($this, $registrar)
        ->postJson(route('setup.report-templates.store', ['surface' => 'admission_slip']), $payload)
        ->assertCreated();
});

test('staff voucher access requires institution-scoped HR capability', function (): void {
    $admin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $admin->syncRoles([]);
    $admin->syncPermissions([CapabilityCatalog::EXECUTIVE_DASHBOARD_VIEW]);
    $authorizer = app(CapabilityAuthorizer::class);

    expect(DocumentSurfaceRegistry::canViewSurface($authorizer, $admin, 'staff_voucher_slip'))
        ->toBeFalse()
        ->and(DocumentSurfaceRegistry::canAuthorSurface($authorizer, $admin, 'staff_voucher_slip'))
        ->toBeFalse();

    $admin->syncPermissions([CapabilityCatalog::HR_STAFF_MANAGE]);

    expect(DocumentSurfaceRegistry::canViewSurface($authorizer, $admin, 'staff_voucher_slip'))
        ->toBeTrue()
        ->and(DocumentSurfaceRegistry::canAuthorSurface($authorizer, $admin, 'staff_voucher_slip'))
        ->toBeTrue();
});

test('program document output contains only the actor assigned programs', function (): void {
    $programHead = User::query()->where('email', 'program.head.bsit@nexiam.test')->firstOrFail();
    $scope = $programHead->actorScope();
    $assignedProgramCodes = $scope->programCodes;
    $unassignedProgram = Program::query()
        ->active()
        ->where('institution_id', $scope->institutionId)
        ->whereNotIn('code', $assignedProgramCodes)
        ->orderBy('code')
        ->firstOrFail();
    $cycle = AcademicCycle::active();
    expect($assignedProgramCodes)->not->toBeEmpty()
        ->and($cycle)->not->toBeNull();

    Storage::fake('local');
    $renderedHtml = '';
    $renderer = Mockery::mock(PrintRenderer::class);
    $renderer->shouldReceive('render')
        ->once()
        ->withArgs(function (string $html, array $options) use (&$renderedHtml): bool {
            $renderedHtml = $html;

            return true;
        })
        ->andReturn('%PDF-program-scope-test');
    $this->app->instance(PrintRenderer::class, $renderer);

    $this->actingAs($programHead)
        ->postJson(route('document-printing.render'), [
            'surface_key' => 'college_program_quota_summary',
            'grain' => 'cycle_program',
            'cycle_id' => $cycle->id,
        ])
        ->assertOk()
        ->assertJsonPath('status', 'ready');

    expect($renderedHtml)
        ->toContain($assignedProgramCodes[0])
        ->not->toContain($unassignedProgram->code)
        ->not->toContain($unassignedProgram->name);
});

test('v2 document surfaces resolve every shipped blueprint binding', function (): void {
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $admin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $programHead = User::query()->where('email', 'program.head.bsit@nexiam.test')->firstOrFail();
    $actorsByOffice = [
        'registrar' => $registrar,
        'guidance' => $guidance,
        'admin' => $admin,
        'program' => $programHead,
    ];
    $fieldPolicy = app(DocumentFieldPolicy::class);
    $fieldCatalog = app(SurfaceDocumentFieldCatalog::class);
    $unresolvedBySurface = [];

    foreach (DocumentSurfaceRegistry::systemDefinitions() as $surfaceKey => $definition) {
        $surface = DocumentSurfaceRegistry::resolve($surfaceKey);
        $actor = $actorsByOffice[$definition['office']];
        $grain = $fieldPolicy->defaultGrainForSurface($actor, $surfaceKey);
        $catalog = $fieldCatalog->forSurface(
            $actor,
            $surface,
            $grain,
            [],
            [],
        );

        $unresolvedBySurface[$surfaceKey] = [
            'actor_office' => $actor->actorScope()->office,
            'grain' => $grain,
            'allowed_leaves' => $catalog['allowed_leaves'],
            'references' => $catalog['unresolved_mandatory_references'],
        ];
    }

    $failedSurfaces = array_filter(
        $unresolvedBySurface,
        static fn (array $details): bool => $details['references'] !== [],
    );
    expect($failedSurfaces)->toBe([]);
});

test('v2 Word templates validate their actual macros without requiring the builder default layout', function (): void {
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $contract = app(ValidateDocumentExecutionContract::class);
    $selectedLeaves = ['applicant_name', 'program_code', 'applicant_locator_qr'];
    $documentText = '{{applicant_name}} {{program_code}} {{applicant_locator_qr}}';

    $contract->validate(
        $registrar,
        'admission_slip',
        'student',
        $selectedLeaves,
        null,
        $documentText,
        true,
        2,
        false,
    );

    expect(fn () => $contract->validate(
        $registrar,
        'admission_slip',
        'student',
        ['applicant_name', 'applicant_locator_qr'],
        null,
        $documentText,
        true,
        2,
        false,
    ))->toThrow(ValidationException::class);
});

test('custom documents keep an empty mandatory set and retain authorized repeater columns', function (): void {
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $surface = DocumentSurfaceRegistry::resolve('custom_document');
    $catalog = app(SurfaceDocumentFieldCatalog::class)
        ->forSurface($registrar, $surface, 'student', [], $surface->sampleContext());
    $qualifiers = collect($catalog['datasets'])->firstWhere('key', 'qualifiers');
    $rosterDatasets = collect($catalog['datasets'])->where('field_id', 'qualifiers_or_clearance_roster');
    $columnLabels = collect($qualifiers['columns'] ?? [])->pluck('label', 'key');

    expect($catalog['mandatory_leaves'])
        ->toBe([])
        ->and($rosterDatasets)
        ->toHaveCount(1)
        ->and($columnLabels->all())
        ->toMatchArray([
            'row_no' => 'Row No',
            'reference_code' => 'Application No.',
            'applicant_name' => 'Applicant Name',
            'gwa' => 'GWA',
        ])
        ->and($qualifiers['example_row'] ?? null)
        ->toMatchArray([
            'reference_code' => 'SAMPLE-001',
            'applicant_name' => 'Sample Applicant A',
        ])
        ->and($qualifiers['key'] ?? null)
        ->toBe('qualifiers')
        ->and($qualifiers['field_id'] ?? null)
        ->toBe('qualifiers_or_clearance_roster')
        ->and(collect($qualifiers['columns'] ?? [])->pluck('key'))
        ->toContain('applicant_name');
    $builder = [
        'components' => [[
            'type' => 'data_table',
            'props' => [
                'repeat_key' => $qualifiers['key'],
                'columns' => array_map(
                    static fn (array $column): array => [
                        'key' => $column['key'],
                        'label' => $column['label'],
                    ],
                    $qualifiers['columns'],
                ),
            ],
        ]],
    ];
    $references = app(DocumentBlueprintCompiler::class)
        ->usedBindings($builder);
    $contract = app(ValidateDocumentExecutionContract::class);
    $selected = ['qualifiers_or_clearance_roster'];

    $contract->validate($registrar, 'custom_document', 'student', $selected, $builder, null, true, 2, false);

    expect($references)->toContain('qualifiers.applicant_name')
        ->and(fn () => $contract->validate($registrar, 'custom_document', 'student', [], $builder, null, true, 2, false))
        ->toThrow(ValidationException::class);
});

test('DOCX preview reports converter unavailability instead of text-only layout success', function (): void {
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $word = new PhpWord;
    $word->addSection()->addText('Static office notice.');
    $temporarySource = tempnam(sys_get_temp_dir(), 'preview_docx_').'.docx';
    $word->save($temporarySource, 'Word2007');
    $documentBytes = file_get_contents($temporarySource);
    unlink($temporarySource);
    expect($documentBytes)->toBeString();

    Storage::fake('local');
    $path = 'report-templates/custom_document/converter-unavailable.docx';
    Storage::disk('local')->put($path, $documentBytes);
    $template = ReportTemplate::query()->create([
        'surface_key' => 'custom_document',
        'office' => 'registrar',
        'institution_id' => $registrar->actorScope()->institutionId,
        'name' => 'Converter unavailable preview',
        'mode' => 'docx',
        'source_kind' => 'docx',
        'document_path' => $path,
        'document_extension' => 'docx',
        'document_checksum' => hash('sha256', $documentBytes),
        'selected_leaves' => [],
        'field_selection_explicit' => true,
        'field_policy_version' => 2,
        'grain' => 'student',
        'is_active' => false,
    ]);
    $converter = Mockery::mock(LibreOfficeConverter::class);
    $converter->shouldReceive('isAvailable')->once()->andReturnFalse();
    $converter->shouldNotReceive('convertToPdf');
    $this->app->instance(LibreOfficeConverter::class, $converter);

    actingAsAdmissionSupportStaff($this, $registrar)
        ->postJson(route('setup.document-templates.preview', [
            'surface' => 'custom_document',
        ]), [
            'mode' => 'docx',
            'template_id' => $template->id,
            'selected_leaves' => '[]',
            'field_selection_explicit' => true,
            'field_policy_version' => 2,
            'grain' => 'student',
        ])
        ->assertServiceUnavailable()
        ->assertJsonPath('error', 'conversion_unavailable')
        ->assertJsonPath(
            'message',
            'Preview unavailable: document converter unavailable. Retry later or preserve the draft; no layout preview was generated.',
        )
        ->assertJsonMissingPath('pdf_base64')
        ->assertJsonMissingPath('html');

    expect(Storage::disk('local')->exists($path))->toBeTrue();
});

test('custom preview preserves explicit empty selection and rejects unselected bindings', function (): void {
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();

    actingAsAdmissionSupportStaff($this, $registrar)
        ->postJson(route('setup.document-templates.preview', [
            'surface' => 'custom_document',
        ]), [
            'mode' => 'html',
            'content' => '<p>{{applicant_name}}</p>',
            'selected_leaves' => '[]',
            'field_selection_explicit' => true,
            'field_policy_version' => 2,
            'grain' => 'student',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('selected_leaves');
});

test('custom HTML preview uses the rendered page count for page labels', function (): void {
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $surface = DocumentSurfaceRegistry::resolve('custom_document');
    $builder = $surface->defaultBlueprint();
    $builder['branding_layout_version'] = 1;
    $builder['components'][1]['props']['text'] = implode("\n\n", array_fill(
        0,
        220,
        'This synthetic preview paragraph checks that page labels use the rendered document count.',
    ));

    $response = actingAsAdmissionSupportStaff($this, $registrar)
        ->postJson(route('setup.document-templates.preview', [
            'surface' => 'custom_document',
        ]), [
            'mode' => 'html',
            'builder_json' => $builder,
            'selected_leaves' => ['institution_name', 'prepared_by_name', 'generated_at', 'page_i', 'page_all'],
            'field_selection_explicit' => true,
            'field_policy_version' => 2,
            'grain' => 'student',
        ])
        ->assertOk();

    $pdfBytes = base64_decode((string) $response->json('pdf_base64'), true);
    expect($pdfBytes)->toBeString()->toStartWith('%PDF-');
    $path = tempnam(sys_get_temp_dir(), 'custom-preview-pages-');
    if ($path === false) {
        throw new RuntimeException('Unable to create custom preview page-count file.');
    }

    try {
        file_put_contents($path, $pdfBytes);
        $text = shell_exec('pdftotext '.escapeshellarg($path).' - 2>/dev/null') ?? '';
    } finally {
        @unlink($path);
    }

    $pages = array_values(array_filter(explode("\f", $text), static fn (string $page): bool => trim($page) !== ''));
    $pageCount = count($pages);
    $paragraph = 'This synthetic preview paragraph checks that page labels use the rendered document count.';
    $normalizedText = preg_replace('/\s+/', ' ', $text) ?? $text;

    expect($pageCount)->toBeGreaterThanOrEqual(3)
        ->and($text)->toMatch('/Page\s+\d+\s+of\s+'.$pageCount.'/')
        ->not->toContain('Page 1 of 2');
    expect(substr_count($normalizedText, $paragraph))->toBe(220);
});
test('custom document catalog preserves workflow branches and exposes distinct Release Day facts', function (): void {
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $surface = DocumentSurfaceRegistry::resolve('custom_document');
    $catalog = app(SurfaceDocumentFieldCatalog::class)
        ->forSurface($guidance, $surface, 'student', [], $surface->sampleContext());
    $branches = collect($catalog['branches']);
    $branchIds = $branches->pluck('id');
    $guidanceBranch = $branches->firstWhere('id', 'guidance_consultation');
    $leaves = $branches->flatMap(static fn (array $branch): array => $branch['leaves'] ?? [])
        ->keyBy('id');
    $releaseFields = [
        'release_session_code',
        'release_date',
        'release_time_window',
        'release_room_name',
        'release_appointment_status',
        'result_readiness_status',
        'result_issued_status',
        'result_issued_at',
        'consultation_or_placement_roster',
    ];
    $roster = collect($catalog['datasets'])
        ->firstWhere('key', 'consultation_or_placement_roster');

    expect($branches->count())->toBeGreaterThan(1)
        ->and($branchIds)->toContain('institution_metadata', 'applicant_profile', 'guidance_consultation')
        ->and($guidanceBranch['label'] ?? null)->toBe('Release of Results & Guidance Advising')
        ->and(collect($releaseFields)->every(static function (string $id) use ($leaves): bool {
            $leaf = $leaves->get($id);

            return is_array($leaf)
                && filled($leaf['description'] ?? null)
                && (($leaf['kind'] ?? null) === 'repeater' || filled($leaf['example'] ?? null));
        }))->toBeTrue()
        ->and(collect($roster['columns'] ?? [])->pluck('key'))
        ->toContain('reference_code', 'applicant_name', 'appointment_status', 'consultation_decision', 'result_issued_status');
});

test('session roster printing enforces published session state guard and supports consultation session kind', function (): void {
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $attempt = submitSyntheticApplicant('consultation-roster-'.Str::uuid().'@example.test', 'Roster Applicant')['attempt'];
    $attempt->forceFill(['status' => AdmissionAttempt::STATUS_ACCEPTED])->save();
    $cycleId = $attempt->academic_cycle_id;
    $room = Room::query()->where('code', 'RM-101')->firstOrFail();
    $consultation = ConsultationSession::query()->create([
        'academic_cycle_id' => $cycleId,
        'room_id' => $room->id,
        'code' => 'RD-'.Str::upper(Str::random(8)),
        'status' => ConsultationSession::STATUS_DRAFT,
        'booking_mode' => ConsultationSession::BOOKING_STAFF_ONLY,
        'scheduled_at' => now()->addDay(),
        'version' => 1,
    ]);
    $payload = [
        'surface_key' => 'session_attendance_sheet',
        'grain' => 'session',
        'session_kind' => 'consultation',
        'session_id' => $consultation->id,
    ];

    actingAsAdmissionSupportStaff($this, $guidance)
        ->postJson(route('document-printing.preflight'), $payload)
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Publish the Release Day session schedule before printing official session rosters.');

    ConsultationAssignment::query()->create([
        'consultation_session_id' => $consultation->id,
        'admission_attempt_id' => $attempt->id,
        'status' => ConsultationAssignment::STATUS_ASSIGNED,
        'source' => ConsultationAssignment::SOURCE_STAFF_ASSIGNED,
    ]);
    $consultation->update(['status' => ConsultationSession::STATUS_PUBLISHED, 'published_at' => now()]);
    $template = ReportTemplate::query()
        ->where('surface_key', 'session_attendance_sheet')
        ->firstOrFail();
    $html = '<h1>{{session_code}}</h1><table><tbody><tr><td>{{session_examinees.applicant_name}}</td></tr></tbody></table>';
    $template->update([
        'mode' => ReportTemplate::MODE_HTML,
        'source_kind' => ReportTemplate::SOURCE_HTML,
        'content' => $html,
        'compiled_html' => $html,
        'document_path' => null,
        'document_checksum' => null,
        'document_extension' => null,
    ]);

    $renderedHtml = '';
    $renderer = Mockery::mock(PrintRenderer::class);
    $renderer->shouldReceive('render')
        ->once()
        ->withArgs(function (string $html, array $options) use (&$renderedHtml): bool {
            $renderedHtml = $html;

            return true;
        })
        ->andReturn('%PDF-consultation-roster-test');
    $this->app->instance(PrintRenderer::class, $renderer);

    actingAsAdmissionSupportStaff($this, $guidance)
        ->postJson(route('document-printing.render'), [
            ...$payload,
            'template_id' => $template->id,
        ])
        ->assertOk();

    expect($renderedHtml)
        ->toContain($consultation->code)
        ->toContain((string) $attempt->identity->first_name);

    $exam = ExamSession::factory()->create([
        'academic_cycle_id' => $cycleId,
        'room_id' => $room->id,
        'status' => ExamSession::STATUS_DRAFT,
    ]);

    actingAsAdmissionSupportStaff($this, $guidance)
        ->postJson(route('document-printing.preflight'), [
            'surface_key' => 'session_attendance_sheet',
            'grain' => 'session',
            'session_kind' => 'exam',
            'session_id' => $exam->id,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Publish the exam session schedule before printing official session rosters.');
});

test('empty exam attendance roster prints are blocked with an explicit no-examinees message', function (): void {
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $room = Room::query()->where('code', 'RM-101')->firstOrFail();
    $sessions = collect(['EMPTY-ROSTER-A', 'EMPTY-ROSTER-B'])->map(
        fn (string $code): ExamSession => ExamSession::factory()->create([
            'academic_cycle_id' => $cycle->id,
            'room_id' => $room->id,
            'code' => $code,
            'status' => ExamSession::STATUS_PUBLISHED,
            'published_at' => now(),
        ]),
    );
    $payload = [
        'surface_key' => 'session_attendance_sheet',
        'grain' => 'session',
        'session_kind' => 'exam',
        'session_ids' => $sessions->pluck('id')->map(static fn ($id): int => (int) $id)->all(),
    ];
    $emptyMessage = 'No examinees are assigned to these exam sessions: EMPTY-ROSTER-A, EMPTY-ROSTER-B. Remove them from the selection or assign examinees before printing attendance rosters.';
    $printJobsBefore = PrintJob::query()->count();

    actingAsAdmissionSupportStaff($this, $guidance)
        ->postJson(route('document-printing.preflight'), $payload)
        ->assertOk()
        ->assertJsonPath('count', 0)
        ->assertJsonPath('empty_message', $emptyMessage);

    $renderer = Mockery::mock(PrintRenderer::class);
    $renderer->shouldNotReceive('render');
    $this->app->instance(PrintRenderer::class, $renderer);

    actingAsAdmissionSupportStaff($this, $guidance)
        ->postJson(route('document-printing.render'), $payload)
        ->assertUnprocessable()
        ->assertJsonPath('message', $emptyMessage);

    expect(PrintJob::query()->count())->toBe($printJobsBefore);
});

test('simple-capacity attendance roster rows do not invent seat labels', function (): void {
    $attempt = submitSyntheticApplicant('simple-capacity-attendance-'.Str::uuid().'@example.test', 'Simple Capacity Applicant')['attempt'];
    $attempt->forceFill(['status' => AdmissionAttempt::STATUS_ACCEPTED])->save();
    $room = Room::query()->where('code', 'RM-101')->firstOrFail();
    $session = ExamSession::factory()->create([
        'academic_cycle_id' => $attempt->academic_cycle_id,
        'room_id' => $room->id,
        'code' => 'SIMPLE-ATTENDANCE-'.Str::upper(Str::random(6)),
        'seating_mode' => ExamSession::SEATING_MODE_SIMPLE_CAPACITY,
    ]);
    ExamAssignment::factory()->create([
        'exam_session_id' => $session->id,
        'admission_attempt_id' => $attempt->id,
    ]);

    $data = app(ExamSessionAttendanceDataQuery::class)->handle([
        'academic_cycle_id' => $session->academic_cycle_id,
        'session_id' => $session->id,
    ]);

    expect($data['examinees'])->toHaveCount(1)
        ->and($data['examinees'][0]['seat_label'])->toBeNull()
        ->and($data['examinees'][0]['seat_number'])->toBeNull();
});

test('simple-capacity attendance rendering overrides synthetic session seat labels', function (): void {
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $attempt = submitSyntheticApplicant('simple-capacity-print-'.Str::uuid().'@example.test', 'Simple Capacity Print Applicant')['attempt'];
    $attempt->forceFill(['status' => AdmissionAttempt::STATUS_ACCEPTED])->save();
    $room = Room::query()->where('code', 'RM-101')->firstOrFail();
    $session = ExamSession::factory()->create([
        'academic_cycle_id' => $attempt->academic_cycle_id,
        'room_id' => $room->id,
        'code' => 'SIMPLE-PRINT-'.Str::upper(Str::random(6)),
        'status' => ExamSession::STATUS_PUBLISHED,
        'published_at' => now(),
        'seating_mode' => ExamSession::SEATING_MODE_SIMPLE_CAPACITY,
    ]);
    ExamAssignment::factory()->create([
        'exam_session_id' => $session->id,
        'admission_attempt_id' => $attempt->id,
    ]);

    $html = '<table><tbody><tr><td>{{examinees.reference_code}}</td><td>{{examinees.seat_label}}</td><td>{{examinees.seat_number}}</td></tr></tbody></table>';
    $template = ReportTemplate::query()->create([
        'surface_key' => 'session_attendance_sheet',
        'name' => 'Simple Capacity Attendance Render '.$session->code,
        'mode' => ReportTemplate::MODE_HTML,
        'source_kind' => ReportTemplate::SOURCE_HTML,
        'grain' => 'session',
        'paper_size' => 'letter',
        'orientation' => 'landscape',
        'content' => $html,
        'compiled_html' => $html,
        'is_active' => true,
    ]);
    $renderedHtml = '';
    $renderer = Mockery::mock(PrintRenderer::class);
    $renderer->shouldReceive('render')
        ->once()
        ->withArgs(function (string $html, array $options) use (&$renderedHtml): bool {
            $renderedHtml = $html;

            return true;
        })
        ->andReturn('%PDF-simple-capacity-seat-test');
    $this->app->instance(PrintRenderer::class, $renderer);

    actingAsAdmissionSupportStaff($this, $guidance)
        ->postJson(route('document-printing.render'), [
            'template_id' => $template->id,
            'surface_key' => 'session_attendance_sheet',
            'grain' => 'session',
            'session_kind' => 'exam',
            'session_id' => $session->id,
        ])
        ->assertOk()
        ->assertJsonPath('status', 'ready');

    expect($renderedHtml)
        ->toContain($attempt->reference_code)
        ->toContain('<td></td><td></td>')
        ->not->toContain('Seat 1')
        ->not->toContain('{{');
});
