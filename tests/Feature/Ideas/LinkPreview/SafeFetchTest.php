<?php

use App\Support\SafeFetch;
use GuzzleHttp\TransferStats;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

require_once __DIR__.'/fake_dns.php';

test('it fetches a public http or https page and returns its final url, media type and body', function (string $url) {
    Http::fake(['*' => Http::response('<p>hi</p>', 200, ['Content-Type' => 'Text/HTML; charset=UTF-8'])]);

    $result = (new SafeFetch(fn (string $host): array => ['93.184.216.34']))->get($url, 1000);

    expect($result)->toBe(['url' => $url, 'type' => 'text/html', 'body' => '<p>hi</p>']);
})->with(['http://example.com/a?b=1', 'https://example.com/a']);

test('it refuses private, loopback, link-local, metadata, CGNAT and IPv4-mapped private addresses, as IP literals or via DNS', function (string $url, array $dns) {
    Http::fake(['*' => Http::response('secret')]);

    expect((new SafeFetch(fn (string $host): array => $dns))->get($url, 1000))->toBeNull();
    Http::assertNothingSent();
})->with(function () {
    $ips = [
        '0.0.0.0', '10.0.0.5', '127.0.0.1', '169.254.169.254', '100.64.0.1', '192.168.1.1', '224.0.0.1',
        '::', '::1', 'fd00::1', 'fe80::1', 'fec0::1', 'ff02::1', '::7f00:1', '::ffff:127.0.0.1', '::ffff:169.254.169.254',
        '64:ff9b::7f00:1', '64:ff9b:1::7f00:1', '2002:7f00:1::1',
    ];

    foreach ($ips as $ip) {
        yield "literal {$ip}" => ['http://'.(str_contains($ip, ':') ? "[{$ip}]" : $ip).'/', []];
        yield "dns {$ip}" => ['http://internal.example.com/', [$ip]];
    }

    yield 'one public and one private address' => ['http://mixed.example.com/', ['93.184.216.34', '10.0.0.5']];
    yield 'resolves to nothing' => ['http://nothing.example.com/', []];
    yield 'resolver returns junk' => ['http://junk.example.com/', ['not-an-ip']];
});

test('it refuses other schemes, credentials in the url, ports other than 80 and 443, and odd host forms', function (string $url) {
    Http::fake(['*' => Http::response('secret')]);
    $lookups = 0;
    $resolve = function (string $host) use (&$lookups): array {
        $lookups++;

        return ['93.184.216.34'];
    };

    expect((new SafeFetch($resolve))->get($url, 1000))->toBeNull()
        ->and($lookups)->toBe(0);
    Http::assertNothingSent();
})->with([
    'ftp://example.com/', 'file:///etc/passwd', 'gopher://example.com/', '//example.com/', 'example.com', 'http://', '',
    'http://user@example.com/', 'http://user:pass@example.com/', 'http://:pass@example.com/', 'http://evil.com\@127.0.0.1/',
    'http://example.com:8080/', 'https://example.com:22/', 'http://example.com:0/',
    'http://2130706433/', 'http://0x7f.1/', 'http://127.1/', 'http://0177.0.0.1/', 'http://1.0x7f/',
    'http://localhost/', 'http://intranet/', 'http://example.com./', 'http://exämple.com/', 'http://exa%6dple.com/', 'http://[example.com]/',
]);

test('it follows up to three redirects and re-checks every hop, refusing a redirect to a private address', function () {
    Http::fake([
        'http://example.com/start' => Http::response('', 301, ['Location' => 'https://www.example.com/a/b']),
        'https://www.example.com/a/b' => Http::response('', 302, ['Location' => '../c']),
        'https://www.example.com/c' => Http::response('', 307, ['Location' => '//other.example.com/end']),
        'https://other.example.com/end' => Http::response('done', 200, ['Content-Type' => 'text/html']),
        'http://example.com/to-loopback' => Http::response('', 303, ['Location' => 'http://[::1]/']),
        'http://example.com/to-internal' => Http::response('', 308, ['Location' => 'http://internal.example.com/']),
        'http://example.com/nowhere' => Http::response('', 302),
        '*' => Http::response('secret'),
    ]);
    $fetch = new SafeFetch(fn (string $host): array => $host === 'internal.example.com' ? ['10.0.0.5'] : ['93.184.216.34']);

    expect($fetch->get('http://example.com/start', 1000))
        ->toBe(['url' => 'https://other.example.com/end', 'type' => 'text/html', 'body' => 'done'])
        ->and($fetch->get('http://example.com/to-loopback', 1000))->toBeNull()
        ->and($fetch->get('http://example.com/to-internal', 1000))->toBeNull()
        ->and($fetch->get('http://example.com/nowhere', 1000))->toBeNull();

    Http::assertSentCount(7);
});

