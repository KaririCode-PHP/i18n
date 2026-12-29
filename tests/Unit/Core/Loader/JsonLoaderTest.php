<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core\Loader;

use KaririCode\I18n\Exception\LoaderException;
use KaririCode\I18n\Core\Loader\JsonLoader;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class JsonLoaderTest extends TestCase
{
    private JsonLoader $loader;
    private Locale $locale;
    private string $fixtureDir;

    protected function setUp(): void
    {
        $this->loader     = new JsonLoader();
        $this->locale     = Locale::of('pt-BR');
        $this->fixtureDir = sys_get_temp_dir() . '/kariricode_i18n_json_' . uniqid();
        mkdir($this->fixtureDir, 0o755, recursive: true);
    }

    protected function tearDown(): void
    {
        array_map('unlink', array_filter((array) glob($this->fixtureDir . '/*.json'), is_string(...)));
        rmdir($this->fixtureDir);
    }

    #[Test]
    public function loadsFlatJson(): void
    {
        $file = $this->fixtureDir . '/messages.json';
        file_put_contents($file, json_encode(['welcome' => 'Bem-vindo!']));

        $catalog = $this->loader->load($file, $this->locale, 'messages');

        self::assertSame('Bem-vindo!', $catalog->get('welcome'));
    }

    #[Test]
    public function loadsNestedJson(): void
    {
        $file = $this->fixtureDir . '/messages.json';
        file_put_contents($file, json_encode(['errors' => ['required' => '{field} é obrigatório.']]));

        $catalog = $this->loader->load($file, $this->locale, 'messages');

        self::assertSame('{field} é obrigatório.', $catalog->get('errors.required'));
    }

    #[Group('fail-closed')]
    #[Test]
    public function throwsOnInvalidJson(): void
    {
        $file = $this->fixtureDir . '/bad.json';
        file_put_contents($file, '{invalid json}');

        $this->expectException(LoaderException::class);

        $this->loader->load($file, $this->locale, 'messages');
    }

    #[Group('fail-closed')]
    #[Test]
    public function throwsWhenJsonRootIsNotObject(): void
    {
        $file = $this->fixtureDir . '/array.json';
        file_put_contents($file, json_encode(['a', 'b', 'c']));

        $this->expectException(LoaderException::class);

        $this->loader->load($file, $this->locale, 'messages');
    }

    #[Test]
    public function supportsJsonExtension(): void
    {
        self::assertTrue($this->loader->supports('messages.json'));
        self::assertFalse($this->loader->supports('messages.php'));
    }

    #[Test]
    public function acceptsAUtf8ByteOrderMark(): void
    {
        $file = $this->fixtureDir . '/bom.json';
        file_put_contents($file, "\u{FEFF}" . '{"hello": "Olá"}');

        self::assertSame('Olá', $this->loader->load($file, $this->locale, 'messages')->get('hello'));
    }
}
