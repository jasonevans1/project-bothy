<?php

namespace App\Actions;

use App\Models\Member;
use App\Support\OpenGraph;
use App\Support\SafeFetch;
use Illuminate\Support\Facades\RateLimiter;

class FetchLinkPreview
{
    public function __construct(private SafeFetch $safeFetch, private OpenGraph $openGraph) {}

    /** @return array{title: ?string, description: ?string, image: ?string}|null */
    public function handle(Member $member, string $url): ?array
    {
        $key = "link-preview:{$member->id}";

        if (RateLimiter::tooManyAttempts($key, 20)) {
            return null;
        }

        RateLimiter::increment($key, 60);

        $page = $this->safeFetch->get($url, 1024 * 1024);

        if (! $page || ! in_array($page['type'], ['text/html', 'application/xhtml+xml'], true)) {
            return null;
        }

        $preview = $this->openGraph->parse($page['body'], $page['url']);

        return array_filter($preview) === [] ? null : $preview;
    }
}
