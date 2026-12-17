<?php

use App\Admission\Actions\ManageRegistrarQuotaGovernanceGrant;
use App\Admission\Actions\MarkProgramGovernanceDiscussionRead;
use App\Admission\Actions\OpenProgramGovernanceDiscussion;
use App\Admission\Actions\SendProgramGovernanceMessage;
use App\Admission\Queries\GovernanceMessagesQuery;
use App\Admission\Queries\ProgramGovernanceDiscussionQuery;
use App\Authorization\CapabilityCatalog;
use App\Models\Admission\ProgramGovernanceThread;
use App\Models\Auth\StaffAuthenticationState;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Program;
use App\Models\StaffProfile;
use App\Models\User;
use App\Setup\Actions\UpsertProgramQuota;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;

function governanceMessagesQueryFixture(): array
{
    seedE2Foundation();

    $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
    $program = Program::query()->create([
        'institution_id' => $institution->id,
        'department_id' => null,
        'code' => 'GOV-MSG-'.fake()->unique()->numerify('####'),
        'name' => 'Governance Messages Program',
        'is_admission_offered' => true,
        'is_active' => true,
    ]);
    $outsideProgram = Program::query()->create([
        'institution_id' => $institution->id,
        'department_id' => null,
        'code' => 'GOV-OUT-'.fake()->unique()->numerify('####'),
        'name' => 'Outside Audience Program',
        'is_active' => true,
    ]);
    $cycle = AcademicCycle::query()->create([
        'institution_id' => $institution->id,
        'code' => 'GOV-MSG-CYCLE-'.fake()->unique()->numerify('####'),
        'name' => 'Governance Messages Cycle',
        'school_year' => '2026-2027',
        'semester' => 'First',
        'opens_on' => now()->subMonth()->toDateString(),
        'closes_on' => now()->addMonths(6)->toDateString(),
        'is_active' => true,
    ]);
    $actor = User::factory()->create();
    StaffProfile::query()->create([
        'user_id' => $actor->id,
        'institution_id' => $institution->id,
        'office' => 'program',
        'department_id' => null,
        'program_codes' => [$program->code],
        'active_cycle_code' => $cycle->code,
        'status' => StaffProfile::STATUS_ACTIVE,
    ]);
    $actor->givePermissionTo([
        CapabilityCatalog::ADMISSION_GOVERNANCE_DISCUSSION_BENCHMARK_READ,
        CapabilityCatalog::ADMISSION_GOVERNANCE_DISCUSSION_BENCHMARK_SEND,
    ]);

    return [$actor, $program, $outsideProgram, $cycle];
}

