<?php

declare(strict_types=1);

use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\DocumentTemplate\DocumentSurfaceRegistry;
use App\DocumentTemplate\Rendering\DocumentBlueprintCompiler;
use App\DocumentTemplate\Rendering\DocxTemplateFiller;
use App\DocumentTemplate\Rendering\LibreOfficeConverter;
use App\DocumentTemplate\Rendering\ReportHtmlContextFiller;
use App\DocumentTemplate\Services\ReportTemplateImageAssetService;
use App\Jobs\Printing\AssembleDocumentPrintJob;
use App\Jobs\Printing\PrepareDocumentPrintJob;
use App\Jobs\Printing\RenderDocumentPrintItem;
use App\Models\Foundation\Program;
use App\Models\Printing\PrintJob;
use App\Models\Printing\PrintJobItem;
use App\Models\Reports\ReportTemplate;
use App\Models\Reports\ReportTemplateImageAsset;
use App\Models\User;
use App\Printing\PrintRenderer;
use App\ResultSheet\Rendering\PdfMerger;
use App\Support\SensitiveAssetStore;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpWord\PhpWord;
use Spatie\Permission\Models\Permission;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function (): void {
    seedE2Foundation();
    Storage::fake('local');
});

function reportImagePng(): string
{
    return (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true);
}

