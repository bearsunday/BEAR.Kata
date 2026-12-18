<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Story;

use BEAR\Dev\Http\HttpResource;
use BEAR\Dev\Story\AbstractStoryTest;
use BEAR\Resource\ResourceInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProviderExternal;

use function dirname;

/**
 * Follows every story over the HAL API and writes the HTTP log that story-docs shows.
 *
 * Each story starts from a copy of var/db/test.sqlite3 (`composer sqlite:test`), which tests/Http/index.php serves.
 * The body is not compared: the server runs with the real clock and ID generator.
 */
final class HttpStoryTest extends AbstractStoryTest
{
    #[Override]
    public static function setUpBeforeClass(): void
    {
        (new TooManyRowsCsv())->write();
    }

    #[Override]
    public static function tearDownAfterClass(): void
    {
        (new TooManyRowsCsv())->remove();
    }

    #[Override]
    protected function setUp(): void
    {
        (new TestDb())->copy('http.sqlite3');
    }

    #[Override]
    protected function newResource(): ResourceInterface
    {
        return HttpResource::create(
            dirname(__DIR__) . '/Http/index.php',
            $this->storyLog(dirname(__DIR__) . '/Http/log/http'),
        );
    }

    /**
     * @param array<string, mixed>  $body
     * @param array<string, string> $files
     */
    #[DataProviderExternal(Stories::class, 'followable')]
    #[DataProviderExternal(Stories::class, 'apiOnly')]
    public function testStory(string $uri, int $code, string $path, array $body, array $files = [], mixed ...$meta): void
    {
        unset($body);
        $this->assertStory($uri, $code, $path, [], $files);
    }
}
