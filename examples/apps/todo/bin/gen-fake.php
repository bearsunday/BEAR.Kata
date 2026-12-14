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
    ['仕事', 24, ['見積もりを送る', '週報を書く', '請求書を確認する', '会議室を予約する', '議事録をまとめる', 'レビューを返す', '障害報告を書く', '契約書に目を通す', '出張の精算をする', '採用面接の準備', '月次の数字を出す', 'リリースノートを書く']],
    ['私用', 9, ['歯医者を予約する', '免許を更新する', '実家に電話する', '写真を整理する', '保険を見直す', 'ジムに行く']],
    ['買い物', 7, ['牛乳', '電球（60W）', '洗剤', 'コーヒー豆', 'プリンタのインク', '誕生日の贈り物']],
    ['読書', 5, ['「ドメイン駆動設計」を読む', '図書館に本を返す', '積んである雑誌を読む', '読書メモをまとめる']],
    ['旅行の準備', 3, ['宿を予約する', '切符を買う', '荷物を詰める']],
    ['引っ越し', 2, ['転出届を出す', '段ボールを片付ける']],
    ['いつかやる', 0, []],
    ['アイデア', 0, []],
];
$notes = [
    null,
    null,
    '午前中に済ませる',
    '先方の返事を待ってから',
    '前回の続き。資料は共有フォルダにある',
    '急がない',
    '田中さんに確認する',
    '忘れると延滞金がかかる',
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
            $title .= sprintf('（%d回目）', intdiv($n, count($titles)) + 1);
        }

        $dueOffset = mt_rand(-10, 30);
        $hasDue = mt_rand(1, 10) > 3;
        // Every todo of 引っ越し is done, so the list has todos and openCount 0.
        $isDone = $name === '引っ越し' || mt_rand(1, 10) <= 3;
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
