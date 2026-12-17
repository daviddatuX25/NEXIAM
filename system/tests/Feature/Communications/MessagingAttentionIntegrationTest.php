<?php

use App\Admission\Actions\OpenProgramGovernanceDiscussion;
use App\Admission\Actions\SendProgramGovernanceMessage;
use App\Admission\Queries\GovernanceMessagesQuery;
use App\Authorization\CapabilityCatalog;
use App\Communications\OfficeCoordination\Actions\MarkOfficeCoordinationRead;
use App\Communications\OfficeCoordination\Actions\SendOfficeCoordinationMessage;
use App\Communications\OfficeCoordination\Actions\StartOfficeCoordination;
use App\Communications\OfficeCoordination\Queries\OfficeCoordinationQuery;
use App\Models\Admission\ProgramGovernanceThread;
use App\Models\Auth\StaffAuthenticationState;
use App\Models\Communications\OfficeCoordinationConversation;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Program;
use App\Models\StaffProfile;
use App\Models\User;
use App\Notifications\NotificationBusinessValidity;
use App\Notifications\NotificationDelivery;
use App\Notifications\NotificationProjection;
use App\Support\Navigation\MessagingBadgeProvider;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/** @return array{User, Program, AcademicCycle} */
function messagingAttentionGovernanceFixture(): array
{
    seedE2Foundation();
    $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
    $program = Program::query()->create([
        'institution_id' => $institution->id,
        'department_id' => null,
        'code' => 'ATTENTION-'.fake()->unique()->numerify('####'),
        'name' => 'Messaging Attention Program',
        'is_active' => true,
    ]);
    $cycle = AcademicCycle::query()->create([
        'institution_id' => $institution->id,
        'code' => 'ATTENTION-CYCLE-'.fake()->unique()->numerify('####'),
        'name' => 'Messaging Attention Cycle',
        'school_year' => '2026-2027',
        'semester' => 'First',
        'opens_on' => now()->subMonth()->toDateString(),
        'closes_on' => now()->addMonths(6)->toDateString(),
        'is_active' => true,
    ]);
    $sender = User::factory()->create();
    StaffProfile::query()->create([
        'user_id' => $sender->id,
        'institution_id' => $institution->id,
        'office' => 'program',
        'department_id' => null,
        'program_codes' => [$program->code],
        'active_cycle_code' => $cycle->code,
        'status' => StaffProfile::STATUS_ACTIVE,
    ]);
    $sender->givePermissionTo([
        CapabilityCatalog::ADMISSION_GOVERNANCE_DISCUSSION_BENCHMARK_READ,
        CapabilityCatalog::ADMISSION_GOVERNANCE_DISCUSSION_BENCHMARK_SEND,
    ]);

    return [$sender, $program, $cycle];
}

/** @return array{AcademicCycle, User, User} */
function messagingAttentionCoordinationFixture(): array
{
    seedE2Foundation();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $actors = [
        'registrar' => User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail(),
        'guidance' => User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail(),
    ];
    foreach ($actors as $office => $actor) {
        StaffProfile::query()->where('user_id', $actor->getKey())->update([
            'office' => $office,
            'institution_id' => $cycle->institution_id,
            'active_cycle_code' => $cycle->code,
            'status' => StaffProfile::STATUS_ACTIVE,
            'deactivated_at' => null,
        ]);
        $actor->givePermissionTo(CapabilityCatalog::officeCoordinationCapabilities());
        $state = StaffAuthenticationState::query()->where('user_id', $actor->getKey())->firstOrFail();
        $state->forceFill([
            'activation_completed_at' => $state->activation_completed_at ?? now(),
            'password_set_at' => $state->password_set_at ?? now(),
            'must_change_password' => false,
            'mfa_required' => false,
        ])->save();
    }

    return [$cycle, $actors['registrar'], $actors['guidance']];
}

function messagingAttentionStartSession(TestCase $test, User $actor): void
{
    $test->actingAs($actor);
    $session = app('session')->driver();
    if (! $session->isStarted()) {
        $session->start();
    }
    $state = StaffAuthenticationState::query()->where('user_id', $actor->getKey())->firstOrFail();
    $session->put('auth.surface', 'staff');
    $session->put('auth.session_version', (int) $state->session_version);
    request()->setLaravelSession($session);
}

