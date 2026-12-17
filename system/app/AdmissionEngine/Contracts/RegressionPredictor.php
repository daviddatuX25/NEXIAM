<?php

namespace App\AdmissionEngine\Contracts;

use App\AdmissionEngine\DTOs\TabFmRegressionPrediction;

interface RegressionPredictor
{
    /** @param array<string,mixed> $serverCapturedEnvelope */
    public function predict(array $serverCapturedEnvelope): TabFmRegressionPrediction;
}
