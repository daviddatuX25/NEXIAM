<?php

declare(strict_types=1);

namespace App\Notifications\Support;

use RuntimeException;

final class WebPushDestinationPolicy
{
    public function __construct(private readonly WebPushDnsResolver $dnsResolver) {}

    public function accepts(string $endpoint): bool
    {
        $parts = $this->parseEndpoint($endpoint);

        return $parts !== null;
    }

    /**
     * @return array{host: string, address: string}
     */
    public function resolve(string $endpoint): array
    {
        $parts = $this->parseEndpoint($endpoint);
        if ($parts === null) {
            throw new RuntimeException('push_destination_rejected');
        }

        try {
            $addresses = $this->dnsResolver->resolve($parts['host']);
        } catch (\Throwable) {
            throw new RuntimeException('push_destination_dns_failed');
        }

        if ($addresses === [] || ! array_is_list($addresses)) {
            throw new RuntimeException('push_destination_dns_failed');
        }

        $vettedAddresses = [];
        foreach ($addresses as $address) {
            if (! is_string($address) || ! $this->isGloballyRoutableAddress($address)) {
                throw new RuntimeException('push_destination_address_rejected');
            }

            $vettedAddresses[] = $address;
        }

        return ['host' => $parts['host'], 'address' => $vettedAddresses[0]];
    }

    /** @return array{host: string}|null */
    private function parseEndpoint(string $endpoint): ?array
    {
        if ($endpoint === '' || preg_match('/[\x00-\x20\x7f\\\\]/', $endpoint) === 1) {
            return null;
        }

        $parts = parse_url($endpoint);
        if (! is_array($parts)
            || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || ! isset($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
            || array_key_exists('fragment', $parts)
            || (isset($parts['port']) && $parts['port'] !== 443)) {
            return null;
        }

        $host = strtolower($parts['host']);
        if (strlen($host) > 253 || preg_match('/\A[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?\z/', $host) !== 1) {
            return null;
        }

        foreach (explode('.', $host) as $label) {
            if (strlen($label) > 63 || preg_match('/\A[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\z/', $label) !== 1) {
                return null;
            }
        }

        $approved = $host === 'fcm.googleapis.com'
            || $host === 'updates.push.services.mozilla.com'
            || str_ends_with($host, '.push.apple.com')
            || str_ends_with($host, '.notify.windows.com');

        return $approved ? ['host' => $host] : null;
    }

    private function isGloballyRoutableAddress(string $address): bool
    {
        if (! defined('FILTER_FLAG_GLOBAL_RANGE') || filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) === false) {
            return false;
        }

        $packed = @inet_pton($address);
        if ($packed === false) {
            return false;
        }

        if (strlen($packed) === 4) {
            $multicastPrefix = inet_pton('224.0.0.0');

            return $multicastPrefix === false || ! $this->matchesPrefix($packed, $multicastPrefix, 4);
        }

        if (strlen($packed) === 16) {
            $excludedPrefixes = [
                ['::', 96],
                ['::ffff:0:0', 96],
                ['64:ff9b::', 96],
                ['64:ff9b:1::', 48],
                ['2001::', 32],
                ['2002::', 16],
                ['ff00::', 8],
            ];

            foreach ($excludedPrefixes as [$prefix, $bits]) {
                $prefixBytes = inet_pton($prefix);
                if ($prefixBytes !== false && $this->matchesPrefix($packed, $prefixBytes, $bits)) {
                    return false;
                }
            }
        }

        return true;
    }

    private function matchesPrefix(string $address, string $prefix, int $bits): bool
    {
        $wholeBytes = intdiv($bits, 8);
        $remainingBits = $bits % 8;

        if (substr($address, 0, $wholeBytes) !== substr($prefix, 0, $wholeBytes)) {
            return false;
        }

        if ($remainingBits === 0) {
            return true;
        }

        $mask = (0xFF << (8 - $remainingBits)) & 0xFF;

        return (ord($address[$wholeBytes]) & $mask) === (ord($prefix[$wholeBytes]) & $mask);
    }
}