test('messaging badge includes actor-authorized governance unread beyond the visible page', function (): void {
    [$sender, $program, $cycle] = messagingAttentionGovernanceFixture();
    $reader = User::factory()->create();
    StaffProfile::query()->create([
        'user_id' => $reader->id,
        'institution_id' => $program->institution_id,
        'office' => 'program',
        'department_id' => null,
        'program_codes' => [$program->code],
        'active_cycle_code' => $cycle->code,
        'status' => StaffProfile::STATUS_ACTIVE,
    ]);
    $reader->givePermissionTo([
        CapabilityCatalog::ADMISSION_GOVERNANCE_DISCUSSION_BENCHMARK_READ,
        CapabilityCatalog::ADMISSION_GOVERNANCE_DISCUSSION_BENCHMARK_SEND,
    ]);

    $open = app(OpenProgramGovernanceDiscussion::class);
    $first = $open->handle($sender, $program, $cycle, ProgramGovernanceThread::TOPIC_BENCHMARK, 'First badge thread', 'badge-summary-first');
    $second = $open->handle($sender, $program, $cycle, ProgramGovernanceThread::TOPIC_BENCHMARK, 'Second badge thread', 'badge-summary-second');
    $send = app(SendProgramGovernanceMessage::class);
    $send->handle($first, $sender, $program, $cycle, 'First unread message', 'badge-unread-first');
    $send->handle($second, $sender, $program, $cycle, 'Unread beyond the first page', 'badge-unread-second');

    $this->actingAs($reader);
    $session = app('session')->driver();
    if (! $session->isStarted()) {
        $session->start();
    }
    request()->setLaravelSession($session);

    expect(app(GovernanceMessagesQuery::class)->list($reader, limit: 1)['rows'])->toHaveCount(1)
        ->and(app(GovernanceMessagesQuery::class)->unreadSummary($reader)['count'])->toBe(2)
        ->and(app(MessagingBadgeProvider::class)->forUser($reader)['groups']['governance'])->toBe(2);
});

test('office coordination notices are body-free, exclude sender, recheck recipients, and do not duplicate on replay', function (): void {
    [$cycle, $sender, $recipient] = messagingAttentionCoordinationFixture();
    $ineligible = User::factory()->create();
    StaffProfile::query()->create([
        'user_id' => $ineligible->id,
        'institution_id' => $cycle->institution_id,
        'office' => 'guidance',
        'department_id' => null,
        'program_codes' => [],
        'active_cycle_code' => $cycle->code,
        'status' => StaffProfile::STATUS_ACTIVE,
    ]);
    messagingAttentionStartSession($this, $sender);
    $action = app(StartOfficeCoordination::class);
    $input = [
        'subject' => 'Routine handoff',
        'body' => 'private message body must not enter the notice',
        'idempotency_key' => '0cd506b1-b1fc-4248-a064-a5ec23ec8011',
    ];
    $started = $action->handle($sender, $input);
    $initialDeliveryCount = NotificationDelivery::query()
        ->where('event_type', 'communications.office_coordination_message.v1')
        ->where('payload->conversation_id', (string) $started['conversation']->getKey())
        ->count();
    $replay = $action->handle($sender, $input);

    $deliveries = NotificationDelivery::query()
        ->where('event_type', 'communications.office_coordination_message.v1')
        ->where('payload->conversation_id', (string) $started['conversation']->getKey())
        ->get();
    $notice = $deliveries->firstWhere('recipient_id', $recipient->getKey());

    expect($replay['replayed'])->toBeTrue()
        ->and($deliveries)->toHaveCount($initialDeliveryCount)
        ->and($deliveries->pluck('recipient_id'))->not->toContain($sender->getKey(), $ineligible->getKey())
        ->and($notice)->not->toBeNull()
        ->and($notice->recipient_id)->toBe($recipient->getKey())
        ->and($notice->payload)->not->toHaveKey('message_body')
        ->and(json_encode($notice->payload, JSON_THROW_ON_ERROR))->not->toContain('private message body must not enter the notice')
        ->and(app(NotificationBusinessValidity::class)->isCurrent($notice))->toBeTrue();

    messagingAttentionStartSession($this, $recipient);
    expect(app(MessagingBadgeProvider::class)->forUser($recipient)['groups']['coordination'])->toBe(1)
        ->and(collect(app(NotificationProjection::class)->list($recipient))->firstWhere('id', $notice->id))->not->toBeNull();

    $recipient->revokePermissionTo(CapabilityCatalog::OFFICE_COORDINATION_VIEW);
    $recipient->staffProfile->update(['status' => StaffProfile::STATUS_INACTIVE]);
    expect(app(NotificationBusinessValidity::class)->isCurrent($notice->fresh()))->toBeFalse()
        ->and(collect(app(NotificationProjection::class)->list($recipient))->firstWhere('id', $notice->id))->toBeNull();
});

