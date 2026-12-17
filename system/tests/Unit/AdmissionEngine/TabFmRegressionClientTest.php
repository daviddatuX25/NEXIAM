<?php

use App\AdmissionEngine\DTOs\TabFmRegressionPrediction;
use App\AdmissionEngine\Exceptions\TabFmRegressionOutcomeUnknown;
use App\AdmissionEngine\Exceptions\TabFmRegressionUnavailable;
use App\AdmissionEngine\Providers\TabFmRegressionClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function configureRegressionClient(array $overrides = []): void
{
    config([
        'admission_engine.tabfm_regression.endpoint' => 'http://127.0.0.1:18989',
        'admission_engine.tabfm_regression.signing_secret' => str_repeat('s', 40),
        'admission_engine.tabfm_regression.execution_enabled' => true,
        'admission_engine.tabfm_regression.input_contract_identity' => 'input-contract-v1',
        'admission_engine.tabfm_regression.target_definition_identity' => 'approved-target-v1',
        'admission_engine.tabfm_regression.processing_purpose' => 'approved-processing-purpose',
        'admission_engine.tabfm_regression.max_context_rows' => 8,
        'admission_engine.tabfm_regression.max_features' => 4,
        'admission_engine.tabfm_regression.max_queries' => 4,
        'admission_engine.tabfm_regression.connect_timeout_seconds' => 1.0,
        'admission_engine.tabfm_regression.timeout_seconds' => 3.0,
    ]);
    config($overrides);
}

/** @return array<string, mixed> */
function regressionEnvelope(): array
{
    return [
        'protocol' => 'tabfm-regression-matrix-v1',
        'request_id' => '123e4567-e89b-42d3-a456-426614174000',
        'input_contract_identity' => 'input-contract-v1',
        'target_definition_identity' => 'approved-target-v1',
        'processing_purpose' => 'approved-processing-purpose',
        'feature_keys' => ['approved_numeric_feature'],
        'context_exemplars' => [
            ['values' => [1.125], 'target_y' => 17.625],
            ['values' => [2.25], 'target_y' => 34.875],
        ],
        'queries' => [['values' => [3.375]]],
    ];
}

/** @return array<string, mixed> */
function regressionProvenance(): array
{
    return [
        'package' => 'tabpfn',
        'package_version' => '9.1.0',
        'model_task' => 'regression',
        'checkpoint_identity' => 'Prior-Labs/tabpfn_3/tabpfn-v3-regressor-v3_default.ckpt',
        'checkpoint_sha256' => '311ce18d97e9533d8585eaadafe040fbdd8070533209ed8696641dadc97a7301',
    ];
}

/** @param array<string, mixed> $request
 * @param  list<int|float>  $predictions
 * @return array<string, mixed>
 */
function regressionResponse(array $request, array $predictions): array
{
    $body = json_encode($request, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);

    return [
        'status' => 'evaluated',
        'protocol' => 'tabfm-regression-matrix-v1',
        'request_id' => $request['request_id'],
        'request_digest' => hash('sha256', $body),
        'input_contract_identity' => $request['input_contract_identity'],
        'target_definition_identity' => $request['target_definition_identity'],
        'processing_purpose' => $request['processing_purpose'],
        'predictions' => $predictions,
        'inference_backend' => 'tabpfn_pytorch_regression',
        'model_provenance' => regressionProvenance(),
    ];
}

test('disabled execution fails closed without making an HTTP request', function (): void {
    configureRegressionClient(['admission_engine.tabfm_regression.execution_enabled' => false]);
    Http::preventStrayRequests();

    expect(fn () => app(TabFmRegressionClient::class)->predict(regressionEnvelope()))
        ->toThrow(TabFmRegressionUnavailable::class, 'execution_disabled');
});

test('missing operational limits stop prediction before HTTP', function (): void {
    Http::preventStrayRequests();
    configureRegressionClient(['admission_engine.tabfm_regression.max_context_rows' => null]);
    expect(fn () => app(TabFmRegressionClient::class)->predict(regressionEnvelope()))
        ->toThrow(TabFmRegressionUnavailable::class);
});

