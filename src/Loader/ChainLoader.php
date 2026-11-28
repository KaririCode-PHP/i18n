<?php

declare(strict_types=1);

namespace KaririCode\I18n\Loader;

use KaririCode\I18n\Contract\Loader;
use KaririCode\I18n\Contract\MessageCatalog;
use KaririCode\I18n\Exception\LoaderException;
use KaririCode\I18n\ValueObject\Locale;

// ── Loader: ChainLoader ──────────────────────────────────────────────

/**
 * Delegates to the first Loader that supports the given resource.
 *
 * Loaders are consulted in registration order.
 * If no loader supports the resource, LoaderException::noLoaderFound()
 * is thrown — fail-fast, never silently returns empty catalog.
 *
 * Example setup (most specific first):
 *   1. XliffLoader   (*.xlf, *.xliff)
 *   2. JsonLoader    (*.json)
 *   3. PhpLoader     (*.php)
 *   4. GetTextLoader (*.po)
 */
final class ChainLoader implements Loader
{
    /** @var list<Loader> */
    private array $loaders = [];

    public function add(Loader $loader): self
    {
        $this->loaders[] = $loader;

        return $this;
    }

    #[\Override]
    public function load(string $resource, Locale $locale, string $domain): MessageCatalog
    {
        foreach ($this->loaders as $loader) {
            if ($loader->supports($resource)) {
                return $loader->load($resource, $locale, $domain);
            }
        }

        throw LoaderException::noLoaderFound($resource);
    }

    #[\Override]
    public function supports(string $resource): bool
    {
        foreach ($this->loaders as $loader) {
            if ($loader->supports($resource)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Convenience factory with all built-in loaders registered.
     */
    public static function withDefaults(): self
    {
        return (new self())
            ->add(new XliffLoader())
            ->add(new JsonLoader())
            ->add(new PhpLoader())
            ->add(new GetTextLoader())
            ->add(new ArrayLoader());
    }
}
