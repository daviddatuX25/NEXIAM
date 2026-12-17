<?php

declare(strict_types=1);

namespace App\Support\Media;

use const STREAM_CLIENT_CONNECT;

use finfo;
use GdImage;
use RuntimeException;
use Symfony\Component\Process\Process;

use function fclose;
use function feof;
use function filesize;
use function fopen;
use function fread;
use function fwrite;
use function getimagesize;
use function gmdate;
use function hash_file;
use function imagecopyresampled;
use function imagecreatefromjpeg;
use function imagecreatefrompng;
use function imagecreatetruecolor;
use function imagedestroy;
use function imagepng;
use function imagesx;
use function imagesy;
use function is_dir;
use function is_file;
use function is_resource;
use function hrtime;
use function pack;
use function preg_match;
use function random_bytes;
use function str_contains;
use function str_ends_with;
use function stream_get_line;
use function stream_set_timeout;
use function stream_socket_client;
use function strlen;
use function strtotime;
use function substr;
use function time;
use function unlink;
use function usleep;

final class DocumentFileProcessor
{
    private const PDF_MIME = 'application/pdf';

    /** @var list<string> */
    private const IMAGE_MIMES = ['image/jpeg', 'image/png'];

    public function inspect(string $absolutePath, ?float $deadline = null): array
    {
        $deadline ??= $this->newDeadline();
        $this->assertTimeRemaining($deadline);
        $this->assertEnabled();
        $size = $this->fileSize($absolutePath);
        if ($size < 1 || $size > (int) config('document_storage.max_file_bytes')
            || $size > (int) config('document_storage.clamav.max_stream_bytes')) {
            throw new RuntimeException('document_file_size_rejected');
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($absolutePath);
        if (! is_string($mime) || ($mime !== self::PDF_MIME && ! in_array($mime, self::IMAGE_MIMES, true))) {
            throw new RuntimeException('document_file_type_rejected');
        }

        $scanSignature = $this->scanWithFreshClamAv($absolutePath, $size, $deadline);
        if ($mime === self::PDF_MIME) {
            $this->inspectPdf($absolutePath, $deadline);
        } else {
            $this->inspectImage($absolutePath, $mime, $deadline);
        }

        $this->assertTimeRemaining($deadline);
        $sha256 = hash_file('sha256', $absolutePath);
        if (! is_string($sha256) || strlen($sha256) !== 64) {
            throw new RuntimeException('document_file_hash_failed');
        }

        return [
            'mime' => $mime,
            'byte_size' => $size,
            'sha256' => $sha256,
            'processor' => 'nexiam-document-processor/1; poppler='.($mime === self::PDF_MIME ? $this->popplerVersion($absolutePath, $deadline) : 'not-used').'; gd='.GD_VERSION,
            'scan_signature' => $scanSignature,
        ];
    }

    /**
     * Write sanitized page images below the private, caller-reserved work directory.
     *
     * @return list<array{path: string, mime: string, byte_size: int, sha256: string, processor: string, source_page: int}>
     */
    public function createSafeDerivatives(string $absolutePath, string $privateWorkDirectory, ?float $deadline = null): array
    {
        $deadline ??= $this->newDeadline();
        $this->assertTimeRemaining($deadline);
        $this->assertEnabled();
        $size = $this->fileSize($absolutePath);
        if ($size > (int) config('document_storage.max_file_bytes')) {
            throw new RuntimeException('document_file_size_rejected');
        }
        $workDirectory = realpath($privateWorkDirectory);
        if (! is_string($workDirectory) || ! is_dir($workDirectory)) {
            throw new RuntimeException('document_derivative_workdir_invalid');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($absolutePath);
        if (! is_string($mime)) {
            throw new RuntimeException('document_derivative_source_invalid');
        }
        if ($mime === self::PDF_MIME) {
            $pages = $this->inspectPdf($absolutePath, $deadline);
            return $this->rasterizePdfPages($absolutePath, $pages, $workDirectory, $deadline);
        }
        if (! in_array($mime, self::IMAGE_MIMES, true)) {
            throw new RuntimeException('document_derivative_source_unsupported');
        }
        $this->inspectImage($absolutePath, $mime, $deadline);
        $this->assertTimeRemaining($deadline);
        $image = $mime === 'image/jpeg' ? @imagecreatefromjpeg($absolutePath) : @imagecreatefrompng($absolutePath);
        $this->assertTimeRemaining($deadline);
        if (! $image instanceof GdImage) {
            throw new RuntimeException('document_image_decode_failed');
        }
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, 1200 / max($width, $height));
        $targetWidth = max(1, (int) floor($width * $scale));
        $targetHeight = max(1, (int) floor($height * $scale));
        $resized = imagecreatetruecolor($targetWidth, $targetHeight);
        if (! $resized instanceof GdImage
            || ! imagecopyresampled($resized, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height)) {
            imagedestroy($image);
            if ($resized instanceof GdImage) {
                imagedestroy($resized);
            }
            throw new RuntimeException('document_derivative_resize_failed');
        }
        $this->assertTimeRemaining($deadline);
        $target = $workDirectory.'/page-1-'.bin2hex(random_bytes(12)).'.png';
        try {
            if (! imagepng($resized, $target, 6)) {
                throw new RuntimeException('document_derivative_encode_failed');
            }
            $this->assertTimeRemaining($deadline);
        } finally {
            imagedestroy($image);
            imagedestroy($resized);
        }
        $derivative = $this->derivativeRecord($target, 1);
        $this->assertDerivativeSize($derivative['byte_size'], $derivative['byte_size']);

        return [$derivative];
    }

    private function assertDerivativeSize(int $pageBytes, int $totalBytes): void
    {
        if ($pageBytes < 1
            || $pageBytes > (int) config('document_storage.max_derivative_page_bytes')
            || $totalBytes > (int) config('document_storage.max_derivative_total_bytes')) {
            throw new RuntimeException('document_derivative_output_limit');
        }
    }

    /** @return array{path: string, mime: string, byte_size: int, sha256: string, processor: string, source_page: int} */
    private function derivativeRecord(string $path, int $sourcePage): array
    {
        $size = $this->fileSize($path);
        $hash = hash_file('sha256', $path);
        if (! is_string($hash) || strlen($hash) !== 64) {
            throw new RuntimeException('document_derivative_hash_failed');
        }

        return [
            'path' => $path,
            'mime' => 'image/png',
            'byte_size' => $size,
            'sha256' => $hash,
            'processor' => 'nexiam-document-processor/1; gd='.GD_VERSION,
            'source_page' => $sourcePage,
        ];
    }

    private function assertEnabled(): void
    {
        if (! DocumentStorageMode::enabled()) {
            throw new RuntimeException('document_processing_not_enabled');
        }
    }

    private function fileSize(string $path): int
    {
        if (! is_file($path)) {
            throw new RuntimeException('document_file_missing');
        }
        $size = filesize($path);
        if (! is_int($size)) {
            throw new RuntimeException('document_file_size_unavailable');
        }

        return $size;
    }

    private function inspectImage(string $path, string $expectedMime, float $deadline): void
    {
        $this->assertTimeRemaining($deadline);
        $info = @getimagesize($path);
        $this->assertTimeRemaining($deadline);
        $width = (int) ($info[0] ?? 0);
        $height = (int) ($info[1] ?? 0);
        if (! is_array($info) || ($info['mime'] ?? null) !== $expectedMime
            || $width < (int) config('document_storage.min_image_dimension')
            || $height < (int) config('document_storage.min_image_dimension')
            || $width > (int) config('document_storage.max_image_dimension')
            || $height > (int) config('document_storage.max_image_dimension')) {
            throw new RuntimeException('document_image_dimensions_rejected');
        }
        $image = $expectedMime === 'image/jpeg' ? @imagecreatefromjpeg($path) : @imagecreatefrompng($path);
        $this->assertTimeRemaining($deadline);
        if (! $image instanceof GdImage) {
            throw new RuntimeException('document_image_decode_failed');
        }
        imagedestroy($image);
    }
    private function inspectPdf(string $path, float $deadline): int
    {
        $this->assertTimeRemaining($deadline);
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new RuntimeException('document_pdf_unreadable');
        }
        try {
            $header = fread($handle, 1024);
        } finally {
            fclose($handle);
        }
        if (! is_string($header) || ! str_contains($header, '%PDF-')) {
            throw new RuntimeException('document_pdf_signature_invalid');
        }

        $process = new Process([
            (string) config('document_storage.poppler.pdfinfo_binary'),
            '-enc', 'UTF-8',
            $path,
        ]);
        $process->setTimeout($this->remainingSeconds($deadline));
        $process->run();
        $this->assertTimeRemaining($deadline);
        if (! $process->isSuccessful() || strlen($process->getOutput()) > 65536) {
            throw new RuntimeException('document_pdf_inspection_failed');
        }
        $output = $process->getOutput();
        if (! preg_match('/^Pages:\s+(\d+)\s*$/mi', $output, $pagesMatch)
            || ! preg_match('/^Encrypted:\s+no\s*$/mi', $output)) {
            throw new RuntimeException('document_pdf_encryption_or_structure_rejected');
        }
        $pages = (int) $pagesMatch[1];
        if ($pages < 1 || $pages > (int) config('document_storage.max_pdf_pages')) {
            throw new RuntimeException('document_pdf_page_count_rejected');
        }

        return $pages;
    }


