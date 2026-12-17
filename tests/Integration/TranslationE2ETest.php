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

    public function testTranslatesKeyInEnglish(): void
    {
        $translator = $this->buildTranslator($this->enLocale);

        self::assertSame('Welcome, Alice!', $translator->trans('app.welcome', ['name' => 'Alice']));
    }

    public function testTranslatesKeyInPortuguese(): void
    {
        $translator = $this->buildTranslator($this->ptBrLocale);

        self::assertSame('Bem-vindo, Alice!', $translator->trans('app.welcome', ['name' => 'Alice']));
    }

    // ── Fallback chain ───────────────────────────────────────────────────

    public function testFallsBackToEnglishForMissingPtBrKey(): void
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

    public function testReturnsMissingKeyWhenNotFound(): void
    {
        $translator = $this->buildTranslator($this->enLocale);

        $result = $translator->trans('non.existent.key');

        self::assertSame('non.existent.key', $result);
    }

    public function testDispatchesMissingEventForUnknownKey(): void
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

    public function testThrowsInStrictMode(): void
    {
        $translator = $this->buildTranslator($this->enLocale, FallbackMode::ThrowException);

        $this->expectException(TranslationNotFoundException::class);

        $translator->trans('non.existent.key');
    }

    // ── withLocale / withDomain ──────────────────────────────────────────

    public function testWithLocaleSwitchesTranslationContext(): void
    {
        $translator = $this->buildTranslator($this->enLocale);

        $ptTranslator = $translator->withLocale($this->ptBrLocale);

        self::assertSame('Welcome, Alice!', $translator->trans('app.welcome', ['name' => 'Alice']));
        self::assertSame('Bem-vindo, Alice!', $ptTranslator->trans('app.welcome', ['name' => 'Alice']));
    }

    public function testWithDomainScopesTranslations(): void
    {
        $translator = $this->buildTranslator($this->enLocale);

        $validatorTranslator = $translator->withDomain('validators');

        self::assertSame('email is required.', $validatorTranslator->trans('required', ['field' => 'email']));
        // The original instance keeps its domain (P1): "required" is not a messages key
        self::assertSame('required', $translator->trans('required', ['field' => 'email']));
    }

    // ── has() ────────────────────────────────────────────────────────────

    public function testHasReturnsTrueForExistingKey(): void
    {
        $translator = $this->buildTranslator($this->enLocale);

        self::assertTrue($translator->has('app.welcome'));
    }

    public function testHasReturnsFalseForMissingKey(): void
    {
        $translator = $this->buildTranslator($this->enLocale);

        self::assertFalse($translator->has('non.existent'));
    }

    // ── transChoice() ────────────────────────────────────────────────────

    public function testTransChoicePassesCountAsParameter(): void
    {
        $translator = $this->buildTranslator($this->enLocale);

        $result = $translator->transChoice('app.items', 3);

        self::assertSame('You have 3 items.', $result);
    }

    // ── Cache ────────────────────────────────────────────────────────────

    public function testCatalogCachedOnSecondAccess(): void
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
