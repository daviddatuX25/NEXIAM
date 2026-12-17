<?php

use App\Admission\Queries\ApplicantActionMenuQuery;
use App\Admission\Support\ApplicantQrCode;
use App\Authorization\CapabilityCatalog;
use App\Examination\Actions\RecordExamAttendance;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Admission\AdmissionClearanceReceipt;
use App\Models\Consultation\ConsultationAssignment;
use App\Models\Consultation\ConsultationSession;
use App\Models\Examination\ExamAssignment;
use App\Models\Examination\ExamAttendanceRecord;
use App\Models\Examination\ExamSession;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\AuditEvent;
use App\Models\Release\ConsultationDecision;
use App\Models\User;

require_once __DIR__.'/../../Support/IndividualReleaseReadinessFixtures.php';

test('registrar suggestion follows the exact pending attempt and not clearance ranking', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('suggestion-pending@example.test')['attempt'];
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $version = $attempt->version;
    $receiptCount = AdmissionClearanceReceipt::query()->count();

    $response = $this->actingAs($registrar)
        ->postJson('/staff/scan/resolve', ['code' => ApplicantQrCode::issue($attempt)])
        ->assertOk()
        ->assertJsonPath('suggested_destination_key', 'application_facts')
        ->assertJsonPath('requires_choice', true)
        ->json();

    expect(array_column($response['destinations'], 'key'))
        ->toContain('application_facts', 'enrollment_eligibility')
        ->and($response['suggested_destination_key'])->not->toBe('enrollment_eligibility')
        ->and($attempt->fresh()->status)->toBe($attempt->status)
        ->and($attempt->fresh()->version)->toBe($version)
        ->and(AdmissionClearanceReceipt::query()->count())->toBe($receiptCount);
});

test('suggestion does not carry a pending fact across attempts', function (): void {
    seedE2Foundation();
    $pending = submitSyntheticApplicant('suggestion-pending-source@example.test', 'Pending Source')['attempt'];
    $selected = submitSyntheticApplicant('suggestion-selected-target@example.test', 'Selected Target')['attempt'];
    $selected->update(['status' => 'accepted']);
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();

    $this->actingAs($registrar)
        ->postJson('/staff/scan/resolve', ['code' => ApplicantQrCode::issue($selected)])
        ->assertOk()
        ->assertJsonPath('suggested_destination_key', null)
        ->assertJsonPath('scanned_attempt.id', $selected->id);

    expect($pending->status)->toBe('pending')
        ->and($selected->fresh()->status)->toBe('accepted');
});

test('registrar keeps historical application destinations without a current-progress suggestion', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('suggestion-historical@example.test', 'Historical Applicant')['attempt'];
    $currentCycle = AcademicCycle::query()->findOrFail($attempt->academic_cycle_id);
    $historicalCycle = $currentCycle->replicate();
    $historicalCycle->forceFill([
        'code' => 'SUGGESTION-HISTORICAL-CYCLE',
        'school_year' => '2024-2025',
        'is_active' => false,
    ])->save();
    $attempt->update(['academic_cycle_id' => $historicalCycle->id]);
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();

    $response = $this->actingAs($registrar)
        ->postJson('/staff/scan/resolve', ['code' => ApplicantQrCode::issue($attempt)])
        ->assertOk()
        ->assertJsonPath('suggested_destination_key', null)
        ->json();

    expect(array_column($response['destinations'], 'key'))->toContain('application_facts');
});

test('program ambiguity does not create an academic suggestion', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('suggestion-program-ambiguous@example.test')['attempt'];
    $attempt->update([
        'status' => 'accepted',
        'program_preference_1_code' => 'BSIT',
        'program_preference_2_code' => 'BA-Psych',
    ]);
    $dean = User::query()->where('email', 'cas.dean@nexiam.test')->firstOrFail();

    $response = $this->actingAs($dean)
        ->postJson('/staff/scan/resolve', ['code' => ApplicantQrCode::issue($attempt)])
        ->assertOk()
        ->assertJsonPath('suggested_destination_key', null)
        ->json();

    expect(array_column($response['destinations'], 'key'))
        ->toContain('program_record_BSIT', 'program_record_BA-Psych');
});