    private function scanWithFreshClamAv(string $path, int $size, float $deadline): string
    {
        $host = (string) config('document_storage.clamav.host');
        $port = (int) config('document_storage.clamav.port');
        if ($host === '' || $port < 1 || $port > 65535) {
            throw new RuntimeException('document_scanner_unavailable');
        }
        $this->assertTimeRemaining($deadline);
        $connectTimeout = min((float) config('document_storage.clamav.connect_timeout_seconds'), $this->remainingSeconds($deadline));
        $socket = @stream_socket_client("tcp://{$host}:{$port}", $errno, $error, $connectTimeout, STREAM_CLIENT_CONNECT);
        if ($socket === false) {
            $this->assertTimeRemaining($deadline);
            throw new RuntimeException('document_scanner_unavailable');
        }
        $this->setSocketTimeout($socket, $deadline);
        try {
            $this->writeAll($socket, "zVERSION\0", $deadline);
            $this->setSocketTimeout($socket, $deadline);
            $version = stream_get_line($socket, 256, "\0");
            $this->assertTimeRemaining($deadline);
            if (! is_string($version) || ! preg_match('/ClamAV\s+([0-9.]+)\/(\d+)\/([A-Z][a-z]{2}\s+\w{3}\s+\d{1,2}\s+[0-9:]{8}\s+\d{4})/', $version, $matches)) {
                throw new RuntimeException('document_scanner_signature_unknown');
            }
            $signatureDate = strtotime($matches[3].' UTC');
            if (! is_int($signatureDate) || $signatureDate > time()
                || time() - $signatureDate > (int) config('document_storage.clamav.max_signature_age_seconds')) {
                throw new RuntimeException('document_scanner_signature_stale');
            }
            fclose($socket);
            $this->assertTimeRemaining($deadline);
            $connectTimeout = min((float) config('document_storage.clamav.connect_timeout_seconds'), $this->remainingSeconds($deadline));
            $socket = @stream_socket_client("tcp://{$host}:{$port}", $errno, $error, $connectTimeout, STREAM_CLIENT_CONNECT);
            if ($socket === false) {
                $this->assertTimeRemaining($deadline);
                throw new RuntimeException('document_scanner_unavailable');
            }
            $this->setSocketTimeout($socket, $deadline);
            $this->writeAll($socket, "zINSTREAM\0", $deadline);
            $file = fopen($path, 'rb');
            if ($file === false) {
                throw new RuntimeException('document_file_unreadable');
            }
            try {
                $sent = 0;
                while (! feof($file)) {
                    $this->assertTimeRemaining($deadline);
                    $chunk = fread($file, 65536);
                    if (! is_string($chunk)) {
                        throw new RuntimeException('document_scanner_stream_failed');
                    }
                    if ($chunk === '') {
                        continue;
                    }
                    $sent += strlen($chunk);
                    if ($sent > $size || $sent > (int) config('document_storage.clamav.max_stream_bytes')) {
                        throw new RuntimeException('document_scanner_stream_limit');
                    }
                    $this->writeAll($socket, pack('N', strlen($chunk)).$chunk, $deadline);
                }
                if ($sent !== $size) {
                    throw new RuntimeException('document_scanner_stream_incomplete');
                }
                $this->writeAll($socket, pack('N', 0), $deadline);
            } finally {
                fclose($file);
            }
            $this->setSocketTimeout($socket, $deadline);
            $response = stream_get_line($socket, 1024, "\0");
            $this->assertTimeRemaining($deadline);
            if (! is_string($response) || ! str_ends_with(trim($response), 'OK')) {
                throw new RuntimeException('document_scanner_infected_or_failed');
            }

            return trim($version).' [signature-date='.gmdate('c', $signatureDate).']';
        } finally {
            if (is_resource($socket)) {
                fclose($socket);
            }
        }
    }

