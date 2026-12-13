<?php

declare(strict_types=1);

namespace MyVendor\Todo\Fake;

use MyVendor\Todo\Entity\Todo;
use MyVendor\Todo\Entity\TodoList;
use MyVendor\Todo\Factory\TodoFactory;
use Override;
use Ray\MediaQuery\Exception\LogicException;
use Ray\MediaQuery\FetchInterface;
use Ray\MediaQuery\PagesInterface;
use Ray\MediaQuery\Result\AffectedRows;
use Ray\MediaQuery\Result\PostQueryInterface;
use Ray\MediaQuery\SqlQueryInterface;

use function array_filter;
use function array_is_list;
use function array_map;
use function array_values;
use function count;
use function dirname;
use function file;
use function in_array;
use function is_array;
use function json_decode;
use function max;
use function usort;

use const FILE_IGNORE_NEW_LINES;
use const FILE_SKIP_EMPTY_LINES;
use const JSON_THROW_ON_ERROR;

/**
 * var/fake/list.jsonl and todo.jsonl as in-memory tables, answering each SQL id of var/db/sql.
 *
 * @psalm-type ListRow = array{listId: int, listName: string}
 * @psalm-type TodoRow = array{todoId: string, listId: int, title: string, note: string|null, dueDate: string|null, priority: string, completedAt: string|null}
 */
final class FakeSqlQuery implements SqlQueryInterface
{
    private const array WRITE_SQL_IDS = [
        'list_add',
        'list_update',
        'list_delete',
        'todo_add',
        'todo_update',
        'todo_complete',
        'todo_reopen',
        'todo_delete',
        'todo_clear',
    ];

    private const string RFC3339_UTC = 'Y-m-d\TH:i:s\Z';

    /** @var list<ListRow> */
    private array $lists;

    /** @var list<TodoRow> */
    private array $todos;

    public function __construct(
        private readonly TodoFactory $todoFactory,
    ) {
        $fakeDir = dirname(__DIR__, 2) . '/var/fake';
        $this->lists = $this->load($fakeDir . '/list.jsonl');
        $this->todos = $this->load($fakeDir . '/todo.jsonl');
    }

