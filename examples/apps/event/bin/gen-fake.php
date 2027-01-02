<?php

declare(strict_types=1);

/**
 * Generates var/fake/: the tables (*.jsonl, rows of the database) and the response samples (*.json).
 * Deterministic: no random value, and a fixed "now". Every time is UTC; `$jst` takes Japan time.
 */

const NOW = '2026-12-26 01:00:00'; // 10:00 in Japan
const PER_PAGE = 20;

$utc = new DateTimeZone('UTC');
$jst = static fn (string $time): string => (new DateTimeImmutable($time, new DateTimeZone('Asia/Tokyo')))->setTimezone($utc)->format('Y-m-d H:i:s');
$out = dirname(__DIR__) . '/var/fake';
@mkdir($out, 0755, true);

$people = [
    ['山田花子', 'hanako@example.com'], ['佐藤太郎', 'taro@example.com'], ['鈴木一郎', 'ichiro@example.com'], ['高橋健', 'ken@example.com'],
    ['渡辺真由', 'mayu@example.com'], ['伊藤美咲', 'misaki@example.com'], ['中村大輔', 'daisuke@example.com'], ['小林さくら', 'sakura@example.com'],
    ['加藤翔', 'sho@example.com'], ['吉田結衣', 'yui@example.com'], ['山本陽子', 'yoko@example.com'], ['松本直樹', 'naoki@example.com'],
];
// Names a spreadsheet would run as a formula, and one that needs its quotes doubled
$oddPeople = [['=1+1', 'formula@example.com'], ['@SUM(A1)', 'at@example.com'], ['Ann "Annie" Lee', 'ann@example.com']];

$misoDescription = <<<'MD'
## 内容

大豆と麹で、2 kg の味噌を仕込みます。はじめての方も参加できます。

- 持ち物: エプロン、手ぬぐい
- 仕込んだ味噌は持ち帰れます

