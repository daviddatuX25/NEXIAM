<?php

namespace App\AdmissionEngine\Exceptions;

use RuntimeException;

final class BenchmarkDraftConflict extends RuntimeException
{
    public function __construct(public readonly string $conflictCode, string $message)
    {
        parent::__construct($message);
    }
}
