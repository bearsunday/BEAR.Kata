<?php

declare(strict_types=1);

/**
 * Generates var/fake/: the tables (*.jsonl, rows of the database) and one response sample per state (*.json).
 * Deterministic: mt_srand(42) and a fixed "today".
 */

mt_srand(42);

const TODAY = '2026-01-15';
const PER_PAGE = 20;
const PDF_BYTES = "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n";
const PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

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
// UTC with microseconds: the stored form of every time, and the version of a submission
$utc = static fn (string $day, int $second): string => gmdate('Y-m-d\TH:i:s', strtotime($day . 'T00:00:00Z') + $second) . sprintf('.%06dZ', mt_rand(0, 999999));
// A Japan-time day and second of the day, as UTC
$jst = static fn (string $day, int $second): string => $utc($day, $second - 9 * 3600);

// -------- Users --------
$users = [
    ['id' => 1, 'name' => '山田花子', 'isApprover' => false, 'email' => 'hanako@example.com', 'provider' => null, 'subject' => null],
    ['id' => 2, 'name' => '佐藤太郎', 'isApprover' => true, 'email' => 'taro@example.com', 'provider' => null, 'subject' => null],
    ['id' => 3, 'name' => '鈴木一郎', 'isApprover' => true, 'email' => 'ichiro@example.com', 'provider' => null, 'subject' => null],
    ['id' => 4, 'name' => '高橋健', 'isApprover' => false, 'email' => 'ken@example.com', 'provider' => null, 'subject' => null],
    ['id' => 5, 'name' => '渡辺真由', 'isApprover' => false, 'email' => 'mayu@example.com', 'provider' => null, 'subject' => null],
];
$name = array_column($users, 'name', 'id');

// kind: titles, amount range and step, bodies, attachments it tends to carry
$kinds = [
    ['titles' => ['大阪出張の旅費精算', '福岡出張の旅費精算', '名古屋出張の旅費精算'], 'min' => 18000, 'max' => 95000, 'step' => 10, 'bodies' => ['先月分の精算です。', '交通費と宿泊費です。'], 'files' => ['領収書.png', '出張申請書.pdf']],
    ['titles' => ['ノート PC の購入', '開発用モニターの購入', '検証用タブレットの購入'], 'min' => 120000, 'max' => 260000, 'step' => 1000, 'bodies' => ['見積書を添付しています。', '開発用の端末を買い替えます。'], 'files' => ['見積書.pdf']],
    ['titles' => ['研修参加費', '外部セミナーの参加費', '資格試験の受験料'], 'min' => 15000, 'max' => 180000, 'step' => 100, 'bodies' => ['部内の育成計画に沿った受講です。', '受講の案内を添付しています。'], 'files' => ['請求書.pdf', '見積書.pdf']],
    ['titles' => ['部内懇親会の費用', '新入社員歓迎会の費用', '新年会の費用'], 'min' => 20000, 'max' => 150000, 'step' => 10, 'bodies' => ['参加者は 12 名です。', '会場の費用です。'], 'files' => ['領収書.png']],
    ['titles' => ['技術書の購入', '業務関連書籍の購入', '専門誌の年間購読'], 'min' => 1500, 'max' => 20000, 'step' => 10, 'bodies' => ['部内で回し読みします。', '業務で使う本です。'], 'files' => ['領収書.png']],
    ['titles' => ['オフィス用椅子の購入', '来客用テーブルの購入', '会議室用ホワイトボードの購入'], 'min' => 25000, 'max' => 90000, 'step' => 100, 'bodies' => ['見積書を添付しています。', '現在のものが壊れています。'], 'files' => ['見積書.pdf']],
    ['titles' => ['Web 広告費の追加', '求人広告の掲載費', '展示会案内の印刷費'], 'min' => 100000, 'max' => 400000, 'step' => 1000, 'bodies' => ['見積書を添付しています。', '今期の予算内です。'], 'files' => ['見積書.pdf', '請求書.pdf']],
    ['titles' => ['設計ツールのライセンス更新', '開発ツールのライセンス更新', '会計ソフトのライセンス更新'], 'min' => 30000, 'max' => 250000, 'step' => 100, 'bodies' => ['期限は今月末です。', '継続して使います。'], 'files' => ['請求書.pdf']],
];
$reasons = ['見積書の金額が申請と合っていません。直して出し直してください。', '領収書の日付が確認できません。', '予算の範囲を超えています。', '内容を詳しく書いてください。'];
$approvals = [null, '問題ありません。', '確認しました。'];

// 日本の営業日を TODAY から過去へ
$holidays = ['2025-12-29', '2025-12-30', '2025-12-31', '2026-01-01', '2026-01-02', '2026-01-03', '2026-01-12'];
$businessDays = [];
for ($d = 0; count($businessDays) < 30; $d++) {
    $day = date('Y-m-d', strtotime(TODAY . " -{$d} days"));
    if ((int) date('N', strtotime($day)) < 6 && ! in_array($day, $holidays, true)) {
        $businessDays[] = $day;
    }
}

