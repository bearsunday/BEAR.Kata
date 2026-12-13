<?php

declare(strict_types=1);

/**
 * Fills the migrated tables from var/fake/*.jsonl, the data FakeSqlQuery serves.
 *
 * Usage: php bin/seed.php
 */

use Doctrine\DBAL\Connection;

require dirname(__DIR__) . '/vendor/autoload.php';

$conn = require dirname(__DIR__) . '/migrations-db.php';
assert($conn instanceof Connection);

$load = static fn (string $name): array => array_map(
    static fn (string $line) => json_decode($line, true, 512, JSON_THROW_ON_ERROR),
    file(dirname(__DIR__) . '/var/fake/' . $name, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES),
);

$lists = $load('list.jsonl');
foreach ($lists as $row) {
    $conn->insert('lists', ['id' => $row['listId'], 'name' => $row['listName']]);
}

$todos = $load('todo.jsonl');
foreach ($todos as $row) {
    $conn->insert('todos', [
        'id' => $row['todoId'],
        'list_id' => $row['listId'],
        'title' => $row['title'],
        'note' => $row['note'],
        'due_date' => $row['dueDate'],
        'priority' => $row['priority'],
        'completed_at' => $row['completedAt'] === null
            ? null
            : (new DateTimeImmutable($row['completedAt']))->format('Y-m-d H:i:s'),
    ]);
}

fwrite(STDOUT, sprintf("Seeded %d lists and %d todos.\n", count($lists), count($todos)));
