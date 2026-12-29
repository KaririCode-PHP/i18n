<?php

declare(strict_types=1);

namespace KaririCode\I18n\Provider;

use KaririCode\Contract\DI\BindableContainer;
use KaririCode\Contract\DI\ServiceProvider;
use KaririCode\I18n\Contract\CoverageAnalyzer;
use KaririCode\I18n\Core\LocaleContext;
use KaririCode\I18n\Core\MessageTranslator;
use KaririCode\I18n\Integration\Console\CoverageCommand;

/**
 * Binds the services of a configured I18nServiceProvider into a
 * kariricode/contract container: the translator, the locale context, the
 * coverage analyzer and, when kariricode/console is installed, the
 * i18n:coverage command (ADR-I18N-012).
 *
 * Preconditions: $i18n is configured with the application's locales and
 * catalogs.
 *
 * Thread-safety: register() only binds; the services follow their own
 * rules.
 *
 * Side effects: binds services in the container.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Contract\DI\BindableContainer;
 * use KaririCode\I18n\Core\MessageTranslator;
 * use KaririCode\I18n\Provider\I18nServiceProvider;
 * use KaririCode\I18n\Provider\TranslationServiceProvider;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * // The application passes its own container; this one is the smallest that serves
 * $container = new class implements BindableContainer {
 *     private array $bindings = [];
 *     public function get(string $id): mixed { return $this->bindings[$id](); }
 *     public function has(string $id): bool { return isset($this->bindings[$id]); }
 *     public function bind(string $abstract, callable|string|null $concrete, bool $singleton = false): void
 *     {
 *         $this->bindings[$abstract] = $concrete;
 *     }
 *     public function instance(string $abstract, mixed $value): void
 *     {
 *         $this->bindings[$abstract] = fn () => $value;
 *     }
 * };
 * $provider = new TranslationServiceProvider(I18nServiceProvider::forTesting(Locale::of('en')));
 * $provider->register($container);
 *
 * assert($container->get(MessageTranslator::class)->locale()->tag === 'en');
 * ```
 *
 * References: ADR-I18N-012; kariricode/contract ServiceProvider. ARFA 1.3
 * P4: the container types stay at this edge.
 *
 * @see https://www.php-fig.org/psr/psr-11/
 *
 * @api
 */
final readonly class TranslationServiceProvider implements ServiceProvider
{
    public function __construct(
        private I18nServiceProvider $i18n,
    ) {}

    #[\Override]
    public function register(BindableContainer $container): void
    {
        $i18n = $this->i18n;

        $container->bind(abstract: MessageTranslator::class, concrete: static fn(): MessageTranslator => $i18n->translator(), singleton: true);
        $container->bind(abstract: LocaleContext::class, concrete: static fn(): LocaleContext => $i18n->localeContext(), singleton: true);
        $container->bind(abstract: CoverageAnalyzer::class, concrete: static fn(): CoverageAnalyzer => $i18n->coverageAnalyzer(), singleton: true);

        if (interface_exists(\KaririCode\Console\Contract\Command::class)) {
            $container->bind(abstract: CoverageCommand::class, concrete: static fn(): CoverageCommand => new CoverageCommand($i18n->coverageAnalyzer()), singleton: true);
        }
    }

    #[\Override]
    public function boot(): void {}
}
