<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Integration\Console;

use KaririCode\Console\Core\Input\ArrayInput;
use KaririCode\Console\Core\Output\BufferedOutput;
use KaririCode\Console\Enum\ExitCode;
use KaririCode\Console\Provider\ConsoleServiceProvider;
use KaririCode\I18n\Integration\Console\CoverageCommand;
use KaririCode\I18n\Provider\I18nServiceProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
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
        self::assertStringContainsString('missing  app.bye', $strict->fetch());

        self::assertSame(ExitCode::Success, $console->run('i18n:coverage', new ArrayInput([], ['min' => '50']), new BufferedOutput())->exitCode);
        self::assertSame(ExitCode::Failure, $console->run('i18n:coverage', new ArrayInput([], ['min' => 'all']), new BufferedOutput())->exitCode);

        unlink($dir . '/en.php');
        unlink($dir . '/pt-BR.php');
        rmdir($dir);
    }
}