test('it gives up after more than three redirects', function () {
    Http::fake([
        'http://example.com/1' => Http::response('', 302, ['Location' => '/2']),
        'http://example.com/2' => Http::response('', 302, ['Location' => '/3']),
        'http://example.com/3' => Http::response('', 302, ['Location' => '/4']),
        'http://example.com/4' => Http::response('', 302, ['Location' => '/5']),
        '*' => Http::response('too far'),
    ]);

    expect((new SafeFetch(fn (string $host): array => ['93.184.216.34']))->get('http://example.com/1', 1000))->toBeNull();
    Http::assertSentCount(4);
});

test('it returns null when the body is over the byte cap, by Content-Length or by actual size, and for compressed responses', function () {
    $options = [];
    Http::fake([
        'http://example.com/declared' => Http::response('x', 200, ['Content-Length' => '11']),
        'http://example.com/actual' => Http::response(str_repeat('x', 11)),
        'http://example.com/gzip' => Http::response('x', 200, ['Content-Encoding' => 'gzip']),
        'http://example.com/identity' => Http::response('x', 200, ['Content-Encoding' => 'identity']),
        'http://example.com/exact' => function (Request $request, array $seen) use (&$options) {
            $options = $seen;

            return Http::response(str_repeat('x', 10), 200, ['Content-Length' => '10']);
        },
    ]);
    $fetch = new SafeFetch(fn (string $host): array => ['93.184.216.34']);

    expect($fetch->get('http://example.com/declared', 10))->toBeNull()
        ->and($fetch->get('http://example.com/actual', 10))->toBeNull()
        ->and($fetch->get('http://example.com/gzip', 10))->toBeNull()
        ->and($fetch->get('http://example.com/identity', 10))->not->toBeNull()
        ->and($fetch->get('http://example.com/exact', 10))->not->toBeNull()
        ->and($options['decode_content'])->toBeFalse()
        // The transfer itself is aborted as soon as more than the cap has arrived.
        ->and(fn () => $options['progress'](0, 10))->not->toThrow(RuntimeException::class)
        ->and(fn () => $options['progress'](0, 11))->toThrow(RuntimeException::class);
});

test('it pins the connection to the checked IP, disables proxies and redirects, and never sets stream', function (string $url, string $ip, string $pin) {
    $options = [];
    $agent = null;
    Http::fake(function (Request $request, array $seen) use (&$options, &$agent) {
        $options = $seen;
        $agent = $request->header('User-Agent');

        return Http::response('ok');
    });

    expect((new SafeFetch(fn (string $host): array => [$ip]))->get($url, 1000))->not->toBeNull()
        ->and($options['curl'][CURLOPT_RESOLVE])->toBe([$pin])
        ->and($options['proxy'])->toBe('')
        ->and($options['allow_redirects'])->toBeFalse()
        ->and($options)->not->toHaveKey('stream')
        ->and($options['timeout'])->toBeGreaterThan(0)->toBeLessThanOrEqual(5)
        ->and($options['connect_timeout'])->toBeGreaterThan(0)->toBeLessThanOrEqual(5)
        ->and($agent)->toBe(['Bothy link preview']);
})->with([
    'https' => ['https://example.com/a', '93.184.216.34', 'example.com:443:93.184.216.34'],
    'http' => ['http://example.com/a', '93.184.216.34', 'example.com:80:93.184.216.34'],
    'explicit port' => ['http://example.com:443/a', '93.184.216.34', 'example.com:443:93.184.216.34'],
    'IPv6' => ['https://example.com/a', '2606:2800:220:1:248:1893:25c8:1946', 'example.com:443:[2606:2800:220:1:248:1893:25c8:1946]'],
]);

test('it returns null on timeouts, connection errors and an exhausted deadline', function () {
    $public = fn (string $host): array => ['93.184.216.34'];
    Http::fake([
        'http://example.com/down' => Http::failedConnection(),
        'http://example.com/broken' => fn () => throw new RuntimeException('boom'),
        'http://example.com/bad-redirect' => Http::response('', 302, ['Location' => 'http:///']),
        '*' => Http::response('ok'),
    ]);
    $fetch = new SafeFetch($public);

    expect($fetch->get('http://example.com/down', 1000))->toBeNull()
        ->and($fetch->get('http://example.com/broken', 1000))->toBeNull()
        ->and($fetch->get('http://example.com/bad-redirect', 1000))->toBeNull()
        ->and((new SafeFetch(fn (string $host): array => throw new RuntimeException('dns')))->get('http://example.com/', 1000))->toBeNull();

    Http::fake(['*' => Http::response('ok')]);
    $sent = count(Http::recorded());

    expect((new SafeFetch($public, budget: 0.0))->get('http://example.com/', 1000))->toBeNull();

    // A lookup that eats the whole budget leaves no time for the request.
    $slow = function (string $host): array {
        usleep(150_000);

        return ['93.184.216.34'];
    };

    expect((new SafeFetch($slow, budget: 0.2))->get('http://example.com/', 1000))->toBeNull()
        ->and(count(Http::recorded()))->toBe($sent);
});

