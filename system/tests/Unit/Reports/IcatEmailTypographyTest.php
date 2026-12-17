<?php

declare(strict_types=1);

use App\Reports\Services\IcatEmailTypography;

function icatEmailAnchor(string $name, int $x, int $y, int $width, string $text, float $heightPt = 8.5, int $lineSpacing = 170): string
{
    $height = (int) round($heightPt * 12700);

    return '<wp:anchor><wp:positionH relativeFrom="page"><wp:posOffset>'.$x.'</wp:posOffset></wp:positionH>'
        .'<wp:positionV relativeFrom="page"><wp:posOffset>'.$y.'</wp:posOffset></wp:positionV>'
        .'<wp:extent cx="'.$width.'" cy="'.$height.'"/><wp:docPr name="'.$name.'"/>'
        .'<a:ext cx="'.$width.'" cy="'.$height.'"/><w:p><w:pPr><w:spacing w:line="'.$lineSpacing.'" w:lineRule="exact"/></w:pPr>'
        .'<w:r><w:rPr><w:sz w:val="15"/><w:szCs w:val="15"/></w:rPr><w:t>'.htmlspecialchars($text, ENT_QUOTES | ENT_XML1, 'UTF-8').'</w:t></w:r></w:p></wp:anchor>';
}

test('email typography wraps only the upper field and preserves exact text and neighboring content', function (): void {
    $docxPath = tempnam(sys_get_temp_dir(), 'icat-email-typography-');
    $email = 'longlocalpart1234567890abcdef@example.test';
    $upperWidth = (int) round(112.58 * 12700);
    $lowerWidth = (int) round(184.58 * 12700);
    $xml = '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"><w:body><w:p><w:r><w:t>Neighbor before</w:t></w:r></w:p>'
        .icatEmailAnchor('icat_contact_email_top', (int) round(396.07 * 12700), (int) round(188.05 * 12700), $upperWidth, $email)
        .'<w:p><w:r><w:t>Neighbor between</w:t></w:r></w:p>'
        .icatEmailAnchor('icat_contact_email', (int) round(324.07 * 12700), (int) round(262.84 * 12700), $lowerWidth, $email)
        .'<w:p><w:r><w:t>Neighbor after</w:t></w:r></w:p></w:body></w:document>';
    $zip = new ZipArchive;
    expect($zip->open($docxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE))->toBeTrue();
    $zip->addFromString('word/document.xml', $xml);
    $zip->close();
    $break = strpos($email, '@') + 1;
    $typography = [
        'contact_email_top' => [
            'font_pt' => 7.0,
            'width_pt' => 112.58,
            'line_count' => 2,
            'height_pt' => 18.0,
            'break_after_bytes' => $break,
            'shape_name' => 'icat_contact_email_top',
        ],
        'contact_email' => [
            'font_pt' => 7.0,
            'width_pt' => 184.58,
            'line_count' => 1,
            'height_pt' => 8.5,
            'break_after_bytes' => null,
            'shape_name' => 'icat_contact_email',
        ],
        'identity' => hash('sha256', 'synthetic-email-layout'),
    ];

    try {
        app(IcatEmailTypography::class)->applyToFilledDocument($docxPath, [
            'contact_email_top' => $email,
            'contact_email' => $email,
        ], $typography);
        $zip = new ZipArchive;
        expect($zip->open($docxPath))->toBeTrue();
        $renderedXml = $zip->getFromName('word/document.xml');
        $zip->close();
        $document = new DOMDocument;
        expect($document->loadXML($renderedXml))->toBeTrue();

        expect($renderedXml)->toContain('Neighbor before', 'Neighbor between', 'Neighbor after')
            ->and(substr_count($renderedXml, '<w:br w:type="textWrapping"/>'))->toBe(1)
            ->and($renderedXml)->toContain(htmlspecialchars(substr($email, 0, $break), ENT_QUOTES | ENT_XML1, 'UTF-8'))
            ->and($renderedXml)->toContain(htmlspecialchars(substr($email, $break), ENT_QUOTES | ENT_XML1, 'UTF-8'))
            ->and(substr_count($renderedXml, $email))->toBe(1)
            ->and(substr_count($renderedXml, 'cy="'.(int) round(18 * 12700).'"'))->toBe(2)
            ->and(substr_count($renderedXml, 'cy="'.(int) round(8.5 * 12700).'"'))->toBe(2);
    } finally {
        @unlink($docxPath);
    }
});
test('school typography stamps six-point text in the exact four official shapes', function (): void {
    $docxPath = tempnam(sys_get_temp_dir(), 'icat-school-typography-');
    $schoolFields = [
        'shs_school_name' => ['text' => 'St. Augustine School '.str_repeat('W', 45), 'shape' => 'icat_shs_school_name', 'width' => 242.54, 'x' => 165.65, 'y' => 294.92],
        'shs_school_address' => ['text' => '100 Synthetic School Road '.str_repeat('W', 35), 'shape' => 'icat_shs_school_address', 'width' => 199.34, 'x' => 208.85, 'y' => 306.6],
        'prior_school_name' => ['text' => 'International School '.str_repeat('W', 40), 'shape' => 'icat_prior_school_name', 'width' => 184.94, 'x' => 223.25, 'y' => 328.04],
        'prior_school_address' => ['text' => 'College Road, Tagudin '.str_repeat('W', 35), 'shape' => 'icat_prior_school_address', 'width' => 184.94, 'x' => 223.25, 'y' => 339.72],
    ];
    $fields = ['contact_email_top' => '', 'contact_email' => ''];
    $typography = [
        'contact_email_top' => ['font_pt' => 7.5, 'width_pt' => 112.58, 'line_count' => 1, 'height_pt' => 8.5, 'break_after_bytes' => null, 'shape_name' => 'icat_contact_email_top'],
        'contact_email' => ['font_pt' => 7.5, 'width_pt' => 184.58, 'line_count' => 1, 'height_pt' => 8.5, 'break_after_bytes' => null, 'shape_name' => 'icat_contact_email'],
        'identity' => hash('sha256', 'synthetic-email-and-school-layout'),
    ];
    $anchors = [
        icatEmailAnchor('icat_contact_email_top', (int) round(396.07 * 12700), (int) round(188.05 * 12700), (int) round(112.58 * 12700), ''),
        icatEmailAnchor('icat_contact_email', (int) round(324.07 * 12700), (int) round(262.84 * 12700), (int) round(184.58 * 12700), ''),
    ];
    foreach ($schoolFields as $field => $layout) {
        $fields[$field] = $layout['text'];
        $typography[$field] = [
            'font_pt' => 6.0,
            'width_pt' => $layout['width'],
            'line_count' => 1,
            'height_pt' => 9.0,
            'break_after_bytes' => null,
            'shape_name' => $layout['shape'],
        ];
        $anchors[] = icatEmailAnchor(
            $layout['shape'],
            (int) round($layout['x'] * 12700),
            (int) round($layout['y'] * 12700),
            (int) round($layout['width'] * 12700),
            $layout['text'],
            9.0,
            180,
        );
    }
    $xml = '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"><w:body>'.implode('', $anchors).'</w:body></w:document>';
    $zip = new ZipArchive;
    expect($zip->open($docxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE))->toBeTrue();
    $zip->addFromString('word/document.xml', $xml);
    $zip->close();

    try {
        app(IcatEmailTypography::class)->applyToFilledDocument($docxPath, $fields, $typography);
        $zip = new ZipArchive;
        expect($zip->open($docxPath))->toBeTrue();
        $renderedXml = $zip->getFromName('word/document.xml');
        $zip->close();
        expect(substr_count($renderedXml, '<w:sz w:val="12"/>'))->toBe(4)
            ->and(substr_count($renderedXml, '<w:szCs w:val="12"/>'))->toBe(4);
        foreach ($schoolFields as $layout) {
            expect(substr_count($renderedXml, $layout['text']))->toBe(1);
        }

        $typography['shs_school_address']['font_pt'] = 5.5;
        expect(fn () => app(IcatEmailTypography::class)->applyToFilledDocument($docxPath, $fields, $typography))
            ->toThrow(RuntimeException::class, 'icat_email_typography_plan_invalid');
    } finally {
        @unlink($docxPath);
    }
});

