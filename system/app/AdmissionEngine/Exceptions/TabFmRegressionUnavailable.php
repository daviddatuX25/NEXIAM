<?php

namespace App\AdmissionEngine\Exceptions;

use RuntimeException;

class TabFmRegressionUnavailable extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
