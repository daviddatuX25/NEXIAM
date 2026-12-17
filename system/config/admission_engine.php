<?php

return [
    'successor_authoring_enabled' => (bool) env('ADMISSION_ENGINE_SUCCESSOR_AUTHORING_ENABLED', false),
    'synthetic_generation_enabled' => (bool) env('ADMISSION_ENGINE_SYNTHETIC_GENERATION_ENABLED', false),
    'synthetic_cmi_enabled' => (bool) env('ADMISSION_ENGINE_SYNTHETIC_CMI_ENABLED', false),
    'profile_generation_enabled' => (bool) env('ADMISSION_ENGINE_PROFILE_GENERATION_ENABLED', false),
    'cmi_enabled' => (bool) env('ADMISSION_ENGINE_CMI_ENABLED', false),
    'tabfm' => [
        'driver' => env('ADMISSION_ENGINE_TABFM_DRIVER', 'http'),
        'endpoint' => rtrim((string) env('ADMISSION_ENGINE_TABFM_ENDPOINT', 'http://tabfm-inference:8101'), '/'),
        'timeout_seconds' => (float) env('ADMISSION_ENGINE_TABFM_TIMEOUT', 3.0),
        'version' => 'tabfm-pairwise-v1',
        'institutional_use_approved' => env('TABPFN_INSTITUTIONAL_USE_APPROVED', false) === true
            || (is_string(env('TABPFN_INSTITUTIONAL_USE_APPROVED', false)) && strtolower(env('TABPFN_INSTITUTIONAL_USE_APPROVED')) === 'true'),
        'hosted_use_approved' => env('TABPFN_HOSTED_USE_APPROVED', false) === true
            || (is_string(env('TABPFN_HOSTED_USE_APPROVED', false)) && strtolower(env('TABPFN_HOSTED_USE_APPROVED')) === 'true'),
        'checkpoint_id' => (string) env('TABPFN_CHECKPOINT_ID', ''),
        'checkpoint_sha256' => (string) env('TABPFN_CHECKPOINT_SHA256', ''),
        'package_version' => (string) env('TABPFN_PACKAGE_VERSION', '9.1.0'),
    ],
    'tabfm_regression' => [
        'endpoint' => rtrim((string) env('TABPFN_REGRESSION_ENDPOINT', 'http://tabfm-regression:8102'), '/'),
        'signing_secret' => (static function (): string {
            $direct = (string) env('TABPFN_REGRESSION_SIGNING_SECRET', '');
            if ($direct !== '') {
                return $direct;
            }
            $secretFile = (string) env('TABPFN_REGRESSION_SIGNING_SECRET_FILE', '/run/secrets/tabfm_regression_signing');
            if ($secretFile !== '' && is_file($secretFile) && is_readable($secretFile)) {
                return trim((string) file_get_contents($secretFile));
            }

            return '';
        })(),
        'execution_enabled' => env('TABPFN_REGRESSION_EXECUTION_ENABLED', false) === true
            || (is_string(env('TABPFN_REGRESSION_EXECUTION_ENABLED', false)) && strtolower(env('TABPFN_REGRESSION_EXECUTION_ENABLED')) === 'true'),
        'input_contract_identity' => (string) env('TABPFN_REGRESSION_INPUT_CONTRACT_IDENTITY', ''),
        'target_definition_identity' => (string) env('TABPFN_REGRESSION_TARGET_DEFINITION_IDENTITY', ''),
        'processing_purpose' => (string) env('TABPFN_REGRESSION_PROCESSING_PURPOSE', ''),
        'max_context_rows' => env('TABPFN_REGRESSION_MAX_CONTEXT_ROWS'),
        'max_features' => env('TABPFN_REGRESSION_MAX_FEATURES'),
        'max_queries' => env('TABPFN_REGRESSION_MAX_QUERIES'),
        'connect_timeout_seconds' => (float) env('TABPFN_REGRESSION_CONNECT_TIMEOUT', 2.0),
        'timeout_seconds' => (float) env('TABPFN_REGRESSION_TIMEOUT', 10.0),
        'command_deadline_seconds' => (int) env('CMI_COMMAND_DEADLINE_SECONDS', 60),
        'protocol' => 'tabfm-regression-matrix-v1',
    ],
    'cmi_preparation' => [
        'enabled' => env('CMI_PREPARATION_ENABLED', true) === true
            || (is_string(env('CMI_PREPARATION_ENABLED', true)) && strtolower(env('CMI_PREPARATION_ENABLED')) === 'true'),
        'consumers' => (int) env('CMI_PREPARATION_CONSUMERS', 1),
        'job_timeout_seconds' => (int) env('CMI_PREPARATION_JOB_TIMEOUT_SECONDS', 210),
        'worker_timeout_seconds' => (int) env('CMI_PREPARATION_WORKER_TIMEOUT_SECONDS', 240),
        'provider_timeout_seconds' => (float) env('CMI_PREPARATION_PROVIDER_TIMEOUT_SECONDS', 120),
        'command_deadline_seconds' => (int) env('CMI_PREPARATION_COMMAND_DEADLINE_SECONDS', 180),
        'queue_connection' => 'cmi-preparation',
        'queue' => 'cmi-preparation',
    ],
    'yukee' => [
        'artifact_path' => env('ADMISSION_ENGINE_YUKEE_ARTIFACT', storage_path('app/models/yukee_kmeans.joblib')),
        'version' => 'yukee-kmeans-v1',
    ],
];
