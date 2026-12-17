<?php

use App\Admission\Queries\GuidanceProgressCandidates;
use App\Authorization\CapabilityCatalog;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\ProgramFollowUp;
use App\Models\Admission\ProgramPool;
use App\Models\Admission\ProgramPoolOption;
use App\Models\Admission\ProgramSelection;
use App\Models\Assessment\AssessmentResultSet;
use App\Models\Consultation\ConsultationAssignment;
use App\Models\Consultation\ConsultationEncounter;
use App\Models\Consultation\ConsultationPolicy;
use App\Models\Consultation\ConsultationSession;
use App\Models\Foundation\Program;
use App\Models\Foundation\Room;
use App\Models\Release\ConsultationDecision;
use App\Models\Release\ResultDocument;
use App\Models\ResultSheet\ResultSheetTemplate;
use App\Models\User;
use App\Release\Actions\PrepareResultDocument;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;

require_once __DIR__.'/../../Support/IndividualReleaseReadinessFixtures.php';

beforeEach(function (): void {
    seedE2Foundation();
});

function createGuidanceReferralPool(
    AdmissionAttempt $attempt,
    User $actor,
    Program $program,
    int $version,
    string $idempotencyKey,
): ProgramPool {
    $pool = ProgramPool::query()->create([
        'admission_attempt_id' => $attempt->getKey(),
        'version' => $version,
        'predecessor_id' => null,
        'actor_user_id' => $actor->getKey(),
        'reason' => 'Guidance referral candidate test',
        'source' => 'guidance',
        'idempotency_key' => $idempotencyKey,
        'created_at' => now(),
    ]);
    ProgramPoolOption::query()->create([
        'program_pool_id' => $pool->getKey(),
        'program_id' => $program->getKey(),
        'display_order' => 1,
        'basis' => ProgramPoolOption::BASIS_PREFERENCE,
        'created_at' => now(),
    ]);

    return $pool;
}

test('current exact-attempt advising decision maps only to the authorized case destination', function (): void {
    $attempt = submitSyntheticApplicant('progress-candidate-case@example.test')['attempt'];
    $attempt->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    ConsultationDecision::query()->create([
        'admission_attempt_id' => $attempt->getKey(),
        'counselor_user_id' => $actor->getKey(),
        'decision_type' => 'approve',
        'version' => 1,
        'idempotency_key' => 'progress-candidate-case-v1',
    ]);

    $candidates = app(GuidanceProgressCandidates::class)->candidates(
        $attempt,
        $actor,
        ['admission_support', 'score_roster_123', 'result_document_123'],
    );

    expect($candidates)->toBe(['admission_support']);
});

test('counseling facts cannot create a candidate outside the authorized destination set', function (): void {
    $attempt = submitSyntheticApplicant('progress-candidate-hidden@example.test')['attempt'];
    $attempt->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    ConsultationDecision::query()->create([
        'admission_attempt_id' => $attempt->getKey(),
        'counselor_user_id' => $actor->getKey(),
        'decision_type' => 'approve',
        'version' => 1,
        'idempotency_key' => 'progress-candidate-hidden-v1',
    ]);

    expect(app(GuidanceProgressCandidates::class)->candidates($attempt, $actor, []))->toBe([]);
});

test('an actionable referral maps only its exact attempt to the case destination', function (): void {
    $attempt = submitSyntheticApplicant('progress-candidate-referral@example.test')['attempt'];
    $attempt->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $otherAttempt = submitSyntheticApplicant('progress-candidate-foreign-referral@example.test', 'Foreign Referral Applicant')['attempt'];
    $otherAttempt->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $program = Program::query()->where('institution_id', $attempt->institution_id)->where('code', 'BSIT')->firstOrFail();
    ProgramFollowUp::query()->create([
        'admission_attempt_id' => $attempt->getKey(),
        'program_id' => $program->getKey(),
        'opened_by_user_id' => $actor->getKey(),
        'status' => ProgramFollowUp::STATUS_OPEN,
        'reason' => 'Exact current referral',
        'idempotency_key' => 'progress-candidate-referral-open',
        'version' => 1,
    ]);

    $query = app(GuidanceProgressCandidates::class);
    expect($query->candidates($attempt, $actor, ['admission_support']))
        ->toBe(['admission_support'])
        ->and($query->candidates($otherAttempt, $actor, ['admission_support']))
        ->toBe([]);
});

