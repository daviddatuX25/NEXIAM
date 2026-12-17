<?php

use App\Admission\Actions\CreateApplicantOfficeInquiry;
use App\Authorization\CapabilityCatalog;
use App\Communications\OfficeCoordination\Actions\MarkOfficeCoordinationRead;
use App\Communications\OfficeCoordination\Actions\ReopenOfficeCoordination;
use App\Communications\OfficeCoordination\Actions\ResolveOfficeCoordination;
use App\Communications\OfficeCoordination\Actions\SendOfficeCoordinationMessage;
use App\Communications\OfficeCoordination\Actions\StartOfficeCoordination;
use App\Communications\OfficeCoordination\Exceptions\OfficeCoordinationConflict;
use App\Communications\OfficeCoordination\Queries\OfficeCoordinationQuery;
use App\Models\Admission\ApplicantOfficeInquiry;
use App\Models\Auth\StaffAuthenticationState;
use App\Models\Communications\OfficeCoordinationConversation;
use App\Models\Communications\OfficeCoordinationMessage;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\AuditEvent;
use App\Models\StaffProfile;
use App\Models\User;
use App\Testing\PracticeFixtureSet;
use App\Testing\PracticeWorkspace;
use Database\Seeders\ApplicantOfficeInquiryDemoSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\TestCase;

require_once __DIR__.'/../../Support/CaseMessagingHelpers.php';

/**
 * @return array{cycle: AcademicCycle, registrar: User, guidance: User}
 */
function officeCoordinationStaffFixtureForTest(): array
{
    seedE2Foundation();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $actors = [
        'registrar' => User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail(),
        'guidance' => User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail(),
    ];

    foreach ($actors as $office => $actor) {
        $profile = StaffProfile::query()->where('user_id', $actor->getKey())->firstOrFail();
        $profile->forceFill([
            'office' => $office,
            'institution_id' => $cycle->institution_id,
            'active_cycle_code' => $cycle->code,
            'status' => StaffProfile::STATUS_ACTIVE,
            'deactivated_at' => null,
        ])->save();
        $actor->givePermissionTo(CapabilityCatalog::officeCoordinationCapabilities());

        $state = StaffAuthenticationState::query()->where('user_id', $actor->getKey())->firstOrFail();
        $state->forceFill([
            'activation_completed_at' => $state->activation_completed_at ?? now(),
            'password_set_at' => $state->password_set_at ?? now(),
            'must_change_password' => false,
            'mfa_required' => false,
        ])->save();
    }

    return ['cycle' => $cycle, ...$actors];
}

function startOfficeCoordinationSessionForTest(
    TestCase $test,
    User $actor,
    ?PracticeFixtureSet $practiceSet = null,
): void {
    actingAsAdmissionSupportStaff($test, $actor);
    $session = app('session')->driver();

    if (! $session->isStarted()) {
        $session->start();
    }

    $state = StaffAuthenticationState::query()->where('user_id', $actor->getKey())->firstOrFail();
    $session->put('auth.surface', 'staff');
    $session->put('auth.session_version', (int) $state->session_version);

    if ($practiceSet !== null) {
        $session->put('practice_fixture_set_id', (string) $practiceSet->getKey());
        $session->put('practice_fixture_set_actor_id', (int) $actor->getKey());
    }

    request()->setLaravelSession($session);
}

/** @param array{cycle:AcademicCycle,registrar:User,guidance:User} $fixture */
function makeOfficeCoordinationPracticeFixtureSetForTest(
    array $fixture,
    string $label,
): PracticeFixtureSet {
    return PracticeFixtureSet::query()->create([
        'label' => $label,
        'institution_id' => $fixture['cycle']->institution_id,
        'academic_cycle_id' => $fixture['cycle']->getKey(),
        'scenario' => 'student',
        'purpose' => 'demo',
        'created_by_user_id' => $fixture['guidance']->getKey(),
        'actor_bindings' => [
            'registrar' => $fixture['registrar']->getKey(),
            'guidance' => $fixture['guidance']->getKey(),
        ],
        'material_snapshot' => [],
        'credentials' => [],
    ]);
}

