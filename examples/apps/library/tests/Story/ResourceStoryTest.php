<?php

declare(strict_types=1);

namespace MyVendor\Library\Story;

use BEAR\Dev\Story\AbstractStoryTest;
use BEAR\Dev\Story\StoryResource;
use BEAR\Resource\ResourceInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProviderExternal;

/** Follows every story in memory, on FakeSqlQuery. */
final class ResourceStoryTest extends AbstractStoryTest
{
    private int $actor = Stories::RESIDENT;

    #[Override]
    protected function newResource(): ResourceInterface
    {
        return StoryResource::create('MyVendor\Library', 'fake-hal-api-app', [], new ActorModule($this->actor));
    }

    /** @param array<string, mixed> $body */
    #[DataProviderExternal(Stories::class, 'followable')]
    #[DataProviderExternal(Stories::class, 'apiOnly')]
    public function testStory(string $uri, int $code, string $path, array $body, mixed ...$meta): void
    {
        $this->actor = Stories::actor($this->dataName());
        $this->resetResource();
        $this->assertStory($uri, $code, $path, $body);
    }
}
