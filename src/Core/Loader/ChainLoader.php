<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core\Loader;

use KaririCode\I18n\Exception\LoaderNotFoundException;
use KaririCode\I18n\Contract\Loader;
use KaririCode\I18n\Contract\MessageCatalog;
use KaririCode\I18n\Exception\LoaderException;
use KaririCode\I18n\ValueObject\Locale;

// ── Loader: ChainLoader ──────────────────────────────────────────────

/**
 * Delegates to the first loader that supports the resource, in
 * registration order, and fails with LoaderException (9114) when none does
 * — it never returns an empty catalog instead. withDefaults() registers the
 * XLIFF, JSON, PHP and gettext loaders.
 *
 * Preconditions: loaders are added most specific first.
 *
 * Thread-safety: add() mutates the chain; share it read-only once built.
 *
 * Side effects: those of the loader it delegates to.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Loader\ChainLoader;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $path = sys_get_temp_dir() . '/i18n-chain-' . getmypid() . '.json';
 * file_put_contents($path, '{"cart": {"title": "Carrinho"}}');
 *
 * $catalog = ChainLoader::withDefaults()->load($path, Locale::of('pt-BR'), 'messages');
 * unlink($path);
 *
 * assert($catalog->get('cart.title') === 'Carrinho');
 * ```
 *
 * References: SPEC-I18N-002; Spec V4.3.3 §5, §8.3 (fail closed). ARFA 1.3
 * P4: formats behind one contract.
 *
 * @see https://en.wikipedia.org/wiki/Chain-of-responsibility_pattern
 *
 * @api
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
                return $loader->load(resource: $resource, locale: $locale, domain: $domain);
            }
        }

        throw LoaderNotFoundException::forResource($resource);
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
            ->add(new GetTextLoader());
    }
}