test('scheduling-only guidance suggests the unique assignment or in-progress monitoring binding', function (): void {
    seedE2Foundation();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $actor = User::query()->where('email', 'guidance.clerk@nexiam.test')->firstOrFail();
    $makeSession = static fn (string $code): ExamSession => ExamSession::factory()
        ->for($cycle, 'academicCycle')
        ->create([
            'code' => $code,
            'status' => ExamSession::STATUS_PUBLISHED,
            'practice_fixture_set_id' => null,
        ]);
    $uniqueAttempt = submitSyntheticApplicant('suggestion-exam-unique@example.test', 'Unique Exam Applicant')['attempt'];
    $uniqueAttempt->update(['status' => 'accepted']);
    $uniqueSession = $makeSession('SUGGESTION-EXAM-UNIQUE');
    $uniqueAssignment = ExamAssignment::query()->create([
        'exam_session_id' => $uniqueSession->id,
        'admission_attempt_id' => $uniqueAttempt->id,
        'status' => ExamAssignment::STATUS_ASSIGNED,
        'source' => ExamAssignment::SOURCE_STAFF_ASSIGNED,
    ]);

    $this->actingAs($actor)
        ->postJson('/staff/scan/resolve', ['code' => ApplicantQrCode::issue($uniqueAttempt)])
        ->assertOk()
        ->assertJsonPath('suggested_destination_key', 'exam_assignment_'.$uniqueAssignment->id);
    $inProgressAttempt = submitSyntheticApplicant('suggestion-exam-running@example.test', 'Running Exam Applicant')['attempt'];
    $inProgressAttempt->update(['status' => 'accepted']);
    $inProgressSession = $makeSession('SUGGESTION-EXAM-IN-PROGRESS');
    $inProgressSession->update(['status' => ExamSession::STATUS_IN_PROGRESS]);
    $inProgressAssignment = ExamAssignment::query()->create([
        'exam_session_id' => $inProgressSession->id,
        'admission_attempt_id' => $inProgressAttempt->id,
        'status' => ExamAssignment::STATUS_ASSIGNED,
        'source' => ExamAssignment::SOURCE_STAFF_ASSIGNED,
    ]);

    $this->postJson('/staff/scan/resolve', ['code' => ApplicantQrCode::issue($inProgressAttempt)])
        ->assertOk()
        ->assertJsonPath('suggested_destination_key', 'exam_monitoring_'.$inProgressAssignment->id);

    app(RecordExamAttendance::class)->handle(
        $inProgressAssignment,
        $actor,
        ExamAttendanceRecord::OUTCOME_PRESENT,
        'suggestion-exam-running-attendance',
    );

    $this->postJson('/staff/scan/resolve', ['code' => ApplicantQrCode::issue($inProgressAttempt)])
        ->assertOk()
        ->assertJsonPath('suggested_destination_key', 'exam_monitoring_'.$inProgressAssignment->id);

    $draftAttempt = submitSyntheticApplicant('suggestion-exam-draft@example.test', 'Draft Exam Applicant')['attempt'];
    $draftAttempt->update(['status' => 'accepted']);
    $draftSession = $makeSession('SUGGESTION-EXAM-DRAFT');
    $draftSession->update(['status' => ExamSession::STATUS_DRAFT]);
    ExamAssignment::query()->create([
        'exam_session_id' => $draftSession->id,
        'admission_attempt_id' => $draftAttempt->id,
        'status' => ExamAssignment::STATUS_ASSIGNED,
        'source' => ExamAssignment::SOURCE_STAFF_ASSIGNED,
    ]);

    $this->postJson('/staff/scan/resolve', ['code' => ApplicantQrCode::issue($draftAttempt)])
        ->assertOk()
        ->assertJsonPath('suggested_destination_key', null);

});

test('clearance without an authoritative current readiness evaluation is not suggested', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('suggestion-clearance-unproven@example.test')['attempt'];
    $attempt->update(['status' => 'accepted']);
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();

    $this->actingAs($registrar)
        ->postJson('/staff/scan/resolve', ['code' => ApplicantQrCode::issue($attempt)])
        ->assertOk()
        ->assertJsonPath('suggested_destination_key', null);
});

