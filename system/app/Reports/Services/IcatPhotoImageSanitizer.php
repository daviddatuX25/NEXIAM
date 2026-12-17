<?php

declare(strict_types=1);

namespace App\Reports\Services;

use App\Support\Media\ImagePolicy;
use App\Support\Media\ImageProcessor;
use App\Support\Media\RasterInput;
use App\Support\Media\SanitizedImage;
use Illuminate\Validation\ValidationException;

final class IcatPhotoImageSanitizer
{
    public function __construct(private readonly ImageProcessor $images) {}

    public function sanitize(string $bytes): SanitizedImage
    {
        $maximumInputBytes = min(5 * 1024 * 1024, (int) config('document_storage.max_file_bytes', 0));
        $maximumInputDimension = (int) config('document_storage.max_image_dimension', 0);
        $maximumPageBytes = (int) config('document_storage.max_derivative_page_bytes', 0);
        $maximumTotalBytes = (int) config('document_storage.max_derivative_total_bytes', 0);
        if ($maximumInputBytes < 1 || $maximumInputDimension < 1 || $maximumPageBytes < 1 || $maximumTotalBytes < 1) {
            throw ValidationException::withMessages([
                'photo' => 'Photo processing limits are unavailable. Continue without the optional photo or contact the Registrar.',
            ]);
        }
        if (strlen($bytes) < 1 || strlen($bytes) > $maximumInputBytes) {
            throw ValidationException::withMessages([
                'photo' => 'This photo exceeds the permitted file size. Choose another JPEG or PNG photo, or continue without it.',
            ]);
        }

        $policy = new ImagePolicy;
        $policy->maxBytes = $maximumInputBytes;
        $policy->maxInputDimension = $maximumInputDimension;
        $policy->allowedMimes = ['image/jpeg', 'image/png'];
        $policy->mode = 'original';
        $policy->outputFormat = 'png';
        $policy->quality = 6;
        $sanitized = $this->images->process(RasterInput::fromBytes($bytes), $policy, 'photo');
        if ($sanitized->byteSize < 1 || $sanitized->byteSize > $maximumPageBytes || $sanitized->byteSize > $maximumTotalBytes) {
            throw ValidationException::withMessages([
                'photo' => 'The photo preview exceeds the permitted size. Choose a smaller JPEG or PNG photo, or continue without it.',
            ]);
        }

        return $sanitized;
    }
}
