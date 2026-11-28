<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Conformance;

use KaririCode\Exception\ErrorCodeTable;
use KaririCode\I18n\Exception\I18nCode;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * I18nCode against the ecosystem registry of record, CODE-BLOCKS.md of
 * kariricode/exception, read from the installed package (ADR-I18N-008).
 */
#[CoversNothing]
final class CodeBlockRegistryTest extends TestCase
{
    private const string REGISTRY = __DIR__ . '/../../vendor/kariricode/exception/CODE-BLOCKS.md';

    #[Test]
    public function i18nCodeIsAValidCodeTable(): void
    {
        $table = new ErrorCodeTable(I18nCode::class);

        self::assertSame('I18N', $table->prefix);
        self::assertSame([9100, 9199], [$table->block->first, $table->block->last]);
    }

    #[Test]
    public function theRegistryGivesThisPackageItsBlockAndPrefix(): void
    {
        $registry = file(self::REGISTRY, FILE_IGNORE_NEW_LINES);
        self::assertIsArray($registry);
        $rows = array_values(array_filter(
            $registry,
            static fn(string $line): bool => str_contains($line, '| kariricode/i18n |'),
        ));

        self::assertCount(1, $rows, 'one block for kariricode/i18n');
        self::assertMatchesRegularExpression('/\A\| 9100–9199 \| I18N \| kariricode\/i18n \| (released|claimed) \|/u', $rows[0]);
    }

    #[Test]
    public function codesFollowTheDocumentedLayout(): void
    {
        $ranges = [
            'locale tags' => [9100, 9109],
            'catalog files and loaders' => [9110, 9119],
            'formatters and ICU patterns' => [9120, 9129],
            'translations and keys' => [9130, 9139],
            'configuration' => [9160, 9169],
        ];

        foreach (I18nCode::cases() as $case) {
            $inRange = array_filter($ranges, static fn(array $range): bool => $case->value >= $range[0] && $case->value <= $range[1]);
            self::assertCount(1, $inRange, $case->name . ' sits in a documented range');
        }
    }
}
