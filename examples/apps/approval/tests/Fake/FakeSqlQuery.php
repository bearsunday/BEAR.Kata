<?php

declare(strict_types=1);

namespace MyVendor\Approval\Fake;

use MyVendor\Approval\Service\Auth\Member;
use MyVendor\Approval\Entity\Attachment;
use MyVendor\Approval\Entity\Decision;
use MyVendor\Approval\Entity\StoredAttachment;
use MyVendor\Approval\Factory\RequestFactory;
use Override;
use Ray\MediaQuery\Exception\LogicException;
use Ray\MediaQuery\FetchInterface;
use Ray\MediaQuery\PagesInterface;
use Ray\MediaQuery\Result\AffectedRows;
use Ray\MediaQuery\Result\PostQueryInterface;
use Ray\MediaQuery\SqlQueryInterface;
use Ray\MediaQuery\ToScalarInterface;

use function array_filter;
use function array_is_list;
use function array_map;
use function array_values;
use function base64_decode;
use function base64_encode;
use function count;
use function dirname;
use function file;
use function in_array;
use function is_array;
use function json_decode;
use function strcmp;
use function usort;

use const FILE_IGNORE_NEW_LINES;
use const FILE_SKIP_EMPTY_LINES;
use const JSON_THROW_ON_ERROR;

/**
 * var/fake/*.jsonl as in-memory tables, answering each SQL id of var/db/sql.
 *
 * Attachment content is kept base64-encoded, as the jsonl holds it.
 *
 * @psalm-type Row = array<string, mixed>
 */
final class FakeSqlQuery implements SqlQueryInterface
{
    private const array WRITE_SQL_IDS = [
        'request_add',
        'request_update',
        'request_delete',
        'request_submit',
        'request_withdraw',
        'request_decide',
        'decision_add',
        'attachment_add',
        'user_bind',
    ];

    /** @var list<Row> */
    private array $users;

    /** @var list<Row> */
    private array $requests;

    /** @var list<Row> */
    private array $attachments;

    /** @var list<Row> */
    private array $decisions;

    public function __construct(
        private readonly RequestFactory $requestFactory,
    ) {
        $fakeDir = dirname(__DIR__, 2) . '/var/fake';
        $this->users = $this->load($fakeDir . '/user.jsonl');
        $this->requests = $this->load($fakeDir . '/request.jsonl');
        $this->attachments = $this->load($fakeDir . '/attachment.jsonl');
        $this->decisions = $this->load($fakeDir . '/decision.jsonl');
    }

