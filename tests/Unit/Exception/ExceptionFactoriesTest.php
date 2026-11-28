<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Exception;

use KaririCode\I18n\Exception\I18nException;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\TestCase;

final class ExceptionFactoriesTest extends TestCase
{
    public function testEveryFactoryBuildsItsTypeWithAUniqueComponentCode(): void
    {
        $codes = [];
        foreach (array_filter((array) glob(__DIR__ . '/../../../src/Exception/*Exception.php'), is_string(...)) as $file) {
            $class = 'KaririCode\\I18n\\Exception\\' . basename($file, '.php');
            self::assertTrue(class_exists($class), $class);

            foreach ((new \ReflectionClass($class))->getMethods(\ReflectionMethod::IS_STATIC) as $factory) {
                if ($factory->getDeclaringClass()->getName() !== $class) {
                    continue;
                }

                $exception = $factory->invokeArgs(null, array_map($this->sampleArgument(...), $factory->getParameters()));

                self::assertInstanceOf($class, $exception, $factory->getName());
                self::assertInstanceOf(I18nException::class, $exception);
                self::assertNotSame('', $exception->getMessage());
                self::assertMatchesRegularExpression('/^I18N_91\d\d$/', $exception->errorCode());
                $codes[$class . '::' . $factory->getName()] = $exception->errorCode();
            }
        }

        self::assertGreaterThanOrEqual(20, count($codes));
        self::assertSame(array_values(array_unique($codes)), array_values($codes), 'error codes must be unique');
    }

    public function testBaseExceptionKeepsCodeAndPrevious(): void
    {
        $previous = new \RuntimeException('cause');
        $exception = new I18nException('message', 'I18N_9199', $previous);

        self::assertSame('I18N_9199', $exception->errorCode());
        self::assertSame($previous, $exception->getPrevious());
    }

    private function sampleArgument(\ReflectionParameter $parameter): mixed
    {
        $type = $parameter->getType();
        $name = $type instanceof \ReflectionNamedType ? $type->getName() : 'mixed';

        return match ($name) {
            'string' => 'sample',
            'int' => 3,
            'array' => ['a', 'b'],
            Locale::class => Locale::of('en'),
            \Throwable::class => new \RuntimeException('previous'),
            default => null,
        };
    }
}
