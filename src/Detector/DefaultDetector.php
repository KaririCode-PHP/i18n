<?php

declare(strict_types=1);

namespace KaririCode\I18n\Detector;

use KaririCode\I18n\Contract\LocaleDetector;
use KaririCode\I18n\ValueObject\Locale;

// ── Detector: DefaultDetector ────────────────────────────────────────

/**
 * Unconditionally returns the application default locale.
 *
 * Always placed last in DetectorChain (priority 90).
 * Guarantees the chain never returns null when a default is configured.
 */
final class DefaultDetector implements LocaleDetector
{
    public function __construct(
        private readonly Locale $defaultLocale,
    ) {}

    #[\Override]
    public function detect(array $context): Locale
    {
        return $this->defaultLocale;
    }

    #[\Override]
    public function priority(): int
    {
        return 90;
    }
}
