<?php

use App\Admission\Actions\ReissueApplicantAccessKey;
use App\Admission\Actions\RevokeAdmissionClearance;
use App\Admission\Queries\RegistrarProgressCandidates;
use App\Authorization\CapabilityCatalog;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\AdmissionAttemptDocumentVerification;
use App\Models\Admission\AdmissionAttemptRequirementItem;
use App\Models\Admission\AdmissionAttemptRequirementSet;
use App\Models\Admission\AdmissionClearanceReceipt;
use App\Models\Assessment\GradingSession;
use App\Models\Examination\ExamAssignment;
use App\Models\Examination\ExamSession;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Program;
use App\Models\Release\ConsultationDecision;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * @return array{AdmissionAttempt, User, Program}
 */
function registrarProgressCandidateFixture(string $email): array
{
    seedE2Foundation();

    $attempt = submitSyntheticApplicant($email)['attempt'];
    $attempt->forceFill(['status' => 'accepted', 'version' => 2])->save();

    return [
        $attempt->fresh(),
        User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail(),
        Program::query()->where('code', 'BSIT')->firstOrFail(),
    ];
}

function populateRegistrarCandidateVerificationHistory(
    AdmissionAttempt $attempt,
    User $actor,
    ?int $forkedItemId = null,
): void {
    $currentSet = AdmissionAttemptRequirementSet::query()
        ->where('admission_attempt_id', $attempt->getKey())
        ->where('is_current', true)
        ->firstOrFail();
    $mandatoryItems = AdmissionAttemptRequirementItem::query()
        ->where('requirement_set_id', $currentSet->getKey())
        ->where('is_mandatory', true)
        ->orderBy('id')
        ->get(['id']);

    expect($mandatoryItems)->not->toBeEmpty();

    foreach ($mandatoryItems as $item) {
        $predecessor = AdmissionAttemptDocumentVerification::query()->create([
            'admission_attempt_id' => $attempt->getKey(),
            'requirement_item_id' => $item->getKey(),
            'status' => (int) $item->getKey() === $forkedItemId
                ? AdmissionAttemptDocumentVerification::STATUS_MISSING
                : AdmissionAttemptDocumentVerification::STATUS_VERIFIED,
            'verified_by_user_id' => $actor->getKey(),
            'verified_at' => now(),
        ]);

        if ((int) $item->getKey() !== $forkedItemId) {
            continue;
        }

        foreach ([
            AdmissionAttemptDocumentVerification::STATUS_MISSING,
            AdmissionAttemptDocumentVerification::STATUS_VERIFIED,
        ] as $status) {
            AdmissionAttemptDocumentVerification::query()->create([
                'admission_attempt_id' => $attempt->getKey(),
                'requirement_item_id' => $item->getKey(),
                'status' => $status,
                'verified_by_user_id' => $actor->getKey(),
                'verified_at' => now(),
                'predecessor_id' => $predecessor->getKey(),
            ]);
        }
    }
}

/**
 * @return array<string, mixed>
 */
function registrarConfirmedEvidence(int $attemptVersion, int $programId): array
{
    return [
        'attempt_status' => 'accepted',
        'attempt_version' => $attemptVersion,
        'is_accepted' => true,
        'is_scored' => true,
        'is_advised' => true,
        'documents_ready' => true,
        'follow_ups_clear' => true,
        'program_id' => $programId,
        'evaluated_at' => now()->toIso8601String(),
    ];
}

function registrarClearanceReceipt(
    AdmissionAttempt $attempt,
    Program $program,
    User $actor,
    string $receiptNumber,
    string $status,
    array $evidence,
    ?AdmissionClearanceReceipt $predecessor = null,
): AdmissionClearanceReceipt {
    return AdmissionClearanceReceipt::query()->create([
        'admission_attempt_id' => $attempt->getKey(),
        'program_id' => $program->getKey(),
        'receipt_number' => $receiptNumber,
        'status' => $status,
        'evidence_vector' => $evidence,
        'confirmed_by_user_id' => $status === AdmissionClearanceReceipt::STATUS_REVOKED
            ? $predecessor?->confirmed_by_user_id
            : $actor->getKey(),
        'confirmed_at' => $status === AdmissionClearanceReceipt::STATUS_REVOKED
            ? $predecessor?->confirmed_at
            : now(),
        'revoked_by_user_id' => $status === AdmissionClearanceReceipt::STATUS_REVOKED ? $actor->getKey() : null,
        'revoked_at' => $status === AdmissionClearanceReceipt::STATUS_REVOKED ? now() : null,
        'revocation_reason' => $status === AdmissionClearanceReceipt::STATUS_REVOKED ? 'Reopened for renewed verification.' : null,
        'idempotency_key' => 'registrar-candidate-'.$receiptNumber,
        'predecessor_receipt_id' => $predecessor?->getKey(),
    ]);
}

