<?php

use App\Assessment\Actions\Omr\AdoptOmrPendingCapture;
use App\Assessment\Actions\Omr\Canonical\ResolveOmrBlankInstanceManually;
use App\Assessment\Actions\Omr\CaptureGenericOmrImage;
use App\Assessment\Actions\Omr\CreateOmrCaptureBatch;
use App\Assessment\Omr\Canonical\OmrBlankInstanceException;
use App\Assessment\Omr\Canonical\OmrBlankInstanceService;
use App\Authorization\CapabilityCatalog;
use App\Models\Assessment\OmrBlankInstance;
use App\Models\Assessment\OmrPendingCapture;
use App\Models\Assessment\ScoreRecord;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Institution;
use App\Models\User;
use App\Support\SensitiveAssetStore;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Assessment\Omr\OmrScannerSessionResolver;
use Inertia\Testing\AssertableInertia as Assert;

function genericScannerPending(User $actor, array $overrides = []): OmrPendingCapture
{
    $scope = $actor->actorScope();
    $cycle = AcademicCycle::query()
        ->where('institution_id', $scope->institutionId)
        ->where('code', $scope->activeCycleCode)
        ->firstOrFail();

    return OmrPendingCapture::query()->create(array_merge([
        'client_capture_id' => (string) Str::uuid(),
        'status' => OmrPendingCapture::STATUS_NEEDS_RECOVERY,
        'capture_mode' => 'auto',
        'page_no' => 1,
        'page_count' => 1,
        'qr_state' => 'undecodable',
        'institution_id' => $cycle->institution_id,
        'academic_cycle_id' => $cycle->id,
        'asset_path' => 'omr/pending/test/'.Str::uuid().'/captured.bin',
        'asset_hmac' => hash('sha256', 'scanner-test-asset'),
        'asset_format_version' => 'v1',
        'asset_state' => OmrPendingCapture::ASSET_LIVE,
        'original_mime' => 'image/png',
        'original_bytes' => 18,
        'input_hash' => hash('sha256', 'scanner-test-input'),
        'uploaded_by_user_id' => $actor->id,
        'version' => 0,
        'expires_at' => now()->addHour(),
        'resolution_json' => ['resolution_code' => 'unreadable', 'candidates' => []],
        'analysis_code' => 'unreadable',
    ], $overrides));
}

function genericScannerSignedVersion(App\Models\Assessment\OmrAnswerSheetTemplateVersion $source): App\Models\Assessment\OmrAnswerSheetTemplateVersion
{
    config([
        'omr.qr-keyring.current' => 'generic-scope-test',
        'omr.qr-keyring.keys' => ['generic-scope-test' => 'testing-only-signing-key'],
    ]);
    $signed = $source->replicate();
    $signed->version = (int) $source->template->versions()->max('version') + 1;
    $signed->status = App\Models\Assessment\OmrAnswerSheetTemplateVersion::STATUS_COMPILED;
    $signed->qr_mode = App\Assessment\Omr\OmrQrMode::Signed;
    $manifest = $source->authoring_manifest;
    $manifest['qr_mode'] = App\Assessment\Omr\OmrQrMode::Signed->value;
    if (is_array($manifest['artifact_set'] ?? null)) {
        $manifest['artifact_set']['qr_mode'] = App\Assessment\Omr\OmrQrMode::Signed->value;
    }
    $bundle = $source->native_bundle_json;
    $bundle['manifest']['qr_mode'] = App\Assessment\Omr\OmrQrMode::Signed->value;
    if (is_array($bundle['manifest']['artifact_set'] ?? null)) {
        $bundle['manifest']['artifact_set']['qr_mode'] = App\Assessment\Omr\OmrQrMode::Signed->value;
    }
    $signed->authoring_manifest = $manifest;
    $signed->native_bundle_json = $bundle;
    $signed->native_bundle_hash = hash('sha256', json_encode($bundle, JSON_THROW_ON_ERROR));
    $signed->save();

    return $signed->fresh();
}