test('a follow-up cannot borrow a program pool owned by another attempt', function (): void {
    $attempt = submitSyntheticApplicant('progress-candidate-foreign-pool-owner@example.test')['attempt'];
    $attempt->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $poolOwner = submitSyntheticApplicant('progress-candidate-foreign-pool@example.test', 'Pool Owner Applicant')['attempt'];
    $poolOwner->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $program = Program::query()->where('institution_id', $attempt->institution_id)->where('code', 'BSIT')->firstOrFail();
    $foreignPool = createGuidanceReferralPool($poolOwner, $actor, $program, 1, 'foreign-pool-owner');
    ProgramFollowUp::query()->create([
        'admission_attempt_id' => $attempt->getKey(),
        'program_id' => $program->getKey(),
        'program_pool_id' => $foreignPool->getKey(),
        'opened_by_user_id' => $actor->getKey(),
        'status' => ProgramFollowUp::STATUS_OPEN,
        'reason' => 'Misbound referral',
        'idempotency_key' => 'progress-candidate-foreign-pool-follow-up',
        'version' => 1,
    ]);

    expect(app(GuidanceProgressCandidates::class)->candidates($attempt, $actor, ['admission_support']))->toBeNull();
});

test('a referral with no target option or independent target relation is unresolved', function (): void {
    $attempt = submitSyntheticApplicant('progress-candidate-wrong-pool-option@example.test')['attempt'];
    $attempt->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $unboundAttempt = submitSyntheticApplicant('progress-candidate-unbound-referral@example.test', 'Unbound Applicant')['attempt'];
    $unboundAttempt->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $institutionId = (int) $attempt->institution_id;
    $targetProgram = Program::query()->where('institution_id', $institutionId)->where('code', 'BSMath')->firstOrFail();
    $otherProgram = Program::query()->where('institution_id', $institutionId)->where('code', 'BSIT')->firstOrFail();
    $pool = createGuidanceReferralPool($attempt, $actor, $otherProgram, 1, 'wrong-target-option-pool');

    ProgramFollowUp::query()->create([
        'admission_attempt_id' => $attempt->getKey(),
        'program_id' => $targetProgram->getKey(),
        'program_pool_id' => $pool->getKey(),
        'opened_by_user_id' => $actor->getKey(),
        'status' => ProgramFollowUp::STATUS_OPEN,
        'reason' => 'Wrong target option',
        'idempotency_key' => 'progress-candidate-wrong-target-option',
        'version' => 1,
    ]);
    ProgramFollowUp::query()->create([
        'admission_attempt_id' => $unboundAttempt->getKey(),
        'program_id' => $targetProgram->getKey(),
        'opened_by_user_id' => $actor->getKey(),
        'status' => ProgramFollowUp::STATUS_OPEN,
        'reason' => 'Unbound unrelated referral',
        'idempotency_key' => 'progress-candidate-unbound-unrelated',
        'version' => 1,
    ]);

    $query = app(GuidanceProgressCandidates::class);
    expect($query->candidates($attempt, $actor, ['admission_support']))->toBeNull()
        ->and($query->candidates($unboundAttempt, $actor, ['admission_support']))->toBeNull();
});

