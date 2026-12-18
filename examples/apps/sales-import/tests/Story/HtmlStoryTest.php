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
 * Follows every story over the HTML pages: `<a>` with GET, `<form>` with POST, a file with the form that uploads.
 *
 * Each story starts from a copy of var/db/test.sqlite3 (`composer sqlite:test`), which tests/Http/html-index.php serves.
 */
final class HtmlStoryTest extends AbstractStoryTest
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
        (new TestDb())->copy('html.sqlite3');
    }

    #[Override]
    protected function newResource(): ResourceInterface
    {
        return HttpResource::create(
            dirname(__DIR__) . '/Http/html-index.php',
            $this->storyLog(dirname(__DIR__) . '/Http/log/html'),
            ['Sec-Fetch-Site' => 'same-origin'],
        );
    }

    /**
     * @param array<string, mixed>  $body
     * @param array<string, string> $files
     */
    #[DataProviderExternal(Stories::class, 'followable')]
    public function testStory(string $uri, int $code, string $path, array $body, array $files = [], mixed ...$meta): void
    {
        unset($body);
        $this->assertStory($uri, $code, $path, [], $files);
    }
}
