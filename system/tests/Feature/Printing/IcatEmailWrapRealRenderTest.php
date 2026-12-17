<?php

declare(strict_types=1);

use App\Admission\Actions\AuthenticateApplicantWithAccessKey;
use App\DocumentTemplate\Rendering\DocxTemplateFiller;
use App\DocumentTemplate\Rendering\LibreOfficeConverter;
use App\Jobs\Printing\AssembleDocumentPrintJob;
use App\Jobs\Printing\RenderDocumentPrintItem;
use App\Models\Printing\PrintJob;
use App\Models\Printing\PrintJobItem;
use App\Models\Reports\ReportTemplate;
use App\Reports\Services\IcatApplicationFormContext;
use App\Reports\Services\IcatEmailTypography;
use App\Support\SensitiveAssetStore;
use Database\Seeders\ReportTemplateSeeder;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

function icatSchoolTextAtSixPointBoundary(float $width, string $prefix): string
{
    $font = '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf';
    if (! function_exists('imagettfbbox') || ! is_file($font)) {
        throw new RuntimeException('The synthetic ICAT school text boundary requires the approved measurement font.');
    }
    $prefix = rtrim($prefix).' ';
    for ($length = 1; $length <= 255 - mb_strlen($prefix); $length++) {
        $candidate = $prefix.str_repeat('W', $length);
        $atSix = imagettfbbox(6.0, 0, $font, $candidate);
        $atSixAndAHalf = imagettfbbox(6.5, 0, $font, $candidate);
        if (! is_array($atSix) || ! is_array($atSixAndAHalf)) {
            throw new RuntimeException('Could not measure the synthetic official-form boundary text.');
        }
        $widthAtSix = abs($atSix[2] - $atSix[0]) * (72 / 96);
        $widthAtSixAndAHalf = abs($atSixAndAHalf[2] - $atSixAndAHalf[0]) * (72 / 96);
        if ($widthAtSix <= $width && $widthAtSixAndAHalf > $width) {
            return $candidate;
        }
    }

    throw new RuntimeException('Could not create a school string at the six-point fit boundary.');
}

