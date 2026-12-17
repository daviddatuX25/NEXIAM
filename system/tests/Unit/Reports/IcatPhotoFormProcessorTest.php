<?php

declare(strict_types=1);

use App\Models\Reports\ReportTemplate;
use App\Reports\Services\IcatApplicationFormContext;
use App\Reports\Services\IcatPhotoFormProcessor;
use App\Reports\Services\IcatPhotoImageSanitizer;
use App\Support\Media\ManagedAssetStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\FakeClamAvServer;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    seedE2Foundation();
    Storage::fake('local');
    $this->clamAv = FakeClamAvServer::start();
    config([
        'document_storage.enabled' => true,
        'document_storage.synthetic_development_enabled' => true,
        'document_storage.disk' => 'local',
        'document_storage.root' => 'icat-photo-tests',
        'document_storage.max_file_bytes' => 5 * 1024 * 1024,
        'document_storage.min_image_dimension' => 200,
        'document_storage.physical_safety_reserve_bytes' => 0,
        'document_storage.application_ceiling_bytes' => 64 * 1024 * 1024,
        'document_storage.registrar_office_ceiling_bytes' => 64 * 1024 * 1024,
        'document_storage.clamav.host' => '127.0.0.1',
        'document_storage.clamav.port' => $this->clamAv->port,
    ]);
});

afterEach(function (): void {
    $this->clamAv?->stop();
});

/** @param array<string,array{0:int,1:int,2:int,3:int}> $targets */
function makeMeasuredIcatPhotoDocx(array $targets): string
{
    $path = tempnam(sys_get_temp_dir(), 'icat-photo-target-');
    if (! is_string($path)) {
        throw new RuntimeException('Could not create a synthetic DOCX path.');
    }
    $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" '
        .'xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" '
        .'xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" '
        .'xmlns:wps="http://schemas.microsoft.com/office/word/2010/wordprocessingShape"><w:body><w:p>';
    foreach ($targets as $name => [$x, $y, $cx, $cy]) {
        $xml .= '<w:drawing><wp:anchor simplePos="0"><wp:positionH relativeFrom="page"><wp:posOffset>'.$x.'</wp:posOffset></wp:positionH>'
            .'<wp:positionV relativeFrom="page"><wp:posOffset>'.$y.'</wp:posOffset></wp:positionV><wp:extent cx="'.$cx.'" cy="'.$cy.'"/>'
            .'<wp:docPr id="1" name="'.$name.'"/><wp:wrapNone/><a:graphic><a:graphicData uri="http://schemas.microsoft.com/office/word/2010/wordprocessingShape">'
            .'<wps:wsp><wps:cNvSpPr txBox="0"/><wps:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="'.$cx.'" cy="'.$cy.'"/></a:xfrm>'
            .'<a:prstGeom prst="rect"><a:avLst/></a:prstGeom><a:noFill/><a:ln><a:noFill/></a:ln></wps:spPr></wps:wsp>'
            .'</a:graphicData></a:graphic></wp:anchor></w:drawing>';
    }
    $xml .= '</w:p><w:sectPr/></w:body></w:document>';
    $zip = new ZipArchive;
    if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true
        || ! $zip->addFromString('word/document.xml', $xml)
        || ! $zip->addFromString('word/_rels/document.xml.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"></Relationships>')
        || ! $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"></Types>')
        || ! $zip->close()) {
        @unlink($path);
        throw new RuntimeException('Could not create synthetic DOCX targets.');
    }

    return $path;
}

function stageMeasuredIcatPhoto(?UploadedFile $file = null): array
{
    $asset = app(ManagedAssetStore::class)->stage(
        'applicant_evidence',
        'apply-draft:'.Str::uuid(),
        (string) Str::uuid(),
        $file ?? UploadedFile::fake()->image('portrait.jpg', 1600, 1200),
    );

    return [
        'submission_revision_id' => 1,
        'asset_id' => $asset->assetId,
        'asset_revision_id' => $asset->revisionId,
        'checksum' => $asset->sha256,
        'submission_policy_id' => 1,
        'submission_policy_revision' => 1,
        'print_policy_id' => 1,
        'print_policy_revision' => 1,
        'selected' => true,
        'eligible' => true,
        'eligibility_fingerprint' => str_repeat('a', 64),
        'state' => 'eligible',
        'mime' => $asset->mime,
    ];
}

function measuredIcatPhotoTemplate(string $checksum): ReportTemplate
{
    $template = new ReportTemplate;
    $template->setRawAttributes([
        'surface_key' => IcatApplicationFormContext::SURFACE_KEY,
        'mode' => ReportTemplate::MODE_DOCX,
        'source_kind' => ReportTemplate::SOURCE_DOCX,
        'document_checksum' => $checksum,
    ], true);

    return $template;
}

