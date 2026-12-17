<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Reports\Services\IcatPhotoImageSanitizer;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('icat:photo-sanitize')]
#[Description('Sanitize one ICAT photo from standard input and write the bounded PNG to standard output')]
final class SanitizeIcatPhoto extends Command
{
    public function handle(IcatPhotoImageSanitizer $sanitizer): int
    {
        $maximumInputBytes = min(5 * 1024 * 1024, (int) config('document_storage.max_file_bytes', 0));
        if ($maximumInputBytes < 1) {
            return self::FAILURE;
        }

        $bytes = @stream_get_contents(STDIN, $maximumInputBytes + 1);
        if (! is_string($bytes) || strlen($bytes) < 1 || strlen($bytes) > $maximumInputBytes) {
            return self::FAILURE;
        }

        try {
            $sanitized = $sanitizer->sanitize($bytes);
        } catch (Throwable) {
            return self::FAILURE;
        }

        $written = 0;
        $length = strlen($sanitized->bytes);
        while ($written < $length) {
            $chunkWritten = @fwrite(STDOUT, substr($sanitized->bytes, $written));
            if (! is_int($chunkWritten) || $chunkWritten < 1) {
                return self::FAILURE;
            }
            $written += $chunkWritten;
        }
        fflush(STDOUT);

        return self::SUCCESS;
    }
}