// -------- Requests: [applicant, statuses in order newest first] --------
$cycle = ['submitted', 'approved', 'draft', 'returned', 'approved', 'rejected', 'submitted', 'withdrawn'];
$defs = [
    [1, array_map(static fn (int $n): string => $cycle[$n % count($cycle)], range(0, 23))],
    [4, array_merge(array_fill(0, 22, 'submitted'), ['approved', 'draft'])],
    [2, ['submitted', 'draft']],
    [5, []],
];
$requests = [];
$attachments = [];
$decisions = [];
$content = static fn (string $fileName): array => match (pathinfo($fileName, PATHINFO_EXTENSION)) {
    'pdf' => ['application/pdf', PDF_BYTES],
    default => ['image/png', (string) base64_decode(PNG_BASE64, true)],
};
foreach ($defs as [$applicantId, $statuses]) {
    foreach ($statuses as $n => $status) {
        $kind = $kinds[$n % count($kinds)];
        $requestId = $uuid();
        $day = $businessDays[$n % 22];
        $createdAt = $jst($businessDays[($n % 22) + 1], mt_rand(9 * 3600, 12 * 3600 - 1));
        $submitSecond = mt_rand(12 * 3600, 16 * 3600 - 1);
        $approver = $pick([2, 3]);
        $decide = static function (string $decision, ?string $comment, int $second) use (&$decisions, $uuid, $requestId, $jst, $day, $applicantId): void {
            $decisions[] = ['decisionId' => $uuid(), 'requestId' => $requestId, 'approverId' => $applicantId === 2 ? 3 : 2, 'decision' => $decision, 'comment' => $comment, 'decidedAt' => $jst($day, $second)];
        };
        $submittedAt = $status === 'draft' ? null : $jst($day, $submitSecond);
        if ($status === 'approved') {
            $decide('approved', $pick($approvals), $submitSecond + 3600);
        } elseif ($status === 'rejected') {
            $decide('rejected', $pick($reasons), $submitSecond + 3600);
        } elseif ($status === 'returned') {
            $decide('returned', $pick($reasons), $submitSecond + 3600);
        } elseif ($status === 'submitted' && $n % 3 === 0 && $applicantId === 1) {
            // returned once and submitted again: the later submission is the one that waits
            $decide('returned', $pick($reasons), $submitSecond - 7200);
        }

        $requests[] = [
            'requestId' => $requestId,
            'applicantId' => $applicantId,
            'title' => $kind['titles'][intdiv($n, count($kinds)) % 3],
            'body' => $pick($kind['bodies']),
            'amount' => intdiv(mt_rand($kind['min'], $kind['max']), $kind['step']) * $kind['step'],
            'status' => $status,
            'createdAt' => $createdAt,
            'submittedAt' => $submittedAt,
        ];
        $fileNames = $kind['files'];
        for ($f = 0, $fileCount = min(mt_rand(0, 2), count($fileNames)); $f < $fileCount; $f++) {
            $fileName = array_splice($fileNames, mt_rand(0, count($fileNames) - 1), 1)[0];
            [$mediaType, $bytes] = $content($fileName);
            $attachments[] = ['attachmentId' => $uuid(), 'requestId' => $requestId, 'fileName' => $fileName, 'mediaType' => $mediaType, 'size' => strlen($bytes), 'content' => base64_encode($bytes)];
        }
    }
}

// -------- Boundary rows (applicant 1) --------
$boundary = static function (string $title, string $body, int $amount, string $status, int $applicantId = 1) use (&$requests, $uuid, $jst, $businessDays): string {
    $requestId = $uuid();
    $requests[] = [
        'requestId' => $requestId,
        'applicantId' => $applicantId,
        'title' => $title,
        'body' => $body,
        'amount' => $amount,
        'status' => $status,
        'createdAt' => $jst($businessDays[29], 9 * 3600),
        'submittedAt' => $status === 'draft' ? null : $jst($businessDays[29], 10 * 3600),
    ];

    return $requestId;
};
$longTitle = str_repeat('長', 50);
$longBody = str_repeat('あ', 1000);
$boundary($longTitle, $longBody, 1000000000, 'draft');
$boundary('無償の寄贈の受け入れ', '金額は 0 円です。', 0, 'draft');
$fullId = $boundary('資料が 5 つ付いた稟議', '資料の上限の行です。', 50000, 'draft');
foreach (['a.pdf', 'b.pdf', 'c.pdf', 'd.png', 'e.png'] as $fileName) {
    [$mediaType, $bytes] = $content($fileName);
    $attachments[] = ['attachmentId' => $uuid(), 'requestId' => $fullId, 'fileName' => $fileName, 'mediaType' => $mediaType, 'size' => strlen($bytes), 'content' => base64_encode($bytes)];
}

