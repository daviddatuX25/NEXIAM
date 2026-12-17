<?php

namespace Tests\Support;

use App\AdmissionEngine\Contracts\RegressionPredictor;
use App\AdmissionEngine\DTOs\TabFmRegressionPrediction;
use JsonException;

final class ConstantDecimalRegressionPredictor implements RegressionPredictor
{
    public int $calls = 0;

    public function __construct(private readonly float $value = 0.42) {}

    /** @param array<string,mixed> $serverCapturedEnvelope */
    public function predict(array $serverCapturedEnvelope): TabFmRegressionPrediction
    {
        $this->calls++;
        $requestId = $serverCapturedEnvelope['request_id'] ?? null;
        $contract = $serverCapturedEnvelope['input_contract_identity'] ?? null;
        $target = $serverCapturedEnvelope['target_definition_identity'] ?? null;
        $purpose = $serverCapturedEnvelope['processing_purpose'] ?? null;
        if (! is_string($requestId) || ! is_string($contract) || ! is_string($target) || ! is_string($purpose)) {
            throw new \InvalidArgumentException('The CMI test adapter requires the server-captured regression envelope.');
        }

        try {
            $digest = hash('sha256', json_encode($serverCapturedEnvelope, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));
        } catch (JsonException $exception) {
            throw new \InvalidArgumentException('The CMI test envelope must be JSON serializable.', previous: $exception);
        }

        return new TabFmRegressionPrediction(
            requestId: $requestId,
            requestDigest: $digest,
            inputContractIdentity: $contract,
            targetDefinitionIdentity: $target,
            processingPurpose: $purpose,
            rawPredictions: [$this->value],
            inferenceBackend: 'test_adapter_not_tabpfn',
            modelProvenance: [
                'package' => 'test_adapter_not_a_model',
                'package_version' => 'test-only',
                'model_task' => 'constant_decimal_test_output_not_tabpfn',
                'checkpoint_identity' => 'test_adapter_not_a_model',
                'checkpoint_sha256' => hash('sha256', 'test_adapter_not_a_model'),
            ],
        );
    }
}
