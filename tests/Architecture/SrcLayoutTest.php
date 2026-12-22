<?php

declare(strict_types=1);

namespace BEAR\Kata\Architecture;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function array_diff;
use function array_filter;
use function array_values;
use function basename;
use function count;
use function dirname;
use function glob;
use function in_array;
use function is_dir;
use function scandir;
use function sort;
use function str_starts_with;

use const GLOB_ONLYDIR;

/**
 * The top of `src/` is a closed list (see `kata/src-layout.md`). This checks the
 * CMS and every example app against it, and `src/Provide/` against the role
 * names BEAR.Package and BEAR.Sunday use for their own `Provide/` directories,
 * plus BEAR.Resource's DataLoader.
 */
final class SrcLayoutTest extends TestCase
{
    private const array TOP_LEVEL = [
        'Bootstrap.php',
        'Injector.php',
        'Types.php',
        'Resource',
        'Entity',
        'Result',
        'Input',
        'Query',
        'Service',
        'Module',
        'Provider',
        'Factory',
        'Attribute',
        'Interceptor',
        'Provide',
        'Exception',
    ];
    private const array PROVIDE_ROLES = [
        'Error',
        'Representation',
        'Router',
        'Transfer',
        'DataLoader',
    ];

    /** @return array<string, array{string}> */
    public static function srcDirectories(): array
    {
        $root = dirname(__DIR__, 2);
        $dirs = ['src' => [$root . '/src']];
        foreach (glob($root . '/examples/apps/*/src', GLOB_ONLYDIR) ?: [] as $dir) {
            $dirs['examples/apps/' . basename(dirname($dir)) . '/src'] = [$dir];
        }

        return $dirs;
    }

    #[DataProvider('srcDirectories')]
    public function testEveryTopLevelEntryIsListed(string $src): void
    {
        $this->assertSame([], array_values(array_diff($this->entries($src), self::TOP_LEVEL)));
    }

    #[DataProvider('srcDirectories')]
    public function testEveryProvideEntryIsABearRole(string $src): void
    {
        if (! is_dir($src . '/Provide')) {
            $this->expectNotToPerformAssertions();

            return;
        }

        $unknown = [];
        foreach ($this->entries($src . '/Provide') as $entry) {
            if (is_dir($src . '/Provide/' . $entry) && in_array($entry, self::PROVIDE_ROLES, true)) {
                continue;
            }

            $unknown[] = $entry;
        }

        $this->assertSame([], $unknown);
    }

    public function testSrcDirectoriesArePopulated(): void
    {
        $dirs = self::srcDirectories();
        $this->assertArrayHasKey('src', $dirs);
        $this->assertGreaterThanOrEqual(4, count($dirs));
        $this->assertContains('Resource', $this->entries($dirs['src'][0]));
    }

    /** @return list<string> */
    private function entries(string $dir): array
    {
        $entries = array_values(array_filter(
            scandir($dir) ?: [],
            static fn (string $entry): bool => ! str_starts_with($entry, '.'),
        ));
        sort($entries);

        return $entries;
    }
}
