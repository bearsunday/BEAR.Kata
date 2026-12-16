<?php

declare(strict_types=1);

/**
 * Fills the migrated tables from var/fake/*.jsonl, the data FakeSqlQuery serves.
 *
 * Usage: php bin/seed.php
 */

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Types\Types;

require dirname(__DIR__) . '/vendor/autoload.php';

$conn = require dirname(__DIR__) . '/migrations-db.php';
assert($conn instanceof Connection);

$load = static fn (string $name): array => array_map(
    static fn (string $line) => json_decode($line, true, 512, JSON_THROW_ON_ERROR),
    file(dirname(__DIR__) . '/var/fake/' . $name, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES),
);

$users = $load('user.jsonl');
foreach ($users as $row) {
    $conn->insert('users', [
        'id' => $row['id'],
        'name' => $row['name'],
        'is_approver' => (int) $row['isApprover'],
        'email' => $row['email'],
        'provider' => $row['provider'],
        'subject' => $row['subject'],
    ]);
}

$requests = $load('request.jsonl');
foreach ($requests as $row) {
    $conn->insert('requests', [
        'id' => $row['requestId'],
        'applicant_id' => $row['applicantId'],
        'title' => $row['title'],
        'body' => $row['body'],
        'amount' => $row['amount'],
        'status' => $row['status'],
        'created_at' => $row['createdAt'],
        'submitted_at' => $row['submittedAt'],
    ]);
}

$attachments = $load('attachment.jsonl');
foreach ($attachments as $row) {
    $conn->insert('attachments', [
        'id' => $row['attachmentId'],
        'request_id' => $row['requestId'],
        'file_name' => $row['fileName'],
        'media_type' => $row['mediaType'],
        'size' => $row['size'],
        'content' => base64_decode($row['content'], true),
    ], ['content' => Types::BLOB]);
}

$decisions = $load('decision.jsonl');
foreach ($decisions as $row) {
    $conn->insert('decisions', [
        'id' => $row['decisionId'],
        'request_id' => $row['requestId'],
        'approver_id' => $row['approverId'],
        'decision' => $row['decision'],
        'comment' => $row['comment'],
        'decided_at' => $row['decidedAt'],
    ]);
}

fwrite(STDOUT, sprintf(
    "Seeded %d users, %d requests, %d attachments and %d decisions.\n",
    count($users),
    count($requests),
    count($attachments),
    count($decisions),
));
