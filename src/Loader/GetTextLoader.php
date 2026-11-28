<?php

declare(strict_types=1);

namespace KaririCode\I18n\Loader;

use KaririCode\I18n\Contract\Loader;
use KaririCode\I18n\Contract\MessageCatalog;
use KaririCode\I18n\Core\MessageCatalogImpl;
use KaririCode\I18n\Exception\CatalogNotFoundException;
use KaririCode\I18n\Exception\LoaderException;
use KaririCode\I18n\ValueObject\Locale;

// ── Loader: GetTextLoader ────────────────────────────────────────────
// Pure PHP .po parser — no gettext extension required.
// Handles plural forms (msgid_plural / msgstr[n]).
// ─────────────────────────────────────────────────────────────────────

/**
 * Loads translations from GNU Gettext .po (source) files.
 *
 * Pure PHP implementation — ext-gettext is NOT required.
 * Plural forms are stored as "key[0]", "key[1]", "key[2]" variants
 * and resolved by the plural engine at format time.
 *
 * Only .po source files are supported.
 * Binary .mo files are not parsed (prefer .po + cache).
 *
 * Standard .po format:
 * ```po
 * msgid "hello"
 * msgstr "Olá"
 *
 * msgid "%d item"
 * msgid_plural "%d items"
 * msgstr[0] "%d item"
 * msgstr[1] "%d itens"
 * ```
 */
final class GetTextLoader implements Loader
{
    /** An entry: the text of each keyword (msgid, msgid_plural, msgstr, msgctxt) and of each msgstr[n]. */
    private const array EMPTY_ENTRY = ['texts' => [], 'plurals' => []];

    #[\Override]
    public function load(string $resource, Locale $locale, string $domain): MessageCatalog
    {
        if (!is_file($resource)) {
            throw CatalogNotFoundException::fileNotFound($resource);
        }

        $start = microtime(true);

        $raw = file_get_contents($resource);
        if ($raw === false) {
            throw CatalogNotFoundException::fileNotFound($resource);
        }

        $messages = $this->parsePo($raw, $resource);
        $elapsed = (microtime(true) - $start) * 1000.0;

        return new MessageCatalogImpl($locale, $domain, $messages, $elapsed);
    }

    #[\Override]
    public function supports(string $resource): bool
    {
        return str_ends_with($resource, '.po');
    }

    // ── Internal ─────────────────────────────────────────────────────────

    /**
     * Parse PO entries line by line. A blank line, a comment or a second
     * `msgid` ends an entry; string literals are C-escaped, as in gettext.
     *
     * @return array<string, string>
     */
    private function parsePo(string $content, string $resource): array
    {
        $messages = [];
        $entry = self::EMPTY_ENTRY;
        $field = null;

        foreach (explode("\n", $content) as $number => $line) {
            $line = rtrim($line);

            if ($line === '' || str_starts_with($line, '#')) {
                $messages = self::withEntry($messages, $entry);
                $entry = self::EMPTY_ENTRY;
                $field = null;

                continue;
            }

            if (str_starts_with($line, 'msgid ') && isset($entry['texts']['msgid'])) {
                $messages = self::withEntry($messages, $entry);
                $entry = self::EMPTY_ENTRY;
            }

            [$field, $literal] = self::split($line, $field);

            if ($field !== null) {
                $entry = self::append($entry, $field, self::unquote($literal, $resource, $number + 1));
            }
        }

        return self::withEntry($messages, $entry);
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

        if (preg_match('/^msgstr\[(\d+)\]\s*(".*)\z/', $line, $match) === 1) {
            return [(int) $match[1], $match[2]];
        }

        $keyword = strstr($line, ' ', true);

        return in_array($keyword, ['msgid', 'msgid_plural', 'msgstr', 'msgctxt'], true)
            ? [$keyword, ltrim(substr($line, strlen($keyword)))]
            : [null, ''];
    }

    /**
     * @param array{texts: array<string, string>, plurals: array<int, string>} $entry
     *
     * @return array{texts: array<string, string>, plurals: array<int, string>}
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
            throw LoaderException::parseError($resource, "line {$line} is not a quoted PO string");
        }

        return stripcslashes(substr($literal, 1, -1));
    }

    /**
     * Store a finished entry. The header (empty msgid) and untranslated
     * entries are skipped; plural forms are stored as "msgid[n]", and the
     * first one also under the msgid itself.
     *
     * @param array<string, string> $messages
     * @param array{texts: array<string, string>, plurals: array<int, string>} $entry
     *
     * @return array<string, string>
     */
    private static function withEntry(array $messages, array $entry): array
    {
        $msgid = $entry['texts']['msgid'] ?? '';

        if ($msgid === '') {
            return $messages;
        }

        if ($entry['plurals'] !== [] && isset($entry['texts']['msgid_plural'])) {
            foreach ($entry['plurals'] as $index => $plural) {
                $messages["{$msgid}[{$index}]"] = $plural;
            }
            $messages[$msgid] = $entry['plurals'][0] ?? $msgid;

            return $messages;
        }

        $msgstr = $entry['texts']['msgstr'] ?? '';

        if ($msgstr !== '') {
            $messages[$msgid] = $msgstr;
        }

        return $messages;
    }
}