test('governance Messages returns only authorized typed threads and reflects protocol unread state', function (): void {
    [$sender, $program, $outsideProgram, $cycle] = governanceMessagesQueryFixture();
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

    $outsideSender = User::factory()->create();
    StaffProfile::query()->create([
        'user_id' => $outsideSender->id,
        'institution_id' => $program->institution_id,
        'office' => 'program',
        'department_id' => null,
        'program_codes' => [$outsideProgram->code],
        'active_cycle_code' => $cycle->code,
        'status' => StaffProfile::STATUS_ACTIVE,
    ]);
    $outsideSender->givePermissionTo([
        CapabilityCatalog::ADMISSION_GOVERNANCE_DISCUSSION_BENCHMARK_READ,
        CapabilityCatalog::ADMISSION_GOVERNANCE_DISCUSSION_BENCHMARK_SEND,
    ]);

    $open = app(OpenProgramGovernanceDiscussion::class);
    $visibleThread = $open->handle($sender, $program, $cycle, ProgramGovernanceThread::TOPIC_BENCHMARK, 'Visible governance thread', 'governance-messages-visible');
    $open->handle($sender, $program, $cycle, ProgramGovernanceThread::TOPIC_BENCHMARK, 'Middle governance thread', 'governance-messages-middle');
    $open->handle($sender, $program, $cycle, ProgramGovernanceThread::TOPIC_BENCHMARK, 'Newest governance thread', 'governance-messages-newest');
    $outsideThread = app(OpenProgramGovernanceDiscussion::class)->handle($outsideSender, $outsideProgram, $cycle, ProgramGovernanceThread::TOPIC_BENCHMARK, 'Outside program thread', 'governance-messages-outside');
    $message = app(SendProgramGovernanceMessage::class)->handle($visibleThread, $sender, $program, $cycle, 'Review this benchmark', 'governance-messages-message');
    $query = app(GovernanceMessagesQuery::class);
    $firstPage = $query->list($reader, limit: 2);
    $secondPage = $query->list($reader, limit: 2, offset: $firstPage['next_offset']);
    $selected = $query->selected($reader, 'governance:'.$visibleThread->id);
    expect($firstPage['rows'])->toHaveCount(2)
        ->and($firstPage['has_more'])->toBeTrue()
        ->and($firstPage['next_offset'])->toBe(2)
        ->and($secondPage['rows'])->toHaveCount(1)
        ->and($secondPage['rows'][0]['thread']['id'])->toBe($visibleThread->id)
        ->and($secondPage['rows'][0]['thread']['unread'])->toBeTrue()
        ->and($selected['thread']['id'])->toBe($visibleThread->id)
        ->and($selected['typed_id'])->toBe('governance:'.$visibleThread->id)
        ->and($selected['history_url'])->toContain('/discussions/history')
        ->and(collect($firstPage['contexts'])->pluck('program.id')->unique()->values()->all())->toBe([$program->id])
        ->and(collect($firstPage['rows'])->pluck('thread.id'))->not->toContain($outsideThread->id)
        ->and($query->selected($reader, 'inquiry:'.$visibleThread->id))->toBeNull()
        ->and($query->selected($reader, 'governance:'.$outsideThread->id))->toBeNull();

    app(MarkProgramGovernanceDiscussionRead::class)->handle($visibleThread, $reader, $program, $cycle, 'governance-messages-read', $message->id);
    expect($query->selected($reader, 'governance:'.$visibleThread->id)['thread']['unread'])->toBeFalse();
});

test('governance unread summary crosses collection pages, excludes self-sent messages, and changes after send or read', function (): void {
    [$sender, $program, $outsideProgram, $cycle] = governanceMessagesQueryFixture();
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
    $firstThread = $open->handle($sender, $program, $cycle, ProgramGovernanceThread::TOPIC_BENCHMARK, 'Unread first', 'unread-summary-first');
    $secondThread = $open->handle($sender, $program, $cycle, ProgramGovernanceThread::TOPIC_BENCHMARK, 'Unread second', 'unread-summary-second');
    $send = app(SendProgramGovernanceMessage::class);
    $firstMessage = $send->handle($firstThread, $sender, $program, $cycle, 'First incoming', 'unread-summary-incoming-first');
    $secondMessage = $send->handle($secondThread, $sender, $program, $cycle, 'Second incoming', 'unread-summary-incoming-second');

    $query = app(GovernanceMessagesQuery::class);
    expect($query->list($reader, limit: 1)['rows'])->toHaveCount(1);
    $before = $query->unreadSummary($reader);
    expect($before['count'])->toBe(2);

    $send->handle($firstThread, $reader, $program, $cycle, 'Self-authored reply', 'unread-summary-self');
    $afterSelfSend = $query->unreadSummary($reader);
    expect($afterSelfSend['count'])->toBe(2)
        ->and($afterSelfSend['watermark'])->not->toBe($before['watermark']);

    app(MarkProgramGovernanceDiscussionRead::class)->handle($firstThread, $reader, $program, $cycle, 'unread-summary-read', $firstMessage->id);
    $afterRead = $query->unreadSummary($reader);
    expect($afterRead['count'])->toBe(1)
        ->and($afterRead['watermark'])->not->toBe($afterSelfSend['watermark']);

    $send->handle($secondThread, $sender, $program, $cycle, 'New incoming after page boundary', 'unread-summary-incoming-third');
    expect($query->unreadSummary($reader)['count'])->toBe(2)
        ->and($secondMessage->body)->toBe('Second incoming');
});

