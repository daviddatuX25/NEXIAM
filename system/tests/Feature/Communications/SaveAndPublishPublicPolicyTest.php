<?php

declare(strict_types=1);

use App\Authorization\CapabilityCatalog;
use App\Communications\Actions\DesignateIntakePublicPolicy;
use App\Communications\Actions\PublishPublicPolicy;
use App\Communications\Actions\SaveAndPublishPublicPolicy;
use App\Communications\Actions\SavePublicPolicy;
use App\Communications\PublicPolicySourceAuthorizer;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Communications\PublicPolicy;
use App\Models\Communications\PublicPolicyCommandReceipt;
use App\Models\Communications\PublicPolicyRevision;
use App\Models\Foundation\AuditEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function (): void {
    seedE2Foundation();
    $this->clerk = User::query()->where('email', 'guidance.clerk@nexiam.test')->firstOrFail();
});

test('public policy creation saves a draft by default and exposes only freshly authorized publish choices', function (): void {
    $this->actingAs($this->clerk)->get(route('communications.policies.public.create'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Communications/Policies/Create')
            ->where('publishers.0.key', 'office:guidance')
            ->where('publishers.0.can_publish', true)
            ->where('policy_tabs.active', 'public'));

    $requestId = (string) Str::uuid();
    $this->actingAs($this->clerk)->post(route('communications.policies.public.store'), [
        'publisher_key' => 'office:guidance',
        'program_id' => null,
        'request_id' => $requestId,
        'title' => 'Synthetic default draft policy',
        'content' => 'This is saved without public activation.',
    ])->assertRedirect(route('communications.policies.public.index'));

    $policy = PublicPolicy::query()->where('created_by', $this->clerk->getKey())
        ->where('title', 'Synthetic default draft policy')->firstOrFail();
    expect($policy->status)->toBe('draft')
        ->and($policy->published_revision_id)->toBeNull()
        ->and(PublicPolicyRevision::query()->where('public_policy_id', $policy->getKey())->count())->toBe(1)
        ->and(PublicPolicyCommandReceipt::query()->where('actor_id', $this->clerk->getKey())->where('request_id', $requestId)->value('operation'))->toBe('save');
});

test('authorized public-policy submission saves and publishes through one HTTP operation', function (): void {
    $this->actingAs($this->clerk)->post(route('communications.policies.public.store-and-publish'), [
        'publisher_key' => 'office:guidance',
        'program_id' => null,
        'kind' => 'policy',
        'publish_after_save' => true,
        'request_id' => (string) Str::uuid(),
        'title' => 'Synthetic immediate publication',
        'content' => 'The exact submitted version is now public.',
    ])->assertRedirect(route('communications.policies.public.index'))
        ->assertSessionHas('status', 'Public policy saved and published.');

    $policy = PublicPolicy::query()->where('created_by', $this->clerk->getKey())
        ->where('title', 'Synthetic immediate publication')->firstOrFail();
    $publishedRevision = PublicPolicyRevision::query()->findOrFail($policy->published_revision_id);
    expect($policy->status)->toBe('published')
        ->and($publishedRevision->title)->toBe('Synthetic immediate publication')
        ->and($publishedRevision->content)->toBe('The exact submitted version is now public.')
        ->and($publishedRevision->state)->toBe('published');
});

test('a forged immediate-publish request is denied and leaves the entered document available for draft recovery', function (): void {
    $role = Role::findByName('guidance_clerk', 'web');
    $publishPermission = Permission::findByName(CapabilityCatalog::COMMUNICATIONS_POLICIES_PUBLISH, 'web');
    $role->revokePermissionTo($publishPermission);
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    expect(app(PublicPolicySourceAuthorizer::class)->canManage($this->clerk, 'office:guidance'))->toBeTrue()
        ->and(app(PublicPolicySourceAuthorizer::class)->canPublish($this->clerk, 'office:guidance'))->toBeFalse();

    $requestId = (string) Str::uuid();
    $data = [
        'publisher_key' => 'office:guidance',
        'program_id' => null,
        'kind' => 'policy',
        'publish_after_save' => true,
        'request_id' => $requestId,
        'title' => 'Synthetic denied immediate publication',
        'content' => 'Keep these entered words for a draft recovery.',
    ];
    $this->actingAs($this->clerk)->get(route('communications.policies.public.create'))
        ->assertInertia(fn ($page) => $page->where('publishers.0.can_publish', false));
    $this->actingAs($this->clerk)->post(route('communications.policies.public.store-and-publish'), $data)->assertForbidden();

    expect(PublicPolicy::query()->where('title', $data['title'])->exists())->toBeFalse()
        ->and(PublicPolicyCommandReceipt::query()->where('actor_id', $this->clerk->getKey())->where('request_id', $requestId)->exists())->toBeFalse();

    unset($data['publish_after_save'], $data['kind']);
    $this->actingAs($this->clerk)->post(route('communications.policies.public.store'), $data)
        ->assertRedirect(route('communications.policies.public.index'));

    $draft = PublicPolicy::query()->where('title', 'Synthetic denied immediate publication')->firstOrFail();
    expect($draft->status)->toBe('draft')
        ->and($draft->content)->toBe('Keep these entered words for a draft recovery.')
        ->and($draft->published_revision_id)->toBeNull();
});

test('publication failure rolls back the save, both child receipts, root receipt, revisions, and audit events', function (): void {
    $receiptCount = PublicPolicyCommandReceipt::query()->count();
    $savedAuditCount = AuditEvent::query()->where('event_type', 'communications.public_policy_saved')->count();
    $publishedAuditCount = AuditEvent::query()->where('event_type', 'communications.public_policy_published')->count();
    $auditCalls = 0;
    $originalAudit = new RecordAuditEvent;
    $this->mock(RecordAuditEvent::class, fn ($mock) => $mock
        ->shouldReceive('handle')
        ->twice()
        ->andReturnUsing(function (string $eventType, array $payload, string $actor) use (&$auditCalls, $originalAudit): AuditEvent {
            if (++$auditCalls === 2) {
                throw new RuntimeException('Publication audit unavailable');
            }

            return $originalAudit->handle($eventType, $payload, $actor);
        }));

    $requestId = (string) Str::uuid();
    expect(fn () => app(SaveAndPublishPublicPolicy::class)->handle($this->clerk, [
        'publisher_key' => 'office:guidance',
        'program_id' => null,
        'kind' => 'policy',
        'publish_after_save' => true,
        'request_id' => $requestId,
        'title' => 'Synthetic rolled-back publication',
        'content' => 'No partial draft should remain.',
    ]))->toThrow(RuntimeException::class, 'Publication audit unavailable');

    expect(PublicPolicy::query()->where('title', 'Synthetic rolled-back publication')->exists())->toBeFalse()
        ->and(PublicPolicyCommandReceipt::query()->count())->toBe($receiptCount)
        ->and(PublicPolicyCommandReceipt::query()->where('actor_id', $this->clerk->getKey())->where('request_id', $requestId)->exists())->toBeFalse()
        ->and(AuditEvent::query()->where('event_type', 'communications.public_policy_saved')->count())->toBe($savedAuditCount)
        ->and(AuditEvent::query()->where('event_type', 'communications.public_policy_published')->count())->toBe($publishedAuditCount);
});

test('composite request replay returns one result and rejects changed content or draft-only intent on the same key', function (): void {
    $requestId = (string) Str::uuid();
    $data = [
        'publisher_key' => 'office:guidance',
        'program_id' => null,
        'kind' => 'policy',
        'publish_after_save' => true,
        'request_id' => $requestId,
        'title' => 'Synthetic replay-safe publication',
        'content' => 'One exact immutable publication.',
    ];
    $action = app(SaveAndPublishPublicPolicy::class);
    $savedAuditCount = AuditEvent::query()->where('event_type', 'communications.public_policy_saved')->count();
    $publishedAuditCount = AuditEvent::query()->where('event_type', 'communications.public_policy_published')->count();
    $published = $action->handle($this->clerk, $data);
    $replayed = $action->handle($this->clerk, $data);

    expect((int) $replayed->getKey())->toBe((int) $published->getKey())
        ->and((int) $replayed->published_revision_id)->toBe((int) $published->published_revision_id)
        ->and(PublicPolicyRevision::query()->where('public_policy_id', $published->getKey())->count())->toBe(2)
        ->and(PublicPolicyCommandReceipt::query()->where('public_policy_id', $published->getKey())->count())->toBe(3);

    expect(fn () => $action->handle($this->clerk, [...$data, 'content' => 'Changed body under the committed key.']))
        ->toThrow(ValidationException::class);
    expect(fn () => app(SavePublicPolicy::class)->handle($this->clerk, [
        'publisher_key' => 'office:guidance',
        'program_id' => null,
        'request_id' => $requestId,
        'title' => $data['title'],
        'content' => $data['content'],
    ]))->toThrow(ValidationException::class);

    expect(PublicPolicyRevision::query()->where('public_policy_id', $published->getKey())->count())->toBe(2)
        ->and(PublicPolicyCommandReceipt::query()->where('public_policy_id', $published->getKey())->count())->toBe(3)
        ->and(AuditEvent::query()->where('event_type', 'communications.public_policy_saved')->count())->toBe($savedAuditCount + 1)
        ->and(AuditEvent::query()->where('event_type', 'communications.public_policy_published')->count())->toBe($publishedAuditCount + 1);
});

test('stale update input cannot publish or leave a partial saved revision', function (): void {
    $policy = app(SavePublicPolicy::class)->handle($this->clerk, [
        'publisher_key' => 'office:guidance',
        'program_id' => null,
        'request_id' => (string) Str::uuid(),
        'title' => 'Synthetic stale target policy',
        'content' => 'Current saved draft.',
    ]);
    $requestId = (string) Str::uuid();

    $this->from(route('communications.policies.public.edit', $policy))->actingAs($this->clerk)
        ->post(route('communications.policies.public.update-and-publish', $policy), [
            'kind' => 'policy',
            'publish_after_save' => true,
            'request_id' => $requestId,
            'expected_revision' => (int) $policy->revision + 1,
            'title' => 'Synthetic stale attempted publication',
            'content' => 'This stale content must not be stored.',
        ])->assertSessionHasErrors('expected_revision');

    expect($policy->fresh()->status)->toBe('draft')
        ->and($policy->fresh()->title)->toBe('Synthetic stale target policy')
        ->and($policy->fresh()->content)->toBe('Current saved draft.')
        ->and(PublicPolicyRevision::query()->where('public_policy_id', $policy->getKey())->count())->toBe(1)
        ->and(PublicPolicyCommandReceipt::query()->where('actor_id', $this->clerk->getKey())->where('request_id', $requestId)->exists())->toBeFalse();
});

test('immediate privacy publication leaves applicant consent designation and history references unchanged', function (): void {
    $policy = app(SavePublicPolicy::class)->handle($this->clerk, [
        'publisher_key' => 'office:guidance',
        'program_id' => null,
        'kind' => 'privacy',
        'request_id' => (string) Str::uuid(),
        'title' => 'Synthetic designated privacy policy',
        'content' => 'Initial published consent text.',
    ]);
    $policy = app(PublishPublicPolicy::class)->handle($this->clerk, $policy, [
        'request_id' => (string) Str::uuid(),
        'expected_revision' => (int) $policy->revision,
    ]);
    $policy = app(DesignateIntakePublicPolicy::class)->handle($this->clerk, $policy, [
        'request_id' => (string) Str::uuid(),
        'expected_revision' => (int) $policy->revision,
        'expected_intake_policy_id' => null,
    ]);
    $institutionId = (int) $policy->institution_id;
    $attemptReferencesBefore = DB::table('admission_attempts')->where('public_policy_id', $policy->getKey())->pluck('id')->all();

    $revised = app(SaveAndPublishPublicPolicy::class)->handle($this->clerk, [
        'policy_id' => (int) $policy->getKey(),
        'kind' => 'privacy',
        'publish_after_save' => true,
        'request_id' => (string) Str::uuid(),
        'expected_revision' => (int) $policy->fresh()->revision,
        'title' => 'Synthetic revised designated privacy policy',
        'content' => 'Published text changes, but designation does not.',
    ]);

    expect($revised->status)->toBe('published')
        ->and((bool) $revised->fresh()->is_designated_intake)->toBeTrue()
        ->and((int) PublicPolicy::currentIntakeSelection($institutionId)?->getKey())->toBe((int) $policy->getKey())
        ->and(DB::table('admission_attempts')->where('public_policy_id', $policy->getKey())->pluck('id')->all())->toBe($attemptReferencesBefore)
        ->and($revised->publishedRevision()->value('content'))->toBe('Published text changes, but designation does not.');
});

test('public policy pages omit the internal-procedure destination when the actor cannot view that catalog', function (): void {
    $head = User::query()->where('email', 'program.head.bsit@nexiam.test')->firstOrFail();

    $this->actingAs($head)->get(route('communications.policies.public.create'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('publishers.0.key', 'program:BSIT')
            ->where('policy_tabs.active', 'public')
            ->missing('policy_tabs.internal_url'));

    $this->actingAs($head)->get(route('communications.policies.public.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('policy_tabs.active', 'public')
            ->missing('policy_tabs.internal_url'));
});
