<?php

use App\Authorization\CapabilityCatalog;
use App\Models\Assessment\OmrPendingCapture;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

function genericWorkbenchPending(User $actor): OmrPendingCapture
{
    $scope = $actor->actorScope();
    $cycle = App\Models\Foundation\AcademicCycle::query()
        ->where('institution_id', $scope->institutionId)
        ->where('code', $scope->activeCycleCode)
        ->firstOrFail();

    return OmrPendingCapture::query()->create([
        'client_capture_id' => (string) Str::uuid(),
        'status' => OmrPendingCapture::STATUS_NEEDS_RECOVERY,
        'capture_mode' => 'auto',
        'page_no' => 1,
        'page_count' => 1,
        'qr_state' => 'undecodable',
        'institution_id' => $cycle->institution_id,
        'academic_cycle_id' => $cycle->id,
        'asset_path' => 'omr/pending/test/'.Str::uuid().'/captured.bin',
        'asset_hmac' => hash('sha256', 'generic-workbench-test-original'),
        'asset_format_version' => 'v1',
        'asset_state' => OmrPendingCapture::ASSET_LIVE,
        'original_mime' => 'image/png',
        'original_bytes' => 1,
        'input_hash' => hash('sha256', 'unavailable-test-bytes'),
        'uploaded_by_user_id' => $actor->id,
        'version' => 0,
        'expires_at' => now()->addHour(),
        'resolution_json' => ['resolution_code' => 'unreadable', 'candidates' => []],
        'analysis_code' => 'unreadable',
    ]);
}

test('generic workbench projection is a scoped production intake without a session identity', function (): void {
    $fixture = buildOmrGradingFixture($this);
    $captureContext = (string) Str::uuid();

    $this->actingAs($fixture['guidance'])
        ->get(route('scoring.omr.scanner', ['capture_context' => $captureContext]))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Assessment/Omr/Scanner')
            ->where('workbench_projection.workbench_id', 'production-intake:'.$fixture['guidance']->id.':'.$captureContext)
            ->where('workbench_projection.execution_kind', 'production')
            ->where('workbench_projection.revision', 1)
            ->where('workbench_projection.context.intake', true)
            ->where('workbench_projection.context.actor_id', (int) $fixture['guidance']->id)
            ->missing('workbench_projection.context.session_id')
            ->where('workbench_projection.completion', null)
            ->where('workbench_projection.commands', ['capture_start'])
            ->where('workbench_projection.context.capture_target.client_capture_id', $captureContext)
            ->where('workbench_projection.context.capture_target.page_no', 1)
            ->where('workbench_projection.context.capture_target.target_revision', 1)
            ->where('workbench_urls.show', route('scoring.omr.workbench', ['capture_context' => $captureContext])));
});

test('generic workbench GET returns an exact missing receipt instead of rejecting a lost operation', function (): void {
    $fixture = buildOmrGradingFixture($this);
    $captureContext = (string) Str::uuid();
    $operationId = (string) Str::uuid();

    $this->actingAs($fixture['guidance'])
        ->getJson(route('scoring.omr.workbench', [
            'capture_context' => $captureContext,
            'capture_operation_id' => $operationId,
            'capture_idempotency_key' => (string) Str::uuid(),
        ]))
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('projection.context.capture_receipt.operation_id', $operationId)
        ->assertJsonPath('projection.context.capture_receipt.status', 'pending')
        ->assertJsonPath('projection.context.capture_receipt.target_key', '')
        ->assertJsonPath('projection.context.capture_receipt.page_no', null)
        ->assertJsonPath('projection.context.capture_receipt.capture_id', null);
});

test('generic workbench reconciliation and original image stay actor and cycle scoped', function (): void {
    $fixture = buildOmrGradingFixture($this);
    $pending = genericWorkbenchPending($fixture['guidance']);
    $other = User::factory()->create();
    $other->givePermissionTo(CapabilityCatalog::GUIDANCE_SCORING_OMR);
    $other->assignRole('guidance_counselor');
    $other->staffProfile()->create([
        'institution_id' => $fixture['guidance']->staffProfile->institution_id,
        'office' => $fixture['guidance']->staffProfile->office,
        'program_codes' => $fixture['guidance']->staffProfile->program_codes,
        'active_cycle_code' => $fixture['guidance']->staffProfile->active_cycle_code,
        'status' => 'active',
    ]);
    $other->authenticationState()->create([
        'activation_completed_at' => now(), 'password_set_at' => now(),
        'must_change_password' => false, 'session_version' => 1,
        'two_factor_generation' => (string) Str::uuid(),
    ]);

    $this->actingAs($other)
        ->getJson(route('scoring.omr.workbench', ['capture_context' => $pending->client_capture_id]))
        ->assertForbidden();
    $this->actingAs($other)
        ->get(route('scoring.omr.scanner.capture.image', $pending))
        ->assertForbidden();
});

