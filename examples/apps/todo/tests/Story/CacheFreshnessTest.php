<?php

declare(strict_types=1);

namespace MyVendor\Todo\Story;

use Aura\Sql\ExtendedPdo;
use BEAR\QueryRepository\QueryRepositoryInterface;
use BEAR\RepositoryModule\Annotation\ResourceObjectPool;
use BEAR\Resource\ResourceInterface;
use MyVendor\Todo\Injector;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ray\Di\AbstractModule;
use Symfony\Component\Cache\Adapter\AdapterInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

use function dirname;
use function is_file;

/**
 * With the cache on, a write shows at once on the todo it touches and on its page, and leaves the todos of other
 * lists cached. Needs var/db/test.sqlite3 (`composer sqlite:test`).
 */
final class CacheFreshnessTest extends TestCase
{
    private const int LIST_ID = 1;

    private ExtendedPdo $pdo;
    private ResourceInterface $resource;
    private QueryRepositoryInterface $repository;
    private string $openTodo;
    private string $doneTodo;
    private string $otherListTodo;

    #[Override]
    protected function setUp(): void
    {
        $db = dirname(__DIR__, 2) . '/var/db/test.sqlite3';
        if (! is_file($db)) {
            $this->fail('No var/db/test.sqlite3. Run `composer sqlite:test`.');
        }

        $this->pdo = new ExtendedPdo('sqlite:' . $db);
        $this->pdo->beginTransaction();
        $this->openTodo = $this->todoId('list_id = 1 AND completed_at IS NULL');
        $this->doneTodo = $this->todoId('list_id = 1 AND completed_at IS NOT NULL');
        $this->otherListTodo = $this->todoId('list_id <> 1');

        $module = new class ($this->pdo) extends AbstractModule {
            public function __construct(private readonly ExtendedPdo $pdo)
            {
                parent::__construct();
            }

            #[Override]
            protected function configure(): void
            {
                $this->install(new PersistedModule($this->pdo));
                $this->bind(AdapterInterface::class)->annotatedWith(ResourceObjectPool::class)->toInstance(new ArrayAdapter());
            }
        };
        $injector = Injector::getOverrideInstance('hal-api-app', $module);
        $this->resource = $injector->getInstance(ResourceInterface::class);
        $this->repository = $injector->getInstance(QueryRepositoryInterface::class);
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->pdo->rollBack();
    }

    /** @return iterable<string, array{string}> */
    public static function todoUris(): iterable
    {
        yield 'app' => ['app://self/todo'];
        yield 'page' => ['page://self/todo'];
    }

    #[DataProvider('todoUris')]
    public function testUpdateCompleteAndReopenShowOnTheTodo(string $uri): void
    {
        $this->cache($uri, $this->openTodo);
        $this->cache($uri, $this->otherListTodo);

        $this->assertSame(303, $this->resource->put('app://self/todo', ['todoId' => $this->openTodo, 'title' => 'New title'])->code);
        $this->assertSame('New title', $this->read($uri, $this->openTodo)['title']);

        $this->cache($uri, $this->openTodo);
        $this->assertSame(303, $this->resource->put('app://self/todo-complete', ['todoId' => $this->openTodo])->code);
        $this->assertTrue($this->read($uri, $this->openTodo)['done']);

        $this->cache($uri, $this->openTodo);
        $this->assertSame(303, $this->resource->put('app://self/todo-reopen', ['todoId' => $this->openTodo])->code);
        $this->assertFalse($this->read($uri, $this->openTodo)['done']);

        $this->assertTrue($this->isCached($uri, $this->otherListTodo));
    }

    #[DataProvider('todoUris')]
    public function testADeletedTodoIsNotFound(string $uri): void
    {
        $this->cache($uri, $this->openTodo);
        $this->cache($uri, $this->otherListTodo);

        $this->assertSame(303, $this->resource->delete('app://self/todo', ['todoId' => $this->openTodo])->code);

        $this->assertSame(404, $this->code($uri, $this->openTodo));
        $this->assertTrue($this->isCached($uri, $this->otherListTodo));
    }

    #[DataProvider('todoUris')]
    public function testClearingCompletedTodosRemovesThem(string $uri): void
    {
        $this->cache($uri, $this->doneTodo);
        $this->cache($uri, $this->otherListTodo);

        $this->assertSame(303, $this->resource->delete('app://self/todo-clear', ['listId' => self::LIST_ID])->code);

        $this->assertSame(404, $this->code($uri, $this->doneTodo));
        $this->assertTrue($this->isCached($uri, $this->otherListTodo));
    }

    #[DataProvider('todoUris')]
    public function testDeletingAListRemovesItsTodos(string $uri): void
    {
        $this->cache($uri, $this->openTodo);
        $this->cache($uri, $this->otherListTodo);

        $this->assertSame(303, $this->resource->delete('app://self/todos', ['listId' => self::LIST_ID])->code);

        $this->assertSame(404, $this->code($uri, $this->openTodo));
        $this->assertTrue($this->isCached($uri, $this->otherListTodo));
    }

    /** BEAR.Resource binds todo_id to $todoId, so such a write must purge too. */
    #[DataProvider('todoUris')]
    public function testAWriteWithSnakeCaseKeysShowsOnTheTodo(string $uri): void
    {
        $this->cache($uri, $this->openTodo);
        $this->assertSame(303, $this->resource->put('app://self/todo-complete', ['todo_id' => $this->openTodo])->code);
        $this->assertTrue($this->read($uri, $this->openTodo)['done']);

        $this->cache($uri, $this->openTodo);
        $this->assertSame(303, $this->resource->put('app://self/todo-reopen', ['todo_id' => $this->openTodo])->code);
        $this->assertFalse($this->read($uri, $this->openTodo)['done']);

        $this->cache($uri, $this->doneTodo);
        $this->assertSame(303, $this->resource->delete('app://self/todo-clear', ['list_id' => self::LIST_ID])->code);
        $this->assertSame(404, $this->code($uri, $this->doneTodo));

        $this->cache($uri, $this->openTodo);
        $this->assertSame(303, $this->resource->delete('app://self/todos', ['list_id' => self::LIST_ID])->code);
        $this->assertSame(404, $this->code($uri, $this->openTodo));
    }

    /** A GET by todo_id is stored under a URI of its own. */
    #[DataProvider('todoUris')]
    public function testAWriteShowsOnATodoReadByItsSnakeCaseKey(string $uri): void
    {
        $query = ['todo_id' => $this->openTodo];
        $this->assertFalse($this->resource->get($uri, $query)->body['done']);

        $this->assertSame(303, $this->resource->put('app://self/todo-complete', ['todoId' => $this->openTodo])->code);

        $this->assertTrue($this->resource->get($uri, $query)->body['done']);
    }

    private function todoId(string $where): string
    {
        return (string) $this->pdo->fetchValue('SELECT id FROM todos WHERE ' . $where . ' ORDER BY id LIMIT 1');
    }

    private function cache(string $uri, string $todoId): void
    {
        $this->assertSame(200, $this->code($uri, $todoId));
        $this->assertTrue($this->isCached($uri, $todoId));
    }

    private function isCached(string $uri, string $todoId): bool
    {
        return $this->repository->get($this->resource->newInstance($uri . '?todoId=' . $todoId)->uri) !== null;
    }

    /** @return array<string, mixed> */
    private function read(string $uri, string $todoId): array
    {
        return (array) $this->resource->get($uri, ['todoId' => $todoId])->body;
    }

    private function code(string $uri, string $todoId): int
    {
        return $this->resource->get($uri, ['todoId' => $todoId])->code;
    }
}