function exifClockwisePhotoUpload(): UploadedFile
{
    $image = imagecreatetruecolor(400, 200);
    $red = imagecolorallocate($image, 240, 20, 20);
    $blue = imagecolorallocate($image, 20, 20, 240);
    imagefilledrectangle($image, 0, 0, 199, 199, $red);
    imagefilledrectangle($image, 200, 0, 399, 199, $blue);
    ob_start();
    imagejpeg($image, null, 100);
    $jpeg = ob_get_clean();
    imagedestroy($image);

    $tiff = "II*\0\x08\0\0\0\x01\0\x12\x01\x03\0\x01\0\0\0\x06\0\0\0\0\0\0\0";
    $payload = "Exif\0\0".$tiff;
    $jpeg = substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($payload) + 2).$payload.substr($jpeg, 2);
    $path = tempnam(sys_get_temp_dir(), 'icat-exif-photo-');
    file_put_contents($path, $jpeg);

    return new UploadedFile($path, 'rotated.jpg', 'image/jpeg', null, true);
}

test('combined and standalone ICAT use measured frame extents for the same contain-fit source', function (): void {
    $combinedPath = makeMeasuredIcatPhotoDocx([
        'passport_photo_form_1a' => [5399278, 210312, 1057656, 975614],
        'passport_photo_form_1b' => [5399278, 7061581, 1057656, 946785],
    ]);
    $standalonePath = makeMeasuredIcatPhotoDocx([
        'passport_photo_form_1b' => [5399278, 1067181, 1057656, 946785],
    ]);
    $binding = stageMeasuredIcatPhoto();
    $processor = new IcatPhotoFormProcessor;

    try {
        $combined = $processor->renderBindings($combinedPath, measuredIcatPhotoTemplate(IcatApplicationFormContext::COMBINED_TEMPLATE_CHECKSUM), $binding, app(ManagedAssetStore::class));
        $standalone = $processor->renderBindings($standalonePath, measuredIcatPhotoTemplate(IcatApplicationFormContext::PERMIT_TEMPLATE_CHECKSUM), $binding, app(ManagedAssetStore::class));

        expect(array_keys($combined))->toBe(['icat_photo_form_1a', 'icat_photo_form_1b'])
            ->and(array_keys($standalone))->toBe(['icat_photo_form_1b'])
            ->and(getimagesizefromstring($combined['icat_photo_form_1a']))->toMatchArray([0 => 347, 1 => 320])
            ->and(getimagesizefromstring($combined['icat_photo_form_1b']))->toMatchArray([0 => 347, 1 => 310])
            ->and(getimagesizefromstring($standalone['icat_photo_form_1b']))->toMatchArray([0 => 347, 1 => 310]);
    } finally {
        @unlink($combinedPath);
        @unlink($standalonePath);
    }
});

test('square photos contain without stretching their circular landmarks or frame dimensions', function (): void {
    $docxPath = makeMeasuredIcatPhotoDocx([
        'passport_photo_form_1a' => [5399278, 210312, 1057656, 975614],
        'passport_photo_form_1b' => [5399278, 7061581, 1057656, 946785],
    ]);
    $source = imagecreatetruecolor(1200, 1200);
    $white = imagecolorallocate($source, 255, 255, 255);
    $blue = imagecolorallocate($source, 20, 20, 240);
    imagefill($source, 0, 0, $white);
    imagefilledellipse($source, 600, 600, 600, 600, $blue);
    $photoPath = tempnam(sys_get_temp_dir(), 'icat-square-photo-');
    imagepng($source, $photoPath);
    imagedestroy($source);
    $binding = stageMeasuredIcatPhoto(new UploadedFile($photoPath, 'square-landmark.png', 'image/png', null, true));

    $image = null;
    try {
        $rendered = (new IcatPhotoFormProcessor)->renderBindings(
            $docxPath,
            measuredIcatPhotoTemplate(IcatApplicationFormContext::COMBINED_TEMPLATE_CHECKSUM),
            $binding,
            app(ManagedAssetStore::class),
        );
        $image = imagecreatefromstring($rendered['icat_photo_form_1a']);
        expect(getimagesizefromstring($rendered['icat_photo_form_1a']))->toMatchArray([0 => 347, 1 => 320])
            ->and(getimagesizefromstring($rendered['icat_photo_form_1b']))->toMatchArray([0 => 347, 1 => 310])
            ->and(imagecolorat($image, 5, 160))->toBe($white)
            ->and(imagecolorat($image, 341, 160))->toBe($white);
        $horizontalBluePixels = 0;
        $verticalBluePixels = 0;
        for ($coordinate = 0; $coordinate < 347; $coordinate++) {
            $color = imagecolorsforindex($image, imagecolorat($image, $coordinate, 160));
            $horizontalBluePixels += $color['blue'] > 180 && $color['red'] < 80 && $color['green'] < 80 ? 1 : 0;
        }
        for ($coordinate = 0; $coordinate < 320; $coordinate++) {
            $color = imagecolorsforindex($image, imagecolorat($image, 173, $coordinate));
            $verticalBluePixels += $color['blue'] > 180 && $color['red'] < 80 && $color['green'] < 80 ? 1 : 0;
        }
        expect(abs($horizontalBluePixels - $verticalBluePixels))->toBeLessThanOrEqual(2);
    } finally {
        if ($image instanceof GdImage) {
            imagedestroy($image);
        }
        @unlink($photoPath);
        @unlink($docxPath);
    }
});