test('Registrar and Guidance exchange attributed idempotent messages, observe only shown messages, and explicitly resolve and reopen', function (): void {
    $fixture = officeCoordinationStaffFixtureForTest();
    $registrar = $fixture['registrar'];
    $guidance = $fixture['guidance'];
    $conversationInput = [
        'subject' => 'Academic scheduling handoff',
        'body' => 'Please review the confirmed applicant schedule.',
        'idempotency_key' => (string) Str::uuid(),
    ];

    startOfficeCoordinationSessionForTest($this, $registrar);
    $startAuditCount = AuditEvent::query()->where('event_type', 'office_coordination.started')->count();
    $created = app(StartOfficeCoordination::class)->handle($registrar, $conversationInput);
    $conversationId = (string) $created['conversation']->getKey();
    $startReplay = app(StartOfficeCoordination::class)->handle($registrar, $conversationInput);

    expect($created['replayed'])->toBeFalse()
        ->and($startReplay['replayed'])->toBeTrue()
        ->and($startReplay['conversation']->getKey())->toBe($created['conversation']->getKey())
        ->and($startReplay['message']->getKey())->toBe($created['message']->getKey())
        ->and(OfficeCoordinationMessage::query()->where('conversation_id', $conversationId)->count())->toBe(1)
        ->and($created['message']->sender_user_id)->toBe($registrar->getKey())
        ->and($created['message']->sender_name)->toBe($registrar->name)
        ->and($created['message']->sender_office)->toBe('registrar');
    expect(AuditEvent::query()->where('event_type', 'office_coordination.started')->count())
        ->toBe($startAuditCount + 1);

    expect(DB::table('office_coordination_messages')->where('id', $created['message']->getKey())->value('body'))
        ->not->toBe($conversationInput['body']);
    expect(fn () => app(StartOfficeCoordination::class)->handle($registrar, [
        ...$conversationInput,
        'body' => 'Changed payload with the original operation identity.',
    ]))->toThrow(OfficeCoordinationConflict::class);

    $listed = app(OfficeCoordinationQuery::class)->list($registrar, [
        'status' => 'open',
        'search' => 'handoff',
    ])->items();
    expect($listed)->toHaveCount(1)
        ->and($listed[0]['id'])->toBe($conversationId)
        ->and($listed[0]['unread_count'])->toBe(0)
        ->and(array_key_exists('creator_user_id', $listed[0]))->toBeFalse();

    startOfficeCoordinationSessionForTest($this, $registrar);
    $messageAuditCount = AuditEvent::query()->where('event_type', 'office_coordination.message_sent')->count();
    $registrarSendKey = (string) Str::uuid();
    $registrarReply = app(SendOfficeCoordinationMessage::class)->handle($registrar, $conversationId, [
        'body' => 'The registrar update has arrived.',
        'idempotency_key' => $registrarSendKey,
    ]);
    $registrarReplay = app(SendOfficeCoordinationMessage::class)->handle($registrar, $conversationId, [
        'body' => 'The registrar update has arrived.',
        'idempotency_key' => $registrarSendKey,
    ]);

    expect($registrarReply['message']->sequence)->toBe(2)
        ->and($registrarReply['message']->sender_office)->toBe('registrar')
        ->and($registrarReplay['replayed'])->toBeTrue()
        ->and($registrarReplay['message']->getKey())->toBe($registrarReply['message']->getKey());
    expect(AuditEvent::query()->where('event_type', 'office_coordination.message_sent')->count())
        ->toBe($messageAuditCount + 1);
    expect(fn () => app(SendOfficeCoordinationMessage::class)->handle($registrar, $conversationId, [
        'body' => 'Changed body must conflict.',
        'idempotency_key' => $registrarSendKey,
    ]))->toThrow(OfficeCoordinationConflict::class);

    startOfficeCoordinationSessionForTest($this, $guidance);
    $observedPage = app(OfficeCoordinationQuery::class)->snapshot(
        $guidance,
        $conversationId,
        beforeSequence: '2',
    );
    expect($observedPage['observed_sequence'])->toBe('1')
        ->and($observedPage['messages'])->toHaveCount(1)
        ->and($observedPage['pagination']['has_newer'])->toBeTrue();

    $read = app(MarkOfficeCoordinationRead::class)->handle(
        $guidance,
        $conversationId,
        $observedPage['observed_sequence'],
        $observedPage['observation_token'],
    );
    expect($read)->toMatchArray(['own_read_sequence' => '1', 'unread_count' => 1]);
    expect(fn () => app(MarkOfficeCoordinationRead::class)->handle(
        $guidance,
        $conversationId,
        '2',
        $observedPage['observation_token'],
    ))->toThrow(ValidationException::class);

    $guidanceSendKey = (string) Str::uuid();
    $guidanceReply = app(SendOfficeCoordinationMessage::class)->handle($guidance, $conversationId, [
        'body' => 'Guidance confirmed the current schedule.',
        'idempotency_key' => $guidanceSendKey,
    ]);
    $guidanceReplay = app(SendOfficeCoordinationMessage::class)->handle($guidance, $conversationId, [
        'body' => 'Guidance confirmed the current schedule.',
        'idempotency_key' => $guidanceSendKey,
    ]);

    expect($guidanceReply['message']->sequence)->toBe(3)
        ->and($guidanceReply['message']->sender_name)->toBe($guidance->name)
        ->and($guidanceReply['message']->sender_office)->toBe('guidance')
        ->and($guidanceReplay['replayed'])->toBeTrue()
        ->and($guidanceReplay['message']->getKey())->toBe($guidanceReply['message']->getKey());
    expect(fn () => app(SendOfficeCoordinationMessage::class)->handle($guidance, $conversationId, [
        'body' => 'A changed body is never treated as a replay.',
        'idempotency_key' => $guidanceSendKey,
    ]))->toThrow(OfficeCoordinationConflict::class);

    $version = (int) OfficeCoordinationConversation::query()->whereKey($conversationId)->value('version');
    expect($version)->toBe(3);
    expect(fn () => app(ResolveOfficeCoordination::class)->handle($guidance, $conversationId, [
        'expected_version' => 2,
        'idempotency_key' => (string) Str::uuid(),
    ]))->toThrow(OfficeCoordinationConflict::class);

    $resolveAuditCount = AuditEvent::query()->where('event_type', 'office_coordination.resolved')->count();
    $resolveKey = (string) Str::uuid();
    $resolved = app(ResolveOfficeCoordination::class)->handle($guidance, $conversationId, [
        'expected_version' => 3,
        'idempotency_key' => $resolveKey,
    ]);
    $resolveReplay = app(ResolveOfficeCoordination::class)->handle($guidance, $conversationId, [
        'expected_version' => 3,
        'idempotency_key' => $resolveKey,
    ]);

    expect($resolved)->toMatchArray([
        'conversation_id' => $conversationId,
        'status' => OfficeCoordinationConversation::STATUS_RESOLVED,
        'version' => 4,
        'replayed' => false,
    ])->and($resolveReplay['replayed'])->toBeTrue();
    expect(AuditEvent::query()->where('event_type', 'office_coordination.resolved')->count())
        ->toBe($resolveAuditCount + 1);
    expect(fn () => app(SendOfficeCoordinationMessage::class)->handle($guidance, $conversationId, [
        'body' => 'Resolved topics require explicit reopening.',
        'idempotency_key' => (string) Str::uuid(),
    ]))->toThrow(OfficeCoordinationConflict::class);

    startOfficeCoordinationSessionForTest($this, $registrar);
    $reopened = app(ReopenOfficeCoordination::class)->handle($registrar, $conversationId, [
        'expected_version' => 4,
        'idempotency_key' => (string) Str::uuid(),
    ]);
    expect($reopened)->toMatchArray([
        'conversation_id' => $conversationId,
        'status' => OfficeCoordinationConversation::STATUS_OPEN,
        'version' => 5,
        'replayed' => false,
    ]);

    $continued = app(SendOfficeCoordinationMessage::class)->handle($registrar, $conversationId, [
        'body' => 'The topic continues after explicit reopening.',
        'idempotency_key' => (string) Str::uuid(),
    ]);
    $messages = OfficeCoordinationMessage::query()
        ->where('conversation_id', $conversationId)
        ->orderBy('sequence')
        ->get();

    expect($continued['message']->sequence)->toBe(4)
        ->and($messages->pluck('sequence')->all())->toBe([1, 2, 3, 4])
        ->and($messages->last()->sender_office)->toBe('registrar')
        ->and($messages->last()->sender_name)->toBe($registrar->name);
});