test('a standing referral remains actionable when its linked successor pool omits the target', function (): void {
    $attempt = submitSyntheticApplicant('progress-candidate-linked-pool-successor@example.test')['attempt'];
    $attempt->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $institutionId = (int) $attempt->institution_id;
    $targetProgram = Program::query()->where('institution_id', $institutionId)->where('code', 'BSMath')->firstOrFail();
    $successorProgram = Program::query()->where('institution_id', $institutionId)->where('code', 'BSIT')->firstOrFail();
    $standingPool = createGuidanceReferralPool($attempt, $actor, $targetProgram, 1, 'standing-referral-pool');
    $standingOption = ProgramPoolOption::query()
        ->where('program_pool_id', $standingPool->getKey())
        ->where('program_id', $targetProgram->getKey())
        ->firstOrFail();
    $successorPool = createGuidanceReferralPool($attempt, $actor, $successorProgram, 2, 'standing-referral-successor');
    ProgramSelection::query()->create([
        'admission_attempt_id' => $attempt->getKey(),
        'program_pool_id' => $standingPool->getKey(),
        'program_pool_option_id' => $standingOption->getKey(),
        'program_id' => $targetProgram->getKey(),
        'academic_cycle_id' => $attempt->academic_cycle_id,
        'status' => ProgramSelection::STATUS_ACTIVE,
        'source' => ProgramSelection::SOURCE_GUIDANCE_DEFAULT,
        'actor_user_id' => $actor->getKey(),
        'idempotency_key' => 'standing-referral-current-selection',
        'version' => 1,
        'created_at' => now(),
    ]);
    ProgramFollowUp::query()->create([
        'admission_attempt_id' => $attempt->getKey(),
        'program_id' => $targetProgram->getKey(),
        'program_pool_id' => $successorPool->getKey(),
        'opened_by_user_id' => $actor->getKey(),
        'status' => ProgramFollowUp::STATUS_OPEN,
        'reason' => 'Unresolved standing referral',
        'idempotency_key' => 'progress-candidate-linked-referral',
        'version' => 1,
    ]);

    expect(app(GuidanceProgressCandidates::class)->candidates($attempt, $actor, ['admission_support']))
        ->toBe(['admission_support']);
});

test('an unresolved referral prevents a separate advising candidate from winning', function (): void {
    $attempt = submitSyntheticApplicant('progress-candidate-conflicted-referral@example.test')['attempt'];
    $attempt->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $institutionId = (int) $attempt->institution_id;
    $targetProgram = Program::query()->where('institution_id', $institutionId)->where('code', 'BSMath')->firstOrFail();
    $otherProgram = Program::query()->where('institution_id', $institutionId)->where('code', 'BSIT')->firstOrFail();
    $pool = createGuidanceReferralPool($attempt, $actor, $otherProgram, 1, 'conflicted-referral-pool');
    ProgramFollowUp::query()->create([
        'admission_attempt_id' => $attempt->getKey(),
        'program_id' => $targetProgram->getKey(),
        'program_pool_id' => $pool->getKey(),
        'opened_by_user_id' => $actor->getKey(),
        'status' => ProgramFollowUp::STATUS_OPEN,
        'reason' => 'Unresolved referral',
        'idempotency_key' => 'progress-candidate-conflicted-referral',
        'version' => 1,
    ]);
    ConsultationDecision::query()->create([
        'admission_attempt_id' => $attempt->getKey(),
        'counselor_user_id' => $actor->getKey(),
        'decision_type' => 'approve',
        'version' => 1,
        'idempotency_key' => 'progress-candidate-conflicted-advising',
    ]);

    expect(app(GuidanceProgressCandidates::class)->candidates($attempt, $actor, ['admission_support']))->toBeNull();
});

test('terminal referral rows do not suggest applicant support', function (): void {
    $attempt = submitSyntheticApplicant('progress-candidate-terminal-referral@example.test')['attempt'];
    $attempt->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $program = Program::query()->where('institution_id', $attempt->institution_id)->firstOrFail();
    ProgramFollowUp::query()->create([
        'admission_attempt_id' => $attempt->getKey(),
        'program_id' => $program->getKey(),
        'opened_by_user_id' => $actor->getKey(),
        'status' => ProgramFollowUp::STATUS_CLEARED_BY_PH,
        'reason' => 'Resolved referral',
        'idempotency_key' => 'progress-candidate-referral-terminal',
        'version' => 2,
    ]);

    expect(app(GuidanceProgressCandidates::class)->candidates($attempt, $actor, ['admission_support']))->toBe([]);
});