test('prediction preserves decimal matrix and raw prediction values and binds the exact serialized body', function (): void {
    configureRegressionClient();
    $requestBody = null;
    Http::fake(function (Request $request) use (&$requestBody): array {
        $requestBody = $request->body();
        $decoded = json_decode($requestBody, true, 512, JSON_THROW_ON_ERROR);

        return regressionResponse($decoded, [-12.375]);
    });

    $prediction = app(TabFmRegressionClient::class)->predict(regressionEnvelope());

    expect($prediction)->toBeInstanceOf(TabFmRegressionPrediction::class)
        ->and($prediction->rawPredictions)->toBe([-12.375])
        ->and($prediction->requestDigest)->toBe(hash('sha256', $requestBody))
        ->and($prediction->modelProvenance['model_task'])->toBe('regression')
        ->and($requestBody)->toContain('17.625')
        ->and($requestBody)->toContain('3.375');
    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://127.0.0.1:18989/inference/tabpfn-regression'
        && $request->method() === 'POST'
        && $request->hasHeader('Authorization', 'Bearer '.str_repeat('s', 40))
        && $request->hasHeader('Content-Type', 'application/json'));
});

test('invalid request matrix shape and nonfinite values are refused before transport', function (): void {
    configureRegressionClient();
    Http::preventStrayRequests();

    $badEnvelopes = [
        array_merge(regressionEnvelope(), ['target_definition_identity' => 'decimal-target-definition-unresolved-v1']),
        array_merge(regressionEnvelope(), ['feature_keys' => ['duplicate', 'duplicate']]),
        array_merge(regressionEnvelope(), ['context_exemplars' => [['values' => [1, null], 'target_y' => 4]]]),
        array_merge(regressionEnvelope(), ['queries' => [['values' => [INF]]]]),
    ];
    foreach ($badEnvelopes as $envelope) {
        expect(fn () => app(TabFmRegressionClient::class)->predict($envelope))
            ->toThrow(TabFmRegressionUnavailable::class);
    }
});

test('wrong response protocol backend task checkpoint hash and count fail closed', function (array $variant): void {
    configureRegressionClient();
    $request = regressionEnvelope();
    $response = array_replace(regressionResponse($request, [2.5]), $variant);
    Http::fake(['*' => Http::response($response)]);

    expect(fn () => app(TabFmRegressionClient::class)->predict($request))
        ->toThrow(TabFmRegressionUnavailable::class);
})->with([
    'protocol' => [['protocol' => 'wrong-protocol']],
    'request identity' => [['request_id' => '223e4567-e89b-42d3-a456-426614174000']],
    'exact body digest' => [['request_digest' => str_repeat('0', 64)]],
    'processing purpose' => [['processing_purpose' => 'different-purpose']],
    'backend' => [['inference_backend' => 'tabpfn_pytorch_classifier']],
    'model task' => [['model_provenance' => array_merge(regressionProvenance(), ['model_task' => 'classification'])]],
    'checkpoint identity' => [['model_provenance' => array_merge(regressionProvenance(), ['checkpoint_identity' => 'wrong.ckpt'])]],
    'checkpoint hash' => [['model_provenance' => array_merge(regressionProvenance(), ['checkpoint_sha256' => str_repeat('0', 64)])]],
    'query count' => [['predictions' => []]],
]);

test('nonfinite worker predictions fail closed', function (): void {
    configureRegressionClient();
    $request = regressionEnvelope();
    $response = json_encode(regressionResponse($request, [2.5]), JSON_THROW_ON_ERROR);
    $response = str_replace('"predictions":[2.5]', '"predictions":[1e999]', $response);
    Http::fake(['*' => Http::response($response, 200, ['Content-Type' => 'application/json'])]);

    expect(fn () => app(TabFmRegressionClient::class)->predict($request))
        ->toThrow(TabFmRegressionUnavailable::class);
});

test('transport timeout yields only a safe unavailable reason', function (): void {
    configureRegressionClient();
    Http::fake(fn () => throw new ConnectionException('worker token '.str_repeat('s', 40).' raw response secret'));

    try {
        app(TabFmRegressionClient::class)->predict(regressionEnvelope());
        test()->fail('Expected the regression client to fail closed.');
    } catch (TabFmRegressionOutcomeUnknown $exception) {
        expect($exception->reason)->toBe('worker_unavailable')
            ->and($exception->getMessage())->not->toContain('raw response')
            ->and($exception->getMessage())->not->toContain(str_repeat('s', 40));
    }
});

