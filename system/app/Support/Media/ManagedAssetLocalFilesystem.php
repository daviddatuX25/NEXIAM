<?php

declare(strict_types=1);

namespace App\Support\Media;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class ManagedAssetLocalFilesystem
{
    private const CHUNK_BYTES = 1_048_576;

    public function rootPath(): string
    {
        $diskName = (string) config('document_storage.disk', '');
        $diskConfig = config("filesystems.disks.{$diskName}");
        $root = (string) config('document_storage.root', '');

        if (! is_array($diskConfig)
            || ($diskConfig['driver'] ?? null) !== 'local'
            || ($diskConfig['visibility'] ?? 'private') !== 'private'
            || $root === ''
            || preg_match('/^(?!\.\.?$)[A-Za-z0-9._-]+(?:\/(?!\.\.?$)[A-Za-z0-9._-]+)*$/D', $root) !== 1) {
            throw new ManagedAssetUnavailableException('private_disk_unavailable', 'Managed storage is not configured on a private local disk.');
        }

        $disk = Storage::disk($diskName);
        if (! $disk instanceof FilesystemAdapter) {
            throw new ManagedAssetUnavailableException('private_disk_unavailable', 'Managed storage requires the configured local filesystem.');
        }

        $absoluteRoot = $disk->path($root);
        $this->ensureDirectory($absoluteRoot);
        $resolvedRoot = realpath($absoluteRoot);
        $resolvedDiskRoot = realpath($disk->path(''));

        if ($resolvedRoot === false
            || $resolvedDiskRoot === false
            || ! str_starts_with($resolvedRoot.DIRECTORY_SEPARATOR, rtrim($resolvedDiskRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)) {
            throw new ManagedAssetUnavailableException('private_root_invalid', 'Managed storage root is outside its private disk.');
        }

        $publicRoot = config('filesystems.disks.public.root');
        $resolvedPublicRoot = is_string($publicRoot) ? realpath($publicRoot) : false;
        if ($resolvedPublicRoot !== false
            && ($resolvedRoot === $resolvedPublicRoot
                || str_starts_with($resolvedRoot.DIRECTORY_SEPARATOR, rtrim($resolvedPublicRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)
                || str_starts_with($resolvedPublicRoot.DIRECTORY_SEPARATOR, rtrim($resolvedRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR))) {
            throw new ManagedAssetUnavailableException('private_root_invalid', 'Managed storage cannot overlap a public filesystem root.');
        }

        return $resolvedRoot;
    }

    public function rootIdentity(): string
    {
        $root = $this->rootPath();
        clearstatcache(true, $root);
        $metadata = @stat($root);
        if (! is_array($metadata) || ! isset($metadata['dev'], $metadata['ino'])) {
            throw new ManagedAssetUnavailableException('private_root_unavailable', 'Managed storage root identity is unavailable.');
        }

        return 'private-local:'.(string) config('document_storage.disk').'/'.(string) config('document_storage.root')
            .':'.$metadata['dev'].':'.$metadata['ino'];
    }

    /** @return array{byte_size:int,mtime:int} */
    public function objectMetadata(string $locator): array
    {
        $path = $this->absolutePath($locator);
        clearstatcache(true, $path);
        $metadata = @lstat($path);
        if (is_link($path)
            || ! is_array($metadata)
            || ($metadata['mode'] & 0170000) !== 0100000) {
            throw new ManagedAssetUnavailableException('object_unavailable', 'The private custody object is not a regular file.');
        }

        return [
            'byte_size' => (int) $metadata['size'],
            'mtime' => (int) $metadata['mtime'],
        ];
    }

    public function objectLocator(string $assetId, string $revisionId): string
    {
        return "objects/{$assetId}/{$revisionId}.bin";
    }

    public function absolutePath(string $locator): string
    {
        if (preg_match('/^objects\/[0-9a-f-]{36}\/[0-9a-f-]{36}\.bin$/D', $locator) !== 1
            && preg_match('/^work\/[0-9a-f-]{36}(?:\/[A-Za-z0-9._-]+)*$/D', $locator) !== 1) {
            throw new ManagedAssetUnavailableException('invalid_storage_locator', 'Managed asset storage locator is invalid.');
        }

        $root = $this->rootPath();
        $path = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $locator);
        $cursor = $root;
        foreach (explode('/', $locator) as $segment) {
            $cursor .= DIRECTORY_SEPARATOR.$segment;
            if (is_link($cursor)) {
                throw new ManagedAssetUnavailableException('private_root_invalid', 'Managed storage locators cannot traverse symbolic links.');
            }
        }

        return $path;
    }

    /** @param resource $stream
     * @return array{byte_size:int,sha256:string}
     */
    public function digestStream(mixed $stream, int $maximumBytes): array
    {
        if (! is_resource($stream) || ! rewind($stream)) {
            throw new ManagedAssetUnavailableException('upload_unreadable', 'The uploaded file could not be read.');
        }

        $hash = hash_init('sha256');
        $byteSize = 0;

        while (! feof($stream)) {
            $chunk = fread($stream, self::CHUNK_BYTES);
            if ($chunk === false) {
                throw new ManagedAssetUnavailableException('upload_unreadable', 'The uploaded file could not be read.');
            }

            if ($chunk === '') {
                if (! feof($stream)) {
                    throw new ManagedAssetUnavailableException('upload_unreadable', 'The uploaded file could not be read.');
                }

                break;
            }

            $byteSize += strlen($chunk);
            if ($byteSize > $maximumBytes) {
                throw new ManagedAssetPolicyException('file_too_large', 'The uploaded file exceeds the configured size limit.');
            }

            hash_update($hash, $chunk);
        }

        if ($byteSize === 0 || ! rewind($stream)) {
            throw new ManagedAssetPolicyException('empty_file', 'The uploaded file is empty or unreadable.');
        }

        return ['byte_size' => $byteSize, 'sha256' => hash_final($hash)];
    }

    /**
     * @param  resource  $source
     * @param  callable():void  $assertCurrent
     * @param  callable(int):void  $recordObservedBytes
     * @return array{byte_size:int,sha256:string}
     */
    public function writeStream(
        mixed $source,
        string $locator,
        int $maximumBytes,
        callable $assertCurrent,
        callable $recordObservedBytes,
    ): array {
        if (! is_resource($source)) {
            throw new ManagedAssetUnavailableException('upload_unreadable', 'The uploaded file could not be read.');
        }

        $destinationPath = $this->absolutePath($locator);
        $this->ensureDirectory(dirname($destinationPath));
        $this->assertNoSymlink(dirname($destinationPath));
        $destination = @fopen($destinationPath, 'x+b');

        if (! is_resource($destination)) {
            throw new ManagedAssetUnavailableException('object_write_failed', 'The private asset could not be staged.');
        }

        $hash = hash_init('sha256');
        $byteSize = 0;

        try {
            if (! rewind($source)) {
                throw new ManagedAssetUnavailableException('upload_unreadable', 'The uploaded file could not be read.');
            }

            while (! feof($source)) {
                $assertCurrent();
                $chunk = fread($source, self::CHUNK_BYTES);
                if ($chunk === false) {
                    throw new ManagedAssetUnavailableException('upload_unreadable', 'The uploaded file could not be read.');
                }

                if ($chunk === '') {
                    if (! feof($source)) {
                        throw new ManagedAssetUnavailableException('upload_unreadable', 'The uploaded file could not be read.');
                    }

                    break;
                }

                $chunkSize = strlen($chunk);
                $byteSize += $chunkSize;
                if ($byteSize > $maximumBytes) {
                    throw new ManagedAssetPolicyException('file_too_large', 'The uploaded file exceeds the configured size limit.');
                }

                hash_update($hash, $chunk);
                $offset = 0;
                while ($offset < $chunkSize) {
                    $remaining = $offset === 0 ? $chunk : substr($chunk, $offset);
                    $written = fwrite($destination, $remaining);
                    if ($written === false || $written === 0) {
                        throw new ManagedAssetUnavailableException('object_write_failed', 'The private asset could not be staged.');
                    }

                    $offset += $written;
                }

                $recordObservedBytes($byteSize);
            }

            if ($byteSize === 0 || ! fflush($destination)) {
                throw new ManagedAssetUnavailableException('object_write_failed', 'The private asset could not be staged.');
            }

            if (function_exists('fsync') && ! fsync($destination)) {
                throw new ManagedAssetUnavailableException('object_write_failed', 'The private asset could not be staged.');
            }

            if (! @chmod($destinationPath, 0600)) {
                throw new ManagedAssetUnavailableException('object_permissions_failed', 'Private asset permissions could not be set.');
            }
        } finally {
            fclose($destination);
        }

        return ['byte_size' => $byteSize, 'sha256' => hash_final($hash)];
    }

    /** @return array{byte_size:int,sha256:string} */
    public function digestFile(string $locator, int $maximumBytes): array
    {
        $path = $this->absolutePath($locator);
        $this->assertRegularFile($path);
        $stream = @fopen($path, 'rb');

        if (! is_resource($stream)) {
            throw new ManagedAssetUnavailableException('object_unavailable', 'The private asset is unavailable.');
        }

        try {
            return $this->digestStream($stream, $maximumBytes);
        } finally {
            fclose($stream);
        }
    }

    /** @return resource */
    public function openFile(string $locator): mixed
    {
        $path = $this->absolutePath($locator);
        $this->assertRegularFile($path);
        $stream = @fopen($path, 'rb');

        if (! is_resource($stream)) {
            throw new ManagedAssetUnavailableException('object_unavailable', 'The private asset is unavailable.');
        }

        return $stream;
    }

    /** @return resource|null */
    public function acquireLock(string $lockKey, bool $exclusive): mixed
    {
        if (preg_match('/^[0-9a-f-]{36}$/D', $lockKey) !== 1) {
            throw new ManagedAssetPolicyException('invalid_lock_key', 'Managed storage lock identity is invalid.');
        }

        $lockDirectory = $this->rootPath().DIRECTORY_SEPARATOR.'locks';
        $this->ensureDirectory($lockDirectory);
        $path = $lockDirectory.DIRECTORY_SEPARATOR.$lockKey.'.lock';
        if (is_link($path)) {
            throw new ManagedAssetUnavailableException('lock_unavailable', 'Managed storage lifecycle lock is unavailable.');
        }

        $handle = @fopen($path, 'c+b');
        if (! is_resource($handle)) {
            throw new ManagedAssetUnavailableException('lock_unavailable', 'Managed storage lifecycle lock is unavailable.');
        }

        if (! @chmod($path, 0600)) {
            fclose($handle);
            throw new ManagedAssetUnavailableException('lock_unavailable', 'Managed storage lifecycle lock is unavailable.');
        }
        $mode = ($exclusive ? LOCK_EX : LOCK_SH) | LOCK_NB;
        if (! flock($handle, $mode)) {
            fclose($handle);

            return null;
        }

        return $handle;
    }

    public function ensureWorkDirectory(string $reservationId): string
    {
        $locator = "work/{$reservationId}";
        $path = $this->absolutePath($locator);
        $this->ensureDirectory($path);
        $this->assertNoSymlink($path);

        return $path;
    }

    public function workDirectoryBytes(string $reservationId): int
    {
        $path = $this->absolutePath("work/{$reservationId}");
        if (! is_dir($path)) {
            return 0;
        }

        if (is_link($path)) {
            throw new ManagedAssetUnavailableException('work_directory_unsafe', 'Managed processing output is unavailable.');
        }

        $maximumFiles = max(1, (int) config('document_storage.max_pdf_pages', 10) + 16);
        $fileCount = 0;
        $totalBytes = 0;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS),
        );

        foreach ($iterator as $entry) {
            if ($entry->isLink()) {
                throw new ManagedAssetUnavailableException('work_directory_unsafe', 'Managed processing output is unavailable.');
            }

            if (! $entry->isFile()) {
                continue;
            }

            $fileCount++;
            if ($fileCount > $maximumFiles) {
                throw new ManagedAssetUnavailableException('work_directory_limit_exceeded', 'Managed processing output exceeded its file limit.');
            }

            $totalBytes += (int) $entry->getSize();
        }

        return $totalBytes;
    }

