<?php

declare(strict_types=1);

use App\DocumentTemplate\Rendering\DocxTemplateFiller;
use App\DocumentTemplate\Support\DocxTextExtractor;
use App\Models\Reports\ReportTemplate;
use App\Reports\Services\IcatApplicationFormDownloadFilename;
use App\Reports\Services\IcatApplicationFormOutputGuard;
use App\Reports\Surfaces\IcatApplicationFormSurface;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use ZipArchive;

test('the default ICAT filename includes the application number and static form label only', function (): void {
    $filenames = new IcatApplicationFormDownloadFilename;

    expect($filenames->resolve(null, [
        'application_number' => 'ICAT-TC2026-00042',
        'applicant_name' => 'Ariana Santos',
    ]))->toBe('ICAT-TC2026-00042 - ICAT Application Form.pdf')
        ->and(array_column($filenames->editorTokens(), 'name'))
        ->toBe(['application_number', 'applicant_name']);
});

test('an empty optional applicant name is omitted without repeated separators', function (): void {
    $filenames = new IcatApplicationFormDownloadFilename;

    expect($filenames->resolve(
        '{{application_number}} - {{applicant_name}} - ICAT Form 1a',
        ['application_number' => 'ICAT-TC2026-00042', 'applicant_name' => ''],
    ))->toBe('ICAT-TC2026-00042 - ICAT Form 1a.pdf');
});

test('dynamic filename values are sanitized as basename components', function (): void {
    $filenames = new IcatApplicationFormDownloadFilename;

    $filename = $filenames->resolve(
        '{{application_number}} - {{applicant_name}} - ICAT Form',
        ['application_number' => 'ICAT-TC2026-00042', 'applicant_name' => '../../Ariana / Santos'],
    );

    expect($filename)->toBe('ICAT-TC2026-00042 - Ariana-Santos - ICAT Form.pdf')
        ->and($filenames->isSafePdfFilename($filename))->toBeTrue()
        ->and(str_contains($filename, '/'))->toBeFalse()
        ->and(str_contains($filename, '..'))->toBeFalse();
});
it('preserves the complete Application Number when its token is first, middle, or last', function (): void {
    $filenames = new IcatApplicationFormDownloadFilename;
    $applicationNumber = 'ICAT--TC2026-00042';
    $fields = ['application_number' => $applicationNumber, 'applicant_name' => 'Ariana Santos'];
    $patterns = [
        '{{application_number}} - ICAT Form',
        'ICAT {{application_number}} Form',
        'ICAT Form - {{application_number}}',
    ];

    foreach ($patterns as $pattern) {
        $filename = $filenames->resolve($pattern, $fields);
        expect(str_contains($filename, $applicationNumber))->toBeTrue();
    }
});
it('rejects overlong resolved names rather than truncating the required Application Number', function (): void {
    $filenames = new IcatApplicationFormDownloadFilename;
    $fields = [
        'application_number' => 'ICAT-TC2026-00042',
        'applicant_name' => str_repeat('A', 100),
    ];
    $patterns = [
        '{{application_number}} - {{applicant_name}} - '.str_repeat('S', 90),
        str_repeat('S', 65).' {{application_number}} {{applicant_name}}',
        '{{applicant_name}} - '.str_repeat('S', 70).' - {{application_number}}',
    ];

    foreach ($patterns as $pattern) {
        $exception = null;
        try {
            $filenames->resolve($pattern, $fields);
        } catch (ValidationException $caught) {
            $exception = $caught;
        }
        expect($exception)->toBeInstanceOf(ValidationException::class);
        if (! ($exception instanceof ValidationException)) {
            continue;
        }
        $message = $exception->errors()['download_filename_template'][0];
        expect($message)->toContain('Shorten its static text')
            ->and($message)->toContain('Application Number will not be truncated');
    }
});