test('coordination requires each explicit capability and denies revoked or replaced staff scope', function (): void {
    $fixture = officeCoordinationStaffFixtureForTest();
    $registrar = $fixture['registrar'];
    $guidance = $fixture['guidance'];
    $guidance->syncRoles([]);

    startOfficeCoordinationSessionForTest($this, $registrar);
    $created = app(StartOfficeCoordination::class)->handle($registrar, [
        'subject' => 'Permission boundary',
        'body' => 'No existing inquiry or case grant provides this audience.',
        'idempotency_key' => (string) Str::uuid(),
    ]);
    $conversationId = (string) $created['conversation']->getKey();

    startOfficeCoordinationSessionForTest($this, $guidance);
    expect(app(OfficeCoordinationQuery::class)->snapshot($guidance, $conversationId)['messages'])->toHaveCount(1);
    $guidance->revokePermissionTo(CapabilityCatalog::OFFICE_COORDINATION_VIEW);
    startOfficeCoordinationSessionForTest($this, $guidance);
    expect(fn () => app(OfficeCoordinationQuery::class)->list($guidance))
        ->toThrow(AuthorizationException::class);

    $guidance->givePermissionTo(CapabilityCatalog::OFFICE_COORDINATION_VIEW);
    $guidance->revokePermissionTo(CapabilityCatalog::OFFICE_COORDINATION_SEND);
    startOfficeCoordinationSessionForTest($this, $guidance);
    expect(fn () => app(SendOfficeCoordinationMessage::class)->handle($guidance, $conversationId, [
        'body' => 'A view grant is not a send grant.',
        'idempotency_key' => (string) Str::uuid(),
    ]))->toThrow(AuthorizationException::class);

    $guidance->givePermissionTo(CapabilityCatalog::OFFICE_COORDINATION_SEND);
    startOfficeCoordinationSessionForTest($this, $guidance);
    $snapshot = app(OfficeCoordinationQuery::class)->snapshot($guidance, $conversationId);
    $state = StaffAuthenticationState::query()->where('user_id', $guidance->getKey())->firstOrFail();
    $state->forceFill(['session_version' => (int) $state->session_version + 1])->save();

    expect(fn () => app(OfficeCoordinationQuery::class)->snapshot($guidance, $conversationId))
        ->toThrow(AuthorizationException::class);

    app('session')->driver()->regenerate();
    startOfficeCoordinationSessionForTest($this, $guidance);
    expect(fn () => app(MarkOfficeCoordinationRead::class)->handle(
        $guidance,
        $conversationId,
        $snapshot['observed_sequence'],
        $snapshot['observation_token'],
    ))->toThrow(ValidationException::class);

    $guidance->staffProfile()->firstOrFail()->forceFill(['office' => 'program'])->save();
    startOfficeCoordinationSessionForTest($this, $guidance);
    expect(fn () => app(OfficeCoordinationQuery::class)->snapshot($guidance, $conversationId))
        ->toThrow(AuthorizationException::class);

    $outsider = User::factory()->create();
    $this->actingAs($outsider);
    expect(fn () => app(OfficeCoordinationQuery::class)->list($outsider))
        ->toThrow(AuthorizationException::class);
});

