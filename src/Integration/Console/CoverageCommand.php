<?php

declare(strict_types=1);

namespace KaririCode\I18n\Integration\Console;

use KaririCode\Console\Attribute\AsCommand;
use KaririCode\Console\Contract\Command;
use KaririCode\Console\Contract\Input;
use KaririCode\Console\Contract\InputDefinition;
use KaririCode\Console\Contract\Output;
use KaririCode\Console\Core\Formatter\AnsiFormatter;
use KaririCode\Console\Enum\ExitCode;
use KaririCode\Console\ValueObject\OptionDescriptor;
use KaririCode\Contract\Exception\ExceptionInterface;
use KaririCode\I18n\Contract\CoverageAnalyzer;
use KaririCode\I18n\ValueObject\CoverageReport;
use KaririCode\I18n\ValueObject\Locale;

/**
 * i18n:coverage: compares the catalog of every supported locale with the
 * reference locale's, for one domain, prints a line per locale and, where
 * the coverage falls under --min, the keys that are missing or have an empty
 * text; exit 1 then, so a build stops on an incomplete translation
 * (ADR-I18N-012). Without another locale to compare it says so and exits 0.
 *
 * Preconditions: --reference is a supported locale with at least one key
 * in --domain, and --min a number from 0 to 100 (exit 1 otherwise).
 *
 * Thread-safety: stateless between dispatches.
 *
 * Side effects: loads the catalogs; lines to Output.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Core\Input\ArrayInput;
 * use KaririCode\Console\Core\Output\BufferedOutput;
 * use KaririCode\Console\Enum\ExitCode;
 * use KaririCode\I18n\Core\CoverageAnalyzer;
 * use KaririCode\I18n\Core\MessageCatalog;
 * use KaririCode\I18n\Integration\Console\CoverageCommand;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $catalogs = [
 *     'en' => new MessageCatalog(Locale::of('en'), 'messages', ['pay' => 'Pay', 'back' => 'Back']),
 *     'pt-BR' => new MessageCatalog(Locale::of('pt-BR'), 'messages', ['pay' => 'Pagar']),
 * ];
 * $command = new CoverageCommand(new CoverageAnalyzer(
 *     [Locale::of('en'), Locale::of('pt-BR')],
 *     static fn (Locale $locale) => $catalogs[$locale->tag] ?? null,
 * ));
 * $output = new BufferedOutput();
 * $exit = $command->execute(new ArrayInput(options: ['min' => '95']), $output);
 *
 * assert($exit === ExitCode::Failure && str_contains($output->fetch(), 'missing  back'));
 * ```
 *
 * References: ADR-I18N-012; Coverage auditor (README). ARFA 1.3 P4: the
 * console types stay in this edge.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5646
 *
 * @api
 */
#[AsCommand(name: 'i18n:coverage', description: 'Compare every locale with the reference locale and list the missing and empty keys')]
final class CoverageCommand implements Command
{
    public private(set) string $name = 'i18n:coverage';

    public private(set) string $description = 'Compare every locale with the reference locale and list the missing and empty keys';

    public function __construct(
        private readonly CoverageAnalyzer $analyzer,
    ) {}

    #[\Override]
    public function configure(InputDefinition $definition): void
    {
        $definition->addOption(new OptionDescriptor(name: 'reference', description: 'The locale the others are compared with', default: 'en'));
        $definition->addOption(new OptionDescriptor(name: 'domain', description: 'The catalog domain', default: 'messages'));
        $definition->addOption(new OptionDescriptor(name: 'min', description: 'The lowest coverage that passes, in percent', default: '100'));
    }

    #[\Override]
    public function execute(Input $input, Output $output): ExitCode
    {
        $minimum = self::text($input->getOption('min', '100'));

        if (!is_numeric($minimum) || (float) $minimum < 0.0 || (float) $minimum > 100.0) {
            $output->writeln('<e>✗ --min is a percentage from 0 to 100, such as 95.</e>');

            return ExitCode::Failure;
        }

        try {
            $reference = Locale::of(self::text($input->getOption('reference', 'en')));
            $domain = self::text($input->getOption('domain', 'messages'));
            $referenceKeys = $this->analyzer->analyze(locale: $reference, referenceLocale: $reference, domain: $domain)->totalReferenceKeys;
            $reports = $this->analyzer->analyzeAll($reference, $domain);
        } catch (ExceptionInterface $e) {
            $output->writeln('<e>✗ ' . AnsiFormatter::escape($e->getMessage()) . '</e>');

            return ExitCode::Failure;
        }

        if ($referenceKeys === 0) {
            $output->writeln('<e>✗ ' . AnsiFormatter::escape(sprintf('The reference locale %s has no keys in the domain "%s".', $reference->tag, $domain)) . '</e>');

            return ExitCode::Failure;
        }

        if ($reports === []) {
            $output->writeln('<comment>Nothing was compared: supported_locales has no locale besides ' . AnsiFormatter::escape($reference->tag) . '.</comment>');
        }

        return self::report(reports: $reports, minimum: (float) $minimum, output: $output) ? ExitCode::Success : ExitCode::Failure;
    }

    /**
     * Prints a line per locale and the gaps of those under the minimum.
     *
     * @param list<CoverageReport> $reports
     *
     * @return bool whether every locale reaches the minimum
     */
    private static function report(array $reports, float $minimum, Output $output): bool
    {
        $passes = true;

        foreach ($reports as $report) {
            $passed = $report->passes($minimum);
            $passes = $passes && $passed;
            $output->writeln(($passed ? '<info>  pass</info>  ' : '<e>  fail</e>  ') . AnsiFormatter::escape($report->summary()));

            if (!$passed) {
                self::listKeys(label: 'missing', keys: $report->missingKeys, output: $output);
                self::listKeys(label: 'empty', keys: $report->emptyKeys, output: $output);
            }
        }

        return $passes;
    }

    /**
     * @param list<string> $keys
     */
    private static function listKeys(string $label, array $keys, Output $output): void
    {
        foreach ($keys as $key) {
            $output->writeln(sprintf('          %-7s  %s', $label, AnsiFormatter::escape($key)));
        }
    }

    private static function text(mixed $value): string
    {
        return \is_string($value) ? $value : '';
    }
}
