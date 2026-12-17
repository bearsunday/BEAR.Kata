<?php

declare(strict_types=1);

/**
 * Generates var/fake/: the tables (list.jsonl, todo.jsonl, rows of the database) and one response sample
 * per schema in var/json_schema (<schema>.json). Deterministic: mt_srand(42) and a fixed "today".
 */

mt_srand(42);

const TODAY = '2026-01-15';
const PER_PAGE = 20;

$out = dirname(__DIR__) . '/var/fake';
@mkdir($out, 0755, true);

$pick = static fn (array $arr) => $arr[mt_rand(0, count($arr) - 1)];

$uuid = static fn (): string => sprintf(
    '%04x%04x-%04x-4%03x-%04x-%04x%04x%04x',
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0x0fff),
    mt_rand(0, 0x3fff) | 0x8000,
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
);

// -------- Lists: [name, number of todos, titles] --------
$listDefs = [
    ['Work', 24, ['Send the estimate', 'Write the weekly report', 'Check the invoice', 'Book a meeting room', 'Write up the meeting notes', 'Reply to the review', 'Write the incident report', 'Read through the contract', 'File travel expenses', 'Prepare for the interview', 'Pull the monthly numbers', 'Write the release notes']],
    ['Personal', 9, ['Book the dentist', 'Renew the license', 'Call my parents', 'Sort the photos', 'Review the insurance', 'Go to the gym']],
    ['Shopping', 7, ['Milk', 'Light bulb (60W)', 'Detergent', 'Coffee beans', 'Printer ink', 'Birthday present']],
    ['Reading', 5, ['Read Domain-Driven Design', 'Return books to the library', 'Catch up on magazines', 'Write up reading notes']],
    ['Trip prep', 3, ['Book the hotel', 'Buy the train tickets', 'Pack the bags']],
    ['Moving', 2, ['File the change of address', 'Clear out the boxes']],
    ['Someday', 0, []],
    ['Ideas', 0, []],
];
$notes = [
    null,
    null,
    'Do it in the morning',
    'Wait for their reply first',
    'Continued from last time. The files are in the shared folder.',
    'No rush',
    'Check with Alex',
    'There is a late fee if I forget',
];
$priorities = ['low', 'normal', 'normal', 'normal', 'high'];

$lists = [];
$todos = [];
foreach ($listDefs as $i => [$name, $count, $titles]) {
    $listId = $i + 1;
    $lists[] = ['listId' => $listId, 'listName' => $name];
    for ($n = 0; $n < $count; $n++) {
        $title = $titles[$n % count($titles)];
        if ($n >= count($titles)) {
            $title .= sprintf(' (%d)', intdiv($n, count($titles)) + 1);
        }

        $dueOffset = mt_rand(-10, 30);
        $hasDue = mt_rand(1, 10) > 3;
        // Every todo of Moving is done, so the list has todos and openCount 0.
        $isDone = $name === 'Moving' || mt_rand(1, 10) <= 3;
        $completedOffset = mt_rand(1, 14);
        $completedSecond = mt_rand(0, 86399);
        $todos[] = [
            'todoId' => $uuid(),
            'listId' => $listId,
            'title' => $title,
            'note' => $pick($notes),
            'dueDate' => $hasDue ? date('Y-m-d', strtotime(TODAY . " {$dueOffset} days")) : null,
            'priority' => $pick($priorities),
            'completedAt' => $isDone
                ? gmdate('Y-m-d\TH:i:s\Z', strtotime(TODAY . "T00:00:00Z -{$completedOffset} days") + $completedSecond)
                : null,
        ];
    }
}

// -------- Projections --------
$openCount = static fn (int $listId): int => count(array_filter(
    $todos,
    static fn (array $t): bool => $t['listId'] === $listId && $t['completedAt'] === null,
));
$listIndex = [
    'lists' => array_map(static fn (array $l): array => $l + ['openCount' => $openCount($l['listId'])], $lists),
];

$first = array_values(array_filter($todos, static fn (array $t): bool => $t['listId'] === 1));
usort($first, static fn (array $a, array $b): int => [$a['completedAt'] !== null, $a['dueDate'] === null, $a['dueDate'], $a['todoId']]
    <=> [$b['completedAt'] !== null, $b['dueDate'] === null, $b['dueDate'], $b['todoId']]);
$todoSample = static fn (array $t): array => [
    'todoId' => $t['todoId'],
    'listId' => $t['listId'],
    'title' => $t['title'],
    'note' => $t['note'],
    'dueDate' => $t['dueDate'],
    'priority' => $t['priority'],
    'done' => $t['completedAt'] !== null,
    'completedAt' => $t['completedAt'],
];
$todoList = [
    'listId' => 1,
    'listName' => $lists[0]['listName'],
    'page' => 1,
    'lastPage' => max(1, (int) ceil(count($first) / PER_PAGE)),
    'todos' => array_map(static fn (array $t): array => [
        'todoId' => $t['todoId'],
        'title' => $t['title'],
        'dueDate' => $t['dueDate'],
        'priority' => $t['priority'],
        'done' => $t['completedAt'] !== null,
    ], array_slice($first, 0, PER_PAGE)),
];

$write = static function (string $name, mixed $data) use ($out): void {
    file_put_contents($out . '/' . $name, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n");
};
$writeTable = static function (string $name, array $rows) use ($out): void {
    $lines = '';
    foreach ($rows as $row) {
        $lines .= json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
    }

    file_put_contents($out . '/' . $name, $lines);
};
$writeTable('list.jsonl', $lists);
$writeTable('todo.jsonl', $todos);
$write('list.json', $lists[0]);
$write('todo.json', $todoSample($todos[0]));
$write('todoRef.json', ['todoId' => $todos[0]['todoId'], 'listId' => $todos[0]['listId']]);
$write('listIndex.json', $listIndex);
$write('todoList.json', $todoList);

printf("lists=%d todos=%d\n", count($lists), count($todos));