    /** @return list<Row> */
    private function load(string $path): array
    {
        return array_map(
            static function (string $line) use ($path): array {
                $row = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
                if (! is_array($row) || array_is_list($row)) {
                    throw new LogicException("FakeSqlQuery: a line of {$path} is not a JSON object: {$line}");
                }

                return $row;
            },
            file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES),
        );
    }

    /** {@inheritDoc} */
    #[Override]
    public function getRow(string $sqlId, array $values = [], FetchInterface|null $fetch = null): array|object|null
    {
        if (in_array($sqlId, self::WRITE_SQL_IDS, true)) {
            $this->mutate($sqlId, $values);

            return null;
        }

        return match ($sqlId) {
            'request_item' => $this->findRequest((string) $values['requestId']),
            'attachment_item' => $this->findAttachment((string) $values['attachmentId']),
            'decision_last' => $this->lastDecision((string) $values['requestId']),
            'user_by_provider_subject' => $this->findMember(static fn (array $u): bool => $u['provider'] === $values['provider'] && $u['subject'] === $values['subject']),
            'user_by_email' => $this->findMember(static fn (array $u): bool => $u['email'] === $values['email'] && $u['subject'] === null),
            default => throw new LogicException("FakeSqlQuery: unknown row sqlId '{$sqlId}'"),
        };
    }

    /** {@inheritDoc} */
    #[Override]
    public function getRowList(string $sqlId, array $values = [], FetchInterface|null $fetch = null): array
    {
        if (in_array($sqlId, self::WRITE_SQL_IDS, true)) {
            $this->mutate($sqlId, $values);

            return [];
        }

        return match ($sqlId) {
            'attachment_list' => $this->attachmentList((string) $values['requestId']),
            'decision_list' => $this->decisionList((string) $values['requestId']),
            default => throw new LogicException("FakeSqlQuery: unknown row list sqlId '{$sqlId}'"),
        };
    }

    /** {@inheritDoc} */
    #[Override]
    public function exec(string $sqlId, array $values = [], FetchInterface|null $fetch = null): void
    {
        $this->mutate($sqlId, $values);
    }

    /** {@inheritDoc} */
    #[Override]
    public function execPostQuery(string $sqlId, array $values, string $postQueryClass, FetchInterface|null $fetch = null): PostQueryInterface
    {
        if ($postQueryClass !== AffectedRows::class) {
            throw new LogicException("FakeSqlQuery: unknown post query class '{$postQueryClass}'");
        }

        return new AffectedRows($this->mutate($sqlId, $values));
    }

    /** {@inheritDoc} */
    #[Override]
    public function getCount(string $sqlId, array $values): int
    {
        return count($this->pageRows($sqlId, $values));
    }

    /** {@inheritDoc} */
    #[Override]
    public function getPages(string $sqlId, array $values, int $perPage, string $queryTemplate = '/{?page}', string|null $entity = null): PagesInterface
    {
        return new FakePages($this->pageRows($sqlId, $values), $perPage, $queryTemplate);
    }

    /**
     * @param array<string, mixed> $values
     *
     * @return int The number of affected rows
     */
    private function mutate(string $sqlId, array $values): int
    {
        $values = array_map(static fn (mixed $v): mixed => $v instanceof ToScalarInterface ? $v->toScalar() : $v, $values);

        return match ($sqlId) {
            'request_add' => $this->addRequest($values),
            'request_update' => $this->updateRequests(
                static fn (array $r): bool => $r['requestId'] === $values['requestId'] && in_array($r['status'], ['draft', 'returned'], true),
                static fn (array $r): array => [
                    'title' => $values['title'] ?? $r['title'],
                    'body' => $values['body'] ?? $r['body'],
                    'amount' => $values['amount'] ?? $r['amount'],
                ] + $r,
            ),
            'request_delete' => $this->deleteDraft((string) $values['requestId']),
            'request_submit' => $this->updateRequests(
                static fn (array $r): bool => $r['requestId'] === $values['requestId'] && in_array($r['status'], ['draft', 'returned'], true),
                static fn (array $r): array => ['status' => 'submitted', 'submittedAt' => $values['submittedAt']] + $r,
            ),
            'request_withdraw' => $this->updateRequests(
                static fn (array $r): bool => $r['requestId'] === $values['requestId'] && in_array($r['status'], ['submitted', 'returned'], true),
                static fn (array $r): array => ['status' => 'withdrawn'] + $r,
            ),
            'request_decide' => $this->updateRequests(
                static fn (array $r): bool => $r['requestId'] === $values['requestId']
                    && $r['status'] === 'submitted'
                    && $r['submittedAt'] === $values['submittedAt']
                    && $r['applicantId'] !== $values['approverId'],
                static fn (array $r): array => ['status' => $values['status']] + $r,
            ),
            'decision_add' => $this->addDecision($values),
            'attachment_add' => $this->addAttachment($values),
            'user_bind' => $this->bindUser($values),
            default => throw new LogicException("FakeSqlQuery: unknown write sqlId '{$sqlId}'"),
        };
    }

    /** @param array<string, mixed> $values */
    private function addRequest(array $values): int
    {
        $this->requests[] = [
            'requestId' => $values['requestId'],
            'applicantId' => $values['applicantId'],
            'title' => $values['title'],
            'body' => $values['body'],
            'amount' => $values['amount'],
            'status' => 'draft',
            'createdAt' => $values['createdAt'],
            'submittedAt' => null,
        ];

        return 1;
    }

    private function deleteDraft(string $requestId): int
    {
        $before = count($this->requests);
        $this->requests = array_values(array_filter(
            $this->requests,
            static fn (array $r): bool => ! ($r['requestId'] === $requestId && $r['status'] === 'draft'),
        ));
        $deleted = $before - count($this->requests);
        if ($deleted > 0) {
            $this->attachments = array_values(array_filter($this->attachments, static fn (array $a): bool => $a['requestId'] !== $requestId));
        }

        return $deleted;
    }

    /** @param array<string, mixed> $values */
    private function addDecision(array $values): int
    {
        $this->decisions[] = [
            'decisionId' => $values['decisionId'],
            'requestId' => $values['requestId'],
            'approverId' => $values['approverId'],
            'decision' => $values['decision'],
            'comment' => $values['comment'],
            'decidedAt' => $values['decidedAt'],
        ];

        return 1;
    }

    /** @param array<string, mixed> $values */
    private function addAttachment(array $values): int
    {
        $this->attachments[] = [
            'attachmentId' => $values['attachmentId'],
            'requestId' => $values['requestId'],
            'fileName' => $values['fileName'],
            'mediaType' => $values['mediaType'],
            'size' => $values['size'],
            'content' => base64_encode((string) $values['content']),
        ];

        return 1;
    }

    /** @param array<string, mixed> $values */
    private function bindUser(array $values): int
    {
        foreach ($this->users as $i => $user) {
            if ($user['id'] === $values['userId'] && $user['subject'] === null) {
                $this->users[$i]['provider'] = $values['provider'];
                $this->users[$i]['subject'] = $values['subject'];

                return 1;
            }
        }

        return 0;
    }

    private function userName(int $userId): string
    {
        foreach ($this->users as $user) {
            if ($user['id'] === $userId) {
                return (string) $user['name'];
            }
        }

        throw new LogicException("FakeSqlQuery: no user {$userId}");
    }

    /** @param callable(Row): bool $matches */
    private function findMember(callable $matches): Member|null
    {
        foreach ($this->users as $user) {
            if ($matches($user)) {
                return new Member($user['id'], $user['name'], (bool) $user['isApprover']);
            }
        }

        return null;
    }

    private function findRequest(string $requestId): object|null
    {
        foreach ($this->requests as $r) {
            if ($r['requestId'] === $requestId) {
                return $this->requestFactory->factory(
                    $r['requestId'],
                    $r['applicantId'],
                    $r['title'],
                    $r['body'],
                    $r['amount'],
                    $r['status'],
                    $this->userName($r['applicantId']),
                    $r['submittedAt'],
                );
            }
        }

        return null;
    }

    private function findAttachment(string $attachmentId): StoredAttachment|null
    {
        foreach ($this->attachments as $a) {
            if ($a['attachmentId'] === $attachmentId) {
                return new StoredAttachment($a['attachmentId'], $a['requestId'], $a['fileName'], $a['mediaType'], (string) base64_decode($a['content'], true));
            }
        }

        return null;
    }

    /** @return list<Attachment> */
    private function attachmentList(string $requestId): array
    {
        return array_values(array_map(
            static fn (array $a): Attachment => new Attachment($a['attachmentId'], $a['requestId'], $a['fileName'], $a['mediaType'], $a['size']),
            array_filter($this->attachments, static fn (array $a): bool => $a['requestId'] === $requestId),
        ));
    }

    /** @return list<Decision> Oldest first */
    private function decisionList(string $requestId): array
    {
        $rows = array_values(array_filter($this->decisions, static fn (array $d): bool => $d['requestId'] === $requestId));
        usort($rows, static fn (array $a, array $b): int => strcmp($a['decidedAt'], $b['decidedAt']));

        return array_map(fn (array $d): Decision => new Decision(
            $d['decisionId'],
            $d['requestId'],
            $this->userName($d['approverId']),
            $d['decision'],
            $d['comment'],
            $d['decidedAt'],
        ), $rows);
    }

    private function lastDecision(string $requestId): Decision|null
    {
        $list = $this->decisionList($requestId);

        return $list === [] ? null : $list[count($list) - 1];
    }

    /**
     * The rows request_list_by_applicant.sql and request_list_pending.sql return.
     *
     * @param array<string, mixed> $values
     *
     * @return list<Row>
     */
    private function pageRows(string $sqlId, array $values): array
    {
        return match ($sqlId) {
            'request_list_by_applicant' => $this->mineRows((int) $values['applicantId']),
            'request_list_pending' => $this->pendingRows((int) $values['approverId']),
            default => throw new LogicException("FakeSqlQuery: unknown pages sqlId '{$sqlId}'"),
        };
    }

    /** @return list<Row> */
    private function mineRows(int $applicantId): array
    {
        $rows = array_values(array_filter($this->requests, static fn (array $r): bool => $r['applicantId'] === $applicantId));
        usort($rows, static fn (array $a, array $b): int => strcmp($b['createdAt'], $a['createdAt']) ?: strcmp($a['requestId'], $b['requestId']));

        return array_map(static fn (array $r): array => [
            'requestId' => $r['requestId'],
            'title' => $r['title'],
            'status' => $r['status'],
            'submittedAt' => $r['submittedAt'],
        ], $rows);
    }

    /** @return list<Row> */
    private function pendingRows(int $approverId): array
    {
        $rows = array_values(array_filter(
            $this->requests,
            static fn (array $r): bool => $r['status'] === 'submitted' && $r['applicantId'] !== $approverId,
        ));
        usort($rows, static fn (array $a, array $b): int => strcmp($a['submittedAt'], $b['submittedAt']) ?: strcmp($a['requestId'], $b['requestId']));

        return array_map(fn (array $r): array => [
            'requestId' => $r['requestId'],
            'title' => $r['title'],
            'applicantName' => $this->userName($r['applicantId']),
            'amount' => $r['amount'],
            'submittedAt' => $r['submittedAt'],
        ], $rows);
    }

    /**
     * @param callable(Row): bool $matches
     * @param callable(Row): Row  $change
     */
    private function updateRequests(callable $matches, callable $change): int
    {
        $affected = 0;
        foreach ($this->requests as $i => $request) {
            if (! $matches($request)) {
                continue;
            }

            $this->requests[$i] = $change($request);
            $affected++;
        }

        return $affected;
    }
}
