<?php

declare(strict_types=1);

use App\Assessment\Omr\Canonical\OmrPdfPageRasterizer;
use App\DocumentTemplate\Rendering\DocxTemplateFiller;
use App\DocumentTemplate\Rendering\LibreOfficeConverter;
use App\Models\Reports\ReportTemplate;
use App\Reports\Services\IcatApplicationFormContext;
use App\Reports\Services\IcatEmailTypography;
use Database\Seeders\ReportTemplateSeeder;
use ZipArchive;

it('detects clipping in a deliberately overlong ICAT email PDF against a blank-subtracted reference', function (): void {
    seedE2Foundation();
    (new ReportTemplateSeeder)->run();
    $fixture = submitSyntheticApplicant('normal-email@example.test', 'Clip Control');
    $template = ReportTemplate::query()->where('surface_key', IcatApplicationFormContext::SURFACE_KEY)
        ->where('is_active', true)->firstOrFail();
    $context = app(IcatApplicationFormContext::class)->forAttempt($fixture['attempt']->fresh(), $template);
    $source = resource_path('templates/01_registrar/icat-form-1a-1b.docx');
    $email = null;
    for ($length = 1; $length <= 60; $length++) {
        $candidate = str_repeat('W', $length).'@x.test';
        $box = imagettfbbox(7.0, 0, '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf', $candidate);
        $width = abs($box[2] - $box[0]) * (72 / 96);
        if ($width > 112.58 && $width < 184.58) {
            $email = $candidate;
            break;
        }
    }
    expect($email)->not->toBeNull();
    $fields = $context['fields'];
    $fields['contact_email_top'] = $email;
    $fields['contact_email'] = $email;
    $typography = [
        ...$context['email_typography'],
        'contact_email_top' => [...$context['email_typography']['contact_email_top'], 'font_pt' => 7.0],
        'contact_email' => [...$context['email_typography']['contact_email'], 'font_pt' => 7.0],
        'identity' => hash('sha256', 'icat-email-overlong-positive-control'),
    ];
    $filler = app(DocxTemplateFiller::class);
    $converter = app(LibreOfficeConverter::class);
    expect($converter->isAvailable())->toBeTrue();
    $filled = $filler->fill($source, $fields);
    $blankFields = $fields;
    $blankFields['contact_email_top'] = '';
    $blankFields['contact_email'] = '';
    $blank = $filler->fill($source, $blankFields);
    $reference = null;
    $blankReference = null;
    $pdfs = [];
    $pages = [];
    $images = [];
    try {
        app(IcatEmailTypography::class)->applyToFilledDocument($filled, $fields, $typography);
        app(IcatEmailTypography::class)->applyToFilledDocument($blank, $blankFields, $typography);
        $reference = icatClipControlExpandedCopy($filled);
        $blankReference = icatClipControlExpandedCopy($blank);
        foreach (['actual' => $filled, 'blank' => $blank, 'reference' => $reference, 'blank_reference' => $blankReference] as $key => $docx) {
            $pdfs[$key] = tempnam(sys_get_temp_dir(), 'icat-clip-control-');
            file_put_contents($pdfs[$key], $converter->convertToPdf($docx));
            $pages[$key] = app(OmrPdfPageRasterizer::class)->rasterize($pdfs[$key], ['ppi' => 288]);
            expect($pages[$key])->toHaveCount(1);
            $images[$key] = imagecreatefrompng($pages[$key][0]['path']);
            expect($images[$key])->toBeInstanceOf(GdImage::class);
        }
        $bounds = [
            'contact_email_top' => [396.07, 188.05, 508.65, 206.05],
            'contact_email' => [324.07, 262.84, 508.65, 271.34],
        ];
        $outsideInk = 0;
        $referenceExtraInk = 0;
        $clippedReferenceInk = 0;
        $scale = 4.0;
        foreach ($bounds as [$left, $top, $right, $bottom]) {
            for ($y = (int) floor(($top - 2) * $scale); $y < (int) ceil(($bottom + 2) * $scale); $y++) {
                for ($x = (int) floor(($left - 2) * $scale); $x < min(imagesx($images['actual']), (int) ceil(($right + 400) * $scale)); $x++) {
                    $outside = $x + 0.5 >= $right * $scale || $y + 0.5 < $top * $scale || $y + 0.5 >= $bottom * $scale;
                    if (! $outside) {
                        continue;
                    }
                    $actualChanged = imagecolorat($images['actual'], $x, $y) !== imagecolorat($images['blank'], $x, $y);
                    $referenceChanged = imagecolorat($images['reference'], $x, $y) !== imagecolorat($images['blank_reference'], $x, $y);
                    if ($actualChanged) {
                        $outsideInk++;
                    }
                    if ($referenceChanged) {
                        $referenceExtraInk++;
                        if (! $actualChanged) {
                            $clippedReferenceInk++;
                        }
                    }
                }
            }
        }
        expect($referenceExtraInk)->toBeGreaterThan(0)
            ->and($clippedReferenceInk)->toBeGreaterThan(0)
            ->and($outsideInk)->toBe(0);
    } finally {
        foreach ([$filled, $blank, $reference, $blankReference] as $docx) {
            if (is_string($docx)) {
                @unlink($docx);
            }
        }
        foreach ($pdfs as $pdf) {
            @unlink($pdf);
        }
        foreach ($pages as $pageSet) {
            foreach ($pageSet as $page) {
                @unlink($page['path']);
            }
            if ($pageSet !== []) {
                @rmdir(dirname($pageSet[0]['path']));
            }
        }
        foreach ($images as $image) {
            if ($image instanceof GdImage) {
                imagedestroy($image);
            }
        }
    }
});

function icatClipControlExpandedCopy(string $path): string
{
    $copy = tempnam(sys_get_temp_dir(), 'icat-clip-reference-');
    if (! is_string($copy) || ! copy($path, $copy)) {
        throw new RuntimeException('Unable to create ICAT clipping reference.');
    }
    $zip = new ZipArchive;
    if ($zip->open($copy) !== true) {
        throw new RuntimeException('Unable to open ICAT clipping reference.');
    }
    $xml = $zip->getFromName('word/document.xml');
    if (! is_string($xml)) {
        throw new RuntimeException('ICAT clipping reference XML is unavailable.');
    }
    foreach (['icat_contact_email_top', 'icat_contact_email'] as $name) {
        $xml = preg_replace_callback('/<wp:anchor\b[^>]*>.*?<\/wp:anchor>/s', static function (array $match) use ($name): string {
            if (! str_contains($match[0], 'name="'.$name.'"')) {
                return $match[0];
            }

            return preg_replace_callback('/<(?:wp:extent|a:ext)\b[^>]*\bcx="(\d+)"[^>]*\bcy="(\d+)"[^>]*\/>/', static fn (array $extent): string => str_replace(
                [$extent[1], $extent[2]],
                [(string) ((int) $extent[1] + 400 * 12700), (string) ((int) $extent[2] + 80 * 12700)],
                $extent[0],
            ), $match[0]) ?? $match[0];
        }, $xml) ?? $xml;
    }
    $zip->addFromString('word/document.xml', $xml);
    $zip->close();

    return $copy;
}