test('historical topics remain readable but read-only under current same-office membership', function (): void {
    $fixture = officeCoordinationStaffFixtureForTest();
    $registrar = $fixture['registrar'];
    $cycle = $fixture['cycle'];

    startOfficeCoordinationSessionForTest($this, $registrar);
    $created = app(StartOfficeCoordination::class)->handle($registrar, [
        'subject' => 'Retained cycle handoff',
        'body' => 'This record remains available after cycle rollover.',
        'idempotency_key' => (string) Str::uuid(),
    ]);
    $conversationId = (string) $created['conversation']->getKey();
    $cycle->forceFill(['is_active' => false])->save();
    $nextCycle = AcademicCycle::query()->create([
        'institution_id' => $cycle->institution_id,
        'code' => 'COORD-NEXT-'.strtoupper(Str::random(8)),
        'name' => 'Office coordination next cycle',
        'opens_on' => now()->toDateString(),
        'closes_on' => now()->addYear()->toDateString(),
        'is_active' => true,
    ]);
    foreach ([$registrar, $fixture['guidance']] as $actor) {
        $actor->staffProfile()->firstOrFail()->forceFill(['active_cycle_code' => $nextCycle->code])->save();
    }

    startOfficeCoordinationSessionForTest($this, $registrar);
    $history = app(OfficeCoordinationQuery::class)->snapshot($registrar, $conversationId);
    expect($history['conversation']['academic_cycle_id'])->toBe((int) $cycle->getKey())
        ->and($history['messages'][0]['body'])->toBe('This record remains available after cycle rollover.')
        ->and(OfficeCoordinationConversation::query()->whereKey($conversationId)->exists())->toBeTrue();

    expect(fn () => app(SendOfficeCoordinationMessage::class)->handle($registrar, $conversationId, [
        'body' => 'Historical conversations cannot be changed.',
        'idempotency_key' => (string) Str::uuid(),
    ]))->toThrow(OfficeCoordinationConflict::class);
});

