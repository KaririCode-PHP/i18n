<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core\Loader;

use KaririCode\I18n\Exception\LoaderException;
use KaririCode\I18n\Core\Loader\GetTextLoader;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class GetTextLoaderTest extends TestCase
{
    private GetTextLoader $loader;
    private Locale $locale;
    private string $fixtureDir;

    protected function setUp(): void
    {
        $this->loader     = new GetTextLoader();
        $this->locale     = Locale::of('pt-BR');
        $this->fixtureDir = sys_get_temp_dir() . '/kariricode_i18n_po_' . uniqid();
        mkdir($this->fixtureDir, 0o755, recursive: true);
    }

    protected function tearDown(): void
    {
        array_map('unlink', array_filter((array) glob($this->fixtureDir . '/*.po'), is_string(...)));
        rmdir($this->fixtureDir);
    }

    #[Test]
    public function loadsSingleEntry(): void
    {
        $file = $this->fixtureDir . '/messages.po';
        file_put_contents($file, <<<'PO'
            msgid "hello"
            msgstr "Olá"
            PO);

        $catalog = $this->loader->load($file, $this->locale, 'messages');

        self::assertSame('Olá', $catalog->get('hello'));
    }

    #[Test]
    public function skipsHeaderEntry(): void
    {
        $file = $this->fixtureDir . '/messages.po';
        file_put_contents($file, <<<'PO'
            msgid ""
            msgstr "Content-Type: text/plain; charset=UTF-8\n"

            msgid "hello"
            msgstr "Olá"
            PO);

        $catalog = $this->loader->load($file, $this->locale, 'messages');

        self::assertSame('Olá', $catalog->get('hello'));
        self::assertNull($catalog->get(''));
    }

    #[Test]
    public function loadsPluralForms(): void
    {
        $file = $this->fixtureDir . '/messages.po';
        file_put_contents($file, <<<'PO'
            msgid "%d item"
            msgid_plural "%d items"
            msgstr[0] "%d item"
            msgstr[1] "%d itens"
            PO);

        $catalog = $this->loader->load($file, $this->locale, 'messages');

        self::assertSame('%d item', $catalog->get('%d item'));
        self::assertSame('%d item', $catalog->get('%d item[0]'));
        self::assertSame('%d itens', $catalog->get('%d item[1]'));
    }

    #[Test]
    public function supportsPoExtension(): void
    {
        self::assertTrue($this->loader->supports('messages.po'));
        self::assertFalse($this->loader->supports('messages.json'));
        self::assertFalse($this->loader->supports('messages.mo'));
    }

    #[Test]
    public function loadsMultiLineMsgid(): void
    {
        $file = $this->fixtureDir . '/messages.po';
        file_put_contents($file, <<<'PO'
            msgid ""
            "This is a long "
            "message key"
            msgstr "Esta é uma chave longa"
            PO);

        $catalog = $this->loader->load($file, $this->locale, 'messages');

        self::assertSame('Esta é uma chave longa', $catalog->get('This is a long message key'));
    }

    #[Test]
    public function loadsMultiLineMsgstr(): void
    {
        $file = $this->fixtureDir . '/messages.po';
        file_put_contents($file, <<<'PO'
            msgid "greeting"
            msgstr ""
            "Hello, "
            "world!"
            PO);

        $catalog = $this->loader->load($file, $this->locale, 'messages');

        self::assertSame('Hello, world!', $catalog->get('greeting'));
    }

    #[Test]
    public function aPluralFormMayContinueOnTheNextLine(): void
    {
        $catalog = $this->load(<<<'PO'
            msgid "%d file"
            msgid_plural "%d files"
            msgstr[0] "%d "
            "arquivo"
            msgstr[1] "%d "
            "arquivos"
            PO);

        self::assertSame(['%d file' => '%d arquivo', '%d file[0]' => '%d arquivo', '%d file[1]' => '%d arquivos'], $catalog);
    }

    /**
     * Regression (4.0.1): stripslashes() turned "\n" into "n", and trim()
     * dropped an escaped quote at the end of a literal.
     */
    #[Test]
    public function decodesTheCEscapesOfPoStrings(): void
    {
        $file = $this->fixtureDir . '/messages.po';
        file_put_contents($file, <<<'PO'
            msgid "quote"
            msgstr "He said \"hi\""

            msgid "lines"
            msgstr "Line 1\nLine 2\tend"

            msgid "path"
            msgstr "C:\\temp"
            PO);

        $catalog = $this->loader->load($file, $this->locale, 'messages');

        self::assertSame('He said "hi"', $catalog->get('quote'));
        self::assertSame("Line 1\nLine 2\tend", $catalog->get('lines'));
        self::assertSame('C:\\temp', $catalog->get('path'));
    }

    /**
     * Regression (4.0.1): without a blank line between entries, the second
     * msgid overwrote the first entry.
     */
    #[Test]
    public function aNewMsgidStartsANewEntry(): void
    {
        $file = $this->fixtureDir . '/messages.po';
        file_put_contents($file, <<<'PO'
            msgid "a"
            msgstr "A"
            msgid "b"
            msgstr "B"
            PO);

        $catalog = $this->loader->load($file, $this->locale, 'messages');

        self::assertSame('A', $catalog->get('a'));
        self::assertSame('B', $catalog->get('b'));
    }

    #[Test]
    public function contextLinesDoNotLeakIntoTheMessage(): void
    {
        $file = $this->fixtureDir . '/messages.po';
        file_put_contents($file, <<<'PO'
            msgctxt "menu"
            "bar"
            msgid "File"
            msgstr "Arquivo"
            PO);

        $catalog = $this->loader->load($file, $this->locale, 'messages');

        self::assertSame('Arquivo', $catalog->get('File'));
        self::assertSame(['File', "menubar\u{4}File"], $catalog->keys());
    }

    #[Group('fail-closed')]
    #[Test]
    public function anUnquotedLiteralIsAParseError(): void
    {
        $file = $this->fixtureDir . '/messages.po';
        file_put_contents($file, <<<'PO'
            msgid "hello"
            msgstr Olá
            PO);

        $this->expectException(LoaderException::class);
        $this->expectExceptionMessage('line 2');

        $this->loader->load($file, $this->locale, 'messages');
    }

    #[Test]
    public function untranslatedEntriesAreSkipped(): void
    {
        $file = $this->fixtureDir . '/messages.po';
        file_put_contents($file, <<<'PO'
            msgid "todo"
            msgstr ""

            msgid "done"
            msgstr "feito"
            PO);

        $catalog = $this->loader->load($file, $this->locale, 'messages');

        self::assertFalse($catalog->has('todo'));
        self::assertSame('feito', $catalog->get('done'));
    }

    /**
     * What msgmerge writes above an entry whose source text has changed: the
     * translation below is the one of a similar text, for a person to check.
     *
     * @return iterable<string, array{string}>
     */
    public static function fuzzyMarks(): iterable
    {
        yield 'alone' => ["#, fuzzy\n"];
        yield 'before another flag' => ["#, fuzzy, php-format\n"];
        yield 'after another flag' => ["#, php-format, fuzzy\n"];
        yield 'without a space' => ["#,fuzzy\n"];
        yield 'on a line that starts with #=' => ["#= fuzzy\n"];
        yield 'above other comments' => ["#, fuzzy\n#: src/account.php:12\n#| msgid \"Enable the account\"\n"];
        yield 'above another line of flags' => ["#, fuzzy\n#= php-format\n"];
        yield 'above a blank line' => ["#, fuzzy\n\n"];
        yield 'on a line that ends as on Windows' => ["#, fuzzy\r\n"];
    }

    #[DataProvider('fuzzyMarks')]
    #[Test]
    public function anEntryMarkedFuzzyIsSkipped(string $mark): void
    {
        $catalog = $this->load($mark . <<<'PO'
            msgid "Disable the account"
            msgstr "Ativar a conta"
            msgid "Good"
            msgstr "Bom"
            PO);

        self::assertSame(['Good' => 'Bom'], $catalog);
    }

    #[Test]
    public function thePluralFormsOfAFuzzyEntryAreSkipped(): void
    {
        self::assertSame([], $this->load(<<<'PO'
            #, fuzzy
            msgid "%d item"
            msgid_plural "%d items"
            msgstr[0] "%d elemento"
            msgstr[1] "%d elementos"
            PO));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function linesThatDoNotMarkTheNextEntry(): iterable
    {
        yield 'other flags' => ["#, php-format, no-wrap\n"];
        yield 'a flag that holds the word' => ["#, non-fuzzy-format\n"];
        yield 'a comment with the word' => ["# not fuzzy, checked\n"];
        yield 'the mark of an entry that is not blank-separated' => ["#, fuzzy\nmsgid \"a\"\nmsgstr \"A\"\n"];
        yield 'the mark of the header' => ["#, fuzzy\nmsgid \"\"\nmsgstr \"Language: pt_BR\\n\"\n\n"];
        yield 'the mark of an obsolete entry' => ["#, fuzzy\n#~ msgid \"a\"\n#~ msgstr \"A\"\n"];
    }

    #[DataProvider('linesThatDoNotMarkTheNextEntry')]
    #[Test]
    public function onlyTheEntryBelowTheMarkIsSkipped(string $before): void
    {
        $catalog = $this->load($before . <<<'PO'
            msgid "Good"
            msgstr "Bom"
            PO);

        self::assertSame(['Good' => 'Bom'], $catalog);
    }

    /**
     * An empty text would hide the fallback locale, which may have the text.
     */
    #[Test]
    public function pluralFormsWithoutTranslationAreSkipped(): void
    {
        $catalog = $this->load(<<<'PO'
            msgid "%d item"
            msgid_plural "%d items"
            msgstr[0] ""
            msgstr[1] ""

            msgid "%d file"
            msgid_plural "%d files"
            msgstr[0] "%d arquivo"
            msgstr[1] ""

            msgid "%d page"
            msgid_plural "%d pages"
            msgstr[1] "%d páginas"
            PO);

        self::assertSame(['%d file' => '%d arquivo', '%d file[0]' => '%d arquivo', '%d page[1]' => '%d páginas'], $catalog);
    }

    #[Test]
    public function aNumericMsgidIsAKeyLikeAnyOther(): void
    {
        self::assertSame(['404' => 'Não encontrado', '500' => 'Erro'], $this->load(<<<'PO'
            msgid "404"
            msgstr "Não encontrado"
            msgid "500"
            msgstr "Erro"
            PO));
    }

    #[Test]
    public function aByteOrderMarkDoesNotHideTheFirstEntry(): void
    {
        self::assertSame(['hello' => 'Olá'], $this->load("\u{FEFF}msgid \"hello\"\nmsgstr \"Olá\"\n"));
    }

    /**
     * @return array<string, string|null> the messages of the catalog that the loader reads from $po
     */
    private function load(string $po): array
    {
        $file = $this->fixtureDir . '/messages.po';
        file_put_contents($file, $po);
        $catalog = $this->loader->load($file, $this->locale, 'messages');
        $messages = [];

        foreach ($catalog->keys() as $key) {
            $messages[$key] = $catalog->get($key);
        }

        return $messages;
    }

    /** Of two entries that differ in their context only, the last one took the place of the other. */
    #[Test]
    public function theContextOfAnEntryIsPartOfItsKey(): void
    {
        $messages = $this->load(<<<'PO'
            msgctxt "menu"
            msgid "Open"
            msgstr "Abrir"

            msgid "Open"
            msgstr "Aberto"

            msgctxt "door"
            msgid "Open"
            msgstr "Aberta"

            msgctxt "a"
            msgid "Close"
            msgstr "Fechar"

            msgctxt "b"
            msgid "Close"
            msgstr "Fechado"
            PO);

        self::assertSame([
            'Open' => 'Aberto',
            'Close' => 'Fechado',
            'menu' . GetTextLoader::CONTEXT_SEPARATOR . 'Open' => 'Abrir',
            "door\u{4}Open" => 'Aberta',
            "a\u{4}Close" => 'Fechar',
            "b\u{4}Close" => 'Fechado',
        ], $messages);
    }

    /** An entry in a context lends its plural forms to no other entry. */
    #[Test]
    public function aTextWithoutAContextKeepsItsOwnForms(): void
    {
        $messages = $this->load(<<<'PO'
            msgid ""
            msgstr "Plural-Forms: nplurals=2; plural=(n > 1);\n"

            msgid "file"
            msgstr "arquivo"

            msgctxt "x"
            msgid "file"
            msgid_plural "files"
            msgstr[0] "um"
            msgstr[1] "dois"
            PO);

        self::assertSame([
            'file' => 'arquivo',
            "x\u{4}file" => 'um',
            "x\u{4}file[0]" => 'um',
            "x\u{4}file[1]" => 'dois',
            "x\u{4}file[n]" => 'nplurals=2; plural=(n > 1);',
        ], $messages);
    }

    /** @return iterable<string, array{string}> */
    public static function headersWithoutARule(): iterable
    {
        yield 'the text of a template' => ['Plural-Forms: nplurals=INTEGER; plural=EXPRESSION;\n'];
        yield 'a call' => ['Plural-Forms: nplurals=2; plural=system(n);\n'];
        yield 'another line' => ['X-Plural-Forms: nplurals=2; plural=n>1;\n'];
        yield 'no such line' => ['Language: pt_BR\n'];
    }

    #[DataProvider('headersWithoutARule')]
    #[Group('fail-closed')]
    #[Test]
    public function aHeaderWithoutARuleThatCanBeReadGivesNone(string $header): void
    {
        $messages = $this->load("msgid \"\"\nmsgstr \"{$header}\"\n\nmsgid \"a\"\nmsgid_plural \"b\"\nmsgstr[0] \"x\"\nmsgstr[1] \"y\"\n");

        self::assertSame(['a' => 'x', 'a[0]' => 'x', 'a[1]' => 'y'], $messages);
    }
}
