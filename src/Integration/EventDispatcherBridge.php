<?php

declare(strict_types=1);

namespace KaririCode\I18n\Integration;

use KaririCode\I18n\Event\CatalogLoaded;
use KaririCode\I18n\Event\FallbackTriggered;
use KaririCode\I18n\Event\LocaleChanged;
use KaririCode\I18n\Event\TranslationMissing;
use Psr\EventDispatcher\EventDispatcherInterface;

// ── Integration: EventDispatcherBridge ───────────────────────────────
// Connects I18n events to a PSR-14 EventDispatcher.
// ARFA 1.3 P5 — routes observability events to the ecosystem dispatcher.
// ─────────────────────────────────────────────────────────────────────

/**
 * Wires KaririCode\I18n events to a PSR-14 EventDispatcher.
 *
 * Compatible with kariricode/event-dispatcher and any PSR-14 implementation.
 *
 * Events raised by MessageResolver and forwarded here:
 *   TranslationMissing  — key not found in any locale of the chain
 *   FallbackTriggered   — key resolved via a fallback locale
 *   CatalogLoaded       — catalog read through the Loader (with stats)
 *
 * LocaleChanged is an application event: LocaleContext is immutable, so
 * the component never switches the active locale by itself. The code
 * that switches it (e.g. a locale middleware) dispatches LocaleChanged.
 *
 * Zero hard dependency — only used when PSR-14 is available.
 */
final class EventDispatcherBridge
{
    public function __construct(
        private readonly EventDispatcherInterface $dispatcher,
    ) {}

    /**
     * Listener compatible with MessageResolver's event system.
     *
     * Pass the returned closure to MessageResolver constructor's $eventListeners array.
     * A closure (not an arrow function) is required: arrow functions always
     * return their expression, which is a compile error with a void return type.
     *
     * @return \Closure(object): void
     */
    public function asListener(): \Closure
    {
        return function (object $event): void {
            $this->dispatcher->dispatch($event);
        };
    }

    /**
     * Build a listener array suitable for MessageResolver constructor.
     *
     * @return list<callable(object): void>
     */
    public function listeners(): array
    {
        return [$this->asListener()];
    }
}
