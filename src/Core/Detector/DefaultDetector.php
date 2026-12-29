<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core\Detector;

use KaririCode\I18n\Contract\LocaleDetector;
use KaririCode\I18n\ValueObject\Locale;

// ── Detector: DefaultDetector ────────────────────────────────────────

/**
 * Answers the application default for any context, so a chain that ends
 * with it always yields a locale. Priority 90: last.
 *
 * Preconditions: none.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Detector\DefaultDetector;
 * use KaririCode\I18n\Core\Detector\DetectorChain;
 * use KaririCode\I18n\Core\Detector\UrlDetector;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $chain = new DetectorChain()
 *     ->add(new UrlDetector(['pt-BR']))
 *     ->add(new DefaultDetector(Locale::of('en')));
 *
 * assert($chain->detect(['path' => '/orders'])?->tag === 'en');
 * ```
 *
 * References: SPEC-I18N-003; Spec V4.3.3 §5. ARFA 1.3 P4: ignores the
 * context's transport.
 *
 * @see https://www.rfc-editor.org/rfc/rfc4647
 *
 * @api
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
