<?php

use App\Models\ResultSheet\ResultSheetTemplate;
use App\Models\ResultSheetSignatoryAssignment;
use App\Models\User;
use App\ResultSheet\Enums\ResultSheetSignatoryPosition;
use App\ResultSheet\Rendering\DocxToPdfConverter;
use App\ResultSheet\Rendering\ResultSheetRenderer;
use App\ResultSheet\Support\ResultSheetPlaceholderService;

/**
 * Real LibreOffice smoke: fills the supplied institutional template with
 * assigned signatory data and converts it to a one-page PDF.
 */
test('the real ICAT docx template fills and converts to pdf', function (): void {
    $converter = app(DocxToPdfConverter::class);

    if (! $converter->isAvailable()) {
        $this->markTestSkipped('LibreOffice binary not available in this image.');
    }

    seedE2Foundation();

    $signatory = User::query()->where('email', 'staff.guidance@nexiam.test')->firstOrFail();
    $profile = $signatory->staffProfile()->firstOrFail();
    $profile->forceFill([
        'first_name' => 'Mara',
        'middle_name' => null,
        'last_name' => 'Santos',
        'suffix' => null,
        'credentials' => 'RGC, RPm',
        'status' => 'active',
        'deactivated_at' => null,
    ])->save();
    ResultSheetSignatoryAssignment::query()->updateOrCreate(
        [
            'institution_id' => $profile->institution_id,
            'role_key' => ResultSheetSignatoryPosition::GuidanceCounselor->value,
        ],
        ['user_id' => $signatory->id],
    );

    $asset = database_path('seed-assets/result-sheets/template_main_icat_test1.docx');
    Storage::disk('local')->put('result-sheet-templates/icat.docx', (string) file_get_contents($asset));

    $renderer = app(ResultSheetRenderer::class);
    $data = app(ResultSheetPlaceholderService::class)->sampleData();
    $data['sex'] = 'male';
    $data['gwa'] = '1.75';
    $data['strand'] = 'STEM';
    $data['course_applied_code'] = 'BSIT';
    $data['recommended_course_code'] = 'BSIT';

    $template = new ResultSheetTemplate([
        'name' => 'ICAT Results',
        'mode' => 'docx',
        'paper_size' => 'legal',
        'orientation' => 'portrait',
        'logical_unit' => 'full',
        'document_path' => 'result-sheet-templates/icat.docx',
        'document_extension' => 'docx',
    ]);

    $bytes = $renderer->renderForApplicants($template, [$data]);

    expect($bytes)->toStartWith('%PDF')
        ->and(strlen($bytes))->toBeGreaterThan(10000);

    $temp = tempnam(sys_get_temp_dir(), 'icat_').'.pdf';
    file_put_contents($temp, $bytes);

    $text = shell_exec('pdftotext '.escapeshellarg($temp).' - 2>/dev/null') ?? '';
    $metadata = shell_exec('pdfinfo '.escapeshellarg($temp).' 2>/dev/null') ?? '';
    @unlink($temp);

    $profile->forceFill(['credentials' => null])->save();
    $signerWithoutCredentials = app(ResultSheetPlaceholderService::class)
        ->buildReplacements([$data])['full_name_and_credentials'];

    expect($text)->toContain('Juan')
        ->and($text)->toContain('Mara Santos, RGC, RPm')
        ->and($signerWithoutCredentials)->toBe('Mara Santos')
        ->and(preg_match('/^Pages:\\s+1$/m', $metadata))->toBe(1)
        ->and($text)->not->toContain('{{')
        ->and($text)->not->toContain('general_ability');
});
