<?php

declare(strict_types=1);

namespace MyVendor\Event\Fake;

use DateTimeInterface;
use MyVendor\Event\Factory\ApplicationFactory;
use MyVendor\Event\Factory\EventFactory;
use MyVendor\Event\Service\Auth\Organizer;
use Override;
use PDOException;
use Ray\MediaQuery\Exception\LogicException;
use Ray\MediaQuery\FetchInterface;
use Ray\MediaQuery\PagesInterface;
use Ray\MediaQuery\Result\AffectedRows;
use Ray\MediaQuery\Result\PostQueryInterface;
use Ray\MediaQuery\SqlQueryInterface;
use Ray\MediaQuery\ToScalarInterface;

use function array_filter;
use function array_map;
use function array_slice;
use function array_values;
use function count;
use function dirname;
use function file;
use function in_array;
use function json_decode;
use function strcmp;
use function usort;

use const FILE_IGNORE_NEW_LINES;
use const FILE_SKIP_EMPTY_LINES;
use const JSON_THROW_ON_ERROR;

/**
 * var/fake/*.jsonl as in-memory tables, answering each SQL id of var/db/sql.
 *
 * @psalm-type Row = array<string, mixed>
 */
final class FakeSqlQuery implements SqlQueryInterface
{
    private const array WRITE_SQL_IDS = [
        'event_add', 'event_update', 'event_delete', 'event_publish', 'event_close', 'event_cancel', 'event_take', 'event_release',
        'application_add', 'application_delete', 'attempt_add', 'attempt_delete', 'organizer_bind',
    ];

    /** @var list<Row> */
    private array $events;
    /** @var list<Row> */
    private array $applications;
    /** @var list<Row> */
    private array $organizers;

    /** @var list<Row> */
    private array $attempts = [];

    public function __construct(
        private readonly EventFactory $eventFactory,
        private readonly ApplicationFactory $applicationFactory,
    ) {
        $this->events = $this->load('event.jsonl');
        $this->applications = $this->load('application.jsonl');
        $this->organizers = $this->load('organizer.jsonl');
    }

