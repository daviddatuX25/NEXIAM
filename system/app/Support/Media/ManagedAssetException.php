<?php

declare(strict_types=1);

namespace App\Support\Media;

use RuntimeException;
use Throwable;

class ManagedAssetException extends RuntimeException
{
    public function __construct(
        public readonly string $failureCode,
        string $message,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, previous: $previous);
    }
}
