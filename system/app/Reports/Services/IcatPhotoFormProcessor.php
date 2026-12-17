<?php

declare(strict_types=1);

namespace App\Reports\Services;

use App\Assessment\Omr\Canonical\OmrPdfPageRasterizer;
use App\Models\Reports\ReportTemplate;
use App\Support\Media\ManagedAssetReadLease;
use App\Support\Media\ManagedAssetStore;
use App\Support\Media\SanitizedImage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;
use ZipArchive;

final class IcatPhotoFormProcessor
{
    private const EMU_PER_INCH = 914400;

    private const PRINT_DPI = 300;

    public const SAFE_FAILURE_CODE = 'icat_photo_selected_unrenderable';

    public function sanitizedPreview(ManagedAssetReadLease $source): SanitizedImage
    {
        if (! in_array($source->mime, ['image/jpeg', 'image/png'], true)
            || $source->byteSize < 1
            || $source->byteSize > min(5 * 1024 * 1024, (int) config('document_storage.max_file_bytes', 0))) {
            throw ValidationException::withMessages(['photo' => 'This photo could not be previewed safely. Choose another JPEG or PNG photo, or continue without it.']);
        }
        $bytes = stream_get_contents($source->stream(), $source->byteSize + 1);
        if (! is_string($bytes) || strlen($bytes) !== $source->byteSize || ! hash_equals($source->sha256, hash('sha256', $bytes))) {
            throw ValidationException::withMessages(['photo' => 'This photo could not be previewed safely. Choose another JPEG or PNG photo, or continue without it.']);
        }

        return $this->sanitizePhotoBytesViaProcess($bytes, $source->mime);
    }

    private function sanitizePhotoBytesViaProcess(string $bytes, string $sourceMime): SanitizedImage
    {
        $maximumInputBytes = min(5 * 1024 * 1024, (int) config('document_storage.max_file_bytes', 0));
        $maximumPageBytes = (int) config('document_storage.max_derivative_page_bytes', 0);
        $maximumTotalBytes = (int) config('document_storage.max_derivative_total_bytes', 0);
        $timeout = (float) config('document_storage.process_timeout_seconds', 0);
        if (! in_array($sourceMime, ['image/jpeg', 'image/png'], true)
            || ! is_finite($timeout) || $timeout <= 0
            || $maximumInputBytes < 1 || strlen($bytes) < 1 || strlen($bytes) > $maximumInputBytes
            || $maximumPageBytes < 1 || $maximumTotalBytes < 1) {
            throw ValidationException::withMessages(['photo' => 'The photo could not be prepared within the configured limits. Choose another JPEG or PNG photo, or continue without it.']);
        }

        $process = new Process([PHP_BINARY, base_path('artisan'), 'icat:photo-sanitize']);
        $process->setInput($bytes);
        $process->setTimeout($timeout);
        try {
            $process->run();
        } catch (Throwable) {
            throw ValidationException::withMessages(['photo' => 'The photo could not be prepared within the processing limit. Continue without the optional photo or contact the Registrar.']);
        }
        $output = $process->getOutput();
        $info = @getimagesizefromstring($output);
        if (! $process->isSuccessful() || ! is_array($info) || ($info['mime'] ?? null) !== 'image/png'
            || strlen($output) < 1 || strlen($output) > $maximumPageBytes || strlen($output) > $maximumTotalBytes) {
            throw ValidationException::withMessages(['photo' => 'The photo could not be prepared within the configured limits. Choose another JPEG or PNG photo, or continue without it.']);
        }

        return new SanitizedImage($output, 'image/png', 'png', (int) $info[0], (int) $info[1], strlen($output), hash('sha256', $output));
    }

