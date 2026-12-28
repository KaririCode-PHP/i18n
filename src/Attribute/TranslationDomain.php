<?php

declare(strict_types=1);

namespace KaririCode\I18n\Attribute;

// ── Attribute: TranslationDomain ─────────────────────────────────────

/**
 * Binds a class to the translation domain its messages live in, so a
 * container or a tool can hand it a translator scoped with withDomain().
 * Nothing in this package reads it.
 *
 * Preconditions: `$domain` names a domain present in the catalogs.
 *
 * Thread-safety: an immutable attribute instance.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Attribute\TranslationDomain;
 *
 * #[TranslationDomain('emails')]
 * final class WelcomeEmail {}
 *
 * $attribute = new ReflectionClass(WelcomeEmail::class)->getAttributes(TranslationDomain::class)[0];
 *
 * assert($attribute->newInstance()->domain === 'emails');
 * ```
 *
 * References: ADR-I18N-005; Spec V4.3.3 §5. ARFA 1.3 P1: an immutable
 * value.
 *
 * @see https://www.php.net/manual/en/language.attributes.overview.php
 *
 * @api
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class TranslationDomain
{
    public function __construct(
        public string $domain,
    ) {}
}