test('referral facts are ignored without their counseling capability', function (): void {
    $attempt = submitSyntheticApplicant('progress-candidate-unauthorized-referral@example.test')['attempt'];
    $attempt->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $actor = User::query()->where('email', 'guidance.clerk@nexiam.test')->firstOrFail();
    $program = Program::query()->where('institution_id', $attempt->institution_id)->firstOrFail();
    ProgramFollowUp::query()->create([
        'admission_attempt_id' => $attempt->getKey(),
        'program_id' => $program->getKey(),
        'opened_by_user_id' => $actor->getKey(),
        'status' => ProgramFollowUp::STATUS_OPEN,
        'reason' => 'Hidden referral',
        'idempotency_key' => 'progress-candidate-referral-unauthorized',
        'version' => 1,
    ]);

    expect(app(GuidanceProgressCandidates::class)->candidates($attempt, $actor, ['admission_support']))->toBe([]);
});

test('duplicate highest advising generations are unresolved rather than hidden by another fact', function (): void {
    $attempt = submitSyntheticApplicant('progress-candidate-conflicting-decision@example.test')['attempt'];
    $attempt->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    foreach (['approve', 'defer'] as $decisionType) {
        ConsultationDecision::query()->create([
            'admission_attempt_id' => $attempt->getKey(),
            'counselor_user_id' => $actor->getKey(),
            'decision_type' => $decisionType,
            'version' => 1,
            'idempotency_key' => 'progress-candidate-conflict-'.$decisionType,
        ]);
    }

    expect(app(GuidanceProgressCandidates::class)->candidates($attempt, $actor, ['admission_support']))->toBeNull();
});

test('an expired still-invited online encounter does not suggest applicant support', function (): void {
    $attempt = submitSyntheticApplicant('progress-candidate-expired-encounter@example.test')['attempt'];
    $attempt->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $actor = User::query()->where('email', 'guidance.clerk@nexiam.test')->firstOrFail();
    $actor->givePermissionTo(Permission::findOrCreate(CapabilityCatalog::GUIDANCE_CONSULTATION_DECIDE, 'web'));
    $document = ResultDocument::query()->create([
        'admission_attempt_id' => $attempt->getKey(),
        'template_version' => 'test',
        'checksum' => hash('sha256', 'expired-encounter'),
        'status' => ResultDocument::STATUS_READY,
        'storage_path' => 'test/expired-encounter.pdf',
        'preview_path' => 'test/expired-encounter.pdf',
        'snapshot_payload_json' => [],
        'artifact_manifest' => [],
        'version' => 1,
    ]);
    $attempt->forceFill(['current_result_document_id' => $document->getKey()])->save();
    ConsultationEncounter::query()->create([
        'institution_id' => $attempt->institution_id,
        'admission_attempt_id' => $attempt->getKey(),
        'counselor_user_id' => $actor->getKey(),
        'result_document_id' => $document->getKey(),
        'result_document_version' => $document->version,
        'consultation_policy_version' => 0,
        'medium' => ConsultationEncounter::MEDIUM_ONLINE,
        'booking_path' => ConsultationEncounter::BOOKING_PATH_DIRECT,
        'status' => ConsultationEncounter::STATUS_INVITED,
        'access_starts_at' => now()->subMinutes(10),
        'access_ends_at' => now()->subMinute(),
        'idempotency_key' => 'progress-candidate-expired-encounter',
    ]);

    expect(app(GuidanceProgressCandidates::class)->candidates($attempt, $actor, ['admission_support']))->toBe([]);
});