test('governance Messages denies inactive and freshly revoked staff profiles', function (): void {
    [$actor, $program, , $cycle] = governanceMessagesQueryFixture();
    $thread = app(OpenProgramGovernanceDiscussion::class)->handle(
        $actor,
        $program,
        $cycle,
        ProgramGovernanceThread::TOPIC_BENCHMARK,
        'Fresh governance authorization',
        'governance-messages-fresh-authorization',
    );
    $query = app(GovernanceMessagesQuery::class);

    StaffProfile::query()->where('user_id', $actor->id)->update(['status' => StaffProfile::STATUS_INACTIVE]);

    expect($query->list($actor)['rows'])->toBe([])
        ->and($query->selected($actor, 'governance:'.$thread->id))->toBeNull()
        ->and($query->unreadSummary($actor)['count'])->toBe(0);

    StaffProfile::query()->where('user_id', $actor->id)->update(['status' => StaffProfile::STATUS_ACTIVE]);
    $actor->revokePermissionTo(CapabilityCatalog::ADMISSION_GOVERNANCE_DISCUSSION_BENCHMARK_READ);

    expect($query->list($actor)['rows'])->toBe([])
        ->and($query->selected($actor, 'governance:'.$thread->id))->toBeNull()
        ->and($query->unreadSummary($actor)['count'])->toBe(0);
});

test('governance Messages does not infer access to an unauthorized topic in an assigned program', function (): void {
    [$reader, $program, , $cycle] = governanceMessagesQueryFixture();
    $quotaSender = User::factory()->create();
    StaffProfile::query()->create([
        'user_id' => $quotaSender->id,
        'institution_id' => $program->institution_id,
        'office' => 'program',
        'department_id' => null,
        'program_codes' => [$program->code],
        'active_cycle_code' => $cycle->code,
        'status' => StaffProfile::STATUS_ACTIVE,
    ]);
    $quotaSender->givePermissionTo([
        CapabilityCatalog::ADMISSION_GOVERNANCE_DISCUSSION_QUOTA_READ,
        CapabilityCatalog::ADMISSION_GOVERNANCE_DISCUSSION_QUOTA_SEND,
    ]);
    $quotaThread = app(OpenProgramGovernanceDiscussion::class)->handle(
        $quotaSender,
        $program,
        $cycle,
        ProgramGovernanceThread::TOPIC_QUOTA,
        'Quota-only governance thread',
        'governance-messages-topic-scope',
    );
    app(SendProgramGovernanceMessage::class)->handle(
        $quotaThread,
        $quotaSender,
        $program,
        $cycle,
        'Restricted quota body',
        'governance-messages-topic-scope-message',
    );
    $query = app(GovernanceMessagesQuery::class);

    expect($query->list($reader, topic: ProgramGovernanceThread::TOPIC_QUOTA)['rows'])->toBe([])
        ->and($query->selected($reader, 'governance:'.$quotaThread->id))->toBeNull()
        ->and($query->unreadSummary($reader)['count'])->toBe(0);
});

test('governance Messages does not infer Registrar access from broad grants', function (): void {
    [, $program, , $cycle] = governanceMessagesQueryFixture();
    $registrar = User::factory()->create();
    StaffProfile::query()->create([
        'user_id' => $registrar->id,
        'institution_id' => $program->institution_id,
        'office' => 'registrar',
        'department_id' => null,
        'program_codes' => [],
        'active_cycle_code' => $cycle->code,
        'status' => StaffProfile::STATUS_ACTIVE,
    ]);
    $registrar->givePermissionTo([
        CapabilityCatalog::ADMISSION_GOVERNANCE_DISCUSSION_BENCHMARK_READ,
        CapabilityCatalog::ADMISSION_GOVERNANCE_DISCUSSION_QUOTA_READ,
    ]);

    $result = app(GovernanceMessagesQuery::class)->list($registrar);

    expect($result['rows'])->toBe([])
        ->and($result['contexts'])->toBe([])
        ->and($result['topics'])->toBe([]);
});

