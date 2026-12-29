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
 * Forwards the events of MessageResolver (TranslationMissing,
 * FallbackTriggered, CatalogLoaded) to a PSR-14 dispatcher, such as
 * kariricode/event-dispatcher, as one more listener.
 *
 * LocaleChanged is an application event: LocaleContext is immutable, so the
 * package never switches the active locale by itself; the code that
 * switches it dispatches LocaleChanged.
 *
 * Preconditions: the dispatcher accepts any object event.
 *
 * Thread-safety: holds only the dispatcher.
 *
 * Side effects: dispatches each event it receives.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Event\TranslationMissing;
 * use KaririCode\I18n\Integration\EventDispatcherBridge;
 * use KaririCode\I18n\Provider\I18nServiceProvider;
 * use Psr\EventDispatcher\EventDispatcherInterface;
 *
 * $dispatcher = new class implements EventDispatcherInterface {
 *     public array $events = [];
 *     public function dispatch(object $event): object { return $this->events[] = $event; }
 * };
 * $bridge = new EventDispatcherBridge($dispatcher);
 *
 * $provider = I18nServiceProvider::create(['event_listeners' => $bridge->listeners()]);
 * $provider->translator()->trans('cart.title');
 *
 * assert($dispatcher->events[0] instanceof TranslationMissing);
 * ```
 *
 * References: ADR-I18N-006; Spec V4.3.3 §5. ARFA 1.3 P5: observability
 * events reach the ecosystem dispatcher.
 *
 * @see https://www.php-fig.org/psr/psr-14/
 *
 * @api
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
