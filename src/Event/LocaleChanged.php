<?php

declare(strict_types=1);

namespace KaririCode\I18n\Event;

use KaririCode\I18n\ValueObject\Locale;

// ── Event: LocaleChanged ─────────────────────────────────────────────

/**
 * Signals that the application switched the active locale. Application
 * code dispatches it (a locale middleware, say): the package never mutates
 * the active locale — LocaleContext::withLocale() returns a new context —
 * so it has no point of its own to fire it. Useful to invalidate
 * locale-dependent caches and layout direction.
 *
 * Preconditions: none.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none; `$occurredAt` is read from the clock when built.
 *
 * Example:
 *
 *     $dispatcher->dispatch(new LocaleChanged($context->current, $requested));
 *
 * References: ADR-I18N-006; Spec V4.3.3 §5. ARFA 1.3 P5: observability
 * events.
 *
 * @see https://www.php-fig.org/psr/psr-14/
 *
 * @api
 */
final readonly class LocaleChanged
{
    public float $occurredAt;

    public function __construct(
        public Locale $previousLocale,
        public Locale $newLocale,
    ) {
        $this->occurredAt = microtime(true);
    }
}
