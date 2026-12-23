<?php

namespace App\Support;

use Closure;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\HttpFoundation\IpUtils;
use Throwable;

class SafeFetch
{
    // At least two ASCII labels, the last starting with a letter, so curl can't read it as a numeric IP.
    private const HOSTNAME = '/^(?:[a-z0-9-]+\.)+[a-z][a-z0-9-]*$/iD';

    /**
     * @param  (Closure(string): list<string>)|null  $resolve
     */
    public function __construct(private ?Closure $resolve = null, private float $budget = 5.0) {}

    /** @return array{url: string, type: string, body: string}|null */
    public function get(string $url, int $maxBytes): ?array
    {
        // A preview is a nicety: any failure, whatever its cause, just means "no result".
        try {
            $deadline = hrtime(true) + (int) ($this->budget * 1e9);

            for ($redirects = 0; $redirects <= 3; $redirects++) {
                $response = $this->send($url, $maxBytes, $deadline);

                if (! $response) {
                    return null;
                }

                if (! in_array($response->status(), [301, 302, 303, 307, 308], true)) {
                    // A compressed body could expand far past the cap, and we never ask for one.
                    // Only a plain 200 is a page worth previewing: a 404's "Not Found" title is not.
                    if ($response->status() !== 200
                        || ! in_array(strtolower($response->header('Content-Encoding')), ['', 'identity'], true)
                        || (int) $response->header('Content-Length') > $maxBytes
                        || strlen($response->body()) > $maxBytes) {
                        return null;
                    }

                    return [
                        'url' => $url,
                        'type' => strtolower(trim(explode(';', $response->header('Content-Type'))[0])),
                        'body' => $response->body(),
                    ];
                }

                $location = $response->header('Location');

                if ($location === '') {
                    return null;
                }

                $url = (string) UriResolver::resolve(new Uri($url), new Uri($location));
            }

            return null;
        } catch (Throwable) {
            return null;
        }
    }

    /** One hop: check the URL and every address behind it, then request it. */
    private function send(string $url, int $maxBytes, int $deadline): ?Response
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = $parts['host'] ?? '';

        if (! in_array($scheme, ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['pass'])
            || ! in_array($parts['port'] ?? 80, [80, 443], true)) {
            return null;
        }

        if ($deadline - hrtime(true) < 0.1e9) {
            return null;
        }

        $literal = str_starts_with($host, '[') ? substr($host, 1, -1) : $host;
        $isLiteral = (bool) filter_var($literal, FILTER_VALIDATE_IP);

        if ($isLiteral) {
            $ips = [$literal];
        } elseif (preg_match(self::HOSTNAME, $host)) {
            $ips = ($this->resolve ?? $this->lookup(...))($host);
        } else {
            return null;
        }

        if ($ips === [] || ! array_all($ips, $this->isPublic(...))) {
            return null;
        }

        // Checked after the lookup, which can't be bounded. Never pass 0: curl reads that as "no timeout".
        $remaining = ($deadline - hrtime(true)) / 1e9;

        if ($remaining < 0.1) {
            return null;
        }

        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
        $pinned = str_contains($ips[0], ':') ? "[{$ips[0]}]" : $ips[0];

        $response = Http::withUserAgent('Bothy link preview')->withOptions([
            // Connect to the address we checked, so a second DNS answer can't redirect us.
            // An IP literal needs no pin (and curl can't parse one with colons as a host).
            'curl' => $isLiteral ? [] : [CURLOPT_RESOLVE => ["{$host}:{$port}:{$pinned}"]],
            // Through a proxy, the proxy does the DNS and the pin means nothing.
            'proxy' => '',
            'timeout' => $remaining,
            'connect_timeout' => $remaining,
            // No 'stream' option: Guzzle would switch to a handler that ignores 'curl'.
            'allow_redirects' => false,
            'decode_content' => false,
            'progress' => function (int $total, int $downloaded) use ($maxBytes): void {
                if ($downloaded > $maxBytes) {
                    throw new RuntimeException('Response is over the byte cap.');
                }
            },
        ])->get($url);

        $connected = $response->handlerStats()['primary_ip'] ?? '';

        return $connected === '' || inet_pton($connected) === inet_pton($ips[0]) ? $response : null;
    }

    /** @return list<string> */
    private function lookup(string $host): array
    {
        // dns_get_record() warns on failure, which Laravel would turn into an exception.
        $records = @dns_get_record($host, DNS_A | DNS_AAAA) ?: [];

        return array_values(array_filter(array_map(
            fn (array $record): mixed => $record['ip'] ?? $record['ipv6'] ?? null,
            $records,
        ), is_string(...)));
    }

    private function isPublic(string $ip): bool
    {
        if (! filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }

        $packed = (string) inet_pton($ip);

        // IPv4-mapped IPv6 (::ffff:a.b.c.d) connects over IPv4, so judge the IPv4 address.
        if (str_starts_with($packed, str_repeat("\0", 10)."\xff\xff")) {
            $ip = (string) inet_ntop(substr($packed, 12));
            $packed = substr($packed, 12);
        }

        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE)) {
            return false;
        }

        // What the filter lets through: multicast, and IPv6 ranges that are local or embed an IPv4 address.
        $blocked = strlen($packed) === 4
            ? ['224.0.0.0/4']
            : ['ff00::/8', 'fec0::/10', '::/96', '64:ff9b::/96', '64:ff9b:1::/48', '2002::/16'];

        return ! IpUtils::checkIp($ip, $blocked);
    }
}
