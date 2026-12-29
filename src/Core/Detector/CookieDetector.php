<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core\Detector;

use KaririCode\I18n\Contract\LocaleDetector;
use KaririCode\I18n\Exception\InvalidLocaleException;
use KaririCode\I18n\ValueObject\Locale;

// ── Detector: CookieDetector ─────────────────────────────────────────

/**
 * Detects the locale from a cookie (context key "cookies" or "cookie"). A
 * cookie is user-controlled input: when a supported set is given, a value
 * outside it is "no opinion" instead of a locale that would be rejected
 * later; an empty set accepts any well-formed tag.
 *
 * Preconditions: the cookie bag maps names to strings.
 *
 * Thread-safety: immutable after construction.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Detector\CookieDetector;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $detector = new CookieDetector('locale', [Locale::of('en'), Locale::of('pt-BR')]);
 *
 * assert($detector->detect(['cookies' => ['locale' => 'pt-BR']])?->tag === 'pt-BR');
 * assert($detector->detect(['cookies' => ['locale' => 'ru']]) === null);
 * ```
 *
 * References: SPEC-I18N-003; Spec V4.3.3 §5, §20.1 (input is hostile until
 * validated). ARFA 1.3 P4: a context bag. Priority 40.
 *
 * @see https://www.rfc-editor.org/rfc/rfc6265
 *
 * @api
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
        /** @var mixed $cookies Psalm reports MixedAssignment for any mixed value, even one narrowed next; the context bag is untyped and narrowed below (E-077). */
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
