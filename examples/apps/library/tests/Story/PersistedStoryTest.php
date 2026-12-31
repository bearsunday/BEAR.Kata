<?php

declare(strict_types=1);

namespace MyVendor\Library\Story;

use BEAR\Dev\Story\AbstractStoryTest;
use BEAR\Dev\Story\StoryResource;
use BEAR\Resource\ResourceInterface;
use MyVendor\Library\Fake\FakeIdModule;
use Override;
use PHPUnit\Framework\Attributes\DataProviderExternal;

/** Follows every story on the SQL of var/db/sql, each on a fresh copy of the test database, against the same golden files. */
final class PersistedStoryTest extends AbstractStoryTest
{
    private int $actor = Stories::RESIDENT;

    #[Override]
    protected function newResource(): ResourceInterface
    {
        $module = new PersistedModule((new TestDb())->copy('persisted'));
        $module->override(new ActorModule($this->actor));
        $module->override(new FakeIdModule());

        return StoryResource::create('MyVendor\Library', 'hal-api-app', [], $module);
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
