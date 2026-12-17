<?php

declare(strict_types=1);

namespace App\Support\Media;

use Closure;
use RuntimeException;
use Throwable;

final class ManagedAssetReadLease
{
    private bool $closed = false;

    /**
     * @param resource $stream
     * @param resource|list<resource> $lockHandle
     */
    public function __construct(
        public readonly string $assetId,
        public readonly string $revisionId,
        public readonly string $mime,
        public readonly int $byteSize,
        public readonly string $sha256,
        private mixed $stream,
        private mixed $lockHandle,
        private readonly Closure $releaseClaim,
    ) {}

    /** @return resource */
    public function stream(): mixed
    {
        if ($this->closed || ! is_resource($this->stream)) {
            throw new RuntimeException('The managed asset read lease is closed.');
        }

        return $this->stream;
    }

    public function close(): void
    {
        if ($this->closed) {
            return;
        }

        $this->closed = true;
        $failure = null;

        try {
            ($this->releaseClaim)();
        } catch (Throwable $exception) {
            $failure = $exception;
        } finally {
            if (is_resource($this->stream)) {
                fclose($this->stream);
            }

            foreach (is_array($this->lockHandle) ? $this->lockHandle : [$this->lockHandle] as $lockHandle) {
                if (is_resource($lockHandle)) {
                    flock($lockHandle, LOCK_UN);
                    fclose($lockHandle);
                }
            }
        }

        if ($failure !== null) {
            throw $failure;
        }
    }

    public function __destruct()
    {
        try {
            $this->close();
        } catch (Throwable) {
            // The durable read claim and OS lock reconciliation remain authoritative.
        }
    }
}
