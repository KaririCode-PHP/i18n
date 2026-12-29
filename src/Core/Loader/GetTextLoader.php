<?php

declare(strict_types=1);

namespace KaririCode\I18n\Core\Loader;

use KaririCode\I18n\Exception\UnparseableCatalogException;
use KaririCode\I18n\Contract\Loader;
use KaririCode\I18n\Contract\MessageCatalog as MessageCatalogContract;
use KaririCode\I18n\Core\MessageCatalog;
use KaririCode\I18n\Exception\CatalogNotFoundException;
use KaririCode\I18n\Exception\LoaderException;
use KaririCode\I18n\ValueObject\Locale;

// ── Loader: GetTextLoader ────────────────────────────────────────────
// Pure PHP .po parser — no gettext extension required.
// Handles plural forms (msgid_plural / msgstr[n]).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reads GNU gettext .po source files in pure PHP (no ext-gettext). String
 * literals are C-escaped as gettext writes them; plural forms are stored as
 * "msgid[0]", "msgid[1]"…, and the first one also under the msgid. The
 * header, texts without a translation and entries marked "fuzzy" are
 * skipped, as in msgfmt: msgmerge marks a translation that a person has to
 * check. msgctxt is read but not part of the key. Binary .mo files are not
 * supported.
 *
 *   msgid "%d item"
 *   msgid_plural "%d items"
 *   msgstr[0] "%d item"
 *   msgstr[1] "%d itens"
 *
 * Preconditions: the file is UTF-8, with or without a byte order mark; a
 * line that is not a quoted string raises LoaderException (9111) with its
 * number.
 *
 * Thread-safety: holds no state.
 *
 * Side effects: reads the file.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Loader\GetTextLoader;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $path = sys_get_temp_dir() . '/i18n-' . getmypid() . '.po';
 * file_put_contents($path, "msgid \"Pay\"\nmsgstr \"Pagar\"\n");
 *
 * $catalog = new GetTextLoader()->load($path, Locale::of('pt-BR'), 'messages');
 * unlink($path);
 *
 * assert($catalog->get('Pay') === 'Pagar');
 * ```
 *
 * References: SPEC-I18N-002; Spec V4.3.3 §5. ARFA 1.3 P4: no extension
 * required.
 *
 * @see https://www.gnu.org/software/gettext/manual/html_node/PO-Files.html
 *
 * @api
 */
final class GetTextLoader implements Loader
{
    /**
     * An entry: the text of each keyword (msgid, msgid_plural, msgstr, msgctxt)
     * and of each msgstr[n], and whether a comment above it says "fuzzy".
     */
    private const array EMPTY_ENTRY = ['texts' => [], 'plurals' => [], 'fuzzy' => false];

    /** A line of flags such as "#, php-format, fuzzy"; since 2025 the format lets "#=" start one too. */
    private const string FUZZY = '/^#[,=](?:.*[\s,])?fuzzy(?:[\s,].*)?\z/';

    #[\Override]
    public function load(string $resource, Locale $locale, string $domain): MessageCatalogContract
    {
        if (!is_file($resource)) {
            throw CatalogNotFoundException::fileNotFound($resource);
        }

        $start = microtime(true);

        $raw = file_get_contents($resource);
        if ($raw === false) {
            throw CatalogNotFoundException::fileNotFound($resource);
        }

        // A byte order mark would hide the keyword of the first line.
        if (str_starts_with($raw, "\u{FEFF}")) {
            $raw = substr($raw, 3);
        }

        $messages = self::parsePo($raw, $resource);
        $elapsed = (microtime(true) - $start) * 1000.0;

        return new MessageCatalog(locale: $locale, domain: $domain, messages: $messages, loadTimeMs: $elapsed);
    }

    #[\Override]
    public function supports(string $resource): bool
    {
        return str_ends_with($resource, '.po');
    }

    // ── Internal ─────────────────────────────────────────────────────────

    /**
     * @return array<string, string>
     */
    private static function parsePo(string $content, string $resource): array
    {
        $messages = [];

        foreach (self::entries($content, $resource) as $entry) {
            foreach (self::translations($entry) as $key => $text) {
                $messages[$key] = $text;
            }
        }

        return $messages;
    }

    /**
     * Parse PO entries line by line. A blank line, a comment or a second
     * `msgid` ends an entry; string literals are C-escaped, as in gettext.
     *
     * @return \Generator<int, array{texts: array<string, string>, plurals: array<int, string>, fuzzy: bool}>
     */
    private static function entries(string $content, string $resource): \Generator
    {
        $entry = self::EMPTY_ENTRY;
        $field = null;

        foreach (explode("\n", $content) as $number => $line) {
            $line = rtrim($line);

            if ($line === '' || str_starts_with($line, '#')) {
                yield $entry;
                $entry = self::entryBelow($line, $entry);
                $field = null;

                continue;
            }

            if (str_starts_with($line, 'msgid ') && isset($entry['texts']['msgid'])) {
                yield $entry;
                $entry = self::EMPTY_ENTRY;
            }

            [$field, $literal] = self::split($line, $field);

            if ($field !== null) {
                $entry = self::append(entry: $entry, field: $field, text: self::unquote(literal: $literal, resource: $resource, line: $number + 1));
            }
        }

        yield $entry;
    }

    /**
     * The entry that starts below a blank line or a comment. It is fuzzy when
     * the comment says so, or when one above it did and no entry came between;
     * an obsolete entry ("#~") takes the marks above it.
     *
     * @param array{texts: array<string, string>, plurals: array<int, string>, fuzzy: bool} $above
     *
     * @return array{texts: array<string, string>, plurals: array<int, string>, fuzzy: bool}
     */
    private static function entryBelow(string $line, array $above): array
    {
        $stillMarked = $above['fuzzy'] && $above['texts'] === [] && !str_starts_with($line, '#~');

        return ['fuzzy' => $stillMarked || preg_match(self::FUZZY, $line) === 1] + self::EMPTY_ENTRY;
    }

    /**
     * The field a line writes to and its string literal. A continuation
     * line ("…") keeps writing to the previous field; an unknown keyword
     * stops writing until the next known one.
     *
     * @return array{0: string|int|null, 1: string}
     */
    private static function split(string $line, string|int|null $field): array
    {
        if (str_starts_with($line, '"')) {
            return [$field, $line];
        }

        if (preg_match(pattern: '/^msgstr\[(\d+)\]\s*(".*)\z/', subject: $line, matches: $match) === 1) {
            return [(int) $match[1], $match[2]];
        }

        $keyword = strstr(haystack: $line, needle: ' ', before_needle: true);

        return in_array(needle: $keyword, haystack: ['msgid', 'msgid_plural', 'msgstr', 'msgctxt'], strict: true)
            ? [$keyword, ltrim(substr($line, strlen($keyword)))]
            : [null, ''];
    }

    /**
     * @param array{texts: array<string, string>, plurals: array<int, string>, fuzzy: bool} $entry
     *
     * @return array{texts: array<string, string>, plurals: array<int, string>, fuzzy: bool}
     */
    private static function append(array $entry, string|int $field, string $text): array
    {
        if (is_int($field)) {
            $entry['plurals'][$field] = ($entry['plurals'][$field] ?? '') . $text;

            return $entry;
        }

        $entry['texts'][$field] = ($entry['texts'][$field] ?? '') . $text;

        return $entry;
    }

    /**
     * Decode one PO string literal: exactly one quote on each side, C
     * escapes inside (\n, \t, \", \\, octal and hex).
     */
    private static function unquote(string $literal, string $resource, int $line): string
    {
        $literal = trim($literal);

        if (strlen($literal) < 2 || !str_starts_with($literal, '"') || !str_ends_with($literal, '"')) {
            throw UnparseableCatalogException::poLineNotQuoted(path: $resource, lineNumber: $line);
        }

        return stripcslashes(substr(string: $literal, offset: 1, length: -1));
    }

    /**
     * The translations of a finished entry, by key: plural forms as
     * "msgid[n]", and the first one also under the msgid itself. The header
     * (empty msgid), a fuzzy entry and an empty text give none, so the
     * fallback chain applies.
     *
     * @param array{texts: array<string, string>, plurals: array<int, string>, fuzzy: bool} $entry
     *
     * @return array<string, string>
     */
    private static function translations(array $entry): array
    {
        $msgid = $entry['texts']['msgid'] ?? '';

        if ($msgid === '' || $entry['fuzzy']) {
            return [];
        }

        $texts = [$msgid => $entry['texts']['msgstr'] ?? ''];

        if ($entry['plurals'] !== [] && isset($entry['texts']['msgid_plural'])) {
            foreach ($entry['plurals'] as $index => $plural) {
                $texts["{$msgid}[{$index}]"] = $plural;
            }
            $texts[$msgid] = $entry['plurals'][0] ?? '';
        }

        return array_filter($texts, static fn(string $text): bool => $text !== '');
    }
}
