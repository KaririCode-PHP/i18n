<?php

declare(strict_types=1);

namespace KaririCode\I18n\ValueObject;

use KaririCode\I18n\Exception\InvalidTranslationKeyException;

// ── ValueObject: TranslationKey ──────────────────────────────────────

/**
 * Validated dot-notation translation key.
 *
 * "validators.email.invalid" → segments ["validators", "email", "invalid"]
 *
 * Keys are case-sensitive and kept exactly as given. Limits guard
 * against pathological input: at most 10 segments and 256 bytes.
 * A public utility for tooling (audits, key extraction); the
 * translation path itself accepts plain strings for speed.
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
            throw InvalidTranslationKeyException::empty();
        }

        if (strlen($key) > self::MAX_LENGTH) {
            throw InvalidTranslationKeyException::tooLong($key, self::MAX_LENGTH);
        }

        $segments = array_values(array_filter(explode('.', $key), static fn(string $s): bool => $s !== ''));

        if (count($segments) > self::MAX_DEPTH) {
            throw InvalidTranslationKeyException::tooDeep($key, self::MAX_DEPTH);
        }

        return new self($key, $domain, $segments);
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
