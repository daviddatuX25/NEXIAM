<?php

use App\Authorization\CapabilityCatalog;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\ApplicantIdentity;
use App\Models\Assessment\GradingSession;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Institution;
use App\Models\Printing\PrintJob;
use App\Models\Release\ResultDocument;
use App\Models\ResultSheet\ResultSheetTemplate;
use App\Models\User;
use App\Release\Actions\PrepareResultDocument;
use App\ResultSheet\Actions\ConfirmPhysicalPrintAction;
use App\ResultSheet\Actions\MarkResultSheetsPrinted;
use App\ResultSheet\Actions\RequestResultSheetPrint;
use App\Staffing\Actions\GrantTestAdministratorCapabilities;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

require_once __DIR__.'/../../Support/IndividualReleaseReadinessFixtures.php';

/**
 * @return array{attempt: AdmissionAttempt, document: ResultDocument, grading_session: GradingSession}
 */
function resultSheetPrintAuthorizationFixture(TestCase $test): array
{
    seedE2Foundation();
    ResultSheetTemplate::query()->update(['is_active' => false]);
    ResultSheetTemplate::query()->create([
        'name' => 'Seed HTML',
        'mode' => ResultSheetTemplate::MODE_HTML,
        'paper_size' => 'a4',
        'orientation' => 'portrait',
        'logical_unit' => 'full',
        'content' => '<h1>{{institution_name}}</h1><p>{{applicant_name}}</p>',
        'is_active' => true,
    ]);

    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $scoringFixture = individualReleaseReadinessFixture($test, $guidance, 'print-auth-'.uniqid());
    recordIndividualReleaseExternalFinal($scoringFixture, 'complete', $guidance);
    $attempt = $scoringFixture['attempts']['complete'];
    $document = app(PrepareResultDocument::class)->handle($attempt, $guidance);

    return ['attempt' => $attempt, 'document' => $document, 'grading_session' => $scoringFixture['grading_session']];
}

test('result prepare capability authorizes requesting prints and managing physical print receipts', function (): void {
    Queue::fake();
    $fixture = resultSheetPrintAuthorizationFixture($this);
    $clerk = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $clerk->syncRoles([]);
    $clerk->revokePermissionTo(CapabilityCatalog::GUIDANCE_RESULTS_RELEASE);
    $clerk->givePermissionTo(CapabilityCatalog::GUIDANCE_RESULTS_PREPARE);
    $clerk = $clerk->fresh();

    $job = app(RequestResultSheetPrint::class)->handle($clerk, [$fixture['document']->id]);
    $markedCount = app(MarkResultSheetsPrinted::class)->handle($clerk, [$fixture['document']->id], true);
    $receipt = app(ConfirmPhysicalPrintAction::class)->confirmPrint($fixture['document'], $clerk, 'test-key');

    expect($job->exists)->toBeTrue()
        ->and($markedCount)->toBe(1)
        ->and($receipt->exists)->toBeTrue()
        ->and($receipt->confirmed_by_user_id)->toBe($clerk->id)
        ->and($clerk->hasPermissionTo(CapabilityCatalog::GUIDANCE_RESULTS_PREPARE))->toBeTrue()
        ->and($clerk->hasPermissionTo(CapabilityCatalog::GUIDANCE_RESULTS_RELEASE))->toBeFalse();
});

test('result sheet print actions reject an actor without either results capability', function (): void {
    $fixture = resultSheetPrintAuthorizationFixture($this);
    $unprivileged = User::factory()->create();

    expect(fn () => app(RequestResultSheetPrint::class)->handle($unprivileged, [$fixture['document']->id]))
        ->toThrow(RuntimeException::class, 'The result release or result prepare capability is required to print result sheets.');

    expect(fn () => app(MarkResultSheetsPrinted::class)->handle($unprivileged, [$fixture['document']->id], true))
        ->toThrow(RuntimeException::class, 'The result release or result prepare capability is required to manage printed status.');

    expect(fn () => app(ConfirmPhysicalPrintAction::class)->confirmPrint($fixture['document'], $unprivileged, 'denied-confirmation'))
        ->toThrow(RuntimeException::class, 'The result release or result prepare capability is required to manage physical print receipts.');
});

test('guidance clerk and support staff require explicit TA delegation to access result printing routes', function (): void {
    $this->withoutVite();
    $fixture = resultSheetPrintAuthorizationFixture($this);
    $gradingSession = $fixture['grading_session'];
    $delegator = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();

    foreach (['guidance.clerk@nexiam.test', 'guidance.support@nexiam.test'] as $email) {
        $actor = User::query()->where('email', $email)->firstOrFail();
        $staffSession = [
            'auth.surface' => 'staff',
            'auth.session_version' => (int) ($actor->staffProfile?->authenticationState?->session_version ?? 1),
        ];

        $this->actingAs($actor)->withSession($staffSession)->get(route('release.index'))->assertForbidden();
        $this->actingAs($actor)->withSession($staffSession)
            ->get(route('release.print.batches.index', $gradingSession))->assertForbidden();
        $actor = app(GrantTestAdministratorCapabilities::class)->handle($delegator, $actor);

        $this->actingAs($actor)
            ->withSession($staffSession)
            ->get(route('release.index'))
            ->assertOk();

        $this->actingAs($actor)
            ->withSession($staffSession)
            ->get(route('release.print.batches.index', $gradingSession))
            ->assertOk();
    }
});

test('mixed current and foreign-institution document requests fail atomically before creating print work', function (): void {
    Queue::fake();
    $fixture = resultSheetPrintAuthorizationFixture($this);
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $institution = Institution::query()->create([
        'code' => 'SYN-FOREIGN-PRINT', 'name' => 'Synthetic foreign print institution',
    ]);
    $cycle = AcademicCycle::query()->create([
        'institution_id' => $institution->id,
        'code' => 'SYN-FOREIGN-PRINT-CYCLE',
        'name' => 'Synthetic foreign print cycle',
        'opens_on' => now()->subMonth()->toDateString(),
        'closes_on' => now()->addMonth()->toDateString(),
        'is_active' => true,
    ]);
    $identity = ApplicantIdentity::query()->create([
        'institution_id' => $institution->id,
        'normalized_key' => 'synthetic-foreign-print',
        'first_name' => 'Synthetic', 'last_name' => 'Foreign print record',
        'birthdate' => '2001-01-01', 'sex' => 'unspecified',
        'email' => 'synthetic-foreign-print@example.test',
    ]);
    $attempt = AdmissionAttempt::query()->create([
        'applicant_identity_id' => $identity->id,
        'institution_id' => $institution->id,
        'academic_cycle_id' => $cycle->id,
        'reference_code' => 'SYN-FOREIGN-PRINT',
        'status' => AdmissionAttempt::STATUS_ACCEPTED,
        'accepted_at' => now(),
        'payload' => [],
        'version' => 1,
    ]);
    $foreignDocument = $fixture['document']->replicate();
    $foreignDocument->admission_attempt_id = $attempt->id;
    $foreignDocument->save();
    $attempt->forceFill(['current_result_document_id' => $foreignDocument->id])->save();

    $this->actingAs($guidance)->postJson(route('release.print.request'), [
        'document_ids' => [$fixture['document']->id, $foreignDocument->id],
    ])->assertForbidden();
    expect(PrintJob::query()->count())->toBe(0)
        ->and($fixture['attempt']->fresh()->current_result_document_id)->toBe($fixture['document']->id)
        ->and($attempt->fresh()->current_result_document_id)->toBe($foreignDocument->id);
});
