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

// ── Loader: XliffLoader ──────────────────────────────────────────────
// XLIFF 1.2 (ISO 21720:2007) + XLIFF 2.0 (OASIS XLIFF TC).
// The industry-standard format for professional translator workflows
// (CAT tools: SDL Trados, memoQ, Phrase, Lokalise, Crowdin).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reads XLIFF 1.2 (namespaced or not) and 2.x files, the exchange format of
 * translation tools (Trados, memoQ, Phrase, Lokalise, Crowdin): the target of
 * each unit, or its source while untranslated, with all its segments (and
 * the whitespace between them) joined and the text of inline markup kept.
 *
 *   <xliff version="2.0" srcLang="en" trgLang="pt-BR"><file id="messages">
 *     <unit id="app.welcome"><segment><source>Welcome!</source><target>Bem-vindo!</target></segment></unit>
 *   </file></xliff>
 *
 * Preconditions: ext-simplexml and ext-dom (bundled); malformed XML raises
 * LoaderException (9111), and so does a document type declaration, because its
 * entities can make a small file fill the memory.
 *
 * Thread-safety: holds no state.
 *
 * Side effects: reads the file; libxml errors are collected, not printed.
 *
 * Example:
 *
 * ```php
 * use KaririCode\I18n\Core\Loader\XliffLoader;
 * use KaririCode\I18n\ValueObject\Locale;
 *
 * $path = sys_get_temp_dir() . '/i18n-' . getmypid() . '.xlf';
 * file_put_contents($path, '<xliff version="1.2"><file><body><trans-unit id="pay">'
 *     . '<source>Pay</source><target>Pagar</target></trans-unit></body></file></xliff>');
 *
 * $catalog = new XliffLoader()->load($path, Locale::of('pt-BR'), 'messages');
 * unlink($path);
 *
 * assert($catalog->get('pay') === 'Pagar');
 * ```
 *
 * References: SPEC-I18N-002; Spec V4.3.3 §5. ARFA 1.3 P4: a standard
 * exchange format.
 *
 * @see https://docs.oasis-open.org/xliff/xliff-core/v2.1/xliff-core-v2.1.html
 *
 * @api
 */
final class XliffLoader implements Loader
{
    #[\Override]
    public function load(string $resource, Locale $locale, string $domain): MessageCatalogContract
    {
        if (!is_file($resource)) {
            throw CatalogNotFoundException::fileNotFound($resource);
        }

        $start = microtime(true);
        $previous = libxml_use_internal_errors(true);

        try {
            $xml = simplexml_load_file($resource);

            if ($xml === false) {
                // libxml's messages quote the file; the line of the first error locates it (E-047).
                $errors = libxml_get_errors();

                throw UnparseableCatalogException::malformedXml(path: $resource, lineNumber: $errors === [] ? 0 : $errors[0]->line);
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        // Entities grow when a text or an attribute is read, so this comes first. Not every build of libxml limits them.
        $document = dom_import_simplexml($xml)->getRootNode();
        if ($document instanceof \DOMDocument && $document->doctype !== null) {
            throw UnparseableCatalogException::documentTypeDeclared($resource);
        }

        $messages = str_starts_with((string) $xml['version'], '2')
            ? $this->readUnits(xml: $xml, unitName: 'unit', segmented: true)
            : $this->readUnits(xml: $xml, unitName: 'trans-unit', segmented: false);

        $elapsed = (microtime(true) - $start) * 1000.0;

        return new MessageCatalog(locale: $locale, domain: $domain, messages: $messages, loadTimeMs: $elapsed);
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
