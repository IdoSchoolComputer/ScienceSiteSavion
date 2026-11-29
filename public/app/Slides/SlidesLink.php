<?php
declare(strict_types=1);

namespace App\Slides;

/** Accepts any normal Google Slides link and keeps only the deck ID. We build the URLs ourselves. */
final class SlidesLink
{
    private function __construct(public readonly string $id, public readonly bool $published)
    {
    }

    public static function parse(string $link): ?self
    {
        // Phones often paste invisible direction marks around links.
        $link = trim((string) preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u', '', $link));
        if ($link === '') {
            return null;
        }
        if (!preg_match('#^[a-z]+://#i', $link)) {
            $link = 'https://' . $link;
        }
        $parts = parse_url($link);
        if (
            !is_array($parts)
            || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || strtolower($parts['host'] ?? '') !== 'docs.google.com'
            || isset($parts['user'])
        ) {
            return null;
        }
        $pattern = '#^(?:/a/[^/]+)?/presentation(?:/u/\d+)?/d/(?:(e)/)?([A-Za-z0-9_-]{20,200})(?:/|$)#';
        if (!preg_match($pattern, $parts['path'] ?? '', $match)) {
            return null;
        }
        return new self($match[2], $match[1] === 'e');
    }

    public static function fromStored(string $id, bool $published): self
    {
        return new self($id, $published);
    }

    public function embedUrl(): string
    {
        return $this->base() . '/embed?hl=he';
    }

    public function openUrl(): string
    {
        return $this->base() . ($this->published ? '/pub?hl=he' : '/preview?hl=he');
    }

    private function base(): string
    {
        return 'https://docs.google.com/presentation/d/' . ($this->published ? 'e/' : '') . $this->id;
    }
}
