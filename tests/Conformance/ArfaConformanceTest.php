<?php

declare(strict_types=1);

namespace KaririCode\I18n\Tests\Conformance;

use PHPUnit\Framework\TestCase;

// ── Conformance: ARFA 1.3 / Code Quality Directive V4.0 ──────────────
// Executable form of docs/quality/QD-V40-COMPLIANCE.md.
// ─────────────────────────────────────────────────────────────────────

final class ArfaConformanceTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../..';

    /** Group 1: modifiers, group 2: kind, group 3: name. */
    private const string CLASS_DECLARATION = '/^\s*((?:(?:abstract|final|readonly)\s+)*)(class|interface|trait|enum)\s+(\w+)/m';

    /** Classes designed for extension (documented in QD-V40 §5). */
    private const array EXTENSIBLE = ['src/Exception/I18nException.php'];

    // ── Spec V4.0 errata ─────────────────────────────────────────────────

    public function testNoJsonSerialize(): void
    {
        self::assertSame([], $this->filesMatching('src', '/function\s+jsonSerialize\s*\(/'), 'E-001');
    }

    public function testNoPropertyHooksOnReadonlyClasses(): void
    {
        $violations = [];
        foreach ($this->files('src') as $file) {
            $source = $this->read($file);
            if (str_contains($source, 'readonly class')
                && preg_match('/\$\w+\s*\{\s*(?:get|set)\b/', $source) === 1) {
                $violations[] = $this->relative($file);
            }
        }

        self::assertSame([], $violations, 'E-002');
    }

    public function testEnumsArePure(): void
    {
        self::assertSame([], $this->filesMatching('src', '/\benum\s+\w+\s*:\s*(?:string|int)\b/'), 'E-003');
    }

    public function testNoToArrayOrFromArray(): void
    {
        self::assertSame([], $this->filesMatching('src', '/function\s+(?:toArray|fromArray)\s*\(/'), 'E-004');
    }

    public function testDocblocksHaveNoTautologicalOpeners(): void
    {
        self::assertSame(
            [],
            $this->filesMatching('src', '/\*\s+(?:Gets the|Sets the|Returns the|Represents an?|Executes the)\b/'),
            'E-005',
        );
    }

    public function testConcreteClassesAreFinal(): void
    {
        $violations = [];
        foreach ($this->files('src') as $file) {
            if (in_array($this->relative($file), self::EXTENSIBLE, true)) {
                continue;
            }
            preg_match_all(self::CLASS_DECLARATION, $this->read($file), $matches, PREG_SET_ORDER);
            foreach ($matches as $match) {
                if ($match[2] === 'class' && !str_contains($match[1], 'final')) {
                    $violations[] = $this->relative($file);
                }
            }
        }

        self::assertSame([], $violations, 'E-006');
    }

    public function testDataCarriersAreFinalReadonly(): void
    {
        $violations = [];
        foreach (['src/ValueObject', 'src/Event', 'src/Configuration', 'src/Attribute'] as $directory) {
            foreach ($this->files($directory) as $file) {
                if (!str_contains($this->read($file), 'final readonly class')) {
                    $violations[] = $this->relative($file);
                }
            }
        }

        self::assertSame([], $violations, 'E-008');
    }

    public function testComposerDeclaresConformanceLevelOne(): void
    {
        $extra = $this->composer()['extra'] ?? null;
        $kariricode = is_array($extra) ? ($extra['kariricode'] ?? null) : null;
        self::assertIsArray($kariricode, 'E-044');
        $arfa = $kariricode['arfa'] ?? null;

        self::assertIsArray($arfa, 'E-009');
        self::assertSame(1, $arfa['level'] ?? null, 'E-009');
        self::assertSame('1.3', $arfa['version'] ?? null);
        self::assertSame('4.3.3', $kariricode['spec'] ?? null);
    }

    // ── Code Quality Directive V4.0 ──────────────────────────────────────

    public function testSectionMarkersAreSeventyTwoCharacters(): void
    {
        $violations = [];
        foreach (array_merge($this->files('src'), $this->files('tests')) as $file) {
            foreach (explode("\n", $this->read($file)) as $number => $line) {
                if (str_contains($line, "// \u{2500}\u{2500}") && mb_strlen(trim($line)) !== 72) {
                    $violations[] = $this->relative($file) . ':' . ($number + 1);
                }
            }
        }

        self::assertSame([], $violations);
    }

    public function testOneClassLikePerFile(): void
    {
        $violations = [];
        foreach (array_merge($this->files('src'), $this->files('tests')) as $file) {
            if (preg_match_all(self::CLASS_DECLARATION, $this->read($file)) !== 1) {
                $violations[] = $this->relative($file);
            }
        }

        self::assertSame([], $violations);
    }

    public function testStrictTypesEverywhere(): void
    {
        $violations = [];
        foreach (array_merge($this->files('src'), $this->files('tests')) as $file) {
            if (!str_contains($this->read($file), 'declare(strict_types=1);')) {
                $violations[] = $this->relative($file);
            }
        }

        self::assertSame([], $violations);
    }

    public function testNoInterfaceSuffixOrVagueNames(): void
    {
        $violations = [];
        foreach ($this->files('src') as $file) {
            preg_match_all(self::CLASS_DECLARATION, $this->read($file), $matches, PREG_SET_ORDER);
            foreach ($matches as $match) {
                if (preg_match('/(?:Interface|Manager|Helper|Utils?)$/', $match[3]) === 1) {
                    $violations[] = $match[3];
                }
            }
        }

        self::assertSame([], $violations);
    }

    public function testNoMagicPropertyAccessors(): void
    {
        self::assertSame([], $this->filesMatching('src', '/function\s+__(?:get|set|isset|unset)\s*\(/'));
    }

    // ── Structure ────────────────────────────────────────────────────────

    public function testContractsAreInterfaces(): void
    {
        foreach ($this->files('src/Contract') as $file) {
            self::assertTrue(interface_exists($this->className($file)), $this->relative($file));
        }
    }

    public function testNamespaceMatchesPath(): void
    {
        foreach ($this->files('src') as $file) {
            $expected = substr($this->className($file), 0, (int) strrpos($this->className($file), '\\'));
            self::assertStringContainsString("namespace {$expected};", $this->read($file), $this->relative($file));
        }
    }

    public function testExceptionsExposeStaticFactories(): void
    {
        foreach ($this->files('src/Exception') as $file) {
            if (in_array($this->relative($file), self::EXTENSIBLE, true)) {
                continue;
            }
            self::assertStringContainsString('public static function', $this->read($file), $this->relative($file));
        }
    }

    public function testErrorCodesAreUniqueAndInTheComponentRange(): void
    {
        $codes = [];
        foreach ($this->files('src/Exception') as $file) {
            preg_match_all("/'I18N_(\d{4})'/", $this->read($file), $matches);
            foreach ($matches[1] as $code) {
                self::assertGreaterThanOrEqual(9100, (int) $code);
                self::assertLessThanOrEqual(9199, (int) $code);
                $codes[] = $code;
            }
        }

        self::assertSame(array_values(array_unique($codes)), $codes, 'duplicate error code');
    }

    // ── Helpers ──────────────────────────────────────────────────────────

    /**
     * @return list<string>
     */
    private function files(string $directory): array
    {
        $root = self::ROOT . '/' . $directory;
        if (!is_dir($root)) {
            return [];
        }

        $files = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $entry) {
            if ($entry instanceof \SplFileInfo && $entry->getExtension() === 'php') {
                $files[] = $entry->getPathname();
            }
        }
        sort($files);

        return $files;
    }

    private function read(string $file): string
    {
        $contents = file_get_contents($file);
        self::assertIsString($contents, $file);

        return $contents;
    }

    private function relative(string $file): string
    {
        $root = realpath(self::ROOT);
        $path = realpath($file);

        return ltrim(str_replace($root === false ? self::ROOT : $root, '', $path === false ? $file : $path), '/');
    }

    /**
     * @return list<string>
     */
    private function filesMatching(string $directory, string $pattern): array
    {
        return array_values(array_map(
            $this->relative(...),
            array_filter($this->files($directory), fn(string $file): bool => preg_match($pattern, $this->read($file)) === 1),
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function composer(): array
    {
        $decoded = json_decode($this->read(self::ROOT . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }

    /**
     * @return class-string
     */
    private function className(string $file): string
    {
        $relative = substr($this->relative($file), strlen('src/'), -strlen('.php'));

        /** @var class-string */
        return 'KaririCode\\I18n\\' . str_replace('/', '\\', $relative);
    }
}
