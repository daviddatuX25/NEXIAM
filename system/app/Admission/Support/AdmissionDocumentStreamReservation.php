<?php

declare(strict_types=1);

namespace App\Admission\Support;

use RuntimeException;

final class AdmissionDocumentStreamReservation
{
    private bool $released = false;

    /**
     * @param resource $lockHandle
     */
    public function __construct(
        public readonly string $sessionBindingHash,
        public readonly int $generation,
        public readonly int $slot,
        private mixed $lockHandle,
    ) {}

    public function release(): void
    {
        if ($this->released) {
            return;
        }
        $this->released = true;
        if (! is_resource($this->lockHandle)) {
            return;
        }
        if (! flock($this->lockHandle, LOCK_UN)) {
            fclose($this->lockHandle);
            throw new RuntimeException('The document stream lock could not be released.');
        }
        fclose($this->lockHandle);
    }

    public function __destruct()
    {
        try {
            $this->release();
        } catch (RuntimeException) {
        }
    }
}
