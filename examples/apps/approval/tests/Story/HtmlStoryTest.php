<?php

declare(strict_types=1);

namespace MyVendor\Approval\Story;

use BEAR\Dev\Http\HttpResource;
use BEAR\Dev\Story\AbstractStoryTest;
use BEAR\Resource\ResourceInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProviderExternal;

use function copy;
use function dirname;
use function is_file;

/**
 * Follows every story over the HTML pages: `<a>` with GET, `<form>` with POST.
 *
 * Each story starts from a copy of var/db/test.sqlite3 (`composer sqlite:test`), which tests/Http/html-index.php serves.
 */
final class HtmlStoryTest extends AbstractStoryTest
{
    private int $actor = Stories::APPLICANT;

    #[Override]
    protected function setUp(): void
    {
        $dbDir = dirname(__DIR__, 2) . '/var/db';
        if (! is_file($dbDir . '/test.sqlite3')) {
            $this->fail('No var/db/test.sqlite3. Run `composer sqlite:test`.');
        }

        copy($dbDir . '/test.sqlite3', $dbDir . '/html.sqlite3');
    }

    #[Override]
    protected function newResource(): ResourceInterface
    {
        return HttpResource::create(
            dirname(__DIR__) . '/Http/html-index.php',
            $this->storyLog(dirname(__DIR__) . '/Http/log/html'),
            ['Sec-Fetch-Site' => 'same-origin', 'X-Test-Actor' => (string) $this->actor],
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
        $this->actor = Stories::actor($this->dataName());
        $this->resetResource();
        $this->assertStory($uri, $code, $path, files: $files);
    }
}
