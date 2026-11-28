<?php

declare(strict_types=1);

namespace KaririCode\I18n\Loader;

use KaririCode\I18n\Contract\Loader;
use KaririCode\I18n\Contract\MessageCatalog;
use KaririCode\I18n\Core\MessageCatalogImpl;
use KaririCode\I18n\Exception\CatalogNotFoundException;
use KaririCode\I18n\Exception\LoaderException;
use KaririCode\I18n\ValueObject\Locale;

// ── Loader: XliffLoader ──────────────────────────────────────────────
// XLIFF 1.2 (ISO 21720:2007) + XLIFF 2.0 (OASIS XLIFF TC).
// The industry-standard format for professional translator workflows
// (CAT tools: SDL Trados, memoQ, Phrase, Lokalise, Crowdin).
// ─────────────────────────────────────────────────────────────────────

/**
 * Loads translations from XLIFF 1.2 and 2.0 files.
 *
 * XLIFF 1.2 format:
 * ```xml
 * <xliff version="1.2">
 *   <file source-language="en" target-language="pt-BR">
 *     <body>
 *       <trans-unit id="app.welcome">
 *         <source>Welcome!</source>
 *         <target>Bem-vindo!</target>
 *       </trans-unit>
 *     </body>
 *   </file>
 * </xliff>
 * ```
 *
 * XLIFF 2.0 format:
 * ```xml
 * <xliff version="2.0" srcLang="en" trgLang="pt-BR">
 *   <file id="messages">
 *     <unit id="app.welcome">
 *       <segment>
 *         <source>Welcome!</source>
 *         <target>Bem-vindo!</target>
 *       </segment>
 *     </unit>
 *   </file>
 * </xliff>
 * ```
 *
 * Requires ext-simplexml (bundled with PHP — no extra dependency).
 */
final class XliffLoader implements Loader
{
    #[\Override]
    public function load(string $resource, Locale $locale, string $domain): MessageCatalog
    {
        if (!is_file($resource)) {
            throw CatalogNotFoundException::fileNotFound($resource);
        }

        $start = microtime(true);
        $previous = libxml_use_internal_errors(true);

        try {
            $xml = simplexml_load_file($resource);

            if ($xml === false) {
                $detail = array_map(static fn(\LibXMLError $e): string => trim($e->message), libxml_get_errors());

                throw LoaderException::parseError($resource, implode('; ', $detail));
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $messages = str_starts_with((string) $xml['version'], '2')
            ? $this->readUnits($xml, 'unit', true)
            : $this->readUnits($xml, 'trans-unit', false);

        $elapsed = (microtime(true) - $start) * 1000.0;

        return new MessageCatalogImpl($locale, $domain, $messages, $elapsed);
    }

    #[\Override]
    public function supports(string $resource): bool
    {
        return preg_match('/\.(xlf|xliff)$/', $resource) === 1;
    }

    // ── Internal ─────────────────────────────────────────────────────────

    /**
     * Units are matched by local name, so documents with the OASIS
     * default namespace (CAT-tool output) and without it (hand-written
     * fixtures) parse identically.
     *
     * @return array<string, string>
     */
    private function readUnits(\SimpleXMLElement $xml, string $unitName, bool $segmented): array
    {
        $messages = [];
        $units = $xml->xpath("//*[local-name()='{$unitName}']");

        foreach (is_array($units) ? $units : [] as $unit) {
            $id = (string) $unit['id'];

            if ($id !== '') {
                $messages[$id] = $segmented ? $this->segmentedText($unit) : $this->targetOrSource($unit);
            }
        }

        return $messages;
    }

    /**
     * XLIFF 2.x: CAT tools split a unit into one <segment> per sentence,
     * with <ignorable> whitespace between them — all of it, in document
     * order, is the unit's text.
     */
    private function segmentedText(\SimpleXMLElement $unit): string
    {
        $parts = $unit->xpath("*[local-name()='segment' or local-name()='ignorable']");
        $text = '';

        foreach (is_array($parts) ? $parts : [] as $part) {
            $text .= $this->targetOrSource($part);
        }

        return $text;
    }

    /**
     * Text of <target>, or of <source> when the unit is untranslated.
     * textContent keeps the text inside inline markup (<g>, <mrk>, <pc>),
     * which a plain (string) cast of SimpleXML would drop.
     */
    private function targetOrSource(\SimpleXMLElement $node): string
    {
        foreach (['target', 'source'] as $name) {
            $found = $node->xpath("*[local-name()='{$name}']");

            if (is_array($found) && isset($found[0])) {
                return dom_import_simplexml($found[0])->textContent;
            }
        }

        return '';
    }
}