    private function setSocketTimeout($socket, float $deadline): void
    {
        $timeout = min((float) config('document_storage.clamav.read_timeout_seconds'), $this->remainingSeconds($deadline));
        $seconds = (int) floor($timeout);
        stream_set_timeout($socket, $seconds, (int) (($timeout - $seconds) * 1_000_000));
    }

    private function writeAll($socket, string $bytes, float $deadline): void
    {
        $offset = 0;
        $length = strlen($bytes);
        while ($offset < $length) {
            $this->assertTimeRemaining($deadline);
            $this->setSocketTimeout($socket, $deadline);
            $written = fwrite($socket, substr($bytes, $offset));
            if (! is_int($written) || $written < 1) {
                throw new RuntimeException('document_scanner_write_failed');
            }
            $offset += $written;
        }
    }


    /** @return list<array{path: string, mime: string, byte_size: int, sha256: string, processor: string, source_page: int}> */
    private function rasterizePdfPages(string $path, int $pageCount, string $workDirectory, float $deadline): array
    {
        $results = [];
        $total = 0;
        for ($page = 1; $page <= $pageCount; $page++) {
            $this->assertTimeRemaining($deadline);
            $target = $workDirectory.'/page-'.$page.'-'.bin2hex(random_bytes(12)).'.png';
            $process = new Process([
                (string) config('document_storage.poppler.pdftoppm_binary'), '-q', '-png', '-singlefile', '-r', '90',
                '-f', (string) $page, '-l', (string) $page, '-scale-to', '1200', $path,
                substr($target, 0, -4),
            ]);
            $process->setTimeout($this->remainingSeconds($deadline));
            $process->start();
            while ($process->isRunning()) {
                if ($this->remainingSeconds($deadline) <= 0) {
                    $process->stop(0.1);
                    @unlink($target);
                    throw new RuntimeException('document_processing_timeout');
                }
                $outputSize = is_file($target) ? filesize($target) : 0;
                if (is_int($outputSize) && ($outputSize > (int) config('document_storage.max_derivative_page_bytes')
                    || $total + $outputSize > (int) config('document_storage.max_derivative_total_bytes'))) {
                    $process->stop(0.1);
                    @unlink($target);
                    throw new RuntimeException('document_derivative_output_limit');
                }
                $process->checkTimeout();
                usleep(10000);
            }
            $process->wait();
            $this->assertTimeRemaining($deadline);
            if (! $process->isSuccessful()) {
                @unlink($target);
                throw new RuntimeException('document_pdf_rasterization_failed');
            }
            $outputSize = $this->fileSize($target);
            if ($outputSize > (int) config('document_storage.max_derivative_page_bytes')
                || $total + $outputSize > (int) config('document_storage.max_derivative_total_bytes')) {
                @unlink($target);
                throw new RuntimeException('document_derivative_output_limit');
            }
            $info = @getimagesize($target);
            $this->assertTimeRemaining($deadline);
            if (! is_array($info) || ($info['mime'] ?? null) !== 'image/png'
                || (int) $info[0] > 1200 || (int) $info[1] > 1200
                || (int) $info[0] < 1 || (int) $info[1] < 1) {
                @unlink($target);
                throw new RuntimeException('document_derivative_invalid');
            }
            $results[] = $this->derivativeRecord($target, $page);
            $this->assertTimeRemaining($deadline);
            $total += $outputSize;
        }

        return $results;
    }

    private function popplerVersion(string $path, float $deadline): string
    {
        $process = new Process([(string) config('document_storage.poppler.pdfinfo_binary'), '-v']);
        $process->setTimeout(min(2, $this->remainingSeconds($deadline)));
        $process->run();
        $this->assertTimeRemaining($deadline);
        $version = trim($process->getErrorOutput().$process->getOutput());

        if (! $process->isSuccessful()
            || preg_match('/^pdfinfo version ([0-9][0-9A-Za-z.+~_-]*)/m', $version, $matches) !== 1
            || strlen($matches[1]) > 48) {
            throw new RuntimeException('document_pdf_processor_version_unavailable');
        }

        return $matches[1];
    }

    private function newDeadline(): float
    {
        return hrtime(true) / 1_000_000_000 + (float) config('document_storage.process_timeout_seconds');
    }

    private function remainingSeconds(float $deadline): float
    {
        return max(0, $deadline - hrtime(true) / 1_000_000_000);
    }

    private function assertTimeRemaining(float $deadline): void
    {
        if ($this->remainingSeconds($deadline) <= 0) {
            throw new RuntimeException('document_processing_timeout');
        }
    }
}

