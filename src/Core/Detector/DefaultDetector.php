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
 *     $chain->add(new DefaultDetector(Locale::of('en')));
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
