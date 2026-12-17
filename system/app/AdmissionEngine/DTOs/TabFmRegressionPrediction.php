<?php

namespace App\AdmissionEngine\DTOs;

final readonly class TabFmRegressionPrediction
{
    /**
     * @param  list<int|float>  $rawPredictions
     * @param  array{package: string, package_version: string, model_task: string, checkpoint_identity: string, checkpoint_sha256: string}  $modelProvenance
     */
    public function __construct(
        public string $requestId,
        public string $requestDigest,
        public string $inputContractIdentity,
        public string $targetDefinitionIdentity,
        public string $processingPurpose,
        public array $rawPredictions,
        public string $inferenceBackend,
        public array $modelProvenance,
    ) {}
}
