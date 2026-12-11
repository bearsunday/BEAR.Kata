<?php

declare(strict_types=1);

/**
 * Fills the migrated tables from var/fake/*.json, the data FakeSqlQuery serves.
 *
 * Usage: php bin/seed.php
 */

use Doctrine\DBAL\Connection;

require dirname(__DIR__) . '/vendor/autoload.php';

$conn = require dirname(__DIR__) . '/migrations-db.php';
assert($conn instanceof Connection);

$load = static fn (string $name): array => json_decode(
    (string) file_get_contents(dirname(__DIR__) . '/var/fake/' . $name),
    true,
    512,
    JSON_THROW_ON_ERROR,
);

$lists = $load('list.json');
foreach ($lists as $row) {
    $conn->insert('lists', ['id' => $row['listId'], 'name' => $row['listName']]);
}

$todos = $load('todo.json');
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