test('it returns null for error pages, so a dead link is never previewed', function (int $status) {
    Http::fake(['*' => Http::response('<title>404 Not Found</title>', $status, ['Content-Type' => 'text/html'])]);

    expect((new SafeFetch(fn (string $host): array => ['93.184.216.34']))->get('https://example.com/gone', 1000))->toBeNull();
})->with([204, 304, 404, 410, 500, 503]);

test('it follows every redirect status, and no other status that happens to carry a Location', function (int $status, bool $followed) {
    Http::fake([
        'http://example.com/start' => Http::response('', $status, ['Location' => '/end']),
        'http://example.com/end' => Http::response('done'),
    ]);

    $result = (new SafeFetch(fn (string $host): array => ['93.184.216.34']))->get('http://example.com/start', 1000);

    expect($result['body'] ?? null)->toBe($followed ? 'done' : null);
})->with([
    [300, false], [301, true], [302, true], [303, true], [304, false],
    [306, false], [307, true], [308, true], [309, false],
]);

test('it reads the scheme, encoding and media type leniently, and ignores an unreadable Content-Length', function () {
    Http::fake(['*' => Http::response('ok', 200, [
        'Content-Type' => 'Text/HTML ; charset=UTF-8',
        'Content-Encoding' => 'Identity',
        'Content-Length' => 'abc',
    ])]);

    $result = (new SafeFetch(fn (string $host): array => ['93.184.216.34']))->get('HTTP://example.com/', 1000);

    expect($result)->toMatchArray(['type' => 'text/html', 'body' => 'ok']);
});

test('it fetches public IP literals without a lookup or a pin', function (string $url) {
    $options = [];
    Http::fake(function (Request $request, array $seen) use (&$options) {
        $options = $seen;

        return Http::response('ok');
    });
    $fetch = new SafeFetch(fn (string $host): array => throw new RuntimeException('no lookup expected'));

    expect($fetch->get($url, 1000))->not->toBeNull()
        ->and($options['curl'])->toBe([]);
})->with(['http://93.184.216.34/', 'https://[2606:4700:4700::1111]/', 'https://[2606:4700:4700::]/']);

test('it judges an IPv4-mapped address by the IPv4 address inside it', function () {
    Http::fake(['*' => Http::response('ok')]);

    expect((new SafeFetch(fn (string $host): array => ['::ffff:93.184.216.34']))->get('http://example.com/', 1000))
        ->not->toBeNull();
});

test('it refuses mapped multicast and IPv4-compatible addresses', function (string $ip) {
    Http::fake(['*' => Http::response('secret')]);

    expect((new SafeFetch(fn (string $host): array => [$ip]))->get('http://example.com/', 1000))->toBeNull();
    Http::assertNothingSent();
})->with(['::ffff:224.0.0.1', '::5db8:d822']);

test('it does not even look the host up once the budget is spent', function () {
    $lookups = 0;
    $fetch = new SafeFetch(function (string $host) use (&$lookups): array {
        $lookups++;

        return ['93.184.216.34'];
    }, budget: 0.0);

    expect($fetch->get('http://example.com/', 1000))->toBeNull()
        ->and($lookups)->toBe(0);
});

test('it still makes the request when well under a second of budget is left', function () {
    Http::fake(['*' => Http::response('ok')]);

    expect((new SafeFetch(fn (string $host): array => ['93.184.216.34'], budget: 0.8))->get('http://example.com/', 1000))
        ->not->toBeNull();
});

test('it discards a response from any address other than the one it checked', function (string $connected, bool $accepted) {
    Http::fake(['*' => Http::response('ok')]);
    // Laravel hands the transfer stats to this callback and keeps what it returns.
    Http::globalOptions(['on_stats' => fn (TransferStats $stats): TransferStats => new TransferStats(
        $stats->getRequest(),
        $stats->getResponse(),
        handlerStats: ['primary_ip' => $connected],
    )]);

    $result = (new SafeFetch(fn (string $host): array => ['93.184.216.34']))->get('http://example.com/', 1000);

    expect($result !== null)->toBe($accepted);
})->with([
    'the checked address' => ['93.184.216.34', true],
    'another address' => ['10.0.0.5', false],
]);

test('without an injected resolver it connects to the address in the DNS records', function (array $records, string $pin) {
    $GLOBALS['safeFetchDnsRecords'] = $records;
    $options = [];
    Http::fake(function (Request $request, array $seen) use (&$options) {
        $options = $seen;

        return Http::response('ok');
    });

    try {
        expect((new SafeFetch)->get('http://example.com/', 1000))->not->toBeNull()
            ->and($options['curl'][CURLOPT_RESOLVE])->toBe([$pin]);
    } finally {
        unset($GLOBALS['safeFetchDnsRecords']);
    }
})->with([
    'A record, after one with no address' => [
        [['type' => 'A'], ['type' => 'A', 'ip' => '93.184.216.34']],
        'example.com:80:93.184.216.34',
    ],
    'AAAA record' => [
        [['type' => 'AAAA', 'ipv6' => '2606:4700:4700::1111']],
        'example.com:80:[2606:4700:4700::1111]',
    ],
]);