test('Guidance replies notify the Registrar group and open the same persisted coordination conversation', function (): void {
    [, $registrar, $guidance] = messagingAttentionCoordinationFixture();
    messagingAttentionStartSession($this, $registrar);
    $started = app(StartOfficeCoordination::class)->handle($registrar, [
        'subject' => 'Two-office handoff', 'body' => 'Registrar initial message',
        'idempotency_key' => '0cd506b1-b1fc-4248-a064-a5ec23ec8012',
    ]);
    $id = (string) $started['conversation']->getKey();
    messagingAttentionStartSession($this, $guidance);
    $sent = app(SendOfficeCoordinationMessage::class)->handle($guidance, $id, [
        'body' => 'Guidance operational reply',
        'idempotency_key' => '0cd506b1-b1fc-4248-a064-a5ec23ec8013',
    ]);
    $deliveries = NotificationDelivery::query()
        ->where('event_type', 'communications.office_coordination_message.v1')
        ->where('payload->message_id', (string) $sent['message']->getKey())->get();
    expect($deliveries->pluck('recipient_id'))->toContain($registrar->id)
        ->not->toContain($guidance->id);
    $notice = $deliveries->firstWhere('recipient_id', $registrar->id);
    expect(app(NotificationBusinessValidity::class)->isCurrent($notice))->toBeTrue();

    messagingAttentionStartSession($this, $registrar);
    $projected = collect(app(NotificationProjection::class)->list($registrar))->firstWhere('id', $notice->id);
    $this->get($projected['action_url'])->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->where('group', 'coordination')
        ->where('selected_coordination.conversation.id', $id)
        ->where('selected_coordination.messages.1.body', 'Guidance operational reply'));
    expect(OfficeCoordinationConversation::query()->count())->toBe(1);
});

test('coordination watermark changes when a read and new message leave the unread count unchanged', function (): void {
    [, $registrar, $guidance] = messagingAttentionCoordinationFixture();
    messagingAttentionStartSession($this, $registrar);
    $started = app(StartOfficeCoordination::class)->handle($registrar, [
        'subject' => 'Observed read boundary', 'body' => 'First unread message',
        'idempotency_key' => '0cd506b1-b1fc-4248-a064-a5ec23ec8014',
    ]);
    $id = (string) $started['conversation']->getKey();
    $query = app(OfficeCoordinationQuery::class);
    messagingAttentionStartSession($this, $guidance);
    $before = app(MessagingBadgeProvider::class)->forUser($guidance);
    $snapshot = $query->snapshot($guidance, $id);
    app(MarkOfficeCoordinationRead::class)->handle($guidance, $id, $snapshot['observed_sequence'], $snapshot['observation_token']);
    messagingAttentionStartSession($this, $registrar);
    app(SendOfficeCoordinationMessage::class)->handle($registrar, $id, [
        'body' => 'Next unread message',
        'idempotency_key' => '0cd506b1-b1fc-4248-a064-a5ec23ec8015',
    ]);
    messagingAttentionStartSession($this, $guidance);
    $after = app(MessagingBadgeProvider::class)->forUser($guidance);
    expect($before['groups']['coordination'])->toBe(1)
        ->and($after['groups']['coordination'])->toBe(1)
        ->and($after['watermark_signature'])->not->toBe($before['watermark_signature']);
});

test('Messages rejects mixed conversation selectors instead of opening a different collection', function (): void {
    [, $registrar] = messagingAttentionCoordinationFixture();
    messagingAttentionStartSession($this, $registrar);
    $started = app(StartOfficeCoordination::class)->handle($registrar, [
        'subject' => 'Typed conversation selection', 'body' => 'Keep each conversation protocol separate.',
        'idempotency_key' => '0cd506b1-b1fc-4248-a064-a5ec23ec8016',
    ]);
    $id = (string) $started['conversation']->getKey();
    $this->get(route('communications.messages.index', ['group' => 'coordination', 'conversation_id' => $id]))
        ->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->where('selected_coordination.conversation.id', $id));
    foreach ([
        ['group' => 'offices', 'conversation_id' => $id],
        ['group' => 'coordination', 'conversation_id' => $id, 'inquiry_id' => '1'],
        ['group' => 'offices', 'governance_id' => 'governance:1'],
    ] as $selection) {
        $this->get(route('communications.messages.index', $selection))->assertNotFound();
    }
    expect(OfficeCoordinationConversation::query()->count())->toBe(1);
});
