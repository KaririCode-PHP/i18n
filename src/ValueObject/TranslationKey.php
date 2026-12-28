<?php

declare(strict_types=1);

namespace KaririCode\I18n\ValueObject;

use KaririCode\I18n\Exception\TranslationKeyTooLongException;
use KaririCode\I18n\Exception\TranslationKeyTooDeepException;
use KaririCode\I18n\Exception\EmptyTranslationKeyException;
use KaririCode\I18n\Exception\InvalidTranslationKeyException;

// ── ValueObject: TranslationKey ──────────────────────────────────────

/**
 * A validated dot-notation translation key ("validators.email.invalid" has
 * the segments validators, email, invalid). Keys are case-sensitive and kept
 * as given; at most 10 segments and 256 bytes guard against pathological
 * input. A utility for tooling (audits, key extraction): the translation
 * path accepts plain strings.
 *
 * Preconditions: built through of(); an empty, too long or too deep key
 * raises InvalidTranslationKeyException (9133–9135).
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\ValueObject\TranslationKey;
 *
 * $key = TranslationKey::of('validators.email.invalid', 'validation');
 *
 * assert($key->depth() === 3 && $key->segments[1] === 'email');
 * assert($key->cacheKey() === 'validation:validators.email.invalid');
 * ```
 *
 * References: ADR-I18N-002; Spec V4.3.3 §5.2. ARFA 1.3 P1: an immutable
 * value.
 *
 * @see https://unicode.org/reports/tr35/
 *
 * @api
 */
final readonly class TranslationKey
{
    private const int MAX_DEPTH = 10;
    private const int MAX_LENGTH = 256;

    /**
     * @param list<string> $segments
     */
    private function __construct(
        public string $raw,
        public string $domain,
        public array $segments,
    ) {}

    /**
     * @throws InvalidTranslationKeyException on an empty, too long or too deep key
     */
    public static function of(string $key, string $domain = 'messages'): self
    {
        if ($key === '') {
            throw EmptyTranslationKeyException::given();
        }

        if (strlen($key) > self::MAX_LENGTH) {
            throw TranslationKeyTooLongException::beyond(self::MAX_LENGTH);
        }

        $segments = array_values(array_filter(explode('.', $key), static fn(string $s): bool => $s !== ''));

        if (count($segments) > self::MAX_DEPTH) {
            throw TranslationKeyTooDeepException::beyond(self::MAX_DEPTH);
        }

        return new self(raw: $key, domain: $domain, segments: $segments);
    }

    public function depth(): int
    {
        return count($this->segments);
    }

    /**
     * Cache-safe "domain:key" representation for use as an array key.
     */
    public function cacheKey(): string
    {
        return $this->domain . ':' . $this->raw;
    }

    public function equals(self $other): bool
    {
        return $this->domain === $other->domain && $this->raw === $other->raw;
    }

    public function __toString(): string
    {
        return $this->raw;
    }
}
