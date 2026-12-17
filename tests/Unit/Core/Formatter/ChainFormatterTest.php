<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Core\Formatter;

use KaririCode\I18n\Exception\FormatterException;
use KaririCode\I18n\Exception\I18nCode;
use KaririCode\I18n\Core\Formatter\ChainFormatter;
use KaririCode\I18n\Core\Formatter\CldrMessageFormatter;
use KaririCode\I18n\Core\Formatter\SimpleFormatter;
use KaririCode\I18n\Core\Plural\CldrPluralEngine;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ChainFormatterTest extends TestCase
{
    #[Test]
    public function routesToTheFirstSupportingFormatter(): void
    {
        // The composition ChainFormatter::create() builds without ext-intl.
        $chain = (new ChainFormatter())
            ->add(new CldrMessageFormatter(new CldrPluralEngine()))
            ->add(new SimpleFormatter());
        $en = Locale::of('en');

        self::assertSame('3 items', $chain->format('{n, plural, one {# item} other {# items}}', ['n' => 3], $en));
        self::assertSame('Hi Ann', $chain->format('Hi {name}', ['name' => 'Ann'], $en));
    }

    #[Test]
    public function throwsWhenNoFormatterSupportsTheTemplate(): void
    {
        $chain = (new ChainFormatter())->add(new SimpleFormatter());

        self::assertFalse($chain->supports('{n, plural, other {#}}'));

        try {
            $chain->format('{n, plural, other {#}}', ['n' => 1], Locale::of('en'));
            self::fail('Expected FormatterException');
        } catch (FormatterException $e) {
            self::assertSame(I18nCode::NoFormatterFound, $e->errorCode);
        }
    }

    #[RequiresPhpExtension('intl')]
    #[Test]
    public function createPrefersIcuWhenIntlIsLoaded(): void
    {
        // Only IcuFormatter groups digits — "1,000" proves it handled the call.
        $formatted = ChainFormatter::create()->format('{n, plural, one {# item} other {# items}}', ['n' => 1000], Locale::of('en'));

        self::assertSame('1,000 items', $formatted);
    }
}