    /** {@inheritDoc} */
    #[Override]
    public function getRow(string $sqlId, array $values = [], FetchInterface|null $fetch = null): object|null
    {
        if (in_array($sqlId, self::WRITE_SQL_IDS, true)) {
            $this->mutate($sqlId, $values);

            return null;
        }

        return match ($sqlId) {
            'event_item' => $this->eventFactory->fromRows($this->where($this->events, ['id' => $values['eventId']]))[0] ?? null,
            'application_item' => $this->applicationEntities($this->where($this->applications, ['id' => $values['applicationId']]))[0] ?? null,
            'application_by_event_email' => $this->applicationEntities(
                $this->where($this->applications, ['event_id' => $values['eventId'], 'email' => $values['email']]),
            )[0] ?? null,
            'application_by_idempotency_key' => $values['idempotencyKey'] === null ? null : $this->applicationEntities(
                $this->where($this->applications, ['event_id' => $values['eventId'], 'email' => $values['email'], 'idempotency_key' => $values['idempotencyKey']]),
            )[0] ?? null,
            'organizer_item' => $this->organizerEntities($this->where($this->organizers, ['id' => $values['organizerId']]))[0] ?? null,
            'organizer_by_provider_subject' => $this->organizerEntities($this->where($this->organizers, ['provider' => $values['provider'], 'subject' => $values['subject']]))[0] ?? null,
            'organizer_by_email' => $this->organizerEntities($this->where($this->organizers, ['email' => $values['email']]))[0] ?? null,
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

        return $this->entities($sqlId, $values);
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
        return count($this->events);
    }

    /** {@inheritDoc} */
    #[Override]
    public function getPages(string $sqlId, array $values, int $perPage, string $queryTemplate = '/{?page}', string|null $entity = null): PagesInterface
    {
        if ($sqlId !== 'event_list') {
            throw new LogicException("FakeSqlQuery: unknown pages sqlId '{$sqlId}'");
        }

        $rows = $this->events;
        usort($rows, static fn (array $a, array $b): int => strcmp($b['starts_at'], $a['starts_at']) ?: strcmp($a['id'], $b['id']));

        return new FakePages($rows, $perPage, $queryTemplate);
    }

    /**
     * @param array<string, mixed> $values
     *
     * @return int The number of affected rows
     */
    private function mutate(string $sqlId, array $values): int
    {
        $v = array_map($this->scalar(...), $values);
        $future = static fn (array $e): bool => $e['starts_at'] > $v['now'];

        return match ($sqlId) {
            'event_add' => $this->insert($this->events, [
                'id' => $v['eventId'],
                'title' => $v['title'],
                'starts_at' => $v['startsAt'],
                'ends_at' => $v['endsAt'],
                'place' => $v['place'],
                'description' => $v['description'],
                'capacity' => $v['capacity'],
                'taken' => 0,
                'status' => 'draft',
                'created_at' => $v['createdAt'],
            ]),
            'event_update' => $this->updateEvent($v['eventId'], static fn (array $e): bool => $e['status'] !== 'cancelled'
                && $future($e)
                && ($e['status'] === 'draft' || (($v['startsAt'] ?? $e['starts_at']) === $e['starts_at'] && ($v['endsAt'] ?? $e['ends_at']) === $e['ends_at']))
                && $e['starts_at'] === ($v['readStartsAt'] ?? $e['starts_at'])
                && $e['ends_at'] === ($v['readEndsAt'] ?? $e['ends_at'])
                && $e['taken'] <= ($v['capacity'] ?? $e['capacity']), static fn (array $e): array => [
                    'title' => $v['title'] ?? $e['title'],
                    'starts_at' => $v['startsAt'] ?? $e['starts_at'],
                    'ends_at' => $v['endsAt'] ?? $e['ends_at'],
                    'place' => $v['place'] ?? $e['place'],
                    'description' => $v['description'] ?? $e['description'],
                    'capacity' => $v['capacity'] ?? $e['capacity'],
                ]),
            'event_delete' => $this->remove($this->events, static fn (array $e): bool => $e['id'] === $v['eventId'] && $e['status'] === 'draft'),
            'event_publish' => $this->updateEvent(
                $v['eventId'],
                static fn (array $e): bool => $e['status'] === 'draft' && $future($e) && $e['starts_at'] <= $v['latestStart'],
                static fn (): array => ['status' => 'published'],
            ),
            'event_close' => $this->updateEvent($v['eventId'], static fn (array $e): bool => $e['status'] === 'published' && $future($e), static fn (): array => ['status' => 'closed']),
            'event_cancel' => $this->updateEvent(
                $v['eventId'],
                static fn (array $e): bool => in_array($e['status'], ['published', 'closed'], true) && $future($e),
                static fn (): array => ['status' => 'cancelled'],
            ),
            'event_take' => $this->updateEvent(
                $v['eventId'],
                static fn (array $e): bool => $e['status'] === 'published' && $future($e) && $e['taken'] < $e['capacity'],
                static fn (array $e): array => ['taken' => $e['taken'] + 1],
            ),
            'event_release' => $this->updateEvent($v['eventId'], static fn (): bool => true, static fn (array $e): array => ['taken' => $e['taken'] - 1]),
            'application_add' => $this->addApplication($v),
            'application_delete' => $this->remove($this->applications, static fn (array $a): bool => $a['id'] === $v['applicationId']),
            'organizer_bind' => $this->bindOrganizer($v),
            'attempt_add' => $this->insert($this->attempts, ['id' => $v['attemptId'], 'throttle_key' => $v['throttleKey'], 'expires_at' => $v['expiresAt']]),
            'attempt_delete' => $this->remove($this->attempts, static fn (array $a): bool => $a['id'] === $v['attemptId']),
            default => throw new LogicException("FakeSqlQuery: unknown write sqlId '{$sqlId}'"),
        };
    }

    /**
     * What the factories make of the rows; SqlQueryInterface knows only the rows.
     *
     * @param array<string, mixed> $values
     *
     * @return list<mixed>
     */
    private function entities(string $sqlId, array $values): array
    {
        return match ($sqlId) {
            'event_list_upcoming' => $this->eventFactory->fromRows($this->upcoming((string) $this->scalar($values['now']))),
            'organizer_list' => $this->organizerEntities($this->organizers),
            'application_list' => $this->applicationEntities($this->sorted($this->where($this->applications, ['event_id' => $values['eventId']]), 'applied_at')),
            'attempt_list_expired' => array_slice($this->sorted(array_values(array_filter($this->attempts, fn (array $a): bool => $a['expires_at'] <= $this->scalar($values['now']))), 'expires_at'), 0, 20),
            'attempt_list' => array_values(array_filter(
                $this->where($this->attempts, ['throttle_key' => $values['throttleKey']]),
                fn (array $a): bool => $a['expires_at'] > $this->scalar($values['now']),
            )),
            default => throw new LogicException("FakeSqlQuery: unknown row list sqlId '{$sqlId}'"),
        };
    }

    /** @param array<string, mixed> $v */
    private function addApplication(array $v): int
    {
        if ($this->where($this->applications, ['event_id' => $v['eventId'], 'email' => $v['email']]) !== []) {
            throw new PDOException('UNIQUE constraint failed: applications.event_id, applications.email');
        }

        return $this->insert($this->applications, [
            'id' => $v['applicationId'],
            'event_id' => $v['eventId'],
            'attendee_name' => $v['attendeeName'],
            'email' => $v['email'],
            'applied_at' => $v['appliedAt'],
            'idempotency_key' => $v['idempotencyKey'],
        ]);
    }

    /**
     * @param callable(Row): bool $matches
     * @param callable(Row): Row  $change
     */
    private function updateEvent(mixed $eventId, callable $matches, callable $change): int
    {
        foreach ($this->events as $i => $event) {
            if ($event['id'] === $eventId && $matches($event)) {
                $this->events[$i] = $change($event) + $event;

                return 1;
            }
        }

        return 0;
    }

    /**
     * @param list<Row> $table
     * @param Row       $row
     */
    private function insert(array &$table, array $row): int
    {
        $table[] = $row;

        return 1;
    }

    /**
     * @param list<Row>           $table
     * @param callable(Row): bool $matches
     */
    private function remove(array &$table, callable $matches): int
    {
        $before = count($table);
        $table = array_values(array_filter($table, static fn (array $row): bool => ! $matches($row)));

        return $before - count($table);
    }

    /** @return list<Row> */
    private function upcoming(string $now): array
    {
        return $this->sorted(array_values(array_filter(
            $this->events,
            static fn (array $e): bool => in_array($e['status'], ['published', 'closed'], true) && $e['starts_at'] > $now,
        )), 'starts_at');
    }

    /**
     * @param list<Row> $rows
     *
     * @return list<Row> Ascending, then by id
     */
    private function sorted(array $rows, string $column): array
    {
        usort($rows, static fn (array $a, array $b): int => strcmp($a[$column], $b[$column]) ?: strcmp($a['id'], $b['id']));

        return $rows;
    }

    /**
     * @param list<Row> $rows
     * @param Row       $equals
     *
     * @return list<Row>
     */
    private function where(array $rows, array $equals): array
    {
        return array_values(array_filter($rows, static function (array $row) use ($equals): bool {
            foreach ($equals as $column => $value) {
                if ($row[$column] !== $value) {
                    return false;
                }
            }

            return true;
        }));
    }

    /**
     * @param list<Row> $rows
     *
     * @return list<object>
     */
    private function applicationEntities(array $rows): array
    {
        return array_map(fn (array $r): object => $this->applicationFactory->factory($r['id'], $r['event_id'], $r['attendee_name'], $r['email'], $r['applied_at']), $rows);
    }

    /** @param array<string, mixed> $v */
    private function bindOrganizer(array $v): int
    {
        foreach ($this->organizers as $i => $organizer) {
            if ($organizer['id'] === $v['organizerId'] && $organizer['provider'] === null) {
                $this->organizers[$i] = ['provider' => $v['provider'], 'subject' => $v['subject']] + $organizer;

                return 1;
            }
        }

        return 0;
    }

    /**
     * @param list<Row> $rows
     *
     * @return list<Organizer>
     */
    private function organizerEntities(array $rows): array
    {
        return array_map(static fn (array $r): Organizer => new Organizer($r['id'], $r['name'], $r['email']), $rows);
    }

    private function scalar(mixed $value): mixed
    {
        return match (true) {
            $value instanceof DateTimeInterface => $value->format('Y-m-d H:i:s'),
            $value instanceof ToScalarInterface => $value->toScalar(),
            default => $value,
        };
    }

    /** @return list<Row> */
    private function load(string $name): array
    {
        return array_map(
            static fn (string $line): array => json_decode($line, true, 512, JSON_THROW_ON_ERROR),
            file(dirname(__DIR__, 2) . '/var/fake/' . $name, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [],
        );
    }
}