test('generic intake rejects an invalid actor-bound token before capture persistence', function (): void {
    $fixture = buildOmrGradingFixture($this);
    $captureContext = (string) Str::uuid();
    $operationId = (string) Str::uuid();
    $this->actingAs($fixture['guidance'])
        ->postJson(route('scoring.omr.scanner.capture'), [
            'image' => UploadedFile::fake()->image('sheet.png'),
            'client_capture_id' => $captureContext,
            'operation_id' => $operationId,
            'idempotency_key' => (string) Str::uuid(),
            'expected_revision' => 1,
            'target_key' => json_encode(['production-intake:'.$fixture['guidance']->id.':'.$captureContext, $captureContext, 1, 1, null, null], JSON_THROW_ON_ERROR),
            'page_no' => 1,
            'target_revision' => 1,
            'intake_token' => 'tampered-or-foreign-token',
            'crop_policy' => 'keep_original',
            'source_generation' => 1,
            'config_revision' => 1,
        ])
        ->assertForbidden();

    expect(OmrPendingCapture::query()->where('client_capture_id', $captureContext)->exists())->toBeFalse();
});


test('session resolution rejects exam-session aliases and requires the grading-session identity', function (): void {
    $fixture = buildOmrGradingFixture($this);
    $pending = genericWorkbenchPending($fixture['guidance']);

    $this->actingAs($fixture['guidance'])
        ->postJson(route('scoring.omr.scanner.capture.select-session', $pending), [
            'exam_session_id' => (int) $fixture['session']->id,
            'expected_version' => 0,
            'idempotency_key' => (string) Str::uuid(),
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['exam_session_id', 'grading_session_id']);
});

test('shared intake HTTP payload preserves one original across replay and refuses changed operation or bytes', function (): void {
    $fixture = buildOmrGradingFixture($this);
    Storage::fake('sensitive');
    $actor = $fixture['guidance'];
    $service = app(App\Assessment\Omr\GenericOmrWorkbench::class);
    $context = (string) Str::uuid();
    $projection = $service->projection($actor, $context);
    $image = UploadedFile::fake()->image('original.png', 1200, 1600);
    $originalHash = hash_file('sha256', $image->getRealPath());
    $payload = [
        'client_capture_id' => $context,
        'operation_id' => (string) Str::uuid(),
        'idempotency_key' => (string) Str::uuid(),
        'expected_revision' => 1,
        'target_key' => $service->targetKey($actor, $context),
        'page_no' => 1,
        'target_revision' => 1,
        'intake_token' => $projection['context']['intake_token'],
        'crop_policy' => 'keep_original',
        'source_generation' => 2,
        'config_revision' => 3,
        'image' => $image,
    ];
    $beforeScores = App\Models\Assessment\ScoreRecord::query()->count();
    $response = $this->actingAs($actor)->postJson(route('scoring.omr.scanner.capture'), $payload)
        ->assertOk()
        ->assertJsonPath('projection.context.capture_receipt.status', 'accepted')
        ->assertJsonPath('projection.context.capture_receipt.operation_id', $payload['operation_id'])
        ->assertJsonPath('projection.commands', []);
    $pendingId = $response->json('projection.context.capture_receipt.capture_id');
    $this->postJson(route('scoring.omr.scanner.capture'), $payload)
        ->assertOk()
        ->assertJsonPath('projection.context.capture_receipt.capture_id', $pendingId);
    $this->postJson(route('scoring.omr.scanner.capture'), [...$payload, 'operation_id' => (string) Str::uuid()])
        ->assertConflict();
    $this->postJson(route('scoring.omr.scanner.capture'), [
        ...$payload,
        'image' => UploadedFile::fake()->image('changed.png', 1300, 1600),
    ])->assertConflict();
    expect(OmrPendingCapture::query()->where('client_capture_id', $context)->count())->toBe(1)
        ->and(OmrPendingCapture::query()->findOrFail($pendingId)->input_hash)->toBe($originalHash)
        ->and(App\Models\Assessment\ScoreRecord::query()->count())->toBe($beforeScores);
    $this->get(route('scoring.omr.scanner', ['capture_context' => $context]))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('workbench_projection.context.intake_pending.id', $pendingId)
            ->where('workbench_projection.commands', []));

    $this->travel(3)->hours();
    $this->actingAs($actor);
    $this->getJson(route('scoring.omr.workbench', [
        'capture_context' => $context,
        'capture_operation_id' => $payload['operation_id'],
        'capture_idempotency_key' => $payload['idempotency_key'],
    ]))
        ->assertOk()
        ->assertJsonPath('projection.context.capture_receipt.operation_id', $payload['operation_id'])
        ->assertJsonPath('projection.context.capture_receipt.target_key', $service->targetKey($actor, $context))
        ->assertJsonPath('projection.context.capture_receipt.capture_id', $pendingId)
        ->assertJsonPath('projection.context.capture_receipt.status', 'accepted');
});

