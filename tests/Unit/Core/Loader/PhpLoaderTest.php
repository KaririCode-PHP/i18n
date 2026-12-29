<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core\Loader;

use KaririCode\I18n\Exception\CatalogNotFoundException;
use KaririCode\I18n\Exception\LoaderException;
use KaririCode\I18n\Core\Loader\PhpLoader;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PhpLoaderTest extends TestCase
{
    private PhpLoader $loader;
    private Locale $locale;
    private string $fixtureDir;

    protected function setUp(): void
    {
        $this->loader     = new PhpLoader();
        $this->locale     = Locale::of('en');
        $this->fixtureDir = sys_get_temp_dir() . '/kariricode_i18n_test_' . uniqid();
        mkdir($this->fixtureDir, 0o755, recursive: true);
    }

    protected function tearDown(): void
    {
        array_map('unlink', array_filter((array) glob($this->fixtureDir . '/*.php'), is_string(...)));
        rmdir($this->fixtureDir);
    }

    #[Test]
    public function loadsFlatPhpArray(): void
    {
        $file = $this->fixtureDir . '/messages.php';
        file_put_contents($file, "<?php\nreturn ['hello' => 'Hello!'];\n");

        $catalog = $this->loader->load($file, $this->locale, 'messages');

        self::assertSame('Hello!', $catalog->get('hello'));
    }

    #[Test]
    public function loadsNestedPhpArray(): void
    {
        $file = $this->fixtureDir . '/messages.php';
        file_put_contents($file, "<?php\nreturn ['errors' => ['required' => 'Required!']];\n");

        $catalog = $this->loader->load($file, $this->locale, 'messages');

        self::assertSame('Required!', $catalog->get('errors.required'));
    }

    #[Test]
    public function throwsOnMissingFile(): void
    {
        $this->expectException(CatalogNotFoundException::class);

        $this->loader->load('/non/existent.php', $this->locale, 'messages');
    }

    #[Group('fail-closed')]
    #[Test]
    public function throwsWhenFileDoesNotReturnArray(): void
    {
        $file = $this->fixtureDir . '/bad.php';
        file_put_contents($file, "<?php\nreturn 'not an array';\n");

        $this->expectException(LoaderException::class);

        $this->loader->load($file, $this->locale, 'messages');
    }

    #[Test]
    public function supportsPhpExtension(): void
    {
        self::assertTrue($this->loader->supports('messages.php'));
        self::assertFalse($this->loader->supports('messages.json'));
    }
}
