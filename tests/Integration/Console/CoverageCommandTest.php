<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Integration\Console;

use KaririCode\Console\Core\Application;
use KaririCode\Console\Core\Input\ArrayInput;
use KaririCode\Console\Core\Output\BufferedOutput;
use KaririCode\Console\Enum\ExitCode;
use KaririCode\Console\Provider\ConsoleServiceProvider;
use KaririCode\I18n\Core\CoverageAnalyzer;
use KaririCode\I18n\Core\MessageCatalog;
use KaririCode\I18n\Integration\Console\CoverageCommand;
use KaririCode\I18n\Provider\I18nServiceProvider;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(CoverageCommand::class)]
final class CoverageCommandTest extends TestCase
{
    #[Test]
    public function listsTheMissingKeysAndFailsUnderTheMinimum(): void
    {
        $dir = sys_get_temp_dir() . '/i18n-coverage-' . bin2hex(random_bytes(6));
        mkdir($dir);
        file_put_contents($dir . '/en.php', "<?php return ['app' => ['welcome' => 'Welcome', 'bye' => 'Bye']];");
        file_put_contents($dir . '/pt-BR.php', "<?php return ['app' => ['welcome' => 'Bem-vindo']];");

        $analyzer = I18nServiceProvider::create([
            'default_locale' => 'en',
            'supported_locales' => ['en', 'pt-BR'],
            'translation_paths' => ['en' => ['messages' => $dir . '/en.php'], 'pt-BR' => ['messages' => $dir . '/pt-BR.php']],
        ])->coverageAnalyzer();
        $console = ConsoleServiceProvider::buildApplication()->add(new CoverageCommand($analyzer));

        $strict = new BufferedOutput();
        self::assertSame(ExitCode::Failure, $console->run('i18n:coverage', new ArrayInput([]), $strict)->exitCode);
        $report = $strict->fetch();
        self::assertStringContainsString('fail  [pt-BR/en] messages: 50.00% coverage', $report);
        self::assertStringContainsString('missing  app.bye', $report);

        self::assertSame(ExitCode::Success, $console->run('i18n:coverage', new ArrayInput([], ['min' => '50']), new BufferedOutput())->exitCode);
        self::assertSame(ExitCode::Failure, $console->run('i18n:coverage', new ArrayInput([], ['min' => 'all']), new BufferedOutput())->exitCode);

        unlink($dir . '/en.php');
        unlink($dir . '/pt-BR.php');
        rmdir($dir);
    }

    #[Test]
    public function listsEveryKeyThatLowersTheCoverage(): void
    {
        $catalogs = [
            'en' => ['pay' => 'Pay', 'back' => 'Back', '404' => 'Not found'],
            'pt-BR' => ['pay' => 'Pagar', 'back' => ''],
        ];
        $output = new BufferedOutput();

        $result = self::console($catalogs)->run('i18n:coverage', new ArrayInput([]), $output);

        self::assertSame(ExitCode::Failure, $result->exitCode);
        self::assertSame(
            <<<'TEXT'
                  fail  [pt-BR/en] messages: 33.33% coverage — 1 missing, 1 empty, 0 extra
                          missing  404
                          empty    back
                TEXT,
            rtrim($output->fetch()),
        );
    }

    /**
     * The other locales may be missing from the option `supported_locales`.
     */
    #[Test]
    public function saysWhenThereIsNoOtherLocaleToCompare(): void
    {
        $output = new BufferedOutput();

        $result = self::console(['en' => ['pay' => 'Pay']])->run('i18n:coverage', new ArrayInput([]), $output);

        self::assertSame(ExitCode::Success, $result->exitCode);
        self::assertSame('Nothing was compared: supported_locales has no locale besides en.', trim($output->fetch()));
    }

    /**
     * @param array<string, array<array-key, string>> $catalogs the messages of each supported locale
     */
    private static function console(array $catalogs): Application
    {
        $analyzer = new CoverageAnalyzer(
            array_map(Locale::of(...), array_keys($catalogs)),
            static fn(Locale $locale, string $domain): MessageCatalog => new MessageCatalog($locale, $domain, $catalogs[$locale->tag]),
        );

        return ConsoleServiceProvider::buildApplication()->add(new CoverageCommand($analyzer));
    }

    /**
     * @param list<string> $supported
     */
    #[Test]
    #[TestWith([['en', 'pt-BR'], '100'])]
    #[TestWith([['en', 'pt-BR'], '0'])]
    #[TestWith([['en'], '100'])]
    public function failsWhenTheReferenceHasNoKeys(array $supported, string $minimum): void
    {
        $analyzer = new CoverageAnalyzer(
            array_map(Locale::of(...), $supported),
            static fn(Locale $locale, string $domain): ?MessageCatalog => $domain === 'messages'
                ? new MessageCatalog($locale, $domain, ['pay' => 'Pay'])
                : null,
        );
        $console = ConsoleServiceProvider::buildApplication()->add(new CoverageCommand($analyzer));
        $output = new BufferedOutput();

        $misspelled = $console->run('i18n:coverage', new ArrayInput([], ['domain' => 'mesages', 'min' => $minimum]), $output);

        self::assertSame(ExitCode::Failure, $misspelled->exitCode);
        self::assertSame('✗ The reference locale en has no keys in the domain "mesages".', trim($output->fetch()));
        self::assertSame(ExitCode::Success, $console->run('i18n:coverage', new ArrayInput([]), new BufferedOutput())->exitCode);
    }
}
