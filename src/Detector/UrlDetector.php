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
    /** A path that starts with a language tag segment: /pt-BR/… or /en. */
    private const string PATH_PREFIX = '#^/([a-zA-Z]{2,8}(?:-[a-zA-Z0-9]{1,8})*)(?:/|\z)#';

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
        // 2. Query string: ?lang=pt-BR
        return $this->fromPath($context['path'] ?? $context['request_uri'] ?? null)
            ?? $this->fromQuery(self::queryValue($context, $this->queryParam));
    }

    private function fromPath(mixed $path): ?Locale
    {
        if (!is_string($path) || preg_match(self::PATH_PREFIX, $path, $match) !== 1) {
            return null;
        }

        return isset($this->supportedIndex[strtolower($match[1])]) ? self::locale($match[1]) : null;
    }

    private function fromQuery(mixed $value): ?Locale
    {
        if (!is_string($value) || $value === '') {
            return null;
        }

        $locale = self::locale($value);

        return $locale !== null && isset($this->supportedIndex[strtolower($locale->tag)]) ? $locale : null;
    }

    /**
     * The query parameter, from a "query" map or, failing that, from the
     * context bag itself.
     *
     * @param array<string, mixed> $context
     */
    private static function queryValue(array $context, string $parameter): mixed
    {
        if (isset($context['query']) && is_array($context['query']) && isset($context['query'][$parameter])) {
            return $context['query'][$parameter];
        }

        return $context[$parameter] ?? null;
    }

    /**
     * The locale of a tag, or null when the tag is malformed.
     */
    private static function locale(string $tag): ?Locale
    {
        try {
            return Locale::of($tag);
        } catch (InvalidLocaleException) {
            return null;
        }
    }

    #[\Override]
    public function priority(): int
    {
        return 10;
    }
}
