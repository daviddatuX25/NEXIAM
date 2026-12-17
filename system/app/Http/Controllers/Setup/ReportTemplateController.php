<?php

namespace App\Http\Controllers\Setup;

use App\Authorization\CapabilityAuthorizer;
use App\DocumentTemplate\BaselineInventoryCatalog;
use App\DocumentTemplate\Contracts\DocumentSurfaceInterface;
use App\DocumentTemplate\DocumentFieldPolicy;
use App\DocumentTemplate\DocumentSurfaceRegistry;
use App\DocumentTemplate\MasterDataFieldCatalog;
use App\DocumentTemplate\MountSlotRegistry;
use App\DocumentTemplate\OfficeDocumentPackCatalog;
use App\DocumentTemplate\Rendering\ComponentRendererRegistry;
use App\DocumentTemplate\Rendering\DocumentBlueprintCompiler;
use App\DocumentTemplate\Rendering\DocxTemplateFiller;
use App\DocumentTemplate\Rendering\LibreOfficeConverter;
use App\DocumentTemplate\Rendering\ReportHtmlContextFiller;
use App\DocumentTemplate\Services\DocumentThumbnailService;
use App\DocumentTemplate\Services\ReportTemplateImageAssetService;
use App\DocumentTemplate\Services\SurfaceDocumentFieldCatalog;
use App\DocumentTemplate\Services\ValidateDocumentExecutionContract;
use App\DocumentTemplate\Support\DocxTextExtractor;
use App\DocumentTemplate\Validation\DocumentTemplateAnalyzer;
use App\Foundation\Actions\RecordAuditEvent;
use App\Http\Controllers\Controller;
use App\Jobs\Reports\RenderReportTemplateThumbnailJob;
use App\Models\Foundation\Institution;
use App\Models\Reports\ReportTemplate;
use App\Models\User;
use App\Reports\Services\IcatApplicationFormContext;
use App\Reports\Services\IcatApplicationFormDownloadFilename;
use App\Printing\PrintRenderer;
use App\ResultSheet\Builder\ResultSheetBuilderSchema;
use App\ResultSheet\Rendering\ResultSheetCssService;
use App\ResultSheet\Support\TemplateShortValue;
use App\Support\Http\MediaStreamResponder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class ReportTemplateController extends Controller
{
    public function downloadBaseline(Request $request, string $baseline): SymfonyResponse
    {
        abort_unless($request->user() !== null, 401);

        return BaselineInventoryCatalog::streamDownload($baseline);
    }

    public function downloadSource(
        Request $request,
        CapabilityAuthorizer $authorizer,
        string $surface,
        ReportTemplate $reportTemplate
    ): SymfonyResponse {
        $this->assertTemplateSurface($reportTemplate, $surface);
        $user = $this->authorizeSurface($authorizer, $request->user(), $surface);
        $this->assertTemplateOffice($reportTemplate, $user);

        abort_unless(
            $reportTemplate->mode === 'docx' && $reportTemplate->document_path !== null,
            404,
            'No DOCX document is associated with this template.'
        );

        $fullPath = Storage::disk('local')->path($reportTemplate->document_path);
        abort_unless(is_file($fullPath), 404, 'The stored document file could not be found.');

        $safeName = Str::slug($reportTemplate->name) ?: 'template';
        $filename = "{$safeName}_{$reportTemplate->id}.docx";

        return response()->download($fullPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ]);
    }

    public function index(Request $request, CapabilityAuthorizer $authorizer): Response
    {
        $user = $request->user();
        $offices = [];
        $availableSurfaces = [];
        $flatVariants = [];
        $thumbnailService = app(DocumentThumbnailService::class);
        foreach (DocumentSurfaceRegistry::systemDefinitions() as $surfaceKey => $definition) {
            if (! DocumentSurfaceRegistry::canAuthorSurface($authorizer, $user, $surfaceKey)) {
                continue;
            }

            $surface = DocumentSurfaceRegistry::resolve($surfaceKey);
            if ($surface === null) {
                continue;
            }

            if (true) {
                $officeKey = $definition['office'];
                $offices[$officeKey] ??= [
                    'office' => $officeKey,
                    'office_label' => $definition['office_label'],
                    'surfaces' => [],
                ];
                $activeModel = ReportTemplate::query()
                    ->where('surface_key', $surfaceKey)
                    ->where('is_active', true)
                    ->first();
                $activeTemplate = $activeModel === null ? null : [
                    'id' => $activeModel->id,
                    'name' => $activeModel->name,
                    'mode' => $activeModel->mode,
                    'paper_size' => $activeModel->paper_size,
                    'orientation' => $activeModel->orientation,
                    'builder_json' => $activeModel->builder_json,
                    'updated_at' => $activeModel->updated_at,
                    'thumbnail_url' => route('setup.report-templates.thumbnail', [
                        'surface' => $surfaceKey,
                        'reportTemplate' => $activeModel->id,
                    ]).'?v='.$thumbnailService->fingerprint($activeModel->sourceChecksum()),
                ];
                $offices[$officeKey]['surfaces'][] = [
                    'surface_key' => $surfaceKey,
                    'title' => $surface->title(),
                    'office' => $officeKey,
                    'office_label' => $definition['office_label'],
                    'layout_paradigm' => $surface->layoutParadigm()->value,
                    'templates_count' => ReportTemplate::query()->where('surface_key', $surfaceKey)->count(),
                    'active_template' => $activeTemplate,
                ];
            }
            $packMeta = method_exists(OfficeDocumentPackCatalog::class, 'forSurface')
                ? OfficeDocumentPackCatalog::forSurface($surfaceKey)
                : [];
            $defaultGrain = $packMeta['grain'] ?? (in_array($surfaceKey, ['admission_slip', 'clearance_slip', 'registrar.admission_slip', 'registrar.clearance_slip'], true) ? 'student' : 'cycle_program');
            $defaultGrainLabel = $packMeta['grain_label'] ?? MountSlotRegistry::grainLabel($defaultGrain);
            $defaultPurpose = $packMeta['purpose'] ?? (in_array($surfaceKey, ['admission_slip', 'clearance_slip'], true) ? 'admissions' : 'analytics');
            $defaultMountedSlots = $packMeta['default_mounted_slots'] ?? ['analytics_reports_hub'];
            $packTitle = $packMeta['title'] ?? $surface->title();
            $availableSurfaces[] = [
                'surface_key' => $surfaceKey,
                'title' => $surface->title(),
                'office' => $definition['office'],
                'office_label' => $definition['office_label'],
                'layout_paradigm' => $surface->layoutParadigm()->value,
                'grain' => $defaultGrain,
                'grain_label' => $defaultGrainLabel,
                'purpose' => $defaultPurpose,
                'pack_title' => $packTitle,
                'create_variant_url' => route('setup.report-templates.create', ['surface' => $surfaceKey]),
            ];

            $surfaceTemplates = ReportTemplate::query()
                ->where('surface_key', $surfaceKey)
                ->orderByDesc('is_active')
                ->orderBy('name')
                ->get();

            foreach ($surfaceTemplates as $tpl) {
                $grain = is_string($tpl->grain ?? null) && $tpl->grain !== '' ? $tpl->grain : $defaultGrain;
                $grainLabel = $grain === $defaultGrain ? $defaultGrainLabel : MountSlotRegistry::grainLabel($grain);
                $mountedSlots = is_array($tpl->mounted_slots)
                    ? array_values($tpl->mounted_slots)
                    : $defaultMountedSlots;

                $flatVariants[] = [
                    'id' => $tpl->id,
                    'name' => $tpl->name,
                    'surface_key' => $surfaceKey,
                    'surface_title' => $surface->title(),
                    'office' => $definition['office'],
                    'office_label' => $definition['office_label'],
                    'mode' => $tpl->mode,
                    'paper_size' => $tpl->paper_size,
                    'orientation' => $tpl->orientation,
                    'is_active' => (bool) $tpl->is_active,
                    'grain' => $grain,
                    'grain_label' => $grainLabel,
                    'purpose' => $defaultPurpose,
                    'custom_group' => $tpl->custom_group,
                    'mounted_slots' => $mountedSlots,
                    'pack_title' => $packTitle,
                    'thumbnail_url' => route('setup.report-templates.thumbnail', [
                        'surface' => $surfaceKey,
                        'reportTemplate' => $tpl->id,
                    ]).'?v='.$thumbnailService->fingerprint($tpl->sourceChecksum()),
                    'edit_url' => route('setup.report-templates.edit', [
                        'surface' => $surfaceKey,
                        'reportTemplate' => $tpl->id,
                    ]),
                    'activate_url' => route('setup.report-templates.activate', [
                        'surface' => $surfaceKey,
                        'reportTemplate' => $tpl->id,
                    ]),
                    'deactivate_url' => route('setup.report-templates.deactivate', [
                        'surface' => $surfaceKey,
                        'reportTemplate' => $tpl->id,
                    ]),
                    'delete_url' => route('setup.report-templates.destroy', [
                        'surface' => $surfaceKey,
                        'reportTemplate' => $tpl->id,
                    ]),
                    'create_variant_url' => route('setup.report-templates.create', [
                        'surface' => $surfaceKey,
                    ]),
                    'download_source_url' => $tpl->mode === 'docx' && $tpl->document_path !== null
                        ? route('setup.report-templates.download-source', [
                            'surface' => $surfaceKey,
                            'reportTemplate' => $tpl->id,
                        ])
                        : null,
                ];
            }
        }

        $office = $user?->actorScope()->office;
        $customDocuments = ReportTemplate::query()
            ->where('surface_key', 'custom_document')
            ->where(function ($query) use ($office): void {
                $query->where('office', $office)->orWhereNull('office');
            })
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get()
            ->map(function (ReportTemplate $template) use ($thumbnailService, $office): array {
                $surface = DocumentSurfaceRegistry::resolve('custom_document');
                $officeLabel = match ($office) {
                    'admin' => 'Admin Office',
                    'registrar' => 'Registrar Office',
                    'guidance' => 'Guidance Office',
                    default => 'Office',
                };

                return [
                    'id' => $template->id,
                    'name' => $template->name,
                    'surface_key' => 'custom_document',
                    'surface_title' => $surface?->title() ?? 'Custom Office Document',
                    'office' => $template->office ?? $office,
                    'office_label' => $officeLabel,
                    'mode' => $template->mode,
                    'source_kind' => $template->source_kind,
                    'paper_size' => $template->paper_size,
                    'orientation' => $template->orientation,
                    'grain' => $template->grain,
                    'selected_leaves' => $template->selected_leaves ?? [],
                    'mounted_slots' => $template->mounted_slots ?? [],
                    'custom_group' => $template->custom_group,
                    'is_active' => (bool) $template->is_active,
                    'version' => $template->lock_version,
                    'updated_at' => $template->updated_at,
                    'thumbnail_url' => route('setup.report-templates.thumbnail', ['surface' => 'custom_document', 'reportTemplate' => $template->id]).'?v='.$thumbnailService->fingerprint($template->sourceChecksum()),
                    'docx_original_filename' => null,
                    'download_source_url' => $template->mode === 'docx' && $template->document_path !== null
                        ? route('setup.report-templates.download-source', ['surface' => 'custom_document', 'reportTemplate' => $template->id])
                        : null,
                    'edit_url' => route('setup.report-templates.edit', ['surface' => 'custom_document', 'reportTemplate' => $template->id]),
                    'activate_url' => route('setup.report-templates.activate', ['surface' => 'custom_document', 'reportTemplate' => $template->id]),
                    'deactivate_url' => route('setup.report-templates.deactivate', ['surface' => 'custom_document', 'reportTemplate' => $template->id]),
                    'delete_url' => route('setup.report-templates.destroy', ['surface' => 'custom_document', 'reportTemplate' => $template->id]),
                ];
            })->all();

        return Inertia::render('Setup/ReportTemplates/Index', [
            'offices' => array_values($offices),
            'flat_variants' => $flatVariants,
            'available_surfaces' => $availableSurfaces,
            'can_create_custom_document' => DocumentSurfaceRegistry::canAuthorSurface($authorizer, $user, 'custom_document'),
            'custom_documents' => $customDocuments,
            'page_state' => 'ready',
            'baseline_inventory' => BaselineInventoryCatalog::all(),
            'office_packs' => OfficeDocumentPackCatalog::builtinDefinitions(),
        ]);
    }

    public function surface(Request $request, CapabilityAuthorizer $authorizer, string $surface): Response
    {
        abort_unless(DocumentSurfaceRegistry::has($surface), 404);
        $this->authorizeSurface($authorizer, $request->user(), $surface);
        $definition = DocumentSurfaceRegistry::definition($surface);
        $surfaceObject = DocumentSurfaceRegistry::resolve($surface);
        abort_if($surfaceObject === null || $definition === null, 404);

        $thumbnailService = app(DocumentThumbnailService::class);
        $templatesQuery = ReportTemplate::query()->where('surface_key', $surface);
        if ($surface === 'custom_document') {
            $office = $request->user()?->actorScope()->office;
            $templatesQuery->where(function ($query) use ($office): void {
                $query->where('office', $office)->orWhereNull('office');
            });
        }
        $templates = $templatesQuery
            ->orderByDesc('is_active')->orderBy('name')->get()
            ->map(fn (ReportTemplate $tpl): array => [
                ...$tpl->toArray(),
                'thumbnail_url' => route('setup.report-templates.thumbnail', [
                    'surface' => $surface,
                    'reportTemplate' => $tpl->id,
                ]).'?v='.$thumbnailService->fingerprint($tpl->sourceChecksum()),
            ]);

        return Inertia::render('Setup/ReportTemplates/Surface', [
            'surface' => $this->surfaceData($definition, $surfaceObject),
            'templates' => $templates,
            'page_state' => 'ready',
            'baseline_inventory' => BaselineInventoryCatalog::all(),
            'office_packs' => OfficeDocumentPackCatalog::packsForOffice($definition['office'] ?? null),
        ]);
    }

    public function create(
        Request $request,
        CapabilityAuthorizer $authorizer,
        DocumentFieldPolicy $policy,
        SurfaceDocumentFieldCatalog $surfaceFieldCatalog,
        string $surface,
        ReportTemplateImageAssetService $imageAssets,
    ): Response {
        $user = $this->authorizeSurface($authorizer, $request->user(), $surface);
        $definition = DocumentSurfaceRegistry::definition($surface);
        $surfaceObject = DocumentSurfaceRegistry::resolve($surface);
        abort_if($definition === null || $surfaceObject === null, 404);
        $activePack = $this->activePack($surface, $surfaceObject);
        $officeKey = $surface === 'custom_document'
            ? ($user->actorScope()->office ?? 'guidance')
            : $definition['office'];
        $defaultGrain = $surface === 'custom_document'
            ? $policy->defaultGrainForSurface($user, $surface)
            : ($activePack['grain'] ?? 'cycle_program');
        $allowedGrains = $policy->allowedGrainsForDesk($officeKey, $surface);
        $activePack['office_key'] = $officeKey;
        $activePack['office'] = $officeKey;
        $activePack['grain'] = $defaultGrain;
        $activePack['compatible_slots'] = MountSlotRegistry::forOffice($officeKey);

        if ($surface === 'custom_document') {
            $officeLabel = match ($officeKey) {
                'admin' => 'Admin Office',
                'registrar' => 'Registrar Office',
                default => 'Guidance Office',
            };
            $definition['office'] = $officeKey;
            $definition['office_label'] = $officeLabel;
            $activePack['office_label'] = $officeLabel;
            $activePack['default_mounted_slots'] = [];
        }

        $draft = $this->resolveCreateDraftState($request, $surface);
        if (is_array(data_get($draft, 'state.builder_json'))) {
            data_set($draft, 'state.builder_json', $imageAssets->materialize(
                $user,
                $surface,
                data_get($draft, 'state.builder_json'),
                $authorizer,
            ));
        }
        $draftFieldPolicyVersion = data_get($draft, 'state.field_policy_version');
        $fieldPolicyVersion = is_numeric($draftFieldPolicyVersion)
            ? (int) $draftFieldPolicyVersion
            : ($draft === null ? SurfaceDocumentFieldCatalog::VERSION : 1);
        abort_unless(in_array($fieldPolicyVersion, [1, SurfaceDocumentFieldCatalog::VERSION], true), 422);

        $policyAllowedLeaves = $policy->allowedFor(
            $user,
            $surface,
            $defaultGrain,
            $fieldPolicyVersion,
        );
        $placeholderCatalog = $this->placeholderCatalogFor(
            $surfaceObject,
            $policyAllowedLeaves,
            $policy,
            $fieldPolicyVersion,
        );
        $placeholderGroups = $this->placeholderGroups(
            $surfaceObject,
            $policyAllowedLeaves,
            $policy,
            $fieldPolicyVersion,
            $placeholderCatalog,
        );
        $sampleContext = $this->sampleContextFor(
            $surfaceObject,
            $policyAllowedLeaves,
            $policy,
            $fieldPolicyVersion,
        );

        if ($fieldPolicyVersion === SurfaceDocumentFieldCatalog::VERSION) {
            $masterDataCatalog = $surfaceFieldCatalog->forSurface(
                $user,
                $surfaceObject,
                $defaultGrain,
                $placeholderGroups,
                $sampleContext,
            );
            $allowedLeaves = $masterDataCatalog['allowed_leaves'];
            $defaultSelectedLeaves = $surface === 'custom_document'
                ? []
                : $masterDataCatalog['mandatory_leaves'];
        } else {
            $masterDataCatalog = $this->masterDataCatalogFor(
                $surfaceObject,
                $policyAllowedLeaves,
                $policy,
                $placeholderCatalog,
                $placeholderGroups,
                $sampleContext,
            );
            $allowedLeaves = $policyAllowedLeaves;
            $defaultSelectedLeaves = $surface === 'custom_document' || $request->boolean('blank')
                ? []
                : OfficeDocumentPackCatalog::defaultSelectedLeavesForSurface($surface);
        }

        $activePack['default_selected_leaves'] = $defaultSelectedLeaves;
        $downloadFilenameEditorProps = $this->downloadFilenameEditorProps($surface, $defaultGrain);

        return Inertia::render('Setup/ReportTemplates/Create', [
            'surface' => $this->surfaceData($definition, $surfaceObject),
            ...$downloadFilenameEditorProps,
            'active_pack' => $activePack,
            'field_policy' => [
                'field_policy_version' => $fieldPolicyVersion,
                'allowed_leaves' => $allowedLeaves,
                'default_selected_leaves' => $defaultSelectedLeaves,
                'mandatory_leaves' => $masterDataCatalog['mandatory_leaves'] ?? [],
                'unresolved_mandatory_references' => $masterDataCatalog['unresolved_mandatory_references'] ?? [],
                'allowed_grains' => $allowedGrains,
                'default_grain' => $defaultGrain,
                'office_key' => $officeKey,
            ],
            'master_data_catalog' => $masterDataCatalog,
            'placeholderCatalog' => $placeholderCatalog,
            'placeholderGroups' => $placeholderGroups,
            'domainPlaceholders' => [],
            'sampleContext' => $sampleContext,
            'builderCatalog' => $this->builderCatalogFor($surfaceObject),
            'builderCapabilities' => ResultSheetBuilderSchema::componentCapabilities('a4', 'portrait'),
            'builderDefaults' => $surfaceObject->defaultBlueprint('a4', 'portrait'),
            'builderCompilerVersion' => 'document-blueprint-1',
            'draft' => $draft,
            'baseline_inventory' => BaselineInventoryCatalog::all(),
            'document_image_assets' => $imageAssets->referencedAssets(
                $user,
                $surface,
                is_array(data_get($draft, 'state.builder_json')) ? data_get($draft, 'state.builder_json') : null,
                $authorizer,
            ),
        ]);
    }

    public function store(
        Request $request,
        CapabilityAuthorizer $authorizer,
        string $surface,
        DocxTextExtractor $extractor,
        DocumentTemplateAnalyzer $analyzer,
        DocumentBlueprintCompiler $compiler,
        ComponentRendererRegistry $renderers,
        RecordAuditEvent $audit,
        ValidateDocumentExecutionContract $executionContract,
        ReportTemplateImageAssetService $imageAssets,
        DocumentFieldPolicy $policy,
        DocxTemplateFiller $docxFiller,
        LibreOfficeConverter $converter,
        ReportHtmlContextFiller $htmlFiller,
        PrintRenderer $printRenderer,
    ): JsonResponse|RedirectResponse {
        $user = $this->authorizeSurface($authorizer, $request->user(), $surface);
        $surfaceObject = DocumentSurfaceRegistry::resolve($surface);
        abort_if($surfaceObject === null, 404);
        $this->decodeBuilderInput($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'mode' => ['required', 'in:docx,html'],
            'paper_size' => ['sometimes', 'in:a4,letter,legal'],
            'orientation' => ['sometimes', 'in:portrait,landscape'],
            'document' => ['required_if:mode,docx', 'nullable', 'file', 'mimes:docx', 'max:20480'],
            'content' => ['nullable', 'string'],
            'builder_json' => ['sometimes', 'nullable', 'array'],
            'is_active' => ['sometimes', 'boolean'],
            'mounted_slots' => ['sometimes', 'nullable', 'array'],
            'mounted_slots.*' => ['string', 'max:80'],
            'custom_group' => ['sometimes', 'nullable', 'string', 'max:120'],
            'selected_leaves' => ['sometimes', 'array'],
            'selected_leaves.*' => ['string', 'max:160'],
            'field_selection_explicit' => ['sometimes', 'boolean'],
            'field_policy_version' => ['sometimes', 'integer', 'in:1,2'],
            'grain' => ['sometimes', 'string', 'max:40'],
            'download_filename_template' => ['sometimes', 'nullable', 'string', 'max:160'],
        ]);
        $activePack = $this->activePack($surface, $surfaceObject);
        $grain = $validated['grain'] ?? $activePack['grain'] ?? 'cycle_program';
        $downloadFilenamePattern = $this->resolveDownloadFilenameTemplateForWrite($surface, $grain, $validated, null, true);
        $definition = DocumentSurfaceRegistry::definition($surface);
        $office = $surface === 'custom_document'
            ? ($user->actorScope()->office ?? 'guidance')
            : ($definition['office'] ?? null);
        $selectedLeaves = $validated['selected_leaves'] ?? [];
        $fieldSelectionExplicit = (bool) ($validated['field_selection_explicit'] ?? false);
        $fieldPolicyVersion = (int) ($validated['field_policy_version'] ?? 1);
        if (is_array($validated['builder_json'] ?? null)) {
            $validated['builder_json'] = $imageAssets->materialize(
                $user,
                $surface,
                $validated['builder_json'],
                $authorizer,
            );
        }
        $executionContract->validate(
            $user,
            $surface,
            $grain,
            $selectedLeaves,
            $validated['builder_json'] ?? null,
            $validated['content'] ?? null,
            $fieldSelectionExplicit,
            $fieldPolicyVersion,
            $validated['mode'] !== 'docx',
        );
        abort_unless($validated['mode'] !== 'html' || isset($validated['content']) || isset($validated['builder_json']), 422, 'HTML template content is required.');

        $attributes = [
            'surface_key' => $surface,
            'name' => $validated['name'],
            'mode' => $validated['mode'],
            'source_kind' => isset($validated['builder_json']) ? 'builder' : $validated['mode'],
            'paper_size' => $validated['paper_size'] ?? 'a4',
            'orientation' => $validated['orientation'] ?? 'portrait',
            'is_active' => false,
            'created_by_user_id' => $user->getAuthIdentifier(),
            'institution_id' => $request->user()?->staffProfile?->institution_id ?? Institution::current()?->id,
            'office' => $office,
            'field_selection_explicit' => $fieldSelectionExplicit,
        ];
        if ($surface === IcatApplicationFormContext::SURFACE_KEY) {
            $attributes['download_filename_template'] = $downloadFilenamePattern;
        }
        if (Schema::hasColumn('report_templates', 'mounted_slots')) {
            $requestedSlots = array_key_exists('mounted_slots', $validated) && is_array($validated['mounted_slots'])
                ? $validated['mounted_slots']
                : (array_key_exists('custom_group', $validated) ? [] : ($activePack['default_mounted_slots'] ?? ['analytics_reports_hub']));
            $attributes['grain'] = $grain;
            $attributes['mounted_slots'] = MountSlotRegistry::sanitizeSlots($requestedSlots, $grain, $office);
            $attributes['custom_group'] = isset($validated['custom_group']) && trim((string) $validated['custom_group']) !== ''
                ? trim((string) $validated['custom_group'])
                : null;
        }
        if (array_key_exists('selected_leaves', $validated)) {
            $attributes['selected_leaves'] = array_values(array_unique($validated['selected_leaves']));
        }
        if (Schema::hasColumn('report_templates', 'field_policy_version')) {
            $attributes['field_policy_version'] = $fieldPolicyVersion;
        }
        if ($validated['mode'] === 'docx') {
            $file = $request->file('document');
            abort_unless($file !== null && $file->isValid(), 422, 'A valid DOCX document is required.');
            $inspection = $extractor->inspect($file->getRealPath());
            abort_if($inspection['unresolved'] !== [], 422, 'The DOCX contains unsupported or malformed macros.');
            $documentText = $extractor->text($file->getRealPath());
            $analysis = $analyzer->analyze($documentText, $surfaceObject->placeholderCatalog());
            abort_unless($analysis['valid'], 422, 'The DOCX macros do not match this report surface placeholder catalog.');
            $executionContract->validate($user, $surface, $grain, $selectedLeaves, null, $documentText, $fieldSelectionExplicit, $fieldPolicyVersion, false);
            $attributes['document_extension'] = 'docx';
            $attributes['document_checksum'] = hash_file('sha256', $file->getRealPath());
            if ($request->boolean('is_active')) {
                $sourcePath = $file->getRealPath();
                if (! is_string($sourcePath)) {
                    throw ValidationException::withMessages([
                        'is_active' => 'The uploaded Word source cannot be reopened for conversion.',
                    ]);
                }
                $allowedLeaves = $policy->allowedFor($user, $surface, $grain, $fieldPolicyVersion);
                $sampleContext = $this->sampleContextFor($surfaceObject, $allowedLeaves, $policy, $fieldPolicyVersion);
                $this->assertDocxActivationOutput(
                    $sourcePath,
                    $attributes['document_checksum'],
                    $sampleContext,
                    $surfaceObject,
                    $docxFiller,
                    $converter,
                );
            }
        } else {
            if (isset($validated['builder_json'])) {
                $compiled = $this->compileBuilder($compiler, $renderers, $validated['builder_json'], $surfaceObject, $fieldPolicyVersion >= SurfaceDocumentFieldCatalog::VERSION);
                abort_if($compiled['diagnostics'] !== [], 422, 'The document builder contains invalid components.');
                $attributes['content'] = $compiled['html'];
                $attributes['compiled_html'] = $compiled['html'];
                $attributes['builder_json'] = $compiled['document'];
            } else {
                $attributes['content'] = $validated['content'] ?? '';
                $attributes['compiled_html'] = $validated['content'] ?? '';
                $attributes['builder_json'] = null;
            }
            $attributes['builder_schema_version'] = isset($validated['builder_json']) ? 1 : null;
            $attributes['compiler_version'] = isset($validated['builder_json']) ? 'document-blueprint-1' : null;
        }
        if (
            $request->boolean('is_active')
            && $validated['mode'] === 'html'
            && is_array($attributes['builder_json'] ?? null)
            && ($attributes['builder_json']['branding_layout_version'] ?? null) === 1
        ) {
            $allowedLeaves = $policy->allowedFor($user, $surface, $grain, $fieldPolicyVersion);
            $sampleContext = $this->sampleContextFor($surfaceObject, $allowedLeaves, $policy, $fieldPolicyVersion);
            try {
                $rendered = $this->renderBrandingPdfPreview(
                    $compiler,
                    $renderers,
                    $htmlFiller,
                    $printRenderer,
                    $attributes['builder_json'],
                    $surfaceObject,
                    $sampleContext,
                    (string) $attributes['paper_size'],
                    (string) $attributes['orientation'],
                );
            } catch (HttpExceptionInterface $exception) {
                throw ValidationException::withMessages(['is_active' => $exception->getMessage()]);
            }
            if ($rendered['diagnostics'] !== []) {
                throw ValidationException::withMessages([
                    'is_active' => (string) ($rendered['diagnostics'][0]['message'] ?? 'The document builder must produce a valid PDF before activation.'),
                ]);
            }
        }

        $template = DB::transaction(function () use ($attributes, $request, $surface, $user, $audit): ReportTemplate {
            $template = ReportTemplate::query()->create($attributes);
            if ($attributes['mode'] === 'docx') {
                $file = $request->file('document');
                $checksum = $attributes['document_checksum'];
                $filename = "{$template->id}_{$checksum}.docx";
                $path = "report-templates/{$surface}/{$filename}";
                abort_unless($file !== null && Storage::disk('local')->putFileAs("report-templates/{$surface}", $file, $filename), 500, 'Unable to store report template.');
                $template->forceFill(['document_path' => $path])->save();
            }
            if ($request->boolean('is_active')) {
                if ($surface !== 'custom_document') {
                    ReportTemplate::query()->where('surface_key', $surface)->lockForUpdate()->get();
                    ReportTemplate::query()->where('surface_key', $surface)->where('id', '!=', $template->id)->update(['is_active' => false]);
                }
                $template->forceFill(['is_active' => true])->save();
            }
            $audit->handle('report_template.created', ['template_id' => $template->id, 'surface_key' => $surface], (string) $user->getAuthIdentifier());

            return $template;
        });

        try {
            $fingerprint = app(DocumentThumbnailService::class)->fingerprint($template->sourceChecksum());
            RenderReportTemplateThumbnailJob::dispatch($surface, $template->id, $template->sourceChecksum(), $fingerprint, (int) $user->getAuthIdentifier())->afterCommit();
        } catch (\Throwable) {
            // Best-effort warm-on-save failure must not abort successful save.
        }

        $redirectRoute = $surface === 'custom_document'
            ? route('setup.document-templates.index')
            : ($request->input('return_to') === 'hub'
                ? route('setup.report-templates.index')
                : route('setup.report-templates.surface', ['surface' => $surface]));

        return $request->wantsJson()
            ? response()->json(['id' => $template->id], 201)
            : redirect()->to($redirectRoute)->with('status', 'Report template created.');
    }

    public function edit(
        Request $request,
        CapabilityAuthorizer $authorizer,
        DocumentFieldPolicy $policy,
        SurfaceDocumentFieldCatalog $surfaceFieldCatalog,
        string $surface,
        ReportTemplate $reportTemplate,
        DocxTextExtractor $extractor,
        DocumentTemplateAnalyzer $analyzer,
        ReportTemplateImageAssetService $imageAssets,
    ): Response {
        $this->assertTemplateSurface($reportTemplate, $surface);
        $user = $this->authorizeSurface($authorizer, $request->user(), $surface);
        $this->assertTemplateOffice($reportTemplate, $user);
        $definition = DocumentSurfaceRegistry::definition($surface);
        $surfaceObject = DocumentSurfaceRegistry::resolve($surface);
        abort_if($definition === null || $surfaceObject === null, 404);
        $activePack = $this->activePack($surface, $surfaceObject);
        $officeKey = $surface === 'custom_document'
            ? ($reportTemplate->office ?? $user->actorScope()->office ?? 'guidance')
            : $definition['office'];
        $defaultGrain = $surface === 'custom_document'
            ? ($reportTemplate->grain ?? $policy->defaultGrainForSurface($user, $surface))
            : ($activePack['grain'] ?? 'cycle_program');
        $draft = $request->filled('draft')
            ? $this->resolveDraftState($request, $surface, $reportTemplate)
            : null;
        $draftFieldPolicyVersion = data_get($draft, 'state.field_policy_version');
        $fieldPolicyVersion = is_numeric($draftFieldPolicyVersion)
            ? (int) $draftFieldPolicyVersion
            : (int) ($reportTemplate->field_policy_version ?? 1);
        abort_unless(in_array($fieldPolicyVersion, [1, SurfaceDocumentFieldCatalog::VERSION], true), 422);

        $policyAllowedLeaves = $policy->allowedFor(
            $user,
            $surface,
            $defaultGrain,
            $fieldPolicyVersion,
        );
        $allowedGrains = $policy->allowedGrainsForDesk($officeKey, $surface);
        $activePack['office_key'] = $officeKey;
        $activePack['office'] = $officeKey;
        $activePack['grain'] = $defaultGrain;
        $activePack['compatible_slots'] = MountSlotRegistry::forOffice($officeKey);
        if ($surface === 'custom_document') {
            $officeLabel = match ($officeKey) {
                'admin' => 'Admin Office',
                'registrar' => 'Registrar Office',
                default => 'Guidance Office',
            };
            $definition['office'] = $officeKey;
            $definition['office_label'] = $officeLabel;
            $activePack['office_label'] = $officeLabel;
            $activePack['default_mounted_slots'] = [];
        }

        $placeholderCatalog = $this->placeholderCatalogFor(
            $surfaceObject,
            $policyAllowedLeaves,
            $policy,
            $fieldPolicyVersion,
        );
        $placeholderGroups = $this->placeholderGroups(
            $surfaceObject,
            $policyAllowedLeaves,
            $policy,
            $fieldPolicyVersion,
            $placeholderCatalog,
        );
        $sampleContext = $this->sampleContextFor(
            $surfaceObject,
            $policyAllowedLeaves,
            $policy,
            $fieldPolicyVersion,
        );
        if ($fieldPolicyVersion === SurfaceDocumentFieldCatalog::VERSION) {
            $masterDataCatalog = $surfaceFieldCatalog->forSurface(
                $user,
                $surfaceObject,
                $defaultGrain,
                $placeholderGroups,
                $sampleContext,
            );
            $allowedLeaves = $masterDataCatalog['allowed_leaves'];
            $defaultSelectedLeaves = $masterDataCatalog['mandatory_leaves'];
        } else {
            $masterDataCatalog = $this->masterDataCatalogFor(
                $surfaceObject,
                $policyAllowedLeaves,
                $policy,
                $placeholderCatalog,
                $placeholderGroups,
                $sampleContext,
            );
            $allowedLeaves = $policyAllowedLeaves;
            $defaultSelectedLeaves = $activePack['default_selected_leaves'] ?? [];
        }
        $activePack['default_selected_leaves'] = $defaultSelectedLeaves;
        $paperSize = $reportTemplate->paper_size ?? 'a4';
        $orientation = $reportTemplate->orientation ?? 'portrait';
        $documentPath = $reportTemplate->document_path !== null
            ? Storage::disk('local')->path($reportTemplate->document_path)
            : null;
        $documentAnalysis = $reportTemplate->mode === 'docx'
            && $documentPath !== null
            && is_file($documentPath)
            ? $analyzer->analyze($extractor->text($documentPath), $surfaceObject->placeholderCatalog()) + [
                'source_checksum' => $reportTemplate->document_checksum,
            ]
            : null;
        $templateBuilder = $reportTemplate->builder_json;
        if (is_array($templateBuilder)) {
            $templateBuilder = $imageAssets->materialize(
                $user,
                $surface,
                $templateBuilder,
                $authorizer,
                $reportTemplate->institution_id === null ? null : (int) $reportTemplate->institution_id,
                $reportTemplate->office,
            );
        }
        if (is_array(data_get($draft, 'state.builder_json'))) {
            data_set($draft, 'state.builder_json', $imageAssets->materialize(
                $user,
                $surface,
                data_get($draft, 'state.builder_json'),
                $authorizer,
                $reportTemplate->institution_id === null ? null : (int) $reportTemplate->institution_id,
                $reportTemplate->office,
            ));
        }

        $templatePayload = [
            ...$reportTemplate->toArray(),
            'builder_json' => $templateBuilder,
            'grain' => $defaultGrain,
            'mounted_slots' => $reportTemplate->mounted_slots ?? $activePack['default_mounted_slots'] ?? ['analytics_reports_hub'],
            'custom_group' => $reportTemplate->custom_group,
            'field_selection_explicit' => $reportTemplate->field_selection_explicit
                ?? (is_array($reportTemplate->selected_leaves) && $reportTemplate->selected_leaves !== []),
            'field_policy_version' => $fieldPolicyVersion,
            'download_source_url' => $reportTemplate->mode === 'docx' && $reportTemplate->document_path !== null
                ? route('setup.report-templates.download-source', ['surface' => $surface, 'reportTemplate' => $reportTemplate->id])
                : null,
        ];
        if ($surface === IcatApplicationFormContext::SURFACE_KEY && $defaultGrain === 'student') {
            $templatePayload['download_filename_template'] ??= IcatApplicationFormDownloadFilename::DEFAULT_PATTERN;
        }

        return Inertia::render('Setup/ReportTemplates/Edit', [
            'active_pack' => $activePack,
            ...$this->downloadFilenameEditorProps($surface, $defaultGrain),
            'field_policy' => [
                'field_policy_version' => $fieldPolicyVersion,
                'allowed_leaves' => $allowedLeaves,
                'default_selected_leaves' => $defaultSelectedLeaves,
                'mandatory_leaves' => $masterDataCatalog['mandatory_leaves'] ?? [],
                'unresolved_mandatory_references' => $masterDataCatalog['unresolved_mandatory_references'] ?? [],
                'allowed_grains' => $allowedGrains,
                'default_grain' => $defaultGrain,
                'office_key' => $officeKey,
            ],
            'master_data_catalog' => $masterDataCatalog,
            'surface' => $this->surfaceData($definition, $surfaceObject),
            'template' => $templatePayload,
            'placeholderCatalog' => $placeholderCatalog,
            'placeholderGroups' => $placeholderGroups,
            'domainPlaceholders' => [],
            'sampleContext' => $sampleContext,
            'builderCatalog' => $this->builderCatalogFor($surfaceObject),
            'builderCapabilities' => ResultSheetBuilderSchema::componentCapabilities($paperSize, $orientation),
            'builderDefaults' => $surfaceObject->defaultBlueprint($paperSize, $orientation),
            'builderCompilerVersion' => 'document-blueprint-1',
            'draft' => $draft,
            'document_image_assets' => array_merge(
                $imageAssets->referencedAssets(
                    $user,
                    $surface,
                    $templateBuilder,
                    $authorizer,
                    $reportTemplate->institution_id === null ? null : (int) $reportTemplate->institution_id,
                    $reportTemplate->office,
                ),
                $imageAssets->referencedAssets(
                    $user,
                    $surface,
                    is_array(data_get($draft, 'state.builder_json')) ? data_get($draft, 'state.builder_json') : null,
                    $authorizer,
                    $reportTemplate->institution_id === null ? null : (int) $reportTemplate->institution_id,
                    $reportTemplate->office,
                ),
            ),
            'documentAnalysis' => $documentAnalysis,
            'baseline_inventory' => BaselineInventoryCatalog::all(),
            'office_packs' => OfficeDocumentPackCatalog::packsForOffice($definition['office'] ?? null),
        ]);
    }

    public function update(
        Request $request,
        CapabilityAuthorizer $authorizer,
        string $surface,
        ReportTemplate $reportTemplate,
        DocxTextExtractor $extractor,
        DocumentTemplateAnalyzer $analyzer,
        RecordAuditEvent $audit,
        ValidateDocumentExecutionContract $executionContract,
        DocumentBlueprintCompiler $compiler,
        ComponentRendererRegistry $renderers,
        ReportTemplateImageAssetService $imageAssets,
        DocumentFieldPolicy $policy,
        DocxTemplateFiller $docxFiller,
        LibreOfficeConverter $converter,
        ReportHtmlContextFiller $htmlFiller,
        PrintRenderer $printRenderer,
    ): JsonResponse|RedirectResponse {
        $this->assertTemplateSurface($reportTemplate, $surface);
        $user = $this->authorizeSurface($authorizer, $request->user(), $surface);
        $this->assertTemplateOffice($reportTemplate, $user);
        $surfaceObject = DocumentSurfaceRegistry::resolve($surface);
        abort_if($surfaceObject === null, 404);
        $this->decodeBuilderInput($request);
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'mode' => ['sometimes', 'in:docx,html'],
            'paper_size' => ['sometimes', 'in:a4,letter,legal'],
            'orientation' => ['sometimes', 'in:portrait,landscape'],
            'content' => ['sometimes', 'nullable', 'string'],
            'document' => ['sometimes', 'nullable', 'file', 'mimes:docx', 'max:20480'],
            'builder_json' => ['sometimes', 'nullable', 'array'],
            'is_active' => ['sometimes', 'boolean'],
            'mounted_slots' => ['sometimes', 'nullable', 'array'],
            'mounted_slots.*' => ['string', 'max:80'],
            'custom_group' => ['sometimes', 'nullable', 'string', 'max:120'],
            'selected_leaves' => ['sometimes', 'array'],
            'selected_leaves.*' => ['string', 'max:160'],
            'field_selection_explicit' => ['sometimes', 'boolean'],
            'field_policy_version' => ['sometimes', 'integer', 'in:1,2'],
            'grain' => ['sometimes', 'string', 'max:40'],
            'download_filename_template' => ['sometimes', 'nullable', 'string', 'max:160'],
            'expected_lock_version' => ['sometimes', 'integer', 'min:0'],
        ]);
        $mode = $validated['mode'] ?? $reportTemplate->mode;
        $activePack = $this->activePack($surface, $surfaceObject);
        $definition = DocumentSurfaceRegistry::definition($surface);
        $officeKey = $reportTemplate->office ?? $request->user()?->actorScope()->office ?? 'guidance';
        if ($surface === 'custom_document') {
            $officeLabel = match ($officeKey) {
                'admin' => 'Admin Office',
                'registrar' => 'Registrar Office',
                default => 'Guidance Office',
            };
            $definition['office'] = $officeKey;
            $definition['office_label'] = $officeLabel;
            $activePack['office_key'] = $officeKey;
            $activePack['office'] = $officeKey;
            $activePack['office_label'] = $officeLabel;
            $activePack['default_mounted_slots'] = [];
            $activePack['compatible_slots'] = MountSlotRegistry::forGrain($activePack['grain'], $officeKey);
        }
        $office = $surface === 'custom_document' ? $officeKey : ($definition['office'] ?? null);
        $grain = $validated['grain'] ?? $reportTemplate->grain ?? $activePack['grain'] ?? 'cycle_program';
        $downloadFilenamePattern = $this->resolveDownloadFilenameTemplateForWrite(
            $surface,
            $grain,
            $validated,
            $reportTemplate->download_filename_template,
            false,
        );
        if ($surface === 'custom_document') {
            $activePack['compatible_slots'] = MountSlotRegistry::forGrain($grain, $officeKey);
        }
        $selectedLeaves = $validated['selected_leaves'] ?? (array) ($reportTemplate->selected_leaves ?? []);
        $fieldSelectionExplicit = array_key_exists('field_selection_explicit', $validated)
            ? (bool) $validated['field_selection_explicit']
            : ($reportTemplate->field_selection_explicit
                ?? (is_array($reportTemplate->selected_leaves) && $reportTemplate->selected_leaves !== []));
        $fieldPolicyVersion = (int) ($validated['field_policy_version'] ?? $reportTemplate->field_policy_version ?? 1);
        $builderForValidation = $validated['builder_json'] ?? $reportTemplate->builder_json;
        if (is_array($builderForValidation)) {
            $builderForValidation = $imageAssets->materialize(
                $user,
                $surface,
                $builderForValidation,
                $authorizer,
                $reportTemplate->institution_id === null ? null : (int) $reportTemplate->institution_id,
                $reportTemplate->office ?? ($surface === 'custom_document' ? $officeKey : $definition['office']),
            );
            if (array_key_exists('builder_json', $validated)) {
                $validated['builder_json'] = $builderForValidation;
            }
        }
        $sourceKind = isset($validated['builder_json'])
            ? ReportTemplate::SOURCE_BUILDER
            : (array_key_exists('content', $validated)
                ? ReportTemplate::SOURCE_HTML
                : ($mode === ReportTemplate::MODE_HTML && $reportTemplate->mode !== ReportTemplate::MODE_HTML
                    ? ReportTemplate::SOURCE_HTML
                    : $reportTemplate->source_kind));
        $executionContract->validate(
            $user,
            $surface,
            $grain,
            $selectedLeaves,
            $validated['builder_json'] ?? $reportTemplate->builder_json,
            $mode === ReportTemplate::MODE_HTML && $sourceKind === ReportTemplate::SOURCE_BUILDER
                ? null
                : ($validated['content'] ?? $reportTemplate->content),
            $fieldSelectionExplicit,
            $fieldPolicyVersion,
            $mode !== 'docx',
        );
        abort_unless($mode !== 'docx' || $reportTemplate->mode === 'docx' || $request->hasFile('document'), 422, 'A DOCX document is required when changing template mode.');
        $changes = array_intersect_key($validated, array_flip(['name', 'mode', 'paper_size', 'orientation', 'content']));
        if ($surface === IcatApplicationFormContext::SURFACE_KEY) {
            $changes['download_filename_template'] = $downloadFilenamePattern;
        }
        if (Schema::hasColumn('report_templates', 'mounted_slots')) {
            $changes['grain'] = $grain;
            if ($request->has('mounted_slots')) {
                $requestedSlots = is_array($validated['mounted_slots'] ?? null) ? $validated['mounted_slots'] : [];
                $changes['mounted_slots'] = MountSlotRegistry::sanitizeSlots($requestedSlots, $grain, $office);
            }
            if (array_key_exists('custom_group', $validated)) {
                $changes['custom_group'] = isset($validated['custom_group']) && trim((string) $validated['custom_group']) !== ''
                    ? trim((string) $validated['custom_group'])
                    : null;
            }
        }
        if (array_key_exists('selected_leaves', $validated)) {
            $changes['selected_leaves'] = array_values(array_unique($validated['selected_leaves']));
        }
        if (Schema::hasColumn('report_templates', 'field_policy_version')) {
            $changes['field_policy_version'] = $fieldPolicyVersion;
        }
        $changes['field_selection_explicit'] = $fieldSelectionExplicit;
        if ($mode === 'html') {
            abort_unless(isset($validated['content']) || isset($validated['builder_json']) || $reportTemplate->mode === 'html', 422, 'HTML template content is required.');
            if (isset($validated['builder_json']) || array_key_exists('content', $validated) || $reportTemplate->mode === 'docx') {
                $changes['source_kind'] = isset($validated['builder_json']) ? 'builder' : 'html';
            }
            if ($reportTemplate->mode === 'docx') {
                $changes += ['document_path' => null, 'document_checksum' => null, 'document_extension' => null];
            }
            if (isset($validated['builder_json'])) {
                $compiled = $this->compileBuilder($compiler, $renderers, $validated['builder_json'], $surfaceObject, $fieldPolicyVersion >= SurfaceDocumentFieldCatalog::VERSION);
                abort_if($compiled['diagnostics'] !== [], 422, 'The document builder contains invalid components.');
                $changes['content'] = $compiled['html'];
                $changes['compiled_html'] = $compiled['html'];
                $changes['builder_json'] = $compiled['document'];
                $changes['builder_schema_version'] = 1;
                $changes['compiler_version'] = 'document-blueprint-1';
            } elseif (array_key_exists('content', $validated)) {
                $changes['content'] = $validated['content'];
                $changes['compiled_html'] = $validated['content'];
                $changes['builder_json'] = null;
                $changes['builder_schema_version'] = null;
                $changes['compiler_version'] = null;
            }
        }
        if ($request->hasFile('document')) {
            abort_unless($mode === 'docx', 422, 'DOCX documents require DOCX mode.');
            $file = $request->file('document');
            abort_unless($file !== null && $file->isValid(), 422, 'A valid DOCX document is required.');
            $inspection = $extractor->inspect($file->getRealPath());
            abort_if($inspection['unresolved'] !== [], 422, 'The DOCX contains unsupported or malformed macros.');
            $documentText = $extractor->text($file->getRealPath());
            $analysis = $analyzer->analyze($documentText, $surfaceObject->placeholderCatalog());
            abort_unless($analysis['valid'], 422, 'The DOCX macros do not match this report surface placeholder catalog.');
            $executionContract->validate($user, $surface, $grain, $selectedLeaves, null, $documentText, $fieldSelectionExplicit, $fieldPolicyVersion, false);
            $checksum = hash_file('sha256', $file->getRealPath());
            $filename = "{$reportTemplate->id}_{$checksum}.docx";
            $path = "report-templates/{$surface}/{$filename}";
            $changes += [
                'mode' => 'docx',
                'source_kind' => 'docx',
                'document_extension' => 'docx',
                'document_path' => $path,
                'document_checksum' => $checksum,
                'content' => null,
                'compiled_html' => null,
                'builder_json' => null,
                'builder_schema_version' => null,
                'compiler_version' => null,
            ];
        } elseif ($mode === 'docx' && $reportTemplate->document_path !== null) {
            $documentPath = Storage::disk('local')->path($reportTemplate->document_path);
            if (is_file($documentPath)) {
                $executionContract->validate($user, $surface, $grain, $selectedLeaves, null, $extractor->text($documentPath), $fieldSelectionExplicit, $fieldPolicyVersion, false);
            }
        }
        $activationRequested = $request->boolean('is_active') || (bool) $reportTemplate->is_active;
        $activationProofLockVersion = null;
        if ($activationRequested && $mode === 'docx') {
            $activationProofLockVersion = (int) $reportTemplate->lock_version;
            $sourcePath = $request->hasFile('document')
                ? $request->file('document')?->getRealPath()
                : ($reportTemplate->document_path === null
                    ? null
                    : Storage::disk('local')->path($reportTemplate->document_path));
            $expectedChecksum = $request->hasFile('document')
                ? ($changes['document_checksum'] ?? null)
                : $reportTemplate->document_checksum;
            if (! is_string($sourcePath)) {
                throw ValidationException::withMessages([
                    'is_active' => 'Save a valid Word source before activating this document.',
                ]);
            }
            $allowedLeaves = $policy->allowedFor($user, $surface, $grain, $fieldPolicyVersion);
            $sampleContext = $this->sampleContextFor($surfaceObject, $allowedLeaves, $policy, $fieldPolicyVersion);
            $this->assertDocxActivationOutput(
                $sourcePath,
                $expectedChecksum,
                $sampleContext,
                $surfaceObject,
                $docxFiller,
                $converter,
            );
        } else {
            $activationBuilder = array_key_exists('builder_json', $changes)
                ? $changes['builder_json']
                : $reportTemplate->builder_json;
            if ($activationRequested && $mode === 'html' && is_array($activationBuilder)
                && ($activationBuilder['branding_layout_version'] ?? null) === 1) {
                $activationProofLockVersion = (int) $reportTemplate->lock_version;
                $allowedLeaves = $policy->allowedFor($user, $surface, $grain, $fieldPolicyVersion);
                $sampleContext = $this->sampleContextFor($surfaceObject, $allowedLeaves, $policy, $fieldPolicyVersion);
                try {
                    $rendered = $this->renderBrandingPdfPreview(
                        $compiler,
                        $renderers,
                        $htmlFiller,
                        $printRenderer,
                        $activationBuilder,
                        $surfaceObject,
                        $sampleContext,
                        (string) ($changes['paper_size'] ?? $reportTemplate->paper_size ?? 'a4'),
                        (string) ($changes['orientation'] ?? $reportTemplate->orientation ?? 'portrait'),
                    );
                } catch (HttpExceptionInterface $exception) {
                    throw ValidationException::withMessages(['is_active' => $exception->getMessage()]);
                }
                if ($rendered['diagnostics'] !== []) {
                    throw ValidationException::withMessages([
                        'is_active' => (string) ($rendered['diagnostics'][0]['message'] ?? 'The document builder must produce a valid PDF before activation.'),
                    ]);
                }
            }
        }
        $reportTemplate = DB::transaction(function () use ($reportTemplate, $changes, $audit, $user, $surface, $request, $activationProofLockVersion): ReportTemplate {
            ReportTemplate::query()->where('surface_key', $surface)->lockForUpdate()->get();
            $template = ReportTemplate::query()->whereKey($reportTemplate->getKey())->lockForUpdate()->firstOrFail();
            if ($request->has('expected_lock_version') && $template->lock_version !== (int) $request->input('expected_lock_version')) {
                abort(409, 'Conflict: This template was updated by another user.');
            }
            if ($activationProofLockVersion !== null && (int) $template->lock_version !== $activationProofLockVersion) {
                abort(409, 'The template changed while its output was being checked. Review the current output and retry.');
            }
            if ($request->hasFile('document')) {
                $file = $request->file('document');
                $documentPath = (string) $changes['document_path'];
                $filename = basename($documentPath);
                abort_unless(
                    Storage::disk('local')->exists($documentPath)
                        || ($file !== null && Storage::disk('local')->putFileAs("report-templates/{$surface}", $file, $filename)),
                    500,
                    'Unable to store report template.',
                );
            }
            $template->fill($changes);
            $template->lock_version = (int) $template->lock_version + 1;
            $template->save();
            if ($request->boolean('is_active')) {
                if ($surface !== 'custom_document') {
                    ReportTemplate::query()->where('surface_key', $surface)->where('id', '!=', $template->id)->update(['is_active' => false]);
                }
                $template->forceFill(['is_active' => true])->save();
            }
            $audit->handle('report_template.updated', ['template_id' => $template->id, 'surface_key' => $surface], (string) $user->getAuthIdentifier());

            return $template;
        });
        $userId = (string) $user->getAuthIdentifier();
        Cache::forget($this->draftCacheKey($surface, $userId, 'report_draft_'.$surface.'_'.$userId.'_'.$reportTemplate->id));
        if ($request->filled('draft_id')) {
            Cache::forget($this->draftCacheKey($surface, $userId, (string) $request->input('draft_id')));
        }

        try {
            $fingerprint = app(DocumentThumbnailService::class)->fingerprint($reportTemplate->sourceChecksum());
            RenderReportTemplateThumbnailJob::dispatch($surface, $reportTemplate->id, $reportTemplate->sourceChecksum(), $fingerprint, (int) $user->getAuthIdentifier())->afterCommit();
        } catch (\Throwable) {
            // Best-effort warm-on-save failure must not abort successful update.
        }

        $redirectRoute = $surface === 'custom_document'
            ? route('setup.document-templates.index')
            : ($request->input('return_to') === 'hub'
                ? route('setup.report-templates.index')
                : route('setup.report-templates.surface', ['surface' => $surface]));

        return $request->wantsJson()
            ? response()->json(['id' => $reportTemplate->id])
            : redirect()->to($redirectRoute)->with('status', 'Report template updated.');
    }

    /**
     * @return array{downloadFilenameDefault:?string,downloadFilenameTokens:list<array{name:string,label:string,optional:bool}>}
     */
    private function downloadFilenameEditorProps(string $surface, string $grain): array
    {
        if ($surface !== IcatApplicationFormContext::SURFACE_KEY || $grain !== 'student') {
            return ['downloadFilenameDefault' => null, 'downloadFilenameTokens' => []];
        }

        return [
            'downloadFilenameDefault' => IcatApplicationFormDownloadFilename::DEFAULT_PATTERN,
            'downloadFilenameTokens' => app(IcatApplicationFormDownloadFilename::class)->editorTokens(),
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function resolveDownloadFilenameTemplateForWrite(
        string $surface,
        string $grain,
        array $validated,
        ?string $currentPattern,
        bool $creating,
    ): ?string {
        $hasPattern = array_key_exists('download_filename_template', $validated);
        $pattern = $validated['download_filename_template'] ?? null;

        if ($surface !== IcatApplicationFormContext::SURFACE_KEY) {
            if ($hasPattern && $pattern !== null && trim((string) $pattern) !== '') {
                throw ValidationException::withMessages([
                    'download_filename_template' => 'Filename patterns are available only for the ICAT student-grain form.',
                ]);
            }

            return $currentPattern;
        }

        if ($grain !== 'student') {
            if ($hasPattern && $pattern !== null && trim((string) $pattern) !== '') {
                throw ValidationException::withMessages([
                    'download_filename_template' => 'Filename patterns are available only for the ICAT student-grain form.',
                ]);
            }

            return null;
        }

        if (! $creating && ! $hasPattern) {
            return $currentPattern ?? IcatApplicationFormDownloadFilename::DEFAULT_PATTERN;
        }

        return app(IcatApplicationFormDownloadFilename::class)->validatePattern(
            is_string($pattern) ? $pattern : null,
        );
    }

    public function storeImage(
        Request $request,
        CapabilityAuthorizer $authorizer,
        string $surface,
        ReportTemplateImageAssetService $imageAssets,
        RecordAuditEvent $audit,
    ): JsonResponse {
        $user = $this->authorizeSurface($authorizer, $request->user(), $surface);
        $validated = $request->validate([
            'image' => ['required', 'file', 'mimes:png,jpg,jpeg', 'max:2048'],
        ]);
        $image = $validated['image'];
        abort_unless($image instanceof UploadedFile, 422, 'A report image is required.');
        $asset = $imageAssets->store($user, $surface, $image, $authorizer, $audit);

        return response()->json(['asset' => $asset], 201);
    }

    public function validateDocument(
        Request $request,
        CapabilityAuthorizer $authorizer,
        string $surface,
        DocxTextExtractor $extractor,
        DocumentTemplateAnalyzer $analyzer
    ): JsonResponse {
        $this->authorizeSurface($authorizer, $request->user(), $surface);
        $surfaceObject = DocumentSurfaceRegistry::resolve($surface);
        abort_if($surfaceObject === null, 404);
        $validated = $request->validate([
            'document' => ['sometimes', 'file', 'mimes:docx', 'max:20480'],
            'content' => ['sometimes', 'nullable', 'string'],
        ]);
        abort_unless($request->hasFile('document') || is_string($validated['content'] ?? null), 422, 'A DOCX document or content string is required.');

        if ($request->hasFile('document')) {
            $file = $request->file('document');
            abort_unless($file !== null && $file->isValid(), 422, 'A valid DOCX document is required.');
            $analysis = $analyzer->analyze($extractor->text($file->getRealPath()), $surfaceObject->placeholderCatalog());
            $analysis['source_checksum'] = hash_file('sha256', $file->getRealPath());
        } else {
            $content = (string) $validated['content'];
            $analysis = $analyzer->analyze($content, $surfaceObject->placeholderCatalog());
            $analysis['source_checksum'] = hash('sha256', $content);
        }

        return response()->json($analysis);
    }

    public function preview(
        Request $request,
        CapabilityAuthorizer $authorizer,
        string $surface,
        DocumentBlueprintCompiler $compiler,
        ComponentRendererRegistry $renderers,
        DocxTemplateFiller $filler,
        LibreOfficeConverter $converter,
        DocxTextExtractor $extractor,
        DocumentTemplateAnalyzer $analyzer,
        ValidateDocumentExecutionContract $executionContract,
        ReportHtmlContextFiller $htmlFiller,
        ReportTemplateImageAssetService $imageAssets,
        PrintRenderer $printRenderer,
    ): JsonResponse {
        $this->decodeBuilderInput($request);
        $user = $this->authorizeSurface($authorizer, $request->user(), $surface);
        $surfaceObject = DocumentSurfaceRegistry::resolve($surface);
        abort_if($surfaceObject === null, 404);
        $validated = $request->validate([
            'mode' => ['required', 'in:html,docx'],
            'paper_size' => ['sometimes', 'in:a4,letter,legal'],
            'orientation' => ['sometimes', 'in:portrait,landscape'],
            'builder_json' => ['sometimes', 'nullable', 'array'],
            'content' => ['sometimes', 'nullable', 'string'],
            'document' => ['sometimes', 'nullable', 'file', 'mimes:docx', 'max:20480'],
            'template_id' => ['sometimes', 'integer', 'exists:report_templates,id'],
            'selected_leaves' => ['sometimes', 'array'],
            'selected_leaves.*' => ['string', 'max:160'],
            'field_selection_explicit' => ['sometimes', 'boolean'],
            'field_policy_version' => ['sometimes', 'integer', 'in:1,2'],
            'grain' => ['sometimes', 'string', 'max:40'],
        ]);
        $previewTemplate = isset($validated['template_id'])
            ? ReportTemplate::query()->findOrFail((int) $validated['template_id'])
            : null;
        if ($previewTemplate !== null) {
            $this->assertTemplateSurface($previewTemplate, $surface);
            $this->assertTemplateOffice($previewTemplate, $user);
        }
        $policy = app(DocumentFieldPolicy::class);
        $grain = $validated['grain']
            ?? $previewTemplate?->grain
            ?? ($surface === 'custom_document'
                ? $policy->defaultGrainForSurface($user, $surface)
                : (OfficeDocumentPackCatalog::forSurface($surface)['grain'] ?? MountSlotRegistry::GRAIN_CYCLE_PROGRAM));
        $selectedLeaves = $validated['selected_leaves'] ?? (array) ($previewTemplate?->selected_leaves ?? []);
        $fieldSelectionExplicit = array_key_exists('field_selection_explicit', $validated)
            ? (bool) $validated['field_selection_explicit']
            : (bool) ($previewTemplate?->field_selection_explicit
                ?? (is_array($previewTemplate?->selected_leaves) && $previewTemplate->selected_leaves !== []));
        $fieldPolicyVersion = (int) ($validated['field_policy_version'] ?? $previewTemplate?->field_policy_version ?? 1);
        $allowedLeaves = $policy->allowedFor($user, $surface, $grain, $fieldPolicyVersion);
        $sampleContext = $this->sampleContextFor(
            $surfaceObject,
            $allowedLeaves,
            $policy,
            $fieldPolicyVersion,
        );
        $paperSize = $validated['paper_size'] ?? 'a4';
        $orientation = $validated['orientation'] ?? 'portrait';
        if ($validated['mode'] === 'html') {
            $builder = $request->input('builder_json');
            if (is_string($builder) && trim($builder) !== '') {
                $decoded = json_decode($builder, true);
                if (is_array($decoded)) {
                    $builder = $decoded;
                }
            }
            $content = $request->input('content');
            if ((! is_array($builder) || empty($builder['components'])) && (empty($content) || trim((string) $content) === '') && $request->filled('template_id')) {
                $fallbackTemplate = ReportTemplate::query()->find($request->integer('template_id'));
                if ($fallbackTemplate !== null) {
                    $this->assertTemplateOffice($fallbackTemplate, $user);
                    $this->assertTemplateSurface($fallbackTemplate, $surface);
                    $builder = $fallbackTemplate->builder_json;
                    $content = $fallbackTemplate->content;
                }
            }
            if ((! is_array($builder) || empty($builder['components'])) && (empty($content) || trim((string) $content) === '')) {
                $builder = $surfaceObject->defaultBlueprint($paperSize, $orientation);
            }
            if (is_array($builder)) {
                $builder = $imageAssets->materialize(
                    $user,
                    $surface,
                    $builder,
                    $authorizer,
                    $previewTemplate?->institution_id === null ? null : (int) $previewTemplate->institution_id,
                    $previewTemplate?->office ?? ($surface === 'custom_document'
                        ? $user->actorScope()->office
                        : DocumentSurfaceRegistry::definition($surface)['office']),
                );
            }
            abort_unless(is_array($builder) || (is_string($content) && trim($content) !== ''), 422, 'A valid builder document or HTML content is required.');
            $builderForContract = is_array($builder) && ! empty($builder['components'])
                ? $builder
                : null;
            $contentForContract = $builderForContract === null && is_string($content)
                ? $content
                : null;
            $executionContract->validate(
                $user,
                $surface,
                $grain,
                $selectedLeaves,
                $builderForContract,
                $contentForContract,
                $fieldSelectionExplicit,
                $fieldPolicyVersion,
                true,
            );
            if (($builder['branding_layout_version'] ?? null) === 1) {
                $rendered = $this->renderBrandingPdfPreview(
                    $compiler,
                    $renderers,
                    $htmlFiller,
                    $printRenderer,
                    $builder,
                    $surfaceObject,
                    $sampleContext,
                    $paperSize,
                    $orientation,
                );
                if ($rendered['diagnostics'] !== []) {
                    return response()->json(['error' => 'builder_invalid', 'diagnostics' => $rendered['diagnostics']], 422);
                }

                return response()->json([
                    'html' => $this->pdfIframe((string) $rendered['pdf_bytes']),
                    'pdf_base64' => base64_encode((string) $rendered['pdf_bytes']),
                ]);
            }
            if (is_array($builder) && ! empty($builder['components'])) {
                $compiled = $this->compileBuilder($compiler, $renderers, $builder, $surfaceObject);
                if ($compiled['diagnostics'] !== []) {
                    return response()->json(['error' => 'builder_invalid', 'diagnostics' => $compiled['diagnostics']], 422);
                }
                $rawHtml = $compiled['html'];
            } else {
                $rawHtml = (string) $content;
            }
            $filledHtml = $htmlFiller->fill($rawHtml, $this->htmlPreviewContext($sampleContext));
            $wrappedHtml = (new ResultSheetCssService)->wrapForPdf(
                $filledHtml,
                $paperSize,
                $orientation,
                (float) (is_array($builder) ? ($builder['page']['margin_mm'] ?? 12) : 12)
            );
            $pdfBytes = app(PrintRenderer::class)->render($wrappedHtml, [
                'format' => $paperSize,
                'orientation' => $orientation,
            ]);

            return response()->json([
                'html' => $this->pdfIframe($pdfBytes),
                'pdf_base64' => base64_encode($pdfBytes),
            ]);
        } else {
            $sourcePath = null;
            if ($request->hasFile('document')) {
                $file = $request->file('document');
                abort_unless($file !== null && $file->isValid(), 422, 'A valid DOCX document is required.');
                $sourcePath = $file->getRealPath();
            } elseif (isset($validated['template_id'])) {
                $template = ReportTemplate::query()->findOrFail($validated['template_id']);
                $this->assertTemplateSurface($template, $surface);
                $this->assertTemplateOffice($template, $user);
                abort_unless($template->mode === 'docx' && $template->document_path !== null, 422, 'A DOCX template is required.');
                $sourcePath = Storage::disk('local')->path($template->document_path);
                $paperSize = $validated['paper_size'] ?? $template->paper_size;
                $orientation = $validated['orientation'] ?? $template->orientation;
            }
            abort_unless(is_string($sourcePath) && is_file($sourcePath), 422, 'A DOCX document or template is required.');
            $inspection = $extractor->inspect($sourcePath);
            if ($inspection['unresolved'] !== []) {
                return response()->json([
                    'error' => 'docx_invalid',
                    'message' => 'The Word document contains malformed or unsupported placeholders.',
                ], 422);
            }
            $documentText = $extractor->text($sourcePath);
            $analysis = $analyzer->analyze($documentText, $surfaceObject->placeholderCatalog());
            if (! $analysis['valid']) {
                return response()->json([
                    'error' => 'docx_invalid',
                    'message' => 'Resolve required or unsupported Word placeholders before checking output.',
                    'analysis' => $analysis,
                ], 422);
            }
            $executionContract->validate(
                $user,
                $surface,
                $grain,
                $selectedLeaves,
                null,
                $documentText,
                $fieldSelectionExplicit,
                $fieldPolicyVersion,
                false,
            );
            $filledPath = $filler->fill($sourcePath, $sampleContext, $surfaceObject->repeatingRegions());
            try {
                if (! $converter->isAvailable()) {
                    return response()->json([
                        'error' => 'conversion_unavailable',
                        'message' => 'Preview unavailable: document converter unavailable. Retry later or preserve the draft; no layout preview was generated.',
                    ], 503);
                }

                try {
                    $pdfBytes = $converter->convertToPdf($filledPath);
                } catch (\Throwable $exception) {
                    report($exception);

                    return response()->json([
                        'error' => 'conversion_failed',
                        'message' => 'Word-to-PDF conversion failed. Retry the check; the uploaded source and draft remain unchanged.',
                    ], 422);
                }
            } finally {
                if (is_file($filledPath)) {
                    unlink($filledPath);
                }
            }
            $html = $this->pdfIframe($pdfBytes);
        }

        return response()->json([
            'html' => $html,
            'pdf_base64' => base64_encode($pdfBytes),
        ]);
    }

    public function storeDraft(Request $request, CapabilityAuthorizer $authorizer, string $surface): JsonResponse
    {
        $user = $this->authorizeSurface($authorizer, $request->user(), $surface);
        $userId = (string) $user->getAuthIdentifier();
        $templateId = $request->input('source_template_id') ?? $request->input('template_id') ?? 'new';
        $office = $user->actorScope()->office;
        $defaultDraftId = $surface === 'custom_document'
            ? "report_draft_custom_document_{$office}_{$userId}_{$templateId}"
            : 'report_draft_'.$surface.'_'.$userId.'_'.$templateId;
        $draftId = (string) ($request->input('draft') ?? $request->input('draft_id') ?? $defaultDraftId);
        $payload = [
            'id' => $draftId,
            'stage' => (int) $request->input('stage', 1),
            'lock_version' => ((int) $request->input('lock_version', 1)) + 1,
            'source_template_id' => $request->input('source_template_id'),
            'state' => $request->input('state', []),
        ];
        Cache::put($this->draftCacheKey($surface, $userId, $draftId), $payload, now()->addDays(7));

        return response()->json(['draft' => $payload], 201);
    }

    public function updateDraft(Request $request, CapabilityAuthorizer $authorizer, string $surface, string $draft): JsonResponse
    {
        $user = $this->authorizeSurface($authorizer, $request->user(), $surface);
        $userId = (string) $user->getAuthIdentifier();
        $payload = [
            'id' => $draft,
            'stage' => (int) $request->input('stage', 1),
            'lock_version' => ((int) $request->input('lock_version', 1)) + 1,
            'source_template_id' => $request->input('source_template_id'),
            'state' => $request->input('state', []),
        ];
        Cache::put($this->draftCacheKey($surface, $userId, $draft), $payload, now()->addDays(7));

        return response()->json(['draft' => $payload], 200);
    }

    public function destroyDraft(Request $request, CapabilityAuthorizer $authorizer, string $surface, string $draft): JsonResponse
    {
        $user = $this->authorizeSurface($authorizer, $request->user(), $surface);
        $userId = (string) $user->getAuthIdentifier();
        Cache::forget($this->draftCacheKey($surface, $userId, $draft));

        return response()->json([], 204);
    }

    private function draftCacheKey(string $surface, string $userId, string $draftId): string
    {
        return "report_draft_{$surface}_{$userId}_{$draftId}";
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveDraftState(Request $request, string $surface, ReportTemplate $reportTemplate): ?array
    {
        $userId = (string) $request->user()?->getAuthIdentifier();
        $defaultDraftId = 'report_draft_'.$surface.'_'.$userId.'_'.$reportTemplate->id;
        $draftId = $request->filled('draft')
            ? (string) $request->input('draft')
            : $defaultDraftId;

        $cached = Cache::get($this->draftCacheKey($surface, $userId, $draftId));
        if (is_array($cached)) {
            return $cached;
        }
        if ($draftId !== $defaultDraftId) {
            $defaultCached = Cache::get($this->draftCacheKey($surface, $userId, $defaultDraftId));
            if (is_array($defaultCached)) {
                return $defaultCached;
            }
        }

        if (! $request->filled('draft')) {
            return null;
        }

        return [
            'id' => $draftId,
            'stage' => 1,
            'lock_version' => 1,
            'state' => [
                'name' => $reportTemplate->name,
                'mode' => $reportTemplate->mode,
                'paper_size' => $reportTemplate->paper_size,
                'orientation' => $reportTemplate->orientation,
                'content' => $reportTemplate->content,
                'builder_json' => $reportTemplate->builder_json,
                'is_active' => $reportTemplate->is_active,
                'mounted_slots' => $reportTemplate->mounted_slots ?? ['analytics_reports_hub'],
                'custom_group' => $reportTemplate->custom_group,
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveCreateDraftState(Request $request, string $surface): ?array
    {
        $userId = (string) $request->user()?->getAuthIdentifier();
        $office = $request->user()?->actorScope()->office;
        $defaultDraftId = $surface === 'custom_document'
            ? "report_draft_custom_document_{$office}_{$userId}_new"
            : 'report_draft_'.$surface.'_'.$userId.'_new';
        $draftId = $request->filled('draft') ? (string) $request->input('draft') : $defaultDraftId;

        $cached = Cache::get($this->draftCacheKey($surface, $userId, $draftId));

        return is_array($cached) ? $cached : null;
    }

    public function activate(
        Request $request,
        CapabilityAuthorizer $authorizer,
        string $surface,
        ReportTemplate $reportTemplate,
        RecordAuditEvent $audit,
        ValidateDocumentExecutionContract $executionContract,
        ReportTemplateImageAssetService $imageAssets,
        DocumentFieldPolicy $policy,
        DocumentBlueprintCompiler $compiler,
        ComponentRendererRegistry $renderers,
        ReportHtmlContextFiller $htmlFiller,
        PrintRenderer $printRenderer,
        DocxTemplateFiller $docxFiller,
        LibreOfficeConverter $converter,
        DocxTextExtractor $extractor,
        DocumentTemplateAnalyzer $analyzer,
    ): SymfonyResponse {
        $this->assertTemplateSurface($reportTemplate, $surface);
        $user = $this->authorizeSurface($authorizer, $request->user(), $surface);
        $this->assertTemplateOffice($reportTemplate, $user);
        $needsActivationProof = $reportTemplate->mode === 'docx'
            || (is_array($reportTemplate->builder_json)
                && ($reportTemplate->builder_json['branding_layout_version'] ?? null) === 1);
        $activationProofLockVersion = $needsActivationProof ? (int) $reportTemplate->lock_version : null;
        $activationProofSourceChecksum = $needsActivationProof ? $reportTemplate->sourceChecksum() : null;
        $builder = $reportTemplate->builder_json;
        if (is_array($builder) && ($builder['branding_layout_version'] ?? null) === 1) {
            $builder = $imageAssets->materialize(
                $user,
                $surface,
                $builder,
                $authorizer,
                $reportTemplate->institution_id === null ? null : (int) $reportTemplate->institution_id,
                $reportTemplate->office ?? ($surface === 'custom_document'
                    ? $user->actorScope()->office
                    : DocumentSurfaceRegistry::definition($surface)['office']),
            );
            $grain = $reportTemplate->grain
                ?? (OfficeDocumentPackCatalog::forSurface($surface)['grain'] ?? MountSlotRegistry::GRAIN_CYCLE_PROGRAM);
            $executionContract->validate(
                $user,
                $surface,
                $grain,
                (array) ($reportTemplate->selected_leaves ?? []),
                $builder,
                $reportTemplate->mode === 'html' && $reportTemplate->source_kind !== ReportTemplate::SOURCE_BUILDER
                    ? $reportTemplate->content
                    : null,
                (bool) ($reportTemplate->field_selection_explicit ?? false),
                (int) ($reportTemplate->field_policy_version ?? 1),
                $reportTemplate->mode !== 'docx',
            );
            if ($reportTemplate->mode === 'html') {
                $surfaceObject = DocumentSurfaceRegistry::resolve($surface);
                abort_if($surfaceObject === null, 404);
                $fieldPolicyVersion = (int) ($reportTemplate->field_policy_version ?? 1);
                $allowedLeaves = $policy->allowedFor($user, $surface, $grain, $fieldPolicyVersion);
                $sampleContext = $this->sampleContextFor(
                    $surfaceObject,
                    $allowedLeaves,
                    $policy,
                    $fieldPolicyVersion,
                );
                $rendered = $this->renderBrandingPdfPreview(
                    $compiler,
                    $renderers,
                    $htmlFiller,
                    $printRenderer,
                    $builder,
                    $surfaceObject,
                    $sampleContext,
                    (string) ($reportTemplate->paper_size ?? 'a4'),
                    (string) ($reportTemplate->orientation ?? 'portrait'),
                );
                abort_if($rendered['diagnostics'] !== [], 422, 'The document builder is invalid.');
            }
        }
        if ($reportTemplate->mode === 'docx') {
            $sourcePath = $reportTemplate->document_path === null || $reportTemplate->document_path === ''
                ? null
                : Storage::disk('local')->path($reportTemplate->document_path);
            $expectedChecksum = $reportTemplate->document_checksum;
            $actualChecksum = is_string($sourcePath) && is_file($sourcePath)
                ? hash_file('sha256', $sourcePath)
                : false;

            if (
                ! is_string($expectedChecksum)
                || $expectedChecksum === ''
                || ! is_string($actualChecksum)
                || ! hash_equals($expectedChecksum, $actualChecksum)
                || $reportTemplate->document_extension !== 'docx'
            ) {
                return response()->json([
                    'error' => 'docx_source_invalid',
                    'message' => 'The stored Word source is missing, invalid, or no longer matches its saved checksum. Upload and save the DOCX again before activation.',
                ], 422);
            }

            $surfaceObject = DocumentSurfaceRegistry::resolve($surface);
            abort_if($surfaceObject === null, 404);
            try {
                $inspection = $extractor->inspect($sourcePath);
                $documentText = $extractor->text($sourcePath);
                $analysis = $analyzer->analyze($documentText, $surfaceObject->placeholderCatalog());
            } catch (\Throwable $exception) {
                report($exception);

                return response()->json([
                    'error' => 'docx_source_invalid',
                    'message' => 'The stored Word source could not be inspected. Upload and save a valid DOCX again before activation.',
                ], 422);
            }

            if ($inspection['unresolved'] !== [] || ! $analysis['valid']) {
                return response()->json([
                    'error' => 'docx_invalid',
                    'message' => 'Resolve unsupported Word macros or fields before activating this document.',
                    'analysis' => $analysis,
                ], 422);
            }

            $grain = $reportTemplate->grain
                ?? (OfficeDocumentPackCatalog::forSurface($surface)['grain'] ?? MountSlotRegistry::GRAIN_CYCLE_PROGRAM);
            $fieldPolicyVersion = (int) ($reportTemplate->field_policy_version ?? 1);
            $executionContract->validate(
                $user,
                $surface,
                $grain,
                (array) ($reportTemplate->selected_leaves ?? []),
                null,
                $documentText,
                (bool) ($reportTemplate->field_selection_explicit ?? false),
                $fieldPolicyVersion,
                false,
            );

            $allowedLeaves = $policy->allowedFor($user, $surface, $grain, $fieldPolicyVersion);
            $sampleContext = $this->sampleContextFor($surfaceObject, $allowedLeaves, $policy, $fieldPolicyVersion);
            $failure = $this->docxActivationFailure(
                $sourcePath,
                $sampleContext,
                $surfaceObject->repeatingRegions(),
                $docxFiller,
                $converter,
            );
            if ($failure !== null) {
                return response()->json([
                    'error' => $failure['error'],
                    'message' => $failure['message'],
                ], $failure['status']);
            }
        }

        DB::transaction(function () use ($request, $surface, $reportTemplate, $audit, $user, $activationProofLockVersion, $activationProofSourceChecksum): void {
            if ($surface !== 'custom_document') {
                ReportTemplate::query()->where('surface_key', $surface)->lockForUpdate()->get();
            }
            $template = ReportTemplate::query()->whereKey($reportTemplate->getKey())->lockForUpdate()->firstOrFail();
            if ($request->has('expected_lock_version') && $template->lock_version !== (int) $request->input('expected_lock_version')) {
                abort(409, 'Conflict: This template was updated by another user.');
            }
            if ($activationProofLockVersion !== null
                && ((int) $template->lock_version !== $activationProofLockVersion
                    || ! is_string($activationProofSourceChecksum)
                    || ! hash_equals($activationProofSourceChecksum, $template->sourceChecksum()))) {
                abort(409, 'The template changed while its output was checked. Review the current source and retry activation.');
            }
            if ($surface !== 'custom_document') {
                ReportTemplate::query()->where('surface_key', $surface)->where('id', '!=', $template->id)->update(['is_active' => false]);
            }
            $template->forceFill([
                'is_active' => true,
                'lock_version' => (int) $template->lock_version + 1,
            ])->save();
            $audit->handle('report_template.activated', ['template_id' => $template->id, 'surface_key' => $surface], (string) $user->getAuthIdentifier());
        });

        $redirectRoute = $request->input('return_to') === 'hub'
            ? route('setup.report-templates.index')
            : route('setup.report-templates.surface', ['surface' => $surface]);

        return $request->wantsJson() ? response()->noContent() : redirect()->to($redirectRoute)->with('status', 'Report template activated.');
    }

    public function deactivate(Request $request, CapabilityAuthorizer $authorizer, string $surface, ReportTemplate $reportTemplate, RecordAuditEvent $audit): SymfonyResponse
    {
        $this->assertTemplateSurface($reportTemplate, $surface);
        $user = $this->authorizeSurface($authorizer, $request->user(), $surface);
        $this->assertTemplateOffice($reportTemplate, $user);
        DB::transaction(function () use ($reportTemplate, $surface, $audit, $user): void {
            $reportTemplate->forceFill(['is_active' => false])->save();
            $audit->handle('report_template.deactivated', ['template_id' => $reportTemplate->id, 'surface_key' => $surface], (string) $user->getAuthIdentifier());
        });

        $redirectRoute = $request->input('return_to') === 'hub'
            ? route('setup.report-templates.index')
            : route('setup.report-templates.surface', ['surface' => $surface]);

        return $request->wantsJson() ? response()->noContent() : redirect()->to($redirectRoute)->with('status', 'Report template deactivated.');
    }

    public function destroy(Request $request, CapabilityAuthorizer $authorizer, string $surface, ReportTemplate $reportTemplate, RecordAuditEvent $audit): SymfonyResponse
    {
        $this->assertTemplateSurface($reportTemplate, $surface);
        $user = $this->authorizeSurface($authorizer, $request->user(), $surface);
        $this->assertTemplateOffice($reportTemplate, $user);
        DB::transaction(function () use ($reportTemplate, $surface, $audit, $user): void {
            $reportTemplate->delete();
            $audit->handle('report_template.deleted', ['template_id' => $reportTemplate->id, 'surface_key' => $surface], (string) $user->getAuthIdentifier());
        });
        app(DocumentThumbnailService::class)->purge($surface, $reportTemplate->id);

        $redirectRoute = $request->input('return_to') === 'hub'
            ? route('setup.report-templates.index')
            : route('setup.report-templates.surface', ['surface' => $surface]);

        return $request->wantsJson() ? response()->noContent() : redirect()->to($redirectRoute)->with('status', 'Report template deleted.');
    }

    public function thumbnail(
        Request $request,
        CapabilityAuthorizer $authorizer,
        string $surface,
        ReportTemplate $reportTemplate,
        DocumentThumbnailService $thumbnailService,
        MediaStreamResponder $responder
    ): SymfonyResponse {
        $this->assertTemplateSurface($reportTemplate, $surface);
        abort_unless(DocumentSurfaceRegistry::canViewSurface($authorizer, $request->user(), $surface), 403);
        $user = $request->user();
        abort_unless($user !== null, 401);
        $this->assertTemplateOffice($reportTemplate, $user);

        $fingerprint = $thumbnailService->fingerprint($reportTemplate->sourceChecksum());
        $requestedVersion = $request->query('v');
        if ($requestedVersion !== null && $requestedVersion !== $fingerprint) {
            abort(404);
        }

        $cached = $thumbnailService->read($surface, $reportTemplate->id, $fingerprint);
        if ($cached === null) {
            try {
                RenderReportTemplateThumbnailJob::dispatchSync(
                    $surface,
                    $reportTemplate->id,
                    $reportTemplate->sourceChecksum(),
                    $fingerprint,
                    (int) $user->getAuthIdentifier(),
                );
                $cached = $thumbnailService->read($surface, $reportTemplate->id, $fingerprint);
            } catch (\Throwable) {
                // If on-demand render fails, return 404
            }
        }

        if ($cached !== null) {
            $cacheControl = $requestedVersion === $fingerprint
                ? 'private, max-age=31536000, immutable'
                : 'private, no-cache';

            return $responder->inline($request, $cached, 'image/png', $cacheControl, "report-template-{$reportTemplate->id}.png");
        }

        return response('', 404, ['Cache-Control' => 'private, no-store']);
    }

    private function decodeBuilderInput(Request $request): void
    {
        $builder = $request->input('builder_json');
        if (is_string($builder) && trim($builder) !== '') {
            $decoded = json_decode($builder, true);
            if (json_last_error() === JSON_ERROR_NONE && (is_array($decoded) || $decoded === null)) {
                $request->merge(['builder_json' => $decoded]);
                $request->request->set('builder_json', $decoded);
            }
        }

        $selectedLeaves = $request->input('selected_leaves');
        if (is_string($selectedLeaves)) {
            $decodedLeaves = json_decode($selectedLeaves, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decodedLeaves)) {
                $request->merge(['selected_leaves' => $decodedLeaves]);
                $request->request->set('selected_leaves', $decodedLeaves);
            }
        }

        if ($request->has('mounted_slots')) {
            $rawSlots = $request->input('mounted_slots');
            if (is_string($rawSlots)) {
                $trimmed = trim($rawSlots);
                if ($trimmed === '') {
                    $request->merge(['mounted_slots' => []]);
                    $request->request->set('mounted_slots', []);
                } else {
                    $decodedSlots = json_decode($trimmed, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decodedSlots)) {
                        $request->merge(['mounted_slots' => $decodedSlots]);
                        $request->request->set('mounted_slots', $decodedSlots);
                    }
                }
            } elseif ($rawSlots === null) {
                $request->merge(['mounted_slots' => []]);
                $request->request->set('mounted_slots', []);
            }
        }
    }

    /**
     * @param  array<string,mixed>  $builder
     * @param  array<string,mixed>  $sampleContext
     * @return array{pdf_bytes:?string,diagnostics:list<array<string,mixed>>}
     */
    private function renderBrandingPdfPreview(
        DocumentBlueprintCompiler $compiler,
        ComponentRendererRegistry $renderers,
        ReportHtmlContextFiller $htmlFiller,
        PrintRenderer $printRenderer,
        array $builder,
        DocumentSurfaceInterface $surface,
        array $sampleContext,
        string $paperSize,
        string $orientation,
    ): array {
        $compiled = $this->compileBuilder($compiler, $renderers, $builder, $surface);
        if ($compiled['diagnostics'] !== []) {
            return ['pdf_bytes' => null, 'diagnostics' => $compiled['diagnostics']];
        }
        $filledHtml = $htmlFiller->fill($compiled['html'], $this->htmlPreviewContext($sampleContext));
        $wrappedHtml = (new ResultSheetCssService)->wrapForPdf(
            $filledHtml,
            $paperSize,
            $orientation,
            (float) ($compiled['document']['page']['margin_mm'] ?? 12),
        );
        try {
            $pdfBytes = $printRenderer->render($wrappedHtml, [
                'format' => $paperSize,
                'orientation' => $orientation,
            ]);
        } catch (\RuntimeException $exception) {
            abort(422, $exception->getMessage());
        }
        abort_unless(str_starts_with($pdfBytes, "\x25\x50\x44\x46"), 422, 'The branding layout did not produce a valid PDF.');

        return ['pdf_bytes' => $pdfBytes, 'diagnostics' => []];
    }

    /**
     * Fixed-surface blueprints may combine a templated component with renderer-owned overlays.
     *
     * @param  array<string, mixed>  $builder
     * @return array{html: string, document: array<string, mixed>, diagnostics: list<array<string, mixed>>}
     */
    private function compileBuilder(
        DocumentBlueprintCompiler $compiler,
        ComponentRendererRegistry $renderers,
        array $builder,
        DocumentSurfaceInterface $surface,
        bool $requireSurfaceSupportedComponents = true,
    ): array {
        $catalog = $surface->placeholderCatalog();
        $allowedBindings = is_array($catalog['all'] ?? null) ? $catalog['all'] : [];
        if (($builder['branding_layout_version'] ?? null) === 1) {
            $rawDiagnostics = ResultSheetBuilderSchema::diagnostics($builder, null, $allowedBindings);
            if ($rawDiagnostics !== []) {
                return ['html' => '', 'document' => $builder, 'diagnostics' => $rawDiagnostics];
            }
        }
        $document = ResultSheetBuilderSchema::normalize($builder);
        $diagnostics = ResultSheetBuilderSchema::diagnostics($document, null, $allowedBindings);
        $componentCatalog = $this->builderCatalogFor($surface);
        $componentTypesById = [];
        foreach ($document['components'] as $component) {
            if (is_string($component['id'] ?? null) && is_string($component['type'] ?? null)) {
                $componentTypesById[$component['id']] = $component['type'];
            }
        }
        $templateTypes = array_fill_keys(array_keys($document['component_templates']), true);
        $diagnostics = array_values(array_filter(
            $diagnostics,
            static function (array $diagnostic) use ($componentCatalog, $componentTypesById, $renderers, $templateTypes): bool {
                $componentId = $diagnostic['component_id'] ?? null;
                $type = is_string($componentId) ? ($componentTypesById[$componentId] ?? null) : null;
                if (
                    ($diagnostic['code'] ?? null) === 'component_type'
                    && is_string($type)
                    && isset($componentCatalog[$type])
                    && $renderers->has($type)
                ) {
                    return false;
                }

                if (($diagnostic['code'] ?? null) !== 'overlap') {
                    return true;
                }

                if (! preg_match('/Components \\[([^\\]]+)\\] and \\[([^\\]]+)\\]/', $diagnostic['message'] ?? '', $matches)) {
                    return true;
                }

                foreach ([$matches[1], $matches[2]] as $overlappingId) {
                    $overlappingType = $componentTypesById[$overlappingId] ?? null;
                    if (is_string($overlappingType) && isset($templateTypes[$overlappingType])) {
                        return false;
                    }
                }

                return true;
            },
        ));

        foreach ($document['components'] as $component) {
            $componentId = (string) ($component['id'] ?? '');
            $type = (string) ($component['type'] ?? '');
            if ($requireSurfaceSupportedComponents && (! isset($componentCatalog[$type]) || ! $renderers->has($type))) {
                $diagnostics[] = [
                    'code' => 'component_unsupported',
                    'message' => "Component type [{$type}] is not supported by this document surface.",
                    'component_id' => $componentId,
                ];
            }
        }
        if ($diagnostics !== []) {
            return ['html' => '', 'document' => $document, 'diagnostics' => $diagnostics];
        }

        $compiled = $compiler->compile($document);
        if (is_array($compiled)) {
            $diagnostics = array_merge($diagnostics, $compiled['diagnostics'] ?? []);

            return [
                'html' => (string) ($compiled['html'] ?? ''),
                'document' => is_array($compiled['document'] ?? null) ? $compiled['document'] : $document,
                'diagnostics' => $diagnostics,
            ];
        }

        return ['html' => $compiled, 'document' => $document, 'diagnostics' => $diagnostics];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function builderCatalogFor(DocumentSurfaceInterface $surface): array
    {
        $catalog = $surface->componentCatalog();
        $catalog['field'] ??= [
            'label' => 'Information field',
            'description' => 'One permitted value with an editable label.',
            'default_w' => 186,
            'default_h' => 10,
            'default_props' => ['label' => 'Information field', 'binding' => ''],
            'inspector_fields' => ['label', 'binding'],
        ];
        $definition = DocumentSurfaceRegistry::definition($surface->surfaceKey());
        if ($surface->surfaceKey() === 'custom_document'
            || in_array($definition['office'] ?? null, ['registrar', 'guidance', 'admin', 'program'], true)) {
            $catalog['image'] = [
                'label' => 'Image',
                'description' => 'A private PNG or JPEG image.',
                'default_w' => 40,
                'default_h' => 30,
                'default_props' => ['alt' => '', 'fit' => 'contain'],
                'inspector_fields' => ['alt', 'fit'],
            ];
        }

        return $catalog;
    }

    private function pdfIframe(string $pdfBytes): string
    {
        return '<iframe title="Document preview" src="data:application/pdf;base64,'.base64_encode($pdfBytes).'" style="width:100%;height:100%;border:0"></iframe>';
    }

    /**
     * @param  list<string>  $allowedLeaves
     * @param  array<string, mixed>  $placeholderCatalog
     * @return array<string, list<array{placeholder: string, description: string, label?: string, example?: string, aliases?: list<string>}|string>>
     */
    private function placeholderGroups(
        DocumentSurfaceInterface $surface,
        array $allowedLeaves,
        DocumentFieldPolicy $policy,
        int $fieldPolicyVersion,
        array $placeholderCatalog,
    ): array {
        $groups = [
            'institution' => [],
            'summary' => [],
            'applicant' => [],
            'table_rows' => [],
            'signatories' => [],
            'other' => [],
        ];
        $all = is_array($placeholderCatalog['all'] ?? null)
            ? $placeholderCatalog['all']
            : [];
        $institution = ['institution_name', 'institution_code', 'academic_cycle', 'report_date'];
        $summary = ['cutoff_score', 'total_examinees', 'total_passed', 'passing_rate', 'target_quota', 'accepted_count', 'remaining_slots', 'fill_rate'];
        $signatories = ['prepared_by', 'reviewed_by', 'verified_by', 'approved_by'];

        foreach ($all as $key => $label) {
            $reference = is_string($key) ? $key : (is_string($label) ? $label : '');
            if (
                $reference === ''
                || ! $this->isReferenceAllowed($surface, $reference, $allowedLeaves, $policy, $fieldPolicyVersion)
            ) {
                continue;
            }

            $description = is_string($key) && is_string($label)
                ? $label
                : Str::headline($reference);
            $group = str_contains($reference, '.')
                ? 'table_rows'
                : (in_array($reference, $institution, true)
                    ? 'institution'
                    : (in_array($reference, $summary, true)
                        ? 'summary'
                        : (in_array($reference, $signatories, true) ? 'signatories' : 'other')));
            $groups[$group][] = [
                'placeholder' => $reference,
                'label' => $description,
                'description' => $description,
            ];
        }

        if (in_array('last_school_enrolled', $allowedLeaves, true)) {
            $groups['applicant'] = [
                [
                    'placeholder' => 'last_school_enrolled',
                    'label' => 'Last school — full name',
                    'description' => 'Original applicant-entered school name.',
                    'example' => 'Ilocos Sur College',
                ],
                [
                    'placeholder' => 'last_school_short',
                    'label' => 'Last school — abbreviation',
                    'description' => 'Known abbreviation, otherwise generated initials.',
                    'example' => 'Ilocos Sur College → ISC',
                    'aliases' => ['school_short'],
                ],
                [
                    'placeholder' => 'strand_or_prev_course',
                    'label' => 'Strand / previous course — full text',
                    'description' => 'Original saved academic-history text.',
                    'example' => 'Humanities and Social Sciences',
                ],
                [
                    'placeholder' => 'strand_or_prev_course_short',
                    'label' => 'Strand / previous course — abbreviation',
                    'description' => 'Known abbreviation, otherwise generated initials.',
                    'example' => 'Humanities and Social Sciences → HUMSS',
                    'aliases' => ['history_short'],
                ],
                [
                    'placeholder' => 'strand',
                    'label' => 'Strand — original text',
                    'description' => 'Existing raw strand / previous-course value.',
                    'example' => 'Humanities and Social Sciences',
                ],
            ];
        }

        $pagination = [];
        foreach ([
            'page_i' => 'Current page number (1-based)',
            'page_all' => 'Total page count of the document',
            'pg_i' => 'Current page number alias (ISPSC QAD-F032a)',
            'pg_all' => 'Total page count alias (ISPSC QAD-F032a)',
        ] as $reference => $description) {
            if ($this->isReferenceAllowed($surface, $reference, $allowedLeaves, $policy, $fieldPolicyVersion)) {
                $pagination[] = ['placeholder' => $reference, 'description' => $description];
            }
        }
        $groups['Pagination'] = $pagination;

        return $groups;
    }

    /**
     * @param  list<string>  $allowedLeaves
     * @return array<string, mixed>
     */
    private function placeholderCatalogFor(
        DocumentSurfaceInterface $surface,
        array $allowedLeaves,
        DocumentFieldPolicy $policy,
        int $fieldPolicyVersion,
    ): array {
        $catalog = $surface->placeholderCatalog();

        foreach (['required', 'recommended', 'all'] as $key) {
            if (! is_array($catalog[$key] ?? null)) {
                continue;
            }

            $catalog[$key] = array_filter(
                $catalog[$key],
                function (mixed $value, int|string $index) use (
                    $surface,
                    $allowedLeaves,
                    $policy,
                    $fieldPolicyVersion,
                ): bool {
                    $reference = is_string($index) ? $index : (is_string($value) ? $value : '');

                    return $reference !== ''
                        && $this->isReferenceAllowed($surface, $reference, $allowedLeaves, $policy, $fieldPolicyVersion);
                },
                ARRAY_FILTER_USE_BOTH,
            );
        }

        if (is_array($catalog['aliases'] ?? null)) {
            $catalog['aliases'] = array_filter(
                $catalog['aliases'],
                function (mixed $canonical, int|string $alias) use (
                    $surface,
                    $allowedLeaves,
                    $policy,
                    $fieldPolicyVersion,
                ): bool {
                    return is_string($alias)
                        && is_string($canonical)
                        && $this->isReferenceAllowed($surface, $alias, $allowedLeaves, $policy, $fieldPolicyVersion);
                },
                ARRAY_FILTER_USE_BOTH,
            );
        }

        return $catalog;
    }

    /** @param list<string> $allowedLeaves */
    private function isReferenceAllowed(
        DocumentSurfaceInterface $surface,
        string $reference,
        array $allowedLeaves,
        DocumentFieldPolicy $policy,
        int $fieldPolicyVersion,
    ): bool {
        $permissionLeaf = $policy->canonicalReferenceLeafIdForSurface(
            $surface,
            $reference,
            $fieldPolicyVersion,
        );

        return $permissionLeaf !== null && in_array($permissionLeaf, $allowedLeaves, true);
    }

    /**
     * @param  list<string>  $allowedLeaves
     * @param  array<string, mixed>  $placeholderCatalog
     * @param  array<string, mixed>  $placeholderGroups
     * @param  array<string, mixed>  $sampleContext
     * @return array{
     *     schema_version: int,
     *     branches: list<array{
     *         number: int,
     *         id: string,
     *         label: string,
     *         description?: string,
     *         leaves: list<array{id: string, label: string, kind: string, description?: string, data_group: string, example?: string, score_scale?: string}>
     *     }>,
     *     reference_aliases: array<string, string>,
     *     datasets: list<array{
     *         key: string,
     *         label: string,
     *         field_id: string,
     *         columns: list<array{key: string, label: string, example?: string}>,
     *         example_row: array<string, string>
     *     }>
     * }
     */
    private function masterDataCatalogFor(
        DocumentSurfaceInterface $surface,
        array $allowedLeaves,
        DocumentFieldPolicy $policy,
        array $placeholderCatalog,
        array $placeholderGroups,
        array $sampleContext,
    ): array {
        $allowedLeafIds = array_fill_keys($allowedLeaves, true);
        $fieldDetails = [];

        foreach ($placeholderGroups as $group) {
            if (! is_array($group)) {
                continue;
            }

            foreach ($group as $detail) {
                if (! is_array($detail) || ! is_string($detail['placeholder'] ?? null)) {
                    continue;
                }

                $fieldDetails[$detail['placeholder']] = $detail;
                foreach ($detail['aliases'] ?? [] as $alias) {
                    if (is_string($alias)) {
                        $fieldDetails[$alias] = $detail;
                    }
                }
            }
        }

        $branches = [];
        foreach (MasterDataFieldCatalog::branches() as $branch) {
            $leaves = [];
            foreach ($branch['leaves'] as $leaf) {
                if (! isset($allowedLeafIds[$leaf['id']])) {
                    continue;
                }

                $detail = $fieldDetails[$leaf['id']] ?? [];
                $description = $leaf['description'] ?? $detail['description'] ?? null;
                if (is_string($description) && $description !== $leaf['label'] && $description !== $leaf['id']) {
                    $leaf['description'] = $description;
                }

                $leaf['data_group'] = $branch['label'];
                $example = SurfaceDocumentFieldCatalog::sanitizeExample(
                    $detail['example'] ?? $sampleContext[$leaf['id']] ?? null,
                );
                unset($leaf['example']);
                if ($example !== null) {
                    $leaf['example'] = $example;
                }

                $leaves[] = $leaf;
            }

            if ($leaves !== []) {
                $branches[] = [
                    ...$branch,
                    'leaves' => $leaves,
                ];
            }
        }

        $allReferences = is_array($placeholderCatalog['all'] ?? null)
            ? $placeholderCatalog['all']
            : [];
        $references = [];
        $referenceAliases = [];
        foreach ($allReferences as $key => $value) {
            $reference = is_string($key) ? $key : (is_string($value) ? $value : '');
            if ($reference === '') {
                continue;
            }

            $references[$reference] = is_string($key) && is_string($value) ? $value : null;
            $canonical = $policy->canonicalReferenceLeafId($reference);
            if ($canonical !== null && isset($allowedLeafIds[$canonical])) {
                $referenceAliases[$reference] = $canonical;
            }
        }

        foreach ($placeholderCatalog['aliases'] ?? [] as $alias => $canonical) {
            if (is_string($alias) && is_string($canonical) && isset($allowedLeafIds[$canonical])) {
                $referenceAliases[$alias] = $canonical;
            }
        }

        $datasets = [];
        foreach ($surface->repeatingRegions() as $repeatKey) {
            $fieldId = $policy->canonicalReferenceLeafId($repeatKey);
            if ($fieldId === null || ! isset($allowedLeafIds[$fieldId])) {
                continue;
            }

            $columns = [];
            $prefix = $repeatKey.'.';
            foreach ($references as $reference => $label) {
                if (! str_starts_with($reference, $prefix)) {
                    continue;
                }

                $columnKey = substr($reference, strlen($prefix));
                $canonical = $policy->canonicalReferenceLeafId($reference);
                if ($columnKey === '' || $canonical === null || ! isset($allowedLeafIds[$canonical])) {
                    continue;
                }

                $columns[] = [
                    'key' => $columnKey,
                    'label' => $label ?? Str::headline($columnKey),
                ];
            }

            if ($columns === []) {
                continue;
            }

            $sampleRows = $sampleContext[$repeatKey] ?? [];
            $sampleRow = is_array($sampleRows) && is_array($sampleRows[0] ?? null)
                ? $sampleRows[0]
                : [];
            $exampleRow = [];
            foreach ($columns as &$column) {
                $example = SurfaceDocumentFieldCatalog::sanitizeExample($sampleRow[$column['key']] ?? null);
                if ($example !== null) {
                    $column['example'] = $example;
                    $exampleRow[$column['key']] = $example;
                }
            }
            unset($column);

            $datasets[] = [
                'key' => $repeatKey,
                'label' => Str::headline($repeatKey),
                'field_id' => $fieldId,
                'columns' => $columns,
                'example_row' => $exampleRow,
            ];
        }

        return [
            'schema_version' => MasterDataFieldCatalog::SCHEMA_VERSION,
            'branches' => $branches,
            'reference_aliases' => $referenceAliases,
            'datasets' => $datasets,
        ];
    }

    /**
     * @param  list<string>  $allowedLeaves
     * @return array<string, mixed>
     */
    private function sampleContextFor(
        DocumentSurfaceInterface $surface,
        array $allowedLeaves,
        DocumentFieldPolicy $policy,
        int $fieldPolicyVersion = 1,
    ): array {
        $context = $surface->sampleContext();
        if (in_array('last_school_enrolled', $allowedLeaves, true)) {
            $context = array_replace(
                $context,
                TemplateShortValue::fields('Ilocos Sur College', 'Humanities and Social Sciences'),
                [
                    'strand' => 'Humanities and Social Sciences',
                    'strand_or_prev_course' => 'Humanities and Social Sciences',
                ],
            );
        }

        $context = array_replace($context, [
            'page_i' => '1',
            'page_all' => '2',
            'pg_i' => '1',
            'pg_all' => '2',
        ]);
        $allowedLookup = array_fill_keys($allowedLeaves, true);

        return array_filter(
            $context,
            static function (mixed $value, int|string $reference) use (
                $allowedLookup,
                $policy,
                $surface,
                $fieldPolicyVersion,
            ): bool {
                if (! is_string($reference)) {
                    return false;
                }

                $canonical = $policy->canonicalReferenceLeafIdForSurface(
                    $surface,
                    $reference,
                    $fieldPolicyVersion,
                );

                return $canonical !== null && isset($allowedLookup[$canonical]);
            },
            ARRAY_FILTER_USE_BOTH,
        );
    }

    /**
     * Let the renderer fill pagination markers from the generated PDF.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function htmlPreviewContext(array $context): array
    {
        unset($context['page_i'], $context['page_all'], $context['pg_i'], $context['pg_all']);

        return $context;
    }

    /**
     * @param  array<string, mixed>  $sampleContext
     * @param  list<array<string, mixed>>  $repeatingRegions
     */
    private function assertDocxActivationOutput(
        string $sourcePath,
        mixed $expectedChecksum,
        array $sampleContext,
        DocumentSurfaceInterface $surface,
        DocxTemplateFiller $docxFiller,
        LibreOfficeConverter $converter,
    ): void {
        $actualChecksum = is_file($sourcePath) ? hash_file('sha256', $sourcePath) : false;
        if (
            ! is_string($expectedChecksum)
            || $expectedChecksum === ''
            || ! is_string($actualChecksum)
            || ! hash_equals($expectedChecksum, $actualChecksum)
        ) {
            throw ValidationException::withMessages([
                'is_active' => 'The Word source is missing or no longer matches its saved checksum.',
            ]);
        }

        $failure = $this->docxActivationFailure(
            $sourcePath,
            $sampleContext,
            $surface->repeatingRegions(),
            $docxFiller,
            $converter,
        );
        if ($failure !== null) {
            throw ValidationException::withMessages(['is_active' => $failure['message']]);
        }
    }

    /**
     * @param  array<string, mixed>  $sampleContext
     * @param  list<array<string, mixed>>  $repeatingRegions
     * @return array{error: string, message: string, status: int}|null
     */
    private function docxActivationFailure(
        string $sourcePath,
        array $sampleContext,
        array $repeatingRegions,
        DocxTemplateFiller $docxFiller,
        LibreOfficeConverter $converter,
    ): ?array {
        if (! $converter->isAvailable()) {
            return [
                'error' => 'conversion_unavailable',
                'message' => 'Activation is unavailable because the Word-to-PDF converter is not installed or ready. The saved draft is unchanged; retry after conversion is available.',
                'status' => 503,
            ];
        }

        try {
            $filledPath = $docxFiller->fill($sourcePath, $sampleContext, $repeatingRegions);
        } catch (\Throwable $exception) {
            report($exception);

            return [
                'error' => 'docx_fill_failed',
                'message' => 'The Word document could not be filled with its authorized field contract. The draft remains unchanged; correct the source and retry activation.',
                'status' => 422,
            ];
        }

        try {
            $pdfBytes = $converter->convertToPdf($filledPath);
            if (! str_starts_with($pdfBytes, '%PDF-')) {
                throw new \RuntimeException('LibreOffice returned an invalid PDF document.');
            }
        } catch (\Throwable $exception) {
            report($exception);

            return [
                'error' => 'conversion_failed',
                'message' => 'The DOCX could not be converted to PDF for activation. The saved draft and active template are unchanged; correct the source or retry conversion.',
                'status' => 422,
            ];
        } finally {
            if (is_file($filledPath)) {
                unlink($filledPath);
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $definition
     * @return array<string, mixed>
     */
    private function surfaceData(array $definition, DocumentSurfaceInterface $surface): array
    {
        return [
            'surface_key' => $definition['surface_key'],
            'title' => $surface->title(),
            'office' => $definition['office'],
            'office_label' => $definition['office_label'],
            'layout_paradigm' => $surface->layoutParadigm()->value,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function activePack(string $surfaceKey, DocumentSurfaceInterface $surface): array
    {
        $packMeta = method_exists(OfficeDocumentPackCatalog::class, 'forSurface')
            ? OfficeDocumentPackCatalog::forSurface($surfaceKey)
            : [];
        $definition = DocumentSurfaceRegistry::definition($surfaceKey);
        $office = $definition['office'];
        $grain = $packMeta['grain'] ?? (in_array($surfaceKey, ['admission_slip', 'clearance_slip', 'registrar.admission_slip', 'registrar.clearance_slip'], true) ? 'student' : 'cycle_program');
        $grainLabel = $packMeta['grain_label'] ?? MountSlotRegistry::grainLabel($grain);
        $compatibleSlots = MountSlotRegistry::forOffice($office);
        $defaultMountedSlots = $packMeta['default_mounted_slots'] ?? ['analytics_reports_hub'];

        $components = $surface->defaultBlueprint()['components'] ?? [];
        $kpi = collect($components)->firstWhere('type', 'kpi_grid');
        $table = collect($components)->firstWhere('type', 'data_table');

        $title = $surfaceKey === 'course_quota_qualifiers'
            ? 'Registrar — Course Quota Qualifiers Pack'
            : ($packMeta['title'] ?? $surface->title());
        $officeLabel = $surfaceKey === 'course_quota_qualifiers'
            ? 'Registrar Office'
            : ($packMeta['office_label'] ?? $definition['office_label'] ?? 'Office');
        $repeatKey = $surfaceKey === 'course_quota_qualifiers'
            ? 'qualifiers'
            : ($packMeta['repeat_key'] ?? $surface->repeatingRowKey() ?? 'rows');
        $includedPrefix = $surfaceKey === 'course_quota_qualifiers'
            ? 'Registrar — Course Quota Qualifiers'
            : $title;

        return [
            'key' => $packMeta['key'] ?? $surfaceKey,
            'pack_key' => $packMeta['pack_key'] ?? $packMeta['key'] ?? $surfaceKey,
            'title' => $title,
            'office' => $office,
            'office_key' => $office,
            'office_label' => $officeLabel,
            'repeat_key' => $repeatKey,
            'grain' => $grain,
            'grain_label' => $grainLabel,
            'purpose' => $packMeta['purpose'] ?? 'analytics',
            'compatible_slots' => $compatibleSlots,
            'default_mounted_slots' => $defaultMountedSlots,
            'included_packs' => [
                $includedPrefix,
                'Institution Identity',
                'Academic Cycle',
                'Multi-Page Pagination',
            ],
            'columns' => $table['props']['columns'] ?? ($packMeta['columns'] ?? []),
            'metrics' => $kpi['props']['metrics'] ?? ($packMeta['metrics'] ?? []),
        ];
    }

    private function authorizeSurface(CapabilityAuthorizer $authorizer, ?User $user, string $surface): User
    {
        abort_unless(DocumentSurfaceRegistry::has($surface), 404);
        abort_unless(DocumentSurfaceRegistry::canAuthorSurface($authorizer, $user, $surface), 403);
        abort_unless($user !== null, 401);

        return $user;
    }

    private function assertTemplateSurface(ReportTemplate $reportTemplate, string $surface): void
    {
        abort_unless($reportTemplate->surface_key === $surface, 404);
    }

    private function assertTemplateOffice(ReportTemplate $reportTemplate, User $user): void
    {
        if ($reportTemplate->surface_key === 'custom_document') {
            abort_unless(
                $reportTemplate->office === null || $reportTemplate->office === $user->actorScope()->office,
                404,
            );
        }
    }
}
