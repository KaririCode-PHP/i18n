<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core\Detector;

use KaririCode\I18n\Contract\LocaleDetector;
use KaririCode\I18n\ValueObject\Locale;

// ── Detector: DetectorChain ──────────────────────────────────────────
// ARFA 1.3 P4 — protocol-agnostic detection over a context bag.
// Tries detectors in priority order; first non-null result wins.
// ─────────────────────────────────────────────────────────────────────

/**
 * Chooses the language of a request, a command or a job: tries its detectors
 * in priority order (lower first, registration order on ties) and returns the
 * first locale one of them finds. The detectors of
 * this package: UrlDetector 10 (path segment, then query parameter),
 * HeaderDetector 30, CookieDetector 40, DefaultDetector 90.
 *
 * Preconditions: detectors are added at bootstrap.
 *
 * Thread-safety: add() mutates the chain; share it read-only once built.
 *
 * Side effects: none beyond its detectors'.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Detector\CookieDetector;
 * use KaririCode\I18n\Core\Detector\DetectorChain;
 * use KaririCode\I18n\Core\Detector\UrlDetector;
 *
 * $chain = new DetectorChain()
 *     ->add(new CookieDetector('locale'))
 *     ->add(new UrlDetector(['en', 'pt-BR']));
 *
 * // The URL (priority 10) wins over the cookie (40), whatever the registration order
 * $locale = $chain->detect(['path' => '/pt-BR/home', 'cookies' => ['locale' => 'en']]);
 *
 * assert($locale?->tag === 'pt-BR' && $chain->count() === 2);
 * ```
 *
 * References: SPEC-I18N-003; Spec V4.3.3 §5. ARFA 1.3 P4: the same chain for
 * HTTP, CLI and queues.
 *
 * @see https://www.rfc-editor.org/rfc/rfc4647
 *
 * @api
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
