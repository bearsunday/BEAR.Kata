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
$utc = static fn (string|null $time): string|null => $time === null
    ? null
    : (new DateTimeImmutable($time))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');

$users = $load('user.jsonl');
foreach ($users as $row) {
    $conn->insert('users', ['id' => $row['userId'], 'name' => $row['userName'], 'is_approver' => (int) $row['isApprover']]);
}

$requests = $load('request.jsonl');
foreach ($requests as $row) {
    $conn->insert('requests', [
        'id' => $row['requestId'],
        'requester_id' => $row['requesterId'],
        'title' => $row['title'],
        'amount' => $row['amount'],
        'description' => $row['description'],
        'status' => $row['status'],
        'submitted_at' => $utc($row['submittedAt']),
        'updated_at' => $utc($row['updatedAt']),
    ]);
}

$attachments = $load('attachment.jsonl');
foreach ($attachments as $row) {
    $conn->insert('attachments', [
        'id' => $row['attachmentId'],
        'request_id' => $row['requestId'],
        'file_name' => $row['fileName'],
        'file_size' => $row['fileSize'],
        'stored_name' => $row['storedName'] ?? $row['fileName'],
    ]);
}

$events = $load('requestEvent.jsonl');
foreach ($events as $row) {
    $conn->insert('request_events', [
        'request_id' => $row['requestId'],
        'event_type' => $row['eventType'],
        'actor_id' => $row['actorId'],
        'remark' => $row['remark'],
        'occurred_at' => $utc($row['occurredAt']),
    ]);
}

fwrite(STDOUT, sprintf(
    "Seeded %d users, %d requests, %d attachments and %d events.\n",
    count($users),
    count($requests),
    count($attachments),
    count($events),
));
