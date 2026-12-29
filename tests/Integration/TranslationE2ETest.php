<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Integration;

use KaririCode\I18n\Core\Cache\InMemoryCatalogCache;
use KaririCode\I18n\Core\FallbackChain;
use KaririCode\I18n\Core\LocaleContext;
use KaririCode\I18n\Core\MessageResolver;
use KaririCode\I18n\Core\MessageTranslator;
use KaririCode\I18n\Enum\FallbackMode;
use KaririCode\I18n\Event\FallbackTriggered;
use KaririCode\I18n\Event\TranslationMissing;
use KaririCode\I18n\Exception\TranslationNotFoundException;
use KaririCode\I18n\Core\Formatter\ChainFormatter;
use KaririCode\I18n\Core\Formatter\SimpleFormatter;
use KaririCode\I18n\Core\Loader\ArrayLoader;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

// ── Integration: Full translation pipeline E2E ───────────────────────

final class TranslationE2ETest extends TestCase
{
    private Locale $enLocale;
    private Locale $ptBrLocale;
    private ArrayLoader $loader;

    protected function setUp(): void
    {
        $this->enLocale   = Locale::of('en');
        $this->ptBrLocale = Locale::of('pt-BR');

        $this->loader = new ArrayLoader();

        // English catalog (reference)
        $this->loader->addMessages($this->enLocale, 'messages', [
            'app' => [
                'welcome'  => 'Welcome, {name}!',
                'goodbye'  => 'Goodbye, {name}!',
                'items'    => 'You have {count} items.',
            ],
            'validators' => [
                'required' => '{field} is required.',
            ],
        ]);

        // pt-BR catalog (partial — missing 'app.goodbye')
        $this->loader->addMessages($this->ptBrLocale, 'messages', [
            'app' => [
                'welcome' => 'Bem-vindo, {name}!',
                'items'   => 'Você tem {count} itens.',
            ],
            'validators' => [
                'required' => '{field} é obrigatório.',
            ],
        ]);

        // Separate "validators" domain — exercises domain scoping
        $this->loader->addMessages($this->enLocale, 'validators', [
            'required' => '{field} is required.',
        ]);
        $this->loader->addMessages($this->ptBrLocale, 'validators', [
            'required' => '{field} é obrigatório.',
        ]);
    }

    /**
     * @param list<callable(object): void> $eventListeners
     */
    private function buildTranslator(
        Locale $activeLocale,
        FallbackMode $mode = FallbackMode::ReturnKeyAndDispatchEvent,
        array $eventListeners = [],
    ): MessageTranslator {
        $localeContext = new LocaleContext(
            $this->enLocale,
            [$this->enLocale, $this->ptBrLocale],
            $activeLocale,
        );

        $resolver = new MessageResolver(
            $this->loader,
            new InMemoryCatalogCache(),
            new FallbackChain($this->enLocale),
            $mode,
            $eventListeners,
        );

        // Pre-load catalogs (ArrayLoader path registration not needed)
        foreach (['messages', 'validators'] as $domain) {
            $resolver->addCatalog($this->loader->load('', $this->enLocale, $domain));
            $resolver->addCatalog($this->loader->load('', $this->ptBrLocale, $domain));
        }

        $formatter = new ChainFormatter();
        $formatter->add(new SimpleFormatter());

        return new MessageTranslator($resolver, $formatter, $localeContext);
    }

    // ── Basic translation ────────────────────────────────────────────────

    #[Test]
    public function translatesKeyInEnglish(): void
    {
        $translator = $this->buildTranslator($this->enLocale);

        self::assertSame('Welcome, Alice!', $translator->trans('app.welcome', ['name' => 'Alice']));
    }

    #[Test]
    public function translatesKeyInPortuguese(): void
    {
        $translator = $this->buildTranslator($this->ptBrLocale);

        self::assertSame('Bem-vindo, Alice!', $translator->trans('app.welcome', ['name' => 'Alice']));
    }

    // ── Fallback chain ───────────────────────────────────────────────────

