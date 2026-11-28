<?php

declare(strict_types=1);

namespace KaririCode\I18n\Detector;

use KaririCode\I18n\Contract\LocaleDetector;
use KaririCode\I18n\ValueObject\Locale;

// ── Detector: DetectorChain ──────────────────────────────────────────
// ARFA 1.3 P3 — Adaptive Context Awareness.
// Tries detectors in priority order; first non-null result wins.
// ─────────────────────────────────────────────────────────────────────

/**
 * Ordered chain of locale detectors.
 *
 * Default detection priority (lower = earlier):
 *   10: UrlDetector         (explicit path segment /pt-BR/)
 *   20: QueryDetector       (?lang=pt-BR)
 *   30: HeaderDetector      (Accept-Language)
 *   40: CookieDetector      (locale cookie)
 *   50: SessionDetector     (session key)
 *   90: DefaultDetector     (always returns application default)
 *
 * ARFA 1.3 P4 — protocol-agnostic: context bag works for HTTP, CLI, and queues.
 */
final class DetectorChain implements LocaleDetector
{
    /** @var list<LocaleDetector> */
    private array $detectors = [];

    public function add(LocaleDetector $detector): self
    {
        $this->detectors[] = $detector;
        usort(
            $this->detectors,
            static fn(LocaleDetector $a, LocaleDetector $b): int => $a->priority() <=> $b->priority(),
        );

        return $this;
    }

    #[\Override]
    public function detect(array $context): ?Locale
    {
        foreach ($this->detectors as $detector) {
            $locale = $detector->detect($context);
            if ($locale !== null) {
                return $locale;
            }
        }

        return null;
    }

    #[\Override]
    public function priority(): int
    {
        return 0; // Chain itself sits at root priority
    }

    public function count(): int
    {
        return count($this->detectors);
    }
}
