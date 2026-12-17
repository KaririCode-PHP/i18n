<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core\Loader;

use KaririCode\I18n\Exception\LoaderException;
use KaririCode\I18n\Core\Loader\GetTextLoader;
use KaririCode\I18n\ValueObject\Locale;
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

    public function testLoadsSingleEntry(): void
    {
        $file = $this->fixtureDir . '/messages.po';
        file_put_contents($file, <<<'PO'
            msgid "hello"
            msgstr "Olá"
            PO);

        $catalog = $this->loader->load($file, $this->locale, 'messages');

        self::assertSame('Olá', $catalog->get('hello'));
    }

    public function testSkipsHeaderEntry(): void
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

    public function testLoadsPluralForms(): void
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

    public function testSupportsPoExtension(): void
    {
        self::assertTrue($this->loader->supports('messages.po'));
        self::assertFalse($this->loader->supports('messages.json'));
        self::assertFalse($this->loader->supports('messages.mo'));
    }

    public function testLoadsMultiLineMsgid(): void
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

    public function testLoadsMultiLineMsgstr(): void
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

    /**
     * Regression (4.0.1): stripslashes() turned "\n" into "n", and trim()
     * dropped an escaped quote at the end of a literal.
     */
    public function testDecodesTheCEscapesOfPoStrings(): void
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
    public function testANewMsgidStartsANewEntry(): void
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

    public function testContextLinesDoNotLeakIntoTheMessage(): void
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
        self::assertSame(['File'], $catalog->keys());
    }

    public function testAnUnquotedLiteralIsAParseError(): void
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

    public function testUntranslatedEntriesAreSkipped(): void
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
}
