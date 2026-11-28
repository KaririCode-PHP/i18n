<?php

declare(strict_types=1);

namespace KaririCode\I18n\Attribute;

// ── Attribute: Translatable ──────────────────────────────────────────

/**
 * Marks a property or parameter as translatable.
 *
 * Used by the ClassDiscovery bridge to auto-extract translation keys
 * from value objects and DTOs for coverage auditing.
 *
 * ```php
 * final readonly class UserNotification
 * {
 *     #[Translatable(key: 'notifications.user.created')]
 *     public string $message;
 * }
 * ```
 */
#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_PARAMETER)]
final readonly class Translatable
{
    public function __construct(
        /** Explicit translation key — if null, property name is used as key hint. */
        public ?string $key = null,
        /** Optional domain override — defaults to "messages". */
        public string $domain = 'messages',
    ) {}
}
