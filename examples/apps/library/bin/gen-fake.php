<?php

declare(strict_types=1);

/**
 * Generates var/fake/: the tables (*.jsonl, rows of the database) and the response samples (*.json).
 * Deterministic: no random value, and a fixed "today".
 */

const TODAY = '2027-01-20';
const PER_PAGE = 20;
// password_hash('library', PASSWORD_BCRYPT), written down because the salt is random
const PASSWORD_HASH = '$2y$12$78.wT7Sj8S5/MYQGRbgnTeFaAB.E9/2tj0Qc31B7JjTw0VklcUUx2';

$out = dirname(__DIR__) . '/var/fake';
@mkdir($out, 0755, true);
$after = static fn (string $date, int $days): string => (new DateTimeImmutable($date))->modify("{$days} days")->format('Y-m-d');
$loanId = static fn (int $n): string => sprintf('a0000000-0000-4000-8000-%012d', $n);
$reservationId = static fn (int $n): string => sprintf('b0000000-0000-4000-8000-%012d', $n);

$members = [
    1001 => ['山田花子', false],
    1002 => ['佐藤太郎', false],
    1003 => ['鈴木一郎', false], // has 3 books
    1004 => ['高橋健', false], // overdue
    1005 => ['渡辺真由', false], // has nothing
    1006 => ['伊藤美咲', false], // overdue by one day
    9001 => ['中村由紀', true],
    9002 => ['小林誠', true],
];
$books = [
    1 => ['こころ', '夏目 漱石'],
    2 => ['こころ', '夏目 漱石'],
    3 => ['坊っちゃん', '夏目 漱石'],
    4 => ['銀河鉄道の夜', '宮沢 賢治'],
    5 => ['注文の多い料理店', '宮沢 賢治'],
    6 => ['羅生門', '芥川 龍之介'],
    7 => ['走れメロス', '太宰 治'],
    8 => ['人間失格', '太宰 治'],
    9 => ['斜陽', '太宰 治'],
    10 => ['雪国', '川端 康成'],
    11 => ['伊豆の踊子', '川端 康成'],
    12 => ['吾輩は猫である', '夏目 漱石'],
    13 => ['風の又三郎', '宮沢 賢治'],
    14 => ['The Old Man and the Sea', 'Ernest Hemingway'],
    15 => ['100% 楽しむ家庭菜園', '自治会 園芸部'],
    16 => ['蜘蛛の糸', '芥川 龍之介'],
    17 => ['舞姫', '森 鷗外'],
    18 => ['高瀬舟', '森 鷗外'],
    19 => ['たけくらべ', '樋口 一葉'],
    20 => ['破戒', '島崎 藤村'],
    21 => ['三四郎', '夏目 漱石'],
    22 => ['それから', '夏目 漱石'],
    23 => ['山月記', '中島 敦'],
    24 => ['檸檬', '梶井 基次郎'],
    25 => ['手袋を買いに', '新美 南吉'],
    26 => ['ごんぎつね', '新美 南吉'],
];
// book, member, lent on, returned on
$loanDefs = [
    [2, 1002, '2027-01-10', null],
    [3, 1002, '2027-01-12', null], // two people wait
    [7, 1003, '2027-01-06', null], // due today: not overdue
    [8, 1003, '2027-01-16', null],
    [9, 1003, '2027-01-18', null],
    [10, 1004, '2026-12-22', null], // 15 days overdue
    [11, 1006, '2027-01-05', null], // 1 day overdue
    [12, 1001, '2027-01-14', null],
    [4, 1003, '2027-01-04', '2027-01-18'],
    [5, 1002, '2026-12-27', '2027-01-10'],
    [6, 1005, '2026-12-28', '2027-01-04'],
    [1, 1005, '2026-12-28', '2027-01-04'],
];
// book, member, queue number, reserved at (UTC), hold from
$reservationDefs = [
    [3, 1001, 1, '2027-01-13 03:00:00.000000', null],
    [3, 1006, 2, '2027-01-14 05:30:00.000000', null],
    [4, 1001, 1, '2027-01-08 01:15:00.000000', '2027-01-18'], // held for 1001
    [4, 1006, 2, '2027-01-09 02:00:00.000000', '2027-01-26'],
    [5, 1006, 1, '2027-01-02 02:00:00.000000', '2027-01-10'], // over: the turn passed to 1005
    [5, 1005, 2, '2027-01-03 02:00:00.000000', '2027-01-18'],
    [6, 1006, 1, '2027-01-02 02:05:00.000000', '2027-01-04'], // over, and nobody else waits: available
];