test('an original governance discussion opens the same Messages thread and the link grants no continuing access after revocation', function (): void {
    [$actor, $program, , $cycle] = governanceMessagesQueryFixture();
    StaffAuthenticationState::query()->create([
        'user_id' => $actor->id, 'activation_completed_at' => now(), 'password_set_at' => now(),
        'must_change_password' => false, 'session_version' => 1, 'mfa_required' => false,
        'two_factor_generation' => (string) Str::uuid(),
    ]);
    $thread = app(OpenProgramGovernanceDiscussion::class)->handle($actor, $program, $cycle,
        ProgramGovernanceThread::TOPIC_BENCHMARK, 'Same governance discussion', 'governance-original-entry');
    app(SendProgramGovernanceMessage::class)->handle($thread, $actor, $program, $cycle,
        'Review the existing benchmark without changing it.', 'governance-original-message');
    $source = app(ProgramGovernanceDiscussionQuery::class)->history($thread, $actor, $program, $cycle);
    $url = $source['thread']['messages_url'];
    $this->actingAs($actor)->get($url)->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->where('group', 'governance')
        ->where('governance_id', 'governance:'.$thread->id)
        ->where('governance_rows.0.thread.id', $thread->id));
    $contextUrl = app(GovernanceMessagesQuery::class)->selected($actor, 'governance:'.$thread->id)['context_url'];
    $this->get($contextUrl)->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component('Setup/AdmissionSupport/TabFmStudio')
        ->where('governance.initial_tab', 'discussion')
        ->where('governance.initial_discussion_topic', 'benchmark')
        ->where('governance.selected_discussion.thread.id', $thread->id)
        ->where('governance.selected_discussion.messages.0.body', 'Review the existing benchmark without changing it.'));
    $this->get($contextUrl.'&governance_benchmark_revision_id=999')->assertNotFound();
    $actor->revokePermissionTo(CapabilityCatalog::ADMISSION_GOVERNANCE_DISCUSSION_BENCHMARK_READ);
    $this->get($url)->assertNotFound();
    expect(ProgramGovernanceThread::query()->where('program_id', $program->id)->count())->toBe(1);
});

test('governance badge query cost does not grow with unrelated programs and historical cycles', function (): void {
    [$actor, $program, , $cycle] = governanceMessagesQueryFixture();
    $thread = app(OpenProgramGovernanceDiscussion::class)->handle($actor, $program, $cycle,
        ProgramGovernanceThread::TOPIC_BENCHMARK, 'Bounded attention projection', 'bounded-governance-attention');
    app(SendProgramGovernanceMessage::class)->handle($thread, $actor, $program, $cycle,
        'One authorized message must remain counted.', 'bounded-governance-message');
    $reader = User::factory()->create();
    StaffProfile::query()->create([
        'user_id' => $reader->id, 'institution_id' => $program->institution_id, 'office' => 'program',
        'program_codes' => [$program->code], 'active_cycle_code' => $cycle->code, 'status' => StaffProfile::STATUS_ACTIVE,
    ]);
    $reader->givePermissionTo(CapabilityCatalog::ADMISSION_GOVERNANCE_DISCUSSION_BENCHMARK_READ);
    $query = app(GovernanceMessagesQuery::class);
    $query->unreadSummary($reader);
    $connection = DB::connection();
    try {
        $connection->enableQueryLog();
        $before = $query->unreadSummary($reader);
        $beforeQueries = count($connection->getQueryLog());
        $connection->disableQueryLog();
        $connection->flushQueryLog();
        foreach (range(1, 12) as $index) {
            Program::query()->create([
                'institution_id' => $program->institution_id, 'code' => 'UNUSED-GOV-'.$index,
                'name' => 'Unrelated program '.$index, 'is_active' => true,
            ]);
            AcademicCycle::query()->create([
                'institution_id' => $cycle->institution_id, 'code' => 'UNUSED-GOV-CYCLE-'.$index,
                'name' => 'Unrelated historical cycle '.$index, 'is_active' => false,
                'opens_on' => '2020-01-01', 'closes_on' => '2020-06-01',
            ]);
        }
        $connection->enableQueryLog();
        $after = $query->unreadSummary($reader);
        $afterQueries = count($connection->getQueryLog());
        expect($before['count'])->toBe(1)
            ->and($after['count'])->toBe(1)
            ->and($after['watermark'])->toBe($before['watermark'])
            ->and($afterQueries)->toBeLessThanOrEqual($beforeQueries + 2);
    } finally {
        $connection->disableQueryLog();
        $connection->flushQueryLog();
    }
});