test('a current encounter cannot borrow another applicants appointment in the same session', function (): void {
    $attempt = submitSyntheticApplicant('progress-candidate-encounter-owner@example.test')['attempt'];
    $attempt->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $otherAttempt = submitSyntheticApplicant('progress-candidate-foreign-appointment@example.test', 'Foreign Appointment Applicant')['attempt'];
    $otherAttempt->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $cycle = $attempt->academicCycle;
    $room = Room::query()
        ->where('institution_id', $attempt->institution_id)
        ->firstOrFail();
    $session = ConsultationSession::factory()
        ->for($cycle, 'academicCycle')
        ->for($room)
        ->create([
            'code' => 'PROGRESS-FOREIGN-APPOINTMENT',
            'status' => ConsultationSession::STATUS_PUBLISHED,
            'published_at' => now()->subMinutes(5),
            'scheduled_at' => now()->subMinutes(2),
        ]);
    $foreignAssignment = ConsultationAssignment::query()->create([
        'consultation_session_id' => $session->getKey(),
        'admission_attempt_id' => $otherAttempt->getKey(),
        'status' => ConsultationAssignment::STATUS_ASSIGNED,
        'source' => ConsultationAssignment::SOURCE_STAFF_ASSIGNED,
        'assigned_by_user_id' => $actor->getKey(),
        'version' => 1,
    ]);
    $document = ResultDocument::query()->create([
        'admission_attempt_id' => $attempt->getKey(),
        'template_version' => 'test',
        'checksum' => hash('sha256', 'appointment-owner-result'),
        'status' => ResultDocument::STATUS_READY,
        'storage_path' => 'test/appointment-owner-result.pdf',
        'preview_path' => 'test/appointment-owner-result.pdf',
        'snapshot_payload_json' => [],
        'artifact_manifest' => [],
        'version' => 1,
    ]);
    $attempt->forceFill(['current_result_document_id' => $document->getKey()])->save();
    $policy = ConsultationPolicy::query()->updateOrCreate(
        ['institution_id' => $attempt->institution_id, 'academic_cycle_id' => $cycle->getKey()],
        [
            'normal_method' => ConsultationPolicy::METHOD_ONLINE,
            'allow_online_exceptions' => false,
            'configured_by_user_id' => $actor->getKey(),
            'version' => 1,
        ],
    );
    ConsultationEncounter::query()->create([
        'institution_id' => $attempt->institution_id,
        'admission_attempt_id' => $attempt->getKey(),
        'consultation_session_id' => $session->getKey(),
        'consultation_assignment_id' => $foreignAssignment->getKey(),
        'counselor_user_id' => $actor->getKey(),
        'result_document_id' => $document->getKey(),
        'consultation_policy_version' => $policy->version,
        'result_document_version' => $document->version,
        'medium' => ConsultationEncounter::MEDIUM_ONLINE,
        'booking_path' => ConsultationEncounter::BOOKING_PATH_SCHEDULED,
        'status' => ConsultationEncounter::STATUS_INVITED,
        'access_starts_at' => now()->subMinute(),
        'access_ends_at' => now()->addHour(),
        'idempotency_key' => 'progress-candidate-foreign-appointment-encounter',
    ]);

    expect(app(GuidanceProgressCandidates::class)->candidates($attempt, $actor, ['admission_support']))->toBeNull();
});
test('a revoked counseling grant on a loaded actor cannot authorize decision facts', function (): void {
    $attempt = submitSyntheticApplicant('progress-candidate-revoked-grant@example.test')['attempt'];
    $attempt->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $actor = User::query()->where('email', 'guidance.clerk@nexiam.test')->firstOrFail();
    $permission = Permission::findOrCreate(CapabilityCatalog::GUIDANCE_CONSULTATION_DECIDE, 'web');
    $actor->givePermissionTo($permission);
    $loadedActor = $actor->fresh();
    $loadedActor->load('permissions');
    ConsultationDecision::query()->create([
        'admission_attempt_id' => $attempt->getKey(),
        'counselor_user_id' => $actor->getKey(),
        'decision_type' => 'approve',
        'version' => 1,
        'idempotency_key' => 'progress-candidate-revoked-grant',
    ]);
    User::query()->findOrFail($actor->getKey())->revokePermissionTo($permission);

    expect(app(GuidanceProgressCandidates::class)->candidates($attempt, $loadedActor, ['admission_support']))->toBe([]);
});

test('unfinished scoring work maps only to the exact authorized scoring session', function (): void {
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $fixture = individualReleaseReadinessFixture($this, $actor, 'guidance-candidates-score');
    $attempt = $fixture['attempts']['incomplete'];

    expect(app(GuidanceProgressCandidates::class)->candidates(
        $attempt,
        $actor,
        ['score_roster_'.$fixture['session']->getKey()],
    ))->toBe(['score_roster_'.$fixture['session']->getKey()]);
});

