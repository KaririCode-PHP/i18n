<?php

declare(strict_types=1);

namespace KaririCode\I18n\Detector;

use KaririCode\I18n\Contract\LocaleDetector;
use KaririCode\I18n\Exception\InvalidLocaleException;
use KaririCode\I18n\ValueObject\Locale;

// ── Detector: UrlDetector ────────────────────────────────────────────

/**
 * Detects locale from URL path prefix or query string parameter.
 *
 * Handles:
 *   /pt-BR/dashboard  → "pt-BR"  (context key: "path")
 *   /en/about         → "en"
 *   ?lang=pt-BR       → "pt-BR"  (context key: "query.lang")
 *
 * Highest priority in the chain (10) — explicit user intent.
 */
final class UrlDetector implements LocaleDetector
{
    /** @var array<string, true> lowercase tag index */
    private readonly array $supportedIndex;

    /**
     * @param list<string> $supportedTags Accepted locale tags
     * @param string       $queryParam    Query parameter name (default "lang")
     */
    public function __construct(
        array $supportedTags,
        private readonly string $queryParam = 'lang',
    ) {
        $index = [];
        foreach ($supportedTags as $tag) {
            $index[strtolower(str_replace('_', '-', $tag))] = true;
        }
        $this->supportedIndex = $index;
    }

    #[\Override]
    public function detect(array $context): ?Locale
    {
        // 1. URL path prefix: /en-US/...  or  /pt-BR/...
        $path = $context['path'] ?? $context['request_uri'] ?? null;
        if (is_string($path)) {
            if (preg_match('#^/([a-zA-Z]{2,8}(?:-[a-zA-Z0-9]{1,8})*)(/|$)#', $path, $m) === 1) {
                $tag = $m[1];
                if (isset($this->supportedIndex[strtolower($tag)])) {
                    try {
                        return Locale::of($tag);
                    } catch (InvalidLocaleException) {
                        // malformed — continue
                    }
                }
            }
        }

        // 2. Query string: ?lang=pt-BR
        $query = $context['query'] ?? null;
        $queryLocale = (is_array($query) ? ($query[$this->queryParam] ?? null) : null)
            ?? $context[$this->queryParam]
            ?? null;

        if (is_string($queryLocale) && $queryLocale !== '') {
            try {
                $locale = Locale::of($queryLocale);
                if (isset($this->supportedIndex[strtolower($locale->tag)])) {
                    return $locale;
                }
            } catch (InvalidLocaleException) {
                // malformed — continue
            }
        }

        return null;
    }

    #[\Override]
    public function priority(): int
    {
        return 10;
    }
}