/**
 * @return list<string>|null
 */
function registrarProgressCandidateKeys(AdmissionAttempt $attempt, User $actor): ?array
{
    return app(RegistrarProgressCandidates::class)->candidates($attempt, $actor, [
        ['key' => 'enrollment_eligibility'],
    ]);
}

test('Registrar clearance candidate requires more than accepted attempt status', function (): void {
    [$attempt, $registrar] = registrarProgressCandidateFixture('registrar-candidate-accepted-only@example.test');
    $auditCount = DB::table('audit_events')->count();
    $receiptCount = AdmissionClearanceReceipt::query()->count();
    $version = (int) $attempt->version;

    expect(registrarProgressCandidateKeys($attempt, $registrar))->toBe([])
        ->and(DB::table('audit_events')->count())->toBe($auditCount)
        ->and(AdmissionClearanceReceipt::query()->count())->toBe($receiptCount)
        ->and((int) $attempt->fresh()->version)->toBe($version);
});

test('Registrar clearance candidate accepts a unique effective confirmed receipt chain', function (): void {
    [$attempt, $registrar, $program] = registrarProgressCandidateFixture('registrar-candidate-confirmed@example.test');
    registrarClearanceReceipt(
        $attempt,
        $program,
        $registrar,
        'CLR-CANDIDATE-CONFIRMED',
        AdmissionClearanceReceipt::STATUS_CONFIRMED,
        registrarConfirmedEvidence((int) $attempt->version - 1, (int) $program->getKey()),
    );

    expect(registrarProgressCandidateKeys($attempt, $registrar))->toBe(['enrollment_eligibility']);
    $reissued = app(ReissueApplicantAccessKey::class)->handle($attempt, $registrar, (int) $attempt->version, 'Credential update');
    expect(registrarProgressCandidateKeys($reissued['attempt'], $registrar))->toBe(['enrollment_eligibility']);
});

test('Registrar clearance suggestion excludes a historical accepted attempt with a confirmed receipt', function (): void {
    [$attempt, $registrar, $program] = registrarProgressCandidateFixture('registrar-candidate-historical-confirmed@example.test');
    $currentCycle = AcademicCycle::query()->findOrFail($attempt->academic_cycle_id);
    $historicalCycle = $currentCycle->replicate();
    $historicalCycle->forceFill([
        'code' => 'REG-CANDIDATE-HISTORICAL',
        'school_year' => '2024-2025',
        'is_active' => false,
    ])->save();
    $attempt->forceFill(['academic_cycle_id' => $historicalCycle->getKey()])->save();
    registrarClearanceReceipt(
        $attempt,
        $program,
        $registrar,
        'CLR-CANDIDATE-HISTORICAL',
        AdmissionClearanceReceipt::STATUS_CONFIRMED,
        registrarConfirmedEvidence((int) $attempt->version - 1, (int) $program->getKey()),
    );

    expect(registrarProgressCandidateKeys($attempt->fresh(), $registrar))->toBe([]);
});

test('Registrar clearance suggestion returns unknown for contradictory confirmation evidence', function (): void {
    [$attempt, $registrar, $program] = registrarProgressCandidateFixture('registrar-candidate-contradiction@example.test');
    $receipt = registrarClearanceReceipt(
        $attempt,
        $program,
        $registrar,
        'CLR-CANDIDATE-CONTRADICTORY',
        AdmissionClearanceReceipt::STATUS_CONFIRMED,
        registrarConfirmedEvidence((int) $attempt->version - 1, (int) $program->getKey()),
    );
    $receipt->forceFill([
        'revoked_by_user_id' => $registrar->getKey(),
        'revoked_at' => now(),
        'revocation_reason' => 'Contradictory status metadata.',
    ])->save();

    expect(registrarProgressCandidateKeys($attempt->fresh(), $registrar))->toBeNull();
});