test('counseling capability alone does not turn an unsupported case fact into a suggestion', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('suggestion-counseling-unproven@example.test')['attempt'];
    $attempt->update(['status' => 'accepted']);
    $counselor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $counselor->syncRoles([]);
    $counselor->syncPermissions([
        CapabilityCatalog::APPLICANT_QR_RESOLVE,
        CapabilityCatalog::GUIDANCE_CONSULTATION_DECIDE,
    ]);

    $this->actingAs($counselor)
        ->postJson('/staff/scan/resolve', ['code' => ApplicantQrCode::issue($attempt)])
        ->assertOk()
        ->assertJsonPath('suggested_destination_key', null);
});

test('PH and Dean suggestions remain null when no current Tier A progress fact supports a program record', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('suggestion-program-no-progress@example.test')['attempt'];
    $attempt->update([
        'status' => 'accepted',
        'program_preference_1_code' => 'BSIT',
        'program_preference_2_code' => null,
    ]);
    $dean = User::query()->where('email', 'cas.dean@nexiam.test')->firstOrFail();

    $this->actingAs($dean)
        ->postJson('/staff/scan/resolve', ['code' => ApplicantQrCode::issue($attempt)])
        ->assertOk()
        ->assertJsonPath('suggested_destination_key', null)
        ->assertJsonMissingPath('suggestion_reason');
});

test('an unready release waitlist is offered but never suggested as current work', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('suggestion-waitlist-recheck@example.test', 'Waitlist Recheck Applicant')['attempt'];
    $attempt->update(['status' => 'accepted']);
    $cycle = AcademicCycle::query()->findOrFail($attempt->academic_cycle_id);
    $planner = User::query()->where('email', 'guidance.clerk@nexiam.test')->firstOrFail();
    $planner->syncRoles([]);
    $planner->syncPermissions([
        CapabilityCatalog::APPLICANT_QR_RESOLVE,
        CapabilityCatalog::GUIDANCE_CONSULTATION_PLAN,
    ]);
    $query = app(ApplicantActionMenuQuery::class);

    $unready = $query->projection($attempt, $planner);
    expect($unready['suggested_destination_key'])->toBeNull()
        ->and(array_column($unready['destinations'], 'key'))->toContain('release_waitlist');

    $session = ConsultationSession::factory()->for($cycle, 'academicCycle')->create([
        'code' => 'SUGGESTION-WAITLIST-DRAFT',
        'status' => ConsultationSession::STATUS_DRAFT,
    ]);
    ConsultationAssignment::query()->create([
        'consultation_session_id' => $session->id,
        'admission_attempt_id' => $attempt->id,
        'status' => ConsultationAssignment::STATUS_ASSIGNED,
        'source' => ConsultationAssignment::SOURCE_STAFF_ASSIGNED,
    ]);

    $projection = $query->projection($attempt, $planner);

    expect($projection['suggested_destination_key'])->toBeNull()
        ->and(array_column($projection['destinations'], 'key'))->not->toContain('release_waitlist');
});

test('a Guidance counselor suggests exam scheduling before release when the applicant is unassigned and unscored', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('suggestion-unassigned-counselor@example.test', 'Unassigned Counselor')['attempt'];
    $attempt->update(['status' => 'accepted']);
    $counselor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();

    $response = $this->actingAs($counselor)
        ->postJson('/staff/scan/resolve', ['code' => ApplicantQrCode::issue($attempt)])
        ->assertOk()->assertJsonPath('suggested_destination_key', 'exam_waitlist')->json();
    expect(array_column($response['destinations'], 'key'))->toContain('exam_waitlist', 'release_waitlist');
});

