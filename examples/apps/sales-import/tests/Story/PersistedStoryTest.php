<?php

declare(strict_types=1);

namespace MyVendor\SalesImport\Story;

use BEAR\Dev\Story\AbstractStoryTest;
use BEAR\Dev\Story\StoryResource;
use BEAR\Resource\ResourceInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProviderExternal;

/**
 * Follows every story on the SQL of var/db/sql, each on a fresh copy of var/db/test.sqlite3 (`composer sqlite:test`).
 *
 * The tree is compared with tests/Story/golden too: the SQL and the Fake give the same resource requests.
 */
final class PersistedStoryTest extends AbstractStoryTest
{
    #[Override]
    public static function setUpBeforeClass(): void
    {
        (new TooManyRowsCsv())->write();
    }

    #[Override]
    public static function tearDownAfterClass(): void
    {
        (new TooManyRowsCsv())->remove();
    }

    #[Override]
    protected function newResource(): ResourceInterface
    {
        return StoryResource::create('MyVendor\SalesImport', 'hal-api-app', [], new PersistedModule((new TestDb())->copy('persisted.sqlite3')));
    }

    /**
     * @param array<string, mixed>  $body
     * @param array<string, string> $files
     */
    #[DataProviderExternal(Stories::class, 'followable')]
    #[DataProviderExternal(Stories::class, 'apiOnly')]
    public function testStory(string $uri, int $code, string $path, array $body, array $files = [], mixed ...$meta): void
    {
        $this->assertStory($uri, $code, $path, $body, $files);
    }
}