it('delivers an actual queue-rendered Letter form with the complete email inside both original regions', function (string $email, float $upperFont, int $upperLines, ?string $schoolScenario = null): void {
    seedE2Foundation();
    Storage::fake('sensitive');
    (new ReportTemplateSeeder)->run();
    $fixture = submitSyntheticApplicant($email, 'Synthetic Wrap');
    $attempt = $fixture['attempt'];
    if ($schoolScenario === 'shs-six-point-address') {
        $attempt->forceFill([
            'applicant_type' => 'new',
            'last_school_enrolled' => 'St. Augustine School',
            'shs_school_address' => icatSchoolTextAtSixPointBoundary(199.34, 'St. Augustine School, 100 Synthetic School Road'),
        ])->save();
    } elseif ($schoolScenario === 'transferee-six-point-name-and-address') {
        $attempt->forceFill([
            'applicant_type' => 'transferee',
            'last_school_enrolled' => icatSchoolTextAtSixPointBoundary(184.94, 'International School of Technology'),
            'prior_school_address' => icatSchoolTextAtSixPointBoundary(184.94, 'College Road, Tagudin'),
        ])->save();
    }

    $applicant = app(AuthenticateApplicantWithAccessKey::class)->handle($fixture['access_token'], '2001-01-01');
    $template = ReportTemplate::query()->where('surface_key', IcatApplicationFormContext::SURFACE_KEY)
        ->where('is_active', true)->firstOrFail();
    $context = app(IcatApplicationFormContext::class)->forAttempt($attempt->fresh(), $template);
    $schoolRegions = [
        'shs_school_name' => ['shape' => 'icat_shs_school_name', 'bounds' => [165.65, 294.92, 408.19, 303.92]],
        'shs_school_address' => ['shape' => 'icat_shs_school_address', 'bounds' => [208.85, 306.6, 408.19, 315.6]],
        'prior_school_name' => ['shape' => 'icat_prior_school_name', 'bounds' => [223.25, 328.04, 408.19, 337.04]],
        'prior_school_address' => ['shape' => 'icat_prior_school_address', 'bounds' => [223.25, 339.72, 408.19, 348.72]],
    ];
    $regions = [
        'contact_email_top' => ['shape' => 'icat_contact_email_top', 'bounds' => [396.07, 188.05, 508.65, 206.05]],
        'contact_email' => ['shape' => 'icat_contact_email', 'bounds' => [324.07, 262.84, 508.65, 271.34]],
    ];
    foreach ($schoolRegions as $field => $region) {
        if (($context['fields'][$field] ?? '') !== '') {
            $regions[$field] = $region;
        }
    }
    $shapeNames = array_column($regions, 'shape');
    expect($context['email_typography']['contact_email_top']['line_count'])->toBe($upperLines)
        ->and($context['email_typography']['contact_email_top']['font_pt'])->toBe($upperFont)
        ->and($context['email_typography']['contact_email']['line_count'])->toBe(1)
        ->and($context['fields']['contact_email_top'])->toBe($email)
        ->and($context['fields']['contact_email'])->toBe($email);
    if ($schoolScenario === 'shs-six-point-address') {
        expect($context['email_typography']['shs_school_name']['font_pt'])->toBe(8.0)
            ->and($context['email_typography']['shs_school_address']['font_pt'])->toBe(6.0);
    } elseif ($schoolScenario === 'transferee-six-point-name-and-address') {
        expect($context['email_typography']['prior_school_name']['font_pt'])->toBe(6.0)
            ->and($context['email_typography']['prior_school_address']['font_pt'])->toBe(6.0);
    }

    Queue::fake();
    $response = $this->actingAs($applicant)->postJson(route('document-printing.render'), [
        'template_id' => $template->id,
        'surface_key' => IcatApplicationFormContext::SURFACE_KEY,
        'grain' => 'student',
        'attempt_ids' => [(int) $attempt->id],
    ])->assertAccepted();
    $job = PrintJob::query()->findOrFail($response->json('job_id'));
    $item = $job->items()->create([
        'item_key' => 'student:'.$attempt->id,
        'work_unit_type' => 'student',
        'admission_attempt_id' => (int) $attempt->id,
        'item_index' => 0,
        'status' => PrintJobItem::STATUS_QUEUED,
    ]);
    app()->call([new RenderDocumentPrintItem((int) $job->id, (int) $item->id, (int) $template->id, [
        'grain' => 'student', 'attempt_id' => (int) $attempt->id,
    ]), 'handle']);
    expect($item->fresh()->status)->toBe(PrintJobItem::STATUS_READY);
    app()->call([new AssembleDocumentPrintJob((int) $job->id), 'handle']);
    expect($job->fresh()->status)->toBe(PrintJob::STATUS_READY);
    $ready = $this->actingAs($applicant)->getJson(route('document-printing.jobs.status', $job->id))
        ->assertOk()->assertJsonPath('status', PrintJob::STATUS_READY);
    $this->get($ready->json('download_url'))->assertOk()->assertHeader('content-type', 'application/pdf');

    $assetStore = app(SensitiveAssetStore::class);
    $pdf = tempnam(sys_get_temp_dir(), 'icat-wrap-queue-');
    file_put_contents($pdf, $assetStore->read($job->fresh()->file_path, $job->fresh()->file_checksum));
    $output = getenv('ICAT_SYNTHETIC_PROOF_DIR');
    if (is_string($output) && is_dir($output)) {
        expect(copy($pdf, $output.'/icat-wrap-synthetic.pdf'))->toBeTrue();
        (new Process(['pdftoppm', '-png', '-singlefile', '-r', '144', $pdf, $output.'/icat-wrap-synthetic']))->mustRun();
    }
    $temporaryPaths = [$pdf];
    try {
        $info = new Process(['pdfinfo', $pdf]);
        $info->mustRun();
        expect($info->getOutput())->toMatch('/Pages:\s+1\b/')
            ->toMatch('/Page size:\s+612(?:\.0)? x 792(?:\.0)? pts/i');
        $referenceDocx = app(DocxTemplateFiller::class)->fill(
            resource_path('templates/01_registrar/icat-form-1a-1b.docx'),
            $context['fields'],
        );
        $temporaryPaths[] = $referenceDocx;
        app(IcatEmailTypography::class)->applyToFilledDocument($referenceDocx, $context['fields'], $context['email_typography']);
        $zip = new ZipArchive;
        expect($zip->open($referenceDocx))->toBeTrue();
        $referenceXml = new DOMDocument;
        expect($referenceXml->loadXML($zip->getFromName('word/document.xml')))->toBeTrue();
        $referenceXpath = new DOMXPath($referenceXml);
        $changedShapes = 0;
        foreach ($referenceXpath->query('//*[local-name()="anchor"]') as $anchor) {
            $name = $referenceXpath->query('.//*[local-name()="docPr"]', $anchor)->item(0)?->getAttribute('name');
            if (! in_array($name, $shapeNames, true)) {
                continue;
            }
            $referenceHeight = 40.0;
            foreach ($referenceXpath->query('.//*[local-name()="extent" or local-name()="ext"]', $anchor) as $extent) {
                $extent->setAttribute('cx', (string) (400 * 12700));
                $extent->setAttribute('cy', (string) (int) round($referenceHeight * 12700));
            }
            $changedShapes++;
        }
        expect($changedShapes)->toBe(count($regions));
        $zip->addFromString('word/document.xml', $referenceXml->saveXML());
        $zip->close();
        $referencePdf = tempnam(sys_get_temp_dir(), 'icat-unclipped-reference-');
        file_put_contents($referencePdf, app(LibreOfficeConverter::class)->convertToPdf($referenceDocx, losslessImages: true));
        $temporaryPaths[] = $referencePdf;
        $actualPrefix = tempnam(sys_get_temp_dir(), 'icat-actual-ink-');
        $referencePrefix = tempnam(sys_get_temp_dir(), 'icat-reference-ink-');
        array_push($temporaryPaths, $actualPrefix, $referencePrefix, $actualPrefix.'.png', $referencePrefix.'.png');
        (new Process(['pdftoppm', '-png', '-singlefile', '-r', '144', $pdf, $actualPrefix]))->mustRun();
        (new Process(['pdftoppm', '-png', '-singlefile', '-r', '144', $referencePdf, $referencePrefix]))->mustRun();
        $actualImage = imagecreatefrompng($actualPrefix.'.png');
        $referenceImage = imagecreatefrompng($referencePrefix.'.png');
        expect(imagesx($actualImage))->toBe(imagesx($referenceImage))
            ->and(imagesy($actualImage))->toBe(imagesy($referenceImage));
        $differentPixels = 0;
        for ($y = 0; $y < imagesy($actualImage); $y++) {
            for ($x = 0; $x < imagesx($actualImage); $x++) {
                if (imagecolorat($actualImage, $x, $y) !== imagecolorat($referenceImage, $x, $y)) {
                    $differentPixels++;
                }
            }
        }
        imagedestroy($actualImage);
        imagedestroy($referenceImage);
        expect($differentPixels)->toBe(0);
        $text = new Process(['pdftotext', '-bbox', $pdf, '-']);
        $text->mustRun();
        $xml = new DOMDocument;
        expect($xml->loadXML($text->getOutput()))->toBeTrue();
        $xpath = new DOMXPath($xml);
        $words = $xpath->query('//*[local-name()="word"]');
        foreach ($regions as $field => $region) {
            [$left, $top, $right, $bottom] = $region['bounds'];
            $found = [];
            foreach ($words as $word) {
                $x = (float) $word->getAttribute('xMin');
                $y = (float) $word->getAttribute('yMin');
                if ($x >= $left - 1.0 && $x < $right && $y >= $top - 1.0 && $y < $bottom + 1.0) {
                    expect((float) $word->getAttribute('xMax'))->toBeLessThanOrEqual($right + 0.5);
                    if ($field !== 'contact_email') {
                        expect((float) $word->getAttribute('yMax'))->toBeLessThanOrEqual($bottom + 1.0);
                    }
                    $found[] = $word->textContent;
                }
            }
            $actualText = in_array($field, ['contact_email_top', 'contact_email'], true)
                ? implode('', $found)
                : implode(' ', $found);
            expect($actualText)->toBe($context['fields'][$field]);
        }
        expect($text->getOutput())->not->toMatch('/\{\{[A-Za-z0-9_]+\}\}/');
    } finally {
        foreach ($temporaryPaths as $temporaryPath) {
            @unlink($temporaryPath);
        }
    }
})->with([
    'normal email' => ['normal-email@example.test', 7.5, 1],
    'single-line email font boundary' => ['WWWWWWWWWWWW@x.test', 7.0, 1],
    'upper-only email wrap' => ['example.really.long.email@example.test', 7.0, 2],
    'St. Augustine SHS address at six points' => ['normal-email@example.test', 7.5, 1, 'shs-six-point-address'],
    'transferee name and address at six points' => ['normal-email@example.test', 7.5, 1, 'transferee-six-point-name-and-address'],
]);
