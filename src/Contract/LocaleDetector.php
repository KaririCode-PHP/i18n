<?php

declare(strict_types=1);

namespace KaririCode\I18n\Contract;

use KaririCode\I18n\ValueObject\Locale;

// ── Contract: LocaleDetector ─────────────────────────────────────────

/**
 * The port that reads one locale signal — a URL segment, a query
 * parameter, a header, a cookie, a default — from a plain context bag, so
 * detection works the same over HTTP, CLI and queues.
 *
 * Preconditions: `$context` is a string-keyed bag; detectors ignore keys they
 * do not know.
 *
 * Thread-safety: up to the implementation.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Contract\LocaleDetector;
 * use KaririCode\I18n\Core\Detector\UrlDetector;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * function localeOf(LocaleDetector $detector, string $path): string
 * {
 *     return ($detector->detect(['path' => $path]) ?? Locale::of('en'))->tag;
 * }
 *
 * $detector = new UrlDetector(['en', 'pt-BR']);
 *
 * assert(localeOf($detector, '/pt-BR/orders') === 'pt-BR');
 * assert(localeOf($detector, '/orders') === 'en');
 * ```
 *
 * References: SPEC-I18N-003; Spec V4.3.3 §5. ARFA 1.3 P4: a context bag,
 * no HTTP types.
 *
 * @see https://www.rfc-editor.org/rfc/rfc4647
 *
 * @api
 */
interface LocaleDetector
{
    /**
     * Attempt to detect the preferred locale.
     *
     * Returns null when this detector has no opinion,
     * allowing the chain to continue to the next detector.
     *
     * @param array<string, mixed> $context Protocol-agnostic context bag
     *                                      (HTTP request, CLI env, queue message, etc.)
     */
    public function detect(array $context): ?Locale;

    /**
     * Detector priority — lower value = earlier in chain.
     *
     * Detectors with equal priority are ordered by registration order.
     */
    public function priority(): int;
}