test('contain fit keeps every face and nametag edge without crop or stretch', function (): void {
    $docxPath = makeMeasuredIcatPhotoDocx([
        'passport_photo_form_1a' => [5399278, 210312, 1057656, 975614],
        'passport_photo_form_1b' => [5399278, 7061581, 1057656, 946785],
    ]);
    $source = imagecreatetruecolor(800, 1600);
    $white = imagecolorallocate($source, 255, 255, 255);
    imagefill($source, 0, 0, $white);
    $red = imagecolorallocate($source, 240, 20, 20);
    $green = imagecolorallocate($source, 20, 220, 20);
    $blue = imagecolorallocate($source, 20, 20, 240);
    $yellow = imagecolorallocate($source, 240, 220, 20);
    $nametag = imagecolorallocate($source, 20, 20, 20);
    $face = imagecolorallocate($source, 30, 80, 180);
    imagefilledrectangle($source, 0, 0, 799, 39, $red);
    imagefilledrectangle($source, 0, 40, 39, 1559, $green);
    imagefilledrectangle($source, 760, 40, 799, 1559, $blue);
    imagefilledrectangle($source, 0, 1560, 799, 1599, $yellow);
    imagefilledellipse($source, 400, 700, 360, 460, $face);
    imagefilledrectangle($source, 250, 1450, 550, 1470, $nametag);
    $photoPath = tempnam(sys_get_temp_dir(), 'icat-landmark-photo-');
    imagepng($source, $photoPath);
    imagedestroy($source);
    $binding = app(ManagedAssetStore::class)->stage(
        'applicant_evidence',
        'apply-draft:'.Str::uuid(),
        (string) Str::uuid(),
        new UploadedFile($photoPath, 'synthetic-nametag.png', 'image/png', null, true),
    );
    $renderBinding = [
        'asset_id' => $binding->assetId,
        'asset_revision_id' => $binding->revisionId,
        'checksum' => $binding->sha256,
        'selected' => true,
        'eligible' => true,
    ];

    try {
        $fittedBytes = (new IcatPhotoFormProcessor)->renderBindings(
            $docxPath,
            measuredIcatPhotoTemplate(IcatApplicationFormContext::COMBINED_TEMPLATE_CHECKSUM),
            $renderBinding,
            app(ManagedAssetStore::class),
        )['icat_photo_form_1a'];
        $fitted = imagecreatefromstring($fittedBytes);
        expect($fitted)->toBeInstanceOf(GdImage::class);
        try {
            expect(imagecolorat($fitted, 173, 3))->toBe($red)
                ->and(imagecolorat($fitted, 95, 160))->toBe($green)
                ->and(imagecolorat($fitted, 249, 160))->toBe($blue)
                ->and(imagecolorat($fitted, 173, 316))->toBe($yellow)
                ->and(imagecolorat($fitted, 173, 292))->toBe($nametag)
                ->and(imagecolorat($fitted, 173, 140))->toBe($face);
        } finally {
            imagedestroy($fitted);
        }
    } finally {
        @unlink($photoPath);
        @unlink($docxPath);
    }
});

