<?php

declare(strict_types=1);

use App\Admission\Actions\AuthenticateApplicantWithAccessKey;
use App\Admission\Actions\SubmitAdmissionAttempt;
use App\Admission\Data\AdmissionIntakeData;
use App\DocumentTemplate\Rendering\DocxTemplateFiller;
use App\DocumentTemplate\Rendering\LibreOfficeConverter;
use App\Jobs\Printing\AssembleDocumentPrintJob;
use App\Jobs\Printing\RenderDocumentPrintItem;
use App\Models\Communications\PublicPolicy;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\ApplicationWindow;
use App\Models\Foundation\Institution;
use App\Models\Printing\PrintJob;
use App\Models\Printing\PrintJobItem;
use App\Models\Reports\ReportTemplate;
use App\Models\User;
use App\Reports\Services\IcatApplicationFormContext;
use App\Reports\Services\IcatApplicationFormDownloadFilename;
use App\Reports\Services\IcatApplicationFormOutputGuard;
use App\Reports\Services\IcatEmailTypography;
use App\ResultSheet\Rendering\PdfMerger;
use App\Support\SensitiveAssetStore;
use Database\Seeders\PublicIntakeConsentDemoSeeder;
use Database\Seeders\ReportTemplateSeeder;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

function submitIcatFilenameApplicant(string $email, string $lastName): array
{
    $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $window = ApplicationWindow::query()->where('code', 'SYN-WINDOW-2026-A')->firstOrFail();

    (new PublicIntakeConsentDemoSeeder)->run();
    $policy = PublicPolicy::designatedIntake((int) $institution->getKey())
        ?? throw new RuntimeException('A designated published intake policy is required.');
    $revision = $policy->publishedRevision
        ?? throw new RuntimeException('The designated intake policy must have a published revision.');
    $intake = new AdmissionIntakeData(
        firstName: 'Test',
        lastName: $lastName,
        birthdate: '2001-01-01',
        sex: 'male',
        contactEmail: $email,
        applicantType: 'new',
        programPreferenceCodes: ['BSIT', 'BA-Psych'],
        contactPhone: '09171234567',
        lastSchoolEnrolled: 'Sample Senior High School',
        strand: 'STEM',
        addressLine: '123 Sample St',
        city: 'Tagudin',
        province: 'Ilocos Sur',
        zipCode: '2714',
        termsAccepted: true,
        publicPolicyId: (int) $policy->getKey(),
        publicPolicyRevisionId: (int) $revision->getKey(),
        publicPolicyRevisionDigest: $revision->contentDigest(),
        indigenousPeoplesStatus: 'no',
        pwdStatus: 'no',
        soloParentStatus: 'no',
        fourPsStatus: 'no',
        placeOfBirth: 'Tagudin, Ilocos Sur',
        citizenship: 'Filipino',
        shsCompletionStatus: 'graduated',
        shsSchoolAddress: 'Tagudin, Ilocos Sur',
        shsCompletionMonth: 5,
        shsCompletionYear: 2020,
    );

    return app(SubmitAdmissionAttempt::class)->handle($institution, $cycle, $window, $intake, 'test');
}

