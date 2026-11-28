<?php

declare(strict_types=1);

namespace KaririCode\I18n\Contract;

use KaririCode\I18n\ValueObject\Locale;

// ── Contract: LocaleDetector ─────────────────────────────────────────

/**
 * Detects the preferred locale from an execution context.
 *
 * Ordered detection chain (ARFA 1.3 P3):
 *   URL segment → Query string → Cookie → Accept-Language header
 *   → Session → Default fallback
 *
 * Each detector is responsible for one signal source.
 *
 * @see \KaririCode\I18n\Detector\DetectorChain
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