test('Registrar clearance suggestion preserves effective confirmation after an unrelated attempt version change', function (): void {
    [$attempt, $registrar, $program] = registrarProgressCandidateFixture('registrar-candidate-version-change@example.test');
    registrarClearanceReceipt(
        $attempt,
        $program,
        $registrar,
        'CLR-CANDIDATE-VERSION-CHANGE',
        AdmissionClearanceReceipt::STATUS_CONFIRMED,
        registrarConfirmedEvidence((int) $attempt->version - 1, (int) $program->getKey()),
    );
    $attempt->forceFill(['version' => (int) $attempt->version + 5])->save();

    expect(registrarProgressCandidateKeys($attempt->fresh(), $registrar))->toBe(['enrollment_eligibility']);
});

test('Registrar clearance candidate rejects a fractional receipt evidence version', function (): void {
    [$attempt, $registrar, $program] = registrarProgressCandidateFixture('registrar-candidate-fractional-version@example.test');
    $evidence = registrarConfirmedEvidence((int) $attempt->version - 1, (int) $program->getKey());
    $evidence['attempt_version'] = 1.5;
    registrarClearanceReceipt(
        $attempt,
        $program,
        $registrar,
        'CLR-CANDIDATE-FRACTIONAL-VERSION',
        AdmissionClearanceReceipt::STATUS_CONFIRMED,
        $evidence,
    );

    expect(registrarProgressCandidateKeys($attempt, $registrar))->toBeNull();
});

test('the checklist ledger prevents competing current requirement sets', function (): void {
    [$attempt, $registrar] = registrarProgressCandidateFixture('registrar-candidate-requirement-conflict@example.test');
    $attributes = [
        'admission_attempt_id' => $attempt->getKey(),
        'applicant_track' => 'freshman',
        'catalog_version' => 1,
        'is_current' => true,
        'initialized_by_user_id' => $registrar->getKey(),
        'initialized_at' => now(),
    ];

    expect(fn () => AdmissionAttemptRequirementSet::query()->create($attributes))
        ->toThrow(QueryException::class);
});

test('Registrar readiness rejects competing verification successors for one mandatory item', function (): void {
    [$attempt, $registrar] = registrarProgressCandidateFixture('registrar-candidate-verification-fork@example.test');
    $currentSet = AdmissionAttemptRequirementSet::query()
        ->where('admission_attempt_id', $attempt->getKey())
        ->where('is_current', true)
        ->firstOrFail();
    $forkedItemId = $currentSet->items()
        ->where('is_mandatory', true)
        ->orderBy('id')
        ->value('id');

    expect($forkedItemId)->not->toBeNull();
    populateRegistrarCandidateVerificationHistory($attempt, $registrar, (int) $forkedItemId);

    expect(registrarProgressCandidateKeys($attempt, $registrar))->toBeNull();
});

test('Registrar readiness does not resolve tied consultation decision generations by row order', function (): void {
    [$attempt, $registrar] = registrarProgressCandidateFixture('registrar-candidate-decision-conflict@example.test');
    populateRegistrarCandidateVerificationHistory($attempt, $registrar);
    foreach (['first', 'second'] as $suffix) {
        ConsultationDecision::query()->create([
            'admission_attempt_id' => $attempt->getKey(),
            'counselor_user_id' => $registrar->getKey(),
            'decision_type' => 'approve',
            'version' => 4,
            'idempotency_key' => 'registrar-candidate-decision-'.$suffix.'-'.$attempt->getKey(),
        ]);
    }

    expect(registrarProgressCandidateKeys($attempt, $registrar))->toBeNull();
});

test('Registrar readiness requires an exact administration even when a grading session is open', function (): void {
    [$attempt, $registrar] = registrarProgressCandidateFixture('registrar-candidate-missing-administration@example.test');
    populateRegistrarCandidateVerificationHistory($attempt, $registrar);
    ConsultationDecision::query()->create([
        'admission_attempt_id' => $attempt->getKey(),
        'counselor_user_id' => $registrar->getKey(),
        'decision_type' => 'approve',
        'version' => 1,
        'idempotency_key' => 'registrar-candidate-missing-admin-decision-'.$attempt->getKey(),
    ]);
    $cycle = AcademicCycle::query()->findOrFail($attempt->academic_cycle_id);
    $session = ExamSession::factory()->for($cycle, 'academicCycle')->create([
        'practice_fixture_set_id' => null,
    ]);
    $assignment = ExamAssignment::query()->create([
        'exam_session_id' => $session->getKey(),
        'admission_attempt_id' => $attempt->getKey(),
        'status' => ExamAssignment::STATUS_ASSIGNED,
        'source' => ExamAssignment::SOURCE_STAFF_ASSIGNED,
    ]);
    GradingSession::query()->create([
        'exam_session_id' => $session->getKey(),
        'status' => GradingSession::STATUS_OPEN,
        'version' => 1,
        'opened_at' => now(),
        'finalized_at' => null,
    ]);

    expect($assignment->exists)->toBeTrue()
        ->and(registrarProgressCandidateKeys($attempt, $registrar))->toBeNull();
});