$tables = ['member' => [], 'book' => [], 'loan' => [], 'reservation' => []];
foreach ($members as $id => [$name, $isStaff]) {
    $tables['member'][] = ['id' => $id, 'name' => $name, 'phone' => sprintf('000-0000-%04d', $id), 'is_staff' => (int) $isStaff, 'password_hash' => PASSWORD_HASH];
}

foreach ($books as $id => [$title, $author]) {
    $tables['book'][] = ['id' => $id, 'title' => $title, 'author' => $author];
}

foreach ($loanDefs as $n => [$bookId, $memberId, $lentOn, $returnedOn]) {
    $tables['loan'][] = ['id' => $loanId($n + 1), 'book_id' => $bookId, 'member_id' => $memberId, 'lent_on' => $lentOn, 'due_on' => $after($lentOn, 14), 'returned_on' => $returnedOn];
}

foreach ($reservationDefs as $n => [$bookId, $memberId, $queueNo, $reservedAt, $holdFrom]) {
    $tables['reservation'][] = [
        'id' => $reservationId($n + 1),
        'book_id' => $bookId,
        'member_id' => $memberId,
        'queue_no' => $queueNo,
        'reserved_at' => $reservedAt,
        'hold_from' => $holdFrom,
        'hold_until' => $holdFrom === null ? null : $after($holdFrom, 7),
    ];
}

