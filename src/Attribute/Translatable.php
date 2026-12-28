<?php

declare(strict_types=1);

namespace KaririCode\I18n\Attribute;

// ── Attribute: Translatable ──────────────────────────────────────────

/**
 * Marks a property or parameter whose value is a translation key, for
 * tools that extract keys (coverage audits, catalog stubs). Nothing in this
 * package reads it; it only carries the key and domain.
 *
 * Preconditions: `$key` is a dot-notation key; when null, a tool may use the
 * property name as a hint.
 *
 * Thread-safety: an immutable attribute instance.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Attribute\Translatable;
 *
 * final readonly class UserNotification
 * {
 *     public function __construct(
 *         #[Translatable(key: 'notifications.user.created')]
 *         public string $message,
 *     ) {}
 * }
 *
 * $parameter = new ReflectionParameter([UserNotification::class, '__construct'], 'message');
 * $marker = $parameter->getAttributes(Translatable::class)[0]->newInstance();
 *
 * assert($marker->key === 'notifications.user.created' && $marker->domain === 'messages');
 * ```
 *
 * References: ADR-I18N-005; Spec V4.3.3 §5 (attributes as metadata). ARFA
 * 1.3 P1: an immutable value.
 *
 * @see https://www.php.net/manual/en/language.attributes.overview.php
 *
 * @api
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