test('ICAT template updates persist validated filename patterns without changing active templates', function (): void {
    seedE2Foundation();
    (new ReportTemplateSeeder)->run();

    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $activeTemplate = ReportTemplate::query()
        ->where('surface_key', IcatApplicationFormContext::SURFACE_KEY)
        ->where('is_active', true)
        ->firstOrFail();
    actingAsAdmissionSupportStaff($this, $registrar)
        ->get('/setup/report-templates/icat_application_form/create')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('downloadFilenameDefault', IcatApplicationFormDownloadFilename::DEFAULT_PATTERN)
            ->where('downloadFilenameTokens.0.name', 'application_number')
            ->where('downloadFilenameTokens.1.name', 'applicant_name'));
    actingAsAdmissionSupportStaff($this, $registrar)
        ->get('/setup/report-templates/admission_slip/create')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('downloadFilenameTokens', []));
    $template = $activeTemplate->replicate();
    $template->forceFill(['name' => 'Inactive ICAT filename test', 'is_active' => false])->save();
    actingAsAdmissionSupportStaff($this, $registrar)
        ->get(route('setup.report-templates.edit', [
            'surface' => IcatApplicationFormContext::SURFACE_KEY,
            'reportTemplate' => $template->id,
        ]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('template.download_filename_template', IcatApplicationFormDownloadFilename::DEFAULT_PATTERN)
            ->where('downloadFilenameTokens.0.name', 'application_number')
            ->where('downloadFilenameTokens.1.name', 'applicant_name'));
    $url = route('setup.report-templates.update', [
        'surface' => IcatApplicationFormContext::SURFACE_KEY,
        'reportTemplate' => $template->id,
    ]);
    $pattern = '{{application_number}} - {{applicant_name}} - ICAT Form 1a';

    actingAsAdmissionSupportStaff($this, $registrar)
        ->putJson($url, [
            'expected_lock_version' => $template->lock_version,
            'download_filename_template' => $pattern,
        ])
        ->assertOk()
        ->assertJsonPath('id', $template->id);

    expect($template->fresh()->download_filename_template)->toBe($pattern)
        ->and($activeTemplate->fresh()->is_active)->toBeTrue()
        ->and($activeTemplate->fresh()->download_filename_template)->toBeNull();
    actingAsAdmissionSupportStaff($this, $registrar)
        ->get(route('setup.report-templates.edit', [
            'surface' => IcatApplicationFormContext::SURFACE_KEY,
            'reportTemplate' => $template->id,
        ]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('template.download_filename_template', $pattern));

    actingAsAdmissionSupportStaff($this, $registrar)
        ->putJson($url, [
            'expected_lock_version' => $template->fresh()->lock_version,
            'download_filename_template' => '{{application_number}}/../../private',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('download_filename_template');

    expect($template->fresh()->download_filename_template)->toBe($pattern);
    $defaultTemplate = $activeTemplate->replicate();
    $defaultTemplate->forceFill(['name' => 'Inactive ICAT filename default test', 'is_active' => false])->save();
    actingAsAdmissionSupportStaff($this, $registrar)
        ->putJson(route('setup.report-templates.update', [
            'surface' => IcatApplicationFormContext::SURFACE_KEY,
            'reportTemplate' => $defaultTemplate->id,
        ]), [
            'expected_lock_version' => $defaultTemplate->lock_version,
        ])
        ->assertOk();

    expect($defaultTemplate->fresh()->download_filename_template)
        ->toBe(IcatApplicationFormDownloadFilename::DEFAULT_PATTERN);
    $otherTemplate = ReportTemplate::query()->create([
        'surface_key' => 'admission_slip',
        'office' => 'registrar',
        'institution_id' => (int) $registrar->actorScope()->institutionId,
        'name' => 'Inactive non-ICAT filename test',
        'mode' => ReportTemplate::MODE_HTML,
        'source_kind' => ReportTemplate::SOURCE_HTML,
        'content' => '<p>{{applicant_name}}</p>',
        'compiled_html' => '<p>{{applicant_name}}</p>',
        'grain' => 'student',
        'mounted_slots' => [],
        'selected_leaves' => [],
        'field_policy_version' => 1,
        'field_selection_explicit' => true,
        'is_active' => false,
        'created_by_user_id' => (int) $registrar->id,
    ]);
    actingAsAdmissionSupportStaff($this, $registrar)
        ->putJson(route('setup.report-templates.update', [
            'surface' => 'admission_slip',
            'reportTemplate' => $otherTemplate->id,
        ]), [
            'expected_lock_version' => $otherTemplate->lock_version,
            'download_filename_template' => '{{application_number}} - Unsupported',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('download_filename_template');

    expect($otherTemplate->fresh()->download_filename_template)->toBeNull();
});

test('single-applicant preflight and queue pin the current server filename and pattern changes do not replay', function (): void {
    seedE2Foundation();
    $submitted = submitIcatFilenameApplicant('ic1@x.test', 'Filename One');
    $attempt = $submitted['attempt'];
    (new ReportTemplateSeeder)->run();

    $template = ReportTemplate::query()
        ->where('surface_key', IcatApplicationFormContext::SURFACE_KEY)
        ->where('is_active', true)
        ->firstOrFail();
    $pattern = '{{application_number}} - {{applicant_name}} - ICAT Form';
    $template->forceFill(['download_filename_template' => $pattern])->save();

    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $payload = [
        'template_id' => $template->id,
        'surface_key' => IcatApplicationFormContext::SURFACE_KEY,
        'grain' => 'student',
        'attempt_ids' => [(int) $attempt->id],
        'download_filename' => '../../client-controlled.pdf',
    ];
    $fields = (new IcatApplicationFormContext)->forAttempt($attempt, $template)['fields'];
    $filenameService = new IcatApplicationFormDownloadFilename;
    $expectedFilename = $filenameService->resolve($pattern, $fields);
    Queue::fake();

    actingAsAdmissionSupportStaff($this, $registrar)
        ->postJson(route('document-printing.preflight'), $payload)
        ->assertOk()
        ->assertJsonPath('download_filename_template', $pattern)
        ->assertJsonPath('download_filename', $expectedFilename);

    $first = actingAsAdmissionSupportStaff($this, $registrar)
        ->postJson(route('document-printing.render'), $payload)
        ->assertAccepted()
        ->assertJsonPath('status', PrintJob::STATUS_QUEUED);
    $firstJob = PrintJob::query()->findOrFail($first->json('job_id'));

    expect($firstJob->pinned_input_json['download_filename_template'])->toBe($pattern)
        ->and($firstJob->pinned_input_json['download_filename'])->toBe($expectedFilename)
        ->and($filenameService->isSafePdfFilename($firstJob->pinned_input_json['download_filename']))->toBeTrue();

    $template->forceFill(['download_filename_template' => '{{application_number}} - Revised ICAT Form'])->save();
    $revisedPattern = (string) $template->download_filename_template;
    $revisedFilename = $filenameService->resolve(
        $revisedPattern,
        (new IcatApplicationFormContext)->forAttempt($attempt, $template)['fields'],
    );
    $second = actingAsAdmissionSupportStaff($this, $registrar)
        ->postJson(route('document-printing.render'), $payload)
        ->assertAccepted()
        ->assertJsonPath('status', PrintJob::STATUS_QUEUED);
    $secondJob = PrintJob::query()->findOrFail($second->json('job_id'));

    expect($secondJob->id)->not->toBe($firstJob->id)
        ->and($secondJob->pinned_input_json['download_filename_template'])->toBe($revisedPattern)
        ->and($secondJob->pinned_input_json['download_filename'])->toBe($revisedFilename)
        ->and($firstJob->fresh()->pinned_input_json['download_filename'])->toBe($expectedFilename);
});

test('combined ICAT applicant batches use a generic template filename', function (): void {
    seedE2Foundation();
    $first = submitIcatFilenameApplicant('b1@x.test', 'Batch One');
    $second = submitIcatFilenameApplicant('b2@x.test', 'Batch Two');
    (new ReportTemplateSeeder)->run();

    $template = ReportTemplate::query()
        ->where('surface_key', IcatApplicationFormContext::SURFACE_KEY)
        ->where('is_active', true)
        ->firstOrFail();
    $template->forceFill([
        'download_filename_template' => '{{application_number}} - {{applicant_name}} - ICAT Form',
    ])->save();
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    Queue::fake();

    $response = actingAsAdmissionSupportStaff($this, $registrar)
        ->postJson(route('document-printing.render'), [
            'template_id' => $template->id,
            'surface_key' => IcatApplicationFormContext::SURFACE_KEY,
            'grain' => 'student',
            'attempt_ids' => [(int) $first['attempt']->id, (int) $second['attempt']->id],
        ])
        ->assertAccepted()
        ->assertJsonPath('status', PrintJob::STATUS_QUEUED);
    $job = PrintJob::query()->findOrFail($response->json('job_id'));
    $filename = (string) $job->pinned_input_json['download_filename'];

    expect($filename)->toBe((new IcatApplicationFormDownloadFilename)->genericTemplateFilename($template->name))
        ->and($filename)->not->toContain('Batch-One', 'Batch-Two')
        ->and($job->pinned_input_json['download_filename_template'])->toBe($template->download_filename_template);
});

test('applicant status and PDF download use the same pinned filename', function (): void {
    seedE2Foundation();
    $submitted = submitIcatFilenameApplicant('ap1@x.test', 'Own Filename');
    $applicant = app(AuthenticateApplicantWithAccessKey::class)->handle($submitted['access_token'], '2001-01-01');
    (new ReportTemplateSeeder)->run();

    $template = ReportTemplate::query()
        ->where('surface_key', IcatApplicationFormContext::SURFACE_KEY)
        ->where('is_active', true)
        ->firstOrFail();
    $pattern = '{{application_number}} - {{applicant_name}} - ICAT Form';
    $template->forceFill(['download_filename_template' => $pattern])->save();
    Queue::fake();

    $response = $this->actingAs($applicant)
        ->postJson(route('document-printing.render'), [
            'template_id' => $template->id,
            'surface_key' => IcatApplicationFormContext::SURFACE_KEY,
            'grain' => 'student',
            'attempt_ids' => [(int) $submitted['attempt']->id],
        ])
        ->assertAccepted()
        ->assertJsonPath('status', PrintJob::STATUS_QUEUED);
    $job = PrintJob::query()->findOrFail($response->json('job_id'));
    $filename = (string) $job->pinned_input_json['download_filename'];
    $template->forceFill(['download_filename_template' => '{{application_number}} - Revised ICAT Form'])->save();

    Storage::fake('sensitive');
    $assetStore = app(SensitiveAssetStore::class);
    $pdfBytes = "%PDF-1.4\nfilename snapshot\n%%EOF";
    $filePath = $assetStore->store($pdfBytes, 'print-artifacts/tmp/'.$job->id.'/r8.pdf');
    $job->items()->create([
        'item_key' => 'student:'.$submitted['attempt']->id,
        'work_unit_type' => 'student',
        'admission_attempt_id' => (int) $submitted['attempt']->id,
        'item_index' => 0,
        'status' => PrintJobItem::STATUS_READY,
        'file_path' => $filePath,
        'file_checksum' => $assetStore->hmac($pdfBytes),
    ]);
    (new AssembleDocumentPrintJob((int) $job->id))->handle(app(PdfMerger::class), $assetStore);
    $job->refresh();

    expect($job->output_manifest['download_filename_template'])->toBe($pattern)
        ->and($job->output_manifest['download_filename'])->toBe($filename);
    $readyPath = $job->file_path;
    $readyChecksum = $job->file_checksum;
    $readyManifest = $job->output_manifest;
    (new AssembleDocumentPrintJob((int) $job->id))->handle(app(PdfMerger::class), $assetStore);
    $job->refresh();

    expect($job->status)->toBe(PrintJob::STATUS_READY)
        ->and($job->file_path)->toBe($readyPath)
        ->and($job->file_checksum)->toBe($readyChecksum)
        ->and($job->output_manifest)->toBe($readyManifest);

    $this->actingAs($applicant)
        ->getJson(route('document-printing.jobs.status', $job->id))
        ->assertOk()
        ->assertJsonPath('filename', $filename);

    $this->actingAs($applicant)
        ->get(route('document-printing.jobs.download', $job->id))
        ->assertOk()
        ->assertHeader('Content-Disposition', 'attachment; filename="'.$filename.'"')
        ->assertContent($pdfBytes);
});
test('unresolved ICAT macros fail before typography when required shapes are missing', function (): void {
    seedE2Foundation();
    $submitted = submitIcatFilenameApplicant('m1@x.test', 'Macro Failure');
    (new ReportTemplateSeeder)->run();
    $template = ReportTemplate::query()
        ->where('surface_key', IcatApplicationFormContext::SURFACE_KEY)
        ->where('is_active', true)
        ->firstOrFail();
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    Queue::fake();

    $response = actingAsAdmissionSupportStaff($this, $registrar)
        ->postJson(route('document-printing.render'), [
            'template_id' => $template->id,
            'surface_key' => IcatApplicationFormContext::SURFACE_KEY,
            'grain' => 'student',
            'attempt_ids' => [(int) $submitted['attempt']->id],
        ])
        ->assertAccepted();
    $job = PrintJob::query()->findOrFail($response->json('job_id'));
    $item = $job->items()->create([
        'item_key' => 'student:'.$submitted['attempt']->id,
        'work_unit_type' => 'student',
        'admission_attempt_id' => (int) $submitted['attempt']->id,
        'item_index' => 0,
        'status' => PrintJobItem::STATUS_QUEUED,
    ]);
    $context = app(IcatApplicationFormContext::class)->forAttempt($submitted['attempt']->fresh(), $template);
    $shapeMissingPath = app(DocxTemplateFiller::class)->fill(
        resource_path('templates/01_registrar/icat-form-1a-1b.docx'),
        $context['fields'],
    );
    try {
        $shapeArchive = new ZipArchive;
        expect($shapeArchive->open($shapeMissingPath))->toBeTrue();
        $shapeXml = $shapeArchive->getFromName('word/document.xml');
        expect($shapeXml)->toBeString();
        $shapeXml = preg_replace(
            '/<wp:anchor\b(?:(?!<\/wp:anchor>).)*<wp:docPr\b[^>]*name="icat_contact_email_top"[^>]*>.*?<\/wp:anchor>/s',
            '',
            $shapeXml,
            1,
        );
        expect($shapeXml)->toBeString();
        $shapeArchive->addFromString('word/document.xml', $shapeXml);
        $shapeArchive->close();
        try {
            app(IcatEmailTypography::class)->applyToFilledDocument(
                $shapeMissingPath,
                $context['fields'],
                $context['email_typography'],
            );
            throw new RuntimeException('Missing ICAT email shape unexpectedly rendered.');
        } catch (RuntimeException $exception) {
            expect($exception->getMessage())->toBe('icat_email_typography_shape_missing_or_duplicated');
        }
    } finally {
        if (is_file($shapeMissingPath)) {
            unlink($shapeMissingPath);
        }
    }
    $filledPath = app(DocxTemplateFiller::class)->fill(
        resource_path('templates/01_registrar/icat-form-1a-1b.docx'),
        $context['fields'],
    );
    $archive = new ZipArchive;
    expect($archive->open($filledPath))->toBeTrue();
    $xml = $archive->getFromName('word/document.xml');
    expect($xml)->toBeString();
    $xml = preg_replace(
        '/<wp:anchor\b(?:(?!<\/wp:anchor>).)*<wp:docPr\b[^>]*name="icat_contact_email_top"[^>]*>.*?<\/wp:anchor>/s',
        '',
        $xml,
        1,
    );
    expect($xml)->toBeString();
    $archive->addFromString('word/document.xml', str_replace(
        '</w:body>',
        '<w:p><w:r><w:t>{{unsupported_source_macro}}</w:t></w:r></w:p></w:body>',
        $xml,
    ));
    $archive->close();
    $filler = Mockery::mock(DocxTemplateFiller::class);
    $filler->shouldReceive('fill')->once()->andReturn($filledPath);
    $converter = Mockery::mock(LibreOfficeConverter::class);
    $converter->shouldReceive('isAvailable')->once()->andReturn(true);
    $converter->shouldNotReceive('convertToPdf');
    $this->app->instance(DocxTemplateFiller::class, $filler);
    $this->app->instance(LibreOfficeConverter::class, $converter);
    try {
        app()->call([new RenderDocumentPrintItem(
            (int) $job->id,
            (int) $item->id,
            (int) $template->id,
            ['grain' => 'student', 'attempt_id' => (int) $submitted['attempt']->id],
        ), 'handle']);
    } finally {
        if (is_file($filledPath)) {
            unlink($filledPath);
        }
    }
    expect($job->fresh()->status)->toBe(PrintJob::STATUS_FAILED)
        ->and($job->fresh()->safe_error)->toBe(IcatApplicationFormOutputGuard::SAFE_ERROR)
        ->and($job->fresh()->file_path)->toBeNull()
        ->and($item->fresh()->status)->toBe(PrintJobItem::STATUS_FAILED)
        ->and($item->fresh()->file_path)->toBeNull();

    actingAsAdmissionSupportStaff($this, $registrar)
        ->getJson(route('document-printing.jobs.status', $job->id))
        ->assertOk()
        ->assertJsonPath('message', 'The ICAT form could not be prepared because a required binding is missing or a placeholder remains unresolved. Confirm required applicant details and the official form source, then request a fresh copy.');
});

test('ICAT email fit failure returns safe labeled guidance without echoing the saved address', function (): void {
    seedE2Foundation();
    $submitted = submitIcatFilenameApplicant('ic1@x.test', 'Email Guidance');
    $attempt = $submitted['attempt'];
    $attempt->forceFill(['contact_email' => str_repeat('private-address-', 20).'@example.test'])->save();
    (new ReportTemplateSeeder)->run();
    $template = ReportTemplate::query()
        ->where('surface_key', IcatApplicationFormContext::SURFACE_KEY)
        ->where('is_active', true)
        ->firstOrFail();
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();

    $response = actingAsAdmissionSupportStaff($this, $registrar)
        ->postJson(route('document-printing.preflight'), [
            'template_id' => $template->id,
            'surface_key' => IcatApplicationFormContext::SURFACE_KEY,
            'grain' => 'student',
            'attempt_ids' => [(int) $attempt->id],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('document');

    expect($response->json('errors.document.0'))->toContain('Email address', 'paper completion', 'Registrar')
        ->and($response->json('errors.document.0'))->not->toContain('private-address');
});

test('queued ICAT email fit failures settle with safe email guidance', function (): void {
    seedE2Foundation();
    $submitted = submitIcatFilenameApplicant('ic2@x.test', 'Queued Email Guidance');
    (new ReportTemplateSeeder)->run();
    $template = ReportTemplate::query()
        ->where('surface_key', IcatApplicationFormContext::SURFACE_KEY)
        ->where('is_active', true)
        ->firstOrFail();
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    Queue::fake();
    $response = actingAsAdmissionSupportStaff($this, $registrar)
        ->postJson(route('document-printing.render'), [
            'template_id' => $template->id,
            'surface_key' => IcatApplicationFormContext::SURFACE_KEY,
            'grain' => 'student',
            'attempt_ids' => [(int) $submitted['attempt']->id],
        ])
        ->assertAccepted();
    $job = PrintJob::query()->findOrFail($response->json('job_id'));
    $item = $job->items()->create([
        'item_key' => 'student:'.$submitted['attempt']->id,
        'work_unit_type' => 'student',
        'admission_attempt_id' => (int) $submitted['attempt']->id,
        'item_index' => 0,
        'status' => PrintJobItem::STATUS_QUEUED,
    ]);
    $submitted['attempt']->forceFill(['contact_email' => str_repeat('private-address-', 20).'@example.test'])->save();

    app()->call([new RenderDocumentPrintItem(
        (int) $job->id,
        (int) $item->id,
        (int) $template->id,
        ['grain' => 'student', 'attempt_id' => (int) $submitted['attempt']->id],
    ), 'handle']);

    expect($job->fresh()->status)->toBe(PrintJob::STATUS_FAILED)
        ->and($job->fresh()->safe_error)->toBe(IcatApplicationFormContext::EMAIL_FIT_SAFE_ERROR)
        ->and($item->fresh()->status)->toBe(PrintJobItem::STATUS_FAILED)
        ->and($item->fresh()->safe_error)->toBe(IcatApplicationFormContext::EMAIL_FIT_SAFE_ERROR);
    actingAsAdmissionSupportStaff($this, $registrar)
        ->getJson(route('document-printing.jobs.status', $job->id))
        ->assertOk()
        ->assertJsonPath('safe_error', IcatApplicationFormContext::EMAIL_FIT_SAFE_ERROR)
        ->assertJsonPath('email_fit_guidance', IcatApplicationFormContext::EMAIL_DOES_NOT_FIT_MESSAGE)
        ->assertJsonPath('message', IcatApplicationFormContext::EMAIL_DOES_NOT_FIT_MESSAGE);
});
