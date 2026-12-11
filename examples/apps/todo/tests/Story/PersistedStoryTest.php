<?php

declare(strict_types=1);

namespace MyVendor\Todo\Story;

use Aura\Sql\ExtendedPdo;
use BEAR\Dev\Story\AbstractStoryTest;
use BEAR\Dev\Story\StoryResource;
use BEAR\Resource\ResourceInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProviderExternal;

use function dirname;
use function is_file;

/**
 * Follows every story on the SQL of var/db/sql, inside a transaction that is rolled back.
 *
 * Needs var/db/test.sqlite3 (`composer sqlite:test`). The tree is not compared: tests/Story/golden is the Fake run.
 */
final class PersistedStoryTest extends AbstractStoryTest
{
    private const string TODO_OF_LIST_1 = 'd447aebc-2c14-4666-9879-41d2f4d6914a';

    private ExtendedPdo|null $pdo = null;

    #[Override]
    protected function setUp(): void
    {
        $db = dirname(__DIR__, 2) . '/var/db/test.sqlite3';
        if (! is_file($db)) {
            $this->fail('No var/db/test.sqlite3. Run `composer sqlite:test`.');
        }

        $this->pdo = new ExtendedPdo('sqlite:' . $db);
        $this->pdo->beginTransaction();
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->pdo?->rollBack();
        $this->pdo = null;
    }

    #[Override]
    protected function newResource(): ResourceInterface
    {
        $this->assertNotNull($this->pdo);

        return StoryResource::create('MyVendor\Todo', 'hal-api-app', [], new PersistedModule($this->pdo));
    }

    /** @param array<string, mixed> $body */
    #[DataProviderExternal(Stories::class, 'followable')]
    #[DataProviderExternal(Stories::class, 'apiOnly')]
    public function testStory(string $uri, int $code, string $path, array $body, mixed ...$meta): void
    {
        unset($meta);
        $this->assertEnd($this->resource()->get($uri), $code, $path, $body);
    }

    public function testDeletingAListDeletesItsTodos(): void
    {
        $resource = $this->resource();
        $this->assertSame(303, $resource->delete('app://self/todos', ['listId' => 1])->code);

        $this->assertSame(404, $resource->get('app://self/todo', ['todoId' => self::TODO_OF_LIST_1])->code);
        $this->assertSame(0, (int) $this->pdo?->fetchValue('SELECT COUNT(*) FROM todos WHERE list_id = 1'));
    }
}