test('applicant references remain independently authorized and practice topics stay in their selected set', function (): void {
    $fixture = officeCoordinationStaffFixtureForTest();
    [$attempt, , $guidance, $registrar] = buildMessagingReadyAttempt(
        $this,
        'office-coordination-context-'.Str::uuid().'@example.test',
    );
    $registrar->givePermissionTo(CapabilityCatalog::officeCoordinationCapabilities());
    $guidance->givePermissionTo(CapabilityCatalog::officeCoordinationCapabilities());

    startOfficeCoordinationSessionForTest($this, $registrar);
    $linked = app(StartOfficeCoordination::class)->handle($registrar, [
        'subject' => 'Applicant schedule handoff',
        'body' => 'Please check the linked record using your own office authority.',
        'context_type' => 'admission_attempt',
        'context_id' => $attempt->getKey(),
        'idempotency_key' => (string) Str::uuid(),
    ]);
    $linkedId = (string) $linked['conversation']->getKey();
    $registrarSnapshot = app(OfficeCoordinationQuery::class)->snapshot($registrar, $linkedId);
    expect($registrarSnapshot['conversation']['context'])->toMatchArray([
        'type' => 'admission_attempt',
        'id' => (string) $attempt->getKey(),
    ]);

    $guidance->syncRoles([]);
    $guidance->syncPermissions(CapabilityCatalog::officeCoordinationCapabilities());

    startOfficeCoordinationSessionForTest($this, $guidance);
    $guidanceSnapshot = app(OfficeCoordinationQuery::class)->snapshot($guidance, $linkedId);
    expect($guidanceSnapshot['conversation']['context'])->toBeNull();
    expect(fn () => app(StartOfficeCoordination::class)->handle($guidance, [
        'subject' => 'Unviewable context',
        'body' => 'The coordination membership does not grant applicant access.',
        'context_type' => 'admission_attempt',
        'context_id' => $attempt->getKey(),
        'idempotency_key' => (string) Str::uuid(),
    ]))->toThrow(ValidationException::class);

    $workspace = app(PracticeWorkspace::class);
    $practiceSet = makeOfficeCoordinationPracticeFixtureSetForTest($fixture, 'Office coordination practice A');
    $secondPracticeSet = makeOfficeCoordinationPracticeFixtureSetForTest($fixture, 'Office coordination practice B');
    $practiceConversationId = null;

    $workspace->run($practiceSet, function () use ($registrar, $guidance, $practiceSet, &$practiceConversationId): void {
        startOfficeCoordinationSessionForTest($this, $registrar, $practiceSet);
        $practice = app(StartOfficeCoordination::class)->handle($registrar, [
            'subject' => 'Practice-only coordination',
            'body' => 'This topic belongs only to the selected practice set.',
            'idempotency_key' => (string) Str::uuid(),
        ]);
        $practiceConversationId = (string) $practice['conversation']->getKey();
        expect($practice['conversation']->practice_fixture_set_id)->toBe($practiceSet->getKey());

        startOfficeCoordinationSessionForTest($this, $guidance, $practiceSet);
        expect(app(OfficeCoordinationQuery::class)->snapshot($guidance, $practiceConversationId)['messages'])
            ->toHaveCount(1);

        $message = OfficeCoordinationMessage::query()
            ->where('conversation_id', $practiceConversationId)
            ->firstOrFail();
        expect(fn () => $message->forceFill(['body' => 'Edited'])->save())->toThrow(LogicException::class);
    });

    startOfficeCoordinationSessionForTest($this, $guidance);
    expect(fn () => app(OfficeCoordinationQuery::class)->snapshot($guidance, $practiceConversationId))
        ->toThrow(ModelNotFoundException::class);

    $workspace->run($secondPracticeSet, function () use ($registrar, $secondPracticeSet, $practiceConversationId): void {
        startOfficeCoordinationSessionForTest($this, $registrar, $secondPracticeSet);
        expect(fn () => app(OfficeCoordinationQuery::class)->snapshot($registrar, $practiceConversationId))
            ->toThrow(ModelNotFoundException::class);
    });
});
test('pre-application inquiry links require source-office read access and never copy the inquiry transcript', function (): void {
    seedE2Foundation();
    (new ApplicantOfficeInquiryDemoSeeder)->run();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $registrar = User::query()->where('email', ApplicantOfficeInquiryDemoSeeder::REGISTRAR_EMAIL)->firstOrFail();
    $guidance = User::query()->where('email', ApplicantOfficeInquiryDemoSeeder::GUIDANCE_EMAIL)->firstOrFail();

    foreach (['registrar' => $registrar, 'guidance' => $guidance] as $office => $actor) {
        $actor->staffProfile()->firstOrFail()->forceFill([
            'office' => $office,
            'institution_id' => $cycle->institution_id,
            'active_cycle_code' => $cycle->code,
            'status' => StaffProfile::STATUS_ACTIVE,
            'deactivated_at' => null,
        ])->save();
        $actor->givePermissionTo(CapabilityCatalog::officeCoordinationCapabilities());
        $state = StaffAuthenticationState::query()->where('user_id', $actor->getKey())->firstOrFail();
        $state->forceFill([
            'activation_completed_at' => $state->activation_completed_at ?? now(),
            'password_set_at' => $state->password_set_at ?? now(),
            'must_change_password' => false,
            'mfa_required' => false,
        ])->save();
    }

    $originalBody = 'An applicant asks about a sensitive requirement detail that must not be forwarded.';
    $inquiryReceipt = CreateApplicantOfficeInquiry::handlePreApplication(
        hash('sha256', (string) Str::uuid()),
        'registrar',
        'Private original inquiry subject',
        $originalBody,
        (string) Str::uuid(),
    );
    $inquiry = ApplicantOfficeInquiry::query()->findOrFail($inquiryReceipt['inquiry_id']);
    expect($inquiry->admission_attempt_id)->toBeNull();

    startOfficeCoordinationSessionForTest($this, $registrar);
    $safeSummary = 'Reviewed summary: the applicant needs the Registrar to clarify the next document step.';
    $created = app(StartOfficeCoordination::class)->handle($registrar, [
        'subject' => 'Reviewed document handoff',
        'body' => $safeSummary,
        'context_type' => 'office_inquiry',
        'context_id' => (int) $inquiry->getKey(),
        'idempotency_key' => (string) Str::uuid(),
    ]);
    $conversationId = (string) $created['conversation']->getKey();

    expect($created['conversation']->admission_attempt_id)->toBeNull()
        ->and($created['conversation']->applicant_office_inquiry_id)->toBe($inquiry->getKey())
        ->and($created['message']->body)->toBe($safeSummary)
        ->and($created['message']->body)->not->toContain($originalBody);

    $sourceSnapshot = app(OfficeCoordinationQuery::class)->snapshot($registrar, $conversationId);
    expect($sourceSnapshot['conversation']['context'])->toMatchArray([
        'type' => 'office_inquiry',
        'id' => (string) $inquiry->getKey(),
    ]);

    startOfficeCoordinationSessionForTest($this, $guidance);
    $recipientSnapshot = app(OfficeCoordinationQuery::class)->snapshot($guidance, $conversationId);
    expect($recipientSnapshot['conversation']['context'])->toBeNull()
        ->and($recipientSnapshot['messages'][0]['body'])->toBe($safeSummary)
        ->and($recipientSnapshot['messages'][0]['body'])->not->toContain($originalBody);
    expect(fn () => app(StartOfficeCoordination::class)->handle($guidance, [
        'subject' => 'Attempted cross-office inquiry link',
        'body' => 'Only an explicitly reviewed summary may be sent.',
        'context_type' => 'office_inquiry',
        'context_id' => (int) $inquiry->getKey(),
        'idempotency_key' => (string) Str::uuid(),
    ]))->toThrow(ValidationException::class);
});