くわしい場所は [公民館の案内](https://example.com/access) を見てください。
MD;

// title, starts (Japan time), ends, place, description, capacity, status, how many of $people applied
$defs = [
    ['はじめての味噌づくり', '2027-01-16 10:00', '2027-01-16 12:30', '中央公民館 調理室', $misoDescription, 20, 'published', 12],
    ['冬の星を見る会', '2027-01-09 18:30', '2027-01-09 20:00', '市民の森 展望広場', "雨と雪の日は中止します。\n\n暖かい服で来てください。", 3, 'published', 3],
    ['親子で作る凧あげ大会', '2027-01-11 09:30', '2027-01-11 12:00', '河川敷グラウンド', '凧の材料は用意します。**小学生までは大人と一緒に**参加してください。', 8, 'published', 7],
    ['そば打ち体験', '2027-01-23 13:00', '2027-01-23 15:00', '中央公民館 調理室', 'そば粉から打ちます。', 12, 'closed', 9],
    ['スマートフォン相談会', '2027-02-06 10:00', '2027-02-06 11:30', '駅前会館 2 階', '困っていることを持ってきてください。', 10, 'published', 0],
    ['落語を楽しむ夕べ', '2027-01-30 18:00', '2027-01-30 20:00', '駅前会館 ホール', '出演者の都合で中止しました。', 100, 'cancelled', 5],
    ['年末の餅つき', '2026-12-26 09:00', '2026-12-26 12:00', '河川敷グラウンド', 'つきたてのお餅を配ります。', 50, 'published', 6],
    ['春の花の寄せ植え', '2027-03-06 10:00', '2027-03-06 12:00', '中央公民館 中庭', 'パンジーとビオラを植えます。', 15, 'draft', 0],
    ['去年の忘れ物の下書き', '2026-12-20 10:00', '2026-12-20 12:00', '駅前会館 2 階', '始まる日時が過ぎた下書き。', 10, 'draft', 0],
    ['ちょうど 1 年先の集い', '2027-12-26 10:00', '2027-12-26 11:00', '駅前会館 ホール', '公開できるいちばん遠い日時。', 500, 'draft', 0],
    ['1 年より先の集い', '2027-12-26 10:15', '2027-12-26 11:00', '駅前会館 ホール', '公開できない日時。', 1, 'draft', 0],
    [str_repeat('長', 60), '2027-04-03 10:00', '2027-04-03 10:15', str_repeat('所', 100), str_repeat('説', 4000), 30, 'draft', 0],
];
// Past events, one a week, so that the organizers' list has a second page
$past = ['手話の入門講座', '朝のラジオ体操', '本の交換会', '防災の勉強会', '編み物の会', '将棋の集い', '地域の歴史を歩く', '映画の上映会', 'パンづくり教室', '子ども食堂', '秋の写真展', '芋煮の会', '落ち葉でたき火'];
foreach ($past as $n => $title) {
    $day = (new DateTimeImmutable('2026-12-19'))->modify("-{$n} weeks")->format('Y-m-d');
    $defs[] = [$title, $day . ' 14:00', $day . ' 16:00', '中央公民館 会議室', '終わったイベント。', 20, $n % 4 === 3 ? 'closed' : 'published', $n % 5];
}

$events = [];
$applications = [];
foreach ($defs as $n => [$title, $starts, $ends, $place, $description, $capacity, $status, $applied]) {
    $eventId = sprintf('e0000000-0000-4000-8000-%012d', $n + 1);
    $startsAt = $jst($starts);
    $guests = array_slice($people, 0, $applied);
    if ($status === 'closed' && $applied === 9) {
        array_splice($guests, 6, 3, $oddPeople);
    }

    // They applied an hour and a little apart; the last two of each event within the same second
    $firstAt = min(strtotime($startsAt . ' UTC'), strtotime(NOW . ' UTC')) - 86400 * 3;
    foreach ($guests as $i => [$name, $email]) {
        $applications[] = [
            'id' => sprintf('a0000000-0000-4000-8000-%012d', count($applications) + 1),
            'event_id' => $eventId,
            'attendee_name' => $name,
            'email' => $email,
            'applied_at' => gmdate('Y-m-d H:i:s', $firstAt + 3671 * min($i, $applied - 2)) . sprintf('.%06d', 100000 + $i),
            'idempotency_key' => null,
        ];
    }

    $events[] = [
        'id' => $eventId,
        'title' => $title,
        'starts_at' => $startsAt,
        'ends_at' => $jst($ends),
        'place' => $place,
        'description' => $description,
        'capacity' => $capacity,
        'taken' => $applied,
        'status' => $status,
        'created_at' => gmdate('Y-m-d H:i:s', min(strtotime($startsAt . ' UTC'), strtotime(NOW . ' UTC')) - 86400 * 30) . '.000000',
    ];
}

$organizers = [
    ['id' => 1, 'name' => '森川恵', 'email' => 'megumi@example.com', 'provider' => null, 'subject' => null],
    ['id' => 2, 'name' => '石井浩', 'email' => 'hiroshi@example.com', 'provider' => null, 'subject' => null],
];

// -------- Samples: what each state answers at NOW --------
$rfc = static fn (string $time): string => str_replace(' ', 'T', substr($time, 0, 19)) . 'Z';
$availability = static fn (array $e): string => match (true) {
    $e['status'] === 'cancelled' => 'cancelled',
    $e['starts_at'] <= NOW => 'started',
    $e['status'] === 'closed' => 'closed',
    $e['taken'] >= $e['capacity'] => 'full',
    default => 'open',
};
$upcoming = array_values(array_filter($events, static fn (array $e): bool => in_array($e['status'], ['published', 'closed'], true) && $e['starts_at'] > NOW));
usort($upcoming, static fn (array $a, array $b): int => [$a['starts_at'], $a['id']] <=> [$b['starts_at'], $b['id']]);
$latestFirst = $events;
usort($latestFirst, static fn (array $a, array $b): int => [$b['starts_at'], $a['id']] <=> [$a['starts_at'], $b['id']]);

$event = static fn (array $e): array => [
    'eventId' => $e['id'],
    'title' => $e['title'],
    'startsAt' => $rfc($e['starts_at']),
    'endsAt' => $rfc($e['ends_at']),
    'place' => $e['place'],
    'description' => $e['description'],
    'capacity' => $e['capacity'],
    'remainingSeats' => $e['capacity'] - $e['taken'],
    'availability' => $availability($e),
];
$organizerEvent = static fn (array $e): array => array_slice($event($e), 0, 8) + [
    'status' => $e['status'],
    'started' => $e['starts_at'] <= NOW,
    'applicationCount' => $e['taken'],
];
$organizerPage = static fn (int $page): array => [
    'page' => $page,
    'lastPage' => (int) ceil(count($events) / PER_PAGE),
    'events' => array_map(static fn (array $e): array => [
        'eventId' => $e['id'],
        'title' => $e['title'],
        'startsAt' => $rfc($e['starts_at']),
        'status' => $e['status'],
        'started' => $e['starts_at'] <= NOW,
        'applicationCount' => $e['taken'],
    ], array_slice($latestFirst, ($page - 1) * PER_PAGE, PER_PAGE)),
];
$applicants = static fn (array $e): array => [
    'eventId' => $e['id'],
    'title' => $e['title'],
    'applicants' => array_map(
        static fn (array $a): array => ['attendeeName' => $a['attendee_name'], 'email' => $a['email'], 'appliedAt' => $rfc($a['applied_at'])],
        array_values(array_filter($applications, static fn (array $a): bool => $a['event_id'] === $e['id'])),
    ),
];
$miso = $events[0];
$samples = [
    'eventList' => ['events' => array_map(static fn (array $e): array => [
        'eventId' => $e['id'],
        'title' => $e['title'],
        'startsAt' => $rfc($e['starts_at']),
        'place' => $e['place'],
        'availability' => $availability($e),
    ], $upcoming)],
    'event' => $event($miso),
    'event.full' => $event($events[1]),
    'event.closed' => $event($events[3]),
    'event.cancelled' => $event($events[5]),
    'event.started' => $event($events[6]),
    'application' => ['applicationToken' => 'c2FtcGxl.c2lnbmF0dXJl']
        + array_intersect_key($event($miso), array_flip(['eventId', 'title', 'startsAt', 'endsAt', 'place', 'availability']))
        + $applicants($miso)['applicants'][0],
    'organizerEventList' => $organizerPage(1),
    'organizerEventList.page2' => $organizerPage(2),
    'organizerEvent' => $organizerEvent($miso),
    'organizerEvent.draft' => $organizerEvent($events[7]),
    'organizerEvent.closed' => $organizerEvent($events[3]),
    'organizerEvent.cancelled' => $organizerEvent($events[5]),
    'organizerEvent.started' => $organizerEvent($events[6]),
    'applicantList' => $applicants($events[3]),
    'applicantList.empty' => $applicants($events[7]),
];

foreach (['organizer' => $organizers, 'event' => $events, 'application' => $applications] as $table => $rows) {
    $lines = array_map(static fn (array $row): string => json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n", $rows);
    file_put_contents("{$out}/{$table}.jsonl", implode('', $lines));
}

foreach ($samples as $name => $sample) {
    file_put_contents("{$out}/{$name}.json", json_encode($sample, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n");
}
