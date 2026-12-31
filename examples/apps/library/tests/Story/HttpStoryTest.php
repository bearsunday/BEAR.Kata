<?php

declare(strict_types=1);

namespace MyVendor\Library\Story;

use BEAR\Dev\Http\HttpResource;
use BEAR\Dev\Story\AbstractStoryTest;
use BEAR\Resource\ResourceInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProviderExternal;

use function dirname;

/** Follows every story over HTTP on tests/Http/index.php, each on a fresh copy of the test database. */
final class HttpStoryTest extends AbstractStoryTest
{
    private int $actor = Stories::RESIDENT;

    #[Override]
    protected function newResource(): ResourceInterface
    {
        (new TestDb())->copy('http');

        return HttpResource::create(
            dirname(__DIR__) . '/Http/index.php',
            $this->storyLog(dirname(__DIR__) . '/Http/log/http'),
            ['X-Test-Actor' => (string) $this->actor],
        );
    }

    /** @param array<string, mixed> $body */
    #[DataProviderExternal(Stories::class, 'followable')]
    #[DataProviderExternal(Stories::class, 'apiOnly')]
    public function testStory(string $uri, int $code, string $path, array $body, mixed ...$meta): void
    {
        unset($body);
        $this->actor = Stories::actor($this->dataName());
        $this->resetResource();
        $this->assertStory($uri, $code, $path);
    }
}
