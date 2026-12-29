<?php

declare(strict_types=1);

namespace KaririCode\I18n\Integration;

use KaririCode\I18n\Exception\InvalidCatalogMessageException;
use KaririCode\I18n\Contract\CatalogCache;
use KaririCode\I18n\Contract\MessageCatalog as MessageCatalogContract;
use KaririCode\I18n\Core\MessageCatalog;
use KaririCode\I18n\ValueObject\Locale;
use Psr\SimpleCache\CacheInterface;

// ── Integration: CacheBridge ─────────────────────────────────────────
// Adapts PSR-16 SimpleCache to the CatalogCache contract.
// Suitable for Redis (via kariricode/cache) and APCu in production.
// ADR-I18N-003: Production catalog caching strategy.
// ─────────────────────────────────────────────────────────────────────

/**
 * Shares built catalogs between workers through a PSR-16 cache, so each
 * worker does not parse the same translation files again. A catalog is
 * stored as a plain array (format version, generation, locale tag, domain,
 * messages) and rebuilt through MessageCatalog on read, which validates
 * every message again. Nothing is unserialized (Spec V4.3.3 §23.4): an entry
 * of another format, generation, locale or domain, or that fails validation,
 * is a miss.
 *
 * The key is "i18n.{posix tag}.{domain}", such as "i18n.pt_BR.messages", or
 * "i18n." and 40 characters of a SHA-256 digest when the readable key has a
 * character or a length that PSR-16 does not guarantee. The key without the
 * domain holds the generation of the locale, a random text that each of its
 * entries repeats: invalidateLocale() deletes it, and every entry of the
 * locale becomes a miss for all the processes that share the backend.
 *
 * Preconditions: the backend stores arrays, as PSR-16 requires. A backend
 * that expires values without a TTL ends the entries of a locale with its
 * generation.
 *
 * Thread-safety: holds only the backend and the default TTL.
 *
 * Side effects: reads and writes the backend; a failing backend is a miss
 * or a skipped write, never an error. The generation costs one more read for
 * each get() that finds an entry and for each set(), one for each locale in
 * warm(), and a write the first time. The entries that invalidateLocale()
 * leaves behind take space until their TTL ends.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\MessageCatalog;
 * use KaririCode\I18n\Integration\CacheBridge;
 * use KaririCode\I18n\ValueObject\Locale;
 * use Psr\SimpleCache\CacheInterface;
 *
 * // Any PSR-16 cache serves; this one keeps the entries in an array
 * $psr16 = new class implements CacheInterface {
 *     public array $items = [];
 *     public function get(string $key, mixed $default = null): mixed
 *     {
 *         return $this->items[$key] ?? $default;
 *     }
 *     public function set(string $key, mixed $value, null|int|DateInterval $ttl = null): bool
 *     {
 *         $this->items[$key] = $value;
 *         return true;
 *     }
 *     public function delete(string $key): bool { unset($this->items[$key]); return true; }
 *     public function clear(): bool { $this->items = []; return true; }
 *     public function getMultiple(iterable $keys, mixed $default = null): iterable { return []; }
 *     public function setMultiple(iterable $values, null|int|DateInterval $ttl = null): bool
 *     {
 *         return true;
 *     }
 *     public function deleteMultiple(iterable $keys): bool { return true; }
 *     public function has(string $key): bool { return isset($this->items[$key]); }
 * };
 * $cache = new CacheBridge($psr16, defaultTtl: 86400);
 * $cache->set(new MessageCatalog(Locale::of('en'), 'messages', ['pay' => 'Pay']));
 *
 * assert(array_keys($psr16->items) === ['i18n.en', 'i18n.en.messages']);
 * assert($cache->get(Locale::of('en'), 'messages')?->stats()->fromCache === true);
 *
 * $cache->invalidateLocale(Locale::of('en'));
 * assert($cache->get(Locale::of('en'), 'messages') === null);
 * ```
 *
 * References: ADR-I18N-003; Spec V4.3.3 §23.4. ARFA 1.3 P4: any PSR-16
 * backend.
 *
 * @see https://www.php-fig.org/psr/psr-16/
 *
 * @api
 */
final class CacheBridge implements CatalogCache
{
    private const string KEY_PREFIX = 'i18n.';

    /** The keys that PSR-16 makes every backend accept. */
    private const string PORTABLE_KEY = '/\A[A-Za-z0-9_.]{1,64}\z/';

    /** Version of the stored array; entries of another version are misses. */
    private const int FORMAT = 2;

    public function __construct(
        private readonly CacheInterface $psr16,
        private readonly int $defaultTtl = 3600,
    ) {}

