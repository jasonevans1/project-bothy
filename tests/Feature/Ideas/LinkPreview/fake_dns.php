<?php

namespace App\Support;

/**
 * Stands in for PHP's dns_get_record() inside App\Support while a test has set records,
 * so SafeFetch's own lookup can run without the network.
 */
function dns_get_record(string $hostname, int $type): array|false
{
    $records = $GLOBALS['safeFetchDnsRecords'] ?? null;

    if ($records === null) {
        return \dns_get_record($hostname, $type);
    }

    $wanted = ['A' => DNS_A, 'AAAA' => DNS_AAAA];

    return array_values(array_filter($records, fn (array $record): bool => (bool) ($type & $wanted[$record['type']])));
}
