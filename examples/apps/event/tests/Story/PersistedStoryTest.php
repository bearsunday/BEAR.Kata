<?php

declare(strict_types=1);

namespace MyVendor\Event\Story;

use BEAR\Dev\Story\AbstractStoryTest;
use BEAR\Dev\Story\StoryResource;
use BEAR\Resource\ResourceInterface;
use MyVendor\Event\Fake\FakeIdGenerator;
use MyVendor\Event\Service\IdGeneratorInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;

/**
 * Follows every story on the SQL of var/db/sql, each on a fresh copy of var/db/test.sqlite3 (`composer sqlite:test`).
 *
 * The tree is compared with tests/Story/golden too: the SQL and the Fake give the same resource requests.
 */
final class PersistedStoryTest extends AbstractStoryTest
{
    private bool $isOrganizer = false;

    #[Override]
    protected function newResource(): ResourceInterface
    {
        $module = new PersistedModule((new TestDb())->copy('persisted.sqlite3'));
        $module->override(new class extends AbstractModule {
            #[Override]
            protected function configure(): void
            {
                $this->bind(IdGeneratorInterface::class)->to(FakeIdGenerator::class)->in(Scope::SINGLETON);
            }
        });
        if ($this->isOrganizer) {
            $module->override(new ActorModule());
        }

        return StoryResource::create('MyVendor\Event', 'hal-api-app', [], $module);
    }

    /** @param array<string, mixed> $body */
    #[DataProviderExternal(Stories::class, 'followable')]
    #[DataProviderExternal(Stories::class, 'apiOnly')]
    public function testStory(string $uri, int $code, string $path, array $body, mixed ...$meta): void
    {
        $this->isOrganizer = Stories::isOrganizer((string) $this->dataName());
        $this->resetResource();
        $this->assertStory($uri, $code, $path, $body);
    }
}
