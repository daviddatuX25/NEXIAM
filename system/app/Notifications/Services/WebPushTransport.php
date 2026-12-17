<?php

declare(strict_types=1);

namespace App\Notifications\Services;

use RuntimeException;

final class WebPushTransport
{
    /** @var \Closure(string, string, string, string, array<string, string>): int|null */
    private readonly ?\Closure $handler;

    public function __construct(?\Closure $handler = null)
    {
        $this->handler = $handler;
    }

    /**
     * @param  array<string, string>  $headers
     */
    public function post(string $endpoint, string $host, string $address, string $body, array $headers): int
    {
        if ($this->handler !== null) {
            return ($this->handler)($endpoint, $host, $address, $body, $headers);
        }

        if (! function_exists('curl_init')
            || ! defined('CURLOPT_RESOLVE')
            || ! defined('CURLOPT_PROXY')
            || ! defined('CURLOPT_NOPROXY')
            || ! defined('CURLPROTO_HTTPS')
            || ! defined('CURLOPT_PROTOCOLS')) {
            throw new RuntimeException('safe_transport_unavailable');
        }

        $resolvedAddress = filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false
            ? '['.$address.']'
            : $address;
        $curl = curl_init($endpoint);
        if ($curl === false) {
            throw new RuntimeException('safe_transport_unavailable');
        }

        try {
            $options = [
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_MAXREDIRS => 0,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_PROXY => '',
                CURLOPT_NOPROXY => '*',
                CURLOPT_RESOLVE => [$host.':443:'.$resolvedAddress],
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_HTTPHEADER => array_map(
                    static fn (string $name, string $value): string => $name.': '.$value,
                    array_keys($headers),
                    array_values($headers),
                ),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 10,
            ];

            if (! curl_setopt_array($curl, $options) || curl_exec($curl) === false) {
                throw new RuntimeException('network_failed');
            }

            return (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        } catch (\Throwable) {
            throw new RuntimeException('network_failed');
        } finally {
            curl_close($curl);
        }
    }
}
