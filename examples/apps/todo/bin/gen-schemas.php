<?php

declare(strict_types=1);

/**
 * Observes var/fake/ (tables *.jsonl, samples *.json) and writes one response schema per ALPS state to var/json_schema/.
 * String lengths and integer minimums come from the data; enum, format and nullability are declared here.
 */

$fake = dirname(__DIR__) . '/var/fake';
$out = dirname(__DIR__) . '/var/json_schema';
@mkdir($out, 0755, true);

const DRAFT = 'https://json-schema.org/draft/2020-12/schema';
const PRIORITIES = ['low', 'normal', 'high'];
const UUID = '^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$';

function ceilToNice(int $n): int
{
    foreach ([50, 100, 200, 500, 1000] as $boundary) {
        if ($n <= $boundary) {
            return $boundary;
        }
    }

    return (int) (ceil($n * 1.5 / 1000) * 1000);
}

/** @return list<int> */
function lengths(array $rows, string $key): array
{
    $values = array_filter(array_column($rows, $key), static fn ($v): bool => $v !== null);

    return array_map(static fn ($v): int => mb_strlen((string) $v), array_values($values));
}

function nulls(array $rows, string $key): int
{
    return count(array_filter($rows, static fn (array $r): bool => $r[$key] === null));
}

function str(array $rows, string $key, string $description): array
{
    $lengths = lengths($rows, $key);
    $nullable = nulls($rows, $key) > 0;

    return [
        'type' => $nullable ? ['string', 'null'] : 'string',
        'description' => $description,
        // The shortest value seen says only that the field is never empty; the lower bound an input schema allows is 1
        'minLength' => min(1, min($lengths)),
        'maxLength' => ceilToNice(max($lengths)),
    ];
}

function id(array $rows, string $key, string $description): array
{
    return ['type' => 'integer', 'description' => $description, 'minimum' => min(array_column($rows, $key))];
}

$loadTable = static fn (string $name): array => array_map(
    static fn (string $line) => json_decode($line, true, 512, JSON_THROW_ON_ERROR),
    file($fake . '/' . $name, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES),
);
$lists = $loadTable('list.jsonl');
$todos = $loadTable('todo.jsonl');
$listIndex = json_decode(file_get_contents($fake . '/listIndex.json'), true, 512, JSON_THROW_ON_ERROR);

$todoId = ['type' => 'string', 'description' => 'Todo ID', 'pattern' => UUID];
$dueDate = ['type' => ['string', 'null'], 'description' => 'Due date; null when the todo has no deadline', 'format' => 'date'];
$priority = ['type' => 'string', 'description' => 'Priority', 'enum' => PRIORITIES];
$done = ['type' => 'boolean', 'description' => 'True when completedAt is set'];

$schemas = [
    'listIndex.json' => [
        '$schema' => DRAFT,
        'title' => 'ListIndex',
        'description' => 'All lists with the number of todos still open.',
        'type' => 'object',
        'required' => ['lists'],
        'properties' => [
            'lists' => [
                'type' => 'array',
                'items' => [
                    'type' => 'object',
                    'required' => ['listId', 'listName', 'openCount'],
                    'properties' => [
                        'listId' => id($lists, 'listId', 'List ID'),
                        'listName' => str($lists, 'listName', 'List name'),
                        'openCount' => ['type' => 'integer', 'description' => 'Todos not completed', 'minimum' => min(array_column($listIndex['lists'], 'openCount'))],
                    ],
                ],
            ],
        ],
    ],
    'todoList.json' => [
        '$schema' => DRAFT,
        'title' => 'TodoList',
        'description' => 'Todos of one list, open ones first, then by due date.',
        'type' => 'object',
        'required' => ['listId', 'listName', 'page', 'lastPage', 'todos'],
        'properties' => [
            'listId' => id($lists, 'listId', 'List ID'),
            'listName' => str($lists, 'listName', 'List name'),
            'page' => ['type' => 'integer', 'description' => 'Page number', 'minimum' => 1],
            'lastPage' => ['type' => 'integer', 'description' => 'Last page number', 'minimum' => 1],
            'todos' => [
                'type' => 'array',
                'maxItems' => 20,
                'items' => [
                    'type' => 'object',
                    'required' => ['todoId', 'title', 'dueDate', 'priority', 'done'],
                    'properties' => [
                        'todoId' => $todoId,
                        'title' => str($todos, 'title', 'Todo title'),
                        'dueDate' => $dueDate,
                        'priority' => $priority,
                        'done' => $done,
                    ],
                ],
            ],
        ],
    ],
    'todo.json' => [
        '$schema' => DRAFT,
        'title' => 'Todo',
        'type' => 'object',
        'required' => ['todoId', 'listId', 'title', 'note', 'dueDate', 'priority', 'done', 'completedAt'],
        'properties' => [
            'todoId' => $todoId,
            'listId' => id($todos, 'listId', 'List the todo belongs to'),
            'title' => str($todos, 'title', 'Todo title'),
            'note' => str($todos, 'note', 'Note'),
            'dueDate' => $dueDate,
            'priority' => $priority,
            'done' => $done,
            'completedAt' => ['type' => ['string', 'null'], 'description' => 'Completion time in UTC; null while open', 'format' => 'date-time'],
        ],
    ],
];

foreach ($schemas as $name => $schema) {
    file_put_contents($out . '/' . $name, json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
    echo "$name\n";
}

$obs = "# Fake data observations\n\n";
foreach (['list' => [$lists, ['listName']], 'todo' => [$todos, ['title', 'note', 'dueDate', 'completedAt']]] as $label => [$rows, $keys]) {
    $obs .= "## $label (" . count($rows) . " rows)\n";
    foreach ($keys as $key) {
        $lengths = lengths($rows, $key);
        $obs .= sprintf("- `%s`: min_len=%d max_len=%d nulls=%d\n", $key, min($lengths), max($lengths), nulls($rows, $key));
    }

    $obs .= "\n";
}

file_put_contents($fake . '/observations.md', $obs);