test('bound quota discussion context uses only the latest exact Registrar grant without exposing benchmark configuration', function (): void {
    [$sender, $program, , $cycle] = governanceMessagesQueryFixture();
    $sender->givePermissionTo([
        CapabilityCatalog::ADMISSION_GOVERNANCE_DISCUSSION_QUOTA_READ,
        CapabilityCatalog::ADMISSION_GOVERNANCE_DISCUSSION_QUOTA_SEND,
    ]);
    config()->set('admission.quota_writes_enabled', true);
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $change = app(UpsertProgramQuota::class)->handle(
        $guidance, $program, $cycle, 42, 'Synthetic context binding', 0, (string) Str::uuid());
    $thread = app(OpenProgramGovernanceDiscussion::class)->handle($sender, $program, $cycle,
        ProgramGovernanceThread::TOPIC_QUOTA, 'Exact saved quota discussion', 'quota-context-entry', quotaChangeId: (int) $change->id);
    app(SendProgramGovernanceMessage::class)->handle($thread, $sender, $program, $cycle,
        'Discuss this saved quota change without changing capacity.', 'quota-context-message');
    $recipient = User::factory()->create();
    $issuer = User::factory()->create();
    foreach ([$recipient, $issuer] as $staff) {
        StaffProfile::query()->create([
            'user_id' => $staff->id, 'institution_id' => $program->institution_id, 'office' => 'registrar',
            'program_codes' => [], 'active_cycle_code' => $cycle->code, 'status' => StaffProfile::STATUS_ACTIVE,
        ]);
    }
    StaffAuthenticationState::query()->create([
        'user_id' => $recipient->id, 'activation_completed_at' => now(), 'password_set_at' => now(),
        'must_change_password' => false, 'session_version' => 1, 'mfa_required' => false,
        'two_factor_generation' => (string) Str::uuid(),
    ]);
    $issuer->givePermissionTo([CapabilityCatalog::SETUP_INSTITUTION_MANAGE, CapabilityCatalog::SETUP_PROGRAMS_MANAGE]);
    $grants = app(ManageRegistrarQuotaGovernanceGrant::class);
    $grants->issue($issuer, $recipient, $program, $cycle, 0, 'Scoped discussion handoff', 'messages-quota-grant');
    $recipient->revokePermissionTo(CapabilityCatalog::PROGRAM_QUOTA_READ);
    $query = app(GovernanceMessagesQuery::class);
    $selected = $query->selected($recipient, 'governance:'.$thread->id);
    expect($query->unreadSummary($recipient)['count'])->toBe(1);
    $this->actingAs($recipient)->get($selected['context_url'])->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->where('governance.initial_discussion_topic', 'quota')
        ->where('governance.selected_discussion.thread.id', $thread->id)
        ->where('governance.selected_discussion.thread.quota_change_id', $change->id)
        ->where('governance.capabilities', fn (Collection $capabilities): bool => $capabilities[CapabilityCatalog::ADMISSION_BENCHMARK_GOVERNANCE_VIEW] === false));
    $this->get($selected['context_url'].'&governance_quota_change_id='.($change->id + 1))->assertNotFound();
    $grants->revoke($issuer, $recipient, $program, $cycle, 1, 'Scope withdrawn', 'messages-quota-revoke');
    expect($query->unreadSummary($recipient)['count'])->toBe(0)
        ->and($query->selected($recipient, 'governance:'.$thread->id))->toBeNull();
    $this->get($selected['context_url'])->assertForbidden();
});

