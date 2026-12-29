<?php

declare(strict_types=1);

namespace KaririCode\I18n\Event;

use KaririCode\I18n\ValueObject\Locale;

// ── Event: FallbackTriggered ─────────────────────────────────────────

/**
 * Raised when a key is answered by a fallback locale instead of the one
 * asked for: a gap in the primary catalog, worth queueing for translation.
 *
 * Preconditions: none.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none; `$occurredAt` is read from the clock when built.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Cache\NullCatalogCache;
 * use KaririCode\I18n\Core\FallbackChain;
 * use KaririCode\I18n\Core\Loader\ArrayLoader;
 * use KaririCode\I18n\Core\MessageCatalog;
 * use KaririCode\I18n\Core\MessageResolver;
 * use KaririCode\I18n\Event\FallbackTriggered;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $gaps = [];
 * $resolver = new MessageResolver(
 *     new ArrayLoader(),
 *     new NullCatalogCache(),
 *     new FallbackChain(Locale::of('en')),
 *     eventListeners: [static function (object $event) use (&$gaps): void {
 *         if ($event instanceof FallbackTriggered) {
 *             $gaps[] = "{$event->primaryLocale}:{$event->key}";
 *         }
 *     }],
 * );
 * $resolver->addCatalog(new MessageCatalog(Locale::of('en'), 'messages', ['pay' => 'Pay']));
 * $resolver->resolve('pay', Locale::of('pt-BR'), 'messages');
 *
 * assert($gaps === ['pt-BR:pay']);
 * ```
 *
 * References: ADR-I18N-006; Spec V4.3.3 §5. ARFA 1.3 P5: observability
 * events.
 *
 * @see https://www.php-fig.org/psr/psr-14/
 *
 * @api
 */
final readonly class FallbackTriggered
{
    public float $occurredAt;

    public function __construct(
        public string $key,
        public Locale $primaryLocale,
        public Locale $fallbackLocale,
        public string $domain,
    ) {
        $this->occurredAt = microtime(true);
    }
}
