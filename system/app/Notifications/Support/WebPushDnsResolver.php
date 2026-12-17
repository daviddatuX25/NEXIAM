<?php

declare(strict_types=1);

namespace App\Notifications\Support;

use RuntimeException;

class WebPushDnsResolver
{
    /**
     * @return list<string>
     */
    public function resolve(string $host): array
    {
        if (! function_exists('dns_get_record') || ! defined('DNS_A') || ! defined('DNS_AAAA')) {
            throw new RuntimeException('push_destination_dns_unavailable');
        }

        try {
            $records = dns_get_record($host, DNS_A | DNS_AAAA);
        } catch (\Throwable) {
            throw new RuntimeException('push_destination_dns_failed');
        }

        if (! is_array($records) || $records === []) {
            throw new RuntimeException('push_destination_dns_failed');
        }

        $addresses = [];
        foreach ($records as $record) {
            if (($record['type'] ?? null) === 'A' && isset($record['ip']) && is_string($record['ip'])) {
                $addresses[] = $record['ip'];
            } elseif (($record['type'] ?? null) === 'AAAA' && isset($record['ipv6']) && is_string($record['ipv6'])) {
                $addresses[] = $record['ipv6'];
            }
        }

        if ($addresses === []) {
            throw new RuntimeException('push_destination_dns_failed');
        }

        return array_values(array_unique($addresses));
    }
}
