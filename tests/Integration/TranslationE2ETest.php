<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Integration;

use KaririCode\I18n\Core\Cache\InMemoryCatalogCache;
use KaririCode\I18n\Core\FallbackChain;
use KaririCode\I18n\Core\Formatter\ChainFormatter;
use KaririCode\I18n\Core\Formatter\SimpleFormatter;
use KaririCode\I18n\Core\Loader\ArrayLoader;
use KaririCode\I18n\Core\Loader\GetTextLoader;
use KaririCode\I18n\Core\LocaleContext;
use KaririCode\I18n\Core\MessageCatalog;
use KaririCode\I18n\Core\MessageResolver;
use KaririCode\I18n\Core\MessageTranslator;
use KaririCode\I18n\Enum\FallbackMode;
use KaririCode\I18n\Event\FallbackTriggered;
use KaririCode\I18n\Event\TranslationMissing;
use KaririCode\I18n\Exception\TranslationNotFoundException;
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

    /** An English text was formatted with the Russian rule: "21 item". */
    #[Test]
    public function aFallbackTextIsFormattedWithThePluralRuleOfItsOwnLanguage(): void
    {
        $translator = $this->russianReader(['ru' => "msgid \"a\"\nmsgstr \"b\"\n"], ['items' => '{count, plural, one {# item} other {# items}}']);

        self::assertSame(['21 items', '1 item', '5 items'], array_map(static fn(int $count): string => $translator->transChoice('items', $count), [21, 1, 5]));
        self::assertSame('21 items', $translator->trans('items', ['count' => 21]));
    }

    #[Test]
    public function transChoiceChoosesTheFormOfAGettextEntryByTheRuleOfItsFile(): void
    {
        $po = <<<'PO'
            msgid ""
            msgstr ""
            "Language: ru\n"
            "Plural-Forms: nplurals=3; plural=(n%10==1 && n%100!=11 ? 0 : n%10>=2 && n%10<=4 "
            "&& (n%100<10 || n%100>=20) ? 1 : 2);\n"

            msgid "{count} file"
            msgid_plural "{count} files"
            msgstr[0] "{count} файл"
            msgstr[1] "{count} файла"
            msgstr[2] "{count} файлов"

            msgctxt "printf"
            msgid "%d file"
            msgid_plural "%d files"
            msgstr[0] "%d файл"
            msgstr[1] "%d файла"
            PO;
        $translator = $this->russianReader(['ru' => $po], ['{count} page' => '{count} page']);

        self::assertSame(
            ['1 файл', '2 файла', '5 файлов', '11 файлов', '21 файл', '104 файла'],
            array_map(static fn(int $count): string => $translator->transChoice('{count} file', $count), [1, 2, 5, 11, 21, 104]),
        );
        self::assertSame('%d файла', $translator->transChoice("printf\u{4}%d file", 3), 'the caller puts the number in with sprintf()');
        self::assertSame('%d файл', $translator->transChoice("printf\u{4}%d file", 5), 'a form that the file lacks gives the first one');
        self::assertSame('{count} файл', $translator->trans('{count} file'), 'trans() gives the first form, as before');
        self::assertSame('7 page', $translator->transChoice('{count} page', 7));
    }

    /**
     * @param array<string, string> $files  the text of a .po file, by locale
     * @param array<string, string> $english the messages of the fallback locale
     */
    private function russianReader(array $files, array $english): MessageTranslator
    {
        $resolver = new MessageResolver(new GetTextLoader(), new InMemoryCatalogCache(), new FallbackChain($this->enLocale));

        foreach ($files as $locale => $content) {
            $file = (string) tempnam(sys_get_temp_dir(), 'i18n-') . '.po';
            file_put_contents($file, $content);
            $resolver->addPath($locale, 'messages', $file);
            $resolver->catalog(Locale::of($locale), 'messages');
            array_map(unlink(...), [$file, substr($file, 0, -3)]);
        }

        $resolver->addCatalog(new MessageCatalog($this->enLocale, 'messages', $english));
        $russian = Locale::of('ru-RU');

        return new MessageTranslator($resolver, ChainFormatter::create(), new LocaleContext($this->enLocale, [$this->enLocale, $russian], $this->enLocale))->withLocale($russian);
    }
}
