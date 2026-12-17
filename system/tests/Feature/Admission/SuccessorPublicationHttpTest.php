<?php

use App\Models\Admission\AdmissionBenchmarkSet;
use App\Models\Foundation\AcademicCycle;
use App\Models\User;

it('rejects malformed and forged successor publication payloads without creating a set', function (): void {
    seedE2Foundation();
    config(['admission_engine.successor_authoring_enabled' => true]);
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $url = route('setup.admission-support.benchmarks.successor.publish', ['cycle' => $cycle]);
    $before = AdmissionBenchmarkSet::query()->count();

    actingAsAdmissionSupportStaff($this, $actor)->postJson($url, [
        'revision_pins_by_program' => 'not-an-array',
        'expected_activation_id' => null,
        'reason' => 'Review the starter package',
        'idempotency_key' => 'malformed-successor-publication',
    ])->assertUnprocessable()->assertJsonValidationErrors('revision_pins_by_program');

    $this->postJson($url, [
        'revision_pins_by_program' => [
            '1' => [
                'revision_identity' => '00000000-0000-4000-8000-000000000001',
                'content_sha256' => str_repeat('a', 64),
            ],
        ],
        'expected_activation_id' => null,
        'reason' => 'Review the starter package',
        'idempotency_key' => 'forged-successor-publication',
        'trusted' => true,
    ])->assertUnprocessable()->assertJsonValidationErrors('trusted');

    expect(AdmissionBenchmarkSet::query()->count())->toBe($before);
});

it('does not disclose a publication manifest to a staff member without benchmark publication authority', function (): void {
    seedE2Foundation();
    config(['admission_engine.successor_authoring_enabled' => true]);
    $actor = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();

    actingAsAdmissionSupportStaff($this, $actor)
        ->getJson(route('setup.admission-support.benchmarks.successor.publication-preview', ['cycle' => $cycle]))
        ->assertForbidden()
        ->assertJsonMissingPath('programs');
});