$longReasonId = $boundary('理由が 500 文字の却下', '却下のコメントの上限の行です。', 70000, 'rejected');
$decisions[] = ['decisionId' => $uuid(), 'requestId' => $longReasonId, 'approverId' => 2, 'decision' => 'rejected', 'comment' => str_repeat('理', 500), 'decidedAt' => $jst($businessDays[28], 15 * 3600)];

// -------- Samples --------
$requestSummary = static fn (array $r): array => ['requestId' => $r['requestId'], 'title' => $r['title'], 'status' => $r['status'], 'submittedAt' => $r['submittedAt']];
$attachmentsOf = static fn (string $requestId): array => array_map(
    static fn (array $a): array => ['attachmentId' => $a['attachmentId'], 'fileName' => $a['fileName'], 'mediaType' => $a['mediaType'], 'size' => $a['size']],
    array_values(array_filter($attachments, static fn (array $a): bool => $a['requestId'] === $requestId)),
);
$decisionsOf = static function (string $requestId) use ($decisions): array {
    $rows = array_values(array_filter($decisions, static fn (array $d): bool => $d['requestId'] === $requestId));
    usort($rows, static fn (array $a, array $b): int => [$a['decidedAt'], $a['decisionId']] <=> [$b['decidedAt'], $b['decisionId']]);

    return $rows;
};

$mine = array_values(array_filter($requests, static fn (array $r): bool => $r['applicantId'] === 1));
usort($mine, static fn (array $a, array $b): int => [$b['createdAt'], $a['requestId']] <=> [$a['createdAt'], $b['requestId']]);
$requestList = ['page' => 1, 'lastPage' => max(1, (int) ceil(count($mine) / PER_PAGE)), 'requests' => array_map($requestSummary, array_slice($mine, 0, PER_PAGE))];

$pending = array_values(array_filter($requests, static fn (array $r): bool => $r['status'] === 'submitted' && $r['applicantId'] !== 2));
usort($pending, static fn (array $a, array $b): int => [$a['submittedAt'], $a['requestId']] <=> [$b['submittedAt'], $b['requestId']]);
$approvalInbox = [
    'page' => 1,
    'lastPage' => max(1, (int) ceil(count($pending) / PER_PAGE)),
    'requests' => array_map(static fn (array $r): array => [
        'requestId' => $r['requestId'],
        'title' => $r['title'],
        'applicantName' => $name[$r['applicantId']],
        'amount' => $r['amount'],
        'submittedAt' => $r['submittedAt'],
    ], array_slice($pending, 0, PER_PAGE)),
];

$returned = array_values(array_filter($requests, static fn (array $r): bool => $r['status'] === 'returned' && $attachmentsOf($r['requestId']) !== []));
$shown = $returned[0];
$lastDecision = array_slice($decisionsOf($shown['requestId']), -1)[0] ?? null;
$request = [
    'requestId' => $shown['requestId'],
    'title' => $shown['title'],
    'body' => $shown['body'],
    'amount' => $shown['amount'],
    'status' => $shown['status'],
    'applicantName' => $name[$shown['applicantId']],
    'submittedAt' => $shown['submittedAt'],
    'comment' => $lastDecision['comment'] ?? null,
    'attachments' => $attachmentsOf($shown['requestId']),
];

$waiting = array_values(array_filter($pending, static fn (array $r): bool => $attachmentsOf($r['requestId']) !== []))[0] ?? $pending[0];
$review = [
    'requestId' => $waiting['requestId'],
    'title' => $waiting['title'],
    'body' => $waiting['body'],
    'amount' => $waiting['amount'],
    'applicantName' => $name[$waiting['applicantId']],
    'submittedAt' => $waiting['submittedAt'],
    'attachments' => $attachmentsOf($waiting['requestId']),
];
$approveConfirm = array_intersect_key($review, array_flip(['requestId', 'title', 'amount', 'applicantName', 'submittedAt']));

$decided = array_values(array_filter($requests, static fn (array $r): bool => count($decisionsOf($r['requestId'])) > 0 && $r['status'] === 'submitted'))[0];
$history = [
    'requestId' => $decided['requestId'],
    'decisions' => array_map(static fn (array $d): array => ['decision' => $d['decision'], 'approverName' => $name[$d['approverId']], 'comment' => $d['comment'], 'decidedAt' => $d['decidedAt']], $decisionsOf($decided['requestId'])),
];

$write = static function (string $file, mixed $data) use ($out): void {
    file_put_contents($out . '/' . $file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
};
$writeTable = static function (string $file, array $rows) use ($out): void {
    $lines = '';
    foreach ($rows as $row) {
        $lines .= json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
    }

    file_put_contents($out . '/' . $file, $lines);
};
$writeTable('user.jsonl', $users);
$writeTable('request.jsonl', $requests);
$writeTable('attachment.jsonl', $attachments);
$writeTable('decision.jsonl', $decisions);
$write('requestList.json', $requestList);
$write('approvalInbox.json', $approvalInbox);
$write('request.json', $request);
$write('review.json', $review);
$write('approveConfirm.json', $approveConfirm);
$write('history.json', $history);
