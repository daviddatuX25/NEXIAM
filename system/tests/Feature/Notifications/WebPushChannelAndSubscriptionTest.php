<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use App\Admission\Support\ApplicantCapabilityGrants;
use App\Models\Admission\ApplicantAccount;
use App\Models\Admission\ApplicantIdentity;
use App\Models\Foundation\Institution;
use App\Models\Notifications\PushSubscription;
use App\Models\User;
use App\Notifications\Channels\PushDeliveryChannel;
use App\Notifications\NotificationDelivery;
use App\Notifications\Services\WebPushService;
use App\Notifications\Services\WebPushTransport;
use RuntimeException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class WebPushChannelAndSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $vapidKeys = WebPushService::generateVapidKeys();
        config([
            'services.webpush.vapid_public_key' => $vapidKeys['public_key'],
            'services.webpush.vapid_private_pem' => $vapidKeys['private_pem'],
        ]);

        app()->instance(\App\Notifications\Support\WebPushDnsResolver::class, new class extends \App\Notifications\Support\WebPushDnsResolver
        {
            /** @var list<string> */
            public array $hosts = [];

            /** @return list<string> */
            public function resolve(string $host): array
            {
                $this->hosts[] = $host;

                return ['8.8.8.8'];
            }
        });
    }

    public function test_vapid_key_endpoint_returns_configured_public_key(): void
    {
        seedE2Foundation();
        $user = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();

        $response = $this->actingAs($user)->getJson('/notifications/push-subscriptions/vapid-key');

        $response->assertOk()
            ->assertJsonStructure(['public_key']);
        expect($response->json('public_key'))->not->toBeEmpty();
    }

    public function test_subscription_registration_fails_closed_when_vapid_configuration_is_unavailable(): void
    {
        seedE2Foundation();
        $user = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
        config([
            'services.webpush.vapid_public_key' => null,
            'services.webpush.vapid_private_pem' => null,
            'services.webpush.vapid_private_key' => null,
        ]);

        $this->actingAs($user)->getJson('/notifications/push-subscriptions/vapid-key')
            ->assertStatus(503)
            ->assertExactJson(['message' => 'Push notifications are unavailable.']);
        $this->actingAs($user)->putJson('/notifications/push-subscriptions', [])
            ->assertStatus(503)
            ->assertExactJson(['message' => 'Push notifications are unavailable.']);

        expect(PushSubscription::query()->count())->toBe(0);
    }

    public function test_push_subscription_store_and_idempotent_update(): void
    {
        seedE2Foundation();
        $user = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();

        $endpoint = 'https://fcm.googleapis.com/fcm/send/test-device-token-'.Str::uuid();
        $payload = [
            'endpoint' => $endpoint,
            'p256dh' => 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QT9AcPP313T59P2O_S_LKD1X6a213A7k0-o',
            'auth' => 'tBHItJI5svbpez7KI4CCXg',
            'device_label' => 'Counselor Workstation Chrome',
        ];

        // Store
        $response = $this->actingAs($user)->putJson('/notifications/push-subscriptions', $payload);
        $response->assertOk()->assertJson(['status' => 'ok', 'device_label' => 'Counselor Workstation Chrome']);

        $subscriptionId = $response->json('id');
        $sub = PushSubscription::query()->findOrFail($subscriptionId);
        expect($sub->recipient_type)->toBe(User::class)
            ->and((int) $sub->recipient_id)->toBe((int) $user->id)
            ->and($sub->endpoint)->toBe($endpoint)
            ->and($sub->isActive())->toBeTrue();

        // Replay/update with same endpoint is idempotent
        $replay = $this->actingAs($user)->putJson('/notifications/push-subscriptions', [
            ...$payload,
            'device_label' => 'Updated Device Label',
        ]);
        $replay->assertOk()->assertJson(['id' => $subscriptionId, 'device_label' => 'Updated Device Label']);
        expect(PushSubscription::query()->where('endpoint_hash', hash('sha256', $endpoint))->count())->toBe(1);
    }

    public function test_push_subscription_revocation_enforces_ownership(): void
    {
        seedE2Foundation();
        $owner = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
        $intruder = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();

        $endpoint = 'https://fcm.googleapis.com/push/'.Str::uuid();
        $sub = PushSubscription::query()->create([
            'id' => (string) Str::uuid(),
            'recipient_type' => User::class,
            'recipient_id' => $owner->id,
            'endpoint' => $endpoint,
            'endpoint_hash' => hash('sha256', $endpoint),
            'p256dh' => 'mock-p256dh',
            'auth_token' => 'mock-auth',
            'vapid_key_id' => 'v1',
            'device_label' => 'Owner Phone',
        ]);

        // Intruder cannot revoke
        $this->actingAs($intruder)->deleteJson("/notifications/push-subscriptions/{$sub->id}")
            ->assertForbidden();
        expect($sub->fresh()->isActive())->toBeTrue();

        // Owner revokes
        $this->actingAs($owner)->deleteJson("/notifications/push-subscriptions/{$sub->id}")
            ->assertOk()->assertJson(['status' => 'revoked']);
        expect($sub->fresh()->isActive())->toBeFalse();
    }

    public function test_current_device_revocation_is_idempotent_and_keeps_other_recipients_and_devices_active(): void
    {
        seedE2Foundation();
        $owner = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
        $other = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
        $endpoint = 'https://fcm.googleapis.com/current-device';
        $clientKeys = WebPushService::generateVapidKeys();
        $payload = [
            'endpoint' => $endpoint,
            'p256dh' => $clientKeys['public_key'],
            'auth' => WebPushService::base64UrlEncode('16byteSecretAuth'),
        ];
        $ownerId = $this->actingAs($owner)->putJson('/notifications/push-subscriptions', $payload)->assertOk()->json('id');
        $otherId = $this->actingAs($other)->putJson('/notifications/push-subscriptions', $payload)->assertOk()->json('id');
        $secondDeviceId = $this->actingAs($owner)->putJson('/notifications/push-subscriptions', [
            ...$payload, 'endpoint' => 'https://fcm.googleapis.com/second-device',
        ])->assertOk()->json('id');

        $this->deleteJson('/notifications/push-subscriptions', ['endpoint' => $endpoint])->assertOk();
        $revokedAt = PushSubscription::findOrFail($ownerId)->revoked_at->toIso8601String();
        $this->deleteJson('/notifications/push-subscriptions', ['endpoint' => $endpoint])->assertOk();

        expect(PushSubscription::findOrFail($ownerId)->revoked_at->toIso8601String())->toBe($revokedAt)
            ->and(PushSubscription::findOrFail($otherId)->isActive())->toBeTrue()
            ->and(PushSubscription::findOrFail($secondDeviceId)->isActive())->toBeTrue();
        $this->deleteJson('/notifications/push-subscriptions', ['endpoint' => 'http://insecure.test'])->assertUnprocessable();
    }

    public function test_applicant_subscription_uses_identity_and_revokes_only_its_current_device(): void
    {
        seedE2Foundation();
        $identity = ApplicantIdentity::query()->create([
            'institution_id' => Institution::query()->value('id'),
            'normalized_key' => 'PUSH-APPLICANT',
            'first_name' => 'Push',
            'last_name' => 'Applicant',
            'sex' => 'female',
            'birthdate' => '2001-01-01',
            'email' => 'push-applicant@example.test',
        ]);
        $applicant = User::factory()->create(['email' => $identity->email]);
        ApplicantAccount::query()->create([
            'applicant_identity_id' => $identity->id,
            'user_id' => $applicant->id,
            'setup_completed_at' => now(),
        ]);
        ApplicantCapabilityGrants::sync($applicant);
        $endpoint = 'https://fcm.googleapis.com/applicant-device';
        $clientKeys = WebPushService::generateVapidKeys();
        $payload = [
            'endpoint' => $endpoint,
            'p256dh' => $clientKeys['public_key'],
            'auth' => WebPushService::base64UrlEncode('16byteSecretAuth'),
        ];
        $id = $this->actingAs($applicant)->putJson('/notifications/push-subscriptions', $payload)->assertOk()->json('id');
        $subscription = PushSubscription::findOrFail($id);
        expect($subscription->recipient_type)->toBe(ApplicantIdentity::class)
            ->and((int) $subscription->recipient_id)->toBe((int) $identity->id)
            ->and((int) $subscription->institution_id)->toBe((int) $identity->institution_id);

        $this->deleteJson('/notifications/push-subscriptions', ['endpoint' => $endpoint])->assertOk();
        expect($subscription->fresh()->isActive())->toBeFalse();
        $this->putJson('/notifications/push-subscriptions', $payload)->assertOk()->assertJson(['id' => $id]);
        expect($subscription->fresh()->isActive())->toBeTrue();
    }

    public function test_push_delivery_channel_reports_no_subscriptions_gracefully(): void
    {
        seedE2Foundation();
        $user = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();

        $delivery = NotificationDelivery::query()->create([
            'id' => (string) Str::uuid(),
            'event_id' => hash('sha256', 'test-event-1'),
            'event_type' => 'test.push.event',
            'event_version' => 1,
            'recipient_type' => User::class,
            'recipient_id' => $user->id,
            'channel' => NotificationDelivery::CHANNEL_PUSH,
            'template_key' => 'test.push',
            'template_version' => 1,
            'payload' => ['title' => 'Test Alert', 'body' => 'Test notification content', 'action_url' => '/test'],
            'status' => NotificationDelivery::STATUS_PENDING,
            'attempts' => 0,
        ]);

        config([
            'services.webpush.vapid_public_key' => null,
            'services.webpush.vapid_private_pem' => null,
            'services.webpush.vapid_private_key' => null,
        ]);
        expect(app(PushDeliveryChannel::class)->deliver($delivery))->toBe('no_subscriptions');
    }

    public function test_delivery_fails_closed_without_configured_vapid_signing_keys(): void
    {
        seedE2Foundation();
        $user = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
        $clientKeys = WebPushService::generateVapidKeys();
        $endpoint = 'https://fcm.googleapis.com/'.Str::uuid();
        PushSubscription::query()->create([
            'id' => (string) Str::uuid(),
            'recipient_type' => User::class,
            'recipient_id' => $user->id,
            'endpoint' => $endpoint,
            'endpoint_hash' => hash('sha256', $endpoint),
            'p256dh' => $clientKeys['public_key'],
            'auth_token' => WebPushService::base64UrlEncode('16byteSecretAuth'),
            'vapid_key_id' => 'v1',
        ]);
        config([
            'services.webpush.vapid_public_key' => null,
            'services.webpush.vapid_private_pem' => null,
            'services.webpush.vapid_private_key' => null,
        ]);
        $transportCalls = 0;
        app()->instance(WebPushTransport::class, new WebPushTransport(
            static function () use (&$transportCalls): int {
                $transportCalls++;

                return 201;
            },
        ));

        $delivery = NotificationDelivery::query()->create([
            'id' => (string) Str::uuid(),
            'event_id' => hash('sha256', 'test-event-vapid-unavailable'),
            'event_type' => 'test.push.event',
            'event_version' => 1,
            'recipient_type' => User::class,
            'recipient_id' => $user->id,
            'channel' => NotificationDelivery::CHANNEL_PUSH,
            'template_key' => 'test.push',
            'template_version' => 1,
            'payload' => ['title' => 'Test', 'body' => 'No credentials'],
            'status' => NotificationDelivery::STATUS_PENDING,
            'attempts' => 0,
        ]);

        expect(fn () => app(PushDeliveryChannel::class)->deliver($delivery))
            ->toThrow(\RuntimeException::class, 'Web push signing is unavailable.');
        expect($transportCalls)->toBe(0);
    }

    public function test_push_delivery_channel_sends_to_active_subscriptions_and_deactivates_on_404_and_410(): void
    {
        seedE2Foundation();
        $user = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();

        $vapidKeys = WebPushService::generateVapidKeys();
        config([
            'services.webpush.vapid_public_key' => $vapidKeys['public_key'],
            'services.webpush.vapid_private_pem' => $vapidKeys['private_pem'],
            'services.webpush.vapid_subject' => 'mailto:test@nexiam.edu.ph',
        ]);

        // Client EC P-256 key pair
        $clientKeys = WebPushService::generateVapidKeys();

        $deadEndpoint = 'https://fcm.googleapis.com/dead/'.Str::uuid();
        $missingEndpoint = 'https://fcm.googleapis.com/missing/'.Str::uuid();
        $liveEndpoint = 'https://fcm.googleapis.com/live/'.Str::uuid();

        $deadSub = PushSubscription::query()->create([
            'id' => (string) Str::uuid(),
            'recipient_type' => User::class,
            'recipient_id' => $user->id,
            'endpoint' => $deadEndpoint,
            'endpoint_hash' => hash('sha256', $deadEndpoint),
            'p256dh' => $clientKeys['public_key'],
            'auth_token' => WebPushService::base64UrlEncode('16byteSecretAuth'),
            'vapid_key_id' => 'v1',
        ]);

        $missingSub = PushSubscription::query()->create([
            'id' => (string) Str::uuid(),
            'recipient_type' => User::class,
            'recipient_id' => $user->id,
            'endpoint' => $missingEndpoint,
            'endpoint_hash' => hash('sha256', $missingEndpoint),
            'p256dh' => $clientKeys['public_key'],
            'auth_token' => WebPushService::base64UrlEncode('16byteSecretAuth'),
            'vapid_key_id' => 'v1',
        ]);

        $liveSub = PushSubscription::query()->create([
            'id' => (string) Str::uuid(),
            'recipient_type' => User::class,
            'recipient_id' => $user->id,
            'endpoint' => $liveEndpoint,
            'endpoint_hash' => hash('sha256', $liveEndpoint),
            'p256dh' => $clientKeys['public_key'],
            'auth_token' => WebPushService::base64UrlEncode('16byteSecretAuth'),
            'vapid_key_id' => 'v1',
        ]);

        $responses = [
            $deadEndpoint => 410,
            $liveEndpoint => 201,
            $missingEndpoint => 404,
        ];
        $transportCalls = [];
        app()->instance(WebPushTransport::class, new WebPushTransport(
            static function (string $endpoint, string $host, string $address, string $body, array $headers) use (&$transportCalls, $responses): int {
                $transportCalls[] = compact('endpoint', 'host', 'address');

                return $responses[$endpoint];
            },
        ));

        $delivery = NotificationDelivery::query()->create([
            'id' => (string) Str::uuid(),
            'event_id' => hash('sha256', 'test-event-2'),
            'event_type' => 'test.push.event',
            'event_version' => 1,
            'recipient_type' => User::class,
            'recipient_id' => $user->id,
            'channel' => NotificationDelivery::CHANNEL_PUSH,
            'template_key' => 'test.push',
            'template_version' => 1,
            'payload' => ['title' => 'Important Test', 'body' => 'Schedule is live', 'action_url' => '/schedule'],
            'status' => NotificationDelivery::STATUS_PENDING,
            'attempts' => 0,
        ]);

        $channel = app(PushDeliveryChannel::class);
        $result = $channel->deliver($delivery);

        expect($result)->toBe('sent:1/3')
            ->and(count($transportCalls))->toBe(3)
            ->and(array_unique(array_column($transportCalls, 'host')))->toBe(['fcm.googleapis.com'])
            ->and(array_unique(array_column($transportCalls, 'address')))->toBe(['8.8.8.8'])
            ->and($deadSub->fresh()->isActive())->toBeFalse()
            ->and($missingSub->fresh()->isActive())->toBeFalse()
            ->and($liveSub->fresh()->isActive())->toBeTrue();
    }
    public function test_disallowed_stored_destination_fails_delivery_without_invoking_transport_or_revoking_subscription(): void
    {
        seedE2Foundation();
        $user = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
        $clientKeys = WebPushService::generateVapidKeys();
        $endpoint = 'https://fcm.googleapis.com.attacker.test/device-secret-token';
        $subscription = PushSubscription::query()->create([
            'id' => (string) Str::uuid(),
            'recipient_type' => User::class,
            'recipient_id' => $user->id,
            'endpoint' => $endpoint,
            'endpoint_hash' => hash('sha256', $endpoint),
            'p256dh' => $clientKeys['public_key'],
            'auth_token' => WebPushService::base64UrlEncode('16byteSecretAuth'),
            'vapid_key_id' => 'v1',
        ]);
        $transportCalls = 0;
        app()->instance(WebPushTransport::class, new WebPushTransport(
            static function () use (&$transportCalls): int {
                $transportCalls++;

                return 201;
            },
        ));
        $delivery = NotificationDelivery::query()->create([
            'id' => (string) Str::uuid(),
            'event_id' => hash('sha256', 'test-stored-disallowed-destination'),
            'event_type' => 'test.push.event',
            'event_version' => 1,
            'recipient_type' => User::class,
            'recipient_id' => $user->id,
            'channel' => NotificationDelivery::CHANNEL_PUSH,
            'template_key' => 'test.push',
            'template_version' => 1,
            'payload' => ['title' => 'Test', 'body' => 'Blocked destination'],
            'status' => NotificationDelivery::STATUS_PENDING,
            'attempts' => 0,
        ]);

        expect(fn () => app(PushDeliveryChannel::class)->deliver($delivery))
            ->toThrow(RuntimeException::class, 'push_delivery_failed');

        expect($subscription->fresh()->isActive())->toBeTrue()
            ->and($transportCalls)->toBe(0);
    }

    public function test_registration_rejects_provider_suffix_attack_without_changing_existing_subscription(): void
    {
        seedE2Foundation();
        $user = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
        $endpoint = 'https://fcm.googleapis.com/known-device';
        $payload = ['endpoint' => $endpoint, 'p256dh' => 'test-key', 'auth' => 'test-auth'];
        $id = $this->actingAs($user)->putJson('/notifications/push-subscriptions', $payload)
            ->assertOk()->json('id');
        $before = PushSubscription::findOrFail($id)->only(['endpoint', 'endpoint_hash', 'revoked_at']);

        $this->putJson('/notifications/push-subscriptions', [
            ...$payload,
            'endpoint' => 'https://fcm.googleapis.com.attacker.test/known-device',
        ])->assertUnprocessable();

        expect(PushSubscription::findOrFail($id)->only(['endpoint', 'endpoint_hash', 'revoked_at']))->toBe($before)
            ->and(app(\App\Notifications\Support\WebPushDnsResolver::class)->hosts)->toBe([]);
    }
    public function test_dns_failure_fails_delivery_without_sending_or_revoking_subscription(): void
    {
        seedE2Foundation();
        $user = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
        $clientKeys = WebPushService::generateVapidKeys();
        $endpoint = 'https://fcm.googleapis.com/device/dns-failure-token';
        $subscription = PushSubscription::query()->create([
            'id' => (string) Str::uuid(),
            'recipient_type' => User::class,
            'recipient_id' => $user->id,
            'endpoint' => $endpoint,
            'endpoint_hash' => hash('sha256', $endpoint),
            'p256dh' => $clientKeys['public_key'],
            'auth_token' => WebPushService::base64UrlEncode('16byteSecretAuth'),
            'vapid_key_id' => 'v1',
        ]);
        app()->instance(\App\Notifications\Support\WebPushDnsResolver::class, new class extends \App\Notifications\Support\WebPushDnsResolver
        {
            /** @return list<string> */
            public function resolve(string $host): array
            {
                throw new RuntimeException('DNS unavailable');
            }
        });
        $transportCalls = 0;
        app()->instance(WebPushTransport::class, new WebPushTransport(
            static function () use (&$transportCalls): int {
                $transportCalls++;

                return 201;
            },
        ));

        $delivery = NotificationDelivery::query()->create([
            'id' => (string) Str::uuid(),
            'event_id' => hash('sha256', 'test-dns-failure'),
            'event_type' => 'test.push.event',
            'event_version' => 1,
            'recipient_type' => User::class,
            'recipient_id' => $user->id,
            'channel' => NotificationDelivery::CHANNEL_PUSH,
            'template_key' => 'test.push',
            'template_version' => 1,
            'payload' => ['title' => 'Test', 'body' => 'DNS unavailable'],
            'status' => NotificationDelivery::STATUS_PENDING,
            'attempts' => 0,
        ]);

        expect(fn () => app(PushDeliveryChannel::class)->deliver($delivery))
            ->toThrow(RuntimeException::class, 'push_delivery_failed');

        expect($subscription->fresh()->isActive())->toBeTrue()
            ->and($transportCalls)->toBe(0);
    }

    public function test_provider_rejection_throws_failure_and_preserves_subscription(): void
    {
        seedE2Foundation();
        $user = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
        $clientKeys = WebPushService::generateVapidKeys();
        $endpoint = 'https://fcm.googleapis.com/device/rejected-token';
        $subscription = PushSubscription::query()->create([
            'id' => (string) Str::uuid(),
            'recipient_type' => User::class,
            'recipient_id' => $user->id,
            'endpoint' => $endpoint,
            'endpoint_hash' => hash('sha256', $endpoint),
            'p256dh' => $clientKeys['public_key'],
            'auth_token' => WebPushService::base64UrlEncode('16byteSecretAuth'),
            'vapid_key_id' => 'v1',
        ]);
        app()->instance(WebPushTransport::class, new WebPushTransport(
            static fn (string $endpoint, string $host, string $address, string $body, array $headers): int => 503,
        ));

        $delivery = NotificationDelivery::query()->create([
            'id' => (string) Str::uuid(),
            'event_id' => hash('sha256', 'test-provider-rejection'),
            'event_type' => 'test.push.event',
            'event_version' => 1,
            'recipient_type' => User::class,
            'recipient_id' => $user->id,
            'channel' => NotificationDelivery::CHANNEL_PUSH,
            'template_key' => 'test.push',
            'template_version' => 1,
            'payload' => ['title' => 'Test', 'body' => 'Provider rejected'],
            'status' => NotificationDelivery::STATUS_PENDING,
            'attempts' => 0,
        ]);

        expect(fn () => app(PushDeliveryChannel::class)->deliver($delivery))
            ->toThrow(RuntimeException::class, 'push_delivery_failed');

        expect($subscription->fresh()->isActive())->toBeTrue();
    }
    public function test_safe_transport_failure_is_not_reported_as_delivery_and_preserves_subscription(): void
    {
        seedE2Foundation();
        $user = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
        $clientKeys = WebPushService::generateVapidKeys();
        $endpoint = 'https://fcm.googleapis.com/device/transport-failure';
        $subscription = PushSubscription::query()->create([
            'id' => (string) Str::uuid(),
            'recipient_type' => User::class,
            'recipient_id' => $user->id,
            'endpoint' => $endpoint,
            'endpoint_hash' => hash('sha256', $endpoint),
            'p256dh' => $clientKeys['public_key'],
            'auth_token' => WebPushService::base64UrlEncode('16byteSecretAuth'),
            'vapid_key_id' => 'v1',
        ]);
        $transportCalls = 0;
        app()->instance(WebPushTransport::class, new WebPushTransport(
            static function () use (&$transportCalls): int {
                $transportCalls++;

                throw new RuntimeException('safe_transport_unavailable');
            },
        ));

        $delivery = NotificationDelivery::query()->create([
            'id' => (string) Str::uuid(),
            'event_id' => hash('sha256', 'test-safe-transport-failure'),
            'event_type' => 'test.push.event',
            'event_version' => 1,
            'recipient_type' => User::class,
            'recipient_id' => $user->id,
            'channel' => NotificationDelivery::CHANNEL_PUSH,
            'template_key' => 'test.push',
            'template_version' => 1,
            'payload' => ['title' => 'Test', 'body' => 'Transport unavailable'],
            'status' => NotificationDelivery::STATUS_PENDING,
            'attempts' => 0,
        ]);

        expect(fn () => app(PushDeliveryChannel::class)->deliver($delivery))
            ->toThrow(RuntimeException::class, 'push_delivery_failed');

        expect($subscription->fresh()->isActive())->toBeTrue()
            ->and($transportCalls)->toBe(1);
    }
    public function test_delivery_rejects_rebound_private_address_without_transport_or_subscription_deletion(): void
    {
        seedE2Foundation();
        $user = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
        $endpoint = 'https://fcm.googleapis.com/device/rebound-token';
        $clientKeys = WebPushService::generateVapidKeys();
        $subscriptionId = $this->actingAs($user)->putJson('/notifications/push-subscriptions', [
            'endpoint' => $endpoint,
            'p256dh' => $clientKeys['public_key'],
            'auth' => WebPushService::base64UrlEncode('16byteSecretAuth'),
        ])->assertOk()->json('id');
        $subscription = PushSubscription::findOrFail($subscriptionId);
        app()->instance(\App\Notifications\Support\WebPushDnsResolver::class, new class extends \App\Notifications\Support\WebPushDnsResolver
        {
            /** @return list<string> */
            public function resolve(string $host): array
            {
                return ['127.0.0.1'];
            }
        });
        $transportCalls = 0;
        app()->instance(WebPushTransport::class, new WebPushTransport(
            static function () use (&$transportCalls): int {
                $transportCalls++;

                return 201;
            },
        ));

        $delivery = NotificationDelivery::query()->create([
            'id' => (string) Str::uuid(),
            'event_id' => hash('sha256', 'test-rebound-destination'),
            'event_type' => 'test.push.event',
            'event_version' => 1,
            'recipient_type' => User::class,
            'recipient_id' => $user->id,
            'channel' => NotificationDelivery::CHANNEL_PUSH,
            'template_key' => 'test.push',
            'template_version' => 1,
            'payload' => ['title' => 'Test', 'body' => 'Rebound address'],
            'status' => NotificationDelivery::STATUS_PENDING,
            'attempts' => 0,
        ]);

        expect(fn () => app(PushDeliveryChannel::class)->deliver($delivery))
            ->toThrow(RuntimeException::class, 'push_delivery_failed');

        expect($transportCalls)->toBe(0)
            ->and($subscription->fresh()->isActive())->toBeTrue();
    }
}
