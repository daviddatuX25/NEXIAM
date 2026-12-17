<?php

namespace App\AdmissionEngine\Providers;

use App\AdmissionEngine\Contracts\RegressionPredictor;
use App\AdmissionEngine\DTOs\TabFmRegressionPrediction;
use App\AdmissionEngine\Exceptions\TabFmRegressionOutcomeUnknown;
use App\AdmissionEngine\Exceptions\TabFmRegressionUnavailable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use JsonException;

final class TabFmRegressionClient implements RegressionPredictor
{
    private const PROTOCOL = 'tabfm-regression-matrix-v1';

    private const ENDPOINT = '/inference/tabpfn-regression';

    private const BACKEND = 'tabpfn_pytorch_regression';

    private const PACKAGE_VERSION = '9.1.0';

    private const CHECKPOINT_IDENTITY = 'Prior-Labs/tabpfn_3/tabpfn-v3-regressor-v3_default.ckpt';

    private const CHECKPOINT_SHA256 = '311ce18d97e9533d8585eaadafe040fbdd8070533209ed8696641dadc97a7301';

    private const MAX_BODY_BYTES = 2_000_000;

    private const UNRESOLVED_TARGET_DEFINITION = 'decimal-target-definition-unresolved-v1';

    /** @var list<string> */
    private const SAFE_REASONS = [
        'checkpoint_hash_pin_mismatch',
        'checkpoint_identity_mismatch',
        'checkpoint_path_must_be_absolute',
        'device_not_configured',
        'checkpoint_file_missing',
        'checkpoint_file_unreadable',
        'checkpoint_hash_mismatch',
        'model_execution_failed',
        'model_initialization_failed',
        'tabpfn_package_missing',
        'tabpfn_package_version_mismatch',
        'tabpfn_package_version_unavailable',
        'model_not_initialized',
        'operational_limits_not_configured',
        'processing_purpose_missing',
        'signing_secret_not_configured',
        'target_definition_identity_missing',
        'target_definition_unresolved',
        'timeouts_not_configured',
        'busy',
        'execution_failed',
        'model_prediction_not_finite',
        'model_prediction_not_numeric',
        'model_prediction_shape_invalid',
        'execution_disabled',
    ];

    /** @var list<string> */
    private const PRE_EXECUTION_REASONS = [
        'busy',
        'checkpoint_file_missing',
        'checkpoint_file_unreadable',
        'checkpoint_hash_mismatch',
        'checkpoint_hash_pin_mismatch',
        'checkpoint_identity_mismatch',
        'checkpoint_path_must_be_absolute',
        'device_not_configured',
        'execution_disabled',
        'input_contract_identity_missing',
        'model_initialization_failed',
        'model_not_initialized',
        'operational_limits_not_configured',
        'processing_purpose_missing',
        'signing_secret_not_configured',
        'tabpfn_package_missing',
        'tabpfn_package_version_mismatch',
        'tabpfn_package_version_unavailable',
        'target_definition_identity_missing',
        'target_definition_unresolved',
    ];

    /** @var array<int, string> */
    private const PRE_EXECUTION_HTTP_ERRORS = [
        400 => 'invalid_request',
        401 => 'unauthorized',
        404 => 'not_found',
        408 => 'request_timeout',
    ];

    /** @return array{status: string, ready: bool, reason: ?string, protocol: string, provenance: ?array<string, string>} */
    public function health(): array
    {
        $localReason = $this->executionHoldReason();
        $token = (string) config('admission_engine.tabfm_regression.signing_secret', '');
        $endpoint = trim((string) config('admission_engine.tabfm_regression.endpoint', ''));
        $workerHealth = null;
        $workerRespondedSuccessfully = false;

        if ($token !== '' && $this->validEndpoint($endpoint) && $this->validTimeouts()) {
            try {
                $response = $this->request($token)->get(rtrim($endpoint, '/').'/health');
                $workerRespondedSuccessfully = $response->ok();
                $decoded = $this->decodeObject($response->body());
                if ($decoded !== null) {
                    $workerHealth = $decoded;
                }
            } catch (ConnectionException|TabFmRegressionUnavailable) {
                $workerHealth = null;
            }
        }

        $workerReady = $workerRespondedSuccessfully && is_array($workerHealth)
            && ($workerHealth['status'] ?? null) === 'ready'
            && ($workerHealth['ready'] ?? null) === true
            && ($workerHealth['inference_backend'] ?? null) === self::BACKEND;
        $provenance = $workerReady ? $this->validProvenance($workerHealth['model_provenance'] ?? null) : null;
        $ready = $localReason === null && $workerReady && $provenance !== null;
        $reason = $ready ? null : ($localReason ?? $this->safeReason($workerHealth['reason'] ?? null) ?? 'worker_unavailable');

        return [
            'status' => $ready ? 'ready' : 'unavailable',
            'ready' => $ready,
            'reason' => $reason,
            'protocol' => self::PROTOCOL,
            'provenance' => $provenance,
        ];
    }