test('a committed governance send can be reconciled after read-only cycle rollover without allowing another write', function (): void {
    [$actor, $program, , $cycle] = governanceMessagesQueryFixture();
    $thread = app(OpenProgramGovernanceDiscussion::class)->handle($actor, $program, $cycle,
        ProgramGovernanceThread::TOPIC_BENCHMARK, 'Retained send receipt', 'retained-governance-thread');
    $send = app(SendProgramGovernanceMessage::class);
    $message = $send->handle($thread, $actor, $program, $cycle, 'One committed reply', 'retained-governance-send');
    $thread->update(['status' => ProgramGovernanceThread::STATUS_READ_ONLY]);
    $cycle->update(['is_active' => false, 'closes_on' => now()->subDay()->toDateString()]);
    expect($send->handle($thread, $actor, $program, $cycle, 'One committed reply', 'retained-governance-send')->id)->toBe($message->id);
    expect(fn () => $send->handle($thread, $actor, $program, $cycle, 'A different new reply', 'forbidden-historical-send'))
        ->toThrow(AuthorizationException::class);
    expect($thread->messages()->count())->toBe(1);
    $program->update(['is_admission_offered' => false]);
    expect(app(GovernanceMessagesQuery::class)->selected($actor, 'governance:'.$thread->id)['context_url'])->toBeNull();
    $actor->revokePermissionTo(CapabilityCatalog::ADMISSION_GOVERNANCE_DISCUSSION_BENCHMARK_SEND);
    expect(fn () => $send->handle($thread, $actor, $program, $cycle, 'One committed reply', 'retained-governance-send'))
        ->toThrow(AuthorizationException::class);
});

test('unified inbox retains governance identity and immediately removes revoked scope', function (): void {
    [$actor, $program, $outsideProgram, $cycle] = governanceMessagesQueryFixture();
    $this->actingAs($actor);
    session()->start();
    request()->setLaravelSession(session()->driver());
    $thread = app(OpenProgramGovernanceDiscussion::class)->handle($actor, $program, $cycle, ProgramGovernanceThread::TOPIC_BENCHMARK, 'Inbox benchmark', 'inbox-benchmark-open');
    app(SendProgramGovernanceMessage::class)->handle($thread, $actor, $program, $cycle, 'Visible benchmark preview', 'inbox-benchmark-send');
    $groups = ['case_threads' => true, 'governance' => true, 'coordination' => false, 'offices' => false];
    $query = app(\App\Admission\Queries\MessagesInboxQuery::class);
    $page = $query->page($actor, $groups);
    expect(array_column($page['rows'], 'typed_id'))->toBe(['governance:'.$thread->id])
        ->and($page['rows'][0]['preview'])->toBe('Visible benchmark preview')
        ->and($page['rows'][0]['open_url'])->toContain('governance_id=governance')
        ->and($query->page($actor, $groups, ['filter' => 'unread'])['rows'])->toBe([]);
    $actor->revokePermissionTo(CapabilityCatalog::ADMISSION_GOVERNANCE_DISCUSSION_BENCHMARK_READ);
    expect($query->page($actor, $groups)['rows'])->toBe([]);
});