    public function removeWorkDirectory(string $reservationId): bool
    {
        $path = $this->absolutePath("work/{$reservationId}");
        if (! is_dir($path)) {
            return ! file_exists($path) && ! is_link($path);
        }

        if (is_link($path)) {
            return false;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($iterator as $entry) {
            if ($entry->isLink()) {
                return false;
            }

            if ($entry->isDir()) {
                if (! @rmdir($entry->getPathname())) {
                    return false;
                }
            } elseif (! @unlink($entry->getPathname())) {
                return false;
            }
        }

        return @rmdir($path);
    }

    public function unlinkObject(string $locator): bool
    {
        $path = $this->absolutePath($locator);
        if (! file_exists($path) && ! is_link($path)) {
            return true;
        }

        if (is_link($path) || ! is_file($path)) {
            return false;
        }

        return @unlink($path) && ! file_exists($path);
    }

    /** @return array{total_bytes:int,free_bytes:int,source:string} */
    public function measure(): array
    {
        $root = $this->rootPath();
        $total = @disk_total_space($root);
        $free = @disk_free_space($root);

        if (! is_float($total) && ! is_int($total) || ! is_float($free) && ! is_int($free) || $total <= 0 || $free < 0) {
            throw new ManagedAssetCapacityException('capacity_measurement_failed', 'Physical storage capacity could not be measured.');
        }

        return [
            'total_bytes' => (int) $total,
            'free_bytes' => (int) $free,
            'source' => $root,
        ];
    }

    /** @return list<array{locator:string,byte_size:int,mtime:int}> */
    public function listObjectFiles(int $maximumFiles): array
    {
        $root = $this->rootPath();
        $objects = $root.DIRECTORY_SEPARATOR.'objects';
        if (is_link($objects)) {
            throw new ManagedAssetUnavailableException('unmapped_storage_symlink', 'Managed storage contains an unmapped symbolic link.');
        }
        if (! is_dir($objects)) {
            return [];
        }

        $result = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($objects, RecursiveDirectoryIterator::SKIP_DOTS),
        );

        $fileCount = 0;
        foreach ($iterator as $entry) {
            if ($fileCount >= $maximumFiles) {
                throw new ManagedAssetUnavailableException('reconciliation_limit_exceeded', 'Managed storage reconciliation exceeded its bounded file limit.');
            }

            if ($entry->isLink()) {
                throw new ManagedAssetUnavailableException('unmapped_storage_symlink', 'Managed storage contains an unmapped symbolic link.');
            }
            if (! $entry->isFile()) {
                continue;
            }

            $fileCount++;
            $relative = substr($entry->getPathname(), strlen($root) + 1);
            $locator = str_replace(DIRECTORY_SEPARATOR, '/', $relative);
            $this->absolutePath($locator);
            $result[] = [
                'locator' => $locator,
                'byte_size' => (int) $entry->getSize(),
                'mtime' => (int) $entry->getMTime(),
            ];
        }

        return $result;
    }