    /** @return list<array<string, mixed>> */
    private function load(string $path): array
    {
        return array_map(
            static function (string $line) use ($path): array {
                $row = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
                if (! is_array($row) || array_is_list($row)) {
                    throw new LogicException("FakeSqlQuery: a line of {$path} is not a JSON object: {$line}");
                }

                return $row;
            },
            file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES),
        );
    }

    /** {@inheritDoc} */
    #[Override]
    public function getRow(string $sqlId, array $values = [], FetchInterface|null $fetch = null): array|object|null
    {
        if (in_array($sqlId, self::WRITE_SQL_IDS, true)) {
            $this->mutate($sqlId, $values);

            return null;
        }

        return match ($sqlId) {
            'list_item' => $this->findList('listId', $values['listId']),
            'list_by_name' => $this->findList('listName', $values['listName']),
            'todo_item' => $this->findTodo($values['todoId']),
            default => throw new LogicException("FakeSqlQuery: unknown row sqlId '{$sqlId}'"),
        };
    }

    /** {@inheritDoc} */
    #[Override]
    public function getRowList(string $sqlId, array $values = [], FetchInterface|null $fetch = null): array
    {
        if (in_array($sqlId, self::WRITE_SQL_IDS, true)) {
            $this->mutate($sqlId, $values);

            return [];
        }

        return match ($sqlId) {
            'list_list' => array_map($this->toList(...), $this->lists),
            default => throw new LogicException("FakeSqlQuery: unknown row list sqlId '{$sqlId}'"),
        };
    }

    /** {@inheritDoc} */
    #[Override]
    public function exec(string $sqlId, array $values = [], FetchInterface|null $fetch = null): void
    {
        $this->mutate($sqlId, $values);
    }

    /** {@inheritDoc} */
    #[Override]
    public function execPostQuery(string $sqlId, array $values, string $postQueryClass, FetchInterface|null $fetch = null): PostQueryInterface
    {
        if ($postQueryClass !== AffectedRows::class) {
            throw new LogicException("FakeSqlQuery: unknown post query class '{$postQueryClass}'");
        }

        return new AffectedRows($this->mutate($sqlId, $values));
    }

    /** {@inheritDoc} */
    #[Override]
    public function getCount(string $sqlId, array $values): int
    {
        return count($this->todoRows($sqlId, $values));
    }

    /** {@inheritDoc} */
    #[Override]
    public function getPages(string $sqlId, array $values, int $perPage, string $queryTemplate = '/{?page}', string|null $entity = null): PagesInterface
    {
        return new FakePages($this->todoRows($sqlId, $values), $perPage, $queryTemplate);
    }

    /**
     * @param array<string, mixed> $values
     *
     * @return int The number of affected rows
     */
    private function mutate(string $sqlId, array $values): int
    {
        switch ($sqlId) {
            case 'list_add':
                $this->lists[] = [
                    'listId' => max([0, ...array_map(static fn (array $l): int => $l['listId'], $this->lists)]) + 1,
                    'listName' => $values['listName'],
                ];

                return 1;

            case 'list_update':
                return $this->updateLists(
                    static fn (array $l): bool => $l['listId'] === $values['listId'],
                    static fn (array $l): array => ['listName' => $values['listName']] + $l,
                );

            case 'list_delete':
                $this->todos = $this->reject($this->todos, static fn (array $t): bool => $t['listId'] === $values['listId']);
                $before = count($this->lists);
                $this->lists = $this->reject($this->lists, static fn (array $l): bool => $l['listId'] === $values['listId']);

                return $before - count($this->lists);

            case 'todo_add':
                $this->todos[] = [
                    'todoId' => $values['todoId'],
                    'listId' => $values['listId'],
                    'title' => $values['title'],
                    'note' => $values['note'],
                    'dueDate' => $values['dueDate'],
                    'priority' => $values['priority'],
                    'completedAt' => null,
                ];

                return 1;

            case 'todo_update':
                return $this->updateTodos(
                    static fn (array $t): bool => $t['todoId'] === $values['todoId'],
                    static fn (array $t): array => [
                        'title' => $values['title'],
                        'note' => $values['note'],
                        'dueDate' => $values['dueDate'],
                        'priority' => $values['priority'],
                    ] + $t,
                );

            case 'todo_complete':
                return $this->updateTodos(
                    static fn (array $t): bool => $t['todoId'] === $values['todoId'] && $t['completedAt'] === null,
                    static fn (array $t): array => ['completedAt' => $values['completedAt']->format(self::RFC3339_UTC)] + $t,
                );

            case 'todo_reopen':
                return $this->updateTodos(
                    static fn (array $t): bool => $t['todoId'] === $values['todoId'] && $t['completedAt'] !== null,
                    static fn (array $t): array => ['completedAt' => null] + $t,
                );

            case 'todo_delete':
                $before = count($this->todos);
                $this->todos = $this->reject($this->todos, static fn (array $t): bool => $t['todoId'] === $values['todoId']);

                return $before - count($this->todos);

            case 'todo_clear':
                $before = count($this->todos);
                $this->todos = $this->reject(
                    $this->todos,
                    static fn (array $t): bool => $t['listId'] === $values['listId'] && $t['completedAt'] !== null,
                );

                return $before - count($this->todos);

            default:
                throw new LogicException("FakeSqlQuery: unknown write sqlId '{$sqlId}'");
        }
    }

    private function findList(string $key, int|string $value): TodoList|null
    {
        foreach ($this->lists as $list) {
            if ($list[$key] === $value) {
                return $this->toList($list);
            }
        }

        return null;
    }

    /** @param ListRow $list */
    private function toList(array $list): TodoList
    {
        $open = array_filter(
            $this->todos,
            static fn (array $t): bool => $t['listId'] === $list['listId'] && $t['completedAt'] === null,
        );

        return new TodoList($list['listId'], $list['listName'], count($open));
    }

    private function findTodo(string $todoId): Todo|null
    {
        foreach ($this->todos as $t) {
            if ($t['todoId'] === $todoId) {
                return $this->todoFactory->factory(
                    $t['todoId'],
                    $t['listId'],
                    $t['title'],
                    $t['note'],
                    $t['dueDate'],
                    $t['priority'],
                    $t['completedAt'],
                );
            }
        }

        return null;
    }

    /**
     * The rows todo_list.sql returns, with the column names of the todos table.
     *
     * @param array<string, mixed> $values
     *
     * @return list<array<string, mixed>>
     */
    private function todoRows(string $sqlId, array $values): array
    {
        if ($sqlId !== 'todo_list') {
            throw new LogicException("FakeSqlQuery: unknown pages sqlId '{$sqlId}'");
        }

        $todos = array_values(array_filter(
            $this->todos,
            static fn (array $t): bool => $t['listId'] === $values['listId']
                && ($values['done'] === null || ($t['completedAt'] !== null) === (bool) $values['done']),
        ));
        usort(
            $todos,
            static fn (array $a, array $b): int => [$a['completedAt'] !== null, $a['dueDate'] === null, $a['dueDate'], $a['todoId']]
                <=> [$b['completedAt'] !== null, $b['dueDate'] === null, $b['dueDate'], $b['todoId']],
        );

        return array_map(static fn (array $t): array => [
            'id' => $t['todoId'],
            'list_id' => $t['listId'],
            'title' => $t['title'],
            'note' => $t['note'],
            'due_date' => $t['dueDate'],
            'priority' => $t['priority'],
            'completed_at' => $t['completedAt'],
        ], $todos);
    }

    /**
     * @param callable(ListRow): bool    $matches
     * @param callable(ListRow): ListRow $change
     */
    private function updateLists(callable $matches, callable $change): int
    {
        $affected = 0;
        foreach ($this->lists as $i => $list) {
            if (! $matches($list)) {
                continue;
            }

            $this->lists[$i] = $change($list);
            $affected++;
        }

        return $affected;
    }

    /**
     * @param callable(TodoRow): bool    $matches
     * @param callable(TodoRow): TodoRow $change
     */
    private function updateTodos(callable $matches, callable $change): int
    {
        $affected = 0;
        foreach ($this->todos as $i => $todo) {
            if (! $matches($todo)) {
                continue;
            }

            $this->todos[$i] = $change($todo);
            $affected++;
        }

        return $affected;
    }

    /**
     * @param list<T>           $rows
     * @param callable(T): bool $matches
     *
     * @return list<T>
     *
     * @template T
     */
    private function reject(array $rows, callable $matches): array
    {
        return array_values(array_filter($rows, static fn (array $row): bool => ! $matches($row)));
    }
}
