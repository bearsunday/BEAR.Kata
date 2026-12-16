<?php

declare(strict_types=1);

namespace MyVendor\Approval\Http;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

use function array_map;
use function basename;
use function dirname;
use function glob;
use function method_exists;

/** A page that changes state must be reachable only with the same-origin check and the CSRF token. */
final class PageCsrfAttributeCoverageTest extends TestCase
{
    public function testEveryWritingPageMethodIsGuarded(): void
    {
        $checked = 0;
        foreach ($this->pageClasses() as $class) {
            foreach (['onPost', 'onPut', 'onPatch', 'onDelete'] as $name) {
                if (! method_exists($class, $name)) {
                    continue;
                }

                $method = new ReflectionMethod($class, $name);
                if ($method->class !== $class) {
                    continue;
                }

                $this->assertNotEmpty($method->getAttributes(SameOrigin::class), $class . '::' . $name . ' lacks #[SameOrigin]');
                $this->assertNotEmpty($method->getAttributes(CsrfToken::class), $class . '::' . $name . ' lacks #[CsrfToken]');
                $checked++;
            }
        }

        $this->assertGreaterThan(0, $checked);
    }

    /** @return list<class-string> */
    private function pageClasses(): array
    {
        $files = glob(dirname(__DIR__, 2) . '/src/Resource/Page/*.php') ?: [];

        return array_map(
            static fn (string $file): string => 'MyVendor\\Approval\\Resource\\Page\\' . basename($file, '.php'),
            $files,
        );
    }
}
