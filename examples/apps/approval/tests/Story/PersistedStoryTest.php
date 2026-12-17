<?php

declare(strict_types=1);

namespace MyVendor\Approval\Story;

use Aura\Sql\ExtendedPdo;
use BEAR\Dev\Story\AbstractStoryTest;
use BEAR\Dev\Story\StoryResource;
use BEAR\Resource\ResourceInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProviderExternal;

use function copy;
use function dirname;
use function is_file;

/**
 * Follows every story on the SQL of var/db/sql, on a copy of the test database for each story.
 *
 * Needs var/db/test.sqlite3 (`composer sqlite:test`).
 */
final class PersistedStoryTest extends AbstractStoryTest
{
    private int $actor = Stories::APPLICANT;
    private ExtendedPdo|null $pdo = null;

    #[Override]
    protected function setUp(): void
    {
        $dbDir = dirname(__DIR__, 2) . '/var/db';
        if (! is_file($dbDir . '/test.sqlite3')) {
            $this->fail('No var/db/test.sqlite3. Run `composer sqlite:test`.');
        }

        copy($dbDir . '/test.sqlite3', $dbDir . '/persisted.sqlite3');
        $this->pdo = new ExtendedPdo('sqlite:' . $dbDir . '/persisted.sqlite3');
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->pdo = null;
    }

    #[Override]
    protected function newResource(): ResourceInterface
    {
        $this->assertNotNull($this->pdo);

        $module = new PersistedModule($this->pdo);
        $module->override(new ActorModule($this->actor));

        return StoryResource::create('MyVendor\Approval', 'hal-api-app', [], $module);
    }

    /**
     * @param array<string, mixed>  $body
     * @param array<string, string> $files
     */
    #[DataProviderExternal(Stories::class, 'followable')]
    #[DataProviderExternal(Stories::class, 'apiOnly')]
    public function testStory(string $uri, int $code, string $path, array $body, array $files = [], mixed ...$meta): void
    {
        $this->actor = Stories::actor($this->dataName());
        $this->resetResource();
        $this->assertStory($uri, $code, $path, $body, $files);
    }
}