test('result candidates require current readiness and the exact frozen sitting chain', function (): void {
    Storage::fake('local');
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $actor->givePermissionTo(Permission::findOrCreate(CapabilityCatalog::GUIDANCE_RESULTS_PREPARE, 'web'));
    $fixture = individualReleaseReadinessFixture($this, $actor, 'guidance-candidates-result');
    $attempt = $fixture['attempts']['complete'];
    $administration = $fixture['administrations']['complete'];
    recordIndividualReleaseExternalFinal($fixture, 'complete', $actor);
    ResultSheetTemplate::query()->create([
        'name' => 'Guidance Candidate Current Result',
        'mode' => ResultSheetTemplate::MODE_HTML,
        'paper_size' => 'a4',
        'orientation' => 'portrait',
        'logical_unit' => 'full',
        'content' => '<h1>{{applicant_name}}</h1><table><tbody class="scores-rows-placeholder"></tbody></table>',
        'is_active' => true,
    ]);
    $document = app(PrepareResultDocument::class)->handle($attempt->fresh(), $actor);
    $resultSet = AssessmentResultSet::query()
        ->where('administration_id', $administration->getKey())
        ->sole();
    $query = app(GuidanceProgressCandidates::class);
    $destinationKeys = ['result_document_'.$fixture['session']->getKey()];

    expect($query->candidates($attempt->fresh(), $actor, $destinationKeys))->toBe($destinationKeys);
    foreach ([
        (string) $resultSet->getKey().'.9',
        (string) $resultSet->getKey().'e0',
    ] as $invalidBinding) {
        $snapshot = $document->snapshot_payload_json;
        $snapshot['_assessment_result_set_id'] = $invalidBinding;
        $document->snapshot_payload_json = $snapshot;
        $document->save();

        expect($query->candidates($attempt->fresh(), $actor, $destinationKeys))->toBeNull();
    }

    $snapshot = $document->snapshot_payload_json;
    $snapshot['_assessment_result_set_id'] = (string) $resultSet->getKey();
    $document->snapshot_payload_json = $snapshot;
    $document->save();
    expect($query->candidates($attempt->fresh(), $actor, $destinationKeys))->toBe($destinationKeys);

    $resultSet->raw_revision_vector_json = ['stale-metric' => ['id' => PHP_INT_MAX]];
    $resultSet->save();
    expect($query->candidates($attempt->fresh(), $actor, $destinationKeys))->toBeNull();
});

test('misbound current result evidence vetoes an otherwise unique advising candidate without a result link', function (): void {
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $actor->givePermissionTo(Permission::findOrCreate(CapabilityCatalog::GUIDANCE_RESULTS_PREPARE, 'web'));
    $fixture = individualReleaseReadinessFixture($this, $actor, 'guidance-candidates-foreign-document');
    $attempt = $fixture['attempts']['complete'];
    $otherAttempt = $fixture['attempts']['incomplete'];
    $document = ResultDocument::query()->create([
        'admission_attempt_id' => $otherAttempt->getKey(),
        'template_version' => 'test',
        'checksum' => hash('sha256', 'foreign-current-result-document'),
        'status' => ResultDocument::STATUS_READY,
        'storage_path' => 'test/foreign-current-result-document.pdf',
        'preview_path' => 'test/foreign-current-result-document.pdf',
        'snapshot_payload_json' => [],
        'artifact_manifest' => [],
        'version' => 1,
    ]);
    $attempt->forceFill(['current_result_document_id' => $document->getKey()])->save();
    ConsultationDecision::query()->create([
        'admission_attempt_id' => $attempt->getKey(),
        'counselor_user_id' => $actor->getKey(),
        'decision_type' => 'approve',
        'version' => 1,
        'idempotency_key' => 'progress-candidate-foreign-current-document',
    ]);

    expect(app(GuidanceProgressCandidates::class)->candidates($attempt, $actor, ['admission_support']))->toBeNull();
});
