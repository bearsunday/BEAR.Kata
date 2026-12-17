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
 * Follows every story over the HAL API and writes the HTTP log that story-docs shows.
 *
 * Each story starts from a copy of var/db/test.sqlite3 (`composer sqlite:test`), which tests/Http/index.php serves.
 * The body is not compared: the server runs with the real clock and ID generator.
 */
final class HttpStoryTest extends AbstractStoryTest
{
    private int $actor = Stories::APPLICANT;

    #[Override]
    protected function setUp(): void
    {
        $dbDir = dirname(__DIR__, 2) . '/var/db';
        if (! is_file($dbDir . '/test.sqlite3')) {
            $this->fail('No var/db/test.sqlite3. Run `composer sqlite:test`.');
        }

        copy($dbDir . '/test.sqlite3', $dbDir . '/http.sqlite3');
    }

    #[Override]
    protected function newResource(): ResourceInterface
    {
        return HttpResource::create(
            dirname(__DIR__) . '/Http/index.php',
            $this->storyLog(dirname(__DIR__) . '/Http/log/http'),
            ['X-Test-Actor' => (string) $this->actor],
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
        $this->actor = Stories::actor($this->dataName());
        $this->resetResource();
        $this->assertStory($uri, $code, $path, files: $files);
    }
}