test('merged inbox orders and keysets authorized domains by activity without losing equal-time rows', function (): void {
    $this->freezeTime();
    $fixture = officeCoordinationStaffFixtureForTest();
    $this->seed(ApplicantOfficeInquiryDemoSeeder::class);
    $actor = $fixture['registrar'];
    startOfficeCoordinationSessionForTest($this, $actor);
    $created = app(StartOfficeCoordination::class)->handle($actor, [
        'subject' => 'Inbox regression coordination',
        'body' => 'Private office preview',
        'idempotency_key' => (string) Str::uuid(),
    ]);
    $inquiry = ApplicantOfficeInquiry::query()->where('office', 'registrar')->firstOrFail();
    $inquiry->update(['subject' => 'Inbox regression applicant']);
    $groups = ['offices' => true, 'coordination' => true, 'case_threads' => false, 'governance' => false];
    $query = app(\App\Admission\Queries\MessagesInboxQuery::class);
    $first = $query->page($actor, $groups, ['search' => 'Inbox regression'], 1);
    $second = $query->page($actor, $groups, ['search' => 'Inbox regression', 'inbox_cursor' => $first['next_cursor']], 1);
    expect(array_column($first['rows'], 'typed_id'))->toBe(['offices:'.$inquiry->id])
        ->and(array_column($second['rows'], 'typed_id'))->toBe(['coordination:'.$created['conversation']->id])
        ->and($second['next_cursor'])->toBeNull()
        ->and($first['rows'][0]['audience'])->toBe('With applicant')
        ->and($second['rows'][0]['audience'])->toBe('Staff only')
        ->and($second['rows'][0]['preview'])->toBe('Private office preview');
    expect(fn () => $query->page($actor, $groups, ['filter' => 'unread', 'search' => 'Inbox regression', 'inbox_cursor' => $first['next_cursor']], 1))
        ->toThrow(ValidationException::class);
});

