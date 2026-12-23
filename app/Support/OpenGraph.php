<?php

declare(strict_types=1);

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;
use GuzzleHttp\Psr7\Exception\MalformedUriException;
use GuzzleHttp\Psr7\UriResolver;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Support\Str;

class OpenGraph
{
    /** @return array{title: ?string, description: ?string, image: ?string} */
    public function parse(string $html, string $baseUrl): array
    {
        $previous = libxml_use_internal_errors(true);
        $document = new DOMDocument;
        // Without the prolog libxml reads the bytes as ISO-8859-1.
        $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($document);

        return [
            'title' => $this->clean($this->meta($xpath, 'og:title', 'twitter:title')
                ?? $document->getElementsByTagName('title')->item(0)?->textContent, 120),
            'description' => $this->clean($this->meta($xpath, 'og:description', 'twitter:description', 'description'), 2000),
            'image' => $this->absoluteUrl($this->meta($xpath, 'og:image', 'og:image:secure_url', 'og:image:url', 'twitter:image'), $baseUrl),
        ];
    }

    private function clean(?string $text, int $limit): ?string
    {
        // The parser has decoded once; many sites encode their tags twice.
        $text = Str::squish(html_entity_decode($text ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return $text === '' ? null : mb_substr($text, 0, $limit);
    }

    private function absoluteUrl(?string $url, string $baseUrl): ?string
    {
        if ($url === null) {
            return null;
        }

        try {
            $resolved = UriResolver::resolve(Utils::uriFor($baseUrl), Utils::uriFor($url));
        } catch (MalformedUriException) {
            return null;
        }

        return in_array($resolved->getScheme(), ['http', 'https'], true) ? (string) $resolved : null;
    }

    /** The content of the first of these meta tags that the page has, in the order given. */
    private function meta(DOMXPath $xpath, string ...$keys): ?string
    {
        $found = [];

        foreach ($xpath->query('//meta[@content]') ?: [] as $meta) {
            if ($meta instanceof DOMElement) {
                $key = strtolower($meta->getAttribute('property') ?: $meta->getAttribute('name'));
                $content = trim($meta->getAttribute('content'));

                // A blank tag must not block the next fallback.
                if ($content !== '') {
                    $found[$key] ??= $content;
                }
            }
        }

        foreach ($keys as $key) {
            if (isset($found[$key])) {
                return $found[$key];
            }
        }

        return null;
    }
}
