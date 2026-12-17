<?php

use App\DocumentTemplate\Rendering\LibreOfficeConverter;
use App\Models\Reports\ReportTemplate;
use App\Models\User;
use App\ResultSheet\Builder\ResultSheetBuilderSchema;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\PhpWord;

beforeEach(function (): void {
    seedE2Foundation();
    Bus::fake();
    Storage::fake('local');
});

function docxActivationFixtureBytes(): string
{
    $word = new PhpWord;
    $word->addSection()->addText('Authorized office document.');
    $temporaryPath = tempnam(sys_get_temp_dir(), 'activation_source_');
    if ($temporaryPath === false) {
        throw new RuntimeException('Unable to create DOCX activation fixture.');
    }
    $docxPath = $temporaryPath.'.docx';
    unlink($temporaryPath);

    try {
        $word->save($docxPath, 'Word2007');
        $bytes = file_get_contents($docxPath);
        if (! is_string($bytes)) {
            throw new RuntimeException('Unable to read DOCX activation fixture.');
        }

        return $bytes;
    } finally {
        if (is_file($docxPath)) {
            unlink($docxPath);
        }
    }
}

function docxActivationTemplate(User $user, string $bytes): ReportTemplate
{
    $checksum = hash('sha256', $bytes);
    $path = "report-templates/custom_document/{$checksum}.docx";
    Storage::disk('local')->put($path, $bytes);

    return ReportTemplate::query()->create([
        'surface_key' => 'custom_document',
        'office' => 'registrar',
        'institution_id' => $user->actorScope()->institutionId,
        'name' => 'DOCX activation fixture',
        'mode' => 'docx',
        'source_kind' => ReportTemplate::SOURCE_DOCX,
        'document_path' => $path,
        'document_extension' => 'docx',
        'document_checksum' => $checksum,
        'selected_leaves' => [],
        'field_selection_explicit' => true,
        'field_policy_version' => 2,
        'grain' => 'student',
        'is_active' => false,
        'created_by_user_id' => $user->id,
    ]);
}

test('creating an active DOCX requires an available production conversion', function (): void {
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $converter = Mockery::mock(LibreOfficeConverter::class);
    $converter->shouldReceive('isAvailable')->once()->andReturnFalse();
    $converter->shouldNotReceive('convertToPdf');
    $this->app->instance(LibreOfficeConverter::class, $converter);

    actingAsAdmissionSupportStaff($this, $registrar)
        ->postJson(route('setup.document-templates.store', ['surface' => 'custom_document']), [
            'name' => 'Active DOCX draft',
            'mode' => 'docx',
            'document' => UploadedFile::fake()->createWithContent('office.docx', docxActivationFixtureBytes()),
            'is_active' => true,
            'grain' => 'student',
            'selected_leaves' => [],
            'field_selection_explicit' => true,
            'field_policy_version' => 2,
        ])
        ->assertUnprocessable();

    expect(ReportTemplate::query()->where('name', 'Active DOCX draft')->exists())->toBeFalse();
});

test('updating an inactive DOCX to active requires an available production conversion', function (): void {
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $candidate = docxActivationTemplate($registrar, docxActivationFixtureBytes());
    $converter = Mockery::mock(LibreOfficeConverter::class);
    $converter->shouldReceive('isAvailable')->once()->andReturnFalse();
    $converter->shouldNotReceive('convertToPdf');
    $this->app->instance(LibreOfficeConverter::class, $converter);

    actingAsAdmissionSupportStaff($this, $registrar)
        ->putJson(route('setup.document-templates.update', [
            'surface' => 'custom_document',
            'reportTemplate' => $candidate->id,
        ]), [
            'name' => $candidate->name,
            'mode' => 'docx',
            'is_active' => true,
            'expected_lock_version' => $candidate->lock_version,
            'grain' => 'student',
            'selected_leaves' => [],
            'field_selection_explicit' => true,
            'field_policy_version' => 2,
        ])
        ->assertUnprocessable();

    expect($candidate->fresh()->is_active)->toBeFalse();
});

test('saving an active versioned builder cannot bypass actual PDF validation', function (): void {
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $builder = [
        'schema_version' => 1,
        'branding_layout_version' => 1,
        'layout_paradigm' => 'flow',
        'page' => ['width_mm' => 210, 'height_mm' => 297, 'margin_mm' => 12],
        'components' => [[
            'id' => 'wide-letterhead',
            'type' => 'text',
            'w' => 100,
            'h' => 8,
            'placement' => 'header',
            'props' => ResultSheetBuilderSchema::normalizeProps('text', ['text' => str_repeat('W', 300)]),
        ]],
    ];
    $candidate = ReportTemplate::query()->create([
        'surface_key' => 'custom_document',
        'office' => 'registrar',
        'institution_id' => $registrar->actorScope()->institutionId,
        'name' => 'Oversized versioned builder',
        'mode' => 'html',
        'source_kind' => ReportTemplate::SOURCE_BUILDER,
        'builder_json' => $builder,
        'builder_schema_version' => 1,
        'compiler_version' => 'document-blueprint-1',
        'selected_leaves' => [],
        'field_selection_explicit' => true,
        'field_policy_version' => 2,
        'grain' => 'student',
        'is_active' => false,
        'created_by_user_id' => $registrar->id,
    ]);

    actingAsAdmissionSupportStaff($this, $registrar)
        ->putJson(route('setup.document-templates.update', [
            'surface' => 'custom_document',
            'reportTemplate' => $candidate->id,
        ]), [
            'name' => $candidate->name,
            'mode' => 'html',
            'builder_json' => $builder,
            'is_active' => true,
            'expected_lock_version' => $candidate->lock_version,
            'grain' => 'student',
            'selected_leaves' => [],
            'field_selection_explicit' => true,
            'field_policy_version' => 2,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('is_active');

    expect($candidate->fresh()->is_active)->toBeFalse();
});
test('DOCX activation rejects a template changed after its PDF conversion proof', function (): void {
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $candidate = docxActivationTemplate($registrar, docxActivationFixtureBytes());
    $converter = Mockery::mock(LibreOfficeConverter::class);
    $converter->shouldReceive('isAvailable')->once()->andReturnTrue();
    $converter->shouldReceive('convertToPdf')->once()->andReturnUsing(function (string $filledPath) use ($candidate): string {
        expect(is_file($filledPath))->toBeTrue();
        ReportTemplate::query()->whereKey($candidate->id)->update([
            'name' => 'Changed while converting',
            'lock_version' => (int) $candidate->lock_version + 1,
        ]);

        return "%PDF-1.4\n% stale conversion proof\n";
    });
    $this->app->instance(LibreOfficeConverter::class, $converter);

    actingAsAdmissionSupportStaff($this, $registrar)
        ->postJson(route('setup.document-templates.activate', [
            'surface' => 'custom_document',
            'reportTemplate' => $candidate->id,
        ]))
        ->assertConflict();

    expect($candidate->fresh()->is_active)->toBeFalse()
        ->and($candidate->fresh()->name)->toBe('Changed while converting');
});