test('Registrar clearance candidate follows the immutable reopen receipt and does not reuse its predecessor', function (): void {
    [$attempt, $registrar, $program] = registrarProgressCandidateFixture('registrar-candidate-reopened@example.test');
    $confirmed = registrarClearanceReceipt(
        $attempt,
        $program,
        $registrar,
        'CLR-CANDIDATE-REOPENED-OLD',
        AdmissionClearanceReceipt::STATUS_CONFIRMED,
        registrarConfirmedEvidence((int) $attempt->version - 1, (int) $program->getKey()),
    );
    $reopeningRegistrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $attempt->refresh();
    $revoked = app(RevokeAdmissionClearance::class)->handle(
        $attempt,
        $reopeningRegistrar,
        (int) $attempt->version,
        'Renewed document verification required.',
        'registrar-candidate-reopen-'.$attempt->getKey(),
    );

    expect($revoked->status)->toBe(AdmissionClearanceReceipt::STATUS_REVOKED)
        ->and((int) $revoked->predecessor_receipt_id)->toBe((int) $confirmed->getKey())
        ->and(registrarProgressCandidateKeys($attempt->fresh(), $registrar))->toBe([]);

    $reopenedAttempt = $attempt->fresh();
    $reopenedVersion = (int) $reopenedAttempt->version;
    $reopenedAttempt->forceFill(['version' => $reopenedVersion + 1])->save();
    registrarClearanceReceipt(
        $reopenedAttempt->fresh(),
        $program,
        $registrar,
        'CLR-CANDIDATE-RECONFIRMED',
        AdmissionClearanceReceipt::STATUS_CONFIRMED,
        registrarConfirmedEvidence($reopenedVersion, (int) $program->getKey()),
        $revoked,
    );

    expect(registrarProgressCandidateKeys($reopenedAttempt->fresh(), $registrar))->toBe(['enrollment_eligibility']);
});

test('Registrar clearance candidate returns null for competing receipt successors', function (): void {
    [$attempt, $registrar, $program] = registrarProgressCandidateFixture('registrar-candidate-ambiguous-chain@example.test');
    $confirmed = registrarClearanceReceipt(
        $attempt,
        $program,
        $registrar,
        'CLR-CANDIDATE-BRANCH-ROOT',
        AdmissionClearanceReceipt::STATUS_CONFIRMED,
        registrarConfirmedEvidence((int) $attempt->version - 1, (int) $program->getKey()),
    );
    $attempt->forceFill(['version' => (int) $attempt->version + 1])->save();
    registrarClearanceReceipt(
        $attempt->fresh(),
        $program,
        $registrar,
        'CLR-CANDIDATE-BRANCH-ONE',
        AdmissionClearanceReceipt::STATUS_REVOKED,
        $confirmed->evidence_vector,
        $confirmed,
    );
    registrarClearanceReceipt(
        $attempt->fresh(),
        $program,
        $registrar,
        'CLR-CANDIDATE-BRANCH-TWO',
        AdmissionClearanceReceipt::STATUS_REVOKED,
        $confirmed->evidence_vector,
        $confirmed,
    );

    expect(registrarProgressCandidateKeys($attempt->fresh(), $registrar))->toBeNull();
});

test('Registrar clearance candidate is limited to the provided destination and fresh authorized actor', function (): void {
    [$attempt, $registrar, $program] = registrarProgressCandidateFixture('registrar-candidate-boundary@example.test');
    registrarClearanceReceipt(
        $attempt,
        $program,
        $registrar,
        'CLR-CANDIDATE-BOUNDARY',
        AdmissionClearanceReceipt::STATUS_CONFIRMED,
        registrarConfirmedEvidence((int) $attempt->version - 1, (int) $program->getKey()),
    );

    expect(app(RegistrarProgressCandidates::class)->candidates($attempt, $registrar, []))->toBe([]);

    $registrar->syncRoles([]);
    $registrar->syncPermissions([CapabilityCatalog::APPLICANT_QR_RESOLVE]);

    expect(registrarProgressCandidateKeys($attempt, $registrar))->toBeNull();
});
