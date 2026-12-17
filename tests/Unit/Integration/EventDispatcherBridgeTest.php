<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Unit\Integration;

use KaririCode\I18n\Core\Cache\NullCatalogCache;
use KaririCode\I18n\Core\FallbackChain;
use KaririCode\I18n\Core\MessageCatalogImpl;
use KaririCode\I18n\Core\MessageResolver;
use KaririCode\I18n\Enum\FallbackMode;
use KaririCode\I18n\Event\FallbackTriggered;
use KaririCode\I18n\Event\TranslationMissing;
use KaririCode\I18n\Integration\EventDispatcherBridge;
use KaririCode\I18n\Core\Loader\ArrayLoader;
use KaririCode\I18n\ValueObject\Locale;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;

final class EventDispatcherBridgeTest extends TestCase
{
    #[Test]
    public function forwardsResolverEventsToThePsr14Dispatcher(): void
    {
        $dispatcher = new class implements EventDispatcherInterface {
            /** @var list<object> */
            public array $events = [];

            public function dispatch(object $event): object
            {
                $this->events[] = $event;

                return $event;
            }
        };

        $en = Locale::of('en');
        $ptBr = Locale::of('pt-BR');
        $resolver = new MessageResolver(
            new ArrayLoader(),
            new NullCatalogCache(),
            new FallbackChain($en),
            FallbackMode::ReturnKeyAndDispatchEvent,
            (new EventDispatcherBridge($dispatcher))->listeners(),
        );
        $resolver->addCatalog(new MessageCatalogImpl($en, 'messages', ['greeting' => 'Hello']));
        $resolver->addCatalog(new MessageCatalogImpl($ptBr, 'messages', []));

        self::assertSame('Hello', $resolver->resolve('greeting', $ptBr, 'messages'));
        self::assertSame('missing', $resolver->resolve('missing', $ptBr, 'messages'));

        self::assertCount(2, $dispatcher->events);
        self::assertInstanceOf(FallbackTriggered::class, $dispatcher->events[0]);
        self::assertInstanceOf(TranslationMissing::class, $dispatcher->events[1]);
    }
}