    #[\Override]
    public function get(Locale $locale, string $domain): ?MessageCatalogContract
    {
        try {
            $entry = self::arrayOrNull($this->psr16->get(self::cacheKey($locale, $domain)));
            // Asked second, so a domain that the backend lacks costs one read for each message, not two.
            $generation = $entry === null ? null : $this->generation($locale);
            $messages = $generation === null ? null : self::messagesOf(entry: $entry, generation: $generation, locale: $locale, domain: $domain);
        } catch (\Throwable) {
            return null; // Never let cache failures break translation
        }

        if ($messages === null) {
            return null;
        }

        try {
            return new MessageCatalog(locale: $locale, domain: $domain, messages: $messages, fromCache: true);
        } catch (InvalidCatalogMessageException) {
            return null;
        }
    }

    #[\Override]
    public function set(MessageCatalogContract $catalog, ?int $ttl = null): void
    {
        try {
            $generation = $this->generation($catalog->locale()) ?? $this->newGeneration($catalog->locale());
            // By position: PSR-16 fixes the order of the parameters, and a cache may name them in its own way.
            $this->psr16->set(...[
                self::cacheKey($catalog->locale(), $catalog->domain()),
                self::entry($catalog, $generation),
                $ttl ?? $this->defaultTtl,
            ]);
        } catch (\Throwable) {
            // Cache write failures are silent — MessageResolver falls back to disk
        }
    }

    #[\Override]
    public function invalidate(Locale $locale, string $domain): void
    {
        try {
            $this->psr16->delete(self::cacheKey($locale, $domain));
        } catch (\Throwable) {
        }
    }

    #[\Override]
    public function invalidateLocale(Locale $locale): void
    {
        try {
            $this->psr16->delete(self::generationKey($locale));
        } catch (\Throwable) {
        }
    }

    #[\Override]
    public function warm(array $catalogs, ?int $ttl = null): void
    {
        $values = [];
        $generations = [];

        try {
            foreach ($catalogs as $catalog) {
                $locale = $catalog->locale();
                $generations[$locale->tag] ??= $this->generation($locale) ?? $this->newGeneration($locale);
                $values[self::cacheKey($locale, $catalog->domain())] = self::entry($catalog, $generations[$locale->tag]);
            }

            $this->psr16->setMultiple($values, $ttl ?? $this->defaultTtl);
        } catch (\Throwable) {
        }
    }

    /**
     * The messages of a stored entry, or null when the entry is not a
     * current-format array of this generation, locale and domain.
     *
     * @return array<array-key, mixed>|null
     */
    private static function messagesOf(mixed $entry, string $generation, Locale $locale, string $domain): ?array
    {
        if (!is_array($entry) || !isset($entry['messages']) || !is_array($entry['messages'])) {
            return null;
        }

        foreach (self::header(generation: $generation, locale: $locale, domain: $domain) as $field => $expected) {
            if (($entry[$field] ?? null) !== $expected) {
                return null;
            }
        }

        return $entry['messages'];
    }

    /**
     * The fields that tell which catalog an entry holds.
     *
     * @return array{format: int, generation: string, locale: string, domain: string}
     */
    private static function header(string $generation, Locale $locale, string $domain): array
    {
        return ['format' => self::FORMAT, 'generation' => $generation, 'locale' => $locale->tag, 'domain' => $domain];
    }

    /**
     * @return array{format: int, generation: string, locale: string, domain: string, messages: array<string, string>}
     */
    private static function entry(MessageCatalogContract $catalog, string $generation): array
    {
        $messages = [];
        foreach ($catalog->keys() as $key) {
            $messages[$key] = $catalog->get($key) ?? '';
        }

        return [...self::header(generation: $generation, locale: $catalog->locale(), domain: $catalog->domain()), 'messages' => $messages];
    }

    /**
     * The generation that the valid entries of the locale repeat, or null
     * when it has none: nothing was stored, or the locale was invalidated.
     */
    private function generation(Locale $locale): ?string
    {
        return self::textOrNull($this->psr16->get(self::generationKey($locale)));
    }

    private static function textOrNull(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }

    /**
     * @return array<array-key, mixed>|null
     */
    private static function arrayOrNull(mixed $value): ?array
    {
        return is_array($value) ? $value : null;
    }

    /**
     * Stores a new generation for the locale. It is random, so the entries
     * of an earlier generation never become valid again.
     */
    private function newGeneration(Locale $locale): string
    {
        $generation = bin2hex(random_bytes(16));
        $this->psr16->set(self::generationKey($locale), $generation);

        return $generation;
    }

    private static function generationKey(Locale $locale): string
    {
        return self::portableKey($locale->toPosix());
    }

    private static function cacheKey(Locale $locale, string $domain): string
    {
        return self::portableKey($locale->toPosix() . '.' . $domain);
    }

    private static function portableKey(string $name): string
    {
        $key = self::KEY_PREFIX . $name;

        return preg_match(self::PORTABLE_KEY, $key) === 1
            ? $key
            : self::KEY_PREFIX . substr(string: hash(algo: 'sha256', data: $name), offset: 0, length: 40);
    }
}