    /** @return list<array{reservation_id:string,byte_size:int}> */
    public function listWorkDirectories(int $maximumDirectories): array
    {
        $workRoot = $this->rootPath().DIRECTORY_SEPARATOR.'work';
        if (is_link($workRoot)) {
            throw new ManagedAssetUnavailableException('unmapped_work_symlink', 'Managed processing storage contains an unmapped symbolic link.');
        }
        if (! is_dir($workRoot)) {
            return [];
        }

        $result = [];
        $directoryCount = 0;
        foreach (new \DirectoryIterator($workRoot) as $entry) {
            if ($entry->isDot()) {
                continue;
            }
            if ($entry->isLink()
                || ! $entry->isDir()
                || preg_match('/^[0-9a-f-]{36}$/D', $entry->getFilename()) !== 1) {
                throw new ManagedAssetUnavailableException('unmapped_work_path', 'Managed processing storage contains an unknown path.');
            }
            if ($directoryCount >= $maximumDirectories) {
                throw new ManagedAssetUnavailableException('reconciliation_limit_exceeded', 'Managed processing storage exceeded its bounded directory limit.');
            }

            $directoryCount++;

            $reservationId = $entry->getFilename();
            $result[] = [
                'reservation_id' => $reservationId,
                'byte_size' => $this->workDirectoryBytes($reservationId),
            ];
        }

        return $result;
    }