    /** @param array<string,string> $photoBindings */
    public function pdfMatchesMeasuredTargets(
        string $pdfBytes,
        string $sourceDocxPath,
        ReportTemplate $template,
        array $photoBindings,
        OmrPdfPageRasterizer $rasterizer,
        float $timeoutSeconds,
    ): bool {
        if (! is_finite($timeoutSeconds) || $timeoutSeconds <= 0) {
            return false;
        }
        $pdfPath = tempnam(sys_get_temp_dir(), 'icat-photo-pdf-');
        if ($pdfPath === false || file_put_contents($pdfPath, $pdfBytes) !== strlen($pdfBytes)) {
            if (is_string($pdfPath) && is_file($pdfPath)) {
                @unlink($pdfPath);
            }

            return false;
        }
        $pages = [];
        try {
            $configuredTimeout = config('omr.canonical.limits.conversion_timeout_seconds_per_page');
            $rasterTimeout = min($timeoutSeconds, (float) config('document_storage.process_timeout_seconds', 0),
                is_numeric($configuredTimeout) ? (float) $configuredTimeout : 0.0);
            if (! is_finite($rasterTimeout) || $rasterTimeout <= 0) {
                return false;
            }
            config(['omr.canonical.limits.conversion_timeout_seconds_per_page' => $rasterTimeout]);
            try {
                $pages = $rasterizer->rasterize($pdfPath, ['ppi' => self::PRINT_DPI]);
            } finally {
                config(['omr.canonical.limits.conversion_timeout_seconds_per_page' => $configuredTimeout]);
            }
            if (count($pages) !== 1 || $pages[0]['width'] !== 2550 || $pages[0]['height'] !== 3300) {
                return false;
            }
            $raster = @imagecreatefrompng($pages[0]['path']);
            if (! $raster instanceof \GdImage) {
                return false;
            }
            try {
                $targets = $this->measureTargets($sourceDocxPath, $template);
                if ($targets === []) {
                    return false;
                }
                foreach ($targets as $bindingName => $target) {
                    $canvasBytes = $photoBindings[$bindingName] ?? null;
                    $info = is_string($canvasBytes) ? @getimagesizefromstring($canvasBytes) : false;
                    if (! is_array($info) || (int) $info[0] !== $target['width_px'] || (int) $info[1] !== $target['height_px']) {
                        return false;
                    }
                    $canvas = @imagecreatefromstring($canvasBytes);
                    if (! $canvas instanceof \GdImage) {
                        return false;
                    }
                    try {
                        $left = (int) round($target['x'] * self::PRINT_DPI / self::EMU_PER_INCH);
                        $top = (int) round($target['y'] * self::PRINT_DPI / self::EMU_PER_INCH);
                        if ($left < 0 || $top < 0 || $left + $target['width_px'] > imagesx($raster)
                            || $top + $target['height_px'] > imagesy($raster)) {
                            return false;
                        }
                        foreach ([0.2, 0.5, 0.8] as $xRatio) {
                            foreach ([0.2, 0.5, 0.8] as $yRatio) {
                                $sampleX = (int) floor($target['width_px'] * $xRatio);
                                $sampleY = (int) floor($target['height_px'] * $yRatio);
                                $renderX = $left + $sampleX;
                                $renderY = $top + $sampleY;
                                $expectedX = (($renderX + 0.5 - $target['x'] * self::PRINT_DPI / self::EMU_PER_INCH)
                                    * $target['width_px'] / ($target['cx'] * self::PRINT_DPI / self::EMU_PER_INCH)) - 0.5;
                                $expectedY = (($renderY + 0.5 - $target['y'] * self::PRINT_DPI / self::EMU_PER_INCH)
                                    * $target['height_px'] / ($target['cy'] * self::PRINT_DPI / self::EMU_PER_INCH)) - 0.5;
                                $sourceColor = $this->sampleImageColor($canvas, $expectedX, $expectedY);
                                $renderColor = imagecolorsforindex($raster, imagecolorat($raster, $renderX, $renderY));
                                if (max(abs($sourceColor['red'] - $renderColor['red']),
                                    abs($sourceColor['green'] - $renderColor['green']),
                                    abs($sourceColor['blue'] - $renderColor['blue'])) > 40) {
                                    return false;
                                }
                            }
                        }
                    } finally {
                        imagedestroy($canvas);
                    }
                }

                return true;
            } finally {
                imagedestroy($raster);
            }
        } catch (Throwable) {
            return false;
        } finally {
            @unlink($pdfPath);
            foreach ($pages as $page) {
                if (is_string($page['path'] ?? null) && is_file($page['path'])) {
                    @unlink($page['path']);
                }
            }
            if ($pages !== []) {
                @rmdir(dirname($pages[0]['path']));
            }
        }
    }

