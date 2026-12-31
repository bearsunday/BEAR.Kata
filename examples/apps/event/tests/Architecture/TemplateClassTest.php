<?php

declare(strict_types=1);

namespace MyVendor\Event\Architecture;

use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

use function array_diff;
use function array_unique;
use function array_values;
use function assert;
use function dirname;
use function explode;
use function file_get_contents;
use function preg_match_all;

/** Every class in a template is a descriptor of alps.json, so a page can be read, and followed, by its meaning. */
final class TemplateClassTest extends TestCase
{
    public function testClassesAreAlpsDescriptors(): void
    {
        $root = dirname(__DIR__, 2);
        preg_match_all('/"id": "(\w+)"/', (string) file_get_contents($root . '/alps.json'), $ids);
        $classes = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/templates', FilesystemIterator::SKIP_DOTS)) as $file) {
            assert($file instanceof SplFileInfo);
            preg_match_all('/ class="([^"]+)"/', (string) file_get_contents($file->getPathname()), $found);
            foreach ($found[1] as $names) {
                $classes = [...$classes, ...explode(' ', $names)];
            }
        }

        $this->assertNotSame([], $classes);
        $this->assertSame([], array_values(array_unique(array_diff($classes, $ids[1]))));
    }
}