test('authorized report image uploads create immutable scoped assets and canonical sources', function (string $uploadPath): void {
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $upload = UploadedFile::fake()->createWithContent('letterhead.png', reportImagePng());

    $response = actingAsAdmissionSupportStaff($this, $guidance)
        ->post($uploadPath, ['image' => $upload])
        ->assertCreated()
        ->assertJsonPath('asset.width', 1)
        ->assertJsonPath('asset.height', 1)
        ->assertJsonPath('asset.label', 'PNG image');

    $asset = ReportTemplateImageAsset::query()->findOrFail($response->json('asset.asset_id'));
    expect($asset->institution_id)->toBe($guidance->actorScope()->institutionId)
        ->and($asset->office)->toBe('guidance')
        ->and($asset->sha256)->toBe(hash('sha256', reportImagePng()))
        ->and(str_ends_with($asset->storage_path, $asset->sha256.'.png'))->toBeTrue()
        ->and(Storage::disk('local')->get($asset->storage_path))->toBe(reportImagePng())
        ->and($response->json('asset.src'))->toStartWith('data:image/png;base64,');
})->with([
    'report variant editor' => ['/setup/report-templates/custom_document/images'],
    'custom document editor' => ['/setup/document-templates/custom_document/images'],
]);
test('uploaded report images are materialized across preview save and edit reopen', function (): void {
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $upload = UploadedFile::fake()->createWithContent('letterhead.png', reportImagePng());
    $uploadResponse = actingAsAdmissionSupportStaff($this, $guidance)
        ->post('/setup/report-templates/custom_document/images', ['image' => $upload])
        ->assertCreated();
    $asset = $uploadResponse->json('asset');
    $document = [
        'branding_layout_version' => 1,
        'layout_paradigm' => 'flow',
        'page' => ['width_mm' => 210, 'height_mm' => 297, 'margin_mm' => 12],
        'components' => [[
            'id' => 'letterhead',
            'type' => 'image',
            'x' => 0,
            'y' => 0,
            'w' => 40,
            'h' => 20,
            'placement' => 'header',
            'branding_group' => 'letterhead',
            'props' => [
                'asset_id' => $asset['asset_id'],
                'src' => 'https://attacker.invalid/forged.png',
                'alt' => 'Letterhead',
                'fit' => 'contain',
            ],
        ]],
    ];
    $saved = actingAsAdmissionSupportStaff($this, $guidance)
        ->postJson(route('setup.report-templates.store', ['surface' => 'custom_document']), [
            'name' => 'Verified image template',
            'mode' => 'html',
            'builder_json' => $document,
            'field_policy_version' => 2,
            'field_selection_explicit' => true,
            'selected_leaves' => [],
            'grain' => 'student',
        ])
        ->assertCreated();
    $template = ReportTemplate::query()->findOrFail($saved->json('id'));

    expect(data_get($template->builder_json, 'components.0.props.src'))->toBe($asset['src'])
        ->and(data_get($template->builder_json, 'components.0.props.sha256'))->toBe($asset['sha256']);

    actingAsAdmissionSupportStaff($this, $guidance)
        ->postJson(route('setup.report-templates.preview', ['surface' => 'custom_document']), [
            'mode' => 'html',
            'template_id' => $template->id,
            'builder_json' => $document,
            'field_policy_version' => 2,
            'field_selection_explicit' => true,
            'selected_leaves' => [],
            'grain' => 'student',
        ])
        ->assertOk()
        ->assertJsonStructure(['html', 'pdf_base64']);
    $oversized = $document;
    $oversized['components'][0]['w'] = 999;
    actingAsAdmissionSupportStaff($this, $guidance)
        ->postJson(route('setup.report-templates.preview', ['surface' => 'custom_document']), [
            'mode' => 'html',
            'template_id' => $template->id,
            'builder_json' => $oversized,
            'field_policy_version' => 2,
            'field_selection_explicit' => true,
            'selected_leaves' => [],
            'grain' => 'student',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('error', 'builder_invalid')
        ->assertJsonStructure(['diagnostics']);
    expect(data_get($template->fresh()->builder_json, 'components.0.w'))->toBe(40);

    actingAsAdmissionSupportStaff($this, $guidance)
        ->get(route('setup.report-templates.edit', [
            'surface' => 'custom_document',
            'reportTemplate' => $template->id,
        ]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('template.builder_json.components.0.props.sha256', $asset['sha256'])
            ->where('document_image_assets.0.asset_id', $asset['asset_id'])
            ->where('document_image_assets.0.sha256', $asset['sha256'])
            ->where('document_image_assets.0.src', $asset['src']));
});
test('report PDF export revalidates pinned private image bytes before compiling', function (): void {
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $authorizer = app(CapabilityAuthorizer::class);
    $image = app(ReportTemplateImageAssetService::class)->store(
        $registrar,
        'course_quota_qualifiers',
        UploadedFile::fake()->createWithContent('letterhead.png', reportImagePng()),
        $authorizer,
    );
    $template = ReportTemplate::query()->create([
        'surface_key' => 'course_quota_qualifiers',
        'name' => 'Private image export check',
        'office' => 'registrar',
        'institution_id' => $registrar->actorScope()->institutionId,
        'grain' => 'cycle_program',
        'selected_leaves' => [],
        'field_selection_explicit' => true,
        'field_policy_version' => 2,
        'mode' => 'html',
        'source_kind' => ReportTemplate::SOURCE_BUILDER,
        'paper_size' => 'a4',
        'orientation' => 'portrait',
        'builder_schema_version' => 1,
        'compiler_version' => 'document-blueprint-1',
        'is_active' => true,
        'created_by_user_id' => $registrar->id,
        'builder_json' => [
            'branding_layout_version' => 1,
            'layout_paradigm' => 'flow',
            'page' => [
                'width_mm' => 210,
                'height_mm' => 297,
                'margin_mm' => 12,
                'paper_size' => 'a4',
                'orientation' => 'portrait',
            ],
            'components' => [[
                'id' => 'letterhead',
                'type' => 'image',
                'w' => 40,
                'h' => 20,
                'placement' => 'header',
                'props' => [
                    'asset_id' => $image['asset_id'],
                    'sha256' => $image['sha256'],
                    'src' => $image['src'],
                    'alt' => '',
                    'fit' => 'contain',
                ],
            ]],
        ],
    ]);

    Storage::disk('local')->put(
        ReportTemplateImageAsset::query()->findOrFail($image['asset_id'])->storage_path,
        'tampered image bytes',
    );

    actingAsAdmissionSupportStaff($this, $registrar)
        ->get(route('reports.export', ['type' => 'course-quota-qualifiers', 'format' => 'pdf']))
        ->assertUnprocessable();

    expect($template->fresh()->builder_json['components'][0]['props']['src'])->toBe($image['src']);
});

test('report image asset storage rejects images above the byte limit', function (): void {
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();

    expect(fn () => app(ReportTemplateImageAssetService::class)->store(
        $guidance,
        'custom_document',
        UploadedFile::fake()->createWithContent('oversized.png', reportImagePng().str_repeat('x', 2097152)),
        app(CapabilityAuthorizer::class),
    ))->toThrow(HttpException::class);
});
test('report image storage rejects truncated PNG and JPEG payloads', function (): void {
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $service = app(ReportTemplateImageAssetService::class);
    $authorizer = app(CapabilityAuthorizer::class);

    foreach ([
        UploadedFile::fake()->createWithContent('truncated.png', substr(reportImagePng(), 0, 33)),
        UploadedFile::fake()->createWithContent('truncated.jpg', "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00"),
    ] as $image) {
        expect(fn () => $service->store($guidance, 'custom_document', $image, $authorizer))
            ->toThrow(HttpException::class);
    }
});

test('report image uploads reject invalid image signatures and unauthorised actors', function (): void {
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    actingAsAdmissionSupportStaff($this, $guidance)
        ->post('/setup/report-templates/custom_document/images', [
            'image' => UploadedFile::fake()->createWithContent('fake.png', '<svg onload="alert(1)"></svg>'),
        ])
        ->assertUnprocessable();

    $unscoped = User::factory()->create();
    $this->actingAs($unscoped)
        ->post('/setup/report-templates/custom_document/images', [
            'image' => UploadedFile::fake()->createWithContent('image.png', reportImagePng()),
        ])
        ->assertForbidden();
});

test('versioned documents reject unregistered sources and foreign-office asset identifiers', function (): void {
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $service = app(ReportTemplateImageAssetService::class);
    $authorizer = app(CapabilityAuthorizer::class);
    $asset = $service->store(
        $guidance,
        'custom_document',
        UploadedFile::fake()->createWithContent('letterhead.png', reportImagePng()),
        $authorizer,
    );
    $document = [
        'branding_layout_version' => 1,
        'layout_paradigm' => 'flow',
        'components' => [[
            'id' => 'letterhead',
            'type' => 'image',
            'props' => ['asset_id' => $asset['asset_id'], 'src' => 'https://attacker.invalid/image.png'],
        ]],
    ];

    $materialized = $service->materialize($guidance, 'custom_document', $document, $authorizer);
    expect($materialized['components'][0]['props']['src'])->toStartWith('data:image/png;base64,')
        ->and($materialized['components'][0]['props']['src'])->not->toBe('https://attacker.invalid/image.png');

    $unregistered = $document;
    unset($unregistered['components'][0]['props']['asset_id']);
    expect(fn () => $service->validateDocument($guidance, 'custom_document', $unregistered, $authorizer))
        ->toThrow(ValidationException::class);

    expect(fn () => $service->validateDocument($registrar, 'custom_document', $document, $authorizer))
        ->toThrow(HttpException::class);
});
test('print-only viewers materialize office images only while current surface authority remains', function (): void {
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $viewer = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $viewer->syncRoles([]);
    $viewer->syncPermissions([]);
    $viewer->givePermissionTo(Permission::findOrCreate(CapabilityCatalog::REGISTRAR_APPLICATIONS_VIEW, 'web'));
    $viewer = User::query()->findOrFail($viewer->id);
    $authorizer = app(CapabilityAuthorizer::class);
    expect(DocumentSurfaceRegistry::canViewSurface($authorizer, $viewer, 'admission_slip'))
        ->toBeTrue()
        ->and(DocumentSurfaceRegistry::canAuthorSurface($authorizer, $viewer, 'admission_slip'))
        ->toBeFalse();

    $service = app(ReportTemplateImageAssetService::class);
    $asset = $service->store(
        $registrar,
        'admission_slip',
        UploadedFile::fake()->createWithContent('letterhead.png', reportImagePng()),
        $authorizer,
    );
    $document = [
        'branding_layout_version' => 1,
        'layout_paradigm' => 'flow',
        'components' => [[
            'id' => 'letterhead',
            'type' => 'image',
            'props' => ['asset_id' => $asset['asset_id']],
        ]],
    ];
    $materialized = $service->materialize(
        $viewer,
        'admission_slip',
        $document,
        $authorizer,
        $registrar->actorScope()->institutionId,
        'registrar',
        true,
    );
    expect($materialized['components'][0]['props']['sha256'])->toBe($asset['sha256']);

    $viewer->revokePermissionTo(CapabilityCatalog::REGISTRAR_APPLICATIONS_VIEW);
    expect(fn () => $service->materialize(
        $viewer,
        'admission_slip',
        $document,
        $authorizer,
        $registrar->actorScope()->institutionId,
        'registrar',
        true,
    ))->toThrow(HttpException::class);
});
test('thumbnail rendering uses the current authorized viewer instead of the original creator', function (): void {
    $creator = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $viewer = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $viewer->syncRoles([]);
    $viewer->syncPermissions([]);
    $viewer->givePermissionTo(Permission::findOrCreate(CapabilityCatalog::REGISTRAR_APPLICATIONS_VIEW, 'web'));
    $viewer = User::query()->findOrFail($viewer->id);
    $image = app(ReportTemplateImageAssetService::class)->store(
        $creator,
        'admission_slip',
        UploadedFile::fake()->createWithContent('letterhead.png', reportImagePng()),
        app(CapabilityAuthorizer::class),
    );
    $template = ReportTemplate::query()->create([
        'surface_key' => 'admission_slip',
        'name' => 'Thumbnail viewer authority',
        'office' => 'registrar',
        'institution_id' => $creator->actorScope()->institutionId,
        'grain' => 'student',
        'selected_leaves' => [],
        'field_selection_explicit' => true,
        'field_policy_version' => 2,
        'mode' => 'html',
        'source_kind' => ReportTemplate::SOURCE_BUILDER,
        'paper_size' => 'a4',
        'orientation' => 'portrait',
        'builder_schema_version' => 1,
        'compiler_version' => 'document-blueprint-1',
        'created_by_user_id' => $creator->id,
        'builder_json' => [
            'branding_layout_version' => 1,
            'layout_paradigm' => 'flow',
            'page' => [
                'width_mm' => 210,
                'height_mm' => 297,
                'margin_mm' => 12,
                'paper_size' => 'a4',
                'orientation' => 'portrait',
            ],
            'components' => [[
                'id' => 'letterhead',
                'type' => 'image',
                'w' => 40,
                'h' => 20,
                'placement' => 'header',
                'props' => [
                    'asset_id' => $image['asset_id'],
                    'sha256' => $image['sha256'],
                    'src' => $image['src'],
                    'alt' => '',
                    'fit' => 'contain',
                ],
            ]],
        ],
    ]);
    $creator->syncRoles([]);
    $creator->syncPermissions([]);

    actingAsAdmissionSupportStaff($this, $viewer)
        ->get(route('setup.report-templates.thumbnail', [
            'surface' => 'admission_slip',
            'reportTemplate' => $template->id,
        ]))
        ->assertOk();
});
test('queued document jobs pin one template snapshot and its image hashes', function (): void {
    Storage::fake('sensitive');
    Bus::fake();
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $service = app(ReportTemplateImageAssetService::class);
    $authorizer = app(CapabilityAuthorizer::class);
    $imageA = $service->store(
        $registrar,
        'admission_slip',
        UploadedFile::fake()->createWithContent('first.png', reportImagePng()),
        $authorizer,
    );
    $document = [
        'branding_layout_version' => 1,
        'layout_paradigm' => 'flow',
        'page' => [
            'width_mm' => 210,
            'height_mm' => 297,
            'margin_mm' => 12,
            'paper_size' => 'a4',
            'orientation' => 'portrait',
        ],
        'components' => [
            [
                'id' => 'letterhead',
                'type' => 'image',
                'w' => 40,
                'h' => 20,
                'placement' => 'header',
                'branding_group' => 'letterhead',
                'props' => [
                    'asset_id' => $imageA['asset_id'],
                    'sha256' => $imageA['sha256'],
                    'src' => $imageA['src'],
                    'alt' => '',
                    'fit' => 'contain',
                ],
            ],
            [
                'id' => 'brand-copy',
                'type' => 'text',
                'w' => 120,
                'h' => 10,
                'placement' => 'header',
                'branding_group' => 'letterhead',
                'props' => ['text' => 'Snapshot branding A'],
            ],
            [
                'id' => 'applicant-name',
                'type' => 'field',
                'w' => 100,
                'h' => 10,
                'props' => ['label' => 'Applicant', 'binding' => 'applicant_name'],
            ],
        ],
    ];
    $template = ReportTemplate::query()->create([
        'surface_key' => 'admission_slip',
        'name' => 'Queued image snapshot',
        'office' => 'registrar',
        'institution_id' => null,
        'grain' => 'student',
        'selected_leaves' => [],
        'field_selection_explicit' => true,
        'field_policy_version' => 2,
        'mode' => 'html',
        'source_kind' => ReportTemplate::SOURCE_BUILDER,
        'paper_size' => 'a4',
        'orientation' => 'portrait',
        'builder_schema_version' => 1,
        'compiler_version' => 'document-blueprint-1',
        'created_by_user_id' => $registrar->id,
        'builder_json' => $document,
    ]);
    $firstAttempt = submitSyntheticApplicant('queued-report-snapshot-a@example.test', 'Snapshot A')['attempt'];
    $secondAttempt = submitSyntheticApplicant('queued-report-snapshot-b@example.test', 'Snapshot B')['attempt'];

    actingAsAdmissionSupportStaff($this, $registrar)
        ->postJson(route('document-printing.render'), [
            'template_id' => $template->id,
            'attempt_ids' => [$firstAttempt->id, $secondAttempt->id],
        ])
        ->assertAccepted();

    $job = PrintJob::query()->where('requested_by_user_id', $registrar->id)->latest('id')->firstOrFail();
    $snapshot = $job->pinned_input_json['template_snapshot'];
    expect($snapshot['template_id'])->toBe($template->id)
        ->and($job->pinned_input_json['institution_id'])->toBe($registrar->actorScope()->institutionId)
        ->and($snapshot['asset_hashes'])->toBe([$imageA['asset_id'] => $imageA['sha256']])
        ->and(data_get($snapshot, 'attributes.builder_json.components.0.props.src'))->toBeNull();

    $imageB = $service->store(
        $registrar,
        'admission_slip',
        UploadedFile::fake()->image('second.png', 2, 2),
        $authorizer,
    );
    $replacement = $template->builder_json;
    $replacement['components'][0]['props']['asset_id'] = $imageB['asset_id'];
    $replacement['components'][0]['props']['sha256'] = $imageB['sha256'];
    $replacement['components'][0]['props']['src'] = $imageB['src'];
    $template->forceFill(['builder_json' => $replacement])->save();

    expect($job->fresh()->pinned_input_json['template_snapshot']['asset_hashes'])
        ->toBe([$imageA['asset_id'] => $imageA['sha256']]);

    $template->delete();
    (new PrepareDocumentPrintJob($job))->handle();
    $items = PrintJobItem::query()->where('print_job_id', $job->id)->orderBy('item_index')->get();
    expect($items)->toHaveCount(2);
    $expectedApplicantNames = [$firstAttempt, $secondAttempt];
    $expectedApplicantNames = array_map(
        static function ($attempt): string {
            $identity = $attempt->identity()->firstOrFail();

            return trim((string) $identity->first_name.' '.(string) $identity->last_name);
        },
        $expectedApplicantNames,
    );
    $renderedHtml = [];
    $renderer = Mockery::mock(PrintRenderer::class);
    $renderer->shouldReceive('render')->twice()->andReturnUsing(function (string $html, array $options = []) use (&$renderedHtml): string {
        $renderedHtml[] = $html;

        return "%PDF-1.7\nSnapshot rendered\n%%EOF";
    });
    foreach ($items as $index => $item) {
        $renderJob = new RenderDocumentPrintItem(
            (int) $job->id,
            (int) $item->id,
            (int) $template->id,
            ['grain' => 'student', 'attempt_id' => (int) $item->admission_attempt_id],
        );
        $renderJob->handle(
            app(ReportHtmlContextFiller::class),
            app(DocxTemplateFiller::class),
            app(LibreOfficeConverter::class),
            $renderer,
            app(DocumentBlueprintCompiler::class),
            app(SensitiveAssetStore::class),
            $service,
            $authorizer,
        );
        expect($renderedHtml[$index])->toContain($imageA['src'])
            ->and($renderedHtml[$index])->toContain('Snapshot branding A')
            ->and($renderedHtml[$index])->toContain($expectedApplicantNames[$index])
            ->and($renderedHtml[$index])->not->toContain($imageB['src']);
    }
    expect($items->every(fn (PrintJobItem $item): bool => $item->fresh()->status === PrintJobItem::STATUS_READY))
        ->toBeTrue();
});
test('queued Word snapshots survive template source replacement and deletion', function (): void {
    Storage::fake('sensitive');
    Bus::fake();
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $sourceA = 'immutable queued Word source A';
    $checksumA = hash('sha256', $sourceA);
    $template = ReportTemplate::query()->create([
        'surface_key' => 'course_quota_qualifiers',
        'name' => 'Pinned Word source',
        'office' => 'registrar',
        'grain' => 'cycle_program',
        'mode' => 'docx',
        'source_kind' => ReportTemplate::SOURCE_DOCX,
        'document_extension' => 'docx',
        'document_checksum' => $checksumA,
        'paper_size' => 'a4',
        'orientation' => 'portrait',
        'created_by_user_id' => $registrar->id,
    ]);
    $pathA = "report-templates/course_quota_qualifiers/{$template->id}_{$checksumA}.docx";
    Storage::disk('local')->put($pathA, $sourceA);
    $template->forceFill(['document_path' => $pathA])->save();
    $attributes = [
        'surface_key' => $template->surface_key,
        'name' => $template->name,
        'institution_id' => null,
        'office' => $template->office,
        'mode' => $template->mode,
        'source_kind' => $template->source_kind,
        'paper_size' => $template->paper_size,
        'orientation' => $template->orientation,
        'document_path' => $pathA,
        'document_checksum' => $checksumA,
        'document_extension' => 'docx',
        'content' => null,
        'compiled_html' => null,
        'builder_schema_version' => null,
        'compiler_version' => null,
        'builder_json' => null,
        'grain' => 'cycle_program',
        'selected_leaves' => [],
        'field_selection_explicit' => false,
        'field_policy_version' => 1,
    ];
    $sourceChecksum = $template->sourceChecksum();
    $job = PrintJob::query()->create([
        'artifact_type' => PrintJob::ARTIFACT_OFFICE_DOCUMENT,
        'scope_type' => 'cycle_program',
        'scope_id' => 1,
        'status' => PrintJob::STATUS_RENDERING,
        'requested_by_user_id' => $registrar->id,
        'progress_total' => 1,
        'progress_done' => 0,
        'pinned_input_json' => [
            'template_id' => $template->id,
            'surface_key' => 'course_quota_qualifiers',
            'institution_id' => $registrar->actorScope()->institutionId,
            'template_snapshot' => [
                'template_id' => $template->id,
                'source_checksum' => $sourceChecksum,
                'asset_hashes' => [],
                'attributes' => $attributes,
            ],
        ],
    ]);
    $item = $job->items()->create([
        'item_key' => 'cycle_program:all:all',
        'work_unit_type' => 'cycle_program',
        'item_index' => 0,
        'status' => PrintJobItem::STATUS_QUEUED,
    ]);

    actingAsAdmissionSupportStaff($this, $registrar)
        ->putJson(route('setup.report-templates.update', [
            'surface' => 'course_quota_qualifiers',
            'reportTemplate' => $template->id,
        ]), [
            'name' => 'Replacement HTML source',
            'mode' => 'html',
            'content' => '<p>Replacement source B</p>',
            'selected_leaves' => [],
            'field_selection_explicit' => true,
            'field_policy_version' => 1,
            'grain' => 'cycle_program',
            'expected_lock_version' => 1,
        ])->assertOk();
    expect($template->fresh()->document_path)->toBeNull();
    actingAsAdmissionSupportStaff($this, $registrar)
        ->delete(route('setup.report-templates.destroy', [
            'surface' => 'course_quota_qualifiers',
            'reportTemplate' => $template->id,
        ]))
        ->assertRedirect();
    expect(Storage::disk('local')->get($pathA))->toBe($sourceA);

    $filledPath = Storage::disk('local')->path('report-templates/filled/frozen.docx');
    Storage::disk('local')->put('report-templates/filled/frozen.docx', 'filled document');
    $docxFiller = Mockery::mock(DocxTemplateFiller::class);
    $docxFiller->shouldReceive('fill')->once()->withArgs(
        static fn (string $sourcePath, array $context, array $regions): bool => file_get_contents($sourcePath) === $sourceA,
    )->andReturn($filledPath);
    $converter = Mockery::mock(LibreOfficeConverter::class);
    $converter->shouldReceive('isAvailable')->once()->andReturnTrue();
    $converter->shouldReceive('convertToPdf')->once()->andReturn("%PDF-1.7\nFrozen Word output\n%%EOF");

    $renderJob = new RenderDocumentPrintItem(
        (int) $job->id,
        (int) $item->id,
        (int) $template->id,
        ['grain' => 'cycle_program', 'cycle_id' => null, 'program_code' => null],
    );
    $renderJob->handle(
        app(ReportHtmlContextFiller::class),
        $docxFiller,
        $converter,
        app(PrintRenderer::class),
        app(DocumentBlueprintCompiler::class),
        app(SensitiveAssetStore::class),
        app(ReportTemplateImageAssetService::class),
        app(CapabilityAuthorizer::class),
    );

    expect($item->fresh()->status)->toBe(PrintJobItem::STATUS_READY);
});
test('ready office PDFs remain view-scoped for requesters and print-only viewers', function (): void {
    Storage::fake('sensitive');
    $requester = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $viewer = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $viewer->syncRoles([]);
    $viewer->syncPermissions([]);
    $viewer->givePermissionTo(Permission::findOrCreate(CapabilityCatalog::REGISTRAR_APPLICATIONS_VIEW, 'web'));
    $bytes = "%PDF-1.7\nPinned office artifact\n%%EOF";
    $assetStore = app(SensitiveAssetStore::class);
    $path = $assetStore->store($bytes, 'print-jobs/private-view-check.pdf');
    $institutionId = $requester->actorScope()->institutionId;
    $job = PrintJob::query()->create([
        'artifact_type' => PrintJob::ARTIFACT_OFFICE_DOCUMENT,
        'scope_type' => 'student',
        'scope_id' => 1,
        'status' => PrintJob::STATUS_READY,
        'requested_by_user_id' => $requester->id,
        'progress_total' => 1,
        'progress_done' => 1,
        'file_path' => $path,
        'file_checksum' => $assetStore->hmac($bytes),
        'completed_at' => now(),
        'pinned_input_json' => [
            'template_id' => 9001,
            'surface_key' => 'admission_slip',
            'institution_id' => $institutionId,
            'attempt_ids' => [],
            'template_snapshot' => [
                'template_id' => 9001,
                'source_checksum' => str_repeat('a', 64),
                'asset_hashes' => [],
                'attributes' => [
                    'surface_key' => 'admission_slip',
                    'institution_id' => $institutionId,
                    'office' => 'registrar',
                    'grain' => 'student',
                ],
            ],
        ],
    ]);

    actingAsAdmissionSupportStaff($this, $viewer)
        ->get(route('document-printing.jobs.download', ['job' => $job->id]))
        ->assertOk()
        ->assertContent($bytes);

    $requester->syncRoles([]);
    $requester->syncPermissions([]);
    actingAsAdmissionSupportStaff($this, $requester)
        ->get(route('document-printing.jobs.download', ['job' => $job->id]))
        ->assertForbidden();
    actingAsAdmissionSupportStaff($this, $requester)
        ->postJson(route('document-printing.jobs.mark-printed', ['job' => $job->id]))
        ->assertForbidden();
});
test('queued Word program reports pin server scope and render only within that snapshot', function (): void {
    Storage::fake('sensitive');
    Bus::fake();
    $requester = User::query()->where('email', 'program.head.bsit@nexiam.test')->firstOrFail();
    $initialProgramCodes = $requester->actorScope()->programCodes;
    expect($initialProgramCodes)->not->toBeEmpty();
    $extraProgramCode = Program::query()
        ->where('institution_id', $requester->actorScope()->institutionId)
        ->where('is_active', true)
        ->whereNotIn('code', $initialProgramCodes)
        ->value('code');
    expect($extraProgramCode)->toBeString();
    $template = ReportTemplate::query()->create([
        'surface_key' => 'college_program_quota_summary',
        'name' => 'Pinned program Word report',
        'office' => 'program',
        'institution_id' => $requester->actorScope()->institutionId,
        'grain' => 'cycle_program',
        'mode' => 'docx',
        'source_kind' => ReportTemplate::SOURCE_DOCX,
        'document_extension' => 'docx',
        'document_checksum' => hash('sha256', 'program Word source'),
        'paper_size' => 'a4',
        'orientation' => 'portrait',
        'created_by_user_id' => $requester->id,
    ]);
    $sourcePath = "report-templates/college_program_quota_summary/{$template->id}_{$template->document_checksum}.docx";
    Storage::disk('local')->put($sourcePath, 'program Word source');
    $template->forceFill(['document_path' => $sourcePath])->save();

    actingAsAdmissionSupportStaff($this, $requester)
        ->postJson(route('document-printing.render'), [
            'template_id' => $template->id,
            'authorized_program_codes' => [$extraProgramCode],
        ])
        ->assertAccepted();
    actingAsAdmissionSupportStaff($this, $requester)
        ->postJson(route('document-printing.render'), [
            'template_id' => $template->id,
            'program_code' => $extraProgramCode,
            'authorized_program_codes' => [$extraProgramCode],
        ])
        ->assertForbidden();
    $job = PrintJob::query()->where('requested_by_user_id', $requester->id)->latest('id')->firstOrFail();
    $pinnedCodes = $job->pinned_input_json['authorization_scope']['program_codes'];
    expect($pinnedCodes)->toBe($initialProgramCodes)
        ->not->toContain($extraProgramCode);

    (new PrepareDocumentPrintJob($job))->handle();
    $item = $job->items()->firstOrFail();
    $profile = $requester->staffProfile()->firstOrFail();
    $profile->update(['program_codes' => [...($profile->program_codes ?? []), $extraProgramCode]]);
    expect($requester->fresh()->actorScope()->programCodes)->toContain($extraProgramCode);

    $filledPath = Storage::disk('local')->path('report-templates/filled/program-authority.docx');
    Storage::disk('local')->put('report-templates/filled/program-authority.docx', 'filled document');
    $renderedContext = null;
    $docxFiller = Mockery::mock(DocxTemplateFiller::class);
    $docxFiller->shouldReceive('fill')->once()->andReturnUsing(
        function (string $source, array $context, array $regions) use (&$renderedContext, $filledPath): string {
            $renderedContext = $context;

            return $filledPath;
        },
    );
    $converter = Mockery::mock(LibreOfficeConverter::class);
    $converter->shouldReceive('isAvailable')->once()->andReturnTrue();
    $converter->shouldReceive('convertToPdf')->once()->andReturn("%PDF-1.7\nPinned program output\n%%EOF");

    (new RenderDocumentPrintItem(
        (int) $job->id,
        (int) $item->id,
        (int) $template->id,
        ['grain' => 'cycle_program', 'cycle_id' => null, 'program_code' => null],
    ))->handle(
        app(ReportHtmlContextFiller::class),
        $docxFiller,
        $converter,
        app(PrintRenderer::class),
        app(DocumentBlueprintCompiler::class),
        app(SensitiveAssetStore::class),
        app(ReportTemplateImageAssetService::class),
        app(CapabilityAuthorizer::class),
    );

    $renderedCodes = collect($renderedContext['programs'])->pluck('program_code')->all();
    expect($renderedCodes)->toContain($initialProgramCodes[0])
        ->not->toContain($extraProgramCode)
        ->and($item->fresh()->status)->toBe(PrintJobItem::STATUS_READY);
});

test('program print job status artifact and receipt are denied after assignment revocation', function (): void {
    Storage::fake('sensitive');
    $requester = User::query()->where('email', 'program.head.bsit@nexiam.test')->firstOrFail();
    $programCodes = $requester->actorScope()->programCodes;
    expect($programCodes)->not->toBeEmpty();
    $bytes = "%PDF-1.7\nPinned program artifact\n%%EOF";
    $assetStore = app(SensitiveAssetStore::class);
    $path = $assetStore->store($bytes, 'print-jobs/program-authority-check.pdf');
    $institutionId = $requester->actorScope()->institutionId;
    $job = PrintJob::query()->create([
        'artifact_type' => PrintJob::ARTIFACT_OFFICE_DOCUMENT,
        'scope_type' => 'cycle_program',
        'scope_id' => 1,
        'status' => PrintJob::STATUS_READY,
        'requested_by_user_id' => $requester->id,
        'progress_total' => 1,
        'progress_done' => 1,
        'file_path' => $path,
        'file_checksum' => $assetStore->hmac($bytes),
        'completed_at' => now(),
        'pinned_input_json' => [
            'template_id' => 9001,
            'surface_key' => 'college_program_quota_summary',
            'institution_id' => $institutionId,
            'authorization_scope' => ['office' => 'program', 'program_codes' => $programCodes],
            'template_snapshot' => [
                'template_id' => 9001,
                'source_checksum' => str_repeat('a', 64),
                'asset_hashes' => [],
                'attributes' => [
                    'surface_key' => 'college_program_quota_summary',
                    'institution_id' => $institutionId,
                    'office' => 'program',
                    'grain' => 'cycle_program',
                ],
            ],
        ],
    ]);

    actingAsAdmissionSupportStaff($this, $requester)
        ->get(route('document-printing.jobs.status', ['job' => $job->id]))
        ->assertOk();
    actingAsAdmissionSupportStaff($this, $requester)
        ->get(route('document-printing.jobs.download', ['job' => $job->id]))
        ->assertOk()
        ->assertContent($bytes);
    actingAsAdmissionSupportStaff($this, $requester)
        ->postJson(route('document-printing.jobs.mark-printed', ['job' => $job->id]))
        ->assertOk();

    $requester->staffProfile()->update(['program_codes' => []]);
    actingAsAdmissionSupportStaff($this, $requester)
        ->get(route('document-printing.jobs.status', ['job' => $job->id]))
        ->assertForbidden();
    actingAsAdmissionSupportStaff($this, $requester)
        ->get(route('document-printing.jobs.download', ['job' => $job->id]))
        ->assertForbidden();
    actingAsAdmissionSupportStaff($this, $requester)
        ->postJson(route('document-printing.jobs.mark-printed', ['job' => $job->id]))
        ->assertForbidden();
});

test('legacy program print jobs without a pinned program scope fail closed', function (): void {
    $requester = User::query()->where('email', 'program.head.bsit@nexiam.test')->firstOrFail();
    $job = PrintJob::query()->create([
        'artifact_type' => PrintJob::ARTIFACT_OFFICE_DOCUMENT,
        'scope_type' => 'cycle_program',
        'scope_id' => 1,
        'status' => PrintJob::STATUS_QUEUED,
        'requested_by_user_id' => $requester->id,
        'progress_total' => 1,
        'progress_done' => 0,
        'pinned_input_json' => [
            'template_id' => 9002,
            'surface_key' => 'college_program_quota_summary',
            'institution_id' => $requester->actorScope()->institutionId,
            'template_snapshot' => [
                'template_id' => 9002,
                'source_checksum' => str_repeat('b', 64),
                'asset_hashes' => [],
                'attributes' => [
                    'surface_key' => 'college_program_quota_summary',
                    'institution_id' => $requester->actorScope()->institutionId,
                    'office' => 'program',
                    'grain' => 'cycle_program',
                ],
            ],
        ],
    ]);

    actingAsAdmissionSupportStaff($this, $requester)
        ->get(route('document-printing.jobs.status', ['job' => $job->id]))
        ->assertForbidden();
});

test('preparation redelivery keeps item identity and settled progress while recovering pending work', function (): void {
    Bus::fake();
    $requester = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $job = PrintJob::query()->create([
        'artifact_type' => PrintJob::ARTIFACT_OFFICE_DOCUMENT,
        'scope_type' => 'cycle_program',
        'scope_id' => 1,
        'status' => PrintJob::STATUS_RENDERING,
        'requested_by_user_id' => $requester->id,
        'progress_total' => 1,
        'progress_done' => 0,
        'pinned_input_json' => [
            'template_id' => 9003,
            'surface_key' => 'course_quota_qualifiers',
            'cycle_id' => null,
            'program_code' => 'BSIT',
            'template_snapshot' => [
                'template_id' => 9003,
                'attributes' => ['grain' => 'cycle_program'],
            ],
        ],
    ]);
    $item = $job->items()->create([
        'item_key' => 'cycle_program:all:BSIT',
        'work_unit_type' => 'cycle_program',
        'item_index' => 0,
        'status' => PrintJobItem::STATUS_QUEUED,
    ]);

    (new PrepareDocumentPrintJob($job))->handle();

    Bus::assertBatched(fn ($batch): bool => $batch->jobs->count() === 1
        && $batch->jobs->first() instanceof RenderDocumentPrintItem
        && $batch->jobs->first()->itemId === $item->id);
    expect($job->items()->count())->toBe(1)
        ->and($item->fresh()->item_key)->toBe('cycle_program:all:BSIT')
        ->and($item->fresh()->status)->toBe(PrintJobItem::STATUS_QUEUED);

    $item->update([
        'status' => PrintJobItem::STATUS_READY,
        'file_path' => 'print-artifacts/tmp/settled.pdf',
        'file_checksum' => str_repeat('c', 64),
    ]);
    $job->update(['progress_done' => 1]);
    Bus::fake();

    (new PrepareDocumentPrintJob($job))->handle();

    Bus::assertNothingBatched();
    expect($job->items()->count())->toBe(1)
        ->and($job->items()->first()->id)->toBe($item->id)
        ->and($item->fresh()->status)->toBe(PrintJobItem::STATUS_READY)
        ->and($job->fresh()->progress_total)->toBe(1)
        ->and($job->fresh()->progress_done)->toBe(1);
});

test('document assembly is idempotent and rejects an unexpected item set', function (): void {
    Storage::fake('sensitive');
    $requester = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $assetStore = app(SensitiveAssetStore::class);
    $itemBytes = app(PrintRenderer::class)->render('<p>Rendered item</p>');
    $itemPath = $assetStore->store($itemBytes, 'print-artifacts/tmp/assembly-idempotency.pdf');
    $job = PrintJob::query()->create([
        'artifact_type' => PrintJob::ARTIFACT_OFFICE_DOCUMENT,
        'scope_type' => 'cycle_program',
        'scope_id' => 1,
        'status' => PrintJob::STATUS_RENDERING,
        'requested_by_user_id' => $requester->id,
        'progress_total' => 1,
        'progress_done' => 1,
    ]);
    $item = $job->items()->create([
        'item_key' => 'cycle_program:all:all',
        'work_unit_type' => 'cycle_program',
        'item_index' => 0,
        'status' => PrintJobItem::STATUS_READY,
        'file_path' => $itemPath,
        'file_checksum' => $assetStore->hmac($itemBytes),
    ]);
    $assembly = new AssembleDocumentPrintJob((int) $job->id);
    $merger = app(PdfMerger::class);

    $assembly->handle($merger, $assetStore);
    $readyPath = $job->fresh()->file_path;
    $assembly->handle($merger, $assetStore);

    expect($job->fresh()->status)->toBe(PrintJob::STATUS_READY)
        ->and($job->fresh()->file_path)->toBe($readyPath)
        ->and($item->fresh()->status)->toBe(PrintJobItem::STATUS_READY)
        ->and($assetStore->read($readyPath, $job->fresh()->file_checksum))->toBe($itemBytes);

    $racingJob = PrintJob::query()->create([
        'artifact_type' => PrintJob::ARTIFACT_OFFICE_DOCUMENT,
        'scope_type' => 'cycle_program',
        'scope_id' => 2,
        'status' => PrintJob::STATUS_RENDERING,
        'requested_by_user_id' => $requester->id,
        'progress_total' => 1,
        'progress_done' => 1,
    ]);
    $racingPath = $assetStore->store($itemBytes, 'print-artifacts/tmp/assembly-race.pdf');
    $racingJob->items()->create([
        'item_key' => 'cycle_program:all:first',
        'work_unit_type' => 'cycle_program',
        'item_index' => 0,
        'status' => PrintJobItem::STATUS_READY,
        'file_path' => $racingPath,
        'file_checksum' => $assetStore->hmac($itemBytes),
    ]);
    $lateItemInserted = false;
    $racingJobId = (int) $racingJob->id;
    DB::listen(function (QueryExecuted $query) use (&$lateItemInserted, $racingJob, $racingJobId, $assetStore, $itemBytes): void {
        if ($lateItemInserted
            || ! str_contains(strtolower($query->sql), 'print_job_items')
            || ! in_array($racingJobId, array_map('intval', $query->bindings), true)) {
            return;
        }
        $lateItemInserted = true;
        $latePath = $assetStore->store($itemBytes, 'print-artifacts/tmp/assembly-race-late.pdf');
        $racingJob->items()->create([
            'item_key' => 'cycle_program:all:late',
            'work_unit_type' => 'cycle_program',
            'item_index' => 1,
            'status' => PrintJobItem::STATUS_READY,
            'file_path' => $latePath,
            'file_checksum' => $assetStore->hmac($itemBytes),
        ]);
    });

    expect(fn () => (new AssembleDocumentPrintJob((int) $racingJob->id))->handle($merger, $assetStore))
        ->toThrow(RuntimeException::class, 'document_items_not_settled');
    expect($lateItemInserted)->toBeTrue()
        ->and($racingJob->fresh()->status)->toBe(PrintJob::STATUS_FAILED);
});
test('assembly retries beyond queue visibility and render windows on a stable bounded deadline', function (): void {
    $assembly = new AssembleDocumentPrintJob(1);
    $renderer = new RenderDocumentPrintItem(1, 1, 1, []);
    $connection = (string) config('queue.default', 'database');
    $retryAfter = max(0, (int) config('queue.connections.'.$connection.'.retry_after', 90));
    $deadline = $assembly->retryUntil();
    $minimumWaitSeconds = $retryAfter + 600 + ($renderer->timeout * $renderer->tries) + array_sum($renderer->backoff) + $assembly->timeout;
    $restoredAssembly = unserialize(serialize($assembly));

    expect($assembly->tries)->toBe(0)
        ->and($deadline->getTimestamp())->toBeGreaterThan(now()->addSeconds($minimumWaitSeconds)->getTimestamp())
        ->and($deadline->getTimestamp())->toBeLessThanOrEqual(now()->addSeconds($retryAfter + 1900)->getTimestamp())
        ->and($restoredAssembly->retryUntil()->getTimestamp())->toBe($deadline->getTimestamp());
});
test('activation rejects renderer-measured branding overflow without changing active templates', function (): void {
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $documentForText = static fn (string $text): array => [
        'branding_layout_version' => 1,
        'layout_paradigm' => 'flow',
        'page' => [
            'width_mm' => 210,
            'height_mm' => 297,
            'margin_mm' => 12,
            'paper_size' => 'a4',
            'orientation' => 'portrait',
        ],
        'components' => [[
            'id' => 'brand-title',
            'type' => 'text',
            'w' => 40,
            'h' => 15,
            'placement' => 'header',
            'branding_group' => 'letterhead',
            'props' => ['text' => $text],
        ]],
    ];
    $current = ReportTemplate::query()->create([
        'surface_key' => 'admission_slip',
        'name' => 'Previous active version',
        'office' => 'registrar',
        'institution_id' => $registrar->actorScope()->institutionId,
        'grain' => 'student',
        'mode' => 'html',
        'source_kind' => ReportTemplate::SOURCE_HTML,
        'content' => '<p>Previous active version</p>',
        'compiled_html' => '<p>Previous active version</p>',
        'paper_size' => 'a4',
        'orientation' => 'portrait',
        'is_active' => true,
        'created_by_user_id' => $registrar->id,
    ]);
    $candidate = ReportTemplate::query()->create([
        'surface_key' => 'admission_slip',
        'name' => 'Static brand candidate',
        'office' => 'registrar',
        'institution_id' => $registrar->actorScope()->institutionId,
        'grain' => 'student',
        'selected_leaves' => [],
        'field_selection_explicit' => true,
        'field_policy_version' => 1,
        'mode' => 'html',
        'source_kind' => ReportTemplate::SOURCE_BUILDER,
        'builder_schema_version' => 1,
        'compiler_version' => 'document-blueprint-1',
        'builder_json' => $documentForText(str_repeat('W', 300)),
        'paper_size' => 'a4',
        'orientation' => 'portrait',
        'is_active' => false,
        'created_by_user_id' => $registrar->id,
    ]);

    actingAsAdmissionSupportStaff($this, $registrar)
        ->postJson(route('setup.report-templates.activate', [
            'surface' => 'admission_slip',
            'reportTemplate' => $candidate->id,
        ]))
        ->assertUnprocessable();
    expect($current->fresh()->is_active)->toBeTrue()
        ->and($candidate->fresh()->is_active)->toBeFalse();

    $physicalReceiptsBefore = DB::table('audit_events')->where('event_type', 'document_template.printed')->count();
    $candidate->forceFill(['builder_json' => $documentForText('Short title')])->save();
    actingAsAdmissionSupportStaff($this, $registrar)
        ->postJson(route('setup.report-templates.activate', [
            'surface' => 'admission_slip',
            'reportTemplate' => $candidate->id,
        ]))
        ->assertNoContent();

    expect($candidate->fresh()->is_active)->toBeTrue()
        ->and($current->fresh()->is_active)->toBeFalse()
        ->and(DB::table('audit_events')->where('event_type', 'document_template.printed')->count())
        ->toBe($physicalReceiptsBefore);
});
test('DOCX activation requires a verified source and production PDF conversion before changing state', function (): void {
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $word = new PhpWord;
    $word->addSection()->addText('A static office document.');
    $temporarySource = tempnam(sys_get_temp_dir(), 'activation_docx_').'.docx';
    $word->save($temporarySource, 'Word2007');
    $sourceBytes = file_get_contents($temporarySource);
    unlink($temporarySource);
    expect($sourceBytes)->toBeString();

    $path = 'report-templates/custom_document/activation.docx';
    Storage::disk('local')->put($path, $sourceBytes);
    $current = ReportTemplate::query()->create([
        'surface_key' => 'custom_document',
        'office' => 'registrar',
        'institution_id' => $registrar->actorScope()->institutionId,
        'name' => 'Current custom document',
        'mode' => 'html',
        'source_kind' => ReportTemplate::SOURCE_HTML,
        'content' => '<p>Current custom document</p>',
        'is_active' => true,
        'created_by_user_id' => $registrar->id,
    ]);
    $candidate = ReportTemplate::query()->create([
        'surface_key' => 'custom_document',
        'office' => 'registrar',
        'institution_id' => $registrar->actorScope()->institutionId,
        'name' => 'DOCX candidate',
        'mode' => 'docx',
        'source_kind' => ReportTemplate::SOURCE_DOCX,
        'document_path' => $path,
        'document_extension' => 'docx',
        'document_checksum' => hash('sha256', $sourceBytes),
        'selected_leaves' => [],
        'field_selection_explicit' => true,
        'field_policy_version' => 2,
        'grain' => 'student',
        'is_active' => false,
        'created_by_user_id' => $registrar->id,
    ]);
    $candidate->forceFill(['document_checksum' => str_repeat('0', 64)])->save();
    actingAsAdmissionSupportStaff($this, $registrar)
        ->postJson(route('setup.document-templates.activate', [
            'surface' => 'custom_document',
            'reportTemplate' => $candidate->id,
        ]))
        ->assertUnprocessable()
        ->assertJsonPath('error', 'docx_source_invalid');

    expect($candidate->fresh()->is_active)->toBeFalse()
        ->and($current->fresh()->is_active)->toBeTrue();
    $candidate->forceFill(['document_checksum' => hash('sha256', $sourceBytes)])->save();

    $converter = Mockery::mock(LibreOfficeConverter::class);
    $converter->shouldReceive('isAvailable')->once()->andReturnFalse();
    $converter->shouldNotReceive('convertToPdf');
    $this->app->instance(LibreOfficeConverter::class, $converter);

    actingAsAdmissionSupportStaff($this, $registrar)
        ->postJson(route('setup.document-templates.activate', [
            'surface' => 'custom_document',
            'reportTemplate' => $candidate->id,
        ]))
        ->assertServiceUnavailable()
        ->assertJsonPath('error', 'conversion_unavailable');

    expect($candidate->fresh()->is_active)->toBeFalse()
        ->and($current->fresh()->is_active)->toBeTrue();

    $converter = Mockery::mock(LibreOfficeConverter::class);
    $converter->shouldReceive('isAvailable')->once()->andReturnTrue();
    $converter->shouldReceive('convertToPdf')
        ->once()
        ->andThrow(new RuntimeException('LibreOffice failed.'));
    $this->app->instance(LibreOfficeConverter::class, $converter);

    actingAsAdmissionSupportStaff($this, $registrar)
        ->postJson(route('setup.document-templates.activate', [
            'surface' => 'custom_document',
            'reportTemplate' => $candidate->id,
        ]))
        ->assertUnprocessable()
        ->assertJsonPath('error', 'conversion_failed');

    expect($candidate->fresh()->is_active)->toBeFalse()
        ->and($current->fresh()->is_active)->toBeTrue();

    $converter = Mockery::mock(LibreOfficeConverter::class);
    $converter->shouldReceive('isAvailable')->once()->andReturnTrue();
    $converter->shouldReceive('convertToPdf')
        ->once()
        ->with(Mockery::on(static fn (string $filledPath): bool => is_file($filledPath)))
        ->andReturn("%PDF-1.4\n% activation preview\n");
    $this->app->instance(LibreOfficeConverter::class, $converter);

    actingAsAdmissionSupportStaff($this, $registrar)
        ->postJson(route('setup.document-templates.activate', [
            'surface' => 'custom_document',
            'reportTemplate' => $candidate->id,
        ]))
        ->assertNoContent();

    expect($candidate->fresh()->is_active)->toBeTrue()
        ->and($current->fresh()->is_active)->toBeTrue();
});