    /**
     * @param  array{submission_revision_id:?int,asset_id:?string,asset_revision_id:?string,checksum:?string,submission_policy_id:?int,submission_policy_revision:?int,print_policy_id:?int,print_policy_revision:?int,selected:bool,eligible:bool,eligibility_fingerprint:string,state:string,mime:?string}  $binding
     * @return array<string,string>
     */
    public function renderBindings(string $sourceDocxPath, ReportTemplate $template, array $binding, ManagedAssetStore $assets): array
    {
        if (($binding['selected'] ?? false) !== true) {
            return [];
        }
        if (($binding['eligible'] ?? false) !== true || ! is_string($binding['asset_id'] ?? null)
            || ! is_string($binding['asset_revision_id'] ?? null) || ! is_string($binding['checksum'] ?? null)) {

            throw new RuntimeException(self::SAFE_FAILURE_CODE);
        }
        $timeout = (float) config('document_storage.process_timeout_seconds', 0);
        if (! is_finite($timeout) || $timeout <= 0) {
            throw new RuntimeException(self::SAFE_FAILURE_CODE);
        }
        $deadline = hrtime(true) / 1_000_000_000 + $timeout;
        $lease = null;
        try {
            $this->assertWithinDeadline($deadline);
            $lease = $assets->openReadLease($binding['asset_id'], $binding['asset_revision_id']);
            $this->assertWithinDeadline($deadline);
            if (! in_array($lease->mime, ['image/jpeg', 'image/png'], true) || $lease->byteSize < 1 || $lease->byteSize > 5 * 1024 * 1024
                || ! hash_equals($binding['checksum'], $lease->sha256)) {
                throw new RuntimeException(self::SAFE_FAILURE_CODE);
            }
            $bytes = stream_get_contents($lease->stream(), $lease->byteSize + 1);
            if (! is_string($bytes) || strlen($bytes) !== $lease->byteSize || ! hash_equals($binding['checksum'], hash('sha256', $bytes))) {
                throw new RuntimeException(self::SAFE_FAILURE_CODE);
            }
            $image = $this->sanitizePhotoBytesViaProcess($bytes, $lease->mime);
            unset($bytes);
            $this->assertWithinDeadline($deadline);
            $targets = $this->measureTargets($sourceDocxPath, $template);
            if ($targets === []) {
                throw new RuntimeException(self::SAFE_FAILURE_CODE);
            }
            $rendered = [];
            $totalBytes = 0;
            foreach ($targets as $name => $target) {
                $this->assertWithinDeadline($deadline);
                $png = $this->contain($image->bytes, $image->width, $image->height, $target);
                $this->assertWithinDeadline($deadline);
                if (! is_string($png)) {
                    throw new RuntimeException(self::SAFE_FAILURE_CODE);
                }
                $totalBytes += strlen($png);
                if ($totalBytes > (int) config('document_storage.max_derivative_total_bytes', 0)) {
                    throw new RuntimeException(self::SAFE_FAILURE_CODE);
                }
                $rendered[$name] = $png;
            }

            return $rendered;
        } catch (Throwable $exception) {
            if ($exception instanceof RuntimeException && $exception->getMessage() === self::SAFE_FAILURE_CODE) {
                throw $exception;
            }
            throw new RuntimeException(self::SAFE_FAILURE_CODE, 0, $exception);
        } finally {
            $lease?->close();
        }
    }

    /** @return array{red:float,green:float,blue:float} */
    private function sampleImageColor(\GdImage $image, float $x, float $y): array
    {
        $x = max(0.0, min((float) (imagesx($image) - 1), $x));
        $y = max(0.0, min((float) (imagesy($image) - 1), $y));
        $x0 = (int) floor($x);
        $y0 = (int) floor($y);
        $x1 = min(imagesx($image) - 1, $x0 + 1);
        $y1 = min(imagesy($image) - 1, $y0 + 1);
        $xFraction = $x - $x0;
        $yFraction = $y - $y0;
        $topLeft = imagecolorsforindex($image, imagecolorat($image, $x0, $y0));
        $topRight = imagecolorsforindex($image, imagecolorat($image, $x1, $y0));
        $bottomLeft = imagecolorsforindex($image, imagecolorat($image, $x0, $y1));
        $bottomRight = imagecolorsforindex($image, imagecolorat($image, $x1, $y1));
        $color = [];
        foreach (['red', 'green', 'blue'] as $channel) {
            $top = $topLeft[$channel] * (1 - $xFraction) + $topRight[$channel] * $xFraction;
            $bottom = $bottomLeft[$channel] * (1 - $xFraction) + $bottomRight[$channel] * $xFraction;
            $color[$channel] = $top * (1 - $yFraction) + $bottom * $yFraction;
        }

        return $color;
    }

    private function assertWithinDeadline(float $deadline): void
    {
        if (hrtime(true) / 1_000_000_000 >= $deadline) {
            throw new RuntimeException(self::SAFE_FAILURE_CODE);
        }
    }

