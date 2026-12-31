<?php

declare(strict_types=1);

namespace MyVendor\Event\Story;

use BEAR\Dev\Http\HttpResource;
use BEAR\Dev\Story\AbstractStoryTest;
use BEAR\Resource\ResourceInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProviderExternal;

use function dirname;

/** Follows the stories over the HTML pages, `<a>` with GET and `<form>` with POST, each on a fresh copy of the test database. */
final class HtmlStoryTest extends AbstractStoryTest
{
    private bool $isOrganizer = false;

    #[Override]
    protected function newResource(): ResourceInterface
    {
        (new TestDb())->copy('html');

        return HttpResource::create(
            dirname(__DIR__) . '/Http/html-index.php',
            $this->storyLog(dirname(__DIR__) . '/Http/log/html'),
            ['Sec-Fetch-Site' => 'same-origin'] + ($this->isOrganizer ? ['X-Test-Organizer' => '1'] : []),
        );
    }

    /** @param array<string, mixed> $body */
    #[DataProviderExternal(Stories::class, 'followable')]
    public function testStory(string $uri, int $code, string $path, array $body, mixed ...$meta): void
    {
        unset($body);
        $this->isOrganizer = Stories::isOrganizers($this->dataName());
        $this->resetResource();
        $this->assertStory($uri, $code, $path);
    }
}