test('an authorized academic head receives the exact program suggestion for current advising evidence', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('suggestion-academic-advised@example.test', 'Academic Suggestion')['attempt'];
    $attempt->update(['status' => 'accepted', 'program_preference_1_code' => 'BSIT', 'program_preference_2_code' => null]);
    $counselor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    ConsultationDecision::query()->create([
        'admission_attempt_id' => $attempt->id,
        'counselor_user_id' => $counselor->id,
        'decision_type' => 'approve',
        'version' => 1,
        'idempotency_key' => 'suggestion-academic-advised',
    ]);
    $head = User::query()->where('email', 'bsit.head@nexiam.test')->firstOrFail();

    $this->actingAs($head)->postJson('/staff/scan/resolve', ['code' => ApplicantQrCode::issue($attempt)])
        ->assertOk()->assertJsonPath('suggested_destination_key', 'program_record_BSIT');
});

test('an authorized clearance suggestion read records the existing eligibility access audit', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('suggestion-clearance-audit@example.test', 'Clearance Audit')['attempt'];
    $attempt->update(['status' => 'accepted']);
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();

    $this->actingAs($registrar)->postJson('/staff/scan/resolve', ['code' => ApplicantQrCode::issue($attempt)])
        ->assertOk();

    expect(AuditEvent::query()
        ->where('event_type', 'registrar.eligibility_lookup')
        ->where('actor', (string) $registrar->id)
        ->get()->contains(fn ($event) => (int) ($event->payload['attempt_id'] ?? 0) === (int) $attempt->id))->toBeTrue();
});

test('dismissed applicants do not receive current operation suggestions from retained exam assignments', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('suggestion-dismissed@example.test', 'Dismissed Suggestion')['attempt'];
    $attempt->update(['status' => 'dismissed']);
    $session = ExamSession::factory()->create([
        'academic_cycle_id' => $attempt->academic_cycle_id,
        'status' => ExamSession::STATUS_PUBLISHED,
    ]);
    ExamAssignment::factory()->create([
        'exam_session_id' => $session->id,
        'admission_attempt_id' => $attempt->id,
    ]);
    $counselor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();

    $this->actingAs($counselor)->postJson('/staff/scan/resolve', ['code' => ApplicantQrCode::issue($attempt)])
        ->assertOk()->assertJsonPath('suggested_destination_key', null);
});

test('clearance suggestion lookup fails closed when required access audit cannot be recorded', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('suggestion-audit-failure@example.test', 'Audit Failure')['attempt'];
    $attempt->update(['status' => 'accepted']);
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $this->mock(RecordAuditEvent::class)
        ->shouldReceive('handle')
        ->with('registrar.eligibility_lookup', Mockery::any(), (string) $registrar->id)
        ->andThrow(new RuntimeException('Audit unavailable'));

    $this->actingAs($registrar)->postJson('/staff/scan/resolve', ['code' => ApplicantQrCode::issue($attempt)])
        ->assertStatus(500)
        ->assertJsonMissingPath('suggested_destination_key');
});

test('individually complete scoring suggests the release waitlist until a draft appointment exists', function (): void {
    seedE2Foundation();
    $counselor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $fixture = individualReleaseReadinessFixture($this, $counselor, 'qr-ready-release');
    recordIndividualReleaseExternalFinal($fixture, 'complete', $counselor);
    $attempt = $fixture['attempts']['complete'];
    $planner = User::query()->where('email', 'guidance.clerk@nexiam.test')->firstOrFail();
    $planner->syncRoles([]);
    $planner->syncPermissions([
        CapabilityCatalog::APPLICANT_QR_RESOLVE,
        CapabilityCatalog::GUIDANCE_CONSULTATION_PLAN,
    ]);
    $query = app(ApplicantActionMenuQuery::class);

    expect($query->projection($attempt, $planner)['suggested_destination_key'])->toBe('release_waitlist');

    $session = ConsultationSession::factory()->create([
        'academic_cycle_id' => $attempt->academic_cycle_id,
        'status' => ConsultationSession::STATUS_DRAFT,
    ]);
    ConsultationAssignment::query()->create([
        'consultation_session_id' => $session->id,
        'admission_attempt_id' => $attempt->id,
        'status' => ConsultationAssignment::STATUS_ASSIGNED,
        'source' => ConsultationAssignment::SOURCE_STAFF_ASSIGNED,
    ]);
    $after = $query->projection($attempt, $planner);
    expect($after['suggested_destination_key'])->toBeNull()
        ->and(array_column($after['destinations'], 'key'))->not->toContain('release_waitlist');
});