    public function absoluteWorkFile(string $workDirectory, string $processorPath): string
    {
        $realWorkDirectory = realpath($workDirectory);
        $realOutput = realpath($processorPath);
        if ($realWorkDirectory === false
            || $realOutput === false
            || is_link($processorPath)
            || ! is_file($realOutput)
            || ! str_starts_with($realOutput, rtrim($realWorkDirectory, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)) {
            throw new ManagedAssetProcessingException('unsafe_derivative_path', 'The document processor returned an unsafe derivative path.');
        }

        return $realOutput;
    }

    private function ensureDirectory(string $path): void
    {
        if (is_link($path)) {
            throw new ManagedAssetUnavailableException('private_root_invalid', 'Managed storage directory cannot be a symbolic link.');
        }

        if (! is_dir($path) && ! @mkdir($path, 0700, true) && ! is_dir($path)) {
            throw new ManagedAssetUnavailableException('private_root_unavailable', 'Private managed storage is unavailable.');
        }

        $diskName = (string) config('document_storage.disk', '');
        $diskRoot = Storage::disk($diskName)->path('');
        $resolvedDiskRoot = is_string($diskRoot) && ! is_link($diskRoot) ? realpath($diskRoot) : false;
        $resolvedPath = realpath($path);
        if (! is_dir($path)
            || is_link($path)
            || $resolvedPath === false
            || $resolvedDiskRoot === false
            || ($resolvedPath !== $resolvedDiskRoot
                && ! str_starts_with($resolvedPath.DIRECTORY_SEPARATOR, rtrim($resolvedDiskRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR))) {
            throw new ManagedAssetUnavailableException('private_root_invalid', 'Managed storage directory is outside its private filesystem root.');
        }

        if (! @chmod($path, 0700)) {
            throw new ManagedAssetUnavailableException('private_root_invalid', 'Managed storage directory permissions could not be set.');
        }
    }

    private function assertNoSymlink(string $path): void
    {
        $realPath = realpath($path);
        if ($realPath === false || is_link($path)) {
            throw new ManagedAssetUnavailableException('private_root_invalid', 'Managed storage directory is unsafe.');
        }
    }

    private function assertRegularFile(string $path): void
    {
        clearstatcache(true, $path);
        if (is_link($path) || ! is_file($path)) {
            throw new ManagedAssetUnavailableException('object_unavailable', 'The private asset is unavailable.');
        }
    }
}