test('generic scanner canonicalizes its intake context before rendering the shared workbench', function (): void {
    $fixture = buildOmrGradingFixture($this);
    $canonical = $this->actingAs($fixture['guidance'])->get(route('scoring.omr.scanner'))->assertRedirect();
    expect($canonical->headers->get('Location'))->toContain('capture_context=');

    $captureContext = (string) Str::uuid();
    $this->actingAs($fixture['guidance'])
        ->get(route('scoring.omr.scanner', ['capture_context' => $captureContext]))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Assessment/Omr/Scanner')
            ->where('pending_capture', null)
            ->where('workbench_projection.workbench_id', 'production-intake:'.$fixture['guidance']->id.':'.$captureContext)
            ->where('workbench_projection.execution_kind', 'production')
            ->where('workbench_projection.context.capture_target.client_capture_id', $captureContext)
            ->where('workbench_projection.context.capture_target.page_no', 1)
            ->where('workbench_projection.completion', null)
            ->where('workbench_urls.capture', route('scoring.omr.scanner.capture')));
});

test('pending recovery commands require a version and idempotency key', function (): void {
    $fixture = buildOmrGradingFixture($this);
    $pending = genericScannerPending($fixture['guidance']);

    $this->actingAs($fixture['guidance'])
        ->postJson(route('scoring.omr.scanner.capture.retry', $pending), [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['expected_version', 'idempotency_key']);
});

test('pending capture owner and original scope are required for continuation', function (): void {
    $fixture = buildOmrGradingFixture($this);
    $pending = genericScannerPending($fixture['guidance']);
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
        ->get(route('scoring.omr.scanner', ['pending_capture' => $pending->id]))
        ->assertForbidden();
});

test('a present invalid QR cannot be bypassed with a display code and writes no score', function (): void {
    $fixture = buildOmrGradingFixture($this);
    $pending = genericScannerPending($fixture['guidance'], [
        'qr_state' => 'present_invalid',
        'analysis_code' => 'qr_invalid',
        'resolution_json' => ['resolution_code' => 'qr_invalid', 'candidates' => []],
    ]);
    $before = ScoreRecord::query()->count();

    $this->actingAs($fixture['guidance'])
        ->post(route('scoring.omr.scanner.capture.resolve-display-code', $pending), [
            'display_code' => 'DISPLAY-TEST',
            'manual_confirmed' => true,
            'expected_version' => 0,
            'idempotency_key' => (string) Str::uuid(),
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('scanner');

    expect(ScoreRecord::query()->count())->toBe($before)
        ->and($pending->fresh()->status)->toBe(OmrPendingCapture::STATUS_NEEDS_RECOVERY);
});

test('Monitoring continuation rechecks the stored Applicant Number and keeps scoring uncommitted', function (): void {
    $fixture = buildOmrGradingFixture($this);
    $attempt = $fixture['attempts'][0];
    app(CreateOmrCaptureBatch::class)->handle(
        $fixture['grading'],
        $fixture['guidance'],
        'monitoring-recheck-'.Str::uuid(),
    );
    $pending = genericScannerPending($fixture['guidance'], [
        'status' => OmrPendingCapture::STATUS_RESOLUTION_REQUIRED,
        'qr_state' => 'verified',
        'detected_applicant_number' => $attempt->reference_code,
        'detected_applicant_confidence' => 0.99,
        'analysis_code' => null,
        'resolution_json' => [
            'resolution_code' => 'submission_missing',
            'candidates' => [],
        ],
    ]);

    $this->actingAs($fixture['guidance'])
        ->get(route('scoring.omr.scanner', ['pending_capture' => $pending->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('pending_capture.status', OmrPendingCapture::STATUS_READY)
            ->where('pending_capture.version', 1));

    expect($pending->fresh()->status)->toBe(OmrPendingCapture::STATUS_READY)
        ->and(ScoreRecord::query()->where('grading_session_id', $fixture['grading']->id)->count())->toBe(0);
});

test('stale adoption failure cannot resurrect a terminal pending capture', function (): void {
    $fixture = buildOmrGradingFixture($this);

    foreach ([
        OmrPendingCapture::STATUS_ADOPTED,
        OmrPendingCapture::STATUS_QUARANTINED,
        OmrPendingCapture::STATUS_FAILED,
    ] as $terminalStatus) {
        $pending = genericScannerPending($fixture['guidance'], [
            'status' => $terminalStatus,
            'version' => 1,
        ]);

        $this->actingAs($fixture['guidance'])
            ->post(route('scoring.omr.scanner.capture.adopt', $pending), [
                'expected_version' => 0,
                'idempotency_key' => (string) Str::uuid(),
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('scanner');

        expect($pending->fresh()->status)->toBe($terminalStatus)
            ->and($pending->fresh()->version)->toBe(1);
    }
});

test('blank-instance adoption rejects institution and cycle scope mismatches', function (): void {
    Storage::fake('sensitive');
    $fixture = buildOmrGradingFixture($this);
    $actor = $fixture['guidance'];
    $version = $fixture['session']->currentMaterialSnapshot()
        ->with('templateVersion')
        ->firstOrFail()
        ->templateVersion;
    $version = genericScannerSignedVersion($version);
    $profile = $actor->staffProfile;
    $institutionId = (int) $profile->institution_id;
    $otherCycle = AcademicCycle::query()->create([
        'institution_id' => $institutionId,
        'code' => 'SYN-OTHER-CYCLE-'.strtoupper(substr(str_replace('-', '', (string) Str::uuid()), 0, 12)),
        'name' => 'Other Local Cycle',
        'opens_on' => now()->subDay()->toDateString(),
        'closes_on' => now()->addYear()->toDateString(),
        'is_active' => false,
    ]);
    $foreignInstitution = Institution::query()->create([
        'code' => 'SYN-OTHER-INST-'.strtoupper(substr(str_replace('-', '', (string) Str::uuid()), 0, 12)),
        'name' => 'Other Institution',
    ]);
    $foreignCycle = AcademicCycle::query()->create([
        'institution_id' => $foreignInstitution->id,
        'code' => 'SYN-FOREIGN-CYCLE-'.strtoupper(substr(str_replace('-', '', (string) Str::uuid()), 0, 12)),
        'name' => 'Foreign Cycle',
        'opens_on' => now()->subDay()->toDateString(),
        'closes_on' => now()->addYear()->toDateString(),
        'is_active' => false,
    ]);
    $bytes = physicalChallengePng();
    $assetStore = app(SensitiveAssetStore::class);
    $assetPath = $assetStore->store($bytes, 'omr/pending/test/'.Str::uuid().'/captured.bin');
    $adoption = app(AdoptOmrPendingCapture::class);

    foreach ([$otherCycle, $foreignCycle] as $outOfScopeCycle) {
        $instance = app(OmrBlankInstanceService::class)->createPrintedSet(
            $version,
            $actor,
            1,
            [hash('sha256', 'scope-mismatch-'.$outOfScopeCycle->id)],
            null,
            null,
            null,
            null,
            OmrBlankInstance::COPY_POLICY_UNIQUE_INSTANCE,
            1,
            (int) $outOfScopeCycle->institution_id,
            (int) $outOfScopeCycle->id,
        );
        $pending = genericScannerPending($actor, [
            'status' => OmrPendingCapture::STATUS_READY,
            'template_version_id' => $version->id,
            'blank_instance_id' => $instance->id,
            'blank_instance_page_id' => $instance->pages->firstOrFail()->id,
            'grading_session_id' => $fixture['grading']->id,
            'detected_applicant_number' => $fixture['attempts'][0]->reference_code,
            'asset_path' => $assetPath,
            'asset_hmac' => $assetStore->hmac($bytes),
            'original_bytes' => strlen($bytes),
            'input_hash' => hash('sha256', $bytes),
        ]);

        expect(fn () => $adoption->handle($pending, $actor, 0, (string) Str::uuid()))
            ->toThrow(RuntimeException::class, 'qr_scope_mismatch');
        expect($pending->fresh()->status)->toBe(OmrPendingCapture::STATUS_RESOLUTION_REQUIRED);
    }

});

test('template-less QR retry preserves a recoverable pending capture', function (): void {
    Storage::fake('sensitive');
    $fixture = buildOmrGradingFixture($this);
    $actor = $fixture['guidance'];
    $bytes = physicalChallengePng();
    $assetStore = app(SensitiveAssetStore::class);
    $assetPath = $assetStore->store($bytes, 'omr/pending/test/'.Str::uuid().'/captured.bin');
    config(['omr.fake.qr_payload' => 'qr_reader_unavailable']);

    try {
        $pending = genericScannerPending($actor, [
            'status' => OmrPendingCapture::STATUS_NEEDS_RECOVERY,
            'qr_state' => 'undecodable',
            'analysis_code' => 'qr_reader_unavailable',
            'resolution_json' => [
                'resolution_code' => 'qr_reader_unavailable',
                'candidates' => [],
            ],
            'template_version_id' => null,
            'blank_instance_id' => null,
            'blank_instance_page_id' => null,
            'asset_path' => $assetPath,
            'asset_hmac' => $assetStore->hmac($bytes),
            'original_bytes' => strlen($bytes),
            'input_hash' => hash('sha256', $bytes),
        ]);
        $result = app(CaptureGenericOmrImage::class)->retry(
            $pending,
            $actor,
            0,
            (string) Str::uuid(),
        );
    } finally {
        config(['omr.fake.qr_payload' => null]);
    }

    expect($result->status)->toBe(OmrPendingCapture::STATUS_NEEDS_RECOVERY)
        ->and($result->isRecoverable())->toBeTrue()
        ->and($result->analysis_code)->toBe('qr_reader_unavailable')
        ->and($result->template_version_id)->toBeNull()
        ->and($result->version)->toBe(2);
});

test('blank display-code scope remains immutable after issuer profile changes', function (): void {
    $fixture = buildOmrGradingFixture($this);
    $actor = $fixture['guidance'];
    $originalInstitutionId = (int) $actor->staffProfile->institution_id;
    $originalCycleCode = (string) $actor->staffProfile->active_cycle_code;
    $originalCycleId = (int) AcademicCycle::query()
        ->where('institution_id', $originalInstitutionId)
        ->where('code', $originalCycleCode)
        ->value('id');
    $version = $fixture['session']->currentMaterialSnapshot()
        ->with('templateVersion')
        ->firstOrFail()
        ->templateVersion;
    $version = genericScannerSignedVersion($version);
    $instance = app(OmrBlankInstanceService::class)->createPrintedSet(
        $version,
        $actor,
        1,
        [hash('sha256', 'immutable-scope-page')],
    );

    $otherInstitution = Institution::query()->create([
        'code' => 'SYN-OTHER-'.strtoupper(substr(str_replace('-', '', (string) Str::uuid()), 0, 12)),
        'name' => 'Other Institution',
    ]);
    $otherCycle = AcademicCycle::query()->create([
        'institution_id' => $otherInstitution->id,
        'code' => 'SYN-OTHER-CYCLE-'.strtoupper(substr(str_replace('-', '', (string) Str::uuid()), 0, 12)),
        'name' => 'Other Cycle',
        'opens_on' => now()->subDay()->toDateString(),
        'closes_on' => now()->addYear()->toDateString(),
        'is_active' => false,
    ]);
    $actor->staffProfile()->update([
        'institution_id' => $otherInstitution->id,
        'active_cycle_code' => $otherCycle->code,
    ]);

    $action = app(ResolveOmrBlankInstanceManually::class);
    expect(fn () => $action->handle(
        $actor,
        'absent',
        $instance->display_code,
        true,
        (int) $otherInstitution->id,
        (string) $otherCycle->code,
    ))->toThrow(OmrBlankInstanceException::class, 'instance_not_found');

    $resolved = $action->handle(
        $actor,
        'absent',
        $instance->display_code,
        true,
        $originalInstitutionId,
        $originalCycleCode,
    );
    expect($instance->institution_id)->toBe($originalInstitutionId)
        ->and($instance->academic_cycle_id)->toBe($originalCycleId)
        ->and($resolved['instance']->id)->toBe($instance->id);
});

test('legacy ambiguous session choice is revalidated using the actual persisted grading session identity', function (): void {
    $fixture = buildOmrGradingFixture($this);
    $actor = $fixture['guidance'];
    app(CreateOmrCaptureBatch::class)->handle($fixture['grading'], $actor, 'choice-first-'.Str::uuid());
    $firstSession = $fixture['session']->fresh(['currentMaterialSnapshot.sets']);
    $secondSession = $firstSession->replicate();
    $secondSession->code = 'EX-LEGACY-'.Str::uuid();
    $secondSession->save();
    $secondGrading = App\Models\Assessment\GradingSession::query()->create([
        'exam_session_id' => $secondSession->id,
        'status' => App\Models\Assessment\GradingSession::STATUS_OPEN,
        'opened_at' => now(),
    ]);
    $snapshot = $firstSession->currentMaterialSnapshot->replicate();
    $snapshot->exam_session_id = $secondSession->id;
    $snapshot->save();
    foreach ($firstSession->currentMaterialSnapshot->sets as $set) {
        $copy = $set->replicate();
        $copy->snapshot_id = $snapshot->id;
        $copy->save();
    }
    app(CreateOmrCaptureBatch::class)->handle($secondGrading, $actor, 'choice-second-'.Str::uuid());
    $attempt = $fixture['attempts'][0];
    $firstAssignment = $attempt->examAssignments()->firstOrFail();
    $seat = $firstAssignment->submissionRecord->seatAllocation->sessionSeat->replicate();
    $seat->material_snapshot_id = $snapshot->id;
    $seat->save();
    $secondAssignment = null;
    DB::statement('DROP INDEX IF EXISTS exam_assignments_one_active_per_attempt');
    try {
        $secondAssignment = App\Models\Examination\ExamAssignment::query()->create([
            'exam_session_id' => $secondSession->id, 'admission_attempt_id' => $attempt->id,
            'status' => App\Models\Examination\ExamAssignment::STATUS_ASSIGNED,
            'source' => App\Models\Examination\ExamAssignment::SOURCE_STAFF_ASSIGNED, 'version' => 1,
        ]);
        App\Models\Examination\ExamAttendanceRecord::query()->create([
            'exam_assignment_id' => $secondAssignment->id,
            'outcome' => App\Models\Examination\ExamAttendanceRecord::OUTCOME_PRESENT,
            'recorded_by_user_id' => $actor->id, 'recorded_at' => now(),
            'idempotency_key' => 'choice-attendance-'.$secondAssignment->id,
        ]);
        $allocation = App\Models\Examination\ExamAssignmentSeatAllocation::query()->create([
            'exam_assignment_id' => $secondAssignment->id, 'exam_session_seat_id' => $seat->id,
            'effective_from' => now(), 'reason' => 'historical_test_fixture',
        ]);
        App\Models\Examination\ExamSubmissionRecord::query()->create([
            'exam_assignment_id' => $secondAssignment->id, 'seat_allocation_id' => $allocation->id,
            'submitted_at' => now(), 'recorded_by_user_id' => $actor->id,
            'idempotency_key' => 'choice-submission-'.$secondAssignment->id,
        ]);
        $context = app(OmrScannerSessionResolver::class)->discover($attempt->reference_code, $actor);
        expect(collect($context->candidates)->pluck('session_id')->all())->toEqualCanonicalizing([
            (int) $fixture['grading']->id, (int) $secondGrading->id,
        ]);
        $pending = genericScannerPending($actor, [
            'detected_applicant_number' => $attempt->reference_code,
            'resolution_json' => ['resolution_code' => 'session_ambiguous', 'candidates' => $context->candidates],
        ]);
        $beforeScores = ScoreRecord::query()->count();
        $this->actingAs($actor)->post(route('scoring.omr.scanner.capture.select-session', $pending), [
            'grading_session_id' => $secondGrading->id, 'expected_version' => 0,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect()->assertSessionHasNoErrors();
        expect((int) $pending->fresh()->grading_session_id)->toBe((int) $secondGrading->id)
            ->and($pending->fresh()->status)->toBe(OmrPendingCapture::STATUS_READY)
            ->and(ScoreRecord::query()->count())->toBe($beforeScores);
    } finally {
        $secondAssignment?->update(['status' => 'completed']);
        DB::statement("CREATE UNIQUE INDEX exam_assignments_one_active_per_attempt ON exam_assignments (admission_attempt_id) WHERE status = 'assigned'");
    }
});

test('a displayed session choice accepts only the same currently eligible grading session after ambiguity clears', function (): void {
    $fixture = buildOmrGradingFixture($this);
    $actor = $fixture['guidance'];
    app(CreateOmrCaptureBatch::class)->handle($fixture['grading'], $actor, 'choice-recheck-'.Str::uuid());
    $pending = genericScannerPending($actor, [
        'detected_applicant_number' => $fixture['attempts'][0]->reference_code,
        'resolution_json' => ['resolution_code' => 'session_ambiguous', 'candidates' => []],
    ]);
    $url = route('scoring.omr.scanner.capture.select-session', $pending);
    $this->actingAs($actor)->post($url, [
        'grading_session_id' => (int) $fixture['grading']->id + 1000,
        'expected_version' => 0, 'idempotency_key' => (string) Str::uuid(),
    ])->assertRedirect()->assertSessionHasErrors('scanner');
    expect($pending->fresh()->grading_session_id)->toBeNull()
        ->and($pending->fresh()->version)->toBe(0);
    $this->post($url, [
        'grading_session_id' => $fixture['grading']->id,
        'expected_version' => 0, 'idempotency_key' => (string) Str::uuid(),
    ])->assertRedirect()->assertSessionHasNoErrors();
    expect((int) $pending->fresh()->grading_session_id)->toBe((int) $fixture['grading']->id)
        ->and($pending->fresh()->status)->toBe(OmrPendingCapture::STATUS_READY);
});
