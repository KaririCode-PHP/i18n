<?php

declare(strict_types=1);

namespace KaririCode\I18n\Detector;

use KaririCode\I18n\Contract\LocaleDetector;
use KaririCode\I18n\Exception\InvalidLocaleException;
use KaririCode\I18n\ValueObject\Locale;

// ── Detector: CookieDetector ─────────────────────────────────────────

/**
 * Detects the locale from a cookie (context key "cookies" or "cookie").
 *
 * A cookie is user-controlled input: when a supported set is given, a
 * value outside it yields "no opinion" instead of a locale that would
 * later be rejected. An empty set accepts any well-formed tag.
 * Priority 40 — after URL and Accept-Language.
 */
final class CookieDetector implements LocaleDetector
{
    /** @var array<string, true> supported tags and languages */
    private readonly array $accepted;

    /**
     * @param list<Locale> $supportedLocales empty = accept any well-formed tag
     */
    public function __construct(
        private readonly string $cookieName = 'locale',
        array $supportedLocales = [],
    ) {
        $accepted = [];
        foreach ($supportedLocales as $locale) {
            $accepted[$locale->tag] = true;
        }
        $this->accepted = $accepted;
    }

    #[\Override]
    public function detect(array $context): ?Locale
    {
        /** @var mixed $cookies the context bag is untyped; narrowed below. */
        $cookies = $context['cookies'] ?? $context['cookie'] ?? null;
        $value = is_array($cookies) ? ($cookies[$this->cookieName] ?? null) : null;

        if (!is_string($value) || $value === '') {
            return null;
        }

        try {
            $locale = Locale::of($value);
        } catch (InvalidLocaleException) {
            return null;
        }

        return $this->accepts($locale) ? $locale : null;
    }

    private function accepts(Locale $locale): bool
    {
        return $this->accepted === []
            || isset($this->accepted[$locale->tag])
            || isset($this->accepted[$locale->language]);
    }

    #[\Override]
    public function priority(): int
    {
        return 40;
    }
}
