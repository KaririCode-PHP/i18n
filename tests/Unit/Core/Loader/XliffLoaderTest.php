<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core\Loader;

use KaririCode\I18n\Exception\CatalogNotFoundException;
use KaririCode\I18n\Exception\LoaderException;
use KaririCode\I18n\Exception\UnparseableCatalogException;
use KaririCode\I18n\Core\Loader\XliffLoader;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class XliffLoaderTest extends TestCase
{
    private XliffLoader $loader;
    private Locale $locale;
    private string $fixtureDir;

    protected function setUp(): void
    {
        $this->loader     = new XliffLoader();
        $this->locale     = Locale::of('pt-BR');
        $this->fixtureDir = sys_get_temp_dir() . '/kariricode_i18n_xliff_' . uniqid();
        mkdir($this->fixtureDir, 0o755, recursive: true);
    }

    protected function tearDown(): void
    {
        array_map('unlink', array_filter((array) glob($this->fixtureDir . '/*'), is_string(...)));
        rmdir($this->fixtureDir);
    }

    #[Test]
    public function loadsXliff12(): void
    {
        $file = $this->fixtureDir . '/messages.xlf';
        file_put_contents($file, <<<'XML'
            <?xml version="1.0" encoding="UTF-8"?>
            <xliff version="1.2">
              <file source-language="en" target-language="pt-BR">
                <body>
                  <trans-unit id="app.welcome">
                    <source>Welcome!</source>
                    <target>Bem-vindo!</target>
                  </trans-unit>
                  <trans-unit id="app.goodbye">
                    <source>Goodbye!</source>
                    <target>Adeus!</target>
                  </trans-unit>
                </body>
              </file>
            </xliff>
            XML);

        $catalog = $this->loader->load($file, $this->locale, 'messages');

        self::assertSame('Bem-vindo!', $catalog->get('app.welcome'));
        self::assertSame('Adeus!', $catalog->get('app.goodbye'));
    }

    #[Test]
    public function loadsXliff20WithoutNamespace(): void
    {
        $file = $this->fixtureDir . '/messages.xliff';
        file_put_contents($file, <<<'XML'
            <?xml version="1.0" encoding="UTF-8"?>
            <xliff version="2.0" srcLang="en" trgLang="pt-BR">
              <file id="messages">
                <unit id="app.welcome">
                  <segment>
                    <source>Welcome!</source>
                    <target>Bem-vindo!</target>
                  </segment>
                </unit>
              </file>
            </xliff>
            XML);

        $catalog = $this->loader->load($file, $this->locale, 'messages');

        self::assertSame('Bem-vindo!', $catalog->get('app.welcome'));
    }

    #[Test]
    public function loadsXliff20WithNamespace(): void
    {
        $file = $this->fixtureDir . '/messages.xliff';
        file_put_contents($file, <<<'XML'
            <?xml version="1.0" encoding="UTF-8"?>
            <xliff xmlns="urn:oasis:names:tc:xliff:document:2.0"
                   version="2.0" srcLang="en" trgLang="pt-BR">
              <file id="messages">
                <unit id="app.hello">
                  <segment>
                    <source>Hello</source>
                    <target>Olá</target>
                  </segment>
                </unit>
              </file>
            </xliff>
            XML);

        $catalog = $this->loader->load($file, $this->locale, 'messages');

        self::assertSame('Olá', $catalog->get('app.hello'));
    }

    #[Test]
    public function fallsBackToSourceWhenTargetMissing(): void
    {
        $file = $this->fixtureDir . '/messages.xlf';
        file_put_contents($file, <<<'XML'
            <?xml version="1.0" encoding="UTF-8"?>
            <xliff version="1.2">
              <file source-language="en" target-language="pt-BR">
                <body>
                  <trans-unit id="app.pending">
                    <source>Untranslated</source>
                  </trans-unit>
                </body>
              </file>
            </xliff>
            XML);

        $catalog = $this->loader->load($file, $this->locale, 'messages');

        self::assertSame('Untranslated', $catalog->get('app.pending'));
    }

    #[Group('fail-closed')]
    #[Test]
    public function throwsOnMalformedXml(): void
    {
        $file = $this->fixtureDir . '/bad.xlf';
        file_put_contents($file, '<<<NOT XML>>>');

        $this->expectException(LoaderException::class);

        $this->loader->load($file, $this->locale, 'messages');
    }

    /**
     * The next parser of the application must find libxml as it left it.
     */
    #[Group('fail-closed')]
    #[Test]
    public function aMalformedFileIsRefusedWithItsLineAndLeavesNoErrorBehind(): void
    {
        $file = $this->fixtureDir . '/bad.xlf';
        file_put_contents($file, "<?xml version=\"1.0\"?>\n<xliff>\n<file></xliff>");
        $previous = libxml_use_internal_errors(false);

        try {
            $this->loader->load($file, $this->locale, 'messages');
            self::fail('The malformed file was read.');
        } catch (UnparseableCatalogException $error) {
            self::assertSame(['path' => $file, 'line' => 3], ['path' => $error->path, 'line' => $error->lineNumber]);
            self::assertSame([], libxml_get_errors());
            self::assertFalse(libxml_use_internal_errors());
        } finally {
            libxml_use_internal_errors($previous);
        }
    }

    #[Test]
    public function throwsOnMissingFile(): void
    {
        $this->expectException(CatalogNotFoundException::class);

        $this->loader->load('/non/existent.xlf', $this->locale, 'messages');
    }

    #[Test]
    public function loadsXliff12WithNamespace(): void
    {
        $file = $this->fixtureDir . '/messages.xlf';
        file_put_contents($file, <<<'XML'
            <?xml version="1.0" encoding="UTF-8"?>
            <xliff xmlns="urn:oasis:names:tc:xliff:document:1.2" version="1.2">
              <file source-language="en" target-language="pt-BR" datatype="plaintext" original="messages">
                <body>
                  <trans-unit id="app.welcome">
                    <source>Welcome!</source>
                    <target>Bem-vindo!</target>
                  </trans-unit>
                </body>
              </file>
            </xliff>
            XML);

        $catalog = $this->loader->load($file, $this->locale, 'messages');

        self::assertSame('Bem-vindo!', $catalog->get('app.welcome'));
    }

    #[Test]
    public function supportsXliffExtensions(): void
    {
        self::assertTrue($this->loader->supports('messages.xlf'));
        self::assertTrue($this->loader->supports('messages.xliff'));
        self::assertFalse($this->loader->supports('messages.json'));
        self::assertFalse($this->loader->supports('messages.xml'));
    }

    #[Test]
    public function skipsUnitsWithoutId(): void
    {
        $file = $this->fixtureDir . '/messages.xlf';
        file_put_contents($file, <<<'XML'
            <?xml version="1.0" encoding="UTF-8"?>
            <xliff version="1.2">
              <file source-language="en" target-language="pt-BR">
                <body>
                  <trans-unit>
                    <source>No ID</source>
                    <target>Sem ID</target>
                  </trans-unit>
                  <trans-unit id="valid.key">
                    <source>Valid</source>
                    <target>Válido</target>
                  </trans-unit>
                </body>
              </file>
            </xliff>
            XML);

        $catalog = $this->loader->load($file, $this->locale, 'messages');

        self::assertNull($catalog->get(''));
        self::assertSame('Válido', $catalog->get('valid.key'));
    }

    #[Test]
    public function concatenatesAllXliff2SegmentsOfAUnit(): void
    {
        $file = $this->fixtureDir . '/segments.xlf';
        file_put_contents($file, <<<'XML'
            <?xml version="1.0" encoding="UTF-8"?>
            <xliff xmlns="urn:oasis:names:tc:xliff:document:2.0" version="2.0" srcLang="en" trgLang="pt-BR">
              <file id="f1">
                <unit id="intro">
                  <segment><source>One.</source><target>Um.</target></segment>
                  <ignorable><source> </source></ignorable>
                  <segment><source>Two.</source><target>Dois.</target></segment>
                </unit>
              </file>
            </xliff>
            XML);

        self::assertSame('Um. Dois.', $this->loader->load($file, $this->locale, 'messages')->get('intro'));
    }

    #[Test]
    public function keepsTextInsideInlineMarkup(): void
    {
        $file = $this->fixtureDir . '/inline.xlf';
        file_put_contents($file, <<<'XML'
            <?xml version="1.0" encoding="UTF-8"?>
            <xliff version="1.2">
              <file source-language="en" target-language="pt-BR" datatype="plaintext" original="m">
                <body>
                  <trans-unit id="greet"><source>Hello bold world</source><target>Olá <g id="1">negrito</g> mundo</target></trans-unit>
                  <trans-unit id="untranslated"><source>Only source</source></trans-unit>
                </body>
              </file>
            </xliff>
            XML);

        $catalog = $this->loader->load($file, $this->locale, 'messages');

        self::assertSame('Olá negrito mundo', $catalog->get('greet'));
        self::assertSame('Only source', $catalog->get('untranslated'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function filesWithADocumentType(): iterable
    {
        yield 'with an entity' => [self::withDocumentType('<!DOCTYPE xliff [<!ENTITY brand "KaririCode">]>', '&brand;')];
        yield 'with an entity of another file' => [self::withDocumentType('<!DOCTYPE xliff [<!ENTITY other SYSTEM "file:///etc/hostname">]>', '&other;')];
        yield 'with an entity in the id of a unit' => [str_replace('id="unit"', 'id="&brand;"', self::withDocumentType('<!DOCTYPE xliff [<!ENTITY brand "KaririCode">]>', 'text'))];
        yield 'without entities' => [self::withDocumentType('<!DOCTYPE xliff>', 'text')];
        yield 'behind a comment' => [self::withDocumentType("<!-- exported -->\n<!DOCTYPE xliff>", 'text')];
        yield 'in UTF-16' => [mb_convert_encoding(str_replace('UTF-8', 'UTF-16', self::withDocumentType('<!DOCTYPE xliff>', 'text')), 'UTF-16', 'UTF-8')];
    }

    #[DataProvider('filesWithADocumentType')]
    #[Group('fail-closed')]
    #[Test]
    public function aFileWithADocumentTypeDeclarationIsRefused(string $xml): void
    {
        $file = $this->fixtureDir . '/declared.xlf';
        file_put_contents($file, $xml);

        $this->expectExceptionObject(UnparseableCatalogException::documentTypeDeclared($file));

        $this->loader->load($file, $this->locale, 'messages');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function filesWhoseEntitiesGrow(): iterable
    {
        $levels = '<!ENTITY e0 "0123456789">';
        foreach (range(1, 6) as $level) {
            $levels .= sprintf('<!ENTITY e%d "%s">', $level, str_repeat(sprintf('&e%d;', $level - 1), 10));
        }

        yield 'inside one another' => [self::withDocumentType("<!DOCTYPE xliff [{$levels}]>", '&e6;')];
        yield 'side by side' => [self::withDocumentType(sprintf('<!DOCTYPE xliff [<!ENTITY e "%s">]>', str_repeat('0123456789', 1000)), str_repeat('&e;', 1000))];
    }

    /**
     * A few kilobytes that would become ten megabytes of text. Some builds of
     * libxml refuse such a file themselves, with a failure of their own.
     */
    #[DataProvider('filesWhoseEntitiesGrow')]
    #[Group('fail-closed')]
    #[Test]
    public function aFileWhoseEntitiesGrowIsRefused(string $xml): void
    {
        $file = $this->fixtureDir . '/entities.xlf';
        file_put_contents($file, $xml);

        $this->expectException(UnparseableCatalogException::class);

        $this->loader->load($file, $this->locale, 'messages');
    }

    #[Test]
    public function aFileWithTheUsualXmlHeaderLoads(): void
    {
        $file = $this->fixtureDir . '/header.xlf';
        file_put_contents($file, <<<'XML'
            <?xml version="1.0" encoding="UTF-8" standalone="yes"?>
            <!-- exported by a translation tool -->
            <?xml-stylesheet type="text/css" href="xliff.css"?>
            <xliff version="1.2">
              <file source-language="en" target-language="pt-BR">
                <body>
                  <trans-unit id="page"><source>Page</source><target><![CDATA[<!DOCTYPE html> abre a página]]></target></trans-unit>
                </body>
              </file>
            </xliff>
            XML);

        self::assertSame('<!DOCTYPE html> abre a página', $this->loader->load($file, $this->locale, 'messages')->get('page'));
    }

    private static function withDocumentType(string $declaration, string $target): string
    {
        return <<<XML
            <?xml version="1.0" encoding="UTF-8"?>
            {$declaration}
            <xliff version="1.2">
              <file source-language="en" target-language="pt-BR">
                <body>
                  <trans-unit id="unit"><source>Unit</source><target>{$target}</target></trans-unit>
                </body>
              </file>
            </xliff>
            XML;
    }
}
