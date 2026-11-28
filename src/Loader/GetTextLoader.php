<?php

declare(strict_types=1);

namespace KaririCode\I18n\Loader;

use KaririCode\I18n\Contract\Loader;
use KaririCode\I18n\Contract\MessageCatalog;
use KaririCode\I18n\Core\MessageCatalogImpl;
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
    #[\Override]
    public function load(string $resource, Locale $locale, string $domain): MessageCatalog
    {
        if (!is_file($resource)) {
            throw LoaderException::fileNotFound($resource);
        }

        $start = microtime(true);

        $raw = file_get_contents($resource);
        if ($raw === false) {
            throw LoaderException::fileNotFound($resource);
        }

        $messages = $this->parsePo($raw);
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
     * @return array<string, string>
     */
    private function parsePo(string $content): array
    {
        $messages = [];
        $lines = explode("\n", $content);
        $i = 0;
        $total = count($lines);

        while ($i < $total) {
            $line = rtrim($lines[$i]);

            // Skip comments and empty lines
            if ($line === '' || str_starts_with($line, '#')) {
                ++$i;
                continue;
            }

            // Read a single entry
            $msgid = null;
            $msgidPlural = null;
            $msgstr = null;
            $msgstrPlurals = [];
            $lastField = null;

            while ($i < $total) {
                $line = rtrim($lines[$i]);

                if ($line === '' || str_starts_with($line, '#')) {
                    ++$i;
                    break;
                }

                if (str_starts_with($line, 'msgid_plural ')) {
                    $msgidPlural = $this->extractString($line, 'msgid_plural ');
                    $lastField = 'msgid_plural';
                } elseif (str_starts_with($line, 'msgid ')) {
                    $msgid = $this->extractString($line, 'msgid ');
                    $lastField = 'msgid';
                } elseif (preg_match('/^msgstr\[(\d+)\]\s+"(.*)"$/', $line, $m) === 1) {
                    $msgstrPlurals[(int) $m[1]] = stripslashes($m[2]);
                    $lastField = 'msgstr_plural_' . $m[1];
                } elseif (str_starts_with($line, 'msgstr ')) {
                    $msgstr = $this->extractString($line, 'msgstr ');
                    $lastField = 'msgstr';
                } elseif (str_starts_with($line, '"')) {
                    // Continuation line — append to the last active field
                    $continued = stripslashes(trim($line, '"'));

                    if ($lastField === 'msgid') {
                        $msgid = ($msgid ?? '') . $continued;
                    } elseif ($lastField === 'msgid_plural') {
                        $msgidPlural = ($msgidPlural ?? '') . $continued;
                    } elseif ($lastField === 'msgstr') {
                        $msgstr = ($msgstr ?? '') . $continued;
                    } elseif ($lastField !== null && str_starts_with($lastField, 'msgstr_plural_')) {
                        $idx = (int) substr($lastField, strlen('msgstr_plural_'));
                        $msgstrPlurals[$idx] = ($msgstrPlurals[$idx] ?? '') . $continued;
                    }
                }

                ++$i;
            }

            if ($msgid === null || $msgid === '') {
                continue; // Header entry — skip
            }

            if ($msgstrPlurals !== [] && $msgidPlural !== null) {
                // Store plural forms as indexed variants
                foreach ($msgstrPlurals as $index => $plural) {
                    $messages["{$msgid}[{$index}]"] = $plural;
                }
                // Store base key as the first plural form for simple lookups
                $messages[$msgid] = $msgstrPlurals[0] ?? $msgid;
            } elseif ($msgstr !== null && $msgstr !== '') {
                $messages[$msgid] = $msgstr;
            }
        }

        return $messages;
    }

    private function extractString(string $line, string $prefix): string
    {
        $value = substr($line, strlen($prefix));

        return stripslashes(trim($value, '"'));
    }
}
