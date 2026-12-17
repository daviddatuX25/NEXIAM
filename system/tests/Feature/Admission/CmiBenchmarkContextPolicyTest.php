<?php

use App\AdmissionEngine\Support\CmiBenchmarkContext;
use App\AdmissionEngine\Support\CmiDefinition;
use App\AdmissionEngine\Support\SyntheticCmiDataset;
use App\Models\Admission\AdmissionAttempt;

it('keeps applicant provenance separate from the available benchmark context', function (): void {
    $context = app(CmiBenchmarkContext::class);
    $attempt = new AdmissionAttempt;
    $attempt->forceFill(['payload' => []]);

    config(['admission_engine.cmi_enabled' => false]);
    expect($context->isFictional($attempt))->toBeFalse()
        ->and($context->recordedOnly($attempt))->toBeFalse();

    $attempt->forceFill(['payload' => ['cmi_data_kind' => 'fictional']]);
    expect($context->isFictional($attempt))->toBeTrue()
        ->and($context->recordedOnly($attempt))->toBeTrue();

    $attempt->forceFill(['payload' => ['cmi_contract' => CmiDefinition::IDENTITY]]);
    expect($context->isFictional($attempt))->toBeFalse()
        ->and($context->recordedOnly($attempt))->toBeTrue();

    config(['admission_engine.cmi_enabled' => true]);
    $attempt->forceFill(['payload' => []]);
    expect($context->recordedOnly($attempt))->toBeTrue();

    $attempt->forceFill(['payload' => ['synthetic_cmi_fixture' => SyntheticCmiDataset::ATTEMPT_FIXTURE_MARKER]]);
    expect($context->isFictional($attempt))->toBeTrue();

    $attempt->forceFill(['payload' => [], 'practice_fixture_set_id' => 'fixture-set']);
    expect($context->isFictional($attempt))->toBeTrue();

    $attempt->forceFill(['payload' => [], 'practice_fixture_set_id' => null]);
    expect($context->isFictional($attempt))->toBeFalse();
});