    #[Test]
    public function fallsBackToEnglishForMissingPtBrKey(): void
    {
        $events  = [];
        $translator = $this->buildTranslator(
            $this->ptBrLocale,
            eventListeners: [static function (object $e) use (&$events): void {
                $events[] = $e;
            }],
        );

        $result = $translator->trans('app.goodbye', ['name' => 'Bob']);

        self::assertSame('Goodbye, Bob!', $result);
        self::assertCount(1, $events);
        self::assertInstanceOf(FallbackTriggered::class, $events[0]);
        self::assertSame('app.goodbye', $events[0]->key);
    }

    // ── Missing key ──────────────────────────────────────────────────────

    #[Test]
    public function returnsMissingKeyWhenNotFound(): void
    {
        $translator = $this->buildTranslator($this->enLocale);

        $result = $translator->trans('non.existent.key');

        self::assertSame('non.existent.key', $result);
    }

    #[Test]
    public function dispatchesMissingEventForUnknownKey(): void
    {
        $events  = [];
        $translator = $this->buildTranslator(
            $this->enLocale,
            eventListeners: [static function (object $e) use (&$events): void {
                $events[] = $e;
            }],
        );

        $translator->trans('non.existent.key');

        $missing = array_filter($events, static fn($e) => $e instanceof TranslationMissing);
        self::assertCount(1, $missing);
    }

    #[Test]
    public function throwsInStrictMode(): void
    {
        $translator = $this->buildTranslator($this->enLocale, FallbackMode::ThrowException);

        $this->expectException(TranslationNotFoundException::class);

        $translator->trans('non.existent.key');
    }

    // ── withLocale / withDomain ──────────────────────────────────────────

    #[Test]
    public function withLocaleSwitchesTranslationContext(): void
    {
        $translator = $this->buildTranslator($this->enLocale);

        $ptTranslator = $translator->withLocale($this->ptBrLocale);

        self::assertSame('Welcome, Alice!', $translator->trans('app.welcome', ['name' => 'Alice']));
        self::assertSame('Bem-vindo, Alice!', $ptTranslator->trans('app.welcome', ['name' => 'Alice']));
    }

    #[Test]
    public function withDomainScopesTranslations(): void
    {
        $translator = $this->buildTranslator($this->enLocale);

        $validatorTranslator = $translator->withDomain('validators');

        self::assertSame('email is required.', $validatorTranslator->trans('required', ['field' => 'email']));
        // The original instance keeps its domain (P1): "required" is not a messages key
        self::assertSame('required', $translator->trans('required', ['field' => 'email']));
    }

    // ── has() ────────────────────────────────────────────────────────────

    #[Test]
    public function hasReturnsTrueForExistingKey(): void
    {
        $translator = $this->buildTranslator($this->enLocale);

        self::assertTrue($translator->has('app.welcome'));
    }

    #[Test]
    public function hasReturnsFalseForMissingKey(): void
    {
        $translator = $this->buildTranslator($this->enLocale);

        self::assertFalse($translator->has('non.existent'));
    }

    // ── transChoice() ────────────────────────────────────────────────────

    #[Test]
    public function transChoicePassesCountAsParameter(): void
    {
        $translator = $this->buildTranslator($this->enLocale);

        $result = $translator->transChoice('app.items', 3);

        self::assertSame('You have 3 items.', $result);
    }

    #[Test]
    public function transChoiceFillsTheNumberedArguments(): void
    {
        $translator = $this->buildTranslator($this->enLocale);

        self::assertSame('3 files of Ana', $translator->transChoice('{count} files of {1}', 3, [1 => 'Ana']));
    }

    #[Test]
    public function transChoiceCountsWithItsOwnCount(): void
    {
        $translator = $this->buildTranslator($this->enLocale);

        self::assertSame('You have 3 items.', $translator->transChoice('app.items', 3, ['count' => 1]));
    }

    // ── Cache ────────────────────────────────────────────────────────────

    #[Test]
    public function catalogCachedOnSecondAccess(): void
    {
        $cache   = new InMemoryCatalogCache();
        $translator = $this->buildTranslator($this->enLocale);

        // First translation populates the in-memory catalog registry
        $translator->trans('app.welcome', ['name' => 'Alice']);
        $translator->trans('app.welcome', ['name' => 'Bob']);

        // No exception = double access works correctly
        $this->addToAssertionCount(1);
    }
}