test('EXIF clockwise rotation is applied before the measured contain fit', function (): void {
    $docxPath = makeMeasuredIcatPhotoDocx([
        'passport_photo_form_1a' => [5399278, 210312, 1057656, 975614],
        'passport_photo_form_1b' => [5399278, 7061581, 1057656, 946785],
    ]);
    $upload = exifClockwisePhotoUpload();
    $uploadPath = $upload->getRealPath();
    $binding = stageMeasuredIcatPhoto($upload);

    try {
        $bytes = (new IcatPhotoFormProcessor)->renderBindings(
            $docxPath,
            measuredIcatPhotoTemplate(IcatApplicationFormContext::COMBINED_TEMPLATE_CHECKSUM),
            $binding,
            app(ManagedAssetStore::class),
        )['icat_photo_form_1a'];
        $image = imagecreatefromstring($bytes);
        expect($image)->toBeInstanceOf(GdImage::class);
        try {
            $top = imagecolorsforindex($image, imagecolorat($image, 173, 80));
            $bottom = imagecolorsforindex($image, imagecolorat($image, 173, 240));
            expect($top['red'])->toBeGreaterThan(200)
                ->and($top['blue'])->toBeLessThan(60)
                ->and($bottom['blue'])->toBeGreaterThan(200)
                ->and($bottom['red'])->toBeLessThan(60);
        } finally {
            imagedestroy($image);
        }
    } finally {
        if (is_string($uploadPath)) {
            @unlink($uploadPath);
        }
        @unlink($docxPath);
    }
});

test('selected photo below the measured target resolution fails safely without a fallback', function (): void {
    $docxPath = makeMeasuredIcatPhotoDocx([
        'passport_photo_form_1a' => [5399278, 210312, 1057656, 975614],
        'passport_photo_form_1b' => [5399278, 7061581, 1057656, 946785],
    ]);
    $binding = stageMeasuredIcatPhoto(UploadedFile::fake()->image('too-small.png', 200, 200));

    try {
        expect(fn () => (new IcatPhotoFormProcessor)->renderBindings(
            $docxPath,
            measuredIcatPhotoTemplate(IcatApplicationFormContext::COMBINED_TEMPLATE_CHECKSUM),
            $binding,
            app(ManagedAssetStore::class),
        ))->toThrow(RuntimeException::class, IcatPhotoFormProcessor::SAFE_FAILURE_CODE);
    } finally {
        @unlink($docxPath);
    }
});

test('active managed-asset read restriction prevents selected photo rendering', function (): void {
    $docxPath = makeMeasuredIcatPhotoDocx([
        'passport_photo_form_1a' => [5399278, 210312, 1057656, 975614],
        'passport_photo_form_1b' => [5399278, 7061581, 1057656, 946785],
    ]);
    $binding = stageMeasuredIcatPhoto();
    $ownerKey = (string) DB::table('managed_asset_revisions')->where('revision_id', $binding['asset_revision_id'])->value('owner_key');
    app(ManagedAssetStore::class)->placeHold(
        $binding['asset_id'],
        $binding['asset_revision_id'],
        $ownerKey,
        'synthetic-photo-read-hold',
        'restrict_read',
    );

    try {
        expect(fn () => (new IcatPhotoFormProcessor)->renderBindings(
            $docxPath,
            measuredIcatPhotoTemplate(IcatApplicationFormContext::COMBINED_TEMPLATE_CHECKSUM),
            $binding,
            app(ManagedAssetStore::class),
        ))->toThrow(RuntimeException::class, IcatPhotoFormProcessor::SAFE_FAILURE_CODE);
    } finally {
        @unlink($docxPath);
    }
});

test('photo sanitization accepts only configured raster codecs and enforces derivative budgets', function (): void {
    $upload = UploadedFile::fake()->image('photo.png', 400, 600);
    $bytes = file_get_contents((string) $upload->getRealPath());
    expect(fn () => app(IcatPhotoImageSanitizer::class)->sanitize('<svg xmlns="http://www.w3.org/2000/svg"/>'))
        ->toThrow(ValidationException::class);

    config(['document_storage.max_derivative_page_bytes' => 1]);
    expect(fn () => app(IcatPhotoImageSanitizer::class)->sanitize($bytes))
        ->toThrow(ValidationException::class);
});

test('unselected sources skip processing and ineligible selections fail closed', function (): void {
    expect((new IcatPhotoFormProcessor)->renderBindings('', measuredIcatPhotoTemplate(IcatApplicationFormContext::COMBINED_TEMPLATE_CHECKSUM), ['selected' => false], app(ManagedAssetStore::class)))->toBe([]);

    expect(fn () => (new IcatPhotoFormProcessor)->renderBindings('', measuredIcatPhotoTemplate(IcatApplicationFormContext::COMBINED_TEMPLATE_CHECKSUM), [
        'selected' => true,
        'eligible' => false,
    ], app(ManagedAssetStore::class)))->toThrow(RuntimeException::class, IcatPhotoFormProcessor::SAFE_FAILURE_CODE);
});