test('merged inbox search and unread never include the other office inquiry or self-authored coordination', function (): void {
    $fixture = officeCoordinationStaffFixtureForTest();
    $this->seed(ApplicantOfficeInquiryDemoSeeder::class);
    $actor = $fixture['registrar'];
    startOfficeCoordinationSessionForTest($this, $actor);
    app(StartOfficeCoordination::class)->handle($actor, [
        'subject' => 'Self authored coordination',
        'body' => 'Not unread for its author',
        'idempotency_key' => (string) Str::uuid(),
    ]);
    $groups = ['offices' => true, 'coordination' => true, 'case_threads' => false, 'governance' => false];
    $query = app(\App\Admission\Queries\MessagesInboxQuery::class);
    expect($query->page($actor, $groups, ['filter' => 'unread', 'search' => 'Self authored'])['rows'])->toBe([])
        ->and($query->page($actor, $groups, ['search' => 'Synthetic examination guidance'])['rows'])->toBe([]);
    $unread = $query->page($actor, $groups, ['filter' => 'unread', 'search' => 'Synthetic application requirements']);
    expect(array_column($unread['rows'], 'audience'))->toBe(['With applicant'])
        ->and($unread['rows'][0]['unread_count'])->toBe(1);
    $inquiry = ApplicantOfficeInquiry::query()->where('subject', 'Synthetic application requirements question')->firstOrFail();
    $inquiry->attempt()->update(['status' => \App\Models\Admission\AdmissionAttempt::STATUS_DISMISSED]);
    $hidden = $query->page($actor, $groups, ['filter' => 'unread', 'search' => 'Synthetic application requirements']);
    expect($hidden['rows'])->toBe([])->and($hidden['next_cursor'])->toBeNull();
});
