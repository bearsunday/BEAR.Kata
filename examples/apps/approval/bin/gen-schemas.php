<?php

declare(strict_types=1);

/**
 * Writes one response schema per ALPS state to var/json_schema/.
 * Lengths and ranges come from the rules in stories.md; the enums are checked against var/fake/.
 */

$fake = dirname(__DIR__) . '/var/fake';
$out = dirname(__DIR__) . '/var/json_schema';
@mkdir($out, 0755, true);

const DRAFT = 'https://json-schema.org/draft/2020-12/schema';
const STATUSES = ['draft', 'submitted', 'approved', 'rejected', 'returned', 'withdrawn'];
const DECISIONS = ['approved', 'rejected', 'returned'];
const UUID = '^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$';
const TITLE_MAX = 50;
const BODY_MAX = 1000;
const COMMENT_MAX = 500;
const AMOUNT_MAX = 1_000_000_000;
const PER_PAGE = 20;

$table = static fn (string $name): array => array_map(
    static fn (string $line) => json_decode($line, true, 512, JSON_THROW_ON_ERROR),
    file($fake . '/' . $name, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES),
);
foreach ($table('request.jsonl') as $row) {
    if (! in_array($row['status'], STATUSES, true)) {
        throw new RuntimeException('status in var/fake is not declared: ' . $row['status']);
    }
}

foreach ($table('decision.jsonl') as $row) {
    if (! in_array($row['decision'], DECISIONS, true)) {
        throw new RuntimeException('decision in var/fake is not declared: ' . $row['decision']);
    }
}

$text = static fn (string $description, int $max, bool $nullable = false): array => [
    'type' => $nullable ? ['string', 'null'] : 'string',
    'description' => $description,
    'minLength' => 1,
    'maxLength' => $max,
];
$uuid = static fn (string $description): array => ['type' => 'string', 'description' => $description, 'pattern' => UUID];
$dateTime = static fn (string $description, bool $nullable = false): array => ['type' => $nullable ? ['string', 'null'] : 'string', 'description' => $description, 'format' => 'date-time'];
$requestId = $uuid('Request ID');
$title = $text('Request title', TITLE_MAX);
$body = $text('Request body', BODY_MAX);
$amount = ['type' => 'integer', 'description' => 'Amount in yen', 'minimum' => 0, 'maximum' => AMOUNT_MAX];
$status = ['type' => 'string', 'description' => 'Request status', 'enum' => STATUSES];
$applicantName = $text('Applicant name', 100);
$page = ['type' => 'integer', 'description' => 'Page number', 'minimum' => 1];
$attachments = [
    'type' => 'array',
    'maxItems' => 5,
    'items' => [
        'type' => 'object',
        'required' => ['attachmentId', 'fileName', 'mediaType', 'size'],
        'properties' => [
            'attachmentId' => $uuid('Attachment ID'),
            'fileName' => $text('File name', 255),
            'mediaType' => ['type' => 'string', 'enum' => ['application/pdf', 'image/png', 'image/jpeg']],
            'size' => ['type' => 'integer', 'description' => 'Size in bytes', 'minimum' => 1, 'maximum' => 10 * 1024 * 1024],
        ],
    ],
];
$list = static fn (string $name, string $description, array $required, array $properties): array => [
    '$schema' => DRAFT,
    'title' => $name,
    'description' => $description,
    'type' => 'object',
    'required' => ['page', 'lastPage', 'requests'],
    'properties' => [
        'page' => $page,
        'lastPage' => ['type' => 'integer', 'description' => 'Last page number', 'minimum' => 1],
        'requests' => [
            'type' => 'array',
            'maxItems' => PER_PAGE,
            'items' => ['type' => 'object', 'required' => $required, 'properties' => $properties],
        ],
    ],
];
$object = static fn (string $name, string $description, array $properties): array => [
    '$schema' => DRAFT,
    'title' => $name,
    'description' => $description,
    'type' => 'object',
    'required' => array_keys($properties),
    'properties' => $properties,
];

$schemas = [
    'requestList.json' => $list('RequestList', 'The signed-in member\'s own requests, newest first.', ['requestId', 'title', 'status', 'submittedAt'], [
        'requestId' => $requestId,
        'title' => $title,
        'status' => $status,
        'submittedAt' => $dateTime('Submission time in UTC; null for a draft', true),
    ]),
    'approvalInbox.json' => $list('ApprovalInbox', 'Requests waiting for a decision, oldest submission first. The approver\'s own requests are left out.', ['requestId', 'title', 'applicantName', 'amount', 'submittedAt'], [
        'requestId' => $requestId,
        'title' => $title,
        'applicantName' => $applicantName,
        'amount' => $amount,
        'submittedAt' => $dateTime('Submission time in UTC'),
    ]),
    'request.json' => $object('Request', 'One request of the signed-in member, with its attachments and the last decision\'s comment.', [
        'requestId' => $requestId,
        'title' => $title,
        'body' => $body,
        'amount' => $amount,
        'status' => $status,
        'applicantName' => $applicantName,
        'submittedAt' => $dateTime('Submission time in UTC; null for a draft', true),
        'comment' => $text('Comment of the last decision; null when none or no comment', COMMENT_MAX, true),
        'attachments' => $attachments,
    ]),
    'review.json' => $object('Review', 'A request waiting for a decision. submittedAt is the version a decision names.', [
        'requestId' => $requestId,
        'title' => $title,
        'body' => $body,
        'amount' => $amount,
        'applicantName' => $applicantName,
        'submittedAt' => $dateTime('Submission time in UTC'),
        'attachments' => $attachments,
    ]),
    'approveConfirm.json' => $object('ApproveConfirm', 'The title and amount to be approved, for one last look.', [
        'requestId' => $requestId,
        'title' => $title,
        'amount' => $amount,
        'applicantName' => $applicantName,
        'submittedAt' => $dateTime('Submission time in UTC'),
    ]),
    'history.json' => $object('History', 'The approvers\' decisions on a request, oldest first. Never rewritten.', [
        'requestId' => $requestId,
        'decisions' => [
            'type' => 'array',
            'items' => [
                'type' => 'object',
                'required' => ['decision', 'approverName', 'comment', 'decidedAt'],
                'properties' => [
                    'decision' => ['type' => 'string', 'description' => 'Decision', 'enum' => DECISIONS],
                    'approverName' => $text('Approver name', 100),
                    'comment' => $text('Comment; null when none', COMMENT_MAX, true),
                    'decidedAt' => $dateTime('Decision time in UTC'),
                ],
            ],
        ],
    ]),
];

foreach ($schemas as $name => $schema) {
    file_put_contents($out . '/' . $name, json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
}