test('unsafe, unknown, overlong, and application-number-free patterns are rejected', function (): void {
    $filenames = new IcatApplicationFormDownloadFilename;

    foreach ([
        '{{application_number}}/private',
        '{{application_number}} - {{unknown_token}}',
        '{{application_number}}'.chr(1),
        str_repeat('A', IcatApplicationFormDownloadFilename::MAX_PATTERN_LENGTH + 1).'{{application_number}}',
        '{{applicant_name}} - ICAT Form',
        '{{application_number}} - ../ICAT Form',
    ] as $pattern) {
        expect(fn () => $filenames->validatePattern($pattern))
            ->toThrow(ValidationException::class);
    }
});

test('a missing required application number fails closed and generic names contain no applicant value', function (): void {
    $filenames = new IcatApplicationFormDownloadFilename;

    expect(fn () => $filenames->resolve(null, ['application_number' => '', 'applicant_name' => 'Ariana Santos']))
        ->toThrow(RuntimeException::class, IcatApplicationFormDownloadFilename::MISSING_APPLICATION_NUMBER)
        ->and($filenames->genericTemplateFilename('Official ICAT Form 1a / 1b'))
        ->toBe('Official-ICAT-Form-1a-1b.pdf');
});

test('the execution contract checksum changes when its filename pattern changes', function (): void {
    $template = new ReportTemplate;
    $template->fill([
        'surface_key' => 'icat_application_form',
        'mode' => ReportTemplate::MODE_DOCX,
        'grain' => 'student',
        'download_filename_template' => IcatApplicationFormDownloadFilename::DEFAULT_PATTERN,
    ]);
    $originalChecksum = $template->executionContractChecksum();

    $template->download_filename_template = '{{application_number}} - {{applicant_name}} - ICAT Form';

    expect($template->executionContractChecksum())->not->toBe($originalChecksum);
});

test('known optional null ICAT bindings fill blank and pass the output guard', function (): void {
    $tempDirectory = sys_get_temp_dir().'/nexiam-icat-filename-'.bin2hex(random_bytes(6));
    mkdir($tempDirectory, 0700, true);
    config(['result-sheet.temp_dir' => $tempDirectory]);

    $sourcePath = resource_path('templates/01_registrar/icat-form-1a-1b.docx');
    $fields = (new IcatApplicationFormSurface)->sampleContext();
    $fields['exam_room'] = null;
    $filledPath = null;

    try {
        $filledPath = app(DocxTemplateFiller::class)->fill($sourcePath, $fields);
        $extractor = app(DocxTextExtractor::class);
        $inspection = $extractor->inspect($filledPath);

        expect($inspection['found'])->toBeEmpty()
            ->and($inspection['unresolved'])->toBeEmpty()
            ->and($extractor->text($filledPath))->not->toContain('{{exam_room}}');

        app(IcatApplicationFormOutputGuard::class)->assertReady($fields, $filledPath);
    } finally {
        if (is_string($filledPath) && is_file($filledPath)) {
            unlink($filledPath);
        }

        foreach (glob($tempDirectory.'/*') ?: [] as $temporaryFile) {
            if (is_file($temporaryFile)) {
                unlink($temporaryFile);
            }
        }

        rmdir($tempDirectory);
    }
});

test('missing required bindings and residual DOCX macros prevent ICAT readiness', function (): void {
    $guard = app(IcatApplicationFormOutputGuard::class);
    $fields = (new IcatApplicationFormSurface)->sampleContext();

    $missingApplicationNumber = $fields;
    unset($missingApplicationNumber['application_number']);

    expect(fn () => $guard->assertReady($missingApplicationNumber, 'not-read-before-required-validation.docx'))
        ->toThrow(RuntimeException::class, IcatApplicationFormOutputGuard::SAFE_ERROR);

    $path = tempnam(sys_get_temp_dir(), 'icat-unresolved-macro-');
    $archive = new ZipArchive;
    expect($archive->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE))->toBeTrue();
    $archive->addFromString(
        'word/document.xml',
        '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>{{unsupported_source_macro}}</w:t></w:r></w:p></w:body></w:document>',
    );
    $archive->close();

    try {
        expect(fn () => $guard->assertReady($fields, $path))
            ->toThrow(RuntimeException::class, IcatApplicationFormOutputGuard::SAFE_ERROR);
    } finally {
        unlink($path);
    }
});