test('indeterminate worker responses have an unknown execution outcome', function (int $status, array|string $body): void {
    configureRegressionClient();
    Http::fake(['*' => Http::response($body, $status)]);

    expect(fn () => app(TabFmRegressionClient::class)->predict(regressionEnvelope()))
        ->toThrow(TabFmRegressionOutcomeUnknown::class);
})->with([
    'execution failure' => [503, ['status' => 'unavailable', 'reason' => 'execution_failed']],
    'malformed success' => [200, '{'],
    'incomplete success' => [200, ['status' => 'evaluated']],
]);

test('a known pre-execution worker refusal is unavailable without an unknown outcome', function (): void {
    configureRegressionClient();
    Http::fake(['*' => Http::response(['status' => 'unavailable', 'reason' => 'busy'], 503)]);

    try {
        app(TabFmRegressionClient::class)->predict(regressionEnvelope());
        test()->fail('Expected the regression client to report the refusal.');
    } catch (TabFmRegressionUnavailable $exception) {
        expect($exception)->not->toBeInstanceOf(TabFmRegressionOutcomeUnknown::class)
            ->and($exception->reason)->toBe('busy');
    }
});

test('public health projects only safe fields and never discloses worker response details', function (): void {
    configureRegressionClient();
    Http::fake(fn (): array => [
        'status' => 'ready',
        'ready' => true,
        'inference_backend' => 'tabpfn_pytorch_regression',
        'model_provenance' => array_merge(regressionProvenance(), ['unapproved_extra' => 'private']),
        'secret' => 'do-not-disclose',
    ]);

    $status = app(TabFmRegressionClient::class)->health();

    expect($status)->toBe([
        'status' => 'ready',
        'ready' => true,
        'reason' => null,
        'protocol' => 'tabfm-regression-matrix-v1',
        'provenance' => regressionProvenance(),
    ]);

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && $request->url() === 'http://127.0.0.1:18989/health');
});

test('regression health never reports readiness for failure HTTP status', function (int $status): void {
    configureRegressionClient();
    Http::fake(['*' => Http::response([
        'status' => 'ready',
        'ready' => true,
        'inference_backend' => 'tabpfn_pytorch_regression',
        'model_provenance' => regressionProvenance(),
    ], $status)]);

    expect(app(TabFmRegressionClient::class)->health())
        ->toMatchArray(['status' => 'unavailable', 'ready' => false, 'reason' => 'worker_unavailable', 'provenance' => null]);
})->with([500, 503]);

test('config loads signing secret from mounted secret file when env value is empty', function (): void {
    $secretFile = tempnam(sys_get_temp_dir(), 'tabfm-secret-');
    expect($secretFile)->not->toBeFalse();
    file_put_contents($secretFile, "secret-from-file-01234567890123456789012345\n");

    $previousDirect = getenv('TABPFN_REGRESSION_SIGNING_SECRET');
    $previousFile = getenv('TABPFN_REGRESSION_SIGNING_SECRET_FILE');
    putenv('TABPFN_REGRESSION_SIGNING_SECRET=');
    putenv('TABPFN_REGRESSION_SIGNING_SECRET_FILE='.$secretFile);
    $_ENV['TABPFN_REGRESSION_SIGNING_SECRET'] = '';
    $_SERVER['TABPFN_REGRESSION_SIGNING_SECRET'] = '';
    $_ENV['TABPFN_REGRESSION_SIGNING_SECRET_FILE'] = $secretFile;
    $_SERVER['TABPFN_REGRESSION_SIGNING_SECRET_FILE'] = $secretFile;

    try {
        $loaded = require config_path('admission_engine.php');
        expect($loaded['tabfm_regression']['signing_secret'])
            ->toBe('secret-from-file-01234567890123456789012345');
    } finally {
        @unlink($secretFile);
        foreach ([
            'TABPFN_REGRESSION_SIGNING_SECRET' => $previousDirect,
            'TABPFN_REGRESSION_SIGNING_SECRET_FILE' => $previousFile,
        ] as $key => $val) {
            if ($val === false) {
                putenv($key);
                unset($_ENV[$key], $_SERVER[$key]);
            } else {
                putenv("{$key}={$val}");
                $_ENV[$key] = $val;
                $_SERVER[$key] = $val;
            }
        }
    }
});
