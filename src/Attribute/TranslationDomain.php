<?php

declare(strict_types=1);

namespace KaririCode\I18n\Attribute;

// ── Attribute: TranslationDomain ─────────────────────────────────────

/**
 * Binds a class to a specific translation domain.
 *
 * When a Translator is injected into a class decorated with this
 * attribute, the DI container automatically calls withDomain().
 *
 * ```php
 * #[TranslationDomain('emails')]
 * final readonly class WelcomeEmailBuilder
 * {
 *     public function __construct(private readonly Translator $t) {}
 * }
 * ```
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class TranslationDomain
{
    public function __construct(
        public string $domain,
    ) {}
}
