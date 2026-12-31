<?php

declare(strict_types=1);

namespace MyVendor\Library\Story;

use BEAR\Dev\Http\HttpResource;
use BEAR\Dev\Story\AbstractStoryTest;
use BEAR\Resource\ResourceInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProviderExternal;

use function dirname;

/** Follows every story over the HTML pages: `<a>` with GET, `<form>` with POST. */
final class HtmlStoryTest extends AbstractStoryTest
{
    private int $actor = Stories::RESIDENT;

    #[Override]
    protected function newResource(): ResourceInterface
    {
        (new TestDb())->copy('html');

        return HttpResource::create(
            dirname(__DIR__) . '/Http/html-index.php',
            $this->storyLog(dirname(__DIR__) . '/Http/log/html'),
            ['Sec-Fetch-Site' => 'same-origin', 'X-Test-Actor' => (string) $this->actor],
        );
    }

    /** @param array<string, mixed> $body */
    #[DataProviderExternal(Stories::class, 'followable')]
    public function testStory(string $uri, int $code, string $path, array $body, mixed ...$meta): void
    {
        unset($body);
        $this->actor = Stories::actor($this->dataName());
        $this->resetResource();
        $this->assertStory($uri, $code, $path);
    }
}
