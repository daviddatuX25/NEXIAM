<?php

use App\Consultation\Support\CmiPreparationPreviewToken;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\CmiApplicantPreparation;
use App\Models\Admission\CmiPairWork;
use App\Models\Consultation\ConsultationSession;
use App\Models\User;
use Illuminate\Support\Str;

test('an applicant cannot start staff CMI preparation', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('cmi-access-boundary@example.test')['attempt'];
    $applicant = User::factory()->create();

    $this->actingAs($applicant)
        ->postJson(route('admission-support.cmi.preparation.store', $attempt), [
            'idempotency_key' => (string) Str::uuid(),
        ])
        ->assertForbidden();
    expect(CmiApplicantPreparation::query()->count())->toBe(0);
});

test('Load rejects client-selected courses instead of overriding server scope', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('cmi-forged-course@example.test')['attempt'];
    $staff = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();

    $this->actingAs($staff)
        ->postJson(route('admission-support.cmi.preparation.store', $attempt), [
            'idempotency_key' => (string) Str::uuid(),
            'program_ids' => [1],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('request');
    expect(CmiApplicantPreparation::query()->count())->toBe(0);
});

test('a preparation request cannot be resumed through a different applicant', function (): void {
    seedE2Foundation();
    $first = submitSyntheticApplicant('cmi-owner@example.test', 'Owner')['attempt'];
    $second = submitSyntheticApplicant('cmi-other@example.test', 'Other')['attempt'];
    $staff = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $preparation = CmiApplicantPreparation::query()->create([
        'request_uuid' => (string) Str::uuid(),
        'institution_id' => $first->institution_id,
        'admission_attempt_id' => $first->id,
        'actor_id' => $staff->id,
        'command_key' => (string) Str::uuid(),
        'program_ids' => [],
        'next_program_index' => 0,
        'state' => CmiApplicantPreparation::STATE_FAILED,
        'reason' => 'coordinator_failed',
    ]);

    $this->actingAs($staff)
        ->postJson(route('admission-support.cmi.preparation.resume', [
            'attempt' => $second->id,
            'preparation' => $preparation->id,
        ]))
        ->assertNotFound();
    expect($preparation->fresh()->state)->toBe(CmiApplicantPreparation::STATE_FAILED);
});

test('a fifty-pair signed preview reaches the stale-assignment guard instead of exceeding the token limit', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('cmi-fifty-pair-token@example.test')['attempt'];
    $attempt->forceFill(['status' => AdmissionAttempt::STATUS_ACCEPTED])->save();
    $staff = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $session = ConsultationSession::factory()->create(['academic_cycle_id' => $attempt->academic_cycle_id]);
    config([
        'admission_engine.cmi_enabled' => true,
        'admission_engine.cmi_preparation.enabled' => true,
        'admission_engine.cmi_preparation.consumers' => 1,
        'admission_engine.cmi_preparation.job_timeout_seconds' => 210,
        'admission_engine.cmi_preparation.worker_timeout_seconds' => 240,
        'admission_engine.cmi_preparation.provider_timeout_seconds' => 120.0,
        'admission_engine.cmi_preparation.command_deadline_seconds' => 180,
        'admission_engine.tabfm_regression.execution_enabled' => true,
        'admission_engine.tabfm_regression.connect_timeout_seconds' => 1.0,
        'admission_engine.tabfm_regression.timeout_seconds' => 120.0,
        'admission_engine.tabfm_regression.command_deadline_seconds' => 180,
        'queue.connections.cmi-preparation.connection' => 'sqlite',
        'queue.connections.cmi-preparation.table' => 'jobs',
        'queue.connections.cmi-preparation.retry_after' => 300,
        'queue.connections.cmi-preparation.after_commit' => true,
    ]);
    $pairs = [];
    $pinned = [];
    for ($programId = 1; $programId <= 50; $programId++) {
        $pair = ['attempt_id' => (int) $attempt->id, 'program_id' => $programId, 'context_digest' => str_repeat('a', 64)];
        $pairs[] = $pair;
        $pinned[] = [...$pair, 'assignment_id' => 999999];
    }
    $token = app(CmiPreparationPreviewToken::class)->issue($staff, $session, (int) $attempt->institution_id, (int) $attempt->academic_cycle_id, $pinned);

    expect(strlen($token))->toBeGreaterThan(4096);
    $this->actingAs($staff)
        ->postJson(route('consultation.sessions.cmi-preparation.prepare', $session), ['preview_token' => $token, 'pairs' => $pairs])
        ->assertConflict()
        ->assertJsonPath('conflict_code', 'cmi_assignment_stale');
    expect(CmiPairWork::query()->count())->toBe(0);
});