foreach ($tables as $name => $rows) {
    file_put_contents("{$out}/{$name}.jsonl", implode('', array_map(static fn (array $row): string => json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n", $rows)));
}

// Response samples
$open = static fn (int $bookId): array|null => array_values(array_filter($tables['loan'], static fn (array $l): bool => $l['book_id'] === $bookId && $l['returned_on'] === null))[0] ?? null;
$queue = static fn (int $bookId): array => array_values(array_filter($tables['reservation'], static fn (array $r): bool => $r['book_id'] === $bookId && ($r['hold_until'] === null || $r['hold_until'] >= TODAY)));
$availability = static fn (int $bookId): string => match (true) {
    $open($bookId) !== null => 'onLoan',
    $queue($bookId) !== [] => 'held',
    default => 'available',
};
$book = static fn (int $bookId): array => ['bookId' => $bookId, 'title' => $books[$bookId][0], 'author' => $books[$bookId][1]];
$person = static fn (int $memberId): array => ['memberId' => $memberId, 'memberName' => $members[$memberId][0]];
$hold = static function (int $bookId) use ($queue, $person): array|null {
    $first = $queue($bookId)[0] ?? null;

    return $first === null || $first['hold_from'] === null ? null : $person($first['member_id']) + ['holdUntil' => $first['hold_until']];
};
$asResident = static function (int $bookId, int $memberId) use ($book, $open, $queue, $availability): array {
    $position = array_search($memberId, array_column($queue($bookId), 'member_id'), true);
    $mine = $position === false ? null : $queue($bookId)[$position];

    return $book($bookId) + [
        'availability' => $availability($bookId),
        'dueOn' => $open($bookId)['due_on'] ?? null,
        'overdue' => ($open($bookId)['due_on'] ?? TODAY) < TODAY,
        'waitingCount' => count($queue($bookId)),
        'borrowedByMe' => ($open($bookId)['member_id'] ?? null) === $memberId,
        'position' => $position === false ? null : $position + 1,
        'holdUntil' => $mine !== null && $mine['hold_from'] !== null && $mine['hold_from'] <= TODAY ? $mine['hold_until'] : null,
    ];
};
$atCounter = static function (int $bookId) use ($book, $open, $queue, $availability, $person, $hold): array {
    $loan = $open($bookId);

    return $book($bookId) + [
        'availability' => $availability($bookId),
        'waitingCount' => count($queue($bookId)),
        'loan' => $loan === null ? null : ['loanId' => $loan['id']] + $person($loan['member_id']) + ['lentOn' => $loan['lent_on'], 'dueOn' => $loan['due_on'], 'overdue' => $loan['due_on'] < TODAY],
        'hold' => $hold($bookId),
    ];
};
$oneLoan = static function (int $n) use ($tables, $book, $person, $hold): array {
    $loan = $tables['loan'][$n - 1];

    return ['loanId' => $loan['id']] + $book($loan['book_id']) + $person($loan['member_id'])
        + ['lentOn' => $loan['lent_on'], 'dueOn' => $loan['due_on'], 'returnedOn' => $loan['returned_on'], 'hold' => $loan['returned_on'] === null ? null : $hold($loan['book_id'])];
};
$sorted = array_keys($books);
usort($sorted, static fn (int $a, int $b): int => [$books[$a][0], $books[$a][1], $a] <=> [$books[$b][0], $books[$b][1], $b]);
$list = static fn (int $page): array => ['keyword' => '', 'page' => $page, 'lastPage' => (int) ceil(count($books) / PER_PAGE)]
    + ['books' => array_map(static fn (int $id): array => $book($id) + ['availability' => $availability($id)], array_slice($sorted, ($page - 1) * PER_PAGE, PER_PAGE))];
$myLoans = array_values(array_filter($tables['loan'], static fn (array $l): bool => $l['member_id'] === 1001 && $l['returned_on'] === null));
$myReservations = [$tables['reservation'][2], $tables['reservation'][0]];
$overdue = array_values(array_filter($tables['loan'], static fn (array $l): bool => $l['returned_on'] === null && $l['due_on'] < TODAY));
usort($overdue, static fn (array $a, array $b): int => $a['due_on'] <=> $b['due_on']);
$samples = [
    'bookList' => $list(1),
    'bookList.page2' => $list(2),
    'book' => $asResident(1, 1001),
    'book.waiting' => $asResident(3, 1001),
    'book.held' => $asResident(4, 1001),
    'book.overdue' => $asResident(10, 1001),
    'myShelf' => [
        'loans' => array_map(static fn (array $l): array => $book($l['book_id']) + ['dueOn' => $l['due_on'], 'overdue' => $l['due_on'] < TODAY], $myLoans),
        'reservations' => array_map(static fn (array $r): array => ['reservationId' => $r['id']] + $book($r['book_id']) + ['position' => 1, 'holdUntil' => $r['hold_until']], $myReservations),
    ],
    'myShelf.empty' => ['loans' => [], 'reservations' => []],
    'counter' => ['holds' => array_map(static fn (int $id): array => ['bookId' => $id, 'title' => $books[$id][0]] + (array) $hold($id), [5, 4])],
    'counterBook' => $atCounter(3),
    'counterBook.held' => $atCounter(4),
    'loan' => $oneLoan(2),
    'loan.returned' => $oneLoan(9),
    'overdueLoanList' => ['loans' => array_map(static fn (array $l): array => [
        'loanId' => $l['id'],
        'bookId' => $l['book_id'],
        'title' => $books[$l['book_id']][0],
    ] + $person($l['member_id']) + [
        'phone' => sprintf('000-0000-%04d', $l['member_id']),
        'dueOn' => $l['due_on'],
        'daysOverdue' => (int) (new DateTimeImmutable($l['due_on']))->diff(new DateTimeImmutable(TODAY))->days,
    ], $overdue)],
];
foreach ($samples as $name => $sample) {
    file_put_contents("{$out}/{$name}.json", json_encode($sample, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n");
}