    /**
     * Send only a server-captured numeric matrix using the versioned worker contract.
     *
     * @param  array<string, mixed>  $serverCapturedEnvelope
     */
    public function predict(array $serverCapturedEnvelope): TabFmRegressionPrediction
    {
        $reason = $this->executionHoldReason();
        if ($reason !== null) {
            throw new TabFmRegressionUnavailable($reason);
        }

        $request = $this->validateEnvelope($serverCapturedEnvelope);
        try {
            $body = json_encode($request, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
        } catch (JsonException) {
            throw new TabFmRegressionUnavailable('request_not_serializable');
        }
        if (strlen($body) > self::MAX_BODY_BYTES) {
            throw new TabFmRegressionUnavailable('request_contract_invalid');
        }
        $endpoint = rtrim((string) config('admission_engine.tabfm_regression.endpoint'), '/');
        $token = (string) config('admission_engine.tabfm_regression.signing_secret');
        try {
            $response = $this->request($token)
                ->withBody($body, 'application/json')
                ->post($endpoint.self::ENDPOINT);
        } catch (ConnectionException) {
            throw new TabFmRegressionOutcomeUnknown('worker_unavailable');
        }

        if (! $response->successful()) {
            $decoded = $this->decodeObject($response->body());
            $preExecutionReason = $this->preExecutionRejectionReason($response->status(), $decoded);
            if ($preExecutionReason !== null) {
                throw new TabFmRegressionUnavailable($preExecutionReason);
            }

            throw new TabFmRegressionOutcomeUnknown('worker_unavailable');
        }

        $decoded = $this->decodeObject($response->body());
        if ($decoded === null) {
            throw new TabFmRegressionOutcomeUnknown('worker_response_invalid');
        }

        return $this->predictionFromResponse($decoded, $request, hash('sha256', $body));
    }

    private function request(string $token): PendingRequest
    {
        return Http::acceptJson()
            ->withToken($token)
            ->connectTimeout((float) config('admission_engine.tabfm_regression.connect_timeout_seconds', 2.0))
            ->timeout((float) config('admission_engine.tabfm_regression.timeout_seconds', 10.0))
            ->withoutRedirecting();
    }

    private function preExecutionRejectionReason(int $status, ?array $decoded): ?string
    {
        if ($decoded === null) {
            return null;
        }

        $expectedError = self::PRE_EXECUTION_HTTP_ERRORS[$status] ?? null;
        if ($expectedError !== null && ($decoded['error'] ?? null) === $expectedError) {
            return $this->safeReason($decoded['reason'] ?? null) ?? 'worker_unavailable';
        }

        if ($status !== 503 || ($decoded['status'] ?? null) !== 'unavailable') {
            return null;
        }

        $reason = $decoded['reason'] ?? null;
        if (! is_string($reason) || ! in_array($reason, self::PRE_EXECUTION_REASONS, true)) {
            return null;
        }

        return $this->safeReason($reason) ?? 'worker_unavailable';
    }

    /** @param array<string, mixed> $envelope
     * @return array<string, mixed>
     */
    private function validateEnvelope(array $envelope): array
    {
        $expectedKeys = [
            'protocol', 'request_id', 'input_contract_identity', 'target_definition_identity',
            'processing_purpose', 'feature_keys', 'context_exemplars', 'queries',
        ];
        $keys = array_keys($envelope);
        sort($keys);
        $expectedSorted = $expectedKeys;
        sort($expectedSorted);
        if ($keys !== $expectedSorted || $envelope['protocol'] !== self::PROTOCOL) {
            throw new TabFmRegressionUnavailable('request_contract_invalid');
        }

        foreach (['request_id', 'input_contract_identity', 'target_definition_identity', 'processing_purpose'] as $field) {
            if (! is_string($envelope[$field]) || $envelope[$field] === '') {
                throw new TabFmRegressionUnavailable('request_contract_invalid');
            }
        }
        if (! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/D', $envelope['request_id'])) {
            throw new TabFmRegressionUnavailable('request_contract_invalid');
        }

        $config = 'admission_engine.tabfm_regression.';
        if ($envelope['target_definition_identity'] === self::UNRESOLVED_TARGET_DEFINITION) {
            throw new TabFmRegressionUnavailable('target_definition_unresolved');
        }
        if ($envelope['input_contract_identity'] !== config($config.'input_contract_identity')
            || $envelope['target_definition_identity'] !== config($config.'target_definition_identity')
            || $envelope['processing_purpose'] !== config($config.'processing_purpose')) {
            throw new TabFmRegressionUnavailable('request_contract_invalid');
        }

        $features = $envelope['feature_keys'];
        if (! is_array($features) || ! array_is_list($features) || $features === []
            || count($features) > ($this->configuredLimit('max_features') ?? 0)) {
            throw new TabFmRegressionUnavailable('request_contract_invalid');
        }
        $seen = [];
        foreach ($features as $feature) {
            if (! is_string($feature) || trim($feature) === '' || isset($seen[$feature])) {
                throw new TabFmRegressionUnavailable('request_contract_invalid');
            }
            $seen[$feature] = true;
        }

        $context = $envelope['context_exemplars'];
        if (! is_array($context) || ! array_is_list($context) || $context === []
            || count($context) > ($this->configuredLimit('max_context_rows') ?? 0)) {
            throw new TabFmRegressionUnavailable('request_contract_invalid');
        }
        foreach ($context as $row) {
            if (! is_array($row) || array_diff(array_keys($row), ['values', 'target_y']) !== []
                || count($row) !== 2 || ! array_key_exists('values', $row) || ! array_key_exists('target_y', $row)) {
                throw new TabFmRegressionUnavailable('request_contract_invalid');
            }
            $this->validateVector($row['values'], count($features));
            $this->validateNumber($row['target_y']);
        }

        $queries = $envelope['queries'];
        if (! is_array($queries) || ! array_is_list($queries) || $queries === []
            || count($queries) > ($this->configuredLimit('max_queries') ?? 0)) {
            throw new TabFmRegressionUnavailable('request_contract_invalid');
        }
        foreach ($queries as $row) {
            if (! is_array($row) || count($row) !== 1 || array_keys($row) !== ['values']) {
                throw new TabFmRegressionUnavailable('request_contract_invalid');
            }
            $this->validateVector($row['values'], count($features));
        }

        return $envelope;
    }

    private function validateVector(mixed $values, int $width): void
    {
        if (! is_array($values) || ! array_is_list($values) || count($values) !== $width) {
            throw new TabFmRegressionUnavailable('request_contract_invalid');
        }
        foreach ($values as $value) {
            $this->validateNumber($value);
        }
    }

    private function validateNumber(mixed $value): void
    {
        if ((! is_int($value) && ! is_float($value)) || ! is_finite((float) $value)) {
            throw new TabFmRegressionUnavailable('request_contract_invalid');
        }
    }

    /** @param array<string, mixed> $response
     * @param  array<string, mixed>  $request
     */
    private function predictionFromResponse(array $response, array $request, string $bodyDigest): TabFmRegressionPrediction
    {
        $predictions = $response['predictions'] ?? null;
        $provenance = $this->validProvenance($response['model_provenance'] ?? null);
        if (($response['status'] ?? null) !== 'evaluated'
            || ($response['protocol'] ?? null) !== self::PROTOCOL
            || ($response['request_id'] ?? null) !== $request['request_id']
            || ($response['request_digest'] ?? null) !== $bodyDigest
            || ($response['input_contract_identity'] ?? null) !== $request['input_contract_identity']
            || ($response['target_definition_identity'] ?? null) !== $request['target_definition_identity']
            || ($response['processing_purpose'] ?? null) !== $request['processing_purpose']
            || ($response['inference_backend'] ?? null) !== self::BACKEND
            || ! is_array($predictions) || ! array_is_list($predictions)
            || count($predictions) !== count($request['queries']) || $provenance === null) {
            throw new TabFmRegressionOutcomeUnknown('worker_response_invalid');
        }
        foreach ($predictions as $prediction) {
            if ((! is_int($prediction) && ! is_float($prediction)) || ! is_finite((float) $prediction)) {
                throw new TabFmRegressionOutcomeUnknown('worker_response_invalid');
            }
        }

        return new TabFmRegressionPrediction(
            requestId: $request['request_id'],
            requestDigest: $bodyDigest,
            inputContractIdentity: $request['input_contract_identity'],
            targetDefinitionIdentity: $request['target_definition_identity'],
            processingPurpose: $request['processing_purpose'],
            rawPredictions: $predictions,
            inferenceBackend: self::BACKEND,
            modelProvenance: $provenance,
        );
    }

    /** @return array{package: string, package_version: string, model_task: string, checkpoint_identity: string, checkpoint_sha256: string}|null */
    private function validProvenance(mixed $value): ?array
    {
        if (! is_array($value)
            || ($value['package'] ?? null) !== 'tabpfn'
            || ($value['package_version'] ?? null) !== self::PACKAGE_VERSION
            || ($value['model_task'] ?? null) !== 'regression'
            || ($value['checkpoint_identity'] ?? null) !== self::CHECKPOINT_IDENTITY
            || ($value['checkpoint_sha256'] ?? null) !== self::CHECKPOINT_SHA256) {
            return null;
        }

        return [
            'package' => 'tabpfn',
            'package_version' => self::PACKAGE_VERSION,
            'model_task' => 'regression',
            'checkpoint_identity' => self::CHECKPOINT_IDENTITY,
            'checkpoint_sha256' => self::CHECKPOINT_SHA256,
        ];
    }

    /** @return array<string, mixed>|null */
    private function decodeObject(string $body): ?array
    {
        try {
            $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        return is_array($decoded) && ! array_is_list($decoded) ? $decoded : null;
    }

    public function configurationReadinessReason(
        string $inputContractIdentity,
        string $targetDefinitionIdentity,
        string $processingPurpose,
        int $featureCount,
        int $contextRows,
        int $queryCount,
    ): ?string {
        $holdReason = $this->executionHoldReason();
        if ($holdReason !== null) {
            return $holdReason;
        }

        $prefix = 'admission_engine.tabfm_regression.';
        if ($inputContractIdentity !== config($prefix.'input_contract_identity')
            || $targetDefinitionIdentity !== config($prefix.'target_definition_identity')
            || $processingPurpose !== config($prefix.'processing_purpose')) {
            return 'request_contract_invalid';
        }
        if ($featureCount < 1 || $featureCount > ($this->configuredLimit('max_features') ?? 0)
            || $contextRows < 1 || $contextRows > ($this->configuredLimit('max_context_rows') ?? 0)
            || $queryCount < 1 || $queryCount > ($this->configuredLimit('max_queries') ?? 0)) {
            return 'request_contract_invalid';
        }

        return null;
    }

    public function hasGenuineRegressionProvenance(mixed $value): bool
    {
        return $this->validProvenance($value) !== null;
    }

    private function executionHoldReason(): ?string
    {
        $prefix = 'admission_engine.tabfm_regression.';
        if (config($prefix.'execution_enabled') !== true) {
            return 'execution_disabled';
        }
        if (trim((string) config($prefix.'input_contract_identity', '')) === '') {
            return 'input_contract_identity_missing';
        }
        $target = (string) config($prefix.'target_definition_identity', '');
        if ($target === self::UNRESOLVED_TARGET_DEFINITION) {
            return 'target_definition_unresolved';
        }
        if ($target === '') {
            return 'target_definition_identity_missing';
        }
        if (trim((string) config($prefix.'processing_purpose', '')) === '') {
            return 'processing_purpose_missing';
        }
        foreach (['max_context_rows', 'max_features', 'max_queries'] as $limit) {
            if ($this->configuredLimit($limit) === null) {
                return 'operational_limits_not_configured';
            }
        }
        if (! $this->validTimeouts()) {
            return 'timeouts_not_configured';
        }
        $endpoint = trim((string) config($prefix.'endpoint', ''));
        if (! $this->validEndpoint($endpoint)) {
            return 'worker_unavailable';
        }
        if (strlen((string) config($prefix.'signing_secret', '')) < 32) {
            return 'signing_secret_not_configured';
        }

        return null;
    }

    private function configuredLimit(string $name): ?int
    {
        $rawValue = config('admission_engine.tabfm_regression.'.$name);
        $maximum = match ($name) {
            'max_context_rows', 'max_queries' => 100_000,
            'max_features' => 512,
            default => 0,
        };
        if ((! is_int($rawValue) && ! is_string($rawValue))
            || ! preg_match('/^[1-9][0-9]*$/D', (string) $rawValue)) {
            return null;
        }

        $value = (int) $rawValue;

        return $value <= $maximum ? $value : null;
    }

    private function validTimeouts(): bool
    {
        $connectTimeout = (float) config('admission_engine.tabfm_regression.connect_timeout_seconds', 2.0);
        $timeout = (float) config('admission_engine.tabfm_regression.timeout_seconds', 10.0);

        return is_finite($connectTimeout)
            && is_finite($timeout)
            && $connectTimeout > 0
            && $timeout > 0
            && $connectTimeout <= $timeout
            && $timeout <= 120;
    }

    private function validEndpoint(string $endpoint): bool
    {
        return filter_var($endpoint, FILTER_VALIDATE_URL) !== false
            && in_array(parse_url($endpoint, PHP_URL_SCHEME), ['http', 'https'], true)
            && parse_url($endpoint, PHP_URL_USER) === null
            && parse_url($endpoint, PHP_URL_PASS) === null
            && parse_url($endpoint, PHP_URL_QUERY) === null
            && parse_url($endpoint, PHP_URL_FRAGMENT) === null;
    }

    private function safeReason(mixed $reason): ?string
    {
        return is_string($reason) && in_array($reason, self::SAFE_REASONS, true) ? $reason : null;
    }
}
