<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use App\Notifications\Support\WebPushDestinationPolicy;
use App\Notifications\Support\WebPushDnsResolver;
use RuntimeException;
use Tests\TestCase;

class WebPushDestinationPolicyTest extends TestCase
{
    public function test_approved_provider_hosts_and_https_443_are_accepted(): void
    {
        $policy = app(WebPushDestinationPolicy::class);

        foreach ([
            'https://fcm.googleapis.com/device/token',
            'https://updates.push.services.mozilla.com/wpush/v2/token',
            'https://gateway.push.apple.com/device/token',
            'https://sub.gateway.push.apple.com/device/token',
            'https://edge.notify.windows.com/device/token',
            'https://FCM.GOOGLEAPIS.COM:443/device/token',
        ] as $endpoint) {
            expect($policy->accepts($endpoint))->toBeTrue("Expected approved endpoint: {$endpoint}");
        }
    }

    public function test_deceptive_or_malformed_destinations_are_rejected(): void
    {
        $policy = app(WebPushDestinationPolicy::class);

        foreach ([
            'https://fcm.googleapis.com.attacker.test/token',
            'https://notpush.apple.com/token',
            'https://push.apple.com.attacker.test/token',
            'https://notnotify.windows.com/token',
            'https://notify.windows.com.attacker.test/token',
            'https://user@fcm.googleapis.com/token',
            'https://fcm.googleapis.com/token#fragment',
            'http://fcm.googleapis.com/token',
            'https://fcm.googleapis.com:444/token',
            'https://fcm.googleapis.com:8443/token',
            'https://127.0.0.1/token',
            'https://[::1]/token',
            'https://fcm.googleapis.com:invalid/token',
            'https:///token',
            'not a URL',
            '',
        ] as $endpoint) {
            expect($policy->accepts($endpoint))->toBeFalse("Expected rejected endpoint: {$endpoint}");
        }
    }

    public function test_resolution_returns_the_validated_host_and_address(): void
    {
        $this->useResolver(['8.8.8.8', '2001:4860:4860::8888']);

        expect(app(WebPushDestinationPolicy::class)->resolve('https://fcm.googleapis.com/device/token'))
            ->toBe(['host' => 'fcm.googleapis.com', 'address' => '8.8.8.8']);
    }

    public function test_resolution_rejects_non_global_and_special_use_addresses(): void
    {

        foreach ([
            '10.0.0.4',
            '172.16.2.3',
            '192.168.1.2',
            '127.0.0.1',
            '169.254.10.2',
            '100.64.0.1',
            '192.0.2.10',
            '198.18.0.1',
            '224.0.0.1',
            '::1',
            'fc00::1',
            'fe80::1',
            '2001:db8::1',
            '::ffff:8.8.8.8',
            '64:ff9b::808:808',
            'ff02::1',
            'ff0e::1',
            '2002:0808:0808::1',
            '2001:0000:4136:e378:8000:63bf:3fff:fdd2',
        ] as $address) {
            $this->useResolver([$address]);

            expect(fn () => app(WebPushDestinationPolicy::class)->resolve('https://fcm.googleapis.com/device/token'))
                ->toThrow(RuntimeException::class);
        }
    }

    public function test_resolution_rejects_a_mixed_public_and_private_dns_answer_set(): void
    {
        $this->useResolver(['8.8.8.8', '10.0.0.8']);

        expect(fn () => app(WebPushDestinationPolicy::class)->resolve('https://fcm.googleapis.com/device/token'))
            ->toThrow(RuntimeException::class);
    }

    public function test_resolution_fails_closed_when_dns_fails_or_returns_no_addresses(): void
    {
        $this->useResolver(new RuntimeException('DNS unavailable'));

        expect(fn () => app(WebPushDestinationPolicy::class)->resolve('https://fcm.googleapis.com/device/token'))
            ->toThrow(RuntimeException::class);

        $this->useResolver([]);

        expect(fn () => app(WebPushDestinationPolicy::class)->resolve('https://fcm.googleapis.com/device/token'))
            ->toThrow(RuntimeException::class);
    }

    /** @param list<string>|RuntimeException $result */
    private function useResolver(array|RuntimeException $result): void
    {
        app()->instance(WebPushDnsResolver::class, new class($result) extends WebPushDnsResolver
        {
            public function __construct(private readonly array|RuntimeException $result) {}

            /** @return list<string> */
            public function resolve(string $host): array
            {
                if ($this->result instanceof RuntimeException) {
                    throw $this->result;
                }

                return $this->result;
            }
        });
    }
}