test('fails closed for ambiguous, missing, tampered, and invalid-size email typography plans', function (string $case): void {
    $email = 'a@example.test';
    $upperName = 'icat_contact_email_top';
    $lowerName = 'icat_contact_email';
    $upper = icatEmailAnchor($upperName, (int) round(396.07 * 12700), (int) round(188.05 * 12700), (int) round(112.58 * 12700), $email);
    $lower = icatEmailAnchor($lowerName, (int) round(324.07 * 12700), (int) round(262.84 * 12700), (int) round(184.58 * 12700), $email);
    $anchors = match ($case) {
        'duplicate' => $upper.$lower.$upper,
        'missing' => $lower,
        default => $upper.$lower,
    };
    $path = tempnam(sys_get_temp_dir(), 'icat-email-plan-negative-');
    expect($path)->toBeString();
    $zip = new ZipArchive;
    expect($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE))->toBeTrue();
    $zip->addFromString('word/document.xml', '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"><w:body>'.$anchors.'</w:body></w:document>');
    $zip->close();
    $fields = ['contact_email_top' => $email, 'contact_email' => $email];
    $typography = [
        'contact_email_top' => ['font_pt' => $case === 'invalid size' ? 7.3 : 7.5, 'width_pt' => 112.58, 'line_count' => 1, 'height_pt' => 8.5, 'break_after_bytes' => null, 'shape_name' => $upperName],
        'contact_email' => ['font_pt' => 7.5, 'width_pt' => 184.58, 'line_count' => 1, 'height_pt' => 8.5, 'break_after_bytes' => null, 'shape_name' => $lowerName],
        'identity' => hash('sha256', 'negative-email-layout'),
    ];
    if ($case === 'tampered text') {
        $fields['contact_email_top'] = 'different@example.test';
    }

    try {
        $error = match ($case) {
            'duplicate', 'missing' => 'icat_email_typography_shape_missing_or_duplicated',
            'invalid size' => 'icat_email_typography_plan_invalid',
            default => 'icat_email_typography_run_missing_or_duplicated',
        };
        expect(fn () => app(IcatEmailTypography::class)->applyToFilledDocument($path, $fields, $typography))
            ->toThrow(RuntimeException::class, $error);
    } finally {
        @unlink($path);
    }
})->with([
    'duplicate named shape' => ['duplicate'],
    'missing named shape' => ['missing'],
    'tampered projected text' => ['tampered text'],
    'unselectable half-point size' => ['invalid size'],
]);