test('generic intake rejects correctly bound expired token before POST with 422 while invalid tokens remain 403', function (): void {
    $fixture = buildOmrGradingFixture($this);
    $actor = $fixture['guidance'];
    $service = app(App\Assessment\Omr\GenericOmrWorkbench::class);
    $context = (string) Str::uuid();
    $operationId = (string) Str::uuid();
    $idempotencyKey = (string) Str::uuid();

    $projection = $service->projection($actor, $context);
    $validToken = $projection['context']['intake_token'];

    $this->travel(3)->hours();

    $payload = [
        'image' => UploadedFile::fake()->image('sheet.png'),
        'client_capture_id' => $context,
        'operation_id' => $operationId,
        'idempotency_key' => $idempotencyKey,
        'expected_revision' => 1,
        'target_key' => $service->targetKey($actor, $context),
        'page_no' => 1,
        'target_revision' => 1,
        'intake_token' => $validToken,
        'crop_policy' => 'keep_original',
        'source_generation' => 1,
        'config_revision' => 1,
    ];

    $this->actingAs($actor)
        ->postJson(route('scoring.omr.scanner.capture'), $payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors(['intake_token']);

    expect(App\Models\Foundation\Operation::query()
        ->where('type', 'grading.omr.generic_intake_capture')
        ->where('idempotency_key', $actor->id.':grading.omr.generic_intake_capture:'.$context.':'.$context)
        ->exists())->toBeFalse()
        ->and(OmrPendingCapture::query()->where('client_capture_id', $context)->exists())->toBeFalse();

    $other = User::factory()->create();
    $other->givePermissionTo(CapabilityCatalog::GUIDANCE_SCORING_OMR);
    $other->assignRole('guidance_counselor');
    $other->staffProfile()->create([
        'institution_id' => $actor->staffProfile->institution_id,
        'office' => $actor->staffProfile->office,
        'program_codes' => $actor->staffProfile->program_codes,
        'active_cycle_code' => $actor->staffProfile->active_cycle_code,
        'status' => 'active',
    ]);
    $foreignProjection = $service->projection($other, $context);

    $this->actingAs($actor)
        ->postJson(route('scoring.omr.scanner.capture'), [
            ...$payload,
            'intake_token' => $foreignProjection['context']['intake_token'],
        ])
        ->assertForbidden();

    expect(OmrPendingCapture::query()->where('client_capture_id', $context)->exists())->toBeFalse();
});

test('competing capture with different idempotency key cannot win an existing reservation and returns 422 without storing original', function (): void {
    $fixture = buildOmrGradingFixture($this);
    Storage::fake('sensitive');
    $actor = $fixture['guidance'];
    $service = app(App\Assessment\Omr\GenericOmrWorkbench::class);
    $idempotency = app(App\Admission\Support\CommandIdempotency::class);
    $context = (string) Str::uuid();

    $owningOperationId = (string) Str::uuid();
    $owningIdempotencyKey = (string) Str::uuid();

    $scope = app(App\Assessment\Omr\OmrPendingCaptureAccess::class)->actorScope($actor);

    $owningPayload = [
        'operation_id' => $owningOperationId,
        'idempotency_key' => $owningIdempotencyKey,
        'institution_id' => (int) $scope['institution_id'],
        'academic_cycle_id' => (int) $scope['academic_cycle_id'],
        'capture_context' => $context,
        'target_key' => $service->targetKey($actor, $context),
        'page_no' => 1,
        'target_revision' => 1,
        'input_hash' => hash('sha256', 'preclaimed-bytes'),
        'mime' => 'image/png',
    ];
    $preclaimed = $idempotency->claim($actor, 'grading.omr.generic_intake_capture', $context, $owningPayload, $context);
    $preclaimed->forceFill([
        'status' => App\Models\Foundation\Operation::STATUS_PROCESSING,
        'attempts' => 1,
        'finished_at' => null,
    ])->save();

    expect(OmrPendingCapture::query()->where('client_capture_id', $context)->exists())->toBeFalse();

    $competingOperationId = (string) Str::uuid();
    $competingIdempotencyKey = (string) Str::uuid();
    $projection = $service->projection($actor, $context);

    $this->actingAs($actor)
        ->postJson(route('scoring.omr.scanner.capture'), [
            'image' => UploadedFile::fake()->image('competing.png', 800, 1000),
            'client_capture_id' => $context,
            'operation_id' => $competingOperationId,
            'idempotency_key' => $competingIdempotencyKey,
            'expected_revision' => 1,
            'target_key' => $service->targetKey($actor, $context),
            'page_no' => 1,
            'target_revision' => 1,
            'intake_token' => $projection['context']['intake_token'],
            'crop_policy' => 'keep_original',
            'source_generation' => 1,
            'config_revision' => 1,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['client_capture_id']);

    expect(OmrPendingCapture::query()->where('client_capture_id', $context)->exists())->toBeFalse()
        ->and(App\Models\Assessment\ScoreRecord::query()->count())->toBe(0);

    $currentOp = App\Models\Foundation\Operation::query()
        ->where('type', 'grading.omr.generic_intake_capture')
        ->where('idempotency_key', $actor->id.':grading.omr.generic_intake_capture:'.$context.':'.$context)
        ->firstOrFail();
    expect($currentOp->payload['operation_id'])->toBe($owningOperationId)
        ->and($currentOp->payload['idempotency_key'])->toBe($owningIdempotencyKey);
});

test('intake projection revision advances monotonically across reservation, failure, and receipt transitions while suppressing capture_start', function (): void {
    $fixture = buildOmrGradingFixture($this);
    Storage::fake('sensitive');
    $actor = $fixture['guidance'];
    $service = app(App\Assessment\Omr\GenericOmrWorkbench::class);
    $idempotency = app(App\Admission\Support\CommandIdempotency::class);
    $scope = app(App\Assessment\Omr\OmrPendingCaptureAccess::class)->actorScope($actor);
    $context = (string) Str::uuid();

    // 1. Initial intake: revision 1, commands has capture_start
    $initial = $service->projection($actor, $context);
    expect($initial['revision'])->toBe(1)
        ->and($initial['context']['revision'])->toBe(1)
        ->and($initial['context']['capture_target']['target_revision'])->toBe(1)
        ->and($initial['commands'])->toBe(['capture_start'])
        ->and($initial['context']['capture_receipt'])->toBeNull();

    // 2. Owning reservation active (processing): revision 2, commands suppressed
    $opId = (string) Str::uuid();
    $idKey = (string) Str::uuid();
    $payload = [
        'operation_id' => $opId,
        'idempotency_key' => $idKey,
        'institution_id' => (int) $scope['institution_id'],
        'academic_cycle_id' => (int) $scope['academic_cycle_id'],
        'capture_context' => $context,
        'target_key' => $service->targetKey($actor, $context),
        'page_no' => 1,
        'target_revision' => 1,
        'input_hash' => hash('sha256', 'image-bytes'),
        'mime' => 'image/png',
    ];
    $reservedOp = $idempotency->claim($actor, 'grading.omr.generic_intake_capture', $context, $payload, $context);
    $reservedOp->forceFill([
        'status' => App\Models\Foundation\Operation::STATUS_PROCESSING,
        'finished_at' => null,
    ])->save();

    $reservedProjection = $service->projection($actor, $context, operationId: $opId, idempotencyKey: $idKey);
    expect($reservedProjection['revision'])->toBeGreaterThan($initial['revision'])
        ->and($reservedProjection['commands'])->toBe([])
        ->and($reservedProjection['context']['capture_receipt']['status'])->toBe('pending');

    $canonicalReserved = $service->projection($actor, $context);
    expect($canonicalReserved['revision'])->toBe($reservedProjection['revision'])
        ->and($canonicalReserved['commands'])->toBe([])
        ->and($canonicalReserved['context']['capture_receipt'])->toBeNull();

    // 3. Terminal failed reservation without pending: revision 3, commands suppressed, status rejected
    $reservedOp->forceFill([
        'status' => App\Models\Foundation\Operation::STATUS_FAILED,
        'last_error' => 'Recognition preflight rejected sheet',
        'finished_at' => now(),
    ])->save();

    $rejectedProjection = $service->projection($actor, $context, operationId: $opId, idempotencyKey: $idKey);
    expect($rejectedProjection['revision'])->toBeGreaterThan($reservedProjection['revision'])
        ->and($rejectedProjection['commands'])->toBe([])
        ->and($rejectedProjection['context']['capture_receipt']['status'])->toBe('rejected');

    $canonicalRejected = $service->projection($actor, $context);
    expect($canonicalRejected['revision'])->toBe($rejectedProjection['revision'])
        ->and($canonicalRejected['commands'])->toBe([])
        ->and($canonicalRejected['context']['capture_receipt']['status'])->toBe('rejected');

    // A fresh context can preserve an original; a failed context stays reserved.
    $captureContext = (string) Str::uuid();
    $captureOpId = (string) Str::uuid();
    $captureIdKey = (string) Str::uuid();
    $image = UploadedFile::fake()->image('real.png', 1200, 1600);
    $token = $service->projection($actor, $captureContext)['context']['intake_token'];

    $captureResponse = $this->actingAs($actor)->postJson(route('scoring.omr.scanner.capture'), [
        'image' => $image,
        'client_capture_id' => $captureContext,
        'operation_id' => $captureOpId,
        'idempotency_key' => $captureIdKey,
        'expected_revision' => 1,
        'target_key' => $service->targetKey($actor, $captureContext),
        'page_no' => 1,
        'target_revision' => 1,
        'intake_token' => $token,
        'crop_policy' => 'keep_original',
        'source_generation' => 1,
        'config_revision' => 1,
    ])->assertOk();

    $pendingId = $captureResponse->json('projection.context.capture_receipt.capture_id');
    expect($captureResponse->json('projection.revision'))->toBeGreaterThan($initial['revision'])
        ->and($captureResponse->json('projection.commands'))->toBe([])
        ->and($captureResponse->json('projection.context.capture_receipt.status'))->toBe('accepted');

    // Owning replay returns the same accepted receipt and revision
    $replayResponse = $this->postJson(route('scoring.omr.scanner.capture'), [
        'image' => $image,
        'client_capture_id' => $captureContext,
        'operation_id' => $captureOpId,
        'idempotency_key' => $captureIdKey,
        'expected_revision' => 1,
        'target_key' => $service->targetKey($actor, $captureContext),
        'page_no' => 1,
        'target_revision' => 1,
        'intake_token' => $token,
        'crop_policy' => 'keep_original',
        'source_generation' => 1,
        'config_revision' => 1,
    ])->assertOk();

    expect($replayResponse->json('projection.context.capture_receipt.capture_id'))->toBe($pendingId)
        ->and($replayResponse->json('projection.revision'))->toBe($captureResponse->json('projection.revision'));

    $pending = OmrPendingCapture::query()->findOrFail($pendingId);
    $unmatched = $service->projection($actor, $captureContext, $pending, (string) Str::uuid(), (string) Str::uuid());
    expect($unmatched['revision'])->toBe($captureResponse->json('projection.revision'))
        ->and($unmatched['context']['capture_receipt']['status'])->toBe('pending');

    $pending->increment('version');
    $updatedProjection = $service->projection($actor, $captureContext, $pending->refresh(), $captureOpId, $captureIdKey);
    expect($updatedProjection['revision'])->toBeGreaterThan($captureResponse->json('projection.revision'));
});