    /** @return array<string,array{x:int,y:int,cx:int,cy:int,width_px:int,height_px:int}> */
    private function measureTargets(string $sourceDocxPath, ReportTemplate $template): array
    {
        if (! is_file($sourceDocxPath)) {
            throw new RuntimeException(self::SAFE_FAILURE_CODE);
        }
        $shapes = $template->document_checksum === IcatApplicationFormContext::COMBINED_TEMPLATE_CHECKSUM
            ? ['passport_photo_form_1a' => 'icat_photo_form_1a', 'passport_photo_form_1b' => 'icat_photo_form_1b']
            : ($template->document_checksum === IcatApplicationFormContext::PERMIT_TEMPLATE_CHECKSUM ? ['passport_photo_form_1b' => 'icat_photo_form_1b'] : []);
        if ($shapes === []) {
            return [];
        }
        $zip = new ZipArchive;
        if ($zip->open($sourceDocxPath) !== true) {
            throw new RuntimeException(self::SAFE_FAILURE_CODE);
        }
        try {
            $xml = $zip->getFromName('word/document.xml');
            $document = new \DOMDocument;
            $document->resolveExternals = false;
            $document->substituteEntities = false;
            if (! is_string($xml) || ! $document->loadXML($xml, LIBXML_NONET | LIBXML_NOBLANKS)) {
                throw new RuntimeException(self::SAFE_FAILURE_CODE);
            }
            $xpath = new \DOMXPath($document);
            $xpath->registerNamespace('wp', 'http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing');
            $targets = [];
            foreach ($shapes as $shapeName => $bindingName) {
                $anchors = $xpath->query('//wp:anchor[wp:docPr[@name="'.$shapeName.'"]]');
                if ($anchors === false || $anchors->length !== 1) {
                    throw new RuntimeException(self::SAFE_FAILURE_CODE);
                }
                $anchor = $anchors->item(0);
                $extent = $xpath->query('./wp:extent', $anchor)?->item(0);
                $horizontal = $xpath->query('./wp:positionH[@relativeFrom="page"]/wp:posOffset', $anchor)?->item(0);
                $vertical = $xpath->query('./wp:positionV[@relativeFrom="page"]/wp:posOffset', $anchor)?->item(0);
                $cx = (int) $extent?->attributes?->getNamedItem('cx')?->nodeValue;
                $cy = (int) $extent?->attributes?->getNamedItem('cy')?->nodeValue;
                $x = filter_var($horizontal?->textContent, FILTER_VALIDATE_INT);
                $y = filter_var($vertical?->textContent, FILTER_VALIDATE_INT);
                if ($cx < 1 || $cy < 1 || $x === false || $y === false || $x < 0 || $y < 0
                    || $x + $cx > 8.5 * self::EMU_PER_INCH || $y + $cy > 11 * self::EMU_PER_INCH) {
                    throw new RuntimeException(self::SAFE_FAILURE_CODE);
                }
                $width = (int) floor($cx * self::PRINT_DPI / self::EMU_PER_INCH);
                $height = (int) floor($cy * self::PRINT_DPI / self::EMU_PER_INCH);
                if ($width < 1 || $height < 1) {
                    throw new RuntimeException(self::SAFE_FAILURE_CODE);
                }
                $targets[$bindingName] = ['x' => $x, 'y' => $y, 'cx' => $cx, 'cy' => $cy, 'width_px' => $width, 'height_px' => $height];
            }

            return $targets;
        } finally {
            $zip->close();
        }
    }

    /** @param array{x:int,y:int,cx:int,cy:int,width_px:int,height_px:int} $target */
    private function contain(string $sourceBytes, int $sourceWidth, int $sourceHeight, array $target): ?string
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagepng')) {
            return null;
        }
        $canvasWidth = $target['width_px'];
        $canvasHeight = $target['height_px'];
        $ratio = $sourceWidth / $sourceHeight;
        $targetRatio = $canvasWidth / $canvasHeight;
        $contentWidth = $ratio >= $targetRatio ? $canvasWidth : max(1, (int) floor($canvasHeight * $ratio));
        $contentHeight = $ratio >= $targetRatio ? max(1, (int) floor($canvasWidth / $ratio)) : $canvasHeight;
        if ($sourceWidth < $contentWidth || $sourceHeight < $contentHeight) {
            return null;
        }
        $source = @imagecreatefromstring($sourceBytes);
        $canvas = imagecreatetruecolor($canvasWidth, $canvasHeight);
        if (! $source instanceof \GdImage || ! $canvas instanceof \GdImage) {
            if ($source instanceof \GdImage) {
                imagedestroy($source);
            }
            if ($canvas instanceof \GdImage) {
                imagedestroy($canvas);
            }

            return null;
        }
        try {
            imagealphablending($canvas, true);
            imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
            if (! imagecopyresampled($canvas, $source, intdiv($canvasWidth - $contentWidth, 2), intdiv($canvasHeight - $contentHeight, 2), 0, 0, $contentWidth, $contentHeight, $sourceWidth, $sourceHeight)) {
                return null;
            }
            ob_start();
            try {
                $success = imagepng($canvas, null, 6);
                $png = ob_get_contents();
            } finally {
                ob_end_clean();
            }
            if ($success !== true || ! is_string($png) || $png === ''
                || strlen($png) > (int) config('document_storage.max_derivative_page_bytes', 0)) {
                return null;
            }

            return $png;
        } finally {
            imagedestroy($source);
            imagedestroy($canvas);
        }
    }
}
