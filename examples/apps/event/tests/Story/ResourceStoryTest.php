<?php

declare(strict_types=1);

namespace MyVendor\Event\Story;

use BEAR\Dev\Story\AbstractStoryTest;
use BEAR\Dev\Story\StoryResource;
use BEAR\Resource\ResourceInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProviderExternal;

/** Follows every story on var/fake in memory. */
final class ResourceStoryTest extends AbstractStoryTest
{
    private bool $isOrganizer = false;

    #[Override]
    protected function newResource(): ResourceInterface
    {
        return StoryResource::create('MyVendor\Event', 'fake-hal-api-app', [], new SignedInModule($this->isOrganizer));
    }

    /** @param array<string, mixed> $body */
    #[DataProviderExternal(Stories::class, 'followable')]
    #[DataProviderExternal(Stories::class, 'apiOnly')]
    public function testStory(string $uri, int $code, string $path, array $body, mixed ...$meta): void
    {
        $this->isOrganizer = Stories::isOrganizers($this->dataName());
        $this->resetResource();
        $this->assertStory($uri, $code, $path, $body);
    }
}
